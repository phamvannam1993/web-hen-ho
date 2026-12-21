// Run: node tests/account_setting_toggles.js. No real accounts or requests.
const fs = require('fs'), vm = require('vm'), assert = require('assert');
function form(field, checked) {
    const toggle = {name:field, checked, disabled:false, addEventListener(type, callback) { this.change = callback; }};
    const status = {textContent:''};
    return {action:'/settings/'+field, toggle, status,
        querySelector(selector) { return selector === 'input[role="switch"]' ? toggle : status; }};
}
const earnings = form('charge_enabled', false), visibility = form('profile_visible', true);
const requests = [];
let result = {ok:true, enabled:false}, responseOk = true;
class FormDataFixture {
    constructor(form) { this.field = form.toggle.name; this.value = form.toggle.checked ? '1' : null; this.disabledAtCreation = form.toggle.disabled; }
}
const fetchFixture = async (url, options) => {
    requests.push({url, body:options.body});
    return {ok:responseOk, json:async()=>result};
};
vm.runInNewContext(fs.readFileSync('assets/site/js/account-earnings.js', 'utf8'), {
    document:{querySelectorAll:()=>[earnings, visibility]},
    window:{fetch:fetchFixture, FormData:FormDataFixture}, fetch:fetchFixture, FormData:FormDataFixture
});
async function flush() { for(let i=0;i<15;i++) await Promise.resolve(); }
(async()=>{
    visibility.toggle.checked = false;
    visibility.toggle.change();
    assert(visibility.toggle.disabled);
    assert(!earnings.toggle.disabled);
    await flush();
    assert(!visibility.toggle.checked && !visibility.toggle.disabled);
    assert.equal(requests[0].body.field, 'profile_visible');
    assert.equal(requests[0].body.value, null);
    assert(!requests[0].body.disabledAtCreation, 'Build form data before disabling input');
    responseOk = false;
    visibility.toggle.checked = true;
    visibility.toggle.change();
    await flush();
    assert(!visibility.toggle.checked && !visibility.toggle.disabled, 'Failure restores previous saved visibility');
    assert(visibility.status.textContent.includes('Chưa lưu được'));
    responseOk = true; result = {ok:true, enabled:true};
    earnings.toggle.checked = true;
    earnings.toggle.change();
    await flush();
    assert(earnings.toggle.checked && !visibility.toggle.checked, 'Earnings and visibility remain independent');
    assert.equal(requests[2].body.field, 'charge_enabled');
    assert.equal(requests[2].body.value, '1');
    visibility.toggle.checked = true;
    visibility.toggle.change();
    await flush();
    assert(visibility.toggle.checked && visibility.status.textContent === '', 'Retry can restore visibility');
    console.log('PASS: independent setting toggles, correct payloads, pending state, rollback on error and retry.');
})().catch(error=>{console.error(error);process.exitCode=1;});
