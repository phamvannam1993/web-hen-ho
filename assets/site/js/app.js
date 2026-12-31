document.addEventListener('DOMContentLoaded', function () {
    var trigger = document.querySelector('.site-explore-trigger');
    var dialog = document.getElementById('site-explore');
    if (!trigger || !dialog) return;
    var nav = trigger.closest('.site-mobile-nav');

    trigger.addEventListener('click', function () {
        if (dialog.open) return;
        dialog.showModal();
        dialog.appendChild(nav);
        document.documentElement.classList.add('site-explore-open');
    });
    dialog.addEventListener('close', function () {
        dialog.parentNode.insertBefore(nav, dialog);
        document.documentElement.classList.remove('site-explore-open');
        trigger.focus();
    });
    window.addEventListener('pagehide', function () {
        if (dialog.open) dialog.close();
    });
});
/* Tương tác frontend: modal thông báo, lấy mã pass, hiện số điện thoại. */console.log('🔴 DEBUG: app.js đã được load - Phiên bản mới nhất!');
(function () {
    'use strict';

    document.addEventListener('click', function (event) {
        var trigger = event.target.closest('[data-vip-benefits]');
        if (!trigger) return;
        var dialog = document.getElementById('vip-benefits-dialog');
        if (!dialog) return;
        event.preventDefault();
        if (!dialog.open) dialog.showModal();
    });

    var scriptBase = document.currentScript && document.currentScript.getAttribute('data-base');
    var base = scriptBase || (document.querySelector('base') ? document.querySelector('base').href : '/');

    /* View profile photos and comment attachments in a shared dialog. */
    var commentImageViewer, imageReturnFocus;
    document.addEventListener('click', function (event) {
        var trigger = event.target.closest('[data-comment-image], [data-profile-image], [data-chat-image]');
        if (!trigger) { return; }
        var thumbnail = trigger.querySelector('img');
        if (!thumbnail && !trigger.getAttribute('href')) { return; }
        event.preventDefault();
        if (!commentImageViewer) {
            commentImageViewer = document.createElement('dialog');
            commentImageViewer.className = 'comment-image-viewer';
            commentImageViewer.setAttribute('aria-label', 'Xem ảnh lớn');
            var closeButton = document.createElement('button');
            closeButton.type = 'button';
            closeButton.className = 'comment-image-viewer-close';
            closeButton.setAttribute('aria-label', 'Đóng');
            closeButton.textContent = '×';
            closeButton.addEventListener('click', function () { commentImageViewer.close(); });
            commentImageViewer.appendChild(closeButton);
            commentImageViewer.appendChild(document.createElement('img'));
            commentImageViewer.addEventListener('click', function (e) {
                if (e.target !== commentImageViewer) { return; }
                var bounds = commentImageViewer.getBoundingClientRect();
                if (e.clientX < bounds.left || e.clientX > bounds.right ||
                    e.clientY < bounds.top || e.clientY > bounds.bottom) {
                    commentImageViewer.close();
                }
            });
            var previousOverflow;
            commentImageViewer.addEventListener('close', function () {
                document.body.style.overflow = previousOverflow;
                commentImageViewer.querySelector('img').removeAttribute('src');
                if (imageReturnFocus && imageReturnFocus.isConnected) imageReturnFocus.focus({preventScroll:true});
            });
            commentImageViewer.lockScroll = function () {
                previousOverflow = document.body.style.overflow;
                document.body.style.overflow = 'hidden';
            };
            document.body.appendChild(commentImageViewer);
        }
        var fullImage = commentImageViewer.querySelector('img');
        imageReturnFocus = trigger;
        fullImage.src = thumbnail ? (thumbnail.currentSrc || thumbnail.src) : trigger.href;
        fullImage.alt = thumbnail ? thumbnail.alt : 'Ảnh trong album';
        commentImageViewer.showModal();
        commentImageViewer.lockScroll();
    });

    /* ------------------------- Modal dùng chung ------------------------- */

    function ensureModal() {
        var el = document.getElementById('app-modal');
        if (el) { return el; }

        el = document.createElement('div');
        el.id = 'app-modal';
        el.className = 'modal-overlay';
        el.innerHTML =
            '<div class="modal-box" role="dialog" aria-modal="true">' +
                '<button class="modal-close" type="button" aria-label="Đóng">&times;</button>' +
                '<div class="modal-icon"></div>' +
                '<h3 class="modal-title"></h3>' +
                '<div class="modal-body"></div>' +
                '<div class="modal-actions"><button class="btn btn-primary modal-ok" type="button">Đã hiểu</button></div>' +
            '</div>';
        document.body.appendChild(el);

        function close() { el.classList.remove('open'); }
        el.querySelector('.modal-close').addEventListener('click', close);
        el.addEventListener('click', function (e) { if (e.target === el) { close(); } });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { close(); } });
        return el;
    }

    /**
     * showModal({title, message, type, code})           -> thông báo, một nút
     * showModal({..., onConfirm: fn, confirmText, danger}) -> hỏi xác nhận, hai nút
     */
    function showModal(opts) {
        var el = ensureModal();
        var type = opts.type || 'info';
        var icons = { success: '✓', error: '!', info: 'i' };

        el.querySelector('.modal-icon').textContent = icons[type] || 'i';
        el.querySelector('.modal-icon').className = 'modal-icon ' + type;
        el.querySelector('.modal-title').textContent = opts.title || '';

        var body = el.querySelector('.modal-body');
        body.textContent = '';
        var p = document.createElement('p');
        p.textContent = opts.message || '';
        body.appendChild(p);
        if (opts.code) {
            var codeBox = document.createElement('div');
            codeBox.className = 'modal-code';
            codeBox.textContent = opts.code;
            body.appendChild(codeBox);
        }

        // Dựng lại vùng nút để bỏ trình xử lý của lần mở trước
        var actions = el.querySelector('.modal-actions');
        actions.textContent = '';

        if (opts.actionUrl) {
            // Modal mời làm một việc cụ thể (xác thực email, thêm ảnh…): nút chính là link
            var later = document.createElement('button');
            later.type = 'button';
            later.className = 'btn btn-ghost';
            later.textContent = opts.laterText || 'Để sau';
            later.addEventListener('click', function () { el.classList.remove('open'); });

            var go = document.createElement('a');
            go.className = 'btn btn-primary';
            go.href = opts.actionUrl;
            go.textContent = opts.actionText || 'Tiếp tục';

            actions.appendChild(later);
            actions.appendChild(go);
        } else if (typeof opts.onConfirm === 'function') {
            var cancel = document.createElement(opts.secondaryUrl ? 'a' : 'button');
            if (opts.secondaryUrl) { cancel.href = opts.secondaryUrl; }
            else { cancel.type = 'button'; }
            cancel.className = 'btn btn-ghost';
            cancel.textContent = opts.secondaryText || 'Huỷ';
            cancel.addEventListener('click', function () { el.classList.remove('open'); });

            var ok = document.createElement('button');
            ok.type = 'button';
            ok.className = 'btn ' + (opts.danger ? 'btn-danger' : 'btn-primary');
            ok.textContent = opts.confirmText || 'Đồng ý';
            ok.addEventListener('click', function () {
                el.classList.remove('open');
                opts.onConfirm();
            });

            actions.appendChild(cancel);
            actions.appendChild(ok);
        } else {
            var close = document.createElement('button');
            close.type = 'button';
            close.className = 'btn btn-primary modal-ok';
            close.textContent = 'Đã hiểu';
            close.addEventListener('click', function () { el.classList.remove('open'); });
            actions.appendChild(close);
        }

        el.classList.add('open');
    }

    window.appModal = showModal;



    /**
     * Máy chủ trả về `need: 'verify'` (chưa xác thực email nên chưa thả tim /
     * nhắn tin được) hoặc `nudge` (vd. thích xong mà chưa có ảnh) thì hiện modal
     * có nút đi thẳng tới việc cần làm. Trả về true nếu đã xử lý.
     */
    function appNeed(res) {
        if (!res) { return false; }
        if (res.need === 'profile') {
            showModal({
                type: 'info', title: 'Hoàn thiện hồ sơ để thả tim',
                message: res.message, actionUrl: res.url, actionText: 'Cập nhật hồ sơ'
            });
            return true;
        }
        if (res.need === 'verify') {
            showModal({
                type: 'info', title: 'Xác thực email để tiếp tục',
                message: res.message, actionUrl: res.url, actionText: 'Xác thực email'
            });
            return true;
        }
        if (res.nudge) {
            showModal({
                type: 'info', title: res.nudge.title, message: res.nudge.message,
                actionUrl: res.nudge.url, actionText: res.nudge.action
            });
            return true;
        }
        return false;
    }
    window.appNeed = appNeed;

    /* Open the mobile search field before submitting a query. */
    (function () {
        var toggle = document.getElementById('header-search-toggle');
        var form = document.getElementById('header-search');
        if (!toggle || !form) { return; }
        function close() {
            form.classList.remove('is-open');
            toggle.setAttribute('aria-expanded', 'false');
        }
        var closeButton = form.querySelector('.header-search-close');
        if (closeButton) {
            closeButton.addEventListener('click', function () {
                close();
                toggle.focus();
            });
        }
        toggle.addEventListener('click', function () {
            var open = !form.classList.contains('is-open');
            form.classList.toggle('is-open', open);
            toggle.setAttribute('aria-expanded', String(open));
        });
        form.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                close();
                toggle.focus();
            }
        });
        window.addEventListener('resize', function () {
            if (window.innerWidth > 900) { close(); }
        });
    })();

    /* Hai nút dưới banner trang chủ mobile. */
    (function () {
        var actions = document.querySelector('.home-intro-banner-actions');
        if (!actions) { return; }
        actions.addEventListener('click', function (event) {
            if (!window.matchMedia('(max-width: 639px)').matches) { return; }
            if (event.target.closest('[data-home-open-chat]')) {
                var panel = document.getElementById('cw-panel');
                var bubble = document.getElementById('cw-bubble');
                if (panel && bubble && panel.hidden) { bubble.click(); }
            }
            if (event.target.closest('[data-home-open-search]')) {
                var form = document.getElementById('header-search');
                var toggle = document.getElementById('header-search-toggle');
                if (!form || !toggle) { return; }
                if (!form.classList.contains('is-open')) { toggle.click(); }
                form.scrollIntoView({ block: 'nearest' });
                var input = form.querySelector('input[type="search"]');
                if (input) { input.focus({ preventScroll: true }); }
            }
        });
    })();

    /* Nút có data-confirm: hỏi bằng modal thay cho hộp thoại của trình duyệt */
    document.addEventListener('click', function (e) {
        var trigger = e.target.closest('[data-confirm]');
        if (!trigger) { return; }

        e.preventDefault();
        showModal({
            type: 'error',
            title: 'Xác nhận',
            message: trigger.getAttribute('data-confirm'),
            danger: trigger.hasAttribute('data-confirm-danger'),
            confirmText: trigger.hasAttribute('data-confirm-danger') ? 'Xoá' : 'Đồng ý',
            onConfirm: function () {
                if (trigger.tagName === 'A') {
                    window.location.href = trigger.href;
                    return;
                }
                var form = trigger.form || trigger.closest('form');
                if (form) {
                    trigger.removeAttribute('data-confirm');
                    trigger.click();
                }
            }
        });
    });

    /* ------------------------- Menu mobile: ngăn kéo ------------------------- */

    (function () {
        var toggle  = document.getElementById('nav-toggle');
        var drawer  = document.getElementById('nav-drawer');
        var overlay = document.getElementById('nav-overlay');
        var closeBtn = document.getElementById('drawer-close');
        if (!toggle || !drawer || !overlay) { return; }

        var MOBILE = 900;   // khớp với ngưỡng @media trong CSS

        function isMobile() { return window.innerWidth <= MOBILE; }

        function openDrawer() {
            drawer.classList.add('open');
            toggle.classList.add('active');
            toggle.setAttribute('aria-expanded', 'true');
            overlay.hidden = false;
            // đợi một khung hình để hiệu ứng mờ dần chạy được
            requestAnimationFrame(function () { overlay.classList.add('show'); });
            document.body.classList.add('drawer-open');
            // nâng header lên trên các lớp nổi khác (bong bóng chat…)
            var hdr = document.querySelector('.site-header');
            if (hdr) { hdr.classList.add('drawer-active'); }
        }

        function closeDrawer() {
            drawer.classList.remove('open');
            toggle.classList.remove('active');
            toggle.setAttribute('aria-expanded', 'false');
            overlay.classList.remove('show');
            document.body.classList.remove('drawer-open');
            var hdrOff = document.querySelector('.site-header');
            if (hdrOff) { hdrOff.classList.remove('drawer-active'); }
            // ẩn hẳn sau khi hiệu ứng kết thúc để không chắn thao tác
            setTimeout(function () {
                if (!drawer.classList.contains('open')) { overlay.hidden = true; }
            }, 280);
            // thu gọn mọi danh mục con đang mở
            document.querySelectorAll('.has-mega.open').forEach(function (li) {
                li.classList.remove('open');
            });
        }

        toggle.addEventListener('click', function () {
            if (drawer.classList.contains('open')) { closeDrawer(); } else { openDrawer(); }
        });

        overlay.addEventListener('click', closeDrawer);
        // Chạm ngoài panel cũng đóng, kể cả vùng header nằm trên lớp phủ.
        document.addEventListener('click', function (e) {
            if (!isMobile() || !drawer.classList.contains('open') ||
                drawer.contains(e.target) || toggle.contains(e.target)) { return; }
            e.preventDefault();
            e.stopPropagation();
            closeDrawer();
        }, true);
        if (closeBtn) { closeBtn.addEventListener('click', closeDrawer); }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && drawer.classList.contains('open')) { closeDrawer(); }
        });

        // Bấm vào một mục menu thường thì đóng ngăn kéo rồi mới chuyển trang
        drawer.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                if (isMobile() && !link.parentNode.classList.contains('has-mega')) {
                    closeDrawer();
                }
            });
        });

        // Mục có danh mục con: bấm để xổ ra thay vì chuyển trang ngay
        document.querySelectorAll('.has-mega > a').forEach(function (link) {
            link.addEventListener('click', function (e) {
                if (!isMobile()) { return; }
                e.preventDefault();
                var li = link.parentNode;
                // mở mục này thì đóng các mục khác cho gọn
                document.querySelectorAll('.has-mega.open').forEach(function (other) {
                    if (other !== li) { other.classList.remove('open'); }
                });
                li.classList.toggle('open');
            });
        });

        // Xoay ngang hoặc phóng to cửa sổ qua ngưỡng desktop thì trả về trạng thái thường
        var resizeTimer;
        window.addEventListener('resize', function () {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(function () {
                if (!isMobile() && drawer.classList.contains('open')) { closeDrawer(); }
            }, 150);
        });
    })();

    /* ------------------------- Menu tài khoản (máy tính) ------------------------- */

    (function () {
        var wrap = document.getElementById('hd-acc');
        if (!wrap) { return; }   // khách chưa đăng nhập
        var toggle = document.getElementById('acc-toggle');
        var panel  = document.getElementById('acc-panel');
        var header = wrap.closest('.site-header');

        function setOpen(open) {
            panel.hidden = !open;
            if (header) { header.classList.toggle('account-open', open); }
            wrap.classList.toggle('is-open', open);
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        }

        toggle.addEventListener('click', function () { setOpen(panel.hidden); });
        // Bắt ở pha capture vì nút chuông tự chặn sự kiện click nổi lên:
        // bấm chuông thì menu này vẫn phải đóng.
        document.addEventListener('click', function (e) {
            if (!panel.hidden && !wrap.contains(e.target)) { setOpen(false); }
        }, true);
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !panel.hidden) { setOpen(false); toggle.focus(); }
        });
        // Dùng phím Tab đi ra khỏi menu thì đóng lại
        wrap.addEventListener('focusout', function (e) {
            if (e.relatedTarget && !wrap.contains(e.relatedTarget)) { setOpen(false); }
        });
    })();

    /* ------------------------- Xem trước ảnh khi chọn file ------------------------- */

    document.querySelectorAll('input[type=file][accept*="image"]').forEach(function (input) {
        // Nút đính kèm của khung chat là một nhãn tròn nhỏ, nhét khung xem
        // trước vào trong đó thì ảnh tràn ra ngoài. Những ô đánh dấu
        // data-no-preview thì bỏ qua hẳn.

        if (input.hasAttribute('data-no-preview') || input.hasAttribute('data-cg-file')) { return; }

        // ảnh đại diện có sẵn thẻ img cạnh bên thì cập nhật trực tiếp thẻ đó
        var target = input.getAttribute('data-preview')
            ? document.querySelector(input.getAttribute('data-preview'))
            : (input.closest('.profile-avatar') ? input.closest('.profile-avatar').querySelector('img') : null);

        // với các input còn lại, tạo khung xem trước ngay dưới ô chọn file
        var box = null;
        if (!target) {
            box = document.createElement('div');
            box.className = 'file-preview';

            // input đính kèm ảnh của bình luận nằm ẩn trong nhãn -> đặt khung preview
            // ngay dưới thanh công cụ để không phá bố cục
            var bar = input.closest('.comment-bar');
            if (bar) {
                bar.parentNode.insertBefore(box, bar.nextSibling);
            } else {
                input.parentNode.insertBefore(box, input.nextSibling);
            }
        }

        input.addEventListener('change', function () {
            var files = Array.prototype.slice.call(input.files || []);
            if (box) { box.innerHTML = ''; }
            if (!files.length) { return; }

            files.forEach(function (file, i) {
                if (!/^image\//.test(file.type)) { return; }
                var url = URL.createObjectURL(file);

                if (target && i === 0) {
                    target.src = url;
                    return;
                }
                if (box) {
                    var img = document.createElement('img');
                    img.src = url;
                    img.alt = file.name;
                    img.onload = function () { URL.revokeObjectURL(url); };
                    box.appendChild(img);
                }
            });
        });
    });

    /* ------------------------- Gọi API ------------------------- */

    var interestCount = document.querySelector('[data-interest-count]');
    var accountTotalCount = document.querySelector('[data-account-total-count]');
    var accountMessageCount = document.querySelector('[data-account-menu-count="msg"]');
    var interestRefreshBusy = false, interestRefreshPending = false, interestRefreshTimer;
    function applyAccountCounts(res) {
        var interest = Number(res.interest === undefined ? res.count : res.interest) || 0;
        document.querySelectorAll('[data-interest-tab-count]').forEach(function (badge) {
            var count = Number((res.interest_tabs || {})[badge.dataset.interestTabCount]) || 0;
            badge.hidden = count <= 0;
            badge.textContent = (count > 99 ? '99+' : count) + ' mới';
            badge.setAttribute('aria-label', count + ' mục mới chưa xem');
            badge.title = count + ' mục mới chưa xem';
            badge.closest('[data-tab]').classList.toggle('has-unread', count > 0);
        });
        document.querySelectorAll('[data-account-menu-count]').forEach(function (badge) {
            var count = Number(res[badge.dataset.accountMenuCount]) || 0;
            badge.hidden = count <= 0;
            badge.textContent = count > 99 ? '99+' : count;
            if (badge.dataset.accountMenuCount === 'interest') {
                badge.setAttribute('aria-label', count + ' mục quan tâm chưa xem');
            } else if (badge.dataset.accountMenuCount === 'msg') {
                badge.setAttribute('aria-label', count + ' tin nhắn chưa đọc');
            }
        });
        if (res.mission !== undefined) {
            document.querySelectorAll('[data-mission-dot]').forEach(function (dot) { dot.hidden = !Number(res.mission); });
        }
        if (interestCount) {
            interestCount.hidden = interest <= 0;
            interestCount.textContent = interest > 99 ? '99+' : interest;
            interestCount.setAttribute('aria-label', interest + ' mục quan tâm chưa xem');
        }
        if (accountTotalCount) {
            var total = Number(res.total) || 0;
            // Có hai chỗ: nút tròn trên máy tính và nút trong ngăn kéo điện thoại
            document.querySelectorAll('[data-account-total-count]').forEach(function (badge) {
                badge.hidden = total <= 0;
                badge.textContent = total > 99 ? '99+' : total;
                badge.setAttribute('aria-label', total + ' thông báo trong tài khoản');
            });
        }
    }
    function refreshInterestCount() {
        if (!interestCount && !accountTotalCount && !accountMessageCount && !document.querySelector('[data-mission-dot]')) return;
        if (interestRefreshBusy) { interestRefreshPending = true; return; }
        clearTimeout(interestRefreshTimer);
        interestRefreshTimer = setTimeout(function () {
            interestRefreshBusy = true;
            fetch(base + 'ajax/so-quan-tam', {credentials: 'same-origin', cache: 'no-store'})
                .then(function (response) { return response.json(); })
                .then(function (res) {
                    if (!res.ok) return;
                    applyAccountCounts(res);
                }).catch(function () {}).finally(function () {
                    interestRefreshBusy = false;
                    if (interestRefreshPending) { interestRefreshPending = false; refreshInterestCount(); }
                });
        }, 250);
    }

    document.addEventListener('account-counts-changed', refreshInterestCount);
    window.addEventListener('focus', refreshInterestCount);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) refreshInterestCount(); });
    document.addEventListener('DOMContentLoaded', function () {
        if (!window.Realtime) return;
        ['chat.message', 'chat.seen', 'chat.deleted', 'room.message'].forEach(function (type) {
            window.Realtime.on(type, refreshInterestCount);
        });
    });
    if (interestCount || accountTotalCount || accountMessageCount) {
        setInterval(function () { if (!document.hidden) refreshInterestCount(); }, 12000);
    }

    function post(url, data) {
        return fetch(url, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: new URLSearchParams(data || {})
        }).then(function (r) { return r.json(); }).then(function (res) {
            if (res && res.ok && res.account_counts) applyAccountCounts(res.account_counts);
            else if (res && res.ok && (typeof res.liked === 'boolean' || res.matched)) refreshInterestCount();
            if (res && res.ok && (res.liked || res.matched)) {
                document.dispatchEvent(new CustomEvent('dating-contact-added'));
            }
            // Hiện SAU trình xử lý riêng của từng nút (chúng có thể mở modal lỗi chung),
            // để lời mời xác thực / thêm ảnh luôn là thứ người dùng thấy cuối cùng.
            if (res && (res.need === 'verify' || res.need === 'profile' || res.nudge)) {
                setTimeout(function () { appNeed(res); }, 0);
            }
            return res;
        });
    }

    /* --- Thích thành viên --- */
    document.querySelectorAll('[data-like-user]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            post(base + 'ajax/like', { type: 'user', id: btn.getAttribute('data-like-user') })
                .then(function (res) {
                    if (!res.ok) {
                        return showModal({ type: 'error', title: 'Không thực hiện được', message: res.message });
                    }
                    var lbl = btn.querySelector('.js-like-text');
                    var likeText = res.liked ? 'Đã thích' : (btn.getAttribute('data-like-label') || 'Thích');
                    if (lbl) { lbl.textContent = likeText; }
                    else { btn.textContent = likeText; }
                    btn.classList.toggle('is-liked', !!res.liked);
                    // Thích / bỏ thích không cần báo gì thêm, trạng thái nút đã đủ rõ.
                    // Riêng ghép đôi thì vẫn báo vì đó là việc đáng chú ý.
                    if (res.matched) {
                        showModal({
                            type: 'success', title: 'Ghép đôi thành công!',
                            message: 'Hai bạn đã thích nhau. Vào mục Tin nhắn để bắt đầu trò chuyện.'
                        });
                    }
                });
        });
    });

    /* --- Gợi ý hôm nay: đếm ngược và hai nút trả lời --- */
    (function () {
        var wrap = document.querySelector('[data-daily]');
        if (!wrap) { return; }

        /* Đếm ngược tới lúc hết hạn, cập nhật mỗi phút */
        var het = parseInt(wrap.getAttribute('data-expires'), 10) * 1000;
        var serverNow = parseInt(wrap.getAttribute('data-server-now'), 10) * 1000;
        var clockOffset = (serverNow || Date.now()) - Date.now();
        var resetOnExpiry = het > (serverNow || Date.now());
        var oDem = document.getElementById('dm-countdown');

        function veDem() {
            var con = het - (Date.now() + clockOffset);
            if (con <= 0) {
                if (resetOnExpiry) { window.location.reload(); }
                else if (oDem) { oDem.textContent = 'Đã hết hạn'; }
                return;
            }
            var gio  = Math.floor(con / 3600000);
            var phut = Math.floor(con % 3600000 / 60000);
            if (oDem) { oDem.textContent = 'Còn ' + gio + 'h ' + phut + 'p'; }
            setTimeout(veDem, Math.min(60000, con));
        }
        veDem();

        /* Thả tim / Bỏ qua */
        var oNut = document.getElementById('dm-actions');
        if (!oNut) { return; }

        oNut.addEventListener('click', function (e) {
            var btn = e.target.closest('[data-daily-act]');
            if (!btn || btn.disabled) { return; }

            var act = btn.getAttribute('data-daily-act');
            oNut.querySelectorAll('button').forEach(function (b) { b.disabled = true; });

            post(base + 'ajax/goi-y-hom-nay', {
                id: wrap.getAttribute('data-daily'), action: act
            }).then(function (res) {
                if (!res.ok) {
                    oNut.querySelectorAll('button').forEach(function (b) { b.disabled = false; });
                    return showModal({ type: 'error', title: 'Không thực hiện được', message: res.message });
                }

                // Thay cụm nút bằng dòng trạng thái, không phải tải lại trang
                oNut.textContent = '';
                var p = document.createElement('p');
                p.className = 'dm-state' + (res.matched ? ' is-ok' : '');
                p.textContent = act === 'skip'
                    ? 'Đã bỏ qua — hẹn bạn ở lượt gợi ý tiếp theo.'
                    : (res.matched ? 'Đã ghép đôi!' : 'Đã thả tim — đang chờ người ấy trả lời.');
                oNut.appendChild(p);

                if (res.matched) {
                    var a = document.createElement('a');
                    a.className = 'btn-hm btn-hm-solid';
                    a.href = base + 'messenger';
                    a.textContent = 'Nhắn tin ngay';
                    oNut.appendChild(a);

                    showModal({
                        type: 'success', title: 'Ghép đôi thành công!',
                        message: 'Hai bạn đã thích nhau. Vào mục Tin nhắn để bắt đầu trò chuyện.'
                    });
                }
                if (oDem) { oDem.remove(); }
            }).catch(function () {
                oNut.querySelectorAll('button').forEach(function (b) { b.disabled = false; });
                showModal({
                    type: 'error', title: 'Không thực hiện được',
                    message: 'Không gửi được phản hồi. Vui lòng thử lại.'
                });
            });
        });
    })();

    /* --- Trả lời lượt thích: Thích lại (ghép đôi) hoặc Bỏ qua --- */
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-like-reply]');
        if (!btn) { return; }

        var action = btn.getAttribute('data-like-reply');
        var id     = btn.getAttribute('data-user');
        var box    = btn.closest('[data-like-request], .liker');
        var nutBam = box ? box.querySelectorAll('button') : [btn];

        nutBam.forEach(function (b) { b.disabled = true; });

        post(base + 'ajax/tra-loi-thich', { id: id, action: action }).then(function (res) {
            if (!res.ok) {
                nutBam.forEach(function (b) { b.disabled = false; });
                return showModal({ type: 'error', title: 'Không thực hiện được', message: res.message });
            }

            // Đã trả lời rồi thì bỏ thẻ khỏi danh sách đang chờ
            if (box) {
                box.classList.add('card-gone');
                setTimeout(function () { box.remove(); }, 280);
            }

            if (res.matched) {
                showModal({
                    type: 'success', title: 'Ghép đôi thành công!',
                    message: 'Hai bạn đã thích nhau. Vào mục Tin nhắn để bắt đầu trò chuyện.'
                });
            }
        });
    });

    /* --- Trang Khám phá: chồng thẻ vuốt --- */
    var stage = document.getElementById('sw-stage');
    var deck  = document.getElementById('sw-deck');

    if (stage) {
        var laKhach = stage.getAttribute('data-guest') === '1';

        /* Bộ lọc nhanh */
        var hopLoc = document.getElementById('sw-filter');
        function moLoc()  { if (hopLoc) { hopLoc.hidden = false; } }
        function dongLoc() { if (hopLoc) { hopLoc.hidden = true; } }
        var nutLoc = document.getElementById('sw-filter-btn');
        if (nutLoc) { nutLoc.addEventListener('click', moLoc); }
        var nutLoc2 = document.getElementById('sw-open-filter');
        if (nutLoc2) { nutLoc2.addEventListener('click', moLoc); }
        if (hopLoc) {
            hopLoc.addEventListener('click', function (e) {
                if (e.target === hopLoc || e.target.closest('[data-close-filter]')) { dongLoc(); }
            });
        }

        /* Hộp chúc mừng ghép đôi */
        var hopMatch = document.getElementById('sw-match');
        if (hopMatch) {
            hopMatch.addEventListener('click', function (e) {
                if (e.target.closest('[data-close-match]')) { hopMatch.hidden = true; }
            });
        }
        function khoeMatch(res) {
            if (!hopMatch || !res.partner) { return; }
            document.getElementById('sw-match-me').src  = res.me_avatar || '';
            document.getElementById('sw-match-you').src = res.partner.avatar || '';
            document.getElementById('sw-match-name').textContent = res.partner.name || '';
            hopMatch.hidden = false;
        }

        /* Xé đôi thẻ khi bỏ qua: dựng hai nửa từ chính ảnh của thẻ đó */
        function xeThe(card) {
            var img = card.querySelector('.sw-photo img');
            if (!img) { return; }
            var r = card.getBoundingClientRect();

            var lop = document.createElement('div');
            lop.className = 'sw-tear';
            lop.style.left   = r.left + 'px';
            lop.style.top    = r.top + 'px';
            lop.style.width  = r.width + 'px';
            lop.style.height = r.height + 'px';
            lop.innerHTML = '<div class="sw-tear-half tren"></div><div class="sw-tear-half duoi"></div>';

            var nen = 'url("' + img.currentSrc + '")';
            lop.querySelectorAll('.sw-tear-half').forEach(function (n) { n.style.backgroundImage = nen; });

            document.body.appendChild(lop);
            setTimeout(function () { lop.remove(); }, 700);
        }

        /* Trái tim bung ra giữa màn hình khi bấm thích */
        function timBung() {
            var el = document.createElement('div');
            el.className = 'sw-burst';
            el.innerHTML = '<svg viewBox="0 0 24 24"><path d="M12 20.5s-7-4.3-7-9.1A4.4 4.4 0 0 1 12 8a4.4 4.4 0 0 1 7 3.4c0 4.8-7 9.1-7 9.1z"/></svg>';
            var r = deck ? deck.getBoundingClientRect() : { left: 0, top: 0, width: window.innerWidth, height: window.innerHeight };
            el.style.left = (r.left + r.width / 2 - 21) + 'px';
            el.style.top  = (r.top + r.height / 2 - 21) + 'px';
            document.body.appendChild(el);
            setTimeout(function () { el.remove(); }, 900);
        }

        /* Khách bấm thích: mời đăng nhập thay vì gọi máy chủ */
        function moiDangNhap() {
            showModal({
                type: 'info',
                title: 'Cần đăng nhập',
                message: 'Đăng nhập hoặc tạo tài khoản để gửi lượt thích và nhắn tin.',
                confirmText: 'Đăng nhập',
                secondaryText: 'Đăng ký',
                secondaryUrl: stage.getAttribute('data-register'),
                onConfirm: function () { window.location.href = stage.getAttribute('data-login'); }
            });
        }

        if (deck) {

            var dangBan = false;

            var demEl    = document.getElementById('sw-count');
            var trongEl  = document.getElementById('sw-empty');
            var dieuKhien = document.getElementById('sw-controls');

            var lastControlScroll = deck.scrollTop;
            deck.addEventListener('scroll', function () {
                if (!dieuKhien) { return; }
                var top = Math.max(0, Math.min(deck.scrollTop, deck.scrollHeight - deck.clientHeight));
                var delta = top - lastControlScroll;
                if (top > 4 && Math.abs(delta) < 4) { return; }
                var hide = top > 4 && delta > 0;
                dieuKhien.classList.toggle('is-scroll-hidden', hide);
                dieuKhien.inert = hide;
                lastControlScroll = top;
            }, { passive: true });

            /* Thẻ đang xem là thẻ nằm ngay giữa khung cuộn */
            var NGUONG = 110;   // kéo ngang quá bao nhiêu điểm ảnh thì tính là đã chọn
            var keo = null;

            /* Chỉ hiện một hồ sơ, nên hồ sơ đang xem luôn là thẻ đầu tiên */
            function theTrenCung() { return deck.querySelector('.sw-card'); }

            /* Đặt thẻ theo lực kéo ngang, kèm hai con dấu hiện dần */
            function datViTri(card, dx) {
                card.style.transform = 'translate(' + dx + 'px, 0) rotate(' + (dx / 20) + 'deg)';
                var muc  = Math.min(Math.abs(dx) / NGUONG, 1);
                var like = card.querySelector('.sw-stamp-like');
                var nope = card.querySelector('.sw-stamp-nope');
                if (like) { like.style.opacity = dx > 0 ? muc : 0; }
                if (nope) { nope.style.opacity = dx < 0 ? muc : 0; }
            }

            /* Thả tay giữa chừng thì thẻ bật về chỗ cũ */
            function traVe(card) {
                card.classList.remove('is-dragging');
                card.classList.add('is-animating');
                card.style.transform = '';
                var like = card.querySelector('.sw-stamp-like');
                var nope = card.querySelector('.sw-stamp-nope');
                if (like) { like.style.opacity = 0; }
                if (nope) { nope.style.opacity = 0; }
                setTimeout(function () { card.classList.remove('is-animating'); }, 340);
            }

            /* Xong một người thì cuộn về đầu để xem người kế từ trên xuống */
            function veTheKeTiep() { deck.scrollTop = 0; }

            function doiDem(delta) {
                if (!demEl) { return; }
                var n = parseInt(demEl.textContent.replace(/\D/g, ''), 10) || 0;
                demEl.textContent = Math.max(0, n + delta).toLocaleString('vi-VN');
            }

            function kiemTraHet() {
                if (deck.querySelector('.sw-card')) { return; }
                if (trongEl)   { trongEl.hidden = false; }
                if (dieuKhien) { dieuKhien.hidden = true; }
                deck.hidden = true;
            }

            function chon(card, huong) {
                if (!card || dangBan) { return; }
                if (laKhach) { return moiDangNhap(); }
                dangBan = true;

                var id = card.getAttribute('data-user');
                var xa = (huong === 'right' ? 1 : -1) * (window.innerWidth + 340);

                if (huong === 'right') {
                    timBung();
                    card.classList.remove('is-dragging');
                    card.classList.add('is-animating', 'is-gone');
                    card.style.transform = 'translate(' + xa + 'px,-40px) rotate(' + (xa / 26) + 'deg)';
                } else {
                    // Bỏ qua: thẻ biến mất ngay, thay bằng hai nửa bị xé trượt đi
                    xeThe(card);
                    card.style.visibility = 'hidden';
                }

                var url = base + (huong === 'right' ? 'swipe-match/thich/' : 'swipe-match/bo-qua/') + id;
                post(url, {}).then(function (res) {
                    if (!res.ok) {
                        dangBan = false;
                        card.classList.remove('is-gone');
                        card.style.visibility = '';
                        traVe(card);
                        if (res.need_login) { return moiDangNhap(); }
                        return showModal({ type: 'error', title: 'Không thực hiện được', message: res.message });
                    }
                    if (res.matched) { khoeMatch(res); }
                }).catch(function () {});

                setTimeout(function () {
                    card.remove();
                    deck.scrollTop = 0;
                    doiDem(-1);
                    dangBan = false;
                    kiemTraHet();
                }, huong === 'right' ? 340 : 200);
            }


            /* ---- Nút mũi tên: cuộn tới phần chi tiết và ngược lại ---- */
            deck.addEventListener('click', function (e) {
                var card = e.target.closest('.sw-card');
                if (!card) { return; }

                if (e.target.closest('[data-scroll-more]')) {
                    deck.scrollTop = card.querySelector('.sw-photo').offsetHeight;
                } else if (e.target.closest('[data-close-detail]')) {
                    deck.scrollTop = 0;
                }
            });

            /* ---- Vuốt ngang để thích / bỏ qua ---- */
            deck.addEventListener('pointerdown', function (e) {
                if (e.target.closest('a, button, .sw-album, .sw-detail')) { return; }
                var card = theTrenCung();
                if (!card || dangBan) { return; }
                keo = { card: card, x0: e.clientX, y0: e.clientY, id: e.pointerId, ngang: null };
            });

            deck.addEventListener('pointermove', function (e) {
                if (!keo || e.pointerId !== keo.id) { return; }
                var dx = e.clientX - keo.x0, dy = e.clientY - keo.y0;

                // Quyết định một lần: kéo ngang là chọn, kéo dọc là cuộn xem thông tin
                if (keo.ngang === null) {
                    if (Math.abs(dx) < 8 && Math.abs(dy) < 8) { return; }
                    keo.ngang = Math.abs(dx) > Math.abs(dy);
                    if (keo.ngang) {
                        keo.card.classList.add('is-dragging');
                        keo.card.setPointerCapture(e.pointerId);
                    } else {
                        keo = null;   // nhường cho cuộn dọc
                        return;
                    }
                }
                datViTri(keo.card, dx);
            });

            function thaTay(e) {
                if (!keo || (e && e.pointerId !== keo.id)) { return; }
                var card = keo.card, ngang = keo.ngang;
                var dx = e ? e.clientX - keo.x0 : 0;
                keo = null;
                if (!ngang) { return; }
                if (dx > NGUONG)       { chon(card, 'right'); }
                else if (dx < -NGUONG) { chon(card, 'left'); }
                else                   { traVe(card); }
            }
            deck.addEventListener('pointerup', thaTay);
            deck.addEventListener('pointercancel', thaTay);

            /* ---- Nút điều khiển ---- */
            if (dieuKhien) {
                dieuKhien.addEventListener('click', function (e) {
                    var btn = e.target.closest('[data-swipe]');
                    if (!btn) { return; }
                    var huong = btn.getAttribute('data-swipe');
                    var card  = theTrenCung();

                    if (huong === 'info') {
                        if (!card) { return; }
                        var anh = card.querySelector('.sw-photo');
                        deck.scrollTop = deck.scrollTop > 10 ? 0 : anh.offsetHeight;
                        return;
                    }

                    if (huong === 'undo') {
                        if (laKhach) { return moiDangNhap(); }
                        post(base + 'swipe-match/xem-lai', {}).then(function (res) {
                            if (!res.ok) {
                                return showModal({ type: 'info', title: 'Chưa có gì để xem lại', message: res.message });
                            }
                            deck.hidden = false;
                            if (trongEl)   { trongEl.hidden = true; }
                            if (dieuKhien) { dieuKhien.hidden = false; }
                            deck.insertAdjacentHTML('afterbegin', res.html);
                            deck.scrollTop = 0;
                            doiDem(1);
                        });
                        return;
                    }

                    chon(card, huong);
                });
            }

            /* ---- Phím tắt ---- */
            document.addEventListener('keydown', function (e) {
                if (e.target.matches('input, textarea, select')) { return; }
                if (hopMatch && !hopMatch.hidden) { return; }
                var card = theTrenCung();
                if (e.key === 'ArrowRight') { chon(card, 'right'); }
                if (e.key === 'ArrowLeft')  { chon(card, 'left'); }
                if (e.key === 'ArrowUp' && card) {
                    e.preventDefault();
                    deck.scrollTop = card.querySelector('.sw-photo').offsetHeight;
                }
                if (e.key === 'ArrowDown' && card) {
                    e.preventDefault();
                    if (deck.scrollTop > 10) { deck.scrollTop = 0; }
                    else { chon(card, 'left'); }
                }
            });

            kiemTraHet();
        }
    }

    var suggestionQueue = Promise.resolve();
    function replaceAccountSuggestion(id) {
        var lists = document.querySelectorAll('[data-account-suggestions]');
        lists.forEach(function (list) {
            list.querySelectorAll('[data-user="' + id + '"]').forEach(function (card) {
                card.classList.add('card-gone');
                card.querySelectorAll('button').forEach(function (button) { button.disabled = true; });
            });
        });
        var fade = new Promise(function (resolve) { setTimeout(resolve, 280); });
        suggestionQueue = suggestionQueue.then(function () {
            var excluded = new Set();
            lists.forEach(function (list) {
                list.querySelectorAll('[data-user]').forEach(function (card) { excluded.add(card.dataset.user); });
            });
            var data = {};
            if (document.querySelector('[data-account-suggestions="home"]')) data.layout = 'home';
            Array.from(excluded).forEach(function (value, index) { data['exclude[' + index + ']'] = value; });
            return Promise.all([fade, post(base + 'ajax/goi-y-tai-khoan', data)])
                .then(function (results) {
                    var res = results[1];
                    if (!res.ok) throw new Error('suggestions');
                    lists.forEach(function (list) {
                        var old = list.querySelector('[data-user="' + id + '"]');
                        if (!old) return;
                        var html = res[list.dataset.accountSuggestions];
                        if (html) {
                            var template = document.createElement('template');
                            template.innerHTML = html.trim();
                            var replacement = template.content.firstElementChild;
                            replacement.classList.add('card-gone');
                            old.replaceWith(replacement);
                            requestAnimationFrame(function () {
                                requestAnimationFrame(function () { replacement.classList.remove('card-gone'); });
                            });
                        } else {
                            old.remove();
                            if (!list.querySelector('[data-user]')) {
                                list.innerHTML = '<p class="tk-card__d">Bạn đã xem hết gợi ý phù hợp. Hãy cập nhật tiêu chí để tìm thêm người mới.</p>';
                            }
                        }
                    });
                }).catch(function () {
                    lists.forEach(function (list) {
                        var old = list.querySelector('[data-user="' + id + '"]');
                        if (old) old.remove();
                    });
                    showModal({type: 'info', title: 'Đã lưu lượt thích', message: 'Chưa tải được gợi ý mới. Hãy tải lại trang để xem tiếp.'});
                });
        });
    }

    /* --- Thẻ hồ sơ: nút Bỏ qua / Thích (trang chủ, tìm kiếm, khu vực) --- */
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-card-action]');
        if (!btn) { return; }

        // Thẻ hồ sơ (.pcard) và dòng gợi ý ở trang chủ (.hm-sug) dùng chung bộ nút
        var card = btn.closest('[data-user]');
        if (!card) { return; }
        var id = card.getAttribute('data-user');
        var action = btn.getAttribute('data-card-action');
        e.preventDefault();
        btn.disabled = true;

        var url = action === 'like'
            ? base + 'swipe-match/thich/' + id
            : base + 'swipe-match/bo-qua/' + id;

        post(url, {}).then(function (res) {
            if (!res.ok) {
                btn.disabled = false;
                return showModal({ type: 'error', title: 'Không thực hiện được', message: res.message });
            }

            if (card.closest('[data-account-suggestions]') && (res.liked || action === 'pass')) {
                replaceAccountSuggestion(id);
                return;
            }

            if (action === 'pass' || (res.liked && card.closest('.dating-page, .confide-page, .members-page, .hm-sugs, .member-grid'))) {
                // Hồ sơ đã thích hoặc bỏ qua được ẩn khỏi danh sách duyệt.
                card.classList.add('card-gone');
                setTimeout(function () { card.remove(); }, 280);
                return;
            }

            var lbl = btn.querySelector('.js-like-text');
            if (lbl) {
                // Trang chủ dùng chữ "Thả tim", các trang khác dùng "Thích"
                lbl.textContent = res.liked
                    ? 'Đã thích'
                    : (btn.getAttribute('data-like-label') || 'Thích');
            }
            btn.classList.toggle('is-liked', !!res.liked);
            btn.disabled = false;
            if (res.matched) {
                showModal({
                    type: 'success', title: 'Ghép đôi thành công!',
                    message: 'Hai bạn đã thích nhau. Vào mục Tin nhắn để bắt đầu trò chuyện.'
                });
            }
        }).catch(function () {
            btn.disabled = false;
            showModal({type: 'error', title: 'Chưa thực hiện được', message: 'Không thể kết nối. Bạn thử lại nhé.'});
        });
    });

    /* --- Nút chọn dạng viên thuốc (sở thích, lối sống): bật/tắt trạng thái --- */
    document.querySelectorAll('.pick input').forEach(function (input) {
        input.addEventListener('change', function () {
            var box = input.closest('.pick');
            if (input.type === 'radio' && input.name) {
                document.querySelectorAll('input[name="' + input.name + '"]').forEach(function (other) {
                    if (other.closest('.pick')) { other.closest('.pick').classList.remove('on'); }
                });
            }
            box.classList.toggle('on', input.checked);
        });
    });

    /* --- Trang Hẹn hò: mở rộng / thu gọn đoạn giới thiệu --- */
    var seoToggle = document.getElementById('seo-toggle');
    if (seoToggle) {
        var seoText = document.getElementById('seo-text');
        seoToggle.addEventListener('click', function () {
            var open = seoText.classList.toggle('open');
            seoToggle.textContent = open ? 'Thu gọn' : 'Xem thêm';
            seoToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }

    /* --- Bộ lọc tìm kiếm: nút mở/đóng trên màn hình hẹp --- */
    var filterToggle = document.getElementById('filter-toggle');
    if (filterToggle) {
        var layout = document.querySelector('.search-layout');
        // Mở sẵn nếu người dùng vừa lọc xong, để họ thấy điều kiện đang đặt
        if (location.search.replace(/[?&](view|sort|page)=[^&]*/g, '').replace(/^[?&]/, '')) {
            layout.classList.add('filters-open');
            filterToggle.setAttribute('aria-expanded', 'true');
        }
        filterToggle.addEventListener('click', function () {
            var open = layout.classList.toggle('filters-open');
            filterToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (open) {
                layout.querySelector('.filter-panel').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        });
    }

    /* --- Bộ lọc tìm kiếm: gập/mở từng nhóm --- */
    document.querySelectorAll('[data-toggle-group]').forEach(function (head) {
        head.addEventListener('click', function () {
            var body = head.nextElementSibling;
            var closed = head.classList.toggle('is-closed');
            if (body) { body.hidden = closed; }
        });
    });

    /* --- Báo cáo thành viên: modal chọn lý do --- */

    var REPORT_REASONS = [
        ['lua_dao',      'Lừa đảo, xin tiền'],
        ['noi_dung_xau', 'Ảnh hoặc nội dung phản cảm'],
        ['mao_danh',     'Mạo danh người khác'],
        ['spam',         'Spam, quảng cáo'],
        ['khac',         'Lý do khác']
    ];

    function openReportModal(userId) {
        var el = ensureModal();

        el.querySelector('.modal-icon').textContent = '!';
        el.querySelector('.modal-icon').className = 'modal-icon error';
        el.querySelector('.modal-title').textContent = 'Báo cáo thành viên';

        var body = el.querySelector('.modal-body');
        body.textContent = '';

        var intro = document.createElement('p');
        intro.textContent = 'Chọn lý do báo cáo. Ban quản trị sẽ xem xét và xử lý.';
        body.appendChild(intro);

        var list = document.createElement('div');
        list.className = 'report-reasons';
        REPORT_REASONS.forEach(function (item, i) {
            var label = document.createElement('label');
            var radio = document.createElement('input');
            radio.type = 'radio';
            radio.name = 'report_reason';
            radio.value = item[0];
            if (i === 0) { radio.checked = true; }
            var text = document.createElement('span');
            text.textContent = item[1];
            label.appendChild(radio);
            label.appendChild(text);
            list.appendChild(label);
        });
        body.appendChild(list);

        var note = document.createElement('textarea');
        note.className = 'report-note';
        note.rows = 3;
        note.placeholder = 'Mô tả thêm (không bắt buộc)…';
        body.appendChild(note);

        var actions = el.querySelector('.modal-actions');
        actions.textContent = '';

        var cancel = document.createElement('button');
        cancel.type = 'button';
        cancel.className = 'btn btn-ghost';
        cancel.textContent = 'Huỷ';
        cancel.addEventListener('click', function () { el.classList.remove('open'); });

        var send = document.createElement('button');
        send.type = 'button';
        send.className = 'btn btn-danger';
        send.textContent = 'Gửi báo cáo';
        send.addEventListener('click', function () {
            var chosen = list.querySelector('input:checked');
            send.disabled = true;
            send.textContent = 'Đang gửi…';

            post(base + 'ajax/report', {
                target_type: 'user',
                target_id: userId,
                reason: chosen ? chosen.value : 'khac',
                note: note.value
            }).then(function (res) {
                el.classList.remove('open');
                showModal({
                    type: res.ok ? 'success' : 'error',
                    title: res.ok ? 'Đã gửi báo cáo' : 'Không gửi được',
                    message: res.message
                });
            }).catch(function () {
                el.classList.remove('open');
                showModal({ type: 'error', title: 'Lỗi kết nối', message: 'Vui lòng thử lại sau.' });
            });
        });

        actions.appendChild(cancel);
        actions.appendChild(send);
        el.classList.add('open');
    }

    document.querySelectorAll('[data-report-user]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            openReportModal(btn.getAttribute('data-report-user'));
        });
    });

    /* --- Trả lời bình luận kiểu Facebook: mở form ngay dưới bình luận --- */
    document.querySelectorAll('[data-reply-to]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var form = document.getElementById('reply-form-' + btn.getAttribute('data-reply-to'));
            if (!form) { return; }
            document.querySelectorAll('.reply-form').forEach(function (f) {
                if (f !== form) { f.hidden = true; }
            });
            form.hidden = !form.hidden;
            if (!form.hidden) { form.querySelector('textarea').focus(); }
        });
    });

    document.querySelectorAll('[data-cancel-reply]').forEach(function (btn) {
        btn.addEventListener('click', function () { btn.closest('.reply-form').hidden = true; });
    });

    /* --- Lấy pass và hiện số điện thoại ở trang cá nhân thành viên --- */
    var memberContact = document.querySelector('.contact-row[data-member]');
    if (memberContact) {
        var slug = memberContact.getAttribute('data-member');

        memberContact.querySelector('[data-action=get-pass]').addEventListener('click', function () {
            post(base + 'profile/' + slug + '/lay-pass', {}).then(function (res) {
                if (!res.ok) {
                    return showModal({ type: 'error', title: 'Không lấy được pass', message: res.message });
                }
                memberContact.querySelector('[data-field=pass]').value = res.code;
                showModal({
                    type: 'success', title: 'Pass xem số điện thoại', code: res.code,
                    message: res.cost ? 'Đã trừ ' + res.cost + ' xu.' : 'Bạn là thành viên VIP nên không mất xu.'
                });
            });
        });

        memberContact.querySelector('[data-action=reveal]').addEventListener('click', function () {
            post(base + 'profile/' + slug + '/mo-lien-he', {
                code: memberContact.querySelector('[data-field=pass]').value
            }).then(function (res) {
                if (!res.ok) {
                    return showModal({ type: 'error', title: 'Mã không hợp lệ', message: res.message });
                }
                memberContact.querySelector('[data-field=result]').textContent = res.contact;
                showModal({ type: 'success', title: 'Đã mở liên hệ', message: res.contact });
            });
        });
    }

    /* --- Lấy pass và hiện số điện thoại ở trang chi tiết tin --- */
    var contact = document.querySelector('.contact-row[data-post]');
    if (contact) {
        var postId = contact.getAttribute('data-post');

        var getBtn = contact.querySelector('[data-action=get-pass]');
        if (getBtn) {
            getBtn.addEventListener('click', function () {
                post(base + 'tin-dang/lay-pass/' + postId, {}).then(function (res) {
                    if (!res.ok) {
                        return showModal({ type: 'error', title: 'Không lấy được pass', message: res.message });
                    }
                    contact.querySelector('[data-field=pass]').value = res.code;
                    showModal({
                        type: 'success',
                        title: 'Pass xem số điện thoại',
                        message: res.cost ? 'Đã trừ ' + res.cost + ' xu khỏi tài khoản của bạn.' : 'Bạn là thành viên VIP nên không mất xu.',
                        code: res.code
                    });
                });
            });
        }

        var okBtn = contact.querySelector('[data-action=reveal]');
        if (okBtn) {
            okBtn.addEventListener('click', function () {
                var code = contact.querySelector('[data-field=pass]').value;
                post(base + 'tin-dang/mo-lien-he/' + postId, { code: code }).then(function (res) {
                    if (!res.ok) {
                        return showModal({ type: 'error', title: 'Mã không hợp lệ', message: res.message });
                    }
                    contact.querySelector('[data-field=result]').textContent = res.contact;
                    showModal({ type: 'success', title: 'Đã mở liên hệ', message: 'Thông tin liên hệ: ' + res.contact });
                });
            });
        }
    }
})();

