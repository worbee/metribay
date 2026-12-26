# Project index

Status: built on branch `feature/project-index-redesign` (2026-12-05), not released. The decisions behind it were agreed with Rob in December 2026.

The project index is a workspace's home page. It answers "is anything unusual, and where?" for every project at once, and leads to each project page ([PROJECT_PAGE.md](PROJECT_PAGE.md)).

## Cards and table

- **Cards** (default for up to three projects): one card per project, with up to nine metric boxes (`ProjectIndex::CARD_METRICS`), each holding the value, the change, a sparkline and a tag for the latest unusual day (**High · 15 Nov**, **Low · …**, **Down · …** for uptime). Beside the boxes a soft panel shows **Recent findings** (the project Overview's findings, or its *No significant changes in the data we checked*; left out when no source could be checked), **Where visits came from** (one stacked share bar with a legend of channels and percentages) and **Top pages** (top three landing pages), then the suggestion box. Other panels with nothing to show are left out. Sparklines on cards are 48 px tall with a baseline; runs of missing days are shaded (not the trailing day that has not reported yet). Below the projects, a dashed **Add another project** link (editors) and a key: usual days, high (accent dot), low or monitor down (amber dot), no data.
- **Table** (default from four projects): one row per project with up to six metric columns (`ProjectIndex::MAX_COLUMNS`). From seven days, a **Last :count days** column draws one tick per day (up to 30) and names the latest unusual day ("Visits high on 27 Nov · 4 unusual days"). An **All projects** row on top adds up each column across projects and shows how many monitors are up.
- Each viewer picks **Cards** or **Table**; the choice is saved on their account (`layout` preference: `auto`, `cards`, `table`). `auto` follows the number of projects. The public demo keeps it in the session.
- On phones (< 760 px) table rows and the totals row become stacked blocks without sparklines or the day column; cards keep two metric boxes per row and put the side panels below.

## Calm sparklines and unusual days

Sparklines are a neutral grey line; colour appears only as a dot on an unusual day. Page speed (0–100) and uptime (95–100 %) use a fixed scale so lines compare between projects.

Rules (`Metrics\UnusualDays`):

- A day is **high** when it is at least twice the usual day, and **low** when it is half of it or less. The usual day is the median of the 14 days before it; at least 10 of them must be known. Unknown days are never counted as zero.
- A **low** day must also be at half or less of what its own weekday usually brings: the median of the same weekday in the four weeks before (`UnusualDays::WEEKS`), as many of them as are known. So a site with quiet weekends isn't marked every Saturday and Sunday, while a real weekend fall still is. With none of them known, only the usual day counts. The rule goes by position, seven days back, so it fits any weekend. High days are compared with the usual day only. The overview loads up to 28 days from the period before; a 7-day period and the **All projects** row know fewer weeks.
- A day that isn't final yet (today, or the latest dates a provider still revises) can be **high**, but never **low**: it may simply be unfinished. It is also left out of the usual day. When it becomes final, the normal rule applies.
- A **volume floor** keeps small numbers quiet: a high day needs at least the floor, a low day a usual day (and a usual weekday) of at least the floor. A site above the floor on weekdays but below it at weekends gets no low marks at weekends. The default is 100 for every metric (`UnusualDays::DEFAULT_FLOOR`). Editors override it per metric under **Unusual days** in project settings (`projects.display.floors`; only values other than 100 are stored).
- Uptime has its own rule: a day below 99.5 % is **down**.
- Snapshot values (open issues, indexed pages, published URLs, page speed) are not marked.
- Summed columns are marked on the sum. Over more than 60 days a sparkline point is marked when any day it covers is.

## Order, card metrics and columns (Customise)

Editors press **Customise** to change the index for everyone in the workspace; viewers and the read-only demo do not see it.

- Projects move with ↑ / ↓. The order is stored on `projects.position` once someone moves a project; until then projects are sorted by name. A project added later comes last until it is moved.
- On cards, metric boxes move with ← / → and are removed with ✕; **Add a metric** offers the project's other metrics. Stored per project in `projects.display.cards`.
- In the table, columns move and are removed the same way, and **Add a column** offers the other metrics any project reports. Stored per workspace in `workspaces.overview_columns`.
- **Reset to suggested** (with confirmation) clears the order, every project's card metrics and the columns. **Done** leaves Customise.
- Concurrent edits: the last write wins.

## Revenue

Paddle net revenue (`revenue`), Stripe net revenue (`stripe_revenue`) and Store revenue (`store_revenue`) are overview columns and card metrics like the others, shown as an amount in the data's currency (`partials/money`). Monthly recurring revenue is a snapshot and is not offered. Amounts are added up per currency and never converted: a project (or the **All projects** row, also Cloud's all-workspaces table) with several currencies lists one amount per currency, largest first, and has no change figure, sparkline or unusual-day marks. A source whose own period mixes currencies stays unknown. Compact number format does not apply to amounts.

## Suggestions

Each card can show one next step, phrased by what it shows rather than by provider (`Services\ProjectSuggestions`): first data source for a new project; for a project with a domain, visits, search, uptime and page speed when missing; release downloads for a GitHub repository; and last, for a project with a domain, following a competitor, which opens that page instead. Its button opens **Add data source** at the matching provider group. **Not now** dismisses it for the project (`dismissed_suggestions`), and the next one takes its place. Search tracking a host already runs (Cloud's SEO) counts as search, and a project whose data comes only from the host never gets the first-source step.

## Preferences on the account

Theme, number format (`full` / `compact`), spacing (`comfortable` / `compact`), cards or table, and folded project groups are saved on the user (`users.preferences`, `Services\UserPreferences`, POST `/preferences`) so they follow a person across devices. Choices made in a browser before this are copied to the account once. Signed-out pages keep using browser storage.

## Data rules

Unchanged from the overview: unknown stays "—" and never 0, missing days are gaps, partial days are marked, visitors are never summed, and two tools measuring the same visits are never added up.

## Implementation

- `Livewire\Dashboard` (actions `setLayout`, `customise`, `moveProject`, `editCard`, `editColumn`, `resetLayout`, `dismissSuggestion`; every write checks edit access and demo mode), `Services\ProjectIndex`, `Services\DashboardData::strip()`.
- Views: `components/overview`, `partials/overview-cards`, `partials/card-metric`, `partials/overview-table`, `partials/unusual-strip`, `partials/sparkline`.
- Tests: `tests/Feature/ProjectIndexTest.php`, `tests/Feature/OverviewTest.php`, `tests/Feature/CalmChartsTest.php`, `tests/Feature/UserPreferencesTest.php`, `tests/Unit/UnusualDaysTest.php`.
