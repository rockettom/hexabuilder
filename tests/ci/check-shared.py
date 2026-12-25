#!/usr/bin/env python3
"""Checks that the PRO repository contains the newest shared (Free) code.

Usage: python3 check-shared.py <free-folder> <pro-folder> [allowed-differences.txt]

Every file of the Free plugin must exist in PRO with the same content. The text file lists the paths that
may differ on purpose, one pattern per line (# starts a comment). A listed file that is identical is fine.
"""
import fnmatch, os, sys

free, pro = sys.argv[1:3]
allowed = ['readme.txt', 'README.md', 'CHANGELOG.md', '.github/*', '.wordpress-org/*', 'languages/*', '.gitignore']
if len(sys.argv) > 3:
    with open(sys.argv[3], encoding='utf-8') as f:
        allowed += [l.split('#')[0].strip() for l in f if l.split('#')[0].strip()]

bad = []
for d, dirs, files in os.walk(free):
    dirs[:] = [x for x in dirs if x not in ('.git', 'node_modules')]
    for name in files:
        path = os.path.relpath(os.path.join(d, name), free).replace(os.sep, '/')
        if any(fnmatch.fnmatch(path, a) for a in allowed):
            continue
        other = os.path.join(pro, path)
        if not os.path.exists(other):
            bad.append(f'missing in PRO: {path}')
        elif open(os.path.join(d, name), 'rb').read() != open(other, 'rb').read():
            bad.append(f'differs:        {path}')
if bad:
    print('The PRO code is not in step with the Free code:\n  ' + '\n  '.join(sorted(bad)))
    print('Move the Free change to PRO, or list a deliberate difference in tests/ci/pro-differences.txt.')
    sys.exit(1)
print('Shared code is the same in Free and PRO.')
