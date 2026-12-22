<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UsersSeeder extends Seeder
{
    public function run(): void
    {
        $hash = Hash::make(config('akimai.demo_password'));   // один хэш на всех — bcrypt медленный по замыслу
        $roles = Role::pluck('id', 'slug');
        $depts = Department::pluck('id', 'slug');
        $now = now();

        $make = fn (string $email, string $name, string $position, string $role, ?string $dept, int $clearance) => DB::table('users')->updateOrInsert(
            ['email' => $email],
            ['name' => $name, 'password' => $hash, 'position' => $position, 'role_id' => $roles[$role],
                'department_id' => $dept ? $depts[$dept] : null, 'clearance' => $clearance, 'status' => 'active',
                'created_at' => $now, 'updated_at' => $now],
        );

        $make('akim@akimat.local', 'Ермеков Асхат Булатович', 'Аким района', 'leader', 'chancellery', 3);
        $make('chancellery@akimat.local', 'Нургалиева Айгуль Маратовна', 'Руководитель канцелярии', 'chancellery', 'chancellery', 2);
        $make('analyst@akimat.local', 'Садыков Данияр Ержанович', 'Главный аналитик', 'analyst', 'economy', 1);
        $make('admin@akimat.local', 'Администратор системы', 'Системный администратор', 'admin', 'chancellery', 1);

        $heads = ['Серикбаев Талгат', 'Омарова Динара', 'Жумабеков Руслан', 'Касымова Гульнара', 'Тулегенов Арман',
            'Байжанова Салтанат', 'Абдрахманов Ержан', 'Мухамедова Жанар', 'Ибраев Нурлан', 'Смагулова Асель'];
        $execs = ['Алиев Ерлан', 'Ким Светлана', 'Нурпеисов Азамат', 'Иванова Ольга', 'Досанов Бекзат', 'Оспанова Меруерт',
            'Петров Андрей', 'Рахимова Айжан', 'Султанов Мади', 'Жакупова Дана', 'Бектурганов Арслан', 'Ли Евгений'];

        $i = 0;
        foreach (array_diff(array_keys(RolesAndDepartmentsSeeder::DEPARTMENTS), ['chancellery']) as $slug) {
            $make("head.{$slug}@akimat.local", $heads[$i % count($heads)].' '.($i > 9 ? 'М.' : 'А.'), 'Руководитель отдела', 'dept_head', $slug, 2);
            for ($k = 1; $k <= 3; $k++) {
                $make("{$slug}.{$k}@akimat.local", $execs[($i * 3 + $k) % count($execs)].' '.mb_chr(0x410 + $k).'.', 'Главный специалист', 'executor', $slug, 1);
            }
            DB::table('departments')->where('slug', $slug)->update([
                'manager_id' => DB::table('users')->where('email', "head.{$slug}@akimat.local")->value('id'),
            ]);
            $i++;
        }
        DB::table('departments')->where('slug', 'chancellery')->update([
            'manager_id' => DB::table('users')->where('email', 'chancellery@akimat.local')->value('id'),
        ]);
    }
}
