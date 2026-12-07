self.addEventListener('push', function (event) {
    event.waitUntil(handlePush());
});

async function handlePush() {
    let title = 'Jaswal Corp';
    let body = 'You have a new notification.';
    let url = '/';
    let tag = 'app-notification';

    try {
        const response = await fetch('/notifications', {
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' },
        });
        if (response.ok) {
            const data = await response.json();
            const latest = data.notifications && data.notifications[0];
            if (latest) {
                title = latest.title || title;
                body = latest.body || body;
                url = latest.open_url || url;
                tag = 'app-notification-' + latest.id;
            }
        }
    } catch (e) {
        // network failure or expired session — fall back to the generic notification above
    }

    await self.registration.showNotification(title, {
        body: body,
        tag: tag,
        renotify: true,
        data: { url: url },
    });
}

self.addEventListener('notificationclick', function (event) {
    event.notification.close();
    const url = (event.notification.data && event.notification.data.url) || '/';

    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (windowClients) {
            for (const client of windowClients) {
                if (client.url === url && 'focus' in client) {
                    return client.focus();
                }
            }
            if (clients.openWindow) {
                return clients.openWindow(url);
            }
        })
    );
});
