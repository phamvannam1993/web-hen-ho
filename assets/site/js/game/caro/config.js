(function(E) {
    'use strict';
    const prizes=[{points:3,xp:30},{points:1,xp:20},{points:0,xp:10}];
    const position=(s,me)=>s.winner===me?0:s.winner===null?1:2;
    const rules={blocked:'Chặn hai đầu',free:'Tự do'};
    const roomOption=select=>select('Kiểu luật',rules,'blocked');
    window.GameConfig={
        engine:E,bot:window.CaroBot,rules,prizes,position,
        packet:cell=>({cell}),
        display(m,deal,table) {
            table.show(m.observation,m.seats,m.seat,'online',deal,m.ms,m.code+'-'+m.round);
        },
        onLeave(result,room) {
            window.Game.award('online',result,position(result,room.seat),0,room.code+'-'+room.round);
        },
        counters:{draws:0},settings:{single:matchMedia('(pointer:fine)').matches},
        stats:{games:'Số ván',wins:'Thắng',draws:'Hoà',rate:'Tỉ lệ thắng',streak:'Chuỗi thắng',best:'Dài nhất'},
        descriptions:['Đôi khi bỏ sót nước chặn.','Biết chặn khi bạn sắp thắng.','Tạo nước đôi, tìm chuỗi bốn.'],
        leave:'Rời bàn sẽ thua ván này.',empty:'Ghế trống',
        summary:m=>rules[m.rule],times:{30:'30 giây',45:'45 giây',60:'60 giây'},seconds:45,field:'rule',roomOption,
        options({option,settings}) { option('Chạm một lần là đánh',settings,'single'); },
        setup(content,select) {
            const rule=roomOption(select),first=select('Đi trước',{you:'Bạn',bot:'Máy',random:'Ngẫu nhiên'},'random');
            content.append(rule,first);
            const value=row=>row.querySelector(':checked').value;
            return ()=>({rule:value(rule),first:value(first)});
        },
        reward(state,pos,stat) {
            if(pos===1) stat.draws++;
            return prizes[pos];
        },
        validate(m) {
            if(!m || !Array.isArray(m.moves) || !['easy','medium','hard'].includes(m.level) ||
                typeof m.undo!=='boolean' || typeof m.awarded!=='boolean') throw Error('Ván sai');
            const s=E.create(m.first,m.rule,m.moves);
            if(s.over!==m.awarded) throw Error('Kết quả sai');
        }
    };
}(window.Caro));