/* ------------------------- Bộ icon cho khung chat ------------------------- */
(function () {
    'use strict';

    var input = document.getElementById('chat-input');
    var panel = document.getElementById('emoji-panel');
    var btn   = document.getElementById('emoji-btn');
    var list  = document.getElementById('emoji-list');
    if (!input || !panel || !btn || !list) { return; }

    var GROUPS = {
        'cam-xuc': ['😀','😃','😄','😁','😆','😊','🙂','😉','😍','🥰','😘','😗','😙','😚','😋','😜',
                    '🤪','🤗','🤔','🤭','😐','😑','😶','🙄','😏','😥','😮','😯','😴','😌','😔','😪',
                    '🤤','😭','😢','😤','😠','😡','🥺','😳','🥵','🥶','😱','😨','😰','🤩','🥳','😎'],
        'cu-chi':  ['👋','🤚','✋','👌','🤌','✌️','🤞','🤟','🤘','👈','👉','👆','👇','👍','👎','✊',
                    '👊','🤝','🙏','💪','👏','🙌','🤲','💅','👀','👁️','👄','💋'],
        'tinh-yeu':['❤️','🧡','💛','💚','💙','💜','🖤','🤍','💔','❣️','💕','💞','💓','💗','💖','💘',
                    '💝','💐','🌹','🌷','🌸','💌','💍','💑','💏','👩‍❤️‍👨','🥂','🍫','🎁','🌙','✨','⭐'],
        'khac':    ['🔥','💯','🎉','🎊','☕','🍺','🍻','🍰','🍜','🍕','🚗','✈️','🏖️','🌴','🎵','🎸',
                    '⚽','🏀','🎬','📷','📱','💤','☀️','🌧️','❄️','🐶','🐱','🌻','🍀','🎯','🕐','✅']
    };

    /** Vẽ danh sách icon của một nhóm. */
    function renderGroup(name) {
        list.innerHTML = '';
        (GROUPS[name] || []).forEach(function (ch) {
            var b = document.createElement('button');
            b.type = 'button';
            b.className = 'emoji-item';
            b.textContent = ch;
            list.appendChild(b);
        });
    }
    renderGroup('cam-xuc');

    /* Đổi nhóm icon */
    panel.querySelector('.emoji-tabs').addEventListener('click', function (e) {
        var tab = e.target.closest('[data-group]');
        if (!tab) { return; }
        panel.querySelectorAll('.emoji-tabs button').forEach(function (t) { t.classList.remove('active'); });
        tab.classList.add('active');
        renderGroup(tab.getAttribute('data-group'));
    });

    /* Chèn icon vào đúng vị trí con trỏ, không ghi đè nội dung đang gõ */
    list.addEventListener('click', function (e) {
        var item = e.target.closest('.emoji-item');
        if (!item) { return; }
        var start = input.selectionStart == null ? input.value.length : input.selectionStart;
        var end   = input.selectionEnd == null ? input.value.length : input.selectionEnd;
        input.value = input.value.slice(0, start) + item.textContent + input.value.slice(end);
        input.selectionStart = input.selectionEnd = start + item.textContent.length;
    });

    btn.addEventListener('click', function (e) {
        e.stopPropagation();
        panel.hidden = !panel.hidden;
        if (!panel.hidden) { input.blur(); }
    });
    panel.addEventListener('click', function (e) { e.stopPropagation(); });
    document.addEventListener('click', function () { panel.hidden = true; });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') { panel.hidden = true; }
    });

    /* Luôn cuộn xuống tin nhắn mới nhất khi mở hội thoại */
    var body = document.getElementById('chat-body');
    if (body) { body.scrollTop = body.scrollHeight; }
})();

