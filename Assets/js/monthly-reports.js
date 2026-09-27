// Show and encode monthly reports using the same modal styles as inventory.
(() => {
    const api = '/iBHIMS/Api/monthly-reports.php';
    const byId = id => document.getElementById(id);
    let options = null;
    let current = null;
    let busy = false;
    let dirty = false;
    let lastFocus = null;
    const escape = value => String(value ?? '').replace(/[&<>"']/g, char => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'}[char]));

    // Read API errors without showing browser alert boxes.
    async function request(params, body = null) {
        const url = new URL(api, window.location.origin);
        Object.entries(params).forEach(([key, value]) => url.searchParams.set(key, value));
        const response = await fetch(url, body ? {method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({...body, token: options?.token}), cache: 'no-store'} : {cache: 'no-store'});
        let result;
        try { result = await response.json(); } catch { throw new Error('The server did not return a valid report. Please sign in again or ask your administrator to check the setup.'); }
        if (!response.ok || !result.success) throw new Error(result.message || 'Unable to load the report.');
        return result;
    }

    // Put messages beside the form where the action happened.
    function showError(id, message = '') {
        const node = byId(id);
        node.textContent = message;
        node.hidden = !message;
    }

    // Format the selected month without shifting it across time zones.
    function monthLabel(value) {
        const [year, month] = value.split('-').map(Number);
        return new Date(year, month - 1, 1).toLocaleDateString('en-US', {month: 'long', year: 'numeric'});
    }

    // Open a modal and remember which button opened it.
    function openModal(id) {
        lastFocus = document.activeElement;
        byId(id).classList.add('open');
        document.body.classList.add('modal-open');
        byId(id).querySelector('input, select, button')?.focus();
    }

    // Close a modal and restore keyboard focus.
    function closeModal(id, force = false) {
        if (busy && !force) return;
        if (id === 'report-edit-modal' && dirty && !force) {
            byId('report-discard-modal').classList.add('open');
            byId('report-keep-editing').focus();
            return;
        }
        byId(id).classList.remove('open');
        if (!document.querySelector('.modal-overlay.open')) document.body.classList.remove('modal-open');
        lastFocus?.focus();
    }

    // Load only the puroks that the current account is allowed to handle.
    async function loadOptions() {
        options = await request({action: 'options'});
        byId('report-purok').innerHTML = options.puroks.length ? options.puroks.map(p => `<option value="${Number(p.purok_id)}">${escape(p.purok_name)}</option>`).join('') : '<option value="">No assigned purok</option>';
        byId('manageReportPuroks').hidden = !options.can_manage;
        byId('report-entry-program').innerHTML = Object.entries(options.programs).map(([key, p]) => `<option value="${escape(key)}">${escape(p.title)}</option>`).join('');
        showError('report-setup-message');
        updateDestination();
    }

    // Request a purok only for the Barangay report.
    function updateDestination() {
        const barangay = byId('report-destination').value === 'barangay';
        byId('report-purok-field').hidden = !barangay;
        byId('report-purok').disabled = !barangay;
        byId('report-purok').required = barangay;
        byId('report-choice-note').textContent = barangay ? (options?.puroks.length ? 'Show the selected purok’s cover summary and supporting records side by side.' : 'Ask an administrator to add your purok and assign its BHW.') : 'Combine numerical totals across all puroks. Patient names are not included.';
        byId('report-choice-submit').disabled = busy || (barangay && !options?.puroks.length);
    }

    // Build the cover summary from the rows in the supplied report form.
    function coverTable(report, unified) {
        let previousGroup = '';
        let rows = '';
        Object.entries(options.indicators).forEach(([code, [group, label, target]]) => {
            if (group !== previousGroup) { rows += `<tr class="report-group"><td colspan="3">${escape(group)}</td></tr>`; previousGroup = group; }
            const value = report.values[code];
            let display = '';
            if (unified && value) {
                display = Number(value.total).toLocaleString('en-US');
                if (value.encoded_puroks < report.purok_count) display += `<small class="report-small-note">Partial: ${Number(value.encoded_puroks)} / ${Number(report.purok_count)} puroks</small>`;
            } else if (!unified && value !== undefined && value !== null) display = Number(value).toLocaleString('en-US');
            rows += `<tr><td>${escape(label)}</td><td>${escape(target)}</td><td class="number-cell">${display}</td></tr>`;
        });
        return `<article class="table-card"><header class="report-cover-title"><h3>BHW ACCOMPLISHMENT REPORT</h3><p>For the Month of ${escape(monthLabel(report.month))}</p><p>Barangay Magtanggol</p><p>${unified ? 'Muñoz — All Puroks' : escape(report.purok.purok_name)}</p></header><div class="report-scroll"><table class="report-table"><thead><tr><th>Program / Activities</th><th>Target</th><th>Accomplishment / Number</th></tr></thead><tbody>${rows}</tbody></table></div><div class="report-signatures"><span>Prepared by: ${unified ? '____________________' : escape(report.prepared_by || '____________________')}</span><span>Checked by: ____________________</span><span>Approved by: ____________________</span></div></article>`;
    }

    // Show the supporting lists using the headings from the supplied forms.
    function supportingTables(report) {
        return '<div class="report-supporting">' + Object.entries(options.programs).map(([key, p]) => {
            const records = report.details.filter(row => row.program === key);
            const referral = key === 'referrals';
            const rows = records.map(row => `<tr><td>${escape(row.client_name)}</td><td>${escape(row.visit_date ? new Date(row.visit_date + 'T00:00:00').toLocaleDateString('en-US', {month: 'long', day: 'numeric', year: 'numeric'}) : '')}</td><td>${escape(row.service)}</td>${referral ? `<td>${escape(row.referred_to)}</td>` : ''}<td>${escape(row.remarks)}</td></tr>`).join('');
            return `<article class="table-card"><div class="table-card-title">${escape(p.title)}</div><div class="report-scroll"><table class="report-table"><thead><tr><th>${escape(p.name)}</th><th>Date visited</th><th>${escape(p.service)}</th>${referral ? '<th>Referred to</th>' : ''}<th>Remarks</th></tr></thead><tbody>${rows || `<tr><td colspan="${referral ? 5 : 4}" class="table-message">No supporting records encoded.</td></tr>`}</tbody></table></div></article>`;
        }).join('') + '</div>';
    }

    // Display the selected report on the page outside the modal.
    function renderReport(result) {
        current = result;
        const report = result.report;
        const unified = result.destination === 'munoz';
        byId('monthly-report-section').hidden = false;
        byId('monthly-report-title').textContent = unified ? 'Muñoz — Unified Monthly Report' : 'Barangay — ' + report.purok.purok_name;
        byId('monthly-report-context').textContent = 'For the Month of ' + monthLabel(report.month) + (unified ? '' : ' · Assigned BHW: ' + (report.purok.bhw_name || 'Not assigned'));
        byId('encodeMonthlyReport').hidden = unified;
        byId('monthly-report-tables').innerHTML = `<div class="monthly-report-grid${unified ? ' single' : ''}">${coverTable(report, unified)}${unified ? '' : supportingTables(report)}</div>`;
        if (unified) {
            const incomplete = Object.keys(options.indicators).some(code => !report.values[code] || report.values[code].encoded_puroks < report.purok_count);
            byId('monthly-report-notice').textContent = report.purok_count === 0 ? 'No puroks have been configured. An administrator must add the puroks before totals can be consolidated.' : `${report.encoded_reports} of ${report.purok_count} puroks have saved a report. ${incomplete ? 'Some items are incomplete; partial sums are labeled. Review missing entries before submitting.' : 'Every summary item has a number from every purok.'} Blank means not encoded; 0 means a confirmed zero.`;
        } else {
            byId('monthly-report-notice').textContent = report.revision === 0 ? 'No monthly report has been encoded yet. Choose Encode / Edit Report to enter totals and supporting records.' : 'Saved report. Blank means not encoded; 0 means a confirmed zero. Review the totals against the supporting lists before submitting.';
        }
    }

    // Switch between numerical totals and supporting records while editing.
    function selectTab(details) {
        byId('report-totals-panel').hidden = details;
        byId('report-details-panel').hidden = !details;
        ['totals-tab', 'details-tab'].forEach((id, index) => {
            const selected = index === (details ? 1 : 0);
            byId(id).setAttribute('aria-selected', String(selected));
            byId(id).classList.toggle('btn-primary', selected);
            byId(id).classList.toggle('btn-secondary', !selected);
        });
    }

    // Add one supporting record with the fields used by its source form.
    function addEntry(row) {
        const p = options.programs[row.program];
        const card = document.createElement('fieldset');
        card.className = 'report-entry';
        card.dataset.program = row.program;
        const month = current.report.month;
        const [year, number] = month.split('-').map(Number);
        const lastDay = new Date(year, number, 0).getDate();
        card.innerHTML = `<legend>${escape(p.title)}</legend><div class="field-row"><label class="field"><span class="field-label">${escape(p.name)}</span><input data-field="client_name" maxlength="150" required value="${escape(row.client_name || '')}"></label><label class="field"><span class="field-label">Date visited (optional)</span><input type="date" data-field="visit_date" min="${month}-01" max="${month}-${lastDay}" value="${escape(row.visit_date || '')}"></label></div><div class="field-row"><label class="field"><span class="field-label">${escape(p.service)}</span><textarea data-field="service" maxlength="500" required>${escape(row.service || '')}</textarea></label><label class="field"><span class="field-label">Remarks</span><textarea data-field="remarks" maxlength="500">${escape(row.remarks || '')}</textarea></label></div>${row.program === 'referrals' ? `<label class="field"><span class="field-label">Referred to</span><input data-field="referred_to" maxlength="150" value="${escape(row.referred_to || '')}"></label>` : ''}<button type="button" class="btn btn-secondary report-remove-entry">Remove Record</button>`;
        card.querySelector('.report-remove-entry').addEventListener('click', () => { card.remove(); dirty = true; });
        byId('report-detail-inputs').appendChild(card);
        return card;
    }

    // Fill the editor with saved values instead of clearing existing work.
    function openEditor() {
        if (!current || current.destination !== 'barangay') return;
        const report = current.report;
        byId('report-edit-context').textContent = report.purok.purok_name + ' · ' + monthLabel(report.month);
        let group = '';
        byId('report-total-inputs').innerHTML = Object.entries(options.indicators).map(([code, [section, label, target]]) => {
            const heading = group === section ? '' : `<tr class="report-group"><td colspan="3">${escape(section)}</td></tr>`;
            group = section;
            return `${heading}<tr><td><label for="count-${code}">${escape(label)}</label></td><td>${escape(target)}</td><td><input class="report-count-input" id="count-${code}" data-indicator="${code}" aria-label="${escape(label + ' ' + target)}" type="number" min="0" max="1000000" step="1" value="${report.values[code] ?? ''}"></td></tr>`;
        }).join('');
        byId('report-detail-inputs').innerHTML = '';
        report.details.forEach(addEntry);
        showError('report-edit-error');
        dirty = false;
        selectTab(false);
        openModal('report-edit-modal');
    }

    // Collect the complete report so unchanged fields remain saved.
    function collectReport() {
        const values = {};
        byId('report-total-inputs').querySelectorAll('[data-indicator]').forEach(input => { values[input.dataset.indicator] = input.value; });
        const details = Array.from(byId('report-detail-inputs').children).map(card => {
            const row = {program: card.dataset.program};
            card.querySelectorAll('[data-field]').forEach(input => { row[input.dataset.field] = input.value; });
            return row;
        });
        return {action: 'save', purok_id: current.report.purok.purok_id, month: current.report.month, revision: current.report.revision, values, details};
    }

    // Prevent edits and duplicate requests while a form is being saved.
    function setBusy(value, form) {
        busy = value;
        form.querySelectorAll('input, select, textarea, button').forEach(node => { node.disabled = value; });
        form.closest('.modal-box').querySelectorAll('[data-report-close]').forEach(node => { node.disabled = value; });
    }

    // Populate the administrator's assignment form.
    function fillAssignment() {
        const p = options.puroks.find(row => String(row.purok_id) === byId('assignment-purok').value);
        byId('assignment-name').value = p?.purok_name || '';
        byId('assignment-bhw').value = p?.bhw_user_id || '0';
        if (byId('assignment-bhw').value === '') byId('assignment-bhw').value = '0';
    }

    // Connect the report buttons, forms, and keyboard controls.
    document.addEventListener('DOMContentLoaded', async () => {
        byId('report-edit-form').noValidate = true;
        byId('showReports').addEventListener('click', async () => {
            if (busy) return;
            showError('report-choice-error');
            byId('report-choice-month').value = byId('bhw-report-month').value || getBhwReportMonth();
            openModal('report-choice-modal');
            byId('report-choice-submit').disabled = true;
            try { await loadOptions(); } catch (error) { showError('report-choice-error', error.message); }
        });
        byId('report-destination').addEventListener('change', updateDestination);
        byId('report-choice-form').addEventListener('submit', async event => {
            event.preventDefault();
            if (busy || !options) return;
            const params = {action: 'view', month: byId('report-choice-month').value, destination: byId('report-destination').value, purok_id: byId('report-purok').value};
            setBusy(true, event.target);
            showError('report-choice-error');
            try {
                const result = await request(params);
                renderReport(result);
                byId('bhw-report-month').value = params.month;
                closeModal('report-choice-modal', true);
                byId('monthly-report-title').focus();
            } catch (error) { showError('report-choice-error', error.message); }
            finally { setBusy(false, event.target); updateDestination(); }
        });
        byId('encodeMonthlyReport').addEventListener('click', openEditor);
        byId('totals-tab').addEventListener('click', () => selectTab(false));
        byId('details-tab').addEventListener('click', () => selectTab(true));
        document.querySelector('.report-tabs').addEventListener('keydown', event => {
            if (['ArrowLeft', 'ArrowRight'].includes(event.key)) { event.preventDefault(); const details = byId('report-details-panel').hidden; selectTab(details); byId(details ? 'details-tab' : 'totals-tab').focus(); }
        });
        byId('report-edit-form').addEventListener('input', () => { dirty = true; });
        byId('report-add-entry').addEventListener('click', () => {
            if (byId('report-detail-inputs').children.length >= 1000) { showError('report-edit-error', 'A report supports up to 1,000 supporting records.'); return; }
            const card = addEntry({program: byId('report-entry-program').value});
            dirty = true;
            card.querySelector('input').focus();
        });
        byId('report-edit-form').addEventListener('submit', async event => {
            event.preventDefault();
            if (busy) return;
            const invalid = event.target.querySelector(':invalid');
            if (invalid) { selectTab(Boolean(invalid.closest('#report-details-panel'))); invalid.reportValidity(); return; }
            const body = collectReport();
            setBusy(true, event.target);
            byId('report-save').textContent = 'Saving...';
            showError('report-edit-error');
            try { const result = await request({}, body); dirty = false; renderReport(result); closeModal('report-edit-modal', true); byId('monthly-report-notice').textContent = 'Monthly report saved. Review your totals and supporting records before submitting.'; }
            catch (error) { showError('report-edit-error', error.message); }
            finally { setBusy(false, event.target); byId('report-save').textContent = 'Save Monthly Report'; }
        });
        byId('manageReportPuroks').addEventListener('click', async () => {
            if (busy) return;
            showError('report-assignment-error');
            try {
                await loadOptions();
                byId('assignment-purok').innerHTML = '<option value="0">Add a new purok</option>' + options.puroks.map(p => `<option value="${p.purok_id}">${escape(p.purok_name)}</option>`).join('');
                byId('assignment-bhw').innerHTML = '<option value="0">Unassigned</option>' + options.bhws.map(u => `<option value="${u.user_id}">${escape(u.name)}</option>`).join('');
                fillAssignment();
                openModal('report-purok-modal');
            } catch (error) { showError('report-setup-message', error.message); }
        });
        byId('assignment-purok').addEventListener('change', fillAssignment);
        byId('report-assignment-form').addEventListener('submit', async event => {
            event.preventDefault();
            if (busy) return;
            const body = {action: 'purok', purok_id: byId('assignment-purok').value, purok_name: byId('assignment-name').value, bhw_user_id: byId('assignment-bhw').value};
            setBusy(true, event.target);
            showError('report-assignment-error');
            try { await request({}, body); await loadOptions(); closeModal('report-purok-modal', true); showError('report-setup-message', 'Purok assignment saved. Use Show Reports to select the purok.'); byId('monthly-report-section').hidden = true; current = null; }
            catch (error) { showError('report-assignment-error', error.message); }
            finally { setBusy(false, event.target); }
        });
        document.querySelectorAll('[data-report-close]').forEach(button => button.addEventListener('click', () => closeModal(button.closest('.modal-overlay').id)));
        document.querySelectorAll('.modal-overlay').forEach(overlay => overlay.addEventListener('click', event => { if (event.target === overlay && overlay.id !== 'report-discard-modal') closeModal(overlay.id); }));
        byId('report-keep-editing').addEventListener('click', () => { byId('report-discard-modal').classList.remove('open'); byId('report-save').focus(); });
        byId('report-discard').addEventListener('click', () => { dirty = false; byId('report-discard-modal').classList.remove('open'); closeModal('report-edit-modal', true); });
        document.addEventListener('keydown', event => {
            const overlay = byId('report-discard-modal').classList.contains('open') ? byId('report-discard-modal') : document.querySelector('.modal-overlay.open');
            if (!overlay || busy) return;
            if (event.key === 'Escape') { if (overlay.id === 'report-discard-modal') byId('report-keep-editing').click(); else closeModal(overlay.id); }
            if (event.key === 'Tab') {
                const nodes = Array.from(overlay.querySelectorAll('input, select, textarea, button')).filter(node => !node.disabled && !node.hidden && !node.closest('[hidden]'));
                const first = nodes[0], last = nodes[nodes.length - 1];
                if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last?.focus(); }
                if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first?.focus(); }
            }
        });
        try { await loadOptions(); } catch (error) { showError('report-setup-message', error.message); }
    });
})();
