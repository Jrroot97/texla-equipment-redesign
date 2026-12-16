/*
 * Texla Equipment - site analytics (Google Analytics 4).
 *
 * Does nothing until MEASUREMENT_ID is filled in. Get it from
 * analytics.google.com > Admin > Data streams > (the web stream) > Measurement ID.
 *
 * Besides page views it records the actions that mean a sales lead:
 *   phone_call     - a tap on a tel: link (branch = Lufkin / Beaumont)
 *   email_click    - a tap on a mailto: link (subject says which unit)
 *   generate_lead  - a website form sent to contact.php
 * Mark phone_call, email_click and generate_lead as "key events" in GA4.
 */
(function () {
  var MEASUREMENT_ID = 'G-4C51CYBQJF';

  if (!MEASUREMENT_ID) return;
  // Keep local previews and file:// opens out of the numbers.
  if (!/texlaequipment\.com$/.test(location.hostname)) return;

  var s = document.createElement('script');
  s.async = true;
  s.src = 'https://www.googletagmanager.com/gtag/js?id=' + MEASUREMENT_ID;
  document.head.appendChild(s);

  window.dataLayer = window.dataLayer || [];
  window.gtag = function () { window.dataLayer.push(arguments); };
  gtag('js', new Date());
  gtag('config', MEASUREMENT_ID);

  var BRANCHES = { '9363121200': 'Lufkin', '4097841200': 'Beaumont' };

  function send(name, params) {
    params = params || {};
    params.page_path = location.pathname;
    params.transport_type = 'beacon'; // survives the page unloading
    gtag('event', name, params);
  }

  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a[href]');
    if (!a) return;
    var href = a.getAttribute('href');
    if (href.indexOf('tel:') === 0) {
      var digits = href.replace(/\D/g, '').slice(-10);
      send('phone_call', { branch: BRANCHES[digits] || digits, link_text: a.textContent.trim().slice(0, 80) });
    } else if (href.indexOf('mailto:') === 0) {
      var m = /subject=([^&]*)/i.exec(href);
      send('email_click', { subject: m ? decodeURIComponent(m[1]).slice(0, 100) : '' });
    }
  }, true);

  // Pages call this after a form is accepted, e.g. texlaTrack('generate_lead', {form: 'Financing'}).
  window.texlaTrack = send;
})();
