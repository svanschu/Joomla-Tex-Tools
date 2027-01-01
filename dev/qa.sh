#!/usr/bin/env bash
# Static checks for the TeX Tools. Runs the shared dev/qa.sh of SchuWeb Sitemap in its plugin mode.
#
# Usage (from anywhere in the repo):
#   dev/qa.sh                  # all checks
#   dev/qa.sh lint             # php -l with PHP 8.1 ... 8.5
#   dev/qa.sh compat           # PHPCompatibility, target PHP 8.1+
#   dev/qa.sh phpstan [5|6]    # PHPStan against Joomla 5 + Kunena 6.4 and/or Joomla 6 + Kunena 7.1
#   dev/qa.sh baseline [5|6]   # regenerate qa/phpstan-baseline-j<major>.neon
#
# QA_CORE: checkout of SchuWeb Sitemap (default ~/Git/SchuWeb-Sitemap).
# The Kunena library is downloaded once in the pinned version to $QA_CACHE (default ~/.cache/schuweb-qa),
# so the result doesn't depend on the dev sites. Raise the versions here after adapting to a new release.
set -euo pipefail

KUNENA5=6.4.22/pkg_kunena_v6.4.22_2026-12-31.zip
KUNENA5_SHA=feb36b6b41d1e6fb1101e38e9c610a7fbb7af3ab0185cb6ca0e1f163abd25855
KUNENA6=7.1.4/pkg_kunena_v7.1.4_2026-12-31.zip
KUNENA6_SHA=84bd9c8484e9136cd5c52751bb9c1be6d9e109f6fff88663dcc3ab70b34179f8

cd "$(dirname "${BASH_SOURCE[0]}")/.."
QA_CORE="${QA_CORE:-$HOME/Git/SchuWeb-Sitemap}"
export QA_CACHE="${QA_CACHE:-$HOME/.cache/schuweb-qa}"
[[ -x "$QA_CORE/dev/qa.sh" ]] || { echo "SchuWeb Sitemap not found in $QA_CORE (set QA_CORE)" >&2; exit 1; }

# kunena <release/zip> <sha256>: prints a folder that contains libraries/kunena of that release
kunena() {
    local version="${1%%/*}" dir tmp
    dir="$QA_CACHE/kunena-$version"
    if [[ ! -d "$dir" ]]; then
        echo "Downloading Kunena $version ..." >&2
        mkdir -p "$QA_CACHE"
        tmp="$(mktemp -d "$QA_CACHE/kunena.XXXXXX")"
        curl -fsSL -o "$tmp/pkg.zip" "https://github.com/Kunena/Kunena-Forum/releases/download/$1"
        echo "$2  $tmp/pkg.zip" | sha256sum -c --quiet >&2
        unzip -q "$tmp/pkg.zip" "packages/lib_kunena_v$version.zip" -d "$tmp"
        mkdir -p "$tmp/tree/libraries/kunena"
        unzip -q "$tmp/packages/lib_kunena_v$version.zip" -d "$tmp/tree/libraries/kunena"
        mv "$tmp/tree" "$dir"
        rm -rf "$tmp"
    fi
    echo "$dir"
}

case "${1:-all}" in
    all|phpstan|baseline)
        EXT5_PATH="$(kunena "$KUNENA5" "$KUNENA5_SHA")"
        EXT6_PATH="$(kunena "$KUNENA6" "$KUNENA6_SHA")"
        export EXT5_PATH EXT6_PATH ;;
esac

exec "$QA_CORE/dev/qa.sh" "$@"
