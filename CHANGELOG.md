# Changelog

## 2.9.0 — 2027-01-01

- **The host's SEO section is a chart group like the others.** It sits after **Search** (before, always at the top), moves with **Customise**, can be hidden as a whole, and can be part of a custom view. The **Search** preset still shows it. Saved views and links that list `search` no longer include it; add `seo`.
- **A managed source its owner turned off leaves the project index and the project page.** Project settings and the project page's source count still list it. A page with nothing else says that automatic collection is paused.
- **Competitors** can be part of a saved view; before, it was dropped when saving.
- For hosts: `ManagedSource` has a new last argument `active` (default `true`); pass `false` when the owner turned the source off. Report results to the group `seo` (`ProjectLayout::HOST_GROUP`); `search` still works. Give the section of `metribay.project_search.view` the id `group-seo` and include `metribay::partials/group-controls` for its Customise controls ([providers](docs/PROVIDERS.md)).
- Four new strings in all twelve languages. No migration. Hosts must publish the new assets.

## 2.8.1 — 2027-01-01

- **Security update for the standalone host and the Docker image.** spomky-labs/cbor-php 3.5.2 fixes a medium-severity denial-of-service flaw: crafted data could make the decoder behind passkeys take seconds and exhaust memory (GHSA-g5f9-xc77-6mhq).
- If you install Core as a Composer package, run `composer update spomky-labs/cbor-php` in your own app.
- No change to the package's code, assets or strings. No migration.

## 2.8.0 — 2026-12-31

- Internal link scans now use the host’s credential resolver so managed Google connections work.
- The scanner finds natural variations such as “reporting for clients” and shows draft sentences separately from existing text. Scans prioritize pages from the target language folders within the same 40-page limit. Review each link before editing your site.
- No migration or configuration changes.

## 2.7.0 — 2026-12-31

- **Suggestions** in the project header brings together the saved 90-day search opportunities and a read-only internal-link scan. With Search Console and an imported own sitemap, an editor can scan once a day: up to ten exact queries, forty public HTTPS pages and eighty stored results. See the existing anchor, source page, target page and final Google query/page evidence. Dismiss a suggestion or run another scan to detect a link. The original and latest available evidence remain separate; this is a sample, not a full-site audit or a claim that the link caused a ranking change.
- For hosts: migrate `improvement_scans`; the new job runs on the existing default queue and uses the existing workspace access, provider request budget and pinned public HTTPS transport. A source deletion or project move removes the saved scan. No new configuration or assets. All twelve languages.

## 2.6.1 — 2026-12-29

- **Security updates for the standalone host and the Docker image.** Livewire 4.4.14 fixes a critical remote code execution flaw in paginated components (GHSA-cj62-77f8-5j8p). Core's own components don't use pagination, but a host that adds one is affected. egulias/email-validator 4.0.7 fixes two high-severity flaws in checking email addresses, one of them SMTP command injection (GHSA-gqww-hx7q-rvqm, GHSA-8fc8-4g95-gg3h). league/commonmark 2.12.1 (medium) and nette/utils 4.1.7 (low) are updated too.
- If you install Core as a Composer package, run `composer update livewire/livewire egulias/email-validator league/commonmark nette/utils` in your own app.
- No change to the package's code, assets or strings. No migration.

## 2.6.0 — 2026-12-27

- **Start a project with just a website address.** **Add project** asks for the address and needs no other account. Metribay finds the sitemap (from `robots.txt`, then the usual places), adds it, and adds page speed when the host runs the PageSpeed key. The sitemap's events start off, so a new project doesn't open with hundreds of them; turn them on in **Manage data source**. It keeps the host the site answers on, with or without `www.`, because Google's field data belongs to that address. Creating a project by name is still there, one click below.
- **Follow a competitor.** The next step asks for one competitor's website and follows its sitemap: how many pages they add, when, and links to the ten newest. A new **Competitors** group shows it. The pages have metrics of their own (`competitor_new_urls`, `competitor_urls`), never become events, and stay out of the project's content totals and the report's summary. The page is also linked from sitemap setup and from a new suggestion on the project index.
- **A sitemap that is too large says so**, during setup when Metribay can tell, and otherwise on the project page (`SitemapTooLarge`). Before, it showed only `ConnectorException`.
- The sample portfolio follows a competitor of Driftwood.
- For hosts: `SourceSetupPersistence::persistProject()` wraps a new project together with its first data sources; override it if you enforce quotas in `persist()`. New routes `metribay.projects.start`, `metribay.projects.competitor` and `metribay.projects.competitor.store`. The setup lookup may take up to about 25 seconds, so web request timeouts must allow that.
- 35 new strings and one removed, in all twelve languages. No migration. Hosts must publish the new assets.

## 2.5.1 — 2026-12-26

- **A lost Search Console verification says so.** When Google no longer lists the connected account as a verified user of the property, the project page, the project settings and **Check provider access** now say that and what to do. Before, they showed only `ConnectorException` or a general message.
- For operators: a successful collection that had to skip an optional list or metric, such as the top countries, keeps the reason in `sync_runs.error_detail`. Before, the reason was only in the log's context, which a host can drop.
- Two new strings in all twelve languages. No migration.

## 2.5.0 — 2026-12-26

- **Google AI features.** Search Console data sources record **Google AI impressions** and **Google AI clicks**: how often the site appeared in AI Overviews and AI Mode, and how often someone clicked. Google already counts both in the site's impressions and clicks, so they are charts of their own and never added to them. Google reports them from 18 May 2026; an existing data source reads that history at its next sync.
- **Top pages, countries and devices.** The **Search** group has a new table with clicks, impressions, CTR and average position for each page, country and device, compared with the days before. It covers the last 7, 30 or 90 days and refreshes about once a day. Bing reports pages only. Pages are counted one by one, so together they can exceed the site's total.
- **Social profiles from Search Console.** A YouTube, Instagram, TikTok or X property can be added as a data source next to the website. It has its own **Profile impressions** and **Profile clicks**, and stays out of the website's search totals, project findings, monthly report queries and project index.
- **GitHub stars**, and **Active installs** and **Plugin rating** from WordPress.org. All three are daily snapshots from the first sync on: GitHub and WordPress.org don't offer a history. WordPress.org rounds installs down, and a plugin without ratings has no rating.
- When the AI figures or a top list can't be read, the other metrics are still saved and the stored lists stay.
- For hosts: one new table, `search_breakdowns` (run the migration), and new `CollectionResult` fields `searchLists` and `searchDimensions`, `SourceConfiguration::$storedMetrics`, `Source::isSocialProfile()` and the `Source::searchSites()` scope. Use that scope instead of `kind = gsc` for anything about the website's own search traffic. Publish the new assets.
- Seventeen new strings in all twelve languages. The sample portfolio includes all of it.

## 2.4.3 — 2026-12-26

- **The first import appears by itself.** While a data source waits for its first import, the project page and the overview refresh every five seconds, for up to ten minutes, then hourly as before. The page promised this already but only refreshed after an hour.
- **Feed and sitemap addresses are checked during setup.** An address Metribay can't read is refused with a reason and can be corrected, instead of becoming a data source that always fails. Setup reads only the first document of a sitemap index. A site that answers "too many requests" doesn't block setup. Feed and sitemap connectors gain `checkAddress()`; `ConnectorRegistry::content()` returns them.
- **Creating a project opens Add data source**, as its steps promise, instead of the empty project page.
- Cards on the project index show **Recent findings** only when there was data to check, and otherwise use the project page's wording instead of "Nothing unusual in the last 30 days".
- WordPress.org setup no longer mentions a connected account. A failed data source without an account isn't told to check one, and "Existing history is shown below" appears only after a successful import.
- **A data source that never imported anything can be deleted** in Project settings (`DELETE sources/{source}`, `DataDeletion::emptySource()`, `Source::neverImported()`). One with stored history can still only be paused. An import that is running when its data source is deleted ends as cancelled instead of failing.
- **Report, view, period and Customise controls wait for the first data source** on the project page and the project index.
- Connecting Google says that access is read-only.
- The demo banner offers the 31-day trial; it still said 14.
- Eleven new strings and two removed, in all twelve languages. No migration. Hosts must publish the new assets.
- **Security update.** The standalone host and Docker image move to nesbot/carbon 3.17.0 (GHSA-5cvh-686p-h46c, medium, and GHSA-3hfg-7jjg-93f8, low: very long date text could use up processing time).

