/**
 * Collapsible project groups. Signed in, the folded groups are saved on the account (the page renders them in
 * data-folded) and follow the person across devices; this browser's storage is only the fallback and is copied to
 * the account once. Opening a group for a link is never saved.
 */
export const GROUP_STORAGE_VERSION = 'v1';
export const KNOWN_GROUPS = ['revenue', 'audience', 'conversions', 'product', 'social', 'search', 'seo', 'development', 'distribution', 'content', 'competitors', 'reliability', 'page_speed'];
const GROUP_KEY = /^[a-z][a-z0-9_]{0,39}$/;

/** @returns {string[]} The page's listed group keys plus every collapsible section's key, so a host section (such as Cloud's SEO) is remembered too. */
export function groupKeys(listed, rendered) {
    const keys = [...String(listed || '').split(','), ...rendered].map(key => String(key).trim()).filter(key => GROUP_KEY.test(key));
    return keys.length ? [...new Set(keys)] : KNOWN_GROUPS;
}

export function storageKey(viewerId, workspaceId, projectId) {
    return `metribay.groups.${GROUP_STORAGE_VERSION}.${viewerId}.${workspaceId}.${projectId}`;
}

export function fragmentTarget(hash) {
    try {
        const id = decodeURIComponent(hash.slice(1));
        return id ? document.getElementById(id) : null;
    } catch { return null; }
}

/** @returns {string[]} Known group keys only, in stored order, without duplicates. */
export function parseStored(raw, known = KNOWN_GROUPS) {
    let parsed;
    try { parsed = JSON.parse(raw); } catch { return []; }
    if (!Array.isArray(parsed)) return [];
    const allow = new Set(known);
    return [...new Set(parsed.filter(key => typeof key === 'string' && allow.has(key)))];
}

const memory = new Map();
const openedByLink = new Set();
let storageFailed = false;
let appliedScope = null;
let onLayout = () => {};
let onSave = null;
let installed = false;
/** Folded groups saved to the account during this page, by project, so a re-render before the save lands keeps them. */
const accountMemory = new Map();
const adopted = new Set();

function browserStorage() {
    try { return globalThis.localStorage; } catch { return null; }
}

export function readCollapsed(key, known = KNOWN_GROUPS) {
    if (!key) return [];
    if (storageFailed) return parseStored(JSON.stringify(memory.get(key) ?? []), known);
    const storage = browserStorage();
    if (!storage) { storageFailed = true; return []; }
    try { return parseStored(storage.getItem(key), known); } catch { storageFailed = true; return memory.get(key) ?? []; }
}

export function writeCollapsed(key, keys, known = KNOWN_GROUPS) {
    const stored = parseStored(JSON.stringify(keys), known);
    if (!key) { memory.set('page', stored); storageFailed = true; return; }
    if (storageFailed) { memory.set(key, stored); return; }
    const storage = browserStorage();
    if (!storage) { storageFailed = true; memory.set(key, stored); return; }
    try { storage.setItem(key, JSON.stringify(stored)); } catch { storageFailed = true; memory.set(key, stored); }
}

function scopeElement() {
    return document.querySelector('[data-group-scope]');
}

function knownKeys(scope) {
    const rendered = scope ? [...scope.querySelectorAll('[data-collapsible][data-group-key]')].map(group => group.dataset.groupKey) : [];
    return groupKeys(scope?.dataset.groupKeys, rendered);
}

function currentKey(scope = scopeElement()) {
    if (!scope?.dataset.viewerId || !scope.dataset.workspaceId || !scope.dataset.projectId) return null;
    return storageKey(scope.dataset.viewerId, scope.dataset.workspaceId, scope.dataset.projectId);
}

/** The account copy, when the page carries one; null to use this browser's storage. */
function accountFolded(scope, known) {
    if (!scope || scope.dataset.folded === undefined || !scope.dataset.projectId) return null;
    const project = scope.dataset.projectId;
    if (accountMemory.has(project)) return parseStored(JSON.stringify(accountMemory.get(project)), known);
    const stored = parseStored(scope.dataset.folded, known);
    // A browser that folded groups before they moved to the account hands them over once.
    if (stored.length === 0 && !adopted.has(project)) {
        adopted.add(project);
        const local = readCollapsed(currentKey(scope), known);
        if (local.length > 0) {
            saveAccount(scope, local, known);
            try { globalThis.localStorage?.removeItem(currentKey(scope)); } catch { /* The account copy is enough. */ }
            return local;
        }
    }
    return stored;
}

function saveAccount(scope, keys, known) {
    const stored = parseStored(JSON.stringify(keys), known);
    accountMemory.set(scope.dataset.projectId, stored);
    onSave?.(Number(scope.dataset.projectId), stored);
}

function readScope(scope, known) {
    return accountFolded(scope, known) ?? readCollapsed(currentKey(scope), known);
}

