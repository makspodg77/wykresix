import { Controller } from '@hotwired/stimulus';
import { fetchJson } from '../json_fetch.js';

export default class extends Controller {
    static targets = ['error'];
    static values = { url: String, back: String, message: String };

    async save(event) {
        event.preventDefault();
        this.element.querySelectorAll('.field-error-text').forEach((p) => (p.textContent = ''));

        const observations = {};
        let valid = true;
        this.element.querySelectorAll('input[data-student]').forEach((input) => {

            if (input.validity.badInput || input.validity.rangeUnderflow || input.validity.rangeOverflow) {
                this.showError(input, this.messageValue);
                valid = false;
            }
            observations[input.dataset.student] = input.value === '' ? null : Number(input.value);
        });
        if (!valid) return;

        const response = await fetchJson(this.urlValue, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ observations }),
        }, this.element);
        if (!response) return;

        if (response.ok) {
            window.location.href = this.backValue;
            return;
        }

        const data = await response.json().catch(() => ({}));
        if (!data.errors) {
            this.errorTarget.textContent = 'Nie udało się zapisać wyników. Odśwież stronę i spróbuj ponownie.';
            return;
        }

        Object.entries(data.errors).forEach(([id, code]) => {
            const input = this.element.querySelector(`input[data-student="${id}"]`);
            this.showError(input, code === 'out_of_range' ? this.messageValue : 'Ten uczeń nie jest przypisany.');
        });
    }

    showError(input, text) {
        input.parentElement.querySelector('.field-error-text').textContent = text;
    }
}