## 2.4.2 — 2026-12-25

- **Data sources keep their order.** `Project::sources()` now returns sources in the order they were added. It had no order, so on PostgreSQL a project's sources could change places on its page after an import. No figures change. A host that sorts this relation itself must use `reorder()` instead of `orderBy()` or `latest()`, or its order only breaks ties. No migration or new string.
- `scripts/capture-demo.mjs` can cut out one section of a page (`revenue-tallybird`), and the security audit workflow scans for secrets even when an advisory check fails.

## 2.4.1 — 2026-12-25

- **Unfinished days are no longer marked low.** On the project index, a day whose numbers aren't final yet (usually today) can still be marked high, but not low, and it no longer counts towards the usual day. This covers cards, sparklines, the **Last :count days** column and the **All projects** row. An uptime fall today is still marked. `UnusualDays::mark()` takes an optional list of partial days. No migration or new string.
- **Quiet weekends are no longer marked low.** A low day on the project index must now also be at half or less of what the same weekday usually brings, judged by the four weeks before. Sites that are busy on weekdays no longer show a low Saturday and Sunday every week; a real weekend fall is still marked. The volume floor applies to the usual weekday too. High days, uptime and project findings are unchanged. No migration or new string. Rules: docs/PROJECT_INDEX.md.
- **Security update.** The standalone host and Docker image move to spomky-labs/pki-framework 1.6.5 (GHSA-p4fv-3wh4-fgcj, medium: a crafted certificate chain could use up to 8 seconds of processing).

## 2.4.0 — 2026-12-22

- **Stripe data source.** A workspace owner can connect a Stripe account with a restricted key (Balance: Read and Subscriptions: Read) and follow daily **net revenue**, **monthly recurring revenue** and **paying subscribers**. Each currency is its own data source and nothing is converted. Net revenue is after processing fees and includes tax, before refunds and disputes; it goes back over the chosen history. Stripe only shows current subscriptions, so MRR and subscribers start on the day the source is added. Totals are calculated in memory: customer IDs and subscription records are never stored. Keys that can read customers, charges, payment intents or invoices are refused, at setup and on every collection. **Stripe net revenue** can be a project index column or card metric, and monthly reports include the three metrics. New `StripeConnector` and [docs/STRIPE.md](docs/STRIPE.md). No migration. New strings in every interface language.
- The Paddle note under **Revenue** now shows only when the project has a Paddle source.
- **Security update.** The standalone host and Docker image move to league/commonmark 2.11.1 (GHSA-3jp3-hwvj-8g9p, medium: crafted Markdown tables could use up the memory limit).

## 2.3.2 — 2026-12-21

- **Security update.** The standalone host and Docker image move to Laravel Fortify 1.45.0, which fixes a low-severity login throttle bypass using characters the database collation ignores (GHSA-j2hx-42rj-gx4f). It brings laravel/passkeys 0.3.1 and patch releases of the WebAuthn libraries; passkeys registered earlier keep working. laravel/passkeys 0.3.1 now turns a failed registration check into a refused passkey itself, so Core's own `StorePasskey` override is removed and the constraint is raised to `^0.3.1`. The Fortify constraint is unchanged, so hosts should update `laravel/fortify` in their own lock. No migration, configuration or new string.

## 2.3.1 — 2026-12-17

- **Security updates.** The standalone host and Docker image move to Symfony 8.2.2 (fixes published 2026-12-16 in http-foundation, http-kernel, routing, mime, mailer, serializer and error-handler, including trusted forwarded-header parsing, HttpCache poisoning, access-control bypasses through optional or localized routes and SMTP header injection) and Guzzle 8.8.1 (a proxy header honoured from requests on CLI servers). No migration, configuration or new string.

## 2.3.0 — 2026-12-17

- **Failed collections keep their reason.** `sync_runs` and `sources` gain `error_detail`: the bounded, credential-free connector message behind a failure (for example "GitHub returned HTTP 502. Check access, configuration, and provider limits."), next to the error class in `error_code`. Other exceptions store only their class, as before. A success clears it. `Collector::errorDetail()` builds it. Migration `2026_12_17_000001_add_collection_error_detail`. The project settings hint is unchanged; no new string.
- **Retried attempts are warnings.** A failed collection attempt that the queue will retry is reported at WARNING as `Metribay\Core\Jobs\CollectionAttemptFailed` ("Collection attempt failed; it will be retried."). Only the job's last attempt (the fourth failure since it was queued) is still reported at ERROR with the old message, so a short provider outage that recovers on retry no longer produces error logs. A request-limit failure (`ProviderRequestLimit`, `RequestLimited`) is not retried within minutes: it logs one warning and the next scheduled sync tries again. Hosts that filter log messages should allow both new phrases.
- **GitHub rate limits are named.** GitHub answers of 429, 403 with an exhausted budget or `Retry-After`, and GraphQL `RATE_LIMITED` errors now fail as `ProviderRequestLimit` ("request limit reached; scheduled imports will retry") instead of a generic HTTP or GraphQL error. Other GraphQL errors name up to three GitHub error types, for example "(SERVICE_UNAVAILABLE)".
- **Scheduled syncs are spread out.** `metribay:sync` delays each queued source by a fixed per-source offset within `metribay.collection.spread_minutes` (default 15, environment `METRIBAY_COLLECTION_SPREAD_MINUTES`, 0 restores the old burst, maximum 120), so providers and shared connections get a steady trickle instead of every source at the top of the hour. `--source`, `--inline` and syncs started from the interface run at once.

## 2.2.0 — 2026-12-13

