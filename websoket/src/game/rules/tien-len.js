'use strict';
const E = require('../../../../assets/site/js/game/tien-len/engine');
const Bot = require('../../../../assets/site/js/game/tien-len/bot');

module.exports = {
  size:4, minimum:2, kickDuringPlay:true,
  options(m) {
    return {seconds:[15,20,30].includes(m.seconds)?m.seconds:20,
      level:['easy','medium','hard'].includes(m.level)?m.level:'medium'};
  },
  fill(i,old) {
    return old?.bot ? old : {name:['Thỏ','Mèo Mơ','Cáo Hồng','Gấu Bông'][i],bot:true,total:0};
  },
  create(random,options,previous,index) {
    const s=E.create(random,previous?index(previous.order[0]):-1);
    s.cuts=[0,0,0,0];
    return s;
  },
  publicState(s) {
    const out={order:s.order.slice(),frozen:s.frozen.slice(),last:s.last,cuts:s.cuts.slice()};
    if(s.over) out.result={scores:s.scores,hands:s.hands,white:s.white};
    return out;
  },
  observation:E.observation,
  totals:E.totals,
  move(s,i,m) {
    if(m.t!=='move') return false;
    if(m.cards===null ? i!==s.turn || !s.pile || s.passed[i] :
      !Array.isArray(m.cards) || m.cards.length>13 || E.reason(E.observation(s,i),m.cards)) return false;
    return step(s,i,m.cards);
  },
  autoOnLeave:true,
  think(s,seats) {
    for(const [j,x] of seats.entries()) {
      if((x.auto || x.bot) && s.passed[j]) {
        const cut=E.moves(E.observation(s,j))[0];
        if(cut) return step(s,j,cut.cards);
      }
    }
  },
  auto(s,i,options,random) {
    step(s,i,Bot.choose(E.observation(s,i),options.level,random));
  },
  timeout(s,i,p) {
    if(++p.missed>=2) p.auto=true;
    step(s,i,s.pile?null:E.moves(E.observation(s,i))[0].cards);
  }
};
function step(s,i,cards) {
  E.step(s,i,cards);
  if(s.last.cut) s.cuts[i]++;
  return true;
}
