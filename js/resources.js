/**
 * Docs (accordéon) + tutoriels YouTube (aperçu + lecture sur le site)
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
