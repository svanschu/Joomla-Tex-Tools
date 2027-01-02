#!/usr/bin/env bash
# Build the package of one plugin with Phing in a container. The plugins have independent versions.
#
# Usage: dev/build.sh jatex|kunenatex X.Y.Z    release build, fails while __BUMP_VERSION__ is in the plugin
#        dev/build.sh jatex|kunenatex|all      test build with version 0.0.0
#
# Output: ../packages/JoomTexApps/. Uses the Phing image of SchuWeb Sitemap (QA_CORE, default ~/Git/SchuWeb-Sitemap).
set -euo pipefail

PLUGIN="${1:-}"
VERSION="${2:-0.0.0}"
case "$PLUGIN" in
    jatex|kunenatex) TARGET="$PLUGIN" ;;
    all) TARGET=build
        [[ "$VERSION" == 0.0.0 ]] || { echo "A release is built for one plugin: jatex or kunenatex" >&2; exit 2; } ;;
    *) sed -n '2,7s/^# \{0,1\}//p' "$0" >&2; exit 2 ;;
esac

REPO="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
PARENT="$(dirname "$REPO")"
CORE="${QA_CORE:-$HOME/Git/SchuWeb-Sitemap}"
PHING="$(sed -n 's/^PHING_VERSION=//p' "$CORE/dev/build.sh")"
IMAGE="localhost/schuweb-phing:$PHING"

if [[ "$VERSION" != 0.0.0 ]] \
    && grep -rn __BUMP_VERSION__ "$REPO/src/plugins/$PLUGIN" "$REPO/src/media/plg_$PLUGIN" --exclude-dir=mathjax; then
    echo "Replace __BUMP_VERSION__ with $VERSION first" >&2
    exit 1
fi

podman image exists "$IMAGE" || podman build --build-arg PHING_VERSION="$PHING" -t "$IMAGE" "$CORE/dev/build"
mkdir -p "$PARENT/packages"
podman run --rm --userns=keep-id -v "$PARENT:/work" -w "/work/$(basename "$REPO")" \
    "$IMAGE" -q -f builder.xml -Dbuild.version="$VERSION" "$TARGET"
ls -1 "$PARENT/packages/JoomTexApps/"*"_${VERSION}_"*.zip
