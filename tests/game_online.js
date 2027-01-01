'use strict';
const assert=require('node:assert/strict');
const crypto=require('crypto');
const http=require('http');
const {once}=require('events');
const WS=require('../websoket/node_modules/ws');
const E=require('../assets/site/js/game/tien-len/engine');
const secret=crypto.randomBytes(32).toString('hex');
Object.assign(process.env,{REALTIME_PORT:'0',REALTIME_HOST:'127.0.0.1',REALTIME_SECRET:secret,REALTIME_APP_URL:'http://127.0.0.1:1'});
// Capture the real server listening on an OS-assigned port without changing production startup.
let server, url;
const listen=http.Server.prototype.listen;
http.Server.prototype.listen=function(...args){ server=this; return listen.apply(this,args); };
require('../websoket/src/server');
http.Server.prototype.listen=listen;
const sockets=new Set();
function sign(uid,scope='game',ttl=60) {
  const data={uid,exp:Math.floor(Date.now()/1000)+ttl};
  if(scope) Object.assign(data,{scope,name:'Bạn '+uid,avatar:'/a.jpg'});
  const body=Buffer.from(JSON.stringify(data)).toString('base64url');
  return body+'.'+crypto.createHmac('sha256',secret).update(body).digest('base64url');
}
function open(path) {
  const ws=new WS(url+path);
  sockets.add(ws);
  ws.on('error',()=>{});
  ws.on('close',()=>sockets.delete(ws));
  ws.on('message',raw=>{const m=JSON.parse(raw); ws.latest=m; if(m.t==='state') ws.state=m; ws.emit('packet',m);});
  ws.post=m=>ws.send(JSON.stringify(m));
  ws.wait=fn=>new Promise(resolve=>{
    function check(m) { if(m && fn(m)) {ws.off('packet',check);resolve(m);} }
    ws.on('packet',check);check(ws.latest);
  });
  return ws;
}
async function game(uid,slug='tien-len-mien-nam') {
  const ws=open('/ws/game?game='+slug+'&ticket='+sign(uid));
  await ws.wait(m=>m.t==='list'||m.t==='state');
  return ws;
}
// Exercise the browser protocol with controlled events and timers.
async function browserProtocol() {
  let ws, saved, notice, timer, homes=0;
  const events={}, sent=[];
  const target={addEventListener:(key,fn)=>events[key]=fn};
  const TL={boot:{storage:'test'},table:{},menu:{
    room(){},list(){},notice(text){notice=text;},home(){homes++;TL.online.stop();}
  }};
  class Socket {
    constructor(){ws=this;this.readyState=1;}
    send(raw){sent.push(JSON.parse(raw));}
    close(){this.readyState=3;}
    receive(m){this.onmessage({data:JSON.stringify(m)});}
  }
  const path=require.resolve('../assets/site/js/game/common/online');
  require('node:vm').runInNewContext(require('node:fs').readFileSync(path,'utf8'),{
    window:{Game:TL,...target},document:target,history:{replaceState(){}},WebSocket:Socket,
    fetch:async()=>({json:async()=>({ok:true})}),
    sessionStorage:{getItem:()=>saved,setItem:(k,v)=>saved=v,removeItem:()=>saved=null},
    setTimeout:(fn,ms)=>timer={fn,ms},clearTimeout:id=>{if(timer===id) timer=null;}
  });
  const old='123456', invite='654321', list={t:'list',list:[]};
  saved=old;
  await TL.online.connect();
  ws.receive(list);ws.receive(list);
  assert.deepEqual(sent.splice(0),[{t:'join',code:old}]);
  ws.receive({t:'error'});
  assert.equal(homes,1);assert.equal(notice,'Phòng đã đóng.');
  saved=old;
  await TL.online.connect(invite);
  ws.receive(list);ws.receive(list);
  assert.deepEqual(sent.splice(0),[{t:'join',code:invite}]);
  TL.online.stop();saved=old;
  await TL.online.connect(invite);
  ws.receive({t:'state',seq:1,code:old,seat:-1});
  assert.equal(TL.online.room.code,old);
  assert.equal(notice,'Bạn đang ở phòng 123456. Rời phòng rồi mở lại link để sang phòng 654321.');
  TL.online.stop();
  await TL.online.connect();
  for(const delay of [1000,2000,4000,8000,15000,15000]) {
    ws.onclose({});assert.equal(timer.ms,delay);await timer.fn();
  }
  ws.onopen();ws.onclose({});assert.equal(timer.ms,1000);
  ws.close();await events.online();
  events.visibilitychange();assert.equal(sent.pop().t,'sync');assert.equal(timer.ms,4000);
  ws.receive(list);assert.equal(timer,null);
  events.visibilitychange();const dead=ws;await timer.fn();
  assert.equal(dead.readyState,3);assert.notEqual(ws,dead);
  TL.online.stop();
}
async function caro(otherCode) {
  const pair=await Promise.all([1,2,3].map(uid=>game(uid,'co-caro')));
  const [a,b,c]=pair;
  c.post({t:'join',code:otherCode});
  assert.equal((await c.wait(m=>m.t==='error')).message,'Không tìm thấy phòng.');
  a.post({t:'create',rule:'free',seconds:30});
  const {code}=await a.wait(m=>m.t==='state');
  assert.notEqual(code,otherCode);
  const guest=await game(18);
  guest.post({t:'join',code});
  assert.equal((await guest.wait(m=>m.t==='error')).message,'Không tìm thấy phòng.');
  b.post({t:'join',code});
  await b.wait(m=>m.t==='state');
  c.post({t:'join',code});
  await c.wait(m=>m.t==='error' && m.message==='Phòng đã đủ người.');
  async function start() {
    b.post({t:'ready'});
    await a.wait(m=>m.people?.[1]?.ready);
    a.post({t:'start'});
    return a.wait(m=>m.playing);
  }
  let state=await start();
  const x=state.observation.first;
  assert.equal(state.rule,'free');assert.equal(state.seconds,30);
  for(const cell of [0,15,1,16,2,17,3,18,4]) {
    const {round,turnId,observation:{turn:seat}}=state;
    pair[seat].post({t:'move',round,turnId,seat,cell});
    state=await a.wait(m=>m.turnId>turnId);
  }
  assert.deepEqual(state.result,{winner:x,reason:'five'});
  assert.equal(state.seats[x].total,1);
  await new Promise(resolve=>setTimeout(resolve,1050));
  state=await start();
  assert.equal(state.observation.first,1-x);
  b.post({t:'resign',seat:1,round:state.round,turnId:state.turnId});
  await a.wait(m=>m.result?.reason==='resign');
  await start();
  b.post({t:'leave'});
  await a.wait(m=>m.result?.reason==='left');
  console.log('PASS caro WebSocket: hai game cùng tài khoản, mã chéo, đủ ghế, thắng, đổi X, xin thua, rời bàn');
}
async function timeoutCaro() {
  const a=await game(31,'co-caro'), b=await game(32,'co-caro');
  a.post({t:'create',private:true,seconds:30});
  const {code}=await a.wait(m=>m.t==='state');
  b.post({t:'join',code});
  await b.wait(m=>m.t==='state');
  b.post({t:'ready'});
  await a.wait(m=>m.people?.[1]?.ready);
  a.post({t:'start'});
  const state=await a.wait(m=>m.playing);
  const x=state.observation.turn;
  [a,b][x].terminate();
  const end=await [a,b][1-x].wait(m=>m.result);
  assert.deepEqual(end.result,{reason:'timeout',winner:1-x});
  assert.equal(end.seats[1-x].total,1);
  console.log('PASS caro WebSocket: mất mạng, hết giờ thật 30 giây');
}
async function run() {
  await once(server,'listening');
  await browserProtocol();
  url='ws://127.0.0.1:'+server.address().port;
  const path='/ws/game?game=tien-len-mien-nam&ticket=';
  for(const bad of ['/ws/game?ticket='+sign(1),'/ws/game?game=unknown&ticket='+sign(1),path+sign(1)+'x',path+sign(1,'game',-1),path+sign(1,null),path+sign(1,'group'),'/ws?token='+sign(1)]) {
    const [err]=await once(open(bad),'error');
    assert.match(err.message,/401/);
  }
  const timeout=timeoutCaro();
  const chat=open('/ws?token='+sign(7,null)); await once(chat,'open');
  const clients=await Promise.all([1,2,3,4].map(uid=>game(uid)));
  let host=clients[0];
  host.post({t:'create'});
  const {code}=await host.wait(m=>m.t==='state');
  await clients[1].wait(m=>m.list?.some(x=>x.code===code));
  host.terminate();
  await clients[1].wait(m=>m.list?.length===0);
  host=clients[0]=await game(1);
  await clients[1].wait(m=>m.list?.some(x=>x.code===code));
  for(const ws of clients.slice(1)) {
    ws.post({t:'join',code}); await ws.wait(m=>m.t==='state');
    ws.post({t:'ready'});
  }
  await host.wait(m=>m.people?.length===4 && m.people.slice(1).every(p=>p.ready));
  clients[1].post({t:'ready',on:false});
  await host.wait(m=>!m.people[1].ready);
  clients[1].post({t:'ready'});
  await host.wait(m=>m.people[1].ready);
  host.post({t:'start'});
  let state=await host.wait(m=>m.round>0);
  // An instant white win is valid. Deal again until we can test actual play.
  while(state.result) {
    await new Promise(resolve=>setTimeout(resolve,1000));
    clients.slice(1).forEach(ws=>ws.post({t:'ready'}));
    await host.wait(m=>m.people.slice(1).every(p=>p.ready));
    host.post({t:'start'});
    state=await host.wait(m=>m.round>state.round);
  }
  assert(state.playing);
  const saved=await clients[2].wait(m=>m.playing);
  clients[2].terminate();
  clients[2]=await game(3);
  assert.deepEqual(clients[2].state.observation,saved.observation);
  chat.post({t:'ping'});await chat.wait(m=>m.t==='pong');
  let count=0;
  while(state.playing) {
    const seat=state.observation.turn, ws=clients[seat];
    const m=await ws.wait(x=>x.t==='state' && x.turnId===state.turnId && x.round===state.round);
    assert.equal(m.seat,seat);
    assert(!m.result && !m.hands);
    ws.post({t:'move',seat,turnId:m.turnId,round:m.round,cards:E.moves(m.observation)[0]?.cards || null});
    state=await host.wait(x=>x.t==='state' && x.turnId>m.turnId);
    assert(++count<250);
    await new Promise(resolve=>setTimeout(resolve,110));
  }
  for(const ws of clients) {
    const end=await ws.wait(m=>m.result && m.round===state.round);
    assert.equal(E.totals(end.result).reduce((a,b)=>a+b),0);
    assert.equal(end.result.hands.length,4);
  }
  await caro(code);
  const big=await game(8);
  big.send('x'.repeat(4097));
  assert.equal((await once(big,'close'))[0],1009);
  const flood=await game(9);
  for(let i=0;i<13;i++) flood.send('!');
  assert.equal((await once(flood,'close'))[0],4008);
  await timeout;
  console.log('PASS 5 rejected tickets, 2 rejected slugs, 4 players, '+count+' moves, reconnect, chat pong, size & rate limits');
}
const started=Date.now();
const watchdog=setTimeout(()=>{console.error('Timeout',Array.from(sockets,x=>x.latest?.t));process.exit(1);},42000);
run().catch(e=>{console.error(e);process.exitCode=1;}).finally(()=>{
  console.log('Thời gian',Date.now()-started,'ms');
  clearTimeout(watchdog);
  for(const ws of sockets) ws.terminate();
  server.close();
  process.exit(process.exitCode || 0); // The shared chat server owns a permanent heartbeat.
});
