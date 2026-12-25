# Gift Subscribers (0.6.2 development candidate)

## Member guide / Guide membre

**EN.** In your native account settings (while signed in), open Gift preferences
to opt out of or rejoin the audience for gift announcements. This does not affect
your account, permissions or downloads and does not authorize email. When a
compatible communication provider is available, a separate email control in
account settings and on the active gift page lets you subscribe or unsubscribe.
Without a provider, the gift page contains no subscription or group control.

**FR.** Dans les paramètres de votre compte, après connexion, ouvrez
« Préférences relatives aux cadeaux » pour participer ou non aux annonces.
Cela ne change ni votre compte, ni vos droits, ni vos téléchargements ; ce choix
ne constitue pas un abonnement aux emails. Si un service de communication
compatible est disponible, un contrôle email distinct est proposé dans les
paramètres du compte et sur la page du cadeau actif : « M’informer des prochains
cadeaux » ou « Ne plus recevoir ces emails ». Sans fournisseur, aucun contrôle
de groupe ou d'abonnement n’apparaît sur la page cadeau.

## Operator notes / Notes d’administration

Install or upgrade through Geeklog's native plugin tools. Gift creates its own
native, non-default, privilege-free `Gift Subscribers` group in the selected
site. The installer seeds the first 250 accounts; native scheduled tasks
continue by UID with at most 250 accounts per pass. Create, change and login
hooks also reconcile the current user. A migration may take multiple scheduled
passes, and a site with a disabled scheduler may need one enabled to complete
the population. Only native active accounts are eligible; an inactive UID is
not returned even before its direct assignment is reconciled.

Do not give this group feature rights, nest it, include it in private resource
ACLs or manually set it as a native default. Gift only manages its own direct
assignments; operator ACL changes are outside its control. If a same-name
group already exists without Gift's stored ownership marker, or the group has
become privileged or nested, Gift fails closed for the segment. Campaigns,
protected downloads and optional statistics remain available. Inspect logged
setup problems; never automatically adopt or delete a group's foreign state.
Uninstall only lists a verified owned, uncompromised group and removes Gift's
refusal records with the plugin schema; archive the database when preserving
those records is a requirement. Disabling/re-enabling or upgrading is not
uninstalling and does not erase preferences. No settings, data or users are
copied across sites.

## Proposed Hello contract, v1 (internal PHP only; not operational with current Hello)

From trusted same-site code only, call `gift_subscriptions_v1(array(...))`
with integer `version: 1` and one of these actions:

| Action | Result |
| --- | --- |
| `active_public_campaign` | Active default Gift campaign: ID, title, public URL, nullable start/end and a deterministic per-installation/per-campaign `event_id`; null when unavailable. |
| `candidate_member_ids` | `member_ids` and exclusive `next_after`; provide `after` and a `limit` up to 100. Returns potential recipients only, not consent. |
| `get_segment_membership` | Current active member's `segment_member`, `segment_enabled` and `email_held`; no arbitrary identity. |
| `set_segment_membership` | Current active member only, native CSRF-checked POST and boolean `member`. No inferred email subscription. |
| `record_email_withdrawal` | Same-site trusted Hello provider only; requires an integer `member_id` naming an existing account. Hello must validate its own opt-out proof first (including inactive accounts). This action only withdraws and cannot confer any permission. |

Gift reads or writes the optional provider via an in-process
`hello_gift_preferences_v1(array $request)` only when Hello is enabled and
exports that exact function. Request keys are `version` = 1, `action` = get/set,
`member_id` = current native account, `category` = gift, and `subscribed` =
desired boolean on a write. A compatible read returns
`array('subscribed' => true|false|null)` (null means no recorded scoped decision);
a write must return the actual persisted boolean. An absent function, disabled
plugin, or invalid result makes the email controls unavailable. The provider
must validate the native principal, store decisions/opt-in evidence and treat
this recorded scope separately from Newsletter, Digest, and Transactional.
An announcement is **not transactional**. No remote API, direct Hello database
query, email delivery or automatic queue exists here.

Either withdrawal removes the Gift segment assignment and applies a local email hold before attempting provider synchronization, so provider
failure or merely rejoining the group cannot authorize old consent anew.
Explicit subscribe requires a successful provider write and scoped read-back and restores the segment. Provider writes invoked by Gift must not call back into Gift; use the dedicated withdrawal action only when Hello itself owns the user request.
Before queueing **and again before sending**, Hello must revalidate active
status, eligible segment and no local hold, category-specific authorization,
applicable preferences and legal rules; no default row or automatic
membership is consent. A future queue must durably deduplicate by campaign
event identity (and by member for individual delivery). Candidate retrieval
and event identity generation themselves never trigger an email.

## 0.6.1 — Member synchronization

Open Admin → Gift → Member synchronization. Counts exclude the anonymous account; eligibility means active and not explicitly excluded, not email consent. The progress denominator is eligible accounts. Each manual POST uses the existing site lock and persisted cursor to process up to 250 accounts, even with cron disabled. Repeat until complete; no preference is reset. Cron configuration is not proof of execution.
