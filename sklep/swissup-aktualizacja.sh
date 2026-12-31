#!/bin/bash
# swissup-aktualizacja.sh - aktualizacja modulow Swissup (superpromocja, zegarki, patery). Uruchamiac z public_html:
#   bash ../private_html/swissup-aktualizacja.sh podglad   - TYLKO ODCZYT: co sie zmieni, stan poprawek recznych
#   bash ../private_html/swissup-aktualizacja.sh tak       - aktualizacja w trybie serwisowym
#   bash ../private_html/swissup-aktualizacja.sh cofnij    - powrot do wersji sprzed ostatniego "tak"
# Patery (2.4.7): sri-hashes.json jest po wdrozeniu odchudzany do bundle/requirejs/Magento_Csp (kajecik 56.1).
TRYB=$(printf %s "${1:-podglad}" | tr -cd a-z)  # bez niewidocznych znakow z wklejania
SKLEP=$(basename "$(dirname "$PWD")")
P=../private_html
LOG=$P/swissup-aktualizacja.log
LCP=vendor/swissup/module-pagespeed/Model/Optimizer/Image/Lcp.php
SHAKE=vendor/swissup/module-css-shake/Plugin/ResultPageInjectCss.php
FA=vendor/swissup/module-font-awesome/view/base/web/font-awesome-4.7.0/css
MOTYW=pub/static/frontend/Swissup/argento-luxury
export COMPOSER_MEMORY_LIMIT=-1
case "$SKLEP" in rkhssztjcm|cjkqtcpdzw|hbdyveqsnw) ;; *) echo "STOP: nieznany sklep ($SKLEP)."; exit 1;; esac
[ -f bin/magento ] && [ -f composer.lock ] || { echo "STOP: uruchom w katalogu public_html."; exit 1; }

