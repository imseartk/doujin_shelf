#!/bin/bash
set -euo pipefail
# Preserve unrelated jobs and keep the previous C108 task disabled.
python3 - <<'PY'
import datetime,pathlib,subprocess
r=subprocess.run(['crontab','-u','artick','-l'],capture_output=True,text=True,check=True)
job='0 9 * * * cd /var/www/html/doujin && /usr/bin/flock -n writable/c109-updates.lock php spark circlems:check-c109-updates --event 240 >> writable/logs/c109-updates.log 2>&1'
lines=[]
for line in r.stdout.splitlines():
    if not line.lstrip().startswith('#'):
        if 'circlems:check-c109-updates' in line:
            continue
        if 'circlems:check-c108-updates' in line:
            line='# Disabled C108: '+line
    lines.append(line)
updated='\n'.join(lines+[job])+'\n'
if updated!=r.stdout:
    backup=pathlib.Path('/var/backups/c109-line-cron-'+datetime.datetime.now().strftime('%Y%m%d-%H%M%S'))
    backup.write_text(r.stdout,encoding='utf-8');backup.chmod(0o600)
    subprocess.run(['crontab','-u','artick','-'],input=updated,text=True,check=True)
current=subprocess.run(['crontab','-u','artick','-l'],capture_output=True,text=True,check=True).stdout
assert current.count(job)==1
assert not any('circlems:check-c108-updates' in l and not l.lstrip().startswith('#') for l in current.splitlines())
print('Enabled C109 daily at 09:00 server time; C108 remains disabled.')
PY
systemctl is-active cron
