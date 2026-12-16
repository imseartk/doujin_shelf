(() => {
    'use strict';
    const form = document.querySelector('#ticket-form');
    if (!form) return;
    const canvas = document.querySelector('#ticket-screen'), ctx = canvas.getContext('2d');
    const status = document.querySelector('#ticket-status'), open = document.querySelector('#ticket-open');
    const close = document.querySelector('#ticket-close');
    let active = false, busy = false, polling = false, chain = Promise.resolve(), epoch = 0;
    function command(data, onSend) {
        const next = chain.then(async () => {
            if(onSend)onSend();
            const csrf = form.querySelector('input[type=hidden]'), body = new FormData();
            body.append(csrf.name, csrf.value);
            Object.entries(data).forEach(([key, value]) => body.append(key, value));
            const response = await fetch(location.pathname.replace(/\/$/, '') + '/command', {method:'POST',body,cache:'no-store',headers:{'X-Requested-With':'XMLHttpRequest'}});
            const value = await response.json();
            if (value.csrf) csrf.value = value.csrf;
            if (!response.ok || value.error) throw new Error(value.error || 'Session expired. Refresh this page.');
            return value;
        });
        chain = next.catch(() => {});
        return next;
    }
    const fail = error => {status.textContent = error.message;};
    async function frame() {
        if (!active || busy || polling || document.hidden) return;
        polling = true;
        const version = epoch;
        try {
            const response = await fetch(location.pathname.replace(/\/$/, '') + '/frame', {cache:'no-store',headers:{'X-Requested-With':'XMLHttpRequest'}});
            if (!response.ok || !response.headers.get('content-type')?.startsWith('image/jpeg')) throw new Error('Browser disconnected or idle session expired.');
            const bitmap = await createImageBitmap(await response.blob());
            if (active && version === epoch) ctx.drawImage(bitmap,0,0,1200,800);
            bitmap.close();
        } catch (error) {if (version === epoch) {active=false; open.disabled=false; fail(error);}}
        finally {polling=false;}
    }
    setInterval(frame,1200);
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (busy || active) return;
        busy=true; open.disabled=true; epoch++;
        status.textContent='Opening ' + form.dataset.site + '...';
        try {await command({action:'start'}); active=true; close.disabled=false; status.textContent=form.dataset.site + ' | Japan browser';}
        catch(error){fail(error);}
        finally {busy=false; open.disabled=active; frame();}
    });
    close.addEventListener('click', async () => {
        if (busy) return;
        busy=true; active=false; epoch++;
        try {await command({action:'close'}); close.disabled=true; status.textContent=form.dataset.persistent === '1' ? '已關閉，保留瀏覽器設定檔。' : 'Closed. Browser profile cleared.';}
        catch(error){fail(error);}
        finally {busy=false;open.disabled=false;ctx.clearRect(0,0,1200,800);}
    });
    function input(data, onSend) {if(active&&!busy) command(Object.assign(data,{action:'input'}),onSend).then(frame).catch(fail);}
    function point(event) {const r=canvas.getBoundingClientRect();return {x:Math.max(0,Math.min(1199,(event.clientX-r.left)*1200/r.width)),y:Math.max(0,Math.min(799,(event.clientY-r.top)*800/r.height))};}
    const viewport = canvas.parentElement;
    const modes = document.querySelectorAll('.ticket-modes [data-mode]');
    let mode = 'scroll', zoom = 1, gesture;
    function choose(next) {
        mode = next;
        modes.forEach(b=>b.setAttribute('aria-pressed', String(b.dataset.mode===mode)));
    }
    modes.forEach(b=>b.onclick=()=>choose(b.dataset.mode));
    document.querySelector('#ticket-zoom')?.addEventListener('click', event=>{
        const cx=(viewport.scrollLeft+viewport.clientWidth/2)/canvas.offsetWidth;
        const cy=(viewport.scrollTop+viewport.clientHeight/2)/canvas.offsetHeight;
        zoom=zoom%3+1;
        canvas.style.width=zoom*100+'%';
        event.currentTarget.textContent=zoom+'×';
        viewport.scrollTo(cx*canvas.offsetWidth-viewport.clientWidth/2,cy*canvas.offsetHeight-viewport.clientHeight/2);
        choose(zoom===1?'scroll':'pan');
    });
    canvas.addEventListener('pointerdown',e=>{
        if(!active || busy || gesture || !e.isPrimary)return;
        canvas.focus({preventScroll:true});
        canvas.setPointerCapture(e.pointerId);
        const kind=e.pointerType==='touch' || (mode==='pan' && zoom>1) ? mode : 'drag';
        gesture={id:e.pointerId,kind,x:e.clientX,y:e.clientY,anchor:e.clientY,
            left:viewport.scrollLeft,top:viewport.scrollTop,start:point(e),moved:false};
        if(kind==='drag') input({kind:'down',...gesture.start});
    });
    function update(e,g) {
        const dx=e.clientX-g.x, dy=e.clientY-g.y;
        if(g.kind==='drag') {
            // Replace queued movement instead of replaying every stale position.
            if(g.pending) Object.assign(g.pending,point(e));
            else {
                g.pending={kind:'move',...point(e)};
                input(g.pending,()=>{g.pending=null;});
            }
            return;
        }
        if(!g.moved && Math.hypot(dx,dy)<8)return;
        g.moved=true;
        if(g.kind==='pan'){
            viewport.scrollTo(g.left-dx,g.top-dy);
            return;
        }
        const steps=Math.trunc((g.anchor-e.clientY)/32);
        if(!steps)return;
        if(!g.positioned){
            input({kind:'move',...g.start});
            g.positioned=true;
        }
        g.anchor-=steps*32;
        if(g.pending) g.pending.delta+=steps*100;
        else {
            g.pending={kind:'wheel',delta:steps*100};
            input(g.pending,()=>{g.pending=null;});
        }
    }
    canvas.addEventListener('pointermove',e=>{
        if(active && !busy && gesture?.id===e.pointerId) update(e,gesture);
    });
    for(const name of ['pointerup','pointercancel','lostpointercapture'])canvas.addEventListener(name,e=>{
        const g=gesture;
        if(g?.id!==e.pointerId)return;
        gesture=null;
        if(g.kind==='drag') input({kind:'up',...point(e)});
        else if(name==='pointerup' && active && !busy){
            update(e,g);
            if(!g.moved) input({kind:'click',...point(e)});
        }
    });
    canvas.addEventListener('wheel',event=>{if(active){event.preventDefault();input({kind:'wheel',delta:event.deltaY});}},{passive:false});
    canvas.addEventListener('paste', event => {
        if (!active || busy || document.activeElement !== canvas) return;
        event.preventDefault();
        // The agent types keystrokes: never turn pasted line breaks into Enter.
        const text = event.clipboardData?.getData('text/plain')
            .replace(/\r\n|[\r\n\t\u2028\u2029]/g, ' ');
        if (!text) return;
        if (/[\x00-\x1f\x7f]/.test(text) || new TextEncoder().encode(text).length > 2000) {
            status.textContent = '未貼上：文字含控制字元或超過 2000 bytes。';
            return;
        }
        status.textContent = form.dataset.site + ' | Japan browser';
        input({kind:'text', text});
    });
    canvas.addEventListener('keydown',event=>{
        if(!active||event.isComposing)return;
        if(event.ctrlKey&&event.key.toLowerCase()==='a'){event.preventDefault();input({kind:'key',key:'Control+A'});}
        else if(['Enter','Tab','Backspace','Delete','Escape','ArrowUp','ArrowDown','ArrowLeft','ArrowRight'].includes(event.key)){event.preventDefault();input({kind:'key',key:event.shiftKey&&event.key==='Tab'?'Shift+Tab':event.key});}
        else if(event.key.length===1&&!event.ctrlKey&&!event.metaKey){event.preventDefault();input({kind:'text',text:event.key});}
    });
    document.querySelectorAll('[data-key]').forEach(button=>button.addEventListener('click',()=>input({kind:'key',key:button.dataset.key})));
    document.querySelector('#ticket-text-form').addEventListener('submit',event=>{event.preventDefault();const field=document.querySelector('#ticket-text');input({kind:'text',text:field.value});field.value='';});
})();
