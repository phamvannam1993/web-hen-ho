(function () {
    'use strict';
    var form = document.querySelector('[data-earnings-form]');
    if (!form) return;
    var toggle = form.querySelector('[name="charge_enabled"]');
    var status = form.querySelector('[data-earnings-status]');
    var saved = toggle.checked;
    toggle.addEventListener('change', function () {
        if (!window.fetch || !window.FormData) { form.submit(); return; }
        var body = new FormData(form);
        toggle.disabled = true;
        status.textContent = 'Đang lưu…';
        fetch(form.action, {
            method: 'POST', body: body, credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (response) {
            if (!response.ok) throw new Error('save');
            return response.json();
        }).then(function (data) {
            if (!data.ok || typeof data.enabled !== 'boolean') throw new Error('save');
            saved = data.enabled;
            toggle.checked = saved;
            status.textContent = '';
        }).catch(function () {
            toggle.checked = saved;
            status.textContent = 'Chưa lưu được. Vui lòng thử lại hoặc tải lại trang.';
        }).then(function () {
            toggle.disabled = false;
        });
    });
})();
