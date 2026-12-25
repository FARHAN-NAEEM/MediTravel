@props(['mobile' => false])

<div x-data="{ open: false }" @click.outside="open = false"
    @keydown.escape="if (open) { $event.stopPropagation(); open = false; $refs.trigger.focus(); }"
    {{ $attributes->class(['relative', 'shrink-0' => ! $mobile]) }}>
    <button type="button" x-ref="trigger" @click="open = !open" :aria-expanded="open.toString()"
        aria-controls="{{ $mobile ? 'mobile-login-options' : 'desktop-login-options' }}"
        @class(['flex min-h-10 items-center gap-2 whitespace-nowrap rounded-md border border-slate-200 bg-white px-3 text-sm font-semibold text-navyDeep hover:border-tealTrust hover:text-tealTrust focus-visible:ring-2 focus-visible:ring-tealTrust', 'w-full' => $mobile])>
        <x-heroicon-o-arrow-right-on-rectangle class="h-5 w-5 shrink-0" />
        {{ __('site.nav.login') }}
        <x-heroicon-o-chevron-down class="h-4 w-4 shrink-0" ::class="{ 'rotate-180': open }" />
    </button>
    <div x-show="open" x-cloak id="{{ $mobile ? 'mobile-login-options' : 'desktop-login-options' }}"
        @class(['mt-2 rounded-md border border-slate-200 bg-white p-1 text-sm font-semibold text-slate-700', 'absolute right-0 z-10 w-48 shadow-lg' => ! $mobile])>
        <a href="{{ route('filament.admin.auth.login') }}" class="flex min-h-11 items-center gap-2 rounded px-3 hover:bg-tealTrust/10 focus-visible:bg-tealTrust/10">
            <x-heroicon-o-user-circle class="h-5 w-5 shrink-0 text-tealTrust" />
            {{ __('site.nav.user_admin') }}
        </a>
        <a href="{{ route('agent.login') }}" class="flex min-h-11 items-center gap-2 rounded px-3 hover:bg-tealTrust/10 focus-visible:bg-tealTrust/10">
            <x-heroicon-o-briefcase class="h-5 w-5 shrink-0 text-tealTrust" />
            {{ __('site.nav.agent') }}
        </a>
    </div>
</div>
