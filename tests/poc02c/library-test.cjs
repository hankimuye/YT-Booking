const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');
const root = path.resolve(__dirname, '../../yt-booking/yootheme/presets');
const code = fs.readFileSync(path.join(root, 'library.js'), 'utf8');
const manifest = JSON.parse(fs.readFileSync(path.join(root, 'manifest.json'), 'utf8'));
const data = {format: manifest.format, tab: 'YT Booking'};
for (const k of ['element', 'layout']) data[k] = {...manifest[k], title: k, description: 'demo', action: 'Insert'};
const normalized = v => JSON.parse(JSON.stringify(v));
let checks = 0;
const test = (label, fn) => { fn(); checks++; console.log('PASS', label); };
function setup({delay=false, fail=false, payload=data}={}) {
    const listeners = new Map(), pending = [];
    const events = {
        on(name, fn, priority) {
            if (fail && name === 'layoutsModalTabs') throw new Error('test failure');
            listeners.set(name, {fn, priority});
        },
        off(name, fn) { if (listeners.get(name)?.fn === fn) listeners.delete(name); }
    };
    const window = {ytBookingPresetData: payload, setTimeout: fn=>pending.push(fn)};
    if (!delay) window.Vue = {events};
    const run = () => vm.runInNewContext(code, {window});
    run();
    return {window, events, listeners, pending, run};
}
const x = setup();
const hooks = x.listeners;
test('register one native hook per library with low priority', () => {
    assert.equal(hooks.size,2);
    for(const n of ['elementsModalTabs','layoutsModalTabs']) assert.equal(hooks.get(n).priority,-100);
});
const element = hooks.get('elementsModalTabs').fn, layout = hooks.get('layoutsModalTabs').fn;
const first = element({});
test('element collection descriptor',()=>{assert.equal(first.length,1);assert.equal(first[0].name,'YT Booking'); assert.equal(first[0].ytbPresetId, data.element.id);});
test('preserve other extension tab and do not mutate original array',()=>{
    const others=[{name:'Another tab'}]; const result=element({result:others});
    assert.equal(others.length,1);assert.equal(result.length,2);assert.equal(result[0],others[0]);
});
test('refuse duplicate or incompatible prior event result',()=>{
    assert.equal(element({result:first}),undefined);
    assert.equal(element({result:{unexpected:true}}),undefined);
});
test('layout only in native root layout context',()=>{
    assert.equal(layout({}, {type:'layout'})[0].ytbPresetId,data.layout.id);
    for(const node of [{type:'fragment'},{type:'section'},undefined]) assert.equal(layout({},node),undefined);
});
const h=(tag, attrs, children)=>({tag,attrs,children});
const insert=(tab)=> {
    const emitted=[];
    const rendered=tab.component.render.call({$emit:(...args)=>emitted.push(args)},h);
    const button=rendered.children[0].children[2];
    assert.equal(button.tag,'button');
    assert.equal(button.attrs.attrs.type,'button');
    button.attrs.on.click(); button.attrs.on.click();
    return emitted;
};
test('element native resolve click emits fresh node without persistence',()=>{
    const ev=insert(first[0]);assert.equal(ev[0][0],'resolve');
    assert.deepEqual(normalized(ev[0][1]),data.element.node);
    ev[0][1].props.heading='edited';
    assert.deepEqual(normalized(ev[1][1]),data.element.node);
});
test('layout native select click, fresh deep clone including dynamic source',()=>{
    const ev=insert(layout({}, {type:'layout'})[0]);
    assert.equal(ev[0][0],'select');assert.deepEqual(normalized(ev[0][1]),data.layout.node);
    ev[0][1].children[0].children.length=0;
    assert.deepEqual(normalized(ev[1][1]),data.layout.node);
});
test('duplicate script evaluation is idempotent',()=>{x.run();assert.equal(hooks.get('elementsModalTabs').fn,element);assert.equal(hooks.size,2);});
test('delayed Vue initialization works',()=>{const y=setup({delay:true});assert.equal(y.listeners.size,0);y.window.Vue={events:y.events};y.pending.shift()();assert.equal(y.listeners.size,2);});
test('unsupported editor retry bounded',()=>{const y=setup({delay:true});let steps=0;while(y.pending.length){y.pending.shift()();steps++;assert.ok(steps<150);}assert.equal(y.listeners.size,0);assert.equal(steps,149);});
test('partial hook failure rolls back only own listeners',()=>{const y=setup({fail:true});assert.equal(y.listeners.size,0);assert.equal(y.window.ytBookingPresetTabsRegistered,undefined);});
test('missing or incompatible payload fails closed',()=>{assert.equal(setup({payload:{}}).listeners.size,0);assert.equal(setup({payload:null}).listeners.size,0);});
console.log(checks+' mocked event/render checks passed (not actual browser or YOOtheme runtime).');
