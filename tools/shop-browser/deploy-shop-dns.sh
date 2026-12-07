#!/bin/bash
set -euo pipefail
cd /var/www/html/doujin
test "$(readlink -f /etc/resolv.conf)" = /run/systemd/resolve/stub-resolv.conf
install -d -m 755 /opt/doujin-shop-browser/dns /etc/systemd/system/doujin-shop-browser.service.d
# Both isolated services use the same public resolver settings, with separate mounts.
install -m 644 tools/shop-browser/ticket-dns/resolv.conf /opt/doujin-shop-browser/dns/resolv.conf
install -m 644 tools/shop-browser/ticket-dns/stub-resolv.conf /opt/doujin-shop-browser/dns/stub-resolv.conf
install -m 644 tools/shop-browser/shop-dns.conf /etc/systemd/system/doujin-shop-browser.service.d/dns.conf
systemctl daemon-reload
systemctl restart doujin-shop-browser
for attempt in $(seq 1 20); do
    pid=$(systemctl show doujin-shop-browser -p MainPID --value)
    if nsenter -t "$pid" -m -r -- grep -q '^nameserver 1.1.1.1$' /etc/resolv.conf; then break; fi
    sleep 1
done
nsenter -t "$pid" -m -r -- grep -q '^nameserver 1.1.1.1$' /etc/resolv.conf
nsenter -t "$pid" -m -r -- cat /etc/resolv.conf
systemctl is-active doujin-shop-browser doujin-ticket-browser
