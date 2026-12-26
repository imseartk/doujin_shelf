window.createTour109=({halls,day,meters,north,redraw,gps,pause,focusAt})=>{
    const $=id=>document.getElementById(id);
    const names={E123:'東123',E7:'東7',S12:'南12',W12:'西12'};
    const tiers={must:'必看',high:'優先',normal:'普通',ignore:'忽略',blacklist:'黑名單'};
    const colors={must:'#dc182a',high:'#1659c9',normal:'#118340',ignore:'#aaa',blacklist:'#111'};
    const rank={must:0,high:1,normal:2};
    const all=JSON.parse($('tourData').textContent);
    // Transform normalized image positions through the same rotation as each floor plan.
    for(const p of all){
        const [, ,x,y,w,h,r]=halls.find(([key])=>key===p.map);
        const a=(p.u-.5)*w,b=(p.v-.5)*h;
        p.x=x+a*Math.cos(r)-b*Math.sin(r);
        p.y=y+a*Math.sin(r)+b*Math.cos(r);
        p.label=names[p.map]+' '+p.booth;
        p.key='c109:visited:'+p.day+':'+p.id;
        try{p.done=localStorage.getItem(p.key)==='1'}catch{p.done=false}
    }
    let rows,manual=null,picking=false,target=null,suggestion=null,heading=null;
    const origin=()=>manual||gps();
    const distance=(p,o=origin())=>o?Math.hypot(p.x-o[0],p.y-o[1])*meters:Infinity;
    function hallAt(o){
        if(!o)return null;
        return halls.find(([, ,x,y,w,h,r])=>{
            const dx=o[0]-x,dy=o[1]-y;
            return Math.abs(dx*Math.cos(r)+dy*Math.sin(r))<=w/2&&Math.abs(dy*Math.cos(r)-dx*Math.sin(r))<=h/2;
        })?.[0];
    }
    const pending=p=>p.tracked&&!p.done&&p.priority in rank;
    function recommend(o,hall){
        const group=p=>(hall&&hall!==p.map?2:0)+(distance(p,o)>40?1:0);
        return rows.filter(pending).sort((a,b)=>group(a)-group(b)||rank[a.priority]-rank[b.priority]||distance(a,o)-distance(b,o))[0];
    }
    function relative(p){
        const o=origin();
        if(!o)return '';
        const d=distance(p,o);
        if(d<3)return '約 3 m 內';
        const deg=(Math.atan2(p.x-o[0],o[1]-p.y)-north)*180/Math.PI;
        const dirs=heading==null?['北','東北','東','東南','南','西南','西','西北']:['前方','右前','右方','右後','後方','左後','左方','左前'];
        return dirs[Math.round((deg-(heading||0)+720)/45)%8]+' · 直線約 '+Math.round(d)+' m';
    }
    function element(parent,tag,text){
        const el=document.createElement(tag);
        el.textContent=text;parent.append(el);return el;
    }
    const dialog=$('visit'),content=$('visitContent');
    $('closeVisit').onclick=()=>dialog.close();
    function open(title){
        $('visitTitle').textContent=title;
        content.replaceChildren();
        if(!dialog.open)dialog.showModal();
        dialog.scrollTop=0;
    }
    function action(title,click){
        const el=element(content,'button',title);el.onclick=click;return el;
    }
    function pinMode(on){
        picking=on;
        $('pin').textContent=on?'取消':manual?'重設位置':'手動定位';
        $('pin').setAttribute('aria-pressed',on);
        redraw();
    }
    function place(x,y){
        pause();manual=[x,y];pinMode(false);dialog.close();
    }
    $('pin').onclick=()=>{
        if(manual&&!picking){manual=null;pinMode(false);return}
        pause();pinMode(!picking);
    };
    function detail(p){
        open(p.label+' · '+tiers[p.priority]);
        element(content,'h3',p.name);
        if(p.author)element(content,'span',p.author);
        element(content,'p',[relative(p),p.note].filter(Boolean).join('\n'));
        action('前往這攤',()=>{
            target=p;dialog.close();pinMode(false);
            const o=origin();
            if(!o){focusAt(p.x,p.y,17);return}
            const canvas=$('venue');
            const scale=Math.min(24,Math.max(0.12,(Math.min(canvas.clientWidth,canvas.clientHeight)-110)*meters/Math.max(distance(p,o),1)));
            focusAt((o[0]+p.x)/2,(o[1]+p.y)/2,scale);
        }).className='primary';
        action('放大攤位',()=>{target=p;dialog.close();focusAt(p.x,p.y,22)});
        if(target===p)action('取消目的地',()=>{target=null;dialog.close();redraw()});
        action(p.done?'復原為未逛':'標記已逛',()=>{
            p.done=!p.done;
            try{localStorage.setItem(p.key,p.done?'1':'0')}catch{alert('瀏覽器無法儲存進度，本次僅暫存。')}
            if(target===p)target=null;
            dialog.close();redraw();
        });
        action('我就在這攤',()=>{place(p.x,p.y);focusAt(p.x,p.y,14)});
    }
    function list(title,items,search=false){
        open(title);
        const input=search?element(content,'input',''):null;
        const results=element(content,'div','');
        function render(){
            const q=input?.value.normalize('NFKC').toLowerCase().trim()||'';
            results.replaceChildren();
            for(const p of items){
                if(![p.label,p.name,p.author,p.note].join(' ').normalize('NFKC').toLowerCase().includes(q))continue;
                const el=element(results,'button',p.label+'　'+p.name);
                el.style.borderLeft='5px solid '+colors[p.priority];
                element(el,'span',[p.done?'已逛':p.tracked?'追蹤':'已建檔',tiers[p.priority],relative(p)].filter(Boolean).join(' · '));
                if(p.note)element(el,'span',p.note);
                el.onclick=()=>detail(p);
            }
            if(!results.children.length)element(results,'p','沒有符合的攤位');
        }
        if(input){input.placeholder='社團、攤號、作者、備註';input.oninput=render}
        render();
    }
    $('near').onclick=()=>{
        if(!origin()){pinMode(true);return}
        list('附近 80 m · 未逛（直線）',rows.filter(p=>!p.done&&p.priority in rank&&distance(p)<=80).sort((a,b)=>distance(a)-distance(b)));
    };
    $('roster').onclick=()=>list(day.value+'日目 · 已建檔社團',[...rows].sort((a,b)=>Number(pending(b))-Number(pending(a))||a.label.localeCompare(b.label,'ja')),true);
    $('nextStop').onclick=()=>suggestion?detail(suggestion):$('roster').click();
    $('goal').onclick=()=>target?detail(target):$('nextStop').click();
    function changeDay(){
        rows=all.filter(p=>p.day===Number(day.value));
        target=null;dialog.close();pinMode(false);
    }
    changeDay();
    function tap(x,y,z){
        if(picking){place(x,y);return}
        const hits=rows.filter(p=>Math.hypot(x-p.x,y-p.y)*z<19).sort((a,b)=>distance(a,[x,y])-distance(b,[x,y]));
        if(hits.length===1)detail(hits[0]);
        else if(hits.length)list('附近標記',hits);
    }
    let lastGoal='',lastOrigin,nearest;
    function draw(ctx,{x,y,z,angle,bearing}){
        heading=bearing;
        const o=origin(),hall=hallAt(o);
        const key=day.value+':'+o?.join(',')+':'+rows.filter(pending).length;
        if(key!==lastOrigin){
            lastOrigin=key;
            suggestion=recommend(o,hall);
            nearest=hall&&rows.filter(r=>r.map===hall).sort((a,b)=>distance(a,o)-distance(b,o))[0];
        }
        const p=target||suggestion;
        const where=picking?'點選地圖上的實際位置':[
            manual?'手動定點':o?'GPS':'尚未定位',
            nearest&&distance(nearest,o)<20?nearest.label+' 附近':names[hall],
            '待逛 '+rows.filter(pending).length
        ].filter(Boolean).join(' · ');
        if($('where').textContent!==where)$('where').textContent=where;
        const reason=target?'目的地':!o?'依優先度':hall&&p?.map!==hall?'跨館建議':p&&distance(p,o)<=40?'40 m 內推薦':'推薦';
        const title=p?reason+' · '+tiers[p.priority]+' '+p.label+' '+p.name:'沒有待逛追蹤社團';
        const subtitle=p?[relative(p),p.note].filter(Boolean).join(' · '):'查看清單';
        if(lastGoal!==title+subtitle){
            lastGoal=title+subtitle;$('goal').textContent=title;
            element($('goal'),'span',subtitle);
        }
        const c=Math.cos(angle),s=Math.sin(angle);
        const point=(a,b)=>[x+z*(c*a-s*b),y+z*(s*a+c*b)];
        ctx.save();
        if(z>=.85)for(const r of rows){
            const [a,b]=point(r.x,r.y);
            const size=Math.min(r.tracked?8:5,Math.max(r.tracked?3:2,z*.27));
            ctx.beginPath();ctx.arc(a,b,size,0,Math.PI*2);
            ctx.fillStyle=r.done?'#999':colors[r.priority];ctx.fill();
            if(r.tracked){ctx.strokeStyle='white';ctx.lineWidth=1;ctx.stroke()}
        }
        if(p&&!picking){
            const [a,b]=point(p.x,p.y);
            if(o){
                ctx.beginPath();ctx.moveTo(...point(...o));ctx.lineTo(a,b);
                ctx.strokeStyle='#8828a9';ctx.lineWidth=3;ctx.setLineDash([7,6]);ctx.stroke();ctx.setLineDash([]);
            }
            ctx.beginPath();ctx.arc(a,b,13,0,Math.PI*2);ctx.strokeStyle='white';ctx.lineWidth=6;ctx.stroke();
            ctx.strokeStyle='#8828a9';ctx.lineWidth=3;ctx.stroke();
        }
        if(manual){
            ctx.translate(...point(...manual));
            if(bearing!=null)ctx.rotate(angle+north+bearing*Math.PI/180);
            ctx.fillStyle='#0868cc';ctx.strokeStyle='white';ctx.lineWidth=2;
            const symbol=new Path2D(bearing==null?'M0 -10L10 0L0 10L-10 0Z':'M0 -20L10 9L0 4L-10 9Z');
            ctx.fill(symbol);ctx.stroke(symbol);
        }
        ctx.restore();
    }
    return {draw,tap,changeDay,get manual(){return manual},resume(){manual=null;pinMode(false)}};
};
