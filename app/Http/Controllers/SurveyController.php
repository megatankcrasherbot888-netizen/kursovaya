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
use App\Models\User; // <-- ДОБАВИТЬ ЭТУ СТРОКУ
use Illuminate\Support\Facades\Validator; // <-- ДОБАВИТЬ ЭТОТ ИМПОРТ
use App\Exports\SurveyFullExport;
use App\Exports\SurveySummarySheet; // Используется для получения данных для PDF

class SurveyController extends Controller
{

    // Вспомогательная функция для расчета статистики пользователя
    private function getUserStats(User $user)
    {
        // Сколько опросов создал
        $createdCount = $user->surveys()->count();

        // Сколько опросов прошел (считаем уникальные записи, где user_id совпадает)
        $takenCount = SurveyEntry::where('user_id', $user->id)->distinct('survey_id')->count();

        // Сколько ответов получил по всем своим опросам
        $receivedCount = SurveyEntry::whereHas('survey', function ($q) use ($user) {
            $q->where('user_id', $user->id);
        })->count();

        return compact('createdCount', 'takenCount', 'receivedCount');
    }

// 1. ОТКРЫТИЕ СТРАНИЦЫ ПРОФИЛЯ ПОЛЬЗОВАТЕЛЯ
    public function userProfile(User $user)
    {
        // Получаем статистику, которую показывали в личном кабинете
        $isOwner = Auth::check() && Auth::id() === $user->id;

        $createdSurveys = $user->surveys()
            ->withCount('entries')
            ->where('is_blocked', false)
            ->when(!$isOwner, function($query) {
                // Если пользователь не владелец, применяем те же ограничения, что и в общей ленте
                $query->where('start_date', '<=', now()); // <-- ДОБАВЛЕНИЕ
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
            'stats' => $this->getUserStats($user), // Предполагая, что у вас есть метод getUserStats
            'createdSurveys' => $createdSurveys, // <-- НОВЫЙ СПИСОК ОПРОСОВ
        ]);

        // Передаем пользователя и его статистику в представление

    }


    // 1. ВЫВОД СПИСКА ОПРОСОВ (Теперь из БД)
    public function index(Request $request)
    {
        $query = Survey::query();

        $isMySurveys = $request->has('my') && Auth::check();

        if ($isMySurveys) {
            // "Мои опросы": только те, что создал текущий пользователь
            $query->where('user_id', Auth::id());
        } elseif (Auth::check()) {
            // "Опросы пользователей": все, кроме созданных текущим пользователем (если авторизован)
            $query->where('user_id', '!=', Auth::id());
        }

        $query->where('is_blocked', false);

        // !!! ГЛОБАЛЬНЫЙ ФИЛЬТР ПО ДАТЕ БЫЛ УДАЛЕН ОТСЮДА !!!

// СЦЕНАРИЙ 1: Вкладка "Мои опросы"
        if ($request->has('my')) {
            if (Auth::check()) {
                $query->where('user_id', Auth::id());
            } else {
                abort(403, 'Нужно авторизоваться');
            }
            // ВАЖНО: Здесь НЕТ фильтра по end_date
        }
        // СЦЕНАРИЙ 2: Общая лента (Опросы пользователей)
        else {
            // Фильтр по типу доступа
            if (Auth::check()) {
                $query->whereIn('access_type', ['public', 'registered']);
            } else {
                $query->where('access_type', 'public');
            }

            // !!! НОВЫЙ ФИЛЬТР: ОПРОС ДОЛЖЕН БЫТЬ АКТИВЕН ПО ДАТЕ НАЧАЛА !!!
            $query->where('start_date', '<=', now()); // <-- ДОБАВЛЕНИЕ

            // !!! ФИЛЬТР ПО ДАТЕ ПРИМЕНЯЕТСЯ ТОЛЬКО ЗДЕСЬ !!!
            $query->where(function($q) {
                $q->whereNull('end_date') // 1. Или дата окончания не установлена (бессрочный)
                ->orWhere('is_infinite', true) // 2. Или явно отмечен как бессрочный
                ->orWhere('end_date', '>', now()); // 3. Или дата окончания еще не наступила
            });
        }
        // Поиск
        if ($request->has('search')) {
            $query->where('title', 'like', '%' . $request->search . '%');
        }

        // Фильтр по дате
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

        // Сортировка
        $sortOrder = $request->get('sort', 'new');
        $query->orderBy('created_at', $sortOrder == 'old' ? 'asc' : 'desc');


        $topUsersData = \App\Models\SurveyEntry::select('user_id', DB::raw('count(*) as total'))
            ->whereNotNull('user_id')
            ->groupBy('user_id')
            ->orderByDesc('total')
            ->limit(5)
            ->with('user') // Подгружаем имя пользователя
            ->get();

        // Преобразуем в удобный формат для view (чтобы не ломать старую верстку)
        $topUsers = $topUsersData->map(function ($entry) {
            $user = $entry->user;

            // 1. Определяем путь к аватарке: сначала реальный путь, если нет - заглушка
            $avatarPath = $user->avatar_path
                ? asset('storage/' . $user->avatar_path)
                : 'https://ui-avatars.com/api/?background=E6E6E6&color=000&name=' . urlencode($user->name);


            return [
                'id' => $user->id, // <-- ДОБАВЛЕН ID
                'name' => $user->name,
                'count' => $entry->total,
                'is_admin' => $user->is_admin, // <-- ДОБАВЛЕН ФЛАГ АДМИНА
                'avatar' => $avatarPath, // <-- ИСПОЛЬЗУЕТСЯ $user->avatar_path
            ];
        });

        $surveys = $query->paginate(6)->withQueryString();

        return view('surveys.index', compact('surveys', 'topUsers'));
    }

