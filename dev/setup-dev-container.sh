#!/usr/bin/env bash
# Link both plugins from the repo into a Joomla installation and register them.
#
# Usage (from the host, in ~/projects/schuweb-extensions/tex-tools/container/dev):
#   podman-compose exec -T --user www-data php-j6 /Joomla-Tex-Tools/dev/setup-dev-container.sh
#
# The repo is mounted at /Joomla-Tex-Tools (see podman-compose.yml). Link targets are container paths,
# so the links dangle on the host but work inside the PHP container. Safe to run repeatedly.
# JaTeX gets enabled on the first run. The Kunena plugin stays disabled, enable it in the backend.
# Options:
#   -n   only create the links, do not run the discover install
set -euo pipefail

WEBROOT=/var/www/html
REPO=/Joomla-Tex-Tools
DISCOVER=1

while getopts n opt; do
    case $opt in
        n) DISCOVER=0 ;;
        *) exit 2 ;;
    esac
done

[[ -d "$REPO/src" ]] || { echo "Repo not mounted at $REPO - run this inside the PHP container" >&2; exit 1; }
[[ -f "$WEBROOT/configuration.php" ]] || { echo "Not an installed Joomla root: $WEBROOT" >&2; exit 1; }
cd "$WEBROOT"

# link <target> <link path>: replace an existing link, never write through it
link() {
    local target=$1 name=$2
    if [[ -e "$name" && ! -L "$name" ]]; then
        echo "SKIP $name (real file/dir exists - installed via the installer? uninstall it first)" >&2
        return
    fi
    mkdir -p "$(dirname "$name")"
    ln -sfn "$target" "$name"
    echo "$name -> $target"
}

link "$REPO/src/plugins/jatex"        plugins/content/jatex
link "$REPO/src/media/plg_jatex"      media/plg_jatex
link "$REPO/src/plugins/kunenatex"    plugins/kunena/kunenatex
link "$REPO/src/media/plg_kunenatex"  media/plg_kunenatex

[[ $DISCOVER == 1 ]] || exit 0
export XDEBUG_MODE=off

registered() {
    php -r 'require "configuration.php"; $c = new JConfig;
        $d = new mysqli($c->host, $c->user, $c->password, $c->db);
        $s = $d->prepare("SELECT COUNT(*) FROM {$c->dbprefix}extensions WHERE type = \"plugin\" AND element = ? AND state = 0");
        $s->execute([$argv[1]]); exit($s->get_result()->fetch_row()[0] ? 0 : 1);' "$1"
}

if registered jatex && registered kunenatex; then
    echo "Both plugins are already registered"
else
    php cli/joomla.php extension:discover
    php cli/joomla.php extension:discover:install
    php -r 'require "configuration.php"; $c = new JConfig;
        $d = new mysqli($c->host, $c->user, $c->password, $c->db);
        $d->query("UPDATE {$c->dbprefix}extensions SET enabled = 1 WHERE type = \"plugin\" AND folder = \"content\" AND element = \"jatex\"");'
fi
