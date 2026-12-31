/* Trang Hẹn hò: xin quyền vị trí, làm mới, ngừng chia sẻ và mở khung tìm kiếm thu gọn. */
(function () {
    'use strict';
    var near = document.getElementById('near-finder');
    var dialog = document.getElementById('near-dialog');
    if (!near || !dialog) return;

    var allow = document.getElementById('dating-location');
    var status = document.getElementById('dating-location-status');
    var panel = document.getElementById('near-panel');
    var searchButton = document.querySelector('[data-near-search]');
    var hasLocation = near.dataset.hasLocation === '1';
    var LATER_KEY = 'nearLocationLater', LATER_MS = 24 * 3600 * 1000;
    var target = null;      // địa chỉ sẽ mở sau khi có vị trí (khi bấm chọn bán kính)
    var onLater = null;     // việc làm tiếp nếu người dùng chọn "Để sau"

    /* ---------- Khung tìm kiếm thu gọn ---------- */

    var animation = null;
    function togglePanel(open) {
        var start = panel.hidden ? 0 : panel.getBoundingClientRect().height;
        if (animation) animation.cancel();
        searchButton.setAttribute('aria-expanded', String(open));
        panel.hidden = false;
        function done() { panel.hidden = !open; panel.style.overflow = ''; animation = null; }
        if (!panel.animate || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            done();
        } else {
            panel.style.overflow = 'hidden';
            animation = panel.animate([{height: start + 'px'}, {height: (open ? panel.scrollHeight : 0) + 'px'}],
                {duration: 260, easing: 'cubic-bezier(.25,.1,.25,1)'});
            animation.onfinish = done;
        }
        if (open) panel.scrollIntoView({block: 'nearest', behavior: 'smooth'});
    }

    /* ---------- Hộp thoại ---------- */

    var help = document.getElementById('near-help');
    var RETRY_KEY = 'nearLocationRetry';
    var ALLOW_TEXT = allow.querySelector('span').textContent;
    var blocked = false;

    function remember() { try { localStorage.setItem(LATER_KEY, String(Date.now())); } catch (error) { /* chế độ riêng tư */ } }
    function askedRecently() {
        try { return Date.now() - Number(localStorage.getItem(LATER_KEY) || 0) < LATER_MS; } catch (error) { return false; }
    }
    // iOS 15.3 trở xuống không có showModal/close của <dialog>
    function openDialog() {
        if (dialog.hasAttribute('open')) return;
        if (dialog.showModal) dialog.showModal();
        else { dialog.classList.add('is-plain'); dialog.setAttribute('open', ''); }
    }
    function closeDialog() {
        if (dialog.close) dialog.close();
        else dialog.removeAttribute('open');
    }
    function showState(message, steps) {
        blocked = !!steps;
        dialog.classList.toggle('is-blocked', blocked);
        status.textContent = message || '';
        help.hidden = !blocked;
        help.innerHTML = (steps || []).map(function (step) { return '<li>' + step + '</li>'; }).join('');
        allow.querySelector('span').textContent = message ? 'Thử lại' : ALLOW_TEXT;
    }
    function ask(options) {
        target = options && options.target || null;
        onLater = options && options.later || null;
        showState('');
        openDialog();
        document.getElementById('near-dialog-title').focus({preventScroll: true});
    }
    function later() {
        var next = onLater;
        remember();
        closeDialog();
        if (next) next();
    }
    dialog.querySelector('[data-near-later]').addEventListener('click', later);
    dialog.addEventListener('cancel', function (event) { event.preventDefault(); if (!allow.disabled) later(); });

    /* Các bước bật lại quyền vị trí, đúng với máy và trình duyệt đang dùng */
    function blockedHelp() {
        var agent = navigator.userAgent;
        var ios = /iPhone|iPad|iPod/.test(agent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
        if (/FBAN|FBAV|FB_IAB|Instagram|Zalo|Line\/|TikTok|musical_ly|BytedanceWebview/i.test(agent)) {
            return {message: 'Bạn đang mở trang bên trong một ứng dụng khác nên chưa lấy được vị trí.', steps: [
                'Bấm dấu <b>⋯</b> ở góc màn hình.',
                'Chọn <b>Mở bằng trình duyệt</b> (' + (ios ? 'Safari' : 'Chrome') + '), rồi bật vị trí tại đó.']};
        }
        if (ios && /CriOS/.test(agent)) {
            return {message: 'iPhone đang chặn vị trí của Chrome.', steps: [
                'Mở <b>Cài đặt</b> của iPhone, chọn <b>Chrome</b> → <b>Vị trí</b> → <b>Khi dùng ứng dụng</b>.',
                'Quay lại đây và bấm <b>Thử lại</b>.']};
        }
        if (ios) {
            var steps = ['Mở <b>Cài đặt</b> của iPhone → <b>Quyền riêng tư</b> → <b>Dịch vụ định vị</b> và bật lên.',
                'Cũng ở đó, chọn <b>Trang web Safari</b> → <b>Khi dùng ứng dụng</b>.'];
            if (!navigator.standalone) steps.push('Quay lại đây, bấm <b>aA</b> ở thanh địa chỉ → <b>Cài đặt trang web</b> → <b>Vị trí</b> → <b>Cho phép</b>.');
            steps.push('Bấm <b>Thử lại</b>.');
            return {message: 'iPhone đang chặn vị trí của trang này.', steps: steps};
        }
        return {message: 'Trình duyệt đang chặn vị trí của trang này.', steps: [
            (/Android/.test(agent) ? 'Bật <b>Vị trí</b> của điện thoại. Sau đó bấm' : 'Bấm') + ' biểu tượng bên trái địa chỉ trang → <b>Vị trí</b> → <b>Cho phép</b>.',
            'Bấm <b>Thử lại</b>.']};
    }

    /* ---------- Lấy và lưu vị trí ---------- */

    function send(values) {
        var body = new URLSearchParams(values);
        body.set('location_token', allow.dataset.token);
        body.set(allow.dataset.csrfName, allow.dataset.csrfValue);
        return fetch(allow.dataset.url, {method: 'POST', credentials: 'same-origin', body: body}).then(function (response) {
            if (!response.ok) throw new Error('save');
            return response.json();
        }).then(function (result) { if (!result.ok) throw new Error('save'); });
    }
    function reload(address) {
        // Khoảng cách đổi thì thứ tự đổi, nên luôn về trang đầu của danh sách
        var url = new URL(address || window.location.href, window.location.href);
        url.pathname = url.pathname.replace(/\/trang\/\d+\/?$/, '');
        url.hash = '';
        window.location.replace(url.toString());
    }
    function locate(fail) {
        var settled = false;
        function failOnce(message, steps) {
            if (settled) return;
            settled = true;
            fail(message, steps);
        }
        if (!navigator.geolocation || window.isSecureContext === false) {
            return failOnce('Trình duyệt này không hỗ trợ lấy vị trí. Bạn bấm “Để sau” để xem theo tỉnh thành nhé.');
        }
        // Trình duyệt bên trong một số ứng dụng không hỏi cũng không trả lời
        setTimeout(function () { failOnce('Chưa lấy được vị trí. Bạn thử lại hoặc mở trang bằng Safari, Chrome nhé.'); }, 30000);
        navigator.geolocation.getCurrentPosition(function (position) {
            settled = true;
            send({lat: position.coords.latitude, lng: position.coords.longitude}).then(function () { reload(target); })
                .catch(function () { fail('Chưa lưu được vị trí. Bạn hãy tải lại trang rồi thử lại.'); });
        }, function (error) {
            if (error.code !== 1) return failOnce('Chưa lấy được vị trí. Bạn kiểm tra GPS hoặc kết nối mạng rồi thử lại nhé.');
            var guide = blockedHelp();
            failOnce(guide.message, guide.steps);
        }, {enableHighAccuracy: false, timeout: 15000, maximumAge: 60000});
    }
    function request() {
        allow.disabled = true;
        showState('');
        allow.querySelector('span').textContent = 'Đang tìm người quanh bạn…';
        locate(function (message, steps) {
            allow.disabled = false;
            showState(message, steps);
        });
    }
    allow.addEventListener('click', function () {
        if (!blocked) return request();
        // Safari giữ nguyên câu trả lời "từ chối" tới khi tải lại trang, nên phải tải lại rồi mới hỏi tiếp
        try { sessionStorage.setItem(RETRY_KEY, target || '1'); } catch (error) { return request(); }
        window.location.reload();
    });

    /* ---------- Các nút trên trang ---------- */

    function notify(message) {
        if (window.appModal) window.appModal({type: 'error', title: 'Chưa thực hiện được', message: message});
    }
    if (searchButton) searchButton.addEventListener('click', function () {
        var open = searchButton.getAttribute('aria-expanded') !== 'true';
        if (open && !hasLocation) ask({later: function () { togglePanel(true); }});
        else togglePanel(open);
    });
    near.addEventListener('click', function (event) {
        var range = event.target.closest('[data-near-range]');
        if (range && range.dataset.nearRange !== '0' && !hasLocation && !event.ctrlKey && !event.metaKey && !event.shiftKey) {
            event.preventDefault();
            ask({target: range.href, later: function () { window.location.assign(range.href); }});
            return;
        }
        if (event.target.closest('[data-near-ask]')) return ask();

        var refresh = event.target.closest('[data-near-refresh]');
        if (refresh) {
            refresh.disabled = true;
            refresh.classList.add('is-busy');
            locate(function (message, steps) {
                refresh.disabled = false;
                refresh.classList.remove('is-busy');
                if (!steps) return notify(message);
                ask();
                showState(message, steps);
            });
            return;
        }
        var clear = event.target.closest('[data-near-clear]');
        if (clear) {
            clear.disabled = true;
            send({clear: '1'}).then(function () { remember(); reload(); }).catch(function () {
                clear.disabled = false;
                notify('Chưa xoá được vị trí. Bạn hãy tải lại trang rồi thử lại.');
            });
        }
    });

    // Quay lại bằng nút Back mà hộp thoại còn ở trạng thái chờ thì tải lại cho sạch
    window.addEventListener('pageshow', function (event) { if (event.persisted && allow.disabled) window.location.reload(); });

    // Vừa tải lại để thử lần nữa sau khi bật quyền
    var retry = null;
    try { retry = sessionStorage.getItem(RETRY_KEY); sessionStorage.removeItem(RETRY_KEY); } catch (error) { /* chế độ riêng tư */ }
    if (retry) {
        ask({target: retry === '1' ? null : retry});
        request();
    } else if (!hasLocation && !askedRecently()) {
        // Mới vào trang mà chưa có vị trí thì hỏi ngay; đã chọn "Để sau" thì 24 giờ sau mới hỏi lại.
        var other = document.querySelector('dialog[open]');
        if (other) other.addEventListener('close', function () { ask(); }, {once: true});
        else ask();
    }
}());
