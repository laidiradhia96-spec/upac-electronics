(function () {
  'use strict';

  if (window.__UPAC_SITE_MOTION__) {
    return;
  }
  window.__UPAC_SITE_MOTION__ = true;

  if (!('IntersectionObserver' in window)) {
    return;
  }

  if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    return;
  }

  var root = document.documentElement;
  root.classList.add('site-motion');

  function revealAll() {
    var remaining = document.querySelectorAll('[data-site-reveal]:not(.is-site-revealed)');
    Array.prototype.forEach.call(remaining, function (element) {
      element.classList.add('is-site-revealed');
    });
  }

  window.setTimeout(revealAll, 4000);

  function init() {
    var targets = document.querySelectorAll('[data-site-reveal]');
    if (!targets.length) {
      root.classList.remove('site-motion');
      return;
    }

    var groups = document.querySelectorAll('[data-site-stagger]');
    Array.prototype.forEach.call(groups, function (group) {
      var step = parseInt(group.getAttribute('data-site-stagger'), 10);
      if (isNaN(step) || step < 0) {
        step = 70;
      }
      var children = group.querySelectorAll('[data-site-reveal]');
      Array.prototype.forEach.call(children, function (child, index) {
        child.style.setProperty('--site-reveal-delay', index * step + 'ms');
      });
    });

    Array.prototype.forEach.call(targets, function (target) {
      var delay = parseInt(target.getAttribute('data-site-reveal-delay'), 10);
      if (!isNaN(delay) && delay >= 0) {
        target.style.setProperty('--site-reveal-delay', delay + 'ms');
      }
    });

    var observer = new IntersectionObserver(function (entries, currentObserver) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) {
          return;
        }
        entry.target.classList.add('is-site-revealed');
        currentObserver.unobserve(entry.target);
      });
    }, {
      root: null,
      rootMargin: '0px 0px 48px 0px',
      threshold: 0.08
    });

    Array.prototype.forEach.call(targets, function (target) {
      observer.observe(target);
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init, { once: true });
  } else {
    init();
  }
})();
