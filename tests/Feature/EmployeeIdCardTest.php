<?php

namespace Tests\Feature;

use App\Enums\EmploymentStatus;
use App\Enums\IdIssuanceStatus;
use App\Enums\RoleName;
use App\Filament\Employee\Pages\MyDigitalId;
use App\Filament\Pages\Attendance;
use App\Models\DailyTimeRecord;
use App\Models\EmergencyContact;
use App\Models\Employee;
use App\Models\Entity;
use App\Models\User;
use App\Services\EmployeeIdCardService;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class EmployeeIdCardTest extends TestCase
{
    use RefreshDatabase;

    protected Entity $entity;

    protected User $hr;

    protected User $employeeUser;

    protected Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->entity = Entity::create([
            'code' => 'STC',
            'name' => 'KM100 Skills and Training Center, Inc.',
            'short_name' => 'STC',
            'is_active' => true,
        ]);

        $this->hr = User::create([
            'entity_id' => $this->entity->id,
            'name' => 'HR Administrator',
            'email' => 'hr@km100group.ph',
            'password' => 'Password123!',
            'is_active' => true,
        ]);
        $this->hr->assignRole(RoleName::HrAdmin->value);

        $this->employeeUser = User::create([
            'entity_id' => $this->entity->id,
            'name' => 'Maria Santos',
            'email' => 'maria.santos@km100group.ph',
            'password' => 'Password123!',
            'is_active' => true,
        ]);
        $this->employeeUser->assignRole(RoleName::Employee->value);

        $this->employee = Employee::create([
            'user_id' => $this->employeeUser->id,
            'entity_id' => $this->entity->id,
            'employee_number' => 'STC-2026-0099',
            'first_name' => 'Maria',
            'last_name' => 'Santos',
            'birthdate' => '1994-03-10',
            'sex' => 'female',
            'civil_status' => 'single',
            'date_hired' => '2025-02-01',
            'employment_status' => EmploymentStatus::Regular,
        ]);

        EmergencyContact::create([
            'employee_id' => $this->employee->id,
            'name' => 'Private Emergency Person',
            'relationship' => 'Spouse',
            'contact_number' => '+63 917 555 6666',
            'alternate_contact' => '+63 918 111 2222',
        ]);
    }

    public function test_hr_can_issue_print_and_publicly_verify_an_employee_id_card(): void
    {
        $service = app(EmployeeIdCardService::class);
        $issuance = $service->ensureIssuance($this->employee, $this->hr);

        $this->assertSame('active', $issuance->status->value);
        $this->assertSame('employee', $issuance->card_type->value);
        $this->assertNotEmpty($issuance->serial_number);
        $this->assertNotEmpty($issuance->verification_token);

        $this->actingAs($this->hr)
            ->get(route('employee.id-card.pdf', ['issuance' => $issuance]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $pdf = $service->makePdf($issuance);
        $pdf->output();
        $this->assertSame(1, $pdf->getDomPDF()->getCanvas()->get_page_count());

        $this->get(route('public.id.verify', ['token' => $issuance->verification_token]))
            ->assertOk()
            ->assertSeeText('Maria Santos')
            ->assertSeeText('STC-2026-0099')
            ->assertSeeText('Verified Active ID')
            ->assertDontSeeText('Private Emergency Person')
            ->assertDontSeeText('+63 917 555 6666');

        $this->assertSame(1, $issuance->fresh()->print_count);
    }

    public function test_employee_can_download_own_card_but_not_another_employees_card(): void
    {
        $service = app(EmployeeIdCardService::class);
        $issuance = $service->ensureIssuance($this->employee, $this->hr);

        $this->actingAs($this->employeeUser)
            ->get(route('employee.id-card.pdf', ['issuance' => $issuance]))
            ->assertOk();

        $otherUser = User::create([
            'entity_id' => $this->entity->id,
            'name' => 'Other Employee',
            'email' => 'other@km100group.ph',
            'password' => 'Password123!',
            'is_active' => true,
        ]);
        $otherUser->assignRole(RoleName::Employee->value);

        $this->actingAs($otherUser)
            ->get(route('employee.id-card.pdf', ['issuance' => $issuance]))
            ->assertForbidden();
    }

    public function test_reissue_replaces_the_previous_active_id(): void
    {
        $service = app(EmployeeIdCardService::class);

        $first = $service->ensureIssuance($this->employee, $this->hr);
        $same = $service->ensureIssuance($this->employee, $this->hr);

        $this->assertSame($first->id, $same->id);

        $second = $service->ensureIssuance($this->employee, $this->hr, reissue: true);

        $this->assertNotSame($first->id, $second->id);
        $this->assertSame(IdIssuanceStatus::Replaced, $first->fresh()->status);
        $this->assertSame(IdIssuanceStatus::Active, $second->fresh()->status);
    }

    public function test_attendance_kiosk_accepts_the_public_verification_qr_url(): void
    {
        $kiosk = User::create([
            'entity_id' => $this->entity->id,
            'name' => 'Front Desk Kiosk',
            'email' => 'kiosk@km100group.ph',
            'password' => 'Password123!',
            'is_active' => true,
        ]);
        $kiosk->assignRole(RoleName::AttendanceKiosk->value);

        $issuance = app(EmployeeIdCardService::class)->ensureIssuance($this->employee, $this->hr);

        $this->actingAs($kiosk);
        Carbon::setTestNow(Carbon::parse('2026-12-13 07:55:00'));

        Livewire::test(Attendance::class)
            ->assertSet('kioskMode', true)
            ->set('scanInput', $issuance->verificationUrl())
            ->call('processScan')
            ->assertSet('lastResult.title', 'Time-In Recorded');

        $this->assertDatabaseHas(DailyTimeRecord::class, [
            'employee_id' => $this->employee->id,
            'time_in' => '07:55:00',
            'source' => 'qr_scan',
        ]);

        Carbon::setTestNow();
    }

    public function test_employee_portal_shows_the_active_digital_id(): void
    {
        $issuance = app(EmployeeIdCardService::class)->ensureIssuance($this->employee, $this->hr);

        Filament::setCurrentPanel(Filament::getPanel('portal'));

        $this->actingAs($this->employeeUser);

        Livewire::test(MyDigitalId::class)
            ->assertSuccessful()
            ->assertSee('My Digital ID')
            ->assertSee($issuance->serial_number)
            ->assertSee($this->employee->employee_number);
    }

    public function test_linked_hr_staff_receive_a_distinct_hr_card_type(): void
    {
        $hrEmployee = Employee::create([
            'user_id' => $this->hr->id,
            'entity_id' => $this->entity->id,
            'employee_number' => 'STC-2026-0100',
            'first_name' => 'HR',
            'last_name' => 'Administrator',
            'birthdate' => '1990-01-01',
            'sex' => 'female',
            'civil_status' => 'single',
            'date_hired' => '2024-01-01',
            'employment_status' => EmploymentStatus::Regular,
        ]);

        $issuance = app(EmployeeIdCardService::class)->ensureIssuance($hrEmployee, $this->hr);

        $this->assertSame('hr', $issuance->card_type->value);
        $this->assertStringContainsString('HR STAFF', $issuance->card_type->shortLabel());
    }

    public function test_revoked_id_verification_hides_personal_details(): void
    {
        $service = app(EmployeeIdCardService::class);
        $issuance = $service->ensureIssuance($this->employee, $this->hr);

        $service->revoke($issuance, $this->hr, 'Reported lost');

        $this->get(route('public.id.verify', ['token' => $issuance->verification_token]))
            ->assertOk()
            ->assertSeeText('This ID Is No Longer Active')
            ->assertDontSeeText('Maria Santos')
            ->assertDontSeeText('Private Emergency Person');
    }

    public function test_authorized_hr_signature_is_resolved_from_issuer_profile(): void
    {
        Employee::create([
            'user_id' => $this->hr->id,
            'entity_id' => $this->entity->id,
            'employee_number' => 'STC-2026-0101',
            'first_name' => 'HR',
            'last_name' => 'Signer',
            'birthdate' => '1990-01-01',
            'sex' => 'female',
            'civil_status' => 'single',
            'date_hired' => '2024-01-01',
            'employment_status' => EmploymentStatus::Regular,
            'signature_path' => 'signatures/hr-signer.png',
        ]);

        $service = app(EmployeeIdCardService::class);
        $issuance = $service->ensureIssuance($this->employee, $this->hr);

        $this->assertStringContainsString('signatures/hr-signer.png', (string) $service->hrSignatureUrl($issuance));
        $this->assertArrayHasKey('hrSignature', $service->pdfData($issuance));
    }

    public function test_hr_can_view_issued_ids_resource_and_employee_is_forbidden(): void
    {
        $issuance = app(EmployeeIdCardService::class)->ensureIssuance($this->employee, $this->hr);

        $this->actingAs($this->hr)
            ->get('/admin/issued-ids')
            ->assertOk()
            ->assertSeeText($issuance->serial_number);

        $this->actingAs($this->employeeUser)
            ->get('/admin/issued-ids')
            ->assertForbidden();
    }
}
