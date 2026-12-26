(() => {
    const canvas = document.querySelector('#venue'), ctx = canvas.getContext('2d');
    const streets=document.querySelector('#streets'), bg=streets.getContext('2d');
    const area=document.querySelector('#area'), streetState=document.querySelector('#streetState');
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
    const station=project(35.63449,139.79156);
    // Approximate interior spans from Big Sight's Facility_all_df plan.
    // Anchor to GSI roof centres; register the floor, not the PNG margins.
    function hall(key,title,cx,cy,widthM,heightM,r,[left,top,right,bottom]=[0,0,1,1]){
        const width=widthM/meters/(right-left), height=heightM/meters/(bottom-top);
        const dx=(1-left-right)*width/2,dy=(1-top-bottom)*height/2;
        return [key,title,cx+dx*Math.cos(r)-dy*Math.sin(r),
            cy+dx*Math.sin(r)+dy*Math.cos(r),width,height,r];
    }
    const halls = [
        hall('W12','西 1・2',907,339,180,135,-rad),
        hall('S12','南 1・2',954,130,144,72,-quarter-rad),
        hall('E123','東 1・2・3',522,417,270,90,-rad),
        hall('E7','東 7',244,569,120,120,Math.PI-rad,[15/490,6/510,467/490,502/510])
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
        area.setAttribute('aria-pressed',i===-2);
        buttons.forEach((b,j)=>b.setAttribute('aria-pressed',j===i));
    }
    function go(i) {
        select(i);
        const portrait = h>w;
        const [, ,cx,cy,width,height,r] = halls[i-1] || ['', '',592,347,850,630,portrait?quarter:0];
        angle=-r;
        fit=Math.min((w-32)/(portrait?630:850),(h-40)/(portrait?850:630));
        if(i===-2){
            // Fit station and all four roofs north-up in the same Mercator frame.
            angle=-north;
            const pts=[station,...halls.flatMap(([, ,a,b,l,m,r])=>[-1,1].flatMap(s=>[-1,1].map(t=>
                [a+s*l/2*Math.cos(r)-t*m/2*Math.sin(r),b+s*l/2*Math.sin(r)+t*m/2*Math.cos(r)])))];
            const xs=pts.map(([a,b])=>a*Math.cos(angle)-b*Math.sin(angle));
            const ys=pts.map(([a,b])=>a*Math.sin(angle)+b*Math.cos(angle));
            const left=Math.min(...xs),right=Math.max(...xs),top=Math.min(...ys),bottom=Math.max(...ys);
            z=Math.min((w-66)/(right-left),(h-100)/(bottom-top));
            x=w/2-z*(left+right)/2;y=h/2-z*(top+bottom)/2;
            redraw();return;
        }
        z=i ? Math.min((w-20)/width,(h-20)/height) : fit;
        x=w/2-z*(cx*Math.cos(angle)-cy*Math.sin(angle));
        y=h/2-z*(cx*Math.sin(angle)+cy*Math.cos(angle));
        redraw();
    }
    function resize() {
        w=canvas.clientWidth; h=canvas.clientHeight;
        const d=Math.min(devicePixelRatio,2);
        streets.width=canvas.width=w*d; streets.height=canvas.height=h*d;
        bg.setTransform(d,0,0,d,0,0);
        ctx.setTransform(d,0,0,d,0,0);
        points.clear();
        if(focus===-1&&follow&&fix)recenter();
        else go(focus===-1?0:focus);
    }
    // Invert the canvas camera back to GSI tile pixels. Never send GPS coordinates.
    const tiles=new Map();
    let lastView='';
    function streetLayer(){
        const key=[x,y,z,angle,w,h].join(',');
        if(key===lastView)return;
        lastView=key;
        bg.clearRect(0,0,w,h);
        const level=Math.max(14,Math.min(18,Math.round(17+Math.log2(z*1.35))));
        const size=256*2**(17-level),r=angle+north,c=Math.cos(r),s=Math.sin(r);
        const u=x+z*(478*Math.cos(angle)-557*Math.sin(angle));
        const v=y+z*(478*Math.sin(angle)+557*Math.cos(angle));
        const ox=116433*256+435,oy=51634*256+300;
        const col=(ox+((w/2-u)*c+(h/2-v)*s)/z)/size;
        const row=(oy+((h/2-v)*c-(w/2-u)*s)/z)/size;
        const dx=(w*Math.abs(c)+h*Math.abs(s))/(2*z*size);
        const dy=(h*Math.abs(c)+w*Math.abs(s))/(2*z*size);
        bg.save();bg.translate(u,v);bg.rotate(r);bg.scale(z,z);
        let failed=false;
        for(let i=Math.floor(col-dx);i<=Math.floor(col+dx);i++){
            for(let j=Math.floor(row-dy);j<=Math.floor(row+dy);j++){
                const a=i*size-ox,b=j*size-oy;
                if(a>3000||b>3000||a+size< -3000||b+size< -3000)continue;
                const id=level+'/'+i+'/'+j;
                let img=tiles.get(id);
                if(!img){
                    img=new Image();
                    img.referrerPolicy='no-referrer';
                    img.onload=img.onerror=()=>{lastView='';redraw()};
                    img.src='https://cyberjapandata.gsi.go.jp/xyz/std/'+id+'.png';
                }
                tiles.delete(id);tiles.set(id,img);
                if(img.naturalWidth)bg.drawImage(img,a,b,size+.6/z,size+.6/z);
                else if(img.complete)failed=true;
            }
        }
        const budget=Math.max(120,(Math.ceil(dx*2)+2)*(Math.ceil(dy*2)+2));
        while(tiles.size>budget)tiles.delete(tiles.keys().next().value);
        bg.restore();
        streetState.textContent=failed?'部分街道圖未載入':'';
    }
    function redraw() {
        if (!frame) frame=requestAnimationFrame(draw);
    }
    function draw() {
        frame=0;
        streetLayer();
        ctx.clearRect(0,0,w,h);
        ctx.save();
        ctx.translate(x,y); ctx.rotate(angle); ctx.scale(z,z);
        ctx.lineCap=ctx.lineJoin='round';
        function line(path,color,width) {
            ctx.strokeStyle=color; ctx.lineWidth=width;
            ctx.stroke(new Path2D(path));
        }
        const route='M907 365 V410 L827 481 H786 L717 550 L649 486 L345 491 H290 V510';
        const corridors='M954 204 V272 M845 361 H952 M429 464 V490 M522 463 V488 M615 462 V487 '+route;
        line(corridors,'#c2d4d2',18);
        line(corridors,'#fff',15);
        halls.forEach(([, ,cx,cy,a,b,r],i)=>{
            ctx.save(); ctx.translate(cx,cy); ctx.rotate(r);
            ctx.fillStyle=z<.85?'#d9eeea':'white';ctx.fillRect(-a/2,-b/2,a,b);
            const img=images[i];
            if(img?.naturalWidth && z>=.85) ctx.drawImage(img,-a/2,-b/2,a,b);
            ctx.strokeStyle='#527773';ctx.lineWidth=1/z;
            ctx.strokeRect(-a/2,-b/2,a,b);
            ctx.restore();
        });
        line(route+' M429 490 V465 M522 488 V463 M615 487 V462','#df671f',Math.max(2,4/z));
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
        const [sx,sy]=station;
        const px=x+z*(sx*Math.cos(angle)-sy*Math.sin(angle)),py=y+z*(sx*Math.sin(angle)+sy*Math.cos(angle));
        ctx.fillStyle='#162d65';ctx.beginPath();ctx.arc(px,py,6,0,Math.PI*2);ctx.fill();
        if(px>=0&&px<w&&py>=0&&py<h){
            const shift=(Math.max(68,Math.min(w-68,px))-px)/z,offset=(py<65?24:-24)/z;
            label(sx+shift*Math.cos(angle)+offset*Math.sin(angle),sy-shift*Math.sin(angle)+offset*Math.cos(angle),'國際展示場站');
        }
        if(z<Math.max(.85,fit*2.5)) halls.forEach(([,t,a,b])=>label(a,b,t));
        label(768,484,'連絡橋 2F',false);
        label(522,552,'東館通道',false);
        label(922,465,'西中庭 上2F',false);
        if(z>=fit*2.5) [615,522,429].forEach((a,i)=>label(a,488,'東 '+(i+1)));
        tour?.draw(ctx,{x,y,z,angle,bearing});
        if(active && fix && !tour?.manual) marker();
    }
    const locate=document.querySelector('#locate'),center=document.querySelector('#center'),info=document.querySelector('#fix');
    let active=false,watch,timer,fix,bearing,seen=0,epoch=0,follow=false,notice='',tilted=false;
    const reset=document.querySelector('#resetFix');
    let offset=null,hold;
    function cancelHold(){
        clearTimeout(hold);
        hold=null;
    }
    function position(){
        return offset?[fix.xy[0]+offset.dx,fix.xy[1]+offset.dy]:fix.xy;
    }
    function clearOffset(){
        offset=null;
        if(follow)recenter();
        report();
    }
    reset.onclick=clearOffset;
    function marker(){
        const [a,b]=position();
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
        const [a,b]=position();
        x=w/2-z*(a*Math.cos(angle)-b*Math.sin(angle));
        y=h/2-z*(a*Math.sin(angle)+b*Math.cos(angle));
        select(-1);redraw();
    }
    center.onclick=()=>{follow=true;z=Math.max(z,2);recenter()};
    const compass=document.querySelector('#compass');
    let compassOnly=false,compassTimer;
    function orientation(e){
        if(!(active||compassOnly)||!e.absolute||![e.alpha,e.beta,e.gamma].every(Number.isFinite))return;
        const firstReading=!seen||Date.now()-seen>3500;
        seen=Date.now();
        tilted=Math.abs(e.beta)>35||Math.abs(e.gamma)>35;
        bearing=tilted?null:(720-e.alpha-(screen.orientation?.angle||0))%360;
        if(firstReading)report();
        redraw();
    }
    function report(){
        if(Date.now()-seen>3500){bearing=null;tilted=false}
        if(fix && Date.now()-fix.time>30000){fix=null;notice='定位過期，等待新訊號'}
        center.disabled=!fix;
        reset.hidden=!offset;
        const dir=bearing==null?(tilted?'請平放手機':'無絕對方位'):'磁向 '+Math.round(bearing)%360+'°';
        const manual=tour?.manual;
        info.textContent=active?[(fix&&!manual?'精度 ±'+Math.ceil(fix.accuracy)+' m':''),
            manual?'':notice,dir,!manual&&offset?'已校正 '+offset.distance+' m':''].filter(Boolean).join(' · '):compassOnly?dir:'';
        compass?.setAttribute('aria-pressed',active||compassOnly);
        if(compass)compass.disabled=active;
        redraw();
    }
    function stop(){
        compassOnly=false;clearInterval(compassTimer);
        active=false;epoch++;clearInterval(timer);cancelHold();offset=null;
        if(watch!=null)navigator.geolocation.clearWatch(watch);
        watch=null;fix=bearing=null;seen=0;follow=false;
        window.removeEventListener('deviceorientationabsolute',orientation);
        window.removeEventListener('deviceorientation',orientation);
        locate.textContent='定位';locate.setAttribute('aria-pressed','false');report();
    }
    if(compass)compass.onclick=()=>{
        if(compassOnly){stop();return}
        compassOnly=true;
        window.addEventListener('deviceorientationabsolute',orientation);
        window.addEventListener('deviceorientation',orientation);
        compassTimer=setInterval(report,1000);report();
    };
    locate.onclick=()=>{
        if(active)return stop();
        if(compassOnly)stop();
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
            if(!Number.isFinite(a+b+accuracy)||Math.hypot(a-592,b-347)*meters>2200){
                fix=null;offset=null;notice='會場範圍外';report();return;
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
        const next=Math.max(fit*.35,Math.min(60,z*f)), k=next/z;
        const dx=x-a,dy=y-b;
        x=u+k*(dx*Math.cos(r)-dy*Math.sin(r));
        y=v+k*(dx*Math.sin(r)+dy*Math.cos(r));
        z=next;angle+=r;select(-1);redraw();
    }
    function gesture() {
        const [[a,b],[c,d]=[a,b]]=[...points.values()];
        return [(a+c)/2,(b+d)/2,Math.hypot(c-a,d-b),Math.atan2(d-b,c-a)];
    }
    canvas.oncontextmenu=e=>e.preventDefault();
    canvas.onpointerdown=e=>{
        cancelHold();
        if(points.size>=2)return;
        canvas.setPointerCapture(e.pointerId);
        points.set(e.pointerId,[e.offsetX,e.offsetY]);
        if(!fix||tour?.manual||points.size!==1||e.button!==0)return;
        // Invert the camera once at touch-down, before another GPS fix can pan it.
        const u=(e.offsetX-x)/z,v=(e.offsetY-y)/z;
        const a=u*Math.cos(angle)+v*Math.sin(angle),b=v*Math.cos(angle)-u*Math.sin(angle);
        hold=setTimeout(()=>{
            hold=null;
            if(!fix||Date.now()-fix.time>30000||!points.has(e.pointerId))return;
            points.clear();
            const dx=a-fix.xy[0],dy=b-fix.xy[1],distance=Math.round(Math.hypot(dx,dy)*meters);
            if(distance>100)return window.alert('距離原始定位超過 100 公尺，請確認位置或等待定位更新。');
            if(!window.confirm('將目前位置校正到長按處？與 GPS 相差 '+distance+' 公尺，停止定位即清除。'))return;
            offset={dx,dy,distance};
            follow=false;report();
        },650);
    };
    canvas.onpointermove=e=>{
        if(!points.has(e.pointerId))return;
        const [a,b,l,t]=gesture();
        if(hold&&Math.hypot(e.offsetX-a,e.offsetY-b)<6)return;
        cancelHold();
        points.set(e.pointerId,[e.offsetX,e.offsetY]);
        const [u,v,m,s]=gesture();
        move(a,b,u,v,l?m/l:1,s-t);
    };
    canvas.onlostpointercapture=canvas.onpointerup=canvas.onpointercancel=e=>{
        if(points.delete(e.pointerId))cancelHold();
    };
    canvas.onwheel=e=>{
        e.preventDefault();
        cancelHold();
        move(e.offsetX,e.offsetY,e.offsetX,e.offsetY,Math.exp(-e.deltaY*.002),0);
    };
    for(const [id,f,r] of [['plus',1.6,0],['minus',1/1.6,0],['rotate',1,quarter]]) {
        document.getElementById(id).onclick=()=>move(w/2,h/2,w/2,h/2,f,r);
    }
    buttons.forEach((b,i)=>b.onclick=()=>{follow=false;go(i)});
    area.onclick=()=>{follow=false;go(-2)};
    const tour=window.createTour109?.({
        halls,day,meters,north,redraw,
        gps:()=>active&&fix?position():null,
        pause:()=>{follow=false},
        focusAt(a,b,scale){
            follow=false;select(-1);z=scale;
            x=w/2-z*(a*Math.cos(angle)-b*Math.sin(angle));
            y=h/2-z*(a*Math.sin(angle)+b*Math.cos(angle));
            redraw();
        }
    });
    if(tour){
        let tap;
        canvas.addEventListener('pointerdown',e=>{
            tap=points.size===1&&e.button===0?[e.offsetX,e.offsetY]:null;
        });
        canvas.addEventListener('pointermove',e=>{
            if(tap&&Math.hypot(e.offsetX-tap[0],e.offsetY-tap[1])>7)tap=null;
        });
        canvas.addEventListener('pointerup',e=>{
            if(!tap||!points.has(e.pointerId))return;
            tap=null;
            const a=(e.offsetX-x)/z,b=(e.offsetY-y)/z;
            tour.tap(a*Math.cos(angle)+b*Math.sin(angle),b*Math.cos(angle)-a*Math.sin(angle),z);
        },true);
        center.addEventListener('click',()=>tour.resume(),true);
        locate.addEventListener('click',()=>tour.resume(),true);
    }
    day.onchange=()=>{tour?.changeDay();load()};
    new ResizeObserver(resize).observe(canvas);
    focus=-2;resize();load();
})();
