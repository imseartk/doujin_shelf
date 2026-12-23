(() => {
    const dialog = document.querySelector('#work109');
    const photo = document.querySelector('#work109-photo');
    const list = dialog.querySelector('.work109-list');
    const large = photo.querySelector('img');
    const pending = new WeakMap();
    const yen = new Intl.NumberFormat('ja-JP');

    for (const box of [dialog, photo]) {
        box.querySelector('button').onclick = () => box.close();
        box.onclick = event => {
            if (event.target === box) box.close();
        };
    }
    photo.onclose = () => {
        large.removeAttribute('src');
        large.classList.remove('expanded');
    };
    large.onclick = () => large.classList.toggle('expanded');
    dialog.onclose = () => pending.get(list)?.abort();

    function append(parent, tag, text, cls) {
        const el = document.createElement(tag);
        el.textContent = text;
        if (cls) el.className = cls;
        parent.append(el);
        return el;
    }

    function render(parent, item) {
        const card = append(parent, 'article', '', 'work109-card');
        const title = item.name || '未命名作品';
        if (item.image_url) {
            const button = append(card, 'button', '', 'work109-thumb');
            button.type = 'button';
            button.setAttribute('aria-label', '查看大圖：' + title);
            if (dialog.dataset.hidden === '1') {
                button.textContent = '查看圖片';
            } else {
                const img = append(button, 'img', '');
                img.alt = title;
                img.loading = 'lazy';
                img.src = item.image_url;
            }
            button.onclick = () => {
                large.alt = title;
                large.src = item.image_url;
                photo.showModal();
                photo.scrollTo(0, 0);
            };
        }
        const body = append(card, 'div', '');
        const meta = append(body, 'div', '', 'work109-meta');
        if (item.menu || item.menu_reference) append(meta, 'span', item.menu ? 'お品書' : '內文提及お品書', 'menu');
        if (item.new_book) append(meta, 'span', '新刊');
        append(meta, 'strong', item.price == null ? '未標價' : '¥' + yen.format(item.price));
        append(body, 'strong', title);
        const details = [item.size, item.page && item.page + 'P', item.r18 && 'R18', item.update_date?.slice(0, 10)].filter(Boolean);
        append(body, 'div', details.join(' · '), 'muted');
        if (item.introduction) {
            const intro = append(body, 'p', '');
            for (const part of item.introduction.split(/(https?:\/\/[^\s<>"「」]+)/g)) {
                if (/^https?:\/\//.test(part)) {
                    const link = append(intro, 'a', part);
                    link.href = part;
                    link.target = '_blank';
                    link.rel = 'noopener noreferrer';
                } else intro.append(part);
            }
        }
    }

    async function load(parent, id) {
        pending.get(parent)?.abort();
        const controller = new AbortController();
        pending.set(parent, controller);
        parent.hidden = false;
        const slot = document.createElement('div');
        parent.replaceChildren(slot);
        slot.textContent = '讀取作品中…';
        try {
            const res = await fetch('/c109/works/' + encodeURIComponent(id), {signal:controller.signal});
            if (!res.ok) throw Error();
            const {items} = await res.json();
            slot.textContent = items.length ? '' : '此攤位尚無登記作品。';
            for (const item of items) render(slot, item);
        } catch (error) {
            if (controller.signal.aborted) return;
            slot.textContent = '作品讀取失敗。';
            const retry = append(slot, 'button', '重試', 'button small ghost');
            retry.type = 'button';
            retry.onclick = () => load(parent, id);
        }
    }
    window.C109Works = {load};
    document.addEventListener('click', event => {
        const button = event.target.closest('.work109-open');
        if (!button) return;
        dialog.querySelector('strong').textContent = button.dataset.workTitle;
        load(list, button.dataset.workId);
        dialog.showModal();
        dialog.scrollTop = 0;
    });
})();
