<?php

namespace Tests\Feature\Models;

use App\Models\Student;
use App\Models\User;
use Filament\Panel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserPanelAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_user_can_access_app_panel(): void
    {
        $user = User::factory()->create(['is_super' => true]);

        $this->assertTrue($user->canAccessPanel((new Panel)->id('app')));
    }

    public function test_non_super_user_cannot_access_app_panel(): void
    {
        $user = User::factory()->create(['is_super' => false]);

        $this->assertFalse($user->canAccessPanel((new Panel)->id('app')));
    }

    public function test_user_with_student_record_can_access_student_panel(): void
    {
        $user = User::factory()->create();
        Student::factory()->create(['user_id' => $user->id]);

        $this->assertTrue($user->canAccessPanel((new Panel)->id('student')));
    }

    public function test_user_without_student_record_cannot_access_student_panel(): void
    {
        $user = User::factory()->create();

        $this->assertFalse($user->canAccessPanel((new Panel)->id('student')));
    }

    public function test_user_cannot_access_unknown_panel(): void
    {
        $user = User::factory()->create(['is_super' => true]);

        $this->assertFalse($user->canAccessPanel((new Panel)->id('unknown')));
    }
}
