<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $q = User::query()->with('department:id,name,slug')
            ->when($request->query('q'), fn ($b, $v) => $b->where(fn ($w) => $w->where('name', 'ilike', "%{$v}%")->orWhere('email', 'ilike', "%{$v}%")))
            ->when($request->query('department_id'), fn ($b, $v) => $b->where('department_id', $v))
            ->orderBy('name');

        return UserResource::collection($q->simplePaginate(30)->withQueryString());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150', 'email' => 'required|email|max:150|unique:users,email',
            'password' => ['required', Password::min(10)->letters()->mixedCase()->numbers()],
            'position' => 'nullable|string|max:200', 'department_id' => 'nullable|exists:departments,id',
            'role_id' => 'required|exists:roles,id', 'clearance' => 'nullable|integer|between:0,3',
        ]);
        $data['email'] = strtolower($data['email']);
        $user = User::create($data);
        Cache::forget('lookups:v1');
        AuditLogger::log('user', $user->id, 'create', ['role_id' => $user->role_id], $request->user());

        return (new UserResource($user->load('department:id,name,slug')))->response()->setStatusCode(201);
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => 'sometimes|string|max:150', 'position' => 'nullable|string|max:200',
            'department_id' => 'nullable|exists:departments,id', 'role_id' => 'sometimes|exists:roles,id',
            'clearance' => 'sometimes|integer|between:0,3', 'status' => 'sometimes|in:active,blocked',
            'password' => ['nullable', Password::min(10)->letters()->mixedCase()->numbers()],
        ]);
        if (isset($data['status']) && $data['status'] === 'blocked' && $user->id === $request->user()->id) {
            return response()->json(['message' => 'Нельзя заблокировать собственную учётную запись.'], 422);
        }
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $before = $user->only(['role_id', 'department_id', 'status', 'clearance']);
        $user->fill($data);
        if (($data['status'] ?? null) === 'active') {
            $user->locked_until = null;
            $user->failed_login_count = 0;
        }
        $user->save();
        if (isset($data['status']) && $data['status'] === 'blocked') {
            $user->tokens()->delete();   // немедленно завершаем все сессии
        }
        Cache::forget('lookups:v1');
        AuditLogger::log('user', $user->id, 'update', ['before' => $before, 'after' => array_diff_key($data, ['password' => 1])], $request->user());

        return new UserResource($user->load('department:id,name,slug'));
    }
}
