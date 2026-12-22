<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndDepartmentsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndDepartmentsSeeder::class);
    }

    private function user(string $role = 'executor'): User
    {
        return User::create([
            'name' => 'Тест', 'email' => "{$role}@t.kz", 'password' => 'Secret#12345',
            'role_id' => \App\Models\Role::where('slug', $role)->value('id'),
            'department_id' => \App\Models\Department::where('slug', 'housing')->value('id'),
        ]);
    }

    public function test_login_returns_token_and_permissions(): void
    {
        $this->user();
        $this->postJson('/api/auth/login', ['email' => 'executor@t.kz', 'password' => 'Secret#12345'])
            ->assertOk()->assertJsonStructure(['token', 'user' => ['permissions']]);
    }

    public function test_account_locks_after_five_failures(): void
    {
        $this->user();
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/auth/login', ['email' => 'executor@t.kz', 'password' => 'wrong'])->assertStatus(401);
        }
        $this->postJson('/api/auth/login', ['email' => 'executor@t.kz', 'password' => 'Secret#12345'])->assertStatus(423);
    }

    public function test_permission_middleware_blocks_executor_from_audit(): void
    {
        $token = $this->postJson('/api/auth/login', ['email' => $this->user()->email, 'password' => 'Secret#12345'])->json('token');
        $this->withToken($token)->getJson('/api/audit')->assertForbidden();
        $this->withToken($token)->getJson('/api/analytics/summary')->assertForbidden();
    }
}
