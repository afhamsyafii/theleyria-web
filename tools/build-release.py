#!/usr/bin/env python3
"""Build a locked, secret-free release from a committed revision; never deploy/migrate."""
import argparse
import gzip
import hashlib
import io
import json
import os
from pathlib import Path
import shutil
import subprocess
import tarfile


def sha(path):
    return hashlib.sha256(path.read_bytes()).hexdigest()


def build():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--ref', default='HEAD', help='Committed Git revision (working changes are never packaged)')
    parser.add_argument('--output', required=True, type=Path, help='New private directory outside checkout')
    args = parser.parse_args()
    repo = Path(__file__).resolve().parents[1]
    output = args.output.resolve()
    if output == repo or repo in output.parents or output.exists():
        parser.error('Output must be a new directory outside the checkout')
    commit = subprocess.check_output(['git', 'rev-parse', '--verify', args.ref + '^{commit}'], cwd=repo, text=True).strip()
    epoch = int(subprocess.check_output(['git', 'show', '-s', '--format=%ct', commit], cwd=repo))
    output.mkdir(mode=0o700)
    stage = output / 'release'
    stage.mkdir(mode=0o700)
    # Archive tracks Git content only. Reject links/traversal before extracting anything.
    archive = subprocess.check_output(['git', 'archive', '--format=tar', commit], cwd=repo)
    allowed = {'app', 'bootstrap', 'config', 'database', 'public', 'resources', 'routes', 'storage'}
    files = {'artisan', 'composer.json', 'composer.lock', 'package.json', 'package-lock.json', 'vite.config.js', 'tailwind.config.js', 'postcss.config.js', 'tools/production-preflight.php'}
    with tarfile.open(fileobj=io.BytesIO(archive)) as source:
        for member in source.getmembers():
            path = Path(member.name)
            if path.is_absolute() or '..' in path.parts or member.issym() or member.islnk() or not (member.isfile() or member.isdir()):
                raise RuntimeError('Unsafe Git archive member')
            if path.parts[0] in allowed or member.name in files:
                source.extract(member, stage, filter='data')
    # Never import the invoking shell's application or frontend secrets into the build.
    prefixes = ('APP_', 'DB_', 'DATABASE_', 'MAIL_', 'COMMUNICATION_', 'SESSION_', 'CACHE_', 'QUEUE_', 'REDIS_', 'AWS_', 'VITE_', 'MEDIA_', 'LOG_', 'SENTRY_', 'BUGSNAG_', 'BROADCAST_', 'LARAVEL_', 'VIEW_', 'FILESYSTEM_')
    env = {k: v for k, v in os.environ.items() if not k.startswith(prefixes)}
    env.update(APP_ENV='production', APP_DEBUG='false', APP_KEY='', APP_URL='https://example.invalid', DB_CONNECTION='sqlite', DB_DATABASE=':memory:', MAIL_MAILER='array', COMMUNICATION_LIVE_DELIVERY='false', COMMUNICATION_TEST_TRANSPORT='false', CACHE_STORE='array', SESSION_DRIVER='array', LOG_CHANNEL='stderr', SOURCE_DATE_EPOCH=str(epoch))
    log = output / 'build.log'
    with log.open('w') as stream:
        log.chmod(0o600)
        for command in [
            ['composer', 'install', '--no-dev', '--prefer-dist', '--no-interaction', '--no-progress', '--optimize-autoloader', '--no-scripts'],
            ['php', 'artisan', 'package:discover', '--ansi'],
            ['npm', 'ci', '--ignore-scripts'],
            ['npm', 'run', 'build'],
            ['composer', 'check-platform-reqs', '--no-dev'],
        ]:
            subprocess.run(command, cwd=stage, env=env, check=True, stdout=stream, stderr=stream)
    # Remove build tooling/development fixtures and every generated runtime payload.
    for name in ['node_modules', 'database/factories', 'database/seeders', 'storage', 'public/hot', 'public/storage']:
        path = stage / name
        if path.is_dir() and not path.is_symlink():
            shutil.rmtree(path)
        elif path.exists() or path.is_symlink():
            path.unlink()
    for path in (stage / 'database').glob('*.sqlite*'):
        path.unlink()
    for path in (stage / 'bootstrap/cache').iterdir():
        if path.name not in ['packages.php', 'services.php', '.gitignore']:
            raise RuntimeError('Unexpected compiled runtime configuration')
    for name in ['storage/app/private', 'storage/framework/cache/data', 'storage/framework/sessions', 'storage/framework/views', 'storage/logs']:
        (stage / name).mkdir(mode=0o750, parents=True, exist_ok=True)
    manifest_path = stage / 'public/build/manifest.json'
    manifest = json.loads(manifest_path.read_text())
    for name in ['resources/js/app.js', 'resources/css/app.css']:
        if name not in manifest:
            raise RuntimeError('Missing Vite entry')
    for entry in manifest.values():
        for name in [entry['file'], *entry.get('css', []), *entry.get('assets', [])]:
            asset = (manifest_path.parent / name).resolve()
            if manifest_path.parent not in asset.parents or not asset.is_file():
                raise RuntimeError('Missing or unsafe compiled asset')
    inventory = {}
    for path in sorted(stage.rglob('*')):
        if path.is_symlink():
            raise RuntimeError('Release symlinks require explicit review')
        if path.is_file():
            relative = path.relative_to(stage).as_posix()
            if path.name == '.env' or relative.startswith(('.git/', 'tests/')) or path.suffix in ['.sqlite', '.key']:
                raise RuntimeError('Forbidden private/development payload')
            inventory[relative] = sha(path)
    installed = json.loads((stage / 'vendor/composer/installed.json').read_text())
    if installed['dev'] or installed.get('dev-package-names'):
        raise RuntimeError('Development dependencies present')
    for name in ['composer.lock', 'package-lock.json']:
        expected = subprocess.check_output(['git', 'show', commit + ':' + name], cwd=repo)
        if (stage / name).read_bytes() != expected:
            raise RuntimeError('Lockfile changed')
    metadata = dict(format=1, git_commit=commit, source_date_epoch=epoch,
                    composer_lock_sha256=sha(stage / 'composer.lock'), npm_lock_sha256=sha(stage / 'package-lock.json'),
                    production_packages={p['name']: p['version'] for p in installed['packages']},
                    files=inventory, migrations_automatically_run=False, configuration_or_keys_included=False)
    (stage / 'BUILD-MANIFEST.json').write_text(json.dumps(metadata, indent=2, sort_keys=True) + '\n')
    artifact = output / 'theleyria-release.tar.gz'
    with artifact.open('wb') as raw, gzip.GzipFile(filename='', fileobj=raw, mode='wb', mtime=0) as compressed, tarfile.open(fileobj=compressed, mode='w') as target:
        for path in sorted(stage.rglob('*')):
            member = target.gettarinfo(str(path), arcname=path.relative_to(stage).as_posix())
            member.uid = member.gid = 0
            member.uname = member.gname = ''
            member.mtime = epoch
            member.mode = 0o750 if path.is_dir() else (0o750 if os.access(path, os.X_OK) else 0o640)
            if path.is_file():
                with path.open('rb') as data:
                    target.addfile(member, data)
            else:
                target.addfile(member)
    checksum = sha(artifact)
    (output / 'SHA256SUMS').write_text(checksum + '  theleyria-release.tar.gz\n')
    print(json.dumps(dict(commit=commit, artifact_sha256=checksum, files=len(inventory), production_packages=len(installed['packages']), deployed=False)))


if __name__ == '__main__':
    try:
        build()
    except (OSError, ValueError, RuntimeError, subprocess.CalledProcessError, tarfile.TarError):
        raise SystemExit('Release build failed; inspect the owner-private build log. Nothing was deployed.')
