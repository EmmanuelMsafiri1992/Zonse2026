<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\PlatformMail;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Throwable;

/**
 * Email settings for the people who run Zonseob: the mail server that sends invitations, password
 * resets, receipts and reminders, the sender name, where server alerts go, and a test send.
 */
class MailController extends Controller
{
    public function __construct(protected PlatformMail $mail) {}

    public function index(): View
    {
        return view('admin.mail', [
            'settings' => $this->mail->settings(),
            'configured' => $this->mail->isConfigured(),
            'mailer' => (string) config('mail.default'),
            'securityOptions' => PlatformMail::SECURITY,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'host' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z0-9.-]+$/'],
            'port' => ['required', 'integer', 'between:1,65535'],
            'security' => ['required', Rule::in(array_keys(PlatformMail::SECURITY))],
            'username' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'max:255'],
            'from_address' => ['required', 'email', 'max:255'],
            'from_name' => ['nullable', 'string', 'max:120'],
            'alert_email' => ['nullable', 'email', 'max:255'],
        ], [
            'host.regex' => 'The mail server is a host name like mail.example.com, without http:// or a port.',
        ]);

        $this->mail->save($data);
        // Queue workers keep the settings they started with; restart them so queued mail uses the new server.
        Artisan::call('queue:restart');

        return back()->with('flash', ['type' => 'success', 'message' => 'Email settings saved. Send a test email to check them.']);
    }

    public function test(Request $request): RedirectResponse
    {
        $data = $request->validate(['to' => ['required', 'email', 'max:255']]);
        if (! $this->mail->isConfigured()) {
            return back()->with('flash', ['type' => 'warning', 'message' => 'Save the mail server first.']);
        }

        try {
            Mail::mailer('smtp')->raw(
                'This is a test email from '.config('app.name').'. If you can read it, email settings are working.',
                fn ($message) => $message->to($data['to'])->subject(config('app.name').' test email'),
            );
        } catch (Throwable $exception) {
            return back()->withInput()->with('flash', ['type' => 'danger', 'message' => 'The test email was not sent: '.$exception->getMessage()]);
        }

        return back()->with('flash', ['type' => 'success', 'message' => 'Test email sent to '.$data['to'].'. Check that inbox (and its spam folder).']);
    }

    public function destroy(): RedirectResponse
    {
        $this->mail->forget();
        Artisan::call('queue:restart');

        return back()->with('flash', ['type' => 'success', 'message' => 'Email settings removed. Mail now uses the server\'s .env values.']);
    }
}
