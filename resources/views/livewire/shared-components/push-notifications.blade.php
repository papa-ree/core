<div>
    @if ($vapidPublicKey !== '')
        <div
            x-data="{
                supported: 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window,
                subscribed: false,
                busy: false,

                init() {
                    if (! this.supported) { return; }

                    navigator.serviceWorker.ready
                        .then(async (registration) => {
                            this.subscribed = Boolean(await registration.pushManager.getSubscription());
                        })
                        .catch(() => {});
                },

                decode(key) {
                    const padding = '='.repeat((4 - key.length % 4) % 4);
                    const raw = atob((key + padding).replace(/-/g, '+').replace(/_/g, '/'));

                    return Uint8Array.from(raw, (char) => char.charCodeAt(0));
                },

                async toggle() {
                    if (! this.supported || this.busy) { return; }
                    this.busy = true;

                    try {
                        const registration = await navigator.serviceWorker.ready;
                        const existing = await registration.pushManager.getSubscription();

                        if (existing) {
                            await $wire.deleteSubscription(existing.endpoint);
                            await existing.unsubscribe();
                            this.subscribed = false;
                            return;
                        }

                        if (await Notification.requestPermission() !== 'granted') { return; }

                        const subscription = await registration.pushManager.subscribe({
                            userVisibleOnly: true,
                            applicationServerKey: this.decode(@js($vapidPublicKey)),
                        });

                        await $wire.saveSubscription(subscription.toJSON());
                        this.subscribed = true;
                    } catch (error) {
                        this.subscribed = false;
                    } finally {
                        this.busy = false;
                    }
                },
            }"
            x-show="supported"
            x-cloak
            class="flex size-11 items-center justify-center rounded-xl transition-colors hover:bg-slate-100 dark:hover:bg-slate-800"
        >
            <button
                type="button"
                x-on:click="toggle()"
                x-bind:disabled="busy"
                x-bind:aria-pressed="subscribed"
                x-bind:aria-label="subscribed ? @js(__('Matikan notifikasi browser')) : @js(__('Aktifkan notifikasi browser'))"
                class="inline-flex items-center justify-center rounded-lg text-slate-500 transition-colors hover:text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-purple-500 disabled:opacity-50 dark:text-slate-400 dark:hover:text-slate-200"
            >
                <x-lucide-bell-off x-show="subscribed" x-cloak class="size-5" />
                <x-lucide-bell x-show="! subscribed" class="size-5" />
            </button>
        </div>
    @endif
</div>
