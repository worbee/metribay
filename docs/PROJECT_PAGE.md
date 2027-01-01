# Project page design

Status: mockup approved by Rob (2026-11-02); released in Core 0.8.0 (production 20261103-01, 2026-11-03). Top queries and the move of the event list to its own page ([EVENTS_PAGE.md](EVENTS_PAGE.md)) followed in Core 0.9.0. Mockup: [mockups/project-page.html](mockups/project-page.html) (static, synthetic data). Combined sources with pills, Customise and saved views shared with the workspace followed on branch `feature/project-index-redesign` (2026-12-05, unreleased; the index side is in [PROJECT_INDEX.md](PROJECT_INDEX.md)).

## Why

Today every metric is the same ~410 px card: a 35 px number, a 215 px line chart and six lines of small print. A project with five sources and 13 metrics is about 4,500 px tall at 1440 px (five screens) and 6,800 px on a phone; the first desktop screen shows two numbers. Sections follow providers, so related numbers (visits and search clicks, uptime and response time) sit far apart, and status values such as "Up" are drawn as line charts.

## Principles

1. **The index summarises the portfolio.** Each project offers an optional **Overview** for recent findings and **All metrics** for the full reporting detail. The project opens on All metrics by default.
2. **Group related metrics and let each viewer fold a group.** The group heading and source warnings stay visible. Folded groups are saved on the viewer's account per project, so they follow the person across devices (browser storage when signed out; a browser's earlier choice is copied to the account once). A link to the group or one of its charts opens it for that visit.
3. **Same language as the index.** Group order follows the index columns; changes use the index's arrows, rounding and colours.
4. **Say it once.** Small print that is identical on every chart (legend, unit, full coverage) is shown once per group or only when it carries information.
5. **Core data rules are unchanged:** unknown stays "—" and never 0, missing days stay gaps, partial days stay marked, visitors are never summed, percent change against a missing or zero baseline is unavailable, the daily-values table stays available for every chart.

Target: at 1440 × 900 every headline number and the first group fit on the first screen; a project with 13 metrics fits in about two screens.

## Page structure

1. **Compact header** (one block, about 110 px):
   - "All projects" link, favicon, project name (h1, about 26 px), domain link.
   - Status line: number of data sources, last sync, and a single health state ("All data sources healthy" / "1 needs attention" / "1 paused") with attention and delayed counts linking to the affected block on the page. A down monitor targets its visible status strip; collection problems and hidden monitor charts target the source warning. When several sources share a state, named links beside the count reach each one. Target blocks are outlined, and warnings remain visible even if all charts in the group are hidden. The separate **Review in settings** link remains available to editors. Other source details, including timezones and sync times, stay in provider tooltips and Project settings.
   - Right side: period as a segmented control (**Yesterday** / 7 / 30 / 90 days / **Dates…**; see Reporting period), secondary buttons **Events** (with the number of event markers in the period; opens the events page), **Add event** and **Add data source**, icon button for Project settings. No primary (pink) button on this page.
2. **Summary row (optional, evaluate in the mockup):** the project's own index row (same columns, numbers, changes and sparklines). Each cell links to its group. It is a recap of the row the user clicked, not a new layer.
3. **Groups**, in index column order. Each group has a heading, the provider labels it draws from, and one legend (selected period, previous period, events). The legend's event count links to the events page.
4. **Footnote** (existing data note), unchanged.

Events are not listed on this page: their markers stay on the charts, and clicking one opens it on the project's events page (docs/EVENTS_PAGE.md).

**Monthly report** is a text link in the project actions. It opens the newest saved calendar month. Rules and the snapshot: [MONTHLY_REPORTS.md](MONTHLY_REPORTS.md).

## Project Overview

