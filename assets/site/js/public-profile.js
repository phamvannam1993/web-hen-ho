(function () {
    'use strict';
    var root = document.querySelector('[data-public-profile]');
    if (!root) return;
    var profileName = root.querySelector('.profile-headline h1');
    if (profileName) {
        var nameFrame, nameWidth;
        function fitProfileName() {
            profileName.style.removeProperty('font-size');
            var available = profileName.clientWidth;
            if (!available) return;
            var maximum = parseFloat(window.getComputedStyle(profileName).fontSize);
            var range = document.createRange();
            range.selectNodeContents(profileName);
            if (range.getBoundingClientRect().width <= available) return;
            var low = 1, high = maximum;
            for (var step = 0; step < 12; step++) {
                var size = (low + high) / 2;
                profileName.style.fontSize = size + 'px';
                if (range.getBoundingClientRect().width <= available) low = size;
                else high = size;
            }
            profileName.style.fontSize = (Math.floor(low * 10) / 10) + 'px';
        }
        function scheduleNameFit() {
            window.cancelAnimationFrame(nameFrame);
            nameFrame = window.requestAnimationFrame(fitProfileName);
        }
        if (window.ResizeObserver) {
            new ResizeObserver(function (entries) {
                var width = entries[0].contentRect.width;
                if (width === nameWidth) return;
                nameWidth = width;
                scheduleNameFit();
            }).observe(profileName);
        }
        window.addEventListener('resize', scheduleNameFit);
        if (document.fonts) {
            document.fonts.ready.then(scheduleNameFit);
            document.fonts.addEventListener('loadingdone', scheduleNameFit);
        }
        fitProfileName();
    }
    var tabs = Array.from(root.querySelectorAll('[data-profile-tab]'));
    function selectTab(tab) {
        tabs.forEach(function (item) {
            var selected = item === tab;
            item.setAttribute('aria-selected', String(selected));
            item.tabIndex = selected ? 0 : -1;
            document.getElementById(item.getAttribute('aria-controls')).hidden = !selected;
        });
    }
    tabs.forEach(function (tab, index) {
        tab.addEventListener('click', function () { selectTab(tab); });
        tab.addEventListener('keydown', function (event) {
            var next;
            if (event.key === 'ArrowRight') next = (index + 1) % tabs.length;
            if (event.key === 'ArrowLeft') next = (index + tabs.length - 1) % tabs.length;
            if (event.key === 'Home') next = 0;
            if (event.key === 'End') next = tabs.length - 1;
            if (next === undefined) return;
            event.preventDefault(); selectTab(tabs[next]); tabs[next].focus();
        });
    });
    // Keep one copy of personal details when the layout changes.
    var mobile = window.matchMedia('(max-width: 900px)');
    var about = root.querySelector('#pp-about');
    var mobileDetails = ['.pp-basic'].map(function (selector) {
        var node = root.querySelector(selector);
        if (!node) return null;
        var marker = document.createComment('profile desktop position');
        node.before(marker);
        return {node: node, marker: marker};
    }).filter(Boolean);
    function arrangeProfile() {
        mobileDetails.forEach(function (item) {
            if (mobile.matches) about.appendChild(item.node);
            else item.marker.after(item.node);
        });
        if (mobile.matches) {
            var basic = about.querySelector('.pp-basic');
            if (basic) about.prepend(basic);
        }
    }
    arrangeProfile();
    mobile.addEventListener('change', arrangeProfile);
    selectTab(root.querySelector('[data-profile-tab="about"]'));
    var shareStatusTimer;
    function showShareStatus(message) {
        var status = root.querySelector('[data-profile-share-status]');
        window.clearTimeout(shareStatusTimer);
        status.textContent = message;
        status.classList.add('is-visible');
        shareStatusTimer = window.setTimeout(function () {
            status.classList.remove('is-visible');
        }, 1800);
    }
    root.querySelector('[data-profile-share]').addEventListener('click', async function () {
        try {
            await navigator.clipboard.writeText(window.location.href);
            showShareStatus('Đã sao chép liên kết hồ sơ');
        } catch (error) {
            showShareStatus('Không thể sao chép liên kết');
        }
    });
}());
