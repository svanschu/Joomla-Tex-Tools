#!/usr/bin/env bash
# Apply (or remove) the dev test data on the TeX Tools dev sites, from the host via the DB ports.
#
# Usage: dev/fixture.sh [-c] [5|6 ...]
#   no version   both sites (J5, J6)
#   -c           only remove the test data (cleanup.sql)
# Without -c it runs cleanup.sql first, so it can be repeated.
set -euo pipefail

HERE="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
CLEAN_ONLY=0
while getopts c opt; do
    case $opt in
        c) CLEAN_ONLY=1 ;;
        *) exit 2 ;;
    esac
done
shift $((OPTIND - 1))
[[ $# -gt 0 ]] || set -- 5 6

for v in "$@"; do
    case $v in
        5) port=43411 ;;
        6) port=43421 ;;
        *) echo "Unknown Joomla version $v" >&2; exit 2 ;;
    esac
    db=(mariadb -h127.0.0.1 -P"$port" -ujdev -pjdevpw --default-character-set=utf8mb4 jdevdb)
    "${db[@]}" < "$HERE/cleanup.sql"
    if [[ $CLEAN_ONLY == 1 ]]; then
        echo "J$v: test data removed"
        continue
    fi
    "${db[@]}" < "$HERE/fixture.sql"
    echo "J$v: test data applied"
    echo "  http://localhost:${port%1}0/index.php?option=com_content&view=article&id=9000"
    echo "  http://localhost:${port%1}0/index.php?option=com_kunena&view=topic&catid=9001&id=9000"
done
