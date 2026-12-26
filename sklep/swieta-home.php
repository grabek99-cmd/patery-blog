<?php
// swieta-home.php - swiateczny baner na gorze strony glownej (strona CMS ustawiona jako home dla sklepu PL).
// Baner wstawiany miedzy znaczniki <!-- swieta-start --> ... <!-- swieta-end -->, reszta strony bez zmian.
// Uruchamiane w public_html sklepu:
//   php ../private_html/swieta-home.php patery          -> podglad (NIC NIE ZMIENIA): ktora strona, jej poczatek, baner
//   php ../private_html/swieta-home.php patery tak      -> wstawia baner (kopia strony w private_html) + odswieza strone glowna w Varnishu
//   php ../private_html/swieta-home.php cofnij          -> usuwa baner (zostawia reszte strony)
$sklep = $argv[1] ?? ''; $tryb = $argv[2] ?? ($sklep === 'cofnij' ? 'cofnij' : '');
$BANERY = [
 'patery' => ['naglowek' => 'Srebrny prezent na Boże Narodzenie 2026',
              'tekst' => 'Ramki, kieliszki, świeczniki i sztućce ze srebra 925 – prezenty, które zostają na pokolenia. Grawer lub tabliczka z dedykacją na życzenie.',
              'przycisk' => 'Zobacz pomysły na prezent', 'link' => '/blog/prezent-na-boze-narodzenie-2026/'],
 'superpromocja' => ['naglowek' => 'Złoty prezent na Boże Narodzenie 2026',
              'tekst' => 'Złota biżuteria na prezent – przy zamówieniu dodaj grawerowaną tabliczkę z własną dedykacją.',
              'przycisk' => '', 'link' => ''],
 // karnawal: ten sam blok (znaczniki swieta-start/end), wiec "cofnij" tez go usuwa
 'patery-karnawal' => ['naglowek' => 'Srebro na sylwestrowy i karnawałowy stół',
              'nad' => 'Sylwester i karnawał 2027', 'ikony' => '&#127881;&#10024;&#127917;',
              'tekst' => 'Kieliszki na toast, patery na pączki, tace i cukiernice ze srebra 925 – na noc 31 grudnia, bale, ostatki i tłusty czwartek.',
              'przyciski' => [['Stół sylwestrowy', '/blog/stol-sylwestrowy/'], ['Przyjęcie karnawałowe', '/blog/przyjecie-karnawalowe/']],
              'tlo' => 'linear-gradient(135deg,#f7f8fa 0%,#dfe3e8 45%,#c3c9d2 100%)', 'cien' => 'rgba(40,48,66,.25)', 'konfetti' => true,
              'ramka' => '#9aa3b0', 'kolor' => '#1c2540', 'kolor_nad' => '#5b6477', 'przycisk_tlo' => '#1c2540', 'przycisk_kolor' => '#f1f3f6'],
];
$e = include getcwd() . '/app/etc/env.php'; $d = $e['db']['connection']['default']; $x = $e['db']['table_prefix'] ?? '';
$p = new PDO('mysql:host=' . $d['host'] . ';dbname=' . $d['dbname'] . ';charset=utf8mb4', $d['username'], $d['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$priv = dirname(getcwd()) . '/private_html';
// strona glowna sklepu PL (store 1): konfiguracja store -> website -> default
$cfg = function ($path) use ($p, $x) {
    $q = $p->prepare("SELECT value FROM {$x}core_config_data WHERE path=? AND ((scope='stores' AND scope_id=1) OR (scope='websites' AND scope_id=(SELECT website_id FROM {$x}store WHERE store_id=1)) OR (scope='default' AND scope_id=0))
                      ORDER BY FIELD(scope,'stores','websites','default') LIMIT 1"); $q->execute([$path]); return $q->fetchColumn();
};
$home = (string)($cfg('web/default/cms_home_page') ?: 'home');
[$ident, $hid] = array_pad(explode('|', $home, 2), 2, null);
$col = $p->query("SHOW COLUMNS FROM {$x}cms_page LIKE 'row_id'")->fetch() ? 'row_id' : 'page_id';
if ($hid) { $s = $p->prepare("SELECT page_id, $col AS rid, identifier, title, content FROM {$x}cms_page WHERE page_id=?"); $s->execute([$hid]); }
else { $s = $p->prepare("SELECT c.page_id, c.$col AS rid, c.identifier, c.title, c.content FROM {$x}cms_page c LEFT JOIN {$x}cms_page_store ps ON ps.$col=c.$col WHERE c.identifier=? AND c.is_active=1 ORDER BY FIELD(ps.store_id,1,0) DESC LIMIT 1"); $s->execute([$ident]); }
$pg = $s->fetch(PDO::FETCH_ASSOC); if (!$pg) exit("Nie znaleziono strony glownej ($home)\n");
$re = '~(<!-- swieta-start -->|&lt;!-- swieta-start --&gt;).*?(<!-- swieta-end -->|&lt;!-- swieta-end --&gt;)\s*~s';
echo "Strona glowna: ID {$pg['page_id']} | {$pg['identifier']} | {$pg['title']} | dlugosc tresci: " . strlen($pg['content']) . "\n";
echo "Ma juz baner: " . (preg_match($re, $pg['content']) ? 'TAK' : 'nie') . "\n";

$zapisz = function ($nowa, $opis) use ($p, $x, $pg, $priv, $col) {
    $f = "$priv/swieta-home-kopia-" . date('Ymd-His') . '.html'; file_put_contents($f, $pg['content']);
    $p->prepare("UPDATE {$x}cms_page SET content=?, update_time=NOW() WHERE $col=?")->execute([$nowa, $pg['rid']]);
    echo "$opis. Kopia poprzedniej tresci: $f\n";
    try {
        require_once getcwd() . '/app/bootstrap.php';
        $om = \Magento\Framework\App\Bootstrap::create(BP, $_SERVER)->getObjectManager();
        $tag = ['cms_p_' . (int)$pg['page_id']]; $om->get(\Magento\Framework\App\CacheInterface::class)->clean($tag);
        $ok = $om->get(\Magento\CacheInvalidate\Model\PurgeCache::class)->sendPurgeRequest($tag);
        echo "Odswiezenie strony glownej w Varnishu: " . ($ok ? 'OK' : 'nie wyslano (strona odswiezy sie w nocy)') . "\n";
    } catch (\Throwable $t) { echo "Odswiezenie: nie udalo sie (" . $t->getMessage() . ") - strona odswiezy sie w nocy\n"; }
};
if ($tryb === 'cofnij') {
    if (!preg_match($re, $pg['content'])) exit("Brak banera - nic do usuniecia\n");
    $zapisz(preg_replace($re, '', $pg['content']), 'Usunieto baner swiateczny'); exit;
}
if (!isset($BANERY[$sklep])) exit("Podaj: patery, superpromocja albo patery-karnawal\n");
$b = $BANERY[$sklep];
$h = fn($t) => htmlspecialchars($t, ENT_QUOTES, 'UTF-8');
$platki = ''; foreach ([[4, 12, 22], [12, 62, 16], [22, 28, 13], [30, 80, 20], [48, 8, 15], [58, 70, 12], [70, 20, 18], [80, 52, 14], [90, 85, 17], [95, 35, 12], [40, 45, 11], [65, 90, 13]] as [$l, $t, $r])
    $platki .= "<span aria-hidden=\"true\" style=\"position:absolute;left:$l%;top:$t%;font-size:{$r}px;color:rgba(255,255,255,.35);line-height:1;\">&#10052;</span>";
if (!empty($b['konfetti'])) { $platki = ''; $kol = ['#d4ad54', '#8a93a3', '#1c2540', '#ffffff']; $i = 0;
    foreach ([[4, 14], [9, 70], [15, 35], [22, 85], [28, 10], [35, 60], [44, 88], [52, 18], [60, 75], [67, 30], [74, 90], [81, 12], [87, 55], [93, 80], [97, 25]] as [$l, $t]) {
        $c = $kol[$i++ % 4]; $w = 6 + ($i % 3) * 2; $rot = ($i * 37) % 180;
        $platki .= "<span aria-hidden=\"true\" style=\"position:absolute;left:$l%;top:$t%;width:{$w}px;height:" . ($i % 2 ? $w : 4) . "px;background:$c;opacity:.55;border-radius:" . ($i % 2 ? '50%' : '1px') . ";transform:rotate({$rot}deg);\"></span>"; } }
$przyciski = $b['przyciski'] ?? ($b['przycisk'] ? [[$b['przycisk'], $b['link']]] : []);
$btn = implode(' ', array_map(fn($x) => "<a href=\"{$h($x[1])}\" style=\"display:inline-block;margin:14px 6px 0;padding:11px 26px;background:" . ($b['przycisk_tlo'] ?? '#e9c86a') . ";color:" . ($b['przycisk_kolor'] ?? '#5a0a10') . ";font-weight:700;text-decoration:none;border-radius:30px;letter-spacing:.3px;\">{$h($x[0])} →</a>", $przyciski));
$baner = "<!-- swieta-start -->\n<div style=\"position:relative;overflow:hidden;margin:24px 0 28px;padding:30px 18px 28px;border-radius:14px;text-align:center;background:" . ($b['tlo'] ?? 'linear-gradient(135deg,#8c111c 0%,#5a0a10 100%)') . ";border:2px solid " . ($b['ramka'] ?? '#d4ad54') . ";box-shadow:0 6px 18px " . ($b['cien'] ?? 'rgba(90,10,16,.25)') . ";\">"
 . $platki
 . "<div style=\"position:relative;font-size:26px;letter-spacing:10px;line-height:1;\" aria-hidden=\"true\">" . ($b['ikony'] ?? '&#127876;&#11088;&#127873;') . "</div>"
 . "<p style=\"position:relative;margin:10px 0 4px;color:" . ($b['kolor_nad'] ?? '#e9c86a') . ";font-style:italic;font-size:17px;\">" . $h($b['nad'] ?? 'Wesołych Świąt!') . "</p>"
 . "<p style=\"position:relative;margin:0 0 8px;color:" . ($b['kolor'] ?? '#fdf6e7') . ";font-size:clamp(22px,4vw,34px);line-height:1.2;font-weight:700;\">{$h($b['naglowek'])}</p>"
 . "<p style=\"position:relative;margin:0 auto;max-width:640px;color:" . ($b['kolor'] ?? '#fdf6e7') . ";font-size:16px;line-height:1.5;\">{$h($b['tekst'])}</p>"
 . ($btn ? "<div style=\"position:relative;\">$btn</div>" : '')
 . "</div>\n<!-- swieta-end -->\n";
$nowa = preg_replace($re, '', $pg['content']);
// Motyw z przezroczystym menu na sliderze: baner wstawiamy POD sliderem (po pierwszym zamknieciu bloku ze sliderem).
// Tresc Page Buildera (blok "html") trzyma kod jako &lt;...&gt; - wtedy baner tez zapisujemy w tej postaci.
$pb = strpos($nowa, 'data-content-type="html"') !== false && strpos($nowa, '&lt;') !== false;
$zSliderem = (bool)preg_match('~Slider[^}]*\}\}\s*(&lt;/div&gt;|</div>)~', $nowa);
if ($zSliderem) $baner = str_replace(["<!-- swieta-start -->\n", "\n<!-- swieta-end -->"], ["<!-- swieta-start -->\n<div style=\"max-width:1200px;margin:0 auto;padding:0 15px;box-sizing:border-box;\">", "</div>\n<!-- swieta-end -->"], $baner); // szerokosc jak reszta strony
$wstaw = $pb ? htmlspecialchars($baner, ENT_NOQUOTES, 'UTF-8') : $baner;
$gdzie = 'na samej gorze strony';
if (preg_match('~Slider[^}]*\}\}\s*(&lt;/div&gt;|</div>)~', $nowa, $m, PREG_OFFSET_CAPTURE)) {
    $poz = $m[1][1] + strlen($m[1][0]); $nowa = substr($nowa, 0, $poz) . "\n" . $wstaw . substr($nowa, $poz); $gdzie = 'pod sliderem';
} else $nowa = $wstaw . $nowa;
echo "Miejsce banera: $gdzie" . ($pb ? ' (Page Builder)' : '') . "\n";
echo "\nPoczatek obecnej tresci strony (500 znakow):\n" . mb_substr(preg_replace($re, '', $pg['content']), 0, 500) . "\n";
echo "\nBaner ($sklep): {$b['naglowek']} | " . ($przyciski ? 'przyciski -> ' . implode(', ', array_column($przyciski, 1)) : 'bez przycisku') . "\n";
if ($tryb !== 'tak') exit("\nPodglad - nic nie zmieniono. Wstawienie: dopisz tak\n");
$zapisz($nowa, 'Wstawiono baner swiateczny');
