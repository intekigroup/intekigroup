<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Client;
use App\Models\Department;
use App\Models\ExpenseCategory;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class InteKiOsSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedPermissions();
        $this->seedRoles();
        $brands       = $this->seedBrands();
        $departments  = $this->seedDepartments();
        $this->seedExpenseCategories();
        $this->seedServiceCatalog($brands);
        $this->seedUsersAndStaff($brands, $departments);
        $this->seedDemoClients($brands);
    }

    private function seedPermissions(): void
    {
        $modules = [
            'brand', 'user', 'role',
            'client', 'lead', 'quotation', 'invoice', 'payment', 'receipt',
            'expense', 'project', 'printing', 'invitepro', 'subscription', 'video_project',
            'staff', 'attendance', 'leave', 'advance', 'payroll', 'activity',
            'task', 'communication', 'campaign', 'automation', 'report', 'setting',
            'supplier', 'stock', 'loan',
        ];

        $actions = [
            'view', 'create', 'edit', 'delete', 'approve', 'reject', 'send',
            'export', 'print', 'assign', 'cancel', 'pay', 'close', 'configure',
        ];

        foreach ($modules as $m) {
            foreach ($actions as $a) {
                Permission::firstOrCreate(['name' => "{$m}.{$a}", 'guard_name' => 'web']);
            }
        }

        // module-specific extra actions
        Permission::firstOrCreate(['name' => 'expense.recurring', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'audit.view',        'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'payment.reconcile', 'guard_name' => 'web']);
    }

    private function seedRoles(): void
    {
        $roles = [
            'Super Admin'          => null, // gets all
            'CEO'                  => '*',
            'General Manager'      => '*',
            'Brand Manager'        => ['client.*','lead.*','quotation.*','invoice.view','invoice.send','expense.view','expense.approve','printing.*','invitepro.*','subscription.*','video_project.*','project.*','task.*','communication.*','report.view'],
            'Accountant'           => ['client.view','invoice.*','payment.*','payment.reconcile','receipt.*','expense.*','expense.recurring','supplier.*','loan.*','report.view','report.export','audit.view'],
            'Procurement Officer'  => ['supplier.*','expense.view','expense.create','report.view'],
            'HR Manager'           => ['staff.*','attendance.*','leave.*','advance.*','payroll.*','activity.*','report.view','audit.view'],
            'Sales Officer'        => ['client.*','lead.*','quotation.*','invoice.view','invoice.create','invoice.send','communication.*','task.view','task.create'],
            'Project Manager'      => ['project.*','task.*','client.view','quotation.view','invoice.view','expense.view','report.view'],
            'Designer'             => ['task.view','task.edit','printing.view','activity.*','project.view'],
            'Developer'            => ['task.view','task.edit','project.*','activity.*'],
            'Printing Manager'     => ['printing.*','project.view','client.view','invoice.view','invoice.create','expense.view','expense.create','task.*','activity.*','stock.*'],
            'Printing Staff'       => ['printing.view','printing.edit','task.view','task.edit','activity.*','stock.view','stock.edit'],
            'Installer'            => ['printing.view','printing.edit','activity.*','expense.create','stock.view'],
            'InvitePro Operator'   => ['invitepro.*','communication.*','client.view','activity.*'],
            'InvitePro Manager'    => ['invitepro.*','client.*','communication.*','report.view'],
            'Subscription Manager' => ['subscription.*','invoice.view','invoice.create','invoice.send','client.*','communication.*','report.view'],
            'Video Editor'         => ['video_project.view','video_project.edit','task.view','activity.*'],
            'WhatsApp Admin'       => ['communication.*','automation.*','campaign.*','setting.configure'],
            'Marketing Officer'    => ['campaign.*','communication.*','client.view','report.view'],
            'Staff'                => ['activity.*','task.view','task.edit'],
            'Freelancer'           => ['task.view','task.edit','activity.create','activity.view'],
            'Client Support'       => ['client.view','communication.*','task.*'],
        ];

        foreach ($roles as $name => $perms) {
            $role = Role::firstOrCreate(['name' => $name, 'guard_name' => 'web']);

            if ($perms === null) {
                $role->syncPermissions(Permission::all());
                continue;
            }
            if ($perms === '*') {
                $role->syncPermissions(Permission::all());
                continue;
            }

            $resolved = collect($perms)->flatMap(function ($p) {
                if (str_ends_with($p, '.*')) {
                    $module = substr($p, 0, -2);
                    return Permission::where('name', 'like', "{$module}.%")->pluck('name');
                }
                return [$p];
            })->unique()->values()->all();

            $role->syncPermissions($resolved);
        }
    }

    private function seedBrands(): array
    {
        $defs = [
            ['code' => 'IDS',    'name' => 'Inteki Digital Solutions', 'type' => 'main',     'color' => '#1a3fe6', 'invoice_prefix' => 'IDS-INV',    'proforma_prefix' => 'IDS-PI',    'receipt_prefix' => 'IDS-REC'],
            ['code' => 'PRINT',  'name' => 'Inteki Printing',          'type' => 'printing', 'color' => '#e25822', 'invoice_prefix' => 'PRINT-INV',  'proforma_prefix' => 'PRINT-PI',  'receipt_prefix' => 'PRINT-REC'],
            ['code' => 'INVITE', 'name' => 'InvitePro',                'type' => 'event',    'color' => '#9333ea', 'invoice_prefix' => 'INVITE-INV', 'proforma_prefix' => 'INVITE-PI', 'receipt_prefix' => 'INVITE-REC'],
            ['code' => 'SOFT',   'name' => 'SoftShop',                 'type' => 'saas',     'color' => '#0ea5e9', 'invoice_prefix' => 'SOFT-INV',   'proforma_prefix' => 'SOFT-PI',   'receipt_prefix' => 'SOFT-REC'],
            ['code' => 'MICRO',  'name' => 'MicroFin',                 'type' => 'saas',     'color' => '#16a34a', 'invoice_prefix' => 'MICRO-INV',  'proforma_prefix' => 'MICRO-PI',  'receipt_prefix' => 'MICRO-REC'],
            ['code' => 'TIME',   'name' => 'Timeless Productions',     'type' => 'media',    'color' => '#dc2626', 'invoice_prefix' => 'TIME-INV',   'proforma_prefix' => 'TIME-PI',   'receipt_prefix' => 'TIME-REC'],
        ];

        $brands = [];
        foreach ($defs as $i => $def) {
            $brands[$def['code']] = Brand::updateOrCreate(
                ['code' => $def['code']],
                array_merge($def, [
                    'phone'   => '+255 745 389 941',
                    'email'   => 'info@intekidigital.co.tz',
                    'website' => 'intekidigital.co.tz',
                    'address' => 'Dodoma, Tanzania',
                    'tin'     => '141 355 538',
                    'is_active'  => true,
                    'sort_order' => $i,
                    'bank_accounts' => [[
                        'bank'       => 'NMB Bank',
                        'account_no' => '50510143781',
                        'account_name' => 'In-teki Digital Solutions',
                    ]],
                    'mobile_money' => [
                        ['provider' => 'M-Pesa',  'number' => '+255 745 389 941'],
                        ['provider' => 'Airtel',  'number' => '+255 685 389 941'],
                    ],
                    'whatsapp_sender' => '+255 745 389 941',
                    'sms_sender'      => 'INTEKI',
                    'default_terms'   => 'Payment is due as per agreed terms. Thank you for choosing ' . $def['name'] . '.',
                    'payment_instructions' => 'Pay to NMB Bank · A/C 50510143781 · In-teki Digital Solutions, or M-Pesa +255 745 389 941.',
                ])
            );
        }
        return $brands;
    }

    /** @return array<string,Department> */
    private function seedDepartments(): array
    {
        $names = ['Management','Finance','Sales & Marketing','Design','Software Development','Printing Production','Installation','InvitePro Operations','Video Production','HR & Admin','Customer Support'];
        $out = [];
        foreach ($names as $n) {
            $out[$n] = Department::updateOrCreate(['slug' => Str::slug($n)], ['name' => $n, 'is_active' => true]);
        }
        return $out;
    }

    private function seedExpenseCategories(): void
    {
        $tree = [
            'general' => ['Rent','Utilities','Office Operations','Communication','Transport','Meals','Marketing','Bank Charges','Licenses & Compliance','Software Tools','Maintenance','Miscellaneous'],
            'printing' => ['Printing Materials','Signage Materials','Installation Materials','Metal Works','Labour','Machine Costs','Delivery/Installation','Outsourced Printing'],
            'software' => ['Development Cost','Hosting/Server','Third-party APIs','UI/UX Assets','Testing','Deployment','Training'],
            'invitepro' => ['Card Design Cost','WhatsApp Cost','SMS Cost','Phone Call Follow-up','QR Scanning','Event Staff','Transport','Printing Support'],
            'subscription' => ['Setup Cost','Training Cost','Support Cost','Hosting Cost','Customization Cost','API Cost','Maintenance'],
            'video' => ['Crew Payment','Equipment','Transport','Accommodation','Meals','Editing','Music/Assets','Delivery','Location Cost'],
            'hrm' => ['Salary','Allowance','Advance','Commission','Bonus','Training','Medical/Welfare','Recruitment'],
        ];

        foreach ($tree as $group => $items) {
            foreach ($items as $name) {
                ExpenseCategory::updateOrCreate(
                    ['slug' => Str::slug("{$group}-{$name}")],
                    ['name' => $name, 'group' => $group, 'is_active' => true]
                );
            }
        }
    }

    private function seedServiceCatalog(array $brands): void
    {
        $catalog = [
            'IDS' => [
                'Software & Web' => [
                    ['System development', 'project'],
                    ['Website design', 'project'],
                    ['Website development', 'project'],
                    ['Mobile app design', 'project'],
                    ['Mobile app development', 'project'],
                    ['UI/UX design', 'project'],
                    ['Software maintenance', 'one_time'],
                ],
                'Hosting & Domains' => [
                    ['Domain registration', 'subscription'],
                    ['Hosting (Shared)', 'subscription'],
                    ['Hosting (VPS)', 'subscription'],
                    ['SSL Certificate', 'subscription'],
                ],
                'Marketing & Training' => [
                    ['SEO', 'subscription'],
                    ['Social media management', 'subscription'],
                    ['Graphics design', 'one_time'],
                    ['AI training', 'one_time'],
                    ['IT training', 'one_time'],
                    ['Business consulting', 'one_time'],
                ],
            ],
            'PRINT' => [
                'Signage' => [
                    ['3D signage', 'printing_job'], ['2D signage', 'printing_job'],
                    ['Backlight signage', 'printing_job'], ['Pylons', 'printing_job'],
                ],
                'Print Production' => [
                    ['Banners', 'printing_job'], ['Stickers', 'printing_job'],
                    ['DTF printing', 'printing_job'], ['Embroidery', 'printing_job'],
                    ['Flyers', 'printing_job'], ['Company profile', 'printing_job'],
                    ['Trifolds', 'printing_job'], ['Brochures', 'printing_job'],
                    ['Books', 'printing_job'], ['Diaries', 'printing_job'],
                    ['Posters', 'printing_job'], ['Business cards', 'printing_job'],
                    ['Receipt books', 'printing_job'], ['Invoice books', 'printing_job'],
                ],
                'Branding' => [
                    ['Event branding', 'printing_job'], ['Office branding', 'printing_job'],
                    ['Car branding', 'printing_job'], ['ID cards', 'printing_job'],
                    ['Certificates', 'printing_job'],
                ],
                'Apparel' => [
                    ['T-shirts', 'printing_job'], ['Caps', 'printing_job'], ['Mugs', 'printing_job'],
                ],
            ],
            'INVITE' => [
                'Packages' => [
                    ['Wedding invitation package', 'package'],
                    ['Sendoff invitation package', 'package'],
                    ['Kitchen party package', 'package'],
                    ['Birthday package', 'package'],
                    ['Corporate event package', 'package'],
                    ['Contribution card package', 'package'],
                ],
                'Add-ons' => [
                    ['Digital card design', 'one_time'],
                    ['WhatsApp distribution', 'one_time'],
                    ['SMS distribution', 'one_time'],
                    ['Guest scanning', 'one_time'],
                ],
            ],
            'SOFT' => [
                'Subscriptions' => [
                    ['SoftShop Basic', 'subscription'], ['SoftShop Standard', 'subscription'],
                    ['SoftShop Premium', 'subscription'], ['SoftShop Enterprise', 'subscription'],
                ],
                'One-time' => [
                    ['Setup fee', 'one_time'], ['Training fee', 'one_time'], ['Customization fee', 'one_time'],
                ],
            ],
            'MICRO' => [
                'Subscriptions' => [
                    ['MicroFin Small Lender', 'subscription'],
                    ['MicroFin Standard', 'subscription'],
                    ['MicroFin Multi-branch', 'subscription'],
                    ['MicroFin Enterprise', 'subscription'],
                ],
                'One-time' => [
                    ['Setup fee', 'one_time'], ['Training fee', 'one_time'],
                    ['Custom report fee', 'one_time'], ['Customization fee', 'one_time'],
                ],
            ],
            'TIME' => [
                'Production' => [
                    ['Event video coverage', 'project'],
                    ['Commercial video production', 'project'],
                    ['Social media advert video', 'project'],
                    ['Documentary', 'project'],
                    ['Corporate video', 'project'],
                    ['Product video', 'project'],
                    ['Editing only', 'one_time'],
                    ['Photography', 'project'],
                    ['Drone coverage', 'one_time'],
                    ['Live streaming', 'one_time'],
                    ['Motion graphics', 'one_time'],
                ],
            ],
        ];

        foreach ($catalog as $brandCode => $groups) {
            $brand = $brands[$brandCode];
            foreach ($groups as $cat => $items) {
                $category = ServiceCategory::updateOrCreate(
                    ['brand_id' => $brand->id, 'slug' => Str::slug($cat)],
                    ['name' => $cat, 'is_active' => true]
                );
                foreach ($items as [$name, $type]) {
                    Service::updateOrCreate(
                        ['brand_id' => $brand->id, 'name' => $name],
                        [
                            'category_id'  => $category->id,
                            'service_type' => $type,
                            'unit'         => $type === 'subscription' ? 'month' : ($type === 'project' ? 'project' : 'pcs'),
                            'is_active'    => true,
                        ]
                    );
                }
            }
        }
    }

    private function seedUsersAndStaff(array $brands, array $departments): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@inteki.test'],
            [
                'name'             => 'Inteki Admin',
                'phone'            => '+255 745 389 941',
                'password'         => Hash::make('password'),
                'status'           => 'active',
                'can_login'        => true,
                'default_brand_id' => $brands['IDS']->id,
            ]
        );
        $admin->syncRoles(['Super Admin']);
        $admin->brands()->sync(collect($brands)->pluck('id')->all());

        // Demo users + matching staff records — only seeded outside production.
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $ceo = User::updateOrCreate(
            ['email' => 'ceo@inteki.test'],
            [
                'name'             => 'Joseph Mwita',
                'phone'            => '+255 745 000 001',
                'password'         => Hash::make('password'),
                'status'           => 'active',
                'can_login'        => true,
                'default_brand_id' => $brands['IDS']->id,
            ]
        );
        $ceo->syncRoles(['CEO']);
        $ceo->brands()->sync(collect($brands)->pluck('id')->all());

        $accountant = User::updateOrCreate(
            ['email' => 'accountant@inteki.test'],
            [
                'name'             => 'Asha Salim',
                'phone'            => '+255 745 000 002',
                'password'         => Hash::make('password'),
                'status'           => 'active',
                'can_login'        => true,
                'default_brand_id' => $brands['IDS']->id,
            ]
        );
        $accountant->syncRoles(['Accountant']);
        $accountant->brands()->sync(collect($brands)->pluck('id')->all());

        $sales = User::updateOrCreate(
            ['email' => 'sales@inteki.test'],
            [
                'name'             => 'Maria Nduhiwe',
                'phone'            => '+255 745 000 003',
                'password'         => Hash::make('password'),
                'status'           => 'active',
                'can_login'        => true,
                'default_brand_id' => $brands['PRINT']->id,
            ]
        );
        $sales->syncRoles(['Sales Officer']);
        $sales->brands()->sync([$brands['IDS']->id, $brands['PRINT']->id, $brands['INVITE']->id]);

        $designer = User::updateOrCreate(
            ['email' => 'designer@inteki.test'],
            [
                'name'             => 'Issa Hamis',
                'phone'            => '+255 745 000 004',
                'password'         => Hash::make('password'),
                'status'           => 'active',
                'can_login'        => true,
                'default_brand_id' => $brands['PRINT']->id,
            ]
        );
        $designer->syncRoles(['Designer']);
        $designer->brands()->sync([$brands['PRINT']->id, $brands['INVITE']->id, $brands['TIME']->id]);

        $hr = User::updateOrCreate(
            ['email' => 'hr@inteki.test'],
            [
                'name'             => 'Neema Lwiza',
                'phone'            => '+255 745 000 005',
                'password'         => Hash::make('password'),
                'status'           => 'active',
                'can_login'        => true,
                'default_brand_id' => $brands['IDS']->id,
            ]
        );
        $hr->syncRoles(['HR Manager']);
        $hr->brands()->sync(collect($brands)->pluck('id')->all());

        // staff records linked to users (so HRM/Activities/Payroll can be exercised)
        $this->staffFor($ceo,        $departments['Management'],          'Chief Executive Officer', 0,        $brands, ['IDS','PRINT','INVITE','SOFT','MICRO','TIME']);
        $this->staffFor($accountant, $departments['Finance'],             'Accountant',              700000,   $brands, ['IDS']);
        $this->staffFor($sales,      $departments['Sales & Marketing'],   'Sales Officer',           500000,   $brands, ['IDS','PRINT','INVITE']);
        $this->staffFor($designer,   $departments['Design'],              'Graphic Designer',        450000,   $brands, ['PRINT','INVITE','TIME']);
        $this->staffFor($hr,         $departments['HR & Admin'],          'HR Manager',              650000,   $brands, ['IDS']);
    }

    private function staffFor(User $user, Department $dept, string $position, float $salary, array $brands, array $brandCodes): void
    {
        $staff = Staff::updateOrCreate(
            ['user_id' => $user->id],
            [
                'staff_code'    => 'STF-' . str_pad((string)$user->id, 4, '0', STR_PAD_LEFT),
                'department_id' => $dept->id,
                'full_name'     => $user->name,
                'phone'         => $user->phone ?: '+255 700 000 000',
                'email'         => $user->email,
                'position'      => $position,
                'employment_type' => 'full_time',
                'work_mode'     => 'office',
                'joining_date'  => now()->subYears(2)->toDateString(),
                'salary_type'   => 'monthly',
                'basic_salary'  => $salary,
                'payment_method' => 'bank',
                'status'        => 'active',
            ]
        );

        $brandIds = collect($brandCodes)->map(fn($c) => $brands[$c]->id)->all();
        $staff->brands()->sync($brandIds);
    }

    private function seedDemoClients(array $brands): void
    {
        $defs = [
            ['Alkanet (T) Limited',     '+255 754 100 001', 'company',   'Dodoma',  ['PRINT','IDS']],
            ['Halmashauri ya Dodoma',   '+255 754 100 002', 'government','Dodoma',  ['IDS','PRINT']],
            ['Christopher & Elizabeth', '+255 754 100 003', 'event',     'Dodoma',  ['INVITE']],
            ['Pharmacy Plus',           '+255 754 100 004', 'company',   'Dar',     ['SOFT']],
            ['Coca-Cola Kwanza',        '+255 754 100 005', 'company',   'Dar',     ['TIME','IDS']],
            ['Mwanga Microfinance',     '+255 754 100 006', 'company',   'Arusha',  ['MICRO']],
        ];

        foreach ($defs as $i => [$name, $phone, $type, $region, $brandCodes]) {
            $client = Client::updateOrCreate(
                ['phone' => $phone],
                [
                    'client_code' => 'CL-' . str_pad((string)($i + 1), 5, '0', STR_PAD_LEFT),
                    'client_type' => $type,
                    'name'        => $name,
                    'company_name' => in_array($type, ['company','government']) ? $name : null,
                    'whatsapp'    => $phone,
                    'region'      => $region,
                    'source'      => ['walkin','referral','instagram','website'][$i % 4],
                ]
            );
            $client->brands()->sync(collect($brandCodes)->map(fn($c) => $brands[$c]->id)->all());
        }
    }
}
