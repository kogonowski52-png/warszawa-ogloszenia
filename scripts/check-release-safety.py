#!/usr/bin/env python3
"""Check repository snapshots and artifacts without printing matched values."""

from argparse import ArgumentParser
from pathlib import Path, PurePosixPath
import re
import subprocess
import sys
import zipfile


SIGNATURES = {
    'private key': rb'-----BEGIN (?:[A-Z]+ )*PRIVATE KEY-----',
    'Laravel application key': rb'(?m)^[ \t]*APP_KEY[ \t]*=[ \t]*["\']?base64:[A-Za-z0-9+/]{40,}={0,2}',
    'application credential': rb'(?m)^[ \t]*(?:DB_PASSWORD|MAIL_PASSWORD|GOOGLE_CLIENT_SECRET|FINANCE_TEST_KEY|FINANCE_WEBHOOK_SECRET)[ \t]*=[ \t]*["\']?[A-Za-z0-9][A-Za-z0-9+/_\-.]{19,}',
    'GitHub token': rb'\b(?:gh[pousr]_[A-Za-z0-9]{36,}|github_pat_[A-Za-z0-9_]{40,})\b',
    'AWS access key': rb'\b(?:AKIA|ASIA)[A-Z0-9]{16}\b',
    'CMS integration token': rb'\bcm15_[A-Za-z0-9]{64}\b',
}
SIGNATURES = {label: re.compile(pattern) for label, pattern in SIGNATURES.items()}
TEXT_EXTENSIONS = {'.conf', '.css', '.env', '.html', '.ini', '.js', '.json', '.md', '.mjs', '.php',
                   '.py', '.sh', '.sql', '.svg', '.toml', '.txt', '.xml', '.yaml', '.yml'}
PRIVATE_DIRECTORIES = {'.stage03', '.stage15-local', '.stage15-preview', 'backups', 'certificates', 'node_modules',
                       'playwright-report', 'test-results', 'tls'}
RUNTIME_DIRECTORIES = {'cache', 'logs', 'sessions', 'views'}


def path_rule(name, package=False):
    path = PurePosixPath(name)
    if path.is_absolute() or '..' in path.parts:
        return 'invalid path'
    if path.name.startswith('.env') and path.name != '.env.example':
        return 'runtime environment'
    if path.suffix.lower() in {'.key', '.p12', '.pfx', '.crt', '.cer', '.pem', '.sqlite', '.sqlite3', '.log'}:
        return 'key, certificate, database or log'
    if (path.name in {'auth.json', 'hosting-check.local.php', 'admin-session', 'storage-state.json', 'cookies.json'}
            or re.search(r'(?:^|[-_.])(accounts|credentials|private-fixture)\.json$', path.name, re.I)
            or re.fullmatch(r'konta[-_.].*\.(?:txt|csv|json)', path.name, re.I)):
        return 'credentials or browser session'
    if package and 'vendor' in path.parts:
        return None
    if PRIVATE_DIRECTORIES.intersection(path.parts) or any(part.startswith('test-results-') for part in path.parts):
        return 'local run or backup'
    if 'storage' in path.parts and path.name not in {'.gitignore', '.gitkeep'}:
        tail = path.parts[path.parts.index('storage') + 1:]
        if ('private' in tail or (tail and tail[0] == 'logs')
                or (len(tail) > 1 and tail[0] == 'framework' and tail[1] in RUNTIME_DIRECTORIES)):
            return 'private runtime storage'
    return None


def inspect(name, read, package=False):
    issue = path_rule(name, package)
    if issue:
        return [issue]
    if (PurePosixPath(name).suffix.lower() not in TEXT_EXTENSIONS and PurePosixPath(name).name != 'artisan'
            and PurePosixPath(name).name != '.env.example'):
        return []
    if package and 'vendor' in PurePosixPath(name).parts:
        return []
    data = read()
    return [label for label, pattern in SIGNATURES.items() if pattern.search(data)]


def git(*args):
    return subprocess.check_output(['git', *args])


def tracked(root):
    for record in git('ls-tree', '-r', '-z', root).split(b'\0'):
        if record:
            info, path = record.split(b'\t', 1)
            mode, kind, oid = info.decode('ascii').split()
            if kind == 'blob':
                yield path.decode('utf-8', 'surrogateescape'), oid


def scan_git(base):
    bad = set()
    seen = set()
    commits = ['HEAD']
    if base:
        commits += git('rev-list', '--reverse', base + '..HEAD').decode().splitlines()
    for commit in commits:
        blobs = list(tracked(commit))
        # Read texts in one batch per snapshot and cache shared objects across revisions.
        contents = [oid for name, oid in blobs if (name, oid) not in seen and not path_rule(name)
                    and (PurePosixPath(name).suffix.lower() in TEXT_EXTENSIONS
                         or PurePosixPath(name).name in {'artisan', '.env.example'})]
        cached = {}
        if contents:
            batch = subprocess.run(['git', 'cat-file', '--batch'], input=('\n'.join(dict.fromkeys(contents)) + '\n').encode(),
                                   check=True, stdout=subprocess.PIPE).stdout
            offset = 0
            while offset < len(batch):
                end = batch.index(b'\n', offset)
                oid, _, size = batch[offset:end].decode('ascii').split()
                offset = end + 1
                cached[oid] = batch[offset:offset + int(size)]
                offset += int(size) + 1
        for name, oid in blobs:
            if (name, oid) in seen:
                continue
            seen.add((name, oid))
            for reason in inspect(name, lambda: cached[oid]):
                bad.add((name, reason))
    return bad, len(seen), len(set(commits)) - (1 if base else 0)


def scan_zip(path, installation):
    bad = set()
    with zipfile.ZipFile(path) as archive:
        names = [entry.filename for entry in archive.infolist() if not entry.is_dir()]
        for name in names:
            for reason in inspect(name, lambda: archive.read(name), package=installation):
                bad.add((name, reason))
    return bad, len(names)


def scan_directory(root):
    bad = set()
    files = [path for path in root.rglob('*') if path.is_file()]
    for path in files:
        name = path.relative_to(root).as_posix()
        for reason in inspect(name, path.read_bytes):
            bad.add((name, reason))
    return bad, len(files)


def main():
    parser = ArgumentParser()
    parser.add_argument('--base', help='Check every reachable branch revision after this base in addition to HEAD.')
    parser.add_argument('--zip', type=Path, help='Check contents of a ready ZIP.')
    parser.add_argument('--directory', type=Path, help='Check a prepared artifact directory.')
    parser.add_argument('--installation', action='store_true', help='Allow production vendor in an installation ZIP.')
    args = parser.parse_args()
    if args.zip:
        bad, checked = scan_zip(args.zip, args.installation)
        print(f'Sprawdzono {checked} plików ZIP.')
    elif args.directory:
        bad, checked = scan_directory(args.directory)
        print(f'Sprawdzono {checked} plików artefaktów.')
    else:
        bad, checked, revisions = scan_git(args.base)
        print(f'Sprawdzono {checked} ścieżek i wersji plików. Dodatkowe rewizje gałęzi: {revisions}.')
    for name, reason in sorted(bad):
        print(f'[FAIL] {name} [{reason}]', file=sys.stderr)
    return int(bool(bad))


if __name__ == '__main__':
    sys.exit(main())
