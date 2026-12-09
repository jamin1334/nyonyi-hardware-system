/* Final action-button cleanup: one Edit/Profile/Delete/Print per record row. */
(function () {
  'use strict';
  const actionNames = /^(edit|profile|delete|print)$/i;
  function labelOf(button) {
    return (button.getAttribute('aria-label') || button.textContent || '').replace(/\s+/g, ' ').trim().match(/^(edit|profile|delete|print)\b/i)?.[1]?.toLowerCase() || '';
  }
  function normalizeRows() {
    document.querySelectorAll('table tbody tr').forEach(row => {
      if (row.querySelector('.empty')) return;
      const buttons = [...row.querySelectorAll('button')].filter(b => actionNames.test(labelOf(b)));
      if (buttons.length < 2) return;
      const selected = new Map();
      buttons.forEach(button => {
        const label = labelOf(button);
        if (!label) return;
        const old = selected.get(label);
        const score = b => (b.hasAttribute('data-hsx-action') ? 4 : 0) + (b.hasAttribute('data-hs-act') ? 3 : 0) + (b.hasAttribute('onclick') ? 1 : 0);
        if (!old || score(button) > score(old)) selected.set(label, button);
      });
      // Reuse the existing buttons so their established event handlers and record IDs survive.
      const cells = [...row.querySelectorAll('td')];
      let actionCell = cells.reverse().find(td => td.querySelector('button') && [...td.querySelectorAll('button')].some(b => labelOf(b)));
      if (!actionCell) return;
      buttons.forEach(b => { if (selected.get(labelOf(b)) !== b) b.remove(); });
      selected.forEach((button, label) => {
        if (button.parentElement !== actionCell) actionCell.appendChild(button);
      });
      // Remove empty duplicate action cells created by previous render overrides.
      [...row.querySelectorAll('td')].forEach(td => {
        if (td === actionCell) return;
        if (td.dataset.hsActionsHead || td.classList.contains('hs-action-set') || td.classList.contains('repair-table-actions')) {
          if (!td.querySelector('button')) td.remove();
        }
      });
    });
  }
  let queued = false;
  function schedule() { if (queued) return; queued = true; requestAnimationFrame(() => { queued = false; try { normalizeRows(); } catch (e) { console.error('Action-button normalization failed', e); } }); }
  const previousRenderAll = window.renderAll;
  if (typeof previousRenderAll === 'function') window.renderAll = function (...args) { const result = previousRenderAll.apply(this, args); schedule(); setTimeout(schedule, 100); return result; };
  document.addEventListener('DOMContentLoaded', () => { schedule(); setTimeout(schedule, 400); setTimeout(schedule, 1200); });
  const observer = new MutationObserver(schedule);
  observer.observe(document.documentElement, { childList: true, subtree: true });
  // Make failures visible and actionable rather than silently swallowing clicks.
  document.addEventListener('click', event => {
    const button = event.target.closest('button');
    if (!button) return;
    const label = labelOf(button);
    if (!label) return;
    if (button.dataset.hsActionErrorBound) return;
    button.dataset.hsActionErrorBound = '1';
    button.addEventListener('click', () => {
      setTimeout(() => {
        if (label === 'edit' && !document.querySelector('#hsActionModal, #hsRecordEditModal, #editModal, .modal.show, [role="dialog"]')) {
          // Existing handlers may navigate or submit instead; only report when no handler exists.
          if (!button.onclick && !button.getAttribute('onclick') && !button.dataset.hsAct && !button.dataset.hsxAction) console.warn('Edit button has no registered action.', button);
        }
      }, 0);
    }, { once: true });
  }, true);
})();
