#!/bin/sh
# Gift 0.5.0 | tools/build-zip.sh
# Assemble and verify the native Geeklog development archive.
# Copyright attribution and distribution licence are not declared in this repository.
set -eu
cd "$(dirname "$0")/.."
mkdir -p dist
version=$(php -r '$m = json_decode(file_get_contents("plugin.json"), true);
    if (!isset($m["version"]) || !preg_match("/\A[0-9]+\.[0-9]+\.[0-9]+\z/D", $m["version"])) {
        fwrite(STDERR, "Invalid Gift version in plugin.json\n");
        exit(1);
    }
    echo $m["version"];')
stage=$(mktemp -d "$PWD/dist/.staging.XXXXXX")
trap 'rm -r -- "$stage"' EXIT HUP INT TERM
mkdir "$stage/gift"
cp -R README.md ROADMAP.md CHANGELOG.md plugin.json autoinstall.php domain.php presentation.php public-presentation.php functions.inc runtime.php auth.php stats.php upgrade.php config_language.php configuration_validation.php admin language public_html sql templates "$stage/gift/"
# Stabilize metadata so identical source packages have the same hash on repeat builds.
export TZ=UTC
find "$stage/gift" -type f -exec chmod 0644 {} +
find "$stage/gift" -type f -exec touch -t 200001010000.00 {} +
out="$PWD/dist/gift-$version.zip"
(cd "$stage" && find gift -type f | LC_ALL=C sort | zip -q -X "$stage/candidate.zip" -@)
unzip -tq "$stage/candidate.zip"
mv "$stage/candidate.zip" "$out"
(cd dist && sha256sum "gift-$version.zip" > "gift-$version.zip.sha256")
