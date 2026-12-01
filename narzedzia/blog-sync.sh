#!/bin/bash
# blog-sync.sh [KATALOG] [JEZYK] - pobiera nowe wpisy z GitHub (grabek99-cmd/patery-blog) i tworzy z nich SZKICE.
# Uruchamiany co godzine z crona aplikacji blogpatery (panel Cloudways).
# katalog domowy aplikacji = katalog nad private_html, w ktorym lezy ten skrypt
B=$(cd "$(dirname "$(readlink -f "$0")")/.." && pwd)
[ -d "$B/public_html" ] || { echo "BLAD: nie znaleziono public_html obok $B" >&2; exit 1; }
R=$B/private_html/patery-blog
L=$B/private_html/blog-sync.log
WP=$(command -v wp || echo /usr/local/bin/wp)
GIT=$(command -v git || echo /usr/bin/git)
cd "$B/public_html" || exit 1
if [ ! -d "$R/.git" ]; then
  "$GIT" clone -q --depth 1 https://github.com/grabek99-cmd/patery-blog.git "$R" || { echo "$(date '+%F %T') BLAD git clone" >> "$L"; exit 1; }
else
  "$GIT" -C "$R" fetch -q --depth 1 origin main && "$GIT" -C "$R" reset -q --hard origin/main || { echo "$(date '+%F %T') BLAD git fetch" >> "$L"; exit 1; }
fi
K=${1:-wpisy}; J=${2:-pl}
S=$B/private_html/blog-sync.state; [ "$K" != wpisy ] && S=$B/private_html/blog-sync-$K.state
"$WP" eval-file "$B/private_html/blog-sync.php" "$R" "$L" "$S" "$K" "$J"