    // 2. СТРАНИЦА СОЗДАНИЯ
// 2. СТРАНИЦА СОЗДАНИЯ / РЕДАКТИРОВАНИЯ
    public function create(Request $request)
    {
        $survey = null;
        // Проверяем наличие ?edit=ID в URL
        $surveyId = $request->query('edit');

        if ($surveyId) {
            // Загружаем опрос со всеми вопросами и опциями
            $survey = Survey::with(['questions.options'])->findOrFail($surveyId);

            // Проверка прав (если это не админ, проверяем, что это его опрос)
            if (Auth::id() !== $survey->user_id && !(Auth::user() && Auth::user()->is_admin)) {
                abort(403, 'У вас нет прав для редактирования этого опроса.');
            }
        }

        // Передаем $survey (будет null для создания, объект для редактирования)
        return view('surveys.create', compact('survey'));
    }


    // 3. ЛОГИКА СОХРАНЕНИЯ В БД (НОВОЕ!)
    public function store(Request $request, Survey $survey = null) // Используем Route Model Binding
    {
        // 1. Валидация общих полей опроса и вопросов
        $validatedData = $request->validate([
            'title' => 'required|string|max:255',
            'access_type' => 'required|in:public,registered,link',
            'start_date' => [
                'required',
                'date',
                // Позволяет 'start_date' быть сегодня или в будущем.
                'after_or_equal:today', // <-- ДОБАВЛЕНИЕ ПРАВИЛА ВАЛИДАЦИИ
            ], // <--- ИСПРАВЛЕННО
            //            // Дата окончания обязательна, если опрос не "бесконечный"

            'is_infinite' => 'boolean',
            'end_date' => [
                'nullable',
                'date',
                'after:start_date',
                'required_if:is_infinite,0', // Обязателен, если is_infinite не установлен (т.е., равен 0 или false)
            ],
            'questions' => 'required|array|min:1',
            'questions.*.title' => 'required|string|max:500',
            'questions.*.type' => 'required|in:single_choice,multiple_choice,dropdown,text_input,file_upload',
            'questions.*.is_required' => 'nullable',
            // ИСПРАВЛЕНИЕ 2: Валидация для картинки
            'questions.*.image' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'questions.*.image_deleted' => 'nullable|in:0,1',
            // ИСПРАВЛЕНИЕ 3: Валидация опций
            'questions.*.options' => 'nullable|array',
            'questions.*.options.*' => 'nullable|string|max:255',
        ], [
            // Сообщения для общих полей (для ИСПРАВЛЕНИЯ 1: видимость ошибок)
            'title.required' => 'Укажите название опроса.',
            'questions.required' => 'Добавьте хотя бы один вопрос в центральный блок.',
            'questions.min' => 'Добавьте хотя бы один вопрос в центральный блок.',
            'questions.*.image.image' => 'Загруженный файл должен быть изображением.',
            'questions.*.image.mimes' => 'Неверный формат изображения. Разрешены: jpeg, png, jpg, gif, svg.',
            'questions.*.title.required' => 'Заполните текст вопроса.',
            'questions.*.options.*.max' => 'Вариант ответа не должен превышать 255 символов.',
            'end_date.required_if' => 'Дата окончания обязательна, если опрос не является бессрочным.',
            'end_date.after' => 'Дата окончания должна быть позже даты начала.',
            'start_date.after_or_equal' => 'Дата начала опроса не может быть в прошлом.', // <-- ДОБАВЛЕНИЕ СООБЩЕНИЯ
        ]);


        // 2. НАХОДИМ или Создаем Опрос
        if ($survey && $survey->exists) {
            // Режим ОБНОВЛЕНИЯ
            $id = $survey->id;

            // Проверка прав (только создатель или админ)
            if (Auth::id() !== $survey->user_id && !(Auth::user() && Auth::user()->is_admin)) {
                abort(403, 'У вас нет прав для обновления этого опроса.');
            }

            // Обновляем основные настройки (user_id не трогаем, т.к. его нет в $request)
            $survey->update([
                'title' => $request->title,
                'access_type' => $request->access_type,
                'start_date' => $request->start_date,
                // Если бессрочный, end_date = null
                'end_date' => $request->boolean('is_infinite') ? null : $request->end_date,
                'is_infinite' => $request->boolean('is_infinite'),
            ]);

        } else {
            // Режим СОЗДАНИЯ
            $survey = Survey::create([
                'user_id' => Auth::id(),
                'title' => $request->title,
                'access_type' => $request->access_type,
                'start_date' => $request->start_date,
                // Если бессрочный, end_date = null
                'end_date' => $request->boolean('is_infinite') ? null : $request->end_date,
                'is_infinite' => $request->boolean('is_infinite'),
            ]);
            $id = $survey->id;
        }

        // 3. СИНХРОНИЗАЦИЯ ВОПРОСОВ И ОПЦИЙ

        $incomingQuestionIds = [];
        $questionDataArray = $request->questions ?? [];

        foreach ($questionDataArray as $qData) {
            if (isset($qData['id'])) {
                $incomingQuestionIds[] = $qData['id'];
            }
        }

        // Удаляем из БД вопросы, которых НЕТ в запросе (только для режима обновления)
        $survey->questions()->whereNotIn('id', $incomingQuestionIds)->delete();

        // Проходим по пришедшим вопросам для обновления/создания
        $questionOrder = 0;
        foreach ($questionDataArray as $key => $qData) { // $key - это временный ID/таймстемп из JS

            // Подготовка данных для сохранения
            $saveData = [
                'title' => $qData['title'],
                'type' => $qData['type'],
                'is_required' => isset($qData['is_required']),
                'order' => $questionOrder
            ];

            $question = null;

            // 3.1. Ищем существующий вопрос по ID
            if (isset($qData['id'])) {
                $question = \App\Models\Question::find($qData['id']);
            }

            // 3.2. Обработка картинки и флага удаления
            $shouldDelete = isset($qData['image_deleted']) && $qData['image_deleted'] === '1';

            if ($shouldDelete) {
                // Пользователь нажал "Удалить"
                if ($question && $question->image_path) {
                    Storage::disk('public')->delete($question->image_path);
                }
                $saveData['image_path'] = null; // Устанавливаем в null в БД
            } elseif ($request->hasFile("questions.$key.image")) {
                // Загружается новый файл
                if ($question && $question->image_path) {
                    Storage::disk('public')->delete($question->image_path);
                }
                // Путь к файлу добавляется в saveData
                $saveData['image_path'] = $request->file("questions.$key.image")->store('question_images', 'public');
            } elseif (!$question) {
                // Новый вопрос без файла
                $saveData['image_path'] = null;
            }
            // В случае обновления, если нет ни удаления, ни нового файла, 'image_path' не меняется.


            // 3.3. Обновление или Создание вопроса
            if ($question) {
                $question->update($saveData);
            } else {
                $question = $survey->questions()->create($saveData);
            }

            // --- 3.4. СИНХРОНИЗАЦИЯ ВАРИАНТОВ ОТВЕТОВ (ИСПРАВЛЕНИЕ 3) ---
            if (in_array($qData['type'], ['single_choice', 'multiple_choice', 'dropdown'])) {

                // Удаляем все старые варианты (для обновления)
                $question->options()->delete();

                if (isset($qData['options']) && is_array($qData['options'])) {
                    // Создаем новые
                    $optionsToCreate = [];
                    foreach ($qData['options'] as $optText) {
                        if (!empty($optText)) {
                            $optionsToCreate[] = ['option_text' => $optText];
                        }
                    }
                    // Используем createMany для массовой вставки
                    $question->options()->createMany($optionsToCreate);
                }
            }

            $questionOrder++;
        }


        // 4. Редирект
        $redirect = redirect()->route('admin.surveys')->with('success', 'Опрос успешно обновлен!');
        if (!$request->route('survey')) {
            // Режим создания, если $survey не был передан в роут-модел-биндинг (т.е. POST /surveys)
            $redirect = redirect()->route('surveys.index')->with('success', 'Опрос успешно создан!');

            if ($survey->access_type === 'link') {
                $redirect->with('link', route('surveys.show', $survey->id));
            }
        }


        return $redirect;
    }

