"""Create only fresh, owner-private loopback staging configuration; never deploy."""
import base64, json, os, pathlib, secrets, shlex, subprocess

if os.environ.get('PHASE3F_QA') != '1':
    raise SystemExit('Explicit PHASE3F_QA=1 required')
repo = pathlib.Path(__file__).resolve().parents[2]
root = pathlib.Path('/tmp') / ('phase3f-' + secrets.token_hex(6))
root.mkdir(mode=0o700)
schema = 'theleyria_audit_' + secrets.token_hex(6)
for name in ['media', 'sessions', 'views', 'handoff', 'nginx-body', 'nginx-proxy', 'nginx-fastcgi', 'nginx-uwsgi', 'nginx-scgi']:
    (root / name).mkdir(mode=0o700)
(root / 'owned-schema').write_text(schema)
(root / 'owned-schema').chmod(0o600)
password = secrets.token_hex(24)
values = dict(PATH='/workspace/tooling/bin:' + os.environ['PATH'], PHASE3F_QA='1', THELEYRIA_QA='1', PHASE3F_ROOT=str(root),
    APP_ENV='local', APP_DEBUG='false', APP_URL='http://127.0.0.1:8016', APP_KEY='base64:' + base64.b64encode(secrets.token_bytes(32)).decode(),
    DB_CONNECTION='mysql', DB_HOST='127.0.0.1', DB_PORT='33067', DB_DATABASE=schema, DB_USERNAME='root', DB_PASSWORD='', DB_URL='',
    MEDIA_STORAGE_ROOT=str(root / 'media'), MAIL_MAILER='array', COMMUNICATION_MAILER='array', COMMUNICATION_LIVE_DELIVERY='false',
    COMMUNICATION_TEST_TRANSPORT='true', QUEUE_CONNECTION='database', CACHE_STORE='database', SESSION_DRIVER='database',
    SESSION_FILES_PATH=str(root / 'sessions'), VIEW_COMPILED_PATH=str(root / 'views'), SESSION_COOKIE='phase3f_session',
    SESSION_SECURE_COOKIE='false', LOG_CHANNEL='errorlog', APP_CONFIG_CACHE=str(root / 'config.php'), QA_PASSWORD=password,
    PLAYWRIGHT_MODULE='/workspace/tooling/browser/node_modules/playwright', AXE_MODULE='/workspace/tooling/readiness-qa/tools/node_modules/@axe-core/playwright',
    PLAYWRIGHT_BROWSERS_PATH='/workspace/tooling/readiness-qa/browsers', CHROMIUM_PATH='/usr/bin/chromium')
for prefix in ['PUBLIC', 'ADMIN', 'STORY', 'OFFERING', 'COMMUNITY', 'JOURNAL', 'SITE', 'MEDIA', 'PORTFOLIO']:
    values[prefix + '_TEST_URL'] = values['APP_URL']
    values[prefix + '_TEST_PASSWORD'] = password
values['ADMIN_TEST_EMAIL'] = 'admin@example.test'
values['FIREFOX_QA_PROFILE'] = str(root / 'firefox-profile')
environment = root / 'env.sh'
environment.write_text(''.join('export ' + k + '=' + shlex.quote(v) + '\n' for k, v in values.items()))
environment.chmod(0o600)
# Never inherit a remote Docker endpoint or production DB. SQL namespace is internally generated.
code = '$p=new PDO("mysql:host=127.0.0.1;port=33067", "root", "");$p->exec("CREATE DATABASE `' + schema + '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");'
subprocess.run(['/workspace/tooling/bin/php', '-r', code], cwd=repo, check=True, capture_output=True)
subprocess.run(['openssl', 'req', '-x509', '-newkey', 'rsa:2048', '-nodes', '-keyout', str(root/'tls-ca.key'), '-out', str(root/'tls-ca.crt'), '-days', '2', '-subj', '/CN=TheLeyria isolated staging CA', '-addext', 'basicConstraints=critical,CA:TRUE', '-addext', 'keyUsage=critical,keyCertSign,cRLSign'], check=True, capture_output=True)
subprocess.run(['openssl', 'req', '-new', '-newkey', 'rsa:2048', '-nodes', '-keyout', str(root/'tls.key'), '-out', str(root/'tls.csr'), '-subj', '/CN=localhost'], check=True, capture_output=True)
(root/'tls.ext').write_text('basicConstraints=critical,CA:FALSE\nkeyUsage=critical,digitalSignature,keyEncipherment\nextendedKeyUsage=serverAuth\nsubjectAltName=IP:127.0.0.1,DNS:localhost\n')
subprocess.run(['openssl', 'x509', '-req', '-in', str(root/'tls.csr'), '-CA', str(root/'tls-ca.crt'), '-CAkey', str(root/'tls-ca.key'), '-CAcreateserial', '-out', str(root/'tls.crt'), '-days', '2', '-extfile', str(root/'tls.ext')], check=True, capture_output=True)
for key in ['tls.key', 'tls-ca.key']:
    (root/key).chmod(0o600)
