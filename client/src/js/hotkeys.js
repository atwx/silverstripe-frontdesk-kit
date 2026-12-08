// Keyboard shortcuts (docs/hotkeys.md): single keys ("n", "?"), sequences
// ("g p") and combinations ("mod+k", mod = Cmd on a Mac, else Ctrl).
//
// Two ways to bind a key:
// - Declaratively: data-fdk-hotkey="n" on a button or link clicks it, on a
//   field focuses it. The DOM is read when the key is pressed, so nothing needs
//   initialising after an htmx swap, and an element that is not rendered (no
//   permission) has no key.
// - From a script: window.fdkHotkeys.register({ keys, label, handler, … }).
//
// Keys never fire while one is typing (text fields, contenteditable, IME
// composition), on a held-down key, when the person switched them off
// (Includes/FrontdeskHotkeysToggle, kept in this browser) or the page did
// (data-fdk-hotkeys="off" on <html> or <body>). A handler of the page that
// called preventDefault() wins.
//
// Scopes: a container with data-fdk-hotkey-scope="panel" makes its keys win
// over global ones while it is visible (a drawer, a panel). An open modal
// dialog is a layer of its own: only the keys inside it (or registered for its
// scope name) work then.
//
// "?" lists the keys that work right now (Includes/FrontdeskHotkeys).

const SEQUENCE_MS = 1000

const IS_MAC = /Mac|iPhone|iPad|iPod/.test(navigator.userAgentData?.platform || navigator.platform || '')

const ALIASES = {
    esc: 'escape',
    return: 'enter',
    up: 'arrowup',
    down: 'arrowdown',
    left: 'arrowleft',
    right: 'arrowright',
    del: 'delete',
    space: ' ',
    plus: '+',
    comma: ',',
}

const MODIFIER_KEYS = new Set(['Shift', 'Control', 'Alt', 'Meta', 'AltGraph', 'CapsLock', 'Fn', 'OS'])

const TEXT_INPUT_EXCLUDED = new Set(['checkbox', 'radio', 'button', 'submit', 'reset', 'range', 'color', 'file', 'image'])

const registry = new Set()

let buffer = []
let bufferTimer = null

// ─── Parsing and matching ───────────────────────────────────────────────────

// One step of a binding ("g", "mod+k", "shift+enter") → canonical string such
// as "g", "ctrl+k", "shift+enter". A printable character carries no "shift"
// (it is already in the character: "?" is Shift+ß on a German keyboard);
// "shift+a" becomes "A".
function parseChord (text) {
    const parts = text.split('+')
    let key = parts.pop()
    if (key === '' && parts.length && parts[parts.length - 1] === '') {
        // "ctrl++"
        parts.pop()
        key = '+'
    }
    const mods = new Set(parts.map((part) => part.trim().toLowerCase()))
    if (mods.has('mod')) {
        mods.delete('mod')
        mods.add(IS_MAC ? 'meta' : 'ctrl')
    }
    if (mods.has('cmd')) {
        mods.delete('cmd')
        mods.add('meta')
    }
    if (mods.has('option')) {
        mods.delete('option')
        mods.add('alt')
    }
    if (key.length > 1) {
        key = key.toLowerCase()
        key = ALIASES[key] ?? key
    }
    if (key.length === 1 && mods.has('shift')) {
        mods.delete('shift')
        key = key.toUpperCase()
    }
    return chordString(mods, key)
}

function chordString (mods, key) {
    return ['ctrl', 'alt', 'meta', 'shift'].filter((mod) => mods.has(mod)).concat(key).join('+')
}

// "g p, mod+k" → [['g', 'p'], ['ctrl+k']] (alternatives, each a sequence).
function parseKeys (keys) {
    const list = Array.isArray(keys) ? keys : String(keys).split(',')
    return list
        .map((alternative) => alternative.trim())
        .filter(Boolean)
        .map((alternative) => alternative.split(/\s+/).map(parseChord))
}

