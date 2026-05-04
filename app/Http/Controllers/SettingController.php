<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class SettingController extends Controller
{
    public function index(): View
    {
        return view('settings.index', [
            'brands'      => Brand::orderBy('sort_order')->get(),
            'rolesCount'  => Role::count(),
            'permsCount'  => Permission::count(),
            'usersCount'  => DB::table('users')->count(),
        ]);
    }

    /* ----------------------- Brands ----------------------- */

    public function brands(): View
    {
        return view('settings.brands.index', [
            'brands' => Brand::orderBy('sort_order')->get(),
        ]);
    }

    public function editBrand(Brand $brand): View
    {
        return view('settings.brands.form', [
            'brand' => $brand,
        ]);
    }

    public function updateBrand(Request $request, Brand $brand): RedirectResponse
    {
        $data = $request->validate([
            'name'                 => ['required', 'string', 'max:255'],
            'legal_name'           => ['nullable', 'string', 'max:255'],
            'type'                 => ['required', 'string', 'max:32'],
            'color'                => ['required', 'string', 'max:16'],
            'phone'                => ['nullable', 'string', 'max:32'],
            'email'                => ['nullable', 'email', 'max:255'],
            'website'              => ['nullable', 'string', 'max:255'],
            'tin'                  => ['nullable', 'string', 'max:64'],
            'vrn'                  => ['nullable', 'string', 'max:64'],
            'address'              => ['nullable', 'string'],
            'invoice_prefix'       => ['required', 'string', 'max:32'],
            'proforma_prefix'      => ['required', 'string', 'max:32'],
            'receipt_prefix'       => ['required', 'string', 'max:32'],
            'whatsapp_sender'      => ['nullable', 'string', 'max:32'],
            'sms_sender'           => ['nullable', 'string', 'max:32'],
            'default_terms'        => ['nullable', 'string'],
            'payment_instructions' => ['nullable', 'string'],
            'is_active'            => ['nullable', 'boolean'],
            'sort_order'           => ['nullable', 'integer', 'min:0'],

            'bank_accounts'                 => ['nullable', 'array'],
            'bank_accounts.*.bank'          => ['nullable', 'string', 'max:120'],
            'bank_accounts.*.account_no'    => ['nullable', 'string', 'max:64'],
            'bank_accounts.*.account_name'  => ['nullable', 'string', 'max:255'],
            'bank_accounts.*.swift'         => ['nullable', 'string', 'max:32'],

            'mobile_money'                 => ['nullable', 'array'],
            'mobile_money.*.provider'      => ['nullable', 'string', 'max:32'],
            'mobile_money.*.number'        => ['nullable', 'string', 'max:32'],
            'mobile_money.*.account_name'  => ['nullable', 'string', 'max:255'],
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $data['bank_accounts'] = array_values(array_filter($data['bank_accounts'] ?? [], fn ($r) => ! empty($r['bank']) || ! empty($r['account_no'])));
        $data['mobile_money']  = array_values(array_filter($data['mobile_money']  ?? [], fn ($r) => ! empty($r['provider']) || ! empty($r['number'])));

        $brand->update($data);

        return redirect()
            ->route('settings.brands.edit', $brand)
            ->with('success', "Brand {$brand->name} updated.");
    }

    /* ----------------------- App preferences ----------------------- */

    public function app(): View
    {
        return view('settings.app', [
            'appName'   => config('app.name'),
            'timezone'  => config('app.timezone'),
            'locale'    => config('app.locale'),
            'currency'  => Setting::get('app', 'currency', 'TZS'),
            'fiscalStart' => Setting::get('app', 'fiscal_year_start', '01-01'),
            'taxRate'   => Setting::get('app', 'default_tax_rate', 18),
            'rounding'  => Setting::get('app', 'rounding_mode', 'half_up'),
            'overdueDays' => Setting::get('app', 'overdue_after_days', 7),
        ]);
    }

    public function updateApp(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'currency'           => ['required', 'string', 'max:8'],
            'fiscal_year_start'  => ['required', 'string', 'regex:/^\d{2}-\d{2}$/'],
            'default_tax_rate'   => ['required', 'numeric', 'min:0', 'max:100'],
            'rounding_mode'      => ['required', 'in:half_up,half_down,half_even,floor,ceil'],
            'overdue_after_days' => ['required', 'integer', 'min:0', 'max:365'],
        ]);

        foreach ($data as $key => $value) {
            Setting::put('app', $key, $value);
        }

        return back()->with('success', 'App preferences saved.');
    }

    /* ----------------------- WhatsApp Cloud API ----------------------- */

    public function whatsapp(): View
    {
        $client = app(\App\Services\WhatsAppCloudClient::class);

        // Per-template config: each key has enabled / template name / lang
        $templates = collect(['invoice_ready', 'payment_received', 'job_ready'])
            ->mapWithKeys(fn ($k) => [$k => [
                'enabled' => (bool)   Setting::get('wa_template', $k . ':enabled', true),
                'name'    => (string) Setting::get('wa_template', $k . ':name',    $k),
                'lang'    => (string) Setting::get('wa_template', $k . ':lang',    'en'),
            ]]);

        return view('settings.whatsapp', [
            'cfg'          => $client->config(),
            'isConfigured' => $client->isConfigured(),
            'botEnabled'   => (bool) Setting::get('bot', 'enabled', true),
            'templates'    => $templates,
            'inboundBrandId' => (int) Setting::get('whatsapp', 'brand_id', 0),
            'allBrands'    => \App\Models\Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
        ]);
    }

    public function updateWhatsapp(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token'            => ['nullable', 'string', 'max:1000'],
            'phone_number_id'  => ['nullable', 'string', 'max:64'],
            'api_version'      => ['nullable', 'string', 'max:16'],
            'api_base'         => ['nullable', 'url', 'max:255'],
            'default_template' => ['nullable', 'string', 'max:120'],
            'verify_token'     => ['nullable', 'string', 'max:120'],
            'app_secret'       => ['nullable', 'string', 'max:200'],
            'enabled'          => ['nullable', 'boolean'],
            'brand_id'         => ['nullable', 'integer', 'exists:brands,id'],
            'bot_enabled'      => ['nullable', 'boolean'],
            'templates'        => ['nullable', 'array'],
            'templates.*.enabled' => ['nullable', 'boolean'],
            'templates.*.name'    => ['nullable', 'string', 'max:120'],
            'templates.*.lang'    => ['nullable', 'string', 'max:8'],
        ]);

        // Don't overwrite saved token / app_secret with blank — treat empty as "leave alone".
        if (empty($data['token']))      { unset($data['token']); }
        if (empty($data['app_secret'])) { unset($data['app_secret']); }

        foreach (['token','phone_number_id','api_version','api_base','default_template','verify_token','app_secret','brand_id'] as $key) {
            if (array_key_exists($key, $data)) {
                Setting::put('whatsapp', $key, $data[$key]);
            }
        }
        Setting::put('whatsapp', 'enabled', $request->boolean('enabled'));
        Setting::put('bot', 'enabled', $request->boolean('bot_enabled'));

        foreach (['invoice_ready','payment_received','job_ready'] as $key) {
            $row = $data['templates'][$key] ?? [];
            Setting::put('wa_template', $key . ':enabled', (bool) ($row['enabled'] ?? false));
            Setting::put('wa_template', $key . ':name',    (string) ($row['name'] ?: $key));
            Setting::put('wa_template', $key . ':lang',    (string) ($row['lang'] ?: 'en'));
        }

        return back()->with('success', 'WhatsApp config saved.');
    }

    public function testWhatsapp(Request $request, \App\Services\WhatsAppCloudClient $wa): RedirectResponse
    {
        $data = $request->validate([
            'recipient' => ['required', 'string', 'max:32'],
            'body'      => ['required', 'string', 'max:2000'],
        ]);

        if (! $wa->isConfigured()) {
            return back()->with('error', 'WhatsApp Cloud API is not configured (token / phone_number_id / enabled).');
        }

        try {
            $r = $wa->sendText($data['recipient'], $data['body']);
            return back()->with(
                $r['ok'] ? 'success' : 'error',
                $r['ok']
                    ? "Test message accepted by Meta · provider_id={$r['provider_id']}"
                    : 'Meta returned error: ' . ($r['raw']['error']['message'] ?? ('HTTP ' . $r['status_code']))
            );
        } catch (\Throwable $e) {
            return back()->with('error', 'Test send failed: ' . $e->getMessage());
        }
    }

    /* ----------------------- NextSMS ----------------------- */

    public function sms(\App\Services\NextSmsClient $sms): View
    {
        $balance = null;
        try { if ($sms->isConfigured()) $balance = $sms->balance(); } catch (\Throwable) {}
        return view('settings.sms', [
            'cfg'          => $sms->config(),
            'isConfigured' => $sms->isConfigured(),
            'balance'      => $balance,
        ]);
    }

    public function updateSms(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'username'       => ['nullable', 'string', 'max:120'],
            'password'       => ['nullable', 'string', 'max:255'],
            'sender_id'      => ['nullable', 'string', 'max:32'],
            'api_base'       => ['nullable', 'url', 'max:255'],
            'callback_url'   => ['nullable', 'url', 'max:255'],
            'webhook_token'  => ['nullable', 'string', 'max:255'],
            'webhook_ips'    => ['nullable', 'string', 'max:1000'],
            'enabled'        => ['nullable', 'boolean'],
        ]);
        if (empty($data['password'])) unset($data['password']);
        if (empty($data['username'])) unset($data['username']);
        if (empty($data['webhook_token'])) unset($data['webhook_token']);

        foreach ($data as $key => $value) {
            Setting::put('nextsms', $key, $value);
        }
        Setting::put('nextsms', 'enabled', $request->boolean('enabled'));
        return back()->with('success', 'NextSMS config saved.');
    }

    public function testSms(Request $request, \App\Services\NextSmsClient $sms): RedirectResponse
    {
        $data = $request->validate([
            'mode'       => ['required', 'in:single,bulk,scheduled'],
            'recipient'  => ['nullable', 'string', 'max:32'],
            'recipients' => ['nullable', 'string', 'max:5000'],
            'body'       => ['required', 'string', 'max:1000'],
            'date'       => ['nullable', 'date'],
            'time'       => ['nullable', 'string', 'max:8'],
        ]);

        if (! $sms->isConfigured()) {
            return back()->with('error', 'NextSMS is not configured.');
        }

        try {
            if ($data['mode'] === 'bulk') {
                $list = preg_split('/[,\s]+/', (string) ($data['recipients'] ?? ''), -1, PREG_SPLIT_NO_EMPTY);
                $r = $sms->sendBulk($list, $data['body']);
                return back()->with($r['ok'] ? 'success' : 'error',
                    "Bulk: {$r['accepted']} accepted (HTTP {$r['status_code']})."
                );
            }
            if ($data['mode'] === 'scheduled') {
                $when = \Carbon\Carbon::parse(($data['date'] ?? now()->toDateString()) . ' ' . ($data['time'] ?? '12:00'));
                $r = $sms->scheduleText($data['recipient'], $data['body'], $when);
                return back()->with($r['ok'] ? 'success' : 'error',
                    $r['ok'] ? "Scheduled · provider_id={$r['provider_id']} · status={$r['provider_status']}"
                             : 'NextSMS error: ' . ($r['raw']['message'] ?? ('HTTP ' . $r['status_code'])));
            }
            $r = $sms->sendText($data['recipient'], $data['body']);
            return back()->with($r['ok'] ? 'success' : 'error',
                $r['ok'] ? "Sent · provider_id={$r['provider_id']} · status={$r['provider_status']}"
                         : 'NextSMS error: ' . ($r['raw']['message'] ?? ('HTTP ' . $r['status_code'])));
        } catch (\Throwable $e) {
            return back()->with('error', 'Test send failed: ' . $e->getMessage());
        }
    }

    /* ----------------------- Loan reminders ----------------------- */

    public function loanReminders(): View
    {
        $cfg = [
            'enabled'  => (bool)   Setting::get('loan_reminders', 'enabled', true),
            'days'     => (int)    Setting::get('loan_reminders', 'days', 3),
            'to'       => (string) Setting::get('loan_reminders', 'to', ''),
            'last_run' => (string) Setting::get('loan_reminders', 'last_run', ''),
        ];
        return view('settings.loan-reminders', ['cfg' => $cfg]);
    }

    public function updateLoanReminders(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'enabled' => ['nullable', 'boolean'],
            'days'    => ['required', 'integer', 'min:0', 'max:30'],
            'to'      => ['nullable', 'string', 'max:32'],
        ]);
        Setting::put('loan_reminders', 'enabled',  $request->boolean('enabled'));
        Setting::put('loan_reminders', 'days',     (int) $data['days']);
        Setting::put('loan_reminders', 'to',       $data['to'] ?? '');
        Setting::put('loan_reminders', 'last_run', '');  // re-trigger today after a config change
        return back()->with('success', 'Loan reminder settings saved.');
    }

    public function runLoanReminders(Request $request): RedirectResponse
    {
        // Force a re-run by clearing the daily marker.
        Setting::put('loan_reminders', 'last_run', '');
        $exit = \Illuminate\Support\Facades\Artisan::call('loans:run-reminders');
        $output = \Illuminate\Support\Facades\Artisan::output();
        return back()->with($exit === 0 ? 'success' : 'error',
            'loans:run-reminders → ' . trim(preg_replace('/\s+/', ' ', $output)));
    }

    /* ----------------------- Invoice reminders ----------------------- */

    public function invoiceReminders(): View
    {
        $cfg = [
            'enabled'         => (bool)   Setting::get('invoice_reminders', 'enabled', true),
            'days'            => (int)    Setting::get('invoice_reminders', 'days', 3),
            'channel_pref'    => (string) Setting::get('invoice_reminders', 'channel_pref', 'whatsapp'),
            'overdue_max_age' => (int)    Setting::get('invoice_reminders', 'overdue_max_age', 60),
        ];
        return view('settings.invoice-reminders', ['cfg' => $cfg]);
    }

    public function updateInvoiceReminders(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'enabled'         => ['nullable', 'boolean'],
            'days'            => ['required', 'integer', 'min:0', 'max:30'],
            'channel_pref'    => ['required', 'in:whatsapp,sms'],
            'overdue_max_age' => ['required', 'integer', 'min:1', 'max:365'],
        ]);
        Setting::put('invoice_reminders', 'enabled',         $request->boolean('enabled'));
        Setting::put('invoice_reminders', 'days',            (int) $data['days']);
        Setting::put('invoice_reminders', 'channel_pref',    $data['channel_pref']);
        Setting::put('invoice_reminders', 'overdue_max_age', (int) $data['overdue_max_age']);
        return back()->with('success', 'Invoice reminder settings saved.');
    }

    public function runInvoiceReminders(): RedirectResponse
    {
        $exit = \Illuminate\Support\Facades\Artisan::call('invoices:remind-clients');
        $output = \Illuminate\Support\Facades\Artisan::output();
        return back()->with($exit === 0 ? 'success' : 'error',
            'invoices:remind-clients → ' . trim(preg_replace('/\s+/', ' ', $output)));
    }

    /* ----------------------- Monthly digest ----------------------- */

    public function digest(): View
    {
        return view('settings.digest', [
            'recipients' => (string) Setting::get('digest', 'recipients', ''),
            'last_run'   => (string) Setting::get('digest', 'last_run', ''),
        ]);
    }

    public function updateDigest(Request $request): RedirectResponse
    {
        $data = $request->validate(['recipients' => ['nullable', 'string', 'max:2000']]);
        Setting::put('digest', 'recipients', $data['recipients'] ?? '');
        return back()->with('success', 'Digest recipients saved.');
    }

    public function runDigest(Request $request): RedirectResponse
    {
        $args = ['--dry-run' => $request->boolean('dry')];
        if ($request->filled('month')) $args['--month'] = $request->input('month');
        $exit = \Illuminate\Support\Facades\Artisan::call('reports:send-monthly-digest', $args);
        $output = \Illuminate\Support\Facades\Artisan::output();
        Setting::put('digest', 'last_run', now()->toIso8601String());
        return back()->with($exit === 0 ? 'success' : 'error',
            'reports:send-monthly-digest → ' . trim(preg_replace('/\s+/', ' ', $output)));
    }

    /* ----------------------- Roles & permissions ----------------------- */

    public function roles(): View
    {
        $roles = Role::with('permissions:id,name')->orderBy('id')->get();
        $permissionGroups = Permission::orderBy('name')->get()
            ->groupBy(fn ($p) => explode('.', $p->name)[0]);

        return view('settings.roles', [
            'roles'            => $roles,
            'permissionGroups' => $permissionGroups,
        ]);
    }

    public function editRole(Role $role): View
    {
        $permissionGroups = Permission::orderBy('name')->get()
            ->groupBy(fn ($p) => explode('.', $p->name)[0]);

        return view('settings.role-edit', [
            'role'              => $role,
            'permissionGroups'  => $permissionGroups,
            'assignedIds'       => $role->permissions->pluck('id')->all(),
            'isProtected'       => strcasecmp($role->name, 'Super Admin') === 0,
        ]);
    }

    public function updateRole(Request $request, Role $role): RedirectResponse
    {
        $data = $request->validate([
            'name'            => ['required', 'string', 'max:120', 'unique:roles,name,' . $role->id],
            'permission_ids'  => ['nullable', 'array'],
            'permission_ids.*'=> ['integer', 'exists:permissions,id'],
        ]);

        $isSuper = strcasecmp($role->name, 'Super Admin') === 0;
        $newName = $isSuper ? $role->name : $data['name']; // never rename Super Admin

        $role->update(['name' => $newName]);

        if ($isSuper) {
            $role->syncPermissions(Permission::all());
        } else {
            $role->permissions()->sync($data['permission_ids'] ?? []);
        }

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()
            ->route('settings.roles.edit', $role)
            ->with('success', "Role \"{$role->name}\" updated.");
    }

    public function storeRole(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:roles,name'],
        ]);

        $role = Role::create(['name' => $data['name'], 'guard_name' => 'web']);

        return redirect()
            ->route('settings.roles.edit', $role)
            ->with('success', "Role \"{$role->name}\" created. Assign permissions below.");
    }

    /* ----------------------- Users ----------------------- */

    public function users(Request $request): View
    {
        $q      = trim((string) $request->query('q', ''));
        $status = $request->query('status');
        $roleId = $request->query('role_id');

        $users = User::query()
            ->with(['roles:id,name', 'defaultBrand:id,name,color'])
            ->when($q !== '', fn ($qb) => $qb->where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")
                  ->orWhere('email', 'like', "%{$q}%")
                  ->orWhere('phone', 'like', "%{$q}%");
            }))
            ->when($status === 'active',   fn ($qb) => $qb->where('status', 'active'))
            ->when($status === 'disabled', fn ($qb) => $qb->where('status', '!=', 'active'))
            ->when($status === 'no_login', fn ($qb) => $qb->where('can_login', false))
            ->when($roleId, fn ($qb, $rid) => $qb->whereHas('roles', fn ($r) => $r->where('roles.id', $rid)))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('settings.users.index', [
            'users'   => $users,
            'roles'   => Role::orderBy('name')->get(['id','name']),
            'filters' => compact('q','status','roleId'),
        ]);
    }

    public function createUser(): View
    {
        return view('settings.users.form', $this->userFormData(new User([
            'status'    => 'active',
            'can_login' => true,
        ]), [], []));
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'             => ['required', 'string', 'max:255'],
            'email'            => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone'            => ['nullable', 'string', 'max:32'],
            'password'         => ['required', \Illuminate\Validation\Rules\Password::min(10)->letters()->numbers()->mixedCase()],
            'status'           => ['required', Rule::in(['active','suspended','invited'])],
            'can_login'        => ['nullable', 'boolean'],
            'default_brand_id' => ['nullable', 'exists:brands,id'],
            'brand_ids'        => ['nullable', 'array'],
            'brand_ids.*'      => ['integer', 'exists:brands,id'],
            'role_ids'         => ['nullable', 'array'],
            'role_ids.*'       => ['integer', 'exists:roles,id'],
        ]);

        $user = User::create([
            'name'             => $data['name'],
            'email'            => $data['email'],
            'phone'            => $data['phone'] ?? null,
            'password'         => Hash::make($data['password']),
            'status'           => $data['status'],
            'can_login'        => $request->boolean('can_login'),
            'default_brand_id' => $data['default_brand_id'] ?? null,
        ]);

        $user->brands()->sync($data['brand_ids'] ?? []);
        if (! empty($data['role_ids'])) {
            $user->syncRoles(Role::whereIn('id', $data['role_ids'])->pluck('name')->all());
        }

        return redirect()
            ->route('settings.users.edit', $user)
            ->with('success', "User \"{$user->name}\" created.");
    }

    public function editUser(User $user): View
    {
        $user->load(['roles:id,name', 'brands:id,name,color']);

        return view('settings.users.form', $this->userFormData(
            $user,
            $user->roles->pluck('id')->all(),
            $user->brands->pluck('id')->all(),
        ));
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name'             => ['required', 'string', 'max:255'],
            'email'            => ['required', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'phone'            => ['nullable', 'string', 'max:32'],
            'password'         => ['nullable', \Illuminate\Validation\Rules\Password::min(10)->letters()->numbers()->mixedCase()],
            'status'           => ['required', Rule::in(['active','suspended','invited'])],
            'can_login'        => ['nullable', 'boolean'],
            'default_brand_id' => ['nullable', 'exists:brands,id'],
            'brand_ids'        => ['nullable', 'array'],
            'brand_ids.*'      => ['integer', 'exists:brands,id'],
            'role_ids'         => ['nullable', 'array'],
            'role_ids.*'       => ['integer', 'exists:roles,id'],
        ]);

        $isSelf      = $request->user()->id === $user->id;
        $isCurrentSA = $user->hasRole('Super Admin');

        $patch = [
            'name'             => $data['name'],
            'email'            => $data['email'],
            'phone'            => $data['phone'] ?? null,
            'status'           => $isSelf ? 'active' : $data['status'], // can't suspend self
            'can_login'        => $isSelf ? true : $request->boolean('can_login'), // can't lock self out
            'default_brand_id' => $data['default_brand_id'] ?? null,
        ];
        if (! empty($data['password'])) {
            $patch['password'] = Hash::make($data['password']);
        }
        $user->update($patch);

        $user->brands()->sync($data['brand_ids'] ?? []);

        $newRoleNames = Role::whereIn('id', $data['role_ids'] ?? [])->pluck('name')->all();
        // Self-edit + currently Super Admin: refuse to drop the Super Admin role.
        if ($isSelf && $isCurrentSA && ! in_array('Super Admin', $newRoleNames, true)) {
            $newRoleNames[] = 'Super Admin';
        }
        $user->syncRoles($newRoleNames);

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()
            ->route('settings.users.edit', $user)
            ->with('success', "User \"{$user->name}\" updated.");
    }

    public function destroyUser(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->id === $user->id) {
            return back()->with('error', 'You cannot delete your own account.');
        }
        if ($user->hasRole('Super Admin') && User::role('Super Admin')->count() <= 1) {
            return back()->with('error', 'Cannot delete the last Super Admin.');
        }

        $name = $user->name;
        $user->delete();

        return redirect()
            ->route('settings.users.index')
            ->with('success', "User \"{$name}\" deleted.");
    }

    private function userFormData(User $user, array $roleIds, array $brandIds): array
    {
        return [
            'user'         => $user,
            'roles'        => Role::orderBy('name')->get(['id','name']),
            'brands'       => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
            'assignedRoles'  => $roleIds,
            'assignedBrands' => $brandIds,
        ];
    }

    public function destroyRole(Role $role): RedirectResponse
    {
        if (strcasecmp($role->name, 'Super Admin') === 0) {
            return back()->with('error', 'Super Admin role is protected and cannot be deleted.');
        }
        if ($role->users()->exists()) {
            return back()->with('error', "Cannot delete \"{$role->name}\" — users are still assigned to it.");
        }

        $name = $role->name;
        $role->delete();

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()
            ->route('settings.roles')
            ->with('success', "Role \"{$name}\" deleted.");
    }
}
