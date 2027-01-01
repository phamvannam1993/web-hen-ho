(function(root,E) {
    'use strict';
    // Xét mọi đoạn năm ô qua nước đang thử, kể cả ba hoặc bốn có khe ở giữa.
    const segments=E.lines.map(directions=>directions.map(({line,index})=>{
        const spans=[];
        for(let j=Math.max(0,index-4);j<=Math.min(index,line.length-5);j++)
            spans.push({cells:line.slice(j,j+5),left:line[j-1],right:line[j+5]});
        return spans;
    }));
    function score(board,i,mark,rule) {
        let value=0,fours=0,threes=0;
        for(const spans of segments[i]) {
            let best=0,ways=0;
            for(const {cells,left,right} of spans) {
                if(rule==='blocked' && board[left]===3-mark && board[right]===3-mark) continue;
                let n=1;
                for(const j of cells) {
                    if(board[j]===3-mark) { n=0; break; }
                    if(board[j]===mark) n++;
                }
                if(n>best) { best=n; ways=1; }
                else if(n===best) ways++;
            }
            if(best===4) fours+=ways;
            if(best===3 && ways>=2) threes++;
            value+=best===4?1000:best===3?80*ways:best===2?8*ways:0;
        }
        if(fours>=2) return 100000;
        if(fours && threes) return 20000+value;
        if(threes>=2) return 10000+value;
        return value+threes*500;
    }
    function threats(s,mark,empty) {
        const wins=[];
        for(const i of empty) if(!s.board[i] && E.winning(s.board,i,mark,s.rule)) wins.push(i);
        return wins;
    }
    // Chỉ nối chuỗi khi đối phương buộc phải đáp đúng một ô. Hoàn tác cả hai nước.
    function force(s,mark,empty,budget,depth) {
        const b=s.board;
        for(const i of empty) {
            if(!budget.left) break;
            if(b[i] || score(b,i,mark,s.rule)<1000) continue;
            budget.left--;
            b[i]=mark;
            const wins=threats(s,mark,empty);
            let won=false;
            if(wins.length && !threats(s,3-mark,empty).length) {
                won=wins.length>1;
                if(!won && depth>1) {
                    b[wins[0]]=3-mark;
                    won=force(s,mark,empty,budget,depth-1)!==null;
                    b[wins[0]]=0;
                }
            }
            b[i]=0;
            if(won) return i;
        }
        return null;
    }
    function choose(s,level,random) {
        if(s.over) return null;
        const mark=s.turn===s.first?1:2,empty=[];
        for(let i=0;i<E.count;i++) if(!s.board[i]) empty.push(i);
        const wins=threats(s,mark,empty);
        if(wins.length) return wins[0];
        if(!s.moves.length) return 112;
        const blocks=threats(s,3-mark,empty);
        if(blocks.length && (level!=='easy' || random()<.7)) return blocks[0];
        let candidates=empty;
        if(level==='easy') {
            // Khoảng cách tối đa hai ô theo cả hàng lẫn cột, kể cả đường chéo.
            candidates=empty.filter(i=>!blocks.includes(i) && s.moves.some(j=>
                Math.abs(i%15-j%15)<=2 && Math.abs(Math.floor(i/15)-Math.floor(j/15))<=2));
            if(!candidates.length) return blocks[0];
            if(random()<.35) return candidates[Math.floor(random()*candidates.length)];
        }
        const hard=level==='hard';
        let best=-1,choice;
        for(const i of candidates) {
            const attack=score(s.board,i,mark,s.rule);
            const defense=score(s.board,i,3-mark,s.rule);
            const value=hard?Math.max(attack,defense*.92)+Math.min(attack,defense)*.12+random()*6:
                level==='medium'?Math.min(attack,1500)+Math.min(defense,800)*.55+random()*65:
                Math.min(attack,300)+random()*110;
            if(value>best) { best=value; choice=i; }
        }
        if(hard && s.moves.length>=6 && best<100000) {
            const forced=force(s,mark,empty,{left:64},5);
            if(forced!==null) return forced;
        }
        return choice;
    }
    if(typeof module!=='undefined') module.exports={choose};
    else root.CaroBot={choose};
}(typeof self==='undefined'?null:self,typeof module!=='undefined'?require('./engine'):self.Caro));
