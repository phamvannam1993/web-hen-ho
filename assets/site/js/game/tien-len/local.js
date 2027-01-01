(function (G) {
    'use strict';
    const {E,B,$,table,boot,data,profile,save}=G;
    const players=[boot,...['Mèo Mơ','Cáo Hồng','Gấu Bông'].map(name=>({name,bot:true}))];
    let state, match, pending, wait, lastTick;
    function schedule() {
        pending=-1;
        if(state.over) return;
        for(let p=1;p<4;p++) {
            if(state.passed[p] && E.moves(E.observation(state,p)).length) { pending=p; break; }
        }
        if(pending<0 && state.turn!==0) pending=state.turn;
        wait=600+Math.random()*900;
    }
    function render(deal) {
        lastTick=performance.now();
        table.show(state,players,'local',match.remaining,20000,match.actions.length,deal);
        schedule();
        save();
    }
    function start(again) {
        const previous=again && state?.over ? state.order[0] : null;
        state=E.create(Math.random,previous);
        state.cuts=0;
        data.match=match={initial:state.hands.map(h=>h.slice()),previous,actions:[],level:profile.difficulty,remaining:20000,awarded:false};
        render(true);
    }
    function resume() {
        match=data.match;
        state=E.create(Math.random,match.previous,match.initial);
        state.cuts=0;
        for(const [p,cards] of match.actions) {
            E.step(state,p,cards);
            if(!p && state.last.cut) state.cuts++;
        }
        render(true);
        const plays=match.actions.filter(a=>a[1]);
        if(state.pile && plays.length>1) {
            plays[plays.length-2][1].forEach(c=>$('previous').append(table.card(c,false)));
            table.layoutPile();
        }
    }
    function act(p,cards) {
        if(!state || state.over || table.panel) return;
        try { E.step(state,p,cards); }
        catch(error) { $('feedback').textContent=error.message; return; }
        if(!p && state.last.cut) state.cuts++;
        match.actions.push([p,cards]);
        match.remaining=20000;
        render(false);
    }
    function tick() {
        const now=performance.now(), delta=Math.max(0,now-Math.max(lastTick,table.lastTick));
        lastTick=now;
        if(document.hidden || table.panel || !state || state.over) return;
        match.remaining=Math.max(0,match.remaining-delta);
        if(pending>=0 && (wait-=delta)<=0) {
            const cards=B.choose(E.observation(state,pending),match.level,Math.random);
            if(cards || state.turn===pending) return act(pending,cards);
            schedule();
        }
        if(!match.remaining) return act(state.turn,state.pile?null:E.moves(E.observation(state,state.turn))[0].cards);
        table.tick(match.remaining);
    }
    document.addEventListener('visibilitychange',()=>{ lastTick=performance.now(); if(document.hidden && table.mode==='local') save(); });
    window.addEventListener('pagehide',()=>{ if(table.mode==='local') save(); });
    G.local={start,resume,act,tick};
}(window.Game));
