<x-layouts.app :title="__('team.about').' - Asian Health Connect'">
    <section class="about-intro">
        <div class="container-page">
            <p class="about-eyebrow">{{ __('team.about') }}</p>
            <h1>{{ __('team.brand') }}</h1>
            <p class="about-lead">{{ $settings?->localized('intro') }}</p>
            <div class="about-values">
                @foreach (['mission', 'vision'] as $field)
                    @if ($settings?->localized($field))
                        <div><h2>{{ __('team.'.$field) }}</h2><p>{{ $settings->localized($field) }}</p></div>
                    @endif
                @endforeach
            </div>
        </div>
    </section>
    @foreach (['leadership', 'executive', 'team'] as $section)
        @if (isset($groups[$section]) && $groups[$section]->isNotEmpty())
            <section class="team-section team-section--{{ $section }}">
                <div class="container-page">
                    <header class="team-section__heading"><span></span><h2>{{ __('team.'.$section) }}</h2></header>
                    <div class="team-grid team-grid--{{ $section }}">
                        @foreach ($groups[$section] as $member)
                            <article class="team-profile" id="member-{{ $member->employee_number }}">
                                @if ($member->employee_number !== $member->legacy_employee_number)
                                    <span id="member-{{ $member->legacy_employee_number }}" style="scroll-margin-top: 6rem" aria-hidden="true"></span>
                                @endif
                                <div class="team-portrait">
                                    @if ($member->photo)
                                        <img src="{{ $member->photoUrl() }}" alt="{{ $member->localized('name') }}" width="320" height="320" loading="lazy">
                                    @else
                                        <x-heroicon-o-user class="h-20 w-20" aria-hidden="true" />
                                    @endif
                                </div>
                                <div class="team-profile__content">
                                    <p class="team-profile__role">{{ $member->titles() }}</p>
                                    <h3>{{ $member->localized('name') }}</h3>
                                    <p class="team-profile__summary">{{ $member->localized('summary') }}</p>
                                    @if ($member->localized('biography'))
                                        @if ($section === 'leadership')
                                            <div class="team-profile__bio">{{ $member->localized('biography') }}</div>
                                        @else
                                            <details><summary>{{ __('team.details') }}</summary><div class="team-profile__bio">{{ $member->localized('biography') }}</div></details>
                                        @endif
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif
    @endforeach
    @if ($groups->isEmpty())
        <section class="container-page py-12"><p class="text-slate-600">{{ __('team.empty') }}</p></section>
    @endif
    <section class="team-contact"><div class="container-page"><h2>{{ __('team.eyebrow') }}</h2><a href="{{ route('contact') }}" class="btn-primary">{{ __('team.contact') }} <x-heroicon-o-arrow-right class="h-5 w-5" /></a></div></section>
</x-layouts.app>
