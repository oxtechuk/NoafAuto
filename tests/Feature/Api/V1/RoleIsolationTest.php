<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Models\Booking;
use App\Models\CalculatorLead;
use App\Models\Employee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

final class RoleIsolationTest extends TestCase
{
    use RefreshDatabase;

    private Employee $repA;

    private Employee $repB;

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            'manage-bookings',
            'manage-tracking',
            'manage-leads',
            'manage-cars',
            'manage-tasks',
            'manage-dashboard',
            'manage-calculator-leads',
        ] as $perm) {
            Permission::findOrCreate($perm, 'employee');
        }

        $salesRole = Role::findOrCreate('sales', 'employee');
        $salesRole->syncPermissions([
            'manage-bookings',
            'manage-tracking',
            'manage-leads',
            'manage-cars',
            'manage-tasks',
            'manage-dashboard',
        ]);

        $this->repA = Employee::factory()->create(['role' => 'sales']);
        $this->repA->assignRole($salesRole);

        $this->repB = Employee::factory()->create(['role' => 'sales']);
        $this->repB->assignRole($salesRole);
    }

    public function test_employee_cannot_access_unpermitted_catalog_cms_client_or_admin_endpoints(): void
    {
        $forbiddenGets = [
            '/api/v1/catalog/categories',
            '/api/v1/catalog/specs',
            '/api/v1/catalog/offers',
            '/api/v1/content/blogs',
            '/api/v1/content/faqs',
            '/api/v1/content/hero-slides',
            '/api/v1/content/legal-pages',
            '/api/v1/leads/calculator',
            '/api/v1/leads/sources',
            '/api/v1/leads/newsletter',
            '/api/v1/sales/calculator',
            '/api/v1/employees',
            '/api/v1/roles',
            '/api/v1/settings',
        ];

        foreach ($forbiddenGets as $endpoint) {
            $this->actingAs($this->repA, 'employee')
                ->getJson($endpoint)
                ->assertForbidden();
        }

        $this->actingAs($this->repA, 'employee')
            ->postJson('/api/v1/content/faqs', [
                'question' => ['ar' => 'سؤال', 'en' => 'Question'],
                'answer' => ['ar' => 'جواب', 'en' => 'Answer'],
            ])
            ->assertForbidden();

        $this->actingAs($this->repA, 'employee')
            ->postJson('/api/v1/catalog/categories', [
                'name' => ['ar' => 'تصنيف', 'en' => 'Category'],
            ])
            ->assertForbidden();
    }

    public function test_tracking_kanban_isolates_bookings_per_employee(): void
    {
        $ownBooking = Booking::factory()->assignedTo($this->repA)->create(['status' => 'new']);
        $otherBooking = Booking::factory()->assignedTo($this->repB)->create(['status' => 'new']);

        $response = $this->actingAs($this->repA, 'employee')
            ->getJson('/api/v1/sales/tracking')
            ->assertOk();

        $items = collect($response->json('data.new.items'))->pluck('id')->all();
        $this->assertContains($ownBooking->id, $items);
        $this->assertNotContains($otherBooking->id, $items);

        // Rep A can move their own booking
        $this->actingAs($this->repA, 'employee')
            ->patchJson("/api/v1/sales/tracking/{$ownBooking->id}/stage", ['stage' => 'bank_review'])
            ->assertOk();

        // Rep A cannot move Rep B's booking
        $this->actingAs($this->repA, 'employee')
            ->patchJson("/api/v1/sales/tracking/{$otherBooking->id}/stage", ['stage' => 'bank_review'])
            ->assertForbidden();

        $this->assertSame('new', $otherBooking->fresh()->status);
    }

    public function test_calculator_leads_are_scoped_to_employee_assigned_bookings(): void
    {
        $this->repA->givePermissionTo('manage-calculator-leads');

        $bookingA = Booking::factory()->assignedTo($this->repA)->create([
            'client_phone' => '966501111111',
            'source' => 'calculator',
        ]);
        Booking::factory()->assignedTo($this->repB)->create([
            'client_phone' => '966502222222',
            'source' => 'calculator',
        ]);

        $leadA = CalculatorLead::create([
            'name' => 'Client A',
            'phone' => '0501111111',
            'details' => ['monthly_salary' => 10000, 'car_price' => 100000],
        ]);
        CalculatorLead::create([
            'name' => 'Client B',
            'phone' => '0502222222',
            'details' => ['monthly_salary' => 12000, 'car_price' => 120000],
        ]);

        $this->assertNotNull($bookingA->id);
        $response = $this->actingAs($this->repA, 'employee')
            ->getJson('/api/v1/leads/calculator')
            ->assertOk();

        $ids = collect($response->json('data'))->pluck('id')->all();
        $this->assertSame([$leadA->id], $ids);
    }
}