    private function getSurveyCookieKey(Survey $survey)
    {
        // Используем ID и метку времени, чтобы ключ менялся при удалении/пересоздании
        // даже если ID совпадет.
        $unique_string = $survey->id . '_' . $survey->created_at->timestamp;
        // Это гарантирует, что если опрос удалили и создали новый,
        // но с тем же ID, ключ куки будет другим, если created_at изменилась.
        return 'survey_completed_' . md5($unique_string);
    }

    // Не забудь добавить импорты наверху файла:

// ... внутри класса SurveyController ...

    // 1. СТРАНИЦА ПРОХОЖДЕНИЯ ОПРОСА
    public function show($id, Request $request)
    {
        // Загружаем опрос вместе с вопросами и их вариантами ответов
        $survey = Survey::with(['questions.options'])->findOrFail($id);

        // --- НОВАЯ ПРОВЕРКА 4.3: Запланированный опрос ---
        if ($survey->start_date && $survey->start_date->isFuture()) {
            // Разрешаем просмотр только создателю
            if (!Auth::check() || Auth::id() !== $survey->user_id) {
                abort(403, 'Этот опрос еще не начался. Дата начала: ' . $survey->start_date->format('d.m.Y'));
            }
        }
        // -------------------------------------------------


        if (!$survey->is_infinite && $survey->end_date && $survey->end_date->isPast()) {
            abort(403, 'Этот опрос завершен, так как наступила дата его окончания.');
        }

        $fromProfile = $request->query('from_profile');
        $queryParameters = $fromProfile ? ['from_profile' => 1] : [];

        // 2. БЛОКИРОВКА ПОВТОРНОГО ПРОХОЖДЕНИЯ
        // Если пользователь авторизован, проверяем, есть ли уже запись в survey_entries
        if (Auth::check()) {
            $existingEntry = SurveyEntry::where('survey_id', $survey->id)
                ->where('user_id', Auth::id())
                ->first();

            // Если нашли запись — перекидываем на страницу "Ваши ответы"
            if ($existingEntry) {
                // !!! ИСПРАВЬТЕ ЭТУ ЧАСТЬ !!!
                $params = [
                    'entry_id' => $existingEntry->id // 1. Обязательный параметр маршрута
                ];

                if ($fromProfile) {
                    $params['from_profile'] = 1; // 2. Передача параметра запроса
                }

                return redirect()->route('surveys.entry', $params)
                    ->with('warning', 'Вы уже прошли этот опрос.');
            }
        }

        if (!Auth::check()) {
            // ИСПОЛЬЗУЕМ НОВУЮ ВСПОМОГАТЕЛЬНУЮ ФУНКЦИЮ
            $guestKey = $this->getSurveyCookieKey($survey);

            // ИСПРАВЛЕНИЕ 2: Проверяем, что кука установлена и имеет значение 'true'
            // Кука устанавливается в storeAnswer как 'true'.
            $cookieValue = request()->cookie($guestKey);

            if ($cookieValue && $cookieValue !== '0' && $cookieValue !== '') {
                abort(403, 'Вы уже проходили этот опрос');
            }
        }
        // Проверка доступа
        if ($survey->access_type == 'registered' && !Auth::check()) {
            abort(403, 'Этот опрос доступен только авторизованным пользователям.');
        }

        $survey->increment('views');

        // Засекаем время старта (для Таймера, см. пункт 4)
        session(['survey_start_' . $id => now()]);

        return view('surveys.show', compact('survey'));
    }

