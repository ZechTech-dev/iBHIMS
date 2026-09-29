/* iBHIMS - Patients / Consultations */
(() => {
  "use strict";

  const API = "/iBHIMS/Api/patients.php",
    PAGE_SIZE = 10;
  let PUROKS = [],
    VACCINES = [],
    wizard,
    viewMode = "consultations",
    currentPage = 1,
    searchSeq = 0;

  /* ---------- helpers ---------- */
  const $ = (id) => document.getElementById(id);
  const esc = (v) =>
    String(v ?? "").replace(
      /[&<>"']/g,
      (c) =>
        ({
          "&": "&amp;",
          "<": "&lt;",
          ">": "&gt;",
          '"': "&quot;",
          "'": "&#39;",
        })[c],
    );
  const debounce = (fn, ms) => {
    let t;
    return (...a) => {
      clearTimeout(t);
      t = setTimeout(() => fn(...a), ms);
    };
  };
  const today = () => new Date().toLocaleDateString("en-CA");
  const titleCase = (s) =>
    String(s ?? "")
      .toLowerCase()
      .replace(/(^|[\s-])\S/g, (c) => c.toUpperCase());
  const fullName = (p) =>
    [p.first_name, p.middle_name, p.last_name].filter(Boolean).join(" ");
  const initials = (n) =>
    n
      .split(" ")
      .filter(Boolean)
      .slice(0, 2)
      .map((x) => x[0].toUpperCase())
      .join("");
  const setValue = (id, v) => {
    if ($(id)) $(id).value = v;
  };
  const body = (html) => ($("wizardBody").innerHTML = html);
  const freshWizard = () => ({
    step: 1,
    type: null,
    patientMode: "existing",
    selectedPatient: null,
    newPatient: {},
    patientSearchTerm: "",
    patientResults: [],
  });

  const calcAge = (date) => {
    const b = new Date(date),
      n = new Date();
    if (!date || isNaN(b)) return "";
    return (
      n.getFullYear() -
      b.getFullYear() -
      (n < new Date(n.getFullYear(), b.getMonth(), b.getDate()) ? 1 : 0)
    );
  };

  async function api(
    action,
    { method = "GET", params = {}, body = null } = {},
  ) {
    let res, json;
    try {
      res = await fetch(
        `${API}?${new URLSearchParams({ action, ...params })}`,
        {
          method,
          credentials: "same-origin",
          headers: body ? { "Content-Type": "application/json" } : {},
          body: body ? JSON.stringify(body) : undefined,
        },
      );
    } catch {
      throw new Error(
        "Cannot connect to the server. Check that Apache and PHP are running.",
      );
    }
    try {
      json = await res.json();
    } catch {
      throw new Error(
        `The server returned an invalid response (HTTP ${res.status}).`,
      );
    }
    if (!res.ok || !json.success)
      throw new Error(json.message || `Request failed (HTTP ${res.status}).`);
    return json.data;
  }

  /* ---------- consultation config ---------- */
  const F = (id, label, type = "text", o = {}) => ({ id, label, type, ...o });
  const DATE = (label, id = "consultation_date") =>
    F(id, label, "date", { required: true });
  const NAME = (id, label) =>
    F(id, label, "text", { placeholder: "Name or initials" });
  const CM = (id, label) =>
    F(id, label, "number", { suffix: "cm", step: "0.01" });
  const KG = (id, label) =>
    F(id, label, "number", { suffix: "kg", step: "0.01" });
  const NUM = (id, label, o = {}) => F(id, label, "number", { min: 0, ...o });
  const SECTION = (title, ...rows) => ({ title, rows });

  const TYPE_CONFIG = {
    blood_sugar: {
      label: "Blood Sugar",
      icon: "bi-droplet-fill",
      color: "#e85a5a",
      description: "Record a patient's blood sugar result.",
      sections: [
        SECTION(
          "Blood Sugar",
          [DATE("Consultation date")],
          [
            NUM("blood_sugar_value", "Blood sugar", {
              required: true,
              suffix: "mg/dL",
              step: "0.01",
            }),
            F("unit", "Unit", "select", { options: ["mg/dL", "mmol/L"] }),
          ],
          [NAME("signature", "Attending staff")],
        ),
      ],
    },
    prescription: {
      label: "Prescription",
      icon: "bi-capsule",
      color: "#f2a33a",
      description: "Record medicine prescribed during the consultation.",
      sections: [
        SECTION(
          "Prescription",
          [DATE("Consultation date")],
          [
            F("medicine_name", "Medicine", "text", {
              required: true,
              placeholder: "Medicine name",
            }),
          ],
          [
            F("dosage", "Dosage", "text", { placeholder: "e.g. 500 mg" }),
            F("frequency", "Frequency", "text", {
              placeholder: "e.g. 3x daily",
            }),
          ],
          [F("duration", "Duration", "text", { placeholder: "e.g. 5 days" })],
          [
            F("instructions", "Instructions", "textarea", {
              placeholder: "Additional instructions",
            }),
          ],
          [NAME("signature", "Prescribed by")],
        ),
      ],
    },
    prenatal: {
      label: "Pre-Natal Check-up",
      icon: "bi-heart-pulse-fill",
      color: "#6095ed",
      description: "Record maternal information and prenatal visit details.",
      sections: [
        SECTION(
          "Maternal Record",
          [
            F("husband_name", "Husband name"),
            F("philhealth_number", "PhilHealth number"),
          ],
          [F("lmp", "LMP", "date"), F("edc", "EDC", "date")],
          [NUM("gravida", "Gravida"), NUM("para", "Para")],
          [
            F("tt_status", "TT status", "text", {
              placeholder: "e.g. TT2 completed",
            }),
          ],
        ),
        SECTION(
          "Visit Details",
          [DATE("Visit date")],
          [
            F("blood_pressure", "Blood pressure", "text", {
              placeholder: "e.g. 120/80",
            }),
            KG("weight_kg", "Weight"),
          ],
          [
            CM("height_cm", "Height"),
            F("bmi", "BMI", "number", { step: "0.01" }),
          ],
          [
            NUM("age_of_gestation_weeks", "AOG weeks"),
            NUM("age_of_gestation_days", "AOG days", { max: 6 }),
          ],
          [
            CM("fundal_height_cm", "Fundal height"),
            F("fetal_heart_rate", "Fetal heart rate", "number", {
              suffix: "bpm",
            }),
          ],
          [
            F("health_teaching", "Health teaching", "textarea", {
              placeholder: "Advice given during the visit",
            }),
          ],
        ),
      ],
    },
    family_planning: {
      label: "Family Planning",
      icon: "bi-people-fill",
      color: "#55ad78",
      description: "Record family planning commodities dispensed.",
      sections: [
        SECTION(
          "Dispensing Details",
          [DATE("Dispensing date")],
          [
            F("item_name", "Item", "select", {
              required: true,
              options: [
                "Combined Oral Pills",
                "Progestin-only Pills",
                "Condom",
                "Injectable (DMPA)",
                "IUD",
                "Implant",
              ],
            }),
          ],
          [
            NUM("quantity_received", "Quantity received"),
            NUM("quantity_issued", "Quantity issued", { required: true }),
          ],
          [NUM("balance", "Balance")],
          [F("signature", "Client signature")],
        ),
      ],
    },
    child_immunization: {
      label: "Child Immunization",
      icon: "bi-shield-plus",
      color: "#9b6bc4",
      description: "Record child growth and vaccination details.",
      sections: [
        SECTION(
          "Growth Monitoring",
          [DATE("Visit date")],
          [CM("height_cm", "Height"), KG("weight_kg", "Weight")],
          [
            F("age_in_months", "Age", "number", {
              suffix: "months",
              step: "0.01",
            }),
          ],
        ),
        SECTION(
          "Vaccine Given",
          [
            F("vaccine_id", "Vaccine", "select", {
              required: true,
              options: () =>
                VACCINES.map((v) => ({ value: v.id, label: v.name })),
            }),
            NUM("dose_number", "Dose number", { min: 1 }),
          ],
          [DATE("Date administered", "administered_date")],
        ),
        SECTION(
          "Visit Notes",
          [
            F("paracetamol_dose_ml", "Paracetamol dose", "number", {
              suffix: "mL",
              step: "0.01",
            }),
          ],
          [F("cold_compress", "Cold compress advised", "checkbox")],
          [
            F("advised", "Advice", "textarea", {
              placeholder: "Post-vaccination advice",
            }),
          ],
          [F("next_visit_date", "Next visit date", "date")],
          [F("parent_signature", "Parent/guardian signature")],
        ),
      ],
    },
  };

  const TYPE_ORDER = Object.keys(TYPE_CONFIG);
  Object.entries(TYPE_CONFIG).forEach(([key, c]) => {
    c.cls = key.replaceAll("_", "-");
    c.legendId = key.replace(/_(\w)/g, (_, ch) => ch.toUpperCase()) + "Count";
  });

  /* ---------- form builders ---------- */
  const fieldHTML = (f) => {
    if (f.type === "checkbox")
      return `<label class="field field-checkbox"><input type="checkbox" id="${f.id}" name="${f.id}"><span class="field-label">${esc(f.label)}</span></label>`;

    const req = f.required ? "required" : "";
    const attrs = ["min", "max", "step", "placeholder"]
      .filter((k) => f[k] !== undefined)
      .map((k) => `${k}="${esc(f[k])}"`)
      .join(" ");
    const options = (
      typeof f.options === "function" ? f.options() : f.options || []
    )
      .map((o) => {
        const [v, l] = typeof o === "object" ? [o.value, o.label] : [o, o];
        return `<option value="${esc(v)}">${esc(l)}</option>`;
      })
      .join("");

    const input =
      f.type === "select"
        ? `<select id="${f.id}" name="${f.id}" ${req}><option value="">Select</option>${options}</select>`
        : f.type === "textarea"
          ? `<textarea id="${f.id}" name="${f.id}" ${attrs} ${req}></textarea>`
          : `<input type="${f.type}" id="${f.id}" name="${f.id}" ${attrs} ${req}>`;

    const control = f.suffix
      ? `<div class="field-suffix-wrap">${input}<span class="field-suffix">${esc(f.suffix)}</span></div>`
      : input;
    return `<div class="field"><label class="field-label" for="${f.id}">${esc(f.label)}${f.required ? "" : '<span class="optional"> (optional)</span>'}</label>${control}</div>`;
  };

  const rowHTML = (row) =>
    row.length === 1
      ? fieldHTML(row[0])
      : `<div class="field-row">${row.map(fieldHTML).join("")}</div>`;
  const sectionHTML = (s) =>
    `<p class="form-section-label">${esc(s.title)}</p>${s.rows.map(rowHTML).join("")}`;
  const heading = (title, sub) =>
    `<h3 class="wizard-title">${esc(title)}</h3><p class="wizard-subtitle">${esc(sub)}</p>`;

  const banner = () => {
    const c = TYPE_CONFIG[wizard.type];
    return `<div class="selected-type-banner"><span class="type-card-icon ${c.cls}"><i class="bi ${c.icon}"></i></span><span>${esc(c.label)}</span></div>`;
  };

  /* ---------- wizard steps ---------- */
  const step1 = () =>
    body(
      `${heading("New Consultation", "Select the type of consultation.")}<div class="type-grid">${TYPE_ORDER.map(
        (key) => {
          const c = TYPE_CONFIG[key];
          return `<button type="button" class="type-card" data-type="${key}"><span class="type-card-icon ${c.cls}"><i class="bi ${c.icon}"></i></span><span class="type-card-info"><strong>${esc(c.label)}</strong><small>${esc(c.description)}</small></span><i class="bi bi-chevron-right"></i></button>`;
        },
      ).join("")}</div>`,
    );

  const step2 = () =>
    body(
      `${banner()}${heading("Patient", "Is this patient already registered? New patients are added to the masterlist automatically when you save.")}<div class="patient-type-toggle">${[
        ["existing", "Existing Patient"],
        ["new", "New Patient"],
      ]
        .map(([v, l]) => {
          const on = wizard.patientMode === v;
          return `<label class="toggle-option ${on ? "checked" : ""}"><input type="radio" name="patient_type" value="${v}" ${on ? "checked" : ""}>${l}</label>`;
        })
        .join("")}</div>`,
    );

  const step3 = () =>
    wizard.patientMode === "existing" ? stepExisting() : stepNew();

  function stepExisting() {
    body(
      `${banner()}${heading("Find Patient", "Search the masterlist by name or contact number. The patient's saved information will be reused.")}<div class="field"><div class="search-box"><i class="bi bi-search"></i><input type="text" id="wizardPatientSearch" placeholder="Search patient..." value="${esc(wizard.patientSearchTerm)}"></div></div><div class="patient-search-results" id="patientResults"></div>`,
    );
    $("wizardPatientSearch").focus();
    searchPatients();
  }

  async function searchPatients() {
    const box = $("patientResults"),
      id = ++searchSeq;
    if (!box) return;
    box.innerHTML = `<p class="no-results">Searching...</p>`;
    try {
      const results = await api("patients", {
        params: { q: wizard.patientSearchTerm.trim() },
      });
      if (id !== searchSeq) return;
      wizard.patientResults = results;
      renderResults();
    } catch (e) {
      if (id === searchSeq)
        box.innerHTML = `<p class="no-results">${esc(e.message)}</p>`;
    }
  }

  function renderResults() {
    const box = $("patientResults");
    if (!box) return;
    box.innerHTML = !wizard.patientResults.length
      ? `<p class="no-results">No patients found.</p>`
      : wizard.patientResults
          .map((p) => {
            const name = fullName(p),
              on = wizard.selectedPatient?.id == p.id;
            return `<div class="patient-result ${on ? "selected" : ""}" data-id="${p.id}"><span class="patient-result-avatar">${esc(initials(name))}</span><span class="patient-result-info"><strong>${esc(name)}</strong><span>${esc(calcAge(p.birth_date))} yrs • ${esc(p.sex)} • ${esc(p.purok)}</span></span><i class="bi bi-check-circle-fill patient-result-check"></i></div>`;
          })
          .join("");
  }

  function stepNew() {
    const rows = [
      [
        F("first_name", "First name", "text", { required: true }),
        F("last_name", "Last name", "text", { required: true }),
      ],
      [
        F("middle_name", "Middle name"),
        F("birth_date", "Birth date", "date", { required: true, max: today() }),
      ],
      [
        F("sex", "Sex", "select", {
          required: true,
          options: ["Male", "Female", "Other"],
        }),
        F("purok_id", "Purok", "select", {
          required: true,
          options: PUROKS.map((p) => ({ value: p.id, label: p.name })),
        }),
      ],
      [
        F("contact_number", "Contact number", "text", {
          placeholder: "09xx xxx xxxx",
        }),
      ],
    ];
    body(
      `${banner()}${heading("Patient Information", "Enter the new patient's basic information. They will be added to the masterlist when you save.")}${rows.map(rowHTML).join("")}`,
    );
    Object.entries(wizard.newPatient).forEach(([k, v]) => {
      const el = $("wizardBody").querySelector(`[name="${k}"]`);
      if (el) el.value = v;
    });
  }

  function step4() {
    const c = TYPE_CONFIG[wizard.type];
    const status = SECTION("Consultation Status", [
      F("status", "Status", "select", { options: ["Ongoing", "Done"] }),
    ]);
    body(
      `${banner()}${heading(`${c.label} Details`, "Enter the information for this consultation.")}${[...c.sections, status].map(sectionHTML).join("")}`,
    );
    ["consultation_date", "administered_date"].forEach((id) =>
      setValue(id, today()),
    );
    setValue("status", "Ongoing");
    setValue("unit", "mg/dL");
  }

  /* ---------- wizard navigation ---------- */
  const showError = (msg) => {
    const b = $("consultation-form-error");
    b.textContent = msg;
    b.classList.toggle("hidden", !msg);
  };

  function goToStep(n) {
    showError("");
    wizard.step = n;
    $("wizardSteps")
      .querySelectorAll(".wizard-step")
      .forEach((s) => {
        const i = Number(s.dataset.step);
        s.classList.toggle("active", i === n);
        s.classList.toggle("done", i < n);
      });
    [null, step1, step2, step3, step4][n]();
    $("wizardBackBtn").classList.toggle("hidden", n === 1);
    $("wizardNextBtn").classList.toggle("hidden", n === 1);
    $("wizardNextBtn").textContent = n === 4 ? "Save Consultation" : "Next";
  }

  const collect = () =>
    Object.fromEntries(
      [...$("wizardBody").querySelectorAll("input, select, textarea")]
        .filter((el) => el.name && el.type !== "radio")
        .map((el) => [el.name, el.type === "checkbox" ? el.checked : el.value]),
    );

  function validate() {
    showError("");
    if (wizard.step === 3 && wizard.patientMode === "existing") {
      if (!wizard.selectedPatient)
        showError("Please select an existing patient.");
      return !!wizard.selectedPatient;
    }
    const form = $("consultation-form");
    return form.checkValidity() || (form.reportValidity(), false);
  }

  async function handleNext() {
    if (!validate()) return;
    if (wizard.step === 3 && wizard.patientMode === "new")
      wizard.newPatient = collect();
    if (wizard.step === 4) return save(collect());
    goToStep(wizard.step + 1);
  }

  function handleBack() {
    if (wizard.step === 3 && wizard.patientMode === "new")
      wizard.newPatient = collect();
    if (wizard.step > 1) goToStep(wizard.step - 1);
  }

  async function save(consultation) {
    const btn = $("wizardNextBtn");
    btn.disabled = true;
    btn.textContent = "Saving...";
    showError("");
    try {
      // New patient + consultation are saved together in one transaction on the server.
      await api("create", {
        method: "POST",
        body: {
          type: wizard.type,
          patient_mode: wizard.patientMode,
          patient_id:
            wizard.patientMode === "existing"
              ? wizard.selectedPatient.id
              : null,
          patient: wizard.patientMode === "new" ? wizard.newPatient : null,
          consultation,
        },
      });
      closeModal();
      currentPage = 1;
      await refresh();
    } catch (e) {
      showError(e.message);
    } finally {
      btn.disabled = false;
      btn.textContent = "Save Consultation";
    }
  }

  /* ---------- modals ---------- */
  const toggleModal = (id, open) => {
    $(id).classList.toggle("open", open);
    document.body.classList.toggle(
      "modal-open",
      !!document.querySelector(".modal-overlay.open"),
    );
  };
  const openModal = () => {
    wizard = freshWizard();
    toggleModal("consultation-overlay", true);
    goToStep(1);
  };
  const closeModal = () => {
    toggleModal("consultation-overlay", false);
    $("consultation-form").reset();
    showError("");
  };
  const closeDetail = () => toggleModal("detail-overlay", false);
  const closePatient = () => toggleModal("patient-overlay", false);

  /* ---------- table ---------- */
  const td = (v) => `<td>${esc(v)}</td>`;
  const btn = (cls, label, attrs) =>
    `<button type="button" class="row-btn row-btn-${cls}" ${attrs}>${label}</button>`;
  const statusPill = (s) =>
    `<span class="status-pill ${s === "Done" ? "status-done" : "status-ongoing"}">${esc(s)}</span>`;
  const typeChip = (key, fallback) => {
    const c = TYPE_CONFIG[key];
    return c
      ? `<span class="type-chip ${c.cls}"><i class="bi ${c.icon}"></i>${esc(c.label)}</span>`
      : `<span class="type-chip">${esc(fallback)}</span>`;
  };
  const head = (cols) =>
    `<tr>${cols.map((c) => `<th>${c}</th>`).join("")}</tr>`;
  const HEADS = {
    consultations: head([
      "Name",
      "Age",
      "Sex",
      "Contact Number",
      "Purok",
      "Consultation Type",
      "Date",
      "Status",
      "Action",
    ]),
    masterlist: head([
      "Name",
      "Age",
      "Sex",
      "Contact Number",
      "Purok",
      "Last Consultation",
      "Last Visit",
      "Status",
      "Total",
      "Action",
    ]),
  };

  const consultationRow = (r) => {
    const done = r.status_name === "Done";
    return `<tr>${[titleCase(r.name), r.age, r.sex, r.contact_number || "—", r.purok_name || "—"].map(td).join("")}<td>${typeChip(r.type_key, r.type_name)}</td>${td(r.consultation_date || "—")}<td>${statusPill(r.status_name)}</td><td><div class="row-actions">${btn(
      "view",
      "View",
      `data-act="view" data-id="${r.consultation_id}"`,
    )}${btn(
      "update",
      done ? "Reopen" : "Mark Done",
      `data-act="status" data-id="${r.consultation_id}" data-next="${done ? "Ongoing" : "Done"}"`,
    )}${btn(
      "archive",
      "Archive",
      `data-act="archive-consultation" data-id="${r.consultation_id}"`,
    )}</div></td></tr>`;
  };

  const masterlistRow = (r) =>
    `<tr>${[titleCase(r.name), r.age, r.sex, r.contact_number || "—", r.purok_name || "—"].map(td).join("")}<td>${r.last_type_name ? typeChip(r.last_type_key, r.last_type_name) : "—"}</td>${td(r.last_visit || "—")}<td>${r.last_status ? statusPill(r.last_status) : "—"}</td>${td(r.total_consultations)}<td><div class="row-actions">${btn(
      "view",
      "View",
      `data-act="patient" data-patient="${r.patient_id}"`,
    )}${btn(
      "archive",
      "Archive",
      `data-act="archive-patient" data-patient="${r.patient_id}"`,
    )}</div></td></tr>`;

  async function loadTable() {
    const master = viewMode === "masterlist",
      cols = master ? 10 : 9;
    $("patientsTableHead").innerHTML = HEADS[viewMode];
    const message = (text) =>
      `<tr class="table-empty"><td colspan="${cols}">${esc(text)}</td></tr>`;

    try {
      const data = await api(master ? "masterlist" : "list", {
        params: {
          page: currentPage,
          per_page: PAGE_SIZE,
          q: $("patientSearch").value.trim(),
          purok_id: $("purokFilter").value,
        },
      });
      const totalPages = Math.max(1, Math.ceil(data.total / PAGE_SIZE));
      if (currentPage > totalPages) {
        currentPage = totalPages;
        return loadTable();
      }

      const items = data.items || [],
        start = (data.page - 1) * PAGE_SIZE;
      $("patientsBody").innerHTML = items.length
        ? items.map(master ? masterlistRow : consultationRow).join("")
        : message(master ? "No patients found." : "No consultations found.");
      $("showing-text").textContent = data.total
        ? `Showing ${start + 1} to ${start + items.length} of ${data.total} items`
        : "Showing 0 to 0 of 0 items";
      renderPagination(data.total, totalPages);
    } catch (e) {
      $("patientsBody").innerHTML = message(e.message);
      $("showing-text").textContent = "Showing 0 to 0 of 0 items";
      $("pagination").innerHTML = "";
    }
  }

  const pageWindow = (cur, total) => {
    if (total <= 7) return Array.from({ length: total }, (_, i) => i + 1);
    const pages = [...new Set([1, total, cur - 1, cur, cur + 1])]
      .filter((p) => p >= 1 && p <= total)
      .sort((a, b) => a - b);
    return pages.flatMap((p, i) =>
      i && p - pages[i - 1] > 1 ? ["...", p] : [p],
    );
  };

  function renderPagination(total, totalPages) {
    if (total <= PAGE_SIZE) return ($("pagination").innerHTML = "");
    const arrow = (page, icon, off) =>
      `<button type="button" class="pagination-arrow" data-page="${page}" ${off ? "disabled" : ""}><i class="bi ${icon}"></i></button>`;
    const numbers = pageWindow(currentPage, totalPages)
      .map((p) =>
        p === "..."
          ? `<span class="pagination-dots">...</span>`
          : `<button type="button" class="${p === currentPage ? "active" : ""}" data-page="${p}">${p}</button>`,
      )
      .join("");
    $("pagination").innerHTML =
      arrow(currentPage - 1, "bi-chevron-left", currentPage === 1) +
      numbers +
      arrow(currentPage + 1, "bi-chevron-right", currentPage === totalPages);
  }

  function setView(mode) {
    viewMode = mode;
    currentPage = 1;
    const master = mode === "masterlist";
    $("tableViewLabel").textContent = master
      ? "Showing: Patient masterlist"
      : "Showing: All consultations";
    $("viewMasterlistBtn").classList.toggle("hidden", master);
    $("showConsultationsBtn").classList.toggle("hidden", !master);
    loadTable();
  }

  /* ---------- detail ---------- */
  const detailRows = (rows) =>
    rows
      .filter((r) => r[1] !== null && r[1] !== undefined && r[1] !== "")
      .map(([l, v]) => `<dt>${esc(l)}</dt><dd>${esc(v)}</dd>`)
      .join("");

  async function openDetail(id) {
    const d = await api("view", { params: { consultation_id: id } });
    $("detailBody").innerHTML = detailRows([
      ["Patient", d.patient.name],
      ["Age / Sex", `${d.patient.age} yrs • ${d.patient.sex}`],
      ["Contact", d.patient.contact || "—"],
      ["Purok", d.patient.purok || "—"],
      ["Consultation", d.type_name],
      ["Date", d.consultation_date ? d.consultation_date.slice(0, 10) : "—"],
      ["Status", d.status],
      ...(d.details || []).map((x) => [x.label, x.value]),
    ]);
    toggleModal("detail-overlay", true);
  }

  /* ---------- patient (info + consultation history) ---------- */
  const historyRow = (h) =>
    `<tr>${td(h.consultation_date || "—")}<td>${typeChip(h.type_key, h.type_name)}</td><td>${statusPill(h.status_name)}</td><td><div class="row-actions">${btn("view", "View", `data-act="view" data-id="${h.consultation_id}"`)}</div></td></tr>`;

  async function openPatient(id) {
    const d = await api("patient", { params: { patient_id: id } });
    const p = d.patient,
      history = d.consultations || [];

    $("patientInfo").innerHTML = detailRows([
      ["Full name", titleCase(p.name)],
      ["Birth date", p.birth_date || "—"],
      ["Age / Sex", `${p.age} yrs • ${p.sex}`],
      ["Contact", p.contact || "—"],
      ["Purok", p.purok || "—"],
      ["Registered", p.registered || "—"],
      ["Total consultations", history.length],
    ]);
    $("patientHistory").innerHTML = history.length
      ? history.map(historyRow).join("")
      : `<tr class="table-empty"><td colspan="4">No consultations recorded yet.</td></tr>`;
    toggleModal("patient-overlay", true);
  }

  /* ---------- stats ---------- */
  async function loadStats() {
    try {
      const s = await api("stats");
      $("totalConsultations").textContent = $("consultationTotal").textContent =
        s.total;
      $("followUpConsultations").textContent = s.follow_up;
      $("newPatients").textContent = s.new_patients;
      $("completedConsultations").textContent = s.completed;
      const rate = s.total ? Math.round((s.completed / s.total) * 100) : 0;
      $("completionRate").textContent = `${rate}%`;
      $("completionBar").style.width = `${rate}%`;

      let acc = 0;
      const stops = TYPE_ORDER.map((t) => {
        const count = s.by_type[t] || 0,
          from = acc;
        acc += s.total ? (count / s.total) * 100 : 0;
        $(TYPE_CONFIG[t].legendId).textContent =
          `${count} (${s.total ? Math.round((count / s.total) * 100) : 0}%)`;
        return `${TYPE_CONFIG[t].color} ${from}% ${acc}%`;
      });
      $("consultationDonut").style.background = s.total
        ? `conic-gradient(${stops.join(",")})`
        : "#eeeeee";
    } catch (e) {
      console.error("Stats error:", e);
    }
  }

  const refresh = () => Promise.all([loadTable(), loadStats()]);

  /* ---------- row actions ---------- */
  async function handleRowAction(e) {
    const b = e.target.closest("button[data-act]");
    if (!b) return;
    const { act, id, next, patient } = b.dataset;
    try {
      if (act === "view") return await openDetail(Number(id));
      if (act === "patient") return await openPatient(Number(patient));
      if (act === "status")
        await api("update_status", {
          method: "POST",
          body: { consultation_id: Number(id), status: next },
        });
      if (act === "archive-consultation") {
        if (
          !confirm(
            "Archive this consultation? Only this record will be archived. The patient and their other consultations stay as they are.",
          )
        )
          return;
        await api("archive_consultation", {
          method: "POST",
          body: { consultation_id: Number(id) },
        });
      }
      if (act === "archive-patient") {
        if (
          !confirm(
            "Archive this patient? All of their consultations will be archived too.",
          )
        )
          return;
        await api("archive_patient", {
          method: "POST",
          body: { patient_id: Number(patient) },
        });
      }
      await refresh();
    } catch (err) {
      alert(err.message);
    }
  }

  /* ---------- events ---------- */
  const onSearch = debounce(searchPatients, 250);
  const on = (id, evt, fn) => $(id).addEventListener(evt, fn);
  const closeOnBackdrop = (id, fn) =>
    on(id, "click", (e) => {
      if (e.target === $(id)) fn();
    });

  on("newConsultationBtn", "click", openModal);
  on("consultation-modal-close", "click", closeModal);
  on("wizardCancelBtn", "click", closeModal);
  on("wizardNextBtn", "click", handleNext);
  on("wizardBackBtn", "click", handleBack);
  on("consultation-form", "submit", (e) => e.preventDefault());
  on("detail-close", "click", closeDetail);
  on("patient-close", "click", closePatient);
  on("viewMasterlistBtn", "click", () => setView("masterlist"));
  on("showConsultationsBtn", "click", () => setView("consultations"));
  on("patientsBody", "click", handleRowAction);
  on("patientHistory", "click", async (e) => {
    const b = e.target.closest("button[data-act='view']");
    if (!b) return;
    try {
      await openDetail(Number(b.dataset.id));
    } catch (err) {
      alert(err.message);
    }
  });
  on("purokFilter", "change", () => {
    currentPage = 1;
    loadTable();
  });
  closeOnBackdrop("consultation-overlay", closeModal);
  closeOnBackdrop("patient-overlay", closePatient);
  closeOnBackdrop("detail-overlay", closeDetail);

  on("wizardBody", "click", (e) => {
    const card = e.target.closest(".type-card"),
      row = e.target.closest(".patient-result");
    if (card) {
      wizard.type = card.dataset.type;
      goToStep(2);
    }
    if (row) {
      wizard.selectedPatient = wizard.patientResults.find(
        (p) => String(p.id) === row.dataset.id,
      );
      renderResults();
    }
  });
  on("wizardBody", "change", (e) => {
    if (e.target.name === "patient_type") {
      wizard.patientMode = e.target.value;
      step2();
    }
  });
  on("wizardBody", "input", (e) => {
    if (e.target.id === "wizardPatientSearch") {
      wizard.patientSearchTerm = e.target.value;
      onSearch();
    }
  });

  on("pagination", "click", (e) => {
    const b = e.target.closest("button[data-page]");
    if (!b || b.disabled) return;
    currentPage = Number(b.dataset.page);
    loadTable();
  });

  on(
    "patientSearch",
    "input",
    debounce(() => {
      currentPage = 1;
      loadTable();
    }, 300),
  );

  // Escape closes only the top-most modal (consultation detail sits on top of the patient modal).
  document.addEventListener("keydown", (e) => {
    if (e.key !== "Escape") return;
    if ($("detail-overlay").classList.contains("open")) return closeDetail();
    if ($("patient-overlay").classList.contains("open")) return closePatient();
    if ($("consultation-overlay").classList.contains("open")) closeModal();
  });

  /* ---------- init ---------- */
  (async () => {
    wizard = freshWizard();
    $("statMonth").textContent = new Date().toLocaleDateString("en-PH", {
      month: "long",
      year: "numeric",
    });
    try {
      const meta = await api("meta");
      PUROKS = meta.puroks || [];
      VACCINES = meta.vaccines || [];
      $("purokFilter").insertAdjacentHTML(
        "beforeend",
        PUROKS.map(
          (p) => `<option value="${esc(p.id)}">${esc(p.name)}</option>`,
        ).join(""),
      );
    } catch (e) {
      console.error("Reference data error:", e);
    }
    refresh();
  })();
})();
