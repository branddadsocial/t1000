(function () {
  'use strict';

  var config = window.BrandDadResultsContext || {};

  function cleanLabel(value) {
    return String(value || '').replace(/\s*[×x]\s*$/, '').trim().slice(0, 100);
  }

  function sameOriginUrl(value) {
    try {
      var url = new URL(value, window.location.origin);
      return url.origin === window.location.origin ? url : null;
    } catch (error) {
      return null;
    }
  }

  function addAction(container, href, label) {
    var url = sameOriginUrl(href);
    if (!url) return;
    var link = document.createElement('a');
    link.className = 'bdd-button bdd-button--ghost bdd-button--small';
    link.href = url.href;
    link.textContent = label;
    container.appendChild(link);
  }

  function enhanceResults() {
    var panel = document.getElementById('bds-facet-browse');
    if (!panel || panel.dataset.bddEnhanced === '1') return;

    var current = new URL(window.location.href);
    var category = '';
    var location = '';
    var chips = Array.prototype.slice.call(panel.querySelectorAll('.bds-facet__active a.is-on'));

    chips.forEach(function (chip) {
      var target = sameOriginUrl(chip.href);
      if (!target) return;
      var label = cleanLabel(chip.textContent);
      if (!location && current.searchParams.has('in_loc') && !target.searchParams.has('in_loc')) location = label;
      if (!category && current.searchParams.has('in_cat') && !target.searchParams.has('in_cat')) category = label;
    });

    var heading = panel.querySelector('.bds-facet__title');
    if (heading && category && location) heading.textContent = category + ' in ' + location;
    else if (heading && category) heading.textContent = category;
    else if (heading && location) heading.textContent = 'Businesses in ' + location;

    if (category || location) {
      document.title = (category || 'Businesses') + (location ? ' in ' + location : '') + ' | BrandDad Directory';
    }

    var active = panel.querySelector('.bds-facet__active');
    if (active && !panel.querySelector('.bdd-results-actions')) {
      var actions = document.createElement('nav');
      actions.className = 'bdd-results-actions';
      actions.setAttribute('aria-label', 'Change directory filters');
      addAction(actions, config.locationsUrl, 'Change location');
      addAction(actions, config.categoriesUrl, 'Change category');
      active.insertAdjacentElement('afterend', actions);
    }

    panel.dataset.bddEnhanced = '1';
  }

  function enhanceCards() {
    document.querySelectorAll('.directorist-listing-single, .directorist-listing-card').forEach(function (card) {
      if (card.dataset.bddActions === '1') return;
      var profile = card.querySelector('.directorist-listing-title a[href], h2 a[href], h3 a[href]');
      var profileUrl = profile ? sameOriginUrl(profile.href) : null;
      if (!profileUrl) return;

      var actions = document.createElement('div');
      actions.className = 'bdd-card-actions';
      addAction(actions, profileUrl.href, 'View Business');

      var whatsapp = card.querySelector('a[href^="https://wa.me/"], a[href^="https://api.whatsapp.com/"]');
      if (whatsapp) {
        var whatsappLink = document.createElement('a');
        whatsappLink.className = 'bdd-button bdd-button--small';
        whatsappLink.href = whatsapp.href;
        whatsappLink.textContent = 'WhatsApp';
        whatsappLink.rel = 'noopener noreferrer';
        actions.appendChild(whatsappLink);
      }

      card.appendChild(actions);
      card.dataset.bddActions = '1';
    });
  }

  function enhancePage() {
    enhanceResults();
    enhanceCards();
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', enhancePage);
  else enhancePage();
})();
