<div>
    @if ($vapidPublicKey !== '')
        <div
            x-data="{
                supported: 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window,
                subscribed: false,
                busy: false,

                async init() {
                    if (! this.supported) { return; }

                    try {
                        const subscription = await (await this.worker()).pushManager.getSubscription();
                        this.subscribed = subscription !== null && await this.sync(subscription);
                    } catch (error) {
                        console.warn('Push notification:', error);
                    }
                },

                async worker() {
                    await navigator.serviceWorker.register(@js(route('core.service-worker', [], false)));

                    return navigator.serviceWorker.ready;
                },

                // Baris di server bisa hilang atau milik akun lain; cukup dicocokkan sekali per sesi tab.
                async sync(subscription) {
                    const owner = @js((string) auth()->id()) + '|' + subscription.endpoint;

                    if (sessionStorage.getItem('bale-push') === owner) { return true; }
                    if (! await $wire.saveSubscription(subscription.toJSON())) { return false; }

                    sessionStorage.setItem('bale-push', owner);

                    return true;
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
                        // Safari menolak permintaan izin yang tidak langsung berasal dari klik.
                        if (! this.subscribed && await Notification.requestPermission() !== 'granted') {
                            window.showToast(@js(__('Izin notifikasi belum diberikan. Aktifkan lewat pengaturan situs di browser.')), 'warning');
                            return;
                        }

                        const registration = await this.worker();
                        const existing = await registration.pushManager.getSubscription();

                        if (this.subscribed) {
                            if (existing) {
                                await $wire.deleteSubscription(existing.endpoint);
                                await existing.unsubscribe();
                            }

                            sessionStorage.removeItem('bale-push');
                            this.subscribed = false;
                            return;
                        }

                        // Langganan lama bisa memakai kunci VAPID yang sudah diganti.
                        await existing?.unsubscribe();

                        const subscription = await registration.pushManager.subscribe({
                            userVisibleOnly: true,
                            applicationServerKey: this.decode(@js($vapidPublicKey)),
                        });

                        if (! await this.sync(subscription)) { throw new Error('Subscription rejected'); }

                        this.subscribed = true;
                    } catch (error) {
                        console.error('Push notification:', error);
                        window.showToast(@js(__('Pengaturan notifikasi browser gagal diubah. Coba lagi.')), 'error');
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
