'use strict';
const crypto = require('crypto');
const {WebSocketServer} = require('ws');
const {verify} = require('../auth');
const {createRooms} = require('./rooms');

function createGame(config) {
  const wss = new WebSocketServer({noServer:true,maxPayload:4096});
  const codes=new Set(), games=new Map();
  function register(slug,rules) {
    games.set(slug,createRooms({rules,codes,
      now:Date.now, random:()=>crypto.randomInt(2**32)/2**32,
      send(c,data) {
        if (c.ws.readyState!==1) return;
        if (c.ws.bufferedAmount>262144) return c.ws.terminate();
        c.ws.send(JSON.stringify(data));
      },
      close:(c,code)=>c.ws.close(code)
    }));
  }
  register('tien-len-mien-nam',require('./rules/tien-len'));
  register('co-caro',require('./rules/caro'));
  function safe(rooms,ws,fn) {
    try { fn(); } catch (err) {
      rooms.report(rooms.codeFor(ws?.uid),err);
      try { ws?.terminate(); } catch {}
    }
  }
  const tick=setInterval(()=>games.forEach(rooms=>safe(rooms,null,rooms.tick)),100);
  const heartbeat=setInterval(()=>{
    for (const ws of wss.clients) safe(ws.rooms,ws,()=>{
      if (!ws.alive) return ws.terminate();
      ws.alive=false;
      ws.ping();
    });
  },15000);
  tick.unref(); heartbeat.unref();
  return {
    upgrade(req,socket,head,ticket) {
      try {
        const uid=verify(ticket,config.secret,'game');
        const rooms=games.get(new URL(req.url,'http://x').searchParams.get('game'));
        if (!uid || !rooms) return socket.end('HTTP/1.1 401 Unauthorized\r\nConnection: close\r\n\r\n');
        const {name,avatar}=JSON.parse(Buffer.from(ticket.split('.')[0],'base64url'));
        wss.handleUpgrade(req,socket,head,ws=>safe(rooms,ws,()=>{
          ws.rooms=rooms;
          const c={ws,uid,name:String(name||'Bạn').slice(0,80),avatar:String(avatar||'').slice(0,1024)};
          ws.uid=uid;
          ws.alive=true;
          ws.on('error',()=>{});
          ws.on('pong',()=>{ws.alive=true;});
          ws.on('close',()=>safe(rooms,ws,()=>rooms.disconnect(c)));
          ws.on('message',(raw,binary)=>safe(rooms,ws,()=>{
            let m=null;
            if (!binary) try { m=JSON.parse(raw); } catch {}
            rooms.message(c,m,raw.length);
          }));
          rooms.connect(c);
        }));
      } catch { socket.destroy(); }
    }
  };
}
module.exports={createGame};
