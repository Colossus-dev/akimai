<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Document;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolesAndDepartmentsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_see_only_own_department_and_within_clearance(): void
    {
        $this->seed(RolesAndDepartmentsSeeder::class);
        $mk = fn (string $slug, string $role, int $clr) => User::create([
            'name' => $slug, 'email' => "$slug.$role@t.kz", 'password' => 'Secret#12345',
            'role_id' => Role::where('slug', $role)->value('id'), 'department_id' => Department::where('slug', $slug)->value('id'), 'clearance' => $clr,
        ]);
        $housing = $mk('housing', 'executor', 1);
        $leader = $mk('chancellery', 'leader', 3);
        $creator = $mk('chancellery', 'chancellery', 2);

        $doc = fn (string $slug, int $conf) => Document::create([
            'direction' => 'incoming', 'subject' => "$slug-$conf", 'status' => 'registered', 'confidentiality' => $conf,
            'department_id' => Department::where('slug', $slug)->value('id'), 'created_by' => $creator->id,
        ]);
        $own = $doc('housing', 1);
        $doc('education', 1);   // чужой отдел
        $doc('housing', 2);     // выше допуска

        $this->assertEquals([$own->id], Document::visibleTo($housing)->pluck('id')->all());
        $this->assertCount(3, Document::visibleTo($leader)->get());
    }
}
