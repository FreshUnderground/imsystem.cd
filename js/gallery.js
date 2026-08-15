/**
 * Galerie lightbox — clients, équipe, témoignages, cas d'usage
 */
(function () {
  'use strict';

  var overlay = document.getElementById('imGallery');
  if (!overlay) return;

  var imgEl = document.getElementById('imGalleryImg');
  var captionEl = document.getElementById('imGalleryCaption');
  var counterEl = document.getElementById('imGalleryCounter');
  var btnPrev = document.getElementById('imGalleryPrev');
  var btnNext = document.getElementById('imGalleryNext');
  var btnClose = document.getElementById('imGalleryClose');

  var items = [];
  var index = 0;

  function collect(group) {
    var nodes = document.querySelectorAll('.gallery-trigger[data-gallery="' + group + '"][data-src]');
    var list = [];
    nodes.forEach(function (n) {
      var src = n.getAttribute('data-src');
      if (!src) return;
      list.push({
        src: src,
        caption: n.getAttribute('data-caption') || '',
        el: n
      });
    });
    return list;
  }

  function render() {
    if (!items.length) return;
    var cur = items[index];
    imgEl.src = cur.src;
    imgEl.alt = cur.caption || 'Aperçu';
    captionEl.textContent = cur.caption || '';
    counterEl.textContent = (index + 1) + ' / ' + items.length;
    btnPrev.hidden = items.length < 2;
    btnNext.hidden = items.length < 2;
  }

  function open(group, startIndex) {
    items = collect(group);
    if (!items.length) return;
    index = Math.max(0, Math.min(typeof startIndex === 'number' ? startIndex : 0, items.length - 1));
    overlay.hidden = false;
    document.body.classList.add('gallery-open');
    render();
    btnClose.focus();
  }

  function close() {
    overlay.hidden = true;
    document.body.classList.remove('gallery-open');
    imgEl.removeAttribute('src');
  }

  function prev() {
    if (items.length < 2) return;
    index = (index - 1 + items.length) % items.length;
    render();
  }

  function next() {
    if (items.length < 2) return;
    index = (index + 1) % items.length;
    render();
  }

  document.addEventListener('click', function (e) {
    var btn = e.target.closest('.gallery-trigger');
    if (!btn) return;
    e.preventDefault();
    var group = btn.getAttribute('data-gallery') || 'default';
    var list = collect(group);
    var src = btn.getAttribute('data-src');
    var found = 0;
    for (var i = 0; i < list.length; i++) {
      if (list[i].el === btn) { found = i; break; }
      if (list[i].src === src) found = i;
    }
    open(group, found);
  });

  btnClose.addEventListener('click', close);
  btnPrev.addEventListener('click', function (e) { e.stopPropagation(); prev(); });
  btnNext.addEventListener('click', function (e) { e.stopPropagation(); next(); });
  overlay.addEventListener('click', function (e) {
    if (e.target === overlay) close();
  });
  document.addEventListener('keydown', function (e) {
    if (overlay.hidden) return;
    if (e.key === 'Escape') close();
    if (e.key === 'ArrowLeft') prev();
    if (e.key === 'ArrowRight') next();
  });
})();
