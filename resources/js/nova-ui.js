import { Calendar, time, months } from 'vanilla-calendar-pro';

window.VanillaCalendarPro = { Calendar, time, months };

const ID_MONTHS_SHORT = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

const datePickerInstances = new WeakMap();
const activeCalendars = new Map();
const selectInstances = new WeakMap();

function pad2(n) {
    return String(n).padStart(2, '0');
}

function formatIsoToDisplay(isoDate) {
    if (!isoDate || typeof isoDate !== 'string') return '';
    const match = isoDate.trim().match(/^(\d{4})-(\d{2})-(\d{2})$/);
    if (!match) return isoDate;
    const year = match[1];
    const monthIdx = parseInt(match[2], 10) - 1;
    const day = match[3];
    return `${day} ${ID_MONTHS_SHORT[monthIdx] || match[2]} ${year}`;
}

function formatDateValueForDisplay(rawValue, { mode = 'single', enableTime = false } = {}) {
    if (!rawValue) return '';
    const trimmed = String(rawValue).trim();

    if (mode === 'range') {
        const parts = trimmed.split(/\s+to\s+/i);
        if (parts.length === 2) {
            return `${formatIsoToDisplay(parts[0])} - ${formatIsoToDisplay(parts[1])}`;
        }
        return formatIsoToDisplay(trimmed);
    }

    if (enableTime) {
        const match = trimmed.match(/^(\d{4}-\d{2}-\d{2})[T\s](\d{2}:\d{2})(?::\d{2})?$/);
        if (match) {
            return `${formatIsoToDisplay(match[1])}, ${match[2]}`;
        }
    }

    const dateOnly = trimmed.match(/^(\d{4}-\d{2}-\d{2})/);
    if (dateOnly) {
        return formatIsoToDisplay(dateOnly[1]);
    }

    return trimmed;
}

function parseInitialDateState(rawValue, { mode = 'single', enableTime = false } = {}) {
    const state = {
        selectedDates: [],
        selectedMonth: undefined,
        selectedYear: undefined,
        selectedTime: undefined,
    };

    if (!rawValue) return state;
    const trimmed = String(rawValue).trim();

    if (mode === 'range') {
        const parts = trimmed.split(/\s+to\s+/i).map((s) => s.trim()).filter(Boolean);
        if (parts.length === 2 && /^\d{4}-\d{2}-\d{2}$/.test(parts[0]) && /^\d{4}-\d{2}-\d{2}$/.test(parts[1])) {
            state.selectedDates = [`${parts[0]}:${parts[1]}`];
            const [y, m] = parts[0].split('-').map(Number);
            state.selectedYear = y;
            state.selectedMonth = m - 1;
        } else if (parts.length === 1 && /^\d{4}-\d{2}-\d{2}$/.test(parts[0])) {
            state.selectedDates = [parts[0]];
            const [y, m] = parts[0].split('-').map(Number);
            state.selectedYear = y;
            state.selectedMonth = m - 1;
        }
        return state;
    }

    if (enableTime) {
        const match = trimmed.match(/^(\d{4}-\d{2}-\d{2})(?:[T\s](\d{2}:\d{2}))?/);
        if (match) {
            state.selectedDates = [match[1]];
            const [y, m] = match[1].split('-').map(Number);
            state.selectedYear = y;
            state.selectedMonth = m - 1;
            if (match[2]) {
                state.selectedTime = match[2];
            }
        }
        return state;
    }

    const dateMatch = trimmed.match(/^(\d{4}-\d{2}-\d{2})/);
    if (dateMatch) {
        state.selectedDates = [dateMatch[1]];
        const [y, m] = dateMatch[1].split('-').map(Number);
        state.selectedYear = y;
        state.selectedMonth = m - 1;
    }

    return state;
}

/* =========================================================
   1. DEBOUNCE & URL QUERY PARAMS
   ========================================================= */
function debounce(fn, delay = 300) {
    let timer = null;
    return function (...args) {
        const ctx = this;
        clearTimeout(timer);
        timer = setTimeout(() => fn.apply(ctx, args), delay);
    };
}

const queryParams = {
    getAll() {
        const params = new URLSearchParams(window.location.search);
        const result = {};
        params.forEach((value, key) => {
            result[key] = value;
        });
        return result;
    },
    get(key, fallback = '') {
        const params = new URLSearchParams(window.location.search);
        return params.get(key) ?? fallback;
    },
    set(updates = {}) {
        const url = new URL(window.location.href);
        Object.entries(updates).forEach(([key, value]) => {
            if (value === null || value === undefined || value === '') {
                url.searchParams.delete(key);
            } else {
                url.searchParams.set(key, String(value));
            }
        });
        window.history.replaceState({}, '', url.toString());
    },
    clear(keys = []) {
        const url = new URL(window.location.href);
        if (keys.length === 0) {
            url.search = '';
        } else {
            keys.forEach((k) => url.searchParams.delete(k));
        }
        window.history.replaceState({}, '', url.toString());
    },
};

