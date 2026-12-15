const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

const template = fs.readFileSync('resources/views/components/page-loader.blade.php', 'utf8');
const script = template.match(/<script>\s*([\s\S]*?)<\/script>/)[1];

function setup() {
    const listeners = {};
    let dialog;
    class Element {
        constructor() { this.isConnected = true; this.disabled = false; }
        closest() { return this; }
        getAttribute() { return '¿Confirmar esta acción?'; }
        focus() {}
    }
    class Dialog extends Element {
        constructor() {
            super(); this.events = {}; this.style = {}; this.children = {};
            this.children['#multiverse-confirm-message'] = {};
            for (const selector of ['[data-confirm-cancel]', '[data-confirm-accept]']) {
                this.children[selector] = { addEventListener: (_, fn) => { this.children[selector].click = fn; }, focus() {} };
            }
        }
        setAttribute() {}
        querySelector(selector) { return this.children[selector]; }
        addEventListener(type, fn) { this.events[type] = fn; }
        showModal() { this.open = true; }
        close() { this.open = false; this.events.close(); }
        remove() {}
    }
    const document = {
        addEventListener(name, fn) { listeners[name] = fn; },
        createElement() { dialog = new Dialog(); return dialog; },
        body: { append() {} },
    };
    const context = { document, window: {}, Element, HTMLDialogElement: Dialog };
    vm.runInNewContext(script, context);
    let actions = 0;
    let nativePrompts = 0;
    const control = new Element();
    control.__livewire_confirm = () => { nativePrompts++; };
    control.click = () => {
        const event = { target: control, preventDefault() {}, stopImmediatePropagation() {} };
        listeners.click(event);
        if (event.stopped) return;
        control.__livewire_confirm(() => { actions++; });
    };
    const trigger = () => {
        const event = { target: control, stopped: false, preventDefault() { this.stopped = true; }, stopImmediatePropagation() { this.stopped = true; } };
        listeners.click(event);
        if (!event.stopped) control.__livewire_confirm(() => { actions++; });
        return event;
    };
    return { trigger, control, getDialog: () => dialog, actions: () => actions, nativePrompts: () => nativePrompts, listeners };
}

test('cancelar no ejecuta la acción original', () => {
    const env = setup();
    env.trigger();
    env.getDialog().querySelector('[data-confirm-cancel]').click();
    assert.equal(env.actions(), 0);
    assert.equal(env.nativePrompts(), 0);
});

test('confirmar ejecuta la acción original una sola vez', () => {
    const env = setup();
    env.trigger();
    env.getDialog().querySelector('[data-confirm-accept]').click();
    assert.equal(env.actions(), 1);
    assert.equal(env.nativePrompts(), 0);
});

test('una acción deshabilitada no abre un diálogo', () => {
    const env = setup();
    env.control.disabled = true;
    env.trigger();
    assert.equal(env.getDialog(), undefined);
});