/* ------------------------- Chat: gửi & nhận không tải lại trang ------------------------- */
(function () {
    'use strict';

    var body = document.getElementById('chat-body');
    var form = document.querySelector('.chat-form');
    if (!body || (!form && body.dataset.readOnly !== '1')) { return; }

    // suy ra đường dẫn gốc từ action của form (site_url) để chạy đúng cả khi
    // site nằm trong thư mục con, không giả định luôn là "/"
    var base = (form ? form.action : body.dataset.sendUrl).replace(/ajax\/send-message.*$/, '');
    var convId = body.getAttribute('data-conversation');
    if (!convId) { return; }

    var lastId = parseInt(body.getAttribute('data-last-id') || '0', 10);
    var input  = document.getElementById('chat-input');
    var seenEl = document.getElementById('chat-seen');
    var hello = document.getElementById('chat-hello');
    var helloButton = document.getElementById('chat-hello-send');
    var sending = false;
    var attachment = form && form.querySelector('input[type=file]');
    if (attachment) attachment.addEventListener('change',function () {
        if (attachment.files && attachment.files.length) form.requestSubmit();
    });

    if (helloButton) {
        helloButton.addEventListener('click', function () {
            if (helloButton.disabled || hello.hidden) { return; }
            helloButton.disabled = true;
            helloButton.textContent = 'Đang gửi…';
            var fd = new FormData(form);
            fd.set('content', '👋');
            fd.delete('image');
            fetch(form.action, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: fd
            })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (!res.ok) {
                    if (window.appNeed && window.appNeed(res)) { return; }
                    if (window.appModal) {
                        window.appModal({ type: 'error', title: 'Không gửi được lời chào', message: res.message });
                    }
                    return;
                }
                hello.hidden = true;
                var preview = document.querySelector('.tk-ms-item.is-active .tk-ms-item__l');
                if (preview) { preview.textContent = 'Bạn: 👋'; }
                poll();
                input.focus();
            })
            .catch(function () {
                if (window.appModal) {
                    window.appModal({ type: 'error', title: 'Không gửi được lời chào', message: 'Lỗi kết nối. Vui lòng thử lại.' });
                }
            })
            .finally(function () {
                helloButton.disabled = false;
                helloButton.textContent = 'Gửi lời chào 👋';
            });
        });
    }

    function atBottom() {
        return body.scrollHeight - body.scrollTop - body.clientHeight < 60;
    }
    function scrollDown() { body.scrollTop = body.scrollHeight; }

    /** Dựng một bong bóng tin nhắn từ dữ liệu JSON. */
    function renderMessage(m) {
        var div = document.createElement('div');
        div.className = 'chat-msg' + (m.mine ? ' mine' : '') + (m.type === 'image' ? ' is-image' : '');
        if (m.recalled) div.classList.add('is-recalled');
        div.dataset.recalled = m.recalled ? '1' : '0';
        div.dataset.messageId = m.id;
        div.dataset.messageType = m.type;
        if (!m.mine) {
            var avatar = document.createElement('img'); avatar.className = 'chat-peer-avatar';
            avatar.src = m.avatar || body.dataset.peerAvatar; avatar.alt = ''; div.appendChild(avatar);
        }
        div.dataset.day = m.day_key || m.day || '';
        var previous = body.lastElementChild;
        if (previous && previous.classList.contains('chat-msg')
            && previous.classList.contains('mine') === !!m.mine && previous.dataset.day === div.dataset.day) {
            var previousMeta = previous.querySelector('small');
            if (previousMeta && !previousMeta.querySelector('.chat-message-seen')) previousMeta.hidden = true;
        }

        if (m.type === 'image') {
            var a = document.createElement('a');
            a.href = m.content; a.target = '_blank';
            a.setAttribute('data-chat-image', '');
            var img = document.createElement('img');
            img.src = m.content; img.alt = 'Ảnh'; img.loading = 'lazy';
            img.onload = function () { if (atBottom()) { scrollDown(); } };
            a.appendChild(img); div.appendChild(a);
        } else {
            var p = document.createElement('p');
            // tin nhắn chỉ gồm icon thì phóng to
            if (/^[\p{Extended_Pictographic}️\s]{1,8}$/u.test(m.content.trim())) {
                p.className = 'emoji-only';
            }
            p.textContent = m.content;
            div.appendChild(p);
        }

        var t = document.createElement('small');
        t.textContent = m.time;
        if (m.mine && m.seen) {
            body.querySelectorAll('.chat-message-seen').forEach(function (label) { label.remove(); });
            var seen = document.createElement('span');
            seen.className = 'chat-message-seen';
            seen.textContent = ' · Đã xem';
            t.appendChild(seen);
        }
        div.appendChild(t);
        if (window.MessageReply) window.MessageReply.render(div,m.reply,body);
        return div;
    }

    /** Hỏi máy chủ xem có tin nào mới hơn lastId không. */
    function poll() {
        fetch(base + 'ajax/tin-nhan/' + convId + '?after=' + lastId, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (r) { return r.json(); })
        .then(function (res) {
            if (!res.ok) { return; }
            if (Number(res.deleted_through_message_id || 0) < Number(body.dataset.deletedThrough || 0)) return;
            if (window.MessageRecall) window.MessageRecall.clearBefore(body,res.deleted_through_message_id);
            lastId = Math.max(lastId,Number(body.dataset.deletedThrough || 0));
            var stick = atBottom();

            if (hello && res.messages.length) { hello.hidden = true; }

            res.messages.forEach(function (m) {
                if (Number(m.id) <= lastId) { return; }
                body.appendChild(renderMessage(m));
                if (m.id > lastId) { lastId = m.id; }
            });

            if (seenEl) seenEl.textContent = '';
            body.querySelectorAll('.chat-message-seen').forEach(function (label) { label.remove(); });
            var latestSeen = body.querySelector('.chat-msg.mine[data-message-id="' + Number(res.latest_seen_id) + '"] small');
            if (latestSeen) {
                latestSeen.hidden = false;
                var label = document.createElement('span'); label.className = 'chat-message-seen'; label.textContent = ' · Đã xem'; latestSeen.appendChild(label);
            }
            if (res.messages.length && stick) { scrollDown(); }
        })
        .catch(function () { /* mất mạng tạm thời thì bỏ qua, lần sau thử lại */ });
    }

    setInterval(poll, 4000);
    scrollDown();
    if (!form) return;

    /* Gửi tin chữ và ảnh bằng AJAX để giữ bản nháp nếu gửi lỗi. */
    form.addEventListener('submit', function (e) {
        if (sending) { e.preventDefault(); return; }
        var file = form.querySelector('input[type=file]');

        e.preventDefault();
        var text = (input.value || '').trim();
        if (!text && !(file && file.files.length)) { return; }

        // Lấy dữ liệu form TRƯỚC khi xoá ô nhập, nếu không máy chủ nhận nội dung rỗng
        var fd = new FormData(form);
        var replySnapshot = window.MessageReply && window.MessageReply.capture(form);
        var imageSnapshot = file && file.files[0];
        sending = true;
        input.value = '';
        fetch(form.action, {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: fd
        })
        .then(function (r) { return r.json(); })
        .then(function (res) {
            if (!res.ok) {
                if (res.image_sent) {
                    if (file && file.files[0] === imageSnapshot) file.value = '';
                    poll();
                }
                if (!input.value) { input.value = text; }
                if (window.appNeed && window.appNeed(res)) { return; }
                if (window.appModal) {
                    window.appModal({ type: 'error', title: 'Không gửi được', message: res.message });
                }
                return;
            }
            if (hello) { hello.hidden = true; }
            if (window.MessageReply) window.MessageReply.sent(form,replySnapshot);
            if (file && file.files[0] === imageSnapshot) file.value = '';
            poll();
        })
        .catch(function () {
            if (!input.value) { input.value = text; }
            if (window.appModal) {
                window.appModal({ type: 'error', title: 'Chưa xác nhận được tin nhắn', message: 'Mất kết nối khi gửi. Kiểm tra tin nhắn trước khi thử lại.' });
            }
        })
        .finally(function () { sending = false; });
    });
})();

