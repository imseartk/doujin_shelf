(() => {
    const el = id => document.getElementById(id);
    const dial = document.querySelector('i'), title = document.querySelector('strong');
    let watch, timer, absolute, relative, motion, counts, last, session=0;
    function clear() {
        session++;
        clearInterval(timer);
        if (watch != null) navigator.geolocation.clearWatch(watch);
        watch = null;
        window.removeEventListener('deviceorientationabsolute', orientation);
        window.removeEventListener('deviceorientation', orientation);
        window.removeEventListener('devicemotion', acceleration);
        el('start').disabled=false;
        el('stop').disabled=true;
        dial.className='off';
        title.textContent='尚未啟動';
        document.querySelectorAll('output').forEach(o=>o.value='—');
        absolute=relative=motion=null;
    }
    function orientation(e) {
        if (!Number.isFinite(e.alpha)) return;
        const reading={e,time:performance.now()};
        if (e.absolute || e.type==='deviceorientationabsolute') absolute=reading;
        else relative=reading;
        if (reading===absolute || !absolute || reading.time-absolute.time>2000) counts[0]++;
    }
    function acceleration(e) {
        if (!Number.isFinite(e.acceleration?.x)) return;
        motion={e:e.acceleration,time:performance.now()};
        counts[1]++;
    }
    function display() {
        const now=performance.now();
        const fresh=r=>r && now-r.time<2000;
        const north=fresh(absolute), reading=north?absolute:relative;
        dial.className='off';
        title.textContent='等待方向訊號';
        el('source').value='未收到';
        el('angles').value='—';
        const format=v=>Number.isFinite(v)?v.toFixed(1):'—';
        if (fresh(reading)) {
            const {alpha,beta,gamma}=reading.e;
            el('angles').value=[alpha,beta,gamma].map(format).join(' / ')+'°';
            el('source').value=north?'絕對方向':'僅相對旋轉';
            title.textContent='無法判定北方';
            if (north) {
                title.textContent='請將手機平放';
                if (Number.isFinite(beta) && Number.isFinite(gamma) && Math.abs(beta)<30 && Math.abs(gamma)<30) {
                    const deg=Math.round(720-alpha-(screen.orientation?.angle||0))%360;
                    dial.className='';
                    dial.style.transform='rotate('+(-deg)+'deg)';
                    title.textContent=['北','東北','東','東南','南','西南','西','西北'][Math.round(deg/45)%8]+' '+deg+'°';
                }
            }
        }
        el('acc').value=fresh(motion)?[motion.e.x,motion.e.y,motion.e.z].map(format).join(' / '):'未收到';
        if (now-last>=1000) {
            el('rate').value=counts.map(n=>Math.round(n*1000/(now-last))).join(' / ')+' Hz';
            counts=[0,0];last=now;
        }
    }
    el('start').onclick=()=>{
        const current=++session;
        counts=[0,0];last=performance.now();
        el('start').disabled=true;
        el('stop').disabled=false;
        window.addEventListener('deviceorientationabsolute',orientation);
        window.addEventListener('deviceorientation',orientation);
        window.addEventListener('devicemotion',acceleration);
        timer=setInterval(display,150);
        el('accuracy').value='等待定位';
        if (!navigator.geolocation) {el('accuracy').value='不支援定位';return;}
        watch=navigator.geolocation.watchPosition(({coords:c})=>{
            if (current!==session) return;
            el('coords').value=c.latitude.toFixed(6)+' / '+c.longitude.toFixed(6);
            el('accuracy').value='約 '+Math.ceil(c.accuracy)+' m';
        },error=>{
            if (current!==session) return;
            el('coords').value='—';
            el('accuracy').value=['','未授權','暫時無法定位','定位逾時'][error.code];
        },{enableHighAccuracy:true,timeout:20000,maximumAge:0});
    };
    el('stop').onclick=clear;
    window.addEventListener('pagehide',clear);
    document.addEventListener('visibilitychange',()=>{if(document.hidden) clear();});
    clear();
})();