    // 2. СОХРАНЕНИЕ ОТВЕТОВ
    public function storeAnswer(Request $request, $id)
    {
        $survey = Survey::with('questions')->findOrFail($id);

        $rules = [];
        $messages = [];
        $questions = $survey->questions->sortBy('order');

        foreach ($questions as $index => $question) {
            // Номер вопроса для более понятного сообщения об ошибке
            $questionNumber = $index + 1;
            $inputName = 'answers.' . $question->id;

            // 1. Базовое правило: обязательность
            if ($question->is_required) {
                $rules[$inputName] = 'required';
                // УПРОЩЕННОЕ СООБЩЕНИЕ
                $messages["answers.{$question->id}.required"] = "Этот вопрос обязателен";
            }

            // 2. Правила для загрузки файлов (если тип 'file_upload')
            if ($question->type === 'file_upload') {
                // Правила для файла: макс. 2MB (2048 KB), разрешенные форматы

                // Объединяем с существующим (если 'required' уже есть)
                $existingRule = $rules[$inputName] ?? '';
                $rules[$inputName] = array_filter(array_merge([$existingRule]));

                // УПРОЩЕННЫЕ СООБЩЕНИЯ ДЛЯ ФАЙЛА
                $messages["answers.{$question->id}.max"] = "Размер файла не должен превышать 2 МБ.";
            }

            // 3. Правила для текстового ответа (если тип 'text_input')
            if ($question->type === 'text_input') {
                // Добавим максимальную длину
                $textRules = ['string', 'max:5000'];

                // Объединяем с существующим (если 'required' уже есть)
                $existingRule = $rules[$inputName] ?? '';
                $rules[$inputName] = array_filter(array_merge([$existingRule], $textRules));

                // УПРОЩЕННЫЕ СООБЩЕНИЯ ДЛЯ ТЕКСТА
                $messages["answers.{$question->id}.max"] = "Текстовый ответ не должен превышать 5000 символов.";
            }
        }

        // Запуск валидации
        $request->validate($rules, $messages);
        // --- Конец динамической валидации ---

        /** * ❌ Защита от повторного прохождения для гостя */
        if (!Auth::check()) {
            // ИСПОЛЬЗУЕМ НОВУЮ ВСПОМОГАТЕЛЬНУЮ ФУНКЦИЮ
            $guestKey = $this->getSurveyCookieKey($survey);

            // ИСПРАВЛЕНИЕ 2: Проверяем, что кука установлена и имеет значение 'true'
            // Кука устанавливается в storeAnswer как 'true'.
            $cookieValue = request()->cookie($guestKey);

            if ($cookieValue && $cookieValue !== '0' && $cookieValue !== '') {
                abort(403, 'Вы уже проходили этот опрос');
            }
        }

        // 1. РАСЧЕТ ВРЕМЕНИ
        $duration = 0;

        if (session()->has('survey_start_' . $id)) {
            $startTime = \Carbon\Carbon::parse(session('survey_start_' . $id));
            $duration = abs(now()->diffInSeconds($startTime));
            session()->forget('survey_start_' . $id);
        }

        // 2. Создаем запись
        $entry = SurveyEntry::create([
            'survey_id' => $survey->id,
            'user_id' => Auth::check() ? Auth::id() : null,
            'duration'  => $duration
        ]);

        /**
         * ❗ Берем ТОЛЬКО реальные ID вопросов этого опроса
         */
        $validQuestionIds = $survey->questions->pluck('id')->toArray();

        // 3. Сохраняем ответы
        if ($request->has('answers')) {
            foreach ($request->answers as $questionId => $answerValue) {

                // ❌ Если вопрос не принадлежит этому опросу — пропускаем
                if (!in_array((int) $questionId, $validQuestionIds, true)) {
                    continue;
                }

                // checkbox (multiple_choice)
                if (is_array($answerValue)) {
                    foreach ($answerValue as $val) {
                        QuestionAnswer::create([
                            'survey_entry_id' => $entry->id,
                            'question_id'     => $questionId,
                            'value'           => $val
                        ]);
                    }
                }
                // файл
                elseif ($request->hasFile("answers.$questionId")) {
                    $path = $request->file("answers.$questionId")
                        ->store('uploads', 'public');

                    QuestionAnswer::create([
                        'survey_entry_id' => $entry->id,
                        'question_id'     => $questionId,
                        'value'           => $path
                    ]);
                }
                // текст / radio / dropdown
                else {
                    QuestionAnswer::create([
                        'survey_entry_id' => $entry->id,
                        'question_id'     => $questionId,
                        'value'           => $answerValue
                    ]);
                }
            }
        }

        /**
         * ✅ ШАГ 2 — СТАВИМ COOKIE ДЛЯ ГОСТЯ
         * именно ЗДЕСЬ, перед return
         */

        if (Auth::check()) {
            $response = redirect()->route('surveys.entry', $entry->id);
        } else {
            // Гостя перенаправляем на публичную страницу (например, список опросов) с сообщением.
            // Это предотвратит попытку показать страницу 'entry' неавторизованному пользователю
            // и последующий редирект на вход.
            $response = redirect()->route('surveys.index')->with('success', 'Опрос успешно пройден!');

            // ИСПОЛЬЗУЕМ НОВУЮ ВСПОМОГАТЕЛЬНУЮ ФУНКЦИЮ
            $cookieName = $this->getSurveyCookieKey($survey);

            // 525600 минут = 1 год
            $response->withCookie(cookie(
                $cookieName,
                true,
                525600
            ));
        }

        return $response;
    }

