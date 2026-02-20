<?php
/*
 * SqlPanel 核心配置文件
 */

return [
    // MySQL 二进制文件 bin 目录路径 (支持数组自动探测，适配服务器与本地不同环境)
    "mysql_bin" => [
        "E:/xampp/mysql/bin",
        "C:/PHPCUSTOM/phpcustom/server/mysql-5.7.30-winx64-web/bin",
        "C:/PHPCUSTOM/PHPCUSTOM/server/mysql-9.2.0-winx64/bin"
    ],
    
    // 数据库连接配置
    "db_user" => "root",
    "db_pass" => "123123",
    "db_host" => "127.0.0.1",
    "db_port" => "3306",
    
    // 备份存储路径
    "backup_path" => __DIR__ . DIRECTORY_SEPARATOR . 'backups',
    
    // 面板登录配置
    "panel_password" => "admin",
    
    // 安全路径 (可选)
    "safe_path" => "sql",
    
    // 定时任务验证密钥 (12位)
    "cron_key" => "p---2v----85"
];
