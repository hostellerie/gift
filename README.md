# Gift for Geeklog

Gift manages digital gifts, tracks the publications that promote them, and uses
Geeklog accounts to authorize file retrieval. It neither manages a mailing list
nor requires a subscription. It does not depend on GUS, Hello or Marketing.

## Installation and first campaign

1. Target Geeklog 2.2.2 or later, PHP 5.6.40 or later, and the Geeklog
   MySQL/MariaDB driver. The version requirements are not a claim that every
   combination was tested. For a development ZIP use `sh tools/build-zip.sh`.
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
5. Create a campaign and select its private files directly from the available
   resources. Preview it, set its opening and closing times, and choose it as
   the default if it should appear at `/gift/`. Times use the site's zone.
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

Gift 0.3.0 targets the Geeklog MySQL/MariaDB driver with InnoDB. PostgreSQL
is not supported: besides DDL and migrations, it would require adapting
atomic insert/update, affected-row semantics and schema discovery, then
qualifying the same concurrency and native-upgrade scenarios. Wait for a
target installation to require it before taking on a second driver.

Run the native upgrade on **each** site after updating shared files. Where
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
formulaire de campagne et choisissez la campagne comme cadeau par défaut. Créez une publication pour obtenir
un lien de suivi. L'accès au fichier nécessite un compte Geeklog actif et
n'inscrit pas à une newsletter. Activez la mesure dans Gift uniquement si la
politique de confidentialité du site le permet.

Sur Geeklog 2.2.2 avec PHP 8.4, l'extracteur natif peut échouer avant de charger
Gift. En laboratoire, décompressez le dossier `gift/`, placez ses fichiers
internes dans `plugins/gift`, ses fichiers `public_html/` dans
`public_html/gift` et ses fichiers `admin/` dans `public_html/admin/plugins/gift`.
Utilisez ensuite le bouton **Installer** de Geeklog. Ne remplacez pas des
dossiers ou tables existants sans sauvegarde et sans vérifier leur provenance.
