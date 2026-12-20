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
3. Create the private directory shown below the campaign description using
   operating-system permissions that allow Geeklog to read the files. It must
   be outside the web root (and must not be served by an alias). Copy files
   into it yourself; this developer version does not upload files on your behalf.
   Use ordinary filenames starting with a letter or digit, with no directories.
   Do not use symlinks or place personal or confidential files in this folder.
4. Create a campaign, preview it, set its opening and closing times, and choose
   it as the default if it should appear at `/gift/`. Times use the site's zone.
   A start is inclusive and an end is exclusive. Drafts and scheduled offers
   do not expose their files. Re-enable or reschedule only intentionally.
5. Create a publication before posting and copy its URL. Add the original
   publication's text, URL, and date as they become available. References are
   permanent attribution labels, not secrets. Numbers can skip within a prefix.
   An expired link can show the current gift, never the expired file. An unknown
   or disabled label never credits an existing publication.
6. A visitor uses Geeklog's sign-in or registration, then opens the gift page
   or the original publication link again to retrieve the gift. In particular,
   Geeklog confirmation links may return the visitor to the site's homepage.
   Anonymous users and accounts not yet active cannot retrieve private files.

### URL configuration

`/gift/` is the permanent page. `/gift/index.php?r=fbp1` works without a
rewrite. To use `/gift/fbp1`, configure your server to send that single segment
to `/gift/index.php`, retaining the request path or passing the segment as
`r`. The qualification and file checks are identical in both modes. Do not
route numeric campaign IDs or expose the private directory.

### Measurement

Measurement is **off by default**; only turn it on once appropriate site privacy
and consent controls are in place. Gift honors GPC and DNT, filters recognizable
robots and prefetch, and does not fingerprint visitors or store their IPs or
emails. Geeklog and the web server may keep their own independent logs.
Report visits as eligible landing requests, not people. No conversion rate is
shown because arrival requests and delayed registrations can fall in different
periods. Date filters use the site's time zone.

An expiring first-party token captures the last eligible tracked source before
successful native registration. An untracked visit does not overwrite a
previous eligible reference. Pending accounts are not conversions. The original
publication receives credit on first active native login or an authorized
retrieval by that account within 30 days of registration, even in a different
browser. Publication credit means the link used, not necessarily the platform
where it was found. Retrieval means an authorized request for a readable file,
not that somebody completed or opened the download. The first per member and
campaign is unique within retention. The actual gift served is recorded
separately. No gift is ever returned based on a tracking token.

Gift retains pseudonymous attribution and retrieval rows for 30–365 days (90
by default). Browser tokens expire after 30 days. Native scheduled maintenance
and the Gift admin screen remove expired rows. Long-disabled instances do not
run that maintenance until reactivated. Native account deletion removes its
linked rows when Gift is active. Disabling measurement stops new measurement;
uninstall removes the owned database tables and permissions, not the private
files. Back up the database and files before an upgrade or uninstall.

### Compatibility and development status

The first developer version targets MySQL/MariaDB. PostgreSQL, external gifts,
direct file uploads, CSV export and automatic release publishing are not
part of this developer build. A future schema version must supply an explicit
migration; 0.1.0 rejects unknown upgrade paths. Progress toward
a release is tracked in [ROADMAP.md](ROADMAP.md). No development ZIP is a stable
release.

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
