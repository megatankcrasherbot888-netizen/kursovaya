import './bootstrap';
import '../css/app.css';
import Alpine from 'alpinejs';
import Sortable from 'sortablejs';
import Chart from 'chart.js/auto';
import ChartDataLabels from 'chartjs-plugin-datalabels';

window.Alpine = Alpine;
Alpine.start();

document.addEventListener('DOMContentLoaded', () => {
    initAvatarAutoSubmit();
    initSurveyBuilder();
    initResultsCharts();
    initCopyLinkButtons();
});

function initAvatarAutoSubmit() {
    const avatarInput = document.getElementById('avatar_upload_input');
    const profileForm = document.getElementById('profile-info-form');

    if (avatarInput && profileForm) {
        avatarInput.addEventListener('change', function () {
            if (this.files.length > 0) {
                profileForm.submit();
            }
        });
    }
}

function getLocalNowForInput() {
    const now = new Date();
    const pad = (n) => String(n).padStart(2, '0');
    return `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}T${pad(now.getHours())}:${pad(now.getMinutes())}`;
}

function initSurveyBuilder() {
    const surveyBuilder = document.getElementById('survey-builder');
    if (!surveyBuilder) return;

    const config = window.surveyConfig || { isEdit: false, errors: {}, ekbMinDate: '', savedQuestions: [] };
    const serverErrors = config.errors || {};
    const toolsList = document.getElementById('tools-list');
    const emptyState = document.querySelector('.empty-state');
    const startDateInput = document.getElementById('start_date');
    const endDateInput = document.getElementById('end_date_input');
    const foreverCheckbox = document.getElementById('forever');
    const surveyForm = document.getElementById('survey-form');

    const nowValue = getLocalNowForInput();

    if (startDateInput) {
        if (!config.isEdit) {
            startDateInput.min = nowValue;
            if (startDateInput.value && startDateInput.value < nowValue) {
                startDateInput.value = '';
            }
        }

        startDateInput.addEventListener('change', function () {
            if (!endDateInput) return;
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
            const errDiv = endDateInput.closest('.setting-group')?.querySelector('.error-msg');
            if (errDiv) errDiv.innerText = '';
        } else {
            endDateInput.disabled = false;
            if (startDateInput?.value) {
                endDateInput.min = startDateInput.value;
            }
        }
    };

    if (foreverCheckbox) window.toggleEndDate();
    if (startDateInput?.value && endDateInput) {
        endDateInput.min = startDateInput.value;
    }

    window.checkEmptyState = function () {
        const blocksCount = surveyBuilder.querySelectorAll('.question-block').length;
        if (emptyState) {
            emptyState.style.display = blocksCount === 0 ? 'block' : 'none';
        }
    };

    window.updateQuestionNumbers = function () {
        surveyBuilder.querySelectorAll('.question-block').forEach((block, index) => {
            const numSpan = block.querySelector('.question-number');
            if (numSpan) numSpan.textContent = 'Вопрос ' + (index + 1);
        });
        window.checkEmptyState();
    };

    window.addOption = function (btn) {
        const container = btn.previousElementSibling;
        const questionBlock = btn.closest('.question-block');
        const titleInput = questionBlock.querySelector('input[name*="[title]"]');
        const match = titleInput?.name.match(/questions\[(\d+)\]/);
        const uniqueId = match ? match[1] : Date.now();

        const div = document.createElement('div');
        div.className = 'option-row';
        div.style.cssText = 'display:flex; align-items:flex-start; gap:10px; margin-bottom:5px;';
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
        single_choice: 'Один вариант',
        multiple_choice: 'Несколько вариантов',
        dropdown: 'Выпадающий список',
        text_input: 'Текстовый ответ',
        file_upload: 'Загрузка файла',
    };

    window.createQuestionBlock = function (type, data = null) {
        const uniqueId = data?.id ? data.id : Date.now() + Math.floor(Math.random() * 1000);
        const div = document.createElement('div');
        div.className = 'question-block';

        const titleVal = data ? data.title : '';
        const imagePath = data ? data.image_path : null;
        let fileStatusText = 'Загрузить изображение';

        if (imagePath) {
            let fileName = imagePath.split('/').pop();
            if (fileName.length > 20) {
                fileName = fileName.slice(0, 10) + '...' + fileName.slice(-7);
            }
            fileStatusText = fileName;
        }

        const getError = (fieldName) => {
            const key = Object.keys(serverErrors).find((k) =>
                k.includes(`questions.${uniqueId}.${fieldName}`) || (k.startsWith('questions.') && k.endsWith(`.${fieldName}`))
            );
            return key ? serverErrors[key][0] : '';
        };

        const questionTitleError = getError('title');
        const imageError = getError('image');
        const hiddenIdField = data?.id ? `<input type="hidden" name="questions[${uniqueId}][id]" value="${data.id}">` : '';

        let html = `
            <div class="question-handle">:::</div>
            <span class="question-number">Вопрос</span>
            <span class="question-type-label">${typeNames[type] || type}</span>
            <span class="btn-delete" onclick="this.parentElement.remove(); updateQuestionNumbers(); checkEmptyState();">Удалить</span>

            <div class="question-content">
                ${hiddenIdField}
                <label>Заголовок вопроса <span style="color:red">*</span></label>
                <input type="text" class="q-input validate-me ${questionTitleError ? 'input-error' : ''}"
                       name="questions[${uniqueId}][title]" value="${titleVal}" placeholder="Введите вопрос">
                <div class="error-msg">${questionTitleError}</div>

                <div class="question-setting-group">
                    <label class="file-upload" data-has-image="${imagePath ? 'true' : 'false'}">Изображение к вопросу
                        <input type="file" name="questions[${uniqueId}][image]" accept="image/*" class="question-image-input ${imageError ? 'input-error' : ''}">
                        <input type="hidden" name="questions[${uniqueId}][image_deleted]" value="0" class="image-delete-flag">
                        <span class="nav-link2">${fileStatusText}</span>
                    </label>
                    <div class="error-msg">${imageError}</div>
                </div>

                <input type="hidden" name="questions[${uniqueId}][type]" value="${type}">
        `;

        if (['single_choice', 'multiple_choice', 'dropdown'].includes(type)) {
            html += `<label>Варианты ответов:</label><div class="options-container">`;
            const optionsToLoad = data?.options?.length ? data.options : [''];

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

            html += `</div><button type="button" class="nav-link2" onclick="addOption(this)">+ Добавить вариант</button>`;
        } else if (type === 'file_upload') {
            html += `<div style="margin: 15px 0; background: var(--input-bg); padding: 10px; border: 1px dashed var(--brand-purple-border); color: var(--text-muted);">Разрешены стандартные форматы (до 2 МБ).</div>`;
        }

        html += `
                <div style="margin-top: 15px;">
                    <label>
                        <input type="checkbox" name="questions[${uniqueId}][is_required]" value="1" ${data?.is_required ? 'checked' : ''}> Обязательный вопрос
                    </label>
                </div>
            </div>
        `;

        div.innerHTML = html;
        return div;
    };

    if (toolsList) {
        new Sortable(toolsList, {
            group: { name: 'shared', pull: 'clone', put: false },
            sort: false,
            animation: 150,
            onStart: () => { if (emptyState) emptyState.style.display = 'none'; },
            onEnd: () => window.checkEmptyState(),
        });
    }

    new Sortable(surveyBuilder, {
        group: 'shared',
        handle: '.question-handle',
        animation: 150,
        onAdd: (evt) => {
            const type = evt.item.getAttribute('data-type');
            evt.item.replaceWith(window.createQuestionBlock(type));
            window.updateQuestionNumbers();
        },
        onUpdate: () => window.updateQuestionNumbers(),
        onRemove: () => window.checkEmptyState(),
    });

    document.addEventListener('click', (e) => {
        const label = e.target.closest('.file-upload');
        if (!label) return;

        const fileInput = label.querySelector('input[type="file"]');
        const span = label.querySelector('span');
        const deleteFlag = label.querySelector('.image-delete-flag');
        const hasExistingImage = label.dataset.hasImage === 'true';

        if (hasExistingImage && fileInput.files.length === 0) {
            e.preventDefault();
            if (deleteFlag) deleteFlag.value = '1';
            span.textContent = 'Удалено (нажмите для загрузки)';
            label.dataset.hasImage = 'false';
            return;
        }
        if (fileInput.files.length > 0) {
            e.preventDefault();
            fileInput.value = '';
            span.textContent = 'Загрузить изображение';
            return;
        }
        if (deleteFlag?.value === '1') {
            deleteFlag.value = '0';
            if (span.textContent.includes('Удалено')) {
                span.textContent = 'Загрузить изображение';
            }
        }
    });

    document.addEventListener('change', (e) => {
        if (!e.target.classList.contains('question-image-input')) return;

        const fileInput = e.target;
        const file = fileInput.files[0];
        const container = fileInput.closest('.question-setting-group');
        const errorDiv = container?.querySelector('.error-msg');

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
        if (name.length > 20) name = name.slice(0, 10) + '...' + name.slice(-7);
        span.textContent = name;

        const deleteFlag = label.querySelector('.image-delete-flag');
        if (deleteFlag) deleteFlag.value = '0';
        label.dataset.hasImage = 'false';
    });

    function showError(input, message) {
        input.classList.add('input-error');
        const errorDiv =
            input.parentElement?.querySelector('.error-msg') ||
            (input.nextElementSibling?.classList.contains('error-msg') ? input.nextElementSibling : null) ||
            input.closest('.setting-group, .question-content')?.querySelector('.error-msg');

        if (errorDiv) errorDiv.innerText = message;
    }

    if (surveyForm) {
        surveyForm.addEventListener('submit', (event) => {
            let isValid = true;

            document.querySelectorAll('.input-error').forEach((el) => el.classList.remove('input-error'));
            document.querySelectorAll('.error-msg').forEach((el) => { el.innerText = ''; });

            const titleInput = document.querySelector('input[name="title"]');
            if (titleInput && !titleInput.value.trim()) {
                showError(titleInput, 'Укажите название опроса');
                isValid = false;
            }

            if (startDateInput) {
                if (!startDateInput.value.trim()) {
                    showError(startDateInput, 'Укажите дату начала.');
                    isValid = false;
                } else if (!config.isEdit && config.ekbMinDate && startDateInput.value < config.ekbMinDate) {
                    showError(startDateInput, 'Дата начала опроса не может быть в прошлом.');
                    isValid = false;
                }
            }

            if (endDateInput && foreverCheckbox && !foreverCheckbox.checked && !endDateInput.value.trim()) {
                showError(endDateInput, 'Дата окончания обязательна.');
                isValid = false;
            }

            const questions = surveyBuilder.querySelectorAll('.question-block');
            const dropZoneError = document.querySelector('.canvas-area .error-msg');
            if (questions.length === 0) {
                surveyBuilder.classList.add('input-error');
                if (dropZoneError) dropZoneError.innerText = 'Добавьте хотя бы один вопрос.';
                isValid = false;
            }

            document.querySelectorAll('.validate-me').forEach((input) => {
                if (!input.value.trim()) {
                    showError(input, 'Заполните это поле');
                    isValid = false;
                }
            });

            if (!isValid) {
                event.preventDefault();
                document.querySelector('.input-error')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });
    }

    if (config.savedQuestions?.length) {
        if (emptyState) emptyState.style.display = 'none';
        config.savedQuestions.forEach((q) => {
            surveyBuilder.appendChild(window.createQuestionBlock(q.type, q));
        });
        window.updateQuestionNumbers();
    }
}

function initResultsCharts() {
    if (!document.querySelector('.results-container')) return;

    Chart.register(ChartDataLabels);

    const { chartsData = {}, stats = {} } = window.resultsConfig || {};
    const chartInstances = {};

    const ctxPeak = document.getElementById('peakChart');
    if (ctxPeak && stats.peak_dates) {
        new Chart(ctxPeak, {
            type: 'line',
            data: {
                labels: stats.peak_dates,
                datasets: [{
                    label: 'Прохождения',
                    data: stats.peak_counts || [],
                    borderColor: '#966EBD',
                    backgroundColor: 'rgba(150, 110, 189, 0.12)',
                    fill: true,
                    tension: 0.4,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1, precision: 0 } },
                },
                plugins: { datalabels: { display: false } },
            },
        });
    }

    const palette = [
        '#966EBD', '#FFC26D', '#8F65B8', '#9E78C4', '#A27FCC', '#8A60B2',
        '#9A73C0', '#FFBE5F', '#FFC978', '#F5B85E', '#FFD084', '#FFB957',
    ];

    function createQuestionChart(canvasId, type, qId) {
        const canvas = document.getElementById(canvasId);
        const data = chartsData[qId];
        if (!canvas || !data) return;

        if (chartInstances[canvasId]) {
            chartInstances[canvasId].destroy();
        }

        const cfg = {
            type,
            data: {
                labels: data.labels,
                datasets: [{
                    label: 'Ответы',
                    data: data.data,
                    backgroundColor: palette,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    datalabels: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (context) => `${context.label}: ${context.raw} (${data.percent[context.dataIndex]}%)`,
                        },
                    },
                },
                scales: {},
            },
        };

        if (type === 'bar') {
            cfg.options.indexAxis = 'y';
            cfg.options.scales = {
                x: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1,
                        callback: (value) => (Number.isInteger(value) ? value : null),
                    },
                },
                y: { grid: { display: false } },
            };
            cfg.options.layout = { padding: { right: 42 } };
            cfg.options.plugins.datalabels = {
                anchor: 'end',
                align: 'right',
                clamp: true,
                clip: false,
                formatter: (_value, ctx) => `${data.percent[ctx.dataIndex]}%`,
                color: '#7B4FA6',
            };
        } else if (type === 'pie' || type === 'doughnut') {
            cfg.options.plugins.datalabels = {
                formatter: (_value, ctx) => {
                    const percent = data.percent[ctx.dataIndex];
                    return percent > 5 ? `${percent}%` : '';
                },
                color: '#fff',
                textShadowBlur: 2,
                textShadowColor: 'rgba(0,0,0,0.5)',
                font: { weight: 'bold' },
            };
        }

        chartInstances[canvasId] = new Chart(canvas.getContext('2d'), cfg);
    }

    window.updateChartType = (canvasId, newType, qId) => createQuestionChart(canvasId, newType, qId);

    Object.keys(chartsData).forEach((qId) => {
        createQuestionChart('chart-' + qId, 'bar', qId);
    });
}

function initCopyLinkButtons() {
    document.querySelectorAll('.js-get-link').forEach((button) => {
        button.addEventListener('click', async (e) => {
            e.preventDefault();
            const surveyId = button.getAttribute('data-id');

            try {
                const response = await fetch(`/surveys/${surveyId}/get-link`);
                if (!response.ok) throw new Error('Server response not ok');

                const data = await response.json();
                if (data.link) {
                    prompt('Скопируйте ссылку на опрос:', data.link);
                }
            } catch (error) {
                console.error('Ошибка получения ссылки:', error);
                alert('Не удалось получить ссылку. Проверьте соединение или права доступа.');
            }
        });
    });
}
