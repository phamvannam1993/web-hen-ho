'use strict';
const assert = require('node:assert/strict');
const E = require('../assets/site/js/game/tien-len/engine');
const {createRooms} = require('../websoket/src/game/rooms');
let seed=4721, packets=0, drops=0, failure;
const rng=()=> (seed=Math.imul(seed,1664525)+1013904223>>>0)/4294967296;
function audit(c,m,r) {
  if (m.t==='list') {
    assert.deepEqual(Object.keys(m),['t','list']);
    for(const entry of m.list) assert.deepEqual(Object.keys(entry),['code','name','count']);
    return;
  }
  if (m.t!=='state') {
    const fields={left:['t','message'],error:['t','message'],emote:['t','seat','face'],replaced:['t']};
    assert.deepEqual(Object.keys(m),fields[m.t]);
    return;
  }
  if(!m.playing) {
    if (!r.game) assert(!m.result && !m.observation && !m.hands);
    else assert(r.game.over);
    return;
  }
  packets++;
  const s=r.game, seat=r.seats.findIndex(p=>p.uid===c.uid && !p.left);
  // Whitelist the whole wire format, including nested player records.
  const publicPlayer=p=>({name:p.name,avatar:p.avatar,bot:!!p.bot,auto:!!p.auto,total:p.total,ready:p.ready,left:!!p.left,connected:!p.left && !p.bot && !offline.has(p.uid)});
  const expected={t:'state',seq:r.seq,code:r.code,private:r.private,seconds:r.options.seconds,level:r.options.level,
    round:r.round,turnId:r.turnId,people:r.people.map(publicPlayer),playing:true,ms:r.deadline-clock,
    seats:r.seats.map(publicPlayer),order:s.order,frozen:s.frozen,last:s.last,cuts:s.cuts,
    me:r.people.findIndex(p=>p.uid===c.uid),seat,observation:seat<0?null:E.observation(s,seat)};
  assert.deepEqual(m,JSON.parse(JSON.stringify(expected)));
  if(m.observation) {
    assert.deepEqual(m.observation.hand,s.hands[seat]);
    assert.deepEqual(m.observation.played,s.played);
    assert.deepEqual(Object.keys(m.observation).sort(),
      ['counts','hand','inactive','opening','over','owner','passed','pile','played','player','turn']);
  }
  for (const cards of [m.last?.cards,m.observation?.pile?.cards]) if (cards) assert(cards.every(x=>s.played.includes(x)));
}
let clock=0, offline, api, users;
function reset() {
  clock=0; offline=new Set(); users=[];
  api=createRooms({rules:require('../websoket/src/game/rules/tien-len'),now:()=>clock,random:rng,close:(c,n)=>c.closed=n,send(c,data) {
    const m=JSON.parse(JSON.stringify(data));
    try { audit(c,m,api.rooms.get(m.code)); } catch (e) { failure ||= e; }
    c.last=m;
    if (m.t==='state') c.state=m;
  }});
}
function login(uid) {
  offline.delete(uid);
  const c=users[uid]={uid,name:'User '+uid,avatar:'/test.png'};
  api.connect(c); return c;
}
function logout(i) { offline.add(i); api.disconnect(users[i]); }
function send(i,t,extra={}) { api.message(users[i],{t,...extra}); return users[i].last; }
function tick(n) { clock+=n; api.tick(); }
function setup(n=2) {
  reset();
  for (let i=1;i<=n;i++) { login(i); send(i,'quick'); if (i>1) send(i,'ready'); }
  send(1,'start');
  return [...api.rooms.values()][0];
}
reset();
[1,2,3,4].forEach(login);
const {code}=send(1,'create',{private:true,seconds:15,level:'hard'});
assert.match(code,/^\d{6}$/);
assert.equal(users[2].last.list.length,0);
assert.equal(send(1,'start').t,'error');
send(2,'join',{code});
assert.equal(send(1,'start').t,'error');
assert.equal(send(2,'start').t,'error');
assert.equal(send(2,'create').t,'error');
send(1,'privacy');
assert.equal(users[3].last.list[0].count,2);
assert.equal(send(3,'quick').code,code);
send(1,'kick',{index:1,seq:users[1].state.seq});
assert.equal(send(2,'join',{code}).t,'error');
assert.equal(users[2].last.message,'Bạn không vào lại được phòng này.');
send(4,'quick');
send(1,'leave');
assert.equal(users[3].state.me,0);
send(4,'ready');
const started=send(3,'start');
assert(started.playing && started.seconds===15 && started.level==='hard' && started.seats[2].bot);
login(5);
const waiting=send(5,'join',{code});
assert.equal(waiting.seat,-1);
assert.equal(waiting.observation,null);
send(3,'leave');
assert(users[4].state.seats[0].auto);
assert.equal(users[4].state.me,0);
let r=setup(4);
const s=r.game, i=s.turn, u=i+1;
const action={round:r.round,turnId:r.turnId,seat:i,cards:[0]};
for (const [uid,override] of [[u,{cards:[99]}],[u,{cards:null}],[u,{seat:9}],[u,{turnId:0}],[u,{round:0}],[(i+1)%4+1,{seat:(i+1)%4}]]) {
  const before=JSON.stringify(r);
  assert.equal(send(uid,'move',{...action,...override}).t,'error');
  assert.equal(JSON.stringify(r),before);
}
tick(20000); assert.deepEqual(s.played,[0]);
tick(20000); assert(s.last.pass);
for(let j=0;j<3;j++) tick(20000);
assert(r.seats[i].auto);
const old=users[u], hand=s.hands[i].slice();
assert.deepEqual(login(u).state.observation.hand,hand);
assert.equal(old.closed,4001);
api.disconnect(old); api.message(old,{t:'leave'});
assert(!r.seats[i].auto && r.people.length===4);
logout(u); assert.deepEqual(login(u).state.observation.hand,hand);
assert.equal(send(u,'emote',{face:'👏'}).t,'emote');
assert.equal(send(u,'emote',{face:'👏'}).t,'error');
tick(1500); assert.equal(send(u,'emote',{face:'👏'}).t,'emote');
assert.equal(send(u,'emote',{face:'abc'}).t,'error');
r=setup(4);
Object.assign(r.game,{turn:2,passed:[false,true,false,false],hands:[[1],[4,5,8,9,12,13,16,17,20],[40],[41]],
  owner:0,pile:E.combo([51]),played:[51],opening:false});
