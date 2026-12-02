@extends('layouts.marketing')
@section('title', 'Pricing')
@section('content')
    @php
        $paidPlan = $plans->first(fn ($plan) => ! $plan->isFree() && $plan->price_monthly > 0);
        $monthsFree = $paidPlan ? (int) round(($paidPlan->price_monthly * 12 - $paidPlan->price_yearly) / $paidPlan->price_monthly) : 0;
        $trialDays = $plans->max('trial_days');
        $count = fn ($value, string $unit) => $value === null ? '–' : ($value === -1 ? 'Unlimited' : $value.' '.\Illuminate\Support\Str::plural($unit, $value));
        $support = fn ($plan) => collect($plan->limits['extras'] ?? [])->first(fn ($extra) => str_contains(strtolower($extra), 'support')) ?? '–';
        $otherExtras = fn ($plan) => collect($plan->limits['extras'] ?? [])->reject(fn ($extra) => str_contains(strtolower($extra), 'support'))->values();
    @endphp

    <section class="z-price-hero" x-data="{ cycle: 'monthly' }">
        <div class="container">
            <div class="z-price-hero-head">
                <div class="z-mk-kicker">Pricing</div>
                <h1 class="z-hero-title">One subscription. Every app you need.</h1>
                <p class="z-hero-lead mx-auto">Start free and upgrade when you grow.@if($trialDays) Paid plans come with a {{ $trialDays }}-day free trial, no card needed.@endif</p>
                <div class="z-cycle" role="group" aria-label="Billing period">
                    <button type="button" :class="{ 'is-active': cycle === 'monthly' }" x-on:click="cycle = 'monthly'" :aria-pressed="cycle === 'monthly'">Monthly</button>
                    <button type="button" :class="{ 'is-active': cycle === 'yearly' }" x-on:click="cycle = 'yearly'" :aria-pressed="cycle === 'yearly'">Yearly @if($monthsFree > 0)<small>{{ $monthsFree }} {{ \Illuminate\Support\Str::plural('month', $monthsFree) }} free</small>@endif</button>
                </div>
            </div>
            <div class="row g-4 justify-content-center">
                @foreach($plans as $p)
                    @include('partials.plan-card', ['p' => $p, 'selectable' => false, 'guest' => true, 'cycleSwitch' => true, 'localPrices' => $localPrices[$p->id] ?? []])
                @endforeach
            </div>
            <p class="z-price-hero-note">Prices are in US dollars. Pay by card, Paynow or bank transfer in your own currency at today's rate.</p>
        </div>
    </section>

    <section class="z-mk-section" id="compare">
        <div class="container">
            <div class="z-mk-head">
                <div>
                    <div class="z-mk-kicker">Compare plans</div>
                    <h2 class="z-mk-title">What each plan includes</h2>
                </div>
                <p class="z-mk-lead">Every plan gets the same {{ config('app.name') }}: the same apps, documents and reports. Plans differ in how many apps, people and branches you can use.</p>
            </div>
            <div class="z-compare-wrap">
                <table class="z-compare">
                    <thead>
                        <tr>
                            <th scope="col"><span class="visually-hidden">Feature</span></th>
                            @foreach($plans as $p)
                                <th scope="col" class="{{ $p->is_featured ? 'is-featured' : '' }}">
                                    {{ $p->name }}
                                    <small>{{ $p->isFree() ? 'Free' : '$'.number_format($p->price_monthly, 0).'/month' }}</small>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        <tr><th scope="row">Apps included</th>@foreach($plans as $p)<td class="{{ $p->is_featured ? 'is-featured' : '' }}">{{ ($p->limits['modules'] ?? null) === -1 ? 'All '.$moduleCount : $count($p->limits['modules'] ?? null, 'app') }}</td>@endforeach</tr>
                        <tr><th scope="row">More apps</th>@foreach($plans as $p)<td class="{{ $p->is_featured ? 'is-featured' : '' }}">{{ ($p->limits['modules'] ?? null) === -1 ? 'Included' : 'Paid add-ons' }}</td>@endforeach</tr>
                        <tr><th scope="row">Team members</th>@foreach($plans as $p)<td class="{{ $p->is_featured ? 'is-featured' : '' }}">{{ $count($p->limits['users'] ?? null, 'person') }}</td>@endforeach</tr>
                        <tr><th scope="row">Branches</th>@foreach($plans as $p)<td class="{{ $p->is_featured ? 'is-featured' : '' }}">{{ $count($p->limits['branches'] ?? null, 'branch') }}</td>@endforeach</tr>
                        <tr><th scope="row">File storage</th>@foreach($plans as $p)<td class="{{ $p->is_featured ? 'is-featured' : '' }}">{{ isset($p->limits['storage_gb']) ? $p->limits['storage_gb'].' GB' : '–' }}</td>@endforeach</tr>
                        <tr><th scope="row">Free trial</th>@foreach($plans as $p)<td class="{{ $p->is_featured ? 'is-featured' : '' }}">{{ $p->isFree() ? 'Free for ever' : ($p->trial_days ? $p->trial_days.' days' : '–') }}</td>@endforeach</tr>
                        <tr><th scope="row">Yearly price</th>@foreach($plans as $p)<td class="{{ $p->is_featured ? 'is-featured' : '' }}">{{ $p->isFree() ? '–' : '$'.number_format($p->price_yearly, 0) }}</td>@endforeach</tr>
                        <tr><th scope="row">Support</th>@foreach($plans as $p)<td class="{{ $p->is_featured ? 'is-featured' : '' }}">{{ $support($p) }}</td>@endforeach</tr>
                        <tr><th scope="row">Also on this plan</th>@foreach($plans as $p)<td class="{{ $p->is_featured ? 'is-featured' : '' }}">@forelse($otherExtras($p) as $extra)<span class="d-block">{{ $extra }}</span>@empty – @endforelse</td>@endforeach</tr>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th scope="row"></th>
                            @foreach($plans as $p)
                                <td class="{{ $p->is_featured ? 'is-featured' : '' }}"><a href="{{ route('register', ['plan' => $p->key]) }}" class="btn {{ $p->is_featured ? 'btn-primary' : 'btn-white' }} w-100">{{ $p->isFree() ? 'Start free' : 'Try '.$p->name }}</a></td>
                            @endforeach
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </section>

    <section class="z-mk-section is-tinted">
        <div class="container">
            <div class="z-mk-head">
                <div>
                    <div class="z-mk-kicker">Paying</div>
                    <h2 class="z-mk-title">Paying is simple</h2>
                </div>
                <p class="z-mk-lead">No foreign-currency card needed. Pay the way that suits you and change your plan whenever your business changes.</p>
            </div>
            <div class="z-caps">
                @foreach([
                    ['credit-card', 'Card or Paynow', 'Pay online by card or Paynow and your plan starts straight away.'],
                    ['landmark', 'Bank transfer', 'Prefer the bank? Pay by transfer and we switch your plan on once it arrives.'],
                    ['coins', 'Your own currency', 'See and pay the price in your local currency at today\'s rate.'],
                    ['refresh-cw', 'Change any time', 'Move up, move down or cancel from Settings › Billing. No phone calls.'],
                ] as [$icon, $title, $text])
                    <div class="z-cap">
                        <x-icon :name="$icon" class="zi" />
                        <h3>{{ $title }}</h3>
                        <p>{{ $text }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    @include('landing.ai')

    @include('landing.faq', [
        'faqTitle' => 'Questions about pricing',
        'faqs' => [
            'Is the Free plan really free?' => 'Yes, for as long as you like. It includes '.$count($plans->firstWhere('key', 'free')?->limits['modules'] ?? 4, 'starter app').' for one person, and you can add other apps as paid add-ons.',
            'What is a paid add-on?' => 'On plans that include a set number of apps, you can still switch on more. Each extra app has its own small monthly price, shown before you switch it on.',
            'What happens when my trial ends?' => 'You choose a plan to keep working. Nothing is deleted: your records wait for you, and you can still export them while your plan is paused.',
            'Do I pay in US dollars?' => 'Prices are set in US dollars, but you can pay in your own currency at today\'s rate, by card, Paynow or bank transfer.',
            'Can I switch plans later?' => 'Yes. Move up or down from Settings › Billing whenever you like. Yearly billing costs less than paying month by month.',
            'Can I cancel?' => 'Yes, from Settings › Billing. Your plan stays active until the end of the period you have paid for.',
        ],
    ])

    @include('landing.cta')
@endsection
