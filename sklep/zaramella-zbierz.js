// zaramella-zbierz.js - uruchamiany w konsoli Firefoksa na stronie listy dzialu zaramellab2b.com (zalogowana uzytkowniczka).
// Zbiera dane produktow z listy (tylko kody z zaramella-brak-kody.txt), otwiera ich strony w tle (jedna po drugiej),
// wyciaga: nazwe, material, czas dostawy, opis, dane techniczne, zdjecia, kategorie. Na koniec pobiera plik JSON.
(async () => {
  const box = document.createElement('div');
  box.style.cssText = 'white-space:normal;position:fixed;top:10px;left:10px;z-index:999999;background:#c00;color:#fff;font:bold 22px Arial;padding:16px 22px;border-radius:8px;box-shadow:0 4px 20px #0008;max-width:700px';
  box.id = 'claude_box'; document.body.appendChild(box);
  const pokaz = t => { box.textContent = 'CLAUDE: ' + t; console.log(t); };
  window.onerror = (m) => pokaz('BLAD: ' + m);
  try {
  pokaz('Start - pobieram liste kodow...');
  const BAZA = 'https://raw.githubusercontent.com/grabek99-cmd/patery-blog/c1268c3/sklep/zaramella-brak-kody.txt';
  const chciane = new Set((await (await fetch(BAZA)).text()).split('\n').map(s => s.trim()).filter(Boolean));
  const wszystkieKody = new Set((await (await fetch(BAZA.replace('zaramella-brak-kody', 'zaramella-wszystkie-kody'))).text()).split('\n').map(x => x.trim()).filter(Boolean));
  const lista = new Map(); let wszystkie = 0;
  const zbierzZ = (root) => { let nowe = 0;
    const doc = root.ownerDocument || root; const w = doc.createTreeWalker(root.body || root, NodeFilter.SHOW_TEXT); let node;
    while ((node = w.nextNode())) {
      const t = (node.nodeValue || '').replace(/[\[\]\s]/g, '');
      if (!t || t.length > 30 || !wszystkieKody.has(t)) continue;
      const kod = t; if (lista.has(kod) || zbierzZ.widziane.has(kod)) continue;
      const el = node.parentElement; if (!el || el.closest('#claude_box')) continue;
      let a = el.closest('a[href]');
      if (!a || /quickview/.test(a.getAttribute('href'))) { a = null; let p = el.parentElement; for (let i = 0; i < 8 && p && !a; i++, p = p.parentElement) a = [...p.querySelectorAll('a[href]')].find(x => !/quickview|javascript:|^#/.test(x.getAttribute('href'))); }
      if (!a) continue; zbierzZ.widziane.add(kod); wszystkie++; nowe++;
      if (chciane.has(kod)) lista.set(kod, new URL(a.getAttribute('href'), location.origin).href);
    } return nowe; };
  zbierzZ.widziane = new Set();
  if (typeof window.__build_filters__ === 'function' && window.jQuery) {
    for (let pg = 1; pg <= 200; pg++) {
      const data = window.__build_filters__(pg, { column: 'search_weight', direction: 'desc', results_per_page: 100 });
      let odp = await new Promise(res => window.jQuery.ajax({ type: 'post', url: location.origin + '/products/filter', data: data, success: r => res(r), error: (x) => res('') }));
      const html = typeof odp === 'string' ? odp : ((odp && odp.products) || []).join('');
      const nowe = zbierzZ(new DOMParser().parseFromString(html, 'text/html'));
      pokaz('Czytam liste, strona ' + pg + ': produktow ' + wszystkie + ', brakujacych ' + lista.size);
      if (!nowe) break;
    }
  }
  if (!wszystkie) zbierzZ(document);
  pokaz('Produktow na stronie: ' + wszystkie + ', brakujacych w sklepie: ' + lista.size);
  const dzial = (document.querySelector('.breadcrumbs li:last-child') || {}).textContent || location.pathname;
  
  if (!lista.size) { const pl = document.querySelector('#js-category-view .products_placeholder'); pokaz('Nic do zebrania (produktow na stronie: ' + wszystkie + '). Kodow znanych: ' + wszystkieKody.size + ', brakujacych: ' + chciane.size + '. Tekst listy: ' + (pl ? pl.innerText.replace(/\s+/g, ' ').slice(0, 200) : 'brak')); return; }
  const wynik = []; let n = 0, bledy = 0;
  const tekst = el => el ? el.textContent.replace(/\s+/g, ' ').trim() : '';
  const czekaj = ms => new Promise(r => setTimeout(r, ms));
  for (const [kod, url] of lista) {
    n++;
    try {
      const html = await (await fetch(url, { credentials: 'include' })).text();
      const d = new DOMParser().parseFromString(html, 'text/html');
      const opisP = [...d.querySelectorAll('#description p')].map(p => p.innerHTML.replace(/<br\s*\/?>/gi, '\n').replace(/<[^>]+>/g, '').trim()).filter(Boolean);
      const atr = {}; d.querySelectorAll('#attributes .col-md-4').forEach(c => { const b = c.querySelector('b'); if (b) atr[tekst(b)] = c.textContent.replace(tekst(b), '').replace(/\s+/g, ' ').trim(); });
      const zdj = [...new Set([...d.querySelectorAll('#previewsGallery a[data-type="image"]')].map(a => a.getAttribute('data-zoom-image') || a.getAttribute('data-image')))];
      if (!zdj.length) { const g = d.querySelector('.main-image img'); if (g) zdj.push(g.getAttribute('data-zoom-image') || g.src); }
      wynik.push({
        kod, url, nazwa: tekst(d.querySelector('h1.product-name')), sku: tekst(d.querySelector('.product-sku span')),
        material: [...d.querySelectorAll('.product-labels .product-label')].map(tekst), dostawa: tekst(d.querySelector('.product-availability span')),
        krotki: tekst(d.querySelector('.product-description')), opis: opisP, atrybuty: atr, zdjecia: zdj,
        kategorie: [...d.querySelectorAll('.breadcrumbs a')].map(tekst).filter(Boolean)
      });
    } catch (e) { bledy++; wynik.push({ kod, url, blad: String(e) }); }
    pokaz('Zbieram: ' + n + ' z ' + lista.size + (bledy ? ' (bledy: ' + bledy + ')' : '') + ' - nie zamykaj tej karty'); document.title = n + '/' + lista.size;
    await czekaj(400);
  }
  const nazwa = 'zaramella-' + location.pathname.replace(/[^a-z0-9]+/gi, '') + '.json';
  window.claudeWynik = wynik;
  const json = JSON.stringify(wynik);
  pokaz('GOTOWE! Zebrano ' + wynik.length + ' produktow. Kliknij przycisk ponizej:'); box.style.background = '#080';
  const btn = document.createElement('button'); btn.textContent = 'KOPIUJ DANE (potem wklej w rozmowie z Claude: Ctrl+V)';
  btn.style.cssText = 'display:block;margin-top:12px;font:bold 20px Arial;padding:12px 18px;cursor:pointer;background:#fff;color:#080;border:0;border-radius:6px';
  btn.onclick = async () => { try { await navigator.clipboard.writeText(json); btn.textContent = 'SKOPIOWANO ' + Math.round(json.length / 1024) + ' KB - teraz Ctrl+V w rozmowie z Claude'; } catch (e) { btn.textContent = 'Nie udalo sie skopiowac: ' + e; } };
  const btn2 = document.createElement('button'); btn2.textContent = 'albo: ZAPISZ PLIK ' + nazwa;
  btn2.style.cssText = btn.style.cssText;
  btn2.onclick = () => { const a = document.createElement('a'); a.href = URL.createObjectURL(new Blob([json], { type: 'application/json' })); a.download = nazwa; document.body.appendChild(a); a.click(); btn2.textContent = 'Zapisano ' + nazwa + ' w Pobranych'; };
  box.appendChild(btn); box.appendChild(btn2);
  } catch (e) { pokaz('BLAD: ' + e); }
})();
