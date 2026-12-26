"""Create and check a pair of archives without copying arbitrary working tree files."""
import argparse
import hashlib
import json
from pathlib import Path
import re
import shutil
import subprocess
import tempfile
from zipfile import ZipFile, ZipInfo, ZIP_DEFLATED

ROOT = Path(__file__).resolve().parents[1]
OUT = ROOT / 'release'
REPOSITORY = 'https://github.com/yiancode/gleam-theme'
version = json.loads((ROOT / 'package.json').read_text())['version']
runtime = ['style.css', 'LICENSE', 'THIRD_PARTY_NOTICES.md', 'screenshot.png', 'assets/avatar.svg',
           'docs/install.md', 'docs/upgrade.md', 'docs/privacy.md']
manifest = (ROOT / 'scripts/release-files.txt').read_text().splitlines()


def require(valid, message):
    if not valid:
        raise SystemExit(message)


def check_version():
    require(re.fullmatch(r'[0-9]+\.[0-9]+\.[0-9]+(?:-rc\.[1-9][0-9]*)?', version), 'Invalid version')
    require(json.loads((ROOT / 'composer.json').read_text())['version'] == version, 'Composer version mismatch')
    require(len(manifest) == len(set(manifest)) and set(runtime).issubset(manifest), 'Invalid source list')
    for name in manifest:
        require(name and name == Path(name).as_posix() and not Path(name).is_absolute()
                and '..' not in Path(name).parts and '\\' not in name, 'Invalid source path')
        require(not re.search(r'(^|/)(?:\.git/|\.env|\.vite-dev|deploy\.|wp-config\.php|\.artifacts/|'
                              r'__screenshots__/|node_modules/|vendor/|release/|dist/)|\.(?:sql|zip|pem|key|log)$',
                              name, re.I), 'Local file in source list: ' + name)
    header = (ROOT / 'style.css').read_text().splitlines()
    for key in ('Theme URI', 'Update URI'):
        require([line for line in header if line.startswith(key + ':')] == [key + ': ' + REPOSITORY],
                'Unexpected ' + key + ' in theme header')
    for name in ['README.md', 'docs/install.md']:
        require('](' + REPOSITORY + '/releases)' in (ROOT / name).read_text(), 'Review releases URL in ' + name)
        require('gleam-' + version + '.zip' in (ROOT / name).read_text(), 'Update download name in ' + name)
    require('gleam-' + version + '-source.zip' in (ROOT / 'docs/install.md').read_text(), 'Update source name')
    for path, token in [('style.css', 'Version: ' + version), ('functions.php', "'DOIP_THEME_VERSION', '" + version + "'"),
                        ('CHANGELOG.md', '## [' + version + ']')]:
        require(token in (ROOT / path).read_text(), 'Version mismatch in ' + path)


def copy(root, name, target):
    path = root / name
    require(path.is_file() and path.resolve() == path and '..' not in Path(name).parts
            and not Path(name).is_absolute(), 'Unsafe or missing file: ' + name)
    dest = target / name
    dest.parent.mkdir(parents=True, exist_ok=True)
    shutil.copyfile(path, dest)


def archive(src, dest):
    with ZipFile(dest, 'w', compression=ZIP_DEFLATED) as z:
        for p in sorted(src.rglob('*')):
            require(not p.is_symlink(), 'Symlink in stage')
            if p.is_file():
                item = ZipInfo('gleam/' + p.relative_to(src).as_posix())
                item.external_attr = (0o100755 if p.suffix == '.sh' else 0o100644) << 16
                z.writestr(item, p.read_bytes(), compress_type=ZIP_DEFLATED)


