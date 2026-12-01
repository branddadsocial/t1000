(() => {
  'use strict';

  const initialize = () => {
  const nav = document.querySelector('#directorist-dashboard-nav, .directorist-user-dashboard__nav');
  if (!nav) return false;

  const normalize = (value) => String(value || '').replace(/\s+/g, ' ').trim().toLowerCase();
  const links = [...nav.querySelectorAll('a')];
  const findTab = (label) => links.find((link) => normalize(link.textContent).startsWith(normalize(label)));
  const activate = (label) => {
    const target = findTab(label);
    if (!target) return false;
    target.click();
    const content = document.querySelector('.directorist-dashboard-mylistings-js, .directorist-dashboard-contents');
    if (content) content.scrollIntoView({ behavior: 'smooth', block: 'start' });
    return true;
  };

  const hub = document.createElement('section');
  hub.className = 'bdd-dashboard-hub';
  hub.setAttribute('aria-labelledby', 'bdd-dashboard-hub-title');

  const intro = document.createElement('div');
  intro.className = 'bdd-dashboard-hub__intro';
  const eyebrow = document.createElement('p');
  eyebrow.className = 'bdd-eyebrow';
  eyebrow.textContent = 'Business command center';
  const title = document.createElement('h1');
  title.id = 'bdd-dashboard-hub-title';
  title.textContent = 'Manage your Directory presence';
  const description = document.createElement('p');
  description.textContent = 'Use the account-scoped Directorist tools available below. This dashboard shows real account data and does not estimate activity or invent metrics.';
  intro.append(eyebrow, title, description);

  const actions = document.createElement('nav');
  actions.className = 'bdd-dashboard-hub__actions';
  actions.setAttribute('aria-label', 'Business dashboard shortcuts');
  const items = [
    ['Overview', 'My Listings'],
    ['My Listings', 'My Listings'],
    ['Inquiries & Quotes', 'Enquiries'],
    ['Analytics', 'Social Analytics'],
    ['Settings', 'Preferences'],
  ];
  items.forEach(([label, tab]) => {
    if (!findTab(tab)) return;
    const button = document.createElement('button');
    button.type = 'button';
    button.textContent = label;
    button.addEventListener('click', () => activate(tab));
    actions.appendChild(button);
  });
  const studio = document.createElement('a');
  studio.href = `${window.location.origin}/select-your-plan/#bdd-studio-title`;
  studio.textContent = 'Listing Studio';
  const membership = document.createElement('a');
  membership.href = `${window.location.origin}/select-your-plan/`;
  membership.textContent = 'Membership';
  actions.insertBefore(studio, actions.children[2]);
  actions.appendChild(membership);
  hub.append(intro, actions);

  const summary = document.createElement('dl');
  summary.className = 'bdd-dashboard-summary';
  const realCounts = [
    ['Visible listing rows', document.querySelectorAll('.directorist-dashboard-mylistings-js tbody tr, .directorist-dashboard-listings-tbody tr').length],
    ['Visible inquiry rows', document.querySelectorAll('.directorist-enquiry-list tbody tr, .directorist-invoice-list tbody tr').length],
  ];
  realCounts.forEach(([label, count]) => {
    const item = document.createElement('div');
    const term = document.createElement('dt');
    const value = document.createElement('dd');
    term.textContent = label;
    value.textContent = count ? String(count) : 'None shown';
    item.append(term, value);
    summary.appendChild(item);
  });
  const note = document.createElement('p');
  note.className = 'bdd-dashboard-summary__note';
  note.textContent = 'These counts reflect rows currently rendered for your signed-in account. Views and contact clicks appear only when the connected analytics system supplies them.';
  hub.append(summary, note);

  nav.parentElement.insertBefore(hub, nav);

  const leadStudio = document.createElement('section');
  leadStudio.className = 'bdd-lead-studio';
  leadStudio.setAttribute('aria-labelledby', 'bdd-lead-studio-title');
  const leadIntro = document.createElement('div');
  const leadTitle = document.createElement('h2');
  leadTitle.id = 'bdd-lead-studio-title';
  leadTitle.textContent = 'Inquiry & Quote Draft Assistant';
  const leadCopy = document.createElement('p');
  leadCopy.textContent = 'Turn an inquiry into a clear response, follow-up questions, and a WhatsApp-ready draft. Nothing is sent or saved automatically.';
  leadIntro.append(leadTitle, leadCopy);

  const leadForm = document.createElement('form');
  leadForm.className = 'bdd-lead-studio__form';
  const fields = [
    ['Customer name', 'customer', 80, 'text'],
    ['Service requested', 'service', 140, 'text'],
    ['Inquiry details', 'details', 1200, 'textarea'],
    ['Budget or pricing notes', 'budget', 180, 'text'],
    ['Timing or deadline', 'timing', 180, 'text'],
  ];
  const inputs = {};
  fields.forEach(([labelText, name, maxLength, type]) => {
    const label = document.createElement('label');
    label.textContent = labelText;
    const input = document.createElement(type === 'textarea' ? 'textarea' : 'input');
    if (type !== 'textarea') input.type = 'text';
    input.name = name;
    input.maxLength = maxLength;
    input.autocomplete = 'off';
    label.appendChild(input);
    leadForm.appendChild(label);
    inputs[name] = input;
  });
  const statusLabel = document.createElement('label');
  statusLabel.textContent = 'Lead status (working view only)';
  const statusSelect = document.createElement('select');
  ['New', 'Contacted', 'Quoted', 'In Progress', 'Won', 'Lost', 'Closed'].forEach((status) => {
    const option = document.createElement('option');
    option.value = status;
    option.textContent = status;
    statusSelect.appendChild(option);
  });
  statusLabel.appendChild(statusSelect);
  leadForm.appendChild(statusLabel);
  const leadActions = document.createElement('div');
  leadActions.className = 'bdd-lead-studio__actions';
  const generate = document.createElement('button');
  generate.type = 'submit';
  generate.textContent = 'Prepare response drafts';
  const copyDraft = document.createElement('button');
  copyDraft.type = 'button';
  copyDraft.textContent = 'Copy WhatsApp draft';
  copyDraft.disabled = true;
  leadActions.append(generate, copyDraft);
  leadForm.appendChild(leadActions);

  const results = document.createElement('div');
  results.className = 'bdd-lead-studio__results';
  results.hidden = true;
  const responseHeading = document.createElement('h3');
  responseHeading.textContent = 'Suggested response';
  const responseText = document.createElement('pre');
  const questionsHeading = document.createElement('h3');
  questionsHeading.textContent = 'Follow-up questions';
  const questionsText = document.createElement('pre');
  const whatsappHeading = document.createElement('h3');
  whatsappHeading.textContent = 'WhatsApp-ready draft';
  const whatsappText = document.createElement('pre');
  const completenessHeading = document.createElement('h3');
  completenessHeading.textContent = 'Inquiry completeness check';
  const completenessText = document.createElement('pre');
  const quoteHeading = document.createElement('h3');
  quoteHeading.textContent = 'Non-binding quote outline';
  const quoteText = document.createElement('pre');
  const statusHeading = document.createElement('h3');
  statusHeading.textContent = 'Working status';
  const statusText = document.createElement('pre');
  results.append(completenessHeading, completenessText, responseHeading, responseText, questionsHeading, questionsText, quoteHeading, quoteText, whatsappHeading, whatsappText, statusHeading, statusText);

  let whatsappDraft = '';
  const clean = (name, fallback = '') => String(inputs[name].value || '').replace(/\s+/g, ' ').trim().slice(0, inputs[name].maxLength) || fallback;
  leadForm.addEventListener('submit', (event) => {
    event.preventDefault();
    const customer = clean('customer', 'there');
    const service = clean('service', 'your requested service');
    const details = clean('details', 'No additional details were provided.');
    const budget = clean('budget', 'To be confirmed after requirements are reviewed.');
    const timing = clean('timing', 'To be confirmed with the customer.');
    const missing = [];
    if (!clean('service')) missing.push('specific service or requested outcome');
    if (details === 'No additional details were provided.') missing.push('scope, measurements, photos, or examples');
    if (!clean('timing')) missing.push('preferred timing or deadline');
    if (!clean('budget')) missing.push('budget range or pricing expectations');
    completenessText.textContent = missing.length ? `Ask for: ${missing.join('; ')}.` : 'The core request, scope, timing, and budget notes are present. Confirm location and contact preferences before sending.';
    responseText.textContent = `Hi ${customer},\n\nThank you for contacting us about ${service}. We reviewed your inquiry: ${details}\n\nBudget/pricing notes: ${budget}\nTiming: ${timing}\n\nThis is a draft, not a binding quote. We will confirm scope, availability, and final pricing with you before work begins.`;
    questionsText.textContent = `1. What result would you like from ${service}?\n2. Are there measurements, photos, links, or examples we should review?\n3. What location or service area applies?\n4. Is ${timing} flexible?\n5. Who should approve the final scope and quote?`;
    quoteText.textContent = `Customer: ${customer}\nRequested service: ${service}\nScope: ${details}\nTiming: ${timing}\nPricing input supplied by business: ${budget}\n\nExclusions/assumptions: To be completed by the business.\nValidity and payment terms: To be completed by the business.\n\nDRAFT ONLY — review scope, taxes, currency, availability, and binding terms before sending.`;
    whatsappDraft = `Hi ${customer}, thanks for your inquiry about ${service}. We can help review the scope. Before we confirm pricing or availability, could you share your desired result, location, useful photos or links, and whether your timing is flexible? Current notes: ${budget}`;
    whatsappText.textContent = whatsappDraft;
    statusText.textContent = `${statusSelect.value} — this status is not saved and does not represent a confirmed conversion.`;
    results.hidden = false;
    copyDraft.disabled = false;
  });
  copyDraft.addEventListener('click', async () => {
    if (!whatsappDraft || !navigator.clipboard) return;
    await navigator.clipboard.writeText(whatsappDraft);
    copyDraft.textContent = 'Copied — review before sending';
  });
  statusSelect.addEventListener('change', () => {
    if (!results.hidden) statusText.textContent = `${statusSelect.value} — this status is not saved and does not represent a confirmed conversion.`;
  });
  leadStudio.append(leadIntro, leadForm, results);
  nav.parentElement.insertBefore(leadStudio, nav);

  const affiliateCards = [...document.querySelectorAll('.branddad-affiliate-card')];
  affiliateCards.forEach((card) => {
    card.hidden = true;
    card.setAttribute('aria-hidden', 'true');
  });
  document.querySelectorAll('.bdpa-card').forEach((card) => {
    card.hidden = true;
    card.setAttribute('aria-hidden', 'true');
  });
  document.body.classList.add('bdd-dashboard-enhanced');
  return true;
  };

  if (initialize()) return;

  let attempts = 0;
  const timer = window.setInterval(() => {
    attempts += 1;
    if (initialize() || attempts >= 80) window.clearInterval(timer);
  }, 250);
})();
