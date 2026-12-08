(() => {
    const rows=[...document.querySelectorAll('tr[data-booth-id]')];
    const csrf=document.querySelector('#c109-csrf input');
    const dialog=document.querySelector('#c109-image-dialog');
    if (!csrf || !dialog) return;
    document.querySelectorAll('.c109-cut-button').forEach(button=>button.addEventListener('click',()=>{
        const source=button.querySelector('img'), image=dialog.querySelector('img');
        image.src=source.src;image.alt=source.alt;dialog.showModal();
    }));
    dialog.addEventListener('click',event=>{if(event.target===dialog){const r=dialog.getBoundingClientRect();if(event.clientX<r.left||event.clientX>r.right||event.clientY<r.top||event.clientY>r.bottom)dialog.close();}});
    let busy=false;
    rows.forEach(row=>row.querySelector('.c109-save').addEventListener('click',async()=>{
        if(busy)return;
        busy=true;
        const controls=rows.flatMap(r=>[...r.querySelectorAll('button,input,select,textarea')]);
        controls.forEach(c=>c.disabled=true);
        const status=row.querySelector('.c109-save-status');status.textContent='儲存中…';
        const data=new FormData();data.append(csrf.name,csrf.value);
        data.append('action',row.dataset.circleId==='0'?'bind':'save');
        data.append('circle_id',row.dataset.circleId);
        data.append('is_tracked',row.querySelector('[data-field="is_tracked"]').checked?'1':'0');
        data.append('priority',row.querySelector('[data-field="priority"]').value);
        data.append('note',row.querySelector('[data-field="note"]').value);
        try {
            const response=await fetch(`/c109/circles/${row.dataset.boothId}/preferences`,{method:'POST',body:data,headers:{'X-Requested-With':'XMLHttpRequest'}});
            const result=await response.json();
            if(result.csrf) {
                csrf.value=result.csrf;
                document.querySelectorAll(`input[name="${csrf.name}"]`).forEach(input=>input.value=result.csrf);
            }
            if(!response.ok || !result.circle)throw new Error(result.message || '儲存失敗，請重新整理後再試。');
            const circle=result.circle;
            rows.filter(r=>r.dataset.circleId===String(circle.id)||result.booth_ids.includes(Number(r.dataset.boothId))).forEach(r=>{
                r.dataset.circleId=String(circle.id);
                r.querySelectorAll('.c109-editor').forEach(el=>el.hidden=false);
                r.querySelector('[data-field="is_tracked"]').checked=circle.is_tracked;
                r.querySelector('[data-field="priority"]').value=circle.priority;
                r.querySelector('[data-field="note"]').value=circle.note;
                r.querySelector('.c109-save').textContent='儲存';
                r.querySelector('.c109-save-status').textContent='已儲存';
                r.classList.remove('c108-row-tracked','c108-row-known','c108-row-unknown');
                r.classList.add(circle.is_tracked?'c108-row-tracked':'c108-row-known');
            });
            if(result.summary)document.querySelectorAll('.c108-summary strong').forEach((el,i)=>el.textContent=Number(result.summary[['total','known','tracked'][i]]).toLocaleString());
        }catch(error){status.textContent=error.message;}
        finally{busy=false;controls.forEach(c=>c.disabled=false);}
    }));
})();
