<!-- Preview reports using the shared system modal design. -->
<div class="modal-overlay" id="report-preview-overlay" hidden>
    <section class="modal-box report-preview-box" role="dialog" aria-modal="true" aria-labelledby="report-preview-title"
        tabindex="-1">
        <div class="modal-header">
            <div>
                <h3 id="report-preview-title">Show reports</h3>
                <p class="section-note">Choose a report group to display its forms.</p>
            </div>
            <button type="button" class="modal-close" id="report-preview-close"
                aria-label="Close reports">&times;</button>
        </div>
        <form id="report-preview-filters" class="report-preview-filters">
            <label class="report-group-field" for="preview-group"><span>Report group <span
                        aria-hidden="true">*</span></span>
                <select id="preview-group" required>
                    <option value="">Choose report group</option>
                    <option value="BHW">BHW</option>
                    <option value="BNS">BNS</option>
                </select>
            </label>
            <div id="preview-options" class="preview-options" hidden>
                <label for="preview-destination">Report destination<select id="preview-destination">
                        <option value="barangay">Barangay</option>
                        <option value="munoz">Muñoz</option>
                    </select></label>
                <label for="preview-month">Reporting month and year<input type="month" id="preview-month" min="1000-01"
                        max="9999-12" required></label>
                <label for="preview-purok">Purok<select id="preview-purok"></select></label>
                <button type="submit" class="btn btn-primary">Preview reports</button>
            </div>
        </form>
        <p id="preview-status" class="report-notice" role="status" aria-live="polite">Select BHW or BNS to begin. Empty
            forms will appear even when no records have been entered.</p>
        <div id="preview-navigation" class="preview-navigation" hidden>
            <label for="preview-section">Report sections</label><select id="preview-section"></select><span
                id="preview-page-count"></span>
        </div>
        <p id="preview-scope-note" class="section-note" hidden></p>
        <div id="preview-pages" class="preview-pages"></div>
    </section>
</div>