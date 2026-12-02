{{-- What the product does, shown with small pictures of the real screens. --}}
<section class="z-mk-section is-tinted" id="features">
    <div class="container">
        <div class="text-center mb-5">
            <div class="z-mk-kicker">What you get</div>
            <h2 class="z-mk-title">The everyday work, done in one place</h2>
            <p class="z-mk-lead mx-auto">Your customers, money, diary and stock live together, so a booking becomes an invoice and a sale updates your stock without retyping anything.</p>
        </div>

        <div class="z-feature">
            <div class="z-feature-copy">
                <h3>Get paid on time</h3>
                <p>Send quotes, turn them into invoices and record payments in any currency. You always know who owes you and how much.</p>
                <ul class="z-checks">
                    <li><x-icon name="check" class="zi zi-sm" /> Quotes, invoices and receipts</li>
                    <li><x-icon name="check" class="zi zi-sm" /> Your logo and details on every printout</li>
                    <li><x-icon name="check" class="zi zi-sm" /> Overdue reminders sent by SMS</li>
                </ul>
            </div>
            <div class="z-feature-art" aria-hidden="true">
                <div class="z-doc">
                    <div class="z-doc-top">
                        <div class="z-doc-brand"><img src="{{ asset('images/logo-mark.png') }}" alt=""> Sunrise Clinic</div>
                        <div class="text-end"><b>Invoice</b><small>INV-0312</small></div>
                    </div>
                    <div class="z-doc-meta">
                        <div><small>Billed to</small>Mwale Pharmacy</div>
                        <div><small>Issued</small>2 Dec 2026</div>
                        <div><small>Due</small>16 Dec 2026</div>
                    </div>
                    <div class="z-doc-lines">
                        <div><span>Consultation</span><span>1</span><span>$40.00</span></div>
                        <div><span>Full blood count</span><span>2</span><span>$36.00</span></div>
                        <div><span>Malaria rapid test</span><span>3</span><span>$24.00</span></div>
                    </div>
                    <div class="z-doc-total"><span>Total</span><b>$100.00</b></div>
                    <div class="z-doc-paid"><x-icon name="badge-check" class="zi zi-sm" /> Paid in full by bank transfer</div>
                </div>
            </div>
        </div>

        <div class="z-feature is-flipped">
            <div class="z-feature-copy">
                <h3>Keep your diary full</h3>
                <p>Take bookings for appointments, classes, rooms or jobs. Everyone works from the same list, and each visit sits on the person's record.</p>
                <ul class="z-checks">
                    <li><x-icon name="check" class="zi zi-sm" /> Double bookings stopped for each staff member</li>
                    <li><x-icon name="check" class="zi zi-sm" /> Next-day reminders by SMS</li>
                    <li><x-icon name="check" class="zi zi-sm" /> A waiting list for when the day is full</li>
                </ul>
            </div>
            <div class="z-feature-art" aria-hidden="true">
                <div class="z-sched">
                    <div class="z-sched-head"><b>Tuesday, 2 December</b><span>Dr Phiri</span></div>
                    @foreach([
                        ['08:30', 'Chipo Moyo', 'Follow-up visit', 'ok', 'Checked in'],
                        ['09:15', 'Tendai Banda', 'New patient', 'info', 'Booked'],
                        ['10:00', 'Grace Academy', 'School medicals (12)', 'info', 'Booked'],
                        ['11:30', 'Peter Mwale', 'Lab results review', 'warn', 'Waiting'],
                        ['13:00', 'Lunch', '', '', ''],
                    ] as [$time, $who, $what, $tone, $status])
                        <div class="z-sched-row {{ $tone ? '' : 'is-break' }}">
                            <time>{{ $time }}</time>
                            <div><b>{{ $who }}</b>@if($what)<small>{{ $what }}</small>@endif</div>
                            @if($status)<i class="{{ $tone }}">{{ $status }}</i>@endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="z-feature">
            <div class="z-feature-copy">
                <h3>Know what is on the shelf</h3>
                <p>Sales and deliveries keep your stock count right. See what is running low before a customer asks for it.</p>
                <ul class="z-checks">
                    <li><x-icon name="check" class="zi zi-sm" /> Stock that moves with every sale</li>
                    <li><x-icon name="check" class="zi zi-sm" /> Purchase orders and supplier bills</li>
                    <li><x-icon name="check" class="zi zi-sm" /> Low-stock items flagged for reordering</li>
                </ul>
            </div>
            <div class="z-feature-art" aria-hidden="true">
                <div class="z-stock">
                    <div class="z-stock-head"><b>Stock</b><span>Main branch</span></div>
                    @foreach([
                        ['Paracetamol 500mg', 640, 100, 92],
                        ['Amoxicillin 250mg', 85, 120, 28],
                        ['Rapid malaria test', 42, 50, 34],
                        ['Surgical gloves (box)', 210, 40, 78],
                    ] as [$item, $qty, $min, $fill])
                        <div class="z-stock-row {{ $qty < $min ? 'is-low' : '' }}">
                            <span>{{ $item }}</span>
                            <div class="z-stock-bar"><i style="width: {{ $fill }}%"></i></div>
                            <b>{{ $qty }}</b>
                        </div>
                    @endforeach
                    <div class="z-stock-foot">2 items below their reorder level</div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- Tools every workspace gets, whatever apps it uses. --}}
<section class="z-mk-section">
    <div class="container">
        <div class="z-mk-head">
            <div>
                <div class="z-mk-kicker">Built in</div>
                <h2 class="z-mk-title">Tools that work across every app</h2>
            </div>
            <p class="z-mk-lead">Whichever apps you switch on, these come with them. No extra subscriptions and no plug-ins to wire together.</p>
        </div>
        <div class="z-caps">
            @foreach([
                ['inbox', 'Shared inbox', 'Email, SMS, WhatsApp, Facebook and Instagram messages in one list for your team.'],
                ['file-signature', 'E-signatures', 'Send any document for signing and keep the signed copy on the record.'],
                ['list-checks', 'Approvals', 'Choose who must approve a record, such as spending or leave, before it counts.'],
                ['workflow', 'Automations', 'Act on new or changed records automatically, or pass them to other systems.'],
                ['file-input', 'Web forms', 'Put a form on your website and each answer lands in the right app.'],
                ['message-square', 'SMS and USSD', 'Text reminders and receipts, and let people reach you from any phone.'],
                ['building-2', 'Branches and currencies', 'Add branches and work in more than one currency from the same account.'],
                ['download', 'Your data, yours', 'Import from spreadsheets and export everything whenever you want.'],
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
