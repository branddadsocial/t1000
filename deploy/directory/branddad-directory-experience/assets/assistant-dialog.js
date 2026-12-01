(function () {
  'use strict';

  function removeLegacyAssistant() {
    document.querySelectorAll('#bds-ai-launcher, .bds-ai-launcher, #bds-ai-panel, .bds-ai-panel, #bds-ai-header-chip, .bds-ai-header-chip').forEach(function (node) {
      node.remove();
    });
  }

  removeLegacyAssistant();
  document.addEventListener('DOMContentLoaded', removeLegacyAssistant, { once: true });
  window.addEventListener('load', removeLegacyAssistant, { once: true });

  var previousFocus = null;

  function focusableItems() {
    var dialog = document.getElementById('bdd-ai-dialog');
    return dialog ? Array.prototype.slice.call(dialog.querySelectorAll('button:not([disabled]):not([tabindex="-1"]), a[href], iframe, input, select, textarea, [tabindex]:not([tabindex="-1"])')) : [];
  }

  function openDialog() {
    var dialog = document.getElementById('bdd-ai-dialog');
    if (!dialog) return;
    var deferredFrame = dialog.querySelector('iframe[data-bdd-formwise-deferred="1"]');
    if (deferredFrame && deferredFrame.dataset.bddLoaded !== '1') {
      var source = deferredFrame.getAttribute('data-src');
      if (source && /^https:\/\/(?:ai\.branddad\.social|builder\.formwise\.ai)\/(?:tools|toolsets)\/[0-9a-f-]{36}(?:[/?#]|$)/i.test(source)) {
        deferredFrame.src = source;
        deferredFrame.dataset.bddLoaded = '1';
      }
    }
    previousFocus = document.activeElement;
    dialog.hidden = false;
    document.body.classList.add('bdd-ai-dialog-open');
    document.querySelectorAll('[data-bdd-ai-open]').forEach(function (button) {
      button.setAttribute('aria-expanded', 'true');
      button.setAttribute('aria-label', 'Close Directory Concierge');
    });
    var closeButton = dialog.querySelector('.bdd-ai-dialog__close');
    if (closeButton) closeButton.focus();
  }

  function closeDialog() {
    var dialog = document.getElementById('bdd-ai-dialog');
    if (!dialog) return;
    dialog.hidden = true;
    document.body.classList.remove('bdd-ai-dialog-open');
    document.querySelectorAll('[data-bdd-ai-open]').forEach(function (button) {
      button.setAttribute('aria-expanded', 'false');
      button.setAttribute('aria-label', 'Open Directory Concierge');
    });
    if (previousFocus && typeof previousFocus.focus === 'function') previousFocus.focus();
  }

  document.addEventListener('click', function (event) {
    var target = event.target instanceof Element ? event.target : null;
    if (target && target.closest('[data-bdd-ai-open]')) {
      event.preventDefault();
      event.stopPropagation();
      var dialog = document.getElementById('bdd-ai-dialog');
      if (dialog && !dialog.hidden) closeDialog();
      else openDialog();
    } else if (target && target.closest('[data-bdd-ai-close]')) {
      event.preventDefault();
      event.stopPropagation();
      closeDialog();
    }
  }, true);

  document.addEventListener('keydown', function (event) {
    var dialog = document.getElementById('bdd-ai-dialog');
    if (!dialog || dialog.hidden) return;
    if (event.key === 'Escape') {
      event.preventDefault();
      closeDialog();
      return;
    }

    if (event.key !== 'Tab') return;
    var items = focusableItems();
    if (!items.length) return;
    var first = items[0];
    var last = items[items.length - 1];
    if (event.shiftKey && document.activeElement === first) {
      event.preventDefault();
      last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
      event.preventDefault();
      first.focus();
    }
  });

  function preserveLegacyAssistantLink() {
    var button = document.querySelector('.bdd-ai-fab');
    if (button && !button.id) button.id = 'bdd-ai';
  }

  function replaceHeadingTag(heading, tagName) {
    if (!heading || heading.tagName.toLowerCase() === tagName) return heading;
    var replacement = document.createElement(tagName);
    Array.prototype.slice.call(heading.attributes).forEach(function (attribute) {
      replacement.setAttribute(attribute.name, attribute.value);
    });
    while (heading.firstChild) replacement.appendChild(heading.firstChild);
    heading.parentNode.replaceChild(replacement, heading);
    return replacement;
  }

  function normalizePrimaryHeading() {
    var primary = document.querySelector('#bdd-title, #bdd-category-title, #bdd-categories-title, #bdd-locations-title, #bdd-section-title, #bdd-owner-title');
    if (!primary) return;
    document.querySelectorAll('h1.bds-wah__title, h1.theme-section-title__title, h1.elementor-heading-title').forEach(function (legacy) {
      if (legacy !== primary) replaceHeadingTag(legacy, 'h2');
    });
    replaceHeadingTag(primary, 'h1');
  }

  var launcherFrame = 0;
  function updateLauncherSafety() {
    launcherFrame = 0;
    var button = document.querySelector('.bdd-ai-fab');
    if (!button) return;
    if (!window.matchMedia('(max-width: 782px)').matches) {
      button.classList.remove('bdd-ai-fab--avoiding-search');
      return;
    }
    var selectors = ['[data-bdd-location-picker]', '.bdd-search', '.bds-facet__form', '.directorist-search-form', '.directorist-advanced-filter', 'form[role="search"]'];
    var forms = document.querySelectorAll(selectors.join(','));
    var visible = false;
    for (var i = 0; i < forms.length; i += 1) {
      var rect = forms[i].getBoundingClientRect();
      if (rect.bottom > 0 && rect.top < window.innerHeight) {
        visible = true;
        break;
      }
    }
    button.classList.toggle('bdd-ai-fab--avoiding-search', visible);
  }

  function requestLauncherSafety() {
    if (!launcherFrame) launcherFrame = window.requestAnimationFrame(updateLauncherSafety);
  }

  window.addEventListener('scroll', requestLauncherSafety, { passive: true });
  window.addEventListener('resize', requestLauncherSafety, { passive: true });

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () {
      preserveLegacyAssistantLink();
      normalizePrimaryHeading();
      updateLauncherSafety();
    });
  } else {
    preserveLegacyAssistantLink();
    normalizePrimaryHeading();
    updateLauncherSafety();
  }
})();
