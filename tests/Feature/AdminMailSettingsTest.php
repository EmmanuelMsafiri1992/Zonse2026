<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Support\PlatformMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\InteractsWithWorkspaces;
use Tests\TestCase;

class AdminMailSettingsTest extends TestCase
{
    use InteractsWithWorkspaces;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedCatalogue();
    }

    protected function superAdmin(): User
    {
        [$admin] = $this->ownerWithWorkspace('free');
        $admin->forceFill(['is_super_admin' => true])->save();

        return $admin->fresh();
    }

    /** @return array<string, mixed> */
    protected function validSettings(array $overrides = []): array
    {
        return array_merge([
            'host' => 'mail.example.com',
            'port' => 465,
            'security' => 'ssl',
            'username' => 'info@example.com',
            'password' => 'secret-mail-password',
            'from_address' => 'info@example.com',
            'from_name' => 'Example',
            'alert_email' => 'alerts@example.com',
        ], $overrides);
    }

    public function test_only_super_admins_can_open_email_settings(): void
    {
        [$owner] = $this->ownerWithWorkspace('free');

        $this->actingAs($owner)->get(route('admin.mail.index'))->assertForbidden();
        $this->actingAs($owner)->put(route('admin.mail.update'), $this->validSettings())->assertForbidden();
        $this->assertFalse(app(PlatformMail::class)->isConfigured());

        $this->actingAs($this->superAdmin())->get(route('admin.mail.index'))->assertOk()
            ->assertSee('Email settings')->assertSee('No mail server is saved here.');
    }

    public function test_saved_settings_drive_the_mailer_and_alert_address(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin)->put(route('admin.mail.update'), $this->validSettings())
            ->assertRedirect()->assertSessionHasNoErrors();

        $stored = Setting::query()->whereNull('workspace_id')->where('key', PlatformMail::KEY)->value('value')['v'];
        $this->assertNotSame('secret-mail-password', $stored['password']);

        config(['mail.default' => 'log', 'zonseo.monitor.alert_email' => null]);
        app(PlatformMail::class)->apply();

        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('smtps', config('mail.mailers.smtp.scheme'));
        $this->assertSame('mail.example.com', config('mail.mailers.smtp.host'));
        $this->assertSame(465, config('mail.mailers.smtp.port'));
        $this->assertSame('info@example.com', config('mail.mailers.smtp.username'));
        $this->assertSame('secret-mail-password', config('mail.mailers.smtp.password'));
        $this->assertSame('info@example.com', config('mail.from.address'));
        $this->assertSame('Example', config('mail.from.name'));
        $this->assertSame('alerts@example.com', config('zonseo.monitor.alert_email'));

        $this->actingAs($admin)->get(route('admin.mail.index'))->assertOk()
            ->assertSee('mail.example.com')->assertSee('A password is saved.')
            ->assertDontSee('secret-mail-password');
    }

    public function test_blank_password_keeps_the_saved_one(): void
    {
        $admin = $this->superAdmin();
        $this->actingAs($admin)->put(route('admin.mail.update'), $this->validSettings());

        $this->actingAs($admin)->put(route('admin.mail.update'), $this->validSettings(['password' => '', 'port' => 587, 'security' => 'tls']))
            ->assertSessionHasNoErrors();

        app(PlatformMail::class)->apply();
        $this->assertSame('secret-mail-password', config('mail.mailers.smtp.password'));
        $this->assertSame(587, config('mail.mailers.smtp.port'));
        $this->assertSame('smtp', config('mail.mailers.smtp.scheme'));
        $this->assertTrue(config('mail.mailers.smtp.require_tls'));
    }

    public function test_settings_are_validated(): void
    {
        $this->actingAs($this->superAdmin())
            ->put(route('admin.mail.update'), $this->validSettings(['host' => 'https://mail.example.com', 'security' => 'magic', 'from_address' => 'nope']))
            ->assertSessionHasErrors(['host', 'security', 'from_address']);

        $this->assertFalse(app(PlatformMail::class)->isConfigured());
    }

    public function test_test_email_goes_through_the_saved_server(): void
    {
        Mail::fake();
        $admin = $this->superAdmin();

        $this->actingAs($admin)->post(route('admin.mail.test'), ['to' => 'someone@example.com'])
            ->assertSessionHas('flash.type', 'warning');

        $this->actingAs($admin)->put(route('admin.mail.update'), $this->validSettings());
        $this->actingAs($admin)->post(route('admin.mail.test'), ['to' => 'someone@example.com'])
            ->assertSessionHas('flash.type', 'success');
    }

    public function test_removing_settings_falls_back_to_the_environment(): void
    {
        $admin = $this->superAdmin();
        $this->actingAs($admin)->put(route('admin.mail.update'), $this->validSettings());

        $this->actingAs($admin)->delete(route('admin.mail.destroy'))->assertRedirect();

        $this->assertFalse(app(PlatformMail::class)->isConfigured());
        $this->actingAs($admin)->get(route('admin.mail.index'))->assertOk()->assertSee('No mail server is saved here.');
    }
}
