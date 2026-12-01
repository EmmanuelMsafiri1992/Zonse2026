<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * The email server Zonseob sends from, set by a super admin under Admin › Email settings instead of
 * the server's .env. Once a host is saved it replaces the MAIL_* environment values for every request,
 * queued job and scheduled task. The password is stored encrypted with APP_KEY and never shown again.
 */
class PlatformMail
{
    public const KEY = 'platform.mail';

    public const SECURITY = [
        'ssl' => 'SSL (usually port 465)',
        'tls' => 'STARTTLS (usually port 587)',
        'none' => 'None (usually port 25)',
    ];

    /**
     * What is saved, without the password.
     *
     * @return array{host: string, port: int, security: string, username: string, from_address: string, from_name: string, alert_email: string, has_password: bool}
     */
    public function settings(): array
    {
        $stored = $this->stored();

        return [
            'host' => (string) ($stored['host'] ?? ''),
            'port' => (int) ($stored['port'] ?? 465),
            'security' => (string) ($stored['security'] ?? 'ssl'),
            'username' => (string) ($stored['username'] ?? ''),
            'from_address' => (string) ($stored['from_address'] ?? ''),
            'from_name' => (string) ($stored['from_name'] ?? ''),
            'alert_email' => (string) ($stored['alert_email'] ?? ''),
            'has_password' => filled($stored['password'] ?? null),
        ];
    }

    public function isConfigured(): bool
    {
        return $this->settings()['host'] !== '';
    }

    /**
     * Save the settings. A blank password keeps the one already saved.
     *
     * @param  array{host: string, port: int, security: string, username?: ?string, password?: ?string, from_address: string, from_name?: ?string, alert_email?: ?string}  $data
     */
    public function save(array $data): void
    {
        $stored = $this->stored();
        $password = trim((string) ($data['password'] ?? ''));

        Setting::query()->updateOrCreate(['workspace_id' => null, 'key' => self::KEY], ['value' => ['v' => [
            'host' => trim($data['host']),
            'port' => (int) $data['port'],
            'security' => $data['security'],
            'username' => trim((string) ($data['username'] ?? '')),
            'password' => $password !== '' ? Crypt::encryptString($password) : ($stored['password'] ?? null),
            'from_address' => trim($data['from_address']),
            'from_name' => trim((string) ($data['from_name'] ?? '')),
            'alert_email' => trim((string) ($data['alert_email'] ?? '')),
        ]]]);

        $this->apply();
    }

    /** Stop using the saved server; mail goes back to the MAIL_* values in .env. */
    public function forget(): void
    {
        Setting::query()->whereNull('workspace_id')->where('key', self::KEY)->delete();
    }

    /** Point Laravel's mailer at the saved server. Does nothing when no host is saved. */
    public function apply(): void
    {
        try {
            $stored = $this->stored();
        } catch (Throwable) {
            return; // No database yet (fresh install, migrations running).
        }
        if (blank($stored['host'] ?? null)) {
            return;
        }

        $security = $stored['security'] ?? 'ssl';
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.scheme' => $security === 'ssl' ? 'smtps' : 'smtp',
            'mail.mailers.smtp.host' => $stored['host'],
            'mail.mailers.smtp.port' => (int) ($stored['port'] ?? 465),
            'mail.mailers.smtp.username' => ($stored['username'] ?? '') ?: null,
            'mail.mailers.smtp.password' => $this->password($stored),
            'mail.mailers.smtp.auto_tls' => $security !== 'none',
            'mail.mailers.smtp.require_tls' => $security === 'tls',
            'mail.from.address' => $stored['from_address'] ?? config('mail.from.address'),
            'mail.from.name' => ($stored['from_name'] ?? '') ?: config('mail.from.name'),
        ]);
        if (filled($stored['alert_email'] ?? null)) {
            config(['zonseo.monitor.alert_email' => $stored['alert_email']]);
        }

        Mail::purge('smtp');
    }

    /** @return array<string, mixed> */
    protected function stored(): array
    {
        $value = Setting::query()->whereNull('workspace_id')->where('key', self::KEY)->value('value');

        return is_array($value['v'] ?? null) ? $value['v'] : [];
    }

    /** @param  array<string, mixed>  $stored */
    protected function password(array $stored): ?string
    {
        if (blank($stored['password'] ?? null)) {
            return null;
        }
        try {
            return Crypt::decryptString($stored['password']);
        } catch (Throwable) {
            return null; // Saved under a different APP_KEY; the admin must enter it again.
        }
    }
}
