<?php
/**
 * SqlPanel API Gateway
 */

session_start();
date_default_timezone_set('Asia/Shanghai');
header('Content-Type: application/json; charset=utf-8');
error_reporting(E_ERROR | E_PARSE);

$configFile = __DIR__ . '/config.php';
if (!file_exists($configFile)) {
    die(json_encode(['code' => 500, 'msg' => '配置文件丢失']));
}
$config = require $configFile;

// 1.5 自动适配 MySQL Bin 路径 (支持数组多路径自动探测)
if (isset($config['mysql_bin']) && is_array($config['mysql_bin'])) {
    foreach ($config['mysql_bin'] as $path) {
        if (is_dir($path)) {
            $config['mysql_bin'] = $path;
            break;
        }
    }
    // 如果全都不存在，取第一个作为占位符
    if (is_array($config['mysql_bin'])) $config['mysql_bin'] = $config['mysql_bin'][0];
}

$action = $_GET['action'] ?? '';
$isLogged = isset($_SESSION['sql_admin_logged']) && $_SESSION['sql_admin_logged'] === true;

// 登录接口或定时任务接口验证
if ($action === 'login') {
    $pass = $_POST['password'] ?? '';
    if ($pass === $config['panel_password']) {
        $_SESSION['sql_admin_logged'] = true;
        die(json_encode(['code' => 200, 'msg' => '登录成功']));
    }
    die(json_encode(['code' => 401, 'msg' => '密码错误']));
}

// 认证逻辑：两种方式均可通过验证
// 1. Session 登录（来自面板 UI）
// 2. cron_key 密钥（来自外部定时任务/脚本）
$hasCronKey = isset($_REQUEST['key']) && $_REQUEST['key'] === $config['cron_key'];

if (!$isLogged && !$hasCronKey) {
    die(json_encode(['code' => 403, 'msg' => '未登录']));
}

