#!/bin/sh
set -eu
cd "$(dirname "$0")/.."
mkdir -p dist
version=$(php -r '$m=json_decode(file_get_contents("plugin.json"),true); echo $m["version"];')
stage=$(mktemp -d "$PWD/dist/.staging.XXXXXX")
trap 'rm -r -- "$stage"' EXIT HUP INT TERM
mkdir "$stage/gift"
cp -R README.md ROADMAP.md plugin.json autoinstall.php domain.php functions.inc runtime.php admin language public_html sql "$stage/gift/"
out="$PWD/dist/gift-$version.zip"
(cd "$stage" && find gift -type f | LC_ALL=C sort | zip -q -X "$stage/candidate.zip" -@)
unzip -tq "$stage/candidate.zip"
mv "$stage/candidate.zip" "$out"
(cd dist && sha256sum "gift-$version.zip" > "gift-$version.zip.sha256")
