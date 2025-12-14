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
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Создание Админа (КРИТИЧНОЕ ИСПРАВЛЕНИЕ: сохраняем объект в переменную $admin)
        $admin = User::firstOrCreate(
            ['email' => 'admin@admin.com'],
            [
                'name' => 'Admin',
                'password' => Hash::make('123456789'),
                'is_admin' => true,
                'avatar_path' => 'avatars/admin.png',
            ]
        );


        // Создаем дополнительных пользователей для имитации прохождения
        $passer1 = User::firstOrCreate(
            ['email' => 'user@test1.com'],
            [
                'name' => 'Test User1',
                'password' => Hash::make('123456789'),
                'is_admin' => false,
            ]
        );

        $passer2 = User::firstOrCreate(
            ['email' => 'user@test2.com'],
            [
                'name' => 'Test User2',
                'password' => Hash::make('123456789'),
                'is_admin' => false,
            ]
        );

        $passer3 = User::firstOrCreate(
            ['email' => 'user@test3.com'],
            [
                'name' => 'Test User3',
                'password' => Hash::make('123456789'),
                'is_admin' => false,
            ]
        );


        // 2. Создаем "Вечный" опрос
        $survey = Survey::create([
            'user_id' => $admin->id,
            'title' => 'Оценка удовлетворенности цифровыми сервисами',
            'access_type' => 'public',
            'is_infinite' => true,
            // [ИСПРАВЛЕНИЕ 1]: Устанавливаем start_date гарантированно раньше первой записи (10 дней назад)
            'start_date' => Carbon::now()->subDays(4),
            'end_date' => null,
            'views' => 25, // Имитация просмотров
        ]);

        if (method_exists($this, 'command')) {
            $this->command->info("Создан тестовый опрос ID: {$survey->id}");
        }


        // --- 3. Создание вопросов (Без изменений) ---

        // Q1: Single Choice (Для проверки 0 ответов)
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
        $q1_opt4 = QuestionOption::create(['question_id' => $q1->id, 'option_text' => 'Никогда']); // Вариант с 0 ответов

        // Q2: Multiple Choice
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


        // Q3: Text Input
        $q3 = Question::create([
            'survey_id' => $survey->id,
            'title' => 'Ваше предложение по улучшению нашего сайта:',
            'type' => 'text_input',
            'order' => 3,
            'is_required' => true,
        ]);


        // --- 4. Создание ответов с точными датами (КЛЮЧЕВОЕ ИСПРАВЛЕНИЕ) ---

        // Получаем текущий год из Carbon::now()
        $now = Carbon::now();

        // 4 дня назад (2 прохождения)
        $date4DaysAgoMorning = $now->copy()->subDays(4)->startOfDay()->addHours(10)->addMinutes(30);
        $date4DaysAgoEvening = $now->copy()->subDays(4)->startOfDay()->addHours(18);
        // 3 дня назад (1 прохождение)
        $date3DaysAgo = $now->copy()->subDays(3)->startOfDay()->addHours(14);
        // 2 дня назад (0 прохождений - пропускаем создание записи)
        // 1 день назад (1 прохождение)
        $dateYesterday = $now->copy()->subDays(1)->startOfDay()->addHours(9)->addMinutes(15);

        $answersData = [
            // 1. 4 Дня Назад (2 прохождения)
            [
                'user_id' => $passer1->id,
                'duration' => 65,
                'q1_answer' => (string) $q1_opt1->id,
                'q2_answers' => [(string) $q2_opt1->id, (string) $q2_opt3->id],
                'q3_answer' => 'Сделайте поиск по разделу помощи более точным.',
                'created_at' => $date4DaysAgoMorning,
            ],
            // 2. 4 Дня Назад (2 прохождения)
            [
                'user_id' => null, // Гость
                'duration' => 90,
                'q1_answer' => (string) $q1_opt2->id,
                'q2_answers' => [(string) $q2_opt2->id],
                'q3_answer' => 'Добавьте темную тему для мобильного приложения.',
                'created_at' => $date4DaysAgoEvening,
            ],
            // 3. 3 Дня Назад (1 прохождение)
            [
                'user_id' => $passer2->id,
                'duration' => 45,
                'q1_answer' => (string) $q1_opt1->id,
                'q2_answers' => [(string) $q2_opt1->id, 'Возможность интеграции с календарем'], // Текстовый ответ
                'q3_answer' => 'Хорошо бы добавить раздел с историей транзакций.',
                'created_at' => $date3DaysAgo,
            ],
            // 4. 1 День Назад (1 прохождение)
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
                'created_at' => $data['created_at'], // Используем точно заданную дату
            ]);

            // Ответ на Q1 (Single Choice)
            QuestionAnswer::create([
                'survey_entry_id' => $entry->id,
                'question_id' => $q1->id,
                'value' => $data['q1_answer'],
            ]);

            // Ответ на Q2 (Multiple Choice)
            foreach ($data['q2_answers'] as $answerValue) {
                QuestionAnswer::create([
                    'survey_entry_id' => $entry->id,
                    'question_id' => $q2->id,
                    'value' => $answerValue,
                ]);
            }

            // Ответ на Q3 (Text Input)
            QuestionAnswer::create([
                'survey_entry_id' => $entry->id,
                'question_id' => $q3->id,
                'value' => $data['q3_answer'],
            ]);
        }

        if (method_exists($this, 'command')) {
            $this->command->info('Опрос успешно заполнен 4 тестовыми ответами с точными датами активности.');
        }
    }
}
