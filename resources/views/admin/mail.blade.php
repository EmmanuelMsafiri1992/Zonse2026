@extends('layouts.app')
@section('title', 'Email settings')
@section('content')
    <x-page-header title="Email settings" sub="The mail server Zonseob sends from: invitations, password resets, receipts, reminders and server alerts." />

    @unless($configured)
        <div class="alert alert-warning d-flex gap-2 align-items-center">
            <x-icon name="mail" class="zi" />
            <div class="fs-7">No mail server is saved here. Email is going to the "{{ $mailer }}" mailer from the server's .env{{ in_array($mailer, ['log', 'array'], true) ? ', so nobody receives it' : '' }}.</div>
        </div>
    @endunless

    <div class="row g-4">
        <div class="col-xl-8">
            <form method="POST" action="{{ route('admin.mail.update') }}" class="card">
                @csrf @method('PUT')
                <div class="card-header"><h5 class="card-title">Mail server</h5></div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6"><x-form.input name="host" label="Outgoing (SMTP) server" :value="$settings['host']" required placeholder="mail.example.com" /></div>
                        <div class="col-md-3"><x-form.input name="port" type="number" label="Port" :value="$settings['port']" required min="1" max="65535" /></div>
                        <div class="col-md-3"><x-form.select name="security" label="Security" :options="$securityOptions" :value="$settings['security']" required /></div>
                    </div>
                    <div class="row">
                        <div class="col-md-6"><x-form.input name="username" label="Username" :value="$settings['username']" autocomplete="off" help="Usually the full email address." /></div>
                        <div class="col-md-6"><x-form.input name="password" type="password" label="Password" autocomplete="new-password" :help="$settings['has_password'] ? 'A password is saved. Leave blank to keep it.' : 'Stored encrypted; it is never shown again.'" /></div>
                    </div>
                    <div class="row">
                        <div class="col-md-6"><x-form.input name="from_address" type="email" label="Send from address" :value="$settings['from_address']" required help="Most servers only accept the address you sign in with." /></div>
                        <div class="col-md-6"><x-form.input name="from_name" label="Send from name" :value="$settings['from_name']" :placeholder="config('app.name')" /></div>
                    </div>
                    <x-form.input name="alert_email" type="email" label="Send server alerts to" :value="$settings['alert_email']" help="Where the hourly health check writes when backups, the scheduler or the queue stop working." />
                </div>
                <div class="card-footer d-flex gap-2">
                    <button class="btn btn-primary ms-auto">Save</button>
                </div>
            </form>
        </div>

        <div class="col-xl-4">
            <form method="POST" action="{{ route('admin.mail.test') }}" class="card mb-4">
                @csrf
                <div class="card-header"><h5 class="card-title">Send a test email</h5></div>
                <div class="card-body">
                    <p class="fs-7 text-muted">Sends one short message through the saved server, so you can see it arrives.</p>
                    <x-form.input name="to" type="email" label="Send to" :value="old('to', auth()->user()->email)" required />
                </div>
                <div class="card-footer text-end"><button class="btn btn-white" @disabled(! $configured)>Send test</button></div>
            </form>

            @if($configured)
                <form method="POST" action="{{ route('admin.mail.destroy') }}" class="card" onsubmit="return confirm('Remove these email settings? Mail goes back to the server\'s .env values.')">
                    @csrf @method('DELETE')
                    <div class="card-header"><h5 class="card-title">Remove settings</h5></div>
                    <div class="card-body fs-7 text-muted">Stop using this server. Mail falls back to the MAIL_* values in the server's .env.</div>
                    <div class="card-footer text-end"><button class="btn btn-soft-danger">Remove</button></div>
                </form>
            @endif
        </div>
    </div>
@endsection
