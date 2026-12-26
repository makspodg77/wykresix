import { Controller } from '@hotwired/stimulus';

const COMMON_WEAK_BASES = new Set([
    'haslo',
    'hasło',
    'password',
    'passwd',
    'qwerty',
    'qwertz',
    'azerty',
    'admin',
    'administrator',
    'root',
    'user',
    'login',
    'test',
    'welcome',
    'letmein',
    'wykresix',
    'szkola',
    'szkoła',
    'uczen',
    'uczeń',
    'nauczyciel',
    'polska',
    'abcdef',
    'abcdefg',
    'abcdefgh',
]);

export default class extends Controller {
    static targets = ['input', 'bar', 'length', 'classes', 'variety', 'common'];

    connect() {
        this.update();
    }

    update() {
        const value = this.inputTarget.value;
        const lengthOk = value.length >= 8;
        const classesOk = /\p{Ll}/u.test(value) && /\p{Lu}/u.test(value) && /[\d\P{L}]/u.test(value);
        const uniqueCount = new Set(Array.from(value)).size;
        const varietyOk = value.length > 0 && uniqueCount >= 4 && !/(.)\1{3,}/u.test(value);
        const base = value.toLowerCase().replace(/^[0-9!@#$%^&*()\-_=+[\]{};:'",.<>/?\\|`~ ]+|[0-9!@#$%^&*()\-_=+[\]{};:'",.<>/?\\|`~ ]+$/g, '');
        const commonOk = value.length > 0 && !COMMON_WEAK_BASES.has(base);

        this.toggleRule(this.lengthTarget, lengthOk);
        this.toggleRule(this.classesTarget, classesOk);
        this.toggleRule(this.varietyTarget, varietyOk);
        this.toggleRule(this.commonTarget, commonOk);

        const score = [lengthOk, classesOk, varietyOk, commonOk].filter(Boolean).length;
        this.barTarget.dataset.score = value.length === 0 ? '0' : String(score);
    }

    toggleRule(element, isMet) {
        element.classList.toggle('is-met', isMet);
    }
}