poprawki() { # stan recznych poprawek w vendor
  grep -q "removeAttribute(\$node, 'loading')" $LCP 2>/dev/null && echo "  Lcp.php: poprawka JEST" || echo "  Lcp.php: poprawki BRAK"
  grep -q "' rel=\"stylesheet\"'" $SHAKE 2>/dev/null && echo "  CSS Shake: poprawki BRAK" || echo "  CSS Shake: OK (brak blednego warunku)"
  grep -q "font-display:swap" $FA/font-awesome.min.css 2>/dev/null && echo "  FontAwesome: poprawka JEST" || echo "  FontAwesome: poprawki BRAK"
}
wstaw_poprawki() {
  if ! grep -q "removeAttribute(\$node, 'loading')" $LCP; then
    cp -p $LCP /tmp/Lcp.$$ && php -r '$f=$argv[1];$s=file_get_contents($f);$n=0;
      $s=preg_replace("~^([ \t]*)(\\\$document->setAttribute\(\\\$node, .fetchpriority., .high.\);)~m","\$1if (\\\$node->getAttribute(\x27loading\x27) === \x27lazy\x27) {\n\$1    \\\$document->removeAttribute(\\\$node, \x27loading\x27);\n\$1}\n\$1\$2",$s,1,$n);
      if($n===1) file_put_contents($f,$s);' $LCP
    php -l $LCP >/dev/null 2>&1 || { cp -p /tmp/Lcp.$$ $LCP; echo "  Lcp.php: poprawka nie pasuje, zostaje oryginal"; }
    rm -f /tmp/Lcp.$$
  fi
  if grep -q "' rel=\"stylesheet\"'" $SHAKE; then
    cp -p $SHAKE /tmp/Shake.$$ && sed -i "s/' rel=\"stylesheet\"'/'rel=\"stylesheet\"'/" $SHAKE
    php -l $SHAKE >/dev/null 2>&1 || { cp -p /tmp/Shake.$$ $SHAKE; echo "  CSS Shake: poprawka nie pasuje, zostaje oryginal"; }
    rm -f /tmp/Shake.$$
  fi
  grep -q "font-display:swap" $FA/font-awesome.min.css || perl -0pi -e 's/(\@font-face\s*\{\s*font-family:\s*\x27FontAwesome\x27;)/$1font-display:swap;/' $FA/font-awesome.css $FA/font-awesome.min.css
  poprawki
}
stop() {
  echo; echo "!!! STOP na kroku: $1"
  echo "!!! Sklep jest w trybie serwisowym. NIC wiecej nie wpisuj - wklej to wszystko do czatu."
  echo "!!! Powrot do poprzednich wersji:  bash $P/swissup-aktualizacja.sh cofnij"; exit 1
}
krok() { # krok "opis" polecenie...
  local o="$1"; shift; echo; echo ">>> $o ... ($(TZ=Europe/Warsaw date +%H:%M:%S))"
  "$@" > /tmp/krok.$$ 2>&1; local w=$?; { echo "=== $o"; cat /tmp/krok.$$; } >> $LOG
  tail -n $([ $w = 0 ] && echo 2 || echo 25) /tmp/krok.$$ | cut -c1-300; rm -f /tmp/krok.$$; return $w
}
json_ok() { php -r '$a=json_decode((string)@file_get_contents($argv[1]),true); if(is_array($a)&&$a){echo "OK, wpisow ".count($a)."\n";exit(0);} echo "USZKODZONY\n";exit(1);' "$1"; }
sri() { # $1 katalog odkladania, $2 czy plik byl wczesniej (tak/nie), $3 jezyki. Nigdy nie blokuje otwarcia sklepu: kasa dziala bez tego pliku.
  local F=pub/static/frontend/sri-hashes.json
  if [ "$2" = nie ]; then [ -f $F ] && mv $F "$1/sri-hashes-nowy.json"; echo "  sri-hashes.json: nie bylo go wczesniej, zostaje bez niego"; return; fi
  if [ ! -f $F ]; then # pierwsze wdrozenie po usunieciu plikow zwykle go nie tworzy
    krok "powtorka plikow sklepu (sri-hashes.json)" php bin/magento setup:static-content:deploy $3 -a frontend -t Swissup/argento-luxury -f -j 1 || stop "powtorka deploy frontend"
  fi
  [ -f $F ] || { echo "  sri-hashes.json: BRAK, kasa dziala bez niego"; return; }
  json_ok $F >/dev/null || { mv $F "$1/sri-uszkodzony.json"; echo "  sri-hashes.json: USZKODZONY, odlozony"; return; }
  [ "$SKLEP" = hbdyveqsnw ] || { echo -n "  sri-hashes.json: "; json_ok $F; return; }
  cp -p $F "$1/sri-hashes-pelny.json"
  php -r '$f=$argv[1];$a=json_decode(file_get_contents($f),true);$b=[];foreach($a as $k=>$v) if(strpos($k,"Swissup/argento-luxury/")!==false && preg_match("#/js/bundle/|requirejs|Magento_Csp#",$k)) $b[$k]=$v; echo "  sri-hashes.json odchudzony: ",count($a)," -> ",count($b),"\n"; if(count($b)<3||count($b)>300) exit(1); file_put_contents($f,json_encode($b,JSON_UNESCAPED_SLASHES));' $F \
    || { mv $F "$1/sri-odlozony.json"; echo "  sri-hashes.json: nietypowa liczba wpisow, odlozony"; }
}
wdroz() { # wspolne dla tak/cofnij; $1 = znacznik daty
  local JEZ; JEZ=$(cat $P/swissup-kopia-$1/jezyki)
  rm -rf generated/code/* generated/metadata/* 2>/dev/null
  krok "setup:upgrade" php bin/magento setup:upgrade --keep-generated --no-interaction || stop "setup:upgrade"
  local i ok=0; for i in 1 2 3; do krok "setup:di:compile (proba $i, ok. 3 minuty)" php bin/magento setup:di:compile && { ok=1; break; }; sleep 5; done
  [ $ok = 1 ] || stop "setup:di:compile"
  # stare pliki statyczne odkladamy, bo deploy nie nadpisuje istniejacych
  local S=$P/static-stare-$(date +%m%d-%H%M%S); mkdir -p $S
  mv pub/static/frontend $S/frontend && mv pub/static/adminhtml $S/adminhtml || stop "odlozenie starych plikow statycznych"
  rm -rf var/view_preprocessed/pub/static/frontend var/view_preprocessed/pub/static/adminhtml
  krok "pliki sklepu ($JEZ)" php bin/magento setup:static-content:deploy $JEZ -a frontend -t Swissup/argento-luxury -f -j 1 || stop "deploy frontend"
  krok "pliki panelu" php bin/magento setup:static-content:deploy pl_PL en_US -a adminhtml -f -j 1 || stop "deploy adminhtml"
  local J; for J in $JEZ; do [ -d $MOTYW/$J ] || stop "brak plikow motywu $J"; done
  sri "$S" "$(cat $P/swissup-kopia-$1/sri)" "$JEZ"
  krok "Checkout Doctor wylaczony" php bin/magento config:set checkout_doctor/general/enabled 0
  krok "koniec trybu serwisowego" php bin/magento maintenance:disable || stop "maintenance:disable"
  krok "cache:clean" php bin/magento cache:clean || echo "  UWAGA: cache:clean zglosil blad"
}
podsumowanie() {
  echo; echo "=== PODSUMOWANIE ($SKLEP) ==="
  composer show "swissup/*" 2>/dev/null | grep -E "module-(ajaxlayerednavigation|ajaxpro|pagespeed|cache-warmer|css-shake|core|firecheckout) " | awk '{print "  "$1" "$2}'
  poprawki
  echo -n "  baza: "; php bin/magento setup:db:status 2>&1 | tail -1
  echo -n "  poprawki Adobe: "; php vendor/bin/patch-status 2>/dev/null | php -r '$j=json_decode(stream_get_contents(STDIN),true); if(!$j){echo "nie odczytano\n";exit;} echo "brakuje ",count((array)($j["missing_patches"]??[])),", "; $t=json_encode($j); foreach(["CVE-2026-75650","CVE-2026-103849"] as $c) echo $c," ",(preg_match("~$c.{0,200}?(PROTECTED|VULNERABLE|NOT_APPLICABLE)~",$t,$m)?$m[1]:"?")," "; echo "\n";'
  local U; U=$(php bin/magento config:show web/secure/base_url 2>/dev/null)
  local h=${U#https://}; h=${h%%/*}
  local EN=""; [ "$SKLEP" = hbdyveqsnw ] && EN="en/"
  for a in "" "checkout/cart/" "customer/account/login/" $EN; do echo "  $(curl -s -o /dev/null -m 60 --resolve "$h:443:127.0.0.1" -w '%{http_code}' "https://$h/$a?t=$RANDOM")  /$a"; done
}

case "$TRYB" in
podglad)
  echo "=== PODGLAD ($SKLEP) - nic nie zmieniam ==="
  echo "Poprawki reczne teraz:"; poprawki
  echo "Jezyki motywu: $(ls -1 $MOTYW 2>/dev/null | grep -E '^[a-z]{2}_[A-Z]{2}$' | tr '\n' ' ')"
  echo "sri-hashes.json: $([ -f pub/static/frontend/sri-hashes.json ] && json_ok pub/static/frontend/sri-hashes.json || echo nie ma)"
  echo "Inne pliki Swissup zmienione po instalacji (poza 4 znanymi):"
  for c in vendor/swissup/*/composer.json; do find "$(dirname "$c")" -type f -newer "$c" 2>/dev/null; done | grep -vE "Image/Lcp.php|ResultPageInjectCss.php|css/font-awesome(.min)?.css" | head -15 | sed 's/^/  /'
  echo "Magento: $(php bin/magento --version 2>/dev/null)   Mageplaza_Smtp: $(php bin/magento module:status Mageplaza_Smtp 2>/dev/null | tail -1)"
  echo "Wolne miejsce: $(df -h . | tail -1 | awk '{print $4}')   Obciazenie: $(cut -d' ' -f1-3 /proc/loadavg)"
  echo; echo "Co zmieni composer:"; composer update "swissup/*" --dry-run
  echo "=== KONIEC PODGLADU (nic nie zmieniono) ===" ;;
tak)
  G=$(TZ=Europe/Warsaw date +%H%M); G=$((10#$G))
  if [ $G -ge 2145 ] || [ $G -lt 700 ] || { [ $G -lt 1800 ] && [ "$TERAZ" != 1 ]; }; then echo "STOP: uruchamiac miedzy 18:00 a 21:45 (w dzien tylko swiadomie: TERAZ=1 przed bash)."; exit 1; fi
  if [ -f var/.maintenance.flag ]; then echo "STOP: sklep juz jest w trybie serwisowym (przerwana aktualizacja?). Wklej to do czatu."; exit 1; fi
  D=$(date +%m%d-%H%M); K=$P/swissup-kopia-$D; mkdir -p $K || exit 1
  JEZ=$(ls -1 $MOTYW 2>/dev/null | grep -E '^[a-z]{2}_[A-Z]{2}$' | tr '\n' ' '); [ -n "$JEZ" ] || JEZ=pl_PL
  echo "$JEZ" > $K/jezyki; [ -f pub/static/frontend/sri-hashes.json ] && echo tak > $K/sri || echo nie > $K/sri
  cp -p composer.json composer.lock app/etc/config.php $LCP $SHAKE $FA/font-awesome.css $FA/font-awesome.min.css $K/ || { echo "STOP: kopia sie nie udala, nic nie zmieniono."; exit 1; }
  echo "$D" > $P/swissup-ostatnia
  echo "Kopia: $K"
  krok "tryb serwisowy" php bin/magento maintenance:enable || stop "maintenance:enable"
  echo; echo ">>> composer update (przy pytaniu o Magmodules: login i haslo, na koncu n)"
  composer update "swissup/*" || stop "composer update"
  echo; echo ">>> poprawki reczne"; wstaw_poprawki
  wdroz $D; podsumowanie
  echo; echo "=== GOTOWE. Wklej podsumowanie do czatu i zrob test kasy. ===" ;;
cofnij)
  D=$(cat $P/swissup-ostatnia 2>/dev/null); K=$P/swissup-kopia-$D
  [ -n "$D" ] && [ -f $K/composer.lock ] || { echo "STOP: nie ma kopii do przywrocenia."; exit 1; }
  echo "Przywracam wersje z $K"
  krok "tryb serwisowy" php bin/magento maintenance:enable
  cp -p $K/composer.json $K/composer.lock . && cp -p $K/config.php app/etc/config.php || stop "przywrocenie plikow"
  composer install || stop "composer install"
  cp -p $K/Lcp.php $LCP; cp -p $K/ResultPageInjectCss.php $SHAKE; cp -p $K/font-awesome.css $K/font-awesome.min.css $FA/
  wdroz $D; podsumowanie
  echo; echo "=== COFNIETE ===" ;;
*) echo "Uzycie: podglad | tak | cofnij"; exit 1 ;;
esac
