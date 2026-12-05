# 001 — Remove the heading entrance on the dashboard and project page

- **Status**: DONE
- **Commit**: e8fbe44
- **Severity**: HIGH
- **Category**: Purpose & frequency
- **Estimated scope**: 1 source file (`core/resources/css/app.css`), then the committed stylesheet build

## Problem

The dashboard and the project page are open all day. Changing the period or the project view is a full document load: both switches are plain links, not an in-place update.

- Dashboard period links: `core/resources/views/partials/period-switch.blade.php` (the `<nav class="period-switch">` anchors). Included from `core/resources/views/components/overview.blade.php` inside `<header class="page-heading overview-heading">`.
- Project view links: `core/resources/views/partials/project-view-switch.blade.php`. Project period links use the same period partial. Both sit in `<header class="project-head">` in `core/resources/views/components/project-charts.blade.php`.

Every one of those loads replays a keyframe on the header that holds the control just used. Keyframes always start over; they do not retarget.

```css
/* core/resources/css/app.css:163 — current */
.page-heading { display: flex; align-items: center; justify-content: space-between; gap: 24px; margin-bottom: 30px; animation: appear 180ms ease-out; }
```

```css
/* core/resources/css/app.css:383 — current */
.project-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 14px 24px; min-width: 0; padding-bottom: 18px; border-bottom: 1px solid var(--border); animation: appear 180ms ease-out; }
```

```css
/* core/resources/css/app.css:944 — current */
@keyframes appear { from { opacity: .4; transform: translateY(4px); } to { opacity: 1; transform: translateY(0); } }
```

`appear` is not used anywhere else. `.page-heading` is shared with settings and other app pages; those headers are the same daily chrome and must stop moving too. Do not keep the animation for them.

## Target

No entrance on those headers. No new easing token, no replacement transition, no opacity fade.

```css
/* core/resources/css/app.css — target */
.page-heading { display: flex; align-items: center; justify-content: space-between; gap: 24px; margin-bottom: 30px; }
```

```css
/* core/resources/css/app.css — target */
.project-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 14px 24px; min-width: 0; padding-bottom: 18px; border-bottom: 1px solid var(--border); }
```

Delete the `@keyframes appear` rule. Leave `@keyframes menu-in`, `@keyframes dialog-in`, and `@keyframes spin` in place.

## Repo conventions to follow

This product stays still on purpose. Charts already refuse motion:

```js
/* core/resources/js/app.js:297 and core/resources/js/app.js:425 */
animation: false,
```

The period pills, the view pills, and `.view-menu-panel` have no enter animation. Match that. Do not add `--ease-out` or any other motion custom property. There is no motion-token file.

## Steps

1. In `core/resources/css/app.css`, delete ` animation: appear 180ms ease-out` from the `.page-heading` declaration at the line that currently ends with `margin-bottom: 30px; animation: appear 180ms ease-out;`.
2. In the same file, delete ` animation: appear 180ms ease-out` from the `.project-head` declaration. Leave the `border-bottom` declaration as the last property.
3. Delete the whole line `@keyframes appear { from { opacity: .4; transform: translateY(4px); } to { opacity: 1; transform: translateY(0); } }`. Do not delete the following `@keyframes menu-in`, `@keyframes dialog-in`, or `@keyframes spin` lines.
4. From `core/`, run `npm run build` so `core/dist/app.css` matches the source. Do not hand-edit `core/dist/app.css`.

## Boundaries

- Do not edit Blade, JavaScript, Cloud views, or `site/`.
- Do not change `.menu-popover`, `.app-dialog`, `.button`, `.group-toggle`, `.project-index`, or `.chart-hide`.
- Do not add a motion library, a press scale, or a stagger.
- If `.page-heading` or `.project-head` no longer contains `animation: appear`, stop and report. Another plan may already have removed only `@keyframes appear`; in that case still remove the two `animation: appear` declarations if they remain, and do not restore `menu-in`.

## Verification

- **Mechanical**: from `core/`, `npm run build` exits 0. `rg "keyframes appear|animation: appear" core/resources/css/app.css core/dist/app.css` prints nothing.
- **Feel check**: open the project overview. Click **7 days**, then **30 days**. The "Projects" heading does not fade and does not move. Open a project. Click **Overview**, then **All metrics**, then another period. The project title does not slide. In DevTools, set Animations playback to 10% and repeat one period click: no `appear` animation is listed. Toggle `prefers-reduced-motion: reduce` and confirm the headings still appear immediately.
- **Done when**: both headers paint in their final position on every period and view change, and `appear` is gone from source and `core/dist/app.css`.
