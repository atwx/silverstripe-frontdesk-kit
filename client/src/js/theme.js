// Light or dark theme: follows the system unless the person picked one
// (docs/theme.md). Includes/FrontdeskThemeScript applies the stored choice
// before the first paint; this wires up the buttons of
// Includes/FrontdeskThemeToggle (any [data-theme-choice]) and follows system
// changes live.

import { toastSaved } from './toasts.js'

const KEY = 'fdk-theme'
const media = window.matchMedia('(prefers-color-scheme: dark)')

function stored () {
    try {
        return localStorage.getItem(KEY) || 'system'
    } catch (e) {
        return 'system'
    }
}

function apply (choice) {
    const dark = choice === 'dark' || (choice === 'system' && media.matches)
    document.documentElement.setAttribute('data-theme', dark ? 'dark' : 'light')
    document.querySelectorAll('[data-theme-choice]').forEach((button) => {
        const active = button.dataset.themeChoice === choice
        button.classList.toggle('btn-primary', active)
        button.setAttribute('aria-pressed', active ? 'true' : 'false')
    })
}

/**
 * Sets the theme: 'system', 'light' or 'dark'.
 */
export function setTheme (choice) {
    try {
        localStorage.setItem(KEY, choice)
    } catch (e) {
        // Private mode: the choice holds until the page is left.
    }
    apply(choice)
}

export function initTheme () {
    apply(stored())
    media.addEventListener('change', () => apply(stored()))
    document.addEventListener('htmx:afterSwap', () => apply(stored()))
    // Delegated: buttons that come with htmx later work too.
    document.addEventListener('click', (event) => {
        const button = event.target instanceof Element ? event.target.closest('[data-theme-choice]') : null
        if (!button) {
            return
        }
        setTheme(button.dataset.themeChoice)
        toastSaved()
    })
}
