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
