(function () {
  'use strict';

  var form = document.getElementById('bdd-offering-studio');
  if (!form) return;

  var result = form.querySelector('[data-bdd-offering-result]');
  var output = form.querySelector('[data-bdd-offering-output]');
  var status = form.querySelector('[data-bdd-offering-status]');
  var copy = form.querySelector('[data-bdd-offering-copy]');

  function clean(name, limit) {
    var field = form.elements.namedItem(name);
    return String(field && field.value || '').replace(/\s+/g, ' ').trim().slice(0, limit);
  }

  function typeLabel(value) {
    return {
      product: 'Product',
      dish: 'Dish or drink',
      service: 'Service',
      package: 'Package',
      offer: 'Limited-time offer',
      event: 'Event'
    }[value] || '';
  }

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    var business = clean('business', 80);
    var type = typeLabel(clean('offering_type', 20));
    var name = clean('offering_name', 90);
    var location = clean('location', 100);
    var description = clean('description', 420);
    var price = clean('price', 80);
    var terms = clean('terms', 220);
    var cta = clean('cta', 120);
    var duration = clean('duration', 30);

    if (!business || !type || !name || !location || !description) {
      status.textContent = 'Add the business, offering type, name, location, and factual description.';
      result.hidden = true;
      return;
    }

    var lines = [
      business,
      type + ': ' + name,
      description,
      'Available in: ' + location
    ];
    if (price) lines.push('Price or price note: ' + price);
    if (terms) lines.push('Eligibility, availability, or terms: ' + terms);
    if (cta) lines.push('Next step: ' + cta);
    lines.push('Proposed spotlight period: ' + (duration || 'Choose before activation'));
    lines.push('Review price, availability, dates, eligibility, and complete terms before publishing. This draft does not activate featured placement.');

    output.textContent = lines.join('\n\n');
    result.hidden = false;
    status.textContent = 'Draft prepared locally. Nothing was saved, published, or purchased.';
  });

  form.addEventListener('reset', function () {
    window.setTimeout(function () {
      result.hidden = true;
      output.textContent = '';
      status.textContent = '';
    }, 0);
  });

  copy.addEventListener('click', function () {
    var text = output.textContent.trim();
    if (!text || !navigator.clipboard) {
      status.textContent = 'Select the draft text and copy it manually.';
      return;
    }
    navigator.clipboard.writeText(text).then(function () {
      status.textContent = 'Draft copied. Review every factual claim before using it.';
    }).catch(function () {
      status.textContent = 'Select the draft text and copy it manually.';
    });
  });
})();
