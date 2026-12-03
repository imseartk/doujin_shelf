(() => {
    'use strict';
    const clean = value => String(value || '').replace(/\s+/g, ' ').trim().slice(0, 300);
    function productUrl(value) {
        try {
            const url = new URL(value, location.href);
            for (const key of [...url.searchParams.keys()]) if (!['product_id','itemCode','tenpo_cd','branch_number'].includes(key)) url.searchParams.delete(key);
            url.hash = '';
            return url.href;
        } catch (_) { return ''; }
    }
    function visible(node) {
        return !!node.getClientRects().length && !node.closest('[hidden],[inert],[aria-hidden="true"]') &&
            getComputedStyle(node).visibility !== 'hidden' && getComputedStyle(node).display !== 'none';
    }
    function control(node) {
        return {tag: node.tagName.toLowerCase(), id: clean(node.id), class: clean(node.className),
            text: clean(node.textContent), visible: visible(node),
            disabled: node.matches(':disabled') || node.hasAttribute('disabled'),
            ariaDisabled: !!node.closest('[aria-disabled="true"]'),
            classDisabled: !!node.closest('.disabled,.disable'),
            pointerEvents: getComputedStyle(node).pointerEvents,
            ancestors: [node.parentElement, node.parentElement?.parentElement].filter(Boolean).map(p => ({tag:p.tagName.toLowerCase(), id:clean(p.id), class:clean(p.className)}))};
    }
    function elements(selector) {
        return [...document.querySelectorAll(selector)].filter(node =>
            !node.matches('script,style,input,textarea,select') &&
            !node.closest('form[action*="login"],header,nav,footer') &&
            node.getClientRects().length && node.textContent.trim().length <= 300
        ).slice(0, 60).map(node => ({
            tag: node.tagName.toLowerCase(), id: clean(node.id), class: clean(node.className),
            text: clean(node.textContent),
            value: node.getAttribute('itemprop') === 'price' ? clean(node.getAttribute('content')) : undefined
        }));
    }
    function products(value, output = [], depth = 0) {
        if (!value || typeof value !== 'object' || depth > 12 || output.length >= 8) return output;
        if ([value['@type']].flat().includes('Product')) {
            output.push({name: clean(value.name), sku: clean(value.sku), url: value.url ? productUrl(value.url) : '',
                offers: [value.offers || []].flat().slice(0, 12).map(offer => ({
                    url: offer.url ? productUrl(offer.url) : '',
                    price: clean(offer.price), priceCurrency: clean(offer.priceCurrency),
                    availability: clean(offer.availability), seller: clean(offer.seller?.name)
                }))});
        } else {
            for (const child of Object.values(value)) products(child, output, depth + 1);
        }
        return output;
    }
    async function capture() {
        const structured = [];
        for (const node of document.querySelectorAll('script[type="application/ld+json"]')) {
            if (node.textContent.length > 300000) continue;
            try { products(JSON.parse(node.textContent), structured); } catch (_) { /* Invalid shop JSON is not evidence. */ }
        }
        const snapshot = {
            schemaVersion: 3,
            canonical: productUrl(document.querySelector('link[rel="canonical"]')?.href || location.href),
            title: clean(document.title), headings: elements('h1'),
            prices: elements('[class*="price" i],[id*="price" i],[itemprop="price"]'),
            stock: elements('[class*="stock" i],[id*="stock" i],[class*="zaiko" i],[class*="inventory" i],[itemprop="availability"]'),
            purchase: elements('button,[role="button"],a[class*="cart" i]').filter(node => /cart|\u30ab\u30fc\u30c8|\u5728\u5eab|\u54c1\u5207|\u58f2\u308a\u5207/i.test(node.text)),
            structured,
            challenge: !!document.querySelector('#challenge-running,#challenge-stage,form#challenge-form'),
        };
        if (/(^|\.)suruga-ya\.jp$/.test(location.hostname)) {
            if (location.pathname === '/search') {
                snapshot.search = {
                    query: new URL(location.href).searchParams.get('search_word'),
                    items: [...document.querySelectorAll('a[href]')].filter(a => visible(a) && !a.closest('header,nav,footer') &&
                        new URL(a.href).origin === location.origin && /^\/product\/detail\/[A-Za-z0-9]+$/.test(new URL(a.href).pathname))
                        .slice(0, 240).map(a => ({url:productUrl(a.href), title:clean(a.textContent || a.querySelector('img')?.alt)})),
                };
            }
            snapshot.suruga = {
                sellers: [...document.querySelectorAll('a[href]')].filter(a => visible(a) && new URL(a.href).origin === location.origin && /^\/shop\/\d+$/.test(new URL(a.href).pathname))
                    .slice(0, 40).map(a => ({name:clean(a.textContent), code:new URL(a.href).pathname.split('/').pop()})),
                otherUrl: [...document.querySelectorAll('a[href]')].map(a => a.href).find(href => {
                    const u = new URL(href); return u.origin === location.origin && u.pathname === location.pathname.replace('/detail/', '/other/');
                }) || '',
                offers: location.pathname.startsWith('/product/other/') ? [...document.querySelectorAll('tr')].filter(visible).flatMap(row => {
                    const cells = [...row.querySelectorAll(':scope > td')];
                    if (cells.length < 3) return [];
                    const details = [...row.querySelectorAll('a[href]')].filter(a => {
                        const u = new URL(a.href); return u.origin === location.origin && u.pathname === location.pathname.replace('/other/', '/detail/') && /^\d+$/.test(u.searchParams.get('tenpo_cd') || '');
                    });
                    const sellers = [...row.querySelectorAll('a[href]')].filter(a => /^\/shop\/\d+$/.test(new URL(a.href).pathname) && new URL(a.href).origin === location.origin);
                    if (!details.length || !sellers.length) return [];
                    return details.slice(0, 8).flatMap(a => {
                        const u = new URL(a.href), code = u.searchParams.get('tenpo_cd');
                        const seller = sellers.find(s => new URL(s.href).pathname === '/shop/' + code);
                        return seller ? [{url:productUrl(a.href), seller:clean(seller.textContent), seller_code:code, price:clean(cells[0].textContent), visible:true}] : [];
                    });
                }).slice(0, 100) : [],
                buttons: [...document.querySelectorAll('button.btn_buy.cart1')].slice(0, 12).map(control),
                prices: [...document.querySelectorAll('.price-buy')].filter(visible).slice(0, 12).map(control),
                soldOut: [...document.querySelectorAll('p,div,span,strong')].filter(node =>
                    visible(node) && /^(?:\u7533\u3057\u8a33\u3054\u3056\u3044\u307e\u305b\u3093\u3002\s*)?\u54c1\u5207\u308c\u4e2d\u3067\u3059\u3002?$/.test(clean(node.textContent)) &&
                    ![...node.children].some(child => clean(child.textContent) === clean(node.textContent))
                ).slice(0, 8).map(control)
            };
        }
        if (location.hostname === 'order.mandarake.co.jp') {
            const cells = row => [...row.querySelectorAll('td')].map(td => clean(td.textContent));
            const evidence = root => ({
                addcart: [...root.querySelectorAll('.addcart')].map(control),
                soldout: [...root.querySelectorAll('.soldout')].map(control)
            });
            snapshot.mandarake = {
                ready: document.readyState === 'complete',
                listCount: document.querySelectorAll('.other_itemlist').length,
                blockCount: document.querySelectorAll('.other_itemlist .block').length,
                headings: elements('h1'),
                basicinfo: [...document.querySelectorAll('.basicinfo tr')].map(row => ({
                    label: clean(row.querySelector('th')?.textContent), values: cells(row)
                })),
                primary: {
                    addcart: [...document.querySelectorAll('.detail_panel > .operate .addcart')].map(control),
                    soldout: [...document.querySelectorAll('.detail_panel > .operate .soldout')].map(control)
                },
                branches: [...document.querySelectorAll('.other_itemlist .block')].slice(0,100).map(block => ({
                    shop: clean(block.querySelector('.shop')?.textContent),
                    price: clean(block.querySelector('.price')?.textContent),
                    visible: visible(block), ...evidence(block),
                    urls: [...block.querySelectorAll('a[href]')].map(a => productUrl(a.href)).filter(href => {
                        try {const u=new URL(href);return u.hostname===location.hostname && u.pathname==='/order/detailPage/item' && u.searchParams.has('itemCode');}catch(_){return false;}
                    })
                }))
            };
            if (location.pathname === '/order/listPage/list') {
                snapshot.mandarake.structure = {
                    shadows: [...document.querySelectorAll('*')].filter(n=>n.shadowRoot).map(n=>({tag:n.tagName,id:n.id,html:n.shadowRoot.innerHTML.slice(0,12000)})),
                    links: [...document.querySelectorAll('a[href]')].slice(-80).map(a=>({href:a.getAttribute('href'),text:clean(a.textContent)})),
                    images: [...document.querySelectorAll('img')].slice(-12).map(i=>({alt:i.alt,parent:i.parentElement.outerHTML.slice(0,2000)})),
                    containers: [...document.querySelectorAll('[class*="item"],[id*="item"],[class*="result"],[id*="result"]')].slice(0,60).map(n=>({tag:n.tagName,id:n.id,class:n.className,text:clean(n.textContent)}))
                };
                snapshot.mandarake.searchLinks = [...document.querySelectorAll('a[href]')].filter(a => /item|detail/i.test(a.getAttribute('href')))
                    .slice(0,40).map(a=>({href:a.getAttribute('href'),text:clean(a.textContent),visible:visible(a)}));
                snapshot.mandarake.searchCards = [...document.querySelectorAll('[onclick]')].filter(n=>/itemCode|detailPage/.test(n.getAttribute('onclick')))
                    .slice(0,40).map(n=>({tag:n.tagName,class:n.className,click:n.getAttribute('onclick'),text:clean(n.textContent),html:n.outerHTML.slice(0,4000)}));
                snapshot.mandarake.frames=[...document.querySelectorAll('iframe')].map(f=>f.src);
                snapshot.mandarake.imageCards=[...document.querySelectorAll('img')].filter(i=>/Breast/i.test(i.alt)).slice(0,4).map(i=>i.parentElement.parentElement.outerHTML.slice(0,6000));
                snapshot.mandarake.search = [...document.querySelectorAll('a[href]')].filter(a => visible(a) && !a.closest('header,nav,footer')).flatMap(a => {
                    const u=new URL(a.href);
                    return u.hostname===location.hostname && u.pathname==='/order/detailPage/item' && /^\d+$/.test(u.searchParams.get('itemCode') || '')
                        ? [{url:productUrl(a.href), title:clean(a.textContent).trim() || clean(a.querySelector('img')?.alt)}] : [];
                }).slice(0,240);
            }
        }
        try { await chrome.runtime.sendMessage({kind: 'product-dom', snapshot}); } catch (_) { /* Browser may be closing. */ }
    }
    capture();
    setInterval(capture, 5000);
})();
