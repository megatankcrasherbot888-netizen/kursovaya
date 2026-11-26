<x-app-layout>
    @php
        $isEdit = isset($survey) && $survey !== null;
        $formAction = $isEdit ? route('surveys.update', $survey) : route('surveys.store');

        $ekbToday = \Carbon\Carbon::now(config('app.timezone'))->startOfDay();
        $ekbMinDateFormatted = $ekbToday->format('Y-m-d\TH:i');

        $surveyType = old('survey_type', $isEdit ? $survey->survey_type : 'linear');
        $fromParam = old('from', request('from'));
        $cancelUrl = ($fromParam === 'admin' && auth()->user()?->is_admin) ? route('admin.surveys') : route('surveys.index', ['my' => 1]);

        $savedQuestions = old('questions');
        if ($savedQuestions) {
            $normalized = [];
            foreach ($savedQuestions as $k => $q) {
                if (isset($q['options']) && is_array($q['options'])) {
                    $q['options'] = array_values($q['options']);
                }
                $normalized[] = array_merge($q, ['form_key' => (string) $k]);
            }
            $savedQuestions = $normalized;
        } elseif ($isEdit) {
            $savedQuestions = $survey->questions->map(fn ($q) => [
                'id' => $q->id,
                'form_key' => (string) $q->id,
                'title' => $q->title,
                'type' => $q->type,
                'is_required' => $q->is_required,
                'next_target' => $q->ends_survey ? 'end' : ($q->next_question_id ? (string) $q->next_question_id : ''),
                'image_path' => $q->image_path ? asset('storage/' . $q->image_path) : null,
                'options' => $q->options->map(fn ($o) => [
                    'id' => $o->id,
                    'text' => $o->option_text,
                    'next_target' => $o->ends_survey ? 'end' : ($o->next_question_id ? (string) $o->next_question_id : ''),
                ])->values()->all(),
            ])->values()->all();
        }

        $defaultStartDate = $isEdit
            ? ($survey->start_date ? $survey->start_date->format('Y-m-d\TH:i') : '')
            : \Carbon\Carbon::now(config('app.timezone'))->format('Y-m-d\TH:i');
    @endphp

    <form id="survey-form" method="POST" action="{{ $formAction }}" enctype="multipart/form-data" novalidate>
        @csrf
        @if($isEdit)
            @method('PUT')
        @endif
        <input type="hidden" name="from" value="{{ $fromParam }}">

        <div class="builder-header-bar">
            <div class="builder-header-title">
                <h1>{{ $isEdit ? 'Редактирование: ' . $survey->title : 'Создание нового опроса' }}</h1>
                <span class="badge {{ $isEdit ? 'badge-purple' : '' }}">{{ $isEdit ? 'Редактирование' : 'Черновик' }}</span>
            </div>
            <div class="builder-header-actions">
                <a href="{{ $cancelUrl }}" class="nav-link2">Отмена</a>
                <button type="submit" class="nav-link1">
                    {{ $isEdit ? 'Сохранить изменения' : 'Опубликовать опрос' }}
                </button>
            </div>
        </div>

        <div class="builder-container">
            <div class="sidebar-left">
                <div class="sidebar-left-content">
                    <h3>Добавить вопрос</h3>
                    <p class="hint">Перетащите блок на холст или нажмите, чтобы добавить</p>
                    <div id="tools-list">
                        <div class="tool-item" data-type="single_choice" title="Нажмите или перетащите">Один вариант</div>
                        <div class="tool-item" data-type="multiple_choice" title="Нажмите или перетащите">Несколько вариантов</div>
                        <div class="tool-item" data-type="dropdown" title="Нажмите или перетащите">Выпадающий список</div>
                        <div class="tool-item" data-type="text_input" title="Нажмите или перетащите">Текстовый ответ</div>
                        <div class="tool-item" data-type="file_upload" title="Нажмите или перетащите">Загрузка файла</div>
                    </div>
                </div>
            </div>

            <div class="canvas-area">
                <div id="survey-builder" class="drop-zone @error('questions') input-error @enderror">
                    <div class="empty-state">Перетащите блоки вопросов сюда</div>
                </div>

                <div class="error-msg builder-canvas-error">
                    @error('questions') {{ $message }} @enderror
                </div>
            </div>

            <div class="sidebar-right">
                <h3>Параметры опроса</h3>
                <p class="hint">Настройте доступ и сроки проведения</p>

                <div class="setting-group">
                    <label for="survey_title_input">Заголовок опроса</label>
                    <input type="text" id="survey_title_input" name="title"
                           value="{{ old('title', $isEdit ? $survey->title : '') }}"
                           class="@error('title') input-error @enderror"
                           required placeholder="Например: Оценка сервиса">
                    <div class="error-msg">@error('title') {{ $message }} @enderror</div>
                </div>

                <div class="setting-group">
                    <label>Тип опроса</label>
                    <div class="survey-type-switch">
                        <label class="survey-type-option {{ $surveyType === 'linear' ? 'active' : '' }}">
                            <input type="radio" name="survey_type" value="linear" {{ $surveyType === 'linear' ? 'checked' : '' }} onchange="window.setSurveyType('linear')">
                            <span class="type-title">Обычный</span>
                            <span class="type-desc">Все вопросы на одной странице</span>
                        </label>
                        <label class="survey-type-option {{ $surveyType === 'branched' ? 'active' : '' }}">
                            <input type="radio" name="survey_type" value="branched" {{ $surveyType === 'branched' ? 'checked' : '' }} onchange="window.setSurveyType('branched')">
                            <span class="type-title">С ветвлением</span>
                            <span class="type-desc">Переходы по ответам, пошагово</span>
                        </label>
                    </div>
                    <p id="branch-hint" class="branch-hint-text" style="display: {{ $surveyType === 'branched' ? 'block' : 'none' }};">
                        В режиме ветвления переходы настраиваются прямо внутри карточек вопросов.
                    </p>
                </div>

                <div class="setting-group">
                    <label for="access_type_select">Режим доступа</label>
                    <select id="access_type_select" name="access_type">
                        @php $type = old('access_type', $isEdit ? $survey->access_type : 'public'); @endphp
                        <option value="public" {{ $type === 'public' ? 'selected' : '' }}>Публичный (для всех)</option>
                        <option value="registered" {{ $type === 'registered' ? 'selected' : '' }}>Только зарегистрированные</option>
                        <option value="link" {{ $type === 'link' ? 'selected' : '' }}>Доступ по прямой ссылке</option>
                    </select>
                </div>

                <div class="setting-group">
                    <label for="start_date">Дата и время начала</label>
                    <input type="datetime-local" name="start_date" id="start_date"
                           class="@error('start_date') input-error @enderror"
                           value="{{ old('start_date', $defaultStartDate) }}"
                           @if(!$isEdit) min="{{ $ekbMinDateFormatted }}" @endif>
                    <div class="error-msg">@error('start_date') {{ $message }} @enderror</div>
                </div>

                <div class="setting-group">
                    <label for="end_date_input">Дата и время окончания</label>
                    <input type="datetime-local" name="end_date" id="end_date_input"
                           class="@error('end_date') input-error @enderror"
                           value="{{ old('end_date', $isEdit && $survey->end_date ? $survey->end_date->format('Y-m-d\TH:i') : '') }}">
                    <div class="error-msg">@error('end_date') {{ $message }} @enderror</div>
                </div>

                <div class="setting-checkbox-row">
                    <input type="hidden" name="is_infinite" value="0">
                    <input type="checkbox" name="is_infinite" id="forever" value="1"
                           onchange="toggleEndDate()"
                        {{ old('is_infinite', $isEdit ? $survey->is_infinite : false) ? 'checked' : '' }}>
                    <label for="forever">Бессрочный опрос</label>
                </div>

                <button type="submit" class="nav-link1 btn-full">
                    {{ $isEdit ? 'Сохранить опрос' : 'Опубликовать опрос' }}
                </button>
            </div>
        </div>
    </form>

    <script>
        window.surveyConfig = {
            isEdit: @json($isEdit),
            surveyType: @json($surveyType),
            errors: @json($errors->getMessages()),
            ekbMinDate: @json($ekbMinDateFormatted),
            savedQuestions: @json($savedQuestions ?? [])
        };
    </script>
</x-app-layout>
