// Messages at the bottom right ("Saved.", "Discarded – Undo", "Added – View
// task"), fixed to the screen edge above everything (Includes/FrontdeskToasts,
// docs/toasts.md). They come from the server (FrontdeskToast): in data-toasts
// on #fdk-toasts after a page load, as HX-Trigger "fdk-toast" after an HTMX
// request; or from the page's own scripts via window.fdkToast().
//
// A new one comes in at the bottom and pushes the older ones up. A thin bar
// along its lower edge runs down the time it has left; it leaves after a few
// seconds (longer with a button), but not while the pointer or the focus is
// on it. Leaving, it fades out, then the gap closes so the others slide down.

const DURATION = 4000
const DURATION_ACTION = 8000
// Time a message still gets after the pointer or focus left it.
const MIN_AFTER_PAUSE = 1500
// Fade out (CSS: .fdk-toast transition), then close the gap.
const LEAVE_MS = 450

const EVENT = 'fdk-toast'

let container = null

function leave (item) {
    if (item.dataset.leaving) {
        return
    }
    item.dataset.leaving = '1'
    item.style.height = item.offsetHeight + 'px'
    item.classList.add('fdk-toast-leave')
    requestAnimationFrame(() => { item.style.height = '0px' })
    setTimeout(() => item.remove(), LEAVE_MS)
}

// The message's button: {label, post, values} sends a POST (undo);
// {label, url, panel, target} loads the panel into the target element if the
// page has one (target, else data-panel-target on the container), else goes
// to the url.
function actionButton (action, item) {
    const button = document.createElement(action.post ? 'button' : 'a')
    button.className = 'btn btn-xs btn-primary'
    button.textContent = action.label
    if (action.post) {
        button.type = 'button'
        button.addEventListener('click', () => {
            button.disabled = true
            window.htmx.ajax('POST', action.post, { values: action.values || {}, swap: 'none' })
                .finally(() => leave(item))
        })
        return button
    }
    button.href = action.url
    button.addEventListener('click', (event) => {
        const selector = action.target || container?.dataset.panelTarget
        const panel = action.panel && selector ? document.querySelector(selector) : null
        if (!panel || event.ctrlKey || event.metaKey || event.shiftKey) {
            return
        }
        event.preventDefault()
        window.htmx.ajax('GET', action.panel, { target: panel, swap: 'innerHTML' })
        leave(item)
    })
    return button
}

// Runs the time down on the bar and calls leave at the end; pause/resume
// stop and continue both. Without the Web Animations API a plain timer.
function countdown (bar, duration, done) {
    if (typeof bar.animate !== 'function') {
        let left = duration
        let started = Date.now()
        let timer = setTimeout(done, left)
        return {
            pause () { clearTimeout(timer); left -= Date.now() - started },
            resume () { started = Date.now(); timer = setTimeout(done, Math.max(left, MIN_AFTER_PAUSE)) },
            stop () { clearTimeout(timer) },
        }
    }
    const run = bar.animate(
        [{ transform: 'scaleX(1)' }, { transform: 'scaleX(0)' }],
        { duration, easing: 'linear', fill: 'forwards' }
    )
    run.finished.then(done, () => {})
    return {
        pause () { run.pause() },
        resume () {
            if (duration - run.currentTime < MIN_AFTER_PAUSE) {
                run.currentTime = Math.max(0, duration - MIN_AFTER_PAUSE)
            }
            run.play()
        },
        stop () { run.cancel() },
    }
}

/**
 * Shows a message; action is the optional button (see actionButton), type
 * 'error' or 'info' marks it (colour), anything else is the plain message.
 */
export function toast (text, action = null, type = null) {
    if (!container) {
        return
    }
    const item = document.createElement('div')
    item.className = 'fdk-toast fdk-toast-enter'
    if (type === 'error' || type === 'info') {
        item.classList.add('fdk-toast-' + type)
        if (type === 'error') {
            item.setAttribute('role', 'alert')
        }
    }
    const box = document.createElement('div')
    box.className = 'fdk-toast-box alert border border-base-300 bg-base-100 shadow-lg text-sm'
    const message = document.createElement('span')
    message.textContent = text
    box.append(message)
    if (action?.label) {
        box.append(actionButton(action, item))
    }
    const close = document.createElement('button')
    close.type = 'button'
    close.className = 'btn btn-ghost btn-xs btn-square'
    close.setAttribute('aria-label', container.dataset.labelClose || 'Close')
    close.textContent = '✕'
    box.append(close)
    const bar = document.createElement('div')
    bar.className = 'fdk-toast-progress'
    bar.setAttribute('aria-hidden', 'true')
    box.append(bar)
    item.append(box)
    container.append(item)
    requestAnimationFrame(() => requestAnimationFrame(() => item.classList.remove('fdk-toast-enter')))

    const timer = countdown(bar, action?.label ? DURATION_ACTION : DURATION, () => leave(item))
    close.addEventListener('click', () => {
        timer.stop()
        leave(item)
    })

    let paused = false
    const pause = () => {
        if (paused || item.dataset.leaving) {
            return
        }
        paused = true
        item.classList.add('fdk-toast-paused')
        timer.pause()
    }
    const resume = () => {
        if (!paused || item.dataset.leaving || item.matches(':hover, :focus-within')) {
            return
        }
        paused = false
        item.classList.remove('fdk-toast-paused')
        timer.resume()
    }
    item.addEventListener('pointerenter', pause)
    item.addEventListener('pointerleave', resume)
    item.addEventListener('focusin', pause)
    item.addEventListener('focusout', resume)
}

/**
 * Toasts in the shape the server sends: [{text, action?, type?}].
 */
function showAll (toasts) {
    (Array.isArray(toasts) ? toasts : []).forEach((t) => toast(t.text, t.action, t.type))
}

/**
 * Toasts a fetch() answer carries (HX-Trigger "fdk-toast", FrontdeskToast).
 */
export function toastsFromResponse (response) {
    try {
        showAll(JSON.parse(response.headers.get('HX-Trigger') || '{}')[EVENT]?.toasts)
    } catch (e) {
        // A plain list of event names: no toasts.
    }
}

/**
 * "Saved." in the page's language, for changes kept in the browser.
 */
export function toastSaved () {
    toast(container?.dataset.labelSaved || 'Saved.')
}

export function initToasts (element) {
    if (!element || container) {
        return
    }
    container = element
    try {
        showAll(JSON.parse(element.dataset.toasts || '[]'))
    } catch (e) {
        // Nothing to show.
    }
    document.body.addEventListener(EVENT, (event) => showAll(event.detail?.toasts))
}
