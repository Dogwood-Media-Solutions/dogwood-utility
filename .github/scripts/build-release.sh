#!/usr/bin/env bash
#
# Checks that the plugin is ready to release and builds the installable zip.
# Run by .github/workflows/release.yml. It stops with a plain-English error when
# something is not right, so a half-finished version never becomes a release.
#
# Makes:
#   dist/dogwood-utility.zip   The plugin, ready for Plugins > Add New > Upload.
#   dist/notes.md              This version's changelog entry, used as release notes.

set -euo pipefail

SLUG="dogwood-utility"
MAIN="${SLUG}.php"

fail() {
	echo "::error::$1"
	exit 1
}

[ -f "${MAIN}" ] || fail "${MAIN} is missing from the top of the repository."

# The version is typed in two places in the main file. Read both.
HEADER_VERSION="$({ grep -m1 -E '^[[:space:]]*\*[[:space:]]*Version:' "${MAIN}" || true; } \
	| sed -E 's/^.*Version:[[:space:]]*//' | tr -d '\r' | sed -E 's/[[:space:]]+$//')"
CONST_VERSION="$({ grep -m1 -E "^define\([[:space:]]*'DOGWOOD_UTILITY_VERSION'" "${MAIN}" || true; } \
	| sed -E "s/^.*'DOGWOOD_UTILITY_VERSION'[[:space:]]*,[[:space:]]*'([^']*)'.*$/\1/" | tr -d '\r')"

[ -n "${HEADER_VERSION}" ] || fail "No 'Version:' line found in the header of ${MAIN}."
[ -n "${CONST_VERSION}" ] || fail "No DOGWOOD_UTILITY_VERSION line found in ${MAIN}."
[[ "${HEADER_VERSION}" =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]] \
	|| fail "Version '${HEADER_VERSION}' is not three numbers with dots, like 2.0.1."
[ "${HEADER_VERSION}" = "${CONST_VERSION}" ] \
	|| fail "The two versions in ${MAIN} do not match: the header says ${HEADER_VERSION}, DOGWOOD_UTILITY_VERSION says ${CONST_VERSION}. Make them the same, then push again."

VERSION="${HEADER_VERSION}"

grep -q -E '^[[:space:]]*\*[[:space:]]*Update URI:[[:space:]]*false[[:space:]]*$' "${MAIN}" \
	|| fail "The 'Update URI: false' line is missing from the header of ${MAIN}. It stops WordPress from offering another plugin's update for this one."

[ -f changelog.txt ] || fail "changelog.txt is missing."
grep -q -F "[${VERSION}]" changelog.txt \
	|| fail "changelog.txt has no entry for [${VERSION}]. Add one, then push again."

# Files every site needs. The .htaccess is a hidden file and easy to leave behind.
for needed in uninstall.php starter/index.php starter/css/custom.css \
	starter/functions/custom-functions.php starter/functions/index.php starter/functions/.htaccess; do
	git ls-files --error-unmatch "${needed}" >/dev/null 2>&1 \
		|| fail "${needed} is not in the repository. It is part of the plugin: add it, then push again."
done

# Leftovers from version 1.0.0. Site code no longer lives in the plugin.
for old in functions css; do
	if [ -e "${old}" ]; then
		echo "::warning::The '${old}' folder at the top of the repository is left over from version 1.0.0. The plugin no longer reads it: delete it."
	fi
done

# Build the zip from what is committed, without the GitHub-only files.
rm -rf build dist
mkdir -p "build/${SLUG}" dist
git archive HEAD | tar -x -C "build/${SLUG}"
rm -rf "build/${SLUG}/.github" "build/${SLUG}/.gitignore" "build/${SLUG}/.gitattributes"
(cd build && zip -r -X -q "../dist/${SLUG}.zip" "${SLUG}")

# Release notes: this version's block from changelog.txt.
awk -v want="[${VERSION}]" '
	index($0, want) == 1 { on = 1; print; next }
	on && /^\[[0-9]/      { exit }
	on                    { print "- " $0 }
' changelog.txt | sed -E 's/^- (Added|Changed|Fixed|Removed)[[:space:]]*$/\n**\1**\n/; s/^- [[:space:]]*$//; s/^\[/### [/' > dist/notes.md
[ -s dist/notes.md ] || echo "Dogwood Utility ${VERSION}" > dist/notes.md

if [ -n "${GITHUB_OUTPUT:-}" ]; then
	echo "version=${VERSION}" >> "${GITHUB_OUTPUT}"
fi
echo "Dogwood Utility ${VERSION} is ready: dist/${SLUG}.zip"
