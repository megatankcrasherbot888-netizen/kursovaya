import './bootstrap';
import '../css/app.css';
import Alpine from 'alpinejs';
import Sortable from 'sortablejs';
import Chart from 'chart.js/auto';
import ChartDataLabels from 'chartjs-plugin-datalabels';
import QRCode from 'qrcode';

window.Alpine = Alpine;
Alpine.start();

document.addEventListener('DOMContentLoaded', () => {
    initAvatarAutoSubmit();
    initSurveyBuilder();
    initResultsCharts();
    initCopyLinkButtons();
    initShareModal();
    initBranchedSurvey();
    initSurveyResponseAutosave();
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
    const BUILDER_DRAFT_KEY = 'surveyhub_builder_draft_v1';
    const DRAFT_IMG_DB_NAME = 'surveyhub_builder_draft_db';
    const DRAFT_IMG_STORE = 'images';
    const autosaveStatusEl = document.getElementById('builder-autosave-status');
    const restoreBanner = document.getElementById('draft-restore-banner');
    const restoreTimeEl = document.getElementById('draft-restore-time');
    const restoreBtn = document.getElementById('draft-restore-btn');
    const clearBtn = document.getElementById('draft-clear-btn');
    let draftSaveTimer = null;
    let builderDraftReady = false;

    const openDraftImageDb = () => new Promise((resolve) => {
        try {
            if (typeof indexedDB === 'undefined') {
                resolve(null);
                return;
            }
            const req = indexedDB.open(DRAFT_IMG_DB_NAME, 1);
            req.onupgradeneeded = () => {
                const db = req.result;
                if (!db.objectStoreNames.contains(DRAFT_IMG_STORE)) {
                    db.createObjectStore(DRAFT_IMG_STORE, { keyPath: 'id' });
                }
            };
            req.onsuccess = () => resolve(req.result);
            req.onerror = () => resolve(null);
            req.onblocked = () => resolve(null);
        } catch (err) {
            resolve(null);
        }
    });

    const saveDraftImage = async (imageId, file) => {
        if (!imageId || !file) return false;
        try {
            const db = await openDraftImageDb();
            if (!db) return false;
            return await new Promise((resolve) => {
                try {
                    const tx = db.transaction(DRAFT_IMG_STORE, 'readwrite');
                    const store = tx.objectStore(DRAFT_IMG_STORE);
                    store.put({
                        id: imageId,
                        blob: file,
                        name: file.name || 'image.png',
                        type: file.type || 'image/png',
                        lastModified: file.lastModified || Date.now(),
                    });
                    tx.oncomplete = () => {
                        db.close();
                        resolve(true);
                    };
                    tx.onerror = () => {
                        db.close();
                        resolve(false);
                    };
                    tx.onabort = () => {
                        db.close();
                        resolve(false);
                    };
                } catch (err) {
                    db.close();
                    resolve(false);
                }
            });
        } catch (err) {
            return false;
        }
    };

    const getDraftImage = async (imageId) => {
        if (!imageId) return null;
        try {
            const db = await openDraftImageDb();
            if (!db) return null;
            return await new Promise((resolve) => {
                try {
                    const tx = db.transaction(DRAFT_IMG_STORE, 'readonly');
                    const store = tx.objectStore(DRAFT_IMG_STORE);
                    const req = store.get(imageId);
                    req.onsuccess = () => resolve(req.result || null);
                    req.onerror = () => resolve(null);
                    tx.oncomplete = () => db.close();
                    tx.onerror = () => db.close();
                    tx.onabort = () => db.close();
                } catch (err) {
                    db.close();
                    resolve(null);
                }
            });
        } catch (err) {
            return null;
        }
    };

    const deleteDraftImage = async (imageId) => {
        if (!imageId) return;
        try {
            const db = await openDraftImageDb();
            if (!db) return;
            await new Promise((resolve) => {
                try {
                    const tx = db.transaction(DRAFT_IMG_STORE, 'readwrite');
                    tx.objectStore(DRAFT_IMG_STORE).delete(imageId);
                    tx.oncomplete = () => {
                        db.close();
                        resolve();
                    };
                    tx.onerror = () => {
                        db.close();
                        resolve();
                    };
                    tx.onabort = () => {
                        db.close();
                        resolve();
                    };
                } catch (err) {
                    db.close();
                    resolve();
                }
            });
        } catch (err) {
            // Ignore IndexedDB unavailability
        }
    };

    const clearAllDraftImages = async () => {
        try {
            const db = await openDraftImageDb();
            if (!db) return;
            await new Promise((resolve) => {
                try {
                    const tx = db.transaction(DRAFT_IMG_STORE, 'readwrite');
                    tx.objectStore(DRAFT_IMG_STORE).clear();
                    tx.oncomplete = () => {
                        db.close();
                        resolve();
                    };
                    tx.onerror = () => {
                        db.close();
                        resolve();
                    };
                    tx.onabort = () => {
                        db.close();
                        resolve();
                    };
                } catch (err) {
                    db.close();
                    resolve();
                }
            });
        } catch (err) {
            // Ignore IndexedDB unavailability
        }
    };

    const formatTimeHHMM = (ts) => {
        const d = new Date(ts || Date.now());
        return String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0');
    };

    const collectBuilderDraft = () => {
        const title = document.getElementById('survey_title_input')?.value ?? '';
        const surveyTypeVal = document.querySelector('input[name="survey_type"]:checked')?.value || 'linear';
        const accessType = document.getElementById('access_type_select')?.value || 'public';
        const startDate = startDateInput?.value || '';
        const endDate = endDateInput?.value || '';
        const isInfinite = Boolean(foreverCheckbox?.checked);

        const blocks = Array.from(surveyBuilder.querySelectorAll('.question-block'));
        const keyMap = {};
        blocks.forEach((block, idx) => {
            const oldKey = block.dataset.questionKey || '';
            if (oldKey) {
                keyMap[oldKey] = 'new_' + (idx + 1);
            }
        });
        const remapTarget = (target) => {
            if (!target || target === 'end') return target || '';
            return keyMap[target] ?? '';
        };

        const questions = blocks.map((block, idx) => {
            const type = block.querySelector('input[name*="[type]"]')?.value || 'single_choice';
            const qTitle = block.querySelector('.q-title-input')?.value ?? '';
            const isRequired = Boolean(block.querySelector('input[name*="[is_required]"]')?.checked);
            const qBranchSel = block.querySelector('.question-branch-select');
            const rawNextTarget = qBranchSel ? (qBranchSel.value || qBranchSel.dataset.selected || '') : '';
            const formKey = 'new_' + (idx + 1);

            const options = [];
            if (['single_choice', 'multiple_choice', 'dropdown'].includes(type)) {
                block.querySelectorAll('.options-container .option-row').forEach((row) => {
                    const text = row.querySelector('input[type="text"]')?.value ?? '';
                    const optSel = row.querySelector('.option-branch-select');
                    const rawOptNext = optSel ? (optSel.value || optSel.dataset.selected || '') : '';
                    options.push({ text, next_target: remapTarget(rawOptNext) });
                });
            }

            return {
                form_key: formKey,
                title: qTitle,
                type,
                is_required: isRequired,
                next_target: remapTarget(rawNextTarget),
                draft_image_id: block.dataset.draftImageId || null,
                options,
            };
        });

        return {
            title,
            survey_type: surveyTypeVal,
            access_type: accessType,
            start_date: startDate,
            end_date: endDate,
            is_infinite: isInfinite,
            questions,
            savedAt: Date.now(),
        };
    };

    const scheduleBuilderDraftSave = () => {
        if (config.isEdit || !builderDraftReady) return;
        if (draftSaveTimer) clearTimeout(draftSaveTimer);

        draftSaveTimer = setTimeout(() => {
            const draft = collectBuilderDraft();
            if (!draft.title.trim() && draft.questions.length === 0) {
                try {
                    localStorage.removeItem(BUILDER_DRAFT_KEY);
                } catch (err) {
                    // Ignore storage error
                }
                return;
            }
            try {
                localStorage.setItem(BUILDER_DRAFT_KEY, JSON.stringify(draft));
                if (autosaveStatusEl) {
                    autosaveStatusEl.textContent = `Автосохранено в ${formatTimeHHMM(draft.savedAt)}`;
                }
                if (restoreBanner && restoreBanner.style.display !== 'none') {
                    restoreBanner.style.display = 'none';
                }
            } catch (err) {
                console.error('Builder draft autosave failed:', err);
            }
        }, 400);
    };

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
        scheduleBuilderDraftSave();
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
        scheduleBuilderDraftSave();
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
                <input type="text" class="q-input validate-me" maxlength="255" name="questions[${uniqueId}][options][${optIndex}][text]" placeholder="Новый вариант">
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
        rating_scale: 'Шкала 1–10',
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
                    <button type="button" class="btn-duplicate-question" onclick="window.duplicateQuestion(this)" title="Дублировать вопрос" aria-label="Дублировать вопрос">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="14" height="14" x="8" y="8" rx="2" ry="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/></svg>
                    </button>
                    <button type="button" class="btn-delete" onclick="window.removeQuestionBlock(this)" title="Удалить вопрос">Удалить</button>
                </div>
            </div>

            <div class="question-content">
                ${hiddenIdField}
                <div class="question-field-group">
                    <label>Заголовок вопроса <span class="required-mark">*</span></label>
                    <input type="text" class="q-input q-title-input validate-me ${questionTitleError ? 'input-error' : ''}"
                           maxlength="255"
                           name="questions[${uniqueId}][title]" value="${escapeHtml(titleVal)}" placeholder="Введите вопрос">
                    <div class="error-msg">${escapeHtml(questionTitleError)}</div>
                </div>

                <div class="question-setting-group">
                    <div class="question-image-controls">
                        <label class="file-upload" data-has-server-image="${imagePath ? 'true' : 'false'}">Изображение к вопросу
                            <input type="file" name="questions[${uniqueId}][image]" accept="image/jpeg,image/png,image/gif,image/webp" class="question-image-input ${imageError ? 'input-error' : ''}">
                            <input type="hidden" name="questions[${uniqueId}][image_deleted]" value="0" class="image-delete-flag">
                            <span class="nav-link2 file-upload-btn">${escapeHtml(fileStatusText)}</span>
                        </label>
                        <button type="button" class="nav-link2 btn-sm btn-remove-question-image" style="display: ${imagePath ? 'inline-flex' : 'none'};">Удалить изображение</button>
                    </div>
                    <div class="question-image-preview-wrap" style="display: ${imagePath ? 'block' : 'none'};">
                        <img src="${imagePath ? escapeHtml(imagePath) : ''}" alt="Предпросмотр изображения" class="question-image-preview">
                    </div>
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
                            <input type="text" class="q-input validate-me" maxlength="255" name="questions[${uniqueId}][options][${optIndex}][text]" value="${escapeHtml(optText)}" placeholder="Ответ ${optCounter}">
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
        } else if (type === 'rating_scale') {
            const pills = Array.from({ length: 10 }, (_, idx) => `<span>${idx + 1}</span>`).join('');
            html += `
                <div class="rating-builder-preview" aria-hidden="true">
                    <div class="rating-builder-pills">${pills}</div>
                    <div class="rating-scale-labels">
                        <span>1 — Очень плохо</span>
                        <span>10 — Отлично</span>
                    </div>
                </div>
            `;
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

    const applyQuestionImagePreview = (block, file) => {
        if (!block || !file) return;
        const label = block.querySelector('.file-upload');
        const span = label?.querySelector('.file-upload-btn');
        const deleteFlag = label?.querySelector('.image-delete-flag');
        const removeBtn = block.querySelector('.btn-remove-question-image');
        const previewWrap = block.querySelector('.question-image-preview-wrap');
        const previewImg = block.querySelector('.question-image-preview');

        if (span) {
            let name = file.name || 'image';
            if (name.length > 20) name = name.slice(0, 10) + '...' + name.slice(-7);
            span.textContent = name;
        }
        if (deleteFlag) deleteFlag.value = '0';

        if (previewImg) {
            if (previewImg.dataset.objectUrl) {
                URL.revokeObjectURL(previewImg.dataset.objectUrl);
            }
            const objUrl = URL.createObjectURL(file);
            previewImg.src = objUrl;
            previewImg.dataset.objectUrl = objUrl;
        }
        if (previewWrap) previewWrap.style.display = 'block';
        if (removeBtn) removeBtn.style.display = 'inline-flex';
    };

    const clearQuestionImageUI = (block, { markDeleted = false } = {}) => {
        if (!block) return;
        const label = block.querySelector('.file-upload');
        const fileInput = block.querySelector('.question-image-input');
        const span = label?.querySelector('.file-upload-btn');
        const deleteFlag = label?.querySelector('.image-delete-flag');
        const removeBtn = block.querySelector('.btn-remove-question-image');
        const previewWrap = block.querySelector('.question-image-preview-wrap');
        const previewImg = block.querySelector('.question-image-preview');

        if (fileInput) fileInput.value = '';
        if (previewImg) {
            if (previewImg.dataset.objectUrl) {
                URL.revokeObjectURL(previewImg.dataset.objectUrl);
                delete previewImg.dataset.objectUrl;
            }
            previewImg.removeAttribute('src');
        }
        if (previewWrap) previewWrap.style.display = 'none';
        if (removeBtn) removeBtn.style.display = 'none';
        if (span) span.textContent = 'Загрузить изображение';

        if (markDeleted && label?.dataset.hasServerImage === 'true') {
            if (deleteFlag) deleteFlag.value = '1';
        }
    };

    window.removeQuestionBlock = function (btn) {
        const block = btn?.closest('.question-block');
        if (!block) return;

        const previewImg = block.querySelector('.question-image-preview');
        if (previewImg?.dataset?.objectUrl) {
            URL.revokeObjectURL(previewImg.dataset.objectUrl);
            delete previewImg.dataset.objectUrl;
        }
        if (!config.isEdit && block.dataset.draftImageId) {
            deleteDraftImage(block.dataset.draftImageId);
            delete block.dataset.draftImageId;
        }

        block.remove();
        window.updateQuestionNumbers();
        window.syncBranchSelects();
        window.checkEmptyState();
    };

    window.duplicateQuestion = function (btn) {
        const block = btn?.closest('.question-block');
        if (!block) return;

        const type = block.querySelector('input[name*="[type]"]')?.value || 'single_choice';
        const title = block.querySelector('.q-title-input')?.value ?? '';
        const isRequired = Boolean(block.querySelector('input[name*="[is_required]"]')?.checked);
        const qBranchSelect = block.querySelector('.question-branch-select');
        const nextTarget = qBranchSelect ? (qBranchSelect.value || qBranchSelect.dataset.selected || '') : '';

        const options = [];
        if (['single_choice', 'multiple_choice', 'dropdown'].includes(type)) {
            block.querySelectorAll('.options-container .option-row').forEach((row) => {
                const optText = row.querySelector('input[type="text"]')?.value ?? '';
                const optBranchSel = row.querySelector('.option-branch-select');
                const optNextTarget = optBranchSel ? (optBranchSel.value || optBranchSel.dataset.selected || '') : '';
                options.push({
                    text: optText,
                    next_target: optNextTarget,
                });
            });
        }

        const clonedData = {
            title,
            is_required: isRequired,
            image_path: null,
            next_target: nextTarget,
            options,
        };

        const newBlock = window.createQuestionBlock(type, clonedData);
        newBlock.classList.add('question-appear');
        newBlock.addEventListener('animationend', () => {
            newBlock.classList.remove('question-appear');
        }, { once: true });

        block.insertAdjacentElement('afterend', newBlock);

        const origFile = block.querySelector('.question-image-input')?.files?.[0];
        if (origFile) {
            const newFileInput = newBlock.querySelector('.question-image-input');
            if (newFileInput) {
                try {
                    const dt = new DataTransfer();
                    dt.items.add(origFile);
                    newFileInput.files = dt.files;
                } catch (err) {
                    console.error('Failed to clone file input:', err);
                }
                applyQuestionImagePreview(newBlock, origFile);
                if (!config.isEdit) {
                    const newImageId = `img_${Date.now()}_${Math.random().toString(36).slice(2, 7)}`;
                    newBlock.dataset.draftImageId = newImageId;
                    saveDraftImage(newImageId, origFile).then(() => scheduleBuilderDraftSave());
                }
            }
        }

        window.updateQuestionNumbers();
        window.syncBranchSelects();

        newBlock.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        const newTitleInput = newBlock.querySelector('.q-title-input');
        if (newTitleInput) newTitleInput.focus();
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
        const removeBtn = e.target.closest('.btn-remove-question-image');
        if (!removeBtn) return;

        const block = removeBtn.closest('.question-block');
        if (!block) return;

        clearQuestionImageUI(block, { markDeleted: true });
        if (!config.isEdit && block.dataset.draftImageId) {
            deleteDraftImage(block.dataset.draftImageId);
            delete block.dataset.draftImageId;
            scheduleBuilderDraftSave();
        }
    });

    document.addEventListener('change', async (e) => {
        if (!e.target.classList.contains('question-image-input')) return;

        const fileInput = e.target;
        const file = fileInput.files[0];
        const block = fileInput.closest('.question-block');
        const container = fileInput.closest('.question-setting-group');
        const errorDiv = container?.querySelector('.error-msg');

        fileInput.classList.remove('input-error');
        if (errorDiv) errorDiv.innerText = '';
        if (!file) return;

        const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        const hasAllowedType = allowedTypes.includes(file.type)
            || (file.type === '' && /\.(jpe?g|png|gif|webp)$/i.test(file.name || ''));
        if (!hasAllowedType) {
            fileInput.classList.add('input-error');
            if (errorDiv) errorDiv.innerText = 'Разрешены только изображения: jpeg, png, jpg, gif, webp.';
            clearQuestionImageUI(block, { markDeleted: false });
            if (!config.isEdit && block?.dataset.draftImageId) {
                deleteDraftImage(block.dataset.draftImageId);
                delete block.dataset.draftImageId;
                scheduleBuilderDraftSave();
            }
            return;
        }

        if (file.size > 2 * 1024 * 1024) {
            fileInput.classList.add('input-error');
            if (errorDiv) errorDiv.innerText = 'Размер изображения не должен превышать 2 МБ.';
            clearQuestionImageUI(block, { markDeleted: false });
            if (!config.isEdit && block?.dataset.draftImageId) {
                deleteDraftImage(block.dataset.draftImageId);
                delete block.dataset.draftImageId;
                scheduleBuilderDraftSave();
            }
            return;
        }

        applyQuestionImagePreview(block, file);

        if (!config.isEdit && block) {
            const imageId = block.dataset.draftImageId || `img_${Date.now()}_${Math.random().toString(36).slice(2, 7)}`;
            block.dataset.draftImageId = imageId;
            await saveDraftImage(imageId, file);
            scheduleBuilderDraftSave();
        }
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
            } else if (!config.isEdit) {
                if (draftSaveTimer) clearTimeout(draftSaveTimer);
                localStorage.removeItem(BUILDER_DRAFT_KEY);
                clearAllDraftImages();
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

    const titleInput = document.getElementById('survey_title_input');
    const templateButtons = surveyBuilder.querySelectorAll('.template-card[data-template]');
    templateButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const tplName = btn.dataset.template;
            if (!tplName) return;

            let tpl = null;
            if (tplName === 'nps') {
                tpl = {
                    surveyType: 'linear',
                    title: 'Оценка качества сервиса',
                    questions: [
                        {
                            title: 'Насколько вероятно, что вы порекомендуете нас друзьям и коллегам?',
                            type: 'rating_scale',
                            is_required: true,
                        },
                        {
                            title: 'Как часто вы пользуетесь нашим сервисом?',
                            type: 'single_choice',
                            is_required: true,
                            options: ['Ежедневно', 'Несколько раз в неделю', 'Раз в месяц', 'Впервые'],
                        },
                        {
                            title: 'Что нам стоит улучшить в первую очередь?',
                            type: 'text_input',
                            is_required: false,
                        },
                    ],
                };
            } else if (tplName === 'branched') {
                const k1 = 'new_' + (questionCounter++);
                const k2 = 'new_' + (questionCounter++);
                const k3 = 'new_' + (questionCounter++);
                const k4 = 'new_' + (questionCounter++);
                tpl = {
                    surveyType: 'branched',
                    title: 'Персонализированный опрос',
                    questions: [
                        {
                            form_key: k1,
                            title: 'Вы уже пользовались нашим сервисом?',
                            type: 'single_choice',
                            is_required: true,
                            options: [
                                { text: 'Да, пользуюсь регулярно', next_target: k2 },
                                { text: 'Нет, ещё не пробовал(а)', next_target: k3 },
                                { text: 'Пропустить опрос', next_target: 'end' },
                            ],
                        },
                        {
                            form_key: k2,
                            title: 'Что вам нравится больше всего?',
                            type: 'single_choice',
                            is_required: true,
                            next_target: k4,
                            options: ['Скорость работы', 'Дизайн и удобство', 'Функциональность'],
                        },
                        {
                            form_key: k3,
                            title: 'Что мешает вам начать пользоваться сервисом?',
                            type: 'text_input',
                            is_required: false,
                            next_target: k4,
                        },
                        {
                            form_key: k4,
                            title: 'Оцените общее впечатление о платформе (1–10)',
                            type: 'rating_scale',
                            is_required: false,
                            next_target: 'end',
                        },
                    ],
                };
            } else if (tplName === 'feedback') {
                tpl = {
                    surveyType: 'linear',
                    title: 'Обратная связь по продукту',
                    questions: [
                        {
                            title: 'Каким разделом продукта вы пользуетесь чаще всего?',
                            type: 'single_choice',
                            is_required: true,
                            options: ['Конструктор опросов', 'Аналитика и графики', 'Личный кабинет', 'Экспорт данных'],
                        },
                        {
                            title: 'Какие функции для вас наиболее полезны?',
                            type: 'multiple_choice',
                            is_required: false,
                            options: ['Шаблоны опросов', 'Ветвление сценариев', 'ИИ-отчёты', 'QR-коды для шеринга'],
                        },
                        {
                            title: 'Оцените удобство продукта в целом (1–10)',
                            type: 'rating_scale',
                            is_required: true,
                        },
                    ],
                };
            } else if (tplName === 'hr_pulse') {
                tpl = {
                    surveyType: 'linear',
                    title: 'Опрос вовлечённости и комфорта команды',
                    questions: [
                        {
                            title: 'Насколько вероятно, что вы порекомендуете нашу компанию как место работы? (eNPS)',
                            type: 'rating_scale',
                            is_required: true,
                        },
                        {
                            title: 'Как вы оцениваете текущую рабочую нагрузку?',
                            type: 'single_choice',
                            is_required: true,
                            options: ['Комфортная', 'Иногда бывает перегрузка', 'Постоянно высокая', 'Могу брать больше задач'],
                        },
                        {
                            title: 'Что для вас важнее всего в рабочих процессах?',
                            type: 'multiple_choice',
                            is_required: false,
                            options: ['Гибкий график / удалёнка', 'Понятные задачи и обратная связь', 'Обучение и рост', 'Атмосфера в команде'],
                        },
                        {
                            title: 'Что стоит улучшить в работе команды в ближайший месяц?',
                            type: 'text_input',
                            is_required: false,
                        },
                    ],
                };
            }

            if (!tpl) return;

            clearAllDraftImages();

            if (titleInput && !titleInput.value.trim()) {
                titleInput.value = tpl.title;
            }

            if (emptyState) emptyState.style.display = 'none';

            tpl.questions.forEach((q) => {
                const block = window.createQuestionBlock(q.type, q);
                block.classList.add('question-appear');
                block.addEventListener('animationend', () => {
                    block.classList.remove('question-appear');
                }, { once: true });
                surveyBuilder.appendChild(block);
            });

            window.setSurveyType(tpl.surveyType);
            window.updateQuestionNumbers();
            window.syncBranchSelects();
            if (restoreBanner) restoreBanner.style.display = 'none';
            scheduleBuilderDraftSave();
        });
    });

    document.addEventListener('change', (e) => {
        if (e.target.classList.contains('branch-select')) {
            e.target.dataset.selected = e.target.value;
            e.target.classList.toggle('has-branch', e.target.value !== '');
        }
    });

    if (!config.isEdit && surveyForm) {
        surveyForm.addEventListener('input', scheduleBuilderDraftSave);
        surveyForm.addEventListener('change', scheduleBuilderDraftSave);

        if (!config.hasErrors && surveyBuilder.querySelectorAll('.question-block').length === 0) {
            try {
                const rawDraft = localStorage.getItem(BUILDER_DRAFT_KEY);
                if (rawDraft) {
                    const parsed = JSON.parse(rawDraft);
                    const hasContent = parsed && typeof parsed === 'object' && (
                        (typeof parsed.title === 'string' && parsed.title.trim() !== '')
                        || (Array.isArray(parsed.questions) && parsed.questions.length > 0)
                    );

                    if (hasContent && restoreBanner) {
                        if (restoreTimeEl) {
                            restoreTimeEl.textContent = formatTimeHHMM(parsed.savedAt);
                        }
                        restoreBanner.style.display = 'flex';

                        const restoreBuilderDraft = async (draftData) => {
                            builderDraftReady = false;
                            const accessSel = document.getElementById('access_type_select');
                            if (titleInput && typeof draftData.title === 'string') titleInput.value = draftData.title;
                            if (accessSel && draftData.access_type) accessSel.value = draftData.access_type;
                            if (startDateInput && draftData.start_date && (!config.ekbMinDate || draftData.start_date >= config.ekbMinDate)) {
                                startDateInput.value = draftData.start_date;
                            }
                            if (foreverCheckbox) {
                                foreverCheckbox.checked = Boolean(draftData.is_infinite);
                                window.toggleEndDate();
                            }
                            if (endDateInput && !draftData.is_infinite && draftData.end_date) {
                                endDateInput.value = draftData.end_date;
                            }

                            surveyBuilder.querySelectorAll('.question-block').forEach((b) => b.remove());
                            questionCounter = 1;

                            const draftQuestions = Array.isArray(draftData.questions) ? draftData.questions : [];
                            for (const q of draftQuestions) {
                                const match = String(q?.form_key || '').match(/^new_(\d+)$/);
                                if (match) {
                                    const num = parseInt(match[1], 10);
                                    if (num >= questionCounter) questionCounter = num + 1;
                                }
                                if (q && q.type) {
                                    const block = window.createQuestionBlock(q.type, q);
                                    surveyBuilder.appendChild(block);

                                    if (q.draft_image_id) {
                                        const rec = await getDraftImage(q.draft_image_id);
                                        if (rec && rec.blob) {
                                            const file = new File([rec.blob], rec.name || 'image.png', {
                                                type: rec.type || rec.blob.type || 'image/png',
                                                lastModified: rec.lastModified || Date.now(),
                                            });
                                            const fileInput = block.querySelector('.question-image-input');
                                            if (fileInput) {
                                                try {
                                                    const dt = new DataTransfer();
                                                    dt.items.add(file);
                                                    fileInput.files = dt.files;
                                                } catch (err) {
                                                    console.error('DataTransfer restore failed:', err);
                                                }
                                            }
                                            block.dataset.draftImageId = q.draft_image_id;
                                            applyQuestionImagePreview(block, file);
                                        }
                                    }
                                }
                            }

                            window.setSurveyType(draftData.survey_type || 'linear');
                            window.updateQuestionNumbers();
                            window.syncBranchSelects();
                            if (emptyState && draftQuestions.length > 0) {
                                emptyState.style.display = 'none';
                            }
                            restoreBanner.style.display = 'none';
                            if (autosaveStatusEl) {
                                autosaveStatusEl.textContent = `Восстановлено (${formatTimeHHMM(draftData.savedAt)})`;
                            }
                            builderDraftReady = true;
                            window.showToast('Черновик восстановлен', 'success');
                        };

                        if (restoreBtn) {
                            restoreBtn.addEventListener('click', () => {
                                restoreBuilderDraft(parsed);
                            });
                        }

                        if (clearBtn) {
                            clearBtn.addEventListener('click', () => {
                                localStorage.removeItem(BUILDER_DRAFT_KEY);
                                clearAllDraftImages();
                                restoreBanner.style.display = 'none';
                                if (autosaveStatusEl) autosaveStatusEl.textContent = '';
                            });
                        }
                    }
                }
            } catch (err) {
                console.error('Builder draft restore check failed:', err);
            }
        }

        builderDraftReady = true;
    }
}

