function displayDate(value) {
    return value.replace(/^(\d{4})-(\d{2})-(\d{2})T(\d{2}:\d{2}).*$/, '$3.$2.$1 $4');
}

function formatDigits(value) {
    const digits = value.replace(/\D/g, '').slice(0, 12);
    return digits.replace(/^(\d{2})(?=\d)/, '$1.')
        .replace(/^(.{5})(?=\d)/, '$1.')
        .replace(/^(.{10})(?=\d)/, '$1 ')
        .replace(/^(.{13})(?=\d)/, '$1:');
}

function setupDateField(source) {
    const wrapper = document.createElement('span');
    wrapper.className = 'date-field';
    const text = document.createElement('input');
    text.type = 'text';
    text.inputMode = 'numeric';
    text.placeholder = 'ДД.ММ.ГГГГ ЧЧ:ММ';
    text.required = source.required;
    text.autocomplete = 'off';
    text.defaultValue = displayDate(source.value);

    const calendar = document.createElement('input');
    calendar.type = 'date';
    calendar.min = source.min.slice(0, 10);
    calendar.setAttribute('aria-label', 'Выбрать дату в календаре');
    calendar.defaultValue = source.value.slice(0, 10);

    // Keep the original ISO value and native date validation, independent of the browser locale.
    const validator = source.cloneNode();
    source.type = 'hidden';
    source.before(wrapper);
    wrapper.append(text, calendar);

    function sync() {
        const match = /^(\d{2})\.(\d{2})\.(\d{4}) (\d{2}:\d{2})$/.exec(text.value);
        validator.value = match ? match[3] + '-' + match[2] + '-' + match[1] + 'T' + match[4] : '';
        source.value = validator.value;
        calendar.value = source.value.slice(0, 10);
        let message = '';
        if (text.value && !source.value) message = 'Введите дату и время в формате ДД.ММ.ГГГГ ЧЧ:ММ, от 00:00 до 23:59.';
        if (validator.validity.rangeUnderflow) message = 'Укажите дату и время не раньше ' + displayDate(validator.min);
        text.setCustomValidity(message);
    }

    text.addEventListener('input', () => {
        const position = text.selectionStart;
        const prefix = formatDigits(text.value.slice(0, position));
        text.value = formatDigits(text.value);
        text.setSelectionRange(prefix.length, prefix.length);
        sync();
    });
    calendar.addEventListener('change', () => {
        text.value = calendar.value ? displayDate(calendar.value + 'T' + (text.value.slice(11) || '00:00')) : '';
        sync();
        text.focus();
        text.setSelectionRange(11, 16);
    });
    sync();
}

function setupAdminDates() {
    document.querySelectorAll('#event-admin-form input[type="datetime-local"]').forEach(setupDateField);
}

setupAdminDates();
document.addEventListener('livewire:navigated', setupAdminDates);
