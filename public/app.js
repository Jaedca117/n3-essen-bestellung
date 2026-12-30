(() => {
    const printButton = document.querySelector('[data-print]');
    if (printButton) {
        printButton.hidden = false;
        printButton.addEventListener('click', () => window.print());
    }

    for (const role of document.querySelectorAll('select[name="role"]')) {
        const weekdays = role.form.querySelector('fieldset');
        const update = () => { weekdays.hidden = role.value === 'admin'; };
        update();
        role.addEventListener('change', update);
    }

    document.addEventListener('change', event => {
        if (event.target.matches('.paid input[name="is_paid"]')) event.target.form.requestSubmit();
    });

    document.addEventListener('invalid', event => {
        const panel = event.target.closest('details');
        if (panel) panel.open = true;
    }, true);

    document.addEventListener('submit', event => {
        const form = event.target;
        if (form.hasAttribute('aria-busy')) {
            event.preventDefault();
            return;
        }
        let question = form.dataset.confirm;
        if (form.hasAttribute('data-paypal')) {
            const removed = [];
            for (const row of form.querySelectorAll('details')) {
                const [id, name, url] = row.querySelectorAll('input');
                const missing = !name.value.trim() ? name : !url.value.trim() ? url : null;
                if (!missing) continue;
                if (id.value) removed.push(name.defaultValue);
                else if (name.value.trim() || url.value.trim()) {
                    row.open = true;
                    missing.setCustomValidity('Ergänze Name und Link oder leere beide Felder.');
                    missing.reportValidity();
                    row.addEventListener('input', () => missing.setCustomValidity(''), {once:true});
                    event.preventDefault();
                    return;
                }
            }
            if (removed.length) question = 'PayPal-Link entfernen und für zugeordnete Tage deaktivieren? ' + removed.join(', ');
        }
        if (question && !window.confirm(question)) {
            event.preventDefault();
            return;
        }
        // Keep the submitter's name and value in the POST (star rating).
        form.setAttribute('aria-busy', 'true');
        form.querySelectorAll('button').forEach(button => button.setAttribute('aria-disabled', 'true'));
    });
    window.addEventListener('pageshow', () => {
        document.querySelectorAll('form[aria-busy]').forEach(form => {
            form.removeAttribute('aria-busy');
            form.querySelectorAll('[aria-disabled]').forEach(button => button.removeAttribute('aria-disabled'));
        });
    });

    // A live region must exist before its content changes, including after a redirect.
    const feedback = document.querySelector('[data-feedback]');
    if (feedback) {
        const status = document.querySelector('[role="status"]');
        feedback.setAttribute('aria-hidden', 'true');
        window.addEventListener('load', () => {
            window.setTimeout(() => { status.textContent = feedback.textContent; }, 150);
        });
    }

    const invalid = document.querySelector('[aria-invalid="true"], [role="alert"][tabindex]');
    if (!invalid) {
        const result = document.querySelector('[data-result]');
        if (result && result.getBoundingClientRect().top >= window.innerHeight) result.focus();
    } else {
        const target = invalid.matches('fieldset') ? invalid.querySelector('input') : invalid;
        target?.focus();
    }
})();
