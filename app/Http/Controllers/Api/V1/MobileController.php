<?php

namespace App\Http\Controllers\Api\V1;

use App\Blueprints\Blueprint;
use App\Blueprints\BlueprintRegistry;
use App\Blueprints\Entity;
use App\Blueprints\Field;
use App\Models\ApiToken;
use App\Models\User;
use App\Models\Workspace;
use App\Support\Audit;
use App\Tenancy\WorkspaceContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Modules\Appointments\Models\Appointment;
use Modules\Contacts\Models\Contact;
use Modules\Helpdesk\Models\Ticket;
use Modules\Invoicing\Models\Invoice;
use Modules\Tasks\Models\Task;

/**
 * The Android and iOS apps. They sign in with the same email and password as the website, get a
 * token tied to one workspace, and build their screens from the same app definitions the website uses.
 */
class MobileController extends ApiController
{
    /** Built-in modules the phone apps have screens for, and the API path each one uses. */
    public const MODULES = [
        'contacts' => ['name' => 'Contacts', 'icon' => 'users', 'path' => 'contacts'],
        'tasks' => ['name' => 'Tasks', 'icon' => 'check-square', 'path' => 'tasks'],
        'helpdesk' => ['name' => 'Tickets', 'icon' => 'life-buoy', 'path' => 'tickets'],
        'invoicing' => ['name' => 'Invoices', 'icon' => 'file-text', 'path' => 'invoices'],
        'appointments' => ['name' => 'Appointments', 'icon' => 'calendar', 'path' => 'appointments'],
    ];

    public function __construct(protected BlueprintRegistry $blueprints) {}

