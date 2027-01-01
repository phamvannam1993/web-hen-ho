(function(G) {
    'use strict';
    const {$,E,ui,node,avatar,profile,settings,config,data}=G;
    const board=$('board'),space=board.parentElement,strike=$('strike'),cells=[];
    function reason() {
        if(state.reason==='five') return 'Đủ 5 quân';
        if(state.reason==='draw') return 'Hoà';
        const action={timeout:'hết giờ',resign:'xin thua',left:'rời bàn'};
        return (state.winner===me?'Đối thủ ':'Bạn ')+action[state.reason];
    }
    const symbols=['trống','X','O'];
    let state,mode='',me,players,deadline,selected=-1,cursor=112,resultTimer;
    const mine=()=>state && !state.over && state.turn===me;
    function resize() {
        const available=Math.max(0,Math.min(space.clientWidth,space.clientHeight)-6);
        const ratio=window.devicePixelRatio || 1;
        const side=Math.floor(available*ratio/E.size)*E.size/ratio;
        board.style.width=board.style.height=side+'px';
        board.style.setProperty('--stroke',Math.max(2,Math.round(side/135))+'px');
    }
    window.addEventListener('resize',resize);
    new ResizeObserver(resize).observe(space);
    function paint() {
        const last=state.moves[state.moves.length-1];
        cells.forEach((el,i)=>{
            const preview=i===selected;
            el.dataset.mark=preview?(state.first===me?1:2):state.board[i];
            el.tabIndex=i===cursor?0:-1;
            el.classList.toggle('is-preview',preview);
            el.classList.toggle('is-last',i===last);
            el.classList.toggle('is-guide',selected>=0 && (i%15===selected%15 || Math.floor(i/15)===Math.floor(selected/15)));
            el.setAttribute('aria-label','Hàng '+(Math.floor(i/15)+1)+', cột '+(i%15+1)+', '+symbols[state.board[i]]+(preview?', đang chọn':''));
        });
        $('play').disabled=selected<0;
        strike.hidden=!state.line.length;
        if(!strike.hidden) {
            const a=state.line[0],b=state.line[state.line.length-1];
            const dx=b%15-a%15,dy=Math.floor(b/15)-Math.floor(a/15);
            strike.style.left=(a%15+.5)*100/15+'%';
            strike.style.top=(Math.floor(a/15)+.5)*100/15+'%';
            strike.style.width=Math.hypot(dx,dy)*100/15+'%';
            strike.style.transform='rotate('+Math.atan2(dy,dx)+'rad)';
        }
    }
    function play(i) {
        if(!state || ui.panel || !E.legal(state,me,i)) return;
        if(mode==='online') G.online.move(i);
        else G.local.act(i);
    }
    for(let i=0;i<E.count;i++) {
        const el=node('button',undefined,'cr-cell g-piece');
        el.tabIndex=-1;
        el.onclick=()=>{
            if(!mine() || state.board[i]) return;
            cursor=i;
            if(settings.single || selected===i) play(i);
            else { selected=i; paint(); }
        };
        cells.push(el);
        board.append(el);
    }
    document.addEventListener('keydown',e=>{
        if(!state || ui.panel || state.over || e.altKey || e.metaKey || e.ctrlKey) return;
        if(e.key==='Enter' && (board.contains(e.target) || !e.target.closest('button,a,input'))) {
            e.preventDefault();
            if(!e.repeat) play(cursor);
            return;
        }
        const delta={ArrowLeft:-1,ArrowRight:1,ArrowUp:-15,ArrowDown:15}[e.key];
        if(!delta) return;
        e.preventDefault();
        if(cursor+delta<0 || cursor+delta>=225 || (delta===1 && cursor%15===14) || (delta===-1 && cursor%15===0)) return;
        cursor+=delta;
        selected=mine() && !state.board[cursor]?cursor:-1;
        paint();
        cells[cursor].focus({preventScroll:true});
    });
    function tick() {
        if(!state || state.over || mode!=='online') return;
        const left=Math.max(0,Math.ceil((deadline-performance.now())/1000));
        $('seat-'+Number(!mine())).querySelector('.cr-status').textContent='Đến lượt · '+left+'s';
    }
    function people() {
        players.forEach((p,i)=>{
            const el=$('seat-'+Number(i!==me));
            el.classList.toggle('is-turn',!state.over && state.turn===i);
            const portrait=el.querySelector('.g-portrait');
            const id=JSON.stringify([p.name,p.avatar,p.bot]);
            if(portrait.dataset.id!==id) {
                portrait.firstElementChild.replaceWith(avatar(p,p.bot?'🐰':'♡'));
                portrait.dataset.id=id;
            }
            el.querySelector('strong').textContent=p.name;
            el.querySelector('b').textContent=state.first===i?'X':'O';
            const tag=p.bot?'Máy':p.connected===false?'Mất mạng':me===i?'Bạn':'Đối thủ';
            el.querySelector('.cr-status').textContent=!state.over && state.turn===i?(p.bot?'Máy đang đi':'Đến lượt'):tag;
        });
        tick();
    }
    function results(key) {
        const pos=config.position(state,me);
        const skip=mode==='local' && data.match.undo;
        const {points,xp}=config.prizes[pos];
        if(!skip && G.award(mode,state,pos,0,key)) ui.sound(pos===0?'win':'lose');
        if(mode==='local') { data.match=null; G.save(); }
        $('result-title').textContent=['Bạn thắng!','Hoà','Bạn thua'][pos];
        $('result-note').textContent=reason()+' · '+(skip?'Đã đi lại, không tính thành tích':
            '+'+points+' điểm · +'+xp+' kinh nghiệm');
        $('xp').value=profile.xp%100;
        $('xp-label').textContent='Cấp '+(1+Math.floor(profile.xp/100))+' · '+profile.xp%100+'/100';
        $('totals').textContent=mode==='online'?'Tỉ số phòng · '+players[me].total+' – '+players[1-me].total:'';
        ui.stats();
        ui.modal(null);
        resultTimer=setTimeout(()=>{
            ui.modal($('results'));
            if(!pos) ui.confetti();
        },1200);
    }
    function show(next,seats,seat,kind,start,ms,key) {
        // Ván cục bộ được cập nhật tại chỗ. Gói online có thể chỉ đổi kết nối.
        const changed=kind==='local' || start || !state ||
            state.moves.length!==next.moves.length || state.over!==next.over;
        state=next; players=seats; me=seat; mode=kind;
        deadline=performance.now()+ms;
        people();
        if(!changed) return;
        clearTimeout(resultTimer);
        if(start) { cursor=112; ui.modal(null); resize(); }
        else if(!state.over) {
            ui.sound('play');
            if(mine() && settings.vibrate && navigator.vibrate) navigator.vibrate(60);
        }
        selected=-1;
        paint();
        $('undo').hidden=mode==='online' || state.over;
        $('undo').disabled=state.moves.length<=state.first;
        $('resign').hidden=$('play').hidden=state.over;
        $('review').hidden=!state.over;
        $('feedback').textContent=config.rules[state.rule]+' · '+(state.over?reason():
            mine()?settings.single?'Lượt của bạn':'Chạm hai lần hoặc bấm Đánh':'Lượt đối thủ');
        if(state.over) results(key);
    }
    $('play').onclick=()=>play(selected);
    $('undo').onclick=()=>G.local.undo();
    $('resign').onclick=()=>{
        if(!state || state.over) return;
        G.menu.confirmAction('Xin thua ván này?','Xin thua',()=>{
            if(!state || state.over) return;
            if(mode==='local') G.local.resign();
            else G.online.resign();
        });
    };
    const view=node('button','Xem bàn cờ');
    $('again').after(view);
    view.onclick=()=>ui.modal(null);
    $('review').onclick=()=>{clearTimeout(resultTimer);ui.modal($('results'));};
    G.table={show,tick,modal:ui.modal,stats:ui.stats,bubble:ui.bubble,
        get panel(){return ui.panel;},get active(){return state && !state.over;},get mode(){return mode;},
        clear(){clearTimeout(resultTimer);G.local.cancel();mode='';state=null;}};
}(window.Game));
