# Gift — development roadmap

**Status (20 December 2026):** Gift 0.1.0 development preview implemented on
the `main` development branch. No stable release or production deployment.

- Chromebook checks: Geeklog 2.2.3 Beta 2 and Geeklog 2.2.2, PHP 8.4.27,
  MariaDB 11.8.6. The native ZIP upload, delayed-registration attribution,
  protected downloads, deduplication, disable/re-enable and same-version
  redeployment passed on Beta 2. Geeklog 2.2.2's native upload raises a Core
  archive-extraction warning under PHP 8.4; unpacking separately then selecting
  native Install, Uninstall and Reinstall worked.
- A deliberate existing-table conflict initially left partial Core installation
  state. Gift now detects an existing owned table/group/permission before
  installation; the same fixture was rejected without creating new state.
  Generic rollback after an unrelated database/IO fault is not proven.
- Remaining before stable consideration: confirm distribution licensing, check
  the PHP 5.6.40 runtime against a real Geeklog site, determine the supported
  2.2.2 upload combinations, and complete browser/accessibility, shared-prefix
  multisite and concurrency checks. A new-version schema upgrade cannot be
  validated until a real migration exists; re-uploading 0.1.0 is not that test.

The checklists below remain the scope and acceptance gates, not a declaration
that all checks have been completed.

## 1. Purpose

Gift is a standalone Geeklog plugin for creating, scheduling and measuring digital gift campaigns. It provides a reusable landing page that encourages visitors to create a site account and allows existing members to retrieve the current gift. Administrators can identify which campaigns and publications lead to confirmed registrations and gift retrievals.

Keep the first version small, reusable across sites, and independent of other plugins. Use Geeklog's native accounts, permissions, configuration, installation lifecycle and public APIs.

## 2. First version — campaign management

- [ ] Create, edit, preview, schedule, activate, end and archive a campaign.
- [ ] Store a title, landing-page content, optional illustration, one or more gift resources, start/end date and state. Use the site's configured time zone; enforce the same publication rules in every access path.
- [ ] Support draft, scheduled, active, ended and archived states, with an explicit current/default campaign. Allow other active campaigns through their own tracked links, but never choose the default ambiguously.
- [ ] Use an accessible landing page with a clear gift description and one primary action appropriate to the visitor: register/sign in or retrieve the gift.
- [ ] Protect resources on the server; keep uploaded private files outside the web root and check membership, plugin state and active campaign on every download. A public external URL cannot itself be made private by Gift; document this limitation if external resources are supported.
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

- [ ] Generate short, memorable, semi-opaque, URL-safe references automatically from a channel/format prefix and a non-recycled counter unique within each prefix and installation. Enforce uniqueness in storage, including concurrent creation.
- [ ] Keep references stable once published. Do not expose sequential internal campaign identifiers as public routes (`/gift/1`, `/gift/2`); maintain no public campaign catalogue by enumerating IDs. References are attribution labels, not secrets or access-control tokens. Never embed personal data or credentials.
- [ ] For each tracked publication store the associated campaign, channel, format, publication reference, full publication text, original publication URL (optional until published), publication date and enabled/disabled status. Provide a copyable generated link before publishing; allow completion of publication metadata afterward.
- [ ] Resolve a valid active publication to its active campaign. For an expired campaign reference, offer the current gift when available without exposing the expired gift; distinguish the original publication/campaign from the gift actually offered or retrieved.
- [ ] Unknown, disabled or invalid references must not earn credit for an existing publication. Offer the current gift with unattributed traffic or a safe not-found response for malformed/reserved routes. If no current campaign is available, display a friendly unavailable message. Document the exact routing rules and supported URL configuration.
- [ ] A member can always visit the permanent landing page. No tracking parameters are required in the public links; no redirects to untrusted destinations.

## 4. Member access and attribution

- [ ] Reuse Geeklog's account registration, confirmation, sign-in and permissions. Do not duplicate identity or email lists.
- [ ] Preserve the resolved eligible publication reference across registration, confirmation and login, including delayed confirmation and returning from the native account flow. Use supported hooks and a minimal, expiry-bounded first-party mechanism subject to privacy settings; verify the real behavior against Core source. Never put personal data in public references.
- [ ] Distinguish confirmed new accounts, existing members and repeat retrievals. Count a confirmed registration once only, with an explicit attribution rule for multiple touchpoints (document a deterministic first- or last-eligible-touch rule before implementing). Do not count a form submission, pending account or login as a confirmed registration.
- [ ] Count a unique retrieval once per member and campaign; track repeat successful retrievals separately if useful. Define retrieval as successful authorized delivery/request, not proof the recipient opened or used the file. Handle retries/concurrent requests safely.
- [ ] Keep original acquisition source distinct from the campaign actually delivered; direct and unknown traffic must remain identifiable as such. A shared link credits the reference, not necessarily the platform on which the visitor discovered it.

## 5. Useful administration and reporting

- [ ] Provide native Geeklog administration navigation and permissions for campaigns, publications and reporting. Separate administration from public/member operations.
- [ ] Show campaigns and their states, tracked publication links and concise results by date range, campaign and publication/channel: landing visits, confirmed new registrations, existing-member retrievals, unique retrievals and repeat retrievals where measured.
- [ ] Label every metric and its denominator. Example: attributed confirmed registrations / eligible measured landing visits (not a percentage of people unless unique visitors are actually measured). Handle zero denominators and distinguish visits from unique visitors. Suppress known bots/prefetch traffic where feasible and document remaining limitations.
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

## 7. Subsequent iterations (not required for 0.1.0)

- Optional interoperable acquisition events/reporting for a future Marketing plugin, with GUS retaining its audience role and email integrations remaining optional. No mandatory dependency, direct access to other plugins' private tables or duplicate account logic.
- Targeted content upgrades, gift variants and controlled experiments.
- Richer comparison/export and multi-site aggregate reporting where real use justifies it.

No automated social publishing, CRM, paid-product funnel, mass mailing or general marketing platform in the initial scope.

## 8. Development and release policy

Implement in small coherent increments on `main`, with reproducible tests and conservative failure handling. Resolve ordinary implementation decisions autonomously within this roadmap and record significant deviations. A development ZIP is not a stable release. Do not create a release/tag, publish to an upstream repository, deploy to production or claim unsupported compatibility without explicit approval and verified evidence.
