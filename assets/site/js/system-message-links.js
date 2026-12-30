(function () {
    'use strict';
    var selector = '[data-message-type="system"] p';
    var images = new URL('../../images/', document.currentScript.src);
    var titles = {welcome: 'Chào mừng', intro: 'Giới thiệu', guide: 'Hướng dẫn', profile: 'Hồ sơ của bạn', notice: 'Thông báo'};
    var destinations = {
        'Thêm ảnh đại diện': '/tai-khoan/ho-so', 'Thêm ảnh hồ sơ': '/tai-khoan/anh',
        'Xem nhiệm vụ': '/tai-khoan/nhiem-vu', 'Nhận thưởng xu': '/tai-khoan/nhiem-vu',
        'Khám phá thành viên': '/hen-ho', 'Cài đặt ứng dụng': '/cai-dat-ung-dung',
        'Cập nhật hồ sơ': '/tai-khoan/ho-so', 'Đăng ký hẹn hò': '/form-hen-ho',
        'Thêm ảnh và giới thiệu bản thân': '/tai-khoan/ho-so',
        'Tìm bạn theo khu vực và thả tim': '/hen-ho',
        'Xem gợi ý ghép đôi mỗi ngày': '/tai-khoan/goi-y',
        'Xem lượt thích và các cặp đã ghép': '/tai-khoan/quan-tam',
        'Đọc và gửi tin nhắn': '/messenger',
        'Trò chuyện nhóm trong Clubs': '/clubs',
        'Tìm người tâm sự theo chủ đề': '/tam-su',
        'Nhờ ban quản trị hỗ trợ hẹn hò': '/form-hen-ho',
        'Trung tâm trợ giúp': '/tro-giup', 'Hẹn hò an toàn': '/an-toan'
    };

    function banner(kind) {
        var header = document.createElement('span');
        header.className = 'bot-banner bot-banner--' + kind;
        var brand = document.createElement('span');
        var logo = new Image();
        logo.src = new URL('logo.png', images).href;
        logo.alt = '';
        brand.append(logo, 'Saigon Cupid');
        var icon = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        var use = document.createElementNS(icon.namespaceURI, 'use');
        use.setAttribute('href', new URL('bot-' + kind + '.svg#icon', images).href);
        icon.setAttribute('aria-hidden', 'true');
        icon.appendChild(use);
        header.append(brand, titles[kind], icon);
        return header;
    }

    function enhance(paragraph) {
        if (paragraph.dataset.systemLinks === '1') return;
        var lines = paragraph.textContent.split('\n');
        var fragment = document.createDocumentFragment(), changed = false;
        var feed = paragraph.closest('[data-bot-kind]');
        var kind = feed && feed.dataset.botKind;
        var card = Object.prototype.hasOwnProperty.call(titles, kind) &&
            !paragraph.closest('.mine, .is-recalled');
        // Tin cũ vẫn nhắc cài ứng dụng: ẩn đoạn đó khi trang không có nút cài đặt.
        if (card && !document.querySelector('[data-install-app]')) {
            var cut = lines.findIndex(function (line) { return /^(Muốn mở Saigon Cupid ngay|2\. Cài ứng dụng trên điện thoại)/.test(line); });
            if (cut > 0) {
                lines = lines.slice(0, cut);
                while (lines.length && !lines[lines.length - 1].trim()) lines.pop();
            }
        }
        if (card) {
            fragment.appendChild(banner(kind));
            paragraph.classList.add('bot-card');
            changed = true;
        }
        lines.forEach(function (line, index) {
            if (index && !(kind === 'guide' && fragment.lastChild instanceof HTMLAnchorElement)) {
                fragment.appendChild(document.createTextNode('\n'));
            }
            var match = /^([^:]+): (\S+)$/.exec(line), url;
            var action = match && card && destinations[match[1]];
            if (match && !action && match[1] !== 'Nhắn tin' && match[1] !== 'Xem hồ sơ') match = null;
            if (match) {
                try {
                    url = new URL(match[2], window.location.href);
                    if (url.origin !== window.location.origin || url.username || url.password) url = null;
                    else if (action) {
                        if (typeof action !== 'string' || !url.pathname.endsWith(action) || url.search || url.hash) url = null;
                    } else if (match[1] === 'Nhắn tin') {
                        if (!/\/messenger\/?$/.test(url.pathname) || !/^[1-9][0-9]*$/.test(url.searchParams.get('to') || '')) url = null;
                    } else {
                        // Existing notices may still contain the old profile path.
                        var profile = /\/(?:profile|user)\/([a-z0-9-]+)\/?$/.exec(url.pathname);
                        if (profile) url.pathname = url.pathname.slice(0, profile.index) + '/profile/' + profile[1];
                        else url = null;
                    }
                } catch (error) { url = null; }
            }
            if (url) {
                var link = document.createElement('a');
                link.href = url.href; link.className = 'system-message-link';
                link.textContent = action ? match[1] + ' →' : match[1] === 'Nhắn tin' ? 'Nhắn tin ngay →' : 'Xem hồ sơ →';
                if (action === '/cai-dat-ung-dung') {
                    link.addEventListener('click', function (event) {
                        var trigger = document.querySelector('[data-install-app][data-install-guide]');
                        if (!trigger || trigger.hidden || !trigger.onclick || event.ctrlKey || event.metaKey || event.shiftKey) return;
                        event.preventDefault();
                        trigger.click();
                    });
                }
                fragment.appendChild(link); changed = true;
            } else if (card && (!index || (kind === 'guide' && /^[12]\. (Dùng trên web|Cài ứng dụng trên điện thoại)$/.test(line)))) {
                var title = document.createElement('strong');
                if (index) title.className = 'bot-guide-heading';
                title.textContent = line;
                fragment.appendChild(title);
            } else fragment.appendChild(document.createTextNode(line));
        });
        if (!changed) return;
        paragraph.dataset.systemLinks = '1';
        paragraph.replaceChildren(fragment);
    }
    function scan(node) {
        if (node.nodeType !== 1) return;
        if (node.matches(selector)) enhance(node);
        node.querySelectorAll(selector).forEach(enhance);
    }
    scan(document.body);
    new MutationObserver(function (mutations) {
        mutations.forEach(function (mutation) { mutation.addedNodes.forEach(scan); });
    }).observe(document.body, {childList: true, subtree: true});
}());
