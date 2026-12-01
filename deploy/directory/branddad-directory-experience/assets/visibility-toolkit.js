(() => {
  'use strict';

  if (window.bddVisibilityToolkitReady) return;
  window.bddVisibilityToolkitReady = true;

  const initialize = () => {
  const form = document.getElementById('bdd-visibility-toolkit');
  if (!form) return false;
  const result = form.querySelector('.bdd-toolkit__result');
  const output = document.getElementById('bdd-toolkit-output');
  const status = document.getElementById('bdd-toolkit-status');
  const copy = document.getElementById('bdd-toolkit-copy');
  const clean = (id, max) => String(document.getElementById(id).value || '').replace(/\s+/g, ' ').trim().slice(0, max);
  let draft = '';

  form.addEventListener('submit', (event) => {
    event.preventDefault();
    const type = clean('bdd-toolkit-type', 20);
    const name = clean('bdd-toolkit-name', 80);
    const facts = clean('bdd-toolkit-facts', 700);
    const audience = clean('bdd-toolkit-audience', 120) || 'the customers who need it';
    const cta = clean('bdd-toolkit-cta', 140) || 'Contact the business for current details and availability.';
    if (!name || !facts) {
      status.textContent = 'Add the business or organization and verified facts before creating a draft.';
      return;
    }
    const templates = {
      introduction: `${name} helps ${audience}. ${facts} ${cta}`,
      offer: `${name} is sharing this offer for ${audience}: ${facts} ${cta} Confirm eligibility, availability, and complete terms before purchase.`,
      review: `Thank you for sharing your experience with ${name}. ${facts} We appreciate the feedback and welcome a direct conversation so we can understand the details and respond appropriately.`,
      event: `${name} invites ${audience} to an upcoming event. ${facts} ${cta} Confirm the date, time, venue, accessibility, and registration details before attending.`,
      job: `${name} is seeking a candidate to support ${audience}. ${facts} ${cta} Verify the employment type, location, compensation terms, requirements, and closing date before applying.`,
      classified: `${name} is offering the following to ${audience}: ${facts} ${cta} Confirm the real price, condition, location, availability, and seller details before making an arrangement.`,
    };
    draft = templates[type] || templates.introduction;
    output.textContent = draft;
    result.hidden = false;
    status.textContent = 'Draft created locally. Review every factual claim before using it.';
  });

  form.addEventListener('reset', () => {
    draft = '';
    result.hidden = true;
    status.textContent = '';
  });

  copy.addEventListener('click', async () => {
    if (!draft) return;
    try {
      await navigator.clipboard.writeText(draft);
      status.textContent = 'Draft copied. Review it again before publishing.';
    } catch (_) {
      status.textContent = 'Copy was blocked. Select the draft manually.';
    }
  });
  return true;
  };

  if (!initialize()) {
    document.addEventListener('DOMContentLoaded', initialize, { once: true });
  }
})();
