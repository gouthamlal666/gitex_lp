/* RAG GITEX · premium scroll motion
   Smooth scroll (Lenis, desktop pointer only), split-word headline reveals, image wipes,
   parallax, scroll-linked marquee, progress bar and hide-on-scroll header.
   Everything switches off with prefers-reduced-motion. */
(function () {
  'use strict';
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var finePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
  var root = document.documentElement;
  if (reduce) { root.classList.add('motion-off'); root.classList.remove('motion-on', 'motion-pending'); return; }
  root.classList.add('motion-on'); // normally already set by the inline head script

  /* ---------- Smooth scroll ---------- */
  var lenis = null;
  function startLenis() {
    if (!finePointer || typeof window.Lenis !== 'function') return;
    lenis = new window.Lenis({ duration: 1.15, easing: function (t) { return Math.min(1, 1.001 - Math.pow(2, -10 * t)); }, smoothWheel: true, anchors: { offset: -90 } });
    window.lenis = lenis;
    root.style.scrollBehavior = 'auto';
    (function raf(t) { lenis.raf(t); requestAnimationFrame(raf); })(performance.now());
  }

  /* ---------- Split headings into words ---------- */
  function splitWords(el) {
    if (el.dataset.split) return; el.dataset.split = '1';
    var i = 0;
    function wrap(text, extraClass) {
      var frag = document.createDocumentFragment();
      text.split(/(\s+)/).forEach(function (part) {
        if (!part) return;
        if (/^\s+$/.test(part)) { frag.appendChild(document.createTextNode(part)); return; }
        var w = document.createElement('span'); w.className = 'sw';
        var inner = document.createElement('span'); inner.className = 'swi' + (extraClass ? ' ' + extraClass : '');
        inner.style.transitionDelay = (i++ * 55) + 'ms';
        inner.textContent = part; w.appendChild(inner); frag.appendChild(w);
      });
      return frag;
    }
    function walk(node, extraClass) {
      Array.prototype.slice.call(node.childNodes).forEach(function (n) {
        if (n.nodeType === 3) { if (n.textContent.trim()) node.replaceChild(wrap(n.textContent, extraClass), n); return; }
        if (n.nodeType !== 1) return;
        // Reactive or hidden pieces move as one unit
        if (n.hasAttribute('x-text') || n.hasAttribute('x-html')) {
          var w = document.createElement('span'); w.className = 'sw';
          var inner = document.createElement('span'); inner.className = 'swi'; inner.style.transitionDelay = (i++ * 55) + 'ms';
          node.replaceChild(w, n); inner.appendChild(n); w.appendChild(inner); return;
        }
        // Gradient-clipped text: each word carries the same classes so the gold survives
        var cs = getComputedStyle(n);
        var clipped = (cs.webkitBackgroundClip === 'text' || cs.backgroundClip === 'text');
        walk(n, clipped ? n.className : extraClass);
        if (clipped) { n.style.background = 'none'; n.style.webkitTextFillColor = 'initial'; }
      });
    }
    walk(el, '');
  }

  /* ---------- Observe ---------- */
  function observe(els, cls, opts) {
    if (!('IntersectionObserver' in window)) { els.forEach(function (e) { e.classList.add(cls); }); return; }
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add(cls); io.unobserve(en.target); } });
    }, opts || { threshold: 0.18, rootMargin: '0px 0px -8% 0px' });
    els.forEach(function (e) { io.observe(e); });
  }

  /* ---------- Scroll-linked effects ---------- */
  var bar, header, hero, heroMedia, heroCopy, parallax = [], drift = [], lastY = 0, ticking = false;
  function onScroll() {
    if (ticking) return; ticking = true;
    requestAnimationFrame(function () {
      ticking = false;
      var y = window.scrollY, vh = window.innerHeight, max = root.scrollHeight - vh;
      if (bar) bar.style.transform = 'scaleX(' + (max > 0 ? y / max : 0) + ')';

      // Header hides on the way down, returns on the way up
      if (header) {
        var dy = y - lastY;
        if (y < 200 || dy < -4) header.classList.remove('hdr-hide');
        else if (dy > 6 && !document.body.classList.contains('popup-open')) header.classList.add('hdr-hide');
      }
      lastY = y;

      // Hero: background drifts, copy lifts and fades as it leaves
      if (hero && y < vh * 1.2) {
        var p = Math.min(1, y / vh);
        // Media wrapper is 10% taller at each end, so cap the drift inside that headroom
        if (heroMedia) heroMedia.style.transform = 'translate3d(0,' + Math.min(y * 0.25, heroMedia.offsetHeight * 0.07) + 'px,0)';
        if (heroCopy) { heroCopy.style.transform = 'translate3d(0,' + (y * -0.1) + 'px,0)'; heroCopy.style.opacity = String(Math.max(0, 1 - p * 1.1)); }
      }

      parallax.forEach(function (o) {
        var r = o.el.getBoundingClientRect();
        if (r.bottom < -200 || r.top > vh + 200) return;
        var c = (r.top + r.height / 2 - vh / 2) / vh; // -1..1 around the viewport centre
        o.el.style.transform = 'translate3d(0,' + (c * o.k * -100) + 'px,0) scale(' + o.s + ')';
      });
      drift.forEach(function (o) {
        var r = o.el.getBoundingClientRect();
        if (r.bottom < 0 || r.top > vh) return;
        var c = (r.top - vh) / (vh + r.height); // -1..0 while crossing
        o.el.style.transform = 'translate3d(' + (c * o.k) + 'px,0,0)';
      });
    });
  }

  function init() {
    startLenis();

    // Progress bar
    bar = document.createElement('div'); bar.className = 'scroll-bar'; bar.setAttribute('aria-hidden', 'true');
    document.body.appendChild(bar);
    header = document.querySelector('body > header');

    // Hero
    hero = document.getElementById('hero');
    if (hero) {
      heroMedia = hero.querySelector('[data-hero-media]');
      heroCopy = hero.querySelector('[data-hero-copy]');
    }

    // Headline word reveals (section headings + popup title)
    var heads = Array.prototype.slice.call(document.querySelectorAll('.h-section'));
    heads.forEach(splitWords);
    observe(heads, 'split-in', { threshold: 0.3, rootMargin: '0px 0px -6% 0px' });

    // Eyebrow dash grows
    observe(Array.prototype.slice.call(document.querySelectorAll('.eyebrow-dark, .eyebrow-light')), 'eb-in');

    // Image wipes
    var wipes = document.querySelectorAll([
      '#meet article', '#offices article', '#expansion article', '#names li .aspect-\\[3\\/4\\]',
      '#ecosystem .lg\\:grid > div.relative', '#names .md\\:grid-cols-\\[1\\.15fr_1fr\\]', '#ecosystem .snap-start > div'
    ].join(','));
    Array.prototype.forEach.call(wipes, function (el, i) { el.classList.add('wipe'); el.style.setProperty('--wd', ((i % 4) * 90) + 'ms'); });
    observe(Array.prototype.slice.call(wipes), 'wipe-in', { threshold: 0.12 });

    // Parallax on selected images (scaled so edges never show)
    Array.prototype.forEach.call(document.querySelectorAll('[data-parallax]'), function (el) {
      parallax.push({ el: el, k: parseFloat(el.getAttribute('data-parallax')) || 0.1, s: parseFloat(el.getAttribute('data-scale')) || 1 });
    });

    // Scroll-linked drift on the marquees (on top of their own loop)
    Array.prototype.forEach.call(document.querySelectorAll('[data-drift]'), function (el) {
      drift.push({ el: el, k: parseFloat(el.getAttribute('data-drift')) || 200 });
    });

    // Once a reveal has finished, drop its classes so the element's own hover transitions work again
    document.addEventListener('transitionend', function (ev) {
      var el = ev.target;
      if (ev.propertyName === 'opacity' && el.classList && el.classList.contains('reveal') && el.classList.contains('is-in')) {
        el.classList.remove('reveal', 'is-in'); el.style.removeProperty('--d');
      }
    });

    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', onScroll, { passive: true });
    onScroll();

    // Everything is prepared: let the rest of the page paint
    requestAnimationFrame(function () { root.classList.remove('motion-pending'); });
  }

  // Run after Alpine has rendered x-text / x-for content
  if (window.Alpine && window.Alpine.version) init();
  else document.addEventListener('alpine:initialized', function () { requestAnimationFrame(init); });
})();
