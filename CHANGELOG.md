# Gift changelog

Versions below are development candidates, not official releases. No licence
or copyright attribution has been declared in this project.

## 0.7.0 — optional passwordless gift retrieval per publication

- Add email delivery, expiring file grants and request-date reporting. Upgrade each installation before enabling.

## 0.6.2 — member-friendly gift preferences

- Hide internal group membership on the gift landing. Show a short localized announcement opt-in only to active members when a compatible provider responds; subscribed members instead see confirmation and an explicit unsubscribe action.
- Move the independent audience preference into native Geeklog account settings, including when no gift is active. No access rights, stored consent, configuration or campaign data change.
- Keep all writes authenticated, CSRF-checked and scoped to the current account; return to account settings or the original gift after the action.
- Advance the native package version without changing the 0.6.0 subscriber schema. Add presentation and schema regression checks.

## 0.6.1 — member synchronization

- Manual batch reconciliation and progress in the administration, including sites where native cron has not completed; no preference reset.

## 0.6.0 — Gift Subscribers development candidate

- Add the isolated native audience group, progressive membership sync, and durable voluntary exceptions.
- Add French and English member controls and a documented optional communication provider; no bulk send or live Hello integration.
- Keep group membership and communication consent separate, without changing eligibility to download gifts.

## 0.5.11 — native gallery image chooser

- Select or upload a public featured image using Geeklog's native Filemanager in campaign and publication editors.
- Respect Core permissions and disabled gallery configuration; show the selected thumbnail and retain the manual URL field.
- Validate message origin, originating popup and image URL; no new upload endpoint or public exposure of private Gift files.
- No new schema beyond 0.5.10.

## 0.5.10 — publication access priority

- Each publication can inherit the campaign or override it with reactivation, acquisition or balanced access.
- Existing links inherit automatically; direct links retain campaign defaults. Eligible historical links retain their audience preference on fallback to the current gift.
- Optional public featured image and alternative text per publication, with campaign inheritance and Open Graph share metadata. Expired gifts never show their old image on the replacement gift.
- Balanced access presents both native actions equally when registration is open; recovery and measurement remain unchanged.
- Add publication access and featured image columns through a retry-safe native migration, preserving existing campaigns, links and statistics.

## 0.5.9 — existing account recovery

- Default to existing-member sign-in; acquisition campaigns can explicitly prioritize registration.
- Link to native Geeklog account recovery, preserving the gift reference for 48 hours in the same browser. Reopen the original link if recovering elsewhere.
- Measure eligible login, recovery and registration requests and authenticated returns separately; historical counts are not reconstructed. No additional personal data or remote authentication.
- Add four aggregate counters through an idempotent native upgrade; preserve existing results, campaign content and private delivery.
- Field validation remains required on Geeklog 2.2.2 and 2.2.3.

## 0.5.8 — comfortable reading width

- Preserve the full-width campaign panel when sidebars are disabled, while restoring the selected reading width (58ch, 66ch or 70ch) for copy and the heading area.
- Keep text and actions aligned to the reading edge, preserve the marketing image grid and compact empty/error cards.
- Preserve saved campaign styles and settings; no new options or database columns.

## 0.5.7 — full-width public campaigns

- When Gift sidebars are disabled, expand the campaign panel and content to the theme’s available width instead of retaining the narrow preset cap.
- Keep compact empty/error cards, normal sidebar layouts, and other site pages unchanged.
- Preserve settings and Unicode content on native upgrade.

## 0.5.6 — explicit native sidebar request

- Request both left and right blocks explicitly when the Gift columns setting is enabled; preserve native block eligibility and theme preferences.
- Clarify theme, block assignment and access troubleshooting in the configuration tooltip and guide.
- Preserve Unicode storage and existing data on upgrade.

## 0.5.5 — full Unicode content

- Set utf8mb4 on fresh Gift tables; migrate the two existing content tables without widening text fields or touching other plugins.
- Preserve emoji bytes through publication and campaign writes and reads even with a legacy Core connection charset.
- Block content edits until compatible storage is verified, with localized admin notices. No global charset changes.

## 0.5.4 — campaign alignment

- Align campaign headings, subtitles, descriptions and action groups to the reading edge; keep the compact empty/error state centered.
- Preserve configuration and campaign data during the schema-compatible upgrade.

