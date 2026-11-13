<?php

namespace App\Support;

use Illuminate\Encryption\Encrypter;
use Illuminate\Support\ConfigurationUrlParser;
use PDO;
use Throwable;

/** Operator-only metadata inspection. No framework kernel, writes, queue/cache probes or provider calls. */
class ProductionPreflight
{
    private array $checks = [];

    public function __construct(private readonly string $root, private readonly array $config) {}

    public function collect(bool $database = false, ?string $declaredWebRoot = null, ?array $webReport = null): array
    {
        $this->checks = [];
        $sapi = in_array(PHP_SAPI, ['cli', 'fpm-fcgi', 'cgi-fcgi', 'litespeed', 'apache2handler'], true) ? PHP_SAPI : 'other';
        $this->add('php_minor', version_compare(PHP_VERSION, '8.2', '>=') && version_compare(PHP_VERSION, '8.5', '<') ? 'pass' : 'fail', 'validated_php_8_2_to_8_4');
        $extensions = [];
        foreach (['ctype', 'curl', 'dom', 'exif', 'fileinfo', 'filter', 'gd', 'hash', 'mbstring', 'openssl', 'pcre', 'PDO', 'session', 'tokenizer', 'xml'] as $extension) {
            $extensions[$extension] = extension_loaded($extension);
        }
        $this->add('php_extensions', ! in_array(false, $extensions, true) ? 'pass' : 'fail', 'required_web_runtime_extensions');
        $gd = extension_loaded('gd') ? gd_info() : [];
        $this->add('image_formats', ! empty($gd['JPEG Support']) && ! empty($gd['PNG Support']) && ! empty($gd['WebP Support']) ? 'pass' : 'fail', 'jpeg_png_webp');
        $this->add('worker_pcntl', extension_loaded('pcntl') && function_exists('pcntl_signal') && function_exists('pcntl_alarm') && function_exists('pcntl_async_signals') ? 'pass' : ($sapi === 'cli' ? 'fail' : 'unknown'), 'cli_worker_timeout_prerequisite');
        $limits = [];
        foreach (['memory_limit', 'post_max_size', 'upload_max_filesize'] as $name) {
            $limits[$name] = self::bytes((string) ini_get($name));
        }
        $limits['max_file_uploads'] = (int) ini_get('max_file_uploads');
        $limits['max_execution_time'] = (int) ini_get('max_execution_time');
        $this->add('upload_limits', ($limits['memory_limit'] === -1 || $limits['memory_limit'] >= 512 * 1024 ** 2) && $limits['post_max_size'] >= 170 * 1024 ** 2 && $limits['upload_max_filesize'] >= 20 * 1024 ** 2 && $limits['max_file_uploads'] > 8 ? 'pass' : 'fail', 'existing_eight_photo_batch_budget_not_capacity_proof');
        $env = $this->get('app.env');
        $this->add('production_environment', $env === 'production' ? 'pass' : 'fail', 'effective_config_not_changed');
        $this->add('debug_disabled', $this->get('app.debug') === false ? 'pass' : 'fail', 'effective_config_not_changed');
        $this->add('application_key', $this->validKey($this->get('app.key'), $this->get('app.cipher')) ? 'pass' : 'fail', 'format_only_key_recovery_unverified');
        $url = is_string($this->get('app.url')) ? parse_url($this->get('app.url')) : false;
        $this->add('canonical_https_configuration', is_array($url) && ($url['scheme'] ?? '') === 'https' && ! empty($url['host']) && ! isset($url['user']) && ! isset($url['pass']) && ! isset($url['query']) && ! isset($url['fragment']) && in_array($url['path'] ?? '', ['', '/'], true) ? 'pass' : 'fail', 'configuration_only_domain_ownership_unverified');
        $public = realpath($this->root.'/public');
        $media = $this->get('filesystems.disks.media.root');
        $mediaPath = is_string($media) ? realpath($media) : false;
        $web = $declaredWebRoot !== null ? realpath($declaredWebRoot) : ($sapi !== 'cli' && isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false);
        $this->add('actual_web_root', $web ? 'pass' : 'unknown', $declaredWebRoot !== null ? 'operator_declared_path_not_web_server_verification' : ($web ? 'web_sapi_reported_document_root' : 'cli_does_not_observe_server_routing'));
        $boundary = $web ?: $public;
        $this->add('media_outside_web_root', $mediaPath && $boundary && ! self::inside($mediaPath, $boundary) ? 'pass' : 'fail', 'filesystem_boundary_only_custom_aliases_and_cdn_unverified');
        $appRoot = realpath($this->root);
        $this->add('application_source_outside_web_root', $boundary && $appRoot && ! self::inside($appRoot.'/app', $boundary) && ! self::inside($appRoot.'/vendor', $boundary) && ! self::inside($appRoot.'/.env', $boundary) ? 'pass' : 'fail', 'private_application_directories');
        $this->add('media_permissions', $mediaPath && is_readable($mediaPath) && is_writable($mediaPath) && (fileperms($mediaPath) & 0007) === 0 ? 'pass' : 'fail', 'stat_access_checks_only_no_write_probe_or_persistence_claim');
        $this->add('public_media_alias', $boundary && $mediaPath && ! $this->hasAlias($boundary, $mediaPath) ? 'pass' : 'fail', 'filesystem_symlinks_only_external_aliases_unverified');
        $this->add('public_application_alias', $boundary && $appRoot && ! $this->hasAlias($boundary, $appRoot) ? 'pass' : 'fail', 'release_requires_public_files_not_links_to_private_application');
        $this->add('runtime_directories', is_writable($this->root.'/storage/framework') && is_writable($this->root.'/bootstrap/cache') ? 'pass' : 'fail', 'current_sapi_identity_only_no_write_probe');
        $this->add('development_hot_file_absent', ! file_exists($this->root.'/public/hot') && ! is_link($this->root.'/public/hot') ? 'pass' : 'fail', 'never_remove_automatically');
        $assets = $this->assets($public ?: $this->root.'/public');
        $this->add('compiled_assets', $assets ? 'pass' : 'fail', 'manifest_and_referenced_files_within_build_root');
        $session = $this->get('session.driver');
        $sessionPath = is_string($this->get('session.files')) ? realpath($this->get('session.files')) : false;
        $this->add('file_session_path', $session !== 'file' ? 'unknown' : ($sessionPath && $boundary && ! self::inside($sessionPath, $boundary) && is_readable($sessionPath) && is_writable($sessionPath) && (fileperms($sessionPath) & 0007) === 0 ? 'pass' : 'fail'), $session !== 'file' ? 'file_driver_not_selected' : 'private_path_access_only_durability_and_revocation_require_tests');
        $cache = $this->get('cache.default');
        $queueName = $this->get('communications.queue_connection');
        $queue = is_string($queueName) ? $this->get('queue.connections.'.$queueName.'.driver') : null;
        $this->add('persistent_session_driver', in_array($session, ['database', 'file', 'redis'], true) ? 'pass' : 'fail', 'driver_configuration_not_store_health_or_multi_node_proof');
        $this->add('persistent_cache_driver', in_array($cache, ['database', 'file', 'redis'], true) ? 'pass' : 'fail', 'driver_configuration_not_store_health_or_persistence_proof');
        $this->add('async_communications_queue', in_array($queue, ['database', 'redis', 'sqs', 'beanstalkd'], true) ? 'pass' : 'fail', 'supervision_and_broker_health_unverified');
        $timeout = $this->get('communications.timeout');
        $retry = is_string($queueName) ? $this->get('queue.connections.'.$queueName.'.retry_after') : null;
        $this->add('queue_timeout_relationship', is_numeric($timeout) && is_numeric($retry) && $retry > $timeout && $timeout > 0 ? 'pass' : 'unknown', 'actual_worker_flags_and_broker_visibility_require_operator_evidence');
        $this->add('secure_session_cookie', $this->get('session.secure') === true && $this->get('session.http_only') === true && $this->get('session.same_site') === 'lax' ? 'pass' : 'fail', 'configuration_only_validate_actual_https_response');
        $this->add('live_delivery_disabled', $this->get('communications.live_delivery') === false ? 'pass' : 'fail', 'no_send_or_provider_connection_performed');
        $this->add('test_transport_disabled', $this->get('communications.allow_test_transport') === false ? 'pass' : 'fail', 'production_configuration_requirement');
        $mailerName = $this->get('mail.default');
        $nativeTransport = is_string($mailerName) ? $this->get('mail.mailers.'.$mailerName.'.transport') : null;
        $this->add('native_mail_disarmed', $nativeTransport === 'array' ? 'pass' : 'fail', 'native_password_notifications_are_not_governed_by_communications_fuse_array_discards_without_token_logs');
        $db = $database ? $this->database() : ['state' => 'not_requested'];
        $this->add('database_metadata', ($db['state'] ?? '') === 'observed' ? 'pass' : 'unknown', 'explicit_opt_in_select_metadata_only_no_migrations_or_application_rows');
        $this->add('innodb_and_security_schema', ($db['state'] ?? '') === 'observed' ? (! empty($db['innodb']) && ! empty($db['staff_schema']) ? 'pass' : 'fail') : 'unknown', 'metadata_presence_not_migration_locking_or_business_integrity_proof');
        if ($webReport !== null) {
            $valid = ($webReport['report_version'] ?? null) === 1 && ($webReport['read_only'] ?? null) === true && in_array($webReport['runtime']['sapi'] ?? '', ['fpm-fcgi', 'cgi-fcgi', 'litespeed', 'apache2handler'], true) && preg_match('/^8\.[234]\.\d+$/D', $webReport['runtime']['php'] ?? '');
            $this->add('web_runtime', $valid ? 'pass' : 'fail', 'operator_supplied_capture_not_signed_host_attestation');
        } else {
            $this->add('web_runtime', $sapi === 'cli' ? 'unknown' : 'pass', 'sapi_observation_does_not_prove_cli_web_configuration_parity');
        }
        foreach (['hosting_account_and_plan', 'domain_ownership_and_tls', 'canonical_redirects_and_proxy', 'target_database_isolated_equivalent', 'worker_supervision_restart', 'cron_and_scheduler_leadership', 'private_storage_durability_capacity', 'offhost_encrypted_backup_restore', 'key_and_configuration_recovery', 'backup_retention_rpo_rto', 'monitoring_rotation_and_alerts', 'owner_content_legal_device_approval'] as $id) {
            $this->add($id, 'unknown', 'requires_external_host_or_owner_evidence_not_inferred_from_configuration');
        }
        $counts = array_count_values(array_column($this->checks, 'status'));

        return ['report_version' => 1, 'read_only' => true, 'runtime' => ['sapi' => $sapi, 'php' => PHP_VERSION, 'extensions' => $extensions, 'limits' => $limits], 'configuration' => ['environment' => in_array($env, ['production', 'local', 'testing', 'staging'], true) ? $env : 'other', 'session_driver' => $this->known($session, ['database', 'file', 'redis', 'cookie', 'array']), 'cache_driver' => $this->known($cache, ['database', 'file', 'redis', 'array', 'null']), 'queue_driver' => $this->known($queue, ['database', 'redis', 'sqs', 'beanstalkd', 'sync', 'null']), 'previous_keys_configured' => ! empty($this->get('app.previous_keys'))], 'database' => $db, 'checks' => $this->checks, 'summary' => ['counts' => $counts, 'launch_authorized' => false, 'decision' => 'NO_GO', 'reason' => 'diagnostic_observations_do_not_authorize_deployment_or_replace_external_evidence']];
    }

