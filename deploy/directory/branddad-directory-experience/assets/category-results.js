(function () {
  'use strict';

  var config = window.BrandDadCategoryData;
  if (!config || !config.restUrl || !config.categoryId) return;

  var locationsSection = document.getElementById('bdd-category-locations');
  if (!locationsSection) return;
  var emptyState = locationsSection.querySelector('[data-bdd-category-empty]');

  function setEmptyState(visible) {
    if (emptyState) emptyState.hidden = !visible;
  }

  function setLocationStatus(message) {
    var status = locationsSection.querySelector('[data-bdd-location-status]');
    if (status) status.textContent = message;
  }

  setEmptyState(false);

  function text(value) {
    var decoder = document.createElement('textarea');
    decoder.innerHTML = String(value || '');
    return decoder.value;
  }

  function safeLocalUrl(value) {
    try {
      var url = new URL(value, window.location.origin);
      return url.origin === window.location.origin ? url.href : '';
    } catch (error) {
      return '';
    }
  }

  function fetchLocationHierarchy(ids, terms, depth) {
    var missing = ids.filter(function (id) { return id > 0 && !terms[id]; });
    if (!missing.length || depth > 5) return Promise.resolve(terms);
    var safeTermsUrl = safeLocalUrl(config.locationRestUrl);
    if (!safeTermsUrl) return Promise.reject(new Error('Invalid location endpoint'));
    var termsUrl = new URL(safeTermsUrl);
    termsUrl.searchParams.set('include', missing.slice(0, 100).join(','));
    termsUrl.searchParams.set('per_page', String(Math.min(missing.length, 100)));
    termsUrl.searchParams.set('_fields', 'id,name,parent');
    return fetch(termsUrl.href, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
      .then(function (response) { if (!response.ok) throw new Error('Location request failed'); return response.json(); })
      .then(function (batch) {
        var parents = [];
        (Array.isArray(batch) ? batch : []).forEach(function (term) {
          var id = parseInt(term.id, 10);
          if (!id) return;
          terms[id] = { id: id, name: text(term.name), parent: parseInt(term.parent, 10) || 0 };
          if (terms[id].parent && !terms[terms[id].parent]) parents.push(terms[id].parent);
        });
        return parents.length ? fetchLocationHierarchy(parents, terms, depth + 1) : terms;
      });
  }

  function termPath(term, terms) {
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

  function addOption(select, value, label) {
    var option = document.createElement('option');
    option.value = String(value);
    option.textContent = label;
    select.appendChild(option);
  }

  function resetSelect(select, label) {
    while (select.options.length) select.remove(0);
    addOption(select, '', label);
    select.disabled = true;
  }

  function normalizedName(value) {
    return text(value).trim().toLocaleLowerCase();
  }

  function addUniqueTermOptions(select, terms) {
    var seen = {};
    terms.forEach(function (term) {
      var key = normalizedName(term && term.name);
      if (!term || !term.id || !key || seen[key]) return;
      seen[key] = true;
      addOption(select, term.id, term.name);
    });
  }

  function fetchBusinessTypes() {
    var parent = { id: parseInt(config.categoryId, 10), name: 'All ' + text(config.categoryName) };
    if (!config.categoryRestUrl) return Promise.resolve([parent]);
    var safeCategoryUrl = safeLocalUrl(config.categoryRestUrl);
    if (!safeCategoryUrl) return Promise.resolve([parent]);
    var url = new URL(safeCategoryUrl);
    url.searchParams.set('parent', String(config.categoryId));
    url.searchParams.set('hide_empty', 'true');
    url.searchParams.set('per_page', '100');
    url.searchParams.set('_fields', 'id,name');
    return fetch(url.href, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
      .then(function (response) { if (!response.ok) throw new Error('Category request failed'); return response.json(); })
      .then(function (terms) {
        var children = (Array.isArray(terms) ? terms : []).map(function (term) {
          return { id: parseInt(term.id, 10) || 0, name: text(term.name) };
        }).filter(function (term) { return term.id > 0; });
        children.sort(function (a, b) { return a.name.localeCompare(b.name); });
        return [parent].concat(children);
      })
      .catch(function () { return [parent]; });
  }

  function fetchPublishedRecords(baseUrl, page, collected) {
    var pageNumber = Math.max(1, parseInt(page, 10) || 1);
    var records = Array.isArray(collected) ? collected : [];
    if (pageNumber > 5) return Promise.resolve(records);
    var url = new URL(baseUrl.href);
    url.searchParams.set('page', String(pageNumber));
    return fetch(url.href, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
      .then(function (response) {
        if (!response.ok) throw new Error('Category request failed');
        var totalPages = Math.max(1, Math.min(5, parseInt(response.headers.get('X-WP-TotalPages'), 10) || 1));
        return response.json().then(function (batch) {
          var items = Array.isArray(batch) ? batch : [];
          var next = records.concat(items);
          return pageNumber < totalPages
            ? fetchPublishedRecords(baseUrl, pageNumber + 1, next)
            : next;
        });
      });
  }

  function buildLocationPicker(counts, terms, records, businessTypes) {
    var form = locationsSection.querySelector('[data-bdd-location-picker]');
    if (!form) return;
    var countrySelect = form.querySelector('[data-bdd-country]');
    var regionSelect = form.querySelector('[data-bdd-region]');
    var citySelect = form.querySelector('[data-bdd-city]');
    var businessSelect = form.querySelector('[data-bdd-business-type]');
    var status = form.querySelector('[data-bdd-location-status]');
    var progress = form.querySelector('[data-bdd-progress]');
    var steps = Array.prototype.slice.call(form.querySelectorAll('[data-bdd-step]'));
    var paths = Object.keys(counts).map(function (id) { return terms[id] ? termPath(terms[id], terms) : []; }).filter(function (path) { return path.length; });
    var leafPaths = paths.filter(function (path) {
      var leaf = path[path.length - 1];
      return !paths.some(function (other) { return other.length > path.length && other.some(function (item) { return item.id === leaf.id; }); });
    });

    function uniqueAt(index, predicate) {
      var found = {};
      leafPaths.forEach(function (path) {
        if (!predicate(path) || !path[index]) return;
        var key = normalizedName(path[index].name);
        if (!found[key]) found[key] = path[index];
      });
      return Object.keys(found).map(function (key) { return found[key]; }).sort(function (a, b) { return a.name.localeCompare(b.name); });
    }

    function updateSteps(activeStep) {
      steps.forEach(function (step) {
        var number = parseInt(step.getAttribute('data-bdd-step'), 10) || 0;
        step.setAttribute('data-state', number < activeStep ? 'complete' : (number === activeStep ? 'active' : 'waiting'));
      });
      if (progress) progress.style.width = Math.min(100, Math.max(25, activeStep * 25)) + '%';
    }

    var countries = uniqueAt(0, function () { return true; });
    addUniqueTermOptions(countrySelect, countries);
    countrySelect.disabled = !countries.length;
    setEmptyState(!countries.length);
    updateSteps(1);
    status.textContent = countries.length ? 'Choose a country, state or region, city, and then a business type. Results stay hidden until the choices are complete.' : 'No categorized locations are available yet.';

    var selectedLocationId = 0;
    var selectedLocationName = '';

    function availableBusinessTypes(locationId) {
      var available = {};
      records.forEach(function (record) {
        var locationIds = Array.isArray(record['at_biz_dir-location']) ? record['at_biz_dir-location'] : [];
        var categoryIds = Array.isArray(record['at_biz_dir-category']) ? record['at_biz_dir-category'] : [];
        var isLocal = locationIds.some(function (id) { return (parseInt(id, 10) || 0) === locationId; });
        if (!isLocal) return;
        categoryIds.forEach(function (id) {
          id = parseInt(id, 10) || 0;
          if (id > 0) available[id] = true;
        });
      });
      return businessTypes.filter(function (businessType, index) {
        return index === 0 || available[businessType.id];
      });
    }

    function enableBusinessTypes(locationId, locationName) {
      selectedLocationId = locationId;
      selectedLocationName = locationName;
      resetSelect(businessSelect, 'Choose a business type');
      availableBusinessTypes(locationId).forEach(function (businessType) {
        addOption(businessSelect, businessType.id, businessType.name);
      });
      businessSelect.disabled = businessSelect.options.length < 2;
      status.textContent = businessSelect.disabled
        ? 'No published ' + text(config.categoryName) + ' matches are available in ' + locationName + ' yet.'
        : 'Now choose from the ' + text(config.categoryName) + ' types available in ' + locationName + '.';
      updateSteps(4);
    }

    countrySelect.addEventListener('change', function () {
      resetSelect(regionSelect, 'Choose a state or region');
      resetSelect(citySelect, 'Choose a city');
      resetSelect(businessSelect, 'Choose a business type');
      var countryId = parseInt(countrySelect.value, 10) || 0;
      if (!countryId) return;
      var regions = uniqueAt(1, function (path) { return path[0] && path[0].id === countryId && path.length >= 3; });
      addUniqueTermOptions(regionSelect, regions);
      regionSelect.disabled = !regions.length;
      updateSteps(regions.length ? 2 : 3);
      if (!regions.length) {
        var cities = leafPaths.filter(function (path) { return path[0] && path[0].id === countryId && path.length > 1; });
        addUniqueTermOptions(citySelect, cities.map(function (path) { return path[path.length - 1]; }));
        citySelect.disabled = !cities.length;
        if (!cities.length) enableBusinessTypes(countryId, countrySelect.options[countrySelect.selectedIndex].text);
      }
    });

    regionSelect.addEventListener('change', function () {
      resetSelect(citySelect, 'Choose a city');
      resetSelect(businessSelect, 'Choose a business type');
      var countryId = parseInt(countrySelect.value, 10) || 0;
      var regionId = parseInt(regionSelect.value, 10) || 0;
      if (!countryId || !regionId) return;
      var selectedRegionName = normalizedName(regionSelect.options[regionSelect.selectedIndex].text);
      var cities = leafPaths.filter(function (path) { return path[0] && path[0].id === countryId && path[1] && (path[1].id === regionId || normalizedName(path[1].name) === selectedRegionName); });
      addUniqueTermOptions(citySelect, cities.map(function (path) { return path[path.length - 1]; }));
      citySelect.disabled = !cities.length;
      updateSteps(cities.length ? 3 : 4);
      if (!cities.length) enableBusinessTypes(regionId, regionSelect.options[regionSelect.selectedIndex].text);
    });

    citySelect.addEventListener('change', function () {
      if (citySelect.value) {
        enableBusinessTypes(parseInt(citySelect.value, 10) || 0, citySelect.options[citySelect.selectedIndex].text);
      } else {
        updateSteps(3);
        resetSelect(businessSelect, 'Choose a business type');
      }
    });
    businessSelect.addEventListener('change', function () {
      var categoryId = parseInt(businessSelect.value, 10) || 0;
      if (!selectedLocationId || !categoryId) return;
      status.textContent = 'Opening ' + text(config.categoryName) + ' matches in ' + selectedLocationName + '…';
      var target = new URL(config.searchUrl, window.location.origin);
      if (target.origin !== window.location.origin) return;
      target.searchParams.set('in_cat', String(categoryId));
      target.searchParams.set('in_loc', String(selectedLocationId));
      if (config.directoryType) target.searchParams.set('directory_type', String(config.directoryType));
      window.location.assign(target.href);
    });
  }

  function buildApiLocationCards(records) {
    var counts = {};
    records.forEach(function (record) {
      var locationIds = record['at_biz_dir-location'];
      if (!Array.isArray(locationIds)) return;
      locationIds.forEach(function (id) {
        id = parseInt(id, 10);
        if (id > 0) counts[id] = (counts[id] || 0) + 1;
      });
    });

    (Array.isArray(config.locationIds) ? config.locationIds : []).forEach(function (id) {
      id = parseInt(id, 10);
      if (id > 0 && !counts[id]) counts[id] = 1;
    });

    Array.prototype.slice.call(document.querySelectorAll('a[href*="in_cat=' + encodeURIComponent(config.categoryId) + '"][href*="in_loc="]')).forEach(function (link) {
      var href = safeLocalUrl(link.href);
      if (!href) return;
      var locationId = parseInt(new URL(href).searchParams.get('in_loc'), 10) || 0;
      if (locationId > 0 && !counts[locationId]) counts[locationId] = 1;
    });

    var ids = Object.keys(counts);
    if (!ids.length || !config.locationRestUrl || !config.searchUrl) {
      setEmptyState(true);
      setLocationStatus('No categorized locations are available yet.');
      return Promise.resolve();
    }

    return Promise.all([
      fetchLocationHierarchy(ids.map(function (id) { return parseInt(id, 10); }), {}, 0),
      fetchBusinessTypes()
    ]).then(function (values) { buildLocationPicker(counts, values[0], records, values[1]); });
  }

  var safeRestUrl = safeLocalUrl(config.restUrl);
  if (!safeRestUrl) return;
  var url = new URL(safeRestUrl);
  url.searchParams.set('per_page', '100');
  url.searchParams.set('at_biz_dir-category', String(config.categoryId));
  url.searchParams.set('_fields', 'id,title,link,at_biz_dir-location,at_biz_dir-category');
  fetchPublishedRecords(url, 1, [])
    .then(function (records) { return buildApiLocationCards(records); })
    .catch(function () {
      setEmptyState(false);
      setLocationStatus('Location choices could not load. Please refresh and try again.');
    });
})();
