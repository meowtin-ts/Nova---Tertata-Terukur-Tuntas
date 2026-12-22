import { Calendar, time, months } from 'vanilla-calendar-pro';
import { NovaI18n } from './i18n.js';
import { NovaTheme } from './theme.js';
import { confirm } from './confirm-dialog.js';
import { extractErrorMessage } from './datatable.js';
import {
    ID_MONTHS_SHORT,
    EN_MONTHS_SHORT,
    SU_MONTHS_SHORT,
    datePickerInstances,
    activeCalendars,
    selectInstances,
    activeSelectElements,
    activeCKEditors,
    modalDirtyRegistry,
} from './state.js';

export function formatIsoToDisplay(isoDate) {
    if (!isoDate || typeof isoDate !== 'string') return '';
    const match = isoDate.trim().match(/^(\d{4})-(\d{2})-(\d{2})$/);
    if (!match) return isoDate;
    const year = match[1];
    const monthIdx = parseInt(match[2], 10) - 1;
    const day = match[3];
    const lang = NovaI18n.getLang();
    if (lang === 'en') {
        return `${EN_MONTHS_SHORT[monthIdx] || match[2]} ${day}, ${year}`;
    }
    if (lang === 'su') {
        return `${day} ${SU_MONTHS_SHORT[monthIdx] || match[2]} ${year}`;
    }
    return `${day} ${ID_MONTHS_SHORT[monthIdx] || match[2]} ${year}`;
}

