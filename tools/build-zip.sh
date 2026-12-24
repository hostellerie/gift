#!/bin/sh
# Gift 0.5.8 | tools/build-zip.sh
# Assemble and verify the native Geeklog development archive.
# Copyright attribution and distribution licence are not declared in this repository.
set -eu
cd "$(dirname "$0")/.."
mkdir -p dist
filename=$(php -r '$m = json_decode(file_get_contents("plugin.json"), true);
    if (!isset($m["id"], $m["version"], $m["requires"]["geeklog"]) || $m["id"] !== "gift"
        || !preg_match("/\A[0-9]+\.[0-9]+\.[0-9]+\z/D", $m["version"])
        || !preg_match("/\A[0-9]+\.[0-9]+\.[0-9]+\z/D", $m["requires"]["geeklog"])) {
        fwrite(STDERR, "Invalid Gift package metadata\n");
        exit(1);
    }
    echo $m["id"] . "_" . $m["version"] . "_" . $m["requires"]["geeklog"] . ".zip";')
stage=$(mktemp -d "$PWD/dist/.staging.XXXXXX")
trap 'rm -r -- "$stage"' EXIT HUP INT TERM
mkdir "$stage/gift"
cp -R README.md ROADMAP.md CHANGELOG.md plugin.json autoinstall.php domain.php presentation.php public-presentation.php functions.inc runtime.php auth.php stats.php upgrade.php config_language.php configuration_validation.php subscribers.php SUBSCRIBERS.md admin language public_html sql templates "$stage/gift/"
if [ -n "$(find "$stage/gift" -type l -print -quit)" ]; then
    echo "Symbolic links are not allowed in Gift archives" >&2
    exit 1
fi
# Stabilize metadata so identical source packages have the same hash on repeat builds.
export TZ=UTC
find "$stage/gift" -type f -exec chmod 0644 {} +
find "$stage/gift" -type f -exec touch -t 200001010000.00 {} +
out="$PWD/dist/$filename"
(cd "$stage" && find gift -type f | LC_ALL=C sort | zip -q -X "$stage/candidate.zip" -@)
unzip -tq "$stage/candidate.zip"
unzip -Z1 "$stage/candidate.zip" > "$stage/entries"
for required in gift/plugin.json gift/autoinstall.php gift/functions.inc gift/subscribers.php gift/admin/index.php gift/admin/install.php gift/public_html/index.php gift/sql/mysql_install.php; do
    grep -Fxq "$required" "$stage/entries"
done
# Reject unexpected archive paths, hidden files, tests and local build metadata.
if grep -Ev '^gift/' "$stage/entries" || grep -E '(^|/)\.|^gift/(tests|tools|dist)/' "$stage/entries"; then
    echo "Unexpected file in Gift archive" >&2
    exit 1
fi
mv "$stage/candidate.zip" "$out"
(cd dist && sha256sum "$filename" > "$filename.sha256" && sha256sum -c "$filename.sha256")
