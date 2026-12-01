(function () {
  'use strict';

  var config = window.BrandDadLocationCategoryData;
  var form = document.querySelector('[data-bdd-global-picker]');
  if (!config || !form || !config.locationRestUrl || !config.browseUrl) return;

  var country = form.querySelector('[data-bdd-country]');
  var region = form.querySelector('[data-bdd-region]');
  var city = form.querySelector('[data-bdd-city]');
  var category = form.querySelector('[data-bdd-category]');
  var submit = form.querySelector('[data-bdd-submit]');
  var status = form.querySelector('[data-bdd-status]');
  var progress = form.querySelector('[data-bdd-progress]');
  var steps = Array.prototype.slice.call(form.querySelectorAll('[data-bdd-step]'));
  var terms = {};
  var cityIds = [];

  function addOption(select, value, label) {
    var option = document.createElement('option');
    option.value = String(value);
    option.textContent = label;
    select.appendChild(option);
  }

  function reset(select, label) {
    while (select.options.length) select.remove(0);
    addOption(select, '', label);
    select.disabled = true;
  }

  function setStep(active) {
    steps.forEach(function (step) {
      var number = parseInt(step.getAttribute('data-bdd-step'), 10) || 0;
      step.setAttribute('data-state', number < active ? 'complete' : (number === active ? 'active' : 'waiting'));
    });
    if (progress) progress.style.width = Math.max(25, Math.min(100, active * 25)) + '%';
  }

  function safeLocalUrl(value) {
    try {
      var url = new URL(value, window.location.origin);
      return url.origin === window.location.origin ? url : null;
    } catch (error) {
      return null;
    }
  }

  function readAvailableCities() {
    var found = {};
    document.querySelectorAll('#bds-facet-browse a[href*="in_loc="]').forEach(function (link) {
      var url = safeLocalUrl(link.href);
      var id = url ? parseInt(url.searchParams.get('in_loc'), 10) || 0 : 0;
      var labelNode = link.querySelector('span');
      var label = (labelNode ? labelNode.textContent : link.textContent || '').trim();
      if (id && label) found[id] = label;
    });
    cityIds = Object.keys(found).map(function (id) { return parseInt(id, 10); });
    return found;
  }

  function fetchTerms(ids, depth) {
    var missing = ids.filter(function (id) { return id > 0 && !terms[id]; });
    if (!missing.length || depth > 5) return Promise.resolve();
    var safeEndpoint = safeLocalUrl(config.locationRestUrl);
    if (!safeEndpoint) return Promise.reject(new Error('Invalid location endpoint'));
    var url = new URL(safeEndpoint.href);
    url.searchParams.set('include', missing.slice(0, 100).join(','));
    url.searchParams.set('per_page', String(Math.min(missing.length, 100)));
    url.searchParams.set('_fields', 'id,name,parent');
    return fetch(url.href, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
      .then(function (response) { if (!response.ok) throw new Error('Location request failed'); return response.json(); })
      .then(function (items) {
        var parents = [];
        (Array.isArray(items) ? items : []).forEach(function (item) {
          var id = parseInt(item.id, 10) || 0;
          if (!id) return;
          terms[id] = { id: id, name: String(item.name || ''), parent: parseInt(item.parent, 10) || 0 };
          if (terms[id].parent && !terms[terms[id].parent]) parents.push(terms[id].parent);
        });
        return parents.length ? fetchTerms(parents, depth + 1) : undefined;
      });
  }

  function pathFor(term) {
    var path = [];
    var current = term;
    var seen = {};
    while (current && !seen[current.id] && path.length < 6) {
      seen[current.id] = true;
      path.unshift(current);
      current = current.parent ? terms[current.parent] : null;
    }
    return path;
  }

  function escapeRegex(value) {
    return String(value).replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
  }

  function loadCategories(locationId, cityName) {
    reset(category, 'Loading categories…');
    submit.disabled = true;
    status.textContent = 'Checking what is available in ' + cityName + '…';
    var safeBrowse = safeLocalUrl(config.browseUrl);
    if (!safeBrowse) {
      reset(category, 'Choose a category');
      status.textContent = 'Categories could not be loaded. Refresh the page to retry.';
      return;
    }
    var url = new URL(safeBrowse.href);
    url.searchParams.set('in_loc', String(locationId));
    fetch(url.href, { credentials: 'same-origin', headers: { Accept: 'text/html' } })
      .then(function (response) { if (!response.ok) throw new Error('Category request failed'); return response.text(); })
      .then(function (html) {
        var doc = new DOMParser().parseFromString(html, 'text/html');
        var found = {};
        doc.querySelectorAll('a[href*="in_cat="][href*="in_loc="]').forEach(function (link) {
          var target = safeLocalUrl(link.href);
          var targetLocation = target ? parseInt(target.searchParams.get('in_loc'), 10) || 0 : 0;
          var categoryId = target ? parseInt(target.searchParams.get('in_cat'), 10) || 0 : 0;
          var label = (link.textContent || '').trim().replace(new RegExp('\\s+in\\s+' + escapeRegex(cityName) + '$', 'i'), '');
          if (target && targetLocation === locationId && categoryId && label) found[target.href] = label;
        });
        reset(category, 'Choose a category');
        Object.keys(found).sort(function (a, b) { return found[a].localeCompare(found[b]); }).forEach(function (href) {
          addOption(category, href, found[href]);
        });
        category.disabled = category.options.length < 2;
        setStep(4);
        status.textContent = category.disabled ? 'No published categories are available in ' + cityName + ' yet.' : 'Only categories available in ' + cityName + ' are shown.';
      })
      .catch(function () {
        reset(category, 'Choose a category');
        status.textContent = 'Categories could not be loaded. Choose the city again to retry.';
      });
  }

  function initialize() {
    var cityLabels = readAvailableCities();
    if (!cityIds.length) {
      status.textContent = 'No location-based listings are available yet.';
      return;
    }
    fetchTerms(cityIds, 0).then(function () {
      var paths = cityIds.map(function (id) { return terms[id] ? pathFor(terms[id]) : []; }).filter(function (path) { return path.length; });
      var countries = {};
      paths.forEach(function (path) { if (path[0]) countries[path[0].id] = path[0]; });
      Object.keys(countries).map(function (id) { return countries[id]; }).sort(function (a, b) { return a.name.localeCompare(b.name); }).forEach(function (term) { addOption(country, term.id, term.name); });
      country.disabled = country.options.length < 2;
      setStep(1);
      status.textContent = country.disabled ? 'No location-based listings are available yet.' : 'Start by choosing a country.';

      country.addEventListener('change', function () {
        reset(region, 'Choose a state or region'); reset(city, 'Choose a city'); reset(category, 'Choose a category'); submit.disabled = true;
        var countryId = parseInt(country.value, 10) || 0;
        if (!countryId) return setStep(1);
        var regions = {};
        paths.forEach(function (path) {
          if (!path[0] || path[0].id !== countryId || path.length < 3) return;
          var key = path[1].name.toLocaleLowerCase();
          if (!regions[key]) regions[key] = { name: path[1].name, ids: [] };
          if (regions[key].ids.indexOf(path[1].id) < 0) regions[key].ids.push(path[1].id);
        });
        var regionList = Object.keys(regions).map(function (key) { return regions[key]; }).sort(function (a, b) { return a.name.localeCompare(b.name); });
        regionList.forEach(function (term) { addOption(region, term.ids.join(','), term.name); });
        region.disabled = !regionList.length;
        if (regionList.length) { setStep(2); status.textContent = 'Now choose a state or region.'; return; }
        paths.filter(function (path) { return path[0] && path[0].id === countryId; }).forEach(function (path) { var term = path[path.length - 1]; addOption(city, term.id, cityLabels[term.id] || term.name); });
        city.disabled = city.options.length < 2; setStep(3); status.textContent = 'Now choose a city.';
      });

      region.addEventListener('change', function () {
        reset(city, 'Choose a city'); reset(category, 'Choose a category'); submit.disabled = true;
        var countryId = parseInt(country.value, 10) || 0;
        var regionIds = String(region.value || '').split(',').map(function (id) { return parseInt(id, 10) || 0; }).filter(Boolean);
        if (!countryId || !regionIds.length) return setStep(2);
        paths.filter(function (path) { return path[0] && path[0].id === countryId && path[1] && regionIds.indexOf(path[1].id) >= 0; }).forEach(function (path) { var term = path[path.length - 1]; addOption(city, term.id, cityLabels[term.id] || term.name); });
        city.disabled = city.options.length < 2; setStep(3); status.textContent = 'Now choose a city.';
      });

      city.addEventListener('change', function () {
        var locationId = parseInt(city.value, 10) || 0;
        var cityName = city.options[city.selectedIndex] ? city.options[city.selectedIndex].textContent : '';
        if (locationId && cityName) loadCategories(locationId, cityName);
        else { reset(category, 'Choose a category'); submit.disabled = true; setStep(3); }
      });
    }).catch(function () { status.textContent = 'Locations could not be loaded. Refresh the page to retry.'; });
  }

  category.addEventListener('change', function () { submit.disabled = !safeLocalUrl(category.value); setStep(category.value ? 5 : 4); });
  form.addEventListener('submit', function (event) { event.preventDefault(); var target = safeLocalUrl(category.value); if (target) window.location.assign(target.href); });
  initialize();
})();
