<?php

use Illuminate\Support\Facades\DB;

// Opt-in adapter for the existing independent-process fixtures. No application data is selected.
$mysqlAuditDatabase = getenv('THELEYRIA_MYSQL_DATABASE');
if ($mysqlAuditDatabase) {
    if (PHP_SAPI !== 'cli' || getenv('THELEYRIA_MYSQL_AUDIT') !== '1' || ! preg_match('/^theleyria_audit_[a-f0-9]{12}$/D', $mysqlAuditDatabase)) {
        throw new RuntimeException('Disposable MySQL audit database required');
    }
    config(['database.default' => 'mysql', 'database.connections.mysql.host' => '127.0.0.1', 'database.connections.mysql.port' => 33067, 'database.connections.mysql.database' => $mysqlAuditDatabase, 'database.connections.mysql.username' => 'root', 'database.connections.mysql.password' => '', 'filesystems.disks.media.root' => dirname($argv[1]).'/files', 'mail.default' => 'array', 'communications.allow_test_transport' => true, 'communications.mailer' => 'array']);
    DB::purge('mysql');
}