    private function get(string $key): mixed
    {
        $value = $this->config;
        foreach (explode('.', $key) as $segment) {
            if (! is_array($value) || ! array_key_exists($segment, $value)) {
                return null;
            }
            $value = $value[$segment];
        }

        return $value;
    }

    private function add(string $id, string $status, string $reason): void
    {
        $this->checks[] = compact('id', 'status', 'reason');
    }

    private function known(mixed $value, array $allowed): string
    {
        return in_array($value, $allowed, true) ? $value : 'other';
    }

    private function validKey(mixed $key, mixed $cipher): bool
    {
        if (! is_string($key) || ! is_string($cipher)) {
            return false;
        }
        $bytes = str_starts_with($key, 'base64:') ? base64_decode(substr($key, 7), true) : $key;

        return is_string($bytes) && Encrypter::supported($bytes, $cipher);
    }

    public static function bytes(string $value): int
    {
        if ($value === '-1') {
            return -1;
        }
        if (! preg_match('/^\s*(\d+)\s*([KMG]?)\s*$/iD', $value, $m)) {
            return 0;
        }

        return (int) $m[1] * 1024 ** (['' => 0, 'K' => 1, 'M' => 2, 'G' => 3][strtoupper($m[2])]);
    }

    private static function inside(string $path, string $root): bool
    {
        return $path === $root || str_starts_with($path, rtrim($root, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR);
    }

    private function hasAlias(string $public, string $media): bool
    {
        try {
            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($public, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::SELF_FIRST);
            $n = 0;
            foreach ($iterator as $file) {
                if (++$n > 10000) {
                    return true; // A bounded scan cannot establish safety; fail closed.
                }
                if ($file->isLink() && (! ($target = $file->getRealPath()) || self::inside($target, $media) || self::inside($media, $target))) {
                    return true;
                }
            }
        } catch (Throwable) {
            return true;
        }

        return false;
    }

    private function assets(string $public): bool
    {
        $path = $public.'/build/manifest.json';
        if (! is_file($path) || filesize($path) > 1024 * 1024) {
            return false;
        }
        try {
            $manifest = json_decode(file_get_contents($path), true, 64, JSON_THROW_ON_ERROR);
            if (! is_array($manifest) || ! isset($manifest['resources/js/app.js'], $manifest['resources/css/app.css'])) {
                return false;
            }
            $build = realpath($public.'/build');
            foreach ($manifest as $entry) {
                if (! is_array($entry) || ! is_string($entry['file'] ?? null)) {
                    return false;
                }
                foreach ([$entry['file'], ...($entry['css'] ?? []), ...($entry['assets'] ?? [])] as $file) {
                    if (! is_string($file) || ! preg_match('~^assets/[A-Za-z0-9_./-]+$~D', $file) || in_array('..', explode('/', $file), true) || ! ($real = realpath($public.'/build/'.$file)) || ! self::inside($real, $build) || ! is_file($real)) {
                        return false;
                    }
                }
            }

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    private function database(): array
    {
        $name = $this->get('database.default');
        $connection = is_string($name) ? $this->get('database.connections.'.$name) : null;
        if (! is_array($connection)) {
            return ['state' => 'unavailable'];
        }
        try {
            $connection = (new ConfigurationUrlParser)->parseConfiguration($connection);
            $driver = $connection['driver'] ?? '';
            if (! in_array($driver, ['mysql', 'mariadb'], true) || ! extension_loaded('pdo_mysql')) {
                return ['state' => 'unsupported_or_missing_driver'];
            }
            $host = $connection['host'] ?? '';
            $database = $connection['database'] ?? '';
            if (! is_string($host) || ! preg_match('/^[A-Za-z0-9_.:\[\]-]+$/D', $host) || ! is_string($database) || ! preg_match('/^[A-Za-z0-9_$.-]+$/D', $database)) {
                return ['state' => 'unsafe_connection_shape'];
            }
            $port = filter_var($connection['port'] ?? 3306, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]);
            if (! $port) {
                return ['state' => 'unsafe_connection_shape'];
            }
            $socket = $connection['unix_socket'] ?? '';
            if (! is_string($socket) || ($socket !== '' && (! str_starts_with($socket, '/') || preg_match('/[;\x00-\x1F\x7F]/', $socket)))) {
                return ['state' => 'unsafe_connection_shape'];
            }
            $dsn = $socket ? 'mysql:unix_socket='.$socket.';dbname='.$database : 'mysql:host='.$host.';port='.$port.';dbname='.$database;
            $options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 3, PDO::ATTR_PERSISTENT => false, PDO::MYSQL_ATTR_MULTI_STATEMENTS => false];
            // Never accept arbitrary PDO init commands. Retain configured certificate trust.
            if (isset($connection['options'][PDO::MYSQL_ATTR_SSL_CA])) {
                $options[PDO::MYSQL_ATTR_SSL_CA] = $connection['options'][PDO::MYSQL_ATTR_SSL_CA];
                $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
            }
            $pdo = new PDO($dsn, $connection['username'] ?? '', $connection['password'] ?? '', $options);
            $raw = $pdo->query('SELECT VERSION()')->fetchColumn();
            $engine = is_string($raw) && stripos($raw, 'mariadb') !== false ? 'mariadb' : 'mysql';
            $version = is_string($raw) && preg_match('/^(\d+\.\d+\.\d+)/', $raw, $match) ? $match[1] : 'unknown';
            $innodb = (bool) $pdo->query("SELECT 1 FROM information_schema.ENGINES WHERE ENGINE='InnoDB' AND SUPPORT IN ('YES','DEFAULT')")->fetchColumn();
            $columns = $pdo->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users'")->fetchAll(PDO::FETCH_COLUMN);
            $schema = ! array_diff(['is_active', 'password_setup_required', 'was_staff', 'staff_version', 'auth_version', 'last_login_at'], $columns);
            $lock = (bool) $pdo->query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='staff_security_locks'")->fetchColumn();

            return ['state' => 'observed', 'engine' => $engine, 'version' => $version, 'innodb' => $innodb, 'staff_schema' => $schema && $lock];
        } catch (Throwable) {
            return ['state' => 'unavailable']; // No SQL/DSN/host/credentials/provider exception in output or logs.
        }
    }
}
