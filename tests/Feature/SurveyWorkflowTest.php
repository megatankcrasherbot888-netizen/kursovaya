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
}
