<?php

namespace Database\Seeders;

use App\Models\Survey;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\SurveyEntry;
use App\Models\QuestionAnswer;
use App\Models\User;
use Illuminate\Database\Seeder;
use Carbon\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $sourceAvatar = database_path('seeders/assets/admin_avatar.jpg');
        $targetAvatarPath = 'avatars/admin.jpg';

        if (file_exists($sourceAvatar)) {
            Storage::disk('public')->put($targetAvatarPath, file_get_contents($sourceAvatar));
        }

        $admin = User::firstOrCreate(
            ['email' => 'admin@admin.com'],
            [
                'name' => 'ADMIN😎😎😎',
                'password' => Hash::make('123456789'),
                'is_admin' => true,
                'avatar_path' => $targetAvatarPath,
            ]
        );

        if (empty($admin->avatar_path) || $admin->avatar_path !== $targetAvatarPath || !Storage::disk('public')->exists($admin->avatar_path)) {
            $admin->update(['avatar_path' => $targetAvatarPath]);
        }


        $passer1 = User::firstOrCreate(
            ['email' => 'user@test1.com'],
            [
                'name' => 'Иван Иванов',
                'password' => Hash::make('123456789'),
                'is_admin' => false,
            ]
        );

        $passer2 = User::firstOrCreate(
            ['email' => 'user@test2.com'],
            [
                'name' => 'Денис Денисов',
                'password' => Hash::make('123456789'),
                'is_admin' => false,
            ]
        );

        $passer3 = User::firstOrCreate(
            ['email' => 'user@test3.com'],
            [
                'name' => 'Макс Максимов',
                'password' => Hash::make('123456789'),
                'is_admin' => false,
            ]
        );


        $survey = Survey::create([
            'user_id' => $admin->id,
            'title' => 'Оценка удовлетворенности цифровыми сервисами',
            'access_type' => 'public',
            'is_infinite' => true,
            'start_date' => Carbon::now()->subDays(4),
            'end_date' => null,
            'views' => 25,
        ]);

        if (method_exists($this, 'command')) {
            $this->command->info("Создан тестовый опрос ID: {$survey->id}");
        }


        $q1 = Question::create([
            'survey_id' => $survey->id,
            'title' => 'Как часто вы используете мобильное приложение компании?',
            'type' => 'single_choice',
            'order' => 1,
            'is_required' => true,
        ]);
        $q1_opt1 = QuestionOption::create(['question_id' => $q1->id, 'option_text' => 'Ежедневно']);
        $q1_opt2 = QuestionOption::create(['question_id' => $q1->id, 'option_text' => 'Раз в неделю']);
        $q1_opt3 = QuestionOption::create(['question_id' => $q1->id, 'option_text' => 'Раз в месяц']);
        $q1_opt4 = QuestionOption::create(['question_id' => $q1->id, 'option_text' => 'Никогда']);

        $q2 = Question::create([
            'survey_id' => $survey->id,
            'title' => 'Какие функции для вас наиболее важны? (Выберите до трех)',
            'type' => 'multiple_choice',
            'order' => 2,
            'is_required' => false,
        ]);
        $q2_opt1 = QuestionOption::create(['question_id' => $q2->id, 'option_text' => 'Просмотр баланса']);
        $q2_opt2 = QuestionOption::create(['question_id' => $q2->id, 'option_text' => 'Онлайн-чат поддержки']);
        $q2_opt3 = QuestionOption::create(['question_id' => $q2->id, 'option_text' => 'Управление подписками']);


        $q3 = Question::create([
            'survey_id' => $survey->id,
            'title' => 'Ваше предложение по улучшению нашего сайта:',
            'type' => 'text_input',
            'order' => 3,
            'is_required' => true,
        ]);



        $now = Carbon::now();


        $date4DaysAgoMorning = $now->copy()->subDays(4)->startOfDay()->addHours(10)->addMinutes(30);
        $date4DaysAgoEvening = $now->copy()->subDays(4)->startOfDay()->addHours(18);

        $date3DaysAgo = $now->copy()->subDays(3)->startOfDay()->addHours(14);
        $dateYesterday = $now->copy()->subDays(1)->startOfDay()->addHours(9)->addMinutes(15);

        $answersData = [
            [
                'user_id' => $passer1->id,
                'duration' => 65,
                'q1_answer' => (string) $q1_opt1->id,
                'q2_answers' => [(string) $q2_opt1->id, (string) $q2_opt3->id],
                'q3_answer' => 'Сделайте поиск по разделу помощи более точным.',
                'created_at' => $date4DaysAgoMorning,
            ],
            [
                'user_id' => null,
                'duration' => 90,
                'q1_answer' => (string) $q1_opt2->id,
                'q2_answers' => [(string) $q2_opt2->id],
                'q3_answer' => 'Добавьте темную тему для мобильного приложения.',
                'created_at' => $date4DaysAgoEvening,
            ],

            [
                'user_id' => $passer2->id,
                'duration' => 45,
                'q1_answer' => (string) $q1_opt1->id,
                'q2_answers' => [(string) $q2_opt1->id, 'Возможность интеграции с календарем'],
                'q3_answer' => 'Хорошо бы добавить раздел с историей транзакций.',
                'created_at' => $date3DaysAgo,
            ],

            [
                'user_id' => $passer3->id,
                'duration' => 120,
                'q1_answer' => (string) $q1_opt3->id,
                'q2_answers' => [(string) $q2_opt2->id, (string) $q2_opt3->id],
                'q3_answer' => 'Необходимо переработать главный экран, он перегружен.',
                'created_at' => $dateYesterday,
            ],
        ];

        foreach ($answersData as $i => $data) {
            $entry = SurveyEntry::create([
                'survey_id' => $survey->id,
                'user_id' => $data['user_id'],
                'duration' => $data['duration'],
                'created_at' => $data['created_at'],
            ]);

            QuestionAnswer::create([
                'survey_entry_id' => $entry->id,
                'question_id' => $q1->id,
                'value' => $data['q1_answer'],
            ]);

            foreach ($data['q2_answers'] as $answerValue) {
                QuestionAnswer::create([
                    'survey_entry_id' => $entry->id,
                    'question_id' => $q2->id,
                    'value' => $answerValue,
                ]);
            }

            QuestionAnswer::create([
                'survey_entry_id' => $entry->id,
                'question_id' => $q3->id,
                'value' => $data['q3_answer'],
            ]);
        }

        // ==========================================
        // Опрос 2: Демонстрационный опрос с ветвлением
        // ==========================================
        $branchedSurvey = Survey::create([
            'user_id' => $admin->id,
            'title' => 'Подбор формата цифровых сервисов (опрос с ветвлением)',
            'survey_type' => 'branched',
            'access_type' => 'public',
            'is_infinite' => true,
            'start_date' => Carbon::now()->subDays(3),
            'end_date' => null,
            'views' => 15,
        ]);

        $bq1 = Question::create([
            'survey_id' => $branchedSurvey->id,
            'title' => 'Вы уже пользовались нашим мобильным приложением?',
            'type' => 'single_choice',
            'order' => 1,
            'is_required' => true,
        ]);

        $bq2 = Question::create([
            'survey_id' => $branchedSurvey->id,
            'title' => 'Что вам больше всего нравится в мобильном приложении?',
            'type' => 'single_choice',
            'order' => 2,
            'is_required' => true,
        ]);

        $bq3 = Question::create([
            'survey_id' => $branchedSurvey->id,
            'title' => 'Что мешает вам перейти на мобильное приложение?',
            'type' => 'text_input',
            'order' => 3,
            'is_required' => true,
        ]);

        $bq4 = Question::create([
            'survey_id' => $branchedSurvey->id,
            'title' => 'Дополнительные пожелания для нашей команды:',
            'type' => 'text_input',
            'order' => 4,
            'is_required' => false,
            'ends_survey' => true,
        ]);

        // Варианты и переходы для BQ1
        $bq1_opt1 = QuestionOption::create([
            'question_id' => $bq1->id,
            'option_text' => 'Да, пользуюсь регулярно',
            'next_question_id' => $bq2->id,
        ]);
        $bq1_opt2 = QuestionOption::create([
            'question_id' => $bq1->id,
            'option_text' => 'Нет, использую только сайт',
            'next_question_id' => $bq3->id,
        ]);
        $bq1_opt3 = QuestionOption::create([
            'question_id' => $bq1->id,
            'option_text' => 'Не пользуюсь вашими сервисами',
            'ends_survey' => true,
        ]);

        // Варианты для BQ2 и переход на BQ4
        $bq2_opt1 = QuestionOption::create(['question_id' => $bq2->id, 'option_text' => 'Скорость работы']);
        $bq2_opt2 = QuestionOption::create(['question_id' => $bq2->id, 'option_text' => 'Удобный дизайн']);
        $bq2_opt3 = QuestionOption::create(['question_id' => $bq2->id, 'option_text' => 'Уведомления']);
        $bq2->update(['next_question_id' => $bq4->id]);

        // Переход BQ3 на BQ4
        $bq3->update(['next_question_id' => $bq4->id]);

        // Ответы участников на опрос с ветвлением
        // Прохождение 1: BQ1 (Да) -> BQ2 (Скорость работы) -> BQ4 ("Отличный сервис!")
        $bEntry1 = SurveyEntry::create([
            'survey_id' => $branchedSurvey->id,
            'user_id' => $passer1->id,
            'duration' => 55,
            'created_at' => $now->copy()->subDays(2)->addHours(11),
        ]);
        QuestionAnswer::create([
            'survey_entry_id' => $bEntry1->id,
            'question_id' => $bq1->id,
            'value' => (string) $bq1_opt1->id,
        ]);
        QuestionAnswer::create([
            'survey_entry_id' => $bEntry1->id,
            'question_id' => $bq2->id,
            'value' => (string) $bq2_opt1->id,
        ]);
        QuestionAnswer::create([
            'survey_entry_id' => $bEntry1->id,
            'question_id' => $bq4->id,
            'value' => 'Отличный сервис!',
        ]);

        // Прохождение 2: BQ1 (Нет) -> BQ3 ("Привык работать с ПК") -> BQ4 ("Сделайте темную тему")
        $bEntry2 = SurveyEntry::create([
            'survey_id' => $branchedSurvey->id,
            'user_id' => $passer2->id,
            'duration' => 75,
            'created_at' => $now->copy()->subDays(1)->addHours(15),
        ]);
        QuestionAnswer::create([
            'survey_entry_id' => $bEntry2->id,
            'question_id' => $bq1->id,
            'value' => (string) $bq1_opt2->id,
        ]);
        QuestionAnswer::create([
            'survey_entry_id' => $bEntry2->id,
            'question_id' => $bq3->id,
            'value' => 'Привык работать с ПК',
        ]);
        QuestionAnswer::create([
            'survey_entry_id' => $bEntry2->id,
            'question_id' => $bq4->id,
            'value' => 'Сделайте темную тему',
        ]);

        // ==========================================
        // Опрос 3: Демо-опрос монетизации (99/100)
        // ==========================================
        $monetizedSurvey = Survey::create([
            'user_id' => $passer1->id,
            'title' => 'Исследование привычек студентов в онлайн-обучении',
            'access_type' => 'public',
            'survey_type' => 'linear',
            'is_infinite' => true,
            'views' => 140,
            'paid_milestones' => 0,
            'start_date' => Carbon::now()->subDays(5),
            'end_date' => null,
        ]);

        $mq1 = Question::create([
            'survey_id' => $monetizedSurvey->id,
            'title' => 'Сколько часов в день вы уделяете онлайн-обучению?',
            'type' => 'single_choice',
            'order' => 1,
            'is_required' => true,
        ]);
        $mq1_opt1 = QuestionOption::create(['question_id' => $mq1->id, 'option_text' => 'Менее 1 часа']);
        $mq1_opt2 = QuestionOption::create(['question_id' => $mq1->id, 'option_text' => '1–3 часа']);
        $mq1_opt3 = QuestionOption::create(['question_id' => $mq1->id, 'option_text' => 'Более 3 часов']);

        $mq2 = Question::create([
            'survey_id' => $monetizedSurvey->id,
            'title' => 'Какие инструменты дистанционного обучения вы предпочитаете?',
            'type' => 'text_input',
            'order' => 2,
            'is_required' => false,
        ]);

        // Создаем 99 верифицированных прохождений от passer2 (bulk insert)
        $bulkEntries = [];
        $seedNow = Carbon::now();
        for ($i = 0; $i < 99; $i++) {
            if ($i < 15) {
                $daysAgo = 4;
            } elseif ($i < 35) {
                $daysAgo = 3;
            } elseif ($i < 60) {
                $daysAgo = 2;
            } elseif ($i < 82) {
                $daysAgo = 1;
            } else {
                $daysAgo = 0;
            }

            $entryDate = $seedNow->copy()->subDays($daysAgo)->setTime(9 + ($i % 10), ($i * 7) % 60, ($i * 13) % 60);

            if ($i < 14) {
                $duration = 12 + ($i % 17);
            } elseif ($i < 52) {
                $duration = 32 + (($i - 14) % 27);
            } elseif ($i < 87) {
                $duration = 65 + ((($i - 52) * 3) % 106);
            } else {
                $duration = 190 + ((($i - 87) * 7) % 91);
            }

            $bulkEntries[] = [
                'survey_id' => $monetizedSurvey->id,
                'user_id' => $passer2->id,
                'duration' => $duration,
                'created_at' => $entryDate,
                'updated_at' => $entryDate,
            ];
        }
        SurveyEntry::insert($bulkEntries);

        $createdEntries = SurveyEntry::where('survey_id', $monetizedSurvey->id)->orderBy('id')->get();
        $bulkAnswers = [];

        $encOpt1 = Crypt::encryptString((string) $mq1_opt1->id);
        $encOpt2 = Crypt::encryptString((string) $mq1_opt2->id);
        $encOpt3 = Crypt::encryptString((string) $mq1_opt3->id);

        foreach ($createdEntries as $index => $cEntry) {
            if ($index < 25) {
                $optVal = $encOpt1;
            } elseif ($index < 75) {
                $optVal = $encOpt2;
            } else {
                $optVal = $encOpt3;
            }

            $bulkAnswers[] = [
                'survey_entry_id' => $cEntry->id,
                'question_id' => $mq1->id,
                'value' => $optVal,
                'created_at' => $cEntry->created_at,
                'updated_at' => $cEntry->updated_at,
            ];
        }

        $textAnswers = [
            'Сферум для видеоуроков и консультаций',
            'Платформа Moodle и личный кабинет университета',
            'Telegram-каналы преподавателей и чаты студенческих групп',
            'Интерактивные конспекты в Notion и Obsidian',
            'Яндекс Телемост и Zoom для онлайн-семинаров',
            'Stepik для практических заданий по программированию',
            'Google Meet и виртуальные доски Miro',
            'LMS-система вуза и записи лекций на YouTube',
            'Discord для работы над командными проектами',
            'Электронный журнал и облачные диски',
            'Coursera и открытые образовательные платформы',
            'VK Мессенджер и учебные сообщества',
            'Интерактивные тесты и электронные тренажеры',
            'Корпоративный университет и вебинарные платформы',
        ];

        foreach ($textAnswers as $tIdx => $tAnswer) {
            if (isset($createdEntries[$tIdx])) {
                $bulkAnswers[] = [
                    'survey_entry_id' => $createdEntries[$tIdx]->id,
                    'question_id' => $mq2->id,
                    'value' => Crypt::encryptString($tAnswer),
                    'created_at' => $createdEntries[$tIdx]->created_at,
                    'updated_at' => $createdEntries[$tIdx]->updated_at,
                ];
            }
        }

        QuestionAnswer::insert($bulkAnswers);

        // ==========================================
        // Дополнительные пользователи и Опрос 4
        // ==========================================
        $user4 = User::firstOrCreate(
            ['email' => 'user@test4.com'],
            [
                'name' => 'Анна Смирнова',
                'password' => Hash::make('123456789'),
                'is_admin' => false,
            ]
        );
        $user4->pro_expires_at = Carbon::now()->addDays(25);
        $user4->save();

        $user5 = User::firstOrCreate(
            ['email' => 'user@test5.com'],
            [
                'name' => 'Дмитрий Кузнецов',
                'password' => Hash::make('123456789'),
                'is_admin' => false,
            ]
        );

        $user6 = User::firstOrCreate(
            ['email' => 'user@test6.com'],
            [
                'name' => 'Елена Волкова',
                'password' => Hash::make('123456789'),
                'is_admin' => false,
            ]
        );

        $user7 = User::firstOrCreate(
            ['email' => 'user@test7.com'],
            [
                'name' => 'Алексей Соколов',
                'password' => Hash::make('123456789'),
                'is_admin' => false,
            ]
        );

        $user8 = User::firstOrCreate(
            ['email' => 'user@test8.com'],
            [
                'name' => 'Мария Новикова',
                'password' => Hash::make('123456789'),
                'is_admin' => false,
            ]
        );

        $richSurvey = Survey::create([
            'user_id' => $admin->id,
            'title' => 'Большое исследование качества IT-сервисов и платформы',
            'access_type' => 'public',
            'survey_type' => 'linear',
            'is_infinite' => true,
            'views' => 72,
            'start_date' => Carbon::now()->subDays(6),
            'end_date' => null,
        ]);

        $rq1 = Question::create([
            'survey_id' => $richSurvey->id,
            'title' => 'Насколько вероятно, что вы порекомендуете нашу платформу коллегам?',
            'type' => 'rating_scale',
            'order' => 1,
            'is_required' => true,
        ]);

        $rq2 = Question::create([
            'survey_id' => $richSurvey->id,
            'title' => 'С какого устройства вы чаще всего работаете с сервисом?',
            'type' => 'single_choice',
            'order' => 2,
            'is_required' => true,
        ]);
        $rq2_pc = QuestionOption::create(['question_id' => $rq2->id, 'option_text' => 'Компьютер или ноутбук']);
        $rq2_phone = QuestionOption::create(['question_id' => $rq2->id, 'option_text' => 'Смартфон']);
        $rq2_both = QuestionOption::create(['question_id' => $rq2->id, 'option_text' => 'Оба устройства одинаково']);

        $rq3 = Question::create([
            'survey_id' => $richSurvey->id,
            'title' => 'Какие возможности платформы для вас наиболее полезны?',
            'type' => 'multiple_choice',
            'order' => 3,
            'is_required' => false,
        ]);
        $rq3_builder = QuestionOption::create(['question_id' => $rq3->id, 'option_text' => 'Drag-and-Drop конструктор']);
        $rq3_branch = QuestionOption::create(['question_id' => $rq3->id, 'option_text' => 'Опросы с ветвлением']);
        $rq3_analytics = QuestionOption::create(['question_id' => $rq3->id, 'option_text' => 'Подробная аналитика и графики']);
        $rq3_ai = QuestionOption::create(['question_id' => $rq3->id, 'option_text' => 'ИИ-отчёты GigaChat']);
        $rq3_export = QuestionOption::create(['question_id' => $rq3->id, 'option_text' => 'Экспорт в PDF и Excel']);

        $rq4 = Question::create([
            'survey_id' => $richSurvey->id,
            'title' => 'Оцените удобство и скорость нового интерфейса (1–10)',
            'type' => 'rating_scale',
            'order' => 4,
            'is_required' => true,
        ]);

        $rq5 = Question::create([
            'survey_id' => $richSurvey->id,
            'title' => 'Что стоит улучшить или добавить в платформу в первую очередь?',
            'type' => 'text_input',
            'order' => 5,
            'is_required' => false,
        ]);

        // Распределение 48 прохождений по 6 дням (subDays(5)..today): 6 + 7 + 8 + 9 + 9 + 9 = 48
        $dayOffsets = array_merge(
            array_fill(0, 6, 5),
            array_fill(0, 7, 4),
            array_fill(0, 8, 3),
            array_fill(0, 9, 2),
            array_fill(0, 9, 1),
            array_fill(0, 9, 0)
        );

        // Распределение по 4 периодам суток: ночь 5, утро 12, день 19, вечер 12 = 48
        $hoursPool = array_merge(
            [0, 1, 2, 3, 4],
            [6, 7, 8, 9, 10, 11, 7, 8, 9, 10, 11, 8],
            [12, 13, 14, 15, 16, 17, 12, 13, 14, 15, 16, 17, 13, 14, 15, 16, 12, 14, 15],
            [18, 19, 20, 21, 22, 23, 18, 19, 20, 21, 22, 20]
        );

        // Распределение по 6 корзинам длительности: 7 (<30с, в т.ч. два по 3с), 10 (30-60с), 13 (1-3м), 8 (3-5м), 6 (5-10м), 4 (>10м) = 48
        $durationsPool = [
            3, 3, 14, 18, 22, 25, 28,
            32, 36, 40, 44, 48, 50, 52, 55, 57, 59,
            68, 75, 84, 92, 105, 118, 126, 135, 144, 152, 163, 171, 178,
            195, 210, 228, 242, 256, 270, 284, 296,
            320, 365, 410, 460, 510, 560,
            640, 710, 780, 840,
        ];

        // ~70% авторизованные (34 шт.), ~30% гости (14 шт.)
        $authUsersPool = [$passer1->id, $passer2->id, $passer3->id, $user4->id, $user5->id, $user6->id, $user7->id, $user8->id];

        $pcRatingsQ1 = [9, 10, 8, 9, 10, 8, 9, 10, 7, 9, 10, 8, 9, 10, 8, 9, 10, 9, 8, 10, 9, 8];
        $pcRatingsQ4 = [9, 9, 8, 10, 9, 8, 9, 10, 8, 9, 9, 8, 10, 9, 8, 9, 10, 9, 8, 9, 10, 9];

        $phoneRatingsQ1 = [7, 8, 6, 9, 7, 8, 6, 7, 9, 8, 7, 6, 8, 9, 7, 8];
        $phoneRatingsQ4 = [8, 7, 6, 9, 8, 7, 6, 8, 9, 7, 8, 6, 8, 9, 7, 8];

        $bothRatingsQ1 = [8, 9, 7, 10, 8, 9, 8, 7, 10, 9];
        $bothRatingsQ4 = [9, 8, 8, 10, 9, 8, 9, 7, 9, 10];

        $textFeedbackByIndex = [
            0 => 'Очень удобный конструктор, хотелось бы ещё горячие клавиши для быстрого добавления вопросов.',
            2 => 'Было бы здорово добавить сохранение черновиков опросов по расписанию.',
            5 => 'В аналитике не хватает сравнения результатов между разными периодами.',
            8 => 'На экране результатов хочется видеть быстрый экспорт графиков в PNG.',
            11 => 'Отличный интерфейс! Добавьте больше готовых шаблонов для HR-опросов.',
            14 => 'Удобно работать с таблицей ответов на широком мониторе, всё летает.',
            17 => 'Хочется настраивать брендированные цвета для публичной страницы опроса.',
            20 => 'Фильтры в аналитике и экспорт в Excel экономят массу времени.',
            22 => 'Сделайте более быстрый вход по одноразовому коду на мобильной версии.',
            24 => 'На смартфоне хотелось бы крупнее кнопки переключения между шагами ветвления.',
            26 => 'Мобильная версия работает плавно, удобно проходить опросы в дороге.',
            29 => 'Добавьте push-уведомления о новых ответах для мобильного браузера.',
            31 => 'Иногда открываю статистику со смартфона — компактные карточки очень выручают.',
            34 => 'Для быстрой работы с телефона не хватает автосохранения выбранных ответов.',
            37 => 'Быстрый вход с мобильного и понятная шкала 1–10 — супер!',
            39 => 'Классно, что тёмная тема одинаково хорошо смотрится и на ПК, и на телефоне.',
            43 => 'Хотелось бы видеть тепловую карту активности по часам суток.',
            46 => 'Платформа заметно ускорилась, ИИ-отчёты дают хорошую выжимку по ответам.',
        ];

        $richBulkEntries = [];
        $richBaseNow = Carbon::now();

        for ($i = 0; $i < 48; $i++) {
            $isAuth = $i < 34;
            $uid = $isAuth ? $authUsersPool[$i % count($authUsersPool)] : null;
            $hour = $hoursPool[($i * 7) % 48];
            $minute = ($i * 11) % 60;
            $second = ($i * 17) % 60;
            $daysAgo = $dayOffsets[$i];

            $entryTime = $richBaseNow->copy()->subDays($daysAgo)->setTime($hour, $minute, $second);
            if ($entryTime->isFuture()) {
                $entryTime->subDay();
            }

            $duration = $durationsPool[($i * 5) % 48];

            $richBulkEntries[] = [
                'survey_id' => $richSurvey->id,
                'user_id' => $uid,
                'duration' => $duration,
                'created_at' => $entryTime,
                'updated_at' => $entryTime,
            ];
        }

        SurveyEntry::insert($richBulkEntries);

        $createdRichEntries = SurveyEntry::where('survey_id', $richSurvey->id)->orderBy('id')->get();
        $richBulkAnswers = [];

        foreach ($createdRichEntries as $i => $rEntry) {
            if ($i < 22) {
                // ПК
                $deviceOptId = $rq2_pc->id;
                $q1Val = $pcRatingsQ1[$i];
                $q4Val = $pcRatingsQ4[$i];
                $q3Opts = [$rq3_builder->id, $rq3_analytics->id];
                if ($i % 2 === 0) {
                    $q3Opts[] = $rq3_export->id;
                }
                if ($i % 3 === 0) {
                    $q3Opts[] = $rq3_ai->id;
                }
            } elseif ($i < 38) {
                // Смартфон
                $pIdx = $i - 22;
                $deviceOptId = $rq2_phone->id;
                $q1Val = $phoneRatingsQ1[$pIdx];
                $q4Val = $phoneRatingsQ4[$pIdx];
                $q3Opts = [$rq3_branch->id];
                if ($pIdx % 2 === 0) {
                    $q3Opts[] = $rq3_ai->id;
                }
                if ($pIdx % 3 === 0) {
                    $q3Opts[] = $rq3_analytics->id;
                }
            } else {
                // Оба устройства
                $bIdx = $i - 38;
                $deviceOptId = $rq2_both->id;
                $q1Val = $bothRatingsQ1[$bIdx];
                $q4Val = $bothRatingsQ4[$bIdx];
                $q3Opts = [$rq3_builder->id, $rq3_branch->id, $rq3_analytics->id];
                if ($bIdx % 2 === 1) {
                    $q3Opts[] = $rq3_export->id;
                }
            }

            $richBulkAnswers[] = [
                'survey_entry_id' => $rEntry->id,
                'question_id' => $rq1->id,
                'value' => Crypt::encryptString((string) $q1Val),
                'created_at' => $rEntry->created_at,
                'updated_at' => $rEntry->updated_at,
            ];

            $richBulkAnswers[] = [
                'survey_entry_id' => $rEntry->id,
                'question_id' => $rq2->id,
                'value' => Crypt::encryptString((string) $deviceOptId),
                'created_at' => $rEntry->created_at,
                'updated_at' => $rEntry->updated_at,
            ];

            foreach ($q3Opts as $optId) {
                $richBulkAnswers[] = [
                    'survey_entry_id' => $rEntry->id,
                    'question_id' => $rq3->id,
                    'value' => Crypt::encryptString((string) $optId),
                    'created_at' => $rEntry->created_at,
                    'updated_at' => $rEntry->updated_at,
                ];
            }

            $richBulkAnswers[] = [
                'survey_entry_id' => $rEntry->id,
                'question_id' => $rq4->id,
                'value' => Crypt::encryptString((string) $q4Val),
                'created_at' => $rEntry->created_at,
                'updated_at' => $rEntry->updated_at,
            ];

            if (isset($textFeedbackByIndex[$i])) {
                $richBulkAnswers[] = [
                    'survey_entry_id' => $rEntry->id,
                    'question_id' => $rq5->id,
                    'value' => Crypt::encryptString($textFeedbackByIndex[$i]),
                    'created_at' => $rEntry->created_at,
                    'updated_at' => $rEntry->updated_at,
                ];
            }
        }

        QuestionAnswer::insert($richBulkAnswers);

        if (method_exists($this, 'command')) {
            $this->command->info('Опросы успешно созданы и заполнены тестовыми ответами.');
        }
    }
}
