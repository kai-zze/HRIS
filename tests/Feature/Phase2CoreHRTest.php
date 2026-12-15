<?php

namespace Tests\Feature;

use App\Enums\EmploymentStatus;
use App\Filament\Resources\Employees\EmployeeResource;
use App\Models\Employee;
use App\Models\Entity;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase2CoreHRTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_seeder_creates_201_records_with_encrypted_ids(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertGreaterThan(10, Employee::withoutGlobalScopes()->count());

        $employee = Employee::withoutGlobalScopes()->where('email', 'employee@km100group.ph')->firstOrFail();

        $this->assertNotNull($employee->employee_number);
        $this->assertMatchesRegularExpression('/^\d{4}-[A-Z0-9]+-\d{4}$/', $employee->employee_number);
        $this->assertSame(EmploymentStatus::Regular, $employee->employment_status);
        $this->assertSame('123-456-789-000', $employee->tin);
        $this->assertNotEmpty($employee->masked_tin);
        $this->assertStringContainsString('•', $employee->masked_tin);

        // Check related 201 records
        $this->assertNotEmpty($employee->emergencyContacts);
        $this->assertNotEmpty($employee->educationRecords);
        $this->assertNotEmpty($employee->workHistories);
        $this->assertNotEmpty($employee->documents);
    }

    public function test_employee_resource_accessible_and_scoped_to_entity(): void
    {
        $this->seed(DatabaseSeeder::class);

        $superAdmin = User::query()->where('email', 'superadmin@km100group.ph')->firstOrFail();
        $this->actingAs($superAdmin);

        $this->get(EmployeeResource::getUrl('index'))->assertOk();

        // Check HR Admin scoping
        $hrKnoah = User::query()->where('email', 'hr.knoah@km100group.ph')->firstOrFail();
        $knoah = Entity::query()->where('code', 'KNOAH')->firstOrFail();

        $this->actingAs($hrKnoah);
        $visibleEmployeeEntities = EmployeeResource::getEloquentQuery()->pluck('entity_id')->unique()->all();
        $this->assertSame([$knoah->id], $visibleEmployeeEntities);
    }

    public function test_generate_employee_number_starts_with_year_and_increments_per_entity(): void
    {
        $entity = Entity::factory()->create(['code' => 'TESTCO']);
        $year = date('Y');

        $first = Employee::generateEmployeeNumber($entity->id);
        $this->assertSame("{$year}-TESTCO-0001", $first);

        Employee::withoutGlobalScopes()->create([
            'entity_id' => $entity->id,
            'employee_number' => $first,
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'email' => 'jane.doe@example.com',
            'birthdate' => '1995-05-15',
            'sex' => 'female',
            'civil_status' => 'single',
            'employment_status' => EmploymentStatus::Probationary,
            'date_hired' => today(),
            'basic_salary' => 25000,
        ]);

        $second = Employee::generateEmployeeNumber($entity->id);
        $this->assertSame("{$year}-TESTCO-0002", $second);
    }
}
