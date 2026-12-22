<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolesAndDepartmentsSeeder extends Seeder
{
    /** Права по ролям (раздел 4 ТЗ). */
    public const ROLES = [
        'leader' => ['Руководитель', ['documents.view', 'documents.view_all', 'assignments.view', 'assignments.view_all', 'assignments.assign', 'assignments.approve', 'analytics.view', 'search.use']],
        'chancellery' => ['Канцелярия', ['documents.view', 'documents.view_all', 'documents.create', 'documents.register', 'assignments.view', 'assignments.view_all', 'search.use']],
        'dept_head' => ['Руководитель отдела', ['documents.view', 'documents.create', 'assignments.view', 'assignments.assign', 'assignments.approve', 'assignments.work', 'search.use']],
        'executor' => ['Исполнитель', ['documents.view', 'assignments.view', 'assignments.work', 'search.use']],
        'analyst' => ['Аналитик', ['analytics.view']],
        'admin' => ['Администратор', ['admin.manage', 'audit.view']],
    ];

    /** slug совпадает с метками ML-классификатора (ml-service/app/data/seed_training.jsonl). */
    public const DEPARTMENTS = [
        'chancellery' => 'Аппарат акима (канцелярия)',
        'social' => 'Отдел занятости и социальных программ',
        'education' => 'Отдел образования',
        'housing' => 'Отдел ЖКХ, пассажирского транспорта и автомобильных дорог',
        'architecture' => 'Отдел архитектуры и градостроительства',
        'land' => 'Отдел земельных отношений',
        'economy' => 'Отдел экономики и бюджетного планирования',
        'business' => 'Отдел предпринимательства и АПК',
        'culture' => 'Отдел культуры и развития языков',
        'legal' => 'Юридический отдел',
        'hr' => 'Кадровая служба',
    ];

    public function run(): void
    {
        foreach (self::ROLES as $slug => [$name, $perms]) {
            Role::updateOrCreate(['slug' => $slug], ['name' => $name, 'permissions' => $perms]);
        }
        foreach (self::DEPARTMENTS as $slug => $name) {
            Department::updateOrCreate(['slug' => $slug], ['name' => $name]);
        }
    }
}
