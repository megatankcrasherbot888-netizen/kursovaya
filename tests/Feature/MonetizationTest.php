<?php

namespace Tests\Feature;

use App\Models\BalanceTransaction;
use App\Models\Payment;
use App\Models\PayoutRequest;
use App\Models\Question;
use App\Models\QuestionAnswer;
use App\Models\QuestionOption;
use App\Models\Survey;
use App\Models\SurveyEntry;
use App\Models\User;
use App\Services\MonetizationService;
use App\Services\SurveyStatsService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class MonetizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_free_author_forbidden_from_ai_report_and_export_but_can_use_branched_surveys_freely(): void
    {
        $author = User::factory()->create([
            'is_admin' => false,
            'pro_expires_at' => null,
        ]);

        $survey = Survey::create([
            'user_id' => $author->id,
            'title' => 'Free Survey',
            'access_type' => 'public',
            'is_infinite' => true,
            'start_date' => Carbon::now()->subHour(),
        ]);

        $question = Question::create([
            'survey_id' => $survey->id,
            'title' => 'Вопрос 1',
            'type' => 'text_input',
            'order' => 1,
        ]);

        // 1. Попытка генерации ИИ-отчета -> 403
        $aiResponse = $this->actingAs($author)->postJson(route('surveys.ai-report.generate', $survey));
        $aiResponse->assertStatus(403);
        $aiResponse->assertJson([
            'status' => 'failed',
            'message' => 'ИИ-аналитика GigaChat доступна по подписке SurveyHub Pro.',
        ]);

        // 2. Попытка экспорта (xlsx, csv, pdf) -> 403
        $this->actingAs($author)->get(route('surveys.export', [$survey, 'xlsx']))->assertStatus(403);
        $this->actingAs($author)->get(route('surveys.export', [$survey, 'csv']))->assertStatus(403);
        $this->actingAs($author)->get(route('surveys.export', [$survey, 'pdf']))->assertStatus(403);

        // 3. Создание ветвящегося опроса остается БЕСПЛАТНЫМ
        $createResponse = $this->actingAs($author)->post(route('surveys.store'), [
            'title' => 'Branched Survey Free',
            'access_type' => 'public',
            'survey_type' => 'branched',
            'start_date' => Carbon::now()->format('Y-m-d\TH:i'),
            'is_infinite' => 1,
            'questions' => [
                'new_1' => [
                    'title' => 'Вы любите кофе?',
                    'type' => 'single_choice',
                    'options' => [
                        'new_opt1' => ['text' => 'Да'],
                        'new_opt2' => ['text' => 'Нет'],
                    ],
                ],
            ],
        ]);

        $createResponse->assertRedirect(route('surveys.index', ['my' => 1]));
        $this->assertDatabaseHas('surveys', [
            'title' => 'Branched Survey Free',
            'survey_type' => 'branched',
            'user_id' => $author->id,
        ]);
    }

    public function test_pro_user_and_admin_have_access_to_export_and_ai_report(): void
    {
        Queue::fake();

        $proAuthor = User::factory()->create([
            'is_admin' => false,
            'pro_expires_at' => now()->addDays(30),
        ]);

        $survey = Survey::create([
            'user_id' => $proAuthor->id,
            'title' => 'Pro Survey',
            'access_type' => 'public',
            'is_infinite' => true,
            'start_date' => Carbon::now()->subHour(),
        ]);

        // Pro доступ к ИИ-отчету
        $aiResponse = $this->actingAs($proAuthor)->postJson(route('surveys.ai-report.generate', $survey));
        $aiResponse->assertOk();
        $aiResponse->assertJson(['status' => 'pending']);

        // Pro доступ к экспорту CSV
        $exportCsv = $this->actingAs($proAuthor)->get(route('surveys.export', [$survey, 'csv']));
        $exportCsv->assertOk();

        // Админ тоже имеет доступ (hasPro() = true)
        $admin = User::factory()->create(['is_admin' => true, 'pro_expires_at' => null]);
        $this->assertTrue($admin->hasPro());

        $adminAi = $this->actingAs($admin)->postJson(route('surveys.ai-report.generate', $survey));
        $adminAi->assertOk();

        $adminExport = $this->actingAs($admin)->get(route('surveys.export', [$survey, 'csv']));
        $adminExport->assertOk();
    }

    public function test_pro_purchase_via_yookassa_and_idempotent_webhook(): void
    {
        Config::set('services.yookassa.mode', 'yookassa');
        Config::set('services.yookassa.shop_id', '1540156');
        Config::set('services.yookassa.secret_key', 'test_secret_key');
        Config::set('services.yookassa.api_url', 'https://api.yookassa.ru/v3');

        $user = User::factory()->create(['pro_expires_at' => null]);

        Http::fake([
            'https://api.yookassa.ru/v3/payments' => Http::response([
                'id' => 'yk_payment_998877',
                'status' => 'pending',
                'confirmation' => [
                    'type' => 'redirect',
                    'confirmation_url' => 'https://yookassa.ru/checkout/payments/yk_payment_998877',
                ],
            ], 200),
            'https://api.yookassa.ru/v3/payments/yk_payment_998877' => Http::response([
                'id' => 'yk_payment_998877',
                'status' => 'succeeded',
            ], 200),
        ]);

        // 1. Инициация покупки
        $subscribeResponse = $this->actingAs($user)->post(route('billing.subscribe.yookassa'));
        $subscribeResponse->assertRedirect('https://yookassa.ru/checkout/payments/yk_payment_998877');

        $payment = Payment::where('user_id', $user->id)->first();
        $this->assertNotNull($payment);
        $this->assertEquals('yk_payment_998877', $payment->external_id);
        $this->assertEquals('pending', $payment->status);
        $this->assertEquals('yookassa', $payment->provider);

        // 2. Возврат из шлюза после успешной оплаты
        $returnResponse = $this->actingAs($user)->get(route('billing.return', $payment));
        $returnResponse->assertRedirect(route('billing.index'));

        $payment->refresh();
        $user->refresh();

        $this->assertEquals('succeeded', $payment->status);
        $this->assertNotNull($payment->paid_at);
        $this->assertTrue($user->hasPro());
        $initialProExpiresAt = $user->pro_expires_at;
        $this->assertNotNull($initialProExpiresAt);

        // 3. Вебхук от ЮKassa (идемпотентность: не должен продлевать подписку второй раз)
        $webhookResponse = $this->postJson(route('webhooks.yookassa'), [
            'type' => 'notification',
            'event' => 'payment.succeeded',
            'object' => [
                'id' => 'yk_payment_998877',
                'status' => 'succeeded',
            ],
        ]);

        $webhookResponse->assertOk();
        $user->refresh();

        // Дата истечения подписки осталась прежней (ровно 30 дней, а не 60)
        $this->assertEquals($initialProExpiresAt->timestamp, $user->pro_expires_at->timestamp);
    }

    public function test_pro_purchase_in_mock_mode(): void
    {
        Config::set('services.yookassa.mode', 'mock');
        Config::set('services.yookassa.secret_key', null);

        $user = User::factory()->create(['pro_expires_at' => null]);

        $response = $this->actingAs($user)->post(route('billing.subscribe.yookassa'));

        $payment = Payment::where('user_id', $user->id)->first();
        $this->assertNotNull($payment);
        $this->assertEquals('mock', $payment->provider);
        $response->assertRedirect(route('billing.mock_checkout', $payment));

        // Открытие страницы mock checkout
        $this->actingAs($user)->get(route('billing.mock_checkout', $payment))->assertOk();

        // Подтверждение оплаты
        $confirmResponse = $this->actingAs($user)->post(route('billing.mock_confirm', $payment), [
            'action' => 'pay',
        ]);

        $confirmResponse->assertRedirect(route('billing.index'));

        $payment->refresh();
        $user->refresh();

        $this->assertEquals('succeeded', $payment->status);
        $this->assertTrue($user->hasPro());
    }

    public function test_partner_monetization_verified_completions_and_milestones(): void
    {
        $author = User::factory()->create(['balance' => 0]);
        $respondent = User::factory()->create();

        $survey = Survey::create([
            'user_id' => $author->id,
            'title' => 'Тест монетизации 100 прохождений',
            'access_type' => 'public',
            'is_infinite' => true,
            'start_date' => Carbon::now()->subDays(2),
            'paid_milestones' => 0,
        ]);

        $question = Question::create([
            'survey_id' => $survey->id,
            'title' => 'Оцените качество',
            'type' => 'single_choice',
            'order' => 1,
            'is_required' => true,
        ]);
        $opt = QuestionOption::create(['question_id' => $question->id, 'option_text' => 'Хорошо']);

        // 1. Создаем 99 верифицированных прохождений (duration >= 5, user_id не null)
        $entries = [];
        for ($i = 0; $i < 99; $i++) {
            $entries[] = [
                'survey_id' => $survey->id,
                'user_id' => $respondent->id,
                'duration' => 15,
                'created_at' => now()->subMinutes(100 - $i),
                'updated_at' => now()->subMinutes(100 - $i),
            ];
        }
        SurveyEntry::insert($entries);

        // Добавляем неверифицированные: duration < 5 (прокликивание) и гостевые (user_id = null)
        SurveyEntry::create(['survey_id' => $survey->id, 'user_id' => $respondent->id, 'duration' => 2]);
        SurveyEntry::create(['survey_id' => $survey->id, 'user_id' => null, 'duration' => 30]);

        $monetization = app(MonetizationService::class);

        // Проверяем счетчик
        $this->assertEquals(99, $monetization->getVerifiedCompletionsCount($survey));

        $stats = $monetization->getSurveyMonetizationStats($survey);
        $this->assertEquals(99, $stats['verified_count']);
        $this->assertEquals(0, $stats['paid_milestones']);
        $this->assertEquals(99, $stats['current_step_count']);
        $this->assertEquals(1, $stats['remaining_to_next']);
        $this->assertEquals(49.50, $stats['pending_amount']);
        $this->assertEquals(0.00, (float) $author->refresh()->balance);

        // 2. Совершаем 100-е верифицированное прохождение от нового пользователя
        $respondent2 = User::factory()->create();

        $sessionKey = 'survey_start_' . $survey->id;
        $this->actingAs($respondent2)
            ->withSession([$sessionKey => now()->subSeconds(20)->toIso8601String()])
            ->post(route('surveys.store_answer', $survey), [
                'answers' => [
                    $question->id => (string) $opt->id,
                ],
            ]);

        $survey->refresh();
        $author->refresh();

        // 100-е прохождение начисляет ровно +50 ₽ и переводит milestone на 1
        $this->assertEquals(1, $survey->paid_milestones);
        $this->assertEquals(50.00, (float) $author->balance);

        $newStats = $monetization->getSurveyMonetizationStats($survey);
        $this->assertEquals(100, $newStats['verified_count']);
        $this->assertEquals(1, $newStats['paid_milestones']);
        $this->assertEquals(0, $newStats['current_step_count']);
        $this->assertEquals(0.00, $newStats['pending_amount']);
        $this->assertEquals(50.00, $newStats['credited_amount']);

        $this->assertDatabaseHas('balance_transactions', [
            'user_id' => $author->id,
            'survey_id' => $survey->id,
            'type' => 'milestone_reward',
            'amount' => 50.00,
        ]);
    }

    public function test_purchase_pro_from_partner_balance(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['balance' => 300.00, 'pro_expires_at' => null])->save();

        // Покупка Pro с баланса (цена 299 ₽)
        $response = $this->actingAs($user)->post(route('billing.subscribe.balance'));
        $response->assertRedirect(route('billing.index'));
        $response->assertSessionHas('success');

        $user->refresh();

        $this->assertEquals(1.00, (float) $user->balance);
        $this->assertTrue($user->hasPro());

        $this->assertDatabaseHas('balance_transactions', [
            'user_id' => $user->id,
            'type' => 'pro_purchase',
            'amount' => -299.00,
        ]);

        $this->assertDatabaseHas('payments', [
            'user_id' => $user->id,
            'provider' => 'balance',
            'status' => 'succeeded',
            'amount' => 299.00,
        ]);

        // Попытка купить снова при балансе 1.00 -> ошибка
        $failResponse = $this->actingAs($user)->post(route('billing.subscribe.balance'));
        $failResponse->assertSessionHasErrors(['balance']);
    }

    public function test_payout_request_flow_reserve_refund_and_approve(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['balance' => 100.00])->save();

        $admin = User::factory()->create(['is_admin' => true]);

        // 1. Запрос на вывод 50 ₽
        $payoutResponse = $this->actingAs($user)->post(route('billing.payout.store'), [
            'amount' => 50.00,
            'method' => 'sbp',
            'requisites' => '+79991234567',
        ]);
        $payoutResponse->assertRedirect(route('billing.index'));

        $user->refresh();
        $this->assertEquals(50.00, (float) $user->balance);

        $payout = PayoutRequest::where('user_id', $user->id)->first();
        $this->assertNotNull($payout);
        $this->assertEquals('pending', $payout->status);
        $this->assertEquals(50.00, (float) $payout->amount);

        $this->assertDatabaseHas('balance_transactions', [
            'user_id' => $user->id,
            'type' => 'payout_reserve',
            'amount' => -50.00,
        ]);

        // 2. Админ отклоняет заявку -> средства возвращаются
        $rejectResponse = $this->actingAs($admin)->post(route('admin.payout.reject', $payout), [
            'admin_comment' => 'Неверный номер телефона',
        ]);
        $rejectResponse->assertRedirect();

        $payout->refresh();
        $user->refresh();

        $this->assertEquals('rejected', $payout->status);
        $this->assertEquals('Неверный номер телефона', $payout->admin_comment);
        $this->assertEquals(100.00, (float) $user->balance);

        $this->assertDatabaseHas('balance_transactions', [
            'user_id' => $user->id,
            'type' => 'payout_refund',
            'amount' => 50.00,
        ]);

        // 3. Пользователь создает новую заявку на 50 ₽
        $this->actingAs($user)->post(route('billing.payout.store'), [
            'amount' => 50.00,
            'method' => 'card',
            'requisites' => '2200123456789012',
        ]);
        $user->refresh();
        $this->assertEquals(50.00, (float) $user->balance);

        $newPayout = PayoutRequest::where('user_id', $user->id)->where('status', 'pending')->first();
        $this->assertNotNull($newPayout);

        // 4. Админ одобряет заявку
        $approveResponse = $this->actingAs($admin)->post(route('admin.payout.approve', $newPayout), [
            'admin_comment' => 'Выплачено успешно',
        ]);
        $approveResponse->assertRedirect();

        $newPayout->refresh();
        $user->refresh();

        $this->assertEquals('approved', $newPayout->status);
        $this->assertEquals(50.00, (float) $user->balance);
    }

    public function test_user_account_deletion_with_payments_and_transactions_succeeds_without_fk_error(): void
    {
        $user = User::factory()->create(['password' => bcrypt('password123')]);

        Payment::create([
            'user_id' => $user->id,
            'provider' => 'mock',
            'amount' => 299.00,
            'status' => 'succeeded',
            'plan_days' => 30,
        ]);

        PayoutRequest::create([
            'user_id' => $user->id,
            'amount' => 50.00,
            'method' => 'card',
            'requisites' => '1234567812345678',
            'status' => 'pending',
        ]);

        BalanceTransaction::create([
            'user_id' => $user->id,
            'type' => 'milestone_reward',
            'amount' => 50.00,
            'description' => 'Тест транзакция',
        ]);

        $deleteResponse = $this->actingAs($user)->delete('/profile', [
            'password' => 'password123',
        ]);

        $deleteResponse->assertSessionHasNoErrors();
        $deleteResponse->assertRedirect('/');

        $this->assertNull(User::find($user->id));
        $this->assertDatabaseHas('payments', ['user_id' => null]);
        $this->assertDatabaseMissing('payout_requests', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('balance_transactions', ['user_id' => $user->id]);
    }

    public function test_cancel_pending_payment_and_webhook_ignores_mock_or_unconfigured_live(): void
    {
        $user = User::factory()->create(['pro_expires_at' => null]);

        $payment = Payment::create([
            'user_id' => $user->id,
            'provider' => 'mock',
            'amount' => 299.00,
            'status' => 'pending',
            'plan_days' => 30,
            'external_id' => 'mock_12345',
        ]);

        // Отмена платежа
        $cancelResponse = $this->actingAs($user)->post(route('billing.payment.cancel', $payment));
        $cancelResponse->assertRedirect(route('billing.index'));
        $cancelResponse->assertSessionHas('warning', 'Незавершенный платеж отменен.');

        $payment->refresh();
        $this->assertEquals('canceled', $payment->status);

        // Повторная отмена уже отмененного платежа
        $secondCancel = $this->actingAs($user)->post(route('billing.payment.cancel', $payment));
        $secondCancel->assertRedirect(route('billing.index'));
        $secondCancel->assertSessionHas('warning', 'Этот платеж уже нельзя отменить.');

        // Вебхук на mock-платеж без настроенного live
        Config::set('services.yookassa.secret_key', null);

        $pendingMock = Payment::create([
            'user_id' => $user->id,
            'provider' => 'mock',
            'amount' => 299.00,
            'status' => 'pending',
            'plan_days' => 30,
            'external_id' => 'mock_ext_999',
        ]);

        $webhookResponse = $this->postJson(route('webhooks.yookassa'), [
            'type' => 'notification',
            'event' => 'payment.succeeded',
            'object' => [
                'id' => 'mock_ext_999',
                'status' => 'succeeded',
            ],
        ]);

        $webhookResponse->assertOk();
        $webhookResponse->assertJson(['ok' => true, 'ignored' => true]);

        $pendingMock->refresh();
        $user->refresh();
        $this->assertEquals('pending', $pendingMock->status);
        $this->assertFalse($user->hasPro());
    }

    public function test_mock_checkout_and_confirm_blocks_non_pending_payments(): void
    {
        $user = User::factory()->create(['pro_expires_at' => null]);

        $payment = Payment::create([
            'user_id' => $user->id,
            'provider' => 'mock',
            'amount' => 299.00,
            'status' => 'succeeded',
            'plan_days' => 30,
            'paid_at' => now(),
        ]);

        $checkoutResponse = $this->actingAs($user)->get(route('billing.mock_checkout', $payment));
        $checkoutResponse->assertRedirect(route('billing.index'));
        $checkoutResponse->assertSessionHas('warning', 'Этот платеж уже завершен или отменен.');

        $confirmResponse = $this->actingAs($user)->post(route('billing.mock_confirm', $payment), ['action' => 'pay']);
        $confirmResponse->assertRedirect(route('billing.index'));
        $confirmResponse->assertSessionHas('warning', 'Этот платеж уже завершен или отменен.');
    }

    public function test_ai_report_status_endpoint_forbidden_for_free_author(): void
    {
        $freeAuthor = User::factory()->create(['pro_expires_at' => null]);
        $survey = Survey::create([
            'user_id' => $freeAuthor->id,
            'title' => 'Survey Free Status',
            'access_type' => 'public',
            'is_infinite' => true,
            'start_date' => Carbon::now()->subHour(),
        ]);

        $this->actingAs($freeAuthor)
            ->getJson(route('surveys.ai-report.status', $survey))
            ->assertStatus(403);

        $freeAuthor->forceFill(['pro_expires_at' => now()->addDays(30)])->save();

        $this->actingAs($freeAuthor)
            ->getJson(route('surveys.ai-report.status', $survey))
            ->assertOk()
            ->assertJsonStructure(['status', 'report', 'error']);
    }

    public function test_survey_stats_service_new_pro_metrics_and_branch_funnel(): void
    {
        $author = User::factory()->create(['pro_expires_at' => now()->addDays(30)]);
        $respondent = User::factory()->create();

        $tz = config('app.timezone');
        $baseDay = Carbon::now($tz)->subDay()->startOfDay();

        // 1. Линейный опрос с разной длительностью прохождения (все 6 корзин) и разным временем суток
        $survey = Survey::create([
            'user_id' => $author->id,
            'title' => 'Linear Survey Stats',
            'survey_type' => 'linear',
            'access_type' => 'public',
            'is_infinite' => true,
            'start_date' => Carbon::now()->subDays(2),
        ]);

        // <30s (10s, ночь 02:00), 30-60s (45s, утро 09:00), 1-3m (100s, день 13:00), 3-5m (200s, день 15:00), 5-10m (420s, вечер 20:00), >10m (720s, день 14:00)
        SurveyEntry::create(['survey_id' => $survey->id, 'user_id' => $respondent->id, 'duration' => 10, 'created_at' => $baseDay->copy()->setTime(2, 0)]);
        SurveyEntry::create(['survey_id' => $survey->id, 'user_id' => null, 'duration' => 45, 'created_at' => $baseDay->copy()->setTime(9, 0)]);
        SurveyEntry::create(['survey_id' => $survey->id, 'user_id' => null, 'duration' => 100, 'created_at' => $baseDay->copy()->setTime(13, 0)]);
        SurveyEntry::create(['survey_id' => $survey->id, 'user_id' => $respondent->id, 'duration' => 200, 'created_at' => $baseDay->copy()->setTime(15, 0)]);
        SurveyEntry::create(['survey_id' => $survey->id, 'user_id' => $respondent->id, 'duration' => 420, 'created_at' => $baseDay->copy()->setTime(20, 0)]);
        SurveyEntry::create(['survey_id' => $survey->id, 'user_id' => null, 'duration' => 720, 'created_at' => $baseDay->copy()->setTime(14, 0)]);

        $statsService = app(SurveyStatsService::class);
        $analytics = $statsService->buildSurveyAnalytics($survey);

        $this->assertEquals(6, $analytics['total_entries']);
        $this->assertEquals(3, $analytics['authorized_entries']);
        $this->assertEquals(3, $analytics['guest_entries']);
        $this->assertEquals(50.0, $analytics['authorized_percent']);
        $this->assertEquals(3, $analytics['verified_entries']);

        $this->assertEquals('00:10', $analytics['min_time']);
        $this->assertEquals('12:00', $analytics['max_time']);
        $this->assertEquals('02:30', $analytics['median_time']);
        $this->assertEquals(
            ['До 30 сек', '30–60 сек', '1–3 мин', '3–5 мин', '5–10 мин', 'Более 10 мин'],
            $analytics['duration_buckets_labels']
        );
        $this->assertEquals([1, 1, 1, 1, 1, 1], $analytics['duration_buckets_data']);
        $this->assertEquals(
            ['Ночь (00–06)', 'Утро (06–12)', 'День (12–18)', 'Вечер (18–24)'],
            $analytics['time_of_day_labels']
        );
        $this->assertEquals([1, 1, 3, 1], $analytics['time_of_day_data']);
        $this->assertEquals('День (12–18)', $analytics['peak_time_of_day']);
        $this->assertEmpty($analytics['branch_funnel']);

        // 2. Ветвящийся опрос для проверки branch_funnel
        $branched = Survey::create([
            'user_id' => $author->id,
            'title' => 'Branched Survey Funnel',
            'survey_type' => 'branched',
            'access_type' => 'public',
            'is_infinite' => true,
            'start_date' => Carbon::now()->subDays(2),
        ]);

        $q1 = Question::create(['survey_id' => $branched->id, 'title' => 'Вопрос 1', 'type' => 'single_choice', 'order' => 1]);
        $q2 = Question::create(['survey_id' => $branched->id, 'title' => 'Вопрос 2', 'type' => 'single_choice', 'order' => 2]);
        $q3 = Question::create(['survey_id' => $branched->id, 'title' => 'Вопрос 3', 'type' => 'text_input', 'order' => 3]);

        // Entry A ответил на q1, q2
        $entryA = SurveyEntry::create(['survey_id' => $branched->id, 'user_id' => $respondent->id, 'duration' => 40]);
        QuestionAnswer::create(['survey_entry_id' => $entryA->id, 'question_id' => $q1->id, 'value' => 'ans1']);
        QuestionAnswer::create(['survey_entry_id' => $entryA->id, 'question_id' => $q2->id, 'value' => 'ans2']);

        // Entry B ответил на q1, q3
        $entryB = SurveyEntry::create(['survey_id' => $branched->id, 'user_id' => null, 'duration' => 50]);
        QuestionAnswer::create(['survey_entry_id' => $entryB->id, 'question_id' => $q1->id, 'value' => 'ans1']);
        QuestionAnswer::create(['survey_entry_id' => $entryB->id, 'question_id' => $q3->id, 'value' => 'ans3']);

        $branchedAnalytics = $statsService->buildSurveyAnalytics($branched);
        $funnel = $branchedAnalytics['branch_funnel'];

        $this->assertCount(3, $funnel);
        $this->assertEquals(1, $funnel[0]['number']);
        $this->assertEquals('Вопрос 1', $funnel[0]['title']);
        $this->assertEquals(2, $funnel[0]['reached_count']);
        $this->assertEquals(100.0, $funnel[0]['reached_percent']);

        $this->assertEquals(2, $funnel[1]['number']);
        $this->assertEquals('Вопрос 2', $funnel[1]['title']);
        $this->assertEquals(1, $funnel[1]['reached_count']);
        $this->assertEquals(50.0, $funnel[1]['reached_percent']);

        $this->assertEquals(3, $funnel[2]['number']);
        $this->assertEquals('Вопрос 3', $funnel[2]['title']);
        $this->assertEquals(1, $funnel[2]['reached_count']);
        $this->assertEquals(50.0, $funnel[2]['reached_percent']);
    }
}
