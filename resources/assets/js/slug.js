/**
 * Slug auto-generation for admin forms.
 *
 * Mark the title/name input with `data-slug-source` and the slug input with
 * `data-slug-target`. Both are paired within the closest `[data-locale-panel]`,
 * or the closest form when the form has no language panels.
 *
 * A slug that already has a value is left alone; clearing it turns the
 * auto-generation back on.
 */
export function slugify(value, maxLength = Infinity) {
    return String(value || '')
        .normalize('NFD')
        .replace(/\p{Diacritic}/gu, '')
        .toLowerCase()
        .replace(/đ/g, 'd')
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+/, '')
        .slice(0, maxLength)
        .replace(/-+$/, '');
}

const SCOPE = '[data-locale-panel], form';

function fill(source, target) {
    const limit = target.maxLength > 0 ? target.maxLength : Infinity;

    target.value = slugify(source.value, limit);
}

function handleInput(event) {
    const field = event.target;

    if (field.matches?.('[data-slug-target]')) {
        field.dataset.slugAuto = field.value.trim() === '' ? '1' : '0';

        return;
    }

    if (!field.matches?.('[data-slug-source]')) {
        return;
    }

    const target = field.closest(SCOPE)?.querySelector('[data-slug-target]');

    if (!target) {
        return;
    }

    // Decided once, before the first auto-fill overwrites the value.
    target.dataset.slugAuto ??= target.value.trim() === '' ? '1' : '0';

    if (target.dataset.slugAuto === '1') {
        fill(field, target);
    }
}

function handleSubmit(event) {
    event.target.querySelectorAll('[data-slug-source]').forEach((source) => {
        const target = source.closest(SCOPE)?.querySelector('[data-slug-target]');

        if (target && target.value.trim() === '') {
            fill(source, target);
        }
    });
}

export function registerSlugFields(root = document) {
    // Capture phase: missing slugs are filled before the form's own submit
    // handlers read or disable the fields.
    root.addEventListener('input', handleInput, true);
    root.addEventListener('submit', handleSubmit, true);
}
