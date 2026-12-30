# Gift for Geeklog

Gift manages digital gifts, tracks the publications that promote them, and uses
Geeklog accounts to authorize file retrieval. Existing site email and newsletter features remain independent of Gift. Download buttons use the campaign member-action label (or the localized default); multiple resources are numbered without exposing their filenames in the button. It neither manages a mailing list
nor requires a subscription. It does not depend on GUS, Hello or Marketing.

The 0.6.2 development candidate keeps the native, optional [Gift audience segment](SUBSCRIBERS.md) in account preferences. The gift page shows only a scoped email announcement option when a compatible provider is available. Gift does not send mail or infer consent from group membership.

## Installation and first campaign

1. Target Geeklog 2.2.2 or later, PHP 5.6.40 or later, and the Geeklog
   MySQL/MariaDB driver. The version requirements are not a claim that every
   combination was tested. Download the latest development ZIP from [`dist/`](dist/)
   (for example `gift_0.5.11_2.2.2.zip`). The name contains the Gift version
   and minimum Geeklog version, both read from `plugin.json`. The ZIP contains
   a top-level `gift/` directory and is refreshed automatically on `main` only
   after all development checks pass. The adjacent SHA-256 file verifies it.
   For a local build use `sh tools/build-zip.sh`. This is not a stable release.
2. Upload the ZIP from **Admin → Plugins**. The file must be recognized as
   `application/zip` by Geeklog's uploader. Open **Admin → Gift** as a Root
   administrator or a member of **Gift Admin**.
3. Ensure the Geeklog data directory is writable by PHP and is not accessible
   on the web (including via web server aliases). Gift creates its own private
   directory; any operator-deposited files must have ordinary basenames
   and no symlinks. Only share resources intended for active site members.
4. In Gift's Files section, upload a private resource or remove an unused one.
   Uploading requires Gift admin rights, never replaces an existing file, and
   respects both the PHP upload limit and Gift’s 20 MiB cap. In-use files
   cannot be deleted; change their campaign allocation first.
5. Create a campaign and select files from the private library. Save a draft,
   then preview the guest and member versions. Set the dates and state on the
   campaign and use the action in the campaign listing to make it the current
   gift at `/gift/`. Times use the site's zone.
   A start is inclusive and an end is exclusive. Drafts and scheduled offers
   do not expose their files. Re-enable or reschedule only intentionally.
6. Create a publication before posting and copy its URL. Add the original
   publication's text, URL, and date as they become available. References are
   permanent attribution labels, not secrets. Numbers can skip within a prefix.
   An expired link can show the current gift, never the expired file. An unknown
   or disabled label never credits an existing publication.
7. Gift returns the visitor to the originating gift after native signup and
   first eligible login. A pending visitor sees an activation/sign-in reminder;
   after approval, opening the verification flow or signing in can resume the
   original publication even in another browser. Approval alone does not
   open a browser or authenticate the visitor. Anonymous and non-active
   accounts cannot retrieve private files.

### Unicode and emojis

Gift 0.5.5 stores campaign and publication text in utf8mb4. Upgrade the existing
installation through Geeklog after backing up its database. The upgrade converts only
Gift’s two content tables using their declared source character sets, retaining field
types, identifiers and measurements. Incorrectly encoded historical data or previously
lost emojis cannot be reconstructed automatically. Gift transfers content as UTF-8 bytes
without changing the site's MySQL connection charset. A notice identifies older connection
settings; the site's other features may still need their own utf8mb4 migration.
During staggered deployment, content editing is blocked until the two tables support full Unicode.

### Site columns and landing pages

Gift explicitly requests both native Geeklog sidebars by default, even when
Core's default right-block setting is off. In **Configuration → Gift →
Measurement, links and display**, turn off **Show the site’s sidebar columns**
to hide both sidebars on public Gift pages. The campaign panel then fills the theme’s entire available content area, but the reading column remains left-aligned and constrained by the selected width preset (narrow 58ch, standard 66ch, wide 70ch). Compact empty/error cards retain their width. This site-wide setting does not affect
other Geeklog pages or the admin preview.

If a sidebar is still absent, check the active theme (in Eclipse: Theme Studio →
Appearance → Sidebars), enable the relevant side, and check Geeklog’s Blocks
administration. Blocks assigned only to the home page do not appear on Gift.
Use an enabled left/right block assigned to all topics, with suitable device
and visitor permissions, to test. Gift does not override the theme’s hidden
sidebars, block assignments, member preferences or access rules.

 The marketing layout adapts to available
content width. Campaign headings and buttons align with the reading edge instead of being centered; the empty-state card retains its centered presentation.

### Page without an active gift

