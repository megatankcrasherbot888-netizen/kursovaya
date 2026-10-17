This file is a merged representation of a subset of the codebase, containing files not matching ignore patterns, combined into a single document by Repomix.

# File Summary

## Purpose
This file contains a packed representation of a subset of the repository's contents that is considered the most important context.
It is designed to be easily consumable by AI systems for analysis, code review,
or other automated processes.

## File Format
The content is organized as follows:
1. This summary section
2. Repository information
3. Directory structure
4. Repository files (if enabled)
5. Multiple file entries, each consisting of:
  a. A header with the file path (## File: path/to/file)
  b. The full contents of the file in a code block

## Usage Guidelines
- This file should be treated as read-only. Any changes should be made to the
  original repository files, not this packed version.
- When processing this file, use the file path to distinguish
  between different files in the repository.
- Be aware that this file may contain sensitive information. Handle it with
  the same level of security as you would the original repository.

## Notes
- Some files may have been excluded based on .gitignore rules and Repomix's configuration
- Binary files are not included in this packed representation. Please refer to the Repository Structure section for a complete list of file paths, including binary files
- Files matching these patterns are excluded: storage/**, public/build/**, bootstrap/cache/**
- Files matching patterns in .gitignore are excluded
- Files matching default ignore patterns are excluded
- Files are sorted by Git change count (files with more changes are at the bottom)

# Directory Structure
````
app/
  Exports/
    SurveyFullExport.php
    SurveyRawSheet.php
    SurveySummarySheet.php
  Http/
    Controllers/
      Auth/
        AuthenticatedSessionController.php
        ConfirmablePasswordController.php
        EmailVerificationNotificationController.php
        EmailVerificationPromptController.php
        NewPasswordController.php
        PasswordController.php
        PasswordResetLinkController.php
        RegisteredUserController.php
        VerifyEmailController.php
      AdminController.php
      Controller.php
      ProfileController.php
      SurveyAiReportController.php
      SurveyController.php
    Middleware/
      CheckIfBanned.php
      IsAdmin.php
    Requests/
      Auth/
        LoginRequest.php
      ProfileUpdateRequest.php
    Kernel.php
  Jobs/
    GenerateSurveyAiReportJob.php
  Models/
    Question.php
    QuestionAnswer.php
    QuestionOption.php
    Survey.php
    SurveyEntry.php
    User.php
  Providers/
    AppServiceProvider.php
  View/
    Components/
      AppLayout.php
      GuestLayout.php
bootstrap/
  app.php
  providers.php
config/
  app.php
  auth.php
  cache.php
  database.php
  filesystems.php
  logging.php
  mail.php
  queue.php
  services.php
  session.php
database/
  factories/
    UserFactory.php
  migrations/
    0001_01_01_000000_create_users_table.php
    0001_01_01_000001_create_cache_table.php
    2025_11_24_111549_create_surveys_table.php
    2025_11_24_111552_create_questions_table.php
    2025_11_24_111557_create_question_options_table.php
    2025_11_25_135028_create_survey_entries_table.php
    2025_11_25_136030_create_question_answers_table.php
    2026_09_25_170416_add_ai_report_fields_to_surveys_table.php
    2026_09_25_172009_create_jobs_table.php
  seeders/
    DatabaseSeeder.php
  .gitignore
public/
  .htaccess
  favicon.ico
  icon.png
  index.php
  robots.txt
resources/
  css/
    app.css
  js/
    app.js
    bootstrap.js
  views/
    admin/
      layout.blade.php
      surveys.blade.php
      users.blade.php
    auth/
      login.blade.php
      register.blade.php
    errors/
      403.blade.php
      404.blade.php
    layouts/
      app.blade.php
      footer.blade.php
      navigation.blade.php
    profile/
      partials/
        delete-user-form.blade.php
        update-password-form.blade.php
        update-profile-information-form.blade.php
      edit.blade.php
    surveys/
      create.blade.php
      entry.blade.php
      export_pdf.blade.php
      index.blade.php
      results.blade.php
      show.blade.php
    user/
      profile.blade.php
    vendor/
      pagination/
        custom.blade.php
    main_page.blade.php
routes/
  auth.php
  console.php
  web.php
tests/
  Feature/
    Auth/
      AuthenticationTest.php
      EmailVerificationTest.php
      PasswordConfirmationTest.php
      PasswordResetTest.php
      PasswordUpdateTest.php
      RegistrationTest.php
    ExampleTest.php
    ProfileTest.php
  Unit/
    ExampleTest.php
  TestCase.php
.editorconfig
.env.example
.gitattributes
.gitignore
artisan
composer.json
composer.phar
Dockerfile
laravel-project.md
package.json
phpunit.xml
postcss.config.js
README.md
start.sh
tailwind.config.js
vite.config.js
````

# Files

## File: app/Exports/SurveyFullExport.php
````php
<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
// Добавляем интерфейс для настроек CSV
use Maatwebsite\Excel\Concerns\WithCustomCsvSettings;

class SurveyFullExport implements WithMultipleSheets, WithCustomCsvSettings
{
    use Exportable;

    protected $surveyId;

    public function __construct(int $surveyId)
    {
        $this->surveyId = $surveyId;
    }

    public function sheets(): array
    {
        $sheets = [];
        // 1. Сводный отчет
        $sheets[] = new SurveySummarySheet($this->surveyId);
        // 2. Сырые данные
        $sheets[] = new SurveyRawSheet($this->surveyId);

        return $sheets;
    }

    // НАСТРОЙКИ ДЛЯ CSV (Исправляем иероглифы)
    public function getCsvSettings(): array
    {
        return [
            'use_bom' => true,                 // Добавляет BOM (исправляет кириллицу в Excel)
            'output_encoding' => 'UTF-8',      // Принудительно UTF-8
            'delimiter' => ';',                // Точка с запятой лучше для Excel в РФ
            'enclosure' => '"',
        ];
    }
}
````

## File: app/Exports/SurveySummarySheet.php
````php
<?php

namespace App\Exports;

use App\Models\Survey;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SurveySummarySheet implements FromCollection, WithTitle, WithHeadings, ShouldAutoSize, WithStyles
{
    private $surveyId;
    private $summaryData;

    public function __construct($surveyId)
    {
        $this->surveyId = $surveyId;
        $this->loadSummaryData();
    }

    // --- Основная логика подсчета сводных данных ---
// SurveySummarySheet.php (Метод loadSummaryData)

    private function loadSummaryData()
    {
        $survey = Survey::with('questions.options', 'questions.answers')->findOrFail($this->surveyId);
        $data = collect();

        foreach ($survey->questions as $question) {

            // Если это не вопрос с вариантами, пропускаем его для сводки
            if (!in_array($question->type, ['single_choice', 'multiple_choice', 'dropdown'])) {
                continue;
            }

            // 1. Инициализация и карта вариантов
            $optionMap = $question->options->pluck('option_text', 'id')->toArray();
            $processedCounts = [];
            $totalQuestionAnswers = 0;

            // [ИСПРАВЛЕНИЕ 2.1]: Инициализируем счетчики для ВСЕХ предопределенных вариантов.
            // Это КРИТИЧНО для корректного отображения вариантов с 0 ответов на графике.
            foreach ($question->options as $option) {
                $processedCounts[$option->option_text] = 0;
            }

            // 2. Обработка ответов
            foreach ($question->answers as $answer) {
                $value = $answer->value;

                // Если ответ - это ID опции, заменяем его на текст
                if (isset($optionMap[$value])) {
                    $value = $optionMap[$value];
                }
                // Если это не ID, то это текстовый ответ ("Другое")

                // Считаем общее количество ответов и количество по варианту
                $totalQuestionAnswers++;
                $processedCounts[$value] = ($processedCounts[$value] ?? 0) + 1;
            }

            // 3. Формирование финальных данных

            // Заголовок вопроса как разделитель
            $data->push([
                'Вопрос' => 'ВОПРОС: ' . $question->title,
                'Вариант' => null,
                'Количество' => null,
                'Процент' => null,
                'Общий_Ответов' => $totalQuestionAnswers
            ]);

            // Разделяем официальные варианты и кастомные/текстовые ("Другое")
            $otherOptions = [];

            foreach ($processedCounts as $key => $count) {
                // Если ключ-текст есть в исходной карте вариантов ($optionMap), это официальный вариант
                if (!in_array($key, $optionMap)) {
                    $otherOptions[$key] = $count; // Это кастомный текст "Другое"
                }
            }

            // Сортируем "Другие" по убыванию количества
            arsort($otherOptions);

            // [ИСПРАВЛЕНИЕ 2.2]: Формируем итоговый массив, сохраняя порядок официальных опций
            // (за счет перебора $question->options) и добавляя отсортированные "Другие" в конец.
            $finalCounts = [];

            // 1. Официальные опции (в порядке, заданном вопросом)
            foreach ($question->options as $option) {
                $text = $option->option_text;
                // Счетчик гарантированно существует благодаря [ИСПРАВЛЕНИЕ 2.1]
                $finalCounts[$text] = $processedCounts[$text];
            }

            // 2. Добавляем "Другие"
            $finalCounts = $finalCounts + $otherOptions;


            // Выводим полный список вариантов
            foreach ($finalCounts as $value => $count) {
                $percent = $totalQuestionAnswers > 0 ? round(($count / $totalQuestionAnswers) * 100, 2) : 0;

                $data->push([
                    'Вопрос' => null,
                    'Вариант' => $value,
                    'Количество' => $count,
                    'Процент' => $percent . '%',
                    'Общий_Ответов' => null
                ]);
            }
        }
        $this->summaryData = $data;
    }
    // --- Конец логики ---

    public function collection()
    {
        return $this->summaryData;
    }

    public function headings(): array
    {
        return [
            'Вопрос',
            'Вариант ответа',
            'Количество ответов',
            'Процент',
            'Общее число ответов на вопрос'
        ];
    }

    public function title(): string
    {
        return 'Сводный отчет по ответам';
    }

    public function styles(Worksheet $sheet)
    {
        // Применяем жирный шрифт к первой строке (заголовкам)
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
````

## File: app/Http/Controllers/Auth/AuthenticatedSessionController.php
````php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Illuminate\Validation\ValidationException;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        // --- НОВАЯ ПРОВЕРКА ---
        if ($request->user()->is_banned) {
            Auth::guard('web')->logout(); // Выкидываем его из сессии

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            // Ошибка, которую он увидит
            throw ValidationException::withMessages([
                'email' => __('Ваш аккаунт заблокирован администратором.'),
            ]);
        }
        // ----------------------

        $request->session()->regenerate();

        return redirect()->intended(route('main_page', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
````

## File: app/Http/Controllers/Auth/ConfirmablePasswordController.php
````php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ConfirmablePasswordController extends Controller
{
    /**
     * Show the confirm password view.
     */
    public function show(): View
    {
        return view('auth.confirm-password');
    }

    /**
     * Confirm the user's password.
     */
    public function store(Request $request): RedirectResponse
    {
        if (! Auth::guard('web')->validate([
            'email' => $request->user()->email,
            'password' => $request->password,
        ])) {
            throw ValidationException::withMessages([
                'password' => __('auth.password'),
            ]);
        }

        $request->session()->put('auth.password_confirmed_at', time());

        return redirect()->intended(route('dashboard', absolute: false));
    }
}
````

## File: app/Http/Controllers/Auth/EmailVerificationNotificationController.php
````php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EmailVerificationNotificationController extends Controller
{
    /**
     * Send a new email verification notification.
     */
    public function store(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended(route('dashboard', absolute: false));
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('status', 'verification-link-sent');
    }
}
````

## File: app/Http/Controllers/Auth/EmailVerificationPromptController.php
````php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmailVerificationPromptController extends Controller
{
    /**
     * Display the email verification prompt.
     */
    public function __invoke(Request $request): RedirectResponse|View
    {
        return $request->user()->hasVerifiedEmail()
                    ? redirect()->intended(route('dashboard', absolute: false))
                    : view('auth.verify-email');
    }
}
````

## File: app/Http/Controllers/Auth/NewPasswordController.php
````php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class NewPasswordController extends Controller
{
    /**
     * Display the password reset view.
     */
    public function create(Request $request): View
    {
        return view('auth.reset-password', ['request' => $request]);
    }

    /**
     * Handle an incoming new password request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        // Here we will attempt to reset the user's password. If it is successful we
        // will update the password on an actual user model and persist it to the
        // database. Otherwise we will parse the error and return the response.
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user) use ($request) {
                $user->forceFill([
                    'password' => Hash::make($request->password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        // If the password was successfully reset, we will redirect the user back to
        // the application's home authenticated view. If there is an error we can
        // redirect them back to where they came from with their error message.
        return $status == Password::PASSWORD_RESET
                    ? redirect()->route('login')->with('status', __($status))
                    : back()->withInput($request->only('email'))
                        ->withErrors(['email' => __($status)]);
    }
}
````

## File: app/Http/Controllers/Auth/PasswordController.php
````php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class PasswordController extends Controller
{
    /**
     * Update the user's password.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('updatePassword', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', Password::defaults(), 'confirmed'],
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('status', 'password-updated');
    }
}
````

## File: app/Http/Controllers/Auth/PasswordResetLinkController.php
````php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    /**
     * Display the password reset link request view.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Handle an incoming password reset link request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        // We will send the password reset link to this user. Once we have attempted
        // to send the link, we will examine the response then see the message we
        // need to show to the user. Finally, we'll send out a proper response.
        $status = Password::sendResetLink(
            $request->only('email')
        );

        return $status == Password::RESET_LINK_SENT
                    ? back()->with('status', __($status))
                    : back()->withInput($request->only('email'))
                        ->withErrors(['email' => __($status)]);
    }
}
````

## File: app/Http/Controllers/Auth/RegisteredUserController.php
````php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('main_page', absolute: false));
    }
}
````

## File: app/Http/Controllers/Auth/VerifyEmailController.php
````php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;

class VerifyEmailController extends Controller
{
    /**
     * Mark the authenticated user's email address as verified.
     */
    public function __invoke(EmailVerificationRequest $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended(route('dashboard', absolute: false).'?verified=1');
        }

        if ($request->user()->markEmailAsVerified()) {
            event(new Verified($request->user()));
        }

        return redirect()->intended(route('dashboard', absolute: false).'?verified=1');
    }
}
````

## File: app/Http/Controllers/AdminController.php
````php
<?php

namespace App\Http\Controllers;

use App\Models\Survey;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    // Общая страница (редирект на опросы по умолчанию)
    public function index()
    {
        return redirect()->route('admin.surveys');
    }

    // Вкладка "ОПРОСЫ"
    public function surveys(Request $request)
    {
        $query = Survey::with('user')->latest();

        if ($request->filled('search')) {
            // Например, поиск по названию опроса
            $query->where('title', 'like', '%' . $request->search . '%');
        }

        $surveys = $query->paginate(10)->withQueryString();

        return view('admin.surveys', compact('surveys'));
    }


    // Вкладка "СОЗДАТЕЛИ"
    public function users(Request $request)
    {
        $query = User::query()
            ->withCount('surveys') // Считаем количество опросов
            ->where('is_admin', false); // Не показываем самого админа

        // Поиск по имени
        if ($request->has('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');

        }

        $users = $query->paginate(10)->withQueryString();

        return view('admin.users', compact('users'));
    }

    // ----------------------------------
    // ЛОГИКА ДЕЙСТВИЙ
    // ----------------------------------

    // Блокировка/Разблокировка опроса
    public function toggleBlockSurvey(Survey $survey)
    {
        $survey->is_blocked = !$survey->is_blocked;
        $survey->save();

        $message = $survey->is_blocked ? "Опрос $survey->title заблокирован." : "Опрос $survey->title разблокирован.";
        return back()->with('success', $message);
    }

    // Удаление опроса (только для админа)
    public function destroySurvey(Survey $survey)
    {
        $survey->delete();
        return back()->with('success', "Опрос $survey->title полностью удален.");
    }

    // Бан/Разбан пользователя
    public function toggleBanUser(User $user)
    {
        $user->is_banned = !$user->is_banned;
        $user->save();

        $message = $user->is_banned ? "$user->name заблокирован." : "$user->name разблокирован.";
        return back()->with('success', $message);
    }

    // 1. ОТКРЫТИЕ СТРАНИЦЫ РЕДАКТИРОВАНИЯ
}
````

## File: app/Http/Controllers/Controller.php
````php
<?php

namespace App\Http\Controllers;

abstract class Controller
{
    //
}
````

## File: app/Http/Controllers/ProfileController.php
````php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use App\Models\Survey;
use App\Models\SurveyEntry;
use Illuminate\Support\Facades\Storage; // <-- ДОБАВИТЬ ЭТУ СТРОКУ

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request)
    {
        $user = $request->user();

        // 1. Количество созданных опросов
        $createdCount = Survey::where('user_id', $user->id)->count();

        // 2. Количество пройденных опросов (мной)
        $takenCount = SurveyEntry::where('user_id', $user->id)->count();

        // 3. Сколько раз прошли МОИ опросы (популярность)
        // Берем все мои опросы и считаем сумму их entries (прохождений)
        $receivedCount = Survey::where('user_id', $user->id)
            ->withCount('entries')
            ->get()
            ->sum('entries_count');

        return view('profile.edit', [
            'user' => $request->user(),
            'createdCount' => $createdCount,
            'takenCount' => $takenCount,
            'receivedCount' => $receivedCount,
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();

        // 1. Заполняем основные поля (имя, email) из валидированных данных
        $user->fill($request->validated());

        // --- ЛОГИКА ОБРАБОТКИ АВАТАРКИ ---

        // Проверяем, нужно ли удалить старую аватарку
// Проверяем, нужно ли удалить старую аватарку
        if ($request->has('remove_avatar') && $user->avatar_path) {
            // Убедитесь, что 'public' указан
            Storage::disk('public')->delete($user->avatar_path);
            $user->avatar_path = null;
        }

// Проверяем, загружен ли новый файл
        if ($request->file('avatar')) {
            // Если старый файл существует, удаляем его
            if ($user->avatar_path) {
                // Убедитесь, что 'public' указан
                Storage::disk('public')->delete($user->avatar_path);
            }

            // Сохраняем новый файл в папку 'avatars' на диске 'public'
            $path = $request->file('avatar')->store('avatars', 'public');

            // Обновляем путь в базе данных
            $user->avatar_path = $path;
        }
        // --- КОНЕЦ ЛОГИКИ АВАТАРКИ ---

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
````

## File: app/Http/Middleware/CheckIfBanned.php
````php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;

class CheckIfBanned
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check() && Auth::user()->is_banned) {

            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Ваш аккаунт был заблокирован администратором.',
            ]);
        }

        return $next($request);
    }
}
````

## File: app/Http/Middleware/IsAdmin.php
````php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;


class IsAdmin
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Проверяем, авторизован ли юзер и является ли он админом
        if (!Auth::check() || !Auth::user()->is_admin) {
            // Если нет, возвращаем ошибку 403 (доступ запрещен)
            abort(403, 'Доступ только для Администраторов.');
        }

        return $next($request);
    }
}
````

## File: app/Http/Requests/Auth/LoginRequest.php
````php
<?php

namespace App\Http\Requests\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        if (! Auth::attempt($this->only('email', 'password'), $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')).'|'.$this->ip());
    }
}
````

## File: app/Http/Kernel.php
````php
<?php

namespace App\Http;

use Illuminate\Foundation\Http\Kernel as HttpKernel;

class Kernel extends HttpKernel
{
    protected $middleware = [
        \Illuminate\Foundation\Http\Middleware\CheckForMaintenanceMode::class,
        \Illuminate\Foundation\Http\Middleware\ValidatePostSize::class,
        \App\Http\Middleware\TrimStrings::class,
        \Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull::class,
    ];

    protected $middlewareGroups = [
        'web' => [
            \App\Http\Middleware\EncryptCookies::class,
            \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
            \Illuminate\Session\Middleware\StartSession::class,
            \Illuminate\View\Middleware\ShareErrorsFromSession::class,
            \App\Http\Middleware\VerifyCsrfToken::class,
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
        ],

        'api' => [
            'throttle:api',
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
        ],
    ];

    protected $routeMiddleware = [
        'auth' => \Illuminate\Auth\Middleware\Authenticate::class,
        'admin' => \App\Http\Middleware\IsAdmin::class,
    ];
}
````

## File: app/Jobs/GenerateSurveyAiReportJob.php
````php
<?php

namespace App\Jobs;

use App\Models\Survey;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class GenerateSurveyAiReportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 300;

    public function __construct(
        public Survey $survey
    ) {}

    public function handle(): void
    {
        $this->survey->update([
            'ai_report_status' => 'pending',
            'ai_report_error' => null,
        ]);

        try {
            $promptData = $this->preparePromptData();

            $apiKey = config('services.openrouter.api_key');
            $model = config('services.openrouter.model');
            $apiUrl = config('services.openrouter.url');

            if (!$apiKey) {
                throw new \Exception('API ключ OpenRouter не настроен.');
            }

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $apiKey,
                'HTTP-Referer'  => config('app.url'),
                'X-Title'       => config('app.name'),
                'Content-Type'  => 'application/json',
            ])
                ->timeout(120)
                ->post($apiUrl, [
                    'model' => $model,
                    'messages' => [
                        [
                            'role' => 'system',
                            'content' => 'Вы — профессиональный аналитик. Проанализируйте предоставленные данные опроса и составьте понятный, красиво структурированный отчет на русском языке. Используйте списки и выделение важных мест. Помните что вы анализируете это для создателя этого проанализированного опроса'
                        ],
                        [
                            'role' => 'user',
                            'content' => $promptData
                        ]
                    ],
                    'temperature' => 0.7,
                ]);

            if ($response->failed()) {
                $errorResponseBody = $response->json();
                $errorMessage = $errorResponseBody['error']['message']
                    ?? $errorResponseBody['message']
                    ?? 'HTTP Error ' . $response->status();

                throw new \Exception('OpenRouter API error: ' . $errorMessage);
            }

            $responseData = $response->json();
            $aiReportText = $responseData['choices'][0]['message']['content'] ?? null;

            if (!$aiReportText) {
                throw new \Exception('Получен пустой ответ от сервиса OpenRouter.');
            }

            // Преобразуем Markdown от ИИ в красивый HTML
            $htmlReport = Str::markdown($aiReportText);

            $this->survey->update([
                'ai_report' => $htmlReport,
                'ai_report_status' => 'completed',
                'ai_report_error' => null,
            ]);

        } catch (Throwable $e) {
            Log::error('Ошибка генерации ИИ-отчета опроса #' . $this->survey->id, [
                'message' => $e->getMessage(),
            ]);

            $this->survey->update([
                'ai_report_status' => 'failed',
                'ai_report_error'  => 'Не удалось сгенерировать отчет: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Корректный сбор данных опроса для ИИ
     */
    private function preparePromptData(): string
    {
        // Загружаем вопросы, варианты и ответы
        $this->survey->load(['questions.options', 'questions.answers']);

        $totalEntries = $this->survey->entries()->count();

        $prompt = "Название опроса: {$this->survey->title}\n";
        $prompt .= "Всего участников (прохождений): {$totalEntries}\n\n";
        $prompt .= "Вопросы и результаты:\n";

        foreach ($this->survey->questions as $index => $question) {
            $num = $index + 1;
            $prompt .= "\n{$num}. Вопрос: \"{$question->title}\" (Тип: {$question->type})\n";

            // Выбор из вариантов (single_choice, multiple_choice, dropdown)
            if (in_array($question->type, ['single_choice', 'multiple_choice', 'dropdown'])) {

                if ($question->options && $question->options->isNotEmpty()) {
                    foreach ($question->options as $option) {
                        // Определяем текст варианта из доступных полей в БД
                        $optionText = $option->text
                            ?? $option->title
                            ?? $option->label
                            ?? $option->value
                            ?? $option->option_text
                            ?? ('Вариант #' . $option->id);

                        // Считаем количество ответов на этот вариант
                        $count = $question->answers->filter(function($ans) use ($option, $optionText) {
                            // Проверка по ID варианта
                            if (isset($ans->question_option_id) && $ans->question_option_id == $option->id) return true;
                            if (isset($ans->option_id) && $ans->option_id == $option->id) return true;

                            // Проверка по тексту или значению
                            $ansVal = $ans->value ?? $ans->answer ?? $ans->answer_value ?? null;
                            if ($ansVal == $optionText || $ansVal == $option->id) return true;

                            return false;
                        })->count();

                        $percent = $totalEntries > 0 ? round(($count / $totalEntries) * 100, 1) : 0;
                        $prompt .= "   - \"{$optionText}\": {$count} чел. ({$percent}%)\n";
                    }
                } else {
                    // Если нет таблицы options, группируем все ответы по фактическим значениям
                    $grouped = $question->answers->groupBy(function($ans) {
                        return $ans->value ?? $ans->answer ?? $ans->answer_value ?? 'Неуказан';
                    });

                    foreach ($grouped as $val => $answersGroup) {
                        $count = $answersGroup->count();
                        $percent = $totalEntries > 0 ? round(($count / $totalEntries) * 100, 1) : 0;
                        $prompt .= "   - \"{$val}\": {$count} чел. ({$percent}%)\n";
                    }
                }

            } else {
                // Текстовые ответы
                $textAnswers = $question->answers->map(function($ans) {
                    return $ans->value ?? $ans->answer ?? $ans->answer_value;
                })->filter()->values();

                if ($textAnswers->isNotEmpty()) {
                    $prompt .= "   - Текстовые ответы пользователей (" . $textAnswers->count() . " шт.):\n";
                    foreach ($textAnswers->take(20) as $ans) {
                        $prompt .= "     • \"{$ans}\"\n";
                    }
                } else {
                    $prompt .= "   - Ответы отсутствуют.\n";
                }
            }
        }

        return $prompt;
    }
}
````

## File: app/Models/QuestionOption.php
````php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuestionOption extends Model
{
    protected $guarded = [];
}
````

## File: app/View/Components/AppLayout.php
````php
<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class AppLayout extends Component
{
    /**
     * Get the view / contents that represents the component.
     */
    public function render(): View
    {
        return view('layouts.app');
    }
}
````

## File: app/View/Components/GuestLayout.php
````php
<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class GuestLayout extends Component
{
    /**
     * Get the view / contents that represents the component.
     */
    public function render(): View
    {
        return view('layouts.guest');
    }
}
````

## File: bootstrap/providers.php
````php
<?php

return [
    App\Providers\AppServiceProvider::class,
];
````

## File: config/app.php
````php
<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Application Name
    |--------------------------------------------------------------------------
    |
    | This value is the name of your application, which will be used when the
    | framework needs to place the application's name in a notification or
    | other UI elements where an application name needs to be displayed.
    |
    */

    'name' => env('APP_NAME', 'Laravel'),

    /*
    |--------------------------------------------------------------------------
    | Application Environment
    |--------------------------------------------------------------------------
    |
    | This value determines the "environment" your application is currently
    | running in. This may determine how you prefer to configure various
    | services the application utilizes. Set this in your ".env" file.
    |
    */

    'env' => env('APP_ENV', 'production'),

    /*
    |--------------------------------------------------------------------------
    | Application Debug Mode
    |--------------------------------------------------------------------------
    |
    | When your application is in debug mode, detailed error messages with
    | stack traces will be shown on every error that occurs within your
    | application. If disabled, a simple generic error page is shown.
    |
    */

    'debug' => (bool) env('APP_DEBUG', false),

    /*
    |--------------------------------------------------------------------------
    | Application URL
    |--------------------------------------------------------------------------
    |
    | This URL is used by the console to properly generate URLs when using
    | the Artisan command line tool. You should set this to the root of
    | the application so that it's available within Artisan commands.
    |
    */

    'url' => env('APP_URL', 'http://localhost'),

    /*
    |--------------------------------------------------------------------------
    | Application Timezone
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default timezone for your application, which
    | will be used by the PHP date and date-time functions. The timezone
    | is set to "UTC" by default as it is suitable for most use cases.
    |
    */

    'timezone' => 'Asia/Yekaterinburg',


    /*
    |--------------------------------------------------------------------------
    | Application Locale Configuration
    |--------------------------------------------------------------------------
    |
    | The application locale determines the default locale that will be used
    | by Laravel's translation / localization methods. This option can be
    | set to any locale for which you plan to have translation strings.
    |
    */

    'locale' => env('APP_LOCALE', 'ru'),

    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),

    'faker_locale' => env('APP_FAKER_LOCALE', 'en_US'),

    /*
    |--------------------------------------------------------------------------
    | Encryption Key
    |--------------------------------------------------------------------------
    |
    | This key is utilized by Laravel's encryption services and should be set
    | to a random, 32 character string to ensure that all encrypted values
    | are secure. You should do this prior to deploying the application.
    |
    */

    'cipher' => 'AES-256-CBC',

    'key' => env('APP_KEY'),

    'previous_keys' => [
        ...array_filter(
            explode(',', (string) env('APP_PREVIOUS_KEYS', ''))
        ),
    ],

    /*
    |--------------------------------------------------------------------------
    | Maintenance Mode Driver
    |--------------------------------------------------------------------------
    |
    | These configuration options determine the driver used to determine and
    | manage Laravel's "maintenance mode" status. The "cache" driver will
    | allow maintenance mode to be controlled across multiple machines.
    |
    | Supported drivers: "file", "cache"
    |
    */

    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'database'),
    ],

];
````

## File: config/auth.php
````php
<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Authentication Defaults
    |--------------------------------------------------------------------------
    |
    | This option defines the default authentication "guard" and password
    | reset "broker" for your application. You may change these values
    | as required, but they're a perfect start for most applications.
    |
    */

    'defaults' => [
        'guard' => env('AUTH_GUARD', 'web'),
        'passwords' => env('AUTH_PASSWORD_BROKER', 'users'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Authentication Guards
    |--------------------------------------------------------------------------
    |
    | Next, you may define every authentication guard for your application.
    | Of course, a great default configuration has been defined for you
    | which utilizes session storage plus the Eloquent user provider.
    |
    | All authentication guards have a user provider, which defines how the
    | users are actually retrieved out of your database or other storage
    | system used by the application. Typically, Eloquent is utilized.
    |
    | Supported: "session"
    |
    */

    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'users',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | User Providers
    |--------------------------------------------------------------------------
    |
    | All authentication guards have a user provider, which defines how the
    | users are actually retrieved out of your database or other storage
    | system used by the application. Typically, Eloquent is utilized.
    |
    | If you have multiple user tables or models you may configure multiple
    | providers to represent the model / table. These providers may then
    | be assigned to any extra authentication guards you have defined.
    |
    | Supported: "database", "eloquent"
    |
    */

    'providers' => [
        'users' => [
            'driver' => 'eloquent',
            'model' => env('AUTH_MODEL', App\Models\User::class),
        ],

        // 'users' => [
        //     'driver' => 'database',
        //     'table' => 'users',
        // ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Resetting Passwords
    |--------------------------------------------------------------------------
    |
    | These configuration options specify the behavior of Laravel's password
    | reset functionality, including the table utilized for token storage
    | and the user provider that is invoked to actually retrieve users.
    |
    | The expiry time is the number of minutes that each reset token will be
    | considered valid. This security feature keeps tokens short-lived so
    | they have less time to be guessed. You may change this as needed.
    |
    | The throttle setting is the number of seconds a user must wait before
    | generating more password reset tokens. This prevents the user from
    | quickly generating a very large amount of password reset tokens.
    |
    */

    'passwords' => [
        'users' => [
            'provider' => 'users',
            'table' => env('AUTH_PASSWORD_RESET_TOKEN_TABLE', 'password_reset_tokens'),
            'expire' => 60,
            'throttle' => 60,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Password Confirmation Timeout
    |--------------------------------------------------------------------------
    |
    | Here you may define the number of seconds before a password confirmation
    | window expires and users are asked to re-enter their password via the
    | confirmation screen. By default, the timeout lasts for three hours.
    |
    */

    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),

];
````

## File: config/cache.php
````php
<?php

use Illuminate\Support\Str;

return [

    /*
    |--------------------------------------------------------------------------
    | Default Cache Store
    |--------------------------------------------------------------------------
    |
    | This option controls the default cache store that will be used by the
    | framework. This connection is utilized if another isn't explicitly
    | specified when running a cache operation inside the application.
    |
    */

    'default' => env('CACHE_STORE', 'database'),

    /*
    |--------------------------------------------------------------------------
    | Cache Stores
    |--------------------------------------------------------------------------
    |
    | Here you may define all of the cache "stores" for your application as
    | well as their drivers. You may even define multiple stores for the
    | same cache driver to group types of items stored in your caches.
    |
    | Supported drivers: "array", "database", "file", "memcached",
    |                    "redis", "dynamodb", "octane",
    |                    "failover", "null"
    |
    */

    'stores' => [

        'array' => [
            'driver' => 'array',
            'serialize' => false,
        ],

        'database' => [
            'driver' => 'database',
            'connection' => env('DB_CACHE_CONNECTION'),
            'table' => env('DB_CACHE_TABLE', 'cache'),
            'lock_connection' => env('DB_CACHE_LOCK_CONNECTION'),
            'lock_table' => env('DB_CACHE_LOCK_TABLE'),
        ],

        'file' => [
            'driver' => 'file',
            'path' => storage_path('framework/cache/data'),
            'lock_path' => storage_path('framework/cache/data'),
        ],

        'memcached' => [
            'driver' => 'memcached',
            'persistent_id' => env('MEMCACHED_PERSISTENT_ID'),
            'sasl' => [
                env('MEMCACHED_USERNAME'),
                env('MEMCACHED_PASSWORD'),
            ],
            'options' => [
                // Memcached::OPT_CONNECT_TIMEOUT => 2000,
            ],
            'servers' => [
                [
                    'host' => env('MEMCACHED_HOST', '127.0.0.1'),
                    'port' => env('MEMCACHED_PORT', 11211),
                    'weight' => 100,
                ],
            ],
        ],

        'redis' => [
            'driver' => 'redis',
            'connection' => env('REDIS_CACHE_CONNECTION', 'cache'),
            'lock_connection' => env('REDIS_CACHE_LOCK_CONNECTION', 'default'),
        ],

        'dynamodb' => [
            'driver' => 'dynamodb',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
            'table' => env('DYNAMODB_CACHE_TABLE', 'cache'),
            'endpoint' => env('DYNAMODB_ENDPOINT'),
        ],

        'octane' => [
            'driver' => 'octane',
        ],

        'failover' => [
            'driver' => 'failover',
            'stores' => [
                'database',
                'array',
            ],
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Cache Key Prefix
    |--------------------------------------------------------------------------
    |
    | When utilizing the APC, database, memcached, Redis, and DynamoDB cache
    | stores, there might be other applications using the same cache. For
    | that reason, you may prefix every cache key to avoid collisions.
    |
    */

    'prefix' => env('CACHE_PREFIX', Str::slug((string) env('APP_NAME', 'laravel')).'-cache-'),

];
````

## File: config/database.php
````php
<?php

use Illuminate\Support\Str;

return [

    /*
    |--------------------------------------------------------------------------
    | Default Database Connection Name
    |--------------------------------------------------------------------------
    |
    | Here you may specify which of the database connections below you wish
    | to use as your default connection for database operations. This is
    | the connection which will be utilized unless another connection
    | is explicitly specified when you execute a query / statement.
    |
    */

    'default' => env('DB_CONNECTION', 'sqlite'),

    /*
    |--------------------------------------------------------------------------
    | Database Connections
    |--------------------------------------------------------------------------
    |
    | Below are all of the database connections defined for your application.
    | An example configuration is provided for each database system which
    | is supported by Laravel. You're free to add / remove connections.
    |
    */

    'connections' => [

        'sqlite' => [
            'driver' => 'sqlite',
            'url' => env('DB_URL'),
            'database' => env('DB_DATABASE', database_path('database.sqlite')),
            'prefix' => '',
            'foreign_key_constraints' => env('DB_FOREIGN_KEYS', true),
            'busy_timeout' => null,
            'journal_mode' => null,
            'synchronous' => null,
            'transaction_mode' => 'DEFERRED',
        ],

        'mysql' => [
            'driver' => 'mysql',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '3306'),
            'database' => env('DB_DATABASE', 'laravel'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => env('DB_CHARSET', 'utf8mb4'),
            'collation' => env('DB_COLLATION', 'utf8mb4_unicode_ci'),
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

        'mariadb' => [
            'driver' => 'mariadb',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '3306'),
            'database' => env('DB_DATABASE', 'laravel'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => env('DB_CHARSET', 'utf8mb4'),
            'collation' => env('DB_COLLATION', 'utf8mb4_unicode_ci'),
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

        'pgsql' => [
            'driver' => 'pgsql',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '5432'),
            'database' => env('DB_DATABASE', 'laravel'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'charset' => env('DB_CHARSET', 'utf8'),
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => 'public',
            'sslmode' => 'prefer',
        ],

        'sqlsrv' => [
            'driver' => 'sqlsrv',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', 'localhost'),
            'port' => env('DB_PORT', '1433'),
            'database' => env('DB_DATABASE', 'laravel'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'charset' => env('DB_CHARSET', 'utf8'),
            'prefix' => '',
            'prefix_indexes' => true,
            // 'encrypt' => env('DB_ENCRYPT', 'yes'),
            // 'trust_server_certificate' => env('DB_TRUST_SERVER_CERTIFICATE', 'false'),
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Migration Repository Table
    |--------------------------------------------------------------------------
    |
    | This table keeps track of all the migrations that have already run for
    | your application. Using this information, we can determine which of
    | the migrations on disk haven't actually been run on the database.
    |
    */

    'migrations' => [
        'table' => 'migrations',
        'update_date_on_publish' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Redis Databases
    |--------------------------------------------------------------------------
    |
    | Redis is an open source, fast, and advanced key-value store that also
    | provides a richer body of commands than a typical key-value system
    | such as Memcached. You may define your connection settings here.
    |
    */

    'redis' => [

        'client' => env('REDIS_CLIENT', 'phpredis'),

        'options' => [
            'cluster' => env('REDIS_CLUSTER', 'redis'),
            'prefix' => env('REDIS_PREFIX', Str::slug((string) env('APP_NAME', 'laravel')).'-database-'),
            'persistent' => env('REDIS_PERSISTENT', false),
        ],

        'default' => [
            'url' => env('REDIS_URL'),
            'host' => env('REDIS_HOST', '127.0.0.1'),
            'username' => env('REDIS_USERNAME'),
            'password' => env('REDIS_PASSWORD'),
            'port' => env('REDIS_PORT', '6379'),
            'database' => env('REDIS_DB', '0'),
            'max_retries' => env('REDIS_MAX_RETRIES', 3),
            'backoff_algorithm' => env('REDIS_BACKOFF_ALGORITHM', 'decorrelated_jitter'),
            'backoff_base' => env('REDIS_BACKOFF_BASE', 100),
            'backoff_cap' => env('REDIS_BACKOFF_CAP', 1000),
        ],

        'cache' => [
            'url' => env('REDIS_URL'),
            'host' => env('REDIS_HOST', '127.0.0.1'),
            'username' => env('REDIS_USERNAME'),
            'password' => env('REDIS_PASSWORD'),
            'port' => env('REDIS_PORT', '6379'),
            'database' => env('REDIS_CACHE_DB', '1'),
            'max_retries' => env('REDIS_MAX_RETRIES', 3),
            'backoff_algorithm' => env('REDIS_BACKOFF_ALGORITHM', 'decorrelated_jitter'),
            'backoff_base' => env('REDIS_BACKOFF_BASE', 100),
            'backoff_cap' => env('REDIS_BACKOFF_CAP', 1000),
        ],

    ],

];
````

## File: config/logging.php
````php
<?php

use Monolog\Handler\NullHandler;
use Monolog\Handler\StreamHandler;
use Monolog\Handler\SyslogUdpHandler;
use Monolog\Processor\PsrLogMessageProcessor;

return [

    /*
    |--------------------------------------------------------------------------
    | Default Log Channel
    |--------------------------------------------------------------------------
    |
    | This option defines the default log channel that is utilized to write
    | messages to your logs. The value provided here should match one of
    | the channels present in the list of "channels" configured below.
    |
    */

    'default' => env('LOG_CHANNEL', 'stack'),

    /*
    |--------------------------------------------------------------------------
    | Deprecations Log Channel
    |--------------------------------------------------------------------------
    |
    | This option controls the log channel that should be used to log warnings
    | regarding deprecated PHP and library features. This allows you to get
    | your application ready for upcoming major versions of dependencies.
    |
    */

    'deprecations' => [
        'channel' => env('LOG_DEPRECATIONS_CHANNEL', 'null'),
        'trace' => env('LOG_DEPRECATIONS_TRACE', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Log Channels
    |--------------------------------------------------------------------------
    |
    | Here you may configure the log channels for your application. Laravel
    | utilizes the Monolog PHP logging library, which includes a variety
    | of powerful log handlers and formatters that you're free to use.
    |
    | Available drivers: "single", "daily", "slack", "syslog",
    |                    "errorlog", "monolog", "custom", "stack"
    |
    */

    'channels' => [

        'stack' => [
            'driver' => 'stack',
            'channels' => explode(',', (string) env('LOG_STACK', 'single')),
            'ignore_exceptions' => false,
        ],

        'single' => [
            'driver' => 'single',
            'path' => storage_path('logs/laravel.log'),
            'level' => env('LOG_LEVEL', 'debug'),
            'replace_placeholders' => true,
        ],

        'daily' => [
            'driver' => 'daily',
            'path' => storage_path('logs/laravel.log'),
            'level' => env('LOG_LEVEL', 'debug'),
            'days' => env('LOG_DAILY_DAYS', 14),
            'replace_placeholders' => true,
        ],

        'slack' => [
            'driver' => 'slack',
            'url' => env('LOG_SLACK_WEBHOOK_URL'),
            'username' => env('LOG_SLACK_USERNAME', 'Laravel Log'),
            'emoji' => env('LOG_SLACK_EMOJI', ':boom:'),
            'level' => env('LOG_LEVEL', 'critical'),
            'replace_placeholders' => true,
        ],

        'papertrail' => [
            'driver' => 'monolog',
            'level' => env('LOG_LEVEL', 'debug'),
            'handler' => env('LOG_PAPERTRAIL_HANDLER', SyslogUdpHandler::class),
            'handler_with' => [
                'host' => env('PAPERTRAIL_URL'),
                'port' => env('PAPERTRAIL_PORT'),
                'connectionString' => 'tls://'.env('PAPERTRAIL_URL').':'.env('PAPERTRAIL_PORT'),
            ],
            'processors' => [PsrLogMessageProcessor::class],
        ],

        'stderr' => [
            'driver' => 'monolog',
            'level' => env('LOG_LEVEL', 'debug'),
            'handler' => StreamHandler::class,
            'handler_with' => [
                'stream' => 'php://stderr',
            ],
            'formatter' => env('LOG_STDERR_FORMATTER'),
            'processors' => [PsrLogMessageProcessor::class],
        ],

        'syslog' => [
            'driver' => 'syslog',
            'level' => env('LOG_LEVEL', 'debug'),
            'facility' => env('LOG_SYSLOG_FACILITY', LOG_USER),
            'replace_placeholders' => true,
        ],

        'errorlog' => [
            'driver' => 'errorlog',
            'level' => env('LOG_LEVEL', 'debug'),
            'replace_placeholders' => true,
        ],

        'null' => [
            'driver' => 'monolog',
            'handler' => NullHandler::class,
        ],

        'emergency' => [
            'path' => storage_path('logs/laravel.log'),
        ],

    ],

];
````

## File: config/mail.php
````php
<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Mailer
    |--------------------------------------------------------------------------
    |
    | This option controls the default mailer that is used to send all email
    | messages unless another mailer is explicitly specified when sending
    | the message. All additional mailers can be configured within the
    | "mailers" array. Examples of each type of mailer are provided.
    |
    */

    'default' => env('MAIL_MAILER', 'log'),

    /*
    |--------------------------------------------------------------------------
    | Mailer Configurations
    |--------------------------------------------------------------------------
    |
    | Here you may configure all of the mailers used by your application plus
    | their respective settings. Several examples have been configured for
    | you and you are free to add your own as your application requires.
    |
    | Laravel supports a variety of mail "transport" drivers that can be used
    | when delivering an email. You may specify which one you're using for
    | your mailers below. You may also add additional mailers if needed.
    |
    | Supported: "smtp", "sendmail", "mailgun", "ses", "ses-v2",
    |            "postmark", "resend", "log", "array",
    |            "failover", "roundrobin"
    |
    */

    'mailers' => [

        'smtp' => [
            'transport' => 'smtp',
            'scheme' => env('MAIL_SCHEME'),
            'url' => env('MAIL_URL'),
            'host' => env('MAIL_HOST', '127.0.0.1'),
            'port' => env('MAIL_PORT', 2525),
            'username' => env('MAIL_USERNAME'),
            'password' => env('MAIL_PASSWORD'),
            'timeout' => null,
            'local_domain' => env('MAIL_EHLO_DOMAIN', parse_url((string) env('APP_URL', 'http://localhost'), PHP_URL_HOST)),
        ],

        'ses' => [
            'transport' => 'ses',
        ],

        'postmark' => [
            'transport' => 'postmark',
            // 'message_stream_id' => env('POSTMARK_MESSAGE_STREAM_ID'),
            // 'client' => [
            //     'timeout' => 5,
            // ],
        ],

        'resend' => [
            'transport' => 'resend',
        ],

        'sendmail' => [
            'transport' => 'sendmail',
            'path' => env('MAIL_SENDMAIL_PATH', '/usr/sbin/sendmail -bs -i'),
        ],

        'log' => [
            'transport' => 'log',
            'channel' => env('MAIL_LOG_CHANNEL'),
        ],

        'array' => [
            'transport' => 'array',
        ],

        'failover' => [
            'transport' => 'failover',
            'mailers' => [
                'smtp',
                'log',
            ],
            'retry_after' => 60,
        ],

        'roundrobin' => [
            'transport' => 'roundrobin',
            'mailers' => [
                'ses',
                'postmark',
            ],
            'retry_after' => 60,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Global "From" Address
    |--------------------------------------------------------------------------
    |
    | You may wish for all emails sent by your application to be sent from
    | the same address. Here you may specify a name and address that is
    | used globally for all emails that are sent by your application.
    |
    */

    'from' => [
        'address' => env('MAIL_FROM_ADDRESS', 'hello@example.com'),
        'name' => env('MAIL_FROM_NAME', 'Example'),
    ],

];
````

## File: config/queue.php
````php
<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Queue Connection Name
    |--------------------------------------------------------------------------
    |
    | Laravel's queue supports a variety of backends via a single, unified
    | API, giving you convenient access to each backend using identical
    | syntax for each. The default queue connection is defined below.
    |
    */

    'default' => env('QUEUE_CONNECTION', 'database'),

    /*
    |--------------------------------------------------------------------------
    | Queue Connections
    |--------------------------------------------------------------------------
    |
    | Here you may configure the connection options for every queue backend
    | used by your application. An example configuration is provided for
    | each backend supported by Laravel. You're also free to add more.
    |
    | Drivers: "sync", "database", "beanstalkd", "sqs", "redis",
    |          "deferred", "background", "failover", "null"
    |
    */

    'connections' => [

        'sync' => [
            'driver' => 'sync',
        ],

        'database' => [
            'driver' => 'database',
            'connection' => env('DB_QUEUE_CONNECTION'),
            'table' => env('DB_QUEUE_TABLE', 'jobs'),
            'queue' => env('DB_QUEUE', 'default'),
            'retry_after' => (int) env('DB_QUEUE_RETRY_AFTER', 90),
            'after_commit' => false,
        ],

        'beanstalkd' => [
            'driver' => 'beanstalkd',
            'host' => env('BEANSTALKD_QUEUE_HOST', 'localhost'),
            'queue' => env('BEANSTALKD_QUEUE', 'default'),
            'retry_after' => (int) env('BEANSTALKD_QUEUE_RETRY_AFTER', 90),
            'block_for' => 0,
            'after_commit' => false,
        ],

        'sqs' => [
            'driver' => 'sqs',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'prefix' => env('SQS_PREFIX', 'https://sqs.us-east-1.amazonaws.com/your-account-id'),
            'queue' => env('SQS_QUEUE', 'default'),
            'suffix' => env('SQS_SUFFIX'),
            'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
            'after_commit' => false,
        ],

        'redis' => [
            'driver' => 'redis',
            'connection' => env('REDIS_QUEUE_CONNECTION', 'default'),
            'queue' => env('REDIS_QUEUE', 'default'),
            'retry_after' => (int) env('REDIS_QUEUE_RETRY_AFTER', 90),
            'block_for' => null,
            'after_commit' => false,
        ],

        'deferred' => [
            'driver' => 'deferred',
        ],

        'background' => [
            'driver' => 'background',
        ],

        'failover' => [
            'driver' => 'failover',
            'connections' => [
                'database',
                'deferred',
            ],
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Job Batching
    |--------------------------------------------------------------------------
    |
    | The following options configure the database and table that store job
    | batching information. These options can be updated to any database
    | connection and table which has been defined by your application.
    |
    */

    'batching' => [
        'database' => env('DB_CONNECTION', 'sqlite'),
        'table' => 'job_batches',
    ],

    /*
    |--------------------------------------------------------------------------
    | Failed Queue Jobs
    |--------------------------------------------------------------------------
    |
    | These options configure the behavior of failed queue job logging so you
    | can control how and where failed jobs are stored. Laravel ships with
    | support for storing failed jobs in a simple file or in a database.
    |
    | Supported drivers: "database-uuids", "dynamodb", "file", "null"
    |
    */

    'failed' => [
        'driver' => env('QUEUE_FAILED_DRIVER', 'database-uuids'),
        'database' => env('DB_CONNECTION', 'sqlite'),
        'table' => 'failed_jobs',
    ],

];
````

## File: config/session.php
````php
<?php

use Illuminate\Support\Str;

return [

    /*
    |--------------------------------------------------------------------------
    | Default Session Driver
    |--------------------------------------------------------------------------
    |
    | This option determines the default session driver that is utilized for
    | incoming requests. Laravel supports a variety of storage options to
    | persist session data. Database storage is a great default choice.
    |
    | Supported: "file", "cookie", "database", "memcached",
    |            "redis", "dynamodb", "array"
    |
    */

    'driver' => env('SESSION_DRIVER', 'database'),

    /*
    |--------------------------------------------------------------------------
    | Session Lifetime
    |--------------------------------------------------------------------------
    |
    | Here you may specify the number of minutes that you wish the session
    | to be allowed to remain idle before it expires. If you want them
    | to expire immediately when the browser is closed then you may
    | indicate that via the expire_on_close configuration option.
    |
    */

    'lifetime' => (int) env('SESSION_LIFETIME', 120),

    'expire_on_close' => env('SESSION_EXPIRE_ON_CLOSE', false),

    /*
    |--------------------------------------------------------------------------
    | Session Encryption
    |--------------------------------------------------------------------------
    |
    | This option allows you to easily specify that all of your session data
    | should be encrypted before it's stored. All encryption is performed
    | automatically by Laravel and you may use the session like normal.
    |
    */

    'encrypt' => env('SESSION_ENCRYPT', false),

    /*
    |--------------------------------------------------------------------------
    | Session File Location
    |--------------------------------------------------------------------------
    |
    | When utilizing the "file" session driver, the session files are placed
    | on disk. The default storage location is defined here; however, you
    | are free to provide another location where they should be stored.
    |
    */

    'files' => storage_path('framework/sessions'),

    /*
    |--------------------------------------------------------------------------
    | Session Database Connection
    |--------------------------------------------------------------------------
    |
    | When using the "database" or "redis" session drivers, you may specify a
    | connection that should be used to manage these sessions. This should
    | correspond to a connection in your database configuration options.
    |
    */

    'connection' => env('SESSION_CONNECTION'),

    /*
    |--------------------------------------------------------------------------
    | Session Database Table
    |--------------------------------------------------------------------------
    |
    | When using the "database" session driver, you may specify the table to
    | be used to store sessions. Of course, a sensible default is defined
    | for you; however, you're welcome to change this to another table.
    |
    */

    'table' => env('SESSION_TABLE', 'sessions'),

    /*
    |--------------------------------------------------------------------------
    | Session Cache Store
    |--------------------------------------------------------------------------
    |
    | When using one of the framework's cache driven session backends, you may
    | define the cache store which should be used to store the session data
    | between requests. This must match one of your defined cache stores.
    |
    | Affects: "dynamodb", "memcached", "redis"
    |
    */

    'store' => env('SESSION_STORE'),

    /*
    |--------------------------------------------------------------------------
    | Session Sweeping Lottery
    |--------------------------------------------------------------------------
    |
    | Some session drivers must manually sweep their storage location to get
    | rid of old sessions from storage. Here are the chances that it will
    | happen on a given request. By default, the odds are 2 out of 100.
    |
    */

    'lottery' => [2, 100],

    /*
    |--------------------------------------------------------------------------
    | Session Cookie Name
    |--------------------------------------------------------------------------
    |
    | Here you may change the name of the session cookie that is created by
    | the framework. Typically, you should not need to change this value
    | since doing so does not grant a meaningful security improvement.
    |
    */

    'cookie' => env(
        'SESSION_COOKIE',
        Str::slug((string) env('APP_NAME', 'laravel')).'-session'
    ),

    /*
    |--------------------------------------------------------------------------
    | Session Cookie Path
    |--------------------------------------------------------------------------
    |
    | The session cookie path determines the path for which the cookie will
    | be regarded as available. Typically, this will be the root path of
    | your application, but you're free to change this when necessary.
    |
    */

    'path' => env('SESSION_PATH', '/'),

    /*
    |--------------------------------------------------------------------------
    | Session Cookie Domain
    |--------------------------------------------------------------------------
    |
    | This value determines the domain and subdomains the session cookie is
    | available to. By default, the cookie will be available to the root
    | domain and all subdomains. Typically, this shouldn't be changed.
    |
    */

    'domain' => env('SESSION_DOMAIN'),

    /*
    |--------------------------------------------------------------------------
    | HTTPS Only Cookies
    |--------------------------------------------------------------------------
    |
    | By setting this option to true, session cookies will only be sent back
    | to the server if the browser has a HTTPS connection. This will keep
    | the cookie from being sent to you when it can't be done securely.
    |
    */

    'secure' => env('SESSION_SECURE_COOKIE'),

    /*
    |--------------------------------------------------------------------------
    | HTTP Access Only
    |--------------------------------------------------------------------------
    |
    | Setting this value to true will prevent JavaScript from accessing the
    | value of the cookie and the cookie will only be accessible through
    | the HTTP protocol. It's unlikely you should disable this option.
    |
    */

    'http_only' => env('SESSION_HTTP_ONLY', true),

    /*
    |--------------------------------------------------------------------------
    | Same-Site Cookies
    |--------------------------------------------------------------------------
    |
    | This option determines how your cookies behave when cross-site requests
    | take place, and can be used to mitigate CSRF attacks. By default, we
    | will set this value to "lax" to permit secure cross-site requests.
    |
    | See: https://developer.mozilla.org/en-US/docs/Web/HTTP/Headers/Set-Cookie#samesitesamesite-value
    |
    | Supported: "lax", "strict", "none", null
    |
    */

    'same_site' => env('SESSION_SAME_SITE', 'lax'),

    /*
    |--------------------------------------------------------------------------
    | Partitioned Cookies
    |--------------------------------------------------------------------------
    |
    | Setting this value to true will tie the cookie to the top-level site for
    | a cross-site context. Partitioned cookies are accepted by the browser
    | when flagged "secure" and the Same-Site attribute is set to "none".
    |
    */

    'partitioned' => env('SESSION_PARTITIONED_COOKIE', false),

];
````

## File: database/factories/UserFactory.php
````php
<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
````

## File: database/migrations/0001_01_01_000000_create_users_table.php
````php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('avatar_path')->nullable();
            $table->boolean('is_admin')->default(false);
            $table->boolean('is_banned')->default(false);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
````

## File: database/migrations/0001_01_01_000001_create_cache_table.php
````php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('cache', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->mediumText('value');
            $table->integer('expiration');
        });

        Schema::create('cache_locks', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->string('owner');
            $table->integer('expiration');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cache');
        Schema::dropIfExists('cache_locks');
    }
};
````

## File: database/migrations/2025_11_24_111549_create_surveys_table.php
````php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up() : void
    {
        Schema::create('surveys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade'); // Автор
            $table->string('title');
            $table->string('access_type')->default('public'); // public, registered, link
            $table->dateTime('start_date')->nullable();
            $table->dateTime('end_date')->nullable();
            $table->boolean('is_infinite')->default(false); // Вечный опрос
            $table->unsignedInteger('views')->default(0); // <-- Количество просмотров
            $table->boolean('is_blocked')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('surveys');
    }
};
````

## File: database/migrations/2025_11_24_111552_create_questions_table.php
````php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('survey_id')->constrained()->onDelete('cascade');
            $table->string('title');
            $table->string('image_path')->nullable();
            $table->string('type'); // single_choice, text_input, etc.
            $table->boolean('is_required')->default(false);
            $table->integer('order')->default(0); // Порядок вопроса
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('questions');
    }
};
````

## File: database/migrations/2025_11_24_111557_create_question_options_table.php
````php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up() : void
    {
        Schema::create('question_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained()->onDelete('cascade');
            $table->string('option_text');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('question_options');
    }
};
````

## File: database/migrations/2025_11_25_135028_create_survey_entries_table.php
````php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::create('survey_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('survey_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->nullable()->constrained(); // Nullable, так как могут проходить гости
            $table->integer('duration')->nullable(); // <-- Время в секундах
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('survey_entries');
    }
};
````

## File: database/migrations/2025_11_25_136030_create_question_answers_table.php
````php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::create('question_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('survey_entry_id')->constrained()->onDelete('cascade');
            $table->foreignId('question_id')->constrained()->onDelete('cascade');
            // Здесь храним либо текст ответа, либо ID выбранной опции, либо путь к файлу
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('question_answers');
    }
};
````

## File: database/migrations/2026_09_25_170416_add_ai_report_fields_to_surveys_table.php
````php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surveys', function (Blueprint $table) {
            $table->longText('ai_report')->nullable()->after('is_blocked');
            $table->string('ai_report_status')->default('idle')->after('ai_report'); // idle, pending, completed, failed
            $table->text('ai_report_error')->nullable()->after('ai_report_status');
        });
    }

    public function down(): void
    {
        Schema::table('surveys', function (Blueprint $table) {
            $table->dropColumn(['ai_report', 'ai_report_status', 'ai_report_error']);
        });
    }
};
````

## File: database/migrations/2026_09_25_172009_create_jobs_table.php
````php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('jobs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('queue')->index();
            $table->longText('payload');
            $table->unsignedTinyInteger('attempts');
            $table->unsignedInteger('reserved_at')->nullable();
            $table->unsignedInteger('available_at');
            $table->unsignedInteger('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jobs');
    }
};
````

## File: database/.gitignore
````
*.sqlite*
````

## File: public/.htaccess
````
<IfModule mod_rewrite.c>
    <IfModule mod_negotiation.c>
        Options -MultiViews -Indexes
    </IfModule>

    RewriteEngine On

    # Handle Authorization Header
    RewriteCond %{HTTP:Authorization} .
    RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]

    # Handle X-XSRF-Token Header
    RewriteCond %{HTTP:x-xsrf-token} .
    RewriteRule .* - [E=HTTP_X_XSRF_TOKEN:%{HTTP:X-XSRF-Token}]

    # Redirect Trailing Slashes If Not A Folder...
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_URI} (.+)/$
    RewriteRule ^ %1 [L,R=301]

    # Send Requests To Front Controller...
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteRule ^ index.php [L]
</IfModule>
````

## File: public/index.php
````php
<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
````

## File: public/robots.txt
````
User-agent: *
Disallow:
````

## File: resources/js/bootstrap.js
````javascript
import axios from 'axios';
window.axios = axios;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
````

## File: routes/auth.php
````php
<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\VerifyEmailController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('register', [RegisteredUserController::class, 'create'])
        ->name('register');

    Route::post('register', [RegisteredUserController::class, 'store']);

    Route::get('login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');

    Route::post('login', [AuthenticatedSessionController::class, 'store']);

    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])
        ->name('password.request');

    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
        ->name('password.email');

    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])
        ->name('password.reset');

    Route::post('reset-password', [NewPasswordController::class, 'store'])
        ->name('password.store');
});

Route::middleware('auth')->group(function () {
    Route::get('verify-email', EmailVerificationPromptController::class)
        ->name('verification.notice');

    Route::get('verify-email/{id}/{hash}', VerifyEmailController::class)
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');

    Route::post('email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    Route::get('confirm-password', [ConfirmablePasswordController::class, 'show'])
        ->name('password.confirm');

    Route::post('confirm-password', [ConfirmablePasswordController::class, 'store']);

    Route::put('password', [PasswordController::class, 'update'])->name('password.update');

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});
````

## File: routes/console.php
````php
<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
````

## File: tests/Feature/Auth/AuthenticationTest.php
````php
<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }
}
````

## File: tests/Feature/Auth/EmailVerificationTest.php
````php
<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_verification_screen_can_be_rendered(): void
    {
        $user = User::factory()->unverified()->create();

        $response = $this->actingAs($user)->get('/verify-email');

        $response->assertStatus(200);
    }

    public function test_email_can_be_verified(): void
    {
        $user = User::factory()->unverified()->create();

        Event::fake();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );

        $response = $this->actingAs($user)->get($verificationUrl);

        Event::assertDispatched(Verified::class);
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $response->assertRedirect(route('dashboard', absolute: false).'?verified=1');
    }

    public function test_email_is_not_verified_with_invalid_hash(): void
    {
        $user = User::factory()->unverified()->create();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1('wrong-email')]
        );

        $this->actingAs($user)->get($verificationUrl);

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }
}
````

## File: tests/Feature/Auth/PasswordConfirmationTest.php
````php
<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PasswordConfirmationTest extends TestCase
{
    use RefreshDatabase;

    public function test_confirm_password_screen_can_be_rendered(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/confirm-password');

        $response->assertStatus(200);
    }

    public function test_password_can_be_confirmed(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/confirm-password', [
            'password' => 'password',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();
    }

    public function test_password_is_not_confirmed_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/confirm-password', [
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors();
    }
}
````

## File: tests/Feature/Auth/PasswordResetTest.php
````php
<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_password_link_screen_can_be_rendered(): void
    {
        $response = $this->get('/forgot-password');

        $response->assertStatus(200);
    }

    public function test_reset_password_link_can_be_requested(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_reset_password_screen_can_be_rendered(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
            $response = $this->get('/reset-password/'.$notification->token);

            $response->assertStatus(200);

            return true;
        });
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $response = $this->post('/reset-password', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'password',
                'password_confirmation' => 'password',
            ]);

            $response
                ->assertSessionHasNoErrors()
                ->assertRedirect(route('login'));

            return true;
        });
    }
}
````

## File: tests/Feature/Auth/PasswordUpdateTest.php
````php
<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertTrue(Hash::check('new-password', $user->refresh()->password));
    }

    public function test_correct_password_must_be_provided_to_update_password(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'wrong-password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('updatePassword', 'current_password')
            ->assertRedirect('/profile');
    }
}
````

## File: tests/Feature/Auth/RegistrationTest.php
````php
<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }
}
````

## File: tests/Feature/ExampleTest.php
````php
<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }
}
````

## File: tests/Feature/ProfileTest.php
````php
<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }
}
````

## File: tests/Unit/ExampleTest.php
````php
<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_that_true_is_true(): void
    {
        $this->assertTrue(true);
    }
}
````

## File: tests/TestCase.php
````php
<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    //
}
````

## File: .editorconfig
````
root = true

[*]
charset = utf-8
end_of_line = lf
indent_size = 4
indent_style = space
insert_final_newline = true
trim_trailing_whitespace = true

[*.md]
trim_trailing_whitespace = false

[*.{yml,yaml}]
indent_size = 2

[compose.yaml]
indent_size = 4
````

## File: .env.example
````
APP_NAME=Laravel
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost

APP_LOCALE=en
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=en_US

APP_MAINTENANCE_DRIVER=file
# APP_MAINTENANCE_STORE=database

# PHP_CLI_SERVER_WORKERS=4

BCRYPT_ROUNDS=12

LOG_CHANNEL=stack
LOG_STACK=single
LOG_DEPRECATIONS_CHANNEL=null
LOG_LEVEL=debug

DB_CONNECTION=sqlite
# DB_HOST=127.0.0.1
# DB_PORT=3306
# DB_DATABASE=laravel
# DB_USERNAME=root
# DB_PASSWORD=

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null

BROADCAST_CONNECTION=log
FILESYSTEM_DISK=local
QUEUE_CONNECTION=database

CACHE_STORE=database
# CACHE_PREFIX=

MEMCACHED_HOST=127.0.0.1

REDIS_CLIENT=phpredis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

MAIL_MAILER=log
MAIL_SCHEME=null
MAIL_HOST=127.0.0.1
MAIL_PORT=2525
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_FROM_ADDRESS="hello@example.com"
MAIL_FROM_NAME="${APP_NAME}"

AWS_ACCESS_KEY_ID=
AWS_SECRET_ACCESS_KEY=
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=
AWS_USE_PATH_STYLE_ENDPOINT=false

VITE_APP_NAME="${APP_NAME}"
````

## File: .gitattributes
````
* text=auto eol=lf

*.blade.php diff=html
*.css diff=css
*.html diff=html
*.md diff=markdown
*.php diff=php

/.github export-ignore
CHANGELOG.md export-ignore
.styleci.yml export-ignore
````

## File: artisan
````
#!/usr/bin/env php
<?php

use Illuminate\Foundation\Application;
use Symfony\Component\Console\Input\ArgvInput;

define('LARAVEL_START', microtime(true));

// Register the Composer autoloader...
require __DIR__.'/vendor/autoload.php';

// Bootstrap Laravel and handle the command...
/** @var Application $app */
$app = require_once __DIR__.'/bootstrap/app.php';

$status = $app->handleCommand(new ArgvInput);

exit($status);
````

## File: composer.json
````json
{
    "$schema": "https://getcomposer.org/schema.json",
    "name": "laravel/laravel",
    "type": "project",
    "description": "The skeleton application for the Laravel framework.",
    "keywords": ["laravel", "framework"],
    "license": "MIT",
    "require": {
        "php": "^8.2",
        "barryvdh/laravel-dompdf": "^3.1",
        "laravel/framework": "^12.0",
        "laravel/tinker": "^2.10.1",
        "maatwebsite/excel": "^3.1"
    },
    "require-dev": {
        "fakerphp/faker": "^1.23",
        "laravel/breeze": "^2.3",
        "laravel/pail": "^1.2.2",
        "laravel/pint": "^1.24",
        "laravel/sail": "^1.41",
        "mockery/mockery": "^1.6",
        "nunomaduro/collision": "^8.6",
        "phpunit/phpunit": "^11.5.3"
    },
    "autoload": {
        "psr-4": {
            "App\\": "app/",
            "Database\\Factories\\": "database/factories/",
            "Database\\Seeders\\": "database/seeders/"
        }
    },
    "autoload-dev": {
        "psr-4": {
            "Tests\\": "tests/"
        }
    },
    "scripts": {
        "setup": [
            "composer install",
            "@php -r \"file_exists('.env') || copy('.env.example', '.env');\"",
            "@php artisan key:generate",
            "@php artisan migrate --force",
            "npm install",
            "npm run build"
        ],
        "dev": [
            "Composer\\Config::disableProcessTimeout",
            "npx concurrently -c \"#93c5fd,#c4b5fd,#fb7185,#fdba74\" \"php artisan serve\" \"php artisan queue:listen --tries=1\" \"php artisan pail --timeout=0\" \"npm run dev\" --names=server,queue,logs,vite --kill-others"
        ],
        "test": [
            "@php artisan config:clear --ansi",
            "@php artisan test"
        ],
        "post-autoload-dump": [
            "Illuminate\\Foundation\\ComposerScripts::postAutoloadDump",
            "@php artisan package:discover --ansi"
        ],
        "post-update-cmd": [
            "@php artisan vendor:publish --tag=laravel-assets --ansi --force"
        ],
        "post-root-package-install": [
            "@php -r \"file_exists('.env') || copy('.env.example', '.env');\""
        ],
        "post-create-project-cmd": [
            "@php artisan key:generate --ansi",
            "@php -r \"file_exists('database/database.sqlite') || touch('database/database.sqlite');\"",
            "@php artisan migrate --graceful --ansi"
        ],
        "pre-package-uninstall": [
            "Illuminate\\Foundation\\ComposerScripts::prePackageUninstall"
        ]
    },
    "extra": {
        "laravel": {
            "dont-discover": []
        }
    },
    "config": {
        "optimize-autoloader": true,
        "preferred-install": "dist",
        "sort-packages": true,
        "allow-plugins": {
            "pestphp/pest-plugin": true,
            "php-http/discovery": true
        }
    },
    "minimum-stability": "stable",
    "prefer-stable": true
}
````

## File: laravel-project.md
````markdown
This file is a merged representation of a subset of the codebase, containing files not matching ignore patterns, combined into a single document by Repomix.

# File Summary

## Purpose
This file contains a packed representation of a subset of the repository's contents that is considered the most important context.
It is designed to be easily consumable by AI systems for analysis, code review,
or other automated processes.

## File Format
The content is organized as follows:
1. This summary section
2. Repository information
3. Directory structure
4. Repository files (if enabled)
5. Multiple file entries, each consisting of:
  a. A header with the file path (## File: path/to/file)
  b. The full contents of the file in a code block

## Usage Guidelines
- This file should be treated as read-only. Any changes should be made to the
  original repository files, not this packed version.
- When processing this file, use the file path to distinguish
  between different files in the repository.
- Be aware that this file may contain sensitive information. Handle it with
  the same level of security as you would the original repository.

## Notes
- Some files may have been excluded based on .gitignore rules and Repomix's configuration
- Binary files are not included in this packed representation. Please refer to the Repository Structure section for a complete list of file paths, including binary files
- Files matching these patterns are excluded: storage/**, public/build/**, bootstrap/cache/**
- Files matching patterns in .gitignore are excluded
- Files matching default ignore patterns are excluded
- Files are sorted by Git change count (files with more changes are at the bottom)

# Directory Structure
```
app/
  Exports/
    SurveyFullExport.php
    SurveyRawSheet.php
    SurveySummarySheet.php
  Http/
    Controllers/
      Auth/
        AuthenticatedSessionController.php
        ConfirmablePasswordController.php
        EmailVerificationNotificationController.php
        EmailVerificationPromptController.php
        NewPasswordController.php
        PasswordController.php
        PasswordResetLinkController.php
        RegisteredUserController.php
        VerifyEmailController.php
      AdminController.php
      Controller.php
      ProfileController.php
      SurveyAiReportController.php
      SurveyController.php
    Middleware/
      CheckIfBanned.php
      IsAdmin.php
    Requests/
      Auth/
        LoginRequest.php
      ProfileUpdateRequest.php
    Kernel.php
  Jobs/
    GenerateSurveyAiReportJob.php
  Models/
    Question.php
    QuestionAnswer.php
    QuestionOption.php
    Survey.php
    SurveyEntry.php
    User.php
  Providers/
    AppServiceProvider.php
  View/
    Components/
      AppLayout.php
      GuestLayout.php
bootstrap/
  app.php
  providers.php
config/
  app.php
  auth.php
  cache.php
  database.php
  filesystems.php
  logging.php
  mail.php
  queue.php
  services.php
  session.php
database/
  factories/
    UserFactory.php
  migrations/
    0001_01_01_000000_create_users_table.php
    0001_01_01_000001_create_cache_table.php
    2025_11_24_111549_create_surveys_table.php
    2025_11_24_111552_create_questions_table.php
    2025_11_24_111557_create_question_options_table.php
    2025_11_25_135028_create_survey_entries_table.php
    2025_11_25_136030_create_question_answers_table.php
    2026_09_25_170416_add_ai_report_fields_to_surveys_table.php
    2026_09_25_172009_create_jobs_table.php
  seeders/
    DatabaseSeeder.php
  .gitignore
public/
  .htaccess
  favicon.ico
  icon.png
  index.php
  robots.txt
resources/
  css/
    app.css
  js/
    app.js
    bootstrap.js
  views/
    admin/
      layout.blade.php
      surveys.blade.php
      users.blade.php
    auth/
      login.blade.php
      register.blade.php
    errors/
      403.blade.php
      404.blade.php
    layouts/
      app.blade.php
      footer.blade.php
      navigation.blade.php
    profile/
      partials/
        delete-user-form.blade.php
        update-password-form.blade.php
        update-profile-information-form.blade.php
      edit.blade.php
    surveys/
      create.blade.php
      entry.blade.php
      export_pdf.blade.php
      index.blade.php
      results.blade.php
      show.blade.php
    user/
      profile.blade.php
    vendor/
      pagination/
        custom.blade.php
    main_page.blade.php
routes/
  auth.php
  console.php
  web.php
tests/
  Feature/
    Auth/
      AuthenticationTest.php
      EmailVerificationTest.php
      PasswordConfirmationTest.php
      PasswordResetTest.php
      PasswordUpdateTest.php
      RegistrationTest.php
    ExampleTest.php
    ProfileTest.php
  Unit/
    ExampleTest.php
  TestCase.php
.editorconfig
.env.example
.gitattributes
.gitignore
artisan
composer.json
composer.phar
Dockerfile
package.json
phpunit.xml
postcss.config.js
README.md
start.sh
tailwind.config.js
vite.config.js
```

# Files

## File: app/Exports/SurveyFullExport.php
```php
<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
// Добавляем интерфейс для настроек CSV
use Maatwebsite\Excel\Concerns\WithCustomCsvSettings;

class SurveyFullExport implements WithMultipleSheets, WithCustomCsvSettings
{
    use Exportable;

    protected $surveyId;

    public function __construct(int $surveyId)
    {
        $this->surveyId = $surveyId;
    }

    public function sheets(): array
    {
        $sheets = [];
        // 1. Сводный отчет
        $sheets[] = new SurveySummarySheet($this->surveyId);
        // 2. Сырые данные
        $sheets[] = new SurveyRawSheet($this->surveyId);

        return $sheets;
    }

    // НАСТРОЙКИ ДЛЯ CSV (Исправляем иероглифы)
    public function getCsvSettings(): array
    {
        return [
            'use_bom' => true,                 // Добавляет BOM (исправляет кириллицу в Excel)
            'output_encoding' => 'UTF-8',      // Принудительно UTF-8
            'delimiter' => ';',                // Точка с запятой лучше для Excel в РФ
            'enclosure' => '"',
        ];
    }
}
```

## File: app/Exports/SurveySummarySheet.php
```php
<?php

namespace App\Exports;

use App\Models\Survey;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SurveySummarySheet implements FromCollection, WithTitle, WithHeadings, ShouldAutoSize, WithStyles
{
    private $surveyId;
    private $summaryData;

    public function __construct($surveyId)
    {
        $this->surveyId = $surveyId;
        $this->loadSummaryData();
    }

    // --- Основная логика подсчета сводных данных ---
// SurveySummarySheet.php (Метод loadSummaryData)

    private function loadSummaryData()
    {
        $survey = Survey::with('questions.options', 'questions.answers')->findOrFail($this->surveyId);
        $data = collect();

        foreach ($survey->questions as $question) {

            // Если это не вопрос с вариантами, пропускаем его для сводки
            if (!in_array($question->type, ['single_choice', 'multiple_choice', 'dropdown'])) {
                continue;
            }

            // 1. Инициализация и карта вариантов
            $optionMap = $question->options->pluck('option_text', 'id')->toArray();
            $processedCounts = [];
            $totalQuestionAnswers = 0;

            // [ИСПРАВЛЕНИЕ 2.1]: Инициализируем счетчики для ВСЕХ предопределенных вариантов.
            // Это КРИТИЧНО для корректного отображения вариантов с 0 ответов на графике.
            foreach ($question->options as $option) {
                $processedCounts[$option->option_text] = 0;
            }

            // 2. Обработка ответов
            foreach ($question->answers as $answer) {
                $value = $answer->value;

                // Если ответ - это ID опции, заменяем его на текст
                if (isset($optionMap[$value])) {
                    $value = $optionMap[$value];
                }
                // Если это не ID, то это текстовый ответ ("Другое")

                // Считаем общее количество ответов и количество по варианту
                $totalQuestionAnswers++;
                $processedCounts[$value] = ($processedCounts[$value] ?? 0) + 1;
            }

            // 3. Формирование финальных данных

            // Заголовок вопроса как разделитель
            $data->push([
                'Вопрос' => 'ВОПРОС: ' . $question->title,
                'Вариант' => null,
                'Количество' => null,
                'Процент' => null,
                'Общий_Ответов' => $totalQuestionAnswers
            ]);

            // Разделяем официальные варианты и кастомные/текстовые ("Другое")
            $otherOptions = [];

            foreach ($processedCounts as $key => $count) {
                // Если ключ-текст есть в исходной карте вариантов ($optionMap), это официальный вариант
                if (!in_array($key, $optionMap)) {
                    $otherOptions[$key] = $count; // Это кастомный текст "Другое"
                }
            }

            // Сортируем "Другие" по убыванию количества
            arsort($otherOptions);

            // [ИСПРАВЛЕНИЕ 2.2]: Формируем итоговый массив, сохраняя порядок официальных опций
            // (за счет перебора $question->options) и добавляя отсортированные "Другие" в конец.
            $finalCounts = [];

            // 1. Официальные опции (в порядке, заданном вопросом)
            foreach ($question->options as $option) {
                $text = $option->option_text;
                // Счетчик гарантированно существует благодаря [ИСПРАВЛЕНИЕ 2.1]
                $finalCounts[$text] = $processedCounts[$text];
            }

            // 2. Добавляем "Другие"
            $finalCounts = $finalCounts + $otherOptions;


            // Выводим полный список вариантов
            foreach ($finalCounts as $value => $count) {
                $percent = $totalQuestionAnswers > 0 ? round(($count / $totalQuestionAnswers) * 100, 2) : 0;

                $data->push([
                    'Вопрос' => null,
                    'Вариант' => $value,
                    'Количество' => $count,
                    'Процент' => $percent . '%',
                    'Общий_Ответов' => null
                ]);
            }
        }
        $this->summaryData = $data;
    }
    // --- Конец логики ---

    public function collection()
    {
        return $this->summaryData;
    }

    public function headings(): array
    {
        return [
            'Вопрос',
            'Вариант ответа',
            'Количество ответов',
            'Процент',
            'Общее число ответов на вопрос'
        ];
    }

    public function title(): string
    {
        return 'Сводный отчет по ответам';
    }

    public function styles(Worksheet $sheet)
    {
        // Применяем жирный шрифт к первой строке (заголовкам)
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
```

## File: app/Http/Controllers/Auth/AuthenticatedSessionController.php
```php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Illuminate\Validation\ValidationException;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        // --- НОВАЯ ПРОВЕРКА ---
        if ($request->user()->is_banned) {
            Auth::guard('web')->logout(); // Выкидываем его из сессии

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            // Ошибка, которую он увидит
            throw ValidationException::withMessages([
                'email' => __('Ваш аккаунт заблокирован администратором.'),
            ]);
        }
        // ----------------------

        $request->session()->regenerate();

        return redirect()->intended(route('main_page', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
```

## File: app/Http/Controllers/Auth/ConfirmablePasswordController.php
```php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ConfirmablePasswordController extends Controller
{
    /**
     * Show the confirm password view.
     */
    public function show(): View
    {
        return view('auth.confirm-password');
    }

    /**
     * Confirm the user's password.
     */
    public function store(Request $request): RedirectResponse
    {
        if (! Auth::guard('web')->validate([
            'email' => $request->user()->email,
            'password' => $request->password,
        ])) {
            throw ValidationException::withMessages([
                'password' => __('auth.password'),
            ]);
        }

        $request->session()->put('auth.password_confirmed_at', time());

        return redirect()->intended(route('dashboard', absolute: false));
    }
}
```

## File: app/Http/Controllers/Auth/EmailVerificationNotificationController.php
```php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EmailVerificationNotificationController extends Controller
{
    /**
     * Send a new email verification notification.
     */
    public function store(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended(route('dashboard', absolute: false));
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('status', 'verification-link-sent');
    }
}
```

## File: app/Http/Controllers/Auth/EmailVerificationPromptController.php
```php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmailVerificationPromptController extends Controller
{
    /**
     * Display the email verification prompt.
     */
    public function __invoke(Request $request): RedirectResponse|View
    {
        return $request->user()->hasVerifiedEmail()
                    ? redirect()->intended(route('dashboard', absolute: false))
                    : view('auth.verify-email');
    }
}
```

## File: app/Http/Controllers/Auth/NewPasswordController.php
```php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class NewPasswordController extends Controller
{
    /**
     * Display the password reset view.
     */
    public function create(Request $request): View
    {
        return view('auth.reset-password', ['request' => $request]);
    }

    /**
     * Handle an incoming new password request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        // Here we will attempt to reset the user's password. If it is successful we
        // will update the password on an actual user model and persist it to the
        // database. Otherwise we will parse the error and return the response.
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user) use ($request) {
                $user->forceFill([
                    'password' => Hash::make($request->password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        // If the password was successfully reset, we will redirect the user back to
        // the application's home authenticated view. If there is an error we can
        // redirect them back to where they came from with their error message.
        return $status == Password::PASSWORD_RESET
                    ? redirect()->route('login')->with('status', __($status))
                    : back()->withInput($request->only('email'))
                        ->withErrors(['email' => __($status)]);
    }
}
```

## File: app/Http/Controllers/Auth/PasswordController.php
```php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class PasswordController extends Controller
{
    /**
     * Update the user's password.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('updatePassword', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', Password::defaults(), 'confirmed'],
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('status', 'password-updated');
    }
}
```

## File: app/Http/Controllers/Auth/PasswordResetLinkController.php
```php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    /**
     * Display the password reset link request view.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Handle an incoming password reset link request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        // We will send the password reset link to this user. Once we have attempted
        // to send the link, we will examine the response then see the message we
        // need to show to the user. Finally, we'll send out a proper response.
        $status = Password::sendResetLink(
            $request->only('email')
        );

        return $status == Password::RESET_LINK_SENT
                    ? back()->with('status', __($status))
                    : back()->withInput($request->only('email'))
                        ->withErrors(['email' => __($status)]);
    }
}
```

## File: app/Http/Controllers/Auth/RegisteredUserController.php
```php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('main_page', absolute: false));
    }
}
```

## File: app/Http/Controllers/Auth/VerifyEmailController.php
```php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;

class VerifyEmailController extends Controller
{
    /**
     * Mark the authenticated user's email address as verified.
     */
    public function __invoke(EmailVerificationRequest $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended(route('dashboard', absolute: false).'?verified=1');
        }

        if ($request->user()->markEmailAsVerified()) {
            event(new Verified($request->user()));
        }

        return redirect()->intended(route('dashboard', absolute: false).'?verified=1');
    }
}
```

## File: app/Http/Controllers/AdminController.php
```php
<?php

namespace App\Http\Controllers;

use App\Models\Survey;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    // Общая страница (редирект на опросы по умолчанию)
    public function index()
    {
        return redirect()->route('admin.surveys');
    }

    // Вкладка "ОПРОСЫ"
    public function surveys(Request $request)
    {
        $query = Survey::with('user')->latest();

        if ($request->filled('search')) {
            // Например, поиск по названию опроса
            $query->where('title', 'like', '%' . $request->search . '%');
        }

        $surveys = $query->paginate(10)->withQueryString();

        return view('admin.surveys', compact('surveys'));
    }


    // Вкладка "СОЗДАТЕЛИ"
    public function users(Request $request)
    {
        $query = User::query()
            ->withCount('surveys') // Считаем количество опросов
            ->where('is_admin', false); // Не показываем самого админа

        // Поиск по имени
        if ($request->has('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');

        }

        $users = $query->paginate(10)->withQueryString();

        return view('admin.users', compact('users'));
    }

    // ----------------------------------
    // ЛОГИКА ДЕЙСТВИЙ
    // ----------------------------------

    // Блокировка/Разблокировка опроса
    public function toggleBlockSurvey(Survey $survey)
    {
        $survey->is_blocked = !$survey->is_blocked;
        $survey->save();

        $message = $survey->is_blocked ? "Опрос $survey->title заблокирован." : "Опрос $survey->title разблокирован.";
        return back()->with('success', $message);
    }

    // Удаление опроса (только для админа)
    public function destroySurvey(Survey $survey)
    {
        $survey->delete();
        return back()->with('success', "Опрос $survey->title полностью удален.");
    }

    // Бан/Разбан пользователя
    public function toggleBanUser(User $user)
    {
        $user->is_banned = !$user->is_banned;
        $user->save();

        $message = $user->is_banned ? "$user->name заблокирован." : "$user->name разблокирован.";
        return back()->with('success', $message);
    }

    // 1. ОТКРЫТИЕ СТРАНИЦЫ РЕДАКТИРОВАНИЯ
}
```

## File: app/Http/Controllers/Controller.php
```php
<?php

namespace App\Http\Controllers;

abstract class Controller
{
    //
}
```

## File: app/Http/Controllers/ProfileController.php
```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use App\Models\Survey;
use App\Models\SurveyEntry;
use Illuminate\Support\Facades\Storage; // <-- ДОБАВИТЬ ЭТУ СТРОКУ

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request)
    {
        $user = $request->user();

        // 1. Количество созданных опросов
        $createdCount = Survey::where('user_id', $user->id)->count();

        // 2. Количество пройденных опросов (мной)
        $takenCount = SurveyEntry::where('user_id', $user->id)->count();

        // 3. Сколько раз прошли МОИ опросы (популярность)
        // Берем все мои опросы и считаем сумму их entries (прохождений)
        $receivedCount = Survey::where('user_id', $user->id)
            ->withCount('entries')
            ->get()
            ->sum('entries_count');

        return view('profile.edit', [
            'user' => $request->user(),
            'createdCount' => $createdCount,
            'takenCount' => $takenCount,
            'receivedCount' => $receivedCount,
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();

        // 1. Заполняем основные поля (имя, email) из валидированных данных
        $user->fill($request->validated());

        // --- ЛОГИКА ОБРАБОТКИ АВАТАРКИ ---

        // Проверяем, нужно ли удалить старую аватарку
// Проверяем, нужно ли удалить старую аватарку
        if ($request->has('remove_avatar') && $user->avatar_path) {
            // Убедитесь, что 'public' указан
            Storage::disk('public')->delete($user->avatar_path);
            $user->avatar_path = null;
        }

// Проверяем, загружен ли новый файл
        if ($request->file('avatar')) {
            // Если старый файл существует, удаляем его
            if ($user->avatar_path) {
                // Убедитесь, что 'public' указан
                Storage::disk('public')->delete($user->avatar_path);
            }

            // Сохраняем новый файл в папку 'avatars' на диске 'public'
            $path = $request->file('avatar')->store('avatars', 'public');

            // Обновляем путь в базе данных
            $user->avatar_path = $path;
        }
        // --- КОНЕЦ ЛОГИКИ АВАТАРКИ ---

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
```

## File: app/Http/Middleware/CheckIfBanned.php
```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;

class CheckIfBanned
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check() && Auth::user()->is_banned) {

            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Ваш аккаунт был заблокирован администратором.',
            ]);
        }

        return $next($request);
    }
}
```

## File: app/Http/Middleware/IsAdmin.php
```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;


class IsAdmin
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Проверяем, авторизован ли юзер и является ли он админом
        if (!Auth::check() || !Auth::user()->is_admin) {
            // Если нет, возвращаем ошибку 403 (доступ запрещен)
            abort(403, 'Доступ только для Администраторов.');
        }

        return $next($request);
    }
}
```

## File: app/Http/Requests/Auth/LoginRequest.php
```php
<?php

namespace App\Http\Requests\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        if (! Auth::attempt($this->only('email', 'password'), $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')).'|'.$this->ip());
    }
}
```

## File: app/Http/Kernel.php
```php
<?php

namespace App\Http;

use Illuminate\Foundation\Http\Kernel as HttpKernel;

class Kernel extends HttpKernel
{
    protected $middleware = [
        \Illuminate\Foundation\Http\Middleware\CheckForMaintenanceMode::class,
        \Illuminate\Foundation\Http\Middleware\ValidatePostSize::class,
        \App\Http\Middleware\TrimStrings::class,
        \Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull::class,
    ];

    protected $middlewareGroups = [
        'web' => [
            \App\Http\Middleware\EncryptCookies::class,
            \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
            \Illuminate\Session\Middleware\StartSession::class,
            \Illuminate\View\Middleware\ShareErrorsFromSession::class,
            \App\Http\Middleware\VerifyCsrfToken::class,
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
        ],

        'api' => [
            'throttle:api',
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
        ],
    ];

    protected $routeMiddleware = [
        'auth' => \Illuminate\Auth\Middleware\Authenticate::class,
        'admin' => \App\Http\Middleware\IsAdmin::class,
    ];
}
```

## File: app/Jobs/GenerateSurveyAiReportJob.php
```php
<?php

namespace App\Jobs;

use App\Models\Survey;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class GenerateSurveyAiReportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 300;

    public function __construct(
        public Survey $survey
    ) {}

    public function handle(): void
    {
        $this->survey->update([
            'ai_report_status' => 'pending',
            'ai_report_error' => null,
        ]);

        try {
            $promptData = $this->preparePromptData();

            $apiKey = config('services.openrouter.api_key');
            $model = config('services.openrouter.model');
            $apiUrl = config('services.openrouter.url');

            if (!$apiKey) {
                throw new \Exception('API ключ OpenRouter не настроен.');
            }

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $apiKey,
                'HTTP-Referer'  => config('app.url'),
                'X-Title'       => config('app.name'),
                'Content-Type'  => 'application/json',
            ])
                ->timeout(120)
                ->post($apiUrl, [
                    'model' => $model,
                    'messages' => [
                        [
                            'role' => 'system',
                            'content' => 'Вы — профессиональный аналитик. Проанализируйте предоставленные данные опроса и составьте понятный, красиво структурированный отчет на русском языке. Используйте списки и выделение важных мест. Помните что вы анализируете это для создателя этого проанализированного опроса'
                        ],
                        [
                            'role' => 'user',
                            'content' => $promptData
                        ]
                    ],
                    'temperature' => 0.7,
                ]);

            if ($response->failed()) {
                $errorResponseBody = $response->json();
                $errorMessage = $errorResponseBody['error']['message']
                    ?? $errorResponseBody['message']
                    ?? 'HTTP Error ' . $response->status();

                throw new \Exception('OpenRouter API error: ' . $errorMessage);
            }

            $responseData = $response->json();
            $aiReportText = $responseData['choices'][0]['message']['content'] ?? null;

            if (!$aiReportText) {
                throw new \Exception('Получен пустой ответ от сервиса OpenRouter.');
            }

            // Преобразуем Markdown от ИИ в красивый HTML
            $htmlReport = Str::markdown($aiReportText);

            $this->survey->update([
                'ai_report' => $htmlReport,
                'ai_report_status' => 'completed',
                'ai_report_error' => null,
            ]);

        } catch (Throwable $e) {
            Log::error('Ошибка генерации ИИ-отчета опроса #' . $this->survey->id, [
                'message' => $e->getMessage(),
            ]);

            $this->survey->update([
                'ai_report_status' => 'failed',
                'ai_report_error'  => 'Не удалось сгенерировать отчет: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Корректный сбор данных опроса для ИИ
     */
    private function preparePromptData(): string
    {
        // Загружаем вопросы, варианты и ответы
        $this->survey->load(['questions.options', 'questions.answers']);

        $totalEntries = $this->survey->entries()->count();

        $prompt = "Название опроса: {$this->survey->title}\n";
        $prompt .= "Всего участников (прохождений): {$totalEntries}\n\n";
        $prompt .= "Вопросы и результаты:\n";

        foreach ($this->survey->questions as $index => $question) {
            $num = $index + 1;
            $prompt .= "\n{$num}. Вопрос: \"{$question->title}\" (Тип: {$question->type})\n";

            // Выбор из вариантов (single_choice, multiple_choice, dropdown)
            if (in_array($question->type, ['single_choice', 'multiple_choice', 'dropdown'])) {

                if ($question->options && $question->options->isNotEmpty()) {
                    foreach ($question->options as $option) {
                        // Определяем текст варианта из доступных полей в БД
                        $optionText = $option->text
                            ?? $option->title
                            ?? $option->label
                            ?? $option->value
                            ?? $option->option_text
                            ?? ('Вариант #' . $option->id);

                        // Считаем количество ответов на этот вариант
                        $count = $question->answers->filter(function($ans) use ($option, $optionText) {
                            // Проверка по ID варианта
                            if (isset($ans->question_option_id) && $ans->question_option_id == $option->id) return true;
                            if (isset($ans->option_id) && $ans->option_id == $option->id) return true;

                            // Проверка по тексту или значению
                            $ansVal = $ans->value ?? $ans->answer ?? $ans->answer_value ?? null;
                            if ($ansVal == $optionText || $ansVal == $option->id) return true;

                            return false;
                        })->count();

                        $percent = $totalEntries > 0 ? round(($count / $totalEntries) * 100, 1) : 0;
                        $prompt .= "   - \"{$optionText}\": {$count} чел. ({$percent}%)\n";
                    }
                } else {
                    // Если нет таблицы options, группируем все ответы по фактическим значениям
                    $grouped = $question->answers->groupBy(function($ans) {
                        return $ans->value ?? $ans->answer ?? $ans->answer_value ?? 'Неуказан';
                    });

                    foreach ($grouped as $val => $answersGroup) {
                        $count = $answersGroup->count();
                        $percent = $totalEntries > 0 ? round(($count / $totalEntries) * 100, 1) : 0;
                        $prompt .= "   - \"{$val}\": {$count} чел. ({$percent}%)\n";
                    }
                }

            } else {
                // Текстовые ответы
                $textAnswers = $question->answers->map(function($ans) {
                    return $ans->value ?? $ans->answer ?? $ans->answer_value;
                })->filter()->values();

                if ($textAnswers->isNotEmpty()) {
                    $prompt .= "   - Текстовые ответы пользователей (" . $textAnswers->count() . " шт.):\n";
                    foreach ($textAnswers->take(20) as $ans) {
                        $prompt .= "     • \"{$ans}\"\n";
                    }
                } else {
                    $prompt .= "   - Ответы отсутствуют.\n";
                }
            }
        }

        return $prompt;
    }
}
```

## File: app/Models/QuestionOption.php
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuestionOption extends Model
{
    protected $guarded = [];
}
```

## File: app/View/Components/AppLayout.php
```php
<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class AppLayout extends Component
{
    /**
     * Get the view / contents that represents the component.
     */
    public function render(): View
    {
        return view('layouts.app');
    }
}
```

## File: app/View/Components/GuestLayout.php
```php
<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class GuestLayout extends Component
{
    /**
     * Get the view / contents that represents the component.
     */
    public function render(): View
    {
        return view('layouts.guest');
    }
}
```

## File: bootstrap/providers.php
```php
<?php

return [
    App\Providers\AppServiceProvider::class,
];
```

## File: config/app.php
```php
<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Application Name
    |--------------------------------------------------------------------------
    |
    | This value is the name of your application, which will be used when the
    | framework needs to place the application's name in a notification or
    | other UI elements where an application name needs to be displayed.
    |
    */

    'name' => env('APP_NAME', 'Laravel'),

    /*
    |--------------------------------------------------------------------------
    | Application Environment
    |--------------------------------------------------------------------------
    |
    | This value determines the "environment" your application is currently
    | running in. This may determine how you prefer to configure various
    | services the application utilizes. Set this in your ".env" file.
    |
    */

    'env' => env('APP_ENV', 'production'),

    /*
    |--------------------------------------------------------------------------
    | Application Debug Mode
    |--------------------------------------------------------------------------
    |
    | When your application is in debug mode, detailed error messages with
    | stack traces will be shown on every error that occurs within your
    | application. If disabled, a simple generic error page is shown.
    |
    */

    'debug' => (bool) env('APP_DEBUG', false),

    /*
    |--------------------------------------------------------------------------
    | Application URL
    |--------------------------------------------------------------------------
    |
    | This URL is used by the console to properly generate URLs when using
    | the Artisan command line tool. You should set this to the root of
    | the application so that it's available within Artisan commands.
    |
    */

    'url' => env('APP_URL', 'http://localhost'),

    /*
    |--------------------------------------------------------------------------
    | Application Timezone
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default timezone for your application, which
    | will be used by the PHP date and date-time functions. The timezone
    | is set to "UTC" by default as it is suitable for most use cases.
    |
    */

    'timezone' => 'Asia/Yekaterinburg',


    /*
    |--------------------------------------------------------------------------
    | Application Locale Configuration
    |--------------------------------------------------------------------------
    |
    | The application locale determines the default locale that will be used
    | by Laravel's translation / localization methods. This option can be
    | set to any locale for which you plan to have translation strings.
    |
    */

    'locale' => env('APP_LOCALE', 'ru'),

    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),

    'faker_locale' => env('APP_FAKER_LOCALE', 'en_US'),

    /*
    |--------------------------------------------------------------------------
    | Encryption Key
    |--------------------------------------------------------------------------
    |
    | This key is utilized by Laravel's encryption services and should be set
    | to a random, 32 character string to ensure that all encrypted values
    | are secure. You should do this prior to deploying the application.
    |
    */

    'cipher' => 'AES-256-CBC',

    'key' => env('APP_KEY'),

    'previous_keys' => [
        ...array_filter(
            explode(',', (string) env('APP_PREVIOUS_KEYS', ''))
        ),
    ],

    /*
    |--------------------------------------------------------------------------
    | Maintenance Mode Driver
    |--------------------------------------------------------------------------
    |
    | These configuration options determine the driver used to determine and
    | manage Laravel's "maintenance mode" status. The "cache" driver will
    | allow maintenance mode to be controlled across multiple machines.
    |
    | Supported drivers: "file", "cache"
    |
    */

    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'database'),
    ],

];
```

## File: config/auth.php
```php
<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Authentication Defaults
    |--------------------------------------------------------------------------
    |
    | This option defines the default authentication "guard" and password
    | reset "broker" for your application. You may change these values
    | as required, but they're a perfect start for most applications.
    |
    */

    'defaults' => [
        'guard' => env('AUTH_GUARD', 'web'),
        'passwords' => env('AUTH_PASSWORD_BROKER', 'users'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Authentication Guards
    |--------------------------------------------------------------------------
    |
    | Next, you may define every authentication guard for your application.
    | Of course, a great default configuration has been defined for you
    | which utilizes session storage plus the Eloquent user provider.
    |
    | All authentication guards have a user provider, which defines how the
    | users are actually retrieved out of your database or other storage
    | system used by the application. Typically, Eloquent is utilized.
    |
    | Supported: "session"
    |
    */

    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'users',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | User Providers
    |--------------------------------------------------------------------------
    |
    | All authentication guards have a user provider, which defines how the
    | users are actually retrieved out of your database or other storage
    | system used by the application. Typically, Eloquent is utilized.
    |
    | If you have multiple user tables or models you may configure multiple
    | providers to represent the model / table. These providers may then
    | be assigned to any extra authentication guards you have defined.
    |
    | Supported: "database", "eloquent"
    |
    */

    'providers' => [
        'users' => [
            'driver' => 'eloquent',
            'model' => env('AUTH_MODEL', App\Models\User::class),
        ],

        // 'users' => [
        //     'driver' => 'database',
        //     'table' => 'users',
        // ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Resetting Passwords
    |--------------------------------------------------------------------------
    |
    | These configuration options specify the behavior of Laravel's password
    | reset functionality, including the table utilized for token storage
    | and the user provider that is invoked to actually retrieve users.
    |
    | The expiry time is the number of minutes that each reset token will be
    | considered valid. This security feature keeps tokens short-lived so
    | they have less time to be guessed. You may change this as needed.
    |
    | The throttle setting is the number of seconds a user must wait before
    | generating more password reset tokens. This prevents the user from
    | quickly generating a very large amount of password reset tokens.
    |
    */

    'passwords' => [
        'users' => [
            'provider' => 'users',
            'table' => env('AUTH_PASSWORD_RESET_TOKEN_TABLE', 'password_reset_tokens'),
            'expire' => 60,
            'throttle' => 60,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Password Confirmation Timeout
    |--------------------------------------------------------------------------
    |
    | Here you may define the number of seconds before a password confirmation
    | window expires and users are asked to re-enter their password via the
    | confirmation screen. By default, the timeout lasts for three hours.
    |
    */

    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),

];
```

## File: config/cache.php
```php
<?php

use Illuminate\Support\Str;

return [

    /*
    |--------------------------------------------------------------------------
    | Default Cache Store
    |--------------------------------------------------------------------------
    |
    | This option controls the default cache store that will be used by the
    | framework. This connection is utilized if another isn't explicitly
    | specified when running a cache operation inside the application.
    |
    */

    'default' => env('CACHE_STORE', 'database'),

    /*
    |--------------------------------------------------------------------------
    | Cache Stores
    |--------------------------------------------------------------------------
    |
    | Here you may define all of the cache "stores" for your application as
    | well as their drivers. You may even define multiple stores for the
    | same cache driver to group types of items stored in your caches.
    |
    | Supported drivers: "array", "database", "file", "memcached",
    |                    "redis", "dynamodb", "octane",
    |                    "failover", "null"
    |
    */

    'stores' => [

        'array' => [
            'driver' => 'array',
            'serialize' => false,
        ],

        'database' => [
            'driver' => 'database',
            'connection' => env('DB_CACHE_CONNECTION'),
            'table' => env('DB_CACHE_TABLE', 'cache'),
            'lock_connection' => env('DB_CACHE_LOCK_CONNECTION'),
            'lock_table' => env('DB_CACHE_LOCK_TABLE'),
        ],

        'file' => [
            'driver' => 'file',
            'path' => storage_path('framework/cache/data'),
            'lock_path' => storage_path('framework/cache/data'),
        ],

        'memcached' => [
            'driver' => 'memcached',
            'persistent_id' => env('MEMCACHED_PERSISTENT_ID'),
            'sasl' => [
                env('MEMCACHED_USERNAME'),
                env('MEMCACHED_PASSWORD'),
            ],
            'options' => [
                // Memcached::OPT_CONNECT_TIMEOUT => 2000,
            ],
            'servers' => [
                [
                    'host' => env('MEMCACHED_HOST', '127.0.0.1'),
                    'port' => env('MEMCACHED_PORT', 11211),
                    'weight' => 100,
                ],
            ],
        ],

        'redis' => [
            'driver' => 'redis',
            'connection' => env('REDIS_CACHE_CONNECTION', 'cache'),
            'lock_connection' => env('REDIS_CACHE_LOCK_CONNECTION', 'default'),
        ],

        'dynamodb' => [
            'driver' => 'dynamodb',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
            'table' => env('DYNAMODB_CACHE_TABLE', 'cache'),
            'endpoint' => env('DYNAMODB_ENDPOINT'),
        ],

        'octane' => [
            'driver' => 'octane',
        ],

        'failover' => [
            'driver' => 'failover',
            'stores' => [
                'database',
                'array',
            ],
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Cache Key Prefix
    |--------------------------------------------------------------------------
    |
    | When utilizing the APC, database, memcached, Redis, and DynamoDB cache
    | stores, there might be other applications using the same cache. For
    | that reason, you may prefix every cache key to avoid collisions.
    |
    */

    'prefix' => env('CACHE_PREFIX', Str::slug((string) env('APP_NAME', 'laravel')).'-cache-'),

];
```

## File: config/database.php
```php
<?php

use Illuminate\Support\Str;

return [

    /*
    |--------------------------------------------------------------------------
    | Default Database Connection Name
    |--------------------------------------------------------------------------
    |
    | Here you may specify which of the database connections below you wish
    | to use as your default connection for database operations. This is
    | the connection which will be utilized unless another connection
    | is explicitly specified when you execute a query / statement.
    |
    */

    'default' => env('DB_CONNECTION', 'sqlite'),

    /*
    |--------------------------------------------------------------------------
    | Database Connections
    |--------------------------------------------------------------------------
    |
    | Below are all of the database connections defined for your application.
    | An example configuration is provided for each database system which
    | is supported by Laravel. You're free to add / remove connections.
    |
    */

    'connections' => [

        'sqlite' => [
            'driver' => 'sqlite',
            'url' => env('DB_URL'),
            'database' => env('DB_DATABASE', database_path('database.sqlite')),
            'prefix' => '',
            'foreign_key_constraints' => env('DB_FOREIGN_KEYS', true),
            'busy_timeout' => null,
            'journal_mode' => null,
            'synchronous' => null,
            'transaction_mode' => 'DEFERRED',
        ],

        'mysql' => [
            'driver' => 'mysql',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '3306'),
            'database' => env('DB_DATABASE', 'laravel'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => env('DB_CHARSET', 'utf8mb4'),
            'collation' => env('DB_COLLATION', 'utf8mb4_unicode_ci'),
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

        'mariadb' => [
            'driver' => 'mariadb',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '3306'),
            'database' => env('DB_DATABASE', 'laravel'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => env('DB_CHARSET', 'utf8mb4'),
            'collation' => env('DB_COLLATION', 'utf8mb4_unicode_ci'),
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

        'pgsql' => [
            'driver' => 'pgsql',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '5432'),
            'database' => env('DB_DATABASE', 'laravel'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'charset' => env('DB_CHARSET', 'utf8'),
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => 'public',
            'sslmode' => 'prefer',
        ],

        'sqlsrv' => [
            'driver' => 'sqlsrv',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', 'localhost'),
            'port' => env('DB_PORT', '1433'),
            'database' => env('DB_DATABASE', 'laravel'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'charset' => env('DB_CHARSET', 'utf8'),
            'prefix' => '',
            'prefix_indexes' => true,
            // 'encrypt' => env('DB_ENCRYPT', 'yes'),
            // 'trust_server_certificate' => env('DB_TRUST_SERVER_CERTIFICATE', 'false'),
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Migration Repository Table
    |--------------------------------------------------------------------------
    |
    | This table keeps track of all the migrations that have already run for
    | your application. Using this information, we can determine which of
    | the migrations on disk haven't actually been run on the database.
    |
    */

    'migrations' => [
        'table' => 'migrations',
        'update_date_on_publish' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Redis Databases
    |--------------------------------------------------------------------------
    |
    | Redis is an open source, fast, and advanced key-value store that also
    | provides a richer body of commands than a typical key-value system
    | such as Memcached. You may define your connection settings here.
    |
    */

    'redis' => [

        'client' => env('REDIS_CLIENT', 'phpredis'),

        'options' => [
            'cluster' => env('REDIS_CLUSTER', 'redis'),
            'prefix' => env('REDIS_PREFIX', Str::slug((string) env('APP_NAME', 'laravel')).'-database-'),
            'persistent' => env('REDIS_PERSISTENT', false),
        ],

        'default' => [
            'url' => env('REDIS_URL'),
            'host' => env('REDIS_HOST', '127.0.0.1'),
            'username' => env('REDIS_USERNAME'),
            'password' => env('REDIS_PASSWORD'),
            'port' => env('REDIS_PORT', '6379'),
            'database' => env('REDIS_DB', '0'),
            'max_retries' => env('REDIS_MAX_RETRIES', 3),
            'backoff_algorithm' => env('REDIS_BACKOFF_ALGORITHM', 'decorrelated_jitter'),
            'backoff_base' => env('REDIS_BACKOFF_BASE', 100),
            'backoff_cap' => env('REDIS_BACKOFF_CAP', 1000),
        ],

        'cache' => [
            'url' => env('REDIS_URL'),
            'host' => env('REDIS_HOST', '127.0.0.1'),
            'username' => env('REDIS_USERNAME'),
            'password' => env('REDIS_PASSWORD'),
            'port' => env('REDIS_PORT', '6379'),
            'database' => env('REDIS_CACHE_DB', '1'),
            'max_retries' => env('REDIS_MAX_RETRIES', 3),
            'backoff_algorithm' => env('REDIS_BACKOFF_ALGORITHM', 'decorrelated_jitter'),
            'backoff_base' => env('REDIS_BACKOFF_BASE', 100),
            'backoff_cap' => env('REDIS_BACKOFF_CAP', 1000),
        ],

    ],

];
```

## File: config/logging.php
```php
<?php

use Monolog\Handler\NullHandler;
use Monolog\Handler\StreamHandler;
use Monolog\Handler\SyslogUdpHandler;
use Monolog\Processor\PsrLogMessageProcessor;

return [

    /*
    |--------------------------------------------------------------------------
    | Default Log Channel
    |--------------------------------------------------------------------------
    |
    | This option defines the default log channel that is utilized to write
    | messages to your logs. The value provided here should match one of
    | the channels present in the list of "channels" configured below.
    |
    */

    'default' => env('LOG_CHANNEL', 'stack'),

    /*
    |--------------------------------------------------------------------------
    | Deprecations Log Channel
    |--------------------------------------------------------------------------
    |
    | This option controls the log channel that should be used to log warnings
    | regarding deprecated PHP and library features. This allows you to get
    | your application ready for upcoming major versions of dependencies.
    |
    */

    'deprecations' => [
        'channel' => env('LOG_DEPRECATIONS_CHANNEL', 'null'),
        'trace' => env('LOG_DEPRECATIONS_TRACE', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Log Channels
    |--------------------------------------------------------------------------
    |
    | Here you may configure the log channels for your application. Laravel
    | utilizes the Monolog PHP logging library, which includes a variety
    | of powerful log handlers and formatters that you're free to use.
    |
    | Available drivers: "single", "daily", "slack", "syslog",
    |                    "errorlog", "monolog", "custom", "stack"
    |
    */

    'channels' => [

        'stack' => [
            'driver' => 'stack',
            'channels' => explode(',', (string) env('LOG_STACK', 'single')),
            'ignore_exceptions' => false,
        ],

        'single' => [
            'driver' => 'single',
            'path' => storage_path('logs/laravel.log'),
            'level' => env('LOG_LEVEL', 'debug'),
            'replace_placeholders' => true,
        ],

        'daily' => [
            'driver' => 'daily',
            'path' => storage_path('logs/laravel.log'),
            'level' => env('LOG_LEVEL', 'debug'),
            'days' => env('LOG_DAILY_DAYS', 14),
            'replace_placeholders' => true,
        ],

        'slack' => [
            'driver' => 'slack',
            'url' => env('LOG_SLACK_WEBHOOK_URL'),
            'username' => env('LOG_SLACK_USERNAME', 'Laravel Log'),
            'emoji' => env('LOG_SLACK_EMOJI', ':boom:'),
            'level' => env('LOG_LEVEL', 'critical'),
            'replace_placeholders' => true,
        ],

        'papertrail' => [
            'driver' => 'monolog',
            'level' => env('LOG_LEVEL', 'debug'),
            'handler' => env('LOG_PAPERTRAIL_HANDLER', SyslogUdpHandler::class),
            'handler_with' => [
                'host' => env('PAPERTRAIL_URL'),
                'port' => env('PAPERTRAIL_PORT'),
                'connectionString' => 'tls://'.env('PAPERTRAIL_URL').':'.env('PAPERTRAIL_PORT'),
            ],
            'processors' => [PsrLogMessageProcessor::class],
        ],

        'stderr' => [
            'driver' => 'monolog',
            'level' => env('LOG_LEVEL', 'debug'),
            'handler' => StreamHandler::class,
            'handler_with' => [
                'stream' => 'php://stderr',
            ],
            'formatter' => env('LOG_STDERR_FORMATTER'),
            'processors' => [PsrLogMessageProcessor::class],
        ],

        'syslog' => [
            'driver' => 'syslog',
            'level' => env('LOG_LEVEL', 'debug'),
            'facility' => env('LOG_SYSLOG_FACILITY', LOG_USER),
            'replace_placeholders' => true,
        ],

        'errorlog' => [
            'driver' => 'errorlog',
            'level' => env('LOG_LEVEL', 'debug'),
            'replace_placeholders' => true,
        ],

        'null' => [
            'driver' => 'monolog',
            'handler' => NullHandler::class,
        ],

        'emergency' => [
            'path' => storage_path('logs/laravel.log'),
        ],

    ],

];
```

## File: config/mail.php
```php
<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Mailer
    |--------------------------------------------------------------------------
    |
    | This option controls the default mailer that is used to send all email
    | messages unless another mailer is explicitly specified when sending
    | the message. All additional mailers can be configured within the
    | "mailers" array. Examples of each type of mailer are provided.
    |
    */

    'default' => env('MAIL_MAILER', 'log'),

    /*
    |--------------------------------------------------------------------------
    | Mailer Configurations
    |--------------------------------------------------------------------------
    |
    | Here you may configure all of the mailers used by your application plus
    | their respective settings. Several examples have been configured for
    | you and you are free to add your own as your application requires.
    |
    | Laravel supports a variety of mail "transport" drivers that can be used
    | when delivering an email. You may specify which one you're using for
    | your mailers below. You may also add additional mailers if needed.
    |
    | Supported: "smtp", "sendmail", "mailgun", "ses", "ses-v2",
    |            "postmark", "resend", "log", "array",
    |            "failover", "roundrobin"
    |
    */

    'mailers' => [

        'smtp' => [
            'transport' => 'smtp',
            'scheme' => env('MAIL_SCHEME'),
            'url' => env('MAIL_URL'),
            'host' => env('MAIL_HOST', '127.0.0.1'),
            'port' => env('MAIL_PORT', 2525),
            'username' => env('MAIL_USERNAME'),
            'password' => env('MAIL_PASSWORD'),
            'timeout' => null,
            'local_domain' => env('MAIL_EHLO_DOMAIN', parse_url((string) env('APP_URL', 'http://localhost'), PHP_URL_HOST)),
        ],

        'ses' => [
            'transport' => 'ses',
        ],

        'postmark' => [
            'transport' => 'postmark',
            // 'message_stream_id' => env('POSTMARK_MESSAGE_STREAM_ID'),
            // 'client' => [
            //     'timeout' => 5,
            // ],
        ],

        'resend' => [
            'transport' => 'resend',
        ],

        'sendmail' => [
            'transport' => 'sendmail',
            'path' => env('MAIL_SENDMAIL_PATH', '/usr/sbin/sendmail -bs -i'),
        ],

        'log' => [
            'transport' => 'log',
            'channel' => env('MAIL_LOG_CHANNEL'),
        ],

        'array' => [
            'transport' => 'array',
        ],

        'failover' => [
            'transport' => 'failover',
            'mailers' => [
                'smtp',
                'log',
            ],
            'retry_after' => 60,
        ],

        'roundrobin' => [
            'transport' => 'roundrobin',
            'mailers' => [
                'ses',
                'postmark',
            ],
            'retry_after' => 60,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Global "From" Address
    |--------------------------------------------------------------------------
    |
    | You may wish for all emails sent by your application to be sent from
    | the same address. Here you may specify a name and address that is
    | used globally for all emails that are sent by your application.
    |
    */

    'from' => [
        'address' => env('MAIL_FROM_ADDRESS', 'hello@example.com'),
        'name' => env('MAIL_FROM_NAME', 'Example'),
    ],

];
```

## File: config/queue.php
```php
<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Queue Connection Name
    |--------------------------------------------------------------------------
    |
    | Laravel's queue supports a variety of backends via a single, unified
    | API, giving you convenient access to each backend using identical
    | syntax for each. The default queue connection is defined below.
    |
    */

    'default' => env('QUEUE_CONNECTION', 'database'),

    /*
    |--------------------------------------------------------------------------
    | Queue Connections
    |--------------------------------------------------------------------------
    |
    | Here you may configure the connection options for every queue backend
    | used by your application. An example configuration is provided for
    | each backend supported by Laravel. You're also free to add more.
    |
    | Drivers: "sync", "database", "beanstalkd", "sqs", "redis",
    |          "deferred", "background", "failover", "null"
    |
    */

    'connections' => [

        'sync' => [
            'driver' => 'sync',
        ],

        'database' => [
            'driver' => 'database',
            'connection' => env('DB_QUEUE_CONNECTION'),
            'table' => env('DB_QUEUE_TABLE', 'jobs'),
            'queue' => env('DB_QUEUE', 'default'),
            'retry_after' => (int) env('DB_QUEUE_RETRY_AFTER', 90),
            'after_commit' => false,
        ],

        'beanstalkd' => [
            'driver' => 'beanstalkd',
            'host' => env('BEANSTALKD_QUEUE_HOST', 'localhost'),
            'queue' => env('BEANSTALKD_QUEUE', 'default'),
            'retry_after' => (int) env('BEANSTALKD_QUEUE_RETRY_AFTER', 90),
            'block_for' => 0,
            'after_commit' => false,
        ],

        'sqs' => [
            'driver' => 'sqs',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'prefix' => env('SQS_PREFIX', 'https://sqs.us-east-1.amazonaws.com/your-account-id'),
            'queue' => env('SQS_QUEUE', 'default'),
            'suffix' => env('SQS_SUFFIX'),
            'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
            'after_commit' => false,
        ],

        'redis' => [
            'driver' => 'redis',
            'connection' => env('REDIS_QUEUE_CONNECTION', 'default'),
            'queue' => env('REDIS_QUEUE', 'default'),
            'retry_after' => (int) env('REDIS_QUEUE_RETRY_AFTER', 90),
            'block_for' => null,
            'after_commit' => false,
        ],

        'deferred' => [
            'driver' => 'deferred',
        ],

        'background' => [
            'driver' => 'background',
        ],

        'failover' => [
            'driver' => 'failover',
            'connections' => [
                'database',
                'deferred',
            ],
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Job Batching
    |--------------------------------------------------------------------------
    |
    | The following options configure the database and table that store job
    | batching information. These options can be updated to any database
    | connection and table which has been defined by your application.
    |
    */

    'batching' => [
        'database' => env('DB_CONNECTION', 'sqlite'),
        'table' => 'job_batches',
    ],

    /*
    |--------------------------------------------------------------------------
    | Failed Queue Jobs
    |--------------------------------------------------------------------------
    |
    | These options configure the behavior of failed queue job logging so you
    | can control how and where failed jobs are stored. Laravel ships with
    | support for storing failed jobs in a simple file or in a database.
    |
    | Supported drivers: "database-uuids", "dynamodb", "file", "null"
    |
    */

    'failed' => [
        'driver' => env('QUEUE_FAILED_DRIVER', 'database-uuids'),
        'database' => env('DB_CONNECTION', 'sqlite'),
        'table' => 'failed_jobs',
    ],

];
```

## File: config/session.php
```php
<?php

use Illuminate\Support\Str;

return [

    /*
    |--------------------------------------------------------------------------
    | Default Session Driver
    |--------------------------------------------------------------------------
    |
    | This option determines the default session driver that is utilized for
    | incoming requests. Laravel supports a variety of storage options to
    | persist session data. Database storage is a great default choice.
    |
    | Supported: "file", "cookie", "database", "memcached",
    |            "redis", "dynamodb", "array"
    |
    */

    'driver' => env('SESSION_DRIVER', 'database'),

    /*
    |--------------------------------------------------------------------------
    | Session Lifetime
    |--------------------------------------------------------------------------
    |
    | Here you may specify the number of minutes that you wish the session
    | to be allowed to remain idle before it expires. If you want them
    | to expire immediately when the browser is closed then you may
    | indicate that via the expire_on_close configuration option.
    |
    */

    'lifetime' => (int) env('SESSION_LIFETIME', 120),

    'expire_on_close' => env('SESSION_EXPIRE_ON_CLOSE', false),

    /*
    |--------------------------------------------------------------------------
    | Session Encryption
    |--------------------------------------------------------------------------
    |
    | This option allows you to easily specify that all of your session data
    | should be encrypted before it's stored. All encryption is performed
    | automatically by Laravel and you may use the session like normal.
    |
    */

    'encrypt' => env('SESSION_ENCRYPT', false),

    /*
    |--------------------------------------------------------------------------
    | Session File Location
    |--------------------------------------------------------------------------
    |
    | When utilizing the "file" session driver, the session files are placed
    | on disk. The default storage location is defined here; however, you
    | are free to provide another location where they should be stored.
    |
    */

    'files' => storage_path('framework/sessions'),

    /*
    |--------------------------------------------------------------------------
    | Session Database Connection
    |--------------------------------------------------------------------------
    |
    | When using the "database" or "redis" session drivers, you may specify a
    | connection that should be used to manage these sessions. This should
    | correspond to a connection in your database configuration options.
    |
    */

    'connection' => env('SESSION_CONNECTION'),

    /*
    |--------------------------------------------------------------------------
    | Session Database Table
    |--------------------------------------------------------------------------
    |
    | When using the "database" session driver, you may specify the table to
    | be used to store sessions. Of course, a sensible default is defined
    | for you; however, you're welcome to change this to another table.
    |
    */

    'table' => env('SESSION_TABLE', 'sessions'),

    /*
    |--------------------------------------------------------------------------
    | Session Cache Store
    |--------------------------------------------------------------------------
    |
    | When using one of the framework's cache driven session backends, you may
    | define the cache store which should be used to store the session data
    | between requests. This must match one of your defined cache stores.
    |
    | Affects: "dynamodb", "memcached", "redis"
    |
    */

    'store' => env('SESSION_STORE'),

    /*
    |--------------------------------------------------------------------------
    | Session Sweeping Lottery
    |--------------------------------------------------------------------------
    |
    | Some session drivers must manually sweep their storage location to get
    | rid of old sessions from storage. Here are the chances that it will
    | happen on a given request. By default, the odds are 2 out of 100.
    |
    */

    'lottery' => [2, 100],

    /*
    |--------------------------------------------------------------------------
    | Session Cookie Name
    |--------------------------------------------------------------------------
    |
    | Here you may change the name of the session cookie that is created by
    | the framework. Typically, you should not need to change this value
    | since doing so does not grant a meaningful security improvement.
    |
    */

    'cookie' => env(
        'SESSION_COOKIE',
        Str::slug((string) env('APP_NAME', 'laravel')).'-session'
    ),

    /*
    |--------------------------------------------------------------------------
    | Session Cookie Path
    |--------------------------------------------------------------------------
    |
    | The session cookie path determines the path for which the cookie will
    | be regarded as available. Typically, this will be the root path of
    | your application, but you're free to change this when necessary.
    |
    */

    'path' => env('SESSION_PATH', '/'),

    /*
    |--------------------------------------------------------------------------
    | Session Cookie Domain
    |--------------------------------------------------------------------------
    |
    | This value determines the domain and subdomains the session cookie is
    | available to. By default, the cookie will be available to the root
    | domain and all subdomains. Typically, this shouldn't be changed.
    |
    */

    'domain' => env('SESSION_DOMAIN'),

    /*
    |--------------------------------------------------------------------------
    | HTTPS Only Cookies
    |--------------------------------------------------------------------------
    |
    | By setting this option to true, session cookies will only be sent back
    | to the server if the browser has a HTTPS connection. This will keep
    | the cookie from being sent to you when it can't be done securely.
    |
    */

    'secure' => env('SESSION_SECURE_COOKIE'),

    /*
    |--------------------------------------------------------------------------
    | HTTP Access Only
    |--------------------------------------------------------------------------
    |
    | Setting this value to true will prevent JavaScript from accessing the
    | value of the cookie and the cookie will only be accessible through
    | the HTTP protocol. It's unlikely you should disable this option.
    |
    */

    'http_only' => env('SESSION_HTTP_ONLY', true),

    /*
    |--------------------------------------------------------------------------
    | Same-Site Cookies
    |--------------------------------------------------------------------------
    |
    | This option determines how your cookies behave when cross-site requests
    | take place, and can be used to mitigate CSRF attacks. By default, we
    | will set this value to "lax" to permit secure cross-site requests.
    |
    | See: https://developer.mozilla.org/en-US/docs/Web/HTTP/Headers/Set-Cookie#samesitesamesite-value
    |
    | Supported: "lax", "strict", "none", null
    |
    */

    'same_site' => env('SESSION_SAME_SITE', 'lax'),

    /*
    |--------------------------------------------------------------------------
    | Partitioned Cookies
    |--------------------------------------------------------------------------
    |
    | Setting this value to true will tie the cookie to the top-level site for
    | a cross-site context. Partitioned cookies are accepted by the browser
    | when flagged "secure" and the Same-Site attribute is set to "none".
    |
    */

    'partitioned' => env('SESSION_PARTITIONED_COOKIE', false),

];
```

## File: database/factories/UserFactory.php
```php
<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
```

## File: database/migrations/0001_01_01_000000_create_users_table.php
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('avatar_path')->nullable();
            $table->boolean('is_admin')->default(false);
            $table->boolean('is_banned')->default(false);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
```

## File: database/migrations/0001_01_01_000001_create_cache_table.php
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('cache', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->mediumText('value');
            $table->integer('expiration');
        });

        Schema::create('cache_locks', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->string('owner');
            $table->integer('expiration');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cache');
        Schema::dropIfExists('cache_locks');
    }
};
```

## File: database/migrations/2025_11_24_111549_create_surveys_table.php
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up() : void
    {
        Schema::create('surveys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade'); // Автор
            $table->string('title');
            $table->string('access_type')->default('public'); // public, registered, link
            $table->dateTime('start_date')->nullable();
            $table->dateTime('end_date')->nullable();
            $table->boolean('is_infinite')->default(false); // Вечный опрос
            $table->unsignedInteger('views')->default(0); // <-- Количество просмотров
            $table->boolean('is_blocked')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('surveys');
    }
};
```

## File: database/migrations/2025_11_24_111552_create_questions_table.php
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('survey_id')->constrained()->onDelete('cascade');
            $table->string('title');
            $table->string('image_path')->nullable();
            $table->string('type'); // single_choice, text_input, etc.
            $table->boolean('is_required')->default(false);
            $table->integer('order')->default(0); // Порядок вопроса
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('questions');
    }
};
```

## File: database/migrations/2025_11_24_111557_create_question_options_table.php
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up() : void
    {
        Schema::create('question_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained()->onDelete('cascade');
            $table->string('option_text');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('question_options');
    }
};
```

## File: database/migrations/2025_11_25_135028_create_survey_entries_table.php
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::create('survey_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('survey_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->nullable()->constrained(); // Nullable, так как могут проходить гости
            $table->integer('duration')->nullable(); // <-- Время в секундах
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('survey_entries');
    }
};
```

## File: database/migrations/2025_11_25_136030_create_question_answers_table.php
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::create('question_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('survey_entry_id')->constrained()->onDelete('cascade');
            $table->foreignId('question_id')->constrained()->onDelete('cascade');
            // Здесь храним либо текст ответа, либо ID выбранной опции, либо путь к файлу
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('question_answers');
    }
};
```

## File: database/migrations/2026_09_25_170416_add_ai_report_fields_to_surveys_table.php
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surveys', function (Blueprint $table) {
            $table->longText('ai_report')->nullable()->after('is_blocked');
            $table->string('ai_report_status')->default('idle')->after('ai_report'); // idle, pending, completed, failed
            $table->text('ai_report_error')->nullable()->after('ai_report_status');
        });
    }

    public function down(): void
    {
        Schema::table('surveys', function (Blueprint $table) {
            $table->dropColumn(['ai_report', 'ai_report_status', 'ai_report_error']);
        });
    }
};
```

## File: database/migrations/2026_09_25_172009_create_jobs_table.php
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('jobs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('queue')->index();
            $table->longText('payload');
            $table->unsignedTinyInteger('attempts');
            $table->unsignedInteger('reserved_at')->nullable();
            $table->unsignedInteger('available_at');
            $table->unsignedInteger('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jobs');
    }
};
```

## File: database/.gitignore
```
*.sqlite*
```

## File: public/.htaccess
```
<IfModule mod_rewrite.c>
    <IfModule mod_negotiation.c>
        Options -MultiViews -Indexes
    </IfModule>

    RewriteEngine On

    # Handle Authorization Header
    RewriteCond %{HTTP:Authorization} .
    RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]

    # Handle X-XSRF-Token Header
    RewriteCond %{HTTP:x-xsrf-token} .
    RewriteRule .* - [E=HTTP_X_XSRF_TOKEN:%{HTTP:X-XSRF-Token}]

    # Redirect Trailing Slashes If Not A Folder...
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_URI} (.+)/$
    RewriteRule ^ %1 [L,R=301]

    # Send Requests To Front Controller...
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteRule ^ index.php [L]
</IfModule>
```

## File: public/index.php
```php
<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
```

## File: public/robots.txt
```
User-agent: *
Disallow:
```

## File: resources/js/bootstrap.js
```javascript
import axios from 'axios';
window.axios = axios;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
```

## File: routes/auth.php
```php
<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\VerifyEmailController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('register', [RegisteredUserController::class, 'create'])
        ->name('register');

    Route::post('register', [RegisteredUserController::class, 'store']);

    Route::get('login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');

    Route::post('login', [AuthenticatedSessionController::class, 'store']);

    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])
        ->name('password.request');

    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
        ->name('password.email');

    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])
        ->name('password.reset');

    Route::post('reset-password', [NewPasswordController::class, 'store'])
        ->name('password.store');
});

Route::middleware('auth')->group(function () {
    Route::get('verify-email', EmailVerificationPromptController::class)
        ->name('verification.notice');

    Route::get('verify-email/{id}/{hash}', VerifyEmailController::class)
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');

    Route::post('email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    Route::get('confirm-password', [ConfirmablePasswordController::class, 'show'])
        ->name('password.confirm');

    Route::post('confirm-password', [ConfirmablePasswordController::class, 'store']);

    Route::put('password', [PasswordController::class, 'update'])->name('password.update');

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});
```

## File: routes/console.php
```php
<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
```

## File: tests/Feature/Auth/AuthenticationTest.php
```php
<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }
}
```

## File: tests/Feature/Auth/EmailVerificationTest.php
```php
<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_verification_screen_can_be_rendered(): void
    {
        $user = User::factory()->unverified()->create();

        $response = $this->actingAs($user)->get('/verify-email');

        $response->assertStatus(200);
    }

    public function test_email_can_be_verified(): void
    {
        $user = User::factory()->unverified()->create();

        Event::fake();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );

        $response = $this->actingAs($user)->get($verificationUrl);

        Event::assertDispatched(Verified::class);
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $response->assertRedirect(route('dashboard', absolute: false).'?verified=1');
    }

    public function test_email_is_not_verified_with_invalid_hash(): void
    {
        $user = User::factory()->unverified()->create();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1('wrong-email')]
        );

        $this->actingAs($user)->get($verificationUrl);

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }
}
```

## File: tests/Feature/Auth/PasswordConfirmationTest.php
```php
<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PasswordConfirmationTest extends TestCase
{
    use RefreshDatabase;

    public function test_confirm_password_screen_can_be_rendered(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/confirm-password');

        $response->assertStatus(200);
    }

    public function test_password_can_be_confirmed(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/confirm-password', [
            'password' => 'password',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();
    }

    public function test_password_is_not_confirmed_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/confirm-password', [
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors();
    }
}
```

## File: tests/Feature/Auth/PasswordResetTest.php
```php
<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_password_link_screen_can_be_rendered(): void
    {
        $response = $this->get('/forgot-password');

        $response->assertStatus(200);
    }

    public function test_reset_password_link_can_be_requested(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_reset_password_screen_can_be_rendered(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
            $response = $this->get('/reset-password/'.$notification->token);

            $response->assertStatus(200);

            return true;
        });
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $response = $this->post('/reset-password', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'password',
                'password_confirmation' => 'password',
            ]);

            $response
                ->assertSessionHasNoErrors()
                ->assertRedirect(route('login'));

            return true;
        });
    }
}
```

## File: tests/Feature/Auth/PasswordUpdateTest.php
```php
<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertTrue(Hash::check('new-password', $user->refresh()->password));
    }

    public function test_correct_password_must_be_provided_to_update_password(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'wrong-password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('updatePassword', 'current_password')
            ->assertRedirect('/profile');
    }
}
```

## File: tests/Feature/Auth/RegistrationTest.php
```php
<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }
}
```

## File: tests/Feature/ExampleTest.php
```php
<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }
}
```

## File: tests/Feature/ProfileTest.php
```php
<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }
}
```

## File: tests/Unit/ExampleTest.php
```php
<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_that_true_is_true(): void
    {
        $this->assertTrue(true);
    }
}
```

## File: tests/TestCase.php
```php
<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    //
}
```

## File: .editorconfig
```
root = true

[*]
charset = utf-8
end_of_line = lf
indent_size = 4
indent_style = space
insert_final_newline = true
trim_trailing_whitespace = true

[*.md]
trim_trailing_whitespace = false

[*.{yml,yaml}]
indent_size = 2

[compose.yaml]
indent_size = 4
```

## File: .env.example
```
APP_NAME=Laravel
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost

APP_LOCALE=en
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=en_US

APP_MAINTENANCE_DRIVER=file
# APP_MAINTENANCE_STORE=database

# PHP_CLI_SERVER_WORKERS=4

BCRYPT_ROUNDS=12

LOG_CHANNEL=stack
LOG_STACK=single
LOG_DEPRECATIONS_CHANNEL=null
LOG_LEVEL=debug

DB_CONNECTION=sqlite
# DB_HOST=127.0.0.1
# DB_PORT=3306
# DB_DATABASE=laravel
# DB_USERNAME=root
# DB_PASSWORD=

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null

BROADCAST_CONNECTION=log
FILESYSTEM_DISK=local
QUEUE_CONNECTION=database

CACHE_STORE=database
# CACHE_PREFIX=

MEMCACHED_HOST=127.0.0.1

REDIS_CLIENT=phpredis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

MAIL_MAILER=log
MAIL_SCHEME=null
MAIL_HOST=127.0.0.1
MAIL_PORT=2525
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_FROM_ADDRESS="hello@example.com"
MAIL_FROM_NAME="${APP_NAME}"

AWS_ACCESS_KEY_ID=
AWS_SECRET_ACCESS_KEY=
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=
AWS_USE_PATH_STYLE_ENDPOINT=false

VITE_APP_NAME="${APP_NAME}"
```

## File: .gitattributes
```
* text=auto eol=lf

*.blade.php diff=html
*.css diff=css
*.html diff=html
*.md diff=markdown
*.php diff=php

/.github export-ignore
CHANGELOG.md export-ignore
.styleci.yml export-ignore
```

## File: artisan
```
#!/usr/bin/env php
<?php

use Illuminate\Foundation\Application;
use Symfony\Component\Console\Input\ArgvInput;

define('LARAVEL_START', microtime(true));

// Register the Composer autoloader...
require __DIR__.'/vendor/autoload.php';

// Bootstrap Laravel and handle the command...
/** @var Application $app */
$app = require_once __DIR__.'/bootstrap/app.php';

$status = $app->handleCommand(new ArgvInput);

exit($status);
```

## File: composer.json
```json
{
    "$schema": "https://getcomposer.org/schema.json",
    "name": "laravel/laravel",
    "type": "project",
    "description": "The skeleton application for the Laravel framework.",
    "keywords": ["laravel", "framework"],
    "license": "MIT",
    "require": {
        "php": "^8.2",
        "barryvdh/laravel-dompdf": "^3.1",
        "laravel/framework": "^12.0",
        "laravel/tinker": "^2.10.1",
        "maatwebsite/excel": "^3.1"
    },
    "require-dev": {
        "fakerphp/faker": "^1.23",
        "laravel/breeze": "^2.3",
        "laravel/pail": "^1.2.2",
        "laravel/pint": "^1.24",
        "laravel/sail": "^1.41",
        "mockery/mockery": "^1.6",
        "nunomaduro/collision": "^8.6",
        "phpunit/phpunit": "^11.5.3"
    },
    "autoload": {
        "psr-4": {
            "App\\": "app/",
            "Database\\Factories\\": "database/factories/",
            "Database\\Seeders\\": "database/seeders/"
        }
    },
    "autoload-dev": {
        "psr-4": {
            "Tests\\": "tests/"
        }
    },
    "scripts": {
        "setup": [
            "composer install",
            "@php -r \"file_exists('.env') || copy('.env.example', '.env');\"",
            "@php artisan key:generate",
            "@php artisan migrate --force",
            "npm install",
            "npm run build"
        ],
        "dev": [
            "Composer\\Config::disableProcessTimeout",
            "npx concurrently -c \"#93c5fd,#c4b5fd,#fb7185,#fdba74\" \"php artisan serve\" \"php artisan queue:listen --tries=1\" \"php artisan pail --timeout=0\" \"npm run dev\" --names=server,queue,logs,vite --kill-others"
        ],
        "test": [
            "@php artisan config:clear --ansi",
            "@php artisan test"
        ],
        "post-autoload-dump": [
            "Illuminate\\Foundation\\ComposerScripts::postAutoloadDump",
            "@php artisan package:discover --ansi"
        ],
        "post-update-cmd": [
            "@php artisan vendor:publish --tag=laravel-assets --ansi --force"
        ],
        "post-root-package-install": [
            "@php -r \"file_exists('.env') || copy('.env.example', '.env');\""
        ],
        "post-create-project-cmd": [
            "@php artisan key:generate --ansi",
            "@php -r \"file_exists('database/database.sqlite') || touch('database/database.sqlite');\"",
            "@php artisan migrate --graceful --ansi"
        ],
        "pre-package-uninstall": [
            "Illuminate\\Foundation\\ComposerScripts::prePackageUninstall"
        ]
    },
    "extra": {
        "laravel": {
            "dont-discover": []
        }
    },
    "config": {
        "optimize-autoloader": true,
        "preferred-install": "dist",
        "sort-packages": true,
        "allow-plugins": {
            "pestphp/pest-plugin": true,
            "php-http/discovery": true
        }
    },
    "minimum-stability": "stable",
    "prefer-stable": true
}
```

## File: phpunit.xml
```xml
<?xml version="1.0" encoding="UTF-8"?>
<phpunit xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
         xsi:noNamespaceSchemaLocation="vendor/phpunit/phpunit/phpunit.xsd"
         bootstrap="vendor/autoload.php"
         colors="true"
>
    <testsuites>
        <testsuite name="Unit">
            <directory>tests/Unit</directory>
        </testsuite>
        <testsuite name="Feature">
            <directory>tests/Feature</directory>
        </testsuite>
    </testsuites>
    <source>
        <include>
            <directory>app</directory>
        </include>
    </source>
    <php>
        <env name="APP_ENV" value="testing"/>
        <env name="APP_MAINTENANCE_DRIVER" value="file"/>
        <env name="BCRYPT_ROUNDS" value="4"/>
        <env name="BROADCAST_CONNECTION" value="null"/>
        <env name="CACHE_STORE" value="array"/>
        <env name="DB_CONNECTION" value="sqlite"/>
        <env name="DB_DATABASE" value=":memory:"/>
        <env name="MAIL_MAILER" value="array"/>
        <env name="QUEUE_CONNECTION" value="sync"/>
        <env name="SESSION_DRIVER" value="array"/>
        <env name="PULSE_ENABLED" value="false"/>
        <env name="TELESCOPE_ENABLED" value="false"/>
        <env name="NIGHTWATCH_ENABLED" value="false"/>
    </php>
</phpunit>
```

## File: postcss.config.js
```javascript
export default {
    plugins: {
        tailwindcss: {},
        autoprefixer: {},
    },
};
```

## File: README.md
```markdown
<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
```

## File: tailwind.config.js
```javascript
import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
        },
    },

    plugins: [forms],
};
```

## File: vite.config.js
```javascript
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
    ],
});
```

## File: app/Exports/SurveyRawSheet.php
```php
<?php

namespace App\Exports;

use App\Models\QuestionAnswer;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

// ДОБАВЛЯЕМ эти два интерфейса:
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Maatwebsite\Excel\Concerns\WithTitle;

class SurveyRawSheet implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles
{
    protected $surveyId;

    public function __construct($surveyId)
    {
        $this->surveyId = $surveyId;
    }

    public function collection()
    {
        // Берем все ответы для конкретного опроса
        return QuestionAnswer::query()
            ->with(['question', 'surveyEntry.user'])
            ->whereHas('question', function ($q) {
                $q->where('survey_id', $this->surveyId);
            })
            ->get();
    }

    public function headings(): array
    {
        return [
            'Дата',
            'Пользователь',
            'Вопрос',
            'Ответ',
        ];
    }


    public function title(): string
    {
        return 'Подробная информация об ответах'; // <-- ПЕРЕВОД
    }
    public function map($answer): array
    {
        $question = $answer->question;
        $answerValue = $answer->value;

        // Если это вопрос с вариантами выбора
        if (in_array($question->type, ['single_choice', 'multiple_choice', 'dropdown'])) {
            // Ищем опцию, ID которой совпадает с value ответа
            $option = $question->options->firstWhere('id', (int) $answerValue);

            // Если опция найдена, используем ее текст
            if ($option) {
                $answerValue = $option->option_text;
            }
        }

        // Если это файл, добавляем предупреждение
        if ($question->type === 'file_upload') {
            $answerValue = 'Файл: ' . $answerValue;
        }

        return [
            $answer->created_at->format('d.m.Y H:i'),
            $answer->surveyEntry->user ? $answer->surveyEntry->user->name : 'Гость',
            $question->title,
            $answerValue, // <-- ИСПОЛЬЗУЕМ ПРЕОБРАЗОВАННОЕ ЗНАЧЕНИЕ
        ];
    }

    public function styles(Worksheet $sheet)
    {
        // Применяем жирный шрифт к первой строке (заголовкам)
        $styles = [
            1 => ['font' => ['bold' => true]],
        ];

        // ИСПРАВЛЕНИЕ 1.2: Выравнивание всех столбцов по левому краю (кроме первой строки)
        $sheet->getStyle('A2:D' . $sheet->getHighestRow())
            ->getAlignment()
            ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT);

        return $styles;
    }
}
```

## File: app/Http/Controllers/SurveyAiReportController.php
```php
<?php

namespace App\Http\Controllers;

use App\Models\Survey;
use App\Jobs\GenerateSurveyAiReportJob;
use Illuminate\Http\JsonResponse;

class SurveyAiReportController extends Controller
{
    /**
     * Запуск джобы сгенерировать отчет
     */
    public function generate(Survey $survey): JsonResponse
    {
        // Проверка прав (например, только автор или админ)
        // $this->authorize('update', $survey);

        if ($survey->isReportPending()) {
            return response()->json([
                'status' => 'pending',
                'message' => 'Отчет уже находится в процессе генерации.'
            ]);
        }

        // Ставим джобу в очередь
        GenerateSurveyAiReportJob::dispatch($survey);

        return response()->json([
            'status' => 'pending',
            'message' => 'Запрос принят. Отчет генерируется...'
        ]);
    }

    /**
     * Проверка статуса (Polling)
     */
    public function status(Survey $survey): JsonResponse
    {
        return response()->json([
            'status' => $survey->ai_report_status ?? 'idle',
            'report' => $survey->ai_report,
            'error'  => $survey->ai_report_error,
        ]);
    }
}
```

## File: app/Http/Requests/ProfileUpdateRequest.php
```php
<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
            'avatar' => ['nullable', 'image', 'max:2048'],
            'remove_avatar' => ['nullable', 'boolean'],
        ];
    }
}
```

## File: app/Models/Question.php
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Question extends Model
{
    protected $guarded = [];

    public function options()
    {
        return $this->hasMany(QuestionOption::class);
    }
    public function answers()
    {
        return $this->hasMany(QuestionAnswer::class);
    }
    public function survey()
    {
        return $this->belongsTo(Survey::class);
    }
}
```

## File: app/Models/QuestionAnswer.php
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class QuestionAnswer extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $fillable = [
        'survey_entry_id',
        'question_id',
        'value',
    ];

    public function setValueAttribute($value)
    {
        if ($value === null) {
            $this->attributes['value'] = null;
            return;
        }

        $this->attributes['value'] = Crypt::encryptString($value);
    }

    public function getValueAttribute($value)
    {
        if ($value === null) {
            return null;
        }

        try {
            return Crypt::decryptString($value);
        } catch (\Exception $e) {
            return $value;
        }
    }

    // --- СВЯЗИ ---

    public function question()
    {
        return $this->belongsTo(Question::class);
    }

    public function surveyEntry()
    {
        return $this->belongsTo(SurveyEntry::class, 'survey_entry_id');
    }


    public function entry()
    {
        return $this->belongsTo(SurveyEntry::class, 'survey_entry_id');
    }
}
```

## File: app/Models/SurveyEntry.php
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SurveyEntry extends Model
{
    protected $guarded = [];

    public function answers()
    {
        return $this->hasMany(QuestionAnswer::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function survey()
    {
        return $this->belongsTo(Survey::class);
    }
}
```

## File: app/Providers/AppServiceProvider.php
```php
<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (config('app.env') === 'production') {
            URL::forceScheme('https');
        }
    }
}
```

## File: bootstrap/app.php
```php
<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\CheckIfBanned;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {

        $middleware->web(append: [
            CheckIfBanned::class,
        ]);

    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
```

## File: config/filesystems.php
```php
<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default filesystem disk that should be used
    | by the framework. The "local" disk, as well as a variety of cloud
    | based disks are available to your application for file storage.
    |
    */

    'default' => env('FILESYSTEM_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    |
    | Below you may configure as many filesystem disks as necessary, and you
    | may even configure multiple disks for the same driver. Examples for
    | most supported storage drivers are configured here for reference.
    |
    | Supported drivers: "local", "ftp", "sftp", "s3"
    |
    */

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => true,
            'throw' => false,
            'report' => false,
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => env('APP_URL').'/storage',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => false,
            'report' => false,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    |
    | Here you may configure the symbolic links that will be created when the
    | `storage:link` Artisan command is executed. The array keys should be
    | the locations of the links and the values should be their targets.
    |
    */

    'links' => [
        public_path('storage') => storage_path('app/public'),
        base_path('public_html') => base_path('public'),
    ],

];
```

## File: config/services.php
```php
<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],
    'openrouter' => [
        'api_key' => env('OPENROUTER_API_KEY'),
        'model'   => env('OPENROUTER_MODEL', 'deepseek/deepseek/deepseek-v4-flash-0731'),
        'url'     => 'https://openrouter.ai/api/v1/chat/completions',
    ],

];
```

## File: resources/views/admin/layout.blade.php
```php
<x-app-layout>
    <div class="admin-container">

        {{ $slot }}
    </div>
</x-app-layout>
```

## File: resources/views/errors/404.blade.php
```php
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 - Доступ запрещен</title>
    @vite(['resources/js/app.js'])
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
</head>

<body>

<div class="wrapper">

    @include('layouts.navigation')
    <div class="error-page">
        <div class="error-container" data-aos="zoom-in">
            <h1>404</h1>
            <h3>Не найдено</h3>


            <a href="{{ url('/') }}" class="nav-link1">Вернуться на главную</a>
        </div>
    </div>
    @include('layouts.footer')
</div>

</body>
</html>
<script>
    AOS.init({
        offset: 30,
        delay: 0,
        duration: 350,
        once: true,
        anchorPlacement: 'top-bottom',
    });
</script>
```

## File: resources/views/layouts/navigation.blade.php
```php
<hr>
<header>
    <nav>
        <a href="{{ route('main_page') }}">
            <svg viewBox="0 0 244 76" fill="none" xmlns="http://www.w3.org/2000/svg">
                <g clip-path="url(#clip0_70_69)">
                    <path d="M98.4506 21.2727C98.4506 24.1065 97.8996 26.497 96.7975 28.4442C95.6955 30.3832 94.2082 31.8539 92.3355 32.8565C90.4629 33.8509 88.3748 34.348 86.0713 34.348C83.7513 34.348 81.6549 33.8467 79.7823 32.8441C77.9179 31.8332 76.4347 30.3583 75.3327 28.4194C74.2389 26.4722 73.6921 24.09 73.6921 21.2727C73.6921 18.4389 74.2389 16.0526 75.3327 14.1136C76.4347 12.1664 77.9179 10.6957 79.7823 9.70135C81.6549 8.69874 83.7513 8.19744 86.0713 8.19744C88.3748 8.19744 90.4629 8.69874 92.3355 9.70135C94.2082 10.6957 95.6955 12.1664 96.7975 14.1136C97.8996 16.0526 98.4506 18.4389 98.4506 21.2727ZM91.3412 21.2727C91.3412 19.7481 91.1382 18.4638 90.7322 17.4197C90.3345 16.3674 89.742 15.572 88.9549 15.0334C88.176 14.4865 87.2148 14.2131 86.0713 14.2131C84.9279 14.2131 83.9626 14.4865 83.1754 15.0334C82.3965 15.572 81.8041 16.3674 81.398 17.4197C81.0003 18.4638 80.8014 19.7481 80.8014 21.2727C80.8014 22.7973 81.0003 24.0858 81.398 25.1381C81.8041 26.1822 82.3965 26.9776 83.1754 27.5245C83.9626 28.0631 84.9279 28.3324 86.0713 28.3324C87.2148 28.3324 88.176 28.0631 88.9549 27.5245C89.742 26.9776 90.3345 26.1822 90.7322 25.1381C91.1382 24.0858 91.3412 22.7973 91.3412 21.2727ZM104.098 34V8.54545H111.008V18.4886H120.156V8.54545H127.067V34H120.156V24.0568H111.008V34H104.098ZM131.953 34V28.6804L132.649 28.581C133.494 28.4484 134.194 28.0838 134.749 27.4872C135.313 26.8823 135.744 25.9253 136.042 24.6161C136.348 23.2987 136.543 21.5047 136.626 19.2344L137.024 8.54545H155.468V34H148.806V13.9148H143.387L142.99 21.919C142.841 24.8854 142.443 27.2511 141.797 29.016C141.15 30.7809 140.168 32.0528 138.851 32.8317C137.533 33.6106 135.797 34 133.643 34H131.953ZM167.803 34H160.345L168.747 8.54545H178.193L186.595 34H179.138L173.57 15.5554H173.371L167.803 34ZM166.411 23.9574H180.43V29.1278H166.411V23.9574ZM191.497 8.54545H198.407V21.8693H198.606L207.654 8.54545H213.521V34H206.61V20.6264H206.461L197.264 34H191.497V8.54545ZM205.02 1.68466H209.345C209.337 3.30043 208.719 4.59304 207.493 5.5625C206.267 6.52367 204.613 7.00426 202.534 7.00426C200.437 7.00426 198.776 6.52367 197.55 5.5625C196.323 4.59304 195.714 3.30043 195.723 1.68466H199.998C199.99 2.20668 200.176 2.68726 200.558 3.12642C200.947 3.55729 201.606 3.77273 202.534 3.77273C203.42 3.77273 204.054 3.56143 204.435 3.13885C204.817 2.71626 205.011 2.23153 205.02 1.68466ZM219.24 34V8.54545H226.15V18.4886H235.298V8.54545H242.208V34H235.298V24.0568H226.15V34H219.24Z" fill="#966EBD"/>
                    <path d="M98.4027 55.2727C98.4027 58.1065 97.8517 60.497 96.7497 62.4442C95.6477 64.3832 94.1603 65.8539 92.2877 66.8565C90.4151 67.8509 88.327 68.348 86.0235 68.348C83.7034 68.348 81.6071 67.8467 79.7344 66.8441C77.8701 65.8332 76.3869 64.3583 75.2848 62.4194C74.1911 60.4722 73.6442 58.09 73.6442 55.2727C73.6442 52.4389 74.1911 50.0526 75.2848 48.1136C76.3869 46.1664 77.8701 44.6957 79.7344 43.7013C81.6071 42.6987 83.7034 42.1974 86.0235 42.1974C88.327 42.1974 90.4151 42.6987 92.2877 43.7013C94.1603 44.6957 95.6477 46.1664 96.7497 48.1136C97.8517 50.0526 98.4027 52.4389 98.4027 55.2727ZM91.2934 55.2727C91.2934 53.7481 91.0904 52.4638 90.6843 51.4197C90.2866 50.3674 89.6942 49.572 88.907 49.0334C88.1281 48.4865 87.1669 48.2131 86.0235 48.2131C84.88 48.2131 83.9147 48.4865 83.1275 49.0334C82.3486 49.572 81.7562 50.3674 81.3502 51.4197C80.9525 52.4638 80.7536 53.7481 80.7536 55.2727C80.7536 56.7973 80.9525 58.0858 81.3502 59.1381C81.7562 60.1822 82.3486 60.9776 83.1275 61.5245C83.9147 62.0631 84.88 62.3324 86.0235 62.3324C87.1669 62.3324 88.1281 62.0631 88.907 61.5245C89.6942 60.9776 90.2866 60.1822 90.6843 59.1381C91.0904 58.0858 91.2934 56.7973 91.2934 55.2727ZM126.192 42.5455V68H119.38V48.0142H110.78V68H103.969V42.5455H126.192ZM131.838 68V42.5455H142.825C144.715 42.5455 146.368 42.9183 147.785 43.6641C149.201 44.4098 150.304 45.458 151.091 46.8086C151.878 48.1592 152.271 49.7377 152.271 51.544C152.271 53.367 151.865 54.9454 151.053 56.2795C150.25 57.6135 149.119 58.641 147.66 59.3619C146.21 60.0827 144.516 60.4432 142.577 60.4432H136.014V55.0739H141.185C141.997 55.0739 142.689 54.933 143.26 54.6513C143.84 54.3613 144.284 53.9511 144.59 53.4208C144.905 52.8905 145.063 52.2649 145.063 51.544C145.063 50.8149 144.905 50.1934 144.59 49.6797C144.284 49.1577 143.84 48.7599 143.26 48.4865C142.689 48.2048 141.997 48.0639 141.185 48.0639H138.749V68H131.838ZM180.691 55.2727C180.691 58.1065 180.14 60.497 179.038 62.4442C177.936 64.3832 176.449 65.8539 174.576 66.8565C172.703 67.8509 170.615 68.348 168.312 68.348C165.992 68.348 163.895 67.8467 162.023 66.8441C160.158 65.8332 158.675 64.3583 157.573 62.4194C156.479 60.4722 155.933 58.09 155.933 55.2727C155.933 52.4389 156.479 50.0526 157.573 48.1136C158.675 46.1664 160.158 44.6957 162.023 43.7013C163.895 42.6987 165.992 42.1974 168.312 42.1974C170.615 42.1974 172.703 42.6987 174.576 43.7013C176.449 44.6957 177.936 46.1664 179.038 48.1136C180.14 50.0526 180.691 52.4389 180.691 55.2727ZM173.582 55.2727C173.582 53.7481 173.379 52.4638 172.973 51.4197C172.575 50.3674 171.982 49.572 171.195 49.0334C170.416 48.4865 169.455 48.2131 168.312 48.2131C167.168 48.2131 166.203 48.4865 165.416 49.0334C164.637 49.572 164.044 50.3674 163.638 51.4197C163.241 52.4638 163.042 53.7481 163.042 55.2727C163.042 56.7973 163.241 58.0858 163.638 59.1381C164.044 60.1822 164.637 60.9776 165.416 61.5245C166.203 62.0631 167.168 62.3324 168.312 62.3324C169.455 62.3324 170.416 62.0631 171.195 61.5245C171.982 60.9776 172.575 60.1822 172.973 59.1381C173.379 58.0858 173.582 56.7973 173.582 55.2727ZM208.878 52.0909H201.868C201.818 51.5109 201.685 50.9847 201.47 50.5124C201.263 50.0401 200.973 49.6341 200.6 49.2944C200.235 48.9464 199.792 48.6812 199.27 48.4989C198.748 48.3084 198.156 48.2131 197.493 48.2131C196.333 48.2131 195.351 48.4948 194.547 49.0582C193.752 49.6217 193.147 50.4296 192.732 51.4819C192.326 52.5342 192.123 53.7978 192.123 55.2727C192.123 56.8305 192.33 58.1355 192.745 59.1879C193.167 60.2319 193.776 61.0191 194.572 61.5494C195.367 62.0714 196.324 62.3324 197.443 62.3324C198.081 62.3324 198.653 62.2537 199.158 62.0962C199.664 61.9305 200.103 61.6944 200.476 61.3878C200.848 61.0812 201.151 60.7125 201.383 60.2816C201.623 59.8424 201.785 59.3494 201.868 58.8026L208.878 58.8523C208.795 59.9295 208.492 61.0273 207.97 62.146C207.448 63.2563 206.707 64.2837 205.745 65.2283C204.793 66.1647 203.612 66.9187 202.203 67.4904C200.795 68.0621 199.158 68.348 197.294 68.348C194.957 68.348 192.861 67.8467 191.005 66.8441C189.157 65.8415 187.694 64.3666 186.617 62.4194C185.548 60.4722 185.014 58.09 185.014 55.2727C185.014 52.4389 185.561 50.0526 186.655 48.1136C187.748 46.1664 189.223 44.6957 191.079 43.7013C192.935 42.6987 195.007 42.1974 197.294 42.1974C198.901 42.1974 200.38 42.417 201.731 42.8562C203.082 43.2953 204.266 43.9375 205.286 44.7827C206.305 45.6196 207.125 46.6512 207.747 47.8775C208.368 49.1038 208.745 50.5083 208.878 52.0909ZM217.613 51.0966H222.883C225.029 51.0966 226.901 51.4405 228.501 52.1282C230.108 52.8159 231.355 53.7854 232.242 55.0366C233.137 56.2878 233.58 57.7585 233.572 59.4489C233.58 61.1392 233.137 62.6265 232.242 63.9109C231.355 65.1952 230.108 66.1978 228.501 66.9187C226.901 67.6396 225.029 68 222.883 68H213.387V42.5455H220.297V62.581H222.883C223.72 62.581 224.42 62.4442 224.983 62.1708C225.555 61.8974 225.986 61.5204 226.276 61.0398C226.574 60.5592 226.719 60.0123 226.711 59.3991C226.719 58.5291 226.396 57.8082 225.741 57.2365C225.087 56.6565 224.134 56.3665 222.883 56.3665H217.613V51.0966ZM242.272 42.5455V68H235.361V42.5455H242.272Z" fill="#FFC26D"/>
                    <circle cx="30.5" cy="38.5" r="25" stroke="#966EBD" stroke-width="11"/>
                    <rect x="20.7466" y="27.1206" width="24.0901" height="11" transform="rotate(44.7671 20.7466 27.1206)" fill="#FFC26D"/>
                    <rect x="30.0403" y="36.339" width="38.507" height="11" transform="rotate(-45.2329 30.0403 36.339)" fill="#FFC26D"/>
                </g>
                <defs>
                    <clipPath id="clip0_70_69">
                        <rect width="244" height="76" fill="white"/>
                    </clipPath>
                </defs>
            </svg>
        </a>

        <div class="hamburger" id="hamburger-btn">
            <span></span>
            <span></span>
            <span></span>
        </div>

        <div class="nav-menu" id="nav-menu">
            <div class="nav-left">
                <a href="{{ route('surveys.index') }}" class="nav-link1">Пройти опрос</a>
                @auth
                    <a href="{{ route('surveys.create') }}" class="nav-link2">Создать опрос</a>
                @endauth
                @if(Auth::check() && Auth::user()->is_admin)
                    <a href="{{ route('admin.index') }}" class="nav-link1">
                        Панель администратора
                    </a>
                @endif
            </div>

            <div class="nav-right">
                @guest
                    <a href="{{ route('login') }}" class="nav-link2">Войти</a>
                    <a href="{{ route('register') }}" class="nav-link1">Регистрация</a>
                @endguest

                @auth
                    <a href="{{ route('profile.edit') }}" class="nav-link1">
                        {{ Auth::user()->name }}
                    </a>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="nav-link2">
                            Выход
                        </button>
                    </form>
                @endauth
            </div>
        </div>
    </nav>
</header>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const hamburger = document.getElementById('hamburger-btn');
        const menu = document.getElementById('nav-menu');

        hamburger.addEventListener('click', function() {
            menu.classList.toggle('active');
            hamburger.classList.toggle('active'); // Можно добавить анимацию крестика
        });
    });
</script>
```

## File: resources/views/surveys/export_pdf.blade.php
```php
<!DOCTYPE html>
<html>
<head>
    <title>Сводный Отчет по Опросу: {{ $survey->title }}</title>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <style>
        @font-face {
            font-family: 'DejaVu Sans';
            src: url('{{ storage_path('fonts/DejaVuSans.ttf') }}') format('truetype');
            font-weight: normal;
            font-style: normal;
        }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 14px; }
        h1 { text-align: center; color: #000; }
        .question-block { margin-bottom: 25px; padding: 15px; border-radius: 5px; background-color: #ffffff; page-break-inside: avoid; }
        .question-title { font-size: 1.2em; color: #966EBD; margin-bottom: 10px; font-weight: bold}
        .summary-row { display: flex; justify-content: space-between; padding: 5px 0; border-bottom: 1px dotted #ccc; }
        .answer-label { width: 70%; }
        .answer-count { width: 15%; text-align: right; font-weight: bold; color: #000; }
        .answer-percent { width: 15%; text-align: right; font-weight: bold; color: #000; }
    </style>
</head>
<body>
<h1>Сводный Отчет</h1>
<h2>{{ $survey->title }}</h2>
<p>Дата отчета: {{ \Carbon\Carbon::now('Asia/Yekaterinburg')->format('d.m.Y H:i') }}</p>

<hr>

@php
    $currentQuestionTitle = null;
@endphp

@foreach($summaryData as $row)
    @if($row['Вариант'] === null && $row['Вопрос'])
        @if($currentQuestionTitle !== null)
            </div> @endif
<div class="question-block">
    <div class="question-title">
        {{ $row['Вопрос'] }}
        @php
            $totalAnswers = $row['Общий_Ответов'];
        @endphp
        @if($totalAnswers !== null)
            <span style="font-size: 0.9em; color: #000; font-style: normal; margin-left: 10px;">
                        (Всего голосов: {{ $totalAnswers }})
                     </span>
        @endif
    </div>
    @php
        $currentQuestionTitle = $row['Вопрос'];
    @endphp
    @elseif($currentQuestionTitle !== null)
        <div class="summary-row">
            <span class="answer-label">{{ $row['Вариант'] }}</span>
            <span class="answer-count">{{ $row['Количество'] }}</span>
            <span class="answer-percent">{{ $row['Процент'] }}</span>
        </div>
    @endif
    @endforeach


</body>
</html>
```

## File: resources/views/vendor/pagination/custom.blade.php
```php
@if ($paginator->hasPages())
    <nav class="pagination">
        <ul class="pagination-list">

            @if ($paginator->onFirstPage())
                <li class="disabled">«</li>
            @else
                <li>
                    <a href="{{ $paginator->previousPageUrl() }}">«</a>
                </li>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li class="dots">{{ $element }}</li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <li class="active">{{ $page }}</li>
                        @else
                            <li>
                                <a href="{{ $url }}">{{ $page }}</a>
                            </li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <li>
                    <a href="{{ $paginator->nextPageUrl() }}">»</a>
                </li>
            @else
                <li class="disabled">»</li>
            @endif

        </ul>
    </nav>
@endif
```

## File: package.json
```json
{
    "$schema": "https://www.schemastore.org/package.json",
    "private": true,
    "type": "module",
    "scripts": {
        "build": "vite build",
        "dev": "vite"
    },
    "devDependencies": {
        "@tailwindcss/forms": "^0.5.2",
        "@tailwindcss/vite": "^4.0.0",
        "alpinejs": "^3.4.2",
        "autoprefixer": "^10.4.2",
        "axios": "^1.11.0",
        "concurrently": "^9.0.1",
        "laravel-vite-plugin": "^2.0.0",
        "postcss": "^8.4.31",
        "tailwindcss": "^3.1.0",
        "vite": "^7.0.7"
    },
    "dependencies": {
        "chart.js": "^4.5.1",
        "chartjs-plugin-datalabels": "^2.2.0",
        "sortablejs": "^1.15.6"
    }
}
```

## File: start.sh
```bash
#!/bin/sh

# 1. Очищаем кэш конфигурации
php artisan config:clear

php artisan storage:link --force

# 2. Полностью сбрасываем БД, пересоздаем таблицы и накатываем сиды заново
php artisan migrate:fresh --force --seed

# 3. Запускаем обработчик очередей в фоновом режиме (&)
php artisan queue:work --tries=3 --timeout=300 &

# 4. Запускаем основной веб-сервер (он остается в фокусе, чтобы контейнер не выключился)
php artisan serve --host=0.0.0.0 --port=10000
```

## File: app/Models/Survey.php
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Survey extends Model
{
    protected $guarded = [];

    protected $casts = [
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'is_infinite' => 'boolean',
        'is_blocked' => 'boolean',
    ];

    public function questions()
    {
        return $this->hasMany(Question::class)->orderBy('order');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function entries()
    {
        return $this->hasMany(SurveyEntry::class);
    }

    // Вспомогательные методы статусов
    public function isReportPending(): bool
    {
        return $this->ai_report_status === 'pending';
    }

    public function isReportCompleted(): bool
    {
        return $this->ai_report_status === 'completed';
    }

    public function isReportFailed(): bool
    {
        return $this->ai_report_status === 'failed';
    }
}
```

## File: database/seeders/DatabaseSeeder.php
```php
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
        $admin = User::firstOrCreate(
            ['email' => 'admin@admin.com'],
            [
                'name' => 'ADMIN😎😎😎',
                'password' => Hash::make('123456789'),
                'is_admin' => true,
                'avatar_path' => 'avatars/admin.png',
            ]
        );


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
```

## File: resources/views/admin/users.blade.php
```php
<x-app-layout>
    <div class="admin-container">
        <h1>Панель администратора</h1>

        @if (session('success'))
            <div style="background: #e5c9ff; color: #8855b0; padding: 1rem; margin-bottom: 1rem; border-radius: 13px;">
                {{ session('success') }}
            </div>
        @endif

        <div class="admin-nav">
            <a href="{{ route('admin.surveys') }}" class="{{ request()->routeIs('admin.surveys') ? 'active' : '' }}">
                Опросы
            </a>
            <a href="{{ route('admin.users') }}" class="{{ request()->routeIs('admin.users') ? 'active' : '' }}">
                Пользователи
            </a>
        </div>

        <h3>Управление пользователями</h3>

        <form method="GET" action="{{ route('admin.users') }}">
            <input type="text" name="search" placeholder="Поиск по имени" value="{{ request('search') }}" class="admin-input">
            <button type="submit" class="nav-link1">Поиск</button>
            @if(request('search'))
                <a href="{{ route('admin.users') }}" class="nav-link2">Сбросить</a>
            @endif
        </form>

        <table class="admin-table">
            <thead>
            <tr>
                <th>Имя</th>
                <th>Email</th>
                <th>Опросов</th>
                <th>Статус</th>
                <th>Действия</th>
            </tr>
            </thead>
            <tbody>
            @foreach($users as $user)
                <tr>
                    <td><a href="{{ route('user.profile', $user) }}"
                           style="text-decoration: none; font-weight: bold; color: {{ $user->is_admin ? '#966EBD' : 'black' }};">
                            {{ $user->name }}
                        </a></td>
                    <td>{{ $user->email }}</td>
                    <td>{{ $user->surveys_count }}</td>
                    <td>
                        @if($user->is_banned)
                            <span style="color: #966EBD; font-weight: bold;">Забанен</span>
                        @else
                            <span>Активен</span>
                        @endif
                    </td>
                    <td>
                        <form action="{{ route('admin.user.toggle_ban', $user) }}" method="POST">
                            @csrf
                            <button type="submit" class="nav-link1 {{ $user->is_banned ? 'nav-link2' : 'nav-link1' }}">
                                {{ $user->is_banned ? 'Разблокировать' : 'Заблокировать' }}
                            </button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>

        {{ $users->links() }}
    </div>
</x-app-layout>
```

## File: resources/views/auth/register.blade.php
```php
<x-app-layout>
    <div class="form-container2" data-aos="zoom-in">

        <h2 style="text-align: center; margin-bottom: 20px;">Регистрация</h2>

        <form method="POST" action="{{ route('register') }}" novalidate>
            @csrf

            <div>
                <label for="name">Имя</label>
                <input id="name"
                       type="text"
                       name="name"
                       value="{{ old('name') }}"
                       required
                       autofocus
                       autocomplete="name"
                       class="@error('name') input-error @enderror">

                @error('name')
                <div class="error-message">{{ $message }}</div>
                @enderror
            </div>

            <div>
                <label for="email">Email</label>
                <input id="email"
                       type="email"
                       name="email"
                       value="{{ old('email') }}"
                       required
                       autocomplete="username"
                       class="@error('email') input-error @enderror">

                @error('email')
                <div class="error-message">{{ $message }}</div>
                @enderror
            </div>

            <div>
                <label for="password">Пароль</label>
                <input id="password"
                       type="password"
                       name="password"
                       required
                       autocomplete="new-password"
                       class="@error('password') input-error @enderror">

                @error('password')
                <div class="error-message">{{ $message }}</div>
                @enderror
            </div>

            <div>
                <label for="password_confirmation">Повторите пароль</label>
                <input id="password_confirmation"
                       type="password"
                       name="password_confirmation"
                       required
                       autocomplete="new-password"
                       class="@error('password_confirmation') input-error @enderror">

                @error('password_confirmation')
                <div class="error-message">{{ $message }}</div>
                @enderror
            </div>

            <div>
                <a href="{{ route('login') }}">
                    Уже есть аккаунт?
                </a>

                <button type="submit" class="btn-primary">Зарегистрироваться</button>
            </div>
        </form>
    </div>
</x-app-layout>
```

## File: resources/views/layouts/footer.blade.php
```php
<footer>
    <div class="footer-container">
        <div class="footer-card">
            <a href="{{ route('main_page') }}" >
                <svg viewBox="0 0 244 76" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <g clip-path="url(#clip0_70_69)">
                        <path d="M98.4506 21.2727C98.4506 24.1065 97.8996 26.497 96.7975 28.4442C95.6955 30.3832 94.2082 31.8539 92.3355 32.8565C90.4629 33.8509 88.3748 34.348 86.0713 34.348C83.7513 34.348 81.6549 33.8467 79.7823 32.8441C77.9179 31.8332 76.4347 30.3583 75.3327 28.4194C74.2389 26.4722 73.6921 24.09 73.6921 21.2727C73.6921 18.4389 74.2389 16.0526 75.3327 14.1136C76.4347 12.1664 77.9179 10.6957 79.7823 9.70135C81.6549 8.69874 83.7513 8.19744 86.0713 8.19744C88.3748 8.19744 90.4629 8.69874 92.3355 9.70135C94.2082 10.6957 95.6955 12.1664 96.7975 14.1136C97.8996 16.0526 98.4506 18.4389 98.4506 21.2727ZM91.3412 21.2727C91.3412 19.7481 91.1382 18.4638 90.7322 17.4197C90.3345 16.3674 89.742 15.572 88.9549 15.0334C88.176 14.4865 87.2148 14.2131 86.0713 14.2131C84.9279 14.2131 83.9626 14.4865 83.1754 15.0334C82.3965 15.572 81.8041 16.3674 81.398 17.4197C81.0003 18.4638 80.8014 19.7481 80.8014 21.2727C80.8014 22.7973 81.0003 24.0858 81.398 25.1381C81.8041 26.1822 82.3965 26.9776 83.1754 27.5245C83.9626 28.0631 84.9279 28.3324 86.0713 28.3324C87.2148 28.3324 88.176 28.0631 88.9549 27.5245C89.742 26.9776 90.3345 26.1822 90.7322 25.1381C91.1382 24.0858 91.3412 22.7973 91.3412 21.2727ZM104.098 34V8.54545H111.008V18.4886H120.156V8.54545H127.067V34H120.156V24.0568H111.008V34H104.098ZM131.953 34V28.6804L132.649 28.581C133.494 28.4484 134.194 28.0838 134.749 27.4872C135.313 26.8823 135.744 25.9253 136.042 24.6161C136.348 23.2987 136.543 21.5047 136.626 19.2344L137.024 8.54545H155.468V34H148.806V13.9148H143.387L142.99 21.919C142.841 24.8854 142.443 27.2511 141.797 29.016C141.15 30.7809 140.168 32.0528 138.851 32.8317C137.533 33.6106 135.797 34 133.643 34H131.953ZM167.803 34H160.345L168.747 8.54545H178.193L186.595 34H179.138L173.57 15.5554H173.371L167.803 34ZM166.411 23.9574H180.43V29.1278H166.411V23.9574ZM191.497 8.54545H198.407V21.8693H198.606L207.654 8.54545H213.521V34H206.61V20.6264H206.461L197.264 34H191.497V8.54545ZM205.02 1.68466H209.345C209.337 3.30043 208.719 4.59304 207.493 5.5625C206.267 6.52367 204.613 7.00426 202.534 7.00426C200.437 7.00426 198.776 6.52367 197.55 5.5625C196.323 4.59304 195.714 3.30043 195.723 1.68466H199.998C199.99 2.20668 200.176 2.68726 200.558 3.12642C200.947 3.55729 201.606 3.77273 202.534 3.77273C203.42 3.77273 204.054 3.56143 204.435 3.13885C204.817 2.71626 205.011 2.23153 205.02 1.68466ZM219.24 34V8.54545H226.15V18.4886H235.298V8.54545H242.208V34H235.298V24.0568H226.15V34H219.24Z" fill="#966EBD"/>
                        <path d="M98.4027 55.2727C98.4027 58.1065 97.8517 60.497 96.7497 62.4442C95.6477 64.3832 94.1603 65.8539 92.2877 66.8565C90.4151 67.8509 88.327 68.348 86.0235 68.348C83.7034 68.348 81.6071 67.8467 79.7344 66.8441C77.8701 65.8332 76.3869 64.3583 75.2848 62.4194C74.1911 60.4722 73.6442 58.09 73.6442 55.2727C73.6442 52.4389 74.1911 50.0526 75.2848 48.1136C76.3869 46.1664 77.8701 44.6957 79.7344 43.7013C81.6071 42.6987 83.7034 42.1974 86.0235 42.1974C88.327 42.1974 90.4151 42.6987 92.2877 43.7013C94.1603 44.6957 95.6477 46.1664 96.7497 48.1136C97.8517 50.0526 98.4027 52.4389 98.4027 55.2727ZM91.2934 55.2727C91.2934 53.7481 91.0904 52.4638 90.6843 51.4197C90.2866 50.3674 89.6942 49.572 88.907 49.0334C88.1281 48.4865 87.1669 48.2131 86.0235 48.2131C84.88 48.2131 83.9147 48.4865 83.1275 49.0334C82.3486 49.572 81.7562 50.3674 81.3502 51.4197C80.9525 52.4638 80.7536 53.7481 80.7536 55.2727C80.7536 56.7973 80.9525 58.0858 81.3502 59.1381C81.7562 60.1822 82.3486 60.9776 83.1275 61.5245C83.9147 62.0631 84.88 62.3324 86.0235 62.3324C87.1669 62.3324 88.1281 62.0631 88.907 61.5245C89.6942 60.9776 90.2866 60.1822 90.6843 59.1381C91.0904 58.0858 91.2934 56.7973 91.2934 55.2727ZM126.192 42.5455V68H119.38V48.0142H110.78V68H103.969V42.5455H126.192ZM131.838 68V42.5455H142.825C144.715 42.5455 146.368 42.9183 147.785 43.6641C149.201 44.4098 150.304 45.458 151.091 46.8086C151.878 48.1592 152.271 49.7377 152.271 51.544C152.271 53.367 151.865 54.9454 151.053 56.2795C150.25 57.6135 149.119 58.641 147.66 59.3619C146.21 60.0827 144.516 60.4432 142.577 60.4432H136.014V55.0739H141.185C141.997 55.0739 142.689 54.933 143.26 54.6513C143.84 54.3613 144.284 53.9511 144.59 53.4208C144.905 52.8905 145.063 52.2649 145.063 51.544C145.063 50.8149 144.905 50.1934 144.59 49.6797C144.284 49.1577 143.84 48.7599 143.26 48.4865C142.689 48.2048 141.997 48.0639 141.185 48.0639H138.749V68H131.838ZM180.691 55.2727C180.691 58.1065 180.14 60.497 179.038 62.4442C177.936 64.3832 176.449 65.8539 174.576 66.8565C172.703 67.8509 170.615 68.348 168.312 68.348C165.992 68.348 163.895 67.8467 162.023 66.8441C160.158 65.8332 158.675 64.3583 157.573 62.4194C156.479 60.4722 155.933 58.09 155.933 55.2727C155.933 52.4389 156.479 50.0526 157.573 48.1136C158.675 46.1664 160.158 44.6957 162.023 43.7013C163.895 42.6987 165.992 42.1974 168.312 42.1974C170.615 42.1974 172.703 42.6987 174.576 43.7013C176.449 44.6957 177.936 46.1664 179.038 48.1136C180.14 50.0526 180.691 52.4389 180.691 55.2727ZM173.582 55.2727C173.582 53.7481 173.379 52.4638 172.973 51.4197C172.575 50.3674 171.982 49.572 171.195 49.0334C170.416 48.4865 169.455 48.2131 168.312 48.2131C167.168 48.2131 166.203 48.4865 165.416 49.0334C164.637 49.572 164.044 50.3674 163.638 51.4197C163.241 52.4638 163.042 53.7481 163.042 55.2727C163.042 56.7973 163.241 58.0858 163.638 59.1381C164.044 60.1822 164.637 60.9776 165.416 61.5245C166.203 62.0631 167.168 62.3324 168.312 62.3324C169.455 62.3324 170.416 62.0631 171.195 61.5245C171.982 60.9776 172.575 60.1822 172.973 59.1381C173.379 58.0858 173.582 56.7973 173.582 55.2727ZM208.878 52.0909H201.868C201.818 51.5109 201.685 50.9847 201.47 50.5124C201.263 50.0401 200.973 49.6341 200.6 49.2944C200.235 48.9464 199.792 48.6812 199.27 48.4989C198.748 48.3084 198.156 48.2131 197.493 48.2131C196.333 48.2131 195.351 48.4948 194.547 49.0582C193.752 49.6217 193.147 50.4296 192.732 51.4819C192.326 52.5342 192.123 53.7978 192.123 55.2727C192.123 56.8305 192.33 58.1355 192.745 59.1879C193.167 60.2319 193.776 61.0191 194.572 61.5494C195.367 62.0714 196.324 62.3324 197.443 62.3324C198.081 62.3324 198.653 62.2537 199.158 62.0962C199.664 61.9305 200.103 61.6944 200.476 61.3878C200.848 61.0812 201.151 60.7125 201.383 60.2816C201.623 59.8424 201.785 59.3494 201.868 58.8026L208.878 58.8523C208.795 59.9295 208.492 61.0273 207.97 62.146C207.448 63.2563 206.707 64.2837 205.745 65.2283C204.793 66.1647 203.612 66.9187 202.203 67.4904C200.795 68.0621 199.158 68.348 197.294 68.348C194.957 68.348 192.861 67.8467 191.005 66.8441C189.157 65.8415 187.694 64.3666 186.617 62.4194C185.548 60.4722 185.014 58.09 185.014 55.2727C185.014 52.4389 185.561 50.0526 186.655 48.1136C187.748 46.1664 189.223 44.6957 191.079 43.7013C192.935 42.6987 195.007 42.1974 197.294 42.1974C198.901 42.1974 200.38 42.417 201.731 42.8562C203.082 43.2953 204.266 43.9375 205.286 44.7827C206.305 45.6196 207.125 46.6512 207.747 47.8775C208.368 49.1038 208.745 50.5083 208.878 52.0909ZM217.613 51.0966H222.883C225.029 51.0966 226.901 51.4405 228.501 52.1282C230.108 52.8159 231.355 53.7854 232.242 55.0366C233.137 56.2878 233.58 57.7585 233.572 59.4489C233.58 61.1392 233.137 62.6265 232.242 63.9109C231.355 65.1952 230.108 66.1978 228.501 66.9187C226.901 67.6396 225.029 68 222.883 68H213.387V42.5455H220.297V62.581H222.883C223.72 62.581 224.42 62.4442 224.983 62.1708C225.555 61.8974 225.986 61.5204 226.276 61.0398C226.574 60.5592 226.719 60.0123 226.711 59.3991C226.719 58.5291 226.396 57.8082 225.741 57.2365C225.087 56.6565 224.134 56.3665 222.883 56.3665H217.613V51.0966ZM242.272 42.5455V68H235.361V42.5455H242.272Z" fill="#FFC26D"/>
                        <circle cx="30.5" cy="38.5" r="25" stroke="#966EBD" stroke-width="11"/>
                        <rect x="20.7466" y="27.1206" width="24.0901" height="11" transform="rotate(44.7671 20.7466 27.1206)" fill="#FFC26D"/>
                        <rect x="30.0403" y="36.339" width="38.507" height="11" transform="rotate(-45.2329 30.0403 36.339)" fill="#FFC26D"/>
                    </g>
                    <defs>
                        <clipPath id="clip0_70_69">
                            <rect width="244" height="76" fill="white"/>
                        </clipPath>
                    </defs>
                </svg>
            </a>
        </div>
        <div class="footer-card">
            <h3>Навигация</h3>
            <div class="footer-section">
                <div class="footer-element">
                    <a href="{{ route('surveys.index') }}">Страница опросов</a>
                    <a href="{{ route('surveys.create') }}">Создать опрос</a>
                </div>
                @auth()
                <div class="footer-element">
                    <a href="{{ route('user.profile', Auth::user()) }}">Профиль</a>
                    <a href="{{ route('profile.edit') }}">Личный кабинет</a>
                </div>
                @endauth
                @guest()
                    <div class="footer-element">
                        <a href="{{ route('login') }}">Вход</a>
                        <a href="{{ route('register') }}">Регистрация</a>
                    </div>
                @endguest
            </div>
        </div>
        <div class="footer-card">
            <h3>Контакты</h3>
            <div class="footer-section">
                <div class="footer-element">
                    <a>+79998887766</a>
                    <a>survey@mail.ru</a>
                </div>
                <div class="footer-element">
                    <a href="https://vk.com/radiotech_professionalitet">Группа в ВК</a>
                    <a href="https://t.me/chrt_public">Telegram канал</a>
                </div>
            </div>
        </div>
    </div>
</footer>
<hr>

<style>
    .footer-container {
        background-color: white;
        padding: 1rem;
        display: flex;
        justify-content: space-around;
        gap: 1rem;
    }
    .footer-card {
        margin: auto;
    }
    .footer-card h3{
        margin: 0 0 0.5rem 0
    }
    .footer-section {
        display: flex;
        flex-wrap: nowrap;
        gap: 1rem;
    }
    .footer-element {
        display: flex;
        flex-direction: column;
        width: auto;
        gap: 0.3rem;
    }

    @media (max-width: 800px) {
        .footer-section {
            flex-wrap: wrap;
            gap: 0.3rem;
        }
    }
    @media (max-width: 520px) {
        .footer-container {
            display: flex;
            flex-wrap: wrap;
        }
        .footer-section {
            gap: 1rem;
            justify-content: space-between;
        }
        .footer-card {
            width: 100%;
        }
    }
</style>
```

## File: resources/views/surveys/show.blade.php
```php
<x-app-layout>
    <div class="question-container">
        @php
            $backUrl = request('from_profile') ? route('user.profile', $survey->user) : route('surveys.index');
        @endphp
        <a href="{{ $backUrl }}" class="nav-link2">Назад</a>
        <div class="question-card" data-aos="zoom-in">
            <h1>{{ $survey->title }}</h1>
            <p>
                Вопросов: {{ $survey->questions->count() }}
            </p>
            <p>Автор:
                {{-- Ссылка на профиль с фиолетовым именем для админа --}}
                <a href="{{ route('user.profile', $survey->user) }}"
                   style="text-decoration: none; font-weight: bold; color: {{ $survey->user->is_admin ? '#966EBD' : 'black' }};">
                    {{ $survey->user->name }}
                </a>
            </p>
        </div>

        <form method="POST" action="{{ route('surveys.store_answer', $survey->id) }}" enctype="multipart/form-data"
              novalidate>
            @csrf
            <input type="hidden" name="from_profile" value="{{ request('from_profile') }}">

            @foreach($survey->questions as $question)
                <div class="question-card" data-aos="zoom-in">
                    <div class="question-header">
                        <h3 class="question-title">
                <span class="question-number-prefix">
                    Вопрос {{ $loop->iteration }}:
                </span>
                            {{ $question->title }}
                            @if($question->is_required)
                                <span style="color: #966EBD; font-size: 1.4rem; margin-left: 5px;">*</span>
                            @endif
                        </h3>
                        @if($question->image_path)
                            <div class="question-image-wrapper">
                                <img src="{{ asset('storage/' . $question->image_path) }}"
                                     alt="Изображение вопроса"
                                     class="question-image">
                            </div>
                        @endif
                    </div>

                    @if($question->type === 'single_choice')
                        @foreach($question->options as $option)
                            <div class="option-item">
                                <label>
                                    <input type="radio"
                                           name="answers[{{ $question->id }}]"
                                           value="{{ $option->id }}"
                                        {{ $question->is_required ? 'required' : '' }}
                                        {{ old("answers.{$question->id}") == $option->id ? 'checked' : '' }}>
                                    {{ $option->option_text }}
                                </label>
                            </div>
                        @endforeach

                    @elseif($question->type === 'multiple_choice')
                        @foreach($question->options as $option)
                            <div class="option-item">
                                <label>
                                    <input type="checkbox"
                                           name="answers[{{ $question->id }}][]"
                                           value="{{ $option->id }}"
                                        {{ is_array(old("answers.{$question->id}")) && in_array($option->id, old("answers.{$question->id}")) ? 'checked' : '' }}>
                                    {{ $option->option_text }}
                                </label>
                            </div>
                        @endforeach

                    @elseif($question->type === 'dropdown')
                        <select name="answers[{{ $question->id }}]"
                                class="form-control" {{ $question->is_required ? 'required' : '' }}>
                            <option value="">-- Выберите --</option>
                            @foreach($question->options as $option)
                                <option
                                    value="{{ $option->id }}" {{ old("answers.{$question->id}") == $option->id ? 'selected' : '' }}>
                                    {{ $option->option_text }}
                                </option>
                            @endforeach
                        </select>

                    @elseif($question->type === 'text_input')
                        <textarea name="answers[{{ $question->id }}]"
                                  class="form-control"
                                  rows="3"
                                  placeholder="Ваш ответ..."
                      {{ $question->is_required ? 'required' : '' }}>{{ old("answers.{$question->id}") }}</textarea>


                    @elseif($question->type === 'file_upload')
                        <input type="file"
                               name="answers[{{ $question->id }}]"
                               class="form-control"
                            {{ $question->is_required ? 'required' : '' }}>
                    @endif

                    @error('answers.' . $question->id)
                    <p style="color: red; margin-top: 10px;">{{ $message }}</p>
                    @enderror
                </div>
            @endforeach

            <button type="submit" class="nav-link1" data-aos="zoom-in">
                Отправить ответы
            </button>
        </form>
    </div>
</x-app-layout>
```

## File: Dockerfile
```dockerfile
FROM php:8.2-cli

# Установка системных зависимостей, библиотек для GD и драйверов БД
RUN apt-get update && apt-get install -y \
    git unzip libpq-dev libzip-dev \
    libpng-dev libjpeg62-turbo-dev libfreetype6-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo pdo_pgsql pdo_mysql zip gd

# Установка Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www

COPY . .

# Установка зависимостей Laravel
RUN composer install --no-dev --optimize-autoloader

# Делаем скрипт запуска исполняемым
RUN chmod +x start.sh

EXPOSE 10000

# Запускаем наш скрипт
CMD ["/bin/sh", "start.sh"]
```

## File: app/Models/User.php
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Auth;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'is_admin',
        'is_banned',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function surveys()
    {
        return $this->hasMany(Survey::class, 'user_id');
    }

    protected static function boot()
    {
        parent::boot();


        static::updated(function (User $user) {
            if ($user->isDirty('is_banned') && $user->is_banned === true) {
                if (Auth::check() && Auth::id() === $user->id) {
                    Auth::logout();
                    request()->session()->invalidate();
                    request()->session()->regenerateToken();
                }
            }
        });
    }

}
```

## File: resources/views/admin/surveys.blade.php
```php
<x-app-layout>
    <div class="admin-container">
        <h1>Панель администратора</h1>

        @if (session('success'))
            <div style="background: #e5c9ff; color: #8855b0; padding: 1rem; margin-bottom: 1rem; border-radius: 13px;">
                {{ session('success') }}
            </div>
        @endif

        <div class="admin-nav">
            <a href="{{ route('admin.surveys') }}" class="{{ request()->routeIs('admin.surveys') ? 'active' : '' }}">
                Опросы
            </a>
            <a href="{{ route('admin.users') }}" class="{{ request()->routeIs('admin.users') ? 'active' : '' }}">
                Пользователи
            </a>
        </div>

        <h3>Управление опросами</h3>

        <form method="GET" action="{{ route('admin.surveys') }}">
            <input type="text" name="search" placeholder="Поиск по имени" value="{{ request('search') }}" class="admin-input">
            <button type="submit" class="nav-link1">Поиск</button>
            @if(request('search'))
                <a href="{{ route('admin.surveys') }}" class="nav-link2">Сбросить</a>
            @endif
        </form>

        <table class="admin-table">
            <thead>
            <tr>
                <th>Название</th>
                <th>Автор</th>
                <th>Создан</th>
                <th>Статус</th>
                <th>Действия</th>
            </tr>
            </thead>
            <tbody>
            @foreach($surveys as $survey)
                <tr>
                    <td>{{ $survey->title }}</td>
                    <td><a href="{{ route('admin.users', ['search' => $survey->user->name]) }}" style="font-weight: bold">{{ $survey->user->name }}</a></td>
                    <td>{{ $survey->created_at->format('d.m.Y H:i') }}</td>
                    <td>
                        @if($survey->is_blocked)
                            <span style="color: #966EBD; font-weight: bold;">Заблокирован</span>
                        @else
                            <span>Активен</span>
                        @endif
                    </td>
                    <td>
                        <a href="{{ route('surveys.show', $survey->id) }}" class="nav-link2" target="_blank">Просмотр</a>
                        <a href="{{ route('surveys.create', ['edit' => $survey->id]) }}" class="nav-link1">Редактировать</a>
                        <form action="{{ route('admin.survey.toggle_block', $survey) }}" method="POST">
                            @csrf
                            <button type="submit" class="nav-link1 {{ $survey->is_blocked ? 'nav-link2' : 'nav-link1' }}">
                                {{ $survey->is_blocked ? 'Разблокировать' : 'Заблокировать' }}
                            </button>
                        </form>
                        <form action="{{ route('admin.survey.destroy', $survey) }}" method="POST" onsubmit="return confirm('Вы уверены? Удаление необратимо.');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="nav-link1">Удалить</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>

        {{ $surveys->links() }}
    </div>
</x-app-layout>
```

## File: resources/views/auth/login.blade.php
```php
<x-app-layout>
    <div class="form-container" data-aos="zoom-in">

        <h2 style="text-align: center; margin-bottom: 20px;">Вход</h2>

        <form method="POST" action="{{ route('login') }}" novalidate>
            @csrf

            <div>
                <label for="email">Email</label>

                <input id="email"
                       type="email"
                       name="email"
                       value="{{ old('email') }}"
                       required
                       autofocus
                       class="@error('email') input-error @enderror">

                @error('email')
                <div class="error-message">{{ $message }}</div>
                @enderror
            </div>

            <div>
                <label for="password">Пароль</label>

                <input id="password"
                       type="password"
                       name="password"
                       required
                       class="@error('password') input-error @enderror">

                @error('password')
                <div class="error-message">{{ $message }}</div>
                @enderror
            </div>

            <button type="submit">Войти</button>
        </form>
    </div>
</x-app-layout>
```

## File: resources/views/errors/403.blade.php
```php
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 - Доступ запрещен</title>
    @vite(['resources/js/app.js'])
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
</head>

<body>

<div class="wrapper">

    @include('layouts.navigation')
    <div class="error-page">
        <div class="error-container" data-aos="zoom-in">
            <h1>403</h1>
            <h3>Доступ запрещен</h3>

            <p>
                {{ $exception->getMessage() ?: 'У вас нет прав для доступа к этой странице.' }}
            </p>

            <a href="{{ url('/') }}" class="nav-link1">Вернуться на главную</a>
        </div>
    </div>
    @include('layouts.footer')
</div>

</body>
</html>
<script>
    AOS.init({
        offset: 30,
        delay: 0,
        duration: 350,
        once: true,
        anchorPlacement: 'top-bottom',
    });
</script>
```

## File: resources/views/profile/partials/delete-user-form.blade.php
```php
<section class="question-card" data-aos="zoom-in">

        <h3>Удаление аккаунта</h3>
        <p>После удаления вашей учетной записи все ее ресурсы и данные будут безвозвратно удалены. Пожалуйста, будьте осторожны.</p>


    <form method="post" action="{{ route('profile.destroy') }}">
        @csrf
        @method('delete') <div class="cabinet-field">
            <label for="password_delete">
                Для подтверждения введите ваш пароль
            </label>

            <input id="password_delete" name="password" type="password"
                   placeholder="Ваш текущий пароль"
                   class="@error('password', 'userDeletion') input-error @enderror"
                   required>

            @error('password', 'userDeletion')
            <div class="error-message">{{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="nav-link1" onclick="return confirm('Вы уверены, что хотите удалить аккаунт? Это действие необратимо!');">
            Удалить аккаунт
        </button>
    </form>
</section>
```

## File: resources/views/profile/partials/update-password-form.blade.php
```php
<section class="question-card" data-aos="zoom-in">
        <h3>Обновление пароля</h3>
        <p>Убедитесь, что ваша учетная запись использует длинный и случайный пароль.</p>

    <form method="post" action="{{ route('password.update') }}" novalidate>
        @csrf
        @method('put')

        <div class="cabinet-field">
            <label for="current_password">Текущий пароль</label>
            <input id="current_password" name="current_password" type="password"
                   class="@error('current_password', 'updatePassword') input-error @enderror">
            @error('current_password', 'updatePassword')
            <div class="error-message">{{ $message }}</div>
            @enderror
        </div>

        <div class="cabinet-field">
            <label for="password">Новый пароль</label>
            <input id="password" name="password" type="password"
                   class="@error('password', 'updatePassword') input-error @enderror">
            @error('password', 'updatePassword')
            <div class="error-message">{{ $message }}</div>
            @enderror
        </div>

        <div class="cabinet-field">
            <label for="password_confirmation">Повторите новый пароль</label>
            <input id="password_confirmation" name="password_confirmation" type="password"
                   class="@error('password_confirmation', 'updatePassword') input-error @enderror">
            @error('password_confirmation', 'updatePassword')
            <div class="error-message">{{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="nav-link2">Обновить пароль</button>
    </form>
</section>
```

## File: resources/views/profile/edit.blade.php
```php
<x-app-layout>
    <div class="profile-container">

        <h1>Личный кабинет</h1>
        <a href="{{ route('user.profile', Auth::user()) }}" class="nav-link1" data-aos="zoom-in">
            Мой профиль
        </a>

        @if (session('status') === 'profile-updated' || session('status') === 'password-updated')
            <div class="status-message" data-aos="zoom-in">
                Данные успешно обновлены!
            </div>
        @endif

        @include('profile.partials.update-profile-information-form')

        @include('profile.partials.update-password-form')

        @include('profile.partials.delete-user-form')

    </div>
</x-app-layout>
```

## File: resources/views/surveys/entry.blade.php
```php
<x-app-layout>
    <div class="question-container">
        @php
            $backUrl = route('surveys.index');

            if(request('from_profile') == 1) {
                $backUrl = route('user.profile', $entry->survey->user);
            }
        @endphp

        <a href="{{ $backUrl }}" class="nav-link2" data-aos="zoom-in">Назад</a>
        <div class="question-card" data-aos="zoom-in">
            <h1 class="answer-text">Ваши ответы</h1>
            <p class="answer-text">Опрос: {{ $entry->survey->title }}</p>
            <p class="answer-text">
                Создатель опроса:
                <a href="{{ route('user.profile', $entry->survey->user) }}"
                   style="font-weight: bold; color: {{ $entry->survey->user->is_admin ? '#966EBD' : '#333' }};">
                    {{ $entry->survey->user->name }}
                </a>
            </p>
            @if($entry->duration)
                <p class="answer-text">
                    Время прохождения: {{ gmdate("i:s", $entry->duration) }} (мин:сек)
                </p>
            @endif
        </div>

        <div class="question-card" data-aos="zoom-in">
            @foreach($entry->answers->groupBy('question_id') as $questionId => $answers)
                <div class="answer-card" data-aos="zoom-in">
                    <h4 class="answer-text">Вопрос {{ $loop->iteration }}: {{ $answers->first()->question->title }}</h4>
                    <div>

                        @if($answers->first()->question->type === 'file_upload')
                            @foreach($answers as $answer)
                                <div class="answer-text">Файл загружен: {{ $answer->value }}</div>
                            @endforeach

                        @elseif($answers->first()->question->type === 'multiple_choice')
                            <ul>
                                @foreach($answers as $answer)
                                    <li class="answer-text">{{ $answer->question->options->where('id', $answer->value)->first()->option_text ?? $answer->value }}</li>
                                @endforeach
                            </ul>

                        @elseif(in_array($answers->first()->question->type, ['single_choice', 'dropdown']))
                            <div class="answer-text">{{ $answers->first()->question->options->where('id', $answers->first()->value)->first()->option_text ?? $answers->first()->value }}</div>

                        @else
                            <div class="answer-text">{{ $answers->first()->value }}</div>
                        @endif

                    </div>
                </div>
            @endforeach


        </div>

        <a href="{{ route('surveys.results', $entry->survey->id) }}" class="nav-link1" data-aos="zoom-in">
            Посмотреть общую статистику
        </a>

    </div>
</x-app-layout>
```

## File: routes/web.php
```php
<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SurveyController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AdminController;
use App\Http\Middleware\IsAdmin;
use App\Http\Controllers\SurveyAiReportController;


Route::get('/', [SurveyController::class, 'mainPage'])->name('main_page');


Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/surveys/create', [SurveyController::class, 'create'])->name('surveys.create');
    Route::post('/surveys', [SurveyController::class, 'store'])->name('surveys.store');
    Route::put('/surveys/{survey}', [SurveyController::class, 'store'])->name('surveys.update');
    Route::get('/surveys/entries/{entry_id}', [SurveyController::class, 'showEntry'])
        ->name('surveys.entry');
    Route::delete('/surveys/{id}', [SurveyController::class, 'destroy'])
        ->name('surveys.destroy');
    Route::get('/surveys/download/{answer}', [SurveyController::class, 'downloadAnswer'])
        ->name('surveys.download');
    Route::get('/surveys/{id}/export/{format}', [SurveyController::class, 'export'])
        ->name('surveys.export');
});

Route::get('/surveys', [SurveyController::class, 'index'])->name('surveys.index');

Route::get('/surveys/{id}', [SurveyController::class, 'show'])->name('surveys.show');

Route::post('/surveys/{id}', [SurveyController::class, 'storeAnswer'])->name('surveys.store_answer');

Route::get('/surveys/{id}/results', [SurveyController::class, 'results'])
    ->middleware('auth')
    ->name('surveys.results');


Route::middleware(['auth', IsAdmin::class])->prefix('admin')->group(function () {
    Route::get('/', [AdminController::class, 'index'])->name('admin.index');

    Route::get('/surveys', [AdminController::class, 'surveys'])->name('admin.surveys');
    Route::post('/surveys/{survey}/toggle-block', [AdminController::class, 'toggleBlockSurvey'])->name('admin.survey.toggle_block');
    Route::delete('/surveys/{survey}', [AdminController::class, 'destroySurvey'])->name('admin.survey.destroy');

    Route::get('/users', [AdminController::class, 'users'])->name('admin.users');
    Route::post('/users/{user}/toggle-ban', [AdminController::class, 'toggleBanUser'])->name('admin.user.toggle_ban');
});

Route::get('/surveys/{survey}/get-link', [App\Http\Controllers\SurveyController::class, 'getLink'])
    ->name('surveys.get-link')
    ->middleware('auth');

Route::get('/users/{user}', [SurveyController::class, 'userProfile'])->name('user.profile');
require __DIR__.'/auth.php';

Route::middleware(['auth'])->group(function () {
    Route::post('/surveys/{survey}/generate-ai-report', [SurveyAiReportController::class, 'generate'])->name('surveys.ai-report.generate');
    Route::get('/surveys/{survey}/ai-report-status', [SurveyAiReportController::class, 'status'])->name('surveys.ai-report.status');
});
```

## File: resources/js/app.js
```javascript
import './bootstrap';
import '../css/app.css';
import Alpine from 'alpinejs';


import Sortable from 'sortablejs';
import Chart from 'chart.js/auto';
import ChartDataLabels from 'chartjs-plugin-datalabels';

window.Alpine = Alpine;
Alpine.start();

document.addEventListener('DOMContentLoaded', () => {
    const wrapper = document.querySelector('[data-pagination]');
    if (wrapper) {
        const isMobile = window.matchMedia('(max-width: 640px)').matches;
        wrapper.dataset.eachSide = isMobile ? 0 : 2;
    }
});


document.addEventListener('DOMContentLoaded', function () {
    const avatarInput = document.getElementById('avatar_upload_input');
    const profileForm = document.getElementById('profile-info-form');

    if (avatarInput && profileForm) {
        avatarInput.addEventListener('change', function () {
            if (this.files.length > 0) {
                profileForm.submit();
            }
        });
    }
});


document.addEventListener('DOMContentLoaded', function () {
    const surveyBuilder = document.getElementById('survey-builder');

    if (!surveyBuilder) return;

    const config = window.surveyConfig || {
        errors: [], ekbMinDate: '', savedQuestions: []
    };

    const serverErrors = config.errors;
    const ekbMinDate = config.ekbMinDate;

    const toolsList = document.getElementById('tools-list');
    const emptyState = document.querySelector('.empty-state');
    const startDateInput = document.getElementById('start_date');
    const endDateInput = document.getElementById('end_date_input');
    const foreverCheckbox = document.getElementById('forever');
    const surveyForm = document.getElementById('survey-form');

    function getNowForInput() {
        const now = new Date();
        now.setSeconds(0, 0);
        return now.toISOString().slice(0, 16);
    }

    const nowValue = getNowForInput();

    if (startDateInput) {
        startDateInput.min = nowValue;

        if (startDateInput.value && startDateInput.value < nowValue) {
            startDateInput.value = '';
        }

        startDateInput.addEventListener('change', function () {
            endDateInput.min = this.value;
            if (endDateInput.value && endDateInput.value < this.value) {
                endDateInput.value = '';
            }
        });
    }

    window.toggleEndDate = function () {
        if (!endDateInput || !foreverCheckbox) return;

        if (foreverCheckbox.checked) {
            endDateInput.disabled = true;
            endDateInput.value = '';
            endDateInput.classList.remove('input-error');
            const errDiv = endDateInput.closest('.setting-group').querySelector('.error-msg');
            if (errDiv) errDiv.innerText = '';
        } else {
            endDateInput.disabled = false;
            if (startDateInput && startDateInput.value) {
                endDateInput.min = startDateInput.value;
            }
        }
    };


    if (foreverCheckbox) toggleEndDate();

    if (startDateInput && startDateInput.value && endDateInput) {
        endDateInput.min = startDateInput.value;
    }

    window.checkEmptyState = function () {
        const blocksCount = surveyBuilder.querySelectorAll('.question-block').length;
        if (emptyState) {
            emptyState.style.display = blocksCount === 0 ? 'block' : 'none';
        }
    };

    window.updateQuestionNumbers = function () {
        const blocks = surveyBuilder.querySelectorAll('.question-block');
        blocks.forEach((block, index) => {
            const numSpan = block.querySelector('.question-number');
            if (numSpan) numSpan.textContent = 'Вопрос ' + (index + 1);
        });
        window.checkEmptyState();
    };

    window.addOption = function (btn) {
        const container = btn.previousElementSibling;
        const questionBlock = btn.closest('.question-block');
        const titleInput = questionBlock.querySelector('input[name*="[title]"]');
        const match = titleInput.name.match(/questions\[(\d+)\]/);
        const uniqueId = match ? match[1] : Date.now();

        const div = document.createElement('div');
        div.className = 'option-row';
        div.style.display = 'flex';
        div.style.alignItems = 'flex-start';
        div.style.gap = '10px';
        div.style.marginBottom = '5px';

        div.innerHTML = `
            <div style="width: 100%">
                <input type="text" class="q-input validate-me" name="questions[${uniqueId}][options][]" placeholder="Новый вариант" style="margin-bottom:0">
                <div class="error-msg"></div>
            </div>
            <button type="button" class="nav-link2" onclick="this.parentElement.remove()">-</button>
        `;
        container.appendChild(div);
    };

    const typeNames = {
        'single_choice': 'Один вариант',
        'multiple_choice': 'Несколько вариантов',
        'dropdown': 'Выпадающий список',
        'text_input': 'Текстовый ответ',
        'file_upload': 'Загрузка файла'
    };

    window.createQuestionBlock = function (type, data = null) {
        const uniqueId = data && data.id ? data.id : Date.now() + Math.floor(Math.random() * 1000);
        const div = document.createElement('div');
        div.className = 'question-block';

        const titleVal = data ? data.title : '';

        let fileStatusText = 'Загрузить изображение';
        let imagePath = data ? data.image_path : null;

        if (imagePath) {
            const pathParts = imagePath.split('/');
            let fileNameDisplay = pathParts.pop();
            if (fileNameDisplay.length > 20) {
                fileNameDisplay = fileNameDisplay.slice(0, 10) + "..." + fileNameDisplay.slice(-7);
            }
            fileStatusText = fileNameDisplay;
        }


        const getError = (fieldName) => {
            const errorKey = Object.keys(serverErrors).find(key => key.includes(`questions.${uniqueId}.${fieldName}`) || (key.startsWith('questions.') && key.endsWith(`.${fieldName}`)));
            return errorKey ? serverErrors[errorKey][0] : '';
        };

        const questionTitleError = getError('title');
        const imageError = getError('image');

        const hiddenIdField = (data && data.id) ? `<input type="hidden" name="questions[${uniqueId}][id]" value="${data.id}">` : '';

        let html = `
            <div class="question-handle">:::</div>
            <span class="question-number">Вопрос X</span>
            <span class="question-type-label">${typeNames[type]}</span>
            <span class="btn-delete" onclick="this.parentElement.remove(); updateQuestionNumbers(); checkEmptyState();">Удалить</span>

            <div class="question-content">
                ${hiddenIdField}
                <label>Заголовок вопроса <span style="color:red">*</span></label>
                <input type="text" class="q-input validate-me ${questionTitleError ? 'input-error' : ''}"
                       name="questions[${uniqueId}][title]" value="${titleVal}" placeholder="Введите вопрос">
                <div class="error-msg">${questionTitleError || ''}</div>

                <div class="question-setting-group">
                    <label class="file-upload" data-has-image="${imagePath ? 'true' : 'false'}">Изображение к вопросу
                        <input type="file" name="questions[${uniqueId}][image]" accept="image/*" class="question-image-input ${imageError ? 'input-error' : ''}">
                        <input type="hidden" name="questions[${uniqueId}][image_deleted]" value="0" class="image-delete-flag">
                        <span class="nav-link2">${fileStatusText}</span>
                    </label>
                    <div class="error-msg">${imageError || ''}</div>
                </div>

                <input type="hidden" name="questions[${uniqueId}][type]" value="${type}">
        `;

        if (['single_choice', 'multiple_choice', 'dropdown'].includes(type)) {
            html += `<label>Варианты ответов:</label><div class="options-container">`;
            let optionsToLoad = (data && data.options) ? data.options : [];
            if (optionsToLoad.length === 0) optionsToLoad.push('');

            optionsToLoad.forEach((opt, index) => {
                const optText = typeof opt === 'object' ? opt.option_text : opt;
                html += `
                    <div class="option-row" style="display:flex; align-items:flex-start; gap:10px; margin-bottom:5px;">
                        <div style="width: 100%">
                             <input type="text" class="q-input validate-me" name="questions[${uniqueId}][options][]" value="${optText}" placeholder="Ответ ${index + 1}">
                             <div class="error-msg"></div>
                        </div>
                        ${index > 0 ? `<button type="button" class="nav-link2" onclick="this.parentElement.remove()">-</button>` : ''}
                    </div>`;
            });

            html += `</div>
             <button type="button" class="nav-link2" onclick="addOption(this)">+ Добавить вариант</button>`;
        } else if (type === 'file_upload') {
            html += `<div style="margin: 15px 0; background: #f9f9f9; padding: 10px; border: 1px dashed #ccc; color: #888;">Разрешены только стандартные форматы.</div>`;
        }

        html += `
                <div style="margin-top: 15px;">
                    <label>
                        <input type="checkbox" name="questions[${uniqueId}][is_required]" value="1" ${(data && data.is_required) ? 'checked' : ''}> Обязательный вопрос
                    </label>
                </div>
            </div>
        `;
        div.innerHTML = html;
        return div;
    };


    if (toolsList) {
        new Sortable(toolsList, {
            group: {name: 'shared', pull: 'clone', put: false}, sort: false, animation: 150, onStart: function (evt) {
                if (emptyState) emptyState.style.display = 'none';
            }, onEnd: function (evt) {
                window.checkEmptyState();
            },
        });
    }

    if (surveyBuilder) {
        new Sortable(surveyBuilder, {
            group: 'shared', handle: '.question-handle', animation: 150, onAdd: function (evt) {
                const item = evt.item;
                const type = item.getAttribute('data-type');
                item.replaceWith(window.createQuestionBlock(type));
                window.updateQuestionNumbers();
                window.checkEmptyState();
            }, onUpdate: function () {
                window.updateQuestionNumbers();
            }, onRemove: function () {
                window.checkEmptyState();
            }
        });
    }

    document.addEventListener('click', function (e) {
        const fileUploadLabel = e.target.closest('.file-upload');
        if (!fileUploadLabel) return;
        const fileInput = fileUploadLabel.querySelector('input[type="file"]');
        const span = fileUploadLabel.querySelector('span');
        const deleteFlag = fileUploadLabel.querySelector('.image-delete-flag');
        const hasExistingImage = fileUploadLabel.dataset.hasImage === 'true';

        if (hasExistingImage && fileInput.files.length === 0) {
            e.preventDefault();
            if (deleteFlag) deleteFlag.value = '1';
            span.textContent = 'Удалено (нажмите для загрузки)';
            fileUploadLabel.dataset.hasImage = 'false';
            return;
        }
        if (fileInput.files.length > 0) {
            fileInput.value = '';
            span.textContent = 'Загрузить изображение';
            e.preventDefault();
            return;
        }
        if (deleteFlag && deleteFlag.value === '1') {
            deleteFlag.value = '0';
            if (span.textContent.includes('Удалено')) span.textContent = 'Загрузить изображение';
        }
    });

    document.addEventListener('change', function (e) {
        if (e.target.classList.contains('question-image-input')) {
            const fileInput = e.target;
            const file = fileInput.files[0];
            const container = fileInput.closest('.question-setting-group');
            const errorDiv = container.querySelector('.error-msg');

            fileInput.classList.remove('input-error');
            if (errorDiv) errorDiv.innerText = '';

            if (!file) return;

            const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/svg+xml'];
            if (!allowedTypes.includes(file.type)) {
                fileInput.classList.add('input-error');
                if (errorDiv) errorDiv.innerText = 'Файл должен быть изображением.';
                fileInput.value = '';
                return;
            }

            const label = fileInput.closest('.file-upload');
            const span = label.querySelector('span');
            let name = file.name;
            if (name.length > 20) name = name.slice(0, 10) + "..." + name.slice(-7);
            span.textContent = name;

            const deleteFlag = label.querySelector('.image-delete-flag');
            if (deleteFlag) deleteFlag.value = '0';
            label.dataset.hasImage = 'false';
        }
    });

    if (surveyForm) {
        surveyForm.addEventListener('submit', function (event) {
            let isValid = true;

            document.querySelectorAll('.input-error').forEach(el => el.classList.remove('input-error'));
            document.querySelectorAll('.error-msg').forEach(el => el.innerText = '');

            const titleInput = document.querySelector('input[name="title"]');
            if (titleInput && !titleInput.value.trim()) {
                showError(titleInput, 'Укажите название опроса');
                isValid = false;
            }

            const currentNow = getNowForInput();

            if (startDateInput) {
                startDateInput.min = currentNow;
                if (startDateInput.value && startDateInput.value < currentNow) {
                    startDateInput.value = '';
                }
                if (startDateInput.value && startDateInput.value < ekbMinDate) {
                    showError(startDateInput, 'Дата начала опроса не может быть в прошлом (до ' + ekbMinDate.split('T')[0] + ').');
                    isValid = false;
                }
                if (!startDateInput.value.trim()) {
                    showError(startDateInput, 'Укажите дату начала.');
                    isValid = false;
                }
            }

            if (endDateInput && foreverCheckbox && !foreverCheckbox.checked && !endDateInput.value.trim()) {
                showError(endDateInput, 'Дата окончания обязательна.');
                isValid = false;
            }

            const questions = document.querySelectorAll('.question-block');
            const dropZoneError = document.querySelector('.canvas-area .error-msg');

            if (questions.length === 0) {
                surveyBuilder.classList.add('input-error');
                if (dropZoneError) dropZoneError.innerText = 'Добавьте хотя бы один вопрос.';
                isValid = false;
            }

            document.querySelectorAll('.validate-me').forEach(input => {
                if (!input.value.trim()) {
                    showError(input, 'Заполните это поле');
                    isValid = false;
                }
            });

            if (!isValid) {
                event.preventDefault();
                const firstError = document.querySelector('.input-error');
                if (firstError) firstError.scrollIntoView({behavior: "smooth", block: "center"});
            }
        });
    }

    function showError(input, message) {
        input.classList.add('input-error');
        let errorDiv = null;
        if (input.parentElement && input.parentElement.querySelector('.error-msg')) {
            errorDiv = input.parentElement.querySelector('.error-msg');
        } else if (input.nextElementSibling && input.nextElementSibling.classList.contains('error-msg')) {
            errorDiv = input.nextElementSibling;
        } else {
            const parent = input.closest('.setting-group') || input.closest('.question-content');
            if (parent) {
                errorDiv = parent.querySelector('.error-msg');
            }
        }
        if (errorDiv) {
            errorDiv.innerText = message;
        }
    }

    if (config.savedQuestions && config.savedQuestions.length > 0) {
        if (emptyState) emptyState.style.display = 'none';
        config.savedQuestions.forEach(q => {
            const block = window.createQuestionBlock(q.type, q);
            surveyBuilder.appendChild(block);
        });
        window.updateQuestionNumbers();
        window.checkEmptyState();
    }
});


document.addEventListener('DOMContentLoaded', function () {
    const resultsContainer = document.querySelector('.results-container');
    if (!resultsContainer) return;

    Chart.register(ChartDataLabels);

    const resultsConfig = window.resultsConfig || {
        chartsData: {}, stats: {}
    };
    const chartsData = resultsConfig.chartsData;
    const stats = resultsConfig.stats;

    const chartInstances = {};

    const ctxPeak = document.getElementById('peakChart');
    if (ctxPeak && stats.peak_dates) {
        new Chart(ctxPeak, {
            type: 'line', data: {
                labels: stats.peak_dates || [], datasets: [{
                    label: 'Прохождения',
                    data: stats.peak_counts || [],
                    borderColor: '#966EBD',
                    backgroundColor: 'rgba(150, 110, 189, 0.1)',
                    fill: true,
                    tension: 0.4
                }]
            }, options: {
                responsive: true, maintainAspectRatio: false, scales: {
                    y: {
                        beginAtZero: true, ticks: {stepSize: 1, precision: 0}
                    }
                }, plugins: {
                    datalabels: {display: false}
                }
            }
        });
    }

    function createQuestionChart(canvasId, type, qId) {
        const canvas = document.getElementById(canvasId);
        if (!canvas) return;

        const ctx = canvas.getContext('2d');
        const data = chartsData[qId];
        if (!data) return;

        if (chartInstances[canvasId]) chartInstances[canvasId].destroy();

        const backgroundColors = ['#966EBD', '#FFC26D',

            '#8F65B8', '#9E78C4', '#A27FCC', '#8A60B2', '#9A73C0',

            '#FFBE5F', '#FFC978', '#F5B85E', '#FFD084', '#FFB957'];

        const cfg = {
            type: type, data: {
                labels: data.labels, datasets: [{
                    label: 'Ответы', data: data.data, backgroundColor: backgroundColors,
                }]
            }, options: {
                responsive: true, maintainAspectRatio: false, plugins: {
                    datalabels: {display: false}, tooltip: {
                        callbacks: {
                            label: function (context) {
                                let value = context.raw;
                                let percent = chartsData[qId].percent[context.dataIndex];
                                return context.label + ": " + value + " (" + percent + "%)";
                            }
                        }
                    }
                }, scales: {},
            }
        };

        if (type === 'bar') {
            cfg.options.indexAxis = 'y';
            cfg.options.scales = {
                x: {
                    beginAtZero: true, ticks: {
                        stepSize: 1, callback: function (value) {
                            if (Number.isInteger(value)) return value;
                            return null;
                        }
                    }
                }, y: {grid: {display: false}}
            };
            cfg.options.layout = {padding: {right: 42}};
            cfg.options.plugins.datalabels = {
                anchor: 'end', align: 'right', clamp: true, clip: false, formatter: function (value, ctx) {
                    let percent = chartsData[qId].percent[ctx.dataIndex];
                    return percent + "%";
                }, color: '#404040'
            };
        }

        if (type === 'pie' || type === 'doughnut') {
            cfg.options.scales = {};
            cfg.options.plugins.datalabels = {
                formatter: (value, ctx) => {
                    let percent = chartsData[qId].percent[ctx.dataIndex];
                    return percent > 5 ? percent + '%' : '';
                }, color: '#fff', textShadowBlur: 2, textShadowColor: 'rgba(0,0,0,0.5)', font: {weight: 'bold'}
            };
        }

        chartInstances[canvasId] = new Chart(ctx, cfg);
    }

    window.updateChartType = function (canvasId, newType, qId) {
        createQuestionChart(canvasId, newType, qId);
    };

    for (const [qId, data] of Object.entries(chartsData)) {
        createQuestionChart('chart-' + qId, 'bar', qId);
    }
});

document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.js-get-link').forEach(button => {
        button.onclick = function (e) {
            e.preventDefault();
            const surveyId = this.getAttribute('data-id');

            fetch(`/surveys/${surveyId}/get-link`)
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Server response not ok');
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.link) {
                        prompt("Скопируйте ссылку на опрос:", data.link);
                    }
                })
                .catch(error => {
                    console.error('Ошибка fetch:', error);
                    alert("Не удалось получить ссылку. Проверьте соединение или права доступа.");
                });
        };
    });
});
```

## File: resources/views/user/profile.blade.php
```php
<x-app-layout>
    @php
        $avatarUrl = $user->avatar_path
            ? asset('storage/' . $user->avatar_path)
            : 'https://ui-avatars.com/api/?background=E6E6E6&color=000&size=120&name=' . urlencode($user->name);
    @endphp
    <div class="profile-wrapper">
        <div class="profile-stat-card" data-aos="zoom-in" data-aos-duration="500">
            <img src="{{ $avatarUrl }}"
                 alt="Аватар пользователя">

            <div>
                <h2 style="color: {{ $user->is_admin ? '#966EBD' : 'black' }};">
                    {{ $user->name }}
                    @if($user->is_admin)
                        (Администратор)
                    @endif
                </h2>
                <p>
                    Дата регистрации: {{ \Carbon\Carbon::parse($user->created_at)->locale('ru')->isoFormat('D MMMM YYYY') }}
                </p>
            </div>
        </div>

        <h3 data-aos="zoom-in" data-aos-duration="500">Статистика</h3>

        <div class="stats-container" data-aos="zoom-in" data-aos-duration="500">
            <div class="profile-stat-card">
                <div class="stat-number">{{ $stats['takenCount'] }}</div>
                <p>Пройдено опросов</p>
            </div>
            <div class="profile-stat-card">
                <div class="stat-number">{{ $stats['createdCount'] }}</div>
                <p>Создано опросов</p>
            </div>
            <div class="profile-stat-card">
                <div class="stat-number">{{ $stats['receivedCount'] }}</div>
                <p>Получено ответов</p>
            </div>
        </div>

        <h3 data-aos="zoom-in" data-aos-duration="500">Созданные опросы</h3>

        @php
            $isOwner = Auth::check() && Auth::user()->id === $user->id;
        @endphp

        <div class="surveys-list">

            @forelse($createdSurveys as $survey)
                <div class="survey-card" data-aos="zoom-in" data-aos-duration="500">

                    <div class="survey-header">
                        <div>
                            <h3>
                                <a href="{{ route('surveys.show', $survey->id) }}?from_profile=1">
                                    {{ $survey->title }}
                                </a>
                            </h3>

                            @if($isOwner)
                                <div>
                                    @if($survey->access_type == 'public')
                                        <span class="badge">Публичный</span>
                                    @elseif($survey->access_type == 'registered')
                                        <span class="badge">Для зарегистрированных</span>
                                    @else
                                        <span class="badge">По ссылке</span>
                                    @endif

                                    @if($survey->is_infinite)
                                        <span class="badge">Бессрочный</span>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="survey-actions">
                        <div>
                            @if($isOwner)
                                <a href="{{ route('surveys.results', ['id' => $survey->id, 'from' => 'my']) }}" class="nav-link1">
                                    Результаты
                                </a>

                                <form action="{{ route('surveys.destroy', $survey->id) }}" method="POST" style="display: inline-block;">
                                    @csrf
                                    @method('DELETE')

                                    <button type="submit" class="nav-link2"
                                            onclick="return confirm('Вы точно хотите удалить опрос &quot;{{ $survey->title }}&quot;? Все результаты будут потеряны!');">
                                        Удалить
                                    </button>
                                </form>

                            @else
                                <a href="{{ route('surveys.show', $survey->id) }}?from_profile=1" class="nav-link1">Пройти</a>

                                <a href="{{ route('surveys.results', $survey->id) }}?from_profile=1" class="nav-link2">Результаты</a>
                            @endif
                        </div>

                        <span class="survey-date">
                            {{ \Carbon\Carbon::parse($survey->start_date)->locale('ru')->isoFormat('D MMMM YYYY') }}
                        </span>
                    </div>

                </div>
            @empty
                <p data-aos="zoom-in" data-aos-duration="500">Пользователь еще не создал ни одного опроса.</p>
            @endforelse

            @if(isset($createdSurveys))
                <div class="pagination-wrapper">


                    <div class="pagination-desktop">
                        {{ $createdSurveys->onEachSide(2)->links('vendor.pagination.custom') }}
                    </div>
                    <div class="pagination-mobile">
                        {{ $createdSurveys->onEachSide(1)->links('vendor.pagination.custom') }}
                    </div>

                </div>
            @endif

        </div>
    </div>
</x-app-layout>
```

## File: .gitignore
```
*.log
.DS_Store
.env
.env.backup
.env.production
.phpactor.json
.phpunit.result.cache
/.fleet
/.idea
/.nova
/.phpunit.cache
/.vscode
/.zed
/auth.json
/node_modules

/public/hot
/public/storage
/storage/*.key
/storage/pail
/vendor
Homestead.json
Homestead.yaml
Thumbs.db
public_html
```

## File: resources/views/profile/partials/update-profile-information-form.blade.php
```php
<section class="question-card" data-aos="zoom-in">

        <h3>Данные аккаунта</h3>
        <p>Обновите информацию своей учетной записи и адрес электронной почты.</p>


    <form id="profile-info-form" method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data" novalidate>
        @csrf
        @method('patch')

        @php
            $avatarUrl = $user->avatar_path
                ? asset('storage/' . $user->avatar_path)
                : 'https://ui-avatars.com/api/?background=E6E6E6&color=000&size=120&name=' . urlencode($user->name);
        @endphp

        <div class="cabinet">
            <img src="{{ $avatarUrl }}"
                 alt="Аватар">

            <div class="cabinet-card">

                <label for="avatar_upload_input" class="nav-link2">
                    Сменить аватар
                </label>
                <input id="avatar_upload_input" name="avatar" type="file" accept="image/*" style="display: none;">

                @if($user->avatar_path)
                    <button type="submit" name="remove_avatar" value="1"
                            class="nav-link1">
                        Удалить аватар
                    </button>
                @endif

            </div>
        </div>
        @error('avatar')
        <div class="error-message" style="text-align: center">{{ $message }}</div>
        @enderror
        <div class="cabinet-field">
            <label for="name">Имя</label>
            <input id="name" name="name" type="text"
                   value="{{ old('name', $user->name) }}" required
                   class="@error('name') input-error @enderror">
            @error('name')
            <div class="error-message">{{ $message }}</div>
            @enderror
        </div>

        <div class="cabinet-field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email"
                   value="{{ old('email', $user->email) }}" required
                   class="@error('email') input-error @enderror">
            @error('email')
            <div class="error-message">{{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="nav-link1">Сохранить</button>
    </form>
</section>


<head>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
```

## File: resources/views/main_page.blade.php
```php
<x-app-layout>
    <div class="question-container">
        <div class="main-container" data-aos="zoom-in">
            <h1>Система для эффективного сбора мнений и наглядной визуализации результатов.</h1>
            <svg width="180" height="180" viewBox="0 0 65 61" fill="none" xmlns="http://www.w3.org/2000/svg">
                <g clip-path="url(#clip0_280_94)">
                    <circle cx="30.5" cy="30.5" r="25" stroke="#966EBD" stroke-width="11"/>
                    <rect x="20.7466" y="19.1206" width="24.0901" height="11"
                          transform="rotate(44.7671 20.7466 19.1206)" fill="#FFC26D"/>
                    <rect x="30.0403" y="28.3389" width="38.507" height="11"
                          transform="rotate(-45.2329 30.0403 28.3389)" fill="#FFC26D"/>
                </g>
                <defs>
                    <clipPath id="clip0_280_94">
                        <rect width="65" height="61" fill="white"/>
                    </clipPath>
                </defs>
            </svg>

        </div>

        <div class="main-container">
            <div class="question-card" data-aos="zoom-in">
                <p>Проходи опросы других пользователей</p>
                <a href="{{ route('surveys.index') }}" class="nav-link1">Пройти опрос</a>
            </div>
            <div class="question-card" data-aos="zoom-in">
                <p>Создавай свои опросы для других</p>
                <a href="{{ route('surveys.create') }}" class="nav-link2">Создать опрос</a>
            </div>
        </div>
        <div class="main-container" data-aos="zoom-in">
            <h1>Количество опросов на сайте: {{ $totalSurveysCount }}</h1>
            <p>И это число растет с каждым днем!</p>
        </div>

        <div class="top-users-card" data-aos="zoom-in">
            <h4>Топ пользователей:</h4>
            <p class="subtitle">по пройденным опросам за месяц</p>

            @foreach($topUsers as $user)
                <div class="user-row" data-aos="zoom-in">
                    <img src="{{ $user['avatar'] }}" alt="avatar" class="user-avatar">
                    <div class="user-info">
                        <a href="{{ route('user.profile', $user['id']) }}">
                        <span class="name" style="color: {{ $user['is_admin'] ? '#966EBD' : 'black' }};">
                            {{ $user['name'] }}
                        </span>
                        </a>
                    </div>
                    <div class="user-score">{{ $user['count'] }}</div>
                </div>
            @endforeach
        </div>

    </div>
</x-app-layout>
```

## File: resources/views/layouts/app.blade.php
```php
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Laravel') }}</title>
    @vite(['resources/js/app.js'])
    <link rel="icon" href="{{ asset('icon.png') }}">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
</head>
<body>
<div class="wrapper">

    @include('layouts.navigation')

    <main>
        {{ $slot }}
    </main>

    @include('layouts.footer')

</div>
</body>
</html>
<script>
    AOS.init({
        offset: 30,
        delay: 0,
        duration: 350,
        once: true,
        anchorPlacement: 'top-bottom',
    });
</script>
```

## File: resources/views/surveys/create.blade.php
```php
<x-app-layout>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Sortable/1.15.0/Sortable.min.js"></script>
    @php
        $isEdit = isset($survey);
        $formAction = $isEdit ? route('surveys.update', $survey->id) : route('surveys.store');

        $ekbTimezone = 'Asia/Yekaterinburg';
        $ekbToday = \Carbon\Carbon::now($ekbTimezone)->startOfDay();
        $ekbMinDateFormatted = $ekbToday->format('Y-m-d\TH:i');
    @endphp

    <form id="survey-form" method="POST" action="{{ $formAction }}" enctype="multipart/form-data" novalidate>
        @csrf
        @if($isEdit)
            @method('PUT')
        @endif

        <div class="builder-container">
            <div class="sidebar-left">
                <div class="sidebar-left-content">
                    <h3>Блоки вопросов</h3>
                    <p class="hint">Перетащите блок в центр</p>
                    <div id="tools-list">
                        <div class="tool-item" data-type="single_choice">Один вариант</div>
                        <div class="tool-item" data-type="multiple_choice">Несколько вариантов</div>
                        <div class="tool-item" data-type="dropdown">Выпадающий список</div>
                        <div class="tool-item" data-type="text_input">Текст</div>
                        <div class="tool-item" data-type="file_upload">Файл</div>
                    </div>
                </div>
            </div>

            <div class="canvas-area" data-aos="zoom-in">
                <div id="survey-builder" class="drop-zone @error('questions') input-error @enderror">
                    <div class="empty-state">Перетащите блоки сюда</div>
                </div>

                <div class="error-msg" style="text-align: center; font-size: 1rem; margin-top: 10px;">
                    @error('questions') {{ $message }} @enderror
                </div>
            </div>

            <div class="sidebar-right">
                <h3>Настройки {{ $isEdit ? '(Редактирование)' : '' }}</h3>

                <div class="setting-group">
                    <label>Заголовок опроса</label>
                    <input type="text" name="title"
                           value="{{ old('title', $isEdit ? $survey->title : '') }}"
                           class="@error('title') input-error @enderror"
                           required placeholder="Опрос о качестве...">

                    <div class="error-msg">@error('title') {{ $message }} @enderror</div>
                </div>

                <div class="setting-group">
                    <label>Доступ</label>
                    <select name="access_type">
                        @php $type = old('access_type', $isEdit ? $survey->access_type : 'public'); @endphp
                        <option value="public" {{ $type == 'public' ? 'selected' : '' }}>Любой пользователь</option>
                        <option value="registered" {{ $type == 'registered' ? 'selected' : '' }}>Только зарегистрированные</option>
                        <option value="link" {{ $type == 'link' ? 'selected' : '' }}>По ссылке</option>
                    </select>
                </div>

                <div class="setting-group">
                    <label>Дата начала</label>
                    <input type="datetime-local" name="start_date" id="start_date"
                           class="@error('start_date') input-error @enderror"
                           value="{{ old('start_date', $isEdit && $survey->start_date ? $survey->start_date->format('Y-m-d\TH:i') : '') }}"
                           min="{{ $ekbMinDateFormatted }}">

                    <div class="error-msg">@error('start_date') {{ $message }} @enderror</div>
                </div>
                <div class="setting-group">
                    <label>Дата окончания</label>
                    <input type="datetime-local" name="end_date" id="end_date_input"
                           class="@error('end_date') input-error @enderror"
                           value="{{ old('end_date', $isEdit && $survey->end_date ? $survey->end_date->format('Y-m-d\TH:i') : '') }}"
                        {{ (old('is_infinite', $isEdit && $survey->is_infinite) || ($isEdit && $survey->is_infinite)) ? 'disabled' : '' }}>

                    <div class="error-msg">@error('end_date') {{ $message }} @enderror</div>
                </div>

                <div class="setting-group checkbox-group">
                    <input type="checkbox" id="forever" name="is_infinite" value="1" onchange="toggleEndDate()"
                        {{ old('is_infinite', $isEdit && $survey->is_infinite) ? 'checked' : '' }}>
                    <label for="forever">Опрос всегда доступен</label>
                </div>

                <button type="submit" class="nav-link1">Сохранить опрос</button>
            </div>
        </div>
    </form>

    <script>
        window.surveyConfig = {
            errors: @json($errors->toArray()),
            ekbMinDate: "{{ $ekbMinDateFormatted }}",
            savedQuestions: @if(isset($survey) && $survey->questions) @json($survey->questions->load('options')) @else [] @endif
        };
    </script>
</x-app-layout>
```

## File: resources/views/surveys/results.blade.php
```php
<x-app-layout>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels"></script>

    <div class="results-container">

        <div class="stat-card" data-aos="zoom-in">
            @php
                if (request('from') === 'my') {
                    $backUrl = route('user.profile',$survey->user);
                } elseif (request('my')) {
                    $backUrl = route('surveys.index', ['my' => 1]);                 } else {$backUrl = route('surveys.index');
                }
            @endphp

            <a href="{{ $backUrl }}" class="nav-link2">Назад</a>

            <h2>Результаты опроса</h2>
            <p>{{ $survey->title }}</p>
            <p>
                Создатель опроса:
                <a href="{{ route('user.profile', $survey->user) }}"
                   style="text-decoration: none; font-weight: bold; color: {{ $survey->user->is_admin ? '#966EBD' : 'black' }};">
                    {{ $survey->user->name }}
                </a>
            </p>
            <p>
                Дата начала опроса: {{ \Carbon\Carbon::parse($survey->start_date)->format('d.m.Y H:i') }}
            </p>
        </div>

        @if($isCreator || auth()->user()->is_admin)
            <div class="stats-grid">
                <div class="stat-card" data-aos="zoom-in">
                    <h3>{{ $stats['total_entries'] }}</h3>
                    <p>Участников</p>
                </div>
                <div class="stat-card" data-aos="zoom-in">
                    <h3>{{ $stats['completion_rate'] }}</h3>
                    <p>Доходимость</p>
                </div>
                <div class="stat-card" data-aos="zoom-in">
                    <h3>{{ $stats['avg_time'] }}</h3>
                    <p>Среднее время (мин:сек)</p>
                </div>

                <div class="stat-card stat-card-wide" data-aos="zoom-in">
                    <p>Активность по дням</p>
                    <div>
                        <canvas id="peakChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- БЛОК ИИ-АНАЛИТИКИ -->
            <div class="ai-report-card stat-card"
                 data-aos="zoom-in"
                 x-data="aiReportManager({{ $survey->id }}, '{{$survey->ai_report_status ?? 'idle' }}')"
                 x-init="init()">

                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                    <h3 style="margin: 0;">ИИ-Аналитика и Отчет</h3>

                    <button type="button"
                            class="nav-link1"
                            @click="startGeneration()"
                            :disabled="status === 'pending'">
                        <template x-if="status === 'pending'">
                            <span><span class="ai-spinner"></span>Генерируется...</span>
                        </template>
                        <template x-if="status !== 'pending'">
                            <span x-text="status === 'completed' ? 'Перегенерировать отчет' : 'Сгенерировать ИИ-отчет'"></span>
                        </template>
                    </button>
                </div>

                <!-- Состояние: В процессе генерации -->
                <div x-show="status === 'pending'" style="margin-top: 1rem;" class="status-message">
                    <span class="ai-spinner"></span> Идет анализ данных и формирование отчета с помощью ИИ. Это может занять до 1-2 минут...
                </div>

                <!-- Состояние: Ошибка -->
                <div x-show="status === 'failed'" style="margin-top: 1rem; color: var(--color-danger, #e3342f);" class="error-message">
                    <strong>Произошла ошибка:</strong>
                    <p x-text="errorMessage" style="margin-top: 0.5rem;"></p>
                </div>

                <!-- Состояние: Готово -->
                <div x-show="status === 'completed' && reportText" style="margin-top: 1rem;">
                    <hr style="margin-bottom: 1rem; border: 0; border-top: 1px solid #e2e8f0;">
                    <div class="report-content" x-html="reportText"></div>
                </div>
            </div>
        @else
            <div class="stat-card-pub" data-aos="zoom-in">
                Вы просматриваете <b>публичные результаты</b>. Полная аналитика доступна только автору.
            </div>
        @endif

        <div class="results-grid">
            @foreach($survey->questions as $question)
                <div class="chart-card" data-aos="zoom-in">

                    <div class="chart-header">
                        <h4>{{ $loop->iteration }}. {{$question->title }}</h4>

                        @if(in_array($question->type, ['single_choice', 'multiple_choice', 'dropdown']))
                            <select onchange="updateChartType('chart-{{ $question->id }}', this.value, {{$question->id }})"
                                    class="chart-select">
                                <option value="bar">Гистограмма</option>
                                <option value="pie">Круговая</option>
                                <option value="doughnut">Пончик</option>
                            </select>
                        @else
                            <span class="badge">
                                {{ $question->type == 'text_input' ? 'Текстовые ответы' : 'Загруженные файлы' }}
                            </span>
                        @endif
                    </div>

                    @if(in_array($question->type, ['single_choice', 'multiple_choice', 'dropdown']))
                        <div style="position: relative; height: 250px;">
                            <canvas id="chart-{{ $question->id }}"></canvas>
                        </div>

                    @elseif($question->type === 'text_input')
                        <div class="text-answers-list">
                            @forelse($question->answers as $answer)
                                <div class="text-answer-item">
                                    {{ $answer->value }}
                                    <div class="answer-date">{{ $answer->user }}</div>
                                    <div class="answer-date">{{ $answer->created_at->format('d.m.Y H:i') }}</div>
                                </div>
                            @empty
                                <p class="no-answers">Нет ответов</p>
                            @endforelse
                        </div>

                    @elseif($question->type === 'file_upload')
                        <div class="file-answers-list">
                            @forelse($question->answers as $answer)
                                <div class="file-answer-item">
                                    <span style="font-size: 1.2rem;"></span>

                                    <a href="{{ route('surveys.download', $answer->id) }}" class="file-link">
                                        Скачать файл
                                    </a>

                                    <div class="answer-date">{{ $answer->created_at->format('d.m.Y H:i') }}</div>
                                </div>
                            @empty
                                <p class="no-answers">Нет загруженных файлов</p>
                            @endforelse
                        </div>
                    @endif

                </div>
            @endforeach
        </div>

        @if($isCreator || auth()->user()->is_admin)
            <div class="export-card" data-aos="zoom-in">
                Экспорт результатов:
                <div>
                    <a href="{{ route('surveys.export', ['id' => $survey->id, 'format' => 'xlsx']) }}" class="nav-link1">
                        Excel
                    </a>
                    <a href="{{ route('surveys.export', ['id' => $survey->id, 'format' => 'csv']) }}" class="nav-link2">
                        CSV
                    </a>
                    <a href="{{ route('surveys.export', ['id' => $survey->id, 'format' => 'pdf']) }}" class="nav-link1">
                        PDF
                    </a>
                </div>
            </div>
        @endif
    </div>

    <script>
        window.resultsConfig = {
            chartsData: @json($chartsData),
            stats: {
                peak_dates: @json($stats['peak_dates'] ?? []),
                peak_counts: @json($stats['peak_counts'] ?? [])
            }
        };

        function aiReportManager(surveyId, initialStatus) {
            return {
                surveyId: surveyId,
                status: initialStatus || 'idle',
                reportText: @json($survey->ai_report ?? ''),
                errorMessage: @json($survey->ai_report_error ?? ''),
                pollInterval: null,

                init() {
                    if (this.status === 'pending') {
                        this.startPolling();
                    }
                },

                async startGeneration() {
                    this.status = 'pending';
                    this.errorMessage = '';

                    try {
                        const res = await fetch(`/surveys/${this.surveyId}/generate-ai-report`, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                'Accept': 'application/json',
                                'Content-Type': 'application/json'
                            }
                        });

                        if (!res.ok) {
                            const errData = await res.json();
                            throw new Error(errData.message || 'Ошибка запуска генерации');
                        }

                        this.startPolling();
                    } catch (err) {
                        this.status = 'failed';
                        this.errorMessage = err.message || 'Не удалось отправить запрос.';
                    }
                },

                startPolling() {
                    if (this.pollInterval) clearInterval(this.pollInterval);

                    this.pollInterval = setInterval(async () => {
                        try {
                            const res = await fetch(`/surveys/${this.surveyId}/ai-report-status`);
                            const data = await res.json();

                            this.status = data.status;

                            if (data.status === 'completed') {
                                this.reportText = data.report;
                                clearInterval(this.pollInterval);
                            } else if (data.status === 'failed') {
                                this.errorMessage = data.error || 'Ошибка при формировании отчета.';
                                clearInterval(this.pollInterval);
                            }
                        } catch (e) {
                            console.error('Polling error:', e);
                        }
                    }, 3000);
                }
            }
        }
    </script>
</x-app-layout>
```

## File: resources/views/surveys/index.blade.php
```php
<x-app-layout>
    @if(session('link'))
        <script>
            document.addEventListener("DOMContentLoaded", function() {
                let link = "{{ session('link') }}";
                prompt("Опрос успешно создан! Скопируйте ссылку для доступа:", link);
            });
        </script>
    @endif
    <div class="page-grid">

        <aside class="sidebar-menu">
            <a href="{{ route('surveys.index') }}"
               class="sidebar-link {{ !request()->has('my') ? 'active' : '' }}">
                Опросы пользователей
            </a>

            @auth
                <a href="{{ route('surveys.index', ['my' => 1]) }}"
                   class="sidebar-link {{ request()->has('my') ? 'active' : '' }}">
                    Мои опросы
                </a>
            @endauth
        </aside>

        <main>
            <form method="GET" action="{{ route('surveys.index') }}" class="filter-bar">
                @if(request()->has('my'))
                    <input type="hidden" name="my" value="1">
                @endif

                <input type="text" name="search" class="search-input" placeholder="Поиск"
                       value="{{ request('search') }}">
                <button type="submit" class="nav-link1">Найти</button>

                <select name="filter" onchange="this.form.submit()">
                    <option value="all" {{ request('filter') == 'all' ? 'selected' : '' }}>Все время</option>
                    <option value="today" {{ request('filter') == 'today' ? 'selected' : '' }}>Сегодня</option>
                    <option value="week" {{ request('filter') == 'week' ? 'selected' : '' }}>Эта неделя</option>
                    <option value="month" {{ request('filter') == 'month' ? 'selected' : '' }}>Этот месяц</option>
                </select>

                <select name="sort" onchange="this.form.submit()">
                    <option value="new" {{ request('sort') == 'new' ? 'selected' : '' }}>Сначала новые</option>
                    <option value="old" {{ request('sort') == 'old' ? 'selected' : '' }}>Сначала старые</option>
                </select>

            </form>

            <div class="surveys-list">
                @forelse($surveys as $survey)
                    @php
                        $isCompleted = in_array($survey->id, $completedSurveyIds ?? []);
                    @endphp

                    <div class="survey-card" data-aos="zoom-in">

                        <div class="survey-header">
                            <div>
                                <h3>
                                    <a href="{{ route('surveys.show', $survey->id) }}">
                                        {{ $survey->title }}
                                    </a>
                                </h3>


                                @if(request()->has('my'))
                                    <div>
                                        @if($survey->access_type == 'public')
                                            <span class="badge">Публичный</span>
                                        @elseif($survey->access_type == 'registered')
                                            <span class="badge">Для зарегистрированных</span>
                                        @else
                                            <button class="badge js-get-link" data-id="{{ $survey->id }}" style="border: none; cursor: pointer">По ссылке (получить ссылку)</button>
                                        @endif

                                        @if($survey->is_infinite)
                                            <span class="badge">Бессрочный</span>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="survey-actions">
                            <div>
                                @if(request()->has('my'))
                                    <a href="{{ route('surveys.results', ['id' => $survey->id] + (request('my') ? ['my' => 1] : []) + (request('from_profile') ? ['from_profile' => 1] : [])) }}" class="nav-link1">
                                        Результаты
                                    </a>


                                    <form action="{{ route('surveys.destroy', $survey->id) }}" method="POST" style="display: inline-block;">
                                        @csrf
                                        @method('DELETE')

                                        <button type="submit" class="nav-link2"
                                                onclick="return confirm('Вы точно хотите удалить опрос &quot;{{ $survey->title }}&quot;? Все результаты будут потеряны!');">
                                            Удалить
                                        </button>
                                    </form>

                                @else
                                    @if($isCompleted)
                                        <a href="{{ route('surveys.show', $survey->id) }}" style="{{ $isCompleted ? 'background-color: white; color: black;' : '' }}" class="nav-link1">
                                            Пройдено
                                        </a>
                                    @else
                                        <a href="{{ route('surveys.show', $survey->id) }}" class="nav-link1">
                                            Пройти
                                        </a>
                                    @endif

                                    <a href="{{ route('surveys.results', $survey->id)}}" class="nav-link2">
                                        Результаты
                                    </a>

                                @endif
                            </div>

                            <span class="survey-date">
                                {{ \Carbon\Carbon::parse($survey->start_date)->locale('ru')->isoFormat('D MMMM YYYY') }}
                            </span>
                        </div>

                    </div>

                @empty
                    <div>
                        @if(request()->has('my'))
                            <h3>У вас пока нет созданных опросов</h3>
                            <p>Нажмите "Создать опрос" в шапке сайта, чтобы начать.</p>
                        @else
                            <h3>Опросов не найдено</h3>
                            <p>Попробуйте изменить фильтры поиска.</p>
                        @endif
                    </div>

                @endforelse
            </div>
            <div class="pagination-wrapper">

                <div class="pagination-desktop">
                    {{ $surveys->onEachSide(2)->links('vendor.pagination.custom') }}
                </div>

                <div class="pagination-mobile">
                    {{ $surveys->onEachSide(1)->links('vendor.pagination.custom') }}
                </div>

            </div>


        </main>

        <aside>
            <div class="top-users-card">
                <h4>Топ пользователей:</h4>
                <p class="subtitle">по пройденным опросам за месяц</p>
                @foreach($topUsers as $user)
                    <div class="user-row" data-aos="zoom-in">
                        <img src="{{ $user['avatar'] }}" alt="avatar" class="user-avatar">
                        <div class="user-info">
                            <a href="{{ route('user.profile', $user['id']) }}">
                        <span class="name" style="color: {{ $user['is_admin'] ? '#966EBD' : 'black' }};">
                            {{ $user['name'] }}
                        </span>
                            </a>
                        </div>
                        <div class="user-score">{{ $user['count'] }}</div>
                    </div>
                @endforeach
            </div>
        </aside>

    </div>
</x-app-layout>
```

## File: app/Http/Controllers/SurveyController.php
```php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Survey;
use App\Models\Question;
use App\Models\QuestionOption;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use App\Models\SurveyEntry;
use App\Models\QuestionAnswer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Exports\SurveyRawSheet;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\User;
use App\Exports\SurveyFullExport;
use App\Exports\SurveySummarySheet;

class SurveyController extends Controller
{

    private function getUserStats(User $user)
    {
        $createdCount = $user->surveys()->count();

        $takenCount = SurveyEntry::where('user_id', $user->id)->distinct('survey_id')->count();

        $receivedCount = SurveyEntry::whereHas('survey', function ($q) use ($user) {
            $q->where('user_id', $user->id);
        })->count();

        return compact('createdCount', 'takenCount', 'receivedCount');
    }

    public function userProfile(User $user)
    {
        $isOwner = Auth::check() && Auth::id() === $user->id;

        $createdSurveys = $user->surveys()
            ->withCount('entries')
            ->where('is_blocked', false)
            ->when(!$isOwner, function($query) {
                $query->where('start_date', '<=', now());
                $query->where(function($q) {
                    $q->whereNull('end_date')
                        ->orWhere('is_infinite', true)
                        ->orWhere('end_date', '>', now());
                });
            })
            ->latest()
            ->paginate(5);


        return view('user.profile', [
            'user' => $user,
            'stats' => $this->getUserStats($user),
            'createdSurveys' => $createdSurveys,
        ]);



    }


    public function index(Request $request)
    {
        $query = Survey::query();

        $isMySurveys = $request->has('my') && Auth::check();

        if ($isMySurveys) {
            $query->where('user_id', Auth::id());
        } elseif (Auth::check()) {
            $query->where('user_id', '!=', Auth::id());
        }

        $query->where('is_blocked', false);


        if ($request->has('my')) {
            if (Auth::check()) {
                $query->where('user_id', Auth::id());
            } else {
                abort(403, 'Нужно авторизоваться');
            }
        }
        else {
            if (Auth::check()) {
                $query->whereIn('access_type', ['public', 'registered']);
            } else {
                $query->where('access_type', 'public');
            }

            $query->where('start_date', '<=', now());

            $query->where(function($q) {
                $q->whereNull('end_date')
                ->orWhere('is_infinite', true)
                ->orWhere('end_date', '>', now());
            });
        }

        if ($request->has('search')) {
            $query->where('title', 'like', '%' . $request->search . '%');
        }


        if ($request->has('filter') && $request->filter != 'all') {
            switch ($request->filter) {
                case 'today':
                    $query->whereDate('created_at', Carbon::today());
                    break;
                case 'yesterday':
                    $query->whereDate('created_at', Carbon::yesterday());
                    break;
                case 'week':
                    $query->whereBetween('created_at', [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()]);
                    break;
                case 'month':
                    $query->whereMonth('created_at', Carbon::now()->month);
                    break;
                case 'year':
                    $query->whereYear('created_at', Carbon::now()->year);
                    break;
            }
        }

        $sortOrder = $request->get('sort', 'new');
        $query->orderBy('created_at', $sortOrder == 'old' ? 'asc' : 'desc');


        $topUsersData = \App\Models\SurveyEntry::select('user_id', DB::raw('count(*) as total'))
            ->whereNotNull('user_id')
            ->groupBy('user_id')
            ->orderByDesc('total')
            ->limit(5)
            ->with('user')
            ->get();

        $topUsers = $topUsersData->map(function ($entry) {
            $user = $entry->user;

            $avatarPath = $user->avatar_path
                ? asset('storage/' . $user->avatar_path)
                : 'https://ui-avatars.com/api/?background=E6E6E6&color=000&name=' . urlencode($user->name);


            return [
                'id' => $user->id,
                'name' => $user->name,
                'count' => $entry->total,
                'is_admin' => $user->is_admin,
                'avatar' => $avatarPath,
            ];
        });

        $surveys = $query->paginate(6)->withQueryString();

        $completedSurveyIds = [];
        if (Auth::check()) {
            $completedSurveyIds = \App\Models\SurveyEntry::where('user_id', Auth::id())
                ->pluck('survey_id')
                ->toArray();
        } else {
            $completedSurveyIds = json_decode($request->cookie('completed_surveys', '[]'), true);
        }

        return view('surveys.index', compact('surveys', 'topUsers', 'completedSurveyIds'));
    }

    public function getLink($id)
    {
        $survey = Survey::findOrFail($id);

        if (Auth::id() !== $survey->user_id && !Auth::user()->is_admin) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        return response()->json([
            'link' => route('surveys.show', $survey->id)
        ]);
    }

    public function create(Request $request)
    {
        $survey = null;
        $surveyId = $request->query('edit');

        if ($surveyId) {
            $survey = Survey::with(['questions.options'])->findOrFail($surveyId);

            if (Auth::id() !== $survey->user_id && !(Auth::user() && Auth::user()->is_admin)) {
                abort(403, 'У вас нет прав для редактирования этого опроса.');
            }
        }

        return view('surveys.create', compact('survey'));
    }


    public function store(Request $request, Survey $survey = null)
    {
        $validatedData = $request->validate([
            'title' => 'required|string|max:255',
            'access_type' => 'required|in:public,registered,link',
            'start_date' => [
                'required',
                'date',
                'after_or_equal:today',
            ],

            'is_infinite' => 'boolean',
            'end_date' => [
                'nullable',
                'date',
                'after:start_date',
                'required_if:is_infinite,0',
            ],
            'questions' => 'required|array|min:1',
            'questions.*.title' => 'required|string|max:500',
            'questions.*.type' => 'required|in:single_choice,multiple_choice,dropdown,text_input,file_upload',
            'questions.*.is_required' => 'nullable',
            'questions.*.image' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'questions.*.image_deleted' => 'nullable|in:0,1',
            'questions.*.options' => 'nullable|array',
            'questions.*.options.*' => 'nullable|string|max:255',
        ], [
            'title.required' => 'Укажите название опроса.',
            'questions.required' => 'Добавьте хотя бы один вопрос в центральный блок.',
            'questions.min' => 'Добавьте хотя бы один вопрос в центральный блок.',
            'questions.*.image.image' => 'Загруженный файл должен быть изображением.',
            'questions.*.image.mimes' => 'Неверный формат изображения. Разрешены: jpeg, png, jpg, gif, svg.',
            'questions.*.title.required' => 'Заполните текст вопроса.',
            'questions.*.options.*.max' => 'Вариант ответа не должен превышать 255 символов.',
            'end_date.required_if' => 'Дата окончания обязательна, если опрос не является бессрочным.',
            'end_date.after' => 'Дата окончания должна быть позже даты начала.',
            'start_date.after_or_equal' => 'Дата начала опроса не может быть в прошлом.',
        ]);


        if ($survey && $survey->exists) {
            $id = $survey->id;

            if (Auth::id() !== $survey->user_id && !(Auth::user() && Auth::user()->is_admin)) {
                abort(403, 'У вас нет прав для обновления этого опроса.');
            }
            $survey->update([
                'title' => $request->title,
                'access_type' => $request->access_type,
                'start_date' => $request->start_date,
                'end_date' => $request->boolean('is_infinite') ? null : $request->end_date,
                'is_infinite' => $request->boolean('is_infinite'),
            ]);

        } else {
            $survey = Survey::create([
                'user_id' => Auth::id(),
                'title' => $request->title,
                'access_type' => $request->access_type,
                'start_date' => $request->start_date,
                'end_date' => $request->boolean('is_infinite') ? null : $request->end_date,
                'is_infinite' => $request->boolean('is_infinite'),
            ]);
            $id = $survey->id;
        }


        $incomingQuestionIds = [];
        $questionDataArray = $request->questions ?? [];

        foreach ($questionDataArray as $qData) {
            if (isset($qData['id'])) {
                $incomingQuestionIds[] = $qData['id'];
            }
        }

        $survey->questions()->whereNotIn('id', $incomingQuestionIds)->delete();

        $questionOrder = 0;
        foreach ($questionDataArray as $key => $qData) {

            $saveData = [
                'title' => $qData['title'],
                'type' => $qData['type'],
                'is_required' => isset($qData['is_required']),
                'order' => $questionOrder
            ];

            $question = null;

            if (isset($qData['id'])) {
                $question = \App\Models\Question::find($qData['id']);
            }

            $shouldDelete = isset($qData['image_deleted']) && $qData['image_deleted'] === '1';

            if ($shouldDelete) {
                if ($question && $question->image_path) {
                    Storage::disk('public')->delete($question->image_path);
                }
                $saveData['image_path'] = null;
            } elseif ($request->hasFile("questions.$key.image")) {

                if ($question && $question->image_path) {
                    Storage::disk('public')->delete($question->image_path);
                }

                $saveData['image_path'] = $request->file("questions.$key.image")->store('question_images', 'public');
            } elseif (!$question) {

                $saveData['image_path'] = null;
            }

            if ($question) {
                $question->update($saveData);
            } else {
                $question = $survey->questions()->create($saveData);
            }


            if (in_array($qData['type'], ['single_choice', 'multiple_choice', 'dropdown'])) {


                $question->options()->delete();

                if (isset($qData['options']) && is_array($qData['options'])) {

                    $optionsToCreate = [];
                    foreach ($qData['options'] as $optText) {
                        if (!empty($optText)) {
                            $optionsToCreate[] = ['option_text' => $optText];
                        }
                    }

                    $question->options()->createMany($optionsToCreate);
                }
            }

            $questionOrder++;
        }


        $redirect = redirect()->route('admin.surveys')->with('success', 'Опрос успешно обновлен!');
        if (!$request->route('survey')) {
            $redirect = redirect()->route('surveys.index')->with('success', 'Опрос успешно создан!');

            if ($survey->access_type === 'link') {
                $redirect->with('link', route('surveys.show', $survey->id));
            }
        }


        return $redirect;
    }

    private function getSurveyCookieKey(Survey $survey)
    {
        $unique_string = $survey->id . '_' . $survey->created_at->timestamp;
        return 'survey_completed_' . md5($unique_string);
    }

    public function show($id, Request $request)
    {
        $survey = Survey::with(['questions.options'])->findOrFail($id);

        if ($survey->start_date && $survey->start_date->isFuture()) {
            if (!Auth::check() || Auth::id() !== $survey->user_id) {
                abort(403, 'Этот опрос еще не начался. Дата начала: ' . $survey->start_date->format('d.m.Y'));
            }
        }


        if (!$survey->is_infinite && $survey->end_date && $survey->end_date->isPast()) {
            abort(403, 'Этот опрос завершен, так как наступила дата его окончания.');
        }

        $fromProfile = $request->query('from_profile');
        $queryParameters = $fromProfile ? ['from_profile' => 1] : [];

        if (Auth::check()) {
            $existingEntry = SurveyEntry::where('survey_id', $survey->id)
                ->where('user_id', Auth::id())
                ->first();

            if ($existingEntry) {
                $params = [
                    'entry_id' => $existingEntry->id
                ];

                if ($fromProfile) {
                    $params['from_profile'] = 1;
                }

                return redirect()->route('surveys.entry', $params)
                    ->with('warning', 'Вы уже прошли этот опрос.');
            }
        }

        if (!Auth::check()) {
            $guestKey = $this->getSurveyCookieKey($survey);
            $cookieValue = request()->cookie($guestKey);

            $completedArr = json_decode(request()->cookie('completed_surveys', '[]'), true);
            $isInArray = in_array($id, $completedArr);

            if (($cookieValue && $cookieValue !== '0') || $isInArray) {
                abort(403, 'Вы уже проходили этот опрос');
            }
        }

        if ($survey->access_type == 'registered' && !Auth::check()) {
            abort(403, 'Этот опрос доступен только авторизованным пользователям.');
        }

        $survey->increment('views');


        session(['survey_start_' . $id => now()]);

        if (Auth::id() === $survey->user_id) {
            abort(403, 'Вы не можете проходить собственный опрос.');
        }

        return view('surveys.show', compact('survey'));
    }


    public function storeAnswer(Request $request, $id)
    {
        $survey = Survey::with('questions')->findOrFail($id);

        $rules = [];
        $messages = [];
        $questions = $survey->questions->sortBy('order');

        foreach ($questions as $index => $question) {
            $questionNumber = $index + 1;
            $inputName = 'answers.' . $question->id;

            if ($question->is_required) {
                $rules[$inputName] = 'required';
                $messages["answers.{$question->id}.required"] = "Этот вопрос обязателен";
            }

            if ($question->type === 'file_upload') {

                $existingRule = $rules[$inputName] ?? '';
                $rules[$inputName] = array_filter(array_merge([$existingRule]));

                $messages["answers.{$question->id}.max"] = "Размер файла не должен превышать 2 МБ.";
            }

            if ($question->type === 'text_input') {
                $textRules = ['string', 'max:5000'];

                $existingRule = $rules[$inputName] ?? '';
                $rules[$inputName] = array_filter(array_merge([$existingRule], $textRules));

                $messages["answers.{$question->id}.max"] = "Текстовый ответ не должен превышать 5000 символов.";
            }
        }


        $request->validate($rules, $messages);


        /** * ❌ Защита от повторного прохождения для гостя */
        if (!Auth::check()) {
            $guestKey = $this->getSurveyCookieKey($survey);

            $cookieValue = request()->cookie($guestKey);

            if ($cookieValue && $cookieValue !== '0' && $cookieValue !== '') {
                abort(403, 'Вы уже проходили этот опрос');
            }
        }

        $duration = 0;

        if (session()->has('survey_start_' . $id)) {
            $startTime = \Carbon\Carbon::parse(session('survey_start_' . $id));
            // Округляем до целых секунд и приводим к int для совместимости с PostgreSQL
            $duration = (int) round(abs(now()->diffInSeconds($startTime)));
            session()->forget('survey_start_' . $id);
        }


        $entry = SurveyEntry::create([
            'survey_id' => $survey->id,
            'user_id' => Auth::check() ? Auth::id() : null,
            'duration'  => $duration
        ]);

        $validQuestionIds = $survey->questions->pluck('id')->toArray();

        if ($request->has('answers')) {
            foreach ($request->answers as $questionId => $answerValue) {


                if (!in_array((int) $questionId, $validQuestionIds, true)) {
                    continue;
                }


                if (is_array($answerValue)) {
                    foreach ($answerValue as $val) {
                        QuestionAnswer::create([
                            'survey_entry_id' => $entry->id,
                            'question_id'     => $questionId,
                            'value'           => $val
                        ]);
                    }
                }
                elseif ($request->hasFile("answers.$questionId")) {
                    $path = $request->file("answers.$questionId")
                        ->store('uploads', 'public');

                    QuestionAnswer::create([
                        'survey_entry_id' => $entry->id,
                        'question_id'     => $questionId,
                        'value'           => $path
                    ]);
                }

                else {
                    QuestionAnswer::create([
                        'survey_entry_id' => $entry->id,
                        'question_id'     => $questionId,
                        'value'           => $answerValue
                    ]);
                }
            }
        }


        if (Auth::check()) {
            return redirect()->route('surveys.entry', $entry->id)
                ->with('success', 'Ответы сохранены!');
        } else {
            $response = redirect()->route('surveys.index')
                ->with('success', 'Опрос успешно пройден!');

            $cookieName = $this->getSurveyCookieKey($survey);
            $response->withCookie(cookie($cookieName, '1', 525600));

            $completed = json_decode($request->cookie('completed_surveys', '[]'), true);
            if (!in_array($id, $completed)) {
                $completed[] = (int)$id;
                $response->withCookie(cookie()->make('completed_surveys', json_encode($completed), 525600));
            }
            return $response;
        }
    }

    public function mainPage(Request $request)
    {
        $totalSurveysCount = Survey::count();

        $lastMonth = Carbon::now()->subDays(30);

        $topUserIds = SurveyEntry::select('user_id', DB::raw('count(distinct survey_id) as taken_count'))
            ->whereNotNull('user_id')
            ->where('created_at', '>=', $lastMonth)
            ->groupBy('user_id')
            ->orderByDesc('taken_count')
            ->limit(5)
            ->pluck('user_id')
            ->toArray();



        $topUsersData = User::whereIn('id', $topUserIds)
            ->get()
            ->keyBy('id');

        $topUsers = [];
        $entryCounts = SurveyEntry::select('user_id', DB::raw('count(distinct survey_id) as count'))
            ->whereIn('user_id', $topUserIds)
            ->where('created_at', '>=', $lastMonth)
            ->groupBy('user_id')
            ->get()
            ->keyBy('user_id');

        foreach ($topUserIds as $userId) {
            $user = $topUsersData->get($userId);
            if ($user) {
                $count = $entryCounts->get($userId)->count ?? 0;

                $avatarPath = $user->avatar_path
                    ? asset('storage/' . $user->avatar_path)
                    : 'https://ui-avatars.com/api/?background=E6E6E6&color=000&name=' . urlencode($user->name);

                $topUsers[] = [
                    'id' => $user->id,
                    'name' => $user->name,
                    'is_admin' => $user->is_admin ?? false,
                    'count' => $count,
                    'avatar' => $avatarPath
                ];
            }
        }



        return view('main_page', [
            'totalSurveysCount' => $totalSurveysCount,
            'topUsers' => $topUsers,
        ]);
    }


    public function showEntry($entryId)
    {
        $entry = SurveyEntry::with(['answers.question', 'survey'])->findOrFail($entryId);

        if (Auth::id() !== $entry->user_id && Auth::id() !== $entry->survey->user_id) {
            abort(403);
        }

        return view('surveys.entry', compact('entry'));
    }

    public function results($id)
    {
        $user = Auth::user();
        $survey = Survey::with(['questions.answers', 'entries'])->findOrFail($id);
        $isCreator = (Auth::id() === $survey->user_id);
        $isAdmin = $user->is_admin;


        if (!$isAdmin && !$isCreator) {

            if ($survey->access_type === 'public') {
            }
            elseif ($survey->access_type === 'registered' && Auth::check()) {
            }
            else {
                abort(403, 'Нет доступа к результатам опроса');
            }
        }



        $stats = [];

        $shouldSeeStats = $isCreator || Auth::user()->is_admin;

        if ($shouldSeeStats) {
            $stats['total_entries'] = $survey->entries()->count();

            $totalViews = $survey->views;

            $stats['completion_rate'] =
                $totalViews > 0
                    ? round(($stats['total_entries'] / $totalViews) * 100, 1) . '%'
                    : '0%';

            $rawActivity = $survey->entries()
                ->select(DB::raw('DATE(created_at) as date'), DB::raw('count(*) as count'))
                ->groupBy('date')
                ->pluck('count', 'date')
                ->toArray();


            $startDate = $survey->start_date->startOfDay();


            $latestEntryDate = $rawActivity
                ? \Carbon\Carbon::parse(array_key_last($rawActivity))->endOfDay()
                : $startDate;

            $periodEnd = \Carbon\Carbon::now()->endOfDay();
            if ($latestEntryDate->greaterThan($periodEnd)) {
                $periodEnd = $latestEntryDate;
            }


            $period = \Carbon\CarbonPeriod::create($startDate, '1 day', $periodEnd);


            $stats['activity'] = [];
            foreach ($period as $date) {
                $dateString = $date->format('Y-m-d');
                $count = $rawActivity[$dateString] ?? 0;

                $stats['activity'][] = [
                    'date' => $date->format('d.m.Y'),
                    'count' => $count,
                ];
            }


            $stats['activity_labels'] = array_column($stats['activity'], 'date');
            $stats['activity_data'] = array_column($stats['activity'], 'count');

            $stats['peak_dates'] = [];
            $stats['peak_counts'] = [];

            foreach ($period as $date) {
                $dateString = $date->format('Y-m-d');
                $displayDate = $date->format('d.m');

                $stats['peak_dates'][] = $displayDate;
                $stats['peak_counts'][] = $rawActivity[$dateString] ?? 0;
            }

            $avgSeconds = $survey->entries()->avg('duration');
            $stats['avg_time'] = $avgSeconds ? gmdate("i:s", intval($avgSeconds)) : '00:00';
        }


        $chartsData = [];

        foreach ($survey->questions as $question) {

            if (!in_array($question->type, ['single_choice', 'multiple_choice', 'dropdown'])) {
                continue;
            }

            $optionMap = $question->options->pluck('option_text', 'id')->toArray();

            $counts = [];
            $labels = [];

            foreach ($question->options as $option) {
                $counts[$option->id] = 0;
                $labels[$option->id] = $option->option_text;
            }

            $totalSelections = 0;

            foreach ($question->answers as $answer) {
                $optionId = (int) $answer->value;

                if (isset($counts[$optionId])) {
                    $counts[$optionId]++;
                    $totalSelections++;
                }
            }

            $chartLabels = array_values($labels);
            $chartData   = array_values($counts);

            $percent = $totalSelections > 0
                ? array_map(fn($c) => round(($c / $totalSelections) * 100, 1), $chartData)
                : array_fill(0, count($chartData), 0);

            $chartsData[$question->id] = [
                'labels'  => $chartLabels,
                'data'    => $chartData,
                'percent' => $percent,
            ];


        }
        return view('surveys.results', compact(
            'survey',
            'stats',
            'chartsData',
            'isCreator'
        ));

    }
    public function destroy($id)
    {
        $survey = Survey::findOrFail($id);


        if (Auth::id() !== $survey->user_id && Auth::user()->role !== 'admin') {
            abort(403, 'У вас нет прав на удаление этого опроса.');
        }




        foreach ($survey->questions as $question) {
            if ($question->image_path) {
                Storage::disk('public')->delete($question->image_path);
            }
        }


        $fileAnswers = QuestionAnswer::whereHas('question', function ($query) {
            $query->where('type', 'file_upload');
        })
            ->whereIn('survey_entry_id', $survey->entries->pluck('id'))
            ->get();

        foreach ($fileAnswers as $answer) {
            Storage::disk('public')->delete($answer->value);
        }

        $survey->delete();



        return redirect()->back()->with('success', 'Опрос успешно удален');
    }

    public function downloadAnswer($answerId)
    {
        $answer = QuestionAnswer::with('question.survey')->findOrFail($answerId);

        if (Auth::id() !== $answer->question->survey->user_id && !(Auth::user() && Auth::user()->is_admin)) {
            abort(403);
        }

        return Storage::disk('public')->download($answer->value);
    }

    public function export($id, $format)
    {
        $survey = Survey::findOrFail($id);

        if (Auth::id() !== $survey->user_id && !Auth::user()->is_admin) {
            abort(403);
        }

        $fileName = 'results_survey_' . $survey->id;

        switch ($format) {
            case 'csv':
            case 'xlsx':
                return Excel::download(new SurveyFullExport($id), $fileName . '.' . $format);

            case 'pdf':
                $summaryExporter = new SurveySummarySheet($id);
                $pdfData = $summaryExporter->collection();
                $pdf = Pdf::loadView('surveys.export_pdf', [
                    'survey' => $survey,
                    'summaryData' => $pdfData
                ]);
                return $pdf->download($fileName . '.pdf');

            case 'json':
                $data = Survey::with(['questions.answers'])->findOrFail($id);
                return response()->json($data);

            default:
                return redirect()->back();
        }
    }
}
```

## File: resources/css/app.css
```css
:root {
    --font-family: Arial, sans-serif;
    --transition: 0.2s;

    --color-text: #000000;
    --color-text-inverse: #ffffff;
    --color-text-secondary: #666666;
    --color-bg-page: #E6E6E6;
    --color-bg-surface: #ffffff;
    --color-bg-subtle: #fafafa;
    --color-primary: #966EBD;
    --color-accent: #FFC26D;
    --color-dark: #333333;
    --color-dark-hover: #555555;
    --color-muted: #868686;
    --color-muted-date: #878787;
    --color-muted-soft: #8c8c8c;
    --color-border-row: #9e9e9e;
    --color-border-light: #eeeeee;
    --color-border-chart: #b5b5b5;
    --color-border-dashed: #cccccc;
    --color-hover-muted: #e9e9e9;
    --color-hover-light: #f1f1f1;
    --color-danger: #dc3545;
    --color-danger-hover: #c82333;
    --color-danger-bg: #fff8f8;
    --color-danger-border: #f5c6cb;
    --color-delete: #ff0000;
    --color-status-bg: #e5c9ff;
    --color-status-text: #8855b0;
    --opacity-disabled: 0.4;

    --radius-xs: 3px;
    --radius-sm: 4px;
    --radius-md: 10px;
    --radius-badge: 12px;
    --radius-lg: 13px;
    --radius-card: 15px;
    --radius-full: 50%;

    --border-width-hairline: 1px;
    --border-width-thin: 0.1rem;
    --border-width-sm: 0.15rem;
    --border-width-md: 0.2rem;
    --border-width-lg: 0.3rem;
    --border-width-hr: 4px;

    --z-base: 1;
    --z-control: 10;
    --z-nav: 1000;
    --z-tool: 1200;
    --z-drag: 99999;

    --icon-select-arrow: url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='17' viewBox='0 0 40 26'><rect width='28.0901' height='9.06227' transform='matrix(0.711933 0.702248 -0.711933 0.702248 6.4519 0)' fill='%23966EBD'/><rect width='27.1868' height='9.06227' transform='matrix(0.711933 -0.702248 0.711933 0.702248 14.1931 19.0919)' fill='%23966EBD'/></svg>");
}


body, ul, li, a, button {
    margin: 0;
    padding: 0;
    font-family: var(--font-family);
    text-decoration: none;
    color: var(--color-text);
}


header {
    background-color: var(--color-bg-surface);
    padding: 1rem 1rem;
}

body {
    background-color: var(--color-bg-page);
}

nav {
    display: flex;
    justify-content: space-between;
    align-items: center;
    position: relative;
}

hr {
    border: var(--border-width-hr) solid var(--color-primary);
    margin: 0;
}


nav svg, .footer-container svg{
    height: 3rem;
    width: auto;

}


.nav-menu {
    display: flex;
    justify-content: space-between;
    align-items: center;
    width: 100%;
    margin-left: 1rem;
}

.nav-left, .nav-right {
    display: flex;
    align-items: center;
    gap: 1rem;
}


.nav-left {
    flex-wrap: wrap;
}


.nav-link1 {
    padding: 0.4rem 1.5rem;
    border-radius: var(--radius-lg);
    cursor: pointer;
    background-color: var(--color-primary);
    font-size: 1.4rem;
    color: var(--color-text-inverse);
    border: var(--border-width-lg) solid var(--color-primary);
    transition: var(--transition);
    white-space: nowrap;
    text-decoration: none;
}

.nav-link1:hover {
    background-color: var(--color-bg-surface);
    color: var(--color-text);
}

.nav-link2 {
    padding: 0.4rem 1.5rem;
    border-radius: var(--radius-lg);
    cursor: pointer;
    background-color: var(--color-accent);
    font-size: 1.4rem;
    color: var(--color-text);
    border: var(--border-width-lg) solid var(--color-accent);
    transition: var(--transition);
    white-space: nowrap;
    text-decoration: none;
}

.nav-link2:hover {
    background-color: var(--color-bg-surface);
    color: var(--color-text);
}



.hamburger {
    display: none;
    cursor: pointer;
    flex-direction: column;
    justify-content: space-between;
    width: 30px;
    height: 21px;
}

.hamburger span {
    display: block;
    height: 3px;
    width: 100%;
    background-color: var(--color-dark);
    border-radius: var(--radius-xs);
}



@media (max-width: 1053px) {

    .hamburger {
        display: flex;
    }


    .nav-menu {
        display: none;
        position: absolute;
        top: 4rem;
        box-sizing: border-box;
        background-color: var(--color-bg-surface);
        flex-direction: column;
        align-items: center;
        padding: 1rem;
        z-index: var(--z-nav);
        gap: 1rem;
        margin: 0;
    }

    .nav-menu.active {
        display: flex;
    }

    .nav-left, .nav-right {
        flex-direction: column;
        align-items: center;
        width: 100%;
        box-sizing: border-box;
    }

    header .nav-link1, header .nav-link2 {
        text-align: center;
        width: 100%;
        box-sizing: border-box;
    }

    header form  {
        width: 100%;
        box-sizing: border-box;
    }

    header {
        padding: 0;
    }

    header svg {
        margin: 1rem;
    }

    .hamburger {
        margin: 1rem;
    }
}


.footer {
    background-color: var(--color-bg-surface);
    text-align: center;
    margin-top: auto;
}

html, body {
    height: 100%;
    margin: 0;
    padding: 0;
}

.wrapper {
    display: flex;
    flex-direction: column;
    height: 100%;
}

main {
    flex: 1;
    box-sizing: border-box;
}

.form-container {
    width: 25rem;
    margin: 1.5rem auto;
    padding: 1.6rem;
    border-radius: var(--radius-lg);
    background-color: var(--color-bg-surface);
}

.form-container div {
    margin-bottom: 1.5rem;
}

.form-container label {
    display: block;
    margin-bottom: 0.5rem;
    font-size: 1.2rem;
}

.form-container input {
    width: 100%;
    padding: 0.6rem;
    box-sizing: border-box;
    border-radius: var(--radius-lg);
    font-size: 1.2rem;
    border: var(--border-width-md) solid var(--color-text);
    transition: var(--transition);
}

.form-container input:focus {
    outline: none;
    border: var(--border-width-md) solid var(--color-accent);
}

.form-container button {
    padding: 0.4rem 1.7rem;
    border-radius: var(--radius-lg);
    cursor: pointer;
    background-color: var(--color-accent);
    font-size: 1.4rem;
    color: var(--color-text);
    border: var(--border-width-lg) solid var(--color-accent);
    transition: var(--transition);
    width: 100%;
}

.form-container button:hover {
    background-color: var(--color-bg-surface);
    border: var(--border-width-lg) solid var(--color-accent);
    color: var(--color-text);
}

.form-container h2 {
    margin: 0 !important;
    font-size: 1.4rem;
}

.form-container2 {
    width: 25rem;
    margin: 1.5rem auto;
    padding: 1.6rem;
    border-radius: var(--radius-lg);
    background-color: var(--color-bg-surface);
}

.form-container2 div {
    margin-bottom: 1.5rem;
}

.form-container2 div:nth-child(6) {
    margin-bottom: 0;
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 1rem;
}

.form-container2 label {
    display: block;
    margin-bottom: 0.5rem;
    font-size: 1.2rem;
}

.form-container2 a {
    color: var(--color-accent);
    font-size: 1.2rem;
}

.form-container2 input {
    width: 100%;
    padding: 0.6rem;
    box-sizing: border-box;
    border-radius: var(--radius-lg);
    font-size: 1.2rem;
    border: var(--border-width-md) solid var(--color-text);
    transition: var(--transition);
}

.form-container2 input:focus {
    outline: none;
    border: var(--border-width-md) solid var(--color-primary);
}

.form-container2 button {
    padding: 0.4rem 1.7rem;
    border-radius: var(--radius-lg);
    cursor: pointer;
    background-color: var(--color-primary);
    font-size: 1.4rem;
    border: var(--border-width-lg) solid var(--color-primary);
    transition: var(--transition);
    width: 100%;
    color: var(--color-text-inverse);
}

.form-container2 button:hover {
    background-color: var(--color-bg-surface);
    border: var(--border-width-lg) solid var(--color-primary);
    color: var(--color-text);
}

.form-container2 h2 {
    margin: 0 !important;
    font-size: 1.4rem;
}

.error-message {
    color: var(--color-danger);
    font-size:1.2rem;
    margin-top: 0.5rem;
}

input.input-error {
    border-color: var(--color-danger) !important;
    background-color: var(--color-danger-bg);
}

@media (max-width: 456px) {
    .form-container {
        width: 100%;
        box-sizing: border-box;
        border-radius: 0;
    }

    .form-container2 {
        width: 100%;
        box-sizing: border-box;
        border-radius: 0;
    }
}

@media (max-width: 426px) {

    .form-container div:nth-child(6) {
        flex-wrap: wrap-reverse;
    }

    .form-container a {
        margin-top: 1rem;
    }

    .form-container2 div:nth-child(6) {
        flex-wrap: wrap-reverse;
    }

    .form-container2 a {
        margin-top: 1rem;
    }
}




.profile-wrapper {
    max-width: 54rem;
    padding: 1rem;
    margin: auto;
    font-size: 1.2rem;
}




.profile-card h3 {
    margin-top: 0;
    margin-bottom: 15px;
    border-bottom: var(--border-width-hairline) solid var(--color-border-light);
    padding-bottom: 10px;
}

.profile-card p {
    color: var(--color-text-secondary);
    font-size: 0.9rem;
    margin-bottom: 20px;
}


.btn-save {
    background-color: var(--color-dark);
    color: var(--color-text-inverse);
    padding: 10px 20px;
    border: none;
    border-radius: var(--radius-sm);
    cursor: pointer;
    margin-top: 10px;
}

.btn-save:hover {
    background-color: var(--color-dark-hover);
}


.status-message {
    background: var(--color-status-bg);
    color: var(--color-status-text);
    padding: 1rem;
    margin-bottom: 1rem;
    border-radius: var(--radius-lg);
}


.btn-danger {
    background-color: var(--color-danger);
    color: var(--color-text-inverse);
    padding: 10px 20px;
    border: none;
    border-radius: var(--radius-sm);
    cursor: pointer;
    margin-top: 10px;
}

.btn-danger:hover {
    background-color: var(--color-danger-hover);
}


.profile-card.danger-zone {
    border-color: var(--color-danger-border);
}



.page-grid {
    display: grid;
    grid-template-columns: 20rem 1fr 20rem;
    gap: 20px;
    width: 100%;
    margin: auto;
    align-items: start;
    height: 100%;
}






.sidebar-menu {
    background: var(--color-bg-surface);
    overflow: hidden;
    height: 100%;
}

.sidebar-link {
    display: block;
    padding: 1rem;
    transition: var(--transition);
    font-size: 1.3rem;
}

.sidebar-link:hover {
    background: var(--color-hover-muted);
}

.sidebar-link.active {
    background: var(--color-accent);
}


.filter-bar {
    display: flex;
    flex-wrap: wrap;
    gap: 1rem;
    max-width: 56.2rem;
    margin: 1.2rem auto;
    justify-content: space-between;
}

.filter-bar input, .filter-bar select {
    padding: 0.6rem;
    border: var(--border-width-md) solid var(--color-bg-surface);
    border-radius: var(--radius-lg);
    font-size: 1.3rem;
}

.filter-bar input:focus {
    outline: none;
    border: var(--border-width-md) solid var(--color-primary);
}

.filter-bar select {
    appearance: none;
    -webkit-appearance: none;
    -moz-appearance: none;
    padding-right: 2.2rem;
    background-image: var(--icon-select-arrow);
    background-repeat: no-repeat;
    background-position: right 0.7rem center;
    text-decoration: none;
    background-color: var(--color-bg-surface);
}

.filter-bar select:focus {
    outline: none;
}

.search-input {
    flex-grow: 1;
    min-width: 0;
    transition: var(--transition);
}

.filter-bar .nav-link1 {
    padding: 0.4rem 1.2rem;
    font-size: 1.4rem;
}


.survey-card {
    background: var(--color-bg-surface);
    border-radius: var(--radius-card);
    padding: 1.1rem;
    margin: 1.2rem auto;
    max-width: 54rem;
    text-align: start;
}

.survey-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}

.survey-date {
    color: var(--color-muted-date);
    font-size: 1.2rem;
    align-self: end;
}

.survey-actions {
    display: flex;
    justify-content: space-between;
}

.survey-actions div {
    box-sizing: border-box;
    gap: 1rem;
    display: flex;
}

.surveys-list {
    text-align: center;
}

.surveys-list .nav-link1 {
    padding: 0.4rem 1.2rem;
    font-size: 1.4rem;
    height: 1.7rem;
}

.surveys-list .nav-link2 {
    padding: 0.4rem 1.2rem;
    font-size: 1.4rem;
    margin: 0;
}

.surveys-list h3 {
    margin: 0 0 0.4rem 0;
    font-size: 1.4rem;
    line-height: 1.4;
}


.user-info a span{
    display: block;
    width: 12rem;
    overflow: hidden;
    text-overflow: ellipsis;
}

@media (min-width: 1500px) {
    .filter-bar {
        flex-wrap: nowrap;
    }
}

@media (max-width: 1489px) {
    .filter-bar {
        flex-wrap: wrap;
    }

    .search-input {
        min-width: 30rem;
    }
}

@media (max-width: 1320px) {
    .page-grid {
        grid-template-columns: 15rem 1fr 15rem;
    }

    .search-input {
        min-width: 30rem;
    }
    .user-info a span {
        display: block;
        width: 7rem;
        overflow: hidden;
        text-overflow: ellipsis;
    }
}

@media (max-width: 1153px) {
    .search-input {
        min-width: 20rem;
    }
}

@media (max-width: 1053px) {
    .page-grid {
        grid-template-columns: 1fr;
    }

    .filter-bar {
        margin-top: 0;
    }
    .user-info a span {
        display: block;
        width: auto;
        overflow: visible;
    }
}

@media (max-width: 932px) {

    .survey-card {
        margin: 1.2rem 1rem;
    }

    .profile-wrapper .survey-card {
        margin: 1.2rem 0;
    }

    .filter-bar {
        margin: 0 1rem 1.2rem 1rem;
    }

    .search-input {
        min-width: 40rem;
    }
}

@media (max-width: 838px) {

    .search-input {
        min-width: 30rem;
    }
}

@media (max-width: 679px) {

    .search-input {
        min-width: 20rem;
    }

}

@media (max-width: 545px) {
    .search-input {
        min-width: 0;
    }

    .survey-card div {
        width: 100%;
        justify-content: space-between;
    }

    .survey-actions {
        flex-wrap: wrap;
    }

    .survey-date {
        margin-top: 1rem;
    }

    .surveys-list .nav-link1 {
        padding: 0.4rem 1.2rem;
        font-size: 1.4rem;
        height: 1.7rem;
        margin: 0;
        width: 100%;
        text-align: center;
    }

    .surveys-list .nav-link2 {
        padding: 0.4rem 1.2rem;
        font-size: 1.4rem;
        margin: 0;
        width: 100%;
        text-align: center;
    }
}

@media (max-width: 450px) {
    .filter-bar input, .filter-bar .nav-link1 {
        font-size: 1.2rem;
        padding: 0.5rem;
    }

    .filter-bar select {
        font-size: 1.2rem;
        padding: 0.5rem 1.8rem 0.5rem 0.5rem;
    }

    .surveys-list h3 {
        font-size: 1.2rem;
    }

    .surveys-list .nav-link1, .surveys-list .nav-link2 {
        font-size: 1.2rem;
    }

    .surveys-list .nav-link1 {
        height: 1.4rem;
    }

    .survey-date {
        font-size: 1rem;
    }
}

@media (max-width: 405px) {
    .filter-bar .nav-link1 {
        flex-grow: 1;
        min-width: 0;
    }
}


.top-users-card {
    background: var(--color-bg-surface);
    border-radius: 0 0 0 var(--radius-card);
    padding: 1.1rem;
    font-size: 1.29rem;
}

.top-users-card h4 {
    margin: 0;
}

.top-users-card .subtitle {
    color: var(--color-muted);
    margin: 0.3rem 0;
    font-size: 1.1rem;

}

.user-row {
    display: flex;
    align-items: center;
    margin: 1.1rem 0;
    padding-bottom: 0.8rem;
    border-bottom: var(--border-width-thin) solid var(--color-border-row);
    font-size: 1.2rem;
    overflow: hidden;
}


.user-row:last-child {
    border-bottom: none;
    margin-bottom: 0;
    padding-bottom: 0;
}

.user-row:nth-child(3) {
    font-weight: bold;
}

.user-avatar {
    width: 2rem;
    height: 2rem;
    border-radius: var(--radius-full);
    margin-right: 1rem;
}


.user-row .user-info {
    flex-grow: 1;
}



@media (max-width: 1053px) {
    .top-users-card {
        border-radius: 0;
        border-bottom: var(--border-width-sm) solid var(--color-muted);
    }
}


.badge {
    display: inline-block;
    padding: 3px 8px;
    border-radius: var(--radius-badge);
    font-size: 0.75rem;
    font-weight: bold;
    margin-right: 0.2rem;
    background-color: var(--color-bg-page);
    margin-top: 0.2rem;
}



.pagination-wrapper {
    display: flex;
    justify-content: center;
    margin: 1.2rem 0;
}

.pagination {
    background: var(--color-bg-surface);
    padding: 1rem;
    border-radius: var(--radius-lg);
}

.pagination-list {
    display: flex;
    gap: 1rem;
    list-style: none;
    margin: 0;
    padding: 0;
}

.pagination-list li {
    min-width: 2.5rem;
    height: 2.5rem;
    border-radius: var(--radius-md);
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 500;
    font-size: 1.2rem;
}

.pagination-list a {
    text-decoration: none;
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.pagination-list li.active {
    background: var(--color-primary);
    color: var(--color-text-inverse);
}

.pagination-list li.disabled {
    opacity: var(--opacity-disabled);
    cursor: not-allowed;
}

.pagination-list li:hover:not(.active):not(.disabled) {
    background: var(--color-hover-light);
}

.pagination-mobile {
    display: none;
}

@media (max-width: 640px) {
    .pagination-desktop {
        display: none;
    }

    .pagination-mobile {
        display: block;
    }
}





select, input, button {
    min-width: 0;
}

.page-grid {
    min-width: 0;
}

.page-grid > * {
    min-width: 0;
}

main, aside, .filter-bar, .surveys-list, .survey-card {
    min-width: 0;
}






.builder-container {
    display: grid;
    grid-template-areas: "tools canvas settings";
    grid-template-columns: 20rem 1fr 20rem;
    height: calc(100vh - 12.75rem);
    background: var(--color-bg-page);
    position: relative;
    z-index: var(--z-base);
    overflow: visible;
    user-select: none;
    -webkit-user-select: none;
    -moz-user-select: none;
    -ms-user-select: none;

}

.sidebar-left  { grid-area: tools; }
.canvas-area   { grid-area: canvas; }
.sidebar-right { grid-area: settings; }

.sidebar-left, .sidebar-right{
    background: var(--color-bg-surface);
    padding: 1.3rem;
    z-index: var(--z-control);
    position: relative;
    overflow: visible !important;
}

.sidebar-left h3, .sidebar-right h3{
    margin-top: 0;
}

.sidebar-right .nav-link1{
    width: 100%;
    box-sizing: border-box;
}

.canvas-area {
    overflow-y: auto;
    padding: 1rem;
}

.tool-item {
    margin-bottom: 1rem;
    background: var(--color-bg-surface);
    cursor: grab;
    display: flex;
    align-items: center;

    padding: 0.4rem 1rem;
    border-radius: var(--radius-lg);
    font-size: 1.1rem;
    border: var(--border-width-md) solid var(--color-primary);
    gap: 0.5rem;
    white-space: nowrap;
    z-index: var(--z-tool);

    box-sizing: border-box;
}

.tool-item:hover {
    border: var(--border-width-md) solid var(--color-primary);
}


.sortable-drag {
    z-index: var(--z-drag) !important;
    cursor: grabbing !important;
}

.sortable-drag.dragging-from-tools {
    width: calc(20rem - 2.6rem) !important;
    box-sizing: border-box !important;
    pointer-events: none !important;
}


#tools-list {
    overflow: visible;
}

.drop-zone {
    min-height: 30rem;
    background: var(--color-bg-surface);
    border: var(--border-width-md) dashed var(--color-border-dashed);
    border-radius: var(--radius-lg);
    padding: 1rem;
    max-width: 54rem;
    margin: auto;
    gap: 1rem;
}

.empty-state {
    text-align: center;
    color: var(--color-muted);
    margin-top: 12.5rem;
    font-size: 1.2rem;
    pointer-events: none;
}

.question-block {
    background: var(--color-bg-surface);
    border: var(--border-width-md) solid var(--color-primary);
    border-radius: var(--radius-lg);
    padding: 1rem;
    margin-bottom: 1rem;
    position: relative;
    font-size: 1.1rem;
}
.question-block:last-child {
    margin-bottom: 0;
}

.question-handle {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 2.2rem;
    border-bottom: var(--border-width-hairline) solid var(--color-muted);
    cursor: move;
    display: flex;
    justify-content: center;
    color: var(--color-muted);
    font-size: 1.5rem;
}

.question-number {
    position: absolute;
    top: 2.8rem;
    font-weight: bold;
}

.question-type-label {
    position: absolute;
    top: 0.4rem;
}

.btn-delete {
    position: absolute;
    top: 0.4rem;
    right: 0.8rem;
    color: var(--color-delete);
    cursor: pointer;
    z-index: var(--z-control);
    font-size: 1.1rem;
}

.question-content {
    margin-top: 3.6rem;
}

.builder-container label{
    display: block;
    margin-bottom: 0.6rem;
}

.question-content label:last-child{
    margin-bottom: 0;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-top: 1rem;
}

.question-content .nav-link2{
    font-size: 1.15rem;
    padding: 0.35rem 0.7rem;
}

.q-input {
    width: 100%;
    padding: 0.5rem;
    margin-bottom: 0;
    border: var(--border-width-sm) solid var(--color-text);
    border-radius: var(--radius-md);
    box-sizing: border-box;
    font-size: 1.1rem;
}

.option-row {
    display: flex;
    align-items: center;
    margin-bottom: 0.6rem;
    gap: 10px;
    width: 100%;
}

.btn-small {
    padding: 4px 8px;
    font-size: 0.8rem;
    cursor: pointer;
    background: var(--color-bg-surface);
}

.setting-group {
    margin-bottom: 1.2rem;
    font-size: 1.1rem;
}

.setting-group input, .setting-group select {
    padding: 8px;
    border: var(--border-width-sm) solid var(--color-text);
    border-radius: var(--radius-md);
    width: 100%;
    box-sizing: border-box;
    font-size: 1.1rem;
}

.checkbox-group {
    display: flex;
    align-items: center;
    gap: 10px;
}

.checkbox-group label {
    margin: 0;
}

input[type="checkbox"] {
    appearance: none;
    -webkit-appearance: none;
    -moz-appearance: none;

    width: 1.35rem;
    height: 1.35rem;
    border: var(--border-width-md) solid var(--color-primary);
    border-radius: var(--radius-sm);
    cursor: pointer;
    position: relative;
    background: var(--color-bg-surface);
    margin: 0;
}

input[type="checkbox"]:checked::after {
    content: "";
    position: absolute;
    top: 0.2rem;
    left: 0.2rem;
    width: 0.6rem;
    height: 0.6rem;
    background: var(--color-primary);
}



input[type="radio"] {
    appearance: none;
    -webkit-appearance: none;
    -moz-appearance: none;
    width: 1.35rem;
    height: 1.35rem;
    border: var(--border-width-md) solid var(--color-primary);
    border-radius: var(--radius-full);
    position: relative;
    cursor: pointer;
    background: var(--color-bg-surface);
    margin: 0.1rem;
}

input[type="radio"]:checked::after {
    content: "";
    position: absolute;
    top: 0.2rem;
    left: 0.2rem;
    width: 0.6rem;
    height: 0.6rem;
    border-radius: var(--radius-full);
    background: var(--color-primary);
}


.question-image-input {
    font-size: 1.1rem;
}

.question-image-input {
    display: none;
}

.file-upload {
    margin: 1rem 0 1rem 0!important;
}

.file-upload  .nav-link2{
    font-size: 1.15rem;
    padding: 0.35rem 0.7rem;
}

.input-error { border-color: var(--color-danger) !important; }
.error-msg { color: var(--color-danger); font-size: 0.85rem; margin-top: 5px; }

@media (max-width: 1322px) {
    .builder-container {
        grid-template-columns: 16rem 1fr 16rem;
        grid-template-areas: "tools canvas settings";
    }
    .setting-group input, .setting-group select {
        font-size: 1rem;
    }
    .setting-group {
        font-size: 1rem;
    }
    .sidebar-right .nav-link1{
        font-size: 1.2rem;
    }

}

@media (max-width: 1054px) {
    .builder-container {
        grid-template-columns: 16rem 1fr;
        grid-template-areas:
            "tools    canvas"
            "settings canvas";
        grid-template-rows: auto 1fr;
    }

    .sidebar-left {
        margin-bottom: 0;
        border-bottom-left-radius: 0;
        border-bottom-right-radius: 0;
        border-bottom: none;
    }

    .sidebar-right {
        border-top-left-radius: 0;
        border-top-right-radius: 0;
        padding: 1rem 1rem 0 1rem;
    }
    .sidebar-left h3 {
        margin-bottom: 0.6rem;
    }
    .setting-group {
        margin-bottom: 0.7rem;
    }
    .sidebar-left p{
        margin: 0.6rem 0;
    }
    .sidebar-left {
        padding: 0 1rem;
    }
}

@media (max-width: 800px) {
    .builder-container {
        grid-template-columns: 1fr;
        grid-template-rows: auto auto auto;
        grid-template-areas:
            "tools"
            "canvas"
            "settings";
        height: auto;
    }
    .sidebar-right {
        padding: 1rem
    }
    .file-upload {
        flex-wrap: wrap;
    }

    .file-upload .nav-link2{
        width: 100%;
        box-sizing: border-box;
        display: block;
        text-align: center;
        margin-top: 0.5rem;
    }
    .question-content .nav-link2{
        width: 100%;
        box-sizing: border-box;
    }
    .options-container .nav-link2{
        max-width: 2.4rem;
    }
    .sidebar-right .nav-link1{
        margin-top: 1rem;
    }
}









.stats-container {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 1rem;
}

.profile-wrapper .profile-stat-card {
    display: flex;
    background: var(--color-bg-surface);
    padding: 1rem;
    border-radius: var(--radius-lg);
    gap: 1.2rem;
    align-items: center;
}

.profile-wrapper h2 {
    font-size: 2.4rem;
    margin: 0 0 1rem 0;
}

.profile-stat-card  p {
    font-size: 1.2rem;
    margin: 0;
}


.stats-container .profile-stat-card {
    text-align: center;
    display: block;
}


.profile-stat-card .stat-number {
    font-size: 2.4rem;
    font-weight: bold;
    color: var(--color-primary);
    margin: 0;
}

.profile-stat-card img{
    width: 7rem;
    height: 7rem;
    border-radius: var(--radius-full);
    object-fit: cover;
}

@media (max-width: 679px) {

    .profile-wrapper h2{
        font-size: 2rem;
    }

    .stats-container {
        grid-template-columns: 1fr;
    }

    .profile-stat-card img{
        width: 6rem;
        height: 6rem;
    }
}

@media (max-width: 545px) {
    .profile-wrapper h2{
        font-size: 1.6rem;
    }

    .profile-stat-card img{
        width: 4.5rem;
        height: 4.5rem;
    }

    .profile-stat-card p{
        font-size: 1.1rem;
    }
}

@media (max-width: 450px) {
    .profile-stat-card .stat-number {
        font-size: 2rem;
    }
}




.question-container {
    max-width: 54rem;
    margin: auto;
    padding: 20px;
    line-height: 1.4;

}

.question-card {
    background: var(--color-bg-surface);
    border-radius: var(--radius-lg);
    padding: 1rem;
    margin-bottom: 1.2rem;
    font-size: 1.2rem;

}

.question-container .nav-link2 {
    margin-bottom: 1.2rem;
    display: inline-block;
    text-align: center;
}

.question-card h1 {
    margin: 0 0 1rem 0;
    text-align: center;
    font-size: 2rem;
}

.question-card p {
    margin: 1rem 0 0 0;
}

.question-container .nav-link2 {
    margin-right: 1rem;
}

.question-card h3 {
    margin: 0 0 1.2rem 0;
}
.question-card .answer-text {
    margin: 1.5rem 0;
}

.question-card .answer-text:first-child {
    margin-top: 0;
}
.question-card .answer-text:last-child {
    margin-bottom: 0;
}

.answer-card {
    border-radius: var(--radius-lg);
    border: var(--border-width-md) solid var(--color-primary);
    padding: 1rem;
    margin-bottom: 1rem;
}

.answer-card:last-child {
    margin-bottom: 0;
}

.answer-card ul {
    list-style: none;
}


.option-item {
    margin-bottom: 0.5rem;
}

.option-item label {
    cursor: pointer;
    display: flex;
    gap: 0.7rem;
    align-items: center;
}

.form-control {
    font-size: 1.2rem;
    width: 100%;
    padding: 0.5rem;
    border: var(--border-width-sm) solid var(--color-text);
    border-radius: var(--radius-md);
    box-sizing: border-box;
    font-family: var(--font-family);
    letter-spacing: normal;
    word-spacing: normal;
    line-height: 1.4;
    resize: vertical;
    transition: var(--transition);
}

.form-control:focus {
    border-color: var(--color-primary);
    outline: none;
}

.question-image-wrapper {
    width: 100%;
    margin-bottom: 1rem;
    text-align: center;
}

.question-image {
    max-width: 100%;
    height: 100%;
    object-fit: contain;
    border-radius: var(--radius-lg);
    box-sizing: border-box;
    max-height: 40rem;
}

.question-number-prefix {
    color: var(--color-primary);
    font-weight: bold;

}





.main-container{
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin: 0 0 2rem 0;
    gap: 1rem;
}

.main-container:nth-child(3){
    flex-wrap: wrap;
    display: flex;
    gap: 0;
    text-align: center;
}
.main-container h1{
    width: 40rem;
    margin: 0 auto;
    font-size: 2rem;

}

.main-container .question-card{
    max-width: 24.5rem;
    margin: auto;

}

.main-container p{
    margin: auto auto 1rem auto;
    font-size: 1.6rem;
}
.main-container .nav-link1, .main-container .nav-link2{
    margin: 0;
    display: block;
    font-size: 1.4rem;
    text-align: center;
}

@media (max-width: 700px) {
    .question-container .nav-link2 {
        width: 100%;
        box-sizing: border-box;
        font-size: 1.1rem;
    }

    .question-container .nav-link1 {
        width: 100%;
        box-sizing: border-box;
        font-size: 1.1rem;
        display: block;
        text-align: center;
    }
    .main-container {
        flex-wrap: wrap;
    }
    .main-container svg{
        margin: auto;
    }
    .main-container h1{

        font-size: 1.6rem;
        text-align: center;
        width: 100%;
    }
    .main-container p{
        font-size: 1.4rem;
    }
    .main-container .question-card{
        width: 100%;
        max-width: 100%;
    }

}


@media (max-width: 562px) {
    .main-container h1{
        margin: 0 auto;
        font-size: 1.5rem;
    }
    .main-container p{
        font-size: 1.3rem;
    }
    .main-container svg{
        width: 140px;
    }
}


.question-container .top-users-card{
    border-radius: var(--radius-lg);
    border: none;
}

.question-container .user-info a span {
    width: auto;
    overflow: visible;

}

.profile-container {
    max-width: 54rem;
    margin: auto;
    padding: 20px;
    line-height: 1.4;
    font-size: 1.3rem;
}

.profile-container h1{
    margin: 0 0 1rem 0;
}

.profile-container .nav-link1{
    margin-bottom: 1rem;
    display: inline-block;
}

.cabinet {
    display: flex;
    gap: 1rem;
    justify-content: center;
    margin-top: 1rem;
}
.cabinet-card {
    align-items: center;
    display: flex;
    flex-wrap: wrap;
    gap: 1rem;
}

.cabinet img{
    width: 7rem;
    height: 7rem;
    border-radius: var(--radius-full);
    object-fit: cover;
}
.cabinet-card label{
    line-height: 1.2;
    margin: 0;
}
.cabinet-card .nav-link1, .cabinet-card .nav-link2{
    margin: 0 !important;
}
.cabinet-field {
    display: flex;
    gap: 1rem;
    margin-top: 1rem;
    align-items: center;
    font-size: 1.3rem;
}
.question-card .nav-link1{
    margin: 1rem 0 0 0;
}
.question-card .nav-link2{
    margin: 1rem 0 0 0;
}

.cabinet-field input{
    padding: 0.5rem;
    margin-bottom: 0;
    border: var(--border-width-sm) solid var(--color-text);
    border-radius: var(--radius-md);
    box-sizing: border-box;
    font-size: 1.1rem;
    transition: var(--transition);
}

.cabinet-field input:focus {
    outline: none;
    border: var(--border-width-sm) solid var(--color-primary);
}

@media (max-width: 600px) {
    .cabinet img{
        width: 6rem;
        height: 6rem;
    }
    .question-card .nav-link1, .question-card  .nav-link2{
        font-size: 1.1rem;
        width: 100%;
        box-sizing: border-box;
        text-align: center;
    }
    .cabinet-field input{
        width: 100%;
    }
    .cabinet-field {
        font-size: 1.1rem;
        display: flex;
        flex-wrap: wrap;
    }
    .profile-container .nav-link1{
        width: 100%;
        box-sizing: border-box;
        text-align: center;
        font-size: 1.1rem;
    }
}





.results-container {
    max-width: 64rem;
    margin: auto;
    padding: 20px;
    line-height: 1.4;
    font-size: 1.3rem;
}

.results-container .nav-link2 {
    display: inline-block;
}

.text-answers-list, .file-answers-list {
    max-height: 18rem;
    overflow-y: auto;
    border: var(--border-width-sm) solid var(--color-text);
    border-radius: var(--radius-md);
    background: var(--color-bg-subtle);
    padding: 10px;
}

.text-answer-item {
    padding: 0.5rem;
    border-bottom: var(--border-width-hairline) solid var(--color-text);
    margin-bottom: 0.5rem;
    font-size: 1.1rem;
}

.file-answer-item {
    padding: 0.5rem;
    border: var(--border-width-hairline) solid var(--color-text);
    border-radius: var(--radius-md);
    margin-bottom: 0.5rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.file-link {
    color: var(--color-primary);
    cursor: pointer;
    font-weight: bold;
    flex-grow: 1;
}


.answer-date {
    font-size: 0.9rem;
    color: var(--color-muted-soft);
    margin-top: 0.8rem;
    text-align: right;
}

.no-answers {
    text-align: center;
    padding: 1rem;
}


.chart-select {
    padding: 0.5rem;
    font-size: 1rem;
    border-radius: var(--radius-md);
    border: var(--border-width-sm) solid var(--color-text);
    min-width: 9rem;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 1rem;
    margin: 1rem 0;
    width: 100%;
    box-sizing: border-box;
}
.stat-card {
    background: var(--color-bg-surface);
    padding: 1rem;
    border-radius: var(--radius-lg);
    text-align: center;
    box-sizing: border-box;
    width: 100%;
}

.stat-card:first-child {
    text-align: start;
}
.stat-card h3 {
    font-size: 2.5rem;
    color: var(--color-primary);
    margin: 0;
    text-align: center;
}

.stat-card h2 {
    text-align: center;
    margin: 1rem 0 0 0;
}
.stat-card p {
    margin: 0.8rem 0 0 0;
    text-align: center;
}

.stat-card .nav-link2, .stat-card .nav-link1 {
    display: inline-block;
    line-height: 1.2;
}


.results-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(30rem, 1fr));
    gap: 1rem;
    margin-bottom: 1rem;
}
.chart-card {
    background: var(--color-bg-surface);
    border-radius: var(--radius-lg);
    padding: 1rem;
}

.chart-card h4{
    margin: 0;
}
.chart-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
    border-bottom: var(--border-width-hairline) solid var(--color-border-chart);
    padding-bottom: 10px;
    flex-wrap: wrap;
    gap: 1rem;
}

.stats-grid .stat-card canvas {
    width: 100% !important;
    height: 18rem !important;
    max-width: 100%;
    box-sizing: border-box;
}
.stat-card-wide {
    grid-column: span 3;
}

.stat-card-pub {
    background: var(--color-bg-surface);
    padding: 1rem;
    border-radius: var(--radius-lg);
    text-align: center;
    box-sizing: border-box;
    width: 100%;
    margin: 1rem 0;
}

.export-card{
    background: var(--color-bg-surface);
    padding: 1rem;
    border-radius: var(--radius-lg);
    box-sizing: border-box;
    width: 100%;
    display: flex;
    flex-wrap: wrap;
    gap: 1rem;
    align-items: center;
    justify-content: center;
}

.export-card div{
    display: flex;
    gap: 1rem;
}


@media (max-width: 768px) {
    .stats-grid {
        grid-template-columns: 1fr;
    }

    .stat-card-wide {
        grid-column: span 1;
    }
    .export-card div .nav-link1, .export-card div .nav-link2{
        font-size: 1.1rem;
    }
    .results-container {
        font-size: 1.1rem;
    }
    .chart-header {
        display: flex;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 1rem;
    }
    .results-grid {
        grid-template-columns: repeat(auto-fill, minmax(20rem, 1fr));
    }
    .stat-card .nav-link2 {
        width: 100%;
        box-sizing: border-box;
        text-align: center;
        font-size: 1.1rem;
    }
}

.error-page {
    min-width: 0;
    flex: 1;
    box-sizing: border-box;
    align-items: center;
    display: flex;
    justify-content: center;
}

.error-container {
    background-color: var(--color-bg-surface);
    border-radius: var(--radius-lg);
    padding: 1rem;
    max-width: 30rem;
    text-align: center;
}

.error-container .nav-link1 {
    display: inline-block;
    width: 100%;
    box-sizing: border-box;
}

.error-container h1 {
    margin-top: 0;
}

.error-container p {
    font-size: 1.3rem;
}

@media (max-width: 768px) {
    .error-container .nav-link1 {
        font-size: 1.1rem;
    }
    .error-container p {
        font-size: 1.1rem;
    }
}

@media (max-width: 526px) {
    .question-type-label {
        position: absolute;
        top: 0.4rem;
        width: 5rem;

    }
    .question-content {
        margin-top: 4.6rem;
    }
    .question-number {
        top: 3.8rem;
    }
    .question-handle {
        height: 3.2rem;
        align-items: center;
    }
}

.admin-container {
    padding: 1rem;
    max-width: 60rem;
    margin: 0 auto;
}
.admin-container h1{
    margin-top: 0;
    font-size: 1.7rem;
}
.admin-nav {
    display: flex;
    margin-bottom: 1rem;
}
.admin-nav a {
    padding: 0.4rem 1.5rem;
    text-decoration: none;
    font-size: 1.1rem;
}
.admin-nav a.active {
    background-color: var(--color-primary);
    color: var(--color-text-inverse);
    border-radius: var(--radius-lg);
}
.admin-table {
    width: 100%;
    margin-top: 1rem;
    border: var(--border-width-md) solid var(--color-primary);
    border-radius: var(--radius-lg);
    padding: 0.3rem;
    border-collapse: separate;
    border-spacing: 0;
    font-size: 0.9rem;
    overflow-x: scroll;
}
.admin-table th, .admin-table td {
    padding: 0.75rem;
    border: none;
    outline: none;
    border-bottom: var(--border-width-sm) solid var(--color-text);
    text-align: left;
}

.admin-table th {
    background-color: var(--color-bg-surface);
}
.admin-input {
    padding: 0.4rem 0.6rem;
    border: var(--border-width-md) solid var(--color-bg-surface);
    border-radius: var(--radius-lg);
    font-size: 0.9rem;
    transition: var(--transition);
    text-decoration: none;
    flex: 1;
}
.admin-input:focus {
    outline: none;
    border: var(--border-width-md) solid var(--color-primary);
}
.admin-container form{
    gap: 1rem;
    display: flex;
}
.admin-table .nav-link1, .admin-table .nav-link2 {
    width: 100%;
    box-sizing: border-box;
    display: flex;
    justify-content: center;
    margin: 0.2rem 0;
}
.admin-container .nav-link1, .admin-container .nav-link2 {
    font-size: 1rem;
    text-align: center;
    padding: 0.4rem 0.8rem;
}
@media (max-width: 600px) {
    .admin-table {
        font-size: 0.7rem;
    }
    .admin-table th, .admin-table td {
        padding: 0.4rem;
    }
}







/* ==========================================
   ИИ-АНАЛИТИКА И ОТЧЕТ (ИСПРАВЛЕННЫЕ СТИЛИ)
   ========================================== */

.ai-report-card {
    background: var(--color-bg-surface, #ffffff);
    border-radius: var(--radius-lg, 12px);
    padding: 1.75rem;
    margin: 1.5rem 0;
    border: var(--border-width-md, 2px) solid var(--color-primary, #966EBD);
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
    text-align: left !important; /* Отменяем центрирование родителя */
}

.ai-spinner {
    display: inline-block;
    width: 1.2rem;
    height: 1.2rem;
    border: 3px solid var(--color-status-bg, #f0eaf7);
    border-top-color: var(--color-primary, #966EBD);
    border-radius: 50%;
    animation: spin 0.8s linear infinite;
    vertical-align: middle;
    margin-right: 0.5rem;
}

@keyframes spin {
    to { transform: rotate(360deg); }
}

/* Главный контейнер HTML-отчета */
.report-content {
    text-align: left !important;
    line-height: 1.65;
    font-size: 1rem;
    color: var(--color-text, #2d3748);
    word-break: break-word;
    /* ВАЖНО: white-space: pre-wrap УБРАН, так как он ломал HTML-верстку */
}

/* Заголовки отчета */
.report-content h1,
.report-content h2,
.report-content h3,
.report-content h4 {
    text-align: left !important;
    color: var(--color-text-header, #1a202c);
    font-weight: 700;
    margin-top: 1.5rem;
    margin-bottom: 0.75rem;
    line-height: 1.3;
}

.report-content h1 { font-size: 1.4rem; border-bottom: 2px solid #edf2f7; padding-bottom: 0.4rem; }
.report-content h2 { font-size: 1.25rem; border-bottom: 1px solid #edf2f7; padding-bottom: 0.3rem; }
.report-content h3 { font-size: 1.1rem; }
.report-content h4 { font-size: 1rem; }

/* Параграфы и выделения */
.report-content p {
    text-align: left !important;
    margin-top: 0;
    margin-bottom: 0.9rem;
}

.report-content strong {
    color: #1a202c;
    font-weight: 600;
}

/* Списки (полное исправление съехавших точек) */
.report-content ul,
.report-content ol {
    text-align: left !important;
    margin: 0.5rem 0 1.2rem 0 !important;
    padding-left: 1.5rem !important;
    list-style-position: outside !important;
}

.report-content ul {
    list-style-type: disc !important;
}

.report-content ol {
    list-style-type: decimal !important;
}

.report-content ul ul {
    list-style-type: circle !important;
    margin: 0.3rem 0 0.3rem 0 !important;
}

.report-content li {
    text-align: left !important;
    margin-bottom: 0.4rem;
    line-height: 1.5;
}

/* Таблицы */
.report-content table {
    width: 100%;
    border-collapse: collapse;
    margin: 1.25rem 0;
    font-size: 0.95rem;
    background: #ffffff;
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 1px 3px rgba(0,0,0,0.05);
}

.report-content th,
.report-content td {
    border: 1px solid #e2e8f0;
    padding: 10px 14px;
    text-align: left !important;
}

.report-content th {
    background-color: #f8fafc;
    font-weight: 600;
    color: #334155;
}

/* Цитаты и заметки */
.report-content blockquote {
    margin: 1rem 0;
    padding: 0.75rem 1.25rem;
    background-color: #f7f4fa;
    border-left: 4px solid var(--color-primary, #966EBD);
    border-radius: 0 8px 8px 0;
    color: #4a5568;
}

.report-content blockquote p {
    margin: 0;
}

/* Линия-разделитель */
.report-content hr {
    border: 0;
    border-top: 2px solid var(--color-primary, #966EBD);
    opacity: 0.25;
    margin: 1.5rem 0;
}
```
````

## File: phpunit.xml
````xml
<?xml version="1.0" encoding="UTF-8"?>
<phpunit xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
         xsi:noNamespaceSchemaLocation="vendor/phpunit/phpunit/phpunit.xsd"
         bootstrap="vendor/autoload.php"
         colors="true"
>
    <testsuites>
        <testsuite name="Unit">
            <directory>tests/Unit</directory>
        </testsuite>
        <testsuite name="Feature">
            <directory>tests/Feature</directory>
        </testsuite>
    </testsuites>
    <source>
        <include>
            <directory>app</directory>
        </include>
    </source>
    <php>
        <env name="APP_ENV" value="testing"/>
        <env name="APP_MAINTENANCE_DRIVER" value="file"/>
        <env name="BCRYPT_ROUNDS" value="4"/>
        <env name="BROADCAST_CONNECTION" value="null"/>
        <env name="CACHE_STORE" value="array"/>
        <env name="DB_CONNECTION" value="sqlite"/>
        <env name="DB_DATABASE" value=":memory:"/>
        <env name="MAIL_MAILER" value="array"/>
        <env name="QUEUE_CONNECTION" value="sync"/>
        <env name="SESSION_DRIVER" value="array"/>
        <env name="PULSE_ENABLED" value="false"/>
        <env name="TELESCOPE_ENABLED" value="false"/>
        <env name="NIGHTWATCH_ENABLED" value="false"/>
    </php>
</phpunit>
````

## File: postcss.config.js
````javascript
export default {
    plugins: {
        tailwindcss: {},
        autoprefixer: {},
    },
};
````

## File: README.md
````markdown
<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
````

## File: tailwind.config.js
````javascript
import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
        },
    },

    plugins: [forms],
};
````

## File: vite.config.js
````javascript
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
    ],
});
````

## File: app/Exports/SurveyRawSheet.php
````php
<?php

namespace App\Exports;

use App\Models\QuestionAnswer;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

// ДОБАВЛЯЕМ эти два интерфейса:
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Maatwebsite\Excel\Concerns\WithTitle;

class SurveyRawSheet implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles
{
    protected $surveyId;

    public function __construct($surveyId)
    {
        $this->surveyId = $surveyId;
    }

    public function collection()
    {
        // Берем все ответы для конкретного опроса
        return QuestionAnswer::query()
            ->with(['question', 'surveyEntry.user'])
            ->whereHas('question', function ($q) {
                $q->where('survey_id', $this->surveyId);
            })
            ->get();
    }

    public function headings(): array
    {
        return [
            'Дата',
            'Пользователь',
            'Вопрос',
            'Ответ',
        ];
    }


    public function title(): string
    {
        return 'Подробная информация об ответах'; // <-- ПЕРЕВОД
    }
    public function map($answer): array
    {
        $question = $answer->question;
        $answerValue = $answer->value;

        // Если это вопрос с вариантами выбора
        if (in_array($question->type, ['single_choice', 'multiple_choice', 'dropdown'])) {
            // Ищем опцию, ID которой совпадает с value ответа
            $option = $question->options->firstWhere('id', (int) $answerValue);

            // Если опция найдена, используем ее текст
            if ($option) {
                $answerValue = $option->option_text;
            }
        }

        // Если это файл, добавляем предупреждение
        if ($question->type === 'file_upload') {
            $answerValue = 'Файл: ' . $answerValue;
        }

        return [
            $answer->created_at->format('d.m.Y H:i'),
            $answer->surveyEntry->user ? $answer->surveyEntry->user->name : 'Гость',
            $question->title,
            $answerValue, // <-- ИСПОЛЬЗУЕМ ПРЕОБРАЗОВАННОЕ ЗНАЧЕНИЕ
        ];
    }

    public function styles(Worksheet $sheet)
    {
        // Применяем жирный шрифт к первой строке (заголовкам)
        $styles = [
            1 => ['font' => ['bold' => true]],
        ];

        // ИСПРАВЛЕНИЕ 1.2: Выравнивание всех столбцов по левому краю (кроме первой строки)
        $sheet->getStyle('A2:D' . $sheet->getHighestRow())
            ->getAlignment()
            ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT);

        return $styles;
    }
}
````

## File: app/Http/Controllers/SurveyAiReportController.php
````php
<?php

namespace App\Http\Controllers;

use App\Models\Survey;
use App\Jobs\GenerateSurveyAiReportJob;
use Illuminate\Http\JsonResponse;

class SurveyAiReportController extends Controller
{
    /**
     * Запуск джобы сгенерировать отчет
     */
    public function generate(Survey $survey): JsonResponse
    {
        // Проверка прав (например, только автор или админ)
        // $this->authorize('update', $survey);

        if ($survey->isReportPending()) {
            return response()->json([
                'status' => 'pending',
                'message' => 'Отчет уже находится в процессе генерации.'
            ]);
        }

        // Ставим джобу в очередь
        GenerateSurveyAiReportJob::dispatch($survey);

        return response()->json([
            'status' => 'pending',
            'message' => 'Запрос принят. Отчет генерируется...'
        ]);
    }

    /**
     * Проверка статуса (Polling)
     */
    public function status(Survey $survey): JsonResponse
    {
        return response()->json([
            'status' => $survey->ai_report_status ?? 'idle',
            'report' => $survey->ai_report,
            'error'  => $survey->ai_report_error,
        ]);
    }
}
````

## File: app/Http/Requests/ProfileUpdateRequest.php
````php
<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
            'avatar' => ['nullable', 'image', 'max:2048'],
            'remove_avatar' => ['nullable', 'boolean'],
        ];
    }
}
````

## File: app/Models/Question.php
````php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Question extends Model
{
    protected $guarded = [];

    public function options()
    {
        return $this->hasMany(QuestionOption::class);
    }
    public function answers()
    {
        return $this->hasMany(QuestionAnswer::class);
    }
    public function survey()
    {
        return $this->belongsTo(Survey::class);
    }
}
````

## File: app/Models/QuestionAnswer.php
````php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class QuestionAnswer extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $fillable = [
        'survey_entry_id',
        'question_id',
        'value',
    ];

    public function setValueAttribute($value)
    {
        if ($value === null) {
            $this->attributes['value'] = null;
            return;
        }

        $this->attributes['value'] = Crypt::encryptString($value);
    }

    public function getValueAttribute($value)
    {
        if ($value === null) {
            return null;
        }

        try {
            return Crypt::decryptString($value);
        } catch (\Exception $e) {
            return $value;
        }
    }

    // --- СВЯЗИ ---

    public function question()
    {
        return $this->belongsTo(Question::class);
    }

    public function surveyEntry()
    {
        return $this->belongsTo(SurveyEntry::class, 'survey_entry_id');
    }


    public function entry()
    {
        return $this->belongsTo(SurveyEntry::class, 'survey_entry_id');
    }
}
````

## File: app/Models/SurveyEntry.php
````php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SurveyEntry extends Model
{
    protected $guarded = [];

    public function answers()
    {
        return $this->hasMany(QuestionAnswer::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function survey()
    {
        return $this->belongsTo(Survey::class);
    }
}
````

## File: app/Providers/AppServiceProvider.php
````php
<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (config('app.env') === 'production') {
            URL::forceScheme('https');
        }
    }
}
````

## File: bootstrap/app.php
````php
<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\CheckIfBanned;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {

        $middleware->web(append: [
            CheckIfBanned::class,
        ]);

    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
````

## File: config/filesystems.php
````php
<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default filesystem disk that should be used
    | by the framework. The "local" disk, as well as a variety of cloud
    | based disks are available to your application for file storage.
    |
    */

    'default' => env('FILESYSTEM_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    |
    | Below you may configure as many filesystem disks as necessary, and you
    | may even configure multiple disks for the same driver. Examples for
    | most supported storage drivers are configured here for reference.
    |
    | Supported drivers: "local", "ftp", "sftp", "s3"
    |
    */

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => true,
            'throw' => false,
            'report' => false,
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => env('APP_URL').'/storage',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => false,
            'report' => false,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    |
    | Here you may configure the symbolic links that will be created when the
    | `storage:link` Artisan command is executed. The array keys should be
    | the locations of the links and the values should be their targets.
    |
    */

    'links' => [
        public_path('storage') => storage_path('app/public'),
        base_path('public_html') => base_path('public'),
    ],

];
````

## File: config/services.php
````php
<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],
    'openrouter' => [
        'api_key' => env('OPENROUTER_API_KEY'),
        'model'   => env('OPENROUTER_MODEL', 'deepseek/deepseek/deepseek-v4-flash-0731'),
        'url'     => 'https://openrouter.ai/api/v1/chat/completions',
    ],

];
````

## File: resources/views/admin/layout.blade.php
````php
<x-app-layout>
    <div class="admin-container">

        {{ $slot }}
    </div>
</x-app-layout>
````

## File: resources/views/errors/404.blade.php
````php
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 - Доступ запрещен</title>
    @vite(['resources/js/app.js'])
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
</head>

<body>

<div class="wrapper">

    @include('layouts.navigation')
    <div class="error-page">
        <div class="error-container" data-aos="zoom-in">
            <h1>404</h1>
            <h3>Не найдено</h3>


            <a href="{{ url('/') }}" class="nav-link1">Вернуться на главную</a>
        </div>
    </div>
    @include('layouts.footer')
</div>

</body>
</html>
<script>
    AOS.init({
        offset: 30,
        delay: 0,
        duration: 350,
        once: true,
        anchorPlacement: 'top-bottom',
    });
</script>
````

## File: resources/views/surveys/export_pdf.blade.php
````php
<!DOCTYPE html>
<html>
<head>
    <title>Сводный Отчет по Опросу: {{ $survey->title }}</title>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <style>
        @font-face {
            font-family: 'DejaVu Sans';
            src: url('{{ storage_path('fonts/DejaVuSans.ttf') }}') format('truetype');
            font-weight: normal;
            font-style: normal;
        }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 14px; }
        h1 { text-align: center; color: #000; }
        .question-block { margin-bottom: 25px; padding: 15px; border-radius: 5px; background-color: #ffffff; page-break-inside: avoid; }
        .question-title { font-size: 1.2em; color: #966EBD; margin-bottom: 10px; font-weight: bold}
        .summary-row { display: flex; justify-content: space-between; padding: 5px 0; border-bottom: 1px dotted #ccc; }
        .answer-label { width: 70%; }
        .answer-count { width: 15%; text-align: right; font-weight: bold; color: #000; }
        .answer-percent { width: 15%; text-align: right; font-weight: bold; color: #000; }
    </style>
</head>
<body>
<h1>Сводный Отчет</h1>
<h2>{{ $survey->title }}</h2>
<p>Дата отчета: {{ \Carbon\Carbon::now('Asia/Yekaterinburg')->format('d.m.Y H:i') }}</p>

<hr>

@php
    $currentQuestionTitle = null;
@endphp

@foreach($summaryData as $row)
    @if($row['Вариант'] === null && $row['Вопрос'])
        @if($currentQuestionTitle !== null)
            </div> @endif
<div class="question-block">
    <div class="question-title">
        {{ $row['Вопрос'] }}
        @php
            $totalAnswers = $row['Общий_Ответов'];
        @endphp
        @if($totalAnswers !== null)
            <span style="font-size: 0.9em; color: #000; font-style: normal; margin-left: 10px;">
                        (Всего голосов: {{ $totalAnswers }})
                     </span>
        @endif
    </div>
    @php
        $currentQuestionTitle = $row['Вопрос'];
    @endphp
    @elseif($currentQuestionTitle !== null)
        <div class="summary-row">
            <span class="answer-label">{{ $row['Вариант'] }}</span>
            <span class="answer-count">{{ $row['Количество'] }}</span>
            <span class="answer-percent">{{ $row['Процент'] }}</span>
        </div>
    @endif
    @endforeach


</body>
</html>
````

## File: resources/views/vendor/pagination/custom.blade.php
````php
@if ($paginator->hasPages())
    <nav class="pagination">
        <ul class="pagination-list">

            @if ($paginator->onFirstPage())
                <li class="disabled">«</li>
            @else
                <li>
                    <a href="{{ $paginator->previousPageUrl() }}">«</a>
                </li>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li class="dots">{{ $element }}</li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <li class="active">{{ $page }}</li>
                        @else
                            <li>
                                <a href="{{ $url }}">{{ $page }}</a>
                            </li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <li>
                    <a href="{{ $paginator->nextPageUrl() }}">»</a>
                </li>
            @else
                <li class="disabled">»</li>
            @endif

        </ul>
    </nav>
@endif
````

## File: package.json
````json
{
    "$schema": "https://www.schemastore.org/package.json",
    "private": true,
    "type": "module",
    "scripts": {
        "build": "vite build",
        "dev": "vite"
    },
    "devDependencies": {
        "@tailwindcss/forms": "^0.5.2",
        "@tailwindcss/vite": "^4.0.0",
        "alpinejs": "^3.4.2",
        "autoprefixer": "^10.4.2",
        "axios": "^1.11.0",
        "concurrently": "^9.0.1",
        "laravel-vite-plugin": "^2.0.0",
        "postcss": "^8.4.31",
        "tailwindcss": "^3.1.0",
        "vite": "^7.0.7"
    },
    "dependencies": {
        "chart.js": "^4.5.1",
        "chartjs-plugin-datalabels": "^2.2.0",
        "sortablejs": "^1.15.6"
    }
}
````

## File: start.sh
````bash
#!/bin/sh

# 1. Очищаем кэш конфигурации
php artisan config:clear

php artisan storage:link --force

# 2. Полностью сбрасываем БД, пересоздаем таблицы и накатываем сиды заново
php artisan migrate:fresh --force --seed

# 3. Запускаем обработчик очередей в фоновом режиме (&)
php artisan queue:work --tries=3 --timeout=300 &

# 4. Запускаем основной веб-сервер (он остается в фокусе, чтобы контейнер не выключился)
php artisan serve --host=0.0.0.0 --port=10000
````

## File: app/Models/Survey.php
````php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Survey extends Model
{
    protected $guarded = [];

    protected $casts = [
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'is_infinite' => 'boolean',
        'is_blocked' => 'boolean',
    ];

    public function questions()
    {
        return $this->hasMany(Question::class)->orderBy('order');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function entries()
    {
        return $this->hasMany(SurveyEntry::class);
    }

    // Вспомогательные методы статусов
    public function isReportPending(): bool
    {
        return $this->ai_report_status === 'pending';
    }

    public function isReportCompleted(): bool
    {
        return $this->ai_report_status === 'completed';
    }

    public function isReportFailed(): bool
    {
        return $this->ai_report_status === 'failed';
    }
}
````

## File: database/seeders/DatabaseSeeder.php
````php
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
        $admin = User::firstOrCreate(
            ['email' => 'admin@admin.com'],
            [
                'name' => 'ADMIN😎😎😎',
                'password' => Hash::make('123456789'),
                'is_admin' => true,
                'avatar_path' => 'avatars/admin.png',
            ]
        );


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
````

## File: resources/views/auth/register.blade.php
````php
<x-app-layout>
    <div class="form-container2" data-aos="zoom-in">

        <h2 style="text-align: center; margin-bottom: 20px;">Регистрация</h2>

        <form method="POST" action="{{ route('register') }}" novalidate>
            @csrf

            <div>
                <label for="name">Имя</label>
                <input id="name"
                       type="text"
                       name="name"
                       value="{{ old('name') }}"
                       required
                       autofocus
                       autocomplete="name"
                       class="@error('name') input-error @enderror">

                @error('name')
                <div class="error-message">{{ $message }}</div>
                @enderror
            </div>

            <div>
                <label for="email">Email</label>
                <input id="email"
                       type="email"
                       name="email"
                       value="{{ old('email') }}"
                       required
                       autocomplete="username"
                       class="@error('email') input-error @enderror">

                @error('email')
                <div class="error-message">{{ $message }}</div>
                @enderror
            </div>

            <div>
                <label for="password">Пароль</label>
                <input id="password"
                       type="password"
                       name="password"
                       required
                       autocomplete="new-password"
                       class="@error('password') input-error @enderror">

                @error('password')
                <div class="error-message">{{ $message }}</div>
                @enderror
            </div>

            <div>
                <label for="password_confirmation">Повторите пароль</label>
                <input id="password_confirmation"
                       type="password"
                       name="password_confirmation"
                       required
                       autocomplete="new-password"
                       class="@error('password_confirmation') input-error @enderror">

                @error('password_confirmation')
                <div class="error-message">{{ $message }}</div>
                @enderror
            </div>

            <div>
                <a href="{{ route('login') }}">
                    Уже есть аккаунт?
                </a>

                <button type="submit" class="btn-primary">Зарегистрироваться</button>
            </div>
        </form>
    </div>
</x-app-layout>
````

## File: resources/views/layouts/navigation.blade.php
````php
<header class="glass-navbar">
    <a href="{{ route('main_page') }}" class="nav-brand">
        <svg width="38" height="38" viewBox="0 0 65 61" fill="none" xmlns="http://www.w3.org/2000/svg">
            <circle cx="30.5" cy="30.5" r="25" stroke="#966EBD" stroke-width="11"/>
            <rect x="20.7466" y="19.1206" width="24.0901" height="11" transform="rotate(44.7671 20.7466 19.1206)" fill="#FFC26D"/>
            <rect x="30.0403" y="28.3389" width="38.507" height="11" transform="rotate(-45.2329 30.0403 28.3389)" fill="#FFC26D"/>
        </svg>
        <span>SurveyHub</span>
    </a>

    <nav class="nav-links">
        <a href="{{ route('main_page') }}" class="nav-item {{ request()->routeIs('main_page') ? 'active' : '' }}">
            Главная
        </a>
        <a href="{{ route('surveys.index') }}" class="nav-item {{ request()->routeIs('surveys.index') && !request()->has('my') ? 'active' : '' }}">
            Каталог опросов
        </a>
        @auth
            <a href="{{ route('surveys.index', ['my' => 1]) }}" class="nav-item {{ request()->routeIs('surveys.index') && request()->has('my') ? 'active' : '' }}">
                Мои опросы
            </a>
            <a href="{{ route('surveys.create') }}" class="nav-item {{ request()->routeIs('surveys.create') ? 'active' : '' }}">
                Конструктор
            </a>
            @if(Auth::user()->is_admin)
                <a href="{{ route('admin.surveys') }}" class="nav-item {{ request()->routeIs('admin.*') ? 'active' : '' }}">
                    Админ-панель
                </a>
            @endif
        @endauth
    </nav>

    <div class="nav-right">
        @auth
            @php
                $navAvatar = Auth::user()->avatar_path
                    ? asset('storage/' . Auth::user()->avatar_path)
                    : 'https://ui-avatars.com/api/?background=966EBD&color=fff&size=64&name=' . urlencode(Auth::user()->name);
            @endphp
            <a href="{{ route('user.profile', Auth::user()) }}" class="user-pill" title="Публичный профиль">
                <img src="{{ $navAvatar }}" alt="{{ Auth::user()->name }}">
                <span style="color: {{ Auth::user()->is_admin ? '#966EBD' : 'inherit' }};">
                    {{ Auth::user()->name }}
                </span>
            </a>
            <a href="{{ route('profile.edit') }}" class="nav-link2" style="padding: 8px 14px;" title="Настройки аккаунта">
                ⚙️
            </a>
            <form method="POST" action="{{ route('logout') }}" style="display:inline;">
                @csrf
                <button type="submit" class="nav-link2" style="padding: 8px 14px;">Выйти</button>
            </form>
        @else
            <a href="{{ route('login') }}" class="nav-link2">Войти</a>
            <a href="{{ route('register') }}" class="nav-link1">Регистрация</a>
        @endguest
    </div>
</header>
````

## File: Dockerfile
````dockerfile
FROM php:8.2-cli

# Установка системных зависимостей, библиотек для GD и драйверов БД
RUN apt-get update && apt-get install -y \
    git unzip libpq-dev libzip-dev \
    libpng-dev libjpeg62-turbo-dev libfreetype6-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo pdo_pgsql pdo_mysql zip gd

# Установка Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www

COPY . .

# Установка зависимостей Laravel
RUN composer install --no-dev --optimize-autoloader

# Делаем скрипт запуска исполняемым
RUN chmod +x start.sh

EXPOSE 10000

# Запускаем наш скрипт
CMD ["/bin/sh", "start.sh"]
````

## File: app/Models/User.php
````php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Auth;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'is_admin',
        'is_banned',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function surveys()
    {
        return $this->hasMany(Survey::class, 'user_id');
    }

    protected static function boot()
    {
        parent::boot();


        static::updated(function (User $user) {
            if ($user->isDirty('is_banned') && $user->is_banned === true) {
                if (Auth::check() && Auth::id() === $user->id) {
                    Auth::logout();
                    request()->session()->invalidate();
                    request()->session()->regenerateToken();
                }
            }
        });
    }

}
````

## File: resources/views/admin/users.blade.php
````php
<x-app-layout>
    <div class="admin-container">

        <div class="admin-header-bar">
            <div>
                <span class="badge" style="margin-bottom: 6px;">Администрирование</span>
                <h1>Управление пользователями</h1>
            </div>

            <div class="admin-nav">
                <a href="{{ route('admin.surveys') }}" class="{{ request()->routeIs('admin.surveys') ? 'active' : '' }}">
                    Опросы
                </a>
                <a href="{{ route('admin.users') }}" class="{{ request()->routeIs('admin.users') ? 'active' : '' }}">
                    Пользователи
                </a>
            </div>
        </div>

        @if (session('success'))
            <div class="survey-card" style="padding: 16px 22px; border-color: var(--brand-purple); background: rgba(150, 110, 189, 0.16); color: var(--brand-purple-deep); font-weight: 600;">
                {{ session('success') }}
            </div>
        @endif

        <form method="GET" action="{{ route('admin.users') }}" class="admin-search-form">
            <input type="text"
                   name="search"
                   placeholder="Поиск пользователя по имени..."
                   value="{{ request('search') }}"
                   class="admin-input">
            <button type="submit" class="nav-link1">Найти</button>
            @if(request('search'))
                <a href="{{ route('admin.users') }}" class="nav-link2">Сбросить</a>
            @endif
        </form>

        <div class="admin-table-wrapper">
            <table class="admin-table">
                <thead>
                <tr>
                    <th>Имя</th>
                    <th>Email</th>
                    <th>Создано опросов</th>
                    <th>Статус</th>
                    <th style="text-align: right;">Действия</th>
                </tr>
                </thead>
                <tbody>
                @forelse($users as $user)
                    <tr>
                        <td>
                            <a href="{{ route('user.profile', $user) }}"
                               style="font-weight: 700; color: {{ $user->is_admin ? '#966EBD' : 'var(--text-primary)' }};">
                                {{ $user->name }}
                            </a>
                        </td>
                        <td style="color: var(--text-secondary);">{{ $user->email }}</td>
                        <td>
                            <span class="badge badge-purple">{{ $user->surveys_count }}</span>
                        </td>
                        <td>
                            @if($user->is_banned)
                                <span class="badge-blocked">Забанен</span>
                            @else
                                <span class="badge-success">Активен</span>
                            @endif
                        </td>
                        <td>
                            <div class="admin-actions-cell">
                                <a href="{{ route('user.profile', $user) }}" class="nav-link2">
                                    Профиль
                                </a>
                                <form action="{{ route('admin.user.toggle_ban', $user) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="{{ $user->is_banned ? 'nav-link2' : 'btn-danger-glass' }}">
                                        {{ $user->is_banned ? 'Разблокировать' : 'Заблокировать' }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align: center; padding: 36px; color: var(--text-muted); font-weight: 600;">
                            Пользователи не найдены
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="pagination-wrapper">
            {{ $users->links() }}
        </div>
    </div>
</x-app-layout>
````

## File: resources/views/errors/403.blade.php
````php
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 - Доступ запрещен</title>
    @vite(['resources/js/app.js'])
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
</head>

<body>

<div class="wrapper">

    @include('layouts.navigation')
    <div class="error-page">
        <div class="error-container" data-aos="zoom-in">
            <h1>403</h1>
            <h3>Доступ запрещен</h3>

            <p>
                {{ $exception->getMessage() ?: 'У вас нет прав для доступа к этой странице.' }}
            </p>

            <a href="{{ url('/') }}" class="nav-link1">Вернуться на главную</a>
        </div>
    </div>
    @include('layouts.footer')
</div>

</body>
</html>
<script>
    AOS.init({
        offset: 30,
        delay: 0,
        duration: 350,
        once: true,
        anchorPlacement: 'top-bottom',
    });
</script>
````

## File: resources/views/layouts/footer.blade.php
````php
<footer class="survey-card" style="margin-top: auto; padding: 24px 32px;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 24px;">
        <div>
            <a href="{{ route('main_page') }}" class="nav-brand">
                <svg width="34" height="34" viewBox="0 0 65 61" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="30.5" cy="30.5" r="25" stroke="#966EBD" stroke-width="11"/>
                    <rect x="20.7466" y="19.1206" width="24.0901" height="11" transform="rotate(44.7671 20.7466 19.1206)" fill="#FFC26D"/>
                    <rect x="30.0403" y="28.3389" width="38.507" height="11" transform="rotate(-45.2329 30.0403 28.3389)" fill="#FFC26D"/>
                </svg>
                <span>SurveyHub</span>
            </a>
            <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 6px;">
                Современная платформа для сбора мнений и ИИ-аналитики.
            </p>
        </div>

        <div style="display: flex; gap: 40px;">
            <div>
                <h4 style="font-size: 0.9rem; margin-bottom: 8px; color: var(--brand-purple-dark);">Навигация</h4>
                <div style="display: flex; flex-direction: column; gap: 4px; font-size: 0.88rem; color: var(--text-secondary);">
                    <a href="{{ route('surveys.index') }}">Страница опросов</a>
                    <a href="{{ route('surveys.create') }}">Создать опрос</a>
                    @auth
                        <a href="{{ route('user.profile', Auth::user()) }}">Профиль</a>
                        <a href="{{ route('profile.edit') }}">Личный кабинет</a>
                    @endauth
                    @guest
                        <a href="{{ route('login') }}">Вход</a>
                        <a href="{{ route('register') }}">Регистрация</a>
                    @endguest
                </div>
            </div>

            <div>
                <h4 style="font-size: 0.9rem; margin-bottom: 8px; color: var(--brand-purple-dark);">Контакты</h4>
                <div style="display: flex; flex-direction: column; gap: 4px; font-size: 0.88rem; color: var(--text-secondary);">
                    <span>+7 999 888-77-66</span>
                    <span>survey@mail.ru</span>
                    <a href="https://vk.com/radiotech_professionalitet" target="_blank">Группа в ВК</a>
                    <a href="https://t.me/chrt_public" target="_blank">Telegram канал</a>
                </div>
            </div>
        </div>
    </div>
</footer>
````

## File: resources/views/profile/partials/delete-user-form.blade.php
````php
<section class="question-card" data-aos="zoom-in">

        <h3>Удаление аккаунта</h3>
        <p>После удаления вашей учетной записи все ее ресурсы и данные будут безвозвратно удалены. Пожалуйста, будьте осторожны.</p>


    <form method="post" action="{{ route('profile.destroy') }}">
        @csrf
        @method('delete') <div class="cabinet-field">
            <label for="password_delete">
                Для подтверждения введите ваш пароль
            </label>

            <input id="password_delete" name="password" type="password"
                   placeholder="Ваш текущий пароль"
                   class="@error('password', 'userDeletion') input-error @enderror"
                   required>

            @error('password', 'userDeletion')
            <div class="error-message">{{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="nav-link1" onclick="return confirm('Вы уверены, что хотите удалить аккаунт? Это действие необратимо!');">
            Удалить аккаунт
        </button>
    </form>
</section>
````

## File: resources/views/profile/partials/update-password-form.blade.php
````php
<section class="question-card" data-aos="zoom-in">
        <h3>Обновление пароля</h3>
        <p>Убедитесь, что ваша учетная запись использует длинный и случайный пароль.</p>

    <form method="post" action="{{ route('password.update') }}" novalidate>
        @csrf
        @method('put')

        <div class="cabinet-field">
            <label for="current_password">Текущий пароль</label>
            <input id="current_password" name="current_password" type="password"
                   class="@error('current_password', 'updatePassword') input-error @enderror">
            @error('current_password', 'updatePassword')
            <div class="error-message">{{ $message }}</div>
            @enderror
        </div>

        <div class="cabinet-field">
            <label for="password">Новый пароль</label>
            <input id="password" name="password" type="password"
                   class="@error('password', 'updatePassword') input-error @enderror">
            @error('password', 'updatePassword')
            <div class="error-message">{{ $message }}</div>
            @enderror
        </div>

        <div class="cabinet-field">
            <label for="password_confirmation">Повторите новый пароль</label>
            <input id="password_confirmation" name="password_confirmation" type="password"
                   class="@error('password_confirmation', 'updatePassword') input-error @enderror">
            @error('password_confirmation', 'updatePassword')
            <div class="error-message">{{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="nav-link2">Обновить пароль</button>
    </form>
</section>
````

## File: resources/views/profile/edit.blade.php
````php
<x-app-layout>
    <div class="profile-container">

        <h1>Личный кабинет</h1>
        <a href="{{ route('user.profile', Auth::user()) }}" class="nav-link1" data-aos="zoom-in">
            Мой профиль
        </a>

        @if (session('status') === 'profile-updated' || session('status') === 'password-updated')
            <div class="status-message" data-aos="zoom-in">
                Данные успешно обновлены!
            </div>
        @endif

        @include('profile.partials.update-profile-information-form')

        @include('profile.partials.update-password-form')

        @include('profile.partials.delete-user-form')

    </div>
</x-app-layout>
````

## File: resources/views/surveys/entry.blade.php
````php
<x-app-layout>
    <div class="question-container">
        @php
            $backUrl = route('surveys.index');

            if(request('from_profile') == 1) {
                $backUrl = route('user.profile', $entry->survey->user);
            }
        @endphp

        <a href="{{ $backUrl }}" class="nav-link2" data-aos="zoom-in">Назад</a>
        <div class="question-card" data-aos="zoom-in">
            <h1 class="answer-text">Ваши ответы</h1>
            <p class="answer-text">Опрос: {{ $entry->survey->title }}</p>
            <p class="answer-text">
                Создатель опроса:
                <a href="{{ route('user.profile', $entry->survey->user) }}"
                   style="font-weight: bold; color: {{ $entry->survey->user->is_admin ? '#966EBD' : '#333' }};">
                    {{ $entry->survey->user->name }}
                </a>
            </p>
            @if($entry->duration)
                <p class="answer-text">
                    Время прохождения: {{ gmdate("i:s", $entry->duration) }} (мин:сек)
                </p>
            @endif
        </div>

        <div class="question-card" data-aos="zoom-in">
            @foreach($entry->answers->groupBy('question_id') as $questionId => $answers)
                <div class="answer-card" data-aos="zoom-in">
                    <h4 class="answer-text">Вопрос {{ $loop->iteration }}: {{ $answers->first()->question->title }}</h4>
                    <div>

                        @if($answers->first()->question->type === 'file_upload')
                            @foreach($answers as $answer)
                                <div class="answer-text">Файл загружен: {{ $answer->value }}</div>
                            @endforeach

                        @elseif($answers->first()->question->type === 'multiple_choice')
                            <ul>
                                @foreach($answers as $answer)
                                    <li class="answer-text">{{ $answer->question->options->where('id', $answer->value)->first()->option_text ?? $answer->value }}</li>
                                @endforeach
                            </ul>

                        @elseif(in_array($answers->first()->question->type, ['single_choice', 'dropdown']))
                            <div class="answer-text">{{ $answers->first()->question->options->where('id', $answers->first()->value)->first()->option_text ?? $answers->first()->value }}</div>

                        @else
                            <div class="answer-text">{{ $answers->first()->value }}</div>
                        @endif

                    </div>
                </div>
            @endforeach


        </div>

        <a href="{{ route('surveys.results', $entry->survey->id) }}" class="nav-link1" data-aos="zoom-in">
            Посмотреть общую статистику
        </a>

    </div>
</x-app-layout>
````

## File: resources/views/surveys/show.blade.php
````php
<x-app-layout>
    <div class="question-container">
        @php
            $backUrl = request('from_profile') ? route('user.profile', $survey->user) : route('surveys.index');
        @endphp

        <div class="builder-header-bar" data-aos="zoom-in" style="margin-bottom: 4px;">
            <div>
                <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 6px;">
                    <h1 style="font-size: 1.5rem; font-weight: 800;">{{ $survey->title }}</h1>
                    <span class="badge">Вопросов: {{ $survey->questions->count() }}</span>
                </div>
                <p style="color: var(--text-secondary); font-size: 0.92rem;">
                    Автор:
                    <a href="{{ route('user.profile', $survey->user) }}"
                       style="font-weight: 700; color: {{ $survey->user->is_admin ? '#966EBD' : 'var(--text-primary)' }};">
                        {{ $survey->user->name }}
                    </a>
                </p>
            </div>
            <a href="{{ $backUrl }}" class="nav-link2">← Назад</a>
        </div>

        <form method="POST" action="{{ route('surveys.store_answer', $survey->id) }}" enctype="multipart/form-data" novalidate
              style="display: flex; flex-direction: column; gap: 20px;">
            @csrf
            <input type="hidden" name="from_profile" value="{{ request('from_profile') }}">

            @foreach($survey->questions as $question)
                <div class="question-card" data-aos="zoom-in">
                    <div class="question-header">
                        <h3 class="question-title">
                            <span class="question-number-prefix">Вопрос {{ $loop->iteration }}</span>
                            {{ $question->title }}
                            @if($question->is_required)
                                <span style="color: #966EBD; font-size: 1.3rem; margin-left: 4px;">*</span>
                            @endif
                        </h3>
                        <p style="font-size: 0.82rem; color: var(--text-muted); font-weight: 600;">
                            @if($question->type === 'single_choice') Один вариант ответа
                            @elseif($question->type === 'multiple_choice') Несколько вариантов
                            @elseif($question->type === 'dropdown') Выпадающий список
                            @elseif($question->type === 'text_input') Развернутый ответ
                            @elseif($question->type === 'file_upload') Загрузка файла
                            @endif
                        </p>

                        @if($question->image_path)
                            <div class="question-image-wrapper">
                                <img src="{{ asset('storage/' . $question->image_path) }}"
                                     alt="Изображение вопроса"
                                     class="question-image">
                            </div>
                        @endif
                    </div>

                    @if($question->type === 'single_choice')
                        <div class="options-grid">
                            @foreach($question->options as $option)
                                <div class="option-item">
                                    <label>
                                        <input type="radio"
                                               name="answers[{{ $question->id }}]"
                                               value="{{ $option->id }}"
                                            {{ $question->is_required ? 'required' : '' }}
                                            {{ old("answers.{$question->id}") == $option->id ? 'checked' : '' }}>
                                        <span>{{ $option->option_text }}</span>
                                    </label>
                                </div>
                            @endforeach
                        </div>

                    @elseif($question->type === 'multiple_choice')
                        <div class="options-grid">
                            @foreach($question->options as $option)
                                <div class="option-item">
                                    <label>
                                        <input type="checkbox"
                                               name="answers[{{ $question->id }}][]"
                                               value="{{ $option->id }}"
                                            {{ is_array(old("answers.{$question->id}")) && in_array($option->id, old("answers.{$question->id}")) ? 'checked' : '' }}>
                                        <span>{{ $option->option_text }}</span>
                                    </label>
                                </div>
                            @endforeach
                        </div>

                    @elseif($question->type === 'dropdown')
                        <select name="answers[{{ $question->id }}]" class="form-control" {{ $question->is_required ? 'required' : '' }}>
                            <option value="" disabled {{ old("answers.{$question->id}") ? '' : 'selected' }}>Выберите вариант...</option>
                            @foreach($question->options as $option)
                                <option value="{{ $option->id }}" {{ old("answers.{$question->id}") == $option->id ? 'selected' : '' }}>
                                    {{ $option->option_text }}
                                </option>
                            @endforeach
                        </select>

                    @elseif($question->type === 'text_input')
                        <textarea name="answers[{{ $question->id }}]"
                                  rows="4"
                                  placeholder="Введите ваш ответ здесь..."
                                  class="form-control"
                                  {{ $question->is_required ? 'required' : '' }}>{{ old("answers.{$question->id}") }}</textarea>

                    @elseif($question->type === 'file_upload')
                        <input type="file"
                               name="answers[{{ $question->id }}]"
                               class="form-control"
                            {{ $question->is_required ? 'required' : '' }}>
                    @endif

                    @error("answers.{$question->id}")
                    <div class="error-message">{{ $message }}</div>
                    @enderror
                </div>
            @endforeach

            <div style="display: flex; justify-content: flex-end;">
                <button type="submit" class="nav-link1" style="padding: 14px 32px; font-size: 1rem;">
                    Завершить и отправить ответы
                </button>
            </div>
        </form>
    </div>
</x-app-layout>
````

## File: routes/web.php
````php
<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SurveyController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AdminController;
use App\Http\Middleware\IsAdmin;
use App\Http\Controllers\SurveyAiReportController;


Route::get('/', [SurveyController::class, 'mainPage'])->name('main_page');


Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/surveys/create', [SurveyController::class, 'create'])->name('surveys.create');
    Route::post('/surveys', [SurveyController::class, 'store'])->name('surveys.store');
    Route::put('/surveys/{survey}', [SurveyController::class, 'store'])->name('surveys.update');
    Route::get('/surveys/entries/{entry_id}', [SurveyController::class, 'showEntry'])
        ->name('surveys.entry');
    Route::delete('/surveys/{id}', [SurveyController::class, 'destroy'])
        ->name('surveys.destroy');
    Route::get('/surveys/download/{answer}', [SurveyController::class, 'downloadAnswer'])
        ->name('surveys.download');
    Route::get('/surveys/{id}/export/{format}', [SurveyController::class, 'export'])
        ->name('surveys.export');
});

Route::get('/surveys', [SurveyController::class, 'index'])->name('surveys.index');

Route::get('/surveys/{id}', [SurveyController::class, 'show'])->name('surveys.show');

Route::post('/surveys/{id}', [SurveyController::class, 'storeAnswer'])->name('surveys.store_answer');

Route::get('/surveys/{id}/results', [SurveyController::class, 'results'])
    ->middleware('auth')
    ->name('surveys.results');


Route::middleware(['auth', IsAdmin::class])->prefix('admin')->group(function () {
    Route::get('/', [AdminController::class, 'index'])->name('admin.index');

    Route::get('/surveys', [AdminController::class, 'surveys'])->name('admin.surveys');
    Route::post('/surveys/{survey}/toggle-block', [AdminController::class, 'toggleBlockSurvey'])->name('admin.survey.toggle_block');
    Route::delete('/surveys/{survey}', [AdminController::class, 'destroySurvey'])->name('admin.survey.destroy');

    Route::get('/users', [AdminController::class, 'users'])->name('admin.users');
    Route::post('/users/{user}/toggle-ban', [AdminController::class, 'toggleBanUser'])->name('admin.user.toggle_ban');
});

Route::get('/surveys/{survey}/get-link', [App\Http\Controllers\SurveyController::class, 'getLink'])
    ->name('surveys.get-link')
    ->middleware('auth');

Route::get('/users/{user}', [SurveyController::class, 'userProfile'])->name('user.profile');
require __DIR__.'/auth.php';

Route::middleware(['auth'])->group(function () {
    Route::post('/surveys/{survey}/generate-ai-report', [SurveyAiReportController::class, 'generate'])->name('surveys.ai-report.generate');
    Route::get('/surveys/{survey}/ai-report-status', [SurveyAiReportController::class, 'status'])->name('surveys.ai-report.status');
});
````

## File: resources/js/app.js
````javascript
import './bootstrap';
import '../css/app.css';
import Alpine from 'alpinejs';


import Sortable from 'sortablejs';
import Chart from 'chart.js/auto';
import ChartDataLabels from 'chartjs-plugin-datalabels';

window.Alpine = Alpine;
Alpine.start();

document.addEventListener('DOMContentLoaded', () => {
    const wrapper = document.querySelector('[data-pagination]');
    if (wrapper) {
        const isMobile = window.matchMedia('(max-width: 640px)').matches;
        wrapper.dataset.eachSide = isMobile ? 0 : 2;
    }
});


document.addEventListener('DOMContentLoaded', function () {
    const avatarInput = document.getElementById('avatar_upload_input');
    const profileForm = document.getElementById('profile-info-form');

    if (avatarInput && profileForm) {
        avatarInput.addEventListener('change', function () {
            if (this.files.length > 0) {
                profileForm.submit();
            }
        });
    }
});


document.addEventListener('DOMContentLoaded', function () {
    const surveyBuilder = document.getElementById('survey-builder');

    if (!surveyBuilder) return;

    const config = window.surveyConfig || {
        errors: [], ekbMinDate: '', savedQuestions: []
    };

    const serverErrors = config.errors;
    const ekbMinDate = config.ekbMinDate;

    const toolsList = document.getElementById('tools-list');
    const emptyState = document.querySelector('.empty-state');
    const startDateInput = document.getElementById('start_date');
    const endDateInput = document.getElementById('end_date_input');
    const foreverCheckbox = document.getElementById('forever');
    const surveyForm = document.getElementById('survey-form');

    function getNowForInput() {
        const now = new Date();
        now.setSeconds(0, 0);
        return now.toISOString().slice(0, 16);
    }

    const nowValue = getNowForInput();

    if (startDateInput) {
        startDateInput.min = nowValue;

        if (startDateInput.value && startDateInput.value < nowValue) {
            startDateInput.value = '';
        }

        startDateInput.addEventListener('change', function () {
            endDateInput.min = this.value;
            if (endDateInput.value && endDateInput.value < this.value) {
                endDateInput.value = '';
            }
        });
    }

    window.toggleEndDate = function () {
        if (!endDateInput || !foreverCheckbox) return;

        if (foreverCheckbox.checked) {
            endDateInput.disabled = true;
            endDateInput.value = '';
            endDateInput.classList.remove('input-error');
            const errDiv = endDateInput.closest('.setting-group').querySelector('.error-msg');
            if (errDiv) errDiv.innerText = '';
        } else {
            endDateInput.disabled = false;
            if (startDateInput && startDateInput.value) {
                endDateInput.min = startDateInput.value;
            }
        }
    };


    if (foreverCheckbox) toggleEndDate();

    if (startDateInput && startDateInput.value && endDateInput) {
        endDateInput.min = startDateInput.value;
    }

    window.checkEmptyState = function () {
        const blocksCount = surveyBuilder.querySelectorAll('.question-block').length;
        if (emptyState) {
            emptyState.style.display = blocksCount === 0 ? 'block' : 'none';
        }
    };

    window.updateQuestionNumbers = function () {
        const blocks = surveyBuilder.querySelectorAll('.question-block');
        blocks.forEach((block, index) => {
            const numSpan = block.querySelector('.question-number');
            if (numSpan) numSpan.textContent = 'Вопрос ' + (index + 1);
        });
        window.checkEmptyState();
    };

    window.addOption = function (btn) {
        const container = btn.previousElementSibling;
        const questionBlock = btn.closest('.question-block');
        const titleInput = questionBlock.querySelector('input[name*="[title]"]');
        const match = titleInput.name.match(/questions\[(\d+)\]/);
        const uniqueId = match ? match[1] : Date.now();

        const div = document.createElement('div');
        div.className = 'option-row';
        div.style.display = 'flex';
        div.style.alignItems = 'flex-start';
        div.style.gap = '10px';
        div.style.marginBottom = '5px';

        div.innerHTML = `
            <div style="width: 100%">
                <input type="text" class="q-input validate-me" name="questions[${uniqueId}][options][]" placeholder="Новый вариант" style="margin-bottom:0">
                <div class="error-msg"></div>
            </div>
            <button type="button" class="nav-link2" onclick="this.parentElement.remove()">-</button>
        `;
        container.appendChild(div);
    };

    const typeNames = {
        'single_choice': 'Один вариант',
        'multiple_choice': 'Несколько вариантов',
        'dropdown': 'Выпадающий список',
        'text_input': 'Текстовый ответ',
        'file_upload': 'Загрузка файла'
    };

    window.createQuestionBlock = function (type, data = null) {
        const uniqueId = data && data.id ? data.id : Date.now() + Math.floor(Math.random() * 1000);
        const div = document.createElement('div');
        div.className = 'question-block';

        const titleVal = data ? data.title : '';

        let fileStatusText = 'Загрузить изображение';
        let imagePath = data ? data.image_path : null;

        if (imagePath) {
            const pathParts = imagePath.split('/');
            let fileNameDisplay = pathParts.pop();
            if (fileNameDisplay.length > 20) {
                fileNameDisplay = fileNameDisplay.slice(0, 10) + "..." + fileNameDisplay.slice(-7);
            }
            fileStatusText = fileNameDisplay;
        }


        const getError = (fieldName) => {
            const errorKey = Object.keys(serverErrors).find(key => key.includes(`questions.${uniqueId}.${fieldName}`) || (key.startsWith('questions.') && key.endsWith(`.${fieldName}`)));
            return errorKey ? serverErrors[errorKey][0] : '';
        };

        const questionTitleError = getError('title');
        const imageError = getError('image');

        const hiddenIdField = (data && data.id) ? `<input type="hidden" name="questions[${uniqueId}][id]" value="${data.id}">` : '';

        let html = `
            <div class="question-handle">:::</div>
            <span class="question-number">Вопрос X</span>
            <span class="question-type-label">${typeNames[type]}</span>
            <span class="btn-delete" onclick="this.parentElement.remove(); updateQuestionNumbers(); checkEmptyState();">Удалить</span>

            <div class="question-content">
                ${hiddenIdField}
                <label>Заголовок вопроса <span style="color:red">*</span></label>
                <input type="text" class="q-input validate-me ${questionTitleError ? 'input-error' : ''}"
                       name="questions[${uniqueId}][title]" value="${titleVal}" placeholder="Введите вопрос">
                <div class="error-msg">${questionTitleError || ''}</div>

                <div class="question-setting-group">
                    <label class="file-upload" data-has-image="${imagePath ? 'true' : 'false'}">Изображение к вопросу
                        <input type="file" name="questions[${uniqueId}][image]" accept="image/*" class="question-image-input ${imageError ? 'input-error' : ''}">
                        <input type="hidden" name="questions[${uniqueId}][image_deleted]" value="0" class="image-delete-flag">
                        <span class="nav-link2">${fileStatusText}</span>
                    </label>
                    <div class="error-msg">${imageError || ''}</div>
                </div>

                <input type="hidden" name="questions[${uniqueId}][type]" value="${type}">
        `;

        if (['single_choice', 'multiple_choice', 'dropdown'].includes(type)) {
            html += `<label>Варианты ответов:</label><div class="options-container">`;
            let optionsToLoad = (data && data.options) ? data.options : [];
            if (optionsToLoad.length === 0) optionsToLoad.push('');

            optionsToLoad.forEach((opt, index) => {
                const optText = typeof opt === 'object' ? opt.option_text : opt;
                html += `
                    <div class="option-row" style="display:flex; align-items:flex-start; gap:10px; margin-bottom:5px;">
                        <div style="width: 100%">
                             <input type="text" class="q-input validate-me" name="questions[${uniqueId}][options][]" value="${optText}" placeholder="Ответ ${index + 1}">
                             <div class="error-msg"></div>
                        </div>
                        ${index > 0 ? `<button type="button" class="nav-link2" onclick="this.parentElement.remove()">-</button>` : ''}
                    </div>`;
            });

            html += `</div>
             <button type="button" class="nav-link2" onclick="addOption(this)">+ Добавить вариант</button>`;
        } else if (type === 'file_upload') {
            html += `<div style="margin: 15px 0; background: #f9f9f9; padding: 10px; border: 1px dashed #ccc; color: #888;">Разрешены только стандартные форматы.</div>`;
        }

        html += `
                <div style="margin-top: 15px;">
                    <label>
                        <input type="checkbox" name="questions[${uniqueId}][is_required]" value="1" ${(data && data.is_required) ? 'checked' : ''}> Обязательный вопрос
                    </label>
                </div>
            </div>
        `;
        div.innerHTML = html;
        return div;
    };


    if (toolsList) {
        new Sortable(toolsList, {
            group: {name: 'shared', pull: 'clone', put: false}, sort: false, animation: 150, onStart: function (evt) {
                if (emptyState) emptyState.style.display = 'none';
            }, onEnd: function (evt) {
                window.checkEmptyState();
            },
        });
    }

    if (surveyBuilder) {
        new Sortable(surveyBuilder, {
            group: 'shared', handle: '.question-handle', animation: 150, onAdd: function (evt) {
                const item = evt.item;
                const type = item.getAttribute('data-type');
                item.replaceWith(window.createQuestionBlock(type));
                window.updateQuestionNumbers();
                window.checkEmptyState();
            }, onUpdate: function () {
                window.updateQuestionNumbers();
            }, onRemove: function () {
                window.checkEmptyState();
            }
        });
    }

    document.addEventListener('click', function (e) {
        const fileUploadLabel = e.target.closest('.file-upload');
        if (!fileUploadLabel) return;
        const fileInput = fileUploadLabel.querySelector('input[type="file"]');
        const span = fileUploadLabel.querySelector('span');
        const deleteFlag = fileUploadLabel.querySelector('.image-delete-flag');
        const hasExistingImage = fileUploadLabel.dataset.hasImage === 'true';

        if (hasExistingImage && fileInput.files.length === 0) {
            e.preventDefault();
            if (deleteFlag) deleteFlag.value = '1';
            span.textContent = 'Удалено (нажмите для загрузки)';
            fileUploadLabel.dataset.hasImage = 'false';
            return;
        }
        if (fileInput.files.length > 0) {
            fileInput.value = '';
            span.textContent = 'Загрузить изображение';
            e.preventDefault();
            return;
        }
        if (deleteFlag && deleteFlag.value === '1') {
            deleteFlag.value = '0';
            if (span.textContent.includes('Удалено')) span.textContent = 'Загрузить изображение';
        }
    });

    document.addEventListener('change', function (e) {
        if (e.target.classList.contains('question-image-input')) {
            const fileInput = e.target;
            const file = fileInput.files[0];
            const container = fileInput.closest('.question-setting-group');
            const errorDiv = container.querySelector('.error-msg');

            fileInput.classList.remove('input-error');
            if (errorDiv) errorDiv.innerText = '';

            if (!file) return;

            const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/svg+xml'];
            if (!allowedTypes.includes(file.type)) {
                fileInput.classList.add('input-error');
                if (errorDiv) errorDiv.innerText = 'Файл должен быть изображением.';
                fileInput.value = '';
                return;
            }

            const label = fileInput.closest('.file-upload');
            const span = label.querySelector('span');
            let name = file.name;
            if (name.length > 20) name = name.slice(0, 10) + "..." + name.slice(-7);
            span.textContent = name;

            const deleteFlag = label.querySelector('.image-delete-flag');
            if (deleteFlag) deleteFlag.value = '0';
            label.dataset.hasImage = 'false';
        }
    });

    if (surveyForm) {
        surveyForm.addEventListener('submit', function (event) {
            let isValid = true;

            document.querySelectorAll('.input-error').forEach(el => el.classList.remove('input-error'));
            document.querySelectorAll('.error-msg').forEach(el => el.innerText = '');

            const titleInput = document.querySelector('input[name="title"]');
            if (titleInput && !titleInput.value.trim()) {
                showError(titleInput, 'Укажите название опроса');
                isValid = false;
            }

            const currentNow = getNowForInput();

            if (startDateInput) {
                startDateInput.min = currentNow;
                if (startDateInput.value && startDateInput.value < currentNow) {
                    startDateInput.value = '';
                }
                if (startDateInput.value && startDateInput.value < ekbMinDate) {
                    showError(startDateInput, 'Дата начала опроса не может быть в прошлом (до ' + ekbMinDate.split('T')[0] + ').');
                    isValid = false;
                }
                if (!startDateInput.value.trim()) {
                    showError(startDateInput, 'Укажите дату начала.');
                    isValid = false;
                }
            }

            if (endDateInput && foreverCheckbox && !foreverCheckbox.checked && !endDateInput.value.trim()) {
                showError(endDateInput, 'Дата окончания обязательна.');
                isValid = false;
            }

            const questions = document.querySelectorAll('.question-block');
            const dropZoneError = document.querySelector('.canvas-area .error-msg');

            if (questions.length === 0) {
                surveyBuilder.classList.add('input-error');
                if (dropZoneError) dropZoneError.innerText = 'Добавьте хотя бы один вопрос.';
                isValid = false;
            }

            document.querySelectorAll('.validate-me').forEach(input => {
                if (!input.value.trim()) {
                    showError(input, 'Заполните это поле');
                    isValid = false;
                }
            });

            if (!isValid) {
                event.preventDefault();
                const firstError = document.querySelector('.input-error');
                if (firstError) firstError.scrollIntoView({behavior: "smooth", block: "center"});
            }
        });
    }

    function showError(input, message) {
        input.classList.add('input-error');
        let errorDiv = null;
        if (input.parentElement && input.parentElement.querySelector('.error-msg')) {
            errorDiv = input.parentElement.querySelector('.error-msg');
        } else if (input.nextElementSibling && input.nextElementSibling.classList.contains('error-msg')) {
            errorDiv = input.nextElementSibling;
        } else {
            const parent = input.closest('.setting-group') || input.closest('.question-content');
            if (parent) {
                errorDiv = parent.querySelector('.error-msg');
            }
        }
        if (errorDiv) {
            errorDiv.innerText = message;
        }
    }

    if (config.savedQuestions && config.savedQuestions.length > 0) {
        if (emptyState) emptyState.style.display = 'none';
        config.savedQuestions.forEach(q => {
            const block = window.createQuestionBlock(q.type, q);
            surveyBuilder.appendChild(block);
        });
        window.updateQuestionNumbers();
        window.checkEmptyState();
    }
});


document.addEventListener('DOMContentLoaded', function () {
    const resultsContainer = document.querySelector('.results-container');
    if (!resultsContainer) return;

    Chart.register(ChartDataLabels);

    const resultsConfig = window.resultsConfig || {
        chartsData: {}, stats: {}
    };
    const chartsData = resultsConfig.chartsData;
    const stats = resultsConfig.stats;

    const chartInstances = {};

    const ctxPeak = document.getElementById('peakChart');
    if (ctxPeak && stats.peak_dates) {
        new Chart(ctxPeak, {
            type: 'line', data: {
                labels: stats.peak_dates || [], datasets: [{
                    label: 'Прохождения',
                    data: stats.peak_counts || [],
                    borderColor: '#966EBD',
                    backgroundColor: 'rgba(150, 110, 189, 0.1)',
                    fill: true,
                    tension: 0.4
                }]
            }, options: {
                responsive: true, maintainAspectRatio: false, scales: {
                    y: {
                        beginAtZero: true, ticks: {stepSize: 1, precision: 0}
                    }
                }, plugins: {
                    datalabels: {display: false}
                }
            }
        });
    }

    function createQuestionChart(canvasId, type, qId) {
        const canvas = document.getElementById(canvasId);
        if (!canvas) return;

        const ctx = canvas.getContext('2d');
        const data = chartsData[qId];
        if (!data) return;

        if (chartInstances[canvasId]) chartInstances[canvasId].destroy();

        const backgroundColors = ['#966EBD', '#FFC26D',

            '#8F65B8', '#9E78C4', '#A27FCC', '#8A60B2', '#9A73C0',

            '#FFBE5F', '#FFC978', '#F5B85E', '#FFD084', '#FFB957'];

        const cfg = {
            type: type, data: {
                labels: data.labels, datasets: [{
                    label: 'Ответы', data: data.data, backgroundColor: backgroundColors,
                }]
            }, options: {
                responsive: true, maintainAspectRatio: false, plugins: {
                    datalabels: {display: false}, tooltip: {
                        callbacks: {
                            label: function (context) {
                                let value = context.raw;
                                let percent = chartsData[qId].percent[context.dataIndex];
                                return context.label + ": " + value + " (" + percent + "%)";
                            }
                        }
                    }
                }, scales: {},
            }
        };

        if (type === 'bar') {
            cfg.options.indexAxis = 'y';
            cfg.options.scales = {
                x: {
                    beginAtZero: true, ticks: {
                        stepSize: 1, callback: function (value) {
                            if (Number.isInteger(value)) return value;
                            return null;
                        }
                    }
                }, y: {grid: {display: false}}
            };
            cfg.options.layout = {padding: {right: 42}};
            cfg.options.plugins.datalabels = {
                anchor: 'end', align: 'right', clamp: true, clip: false, formatter: function (value, ctx) {
                    let percent = chartsData[qId].percent[ctx.dataIndex];
                    return percent + "%";
                }, color: '#404040'
            };
        }

        if (type === 'pie' || type === 'doughnut') {
            cfg.options.scales = {};
            cfg.options.plugins.datalabels = {
                formatter: (value, ctx) => {
                    let percent = chartsData[qId].percent[ctx.dataIndex];
                    return percent > 5 ? percent + '%' : '';
                }, color: '#fff', textShadowBlur: 2, textShadowColor: 'rgba(0,0,0,0.5)', font: {weight: 'bold'}
            };
        }

        chartInstances[canvasId] = new Chart(ctx, cfg);
    }

    window.updateChartType = function (canvasId, newType, qId) {
        createQuestionChart(canvasId, newType, qId);
    };

    for (const [qId, data] of Object.entries(chartsData)) {
        createQuestionChart('chart-' + qId, 'bar', qId);
    }
});

document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.js-get-link').forEach(button => {
        button.onclick = function (e) {
            e.preventDefault();
            const surveyId = this.getAttribute('data-id');

            fetch(`/surveys/${surveyId}/get-link`)
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Server response not ok');
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.link) {
                        prompt("Скопируйте ссылку на опрос:", data.link);
                    }
                })
                .catch(error => {
                    console.error('Ошибка fetch:', error);
                    alert("Не удалось получить ссылку. Проверьте соединение или права доступа.");
                });
        };
    });
});
````

## File: resources/views/admin/surveys.blade.php
````php
<x-app-layout>
    <div class="admin-container">

        <div class="admin-header-bar">
            <div>
                <span class="badge" style="margin-bottom: 6px;">Администрирование</span>
                <h1>Управление опросами</h1>
            </div>

            <div class="admin-nav">
                <a href="{{ route('admin.surveys') }}" class="{{ request()->routeIs('admin.surveys') ? 'active' : '' }}">
                    Опросы
                </a>
                <a href="{{ route('admin.users') }}" class="{{ request()->routeIs('admin.users') ? 'active' : '' }}">
                    Пользователи
                </a>
            </div>
        </div>

        @if (session('success'))
            <div class="survey-card" style="padding: 16px 22px; border-color: var(--brand-purple); background: rgba(150, 110, 189, 0.16); color: var(--brand-purple-deep); font-weight: 600;">
                {{ session('success') }}
            </div>
        @endif

        <form method="GET" action="{{ route('admin.surveys') }}" class="admin-search-form">
            <input type="text"
                   name="search"
                   placeholder="Поиск по названию опроса..."
                   value="{{ request('search') }}"
                   class="admin-input">
            <button type="submit" class="nav-link1">Найти</button>
            @if(request('search'))
                <a href="{{ route('admin.surveys') }}" class="nav-link2">Сбросить</a>
            @endif
        </form>

        <div class="admin-table-wrapper">
            <table class="admin-table">
                <thead>
                <tr>
                    <th>Название</th>
                    <th>Автор</th>
                    <th>Создан</th>
                    <th>Статус</th>
                    <th style="text-align: right;">Действия</th>
                </tr>
                </thead>
                <tbody>
                @forelse($surveys as $survey)
                    <tr>
                        <td style="font-weight: 600;">{{ $survey->title }}</td>
                        <td>
                            <a href="{{ route('admin.users', ['search' => $survey->user->name]) }}"
                               style="font-weight: 700; color: {{ $survey->user->is_admin ? '#966EBD' : 'var(--text-primary)' }};">
                                {{ $survey->user->name }}
                            </a>
                        </td>
                        <td style="color: var(--text-secondary); font-size: 0.9rem; white-space: nowrap;">
                            {{ $survey->created_at->format('d.m.Y H:i') }}
                        </td>
                        <td>
                            @if($survey->is_blocked)
                                <span class="badge-blocked">Заблокирован</span>
                            @else
                                <span class="badge-success">Активен</span>
                            @endif
                        </td>
                        <td>
                            <div class="admin-actions-cell">
                                <a href="{{ route('surveys.show', $survey->id) }}" class="nav-link2" target="_blank">
                                    Просмотр
                                </a>
                                <a href="{{ route('surveys.create', ['edit' => $survey->id]) }}" class="nav-link1">
                                    Редактировать
                                </a>
                                <form action="{{ route('admin.survey.toggle_block', $survey) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="{{ $survey->is_blocked ? 'nav-link2' : 'nav-link1' }}">
                                        {{ $survey->is_blocked ? 'Разблокировать' : 'Заблокировать' }}
                                    </button>
                                </form>
                                <form action="{{ route('admin.survey.destroy', $survey) }}" method="POST"
                                      onsubmit="return confirm('Вы уверены? Удаление необратимо.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-danger-glass">Удалить</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align: center; padding: 36px; color: var(--text-muted); font-weight: 600;">
                            Опросы не найдены
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="pagination-wrapper">
            {{ $surveys->links() }}
        </div>
    </div>
</x-app-layout>
````

## File: resources/views/auth/login.blade.php
````php
<x-app-layout>
    <div class="form-container2" data-aos="zoom-in">
        <div style="text-align: center; margin-bottom: 24px;">
            <span class="badge" style="margin-bottom: 8px;">Добро пожаловать</span>
            <h2>Вход в аккаунт</h2>
        </div>

        <form method="POST" action="{{ route('login') }}" novalidate>
            @csrf

            <div>
                <label for="email">Email</label>
                <input id="email"
                       type="email"
                       name="email"
                       value="{{ old('email') }}"
                       required
                       autofocus
                       autocomplete="username"
                       class="@error('email') input-error @enderror">
                @error('email')
                <div class="error-message">{{ $message }}</div>
                @enderror
            </div>

            <div>
                <label for="password">Пароль</label>
                <input id="password"
                       type="password"
                       name="password"
                       required
                       autocomplete="current-password"
                       class="@error('password') input-error @enderror">
                @error('password')
                <div class="error-message">{{ $message }}</div>
                @enderror
            </div>

            <div style="display: flex; align-items: center; gap: 10px;">
                <input id="remember_me" type="checkbox" name="remember">
                <label for="remember_me" style="margin: 0; cursor: pointer;">Запомнить меня</label>
            </div>

            <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 24px;">
                <a href="{{ route('register') }}" style="font-size: 0.9rem; font-weight: 600; color: var(--brand-purple-dark);">
                    Нет аккаунта?
                </a>
                <button type="submit" class="btn-primary">Войти</button>
            </div>
        </form>
    </div>
</x-app-layout>
````

## File: resources/views/user/profile.blade.php
````php
<x-app-layout>
    @php
        $avatarUrl = $user->avatar_path
            ? asset('storage/' . $user->avatar_path)
            : 'https://ui-avatars.com/api/?background=E6E6E6&color=000&size=120&name=' . urlencode($user->name);
    @endphp
    <div class="profile-wrapper">
        <div class="profile-stat-card" data-aos="zoom-in" data-aos-duration="500">
            <img src="{{ $avatarUrl }}"
                 alt="Аватар пользователя">

            <div>
                <h2 style="color: {{ $user->is_admin ? '#966EBD' : 'black' }};">
                    {{ $user->name }}
                    @if($user->is_admin)
                        (Администратор)
                    @endif
                </h2>
                <p>
                    Дата регистрации: {{ \Carbon\Carbon::parse($user->created_at)->locale('ru')->isoFormat('D MMMM YYYY') }}
                </p>
            </div>
        </div>

        <h3 data-aos="zoom-in" data-aos-duration="500">Статистика</h3>

        <div class="stats-container" data-aos="zoom-in" data-aos-duration="500">
            <div class="profile-stat-card">
                <div class="stat-number">{{ $stats['takenCount'] }}</div>
                <p>Пройдено опросов</p>
            </div>
            <div class="profile-stat-card">
                <div class="stat-number">{{ $stats['createdCount'] }}</div>
                <p>Создано опросов</p>
            </div>
            <div class="profile-stat-card">
                <div class="stat-number">{{ $stats['receivedCount'] }}</div>
                <p>Получено ответов</p>
            </div>
        </div>

        <h3 data-aos="zoom-in" data-aos-duration="500">Созданные опросы</h3>

        @php
            $isOwner = Auth::check() && Auth::user()->id === $user->id;
        @endphp

        <div class="surveys-list">

            @forelse($createdSurveys as $survey)
                <div class="survey-card" data-aos="zoom-in" data-aos-duration="500">

                    <div class="survey-header">
                        <div>
                            <h3>
                                <a href="{{ route('surveys.show', $survey->id) }}?from_profile=1">
                                    {{ $survey->title }}
                                </a>
                            </h3>

                            @if($isOwner)
                                <div>
                                    @if($survey->access_type == 'public')
                                        <span class="badge">Публичный</span>
                                    @elseif($survey->access_type == 'registered')
                                        <span class="badge">Для зарегистрированных</span>
                                    @else
                                        <span class="badge">По ссылке</span>
                                    @endif

                                    @if($survey->is_infinite)
                                        <span class="badge">Бессрочный</span>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="survey-actions">
                        <div>
                            @if($isOwner)
                                <a href="{{ route('surveys.results', ['id' => $survey->id, 'from' => 'my']) }}" class="nav-link1">
                                    Результаты
                                </a>

                                <form action="{{ route('surveys.destroy', $survey->id) }}" method="POST" style="display: inline-block;">
                                    @csrf
                                    @method('DELETE')

                                    <button type="submit" class="nav-link2"
                                            onclick="return confirm('Вы точно хотите удалить опрос &quot;{{ $survey->title }}&quot;? Все результаты будут потеряны!');">
                                        Удалить
                                    </button>
                                </form>

                            @else
                                <a href="{{ route('surveys.show', $survey->id) }}?from_profile=1" class="nav-link1">Пройти</a>

                                <a href="{{ route('surveys.results', $survey->id) }}?from_profile=1" class="nav-link2">Результаты</a>
                            @endif
                        </div>

                        <span class="survey-date">
                            {{ \Carbon\Carbon::parse($survey->start_date)->locale('ru')->isoFormat('D MMMM YYYY') }}
                        </span>
                    </div>

                </div>
            @empty
                <p data-aos="zoom-in" data-aos-duration="500">Пользователь еще не создал ни одного опроса.</p>
            @endforelse

            @if(isset($createdSurveys))
                <div class="pagination-wrapper">


                    <div class="pagination-desktop">
                        {{ $createdSurveys->onEachSide(2)->links('vendor.pagination.custom') }}
                    </div>
                    <div class="pagination-mobile">
                        {{ $createdSurveys->onEachSide(1)->links('vendor.pagination.custom') }}
                    </div>

                </div>
            @endif

        </div>
    </div>
</x-app-layout>
````

## File: .gitignore
````
*.log
.DS_Store
.env
.env.backup
.env.production
.phpactor.json
.phpunit.result.cache
/.fleet
/.idea
/.nova
/.phpunit.cache
/.vscode
/.zed
/auth.json
/node_modules

/public/hot
/public/storage
/storage/*.key
/storage/pail
/vendor
Homestead.json
Homestead.yaml
Thumbs.db
public_html
````

## File: resources/views/profile/partials/update-profile-information-form.blade.php
````php
<section class="question-card" data-aos="zoom-in">

        <h3>Данные аккаунта</h3>
        <p>Обновите информацию своей учетной записи и адрес электронной почты.</p>


    <form id="profile-info-form" method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data" novalidate>
        @csrf
        @method('patch')

        @php
            $avatarUrl = $user->avatar_path
                ? asset('storage/' . $user->avatar_path)
                : 'https://ui-avatars.com/api/?background=E6E6E6&color=000&size=120&name=' . urlencode($user->name);
        @endphp

        <div class="cabinet">
            <img src="{{ $avatarUrl }}"
                 alt="Аватар">

            <div class="cabinet-card">

                <label for="avatar_upload_input" class="nav-link2">
                    Сменить аватар
                </label>
                <input id="avatar_upload_input" name="avatar" type="file" accept="image/*" style="display: none;">

                @if($user->avatar_path)
                    <button type="submit" name="remove_avatar" value="1"
                            class="nav-link1">
                        Удалить аватар
                    </button>
                @endif

            </div>
        </div>
        @error('avatar')
        <div class="error-message" style="text-align: center">{{ $message }}</div>
        @enderror
        <div class="cabinet-field">
            <label for="name">Имя</label>
            <input id="name" name="name" type="text"
                   value="{{ old('name', $user->name) }}" required
                   class="@error('name') input-error @enderror">
            @error('name')
            <div class="error-message">{{ $message }}</div>
            @enderror
        </div>

        <div class="cabinet-field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email"
                   value="{{ old('email', $user->email) }}" required
                   class="@error('email') input-error @enderror">
            @error('email')
            <div class="error-message">{{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="nav-link1">Сохранить</button>
    </form>
</section>


<head>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
````

## File: resources/views/main_page.blade.php
````php
<x-app-layout>
    <div class="question-container" style="max-width: 1140px;">
        <div class="main-container" data-aos="zoom-in">
            <div style="max-width: 640px;">
                <span class="badge" style="margin-bottom: 14px;">Платформа опросов и аналитики</span>
                <h1>Система для эффективного сбора мнений и наглядной визуализации результатов.</h1>
                <p style="color: var(--text-secondary); margin-top: 12px; font-size: 1.05rem;">
                    Создавайте интерактивные анкеты, делитесь ссылками и получайте автоматические сводные отчеты с помощью искусственного интеллекта.
                </p>
            </div>
            <svg width="160" height="160" viewBox="0 0 65 61" fill="none" xmlns="http://www.w3.org/2000/svg" style="flex-shrink: 0;">
                <g clip-path="url(#clip0_280_94)">
                    <circle cx="30.5" cy="30.5" r="25" stroke="#966EBD" stroke-width="11"/>
                    <rect x="20.7466" y="19.1206" width="24.0901" height="11"
                          transform="rotate(44.7671 20.7466 19.1206)" fill="#FFC26D"/>
                    <rect x="30.0403" y="28.3389" width="38.507" height="11"
                          transform="rotate(-45.2329 30.0403 28.3389)" fill="#FFC26D"/>
                </g>
                <defs>
                    <clipPath id="clip0_280_94">
                        <rect width="65" height="61" fill="white"/>
                    </clipPath>
                </defs>
            </svg>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px;">
            <div class="question-card" data-aos="zoom-in" style="display: flex; flex-direction: column; justify-content: space-between; gap: 18px;">
                <div>
                    <h3 style="font-size: 1.3rem; margin-bottom: 6px;">Проходите опросы</h3>
                    <p style="color: var(--text-secondary);">Делитесь своим мнением в публичных анкетах других участников сообщества.</p>
                </div>
                <a href="{{ route('surveys.index') }}" class="nav-link1" style="width: fit-content;">Перейти к опросам</a>
            </div>

            <div class="question-card" data-aos="zoom-in" style="display: flex; flex-direction: column; justify-content: space-between; gap: 18px;">
                <div>
                    <h3 style="font-size: 1.3rem; margin-bottom: 6px;">Создавайте свои исследования</h3>
                    <p style="color: var(--text-secondary);">Удобный drag-and-drop конструктор, гибкая статистика и экспорт в PDF/Excel.</p>
                </div>
                <a href="{{ route('surveys.create') }}" class="nav-link2" style="width: fit-content;">Создать опрос</a>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 380px; gap: 24px; align-items: stretch;">
            <div class="main-container" data-aos="zoom-in" style="flex-direction: column; justify-content: center; align-items: flex-start;">
                <span class="badge badge-purple">Живая статистика</span>
                <h1 style="font-size: 2.4rem; color: var(--brand-purple-dark); margin: 8px 0;">
                    Опросов на платформе: {{ $totalSurveysCount }}
                </h1>
                <p style="color: var(--text-secondary);">И это число растет с каждым днем благодаря активности наших авторов!</p>
            </div>

            <div class="top-users-card" data-aos="zoom-in">
                <h4>Топ пользователей</h4>
                <p class="subtitle">по пройденным опросам за месяц</p>

                @foreach($topUsers as $user)
                    <div class="user-row">
                        <img src="{{ $user['avatar'] }}" alt="avatar" class="user-avatar">
                        <div class="user-info">
                            <a href="{{ route('user.profile', $user['id']) }}">
                                <span class="name" style="color: {{ $user['is_admin'] ? '#966EBD' : 'var(--text-primary)' }};">
                                    {{ $user['name'] }}
                                </span>
                            </a>
                        </div>
                        <div class="user-score">{{ $user['count'] }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-app-layout>
````

## File: resources/views/surveys/create.blade.php
````php
<x-app-layout>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Sortable/1.15.0/Sortable.min.js"></script>
    @php
        $isEdit = isset($survey) && $survey !== null;
        $formAction = $isEdit ? route('surveys.update', $survey->id) : route('surveys.store');

        $ekbTimezone = 'Asia/Yekaterinburg';
        $ekbToday = \Carbon\Carbon::now($ekbTimezone)->startOfDay();
        $ekbMinDateFormatted = $ekbToday->format('Y-m-d\TH:i');

        $savedQuestions = old('questions');
        if (!$savedQuestions && $isEdit) {
            $savedQuestions = $survey->questions->map(function ($q) {
                return [
                    'id' => $q->id,
                    'title' => $q->title,
                    'type' => $q->type,
                    'is_required' => $q->is_required,
                    'image_path' => $q->image_path ? asset('storage/' . $q->image_path) : null,
                    'options' => $q->options->pluck('option_text')->toArray(),
                ];
            })->toArray();
        }
    @endphp

    <form id="survey-form" method="POST" action="{{ $formAction }}" enctype="multipart/form-data" novalidate>
        @csrf
        @if($isEdit)
            @method('PUT')
        @endif

        <!-- Верхняя шапка конструктора как на референсе -->
        <div class="builder-header-bar" data-aos="zoom-in">
            <div class="builder-header-title">
                <h1>{{ $isEdit ? 'Редактирование: ' . $survey->title : 'Создание нового опроса' }}</h1>
                <span class="badge">{{ $isEdit ? 'Редактирование' : 'Черновик' }}</span>
            </div>
            <div style="display: flex; gap: 12px;">
                <a href="{{ route('surveys.index') }}" class="nav-link2">Отмена</a>
                <button type="submit" class="nav-link1">
                    {{ $isEdit ? 'Сохранить изменения' : 'Опубликовать опрос' }}
                </button>
            </div>
        </div>

        <div class="builder-container">
            <!-- Левая панель инструментов -->
            <div class="sidebar-left" data-aos="zoom-in">
                <div class="sidebar-left-content">
                    <h3>Добавить вопрос</h3>
                    <p class="hint">Перетащите нужный тип вопроса на холст в центре</p>
                    <div id="tools-list">
                        <div class="tool-item" data-type="single_choice">Один вариант</div>
                        <div class="tool-item" data-type="multiple_choice">Несколько вариантов</div>
                        <div class="tool-item" data-type="dropdown">Выпадающий список</div>
                        <div class="tool-item" data-type="text_input">Текстовый ответ</div>
                        <div class="tool-item" data-type="file_upload">Загрузка файла</div>
                    </div>
                </div>
            </div>

            <!-- Центральный холст вопросов -->
            <div class="canvas-area" data-aos="zoom-in">
                <div id="survey-builder" class="drop-zone @error('questions') input-error @enderror">
                    <div class="empty-state">Перетащите блоки вопросов сюда</div>
                </div>

                <div class="error-msg" style="text-align: center; font-size: 1rem; margin-top: 10px;">
                    @error('questions') {{ $message }} @enderror
                </div>
            </div>

            <!-- Правая панель настроек опроса -->
            <div class="sidebar-right" data-aos="zoom-in">
                <h3>Параметры опроса</h3>
                <p class="hint" style="font-size: 0.83rem; color: var(--text-muted); margin-bottom: 16px;">
                    Настройте доступ и сроки проведения
                </p>

                <div class="setting-group">
                    <label>Заголовок опроса</label>
                    <input type="text" name="title"
                           value="{{ old('title', $isEdit ? $survey->title : '') }}"
                           class="@error('title') input-error @enderror"
                           required placeholder="Например: Оценка удобства сервиса">
                    <div class="error-msg">@error('title') {{ $message }} @enderror</div>
                </div>

                <div class="setting-group">
                    <label>Режим доступа</label>
                    <select name="access_type">
                        @php $type = old('access_type', $isEdit ? $survey->access_type : 'public'); @endphp
                        <option value="public" {{ $type == 'public' ? 'selected' : '' }}>Публичный (любой пользователь)</option>
                        <option value="registered" {{ $type == 'registered' ? 'selected' : '' }}>Только зарегистрированные</option>
                        <option value="link" {{ $type == 'link' ? 'selected' : '' }}>Доступ только по прямой ссылке</option>
                    </select>
                </div>

                <div class="setting-group">
                    <label>Дата и время начала</label>
                    <input type="datetime-local" name="start_date" id="start_date"
                           class="@error('start_date') input-error @enderror"
                           value="{{ old('start_date', $isEdit && $survey->start_date ? $survey->start_date->format('Y-m-d\TH:i') : '') }}"
                           min="{{ $ekbMinDateFormatted }}">
                    <div class="error-msg">@error('start_date') {{ $message }} @enderror</div>
                </div>

                <div class="setting-group">
                    <label>Дата и время окончания</label>
                    <input type="datetime-local" name="end_date" id="end_date_input"
                           class="@error('end_date') input-error @enderror"
                           value="{{ old('end_date', $isEdit && $survey->end_date ? $survey->end_date->format('Y-m-d\TH:i') : '') }}">
                    <div class="error-msg">@error('end_date') {{ $message }} @enderror</div>
                </div>

                <div class="setting-group" style="display: flex; align-items: center; gap: 10px; margin-top: 14px;">
                    <input type="hidden" name="is_infinite" value="0">
                    <input type="checkbox" name="is_infinite" id="forever" value="1"
                           onchange="toggleEndDate()"
                        {{ old('is_infinite', $isEdit ? $survey->is_infinite : false) ? 'checked' : '' }}>
                    <label for="forever" style="margin: 0; cursor: pointer;">Бессрочный опрос</label>
                </div>

                <button type="submit" class="nav-link1" style="width: 100%; margin-top: 12px;">
                    {{ $isEdit ? 'Сохранить опрос' : 'Опубликовать опрос' }}
                </button>
            </div>
        </div>
    </form>

    <script>
        window.surveyConfig = {
            errors: @json($errors->getMessages()),
            ekbMinDate: @json($ekbMinDateFormatted),
            savedQuestions: @json($savedQuestions ?? [])
        };
    </script>
</x-app-layout>
````

## File: resources/views/surveys/results.blade.php
````php
<x-app-layout>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels"></script>

    <div class="results-container">

        <div class="stat-card" data-aos="zoom-in">
            @php
                if (request('from') === 'my') {
                    $backUrl = route('user.profile',$survey->user);
                } elseif (request('my')) {
                    $backUrl = route('surveys.index', ['my' => 1]);                 } else {$backUrl = route('surveys.index');
                }
            @endphp

            <a href="{{ $backUrl }}" class="nav-link2">Назад</a>

            <h2>Результаты опроса</h2>
            <p>{{ $survey->title }}</p>
            <p>
                Создатель опроса:
                <a href="{{ route('user.profile', $survey->user) }}"
                   style="text-decoration: none; font-weight: bold; color: {{ $survey->user->is_admin ? '#966EBD' : 'black' }};">
                    {{ $survey->user->name }}
                </a>
            </p>
            <p>
                Дата начала опроса: {{ \Carbon\Carbon::parse($survey->start_date)->format('d.m.Y H:i') }}
            </p>
        </div>

        @if($isCreator || auth()->user()->is_admin)
            <div class="stats-grid">
                <div class="stat-card" data-aos="zoom-in">
                    <h3>{{ $stats['total_entries'] }}</h3>
                    <p>Участников</p>
                </div>
                <div class="stat-card" data-aos="zoom-in">
                    <h3>{{ $stats['completion_rate'] }}</h3>
                    <p>Доходимость</p>
                </div>
                <div class="stat-card" data-aos="zoom-in">
                    <h3>{{ $stats['avg_time'] }}</h3>
                    <p>Среднее время (мин:сек)</p>
                </div>

                <div class="stat-card stat-card-wide" data-aos="zoom-in">
                    <p>Активность по дням</p>
                    <div>
                        <canvas id="peakChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- БЛОК ИИ-АНАЛИТИКИ -->
            <div class="ai-report-card stat-card"
                 data-aos="zoom-in"
                 x-data="aiReportManager({{ $survey->id }}, '{{$survey->ai_report_status ?? 'idle' }}')"
                 x-init="init()">

                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                    <h3 style="margin: 0;">ИИ-Аналитика и Отчет</h3>

                    <button type="button"
                            class="nav-link1"
                            @click="startGeneration()"
                            :disabled="status === 'pending'">
                        <template x-if="status === 'pending'">
                            <span><span class="ai-spinner"></span>Генерируется...</span>
                        </template>
                        <template x-if="status !== 'pending'">
                            <span x-text="status === 'completed' ? 'Перегенерировать отчет' : 'Сгенерировать ИИ-отчет'"></span>
                        </template>
                    </button>
                </div>

                <!-- Состояние: В процессе генерации -->
                <div x-show="status === 'pending'" style="margin-top: 1rem;" class="status-message">
                    <span class="ai-spinner"></span> Идет анализ данных и формирование отчета с помощью ИИ. Это может занять до 1-2 минут...
                </div>

                <!-- Состояние: Ошибка -->
                <div x-show="status === 'failed'" style="margin-top: 1rem; color: var(--color-danger, #e3342f);" class="error-message">
                    <strong>Произошла ошибка:</strong>
                    <p x-text="errorMessage" style="margin-top: 0.5rem;"></p>
                </div>

                <!-- Состояние: Готово -->
                <div x-show="status === 'completed' && reportText" style="margin-top: 1rem;">
                    <hr style="margin-bottom: 1rem; border: 0; border-top: 1px solid #e2e8f0;">
                    <div class="report-content" x-html="reportText"></div>
                </div>
            </div>
        @else
            <div class="stat-card-pub" data-aos="zoom-in">
                Вы просматриваете <b>публичные результаты</b>. Полная аналитика доступна только автору.
            </div>
        @endif

        <div class="results-grid">
            @foreach($survey->questions as $question)
                <div class="chart-card" data-aos="zoom-in">

                    <div class="chart-header">
                        <h4>{{ $loop->iteration }}. {{$question->title }}</h4>

                        @if(in_array($question->type, ['single_choice', 'multiple_choice', 'dropdown']))
                            <select onchange="updateChartType('chart-{{ $question->id }}', this.value, {{$question->id }})"
                                    class="chart-select">
                                <option value="bar">Гистограмма</option>
                                <option value="pie">Круговая</option>
                                <option value="doughnut">Пончик</option>
                            </select>
                        @else
                            <span class="badge">
                                {{ $question->type == 'text_input' ? 'Текстовые ответы' : 'Загруженные файлы' }}
                            </span>
                        @endif
                    </div>

                    @if(in_array($question->type, ['single_choice', 'multiple_choice', 'dropdown']))
                        <div style="position: relative; height: 250px;">
                            <canvas id="chart-{{ $question->id }}"></canvas>
                        </div>

                    @elseif($question->type === 'text_input')
                        <div class="text-answers-list">
                            @forelse($question->answers as $answer)
                                <div class="text-answer-item">
                                    {{ $answer->value }}
                                    <div class="answer-date">{{ $answer->user }}</div>
                                    <div class="answer-date">{{ $answer->created_at->format('d.m.Y H:i') }}</div>
                                </div>
                            @empty
                                <p class="no-answers">Нет ответов</p>
                            @endforelse
                        </div>

                    @elseif($question->type === 'file_upload')
                        <div class="file-answers-list">
                            @forelse($question->answers as $answer)
                                <div class="file-answer-item">
                                    <span style="font-size: 1.2rem;"></span>

                                    <a href="{{ route('surveys.download', $answer->id) }}" class="file-link">
                                        Скачать файл
                                    </a>

                                    <div class="answer-date">{{ $answer->created_at->format('d.m.Y H:i') }}</div>
                                </div>
                            @empty
                                <p class="no-answers">Нет загруженных файлов</p>
                            @endforelse
                        </div>
                    @endif

                </div>
            @endforeach
        </div>

        @if($isCreator || auth()->user()->is_admin)
            <div class="export-card" data-aos="zoom-in">
                Экспорт результатов:
                <div>
                    <a href="{{ route('surveys.export', ['id' => $survey->id, 'format' => 'xlsx']) }}" class="nav-link1">
                        Excel
                    </a>
                    <a href="{{ route('surveys.export', ['id' => $survey->id, 'format' => 'csv']) }}" class="nav-link2">
                        CSV
                    </a>
                    <a href="{{ route('surveys.export', ['id' => $survey->id, 'format' => 'pdf']) }}" class="nav-link1">
                        PDF
                    </a>
                </div>
            </div>
        @endif
    </div>

    <script>
        window.resultsConfig = {
            chartsData: @json($chartsData),
            stats: {
                peak_dates: @json($stats['peak_dates'] ?? []),
                peak_counts: @json($stats['peak_counts'] ?? [])
            }
        };

        function aiReportManager(surveyId, initialStatus) {
            return {
                surveyId: surveyId,
                status: initialStatus || 'idle',
                reportText: @json($survey->ai_report ?? ''),
                errorMessage: @json($survey->ai_report_error ?? ''),
                pollInterval: null,

                init() {
                    if (this.status === 'pending') {
                        this.startPolling();
                    }
                },

                async startGeneration() {
                    this.status = 'pending';
                    this.errorMessage = '';

                    try {
                        const res = await fetch(`/surveys/${this.surveyId}/generate-ai-report`, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                'Accept': 'application/json',
                                'Content-Type': 'application/json'
                            }
                        });

                        if (!res.ok) {
                            const errData = await res.json();
                            throw new Error(errData.message || 'Ошибка запуска генерации');
                        }

                        this.startPolling();
                    } catch (err) {
                        this.status = 'failed';
                        this.errorMessage = err.message || 'Не удалось отправить запрос.';
                    }
                },

                startPolling() {
                    if (this.pollInterval) clearInterval(this.pollInterval);

                    this.pollInterval = setInterval(async () => {
                        try {
                            const res = await fetch(`/surveys/${this.surveyId}/ai-report-status`);
                            const data = await res.json();

                            this.status = data.status;

                            if (data.status === 'completed') {
                                this.reportText = data.report;
                                clearInterval(this.pollInterval);
                            } else if (data.status === 'failed') {
                                this.errorMessage = data.error || 'Ошибка при формировании отчета.';
                                clearInterval(this.pollInterval);
                            }
                        } catch (e) {
                            console.error('Polling error:', e);
                        }
                    }, 3000);
                }
            }
        }
    </script>
</x-app-layout>
````

## File: resources/views/layouts/app.blade.php
````php
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'SurveyHub') }}</title>
    @vite(['resources/js/app.js'])
    <link rel="icon" href="{{ asset('icon.png') }}">
</head>
<body>
<div class="wrapper">

    @include('layouts.navigation')

    <main>
        {{ $slot }}
    </main>

    @include('layouts.footer')

</div>
</body>
</html>
````

## File: resources/views/surveys/index.blade.php
````php
<x-app-layout>
    @if(session('link'))
        <script>
            document.addEventListener("DOMContentLoaded", function() {
                let link = "{{ session('link') }}";
                prompt("Опрос успешно создан! Скопируйте ссылку для доступа:", link);
            });
        </script>
    @endif
    <div class="page-grid">

        <aside class="sidebar-menu">
            <a href="{{ route('surveys.index') }}"
               class="sidebar-link {{ !request()->has('my') ? 'active' : '' }}">
                Опросы пользователей
            </a>

            @auth
                <a href="{{ route('surveys.index', ['my' => 1]) }}"
                   class="sidebar-link {{ request()->has('my') ? 'active' : '' }}">
                    Мои опросы
                </a>
            @endauth
        </aside>

        <main>
            <form method="GET" action="{{ route('surveys.index') }}" class="filter-bar">
                @if(request()->has('my'))
                    <input type="hidden" name="my" value="1">
                @endif

                <input type="text" name="search" class="search-input" placeholder="Поиск"
                       value="{{ request('search') }}">
                <button type="submit" class="nav-link1">Найти</button>

                <select name="filter" onchange="this.form.submit()">
                    <option value="all" {{ request('filter') == 'all' ? 'selected' : '' }}>Все время</option>
                    <option value="today" {{ request('filter') == 'today' ? 'selected' : '' }}>Сегодня</option>
                    <option value="week" {{ request('filter') == 'week' ? 'selected' : '' }}>Эта неделя</option>
                    <option value="month" {{ request('filter') == 'month' ? 'selected' : '' }}>Этот месяц</option>
                </select>

                <select name="sort" onchange="this.form.submit()">
                    <option value="new" {{ request('sort') == 'new' ? 'selected' : '' }}>Сначала новые</option>
                    <option value="old" {{ request('sort') == 'old' ? 'selected' : '' }}>Сначала старые</option>
                </select>

            </form>

            <div class="surveys-list">
                @forelse($surveys as $survey)
                    @php
                        $isCompleted = in_array($survey->id, $completedSurveyIds ?? []);
                    @endphp

                    <div class="survey-card" data-aos="zoom-in">

                        <div class="survey-header">
                            <div>
                                <h3>
                                    <a href="{{ route('surveys.show', $survey->id) }}">
                                        {{ $survey->title }}
                                    </a>
                                </h3>


                                @if(request()->has('my'))
                                    <div>
                                        @if($survey->access_type == 'public')
                                            <span class="badge">Публичный</span>
                                        @elseif($survey->access_type == 'registered')
                                            <span class="badge">Для зарегистрированных</span>
                                        @else
                                            <button class="badge js-get-link" data-id="{{ $survey->id }}" style="border: none; cursor: pointer">По ссылке (получить ссылку)</button>
                                        @endif

                                        @if($survey->is_infinite)
                                            <span class="badge">Бессрочный</span>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="survey-actions">
                            <div>
                                @if(request()->has('my'))
                                    <a href="{{ route('surveys.results', ['id' => $survey->id] + (request('my') ? ['my' => 1] : []) + (request('from_profile') ? ['from_profile' => 1] : [])) }}" class="nav-link1">
                                        Результаты
                                    </a>


                                    <form action="{{ route('surveys.destroy', $survey->id) }}" method="POST" style="display: inline-block;">
                                        @csrf
                                        @method('DELETE')

                                        <button type="submit" class="nav-link2"
                                                onclick="return confirm('Вы точно хотите удалить опрос &quot;{{ $survey->title }}&quot;? Все результаты будут потеряны!');">
                                            Удалить
                                        </button>
                                    </form>

                                @else
                                    @if($isCompleted)
                                        <a href="{{ route('surveys.show', $survey->id) }}" style="{{ $isCompleted ? 'background-color: white; color: black;' : '' }}" class="nav-link1">
                                            Пройдено
                                        </a>
                                    @else
                                        <a href="{{ route('surveys.show', $survey->id) }}" class="nav-link1">
                                            Пройти
                                        </a>
                                    @endif

                                    <a href="{{ route('surveys.results', $survey->id)}}" class="nav-link2">
                                        Результаты
                                    </a>

                                @endif
                            </div>

                            <span class="survey-date">
                                {{ \Carbon\Carbon::parse($survey->start_date)->locale('ru')->isoFormat('D MMMM YYYY') }}
                            </span>
                        </div>

                    </div>

                @empty
                    <div>
                        @if(request()->has('my'))
                            <h3>У вас пока нет созданных опросов</h3>
                            <p>Нажмите "Создать опрос" в шапке сайта, чтобы начать.</p>
                        @else
                            <h3>Опросов не найдено</h3>
                            <p>Попробуйте изменить фильтры поиска.</p>
                        @endif
                    </div>

                @endforelse
            </div>
            <div class="pagination-wrapper">

                <div class="pagination-desktop">
                    {{ $surveys->onEachSide(2)->links('vendor.pagination.custom') }}
                </div>

                <div class="pagination-mobile">
                    {{ $surveys->onEachSide(1)->links('vendor.pagination.custom') }}
                </div>

            </div>


        </main>

        <aside>
            <div class="top-users-card">
                <h4>Топ пользователей:</h4>
                <p class="subtitle">по пройденным опросам за месяц</p>
                @foreach($topUsers as $user)
                    <div class="user-row" data-aos="zoom-in">
                        <img src="{{ $user['avatar'] }}" alt="avatar" class="user-avatar">
                        <div class="user-info">
                            <a href="{{ route('user.profile', $user['id']) }}">
                        <span class="name" style="color: {{ $user['is_admin'] ? '#966EBD' : 'black' }};">
                            {{ $user['name'] }}
                        </span>
                            </a>
                        </div>
                        <div class="user-score">{{ $user['count'] }}</div>
                    </div>
                @endforeach
            </div>
        </aside>

    </div>
</x-app-layout>
````

## File: app/Http/Controllers/SurveyController.php
````php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Survey;
use App\Models\Question;
use App\Models\QuestionOption;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use App\Models\SurveyEntry;
use App\Models\QuestionAnswer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Exports\SurveyRawSheet;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\User;
use App\Exports\SurveyFullExport;
use App\Exports\SurveySummarySheet;

class SurveyController extends Controller
{

    private function getUserStats(User $user)
    {
        $createdCount = $user->surveys()->count();

        $takenCount = SurveyEntry::where('user_id', $user->id)->distinct('survey_id')->count();

        $receivedCount = SurveyEntry::whereHas('survey', function ($q) use ($user) {
            $q->where('user_id', $user->id);
        })->count();

        return compact('createdCount', 'takenCount', 'receivedCount');
    }

    public function userProfile(User $user)
    {
        $isOwner = Auth::check() && Auth::id() === $user->id;

        $createdSurveys = $user->surveys()
            ->withCount('entries')
            ->where('is_blocked', false)
            ->when(!$isOwner, function($query) {
                $query->where('start_date', '<=', now());
                $query->where(function($q) {
                    $q->whereNull('end_date')
                        ->orWhere('is_infinite', true)
                        ->orWhere('end_date', '>', now());
                });
            })
            ->latest()
            ->paginate(5);


        return view('user.profile', [
            'user' => $user,
            'stats' => $this->getUserStats($user),
            'createdSurveys' => $createdSurveys,
        ]);



    }


    public function index(Request $request)
    {
        $query = Survey::query();

        $isMySurveys = $request->has('my') && Auth::check();

        if ($isMySurveys) {
            $query->where('user_id', Auth::id());
        } elseif (Auth::check()) {
            $query->where('user_id', '!=', Auth::id());
        }

        $query->where('is_blocked', false);


        if ($request->has('my')) {
            if (Auth::check()) {
                $query->where('user_id', Auth::id());
            } else {
                abort(403, 'Нужно авторизоваться');
            }
        }
        else {
            if (Auth::check()) {
                $query->whereIn('access_type', ['public', 'registered']);
            } else {
                $query->where('access_type', 'public');
            }

            $query->where('start_date', '<=', now());

            $query->where(function($q) {
                $q->whereNull('end_date')
                ->orWhere('is_infinite', true)
                ->orWhere('end_date', '>', now());
            });
        }

        if ($request->has('search')) {
            $query->where('title', 'like', '%' . $request->search . '%');
        }


        if ($request->has('filter') && $request->filter != 'all') {
            switch ($request->filter) {
                case 'today':
                    $query->whereDate('created_at', Carbon::today());
                    break;
                case 'yesterday':
                    $query->whereDate('created_at', Carbon::yesterday());
                    break;
                case 'week':
                    $query->whereBetween('created_at', [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()]);
                    break;
                case 'month':
                    $query->whereMonth('created_at', Carbon::now()->month);
                    break;
                case 'year':
                    $query->whereYear('created_at', Carbon::now()->year);
                    break;
            }
        }

        $sortOrder = $request->get('sort', 'new');
        $query->orderBy('created_at', $sortOrder == 'old' ? 'asc' : 'desc');


        $topUsersData = \App\Models\SurveyEntry::select('user_id', DB::raw('count(*) as total'))
            ->whereNotNull('user_id')
            ->groupBy('user_id')
            ->orderByDesc('total')
            ->limit(5)
            ->with('user')
            ->get();

        $topUsers = $topUsersData->map(function ($entry) {
            $user = $entry->user;

            $avatarPath = $user->avatar_path
                ? asset('storage/' . $user->avatar_path)
                : 'https://ui-avatars.com/api/?background=E6E6E6&color=000&name=' . urlencode($user->name);


            return [
                'id' => $user->id,
                'name' => $user->name,
                'count' => $entry->total,
                'is_admin' => $user->is_admin,
                'avatar' => $avatarPath,
            ];
        });

        $surveys = $query->paginate(6)->withQueryString();

        $completedSurveyIds = [];
        if (Auth::check()) {
            $completedSurveyIds = \App\Models\SurveyEntry::where('user_id', Auth::id())
                ->pluck('survey_id')
                ->toArray();
        } else {
            $completedSurveyIds = json_decode($request->cookie('completed_surveys', '[]'), true);
        }

        return view('surveys.index', compact('surveys', 'topUsers', 'completedSurveyIds'));
    }

    public function getLink($id)
    {
        $survey = Survey::findOrFail($id);

        if (Auth::id() !== $survey->user_id && !Auth::user()->is_admin) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        return response()->json([
            'link' => route('surveys.show', $survey->id)
        ]);
    }

    public function create(Request $request)
    {
        $survey = null;
        $surveyId = $request->query('edit');

        if ($surveyId) {
            $survey = Survey::with(['questions.options'])->findOrFail($surveyId);

            if (Auth::id() !== $survey->user_id && !(Auth::user() && Auth::user()->is_admin)) {
                abort(403, 'У вас нет прав для редактирования этого опроса.');
            }
        }

        return view('surveys.create', compact('survey'));
    }


    public function store(Request $request, Survey $survey = null)
    {
        $validatedData = $request->validate([
            'title' => 'required|string|max:255',
            'access_type' => 'required|in:public,registered,link',
            'start_date' => [
                'required',
                'date',
                'after_or_equal:today',
            ],

            'is_infinite' => 'boolean',
            'end_date' => [
                'nullable',
                'date',
                'after:start_date',
                'required_if:is_infinite,0',
            ],
            'questions' => 'required|array|min:1',
            'questions.*.title' => 'required|string|max:500',
            'questions.*.type' => 'required|in:single_choice,multiple_choice,dropdown,text_input,file_upload',
            'questions.*.is_required' => 'nullable',
            'questions.*.image' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'questions.*.image_deleted' => 'nullable|in:0,1',
            'questions.*.options' => 'nullable|array',
            'questions.*.options.*' => 'nullable|string|max:255',
        ], [
            'title.required' => 'Укажите название опроса.',
            'questions.required' => 'Добавьте хотя бы один вопрос в центральный блок.',
            'questions.min' => 'Добавьте хотя бы один вопрос в центральный блок.',
            'questions.*.image.image' => 'Загруженный файл должен быть изображением.',
            'questions.*.image.mimes' => 'Неверный формат изображения. Разрешены: jpeg, png, jpg, gif, svg.',
            'questions.*.title.required' => 'Заполните текст вопроса.',
            'questions.*.options.*.max' => 'Вариант ответа не должен превышать 255 символов.',
            'end_date.required_if' => 'Дата окончания обязательна, если опрос не является бессрочным.',
            'end_date.after' => 'Дата окончания должна быть позже даты начала.',
            'start_date.after_or_equal' => 'Дата начала опроса не может быть в прошлом.',
        ]);


        if ($survey && $survey->exists) {
            $id = $survey->id;

            if (Auth::id() !== $survey->user_id && !(Auth::user() && Auth::user()->is_admin)) {
                abort(403, 'У вас нет прав для обновления этого опроса.');
            }
            $survey->update([
                'title' => $request->title,
                'access_type' => $request->access_type,
                'start_date' => $request->start_date,
                'end_date' => $request->boolean('is_infinite') ? null : $request->end_date,
                'is_infinite' => $request->boolean('is_infinite'),
            ]);

        } else {
            $survey = Survey::create([
                'user_id' => Auth::id(),
                'title' => $request->title,
                'access_type' => $request->access_type,
                'start_date' => $request->start_date,
                'end_date' => $request->boolean('is_infinite') ? null : $request->end_date,
                'is_infinite' => $request->boolean('is_infinite'),
            ]);
            $id = $survey->id;
        }


        $incomingQuestionIds = [];
        $questionDataArray = $request->questions ?? [];

        foreach ($questionDataArray as $qData) {
            if (isset($qData['id'])) {
                $incomingQuestionIds[] = $qData['id'];
            }
        }

        $survey->questions()->whereNotIn('id', $incomingQuestionIds)->delete();

        $questionOrder = 0;
        foreach ($questionDataArray as $key => $qData) {

            $saveData = [
                'title' => $qData['title'],
                'type' => $qData['type'],
                'is_required' => isset($qData['is_required']),
                'order' => $questionOrder
            ];

            $question = null;

            if (isset($qData['id'])) {
                $question = \App\Models\Question::find($qData['id']);
            }

            $shouldDelete = isset($qData['image_deleted']) && $qData['image_deleted'] === '1';

            if ($shouldDelete) {
                if ($question && $question->image_path) {
                    Storage::disk('public')->delete($question->image_path);
                }
                $saveData['image_path'] = null;
            } elseif ($request->hasFile("questions.$key.image")) {

                if ($question && $question->image_path) {
                    Storage::disk('public')->delete($question->image_path);
                }

                $saveData['image_path'] = $request->file("questions.$key.image")->store('question_images', 'public');
            } elseif (!$question) {

                $saveData['image_path'] = null;
            }

            if ($question) {
                $question->update($saveData);
            } else {
                $question = $survey->questions()->create($saveData);
            }


            if (in_array($qData['type'], ['single_choice', 'multiple_choice', 'dropdown'])) {


                $question->options()->delete();

                if (isset($qData['options']) && is_array($qData['options'])) {

                    $optionsToCreate = [];
                    foreach ($qData['options'] as $optText) {
                        if (!empty($optText)) {
                            $optionsToCreate[] = ['option_text' => $optText];
                        }
                    }

                    $question->options()->createMany($optionsToCreate);
                }
            }

            $questionOrder++;
        }


        $redirect = redirect()->route('admin.surveys')->with('success', 'Опрос успешно обновлен!');
        if (!$request->route('survey')) {
            $redirect = redirect()->route('surveys.index')->with('success', 'Опрос успешно создан!');

            if ($survey->access_type === 'link') {
                $redirect->with('link', route('surveys.show', $survey->id));
            }
        }


        return $redirect;
    }

    private function getSurveyCookieKey(Survey $survey)
    {
        $unique_string = $survey->id . '_' . $survey->created_at->timestamp;
        return 'survey_completed_' . md5($unique_string);
    }

    public function show($id, Request $request)
    {
        $survey = Survey::with(['questions.options'])->findOrFail($id);

        if ($survey->start_date && $survey->start_date->isFuture()) {
            if (!Auth::check() || Auth::id() !== $survey->user_id) {
                abort(403, 'Этот опрос еще не начался. Дата начала: ' . $survey->start_date->format('d.m.Y'));
            }
        }


        if (!$survey->is_infinite && $survey->end_date && $survey->end_date->isPast()) {
            abort(403, 'Этот опрос завершен, так как наступила дата его окончания.');
        }

        $fromProfile = $request->query('from_profile');
        $queryParameters = $fromProfile ? ['from_profile' => 1] : [];

        if (Auth::check()) {
            $existingEntry = SurveyEntry::where('survey_id', $survey->id)
                ->where('user_id', Auth::id())
                ->first();

            if ($existingEntry) {
                $params = [
                    'entry_id' => $existingEntry->id
                ];

                if ($fromProfile) {
                    $params['from_profile'] = 1;
                }

                return redirect()->route('surveys.entry', $params)
                    ->with('warning', 'Вы уже прошли этот опрос.');
            }
        }

        if (!Auth::check()) {
            $guestKey = $this->getSurveyCookieKey($survey);
            $cookieValue = request()->cookie($guestKey);

            $completedArr = json_decode(request()->cookie('completed_surveys', '[]'), true);
            $isInArray = in_array($id, $completedArr);

            if (($cookieValue && $cookieValue !== '0') || $isInArray) {
                abort(403, 'Вы уже проходили этот опрос');
            }
        }

        if ($survey->access_type == 'registered' && !Auth::check()) {
            abort(403, 'Этот опрос доступен только авторизованным пользователям.');
        }

        $survey->increment('views');


        session(['survey_start_' . $id => now()]);

        if (Auth::id() === $survey->user_id) {
            abort(403, 'Вы не можете проходить собственный опрос.');
        }

        return view('surveys.show', compact('survey'));
    }


    public function storeAnswer(Request $request, $id)
    {
        $survey = Survey::with('questions')->findOrFail($id);

        $rules = [];
        $messages = [];
        $questions = $survey->questions->sortBy('order');

        foreach ($questions as $index => $question) {
            $questionNumber = $index + 1;
            $inputName = 'answers.' . $question->id;

            if ($question->is_required) {
                $rules[$inputName] = 'required';
                $messages["answers.{$question->id}.required"] = "Этот вопрос обязателен";
            }

            if ($question->type === 'file_upload') {

                $existingRule = $rules[$inputName] ?? '';
                $rules[$inputName] = array_filter(array_merge([$existingRule]));

                $messages["answers.{$question->id}.max"] = "Размер файла не должен превышать 2 МБ.";
            }

            if ($question->type === 'text_input') {
                $textRules = ['string', 'max:5000'];

                $existingRule = $rules[$inputName] ?? '';
                $rules[$inputName] = array_filter(array_merge([$existingRule], $textRules));

                $messages["answers.{$question->id}.max"] = "Текстовый ответ не должен превышать 5000 символов.";
            }
        }


        $request->validate($rules, $messages);


        /** * ❌ Защита от повторного прохождения для гостя */
        if (!Auth::check()) {
            $guestKey = $this->getSurveyCookieKey($survey);

            $cookieValue = request()->cookie($guestKey);

            if ($cookieValue && $cookieValue !== '0' && $cookieValue !== '') {
                abort(403, 'Вы уже проходили этот опрос');
            }
        }

        $duration = 0;

        if (session()->has('survey_start_' . $id)) {
            $startTime = \Carbon\Carbon::parse(session('survey_start_' . $id));
            // Округляем до целых секунд и приводим к int для совместимости с PostgreSQL
            $duration = (int) round(abs(now()->diffInSeconds($startTime)));
            session()->forget('survey_start_' . $id);
        }


        $entry = SurveyEntry::create([
            'survey_id' => $survey->id,
            'user_id' => Auth::check() ? Auth::id() : null,
            'duration'  => $duration
        ]);

        $validQuestionIds = $survey->questions->pluck('id')->toArray();

        if ($request->has('answers')) {
            foreach ($request->answers as $questionId => $answerValue) {


                if (!in_array((int) $questionId, $validQuestionIds, true)) {
                    continue;
                }


                if (is_array($answerValue)) {
                    foreach ($answerValue as $val) {
                        QuestionAnswer::create([
                            'survey_entry_id' => $entry->id,
                            'question_id'     => $questionId,
                            'value'           => $val
                        ]);
                    }
                }
                elseif ($request->hasFile("answers.$questionId")) {
                    $path = $request->file("answers.$questionId")
                        ->store('uploads', 'public');

                    QuestionAnswer::create([
                        'survey_entry_id' => $entry->id,
                        'question_id'     => $questionId,
                        'value'           => $path
                    ]);
                }

                else {
                    QuestionAnswer::create([
                        'survey_entry_id' => $entry->id,
                        'question_id'     => $questionId,
                        'value'           => $answerValue
                    ]);
                }
            }
        }


        if (Auth::check()) {
            return redirect()->route('surveys.entry', $entry->id)
                ->with('success', 'Ответы сохранены!');
        } else {
            $response = redirect()->route('surveys.index')
                ->with('success', 'Опрос успешно пройден!');

            $cookieName = $this->getSurveyCookieKey($survey);
            $response->withCookie(cookie($cookieName, '1', 525600));

            $completed = json_decode($request->cookie('completed_surveys', '[]'), true);
            if (!in_array($id, $completed)) {
                $completed[] = (int)$id;
                $response->withCookie(cookie()->make('completed_surveys', json_encode($completed), 525600));
            }
            return $response;
        }
    }

    public function mainPage(Request $request)
    {
        $totalSurveysCount = Survey::count();

        $lastMonth = Carbon::now()->subDays(30);

        $topUserIds = SurveyEntry::select('user_id', DB::raw('count(distinct survey_id) as taken_count'))
            ->whereNotNull('user_id')
            ->where('created_at', '>=', $lastMonth)
            ->groupBy('user_id')
            ->orderByDesc('taken_count')
            ->limit(5)
            ->pluck('user_id')
            ->toArray();



        $topUsersData = User::whereIn('id', $topUserIds)
            ->get()
            ->keyBy('id');

        $topUsers = [];
        $entryCounts = SurveyEntry::select('user_id', DB::raw('count(distinct survey_id) as count'))
            ->whereIn('user_id', $topUserIds)
            ->where('created_at', '>=', $lastMonth)
            ->groupBy('user_id')
            ->get()
            ->keyBy('user_id');

        foreach ($topUserIds as $userId) {
            $user = $topUsersData->get($userId);
            if ($user) {
                $count = $entryCounts->get($userId)->count ?? 0;

                $avatarPath = $user->avatar_path
                    ? asset('storage/' . $user->avatar_path)
                    : 'https://ui-avatars.com/api/?background=E6E6E6&color=000&name=' . urlencode($user->name);

                $topUsers[] = [
                    'id' => $user->id,
                    'name' => $user->name,
                    'is_admin' => $user->is_admin ?? false,
                    'count' => $count,
                    'avatar' => $avatarPath
                ];
            }
        }



        return view('main_page', [
            'totalSurveysCount' => $totalSurveysCount,
            'topUsers' => $topUsers,
        ]);
    }


    public function showEntry($entryId)
    {
        $entry = SurveyEntry::with(['answers.question', 'survey'])->findOrFail($entryId);

        if (Auth::id() !== $entry->user_id && Auth::id() !== $entry->survey->user_id) {
            abort(403);
        }

        return view('surveys.entry', compact('entry'));
    }

    public function results($id)
    {
        $user = Auth::user();
        $survey = Survey::with(['questions.answers', 'entries'])->findOrFail($id);
        $isCreator = (Auth::id() === $survey->user_id);
        $isAdmin = $user->is_admin;


        if (!$isAdmin && !$isCreator) {

            if ($survey->access_type === 'public') {
            }
            elseif ($survey->access_type === 'registered' && Auth::check()) {
            }
            else {
                abort(403, 'Нет доступа к результатам опроса');
            }
        }



        $stats = [];

        $shouldSeeStats = $isCreator || Auth::user()->is_admin;

        if ($shouldSeeStats) {
            $stats['total_entries'] = $survey->entries()->count();

            $totalViews = $survey->views;

            $stats['completion_rate'] =
                $totalViews > 0
                    ? round(($stats['total_entries'] / $totalViews) * 100, 1) . '%'
                    : '0%';

            $rawActivity = $survey->entries()
                ->select(DB::raw('DATE(created_at) as date'), DB::raw('count(*) as count'))
                ->groupBy('date')
                ->pluck('count', 'date')
                ->toArray();


            $startDate = $survey->start_date->startOfDay();


            $latestEntryDate = $rawActivity
                ? \Carbon\Carbon::parse(array_key_last($rawActivity))->endOfDay()
                : $startDate;

            $periodEnd = \Carbon\Carbon::now()->endOfDay();
            if ($latestEntryDate->greaterThan($periodEnd)) {
                $periodEnd = $latestEntryDate;
            }


            $period = \Carbon\CarbonPeriod::create($startDate, '1 day', $periodEnd);


            $stats['activity'] = [];
            foreach ($period as $date) {
                $dateString = $date->format('Y-m-d');
                $count = $rawActivity[$dateString] ?? 0;

                $stats['activity'][] = [
                    'date' => $date->format('d.m.Y'),
                    'count' => $count,
                ];
            }


            $stats['activity_labels'] = array_column($stats['activity'], 'date');
            $stats['activity_data'] = array_column($stats['activity'], 'count');

            $stats['peak_dates'] = [];
            $stats['peak_counts'] = [];

            foreach ($period as $date) {
                $dateString = $date->format('Y-m-d');
                $displayDate = $date->format('d.m');

                $stats['peak_dates'][] = $displayDate;
                $stats['peak_counts'][] = $rawActivity[$dateString] ?? 0;
            }

            $avgSeconds = $survey->entries()->avg('duration');
            $stats['avg_time'] = $avgSeconds ? gmdate("i:s", intval($avgSeconds)) : '00:00';
        }


        $chartsData = [];

        foreach ($survey->questions as $question) {

            if (!in_array($question->type, ['single_choice', 'multiple_choice', 'dropdown'])) {
                continue;
            }

            $optionMap = $question->options->pluck('option_text', 'id')->toArray();

            $counts = [];
            $labels = [];

            foreach ($question->options as $option) {
                $counts[$option->id] = 0;
                $labels[$option->id] = $option->option_text;
            }

            $totalSelections = 0;

            foreach ($question->answers as $answer) {
                $optionId = (int) $answer->value;

                if (isset($counts[$optionId])) {
                    $counts[$optionId]++;
                    $totalSelections++;
                }
            }

            $chartLabels = array_values($labels);
            $chartData   = array_values($counts);

            $percent = $totalSelections > 0
                ? array_map(fn($c) => round(($c / $totalSelections) * 100, 1), $chartData)
                : array_fill(0, count($chartData), 0);

            $chartsData[$question->id] = [
                'labels'  => $chartLabels,
                'data'    => $chartData,
                'percent' => $percent,
            ];


        }
        return view('surveys.results', compact(
            'survey',
            'stats',
            'chartsData',
            'isCreator'
        ));

    }
    public function destroy($id)
    {
        $survey = Survey::findOrFail($id);


        if (Auth::id() !== $survey->user_id && Auth::user()->role !== 'admin') {
            abort(403, 'У вас нет прав на удаление этого опроса.');
        }




        foreach ($survey->questions as $question) {
            if ($question->image_path) {
                Storage::disk('public')->delete($question->image_path);
            }
        }


        $fileAnswers = QuestionAnswer::whereHas('question', function ($query) {
            $query->where('type', 'file_upload');
        })
            ->whereIn('survey_entry_id', $survey->entries->pluck('id'))
            ->get();

        foreach ($fileAnswers as $answer) {
            Storage::disk('public')->delete($answer->value);
        }

        $survey->delete();



        return redirect()->back()->with('success', 'Опрос успешно удален');
    }

    public function downloadAnswer($answerId)
    {
        $answer = QuestionAnswer::with('question.survey')->findOrFail($answerId);

        if (Auth::id() !== $answer->question->survey->user_id && !(Auth::user() && Auth::user()->is_admin)) {
            abort(403);
        }

        return Storage::disk('public')->download($answer->value);
    }

    public function export($id, $format)
    {
        $survey = Survey::findOrFail($id);

        if (Auth::id() !== $survey->user_id && !Auth::user()->is_admin) {
            abort(403);
        }

        $fileName = 'results_survey_' . $survey->id;

        switch ($format) {
            case 'csv':
            case 'xlsx':
                return Excel::download(new SurveyFullExport($id), $fileName . '.' . $format);

            case 'pdf':
                $summaryExporter = new SurveySummarySheet($id);
                $pdfData = $summaryExporter->collection();
                $pdf = Pdf::loadView('surveys.export_pdf', [
                    'survey' => $survey,
                    'summaryData' => $pdfData
                ]);
                return $pdf->download($fileName . '.pdf');

            case 'json':
                $data = Survey::with(['questions.answers'])->findOrFail($id);
                return response()->json($data);

            default:
                return redirect()->back();
        }
    }
}
````

## File: resources/css/app.css
````css
@import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');

:root {
    /* Главные акцентные цвета проекта */
    --brand-purple: #966EBD;
    --brand-purple-dark: #7B4FA6;
    --brand-purple-deep: #5E3587;
    --brand-purple-light: rgba(150, 110, 189, 0.14);
    --brand-purple-border: rgba(150, 110, 189, 0.32);

    --brand-yellow: #FFC26D;
    --brand-yellow-dark: #F2A83B;
    --brand-yellow-light: rgba(255, 194, 109, 0.25);
    --brand-yellow-border: rgba(255, 194, 109, 0.6);

    /* Цвета текста и статусов */
    --text-primary: #1E192B;
    --text-secondary: #5E5673;
    --text-muted: #8E86A3;
    --color-danger: #E5484D;
    --color-danger-light: rgba(229, 72, 77, 0.12);
    --color-success: #30A46C;
    --color-success-light: rgba(48, 164, 108, 0.14);

    /* Обновленные токены глассморфизма (больше прозрачности + воздушность) */
    --bg-base: #F4F1FA;
    --glass-surface: rgba(255, 255, 255, 0.42);
    --glass-surface-strong: rgba(255, 255, 255, 0.56);
    --glass-surface-hover: rgba(255, 255, 255, 0.72);
    --glass-border: rgba(255, 255, 255, 0.78);
    --glass-shadow: 0 10px 30px -6px rgba(86, 57, 117, 0.07), 0 2px 8px -2px rgba(86, 57, 117, 0.04), inset 0 1px 1px rgba(255, 255, 255, 0.85);
    --glass-shadow-hover: 0 18px 42px -8px rgba(86, 57, 117, 0.14), 0 4px 14px -2px rgba(86, 57, 117, 0.06), inset 0 1px 1px rgba(255, 255, 255, 0.95);
    --glass-blur: blur(12px);

    /* Скругления и плавные кривые анимаций */
    --radius-sm: 11px;
    --radius-md: 16px;
    --radius-lg: 22px;
    --radius-xl: 28px;
    --radius-pill: 9999px;
    --ease-spring: cubic-bezier(0.22, 1, 0.36, 1);
    --transition-fast: background-color 0.25s var(--ease-spring),
    border-color 0.25s var(--ease-spring),
    color 0.25s var(--ease-spring),
    box-shadow 0.3s var(--ease-spring),
    transform 0.3s var(--ease-spring),
    opacity 0.25s var(--ease-spring);
}

/* ==========================================================================
   БАЗОВЫЕ СТИЛИ И ПРОИЗВОДИТЕЛЬНЫЙ AMBIENT-ФОН (БЕЗ ТОРМОЗОВ GPU)
   ========================================================================== */
*, *::before, *::after {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    background-color: var(--bg-base);
    /* Многослойный мягкий градиент вместо тяжелого filter: blur(90px) */
    background-image:
        radial-gradient(circle at 12% 10%, rgba(150, 110, 189, 0.26) 0%, rgba(150, 110, 189, 0.08) 28%, transparent 55%),
        radial-gradient(circle at 88% 18%, rgba(255, 194, 109, 0.32) 0%, rgba(255, 194, 109, 0.1) 26%, transparent 52%),
        radial-gradient(circle at 82% 88%, rgba(150, 110, 189, 0.22) 0%, rgba(255, 194, 109, 0.15) 30%, transparent 58%),
        radial-gradient(circle at 18% 82%, rgba(255, 194, 109, 0.2) 0%, transparent 45%);
    background-attachment: fixed;
    color: var(--text-primary);
    line-height: 1.5;
    min-height: 100vh;
    overflow-x: hidden;
    -webkit-font-smoothing: antialiased;
}

a {
    color: inherit;
    text-decoration: none;
    transition: var(--transition-fast);
}

ul {
    list-style: none;
}

.wrapper {
    max-width: 1440px;
    margin: 20px auto;
    padding: 0 28px;
    display: flex;
    flex-direction: column;
    min-height: calc(100vh - 40px);
}

main {
    flex: 1;
    margin: 28px 0;
    animation: pageFadeIn 0.45s var(--ease-spring) both;
}

/* Плавные ключевые кадры */
@keyframes pageFadeIn {
    from {
        opacity: 0;
        transform: translateY(8px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes floatSlow {
    0%, 100% { transform: translateY(0px) rotate(0deg); }
    50% { transform: translateY(-6px) rotate(1.5deg); }
}

@keyframes pulseGlow {
    0%, 100% { box-shadow: 0 4px 14px rgba(150, 110, 189, 0.32); }
    50% { box-shadow: 0 6px 22px rgba(150, 110, 189, 0.52); }
}

/* ==========================================================================
   НАВИГАЦИЯ (GLASS NAVBAR)
   ========================================================================== */
.glass-navbar {
    background: var(--glass-surface-strong);
    backdrop-filter: var(--glass-blur);
    -webkit-backdrop-filter: var(--glass-blur);
    border: 1px solid var(--glass-border);
    border-radius: var(--radius-lg);
    box-shadow: var(--glass-shadow);
    padding: 0 28px;
    height: 74px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 24px;
    position: sticky;
    top: 14px;
    z-index: 100;
    transition: var(--transition-fast);
}

.glass-navbar:hover {
    background: rgba(255, 255, 255, 0.66);
}

.nav-brand {
    display: flex;
    align-items: center;
    gap: 12px;
    font-weight: 800;
    font-size: 1.35rem;
    color: var(--brand-purple-dark);
    letter-spacing: -0.02em;
}

.nav-brand svg {
    transition: transform 0.35s var(--ease-spring);
}

.nav-brand:hover svg {
    transform: scale(1.08) rotate(-4deg);
}

.nav-links {
    display: flex;
    align-items: center;
    gap: 28px;
    height: 100%;
}

.nav-item {
    position: relative;
    height: 100%;
    display: flex;
    align-items: center;
    font-weight: 600;
    font-size: 0.95rem;
    color: var(--text-secondary);
    padding: 0 6px;
    transition: var(--transition-fast);
}

.nav-item::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 50%;
    width: 0;
    height: 3.5px;
    background: linear-gradient(90deg, var(--brand-purple), var(--brand-yellow));
    border-radius: 4px 4px 0 0;
    transform: translateX(-50%);
    transition: width 0.3s var(--ease-spring);
}

.nav-item:hover {
    color: var(--brand-purple-dark);
}

.nav-item:hover::after {
    width: 60%;
}

.nav-item.active {
    color: var(--brand-purple-dark);
    font-weight: 700;
}

.nav-item.active::after {
    width: 100%;
}

.nav-right {
    display: flex;
    align-items: center;
    gap: 12px;
}

.user-pill {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 5px 14px 5px 6px;
    background: rgba(255, 255, 255, 0.55);
    border: 1px solid var(--brand-purple-border);
    border-radius: var(--radius-pill);
    font-weight: 600;
    font-size: 0.92rem;
    color: var(--text-primary);
    transition: var(--transition-fast);
}

.user-pill:hover {
    background: rgba(255, 255, 255, 0.9);
    border-color: var(--brand-purple);
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(150, 110, 189, 0.15);
}

.user-pill img {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid var(--brand-yellow);
}

/* ==========================================================================
   КНОПКИ И БЕЙДЖИ (.nav-link1, .nav-link2, .btn-danger, .badge)
   ========================================================================== */
.nav-link1,
.btn-primary {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    background: linear-gradient(135deg, var(--brand-purple) 0%, var(--brand-purple-dark) 100%);
    color: #ffffff !important;
    font-weight: 600;
    font-size: 0.9rem;
    padding: 10px 20px;
    border-radius: var(--radius-sm);
    border: 1px solid rgba(255, 255, 255, 0.3);
    box-shadow: 0 4px 14px rgba(150, 110, 189, 0.3);
    cursor: pointer;
    transition: var(--transition-fast);
    text-decoration: none;
    white-space: nowrap;
}

.nav-link1:hover,
.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 22px rgba(150, 110, 189, 0.45);
    filter: brightness(1.05);
}

.nav-link1:active,
.btn-primary:active {
    transform: translateY(0);
}

.nav-link2 {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    background: rgba(255, 255, 255, 0.58);
    color: var(--brand-purple-dark) !important;
    font-weight: 600;
    font-size: 0.9rem;
    padding: 10px 20px;
    border-radius: var(--radius-sm);
    border: 1.5px solid var(--brand-purple-border);
    box-shadow: 0 2px 8px rgba(86, 57, 117, 0.04);
    cursor: pointer;
    transition: var(--transition-fast);
    text-decoration: none;
    white-space: nowrap;
}

.nav-link2:hover {
    background: rgba(255, 255, 255, 0.88);
    border-color: var(--brand-purple);
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(150, 110, 189, 0.14);
}

.btn-danger-glass {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    background: var(--color-danger-light);
    color: var(--color-danger) !important;
    font-weight: 600;
    font-size: 0.88rem;
    padding: 9px 16px;
    border-radius: var(--radius-sm);
    border: 1.5px solid rgba(229, 72, 77, 0.3);
    cursor: pointer;
    transition: var(--transition-fast);
    white-space: nowrap;
}

.btn-danger-glass:hover {
    background: var(--color-danger);
    color: #fff !important;
    border-color: var(--color-danger);
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(229, 72, 77, 0.3);
}

.badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 12px;
    border-radius: 8px;
    font-size: 0.8rem;
    font-weight: 700;
    background: var(--brand-yellow);
    color: #3E2705;
    box-shadow: 0 2px 10px rgba(255, 194, 109, 0.45);
}

.badge-purple {
    background: var(--brand-purple-light);
    color: var(--brand-purple-dark);
    border: 1px solid var(--brand-purple-border);
    box-shadow: none;
}

.badge-success {
    background: var(--color-success-light);
    color: var(--color-success);
    border: 1px solid rgba(48, 164, 108, 0.3);
    padding: 5px 12px;
    border-radius: 8px;
    font-size: 0.82rem;
    font-weight: 700;
}

.badge-blocked {
    background: var(--brand-purple-light);
    color: var(--brand-purple-dark);
    border: 1px solid var(--brand-purple-border);
    padding: 5px 12px;
    border-radius: 8px;
    font-size: 0.82rem;
    font-weight: 700;
}

/* ==========================================================================
   ФОРМЫ, ИНПУТЫ И СКРЫТИЕ СИСТЕМНОГО INPUT[TYPE="FILE"] В КОНСТРУКТОРЕ
   ========================================================================== */
input[type="text"],
input[type="email"],
input[type="password"],
input[type="datetime-local"],
select,
textarea,
.admin-input,
.search-input,
.form-control {
    width: 100%;
    padding: 11px 16px;
    font-family: inherit;
    font-size: 0.94rem;
    color: var(--text-primary);
    background: rgba(255, 255, 255, 0.65);
    border: 1.5px solid rgba(150, 110, 189, 0.25);
    border-radius: var(--radius-sm);
    outline: none;
    transition: var(--transition-fast);
}

input:focus,
select:focus,
textarea:focus {
    background: rgba(255, 255, 255, 0.95);
    border-color: var(--brand-purple);
    box-shadow: 0 0 0 4px rgba(150, 110, 189, 0.15);
}

/* Полностью убираем "Выберите файл / файл не выбран" в карточках конструктора опроса */
#survey-builder input[type="file"],
.question-block input[type="file"],
.drop-zone input[type="file"] {
    display: none !important;
    visibility: hidden !important;
    width: 0 !important;
    height: 0 !important;
    position: absolute !important;
    opacity: 0 !important;
    pointer-events: none !important;
}

.input-error {
    border-color: var(--color-danger) !important;
    background: rgba(229, 72, 77, 0.06) !important;
}

.error-msg,
.error-message {
    color: var(--color-danger);
    font-size: 0.84rem;
    font-weight: 600;
    margin-top: 6px;
}

/* Кастомные Radio и Checkbox */
input[type="radio"],
input[type="checkbox"] {
    appearance: none;
    -webkit-appearance: none;
    width: 20px;
    height: 20px;
    border: 2px solid var(--brand-purple);
    background: rgba(255, 255, 255, 0.8);
    display: inline-grid;
    place-content: center;
    cursor: pointer;
    transition: var(--transition-fast);
    flex-shrink: 0;
}

input[type="radio"] {
    border-radius: 50%;
}

input[type="radio"]::before {
    content: "";
    width: 10px;
    height: 10px;
    border-radius: 50%;
    transform: scale(0);
    transition: 0.2s transform var(--ease-spring);
    background-color: var(--brand-yellow-dark);
}

input[type="radio"]:checked {
    border-color: var(--brand-yellow-dark);
    box-shadow: 0 0 0 3px var(--brand-yellow-light);
}

input[type="radio"]:checked::before {
    transform: scale(1);
}

input[type="checkbox"] {
    border-radius: 6px;
}

input[type="checkbox"]::before {
    content: "";
    width: 11px;
    height: 11px;
    transform: scale(0);
    transition: 0.18s transform var(--ease-spring);
    box-shadow: inset 1em 1em #fff;
    clip-path: polygon(14% 44%, 0 65%, 50% 100%, 100% 16%, 80% 0%, 43% 62%);
}

input[type="checkbox"]:checked {
    background-color: var(--brand-yellow-dark);
    border-color: var(--brand-yellow-dark);
    box-shadow: 0 2px 8px rgba(255, 194, 109, 0.5);
}

input[type="checkbox"]:checked::before {
    transform: scale(1);
}

/* ==========================================================================
   СТЕКЛЯННЫЕ КАРТОЧКИ И КОНТЕЙНЕРЫ (УВЕЛИЧЕННАЯ ПРОЗРАЧНОСТЬ + ПЛАВНОСТЬ)
   ========================================================================== */
.survey-card,
.question-card,
.stat-card,
.chart-card,
.export-card,
.profile-stat-card,
.sidebar-left,
.sidebar-right,
.sidebar-menu,
.top-users-card,
.builder-header-bar {
    background: var(--glass-surface-strong);
    backdrop-filter: var(--glass-blur);
    -webkit-backdrop-filter: var(--glass-blur);
    border: 1px solid var(--glass-border);
    border-radius: var(--radius-lg);
    padding: 24px;
    box-shadow: var(--glass-shadow);
    transition: var(--transition-fast);
}

.survey-card:hover,
.question-card:hover,
.stat-card:hover,
.chart-card:hover {
    background: var(--glass-surface-hover);
    border-color: var(--brand-purple-border);
    box-shadow: var(--glass-shadow-hover);
    transform: translateY(-3px);
}

/* ==========================================================================
   КОНСТРУКТОР ОПРОСОВ (CREATE / EDIT SURVEY)
   ========================================================================== */
.builder-header-bar {
    padding: 18px 28px;
    margin-bottom: 24px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
}

.builder-header-title {
    display: flex;
    align-items: center;
    gap: 14px;
}

.builder-header-title h1 {
    font-size: 1.45rem;
    font-weight: 800;
}

.builder-container {
    display: grid;
    grid-template-columns: 260px 1fr 310px;
    gap: 24px;
    align-items: start;
}

.sidebar-left h3,
.sidebar-right h3 {
    font-size: 1.05rem;
    font-weight: 700;
    margin-bottom: 6px;
}

.sidebar-left .hint {
    font-size: 0.83rem;
    color: var(--text-muted);
    margin-bottom: 16px;
}

#tools-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.tool-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 12px 16px;
    background: rgba(255, 255, 255, 0.55);
    border: 1.5px solid var(--brand-purple-border);
    border-radius: var(--radius-sm);
    font-weight: 600;
    font-size: 0.92rem;
    color: var(--text-primary);
    cursor: grab;
    transition: var(--transition-fast);
    user-select: none;
}

.tool-item::before {
    content: '⊕';
    color: var(--brand-purple);
    font-weight: 800;
    font-size: 1.1rem;
    transition: transform 0.25s var(--ease-spring);
}

.tool-item:hover {
    background: rgba(255, 255, 255, 0.9);
    border-color: var(--brand-purple);
    transform: translateX(5px);
    box-shadow: 0 6px 16px rgba(150, 110, 189, 0.16);
}

.tool-item:hover::before {
    transform: rotate(90deg) scale(1.15);
}

.drop-zone {
    min-height: 520px;
    background: var(--glass-surface);
    backdrop-filter: var(--glass-blur);
    -webkit-backdrop-filter: var(--glass-blur);
    border: 2px dashed var(--brand-purple-border);
    border-radius: var(--radius-lg);
    padding: 24px;
    display: flex;
    flex-direction: column;
    gap: 18px;
    box-shadow: var(--glass-shadow);
    transition: var(--transition-fast);
}

.empty-state {
    margin: auto;
    text-align: center;
    color: var(--text-muted);
    font-weight: 600;
    font-size: 1.05rem;
    padding: 60px 20px;
}

.question-block {
    background: rgba(255, 255, 255, 0.68);
    border: 1.5px solid var(--brand-purple-border);
    border-radius: var(--radius-md);
    padding: 22px;
    box-shadow: 0 8px 24px rgba(150, 110, 189, 0.07);
    transition: background-color 0.25s ease, border-color 0.25s ease, box-shadow 0.25s ease;
    position: relative;
    animation: pageFadeIn 0.3s var(--ease-spring) both;
}

.question-block:hover,
.question-block:focus-within {
    background: rgba(255, 255, 255, 0.88);
    border-color: var(--brand-purple);
    box-shadow: 0 12px 28px rgba(150, 110, 189, 0.15);
}

.question-number {
    font-weight: 800;
    font-size: 1.05rem;
    color: var(--brand-purple-dark);
    display: inline-block;
    margin-bottom: 12px;
}

.setting-group {
    margin-bottom: 18px;
}

.setting-group label {
    display: block;
    font-size: 0.88rem;
    font-weight: 700;
    color: var(--text-secondary);
    margin-bottom: 6px;
}

/* ==========================================================================
   АДМИН-ПАНЕЛЬ (РОВНАЯ СЕТКА, ПОИСК В ОДНУ СТРОКУ, КНОПКИ В РЯД)
   ========================================================================== */
.admin-container {
    max-width: 1240px;
    margin: 0 auto;
    display: flex;
    flex-direction: column;
    gap: 22px;
}

.admin-header-bar {
    background: var(--glass-surface-strong);
    backdrop-filter: var(--glass-blur);
    -webkit-backdrop-filter: var(--glass-blur);
    border: 1px solid var(--glass-border);
    border-radius: var(--radius-lg);
    padding: 20px 28px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 16px;
    box-shadow: var(--glass-shadow);
}

.admin-header-bar h1 {
    font-size: 1.5rem;
    font-weight: 800;
    margin: 0;
}

.admin-nav {
    display: inline-flex;
    gap: 8px;
    background: rgba(255, 255, 255, 0.5);
    padding: 6px;
    border-radius: var(--radius-md);
    border: 1px solid var(--brand-purple-border);
}

.admin-nav a {
    padding: 9px 22px;
    border-radius: var(--radius-sm);
    font-weight: 700;
    font-size: 0.92rem;
    color: var(--text-secondary);
    transition: var(--transition-fast);
}

.admin-nav a:hover {
    color: var(--brand-purple-dark);
    background: rgba(150, 110, 189, 0.08);
}

.admin-nav a.active {
    background: linear-gradient(135deg, var(--brand-purple), var(--brand-purple-dark));
    color: #fff;
    box-shadow: 0 4px 12px rgba(150, 110, 189, 0.3);
}

/* Форма поиска админки строго в одну линию */
.admin-search-form {
    background: var(--glass-surface-strong);
    backdrop-filter: var(--glass-blur);
    -webkit-backdrop-filter: var(--glass-blur);
    border: 1px solid var(--glass-border);
    border-radius: var(--radius-md);
    padding: 14px 20px;
    display: flex;
    align-items: center;
    gap: 12px;
    box-shadow: var(--glass-shadow);
}

.admin-search-form .admin-input {
    flex: 1;
    margin: 0;
}

.admin-table-wrapper {
    background: var(--glass-surface-strong);
    backdrop-filter: var(--glass-blur);
    -webkit-backdrop-filter: var(--glass-blur);
    border: 1px solid var(--glass-border);
    border-radius: var(--radius-lg);
    overflow: hidden;
    box-shadow: var(--glass-shadow);
}

.admin-table {
    width: 100%;
    border-collapse: collapse;
}

.admin-table th,
.admin-table td {
    padding: 16px 22px;
    text-align: left;
    vertical-align: middle;
    border-bottom: 1px solid rgba(150, 110, 189, 0.14);
}

.admin-table tbody tr {
    transition: background-color 0.2s ease;
}

.admin-table tbody tr:hover {
    background: rgba(255, 255, 255, 0.45);
}

.admin-table tbody tr:last-child td {
    border-bottom: none;
}

.admin-table th {
    background: rgba(150, 110, 189, 0.12);
    font-weight: 800;
    color: var(--brand-purple-dark);
    font-size: 0.82rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

/* Горизонтальный ряд кнопок действий в таблице админа */
.admin-actions-cell {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 8px;
    flex-wrap: nowrap;
}

.admin-actions-cell form {
    margin: 0;
    display: inline-flex;
}

.admin-actions-cell .nav-link1,
.admin-actions-cell .nav-link2,
.admin-actions-cell .btn-danger-glass {
    padding: 8px 14px;
    font-size: 0.85rem;
}

/* ==========================================================================
   СПИСОК ОПРОСОВ (INDEX), ПРОХОЖДЕНИЕ (SHOW), РЕЗУЛЬТАТЫ (RESULTS)
   ========================================================================== */
.page-grid {
    display: grid;
    grid-template-columns: 240px 1fr 300px;
    gap: 24px;
    align-items: start;
}

.sidebar-menu {
    display: flex;
    flex-direction: column;
    gap: 8px;
    padding: 16px;
}

.sidebar-link {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 16px;
    border-radius: var(--radius-sm);
    font-weight: 600;
    font-size: 0.95rem;
    color: var(--text-secondary);
    transition: var(--transition-fast);
}

.sidebar-link:hover {
    background: rgba(150, 110, 189, 0.1);
    color: var(--brand-purple-dark);
    transform: translateX(3px);
}

.sidebar-link.active {
    background: linear-gradient(90deg, rgba(150, 110, 189, 0.22) 0%, rgba(255, 194, 109, 0.18) 100%);
    color: var(--brand-purple-dark);
    font-weight: 700;
    border-left: 4px solid var(--brand-purple);
}

.filter-bar {
    background: var(--glass-surface-strong);
    backdrop-filter: var(--glass-blur);
    -webkit-backdrop-filter: var(--glass-blur);
    border: 1px solid var(--glass-border);
    border-radius: var(--radius-md);
    padding: 16px 20px;
    margin-bottom: 20px;
    display: grid;
    grid-template-columns: 1fr auto 170px 170px;
    gap: 12px;
    align-items: center;
    box-shadow: var(--glass-shadow);
}

.surveys-list {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.survey-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 16px;
}

.survey-header h3 {
    font-size: 1.2rem;
    font-weight: 700;
    margin-bottom: 8px;
}

.survey-header h3 a:hover {
    color: var(--brand-purple);
}

.survey-actions {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-top: 16px;
    border-top: 1px solid rgba(150, 110, 189, 0.14);
}

.survey-actions > div {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

.survey-date {
    font-size: 0.85rem;
    font-weight: 600;
    color: var(--text-muted);
}

.top-users-card h4 {
    font-size: 1.1rem;
    font-weight: 800;
}

.top-users-card .subtitle {
    font-size: 0.82rem;
    color: var(--text-muted);
    margin-bottom: 16px;
}

.user-row {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px 12px;
    border-radius: var(--radius-sm);
    background: rgba(255, 255, 255, 0.5);
    border: 1px solid rgba(150, 110, 189, 0.14);
    margin-bottom: 10px;
    transition: var(--transition-fast);
}

.user-row:hover {
    background: rgba(255, 255, 255, 0.88);
    border-color: var(--brand-purple-border);
    transform: translateX(4px);
}

.user-avatar {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid var(--brand-purple);
}

.user-info {
    flex: 1;
    font-weight: 600;
    font-size: 0.92rem;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.user-score {
    background: var(--brand-yellow);
    color: #3E2705;
    font-weight: 800;
    font-size: 0.85rem;
    padding: 4px 10px;
    border-radius: var(--radius-pill);
}

.question-container {
    max-width: 920px;
    margin: 0 auto;
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.options-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 12px;
}

.option-item label {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 16px;
    background: rgba(255, 255, 255, 0.58);
    border: 1.5px solid rgba(150, 110, 189, 0.22);
    border-radius: var(--radius-sm);
    font-weight: 500;
    cursor: pointer;
    transition: var(--transition-fast);
}

.option-item label:hover {
    background: rgba(255, 255, 255, 0.92);
    border-color: var(--brand-purple);
    transform: translateY(-1px);
}

.results-container {
    display: flex;
    flex-direction: column;
    gap: 24px;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
}

.stat-card h3 {
    font-size: 2.1rem;
    font-weight: 800;
    color: var(--brand-purple-dark);
    margin-bottom: 4px;
}

.stat-card-wide {
    grid-column: 1 / -1;
}

.results-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 24px;
}

.chart-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    margin-bottom: 18px;
}

.chart-select {
    width: auto;
    min-width: 150px;
    padding: 8px 12px;
}

.text-answers-list,
.file-answers-list {
    max-height: 250px;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
    gap: 10px;
    padding-right: 6px;
}

.text-answer-item,
.file-answer-item {
    background: rgba(255, 255, 255, 0.62);
    border: 1px solid rgba(150, 110, 189, 0.2);
    border-radius: var(--radius-sm);
    padding: 12px 16px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
}

.export-card {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-weight: 700;
}

.export-card > div {
    display: flex;
    gap: 12px;
}

.main-container {
    background: var(--glass-surface-strong);
    backdrop-filter: var(--glass-blur);
    -webkit-backdrop-filter: var(--glass-blur);
    border: 1px solid var(--glass-border);
    border-radius: var(--radius-xl);
    padding: 36px 42px;
    box-shadow: var(--glass-shadow);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 28px;
    transition: var(--transition-fast);
}

.main-container:hover {
    background: var(--glass-surface-hover);
    box-shadow: var(--glass-shadow-hover);
}

.main-container svg {
    animation: floatSlow 5s ease-in-out infinite;
}

.profile-wrapper {
    max-width: 1100px;
    margin: 0 auto;
    display: flex;
    flex-direction: column;
    gap: 22px;
}

.profile-stat-card {
    display: flex;
    align-items: center;
    gap: 22px;
}

.profile-stat-card img {
    width: 96px;
    height: 96px;
    border-radius: 50%;
    object-fit: cover;
    border: 3px solid var(--brand-yellow);
    box-shadow: 0 6px 18px rgba(150, 110, 189, 0.2);
}

.stats-container {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
}

.stats-container .profile-stat-card {
    flex-direction: column;
    justify-content: center;
    text-align: center;
    gap: 6px;
}

.stat-number {
    font-size: 2.2rem;
    font-weight: 800;
    color: var(--brand-purple-dark);
}

.form-container2 {
    max-width: 460px;
    margin: 40px auto;
    background: var(--glass-surface-strong);
    backdrop-filter: var(--glass-blur);
    -webkit-backdrop-filter: var(--glass-blur);
    border: 1.5px solid var(--glass-border);
    border-radius: var(--radius-xl);
    padding: 36px;
    box-shadow: var(--glass-shadow-hover);
}

.form-container2 form > div {
    margin-bottom: 18px;
}

.form-container2 label {
    display: block;
    font-weight: 600;
    font-size: 0.9rem;
    margin-bottom: 6px;
}

.pagination-wrapper {
    margin-top: 24px;
    display: flex;
    justify-content: center;
}

.pagination-mobile {
    display: none;
}

/* ==========================================================================
   ЗАГОТОВКИ ДЛЯ АДАПТИВА (MEDIA QUERIES PLACEHOLDERS)
   ========================================================================== */
@media (max-width: 1200px) {
    /* TODO: Адаптив для экранов <= 1200px */
}

@media (max-width: 992px) {
    /* TODO: Адаптив сетки конструктора (.builder-container) и каталога (.page-grid) */
}

@media (max-width: 768px) {
    /* TODO: Адаптив навигации (.glass-navbar), карточек и таблиц */
}

@media (max-width: 480px) {
    /* TODO: Компактный вид для мобильных экранов <= 480px */
}
````
