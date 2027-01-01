(function (G) {
    'use strict';
    const {root,$,E,node,data,settings,save,avatar}=G;
    const {modal,stats,bubble,unlock,sound,confetti}=G.ui;
    let handLayout=null, duration=20000, players=[], mode='', observation, turnKey, deadline;
    let names;
    var ranks = ['3','4','5','6','7','8','9','10','J','Q','K','A','2'];
    var suits = ['♠','♣','♦','♥'], suitNames = ['bích','chuồn','rô','cơ'];
    var positions = ['Nhất','Nhì','Ba','Bét'], selected = new Set(), hints = [], hintIndex = 0;
    var state = null, remaining = 20000, sortGroups = false;
    var drag = null;
    function label(c) { return ranks[E.rank(c)] + ' ' + suitNames[c%4]; }
    function card(c, interactive) {
        var el = node(interactive ? 'button' : 'span',undefined,'tl-card g-piece' + (c%4>1 ? ' is-red' : ''));
        if (interactive) { el.type = 'button'; el.dataset.card = String(c); el.setAttribute('aria-pressed',String(selected.has(c))); }
        el.setAttribute('aria-label',label(c));
        var corner = node('span',ranks[E.rank(c)],'tl-corner'); corner.appendChild(node('small',suits[c%4]));
        el.appendChild(corner); el.appendChild(node('span',suits[c%4],'tl-pip'));
        el.appendChild(node('span',ranks[E.rank(c)] + suits[c%4],'tl-reverse'));
        Array.prototype.forEach.call(el.children,function (child) { child.setAttribute('aria-hidden','true'); });
        return el;
    }
    function handOrder() {
        var hand = E.sort(state.hands[0]); if (!sortGroups) return hand;
        var left = hand.slice(), grouped = [];
        // Lấy bộ dài trước để việc xếp giữ được sảnh và hàng đang có.
        E.candidates(hand).filter(function (c) { return c.size > 1; }).sort(function (a,b) { return b.size-a.size || a.high-b.high; }).forEach(function (c) {
            if (c.cards.every(function (x) { return left.indexOf(x)>=0; })) { grouped = grouped.concat(c.cards); left = left.filter(function (x) { return c.cards.indexOf(x)<0; }); }
        });
        return grouped.concat(left);
    }
    function layoutPile() {
        ['pile','previous'].forEach(function(id){
            var pile=$(id),cards=Array.from(pile.children); if(!cards.length)return;
            var width=cards[0].offsetWidth;
            var step=Math.min(width*.7,(pile.clientWidth-width)/Math.max(1,cards.length-1));
            cards.forEach(function(el,i){el.style.marginLeft=i?(step-width)+'px':'0px';});
        });
    }
    function layoutHand() {
        if (!state) return;
        layoutPile();
        var hand = $('hand'), cards = hand.querySelectorAll('button'); if (!cards.length) return;
        var w = hand.clientWidth, cw = cards[0].offsetWidth;
        var step = Math.max(22,Math.min(48,(w-cw)/Math.max(1,cards.length-1))), start = (w-(cards.length-1)*step-cw)/2;
        cards.forEach(function (el,i) { el.style.left = start+i*step+'px'; el.style.setProperty('--tilt',(innerWidth<=600?0:i-(cards.length-1)/2)*.45+'deg'); });
        handLayout = {start:start, step:step, cards:Array.from(cards)};
    }
    function renderHand(deal) {
        var hand = $('hand'); hand.replaceChildren();
        handOrder().forEach(function (c,i) { var el = card(c,true); el.style.setProperty('--delay',i*35+'ms'); hand.appendChild(el); });
        layoutHand(); hand.classList.toggle('is-dealing',!!deal);
        if (deal) setTimeout(function () { hand.classList.remove('is-dealing'); },1200);
    }
    function updateSelection() {
        if (!state) return;
        $('hand').querySelectorAll('button').forEach(function (el) { var on = selected.has(Number(el.dataset.card)); el.classList.toggle('is-selected',on); el.setAttribute('aria-pressed',String(on)); });
        var o = observation, error = E.reason(o,Array.from(selected));
        if(players[0].auto) error='Máy đánh hộ';
        $('play').disabled = !!error;
        $('pass').disabled = !!players[0].auto || state.over || o.inactive || state.turn !== 0 || !state.pile || state.passed[0];
        $('hint').disabled = state.over || o.inactive;
        $('feedback').textContent = selected.size ? error || 'Bộ hợp lệ · Bấm Đánh để ra bài' : 'Chạm lá để chọn · Kéo ngang để chọn nhiều lá';
    }
    function status(p) {
        if (!p && players[p].auto) return 'Máy đánh hộ';
        if (state.frozen.indexOf(p)>=0) return 'Cóng';
        var pos = state.order.indexOf(p); if (pos>=0) return positions[pos];
        if (state.passed[p]) return 'Bỏ lượt';
        return state.turn===p&&!state.over ? (p===0?'Lượt của bạn':'Đang nghĩ') : p===0?state.hands[p].length+' lá':'';
    }
    function render(deal) {
        for (var p=0;p<4;p++) {
            var seat=$('seat-'+p); seat.classList.toggle('is-turn',state.turn===p&&!state.over); seat.classList.toggle('is-out',state.frozen.indexOf(p)>=0||state.order.indexOf(p)>=0);
            seat.querySelector('.tl-seat-status').textContent=status(p);
            if(p) { seat.querySelector('.tl-count').textContent=state.hands[p].length; seat.classList.toggle('is-last-card',state.hands[p].length===1); }
        }
        var pile=$('pile');
        if(state.last&&!state.last.pass&&pile.dataset.move!==state.played.join(',')) {
            $('previous').replaceChildren(); Array.from(pile.children).forEach(function(el){$('previous').appendChild(el.cloneNode(true));});
            pile.dataset.move=state.played.join(',');
        }
        pile.replaceChildren();
        if (state.pile) {
            pile.style.setProperty('--fly-x',state.owner===1?'180px':state.owner===3?'-180px':'0px');
            pile.style.setProperty('--fly-y',state.owner===0?'130px':state.owner===2?'-130px':'0px');
            state.pile.cards.forEach(function (c) { pile.appendChild(card(c,false)); });
        }
        layoutPile();
        var text = state.over ? 'Ván chơi đã kết thúc' : (state.turn===0 ? 'Lượt của bạn' : 'Lượt '+names[state.turn]+(players[state.turn].bot?' · Máy':''));
        if (state.opening) text='Mở bằng 3 bích · '+text;
        if (state.last && state.last.pass && !state.over) text+=' · '+(state.last.player===0?'Bạn':names[state.last.player])+' bỏ lượt';
        $('announcement').textContent=text;
        renderHand(deal); updateSelection(); updateClock();
    }
    function updateClock() {
        $('timer').textContent=Math.ceil(remaining/1000);
        if (state) $('seat-'+state.turn).querySelector('.tl-clock-hand').style.transform='rotate('+((duration-remaining)/duration*360)+'deg)';
    }
    function effect() {
        sound(state.last.pass?'pass':state.last.cut?'cut':'play');
        if(state.last.cut) {
            root.classList.add('is-shaking'); $('flash').hidden=false;
            setTimeout(function () { root.classList.remove('is-shaking'); $('flash').hidden=true; },800);
        }
        if (settings.vibrate && navigator.vibrate && (state.turn===0 || state.last.cut)) navigator.vibrate(60);
    }
    function resultName(x) {
        return x.name+(x.bot?' · Máy':x.left?' · Đã rời phòng':x.auto?' · Máy đánh hộ':'');
    }
    function results() {
        var pos=state.order.indexOf(0), frozen=state.frozen.indexOf(0)>=0;
        if(G.award(mode,state,pos,state.cuts,turnKey)) {
            sound(pos===0?'win':'lose');
            if(pos===0) confetti();
        }
        $('result-title').textContent=pos===0?'Bạn về nhất!':frozen?'Bạn bị cóng':'Bạn về '+positions[pos].toLowerCase();
        $('result-note').textContent='+'+(frozen?14:[40,28,20,14][pos])+' kinh nghiệm'+(state.white?' · '+state.white:'');
        var list=$('rankings'); list.replaceChildren();
        state.order.forEach(function (p,i) {
            var row=node('section',undefined,'tl-result-row'), head=node('header');
            head.appendChild(node('b',String(i+1))); head.appendChild(node('strong',resultName(players[p])+(state.frozen.indexOf(p)>=0?' · Cóng':'')));
            var total=E.totals(state)[p]; head.appendChild(node('em',(total>0?'+':'')+total)); row.appendChild(head);
            var score=state.scores[p]; row.appendChild(node('p',[['Hạng',score.rank],['Chặt',score.cut],['Thối',score.rotten],['Cóng',score.freeze]].filter(function(x){return x[1]!==0;}).map(function(x){return x[0]+' '+(x[1]>0?'+':'')+x[1];}).join(' · ')));
            var reveal=node('div',undefined,'tl-reveal'); reveal.setAttribute('aria-label','Bài còn lại của '+names[p]);
            state.hands[p].forEach(function (c) { var el=node('span',ranks[E.rank(c)]+suits[c%4],c%4>1?'is-red':''); el.setAttribute('aria-label',label(c)); reveal.appendChild(el); }); row.appendChild(reveal); list.appendChild(row);
        });
        $('xp').value=data.profile.xp%100; $('xp-label').textContent='Cấp '+(Math.floor(data.profile.xp/100)+1)+' · '+data.profile.xp%100+'/100';
        $('totals').replaceChildren();
        if(mode==='online') {
            $('totals').append(node('h3','Tổng điểm phòng'));
            players.slice().sort((a,b)=>b.total-a.total).forEach(x=>{
                const row=node('div');
                row.append(node('span',resultName(x)),node('b',(x.total>0?'+':x.total<0?'−':'')+Math.abs(x.total)));
                $('totals').append(row);
            });
        }
        stats(); modal($('results'));
    }
    function hint() {
        if(!state||state.over) return;
        if(!hints.length) hints=E.moves(observation);
        if(!hints.length) { $('feedback').textContent=state.turn!==0?'Chờ đến lượt của bạn':'Chưa có bộ chặn. Bạn có thể bỏ lượt.'; return; }
        selected=new Set(hints[hintIndex++%hints.length].cards); updateSelection();
    }
    function play() { if(!state || players[0].auto) return; var error=E.reason(observation,Array.from(selected)); if(error) $('feedback').textContent=error; else act(0,Array.from(selected)); }
    function pass() { if(!$('pass').disabled) act(0,null); }
    $('play').addEventListener('click',play); $('pass').addEventListener('click',pass); $('hint').addEventListener('click',hint);
    $('sort').addEventListener('click',function () { sortGroups=!sortGroups; $('sort').textContent=sortGroups?'Xếp: bộ':'Xếp: số'; if(state) { renderHand(false); updateSelection(); } });
    function select(c,on) { if(on) selected.add(c); else selected.delete(c); updateSelection(); }
    $('hand').addEventListener('pointerdown',function (event) {
        var target=event.target.closest('button[data-card]'); if(!target||!state||state.over||event.button!==0) return;
        event.preventDefault(); unlock(); var c=Number(target.dataset.card); target.focus();
        drag={id:event.pointerId,on:!selected.has(c),seen:new Set([c])}; select(c,drag.on); $('hand').setPointerCapture(event.pointerId);
    });
    $('hand').addEventListener('pointermove',function (event) {
        if(!drag||event.pointerId!==drag.id||!handLayout) return;
        var rect=$('hand').getBoundingClientRect(), x=event.clientX-rect.left;
        if(event.clientY<rect.top-30||event.clientY>rect.bottom+20) return;
        var i=Math.max(0,Math.min(handLayout.cards.length-1,Math.floor((x-handLayout.start)/handLayout.step))), c=Number(handLayout.cards[i].dataset.card);
        if(!drag.seen.has(c)) { drag.seen.add(c); select(c,drag.on); }
    });
    ['pointerup','pointercancel','lostpointercapture'].forEach(function (type) { $('hand').addEventListener(type,function () { drag=null; }); });
    $('hand').addEventListener('click',function (event) { var el=event.target.closest('button[data-card]'); if(el&&event.detail===0) { var c=Number(el.dataset.card); select(c,!selected.has(c)); } });
    document.addEventListener('keydown',function (event) {
        if(G.ui.panel) return;
        if(event.repeat||/INPUT|TEXTAREA|SELECT/.test(event.target.tagName)) return;
        if(event.key==='Enter'&&(event.target.closest('.tl-hand')||!event.target.closest('button,a'))) { event.preventDefault(); play(); }
        if(event.code==='Space'&&(event.target.closest('.tl-hand')||!event.target.closest('button,a'))) { event.preventDefault(); pass(); }
        if(event.key.toLowerCase()==='h') { event.preventDefault(); hint(); }
    });
    window.addEventListener('resize',layoutHand);
    function act(p,cards) {
        if(mode==='local') G.local.act(p,cards);
        else if(mode==='online') G.online.move(cards);
    }
    function show(next,people,kind,ms,total,key,deal) {
        const changed=key!==turnKey || mode!==kind;
        mode=kind;
        players=people;
        names=people.map(x=>x.name);
        state=next;
        observation=state.observation || E.observation(state,0);
        remaining=ms;
        duration=total;
        deadline=performance.now()+ms;
        turnKey=key;
        if (deal) {
            sortGroups=settings.groups;
            $('sort').textContent=sortGroups?'Xếp: bộ':'Xếp: số';
            $('previous').replaceChildren();
            $('pile').replaceChildren();
            $('pile').dataset.move='';
            modal(null);
        }
        players.forEach((x,i)=>{
            const seat=$('seat-'+i);
            const tag=x.bot?'Máy':x.auto?'Máy đánh hộ':x.connected===false?'Mất mạng':'';
            seat.querySelector('strong').textContent=x.name;
            seat.setAttribute('aria-label',tag?x.name+' '+tag:x.name);
            if(i) {
                const badge=seat.querySelector('.tl-machine');
                badge.hidden=!tag;
                badge.textContent=tag;
            }
            const portrait=seat.querySelector('.g-portrait');
            const id=JSON.stringify([x.avatar,x.bot]);
            if(portrait.dataset.id!==id) {
                portrait.firstElementChild.replaceWith(avatar(x,['♡','🐱','🦊','🐼'][i]));
                portrait.dataset.id=id;
            }
        });
        $('return').hidden=!players[0].auto;
        if(changed || deal) {
            selected.clear(); hints=[]; hintIndex=0; drag=null;
            render(deal);
            if(deal) sound('deal');
            else if(state.last) effect();
            if(state.over) results();
        } else {
            if(state.over && G.ui.panel===$('results')) return results();
            $('seat-0').querySelector('.tl-seat-status').textContent=status(0);
            updateSelection();
            updateClock();
        }
    }
    function tick(ms) {
        if(!state || state.over) return;
        remaining=mode==='online'? Math.max(0,deadline-performance.now()) : ms;
        updateClock();
        if (settings.auto && !players[0].auto && !$('pass').disabled && remaining<duration-450 && !E.moves(observation).length) pass();
    }
    G.table={show,tick,modal,stats,bubble,unlock,layoutPile,card,
        get active(){return state && !state.over;},get panel(){return G.ui.panel;},get mode(){return mode;},
        clear(){mode='';state=null;turnKey=null;},
        get lastTick(){return G.ui.lastTick;}};
}(window.Game));
