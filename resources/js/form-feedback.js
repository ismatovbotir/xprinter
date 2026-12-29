/*
 * Public request forms (Livewire, wrapped in [data-form-feedback]): after sending, show the person the answer.
 * An error: its field gets the focus. Sent: the confirmation takes the place of the form and is read aloud.
 */
function show(root) {
    const calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const scroll = (el, block) => el.scrollIntoView({ block, behavior: calm ? 'auto' : 'smooth' });

    root.querySelectorAll('[aria-invalid]').forEach((el) => el.removeAttribute('aria-invalid'));

    const done = root.querySelector('.lead-done');
    if (done) {
        done.tabIndex = -1;
        done.focus({ preventScroll: true });
        scroll(done, 'center');
        return;
    }

    let first = null;
    root.querySelectorAll('.lead-error').forEach((error, i) => {
        // The field right before the message: a model and its "other model" text share one block.
        const box = error.closest('.lead-field, fieldset');
        const field = [...(box?.querySelectorAll('input, select, textarea') ?? [])]
            .filter((el) => el.compareDocumentPosition(error) & Node.DOCUMENT_POSITION_FOLLOWING).pop();
        if (!field) return;
        error.id ||= `${root.getAttribute('wire:id')}-error-${i}`;
        field.setAttribute('aria-invalid', 'true');
        field.setAttribute('aria-describedby', error.id);
        first ??= field;
    });
    if (first) {
        first.focus({ preventScroll: true });
        scroll(first, 'center');
    }
}

document.addEventListener('livewire:init', () => {
    window.Livewire.interceptMessage(({ message, onSuccess }) => {
        const root = message.component.el;
        if (!root.matches('[data-form-feedback]')) return;
        const sent = [...message.actions].some((action) => (action.name ?? action.method) === 'submit');
        if (sent) onSuccess(({ onMorphed }) => onMorphed(() => requestAnimationFrame(() => show(root))));
    });
});
