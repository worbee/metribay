# 002 — Remove the open animation on the account and workspace menus

- **Status**: DONE
- **Commit**: e8fbe44
- **Severity**: HIGH
- **Category**: Purpose & frequency
- **Estimated scope**: 1 source file (`core/resources/css/app.css`), then the committed stylesheet build

## Problem

Two menus stay on every dashboard and project page and are opened constantly. Both use `.menu-popover`, and that class runs a keyframe on every open. Closing is already instant (`details:not([open]) > :not(summary) { display: none; }` at `core/resources/css/app.css:539`). Opening still drops the panel in from 3px above and from opacity 0, and a keyframe restarts from the beginning if the menu is opened again mid-way. Escape closes these menus (`core/resources/js/app.js`, the `Escape` listener on `.account-menu`, `.range-picker`, and `.view-menu`).

```css
/* core/resources/css/app.css:148 — current */
.menu-popover { position: absolute; right: 0; top: calc(100% + 12px); z-index: 40; width: min(280px, calc(100vw - 36px)); max-height: calc(100dvh - 78px); overflow-y: auto; border: 1px solid var(--border); border-radius: 8px; box-shadow: var(--shadow); background: var(--surface); padding: 6px; animation: menu-in 100ms ease-out; }
```

```css
/* core/resources/css/app.css:945 — current */
@keyframes menu-in { from { opacity: 0; transform: translateY(-3px); } to { opacity: 1; transform: translateY(0); } }
```

Call sites, unchanged by this plan:

- Account menu: `core/resources/views/layouts/app.blade.php` renders `<div class="menu-popover">` inside `<details class="account-menu">`.
- Workspace menu: `cloud/resources/views/vendor/metribay/partials/workspace-switcher.blade.php` renders `<div class="menu-popover">` inside `<details class="account-menu workspace-menu">`. Cloud only repositions that panel in `cloud/public/assets/workspaces.css` (`.workspace-menu .menu-popover`); it does not define its own entrance. Fixing the Core class fixes both.

The custom-view panel (`.view-menu-panel`) and the date panel (`.range-form`) have no entrance. These two menus should match them.

## Target

The popover is visible in its final position the moment the disclosure opens. No fade, no translate, no transition added in its place.

```css
/* core/resources/css/app.css — target */
.menu-popover { position: absolute; right: 0; top: calc(100% + 12px); z-index: 40; width: min(280px, calc(100vw - 36px)); max-height: calc(100dvh - 78px); overflow-y: auto; border: 1px solid var(--border); border-radius: 8px; box-shadow: var(--shadow); background: var(--surface); padding: 6px; }
```

Delete `@keyframes menu-in`. Leave `@keyframes dialog-in` and `@keyframes spin`. Leave `@keyframes appear` alone if it is still in the file (plan 001 removes it).

## Repo conventions to follow

Constantly opened panels in this stylesheet do not animate. Copy that, not the dialog:

```css
/* core/resources/css/app.css:406 — already no entrance; do not add one */
.view-menu-panel { position: absolute; right: 0; top: calc(100% + 8px); z-index: 30; width: min(280px, calc(100vw - 32px)); max-height: min(70vh, 480px); overflow: auto; padding: 12px; border: 1px solid var(--border); border-radius: 8px; box-shadow: var(--shadow); background: var(--surface); }
```

Do not add `--ease-out` or any motion custom property.

## Steps

1. In `core/resources/css/app.css`, delete ` animation: menu-in 100ms ease-out` from the `.menu-popover` declaration so the declaration ends with `padding: 6px;`.
2. Delete the whole line `@keyframes menu-in { from { opacity: 0; transform: translateY(-3px); } to { opacity: 1; transform: translateY(0); } }`.
3. From `core/`, run `npm run build` so `core/dist/app.css` matches the source. Do not hand-edit `core/dist/app.css`.

## Boundaries

- Do not edit `cloud/public/assets/workspaces.css`, the workspace-switcher Blade, or `core/resources/views/layouts/app.blade.php`.
- Do not edit `site/`.
- Do not change `.app-dialog` / `dialog-in`, `.page-heading`, `.project-head`, `.button`, or the period and view switches.
- Do not add a transform-origin, a scale, or an open/close transition. The correct motion here is none.
- If `.menu-popover` no longer contains `animation: menu-in`, stop and report instead of editing a different rule.

## Verification

- **Mechanical**: from `core/`, `npm run build` exits 0. `rg "menu-in" core/resources/css/app.css core/dist/app.css` prints nothing.
- **Feel check**: on the dashboard, open the account menu (the avatar), close it with Escape, and open it again immediately. The panel is in place with no drop and no fade. On Cloud, do the same with the workspace name in the header. In DevTools, set Animations playback to 10% and open either menu: no `menu-in` animation is listed. The custom-view **Dates…** / **Custom view** panels still open instantly, as they do now.
- **Done when**: both menus appear and disappear with no motion, and `menu-in` is gone from source and `core/dist/app.css`.
