(function () {
    'use strict';
    function mount(root) {
    if (!root) return;
    var base = root.dataset.privateGroupsApi.replace(/\/$/, '');
    var sticky = root.id === 'chat-widget', chatVersion = 0;
    var inboxUrl = root.dataset.inboxUrl, uid = Number(root.dataset.privateUser);
    var list = root.querySelector('[data-ig-list]'), listStatus = root.querySelector('[data-ig-list-status]');
    var moreGroups = root.querySelector('[data-ig-list-more]');
    var token = '', groupCursor = 0, listing = false, listingPromise = null, loadedPages = 1, dialog = null;
    var chat = root.querySelector('[data-private-group]'), pane = chat && chat.closest('.tk-ms-pane, .cw-private-group-pane');
    var gid = chat ? Number(chat.dataset.privateGroup) : 0;
    var feed = chat && chat.querySelector('[data-ig-feed]');
    var chatStatus = chat && chat.querySelector('[data-ig-status]');
    var sendForm = chat && chat.querySelector('[data-ig-send]');
    var olderButton = chat && chat.querySelector('[data-ig-older]');
    var first = 0, last = 0, historyBusy = false, loaded = false, sending = false, pendingSend = null;
    var ids = new Set(), readBusy = false, readThrough = 0;
    var rowMenu = null, menuTrigger = null, menuGroup = null, currentGroup = null, flashTimer, flashBox;
    function flash(message) {
        if (!flashBox) { flashBox = node('div', 'ig-flash'); flashBox.setAttribute('role', 'status'); document.body.append(flashBox); }
        clearTimeout(flashTimer); flashBox.textContent = message; flashBox.hidden = false;
        flashTimer = setTimeout(function () { flashBox.hidden = true; }, 2500);
    }
    function menuOpen() { return rowMenu && (typeof rowMenu.showPopover === 'function' ? rowMenu.matches(':popover-open') : rowMenu.classList.contains('is-open')); }
    function closeRowMenu() {
        if (!rowMenu) return;
        if (typeof rowMenu.hidePopover === 'function') { if (menuOpen()) rowMenu.hidePopover(); }
        else rowMenu.classList.remove('is-open');
        if (menuTrigger) menuTrigger.setAttribute('aria-expanded', 'false');
    }
    function updateSelection() {
        list.querySelectorAll('a[data-ig-group-id]').forEach(function (link) {
            var selected = !!pane && !pane.hidden && Number(link.dataset.igGroupId) === gid;
            link.classList.toggle('is-active', selected);
            if (selected) link.setAttribute('aria-current', 'page'); else link.removeAttribute('aria-current');
        });
    }
    function openRowMenu(group, trigger) {
        if (menuTrigger === trigger && menuOpen()) { closeRowMenu(); return; }
        closeRowMenu(); menuGroup = group; menuTrigger = trigger;
        if (!rowMenu) {
            rowMenu = node('div', 'ig-row-menu'); rowMenu.id = 'ig-row-menu'; rowMenu.setAttribute('popover', 'auto'); rowMenu.setAttribute('aria-label', 'Tùy chọn nhóm');
            [['members', 'Danh sách thành viên'], ['add', 'Thêm người vào nhóm'], ['rename', 'Đổi tên nhóm'], ['copy', 'Sao chép liên kết nhóm']].forEach(function (option) {
                var button = node('button', '', option[1]); button.type = 'button'; button.dataset.igMenuAction = option[0];
                button.onclick = function () {
                    var selected = menuGroup, origin = menuTrigger; closeRowMenu();
                    if (option[0] === 'add') peopleDialog(selected.id, [], origin);
                    else if (option[0] === 'rename') renameDialog(selected, origin);
                    else if (option[0] === 'members') {
                        var box = openDialog('Thành viên nhóm', origin);
                        box.status.textContent = 'Đang tải…';
                        request('/' + selected.id + '/chi-tiet').then(function (data) {
                            if (!box.current()) return; box.status.textContent = ''; renderMembers(data.group, box);
                        }).catch(function (error) { if (box.current()) box.status.textContent = error.message; });
                    } else {
                        var url = new URL(groupUrl(selected.id), location.href).href;
                        function manual() { window.prompt('Sao chép liên kết nhóm:', url); }
                        if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') navigator.clipboard.writeText(url).then(function () { flash('Đã sao chép liên kết nhóm.'); }).catch(manual);
                        else manual();
                    }
                };
                rowMenu.append(button);
            });
            rowMenu.addEventListener('toggle', function () { if (menuTrigger) menuTrigger.setAttribute('aria-expanded', menuOpen() ? 'true' : 'false'); });
            document.body.append(rowMenu);
        }
        rowMenu.querySelector('[data-ig-menu-action="rename"]').hidden = Number(group.owner_id) !== uid;
        trigger.setAttribute('aria-controls', rowMenu.id);
        if (typeof rowMenu.showPopover === 'function') rowMenu.showPopover(); else rowMenu.classList.add('is-open');
        trigger.setAttribute('aria-expanded', 'true');
        var viewport = window.visualViewport, left = viewport ? viewport.offsetLeft : 0, top = viewport ? viewport.offsetTop : 0;
        var width = viewport ? viewport.width : innerWidth, height = viewport ? viewport.height : innerHeight, bounds = trigger.getBoundingClientRect();
        rowMenu.style.maxHeight = Math.max(0, height - 16) + 'px';
        rowMenu.style.left = Math.max(left + 8, Math.min(bounds.right - rowMenu.offsetWidth, left + width - rowMenu.offsetWidth - 8)) + 'px';
        var y = bounds.bottom + 4; if (y + rowMenu.offsetHeight > top + height - 8) y = bounds.top - rowMenu.offsetHeight - 4;
        rowMenu.style.top = Math.max(top + 8, y) + 'px';
    }
    document.addEventListener('click', function (event) { if (menuOpen() && !rowMenu.contains(event.target) && !menuTrigger.contains(event.target)) closeRowMenu(); });
    document.addEventListener('keydown', function (event) { if (event.key === 'Escape' && menuOpen()) { closeRowMenu(); if (menuTrigger.isConnected) menuTrigger.focus(); } });
    window.addEventListener('resize', closeRowMenu);
    document.addEventListener('scroll', function (event) { if (menuOpen() && !rowMenu.contains(event.target)) closeRowMenu(); }, true);
    root.addEventListener('inbox:change', updateSelection);
    function node(tag, cls, text) {
        var el = document.createElement(tag);
        if (cls) el.className = cls;
        if (text !== undefined) el.textContent = text;
        return el;
    }
    function groupUrl(id) { return inboxUrl + '?nhom=' + encodeURIComponent(id); }
    function openGroup(id) {
        if (!sticky) { location.assign(groupUrl(id)); return; }
        root.dispatchEvent(new CustomEvent('cw:close-group'));
        gid = Number(id); chatVersion++;
        chat.dataset.privateGroup = String(gid); feed.textContent = ''; ids.clear();
        first = last = readThrough = 0; loaded = false; pendingSend = null; currentGroup = null;
        sendForm.elements.content.value = ''; chatStatus.textContent = 'Đang tải nhóm…';
        chat.querySelector('[data-ig-name]').textContent = 'Đang tải nhóm…';
        chat.querySelector('[data-ig-count]').textContent = '';
        chat.querySelector('[data-ig-header-more]').disabled = true;
        sendForm.querySelectorAll('textarea,button').forEach(function (el) { el.disabled = true; });
        if (dialog && dialog.open) dialog.close();
        pane.hidden = false;
        root.dispatchEvent(new CustomEvent('cw:open-group', {detail:{id:'private-' + gid}}));
        loadDetail(); loadGroups(false).then(function () { loadMessages(false); }); updateSelection();
    }
    if (sticky) {
        root.addEventListener('cw:close-group', function () { chatVersion++; pane.hidden = true; closeRowMenu(); });
        root.addEventListener('cw:open-group', function (event) { if (event.detail.id !== 'private-' + gid) pane.hidden = true; });
    }
    function request(path, values, query) {
        var url = new URL(base + path, location.href);
        Object.keys(query || {}).forEach(function (key) { if (query[key] !== undefined && query[key] !== null) url.searchParams.set(key, query[key]); });
        var options = {credentials: 'same-origin', cache: 'no-store', headers: {'X-Requested-With': 'XMLHttpRequest'}};
        if (values) {
            var data = new FormData(); data.set('action_token', token);
            Object.keys(values).forEach(function (key) {
                if (Array.isArray(values[key])) values[key].forEach(function (value) { data.append(key + '[]', value); });
                else data.set(key, values[key]);
            });
            options.method = 'POST'; options.body = data;
        }
        return fetch(url.href, options).then(function (response) {
            return response.json().then(function (data) {
                if (!response.ok || !data.ok) { var error = new Error(data.message || 'Chưa thực hiện được. Vui lòng thử lại.'); error.status = response.status; throw error; }
                return data;
            });
        });
    }
    function active() { return gid > 0 && !!chat && chat.isConnected && !pane.hidden && !document.hidden; }
    function atBottom() { return feed.scrollHeight - feed.scrollTop - feed.clientHeight < 70; }
    function groupRow(group) {
        var item = node(sticky ? 'div' : 'li', 'ig-group-row'); item.dataset.lastAt = group.last_at || ''; item.dataset.name = group.name.toLocaleLowerCase('vi');
        var link = node('a'); link.href = groupUrl(group.id); link.dataset.igGroupId = group.id;
        var avatar = node('img', 'ig-group-avatar'); avatar.src = root.dataset.privateGroupAvatar; avatar.alt = ''; avatar.width = avatar.height = 40; avatar.loading = 'lazy';
        var text = node('span', 'ig-group-text'), preview = node('small', 'tk-ms-preview-line');
        var time = node('span', 'tk-ms-preview-time', group.time ? '· ' + group.time : ''); time.hidden = !group.last_at; time.title = group.last_at || '';
        var sender = group.last_mine ? 'Bạn' : group.last_sender_name;
        var previewText = group.last_content ? (sender ? sender + ': ' : '') + group.last_content : (group.member_count + ' thành viên');
        preview.append(node('span', 'ig-preview-content', previewText), time);
        text.append(node('strong', '', group.name), preview);
        link.append(avatar, text);
        if (group.unread) link.append(node('span', 'ig-count', group.unread > 99 ? '99+' : group.unread));
        if (Number(group.id) === gid && pane && !pane.hidden) { link.setAttribute('aria-current', 'page'); link.classList.add('is-active'); }
        var more = node('button', 'ig-row-more', '⋯'); more.type = 'button'; more.setAttribute('aria-label', 'Tùy chọn nhóm ' + group.name); more.setAttribute('aria-haspopup', 'true'); more.setAttribute('aria-expanded', 'false');
        var wasOpen = false;
        more.addEventListener('pointerdown', function () { wasOpen = menuTrigger === more && menuOpen(); });
        more.addEventListener('pointercancel', function () { wasOpen = false; });
        more.addEventListener('keydown', function () { wasOpen = false; });
        more.onclick = function () { if (wasOpen) { wasOpen = false; closeRowMenu(); } else openRowMenu(group, more); };
        item.append(link, more); return item;
    }
    function loadGroups(more) {
        if (listing) return listingPromise;
        if (document.hidden) return Promise.resolve();
        listing = true; moreGroups.disabled = true;
        var groups = [], pages = 0, requestedPages = more ? 1 : loadedPages;
        function page(before) {
            return request('', null, {before: before}).then(function (data) {
                token = data.action_token; groups = groups.concat(data.groups); pages++;
                if (data.has_more && pages < requestedPages) return page(data.next_before);
                return data;
            });
        }
        listingPromise = page(more ? groupCursor : 0).then(function (data) {
            closeRowMenu();
            if (!more) list.querySelectorAll('.ig-group-row').forEach(function (row) { row.remove(); });
            groups.forEach(function (group) { list.append(groupRow(group)); });
            if (sticky) root.dispatchEvent(new CustomEvent('cw:list-updated'));
            loadedPages = more ? loadedPages + 1 : pages;
            groupCursor = data.next_before || 0; moreGroups.hidden = !data.has_more;
            listStatus.textContent = '';
            listStatus.hidden = true;
            if (sendForm && loaded) sendForm.querySelectorAll('textarea,button').forEach(function (el) { el.disabled = sending; });
        }).catch(function (error) { listStatus.textContent = error.message; listStatus.hidden = false; })
        .then(function () { listing = false; moreGroups.disabled = false; });
        return listingPromise;
    }
    moreGroups.onclick = function () { loadGroups(true); };
    function showGroupDialog(el, parent, focusTarget) {
        if (typeof el.showModal === 'function') {
            parent.append(el);
            el.showModal();
        } else {
            var backdrop = node('div', 'ig-dialog-backdrop');
            el.classList.add('ig-dialog-fallback');
            el.setAttribute('role', 'dialog');
            el.setAttribute('aria-modal', 'true');
            el.setAttribute('open', '');
            el.open = true;
            function onKeydown(event) {
                var dialogs = root.querySelectorAll('.ig-dialog-fallback[open]');
                if (dialogs[dialogs.length - 1] !== el) return;
                if (event.key === 'Escape') {
                    event.preventDefault();
                    el.close();
                } else if (event.key === 'Tab') {
                    var focusable = Array.from(el.querySelectorAll('button:not(:disabled), input:not(:disabled), a[href]'))
                        .filter(function (item) { return item.getClientRects().length; });
                    var first = focusable[0], last = focusable[focusable.length - 1];
                    if (!el.contains(document.activeElement) || document.activeElement === (event.shiftKey ? first : last)) {
                        event.preventDefault();
                        (event.shiftKey ? last : first).focus();
                    }
                }
            }
            el.close = function () {
                el.open = false;
                el.removeAttribute('open');
                backdrop.remove();
                document.removeEventListener('keydown', onKeydown);
                el.dispatchEvent(new Event('close'));
            };
            root.append(backdrop, el);
            document.addEventListener('keydown', onKeydown);
        }
        focusTarget.focus();
    }
    function openDialog(title, trigger, compact) {
        if (dialog && dialog.open) dialog.close();
        var el = node('dialog', 'ig-dialog' + (compact ? ' ig-dialog-compact' : ''));
        var header = node('header'), heading = node('h2', '', title), close = node('button', '', 'Đóng');
        heading.id = 'ig-dialog-title-' + (sticky ? 'sticky' : 'inbox'); el.setAttribute('aria-labelledby', heading.id);
        close.type = 'button'; close.onclick = function () { el.close(); };
        header.append(heading, close);
        var body = node('div', 'ig-dialog-body'), status = node('p', 'ig-dialog-status'); status.setAttribute('role', 'status');
        el.append(header, status, body); dialog = el;
        var viewport = window.visualViewport, timer;
        function fit() {
            var height = viewport ? viewport.height : innerHeight, top = viewport ? viewport.offsetTop : 0;
            el.style.top = (top + (compact ? height / 2 : 12)) + 'px';
            el.style.height = compact ? 'auto' : Math.max(0, Math.min(600, height - 24)) + 'px';
            if (compact) el.style.maxHeight = Math.max(0, height - 24) + 'px';
        }
        el.addEventListener('close', function () {
            clearTimeout(timer); window.removeEventListener('resize', fit);
            if (viewport) { viewport.removeEventListener('resize', fit); viewport.removeEventListener('scroll', fit); }
            el.remove(); if (trigger && trigger.isConnected) trigger.focus({preventScroll: true});
        });
        window.addEventListener('resize', fit);
        if (viewport) { viewport.addEventListener('resize', fit); viewport.addEventListener('scroll', fit); }
        fit(); showGroupDialog(el, root, close); timer = setTimeout(fit, 350);
        return {el: el, body: body, status: status, current: function () { return el.isConnected && el.open; }};
    }
    function confirmRemoveMember(user, box, trigger, confirmed) {
        var popup = node('dialog', 'ig-dialog ig-confirm-dialog');
        var title = node('h2', '', 'Xoá thành viên khỏi nhóm?'); title.id = 'ig-remove-confirm-title';
        popup.setAttribute('aria-labelledby', title.id);
        var message = node('p', '', 'Bạn có chắc muốn xoá ' + user.name + ' khỏi nhóm? Người này sẽ không thể đọc hoặc gửi tin nhắn trong nhóm.');
        var actions = node('div', 'ig-confirm-actions');
        var cancel = node('button', '', 'Huỷ'), accept = node('button', 'ig-confirm-danger', 'Xoá khỏi nhóm');
        cancel.type = accept.type = 'button';
        cancel.onclick = function () { popup.close(); };
        var committed = false;
        accept.onclick = function () {
            if (committed || !box.current()) return;
            committed = true; popup.close(); confirmed();
        };
        actions.append(cancel, accept); popup.append(title, message, actions);
        popup.addEventListener('close', function () { popup.remove(); if (trigger.isConnected && box.current()) trigger.focus({preventScroll: true}); });
        showGroupDialog(popup, box.el, cancel);
    }
    function renderMembers(group, box) {
        box.body.textContent = '';
        group.members.forEach(function (user) {
            var row = node('div', 'ig-person'); var img = node('img'); img.src = user.avatar; img.alt = '';
            row.append(img, node('span', '', user.name + (Number(user.id) === Number(group.owner_id) ? ' · Trưởng nhóm' : '')));
            if (group.can_manage && Number(user.id) !== Number(group.owner_id)) {
                var remove = node('button', 'ig-remove-member', 'Xoá'); remove.type = 'button'; remove.setAttribute('aria-label', 'Xoá ' + user.name + ' khỏi nhóm');
                remove.onclick = function () {
                    confirmRemoveMember(user, box, remove, function () {
                        box.body.querySelectorAll('button').forEach(function (button) { button.disabled = true; });
                        box.status.textContent = 'Đang xoá thành viên…';
                        request('/' + group.id + '/xoa-thanh-vien', {user_id: user.id}).then(function (data) {
                            applyDetail(data.group); loadGroups(false);
                            if (!box.current()) return;
                            renderMembers(data.group, box); box.status.textContent = 'Đã xoá thành viên khỏi nhóm.';
                        }).catch(function (error) { if (box.current()) box.status.textContent = error.message; })
                        .finally(function () { if (box.current()) box.body.querySelectorAll('button').forEach(function (button) { button.disabled = false; }); });
                    });
                };
                row.append(remove);
            }
            box.body.append(row);
        });
    }
    function renameDialog(group, trigger) {
        var box = openDialog('Đổi tên nhóm', trigger, true);
        var form = node('form'), name = node('input'), save = node('button', '', 'Lưu tên nhóm');
        name.type = 'text'; name.value = group.name; name.minLength = 2; name.maxLength = 120; name.required = true; name.setAttribute('aria-label', 'Tên nhóm');
        save.type = 'submit'; form.append(name, save); box.body.append(form); name.focus(); name.select();
        var saving = false; save.disabled = !token;
        if (!token) loadGroups(false).then(function () { if (box.current()) save.disabled = !token; });
        form.onsubmit = function (event) {
            event.preventDefault(); if (saving || !token) return;
            saving = true; save.disabled = true; box.status.textContent = 'Đang lưu…';
            request('/' + group.id + '/doi-ten', {name: name.value}).then(function (data) {
                applyDetail(data.group); loadGroups(false);
                if (box.current()) box.el.close(); flash('Đã đổi tên nhóm.');
            }).catch(function (error) { if (box.current()) box.status.textContent = error.message; })
            .finally(function () { saving = false; if (box.current()) save.disabled = false; });
        };
    }
    function peopleDialog(targetGroup, initial, trigger) {
        var box = openDialog(targetGroup ? 'Thêm người vào nhóm' : 'Tạo nhóm mới', trigger);
        var selected = new Map(); (initial || []).forEach(function (user) { selected.set(Number(user.id), user); });
        var form = node('form'), name = node('input'); name.type = 'text'; name.maxLength = 120;
        name.placeholder = 'Tên nhóm, ví dụ: 3 anh chị em'; name.setAttribute('aria-label', 'Tên nhóm');
        if (!targetGroup) { name.required = true; name.minLength = 2; form.append(name); }
        var selectedLabel = node('p'), selectedList = node('div');
        var searchForm = node('form'), query = node('input'); query.type = 'search'; query.minLength = 2; query.maxLength = 100; query.required = true;
        query.placeholder = 'Tìm theo tên hoặc biệt danh…'; query.setAttribute('aria-label', 'Tìm thành viên');
        var find = node('button', '', 'Tìm người'); find.type = 'submit'; searchForm.append(query, find);
        var results = node('div'), more = node('button', '', 'Xem thêm người'); more.type = 'button'; more.hidden = true;
        var save = node('button', '', targetGroup ? 'Thêm vào nhóm' : 'Tạo nhóm'); save.type = 'submit'; form.append(save);
        box.body.append(selectedLabel, selectedList, searchForm, results, more, form);
        var version = 0, cursor = 0, term = '', busy = false, saving = false;
        function summary() {
            selectedLabel.textContent = 'Đã chọn ' + selected.size + ' người (không cần kết bạn).'; selectedList.textContent = '';
            selected.forEach(function (user) {
                var remove = node('button', '', user.name + ' ×'); remove.type = 'button'; remove.setAttribute('aria-label', 'Bỏ chọn ' + user.name);
                remove.onclick = function () { if (saving) return; selected.delete(Number(user.id)); summary(); results.querySelectorAll('input').forEach(function (input) { input.checked = selected.has(Number(input.value)); }); }; selectedList.append(remove);
            }); save.disabled = saving || !selected.size || !token;
        }
        function search(append) {
            if (append && busy) return;
            var current = ++version; if (!append) { term = query.value.trim(); cursor = 0; results.textContent = ''; more.hidden = true; }
            if (term.length < 2) return;
            busy = true; more.disabled = true; box.status.textContent = 'Đang tìm…';
            request('/tim-nguoi', null, {q: term, after: append ? cursor : 0, group_id: targetGroup || undefined}).then(function (data) {
                if (!box.current() || current !== version) return;
                data.users.forEach(function (user) {
                    var row = node('label', 'ig-person'), input = node('input'); input.type = 'checkbox'; input.value = user.id; input.checked = selected.has(Number(user.id));
                    var image = node('img'); image.src = user.avatar; image.alt = '';
                    input.onchange = function () { if (input.checked) selected.set(Number(user.id), user); else selected.delete(Number(user.id)); summary(); };
                    row.append(input, image, node('span', '', user.name + ' · ID ' + user.id)); results.append(row);
                }); cursor = data.next_after || 0; more.hidden = !data.has_more;
                box.status.textContent = results.children.length ? 'Chọn đúng người bằng tên, ảnh và ID.' : 'Không tìm thấy người phù hợp.';
            }).catch(function (error) { if (box.current() && current === version) box.status.textContent = error.message; })
            .then(function () { if (current === version) { busy = false; more.disabled = false; } });
        }
        searchForm.onsubmit = function (event) { event.preventDefault(); search(false); };
        more.onclick = function () { search(true); };
        form.onsubmit = function (event) {
            event.preventDefault(); if (saving || !selected.size || !token) return;
            saving = true; summary(); box.status.textContent = 'Đang lưu nhóm…';
            var values = {user_ids: Array.from(selected.keys())}; if (!targetGroup) values.name = name.value.trim();
            request(targetGroup ? '/' + targetGroup + '/them' : '/tao', values).then(function (data) {
                loadGroups(false);
                if (!box.current()) return;
                if (targetGroup) { box.status.textContent = 'Đã thêm thành viên.'; if (gid === Number(targetGroup)) loadDetail(); box.el.close(); }
                else openGroup(data.group.id);
            }).catch(function (error) { if (box.current()) box.status.textContent = error.message; })
            .then(function () { saving = false; if (box.current()) summary(); });
        };
        summary();
        if (!token) loadGroups(false).then(function () { if (box.current()) summary(); });
    }
    function groupsDialog(peerId, peerName, common, trigger) {
        var box = openDialog(common ? 'Nhóm chung' : 'Thêm vào nhóm', trigger);
        if (!common) {
            var create = node('button', 'ig-choice', 'Tạo nhóm mới với ' + peerName);
            create.onclick = function () { peopleDialog(null, [{id: peerId, name: peerName}], trigger); }; box.body.append(create);
        }
        var choices = node('div'), more = node('button', '', 'Xem thêm nhóm'); more.hidden = true; more.type = 'button'; box.body.append(choices, more);
        var cursor = 0, busy = false;
        function load(append) {
            if (busy) return; busy = true; more.disabled = true; box.status.textContent = 'Đang tải nhóm…';
            request(common ? '/chung/' + peerId : '', null, {before: append ? cursor : 0}).then(function (data) {
                if (!box.current()) return; if (data.action_token) token = data.action_token;
                data.groups.forEach(function (group) {
                    var choice = node(common ? 'a' : 'button', 'ig-choice', group.name + ' · ' + group.member_count + ' thành viên');
                    if (common) {
                        choice.href = groupUrl(group.id);
                        if (sticky) choice.onclick = function (event) { event.preventDefault(); openGroup(group.id); };
                    }
                    else { choice.type = 'button'; choice.onclick = function () {
                        if (busy) return; busy = true; choices.querySelectorAll('button').forEach(function (b) { b.disabled = true; });
                        request('/' + group.id + '/them', {user_ids: [peerId]}).then(function () { loadGroups(false); if (box.current()) openGroup(group.id); })
                        .catch(function (error) { if (box.current()) box.status.textContent = error.message; })
                        .then(function () { busy = false; choices.querySelectorAll('button').forEach(function (b) { b.disabled = false; }); });
                    }; } choices.append(choice);
                }); cursor = data.next_before || 0; more.hidden = !data.has_more;
                box.status.textContent = choices.children.length ? '' : (common ? 'Hai bạn chưa có nhóm chung.' : 'Chưa có nhóm. Bạn có thể tạo nhóm mới.');
            }).catch(function (error) { if (box.current()) box.status.textContent = error.message; })
            .then(function () { busy = false; more.disabled = false; });
        }
        more.onclick = function () { load(true); }; load(false);
    }
    root.addEventListener('click', function (event) {
        var create = event.target.closest('[data-ig-create]');
        var add = event.target.closest('[data-ig-add-peer]'), common = event.target.closest('[data-ig-common]');
        if (create) peopleDialog(null, [], create);
        if (add) groupsDialog(Number(add.dataset.igAddPeer), add.dataset.igPeerName, false, add);
        if (common) groupsDialog(Number(common.dataset.igCommon), '', true, common);
        if (create || add || common) { var details = event.target.closest('details'); if (details) details.open = false; }
    });
    function appendMessages(messages, older) {
        var fragment = document.createDocumentFragment();
        messages.forEach(function (message) {
            if (ids.has(message.id)) return; ids.add(message.id);
            var item = node('article', 'ig-message' + (message.mine ? ' mine' : '')); item.dataset.messageId = message.id;
            // Tin ảnh (gửi từ ứng dụng): hiện ảnh, bấm mở bản gốc
            var body = node('p', '', message.type === 'image' ? undefined : message.content);
            if (message.type === 'image') {
                var link = node('a'); link.href = message.content; link.target = '_blank'; link.rel = 'noopener';
                link.setAttribute('data-chat-image', '');
                var img = node('img', 'ig-message-image'); img.src = message.content; img.alt = 'Hình ảnh'; img.loading = 'lazy';
                link.append(img); body.append(link);
            }
            item.append(node('small', '', message.mine ? 'Bạn' : message.sender_name), body, node('small', '', message.created_at));
            fragment.append(item); first = first ? Math.min(first, message.id) : message.id;
        });
        if (older) feed.prepend(fragment); else feed.append(fragment);
        Array.from(feed.children).sort(function (a, b) { return Number(a.dataset.messageId) - Number(b.dataset.messageId); }).forEach(function (item) { feed.append(item); });
    }
    function acknowledge() {
        if (!active() || !loaded || !token || !last || readBusy || last <= readThrough || !atBottom()) return;
        readBusy = true; var through = last, version = chatVersion;
        request('/' + gid + '/da-doc', {message_id: through}).then(function () {
            if (version === chatVersion) readThrough = Math.max(readThrough, through);
            document.dispatchEvent(new CustomEvent('account-counts-changed'));
        })
        .catch(function () {}).then(function () { readBusy = false; });
    }
    function loadMessages(older) {
        if (!active() || historyBusy) return Promise.resolve();
        historyBusy = true; olderButton.disabled = true;
        var version = chatVersion;
        var wasBottom = !loaded || atBottom(), height = feed.scrollHeight, top = feed.scrollTop;
        return request('/' + gid + '/tin-nhan', null, older ? {before: first} : (loaded ? {after: last} : {})).then(function (data) {
            if (!active() || version !== chatVersion) return;
            appendMessages(data.messages, older);
            if (!older) data.messages.forEach(function (message) { last = Math.max(last, message.id); });
            if (older || !loaded) olderButton.hidden = !data.has_more;
            loaded = true;
            if (older) feed.scrollTop = top + feed.scrollHeight - height;
            else if (wasBottom) feed.scrollTop = feed.scrollHeight;
            chatStatus.textContent = ''; sendForm.querySelectorAll('textarea,button').forEach(function (el) { el.disabled = sending || !token; }); acknowledge();
        }).catch(function (error) {
            if (version !== chatVersion) return;
            chatStatus.textContent = error.message;
            if (error.status === 403) { loaded = false; sendForm.querySelectorAll('textarea,button').forEach(function (el) { el.disabled = true; }); feed.textContent = ''; ids.clear(); first = 0; last = 0; readThrough = 0; }
        }).then(function () { historyBusy = false; olderButton.disabled = false; });
    }
    function applyDetail(group) {
        if (!chat || !chat.isConnected || Number(group.id) !== gid) return;
        currentGroup = group;
        chat.querySelector('[data-ig-name]').textContent = group.name;
        chat.querySelector('[data-ig-count]').textContent = group.members.length + ' thành viên';
        chat.querySelector('[data-ig-header-more]').disabled = false;
    }
    function loadDetail() {
        if (!gid) return Promise.resolve();
        var version = chatVersion;
        return request('/' + gid + '/chi-tiet').then(function (data) {
            applyDetail(data.group);
        }).catch(function (error) { if (version === chatVersion) chatStatus.textContent = error.message; });
    }
    if (chat) {
        var headerMore = chat.querySelector('[data-ig-header-more]'), headerWasOpen = false;
        headerMore.addEventListener('pointerdown', function () { headerWasOpen = menuTrigger === headerMore && menuOpen(); });
        headerMore.addEventListener('pointercancel', function () { headerWasOpen = false; });
        headerMore.addEventListener('keydown', function () { headerWasOpen = false; });
        headerMore.onclick = function () {
            if (headerWasOpen) { headerWasOpen = false; closeRowMenu(); return; }
            if (currentGroup) openRowMenu(currentGroup, headerMore);
        };
        olderButton.onclick = function () { loadMessages(true); };
        feed.addEventListener('scroll', acknowledge, {passive: true});
        sendForm.elements.content.addEventListener('keydown', function (event) {
            if (event.key !== 'Enter' || event.shiftKey || event.isComposing || event.keyCode === 229) return;
            event.preventDefault();
            sendForm.querySelector('button[type="submit"]').click();
        });
        sendForm.onsubmit = function (event) {
            event.preventDefault(); var text = sendForm.elements.content.value.trim();
            if (sending || !token || !loaded || !text) return;
            if (!pendingSend || pendingSend.text !== text) {
                var bytes = new Uint8Array(16); crypto.getRandomValues(bytes);
                pendingSend = {text: text, key: Array.from(bytes).map(function (b) { return b.toString(16).padStart(2, '0'); }).join('')};
            }
            sending = true; sendForm.querySelector('button').disabled = true;
            var version = chatVersion;
            request('/' + gid + '/gui', {content: text, client_message_id: pendingSend.key}).then(function (data) {
                if (version !== chatVersion) return;
                appendMessages([data.message], false);
                if (sendForm.elements.content.value.trim() === text) sendForm.elements.content.value = '';
                pendingSend = null; feed.scrollTop = feed.scrollHeight; chatStatus.textContent = ''; acknowledge(); loadGroups(false);
            }).catch(function (error) { if (version === chatVersion) chatStatus.textContent = error.message + ' Nội dung vẫn được giữ để thử lại.'; })
            .then(function () { sending = false; sendForm.querySelector('button').disabled = !loaded || !token; });
        };
        if (gid) loadDetail();
    }
    function refresh() { if (!document.hidden) { loadGroups(false); if (active()) loadDetail(); } }
    loadGroups(false).then(function () { if (chat && gid) loadMessages(false); });
    setInterval(function () { if (active()) loadMessages(false); }, 4000);
    setInterval(function () { if ((!dialog || !dialog.open) && !menuOpen()) refresh(); }, 12000);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) { refresh(); if (chat && gid) loadMessages(false); } });
    if (pane) new MutationObserver(function () { updateSelection(); if (!pane.hidden) { loadMessages(false); loadDetail(); } }).observe(pane, {attributes: true, attributeFilter: ['hidden']});
    }
    document.querySelectorAll('.tk-ms[data-private-groups-api], #chat-widget[data-private-groups-api]').forEach(function (root) { if (Number(root.dataset.privateUser)) mount(root); });
})();
