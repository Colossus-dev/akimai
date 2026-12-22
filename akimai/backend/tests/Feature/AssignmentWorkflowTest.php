<?php

namespace Tests\Feature;

use App\Enums\AssignmentStatus;
use App\Models\Assignment;
use App\Models\Department;
use App\Models\Document;
use App\Models\Role;
use App\Models\User;
use App\Services\AssignmentWorkflow;
use Database\Seeders\RolesAndDepartmentsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class AssignmentWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function setUpData(): array
    {
        $this->seed(RolesAndDepartmentsSeeder::class);
        $dept = Department::where('slug', 'housing')->first();
        $mk = fn (string $role) => User::create(['name' => $role, 'email' => "$role@t.kz", 'password' => 'Secret#12345',
            'role_id' => Role::where('slug', $role)->value('id'), 'department_id' => $dept->id, 'clearance' => 2]);
        $head = $mk('dept_head');
        $exec = $mk('executor');
        $doc = Document::create(['direction' => 'incoming', 'subject' => 'x', 'status' => 'registered', 'number' => 'ВХ-1', 'department_id' => $dept->id, 'created_by' => $head->id]);
        $a = app(AssignmentWorkflow::class)->create($head, $doc, ['assignee_id' => $exec->id, 'due_date' => today()->addDays(5)->toDateString()]);

        return [$head, $exec, $a->fresh(), $doc];
    }

    public function test_full_cycle_and_document_closes(): void
    {
        [$head, $exec, $a, $doc] = $this->setUpData();
        $wf = app(AssignmentWorkflow::class);

        $wf->transition($a, $exec, 'in_progress');
        $a = $wf->transition($a->fresh(), $exec, 'review', ['result_text' => 'Ответ направлен']);
        $a = $wf->transition($a->fresh(), $head, 'done');

        $this->assertSame(AssignmentStatus::Done, $a->fresh()->status);
        $this->assertSame('closed', $doc->fresh()->status->value);
    }

    public function test_review_requires_result_text(): void
    {
        [, $exec, $a] = $this->setUpData();
        $wf = app(AssignmentWorkflow::class);
        $wf->transition($a, $exec, 'in_progress');
        $this->expectException(ValidationException::class);
        $wf->transition($a->fresh(), $exec, 'review');
    }

    public function test_executor_cannot_approve_own_work(): void
    {
        [, $exec, $a] = $this->setUpData();
        $wf = app(AssignmentWorkflow::class);
        $wf->transition($a, $exec, 'in_progress');
        $wf->transition($a->fresh(), $exec, 'review', ['result_text' => 'ok']);
        $this->expectException(HttpException::class);
        $wf->transition($a->fresh(), $exec, 'done');
    }

    public function test_due_date_change_is_logged_with_reason(): void
    {
        [$head, , $a] = $this->setUpData();
        app(AssignmentWorkflow::class)->changeDueDate($a, $head, today()->addDays(10)->toDateString(), 'Запрошены данные');
        $this->assertDatabaseHas('action_logs', ['entity_type' => 'assignment', 'entity_id' => (string) $a->id, 'action' => 'due_date_change']);
    }
}
