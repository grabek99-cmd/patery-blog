# patery-blog

Wpisy poradnikowe dla bloga https://www.patery.com.pl/blog/ (WordPress + FishPig).

## Jak to działa

1. Każdy wpis to katalog `wpisy/<slug>/` z dwoma plikami:
   - `post.json` – tytuł, zajawka, kategoria, tagi, Yoast, zdjęcia (nazwa pliku, alt, podpis oraz `produkt` – link do produktu, który jest też w treści; zdjęcie bierze się z og:image tej strony – albo `src` – ścieżka z katalogu produktów Magento),
   - `tresc.html` – treść wpisu; `{{IMG2}}`, `{{IMG3}}`, `{{IMG4}}` to miejsca na zdjęcia.
2. Na serwerze bloga cron co godzinę uruchamia `blog-sync.sh` (kopia z `narzedzia/`, zainstalowana w `private_html`).
3. Skrypt pobiera repozytorium i dla każdego nowego slugu:
   - sprawdza, czy wszystkie linki zwracają 200 (jeśli nie – przerywa i zapisuje w logu),
   - przerywa, jeśli którykolwiek produkt jest niedostępny (OutOfStock = 0 szt. w źródle „polski”),
   - tworzy **szkic** (nigdy nie publikuje, nie zmienia istniejących wpisów),
   - importuje zdjęcia z alt i podpisami, ustawia Yoast, kategorię i tagi.
4. Właściciel sprawdza szkic w WordPressie i publikuje ręcznie.

Log: `private_html/blog-sync.log`, stan: `private_html/blog-sync.state`.

Zmiany w `narzedzia/` NIE działają na serwerze automatycznie – trzeba je ręcznie skopiować do `private_html`.

## Zasady treści (ustalone z właścicielem)

- Produkty: linkujemy i opisujemy **tylko produkty z ilością ≥ 1 w źródle „polski”** (Sklep Polski). Żadnych zamienników.
- Fraza kluczowa w 30–75% nagłówków H2/H3 (dokładna forma, jak w Yoast).
- 1–2 linki zewnętrzne na wpis, **rotacyjnie** z listy, tam gdzie coś wyjaśniają (target="_blank" rel="noopener"):
  - gum.gov.pl (urzędy probiercze, próby, cechy),
  - isap.sejm.gov.pl (Prawo probiercze),
  - pl.wikipedia.org / en.wikipedia.org,
  - encyklopedia.pwn.pl,
  - wilanow-palac.pl, mnw.art.pl, zamek-krolewski.pl (historia, sreber, stół),
  - oficjalna strona producenta sprzedawanych wyrobów (np. Zaramella Argenti).
- Nigdy: sklepy konkurencji, Allegro, porównywarki, fora, katalogi linków, farmy treści, prywatne blogi.
- Więcej fraz pokrewnych i synonimów frazy kluczowej (odmiany, np. „wzorze Inglese”, „sztućce Inglese”, „srebro Inglese”, „włoskie srebrne sztućce”).
- Wymieniać producenta **Zaramella Argenti** (włoska manufaktura srebra) przy jego wyrobach – kilka razy w treści, w tym w nagłówku lub opisie, gdy pasuje (polecenie właściciela, od 1.12.2026).
- Adres (slug) musi zawierać frazę kluczową w tej samej formie co w Yoast (Yoast nie rozpoznaje odmiany).
- Bez <h1> w treści – tytuł wpisu jest już H1. Każdy <img> z opisem ALT.
- Przed zmianą istniejącego wpisu skryptem: wpis musi być zamknięty w edytorze (inaczej edytor nadpisze zmiany).

## Lista kontrolna Yoast (przed każdym wpisem i poprawką)

Fraza kluczowa w **identycznej formie** (bez odmiany) musi być w:
1. adresie (slug),
2. pierwszym akapicie (najlepiej pierwszym zdaniu),
3. tytule SEO (Yoast title),
4. opisie meta (≤ 155 znaków),
5. 30–75% nagłówków H2/H3,
6. treści kilka razy + frazy pokrewne/synonimy,
7. ALT co najmniej jednego zdjęcia.
Do tego: ≥ 1 link wychodzący (z listy źródeł), linki wewnętrzne, brak <h1> w treści.
Zmiana frazy kluczowej = sprawdzić i poprawić WSZYSTKIE powyższe miejsca naraz.
- Filmy z kanału YouTube @paterycompl: wstawiać narzędziem `narzedzia/film.php` jako miniaturę z linkiem (FishPig usuwa <iframe>). Gdy pasuje temat – 1 film na wpis.
- WAŻNE: sklep (FishPig) wyświetla gotową treść z pola `_post_content_rendered`. Po zmianie zapisanej bezpośrednio w bazie trzeba ją odświeżyć (`narzedzia/odswiez.php`; film.php, h1-na-h2.php i alt-obrazkow.php robią to już same).
- KAŻDY nowy wpis: dobrać pasujący film z `filmy-youtube.csv` (kanał @paterycompl) i dodać w post.json `"film": {"video": "ID", "tytul": "..."}` (miniatura z linkiem w miejscu `{{FILM}}` w tresc.html albo przed drugim H2). Po publikacji podać właścicielowi link do wpisu do dopisania w 1. linii opisu filmu na YouTube.

## Blog angielski (https://www.patery.com.pl/en/blog/)

- Osobny WordPress (Cloudways: blog-en, baza ppnnyyuthq), podłączony do widoku sklepu „en” modułem `Patery_FishPigStoreDb` (`sklep/modul`).
- Wpisy w `wpisy-en/<slug>/` (post.json + tresc.html). Cron na serwerze blog-en: `blog-sync.sh wpisy-en en` – tworzy SZKICE.
- post.json EN: `"kategoria"` (nazwa, np. "Guides"), `"featured": {"url": ...}` (zdjęcie z adresu), `"pl_url"` (polski odpowiednik – do hreflang).
- Linki do produktów i kategorii: tylko adresy `/en/...` z `sklep/mapa-en.json`; tylko produkty z ilością ≥ 1 w źródle „polski”. Produktów z 0 szt. nie linkujemy i nie opisujemy (bez zamienników).
- Linki do innych wpisów: `/en/blog/<slug-en>/` – jeśli wpis EN jeszcze nie istnieje, sync tylko ostrzega.
- Zdjęcia w treści: można zostawić adresy z wp.patery.com.pl (ALT i podpisy po angielsku).
- Film z kanału @paterycompl: podpis „Watch the video (in Polish): …”.
- Plan: ~45 poradników tłumaczonych/adaptowanych + 1 przewodnik na wzór ramki i 1 na wzór sztućców (zamiast wpisów „rozmiar po rozmiarze”). Ta sama lista kontrolna Yoast (fraza angielska).