- **Regions and languages in Locations and devices.** Google Analytics 4 and Umami sources now also report **Regions** (as an ISO 3166-2 code, shown as the country and the code, for example "United States · CA") and **Languages** (the browser language; `en-GB` and `en-US` count as one English), top 100 per 7, 30 and 90-day window like the other lists. The tabs appear once a source has stored rows; Plausible, Matomo and PostHog sources do not report them. They read `regionId` and `languageCode` (GA4) and the `region` and `language` metrics (Umami): twelve more provider requests per source and day (two lists, six windows). No migration. New strings for the interface languages follow (Regions, Languages, Region and two explanations).
- **Quota and rate limits are named, and stop the run.** When Google Analytics answers 429, or 403 with a quota status, or Umami answers 429, the data source now says the provider is limiting requests (new `RequestLimited`, a `ConnectorException`) instead of "returned HTTP 403. Check access". The remaining lists and closed-month reads are not requested in that run; stored lists stay and the next sync retries. Any other 403 is still an access error. No migration.
- **Visitors-only lists keep merged items.** Umami counts visitors only, so when two of its items became one (laptops with desktops, or one language's variants) the merged item had no value and disappeared. Their visitors now add up, which can count a person who used both twice. Providers that report visits are unchanged. No migration.

- **Revenue on the project index.** **Paddle net revenue** and **Store revenue** can now be a table column or a card metric, like any other metric (**Customise** → **Add a column** / **Add a metric**). Amounts show in their own currency and are never converted or added across currencies: a project or the **All projects** row with several currencies lists one amount per currency ("€1,250 · $40"), without a change figure or sparkline. No migration. No new string.

## 2.1.0 — 2026-12-11

- **Two menus that match their buttons.** The workspace name in the header now opens the workspace menu: your role (owner or member), **Overview**, **Projects and sources** (the Settings page, renamed in the menu only) and any workspace items the host adds, each with an icon and a one-line description. The avatar menu is only about you: identity, **Profile and preferences**, personal host items, help and **Sign out**. The **Workspaces** link no longer sits in the avatar menu.
- **Help from every page.** A **?** button next to the avatar (and the same section in the avatar menu) links to the docs page for the current screen, **All docs**, host help items and, when `metribay.support_email` is set, **Contact support**. New `Metribay\Core\Support\Docs` builds the docs addresses in the interface language; `ProviderCatalog::docsUrl()` uses it with unchanged output.
- **One profile page, with room for host sections.** **Profile and preferences** lists its sections at the top and renders sections supplied by the host after Core's own, each reachable as `/profile#id`.
- **New icons** for the menus: `users`, `plug`, `book`, `books`, `help`, `megaphone`, `receipt`.
- **Host integration.** Navigation entries in `metribay.navigation` accept `ability` (checked with `WorkspaceAccess::allows()` on workspace entries), `description`, `status_view` (a Blade view rendered with `$navigationWorkspace`, for a small badge) and `section => 'help'` (help menu instead of the account menu). New keys: `metribay.docs_pages` (route name pattern to docs page, first match wins, `null` for no page), `metribay.profile_sections` (list of `['id', 'view', 'label'?]`; the view receives `$user`), `metribay.profile_description` (text under **Profile and preferences** in the avatar menu) and `metribay.support_email` (documented now; it existed). Hosts replace the default `partials/workspace-switcher` and can include `partials/workspace-menu-items` at the top of their own menu. The menu string "Profile & preferences" is now "Profile and preferences"; "Settings" in the workspace menu reads "Projects and sources". No migration. New strings for the interface languages follow.

## 2.0.5 — 2026-12-10

- **Security updates.** The standalone host moves to Laravel 13.46 (fixes for trusted-proxy `X-Forwarded-Prefix` URL injection, an open-redirect bypass and `distinct` validation bypasses), Carbon 3.15.2 (two quadratic-time formatting and interval-parsing issues), Guzzle 8.6.5, Livewire 4.4.12 and Symfony 8.2.1. Front-end: Chart.js 4.6.3, Vite 8.4.2 and vanilla-cookieconsent 3.3.1. The dev-only `laravel/mcp` advisory, which has no fix yet, is recorded as an accepted exception in `standalone/composer.json`. No migration, configuration or new string.
- **Monthly reports stay inside the page.** A very long search query in **Top queries** no longer widens the table past the window and scrolls the whole report sideways; the query now wraps. No migration, configuration or new string.

## 2.0.4 — 2026-12-07

- Monthly reports can render one host-supplied summary in place of the default summary, with the existing default and optional host block available when no replacement is supplied.

## 2.0.3 — 2026-12-07

- Update the standalone host’s passkey dependencies: WebAuthn 5.3.18, CBOR 3.4.3 and PKI Framework 1.6.4.
- Includes the optional monthly report view extension from the 2.0.2 tag.

## 2.0.2 — 2026-12-07

- Hosts can add an optional brief to the monthly-report page through a configured view. The standalone report works as before.

## 2.0.1 — 2026-12-06

- **Cards stay inside the page.** A very long top-page address (for example a `data:` URL that an analytics tool recorded as a page) made every project card in the workspace wider than the window, pushing **Open project** and the side panel out of view and leaving an empty band under the metrics. Cards now keep the page width and such a label is cut off with an ellipsis; long words in findings wrap. No migration, configuration or new string.

## 2.0.0 — 2026-12-06

- **The dashboard fits a phone.** Taps no longer leave a hover behind on the period and view switches, the project table, or the account and workspace menus. Date fields and the project search stay at 16px on a coarse pointer so the page does not zoom in and stay there. The header and footer clear the notch, the status bar matches the page, and a sideways table or an open menu does not drag the page with it. No migration, configuration or new string.
- **The daily screens stay still.** The overview and project headings no longer slide in, so changing the period or the view does not replay that entrance. The account menu and the workspace menu open in place. A jump to a chart group lands immediately. The add-event dialog and the refresh spinner are unchanged. No migration, configuration or new string.
- **The project index has cards and a table.** Up to three projects open as cards: up to nine metric boxes each, with a panel beside them for **Recent findings** (or a line saying nothing was unusual), **Where visits came from** as one share bar, the top three pages and the next step. From four projects the index opens as a table with an **All projects** row on top and, from seven days, a **Last :count days** column that ticks each unusual day. Each person switches between **Cards** and **Table**, and the choice follows their account. Rules: docs/PROJECT_INDEX.md.
- **Calm sparklines.** Sparklines are a grey line with a dot only on an unusual day: at least twice the usual day, or half of it or less, where the usual day is the median of the 14 days before (at least 10 known). A volume floor of 100 keeps small numbers quiet; editors change it per metric under **Unusual days** in project settings. Uptime days below 99.5 % are marked down. High days are marked in the accent colour, low days and outages in amber, and missing days are shaded; a key sits below the projects. Cards tag the latest such day (**High · 15 Nov**). Page speed and uptime lines use a fixed scale so projects compare.
- **Customise the index.** Editors order projects, choose each card's metrics and the table's columns for the whole workspace, and can **Reset to suggested**. Viewers and the demo cannot. This order replaces sorting by a column header (the `sort` link parameter is ignored); projects are sorted by name until someone moves one.
- **One next step per project.** A card can suggest what to connect next (visits, search, uptime, page speed or release downloads, or a first data source for a new project). **Not now** hides it for that project.
- **One chart per metric on the project page.** Sources that report the same metric share one chart with a pill per source. Separate counts (Google and Bing clicks, two repositories) get an **All** pill that adds them up; the same visits measured by two tools are shown one at a time and never added, with the other tool's count named under the number. Unique visitors and ratios are never summed.
- **Customise the project page.** On **All metrics**, editors move groups and charts, set a chart to large, small or a number without a chart, and hide or show charts for everyone in the workspace. A chart hidden this way is hidden for every data source and is listed in project settings.
- **Saved views are shared.** **Save view** now stores views on the server for everyone who can open the project; only editors change them. Views saved in a browser before are offered once to an editor: the first editor to keep them sets the list, and later editors' views are added under new names only.
- **Display preferences follow the account.** Theme, number format, spacing, cards or table and folded project groups are saved on the user, so they apply on every device. A browser's earlier choices are copied to the account once.
- Five migrations: `users.preferences`, `projects.display`, `projects.position` with `workspaces.overview_columns`, `dismissed_suggestions`, and `project_layouts` with `project_views`. Moving a project to another workspace takes its layout, views and dismissed suggestions; deleting it removes them. 84 new strings in all twelve languages. No configuration change.

## 1.15.0 — 2026-12-04

- Branded error pages in all app languages guide users back to the app. Server errors show a copyable reference when a request reached the app.
- The standalone app includes an `X-Request-Id` response header and the same `request_id` in Laravel log context. Set `METRIBAY_SUPPORT_EMAIL` to add the error report link.

## 1.14.2 — 2026-12-04

- **The overview handles long ranges.** A workspace overview over about a year or more could fail with a server error, because it built every daily point of every metric for every project, as the project page does, and ran out of memory. It now reads only the metrics its columns show and keeps their daily values as plain numbers (`DashboardData::overview()`); on the sample portfolio a two-year overview needs about 15 MB instead of over 370 MB. Totals, comparisons, partial flags and statuses are unchanged. Daily rows are read as plain rows rather than models, which also lowers the project page's memory.
- **Overview sparklines keep at most 60 points.** Over a longer range each point averages the known days it covers; uptime and page speed take the lowest day, so a dip still shows. A stretch with no known day stays a gap, never a zero. Ranges of 60 days or less are drawn as before.
- No migration, configuration or new string.

## 1.14.1 — 2026-12-03

- **A custom range over two years no longer fails.** A range longer than 731 days was refused with a bare 422 error page, although the **Dates…** menu let you pick one. It now keeps its end date and starts 731 days before it, and the **Dates…** menu opens with a note saying where it starts. Reversed or future ranges are still refused (422).
- One new string in all twelve languages. No migration or configuration change.

## 1.14.0 — 2026-12-03

- **History to collect, per provider.** The data source field **Collection window (days)** is now **History to collect (days)**, with a hint that says what it does: the whole window is read when collection starts or resumes, or after the number is raised; later collections fetch only recent days (Git, feed and sitemap sources read the whole window every time, and the hint says so). Each provider has its own default and maximum (`ProviderCatalog::historyWindow()`): a new Search Console source collects all 486 days (16 months) Search Console keeps, and its maximum is 486 instead of 366. Other providers keep 180 by default and 366 at most, because GA4 and Matomo would report zeros for days before a property existed and the rest have no verified limit. Bing and UptimeRobot no longer show the field, since it never changed what they collect. Existing data sources keep their window.
- **Raising the window backfills it once.** Saving a longer window, or turning **Collect automatically** back on, now queues one full collection of the window. Before, a longer window only took effect on the next weekly full sync. Lowering the window deletes nothing.
- Five new strings in all twelve languages; two unused strings removed. No migration or configuration change.

## 1.13.0 — 2026-12-03

- **One date filter everywhere.** A workspace's project overview now picks its period the way a project page does: **Yesterday**, **7 days**, **30 days** and **90 days** links and a **Dates…** menu for a custom range, in place of the period menu and its separate **Change dates** form. The chosen group and sorting stay when the period changes. An invalid custom range is refused (422), as on the project page. Both pages share one view (`partials/period-switch`).
- **New finding: a jump in visits from one channel.** A project's **Overview** now flags a day in the last week whose visits were at least twice the usual day and at least 100 above it, when one channel (for example Direct) brought most of the extra and the other channels did not jump too. That pattern is often bot traffic or a link tagged with the wrong source. The finding names the channel with its usual numbers and links to **Acquisition** for that day. It uses the daily channel visits Google Analytics 4 and Matomo sources have stored since 1.6.0. Rules: docs/PROJECT_PAGE.md.
- **A feed between posts is no longer Delayed.** An RSS or Atom source counted as *Delayed* when its newest entry was more than three days old, which is normal for a blog that posts weekly. A feed's health now follows its collection only: it is healthy while collection succeeds and needs attention when collection fails or stops. Other sources keep the three-day rule.
- Four new strings and one reworded note ("These checks look for…") in all twelve languages; three unused strings removed. No migration or configuration change.

## 1.12.1 — 2026-12-02

- **Every project group folds.** Conversions and sections added by a host (such as Cloud's SEO) now stay folded when clicked; before, the next redraw opened them again because only a fixed list of groups was remembered. A group's title now folds and unfolds it too, next to the chevron.
- Asset builds (`npm run build`, `npm run dev`) refuse to start when `node_modules` no longer matches `package-lock.json`, so the committed `dist/` always equals CI's build.
- No migration, configuration or new string.

## 1.12.0 — 2026-12-02

- **Quieter project page.** Charts with no data in the period share one line per group instead of a line each, and charts that are 0 on every recorded day (and were 0 before) share a "Zero all period" line instead of a flat chart. A fall to zero keeps its chart. A group with nothing else to draw shrinks to its heading and those lines. Breakdown tabs without rows are left out, and a breakdown with none becomes a name on the no-data line. Every name keeps its hide button; source warnings are unchanged.
- One new string in all twelve languages. No migration or configuration change.

## 1.11.1 — 2026-12-01

- The sample portfolio leaves the newest closed month's report open until the 5th, as `metribay:monthly-reports` does. On the 1st to the 4th it had sealed that month before its analytics month was final, so the report had no top lists.
- Symfony 8.2, league/commonmark 2.10.11, league/uri 7.10.1, Laravel Boost 2.11 and Roster 1.1 in the standalone host; Vite 8.4 builds the bundled assets. No migration or configuration change.

## 1.11.0 — 2026-11-28

- **Monthly report.** After a calendar month closes, Metribay saves one report per project and opens it from the project page. At the top: at most three sentences and up to six key figures, outcomes first (revenue, sign-ups, conversions), then audience. The headline is the largest material move; the next sentence says why it is likely (last month was the exception, an event whose week after moved the figure, one channel or page, or the season) and then comes a collection or uptime problem or a second figure. At most three actions name what to check: a failing or paused source, downtime, the query that lost most clicks, a slower page with the event that lines up with it. Below: listed events, and per data source thirteen months of bars and a compact table against the month before, the same month last year and the 3-month average. Unknown stays unknown, visitors come from the provider's month total, months of different length or with missing days are compared per day, and partial comparison months are marked. Health, outages and events are read from the month itself. `metribay:monthly-reports` refreshes the closed month on the 1st through the 4th UTC, seals it from the 5th and catches up a missed run. Hosts can freeze extra items (`MonthlyReportContributions`) and reorder the rule-based points (`MonthlyReportNarrative::rank()`) without writing text.
- **Calendar months from analytics providers.** GA4, Plausible, Umami and PostHog also read the unique total of each closed calendar month the report needs (three months per collection, up to 14 back), and every analytics connector archives its top lists for closed, final months (`breakdown_months`). A project page range that is exactly a closed month now shows its visitor total.
- The sample portfolio covers 460 days, stores month totals and month lists like the connectors, and seals a report for every closed month.
- New strings in all twelve languages. Additive migration.

## 1.10.0 — 2026-11-28

- The all-projects overview counts host-managed data sources (`ManagedSources`) with each project's own: the project status dot, its "needs attention" note, the workspace attention count and the data-source summary of a project that has only managed sources. The first-dashboard checklist still follows connected sources only.
- `DashboardData::worstStatus()` is public, so hosts and views combine statuses the same way.
- No new strings, migration or configuration change.

## 1.9.0 — 2026-11-28

- Hosts can list data sources they run for a project themselves, without a connected account, through the new `ManagedSources` contract. The project header counts them with the other data sources, and their problems link to where they show on the page. **Project settings** lists them under **Data sources** with their status and a link to their own settings. **Add data source** offers them in their provider group. Standalone Core has none.
- The host's Search content (`metribay.project_search.view`) appears only when the project has a managed source that reports to Search, so a project without one shows no empty section. The `metribay.project_search.settings_view` hook is removed; hosts list the source through `ManagedSources` instead.
- The stacked bar chart can show calendar months, keep a missing value unknown instead of zero and name its total.
- Two new strings in all twelve languages. No migration or configuration change.

## 1.8.0 — 2026-11-27

- New data source: **PrestaShop** (1.7, 8 and 9), in the **Revenue** group. It records **Orders** (valid orders) and **Store revenue** (order totals without tax, converted to the shop's default currency) per day in the shop's timezone. Connect it with the shop's address and a webservice key that may only view orders, currencies and shops; Metribay reads no customer records. Choose the shop from the list or enter its ID, then enter the shop's timezone. Refunds are not subtracted. See [docs/PRESTASHOP.md](docs/PRESTASHOP.md).
- PrestaShop is handled like Paddle: only people who can manage workspace access can add, change or import it, and they confirm that project viewers and exports include its figures. The configuration import and its checkbox now speak of revenue sources rather than only Paddle.
- The Kestrel Photo sample project gains a PrestaShop print shop.
- New strings in all twelve languages. No migration or configuration change.

## 1.7.3 — 2026-11-27

- **Add data source** no longer dead-ends on a property, site or monitor that a paused data source without a connected account already tracks (for example after a project move). The list marks it as already in the project and paused, with **Choose an account** linking to that data source in the project settings. Entering it manually explains the same.
- Two new strings in all twelve languages. No migration or configuration change.

## 1.7.2 — 2026-11-26

- Moving a project to another workspace pauses each data source whose connected account stays behind, as removing an account does. The project page shows **Paused** with **Choose an account** instead of failing on every run with `ConnectorException`. A GitHub releases data source keeps reading its public repository without a token.
- A new migration pauses data sources that an earlier move left switched on without a required account. Their history stays; choose an account under **Manage data source** and turn on **Collect automatically**.
- A sitemap that lists the same URL more than once, within one file or across files of an index, imports again. The URL counts once and keeps its latest lastmod. WordPress SEO plugins often list the blog page in both their page and post sitemaps.
- No configuration change and no new strings.

## 1.7.1 — 2026-11-25

- Security update for passkeys. The WebAuthn library moves to 5.3.17, which fixes six advisories in attestation and metadata checks, CBOR parsing and how decoy credentials are generated. Laravel Passkeys moves to 0.3, which fixes passkey sign-in on iOS Safari. A passkey that can no longer be used now asks you to remove it and register a new one. Passkeys you already added keep working.
- Laravel 13.44, Fortify 1.44, Livewire 4.4.10, Symfony 8.1 components and chart.js 4.6.2. No database migration or configuration change.
- Hosts that pin `laravel/passkeys` need `^0.3`.

## 1.7.0 — 2026-11-22

- **Add data source** is easier to choose from. Providers are grouped by what they measure: **Website analytics**, **Search engines**, **Uptime and speed**, **Publishing**, **Code and releases**, **Social followers** and **Revenue**. Each group says what it is for and what it needs, so a search engine group is clear even if you have never used Search Console.
- Every provider shows one line on what you get from it, how many data sources of it the project already has (for example "1 added") and **No sign-in needed** when it works without a connected account.
- **Find a provider** filters the list by name, what it measures or group, and ignores accents.
- Each provider links to its **Setup guide** on metribay.com, in your language. After you choose a provider, a link to the same guide stays above every step.
- Hosts can change the docs address with `metribay.marketing_url`. New strings in all twelve languages. No database migration or configuration change.

## 1.6.0 — 2026-11-19

- **Audience breakdowns** for Google Analytics 4, Plausible, Umami, Matomo and PostHog (website and product usage). The **Audience** group now ends with two blocks:
  - **Acquisition**: visits by **Channel**, with a daily stacked chart and each channel's share and change, plus top **Referrers**, **Landing pages** and **Campaigns** (`utm_campaign`). Every provider's channels map onto one list: direct, organic and paid search, organic and paid social, email, referral, AI assistants, video, shopping, display, affiliates, other.
  - **Locations and devices**: top **Countries** and **Devices** (desktop, mobile, tablet).
- **Bounce rate** and **Average visit duration** charts in **Audience**. A period's rate is calculated from all its bounces and visits, never by averaging daily rates.
- **Conversions**: completed goals and key events per day from Google Analytics, Plausible and Matomo, in a new **Conversions** group with a **Goals** list (Umami: custom events). A site without goals shows no Conversions group instead of a row of zeros.
- Channels are stored per day and follow any period, including custom ranges. The other lists are stored for the last 7, 30 and 90 days and the period before each; Yesterday and custom ranges show the closest one and say so. Umami reports channels per period only. Lists count visits where the provider has them and visitors otherwise, and visitors in different rows are never added up.
- Breakdowns never stop a sync: if a provider can't answer one (an older self-hosted version, a disabled Matomo plugin), the other numbers still sync and that list keeps its last values. The lists refresh about once a day per data source, spread over the day's syncs, to stay within provider rate limits; channels and conversions update with every sync. No new permissions are needed.
- Each block can be hidden per data source like a chart.
- The demo shows breakdowns for every sample analytics source; Alder & Finch's bot spike now shows up as Direct.
- New migration: `channel_days` and `breakdown_rows` tables and `sources.breakdowns_collected_at`. New strings in all twelve languages. No configuration change.

## 1.5.0 — 2026-11-18

- Sign in with a **passkey**: Touch ID, Face ID, Windows Hello, a phone or a security key. Add one under **Profile → Passkeys** after confirming your password, then choose **Sign in with a passkey** on the sign-in page. A passkey replaces both the password and the two-factor code, and requires the device's fingerprint, face or PIN. Your password and two-factor authentication keep working.
- **Confirm password** pages offer **Use a passkey** when you have one. Profile lists each passkey with when it was added and last used, and removes it after a fresh confirmation.
- Passkeys are opt-in, like two-factor authentication. Hosts enable them with Fortify's `Features::passkeys(['confirmPassword' => true])`; the standalone host and Docker image do. Passkeys need `APP_URL` to be the exact address people open, with a host name rather than an IP address, served over HTTPS (or `localhost` while testing).
- A failed passkey check (wrong site, replayed or invalid signature) is refused with a message instead of a server error. Passkey sign-in and confirmation are rate limited per session and per IP address.
- New migration: `passkeys` (skipped when a host already has that table). New strings in all twelve languages. Standalone test runs set a 512M memory limit. Core now requires `laravel/fortify` ^1.41 and `laravel/passkeys` ^0.2.1.

## 1.4.2 — 2026-11-18

- Check access before adding a GitHub repository. When access is lost, project settings explain the issue and let you retry collection on the same data source.

## 1.4.1 — 2026-11-18

- Adding a data source no longer fails with an error page (“409 Conflict”) when another Metribay page was opened during setup, for example in another tab while you create an API key. The step you submit now continues: choosing a provider, or saving a connected account with the server address and key you typed. A later step that can't continue starts the setup again for the same project with a short explanation. Browser prefetches and background requests no longer end a setup at all.
- New string in all twelve languages. No database migration or configuration change.

## 1.4.0 — 2026-11-18

- Connect **PostHog**. Add a data source, choose **PostHog**, connect PostHog Cloud (US or EU) or a public self-hosted server with a personal API key that can read Project, Query and Event definition, and pick a project. A project API key (`phc_…`) only sends events and is rejected. Then choose **What to track**:
  - **Website and product usage** records visitors, visits and page views in **Audience**, and **Active users** (people with any event) in a new **Product** group. Visitors and active users over 7, 30 and 90 days are counted once per period, never added up day by day.
  - **One key event** records the daily count of one event you name, such as `user_signed_up`, as **Key events** in **Product**, labelled with the event name. Add the project again for each event you want to follow. A misspelt event name fails the sync instead of showing zeros.
- Dates follow the PostHog project's timezone. Days after the project was created with no events are zero; earlier days stay empty. PostHog history is imported for the chosen window.
- Projects with PostHog get a **Product** view next to **Search**, **Development and Issues** and **Revenue**. The overview gains no column: active users can't be added across sources, and different events shouldn't be.
- The demo's Tallybird project shows its app in PostHog: usage, plus `user_signed_up` and `invoice_sent` key events.
- New strings in all twelve languages. No database migration or configuration change.

## 1.3.1 — 2026-11-15

- The demo's sample blog feed no longer shows **Delayed**. Its posts are now counted back from yesterday, so the newest post is always recent; a test checks that no sample data source looks delayed on any day.
- Dependency updates for the standalone host and Docker image: Laravel 13.42.0 (fixes advisory GHSA-63hm-g96r-2m2q), Vite 8.3.8 and patch/minor development tools. No database migration or configuration change.

## 1.3.0 — 2026-11-15

- Track **Followers** of public Bluesky and Mastodon accounts. Add a data source, choose **Bluesky** or **Mastodon** and paste the handle, `name@server` or the profile link. No login, API key or connected account is needed: Metribay reads the public count from Bluesky's public API and from the account's own Mastodon server. Neither network publishes a follower history, so Metribay keeps one count per day (UTC), updated at each sync, from the day you add the source. Projects with these sources get a **Social** chart group and the overview a **Followers** column, which adds a project's accounts together.
- The demo's Driftwood project shows Bluesky and Mastodon followers.
- New strings in all twelve languages. No database migration or configuration change.

## 1.2.0 — 2026-11-14

- Remove a connected account even while data sources use it. **Remove connected account** in **Settings → Connected accounts** now shows how many data sources will pause and asks you to confirm. Removing the account deletes its saved credentials. Data sources that need an account pause, keep their history and show **Paused** with a link to choose another account. Choosing one under **Manage data source** and turning on **Collect automatically** resumes collection. A GitHub releases source keeps reading its public repository without the token. Previously an account in use could only be removed after switching all its data sources to another account.
- Google accounts connected by signing in with Google offer **Also revoke Metribay’s access at Google** when you remove them. It is off by default. Google withdraws the whole grant for that Google login, so other connected accounts created with the same Google login stop collecting too, also in other workspaces. Revocation runs after the account is removed. If Google doesn't confirm it, the account is still removed and Metribay says where to remove access in the Google Account. Service-account keys have no revocation option.
- The read-only demo no longer marks its sample data sources as **Needs attention** a few hours after it starts. With collection switched off (`METRIBAY_COLLECTION_ENABLED=false`), the time since the last sync is no longer treated as a failure; recorded collection failures and uptime incidents still show. Installations that collect are unchanged. No database migration.
- The README data source table now lists RSS / Atom, Sitemap and Paddle Billing.
- New strings in all twelve languages. No database migration or configuration change.

## 1.1.2 — 2026-11-11

- Sitemap sources now track **New URLs detected** internally after an initial baseline. Missing or changing `lastmod` values no longer hide or inflate new-page counts. Tracking survives optional event settings, removed/returning URLs and project moves. Feed **Items published** stays separate. Both sitemap metrics appear in the overview and each project’s **Content** section. Existing sources establish their baseline on their first successful collection after upgrading; earlier detections stay unknown. Adds a URL-history table and a nullable source baseline timestamp. Run migrations and keep the additive schema when rolling back.

## 1.1.1 — 2026-11-10

- Choose **Search**, **Development and Issues** or **Revenue** on a project, or save a named mix of the chart groups that project has. **Overview** and **All metrics** stay as they are, and All metrics remains the default. A saved name stays in this browser for that project. The address keeps the view, the reporting period and the query archive, so a link still opens the same charts. No database migration.

## 1.1.0 — 2026-11-09

- Open a project's **Overview** for recent uptime incidents and significant drops in Google Search Console clicks. **All metrics** opens by default. Fold chart groups to focus on the ones you need. Your browser remembers which groups you folded for each project.
- The project reporting controls and wide tables fit narrow screens.

## 1.0.0 — 2026-11-09

- Metribay 1.0.0, the first stable release. The code is the same as 0.17.1, after the 0.17 Google reconnect and account security work. No database migration or configuration change: update an existing 0.17.1 install by pulling the new image, or with `composer require metribay/core:^1.0` (a `^0.17` constraint does not cross to 1.0).
- Docker images are tagged `1.0.0`, `1.0` and `latest`.

## 0.17.1 — 2026-11-07

- Require the current password when changing the sign-in email. Name and language changes remain available without it. The profile form explains this in all twelve languages.
- Apply password-session validation to all web routes, including Fortify account settings and MFA endpoints. Sessions invalidated by a password change or reset must sign in again.
- Restrict production standalone requests to the hostname in `APP_URL`, protecting password-reset and verification links. Docker healthchecks send the configured hostname; self-hosters should check `APP_URL` before updating. No database migration.
- Include the accepted wider dashboard layout and local test improvements prepared after 0.17.0.

## 0.17.0 — 2026-11-07

- **Reconnect Google** on Google Analytics and Search Console accounts in **Settings → Connected accounts**, when browser sign-in with Google is configured. It signs in with Google again and replaces the saved authorization on the same account, so its data sources keep the account and their history and collect again right away. Before saving, it checks that the new sign-in can read every site or property those data sources use. If any is missing, the saved authorization stays as it was. Accounts that a host connected through its own Google app show only the name field and **Reconnect Google** instead of credential fields.
- When Google rejects a saved authorization (`invalid_grant`: the refresh token expired or was revoked, or the key was disabled), collection fails with `GoogleAuthorizationExpired` instead of the generic `ConnectorException`. The project page explains it and links to the account. Project settings show "Google access expired or was revoked".
- Google accounts connected through the browser are now named `GSC · …` or `GA4 · …` instead of `Google · …`. Existing names are unchanged.
- New strings in all twelve languages. No migration.

## 0.16.1 — 2026-11-06

- Apply Symfony security fixes and refresh Alpine packages in the self-hosted Docker image. No database migration.

## 0.16.0 — 2026-11-05

- **RSS / Atom** and **Sitemap** data sources, in a new Content group. One RSS / Atom source reads both formats. A sitemap may be a urlset or an index of urlsets. **Items published** counts dated feed entries and sitemap URLs by `lastmod`. **Published URLs** is the current size of a sitemap. Each published item is also an event. **Automatically convert these values into events** is on unless you turn it off, including for GitHub release events. Deployments stay on the environments setting. No account is required. New strings in all twelve languages. No migration.

## 0.15.0 — 2026-11-04

- Connect Paddle Billing to see net revenue, MRR and active paying subscribers. The metrics-only key keeps individual customer data in Paddle.
- **Plausible and Matomo** data sources, on the same path as Umami. Plausible takes a public HTTPS server URL (`https://plausible.io` for Cloud) and a team Stats API key, then the site domain. Matomo takes the server URL and an auth token (`token_auth` in the POST body), then the numeric site ID. Both follow the site's reporting timezone. Plausible stores exact period visitors. Matomo does not, because a custom range has no true unique visitors. New strings in all twelve languages. No migration.
- **GitHub releases** data source. It stores **Release downloads**: the current sum of `download_count` on assets of non-draft releases, including prereleases. GitHub's automatic source archives are not included. Each sync records one UTC snapshot and replaces that day's value. A public repository needs no account. A personal access token is optional, for a private repository or a higher rate limit. This source does not use a GitHub App. New strings in all twelve languages. No migration.

## 0.14.0 — 2026-11-04

- **Demo mode** for a public, read-only Metribay ([docs/DEMO.md](docs/DEMO.md)), running at https://demo.metribay.com. `METRIBAY_DEMO=true` signs visitors in as the sample owner, refuses every change with "Not available in the demo." before it reaches a controller, keeps the language in the session and shows a banner with trial and self-hosting links. `DB_READ_ONLY=true` opens SQLite read-only. The Docker `demo` role now serves read-only with automatic sign-in, and the new `demo-refresh` role rebuilds and swaps the database without downtime. Usage analytics count the demo as its own `demo` edition when enabled.
- Core's web middleware (language, abandoned setup, demo) is registered through the HTTP kernel, so it also applies when the kernel is built after Core boots, as in tests.
- New strings in all twelve languages. No migration.

## 0.13.0 — 2026-11-04

- **Delete a project.** Project settings end with a **Delete project** section that warns that all historic data goes with it. The workspace owner confirms, and the project, its data sources, events, hidden charts, metric history, top queries and monthly query archive are deleted (`DELETE /w/{workspace}/projects/{project}`, `metribay.projects.destroy`). Connected accounts stay. Editors see who can delete; viewers see nothing.
- **Export metric history.** **Settings → Import & export** gains **Export metric history** with **Download CSV** (`GET /w/{workspace}/export/history`): one row per daily or period value for every project, data source and metric (`project, domain, data_source, provider, metric, start_date, end_date, value, partial`). Cells that a spreadsheet would read as a formula are prefixed with an apostrophe. Owners and editors can export.
- New `Services\DataDeletion` deletes one project (`project()`) or everything in a workspace (`workspace()`: projects, data, connected accounts and groups; the workspace and its members stay), deleting rows explicitly so the result does not depend on cascading foreign keys. Hosts can use it for retention policies. New strings in all twelve languages. No migration.

## 0.12.0 — 2026-11-04

First public release.

- **Docker image** `ghcr.io/worbee/metribay` for linux/amd64 and linux/arm64: one FrankenPHP image with `web`, `worker`, `scheduler`, `demo` and `key` roles, compose files for SQLite and PostgreSQL ([docs/DOCKER.md](docs/DOCKER.md)). The standalone host can trust a reverse proxy (`METRIBAY_TRUSTED_PROXIES`) and set the SQLite busy timeout and journal mode from the environment.
- README for self-hosters, contributing, security and conduct guidelines, issue and pull request templates.
- **Usage analytics are off by default in self-hosted installs.** Without `METRIBAY_ANALYTICS_ENABLED`, the personal edition shows no consent prompt and loads no analytics; Cloud and Desktop keep asking. `UsageAnalytics::enabled()` resolves the default. Set `true` to ask users, `false` to turn it off anywhere.
- **Realistic sample portfolio.** `metribay:demo` now generates seven fictional projects (one per audience, `.example` domains) with 400 days of seeded, deterministic data for every provider metric: seasons and holidays, launch spikes, a search update, bot spikes, missing and provisional days, unique-visitor periods, top queries and monthly archives, release-driven downloads, bursty commits, uptime incidents, page speed that moves after deploys, and matching events. `--fresh` rebuilds a dedicated `demo.sqlite`; `scripts/demo-database.sh` and `scripts/capture-demo.mjs` (Playwright, dev dependency) produce the database and screenshots. See [Demo data](docs/DEMO_DATA.md).
- Overview: project names and domains are no longer cut short. "View project details" takes no room until a row is hovered or focused, the project column keeps at least 190 px, and long translated column headers wrap.
- `METRIBAY_COLLECTION_ENABLED=false` switches collection off for an installation: `metribay:sync` dispatches nothing and collection jobs return without contacting providers. Default on; no migration.

## 0.11.1 — 2026-11-03

- Show a muted count beside providers already used by the current project in Add data source. Counts represent project data sources, including disabled sources, rather than connected accounts; zero counts are omitted. Helper text is translated into all twelve languages.

## 0.11.0 — 2026-11-03

- Add optional, consent-gated Umami usage measurement with locally bundled CookieConsent, twelve languages, privacy controls and independent Personal/Desktop opt-in. See [Usage analytics](docs/USAGE_ANALYTICS.md).

## 0.10.1 — 2026-11-03

- The project page's **Dates…** picker closes when you click elsewhere, move focus away or press Esc (Esc returns focus to **Dates…**), like the profile menu. No migration.

## 0.10.0 — 2026-11-03

- **Monthly top queries archive.** Search Console and Bing data sources now keep each complete calendar month of top queries for good (Search Console: top 1,000 per month, backfilled up to 16 months, four months per sync; Bing: its weekly rows grouped by month). The **Top queries** block gets a menu beside its heading to show an archived month instead of the current window, compared with the month before or any other archived month (**vs August 2026**, **No comparison**). URLs keep the choice (`?queries=2026-10&compare=2026-06`). Additive migration `search_query_months` / `search_query_month_rows`; archived months move with their project.
- **Yesterday and custom ranges.** The overview menu and the project page's period switch add **Yesterday** (the last complete day, as number tiles) and a custom range of up to 731 calendar dates (`?from=…&to=…`, **Custom range…** / **Dates…**). Each compares with the same number of days before. Links keep the period; health always reflects today. Unique visitors use the day's value for Yesterday and are unavailable for custom ranges; Top queries show the closest stored window and say so, or the archived month a custom range exactly covers. New `Metrics\Period`; `DashboardData::projects()` and `SearchQueries::forSources()` accept a Period (an int still means the last N days).
- **Snapshot changes and uptime sparkline.** Snapshot metrics (page speed, open issues, indexed pages, uptime, response time) show the difference from the previous period's last value in their own unit (`+12`, `−500 ms`, `+0.40 pp`), coloured by polarity. The overview's uptime column gets a sparkline of the lowest daily uptime. Sparklines with a single point are no longer drawn.
- Available in all twelve interface languages.

## 0.9.2 — 2026-11-03

- Link the project header’s attention and delayed counts to the affected monitor status or source warning. When several sources need attention, named links reach each one. Highlight the target, and keep source warnings reachable when all charts are hidden. No migration.

## 0.9.1 — 2026-11-03

- Test fix only: the events link assertion no longer depends on the host's `APP_URL`. No application change.

## 0.9.0 — 2026-11-03

- **Top queries** for Search Console and Bing data sources: the project page's Search group ends with a block listing **Clicked**, **Ranked** and **Opportunities** (positions 4–20, at least 10 impressions, click-through rate below the site's average) with clicks, impressions, CTR and average position, each compared with the window before; **New** marks queries that were not there before. Ten rows per list with **Show all**, a Google/Bing switch, the provider's window in the caption (Bing is weekly), a note when Google left out rare queries, and a hide button like a chart (`top_queries`). Search Console collects six query reports per sync (7, 30 and 90 days and the window before each); Bing sums its weekly `GetQueryStats`. Migration `search_queries` (additive; projects moved to another workspace keep their queries).
- **Events page** per project (`/w/{workspace}/projects/{project}/events`, docs/EVENTS_PAGE.md): a context strip with event lanes (Releases, Deployments, Custom) above the period's main line, **Upcoming** with future events and each repeating series once, and a timeline grouped by month and day in which same-day imported deployments collapse into one row ("4 deployments · production"). Filters by type, data source and title, periods 7/30/90 days and **All**, paging, quick add at the top and edit dialogs instead of inline fold-outs.
- The project page no longer lists events. Its header gets an **Events** link with the number of events in the period, group legends link to the events page, and clicking a chart marker (or Enter on a focused chart) opens that event or day there. Available in all twelve interface languages.

## 0.8.0 — 2026-11-03

- Redesign the project page (docs/PROJECT_PAGE.md). A compact header with the favicon, domain link, a status line (data sources, attention/delayed/importing/paused counts, last sync), a 7/30/90-day switch and secondary **Add event** / **Add data source** buttons. The project's overview row follows as a summary that links to its groups.
- Charts are grouped by meaning in overview order (**Audience**, **Search**, **Development**, **Distribution**, **Reliability**, **Page speed**) instead of per data source. Each group has one large chart with the previous-period total in words, small charts beside it, number tiles for open issues and a daily status strip for monitor status; one-chart groups share a row. Several sources of the same metric get labelled charts. Charts without data collapse to one line; failed, delayed and importing sources show a note in their group.
- Changes are coloured by polarity (a rise in response time, failed pipeline runs, open issues or page speed timings is red; lines changed is neutral), matching the overview's arrows and rounding. Page speed values show Good / Needs improvement / Poor from the published thresholds.
- Charts: dashed segment and hollow point for incomplete dates, a date line shared across all charts on hover, one legend per group, quieter **Daily values** tables (newest first) and coverage shown only when incomplete. New `Metrics\ProjectLayout`; `partials/overview-change` takes an optional `polarity` and its classes are now `is-good` / `is-bad`. Available in all twelve interface languages. No migration.

## 0.7.0 — 2026-11-02

- Add **Azure DevOps** as a data source: connect an organization with an organization-scoped personal access token (Code, Build, Work Items and Project and Team set to Read), then pick a Git repository from any project. Collects **Commits** on the default branch, **PRs merged** from completed pull requests, the new **Pipeline runs succeeded** and **Pipeline runs failed** for this repository's default-branch runs, and **Open issues** from open bug work items (Issue in the Basic process). Lines changed is not collected.
- Optional deployment environments turn successful Azure DevOps deployments of default-branch or tag runs into events, one per run and environment. They need the token's Environment (Read & manage) scope; without it the source explains the missing scope (`AzureDevOpsDeploymentAccess`). Environment suggestions, filter changes and errors now share one path with GitHub (`DeploymentAccess`, `ListsDeploymentEnvironments`, `ConnectorRegistry::environments()`). Available in all twelve interface languages. No migration.

## 0.6.0 — 2026-11-02

- Move a project to another workspace from the new **Workspace** section in Project settings, with **Manage workspaces** and (where the host allows it) **New workspace** links. The section appears only when the host exposes workspaces (the `metribay.workspaces` route), so single-workspace editions are unchanged. Moving needs `manage_access` on the current workspace and `edit` on the target, and checks the project version.
- `ProjectTransfer` moves the project with its data sources, events, hidden charts, daily and period metrics and sync runs in one transaction. Composite workspace keys cannot change in place, so the project and its sources are recreated in the target workspace and get new IDs; the group is cleared and slug or account-name conflicts get a numeric suffix. Connected accounts used only by the moved project move with it when the user can manage accounts in both workspaces (credentials are re-bound, never copied); other data sources keep their settings and history without an account. New route `metribay.projects.move`. Available in all twelve interface languages. No migration.

## 0.5.0 — 2026-11-02

- Refresh the overview and project charts hourly without a page reload, catching up when an overdue tab becomes visible. Keep the reporting period, chart legend choices and open event forms. This replaces the overview's 15-second polling and the first-import page reload.
- Show cached domain favicons beside project names in the overview. Fetch bounded public HTTPS icons (raster or sandboxed SVG) through the app, with a neutral fallback when no usable icon is available.
- Gray out and disable resources already added to the current project in all provider pickers. Reject duplicate selections and manual entries before confirmation, and recheck under the project lock when saving.

## 0.4.1 — 2026-11-02

- Turn each GitHub Actions workflow run into one deployment event per environment instead of one per job and re-run. The event is dated by the run's last success and links to the run; a run whose latest outcome was a failure is skipped. Deployments outside Actions stay one event each, linking to the commit.
- Import only deployments from the repository's default branch or a tag. Deployments from other branches, or whose branch was deleted, are skipped: for example, jobs that only use the production environment's secrets on pull requests. Existing deployment events are replaced at the next sync. No migration or new strings.

## 1.12.0 — 2026-12-02

## 1.9.0 — 2026-11-28

- Sitemap sources now track **New URLs detected** internally after an initial baseline. Missing or changing `lastmod` values no longer hide or inflate new-page counts. Tracking survives optional event settings, removed/returning URLs and project moves. Feed **Items published** stays separate. Both sitemap metrics appear in the overview and each project’s **Content** section. Existing sources establish their baseline on their first successful collection after upgrading; earlier detections stay unknown. Adds a URL-history table and a nullable source baseline timestamp. Run migrations and keep the additive schema when rolling back.

- Remove **Sync now** from the project page and Project settings, together with the `metribay.sources.sync` route. Data sources are collected on the schedule only (and after setup or a change of GitHub deployment environments). `php artisan metribay:sync` remains for operators. Hosts that referenced the route name, such as Cloud's refresh limits, can drop it once they consume this release.

## 0.4.0 — 2026-11-02

- Import successful GitHub deployments as project events. Each GitHub data source can name up to ten deployment environments (for example `production`) during setup or under **Manage data source**; **Find environments** lists the environments of the repository's latest deployments, and setup suggests `production` when it exists. Events are dated by the first success status, titled with the environment and tag or short commit, and link to the commit. Deployments later replaced by newer ones still count. Changing the environments removes existing deployment events and queues a fresh import. The event list labels imported events as **Release** or **Deployment**. Available in all twelve interface languages.
- Read GitHub releases only for the collection window (plus 30 days of creation dates, so drafts published later are still found) instead of the whole release history.
- Reconcile automatic events per origin and only inside the window that was read: older imported events stay, and a provider can no longer delete events outside what it fetched. `CollectionResult::$authoritativeEvents` is now a map of origin to window start, and each event row names its `origin` (validated per provider by `ProviderCatalog::eventOrigins()`).
- Reading deployments needs read access to deployments: a classic token with `repo` scope, a fine-grained token or GitHub App with **Deployments: Read-only**. Without it, sources with deployment environments fail with a clear message (`GitHubDeploymentAccess`) and sources without environments are unaffected. GitHub App installation tokens request the deployments permission only when environments are chosen.
- Deployment environments are settings, not part of a data source's identity. No migration.

## 0.3.2 — 2026-11-02

- Let editors hide individual charts from a project page for everyone in the workspace. The hide button shows on hover, on keyboard focus, and always on touch screens. Hiding happens straight away and offers **Undo** where the chart was. A quiet "N charts hidden · Show" line links to the new **Hidden charts** section in Project settings, where charts can be shown again. The overview, collection and stored metrics are unchanged. Available in all twelve interface languages.
- Add the `hidden_charts` table (project, data source, metric key; removed with its project or data source). Rolling back needs `migrate:rollback --step=1` first.

## 0.3.1 — 2026-11-02

- Compact the signed-in header to one row and move navigation into the profile menu. Keep the last accessible workspace’s links available on account pages, rechecking access; hosts without account controls retain an Overview/Settings menu.
- Replace the overview’s repeated title and description with a short Projects heading, keep period/search/add/health controls, visibly label totals across all projects, and add metric column dividers.

## 0.3.0 — 2026-11-02

- Add Page speed sources: URL/device setup, daily Lighthouse score/LCP/CLS/TBT snapshots, separate CrUX page/site p75 LCP/INP/CLS windows and up to40 weeks of available history. Own-key connections remain in Core; a host contract supports managed Cloud keys.
- Show the lowest lab score per project in the overview, without summing scores across sources or projects. Preserve missing data, exact field windows, lab metadata and daily cache/queue behavior; add ratio and score formatting and all twelve interface languages.
- Add nullable `daily_metrics.context` JSON metadata. Retain the additive column on host rollback and pause Page speed sources before running an earlier Core.

## 0.2.5 — 2026-11-02

- Add a sortable **Open issues** column to the project overview, with a daily sparkline, repository breakdown and totals across projects. It uses the existing GitHub issues-only snapshots and sums each repository's latest count, rather than adding counts across days. Snapshot metrics have no percentage change; missing observations stay unknown, and combined snapshot charts require every source to have reported that day.
- Match overview columns by metric capability so future providers can supply open issues without changing the dashboard. The project chart now explains that snapshots accumulate from collection and cannot be backfilled from GitHub's current count, in all twelve interface languages.

## 0.2.4 — 2026-11-02

- Guests arriving with `?lang={code}` (one of `metribay.locales`, such as from the marketing site) get that language for the rest of the session, ahead of the browser's preference. A signed-in user's saved language always wins and the parameter does not change it.

## 0.2.3 — 2026-11-01

- Add interface translations for Bulgarian (`bg`), Serbian Latin (`sr`), Polish (`pl`), Spanish (`es`), Italian (`it`), French (`fr`), Dutch (`nl`), Czech (`cs`), Slovenian (`sl`) and Slovak (`sk`), including language-selector entries and Laravel auth/validation/pagination/password files. English remains the fallback for missing strings.
- Move **Add event** on the project page to a secondary button beside **Add data source**; the Events section stays at the bottom.

## 0.2.2 — 2026-10-31

- Make the project overview compact: one fixed-height row per project with sortable columns for visits, search clicks, commits and merged PRs, downloads and uptime. Several data sources of one kind are added together (never unique visitors), with the change against the previous period, a small trend line and a per-source breakdown on hover. Projects with a failed or delayed data source are highlighted and listed first; a totals row covers all projects, and the whole row opens the project page. `DashboardData` now returns a per-project `summary` and `status`.

## 0.2.1 — 2026-10-31

- When a workspace already has a connected account for the provider, the setup account step offers it first; connecting another account (browser authorization or own credentials) moves below as a secondary option. Host account views can use `$connectButtonClass` for the same styling.

## 0.2.0 — 2026-10-30

- Rename Annotations to Events throughout (model `ProjectEvent`, table `project_events`, routes `metribay.events.*`). Custom events can repeat weekly, monthly or yearly and use one of four colors; imported GitHub releases are shown as distinct, read-only automatic events. Events appear as markers on project charts.
- Make projects the starting point: the overview offers Add project, and data sources are always added from a project. Each Add data source click starts a fresh setup; leaving discards unfinished form state and the Save for later link is gone. Saving an account remains an explicit step.
- Rename user-facing terms: connections are now connected accounts, sources are data sources. Settings show Projects, Connected accounts (with usage and removal of unused accounts) and Import & export; a new project settings page manages each project's data sources. Older `tab=sources` and `tab=connections` links redirect.
- Rename the personal Account page to Profile at `/profile`; `/account` redirects.
- Add English and German interface translations, a language selector on the profile and sign-in pages, locale-aware numbers and dates, and per-user language for notifications. New migration adds `users.locale`.
- Replace the project index hover arrow with a “View project details” label.

## 0.1.9 — 2026-10-30

- Require PHP 8.5 or newer; CI now tests only PHP 8.5 on SQLite and PostgreSQL.

## 0.1.8 — 2026-10-30

- Discover Umami websites shared through teams as well as personal websites.
- Show actionable Umami sign-in, access, connection and response errors during source setup and refresh.

## 0.1.7 — 2026-10-30

- Let hosts add managed provider actions to account and resource setup without replacing the shared flow.
- Allow hosts to extend resource discovery while retaining built-in bring-your-own credentials.

## 0.1.5 — 2026-10-29

- Keep own credentials and developer-app configuration in Core; let hosts own managed authorization and runtime credentials.
- Apply host request policies to every provider request, including discovery and token exchange.
- Show actionable request-limit messages and reject managed service references in standalone installations.

## 0.1.4 — 2026-10-29

- Keep workspace selection and management in Cloud; Personal opens its dashboard directly.
- Provide host view and settings hooks while preserving internal data scopes and existing data.

## 0.1.3 — 2026-10-29

- Let hosts disable account UI and its page while keeping shared appearance controls in Settings.


## 0.1.2 — 2026-10-28

- Guide source setup through provider, account, resource selection and project confirmation.
- Discover provider resources, infer labels/timezones and queue the first import automatically.
- Support configured Google browser authorization with a shared callback.
- Resume workspace setup and display import progress without misleading empty charts.
- Remove groups from everyday navigation while preserving existing configuration data.
- Separate project/account creation views, support workspace renaming, and expose a shared settings template for hosts.
