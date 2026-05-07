<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ReportsSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_pages_render_on_sqlite(): void
    {
        Permission::findOrCreate('report.view', 'web');

        $user = User::factory()->create();
        $user->givePermissionTo('report.view');

        foreach ([
            'reports.index',
            'reports.sales',
            'reports.ar',
            'reports.expenses',
            'reports.payroll',
            'reports.activities',
            'reports.activitiesDaily',
            'reports.cashflow',
            'reports.productivity',
            'reports.pnl',
            'reports.vat',
        ] as $route) {
            $this->actingAs($user)
                ->get(route($route))
                ->assertOk();
        }
    }
}
