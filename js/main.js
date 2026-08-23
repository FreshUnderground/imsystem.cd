(function () {
  'use strict';

  var nav = document.getElementById('nav');
  var progress = document.getElementById('scrollProgress');
  var btt = document.getElementById('backToTop');

  function onScroll() {
    var y = window.scrollY;
    var h = document.documentElement.scrollHeight - window.innerHeight;
    if (nav) nav.classList.toggle('scrolled', y > 24);
    if (progress && h > 0) progress.style.width = (y / h * 100) + '%';
    if (btt) btt.classList.toggle('visible', y > 500);
  }
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  var toggle = document.getElementById('navToggle');
  var links = document.getElementById('navLinks');
  var backdrop = document.getElementById('navBackdrop');

  function setNavOpen(open) {
    if (!links || !toggle) return;
    links.classList.toggle('open', open);
    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    toggle.setAttribute('aria-label', open ? 'Fermer le menu' : 'Ouvrir le menu');
    document.body.classList.toggle('nav-open', open);
    if (backdrop) {
      if (open) backdrop.removeAttribute('hidden');
      else backdrop.setAttribute('hidden', '');
    }
  }

  if (toggle && links) {
    toggle.addEventListener('click', function () {
      setNavOpen(!links.classList.contains('open'));
    });
    links.querySelectorAll('a').forEach(function (a) {
      a.addEventListener('click', function () {
        setNavOpen(false);
      });
    });
    if (backdrop) {
      backdrop.addEventListener('click', function () { setNavOpen(false); });
    }
    window.addEventListener('resize', function () {
      if (window.innerWidth > 768) setNavOpen(false);
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && links.classList.contains('open')) setNavOpen(false);
    });
  }


  document.querySelectorAll('.nav-drop-toggle').forEach(function (btn) {
    btn.addEventListener('click', function (e) {
      if (window.innerWidth > 768) return;
      e.preventDefault();
      e.stopPropagation();
      var item = btn.closest('.nav-item');
      var isOpen = item.classList.contains('open');
      document.querySelectorAll('.nav-item.open').forEach(function (el) {
        el.classList.remove('open');
        var b = el.querySelector('.nav-drop-toggle');
        if (b) b.setAttribute('aria-expanded', 'false');
      });
      if (!isOpen) {
        item.classList.add('open');
        btn.setAttribute('aria-expanded', 'true');
      }
    });
  });

  document.addEventListener('click', function (e) {
    if (!e.target.closest('.nav-item')) {
      document.querySelectorAll('.nav-item.open').forEach(function (el) {
        el.classList.remove('open');
        var b = el.querySelector('.nav-drop-toggle');
        if (b) b.setAttribute('aria-expanded', 'false');
      });
    }
  });
  var navAnchors = document.querySelectorAll('[data-nav]');
  var sections = [];
  navAnchors.forEach(function (a) {
    var id = (a.getAttribute('href') || '').replace('#', '');
    var el = document.getElementById(id);
    if (el) sections.push({ id: id, el: el, link: a });
  });
  if (sections.length && 'IntersectionObserver' in window) {
    var navObs = new IntersectionObserver(function (entries) {
      entries.forEach(function (e) {
        if (e.isIntersecting) {
          navAnchors.forEach(function (l) { l.classList.remove('active'); });
          var match = sections.find(function (s) { return s.el === e.target; });
          if (match) match.link.classList.add('active');
        }
      });
    }, { rootMargin: '-40% 0px -50% 0px', threshold: 0 });
    sections.forEach(function (s) { navObs.observe(s.el); });
  }

  if (btt) {
    btt.addEventListener('click', function () {
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  }

  var pageUrl = window.location.href.split('#')[0];
  var shareText = encodeURIComponent('IM-SYSTEM par INVESTEE-GROUP - ERP modulaire pour entreprises et ecoles. ');

  function showToast(msg) {
    var t = document.getElementById('toast');
    if (!t) return;
    t.textContent = msg || 'Copie !';
    t.classList.add('show');
    setTimeout(function () { t.classList.remove('show'); }, 2800);
  }

  function copyText(url, msg) {
    url = url || pageUrl;
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(url).then(function () { showToast(msg || 'Lien copie !'); });
    } else {
      var inp = document.createElement('input');
      inp.value = url;
      document.body.appendChild(inp);
      inp.select();
      document.execCommand('copy');
      document.body.removeChild(inp);
      showToast(msg || 'Lien copie !');
    }
  }

  function copyLink() {
    copyText(pageUrl, 'Lien copie !');
  }

  var copyBtn = document.getElementById('copyLink');
  var shareWa = document.getElementById('shareWa');
  if (copyBtn) copyBtn.addEventListener('click', copyLink);
  if (shareWa) {
    shareWa.addEventListener('click', function () {
      window.open('https://wa.me/?text=' + shareText + encodeURIComponent(pageUrl), '_blank');
    });
  }

  var articleCopy = document.getElementById('articleCopyLink');
  if (articleCopy) {
    articleCopy.addEventListener('click', function () {
      copyText(articleCopy.getAttribute('data-copy-url') || pageUrl, 'Lien de l\'article copie !');
    });
  }

  document.querySelectorAll('[data-feature-tab]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var id = btn.getAttribute('data-feature-tab');
      document.querySelectorAll('[data-feature-tab]').forEach(function (b) { b.classList.remove('active'); });
      document.querySelectorAll('[data-feature-panel]').forEach(function (p) { p.classList.remove('active'); });
      btn.classList.add('active');
      var panel = document.querySelector('[data-feature-panel="' + id + '"]');
      if (panel) panel.classList.add('active');
    });
  });

  var modFilter = document.getElementById('moduleFilter');
  if (modFilter) {
    modFilter.addEventListener('change', function () {
      var val = modFilter.value;
      document.querySelectorAll('[data-module-cat]').forEach(function (chip) {
        var show = val === 'all' || chip.getAttribute('data-module-cat') === val;
        chip.style.display = show ? '' : 'none';
        if (show) {
          chip.style.opacity = '0';
          chip.style.transform = 'translateY(8px)';
          requestAnimationFrame(function () {
            chip.style.transition = 'opacity 0.3s, transform 0.3s';
            chip.style.opacity = '1';
            chip.style.transform = 'none';
          });
        }
      });
    });
  }

  /* Fiche module — modal détail */
  (function initModuleModal() {
    var modal = document.getElementById('moduleModal');
    var dataEl = document.getElementById('modulesData');
    if (!modal || !dataEl) return;

    var modules = [];
    try {
      modules = JSON.parse(dataEl.textContent || '[]');
    } catch (err) {
      modules = [];
    }

    var titleEl = document.getElementById('moduleModalTitle');
    var catEl = document.getElementById('moduleModalCat');
    var iconEl = document.getElementById('moduleModalIcon');
    var summaryEl = document.getElementById('moduleModalSummary');
    var descEl = document.getElementById('moduleModalDescription');
    var howEl = document.getElementById('moduleModalHow');
    var utilEl = document.getElementById('moduleModalUtility');
    var scopeEl = document.getElementById('moduleModalScope');
    var detailsEl = document.getElementById('moduleModalDetails');
    var lastFocus = null;

    function fillList(ul, items) {
      ul.innerHTML = '';
      (items || []).forEach(function (item) {
        if (!item) return;
        var li = document.createElement('li');
        li.textContent = item;
        ul.appendChild(li);
      });
      ul.hidden = ul.children.length === 0;
      var block = ul.closest('.module-modal__block');
      if (block) block.hidden = ul.hidden;
    }

    function fillText(el, text) {
      var t = (text || '').trim();
      el.textContent = t;
      var block = el.closest('.module-modal__block');
      if (block) block.hidden = t === '';
    }

    function open(index) {
      var m = modules[index];
      if (!m) return;
      lastFocus = document.activeElement;
      iconEl.textContent = m.icon || '';
      catEl.textContent = m.cat || '';
      titleEl.textContent = m.name || '';
      summaryEl.textContent = m.summary || '';
      summaryEl.hidden = !(m.summary || '').trim();
      fillText(descEl, m.description);
      fillText(howEl, m.how_it_works);
      fillText(utilEl, m.utility);
      fillList(scopeEl, m.scope);
      fillList(detailsEl, m.details);
      modal.hidden = false;
      document.body.classList.add('module-modal-open');
      var closeBtn = modal.querySelector('[data-module-close]');
      if (closeBtn) closeBtn.focus();
    }

    function close() {
      modal.hidden = true;
      document.body.classList.remove('module-modal-open');
      if (lastFocus && typeof lastFocus.focus === 'function') lastFocus.focus();
    }

    document.querySelectorAll('[data-module-open]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        open(parseInt(btn.getAttribute('data-module-open') || '0', 10));
      });
    });

    modal.querySelectorAll('[data-module-close]').forEach(function (el) {
      el.addEventListener('click', close);
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && !modal.hidden) close();
    });
  })();

  document.querySelectorAll('.faq-q').forEach(function (btn) {
    btn.setAttribute('aria-expanded', 'false');
    btn.addEventListener('click', function () {
      var item = btn.closest('.faq-item');
      var wasOpen = item.classList.contains('open');
      document.querySelectorAll('.faq-item').forEach(function (i) {
        i.classList.remove('open');
        var q = i.querySelector('.faq-q');
        if (q) q.setAttribute('aria-expanded', 'false');
      });
      if (!wasOpen) {
        item.classList.add('open');
        btn.setAttribute('aria-expanded', 'true');
      }
    });
  });

  if ('IntersectionObserver' in window) {
    var obs = new IntersectionObserver(function (entries) {
      entries.forEach(function (e) {
        if (e.isIntersecting) {
          e.target.classList.add('revealed');
          obs.unobserve(e.target);
        }
      });
    }, { threshold: 0.1, rootMargin: '0px 0px -50px 0px' });
    document.querySelectorAll('.reveal').forEach(function (el) { obs.observe(el); });
  } else {
    document.querySelectorAll('.reveal').forEach(function (el) { el.classList.add('revealed'); });
  }

  var heroChart = document.getElementById('heroChart');
  if (heroChart) {
    var cols = heroChart.querySelectorAll('.mockup-bar-col');
    var heights = [45, 72, 58, 92, 68, 85];
    setInterval(function () {
      cols.forEach(function (col, i) {
        var h = 35 + Math.random() * 60;
        col.style.height = h + '%';
      });
    }, 3000);
  }

  var contactForm = document.getElementById('contactForm');
  if (contactForm) {
    contactForm.addEventListener('submit', function (e) {
      e.preventDefault();
      var btn = contactForm.querySelector('button[type="submit"]');
      var alertBox = document.getElementById('formAlert');
      var orig = btn.textContent;
      btn.disabled = true;
      btn.textContent = 'Envoi en cours...';
      fetch('/api/contact.php', { method: 'POST', body: new FormData(contactForm) })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          if (alertBox) {
            alertBox.className = 'form-alert ' + (data.success ? 'success' : 'error');
            alertBox.textContent = data.message || '';
            alertBox.style.display = 'block';
          }
          if (data.success) contactForm.reset();
        })
        .catch(function () {
          if (alertBox) {
            alertBox.className = 'form-alert error';
            alertBox.textContent = 'Erreur reseau. Reessayez ou contactez-nous par email.';
            alertBox.style.display = 'block';
          }
        })
        .finally(function () { btn.disabled = false; btn.textContent = orig; });
    });
  }

  function csrfToken() {
    var m = document.querySelector('meta[name="csrf-token"]');
    return m ? m.getAttribute('content') : '';
  }

  function trackCta(eventKey) {
    try {
      var fd = new FormData();
      fd.append('event', eventKey);
      fd.append('csrf_token', csrfToken());
      if (navigator.sendBeacon) {
        navigator.sendBeacon('/api/track.php', fd);
      } else {
        fetch('/api/track.php', { method: 'POST', body: fd, keepalive: true });
      }
    } catch (err) {}
  }

  document.querySelectorAll('[data-cta]').forEach(function (el) {
    el.addEventListener('click', function () {
      trackCta(el.getAttribute('data-cta') || 'cta');
    });
  });

  /* Slider hero : actualités / offres */
  (function initHeroSlider() {
    var root = document.querySelector('[data-hero-slider]');
    if (!root) return;
    var slides = Array.prototype.slice.call(root.querySelectorAll('[data-slide]'));
    if (slides.length < 2) return;

    var dots = Array.prototype.slice.call(root.querySelectorAll('[data-hero-dot]'));
    var prevBtn = root.querySelector('[data-hero-prev]');
    var nextBtn = root.querySelector('[data-hero-next]');
    var progressEl = root.querySelector('[data-hero-progress]');
    var progressWrap = progressEl ? progressEl.parentElement : null;
    var counterEl = root.querySelector('[data-hero-counter] strong');
    var delay = parseInt(root.getAttribute('data-autoplay') || '6500', 10) || 6500;
    var index = 0;
    var timer = null;
    var paused = false;
    var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var touchX = null;

    function pad(n) {
      return (n < 10 ? '0' : '') + n;
    }

    function resetProgress() {
      if (!progressWrap || !progressEl) return;
      progressWrap.classList.remove('is-running');
      progressEl.style.transitionDuration = '0ms';
      progressEl.style.width = '0%';
      void progressEl.offsetWidth;
    }

    function runProgress() {
      if (reduced || paused || !progressWrap || !progressEl) return;
      resetProgress();
      requestAnimationFrame(function () {
        progressEl.style.transitionDuration = delay + 'ms';
        progressEl.style.width = '100%';
        progressWrap.classList.add('is-running');
      });
    }

    function goTo(n) {
      index = (n + slides.length) % slides.length;
      slides.forEach(function (slide, i) {
        var on = i === index;
        slide.classList.toggle('is-active', on);
        slide.setAttribute('aria-hidden', on ? 'false' : 'true');
      });
      dots.forEach(function (dot, i) {
        var on = i === index;
        dot.classList.toggle('is-active', on);
        dot.setAttribute('aria-selected', on ? 'true' : 'false');
      });
      if (counterEl) counterEl.textContent = pad(index + 1);
      if (!paused) runProgress();
      else resetProgress();
    }

    function next() { goTo(index + 1); }
    function prev() { goTo(index - 1); }

    function stop() {
      paused = true;
      if (timer) {
        clearInterval(timer);
        timer = null;
      }
      resetProgress();
    }

    function start() {
      stop();
      paused = false;
      if (reduced || delay < 1000) return;
      runProgress();
      timer = setInterval(next, delay);
    }

    function userNavigate(fn) {
      fn();
      start();
    }

    if (nextBtn) nextBtn.addEventListener('click', function () { userNavigate(next); });
    if (prevBtn) prevBtn.addEventListener('click', function () { userNavigate(prev); });
    dots.forEach(function (dot) {
      dot.addEventListener('click', function () {
        userNavigate(function () {
          goTo(parseInt(dot.getAttribute('data-hero-dot'), 10) || 0);
        });
      });
    });

    root.addEventListener('mouseenter', stop);
    root.addEventListener('mouseleave', start);
    root.addEventListener('focusin', stop);
    root.addEventListener('focusout', function (e) {
      if (!root.contains(e.relatedTarget)) start();
    });

    root.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowRight') { e.preventDefault(); userNavigate(next); }
      if (e.key === 'ArrowLeft') { e.preventDefault(); userNavigate(prev); }
    });
    if (!root.hasAttribute('tabindex')) root.setAttribute('tabindex', '0');

    root.addEventListener('touchstart', function (e) {
      if (!e.changedTouches || !e.changedTouches[0]) return;
      touchX = e.changedTouches[0].clientX;
      stop();
    }, { passive: true });

    root.addEventListener('touchend', function (e) {
      if (touchX === null || !e.changedTouches || !e.changedTouches[0]) {
        start();
        return;
      }
      var dx = e.changedTouches[0].clientX - touchX;
      touchX = null;
      if (Math.abs(dx) > 48) {
        userNavigate(dx < 0 ? next : prev);
      } else {
        start();
      }
    }, { passive: true });

    document.addEventListener('visibilitychange', function () {
      if (document.hidden) stop();
      else start();
    });

    goTo(0);
    start();
  })();

  /* Deep-link article #update-{id} depuis le slider */
  (function initUpdateDeepLink() {
    function openFromHash() {
      var hash = window.location.hash || '';
      if (!/^#update-\d+$/.test(hash)) return;
      var el = document.querySelector(hash);
      if (!el) return;
      el.classList.add('is-target');
      var details = el.querySelector('details.update-details');
      if (details) details.open = true;
      setTimeout(function () {
        el.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }, 60);
    }
    openFromHash();
    window.addEventListener('hashchange', openFromHash);
  })();

  /* Accès admin discret : 3 clics rapides sur le logo footer */
  (function initAdminGate() {
    var gate = document.querySelector('[data-admin-gate]');
    if (!gate) return;
    var clicks = 0;
    var timer = null;
    var href = gate.getAttribute('data-admin-href') || 'admin/';
    var windowMs = 1800;

    function reset() {
      clicks = 0;
      if (timer) {
        clearTimeout(timer);
        timer = null;
      }
    }

    function openAdmin(e) {
      if (e) {
        e.preventDefault();
        e.stopPropagation();
      }
      window.location.href = href;
    }

    function onActivate(e) {
      e.preventDefault();
      e.stopPropagation();
      clicks += 1;
      if (timer) clearTimeout(timer);
      timer = setTimeout(reset, windowMs);
      if (clicks >= 3) {
        reset();
        openAdmin();
      }
    }

    gate.addEventListener('click', onActivate);
    gate.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' || e.key === ' ') onActivate(e);
    });
  })();

  /* Équipe — scroller horizontal + dots */
  (function () {
    var track = document.querySelector('[data-team-scroll]');
    if (!track) return;
    var section = document.getElementById('equipe');
    var prev = section ? section.querySelector('[data-team-prev]') : null;
    var next = section ? section.querySelector('[data-team-next]') : null;
    var dotsWrap = section ? section.querySelector('[data-team-dots]') : null;
    var cards = Array.prototype.slice.call(track.querySelectorAll('.team-card'));

    function step() {
      var card = cards[0];
      if (!card) return 300;
      var gap = parseFloat(getComputedStyle(track).gap) || 22;
      return card.getBoundingClientRect().width + gap;
    }

    function go(dir) {
      track.scrollBy({ left: dir * step(), behavior: 'smooth' });
    }

    function maxScroll() {
      return Math.max(0, track.scrollWidth - track.clientWidth);
    }

    function nearestIndex() {
      var left = track.scrollLeft;
      var best = 0;
      var bestDist = Infinity;
      for (var i = 0; i < cards.length; i++) {
        var d = Math.abs(cards[i].offsetLeft - left);
        if (d < bestDist) {
          bestDist = d;
          best = i;
        }
      }
      return best;
    }

    function syncChrome() {
      var max = maxScroll();
      var left = track.scrollLeft;
      if (prev) prev.disabled = left <= 4;
      if (next) next.disabled = left >= max - 4;
      if (dotsWrap) {
        var idx = nearestIndex();
        var dots = dotsWrap.querySelectorAll('.team-dot');
        for (var i = 0; i < dots.length; i++) {
          dots[i].classList.toggle('is-active', i === idx);
          dots[i].setAttribute('aria-selected', i === idx ? 'true' : 'false');
        }
      }
    }

    if (dotsWrap && cards.length > 1) {
      dotsWrap.innerHTML = '';
      cards.forEach(function (_, i) {
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'team-dot' + (i === 0 ? ' is-active' : '');
        btn.setAttribute('role', 'tab');
        btn.setAttribute('aria-label', 'Aller au profil ' + (i + 1));
        btn.setAttribute('aria-selected', i === 0 ? 'true' : 'false');
        btn.addEventListener('click', function () {
          track.scrollTo({ left: cards[i].offsetLeft, behavior: 'smooth' });
        });
        dotsWrap.appendChild(btn);
      });
    } else if (dotsWrap) {
      dotsWrap.hidden = true;
    }

    if (prev) prev.addEventListener('click', function () { go(-1); });
    if (next) next.addEventListener('click', function () { go(1); });

    track.addEventListener('scroll', function () {
      window.requestAnimationFrame(syncChrome);
    }, { passive: true });
    window.addEventListener('resize', syncChrome);
    syncChrome();

    track.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowLeft') { e.preventDefault(); go(-1); }
      if (e.key === 'ArrowRight') { e.preventDefault(); go(1); }
    });

    var down = false, startX = 0, startLeft = 0;
    track.addEventListener('pointerdown', function (e) {
      if (e.pointerType === 'mouse' && e.button !== 0) return;
      if (e.target.closest('a, button')) return;
      down = true;
      startX = e.clientX;
      startLeft = track.scrollLeft;
      track.setPointerCapture(e.pointerId);
      track.classList.add('is-dragging');
    });
    track.addEventListener('pointermove', function (e) {
      if (!down) return;
      track.scrollLeft = startLeft - (e.clientX - startX);
    });
    function endDrag() {
      down = false;
      track.classList.remove('is-dragging');
      syncChrome();
    }
    track.addEventListener('pointerup', endDrag);
    track.addEventListener('pointercancel', endDrag);
  })();

  /* Nouveautés — scroller horizontal */
  (function () {
    var track = document.querySelector('[data-updates-scroll]');
    if (!track) return;
    var section = document.getElementById('nouveautes');
    var prev = section ? section.querySelector('[data-updates-prev]') : null;
    var next = section ? section.querySelector('[data-updates-next]') : null;
    var dotsWrap = section ? section.querySelector('[data-updates-dots]') : null;
    var cards = Array.prototype.slice.call(track.querySelectorAll('.update-card'));

    function step() {
      var card = cards[0];
      if (!card) return 340;
      var gap = parseFloat(getComputedStyle(track).gap) || 20;
      return card.getBoundingClientRect().width + gap;
    }
    function go(dir) {
      track.scrollBy({ left: dir * step(), behavior: 'smooth' });
    }
    function maxScroll() {
      return Math.max(0, track.scrollWidth - track.clientWidth);
    }
    function nearestIndex() {
      var left = track.scrollLeft;
      var best = 0;
      var bestDist = Infinity;
      for (var i = 0; i < cards.length; i++) {
        var d = Math.abs(cards[i].offsetLeft - left);
        if (d < bestDist) {
          bestDist = d;
          best = i;
        }
      }
      return best;
    }
    function syncChrome() {
      var max = maxScroll();
      var left = track.scrollLeft;
      if (prev) prev.disabled = left <= 4;
      if (next) next.disabled = left >= max - 4;
      if (dotsWrap) {
        var idx = nearestIndex();
        var dots = dotsWrap.querySelectorAll('.updates-dot');
        for (var i = 0; i < dots.length; i++) {
          dots[i].classList.toggle('is-active', i === idx);
          dots[i].setAttribute('aria-selected', i === idx ? 'true' : 'false');
        }
      }
    }

    if (dotsWrap && cards.length > 1) {
      dotsWrap.innerHTML = '';
      cards.forEach(function (_, i) {
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'updates-dot' + (i === 0 ? ' is-active' : '');
        btn.setAttribute('role', 'tab');
        btn.setAttribute('aria-label', 'Aller à l’actualité ' + (i + 1));
        btn.setAttribute('aria-selected', i === 0 ? 'true' : 'false');
        btn.addEventListener('click', function () {
          track.scrollTo({ left: cards[i].offsetLeft, behavior: 'smooth' });
        });
        dotsWrap.appendChild(btn);
      });
    } else if (dotsWrap) {
      dotsWrap.hidden = true;
    }

    if (prev) prev.addEventListener('click', function () { go(-1); });
    if (next) next.addEventListener('click', function () { go(1); });
    track.addEventListener('scroll', function () {
      window.requestAnimationFrame(syncChrome);
    }, { passive: true });
    window.addEventListener('resize', syncChrome);
    syncChrome();

    track.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowLeft') { e.preventDefault(); go(-1); }
      if (e.key === 'ArrowRight') { e.preventDefault(); go(1); }
    });

    var down = false, startX = 0, startLeft = 0;
    track.addEventListener('pointerdown', function (e) {
      if (e.pointerType === 'mouse' && e.button !== 0) return;
      if (e.target.closest('a, button')) return;
      down = true;
      startX = e.clientX;
      startLeft = track.scrollLeft;
      track.setPointerCapture(e.pointerId);
      track.classList.add('is-dragging');
    });
    track.addEventListener('pointermove', function (e) {
      if (!down) return;
      track.scrollLeft = startLeft - (e.clientX - startX);
    });
    function endDrag() {
      down = false;
      track.classList.remove('is-dragging');
      syncChrome();
    }
    track.addEventListener('pointerup', endDrag);
    track.addEventListener('pointercancel', endDrag);
  })();

  /* Secteurs — scroller horizontal packs */
  (function () {
    var track = document.querySelector('[data-sectors-scroll]');
    if (!track) return;
    var section = document.getElementById('secteurs');
    var prev = section ? section.querySelector('[data-sectors-prev]') : null;
    var next = section ? section.querySelector('[data-sectors-next]') : null;
    var dotsWrap = section ? section.querySelector('[data-sectors-dots]') : null;
    var cards = Array.prototype.slice.call(track.querySelectorAll('.sector-card'));

    function step() {
      var card = cards[0];
      if (!card) return 320;
      var gap = parseFloat(getComputedStyle(track).gap) || 18;
      return card.getBoundingClientRect().width + gap;
    }
    function go(dir) {
      track.scrollBy({ left: dir * step(), behavior: 'smooth' });
    }
    function maxScroll() {
      return Math.max(0, track.scrollWidth - track.clientWidth);
    }
    function nearestIndex() {
      var left = track.scrollLeft;
      var best = 0;
      var bestDist = Infinity;
      for (var i = 0; i < cards.length; i++) {
        var d = Math.abs(cards[i].offsetLeft - left);
        if (d < bestDist) {
          bestDist = d;
          best = i;
        }
      }
      return best;
    }
    function syncChrome() {
      var max = maxScroll();
      var left = track.scrollLeft;
      if (prev) prev.disabled = left <= 4;
      if (next) next.disabled = left >= max - 4;
      if (dotsWrap) {
        var idx = nearestIndex();
        var dots = dotsWrap.querySelectorAll('.sectors-dot');
        for (var i = 0; i < dots.length; i++) {
          dots[i].classList.toggle('is-active', i === idx);
          dots[i].setAttribute('aria-selected', i === idx ? 'true' : 'false');
        }
      }
    }

    if (dotsWrap && cards.length > 1) {
      dotsWrap.innerHTML = '';
      cards.forEach(function (_, i) {
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'sectors-dot' + (i === 0 ? ' is-active' : '');
        btn.setAttribute('role', 'tab');
        btn.setAttribute('aria-label', 'Aller au pack ' + (i + 1));
        btn.setAttribute('aria-selected', i === 0 ? 'true' : 'false');
        btn.addEventListener('click', function () {
          track.scrollTo({ left: cards[i].offsetLeft, behavior: 'smooth' });
        });
        dotsWrap.appendChild(btn);
      });
    }

    if (prev) prev.addEventListener('click', function () { go(-1); });
    if (next) next.addEventListener('click', function () { go(1); });
    track.addEventListener('scroll', function () {
      window.requestAnimationFrame(syncChrome);
    }, { passive: true });
    window.addEventListener('resize', syncChrome);
    syncChrome();

    track.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowLeft') { e.preventDefault(); go(-1); }
      if (e.key === 'ArrowRight') { e.preventDefault(); go(1); }
    });

    var down = false, startX = 0, startLeft = 0;
    track.addEventListener('pointerdown', function (e) {
      if (e.pointerType === 'mouse' && e.button !== 0) return;
      if (e.target.closest('a, button')) return;
      down = true;
      startX = e.clientX;
      startLeft = track.scrollLeft;
      track.setPointerCapture(e.pointerId);
      track.classList.add('is-dragging');
    });
    track.addEventListener('pointermove', function (e) {
      if (!down) return;
      track.scrollLeft = startLeft - (e.clientX - startX);
    });
    function endDrag() {
      down = false;
      track.classList.remove('is-dragging');
      syncChrome();
    }
    track.addEventListener('pointerup', endDrag);
    track.addEventListener('pointercancel', endDrag);
  })();

  /* Clients — scroller horizontal */
  (function () {
    var track = document.querySelector('[data-clients-scroll]');
    if (!track) return;
    var section = document.getElementById('clients');
    var prev = section ? section.querySelector('[data-clients-prev]') : null;
    var next = section ? section.querySelector('[data-clients-next]') : null;
    var dotsWrap = section ? section.querySelector('[data-clients-dots]') : null;
    var cards = Array.prototype.slice.call(track.querySelectorAll('.client-card, .trusted-card'));

    function step() {
      var card = cards[0];
      if (!card) return 320;
      var gap = parseFloat(getComputedStyle(track).gap) || 16;
      return card.getBoundingClientRect().width + gap;
    }
    function go(dir) {
      track.scrollBy({ left: dir * step(), behavior: 'smooth' });
    }
    function maxScroll() {
      return Math.max(0, track.scrollWidth - track.clientWidth);
    }
    function nearestIndex() {
      var left = track.scrollLeft;
      var best = 0;
      var bestDist = Infinity;
      for (var i = 0; i < cards.length; i++) {
        var d = Math.abs(cards[i].offsetLeft - left);
        if (d < bestDist) {
          bestDist = d;
          best = i;
        }
      }
      return best;
    }
    function syncChrome() {
      var max = maxScroll();
      var left = track.scrollLeft;
      if (prev) prev.disabled = left <= 4;
      if (next) next.disabled = left >= max - 4;
      if (dotsWrap) {
        var idx = nearestIndex();
        var dots = dotsWrap.querySelectorAll('.clients-dot');
        for (var i = 0; i < dots.length; i++) {
          dots[i].classList.toggle('is-active', i === idx);
          dots[i].setAttribute('aria-selected', i === idx ? 'true' : 'false');
        }
      }
    }

    if (dotsWrap && cards.length > 1) {
      dotsWrap.innerHTML = '';
      cards.forEach(function (_, i) {
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'clients-dot' + (i === 0 ? ' is-active' : '');
        btn.setAttribute('role', 'tab');
        btn.setAttribute('aria-label', 'Aller au client ' + (i + 1));
        btn.setAttribute('aria-selected', i === 0 ? 'true' : 'false');
        btn.addEventListener('click', function () {
          track.scrollTo({ left: cards[i].offsetLeft, behavior: 'smooth' });
        });
        dotsWrap.appendChild(btn);
      });
    }

    if (prev) prev.addEventListener('click', function () { go(-1); });
    if (next) next.addEventListener('click', function () { go(1); });
    track.addEventListener('scroll', function () {
      window.requestAnimationFrame(syncChrome);
    }, { passive: true });
    window.addEventListener('resize', syncChrome);
    syncChrome();

    track.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowLeft') { e.preventDefault(); go(-1); }
      if (e.key === 'ArrowRight') { e.preventDefault(); go(1); }
    });

    var down = false, startX = 0, startLeft = 0;
    track.addEventListener('pointerdown', function (e) {
      if (e.pointerType === 'mouse' && e.button !== 0) return;
      if (e.target.closest('a, button')) return;
      down = true;
      startX = e.clientX;
      startLeft = track.scrollLeft;
      track.setPointerCapture(e.pointerId);
      track.classList.add('is-dragging');
    });
    track.addEventListener('pointermove', function (e) {
      if (!down) return;
      track.scrollLeft = startLeft - (e.clientX - startX);
    });
    function endDrag() {
      down = false;
      track.classList.remove('is-dragging');
      syncChrome();
    }
    track.addEventListener('pointerup', endDrag);
    track.addEventListener('pointercancel', endDrag);
  })();
})();