export function formatDateValueForDisplay(rawValue, { mode = 'single', enableTime = false } = {}) {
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

export function parseInitialDateState(rawValue, { mode = 'single', enableTime = false } = {}) {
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
   3. SEARCHABLE DROPDOWN ([data-nova-select])
   ========================================================= */
let openSelectInstance = null;

export function closeAllSelects(except = null) {
    if (openSelectInstance && openSelectInstance !== except) {
        openSelectInstance.close();
    }
}

export function initSearchableSelect(selectEl) {
    if (!selectEl || selectEl.tagName !== 'SELECT') return null;

    if (selectInstances.has(selectEl)) {
        const existing = selectInstances.get(selectEl);
        existing.syncFromNative();
        return existing;
    }

    if (selectEl.previousElementSibling?.classList?.contains('nova-select-legacy-cleanup')) {
        selectEl.previousElementSibling.remove();
    }
    const nextEl = selectEl.nextElementSibling;
    if (nextEl && nextEl.classList.contains('nova-select')) {
        nextEl.remove();
    }

    selectEl.classList.add('nova-select-native');
    selectEl.tabIndex = -1;

    const getPlaceholder = () => {
        const pKey = selectEl.getAttribute('data-placeholder-i18n');
        return (pKey ? NovaI18n.t(pKey) : null) || selectEl.dataset.placeholder || NovaI18n.t('common.select_placeholder');
    };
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
    clearBtn.setAttribute('aria-label', NovaI18n.t('common.clear_selection'));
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
    searchInput.placeholder = selectEl.dataset.searchPlaceholder || NovaI18n.t('common.search_option');
    searchInput.setAttribute('aria-label', NovaI18n.t('common.search_option'));
    searchWrap.appendChild(searchInput);

    const listEl = document.createElement('ul');
    listEl.id = listboxId;
    listEl.className = 'nova-select__list';
    listEl.setAttribute('role', 'listbox');

    const emptyEl = document.createElement('div');
    emptyEl.className = 'nova-select__empty d-none';
    emptyEl.textContent = selectEl.dataset.emptyText || NovaI18n.t('common.not_found');

    dropdown.appendChild(searchWrap);
    dropdown.appendChild(listEl);
    dropdown.appendChild(emptyEl);

    wrapper.appendChild(trigger);
    wrapper.appendChild(dropdown);

    selectEl.insertAdjacentElement('afterend', wrapper);

    let filteredOptions = [];
    let highlightedIndex = -1;
    let isOpen = false;

    const getOptionLabel = (opt) => {
        const i18nKey = opt.getAttribute('data-i18n');
        return i18nKey ? NovaI18n.t(i18nKey) : opt.textContent.trim();
    };

    const getNativeOptions = () =>
        Array.from(selectEl.options).map((opt) => ({
            value: opt.value,
            text: getOptionLabel(opt),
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
        const selectedValues = selectEl.multiple 
            ? Array.from(selectEl.selectedOptions).map(o => o.value)
            : [selectEl.value];
        highlightedIndex = -1;

        filteredOptions.forEach((opt, idx) => {
            const li = document.createElement('li');
            li.className = 'nova-select__option';
            li.setAttribute('role', 'option');
            li.dataset.value = opt.value;
            li.dataset.index = String(idx);
            const selected = selectedValues.includes(opt.value);
            li.setAttribute('aria-selected', selected ? 'true' : 'false');
            if (selected && !selectEl.multiple) highlightedIndex = idx;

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
        if (selectEl.multiple) {
            // Multi-select: show all selected options
            const selectedOptions = Array.from(selectEl.selectedOptions);
            if (selectedOptions.length > 0) {
                const labels = selectedOptions.map(opt => getOptionLabel(opt)).join(', ');
                labelSpan.textContent = labels;
                labelSpan.classList.remove('nova-select__label--placeholder');
            } else {
                labelSpan.textContent = getPlaceholder();
                labelSpan.classList.add('nova-select__label--placeholder');
            }
            clearBtn.classList.toggle('d-none', !(allowClear && selectedOptions.length > 0 && !selectEl.disabled));
        } else {
            // Single select
            const selectedOption = selectEl.options[selectEl.selectedIndex];
            const hasValue = Boolean(selectEl.value);
            if (hasValue && selectedOption) {
                labelSpan.textContent = getOptionLabel(selectedOption);
                labelSpan.classList.remove('nova-select__label--placeholder');
            } else {
                const emptyOpt = Array.from(selectEl.options).find((o) => o.value === '');
                labelSpan.textContent = emptyOpt ? getOptionLabel(emptyOpt) : getPlaceholder();
                labelSpan.classList.add('nova-select__label--placeholder');
            }
            clearBtn.classList.toggle('d-none', !(allowClear && hasValue && !selectEl.disabled));
        }
        
        trigger.disabled = selectEl.disabled;
        wrapper.classList.toggle('is-invalid', selectEl.classList.contains('is-invalid'));
    };

    const refreshLocale = () => {
        clearBtn.setAttribute('aria-label', NovaI18n.t('common.clear_selection'));
        const spKey = selectEl.getAttribute('data-search-placeholder-i18n');
        searchInput.placeholder = (spKey ? NovaI18n.t(spKey) : null) || NovaI18n.t('common.search_option');
        searchInput.setAttribute('aria-label', NovaI18n.t('common.search_option'));
        emptyEl.textContent = NovaI18n.t('common.not_found');
        syncFromNative();
        if (isOpen) renderOptions(searchInput.value);
    };

    const selectValue = (value) => {
        if (selectEl.multiple) {
            if (value === '') {
                Array.from(selectEl.options).forEach((o) => { o.selected = false; });
                syncFromNative();
                if (isOpen) renderOptions(searchInput.value);
            } else {
                // Multi-select: toggle selected property directly
                const option = Array.from(selectEl.options).find(o => o.value === value);
                if (option) {
                    option.selected = !option.selected;
                }
                renderOptions(searchInput.value);
                searchInput.focus();
            }
        } else {
            // Single select: close after selection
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
            return;
        }
        
        // For multi-select, trigger change and sync
        selectEl.dispatchEvent(new Event('change', { bubbles: true }));
        if (window.jQuery) {
            window.jQuery(selectEl).trigger('change');
        }
        syncFromNative();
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
        refreshLocale,
        destroy() {
            document.removeEventListener('mousedown', onDocMouseDown);
            selectEl.removeEventListener('change', syncFromNative);
            wrapper.remove();
            selectEl.classList.remove('nova-select-native');
            selectInstances.delete(selectEl);
            activeSelectElements.delete(selectEl);
        },
    };

    selectInstances.set(selectEl, instance);
    activeSelectElements.add(selectEl);
    syncFromNative();
    return instance;
}

/* =========================================================
   4. VANILLA CALENDAR PRO DATEPICKER ([data-nova-datepicker])
   ========================================================= */
let cleanupScheduled = false;
let cleanupObserverActive = false;

function cleanupDetachedCalendars() {
    activeCalendars.forEach(({ inputEl, calendar }, wrapper) => {
        if (!document.body.contains(wrapper) || !document.body.contains(inputEl)) {
            try {
                if (calendar && !calendar.context?.isDestroyed) {
                    calendar.destroy();
                }
            } catch (_) {}
            activeCalendars.delete(wrapper);
            datePickerInstances.delete(inputEl);
        }
    });
    if (activeCalendars.size === 0 && cleanupObserverActive) {
        cleanupObserver.disconnect();
        cleanupObserverActive = false;
    }
}

const cleanupObserver = new MutationObserver(() => {
    if (activeCalendars.size === 0 || cleanupScheduled) return;
    cleanupScheduled = true;
    requestAnimationFrame(() => {
        cleanupScheduled = false;
        cleanupDetachedCalendars();
    });
});

export function ensureCalendarCleanupObserver() {
    if (cleanupObserverActive || !document.documentElement) return;
    cleanupObserver.observe(document.documentElement, { childList: true, subtree: true });
    cleanupObserverActive = true;
}

export function destroyDatePicker(inputEl) {
    const inst = datePickerInstances.get(inputEl);
    if (!inst) return;
    try {
        if (inst.calendar && !inst.calendar.context?.isDestroyed) {
            inst.calendar.destroy();
        }
    } catch (_) {}
    activeCalendars.delete(inst.wrapper);
    datePickerInstances.delete(inputEl);
    if (inst.wrapper && inst.wrapper.parentNode) {
        inst.wrapper.remove();
    }
    inputEl.classList.remove('nova-datepicker-native');
}

export function initDatePicker(inputEl) {
    if (!inputEl || inputEl.tagName !== 'INPUT') return null;

    if (datePickerInstances.has(inputEl)) {
        const existing = datePickerInstances.get(inputEl);
        existing.syncFromInput();
        return existing;
    }

    const nextEl = inputEl.nextElementSibling;
    if (nextEl && nextEl.classList.contains('nova-datepicker')) {
        nextEl.remove();
    }

    const mode = inputEl.dataset.mode === 'range' ? 'range' : 'single';
    const enableTime = inputEl.dataset.enableTime === 'true';
    const getPlaceholder = () => {
        const pKey = inputEl.getAttribute('data-placeholder-i18n');
        if (pKey) return NovaI18n.t(pKey);
        return (
            inputEl.dataset.placeholder ||
            inputEl.getAttribute('placeholder') ||
            NovaI18n.t(
                mode === 'range'
                    ? 'common.date_range_placeholder'
                    : enableTime
                      ? 'common.datetime_placeholder'
                      : 'common.date_placeholder'
            )
        );
    };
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
    displayInput.placeholder = getPlaceholder();
    displayInput.setAttribute('aria-label', inputEl.dataset.label || getPlaceholder());
    if (inputEl.disabled) displayInput.disabled = true;

    const clearBtn = document.createElement('button');
    clearBtn.type = 'button';
    clearBtn.className = 'nova-datepicker__clear d-none';
    clearBtn.setAttribute('aria-label', NovaI18n.t('common.clear_date'));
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
        selectedTheme: NovaTheme.getTheme(),
        locale: NovaI18n.getLocale(),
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
                { dates: true }
            );
        }
    };

    const refreshLocale = () => {
        const ph = getPlaceholder();
        displayInput.placeholder = ph;
        displayInput.setAttribute('aria-label', inputEl.dataset.label || ph);
        clearBtn.setAttribute('aria-label', NovaI18n.t('common.clear_date'));
        displayInput.value = formatDateValueForDisplay(inputEl.value || '', { mode, enableTime });
        try {
            if (calendar.context?.isInit && !calendar.context?.isDestroyed) {
                calendar.set({ locale: NovaI18n.getLocale() });
            }
        } catch (_) {}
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
        refreshLocale,
        destroy: () => destroyDatePicker(inputEl),
    };

    datePickerInstances.set(inputEl, inst);
    activeCalendars.set(wrapper, { inputEl, calendar });
    ensureCalendarCleanupObserver();
    return inst;
}

/* =========================================================
   5. REPEATER DELETE BUTTON VISIBILITY (1 row = hidden, >1 = shown)
   ========================================================= */
export function syncRepeaterDeleteButtons(repeaterEl) {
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

export function initRepeaterObserver(repeaterEl) {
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

export function reloadDataTableAfterDelete(dtApi) {
    if (!dtApi) return;
    dtApi.ajax.reload(() => {
        const info = dtApi.page.info();
        if (info && info.page > 0 && info.recordsDisplay > 0) {
            const maxPage = Math.max(0, (info.pages || 1) - 1);
            if (info.page > maxPage || dtApi.rows({ page: 'current' }).count() === 0) {
                dtApi.page(maxPage).draw('page');
            }
        }
    }, false);
}

export function validateFormVisibly(form) {
    if (!form) return true;
    let firstInvalidTarget = null;

    form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));

    const controls = Array.from(form.querySelectorAll('input, select, textarea'));
    for (const field of controls) {
        if (field.disabled || field.type === 'hidden') continue;

        const isNovaSelect = field.tagName === 'SELECT' && field.hasAttribute('data-nova-select');
        const isNovaDate = field.tagName === 'INPUT' && field.hasAttribute('data-nova-datepicker');

        if (!isNovaSelect && !isNovaDate && field.offsetParent === null) continue;

        if (!field.checkValidity()) {
            field.classList.add('is-invalid');
            if (isNovaSelect) {
                const wrap = field.nextElementSibling;
                if (wrap?.classList?.contains('nova-select')) {
                    wrap.classList.add('is-invalid');
                    if (!firstInvalidTarget) firstInvalidTarget = wrap.querySelector('.nova-select__trigger') || wrap;
                }
            } else if (isNovaDate) {
                const wrap = field.nextElementSibling;
                const disp = wrap?.querySelector?.('.nova-datepicker__input');
                if (disp) {
                    disp.classList.add('is-invalid');
                    if (!firstInvalidTarget) firstInvalidTarget = disp;
                }
            } else if (!firstInvalidTarget) {
                firstInvalidTarget = field;
            }
        }
    }

    if (firstInvalidTarget) {
        firstInvalidTarget.scrollIntoView({ behavior: 'smooth', block: 'center' });
        setTimeout(() => {
            try { firstInvalidTarget.focus(); } catch (_) {}
        }, 120);
        if (typeof window.mandalaToast === 'function') {
            window.mandalaToast(NovaI18n.t('common.validation_failed'), 'error');
        }
        return false;
    }

    return true;
}

export function clearServerValidationErrors(form) {
    if (!form) return;
    form.querySelectorAll('[data-nova-server-error]').forEach((el) => el.remove());
    form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
}

export function applyServerValidationErrors(form, xhr) {
    if (!form) return;
    clearServerValidationErrors(form);
    const errors = xhr?.responseJSON?.errors;
    if (!errors || typeof errors !== 'object') return;

    let firstTarget = null;

    Object.entries(errors).forEach(([fieldName, messages]) => {
        const msg = Array.isArray(messages) ? messages[0] : String(messages || '');
        if (!msg) return;

        const escaped = typeof CSS !== 'undefined' && CSS.escape ? CSS.escape(fieldName) : fieldName;
        const field =
            form.querySelector(`[name="${escaped}"]`) ||
            form.querySelector(`[name="${escaped}[]"]`);
        if (!field) return;

        field.classList.add('is-invalid');
        let anchor = field;
        let focusTarget = field;

        if (field.tagName === 'SELECT' && field.hasAttribute('data-nova-select')) {
            const wrap = field.nextElementSibling;
            if (wrap?.classList?.contains('nova-select')) {
                wrap.classList.add('is-invalid');
                anchor = wrap;
                focusTarget = wrap.querySelector('.nova-select__trigger') || wrap;
            }
        } else if (field.tagName === 'INPUT' && field.hasAttribute('data-nova-datepicker')) {
            const wrap = field.nextElementSibling;
            const disp = wrap?.querySelector?.('.nova-datepicker__input');
            if (disp) {
                disp.classList.add('is-invalid');
                anchor = wrap;
                focusTarget = disp;
            }
        }

        const fb = document.createElement('div');
        fb.className = 'invalid-feedback d-block';
        fb.setAttribute('data-nova-server-error', fieldName);
        fb.textContent = msg;
        anchor.insertAdjacentElement('afterend', fb);

        const clearOnEdit = () => {
            field.classList.remove('is-invalid');
            if (anchor !== field) {
                anchor.classList.remove('is-invalid');
                anchor.querySelector?.('.nova-datepicker__input')?.classList.remove('is-invalid');
            }
            fb.remove();
        };
        field.addEventListener('input', clearOnEdit, { once: true });
        field.addEventListener('change', clearOnEdit, { once: true });

        if (!firstTarget) firstTarget = focusTarget;
    });

    if (firstTarget) {
        try {
            firstTarget.scrollIntoView({ behavior: 'smooth', block: 'center' });
            firstTarget.focus();
        } catch (_) {}
    }
}

export function closeModalSafely(modalOrSelector, guardApi = null) {
    const modalEl = typeof modalOrSelector === 'string'
        ? document.querySelector(modalOrSelector)
        : modalOrSelector;
    if (!modalEl) return;

    guardApi?.setSubmitting(false);
    guardApi?.resetDirty();
    modalEl.dataset.novaForceClose = 'true';

    const cleanupBackdrop = () => {
        if (!document.querySelector('.modal.show')) {
            document.querySelectorAll('.modal-backdrop').forEach((b) => b.remove());
            document.body.classList.remove('modal-open');
            document.body.style.removeProperty('overflow');
            document.body.style.removeProperty('padding-right');
        }
    };

    modalEl.addEventListener('hidden.bs.modal', cleanupBackdrop, { once: true });

    if (typeof bootstrap !== 'undefined') {
        const inst = bootstrap.Modal.getOrCreateInstance(modalEl);
        if (inst) {
            inst._isTransitioning = false;
            inst.hide();
        }
    } else {
        modalEl.classList.remove('show');
        modalEl.style.display = 'none';
    }

    setTimeout(() => {
        if (modalEl.classList.contains('show')) {
            modalEl.classList.remove('show');
            modalEl.removeAttribute('aria-modal');
            modalEl.setAttribute('aria-hidden', 'true');
            modalEl.style.display = 'none';
        }
        cleanupBackdrop();
    }, 380);
}

export function initMediaPositioner({
    stageEl,
    viewportEl = null,
    imgEl,
    livePreviewImgEl = null,
    posXInput = null,
    posYInput = null,
    zoomInput = null,
    zoomRangeEl = null,
    zoomReadoutEl = null,
    resetBtnEl = null,
    controlsEl = null,
    hintEl = null,
    onChange = null,
}) {
    if (!stageEl || !imgEl) return null;

    const frameEl = viewportEl || stageEl;
    const clamp = (val, min, max) => Math.min(max, Math.max(min, val));
    const parseNum = (val, fallback) => {
        const n = parseFloat(val);
        return Number.isFinite(n) ? n : fallback;
    };

    let state = {
        x: clamp(parseNum(posXInput?.value, 50), 0, 100),
        y: clamp(parseNum(posYInput?.value, 50), 0, 100),
        zoom: clamp(parseNum(zoomInput?.value, 1), 1, 3),
    };

    const hasImage = () => Boolean(imgEl.getAttribute('src')) && !imgEl.classList.contains('d-none');

    const getOverflowPixels = (zoom = state.zoom) => {
        const rect = frameEl.getBoundingClientRect();
        const W = Math.max(rect.width, 40);
        const H = Math.max(rect.height, 40);
        const natW = imgEl.naturalWidth || W;
        const natH = imgEl.naturalHeight || H;
        const imgRatio = natW / Math.max(1, natH);
        const boxRatio = W / H;

        let wc = W;
        let hc = H;
        if (imgRatio > boxRatio) {
            hc = H;
            wc = H * imgRatio;
        } else {
            wc = W;
            hc = W / Math.max(0.0001, imgRatio);
        }

        return {
            overflowX: Math.max(0, wc * zoom - W),
            overflowY: Math.max(0, hc * zoom - H),
            W,
            H,
        };
    };

    const applyTransformStyle = (targetImg) => {
        if (!targetImg) return;
        targetImg.style.objectPosition = `${state.x.toFixed(2)}% ${state.y.toFixed(2)}%`;
        targetImg.style.transform = `scale(${state.zoom.toFixed(2)})`;
        targetImg.style.transformOrigin = `${state.x.toFixed(2)}% ${state.y.toFixed(2)}%`;
    };

    const render = () => {
        const active = hasImage();
        stageEl.classList.toggle('is-draggable', active);
        if (controlsEl) controlsEl.classList.toggle('is-disabled', !active);
        if (hintEl) hintEl.classList.toggle('d-none', !active);
        if (zoomRangeEl) zoomRangeEl.disabled = !active;
        if (resetBtnEl) resetBtnEl.disabled = !active;

        applyTransformStyle(imgEl);
        applyTransformStyle(livePreviewImgEl);

        if (posXInput) posXInput.value = state.x.toFixed(2);
        if (posYInput) posYInput.value = state.y.toFixed(2);
        if (zoomInput) zoomInput.value = state.zoom.toFixed(2);
        if (zoomRangeEl && Math.abs(parseFloat(zoomRangeEl.value) - state.zoom) > 0.001) {
            zoomRangeEl.value = state.zoom.toFixed(2);
        }
        if (zoomReadoutEl) {
            zoomReadoutEl.textContent = `${state.zoom.toFixed(2).replace(/\.00$/, '.0')}x`;
        }
    };

    const setValues = ({ x = state.x, y = state.y, zoom = state.zoom }, { dirty = true } = {}) => {
        state = {
            x: clamp(Number(x), 0, 100),
            y: clamp(Number(y), 0, 100),
            zoom: clamp(Number(zoom), 1, 3),
        };
        render();
        if (dirty && typeof onChange === 'function') onChange({ ...state });
    };

    const panByPixels = (dxPx, dyPx, baseState = state) => {
        const { overflowX, overflowY } = getOverflowPixels(baseState.zoom);
        const nextX = overflowX > 0.5 ? baseState.x - (dxPx / overflowX) * 100 : baseState.x;
        const nextY = overflowY > 0.5 ? baseState.y - (dyPx / overflowY) * 100 : baseState.y;
        setValues({ x: nextX, y: nextY, zoom: baseState.zoom }, { dirty: true });
    };

    const activePointers = new Map();
    let dragAnchor = null;
    let pinchAnchor = null;

    const getPinchDistance = () => {
        const pts = Array.from(activePointers.values());
        if (pts.length < 2) return 0;
        return Math.hypot(pts[1].x - pts[0].x, pts[1].y - pts[0].y);
    };

    stageEl.addEventListener('pointerdown', (e) => {
        if (!hasImage() || (e.button !== undefined && e.button !== 0 && e.pointerType === 'mouse')) return;
        activePointers.set(e.pointerId, { x: e.clientX, y: e.clientY });
        try {
            stageEl.setPointerCapture(e.pointerId);
        } catch (_) {}

        if (activePointers.size === 1) {
            dragAnchor = { clientX: e.clientX, clientY: e.clientY, x: state.x, y: state.y, zoom: state.zoom };
            pinchAnchor = null;
            stageEl.classList.add('is-dragging');
        } else if (activePointers.size === 2) {
            dragAnchor = null;
            pinchAnchor = { dist: Math.max(10, getPinchDistance()), zoom: state.zoom };
        }
        e.preventDefault();
    });

    stageEl.addEventListener('pointermove', (e) => {
        if (!activePointers.has(e.pointerId)) return;
        activePointers.set(e.pointerId, { x: e.clientX, y: e.clientY });

        if (activePointers.size === 2 && pinchAnchor) {
            const dist = getPinchDistance();
            if (dist > 0) {
                setValues({ zoom: pinchAnchor.zoom * (dist / pinchAnchor.dist) }, { dirty: true });
            }
            return;
        }

        if (activePointers.size === 1 && dragAnchor) {
            const dxPx = e.clientX - dragAnchor.clientX;
            const dyPx = e.clientY - dragAnchor.clientY;
            panByPixels(dxPx, dyPx, dragAnchor);
        }
    });

    const endPointer = (e) => {
        if (!activePointers.has(e.pointerId)) return;
        activePointers.delete(e.pointerId);
        try {
            stageEl.releasePointerCapture(e.pointerId);
        } catch (_) {}

        if (activePointers.size === 1) {
            const [remaining] = activePointers.values();
            dragAnchor = { clientX: remaining.x, clientY: remaining.y, x: state.x, y: state.y, zoom: state.zoom };
            pinchAnchor = null;
        } else if (activePointers.size === 0) {
            dragAnchor = null;
            pinchAnchor = null;
            stageEl.classList.remove('is-dragging');
        }
    };

    stageEl.addEventListener('pointerup', endPointer);
    stageEl.addEventListener('pointercancel', endPointer);

    stageEl.addEventListener('wheel', (e) => {
        if (!hasImage()) return;
        e.preventDefault();
        if (e.ctrlKey || e.metaKey) {
            const zoomDelta = -e.deltaY * 0.0025;
            setValues({ zoom: state.zoom + zoomDelta }, { dirty: true });
            return;
        }
        if (e.shiftKey) {
            const deltaX = (Math.abs(e.deltaX) > Math.abs(e.deltaY) ? e.deltaX : e.deltaY) * 0.65;
            panByPixels(-deltaX, 0);
            return;
        }
        panByPixels(-e.deltaX * 0.65, -e.deltaY * 0.65);
    }, { passive: false });

    stageEl.addEventListener('keydown', (e) => {
        if (!hasImage()) return;
        const step = e.shiftKey ? 5 : 2;
        if (e.key === 'ArrowLeft') {
            e.preventDefault();
            setValues({ x: state.x - step }, { dirty: true });
        } else if (e.key === 'ArrowRight') {
            e.preventDefault();
            setValues({ x: state.x + step }, { dirty: true });
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            setValues({ y: state.y - step }, { dirty: true });
        } else if (e.key === 'ArrowDown') {
            e.preventDefault();
            setValues({ y: state.y + step }, { dirty: true });
        } else if (e.key === '+' || e.key === '=') {
            e.preventDefault();
            setValues({ zoom: state.zoom + 0.05 }, { dirty: true });
        } else if (e.key === '-' || e.key === '_') {
            e.preventDefault();
            setValues({ zoom: state.zoom - 0.05 }, { dirty: true });
        }
    });

    zoomRangeEl?.addEventListener('input', () => {
        setValues({ zoom: parseNum(zoomRangeEl.value, 1) }, { dirty: true });
    });

    resetBtnEl?.addEventListener('click', () => {
        setValues({ x: 50, y: 50, zoom: 1 }, { dirty: true });
    });

    imgEl.addEventListener('load', render);
    render();

    return {
        refresh: render,
        setState: (next, opts = { dirty: false }) => setValues(next || {}, opts),
        resetToCenter: ({ dirty = false } = {}) => setValues({ x: 50, y: 50, zoom: 1 }, { dirty }),
        getState: () => ({ ...state }),
    };
}

export function openMediaCropper({
    mode = 'circle',
    src,
    initialState = { x: 50, y: 50, zoom: 1 },
    aspectRatio = null,
    onApply = null,
    onCancel = null,
} = {}) {
    const modalEl = document.getElementById('novaMediaCropperModal');
    if (!modalEl || !src || typeof bootstrap === 'undefined') return;

    const titleEl = document.getElementById('novaCropperModalTitle');
    const stageEl = document.getElementById('novaCropperStage');
    const viewportEl = document.getElementById('novaCropperViewport');
    const imgEl = document.getElementById('novaCropperImg');
    const liveThumbEl = document.getElementById('novaCropperLiveThumb');
    const liveImgEl = document.getElementById('novaCropperLiveImg');
    const zoomRangeEl = document.getElementById('novaCropperZoomRange');
    const zoomReadoutEl = document.getElementById('novaCropperZoomReadout');
    const resetBtnEl = document.getElementById('novaCropperResetBtn');
    const saveBtnEl = document.getElementById('novaCropperSaveBtn');
    const cancelBtnEl = document.getElementById('novaCropperCancelBtn');

    if (!stageEl || !viewportEl || !imgEl) return;

    const isCircle = mode === 'circle';
    if (titleEl) {
        titleEl.textContent = NovaI18n.t(isCircle ? 'profile.cropper_title_photo' : 'profile.cropper_title_banner');
    }
    stageEl.setAttribute('aria-label', NovaI18n.t(isCircle ? 'profile.cropper_aria_photo' : 'profile.cropper_aria_banner'));

    viewportEl.classList.toggle('nova-cropper-viewport--circle', isCircle);
    viewportEl.classList.toggle('nova-cropper-viewport--banner', !isCircle);
    viewportEl.style.aspectRatio = !isCircle && aspectRatio ? String(aspectRatio) : '';

    if (liveThumbEl) {
        liveThumbEl.classList.toggle('nova-cropper-live-thumb--circle', isCircle);
        liveThumbEl.classList.toggle('nova-cropper-live-thumb--banner', !isCircle);
    }

    imgEl.src = src;
    if (liveImgEl) liveImgEl.src = src;

    if (!modalEl._novaCropperPositioner) {
        modalEl._novaCropperPositioner = initMediaPositioner({
            stageEl,
            viewportEl,
            imgEl,
            livePreviewImgEl: liveImgEl,
            zoomRangeEl,
            zoomReadoutEl,
            resetBtnEl,
        });
    }

    modalEl._novaCropperPositioner.setState({
        x: initialState?.x ?? 50,
        y: initialState?.y ?? 50,
        zoom: initialState?.zoom ?? 1,
    }, { dirty: false });

    let settled = false;
    modalEl._novaCropperHandlers = {
        apply: () => {
            if (settled) return;
            settled = true;
            const nextState = modalEl._novaCropperPositioner.getState();
            bootstrap.Modal.getOrCreateInstance(modalEl).hide();
            if (typeof onApply === 'function') onApply(nextState);
        },
        cancel: () => {
            if (settled) return;
            settled = true;
            if (typeof onCancel === 'function') onCancel();
        },
    };

    if (modalEl.dataset.novaCropperBound !== 'true') {
        modalEl.dataset.novaCropperBound = 'true';
        saveBtnEl?.addEventListener('click', () => modalEl._novaCropperHandlers?.apply());
        cancelBtnEl?.addEventListener('click', () => {
            bootstrap.Modal.getOrCreateInstance(modalEl).hide();
        });
        modalEl.addEventListener('shown.bs.modal', () => {
            modalEl._novaCropperPositioner?.refresh();
            stageEl.focus();
        });
        modalEl.addEventListener('hidden.bs.modal', () => {
            modalEl._novaCropperHandlers?.cancel();
        });
    }

    bootstrap.Modal.getOrCreateInstance(modalEl).show();
}

export function setFormSubmitLoading(form, loading) {
    if (!form) return;
    const submitBtns = form.querySelectorAll('button[type="submit"], input[type="submit"]');
    submitBtns.forEach((btn) => {
        btn.disabled = Boolean(loading);
        const label = btn.querySelector('.indicator-label');
        const progress = btn.querySelector('.indicator-progress');
        if (label && progress) {
            label.classList.toggle('d-none', Boolean(loading));
            progress.classList.toggle('d-none', !loading);
        }
    });
}

export function initDirtyFormGuard(formOrSelector, options = {}) {
    const form = typeof formOrSelector === 'string' ? document.querySelector(formOrSelector) : formOrSelector;
    if (!form) return null;

    if (form.dataset.novaDirtyBound === 'true' && form._novaDirtyApi) {
        return form._novaDirtyApi;
    }
    form.dataset.novaDirtyBound = 'true';

    // Use custom visible validation so hidden custom selects/datepickers never block submit silently
    if (options.confirmSave) {
        form.setAttribute('novalidate', 'novalidate');
    }

    let isDirty = false;
    let isSubmitting = false;
    let isConfirming = false;
    let bypassConfirm = false;

    const markDirty = () => {
        if (!isSubmitting) isDirty = true;
    };

    form.addEventListener('input', markDirty);
    form.addEventListener('change', markDirty);

    form.addEventListener('click', (e) => {
        if (e.target.closest('[data-repeater-create], [data-repeater-delete]')) {
            markDirty();
        }
    });

    const cancelTargets = options.cancelSelector
        ? document.querySelectorAll(options.cancelSelector)
        : form.querySelectorAll('[data-nova-cancel]');

    cancelTargets.forEach((el) => {
        el.addEventListener('click', async (e) => {
            if (!isDirty || isSubmitting) return;
            e.preventDefault();
            const href = el.getAttribute('href');
            const ok = await confirm({
                title: NovaI18n.t('common.leave_form_title'),
                description: NovaI18n.t('common.leave_form_desc'),
                confirmText: NovaI18n.t('common.leave_form_confirm'),
                cancelText: NovaI18n.t('common.cancel'),
                variant: 'warning',
            });
            if (ok) {
                isDirty = false;
                if (href && href !== '#') {
                    if (window.Turbo?.visit) {
                        window.Turbo.visit(href);
                    } else {
                        window.location.href = href;
                    }
                }
            }
        });
    });

    const api = {
        markDirty,
        resetDirty: () => {
            isDirty = false;
        },
        setSubmitting: (val) => {
            isSubmitting = Boolean(val);
            if (val) isDirty = false;
        },
        isDirty: () => isDirty,
        isSubmitting: () => isSubmitting,
    };
    form._novaDirtyApi = api;

    const modalEl = options.modalSelector ? document.querySelector(options.modalSelector) : form.closest('.modal');
    if (modalEl) {
        modalDirtyRegistry.set(modalEl, api);
        if (modalEl.dataset.novaDirtyModalBound !== 'true') {
            modalEl.dataset.novaDirtyModalBound = 'true';

            modalEl.addEventListener('hide.bs.modal', async (e) => {
                const activeApi = modalDirtyRegistry.get(modalEl);
                if (!activeApi) return;

                if (modalEl.dataset.novaForceClose === 'true') {
                    modalEl.dataset.novaForceClose = '';
                    activeApi.setSubmitting(false);
                    return;
                }
                if (activeApi.isSubmitting() || modalEl.dataset.novaCloseConfirming === 'true') {
                    e.preventDefault();
                    return;
                }
                if (!activeApi.isDirty()) {
                    return;
                }
                e.preventDefault();
                modalEl.dataset.novaCloseConfirming = 'true';
                let ok = false;
                try {
                    ok = await confirm({
                        title: NovaI18n.t('common.close_form_title'),
                        description: NovaI18n.t('common.close_form_desc'),
                        confirmText: NovaI18n.t('common.close_form_confirm'),
                        cancelText: NovaI18n.t('common.cancel'),
                        variant: 'warning',
                    });
                } finally {
                    modalEl.dataset.novaCloseConfirming = '';
                }
                if (ok) {
                    activeApi.resetDirty();
                    modalEl.dataset.novaForceClose = 'true';
                    bootstrap.Modal.getInstance(modalEl)?.hide();
                }
            });

            modalEl.addEventListener('shown.bs.modal', () => {
                const activeApi = modalDirtyRegistry.get(modalEl);
                activeApi?.setSubmitting(false);
                activeApi?.resetDirty();
            });
        }
    }

    if (options.confirmSave) {
        form.addEventListener('submit', async (e) => {
            if (bypassConfirm) return;
            e.preventDefault();
            if (isSubmitting || isConfirming) return;

            if (typeof options.beforeConfirm === 'function') {
                options.beforeConfirm(form);
            }

            if (!validateFormVisibly(form)) return;

            isConfirming = true;
            try {
                const resolvedTitle = options.saveTitleKey ? NovaI18n.t(options.saveTitleKey) : (options.saveTitle || NovaI18n.t('common.save_changes_title'));
                const resolvedDesc = options.saveDescriptionKey ? NovaI18n.t(options.saveDescriptionKey) : (options.saveDescription || NovaI18n.t('common.save_changes_desc'));
                const resolvedConfirm = options.saveConfirmTextKey ? NovaI18n.t(options.saveConfirmTextKey) : (options.saveConfirmText || NovaI18n.t('common.confirm_save'));

                await confirm({
                    title: resolvedTitle,
                    description: resolvedDesc,
                    confirmText: resolvedConfirm,
                    cancelText: NovaI18n.t('common.cancel'),
                    variant: options.saveVariant || 'primary',
                    onConfirm: async () => {
                        isSubmitting = true;
                        setFormSubmitLoading(form, true);

                        if (typeof options.onConfirmedSubmit === 'function') {
                            try {
                                const res = await options.onConfirmedSubmit(form, api);
                                isDirty = false;
                                return res;
                            } catch (err) {
                                isSubmitting = false;
                                throw err;
                            } finally {
                                setFormSubmitLoading(form, false);
                            }
                        }

                        isDirty = false;
                        if (typeof form.requestSubmit === 'function' && form.dataset.turbo !== 'false') {
                            bypassConfirm = true;
                            form.requestSubmit();
                            bypassConfirm = false;
                            return await new Promise((resolve) => {
                                let done = false;
                                const finishSubmit = () => {
                                    if (done) return;
                                    done = true;
                                    document.removeEventListener('turbo:before-render', finishSubmit);
                                    document.removeEventListener('turbo:load', finishSubmit);
                                    document.removeEventListener('turbo:fetch-request-error', finishSubmit);
                                    document.removeEventListener('turbo:submit-end', handleSubmitEnd);
                                    const dlg = document.getElementById('novaAlertDialog');
                                    if (dlg && typeof bootstrap !== 'undefined') {
                                        try { bootstrap.Modal.getInstance(dlg)?.hide(); } catch (_) {}
                                    }
                                    document.querySelectorAll('.modal-backdrop').forEach((b) => b.remove());
                                    document.body.classList.remove('modal-open');
                                    document.body.style.removeProperty('overflow');
                                    document.body.style.removeProperty('padding-right');
                                    isSubmitting = false;
                                    setFormSubmitLoading(form, false);
                                    resolve(true);
                                };
                                const handleSubmitEnd = (evt) => {
                                    if (evt.detail && evt.detail.success === false) {
                                        finishSubmit();
                                    }
                                };
                                document.addEventListener('turbo:before-render', finishSubmit, { once: true });
                                document.addEventListener('turbo:load', finishSubmit, { once: true });
                                document.addEventListener('turbo:fetch-request-error', finishSubmit, { once: true });
                                document.addEventListener('turbo:submit-end', handleSubmitEnd);
                                setTimeout(finishSubmit, 15000);
                            });
                        }

                        // Fallback full form submission
                        form.submit();
                        return await new Promise((resolve) => {
                            setTimeout(() => {
                                isSubmitting = false;
                                setFormSubmitLoading(form, false);
                                resolve(true);
                            }, 15000);
                        });
                    },
                });
            } finally {
                isConfirming = false;
            }
        });
    }

    return api;
}

let ckEditorScriptPromise = null;
export function loadCKEditor() {
    if (window.ClassicEditor) return Promise.resolve(window.ClassicEditor);
    if (ckEditorScriptPromise) return ckEditorScriptPromise;

    ckEditorScriptPromise = new Promise((resolve, reject) => {
        const existing = document.querySelector('script[data-nova-ckeditor]');
        if (existing) {
            existing.addEventListener('load', () => resolve(window.ClassicEditor), { once: true });
            existing.addEventListener('error', (err) => {
                ckEditorScriptPromise = null;
                reject(err);
            }, { once: true });
            return;
        }

        const script = document.createElement('script');
        script.src = 'https://cdn.ckeditor.com/ckeditor5/39.0.1/classic/ckeditor.js';
        script.async = true;
        script.dataset.novaCkeditor = 'true';
        script.onload = () => resolve(window.ClassicEditor);
        script.onerror = (err) => {
            ckEditorScriptPromise = null;
            reject(err);
        };
        document.head.appendChild(script);
    });

    return ckEditorScriptPromise;
}

export function registerCKEditor(editor) {
    if (editor) activeCKEditors.add(editor);
}

export async function destroyCKEditors() {
    const editors = Array.from(activeCKEditors);
    activeCKEditors.clear();
    for (const editor of editors) {
        try {
            editor.updateSourceElement?.();
            await editor.destroy?.();
        } catch (_) {}
    }
    document.querySelectorAll('.my-editor.ck-initialized').forEach((el) => {
        el.classList.remove('ck-initialized');
    });
}