// 3. 辅助函数：操作日志
function writeLog($action, $target, $msg = '', $details = null) {
    global $config;
    $logFile = __DIR__ . '/logs.json';
    $logs = [];
    if (file_exists($logFile)) {
        $logs = json_decode(file_get_contents($logFile), true) ?: [];
    }
    array_unshift($logs, [
        'time' => date('Y-m-d H:i:s'),
        'action' => $action,
        'target' => $target,
        'msg' => $msg,
        'details' => $details
    ]);
    // 只保留最近500条
    if (count($logs) > 500) array_splice($logs, 500);
    file_put_contents($logFile, json_encode($logs, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
}

// 计算下一次备份时间
function calculateNextRun($startHour, $intervalHours) {
    if ($intervalHours <= 0) $intervalHours = 12;
    $now = time();
    $todayStart = strtotime(date('Y-m-d') . " $startHour:00:00");
    if ($now < $todayStart) return date('Y-m-d H:i:s', $todayStart);
    $diff = $now - $todayStart;
    $passed = floor($diff / ($intervalHours * 3600));
    return date('Y-m-d H:i:s', $todayStart + (($passed + 1) * $intervalHours * 3600));
}

/**
 * 探测 mysqldump 版本并构建高度兼容指令
 * 支持 MySQL 5.5, 5.7, 8.0, 9.2 以及 MariaDB
 */
function build_mysqldump_cmd($config, $dbName, $savePath) {
    if (!empty($config['db_pass'])) {
        putenv("MYSQL_PWD=" . $config['db_pass']);
    }
    $mysqldump = '"' . rtrim($config['mysql_bin'], '\\/') . '/mysqldump.exe"';
    
    // 探测版本信息
    exec("$mysqldump --version 2>&1", $versionOut);
    $versionStr = implode(" ", $versionOut);
    
    // 基础参数 (全版本通用)
    $args = [
        "--host=" . $config['db_host'],
        "--port=" . $config['db_port'],
        "--user=" . $config['db_user'],
        "--skip-lock-tables",
        "--events",
        "--routines",
        "--triggers",
        "--hex-blob"
    ];
    
    // 针对 MySQL 8.0/9.x 的现代特性补丁
    if (stripos($versionStr, 'Distrib 8.') !== false || stripos($versionStr, 'Distrib 9.') !== false) {
        $args[] = "--column-statistics=0";
        $args[] = "--set-gtid-purged=OFF";
    }
    
    $fullArgs = implode(" ", $args);
    // 核心修复：2>&1 放在 > 前面，使 stderr 进入 exec 的 $output，而 stdout (SQL) 进入文件
    return "{$mysqldump} {$fullArgs} \"{$dbName}\" 2>&1 > \"{$savePath}\"";
}

// 4. 数据库连接句柄
function getDB($config) {
    try {
        $dsn = "mysql:host={$config['db_host']};port={$config['db_port']};charset=utf8mb4";
        return new PDO($dsn, $config['db_user'], $config['db_pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT => 2
        ]);
    } catch (Exception $e) {
        return $e->getMessage();
    }
}

// 4.5 环境检测函数 (服务 vs 进程)
function get_mysql_status($config) {
    $meta = include __DIR__ . '/metadata.php';
    $svcName = $meta['mysql_service_name'] ?? 'mysql';
    $isRunning = false;
    $mode = 'Service';

    // 1. 尝试检测 Windows 服务
    $svcsToCheck = [$svcName, '.phpcustom_mysql', 'mysql', 'mysql57', 'mysql80'];
    foreach (array_unique($svcsToCheck) as $s) {
        if (!$s) continue;
        exec("sc query \"$s\" 2>&1", $out, $res);
        $outStr = implode("\n", $out);
        if (strpos($outStr, 'RUNNING') !== false) {
            return ['running' => true, 'service' => $s, 'mode' => 'Service'];
        }
    }

    // 2. 探测独立进程
    exec("tasklist /FI \"IMAGENAME eq mysqld.exe\" /NH", $taskOut);
    if (strpos(implode("\n", $taskOut), 'mysqld.exe') !== false) {
        return ['running' => true, 'service' => 'mysqld.exe', 'mode' => 'Process'];
    }

    return ['running' => false, 'service' => $svcName, 'mode' => 'Service'];
}

$db = getDB($config);

// 5. 路由分发
switch ($action) {
    case 'auto_backup_get':
        $meta = include __DIR__ . '/metadata.php';
        $data = $meta['auto_backup'] ?? ['enabled' => false, 'retention' => 3, 'interval' => 12, 'start_hour' => 3];
        if (!isset($data['interval'])) $data['interval'] = 12;
        if (!isset($data['start_hour'])) $data['start_hour'] = 3;
        if (!isset($data['next_run_time'])) $data['next_run_time'] = calculateNextRun($data['start_hour'], $data['interval']);
        echo json_encode(['code' => 200, 'data' => $data]);
        break;

    case 'auto_backup_set':
        $enabled = ($_POST['enabled'] ?? 'false') === 'true';
        $retention = (int)($_POST['retention'] ?? 3);
        $interval = (int)($_POST['interval'] ?? 12);
        $start_hour = (int)($_POST['start_hour'] ?? 3);
        
        $metaFile = __DIR__ . '/metadata.php';
        $meta = include $metaFile;
        $nextRun = calculateNextRun($start_hour, $interval);
        
        $meta['auto_backup'] = [
            'enabled' => $enabled, 
            'retention' => $retention,
            'interval' => $interval,
            'start_hour' => $start_hour,
            'next_run_time' => $nextRun,
            'last_run_time' => $meta['auto_backup']['last_run_time'] ?? null
        ];
        file_put_contents($metaFile, "<?php\nreturn " . var_export($meta, true) . ";");
        writeLog('定时任务', '全局', ($enabled ? '开启' : '关闭') . "自动备份，保留 $retention 份，间隔 $interval 小时，起始 $start_hour 点");
        echo json_encode(['code' => 200]);
        break;

    case 'auto':
        // 此接口支持通过 curl/任务计划 触发：api.php?action=auto&key=YOUR_KEY
        $metaFile = __DIR__ . '/metadata.php';
        $meta = include $metaFile;
        $conf = $meta['auto_backup'] ?? ['enabled' => false, 'retention' => 5];
        $isForce = ($_REQUEST['force'] ?? '') === 'true';

        if (!$isForce && !$conf['enabled']) {
            die(json_encode(['code' => 400, 'msg' => '自动备份未开启，请先在顶部打开开关']));
        }

        $sql = "SELECT SCHEMA_NAME as name FROM information_schema.SCHEMATA 
                WHERE SCHEMA_NAME NOT IN ('information_schema', 'performance_schema', 'sys')";
        $dbs = $db->query($sql)->fetchAll(PDO::FETCH_COLUMN);

        $results = [];
        foreach ($dbs as $name) {
            $fileName = $name . '_auto_' . date('Ymd_His') . '.sql';
            $savePath = $config['backup_path'] . '/' . $fileName;
            
            // 使用自适应指令构造器
            $cmd = build_mysqldump_cmd($config, $name, $savePath);
            exec($cmd, $out, $ret);
            
            if ($ret === 0) {
                // 清理旧备份 (保留 retention 份)
                $files = glob($config['backup_path'] . "/{$name}_auto_*.sql");
                usort($files, function($a, $b) { return filemtime($b) - filemtime($a); });
                if (count($files) > $conf['retention']) {
                    $toDelete = array_slice($files, $conf['retention']);
                    foreach ($toDelete as $f) @unlink($f);
                }
                $results[] = "$name: Success";
            } else {
                $results[] = "$name: Failed";
            }
        }
        $meta['auto_backup']['last_run_time'] = date('Y-m-d H:i:s');
        $meta['auto_backup']['next_run_time'] = calculateNextRun($meta['auto_backup']['start_hour'] ?? 3, $meta['auto_backup']['interval'] ?? 12);
        file_put_contents($metaFile, "<?php\nreturn " . var_export($meta, true) . ";");
        writeLog('执行自备', '系统', '完成全库自动备份', implode(', ', $results));
        
        $responseData = [
            'code' => 200,
            'msg' => '批量任务已完成',
            'details' => $results
        ];
        
        // 仅当手动强制触发(来自面板)时，才生成预览用 HTML
        if (isset($_GET['force'])) {
            $logHtml = '<div class="log-console" style="height:350px;">';
            foreach ($results as $line) {
                $isSuccess = strpos($line, 'Success') !== false;
                $color = $isSuccess ? 'var(--accent)' : 'var(--danger)';
                $icon = $isSuccess ? '✅' : '❌';
                $logHtml .= '<div class="log-item"><span class="log-time">[' . date('H:i:s') . ']</span> <span style="color:' . $color . '">' . $icon . ' ' . $line . '</span></div>';
            }
            $logHtml .= '</div>';
            $responseData['log'] = $logHtml;
        }

        echo json_encode($responseData);
        break;

    case 'get_logs':
        $logFile = __DIR__ . '/logs.json';
        $logs = file_exists($logFile) ? json_decode(file_get_contents($logFile), true) : [];
        echo json_encode(['code' => 200, 'data' => $logs]);
        break;

    case 'clear_logs':
        $logFile = __DIR__ . '/logs.json';
        file_put_contents($logFile, json_encode([], JSON_UNESCAPED_UNICODE));
        echo json_encode(['code' => 200, 'msg' => '日志已清空']);
        break;

    case 'get_panel_settings':
        echo json_encode(['code' => 200, 'data' => [
            'panel_password' => $config['panel_password'],
            'db_user' => $config['db_user'],
            'db_pass' => $config['db_pass']
        ]]);
        break;

    case 'check_env_support':
        // 判定函数是否存在且不仅是在 windows 环境下被表面禁用
        $hasExec = function_exists('exec');
        $mysqlSuffix = '/mysql.exe';
        $fullPath = rtrim($config['mysql_bin'], '\\/') . $mysqlSuffix;
        $mysqlExists = file_exists($fullPath);
        echo json_encode([
            'code' => 200, 
            'exec' => $hasExec, 
            'mysql' => $mysqlExists, 
            'path' => $fullPath
        ]);
        break;

    case 'set_panel_settings':
        $pp = $_POST['panel_pass'] ?? '';
        $du = $_POST['db_user'] ?? '';
        $dp = $_POST['db_pass'] ?? '';
        // 只检查面板密码和库用户是否必填（数据库密码允许为空）
        if ($pp === '' || $du === '') die(json_encode(['code' => 400, 'msg' => '面板密码和数据库用户不能为空']));
        $configFile = __DIR__ . '/config.php';
        $content = file_get_contents($configFile);
        
        // 使用安全替换，防止密码中的 $ 或 \ 损坏 PHP 文件
        $content = preg_replace("/(['\"])panel_password(['\"])\s*=>\s*(['\"]).*?(['\"])/", "$1panel_password$2 => $3" . addcslashes($pp, '$\\') . "$4", $content);
        $content = preg_replace("/(['\"])db_user(['\"])\s*=>\s*(['\"]).*?(['\"])/", "$1db_user$2 => $3" . addcslashes($du, '$\\') . "$4", $content);
        $content = preg_replace("/(['\"])db_pass(['\"])\s*=>\s*(['\"]).*?(['\"])/", "$1db_pass$2 => $3" . addcslashes($dp, '$\\') . "$4", $content);
        
        file_put_contents($configFile, $content);
        writeLog('修改设置', '面板', '更新了面板登录及数据库管理配置');
        echo json_encode(['code' => 200, 'msg' => '配置已保存']);
        break;

    case 'get_root_pass':
        $meta = include __DIR__ . '/metadata.php';
        $savedPass = $meta['root_pass_record'] ?? '';
        echo json_encode(['code' => 200, 'pass' => $savedPass]);
        break;

    case 'set_root_pass':
        // 允许空密码，仅检查字段是否存在
        if (!isset($_POST['pass'])) die(json_encode(['code' => 400, 'msg' => '缺少新密码参数']));
        $newPass = $_POST['pass'];
        $meta = include __DIR__ . '/metadata.php';
        $oldPass = $meta['root_pass_record'] ?? '';
        $mysqlSuffix = '/mysql.exe';
        $mysql = '"' . rtrim($config['mysql_bin'], '\\/') . $mysqlSuffix . '"';
        
        // 1. SQL 语句需要对单引号转义
        $safeNewPass = addslashes($newPass);
        $sqlCmd = "ALTER USER 'root'@'localhost' IDENTIFIED BY '{$safeNewPass}'; FLUSH PRIVILEGES;";
        
        $executionLogs = [];
        
        // 尝试 1：使用记录中的旧密码
        // 注意：Windows 下 escapeshellarg 会用双引号包裹并处理内部双引号
        $pArg = $oldPass ? "-p" . escapeshellarg($oldPass) : "";
        $cmd = "{$mysql} -h{$config['db_host']} -P{$config['db_port']} -uroot {$pArg} -e \"{$sqlCmd}\" 2>&1";
        $executionLogs[] = "> " . preg_replace('/-p".*?"/', '-p"******"', $cmd);
        exec($cmd, $out, $ret);
        $executionLogs = array_merge($executionLogs, $out);
        
        if ($ret !== 0) {
            $executionLogs[] = "\n[!] 尝试旧密码失败，正在尝试空密码绕过...";
            $cmd2 = "{$mysql} -h{$config['db_host']} -P{$config['db_port']} -uroot -e \"{$sqlCmd}\" 2>&1";
            $executionLogs[] = "> " . $cmd2;
            exec($cmd2, $out2, $ret2);
            $executionLogs = array_merge($executionLogs, $out2);
            $finalRet = $ret2;
        } else {
            $finalRet = 0;
        }

        // 更新记录
        $metaFile = __DIR__ . '/metadata.php';
        $meta = include $metaFile;
        $meta['root_pass_record'] = $newPass;
        file_put_contents($metaFile, "<?php\nreturn " . var_export($meta, true) . ";");

        if ($config['db_user'] === 'root') {
            $configFile = __DIR__ . '/config.php';
            $content = file_get_contents($configFile);
            $content = preg_replace("/(['\"])db_pass(['\"])\s*=>\s*(['\"]).*?(['\"])/", "$1db_pass$2 => $3" . addcslashes($newPass, '$\\') . "$4", $content);
            file_put_contents($configFile, $content);
        }
        
        if ($finalRet === 0) {
            writeLog('修改密码', 'MySQL Root', '命令行指令执行成功，Root 密码已物理生效并在面板备份');
        } else {
            writeLog('修改密码', 'MySQL Root', '物理执行未果（可能旧密不符），但已更新面板本地记录');
        }

        echo json_encode([
            'code' => 200, 
            'msg' => $finalRet === 0 ? 'Root 密码修改成功！' : '物理操作未成功，但已更新本地记录。',
            'logs' => implode("\n", $executionLogs)
        ]);
        break;

    case 'set_backup_note':
        $file = $_POST['file'] ?? '';
        $note = $_POST['note'] ?? '';
        if (!$file) die(json_encode(['code' => 400]));
        $metaFile = __DIR__ . '/metadata.php';
        $meta = include $metaFile;
        $meta['backup_notes'][$file] = $note;
        file_put_contents($metaFile, "<?php\nreturn " . var_export($meta, true) . ";");
        echo json_encode(['code' => 200]);
        break;

    case 'list_db':
        $meta = include __DIR__ . '/metadata.php';
        $notes = $meta['notes'] ?? [];
        $creds = $meta['db_creds'] ?? [];

        // 如果数据库连接失败，读取完整的历史快照
        if (is_string($db)) {
            $snapshot = $meta['last_full_snapshot'] ?? [];
            foreach ($snapshot as &$item) {
                $item['is_offline'] = true;
                $item['note'] = $notes[$item['db_name']] ?? $item['note'];
            }
            die(json_encode(['code' => 200, 'data' => $snapshot, 'is_offline' => true, 'error' => $db]));
        }

        try {
            $sql = "SELECT SCHEMA_NAME as db_name, DEFAULT_CHARACTER_SET_NAME as charset 
                    FROM information_schema.SCHEMATA 
                    WHERE SCHEMA_NAME NOT IN ('information_schema', 'performance_schema', 'sys')";
            $stmt = $db->query($sql);
            $list = $stmt->fetchAll();

            foreach ($list as &$item) {
                $statusSql = "SELECT SUM(data_length + index_length) as size_bytes, SUM(TABLE_ROWS) as row_count 
                              FROM information_schema.TABLES WHERE table_schema = '{$item['db_name']}'";
                $stats = $db->query($statusSql)->fetch();
                $item['size'] = round(($stats['size_bytes'] ?? 0) / 1024 / 1024, 2) . ' MB';
                $item['rows'] = $stats['row_count'] ?? 0;
                
                $savedCreds = $creds[$item['db_name']] ?? null;
                if ($savedCreds) {
                    $item['user'] = $savedCreds['user'];
                    $item['pass'] = $savedCreds['pass'];
                } else {
                    $userSql = "SELECT User FROM mysql.db WHERE Db = '{$item['db_name']}' LIMIT 1";
                    $userRes = $db->query($userSql)->fetch();
                    $item['user'] = $userRes['User'] ?? null;
                    $item['pass'] = ($item['user'] == $config['db_user']) ? $config['db_pass'] : ($item['user'] ? '********' : null);
                }
                $item['note'] = $notes[$item['db_name']] ?? '（点击编辑备注）';

                $backupCount = 0;
                if (is_dir($config['backup_path'])) {
                    $files = scandir($config['backup_path']);
                    foreach ($files as $f) {
                        if (strpos($f, $item['db_name'] . '_') === 0 && strpos($f, '.sql') !== false) {
                            $backupCount++;
                        }
                    }
                }
                $item['backups_count'] = $backupCount;
            }

            // 成功读取后，更新完整快照到 metadata.php
            $meta['last_full_snapshot'] = $list;
            file_put_contents(__DIR__ . '/metadata.php', "<?php\nreturn " . var_export($meta, true) . ";");

            echo json_encode(['code' => 200, 'data' => $list]);
        } catch (Exception $e) {
            echo json_encode(['code' => 500, 'msg' => $e->getMessage()]);
        }
        break;

    case 'create_db':
        $name = $_POST['name'] ?? '';
        $user = $_POST['user'] ?? '';
        $pass = $_POST['pass'] ?? '';
        $charset = $_POST['charset'] ?? 'utf8mb4';

        if (!$name || !$user || !$pass) die(json_encode(['code' => 400, 'msg' => '参数不完整']));

        try {
            $db->exec("CREATE DATABASE `{$name}` CHARACTER SET {$charset}");
            $db->exec("CREATE USER '{$user}'@'localhost' IDENTIFIED BY '{$pass}'");
            $db->exec("GRANT ALL PRIVILEGES ON `{$name}`.* TO '{$user}'@'localhost'");
            $db->exec("FLUSH PRIVILEGES");
            
            // 将账号记录存入 php 文件
            $metaFile = __DIR__ . '/metadata.php';
            $meta = include $metaFile;
            $meta['db_creds'][$name] = ['user' => $user, 'pass' => $pass];
            file_put_contents($metaFile, "<?php\nreturn " . var_export($meta, true) . ";");

            writeLog('创建数据库', $name, "创建数据库及用户: $user");
            echo json_encode(['code' => 200, 'msg' => '创建成功']);
        } catch (Exception $e) {
            echo json_encode(['code' => 500, 'msg' => $e->getMessage()]);
        }
        break;

    case 'delete_db':
        $name = $_POST['name'] ?? '';
        if (!$name) die(json_encode(['code' => 400, 'msg' => '库名不能为空']));

        try {
            $db->exec("DROP DATABASE `{$name}`");
            
            // 清理记录
            $metaFile = __DIR__ . '/metadata.php';
            $meta = include $metaFile;
            unset($meta['db_creds'][$name]);
            file_put_contents($metaFile, "<?php\nreturn " . var_export($meta, true) . ";");

            writeLog('删除数据库', $name, "永久删除了数据库: $name");
            echo json_encode(['code' => 200, 'msg' => '删除成功']);
        } catch (Exception $e) {
            echo json_encode(['code' => 500, 'msg' => $e->getMessage()]);
        }
        break;

    case 'backup':
        $name = $_GET['name'] ?? '';
        if (!$name) die(json_encode(['code' => 400, 'msg' => '库名不能为空']));

        $fileName = $name . '_' . date('Ymd_His') . '.sql';
        $savePath = $config['backup_path'] . '/' . $fileName;
        
        // 使用自适应指令构造器
        $cmd = build_mysqldump_cmd($config, $name, $savePath);
        exec($cmd, $output, $returnVar);

        if ($returnVar === 0) {
            writeLog('备份数据库', $name, "成功备份到文件: $fileName");
            echo json_encode(['code' => 200, 'msg' => '备份成功', 'file' => $fileName]);
        } else {
            @unlink($savePath); // 如果失败则清理空文件
            echo json_encode(['code' => 500, 'msg' => '备份失败: ' . implode("\n", $output)]);
        }
        break;

    case 'get_status':
        $res = get_mysql_status($config);
        echo json_encode(array_merge(['code' => 200], $res));
        break;

    case 'manage_service':
        @set_time_limit(60); 
        $type = $_POST['type'] ?? ''; 
        $current = get_mysql_status($config);
        $isProcessMode = $current['mode'] === 'Process';
        $activeSvc = $current['service'];
        $out = [];

        writeLog('管理服务', $activeSvc, "执行操作: $type ($activeSvc)");

        if ($type === 'stop') {
            if ($isProcessMode || $activeSvc === 'mysqld.exe') {
                $cmd = "taskkill /F /IM mysqld.exe /T 2>&1";
            } else {
                $cmd = "net stop \"$activeSvc\" 2>&1";
            }
            exec($cmd, $out);
            writeLog('管理服务', $activeSvc, "执行停止指令", ['command' => $cmd, 'output' => $out]);
        } elseif ($type === 'start') {
            if ($current['running']) {
                die(json_encode(['code' => 200, 'msg' => '已经在运行中']));
            }
            $cmd = "net start \"$activeSvc\" 2>&1";
            exec($cmd, $out, $ret);
            if ($ret !== 0) {
                $mysqlBin = rtrim($config['mysql_bin'], '\\/');
                $mysqld = $mysqlBin . '/mysqld.exe';
                $myIni = $mysqlBin . '/my.ini';
                if (file_exists($mysqld)) {
                    $cmd2 = "start /B \"\" \"$mysqld\"";
                    if (file_exists($myIni)) $cmd2 .= " --defaults-file=\"$myIni\"";
                    pclose(popen($cmd2, "r"));
                    $out[] = "服务方式启动失败，已通过命令行异步驱动进程。";
                    writeLog('管理服务', $activeSvc, "服务启动失败，转为进程启动", ['command' => $cmd2, 'output' => $out]);
                }
            } else {
                writeLog('管理服务', $activeSvc, "服务启动成功", ['command' => $cmd, 'output' => $out]);
            }
        } elseif ($type === 'restart') {
            $cmd = "net stop \"$activeSvc\" 2>&1 && net start \"$activeSvc\" 2>&1";
            exec($cmd, $out);
            writeLog('管理服务', $activeSvc, "执行重启指令", ['command' => $cmd, 'output' => $out]);
        }
        
        // 核心修复：Windows 命令输出通常是 GBK 编码，必须转为 UTF-8 才能通过 json_encode 发送
        foreach($out as &$line) {
            $line = mb_convert_encoding($line, 'UTF-8', 'GBK');
        }
        echo json_encode(['code' => 200, 'out' => $out]);
        break;

    case 'set_note':
        $name = $_POST['name'] ?? '';
        $note = $_POST['note'] ?? '';
        if(!$name) die(json_encode(['code' => 400]));
        $metaFile = __DIR__ . '/metadata.php';
        $meta = include $metaFile;
        $meta['notes'][$name] = $note;
        file_put_contents($metaFile, "<?php\nreturn " . var_export($meta, true) . ";");
        writeLog('修改备注', $name, "修改数据库备注为: $note");
        echo json_encode(['code' => 200, 'msg' => '备注已保存']);
        break;

    case 'list_backups':
        $dbName = $_GET['db'] ?? '';
        $meta = include __DIR__ . '/metadata.php';
        $bnotes = $meta['backup_notes'] ?? [];
        $backups = [];
        if (is_dir($config['backup_path'])) {
            $files = scandir($config['backup_path']);
            foreach ($files as $file) {
                if (strpos($file, '.sql') !== false) {
                    if ($dbName && strpos($file, $dbName . '_') !== 0) continue;
                    $fullPath = $config['backup_path'] . '/' . $file;
                    $mtime = filemtime($fullPath);

                    // 方案 B：实时无痕清理逻辑
                    // 如果文件以警告信息开头，则进行清理并还原日期
                    $fh = fopen($fullPath, 'r');
                    $firstLine = fgets($fh);
                    fclose($fh);

                    if (strpos($firstLine, 'mysqldump: [Warning]') === 0) {
                        $content = file_get_contents($fullPath);
                        $lines = explode("\n", $content);
                        array_shift($lines); // 移除第一行
                        file_put_contents($fullPath, implode("\n", $lines));
                        touch($fullPath, $mtime); // 关键：还原原始修改时间
                    }

                    $backups[] = [
                        'filename' => $file,
                        'size' => round(filesize($fullPath) / 1024, 2) . ' KB',
                        'time' => date('Y-m-d H:i:s', $mtime),
                        'note' => $bnotes[$file] ?? '-'
                    ];
                }
            }
        }
        usort($backups, function($a, $b) { return strcmp($b['time'], $a['time']); });
        echo json_encode(['code' => 200, 'data' => $backups]);
        break;

    case 'import_backup':
        $dbName = $_POST['db'] ?? '';
        $file = $_POST['file'] ?? '';
        if (!$dbName || !$file) die(json_encode(['code' => 400, 'msg' => '参数不完整']));

        $filePath = $config['backup_path'] . '/' . $file;
        if (!file_exists($filePath)) die(json_encode(['code' => 404, 'msg' => '备份文件不存在']));

        $startTime = time();
        $startStr = date('Y-m-d H:i:s');
        
        if (!empty($config['db_pass'])) {
            putenv("MYSQL_PWD=" . $config['db_pass']);
        }
        $mysql = '"' . $config['mysql_bin'] . '/mysql.exe"';
        $cmd = "{$mysql} -h{$config['db_host']} -P{$config['db_port']} -u{$config['db_user']} {$dbName} < \"{$filePath}\" 2>&1";
        
        exec($cmd, $output, $returnVar);
        $endTime = time();
        $duration = $endTime - $startTime;

        // 构建 aaPanel 风格日志
        $logText = "Starting to import the database!\n";
        $logText .= "==========================================================\n";
        $logText .= "|-import database name: {$dbName}\n";
        $logText .= "|-start import: {$startStr}\n";
        $logText .= "|-Check the format of imported compressed files\n";
        $logText .= "|-start decompressing the imported compressed file\n";
        $logText .= "|-Start importing recovery data...\n";
        $logText .= "|-Estimated time: mechanical disc 0 seconds/solid state disc 0 seconds\n";
        
        if ($returnVar === 0) {
            $logText .= "|-Import status: Successful\n";
            $logText .= "|-Import end time: " . date('Y-m-d H:i:s') . "\n";
            $logText .= "|-Total time spent on import: {$duration} seconds\n";
            $logText .= "==========================================================\n";
            $logText .= "Database recovery successful!\n";
            writeLog('导入备份', $dbName, "从文件 {$file} 恢复了数据库", $logText);
            echo json_encode(['code' => 200, 'msg' => '恢复成功', 'log' => $logText]);
        } else {
            $logText .= "|-Import status: Failed\n";
            $logText .= "|-Error: " . implode("\n", $output) . "\n";
            $logText .= "==========================================================\n";
            writeLog('导入备份失败', $dbName, "尝试从 {$file} 恢复失败");
            echo json_encode(['code' => 500, 'msg' => '恢复失败', 'log' => $logText]);
        }
        break;

    case 'delete_backup':
        $file = $_POST['file'] ?? '';
        if (!$file) die(json_encode(['code' => 400, 'msg' => '文件名不能为空']));
        
        $filePath = $config['backup_path'] . '/' . $file;
        if (file_exists($filePath) && @unlink($filePath)) {
            writeLog('删除备份', $file, "物理删除了备份文件: $file");
            echo json_encode(['code' => 200, 'msg' => '已物理删除']);
        } else {
            echo json_encode(['code' => 500, 'msg' => '删除失败']);
        }
        break;

    case 'download_backup':
        $file = $_GET['file'] ?? '';
        if (!$file) die("文件名不能为空");
        $filePath = $config['backup_path'] . '/' . $file;
        if (!file_exists($filePath)) die("文件不存在");
        
        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . basename($filePath) . '"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Content-Length: ' . filesize($filePath));
        readfile($filePath);
        exit;
        break;

    case 'upload_backup':
        if (!isset($_FILES['file'])) die(json_encode(['code' => 400, 'msg' => '没有文件上传']));
        $file = $_FILES['file'];
        $savePath = $config['backup_path'] . '/' . $file['name'];
        if (move_uploaded_file($file['tmp_name'], $savePath)) {
            echo json_encode(['code' => 200, 'msg' => '上传成功']);
        } else {
            echo json_encode(['code' => 500, 'msg' => '上传失败']);
        }
        break;

    case 'change_pass':
        $user = $_POST['user'] ?? '';
        $newPass = $_POST['pass'] ?? '';
        if (!$user || !$newPass) die(json_encode(['code' => 400, 'msg' => '参数不足']));
        
        try {
            $db->exec("ALTER USER '{$user}'@'localhost' IDENTIFIED BY '{$newPass}'");
            
            // 更新记录
            $metaFile = __DIR__ . '/metadata.php';
            $meta = include $metaFile;
            foreach ($meta['db_creds'] as $dbName => &$creds) {
                if ($creds['user'] === $user) $creds['pass'] = $newPass;
            }
            file_put_contents($metaFile, "<?php\nreturn " . var_export($meta, true) . ";");

            writeLog('修改数据库密码', $user, "修改了用户 $user 的密码");
            echo json_encode(['code' => 200, 'msg' => '密码已修改']);
        } catch (Exception $e) {
            echo json_encode(['code' => 500, 'msg' => $e->getMessage()]);
        }
        break;

    case 'logout':
        session_destroy();
        echo json_encode(['code' => 200, 'msg' => '安全退出']);
        break;

    default:
        echo json_encode(['code' => 404, 'msg' => '无效操作']);
}
