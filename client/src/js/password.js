/**
 * "Generate a secure password" for every confirmed password field
 * (ConfirmedPasswordField: inputs named Foo[_Password] and Foo[_ConfirmPassword]),
 * e.g. on the change-password page of an invitation, the profile and the user
 * management. Fills both inputs with a random password that passes the
 * framework's EntropyPasswordValidator, shows it and offers to copy it.
 */

// No look-alikes (0/O, 1/l/I) so the password can be read and typed.
const LOWER = 'abcdefghijkmnopqrstuvwxyz';
const UPPER = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
const DIGITS = '23456789';
const ALPHABET = LOWER + UPPER + DIGITS;

const TEXTS = {
    de: {
        generate: 'Sicheres Passwort erzeugen',
        copy: 'Kopieren',
        copied: 'Kopiert',
        hint: 'Bitte im Passwort-Manager speichern oder notieren – es wird nach dem Speichern nicht mehr angezeigt.',
    },
    en: {
        generate: 'Generate a secure password',
        copy: 'Copy',
        copied: 'Copied',
        hint: 'Please save it in your password manager or write it down – it is not shown again after saving.',
    },
};

function texts() {
    const lang = (document.documentElement.lang || 'en').slice(0, 2).toLowerCase();
    return TEXTS[lang] || TEXTS.en;
}

function randomChar(chars) {
    // Rejection sampling: no modulo bias.
    const limit = 256 - (256 % chars.length);
    const buf = new Uint8Array(1);
    do {
        crypto.getRandomValues(buf);
    } while (buf[0] >= limit);
    return chars[buf[0] % chars.length];
}

/**
 * Four groups of five characters, e.g. "Xk7qM-z2pRt-9wHb4-nAe3s":
 * about 115 bits, with lower and upper case letters and digits.
 */
export function generatePassword() {
    for (;;) {
        const groups = [];
        for (let g = 0; g < 4; g++) {
            let group = '';
            for (let i = 0; i < 5; i++) {
                group += randomChar(ALPHABET);
            }
            groups.push(group);
        }
        const password = groups.join('-');
        if (/[a-z]/.test(password) && /[A-Z]/.test(password) && /[0-9]/.test(password)) {
            return password;
        }
    }
}

function confirmInputFor(input) {
    const name = input.name.replace(/\[_Password\]$/, '[_ConfirmPassword]');
    return input.form?.querySelector(`input[name="${CSS.escape(name)}"]`) || null;
}

function enhance(input) {
    if (input.dataset.fdkPasswordGenerator) {
        return;
    }
    const confirm = confirmInputFor(input);
    if (!confirm) {
        return;
    }
    input.dataset.fdkPasswordGenerator = '1';
    input.setAttribute('autocomplete', 'new-password');
    confirm.setAttribute('autocomplete', 'new-password');
    const t = texts();

    const box = document.createElement('div');
    box.className = 'fdk-password-generator mb-4';
    box.innerHTML = `
        <button type="button" class="btn btn-sm btn-outline fdk-password-generate"></button>
        <div class="fdk-password-result mt-2" hidden>
            <div class="join w-full">
                <input type="text" readonly class="input input-sm join-item w-full font-mono fdk-password-value">
                <button type="button" class="btn btn-sm join-item fdk-password-copy"></button>
            </div>
            <p class="text-xs text-base-content/60 mt-1 fdk-password-hint"></p>
        </div>`;
    box.querySelector('.fdk-password-generate').textContent = t.generate;
    box.querySelector('.fdk-password-copy').textContent = t.copy;
    box.querySelector('.fdk-password-hint').textContent = t.hint;

    const value = box.querySelector('.fdk-password-value');
    const copy = box.querySelector('.fdk-password-copy');

    box.querySelector('.fdk-password-generate').addEventListener('click', () => {
        const password = generatePassword();
        for (const field of [input, confirm]) {
            field.value = password;
            field.dispatchEvent(new Event('input', { bubbles: true }));
            field.dispatchEvent(new Event('change', { bubbles: true }));
        }
        value.value = password;
        copy.textContent = t.copy;
        box.querySelector('.fdk-password-result').hidden = false;
        value.select();
    });

    copy.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(value.value);
        } catch {
            // Clipboard API unavailable (e.g. no HTTPS): select for manual copying.
            value.select();
            document.execCommand('copy');
        }
        copy.textContent = t.copied;
    });

    // Below the confirmation input (its holder when there is one).
    const anchor = confirm.closest('.form-group, .field, [id$="_Holder"]') || confirm;
    anchor.insertAdjacentElement('afterend', box);
}

export function initPasswordGenerators(root = document) {
    root.querySelectorAll('input[type="password"][name$="[_Password]"]').forEach(enhance);
}
