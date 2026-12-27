import { Controller } from '@hotwired/stimulus';
import { generateCsrfToken } from './csrf_protection_controller.js';

export default class extends Controller {
    static values = { url: String, method: String, back: String };


    async save(event) {
        event.preventDefault();
        const form = this.element;
        form.querySelectorAll('[data-error]').forEach((p) => (p.textContent = ''));
        generateCsrfToken(form);

        const fields = form.elements;
        const response = await fetch(this.urlValue, {
            method: this.methodValue,
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-Token': fields._csrf_token.value,
            },
            body: JSON.stringify({
                name: fields.name.value,
                subject: fields.subject.value,
                testDate: fields.testDate.value,
                maxScore: fields.maxScore.value === '' ? null : Number(fields.maxScore.value),
            }),
        });

        if (response.ok) {
            window.location.href = this.backValue;
            return;
        }


        const data = await response.json().catch(() => ({}));
        const violations = data.violations ?? [{ propertyPath: 'form', title: 'Nie udało się zapisać. Odśwież stronę i spróbuj ponownie.' }];
        violations.forEach(({ propertyPath, title }) => {
            const field = propertyPath.split('[')[0];
            const target = form.querySelector(`[data-error="${field}"]`) ?? form.querySelector('[data-error="form"]');
            target.textContent = title;
        });
    }
}
