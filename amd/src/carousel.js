// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * carousel module of the Smart Notice Board block.
 *
 * @module     block_smartnoticeboard/carousel
 * @copyright  2026 Smart Notice Board contributors
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

export const init = () => {
  var roots = document.querySelectorAll('.snb[data-snb]:not([data-ready])');
  Array.prototype.forEach.call(roots, function (root) {
    root.setAttribute('data-ready', '1');
    var slides = [].slice.call(root.querySelectorAll('.snb-slide'));
    if (slides.length < 2) { return; }
    var dots = [].slice.call(root.querySelectorAll('.snb-dot'));
    var bar = root.querySelector('.snb-bar');
    var ms = (parseInt(root.getAttribute('data-interval'), 10) || 8) * 1000;
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var i = 0, timer = null;
    function restartBar() {
      if (!bar) { return; }
      bar.style.transition = 'none'; bar.style.width = '0';
      void bar.offsetWidth;
      if (timer) { bar.style.transition = 'width ' + ms + 'ms linear'; bar.style.width = '100%'; }
    }
    function show(n) {
      i = (n + slides.length) % slides.length;
      slides.forEach(function (s, k) { s.classList.toggle('is-active', k === i); });
      dots.forEach(function (d, k) {
        d.classList.toggle('is-active', k === i);
        d.setAttribute('aria-current', k === i ? 'true' : 'false');
      });
      restartBar();
    }
    function stop() { if (timer) { clearInterval(timer); timer = null; } if (bar) { bar.style.width = '0'; } }
    function play() {
      stop();
      if (reduce) { return; }
      timer = setInterval(function () { show(i + 1); }, ms);
      restartBar();
    }
    root.querySelector('.snb-prev').addEventListener('click', function () { show(i - 1); play(); });
    root.querySelector('.snb-next').addEventListener('click', function () { show(i + 1); play(); });
    dots.forEach(function (d, k) { d.addEventListener('click', function () { show(k); play(); }); });
    root.addEventListener('mouseenter', stop);
    root.addEventListener('mouseleave', play);
    root.addEventListener('focusin', stop);
    root.addEventListener('focusout', play);
    root.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowLeft') { show(i - 1); } else if (e.key === 'ArrowRight') { show(i + 1); }
    });
    play();
  });
};
