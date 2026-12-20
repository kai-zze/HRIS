<?php

namespace Tests\Feature;

use App\Enums\EmploymentStatus;
use App\Enums\Gender;
use App\Filament\Employee\Pages\MyPerformance;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeePerformanceRanking;
use App\Models\Entity;
use App\Models\EvaluationPeriod;
use App\Models\Position;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EmployeePerformanceLeaderboardTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Employee $employee;

    protected Entity $entity;

    protected Department $department;

    protected Position $position;

    protected int $peerSequence = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
        Filament::setCurrentPanel(Filament::getPanel('portal'));

        $this->user = User::query()->where('email', 'employee@km100group.ph')->firstOrFail();
        $this->employee = $this->user->employeeProfile();
        $this->entity = $this->employee->entity;
        $this->department = $this->employee->department;
        $this->position = $this->employee->position;
    }

    public function test_department_leaderboard_shows_top_five_and_appends_self_below_cutoff(): void
    {
        $period = $this->createPeriod('Q2 2026 Evaluation', '2026-04-01', '2026-06-30');

        $peers = [
            ['Patricia', 'First', 98.4],
            ['Quentin', 'Second', 96.2],
            ['Rita', 'Third', 94.0],
            ['Samuel', 'Fourth', 92.5],
            ['Tina', 'Fifth', 91.0],
            ['Ulysses', 'Sixth', 89.0],
        ];

        foreach ($peers as [$firstName, $lastName, $score]) {
            $peer = $this->createEmployee(['first_name' => $firstName, 'last_name' => $lastName]);
            $this->createRanking($period, $peer, $score);
        }

        $this->createRanking($period, $this->employee, 90.0);
        $this->actingAs($this->user);

        Livewire::test(MyPerformance::class)
            ->assertSee('Performance Leaderboard')
            ->assertSee('Your department rank')
            ->assertSeeInOrder([
                'Patricia First',
                'Quentin Second',
                'Rita Third',
                'Samuel Fourth',
                'Tina Fifth',
            ])
            ->assertDontSee('Ulysses Sixth')
            ->assertSee('Your standing')
            ->assertSee('of 7 ranked')
            ->assertSee('Showing the top 5 of 7 ranked employees.')
            ->assertSee('1.0 pts')
            ->assertSee('behind #5');
    }

    public function test_top_ranked_employee_sees_first_place_message(): void
    {
        $period = $this->createPeriod('Q2 2026 Evaluation', '2026-04-01', '2026-06-30');
        $peer = $this->createEmployee(['first_name' => 'Lower', 'last_name' => 'Peer']);

        $this->createRanking($period, $peer, 85.0);
        $this->createRanking($period, $this->employee, 95.0);
        $this->actingAs($this->user);

        Livewire::test(MyPerformance::class)
            ->assertSee('You are #1 in your department. Keep it up!')
            ->assertDontSee('Your standing');
    }

    public function test_levelled_score_shows_tie_breaker_message(): void
    {
        $period = $this->createPeriod('Q2 2026 Evaluation', '2026-04-01', '2026-06-30');
        $peer = $this->createEmployee(['first_name' => 'Tied', 'last_name' => 'Peer']);

        $this->createRanking($period, $peer, 90.0);
        $this->createRanking($period, $this->employee, 90.0);
        $this->actingAs($this->user);

        Livewire::test(MyPerformance::class)
            ->assertSee('Level on points with #1');
    }

    public function test_leaderboard_excludes_other_groups_inactive_and_bot_employees(): void
    {
        $period = $this->createPeriod('Q2 2026 Evaluation', '2026-04-01', '2026-06-30');
        $otherDepartment = Department::withoutEntityScope()
            ->where('entity_id', $this->entity->id)
            ->whereKeyNot($this->department->id)
            ->firstOrFail();
        $otherEntity = Entity::query()->whereKeyNot($this->entity->id)->firstOrFail();
        $otherEntityDepartment = Department::withoutEntityScope()->where('entity_id', $otherEntity->id)->firstOrFail();
        $otherEntityPosition = Position::withoutEntityScope()->where('entity_id', $otherEntity->id)->firstOrFail();

        $sameDepartmentPeer = $this->createEmployee(['first_name' => 'Same Department', 'last_name' => 'Peer']);
        $otherDepartmentPeer = $this->createEmployee([
            'first_name' => 'Other Department',
            'last_name' => 'Peer',
            'department_id' => $otherDepartment->id,
        ]);
        $otherEntityPeer = $this->createEmployee([
            'first_name' => 'Other Entity',
            'last_name' => 'Peer',
            'entity_id' => $otherEntity->id,
            'department_id' => $otherEntityDepartment->id,
            'position_id' => $otherEntityPosition->id,
        ]);
        $resignedPeer = $this->createEmployee([
            'first_name' => 'Resigned',
            'last_name' => 'Peer',
            'employment_status' => EmploymentStatus::Resigned,
        ]);
        $botPeer = $this->createEmployee([
            'first_name' => 'BOT',
            'last_name' => 'Peer',
            'employee_number' => 'BOT-0001',
        ]);

        $this->createRanking($period, $sameDepartmentPeer, 95.0);
        $this->createRanking($period, $otherDepartmentPeer, 99.0);
        $this->createRanking($period, $otherEntityPeer, 99.0);
        $this->createRanking($period, $resignedPeer, 99.0);
        $this->createRanking($period, $botPeer, 99.0);
        $this->createRanking($period, $this->employee, 90.0);
        $this->actingAs($this->user);

        $component = Livewire::test(MyPerformance::class)
            ->assertSee('Same Department Peer')
            ->assertDontSee('Other Department Peer')
            ->assertDontSee('Other Entity Peer')
            ->assertDontSee('Resigned Peer')
            ->assertDontSee('BOT Peer');

        $component->call('setLeaderboardScope', 'company')
            ->assertSee('Same Department Peer')
            ->assertSee('Other Department Peer')
            ->assertDontSee('Other Entity Peer')
            ->assertDontSee('Resigned Peer')
            ->assertDontSee('BOT Peer');
    }

    public function test_position_scope_ranks_employees_sharing_position(): void
    {
        $period = $this->createPeriod('Q2 2026 Evaluation', '2026-04-01', '2026-06-30');
        $otherDepartment = Department::withoutEntityScope()
            ->where('entity_id', $this->entity->id)
            ->whereKeyNot($this->department->id)
            ->firstOrFail();
        $otherPosition = Position::withoutEntityScope()
            ->where('entity_id', $this->entity->id)
            ->whereKeyNot($this->position->id)
            ->firstOrFail();

        $samePositionPeer = $this->createEmployee([
            'first_name' => 'Same Position',
            'last_name' => 'Peer',
            'department_id' => $otherDepartment->id,
        ]);
        $otherPositionPeer = $this->createEmployee([
            'first_name' => 'Other Position',
            'last_name' => 'Peer',
            'position_id' => $otherPosition->id,
        ]);

        $this->createRanking($period, $samePositionPeer, 95.0);
        $this->createRanking($period, $otherPositionPeer, 96.0);
        $this->createRanking($period, $this->employee, 90.0);
        $this->actingAs($this->user);

        Livewire::test(MyPerformance::class)
            ->assertSee('Other Position Peer')
            ->assertDontSee('Same Position Peer')
            ->call('setLeaderboardScope', 'position')
            ->assertSee('Same Position Peer')
            ->assertDontSee('Other Position Peer');
    }

    #[DataProvider('movementDirectionProvider')]
    public function test_movement_uses_latest_previous_period_and_shows_direction(
        int $previousRank,
        int $currentRank,
        string $expectedDirection,
    ): void {
        $olderPeriod = $this->createPeriod('Q3 2025 Evaluation', '2025-07-01', '2025-09-30');
        $previousPeriod = $this->createPeriod('Q4 2025 Evaluation', '2025-10-01', '2025-12-31');
        $currentPeriod = $this->createPeriod('Q1 2026 Evaluation', '2026-01-01', '2026-03-31');

        $this->createRanking($olderPeriod, $this->employee, 70.0, ['rank_department' => $previousRank + 10]);
        $this->createRanking($previousPeriod, $this->employee, 80.0, ['rank_department' => $previousRank]);

        for ($index = 1; $index < $currentRank; $index++) {
            $peer = $this->createEmployee([
                'first_name' => 'Ranked',
                'last_name' => "Peer {$index}",
            ]);
            $this->createRanking($currentPeriod, $peer, 91.0 + $index);
        }

        $this->createRanking($currentPeriod, $this->employee, 90.0, ['rank_department' => $currentRank]);
        $this->actingAs($this->user);

        Livewire::test(MyPerformance::class)
            ->assertSee($expectedDirection)
            ->assertSee('Previously #'.$previousRank)
            ->assertSee('Q4 2025 Evaluation')
            ->assertDontSee('Q3 2025 Evaluation');
    }

    /**
     * @return array<string, array{int, int, string}>
     */
    public static function movementDirectionProvider(): array
    {
        return [
            'climbed ranks' => [5, 3, 'Up 2 spots'],
            'dropped ranks' => [1, 3, 'Down 2 spots'],
            'held rank' => [3, 3, 'Holding steady'],
        ];
    }

    public function test_leaderboard_shows_fallback_without_previous_period(): void
    {
        EmployeePerformanceRanking::withoutGlobalScopes()
            ->where('employee_id', $this->employee->id)
            ->delete();

        $period = $this->createPeriod('Q2 2026 Evaluation', '2026-04-01', '2026-06-30');

        $this->createRanking($period, $this->employee, 90.0);
        $this->actingAs($this->user);

        Livewire::test(MyPerformance::class)
            ->assertSee('No previous-period ranking available for comparison yet.');
    }

    public function test_employee_without_ranking_sees_existing_empty_state(): void
    {
        EmployeePerformanceRanking::withoutGlobalScopes()
            ->where('employee_id', $this->employee->id)
            ->delete();

        $this->actingAs($this->user);

        Livewire::test(MyPerformance::class)
            ->assertSee('No Ranking Data Yet')
            ->assertDontSee('Performance Leaderboard');
    }

    private function createPeriod(string $name, string $startDate, string $endDate): EvaluationPeriod
    {
        return EvaluationPeriod::withoutGlobalScopes()->create([
            'entity_id' => null,
            'name' => $name,
            'period_type' => 'quarterly',
            'start_date' => $startDate,
            'end_date' => $endDate,
            'status' => 'Active',
            'weight_evaluation' => 50,
            'weight_attendance' => 20,
            'weight_training' => 15,
            'weight_discipline' => 10,
            'weight_commendations' => 5,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createEmployee(array $attributes = []): Employee
    {
        $this->peerSequence++;

        return Employee::withoutGlobalScopes()->create(array_merge([
            'entity_id' => $this->entity->id,
            'employee_number' => sprintf('TST-%04d', $this->peerSequence),
            'first_name' => 'Peer',
            'last_name' => "Number {$this->peerSequence}",
            'birthdate' => '1990-01-01',
            'sex' => Gender::Male,
            'department_id' => $this->department->id,
            'position_id' => $this->position->id,
            'employment_status' => EmploymentStatus::Regular,
            'date_hired' => '2024-01-01',
        ], $attributes));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createRanking(
        EvaluationPeriod $period,
        Employee $employee,
        float $score,
        array $overrides = [],
    ): EmployeePerformanceRanking {
        return EmployeePerformanceRanking::withoutGlobalScopes()->create(array_merge([
            'evaluation_period_id' => $period->id,
            'employee_id' => $employee->id,
            'entity_id' => $employee->entity_id,
            'department_id' => $employee->department_id,
            'position_id' => $employee->position_id,
            'evaluation_score' => 80.0,
            'attendance_score' => 80.0,
            'training_score' => 80.0,
            'discipline_score' => 80.0,
            'commendation_score' => 80.0,
            'calculated_total_score' => $score,
            'final_score' => $score,
        ], $overrides));
    }
}
