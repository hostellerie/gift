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
5. Create a campaign, preview it, set its opening and closing times, and choose
   it as the default if it should appear at `/gift/`. Times use the site's zone.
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

The dashboard groups retained aggregate totals by campaign, publication,
channel or all sources, with date filtering in the site's timezone. It shows
landing requests, registrations, observed activations, first observed active
native logins, unique member/campaign retrievals and repeat requests. Day
counts use each event's date. Activation and first-login rates both use the
period's registration cohort as the denominator; a zero denominator means
no rate, and recent cohorts may still be incomplete. Gift records Core's
active status (it does not independently prove email receipt), separately
from native login. Administrative approvals without a Core plugin callback
are reconciled by the native scheduler or an authorized Gift dashboard view, so their date is the observation
date. Retrieving a resource does not fabricate a login.

Gift attributes an eligible native signup to the last measured publication
touch, within 30 days, with the actual offered campaign recorded separately.
For delivery, a repeat is an authorized request after the member/campaign
pair was already counted within the individual retention window. Gift counts
the server's authorized request for a readable file, not completion or use.
Within retention the pair is counted once even under concurrent requests.

Individual measurement rows expire after a configurable 30–365 days
(default 90); browser touch tokens expire after 30 days. Public routes and
return navigation work with measurement disabled. Account deletion and
individual purge do not remove anonymous daily aggregates. Uninstall removes
Gift configuration, permissions and data tables, including aggregates, but
preserves private files. Back up database and files before upgrading.

### Compatibility and development status

Gift 0.2.0 targets the Geeklog MySQL/MariaDB driver (InnoDB). PostgreSQL
cannot be selected: the current schema/migration and atomic upserts are
MySQL-specific. Configuration follows each site's installed schema version;
shared-package sites must each run the native upgrade. Table names use the
site prefix, and private directories/cookies are isolated by site identity.
A site URL change can change the private directory identifier; plan a backed-up
resource move rather than sharing a directory across different sites.
Multi-site infrastructure sharing a single database and common PHP files
still needs a full acceptance test. Application support for PHP 5.6.40 and
Geeklog 2.2.2 is governed by the real-platform checks in [ROADMAP.md](ROADMAP.md).

Gift migrates retained 0.1 measurements on the native update, once. Legacy
activation observations are preserved, but no first-login events or
activation event dates can be reconstructed; the original campaign at
signup was not recorded in 0.1. Legacy repeats are dated to their surviving
first-retrieval record because their actual dates were not stored. The
transfer cannot recover data purged before upgrading. The installed version
is written only after successful initialization.

Distribution licensing and copyright attribution are not declared in the
repository; do not infer them from another Geeklog plugin. No developer ZIP
is a stable release or an authorization to deploy.

## Démarrage rapide

Dans **Administration → Plugins**, installez le ZIP, puis ouvrez **Gift**.
Déposez un fichier de test dans le répertoire privé affiché, créez une campagne
et choisissez-la comme cadeau par défaut. Créez une publication pour obtenir
un lien de suivi. L'accès au fichier nécessite un compte Geeklog actif et
n'inscrit pas à une newsletter. Activez la mesure dans Gift uniquement si la
politique de confidentialité du site le permet.

Sur Geeklog 2.2.2 avec PHP 8.4, l'extracteur natif peut échouer avant de charger
Gift. En laboratoire, décompressez le dossier `gift/`, placez ses fichiers
internes dans `plugins/gift`, ses fichiers `public_html/` dans
`public_html/gift` et ses fichiers `admin/` dans `public_html/admin/plugins/gift`.
Utilisez ensuite le bouton **Installer** de Geeklog. Ne remplacez pas des
dossiers ou tables existants sans sauvegarde et sans vérifier leur provenance.
