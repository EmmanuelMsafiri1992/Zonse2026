<section class="z-hero">
    <div class="container">
        <div class="row align-items-center g-4 g-lg-5">
            <div class="col-lg-5">
                <h1 class="z-hero-title">Run your whole business from one place.</h1>
                <p class="z-hero-lead">Invoices, bookings, patients, students, stock, staff, projects and more. {{ config('app.name') }} has an app for every part of your work, and you switch on only the ones you need.</p>
                <div class="z-hero-actions">
                    <a href="{{ route('register') }}" class="btn btn-primary btn-lg">Start free</a>
                    <a href="{{ route('pricing') }}" class="btn btn-white btn-lg">See pricing</a>
                </div>
                <ul class="z-hero-trust">
                    <li><x-icon name="check" class="zi zi-sm" /> Free plan, no card needed</li>
                    <li><x-icon name="check" class="zi zi-sm" /> Multi-branch and multi-currency</li>
                    <li><x-icon name="check" class="zi zi-sm" /> Pay in your local currency</li>
                </ul>
            </div>

            <div class="col-lg-7">
                <div class="z-shot" aria-hidden="true">
                    <div class="z-shot-bar"><i></i><i></i><i></i><span>zonseob.com/dashboard</span></div>
                    <div class="z-shot-body">
                        <div class="z-shot-side">
                            <div class="z-shot-brand"><img src="{{ asset('images/logo-mark.png') }}" alt=""> Zonseob</div>
                            <span class="is-active"><x-icon name="layout-dashboard" class="zi" /> Dashboard</span>
                            <span><x-icon name="inbox" class="zi" /> Inbox</span>
                            <span><x-icon name="bot" class="zi" /> Zonseob AI</span>
                            <div class="z-shot-group">Apps</div>
                            <span><x-icon name="users" class="zi" /> Patients</span>
                            <span><x-icon name="calendar-days" class="zi" /> Appointments</span>
                            <span><x-icon name="receipt" class="zi" /> Invoices</span>
                            <span><x-icon name="flask-conical" class="zi" /> Laboratory</span>
                            <span><x-icon name="package" class="zi" /> Pharmacy stock</span>
                        </div>
                        <div class="z-shot-main">
                            <div class="z-shot-head">
                                <div><b>Good morning, Rudo</b><small>Here is what is happening at Sunrise Clinic today.</small></div>
                                <em>New invoice</em>
                            </div>
                            <div class="z-shot-kpis">
                                <div><small>Invoiced this month</small><b>$4,120</b><em class="up">+18% on last month</em></div>
                                <div><small>Owed to you</small><b>$860</b><em>3 overdue</em></div>
                                <div><small>Appointments today</small><b>14</b><em>2 waiting</em></div>
                            </div>
                            <div class="z-shot-grid">
                                <div class="z-shot-card">
                                    <div class="z-shot-card-head"><b>Income</b><small>Last 12 weeks</small></div>
                                    <div class="z-shot-chart">
                                        @foreach([38, 52, 45, 60, 48, 66, 58, 72, 64, 80, 74, 92] as $h)
                                            <i style="height: {{ $h }}%"></i>
                                        @endforeach
                                    </div>
                                </div>
                                <div class="z-shot-card">
                                    <div class="z-shot-card-head"><b>Recent invoices</b></div>
                                    <div class="z-shot-table">
                                        <div><span>INV-0312</span><span>Mwale Pharmacy</span><i class="ok">Paid</i></div>
                                        <div><span>INV-0311</span><span>Grace Academy</span><i class="info">Sent</i></div>
                                        <div><span>INV-0309</span><span>Kamuzu Farms</span><i class="warn">Due</i></div>
                                        <div><span>INV-0308</span><span>T. Banda</span><i class="ok">Paid</i></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="z-mk-stats">
    <div class="container">
        <div><b>{{ $moduleCount }}</b><span>apps you can switch on</span></div>
        <div><b>{{ $suites->count() }}</b><span>suites, from finance to farming</span></div>
        <div><b>{{ $professionCount }}</b><span>professions set up for you</span></div>
        <div><b>1</b><span>login for your whole team</span></div>
    </div>
</section>