// The pressed key as a canonical chord, or null for a lone modifier key.
function eventChord (event) {
    if (MODIFIER_KEYS.has(event.key)) {
        return null
    }
    const mods = new Set()
    // AltGr arrives as Ctrl+Alt on Windows; it only picks a character.
    const altGraph = event.getModifierState?.('AltGraph')
    if (event.ctrlKey && !altGraph) mods.add('ctrl')
    if (event.altKey && !altGraph) mods.add('alt')
    if (event.metaKey) mods.add('meta')
    let key = event.key
    if (key.length === 1) {
        // Letters: Shift decides the case, not Caps Lock.
        if (key.toLowerCase() !== key.toUpperCase()) {
            key = event.shiftKey ? key.toUpperCase() : key.toLowerCase()
        }
    } else {
        key = key.toLowerCase()
        if (event.shiftKey) mods.add('shift')
    }
    return chordString(mods, key)
}

// "ctrl+k" → [['ctrl'], 'k'], "ctrl++" → [['ctrl'], '+'].
function splitChord (chord) {
    const match = chord.match(/^((?:(?:ctrl|alt|meta|shift)\+)*)(.+)$/)
    return [match[1].split('+').filter(Boolean), match[2]]
}

function startsWith (sequence, prefix) {
    return prefix.length <= sequence.length && prefix.every((chord, i) => sequence[i] === chord)
}

function equals (a, b) {
    return a.length === b.length && startsWith(a, b)
}

// ─── Where the keys apply ───────────────────────────────────────────────────

function isTyping (target) {
    if (!(target instanceof Element)) {
        return false
    }
    if (target.isContentEditable) {
        return true
    }
    // An open select list (Chrome's customisable select) has its options focused:
    // letters jump to an option there, arrows and Enter choose.
    if (target.matches('textarea, select') || target.closest('select')) {
        return true
    }
    return target.matches('input') && !TEXT_INPUT_EXCLUDED.has((target.getAttribute('type') || 'text').toLowerCase())
}

const STORAGE_KEY = 'fdk-hotkeys'

function storedOff () {
    try {
        return localStorage.getItem(STORAGE_KEY) === 'off'
    } catch {
        return false
    }
}

function switchedOff () {
    return storedOff() || document.documentElement.dataset.fdkHotkeys === 'off' || document.body?.dataset.fdkHotkeys === 'off'
}

// The person's choice (Includes/FrontdeskHotkeysToggle), kept in this browser.
export function setHotkeysEnabled (enabled) {
    try {
        if (enabled) {
            localStorage.removeItem(STORAGE_KEY)
        } else {
            localStorage.setItem(STORAGE_KEY, 'off')
        }
    } catch {
        // Private mode: holds until the page is left.
    }
    syncToggles()
}

function syncToggles () {
    document.querySelectorAll('[data-fdk-hotkeys-toggle]').forEach((input) => {
        input.checked = !storedOff()
    })
}

function isShown (el) {
    if (typeof el.checkVisibility === 'function') {
        return el.checkVisibility({ visibilityProperty: true })
    }
    return el.getClientRects().length > 0
}

// The topmost open modal dialog: while it is open, only its keys work.
function modalLayer () {
    const open = [...document.querySelectorAll('dialog[open]')].filter((dialog) => {
        try {
            return dialog.matches(':modal')
        } catch {
            return false
        }
    })
    return open.length ? open[open.length - 1] : null
}

// Visible scopes, innermost (and later in the page) first.
function activeScopes (layer) {
    const root = layer || document
    const scopes = [...root.querySelectorAll('[data-fdk-hotkey-scope]')].filter(isShown)
    if (layer?.hasAttribute('data-fdk-hotkey-scope')) {
        scopes.unshift(layer)
    }
    const focus = document.activeElement
    return scopes
        .map((el, index) => ({ el, index, depth: depthOf(el), focus: focus instanceof Element && el.contains(focus) }))
        .sort((a, b) => (b.focus - a.focus) || (b.depth - a.depth) || (b.index - a.index))
        .map((entry) => entry.el)
}

