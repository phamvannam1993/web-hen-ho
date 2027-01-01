(function(G) {
    'use strict';
    const {E,B,boot,table,data,profile,save}=G;
    const url=new URL('worker.js',document.currentScript.src);
    const {worker:version,engine,bot}=boot.versions;
    url.search=new URLSearchParams({v:version,engine,bot});
    const players=[boot,{name:'Thỏ Hồng',bot:true}];
    let state,match,worker,pending,timer,ready;
    function cancel() {
        clearTimeout(timer);
        ready=false;
        worker?.terminate();
        worker=null;
        pending=null;
    }
    function render(start) {
        cancel();
        match.moves=state.moves;
        table.show(state,players,0,'local',start);
        save();
        if(state.over || !state.turn) return;
        // Tính song song với thời gian chờ. Khi tạm dừng, tick giữ nguyên nước đã tính.
        timer=setTimeout(()=>{ready=true;tick();},450+Math.floor(Math.random()*451));
        const fallback=()=>{ pending=()=>B.choose(state,match.level,Math.random); };
        try {
            worker=new Worker(url);
            worker.onmessage=e=>{
                if(E.legal(state,1,e.data)) pending=()=>e.data;
                else fallback();
            };
            worker.onmessageerror=fallback;
            worker.onerror=fallback;
            worker.postMessage({state,level:match.level});
        } catch { fallback(); }
    }
    function resume() {
        match=data.match;
        state=E.create(match.first,match.rule,match.moves);
        render(true);
    }
    function start(again,options) {
        const first=again?1-state.first:options.first==='random'?Math.floor(Math.random()*2):Number(options.first==='bot');
        data.match={first,rule:again?state.rule:options.rule,level:profile.difficulty,moves:[],undo:false,awarded:false};
        resume();
    }
    function act(cell) {
        if(!E.legal(state,0,cell)) return;
        E.step(state,0,cell);
        render(false);
    }
    function undo() {
        const length=state.moves.length-(state.turn?1:2);
        if(length<0 || state.over) return;
        state=E.create(state.first,state.rule,state.moves.slice(0,length));
        match.undo=true;
        render(false);
        G.menu.notice('Đã đi lại. Ván này không tính điểm, kinh nghiệm và thành tích.');
    }
    function resign() {
        E.finish(state,1,'resign');
        render(false);
    }
    function tick() {
        if(!ready || !pending || table.panel || document.hidden) return;
        E.step(state,1,pending());
        render(false);
    }
    G.local={start,resume,act,undo,resign,tick,cancel};
}(window.Game));
