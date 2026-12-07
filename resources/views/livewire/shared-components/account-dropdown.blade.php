<div>
    <div>
        <div class="hs-dropdown relative inline-flex [--placement:bottom-right] [--auto-close:inside]">
            <button type="button" id="hs-account-dropdown"
                class="flex size-10 items-center justify-center rounded-full border border-slate-200 bg-slate-100 text-slate-600 transition-colors duration-200 hover:border-slate-300 hover:bg-slate-200 hover:text-slate-700 focus:outline-none focus:ring-2 focus:ring-purple-500 focus:ring-offset-2 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:border-slate-600 dark:hover:bg-slate-700 dark:hover:text-white dark:focus:ring-offset-slate-900"
                aria-label="{{ __('Buka menu akun') }}">
                <x-lucide-user class="size-4" />
            </button>

            <div class="hs-dropdown-menu transition-[opacity,margin] duration hs-dropdown-open:opacity-100 opacity-0 hidden w-64 rounded-xl border border-slate-200 bg-white p-1.5 shadow-lg dark:border-slate-700 dark:bg-slate-800"
                aria-labelledby="hs-account-dropdown">

                <div class="flex items-center gap-3 rounded-lg bg-slate-50 px-3 py-2.5 dark:bg-slate-700/50">
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-linear-to-br from-indigo-500 to-purple-600 text-white shadow-sm">
                        <x-lucide-user class="size-4" />
                    </span>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-slate-900 dark:text-white">{{ auth()->user()->name }}</p>
                        <p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ auth()->user()->username }}</p>
                    </div>
                </div>

                <div class="mt-1 space-y-0.5 py-1">
                    @if (Route::has('rakaca.profile.index'))
                        <x-core::dropdown-link href="{{ route('rakaca.profile.index') }}" wire:navigate
                            class="flex items-center gap-x-3.5 rounded-lg">
                            <x-lucide-user class="size-4 shrink-0" />
                            {{ __('Profil') }}
                        </x-core::dropdown-link>
                    @endif

                    <form method="POST" action="{{ route('logout') }}" x-data>
                        @csrf

                        <x-core::dropdown-link href="{{ route('logout') }}" @click.prevent="$root.submit();"
                            class="flex items-center gap-x-3.5 rounded-lg">
                            <x-lucide-log-out class="size-4 shrink-0" />
                            {{ __('Log Out') }}
                        </x-core::dropdown-link>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