function depthOf (el) {
    let depth = 0
    for (let node = el; node; node = node.parentElement) depth++
    return depth
}

// An element bound with data-fdk-hotkey can be used now: not inside something
// hidden, a closed dialog or an invisible scope, and not disabled.
function usable (el, layer) {
    if (layer && !layer.contains(el)) {
        return false
    }
    if (el.closest('[hidden], [inert], dialog:not([open])')) {
        return false
    }
    if (el.matches(':disabled, [aria-disabled="true"]')) {
        return false
    }
    const scope = el.closest('[data-fdk-hotkey-scope]')
    return !scope || scope === layer || isShown(scope)
}

function labelOf (el) {
    const text = el.dataset.fdkHotkeyLabel || el.getAttribute('aria-label') || el.getAttribute('title') || el.textContent
    return (text || '').replace(/\s+/g, ' ').trim()
}

// The element as the target of its key: a field to type in gets the focus,
// a select also opens its list; anything else (also a checkbox) a click.
function activate (el) {
    if (isTyping(el)) {
        el.focus()
        if (el.matches('select')) {
            try {
                el.showPicker?.()
            } catch {
                // Older browsers: the focus alone, the arrow keys choose.
            }
        } else if (typeof el.select === 'function' && el.matches('input, textarea')) {
            el.select()
        }
        return
    }
    el.click()
}

// Every binding that works right now: {sequences, label, group, rank, run, input}.
// rank: 0 = global, higher = more specific scope (wins on the same keys).
function currentBindings () {
    const layer = modalLayer()
    const scopes = activeScopes(layer)
    const rankOf = (scope) => {
        // No scope, or one around the open dialog: the dialog's own keys.
        if (!scope || (layer && !layer.contains(scope))) return 0
        const index = scopes.indexOf(scope)
        return index === -1 ? -1 : scopes.length - index
    }
    const scopeRank = (name) => {
        const index = scopes.findIndex((el) => el.dataset.fdkHotkeyScope === name)
        return index === -1 ? -1 : scopes.length - index
    }
    const bindings = []

    // Declared in the page. Visible elements first, so of two copies (mobile bar
    // and sidebar) the one on screen is used.
    const elements = [...document.querySelectorAll('[data-fdk-hotkey]')].filter((el) => usable(el, layer))
    elements.sort((a, b) => isShown(b) - isShown(a))
    for (const el of elements) {
        const scope = el.closest('[data-fdk-hotkey-scope]')
        const rank = rankOf(scope)
        if (rank < 0) continue
        bindings.push({
            sequences: parseKeys(el.dataset.fdkHotkey),
            label: labelOf(el),
            group: el.dataset.fdkHotkeyGroup || scope?.dataset.fdkHotkeyGroup || '',
            rank,
            input: el.hasAttribute('data-fdk-hotkey-input'),
            run: () => activate(el),
        })
    }

    // Registered by scripts.
    for (const def of registry) {
        const rank = def.scope ? scopeRank(def.scope) : (layer ? -1 : 0)
        if (rank < 0) continue
        if (def.when && !def.when()) continue
        bindings.push({
            sequences: def.sequences,
            label: def.label || '',
            group: def.group || '',
            rank,
            input: !!def.input,
            run: (event) => def.handler(event),
        })
    }
    return bindings
}

// ─── Key handling ───────────────────────────────────────────────────────────

function resetBuffer () {
    buffer = []
    clearTimeout(bufferTimer)
    bufferTimer = null
}

