#!/usr/bin/env sh
set -eu
cd "$(dirname "$0")/.."

awk -v heading="## [${1:?Usage: sh bin/release-notes.sh <version>}]" '
	index($0, "## ") == 1 { if (found) exit; found = index($0, heading) == 1; next }
	!found { next }
	/^  [^ ]/ { sub(/^ +/, " "); printf "%s", $0; next }
	/^[^#* -]/ && prose { printf " %s", $0; next }
	{ printf "%s%s", (started ? "\n" : ""), $0; started = 1; prose = /^[^#* -]/ }
	END { if (!started) exit 1; print "" }
' CHANGELOG.md
