(() => {
    const canvas = document.querySelector('canvas'), ctx = canvas.getContext('2d');
    const day = document.querySelector('select'), status = document.querySelector('output');
    const buttons = [...document.querySelectorAll('[data-hall]')];
    const quarter = Math.PI / 2;
    // GSI seamlessphoto z17, tile origin (116433,51634), rotated around
    // pixel (435,300) to (478,557). Roof estimates, not surveyed entrances.
    const rad=Math.PI/180, north=-147.6*rad, meters=156543.033928*Math.cos(35.6304*rad)/131072;
    function project(lat,lon) {
        const dx=(lon+180)/360*33554432-116433*256-435;
        const dy=(1-Math.asinh(Math.tan(lat*rad))/Math.PI)*16777216-51634*256-300;
        return [478+dx*Math.cos(north)-dy*Math.sin(north),557+dx*Math.sin(north)+dy*Math.cos(north)];
    }
    const halls = [
        ['W12','西 1・2',898,337,193,144,-rad],
        ['S12','南 1・2',954,130,160,88,-quarter-rad],
        ['E123','東 1・2・3',522,417,278,97,-rad],
        ['E7','東 7',255,547,139,195,Math.PI-rad]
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
        const [, ,cx,cy,width,height,r] = halls[i-1] || ['', '',592,347,850,630,portrait?quarter:0];
        angle=-r;
        fit=Math.min((w-32)/(portrait?630:850),(h-40)/(portrait?850:630));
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
        const route='M898 365 V411 L827 481 H786 L717 550 L649 486 L345 491 H312';
        const corridors='M954 207 V268 M845 361 H952 M429 462 V490 M522 461 V488 M615 460 V487 '+route;
        line(corridors,'#c2d4d2',18);
        line(corridors,'#fff',15);
        halls.forEach(([, ,cx,cy,a,b,r],i)=>{
            ctx.save(); ctx.translate(cx,cy); ctx.rotate(r);
            ctx.fillStyle='white';ctx.fillRect(-a/2,-b/2,a,b);
            const img=images[i];
            if(img?.naturalWidth) ctx.drawImage(img,-a/2,-b/2,a,b);
            ctx.strokeStyle='#527773';ctx.lineWidth=1/z;
            ctx.strokeRect(-a/2,-b/2,a,b);
            ctx.restore();
        });
        line(route+' M429 490 V469 M522 488 V468 M615 487 V467','#df671f',Math.max(2,4/z));
        for(const [a,b,r] of [[865,444,2.36],[752,515,2.36],[681,516,3.9],[560,487,Math.PI],[387,491,Math.PI]]) {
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
        label(768,484,'連絡橋 2F',false);
        label(522,552,'東館通道',false);
        label(922,465,'西中庭 上2F',false);
        if(z>=fit*2.5) [615,522,429].forEach((a,i)=>label(a,488,'東 '+(i+1)));
        if(active && fix) marker();
    }
    const locate=document.querySelector('#locate'),center=document.querySelector('#center'),info=document.querySelector('#fix');
    let active=false,watch,timer,fix,bearing,seen=0,epoch=0,follow=false,notice='',tilted=false;
    function marker(){
        const [a,b]=fix.xy;
        ctx.save();
        ctx.translate(x+z*(a*Math.cos(angle)-b*Math.sin(angle)),y+z*(a*Math.sin(angle)+b*Math.cos(angle)));
        function disk(size,fill,stroke,width){
            ctx.beginPath();ctx.arc(0,0,size,0,2*Math.PI);
            ctx.fillStyle=fill;ctx.fill();ctx.strokeStyle=stroke;ctx.lineWidth=width;ctx.stroke();
        }
        disk(fix.accuracy*z/meters,'#1776ef24','#176bd399',1.5);
        if(bearing!=null){
            ctx.rotate(angle+north+bearing*rad);
            const arrow=new Path2D('M0 -32 L12 -7 L0 -12 L-12 -7 Z');
            ctx.fillStyle='#084fbc';ctx.strokeStyle='white';ctx.lineWidth=3;ctx.stroke(arrow);ctx.fill(arrow);
        }
        disk(8,'#0870eb','white',3);
        ctx.restore();
    }
    function recenter(){
        if(!fix)return;
        const [a,b]=fix.xy;
        x=w/2-z*(a*Math.cos(angle)-b*Math.sin(angle));
        y=h/2-z*(a*Math.sin(angle)+b*Math.cos(angle));
        select(-1);redraw();
    }
    center.onclick=()=>{follow=true;z=Math.max(z,2);recenter()};
    function orientation(e){
        if(!active||!e.absolute||![e.alpha,e.beta,e.gamma].every(Number.isFinite))return;
        seen=Date.now();
        tilted=Math.abs(e.beta)>35||Math.abs(e.gamma)>35;
        bearing=tilted?null:(720-e.alpha-(screen.orientation?.angle||0))%360;
        redraw();
    }
    function report(){
        if(Date.now()-seen>3500){bearing=null;tilted=false}
        if(fix && Date.now()-fix.time>30000){fix=null;notice='定位過期，等待新訊號'}
        center.disabled=!fix;
        const dir=bearing==null?(tilted?'請平放手機':'無絕對方位'):'磁向 '+Math.round(bearing)%360+'°';
        info.textContent=active?[(fix?'精度 ±'+Math.ceil(fix.accuracy)+' m':''),
            notice,dir].filter(Boolean).join(' · '):'';
        redraw();
    }
    function stop(){
        active=false;epoch++;clearInterval(timer);
        if(watch!=null)navigator.geolocation.clearWatch(watch);
        watch=null;fix=bearing=null;seen=0;follow=false;
        window.removeEventListener('deviceorientationabsolute',orientation);
        window.removeEventListener('deviceorientation',orientation);
        locate.textContent='定位';locate.setAttribute('aria-pressed','false');report();
    }
    locate.onclick=()=>{
        if(active)return stop();
        if(!navigator.geolocation){info.textContent='此瀏覽器不支援定位';return}
        const current=++epoch;
        active=true;follow=true;notice='定位中';
        locate.textContent='停止定位';locate.setAttribute('aria-pressed','true');
        window.addEventListener('deviceorientationabsolute',orientation);
        window.addEventListener('deviceorientation',orientation);
        timer=setInterval(report,1000);report();
        watch=navigator.geolocation.watchPosition(({coords,timestamp})=>{
            if(epoch!==current)return;
            const {latitude,longitude,accuracy}=coords;
            const [a,b]=project(latitude,longitude);
            if(!Number.isFinite(a+b+accuracy)||a<130||a>1060||b<0||b>700){
                fix=null;notice='會場範圍外';report();return;
            }
            fix={xy:[a,b],accuracy,time:timestamp};
            notice=accuracy>25?'定位較粗略':'';
            if(follow)recenter();
            report();
        },e=>{
            if(epoch!==current)return;
            fix=null;notice=['','定位未授權','定位不可用','定位逾時'][e.code]||'定位失敗';report();
        },{enableHighAccuracy:true,timeout:20000,maximumAge:0});
    };
    window.addEventListener('pagehide',stop);
    document.addEventListener('visibilitychange',()=>{if(document.hidden)stop()});
    // Preserve the map point beneath the moving gesture midpoint.
    function move(a,b,u,v,f,r) {
        follow=false;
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
    buttons.forEach((b,i)=>b.onclick=()=>{follow=false;go(i)});
    day.onchange=load;
    new ResizeObserver(resize).observe(canvas);
    resize();load();
})();
