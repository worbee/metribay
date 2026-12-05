# Dashboard motion plans

Audit of the daily Core and Cloud dashboard (overview, project page, period and view switches). Marketing site is out of scope. Plans only; nothing here is implemented.

Commit stamped on the plans: `e8fbe44` (core `main`).

| Plan | Title | Severity | Status |
| --- | --- | --- | --- |
| 001 | Remove the heading entrance on the dashboard and project page | HIGH | DONE |
| 002 | Remove the open animation on the account and workspace menus | HIGH | DONE |
| 003 | Make in-page jumps instant | HIGH | DONE |

## Order

Run **001**, then **002**, then **003**. They do not depend on each other's behavior. 001 and 002 both edit the `@keyframes` block in `core/resources/css/app.css` and both run `npm run build`. Doing them in that order avoids a stale `dist/app.css`. 003 only touches the `html` rule and can run after the build from 002.

Each plan's build refreshes `core/dist/app.css`. One build after the last applied plan is enough if the same checkout applies more than one before building.

## Not planned

No HIGH findings on the period pills, the view pills, the cards/table switch, chart drawing (`animation: false`), the group chevron (120ms rotate, state only), the index dim while a Livewire request runs, or the add-event dialog. Those stay as they are.