(root/'fpm.conf').write_text(f'''[global]
pid = {root}/fpm.pid
error_log = {root}/fpm-error.log
daemonize = no
[phase3f]
listen = 127.0.0.1:9076
pm = static
pm.max_children = 3
clear_env = no
chdir = {repo}
catch_workers_output = yes
php_admin_value[memory_limit] = 512M
php_admin_value[upload_max_filesize] = 20M
php_admin_value[post_max_size] = 170M
php_admin_value[max_file_uploads] = 20
php_admin_value[max_execution_time] = 180
php_admin_flag[display_errors] = off
''')
(root/'nginx.conf').write_text(f'''pid {root}/nginx.pid;
error_log {root}/nginx-error.log warn;
events {{ worker_connections 128; }}
http {{
 client_body_temp_path {root}/nginx-body;
 proxy_temp_path {root}/nginx-proxy;
 fastcgi_temp_path {root}/nginx-fastcgi;
 uwsgi_temp_path {root}/nginx-uwsgi;
 scgi_temp_path {root}/nginx-scgi;
 # Path-independent logs deliberately exclude request URI, query, referer and identity.
 log_format safe '$time_iso8601 $status $body_bytes_sent $request_time';
 access_log {root}/access.log safe;
 types {{ text/css css; application/javascript js; image/webp webp; image/svg+xml svg; image/png png; image/jpeg jpg jpeg; font/woff2 woff2; }}
 server {{
  listen 127.0.0.1:8016;
  listen 127.0.0.1:8446 ssl;
  server_name 127.0.0.1 localhost;
  ssl_certificate {root}/tls.crt;
  ssl_certificate_key {root}/tls.key;
  ssl_protocols TLSv1.2 TLSv1.3;
  root {repo}/public;
  index index.php;
  client_max_body_size 170m;
  add_header X-Robots-Tag 'noindex, nofollow' always;
  location ~ /\\. {{ deny all; }}
  location / {{ try_files $uri $uri/ /index.php?$query_string; }}
  location = /index.php {{
   include /workspace/tooling/phase3f/runtime/etc/nginx/fastcgi_params;
   fastcgi_param SCRIPT_FILENAME {repo}/public/index.php;
   fastcgi_param HTTPS $https if_not_empty;
   fastcgi_pass 127.0.0.1:9076;
   fastcgi_read_timeout 185s;
  }}
  location ~ \\.php$ {{ return 404; }}
 }}
}}
''')
# Templates need nginx-common's standard parameter file; keep a minimal explicit equivalent.
params = pathlib.Path('/workspace/tooling/phase3f/runtime/etc/nginx/fastcgi_params')
params.parent.mkdir(parents=True, exist_ok=True)
params.write_text(''.join('fastcgi_param ' + k + ' ' + v + ';\n' for k,v in {
 'QUERY_STRING':'$query_string','REQUEST_METHOD':'$request_method','CONTENT_TYPE':'$content_type','CONTENT_LENGTH':'$content_length',
 'SCRIPT_NAME':'$fastcgi_script_name','REQUEST_URI':'$request_uri','DOCUMENT_URI':'$document_uri','DOCUMENT_ROOT':'$document_root',
 'SERVER_PROTOCOL':'$server_protocol','REQUEST_SCHEME':'$scheme','GATEWAY_INTERFACE':'CGI/1.1','SERVER_SOFTWARE':'nginx',
 'REMOTE_ADDR':'$remote_addr','REMOTE_PORT':'$remote_port','SERVER_ADDR':'$server_addr','SERVER_PORT':'$server_port','SERVER_NAME':'$server_name','REDIRECT_STATUS':'200'}.items()))
# FPM inherits variables; private file is never printed or committed.
print(json.dumps({'root':str(root), 'schema':schema, 'environment':str(environment), 'synthetic_only':True}))
