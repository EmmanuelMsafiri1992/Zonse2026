{{-- Common questions from people deciding whether to sign up. Pass $faqs (question => answer) and $faqTitle to show a different set. --}}
<section class="z-mk-section" id="faq">
    <div class="container">
        <div class="row g-4 g-lg-5">
            <div class="col-lg-4">
                <div class="z-mk-kicker">Questions</div>
                <h2 class="z-mk-title">{{ $faqTitle ?? 'Before you sign up' }}</h2>
                <p class="z-mk-lead mb-0">Something else on your mind? Ask in the chat at the bottom of the page and we will answer straight away.</p>
            </div>
            <div class="col-lg-8">
                <div class="z-faq">
                    @foreach($faqs ?? [
                        'Can I try it before I pay?' => 'Yes. The Free plan costs nothing and needs no card. Paid plans start with a free trial, so you can try every app on them before you decide.',
                        'Do I have to use all the apps?' => 'No. You switch on only the apps you need and can add or remove them at any time. The menu shows just the ones you use.',
                        'How do I pay?' => 'By card, Paynow or bank transfer, and you see the price in your own currency. You can pay monthly or yearly.',
                        'Can my staff use it too?' => 'Yes. Invite them by email and give each person a role, so a receptionist, a cashier and a manager each see what they need. Your plan sets how many people and branches you can add.',
                        'Do I need to install anything?' => 'No. It runs in your web browser on a computer, tablet or phone. Your records are kept on our servers and backed up.',
                        'Can I take my data with me?' => 'Yes. You can import your existing lists from spreadsheets and export all of your records whenever you want.',
                    ] as $question => $answer)
                        <details @if($loop->first) open @endif>
                            <summary>{{ $question }}</summary>
                            <p>{{ $answer }}</p>
                        </details>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>
