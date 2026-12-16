(function () {
  if (document.body && document.body.classList.contains('bds-v5--ht')) {
    document.querySelectorAll('#htSiteNav, nav.ht-site-nav').forEach(function (el) {
      if (el.parentNode) el.parentNode.removeChild(el);
    });
  }

  var header = document.querySelector('.bds-v5-header');
  var burger = document.querySelector('[data-bds-burger]');
  if (header && burger) {
    burger.addEventListener('click', function () {
      var open = header.classList.toggle('is-open');
      burger.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  document.querySelectorAll('[data-bds-filter]').forEach(function (chip) {
    chip.addEventListener('click', function () {
      var group = chip.getAttribute('data-bds-filter-group');
      var value = chip.getAttribute('data-bds-filter');
      document.querySelectorAll('[data-bds-filter-group="' + group + '"]').forEach(function (c) {
        c.classList.toggle('is-on', c === chip);
        c.setAttribute('aria-pressed', c === chip ? 'true' : 'false');
      });
      document.querySelectorAll('[data-bds-filter-item="' + group + '"]').forEach(function (item) {
        var tags = (item.getAttribute('data-tags') || '').split(/\s+/);
        item.hidden = value !== 'all' && tags.indexOf(value) === -1;
      });
    });
  });

  var domainForm = document.querySelector('[data-bds-domain-form]');
  if (domainForm) {
    domainForm.addEventListener('submit', function (e) {
      e.preventDefault();
      var out = domainForm.querySelector('[data-bds-domain-result]');
      if (out) {
        out.hidden = false;
        out.textContent = "We couldn't check availability right now. Please try again or contact support.";
      }
    });
  }

  var wizard = document.querySelector('[data-bds-wizard]');
  if (wizard) {
    var steps = wizard.querySelectorAll('[data-step]');
    var status = wizard.querySelector('[data-wizard-status]');
    function show(n) {
      steps.forEach(function (s) {
        s.hidden = Number(s.getAttribute('data-step')) !== n;
      });
      if (status) status.textContent = 'Step ' + n + ' of ' + steps.length;
    }
    show(1);
    wizard.addEventListener('click', function (e) {
      var next = e.target.closest('[data-next]');
      var back = e.target.closest('[data-back]');
      var current = wizard.querySelector('[data-step]:not([hidden])');
      if (!current) return;
      var n = Number(current.getAttribute('data-step'));
      if (next) {
        var required = current.querySelector('[data-required]:checked, [data-required-input]');
        var input = current.querySelector('[data-required-input]');
        if (current.querySelector('[data-required]') && !current.querySelector('[data-required]:checked')) {
          current.querySelector('[data-wizard-error]').hidden = false;
          return;
        }
        if (input && !String(input.value || '').trim()) {
          current.querySelector('[data-wizard-error]').hidden = false;
          return;
        }
        var err = current.querySelector('[data-wizard-error]');
        if (err) err.hidden = true;
        show(Math.min(n + 1, steps.length));
      }
      if (back) show(Math.max(n - 1, 1));
    });
    wizard.addEventListener('submit', function (e) {
      e.preventDefault();
      var done = wizard.querySelector('[data-wizard-done]');
      steps.forEach(function (s) { s.hidden = true; });
      if (done) done.hidden = false;
      if (status) status.textContent = 'Request received';
    });
  }

  document.querySelectorAll('[data-bds-interval]').forEach(function (chip) {
    chip.addEventListener('click', function () {
      var interval = chip.getAttribute('data-bds-interval');
      document.querySelectorAll('[data-bds-interval]').forEach(function (c) {
        c.classList.toggle('is-on', c === chip);
        c.setAttribute('aria-pressed', c === chip ? 'true' : 'false');
      });
      document.querySelectorAll('[data-bds-price] [data-month]').forEach(function (el) {
        var next = el.getAttribute(interval === 'year' ? 'data-year' : 'data-month');
        if (next) el.textContent = next;
      });
    });
  });

  var calc = document.querySelector('[data-bds-calc]');
  if (calc) {
    function n(name) {
      return Number(calc.querySelector('[name="' + name + '"]').value || 0);
    }
    function run() {
      var views = n('views');
      var rpm = n('rpm');
      var costs = n('costs');
      var ad = (views / 1000) * rpm;
      var net = ad - costs;
      calc.querySelector('[data-calc-out]').textContent =
        'Illustrative only, not a forecast. Ad-like revenue at these assumptions: $' +
        ad.toFixed(2) + '. Net after the costs you entered: $' + net.toFixed(2) +
        '. A zero-revenue month is possible.';
    }
    calc.addEventListener('input', run);
    run();
  }
})();
