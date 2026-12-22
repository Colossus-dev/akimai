<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Демо-данные для показа и нагрузочных тестов. Количество — SEED_DEMO_DOCS (по умолчанию 600; 50000 — для нагрузочного теста).
 * Вставка пачками с заранее выданными id — десятки тысяч записей за считанные секунды.
 */
class DemoDataSeeder extends Seeder
{
    private const TEMPLATES = [
        'housing' => [
            ['Об отсутствии отопления в доме по ул. {street}, {n}', 'Жильцы дома жалуются на отсутствие отопления и горячей воды вторую неделю. Просим принять меры управляющей компании.', 'ЖКХ и отопление', 'citizen_appeal'],
            ['О ремонте дорожного покрытия на ул. {street}', 'На проезжей части многочисленные ямы, разрушено асфальтовое покрытие. Прошу включить участок в план ремонта дорог.', 'Дороги и благоустройство', 'citizen_appeal'],
            ['О неработающем уличном освещении на ул. {street}', 'Во дворе не работают фонари, просим восстановить электроснабжение и заменить светильники.', 'ЖКХ и отопление', 'citizen_appeal'],
            ['О подготовке объектов теплоснабжения к отопительному сезону', 'Поручаю обеспечить подготовку объектов теплоснабжения и водоснабжения района, представить график ремонта.', 'ЖКХ и отопление', 'instruction'],
        ],
        'education' => [
            ['О предоставлении места в детском саду', 'Просим выделить место в детском саду для ребёнка, очередь в дошкольную организацию не движется.', 'Образование', 'citizen_appeal'],
            ['О готовности школ района к новому учебному году', 'Просим представить информацию о готовности школ, количестве учителей и ремонте учебных зданий.', 'Образование', 'official_request'],
            ['О питании школьников в {n} школе', 'Направьте сведения об организации питания школьников и охвате дошкольным образованием.', 'Образование', 'official_request'],
        ],
        'social' => [
            ['О назначении адресной социальной помощи', 'Прошу назначить адресную социальную помощь многодетной семье и оформить пособие по уходу за ребёнком с инвалидностью.', 'Социальная поддержка', 'citizen_appeal'],
            ['О содействии в трудоустройстве', 'Обращаюсь по вопросу постановки на учёт в качестве безработного и содействия в занятости.', 'Занятость', 'citizen_appeal'],
            ['О реализации программы занятости населения', 'Представить информацию о реализации программы занятости и социальной поддержки малообеспеченных граждан.', 'Занятость', 'instruction'],
        ],
        'land' => [
            ['О предоставлении земельного участка под ИЖС', 'Прошу предоставить земельный участок для индивидуального жилищного строительства и оформить право землепользования.', 'Земельные вопросы', 'citizen_appeal'],
            ['О свободных земельных участках и аренде земель', 'Просим сообщить сведения о свободных земельных участках, аренде земель сельхозназначения и кадастровой стоимости.', 'Земельные вопросы', 'official_request'],
        ],
        'architecture' => [
            ['О выдаче разрешения на строительство жилого дома', 'Прошу выдать архитектурно-планировочное задание и разрешение на строительство, согласовать эскизный проект.', 'Строительство', 'citizen_appeal'],
            ['О вводе жилья в эксплуатацию', 'Представить сведения о вводе жилья в эксплуатацию и застройке новых микрорайонов, генеральный план.', 'Строительство', 'instruction'],
        ],
        'economy' => [
            ['Об исполнении бюджета района за квартал', 'Просим представить информацию об исполнении бюджета, освоении бюджетных средств и показателях развития.', 'Бюджет и экономика', 'official_request'],
            ['Об уточнении бюджета и бюджетных заявках', 'Направьте предложения по уточнению бюджета и прогнозу доходов на плановый период.', 'Бюджет и экономика', 'official_request'],
        ],
        'business' => [
            ['О поддержке малого бизнеса и гранте', 'Предприниматель просит оказать поддержку в получении гранта и субсидии на развитие малого бизнеса.', 'Предпринимательство и АПК', 'citizen_appeal'],
            ['О ходе посевной кампании', 'Организовать работу по развитию АПК, обеспечить сельхозтоваропроизводителей семенами и кормами.', 'Предпринимательство и АПК', 'instruction'],
        ],
        'culture' => [
            ['О мероприятиях ко Дню языков народа Казахстана', 'Просим представить план мероприятий и сведения о работе домов культуры и библиотек.', 'Культура и язык', 'official_request'],
            ['О праздновании Наурыз', 'Организовать празднование Наурыз, подготовить концертную программу и спортивные состязания.', 'Культура и язык', 'instruction'],
        ],
        'legal' => [
            ['О правовом заключении по проекту постановления', 'Прошу направить правовое заключение по проекту постановления акимата и позицию по исковому заявлению.', 'Правовые вопросы', 'official_request'],
            ['Запрос прокуратуры о законности решения', 'Необходимо подготовить ответ и юридическое заключение на запрос прокуратуры района.', 'Правовые вопросы', 'official_request'],
        ],
        'hr' => [
            ['О предоставлении ежегодного трудового отпуска', 'Приказ о предоставлении ежегодного трудового отпуска сотруднику аппарата.', 'Кадры', 'order'],
            ['О кадровом резерве и аттестации', 'Прошу представить сведения о штатной численности, вакансиях и аттестации государственных служащих.', 'Кадры', 'official_request'],
        ],
    ];