    public function mainPage(Request $request)
    {
        // 1. Счетчик всех активных опросов
        // Предполагаем, что активные опросы - это те, которые не 'deleted' и не 'blocked'.
        // Если у вас нет явных полей 'deleted'/'blocked', используем просто whereNull('deleted_at')
        // и предполагаем, что заблокированные не выставляются в БД.
        $totalSurveysCount = Survey::count(); // Самый простой вариант - посчитать все
        // Более точный вариант, если есть soft deletes:
        // $totalSurveysCount = Survey::whereNull('deleted_at')->count();


        // 2. Логика для Топ-пользователей (как на странице index.blade.php)
        // За последние 30 дней.
        $lastMonth = Carbon::now()->subDays(30);

        $topUserIds = SurveyEntry::select('user_id', DB::raw('count(distinct survey_id) as taken_count'))
            ->whereNotNull('user_id')
            ->where('created_at', '>=', $lastMonth)
            ->groupBy('user_id')
            ->orderByDesc('taken_count')
            ->limit(5)
            ->pluck('user_id')
            ->toArray();

        // Получаем пользователей и добавляем их, даже если они не в топ-5, но есть в системе,
        // но это усложнит задачу, пока просто возьмем топ-5, как на странице опросов.

        // Получаем информацию о пользователях


        $topUsersData = User::whereIn('id', $topUserIds)
            ->get() // <--- Исправлено: просто get()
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
                    // Используем свойство/аксессор is_admin, которое, судя по всему,
                    // определено в вашей модели User.
                    'is_admin' => $user->is_admin ?? false,
                    'count' => $count,
                    'avatar' => $avatarPath // Заглушка
                ];
            }
        }

        // ВАЖНО: Если вы хотите, чтобы `mainPage` использовал метод `getUserStats`
        // или логику `index.blade.php`, нужно убедиться, что она доступна.
        // Я скопировал логику из `index.blade.php` для единообразия.


        return view('main_page', [
            'totalSurveysCount' => $totalSurveysCount,
            'topUsers' => $topUsers,
        ]);
    }

    // 3. СТРАНИЦА РЕЗУЛЬТАТОВ

    public function showEntry($entryId)
    {
        // Загружаем прохождение с ответами и самим вопросом
        $entry = SurveyEntry::with(['answers.question', 'survey'])->findOrFail($entryId);

        // Проверка доступа: смотреть может либо автор ответа, либо создатель опроса
        if (Auth::id() !== $entry->user_id && Auth::id() !== $entry->survey->user_id) {
            abort(403);
        }

        return view('surveys.entry', compact('entry'));
    }

    // 2. СТРАНИЦА РЕЗУЛЬТАТОВ (ГРАФИКИ)
    public function results($id)
    {
        $user = Auth::user();
        $survey = Survey::with(['questions.answers', 'entries'])->findOrFail($id);
        $isCreator = (Auth::id() === $survey->user_id);
        $isAdmin = $user->is_admin;


        // --- ЛОГИКА ДОСТУПА ---
        // Если это не автор и опрос не публичный - ошибка.
        // (Если ты хочешь показывать общие графики всем, это условие можно смягчить)
        if (!$isAdmin && !$isCreator) {

            // Публичный — всем
            if ($survey->access_type === 'public') {
                // пропускаем
            }
            // Для зарегистрированных — только если пользователь авторизован
            elseif ($survey->access_type === 'registered' && Auth::check()) {
                // пропускаем
            }
            else {
                abort(403, 'Нет доступа к результатам опроса');
            }
        }



        // --- СБОР СТАТИСТИКИ (Только для создателя) ---
        $stats = [];

        $shouldSeeStats = $isCreator || Auth::user()->is_admin;

        if ($shouldSeeStats) {
            $stats['total_entries'] = $survey->entries()->count();

            $totalViews = $survey->views;

            $stats['completion_rate'] =
                $totalViews > 0
                    ? round(($stats['total_entries'] / $totalViews) * 100, 1) . '%'
                    : '0%';

            // Активность по дням
            $rawActivity = $survey->entries()
                ->select(DB::raw('DATE(created_at) as date'), DB::raw('count(*) as count'))
                ->groupBy('date')
                ->pluck('count', 'date')
                ->toArray();

// --- ИСПРАВЛЕНИЕ 1: Корректное определение периода для графика ---

// 1. Определяем диапазон дат
            $startDate = $survey->start_date->startOfDay();

// Находим самую позднюю дату среди существующих записей
            $latestEntryDate = $rawActivity
                ? \Carbon\Carbon::parse(array_key_last($rawActivity))->endOfDay()
                : $startDate;

// Конечная дата должна быть максимальной из двух: сегодняшняя (для актуальности) и дата последней записи (для включения сидера)
            $periodEnd = \Carbon\Carbon::now()->endOfDay();
            if ($latestEntryDate->greaterThan($periodEnd)) {
                $periodEnd = $latestEntryDate;
            }

// Создаем период от начала опроса до самой поздней даты
            $period = \Carbon\CarbonPeriod::create($startDate, '1 day', $periodEnd);

// 2. Формируем массив для графика, заполняя нулями пропущенные дни
            $stats['activity'] = [];
            foreach ($period as $date) {
                $dateString = $date->format('Y-m-d');
                $count = $rawActivity[$dateString] ?? 0; // Берем count, или 0 если нет записи

                $stats['activity'][] = [
                    // Дата для отображения на графике (лейбл)
                    'date' => $date->format('d.m.Y'),
                    'count' => $count,
                ];
            }

// 3. Отдельные массивы для Chart.js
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

            // Среднее время
            $avgSeconds = $survey->entries()->avg('duration');
            $stats['avg_time'] = $avgSeconds ? gmdate("i:s", intval($avgSeconds)) : '00:00';
        }


        // --- ДАННЫЕ ДЛЯ ГРАФИКОВ ПО ВОПРОСАМ ---
        $chartsData = [];

        foreach ($survey->questions as $question) {

            if (!in_array($question->type, ['single_choice', 'multiple_choice', 'dropdown'])) {
                continue;
            }

            $optionMap = $question->options->pluck('option_text', 'id')->toArray();

            // Инициализация
            $counts = [];
            $labels = [];

// Инициализация по option_id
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

// ❗ ВАЖНО: labels = ТЕКСТ, data = СЧЁТЧИКИ
            $chartLabels = array_values($labels);
            $chartData   = array_values($counts);

            $percent = $totalSelections > 0
                ? array_map(fn($c) => round(($c / $totalSelections) * 100, 1), $chartData)
                : array_fill(0, count($chartData), 0);

            $chartsData[$question->id] = [
                'labels'  => $chartLabels, // ← ТЕКСТ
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

    }// <--- Вероятный источник проблемы: отсутствует закрывающая скобка '}'
    // УДАЛЕНИЕ ОПРОСА
    public function destroy($id)
    {
        $survey = Survey::findOrFail($id);

        // Проверка прав: Автор ИЛИ Админ
        // (предполагаем, что поле role есть в таблице users, как мы обсуждали в начале)
        if (Auth::id() !== $survey->user_id && Auth::user()->role !== 'admin') {
            abort(403, 'У вас нет прав на удаление этого опроса.');
        }

        // Удаляем (все связанные вопросы и ответы удалятся автоматически благодаря cascade в БД


        foreach ($survey->questions as $question) {
            if ($question->image_path) { // Например, если есть поле image_path
                Storage::disk('public')->delete($question->image_path);
            }
        }

        // 2. Удаление всех записей с файлами (например, ответы типа file_upload)
        // Это критически важно, если у вас есть ответы с типом file_upload!
        $fileAnswers = QuestionAnswer::whereHas('question', function ($query) {
            $query->where('type', 'file_upload'); // Предполагаем, что поле 'type' хранит тип
        })
            ->whereIn('survey_entry_id', $survey->entries->pluck('id'))
            ->get();

        foreach ($fileAnswers as $answer) {
            // УДАЛЯЕМ ФАЙЛ
            Storage::disk('public')->delete($answer->value); // Предполагаем, что value хранит путь
        }

        // 3. Удаление самого опроса (удаляет все записи, ответы и вопросы)
        $survey->delete();



        return redirect()->back()->with('success', 'Опрос успешно удален');
    }

    public function downloadAnswer($answerId)
    {
        $answer = QuestionAnswer::with('question.survey')->findOrFail($answerId);

        // Проверка безопасности: скачивать может автор опроса или админ
        // (или сам пользователь, если это его ответ, но в результатах смотрит автор)
        if (Auth::id() !== $answer->question->survey->user_id && !(Auth::user() && Auth::user()->is_admin)) { // <-- ИСПРАВЛЕНИЕ
            abort(403);
        }

        // Метод download автоматически ставит нужные заголовки
        // Мы используем диск 'public', так как сохраняли туда
        return Storage::disk('public')->download($answer->value);
    }

    // ЭКСПОРТ РЕЗУЛЬТАТОВ
    public function export($id, $format)
    {
        $survey = Survey::findOrFail($id);

        // Проверка прав (только создатель или админ)
        if (Auth::id() !== $survey->user_id && !Auth::user()->is_admin) {
            abort(403);
        }

        $fileName = 'results_survey_' . $survey->id;

        switch ($format) {
            case 'csv':
            case 'xlsx': // Excel и CSV теперь используют один и тот же класс с несколькими листами
                return Excel::download(new SurveyFullExport($id), $fileName . '.' . $format);

            case 'pdf':
                // PDF теперь использует класс для сводки, чтобы получить проценты
                $summaryExporter = new SurveySummarySheet($id);
                $pdfData = $summaryExporter->collection();
                $pdf = Pdf::loadView('surveys.export_pdf', [
                    'survey' => $survey,
                    'summaryData' => $pdfData
                ]);
                return $pdf->download($fileName . '.pdf');

            case 'json': // Бонус: JSON формат (очень легко добавить)
                $data = Survey::with(['questions.answers'])->findOrFail($id);
                return response()->json($data);

            default:
                return redirect()->back();
        }
    }
}
