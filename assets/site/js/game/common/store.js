(function () {
    'use strict';
    var root = document.getElementById('g-root'); if (!root) return;
    const config=window.GameConfig;
    var boot = JSON.parse(document.getElementById('g-boot').textContent);
    var $ = function (id) { return document.getElementById('g-' + id); };
    var defaults = function () { return {version:1, profile:{points:0, xp:0, streak:0, sound:true, difficulty:'medium'}, match:null}; };
    var data = defaults();
    function validNumber(n) { return Number.isSafeInteger(n) && n >= 0 && n <= 1000000000; }
    function restore() {
        try {
            var raw = localStorage.getItem(boot.storage); if (!raw) return;
            if (raw.length > 250000) throw new Error('Dữ liệu quá dài');
            var saved = JSON.parse(raw), p = saved.profile;
            if (saved.version !== 1 || !p || !['points','xp','streak'].every(function (key) { return validNumber(p[key]); }) || typeof p.sound !== 'boolean' || ['easy','medium','hard'].indexOf(p.difficulty) < 0) throw new Error('Hồ sơ sai');
            var m = saved.match;
            if (m !== null) {
                config.validate(m);
            }
            data = saved;
        } catch (error) {
            data = defaults();
            try { localStorage.removeItem(boot.storage); } catch (ignored) { /* Chế độ riêng tư vẫn chơi được. */ }
            $('feedback').textContent = 'Dữ liệu cũ chưa đọc được. Đã trở về mặc định.';
        }
    }
    function save() {
        try { localStorage.setItem(boot.storage, JSON.stringify(data)); }
        catch (error) { $('feedback').textContent = 'Thiết bị không cho lưu. Bạn vẫn chơi được ván này.'; }
    }
    function node(tag, text, cls) { var el = document.createElement(tag); if (text !== undefined) el.textContent = text; if (cls) el.className = cls; return el; }
    restore();
    const profile=data.profile;
    const initialSettings={volume:70,vibrate:false,...config.settings,reduce:false};
    const settings=profile.settings={...initialSettings,...profile.settings};
    for(const key of Object.keys(initialSettings)) {
        if(typeof settings[key]!==typeof initialSettings[key]) settings[key]=initialSettings[key];
    }
    function record(streak) { return {games:0,wins:0,streak,best:streak,...config.counters}; }
    if (!Number.isFinite(settings.volume) || settings.volume<0 || settings.volume>100) settings.volume=70;
    const stats=profile.stats || {};
    profile.stats={};
    for(const mode of ['local','online']) {
        const initial=record(mode==='local'?profile.streak:0);
        const stat=stats[mode];
        profile.stats[mode]=stat && Object.keys(initial).every(k=>validNumber(stat[k])) ? stat : initial;
    }
    function award(mode,state,pos,cuts,key) {
        const stat=profile.stats[mode];
        if (mode==='online' ? stat.key===key : data.match.awarded) return false;
        if (mode==='online') stat.key=key;
        else data.match.awarded=true;
        stat.games++;
        const reward=config.reward(state,pos,stat,cuts);
        if (pos===0) {
            stat.wins++;
            stat.streak++;
        } else stat.streak=0;
        stat.best=Math.max(stat.best,stat.streak);
        if (mode==='local') profile.streak=stat.streak;
        profile.points=Math.min(1e9,Math.max(0,profile.points+reward.points));
        profile.xp=Math.min(1e9,profile.xp+reward.xp);
        save();
        return true;
    }
    function avatar(person,icon='♡') {
        const fallback=node('span',icon,'g-character');
        try {
            if (!person.avatar || person.bot) return fallback;
            const url=new URL(person.avatar,location.href);
            if (url.protocol!=='https:' && !(url.origin===location.origin && url.protocol==='http:')) return fallback;
            const img=node('img');
            img.alt='';
            img.referrerPolicy='no-referrer';
            img.onerror=()=>img.replaceWith(fallback);
            img.src=url.href;
            return img;
        } catch { return fallback; }
    }
    window.Game={root,boot,$,config,E:config.engine,B:config.bot,node,data,profile,settings,save,award,avatar};
}());
