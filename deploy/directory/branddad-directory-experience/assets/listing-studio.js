(() => {
  'use strict';

  if (window.bddListingStudioReady) return;
  window.bddListingStudioReady = true;

  const form = document.getElementById('bdd-listing-studio');
  if (!form) return;

  const result = form.querySelector('.bdd-studio__result');
  const byId = (id) => document.getElementById(id);
  const clean = (value, max) => String(value || '').replace(/\s+/g, ' ').trim().slice(0, max);
  const servicesFrom = (value) => clean(value, 400).split(',').map((item) => clean(item, 70)).filter(Boolean).slice(0, 8);
  const sameOriginUrl = (value) => {
    try {
      const url = new URL(value, window.location.origin);
      return url.origin === window.location.origin ? url : null;
    } catch (_) { return null; }
  };
  let copyText = '';

  const setText = (id, value) => { byId(id).textContent = value; };
  const addList = (node, values) => {
    node.replaceChildren();
    values.forEach((value) => {
      const item = document.createElement('li');
      item.textContent = value;
      node.appendChild(item);
    });
  };

  form.addEventListener('submit', (event) => {
    event.preventDefault();

    const name = clean(byId('bdd-studio-name').value, 80);
    const category = clean(byId('bdd-studio-category').value, 60);
    const location = clean(byId('bdd-studio-location').value, 100);
    const services = servicesFrom(byId('bdd-studio-services').value);
    const difference = clean(byId('bdd-studio-difference').value, 300);
    const contact = clean(byId('bdd-studio-contact').value, 80);
    const website = clean(byId('bdd-studio-website').value, 180);
    const hours = clean(byId('bdd-studio-hours').value, 120);
    const hasImages = byId('bdd-studio-images').checked;
    const hasFaqs = byId('bdd-studio-faq-ready').checked;
    if (!name || !category || !location || services.length === 0) {
      byId('bdd-studio-status').textContent = 'Add the business name, category, location, and at least one real service.';
      return;
    }
    const serviceSentence = services.length > 1
      ? `${services.slice(0, -1).join(', ')}, and ${services.at(-1)}`
      : services[0];
    const description = `${name} is a ${category.toLowerCase()} serving ${location}. The business provides ${serviceSentence}.${difference ? ` ${difference}` : ''}`;
    const summary = `${serviceSentence}. Available for customers in ${location}.${contact ? ` Preferred contact: ${contact}.` : ''}`;
    const categories = [category, `${category} services`, location.toLowerCase().includes('online') ? 'Online services' : `Local ${category}`];
    const keywords = [...new Set([name, category, ...services, `${category} in ${location}`, location])].slice(0, 10);
    const seoTitle = clean(`${name} | ${category} in ${location}`, 60);
    const metaDescription = clean(`${name} provides ${serviceSentence} for customers in ${location}. View verified listing details and approved contact options.`, 155);
    const faqs = [
      [`What services does ${name} provide?`, `${name} provides ${serviceSentence}.`],
      [`Where does ${name} serve customers?`, `${name} serves ${location}.`],
      [`How can customers contact ${name}?`, contact || 'Add an approved phone number, email address, website, or booking link before publishing.'],
    ];
    const recommendations = [];
    if (!difference) recommendations.push('Add one factual detail that distinguishes the business.');
    if (!contact) recommendations.push('Add a preferred contact or booking method.');
    if (!website) recommendations.push('Add the official website when the business has one.');
    if (!hours) recommendations.push('Add current opening or availability hours.');
    if (!hasImages) recommendations.push('Add real, current business images or a logo.');
    if (!hasFaqs) recommendations.push('Review and approve useful customer FAQs.');
    if (services.length < 3) recommendations.push('List at least three specific services when accurate.');
    recommendations.push('Confirm the category, location, service area, hours, and contact details agree everywhere in the listing.');
    recommendations.push('Review spelling, claims, prices, and contact details before submitting.');
    const criteria = [name, category, location, services.length >= 1, services.length >= 3, difference, contact, website, hours, hasImages, hasFaqs];
    const score = Math.round((criteria.filter(Boolean).length / criteria.length) * 100);

    setText('bdd-studio-score', `${score}%`);
    setText('bdd-studio-description', description);
    setText('bdd-studio-service-summary', summary);
    setText('bdd-studio-seo-title', seoTitle);
    setText('bdd-studio-meta-description', metaDescription);
    setText('bdd-studio-categories', categories.join(' · '));
    setText('bdd-studio-keywords', keywords.join(' · '));
    const faqNode = byId('bdd-studio-faqs');
    faqNode.replaceChildren();
    faqs.forEach(([question, answer]) => {
      const block = document.createElement('div');
      const strong = document.createElement('strong');
      const paragraph = document.createElement('p');
      strong.textContent = question;
      paragraph.textContent = answer;
      block.append(strong, paragraph);
      faqNode.appendChild(block);
    });
    addList(byId('bdd-studio-recommendations'), recommendations);
    copyText = [`BUSINESS DESCRIPTION\n${description}`, `SERVICE SUMMARY\n${summary}`, `SEO TITLE\n${seoTitle}`, `META DESCRIPTION\n${metaDescription}`, `CATEGORY IDEAS\n${categories.join(', ')}`, `KEYWORDS\n${keywords.join(', ')}`, `FAQS\n${faqs.map(([q, a]) => `${q}\n${a}`).join('\n\n')}`, `IMPROVEMENTS\n${recommendations.map((item) => `- ${item}`).join('\n')}`].join('\n\n');
    result.hidden = false;
    byId('bdd-studio-status').textContent = 'Draft created locally. Review and edit it before publishing.';
    const duplicateNode = byId('bdd-studio-duplicates');
    duplicateNode.replaceChildren();
    const endpoint = sameOriginUrl(window.BrandDadListingStudio && window.BrandDadListingStudio.finderEndpoint);
    if (endpoint) {
      endpoint.searchParams.set('q', name);
      endpoint.searchParams.set('location', location);
      endpoint.searchParams.set('type', 'businesses');
      fetch(endpoint.href, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
        .then((response) => { if (!response.ok) throw new Error('duplicate_check_failed'); return response.json(); })
        .then((payload) => {
          duplicateNode.replaceChildren();
          const matches = Array.isArray(payload.results) ? payload.results.slice(0, 5) : [];
          const close = matches.filter((item) => clean(item.title, 80).toLowerCase().includes(name.toLowerCase()) || name.toLowerCase().includes(clean(item.title, 80).toLowerCase()));
          const text = document.createElement('p');
          text.textContent = close.length ? 'A similar published listing may already exist. Review it before creating a duplicate.' : 'No close published name match was found. This is a warning aid, not proof that no duplicate exists.';
          duplicateNode.appendChild(text);
          close.forEach((item) => {
            const url = sameOriginUrl(item.url);
            if (!url) return;
            const link = document.createElement('a');
            link.href = url.href;
            link.textContent = `Review ${clean(item.title, 80)}`;
            duplicateNode.appendChild(link);
          });
        })
        .catch(() => {
          duplicateNode.textContent = 'The duplicate check is temporarily unavailable. Search the Directory before submitting.';
        });
    } else {
      duplicateNode.textContent = 'Search the Directory for the business name before submitting.';
    }
    result.scrollIntoView({ behavior: 'smooth', block: 'start' });
  });

  form.addEventListener('reset', () => {
    result.hidden = true;
    copyText = '';
    byId('bdd-studio-status').textContent = '';
  });

  byId('bdd-studio-copy').addEventListener('click', async () => {
    if (!copyText) return;
    try {
      await navigator.clipboard.writeText(copyText);
      byId('bdd-studio-status').textContent = 'Draft copied. Paste and edit it in the listing form.';
    } catch (_) {
      byId('bdd-studio-status').textContent = 'Copy was blocked. Select the draft text manually.';
    }
  });
})();
