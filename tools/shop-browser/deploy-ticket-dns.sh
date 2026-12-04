#!/bin/bash
set -euo pipefail
cd /var/www/html/doujin
test "$(readlink -f /etc/resolv.conf)" = /run/systemd/resolve/stub-resolv.conf
install -d -m 755 /opt/doujin-ticket-browser/dns /etc/systemd/system/doujin-ticket-browser.service.d
install -m 644 tools/shop-browser/ticket-dns/resolv.conf /opt/doujin-ticket-browser/dns/resolv.conf
install -m 644 tools/shop-browser/ticket-dns/stub-resolv.conf /opt/doujin-ticket-browser/dns/stub-resolv.conf
install -m 644 tools/shop-browser/ticket-dns.conf /etc/systemd/system/doujin-ticket-browser.service.d/dns.conf
systemctl daemon-reload
systemctl restart doujin-ticket-browser
pid=$(systemctl show doujin-ticket-browser -p MainPID --value)
nsenter -t "$pid" -m -r -- cat /etc/resolv.conf
nsenter -t "$pid" -m -r -- grep -q '^nameserver 1.1.1.1$' /etc/resolv.conf
systemctl is-active doujin-ticket-browser doujin-shop-browser
