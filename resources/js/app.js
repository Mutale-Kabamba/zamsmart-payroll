import Alpine from 'alpinejs';

window.Alpine = Alpine;
Alpine.start();

/*
 * Phone-friendly tables. Each data table in <main> gets data-label on its cells (from the column
 * headings) and the .zs-stack class; app.css turns rows into cards under 640px.
 * Skipped: tables with data-no-stack, without a <thead>, or with merged header cells.
 */
const ACTION_LABELS = /^(actions?|manage|open|)$/i;

function headingLabels(table) {
    if (table.dataset.noStack !== undefined || table.closest('[data-no-stack]') || !table.tHead) return null;
    const row = table.tHead.rows[table.tHead.rows.length - 1];
    if (!row || [...table.tHead.querySelectorAll('th, td')].some((c) => c.colSpan > 1 || c.rowSpan > 1)) return null;
    return [...row.cells].map((c) => {
        // Ignore glossary "?" buttons and their tooltips inside headings.
        const copy = c.cloneNode(true);
        copy.querySelectorAll('button, [role="tooltip"], .sr-only').forEach((n) => n.remove());
        const text = copy.textContent.replace(/\s+/g, ' ').trim();
        return ACTION_LABELS.test(text) ? '' : text;
    });
}

function labelTable(table) {
    const labels = table.__zsLabels ?? (table.__zsLabels = headingLabels(table));
    if (!labels) return;
    table.classList.add('zs-stack');
    for (const body of table.tBodies) {
        for (const row of body.rows) {
            if (row.cells.length === 1 && row.cells[0].colSpan > 1) continue; // "No results" row
            let col = 0;
            for (const cell of row.cells) {
                if (!cell.hasAttribute('data-label')) cell.setAttribute('data-label', labels[col] ?? '');
                col += cell.colSpan || 1;
            }
        }
    }
}

function stackTables() {
    document.querySelectorAll('main table').forEach(labelTable);
}

let queued = false;
function queueStack() {
    if (queued) return;
    queued = true;
    requestAnimationFrame(() => { queued = false; stackTables(); });
}

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', stackTables);
else stackTables();
document.addEventListener('alpine:initialized', queueStack);

// Rows added later (Alpine x-for, filters) get labels too.
const main = document.querySelector('main');
if (main && 'MutationObserver' in window) {
    new MutationObserver((records) => {
        if (records.some((r) => [...r.addedNodes].some((n) => n.nodeType === 1 && (n.tagName === 'TR' || n.querySelector?.('tr'))))) queueStack();
    }).observe(main, { childList: true, subtree: true });
}
