/**
 * Enhances every confirmed password field (ConfirmedPasswordField: inputs named
 * Foo[_Password] and Foo[_ConfirmPassword]), e.g. on the change-password page,
 * the profile and the user management:
 * - an eye button shows and hides the password,
 * - the confirmation input is hidden and follows the password input (the
 *   password can be seen instead of typed twice; without JavaScript both stay),
 * - "Generate a secure password" writes a random password that passes the
 *   framework's EntropyPasswordValidator into the input, visible, and offers to copy it.
 */

// No look-alikes (0/O, 1/l/I) so the password can be read and typed.
const LOWER = 'abcdefghijkmnopqrstuvwxyz';
const UPPER = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
const DIGITS = '23456789';
const ALPHABET = LOWER + UPPER + DIGITS;

const TEXTS = {
    de: {
        generate: 'Sicheres Passwort erzeugen',
        show: 'Passwort anzeigen',
        hide: 'Passwort verbergen',
        copy: 'Kopieren',
        copied: 'Kopiert',
        hint: 'Bitte im Passwort-Manager speichern oder notieren – es wird nach dem Speichern nicht mehr angezeigt.',
    },
    en: {
        generate: 'Generate a secure password',
        show: 'Show password',
        hide: 'Hide password',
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

// Lucide "eye" and "eye-off"
const SVG = (paths) => `<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${paths}</svg>`;
const EYE = SVG('<path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/>');
const EYE_OFF = SVG('<path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/><path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/><path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/><path d="m2 2 20 20"/>');

function confirmInputFor(input) {
    const name = input.name.replace(/\[_Password\]$/, '[_ConfirmPassword]');
    return input.form?.querySelector(`input[name="${CSS.escape(name)}"]`) || null;
}

function addToggle(input, t) {
    const wrap = document.createElement('div');
    wrap.className = 'fdk-password-input';
    // Inline: the app's CSS build may not contain these utilities
    wrap.style.position = 'relative';
    input.parentNode.insertBefore(wrap, input);
    wrap.appendChild(input);
    input.style.paddingRight = '2.75rem';

    const toggle = document.createElement('button');
    toggle.type = 'button';
    toggle.className = 'fdk-password-toggle';
    Object.assign(toggle.style, {
        position: 'absolute', top: '0', bottom: '0', right: '0', display: 'flex', alignItems: 'center',
        padding: '0 0.75rem', cursor: 'pointer', background: 'none', border: '0', opacity: '0.6',
    });
    toggle.addEventListener('mouseenter', () => { toggle.style.opacity = '1'; });
    toggle.addEventListener('mouseleave', () => { toggle.style.opacity = '0.6'; });
    wrap.appendChild(toggle);

    const setVisible = (visible) => {
        input.type = visible ? 'text' : 'password';
        toggle.innerHTML = visible ? EYE_OFF : EYE;
        toggle.setAttribute('aria-label', visible ? t.hide : t.show);
        toggle.title = visible ? t.hide : t.show;
        toggle.setAttribute('aria-pressed', visible ? 'true' : 'false');
    };
    setVisible(false);
    toggle.addEventListener('click', () => {
        setVisible(input.type === 'password');
        input.focus();
    });
    return setVisible;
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

    const setVisible = addToggle(input, t);

    // One input: the confirmation follows it and is hidden.
    const sync = () => {
        confirm.value = input.value;
    };
    input.addEventListener('input', sync);
    input.addEventListener('change', sync);
    input.form?.addEventListener('submit', sync);
    sync();
    const confirmHolder = confirm.closest('[id$="_Holder"], .form-group, .field') || confirm;
    confirmHolder.hidden = true;

    const box = document.createElement('div');
    box.className = 'fdk-password-generator mb-4';
    box.innerHTML = `
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" class="btn btn-sm btn-outline fdk-password-generate"></button>
            <button type="button" class="btn btn-sm btn-outline fdk-password-copy" hidden></button>
        </div>
        <p class="text-xs text-base-content/60 mt-1 fdk-password-hint" hidden></p>`;
    const generate = box.querySelector('.fdk-password-generate');
    const copy = box.querySelector('.fdk-password-copy');
    const hint = box.querySelector('.fdk-password-hint');
    generate.textContent = t.generate;
    copy.textContent = t.copy;
    hint.textContent = t.hint;

    generate.addEventListener('click', () => {
        input.value = generatePassword();
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.dispatchEvent(new Event('change', { bubbles: true }));
        setVisible(true);
        copy.textContent = t.copy;
        copy.hidden = false;
        hint.hidden = false;
        input.select();
    });

    copy.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(input.value);
        } catch {
            // Clipboard API unavailable (e.g. no HTTPS): select for manual copying.
            input.select();
            document.execCommand('copy');
        }
        copy.textContent = t.copied;
    });

    // Below the hidden confirmation (after the strength meter, if there is one).
    confirmHolder.insertAdjacentElement('afterend', box);
}

export function initPasswordGenerators(root = document) {
    root.querySelectorAll('input[type="password"][name$="[_Password]"]').forEach(enhance);
}
