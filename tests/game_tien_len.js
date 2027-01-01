// Chạy trực tiếp, không cần trình duyệt hay database.
'use strict';
const suiteStart=Date.now();
const assert = require('assert'), E = require('../assets/site/js/game/tien-len/engine');
function rng(seed) { return () => { seed = (Math.imul(seed,1664525)+1013904223) >>> 0; return seed/4294967296; }; }
const C = (r,s=0) => r*4+s, pair = r => [C(r),C(r,1)], quad = r => [0,1,2,3].map(s=>C(r,s));
const ps = (start,n) => Array.from({length:n},(_,i)=>pair(start+i)).flat();
const co = E.combo;
for (const [a,t] of [[[0],'single'],[pair(0),'pair'],[[0,1,2],'triple'],[quad(0),'quad'],[[0,4,8],'straight'],[ps(0,3),'pairs'],[ps(0,4),'pairs']]) assert.equal(co(a).type,t);
for (const a of [[],[0,0],[0,4],[0,5,12],[40,44,48],ps(10,3),[-1],[52],[0.5],['0'],[0,1,4]]) assert.equal(co(a),null,JSON.stringify(a));
assert(E.beats(co([1]),co([0]))); assert(!E.beats(co([0]),co([1])));
assert(!E.beats(co([4,8,12,16]),co([0,4,8])));
const weapons = [[48], [48,50], [48,49,50], ps(0,3), quad(0), ps(0,4)];
const matrix = [
    [false,false,false,false,false,false],
    [false,false,false,false,false,false],
    [false,false,false,false,false,false],
    [true,false,false,false,false,false],
    [true,true,false,true,false,false],
    [true,true,false,true,true,false]
];
weapons.forEach((a,i)=>weapons.forEach((b,j)=>assert.equal(E.beats(co(a),co(b)),matrix[i][j],`Chặt ${i}/${j}`)));
for (const [low,high] of [[ps(0,3),ps(1,3)],[ps(0,4),ps(1,4)],[quad(0),quad(1)],[[48],[49]],[[48,49],[50,51]]]) {
    assert(E.beats(co(high),co(low))); assert(!E.beats(co(low),co(high)));
}
function fixture(hands,turn=0) {
    const s=E.create(rng(3),0); Object.assign(s,{hands:hands.map(E.sort),turn,opening:false,pile:null,owner:-1,passed:[false,false,false,false],played:[],countsPlayed:[1,1,1,1],order:[],frozen:[],over:false,white:'',chain:null,scores:Array.from({length:4},()=>({rank:0,cut:0,rotten:0,freeze:0}))}); return s;
}
function zero(s) { assert.equal(E.totals(s).reduce((a,b)=>a+b,0),0); }
let s=E.create(rng(99)); assert.equal(s.hands[s.turn].includes(0),true);
assert.throws(()=>E.step(s,s.turn,[s.hands[s.turn].find(x=>x!==0)]));
E.step(s,s.turn,[0]); assert(!s.opening);
s=E.create(rng(99),2); assert.equal(s.turn,2); assert(!s.opening);
s=fixture([[0,4],[8,12],[16,20],[24,28]]); assert.throws(()=>E.step(s,0,null)); E.step(s,0,[0]); E.step(s,1,null); assert.throws(()=>E.step(s,1,[8])); E.step(s,2,null); E.step(s,3,null); assert.equal(s.turn,0); assert.equal(s.pile,null);
s=fixture([[0],[4,8],[12,16],[20,24]]); E.step(s,0,[0]); E.step(s,1,null); E.step(s,2,null); E.step(s,3,null); assert.equal(s.turn,1); assert.equal(s.pile,null);
s=fixture([[32,36],ps(0,4).concat(44),[40,42],[48,46]]); E.step(s,0,[32]); E.step(s,1,null); E.step(s,2,[40]); E.step(s,3,[48]);
assert.equal(s.turn,0); E.step(s,1,ps(0,4)); assert.equal(s.owner,1); assert.equal(s.last.cut,true); assert.equal(s.chain.amount,2);
s=fixture([[48,40],quad(0).concat(44),ps(1,4).concat(45),[32,36]]); E.step(s,0,[48]); E.step(s,1,quad(0)); E.step(s,2,ps(1,4)); E.step(s,3,null); E.step(s,0,null); E.step(s,1,null);
assert.equal(s.chain,null); assert.equal(s.scores[1].cut,-8); assert.equal(s.scores[2].cut,8); assert.equal(s.scores[0].cut,0); zero(s);
for (const [hand,label] of [[Array.from({length:12},(_,r)=>C(r)).concat(1),'Sảnh rồng'],[quad(12).concat([0,4,8,12,16,20,24,28,32]),'Tứ quý 2'],[ps(0,5).concat([40,44,48]),'5 đôi thông'],[[0,1,8,9,16,17,24,25,32,33,40,41,48],'6 đôi']]) assert.equal(E.white(hand),label);
assert.equal(E.white([0,1,10,15,16,21,26,31,32,37,42,47,48]),'');
// Nhiều người tới trắng: ưu tiên người đứng trước theo lượt mở ván.
const whites=[ps(0,5).concat([40,44,48]),ps(0,5).map(x=>x+2).concat([41,45,49]),[],[]];
const used=new Set(whites.flat()), rest=Array.from({length:52},(_,i)=>i).filter(x=>!used.has(x)); whites[2]=rest.slice(0,13); whites[3]=rest.slice(13);
s=E.create(rng(1),1,whites); assert.equal(s.order[0],1); assert.deepEqual(E.totals(s),[-6,18,-6,-6]); zero(s);
// 0, 1, 2, 3 người cóng; phần hạng được chuẩn hoá độc lập khoản phạt.
for(let frozen=0;frozen<=3;frozen++) {
    s=fixture([[0],[4],[8],[12]]); s.countsPlayed=[0,1,2,3].map((_,i)=>i>0&&i<=frozen?0:1);
    E.step(s,0,[0]); let guard=0;
    while(!s.over&&guard++<30) { const p=s.turn, moves=E.moves(E.observation(s,p)); E.step(s,p,moves[0]?moves[0].cards:null); }
    assert(s.over); assert.equal(s.frozen.length,frozen); assert.equal(s.scores[0].freeze,6*frozen); zero(s);
    const expected=[[3,1,-1,-3],[2,0,-2],[1,-1],[0]][frozen];
    assert.deepEqual(s.order.filter(p=>!s.frozen.includes(p)).map(p=>s.scores[p].rank),expected);
}
s=fixture([[0],[48],[8],[12]]); s.countsPlayed=[1,0,1,1]; E.step(s,0,[0]); while(!s.over){const p=s.turn; E.step(s,p,E.moves(E.observation(s,p))[0].cards);} assert.equal(s.scores[1].rotten,-2); zero(s);
assert.equal(E.leftovers([48,49,50,51]),12); assert.equal(E.leftovers(quad(0)),6); assert.equal(E.leftovers(ps(0,3)),4); assert.equal(E.leftovers(ps(0,4)),8);
// Chất ở lá cuối phân định cả sảnh và đôi thông cùng chiều dài.
assert(E.beats(co([1,5,9]),co([0,4,8])));
assert(E.beats(co([0,1,4,5,8,10]),co(ps(0,3))));
assert(!E.beats(co(ps(0,3)),co(ps(0,4))));
for(let suit=0;suit<4;suit++) assert.equal(E.penalty(co([48+suit])),suit<2?2:4);
for(let a=0;a<4;a++) for(let b=a+1;b<4;b++) assert.equal(E.penalty(co([48+a,48+b])),(a<2?2:4)+(b<2?2:4));
// Chặt chồng ba lớp: chỉ người bị chặt cuối trả 2 + 4 + 6.
s=fixture([[48,44],ps(0,3).concat(45),quad(5).concat(46),ps(6,4).concat(47)]);
E.step(s,0,[48]); E.step(s,1,ps(0,3)); E.step(s,2,quad(5)); E.step(s,3,ps(6,4));
E.step(s,0,null); E.step(s,1,null); E.step(s,2,null);
assert.deepEqual(s.scores.map(x=>x.cut),[0,0,-12,12]); zero(s);
// Bét và cóng đều trả thối cho nhất, không trả trùng lá 2.
s=fixture([[0],[50],[4],[51]]); s.countsPlayed=[1,0,1,1];
E.step(s,0,[0]); E.step(s,2,[4]);
assert(s.over); assert.equal(s.scores[0].rotten,8); assert.equal(s.scores[1].rotten,-4); assert.equal(s.scores[3].rotten,-4); zero(s);
// Nước sai không làm thay đổi trạng thái.
s=fixture([[0,4],[8,12],[16,20],[24,28]]); const untouched=JSON.stringify(s);
assert.throws(()=>E.step(s,1,[8])); assert.throws(()=>E.step(s,0,[1])); assert.throws(()=>E.step(s,0,[0,0])); assert.equal(JSON.stringify(s),untouched);
const vm=require('vm'), fs=require('fs'), browser={window:{}};
vm.runInNewContext(fs.readFileSync('assets/site/js/game/tien-len/engine.js','utf8'),browser);
assert.equal(browser.window.TienLen.combo([0]).type,'single');
// Chơi thật bằng nước hợp lệ để kiểm tra chuyển trạng thái trước khi thêm máy.
for(let seed=1;seed<=100;seed++) { s=E.create(rng(seed)); let n=0; while(!s.over&&n++<600){let p=s.turn,m=E.moves(E.observation(s,p)); E.step(s,p,m.length?m[0].cards:null);} assert(s.over,`Kẹt ${seed}`); zero(s); }
console.log('PASS: bộ bài, bảng chặt hai chiều, 3 bích, bỏ/mở vòng, hưởng sái, chặt sau bỏ, tới trắng, cóng 0..3, thối, chặt chồng, 100 ván engine.');
const B=require('../assets/site/js/game/tien-len/bot');
let worst=0;
const start=Date.now(), wins={easy:0,medium:0,hard:0}, levels=['easy','medium','hard','medium'];
for(let seed=1;seed<=2000;seed++) {
    const random=rng(seed*13+2027), state=E.create(random), rotation=seed%4; let turns=0;
    while(!state.over&&turns++<650) {
        const p=state.turn, o=E.observation(state,p), before=JSON.stringify(o), level=levels[(p+rotation)%4];
        assert(!('hands' in o)); const at=performance.now(), cards=B.choose(o,level,random); if(level==='hard')worst=Math.max(worst,performance.now()-at);
        assert.equal(JSON.stringify(o),before,'Máy không sửa quan sát');
        if(cards) assert.equal(E.reason(o,cards),''); else assert(o.pile,'Không bỏ khi mở vòng');
        E.step(state,p,cards);
    }
    assert(state.over,`Kẹt ván ${seed}`); assert.equal(new Set(state.order).size,4); zero(state);
    wins[levels[(state.order[0]+rotation)%4]]++;
}
const elapsed=Date.now()-start;
assert(elapsed<30000,`Quá 30 giây: ${elapsed}`); assert(wins.hard>wins.easy*1.3,JSON.stringify(wins));
console.log(`PASS: 2.000 ván máy, ${elapsed}ms; nhất Dễ=${wins.easy}, Vừa (2 ghế)=${wins.medium}, Khó=${wins.hard}; mọi nước hợp lệ, không kẹt, tổng điểm 0.`);
for(const [strong,weak,target] of [['hard','medium',.32],['medium','easy',.5]]) {
    let first=0; const began=Date.now();
    for(let seed=0;seed<1500;seed++) {
        const random=rng(93017+seed*97), seat=seed%4, lead=Math.floor(seed/4)%4;
        const state=E.create(random,lead); let steps=0;
        while(!state.over&&steps++<650) {
            const p=state.turn,o=E.observation(state,p),level=p===seat?strong:weak;
            const at=performance.now(), cards=B.choose(o,level,random),ms=performance.now()-at;
            if(level==='hard') worst=Math.max(worst,ms);
            if(cards) assert.equal(E.reason(o,cards),''); else assert(o.pile);
            E.step(state,p,cards);
        }
        assert(state.over);zero(state);if(state.order[0]===seat)first++;
    }
    console.log(`${strong} + 3 ${weak}: ${first}/1500 (${(first/15).toFixed(2)}%), ${Date.now()-began}ms`);
    assert(first>=1500*target,`${strong} chưa đạt ${target*100}%`);
}
console.log(`Nước Khó chậm nhất: ${worst.toFixed(2)}ms; tổng ${Date.now()-start}ms`);
assert(worst<40);assert(Date.now()-suiteStart<45000);
