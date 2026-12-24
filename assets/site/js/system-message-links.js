(function () {
    'use strict';
    var selector = '[data-message-type="system"] p';
    function enhance(paragraph) {
        if (paragraph.dataset.systemLinks === '1') return;
        var lines = paragraph.textContent.split('\n');
        var fragment = document.createDocumentFragment(), changed = false;
        lines.forEach(function (line, index) {
            if (index) fragment.appendChild(document.createTextNode('\n'));
            var match = /^(Nhắn tin|Xem hồ sơ): (\S+)$/.exec(line), url;
            if (match) {
                try {
                    url = new URL(match[2], window.location.href);
                    if (url.origin !== window.location.origin || url.username || url.password) url = null;
                    else if (match[1] === 'Nhắn tin') {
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
                link.textContent = match[1] === 'Nhắn tin' ? 'Nhắn tin ngay →' : 'Xem hồ sơ →';
                fragment.appendChild(link); changed = true;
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
