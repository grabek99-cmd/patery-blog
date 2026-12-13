// zaramella-zbierz.js - uruchamiany w konsoli Firefoksa na stronie listy dzialu zaramellab2b.com (zalogowana uzytkowniczka).
// Zbiera dane produktow z listy (tylko kody z zaramella-brak-kody.txt), otwiera ich strony w tle (jedna po drugiej),
// wyciaga: nazwe, material, czas dostawy, opis, dane techniczne, zdjecia, kategorie. Na koniec pobiera plik JSON.
(async () => {
  const BAZA = 'https://raw.githubusercontent.com/grabek99-cmd/patery-blog/fbffb70/sklep/zaramella-brak-kody.txt';
  const chciane = new Set((await (await fetch(BAZA)).text()).split('\n').map(s => s.trim()).filter(Boolean));
  const lista = new Map();
  document.querySelectorAll('a[href]').forEach(a => {
    const m = a.textContent.trim().match(/^\[(.+)\]$/);
    if (m && chciane.has(m[1].trim()) && !lista.has(m[1].trim())) lista.set(m[1].trim(), a.href);
  });
  const dzial = (document.querySelector('.breadcrumbs li:last-child') || {}).textContent || location.pathname;
  console.log('Na tej stronie produktow do zebrania: ' + lista.size + ' (dzial: ' + dzial.trim() + ')');
  if (!lista.size) { console.log('Nic do zebrania - czy lista produktow jest w pelni wczytana?'); return; }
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
    if (n % 20 === 0 || n === lista.size) { console.log('Zebrano ' + n + ' z ' + lista.size + (bledy ? ' (bledy: ' + bledy + ')' : '')); document.title = n + '/' + lista.size; }
    await czekaj(400);
  }
  const nazwa = 'zaramella-' + location.pathname.replace(/[^a-z0-9]+/gi, '') + '.json';
  const a = document.createElement('a'); a.href = URL.createObjectURL(new Blob([JSON.stringify(wynik)], { type: 'application/json' }));
  a.download = nazwa; document.body.appendChild(a); a.click();
  console.log('GOTOWE. Pobrano plik ' + nazwa + ' (' + wynik.length + ' produktow). Wyslij go do Claude.');
})();
