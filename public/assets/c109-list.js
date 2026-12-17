(() => {
    const hall=document.querySelector('.c109-filters [name="hall"]');
    const block=document.querySelector('.c109-filters [name="block"]');
    if(hall && block) {
        const options=[...block.options].map(option=>option.cloneNode(true));
        function filterBlocks(reset) {
            const selected=block.value;
            const available=options.filter(option=>!option.value || !hall.value || option.dataset.halls.split('|').includes(hall.value));
            // Keep an explicit incompatible URL filter visible until the user changes halls.
            if(!reset && selected && !available.some(o=>o.value===selected))available.push(...options.filter(o=>o.value===selected));
            block.replaceChildren(...available.map(o=>o.cloneNode(true)));
            block.value=available.some(o=>o.value===selected)?selected:'';
        }
        filterBlocks(false);hall.addEventListener('change',()=>filterBlocks(true));
    }
    const rows=[...document.querySelectorAll('tr[data-booth-id]')];
    const csrf=document.querySelector('#c109-csrf input');
    const dialog=document.querySelector('#c109-image-dialog');
    if (!csrf || !dialog) return;
    document.querySelectorAll('.c109-cut-button').forEach(button=>button.addEventListener('click',()=>{
        const source=button.querySelector('img'), image=dialog.querySelector('img');
        image.src=source.src;image.alt=source.alt;dialog.showModal();
    }));
    dialog.addEventListener('click',event=>{if(event.target===dialog){const r=dialog.getBoundingClientRect();if(event.clientX<r.left||event.clientX>r.right||event.clientY<r.top||event.clientY>r.bottom)dialog.close();}});
    // Only send the next POST once the previous response has rotated the CSRF token.
    let queue=Promise.resolve();
    function post(url,data) {
        const task=queue.then(async ()=>{
            data.set(csrf.name,csrf.value);
            const response=await fetch(url,{method:'POST',body:data,headers:{'X-Requested-With':'XMLHttpRequest'}});
            const result=await response.json();
            if(result.csrf) {
                csrf.value=result.csrf;
                document.querySelectorAll(`input[name="${csrf.name}"]`).forEach(input=>input.value=result.csrf);
            }
            if(!response.ok) throw new Error(result.message || '更新失敗，請重新整理後再試。');
            return result;
        });
        queue=task.catch(()=>{});
        return task;
    }
    const notices=document.querySelector('#c109-notices');
    notices?.addEventListener('submit',async event=>{
        event.preventDefault();
        if(notices.getAttribute('aria-busy')==='true')return;
        const error=document.querySelector('#c109-notice-error');
        error.hidden=true;
        notices.setAttribute('aria-busy','true');
        const buttons=notices.querySelectorAll('button');
        buttons.forEach(b=>b.disabled=true);
        try {
            const result=await post(event.target.action,new FormData(event.target));
            if(typeof result.html!=='string')throw new Error();
            notices.innerHTML=result.html;
        } catch {
            error.textContent='通知更新失敗，請重試或重新整理頁面。';
            error.hidden=false;
        } finally {
            notices.removeAttribute('aria-busy');
            buttons.forEach(b=>b.disabled=false);
        }
    });
    let busy=false;
    async function save(row, trackOnly=false) {
        if(busy)return;
        busy=true;
        const controls=rows.flatMap(r=>[...r.querySelectorAll('button,input,select,textarea')]);
        controls.forEach(c=>c.disabled=true);
        const status=row.querySelector('.c109-save-status');status.textContent='儲存中…';
        const data=new FormData();
        data.append('action',trackOnly?'track':(row.dataset.circleId==='0'?'bind':'save'));
        data.append('circle_id',row.dataset.circleId);
        if(!trackOnly) {
            data.append('priority',row.querySelector('[data-field="priority"]').value);
            data.append('note',row.querySelector('[data-field="note"]').value);
        }
        try {
            const result=await post(`/c109/circles/${row.dataset.boothId}/preferences`,data);
            if(!result.circle)throw new Error(result.message || '儲存失敗，請重新整理後再試。');
            const circle=result.circle;
            rows.filter(r=>r.dataset.circleId===String(circle.id)||result.booth_ids.includes(Number(r.dataset.boothId))).forEach(r=>{
                r.dataset.circleId=String(circle.id);
                r.querySelectorAll('.c109-editor').forEach(el=>el.hidden=false);
                const toggle=r.querySelector('[data-field="is_tracked"]');
                toggle.classList.toggle('primary',circle.is_tracked);
                toggle.classList.toggle('ghost',!circle.is_tracked);
                toggle.setAttribute('aria-pressed',String(circle.is_tracked));
                toggle.textContent=circle.is_tracked?'追蹤中':'未追蹤';
                if(!trackOnly) {
                    r.querySelector('[data-field="priority"]').value=circle.priority;
                    r.querySelector('[data-field="note"]').value=circle.note;
                }
                r.querySelector('.c109-save').textContent='儲存';
                r.querySelector('.c109-save-status').textContent=trackOnly?'追蹤狀態已儲存':'已儲存';
                r.classList.remove('c108-row-tracked','c108-row-known','c108-row-unknown');
                r.classList.add(circle.is_tracked?'c108-row-tracked':'c108-row-known');
            });
            if(result.summary)document.querySelectorAll('.c108-summary strong').forEach((el,i)=>el.textContent=Number(result.summary[['total','known','tracked'][i]]).toLocaleString());
        }catch(error){status.textContent=error.message;}
        finally{busy=false;controls.forEach(c=>c.disabled=false);}
    }
    rows.forEach(row=>{
        row.querySelector('.c109-save').addEventListener('click',()=>save(row));
        row.querySelector('[data-field="is_tracked"]').addEventListener('click',()=>save(row,true));
    });
})();
