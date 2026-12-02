@extends('layouts.marketing')
@section('content')
    @include('landing.hero')

    @if($professions->isNotEmpty())
        <section class="z-mk-section" id="professions">
            <div class="container">
                <div class="row g-4 g-lg-5">
                    <div class="col-lg-4">
                        <div class="z-mk-kicker">Who it is for</div>
                        <h2 class="z-mk-title">Set up for your kind of work</h2>
                        <p class="z-mk-lead">Tell us what you do when you sign up and your workspace opens with the apps that fit. You are working in minutes, not weeks.</p>
                        <ol class="z-mk-steps">
                            <li><b>Pick your profession</b><span>Clinic, school, shop, farm, law firm, church and more.</span></li>
                            <li><b>Check the suggested apps</b><span>Keep them, drop them or add others from the catalogue.</span></li>
                            <li><b>Invite your team</b><span>Each person gets a role, so they see only what they need.</span></li>
                        </ol>
                    </div>
                    <div class="col-lg-8">
                        <div class="z-prof-grid">
                            @foreach($professions as $p)
                                <a href="{{ route('register') }}">
                                    <span class="z-prof-icon"><x-icon :name="$p->icon ?: 'briefcase'" class="zi" /></span>
                                    {{ $p->name }}
                                </a>
                            @endforeach
                        </div>
                        <p class="z-prof-more">Not listed? There are {{ $professionCount }} professions to choose from, or start blank and pick apps yourself.</p>
                    </div>
                </div>
            </div>
        </section>
    @endif

    @include('landing.features')

    @include('landing.ai')

    <section class="z-mk-section" id="apps">
        <div class="container">
            <div class="z-mk-head">
                <div>
                    <div class="z-mk-kicker">{{ $moduleCount }} apps</div>
                    <h2 class="z-mk-title">{{ $suites->count() }} suites. Mix and match.</h2>
                </div>
                <p class="z-mk-lead">Each suite is a family of apps that share the same contacts, documents, calendar and ledger, so nothing is typed twice.</p>
            </div>
            <div class="z-suite-grid">
                @foreach($suites as $s)
                    <a href="{{ route('register') }}">
                        <x-icon :name="$s->icon ?: 'box'" class="zi" />
                        <span>{{ $s->name }}</span>
                        <small>{{ $s->modules_count }} apps</small>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    <section class="z-mk-section is-tinted" id="pricing">
        <div class="container">
            <div class="text-center mb-5">
                <div class="z-mk-kicker">Pricing</div>
                <h2 class="z-mk-title mb-2">Start free. Upgrade when you grow.</h2>
                <p class="z-mk-lead mx-auto">One subscription covers your apps. Pay by card, Paynow or bank transfer in your own currency.</p>
            </div>
            <div class="row g-4 justify-content-center">
                @foreach($plans as $p)
                    @include('partials.plan-card', ['p' => $p, 'selectable' => false, 'guest' => true])
                @endforeach
            </div>
        </div>
    </section>

    @include('landing.faq')

    @include('landing.cta')
@endsection
