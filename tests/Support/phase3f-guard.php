<?php

// Shared CLI-only extension for existing fixtures; old SQLite guards remain intact.
function phase3fEnvironment(): bool
{
    $root = getenv('PHASE3F_ROOT') ?: '';
    $database = config('database.connections.mysql.database');

    return PHP_SAPI === 'cli' && getenv('THELEYRIA_QA') === '1' && getenv('PHASE3F_QA') === '1'
        && app()->environment('local', 'testing') && config('database.default') === 'mysql'
        && config('database.connections.mysql.host') === '127.0.0.1' && (int) config('database.connections.mysql.port') === 33067
        && preg_match('/^theleyria_audit_[a-f0-9]{12}$/D', $database)
        && preg_match('/^phase3f-[a-f0-9]{12}$/D', basename($root)) && realpath($root) === $root
        && ! str_starts_with($root.'/', realpath(public_path()).'/') && (fileperms($root) & 0077) === 0
        && is_file($root.'/owned-schema') && trim(file_get_contents($root.'/owned-schema')) === $database
        && config('filesystems.disks.media.root') === $root.'/media'
        && config('mail.default') === 'array' && ! config('communications.live_delivery');
}
