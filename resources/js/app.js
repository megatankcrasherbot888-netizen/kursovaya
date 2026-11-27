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
    initBranchedSurvey();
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

function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function getLocalNowForInput() {
    const now = new Date();
    const pad = (n) => String(n).padStart(2, '0');
    return `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}T${pad(now.getHours())}:${pad(now.getMinutes())}`;
}

function initSurveyBuilder() {
    const surveyBuilder = document.getElementById('survey-builder');
    if (!surveyBuilder) return;

    let questionCounter = 1;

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
            const minDate = config.ekbMinDate || nowValue;
            startDateInput.min = minDate;
            if (startDateInput.value && startDateInput.value < minDate) {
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
        const blocks = surveyBuilder.querySelectorAll('.question-block');
        blocks.forEach((block, index) => {
            const numSpan = block.querySelector('.question-number');
            if (numSpan) numSpan.textContent = 'Вопрос ' + (index + 1);

            const upBtn = block.querySelector('.btn-move-up');
            const downBtn = block.querySelector('.btn-move-down');
            if (upBtn) upBtn.disabled = index === 0;
            if (downBtn) downBtn.disabled = index === blocks.length - 1;
        });
        window.checkEmptyState();
    };

    window.moveQuestion = function (btn, direction) {
        const block = btn.closest('.question-block');
        if (!block) return;

        const sibling = direction === -1 ? block.previousElementSibling : block.nextElementSibling;
        if (!sibling || !sibling.classList.contains('question-block')) return;

        // Reset previous transition/transform/zIndex for rapid clicks
        block.style.transition = '';
        block.style.transform = '';
        block.style.zIndex = '';
        sibling.style.transition = '';
        sibling.style.transform = '';
        sibling.style.zIndex = '';

        // First
        const firstBlockRect = block.getBoundingClientRect();
        const firstSiblingRect = sibling.getBoundingClientRect();

        // DOM Swap
        if (direction === -1) {
            block.parentNode.insertBefore(block, sibling);
        } else {
            block.parentNode.insertBefore(sibling, block);
        }
        window.updateQuestionNumbers();
        window.syncBranchSelects();

        // Last
        const lastBlockRect = block.getBoundingClientRect();
        const lastSiblingRect = sibling.getBoundingClientRect();

        // Invert
        const deltaBlockY = firstBlockRect.top - lastBlockRect.top;
        const deltaSiblingY = firstSiblingRect.top - lastSiblingRect.top;

        block.style.transition = 'none';
        block.style.transform = `translate3d(0, ${deltaBlockY}px, 0)`;
        block.style.zIndex = '5';

        sibling.style.transition = 'none';
        sibling.style.transform = `translate3d(0, ${deltaSiblingY}px, 0)`;

        // Force reflow
        void block.offsetHeight;

        // Play
        const flipTransition = 'transform 260ms cubic-bezier(0.22, 1, 0.36, 1)';
        block.style.transition = flipTransition;
        block.style.transform = 'translate3d(0, 0, 0)';

        sibling.style.transition = flipTransition;
        sibling.style.transform = 'translate3d(0, 0, 0)';

        let cleaned = false;
        const cleanup = () => {
            if (cleaned) return;
            cleaned = true;
            block.style.transition = '';
            block.style.transform = '';
            block.style.zIndex = '';
            sibling.style.transition = '';
            sibling.style.transform = '';
            sibling.style.zIndex = '';
        };

        block.addEventListener('transitionend', cleanup, { once: true });
        setTimeout(cleanup, 320);

        block.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    };

    window.syncBranchSelects = function () {
        const blocks = Array.from(surveyBuilder.querySelectorAll('.question-block'));
        const blockInfos = blocks.map((b, idx) => {
            const key = b.dataset.questionKey || '';
            const titleInput = b.querySelector('.q-title-input');
            const title = titleInput?.value.trim() || `(без названия)`;
            return {
                block: b,
                key,
                index: idx,
                number: idx + 1,
                title,
            };
        });

        blockInfos.forEach((info, i) => {
            // Option branch selects
            const optSelects = info.block.querySelectorAll('.option-branch-select');
            optSelects.forEach((sel) => {
                const currentVal = sel.value || sel.dataset.selected || '';
                sel.innerHTML = '';

                const defOpt = document.createElement('option');
                defOpt.value = '';
                defOpt.textContent = 'По умолчанию';
                sel.appendChild(defOpt);

                for (let j = i + 1; j < blockInfos.length; j++) {
                    const opt = document.createElement('option');
                    opt.value = blockInfos[j].key;
                    const shortTitle = blockInfos[j].title.length > 15
                        ? blockInfos[j].title.slice(0, 15) + '...'
                        : blockInfos[j].title;
                    opt.textContent = `→ Вопрос ${blockInfos[j].number}: ${shortTitle}`;
                    sel.appendChild(opt);
                }

                const endOpt = document.createElement('option');
                endOpt.value = 'end';
                endOpt.textContent = '✓ Завершить опрос';
                sel.appendChild(endOpt);

                const availableVals = Array.from(sel.options).map((o) => o.value);
                if (availableVals.includes(currentVal)) {
                    sel.value = currentVal;
                } else {
                    sel.value = '';
                }
                sel.dataset.selected = sel.value;
                sel.classList.toggle('has-branch', sel.value !== '');
            });

            // Question branch select
            const qSelect = info.block.querySelector('.question-branch-select');
            if (qSelect) {
                const currentVal = qSelect.value || qSelect.dataset.selected || '';
                qSelect.innerHTML = '';

                const defOpt = document.createElement('option');
                defOpt.value = '';
                defOpt.textContent = 'Далее по порядку';
                qSelect.appendChild(defOpt);

                for (let j = i + 1; j < blockInfos.length; j++) {
                    const opt = document.createElement('option');
                    opt.value = blockInfos[j].key;
                    const shortTitle = blockInfos[j].title.length > 15
                        ? blockInfos[j].title.slice(0, 15) + '...'
                        : blockInfos[j].title;
                    opt.textContent = `→ Вопрос ${blockInfos[j].number}: ${shortTitle}`;
                    qSelect.appendChild(opt);
                }

                const endOpt = document.createElement('option');
                endOpt.value = 'end';
                endOpt.textContent = '✓ Завершить опрос';
                qSelect.appendChild(endOpt);

                const availableVals = Array.from(qSelect.options).map((o) => o.value);
                if (availableVals.includes(currentVal)) {
                    qSelect.value = currentVal;
                } else {
                    qSelect.value = '';
                }
                qSelect.dataset.selected = qSelect.value;
                qSelect.classList.toggle('has-branch', qSelect.value !== '');
            }
        });
    };

    window.setSurveyType = function (type) {
        const isBranched = type === 'branched';
        surveyBuilder.classList.toggle('is-branched-mode', isBranched);
        const hint = document.getElementById('branch-hint');
        if (hint) hint.style.display = isBranched ? 'block' : 'none';
        document.querySelectorAll('.survey-type-option').forEach((el) => {
            const input = el.querySelector('input[type="radio"]');
            const active = input && input.value === type;
            el.classList.toggle('active', active);
            if (input && active) input.checked = true;
        });
        window.syncBranchSelects();
    };

    window.addOption = function (btn) {
        const questionBlock = btn.closest('.question-block');
        const container = questionBlock?.querySelector('.options-container');
        if (!container) return;

        let uniqueId = container.dataset.uniqueId;
        if (!uniqueId) {
            uniqueId = questionBlock?.dataset?.questionKey || ('new_' + (questionCounter++));
            container.dataset.uniqueId = uniqueId;
        }

        const typeInput = questionBlock?.querySelector('input[name*="[type]"]');
        const type = typeInput?.value || '';
        const isBranchChoice = ['single_choice', 'dropdown'].includes(type);

        let optCounter = parseInt(container.dataset.optCounter || '0', 10) + 1;
        container.dataset.optCounter = optCounter;
        const optIndex = 'new_' + optCounter;

        const div = document.createElement('div');
        div.className = 'option-row';
        div.innerHTML = `
            <div class="option-input-wrap">
                <input type="text" class="q-input validate-me" name="questions[${uniqueId}][options][${optIndex}][text]" placeholder="Новый вариант">
                <div class="error-msg"></div>
            </div>
            ${isBranchChoice ? `
                <select class="branch-select option-branch-select"
                        name="questions[${uniqueId}][options][${optIndex}][next_target]"
                        data-selected=""
                        title="Куда перейти при выборе этого варианта">
                </select>
            ` : ''}
            <button type="button" class="nav-link2 option-remove-btn" onclick="this.parentElement.remove(); window.syncBranchSelects();" title="Удалить вариант" aria-label="Удалить вариант">
                <svg class="ui-icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/></svg>
            </button>
        `;
        container.appendChild(div);
        window.syncBranchSelects();
    };

    const typeNames = {
        single_choice: 'Один вариант',
        multiple_choice: 'Несколько вариантов',
        dropdown: 'Выпадающий список',
        text_input: 'Текстовый ответ',
        file_upload: 'Загрузка файла',
    };

    window.createQuestionBlock = function (type, data = null) {
        const uniqueId = data?.form_key || (data?.id ? String(data.id) : ('new_' + (questionCounter++)));
        const div = document.createElement('div');
        div.className = 'question-block';
        div.dataset.questionKey = uniqueId;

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
                k === `questions.${uniqueId}.${fieldName}` || k.startsWith(`questions.${uniqueId}.${fieldName}.`)
            );
            return key ? serverErrors[key][0] : '';
        };

        const questionTitleError = getError('title');
        const imageError = getError('image');
        const optionsError = getError('options');
        const hiddenIdField = data?.id ? `<input type="hidden" name="questions[${uniqueId}][id]" value="${data.id}">` : '';
        const qNextTarget = data?.next_target || '';

        let html = `
            <div class="question-block-header">
                <div class="question-header-left">
                    <div class="question-handle" title="Перетащите для изменения порядка">
                        <svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor">
                            <circle cx="5" cy="3" r="1.5"/>
                            <circle cx="11" cy="3" r="1.5"/>
                            <circle cx="5" cy="8" r="1.5"/>
                            <circle cx="11" cy="8" r="1.5"/>
                            <circle cx="5" cy="13" r="1.5"/>
                            <circle cx="11" cy="13" r="1.5"/>
                        </svg>
                    </div>
                    <span class="question-number">Вопрос</span>
                    <span class="question-type-label">${escapeHtml(typeNames[type] || type)}</span>
                </div>
                <div class="question-block-actions">
                    <button type="button" class="btn-move btn-move-up" onclick="window.moveQuestion(this, -1)" title="Сдвинуть вверх">↑</button>
                    <button type="button" class="btn-move btn-move-down" onclick="window.moveQuestion(this, 1)" title="Сдвинуть вниз">↓</button>
                    <button type="button" class="btn-delete" onclick="this.closest('.question-block').remove(); window.updateQuestionNumbers(); window.syncBranchSelects(); window.checkEmptyState();" title="Удалить вопрос">Удалить</button>
                </div>
            </div>

            <div class="question-content">
                ${hiddenIdField}
                <div class="question-field-group">
                    <label>Заголовок вопроса <span class="required-mark">*</span></label>
                    <input type="text" class="q-input q-title-input validate-me ${questionTitleError ? 'input-error' : ''}"
                           name="questions[${uniqueId}][title]" value="${escapeHtml(titleVal)}" placeholder="Введите вопрос">
                    <div class="error-msg">${escapeHtml(questionTitleError)}</div>
                </div>

                <div class="question-setting-group">
                    <label class="file-upload" data-has-image="${imagePath ? 'true' : 'false'}">Изображение к вопросу
                        <input type="file" name="questions[${uniqueId}][image]" accept="image/*" class="question-image-input ${imageError ? 'input-error' : ''}">
                        <input type="hidden" name="questions[${uniqueId}][image_deleted]" value="0" class="image-delete-flag">
                        <span class="nav-link2 file-upload-btn">${escapeHtml(fileStatusText)}</span>
                    </label>
                    <div class="error-msg">${escapeHtml(imageError)}</div>
                </div>

                <input type="hidden" name="questions[${uniqueId}][type]" value="${escapeHtml(type)}">
        `;

        if (['single_choice', 'multiple_choice', 'dropdown'].includes(type)) {
            let optCounter = 0;
            const rawOptions = Array.isArray(data?.options)
                ? data.options
                : (data?.options && typeof data.options === 'object' ? Object.values(data.options) : []);
            const optionsToLoad = rawOptions.length ? rawOptions : [''];
            const isBranchChoice = ['single_choice', 'dropdown'].includes(type);

            let optionsHtml = '';
            optionsToLoad.forEach((opt) => {
                optCounter++;
                const optIndex = optCounter;
                let optId = null;
                let optText = '';
                let optNextTarget = '';

                if (typeof opt === 'object' && opt !== null) {
                    optId = opt.id || null;
                    optText = opt.text !== undefined ? opt.text : (opt.option_text !== undefined ? opt.option_text : '');
                    optNextTarget = opt.next_target || '';
                } else {
                    optText = opt || '';
                }

                const hiddenOptId = optId ? `<input type="hidden" name="questions[${uniqueId}][options][${optIndex}][id]" value="${optId}">` : '';

                optionsHtml += `
                    <div class="option-row">
                        <div class="option-input-wrap">
                            ${hiddenOptId}
                            <input type="text" class="q-input validate-me" name="questions[${uniqueId}][options][${optIndex}][text]" value="${escapeHtml(optText)}" placeholder="Ответ ${optCounter}">
                            <div class="error-msg"></div>
                        </div>
                        ${isBranchChoice ? `
                            <select class="branch-select option-branch-select"
                                    name="questions[${uniqueId}][options][${optIndex}][next_target]"
                                    data-selected="${escapeHtml(optNextTarget)}"
                                    title="Куда перейти при выборе этого варианта">
                            </select>
                        ` : ''}
                        ${optCounter > 1 ? `<button type="button" class="nav-link2 option-remove-btn" onclick="this.parentElement.remove(); window.syncBranchSelects();" title="Удалить вариант" aria-label="Удалить вариант"><svg class="ui-icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/></svg></button>` : ''}
                    </div>`;
            });

            html += `<div class="question-field-group"><label>Варианты ответов</label><div class="options-container" data-unique-id="${uniqueId}" data-opt-counter="${optCounter}">` + optionsHtml;
            html += `</div><div class="error-msg">${escapeHtml(optionsError)}</div><button type="button" class="nav-link2 add-option-btn" onclick="addOption(this)">+ Добавить вариант</button></div>`;
        } else if (type === 'file_upload') {
            html += `<div class="file-upload-hint">Разрешены стандартные форматы (до 2 МБ).</div>`;
        }

        const isChoiceWithBranch = ['single_choice', 'dropdown'].includes(type);
        const branchLabel = isChoiceWithBranch ? 'Если переход не задан:' : 'После ответа:';

        html += `
                <div class="question-bottom-row">
                    <label class="required-checkbox-label">
                        <input type="checkbox" name="questions[${uniqueId}][is_required]" value="1" ${data?.is_required ? 'checked' : ''}> Обязательный вопрос
                    </label>
                    <div class="question-branch-footer">
                        <span class="branch-footer-label">${branchLabel}</span>
                        <select class="branch-select question-branch-select"
                                name="questions[${uniqueId}][next_target]"
                                data-selected="${escapeHtml(qNextTarget)}"
                                title="Куда перейти после этого вопроса">
                        </select>
                    </div>
                </div>
            </div>
        `;

        div.innerHTML = html;

        const titleInput = div.querySelector('.q-title-input');
        if (titleInput) {
            titleInput.addEventListener('input', () => window.syncBranchSelects());
        }

        return div;
    };

    if (toolsList) {
        let isDraggingTool = false;
        const leftSidebar = toolsList.closest('.sidebar-left');
        const canvasArea = surveyBuilder.closest('.canvas-area');
        let dragLayerTimer = null;
        let dragLayerObserver = null;

        const setTopDragLayer = (targetEl) => {
            if (dragLayerTimer) {
                clearTimeout(dragLayerTimer);
                dragLayerTimer = null;
            }
            leftSidebar?.classList.toggle('is-drag-layer-top', targetEl === leftSidebar);
            canvasArea?.classList.toggle('is-drag-layer-top', targetEl === canvasArea);
        };

        const syncDragLayer = () => {
            if (toolsList.querySelector('.sortable-ghost')) {
                setTopDragLayer(leftSidebar);
            } else if (surveyBuilder.querySelector('.sortable-ghost')) {
                setTopDragLayer(canvasArea);
            }
        };

        new Sortable(toolsList, {
            group: { name: 'shared', pull: 'clone', put: false },
            sort: false,
            forceFallback: true,
            fallbackOnBody: true,
            fallbackTolerance: 4,
            animation: 220,
            easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
            swapThreshold: 0.65,
            ghostClass: 'sortable-ghost',
            chosenClass: 'sortable-chosen',
            dragClass: 'sortable-drag',
            fallbackClass: 'sortable-fallback',
            onStart: () => {
                isDraggingTool = true;
                setTopDragLayer(leftSidebar);
                if (dragLayerObserver) {
                    dragLayerObserver.disconnect();
                }
                dragLayerObserver = new MutationObserver(syncDragLayer);
                dragLayerObserver.observe(toolsList, { childList: true });
                dragLayerObserver.observe(surveyBuilder, { childList: true });
                if (emptyState) emptyState.style.display = 'none';
                surveyBuilder.classList.add('is-dragover');
            },
            onMove: (evt) => {
                if (evt.to === surveyBuilder) {
                    setTopDragLayer(canvasArea);
                } else if (evt.to === toolsList) {
                    setTopDragLayer(leftSidebar);
                }
            },
            onEnd: () => {
                if (dragLayerObserver) {
                    dragLayerObserver.disconnect();
                    dragLayerObserver = null;
                }
                dragLayerTimer = setTimeout(() => {
                    leftSidebar?.classList.remove('is-drag-layer-top');
                    canvasArea?.classList.remove('is-drag-layer-top');
                    dragLayerTimer = null;
                }, 320);
                surveyBuilder.classList.remove('is-dragover');
                window.checkEmptyState();
                setTimeout(() => { isDraggingTool = false; }, 120);
            },
        });

        toolsList.addEventListener('click', (e) => {
            if (isDraggingTool) return;
            const item = e.target.closest('.tool-item');
            if (!item || !toolsList.contains(item)) return;
            const type = item.getAttribute('data-type');
            if (!type) return;
            if (emptyState) emptyState.style.display = 'none';
            const newBlock = window.createQuestionBlock(type);
            newBlock.classList.add('question-appear');
            newBlock.addEventListener('animationend', () => {
                newBlock.classList.remove('question-appear');
            }, { once: true });
            surveyBuilder.appendChild(newBlock);
            window.updateQuestionNumbers();
            window.syncBranchSelects();
            newBlock.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            const titleInput = newBlock.querySelector('.q-title-input');
            if (titleInput) titleInput.focus();
        });
    }

    new Sortable(surveyBuilder, {
        group: 'shared',
        draggable: '.question-block, .tool-item',
        filter: '.empty-state',
        handle: '.question-handle',
        forceFallback: true,
        fallbackOnBody: true,
        fallbackTolerance: 4,
        animation: 260,
        easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
        invertSwap: true,
        swapThreshold: 0.65,
        invertedSwapThreshold: 0.65,
        ghostClass: 'sortable-ghost',
        chosenClass: 'sortable-chosen',
        dragClass: 'sortable-drag',
        fallbackClass: 'sortable-fallback',
        onStart: () => {
            document.body.classList.add('is-sorting');
        },
        onEnd: () => {
            document.body.classList.remove('is-sorting');
        },
        onAdd: (evt) => {
            surveyBuilder.classList.remove('is-dragover');
            const type = evt.item.getAttribute('data-type');
            const newBlock = window.createQuestionBlock(type);
            newBlock.classList.add('question-appear');
            newBlock.addEventListener('animationend', () => {
                newBlock.classList.remove('question-appear');
            }, { once: true });
            evt.item.replaceWith(newBlock);
            window.updateQuestionNumbers();
            window.syncBranchSelects();
            const titleInput = newBlock.querySelector('.q-title-input');
            if (titleInput) titleInput.focus();
        },
        onUpdate: () => {
            window.updateQuestionNumbers();
            window.syncBranchSelects();
        },
        onRemove: () => {
            window.checkEmptyState();
            window.syncBranchSelects();
        },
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

            if (endDateInput && foreverCheckbox && !foreverCheckbox.checked) {
                if (!endDateInput.value.trim()) {
                    showError(endDateInput, 'Дата окончания обязательна.');
                    isValid = false;
                } else if (startDateInput && startDateInput.value.trim() && endDateInput.value <= startDateInput.value) {
                    showError(endDateInput, 'Дата окончания должна быть позже даты начала.');
                    isValid = false;
                }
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
        let maxNewNum = 0;
        config.savedQuestions.forEach((q) => {
            const match = String(q.form_key || '').match(/^new_(\d+)$/);
            if (match) {
                const num = parseInt(match[1], 10);
                if (num > maxNewNum) maxNewNum = num;
            }
        });
        if (maxNewNum >= questionCounter) {
            questionCounter = maxNewNum + 1;
        }

        if (emptyState) emptyState.style.display = 'none';
        config.savedQuestions.forEach((q) => {
            surveyBuilder.appendChild(window.createQuestionBlock(q.type, q));
        });
        window.updateQuestionNumbers();
    }

    window.setSurveyType(config.surveyType || 'linear');

    document.addEventListener('change', (e) => {
        if (e.target.classList.contains('branch-select')) {
            e.target.dataset.selected = e.target.value;
            e.target.classList.toggle('has-branch', e.target.value !== '');
        }
    });
}

function getChartThemeColors() {
    const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
    return {
        isDark,
        textColor: isDark ? '#A1A1AA' : '#52525E',
        gridColor: isDark ? 'rgba(255, 255, 255, 0.06)' : 'rgba(15, 15, 25, 0.06)',
        barLabelColor: isDark ? '#F4F4F6' : '#6E4499',
        legendColor: isDark ? '#F4F4F6' : '#111116',
        sliceBorder: isDark ? '#131319' : '#FFFFFF',
    };
}

function initResultsCharts() {
    if (!document.querySelector('.results-container')) return;

    Chart.register(ChartDataLabels);
    Chart.defaults.font.family = "'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif";
    Chart.defaults.font.size = 12;

    const { chartsData = {}, stats = {} } = window.resultsConfig || {};
    const chartInstances = {};
    const chartTypes = {};
    let peakChartInstance = null;
    let durationChartInstance = null;
    let durationChartType = 'bar';

    function createPeakChart() {
        const ctxPeak = document.getElementById('peakChart');
        if (!ctxPeak || !stats.peak_dates) return;

        if (peakChartInstance) {
            peakChartInstance.destroy();
        }

        const theme = getChartThemeColors();
        const peakCounts = (stats.peak_counts || []).map((v) => Number(v) || 0);
        const peakMax = Math.max(1, ...peakCounts);

        peakChartInstance = new Chart(ctxPeak, {
            type: 'line',
            data: {
                labels: stats.peak_dates,
                datasets: [{
                    label: 'Прохождения',
                    data: peakCounts,
                    borderColor: '#966EBD',
                    backgroundColor: 'rgba(150, 110, 189, 0.10)',
                    borderWidth: 2,
                    pointRadius: 3,
                    pointHoverRadius: 5,
                    pointBackgroundColor: '#966EBD',
                    fill: true,
                    tension: 0.35,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                transitions: {
                    hide: {
                        animations: {
                            x: { duration: 0 },
                            y: { duration: 0 },
                        },
                    },
                    show: {
                        animations: {
                            x: { duration: 0 },
                            y: { duration: 0 },
                        },
                    },
                },
                scales: {
                    x: {
                        ticks: { color: theme.textColor },
                        grid: { color: theme.gridColor },
                    },
                    y: {
                        beginAtZero: true,
                        min: 0,
                        max: peakMax,
                        ticks: {
                            ...(peakMax <= 5 ? { stepSize: 1 } : {}),
                            precision: 0,
                            color: theme.textColor,
                        },
                        grid: { color: theme.gridColor },
                    },
                },
                plugins: {
                    legend: {
                        labels: { color: theme.legendColor },
                    },
                    datalabels: { display: false },
                },
            },
        });
    }

    function createDurationChart(type = 'bar') {
        const ctxDuration = document.getElementById('durationChart');
        if (!ctxDuration || !stats.duration_buckets_labels) return;

        durationChartType = type;

        if (durationChartInstance) {
            durationChartInstance.destroy();
        }

        const theme = getChartThemeColors();
        const rawData = (stats.duration_buckets_data || []).map((v) => Number(v) || 0);
        const maxDuration = Math.max(1, ...rawData);
        const total = rawData.reduce((acc, v) => acc + v, 0);
        const percent = total > 0
            ? rawData.map((v) => Math.round((v / total) * 1000) / 10)
            : rawData.map(() => 0);

        const colors = ['#966EBD', '#74549E', '#FFC26D', '#E5A850'];
        const isCircular = type === 'pie' || type === 'doughnut';

        const cfg = {
            type,
            data: {
                labels: stats.duration_buckets_labels,
                datasets: [{
                    label: 'Анкет',
                    data: rawData,
                    backgroundColor: colors,
                    borderColor: isCircular ? theme.sliceBorder : 'transparent',
                    borderWidth: isCircular ? 2 : 0,
                    hoverOffset: isCircular ? 4 : 0,
                    borderRadius: type === 'bar' ? 6 : 0,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: isCircular,
                        labels: { color: theme.legendColor },
                    },
                    tooltip: {
                        callbacks: {
                            label: (context) => `${context.label}: ${context.raw} (${percent[context.dataIndex]}%)`,
                        },
                    },
                    datalabels: { display: false },
                },
                scales: {},
            },
        };

        if (type === 'bar') {
            cfg.options.layout = { padding: { top: 28 } };
            cfg.options.scales = {
                x: {
                    ticks: { color: theme.textColor },
                    grid: { display: false },
                },
                y: {
                    beginAtZero: true,
                    ticks: {
                        ...(maxDuration <= 5 ? { stepSize: 1 } : {}),
                        precision: 0,
                        color: theme.textColor,
                    },
                    grid: { color: theme.gridColor },
                },
            };
            cfg.options.plugins.datalabels = {
                display: true,
                anchor: 'end',
                align: 'top',
                clamp: true,
                clip: false,
                color: theme.barLabelColor,
                formatter: (val, ctx) => (val > 0 ? `${val} (${percent[ctx.dataIndex]}%)` : ''),
                font: { weight: '600', size: 11 },
            };
        } else if (isCircular) {
            cfg.options.plugins.datalabels = {
                display: true,
                formatter: (_value, ctx) => {
                    const p = percent[ctx.dataIndex];
                    return p > 5 ? `${p}%` : '';
                },
                color: '#fff',
                textShadowBlur: 2,
                textShadowColor: 'rgba(0,0,0,0.45)',
                font: { weight: '600', size: 11 },
            };
        }

        durationChartInstance = new Chart(ctxDuration, cfg);
    }

    createPeakChart();
    createDurationChart();

    const palette = [
        '#966EBD', '#FFC26D', '#74549E', '#E5A850', '#B392D4',
        '#FFD699', '#64748B', '#5BA88F', '#D97777', '#8B9DC3',
    ];

    function createQuestionChart(canvasId, type, qId) {
        const canvas = document.getElementById(canvasId);
        const data = chartsData[qId];
        if (!canvas || !data) return;

        if (chartInstances[canvasId]) {
            chartInstances[canvasId].destroy();
        }

        const theme = getChartThemeColors();
        const isCircular = type === 'pie' || type === 'doughnut';

        const cfg = {
            type,
            data: {
                labels: data.labels,
                datasets: [{
                    label: 'Ответы',
                    data: data.data,
                    backgroundColor: palette,
                    borderColor: isCircular ? theme.sliceBorder : 'transparent',
                    borderWidth: isCircular ? 2 : 0,
                    hoverOffset: isCircular ? 4 : 0,
                    borderRadius: type === 'bar' ? 6 : 0,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: isCircular,
                        labels: { color: theme.legendColor },
                    },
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
                        color: theme.textColor,
                    },
                    grid: { color: theme.gridColor },
                },
                y: {
                    grid: { display: false },
                    ticks: { color: theme.textColor },
                },
            };
            cfg.options.layout = { padding: { right: 42 } };
            cfg.options.plugins.datalabels = {
                anchor: 'end',
                align: 'right',
                clamp: true,
                clip: false,
                formatter: (_value, ctx) => `${data.percent[ctx.dataIndex]}%`,
                color: theme.barLabelColor,
                font: { weight: '600', size: 11 },
            };
        } else if (type === 'pie' || type === 'doughnut') {
            cfg.options.plugins.datalabels = {
                formatter: (_value, ctx) => {
                    const percent = data.percent[ctx.dataIndex];
                    return percent > 5 ? `${percent}%` : '';
                },
                color: '#fff',
                textShadowBlur: 2,
                textShadowColor: 'rgba(0,0,0,0.45)',
                font: { weight: '600', size: 11 },
            };
        }

        chartInstances[canvasId] = new Chart(canvas.getContext('2d'), cfg);
        chartTypes[canvasId] = type;
    }

    window.updateChartType = (canvasId, newType, qId) => createQuestionChart(canvasId, newType, qId);
    window.updateDurationChartType = (newType) => createDurationChart(newType);

    Object.keys(chartsData).forEach((qId) => {
        createQuestionChart('chart-' + qId, 'bar', qId);
    });

    window.addEventListener('themechange', () => {
        createPeakChart();
        createDurationChart(durationChartType);

        Object.keys(chartsData).forEach((qId) => {
            const canvasId = 'chart-' + qId;
            const currentType = chartTypes[canvasId] || 'bar';
            createQuestionChart(canvasId, currentType, qId);
        });
    });
}

window.showToast = function (message, type = 'success') {
    let container = document.querySelector('.toast-container');
    if (!container) {
        container = document.createElement('div');
        container.className = 'toast-container';
        document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    toast.className = `toast-item toast-${type}`;
    const icon = type === 'success'
        ? '<svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>'
        : '<svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 8v4"/><path d="M12 16h.01"/></svg>';
    toast.innerHTML = `<span class="toast-icon">${icon}</span><span class="toast-msg">${escapeHtml(message)}</span>`;

    container.appendChild(toast);

    requestAnimationFrame(() => {
        toast.classList.add('toast-visible');
    });

    setTimeout(() => {
        toast.classList.remove('toast-visible');
        toast.classList.add('toast-hiding');
        setTimeout(() => {
            toast.remove();
            if (container.children.length === 0) {
                container.remove();
            }
        }, 300);
    }, 3200);
};

window.copyTextToClipboard = async function (text) {
    if (!text) return false;

    try {
        if (navigator.clipboard && window.isSecureContext) {
            await navigator.clipboard.writeText(text);
            return true;
        }
    } catch (e) {
        // Fallback below
    }

    try {
        const textarea = document.createElement('textarea');
        textarea.value = text;
        textarea.style.position = 'fixed';
        textarea.style.left = '-999999px';
        textarea.style.top = '-999999px';
        textarea.setAttribute('readonly', '');
        document.body.appendChild(textarea);
        textarea.focus();
        textarea.select();
        const successful = document.execCommand('copy');
        textarea.remove();
        return successful;
    } catch (err) {
        console.error('Fallback copy failed', err);
        return false;
    }
};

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
                    const copied = await window.copyTextToClipboard(data.link);
                    if (copied) {
                        window.showToast('Ссылка на опрос скопирована в буфер обмена!', 'success');
                    } else {
                        window.showToast('Не удалось скопировать ссылку в буфер.', 'error');
                    }
                } else {
                    window.showToast('Не удалось получить ссылку.', 'error');
                }
            } catch (error) {
                console.error('Ошибка получения ссылки:', error);
                window.showToast('Не удалось получить ссылку.', 'error');
            }
        });
    });
}

function initBranchedSurvey() {
    const config = window.branchedSurveyConfig;
    if (!config || !config.questions || !config.questions.length) return;

    const form = document.getElementById('branched-survey-form');
    if (!form) return;

    const questionsMap = new Map();
    config.questions.forEach((q, idx) => {
        questionsMap.set(q.id, { ...q, orderIndex: idx });
    });
    const orderedIds = config.questions.map((q) => q.id);

    const cards = Array.from(form.querySelectorAll('.question-card[data-question-id]'));
    const cardsMap = new Map();
    cards.forEach((card) => {
        cardsMap.set(parseInt(card.dataset.questionId, 10), card);
    });

    const prevBtn = document.getElementById('branch-prev-btn');
    const nextBtn = document.getElementById('branch-next-btn');
    const submitBtn = document.getElementById('branch-submit-btn');
    const previewEnd = document.getElementById('branch-preview-end');
    const restartBtn = document.getElementById('branch-restart-btn');
    const stepNum = document.getElementById('branch-step-num');
    const progressFill = document.getElementById('branch-progress-fill');

    let history = [orderedIds[0]];
    let currentId = orderedIds[0];

    function getNextTarget(qId) {
        const q = questionsMap.get(qId);
        if (!q) return 'end';
        const card = cardsMap.get(qId);

        if (['single_choice', 'dropdown'].includes(q.type) && card) {
            let chosenVal = null;
            if (q.type === 'single_choice') {
                const checked = card.querySelector(`input[name="answers[${qId}]"]:checked`);
                if (checked) chosenVal = checked.value;
            } else if (q.type === 'dropdown') {
                const sel = card.querySelector(`select[name="answers[${qId}]"]`);
                if (sel && sel.value) chosenVal = sel.value;
            }

            if (chosenVal && q.options) {
                const opt = q.options.find((o) => String(o.id) === String(chosenVal));
                if (opt) {
                    if (opt.ends_survey) return 'end';
                    if (opt.next_question_id && questionsMap.has(opt.next_question_id)) {
                        return opt.next_question_id;
                    }
                }
            }
        }

        if (q.ends_survey) return 'end';
        if (q.next_question_id && questionsMap.has(q.next_question_id)) {
            return q.next_question_id;
        }

        const curIdx = q.orderIndex;
        if (curIdx + 1 < orderedIds.length) {
            return orderedIds[curIdx + 1];
        }

        return 'end';
    }

    function validateCurrentStep() {
        const q = questionsMap.get(currentId);
        const card = cardsMap.get(currentId);
        if (!q || !card) return true;

        const errorBox = card.querySelector('.js-step-error');
        if (errorBox) {
            errorBox.style.display = 'none';
            errorBox.textContent = '';
        }

        if (!q.is_required) return true;

        let hasAnswer = false;
        if (q.type === 'single_choice') {
            hasAnswer = !!card.querySelector(`input[name="answers[${currentId}]"]:checked`);
        } else if (q.type === 'multiple_choice') {
            hasAnswer = !!card.querySelector(`input[name="answers[${currentId}][]"]:checked`);
        } else if (q.type === 'dropdown') {
            const sel = card.querySelector(`select[name="answers[${currentId}]"]`);
            hasAnswer = !!(sel && sel.value);
        } else if (q.type === 'text_input') {
            const ta = card.querySelector(`textarea[name="answers[${currentId}]"]`);
            hasAnswer = !!(ta && ta.value.trim());
        } else if (q.type === 'file_upload') {
            const fi = card.querySelector(`input[name="answers[${currentId}]"]`);
            hasAnswer = !!(fi && fi.files && fi.files.length > 0);
        }

        if (!hasAnswer) {
            if (errorBox) {
                errorBox.textContent = 'Этот вопрос обязателен для ответа.';
                errorBox.style.display = 'block';
            }
            return false;
        }

        return true;
    }

    function updateProgress(isEnd) {
        if (!progressFill) return;
        if (isEnd) {
            progressFill.style.width = '100%';
        } else {
            const stepIndex = history.indexOf(currentId);
            const stepNumber = stepIndex >= 0 ? stepIndex + 1 : 1;
            const pct = Math.min(100, Math.round((stepNumber / orderedIds.length) * 100));
            progressFill.style.width = Math.max(20, pct) + '%';
        }
    }

    function updateNavButtons() {
        const nextTarget = getNextTarget(currentId);
        const isEnd = nextTarget === 'end';
        updateProgress(isEnd);

        if (isEnd) {
            if (nextBtn) nextBtn.style.display = 'none';
            if (!config.isPreview) {
                if (submitBtn) submitBtn.style.display = 'inline-block';
            } else {
                if (previewEnd) previewEnd.style.display = 'inline-flex';
            }
        } else {
            if (nextBtn) nextBtn.style.display = 'inline-block';
            if (submitBtn) submitBtn.style.display = 'none';
            if (previewEnd) previewEnd.style.display = 'none';
        }
    }

    function updateView() {
        cards.forEach((card) => {
            const cid = parseInt(card.dataset.questionId, 10);
            if (cid === currentId) {
                card.style.display = 'block';
                card.classList.remove('branch-card-active');
                void card.offsetWidth;
                card.classList.add('branch-card-active');
            } else {
                card.style.display = 'none';
            }
        });

        const stepIndex = history.indexOf(currentId);
        const stepNumber = stepIndex >= 0 ? stepIndex + 1 : 1;
        if (stepNum) stepNum.textContent = stepNumber;

        if (prevBtn) {
            prevBtn.style.display = history.length > 1 ? 'inline-block' : 'none';
        }

        updateNavButtons();
    }

    form.addEventListener('change', (e) => {
        const card = e.target.closest('.question-card');
        if (card && parseInt(card.dataset.questionId, 10) === currentId) {
            const errorBox = card.querySelector('.js-step-error');
            if (errorBox) errorBox.style.display = 'none';
            updateNavButtons();
        }
    });

    form.addEventListener('input', (e) => {
        const card = e.target.closest('.question-card');
        if (card && parseInt(card.dataset.questionId, 10) === currentId) {
            const errorBox = card.querySelector('.js-step-error');
            if (errorBox) errorBox.style.display = 'none';
            updateNavButtons();
        }
    });

    function advanceStep() {
        if (!validateCurrentStep()) return false;
        const nextTarget = getNextTarget(currentId);
        if (nextTarget !== 'end') {
            history.push(nextTarget);
            currentId = nextTarget;
            updateView();
            window.scrollTo({ top: form.offsetTop - 80, behavior: 'smooth' });
            return true;
        }
        return false;
    }

    form.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && e.target.tagName !== 'TEXTAREA') {
            if (getNextTarget(currentId) !== 'end') {
                e.preventDefault();
                advanceStep();
            }
        }
    });

    if (nextBtn) {
        nextBtn.addEventListener('click', () => {
            advanceStep();
        });
    }

    if (prevBtn) {
        prevBtn.addEventListener('click', () => {
            if (history.length > 1) {
                history.pop();
                currentId = history[history.length - 1];
                updateView();
                window.scrollTo({ top: form.offsetTop - 80, behavior: 'smooth' });
            }
        });
    }

    if (restartBtn) {
        restartBtn.addEventListener('click', () => {
            form.reset();
            history = [orderedIds[0]];
            currentId = orderedIds[0];
            updateView();
        });
    }

    form.addEventListener('submit', (e) => {
        if (getNextTarget(currentId) !== 'end') {
            e.preventDefault();
            advanceStep();
            return;
        }

        if (!validateCurrentStep()) {
            e.preventDefault();
            return;
        }

        // Disable all inputs of questions that are NOT in history
        cards.forEach((card) => {
            const cid = parseInt(card.dataset.questionId, 10);
            const isVisited = history.includes(cid);
            card.querySelectorAll('input, select, textarea').forEach((el) => {
                el.disabled = !isVisited;
            });
        });
    });

    // If server errors exist on page load, locate first card with error
    const cardWithError = cards.find((c) => c.querySelector('.error-message:not(.js-step-error)'));
    if (cardWithError) {
        const errId = parseInt(cardWithError.dataset.questionId, 10);
        if (errId && questionsMap.has(errId)) {
            const rebuiltHistory = [];
            const visited = new Set();
            let stepId = orderedIds[0];

            while (stepId && stepId !== 'end' && !visited.has(stepId)) {
                visited.add(stepId);
                rebuiltHistory.push(stepId);
                if (stepId === errId) break;
                stepId = getNextTarget(stepId);
            }

            if (rebuiltHistory.includes(errId)) {
                const targetIdx = rebuiltHistory.indexOf(errId);
                history = rebuiltHistory.slice(0, targetIdx + 1);
                currentId = errId;
            } else {
                history = [orderedIds[0]];
                currentId = orderedIds[0];
            }
        }
    }

    updateView();
}
