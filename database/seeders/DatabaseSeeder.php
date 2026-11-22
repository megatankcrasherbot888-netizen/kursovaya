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

        if (method_exists($this, 'command')) {
            $this->command->info('Опрос успешно заполнен 4 тестовыми ответами с точными датами активности.');
        }
    }
}