`?view=overview` shares the project header and reporting period with All metrics. Recent findings use the latest usable observations even when the reporting period is historical. The view shows current UptimeRobot incidents, the largest qualifying drop in Search Console clicks for one property and the largest day of visits that jumped through one channel. A click loss must be at least 25 clicks and 20% across two adjacent seven-day windows with complete final data. A query is named only when both stored rows match those dates and the query text exactly. A traffic spike is a final day in the last seven whose visits are at least twice the usual day (the median of the 14 days before, at least ten of them known and final) and at least 100 visits above it, where one channel brought at least 60% of the extra visits and the other channels together stayed under twice their usual day. It reads channel visits per day, so it needs an analytics source that stores them (Google Analytics 4, Matomo) and is healthy; the largest such day across those sources is shown after the search finding, and its link opens Acquisition for that day. Finding links open the relevant recent report or the project's Hidden charts settings. The Overview reads stored data.

## Project views

The header switches views without a server write. **Overview** and **All metrics** are unchanged, and a project still opens on All metrics. Four presets use the same group keys: **Product** (`?view=product`), **Search** (`?view=search`, with the host's SEO group), **Development and Issues** (`?view=development`) and **Revenue** (`?view=revenue`). A preset is offered when that group exists on the project. Opening a preset the project does not have shows the view with an empty note, and the other charts stay one link away.

**Custom view** lists only the groups on the project. **Show** applies the checked groups (`?groups=audience,search`, known keys, in group order). An unknown or empty `groups` value stays on All metrics. A preset in `view` wins over `groups`. Period links, the date form and the query archive keep the current view. Summary cells and status links still open the chart: on the current page when its group is visible, otherwise on All metrics. A failed or delayed source whose group is outside the view keeps its warning on the page.

**Save view** names the checked groups for everyone who can open the project (`project_views`, at most 12 per project, PUT `/projects/{project}/views`). Only editors save, rename and remove views; viewers pick them. The list is replaced as a whole and the last write wins. Views saved in a browser before this (`localStorage` key `metribay.views.v1.{viewer}.{workspace}.{project}`) are offered once to an editor with **Keep them for everyone** or **Discard**: the first editor to keep them sets the list, and a later editor's views are added only under names not yet taken (POST `/projects/{project}/views/keep`). The read-only demo keeps views in the browser. Folding a group is still the separate per-viewer preference.

## Reporting period

The overview (a menu) and the project page (the segmented control) share one period, `Metrics\Period`, carried in the URL:

- **Last 7, 30 or 90 days** (`?days=7|30|90`) end today, which may be partial.
- **Yesterday** (`?days=1`) is the last complete day, compared with the day before. The project page shows every metric as a number tile (no one-point line charts; sparklines need two points). Unique visitors use the day's daily value, which is that day's unique count.
- **Custom range** (`?from=YYYY-MM-DD&to=YYYY-MM-DD`): calendar dates, both included, up to 731 days and ending no later than today (tomorrow in UTC is accepted for timezones ahead). The overview's **Custom range…** opens From/To fields with **Apply** and **Change dates**; the project page's **Dates…** opens the same fields as a small form. Invalid ranges get a message on the overview and HTTP 422 in the URL.
- Every period compares with the same number of days just before it. Dates are read in each data source's reporting timezone; a custom range is the same calendar dates everywhere. Health (failed, delayed, monitor down) always reflects today, whatever period is shown.
- Unique visitors exist only as provider totals for the last 7, 30 and 90 days, for closed calendar months (read for the monthly report) and for single days; other custom ranges show "period total unavailable" with the daily chart. Top queries use the stored window closest in length (7, 30 or 90 days) and say so; a custom range that is exactly an archived month opens that month.
- Links between the overview, project page and breadcrumb keep the period; the events page receives the nearest of 7/30/90 days.

## Groups and default sizes

| Group | Metrics (lead first) | Providers |
| --- | --- | --- |
| Audience | **Visits**, Visitors, Page views, Bounce rate, Average visit duration; Acquisition and Locations and devices blocks | Umami, Plausible, Matomo, Google Analytics, PostHog |
| Conversions | **Conversions**; Goals block | Google Analytics, Plausible, Matomo (Umami: Goals block of custom events) |
| Product | **Active users**, Key events | PostHog |
| Social | **Followers** | Bluesky, Mastodon |
| Search | **Clicks**, Impressions, Google AI impressions / clicks, Profile clicks / impressions, Indexed pages; Top queries and Top pages, countries and devices blocks | Search Console, Bing Webmaster |
| SEO | The host's own view, moved and hidden as a whole | A host's managed source ([providers](PROVIDERS.md)) |
| Development | **Commits**, PRs merged, Lines changed, Open issues, GitHub stars, Pipeline runs succeeded / failed | GitHub, Azure DevOps |
| Distribution | **Downloads**, Active installs, Plugin rating, Release downloads | WordPress.org, GitHub releases |
| Content | **Items published**, New URLs detected, Published URLs | RSS / Atom, Sitemap |
| Competitors | **New competitor pages**, Competitor pages, the ten newest pages | Sitemap of a competitor |
| Reliability | **Monitor status** (status strip), Uptime, Response time | UptimeRobot |
| Page speed | **Lab performance score**, lab LCP / CLS / TBT, real-user page and site LCP / INP / CLS | PageSpeed Insights |

Sizes (desktop grid of six columns):

- **Large** (lead): four columns, number about 30 px, previous-period value in words, chart about 160 px with y-axis labels and event markers. One per group.
- **Small**: two columns, number about 20 px, chart about 64 px with two gridlines and start/end dates only. Smalls fill the column beside the lead first (stacked, sharing its height), then continue in rows of three.
- **Number**: value, change, threshold or status, without a chart. Used for open issues, active installs, plugin rating, single-day ranges and any chart an editor sets to **N**. The Page speed tiles use the same size with a small sparkline (`spark`).
- **Status strip**: one cell per day (up, down, partial, unknown), with the current state and "29 of 30 days up". Replaces the line chart for monitor status.

Layout rules:

- A group with a single chart, or that fits in three columns, takes half the width and pairs with the next group of the same kind (for example Distribution beside Reliability).
- If a group's lead metric is missing, the next metric in the table becomes the lead.
- When several sources provide the same metric, they share one chart with a pill per source above it (`ProjectLayout::combined()`); switching pills needs no request. How they combine follows `MetricRegistry::combineSources()`:
  - **Sum**: separate counts (Google and Bing clicks, two repositories, two properties of one analytics tool) get an **All** pill first, which is the default. A day of All is unknown when any source misses it; currencies that differ are never added.
  - **Pick**: the same visits measured by two tools (Umami and GA4). The pill with the longest known history is the default, and the others are named under the number (":tool counted :value"). Never added up.
  - **Never**: values that mean nothing added up (scores, status, uptime, indexed pages). The default is the source with the most search clicks, else the longest history.
  - Unique visitors, active users, bounce rate and average visit duration are never summed, even from one tool. Monitor status keeps one strip per monitor.
  - A pill is labelled with the provider when the providers differ, otherwise with the data source's name.
- Charts with nothing to draw share one line per group, at the end of the group. **No data for this period** lists the charts without any value in the period (unknown). **Zero all period** lists the charts whose recorded days are all 0 in the period and the period before; a fall to zero keeps its chart, and status codes never count (0 is Paused). Each name keeps its hide button. Yesterday keeps its number tiles.
- A group with no chart, top queries or breakdown left shrinks to its heading, its sources and those lines, without a collapse toggle. Source warnings stay as they are.
- Breakdown tabs with no rows in the period are left out. A block with no tab left becomes a name on the group's no-data line; empty Goals leave with Conversions.

## Chart chrome

- **Legend:** once per group, not per chart.
- **Unit line** ("Count", "Milliseconds"): removed; units live in the number formatting (ms, %, score /100).
- **Coverage:** shown only when incomplete ("27 / 30 days recorded"). Snapshots keep "Observed 1 Nov"; when every value in a block shares the date (Page speed), it is shown once in the block caption.
- **Partial:** today's incomplete value is drawn in the chart itself (dashed last segment, hollow last point, "partial" in the tooltip) instead of a badge on every card. The Partial badge remains only when earlier dates are incomplete.
- **Hide chart:** in **Customise** (below). Top queries and breakdown blocks keep their own hide icon per data source, on hover and keyboard focus and always visible on touch screens.
- **Daily values:** stays per chart as a quiet "Daily values" link that expands the existing table in place.
- **Provider label:** on each chart only when the group has more than one provider.
- **Aligned dates:** all charts in a period share the same x-axis; hovering one chart shows a crosshair at the same date in every chart and that day's value in the hovered chart.

## Top queries

Search Console and Bing data sources also report their top search queries. The **Search** group ends with a full-width **Top queries** block (the group is never paired at half width when it has one):

- Lists: **Clicked** (queries with clicks, most clicks first; the default unless nothing was clicked), **Ranked** (every query, most impressions first, including queries without clicks) and **Opportunities** (average position 4–20, at least 10 impressions and a click-through rate below the site's average, most impressions first). The tab counts follow the selected data source.
- Columns: query, clicks with the change against the window before (index arrows and colours), impressions, CTR, average position with its change in positions (a lower position is better: ↗ means it moved up; coloured from one whole position). Queries missing from the previous window are labelled **New** when that window has data.
- 10 rows per list; **Show all :count** expands the table in place. Long queries are truncated with the full text on hover; on phones the table scrolls inside its frame.
- One source switch (**Google Search Console** first, then **Bing Webmaster**) when both are connected; their positions and windows are never merged.
- Caption: provider, window and **Partial** while Google's latest dates are not final. Query windows end on the provider's latest reported date, so they can end before the page's period: Search Console uses the same number of days (for example 3 Oct – 1 Nov), Bing reports weekly and uses the latest 1, 4 or 13 weeks ("Weekly data: 4 weeks to 30 Oct"). When the listed queries hold less than 95 % of the site's clicks for the same days, the caption says so ("These queries account for 71 % of the site's clicks; Google leaves out rare queries.").
- The block can be hidden per data source like a chart (hidden-chart key `top_queries`) and is restored from **Hidden charts**. The chosen source, list and expanded state survive the hourly refresh.
- **Monthly archive.** When months are archived, a menu beside the heading offers the current window (**Last 30 days**) and each archived month, newest first (`?queries=2026-10`). A month is compared with the month before (**vs September 2026**); a second menu picks another archived month or **No comparison** (`?compare=2026-06|none`). The caption names the month and the comparison ("October 2026 · Compared with September 2026"; Bing: "Weekly data: 4 weeks dated in October 2026"). **New** means the query is not among the compared month's stored queries. A source without that month says "No queries were archived for October 2026." Unknown months fall back to the current window.

Storage: `search_queries` holds, per data source and window (7, 30, 90 days and the window before each), the top 500 queries by clicks (Search Console sorts by clicks; previous windows keep only queries of the current one). Every collection replaces the source's rows as one snapshot (`CollectionResult::$queries`).

The archive is `search_query_months` (one row per source and calendar month: dates covered, Bing's week count, number of queries) with `search_query_month_rows` (query, clicks, impressions, position; top 1,000 per month). A month is written once, after its data is final, and never replaced or pruned (`CollectionResult::$queryMonths`; `SourceConfiguration::$archivedQueryMonths` tells connectors which months exist). Search Console archives complete months whose last day is final, newest first, four per collection, back to its 16-month limit, so a new source fills its history over its first day of syncs. Bing groups its weekly rows by the date of each week and archives a month once a later week exists (the oldest month only if its first week is still kept). Archived months move with their project to another workspace and are deleted with their data source.

Built by `Services\SearchQueries`; view `partials/search-queries`. Tests: `tests/Feature/SearchQueriesTest.php` and the Search Console/Bing cases in `tests/Connectors/ProviderConnectorsTest.php`.

## Suggestions

Open **Suggestions** in the project header. Search opportunities reuse `SearchQueries` for the stored 90-day window, kept separate by provider, excluding social profiles. The first ten are displayed with their actual window and partial-data status. Nothing calls a provider when you open the page.

**Internal link opportunities** require an enabled Search Console website property for the project’s domain and an imported own sitemap. An editor can request one scan per day; the `ScanImprovements` job claims the generation once and runs in its workspace. It checks up to ten exact queries against final Google page data for a 90-day window ending four days before the scan. A target must be the dominant returned page (at least 60% of the returned impressions), have at least ten impressions, position 4–20 (rounded), and be in the current sitemap. The scan reads at most 40 public HTTPS pages of the project, prioritizing targets, earlier suggestions, top search pages and a rotating sample of the other sitemap URLs. No redirects, URL credentials, query strings, competitor sites, noncanonical or noindex pages, or private network endpoints. Robots rules are respected conservatively, including decoded and normalized paths; an unavailable robots file other than 404/410, an HTML fallback, or unusually large rules prevent reads. Relative links use the same-site document base when present; external bases are skipped. Only article or main content is checked, excluding navigation, hidden content, introductory paragraphs and paragraphs with existing links. Exact phrases take priority over variants such as hyphenated words, reversed pairs and connecting words. A compound can split when both words occur in the destination heading. The rotating sample gives priority to folders matching the target language prefix. When the query, heading and a short paragraph share topic words, you may see a suggested sentence in the page language. It uses the target heading and shows the original paragraph (up to 300 characters). Review the fit before adding a link. No text is rewritten. Up to three new links per source, one per target, and no link between explicit different document languages.

The `improvement_scans` row is workspace/project scoped and bound to the input source identities. It stores up to 80 entries including the short source passage for a draft. It excludes HTML and credentials. Dismissed links are skipped while retained; a later successful scan verifies a link in body content. Missing or unreadable pages are not treated as missing links. Verified links retain the first query/page evidence, with the latest evidence when available for that pair; these 90-day windows can overlap and do not establish causality. No automatic edits, AI service, paid SEO lookup or scheduled crawling. A source deletion or project transfer removes the snapshot. A failed scan keeps prior results. A full production audit requires a larger sample or repeated scans; scan coverage and age are shown on the page.

## Top pages, countries and devices

The last block of the **Search** group, below Top queries. It uses the same table, source switch and window rules:

- Tabs: **Pages** (default), **Countries**, **Devices**. Columns: item, clicks with the change against the window before, impressions, CTR, average position with its change. Items missing from the window before are labelled **New**. 10 rows, then **Show all :count** (up to 100).
- A page shows only its path when all pages are on one host, otherwise host and path; the link and the tooltip hold the full address. Only `http(s)` addresses become links.
- Bing has pages only; its other tabs say so. With only Bing connected the block is called **Top pages** and has no tabs.
- Lists refresh about once a day, so their dates can be a day behind the charts. Yesterday and custom ranges show the closest stored window and say so.
- Hidden-chart key `search_lists`, per data source.

Storage: `search_breakdowns` (`CollectionResult::$searchLists`, replaced per dimension in `$searchDimensions`). Built by `Services\SearchBreakdowns`; view `partials/search-breakdowns`. Tests: `tests/Feature/SearchBreakdownsTest.php`.

## Audience breakdowns

Website analytics sources add three full-width blocks after their charts ([providers](PROVIDERS.md#audience-breakdowns), [metric rules](METRICS.md)): **Acquisition** (tabs **Channels**, **Referrers**, **Landing pages**, **Campaigns**) and **Locations and devices** (**Countries**, **Regions**, **Devices**, **Languages**) end the Audience group; **Goals** ends the Conversions group. They reuse the Top queries behaviour: one source switch when several analytics sources report, tabs with item counts, 10 rows and **Show all :count**, and the chosen source, tab and expanded state survive the hourly refresh. A tab appears when any source of the block has stored rows for it; a source without that list says the provider has not reported it yet. **Regions** (shown as the country and the ISO 3166-2 code, for example United States · CA) and **Languages** (regional variants are one language, named in the interface language) are read from Google Analytics 4 and Umami only, so the other providers' sources never show those two tabs.

- **Channels** with daily data follow the reporting period exactly: a stacked bar chart of visits per day (the five largest channels in table order, then **Other channels**; missing days stay empty, the tooltip lists the day's channels and total) and a table of visits, change against the previous period and share of the period's visits. Umami's channels are a period list of visitors without the chart.
- Lists show the stored window closest to the period, with the note "Breakdowns are stored for the last 7, 30 and 90 days; this shows the last :days days." for Yesterday and custom ranges. Columns: item, visits (or visitors, conversions; Umami's goals are **Events**) with the change against the window before, and **Share** with a bar. Visitor lists have bars against the largest row and no share, with the note that one visitor can appear in several rows. Items missing from the previous window are **New**. Countries use their names in the interface language.
- **Bounce rate** and **Average visit duration** join the Audience charts (bounce rate is lower-is-better; durations read "1 min 35 s"). **Conversions** gets its own group after Audience. These charts, and the Conversions group, are left out when a source has no data for them in the period, instead of listing them as empty.
- Each block can be hidden per data source like a chart (hidden-chart keys `acquisition`, `locations`, `goals`) and restored from **Hidden charts**.

Built by `Services\AudienceBreakdowns`; view `partials/breakdowns`. Tests: `tests/Feature/AudienceBreakdownsTest.php` and `tests/Connectors/AudienceBreakdownsConnectorTest.php`.

## Change indicator

Matches the index (`partials/overview-change`): ↗ / ↘ / →, one decimal below 10 %, whole numbers from 10 %. Colour applies from 10 % and depends on the metric's polarity:

- Higher is better: visits, visitors, page views, average visit duration, conversions, active users, key events, clicks, impressions, indexed pages, commits, PRs merged, pipeline runs succeeded, downloads, release downloads, followers, uptime, lab score.
- Lower is better (a rise is red): bounce rate, open issues, pipeline runs failed, response time, every LCP / INP / CLS / TBT value.
- Neutral (never coloured): lines changed.

Large charts also show the previous-period value in words ("468 in the previous 30 days"). No percentage is shown when the previous period is missing or zero (existing rule).

Snapshots (page speed values, open issues, indexed pages, uptime, response time) show a difference in their own unit instead of a percentage: the latest value against the last value of the previous period (`+12` for a score, `−500 ms`, `+0.40 pp` for uptime, `±0` when unchanged; `partials/snapshot-change`). It is coloured by the same polarity from a 5 % relative change. Monitor status has no difference. The overview's uptime column has a sparkline of the lowest daily uptime among a project's monitors, scaled to its own range so small dips show. Over more than 60 days the overview's sparklines keep 60 points (`DashboardData::SPARKLINE_POINTS`): each averages the known days it covers, uptime and page speed take the lowest of them, and a stretch without a known day stays a gap.

## Page speed

Values carry the published thresholds as a quality label (Good / Needs improvement / Poor) and colour: score ≥ 90 / 50–89 / < 50; LCP ≤ 2.5 s / ≤ 4 s / > 4 s; INP ≤ 200 ms / ≤ 500 ms / > 500 ms; CLS ≤ 0.1 / ≤ 0.25 / > 0.25; TBT ≤ 200 ms / ≤ 600 ms / > 600 ms. Lab values and real-user values stay separate, and real-user page and site values stay separate rows; the tested URL, device and Lighthouse version stay in the group heading, and the observation date is shown once per block (lab, real users) instead of on every value.

## States

- **Failed source:** a warning in its group heading ("Search Console needs attention · existing history shown") with the Review link; its charts keep their history.
- **Delayed source:** a quiet note in the group heading.
- **Paused source:** "Paused" label beside the provider; charts unchanged.
- **First import pending:** the group shows its heading with a single line "First import running"; no placeholder charts.
- **All charts of a group hidden:** the group is omitted, except in Customise, where it stays with its **Hidden:** list; the existing "N charts hidden · Show" line remains at the end of the page for charts hidden per data source.
- **No sources:** the existing empty state.

## Events

Event markers stay on the large and small charts. The legend's event count and the header's **Events** link open the events page; clicking a marker (or Enter on a focused chart at a date with events) opens that event there. See [EVENTS_PAGE.md](EVENTS_PAGE.md).

## Responsive

- ≥ 1100 px: six-column grid as above.
- 700–1099 px: large charts take the full width; smalls two per row; paired groups stack.
- < 700 px: summary row becomes a two-column grid; large chart full width at about 160 px; smalls two per row as compact tiles (number, change, sparkline); header controls wrap below the title; period control full width.

## Accessibility

Keep the current canvas labels, keyboard date inspection, live announcements and the daily-values table for every chart. Group headings are h2, chart titles h3. Colour never carries meaning alone: changes keep arrows and signs, quality labels keep words, status cells have text equivalents.

## Customise

On **All metrics**, editors press **Customise** (beside the group links) to change this project page for everyone in the workspace; viewers and the read-only demo do not see it.

- Groups move with ↑ / ↓. Charts move with ← / → within their group, switch size (**L** large, **S** small, **N** number) and are hidden with **Hide**. A strip or a line-list chart can only be hidden.
- A hidden chart is hidden for every data source. In Customise its group lists it under **Hidden:** with **+ Name** to show it again; Project settings lists it under Hidden charts as "Every data source". Showing it also clears any per-source hide of that metric.
- The host's **SEO** group has no Core charts, so it is hidden as a whole (`hideGroup`, `showGroup`). Hidden, it stays in Customise as a heading with **Show**, leaves every other view, and Project settings lists it under Hidden charts. A status link to it then opens Project settings.
- Stored in `project_layouts` (one row per project, `kind` group or chart, `key`, `position`, `size`, `hidden`); a row that matches the default is deleted. Concurrent edits: the last write wins.
- Once charts in a group are ordered, the first stays the lead only if it is still first; a large chart after the first spans the full width.
- **Reset to suggested** (with confirmation) deletes the project's layout. **Done** leaves Customise.

## Implementation

- Layout rules live in `src/Metrics/ProjectLayout.php` (groups, lead and sizes, grid spans, half-width pairing, polarity, page speed thresholds, value formatting). `src/Livewire/ProjectCharts.php` passes its rows, the project's overview summary and source status counts to `resources/views/components/project-charts.blade.php`, which now also renders the page header.
- Partials: `project-group` (heading, sources, legend, source notices, grid, group arrows and the Hidden list), `metric` (sizes `l`, `s`, `n`, pills) with `metric-variant` (one source's number, chart and foot), `chart-edit` (Customise controls), `group-controls` (a group's arrows and, for the host's group, Hide or Show), `hidden-group`, `metric-strip` (monitor status), `metric-lines` (the no-data and zero lines), `page-speed`, `source-notice`, `chart-hide` (top queries and breakdowns). `overview-change` takes an optional `polarity`; its classes are `is-good` / `is-bad`.
- Charts stay on Chart.js (`resources/js/app.js`): sizes `l`/`s`/`n`, dashed segment into partial dates with a hollow end point, a shared crosshair by reporting date, and group legends that toggle a series on every chart of the group.
- Differences from the mockup: small charts also draw event markers (otherwise events tied to a second source would appear on no chart); number-tile sparklines are not anchored at zero; daily-value tables list the newest date first.
- Saved views: `Http\Controllers\ProjectViewController`, `resources/js/project-views.js`, `partials/project-view-switch`.
- Tests: `tests/Feature/ProjectPageLayoutTest.php`, `tests/Feature/ProjectLayoutTest.php`, `tests/Feature/ProjectCustomiseTest.php`, `tests/Feature/ReportingPeriodTest.php`.

