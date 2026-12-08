<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\AccountResource;
use App\Filament\Resources\BatchResource;
use App\Filament\Resources\BatchStudentResource;
use App\Filament\Resources\CourseResource;
use App\Filament\Resources\ExpenseResource;
use App\Filament\Resources\ExpenseResource\Pages\ListExpenses;
use App\Filament\Resources\IncomeResource;
use App\Filament\Resources\JournalEntryResource;
use App\Filament\Resources\LessonResource;
use App\Filament\Resources\PermissionResource;
use App\Filament\Resources\QueryResource;
use App\Filament\Resources\RecoveryResource;
use App\Filament\Resources\RoleResource;
use App\Filament\Resources\StudentResource;
use App\Filament\Resources\TransferResource;
use App\Filament\Resources\UserResource;
use App\Models\Account;
use App\Models\Expense;
use App\Models\Student;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StreakPagesRenderTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{class-string}>
     */
    public static function resources(): array
    {
        return collect([
            AccountResource::class, BatchResource::class, BatchStudentResource::class, CourseResource::class,
            ExpenseResource::class, IncomeResource::class, JournalEntryResource::class, LessonResource::class,
            PermissionResource::class, QueryResource::class, RecoveryResource::class, RoleResource::class,
            StudentResource::class, TransferResource::class, UserResource::class,
        ])->mapWithKeys(fn (string $resource): array => [class_basename($resource) => [$resource]])->all();
    }

    #[DataProvider('resources')]
    public function test_list_and_create_pages_render(string $resource): void
    {
        $this->actingAs(User::factory()->create(['is_super' => true]));

        $this->get($resource::getUrl('index'))->assertOk();

        if ($resource::hasPage('create')) {
            $this->get($resource::getUrl('create'))->assertOk();
        }
    }

    public function test_student_edit_page_renders_with_its_tabs(): void
    {
        $this->actingAs(User::factory()->create(['is_super' => true]));
        $student = Student::factory()->create();

        $this->get(StudentResource::getUrl('edit', ['record' => $student]))
            ->assertOk()
            ->assertSee('Admissions')
            ->assertSee('Fee');
    }

    public function test_an_unpaid_expense_can_be_paid_from_the_table(): void
    {
        $this->actingAs(User::factory()->create(['is_super' => true]));
        $account = Account::factory()->create();
        $expense = Expense::query()->create(['type' => '0', 'amount' => 2500, 'is_paid' => false, 'due_date' => now()->toDateString()]);

        Livewire::test(ListExpenses::class)
            ->filterTable('is_paid', false)
            ->assertCanSeeTableRecords([$expense])
            ->callAction(TestAction::make('pay_now')->table($expense), ['account_id' => $account->id, 'paid_on' => now()->toDateString()])
            ->assertHasNoFormErrors();

        $this->assertTrue($expense->fresh()->is_paid);
        $this->assertSame($account->id, (int) $expense->fresh()->account_id);
    }
}
