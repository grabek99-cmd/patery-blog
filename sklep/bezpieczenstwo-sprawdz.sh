#!/bin/bash
# bezpieczenstwo-sprawdz.sh - TYLKO ODCZYT. Uruchamiac z public_html sklepu:  bash ../private_html/bezpieczenstwo-sprawdz.sh
# 1) wersja Magento i lista zastosowanych poprawek (hotfix VULN-39341 = CVE-2026-75650, pazdziernik = CVE-2026-103849)
# 2) szybkie sprawdzenie sladow wlamania wg Sansec (StyleSmuggler). Niczego nie zmienia.
echo "=== Sklep: $(basename "$(dirname "$PWD")") ==="
echo "--- 1. Wersja Magento ---"
php -r '$l=json_decode(file_get_contents("composer.lock"),true); foreach($l["packages"] as $p){ if(in_array($p["name"],["magento/product-community-edition","magento/magento2-base","magento/framework"])) echo $p["name"]," ",$p["version"],"\n"; }' 2>/dev/null
echo "--- 2. Poprawki ---"
if [ -x vendor/bin/magento-patches ]; then php vendor/bin/magento-patches -n status 2>/dev/null | grep -iE "39341|2026|Applied" | head -20; else echo "Narzedzie magento-patches: brak"; fi
ls -1 m2-hotfixes 2>/dev/null | sed 's/^/m2-hotfixes: /'
php -r '$c=json_decode(file_get_contents("composer.json"),true); $p=$c["extra"]["patches"]??[]; if(!$p) echo "composer.json: brak sekcji extra.patches\n"; foreach($p as $pk=>$l) foreach($l as $opis=>$plik) echo "composer patch: $pk | $opis\n";' 2>/dev/null
grep -rl "VULN-39341\|75650\|103849" composer.json m2-hotfixes patches 2>/dev/null | sed 's/^/wzmianka w: /'
echo "--- 3. Slady wlamania (powinno byc PUSTO) ---"
echo "[crontab gvfsd]"; crontab -l 2>/dev/null | grep -i gvfsd
echo "[pliki]"; ls -la ~/.local/share/.gvfsd/ ~/.cache/fontconfig/fc-cache /tmp/.kw_* /tmp/.cache_* /tmp/.gvfsd-* /tmp/.fc-*/fc-cache /tmp/fc-cache /tmp/.chrony-*/chronyd 2>/dev/null
echo "[procesy]"; ps -eo pid,user,comm,args 2>/dev/null | grep -iE 'kworker/u|fc-cache|chronyd' | grep -v grep
echo "[raporty x_trace_]"; grep -ril 'x_trace_' var/report/ 2>/dev/null | head -5
echo "[pliki PHP w pub/media]"; find -L pub/media -type f -name '*.php' 2>/dev/null | head -20
echo "[pliki PHP zmienione w ostatnich 100 dniach w pub/]"; find pub -maxdepth 2 -type f -name '*.php' -mtime -100 2>/dev/null | head -20
echo "=== Koniec (nic nie zmieniono) ==="