/* =========================================================
   2. UI ALERT DIALOG (replaces browser alert() / confirm())
   ========================================================= */
let dialogQueue = Promise.resolve();

function showDialog({
    title = 'Konfirmasi',
    description = 'Apakah Anda yakin ingin melanjutkan?',
    confirmText = 'Lanjutkan',
    cancelText = 'Batal',
    variant = 'primary',
    isAlert = false,
} = {}) {
    const run = () =>
        new Promise((resolve) => {
            const modalEl = document.getElementById('novaAlertDialog');
            if (!modalEl || typeof bootstrap === 'undefined') {
                resolve(false);
                return;
            }

            const titleEl = modalEl.querySelector('[data-nova-dialog-title]');
            const descEl = modalEl.querySelector('[data-nova-dialog-desc]');
            const iconWrap = modalEl.querySelector('[data-nova-dialog-icon]');
            const cancelBtn = modalEl.querySelector('[data-nova-dialog-cancel]');
            const confirmBtn = modalEl.querySelector('[data-nova-dialog-confirm]');

            if (titleEl) titleEl.textContent = title;
            if (descEl) descEl.textContent = description;

            if (iconWrap) {
                iconWrap.className = `nova-alert-dialog__icon nova-alert-dialog__icon--${variant}`;
                const svgMap = {
                    danger: '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>',
                    warning: '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>',
                    primary: '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>',
                };
                iconWrap.innerHTML = svgMap[variant] || svgMap.primary;
            }

            if (cancelBtn) {
                cancelBtn.textContent = cancelText;
                cancelBtn.classList.toggle('d-none', Boolean(isAlert));
            }

            if (confirmBtn) {
                confirmBtn.textContent = confirmText;
                confirmBtn.className = 'btn fw-semibold';
                if (variant === 'danger') {
                    confirmBtn.classList.add('btn-danger');
                } else if (variant === 'warning') {
                    confirmBtn.classList.add('btn-warning');
                } else {
                    confirmBtn.classList.add('btn-primary');
                }
            }

            let settled = false;
            const modal = bootstrap.Modal.getOrCreateInstance(modalEl, {
                backdrop: 'static',
                keyboard: true,
            });

            const cleanup = () => {
                confirmBtn?.removeEventListener('click', onConfirm);
                cancelBtn?.removeEventListener('click', onCancel);
                modalEl.removeEventListener('hidden.bs.modal', onHidden);
            };

            const finish = (value) => {
                if (settled) return;
                settled = true;
                cleanup();
                resolve(value);
            };

            const onConfirm = () => {
                finish(true);
                modal.hide();
            };

            const onCancel = () => {
                finish(false);
                modal.hide();
            };

            const onHidden = () => {
                finish(false);
            };

            confirmBtn?.addEventListener('click', onConfirm);
            cancelBtn?.addEventListener('click', onCancel);
            modalEl.addEventListener('hidden.bs.modal', onHidden);

            modal.show();
            setTimeout(() => {
                (variant === 'danger' ? cancelBtn : confirmBtn)?.focus();
            }, 150);
        });

    dialogQueue = dialogQueue.then(run, run);
    return dialogQueue;
}

function confirm(options = {}) {
    return showDialog({ ...options, isAlert: false });
}

function alert(options = {}) {
    if (typeof options === 'string') {
        options = { description: options };
    }
    return showDialog({
        title: options.title || 'Informasi',
        description: options.description || '',
        confirmText: options.confirmText || 'Mengerti',
        variant: options.variant || 'primary',
        isAlert: true,
    }).then(() => undefined);
}

/* =========================================================
   3. SEARCHABLE DROPDOWN ([data-nova-select])
   ========================================================= */
let openSelectInstance = null;

function closeAllSelects(except = null) {
    if (openSelectInstance && openSelectInstance !== except) {
        openSelectInstance.close();
    }
}

