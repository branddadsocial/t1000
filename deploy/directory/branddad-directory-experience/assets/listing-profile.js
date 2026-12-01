(function () {
  'use strict';

  function renameHeading(selector, label) {
    var heading = document.querySelector(selector);
    if (heading) heading.textContent = label;
  }

  function promoteProfileHeading() {
    var heading = document.querySelector('.bds-lfp h2');
    if (!heading || heading.closest('[hidden]')) return;
    var replacement = document.createElement('h1');
    Array.prototype.slice.call(heading.attributes).forEach(function (attribute) {
      replacement.setAttribute(attribute.name, attribute.value);
    });
    while (heading.firstChild) replacement.appendChild(heading.firstChild);
    heading.replaceWith(replacement);
  }

  promoteProfileHeading();

  renameHeading('.directorist-card-contact-owner .directorist-card__header', 'Contact this business');

  var contactFields = document.querySelectorAll('.directorist-card-contact-owner input:not([type="hidden"]), .directorist-card-contact-owner textarea');
  ['Your name', 'Your email address', 'Your message'].forEach(function (label, index) {
    var field = contactFields[index];
    if (field && !field.getAttribute('aria-label') && !field.getAttribute('aria-labelledby')) {
      field.setAttribute('aria-label', label);
    }
  });

  document.querySelectorAll('.directorist-card').forEach(function (card) {
    var heading = card.querySelector('.directorist-card__header__title');
    if (!heading) return;
    var label = heading.textContent.trim();
    if (label === 'Basic Information' || label === 'Author Info' || label === 'Featured Listings') {
      card.hidden = true;
    }
  });

  document.querySelectorAll('a[href="javascript:history.back()"], a[href="javascript:history.back();"]').forEach(function (link) {
    link.hidden = true;
  });

  function keepRelatedListingsLocal() {
    var aside = document.querySelector('#bds-dqa-listing-next');
    if (!aside) return;
    var list = aside.querySelector('ul');
    if (!list) return;
    var locationLink = document.querySelector('.bds-lfp a[href*="/single-location/"]');
    var currentArea = locationLink
      ? (locationLink.textContent || '').toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '')
      : '';
    Array.prototype.slice.call(list.querySelectorAll('li')).forEach(function (item) {
      var link = item.querySelector('a[href]');
      if (!link) {
        item.remove();
        return;
      }
      try {
        var target = new URL(link.href, window.location.origin);
        var targetArea = target.pathname.split('/').filter(Boolean)[0] || '';
        if (target.origin !== window.location.origin || !currentArea || targetArea !== currentArea) item.remove();
      } catch (error) {
        item.remove();
      }
    });
    if (list.children.length) return;
    var heading = list.previousElementSibling;
    if (heading && /related listings/i.test(heading.textContent || '')) heading.remove();
    list.remove();
  }

  keepRelatedListingsLocal();
  document.addEventListener('DOMContentLoaded', keepRelatedListingsLocal, { once: true });
  document.addEventListener('DOMContentLoaded', promoteProfileHeading, { once: true });
  window.addEventListener('load', keepRelatedListingsLocal, { once: true });
  var relatedObserver = new MutationObserver(function () {
    keepRelatedListingsLocal();
  });
  relatedObserver.observe(document.documentElement, { childList: true, subtree: true });
  window.setTimeout(function () {
    relatedObserver.disconnect();
    keepRelatedListingsLocal();
  }, 5000);

  function allowedAction(link) {
    try {
      var url = new URL(link.href, window.location.origin);
      var text = (link.textContent || '').replace(/\s+/g, ' ').trim().toLowerCase();
      if (url.protocol === 'tel:') return ['Call Business', url.href];
      if (url.protocol === 'https:' && (url.hostname === 'wa.me' || url.hostname === 'api.whatsapp.com')) return ['WhatsApp Business', url.href];
      if (url.protocol === 'https:' && /direction|map|get directions/.test(text)) return ['Get Directions', url.href];
      if (url.protocol === 'https:' && url.origin !== window.location.origin && /website|visit/.test(text)) return ['Visit Website', url.href];
    } catch (error) { return null; }
    return null;
  }

  var existing = Array.prototype.slice.call(document.querySelectorAll('main a[href], .directorist-single-wrapper a[href]'));
  var actions = [];
  var used = {};
  existing.forEach(function (link) {
    var action = allowedAction(link);
    if (!action || used[action[0]]) return;
    used[action[0]] = true;
    actions.push(action);
  });
  if (actions.length) {
    var bar = document.createElement('nav');
    bar.className = 'bdd-profile-actions';
    bar.setAttribute('aria-label', 'Business contact options');
    actions.forEach(function (action) {
      var link = document.createElement('a');
      link.className = 'bdd-button bdd-button--small';
      link.textContent = action[0];
      link.href = action[1];
      if (link.protocol === 'https:') link.rel = 'noopener noreferrer';
      bar.appendChild(link);
    });
    var anchor = document.querySelector('.directorist-single-listing-header, .directorist-listing-single-quick-actions, main h1');
    if (anchor) anchor.insertAdjacentElement('afterend', bar);
  }
}());