def verify(path, source):
    with ZipFile(path) as z:
        names = set(z.namelist())
        require(len(names) == len(z.infolist()) and z.testzip() is None, 'Invalid ZIP')
        for name in names:
            require(name.startswith('gleam/') and name == Path(name).as_posix()
                    and (z.getinfo(name).external_attr >> 16) & 0o170000 == 0o100000 and '..' not in Path(name).parts and '\\' not in name,
                    'Unexpected archive path')
        files = {name[6:] for name in names}
        for name in files:
            if source or name in runtime or (name in manifest and is_php(name)):
                original = ROOT / name
                require(original.is_file() and original.resolve() == original and
                        z.read('gleam/' + name) == original.read_bytes(), 'Archive differs from checkout: ' + name)
        if source:
            require(files == set(manifest), 'Source ZIP differs from approved list')
        else:
            for name in files:
                require(name in runtime or name in manifest and is_php(name) or
                        re.fullmatch(r'dist/(?:manifest.json|assets/[\w.-]+\.(?:js|css))', name)
                        or name.startswith('vendor/composer/')
                        or name == 'vendor/autoload.php',
                        'Unexpected runtime file ' + name)
            required = runtime + ['vendor/autoload.php', 'vendor/composer/LICENSE',
                                   'dist/manifest.json', 'index.php', 'functions.php']
            require(set(required).issubset(files) and all(name in files for name in manifest if is_php(name)),
                    'Incomplete runtime ZIP')
            assets = json.loads(z.read('gleam/dist/manifest.json'))
            for key in ['js/app.ts', 'js/admin.ts']:
                require(assets[key].get('isEntry') and assets[key].get('css'), 'Missing entry or CSS')
            for item in assets.values():
                for name in [item['file'], *item.get('css', []), *item.get('assets', [])]:
                    require('dist/' + name in files, 'Missing asset ' + name)
                for key in item.get('imports', []) + item.get('dynamicImports', []):
                    require(key in assets, 'Missing import ' + key)


def is_php(name):
    return name.endswith('.php') and ('/' not in name or name.startswith(('src/', 'page-templates/', 'templates/')))


def build(stage):
    source, theme = stage / 'source', stage / 'theme'
    for name in manifest:
        copy(ROOT, name, source)
        if is_php(name) or name in runtime:
            copy(ROOT, name, theme)
    for name in ('composer.json', 'composer.lock'):
        copy(ROOT, name, theme)
    subprocess.run(['composer', 'install', '--no-dev', '--prefer-dist', '--no-plugins', '--no-scripts',
                    '--classmap-authoritative', '--no-interaction', '--no-progress'], cwd=theme, check=True)
    for name in ('composer.json', 'composer.lock'):
        (theme / name).unlink()
    copy(ROOT, 'dist/.vite/manifest.json', theme)
    (theme / 'dist/.vite/manifest.json').rename(theme / 'dist/manifest.json')
    for p in (ROOT / 'dist/assets').iterdir():
        copy(ROOT, p.relative_to(ROOT).as_posix(), theme)
    require(not (theme / 'vendor/phpmailer').exists(), 'Use the mailer supplied by WordPress')
    for folder in [theme, source]:
        subprocess.run(['gitleaks', 'dir', '--no-banner', '--redact=100', str(folder)], check=True)
    lines = []
    for folder, name in [(theme, package), (source, sources)]:
        archive(folder, stage / name)
        verify(stage / name, folder == source)
        lines.append(hashlib.sha256((stage / name).read_bytes()).hexdigest() + '  ' + name)
    OUT.mkdir(exist_ok=True)
    for name in [package, sources]:
        shutil.copyfile(stage / name, OUT / name)
    (OUT / 'SHA256SUMS').write_text('\n'.join(lines) + '\n')


if __name__ == '__main__':
    parser = argparse.ArgumentParser()
    parser.add_argument('--build', type=Path)
    args = parser.parse_args()
    check_version()
    package = 'gleam-' + version + '.zip'
    sources = 'gleam-' + version + '-source.zip'
    if args.build:
        with tempfile.TemporaryDirectory(dir=args.build.resolve()) as work:
            build(Path(work).resolve())
    lines = []
    for file in [package, sources]:
        verify(OUT / file, file == sources)
        lines.append(hashlib.sha256((OUT / file).read_bytes()).hexdigest() + '  ' + file)
    require(lines == (OUT / 'SHA256SUMS').read_text().splitlines(), 'Checksum mismatch')
    print('Verified both archives and SHA-256 checksums in', OUT)