send(2,'move',{round:r.round,turnId:1,seat:1,cards:[4,5,8,9,12,13,16,17]});
assert(r.game.last.cut && r.game.owner===1);
logout(1);logout(2);logout(3);logout(4);
tick(599999); assert.equal(api.rooms.size,1); tick(1); assert.equal(api.rooms.size,0);
reset();login(1);login(2);
const room=send(1,'quick');
for(let j=0;j<11;j++) { tick(1100); send(2,'join',{code:'000000'}); }
login(2);assert.equal(send(2,'join',{code:room.code}).t,'error');
tick(60000);assert.equal(send(2,'join',{code:room.code}).t,'state');
tick(900000);assert.equal(api.rooms.size,0);
reset();
for(let j=1;j<=201;j++){ login(j);send(j,'create',{private:true}); }
assert.equal(api.rooms.size,200);assert.equal(users[201].last.t,'error');
for(let j=0;j<12;j++) send(201,'quick');
assert.equal(users[201].closed,4008);
login(202);api.message(users[202],{t:'quick'},4097);
assert.equal(users[202].closed,1009);
r=setup(2);login(3);send(3,'create');
const logs=[], original=console.error;
try {
  console.error=line=>logs.push(line);
  r.game.hands=null;tick(20000);
  api.report(r.code,new Error('User 1 ticket cards'));
  tick(999);api.report(r.code,new Error('User 1 ticket cards'));
  assert.equal(logs.length,1);
  tick(1);api.report(r.code,new Error('User 1 ticket cards'));
  assert.equal(logs.length,2);
  for(const line of logs) {
    assert(line.includes(r.code) && line.includes('at '));
    assert(!/User 1|ticket|cards|\n/.test(line));
  }
} finally { console.error=original; }
assert.equal(api.rooms.size,1);assert.equal(send(3,'privacy').t,'state');
for(let n=0;n<300;n++) {
  r=setup(2+n%3);
  for(let j=0;!r.game.over && j<300;j++) {
    const uid=2+Math.floor(rng()*(r.people.length-1));
    if (rng()<.19) {
      if (offline.has(uid)) login(uid);
      else { logout(uid); drops++; }
    }
    const p=r.seats[r.game.turn];
    if (!p.bot && !p.auto && !offline.has(p.uid) && rng()<.8) {
      const o=E.observation(r.game,r.game.turn);
      send(p.uid,'move',{seat:o.player,turnId:r.turnId,round:r.round,cards:E.moves(o)[0]?.cards || null});
      clock+=1100;
    } else tick(p.auto||p.bot?1600:20000);
    assert(api.rooms.has(r.code));
  }
  assert(r.game.over);
  assert.equal(r.seats.reduce((a,p)=>a+p.total,0),0);
  const winner=r.game.order[0];
  for (const uid of offline) login(uid);
  tick(1100);
  r.people.slice(1).forEach(p=>send(p.uid,'ready'));
  send(1,'start');
  assert.equal(r.game.turn,winner); assert(!r.game.opening);
}
// A waiting player gets the seat only on the next deal. With the winner
// gone, the opening must revert to the holder of the three of spades.
r=setup(3);
login(4);
assert.equal(send(4,'join',{code:r.code}).seat,-1);
for(let j=0;j<300 && !r.game.over;j++) tick(20000);
assert(r.game.over);
const winner=r.seats[r.game.order[0]];
if (!winner.bot) send(winner.uid,'leave');
for(const p of r.people.slice(1)) send(p.uid,'ready');
send(r.people[0].uid,'start');
assert(r.game.opening);
assert(r.game.hands[r.game.turn].includes(0));
assert(users[4].state.observation);
assert.equal(users[4].state.observation.hand.length,13);
reset(); [1,2,3].forEach(login);
const waitingCode=send(1,'create').code;
logout(1);
assert.deepEqual(users[2].last.list,[]);
assert.notEqual(send(3,'quick').code,waitingCode);
tick(599999);assert(api.rooms.has(waitingCode));
login(1);assert(users[2].last.list.some(x=>x.code===waitingCode));
send(2,'join',{code:waitingCode});
send(2,'ready');send(2,'ready',{on:false});
assert.equal(users[1].state.people[1].ready,false);
assert.equal(send(1,'start').t,'error');
logout(1);tick(89999);assert.equal(users[2].state.me,1);
tick(1);assert.equal(users[2].state.me,0);
assert.equal(login(1).last.t,'list');
assert.equal(send(1,'join',{code:waitingCode}).me,1);
logout(1);logout(2);tick(599999);assert(api.rooms.has(waitingCode));
tick(1);assert(!api.rooms.has(waitingCode));
r=setup(2);logout(1);tick(90000);assert.equal(r.people.length,2);
for(let n=0;n<300 && !r.game.over;n++) tick(20000);
assert(r.game.over);
tick(89999);assert.equal(r.people.length,2);
tick(1);assert.equal(r.people.length,1);
reset();login(1);
for(let n=0;n<3;n++) {
  tick(10000);
  for(let j=0;j<11;j++) send(1,'sync');
  assert.equal(users[1].excess,1); assert(!users[1].closed);
}
if (failure) throw failure;
console.log('PASS 300 games, '+drops+' disconnects, '+packets+' packets checked, 0 leaks');

