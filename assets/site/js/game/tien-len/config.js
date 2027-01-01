(function (E) {
    'use strict';
    // Đổi thứ tự ghế để người chơi luôn ở dưới cùng.
    function display(m,deal,table) {
        const o=m.observation;
        const relative=p=>p<0?-1:(p+4-m.seat)%4;
        const rotate=a=>a.slice(m.seat).concat(a.slice(0,m.seat));
        const obs={...o,player:0,turn:relative(o.turn),owner:relative(o.owner),passed:rotate(o.passed),counts:rotate(o.counts)};
        const state={...obs,observation:obs,order:m.order.map(relative),frozen:m.frozen.map(relative),
            last:m.last && {...m.last,player:relative(m.last.player)},cuts:m.cuts[m.seat],
            hands:obs.counts.map((length,i)=>i?{length}:obs.hand)};
        if(m.result) Object.assign(state,{scores:rotate(m.result.scores),hands:rotate(m.result.hands),white:m.result.white});
        table.show(state,rotate(m.seats),'online',m.ms,m.seconds*1000,m.code+'-'+m.round+'-'+m.turnId,deal);
    }
    window.GameConfig={
        engine:E, kickDuringPlay:true, bot:window.TienLenBot, display, packet:cards=>({cards}),
        counters:{cuts:0,white:0}, settings:{groups:false,auto:false},
        stats:{games:'Số ván',wins:'Về nhất',rate:'Tỉ lệ thắng',streak:'Chuỗi thắng',best:'Dài nhất',cuts:'Số lần chặt',white:'Tới trắng'},
        descriptions:['Đánh bộ nhỏ, hay bỏ lượt.','Giữ bộ, biết để dành lá 2.','Nhớ bài đã ra, chặn sát hơn.'],
        leave:'Máy sẽ đánh nốt ván.', empty:'Ghế trống · máy lấp chỗ',
        summary:(m,levels)=>'Máy lấp chỗ: '+levels[m.level],
        times:{15:'15 giây',20:'20 giây',30:'30 giây'},seconds:20,field:'level',
        roomOption:(select,levels,profile)=>select('Mức máy',levels,profile.difficulty),
        options({select,settings,content,option,save}) {
            const order=select('Xếp bài mặc định',{number:'Theo số',groups:'Theo bộ'},settings.groups?'groups':'number');
            order.onchange=e=>{settings.groups=e.target.value==='groups';save();};
            content.append(order);
            option('Tự bỏ lượt nếu không chặn được',settings,'auto');
        },
        reward(state,pos,stat,cuts) {
            stat.cuts+=cuts;
            if(!pos && state.white) stat.white++;
            return {points:E.totals(state)[0],xp:state.frozen.includes(0)?14:[40,28,20,14][pos]};
        },
        validate(m) {
            if (!m || !Array.isArray(m.initial) || !Array.isArray(m.actions) || m.actions.length > 650 || typeof m.awarded !== 'boolean' || !Number.isFinite(m.remaining) || m.remaining < 0 || m.remaining > 20000 || ['easy','medium','hard'].indexOf(m.level) < 0 || !(m.previous === null || (Number.isInteger(m.previous) && m.previous >= 0 && m.previous < 4))) throw new Error('Ván sai');
            const restored = E.create(Math.random, m.previous, m.initial);
            m.actions.forEach(function (a) {
                if (!Array.isArray(a) || a.length !== 2 || !Number.isInteger(a[0]) || a[0] < 0 || a[0] > 3 || !(a[1] === null || (Array.isArray(a[1]) && a[1].length <= 13))) throw new Error('Nước sai');
                E.step(restored,a[0],a[1]);
            });
            if (m.awarded && !restored.over) throw new Error('Kết quả sai');
        }
    };
}(window.TienLen));