/* Thông báo bắt buộc nhập bằng tiếng Việt.
   Mặc định trình duyệt hiện câu theo ngôn ngữ máy ("Please fill out this field"),
   nên ghi đè lại cho đồng nhất với thông báo phía máy chủ. */
(function () {
    var form = document.querySelector('form.auth-form');
    if (!form || !form.querySelector('[required]')) return;

    /** Lấy tên ô từ nhãn đi kèm, bỏ dấu sao và phần ghi chú trong ngoặc. */
    function tenO(el) {
        var lb = el.id ? form.querySelector('label[for="' + el.id + '"]') : null;
        if (!lb) return 'thông tin này';
        return lb.textContent.replace(/\*/g, '').replace(/\(.*?\)/g, '').trim().toLowerCase();
    }

    form.addEventListener('invalid', function (e) {
        var el = e.target;
        if (!el.willValidate) return;
        var la = el.tagName === 'SELECT' ? 'Vui lòng chọn ' : 'Vui lòng nhập ';
        el.setCustomValidity(el.validity.valueMissing ? la + tenO(el) + '.' : '');
    }, true);

    // Gõ lại thì xoá thông báo cũ, nếu không ô vẫn bị coi là sai
    form.addEventListener('input', function (e) { e.target.setCustomValidity(''); });
    form.addEventListener('change', function (e) { e.target.setCustomValidity(''); });
})();


