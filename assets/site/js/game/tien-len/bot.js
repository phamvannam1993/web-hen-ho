(function (root, factory) {
    if (typeof module === 'object' && module.exports) module.exports = factory(require('./engine'));
    else root.TienLenBot = factory(root.TienLen);
}(typeof window === 'object' ? window : this, function (E) {
    'use strict';
    // Quy hoạch tập con có nhớ: giảm lượt lẻ, trừ nhẹ chi phí bộ cao giữ quyền mở.
    var cache = new Map();
    function hard(o, moves) {
        var key = o.hand.join(','), plan = cache.get(key);
        if (!plan) {
            var hand = o.hand, full = (1 << hand.length)-1;
            var sets = E.candidates(hand).map(function (c) {
                return {c:c, mask:c.cards.reduce(function (m,x) { return m | (1 << hand.indexOf(x)); },0)};
            });
            var memo = new Float32Array(full+1); memo.fill(-1); memo[0]=0;
            function turns(mask) {
                if(memo[mask]>=0) return memo[mask];
                var bit=mask & -mask, best=13;
                sets.forEach(function (s) { if((s.mask & bit) && (s.mask & mask)===s.mask) best=Math.min(best,(1-0.25*Math.pow(s.c.high/51,3))+turns(mask^s.mask)); });
                memo[mask]=best; return best;
            }
            plan={sets:sets,full:full,turns:turns};
            if(cache.size>512) cache.clear(); cache.set(key,plan);
        }
        var baseline=plan.turns(plan.full), urgent=o.counts.some(function(n,p){return p!==o.player&&n>0&&n<=2;});
        var known=new Set(o.hand.concat(o.played));
        function control(c) {
            if(c.type==='single') { for(var x=c.high+1;x<52;x++) if(!known.has(x)) return false; return true; }
            if(c.type==='pair'||c.type==='triple') {
                for(var r=E.rank(c.high);r<13;r++) {
                    var unseen=0; for(var s=0;s<4;s++) if(!known.has(r*4+s)) unseen++;
                    if(unseen>=c.size) return false;
                }
                return true;
            }
            return false;
        }
        var best=null,bestValue=-Infinity;
        moves.forEach(function(c){
            var mask=c.cards.reduce(function(m,x){return m|(1<<o.hand.indexOf(x));},0);
            var left=plan.turns(plan.full^mask);
            var value=-left*100+c.size*8-c.high/4;
            if(c.size===o.hand.length) value+=10000;
            if(urgent) value+=c.size*3+(o.pile&&c.type==='single'?c.high/4:0);
            if(E.rank(c.high)===12) value+=o.hand.length<=5?10:-3;
            if(o.pile&&E.penalty(o.pile)) value+=E.penalty(o.pile)*2;
            if(value>bestValue){bestValue=value;best=c.cards;}
        });
        // Nhường khi phải phá cách chia tối ưu; giữ quyền chặn cho vòng sau.
        if(o.pile&&!urgent&&best.length<o.hand.length) {
            var mask=best.reduce(function(m,x){return m|(1<<o.hand.indexOf(x));},0);
            if(plan.turns(plan.full^mask)>=baseline+0.5 && !control(E.combo(best)) && !E.penalty(o.pile)) return null;
        }
        return best;
    }
    // Chỉ nhận quan sát công khai và tay bài của chính máy.
    function choose(o, level, rng) {
        var moves = E.moves(o);
        if (!moves.length) return null;
        if (level === 'easy') {
            if (o.pile && rng() < 0.32) return null;
            return moves[0].cards;
        }
        if (level === 'hard') return hard(o,moves);
        var urgent = o.counts.some(function (n,p) { return p !== o.player && n > 0 && n <= 2; });
        var groups = Array(13).fill(0); o.hand.forEach(function (c) { groups[E.rank(c)]++; });
        function score(c) {
            var value = c.size * 9 - c.high / 16;
            var used = Array(13).fill(0); c.cards.forEach(function (x) { used[E.rank(x)]++; });
            used.forEach(function (n,r) { if (n && n < groups[r]) value -= (groups[r] - n) * 3; });
            if (E.rank(c.high) === 12 && o.hand.length > 4 && !urgent) value -= 8;
            if (c.type === 'quad' || c.type === 'pairs') value -= o.pile ? 2 : 8;
            if (c.size === o.hand.length) value += 1000;
            return value;
        }
        moves.sort(function (a,b) { return score(b)-score(a) || a.high-b.high; });
        return moves[0].cards;
    }
    return {choose:choose};
}));
