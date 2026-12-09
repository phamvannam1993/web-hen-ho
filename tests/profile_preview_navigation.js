// Run: node tests/profile_preview_navigation.js. No real accounts or payments.
const fs = require('fs'), vm = require('vm'), assert = require('assert');
const events = {}, navigation = [], requests = [];
function element() {
    return {dataset: {}, children: [], textContent: '', append(...items) { this.children.push(...items); },
        setAttribute() {}, replaceChildren() { this.children = []; }, addEventListener() {}};
}
const body = element(), status = element(), buy = element(), close = element(), cancel = element();
let opens = 0;
const dialog = Object.assign(element(), {open: false, dataset: {base: '/', selfId: '1', selfSlug: 'me'},
    querySelector(selector) { return {'[data-preview-body]':body,'[data-preview-status]':status,
        '[data-preview-buy]':buy,'[data-preview-close]':close,'[data-preview-cancel]':cancel}[selector]; },
    showModal() { this.open = true; opens++; }, close() { this.open = false; }});
const basePreview = {logged_in: true, purchased: false, charge_enabled: true, cost: 20, balance: 100, slug: 'member',
    url: '/user/member', name: 'Member', age: 30, province: 'Hà Nội'};
let response = {ok: true, preview: {...basePreview, purchased: true, cost: 0}};
let fetchImpl = async () => ({ok: true, json: async () => response});
vm.runInNewContext(fs.readFileSync('assets/site/js/profile-preview.js', 'utf8'), {
    document: {getElementById() { return dialog; }, createElement: element,
        addEventListener(type, fn) { events[type] = fn; }},
    location: {assign(url) { navigation.push(url); }},
    fetch(url, options) { requests.push({url, options}); return fetchImpl(url, options); }, URLSearchParams
});
function click(slug) {
    const trigger = {dataset: {profilePreview: slug}};
    events.click({target: {closest(selector) { return selector === '[data-profile-preview]' ? trigger : null; }},
        preventDefault() {}, stopPropagation() {}});
}
async function flush() { for (let i = 0; i < 16; i++) await Promise.resolve(); }
(async () => {
    click('member'); await flush();
    assert.deepEqual(navigation, ['/user/member']);
    assert.equal(opens, 0, 'Purchased profile never flashes a popup');
    assert(requests.every(r => r.url.endsWith('/preview')), 'Revisiting never calls the purchase endpoint');
    navigation.length = 0;
    response = {ok:true, preview:{...basePreview, charge_enabled:false, cost:0}};
    click('member'); await flush();
    assert.deepEqual(navigation, ['/user/member'], 'Profiles with monetization disabled open directly');
    assert.equal(opens, 0, 'Free profiles never flash a popup');
    navigation.length = 0;
    response = {ok:true, preview:{...basePreview, charge_enabled:false, cost:0, logged_in:false}};
    click('member'); await flush();
    assert.deepEqual(navigation, ['/dang-nhap?next=user%2Fmember'], 'Guests sign in to access free profile details');
    assert.equal(opens, 0, 'Guests do not see a payment popup for free profiles');
    assert(requests.every(r => r.url.endsWith('/preview')), 'Free profiles never submit a purchase');
    navigation.length = 0;
    response = {ok: true, preview: {...basePreview}};
    click('member'); await flush();
    assert(dialog.open && !buy.disabled, 'Unpaid profile still asks for explicit confirmation');
    assert.equal(navigation.length, 0);
    response = {ok: true, preview: {...basePreview, logged_in: false, purchased: true}};
    click('member'); await flush();
    assert.equal(navigation.length, 0, 'Only authenticated purchased access skips preview');
    assert(dialog.open);
    fetchImpl = async () => ({ok:false,status:403,json:async () => ({ok:false,message:'Không thể xem hồ sơ này.'})});
    click('member'); await flush();
    assert.equal(status.textContent, 'Không thể xem hồ sơ này.');
    assert.equal(navigation.length, 0, 'Permission/network errors cannot navigate');
    let resolveOld;
    fetchImpl = () => new Promise(resolve => { resolveOld = resolve; });
    click('old-paid-profile');
    fetchImpl = async () => ({ok: true, json: async () => ({ok:true, preview:{...basePreview}})});
    click('new-profile'); await flush();
    resolveOld({ok:true, json:async()=>({ok:true, preview:{...basePreview,purchased:true,url:'/user/old'}})});
    await flush();
    assert.equal(navigation.length, 0, 'Stale purchased response cannot override the latest profile');

    function html(code) {
        return {ok:code < 400, status:code, json:async () => { throw new SyntaxError('Unexpected token \'<\', "<!doctype "... is not valid JSON'); }};
    }
    function success(preview = basePreview) {
        return {ok:true, status:200, json:async () => ({ok:true, preview:{...preview}})};
    }
    let attempts = 0;
    fetchImpl = async () => ++attempts === 1 ? html(502) : success();
    click('member'); await flush();
    assert.equal(attempts, 2, 'Temporary HTML error retries preview once');
    assert.equal(status.textContent, '');
    assert(!buy.disabled);
    assert.equal(requests.at(-1).options.headers.Accept, 'application/json');

    attempts = 0;
    fetchImpl = async () => { attempts++; return html(200); };
    click('member'); await flush();
    assert.equal(attempts, 2, 'Even HTML with status 200 has a bounded retry');
    assert(!status.textContent.includes('Unexpected token') && !status.textContent.includes('doctype'));
    assert.equal(buy.textContent, 'Thử lại');
    assert(!buy.disabled, 'Failed preview can be retried without closing the popup');
    fetchImpl = async () => success();
    await buy.onclick();
    assert.equal(status.textContent, '');
    assert(!buy.disabled);

    for (const code of [401,403,404,429]) {
        attempts = 0;
        fetchImpl = async () => { attempts++; return html(code); };
        click('member'); await flush();
        assert.equal(attempts, 1, `HTTP ${code} is not automatically retried`);
        assert(!status.textContent.includes('Unexpected token'));
        assert.equal(buy.disabled, code !== 429, 'Only rate limits offer a manual retry');
    }
    attempts = 0;
    fetchImpl = async () => { attempts++; return {ok:true,status:200,json:async () => null}; };
    click('member'); await flush();
    assert.equal(attempts, 2);
    assert.equal(buy.textContent, 'Thử lại', 'Invalid JSON structure is recoverable');

    attempts = 0;
    fetchImpl = async () => { if (++attempts === 1) throw new TypeError('Failed to fetch'); return success(); };
    click('member'); await flush();
    assert.equal(attempts, 2, 'Temporary network failure retries preview');
    assert.equal(status.textContent, '');

    for (const failure of ['html', 'network', 'invalid-url']) {
        fetchImpl = async () => success();
        click('member'); await flush();
        const start = requests.length;
        fetchImpl = async () => {
            if (failure === 'network') throw new TypeError('Failed to fetch');
            if (failure === 'invalid-url') return {ok:true,status:200,json:async () => ({ok:true})};
            return html(503);
        };
        await buy.onclick();
        assert.equal(requests.length - start, 1, 'An uncertain purchase is never automatically submitted again');
        assert.equal(requests.at(-1).options.method, 'POST');
        assert.equal(buy.textContent, 'Thử lại');
        assert(!buy.disabled);
        assert(status.textContent.includes('kiểm tra quyền xem'));
        fetchImpl = async () => success({...basePreview, purchased:true});
        await buy.onclick();
        assert(requests.at(-1).url.endsWith('/preview'), 'Retry verifies access before another payment');
        assert.equal(requests.length - start, 2);
        assert.equal(navigation.pop(), '/user/member', 'A completed purchase is recovered by checking access');
    }
    console.log('PASS: profile navigation, stale responses, HTML/network errors, bounded retries and uncertain purchase recovery.');
})().catch(error => { console.error(error); process.exit(1); });
