(function () {
  'use strict';

  function sameOriginUrl(value) {
    try {
      var url = new URL(value, window.location.origin);
      return url.origin === window.location.origin ? url : null;
    } catch (error) {
      return null;
    }
  }

  var quickSearch = document.getElementById('bdd-search');
  function revealQuickSearch() {
    if (quickSearch && window.location.hash === '#bdd-search') quickSearch.open = true;
  }
  revealQuickSearch();
  window.addEventListener('hashchange', revealQuickSearch);

  var quickForm = document.querySelector('[data-bdd-quick-search]');
  if (quickForm) {
    var quickQuery = quickForm.querySelector('[data-bdd-quick-query]');
    var quickType = quickForm.querySelector('[data-bdd-quick-type]');
    var quickLocation = quickForm.querySelector('[data-bdd-quick-location]');
    var quickSubmit = quickForm.querySelector('[data-bdd-quick-submit]');
    var quickRefine = quickForm.querySelector('[data-bdd-quick-refine]');
    var updateQuickSearch = function () {
      quickSubmit.disabled = !quickQuery.value.trim() || !quickType.value || !quickLocation || !quickLocation.value;
    };
    quickQuery.addEventListener('input', updateQuickSearch);
    quickType.addEventListener('change', updateQuickSearch);
    if (quickLocation) quickLocation.addEventListener('change', updateQuickSearch);
    quickForm.addEventListener('submit', function (event) {
      event.preventDefault();
      updateQuickSearch();
      if (quickSubmit.disabled) return;
      var target = sameOriginUrl(window.BrandDadFinder && window.BrandDadFinder.browseUrl);
      if (!target) return;
      var terms = [quickQuery.value.trim(), quickRefine ? quickRefine.value : ''].filter(Boolean).join(' ').trim().slice(0, 120);
      target.searchParams.set('q', terms);
      if (quickLocation && quickLocation.value) target.searchParams.set('in_loc', String(parseInt(quickLocation.value, 10) || ''));
      if (quickType.value !== 'businesses') target.searchParams.set('directory_type', quickType.value);
      window.location.assign(target.href);
    });
    updateQuickSearch();
  }

  var nearby = document.querySelector('[data-bdd-nearby]');
  if (nearby && window.BrandDadFinder) {
    var nearbyStatus = nearby.querySelector('[data-bdd-nearby-status]');
    var nearbyResults = nearby.querySelector('[data-bdd-nearby-results]');
    var locationsTarget = sameOriginUrl('/all-locations/');
    var nearbyEvents = document.querySelector('[data-bdd-nearby-events]');
    var nearbyEventsStatus = nearbyEvents ? nearbyEvents.querySelector('[data-bdd-nearby-events-status]') : null;
    var nearbyEventsResults = nearbyEvents ? nearbyEvents.querySelector('[data-bdd-nearby-events-results]') : null;

    function nearbyPrompt(message) {
      nearbyStatus.textContent = message;
      nearbyResults.replaceChildren();
      if (locationsTarget) {
        var prompt = document.createElement('div');
        prompt.className = 'bdd-section-panel';
        var text = document.createElement('p');
        text.textContent = 'Other cities stay hidden until you search for them.';
        var link = document.createElement('a');
        link.className = 'bdd-button bdd-button--secondary';
        link.href = locationsTarget.href;
        link.textContent = 'Choose a location';
        prompt.append(text, link);
        nearbyResults.appendChild(prompt);
      }
    }

    function renderNearby(items, city) {
      nearbyResults.replaceChildren();
      if (!items.length) {
        nearbyPrompt('No published businesses are currently assigned to ' + city + '. Choose another location to continue.');
        return;
      }
      nearbyStatus.textContent = 'Showing published businesses in ' + city + '. Change the location any time.';
      items.slice(0, 4).forEach(function (item) {
        var profile = sameOriginUrl(item.url);
        if (!profile) return;
        var card = document.createElement('article');
        card.className = 'bdd-discovery';
        if (item.image) {
          var image = document.createElement('img');
          image.className = 'bdd-discovery__image';
          image.src = item.image;
          image.alt = '';
          image.loading = 'lazy';
          card.appendChild(image);
        } else {
          var placeholder = document.createElement('span');
          placeholder.className = 'bdd-discovery__placeholder';
          placeholder.setAttribute('aria-hidden', 'true');
          placeholder.textContent = 'BD';
          card.appendChild(placeholder);
        }
        var body = document.createElement('div');
        body.className = 'bdd-discovery__body';
        var type = document.createElement('small');
        type.textContent = Array.isArray(item.categories) && item.categories.length ? item.categories[0] : 'Business';
        var title = document.createElement('h3');
        title.textContent = item.title || 'Published business';
        var meta = document.createElement('p');
        meta.textContent = Array.isArray(item.locations) && item.locations.length ? item.locations.join(', ') : city;
        var link = document.createElement('a');
        link.className = 'bdd-discovery__action';
        link.href = profile.href;
        link.textContent = 'View Business';
        body.append(type, title, meta, link);
        card.appendChild(body);
        nearbyResults.appendChild(card);
      });
    }

    function renderNearbyEvents(items, city) {
      if (!nearbyEvents || !nearbyEventsStatus || !nearbyEventsResults || !items.length) return;
      nearbyEventsResults.replaceChildren();
      var rendered = 0;
      items.slice(0, 4).forEach(function (item) {
        var eventUrl = sameOriginUrl(item.url);
        if (!eventUrl) return;
        var card = document.createElement('article');
        card.className = 'bdd-discovery';
        if (item.image) {
          var image = document.createElement('img');
          image.className = 'bdd-discovery__image';
          image.src = item.image;
          image.alt = '';
          image.loading = 'lazy';
          card.appendChild(image);
        } else {
          var placeholder = document.createElement('span');
          placeholder.className = 'bdd-discovery__placeholder';
          placeholder.setAttribute('aria-hidden', 'true');
          placeholder.textContent = 'EV';
          card.appendChild(placeholder);
        }
        var body = document.createElement('div');
        body.className = 'bdd-discovery__body';
        var label = document.createElement('small');
        label.textContent = Array.isArray(item.categories) && item.categories.length ? item.categories[0] : 'Local event';
        var title = document.createElement('h3');
        title.textContent = item.title || 'Published event';
        var meta = document.createElement('p');
        meta.textContent = Array.isArray(item.locations) && item.locations.length ? item.locations.join(', ') : city;
        var link = document.createElement('a');
        link.className = 'bdd-discovery__action';
        link.href = eventUrl.href;
        link.textContent = 'View Event';
        body.append(label, title, meta, link);
        card.appendChild(body);
        nearbyEventsResults.appendChild(card);
        rendered += 1;
      });
      if (!rendered) return;
      nearbyEventsStatus.textContent = 'Showing published events assigned to ' + city + '. Dates and availability should be confirmed on each event page.';
      nearbyEvents.hidden = false;
    }

    function loadNearbyEvents(city) {
      if (!nearbyEvents) return Promise.resolve();
      var endpoint = sameOriginUrl(window.BrandDadFinder.endpoint);
      if (!endpoint) return Promise.resolve();
      endpoint.searchParams.set('location', city);
      endpoint.searchParams.set('type', 'events');
      return fetch(endpoint.toString(), { method: 'GET', credentials: 'same-origin', headers: { Accept: 'application/json' } })
        .then(function (response) { if (!response.ok) throw new Error('events_failed'); return response.json(); })
        .then(function (payload) { renderNearbyEvents(Array.isArray(payload.results) ? payload.results : [], city); })
        .catch(function () { nearbyEvents.hidden = true; });
    }

    function prefillDetectedCity(city) {
      if (!quickLocation || quickLocation.value) return;
      var normalizedCity = city.toLocaleLowerCase();
      var options = Array.prototype.slice.call(quickLocation.options || []);
      var matchingOption = options.find(function (option) {
        var label = String(option.textContent || '').trim().toLocaleLowerCase();
        return label === normalizedCity || label.indexOf(normalizedCity + ',') === 0;
      });
      if (matchingOption) quickLocation.value = matchingOption.value;
    }

    var controller = typeof AbortController === 'function' ? new AbortController() : null;
    var timeout = window.setTimeout(function () { if (controller) controller.abort(); }, 4500);
    var geoEndpoint = sameOriginUrl(window.BrandDadFinder.geoEndpoint);
    if (!geoEndpoint) {
      nearbyPrompt('We could not reliably identify your city. Choose a location instead; unrelated listings will remain hidden.');
      return;
    }
    fetch(geoEndpoint.toString(), {
      method: 'GET',
      credentials: 'same-origin',
      signal: controller ? controller.signal : undefined,
      headers: { Accept: 'application/json' }
    })
      .then(function (response) { if (!response.ok) throw new Error('geo_failed'); return response.json(); })
      .then(function (geo) {
        var city = String(geo && geo.city || '').trim().replace(/[^\p{L}\p{M} .'-]/gu, '').slice(0, 80);
        if (!city) throw new Error('city_missing');
        prefillDetectedCity(city);
        var endpoint = sameOriginUrl(window.BrandDadFinder.endpoint);
        if (!endpoint) throw new Error('endpoint_invalid');
        endpoint.searchParams.set('location', city);
        endpoint.searchParams.set('type', 'businesses');
        nearbyStatus.textContent = 'Looking for published businesses in ' + city + '…';
        var businessesRequest = fetch(endpoint.toString(), { method: 'GET', credentials: 'same-origin', headers: { Accept: 'application/json' } })
          .then(function (response) { if (!response.ok) throw new Error('nearby_failed'); return response.json(); })
          .then(function (payload) { renderNearby(Array.isArray(payload.results) ? payload.results : [], city); });
        return Promise.all([businessesRequest, loadNearbyEvents(city)]);
      })
      .catch(function () {
        nearbyPrompt('We could not reliably identify your city. Choose a location instead; unrelated listings will remain hidden.');
      })
      .finally(function () { window.clearTimeout(timeout); });
  }

  var form = document.querySelector('[data-bdd-finder]');
  var status = document.querySelector('[data-bdd-finder-status]');
  var results = document.querySelector('[data-bdd-finder-results]');
  if (!form || !status || !results || !window.BrandDadFinder) return;

  function element(name, className, text) {
    var node = document.createElement(name);
    if (className) node.className = className;
    if (typeof text === 'string') node.textContent = text;
    return node;
  }

  function render(items, message) {
    results.replaceChildren();
    if (!items.length) {
      status.textContent = message || 'No published listings matched. Try a broader search.';
      var browse = element('a', 'bdd-button bdd-button--secondary', 'Browse all businesses');
      var browseTarget = sameOriginUrl(window.BrandDadFinder.browseUrl);
      if (browseTarget) browse.href = browseTarget.href;
      else return;
      results.appendChild(browse);
      return;
    }

    status.textContent = items.length + ' published listing' + (items.length === 1 ? '' : 's') + ' found.';
    items.forEach(function (item) {
      var card = element('article', 'bdd-finder-card');
      if (item.image) {
        var image = element('img');
        image.src = item.image;
        image.alt = '';
        image.loading = 'lazy';
        card.appendChild(image);
      }
      var body = element('div', 'bdd-finder-card__body');
      body.appendChild(element('h3', '', item.title || 'Published listing'));
      if (item.type) body.appendChild(element('small', '', item.type));
      if (Array.isArray(item.categories) && item.categories.length) body.appendChild(element('small', '', item.categories.join(' · ')));
      if (Array.isArray(item.locations) && item.locations.length) body.appendChild(element('small', '', item.locations.join(' · ')));
      if (item.scope && item.scope !== 'physical') body.appendChild(element('small', 'bdd-scope-badge', String(item.scope).replace('-', ' ')));
      if (item.excerpt) body.appendChild(element('p', '', item.excerpt));
      var link = element('a', '', 'View profile →');
      var profileUrl = sameOriginUrl(item.url);
      if (!profileUrl) return;
      link.href = profileUrl.href;
      body.appendChild(link);
      card.appendChild(body);
      results.appendChild(card);
    });
  }

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    var data = new FormData(form);
    var q = String(data.get('q') || '').trim().slice(0, 80);
    var location = String(data.get('location') || '').trim().slice(0, 80);
    var type = String(data.get('type') || '').trim().slice(0, 24);
    if (!q && !location) {
      status.textContent = 'Enter a service, business, or location.';
      return;
    }

    status.textContent = 'Searching published listings…';
    results.replaceChildren();
    var url = sameOriginUrl(window.BrandDadFinder.endpoint);
    if (!url) {
      status.textContent = 'The instant finder is temporarily unavailable. Use the location-first Directory search.';
      return;
    }
    if (q) url.searchParams.set('q', q);
    if (location) url.searchParams.set('location', location);
    if (type) url.searchParams.set('type', type);

    fetch(url.toString(), { method: 'GET', credentials: 'same-origin', headers: { Accept: 'application/json' } })
      .then(function (response) { if (!response.ok) throw new Error('request_failed'); return response.json(); })
      .then(function (payload) { render(Array.isArray(payload.results) ? payload.results : [], payload.message || ''); })
      .catch(function () {
        status.textContent = 'The instant finder is temporarily unavailable. Traditional Directory search still works.';
        var browse = element('a', 'bdd-button bdd-button--secondary', 'Use Directory search');
        var browseTarget = sameOriginUrl(window.BrandDadFinder.browseUrl);
        if (browseTarget) {
          browse.href = browseTarget.href;
          results.appendChild(browse);
        }
      });
  });
}());
