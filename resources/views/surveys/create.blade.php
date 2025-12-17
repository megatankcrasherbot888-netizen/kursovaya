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

            <div class="canvas-area" data-aos="zoom-in" data-aos-duration="500">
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
