'use strict';
const E=require('../../../../assets/site/js/game/caro/engine');

module.exports={
  size:2, minimum:2, fill:null, canResign:true, strictDeadline:true, resultOnLeave:true,
  options(m) {
    return {seconds:[30,45,60].includes(m.seconds)?m.seconds:45,rule:m.rule==='free'?'free':'blocked'};
  },
  create(random,options,previous,index) {
    const old=previous?index(previous.first):-1;
    return E.create(old<0?Math.floor(random()*2):1-old,options.rule);
  },
  publicState(s) {
    return s.over?{result:{winner:s.winner,reason:s.reason}}:{};
  },
  observation(s) { return s; },
  totals(s) { return [0,1].map(i=>Number(i===s.winner)); },
  move(s,i,m) {
    if(m.t==='resign') E.finish(s,1-i,'resign');
    else if(m.t==='move' && E.legal(s,i,m.cell)) E.step(s,i,m.cell);
    else return false;
    return true;
  },
  leave(s,i) { E.finish(s,1-i,'left'); },
  timeout(s,i) { E.finish(s,1-i,'timeout'); }
};
