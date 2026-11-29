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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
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
        $creator->pro_expires_at = now()->addMonth();
        $creator->save();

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
        $creator->pro_expires_at = now()->addMonth();
        $creator->save();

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

        Http::assertSent(function ($request) {
            if (!str_contains($request->url(), '/chat/completions')) {
                return false;
            }
            $data = $request->data();
            return isset($data['max_tokens']) && (int) $data['max_tokens'] === (int) config('services.gigachat.max_tokens', 3500);
        });
    }

    public function test_gigachat_without_auth_key_fails_cleanly_without_hanging(): void
    {
        Config::set('services.gigachat.auth_key', null);
        Cache::flush();

        $creator = User::factory()->create();
        $creator->pro_expires_at = now()->addMonth();
        $creator->save();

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

    public function test_branched_survey_creation_and_edit_resolves_targets_and_blocks_backward_jumps(): void
    {
        $creator = User::factory()->create();

        // 1. Create branched survey with forward transitions
        $response = $this->actingAs($creator)->post(route('surveys.store'), [
            'title' => 'Branched Flow Survey',
            'survey_type' => 'branched',
            'access_type' => 'public',
            'is_infinite' => 1,
            'start_date' => Carbon::now()->format('Y-m-d\TH:i'),
            'questions' => [
                'new_1' => [
                    'title' => 'Question 1',
                    'type' => 'single_choice',
                    'options' => [
                        'opt_1' => ['text' => 'Go to Q2', 'next_target' => 'new_2'],
                        'opt_2' => ['text' => 'Go to Q3', 'next_target' => 'new_3'],
                    ],
                ],
                'new_2' => [
                    'title' => 'Question 2',
                    'type' => 'text_input',
                    'next_target' => 'new_3',
                ],
                'new_3' => [
                    'title' => 'Question 3',
                    'type' => 'text_input',
                    'next_target' => 'end',
                ],
            ],
        ]);

        $response->assertRedirect(route('surveys.index', ['my' => 1]));

        $survey = Survey::where('title', 'Branched Flow Survey')->first();
        $this->assertNotNull($survey);
        $this->assertEquals('branched', $survey->survey_type);
        $this->assertTrue($survey->isBranched());

        $questions = $survey->questions()->orderBy('order')->get();
        $this->assertCount(3, $questions);
        $q1 = $questions[0];
        $q2 = $questions[1];
        $q3 = $questions[2];

        $opt1 = $q1->options()->where('option_text', 'Go to Q2')->first();
        $opt2 = $q1->options()->where('option_text', 'Go to Q3')->first();
        $this->assertEquals($q2->id, $opt1->next_question_id);
        $this->assertFalse($opt1->ends_survey);
        $this->assertEquals($q3->id, $opt2->next_question_id);
        $this->assertFalse($opt2->ends_survey);

        $this->assertEquals($q3->id, $q2->next_question_id);
        $this->assertFalse($q2->ends_survey);

        $this->assertNull($q3->next_question_id);
        $this->assertTrue($q3->ends_survey);

        // 2. Attempt to update with a backward jump: Q3 pointing back to Q1
        // The backend DAG enforcement ensures forward-only transitions, so backward jump is ignored/nullified
        $this->actingAs($creator)->put(route('surveys.update', $survey), [
            'title' => 'Branched Flow Survey',
            'survey_type' => 'branched',
            'access_type' => 'public',
            'is_infinite' => 1,
            'start_date' => Carbon::now()->format('Y-m-d\TH:i'),
            'questions' => [
                $q1->id => [
                    'id' => $q1->id,
                    'title' => 'Question 1',
                    'type' => 'single_choice',
                    'options' => [
                        1 => ['id' => $opt1->id, 'text' => 'Go to Q2', 'next_target' => (string) $q2->id],
                    ],
                ],
                $q2->id => [
                    'id' => $q2->id,
                    'title' => 'Question 2',
                    'type' => 'text_input',
                    'next_target' => (string) $q3->id,
                ],
                $q3->id => [
                    'id' => $q3->id,
                    'title' => 'Question 3',
                    'type' => 'text_input',
                    'next_target' => (string) $q1->id, // Backward jump!
                ],
            ],
        ])->assertRedirect(route('surveys.index', ['my' => 1]));

        $q3->refresh();
        $this->assertNull($q3->next_question_id, 'Backward transition must be blocked and reset to null');
    }

    public function test_branched_survey_submission_validates_and_saves_only_visited_branch(): void
    {
        $creator = User::factory()->create();
        $respondent = User::factory()->create();

        $survey = Survey::create([
            'user_id' => $creator->id,
            'title' => 'Branch Validation Survey',
            'survey_type' => 'branched',
            'access_type' => 'public',
            'is_infinite' => true,
            'start_date' => Carbon::now()->subMinute(),
        ]);

        $q1 = Question::create([
            'survey_id' => $survey->id,
            'title' => 'Q1 Branch Selector',
            'type' => 'single_choice',
            'order' => 1,
            'is_required' => true,
        ]);
        $q2 = Question::create([
            'survey_id' => $survey->id,
            'title' => 'Q2 Branch A (Required)',
            'type' => 'text_input',
            'order' => 2,
            'is_required' => true,
        ]);
        $q3 = Question::create([
            'survey_id' => $survey->id,
            'title' => 'Q3 Branch B (Required)',
            'type' => 'text_input',
            'order' => 3,
            'is_required' => true,
        ]);
        $q4 = Question::create([
            'survey_id' => $survey->id,
            'title' => 'Q4 Shared Conclusion',
            'type' => 'text_input',
            'order' => 4,
            'is_required' => false,
            'ends_survey' => true,
        ]);

        $optA = QuestionOption::create([
            'question_id' => $q1->id,
            'option_text' => 'Option A',
            'next_question_id' => $q2->id,
        ]);
        $optB = QuestionOption::create([
            'question_id' => $q1->id,
            'option_text' => 'Option B',
            'next_question_id' => $q3->id,
        ]);

        $q2->update(['next_question_id' => $q4->id]);
        $q3->update(['next_question_id' => $q4->id]);

        // Respondent chooses Option A -> Q2 -> Q4.
        // Q3 is NOT answered, yet Q3 is marked required.
        // Submission MUST succeed because Q3 is not in the active path!
        $response = $this->actingAs($respondent)->post(route('surveys.store_answer', $survey), [
            'answers' => [
                $q1->id => (string) $optA->id,
                $q2->id => 'Valid answer for Branch A',
                // $q3->id is omitted completely
                $q4->id => 'Final note',
            ],
            'time_spent' => 45,
        ]);

        $entry = SurveyEntry::where('survey_id', $survey->id)->where('user_id', $respondent->id)->first();
        $this->assertNotNull($entry);
        $response->assertRedirect(route('surveys.entry', $entry));

        $savedAnswers = QuestionAnswer::where('survey_entry_id', $entry->id)->get();
        $this->assertCount(3, $savedAnswers);

        $savedQuestionIds = $savedAnswers->pluck('question_id')->all();
        $this->assertContains($q1->id, $savedQuestionIds);
        $this->assertContains($q2->id, $savedQuestionIds);
        $this->assertContains($q4->id, $savedQuestionIds);
        $this->assertNotContains($q3->id, $savedQuestionIds);
    }

    public function test_branched_survey_early_exit_via_option_ends_survey(): void
    {
        $creator = User::factory()->create();
        $respondent = User::factory()->create();

        $survey = Survey::create([
            'user_id' => $creator->id,
            'title' => 'Early Exit Branched Survey',
            'survey_type' => 'branched',
            'access_type' => 'public',
            'is_infinite' => true,
            'start_date' => Carbon::now()->subMinute(),
        ]);

        $q1 = Question::create([
            'survey_id' => $survey->id,
            'title' => 'Are you interested?',
            'type' => 'single_choice',
            'order' => 1,
            'is_required' => true,
        ]);

        $q2 = Question::create([
            'survey_id' => $survey->id,
            'title' => 'Tell us why in detail (Required)',
            'type' => 'text_input',
            'order' => 2,
            'is_required' => true,
            'ends_survey' => true,
        ]);

        $optYes = QuestionOption::create([
            'question_id' => $q1->id,
            'option_text' => 'Yes',
            'next_question_id' => $q2->id,
        ]);
        $optNo = QuestionOption::create([
            'question_id' => $q1->id,
            'option_text' => 'No',
            'ends_survey' => true,
        ]);

        // Respondent picks 'No' which has ends_survey = true
        // Q2 is not answered.
        $response = $this->actingAs($respondent)->post(route('surveys.store_answer', $survey), [
            'answers' => [
                $q1->id => (string) $optNo->id,
            ],
            'time_spent' => 20,
        ]);

        $entry = SurveyEntry::where('survey_id', $survey->id)->where('user_id', $respondent->id)->first();
        $this->assertNotNull($entry);
        $response->assertRedirect(route('surveys.entry', $entry));

        $savedAnswers = QuestionAnswer::where('survey_entry_id', $entry->id)->get();
        $this->assertCount(1, $savedAnswers);
        $this->assertEquals($q1->id, $savedAnswers->first()->question_id);
    }

    public function test_editing_branched_survey_saves_new_options_and_their_transitions(): void
    {
        $creator = User::factory()->create();

        $survey = Survey::create([
            'user_id' => $creator->id,
            'title' => 'Original Branched Survey',
            'survey_type' => 'branched',
            'access_type' => 'public',
            'is_infinite' => true,
            'start_date' => Carbon::now()->subMinute(),
        ]);

        $q1 = Question::create([
            'survey_id' => $survey->id,
            'title' => 'Question 1',
            'type' => 'single_choice',
            'order' => 1,
            'is_required' => true,
        ]);

        $q2 = Question::create([
            'survey_id' => $survey->id,
            'title' => 'Question 2',
            'type' => 'text_input',
            'order' => 2,
            'is_required' => true,
            'ends_survey' => true,
        ]);

        $opt1 = QuestionOption::create([
            'question_id' => $q1->id,
            'option_text' => 'Option 1 Initial',
            'next_question_id' => $q2->id,
        ]);
        $opt2 = QuestionOption::create([
            'question_id' => $q1->id,
            'option_text' => 'Option 2 Exit',
            'ends_survey' => true,
        ]);

        $originalOpt1Id = $opt1->id;

        // Edit survey:
        // 1. Update text of Option 1, keep transition to Q2
        // 2. Add new Option 3 with transition to newly added Question 3
        // 3. Add new Question 3 (order 3) with next_target = 'end'
        $updateResponse = $this->actingAs($creator)->put(route('surveys.update', $survey), [
            'title' => 'Updated Branched Survey',
            'survey_type' => 'branched',
            'access_type' => 'public',
            'is_infinite' => 1,
            'start_date' => Carbon::now()->format('Y-m-d\TH:i'),
            'questions' => [
                $q1->id => [
                    'id' => $q1->id,
                    'title' => 'Question 1 Updated',
                    'type' => 'single_choice',
                    'options' => [
                        1 => [
                            'id' => $originalOpt1Id,
                            'text' => 'Option 1 Updated Text',
                            'next_target' => (string) $q2->id,
                        ],
                        2 => [
                            'id' => $opt2->id,
                            'text' => 'Option 2 Exit',
                            'next_target' => 'end',
                        ],
                        'new_3' => [
                            'text' => 'Option 3 Added',
                            'next_target' => 'new_question_3',
                        ],
                    ],
                ],
                $q2->id => [
                    'id' => $q2->id,
                    'title' => 'Question 2',
                    'type' => 'text_input',
                    'next_target' => 'new_question_3',
                ],
                'new_question_3' => [
                    'title' => 'Question 3 Added',
                    'type' => 'text_input',
                    'next_target' => 'end',
                ],
            ],
        ]);

        $updateResponse->assertRedirect(route('surveys.index', ['my' => 1]));

        $survey->refresh();
        $this->assertEquals('Updated Branched Survey', $survey->title);

        $questions = $survey->questions()->orderBy('order')->get();
        $this->assertCount(3, $questions);

        $freshQ1 = $questions[0];
        $freshQ2 = $questions[1];
        $freshQ3 = $questions[2];

        $this->assertEquals('Question 3 Added', $freshQ3->title);
        $this->assertTrue($freshQ3->ends_survey);

        // Q2 now transitions to Q3
        $this->assertEquals($freshQ3->id, $freshQ2->next_question_id);

        // Q1 options
        $options = $freshQ1->options()->get();
        $this->assertCount(3, $options);

        // Option 1 preserved ID and updated text
        $opt1Reloaded = $options->firstWhere('id', $originalOpt1Id);
        $this->assertNotNull($opt1Reloaded);
        $this->assertEquals('Option 1 Updated Text', $opt1Reloaded->option_text);
        $this->assertEquals($freshQ2->id, $opt1Reloaded->next_question_id);

        // New Option 3 has transition to the newly created Question 3
        $opt3Reloaded = $options->firstWhere('option_text', 'Option 3 Added');
        $this->assertNotNull($opt3Reloaded);
        $this->assertNotEquals($originalOpt1Id, $opt3Reloaded->id);
        $this->assertEquals($freshQ3->id, $opt3Reloaded->next_question_id);
    }

    public function test_public_results_hide_text_answers_and_uploaded_files_from_guests_and_other_users(): void
    {
        $author = User::factory()->create();
        $otherUser = User::factory()->create(['name' => 'Other User']);
        $admin = User::factory()->create(['is_admin' => true, 'name' => 'Admin User']);
        $respondent = User::factory()->create(['name' => 'John Respondent']);

        $survey = Survey::create([
            'user_id' => $author->id,
            'title' => 'Public Feedback Survey',
            'access_type' => 'public',
            'is_infinite' => true,
        ]);

        $qChoice = Question::create([
            'survey_id' => $survey->id,
            'title' => 'Favorite Color',
            'type' => 'single_choice',
            'order' => 1,
        ]);
        $opt1 = QuestionOption::create(['question_id' => $qChoice->id, 'option_text' => 'Red']);
        $opt2 = QuestionOption::create(['question_id' => $qChoice->id, 'option_text' => 'Blue']);

        $qText = Question::create([
            'survey_id' => $survey->id,
            'title' => 'Secret Feedback Question',
            'type' => 'text_input',
            'order' => 2,
        ]);

        $qFile = Question::create([
            'survey_id' => $survey->id,
            'title' => 'Upload Secret Document Question',
            'type' => 'file_upload',
            'order' => 3,
        ]);

        $entry = SurveyEntry::create([
            'survey_id' => $survey->id,
            'user_id' => $respondent->id,
            'duration' => 45,
        ]);

        QuestionAnswer::create([
            'survey_entry_id' => $entry->id,
            'question_id' => $qChoice->id,
            'value' => (string) $opt1->id,
        ]);

        QuestionAnswer::create([
            'survey_entry_id' => $entry->id,
            'question_id' => $qText->id,
            'value' => 'Super Secret User Comment 12345',
        ]);

        QuestionAnswer::create([
            'survey_entry_id' => $entry->id,
            'question_id' => $qFile->id,
            'value' => 'uploads/secret_resume.pdf',
        ]);

        // 1. Guest check
        $guestResponse = $this->get(route('surveys.results', $survey));
        $guestResponse->assertOk();
        $guestResponse->assertSee('Favorite Color');
        $guestResponse->assertDontSee('Super Secret User Comment 12345');
        $guestResponse->assertDontSee('John Respondent');
        $guestResponse->assertDontSee('Upload Secret Document Question');
        $guestResponse->assertDontSee('Скачать файл');

        // 2. Other user check
        $otherResponse = $this->actingAs($otherUser)->get(route('surveys.results', $survey));
        $otherResponse->assertOk();
        $otherResponse->assertSee('Favorite Color');
        $otherResponse->assertDontSee('Super Secret User Comment 12345');
        $otherResponse->assertDontSee('John Respondent');
        $otherResponse->assertDontSee('Upload Secret Document Question');
        $otherResponse->assertDontSee('Скачать файл');

        // 3. Author check
        $authorResponse = $this->actingAs($author)->get(route('surveys.results', $survey));
        $authorResponse->assertOk();
        $authorResponse->assertSee('Favorite Color');
        $authorResponse->assertSee('Secret Feedback Question');
        $authorResponse->assertSee('Super Secret User Comment 12345');
        $authorResponse->assertSee('John Respondent');
        $authorResponse->assertSee('Upload Secret Document Question');
        $authorResponse->assertSee('Скачать файл');

        // 4. Admin check
        $adminResponse = $this->actingAs($admin)->get(route('surveys.results', $survey));
        $adminResponse->assertOk();
        $adminResponse->assertSee('Favorite Color');
        $adminResponse->assertSee('Secret Feedback Question');
        $adminResponse->assertSee('Super Secret User Comment 12345');
        $adminResponse->assertSee('John Respondent');
        $adminResponse->assertSee('Upload Secret Document Question');
        $adminResponse->assertSee('Скачать файл');

        // 5. Survey with only text/file questions for guest
        auth()->logout();
        $textOnlySurvey = Survey::create([
            'user_id' => $author->id,
            'title' => 'Text Only Survey',
            'access_type' => 'public',
            'is_infinite' => true,
        ]);
        Question::create([
            'survey_id' => $textOnlySurvey->id,
            'title' => 'Only Text Question',
            'type' => 'text_input',
            'order' => 1,
        ]);

        $emptyChoiceResponse = $this->get(route('surveys.results', $textOnlySurvey));
        $emptyChoiceResponse->assertOk();
        $emptyChoiceResponse->assertSee('В этом опросе нет вопросов с диаграммами. Текстовые ответы и загруженные файлы скрыты в целях конфиденциальности и доступны только автору.');
    }

    public function test_rating_scale_question_creation_submission_validation_and_stats(): void
    {
        $creator = User::factory()->create();
        $resp1 = User::factory()->create();
        $resp2 = User::factory()->create();
        $resp3 = User::factory()->create();
        $resp4 = User::factory()->create();

        // 1. Create survey with rating_scale question
        $this->actingAs($creator)->post(route('surveys.store'), [
            'title' => 'NPS Rating Survey',
            'access_type' => 'public',
            'start_date' => Carbon::now()->format('Y-m-d\TH:i'),
            'is_infinite' => 1,
            'questions' => [
                'new_1' => [
                    'title' => 'How likely are you to recommend us?',
                    'type' => 'rating_scale',
                    'is_required' => '1',
                ],
            ],
        ])->assertRedirect(route('surveys.index', ['my' => 1]));

        $survey = Survey::where('title', 'NPS Rating Survey')->firstOrFail();
        $question = $survey->questions()->firstOrFail();
        $this->assertEquals('rating_scale', $question->type);
        $this->assertTrue($question->isRating());

        // 2. Validation rejects 0 and 11
        $this->actingAs($resp1)->post(route('surveys.store_answer', $survey), [
            'answers' => [$question->id => '0'],
        ])->assertSessionHasErrors("answers.{$question->id}");

        $this->actingAs($resp1)->post(route('surveys.store_answer', $survey), [
            'answers' => [$question->id => '11'],
        ])->assertSessionHasErrors("answers.{$question->id}");

        // 3. Valid ratings 1..10 accepted: [10, 9, 8, 5]
        // Average = 32 / 4 = 8.0, Median = (8 + 9) / 2 = 8.5, Promoters = 2 (50%), Passives = 1 (25%), Detractors = 1 (25%), NPS = 25
        $this->actingAs($resp1)->post(route('surveys.store_answer', $survey), [
            'answers' => [$question->id => '10'],
        ])->assertSessionHasNoErrors();

        $this->actingAs($resp2)->post(route('surveys.store_answer', $survey), [
            'answers' => [$question->id => '9'],
        ])->assertSessionHasNoErrors();

        $this->actingAs($resp3)->post(route('surveys.store_answer', $survey), [
            'answers' => [$question->id => '8'],
        ])->assertSessionHasNoErrors();

        $this->actingAs($resp4)->post(route('surveys.store_answer', $survey), [
            'answers' => [$question->id => '5'],
        ])->assertSessionHasNoErrors();

        $statsService = app(SurveyStatsService::class);
        $summary = $statsService->getQuestionRatingSummary($question->fresh('answers'));

        $this->assertEquals(4, $summary['total']);
        $this->assertEquals(8.0, $summary['average']);
        $this->assertEquals(8.5, $summary['median']);
        $this->assertEquals(25, $summary['nps']);
        $this->assertEquals(50.0, $summary['promoters_pct']);
        $this->assertEquals(25.0, $summary['passives_pct']);
        $this->assertEquals(25.0, $summary['detractors_pct']);
        $this->assertEquals(1, $summary['counts'][10]);
        $this->assertEquals(1, $summary['counts'][5]);
        $this->assertEquals(0, $summary['counts'][1]);

        $chartsData = $statsService->buildChartsData($survey->fresh('questions.answers'));
        $this->assertArrayHasKey($question->id, $chartsData);
        $this->assertEquals(['1', '2', '3', '4', '5', '6', '7', '8', '9', '10'], $chartsData[$question->id]['labels']);
        $this->assertEquals(25, $chartsData[$question->id]['rating_summary']['nps']);

        // 4. Guest sees rating_scale chart and metrics on public results
        auth()->logout();
        $publicRes = $this->get(route('surveys.results', $survey));
        $publicRes->assertOk();
        $publicRes->assertSee('How likely are you to recommend us?');
        $publicRes->assertSee('8.0 / 10');
        $publicRes->assertSee('NPS');
        $publicRes->assertSee("chart-{$question->id}");
    }

    public function test_profile_taken_surveys_tab_visible_only_to_owner(): void
    {
        $author = User::factory()->create(['name' => 'Author Person']);
        $taker = User::factory()->create(['name' => 'Taker Person']);
        $otherUser = User::factory()->create(['name' => 'Visitor Person']);

        $survey = Survey::create([
            'user_id' => $author->id,
            'title' => 'Taken History Survey',
            'access_type' => 'public',
            'is_infinite' => true,
            'start_date' => Carbon::now()->subHour(),
        ]);

        $entry = SurveyEntry::create([
            'survey_id' => $survey->id,
            'user_id' => $taker->id,
            'duration' => 95,
        ]);

        // 1. Owner sees taken tab and entry
        $ownerRes = $this->actingAs($taker)->get(route('user.profile', [$taker, 'tab' => 'taken']));
        $ownerRes->assertOk();
        $ownerRes->assertSee('Пройденные опросы (1)');
        $ownerRes->assertSee('Taken History Survey');
        $ownerRes->assertSee('Мои ответы');
        $ownerRes->assertSee(route('surveys.entry', [$entry, 'from' => 'taken']));

        // 2. Other user does NOT see taken tab or taken history
        $otherRes = $this->actingAs($otherUser)->get(route('user.profile', [$taker, 'tab' => 'taken']));
        $otherRes->assertOk();
        $otherRes->assertDontSee('Пройденные опросы (1)');
        $otherRes->assertDontSee('Taken History Survey');
        $otherRes->assertDontSee('Мои ответы');

        // 3. Guest does NOT see taken tab or taken history
        auth()->logout();
        $guestRes = $this->get(route('user.profile', [$taker, 'tab' => 'taken']));
        $guestRes->assertOk();
        $guestRes->assertDontSee('Пройденные опросы (1)');
        $guestRes->assertDontSee('Taken History Survey');
    }

    public function test_pro_segmentation_and_cross_filter_recalculates_results(): void
    {
        $proAuthor = User::factory()->create();
        $proAuthor->pro_expires_at = now()->addMonth();
        $proAuthor->save();

        $u1 = User::factory()->create();
        $u2 = User::factory()->create();

        $survey = Survey::create([
            'user_id' => $proAuthor->id,
            'title' => 'Segmentation Cross Filter Survey',
            'access_type' => 'public',
            'is_infinite' => true,
            'start_date' => Carbon::now()->subDays(2),
        ]);

        $qDevice = Question::create([
            'survey_id' => $survey->id,
            'title' => 'Device?',
            'type' => 'single_choice',
            'order' => 1,
        ]);
        $optPc = QuestionOption::create(['question_id' => $qDevice->id, 'option_text' => 'PC']);
        $optPhone = QuestionOption::create(['question_id' => $qDevice->id, 'option_text' => 'Phone']);

        $qRating = Question::create([
            'survey_id' => $survey->id,
            'title' => 'Score 1-10',
            'type' => 'rating_scale',
            'order' => 2,
        ]);

        // Entry 1: authorized, verified (30s), PC, rating 10
        $e1 = SurveyEntry::create(['survey_id' => $survey->id, 'user_id' => $u1->id, 'duration' => 30]);
        QuestionAnswer::create(['survey_entry_id' => $e1->id, 'question_id' => $qDevice->id, 'value' => (string) $optPc->id]);
        QuestionAnswer::create(['survey_entry_id' => $e1->id, 'question_id' => $qRating->id, 'value' => '10']);

        // Entry 2: authorized, fast (<5s, NOT verified), Phone, rating 6
        $e2 = SurveyEntry::create(['survey_id' => $survey->id, 'user_id' => $u2->id, 'duration' => 3]);
        QuestionAnswer::create(['survey_entry_id' => $e2->id, 'question_id' => $qDevice->id, 'value' => (string) $optPhone->id]);
        QuestionAnswer::create(['survey_entry_id' => $e2->id, 'question_id' => $qRating->id, 'value' => '6']);

        // Entry 3: guest, PC, rating 8
        $e3 = SurveyEntry::create(['survey_id' => $survey->id, 'user_id' => null, 'duration' => 45]);
        QuestionAnswer::create(['survey_entry_id' => $e3->id, 'question_id' => $qDevice->id, 'value' => (string) $optPc->id]);
        QuestionAnswer::create(['survey_entry_id' => $e3->id, 'question_id' => $qRating->id, 'value' => '8']);

        $statsService = app(SurveyStatsService::class);

        // 1. Segment: guest -> only e3 (rating 8)
        $guestIds = $statsService->resolveFilteredEntryIds($survey, 'guest');
        $this->assertEquals([$e3->id], $guestIds);
        $guestAnalytics = $statsService->buildSurveyAnalytics($survey, $guestIds);
        $this->assertEquals(1, $guestAnalytics['total_entries']);
        $this->assertEquals(3, $guestAnalytics['unfiltered_total_entries']);

        // 2. Segment: verified -> only e1 (duration >= 5 and user_id != null)
        $verifiedIds = $statsService->resolveFilteredEntryIds($survey, 'verified');
        $this->assertEquals([$e1->id], $verifiedIds);

        // 3. Cross-filter by encrypted answer: Device = PC -> e1 and e3 (ratings 10 and 8, avg 9.0)
        $pcIds = $statsService->resolveFilteredEntryIds($survey, 'all', $qDevice->id, (string) $optPc->id);
        $this->assertCount(2, $pcIds);
        $this->assertContains($e1->id, $pcIds);
        $this->assertContains($e3->id, $pcIds);

        $pcCharts = $statsService->buildChartsData($survey->load('questions.options', 'questions.answers'), $pcIds);
        $this->assertEquals(9.0, $pcCharts[$qRating->id]['rating_summary']['average']);

        // 4. HTTP check: results page with ?segment=authorized&filter_q=...&filter_val=... (e2: Phone, rating 6)
        $res = $this->actingAs($proAuthor)->get(route('surveys.results', [
            'survey' => $survey,
            'segment' => 'authorized',
            'filter_q' => $qDevice->id,
            'filter_val' => (string) $optPhone->id,
        ]));
        $res->assertOk();
        $res->assertSee('Активный срез');
        $res->assertSee('6.0 / 10');
    }

    public function test_live_results_endpoint_respects_permissions_and_returns_fresh_data(): void
    {
        $author = User::factory()->create();
        $author->pro_expires_at = now()->addMonth();
        $author->save();
        $respondent = User::factory()->create();

        $publicSurvey = Survey::create([
            'user_id' => $author->id,
            'title' => 'Live Public Survey',
            'access_type' => 'public',
            'is_infinite' => true,
            'start_date' => Carbon::now()->subHour(),
        ]);

        $qChoice = Question::create([
            'survey_id' => $publicSurvey->id,
            'title' => 'Choice Q',
            'type' => 'single_choice',
            'order' => 1,
        ]);
        $opt1 = QuestionOption::create(['question_id' => $qChoice->id, 'option_text' => 'Yes']);

        $qText = Question::create([
            'survey_id' => $publicSurvey->id,
            'title' => 'Secret Text Q',
            'type' => 'text_input',
            'order' => 2,
        ]);

        $entry = SurveyEntry::create(['survey_id' => $publicSurvey->id, 'user_id' => $respondent->id, 'duration' => 25]);
        QuestionAnswer::create(['survey_entry_id' => $entry->id, 'question_id' => $qChoice->id, 'value' => (string) $opt1->id]);
        QuestionAnswer::create(['survey_entry_id' => $entry->id, 'question_id' => $qText->id, 'value' => 'Hidden text']);

        // 1. Author receives full stats & chartsData
        $authorRes = $this->actingAs($author)->getJson(route('surveys.results.live', $publicSurvey));
        $authorRes->assertOk()
            ->assertJsonPath('total_entries', 1)
            ->assertJsonPath('latest_entry_id', $entry->id)
            ->assertJsonStructure([
                'total_entries',
                'unfiltered_total_entries',
                'latest_entry_id',
                'stats' => ['duration_buckets_data', 'time_of_day_data'],
                'chartsData',
                'updated_at',
            ]);

        // 2. Guest on public survey receives public chartsData without Pro stats or text/file questions
        auth()->logout();
        $guestRes = $this->getJson(route('surveys.results.live', $publicSurvey));
        $guestRes->assertOk()
            ->assertJsonPath('total_entries', 1)
            ->assertJsonPath('stats', []);
        $guestJson = $guestRes->json();
        $this->assertArrayHasKey($qChoice->id, $guestJson['chartsData']);
        $this->assertArrayNotHasKey($qText->id, $guestJson['chartsData']);

        // 3. Guest on link survey gets 403 Forbidden
        $linkSurvey = Survey::create([
            'user_id' => $author->id,
            'title' => 'Live Link Survey',
            'access_type' => 'link',
            'is_infinite' => true,
            'start_date' => Carbon::now()->subHour(),
        ]);

        $this->getJson(route('surveys.results.live', $linkSurvey))->assertForbidden();
    }

    public function test_pdf_export_renders_full_analytics_and_ai_report(): void
    {
        $proAuthor = User::factory()->create();
        $proAuthor->pro_expires_at = now()->addMonth();
        $proAuthor->save();
        $respondent = User::factory()->create();

        $survey = Survey::create([
            'user_id' => $proAuthor->id,
            'title' => 'Full PDF Export Survey',
            'access_type' => 'public',
            'survey_type' => 'linear',
            'is_infinite' => true,
            'views' => 10,
            'start_date' => Carbon::now()->subDays(2),
            'ai_report_status' => 'completed',
            'ai_report' => '<h2>Ключевые выводы</h2><p>Отличные результаты опроса.</p><ul><li>Средний балл высокий</li></ul>',
        ]);

        $qChoice = Question::create(['survey_id' => $survey->id, 'title' => 'Platform?', 'type' => 'single_choice', 'order' => 1]);
        $optWeb = QuestionOption::create(['question_id' => $qChoice->id, 'option_text' => 'Web']);

        $qRating = Question::create(['survey_id' => $survey->id, 'title' => 'Rate 1-10', 'type' => 'rating_scale', 'order' => 2]);
        $qText = Question::create(['survey_id' => $survey->id, 'title' => 'Comment', 'type' => 'text_input', 'order' => 3]);

        $entry = SurveyEntry::create(['survey_id' => $survey->id, 'user_id' => $respondent->id, 'duration' => 120]);
        QuestionAnswer::create(['survey_entry_id' => $entry->id, 'question_id' => $qChoice->id, 'value' => (string) $optWeb->id]);
        QuestionAnswer::create(['survey_entry_id' => $entry->id, 'question_id' => $qRating->id, 'value' => '9']);
        QuestionAnswer::create(['survey_entry_id' => $entry->id, 'question_id' => $qText->id, 'value' => 'Всё работает быстро и удобно!']);

        $response = $this->actingAs($proAuthor)->get(route('surveys.export', [
            'survey' => $survey,
            'format' => 'pdf',
        ]));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('Content-Type'));
    }

    public function test_updating_survey_with_duplicated_question_creates_independent_question(): void
    {
        $creator = User::factory()->create();

        $survey = Survey::create([
            'user_id' => $creator->id,
            'title' => 'Editable Question Clone Survey',
            'survey_type' => 'linear',
            'access_type' => 'public',
            'is_infinite' => true,
            'start_date' => Carbon::now()->subHour(),
        ]);

        $origQuestion = Question::create([
            'survey_id' => $survey->id,
            'title' => 'Original Choice Question',
            'type' => 'single_choice',
            'order' => 0,
            'is_required' => true,
        ]);
        $origOpt1 = QuestionOption::create(['question_id' => $origQuestion->id, 'option_text' => 'Alpha']);
        $origOpt2 = QuestionOption::create(['question_id' => $origQuestion->id, 'option_text' => 'Beta']);

        // Update survey sending original question (with its id & option ids) AND duplicated question (key new_99, no id, options without ids)
        $response = $this->actingAs($creator)->put(route('surveys.update', $survey), [
            'title' => 'Editable Question Clone Survey',
            'survey_type' => 'linear',
            'access_type' => 'public',
            'is_infinite' => 1,
            'start_date' => Carbon::now()->format('Y-m-d\TH:i'),
            'questions' => [
                $origQuestion->id => [
                    'id' => $origQuestion->id,
                    'title' => 'Original Choice Question',
                    'type' => 'single_choice',
                    'is_required' => '1',
                    'options' => [
                        1 => ['id' => $origOpt1->id, 'text' => 'Alpha'],
                        2 => ['id' => $origOpt2->id, 'text' => 'Beta'],
                    ],
                ],
                'new_99' => [
                    'title' => 'Original Choice Question (Copy)',
                    'type' => 'single_choice',
                    'is_required' => '1',
                    'options' => [
                        1 => ['text' => 'Alpha'],
                        2 => ['text' => 'Beta'],
                    ],
                ],
            ],
        ]);

        $response->assertRedirect(route('surveys.index', ['my' => 1]));

        $questions = $survey->questions()->orderBy('order')->with('options')->get();
        $this->assertCount(2, $questions);

        $first = $questions[0];
        $second = $questions[1];

        // Original preserved intact
        $this->assertEquals($origQuestion->id, $first->id);
        $this->assertEquals('Original Choice Question', $first->title);
        $this->assertEquals([$origOpt1->id, $origOpt2->id], $first->options->pluck('id')->all());

        // Duplicated question is a brand new independent record with independent options
        $this->assertNotEquals($origQuestion->id, $second->id);
        $this->assertEquals('Original Choice Question (Copy)', $second->title);
        $this->assertTrue($second->is_required);
        $this->assertCount(2, $second->options);
        $this->assertEquals(['Alpha', 'Beta'], $second->options->pluck('option_text')->all());
        $this->assertNotContains($origOpt1->id, $second->options->pluck('id')->all());
        $this->assertNotContains($origOpt2->id, $second->options->pluck('id')->all());
    }

    public function test_profile_taken_surveys_deduplicates_multiple_entries_per_survey(): void
    {
        $author = User::factory()->create();
        $taker = User::factory()->create();

        $survey = Survey::create([
            'user_id' => $author->id,
            'title' => 'Repeated Survey',
            'access_type' => 'public',
            'is_infinite' => true,
            'start_date' => Carbon::now()->subHour(),
        ]);

        $entry1 = SurveyEntry::create(['survey_id' => $survey->id, 'user_id' => $taker->id, 'duration' => 15]);
        $entry2 = SurveyEntry::create(['survey_id' => $survey->id, 'user_id' => $taker->id, 'duration' => 25]);
        $entry3 = SurveyEntry::create(['survey_id' => $survey->id, 'user_id' => $taker->id, 'duration' => 35]);

        $response = $this->actingAs($taker)->get(route('user.profile', [$taker, 'tab' => 'taken']));
        $response->assertOk();
        $response->assertSee('Пройденные опросы (1)');

        $takenEntries = $response->viewData('takenEntries');
        $this->assertNotNull($takenEntries);
        $this->assertEquals(1, $takenEntries->total());
        $this->assertEquals($entry3->id, $takenEntries->first()->id);
        $this->assertNotEquals($entry1->id, $takenEntries->first()->id);
        $this->assertNotEquals($entry2->id, $takenEntries->first()->id);
    }

    public function test_validation_failure_does_not_double_count_views_or_reset_survey_timer(): void
    {
        $creator = User::factory()->create();
        $respondent = User::factory()->create();

        $survey = Survey::create([
            'user_id' => $creator->id,
            'title' => 'Timer Preservation Survey',
            'access_type' => 'public',
            'is_infinite' => true,
            'views' => 0,
            'start_date' => Carbon::now()->subHour(),
        ]);

        Question::create([
            'survey_id' => $survey->id,
            'title' => 'Required Text',
            'type' => 'text_input',
            'order' => 1,
            'is_required' => true,
        ]);

        // Initial visit increments views to 1 and sets survey_start_{id}
        $this->actingAs($respondent)->get(route('surveys.show', $survey))->assertOk();
        $survey->refresh();
        $this->assertEquals(1, $survey->views);

        $fixedStart = Carbon::now()->subMinutes(5)->toIso8601String();
        session(['survey_start_' . $survey->id => $fixedStart]);

        // Submitting invalid empty answers redirects back with validation errors
        $response = $this->actingAs($respondent)
            ->followingRedirects()
            ->from(route('surveys.show', $survey))
            ->post(route('surveys.store_answer', $survey), [
                'answers' => [],
            ]);

        $response->assertOk();
        $survey->refresh();
        $this->assertEquals(1, $survey->views);
        $this->assertEquals($fixedStart, session('survey_start_' . $survey->id));
    }

    public function test_admin_opening_blocked_survey_without_preview_param_gets_preview_mode(): void
    {
        $creator = User::factory()->create();
        $admin = User::factory()->create(['is_admin' => true]);

        $survey = Survey::create([
            'user_id' => $creator->id,
            'title' => 'Blocked Survey Admin Check',
            'access_type' => 'public',
            'is_infinite' => true,
            'is_blocked' => true,
            'views' => 0,
            'start_date' => Carbon::now()->subHour(),
        ]);

        Question::create([
            'survey_id' => $survey->id,
            'title' => 'Question 1',
            'type' => 'text_input',
            'order' => 1,
        ]);

        $response = $this->actingAs($admin)->get(route('surveys.show', $survey));
        $response->assertOk();
        $response->assertSee('Режим предпросмотра');
        $response->assertDontSee('Завершить и отправить ответы');

        $survey->refresh();
        $this->assertEquals(0, $survey->views);
    }

    public function test_svg_upload_is_rejected_for_question_image(): void
    {
        Storage::fake('public');
        $creator = User::factory()->create();

        $svgFile = UploadedFile::fake()->create('xss.svg', 10, 'image/svg+xml');
        $svgResponse = $this->actingAs($creator)->post(route('surveys.store'), [
            'title' => 'SVG Reject Survey',
            'access_type' => 'public',
            'start_date' => Carbon::now()->format('Y-m-d\TH:i'),
            'is_infinite' => 1,
            'questions' => [
                'new_1' => [
                    'title' => 'Question with SVG',
                    'type' => 'text_input',
                    'image' => $svgFile,
                ],
            ],
        ]);
        $svgResponse->assertSessionHasErrors('questions.new_1.image');

        $pngFile = UploadedFile::fake()->image('valid.png', 100, 100);
        $pngResponse = $this->actingAs($creator)->post(route('surveys.store'), [
            'title' => 'PNG Allowed Survey',
            'access_type' => 'public',
            'start_date' => Carbon::now()->format('Y-m-d\TH:i'),
            'is_infinite' => 1,
            'questions' => [
                'new_1' => [
                    'title' => 'Question with PNG',
                    'type' => 'text_input',
                    'image' => $pngFile,
                ],
            ],
        ]);
        $pngResponse->assertSessionHasNoErrors();
        $pngResponse->assertRedirect(route('surveys.index', ['my' => 1]));

        $webpFile = UploadedFile::fake()->image('valid.webp', 100, 100);
        $webpResponse = $this->actingAs($creator)->post(route('surveys.store'), [
            'title' => 'WebP Allowed Survey',
            'access_type' => 'public',
            'start_date' => Carbon::now()->format('Y-m-d\TH:i'),
            'is_infinite' => 1,
            'questions' => [
                'new_1' => [
                    'title' => 'Question with WebP',
                    'type' => 'text_input',
                    'image' => $webpFile,
                ],
            ],
        ]);
        $webpResponse->assertSessionHasNoErrors();
        $webpResponse->assertRedirect(route('surveys.index', ['my' => 1]));
    }

    public function test_entry_page_hides_results_button_for_link_only_survey_respondent(): void
    {
        $author = User::factory()->create();
        $respondent = User::factory()->create();

        $linkSurvey = Survey::create([
            'user_id' => $author->id,
            'title' => 'Link Only Survey',
            'access_type' => 'link',
            'is_infinite' => true,
            'start_date' => Carbon::now()->subHour(),
        ]);

        $entry = SurveyEntry::create([
            'survey_id' => $linkSurvey->id,
            'user_id' => $respondent->id,
            'duration' => 30,
        ]);

        // Respondent cannot view results for a link-only survey
        $respView = $this->actingAs($respondent)->get(route('surveys.entry', $entry));
        $respView->assertOk();
        $respView->assertDontSee('Посмотреть общую статистику');

        // Author CAN view results
        $authorView = $this->actingAs($author)->get(route('surveys.entry', $entry));
        $authorView->assertOk();
        $authorView->assertSee('Посмотреть общую статистику');
    }

    public function test_admin_cannot_ban_another_admin_or_self(): void
    {
        $admin1 = User::factory()->create(['is_admin' => true, 'is_banned' => false]);
        $admin2 = User::factory()->create(['is_admin' => true, 'is_banned' => false]);

        $this->actingAs($admin1)
            ->post(route('admin.user.toggle_ban', $admin2))
            ->assertRedirect()
            ->assertSessionHas('error');

        $admin2->refresh();
        $this->assertFalse((bool) $admin2->is_banned);

        $this->actingAs($admin1)
            ->post(route('admin.user.toggle_ban', $admin1))
            ->assertRedirect()
            ->assertSessionHas('error');

        $admin1->refresh();
        $this->assertFalse((bool) $admin1->is_banned);
    }

    public function test_branched_submission_with_malformed_array_answer_returns_validation_error_not_500(): void
    {
        $creator = User::factory()->create();
        $respondent = User::factory()->create();

        $survey = Survey::create([
            'user_id' => $creator->id,
            'title' => 'Malformed Branched Survey',
            'survey_type' => 'branched',
            'access_type' => 'public',
            'is_infinite' => true,
            'start_date' => Carbon::now()->subHour(),
        ]);

        $q1 = Question::create([
            'survey_id' => $survey->id,
            'title' => 'Pick one',
            'type' => 'single_choice',
            'order' => 1,
            'is_required' => true,
        ]);
        QuestionOption::create(['question_id' => $q1->id, 'option_text' => 'Opt 1']);

        $response = $this->actingAs($respondent)
            ->from(route('surveys.show', $survey))
            ->post(route('surveys.store_answer', $survey), [
                'answers' => [
                    $q1->id => ['malicious', 'array'],
                ],
            ]);

        $response->assertRedirect(route('surveys.show', $survey));
        $response->assertSessionHasErrors("answers.{$q1->id}");
    }

    public function test_svg_avatar_upload_is_rejected_in_profile_update(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $svgAvatar = UploadedFile::fake()->create('avatar.svg', 10, 'image/svg+xml');
        $response = $this->actingAs($user)
            ->from(route('profile.edit'))
            ->patch(route('profile.update'), [
                'name' => $user->name,
                'email' => $user->email,
                'avatar' => $svgAvatar,
            ]);

        $response->assertRedirect(route('profile.edit'));
        $response->assertSessionHasErrors('avatar');

        $user->refresh();
        $this->assertNull($user->avatar_path);
    }

    public function test_share_button_is_hidden_in_public_catalog_and_public_results_but_visible_to_owner(): void
    {
        $author = User::factory()->create();
        $other = User::factory()->create();
        $admin = User::factory()->create(['is_admin' => true]);

        $survey = Survey::create([
            'user_id' => $author->id,
            'title' => 'Share Visibility Survey',
            'access_type' => 'public',
            'is_infinite' => true,
            'start_date' => Carbon::now()->subHour(),
        ]);

        // 1. Public catalog for guest & other user -> NO share button
        $this->get(route('surveys.index'))
            ->assertOk()
            ->assertSee('Share Visibility Survey')
            ->assertDontSee('js-open-share');

        $this->actingAs($other)->get(route('surveys.index'))
            ->assertOk()
            ->assertSee('Share Visibility Survey')
            ->assertDontSee('js-open-share');

        // 2. "My surveys" for author -> HAS share button
        $this->actingAs($author)->get(route('surveys.index', ['my' => 1]))
            ->assertOk()
            ->assertSee('Share Visibility Survey')
            ->assertSee('js-open-share');

        // 3. Results page: guest & other user do NOT see share button; author & admin DO
        auth()->logout();
        $this->get(route('surveys.results', $survey))
            ->assertOk()
            ->assertDontSee('js-open-share');

        $this->actingAs($other)->get(route('surveys.results', $survey))
            ->assertOk()
            ->assertDontSee('js-open-share');

        $this->actingAs($author)->get(route('surveys.results', $survey))
            ->assertOk()
            ->assertSee('js-open-share');

        $this->actingAs($admin)->get(route('surveys.results', $survey))
            ->assertOk()
            ->assertSee('js-open-share');
    }

    public function test_homepage_displays_monthly_top_popular_public_surveys_ordered_by_current_month_entries(): void
    {
        $author = User::factory()->create();

        $createSurveyWithEntries = function (
            string $title,
            int $entriesCount,
            array $overrides = [],
            ?Carbon $entryCreatedAt = null
        ) use ($author): Survey {
            $survey = Survey::create(array_merge([
                'user_id' => $author->id,
                'title' => $title,
                'access_type' => 'public',
                'is_infinite' => true,
                'is_blocked' => false,
                'start_date' => Carbon::now()->subHour(),
            ], $overrides));

            for ($i = 0; $i < $entriesCount; $i++) {
                $entry = SurveyEntry::create([
                    'survey_id' => $survey->id,
                    'user_id' => null,
                    'duration' => 30,
                ]);

                if ($entryCreatedAt !== null) {
                    $entry->created_at = $entryCreatedAt;
                    $entry->updated_at = $entryCreatedAt;
                    $entry->save();
                }
            }

            return $survey;
        };

        $createSurveyWithEntries('Public 1 Monthly Entry', 1);
        $createSurveyWithEntries('Public 5 Monthly Entries', 5);
        $createSurveyWithEntries('Public 3 Monthly Entries', 3);
        $createSurveyWithEntries('Public 2 Monthly Entries', 2);
        $createSurveyWithEntries('Past Month Only 10 Entries', 10, ['views' => 5], Carbon::now()->subMonth()->subDays(2));
        $createSurveyWithEntries('Public 0 Monthly Entries Lower Views', 0, ['views' => 0]);
        $createSurveyWithEntries('Blocked 10 Monthly Entries', 10, ['is_blocked' => true]);
        $createSurveyWithEntries('Link Only 10 Monthly Entries', 10, ['access_type' => 'link']);

        $response = $this->get('/');
        $response->assertOk();

        $response->assertSeeInOrder([
            'Public 5 Monthly Entries',
            'Public 3 Monthly Entries',
            'Public 2 Monthly Entries',
            'Public 1 Monthly Entry',
            'Past Month Only 10 Entries',
        ]);

        $response->assertDontSee('Public 0 Monthly Entries Lower Views');
        $response->assertDontSee('Blocked 10 Monthly Entries');
        $response->assertDontSee('Link Only 10 Monthly Entries');
    }
}
