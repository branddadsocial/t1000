(function () {
  'use strict';

  var form = document.getElementById('bdd-creator-profile-studio');
  if (!form) return;

  var result = form.querySelector('[data-bdd-creator-result]');
  var output = form.querySelector('[data-bdd-creator-output]');
  var status = form.querySelector('[data-bdd-creator-status]');
  var copy = form.querySelector('[data-bdd-creator-copy]');

  function value(data, name, limit) {
    return String(data.get(name) || '').trim().replace(/\s+/g, ' ').slice(0, limit);
  }

  function buildDraft(data) {
    var name = value(data, 'name', 80);
    var profileType = value(data, 'profile_type', 40);
    var scope = value(data, 'scope', 40);
    var base = value(data, 'base', 100);
    var services = value(data, 'services', 400);
    var portfolio = value(data, 'portfolio', 180);
    var industries = value(data, 'industries', 180);
    var languages = value(data, 'languages', 120);
    var collaboration = value(data, 'collaboration', 120);
    var availability = value(data, 'availability', 120);
    var pricing = value(data, 'pricing', 120);

    var lines = [
      name + ' — ' + profileType,
      'Service scope: ' + scope + (base ? ' | Based in: ' + base : ''),
      'Services: ' + services
    ];
    if (industries) lines.push('Industries served: ' + industries);
    if (languages) lines.push('Languages: ' + languages);
    if (collaboration) lines.push('Available for: ' + collaboration);
    if (availability) lines.push('Availability: ' + availability);
    if (pricing) lines.push('Price or project note: ' + pricing);
    if (portfolio) lines.push('Portfolio: ' + portfolio);
    lines.push('Contact through the approved options on this Directory profile. All services, availability, prices, portfolio claims, and reach should be reviewed before publishing.');
    return lines.join('\n');
  }

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    if (!form.reportValidity()) return;
    output.textContent = buildDraft(new FormData(form));
    result.hidden = false;
    status.textContent = 'Draft prepared in this browser. Review every claim before adding it to a listing.';
    result.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  });

  form.addEventListener('reset', function () {
    result.hidden = true;
    output.textContent = '';
    status.textContent = '';
  });

  copy.addEventListener('click', function () {
    if (!output.textContent || !navigator.clipboard) {
      status.textContent = 'Select the draft text and copy it manually.';
      return;
    }
    navigator.clipboard.writeText(output.textContent).then(function () {
      status.textContent = 'Profile draft copied. Review it before publishing.';
    }).catch(function () {
      status.textContent = 'Select the draft text and copy it manually.';
    });
  });
}());
