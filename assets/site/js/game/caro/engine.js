(function(root) {
    'use strict';
    const size=15, count=size*size;
    // Mỗi ô thuộc bốn đường. Dùng chỉ số trong đường để tránh quấn qua mép.
    const lines=Array.from({length:count},()=>[]);
    for(const [dx,dy] of [[1,0],[0,1],[1,1],[-1,1]]) {
        for(let i=0;i<count;i++) {
            const x=i%size,y=Math.floor(i/size);
            if(x-dx>=0 && x-dx<size && y>=dy) continue;
            const line=[];
            for(let a=x,b=y;a>=0 && a<size && b<size;a+=dx,b+=dy) {
                const cell=b*size+a;
                lines[cell].push({line,index:line.length});
                line.push(cell);
            }
        }
    }
    function create(first,rule='blocked',moves=[]) {
        if(![0,1].includes(first) || !['blocked','free'].includes(rule) ||
            !Array.isArray(moves) || moves.length>count) throw Error('Ván không hợp lệ');
        const s={first,rule,moves:[],board:Array(count).fill(0),turn:first,over:false,winner:null,line:[]};
        for(const cell of moves) step(s,s.turn,cell);
        return s;
    }
    function winning(board,cell,mark,rule) {
        for(const {line,index} of lines[cell]) {
            let a=index,b=index;
            while(board[line[a-1]]===mark) a--;
            while(board[line[b+1]]===mark) b++;
            if(b-a>4 || (b-a===4 && (rule==='free' || board[line[a-1]]!==3-mark ||
                board[line[b+1]]!==3-mark))) return line.slice(a,b+1);
        }
        return null;
    }
    function legal(s,seat,cell) {
        return !s.over && seat===s.turn && Number.isInteger(cell) && cell>=0 && cell<count && s.board[cell]===0;
    }
    function finish(s,winner,reason) {
        if(s.over) throw Error('Ván đã kết thúc');
        s.over=true;
        s.winner=winner;
        s.reason=reason;
    }
    function step(s,seat,cell) {
        if(!legal(s,seat,cell)) throw Error('Nước đi không hợp lệ');
        const mark=seat===s.first?1:2;
        s.board[cell]=mark;
        s.moves.push(cell);
        const line=winning(s.board,cell,mark,s.rule);
        if(line) {
            s.line=line;
            finish(s,seat,'five');
        } else if(s.moves.length===count) finish(s,null,'draw');
        else s.turn=1-seat;
    }
    const engine={size,count,lines,create,winning,legal,finish,step};
    if(typeof module!=='undefined') module.exports=engine;
    else root.Caro=engine;
}(typeof self==='undefined'?null:self));
