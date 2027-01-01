(function (G) {
    'use strict';
    const {menu,online,local,table,$}=G;
    const query=new URLSearchParams(location.search);
    const invite=query.get('phong');
    const reconnect=online.saved();
    if(!history.state?.game) history.pushState({game:true},'',location.href);
    window.addEventListener('popstate',()=>{
        if(table.panel===$('welcome')) return history.back();
        history.pushState({game:true},'',G.boot.share);
        menu.back();
    });
    table.stats();
    if(reconnect || /^\d{6}$/.test(invite) || query.has('online')) menu.open(invite || reconnect);
    else menu.home();
    setInterval(()=>{
        if(table.mode==='local') local.tick();
        if(table.mode==='online') table.tick();
    },100);
}(window.Game));
