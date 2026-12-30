#!/bin/bash
# audyt-pakietow.sh - TYLKO ODCZYT. Lista znanych luk w pakietach PHP sklepu (bez logowania do Magmodules).
# Uruchamiac z public_html:  bash ../private_html/audyt-pakietow.sh
[ -f composer.lock ] || { echo "STOP: uruchom w public_html."; exit 1; }
C="${COMPOSER_BIN:-composer}"; T=$(mktemp -d); trap 'rm -rf "$T"' EXIT
cp composer.lock "$T/"; echo '{"name":"audyt/audyt","require":{}}' > "$T/composer.json"
COMPOSER_CACHE_DIR="$T/cache" timeout 120 $C audit --working-dir="$T" --no-dev --locked --no-interaction --no-plugins --format=json > "$T/w.json" 2> "$T/blad.txt"
php -r '
$j=json_decode((string)file_get_contents($argv[1]),true);
if(!is_array($j)){ echo "Nie odczytano. Powod:\n",substr((string)file_get_contents($argv[2]),-1500),"\n"; exit(1); }
$w=[]; foreach(json_decode(file_get_contents("composer.lock"),true)["packages"] as $p) $w[$p["name"]]=$p["version"];
$suma=0; $raz=[];
foreach($j["advisories"]??[] as $p=>$l){ $s=[]; foreach($l as $a){ $k=$a["severity"]??"brak"; $s[$k]=($s[$k]??0)+1; $raz[$k]=($raz[$k]??0)+1; $suma++; }
  echo "$p ".($w[$p]??"?").": "; foreach($s as $k=>$n) echo "$k=$n "; echo "\n";
  foreach($l as $a) if(in_array($a["severity"]??"brak",["high","critical","brak"])) echo "    ".($a["severity"]??"brak")." ".($a["cve"]??"-")." ".substr(preg_replace("~\s+~"," ",$a["title"]??""),0,95)."\n"; }
echo "RAZEM: $suma  "; foreach($raz as $k=>$n) echo "$k=$n "; echo "\n";' "$T/w.json" "$T/blad.txt"
