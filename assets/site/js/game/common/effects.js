(function(G) {
    'use strict';
    const {root,$,node,data,settings,save,boot}=G;
    let currentModal=null, previousFocus=null, lastTick=performance.now(), audioContext=null, unlocked=false;
    function stats() {
        $('level').textContent = Math.floor(data.profile.xp / 100) + 1;
        $('points').textContent = data.profile.points;
        $('progress').value=data.profile.xp%100;
        root.classList.toggle('g-reduced',settings.reduce);
        $('sound').classList.toggle('is-muted',!data.profile.sound);
        $('sound').setAttribute('aria-pressed', String(data.profile.sound));
        $('sound').setAttribute('aria-label', data.profile.sound ? 'Tắt âm thanh' : 'Bật âm thanh');
    }
    function unlock() {
        unlocked = true;
        var Audio = window.AudioContext || window.webkitAudioContext;
        if (!audioContext && Audio) try { audioContext = new Audio(); } catch (ignored) { return; }
        if (audioContext && audioContext.state === 'suspended') audioContext.resume().catch(function () {});
    }
    function sound(kind) {
        if (!unlocked || !settings.volume || !data.profile.sound || !audioContext || audioContext.state !== 'running') return;
        var notes = {deal:[400,500,620],play:[560,740],pass:[260],cut:[160,320,640],win:[523,659,784,1047],lose:[440,330,220]}[kind];
        notes.forEach(function (freq,i) {
            var osc = audioContext.createOscillator(), gain = audioContext.createGain(), at = audioContext.currentTime + i * .065;
            osc.type = 'sine'; osc.frequency.value = freq;
            gain.gain.setValueAtTime(0,at); gain.gain.linearRampToValueAtTime(.00065*settings.volume,at+.008); gain.gain.exponentialRampToValueAtTime(.001,at+.12);
            osc.connect(gain); gain.connect(audioContext.destination); osc.start(at); osc.stop(at+.13);
        });
    }
    function bubble(p,face) {
        var b=$('seat-'+p).querySelector('.g-bubble'); b.textContent=face; b.hidden=false;
        if(b._timer) clearTimeout(b._timer); b._timer=setTimeout(function () { b.hidden=true; },2200);
    }
    function confetti() {
        var box=$('confetti'); box.replaceChildren();
        for(var i=0;i<36;i++) { var piece=node('i'); piece.style.left=Math.random()*100+'%'; piece.style.background=['#ff9dbc','#fff0f3','#e9577f','#b0b2f8'][i%4]; piece.style.animationDelay=Math.random()*.6+'s'; box.appendChild(piece); }
        setTimeout(function () { box.replaceChildren(); },3200);
    }
    function modal(el) {
        if(el && el!==$('welcome')) el.classList.toggle('g-lobby',!G.table.active);
        if(currentModal===el) return;
        if(el && !currentModal) previousFocus=document.activeElement;
        if(currentModal) currentModal.hidden=true;
        root.classList.toggle('g-covered',!!el);
        currentModal=el;
        if(el) { el.hidden=false; el.querySelector('.g-panel').scrollTop=0; el.tabIndex=-1; el.focus({preventScroll:true}); }
        else if(previousFocus&&previousFocus.getClientRects().length) previousFocus.focus();
        lastTick=performance.now();
    }
    $('sound').addEventListener('click',function () { unlock(); data.profile.sound=!data.profile.sound; stats(); save(); if(data.profile.sound) sound('play'); });
    root.querySelectorAll('[data-emote]').forEach(button=>button.onclick=()=>{
        const face=button.dataset.emote;
        if(G.table.mode==='online') return G.online.send({t:'emote',face});
        bubble(0,face);
        if(Math.random()<.65) setTimeout(()=>{
            if(!document.hidden && G.table.mode==='local') bubble(1+Math.floor(Math.random()*(boot.players-1)),['😊','👏','😮'][Math.floor(Math.random()*3)]);
        },900);
    });
    document.addEventListener('keydown',function (event) {
        if(!unlocked) unlock();
        if(currentModal) {
            if(event.key==='Escape') G.menu.back();
            if(event.key==='Tab') {
                var focusable=Array.from(currentModal.querySelectorAll('button:not(:disabled),a,input,select')).filter(function (el) { return el.getClientRects().length; }), first=focusable[0], last=focusable[focusable.length-1];
                if(event.shiftKey&&(document.activeElement===first || document.activeElement===currentModal)) { event.preventDefault(); last.focus(); }
                else if(!event.shiftKey&&document.activeElement===last) { event.preventDefault(); first.focus(); }
            }
            return;
        }
    });
    root.addEventListener('pointerdown',function () { if(!unlocked) unlock(); },{once:true});

    G.ui={modal,stats,bubble,unlock,sound,confetti,get panel(){return currentModal;},get lastTick(){return lastTick;}};
}(window.Game));
