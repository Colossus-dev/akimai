<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

/** Справочники для форм. Кэшируются на 5 минут — меняются редко, читаются постоянно. */
class LookupController extends Controller
{
    public function __invoke()
    {
        return response()->json(Cache::remember('lookups:v1', 300, fn () => [
            'departments' => Department::orderBy('name')->get(['id', 'name', 'slug', 'manager_id']),
            'roles' => Role::orderBy('id')->get(['id', 'name', 'slug']),
            'users' => User::withoutEagerLoads()->where('status', 'active')->orderBy('name')
                ->get(['id', 'name', 'position', 'department_id', 'role_id']),
        ]));
    }
}