    private const STREETS = ['Абая', 'Достык', 'Сатпаева', 'Жандосова', 'Наурызбай батыра', 'Макатаева', 'Райымбека', 'Байтурсынова', 'Гагарина', 'Толе би'];

    private const SENDERS = ['Департамент образования области', 'Прокуратура района', 'Министерство национальной экономики', 'Акимат области', 'ТОО «СтройСервис»',
        'Иванов П. С. (житель района)', 'Маслихат района', 'Управление строительства области', 'Нурпеисова А. К. (жительница)', 'КГУ «Школа-гимназия №{n}»'];

    public function run(): void
    {
        mt_srand(2026);
        $total = config('akimai.demo_documents');
        $now = now();

        $depts = DB::table('departments')->pluck('id', 'slug');
        $deptNames = DB::table('departments')->pluck('name', 'id');
        $execs = DB::table('users')->join('roles', 'roles.id', '=', 'users.role_id')->where('roles.slug', 'executor')
            ->get(['users.id', 'users.department_id'])->groupBy('department_id')->map->pluck('id');
        $heads = DB::table('departments')->pluck('manager_id', 'id');
        $chancellery = DB::table('users')->where('email', 'chancellery@akimat.local')->value('id');
        $slugs = array_keys(self::TEMPLATES);

        $docId = (int) DB::table('documents')->max('id');
        $asgId = (int) DB::table('assignments')->max('id');
        $counters = [];
        $docs = $asgs = $preds = $logs = [];

        $flush = function () use (&$docs, &$asgs, &$preds, &$logs) {
            foreach (array_chunk($docs, 200) as $c) { DB::table('documents')->insert($c); }
            foreach (array_chunk($asgs, 300) as $c) { DB::table('assignments')->insert($c); }
            foreach (array_chunk($preds, 300) as $c) { DB::table('ml_predictions')->insert($c); }
            foreach (array_chunk($logs, 500) as $c) { DB::table('action_logs')->insert($c); }
            $docs = $asgs = $preds = $logs = [];
        };

        for ($i = 0; $i < $total; $i++) {
            $slug = $slugs[array_rand($slugs)];
            [$subject, $body, $topic, $type] = self::TEMPLATES[$slug][array_rand(self::TEMPLATES[$slug])];
            $subject = str_replace(['{street}', '{n}'], [self::STREETS[array_rand(self::STREETS)], mt_rand(1, 120)], $subject);
            $sender = str_replace('{n}', (string) mt_rand(1, 40), self::SENDERS[array_rand(self::SENDERS)]);

            $r = mt_rand(1, 100);
            $direction = $r <= 72 ? 'incoming' : ($r <= 87 ? 'outgoing' : 'internal');
            $createdAt = $now->copy()->subDays((int) floor(pow(mt_rand(0, 1000) / 1000, 1.6) * 120))->setTime(mt_rand(8, 17), mt_rand(0, 59));
            $registeredAt = $createdAt->copy()->addMinutes(mt_rand(4, 95));
            $year = (int) $createdAt->year;
            $counters[$direction][$year] = ($counters[$direction][$year] ?? 0) + 1;
            $prefix = ['incoming' => 'ВХ', 'outgoing' => 'ИСХ', 'internal' => 'ВН'][$direction];
            $number = sprintf('%s-%d/%06d', $prefix, $year, $counters[$direction][$year]);

            $pending = $i < 5;   // несколько документов ждут проверки канцелярией — для демонстрации очереди
            $deptId = $depts[$slug];
            $hasAsg = ! $pending && mt_rand(1, 100) <= 88;
            $docId++;

            $asgStatus = null;
            if ($hasAsg) {
                $due = $createdAt->copy()->addDays(mt_rand(5, 30))->startOfDay();
                $past = $due->lt(today());
                $roll = mt_rand(1, 100);
                if ($past) {
                    $asgStatus = $roll <= 68 ? 'done' : ($roll <= 94 ? 'overdue' : 'cancelled');
                } else {
                    $asgStatus = $roll <= 22 ? 'done' : ($roll <= 55 ? 'in_progress' : ($roll <= 85 ? 'assigned' : 'review'));
                }
            }
            $docStatus = $pending ? 'awaiting_confirmation' : (! $hasAsg ? 'registered' : ($asgStatus === 'done' ? 'closed' : 'in_execution'));

            $text = "{$sender}\nисх. № ".mt_rand(10, 999).'/'.mt_rand(1, 99).' от '.$createdAt->format('d.m.Y')."\nТема: {$subject}\n{$body}";
            $conf = mt_rand(1, 100) <= 6 ? 2 : 1;

            $docs[] = [
                'id' => $docId, 'number' => $pending ? null : $number, 'direction' => $direction, 'doc_type' => $pending ? null : $type,
                'subject' => $subject, 'sender' => $sender, 'recipient' => 'Аким района', 'doc_date' => $createdAt->toDateString(),
                'deadline' => null, 'status' => $docStatus, 'confidentiality' => $conf, 'department_id' => $pending ? null : $deptId,
                'topic' => $pending ? null : $topic, 'priority' => ['normal', 'normal', 'normal', 'high', 'urgent'][mt_rand(0, 4)],
                'language' => 'ru', 'ocr_text' => $text, 'ocr_status' => 'done', 'created_by' => $chancellery,
                'registered_by' => $pending ? null : $chancellery, 'registered_at' => $pending ? null : $registeredAt,
                'created_at' => $createdAt, 'updated_at' => $registeredAt,
            ];
            $logs[] = ['user_id' => $chancellery, 'entity_type' => 'document', 'entity_id' => (string) $docId, 'action' => 'create', 'meta' => null, 'ip' => '10.0.0.5', 'created_at' => $createdAt];
            if (! $pending) {
                $logs[] = ['user_id' => $chancellery, 'entity_type' => 'document', 'entity_id' => (string) $docId, 'action' => 'register', 'meta' => json_encode(['number' => $number]), 'ip' => '10.0.0.5', 'created_at' => $registeredAt];
                if (mt_rand(1, 100) <= 70) {
                    $ok = mt_rand(1, 100) <= 87;
                    $preds[] = [
                        'task' => 'classification', 'model_version' => 'tfidf-lr-0.1.0', 'entity_type' => 'document', 'entity_id' => $docId,
                        'prediction' => json_encode(['department' => [['slug' => $slug, 'id' => $deptId, 'name' => $deptNames[$deptId], 'confidence' => round(mt_rand(55, 97) / 100, 2)]]], JSON_UNESCAPED_UNICODE),
                        'confidence' => round(mt_rand(55, 97) / 100, 4), 'confirmed_value' => json_encode(['department_id' => $deptId]),
                        'is_correct' => $ok, 'confirmed_by' => $chancellery, 'confirmed_at' => $registeredAt, 'created_at' => $createdAt, 'updated_at' => $registeredAt,
                    ];
                }
            }

            if ($hasAsg) {
                $asgId++;
                $assignee = $execs[$deptId]->random();
                $completed = null;
                if ($asgStatus === 'done') {
                    $late = mt_rand(1, 100) <= 14;
                    $completed = $late ? $due->copy()->addDays(mt_rand(1, 4))->setTime(15, 0) : $registeredAt->copy()->addDays(mt_rand(1, max(1, (int) $registeredAt->diffInDays($due))))->setTime(mt_rand(9, 17), 0);
                    if ($completed->gt($now)) { $completed = $now->copy()->subHours(mt_rand(1, 30)); }
                }
                $open = in_array($asgStatus, ['assigned', 'in_progress'], true);
                $daysLeft = (int) today()->diffInDays($due, false);
                $risk = $open ? round(min(0.97, max(0.03, 0.15 + (7 - $daysLeft) * 0.07 + mt_rand(0, 12) / 100)), 4) : null;
                $asgs[] = [
                    'id' => $asgId, 'document_id' => $docId, 'assignee_id' => $assignee, 'created_by' => $heads[$deptId], 'department_id' => $deptId,
                    'instructions' => 'Рассмотреть и подготовить ответ в установленный срок.', 'due_date' => $due->toDateString(),
                    'priority' => [0, 1, 1, 1, 2, 2, 3][mt_rand(0, 6)], 'status' => $asgStatus,
                    'result_text' => in_array($asgStatus, ['done', 'review'], true) ? 'Вопрос рассмотрен, заявителю направлен ответ. Подтверждающий документ приложен.' : null,
                    'completed_at' => $completed, 'risk_score' => $risk,
                    'risk_factors' => $risk !== null ? json_encode([['factor' => 'Срок близок', 'impact' => 1.2]], JSON_UNESCAPED_UNICODE) : null,
                    'created_at' => $registeredAt->copy()->addHours(mt_rand(1, 20)), 'updated_at' => $completed ?? $now,
                ];
            }

            if (count($docs) >= 1000) { $flush(); }
        }
        $flush();

        foreach ($counters as $dir => $years) {
            foreach ($years as $year => $value) {
                DB::statement('INSERT INTO document_counters (direction, year, value) VALUES (?, ?, ?)
                               ON CONFLICT (direction, year) DO UPDATE SET value = GREATEST(document_counters.value, EXCLUDED.value)', [$dir, $year, $value]);
            }
        }
        DB::statement("SELECT setval(pg_get_serial_sequence('documents', 'id'), (SELECT max(id) FROM documents))");
        DB::statement("SELECT setval(pg_get_serial_sequence('assignments', 'id'), (SELECT max(id) FROM assignments))");
        $this->command?->info("Демо-данные: {$total} документов. Индекс поиска: php artisan akimai:reindex --all");
    }
}
