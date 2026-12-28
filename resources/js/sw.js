self.addEventListener('push', (event) => {
  let message = {};
  try { message = event.data ? event.data.json() : {}; } catch (e) { message = {}; }

  const title = message.title || 'Bale';
  const url = message.data && message.data.url;

  event.waitUntil(self.registration.showNotification(title, {
    body: message.body || '',
    icon: message.icon || '/favicon.ico',
    badge: message.badge || '/favicon.ico',
    tag: message.tag,
    renotify: Boolean(message.tag),
    data: { url },
  }));
});

self.addEventListener('notificationclick', (event) => {
  event.notification.close();

  const url = event.notification.data && event.notification.data.url;
  if (!url) return;

  event.waitUntil((async () => {
    const clients = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });

    for (const client of clients) {
      if ('focus' in client) {
        await client.navigate(url);
        return client.focus();
      }
    }

    return self.clients.openWindow(url);
  })());
});
