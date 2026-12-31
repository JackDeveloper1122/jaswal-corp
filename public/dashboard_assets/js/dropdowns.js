// Turns every <select> on the site into the same clean dropdown (Slim Select).
// The real <select> stays on the page, so forms, validation and change events work as before.
// Add class="native-select" to leave one as it is.
(function () {
    const SKIP = '.native-select, .swal2-container select, .dataTables_length select';
    const SEARCH_FROM = 8; // show the search box only when the list is long enough to need it
    const nativeValue = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'value');

    const chosen = select => [...select.options].filter(o => o.selected).map(o => o.value);

    function refresh(select) {
        const main = select.slim && select.slim.render.main.main;
        if (!main) return;
        main.classList.toggle('is-empty', chosen(select).every(v => v === ''));
        main.classList.remove('is-missing');
    }

    // Shows the <select>'s current value after code (not the user) changed it.
    function sync(select) {
        if (!select.slim) return;
        select.slim.setSelected(chosen(select), false);
        refresh(select);
    }

    function enhance(select) {
        if (select.slim || select.matches(SKIP)) return;

        const firstOption = select.options[0];
        const placeholder = select.dataset.placeholder
            || (firstOption && firstOption.value === '' ? firstOption.text.trim() : '')
            || (select.multiple ? 'Select one or more' : 'Select');

        const slim = new SlimSelect({
            select,
            settings: {
                showSearch: select.options.length >= SEARCH_FROM,
                searchPlaceholder: 'Search...',
                searchText: 'No matches found',
                placeholderText: placeholder,
                closeOnSelect: !select.multiple,
                allowDeselect: select.multiple,
                contentLocation: select.closest('.modal') || document.body,
                contentPosition: 'fixed',
                ariaLabel: (select.labels && select.labels[0] && select.labels[0].innerText.trim()) || placeholder,
            },
        });

        // Keep the real field focusable, so "please fill in this field" still works on required ones.
        select.classList.add('has-dropdown');
        if (getComputedStyle(select.parentElement).position === 'static') {
            select.parentElement.style.position = 'relative';
        }

        const main = slim.render.main.main;
        let validating = false;
        select.addEventListener('invalid', () => {
            validating = true;
            main.classList.add('is-missing');
            setTimeout(() => { validating = false; }, 300);
        });
        select.addEventListener('focus', () => { if (!validating) main.focus(); });
        select.addEventListener('change', () => refresh(select));

        // Code that sets select.value = '...' updates the visible dropdown too.
        Object.defineProperty(select, 'value', {
            configurable: true,
            get() { return nativeValue.get.call(this); },
            set(v) { nativeValue.set.call(this, v); sync(this); },
        });

        // A list that opened upwards stays attached to the field as searching makes it shorter.
        slim.render.content.search.input.addEventListener('input', () => setTimeout(() => {
            if (main.classList.contains('ss-open-above')) slim.render.moveContentAbove();
        }, 130));
        refresh(select);
    }

    const enhanceAll = root => root.querySelectorAll('select').forEach(enhance);

    // jQuery's .val() sets the options directly, so it needs the same treatment.
    if (window.jQuery) {
        const hook = jQuery.valHooks.select;
        const originalSet = hook.set;
        hook.set = function (el, value) {
            const result = originalSet.call(this, el, value);
            sync(el);
            return result;
        };
    }

    document.addEventListener('reset', e => {
        setTimeout(() => e.target.querySelectorAll('select').forEach(sync));
    }, true);

    // Follow the field while any part of the page scrolls.
    document.addEventListener('scroll', e => {
        if (e.target.classList && e.target.classList.contains('ss-list')) return;
        document.querySelectorAll('select.has-dropdown').forEach(s => {
            if (s.slim && s.slim.settings.isOpen) s.slim.render.moveContent();
        });
    }, true);

    // Escape closes an open list first, before it closes the popup the list is in.
    document.addEventListener('keydown', e => {
        if (e.key !== 'Escape') return;
        const open = [...document.querySelectorAll('select.has-dropdown')].filter(s => s.slim && s.slim.settings.isOpen);
        if (!open.length) return;
        e.preventDefault();
        e.stopPropagation();
        open.forEach(s => s.slim.close());
    }, true);

    window.closeDropdowns = () => document.querySelectorAll('select.has-dropdown').forEach(s => s.slim && s.slim.close());

    function start() {
        enhanceAll(document);
        new MutationObserver(mutations => {
            for (const m of mutations) {
                for (const node of m.addedNodes) {
                    if (node.nodeType !== 1) continue;
                    if (node.matches('select')) enhance(node);
                    else enhanceAll(node);
                }
                // A removed row takes its open list and listeners with it.
                for (const node of m.removedNodes) {
                    if (node.nodeType !== 1) continue;
                    const gone = node.matches('select') ? [node] : [...node.querySelectorAll('select.has-dropdown')];
                    gone.forEach(s => { if (s.slim && !document.contains(s)) { s.slim.render.content.main.remove(); } });
                }
            }
        }).observe(document.body, { childList: true, subtree: true });
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
    else start();
})();
