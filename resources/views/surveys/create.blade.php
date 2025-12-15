<x-app-layout>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Sortable/1.15.0/Sortable.min.js"></script>
    @php
        $isEdit = isset($survey);
        $formAction = $isEdit ? route('surveys.update', $survey->id) : route('surveys.store');

        // === ИСПРАВЛЕНИЕ: РАСЧЕТ МИНИМАЛЬНОЙ ДОСТУПНОЙ ДАТЫ (НАЧАЛО ТЕКУЩЕГО ДНЯ ПО ЕКБ) ===
        $ekbTimezone = 'Asia/Yekaterinburg';
        // 1. Получаем текущую дату в часовом поясе ЕКБ и сбрасываем время на 00:00:00
        $ekbToday = \Carbon\Carbon::now($ekbTimezone)->startOfDay();
        // 2. Форматируем для HTML input type="datetime-local"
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

            <div class="canvas-area">
                <div id="survey-builder" class="drop-zone @error('questions') input-error @enderror">
                    <div class="empty-state">Перетащите блоки сюда</div>
                </div>

                {{-- ИСПРАВЛЕНИЕ: div существует всегда --}}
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

                    {{-- ИСПРАВЛЕНИЕ: div существует всегда --}}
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
                           min="{{ $ekbMinDateFormatted }}"> {{-- <-- ИСПОЛЬЗУЕМ НАЧАЛО ДНЯ ЕКБ --}}

                    <div class="error-msg">@error('start_date') {{ $message }} @enderror</div>
                </div>
                <div class="setting-group">
                    <label>Дата окончания</label>
                    <input type="datetime-local" name="end_date" id="end_date_input"
                           class="@error('end_date') input-error @enderror"
                           value="{{ old('end_date', $isEdit && $survey->end_date ? $survey->end_date->format('Y-m-d\TH:i') : '') }}"
                        {{ (old('is_infinite', $isEdit && $survey->is_infinite) || ($isEdit && $survey->is_infinite)) ? 'disabled' : '' }}>

                    {{-- ИСПРАВЛЕНИЕ: div существует всегда --}}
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
        // ГЛОБАЛЬНЫЙ ОБЪЕКТ СЕРВЕРНЫХ ОШИБОК
        const serverErrors = @json($errors->toArray());

        // --- ЛОГИКА ДАТЫ ---
        const startDateInput = document.getElementById('start_date');
        const endDateInput = document.getElementById('end_date_input');
        const ekbMinDate = "{{ $ekbMinDateFormatted }}";
        function getNowForInput() {
            const now = new Date();
            now.setSeconds(0, 0);
            return now.toISOString().slice(0, 16);
        }

            const nowValue = getNowForInput();

            // 1. ИСПРАВЛЕНИЕ: Блокируем выбор прошлых дат в календаре (делает их серыми)
            startDateInput.min = nowValue;

        // 2. Если уже стоит прошедшая дата (редактирование) — очищаем
        if (startDateInput.value && startDateInput.value < nowValue) {
            startDateInput.value = '';
        }

        window.toggleEndDate = function() {
            const checkbox = document.getElementById('forever');
            const dateInput = document.getElementById('end_date_input');
            if (checkbox.checked) {
                dateInput.disabled = true;
                dateInput.value = '';
                // Убираем ошибку, если она была на дате
                dateInput.classList.remove('input-error');
                const errDiv = dateInput.closest('.setting-group').querySelector('.error-msg');
                if(errDiv) errDiv.innerText = '';
            } else {
                dateInput.disabled = false;
                if(startDateInput.value) dateInput.min = startDateInput.value;
            }
        }

        startDateInput.addEventListener('change', function () {

            // Если дата начала была выбрана до текущего времени (00:00:00 ЕКБ),
            // браузер автоматически применит атрибут min. Дополнительная логика
            // нужна только для end_date.
            endDateInput.min = this.value;

            if (endDateInput.value && endDateInput.value < this.value) {
                endDateInput.value = '';
            }
        });




        if(startDateInput.value) {
            endDateInput.min = startDateInput.value;
        }

        // --- ЛОГИКА КОНСТРУКТОРА ---
        window.checkEmptyState = function() {
            const builder = document.getElementById('survey-builder');
            const emptyState = builder.querySelector('.empty-state');
            const blocksCount = builder.querySelectorAll('.question-block').length;

            if (blocksCount === 0) {
                if(emptyState) emptyState.style.display = 'block';
            } else {
                if(emptyState) emptyState.style.display = 'none';
            }
        };

        window.updateQuestionNumbers = function() {
            const builder = document.getElementById('survey-builder');
            const blocks = builder.querySelectorAll('.question-block');
            blocks.forEach((block, index) => {
                const numSpan = block.querySelector('.question-number');
                if(numSpan) numSpan.textContent = 'Вопрос ' + (index + 1);
            });
            checkEmptyState();
        };

        window.addOption = function(btn) {
            const container = btn.previousElementSibling;
            const questionBlock = btn.closest('.question-block');
            // Парсим ID вопроса из имени поля title
            const titleInput = questionBlock.querySelector('input[name*="[title]"]');
            const uniqueId = titleInput.name.match(/questions\[(\d+)\]/)[1];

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

        window.createQuestionBlock = function(type, data = null) {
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

            // Серверные ошибки
            const getError = (fieldName) => {
                const errorKey = Object.keys(serverErrors).find(key =>
                    key.includes(`questions.${uniqueId}.${fieldName}`) ||
                    (key.startsWith('questions.') && key.endsWith(`.${fieldName}`))
                );
                return errorKey ? serverErrors[errorKey][0] : '';
            };

            const questionTitleError = getError('title');
            const imageError = getError('image');

            const hiddenIdField = (data && data.id)
                ? `<input type="hidden" name="questions[${uniqueId}][id]" value="${data.id}">`
                : '';

            let html = `
                <div class="question-handle">:::</div>
                <span class="question-number">Вопрос X</span>
                <span class="question-type-label">${typeNames[type]}</span>
                <span class="btn-delete" onclick="this.parentElement.remove(); updateQuestionNumbers(); checkEmptyState();">✕ Удалить</span>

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
            }
            else if (type === 'file_upload') {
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

        // --- DOM LOADED ---
        document.addEventListener('DOMContentLoaded', function () {
            const toolsList = document.getElementById('tools-list');
            const surveyBuilder = document.getElementById('survey-builder');
            const emptyState = document.querySelector('.empty-state');

            toggleEndDate();

            new Sortable(toolsList, {
                group: {name: 'shared', pull: 'clone', put: false},
                sort: false,
                animation: 150,
                onStart: function (evt) {
                    if (emptyState) emptyState.style.display = 'none';
                },
                onEnd: function (evt) { checkEmptyState(); },
            });

            new Sortable(surveyBuilder, {
                group: 'shared',
                handle: '.question-handle',
                animation: 150,
                onAdd: function (evt) {
                    const item = evt.item;
                    const type = item.getAttribute('data-type');
                    item.replaceWith(createQuestionBlock(type));
                    updateQuestionNumbers();
                    checkEmptyState();
                },
                onUpdate: function () { updateQuestionNumbers(); },
                onRemove: function () { checkEmptyState(); }
            });

            document.addEventListener('click', function(e) {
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

            document.addEventListener('change', function(e) {
                if (e.target.classList.contains('question-image-input')) {
                    const fileInput = e.target;
                    const file = fileInput.files[0];
                    const container = fileInput.closest('.question-setting-group');
                    const errorDiv = container.querySelector('.error-msg');

                    fileInput.classList.remove('input-error');
                    if(errorDiv) errorDiv.innerText = '';

                    if (!file) return;

                    const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/svg+xml'];
                    if (!allowedTypes.includes(file.type)) {
                        fileInput.classList.add('input-error');
                        if(errorDiv) errorDiv.innerText = 'Файл должен быть изображением.';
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

            // ВАЛИДАЦИЯ ПРИ ОТПРАВКЕ
            document.getElementById('survey-form').addEventListener('submit', function (event) {
                let isValid = true;

                // 1. Очищаем только рамки ошибок (текст не трогаем, если он с сервера)
                document.querySelectorAll('.input-error').forEach(el => el.classList.remove('input-error'));
                document.querySelectorAll('.error-msg').forEach(el => el.innerText = '');

                const titleInput = document.querySelector('input[name="title"]');
                if (!titleInput.value.trim()) {
                    showError(titleInput, 'Укажите название опроса');
                    isValid = false;
                }

                const foreverCheckbox = document.getElementById('forever');
                const endDateInput = document.getElementById('end_date_input');
                const startDateInput = document.getElementById('start_date');

                function getNowForInput() {
                    const now = new Date();
                    now.setSeconds(0, 0); // убираем секунды и миллисекунды
                    return now.toISOString().slice(0, 16);
                }

                const nowValue = getNowForInput();
                startDateInput.min = nowValue;

// если при редактировании дата начала в прошлом — очищаем
                if (startDateInput.value && startDateInput.value < nowValue) {
                    startDateInput.value = '';
                }
                if (startDateInput.value && startDateInput.value < ekbMinDate) {
                    showError(startDateInput, 'Дата начала опроса не может быть в прошлом (до ' + ekbMinDate.split('T')[0] + ').');
                    isValid = false;
                }
                if(!startDateInput.value.trim()) {
                    showError(startDateInput, 'Укажите дату начала.');
                    isValid = false;
                }

                if (!foreverCheckbox.checked && !endDateInput.value.trim()) {
                    showError(endDateInput, 'Дата окончания обязательна.');
                    isValid = false;
                }

                const questions = document.querySelectorAll('.question-block');
                const dropZone = document.getElementById('survey-builder');
                const dropZoneError = document.querySelector('.canvas-area .error-msg');

                if (questions.length === 0) {
                    dropZone.classList.add('input-error');
                    if(dropZoneError) dropZoneError.innerText = 'Добавьте хотя бы один вопрос.';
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

            // ИСПРАВЛЕННАЯ ФУНКЦИЯ ПОКАЗА ОШИБОК
            function showError(input, message) {
                input.classList.add('input-error');
                let errorDiv = null;

                // 1. Сначала ищем внутри родительского элемента (для опций это критично)
                if (input.parentElement && input.parentElement.querySelector('.error-msg')) {
                    errorDiv = input.parentElement.querySelector('.error-msg');
                }
                // 2. Если нет, ищем прямого соседа
                else if (input.nextElementSibling && input.nextElementSibling.classList.contains('error-msg')) {
                    errorDiv = input.nextElementSibling;
                }
                // 3. Если нет, ищем в ближайшем логическом контейнере (для дат, заголовка и т.д.)
                else {
                    const parent = input.closest('.setting-group') || input.closest('.question-content');
                    if (parent) {
                        errorDiv = parent.querySelector('.error-msg');
                    }
                }

                if (errorDiv) {
                    errorDiv.innerText = message;
                }
            }

            @if(isset($survey) && $survey->questions)
            const savedQuestions = @json($survey->questions->load('options'));

            if (savedQuestions.length > 0) {
                if(emptyState) emptyState.style.display = 'none';

                savedQuestions.forEach(q => {
                    const block = createQuestionBlock(q.type, q);
                    surveyBuilder.appendChild(block);
                });

                updateQuestionNumbers();
                checkEmptyState();
            }
            @endif
        });
    </script>
</x-app-layout>
