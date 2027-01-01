(function (G) {
    'use strict';
    const {boot,$,node,profile,data,settings,save,table,local,online,avatar}=G;
    const config=G.config;
    const levels={easy:'Dễ',medium:'Vừa',hard:'Khó'};
    const content=$('content');
    let previous, timer, screen, rooms=[], lobbyList;
    function notice(text) {
        clearTimeout(timer);
        $('notice').hidden=!text;
        $('notice').textContent=text;
        timer=setTimeout(()=>{ $('notice').hidden=true; },3600);
    }
    function button(text,fn,primary=false) {
        const b=node('button',text,primary?'g-primary':'');
        b.type='button';
        b.onclick=fn;
        return b;
    }
    function page(title,parent,...children) {
        previous=parent;
        screen=title;
        $('heading').textContent=title;
        content.replaceChildren(...children);
        if(online.room?.playing && title!=='Menu' && title!=='Rời bàn?' && online.room.seat>=0)
            content.prepend(node('p','Đồng hồ online vẫn chạy.'));
        table.modal($('page'));
        content.parentElement.scrollTop=0;
        $('back').focus({preventScroll:true});
    }
    function home() {
        if(table.mode==='local') save();
        online.stop();
        table.clear();
        table.stats();
        screen='home';
        $('resume').hidden=!data.match || data.match.awarded;
        table.modal($('welcome'));
        history.replaceState(history.state,'',boot.share);
    }
    function back() {
        if(table.panel===$('welcome')) return;
        if(table.panel===$('results')) return online.room?confirmLeave(() => table.modal($('results'))):home();
        if(table.panel) return previous();
        confirmLeave(resume);
    }
    function resume() { screen=''; table.modal(null); }
    function confirmAction(title,label,action) {
        page(title,resume,button('Tiếp tục',resume,true),button(label,()=>{
            resume();
            action();
        }));
    }
    function confirmLeave(cancel) {
        page('Rời bàn?',cancel,node('p',online.room?.playing?config.leave:online.room?'Bạn sẽ rời phòng.':'Bạn có thể chơi tiếp từ menu.'),
            button('Tiếp tục',cancel,true),button('Rời bàn',()=>online.room?online.leave():home()));
    }
    function rules(parent) {
        previous=parent;
        table.modal($('rules'));
    }
    function select(label,choices,value) {
        const row=node('fieldset',undefined,'g-segments'), group=node('div');
        row.append(node('legend',label),group);
        Object.entries(choices).forEach(([key,text])=>{
            const choice=node('label'), input=node('input');
            input.type='radio';
            input.name='g-'+label;
            input.value=key;
            input.checked=key===String(value);
            choice.append(input,node('span',text));
            group.append(choice);
        });
        return row;
    }
    function settingsPage(parent) {
        page('Cài đặt',parent);
        function option(label,obj,key,type='checkbox') {
            const row=node('label',label,'g-option'), field=node('input');
            field.type=type;
            if(type==='range') field.value=obj[key];
            else field.checked=obj[key];
            field.oninput=()=>{
                obj[key]=type==='range'?Number(field.value):field.checked;
                table.stats(); save();
            };
            row.append(field); content.append(row);
        }
        option('Âm thanh',profile,'sound');
        option('Âm lượng',settings,'volume','range');
        if(navigator.vibrate) option('Rung',settings,'vibrate');
        config.options({select,settings,content,option,save});
        option('Giảm hình động',settings,'reduce');
        content.append(button('Xong',parent,true));
    }
    function achievements() {
        const grid=node('div',undefined,'g-records');
        grid.append(node('b',''),node('b','Với máy'),node('b','Online'));
        for(const [k,text] of Object.entries(config.stats)) {
            grid.append(node('span',text));
            for(const st of [profile.stats.local,profile.stats.online])
                grid.append(node('strong',k==='rate'?Math.round(100*st.wins/(st.games||1))+'%':st[k]));
        }
        page('Thành tích',home,grid,node('p','Lưu trên thiết bị này.'));
    }
    function difficulty(parent) {
        let level=profile.difficulty;
        const descriptions=config.descriptions;
        page('Chơi với máy',parent);
        Object.keys(levels).forEach((key,i)=>{
            const row=node('label',undefined,'g-choice'), radio=node('input');
            radio.type='radio'; radio.name='g-level'; radio.checked=level===key;
            radio.onchange=()=>{ level=key; };
            row.append(radio,node('b',levels[key]),node('span',descriptions[i]));
            content.append(row);
        });
        const read=config.setup?.(content,select);
        const start=button('Bắt đầu',()=>{ profile.difficulty=level; local.start(false,read?.()); },true);
        start.id='g-start';
        if(data.match && !data.match.awarded) content.append(node('p','Bắt đầu sẽ thay ván đang chơi.'));
        content.append(start);
    }
    function pause() {
        page('Menu',resume,node('p',online.room?'Đồng hồ online vẫn chạy.':'Ván đang tạm dừng.'),
            button('Tiếp tục',resume,true),button('Luật chơi',()=>rules(pause)),button('Cài đặt',()=>settingsPage(pause)));
        if(!online.room) content.append(button('Ván mới',()=>difficulty(pause)));
        else {
            content.append(...inviteButtons(online.room.code));
            if(online.room.me===0) content.append(button('Quản lý phòng',()=>room(online.room)));
        }
        content.append(button('Rời bàn',()=>confirmLeave(pause)));
    }
    function link() { return boot.share+(online.room?'?phong='+online.room.code:''); }
    async function copy(value) {
        try { await navigator.clipboard.writeText(value); notice('Đã sao chép.'); }
        catch {
            const field=node('input');field.value=value;
            G.root.append(field); field.select();
            try { if(!document.execCommand('copy')) throw Error(); notice('Đã sao chép.'); }
            catch { window.prompt('Sao chép',value); }
            field.remove();
        }
    }
    async function share() {
        if(navigator.share) try { return await navigator.share({title:boot.title,url:link()}); }
        catch(e) { if(e.name==='AbortError') return; }
        copy(link());
    }
    function inviteButtons(code) {
        const group=node('div',undefined,'g-tools');
        group.append(button('Chép mã',()=>copy(code)),button('Chép link',()=>copy(link())),button('Chia sẻ',share));
        return [group];
    }
    function login(code) {
        online.stop();
        table.clear();
        const a=node('a','Đăng nhập','g-primary');
        a.href=boot.login+'?next='+encodeURIComponent('game/'+boot.slug+'?'+(code?'phong='+code:'online=1'));
        page('Chơi online',home,node('p','Đăng nhập để vào '+(code?'phòng '+code:'bàn')+'.'),a);
    }
    function join() {
        const form=node('form'), input=node('input');
        input.inputMode='numeric';input.maxLength=6;input.pattern='[0-9]{6}';input.required=true;
        input.placeholder='6 chữ số';input.setAttribute('aria-label','Mã phòng');
        const submit=button('Vào phòng',null,true);submit.type='submit';
        form.append(input,submit);
        form.onsubmit=e=>{e.preventDefault();online.send({t:'join',code:input.value});};
        page('Nhập mã phòng',lobby,form);
        input.focus();
    }
    function create() {
        const access=select('Loại phòng',{public:'Công khai',private:'Riêng tư'},'public');
        const time=select('Mỗi lượt',config.times,config.seconds);
        const extra=config.roomOption(select,levels,profile);
        const chosen=row=>row.querySelector('input:checked').value;
        const hint=node('p','Chỉ ai có mã hoặc link mới vào được.');
        hint.hidden=true;
        access.onchange=()=>{ hint.hidden=chosen(access)!=='private'; };
        page('Tạo phòng',lobby,access,hint,time,extra,button('Tạo phòng',()=>online.send({t:'create',
            private:chosen(access)==='private',seconds:Number(chosen(time)),[config.field]:chosen(extra)}),true));
    }
    function list(items) {
        rooms=items;
        if(!lobbyList) return;
        lobbyList.replaceChildren();
        if(!rooms.length) lobbyList.append(node('p','Chưa có phòng công khai.'));
        rooms.forEach(x=>{
            const row=node('div',undefined,'g-person');
            row.append(node('strong',x.name),node('span',x.count+'/'+boot.players),button('Vào',()=>online.send({t:'join',code:x.code})));
            lobbyList.append(row);
        });
    }
    function lobby() {
        lobbyList=node('div');
        page('Chơi online',home,button('Vào bàn ngay',()=>online.send({t:'quick'}),true),
            button('Tạo phòng',create),button('Nhập mã phòng',join),node('h3','Phòng công khai'),lobbyList);
        list(rooms);
    }
    function open(code) {
        if(!/^\d{6}$/.test(code)) code=null;
        if(!boot.member) return login(code);
        function proceed() {
            profile.disclosed=true;save();
            rooms=[];lobby();online.connect(code);
        }
        if(!profile.disclosed) page('Chơi online',home,node('p','Người trong phòng sẽ thấy tên và ảnh đại diện của bạn. Chủ phòng công khai còn hiện tên trong danh sách phòng.'),button('Tiếp tục',proceed,true));
        else proceed();
    }
    function room(m) {
        if(table.panel===$('page') && screen==='Rời bàn?') return;
        const host=m.me===0, managing=m.playing && m.seat>=0;
        const same=screen==='Phòng '+m.code && table.panel===$('page');
        const offset=same?content.parentElement.scrollTop:0;
        const roster=node('div');
        for(let i=0;i<boot.players;i++) {
            const p=m.people[i], row=node('div',undefined,'g-person');
            const pic=node('div',undefined,'g-portrait');
            pic.append(p?avatar(p):avatar({},'·'));
            row.append(pic,node('strong',p?p.name:config.empty));
            if(p) {
                row.append(node('span',!p.connected?'Mất mạng':!i?'Chủ phòng':p.ready?'Sẵn sàng':'Đang chờ'));
                if(host && i && (!managing || config.kickDuringPlay)) row.append(button('Mời ra',()=>online.send({t:'kick',index:i,seq:m.seq})));
            }
            roster.append(row);
        }
        const cancel=()=>{ screen=''; room(online.room); };
        const leave=()=>confirmLeave(cancel);
        const alone=host && m.people.length===1, ready=m.people[m.me].ready;
        const action=host?button('Bắt đầu',()=>online.send({t:'start'}),!alone):
            button(ready?'Huỷ sẵn sàng':'Sẵn sàng',()=>online.send({t:'ready',on:!ready}),true);
        action.disabled=host && (alone || !m.people.every((p,i)=>p.connected && (!i||p.ready)));
        const main=managing?button('Tiếp tục',resume,true):m.playing?
            node('p','Ván đang diễn ra. Bạn sẽ vào ván sau.'):alone?button('Mời bạn bè',share,true):action;
        page('Phòng '+m.code,managing?pause:leave,
            node('p',(m.private?'Riêng tư':'Công khai')+' · '+m.seconds+' giây · '+config.summary(m,levels)),
            main,...inviteButtons(m.code),roster);
        if(alone && !m.playing) content.append(action);
        if(host) {
            if(!m.playing && action.disabled) content.append(node('p','Cần ít nhất 2 người và tất cả sẵn sàng.'));
            content.append(button(m.private?'Chuyển sang công khai':'Chuyển sang riêng tư',()=>online.send({t:'privacy'})));
        }
        if(!managing) content.append(button('Rời bàn',leave));
        if(same) content.parentElement.scrollTop=offset;
    }
    $('avatar').append(avatar(boot));
    $('menu').onclick=pause;
    $('back').onclick=$('close-rules').onclick=back;
    $('bot').onclick=()=>difficulty(home);
    $('resume').onclick=local.resume;
    $('online').onclick=()=>open();
    $('return').onclick=()=>online.send({t:'return'});
    $('open-settings').onclick=()=>settingsPage(home);
    $('open-stats').onclick=achievements;
    $('open-rules').onclick=()=>rules(home);
    $('help').onclick=()=>rules(resume);
    $('open-invite').onclick=$('share').onclick=share;
    $('again').onclick=()=>online.room?online.send({t:'ready'}):local.start(true);
    $('home').onclick=()=>online.room?back():home();
    G.menu={confirmAction,open,back,home,login,list,room,notice,
        managing:()=>table.panel===$('page') && screen.startsWith('Phòng ')};
}(window.Game));
