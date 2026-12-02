"""
tools/build_online_package.py - makes the folder to upload to the online PHP host
---------------------------------------------------------------------------------
Free hosting (InfinityFree) runs the same PHP + MySQL code as XAMPP, but:
  - every file must be 10 MB or smaller, so the 32 MB homepage video is NOT
    uploaded; the online site plays it from the Vercel copy instead;
  - the database is imported into the host's own database (its name is given
    by the host), so the SQL file must not create or choose "binirayan_db".

Creates (both are in .gitignore, never on GitHub):
  deploy/htdocs/              -> upload everything inside it to the host's htdocs
  deploy/hosting_import.sql   -> import it in the host's phpMyAdmin

Run (XAMPP's MySQL must be running):
    python tools/build_online_package.py
"""
import os
import shutil
import subprocess

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
OUT = os.path.join(ROOT, 'deploy')
HTDOCS = os.path.join(OUT, 'htdocs')

# The big homepage video stays on Vercel (free hosting limit: 10 MB per file)
HERO = 'videos/AQOSZ5Fg8iqethlPfujHWCHJHyvoBMXc-Txc7EnBqqzMu2zer3rrdjMPtLD4QlLLPfjqqT_mi5d4WasRpg8IAdEPWCwUmsXO5P-QvSBqZXLWsA.mp4'
HERO_ONLINE = 'https://binirayan-festival.vercel.app/' + HERO

# Folders/files the online site needs
INCLUDE = ['index.php', 'index.html', 'html', 'css', 'js', 'php', 'includes',
           'images', 'audio', 'videos', 'uploads', 'data']
SKIP_FILES = {HERO.replace('/', os.sep), os.path.join('includes', 'config.local.php')}

# 1. Fresh copy of the website files
shutil.rmtree(HTDOCS, ignore_errors=True)
for item in INCLUDE:
    src = os.path.join(ROOT, item)
    dst = os.path.join(HTDOCS, item)
    if os.path.isdir(src):
        shutil.copytree(src, dst, ignore=lambda d, names: [
            n for n in names
            if os.path.relpath(os.path.join(d, n), ROOT) in SKIP_FILES
        ])
    elif os.path.isfile(src):
        os.makedirs(os.path.dirname(dst), exist_ok=True)
        shutil.copy2(src, dst)

# 2. The homepage's default video points to the Vercel copy
page = os.path.join(HTDOCS, 'html', 'index.html')
with open(page, encoding='utf-8') as f:
    html = f.read()
html = html.replace('src="../' + HERO + '"', 'src="' + HERO_ONLINE + '"')
with open(page, 'w', encoding='utf-8', newline='') as f:
    f.write(html)

# 3. Database for the host: tables + data, without CREATE DATABASE / USE
#    (skipped when XAMPP's MySQL is not running; the website files are still ready)
result = subprocess.run(
    [r'C:\xampp\mysql\bin\mysqldump.exe', '-uroot', '--add-drop-table', 'binirayan_db'],
    capture_output=True, text=True, encoding='utf-8',
)
if result.returncode == 0:
    dump = result.stdout + (
        "\n-- Online host: the homepage video is played from the Vercel copy\n"
        f"UPDATE videos SET file = '{HERO_ONLINE}' WHERE file = '{HERO}';\n"
    )
    with open(os.path.join(OUT, 'hosting_import.sql'), 'w', encoding='utf-8', newline='') as f:
        f.write(dump)
    print('deploy/hosting_import.sql ready')
else:
    print('MySQL is not running: hosting_import.sql was NOT made (website files are ready)')

# 4. Report: biggest files (each must be 10 MB or smaller)
biggest = []
for d, _, names in os.walk(HTDOCS):
    for n in names:
        p = os.path.join(d, n)
        biggest.append((os.path.getsize(p), os.path.relpath(p, HTDOCS)))
biggest.sort(reverse=True)
count = len(biggest)
print(f'deploy/htdocs: {count} files, biggest: {biggest[0][1]} ({biggest[0][0] / 1048576:.1f} MB)')
too_big = [p for s, p in biggest if s > 10 * 1048576]
print('Files over 10 MB:', too_big or 'none')
