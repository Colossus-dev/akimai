<?php

namespace App\Http\Controllers;

use App\Enums\AssignmentStatus;
use App\Enums\DocumentStatus;
use App\Http\Resources\AssignmentResource;
use App\Models\Assignment;
use App\Models\AssignmentComment;
use App\Models\Document;
use App\Services\AssignmentWorkflow;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class AssignmentController extends Controller
{
    private const WITH = ['document:id,number,subject', 'assignee:id,name,position', 'department:id,name'];

    public function index(Request $request)
    {
        $u = $request->user();
        $f = $request->validate([
            'scope' => 'nullable|in:mine,department,all', 'status' => 'nullable|string|max:100',
            'document_id' => 'nullable|integer', 'priority' => 'nullable|integer|between:0,3',
        ]);
        $scope = $f['scope'] ?? 'mine';
        if ($scope === 'all' && ! $u->hasPermission('assignments.view_all')) {
            $scope = $u->hasPermission('assignments.approve') ? 'department' : 'mine';
        }
        if ($scope === 'department' && ! $u->hasPermission('assignments.approve')) {
            $scope = 'mine';
        }

        $statuses = ($f['status'] ?? '') === 'all' ? null : (isset($f['status']) ? explode(',', $f['status']) : AssignmentStatus::open());

        $q = Assignment::query()->with(self::WITH)
            ->when($scope === 'mine', fn ($b) => $b->where(fn ($w) => $w->where('assignments.assignee_id', $u->id)
                ->orWhereExists(fn ($s) => $s->selectRaw('1')->from('assignment_participants')
                    ->whereColumn('assignment_participants.assignment_id', 'assignments.id')->where('assignment_participants.user_id', $u->id))))
            ->when($scope === 'department', fn ($b) => $b->where('assignments.department_id', $u->department_id))
            ->when($statuses, fn ($b, $v) => $b->whereIn('assignments.status', $v))
            ->when($f['document_id'] ?? null, fn ($b, $v) => $b->where('assignments.document_id', $v))
            ->when(isset($f['priority']), fn ($b) => $b->where('assignments.priority', $f['priority']))
            ->orderBy('assignments.due_date')->orderBy('assignments.id');

        return AssignmentResource::collection($q->cursorPaginate(40)->withQueryString());
    }

    public function show(Request $request, Assignment $assignment)
    {
        $this->authorizeAccess($assignment, $request);
        $assignment->load([...self::WITH, 'creator:id,name', 'participants:id,name', 'comments.user']);

        return new AssignmentResource($assignment);
    }

    public function store(Request $request, AssignmentWorkflow $workflow)
    {
        $data = $request->validate([
            'document_id' => 'required|integer|exists:documents,id',
            'assignee_id' => 'required|integer|exists:users,id',
            'due_date' => 'required|date|after_or_equal:today',
            'priority' => 'nullable|integer|between:0,3',
            'instructions' => 'nullable|string|max:5000',
            'participant_ids' => 'nullable|array|max:10',
            'participant_ids.*' => 'integer|exists:users,id',
        ]);
        $doc = Document::findOrFail($data['document_id']);
        Gate::authorize('view', $doc);
        if (! in_array($doc->status, [DocumentStatus::Registered, DocumentStatus::InExecution], true)) {
            throw ValidationException::withMessages(['document_id' => 'Поручения можно создавать только по зарегистрированному документу.']);
        }
        $a = $workflow->create($request->user(), $doc, $data);

        return (new AssignmentResource($a->load(self::WITH)))->response()->setStatusCode(201);
    }

    /** Изменение статуса/результата и (отдельно) срока с обязательной причиной. */
    public function update(Request $request, Assignment $assignment, AssignmentWorkflow $workflow)
    {
        $this->authorizeAccess($assignment, $request);
        $data = $request->validate([
            'status' => ['nullable', Rule::enum(AssignmentStatus::class)],
            'result_text' => 'nullable|string|max:10000',
            'due_date' => 'nullable|date',
            'reason' => 'required_with:due_date|nullable|string|min:5|max:500',
        ]);

        if (! empty($data['due_date'])) {
            $workflow->changeDueDate($assignment, $request->user(), $data['due_date'], $data['reason']);
        }
        if (! empty($data['status']) && $data['status'] !== $assignment->status->value) {
            $workflow->transition($assignment, $request->user(), $data['status'], $data);
        } elseif (! empty($data['result_text'])) {
            $assignment->update(['result_text' => $data['result_text']]);
        }

        return new AssignmentResource($assignment->fresh()->load([...self::WITH, 'participants:id,name']));
    }

    public function comment(Request $request, Assignment $assignment)
    {
        $this->authorizeAccess($assignment, $request);
        $data = $request->validate(['body' => 'required|string|min:1|max:3000']);
        $c = AssignmentComment::create(['assignment_id' => $assignment->id, 'user_id' => $request->user()->id, 'body' => $data['body']]);
        AuditLogger::log('assignment', $assignment->id, 'comment', ['comment_id' => $c->id], $request->user(), deferred: true);

        return response()->json(['id' => $c->id], 201);
    }

    private function authorizeAccess(Assignment $a, Request $request): void
    {
        $u = $request->user();
        if (! ($a->involves($u) || app(AssignmentWorkflow::class)->inScope($a, $u))) {
            throw new HttpException(403, 'Нет доступа к этому поручению.');
        }
    }
}
