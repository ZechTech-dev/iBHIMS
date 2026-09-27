<!-- Choose the report destination before showing its tables. -->
<div class="modal-overlay" id="report-choice-modal">
    <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="report-choice-title">
        <div class="modal-header">
            <h3 id="report-choice-title">Show Reports</h3>
            <button type="button" class="modal-close" data-report-close aria-label="Close">&times;</button>
        </div>
        <form class="modal-form" id="report-choice-form">
            <label class="field"><span class="field-label">Report month</span><input type="month"
                    id="report-choice-month" required></label>
            <label class="field"><span class="field-label">Report destination</span><select id="report-destination"
                    required>
                    <option value="barangay">Barangay</option>
                    <option value="munoz">Muñoz</option>
                </select></label>
            <label class="field" id="report-purok-field"><span class="field-label">Purok</span><select id="report-purok"
                    required></select></label>
            <p class="section-note" id="report-choice-note"></p>
            <p class="form-error" id="report-choice-error" role="alert" hidden></p>
            <button class="btn btn-primary modal-submit" id="report-choice-submit" type="submit">Show Report</button>
        </form>
    </div>
</div>

<!-- Encode the monthly totals and the supporting lists for one purok. -->
<div class="modal-overlay" id="report-edit-modal">
    <div class="modal-box report-editor-box" role="dialog" aria-modal="true" aria-labelledby="report-edit-title">
        <div class="modal-header">
            <h3 id="report-edit-title">Encode Monthly Report</h3><button type="button" class="modal-close"
                data-report-close aria-label="Close">&times;</button>
        </div>
        <p class="section-note" id="report-edit-context"></p>
        <div class="report-tabs" role="tablist" aria-label="Report sections">
            <button type="button" class="btn btn-primary" id="totals-tab" role="tab" aria-selected="true"
                aria-controls="report-totals-panel">Numerical totals</button>
            <button type="button" class="btn btn-secondary" id="details-tab" role="tab" aria-selected="false"
                aria-controls="report-details-panel">Supporting records</button>
        </div>
        <form id="report-edit-form" class="modal-form">
            <section id="report-totals-panel" role="tabpanel" aria-labelledby="totals-tab">
                <p class="section-note">Leave an item blank if it has not been encoded. Enter 0 only when the count is
                    confirmed as zero. Supporting records do not automatically change these totals.</p>
                <div class="report-scroll">
                    <table class="report-table">
                        <thead>
                            <tr>
                                <th>Program / activity</th>
                                <th>Target</th>
                                <th>Number</th>
                            </tr>
                        </thead>
                        <tbody id="report-total-inputs"></tbody>
                    </table>
                </div>
            </section>
            <section id="report-details-panel" role="tabpanel" aria-labelledby="details-tab" hidden>
                <div class="field-row">
                    <label class="field"><span class="field-label">Supporting form</span><select
                            id="report-entry-program"></select></label>
                    <div class="report-add-action"><button type="button" class="btn btn-secondary"
                            id="report-add-entry">Add Record</button></div>
                </div>
                <p class="section-note">Add one entry per client and service. Copy the service details from your source
                    record. Visit dates, when known, must be within the selected month.</p>
                <div id="report-detail-inputs"></div>
            </section>
            <p class="form-error" id="report-edit-error" role="alert" hidden></p>
            <div class="report-editor-actions"><button type="button" class="btn btn-secondary"
                    data-report-close>Cancel</button><button type="submit" class="btn btn-primary" id="report-save">Save
                    Monthly Report</button></div>
        </form>
    </div>
</div>

<!-- Ask before discarding report changes without using a browser popup. -->
<div class="modal-overlay" id="report-discard-modal">
    <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="report-discard-title">
        <div class="modal-header">
            <h3 id="report-discard-title">Unsaved Changes</h3>
        </div>
        <div class="modal-form">
            <p>Discard the changes to this report?</p>
            <div class="report-editor-actions"><button type="button" class="btn btn-secondary"
                    id="report-keep-editing">Keep Editing</button><button type="button" class="btn btn-primary"
                    id="report-discard">Discard Changes</button></div>
        </div>
    </div>
</div>

<!-- Let administrators create puroks and assign the responsible BHW. -->
<div class="modal-overlay" id="report-purok-modal">
    <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="report-purok-title">
        <div class="modal-header">
            <h3 id="report-purok-title">Purok Assignments</h3><button type="button" class="modal-close"
                data-report-close aria-label="Close">&times;</button>
        </div>
        <form class="modal-form" id="report-assignment-form">
            <label class="field"><span class="field-label">Purok</span><select id="assignment-purok"></select></label>
            <label class="field"><span class="field-label">Purok name</span><input id="assignment-name" maxlength="100"
                    required></label>
            <label class="field"><span class="field-label">Assigned BHW</span><select
                    id="assignment-bhw"></select></label>
            <p class="section-note">One responsible BHW per purok. A BHW may handle more than one purok. Changing an
                assignment keeps the saved reports.</p>
            <p class="form-error" id="report-assignment-error" role="alert" hidden></p>
            <button class="btn btn-primary modal-submit" type="submit" id="report-assignment-save">Save
                Assignment</button>
        </form>
    </div>
</div>