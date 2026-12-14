<x-layouts.app :title="__('team.verification').' - Asian Health Connect'">
    <section class="container-page max-w-3xl py-12">
        <p class="about-eyebrow">{{ __('team.brand') }}</p>
        <h1 class="section-title">{{ __('team.verification') }}</h1>
        <p class="mt-4 text-slate-600">{{ __('team.verification_note') }}</p>
        <div class="mt-8 border-y border-slate-200 py-6">
            <p class="text-xl font-bold {{ $document->verificationStatus() === 'valid' ? 'text-teal-700' : 'text-red-700' }}">{{ __('team.'.$document->verificationStatus()) }}</p>
            <dl class="mt-6 grid gap-5 sm:grid-cols-2">
                @foreach ([
                    'number' => $document->number,
                    'type' => __('team.'.$document->type),
                    'employee' => $document->snapshot['name'.(app()->getLocale() === 'bn' ? '_bn' : '')],
                    'employee_id' => $document->snapshot['employee_number'],
                    'designation' => $document->snapshot['designation'.(app()->getLocale() === 'bn' ? '_bn' : '')],
                    ...($document->type === 'noc' ? ['issue_date' => $document->issued_at?->format('Y-m-d')] : []),
                    'expiry' => $document->expires_at?->format('Y-m-d') ?? __('team.no_expiry'),
                ] as $label => $value)
                    <div class="min-w-0"><dt class="text-sm text-slate-500">{{ __('team.'.$label) }}</dt><dd class="mt-1 break-words font-semibold">{{ $value }}</dd></div>
                @endforeach
            </dl>
        </div>
        <a class="btn-primary mt-8" href="{{ route('about') }}">{{ __('team.about') }}</a>
    </section>
</x-layouts.app>