function initSearchableSelect(selectEl) {
    if (!selectEl || selectEl.tagName !== 'SELECT') return null;

    if (selectInstances.has(selectEl)) {
        const existing = selectInstances.get(selectEl);
        existing.syncFromNative();
        return existing;
    }

    // If inside an untouched cloned repeater item, strip stale sibling wrapper if present
    if (selectEl.previousElementSibling?.classList?.contains('nova-select-legacy-cleanup')) {
        selectEl.previousElementSibling.remove();
    }
    const nextEl = selectEl.nextElementSibling;
    if (nextEl && nextEl.classList.contains('nova-select')) {
        nextEl.remove();
    }

    selectEl.classList.add('nova-select-native');
    selectEl.tabIndex = -1;

    const placeholder = selectEl.dataset.placeholder || '-- Pilih --';
    const isSmall = selectEl.classList.contains('form-select-sm') || selectEl.dataset.size === 'sm';
    const allowClear = selectEl.dataset.allowClear !== 'false';

    const wrapper = document.createElement('div');
    wrapper.className = `nova-select${isSmall ? ' nova-select--sm' : ''}`;
    if (selectEl.classList.contains('is-invalid')) {
        wrapper.classList.add('is-invalid');
    }

    const listboxId = `nova-listbox-${Math.random().toString(36).slice(2, 9)}`;

    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = 'nova-select__trigger';
    trigger.setAttribute('role', 'combobox');
    trigger.setAttribute('aria-haspopup', 'listbox');
    trigger.setAttribute('aria-expanded', 'false');
    trigger.setAttribute('aria-controls', listboxId);

    const labelSpan = document.createElement('span');
    labelSpan.className = 'nova-select__label';

    const controls = document.createElement('span');
    controls.className = 'nova-select__controls';

    const clearBtn = document.createElement('button');
    clearBtn.type = 'button';
    clearBtn.className = 'nova-select__clear d-none';
    clearBtn.setAttribute('aria-label', 'Hapus pilihan');
    clearBtn.innerHTML = '&times;';

    const caretSpan = document.createElement('span');
    caretSpan.className = 'nova-select__caret';
    caretSpan.innerHTML =
        '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>';

    controls.appendChild(clearBtn);
    controls.appendChild(caretSpan);
    trigger.appendChild(labelSpan);
    trigger.appendChild(controls);

    const dropdown = document.createElement('div');
    dropdown.className = 'nova-select__dropdown';

    const searchWrap = document.createElement('div');
    searchWrap.className = 'nova-select__search-wrap';

    const searchInput = document.createElement('input');
    searchInput.type = 'text';
    searchInput.className = 'nova-select__search';
    searchInput.placeholder = selectEl.dataset.searchPlaceholder || 'Cari opsi...';
    searchInput.setAttribute('aria-label', 'Cari opsi dropdown');
    searchWrap.appendChild(searchInput);

    const listEl = document.createElement('ul');
    listEl.id = listboxId;
    listEl.className = 'nova-select__list';
    listEl.setAttribute('role', 'listbox');

    const emptyEl = document.createElement('div');
    emptyEl.className = 'nova-select__empty d-none';
    emptyEl.textContent = selectEl.dataset.emptyText || 'Data tidak ditemukan';

    dropdown.appendChild(searchWrap);
    dropdown.appendChild(listEl);
    dropdown.appendChild(emptyEl);

    wrapper.appendChild(trigger);
    wrapper.appendChild(dropdown);

    selectEl.insertAdjacentElement('afterend', wrapper);

    let filteredOptions = [];
    let highlightedIndex = -1;
    let isOpen = false;

    const getNativeOptions = () =>
        Array.from(selectEl.options).map((opt) => ({
            value: opt.value,
            text: opt.textContent.trim(),
            disabled: opt.disabled,
        }));

    const renderOptions = (term = '') => {
        const query = term.trim().toLowerCase();
        const allOptions = getNativeOptions().filter((o) => o.value !== '');
        filteredOptions = allOptions.filter((o) => o.text.toLowerCase().includes(query));

        listEl.innerHTML = '';
        if (filteredOptions.length === 0) {
            emptyEl.classList.remove('d-none');
            highlightedIndex = -1;
            return;
        }

        emptyEl.classList.add('d-none');
        const currentValue = selectEl.value;
        highlightedIndex = -1;

        filteredOptions.forEach((opt, idx) => {
            const li = document.createElement('li');
            li.className = 'nova-select__option';
            li.setAttribute('role', 'option');
            li.dataset.value = opt.value;
            li.dataset.index = String(idx);
            const selected = opt.value === currentValue;
            li.setAttribute('aria-selected', selected ? 'true' : 'false');
            if (selected) highlightedIndex = idx;

            const textNode = document.createElement('span');
            textNode.textContent = opt.text;
            li.appendChild(textNode);

            if (selected) {
                const check = document.createElement('span');
                check.innerHTML = '&#10003;';
                li.appendChild(check);
            }

            if (opt.disabled) {
                li.style.opacity = '0.5';
                li.style.pointerEvents = 'none';
            }

            li.addEventListener('mousedown', (e) => {
                e.preventDefault();
                selectValue(opt.value);
            });

            listEl.appendChild(li);
        });

        updateHighlight();
    };

    const updateHighlight = () => {
        const items = listEl.querySelectorAll('.nova-select__option');
        items.forEach((item, idx) => {
            if (idx === highlightedIndex) {
                item.setAttribute('data-highlighted', 'true');
                item.scrollIntoView({ block: 'nearest' });
            } else {
                item.removeAttribute('data-highlighted');
            }
        });
    };

    const syncFromNative = () => {
        const selectedOption = selectEl.options[selectEl.selectedIndex];
        const hasValue = Boolean(selectEl.value);
        if (hasValue && selectedOption) {
            labelSpan.textContent = selectedOption.textContent.trim();
            labelSpan.classList.remove('nova-select__label--placeholder');
        } else {
            const emptyOpt = Array.from(selectEl.options).find((o) => o.value === '');
            labelSpan.textContent = emptyOpt ? emptyOpt.textContent.trim() : placeholder;
            labelSpan.classList.add('nova-select__label--placeholder');
        }

        clearBtn.classList.toggle('d-none', !(allowClear && hasValue && !selectEl.disabled));
        trigger.disabled = selectEl.disabled;
        wrapper.classList.toggle('is-invalid', selectEl.classList.contains('is-invalid'));
    };

    const selectValue = (value) => {
        const changed = selectEl.value !== value;
        selectEl.value = value;
        syncFromNative();
        close();
        if (changed) {
            selectEl.dispatchEvent(new Event('change', { bubbles: true }));
            if (window.jQuery) {
                window.jQuery(selectEl).trigger('change');
            }
        }
        trigger.focus();
    };

    const open = () => {
        if (selectEl.disabled || isOpen) return;
        closeAllSelects(instance);
        isOpen = true;
        openSelectInstance = instance;
        wrapper.classList.add('nova-select--open');
        trigger.setAttribute('aria-expanded', 'true');
        searchInput.value = '';
        renderOptions('');
        requestAnimationFrame(() => {
            searchInput.focus();
        });
    };

    const close = () => {
        if (!isOpen) return;
        isOpen = false;
        if (openSelectInstance === instance) openSelectInstance = null;
        wrapper.classList.remove('nova-select--open');
        trigger.setAttribute('aria-expanded', 'false');
    };

    trigger.addEventListener('click', (e) => {
        if (e.target.closest('.nova-select__clear')) return;
        if (isOpen) close();
        else open();
    });

    trigger.addEventListener('keydown', (e) => {
        if (['ArrowDown', 'ArrowUp', 'Enter', ' '].includes(e.key)) {
            e.preventDefault();
            open();
        }
    });

    clearBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        selectValue('');
    });

    searchInput.addEventListener('input', () => {
        renderOptions(searchInput.value);
    });

    searchInput.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            if (filteredOptions.length > 0) {
                highlightedIndex = (highlightedIndex + 1) % filteredOptions.length;
                updateHighlight();
            }
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            if (filteredOptions.length > 0) {
                highlightedIndex = (highlightedIndex - 1 + filteredOptions.length) % filteredOptions.length;
                updateHighlight();
            }
        } else if (e.key === 'Home') {
            e.preventDefault();
            if (filteredOptions.length > 0) {
                highlightedIndex = 0;
                updateHighlight();
            }
        } else if (e.key === 'End') {
            e.preventDefault();
            if (filteredOptions.length > 0) {
                highlightedIndex = filteredOptions.length - 1;
                updateHighlight();
            }
        } else if (e.key === 'Enter') {
            e.preventDefault();
            if (highlightedIndex >= 0 && filteredOptions[highlightedIndex]) {
                selectValue(filteredOptions[highlightedIndex].value);
            } else if (filteredOptions.length === 1) {
                selectValue(filteredOptions[0].value);
            }
        } else if (e.key === 'Escape') {
            e.preventDefault();
            close();
            trigger.focus();
        } else if (e.key === 'Tab') {
            close();
        }
    });

    selectEl.addEventListener('change', syncFromNative);

    const onDocMouseDown = (e) => {
        if (!wrapper.contains(e.target)) {
            close();
        }
    };
    document.addEventListener('mousedown', onDocMouseDown);

    const instance = {
        wrapper,
        open,
        close,
        syncFromNative,
        destroy() {
            document.removeEventListener('mousedown', onDocMouseDown);
            selectEl.removeEventListener('change', syncFromNative);
            wrapper.remove();
            selectEl.classList.remove('nova-select-native');
            selectInstances.delete(selectEl);
        },
    };

    selectInstances.set(selectEl, instance);
    syncFromNative();
    return instance;
}