## 0.5.3 — native Geeklog columns

- Inherit the normal site/theme sidebar rules by default on public Gift pages; add a native Yes/No setting to hide both columns for landing pages.
- Adapt the marketing hero grid to the actual Gift container width rather than viewport width.
- Add the setting on upgrade without changing the campaign, file or statistics schema; preserve previously saved values.

## 0.5.2 — public copy and download labels

- Simplify the member sign-in message and leave newsletter and email management to the site.
- Show “Récupérer votre cadeau” / “Retrieve your gift” by default, retain custom member call-to-action labels, and number multiple downloadable files without exposing technical filenames in buttons or previews.
- Preserve file authorization, download filenames, tracking, settings and all existing campaign data. Native upgrade advances the version marker without changing the schema.

## 0.5.1 — public presentation candidate

- Fix the default public padding for all three campaign layouts. Center and localize the empty-state card with a neutral background, gift icon and optional action.
- Add native site-level empty-state settings for title, message, button visibility, label and URL. Existing 0.5.0 sites can upgrade without changing campaign or statistics tables; empty fields use localized defaults.
- Keep errors distinct from the no-current-gift page and prevent unsafe links.

## 0.5.0 — campaign authoring candidate

- Automatically build the native `gift_<version>_<minimum Geeklog>.zip` and its SHA-256 checksum after successful CI, and track the current development candidate in `dist/` on `main`. No release or deployment is performed.

- Keep the administration light regardless of browser dark-mode preference, with a transparent outer background and light cards. Correct the native Configuration labels and tooltips for legacy Core character sets, including French accents.

- Refine the administration without changing the campaign model: separate campaign list, editor and preview; compact status rows, grouped responsive fields, progressive disclosure, clearer primary actions and native heading controls. Preserve submitted values and adapt UTF-8 plugin markup to legacy Core document charsets. Wrap long publication links on narrow screens.

- Edit visitor presentation and member instructions independently with
  Geeklog's native editor when available, or enter plain text without it.
  Paste formatted copy from an assistant or another rich-text source.
- Keep attachment delivery and account authorization outside editor content.
  Filter supported HTML on the server, regardless of editor or author role,
  and show both audiences in the existing preview.
- Extend the three existing layouts with controlled colors, title fonts,
  content width, spacing and corner styles, without a CSS editor.
- Expand the installed bilingual guide from the original AI prompt: copy
  the prompt, paste the two answers, preview, then share a tracked link.
  An AI service or API key is never required by Gift.
- Keep the previous campaign data, styles, files, publication references,
  settings and counters during the native upgrade.

## 0.4.0 — campaign experience candidate

- Simplify Gift administration to campaigns, publications, files, results,
  native Configuration and Help. Set the current gift from its campaign list.
- Add a getting-started guide, a permanent workflow reference and native
  Configuration help. Explain anonymous, account and download test journeys.
- Render campaigns with shared Geeklog templates and scoped, versioned public
  CSS. Choose Minimal (default), Editorial or Marketing; preview the saved
  campaign as a guest or a member without publishing it or affecting results.
- Customize campaign copy, illustration, accent, action labels and member
  thank-you text. A feedback link is optional and no form data is collected
  by Gift. Delivery, attribution and account behavior are unchanged.

## 0.3.0 — qualification candidate

- Qualify visit-to-registration attribution and separate first retrievals by
  new and existing members without guessing unavailable historical data.
- Choose resources directly from the private file library when editing or
  creating a campaign. Keep the selection and report validation failures.
- Improve the native administration entry points and the dashboard.
- Qualify staggered schema upgrades when sites share the plugin files.
- Include the statistical database tests in development CI.

## 0.2.0 — development preview

- Resume the exact gift after native login, signup and observed activation.
- Add optional short links with a portable URL fallback, private file library,
  and native Geeklog configuration for measurement and retention.
- Retain daily aggregates beyond deletion of individual rows, and report
  registrations, observed activation, first login, and unique/repeat delivery.
- Reject invalid campaign or publication submissions without silently
  dropping values.

## 0.1.0 — initial development preview

- Schedule gift campaigns, track publications with stable short references,
  and serve private files to active Geeklog members.