// Active bottom nav - chỉ active 1 item duy nhất
document.addEventListener('DOMContentLoaded', function() {
    var bottomNavItems = document.querySelectorAll('.bottom-nav-item');
    var currentPath = window.location.pathname;
    
    // Xóa trailing slash
    if (currentPath.length > 1 && currentPath.endsWith('/')) {
        currentPath = currentPath.slice(0, -1);
    }
    
    // Lấy segment đầu tiên
    var segments = currentPath.split('/').filter(function(s) { return s !== ''; });
    var firstSegment = segments.length > 0 ? segments[0] : '';
    
    // Reset tất cả active trước
    bottomNavItems.forEach(function(item) {
        item.classList.remove('active');
    });
    
    // Tìm và active đúng item
    var activeFound = false;
    
    bottomNavItems.forEach(function(item) {
        var href = item.getAttribute('href');
        if (!href) return;
        
        // Xử lý href
        var fullUrl = new URL(href, window.location.origin);
        var path = fullUrl.pathname;
        
        if (path.length > 1 && path.endsWith('/')) {
            path = path.slice(0, -1);
        }
        
        var hrefSegments = path.split('/').filter(function(s) { return s !== ''; });
        var hrefFirstSegment = hrefSegments.length > 0 ? hrefSegments[0] : '';
        
        var isMatch = false;
        
        // Trường hợp 1: Trang chủ
        if ((path === '/' || path === '') && (currentPath === '/' || currentPath === '')) {
            isMatch = true;
        }
        // Trường hợp 2: Khớp chính xác
        else if (path === currentPath) {
            isMatch = true;
        }
        // Trường hợp 3: Trang con (hen-ho/nam -> active hen-ho)
        else if (hrefFirstSegment === 'hen-ho' && firstSegment === 'hen-ho' && !activeFound) {
            isMatch = true;
        }
        else if (hrefFirstSegment === 'tam-su' && firstSegment === 'tam-su' && !activeFound) {
            isMatch = true;
        }
        // Trường hợp 4: Khớp segment chính xác
        else if (hrefFirstSegment === firstSegment && hrefFirstSegment !== '') {
            isMatch = true;
        }
        
        if (isMatch && !activeFound) {
            item.classList.add('active');
            activeFound = true;
        }
    });
    
    // Nếu không tìm thấy active, active trang chủ
    if (!activeFound) {
        bottomNavItems.forEach(function(item) {
            var href = item.getAttribute('href');
            if (href === '' || href === '/' || href === site_url) {
                item.classList.add('active');
            }
        });
    }
});