/* =========================================================
   4. VANILLA CALENDAR PRO DATEPICKER ([data-nova-datepicker])
   ========================================================= */
function destroyDatePicker(inputEl) {
    const inst = datePickerInstances.get(inputEl);
    if (!inst) return;
    try {
        if (inst.calendar && !inst.calendar.context?.isDestroyed) {
            inst.calendar.destroy();
        }
    } catch (_) {
        // Ignore already destroyed instance
    }
    activeCalendars.delete(inst.wrapper);
    datePickerInstances.delete(inputEl);
    if (inst.wrapper && inst.wrapper.parentNode) {
        inst.wrapper.remove();
    }
    inputEl.classList.remove('nova-datepicker-native');
}

function initDatePicker(inputEl) {
    if (!inputEl || inputEl.tagName !== 'INPUT') return null;

    if (datePickerInstances.has(inputEl)) {
        const existing = datePickerInstances.get(inputEl);
        existing.syncFromInput();
        return existing;
    }

    // Remove stale wrapper if cloned by repeater
    const nextEl = inputEl.nextElementSibling;
    if (nextEl && nextEl.classList.contains('nova-datepicker')) {
        nextEl.remove();
    }

    const mode = inputEl.dataset.mode === 'range' ? 'range' : 'single';
    const enableTime = inputEl.dataset.enableTime === 'true';
    const placeholder =
        inputEl.dataset.placeholder ||
        inputEl.getAttribute('placeholder') ||
        (mode === 'range' ? 'Pilih rentang tanggal...' : enableTime ? 'Pilih tanggal & waktu...' : 'Pilih tanggal...');
    const isSmall = inputEl.classList.contains('form-control-sm') || inputEl.dataset.size === 'sm';

    inputEl.classList.add('nova-datepicker-native');

    const wrapper = document.createElement('div');
    wrapper.className = 'nova-datepicker';

    const iconWrap = document.createElement('span');
    iconWrap.className = 'nova-datepicker__icon';
    iconWrap.innerHTML =
        '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>';

    const displayInput = document.createElement('input');
    displayInput.type = 'text';
    displayInput.readOnly = true;
    displayInput.autocomplete = 'off';
    displayInput.className = `form-control form-control-solid nova-datepicker__input${isSmall ? ' form-control-sm' : ''}`;
    displayInput.placeholder = placeholder;
    displayInput.setAttribute('aria-label', inputEl.dataset.label || placeholder);
    if (inputEl.disabled) displayInput.disabled = true;

    const clearBtn = document.createElement('button');
    clearBtn.type = 'button';
    clearBtn.className = 'nova-datepicker__clear d-none';
    clearBtn.setAttribute('aria-label', 'Hapus tanggal');
    clearBtn.innerHTML = '&times;';

    wrapper.appendChild(iconWrap);
    wrapper.appendChild(displayInput);
    wrapper.appendChild(clearBtn);
    inputEl.insertAdjacentElement('afterend', wrapper);

    const parsed = parseInitialDateState(inputEl.value, { mode, enableTime });
    const extensions = [];
    if (enableTime) extensions.push(time);
    if (mode === 'range') extensions.push(months);

    const commitValue = (isoVal) => {
        const changed = inputEl.value !== isoVal;
        inputEl.value = isoVal;
        displayInput.value = formatDateValueForDisplay(isoVal, { mode, enableTime });
        clearBtn.classList.toggle('d-none', !isoVal || inputEl.disabled);
        if (changed) {
            inputEl.dispatchEvent(new Event('change', { bubbles: true }));
            if (window.jQuery) {
                window.jQuery(inputEl).trigger('change');
            }
        }
    };

    const calendarOptions = {
        inputMode: true,
        positionToInput: 'auto',
        selectedTheme: 'light',
        locale: 'id-ID',
        extensions,
        type: mode === 'range' ? 'multiple' : 'default',
        displayMonthsCount: mode === 'range' ? 2 : 1,
        selectionDatesMode: mode === 'range' ? 'multiple-ranged' : 'single',
        selectedDates: parsed.selectedDates,
        ...(parsed.selectedMonth !== undefined ? { selectedMonth: parsed.selectedMonth } : {}),
        ...(parsed.selectedYear !== undefined ? { selectedYear: parsed.selectedYear } : {}),
        ...(enableTime
            ? {
                  selectionTimeMode: 24,
                  selectedTime: parsed.selectedTime || '09:00',
              }
            : {}),
        onClickDate(self) {
            const dates = self.context.selectedDates || [];
            if (mode === 'range') {
                if (dates.length === 0) {
                    commitValue('');
                } else if (dates.length === 1) {
                    // Wait for second click to finalize range, show first date preview
                    displayInput.value = `${formatIsoToDisplay(dates[0])} - ...`;
                } else {
                    const sorted = [...dates].sort();
                    const rangeVal = `${sorted[0]} to ${sorted[sorted.length - 1]}`;
                    commitValue(rangeVal);
                    self.hide();
                }
                return;
            }

            if (dates.length === 0) {
                commitValue('');
                return;
            }

            const picked = dates[0];
            if (enableTime) {
                const selectedTime = self.context.selectedTime || '09:00';
                commitValue(`${picked}T${selectedTime}`);
            } else {
                commitValue(picked);
                self.hide();
            }
        },
        onChangeTime(self) {
            if (!enableTime) return;
            const dates = self.context.selectedDates || [];
            const activeDate = dates[0] || inputEl.value?.slice(0, 10);
            if (activeDate && self.context.selectedTime) {
                commitValue(`${activeDate}T${self.context.selectedTime}`);
            }
        },
    };

    if (inputEl.dataset.minDate) calendarOptions.dateMin = inputEl.dataset.minDate;
    if (inputEl.dataset.maxDate) calendarOptions.dateMax = inputEl.dataset.maxDate;

    const calendar = new Calendar(displayInput, calendarOptions);
    calendar.init();

    const syncFromInput = () => {
        const val = inputEl.value || '';
        displayInput.value = formatDateValueForDisplay(val, { mode, enableTime });
        clearBtn.classList.toggle('d-none', !val || inputEl.disabled);
        const nextParsed = parseInitialDateState(val, { mode, enableTime });
        if (calendar.context?.isInit && !calendar.context?.isDestroyed) {
            calendar.set(
                {
                    selectedDates: nextParsed.selectedDates,
                    ...(nextParsed.selectedMonth !== undefined ? { selectedMonth: nextParsed.selectedMonth } : {}),
                    ...(nextParsed.selectedYear !== undefined ? { selectedYear: nextParsed.selectedYear } : {}),
                    ...(enableTime && nextParsed.selectedTime ? { selectedTime: nextParsed.selectedTime } : {}),
                },
                { dates: nextParsed.selectedDates.length === 0 }
            );
        }
    };

    clearBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        if (calendar.context?.isInit && !calendar.context?.isDestroyed) {
            calendar.set({ selectedDates: [] }, { dates: true });
            calendar.hide();
        }
        commitValue('');
    });

    displayInput.value = formatDateValueForDisplay(inputEl.value, { mode, enableTime });
    clearBtn.classList.toggle('d-none', !inputEl.value || inputEl.disabled);

    const inst = {
        calendar,
        wrapper,
        displayInput,
        syncFromInput,
        destroy: () => destroyDatePicker(inputEl),
    };

    datePickerInstances.set(inputEl, inst);
    activeCalendars.set(wrapper, { inputEl, calendar });
    return inst;
}

