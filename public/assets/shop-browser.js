(() => {
    'use strict';
    const form = document.querySelector('#browser-form');
    if (!form) return;
    const site = document.querySelector('#browser-site');
    const product = document.querySelector('#browser-product');
    const options = [...product.options].map(option => option.cloneNode(true));
    const canvas = document.querySelector('#browser-screen');
    const ctx = canvas.getContext('2d');
    const status = document.querySelector('#browser-status');
    const result = document.querySelector('#browser-result');
    const read = document.querySelector('#browser-read');
    const close = document.querySelector('#browser-close');
    const batch = document.querySelector('#melon-batch');
    const stop = document.querySelector('#melon-stop');
    let running = false, stopped = false;
    const startPayload = value => value.startsWith('sample:')
        ? {action:'start', sample_id:value.slice(7)} : {action:'start', source_id:value};
    let active = false, polling = false, busy = false, chain = Promise.resolve(), dragging = false, lastMove = 0;
    function filter() {
        const mandarake = site.value === 'Mandarake';
        const suruga = site.value === '駿河屋' || mandarake;
        document.querySelector('#suruga-target').hidden = mandarake;
        document.querySelector('#suruga-workflow').hidden = !suruga;
        document.querySelector('#melon-workflow').hidden = suruga;
        product.hidden = suruga;
        read.hidden = suruga;
        document.querySelector('#browser-open').textContent = mandarake ? '開啟 Mandarake 驗證頁' : (suruga ? '開啟駿河屋首頁' : '開啟商品');
        product.replaceChildren(...options.filter(option => option.dataset.site === site.value).map(option => option.cloneNode(true)));
        document.querySelector('#browser-open').disabled = !suruga && !product.options.length;
        batch.disabled = !active || !['Melonbooks','駿河屋'].includes(site.value);
        document.querySelector('#workflow-title').textContent = site.value + ' 批次驗證 SOP';
        document.querySelector('#suruga-rule').hidden = site.value !== '駿河屋';
        const existing = [...product.options].find(o => !o.value.startsWith('sample:'));
        if (existing) product.value = existing.value;
    }
    site.addEventListener('change', filter);
    filter();
    function command(data) {
        const request = async () => {
            const csrf = form.querySelector('input[name*="csrf"]');
            const body = new FormData();
            body.append(csrf.name, csrf.value);
            for (const [key, value] of Object.entries(data)) body.append(key, value);
            const response = await fetch('/tools/shop-browser/command', {method:'POST', body, headers:{'X-Requested-With':'XMLHttpRequest'}});
            const value = await response.json();
            if (value.csrf) csrf.value = value.csrf;
            if (!response.ok || value.error) throw new Error(value.error || '管理登入已逾時，請重新整理');
            return value;
        };
        const next = chain.then(request);
        chain = next.catch(() => {});
        return next;
    }
    function fail(error) { status.textContent = error.message; }
    async function frame() {
        if (!active || polling || busy || document.hidden) return;
        polling = true;
        try {
            const response = await fetch('/tools/shop-browser/frame', {cache:'no-store', headers:{'X-Requested-With':'XMLHttpRequest'}});
            if (!response.ok || !response.headers.get('content-type')?.startsWith('image/jpeg')) throw new Error('畫面已中斷或閒置逾時，請重新開啟商品');
            const bitmap = await createImageBitmap(await response.blob());
            ctx.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
            bitmap.close();
        } catch (error) { active = false; read.disabled = true; fail(error); }
        finally { polling = false; }
    }
    setInterval(frame, 1200);
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (busy || (!['駿河屋','Mandarake'].includes(site.value) && !product.value)) return;
        busy = true; active = false; read.disabled = true; result.hidden = true;
        status.textContent = '正在開啟 AWS 瀏覽器…';
        try {
            const value = await command(site.value === 'Mandarake' ? {action:'mandarake_home'} : (site.value === '駿河屋' ? {action:'suruga_home'} : startPayload(product.value)));
            active = true; read.disabled = value.read_supported === false; close.disabled = false;
            document.querySelector('#suruga-sources').disabled = false;
            document.querySelector('#suruga-wishlist').disabled = false;
            batch.disabled = !['Melonbooks','駿河屋'].includes(site.value);
            status.textContent = (value.warning ? '載入尚未完成，請查看畫面：' : 'AWS 瀏覽器：') + value.url;
            if (value.mode === 'native') {
                status.textContent = 'AWS Chrome（人工操作、DOM 唯讀擷取）：' + value.url;
            }
        } catch (error) { fail(error); }
        finally { busy = false; frame(); }
    });
    const labels = {available:'有貨', unavailable:'缺貨', verification:'仍需要驗證', identity:'無法核對商品或分店', seller:'缺少分店識別', unknown:'尚無法辨識價格與庫存', unsupported:'尚未支援的網址'};
    labels.dom_observed = '已擷取 DOM 候選元素（尚未判定價格或庫存）';
    labels.dom_pending = '尚未收到此商品的新 DOM，請待頁面載入後重試';
    labels.excluded_digital = '電子商品，已略過（不建立實體來源）';
    labels.branch_offers = '本館缺貨，已讀取分店報價';
    labels.mandarake_offers = '已核對各分店庫存';
    labels.branch_review = '分店待核對（不視為缺貨）';
    const reasons = {
        unparsed_search:'尚未讀到搜尋商品，請確認年齡驗證或搜尋頁內容',
        search_rewritten:'店家改寫了搜尋條件，未更新來源',
        branch_not_listed:'未找到同名分店，請核對下列實際店名',
        branch_ambiguous:'分店或商品項目不唯一，需核對',
        product_format_unknown:'尚未確認商品為實體版，需人工確認',
        digital_product:'排除電子版',
        unparsed_sellers:'無法完整辨識分店資料，不視為缺貨',
        active_cart_and_offer:'主商品購物車按鈕可用，庫存資料一致',
        main_cart_sold_out:'主商品明確顯示缺貨，庫存資料一致',
        conflicting_stock:'按鈕與庫存資料互相矛盾',
        insufficient_stock:'缺少可確認的庫存證據，不視為缺貨',
        ambiguous_price:'商品價格不唯一或與結構化資料不一致',
        old_snapshot:'需要新版 DOM 擷取資料'
    };
    read.addEventListener('click', async () => {
        if (busy) return;
        busy = true;
        try {
            const value = await command({action:'read'});
            result.hidden = false;
            result.textContent = (labels[value.result.status] || value.result.status) +
                (value.result.availability === 'preorder' ? '（可預約）' : '') +
                (value.result.price !== undefined ? ' · 原價 ' + (value.old_price === null ? '未填' : '¥'+value.old_price) + ' → 讀取價格 ¥'+value.result.price : '') + ' · 未寫入資料庫';
            status.textContent = '目前頁面：' + value.url;
            if (value.result.reason && reasons[value.result.reason]) {
                result.append(document.createTextNode(' · ' + reasons[value.result.reason]));
            }
            if (value.snapshot) {
                const details = document.createElement('details');
                details.open = true;
                const summary = document.createElement('summary');
                summary.textContent = 'DOM 擷取結果';
                const pre = document.createElement('pre');
                pre.style.whiteSpace = 'pre-wrap';
                pre.style.overflowWrap = 'anywhere';
                pre.style.maxHeight = '28rem';
                pre.style.overflow = 'auto';
                pre.textContent = JSON.stringify(value.snapshot, null, 2);
                details.append(summary, pre);
                result.append(details);
            }
            if (value.diagnostics) {
                const details = document.createElement('details');
                const summary = document.createElement('summary');
                summary.textContent = 'Connection diagnostics';
                const pre = document.createElement('pre');
                pre.style.whiteSpace = 'pre-wrap';
                pre.style.overflowWrap = 'anywhere';
                pre.textContent = JSON.stringify(value.diagnostics, null, 2);
                details.append(summary, pre);
                result.append(details);
            }
        } catch (error) { fail(error); }
        finally { busy = false; }
    });
    close.addEventListener('click', async () => {
        active = false;
        batch.disabled = true;
        try { await command({action:'close'}); status.textContent = '已關閉瀏覽器，平台登入狀態保留'; }
        catch (error) { fail(error); }
        read.disabled = close.disabled = true;
        ctx.clearRect(0,0,canvas.width,canvas.height);
    });
    stop.addEventListener('click', () => { stopped = true; stop.disabled = true; });
    batch.addEventListener('click', async () => {
        if (running || busy || !active || !['Melonbooks','駿河屋'].includes(site.value)) return;
        const samples = document.querySelector('#melon-batch-scope').value === 'samples';
        const queue = options.filter(o => o.dataset.site === site.value && o.value.startsWith('sample:') === samples);
        const list = document.querySelector('#melon-results');
        const progress = document.querySelector('#melon-progress');
        if (!queue.length) { progress.textContent = '沒有可檢查的來源'; return; }
        running = busy = true; stopped = false; list.replaceChildren();
        const controls = [batch, read, close, site, product, document.querySelector('#browser-open'), document.querySelector('#melon-batch-scope')];
        controls.forEach(el => { el.disabled = true; }); stop.disabled = false;
        let done = 0;
        try {
            for (const option of queue) {
                if (stopped) break;
                progress.textContent = `${done + 1} / ${queue.length} · ${option.textContent}`;
                const opened = await command(startPayload(option.value));
                status.textContent = 'AWS Chrome：' + opened.url;
                let value;
                for (let attempt = 0; attempt < 6; attempt++) {
                    await new Promise(resolve => setTimeout(resolve, 5000));
                    if (stopped) break;
                    value = await command({action:'read'});
                    if (value.result.status !== 'dom_pending') break;
                }
                if (stopped) break;
                let parsed = value.result;
                if (parsed.status === 'unavailable' && parsed.next_action === 'suruga_other') {
                    progress.textContent += ' · 本館缺貨，自動查分店';
                    await command({action:'suruga_other'});
                    for (let attempt = 0; attempt < 6; attempt++) {
                        await new Promise(resolve => setTimeout(resolve, 5000));
                        if (stopped) break;
                        value = await command({action:'read'});
                        if (value.result.status !== 'dom_pending') break;
                    }
                    if (stopped) break;
                    parsed = value.result;
                }
                const item = document.createElement('li');
                item.textContent = option.textContent + ' · ' + (labels[parsed.status] || parsed.status) +
                    (parsed.availability === 'preorder' ? '（可預約）' : '') + (parsed.price !== undefined ? ' · ¥' + parsed.price : '') +
                    (parsed.reason && reasons[parsed.reason] ? ' · ' + reasons[parsed.reason] : '');
                list.append(item); done++;
                if (parsed.shop_name) item.append(document.createTextNode(' · 歸屬：' + parsed.shop_name));
                if (parsed.offers) {
                    const offers = document.createElement('ul');
                    for (const offer of parsed.offers) {
                        const entry = document.createElement('li');
                        entry.textContent = `${offer.name} · ¥${offer.price} · ` + ({matched:'已對應店鋪',unmatched:'店鋪清單無此店，略過',ambiguous:'同名店鋪不唯一，待確認'}[offer.match] || '待確認');
                        offers.append(entry);
                    }
                    item.append(offers);
                }
                if (!['available','unavailable','excluded_digital','branch_offers','branch_review'].includes(parsed.status)) {
                    stopped = true;
                    status.textContent = '已暫停，請查看商品頁並完成驗證，或使用讀取結果檢查 DOM。';
                    break;
                }
            }
            progress.textContent = `${stopped ? '已停止' : '完成'} · ${done} / ${queue.length} · 未寫入資料庫`;
        } catch (error) { progress.textContent = '試跑中斷 · 未寫入資料庫'; fail(error); }
        finally {
            running = busy = false; stop.disabled = true;
            controls.forEach(el => { el.disabled = false; });
            frame();
        }
    });
    async function runSuruga(scope) {
        if (!active || busy || running) return;
        const platform=site.value === 'Mandarake' ? 'mandarake' : 'suruga';
        if (!window.confirm(scope === 'sources' ? '更新有貨商品價格，將確認缺貨來源移出購物車？' : '搜尋全部願望清單，將確認有貨的同名商品加入或更新來源？')) return;
        const progress=document.querySelector('#suruga-progress'), list=document.querySelector('#suruga-results');
        const buttons=[...document.querySelectorAll('#suruga-workflow button, #suruga-workflow select'),site,product,close,read,document.querySelector('#browser-open')];
        running=busy=true; stopped=false; list.replaceChildren(); buttons.forEach(b=>b.disabled=true);
        progress.textContent='正在準備清單…';
        document.querySelector('#suruga-stop').disabled=false;
        let done=0, written=0, total=0;
        try {
            const queue=await command({action:platform+'_queue',scope}); total=queue.items.length;
            for (const item of queue.items) {
                if (stopped) break;
                progress.textContent=`${done+1} / ${total} · ${item.title} · 已更新 ${written} 筆來源`;
                let opened=await command({action:platform+'_start',scope,id:item.id,shop_id:document.querySelector('#suruga-target').value});
                let parsed={status:opened.status || 'dom_pending'};
                if (!opened.skip) {
                    for (let stage=0;stage<3;stage++) {
                        for (let attempt=0;attempt<6;attempt++) {
                            await new Promise(r=>setTimeout(r,5000));
                            if(stopped) break;
                            parsed=(await command({action:platform+'_read'})).result;
                            if(parsed.status!=='dom_pending') break;
                        }
                        if(stopped || parsed.status!=='next') break;
                        await command({action:platform+'_follow'});
                    }
                }
                if(stopped) break;
                const entry=document.createElement('li');
                entry.textContent=(item.shop_name ? item.shop_name+' · ' : '')+item.title+' · '+(labels[parsed.status] || ({search_review:'未找到唯一同名商品，待核對',next:'待核對'}[parsed.status]) || parsed.status)+(parsed.price!==undefined?' · ¥'+parsed.price:'');
                if (parsed.reason && reasons[parsed.reason]) entry.append(document.createTextNode(' · '+reasons[parsed.reason]));
                if(['available','unavailable','branch_offers','mandarake_offers'].includes(parsed.status)) {
                    const saved=await command({action:platform+'_apply'}); written+=saved.written;
                    entry.append(document.createTextNode(' · 已更新 '+saved.written+' 筆來源'));
                }
                for(const offer of parsed.offers || []) entry.append(document.createTextNode(` · ${offer.name} ${offer.status==='unavailable'?'缺貨':(offer.price!==undefined?'¥'+offer.price:'')}`));
                for(const offer of parsed.unmatched || []) entry.append(document.createTextNode(` · ${offer.name}：未建檔，略過`));
                list.append(entry);done++;
                if(['verification','dom_pending'].includes(parsed.status) || (platform==='mandarake' && parsed.reason==='unparsed_search')) {stopped=true;break;}
            }
            progress.textContent=`${stopped?'已停止':'完成'} · ${done} / ${total} · 已更新 ${written} 筆來源`;
        } catch(error) {progress.textContent=`已中斷 · ${done} / ${total} · 已更新 ${written} 筆來源`;fail(error);}
        finally {running=busy=false;buttons.forEach(b=>b.disabled=false);document.querySelector('#suruga-stop').disabled=true;frame();}
    }
    document.querySelector('#suruga-sources').addEventListener('click',()=>runSuruga('sources'));
    document.querySelector('#suruga-wishlist').addEventListener('click',()=>runSuruga('wishlist'));
    document.querySelector('#suruga-stop').addEventListener('click',()=>{stopped=true;});
    function input(data) {
        if (active && !busy) command({action:'input', ...data}).then(frame).catch(fail);
    }
    function point(event) {
        const rect = canvas.getBoundingClientRect();
        return {x:Math.max(0,Math.min(1199,(event.clientX-rect.left)*1200/rect.width)), y:Math.max(0,Math.min(799,(event.clientY-rect.top)*800/rect.height))};
    }
    canvas.addEventListener('pointerdown', event => {
        if (!active || busy) return;
        canvas.focus(); canvas.setPointerCapture(event.pointerId); dragging = true;
        input({kind:'down', ...point(event)});
    });
    canvas.addEventListener('pointermove', event => {
        if (dragging && Date.now()-lastMove > 100) { lastMove=Date.now(); input({kind:'move', ...point(event)}); }
    });
    for (const eventName of ['pointerup','pointercancel']) canvas.addEventListener(eventName, event => {
        if (dragging) input({kind:'up', ...point(event)});
        dragging = false;
    });
    canvas.addEventListener('wheel', event => { if (active) { event.preventDefault(); input({kind:'wheel',delta:event.deltaY}); } }, {passive:false});
    canvas.addEventListener('keydown', event => {
        if (!active || event.isComposing) return;
        if (event.ctrlKey && event.key.toLowerCase()==='a') { event.preventDefault(); input({kind:'key',key:'Control+A'}); }
        else if (['Enter','Tab','Backspace','Delete','Escape','ArrowUp','ArrowDown','ArrowLeft','ArrowRight'].includes(event.key)) {
            event.preventDefault(); input({kind:'key',key:event.shiftKey && event.key==='Tab' ? 'Shift+Tab' : event.key});
        } else if (event.key.length===1 && !event.ctrlKey && !event.metaKey) { event.preventDefault(); input({kind:'text',text:event.key}); }
    });
    document.querySelectorAll('[data-key]').forEach(button => button.addEventListener('click', () => input({kind:'key',key:button.dataset.key})));
    document.querySelector('#browser-text-form').addEventListener('submit', event => {
        event.preventDefault();
        const field = document.querySelector('#browser-text');
        input({kind:'text',text:field.value}); field.value='';
    });
})();
