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

        if (method_exists($this, 'command')) {
            $this->command->info('Опросы успешно созданы и заполнены тестовыми ответами.');
        }
    }
}