/* =========================================================
   5. REPEATER DELETE BUTTON VISIBILITY (1 row = hidden, >1 = shown)
   ========================================================= */
function syncRepeaterDeleteButtons(repeaterEl) {
    if (!repeaterEl) return;
    const listEl = repeaterEl.querySelector('[data-repeater-list]') || repeaterEl;
    const items = Array.from(listEl.children).filter((child) => child.hasAttribute('data-repeater-item'));
    const hideDelete = items.length <= 1;

    items.forEach((item) => {
        const delBtns = item.querySelectorAll('[data-repeater-delete]');
        delBtns.forEach((btn) => {
            btn.classList.toggle('d-none', hideDelete);
            btn.setAttribute('aria-hidden', hideDelete ? 'true' : 'false');
        });
    });
}

function initRepeaterObserver(repeaterEl) {
    if (!repeaterEl || repeaterEl.dataset.novaRepeaterObserved === 'true') {
        syncRepeaterDeleteButtons(repeaterEl);
        return;
    }
    repeaterEl.dataset.novaRepeaterObserved = 'true';
    const listEl = repeaterEl.querySelector('[data-repeater-list]') || repeaterEl;
    const observer = new MutationObserver(() => {
        syncRepeaterDeleteButtons(repeaterEl);
    });
    observer.observe(listEl, { childList: true });
    syncRepeaterDeleteButtons(repeaterEl);
}

