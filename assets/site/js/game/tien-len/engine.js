/* Luật độc lập: lá 0..51, số 3..2, chất bích/chuồn/rô/cơ. */
(function (root, factory) {
    var api = factory();
    if (typeof module === 'object' && module.exports) module.exports = api;
    else root.TienLen = api;
}(typeof window === 'object' ? window : this, function () {
    'use strict';
    var rank = function (c) { return Math.floor(c / 4); };
    var sort = function (cards) { return cards.slice().sort(function (a, b) { return a - b; }); };
    function combo(cards) {
        if (!Array.isArray(cards) || !cards.length || new Set(cards).size !== cards.length || cards.some(function (c) { return !Number.isInteger(c) || c < 0 || c > 51; })) return null;
        var a = sort(cards), n = a.length, groups = {};
        a.forEach(function (c) { groups[rank(c)] = (groups[rank(c)] || 0) + 1; });
        var keys = Object.keys(groups).map(Number), type = '';
        if (n === 1) type = 'single';
        else if (keys.length === 1 && n <= 4) type = ['','','pair','triple','quad'][n];
        else if (keys[keys.length - 1] < 12 && keys.every(function (k, i) { return !i || k === keys[i - 1] + 1; })) {
            if (n >= 3 && keys.length === n) type = 'straight';
            else if (keys.length >= 3 && keys.every(function (k) { return groups[k] === 2; })) type = 'pairs';
        }
        return type ? {type: type, cards: a, size: n, high: a[n - 1]} : null;
    }
    function beats(a, b) {
        if (!a) return false;
        if (!b) return true;
        if (b.type === 'triple' && rank(b.high) === 12) return false;
        if (a.type === b.type && a.size === b.size) return a.high > b.high;
        var two = rank(b.high) === 12 && (b.type === 'single' || b.type === 'pair');
        if (a.type === 'pairs' && a.size === 6) return two && b.type === 'single';
        if (a.type === 'quad') return two || (b.type === 'pairs' && b.size === 6);
        if (a.type === 'pairs' && a.size === 8) return two || b.type === 'quad' || (b.type === 'pairs' && b.size === 6);
        return false;
    }
    function penalty(c) {
        if (!c) return 0;
        if ((c.type === 'single' || c.type === 'pair') && rank(c.high) === 12) return c.cards.reduce(function (s, x) { return s + (x % 4 < 2 ? 2 : 4); }, 0);
        return c.type === 'quad' ? 6 : c.type === 'pairs' ? (c.size === 6 ? 4 : 8) : 0;
    }
    function combinations(a, n) {
        var out = [];
        function visit(at, chosen) {
            if (chosen.length === n) { out.push(chosen); return; }
            for (var i = at; i <= a.length - n + chosen.length; i++) visit(i + 1, chosen.concat(a[i]));
        }
        visit(0, []); return out;
    }
    function candidates(hand) {
        var groups = Array.from({length: 13}, function () { return []; }), out = [];
        sort(hand).forEach(function (c) { groups[rank(c)].push(c); out.push([c]); });
        groups.forEach(function (g) { for (var n = 2; n <= Math.min(4, g.length); n++) out = out.concat(combinations(g, n)); });
        [1, 2].forEach(function (width) {
            for (var start = 0; start < 10; start++) {
                var seq = [[]];
                for (var end = start; end < 12 && groups[end].length >= width; end++) {
                    var choices = combinations(groups[end], width), next = [];
                    seq.forEach(function (s) { choices.forEach(function (g) { next.push(s.concat(g)); }); });
                    seq = next;
                    if (end - start >= 2 && (width === 1 || end - start < 4)) out = out.concat(seq);
                    if (width === 2 && end - start >= 3) break;
                }
            }
        });
        return out.map(combo);
    }
    function white(hand) {
        var groups = Array(13).fill(0); hand.forEach(function (c) { groups[rank(c)]++; });
        if (groups.slice(0, 12).every(function (n) { return n > 0; })) return 'Sảnh rồng';
        if (groups[12] === 4) return 'Tứ quý 2';
        var run = 0;
        for (var r = 0; r < 12; r++) { run = groups[r] >= 2 ? run + 1 : 0; if (run >= 5) return '5 đôi thông'; }
        if (groups.reduce(function (n, g) { return n + Math.floor(g / 2); }, 0) >= 6) return '6 đôi';
        return '';
    }
    function active(s, p) { return s.hands[p].length > 0 && s.frozen.indexOf(p) < 0 && s.order.indexOf(p) < 0; }
    function next(s, p, predicate) {
        for (var k = 1; k <= 4; k++) { var q = (p + k) % 4; if (active(s, q) && (!predicate || predicate(q))) return q; }
        return -1;
    }
    function transfer(s, from, to, amount, kind) { s.scores[from][kind] -= amount; s.scores[to][kind] += amount; }
    function settle(s) { if (s.chain) { transfer(s, s.chain.from, s.chain.to, s.chain.amount, 'cut'); s.chain = null; } }
    function leftovers(hand) {
        var total = hand.filter(function (c) { return rank(c) === 12; }).reduce(function (n, c) { return n + (c % 4 < 2 ? 2 : 4); }, 0);
        var groups = Array(12).fill(0); hand.forEach(function (c) { if (rank(c) < 12) groups[rank(c)]++; });
        groups.forEach(function (n) { if (n === 4) total += 6; });
        var run = 0;
        function flush() { while (run >= 4) { total += 8; run -= 4; } if (run >= 3) total += 4; run = 0; }
        groups.forEach(function (n) { if (n >= 2) run++; else flush(); }); flush(); return total;
    }
    function finish(s) {
        settle(s); s.over = true;
        var playing = s.order.slice(), n = playing.length, base = [3, 1, -1, -3].slice(0, n);
        // Lấy n mức đầu [3,1,-1,-3] cho người không cóng, trừ trung bình.
        // n=3: [2,0,-2]; n=2: [1,-1]; n=1: [0]. Khoản cóng tính riêng.
        var mean = base.reduce(function (a, b) { return a + b; }, 0) / n;
        playing.forEach(function (p, i) { s.scores[p].rank = base[i] - mean; });
        s.frozen.forEach(function (p) { transfer(s, p, playing[0], 6, 'freeze'); });
        var rotten = s.frozen.slice(); if (s.hands[playing[n - 1]].length) rotten.push(playing[n - 1]);
        rotten.forEach(function (p) { if (p !== playing[0]) transfer(s, p, playing[0], leftovers(s.hands[p]), 'rotten'); });
        s.order = playing.concat(s.frozen);
        return s;
    }
    function create(rng, previousWinner, suppliedHands) {
        if (typeof rng !== 'function') throw new Error('Cần hàm ngẫu nhiên');
        var deck = Array.from({length: 52}, function (_, i) { return i; });
        if (!suppliedHands) for (var i = 51; i > 0; i--) { var j = Math.floor(rng() * (i + 1)), c = deck[i]; deck[i] = deck[j]; deck[j] = c; }
        var hands = suppliedHands ? suppliedHands.map(sort) : [0, 1, 2, 3].map(function (p) { return sort(deck.slice(p * 13, p * 13 + 13)); });
        if (hands.length !== 4 || hands.some(function (h) { return h.length !== 13; }) || sort([].concat.apply([], hands)).some(function (c, i) { return c !== i; })) throw new Error('Bộ bài sai');
        var first = !Number.isInteger(previousWinner) || previousWinner < 0 || previousWinner > 3;
        var turn = first ? hands.findIndex(function (h) { return h.indexOf(0) >= 0; }) : previousWinner;
        var s = {version: 1, hands: hands, turn: turn, opening: first, pile: null, owner: -1, passed: [false,false,false,false], played: [], countsPlayed: [0,0,0,0], order: [], frozen: [], chain: null, over: false, white: '', scores: Array.from({length: 4}, function () { return {rank: 0, cut: 0, rotten: 0, freeze: 0}; })};
        for (var k = 0; k < 4; k++) {
            var p = (turn + k) % 4, reason = white(hands[p]);
            if (reason) { s.white = reason; s.over = true; s.order = [p, (p+1)%4, (p+2)%4, (p+3)%4]; s.scores.forEach(function (score, q) { score.rank = q === p ? 18 : -6; }); break; }
        }
        return s;
    }
    function observation(s, p) {
        return {player: p, hand: s.hands[p].slice(), counts: s.hands.map(function (h, q) { return active(s,q) ? h.length : 0; }), played: s.played.slice(), turn: s.turn, opening: s.opening, pile: s.pile, owner: s.owner, passed: s.passed.slice(), over: s.over, inactive: !active(s,p)};
    }
    function reason(o, cards) {
        if (o.over || o.inactive) return 'Bạn đã xong ván';
        var c = combo(cards);
        if (!c) return 'Chọn lẻ, đôi, sám, sảnh hoặc hàng hợp lệ';
        if (cards.some(function (x) { return o.hand.indexOf(x) < 0; })) return 'Lá bài không có trên tay';
        var interrupt = o.passed[o.player] && c.type === 'pairs' && c.size === 8 && o.pile && beats(c, o.pile);
        if (o.turn !== o.player && !interrupt) return 'Chưa đến lượt bạn';
        if (o.passed[o.player] && !interrupt) return 'Bạn đã bỏ vòng này';
        if (o.opening && cards.indexOf(0) < 0) return 'Lượt đầu phải có 3 bích';
        if (!beats(c, o.pile)) return 'Bộ này chưa chặn được bài trên bàn';
        return '';
    }
    function moves(o) { return o.over || o.inactive ? [] : candidates(o.hand).filter(function (c) { return !reason(o, c.cards); }).sort(function (a,b) { return a.high - b.high || a.size - b.size; }); }
    function step(s, p, cards) {
        var o = observation(s, p);
        if (cards === null) {
            if (s.over || !active(s,p) || p !== s.turn || !s.pile || s.passed[p]) throw new Error('Không thể bỏ lượt');
            s.passed[p] = true; s.last = {player:p, pass:true};
        } else {
            var error = reason(o, cards); if (error) throw new Error(error);
            var c = combo(cards), chopped = !!s.pile && penalty(s.pile) > 0;
            if (chopped) s.chain = {from:s.owner, to:p, amount:(s.chain ? s.chain.amount : 0) + penalty(s.pile)};
            s.hands[p] = s.hands[p].filter(function (x) { return cards.indexOf(x) < 0; });
            s.played = s.played.concat(cards); s.countsPlayed[p] += cards.length;
            s.pile = c; s.owner = p; s.opening = false; s.passed[p] = false;
            s.last = {player:p, cards:cards.slice(), cut:chopped};
            if (!s.hands[p].length) {
                s.order.push(p);
                if (s.order.length === 1) for (var k=1;k<4;k++) { var q=(p+k)%4; if (!s.countsPlayed[q]) s.frozen.push(q); }
            }
        }
        var remaining = [0,1,2,3].filter(function (q) { return active(s,q); });
        if (remaining.length <= 1) { s.order = s.order.concat(remaining); return finish(s); }
        var q = next(s, p, function (q) { return q !== s.owner && !s.passed[q]; });
        if (q < 0) {
            settle(s); s.turn = active(s,s.owner) ? s.owner : next(s,s.owner);
            s.pile = null; s.owner = -1; s.passed = [false,false,false,false];
        } else s.turn = q;
        return s;
    }
    function totals(s) { return s.scores.map(function (x) { return x.rank + x.cut + x.rotten + x.freeze; }); }
    return {rank:rank, sort:sort, combo:combo, beats:beats, penalty:penalty, candidates:candidates, white:white, leftovers:leftovers, create:create, observation:observation, reason:reason, moves:moves, step:step, totals:totals};
}));
