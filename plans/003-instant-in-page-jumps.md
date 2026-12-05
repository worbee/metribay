# 003 — Make in-page jumps instant

- **Status**: DONE
- **Commit**: e8fbe44
- **Severity**: HIGH
- **Category**: Purpose & frequency
- **Estimated scope**: 1 source file (`core/resources/css/app.css`), then the committed stylesheet build

## Problem

The project page jumps to a chart group many times a session: summary metrics, finding links, and hash targets. The document animates every one of those jumps.

```css
/* core/resources/css/app.css:6 — current */
html { -webkit-text-size-adjust: 100%; scroll-behavior: smooth; }
```

`scroll-behavior: smooth` on `html` is the document default. Anchor links use it. So does this call, because `behavior` is omitted and the default `auto` follows the computed `scroll-behavior`:

```js
/* core/resources/js/app.js:651 — current; do not edit */
target.scrollIntoView({ block: 'center' });
```

That runs from `revealTarget()` on load and on `hashchange` (`core/resources/js/app.js` around the `revealTarget` function). A person following a summary metric or a hashed chart group waits on a glide. Keyboard activation of those same links (Enter on a focused anchor) uses the same smooth scroll. Reduced motion already forces an instant jump:

```css
/* core/resources/css/app.css:1115 — current; leave this block alone */
@media (prefers-reduced-motion: reduce) {
    *, *::before, *::after { animation-duration: .01ms !important; animation-iteration-count: 1 !important; transition-duration: .01ms !important; scroll-behavior: auto !important; }
}
```

The default experience should match that instant jump. Period and view switches are full page loads, so this property is not what moves them; plan 001 covers that.

## Target

```css
/* core/resources/css/app.css:6 — target */
html { -webkit-text-size-adjust: 100%; }
```

No `scroll-behavior` on `html`. Do not set `scroll-behavior: auto` (that is the initial value). Do not pass a `behavior` option in JavaScript.

## Repo conventions to follow

Chart keyboard navigation already refuses animation (`animation: false` at `core/resources/js/app.js:297` and `:425`). In-page jumps should be as immediate as those chart updates. Do not add a motion library or an easing token for scroll.

## Steps

1. In `core/resources/css/app.css` line 6, replace `html { -webkit-text-size-adjust: 100%; scroll-behavior: smooth; }` with `html { -webkit-text-size-adjust: 100%; }`.
2. Do not change `core/resources/js/app.js`. `scrollIntoView({ block: 'center' })` becomes instant once the CSS default is gone.
3. From `core/`, run `npm run build` so `core/dist/app.css` matches the source. Do not hand-edit `core/dist/app.css`.

## Boundaries

- Do not edit the `@media (prefers-reduced-motion: reduce)` block. Its `scroll-behavior: auto !important` stays as a backstop.
- Do not edit Blade, JavaScript, Cloud, or `site/`.
- Do not add `scroll-behavior: smooth` on `main`, `.app-main`, or any jump target.
- Do not change `.page-heading`, `.project-head`, or `.menu-popover` in this plan.
- If line 6 no longer contains `scroll-behavior: smooth`, stop and report.

## Verification

- **Mechanical**: from `core/`, `npm run build` exits 0. `rg "scroll-behavior: smooth" core/resources/css/app.css core/dist/app.css` prints nothing. `rg "scroll-behavior: auto" core/resources/css/app.css` still matches only the reduced-motion block.
- **Feel check**: open a project that has a summary row. Click a summary metric that points at a group lower on the page. The page jumps and lands; it does not glide. Tab to that same link and press Enter. Same instant jump. Click a link that only changes the hash of the current URL and confirm `revealTarget` recenters without a glide. In DevTools, set Animations playback to 10%: no scroll animation runs. With `prefers-reduced-motion: reduce`, the jump is still instant.
- **Done when**: summary, finding, and hash jumps land in one frame, and `scroll-behavior: smooth` is gone from source and `core/dist/app.css`.