In **Configuration → Gift → Page without an active gift**, optionally customize the
localized title, plain-text message, button visibility, label and HTTP(S) link.
Blank text uses the visitor's language; a blank button URL returns to the site home.
The fallback page never exposes campaign files and does not change error responses.
Updating from 0.5.0 adds these settings without modifying campaign data.

### Administration and campaign presentation

The menu has six entries: **Campaigns**, **Publications**, **Files**,
**Results**, **Configuration** and **Help**. Configuration goes directly to
Geeklog's native options (measurement, retention, short links and columns). The
getting-started guide appears in the empty campaign area on a new setup.
Help stays available after campaigns exist, including a guest/account/download
smoke-test procedure and guidance on how to read the results.

A campaign uses one of three presentations: **Minimal** (the default and
fallback), **Editorial** for longer copy, or **Marketing** for a focused
landing page with the primary action up front. All three use the same content
and accounts. Customize the title, optional subtitle, illustration with
alternative text, plain-text presentation, color palette (slate, teal or
indigo), action labels and thank-you message. If enabled, a secondary feedback link opens your own form; Gift does
not collect the responses or require feedback for delivery. The member
thank-you panel does not claim that the browser completed a download.

Preview a saved campaign from its administration view, even when it is a
draft or unavailable to the public. The preview uses the public renderer
without running registration, downloads or measurement. The page layout
can omit surrounding blocks when supported by the active theme; this does not
change Core's header, footer or permissions. Public and administrative CSS
are separate, load in their respective contexts and have versioned URLs.

### Authoring with or without an AI assistant

**Help → Create a campaign with AI** contains the reusable bilingual prompt,
copy button, and an example. The same help is reachable from the campaign
form. No AI account, integration or API key is needed by Gift. If you use an
assistant, give it only the public facts it needs, review its draft and copy
the **rendered** visitor and member texts separately into their named editors.
Pasting Markdown source does not make it formatted.

The visitor introduction can remain visible after login. Member instructions
are rendered only for an active account; an administrator can preview them
without making a real download or recording a visit. Use Gift's file
selection and native buttons, never put a protected download URL or credentials
in pasted text. A link for optional feedback is configured separately.

Native TinyMCE is available when installed and enabled in Geeklog, including
for the administrator's editor preference. Plain-text entry remains possible
without it. Use the HTML source option only for simple, deliberately permitted
markup. The server restricts headings, paragraphs, emphasis, lists, links,
images with alternative text, quotes and simple callouts. Pasted fonts,
styles, scripts, forms, embeds, arbitrary classes and unsafe URLs do not
become part of the campaign. Keep images on a trusted web origin you control;
the clipboard is not a binary upload mechanism. Use the visual presets rather
than supplying CSS. Preview both audiences before sharing a publication link.

### URL configuration

