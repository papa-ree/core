<header
    class="sticky top-0 inset-x-0 z-48 w-full border-b border-slate-200/80 bg-white/85 backdrop-blur-md transition-colors duration-300 dark:border-slate-700/60 dark:bg-slate-900/85 lg:pl-72">
    <nav class="flex h-14 w-full items-center gap-2 px-3 sm:h-16 sm:gap-3 sm:px-6 md:px-8" aria-label="Global">
        {{-- ========== Mobile Actions (Left) ========== --}}
        <div class="flex min-w-0 items-center gap-2 lg:hidden">
            <button type="button"
                class="inline-flex size-11 shrink-0 items-center justify-center rounded-xl text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus:ring-2 focus:ring-purple-500 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-200"
                data-hs-overlay="#application-sidebar" aria-controls="application-sidebar"
                aria-label="Toggle navigation">
                <span class="sr-only">Toggle Navigation</span>
                <x-lucide-menu class="size-5 shrink-0" />
            </button>

            {{-- Mobile Tenant Logo/Name --}}
            @if ($this->activeBale)
                <div class="flex min-w-0 items-center gap-2 rounded-xl bg-slate-100 px-2.5 py-1.5 dark:bg-slate-800">
                    <div class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-linear-to-br from-indigo-500 to-purple-600 shadow-sm">
                        <x-lucide-building-2 class="size-3.5 text-white" />
                    </div>
                    <span class="truncate text-sm font-semibold text-slate-700 dark:text-slate-200">
                        {{ $this->activeBale->name }}
                    </span>
                </div>
            @else
                <span class="truncate text-sm font-bold bg-linear-to-r from-indigo-500 to-purple-600 bg-clip-text text-transparent">
                    {{ config('app.name') }}
                </span>
            @endif
        </div>

        {{-- ========== Desktop Content (Center/Left) ========== --}}
        <div class="hidden lg:flex items-center gap-x-4">
            {{-- Placeholder for Page Specific Content if needed --}}
        </div>

        {{-- ========== Right Side Actions ========== --}}
        <div class="ml-auto flex shrink-0 items-center gap-1 sm:gap-1.5">
            {{-- Notifications --}}
            <livewire:core.shared-components.push-notifications />

            {{-- Theme Toggle --}}
            <div class="flex size-11 items-center justify-center rounded-xl transition-colors hover:bg-slate-100 dark:hover:bg-slate-800">
                <x-core::dark-mode-toggle />
            </div>

            {{-- Locale Dropdown --}}
            <div class="hidden sm:block">
                <livewire:core.shared-components.locale-dropdown />
            </div>

            {{-- Account Dropdown --}}
            <div class="ml-0.5 flex items-center border-l border-slate-200 pl-1.5 dark:border-slate-700 sm:ml-1 sm:pl-2.5">
                <livewire:core.shared-components.account-dropdown />
            </div>
        </div>
    </nav>
</header>
