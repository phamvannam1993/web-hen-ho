'use strict';
const faces = ['😊','😍','😎','👏','😮','🤭'];

function createRooms({now, random, send, close, rules, codes=new Set()}) {
  const rooms = new Map(), membership = new Map(), sessions = new Map(), limits = new Map();
  let serial = 0, lastLog = -Infinity;
  function report(code, err) {
    const time=now();
    if (time-lastLog<1000) return;
    lastLog=time;
    // Only V8 frames, never the exception message or request contents.
    const frames=String(err?.stack || new Error().stack).split('\n')
      .filter(line=>/^    at /.test(line)).join(' | ');
    console.error('[game] room='+ (code || '-') +' '+frames);
  }
  function available(r,uid) {
    return r.empty===null && !r.private && !playing(r) && r.people.length<rules.size && !r.banned.has(uid);
  }
  function emit(c, packet) {
    if (!c) return;
    try { send(c, packet); } catch { drop(c, 1011); }
  }
  function drop(c, code) { try { close(c, code); } catch {} }
  function error(c, message) { emit(c, {t:'error', message}); }
  function lobby(c) {
    const list = [];
    for (const r of rooms.values()) {
      if (available(r,c.uid))
        list.push({code:r.code, name:r.people[0].name, count:r.people.length});
    }
    emit(c, {t:'list', list});
  }
  function refresh() {
    for (const c of sessions.values()) if (!membership.has(c.uid)) lobby(c);
  }
  function playing(r) { return r.game && !r.game.over; }
  function destroy(r, message) {
    rooms.delete(r.code); codes.delete(r.code);
    for (const p of r.people) {
      membership.delete(p.uid);
      emit(sessions.get(p.uid), {t:'left', message});
    }
    refresh();
  }
  function guard(r, fn) {
    try { fn(); }
    catch (e) {
      report(r?.code,e);
      if (r && rooms.has(r.code)) destroy(r, 'Phòng gặp lỗi. Hãy vào bàn khác.');
    }
  }
  function publicSeat(p) {
    return {name:p.name, avatar:p.avatar, bot:!!p.bot, auto:!!p.auto, total:p.total,
      ready:p.ready, left:!!p.left, connected:!p.left && sessions.has(p.uid)};
  }
  // Ghế cố định suốt ván, người rời rồi vào lại được coi là người mới.
  function publish(r, changed = false) {
    const s = r.game;
    const base = {t:'state', seq:++r.seq, code:r.code, private:r.private,
      ...r.options, round:r.round, turnId:r.turnId, people:r.people.map(publicSeat),
      playing:!!playing(r), ms:playing(r) ? Math.max(0,r.deadline-now()) : 0};
    if (s) {
      base.seats = r.seats.map(publicSeat);
      Object.assign(base,rules.publicState(s));
    }
    r.people.forEach((p, me) => {
      const seat = r.seats.indexOf(p);
      emit(sessions.get(p.uid), {...base, me, seat, observation:seat < 0 ? null : rules.observation(s,seat)});
    });
    if (changed) refresh();
  }
  function schedule(r) {
    const s = r.game;
    r.turnId++;
    if (s.over) {
      r.deadline=null;
      rules.totals(s).forEach((n,i) => { r.seats[i].total += n; });
      r.idle = now();
      r.people.forEach(p => {
        p.ready=false; p.auto=false; p.missed=0;
        if (!sessions.has(p.uid)) p.offlineSince=r.idle;
      });
      return publish(r,true);
    }
    r.deadline = now()+1000*r.options.seconds;
    r.think = now()+600+Math.floor(random()*1000);
    publish(r,r.turnId===1);
  }
  function start(r) {
    const old=r.seats;
    r.seats=Array.from({length:rules.size},(_,i)=>r.people[i] || rules.fill(i,old[i]));
    r.game=rules.create(random,r.options,r.game,i=>r.seats.indexOf(old[i]));
    r.round = ++serial;
    r.turnId = 0;
    schedule(r);
  }
  function presence(r) {
    if (r.people.some(p => sessions.has(p.uid))) r.empty = null;
    else if (r.empty === null) r.empty = now();
  }
  function connect(c) {
    const old = sessions.get(c.uid);
    sessions.set(c.uid,c);
    if (old) { emit(old,{t:'replaced'}); drop(old,4001); }
    c.times=[]; c.excess=0;
    const r = membership.get(c.uid);
    if (!r) return lobby(c);
    guard(r, () => {
      const p = r.people.find(x => x.uid===c.uid);
      p.auto=false; p.missed=0; delete p.offlineSince;
      presence(r);
      publish(r,true);
    });
  }
  function disconnect(c) {
    if (sessions.get(c.uid)!==c) return;
    sessions.delete(c.uid);
    const r = membership.get(c.uid);
    if (r) guard(r, () => {
      r.people.find(p=>p.uid===c.uid).offlineSince=now();
      presence(r);
      publish(r,r.empty!==null);
    });
  }
  function leave(r,p,kick) {
    if (kick) r.banned.add(p.uid);
    r.people.splice(r.people.indexOf(p),1);
    membership.delete(p.uid);
    p.left=true;
    if (rules.autoOnLeave) p.auto=true;
    const seat=r.seats.indexOf(p);
    const active=playing(r) && seat>=0;
    if (active) rules.leave?.(r.game,seat,p);
    const packet={t:'left',message:kick?'Bạn đã được mời ra khỏi phòng.':''};
    if (seat>=0 && r.game.over && rules.resultOnLeave) packet.result=rules.publicState(r.game).result;
    emit(sessions.get(p.uid),packet);
    presence(r);
    if (kick || sessions.has(p.uid)) r.idle=now();
    if (active && r.game.over) return schedule(r);
    publish(r,true);
  }
  function enter(c,m,limit) {
    let r;
    if (m.t==='join') {
      if (limit.until>now()) return error(c,'Sai mã nhiều lần. Thử lại sau 1 phút.');
      r=rooms.get(m.code);
      if (!r) {
        limit.misses=limit.misses.filter(n => n>now()-60000);
        limit.misses.push(now());
        if (limit.misses.length>10) limit.until=now()+60000;
        return error(c,limit.until>now()?'Sai mã nhiều lần. Thử lại sau 1 phút.':'Không tìm thấy phòng.');
      }
    } else if (m.t==='quick') {
      r=[...rooms.values()].find(x => available(x,c.uid));
    } else if (m.t!=='create') return error(c,'Bạn chưa vào phòng.');
    if (!r) {
      if (rooms.size>=200) return error(c,'Đã đủ 200 phòng.');
      let code;
      for (let n=0;n<32;n++) {
        code=String(100000+Math.floor(random()*900000));
        if (!codes.has(code)) break;
      }
      if (codes.has(code)) return error(c,'Hãy thử lại.');
      r={code,seq:0,round:0,turnId:0,people:[],seats:[],banned:new Set(),private:m.t==='create' && m.private===true,
        options:rules.options(m.t==='create'?m:{})};
      codes.add(code);
      rooms.set(code,r);
    }
    if (r.banned.has(c.uid)) return error(c,'Bạn không vào lại được phòng này.');
    if (r.people.length>=rules.size) return error(c,'Phòng đã đủ người.');
    if (!r.people.length && r.seq) return error(c,'Không thể vào phòng này.');
    guard(r, () => {
      r.people.push({uid:c.uid,name:c.name,avatar:c.avatar,ready:false,total:0,missed:0});
      membership.set(c.uid,r);
      r.empty=null; r.idle=now();
      publish(r,true);
    });
  }
  function handle(c,r,m,limit) {
    if (!r) return m.t==='sync' ? lobby(c) : enter(c,m,limit);
    const p = r.people.find(x=>x.uid===c.uid), i=r.seats.indexOf(p), host=p===r.people[0];
    // Xử lý hạn đã qua ngay cả khi gói tin đến giữa hai nhịp đồng hồ.
    if (playing(r) && rules.strictDeadline && now()>=r.deadline) tickRoom(r,now());
    if (m.t==='sync') return publish(r);
    if (m.t==='leave') return leave(r,p,false);
    if (m.t==='emote' && faces.includes(m.face) && now()-limit.face>=1500) {
      limit.face=now();
      r.people.forEach(x=>emit(sessions.get(x.uid),{t:'emote',seat:i,face:m.face}));
      return;
    }
    if (host && m.t==='privacy') r.private=!r.private;
    else if (host && (!playing(r) || rules.kickDuringPlay) && m.t==='kick' && Number.isInteger(m.index) && m.index>0 && r.people[m.index] && m.seq===r.seq)
      return leave(r,r.people[m.index],true);
    else if (playing(r)) {
      const s=r.game;
      if (m.t==='return' && p.auto) { p.auto=false; p.missed=0; return publish(r); }
      // Xin thua gắn với ván, kể cả khi lượt vừa đổi trên đường truyền.
      const stale=m.turnId!==r.turnId && !(rules.canResign && m.t==='resign');
      if (i<0 || m.seat!==i || m.round!==r.round || stale || now()>=r.deadline || p.auto)
        return error(c,'Lượt không hợp lệ.');
      if (!rules.move(s,i,m)) return error(c,'Nước đi không hợp lệ.');
      p.missed=0;
      return schedule(r);
    } else if (m.t==='ready') {
      p.ready=m.on!==false; r.idle=now();
      return publish(r);
    }
    else if (m.t==='start' && host && r.people.length>=rules.minimum &&
      r.people.every(x=>sessions.has(x.uid) && (x===p || x.ready))) return start(r);
    else return error(c,'Chưa thể thực hiện.');
    r.idle=now();
    publish(r,true);
  }
  // Count malformed and binary frames as well. The transport also enforces
  // this cap before assembling a fragmented WebSocket message.
  function message(c,m,bytes=0) {
    if (sessions.get(c.uid)!==c) return;
    if (bytes>4096) return drop(c,1009);
    const r=membership.get(c.uid);
    guard(r, () => {
      const time=now();
      if (c.excess && time-c.lastExcess>=10000) c.excess=0;
      c.times=c.times.filter(n=>n>time-1000);
      if (c.times.length>=10) {
        c.lastExcess=time;
        if (++c.excess>=3) drop(c,4008);
        else error(c,'Bạn thao tác quá nhanh.');
        return;
      }
      c.times.push(time);
      if (!m || typeof m.t!=='string') return;
      const limit=limits.get(c.uid) || {misses:[],face:-Infinity,until:0};
      limit.last=time;
      limits.set(c.uid,limit);
      handle(c,r,m,limit);
    });
  }
  function tickRoom(r,time) {
    if (r.empty!==null && time-r.empty>=600000) return destroy(r,'Phòng đã đóng.');
    if (!playing(r)) {
      if (r.empty!==null) return;
      if (time-r.idle>=900000) return destroy(r,'Phòng không hoạt động trong 15 phút.');
      for (const p of r.people.slice()) {
        if (p.offlineSince!==undefined && time-p.offlineSince>=90000) leave(r,p,false);
      }
      return;
    }
    const s=r.game, i=s.turn, p=r.seats[i];
    if (rules.think && time>=r.think) {
      r.think=Infinity;
      if (rules.think(s,r.seats)) return schedule(r);
    }
    // Ghế có thể chuyển sang máy sau khi đã xét các nước ngoài lượt.
    if (p.auto || p.bot) {
      if (r.think===Infinity) {
        rules.auto(s,i,r.options,random);
        schedule(r);
      }
    } else if (time>=r.deadline) {
      rules.timeout(s,i,p);
      schedule(r);
    }
  }
  function tick() {
    const time=now();
    for (const r of rooms.values()) guard(r,()=>tickRoom(r,time));
    for (const [id,l] of limits) if (time-l.last>=60000 && l.until<=time) limits.delete(id);
  }
  return {connect,disconnect,message,tick,rooms,report,codeFor:uid=>membership.get(uid)?.code};
}
module.exports={createRooms};
