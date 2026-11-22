<?php

namespace Tests\Feature;

use App\Jobs\GenerateSurveyAiReportJob;
use App\Models\Question;
use App\Models\QuestionAnswer;
use App\Models\QuestionOption;
use App\Models\Survey;
use App\Models\SurveyEntry;
use App\Models\User;
use App\Services\SurveyStatsService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class SurveyWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_option_id_preserved_on_edit_and_new_option_added(): void
    {
        $creator = User::factory()->create();
        $respondent = User::factory()->create();

        // 1. Create survey with options
        $this->actingAs($creator)->post(route('surveys.store'), [
            'title' => 'Test Survey',
            'access_type' => 'public',
            'start_date' => Carbon::now()->format('Y-m-d\TH:i'),
            'is_infinite' => 1,
            'questions' => [
                'new_1' => [
                    'title' => 'Choice Question',
                    'type' => 'single_choice',
                    'options' => [
                        'opt_1' => ['text' => 'Option A'],
                        'opt_2' => ['text' => 'Option B'],
                    ],
                ],
            ],
        ])->assertRedirect(route('surveys.index', ['my' => 1]));

        $survey = Survey::first();
        $this->assertNotNull($survey);
        $question = $survey->questions()->first();
        $this->assertNotNull($question);
        $optionA = $question->options()->where('option_text', 'Option A')->first();
        $optionB = $question->options()->where('option_text', 'Option B')->first();

        $originalOptionAId = $optionA->id;
        $originalOptionBId = $optionB->id;

        // 2. Respondent answers Option A
        $this->actingAs($respondent)->post(route('surveys.store_answer', $survey), [
            'answers' => [
                $question->id => (string) $originalOptionAId,
            ],
        ]);

        $this->assertDatabaseHas('survey_entries', [
            'survey_id' => $survey->id,
            'user_id' => $respondent->id,
        ]);

        // 3. Edit option text and add new option C
        $this->actingAs($creator)->put(route('surveys.update', $survey), [
            'title' => 'Test Survey Updated',
            'access_type' => 'public',
            'start_date' => Carbon::now()->format('Y-m-d\TH:i'),
            'is_infinite' => 1,
            'questions' => [
                $question->id => [
                    'id' => $question->id,
                    'title' => 'Choice Question',
                    'type' => 'single_choice',
                    'options' => [
                        1 => [
                            'id' => $originalOptionAId,
                            'text' => 'Option A Updated',
                        ],
                        2 => [
                            'id' => $originalOptionBId,
                            'text' => 'Option B',
                        ],
                        'new_3' => [
                            'text' => 'Option C New',
                        ],
                    ],
                ],
            ],
        ])->assertRedirect(route('surveys.index', ['my' => 1]));

        $question->refresh();
        $this->assertEquals(3, $question->options()->count());

        $updatedOptionA = $question->options()->where('id', $originalOptionAId)->first();
        $this->assertNotNull($updatedOptionA);
        $this->assertEquals('Option A Updated', $updatedOptionA->option_text);

        $statsService = app(SurveyStatsService::class);
        $chartsData = $statsService->buildChartsData($survey);

        $this->assertArrayHasKey($question->id, $chartsData);
        $this->assertContains('Option A Updated', $chartsData[$question->id]['labels']);
        $this->assertNotContains((string) $originalOptionAId, $chartsData[$question->id]['labels']);

        // Check counts
        $aIndex = array_search('Option A Updated', $chartsData[$question->id]['labels']);
        $this->assertEquals(1, $chartsData[$question->id]['data'][$aIndex]);
    }

    public function test_deleting_option_converts_old_answers_to_option_text(): void
    {
        $creator = User::factory()->create();
        $respondent = User::factory()->create();

        $survey = Survey::create([
            'user_id' => $creator->id,
            'title' => 'Deletion Survey',
            'access_type' => 'public',
            'is_infinite' => true,
            'start_date' => Carbon::now()->subHour(),
        ]);

        $question = Question::create([
            'survey_id' => $survey->id,
            'title' => 'What to remove?',
            'type' => 'single_choice',
            'order' => 1,
        ]);

        $optKeep = QuestionOption::create(['question_id' => $question->id, 'option_text' => 'Keep Me']);
        $optDelete = QuestionOption::create(['question_id' => $question->id, 'option_text' => 'Delete Me']);

        $entry = SurveyEntry::create([
            'survey_id' => $survey->id,
            'user_id' => $respondent->id,
            'duration' => 10,
        ]);

        $answer = QuestionAnswer::create([
            'survey_entry_id' => $entry->id,
            'question_id' => $question->id,
            'value' => (string) $optDelete->id,
        ]);

        // Edit survey removing optDelete
        $this->actingAs($creator)->put(route('surveys.update', $survey), [
            'title' => 'Deletion Survey',
            'access_type' => 'public',
            'start_date' => Carbon::now()->format('Y-m-d\TH:i'),
            'is_infinite' => 1,
            'questions' => [
                $question->id => [
                    'id' => $question->id,
                    'title' => 'What to remove?',
                    'type' => 'single_choice',
                    'options' => [
                        1 => [
                            'id' => $optKeep->id,
                            'text' => 'Keep Me',
                        ],
                    ],
                ],
            ],
        ])->assertRedirect(route('surveys.index', ['my' => 1]));

        $answer->refresh();
        $this->assertEquals('Delete Me', $answer->value);

        $statsService = app(SurveyStatsService::class);
        $chartsData = $statsService->buildChartsData($survey);

        $this->assertArrayHasKey($question->id, $chartsData);
        $this->assertContains('Delete Me', $chartsData[$question->id]['labels']);
        $this->assertNotContains((string) $optDelete->id, $chartsData[$question->id]['labels']);
    }

    public function test_user_deletion_nullifies_entries_without_foreign_key_error(): void
    {
        $creator = User::factory()->create();
        $respondent = User::factory()->create();

        $survey = Survey::create([
            'user_id' => $creator->id,
            'title' => 'FK Survey',
            'access_type' => 'public',
            'is_infinite' => true,
            'start_date' => Carbon::now()->subHour(),
        ]);

        $entry = SurveyEntry::create([
            'survey_id' => $survey->id,
            'user_id' => $respondent->id,
            'duration' => 25,
        ]);

        $response = $this->actingAs($respondent)->delete('/profile', [
            'password' => 'password',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect('/');

        $this->assertNull(User::find($respondent->id));
        $entry->refresh();
        $this->assertNull($entry->user_id);
    }

    public function test_guest_access_to_results(): void
    {
        $creator = User::factory()->create();

        $publicSurvey = Survey::create([
            'user_id' => $creator->id,
            'title' => 'Public Results Survey',
            'access_type' => 'public',
            'is_infinite' => true,
            'is_blocked' => false,
            'start_date' => Carbon::now()->subHour(),
        ]);

        $linkSurvey = Survey::create([
            'user_id' => $creator->id,
            'title' => 'Link Survey',
            'access_type' => 'link',
            'is_infinite' => true,
            'is_blocked' => false,
            'start_date' => Carbon::now()->subHour(),
        ]);

        $blockedSurvey = Survey::create([
            'user_id' => $creator->id,
            'title' => 'Blocked Survey',
            'access_type' => 'public',
            'is_infinite' => true,
            'is_blocked' => true,
            'start_date' => Carbon::now()->subHour(),
        ]);

        // Guest accesses public survey results -> 200 OK
        $this->get(route('surveys.results', $publicSurvey))->assertOk();

        // Guest accesses link survey results -> 403 Forbidden
        $this->get(route('surveys.results', $linkSurvey))->assertForbidden();

        // Guest accesses blocked survey results -> 403 Forbidden
        $this->get(route('surveys.results', $blockedSurvey))->assertForbidden();
    }

    public function test_ai_report_generation_immediately_sets_pending_status(): void
    {
        Queue::fake();

        $creator = User::factory()->create();

        $survey = Survey::create([
            'user_id' => $creator->id,
            'title' => 'AI Report Survey',
            'access_type' => 'public',
            'is_infinite' => true,
            'start_date' => Carbon::now()->subHour(),
            'ai_report_status' => 'idle',
        ]);

        $response = $this->actingAs($creator)->postJson(route('surveys.ai-report.generate', $survey));

        $response->assertOk();
        $response->assertJson([
            'status' => 'pending',
        ]);

        $survey->refresh();
        $this->assertEquals('pending', $survey->ai_report_status);
        $this->assertNull($survey->ai_report_error);

        Queue::assertPushed(GenerateSurveyAiReportJob::class, function ($job) use ($survey) {
            return $job->survey->id === $survey->id;
        });
    }

    public function test_gigachat_integration_generates_report_and_strips_html_injection(): void
    {
        Config::set('services.gigachat.auth_key', 'test-base64-auth-key');
        Cache::flush();

        Http::fake([
            '*/oauth' => Http::response([
                'access_token' => 'mocked-gigachat-token',
                'expires_at' => (time() + 3600) * 1000,
            ], 200),
            '*/chat/completions' => Http::response([
                'choices' => [
                    [
                        'message' => [
                            'content' => "# Экспертный отчет\n\n**Результаты отличные!**\n<script>alert('xss')</script>\n- Пункт 1\n- Пункт 2",
                        ],
                    ],
                ],
            ], 200),
        ]);

        $creator = User::factory()->create();
        $survey = Survey::create([
            'user_id' => $creator->id,
            'title' => 'GigaChat Report Survey',
            'access_type' => 'public',
            'is_infinite' => true,
            'start_date' => Carbon::now()->subHour(),
            'ai_report_status' => 'idle',
        ]);

        $response = $this->actingAs($creator)->postJson(route('surveys.ai-report.generate', $survey));

        $response->assertOk();
        $response->assertJson([
            'status' => 'completed',
        ]);

        $survey->refresh();
        $this->assertEquals('completed', $survey->ai_report_status);
        $this->assertNull($survey->ai_report_error);
        $this->assertNotNull($survey->ai_report);
        $this->assertStringContainsString('<h1>Экспертный отчет</h1>', $survey->ai_report);
        $this->assertStringNotContainsString('<script>', $survey->ai_report);
        $this->assertEquals('mocked-gigachat-token', Cache::get('gigachat_access_token'));
    }

    public function test_gigachat_without_auth_key_fails_cleanly_without_hanging(): void
    {
        Config::set('services.gigachat.auth_key', null);
        Cache::flush();

        $creator = User::factory()->create();
        $survey = Survey::create([
            'user_id' => $creator->id,
            'title' => 'Missing Key Survey',
            'access_type' => 'public',
            'is_infinite' => true,
            'start_date' => Carbon::now()->subHour(),
            'ai_report_status' => 'idle',
        ]);

        $response = $this->actingAs($creator)->postJson(route('surveys.ai-report.generate', $survey));

        $response->assertOk();
        $response->assertJson([
            'status' => 'failed',
        ]);

        $survey->refresh();
        $this->assertEquals('failed', $survey->ai_report_status);
        $this->assertStringContainsString('GIGACHAT_AUTH_KEY', $survey->ai_report_error);
    }

    public function test_creator_and_admin_preview_mode(): void
    {
        $creator = User::factory()->create();
        $admin = User::factory()->create(['is_admin' => true]);

        $survey = Survey::create([
            'user_id' => $creator->id,
            'title' => 'Preview Test Survey',
            'access_type' => 'public',
            'is_infinite' => true,
            'views' => 0,
            'start_date' => Carbon::now()->subHour(),
        ]);

        $question = Question::create([
            'survey_id' => $survey->id,
            'title' => 'Sample Question',
            'type' => 'single_choice',
            'order' => 1,
        ]);
        QuestionOption::create(['question_id' => $question->id, 'option_text' => 'Option 1']);

        // 1. Creator opens GET /surveys/{survey} -> 200 OK, sees preview text, no submit button, views = 0
        $creatorResponse = $this->actingAs($creator)->get(route('surveys.show', $survey));
        $creatorResponse->assertOk();
        $creatorResponse->assertSee('Режим предпросмотра');
        $creatorResponse->assertDontSee('Завершить и отправить ответы');

        $survey->refresh();
        $this->assertEquals(0, $survey->views);

        // 2. Creator attempts to submit answers -> 403 Forbidden
        $this->actingAs($creator)->post(route('surveys.store_answer', $survey), [
            'answers' => [$question->id => '1'],
        ])->assertForbidden();

        // 3. Admin opens blocked survey with preview=1 -> 200 OK, preview text, views not incremented
        $survey->update(['is_blocked' => true]);

        $adminResponse = $this->actingAs($admin)->get(route('surveys.show', ['survey' => $survey, 'preview' => 1]));
        $adminResponse->assertOk();
        $adminResponse->assertSee('Режим предпросмотра');

        $survey->refresh();
        $this->assertEquals(0, $survey->views);

        // 4. Submitting with preview=1 -> 403 Forbidden
        $this->actingAs($admin)->post(route('surveys.store_answer', ['survey' => $survey, 'preview' => 1]), [
            'answers' => [$question->id => '1'],
        ])->assertForbidden();
    }

    public function test_guest_protection_against_repeat_completion(): void
    {
        $creator = User::factory()->create();

        $survey = Survey::create([
            'user_id' => $creator->id,
            'title' => 'Guest Protection Survey',
            'access_type' => 'public',
            'is_infinite' => true,
            'start_date' => Carbon::now()->subHour(),
        ]);

        $question = Question::create([
            'survey_id' => $survey->id,
            'title' => 'Guest Question',
            'type' => 'single_choice',
            'order' => 1,
        ]);
        $option = QuestionOption::create(['question_id' => $question->id, 'option_text' => 'Guest Option']);

        // Guest passes survey
        $postResponse = $this->post(route('surveys.store_answer', $survey), [
            'answers' => [$question->id => (string) $option->id],
        ]);

        $postResponse->assertRedirect(route('surveys.index'));
        $cookieKey = 'survey_completed_' . md5($survey->id . '_' . $survey->created_at->timestamp);
        $postResponse->assertCookie($cookieKey, '1');
        $postResponse->assertCookie('completed_surveys');

        // Repeated GET with cookies -> 403 Forbidden
        $repeatGet = $this->withCookies([
            $cookieKey => '1',
            'completed_surveys' => json_encode([$survey->id]),
        ])->get(route('surveys.show', $survey));
        $repeatGet->assertForbidden();

        // Repeated POST with cookies -> 403 Forbidden
        $repeatPost = $this->withCookies([
            $cookieKey => '1',
            'completed_surveys' => json_encode([$survey->id]),
        ])->post(route('surveys.store_answer', $survey), [
            'answers' => [$question->id => (string) $option->id],
        ]);
        $repeatPost->assertForbidden();
    }

    public function test_profile_privacy_hides_link_surveys_from_others(): void
    {
        $creator = User::factory()->create();
        $otherUser = User::factory()->create();

        $publicSurvey = Survey::create([
            'user_id' => $creator->id,
            'title' => 'Public Profile Survey',
            'access_type' => 'public',
            'is_infinite' => true,
            'start_date' => Carbon::now()->subHour(),
        ]);

        $linkSurvey = Survey::create([
            'user_id' => $creator->id,
            'title' => 'Secret Link Survey',
            'access_type' => 'link',
            'is_infinite' => true,
            'start_date' => Carbon::now()->subHour(),
        ]);

        // 1. Another logged in user visits profile
        $responseOther = $this->actingAs($otherUser)->get(route('user.profile', $creator));
        $responseOther->assertOk();
        $responseOther->assertSee('Public Profile Survey');
        $responseOther->assertDontSee('Secret Link Survey');

        // 2. Guest visits profile
        $responseGuest = $this->get(route('user.profile', $creator));
        $responseGuest->assertOk();
        $responseGuest->assertSee('Public Profile Survey');
        $responseGuest->assertDontSee('Secret Link Survey');

        // 3. Owner visits own profile
        $responseOwner = $this->actingAs($creator)->get(route('user.profile', $creator));
        $responseOwner->assertOk();
        $responseOwner->assertSee('Public Profile Survey');
        $responseOwner->assertSee('Secret Link Survey');
    }
}