function onKeydown (event) {
    if (event.defaultPrevented || event.isComposing || event.repeat || switchedOff()) {
        return
    }
    const chord = eventChord(event)
    if (!chord) {
        return
    }
    if (chord === 'escape') {
        resetBuffer()
        return
    }
    const typing = isTyping(event.target)
    if (typing && !document.querySelector('[data-fdk-hotkey-input]') && ![...registry].some((def) => def.input)) {
        // The usual case while typing: nothing to look for.
        resetBuffer()
        return
    }
    let bindings = currentBindings()
    if (typing) {
        bindings = bindings.filter((binding) => binding.input)
        if (!bindings.length) {
            resetBuffer()
            return
        }
    }

    const attempt = (sequence) => {
        let exact = null
        let longer = false
        for (const binding of bindings) {
            for (const keys of binding.sequences) {
                if (equals(keys, sequence)) {
                    if (!exact || binding.rank > exact.rank) exact = binding
                } else if (startsWith(keys, sequence)) {
                    longer = true
                }
            }
        }
        return { exact, longer }
    }

    let sequence = [...buffer, chord]
    let found = attempt(sequence)
    if (!found.exact && !found.longer && buffer.length) {
        // The started sequence leads nowhere: the key on its own.
        sequence = [chord]
        found = attempt(sequence)
    }
    resetBuffer()
    if (found.exact) {
        // A binding that is also the start of a longer one fires right away:
        // keep the keys of a page free of such prefixes.
        event.preventDefault()
        found.exact.run(event)
    } else if (found.longer) {
        event.preventDefault()
        buffer = sequence
        bufferTimer = setTimeout(resetBuffer, SEQUENCE_MS)
    }
}

// ─── Help dialog ("?", Includes/FrontdeskHotkeys) ───────────────────────────

function keyLabel (chord) {
    const [parts, key] = splitChord(chord)
    const names = {
        ctrl: IS_MAC ? '⌃' : 'Ctrl',
        alt: IS_MAC ? '⌥' : 'Alt',
        meta: IS_MAC ? '⌘' : 'Win',
        shift: IS_MAC ? '⇧' : 'Shift',
    }
    const keys = {
        ' ': 'Space',
        escape: 'Esc',
        enter: '↵',
        arrowup: '↑',
        arrowdown: '↓',
        arrowleft: '←',
        arrowright: '→',
    }
    const shown = keys[key] ?? (key.length === 1 ? key : key.charAt(0).toUpperCase() + key.slice(1))
    return [...parts.map((mod) => names[mod] || mod), shown]
}

function renderSequence (sequence, thenLabel) {
    const wrap = document.createElement('span')
    wrap.className = 'fdk-hotkey-keys inline-flex items-center gap-1'
    sequence.forEach((chord, i) => {
        if (i > 0) {
            const then = document.createElement('span')
            then.className = 'text-xs text-base-content/60'
            then.textContent = thenLabel
            wrap.append(then)
        }
        keyLabel(chord).forEach((part) => {
            const kbd = document.createElement('kbd')
            kbd.className = 'kbd kbd-sm'
            kbd.textContent = part
            wrap.append(kbd)
        })
    })
    return wrap
}

