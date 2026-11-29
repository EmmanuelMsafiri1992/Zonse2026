<?php

namespace Tests\Feature;

use App\Models\ApiToken;
use App\Models\Record;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PragmaRX\Google2FA\Google2FA;
use Tests\Concerns\InteractsWithWorkspaces;
use Tests\TestCase;

/** The Android and iOS apps: signing in, the bootstrap they draw their screens from, switching workspace and signing out. */
class MobileApiTest extends TestCase
{
    use InteractsWithWorkspaces;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedCatalogue();
    }

    /** @return array{0: User, 1: Workspace} */
    protected function clinicOwner(): array
    {
        [$owner, $workspace] = $this->ownerWithWorkspace();
        $workspace->enableModules(['contacts', 'tasks', 'clinic'], $owner);

        return [$owner, $workspace->fresh()];
    }

    protected function signIn(User $user, array $extra = []): string
    {
        return $this->postJson(route('api.v1.mobile.login'), ['email' => $user->email, 'password' => 'password', 'device_name' => 'Pixel 9', ...$extra])
            ->assertCreated()->json('data.token');
    }

    /** @return array<string, string> */
    protected function bearer(string $token): array
    {
        return ['Authorization' => 'Bearer '.$token, 'Accept' => 'application/json'];
    }

    public function test_signing_in_gives_a_phone_token_for_the_current_workspace(): void
    {
        [$owner, $workspace] = $this->clinicOwner();

        $token = $this->signIn($owner);

        $apiToken = ApiToken::sole();
        $this->assertTrue($apiToken->is_mobile);
        $this->assertSame($workspace->id, $apiToken->workspace_id);
        $this->assertSame(['read', 'write'], $apiToken->abilities);
        $this->assertSame('Phone: Pixel 9', $apiToken->name);
        $this->getJson(route('api.v1.me'), $this->bearer($token))->assertOk()->assertJsonPath('data.workspace.id', $workspace->id);
    }

    public function test_a_wrong_password_is_refused(): void
    {
        [$owner] = $this->clinicOwner();

        $this->postJson(route('api.v1.mobile.login'), ['email' => $owner->email, 'password' => 'nope', 'device_name' => 'Pixel'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->assertSame(0, ApiToken::count());
    }

    public function test_two_factor_sign_in_needs_the_code(): void
    {
        [$owner] = $this->clinicOwner();
        $google2fa = new Google2FA;
        $secret = $google2fa->generateSecretKey();
        $owner->forceFill([
            'two_factor_secret' => encrypt($secret),
            'two_factor_recovery_codes' => encrypt(json_encode(['recovery-one', 'recovery-two'])),
            'two_factor_confirmed_at' => now(),
        ])->save();

        $this->postJson(route('api.v1.mobile.login'), ['email' => $owner->email, 'password' => 'password', 'device_name' => 'iPhone'])
            ->assertUnprocessable()->assertJsonPath('two_factor', true);
        $this->postJson(route('api.v1.mobile.login'), ['email' => $owner->email, 'password' => 'password', 'device_name' => 'iPhone', 'code' => '000000'])
            ->assertUnprocessable()->assertJsonValidationErrors('code');

        $this->signIn($owner, ['code' => $google2fa->getCurrentOtp($secret)]);
        $this->signIn($owner, ['code' => 'recovery-one']);

        $this->assertNotContains('recovery-one', $owner->fresh()->recoveryCodes());
        $this->assertSame(2, ApiToken::count());
    }

    public function test_bootstrap_lists_the_enabled_apps_with_their_fields(): void
    {
        [$owner, $workspace] = $this->clinicOwner();
        $token = $this->signIn($owner);

        $response = $this->getJson(route('api.v1.mobile.bootstrap'), $this->bearer($token))->assertOk();

        $response->assertJsonPath('data.workspace.id', $workspace->id)
            ->assertJsonPath('data.user.role', 'owner')
            ->assertJsonPath('data.members.0.id', $owner->id);
        $this->assertContains('contacts', array_column($response->json('data.modules'), 'key'));
        $this->assertNotContains('helpdesk', array_column($response->json('data.modules'), 'key'));

        $apps = collect($response->json('data.apps'))->keyBy('key');
        $this->assertTrue($apps->has('clinic'));
        $this->assertFalse($apps->has('school'));
        $patients = collect($apps['clinic']['entities'])->firstWhere('key', 'patients');
        $this->assertNotEmpty($patients['fields']);
        $this->assertSame(['key', 'label', 'type', 'options', 'required', 'related_entity', 'worked_out'], array_keys($patients['fields'][0]));
        $this->assertArrayHasKey($patients['default_status'], $patients['statuses']);
    }

    public function test_the_phone_reads_and_writes_app_records_through_the_shared_api(): void
    {
        [$owner] = $this->clinicOwner();
        $token = $this->signIn($owner);

        $id = $this->postJson('/api/v1/apps/clinic/patients', ['title' => 'Grace Banda'], $this->bearer($token))->assertCreated()->json('data.id');

        $this->getJson('/api/v1/apps/clinic/patients', $this->bearer($token))->assertOk()->assertJsonPath('data.0.id', $id);
        $this->assertSame('Grace Banda', Record::findOrFail($id)->title);
    }

    public function test_switching_moves_the_token_to_another_workspace_the_person_belongs_to(): void
    {
        [$owner] = $this->clinicOwner();
        [, $other] = $this->ownerWithWorkspace();
        [, $stranger] = $this->ownerWithWorkspace();
        $other->members()->attach($owner->id, ['role' => 'member', 'joined_at' => now()]);
        $token = $this->signIn($owner);

        $this->postJson(route('api.v1.mobile.workspace'), ['workspace_id' => $stranger->id], $this->bearer($token))
            ->assertUnprocessable()->assertJsonValidationErrors('workspace_id');
        $this->postJson(route('api.v1.mobile.workspace'), ['workspace_id' => $other->id], $this->bearer($token))->assertOk();

        $this->assertSame($other->id, ApiToken::sole()->workspace_id);
        $this->getJson(route('api.v1.mobile.bootstrap'), $this->bearer($token))->assertOk()
            ->assertJsonPath('data.workspace.id', $other->id)->assertJsonPath('data.user.role', 'member');
    }

    public function test_signing_out_ends_only_this_phone(): void
    {
        [$owner] = $this->clinicOwner();
        $token = $this->signIn($owner);
        $this->signIn($owner);

        $this->postJson(route('api.v1.mobile.logout'), [], $this->bearer($token))->assertNoContent();

        $this->assertSame(1, ApiToken::count());
        $this->app['auth']->forgetGuards();
        $this->getJson(route('api.v1.mobile.bootstrap'), $this->bearer($token))->assertUnauthorized();
    }

    public function test_phone_sign_ins_stay_off_the_api_keys_page(): void
    {
        [$owner] = $this->clinicOwner();
        $this->signIn($owner);

        $this->actingAs($owner)->get(route('settings.api.index'))->assertOk()->assertDontSee('Phone: Pixel 9');
    }

    public function test_the_older_mobile_sign_in_also_makes_a_phone_token(): void
    {
        [$owner, $workspace] = $this->clinicOwner();

        $this->postJson(route('api.mobile.token'), ['email' => $owner->email, 'password' => 'password', 'workspace_id' => $workspace->id, 'device_name' => 'Galaxy A15'])
            ->assertOk()->assertJsonPath('data.workspace.id', $workspace->id);

        $apiToken = ApiToken::sole();
        $this->assertTrue($apiToken->is_mobile);
        $this->assertSame($workspace->id, $apiToken->workspace_id);
        $this->assertSame(0, ApiToken::keys()->count());
        $this->actingAs($owner)->get(route('settings.api.index'))->assertOk()->assertDontSee('Galaxy A15');
    }
}
