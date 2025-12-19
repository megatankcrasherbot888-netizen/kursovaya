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