`/gift/` is the permanent page. The portable `/gift/index.php?r=fbp1`
route works without rewriting. To use `/gift/fbp1`, configure the web
server, then turn on **Use short links** in **Gift → Configuration**.
Gift still displays a portable fallback in the admin. Example Apache rewrite
in the site URL root (or adjust for your site's subdirectory):

```apache
RewriteRule ^gift/([a-z]+[0-9]+)$ gift/index.php [END,QSA]
```

For Nginx, use an internal rewrite to the Gift index (no 301/302), preserving
the original request URI, before running your existing PHP location. In
either case confirm both routes on your site before sharing short URLs. Only
known, supported prefixes are accepted; the reference never grants access.
The archive never installs a rewrite into Core files.

### Measurement

Measurement is **off by default**. Enable it only with appropriate site
privacy/consent controls. Gift honors GPC and DNT and excludes recognizable
robots and prefetch; visibility is measured as eligible landing requests,
not people. It uses no fingerprinting and stores no email or IP in its
measurement tables. Core and web servers may log independently.

The dashboard reports by campaign, publication, channel or all sources. Dates
use the site's configured timezone. It separates three views so counts and
denominators are not mixed:

- **Events:** eligible landing requests, registrations, activations observed
  in Geeklog, first active native logins, and unique and repeat deliveries, on
  each event's date. Activation does not prove receipt of an email, and
  downloading does not fabricate a login. Administrative approval is
  observed by the scheduler or an authorized dashboard view.
- **Registration cohorts:** activation and first-login rates divide their
  cohort counts by registrations grouped by registration date.
- **Visit cohorts:** a measured visit is an eligible anonymous visit window
  attached to a first-party browser token, offered campaign and publication
  (or direct access). Repeated landings in that window do not add visits.
  A native signup can claim at most one eligible window within 30 days.
  The rate is **attributed registrations / measured visits**. The dashboard
  also shows **confirmed attributed registrations / measured visits**.
  Later confirmations go back to the originating visit's date, not their
  observation date. Use visit cohorts at least 60 days old for settled
  comparisons (up to 30 days to register and another 30 to confirm).
  A zero denominator leaves the rate blank. Browser tokens are not people:
  different browsers, blocked cookies and opt-outs affect eligibility.

A known tracked touch is attributed separately from the actual gift offered;
the direct route does not override a valid tracked touch. Data from before
0.3 lack the visit-cohort evidence and do not contribute to those rates.

A unique delivery is the first counted authorized request for a readable
file by a member for a campaign during the individual retention window, not
proof the recipient used or finished downloading it. The same pair is
counted once even under concurrency. For that first delivery, a **new member**
registered less than 30 days earlier according to Geeklog; an **existing
member** registered at least 30 days earlier. Unverifiable or historical
membership ages stay **unknown**. Repeat requests are separate.

Individual measurement rows expire after a configurable 30–365 days
(default 90); browser touch tokens expire after 30 days. Public routes and
return navigation work with measurement disabled. Account deletion and
individual purge do not remove anonymous daily aggregates. Uninstall removes
Gift configuration, permissions and data tables, including aggregates, but
preserves private files. Back up database and files before upgrading.

### Compatibility and development status

Gift 0.5.0 targets the Geeklog MySQL/MariaDB driver with InnoDB. PostgreSQL
is not supported: besides DDL and migrations, it would require adapting
atomic insert/update, affected-row semantics and schema discovery, then
qualifying the same concurrency and native-upgrade scenarios. Wait for a
target installation to require it before taking on a second driver.

The 0.4 to 0.5 upgrade adds opt-in rich fields and styling. Existing
descriptions are preserved and shown as escaped visitor text until explicitly
edited. Initial member instructions are empty. The upgrade does not rewrite
campaign attachments, publications, native settings or measurements.

The 0.3 to 0.4 upgrade adds optional presentation data without rewriting
campaigns, settings or counters. A campaign with no presentation data uses
Minimal with its existing title, description and illustration.

Run the native upgrade on **each** site after updating shared files. When the
hosting setup caches PHP bytecode, have the operator refresh the cache or
reload the PHP workers before verifying a staged rollout. With shared 0.4
files, an already verified 0.3 site continues to deliver gifts and update
its existing statistics using Minimal until its own upgrade. Where
only the previous 0.2 schema is present, Gift keeps protected delivery, account return and existing reports available.
Measurement pauses on that site until its native upgrade; the pause is not
backfilled. Do not bypass the
site-level upgrade screen. An unsupported version or incomplete schema is
not treated as current. Table names use the site prefix; private files,
settings and cookies are isolated by site identity. A site URL change can
change the private directory identifier; plan a backed-up resource move
rather than sharing directories across sites. The actual coverage of the
qualification is in [ROADMAP.md](ROADMAP.md).

The native upgrade preserves existing 0.2 aggregate statistics without
guessing earlier visit cohorts or member ages. The historical move from
0.1 retains only available data: 0.1 did not store the campaign of signup,
individual first logins, precise confirmation dates or the dates of
repeated retrievals. Legacy repeats were bucketed with their surviving
first-retrieval record. The installed version is written after successful
initialization; back up the database and data directory first.

[CHANGELOG.md](CHANGELOG.md) tracks development candidates. No distribution
licence or attribution is declared by either this fork or its upstream
repository. Before distribution, confirm the rights holders and their
authorization, the applicable licence and terms for any included assets,
and the copyright notice/author credit to use. Do not infer these from a
neighbouring Geeklog plugin. A developer ZIP is not a stable release or
authorization to deploy.

## Démarrage rapide

Dans **Administration → Plugins**, installez le ZIP, puis ouvrez **Gift**.
Téléversez un fichier dans la bibliothèque privée, sélectionnez-le dans le
formulaire de campagne et définissez la campagne comme cadeau actuel depuis
sa liste. L’onglet **Aide** décrit la programmation, l’aperçu et la recette
anonyme. Créez une publication pour obtenir un lien de suivi. L'accès au fichier nécessite un compte Geeklog actif et
n'inscrit pas à une newsletter. Activez la mesure dans Gift uniquement si la
politique de confidentialité du site le permet.

Sur Geeklog 2.2.2 avec PHP 8.4, l'extracteur natif peut échouer avant de charger
Gift. En laboratoire, décompressez le dossier `gift/`, placez ses fichiers
internes dans `plugins/gift`, ses fichiers `public_html/` dans
`public_html/gift` et ses fichiers `admin/` dans `public_html/admin/plugins/gift`.
Utilisez ensuite le bouton **Installer** de Geeklog. Ne remplacez pas des
dossiers ou tables existants sans sauvegarde et sans vérifier leur provenance.

### Campaign access priority (0.5.9)

Existing campaigns default to reactivation: sign in, recover an existing account, or create an account if registration is enabled. Select acquisition in the campaign settings to put signup first; the custom guest CTA applies only to that primary signup. Native recovery keeps the original reference for 48 hours in the same browser; if using another browser or device, reopen the original gift link after signing in. No remote login or account linking is added. The new aggregate action counters are available only after native plugin upgrade and respect the existing measurement settings; do not interpret them as unique users or successful password resets.

### Publication access priority (0.5.10)

Each publication can inherit the campaign (default), prioritize existing members, prioritize new registrations, or present both actions equally. Account recovery remains available in every mode; disabled registration is always respected. A direct gift link uses the campaign setting. When an eligible historical publication leads to the current default gift, its audience preference is retained along with its source attribution. Existing publications inherit automatically after upgrade. Use distinct publication references for comparisons and keep their mode fixed while measuring; past statistics are not retroactively labelled by access mode.

Set a public HTTP(S) featured image URL and optional alternative text per publication. Blank inherits the campaign image. The displayed image is also exposed as Open Graph metadata through the native document head; social services may cache previews. For historical links redirected to a newer gift, the current gift image is used rather than advertising an expired gift. Private files remain protected and are never used as public image sources automatically.

### Featured image chooser (0.5.11)

Campaign and publication forms offer the native Geeklog Rich Filemanager gallery when Core enables it and the administrator has the required rights. Upload or select a public image, then save the Gift form. The chooser accepts same-site public JPEG, PNG, GIF, WebP and AVIF URLs from the originating trusted gallery window; manual HTTP(S) URLs remain available. Preview thumbnails help confirm the selected image. Core retains control of permissions, upload limits and storage; Gift never exposes its private download library.

## Relance des membres par email

Sur une copie HTTPS, mettre à jour le plugin et ouvrir son administration. Créer une publication dédiée à la relance, choisir « Membres — recevoir le cadeau par email », enregistrer et utiliser son lien de publication. Les autres publications et les comptes connectés gardent leur parcours habituel. Exclure les routes Gift du cache et masquer le paramètre gift_pass dans les journaux du serveur et du proxy.

Tester avec une boîte de test liée à un seul compte actif en navigation privée. Vérifier la réponse identique avec une adresse inconnue, puis ouvrir le lien reçu, cliquer sur le téléchargement et vérifier que le même fichier ne peut plus être servi avec ce lien. Vérifier aussi l’expiration, la désactivation du compte et le changement de publication. Aucune connexion, inscription ou modification d’abonnement. Le lien est transmissible comme tout lien porteur. Ne pas utiliser pour des données personnelles.

Le lien expire après 2 heures. Un seul téléchargement autorisé par fichier. Limites par fenêtres fixes et par site, indépendantes de Hello : une demande par adresse sur 5 minutes, 10 par IP sur 15 minutes, 3 envois par membre et 60 envois au total par heure. Prévoir la marge nécessaire sur le quota partagé et fractionner la relance. Les messages passent par le transport natif.

Résultats, tous canaux : tableau par publication et date de demande lorsque les mesures sont autorisées. Les demandes valides après filtrage IP et adresse incluent les adresses inconnues. Un envoi accepté ne garantit pas la réception. Un lien utilisé correspond au premier fichier servi, pas à une ouverture ni à un visiteur unique. Le serveur ne confirme pas la fin du transfert. Les compteurs habituels restent dédupliqués par campagne et membre.

## Canaux et formats

Créer une publication pour chaque diffusion. Le canal et le format déterminent sa référence permanente.

- Facebook — Publication, Reel, Story, Publication de groupe
- Instagram — Publication, Story, Reel, Lien en bio
- LinkedIn — Publication, Article, Infolettre, Vidéo, Document / carrousel, Publication de groupe
- X — Publication, Fil de discussion, Réponse
- YouTube — Vidéo, Short, Publication
- TikTok — Vidéo, Lien en bio
- Pinterest — Épingle
- Threads — Publication, Fil de discussion
- Bluesky — Publication, Fil de discussion
- Mastodon — Publication
- Reddit — Publication, Commentaire
- WhatsApp — Message, Chaîne, Statut
- Messenger — Message
- Telegram — Message
- Discord — Message
- Email — Campagne, Relance, Signature
- Newsletter — Infolettre
- Website — Article, Bannière
- Podcast — Épisode
- SMS — Message
- Print — QR code
