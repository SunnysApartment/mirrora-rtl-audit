#!/usr/bin/env bash
# Build an installable zip in dist/ using .distignore.
set -euo pipefail

cd "$(dirname "$0")/.."
SLUG="rtl-doctor"
VERSION="$(grep -m1 -E '^\s*\*\s*Version:' rtl-doctor.php | awk '{print $NF}')"
[ -n "$VERSION" ] || { echo "No version found in rtl-doctor.php" >&2; exit 1; }
grep -q "RTLD_VERSION', '$VERSION'" rtl-doctor.php && grep -q "^Stable tag: $VERSION\$" readme.txt || { echo "Version $VERSION does not match RTLD_VERSION / readme.txt Stable tag" >&2; exit 1; }
BUILD="dist/build"
OUT="dist/${SLUG}-${VERSION}.zip"

rm -rf "$BUILD" "$OUT"
mkdir -p "$BUILD/$SLUG"
if command -v rsync >/dev/null 2>&1; then
	rsync -a --exclude='.*' --exclude-from=.distignore ./ "$BUILD/$SLUG/"
else
	tar -cf - -X .distignore --exclude=./dist . | tar -xf - -C "$BUILD/$SLUG"
fi
(cd "$BUILD" && zip -rq "../$(basename "$OUT")" "$SLUG")
rm -rf "$BUILD"
echo "Built $OUT"