function writeScope(scope, keys, known) {
    if (accountFolded(scope, known) !== null) saveAccount(scope, keys, known);
    else writeCollapsed(currentKey(scope), keys, known);
}

function collapsedNow(scope = scopeElement()) {
    const known = knownKeys(scope);
    return readScope(scope, known).filter(key => !openedByLink.has(key));
}

function setExpanded(group, expanded) {
    const toggle = group.querySelector('[data-group-toggle]');
    const body = group.querySelector('[data-group-body]');
    if (!toggle || !body) return;
    toggle.setAttribute('aria-expanded', String(expanded));
    body.hidden = !expanded;
    const label = toggle.querySelector('.sr-only');
    const text = expanded ? toggle.dataset.labelExpanded : toggle.dataset.labelCollapsed;
    if (label && label.textContent !== text) label.textContent = text;
}

function updateExpandAll() {
    const collapsed = [...document.querySelectorAll('[data-group-toggle]')].some(button => button.getAttribute('aria-expanded') === 'false');
    document.querySelectorAll('[data-group-recovery]').forEach(control => { control.hidden = !collapsed; });
}

export function applyGroupCollapse() {
    const scope = scopeElement();
    if (!scope) return;
    const scopeId = currentKey(scope) ?? '';
    if (scopeId !== appliedScope) {
        openedByLink.clear();
        appliedScope = scopeId;
    }
    const collapsed = new Set(collapsedNow(scope));
    scope.querySelectorAll('[data-collapsible]').forEach(group => setExpanded(group, !collapsed.has(group.dataset.groupKey)));
    updateExpandAll();
}

/** Opens a collapsed group for a jump without saving that as the preference. */
export function openCollapsedGroup(target) {
    const group = target?.closest?.('[data-collapsible]');
    if (!group) return false;
    const toggle = group.querySelector('[data-group-toggle]');
    if (!toggle || toggle.getAttribute('aria-expanded') !== 'false') return false;
    if (group.dataset.groupKey) openedByLink.add(group.dataset.groupKey);
    setExpanded(group, true);
    updateExpandAll();
    onLayout();
    return true;
}

function remember(key, change) {
    const scope = scopeElement();
    const known = knownKeys(scope);
    const stored = new Set(readScope(scope, known));
    change(stored);
    if (key) openedByLink.delete(key);
    writeScope(scope, [...stored], known);
}

/** The visible title of a collapsible group works as its toggle; the chevron button stays the keyboard control. */
function titleToggle(target) {
    const heading = target.closest?.('.group-title h2');
    if (!heading || target.closest('a, button, input, select, textarea, label')) return null;
    return heading.closest('.group-title')?.querySelector('[data-group-toggle]') ?? null;
}

function onClick(event) {
    const toggle = event.target.closest?.('[data-group-toggle]') ?? titleToggle(event.target);
    if (toggle) {
        const group = toggle.closest('[data-collapsible]');
        const key = group?.dataset.groupKey;
        const expanded = toggle.getAttribute('aria-expanded') !== 'false';
        remember(key, stored => { if (expanded) stored.add(key); else stored.delete(key); });
        if (group) setExpanded(group, !expanded);
        updateExpandAll();
        onLayout();
        return;
    }
    const expandAll = event.target.closest?.('[data-group-expand-all]');
    if (expandAll) {
        const focusTarget = document.activeElement === expandAll
            ? scopeElement()?.querySelector('[data-group-toggle][aria-expanded="false"]')
            : null;
        openedByLink.clear();
        writeScope(scopeElement(), [], knownKeys(scopeElement()));
        applyGroupCollapse();
        focusTarget?.focus();
        onLayout();
        return;
    }
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    const link = event.target.closest?.('a[href]');
    if (!link || (link.target && link.target !== '_self') || link.hasAttribute('download')) return;
    let url;
    try { url = new URL(link.href, window.location.href); } catch { return; }
    if (url.origin !== window.location.origin || url.pathname !== window.location.pathname || url.search !== window.location.search || !url.hash) return;
    const target = fragmentTarget(url.hash);
    if (!target) return;
    if (url.hash === window.location.hash) {
        event.preventDefault();
        window.dispatchEvent(new HashChangeEvent('hashchange'));
        return;
    }
    // Open before the browser scrolls to a group that is still folded.
    openCollapsedGroup(target);
}

/** onSaveFolded(projectId, keys) stores the folded groups on the account. */
export function setupGroupCollapse(onLayoutChange = () => {}, onSaveFolded = null) {
    onLayout = onLayoutChange;
    onSave = onSaveFolded;
    if (installed || typeof document === 'undefined') return;
    installed = true;
    document.addEventListener('click', onClick);
}

/** Test hook. Resets the module memory so cases do not leak into each other. */
export function resetGroupCollapse() {
    memory.clear();
    accountMemory.clear();
    adopted.clear();
    openedByLink.clear();
    appliedScope = null;
    storageFailed = false;
}
