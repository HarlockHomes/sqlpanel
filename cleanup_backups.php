<?php
/**
 * 清理现有备份文件中的 mysqldump 警告，并还原文件修改日期
 */
$backupPath = 'e:/Temp/New/sqlpanel/backups';

if (!is_dir($backupPath)) {
    die("备份目录不存在\n");
}

$files = glob($backupPath . '/*.sql');
$count = 0;

foreach ($files as $file) {
    if (!is_file($file)) continue;

    $content = file_get_contents($file);
    if (strpos($content, 'mysqldump: [Warning]') === 0) {
        // 1. 记下原始修改时间
        $originalMtime = filemtime($file);
        
        // 2. 移除第一行
        $lines = explode("\n", $content);
        array_shift($lines);
        $newContent = implode("\n", $lines);
        
        // 3. 写入文件
        file_put_contents($file, $newContent);
        
        // 4. 还原修改时间
        touch($file, $originalMtime);
        
        echo "已处理: " . basename($file) . " (日期已还原)\n";
        $count++;
    }
}

echo "\n处理完成，共清理 $count 个文件。\n";
