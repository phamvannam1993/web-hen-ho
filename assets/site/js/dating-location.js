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

    function remember() { try { localStorage.setItem(LATER_KEY, String(Date.now())); } catch (error) { /* chế độ riêng tư */ } }
    function askedRecently() {
        try { return Date.now() - Number(localStorage.getItem(LATER_KEY) || 0) < LATER_MS; } catch (error) { return false; }
    }
    function ask(options) {
        target = options && options.target || null;
        onLater = options && options.later || null;
        status.textContent = '';
        if (!dialog.open) dialog.showModal();
        document.getElementById('near-dialog-title').focus({preventScroll: true});
    }
    function later() {
        var next = onLater;
        remember();
        dialog.close();
        if (next) next();
    }
    dialog.querySelector('[data-near-later]').addEventListener('click', later);
    dialog.addEventListener('cancel', function (event) { event.preventDefault(); if (!allow.disabled) later(); });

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
        if (!navigator.geolocation || !window.isSecureContext) {
            return fail('Trình duyệt này không hỗ trợ lấy vị trí. Bạn vẫn có thể bấm “Để sau” để xem theo tỉnh thành.');
        }
        navigator.geolocation.getCurrentPosition(function (position) {
            send({lat: position.coords.latitude, lng: position.coords.longitude}).then(function () { reload(target); })
                .catch(function () { fail('Chưa lưu được vị trí. Bạn hãy tải lại trang rồi thử lại.'); });
        }, function (error) {
            fail(error.code === 1
                ? 'Trình duyệt đang chặn vị trí. Hãy mở cài đặt trang web cạnh thanh địa chỉ, cho phép Vị trí rồi thử lại.'
                : 'Chưa lấy được vị trí. Bạn kiểm tra GPS hoặc kết nối mạng rồi thử lại nhé.');
        }, {enableHighAccuracy: false, timeout: 15000, maximumAge: 60000});
    }
    allow.addEventListener('click', function () {
        var label = allow.querySelector('span');
        allow.disabled = true;
        label.textContent = 'Đang tìm người quanh bạn…';
        status.textContent = '';
        locate(function (message) {
            allow.disabled = false;
            label.textContent = 'Thử lại';
            status.textContent = message;
        });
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
            locate(function (message) {
                refresh.disabled = false;
                refresh.classList.remove('is-busy');
                notify(message);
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

    // Mới vào trang mà chưa có vị trí thì hỏi ngay; đã chọn "Để sau" thì 24 giờ sau mới hỏi lại.
    if (!hasLocation && !askedRecently()) {
        var other = document.querySelector('dialog[open]');
        if (other) other.addEventListener('close', function () { ask(); }, {once: true});
        else ask();
    }
}());
