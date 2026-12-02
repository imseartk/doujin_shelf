#!/opt/doujin-shop-browser/venv/bin/python
"""Bounded read-only DOM snapshots from the installed extension. No networking."""
import json
import os
import struct
import sys
import tempfile
import time
from pathlib import Path
from urllib.parse import urlsplit, parse_qs, urlencode

ROOT = Path('/var/lib/doujin-shop-browser')


def identity(url):
    p = urlsplit(url)
    if p.scheme != 'https' or p.username or p.password or p.port:
        raise ValueError('Unsupported URL')
    query = parse_qs(p.query)
    if p.hostname in ('www.suruga-ya.jp', 'suruga-ya.jp') and p.path == '/search' and query.get('search_word'):
        site, keys = 'suruga', ['search_word', 'category', 'searchbox', 'page']
    elif p.hostname in ('www.suruga-ya.jp', 'suruga-ya.jp') and any(p.path.startswith(prefix) and p.path.removeprefix(prefix).isascii() and p.path.removeprefix(prefix).isalnum() for prefix in ('/product/detail/', '/product/other/')):
        site, keys = 'suruga', ['tenpo_cd', 'branch_number']
    elif p.hostname in ('www.melonbooks.co.jp', 'melonbooks.co.jp') and p.path == '/detail/detail.php' and query.get('product_id', [''])[0].isdigit():
        site, keys = 'melon', ['product_id']
    elif p.hostname == 'order.mandarake.co.jp' and p.path == '/order/listPage/list' and query.get('keyword'):
        site, keys = 'mandarake', ['categoryCode','keyword','page']
    elif p.hostname == 'order.mandarake.co.jp' and p.path == '/order/detailPage/item' and query.get('itemCode', [''])[0].isdigit():
        site, keys = 'mandarake', ['itemCode']
    else:
        raise ValueError('Unsupported product')
    safe_query = urlencode({key: query[key][0] for key in keys if key in query})
    return site, 'https://' + p.hostname + p.path + ('?' + safe_query if safe_query else '')


def matches_snapshot(actual_url, expected_url):
    actual, expected = identity(actual_url), identity(expected_url)
    if actual == expected:
        return True
    a, e = urlsplit(actual[1]), urlsplit(expected[1])
    aq, eq = parse_qs(a.query), parse_qs(e.query)
    if actual[0] == expected[0] == 'suruga' and a.hostname == e.hostname and a.path == e.path == '/search':
        # Surugaya rewrites straight apostrophes in search terms to typographic ones.
        def search_query(query):
            return {key: [value.translate(str.maketrans({'\u2018': "'", '\u2019': "'", '\uff07': "'"}))
                          if key == 'search_word' else value for value in values]
                    for key, values in query.items()}
        return search_query(aq) == search_query(eq)
    # The main store may select a default offer when none was requested.
    return (actual[0] == expected[0] == 'suruga' and a.hostname == e.hostname
            and a.path == e.path and a.path.startswith('/product/detail/')
            and not aq.get('tenpo_cd') and not eq.get('tenpo_cd')
            and 'branch_number' not in eq
            and aq.get('branch_number', [''])[0].isdigit())


def main():
    header = sys.stdin.buffer.read(4)
    if len(header) != 4: return
    size = struct.unpack('<I', header)[0]
    if not 0 < size <= 128000: return
    payload = sys.stdin.buffer.read(size)
    if len(payload) != size: return
    data = json.loads(payload)
    site, url = identity(data['url'])
    allowed = ('schemaVersion', 'canonical', 'suruga', 'mandarake', 'search', 'title', 'headings', 'prices', 'stock', 'purchase', 'structured', 'challenge')
    snapshot = {key: data[key] for key in allowed if key in data}
    snapshot.update(url=url, captured_at=time.time())
    fd, temp = tempfile.mkstemp(prefix='dom-', dir=ROOT)
    try:
        with os.fdopen(fd, 'w', encoding='utf-8') as output:
            json.dump(snapshot, output, ensure_ascii=False)
        os.replace(temp, ROOT / ('dom-' + site + '.json'))
    finally:
        Path(temp).unlink(missing_ok=True)
    reply = b'{"ok":true}'
    sys.stdout.buffer.write(struct.pack('<I', len(reply)) + reply)
    sys.stdout.buffer.flush()


if __name__ == '__main__':
    try:
        main()
    except Exception:
        # Native messaging stdout is a protocol, never a debug log.
        sys.exit(1)
