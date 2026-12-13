(() => {
  const box = document.createElement('div');
  box.style.cssText = 'position:fixed;top:10px;left:10px;right:10px;z-index:999999;background:#036;color:#fff;font:14px monospace;padding:14px;border-radius:8px;white-space:pre-wrap;word-break:break-all;max-height:80vh;overflow:auto';
  const pl = document.querySelector('#js-category-view .products_placeholder') || document.querySelector('.products_placeholder');
  const img = pl ? [...pl.querySelectorAll('img')].find(i => i.closest('a')) : null;
  let karta = img; for (let i = 0; i < 5 && karta && karta.parentElement !== pl; i++) karta = karta.parentElement;
  box.textContent = 'TEST: __build_filters__=' + typeof window.__build_filters__ + ' jQuery=' + typeof window.jQuery + ' produkty_w_liscie=' + (pl ? pl.children.length : 'brak') + '\n\n' +
    (karta ? karta.outerHTML.replace(/\s+/g, ' ').replace(/data-cf-modified[^ >]*/g, '').slice(0, 1800) : 'brak karty produktu');
  document.body.appendChild(box);
})();
