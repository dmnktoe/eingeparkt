#!/usr/bin/env sh
set -eu
cd "$(dirname "$0")/.."

slug=eingeparkt
rm -rf "build/$slug" "build/$slug.zip" build/make-logos.zip
mkdir -p "build/$slug"

cp -R eingeparkt.php uninstall.php readme.txt assets includes languages templates "build/$slug/"
find "build/$slug" -name '.*' -type f -delete

(cd build && zip -rqX "$slug.zip" "$slug")
(cd logos && zip -qX ../build/make-logos.zip ./*)
