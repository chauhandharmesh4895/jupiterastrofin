<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_migrations_create_the_three_roles(): void
    {
        $this->assertSame([
            Role::SUPER_ADMIN => 'Super Admin',
            Role::ADMIN => 'Admin',
            Role::USER => 'User',
        ], Role::orderBy('id')->pluck('name', 'id')->all());
    }

    public function test_new_users_are_active_and_have_the_user_role(): void
    {
        $user = User::factory()->create()->fresh();

        $this->assertSame('User', $user->role->name);
        $this->assertSame(1, $user->status);
    }

    public function test_role_lists_only_its_own_users(): void
    {
        $admin = User::factory()->create(['role_id' => Role::ADMIN]);
        User::factory()->create();

        $this->assertSame([$admin->id], Role::findOrFail(Role::ADMIN)->users->modelKeys());
    }

    public function test_role_cannot_be_mass_assigned(): void
    {
        $user = new User(['first_name' => 'Test', 'role_id' => Role::SUPER_ADMIN]);

        $this->assertSame(Role::USER, $user->role_id);
    }

    public function test_user_cannot_have_a_role_that_does_not_exist(): void
    {
        $this->expectException(QueryException::class);

        User::factory()->create(['role_id' => 99]);
    }
}