    /** Email and password, plus the six-digit or recovery code when the person has two-factor sign-in on. */
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['required', 'string', 'max:80'],
            'code' => ['nullable', 'string', 'max:40'],
        ]);

        $user = User::where('email', $data['email'])->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => 'These details do not match our records.']);
        }

        if ($user->two_factor_secret && $user->two_factor_confirmed_at) {
            if (blank($data['code'] ?? null)) {
                return response()->json(['message' => 'Enter the code from your authenticator app.', 'two_factor' => true], 422);
            }
            if (! $this->passesTwoFactor($user, (string) $data['code'])) {
                throw ValidationException::withMessages(['code' => 'That code is not right. Try again.']);
            }
        }

        $workspace = $user->currentWorkspace && $user->belongsToWorkspace($user->currentWorkspace)
            ? $user->currentWorkspace
            : $user->workspaces()->orderBy('workspaces.id')->first();
        if (! $workspace) {
            throw ValidationException::withMessages(['email' => 'Finish setting up your business on the website first, then sign in here.']);
        }

        $newToken = $user->createToken('Phone: '.$data['device_name'], ApiToken::ACCESS['write']['abilities']);
        $newToken->accessToken->forceFill(['workspace_id' => $workspace->id, 'is_mobile' => true])->save();
        Audit::log('access', 'mobile-sign-in', $user->name.' signed in on the phone app ('.$data['device_name'].')', $user, workspace: $workspace);

        return response()->json(['data' => ['token' => $newToken->plainTextToken, 'workspace_id' => $workspace->id]], 201);
    }

    /** Everything the app needs to draw its menu and forms for the signed-in workspace. */
    public function bootstrap(Request $request, WorkspaceContext $context): JsonResponse
    {
        $user = $request->user();
        $workspace = $context->getOrFail();
        $access = $workspace->access();

        $modules = [];
        foreach (self::MODULES as $key => $module) {
            if ($workspace->hasModule($key)) {
                $modules[] = ['key' => $key, ...$module];
            }
        }

        $apps = collect($this->blueprints->all())
            ->filter(fn (Blueprint $blueprint) => $workspace->hasModule($blueprint->key))
            ->map(fn (Blueprint $blueprint) => [
                'key' => $blueprint->key,
                'suite' => $blueprint->suite,
                'name' => $blueprint->name,
                'icon' => $blueprint->icon,
                'description' => $blueprint->description,
                'entities' => collect($blueprint->entities)->map(fn (Entity $entity) => $this->entitySchema($entity))->values()->all(),
            ])->values()->all();

        return response()->json(['data' => [
            'user' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'role' => $user->roleIn($workspace)],
            'workspace' => [
                'id' => $workspace->id, 'name' => $workspace->name, 'currency_code' => $workspace->currency_code, 'timezone' => $workspace->timezone,
                'plan' => ['state' => $access->state, 'days_left' => $access->daysLeft(), 'blocked' => $access->isBlocked()],
            ],
            'workspaces' => $user->workspaces()->orderBy('workspaces.name')->get(['workspaces.id', 'workspaces.name'])
                ->map(fn (Workspace $item) => ['id' => $item->id, 'name' => $item->name])->all(),
            'members' => $workspace->members()->orderBy('users.name')->get(['users.id', 'users.name'])
                ->map(fn (User $member) => ['id' => $member->id, 'name' => $member->name])->all(),
            'choices' => [
                'contact_types' => Contact::TYPES,
                'contact_kinds' => Contact::KINDS,
                'task_statuses' => Task::STATUSES,
                'task_priorities' => Task::PRIORITIES,
                'ticket_statuses' => Ticket::STATUSES,
                'ticket_priorities' => Ticket::PRIORITIES,
                'invoice_statuses' => Invoice::STATUSES,
                'appointment_statuses' => Appointment::STATUSES,
            ],
            'modules' => $modules,
            'apps' => $apps,
        ]]);
    }

    /** Moves this phone's sign-in to another workspace the person belongs to. */
    public function switchWorkspace(Request $request): JsonResponse
    {
        $data = $request->validate(['workspace_id' => ['required', 'integer']]);
        $user = $request->user();
        $workspace = Workspace::find($data['workspace_id']);
        if (! $workspace || ! $user->belongsToWorkspace($workspace)) {
            throw ValidationException::withMessages(['workspace_id' => 'You are not a member of that workspace.']);
        }

        $user->currentAccessToken()->forceFill(['workspace_id' => $workspace->id])->save();

        return response()->json(['data' => ['workspace_id' => $workspace->id]]);
    }

    /** Signs this phone out; other phones and API keys keep working. */
    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }

    /** @return array<string, mixed> */
    protected function entitySchema(Entity $entity): array
    {
        $computed = $this->blueprints->computed($entity);

        return [
            'key' => $entity->key,
            'label' => $entity->label,
            'plural' => $entity->plural,
            'icon' => $entity->icon,
            'title_label' => $entity->titleLabel,
            'description' => $entity->description,
            'statuses' => (object) $entity->statuses,
            'status_tones' => (object) collect($entity->statuses)->map(fn (string $label, string $status) => $entity->statusTone($status))->all(),
            'default_status' => $entity->defaultStatus(),
            'contact_label' => $entity->contactLabel,
            'amount_label' => $entity->amountLabel,
            'amount_worked_out' => in_array('amount', $computed, true),
            'date_label' => $entity->dateLabel,
            'due_label' => $entity->dueLabel,
            'has_assignee' => $entity->hasAssignee,
            'list_fields' => array_map(fn (Field $field) => $field->key, $entity->listFields()),
            'fields' => array_values(array_map(fn (Field $field) => [
                'key' => $field->key,
                'label' => $field->label,
                'type' => $field->type,
                'options' => (object) $field->options,
                'required' => $field->required,
                'related_entity' => $field->relatedEntity,
                'worked_out' => in_array($field->key, $computed, true),
            ], $entity->fields)),
        ];
    }

    protected function passesTwoFactor(User $user, string $code): bool
    {
        $code = trim($code);
        if (app(TwoFactorAuthenticationProvider::class)->verify(decrypt($user->two_factor_secret), $code)) {
            return true;
        }

        if (in_array($code, $user->recoveryCodes(), true)) {
            $user->replaceRecoveryCode($code);

            return true;
        }

        return false;
    }
}
