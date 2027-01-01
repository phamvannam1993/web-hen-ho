(function (G) {
    'use strict';
    const {boot,table,$}=G;
    const key=boot.storage+'-room';
    let socket, room, generation=0, retry, invite, lastSeq=0, sent, leaving=false;
    let active=false, delay=1000, watchdog, joining, dismissed;
    function remember(code) {
        try { if(code) sessionStorage.setItem(key,code); else sessionStorage.removeItem(key); } catch {}
    }
    function saved() { try { return sessionStorage.getItem(key); } catch { return null; } }
    function send(packet) {
        if(socket?.readyState!==1) { G.menu.notice('Đang kết nối lại…'); return false; }
        socket.send(JSON.stringify(packet));
        return true;
    }
    function stop() {
        generation++;
        active=false;
        delay=1000;
        joining=dismissed=null;
        clearTimeout(watchdog);
        clearTimeout(retry);
        if(socket) socket.close();
        socket=room=invite=sent=null;
        lastSeq=0;
        leaving=false;
        remember(null);
    }
    function exit(message) {
        G.menu.home();
        if(message) G.menu.notice(message);
    }
    function receive(m) {
        if(m.t==='replaced') return exit('Đã mở game ở nơi khác.');
        if(m.t==='left') {
            if(m.result && room) G.config.onLeave?.(m.result,room);
            return exit(m.message);
        }
        if(m.t==='error') {
            if(joining==='restore') return exit('Phòng đã đóng.');
            if(joining) invite=joining=null;
            sent=null; leaving=false;
            return G.menu.notice(m.message);
        }
        if(m.t==='list') {
            G.menu.list(m.list);
            if(joining) return;
            const remembered=room?.code || saved();
            const code=invite || remembered;
            if(code) {
                joining=code===remembered?'restore':'invite';
                if(joining==='invite') remember(null);
                send({t:'join',code});
                history.replaceState(history.state,'',boot.share);
            }
            return;
        }
        if(m.t==='emote') {
            if(room?.seat>=0 && m.seat>=0) table.bubble((m.seat+boot.players-room.seat)%boot.players,m.face);
            return;
        }
        if(m.t!=='state' || (room?.code===m.code && m.seq<=lastSeq)) return;
        if(invite && invite!==m.code)
            G.menu.notice('Bạn đang ở phòng '+m.code+'. Rời phòng rồi mở lại link để sang phòng '+invite+'.');
        joining=null;
        lastSeq=m.seq;
        const deal=!room || room.round!==m.round || table.mode!=='online';
        room=m;
        invite=null;
        remember(m.code);
        history.replaceState(history.state,'',boot.share);
        if(leaving) return void send({t:'leave'});
        if(m.result && m.people[m.me].ready) dismissed=m.round;
        if(m.seat>=0 && (m.playing || (m.result && dismissed!==m.round))) G.config.display(m,deal,table);
        else {
            if(m.seat<0 && table.mode==='online') table.clear();
            return G.menu.room(m);
        }
        if(m.playing && G.menu.managing()) G.menu.room(m);
    }
    async function connect(code) {
        active=true;
        joining=null;
        clearTimeout(watchdog);
        if(code) invite=code;
        const id=++generation;
        clearTimeout(retry);
        if(socket) socket.close();
        socket=null;
        function lost() {
            if(id!==generation) return;
            G.menu.notice('Mất kết nối. Đang thử lại…');
            clearTimeout(watchdog);
            retry=setTimeout(()=>connect(),delay);
            delay=Math.min(15000,delay*2);
        }
        try {
            const res=await fetch(boot.ticket,{cache:'no-store',credentials:'same-origin'});
            if(id!==generation) return;
            if(res.status===401) return G.menu.login(invite || room?.code);
            if(res.status===403) return exit('Tài khoản không thể chơi online.');
            const data=await res.json();
            if(id!==generation) return;
            if(!data.ok) return exit('Chơi online đang bảo trì');
            const ws=socket=new WebSocket(data.url+'?ticket='+encodeURIComponent(data.ticket)+'&game='+boot.slug);
            ws.onopen=()=>{ if(id===generation) { delay=1000; sent=null; G.menu.notice(''); } };
            ws.onmessage=e=>{ if(id===generation) { clearTimeout(watchdog); receive(JSON.parse(e.data)); } };
            ws.onclose=e=>{
                if(id!==generation) return;
                if(e.code===4001) return exit('Đã mở game ở nơi khác.');
                if(e.code===4008) return exit('Bạn thao tác quá nhanh.');
                lost();
            };
        } catch { lost(); }
    }
    function move(value,type='move') {
        if(!room?.playing || room.seats[room.seat]?.auto || (type==='move' && sent===room.turnId)) return;
        const {seat,round,turnId}=room;
        if(send({t:type,seat,round,turnId,...G.config.packet(value)})) sent=turnId;
    }
    function wake() {
        if(!active) return;
        if(socket?.readyState!==1) return connect();
        clearTimeout(watchdog);
        watchdog=setTimeout(()=>connect(),4000);
        try { send({t:'sync'}); } catch { connect(); }
    }
    document.addEventListener('visibilitychange',()=>{ if(!document.hidden) wake(); });
    window.addEventListener('online',wake);
    window.addEventListener('pageshow',e=>{ if(e.persisted) wake(); });
    G.online={connect,send,move,resign:()=>move(null,'resign'),stop,saved,get room(){return room;},
        leave(){leaving=true;send({t:'leave'});}};
}(window.Game));
