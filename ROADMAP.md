# Gift — development roadmap

**Status (23 December 2026):** 0.5.11 is the current development candidate on
`main`. Field validation is pending. No stable release has been declared.
See [proposals for future iterations](#7-proposals-for-future-iterations)
for ideas awaiting prioritization.

### 0.6.2: member-friendly preferences

Keep the native audience group internal to the gift landing. Move member audience
preferences to the account edit page using Geeklog's profile block hook. Render the
optional announcement opt-in only when Hello provides a valid scoped response,
with a separate unsubscribe action; keep all existing access and consent guarantees.
Qualify both native themes and the no-provider, provider-enabled and opted-out cases.

### 0.6.0: native Gift Subscribers

- Keep the existing campaign and download paths independent of segment and consent.
- Populate the owned group progressively and retain explicit refusals; see [the member and integration guide](SUBSCRIBERS.md).
- The real Hello provider is not part of this candidate. No announcement or emailing workflow is enabled.

### 0.5.11: native gallery image chooser

- Validate gallery selection/upload on real Geeklog 2.2.2 and 2.2.3 with authorized and unauthorized users, pop-up restrictions, manual URL and image previews.
- Keep storage and permissions native; no public exposure of private gift files.

### 0.5.10: publication-level access priority

- Test inheritance, explicit overrides, balanced controls, closed registration and historical link fallback. Verify publication image override, campaign fallback, safe metadata and preview cache behavior.
- Compare publication-specific paths using distinct references with a fixed mode per experiment; do not retroactively classify previous statistics by access mode.
- Validate migration, existing data, repeated upgrade, shared-site isolation and the actual themes.

### 0.5.9: reduce existing-account friction

- Test reactivation and acquisition modes, disabled registration, native email/username recovery and authenticated continuation with each theme.
- Verify migration and measurement opt-out, prefetch filtering, and distinct request and return counters.
- Remote identity association remains dependent on Geeklog Core issue #1346. Do not enable a workaround that creates duplicate accounts.

### 0.5.8: comfortable reading width

- Verify narrow, standard and wide reading presets in the full-width panel on desktop and mobile; keep the marketing hero responsive and text left-aligned.

### 0.5.7: full-width campaigns

- Verify all three public layouts with sidebars enabled and disabled on desktop and mobile, retaining the compact empty/error state.

### 0.5.6: explicit sidebar request

- Confirm public left/right blocks with a known all-topics block, both Eclipse sidebar settings and Denim. Verify the no-sidebar mode and mobile behavior.

### 0.5.5: Unicode and emoji preservation

- Verify migration of declared source charsets, repeatability, site isolation and exact UTF-8 read/write with legacy connection charsets.
- Verify real installations and re-enter emojis previously lost in the database.

### 0.5.4: campaign alignment

- Use left-aligned campaign headings, content and actions across all layouts, preserving the centered empty state.

### 0.5.3: native site layout

- Default to native Geeklog sidebar/block visibility. Add one site-wide configuration switch for a focused landing page.
- Test both modes in Denim and Eclipse after installation, including narrow content columns, signed-out and member views.

### 0.5.2: French and English public copy

- Simplify sign-in copy and avoid implying restrictions on the site's email or newsletter features. Keep subscriber management independent of gift retrieval.
- Hide technical filenames in download actions; use the localized default or the saved campaign call to action and number multiple valid resources.

### 0.5.1: default public presentation

- Fix the public CSS padding variable across all layout presets and make the no-active-gift state centered, localized and configurable through native Configuration. Add an idempotent configuration-only 0.5.0 → 0.5.1 upgrade; preserve previous data and public error semantics.
- Verify the new package and upgrade on an existing installation, then test the first real campaign (visitor and member, mobile, download and tracking). No stable release or deployment by CI.

### 0.5.0: administrative visual refinement

- Follow-up from visual review: do not infer the administration theme from the browser color preference; keep the surrounding Geeklog background visible and light controls consistent. Adapt native Configuration labels and help to the Core charset. Automated regression checks added; repeat the visual checks under Denim and Eclipse, with UTF-8 and ISO-8859-1, on the Chromebook.

- Separate campaign list, edit/create and preview; group the form into general, content, files/actions, appearance and availability. Keep the legacy description and detailed appearance optional, make primary actions and statuses clear, and scope all styles to Gift. Qualified on Geeklog 2.2.3 Beta 2 with Denim and Eclipse in Chromium at 320, 390 and 1280 px. Long tracking URLs in Publications now wrap at 320 px under Denim.
- Verified TinyMCE headings, formatted and plain clipboard input, reopening and both saved previews in the two themes. Checked browser rendering with UTF-8 and legacy ISO-8859-1 responses, and verified the ZIP on supported lab configurations with PHP 5.6.40 and PHP 8.4. A separate authorization decision still gates stable distribution.

### 0.5.0: paste-ready campaign content and styling

This is a scoped UX enhancement, not a page builder. Preserve the campaign, native account, protected delivery, attribution and reporting contracts of 0.4.0.

- [x] Add two independent rich-text campaign fields: public presentation before authentication, and member-only instructions/resources after authentication. The public introduction may remain visible to members; private content must never be rendered to unauthenticated or inactive accounts. Use the existing Geeklog editor integration (TinyMCE where supported/configured), with an accessible plain-text fallback.
- [x] Make copy/paste from an AI-generated response or ordinary rich-text document the primary authoring workflow. Preserve supported useful semantics (headings, paragraphs, emphasis, lists, links, images with alt text, quotations, simple callouts); show an accurate guest/member preview. Test real rich-text clipboard paste and plain-text paste; do not promise that copying Markdown source automatically becomes formatted HTML. Support safe HTML through TinyMCE’s native Code dialog. No automatic Markdown import.
- [x] Apply a server-side, documented HTML allowlist for both fields using verified supported Geeklog filtering mechanisms, independent of browser sanitization. Reject unsafe HTML, scripts, event handlers, arbitrary styles/classes, unsafe URLs and embeds; allow safe semantic elements and approved presentation classes only. Escape ordinary fields and preserve existing security and privacy controls. Test the native form and stored/preview/public output for malicious input and accidental exposure of member-only content.
- [x] Keep native registration/login, protected download buttons and optional feedback link as dedicated plugin-owned actions outside pasted HTML; no public resource URLs, credentials, raw template code or arbitrary form injection. Preserve campaign selection, permissions, CSRF, accessibility, and analytics semantics. Member content may describe how to use the files, and preview must not trigger real actions.
- [x] Extend the existing three layouts rather than adding more: selectable theme-aware defaults, optional validated foreground/background/heading/action colors, safe predefined title font families (serif/sans), content width, spacing and corner styles. Use shared scoped CSS and theme-safe variables, not arbitrary per-campaign CSS or external font dependencies. Ensure acceptable text/button contrast and responsiveness, with tested fallback defaults.
- [x] Provide a concise built-in first-use help example: generate two formatted texts, paste into the matching editors, select a design/style, attach private files, configure optional feedback link and preview both states. Preserve useful formatting without requiring HTML knowledge. Allow copy/paste of French and English content; keep all interface strings plugin-owned and translated.
- [x] In the installed **Help / Aide** section, include an immediately reusable, localized example prompt with a copy action (plus a selectable-text fallback). Make it discoverable from the campaign editors, without creating a second manual or requiring an external AI service. Keep the prompt aligned with the actual shipped fields.

The installed bilingual prompt is maintained with the Gift help translations
(`help_ai_prompt_example` in `language/fr.php` and `language/en.php`); use the
UI rather than maintaining a second prompt here.

- [x] Preserve existing 0.4.0 plain-text descriptions losslessly as the escaped visitor fallback, with no bulk rewrite; member instructions are initially empty. Retain all existing campaign presentation settings, files and measurement data. Support installed older schemas during shared-code upgrades as required by Memorandum; version changes and migration must be retry-safe.
- [x] Validate the real editor and paste workflow on supported Geeklog versions and themes, including native editor availability, preview parity, private access, mobile layouts, keyboard access, CSS cache versioning, ZIP contents, migration/retry and existing end-to-end acquisition/reporting tests. Record actual local/CI coverage and known limitations. No new stable release or deployment without separate approval.

### Verified during 0.5.0 qualification on Chromebook

- [x] Native 0.4 → 0.5 installation update on Beta 2 with Denim and Eclipse,
  and Geeklog 2.2.2 with PHP 5.6.40 ARM64. Settings, campaigns, publications,
  daily measurements and private file hashes preserved. The legacy site bridge
  keeps the old presentation usable until each site's native update.
- [x] Real Chromium clipboard with normal Ctrl+V into both live TinyMCE 8.11.1
  editors in Denim EN and Eclipse FR: plain text and separate rich visitor and
  member content. Headings, lists, emphasis and a quotation persisted after
  save and re-open; authorized local test campaigns received tracked links.
- [x] Fixed server-side editorial allowlist with Geeklog's supplied filter on
  2.2.2 and Beta 2, including PHP 5.6.40. Invalid unsupported content cannot
  become active HTML; legacy text and protected delivery still use their
  existing rules. 15 integration migration groups and 23 statistics groups
  passed against MariaDB.
- [x] No change to the three layouts' legacy behavior in 18 Chromium public
  checks across the two themes and 320/390/1280 CSS px.

- [x] Native TinyMCE Code dialog preserves permitted heading/paragraph/
  emphasis markup. Switching only member editing to plain text preserves its
  wording. The copy button copied the actual prompt in Chromium, with
  selectable text fallback; the campaign carries a direct guide link.
- [x] Six enriched public views, two authenticated member views and four
  administrator previews passed. Member text is absent from visitor HTML.
  Previews carry no actionable download/account controls or live content links.

### Verified during 0.4.0 qualification on Chromebook

- [x] Native update from 0.3 on Beta 2 with Denim and Eclipse, and on Geeklog 2.2.2 / PHP 5.6.40 ARM64. Earlier campaign and measurement data preserved; older campaigns pick Minimal without rewriting.
- [x] Existing browser signup and protected retrieval still work after a simulated 48-hour delay, with local mail only. Distinct registration, activation, login and delivery counters observed.
- [x] Native administration: six entries and a single Configuration destination; automatic first-use help for an empty setup, eleven installed help topics, context tooltips, current gift selection, and guest/member preview without delivery or attribution writes. Real French Eclipse forms retained rejected values without changing stored data.
- [x] Public and administrative stylesheets delivered by Geeklog in the native install. Public campaign templates, CSS and assets are packaged; the public CSS uses a versioned URL.
- [x] 23 statistical integration scenarios and eight presentation migration checks on MariaDB, including previous-schema operation, repeatability, prefix isolation and refusal of conflicting schema.
- [x] Chromium 156: 18 public checks for the three layouts at 1280/390/320 CSS px, in Denim EN and Eclipse FR. Verified early Marketing action, visible keyboard focus and 44 px hit areas, no overflow within Gift or browser errors, preview and route-only public CSS. At 320 px, horizontal overflow in native Eclipse admin controls also occurs on a non-Gift Core page; the Gift admin content stays within the viewport.

### Verified during 0.3.0 qualification on Chromebook

- [x] Beta 2 / PHP 8.4 / MariaDB 11.8, two sites sharing Gift code and one database with distinct prefixes: separate native upgrades from 0.2, independent protected delivery and configuration, and no sibling migration until explicitly requested.
- [x] Unsupported newer and incomplete schemas stop Gift access without stopping the sibling or Geeklog itself. A verified 0.2 site still serves its gifts from 0.3 files; measurement pauses on that site until upgrade.
- [x] Real Geeklog 2.2.2 / PHP 5.6.40 ARM64: native ZIP upload and explicit native data update from 0.2.0. Native Beta 2 data update also passed.
- [x] Visit, registration and confirmation are distinct. A real Chromium signup using synthetic data and a simulated 48-hour delay resumed the original gift and downloaded the fixture. The visit cohort preserved separate signup, confirmation and first-login stages.
- [x] Twenty-three MariaDB integration scenarios passed, including concurrent claims and deliveries, retries, purge, historical data and classification of new versus existing members. The suite is configured as a mandatory development CI job.
- [x] Private library selection from native administration: accepted and rejected selections, saved attachment order, retained values on error, and intentional clearing on draft campaigns. The separate reports and Core Configuration link were exercised in the browser.
- [x] Chromium 156 (desktop 1280 and mobile emulation at 390/320 CSS px): short/portable links, labeled forms, keyboard access, visible focus and no horizontal overflow in the public routes checked. This is a targeted accessibility check, not WCAG certification.

### Verified for 0.2.0 in the Chromebook laboratories

- [x] Geeklog 2.2.3 Beta 2 / PHP 8.4.27 / MariaDB 11.8.6: native update from 0.1.0; campaigns and measurement preferences preserved.
- [x] Geeklog 2.2.2 / PHP 8.4.27: separate extraction and native update; Core ZIP uploader still stops with a directory warning before it runs Gift.
- [x] Geeklog 2.2.2 / native PHP 5.6.40 ARM64 / separate MariaDB prefix: native ZIP install of the previous candidate, native update to 0.2.0, and verified admin, permanent, short and portable routes on the corrected preview. The full campaign matrix was run on Beta 2, not repeated on 5.6.40.
- [x] Exact original gift resumed via short and portable URLs after native signup and login; manual moderation, a simulated 48-hour continuation delay, and first login in a separate browser session checked with mail captured locally. The approved account was recorded as active before login when the Gift dashboard refreshed.
- [x] Private library upload, duplicate-name refusal, unused deletion, refusal to delete referenced assets, authorized download, unauthorized rejection, invalid-value rejection and preservation of the previous campaign record.
- [x] Dashboard by period, campaign, publication and channel; durable aggregate imports and purge independence on MariaDB. Six concurrent authorized HTTP downloads from independent sessions of one member produced one unique retrieval and five repeats.
- [x] Native Gift configuration, English and French display and locale key parity; source header, function PHPDoc and syntax checks. Actual distribution licence and attribution remain undeclared.

### Still to qualify before any stable decision

- [ ] Confirm the intended distribution licence and copyright attribution.
- [ ] Expand browser/accessibility coverage to physical mobile devices, Safari/Firefox and a screen reader. The tested shared-code MariaDB scenario is recorded above.
- [ ] Decide whether PostgreSQL support is needed; the current driver and DDL are MySQL/MariaDB only.
- [ ] Expand fault-injection coverage for an interrupted update, beyond the verified legacy migration and previous partial-install conflict check.

## Orientation fonctionnelle commune — décision validée le 24 décembre 2026

**Positionnement officiel :** Gift permet de développer et de fidéliser la communauté d'un site Internet en proposant régulièrement des cadeaux numériques réservés à ses membres.

- Gift for Geeklog et Gift for WordPress visent la parité fonctionnelle. Les versions, architectures, API et contraintes de compatibilité restent propres à chaque CMS.
- Le cadeau est un avantage communautaire : compte membre natif actif obligatoire, y compris pour chaque téléchargement et tout contenu réservé. Respecter les réglages d'inscription et les droits du site.
- Acquisition de nouveaux membres, réactivation et fidélisation des membres existants sont les objectifs centraux.
- Pas de liste parallèle de prospects, de téléchargement anonyme ni de récupération contre une simple adresse email. Aucun système d'identité parallèle.
- Newsletter, consentement commercial et emailing restent indépendants ; aucune inscription automatique à une liste de diffusion.
- Conserver les campagnes, publications, références courtes sans UTM ni données personnelles, fichiers protégés, présentations, aide bilingue et mesure facultative. Comparer les fonctionnalités et les définitions des indicateurs entre CMS avant toute évolution ; documenter les écarts temporaires et leur rattrapage.
- Les évolutions fonctionnelles sont étudiées conjointement, sans imposer de dépendance entre plugins ni de synchronisation des numéros de version. Les propositions historiques restent soumises à validation.
- Aucun déploiement, publication officielle ou engagement commercial sans autorisation distincte.

## 1. Purpose

Gift is a standalone Geeklog plugin for developing and retaining a site's community through recurring digital gifts reserved for members. Its WordPress counterpart is [Gift for WordPress](https://github.com/hostellerie/wp-gift). It provides a reusable landing page that encourages visitors to create a site account and allows existing members to retrieve the current gift. Administrators can identify which campaigns and publications lead to confirmed registrations and gift retrievals.

Keep the first version small, reusable across sites, and independent of other plugins. Use Geeklog's native accounts, permissions, configuration, installation lifecycle and public APIs.

## 2. First version — campaign management

- [ ] Create, edit, preview, schedule, activate, end and archive a campaign.
- [ ] Store a title, landing-page content, optional illustration, one or more gift resources, start/end date and state. Use the site's configured time zone; enforce the same publication rules in every access path.
- [ ] Support draft, scheduled, active, ended and archived states, with an explicit current/default campaign. Allow other active campaigns through their own tracked links, but never choose the default ambiguously.
- [ ] Use an accessible landing page with a clear gift description and one primary action appropriate to the visitor: register/sign in or retrieve the gift.
- [x] Protect resources on the server; keep uploaded private files outside the web root and check membership, plugin state and active campaign on every download. A public external URL cannot itself be made private by Gift; document this limitation if external resources are supported.
- [ ] Preserve campaign history and statistics after expiry; do not expose drafts or ended gifts through direct URLs.

## 3. Public URLs and publication tracking

The public campaign identifier is a publication reference, not an internal campaign ID.

| URL example | Meaning |
|---|---|
| `/gift/` | Permanent landing page for the current gift; direct/unattributed visit |
| `/gift/fbp1` | Facebook post reference 1 |
| `/gift/fbr1` | Facebook reel reference 1 |
| `/gift/igp1` | Instagram post reference 1 |
| `/gift/igs1` | Instagram story reference 1 |
| `/gift/igr1` | Instagram reel reference 1 |
| `/gift/tgm1` | Telegram message reference 1 |
| `/gift/nl1` | Newsletter reference 1 |
| `/gift/art1` | Website article reference 1 |

- [x] Generate short, memorable, semi-opaque, URL-safe references automatically from a channel/format prefix and a non-recycled counter unique within each prefix and installation. Enforce uniqueness in storage, including concurrent creation.
- [x] Keep references stable once published. Do not expose sequential internal campaign identifiers as public routes (`/gift/1`, `/gift/2`); maintain no public campaign catalogue by enumerating IDs. References are attribution labels, not secrets or access-control tokens. Never embed personal data or credentials.
- [ ] For each tracked publication store the associated campaign, channel, format, publication reference, full publication text, original publication URL (optional until published), publication date and enabled/disabled status. Provide a copyable generated link before publishing; allow completion of publication metadata afterward.
- [x] Resolve a valid active publication to its active campaign. For an expired campaign reference, offer the current gift when available without exposing the expired gift; distinguish the original publication/campaign from the gift actually offered or retrieved.
- [x] Unknown, disabled or invalid references must not earn credit for an existing publication. Offer the current gift with unattributed traffic or a safe not-found response for malformed/reserved routes. If no current campaign is available, display a friendly unavailable message. Document the exact routing rules and supported URL configuration.
- [x] A member can always visit the permanent landing page. No tracking parameters are required in the public links; no redirects to untrusted destinations.

## 4. Member access and attribution

- [ ] Reuse Geeklog's account registration, confirmation, sign-in and permissions. Do not duplicate identity or email lists.
- [ ] Preserve the resolved eligible publication reference across registration, confirmation and login, including delayed confirmation and returning from the native account flow. Use supported hooks and a minimal, expiry-bounded first-party mechanism subject to privacy settings; verify the real behavior against Core source. Never put personal data in public references.
- [ ] Distinguish confirmed new accounts, existing members and repeat retrievals. Count a confirmed registration once only, with an explicit attribution rule for multiple touchpoints (document a deterministic first- or last-eligible-touch rule before implementing). Do not count a form submission, pending account or login as a confirmed registration.
- [ ] Count a unique retrieval once per member and campaign; track repeat successful retrievals separately if useful. Define retrieval as successful authorized delivery/request, not proof the recipient opened or used the file. Handle retries/concurrent requests safely.
- [ ] Keep original acquisition source distinct from the campaign actually delivered; direct and unknown traffic must remain identifiable as such. A shared link credits the reference, not necessarily the platform on which the visitor discovered it.

## 5. Useful administration and reporting

- [x] Provide native Geeklog administration navigation and permissions for campaigns, publications and reporting. Separate administration from public/member operations.
- [ ] Show campaigns and their states, tracked publication links and concise results by date range, campaign and publication/channel: landing visits, confirmed new registrations, existing-member retrievals, unique retrievals and repeat retrievals where measured.
- [ ] Label every metric and its denominator. Use attributed registrations / measurable visit windows, not raw page requests or an estimate of unique people. Retain a separate rate for confirmed registrations. Handle zero denominators and distinguish visits from unique visitors. Suppress known bots/prefetch traffic where feasible and document remaining limitations.
- [ ] Support minimal privacy-aware tracking: configurable retention and tracking behavior, aggregate statistics where possible, no fingerprinting or unnecessary IP/email logging, no PII in URLs. Document what is stored, attribution window, deletion/anonymization and the effect of disabled measurement. Respect the site's privacy controls.
- [ ] Keep a simple report and filters sufficient to decide which publication or campaign to repeat or improve. CSV export is optional if it does not delay the first usable version.

## 6. Engineering and acceptance gates

Follow the [Memorandum](https://github.com/hostellerie/memorandum), especially its runtime support policy, plugin development guide, plugin API reference and operational/security/UX contracts. Verify APIs against the supported Geeklog Core source and official documentation.

- [ ] Define the smallest plugin contract, data model, versioned schema, permission model, routing, attribution and protected delivery before coding. Use supported Geeklog APIs and table-prefix mapping; avoid SQL injection, XSS, CSRF, IDOR, path traversal and open redirects.
- [ ] Support Geeklog 2.2.2 and later, PHP 5.6.40 minimum with syntax compatible with PHP 5.6, and test relevant PHP 8.x versions. Do not implement Geeklog 2.1.1 runtime compatibility. Validate other database engines according to the applicable Core/Memorandum support policy; report actual coverage.
- [ ] Supply consistent native installation metadata, plugin manifest, versioning, license/attribution, file headers and PHPDoc, plugin-owned English/French translations, bootstrap-safe callbacks, native configuration, responsive templates and assets. Use the actual project's approved license, not an invented attribution.
- [ ] Package a real installable ZIP; test upload/autoinstall, activation, disabling (including direct entry points), reactivation with data intact, failed-install cleanup, uninstall and reinstall, upgrade/version checks and schema preservation. Verify the packaged files, not just source checkout. Include shared-file/multisite and database-prefix isolation where applicable.
- [ ] Test public routes, publication creation/collisions, dates/time zones, unknown/expired/disabled references, no-active-gift case, unauthorized file access, existing-member retrieval, native registrations including pending and delayed confirmation, attribution continuity, retries, counters, administrative rights, security checks and privacy settings on a real local Geeklog installation.
- [ ] Run lint and applicable automated checks in CI on supported runtimes; validate on actual Geeklog 2.2.2 and the available 2.2.3 target. Record exact versions, test environments, source SHA, commands, results and unresolved limitations. Distinguish tests run locally from CI and tests not run.
- [ ] Document the installation, administration, public routes, permissions, storage, tracking semantics, upgrade/uninstall behavior and known limitations; update roadmap/checklist and changelog from actual evidence.

## 7. Proposals for future iterations

These ideas are grouped by topic. Their order does not indicate priority.
Selection, sequencing and release assignments remain open until the pilot
results have been reviewed. No feature in this section is approved for
implementation by its inclusion here.

### Field pilot and release readiness

- Pilot 0.5.8 on ecologie-pratique.org and le-cordiste.com with their respective
  2027 guides. Verify the mobile layout, new account activation email, return
  to the gift after login, existing member access and protected downloads.
- Use distinct publication references per placement. Check measurable visits,
  registrations, confirmations, first logins, unique and repeat retrievals and
  conversion rates against observed journeys. Record issues and feedback per site.
- Consider a feature freeze during the pilot, then group verified fixes into
  a maintenance candidate. Reconcile historical checklists with test evidence
  and review the outstanding stable release checks above before distribution.

### Campaign planning and automation

Goal to evaluate: prepare twelve monthly campaigns in one session, let Geeklog
rotate the public gift throughout the year and review results each month.

- Schedule automatic changes of the current gift on `/gift/` using site time.
  Define how manual overrides, overlapping campaigns and gaps are handled.
- Duplicate a campaign into a draft with fresh references and separate statistics.
- Save reusable campaign templates with each site's visual identity.
- Show past, current and upcoming campaigns on a calendar.
- Detect conflicting dates before scheduling the next current gift.
- Notify administrators before a campaign ends if no successor is ready.
- Check file availability, broken links and missing configuration before publication.

### Promotion within Geeklog

- Offer a configurable sidebar block featuring the current gift.
- Offer a promotional centerblock for the home page.
- Provide an optional entry in Geeklog's plugin menu.
- Resolve `[gift:current]` in articles and static pages.
- Display a temporary promotional banner during a chosen period.
- Optionally hide promotions from members who already retrieved the gift,
  subject to available data and retention settings.
- Generate a distinct tracked link per placement so administrators can compare
  results without manually editing site content each month.

### Measurement and reporting

- Measure reactivation after 30, 90 or 180 days of inactivity. Define qualifying
  activity and distinguish returning inactive members from other existing members.
- Identify drop-off between registration, confirmation, first login and retrieval.
  Account for delayed confirmations when comparing cohorts.
- Measure average elapsed time from an eligible visit to the first retrieval.
- Compare a gift with earlier campaigns over equivalent periods.
- Measure how many members return for successive monthly gifts.
- Offer optional monthly summaries and end-of-campaign reports by email to administrators.
- Distinguish Facebook page posts from group posts in reporting.
- Consider LinkedIn, WhatsApp, YouTube and QR codes as additional sources or
  formats. Preserve existing references and their attribution.
- Retain the earlier proposals for CSV export, richer comparisons and aggregate
  reporting across sites where useful.

Respect measurement preferences and retention periods. Document denominators,
eligibility and gaps in historical data. Avoid extending individual tracking
solely to calculate a metric.

### Member experience

- Provide a personal “Mes cadeaux” area with retrieval history.
- Allow administrators to decide which previous gifts remain available.
  Enforce eligibility on each request and keep expired resources protected by default.
- Announce the next gift without exposing draft content or private files.
- Let members request notifications when a gift becomes available.
- Offer a simple rating after retrieval and suggest related resources.
- Explore targeted content upgrades, gift variants and controlled A/B tests.

### Editorial workflow

- Build a copyable prompt using the current campaign's fields.
- Provide prompts for Facebook posts, newsletters and promotional articles.
- Maintain a library of reusable promotional copy.
- Export and import campaigns between Geeklog sites, with explicit handling
  of private files and site-specific links.
- Define campaign-specific SEO and Open Graph metadata and a dedicated
  social sharing image. Use only public content in previews.

### Optional integrations

Keep Gift usable independently. Gift handles acquisition and retention through
gifts. GUS measures audience activity. A future Marketing plugin could combine
attribution and reporting across campaigns through optional acquisition events.
Newsletter manages subscriptions and communication preferences. Store handles
sales. Use supported interfaces without reading other plugins' private tables
or duplicating account logic.

No automated social publishing, CRM, paid-product funnel, mass mailing or general marketing platform in the initial scope.

## 7A. Optional new-gift email subscription

**Approved direction, 24 December 2026; implementation and release assignment pending.** Offer authenticated members an optional, unchecked subscription to notifications of newly available gifts, on the member-only gift page beside or after the recovery action. Do not gate recovery, membership or access on subscribing. Display existing preference and unsubscribe/manage-preferences action when supported.

Hello (or a compatible public communication service) owns subscription state, consent history, notification recipient selection and delivery through its controlled queue. Gift owns the campaign and its publication event. Use an optional, authorized public interface; no direct access to other plugin tables, no second subscriber database, no dependency on Hello. Hide the subscription control when no compatible service is available. A new gift announcement uses a distinct Gift opt-in, not newsletter/digest consent and not the transactional channel. No automatic enrollment or unattended mass send by default. Deduplicate publication-triggered requests and preserve the member's access after unsubscribing.

**Revised group decision, 24 December 2026.** Gift will provide a native, privilege-free `Gift Subscribers` recipient group, populated by default with existing and future active members except those with recorded Gift opt-outs. This is a targeting segment, not evidence of communication consent. Hello will own the Gift-specific sending eligibility and unsubscribe history; on withdrawal, immediately suppress pending deliveries and remove the member from the group via the public service, with retry-safe synchronization when a provider is unavailable. A migration, upgrade, activation or login must never re-add an opted-out member; explicit renewed choice is required. Before default sending, verify applicable consent or another valid legal regime and prior notice; members without appropriate eligibility are not mailed even if included in the group. Preserve access to gifts for unsubscribed members. Implement creation and initial population of the group through native APIs, with permission-free membership, preview/counts, batch-safe and idempotent migrations, site isolation, and uninstall handling. No production group creation or mass sending is authorized by this roadmap entry.

Coordinate functional parity with Gift for WordPress and the [Hello communication preferences roadmap](https://github.com/hostellerie/hello/blob/hello-2.3.0/ROADMAP.md#11b-independent-communication-preferences-and-new-gift-notifications). Qualify both provider-present and provider-absent paths, opt-in/out, authenticated permissions, CSRF, repeated events and access regression. Non-blocking for current candidates.

## 8. Development and release policy

The CI builds and verifies a reproducible `dist/gift_<version>_<minimum Geeklog>.zip`
with its SHA-256 checksum after all tests succeed. Only a current tested `main`
commit can publish the latest development package to `dist/`; archive-only
commits do not retrigger CI. Pull requests build an artifact but never write
back to the repository. This does not authorize a stable release or production deployment.

Implement in small coherent increments on `main`, with reproducible tests and conservative failure handling. Resolve ordinary implementation decisions autonomously within this roadmap and record significant deviations. A development ZIP is not a stable release. Do not create a release/tag, publish to an upstream repository, deploy to production or claim unsupported compatibility without explicit approval and verified evidence.

### 0.6.1 — Manual synchronization

Implemented on development branch; validate migration, 1,270-account fixture, disabled cron, concurrent requests, exclusions and packaging before release.
