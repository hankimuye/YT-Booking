/*
 * Original YT Booking local collection for the native YOOtheme 5.0.60 library
 * tab events. No DOM injection, vendor modification or remote library calls.
 */
(() => {
    'use strict';
    const data = window.ytBookingPresetData;
    if (!data || data.format !== 'yt-booking-poc02c-presets-v1' ||
        typeof data.tab !== 'string' || !data.element?.node || !data.layout?.node ||
        window.ytBookingPresetTabsRegistered) return;

    const createTab = (preset, eventName) => ({
        name: data.tab,
        ytbPresetId: preset.id,
        component: {
            props: {builder: Object},
            render(h) {
                return h('div', {class: 'uk-padding-small uk-text-left'}, [
                    h('div', {class: 'uk-card uk-card-default uk-card-body uk-card-small'}, [
                        h('h3', {class: 'uk-card-title'}, preset.title),
                        h('p', preset.description),
                        h('button', {
                            class: 'uk-button uk-button-primary',
                            attrs: {type: 'button'},
                            on: {click: () => this.$emit(eventName, JSON.parse(JSON.stringify(preset.node)))}
                        }, preset.action)
                    ])
                ]);
            }
        }
    });

    // The event bus carries the earlier listeners' returned array in event.result.
    // Append to a new array; never replace other plugins' tabs or mutate their array.
    const addTab = (event, tab) => {
        const previous = event.result;
        if (previous !== undefined && !Array.isArray(previous)) return;
        const tabs = previous || [];
        if (tabs.some(item => item && (item.ytbPresetId === tab.ytbPresetId || item.name === tab.name))) return;
        return [...tabs, tab];
    };
    const element = createTab(data.element, 'resolve');
    const layout = createTab(data.layout, 'select');
    let attempts = 0;
    const register = () => {
        if (window.ytBookingPresetTabsRegistered) return;
        const events = window.Vue?.events;
        if (!events || typeof events.on !== 'function' || typeof events.off !== 'function') {
            if (++attempts < 150) window.setTimeout(register, 100);
            return;
        }
        const elementHandler = event => addTab(event, element);
        const layoutHandler = (event, node) => {
            if (node?.type === 'layout') return addTab(event, layout);
        };
        try {
            events.on('elementsModalTabs', elementHandler, -100);
            events.on('layoutsModalTabs', layoutHandler, -100);
            window.ytBookingPresetTabsRegistered = true;
        } catch (_) {
            // Do not partially register or attempt to patch an unsupported version.
            events.off('elementsModalTabs', elementHandler);
            events.off('layoutsModalTabs', layoutHandler);
        }
    };
    register();
})();
