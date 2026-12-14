#!/bin/bash
set -euo pipefail
cd /var/www/html/doujin/tools/shop-browser
dest=/opt/doujin-fanza-browser
id doujin-fanza >/dev/null 2>&1 || useradd --system --home /var/lib/doujin-fanza-browser --shell /usr/sbin/nologin doujin-fanza
install -d -m755 "$dest"
install -m644 fanza_server.py /opt/doujin-ticket-browser/{server,native_host}.py "$dest/"
python3 - <<'PY'
from pathlib import Path
src = Path('/opt/doujin-ticket-browser/native_server.py').read_text(encoding='utf8')
assert src.count("'--incognito', ") == 1
src = src.replace("'--incognito', ", '').replace('/run/doujin-ticket-browser','/run/doujin-fanza-browser')
# Let Chrome flush profile data before the existing process-group kill fallback.
src = src.replace('os.killpg(self.process.pid, signal.SIGTERM)', 'self.process.terminate()')
Path('/opt/doujin-fanza-browser/native_server.py').write_text(src,encoding='utf8')
unit = Path('/etc/systemd/system/doujin-ticket-browser.service').read_text(encoding='utf8')
unit = unit.replace('doujin-ticket','doujin-fanza').replace('ticket_server.py','fanza_server.py').replace('TicketPay','FANZA')
unit += '\n[Service]\nBindReadOnlyPaths=\nBindReadOnlyPaths=/opt/doujin-ticket-browser/dns:/run/systemd/resolve\n'
Path('/etc/systemd/system/doujin-fanza-browser.service').write_text(unit,encoding='utf8')
PY
systemctl daemon-reload
systemctl enable doujin-fanza-browser
systemctl restart doujin-fanza-browser
