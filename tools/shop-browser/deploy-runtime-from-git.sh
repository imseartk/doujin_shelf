#!/bin/bash
set -euo pipefail
# Run only after a clean production git pull. Preserve profiles and signing key.
repo=/var/www/html/doujin
root=/opt/doujin-shop-browser
backup=/var/backups/doujin-browser-runtime-$(date +%Y%m%d-%H%M%S)
test -z "$(git -c safe.directory="$repo" -C "$repo" diff HEAD --name-only)"
test -f "$root/private/dom-extension.pem"
install -d -m 700 "$backup"
cp -a "$root/extension" "$root/extension.crx" "$root/native_host.py" "$root/server.py" "$root/native_server.py" "$backup/"
for file in server.py native_server.py native_host.py register-extension.py; do
    install -m 755 "$repo/tools/shop-browser/$file" "$root/$file"
done
for file in capture.js background.js manifest.json; do
    install -m 644 "$repo/tools/shop-browser/extension/$file" "$root/extension/$file"
done
build=$(mktemp -d /var/lib/doujin-shop-browser/dom-build.XXXXXX)
install -d -m 700 -o doujin-browser -g www-data "$build/extension"
cp "$root/extension/"* "$build/extension/"
install -m 600 -o doujin-browser -g www-data "$root/private/dom-extension.pem" "$build/key.pem"
chown -R doujin-browser:www-data "$build"
runuser -u doujin-browser -- env HOME=/var/lib/doujin-shop-browser xvfb-run -a google-chrome-stable --no-first-run --no-message-box --pack-extension="$build/extension" --pack-extension-key="$build/key.pem"
install -m 644 "$build/extension.crx" "$root/extension.crx"
python3 "$root/register-extension.py"
rm -f "$build/key.pem"
systemctl restart doujin-shop-browser
for i in $(seq 1 20); do test ! -S /run/doujin-shop-browser/agent.sock || break; sleep 1; done
test -S /run/doujin-shop-browser/agent.sock
systemctl is-active doujin-shop-browser
echo "Runtime backup: $backup"
