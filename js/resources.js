/**
 * Docs (accordéon + filtres) + tutoriels YouTube (aperçu + lecture sur le site)
 */
(function () {
  'use strict';

  document.querySelectorAll('[data-doc-toggle]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var card = btn.closest('[data-doc-card]');
      if (!card) return;
      var body = card.querySelector('.doc-card-body');
      var open = btn.getAttribute('aria-expanded') === 'true';
      document.querySelectorAll('[data-doc-card]').forEach(function (other) {
        var ob = other.querySelector('[data-doc-toggle]');
        var od = other.querySelector('.doc-card-body');
        if (ob) ob.setAttribute('aria-expanded', 'false');
        if (od) od.hidden = true;
        var ch = other.querySelector('.doc-card-chevron');
        if (ch) ch.textContent = '+';
      });
      if (!open && body) {
        btn.setAttribute('aria-expanded', 'true');
        body.hidden = false;
        var chev = card.querySelector('.doc-card-chevron');
        if (chev) chev.textContent = '−';
      }
    });
  });

  var filterBar = document.querySelector('[data-docs-filters]');
  if (filterBar) {
    filterBar.addEventListener('click', function (e) {
      var btn = e.target.closest('[data-docs-cat]');
      if (!btn) return;
      var cat = btn.getAttribute('data-docs-cat') || 'all';
      filterBar.querySelectorAll('[data-docs-cat]').forEach(function (b) {
        var on = b === btn;
        b.classList.toggle('is-active', on);
        b.setAttribute('aria-selected', on ? 'true' : 'false');
      });
      var visible = 0;
      document.querySelectorAll('[data-doc-card]').forEach(function (card) {
        var match = cat === 'all' || card.getAttribute('data-doc-cat') === cat;
        card.hidden = !match;
        if (match) visible++;
        if (!match) {
          var t = card.querySelector('[data-doc-toggle]');
          var d = card.querySelector('.doc-card-body');
          var c = card.querySelector('.doc-card-chevron');
          if (t) t.setAttribute('aria-expanded', 'false');
          if (d) d.hidden = true;
          if (c) c.textContent = '+';
        }
      });
      var empty = document.querySelector('[data-docs-empty]');
      if (empty) empty.hidden = visible > 0;
    });
  }

  // Ouvre un guide via ancre #doc-slug
  if (location.hash && location.hash.indexOf('#doc-') === 0) {
    var target = document.querySelector(location.hash);
    if (target && target.hasAttribute('data-doc-card')) {
      var openBtn = target.querySelector('[data-doc-toggle]');
      if (openBtn) openBtn.click();
      target.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  }

  var overlay = document.getElementById('ytPlayer');
  var frame = document.getElementById('ytPlayerFrame');
  var titleEl = document.getElementById('ytPlayerTitle');
  var closeBtn = document.getElementById('ytPlayerClose');
  if (!overlay || !frame) return;

  function closePlayer() {
    overlay.hidden = true;
    document.body.classList.remove('yt-open');
    frame.removeAttribute('src');
  }

  function openPlayer(id, title) {
    if (!id) return;
    titleEl.textContent = title || 'Tutoriel';
    frame.src = 'https://www.youtube.com/embed/' + encodeURIComponent(id) + '?autoplay=1&rel=0&modestbranding=1&playsinline=1';
    overlay.hidden = false;
    document.body.classList.add('yt-open');
    if (closeBtn) closeBtn.focus();
  }

  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-yt-play]');
    if (!btn) return;
    e.preventDefault();
    openPlayer(btn.getAttribute('data-yt-id') || '', btn.getAttribute('data-yt-title') || '');
  });

  if (closeBtn) closeBtn.addEventListener('click', closePlayer);
  overlay.addEventListener('click', function (e) {
    if (e.target === overlay) closePlayer();
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && !overlay.hidden) closePlayer();
  });
})();