function openHelp () {
    const dialog = document.getElementById('fdk-hotkeys')
    const list = dialog?.querySelector('[data-fdk-hotkeys-list]')
    if (!dialog || !list || dialog.open) {
        return
    }
    const labels = dialog.dataset
    const general = labels.labelGeneral || 'General'
    const thenLabel = labels.labelThen || 'then'

    // Same keys more than once (two copies of a link, a scope over a global key):
    // the one that would fire.
    const byKeys = new Map()
    for (const binding of currentBindings()) {
        if (!binding.label) continue
        const id = binding.sequences.map((sequence) => sequence.join(' ')).join(',')
        const known = byKeys.get(id)
        if (!known || binding.rank > known.rank) byKeys.set(id, binding)
    }
    const groups = new Map()
    for (const binding of byKeys.values()) {
        const group = binding.group || general
        if (!groups.has(group)) groups.set(group, [])
        groups.get(group).push(binding)
    }

    list.replaceChildren()
    if (!groups.size) {
        const empty = document.createElement('p')
        empty.className = 'text-base-content/60'
        empty.textContent = labels.labelEmpty || 'No keyboard shortcuts on this page.'
        list.append(empty)
    }
    for (const [group, bindings] of groups) {
        const section = document.createElement('section')
        section.className = 'fdk-hotkeys-group mb-4 last:mb-0'
        const heading = document.createElement('h3')
        heading.className = 'text-sm font-semibold text-base-content/70 mb-1'
        heading.textContent = group
        const table = document.createElement('dl')
        table.className = 'grid grid-cols-[1fr_auto] gap-x-4 gap-y-1.5 items-center'
        for (const binding of bindings) {
            const term = document.createElement('dt')
            term.textContent = binding.label
            const keys = document.createElement('dd')
            keys.className = 'flex flex-wrap justify-end gap-2'
            binding.sequences.forEach((sequence) => keys.append(renderSequence(sequence, thenLabel)))
            table.append(term, keys)
        }
        section.append(heading, table)
        list.append(section)
    }
    dialog.showModal()
}

// ─── Public API ─────────────────────────────────────────────────────────────

// Binds keys to a function. def: { keys: 'g p' | 'n, c' | ['n', 'c'],
// label, group, scope (name of a data-fdk-hotkey-scope; global without),
// when: () => boolean, input: true (also while typing), handler(event) }.
// Returns a function that removes the binding again.
export function register (def) {
    if (!def || !def.keys || typeof def.handler !== 'function') {
        throw new Error('fdkHotkeys.register: keys and handler are required')
    }
    const entry = { ...def, sequences: parseKeys(def.keys) }
    registry.add(entry)
    return () => registry.delete(entry)
}

// The keys that work right now, e.g. for an app's own help:
// [{ keys: ['g p'], label, group }].
export function list () {
    return currentBindings().map((binding) => ({
        keys: binding.sequences.map((sequence) => sequence.join(' ')),
        label: binding.label,
        group: binding.group,
    }))
}

export function initHotkeys () {
    // On window: after the page's own handlers on document, so their preventDefault() wins.
    window.addEventListener('keydown', onKeydown)
    // aria-keyshortcuts for single-key bindings (sequences have no notation).
    const annotate = (root) => {
        root.querySelectorAll?.('[data-fdk-hotkey]:not([aria-keyshortcuts])').forEach((el) => {
            const single = parseKeys(el.dataset.fdkHotkey).filter((sequence) => sequence.length === 1)
            if (single.length) {
                el.setAttribute('aria-keyshortcuts', single.map((sequence) => ariaChord(sequence[0])).join(' '))
            }
        })
    }
    annotate(document)
    syncToggles()
    document.body?.addEventListener('htmx:afterSettle', (event) => {
        annotate(event.target)
        syncToggles()
    })
    document.addEventListener('change', (event) => {
        const input = event.target instanceof Element ? event.target.closest('[data-fdk-hotkeys-toggle]') : null
        if (input) {
            setHotkeysEnabled(input.checked)
            window.fdkToastSaved?.()
        }
    })

    const dialog = document.getElementById('fdk-hotkeys')
    register({
        keys: '?',
        label: dialog?.dataset.labelHelp || 'Show keyboard shortcuts',
        when: () => !!document.getElementById('fdk-hotkeys'),
        handler: openHelp,
    })
}

function ariaChord (chord) {
    const names = { ctrl: 'Control', alt: 'Alt', meta: 'Meta', shift: 'Shift' }
    const [parts, key] = splitChord(chord)
    const keyName = { ' ': 'Space', escape: 'Escape', enter: 'Enter' }[key]
        ?? (key.length === 1 ? key : key.charAt(0).toUpperCase() + key.slice(1))
    return [...parts.map((mod) => names[mod] || mod), keyName].join('+')
}

export { openHelp }