/* =========================================================
   6. SORT BUTTON, SEARCH INPUT & DATATABLE LANGUAGE
   ========================================================= */
function updateSortButtonUI(btn, dir) {
    const normalized = dir === 'desc' ? 'desc' : 'asc';
    btn.dataset.sortDir = normalized;
    btn.setAttribute('aria-pressed', normalized === 'desc' ? 'true' : 'false');
    const labelEl = btn.querySelector('[data-nova-sort-label]');
    if (labelEl) {
        labelEl.textContent = normalized === 'asc' ? 'Lama -> Baru' : 'Baru -> Lama';
    }
    const iconEl = btn.querySelector('[data-nova-sort-icon]');
    if (iconEl) {
        iconEl.innerHTML =
            normalized === 'asc'
                ? '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 5h10"/><path d="M11 9h7"/><path d="M11 13h4"/><path d="M3 17l3 3 3-3"/><path d="M6 18V4"/></svg>'
                : '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 5h4"/><path d="M11 9h7"/><path d="M11 13h10"/><path d="M3 7l3-3 3 3"/><path d="M6 6v14"/></svg>';
    }
}

function bindSortButton(btnOrSelector, initialDir = 'asc', onChange) {
    const btn = typeof btnOrSelector === 'string' ? document.querySelector(btnOrSelector) : btnOrSelector;
    if (!btn) return null;

    updateSortButtonUI(btn, initialDir);
    btn.addEventListener('click', () => {
        const next = btn.dataset.sortDir === 'asc' ? 'desc' : 'asc';
        updateSortButtonUI(btn, next);
        if (typeof onChange === 'function') onChange(next);
    });

    return {
        getDir: () => btn.dataset.sortDir || 'asc',
        setDir: (dir) => updateSortButtonUI(btn, dir),
    };
}