function getChartThemeColors() {
    const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
    return {
        isDark,
        textColor: isDark ? '#A1A1AA' : '#52525E',
        gridColor: isDark ? 'rgba(255, 255, 255, 0.06)' : 'rgba(15, 15, 25, 0.06)',
        barLabelColor: isDark ? '#F4F4F6' : '#111116',
        legendColor: isDark ? '#F4F4F6' : '#111116',
        sliceBorder: isDark ? '#131319' : '#FFFFFF',
        brandPalette: isDark
            ? ['#A37BCE', '#FFC26D', '#7B52A8', '#E6A349', '#C4AAE3', '#F7DB9E']
            : ['#966EBD', '#FFC26D', '#6F4698', '#E09A3E', '#BBA0D8', '#F5D693'],
    };
}

function getRatingColors(labels, isDark) {
    const coral = isDark ? '#E57A86' : '#D96B78';
    const yellow = '#FFC26D';
    const purple = isDark ? '#A87FD1' : '#966EBD';

    return (labels || []).map((lbl) => {
        const n = parseInt(String(lbl), 10);
        if (n >= 9) return purple;
        if (n >= 7) return yellow;
        return coral;
    });
}

function initResultsCharts() {
    if (!document.querySelector('.results-container')) return;

    Chart.register(ChartDataLabels);
    Chart.defaults.font.family = "'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif";
    Chart.defaults.font.size = 12;

    const cfgRoot = window.resultsConfig || {};
    const state = {
        chartsData: cfgRoot.chartsData || {},
        stats: cfgRoot.stats || {},
        totalEntries: Number(cfgRoot.totalEntries || 0),
        latestEntryId: cfgRoot.latestEntryId ?? null,
    };

    const chartInstances = {};
    const chartTypes = {};
    let peakChartInstance = null;
    let durationChartInstance = null;
    let durationChartType = 'bar';
    let timeOfDayChartInstance = null;
    let timeOfDayChartType = 'bar';

    function initFilterControls() {
        const form = document.getElementById('results-filter-form');
        const segmentInput = document.getElementById('results-segment-input');
        const filterQSelect = document.getElementById('results-filter-q');
        const filterValSelect = document.getElementById('results-filter-val');
        if (!form) return;

        form.querySelectorAll('.filter-seg-btn[data-segment]').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (segmentInput) {
                    segmentInput.value = btn.dataset.segment || 'all';
                }
                form.submit();
            });
        });

        const questionsList = Array.isArray(cfgRoot.filterableQuestions) ? cfgRoot.filterableQuestions : [];
        const populateOptions = (qId, selectedVal = '') => {
            if (!filterValSelect) return;
            filterValSelect.innerHTML = '';

            const defaultOpt = document.createElement('option');
            defaultOpt.value = '';
            defaultOpt.textContent = 'Выберите ответ...';
            filterValSelect.appendChild(defaultOpt);

            const q = questionsList.find((item) => String(item.id) === String(qId));
            if (!q || !Array.isArray(q.options) || q.options.length === 0) {
                filterValSelect.disabled = true;
                return;
            }

            q.options.forEach((opt) => {
                const optionEl = document.createElement('option');
                optionEl.value = String(opt.value);
                optionEl.textContent = String(opt.label);
                if (String(selectedVal) !== '' && String(opt.value) === String(selectedVal)) {
                    optionEl.selected = true;
                }
                filterValSelect.appendChild(optionEl);
            });
            filterValSelect.disabled = false;
        };

        if (filterQSelect && filterValSelect) {
            populateOptions(filterQSelect.value || cfgRoot.currentFilterQ || '', cfgRoot.currentFilterVal || '');
            filterQSelect.addEventListener('change', () => {
                populateOptions(filterQSelect.value, '');
            });
        }
    }

    function createPeakChart() {
        const ctxPeak = document.getElementById('peakChart');
        if (!ctxPeak || !state.stats.peak_dates) return;

        if (peakChartInstance) {
            peakChartInstance.destroy();
        }

        const theme = getChartThemeColors();
        const peakCounts = (state.stats.peak_counts || []).map((v) => Number(v) || 0);
        const peakMax = Math.max(1, ...peakCounts);

        peakChartInstance = new Chart(ctxPeak, {
            type: 'line',
            data: {
                labels: state.stats.peak_dates,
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
                    clip: false,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                layout: {
                    padding: { top: 18, right: 12, left: 4, bottom: 4 },
                },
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

    function buildBucketChart(canvasId, labelsKey, dataKey, colors, type = 'bar') {
        const canvas = document.getElementById(canvasId);
        const labels = state.stats[labelsKey];
        if (!canvas || !labels) return null;

        const theme = getChartThemeColors();
        const rawData = (state.stats[dataKey] || []).map((v) => Number(v) || 0);
        const maxVal = Math.max(1, ...rawData);
        const isCircular = type === 'pie' || type === 'doughnut';

        const getPercents = () => {
            const arr = (state.stats[dataKey] || []).map((v) => Number(v) || 0);
            const sum = arr.reduce((acc, v) => acc + v, 0);
            return sum > 0 ? arr.map((v) => Math.round((v / sum) * 1000) / 10) : arr.map(() => 0);
        };

        const cfg = {
            type,
            data: {
                labels,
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
                            label: (context) => {
                                const pct = getPercents()[context.dataIndex] ?? 0;
                                return `${context.label}: ${context.raw} (${pct}%)`;
                            },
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
                    ticks: {
                        color: theme.textColor,
                        autoSkip: false,
                        maxRotation: 0,
                        minRotation: 0,
                        font: { size: 11 },
                        callback(value) {
                            const raw = String(this.getLabelForValue(value) ?? '');
                            if (raw === 'Более 10 мин') {
                                return ['> 10', 'мин'];
                            }
                            if (raw.includes(' (')) {
                                const idx = raw.indexOf(' (');
                                return [raw.slice(0, idx), raw.slice(idx + 1)];
                            }
                            if (raw.length >= 7 && raw.includes(' ')) {
                                const lastSpace = raw.lastIndexOf(' ');
                                return [raw.slice(0, lastSpace), raw.slice(lastSpace + 1)];
                            }
                            return raw;
                        },
                    },
                    grid: { display: false },
                },
                y: {
                    beginAtZero: true,
                    ticks: {
                        ...(maxVal <= 5 ? { stepSize: 1 } : {}),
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
                formatter: (val, ctx) => {
                    if (val <= 0) return '';
                    const pct = getPercents()[ctx.dataIndex] ?? 0;
                    return `${val} (${pct}%)`;
                },
                font: { weight: '600', size: 11 },
            };
        } else if (isCircular) {
            cfg.options.plugins.datalabels = {
                display: true,
                formatter: (_value, ctx) => {
                    const p = getPercents()[ctx.dataIndex] ?? 0;
                    return p > 5 ? `${p}%` : '';
                },
                color: '#fff',
                textShadowBlur: 2,
                textShadowColor: 'rgba(0,0,0,0.45)',
                font: { weight: '600', size: 11 },
            };
        }

        return new Chart(canvas, cfg);
    }

    function createDurationChart(type = 'bar') {
        durationChartType = type;
        if (durationChartInstance) {
            durationChartInstance.destroy();
        }
        const theme = getChartThemeColors();
        durationChartInstance = buildBucketChart('durationChart', 'duration_buckets_labels', 'duration_buckets_data', theme.brandPalette, type);
    }

    function createTimeOfDayChart(type = 'bar') {
        timeOfDayChartType = type;
        if (timeOfDayChartInstance) {
            timeOfDayChartInstance.destroy();
        }
        const theme = getChartThemeColors();
        timeOfDayChartInstance = buildBucketChart('timeOfDayChart', 'time_of_day_labels', 'time_of_day_data', theme.brandPalette.slice(0, 4), type);
    }

    initFilterControls();
    createPeakChart();
    createDurationChart();
    createTimeOfDayChart();

    function createQuestionChart(canvasId, type, qId) {
        const canvas = document.getElementById(canvasId);
        const data = state.chartsData[qId];
        if (!canvas || !data) return;

        if (chartInstances[canvasId]) {
            chartInstances[canvasId].destroy();
        }

        const theme = getChartThemeColors();
        const isCircular = type === 'pie' || type === 'doughnut';
        const isRating = Boolean(data.is_rating) || (
            Array.isArray(data.labels)
            && data.labels.length === 10
            && String(data.labels[0]) === '1'
            && String(data.labels[9]) === '10'
        );
        const bgColors = isRating
            ? getRatingColors(data.labels, theme.isDark)
            : (data.labels || []).map((_, idx) => theme.brandPalette[idx % theme.brandPalette.length]);

        const cfg = {
            type,
            data: {
                labels: data.labels,
                datasets: [{
                    label: 'Ответы',
                    data: data.data,
                    backgroundColor: bgColors,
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
                            label: (context) => {
                                const latest = state.chartsData[qId];
                                const pct = latest?.percent?.[context.dataIndex] ?? 0;
                                return `${context.label}: ${context.raw} (${pct}%)`;
                            },
                        },
                    },
                },
                scales: {},
            },
        };

        if (type === 'bar') {
            const maxVal = Math.max(1, ...(data.data || []).map((v) => Number(v) || 0));
            cfg.options.indexAxis = 'y';
            cfg.options.scales = {
                x: {
                    beginAtZero: true,
                    ticks: {
                        ...(maxVal <= 5 ? { stepSize: 1 } : {}),
                        precision: 0,
                        maxRotation: 0,
                        minRotation: 0,
                        autoSkip: true,
                        maxTicksLimit: 8,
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
            cfg.options.layout = { padding: { right: 52 } };
            cfg.options.plugins.datalabels = {
                anchor: 'end',
                align: 'right',
                clamp: false,
                clip: false,
                formatter: (_value, ctx) => {
                    const latest = state.chartsData[qId];
                    const pct = latest?.percent?.[ctx.dataIndex] ?? 0;
                    return `${pct}%`;
                },
                color: theme.barLabelColor,
                font: { weight: '600', size: 11 },
            };
        } else if (isCircular) {
            cfg.options.plugins.datalabels = {
                formatter: (_value, ctx) => {
                    const latest = state.chartsData[qId];
                    const percent = latest?.percent?.[ctx.dataIndex] ?? 0;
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
    window.updateTimeOfDayChartType = (newType) => createTimeOfDayChart(newType);

    Object.keys(state.chartsData).forEach((qId) => {
        createQuestionChart('chart-' + qId, 'bar', qId);
    });

    window.addEventListener('themechange', () => {
        createPeakChart();
        createDurationChart(durationChartType);
        createTimeOfDayChart(timeOfDayChartType);

        Object.keys(state.chartsData).forEach((qId) => {
            const canvasId = 'chart-' + qId;
            const currentType = chartTypes[canvasId] || 'bar';
            createQuestionChart(canvasId, currentType, qId);
        });
    });

    // Live-обновление результатов
    const liveBtn = document.getElementById('live-toggle-btn');
    let liveEnabled = true;

    if (liveBtn) {
        liveBtn.addEventListener('click', () => {
            liveEnabled = !liveEnabled;
            liveBtn.classList.toggle('is-live', liveEnabled);
            liveBtn.setAttribute('aria-pressed', liveEnabled ? 'true' : 'false');
        });
    }

    function applyLivePayload(payload) {
        const nextStats = payload.stats || {};
        const nextCharts = payload.chartsData || {};

        state.stats = { ...state.stats, ...nextStats };
        state.chartsData = nextCharts;
        state.totalEntries = Number(payload.total_entries ?? state.totalEntries);
        state.latestEntryId = payload.latest_entry_id ?? state.latestEntryId;

        const setStatText = (key, val) => {
            if (val === undefined || val === null) return;
            document.querySelectorAll(`[data-live-stat="${key}"]`).forEach((el) => {
                el.textContent = val;
            });
        };

        setStatText('total_entries', payload.total_entries);
        setStatText('total_entries_inline', payload.total_entries);
        setStatText('unfiltered_total_entries', payload.unfiltered_total_entries);
        setStatText('basic_total_entries', payload.total_entries);

        if (nextStats.completion_rate !== undefined) {
            setStatText('completion_rate', nextStats.completion_rate);
        }
        if (nextStats.avg_time !== undefined) {
            setStatText('avg_time', nextStats.avg_time);
        }
        if (nextStats.median_time !== undefined) {
            setStatText(
                'median_min_max',
                `Медиана: ${nextStats.median_time} · Мин: ${nextStats.min_time} · Макс: ${nextStats.max_time}`
            );
        }
        if (nextStats.authorized_percent !== undefined) {
            setStatText('authorized_percent', `${nextStats.authorized_percent}%`);
            setStatText(
                'audience_sub',
                `Авторизованные: ${nextStats.authorized_entries} · Гости: ${nextStats.guest_entries} · Верифицировано (≥5с): ${nextStats.verified_entries}`
            );
            const barEl = document.querySelector('[data-live-stat="audience_bar_width"]');
            if (barEl) barEl.style.width = `${nextStats.authorized_percent}%`;
        }
        if (nextStats.peak_time_of_day !== undefined) {
            setStatText('peak_time_of_day', `Пик: ${nextStats.peak_time_of_day}`);
        }

        if (peakChartInstance && Array.isArray(nextStats.peak_counts)) {
            const counts = nextStats.peak_counts.map((v) => Number(v) || 0);
            const pMax = Math.max(1, ...counts);
            peakChartInstance.data.labels = nextStats.peak_dates || peakChartInstance.data.labels;
            peakChartInstance.data.datasets[0].data = counts;
            peakChartInstance.options.scales.y.max = pMax;
            if (peakChartInstance.options?.scales?.y?.ticks) {
                peakChartInstance.options.scales.y.ticks.stepSize = pMax <= 5 ? 1 : undefined;
            }
            peakChartInstance.update('none');
        }

        if (durationChartInstance && Array.isArray(nextStats.duration_buckets_data)) {
            const durData = nextStats.duration_buckets_data.map((v) => Number(v) || 0);
            durationChartInstance.data.datasets[0].data = durData;
            if (durationChartInstance.options?.scales?.y?.ticks) {
                const durMax = Math.max(1, ...durData);
                durationChartInstance.options.scales.y.ticks.stepSize = durMax <= 5 ? 1 : undefined;
            }
            durationChartInstance.update('none');
        }

        if (timeOfDayChartInstance && Array.isArray(nextStats.time_of_day_data)) {
            const todData = nextStats.time_of_day_data.map((v) => Number(v) || 0);
            timeOfDayChartInstance.data.datasets[0].data = todData;
            if (timeOfDayChartInstance.options?.scales?.y?.ticks) {
                const todMax = Math.max(1, ...todData);
                timeOfDayChartInstance.options.scales.y.ticks.stepSize = todMax <= 5 ? 1 : undefined;
            }
            timeOfDayChartInstance.update('none');
        }

        const theme = getChartThemeColors();
        Object.keys(nextCharts).forEach((qId) => {
            const qData = nextCharts[qId];
            const instance = chartInstances['chart-' + qId];
            if (instance && qData) {
                const isRating = Boolean(qData.is_rating) || (
                    Array.isArray(qData.labels)
                    && qData.labels.length === 10
                    && String(qData.labels[0]) === '1'
                    && String(qData.labels[9]) === '10'
                );
                instance.data.labels = qData.labels;
                instance.data.datasets[0].data = qData.data;
                instance.data.datasets[0].backgroundColor = isRating
                    ? getRatingColors(qData.labels, theme.isDark)
                    : (qData.labels || []).map((_, idx) => theme.brandPalette[idx % theme.brandPalette.length]);
                if (instance.options?.scales?.x?.ticks) {
                    const qMax = Math.max(1, ...(qData.data || []).map((v) => Number(v) || 0));
                    instance.options.scales.x.ticks.stepSize = qMax <= 5 ? 1 : undefined;
                }
                instance.update('none');
            }

            if (qData?.rating_summary) {
                const rs = qData.rating_summary;
                const avgEl = document.querySelector(`[data-live-rating-avg="${qId}"]`);
                const medEl = document.querySelector(`[data-live-rating-median="${qId}"]`);
                const npsEl = document.querySelector(`[data-live-rating-nps="${qId}"]`);
                const barDet = document.querySelector(`[data-live-rating-bar-det="${qId}"]`);
                const barPas = document.querySelector(`[data-live-rating-bar-pas="${qId}"]`);
                const barPro = document.querySelector(`[data-live-rating-bar-pro="${qId}"]`);
                const legDet = document.querySelector(`[data-live-rating-leg-det="${qId}"]`);
                const legPas = document.querySelector(`[data-live-rating-leg-pas="${qId}"]`);
                const legPro = document.querySelector(`[data-live-rating-leg-pro="${qId}"]`);
                const barWrap = barDet?.closest('.nps-bar-wrap');

                if (avgEl) avgEl.textContent = `${Number(rs.average).toFixed(1)} / 10`;
                if (medEl) medEl.textContent = String(rs.median);
                if (npsEl) {
                    const npsInt = parseInt(rs.nps, 10) || 0;
                    npsEl.textContent = npsInt > 0 ? `+${npsInt}` : String(npsInt);
                    npsEl.classList.remove('nps-good', 'nps-mid', 'nps-bad');
                    npsEl.classList.add(npsInt >= 30 ? 'nps-good' : (npsInt >= 0 ? 'nps-mid' : 'nps-bad'));
                }
                if (barDet) barDet.style.width = `${rs.detractors_pct}%`;
                if (barPas) barPas.style.width = `${rs.passives_pct}%`;
                if (barPro) barPro.style.width = `${rs.promoters_pct}%`;
                if (legDet) legDet.textContent = `Критики (1–6) ${rs.detractors_pct}%`;
                if (legPas) legPas.textContent = `Нейтралы (7–8) ${rs.passives_pct}%`;
                if (legPro) legPro.textContent = `Промоутеры (9–10) ${rs.promoters_pct}%`;
                if (barWrap) {
                    barWrap.title = `Критики (1–6): ${rs.detractors_pct}% · Нейтралы (7–8): ${rs.passives_pct}% · Промоутеры (9–10): ${rs.promoters_pct}%`;
                }
            }
        });
    }

    if (cfgRoot.liveUrl) {
        setInterval(async () => {
            if (!liveEnabled || document.hidden) return;
            try {
                const res = await fetch(cfgRoot.liveUrl, {
                    headers: { 'Accept': 'application/json' },
                });
                if (!res.ok) return;
                const payload = await res.json();
                const changed = Number(payload.total_entries) !== Number(state.totalEntries)
                    || (payload.latest_entry_id ?? null) !== (state.latestEntryId ?? null);

                if (changed) {
                    applyLivePayload(payload);
                    window.showToast('Получен новый ответ — статистика обновлена!', 'success');
                }
            } catch (err) {
                console.error('Live poll error:', err);
            }
        }, 5000);
    }

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-download-chart]');
        if (!btn) return;
        e.preventDefault();

        const canvasId = btn.getAttribute('data-download-chart');
        const sourceCanvas = canvasId ? document.getElementById(canvasId) : null;
        if (!sourceCanvas || !sourceCanvas.width || !sourceCanvas.height) return;

        const dpr = window.devicePixelRatio || 1;
        const pad = Math.round(24 * dpr);
        const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
        const bgColor = isDark ? '#131319' : '#FFFFFF';

        const offscreen = document.createElement('canvas');
        offscreen.width = sourceCanvas.width + pad * 2;
        offscreen.height = sourceCanvas.height + pad * 2;

        const ctx = offscreen.getContext('2d');
        if (!ctx) return;

        ctx.fillStyle = bgColor;
        ctx.fillRect(0, 0, offscreen.width, offscreen.height);
        ctx.drawImage(sourceCanvas, pad, pad);

        const rawFilename = btn.getAttribute('data-chart-filename') || canvasId || 'chart';
        const safeFilename = rawFilename.replace(/[^a-zA-Z0-9_-]/g, '_') || 'chart';

        const a = document.createElement('a');
        a.href = offscreen.toDataURL('image/png');
        a.download = `${safeFilename}.png`;
        document.body.appendChild(a);
        a.click();
        a.remove();

        window.showToast('График сохранён в PNG', 'success');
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

function initShareModal() {
    const modal = document.getElementById('share-survey-modal');
    if (!modal) return;

    const closeBtn = document.getElementById('share-modal-close-btn');
    const urlInput = document.getElementById('share-survey-url-input');
    const nameEl = document.getElementById('share-modal-survey-name');
    const copyBtn = document.getElementById('share-copy-btn');
    const downloadBtn = document.getElementById('share-download-qr-btn');
    const qrCanvas = document.getElementById('share-qr-canvas');
    const tgLink = document.getElementById('share-tg-link');
    const vkLink = document.getElementById('share-vk-link');
    const waLink = document.getElementById('share-wa-link');

    let currentSurveyId = '';

    const closeModal = () => {
        modal.style.display = 'none';
        document.body.classList.remove('share-modal-open');
    };

    window.openShareModal = function (url, title = '', surveyId = '') {
        if (!url) return;

        const cleanTitle = String(title || '').trim();
        currentSurveyId = String(surveyId || '').trim();
        if (nameEl) nameEl.textContent = cleanTitle || 'Опрос Бланк';
        if (urlInput) urlInput.value = url;

        if (tgLink) {
            tgLink.href = `https://t.me/share/url?url=${encodeURIComponent(url)}&text=${encodeURIComponent(cleanTitle)}`;
        }
        if (vkLink) {
            vkLink.href = `https://vk.com/share.php?url=${encodeURIComponent(url)}&title=${encodeURIComponent(cleanTitle)}`;
        }
        if (waLink) {
            const waText = cleanTitle ? `${cleanTitle} ${url}` : url;
            waLink.href = `https://wa.me/?text=${encodeURIComponent(waText)}`;
        }

        modal.style.display = 'flex';
        document.body.classList.add('share-modal-open');

        if (qrCanvas) {
            QRCode.toCanvas(qrCanvas, url, {
                width: 200,
                margin: 2,
                color: {
                    dark: '#111116',
                    light: '#FFFFFF',
                },
            }, (err) => {
                if (err) {
                    console.error('QR generation failed:', err);
                }
            });
        }
    };

    if (copyBtn && urlInput) {
        copyBtn.addEventListener('click', async () => {
            const copied = await window.copyTextToClipboard(urlInput.value);
            if (copied) {
                window.showToast('Ссылка на опрос скопирована в буфер обмена!', 'success');
            } else {
                window.showToast('Не удалось скопировать ссылку.', 'error');
            }
        });
    }

    if (downloadBtn && qrCanvas) {
        downloadBtn.addEventListener('click', () => {
            try {
                const dataUrl = qrCanvas.toDataURL('image/png');
                const a = document.createElement('a');
                a.href = dataUrl;
                a.download = `survey-qr-${currentSurveyId || 'link'}.png`;
                document.body.appendChild(a);
                a.click();
                a.remove();
            } catch (err) {
                console.error('QR download failed:', err);
                window.showToast('Не удалось скачать QR-код.', 'error');
            }
        });
    }

    if (closeBtn) {
        closeBtn.addEventListener('click', closeModal);
    }

    modal.addEventListener('click', (e) => {
        if (e.target === modal) {
            closeModal();
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && modal.style.display !== 'none') {
            closeModal();
        }
    });

    document.addEventListener('click', (e) => {
        const trigger = e.target.closest('.js-open-share');
        if (!trigger) return;
        e.preventDefault();

        const url = trigger.getAttribute('data-share-url') || '';
        const title = trigger.getAttribute('data-share-title') || '';
        const id = trigger.getAttribute('data-share-id') || '';
        window.openShareModal(url, title, id);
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
        if (q.type === 'single_choice' || q.type === 'rating_scale') {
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

    window.syncBranchedSurveyUI = updateNavButtons;

    window.resetBranchedSurveyState = () => {
        cards.forEach((card) => {
            const errorBox = card.querySelector('.js-step-error');
            if (errorBox) {
                errorBox.style.display = 'none';
                errorBox.textContent = '';
            }
        });
        history = [orderedIds[0]];
        currentId = orderedIds[0];
        updateView();
    };

    window.addEventListener('pageshow', (e) => {
        if (e.persisted) {
            cards.forEach((c) => c.querySelectorAll('input, select, textarea').forEach((el) => {
                el.disabled = false;
            }));
        }
    });

    updateView();
}

function initSurveyResponseAutosave() {
    const form = document.querySelector('form.survey-questions-form[data-survey-id]');
    if (!form || form.dataset.isPreview === '1') return;

    const surveyId = form.dataset.surveyId;
    if (!surveyId) return;

    const STORAGE_KEY = 'surveyhub_answers_draft_' + surveyId;
    const hasServerErrors = form.dataset.hasValidationErrors === '1';
    const restoreBar = document.getElementById('autosave-restore-bar');
    const resetBtn = document.getElementById('autosave-reset-btn');
    let saveTimer = null;

    const collectAnswers = () => {
        const answers = {};
        const elements = form.querySelectorAll('input[name^="answers["], select[name^="answers["], textarea[name^="answers["]');

        elements.forEach((el) => {
            if (el.type === 'file' || el.name === '_token') return;

            if (el.type === 'radio') {
                if (el.checked) {
                    answers[el.name] = el.value;
                }
            } else if (el.type === 'checkbox') {
                if (!Array.isArray(answers[el.name])) {
                    answers[el.name] = [];
                }
                if (el.checked) {
                    answers[el.name].push(el.value);
                }
            } else if (el.value !== '') {
                answers[el.name] = el.value;
            }
        });

        Object.keys(answers).forEach((key) => {
            if (Array.isArray(answers[key]) && answers[key].length === 0) {
                delete answers[key];
            }
        });

        return answers;
    };

    const scheduleSave = () => {
        if (saveTimer) clearTimeout(saveTimer);
        saveTimer = setTimeout(() => {
            const answers = collectAnswers();
            if (Object.keys(answers).length === 0) {
                localStorage.removeItem(STORAGE_KEY);
                return;
            }
            try {
                localStorage.setItem(STORAGE_KEY, JSON.stringify({
                    answers,
                    savedAt: Date.now(),
                }));
            } catch (err) {
                console.error('Answer autosave error:', err);
            }
        }, 300);
    };

    // Восстановление сохранённых ответов при загрузке (если нет ошибок валидации Laravel)
    if (!hasServerErrors) {
        try {
            const raw = localStorage.getItem(STORAGE_KEY);
            if (raw) {
                const parsed = JSON.parse(raw);
                const savedAnswers = parsed && typeof parsed === 'object' ? parsed.answers : null;

                if (savedAnswers && typeof savedAnswers === 'object') {
                    let restoredCount = 0;

                    Object.entries(savedAnswers).forEach(([fieldName, val]) => {
                        const matching = Array.from(form.elements).filter((el) => el.name === fieldName);
                        if (!matching.length) return;

                        matching.forEach((el) => {
                            if (el.type === 'file') return;

                            if (el.type === 'radio') {
                                if (String(el.value) === String(val)) {
                                    el.checked = true;
                                    el.dispatchEvent(new Event('change', { bubbles: true }));
                                    restoredCount++;
                                }
                            } else if (el.type === 'checkbox') {
                                if (Array.isArray(val) && val.map(String).includes(String(el.value))) {
                                    el.checked = true;
                                    el.dispatchEvent(new Event('change', { bubbles: true }));
                                    restoredCount++;
                                }
                            } else if (typeof val === 'string' && val !== '') {
                                if (el.tagName === 'SELECT') {
                                    const hasOpt = Array.from(el.options).some((opt) => String(opt.value) === val);
                                    if (!hasOpt) return;
                                }
                                el.value = val;
                                el.dispatchEvent(new Event('input', { bubbles: true }));
                                el.dispatchEvent(new Event('change', { bubbles: true }));
                                restoredCount++;
                            }
                        });
                    });

                    if (restoredCount > 0) {
                        if (typeof window.syncBranchedSurveyUI === 'function') {
                            window.syncBranchedSurveyUI();
                        }
                        if (restoreBar) {
                            restoreBar.style.display = 'flex';
                        }
                    }
                }
            }
        } catch (err) {
            console.error('Answer restore error:', err);
        }
    }

    form.addEventListener('input', scheduleSave);
    form.addEventListener('change', scheduleSave);

    if (resetBtn) {
        resetBtn.addEventListener('click', () => {
            if (saveTimer) clearTimeout(saveTimer);
            localStorage.removeItem(STORAGE_KEY);

            form.reset();
            form.querySelectorAll('input[type="radio"], input[type="checkbox"]').forEach((el) => {
                el.checked = false;
            });
            form.querySelectorAll('textarea').forEach((el) => {
                el.value = '';
            });
            form.querySelectorAll('select').forEach((el) => {
                el.selectedIndex = 0;
            });
            form.querySelectorAll('input[type="file"]').forEach((el) => {
                el.value = '';
            });
            form.querySelectorAll('.js-step-error').forEach((el) => {
                el.style.display = 'none';
                el.textContent = '';
            });

            if (typeof window.resetBranchedSurveyState === 'function') {
                window.resetBranchedSurveyState();
            }

            if (restoreBar) {
                restoreBar.style.display = 'none';
            }
        });
    }

    form.addEventListener('submit', (e) => {
        if (!e.defaultPrevented) {
            if (saveTimer) clearTimeout(saveTimer);
            localStorage.removeItem(STORAGE_KEY);
        }
    });
}
