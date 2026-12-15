(() => {
    const canvas = document.querySelector('canvas'), ctx = canvas.getContext('2d');
    const day = document.querySelector('select'), status = document.querySelector('output');
    const buttons = [...document.querySelectorAll('[data-hall]')];
    const quarter = Math.PI / 2;
    // C109 guide p.2 schematic coordinates, not geographic coordinates.
    const halls = [
        ['W12','西 1・2',532,204,132,98,0],
        ['S12','南 1・2',574,99,106,58,-quarter],
        ['E123','東 1・2・3',278,257,190,71,0],
        ['E7','東 7',93,361,86,93,Math.PI]
    ];
    let w,h,x,y,z,angle,fit,focus=0,frame,images=[];
    const points = new Map();
    function load() {
        status.value = '載入中…';
        const batch = images = halls.map(([key]) => {
            const img = new Image();
            img.onload = img.onerror = () => {
                if (images !== batch) return;
                const failed = batch.filter(i=>i.complete && !i.naturalWidth);
                status.value = failed.length ? '底圖載入失敗：'+failed.map(i=>i.alt).join('、') :
                    batch.every(i=>i.complete) ? '' : '載入中…';
                redraw();
            };
            img.alt = key;
            img.src = '/uploads/circlems/event_240/image1/common/LWMP'+day.value+key+'.png';
            return img;
        });
        redraw();
    }
    function select(i) {
        focus=i;
        buttons.forEach((b,j)=>b.setAttribute('aria-pressed',j===i));
    }
    function go(i) {
        select(i);
        const portrait = h>w;
        const [, ,cx,cy,width,height,r] = halls[i-1] || ['', '',324,227,586,394,portrait?quarter:0];
        angle=-r;
        fit=Math.min((w-32)/(portrait?394:586),(h-40)/(portrait?586:394));
        z=i ? Math.min((w-20)/width,(h-20)/height) : fit;
        x=w/2-z*(cx*Math.cos(angle)-cy*Math.sin(angle));
        y=h/2-z*(cx*Math.sin(angle)+cy*Math.cos(angle));
        redraw();
    }
    function resize() {
        w=canvas.clientWidth; h=canvas.clientHeight;
        const d=Math.min(devicePixelRatio,2);
        canvas.width=w*d; canvas.height=h*d;
        ctx.setTransform(d,0,0,d,0,0);
        points.clear();
        go(focus<0?0:focus);
    }
    function redraw() {
        if (!frame) frame=requestAnimationFrame(draw);
    }
    function draw() {
        frame=0;
        ctx.clearRect(0,0,w,h);
        ctx.save();
        ctx.translate(x,y); ctx.rotate(angle); ctx.scale(z,z);
        ctx.lineCap=ctx.lineJoin='round';
        function line(path,color,width) {
            ctx.strokeStyle=color; ctx.lineWidth=width;
            ctx.stroke(new Path2D(path));
        }
        const route='M532 208 L532 242 L490 284 H464 L423 324 L368 304 H120 V321';
        line('M575 142 V161 M483 205 H580 M215 278 V304 M279 278 V304 M344 278 V304 '+route,'#c2d4d2',18);
        line('M575 142 V161 M483 205 H580 M215 278 V304 M279 278 V304 M344 278 V304 '+route,'#fff',15);
        halls.forEach(([, ,cx,cy,a,b,r],i)=>{
            ctx.save(); ctx.translate(cx,cy); ctx.rotate(r);
            ctx.fillStyle='white';ctx.fillRect(-a/2,-b/2,a,b);
            const img=images[i];
            if(img?.naturalWidth) ctx.drawImage(img,-a/2,-b/2,a,b);
            ctx.strokeStyle='#527773';ctx.lineWidth=1/z;
            ctx.strokeRect(-a/2,-b/2,a,b);
            ctx.restore();
        });
        line(route+' M215 304 V292 M279 304 V292 M344 304 V292','#df671f',Math.max(2,4/z));
        for(const [a,b,r] of [[510,264,2.36],[447,301,2.36],[390,312,3.49],[311,304,Math.PI],[176,304,Math.PI]]) {
            ctx.save();ctx.translate(a,b);ctx.rotate(r);
            line('M-5 -5 L0 0 L-5 5','#ac4208',2.5);ctx.restore();
        }
        ctx.restore();
        const used=[];
        function label(a,b,t,dark=true) {
            const u=x+z*(a*Math.cos(angle)-b*Math.sin(angle)), v=y+z*(a*Math.sin(angle)+b*Math.cos(angle));
            ctx.font=dark?'bold 15px system-ui':'bold 13px system-ui';
            const half=ctx.measureText(t).width/2+7;
            if(u<-half||u>w+half||v<0||v>h||used.some(([i,j,k])=>Math.abs(u-i)<half+k+3&&Math.abs(v-j)<29))return;
            used.push([u,v,half]);
            ctx.fillStyle=dark?'#115957':'#fff7e9';
            ctx.beginPath();ctx.roundRect(u-half,v-13,half*2,26,5);ctx.fill();
            ctx.fillStyle=dark?'white':'#913807';ctx.textAlign='center';ctx.textBaseline='middle';ctx.fillText(t,u,v);
        }
        if(z<fit*2.5) halls.forEach(([,t,a,b])=>label(a,b,t));
        label(441,284,'連絡橋 2F',false);
        const vertical = Math.abs(Math.sin(angle))>.8 && z<fit*1.3;
        label(277,vertical?361:328,'東館通道',false);
        label(536,vertical?320:266,'西中庭 上2F',false);
        if(z>=fit*2.5) [344,279,215].forEach((a,i)=>label(a,304,'東 '+(i+1)));
    }
    // Preserve the map point beneath the moving gesture midpoint.
    function move(a,b,u,v,f,r) {
        const next=Math.max(fit*.75,Math.min(60,z*f)), k=next/z;
        const dx=x-a,dy=y-b;
        x=u+k*(dx*Math.cos(r)-dy*Math.sin(r));
        y=v+k*(dx*Math.sin(r)+dy*Math.cos(r));
        z=next;angle+=r;select(-1);redraw();
    }
    function gesture() {
        const [[a,b],[c,d]=[a,b]]=[...points.values()];
        return [(a+c)/2,(b+d)/2,Math.hypot(c-a,d-b),Math.atan2(d-b,c-a)];
    }
    canvas.onpointerdown=e=>{
        if(points.size>=2)return;
        canvas.setPointerCapture(e.pointerId);
        points.set(e.pointerId,[e.offsetX,e.offsetY]);
    };
    canvas.onpointermove=e=>{
        if(!points.has(e.pointerId))return;
        const [a,b,l,t]=gesture();
        points.set(e.pointerId,[e.offsetX,e.offsetY]);
        const [u,v,m,s]=gesture();
        move(a,b,u,v,l?m/l:1,s-t);
    };
    canvas.onlostpointercapture=canvas.onpointerup=canvas.onpointercancel=e=>points.delete(e.pointerId);
    canvas.onwheel=e=>{
        e.preventDefault();
        move(e.offsetX,e.offsetY,e.offsetX,e.offsetY,Math.exp(-e.deltaY*.002),0);
    };
    for(const [id,f,r] of [['plus',1.6,0],['minus',1/1.6,0],['rotate',1,quarter]]) {
        document.getElementById(id).onclick=()=>move(w/2,h/2,w/2,h/2,f,r);
    }
    buttons.forEach((b,i)=>b.onclick=()=>go(i));
    day.onchange=load;
    new ResizeObserver(resize).observe(canvas);
    resize();load();
})();
