<?php

namespace Tests;

use App\Models\Brand;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Spatie\Permission\Models\Permission;

abstract class TestCase extends BaseTestCase
{
    /**
     * Create the seed permissions test code commonly relies on.
     * Cheap to call from setUp; idempotent via firstOrCreate.
     */
    protected function seedCorePermissions(array $names = []): void
    {
        $names = $names ?: [
            'client.view', 'client.create', 'client.edit', 'client.delete',
            'lead.view', 'lead.create', 'lead.edit', 'lead.delete',
            'invoice.view', 'invoice.create', 'invoice.edit',
            'payment.view', 'payment.create',
            'expense.view', 'expense.create', 'expense.approve', 'expense.pay',
            'task.view', 'task.create', 'task.edit',
            'leave.view', 'leave.approve', 'leave.reject',
            'advance.view', 'advance.approve',
            'communication.view', 'communication.send',
            'audit.view',
            'setting.configure',
        ];

        foreach ($names as $n) {
            Permission::findOrCreate($n, 'web');
        }
    }

    /** Create a user with given permission(s) attached to one brand. */
    protected function userWithPermissions(array $permissions, ?Brand $brand = null): User
    {
        $this->seedCorePermissions(array_unique(array_merge($permissions, ['client.view'])));

        $user = User::factory()->create(['status' => 'active', 'can_login' => true]);
        $user->givePermissionTo($permissions);

        if ($brand) {
            $user->brands()->attach($brand->id, ['is_default' => true]);
            $user->update(['default_brand_id' => $brand->id]);
        }

        return $user;
    }
}
