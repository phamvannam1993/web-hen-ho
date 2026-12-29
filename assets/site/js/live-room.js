/* Phòng livestream. Hình tiếng và sự kiện tức thời qua LiveKit; máy chủ web lưu bình luận, quà và
   được hỏi lại định kỳ nên phòng vẫn đúng khi lỡ sự kiện. Dòng trùng được bỏ theo id. */
(function () {
    'use strict';
    var boot = JSON.parse(document.getElementById('lr-boot').textContent);
    var $ = function (id) { return document.getElementById(id); };
    var video = $('lr-video'), feed = $('lr-feed'), LK = window.LivekitClient;
    var room = null, status = boot.status, ended = false, seen = {}, last = 0, first = true, joining = false, timer = null;
    var icons = { heart: '❤️' }, money = function (n) { return Number(n).toLocaleString('vi-VN'); };

    function api(action, data) {
        var body = new URLSearchParams(data || {});
        return fetch(boot.api + action, { method: 'POST', body: body, headers: { 'X-Live-Token': boot.token }, credentials: 'same-origin' }).then(read);
    }
    function read(r) {
        return r.json().catch(function () { return { ok: false, message: 'Máy chủ không phản hồi đúng.' }; }).then(function (j) {
            if (j.ok) return j;
            var e = new Error(j.message || 'Có lỗi xảy ra. Hãy thử lại.'); e.status = r.status; throw e;
        });
    }
    var errTimer;
    function fail(e) {
        var box = $('lr-err');
        box.textContent = e instanceof TypeError ? 'Mất kết nối. Hãy thử lại.' : e.message; box.hidden = false;
        clearTimeout(errTimer); errTimer = setTimeout(function () { box.hidden = true; }, 5000);
    }
    function message(text) { $('lr-msg').textContent = text || ''; $('lr-msg').hidden = !text; }

    // ---------- Dòng trò chuyện, tim và hiệu ứng quà ----------
    function effect(text, big, caption) {
        var box = $('lr-fx'); if (document.hidden || box.childElementCount > 40) return;
        var el = document.createElement('span'); el.textContent = text;
        if (big) { el.className = 'is-big'; var s = document.createElement('small'); s.textContent = caption; el.appendChild(s); }
        else { el.style.right = (6 + Math.random() * 22) + '%'; el.style.fontSize = (22 + Math.random() * 14) + 'px'; }
        el.addEventListener('animationend', function () { el.remove(); }); box.appendChild(el);
    }
    function add(c, quiet) {
        if (!c || seen[c.id]) return;
        seen[c.id] = true;   // con trỏ `last` chỉ tiến theo state, để sự kiện tới trước không làm sót dòng cũ hơn
        var stick = feed.scrollHeight - feed.scrollTop - feed.clientHeight < 60;
        var line = document.createElement('p'), who = document.createElement('b'), text;
        line.className = 'lr-line' + (c.host ? ' is-host' : '') + (c.gift ? ' lr-line--gift' : ''); line.dataset.id = c.id;
        who.textContent = c.name + (c.host ? ' (chủ phòng)' : '');
        text = document.createTextNode(c.gift ? ' tặng ' + c.gift.icon + ' ' + c.gift.name + ' × ' + c.gift.n : ' ' + c.text);
        var target = line;
        if (boot.staff && !c.host) {
            target = document.createElement('button'); target.type = 'button'; line.appendChild(target);
            target.addEventListener('click', function () { moderate(c); });
        }
        target.appendChild(who); target.appendChild(text);
        var after = feed.lastElementChild;
        while (after && Number(after.dataset.id) > c.id) after = after.previousElementSibling;
        feed.insertBefore(line, after ? after.nextSibling : feed.firstChild);
        while (feed.childElementCount > 200) feed.firstElementChild.remove();
        if (stick || first) feed.scrollTop = feed.scrollHeight;
        if (c.gift && !quiet) effect(c.gift.icon, true, c.name + ' tặng ' + c.gift.name + ' × ' + c.gift.n);
    }
    function remove(id) { seen[id] = true; var el = feed.querySelector('[data-id="' + Number(id) + '"]'); if (el) el.remove(); }
    function top(list) {
        var box = $('lr-toplist'); box.hidden = !list.length; box.textContent = '';
        list.forEach(function (t) {
            var li = document.createElement('li'), img = document.createElement('img'), s = document.createElement('span');
            img.src = t.avatar; img.alt = ''; s.textContent = t.name + ' · ' + money(t.coins) + ' xu'; li.append(img, s); box.appendChild(li);
        });
    }

    // ---------- Trạng thái phòng ----------
    function finish(reason) {
        if (ended) return; ended = true; status = 'ended'; clearTimeout(timer);
        stopTracks(); if (room) room.disconnect();
        var box = document.createElement('div'), h = document.createElement('h1'), p = document.createElement('p'), a = document.createElement('a');
        box.className = 'lr-over'; h.textContent = 'Buổi live đã kết thúc'; p.textContent = reason || ''; p.hidden = !reason;
        a.className = 'lr-btn'; a.href = boot.api.replace(/live\/\d+\/$/, boot.host ? 'tai-khoan/livestream' : 'live'); a.textContent = boot.host ? 'Xem kết quả buổi live' : 'Xem phòng khác';
        box.append(h, p, a); $('live-room').replaceChildren(box);
    }
    function live(on) { $('lr-badge').hidden = !on; }
    function poll() {
        clearTimeout(timer);
        return fetch(boot.api + 'state?after=' + last, { credentials: 'same-origin' }).then(read).then(function (s) {
            if (ended) return;
            if (s.status === 'ended') return finish(s.reason);
            status = s.status; live(status === 'live');
            $('lr-viewers').textContent = money(s.viewers); $('lr-likes').textContent = money(s.likes);
            s.comments.forEach(function (c) { add(c, first); last = Math.max(last, c.id); }); s.deleted.forEach(remove); top(s.top); first = false;
            if (!boot.host) { if (status === 'live') watch(); else message('Phòng sắp bắt đầu…'); }
        }).catch(function (e) { if (e.status === 403) return finish(e.message); }).then(function () {
            // Người phát và người có sự kiện tức thời hỏi thưa hơn.
            if (!ended) timer = setTimeout(poll, room && room.state === 'connected' ? 15000 : 4000);
        });
    }
    function onData(bytes) {
        var m; try { m = JSON.parse(new TextDecoder().decode(bytes)); } catch (e) { return; }
        if (m.t === 'c') { add(m.c); if (m.c.gift) refreshTop(); }
        else if (m.t === 'del') remove(m.id);
        else if (m.t === 'like') { $('lr-likes').textContent = money(m.total); for (var i = 0; i < Math.min(m.n, 5); i++) setTimeout(effect, i * 120, icons.heart); }
        else if (m.t === 'end') finish(m.reason);
    }
    var topTimer;
    function refreshTop() { clearTimeout(topTimer); topTimer = setTimeout(poll, 1500); }
    function newRoom() {
        var r = new LK.Room({ adaptiveStream: true, dynacast: true, stopLocalTrackOnUnpublish: false, videoCaptureDefaults: { resolution: LK.VideoPresets.h720.resolution } });
        r.on(LK.RoomEvent.DataReceived, onData);
        return r;
    }

    // ---------- Người xem ----------
    function watch() {
        if (room || joining || ended) return;
        if (!LK) return message('Trình duyệt này chưa hỗ trợ xem live.');
        joining = true; if (!video.srcObject) message('Đang kết nối…');
        var r = newRoom();
        r.on(LK.RoomEvent.TrackSubscribed, function (track) { track.attach(video); if (track.kind === 'video') message(track.isMuted ? 'Người phát đang tắt camera' : ''); });
        r.on(LK.RoomEvent.TrackUnsubscribed, function (track) { track.detach(video); if (track.kind === 'video' && !ended) message('Đang chờ người phát…'); });
        r.on(LK.RoomEvent.TrackMuted, function (p) { if (p.kind === 'video') message('Người phát đang tắt camera'); });
        r.on(LK.RoomEvent.TrackUnmuted, function (p) { if (p.kind === 'video') message(''); });
        r.on(LK.RoomEvent.AudioPlaybackStatusChanged, function () { $('lr-sound').hidden = r.canPlaybackAudio; });
        r.on(LK.RoomEvent.Reconnecting, function () { message('Đang kết nối lại…'); });
        r.on(LK.RoomEvent.Reconnected, function () { message(''); poll(); });
        r.on(LK.RoomEvent.Disconnected, function () { if (room === r) room = null; if (!ended) { message('Đang kết nối lại…'); clearTimeout(timer); timer = setTimeout(poll, 1500); } });
        api('ticket').then(function (t) { return r.connect(t.url, t.ticket); }).then(function () {
            if (ended) return r.disconnect();
            room = r; if (!r.remoteParticipants.size) message('Đang chờ người phát…'); $('lr-sound').hidden = r.canPlaybackAudio;
        }).catch(function (e) { message(e.status ? e.message : 'Chưa kết nối được máy chủ video. Đang thử lại…'); }).then(function () { joining = false; });
    }
    $('lr-sound').addEventListener('click', function () { if (room) room.startAudio().then(function () { $('lr-sound').hidden = true; }, fail); video.play().catch(function () {}); });

    // ---------- Người phát ----------
    var tracks = [], cams = [], cam = 0;
    function stopTracks() { tracks.forEach(function (t) { t.stop(); }); tracks = []; }
    function get(kind) { return tracks.filter(function (t) { return t.kind === kind; })[0]; }
    function mirror() { var t = get('video'); video.classList.toggle('is-mirror', !!t && t.mediaStreamTrack.getSettings().facingMode !== 'environment'); }
    function mediaError(e) {
        if (!window.isSecureContext) return 'Camera chỉ hoạt động trên HTTPS hoặc localhost.';
        return { NotAllowedError: 'Hãy cho phép dùng camera và micro trong trình duyệt, rồi tải lại trang.', NotFoundError: 'Không tìm thấy camera hoặc micro.', NotReadableError: 'Camera hoặc micro đang được ứng dụng khác sử dụng.' }[e.name] || 'Không mở được camera và micro.';
    }
    function prepare() {
        if (!LK || !navigator.mediaDevices) { message(mediaError({})); return; }
        message('Đang mở camera và micro…');
        LK.createLocalTracks({ audio: true, video: { resolution: LK.VideoPresets.h720.resolution, facingMode: 'user' } }).then(function (list) {
            tracks = list; get('video').attach(video); video.muted = true; mirror(); message('');
            ['mic', 'cam', 'start'].forEach(function (k) { $('lr-' + k).disabled = false; });
            if (status === 'live') $('lr-start').textContent = 'Phát tiếp';
            return navigator.mediaDevices.enumerateDevices();
        }).then(function (list) {
            cams = (list || []).filter(function (d) { return d.kind === 'videoinput'; }); $('lr-flip').hidden = cams.length < 2;
        }).catch(function (e) { message(mediaError(e)); });
    }
    function toggle(id, kind) {
        $(id).addEventListener('click', function () {
            var t = get(kind), on = !t.isMuted, b = this; b.disabled = true;
            (on ? t.mute() : t.unmute()).catch(fail).then(function () { b.disabled = false; b.setAttribute('aria-pressed', String(!t.isMuted)); });
        });
    }
    if (boot.host) {
        toggle('lr-mic', 'audio'); toggle('lr-cam', 'video');
        $('lr-flip').addEventListener('click', function () {
            cam = (cam + 1) % cams.length; var b = this; b.disabled = true;
            get('video').restartTrack({ deviceId: { exact: cams[cam].deviceId }, resolution: LK.VideoPresets.h720.resolution }).then(mirror, fail).then(function () { b.disabled = false; });
        });
        $('lr-start').addEventListener('click', function () {
            var b = this, r = newRoom(); b.disabled = true;
            r.on(LK.RoomEvent.Reconnecting, function () { message('Mạng yếu, đang kết nối lại…'); });
            r.on(LK.RoomEvent.Reconnected, function () { message(''); });
            r.on(LK.RoomEvent.Disconnected, function (why) {
                if (room !== r || ended) return; room = null; live(false);
                message(why === LK.DisconnectReason.DUPLICATE_IDENTITY ? 'Bạn đang phát ở tab hoặc thiết bị khác.' : 'Đã mất kết nối. Bấm Phát tiếp để nối lại.');
                b.textContent = 'Phát tiếp'; b.hidden = false; b.disabled = false; poll();
            });
            api('ticket').then(function (t) { return r.connect(t.url, t.ticket); }).then(function () {
                room = r;
                return tracks.reduce(function (p, t) { return p.then(function () { return r.localParticipant.publishTrack(t); }); }, Promise.resolve());
            }).then(function () { return api('start'); }).then(function () { b.hidden = true; status = 'live'; live(true); message(''); poll(); })
              .catch(function (e) { room = null; r.disconnect(false); b.disabled = false; fail(e.status ? e : new Error('Chưa kết nối được máy chủ video. Hãy kiểm tra LiveKit đang chạy.')); });
        });
        window.addEventListener('beforeunload', function (e) { if (status === 'live' && !ended && room) e.preventDefault(); });
        prepare();
    }

    // ---------- Quản lý phòng, báo cáo ----------
    function ask(dialog, then) {
        dialog.returnValue = ''; dialog.showModal();
        dialog.addEventListener('close', function () { if (dialog.returnValue) then(dialog.returnValue); }, { once: true });
    }
    function moderate(c) {
        $('lr-mod-t').textContent = c.name; $('lr-mod').querySelector('[value=delete]').hidden = !!c.gift;
        ask($('lr-mod'), function (action) {
            api(action, { id: c.id, user: c.uid }).then(function () { if (action === 'delete') remove(c.id); }).catch(fail);
        });
    }
    if ($('lr-end')) $('lr-end').addEventListener('click', function () {
        if (!window.confirm('Kết thúc buổi live này?')) return;
        api('end').then(function () { finish(''); }).catch(fail);
    });
    if ($('lr-flag')) $('lr-flag').addEventListener('click', function () {
        ask($('lr-report'), function (reason) { api('report', { reason: reason }).then(function (r) { fail(new Error(r.message)); }).catch(fail); });
    });

    // ---------- Bình luận, tim, quà ----------
    if ($('lr-form')) $('lr-form').addEventListener('submit', function (e) {
        e.preventDefault(); var input = $('lr-text'), text = input.value.trim(); if (!text) return;
        input.value = ''; feed.scrollTop = feed.scrollHeight;
        api('comment', { text: text }).then(function (r) { add(r.comment); }).catch(function (err) { if (!input.value) input.value = text; fail(err); });
    });
    var hearts = 0, heartTimer = null;
    if ($('lr-heart')) $('lr-heart').addEventListener('click', function () {
        hearts++;
        if (!heartTimer) heartTimer = setTimeout(function () { var n = hearts; hearts = 0; heartTimer = null; api('like', { n: n }).catch(fail); }, 1000);
    });
    if ($('lr-gifts')) {
        var pick = boot.gifts[0], qty = boot.quantities[0], panel = $('lr-gifts'), key = null;
        var hex = function () { return Array.from(crypto.getRandomValues(new Uint8Array(16)), function (b) { return b.toString(16).padStart(2, '0'); }).join(''); };
        var cost = function () { return Math.max(0, qty - pick.stock) * pick.price; };
        var radio = function (on, go) { var b = document.createElement('button'); b.type = 'button'; b.setAttribute('role', 'radio'); b.setAttribute('aria-checked', String(on)); b.addEventListener('click', go); return b; };
        var draw = function () {
            $('lr-coins').textContent = boot.user.coins === null ? '∞ xu' : money(boot.user.coins) + ' xu';
            $('lr-gifts-l').replaceChildren.apply($('lr-gifts-l'), boot.gifts.map(function (g) {
                var b = radio(g === pick, function () { pick = g; key = null; draw(); }), i = document.createElement('i'), s = document.createElement('small');
                i.textContent = g.icon; s.textContent = money(g.price) + ' xu' + (g.stock ? ' · có ' + money(g.stock) : ''); b.append(i, g.name, s); return b;
            }));
            $('lr-qty').replaceChildren.apply($('lr-qty'), boot.quantities.map(function (n) { var b = radio(n === qty, function () { qty = n; key = null; draw(); }); b.textContent = '×' + n; return b; }));
            $('lr-give').textContent = 'Tặng · ' + (cost() ? money(cost()) + ' xu' : 'từ kho');
        };
        var open = function (on) { panel.hidden = !on; $('lr-gift').setAttribute('aria-expanded', String(on)); if (on) draw(); };
        $('lr-gift').addEventListener('click', function () { open(panel.hidden); });
        $('lr-gifts-x').addEventListener('click', function () { open(false); $('lr-gift').focus(); });
        $('lr-give').addEventListener('click', function () {
            var b = this, g = pick, n = qty;
            if (cost() >= 500 && !window.confirm('Tặng ' + g.name + ' × ' + n + ' với ' + money(cost()) + ' xu?')) return;
            b.disabled = true; key = key || hex();   // gửi lại sau lỗi mạng dùng cùng khoá nên không tặng hai lần
            api('gift', { code: g.code, quantity: n, price: g.price, request_key: key }).then(function (r) {
                key = null; boot.user.coins = r.coins; g.stock = r.stock; add(r.comment); draw(); refreshTop();
            }).catch(function (e) { if (e.status) key = null; fail(e); }).then(function () { b.disabled = false; });
        });
    }
    poll();
})();
