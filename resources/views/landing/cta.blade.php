<section class="z-mk-cta">
    <div class="container">
        <div>
            <h2>Ready to run your business from one place?</h2>
            <p>Create your free account in a couple of minutes. No card needed.</p>
        </div>
        <div class="z-mk-cta-actions">
            <a href="{{ route('register') }}" class="btn btn-primary btn-lg">Start free</a>
            @unless(request()->routeIs('pricing'))<a href="{{ route('pricing') }}" class="btn btn-outline-light btn-lg">See pricing</a>@endunless
        </div>
    </div>
</section>
