import { Controller } from '@hotwired/stimulus';
import { fetchJson } from '../json_fetch.js';

export default class extends Controller {
    static targets = ['message', 'table', 'rows'];
    static values = { url: String };

    async connect() {
        const response = await fetchJson(this.urlValue);
        if (!response) return;
        if (!response.ok) {
            this.messageTarget.textContent = 'Nie udało się pobrać wyników. Odśwież stronę.';
            return;
        }

        const { observations } = await response.json();
        if (observations.length === 0) {
            this.messageTarget.textContent = 'Do tej diagnozy nie przypisano jeszcze uczniów.';
            return;
        }

        observations.sort((a, b) => a.student.lastName.localeCompare(b.student.lastName, 'pl'));
        this.rowsTarget.replaceChildren(...observations.map((observation) => this.row(observation)));
        this.messageTarget.hidden = true;
        this.tableTarget.hidden = false;
    }

    row({ student, grade, percent, updatedAt }) {
        const cells = {
            'Uczeń': `${student.firstName} ${student.lastName}`,
            'Ocena': grade ?? 'brak wyniku',
            'Wynik w %': percent === null ? 'brak wyniku' : `${Math.round(percent)}%`,
            'Data zmiany': new Date(updatedAt).toLocaleDateString('pl-PL', { day: '2-digit', month: '2-digit', year: 'numeric' }),
        };

        const row = document.createElement('tr');
        Object.entries(cells).forEach(([label, value]) => {
            const cell = document.createElement('td');
            cell.dataset.label = label;
            cell.textContent = value;
            row.append(cell);
        });

        return row;
    }
}
