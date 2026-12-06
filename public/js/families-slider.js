(function () {
  'use strict';

  var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function initialise(root) {
    var track = root.querySelector('[data-family-track]');
    var previous = root.querySelector('[data-family-prev]');
    var next = root.querySelector('[data-family-next]');

    if (!track || !previous || !next) {
      return;
    }

    var direction = 1;
    var resumeAt = 0;
    var snapType = window.getComputedStyle(track).scrollSnapType || 'x mandatory';

    function maximum() {
      return Math.max(0, track.scrollWidth - track.clientWidth);
    }

    function step() {
      var card = track.querySelector('.families-editorial__card');
      if (!card) {
        return track.clientWidth * 0.8;
      }
      var styles = window.getComputedStyle(track);
      var gap = parseFloat(styles.columnGap || styles.gap) || 0;
      return card.getBoundingClientRect().width + gap;
    }

    function update() {
      var limit = maximum();
      previous.disabled = track.scrollLeft <= 2;
      next.disabled = track.scrollLeft >= limit - 8;
    }

    function pause(duration) {
      resumeAt = performance.now() + (duration || 1200);
      track.style.scrollSnapType = snapType;
    }

    function move(value) {
      track.scrollBy({
        left: value,
        behavior: reducedMotion ? 'auto' : 'smooth'
      });
    }

    function autoplay() {
      if (reducedMotion) {
        return;
      }

      var limit = maximum();
      if (limit > 0 && performance.now() >= resumeAt) {
        track.style.scrollSnapType = 'none';
        var position = track.scrollLeft + direction * 0.5;
        if (position >= limit) {
          position = limit;
          direction = -1;
        } else if (position <= 0) {
          position = 0;
          direction = 1;
        }
        track.scrollLeft = position;
      }

      window.requestAnimationFrame(autoplay);
    }

    previous.addEventListener('click', function () {
      pause();
      move(-step());
    });
    next.addEventListener('click', function () {
      pause();
      move(step());
    });
    track.addEventListener('pointerdown', function () { pause(1600); });
    track.addEventListener('touchstart', function () { pause(1600); }, { passive: true });
    track.addEventListener('touchmove', function () { pause(600); }, { passive: true });
    track.addEventListener('touchend', function () { pause(900); }, { passive: true });
    track.addEventListener('wheel', function () { pause(900); }, { passive: true });
    track.addEventListener('scroll', update, { passive: true });
    window.addEventListener('resize', update);
    update();
    if (!reducedMotion) {
      track.style.scrollSnapType = 'none';
    }
    autoplay();
  }

  function start() {
    Array.prototype.forEach.call(document.querySelectorAll('[data-family-slider]'), initialise);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start, { once: true });
  } else {
    start();
  }
})();