function bindSearchInput(inputOrSelector, onSearch, delay = 300) {
    const input = typeof inputOrSelector === 'string' ? document.querySelector(inputOrSelector) : inputOrSelector;
    if (!input) return;

    const wrap = input.closest('.nova-search-box');
    const clearBtn = wrap ? wrap.querySelector('[data-nova-search-clear]') : null;

    const syncClear = () => {
        if (clearBtn) {
            clearBtn.classList.toggle('d-none', !input.value);
        }
    };

    const debounced = debounce((val) => {
        if (typeof onSearch === 'function') onSearch(val.trim());
    }, delay);

    input.addEventListener('input', () => {
        syncClear();
        debounced(input.value);
    });

    clearBtn?.addEventListener('click', () => {
        input.value = '';
        syncClear();
        if (typeof onSearch === 'function') onSearch('');
        input.focus();
    });

    syncClear();
}

function datatableLanguage(emptyTitle = 'Data tidak ditemukan', emptyDesc = 'Coba ubah kata kunci pencarian atau reset filter.') {
    return {
        processing:
            '<div class="d-flex align-items-center justify-content-center gap-2 py-3"><span class="spinner-border spinner-border-sm text-primary"></span><span>Memuat data...</span></div>',
        emptyTable: `<div class="nova-empty-state"><div class="nova-empty-state__icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg></div><div class="fw-bold text-gray-800 fs-6 mb-1">${emptyTitle}</div><div class="fs-7 text-muted">${emptyDesc}</div></div>`,
        zeroRecords: `<div class="nova-empty-state"><div class="nova-empty-state__icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg></div><div class="fw-bold text-gray-800 fs-6 mb-1">${emptyTitle}</div><div class="fs-7 text-muted">${emptyDesc}</div></div>`,
    };
}

/* =========================================================
   7. DIRTY FORM GUARD (confirm unsaved exit & save confirm)
   ========================================================= */
