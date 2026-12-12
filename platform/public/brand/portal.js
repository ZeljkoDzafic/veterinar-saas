/* Moj Veterinar owner portal: service worker registration, install prompt, theme choice.
   No inline script anywhere (strict CSP); nothing here touches personal data. */
(function () {
  'use strict';
  var doc = document.documentElement;

  // Theme: remembered per device; "auto" follows the system (brand.css handles prefers-color-scheme).
  try {
    var saved = window.localStorage.getItem('mv-theme');
    if (saved === 'light' || saved === 'dark') { doc.setAttribute('data-theme', saved); }
  } catch (e) { /* storage blocked: stay on auto */ }
  document.addEventListener('click', function (ev) {
    var btn = ev.target.closest ? ev.target.closest('[data-theme-choice]') : null;
    if (!btn) { return; }
    var choice = btn.getAttribute('data-theme-choice');
    try {
      if (choice === 'auto') { window.localStorage.removeItem('mv-theme'); doc.removeAttribute('data-theme'); }
      else { window.localStorage.setItem('mv-theme', choice); doc.setAttribute('data-theme', choice); }
    } catch (e) { /* ignore */ }
  });

  // Service worker (scope /moj-portal/). Only static shell is cached, see sw.js.
  if ('serviceWorker' in navigator) {
    window.addEventListener('load', function () {
      navigator.serviceWorker.register('/moj-portal/sw.js', { scope: '/moj-portal/' }).catch(function () { /* not installable here */ });
    });
    document.addEventListener('submit', function (ev) {
      if (ev.target && ev.target.matches && ev.target.matches('[data-logout]') && navigator.serviceWorker.controller) {
        navigator.serviceWorker.controller.postMessage({ type: 'CLEAR_PRIVATE' });
      }
    });
  }

  // Install prompt (Chrome/Edge/Android). iOS Safari has no prompt: the hint text is shown instead.
  var deferred = null;
  var box = document.querySelector('[data-install]');
  var button = document.querySelector('[data-install-button]');
  var iosHint = document.querySelector('[data-install-ios]');
  var standalone = window.matchMedia && window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
  window.addEventListener('beforeinstallprompt', function (ev) {
    ev.preventDefault();
    deferred = ev;
    if (box && !standalone) { box.hidden = false; }
  });
  if (button) {
    button.addEventListener('click', function () {
      if (!deferred) { return; }
      deferred.prompt();
      deferred.userChoice.then(function () { deferred = null; if (box) { box.hidden = true; } });
    });
  }
  if (iosHint && !standalone && /iphone|ipad|ipod/i.test(window.navigator.userAgent)) { iosHint.hidden = false; }
  window.addEventListener('appinstalled', function () { if (box) { box.hidden = true; } });
})();
