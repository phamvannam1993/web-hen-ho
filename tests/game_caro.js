'use strict';
const assert=require('node:assert/strict');
const E=require('../assets/site/js/game/caro/engine');
const B=require('../assets/site/js/game/caro/bot');
for(const [start,d] of [[0,1],[14,15],[0,16],[14,14],[224,-1]]) {
  const moves=[start,100,start+d,102,start+2*d,104,start+3*d,106,start+4*d];
  const s=E.create(1,'blocked',moves);
  assert.equal(s.winner,1);
  assert.deepEqual(s.line,moves.filter((_,i)=>!(i%2)).sort((a,b)=>a-b));
  assert.throws(()=>E.step(s,s.turn,120));
  assert.deepEqual(E.create(s.first,s.rule,s.moves),s);
}
const blocked=[1,0,2,6,3,99,4,103,5];
assert(!E.create(0,'blocked',blocked).over);
assert.equal(E.create(0,'free',blocked).winner,0);
assert.equal(E.create(0,'blocked',[0,5,1,33,2,77,3,111,4]).winner,0);
assert.equal(E.create(0,'blocked',[1,0,2,7,3,99,5,103,6,123,4]).line.length,6);
const s=E.create(0,'blocked',[12]);
for(const cell of [12,225,-1,1.2,'2',null,[],NaN]) assert.throws(()=>E.step(s,1,cell));
assert.throws(()=>E.step(s,0,3));
const rows=[[],[]];
for(let i=0;i<225;i++) rows[(Math.floor(i/15)+Math.floor(i%15/2))%2].push(i);
const full=rows[0].flatMap((c,i)=>[c,rows[1][i]]).slice(0,225);
assert.equal(E.create(0,'free',full).reason,'draw');
let seed=38176,max=0;
function random(){return (seed=Math.imul(seed,1664525)+1013904223>>>0)/4294967296;}
for(const level of ['medium','hard']) {
  assert.equal(B.choose(E.create(0,'blocked',[0,100,1,109,2,117,3]),level,random),4);
  assert.equal(B.choose(E.create(0,'blocked',[0,100,1,109,2,117,3,141]),level,random),4);
}
assert([110,114].includes(B.choose(E.create(0,'free',[111,0,112,5,113]),'hard',random)));
// Giao điểm ở giữa tạo hai ba, bốn ba, hai bốn.
for(const moves of [
  [111,0,113,34,97,64,127,219],
  [110,0,111,34,113,69,97,6,127,8],
  [110,0,111,34,113,69,82,144,97,8,127,213]
]) {
  const game=E.create(0,'blocked',moves);
  const before=JSON.stringify(game);
  assert.equal(B.choose(game,'hard',()=>.5),112);
  assert.equal(JSON.stringify(game),before);
}
const closed=E.create(0,'blocked',[1,0,2,6,3,76,4,111]);
assert.notEqual(B.choose(closed,'hard',()=>.5),5);
assert.equal(B.choose(E.create(0,'free',closed.moves),'hard',()=>.5),5);
for(const [a,b,min] of [['hard','medium',70],['medium','easy',80]]) {
  const results=[0,0,0];
  for(let n=0;n<100;n++) {
    const game=E.create(n%2,n%4<2?'blocked':'free');
    while(!game.over) {
      const start=performance.now();
      const move=B.choose(game,game.turn?b:a,random);
      max=Math.max(max,performance.now()-start);
      E.step(game,game.turn,move);
    }
    results[game.winner??2]++;
  }
  console.log(a,b,results);
  assert(results[0]>=min);
}
console.log('Nước chậm nhất',max.toFixed(2),'ms');
assert(max<=250);

// Chỉ có một ô chặn (ô 4). Hạt giống cố định để tỉ lệ không phụ thuộc lần chạy.
const danger=E.create(0,'blocked',[0,100,1,109,2,117,3]);
let blockedCount=0;
for(let n=0;n<1000;n++) {
  const cell=B.choose(danger,'easy',random);
  if(cell===4) blockedCount++;
  assert(E.legal(danger,1,cell));
  assert(danger.moves.some(i=>Math.abs(i%15-cell%15)<=2 && Math.abs(Math.floor(i/15)-Math.floor(cell/15))<=2));
}
assert(blockedCount>=650 && blockedCount<=750);
console.log('Dễ chặn',blockedCount+'/1000, tất cả nước trong phạm vi hai ô');