// Cờ caro dùng cùng đồng hồ phòng nhưng không có máy thay người.
{
  let time=0;
  const service=createRooms({rules:require('../websoket/src/game/rules/caro'),now:()=>time,
    random:rng,send(c,m){c.last=m;if(m.t==='state') c.state=JSON.parse(JSON.stringify(m));},close(){}});
  const clients=[11,12,13].map(uid=>({uid,name:String(uid)}));
  clients.forEach(service.connect);
  function post(i,t,extra={}) {
    const c=clients[i];
    time+=120;
    service.message(c,{t,seat:i,round:c.state?.round,turnId:c.state?.turnId,...extra});
    return c.last;
  }
  const room=post(0,'quick');
  assert.equal(room.seconds,45);assert.equal(room.rule,'blocked');
  post(1,'quick');
  assert.equal(post(2,'join',{code:room.code}).t,'error');
  assert.equal(clients[2].last.message,'Phòng đã đủ người.');
  assert.equal(post(0,'start').t,'error');
  function start(){post(1,'ready');return post(0,'start').observation.first;}
  const x=start(),o=1-x;
  assert.equal(post(o,'move',{cell:2}).t,'error');
  for(const extra of [{cell:2,round:0},{cell:0,turnId:0},{cell:1,seat:o},
      ...[-1,225,0.1,'4',null,{},[1]].map(cell=>({cell}))])
    assert.equal(post(x,'move',extra).t,'error');
  post(x,'move',{cell:0});
  assert.equal(post(o,'move',{cell:0}).t,'error');
  service.disconnect(clients[o]);
  time+=30000;
  service.connect(clients[o]);
  assert.deepEqual(clients[o].state.observation.moves,[0]);
  for(const cell of [30,1,31,2,32,3,33,4]) post(cell>=30?o:x,'move',{cell});
  assert.deepEqual(clients[x].state.result,{winner:x,reason:'five'});
  assert.equal(clients[x].state.seats[x].total,1);
  assert.equal(start(),o);
  service.disconnect(clients[o]);
  time+=45000;
  service.tick();
  assert.deepEqual(clients[x].state.result,{winner:x,reason:'timeout'});
  assert.equal(clients[x].state.seats[x].total,2);
  service.connect(clients[o]);
  assert.equal(start(),x);
  assert.equal(post(x,'resign',{round:0}).t,'error');
  const beforeMove=clients[x].state.turnId;
  post(x,'move',{cell:112});
  assert.deepEqual(post(x,'resign',{turnId:beforeMove}).result,{winner:o,reason:'resign'});
  assert.equal(start(),o);
  post(0,'leave');
  assert.deepEqual(clients[1].state.result,{winner:1,reason:'left'});
  assert.equal(clients[1].state.me,0);
  console.log('PASS caro: ghép nhanh, lượt, ván, ô, kết nối lại, hết giờ, xin thua, rời, tỉ số');
}

// Qua mốc nghĩ rồi mới rời ghế: máy phải chọn nước ngay nhịp kế tiếp.
for(const kick of [false,true]) {
  const room=setup(4), game=room.game;
  Object.assign(game,{turn:1,opening:false,owner:0,pile:E.combo([0]),played:[0],
    hands:[[8,9],[4,5],[12,13],[16,17]]});
  tick(2000);
  assert.equal(room.think,Infinity);
  const bot=require('../assets/site/js/game/tien-len/bot'), choose=bot.choose;
  let calls=0;
  try {
    bot.choose=(obs,level)=>{calls++; assert.equal(obs.player,1); assert.equal(level,'medium'); return [4];};
    if(kick) send(1,'kick',{index:1,seq:room.seq});
    else send(2,'leave');
    assert(room.seats[1].auto && room.seats[1].left);
    tick(100);
    assert.equal(calls,1);
    assert.deepEqual(game.played,[0,4]);
    assert.equal(room.seats[1].missed,0);
  } finally { bot.choose=choose; }
}
if(failure) throw failure;
console.log('PASS Tiến lên: máy chọn nước sau khi rời hoặc bị mời ra quá mốc nghĩ');