function initDirtyFormGuard(formOrSelector, options = {}) {
    const form = typeof formOrSelector === 'string' ? document.querySelector(formOrSelector) : formOrSelector;
    if (!form || form.dataset.novaDirtyBound === 'true') return null;
    form.dataset.novaDirtyBound = 'true';

    let isDirty = false;
    let isSubmitting = false;

    const markDirty = () => {
        if (!isSubmitting) isDirty = true;
    };

    form.addEventListener('input', markDirty);
    form.addEventListener('change', markDirty);

    // Track clicks on repeater add/delete buttons
    form.addEventListener('click', (e) => {
        if (e.target.closest('[data-repeater-create], [data-repeater-delete]')) {
            markDirty();
        }
    });

    // Confirm on Cancel / Back links marked [data-nova-cancel]
    const cancelTargets = options.cancelSelector
        ? document.querySelectorAll(options.cancelSelector)
        : form.querySelectorAll('[data-nova-cancel]');

    cancelTargets.forEach((el) => {
        el.addEventListener('click', async (e) => {
            if (!isDirty) return;
            e.preventDefault();
            const href = el.getAttribute('href');
            const ok = await confirm({
                title: 'Keluar dari Form?',
                description: 'Perubahan yang belum disimpan akan hilang jika Anda meninggalkan halaman ini.',
                confirmText: 'Ya, Keluar',
                cancelText: 'Tetap di Sini',
                variant: 'warning',
            });
            if (ok) {
                isDirty = false;
                if (href && href !== '#') {
                    window.location.href = href;
                }
            }
        });
    });

    // Optional Bootstrap Modal close guard
    const modalEl = options.modalSelector ? document.querySelector(options.modalSelector) : form.closest('.modal');
    if (modalEl) {
        modalEl.addEventListener('hide.bs.modal', async (e) => {
            if (!isDirty || isSubmitting || modalEl.dataset.novaForceClose === 'true') {
                modalEl.dataset.novaForceClose = '';
                return;
            }
            e.preventDefault();
            const ok = await confirm({
                title: 'Tutup Form?',
                description: 'Perubahan yang belum disimpan akan hilang. Yakin ingin menutup?',
                confirmText: 'Ya, Tutup',
                cancelText: 'Lanjutkan Edit',
                variant: 'warning',
            });
            if (ok) {
                isDirty = false;
                modalEl.dataset.novaForceClose = 'true';
                bootstrap.Modal.getInstance(modalEl)?.hide();
            }
        });

        modalEl.addEventListener('shown.bs.modal', () => {
            isDirty = false;
            isSubmitting = false;
        });
    }

    // Optional Save confirmation for standard HTML POST/PUT forms
    if (options.confirmSave) {
        form.addEventListener('submit', async (e) => {
            if (isSubmitting || form.dataset.novaConfirmedSubmit === 'true') {
                form.dataset.novaConfirmedSubmit = '';
                return;
            }
            e.preventDefault();
            const ok = await confirm({
                title: options.saveTitle || 'Simpan Perubahan?',
                description: options.saveDescription || 'Pastikan seluruh data yang dimasukkan sudah benar.',
                confirmText: options.saveConfirmText || 'Ya, Simpan',
                cancelText: 'Batal',
                variant: 'primary',
            });
            if (ok) {
                isSubmitting = true;
                isDirty = false;
                form.dataset.novaConfirmedSubmit = 'true';
                if (typeof options.onConfirmedSubmit === 'function') {
                    options.onConfirmedSubmit(form);
                } else {
                    form.submit();
                }
            }
        });
    }

    return {
        markDirty,
        resetDirty: () => {
            isDirty = false;
        },
        setSubmitting: (val) => {
            isSubmitting = Boolean(val);
            if (val) isDirty = false;
        },
        isDirty: () => isDirty,
    };
}

/* =========================================================
   8. GLOBAL INIT & CLEANUP OBSERVER
   ========================================================= */
function initAll(root = document) {
    root.querySelectorAll('select[data-nova-select]').forEach((el) => initSearchableSelect(el));
    root.querySelectorAll('input[data-nova-datepicker]').forEach((el) => initDatePicker(el));
    root.querySelectorAll('[data-nova-repeater]').forEach((el) => initRepeaterObserver(el));
    root.querySelectorAll('form').forEach((form) => {
        if (form.dataset.novaResetBound === 'true') return;
        form.dataset.novaResetBound = 'true';
        form.addEventListener('reset', () => {
            setTimeout(() => {
                form.querySelectorAll('select[data-nova-select]').forEach((sel) => {
                    selectInstances.get(sel)?.syncFromNative();
                });
                form.querySelectorAll('input[data-nova-datepicker]').forEach((inp) => {
                    datePickerInstances.get(inp)?.syncFromInput();
                });
            }, 0);
        });
    });
}

function cleanupDetachedCalendars() {
    activeCalendars.forEach(({ inputEl, calendar }, wrapper) => {
        if (!document.body.contains(wrapper) || !document.body.contains(inputEl)) {
            try {
                if (calendar && !calendar.context?.isDestroyed) {
                    calendar.destroy();
                }
            } catch (_) {
                // Ignore
            }
            activeCalendars.delete(wrapper);
            datePickerInstances.delete(inputEl);
        }
    });
}

const cleanupObserver = new MutationObserver(() => {
    if (activeCalendars.size > 0) {
        cleanupDetachedCalendars();
    }
});

document.addEventListener('DOMContentLoaded', () => {
    initAll(document);
    cleanupObserver.observe(document.body, { childList: true, subtree: true });
});

window.NovaUI = {
    debounce,
    queryParams,
    confirm,
    alert,
    initSearchableSelect,
    initDatePicker,
    destroyDatePicker,
    initRepeaterObserver,
    syncRepeaterDeleteButtons,
    bindSortButton,
    updateSortButtonUI,
    bindSearchInput,
    datatableLanguage,
    initDirtyFormGuard,
    initAll,
};
