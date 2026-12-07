(function () {
    if (!('serviceWorker' in navigator) || !('PushManager' in window)) return;

    const wrapper = document.getElementById('notifBellDropdown');
    const btn = document.getElementById('enablePushBtn');
    if (!wrapper || !btn) return;

    const vapidKey = wrapper.dataset.vapidKey;
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const MODAL_SEEN_KEY = 'pushModalDismissed';
    const BAR_SESSION_KEY = 'pushBarDismissedThisSession';

    function urlBase64ToUint8Array(base64String) {
        const padding = '='.repeat((4 - base64String.length % 4) % 4);
        const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
        const rawData = atob(base64);
        const output = new Uint8Array(rawData.length);
        for (let i = 0; i < rawData.length; ++i) output[i] = rawData.charCodeAt(i);
        return output;
    }

    function setButtonState() {
        if (Notification.permission === 'granted') {
            btn.classList.add('d-none');
        } else if (Notification.permission === 'denied') {
            btn.classList.remove('d-none');
            btn.classList.add('disabled');
            btn.title = 'Notifications blocked — enable them in your browser site settings';
        } else {
            btn.classList.remove('d-none', 'disabled');
            btn.title = 'Enable browser notifications';
        }
    }

    async function subscribe() {
        const permission = await Notification.requestPermission();
        setButtonState();
        if (permission !== 'granted') {
            return false;
        }

        try {
            const reg = await navigator.serviceWorker.ready;
            const sub = await reg.pushManager.subscribe({
                userVisibleOnly: true,
                applicationServerKey: urlBase64ToUint8Array(vapidKey),
            });
            const json = sub.toJSON();

            await fetch('/push-subscriptions', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    endpoint: sub.endpoint,
                    p256dh: json.keys.p256dh,
                    auth: json.keys.auth,
                }),
            });
            return true;
        } catch (err) {
            // subscribe failed (e.g. HTTPS requirement unmet) — leave button visible for retry
            return false;
        }
    }

    navigator.serviceWorker.register('/sw.js').catch(function () {});
    setButtonState();

    btn.addEventListener('click', function (e) {
        e.preventDefault();
        if (Notification.permission === 'denied') return;
        subscribe();
    });

    if (Notification.permission !== 'default') return;

    // --- Top bar (shown from the second visit onward, once the modal has
    // been seen once — the persistent, lower-friction reminder professional
    // CRMs use after the first modal prompt is dismissed). ---
    const barEl = document.getElementById('pushTopBar');

    function showBar() {
        if (!barEl) return;
        barEl.classList.remove('d-none');
        document.body.style.paddingTop = barEl.offsetHeight + 'px';
    }

    function hideBar() {
        if (!barEl) return;
        barEl.classList.add('d-none');
        document.body.style.paddingTop = '';
    }

    if (barEl) {
        const barEnableBtn = document.getElementById('pushTopBarEnableBtn');
        const barCloseBtn = document.getElementById('pushTopBarCloseBtn');

        if (barEnableBtn) {
            barEnableBtn.addEventListener('click', async function () {
                barEnableBtn.disabled = true;
                const ok = await subscribe();
                if (ok) hideBar();
                barEnableBtn.disabled = false;
            });
        }

        if (barCloseBtn) {
            barCloseBtn.addEventListener('click', function () {
                hideBar();
                try { sessionStorage.setItem(BAR_SESSION_KEY, '1'); } catch (e) {}
            });
        }
    }

    let barDismissedThisSession = false;
    try { barDismissedThisSession = sessionStorage.getItem(BAR_SESSION_KEY) === '1'; } catch (e) {}

    let modalSeen = false;
    try { modalSeen = localStorage.getItem(MODAL_SEEN_KEY) === '1'; } catch (e) {}

    if (modalSeen) {
        if (!barDismissedThisSession) showBar();
        return;
    }

    // --- First-ever visit: the friendly modal prompt. ---
    const modalEl = document.getElementById('enablePushModal');
    if (modalEl && typeof bootstrap !== 'undefined') {
        setTimeout(function () {
            const modal = new bootstrap.Modal(modalEl);
            modal.show();

            const enableBtn = document.getElementById('pushPromptEnableBtn');

            if (enableBtn) {
                enableBtn.addEventListener('click', async function () {
                    enableBtn.disabled = true;
                    await subscribe();
                    modal.hide();
                });
            }

            // Covers every dismissal path (Maybe Later, backdrop click,
            // Escape key) in one place. Marks the modal as seen so future
            // visits show the top bar instead of the modal again.
            modalEl.addEventListener('hidden.bs.modal', function () {
                try { localStorage.setItem(MODAL_SEEN_KEY, '1'); } catch (e) {}
                if (Notification.permission === 'default') {
                    showBar();
                }
            }, { once: true });
        }, 1500);
    }
})();
