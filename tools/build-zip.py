#!/usr/bin/env python3
"""Build the installable ZIP of the plugin from this folder and check its contents.

Usage: python3 tools/build-zip.py [output-folder]

- The Free build leaves out languages/: WordPress.org delivers translations from translate.wordpress.org.
- PRO build (a freemius/ folder exists): hexabuilder-pro-<version>.zip, top folder "hexabuilder-pro".
- Free build (no freemius/ folder):       hexabuilder-<version>.zip, top folder "hexabuilder".
Development files (tests, tools, node_modules, git files, README.md) are left out.
The finished ZIP is opened again and checked: a Free ZIP that contains any PRO or licensing file is deleted
and the script fails, so a wrong package can never be uploaded to WordPress.org by mistake.
"""
import os, re, sys, zipfile

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
OUT = os.path.abspath(sys.argv[1]) if len(sys.argv) > 1 else os.path.dirname(ROOT)
SKIP_DIRS = {'tests', 'tools', 'node_modules', '.git', '.github', '.wordpress-org'}
SKIP_FILES = {'.gitignore', '.gitattributes', 'README.md', '.DS_Store'}
PRO_ONLY = re.compile(r'(^|/)(freemius/|src/Widgets/Pro/|src/Pro/|assets/pro/|src/Licensing/(Freemius_Provider|License_Guard)\.php|src/Licensing/freemius-init\.php|assets/widgets/(pricing|posts-grid|price-switch|team|logos|timeline|table|compare|steps|before-after|countdown|switcher|show-more|hotspots|search|posts-grid|post-content|global)\.)')

# Code between "// <test-only>" and "// </test-only>" (fake licence of the automated tests) never ships.
TEST_ONLY = re.compile(r'^[ \t]*// <test-only>\n.*?^[ \t]*// </test-only>\n', re.M | re.S)


def content(path):
    with open(path, 'rb') as f:
        data = f.read()
    if path.endswith('.php') and b'<test-only>' in data:
        data = TEST_ONLY.sub('', data.decode('utf-8')).encode('utf-8')
    return data


header = open(os.path.join(ROOT, 'hexabuilder.php'), encoding='utf-8').read()
version = re.search(r'^\s*\*\s*Version:\s*(\S+)', header, re.M).group(1)
const = re.search(r"define\(\s*'HEXA_VERSION',\s*'([^']+)'", header).group(1)
stable = re.search(r'^Stable tag:\s*(\S+)', open(os.path.join(ROOT, 'readme.txt'), encoding='utf-8').read(), re.M).group(1)
if not (version == const == stable):
    sys.exit(f'Version mismatch: header {version}, HEXA_VERSION {const}, readme Stable tag {stable}')

pro = os.path.isdir(os.path.join(ROOT, 'freemius'))
top = 'hexabuilder-pro' if pro else 'hexabuilder'
target = os.path.join(OUT, f'{top}-{version}.zip')
if os.path.exists(target):
    os.remove(target)

with zipfile.ZipFile(target, 'w', zipfile.ZIP_DEFLATED) as z:
    for d, dirs, files in os.walk(ROOT):
        rel = os.path.relpath(d, ROOT)
        # Never walk into the output folder when it lies inside the plugin (e.g. "dist" in CI):
        # the ZIP would try to pack itself while it grows and the build would never finish.
        dirs[:] = [x for x in dirs if os.path.abspath(os.path.join(d, x)) != OUT]
        dirs[:] = sorted(x for x in dirs if not (rel == '.' and x in SKIP_DIRS) and not (rel == '.' and x == 'languages' and not pro) and x != 'node_modules' and not x.startswith('.git'))
        for f in sorted(files):
            if f in SKIP_FILES and rel == '.':
                continue
            p = os.path.join(d, f)
            name = os.path.join(top, os.path.relpath(p, ROOT))
            info = zipfile.ZipInfo.from_file(p, name)
            info.compress_type = zipfile.ZIP_DEFLATED
            z.writestr(info, content(p))

names = zipfile.ZipFile(target).namelist()
problems = []
if not pro:
    problems += [n for n in names if PRO_ONLY.search(n)]
    problems += [n for n in names if re.search(r'\.(po|mo|pot)$', n)]
else:
    if not any(n.startswith(top + '/freemius/') for n in names):
        problems.append('freemius SDK missing')
zipped = zipfile.ZipFile(target)
problems += [f'{n} contains test-only code' for n in names if n.endswith('.php') and re.search(rb'TEST_LICENSE|<test-only>', zipped.read(n))]
problems += [n for n in names if re.search(r'(^|/)(tests|node_modules)/', n)]
if problems:
    os.remove(target)
    sys.exit('Package check FAILED, ZIP deleted:\n  ' + '\n  '.join(problems[:20]))
print(f'OK  {target}  ({len(names)} files, {"PRO" if pro else "Free"} {version})')
