(() => {
  "use strict";

  const API = "/iBHIMS/Api/patients.php",
    PAGE_SIZE = 10,
    DONE = "Done",
    FOLLOW_UP = "For Follow-up";
  let PUROKS = [],
    VACCINES = [],
    FAMILY_ITEMS = [],
    MEDICINES = [],
    wizard,
    viewMode = "consultations",
    currentPage = 1,
    selectedPatientId = 0,
    searchSeq = 0,
    editing = null,
    followUp = null;

  const $ = (id) => document.getElementById(id);
  const on = (id, evt, fn) => $(id).addEventListener(evt, fn);
  const esc = (v) =>
    String(v ?? "").replace(
      /[&<>"']/g,
      (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[c],
    );
  const debounce = (fn, ms) => {
    let t;
    return (...a) => {
      clearTimeout(t);
      t = setTimeout(() => fn(...a), ms);
    };
  };
  const NOT_STATED = "Not stated";
  const ns = (v) => {
    const t = String(v ?? "").trim();
    return t === "" || /^(not stated|—|--|-)$/i.test(t) ? NOT_STATED : t;
  };
  const today = () => new Date().toLocaleDateString("en-CA");
  const titleCase = (s) =>
    String(s ?? "")
      .toLowerCase()
      .replace(/(^|[\s-])\S/g, (c) => c.toUpperCase());
  const fullName = (p) => [p.first_name, p.middle_name, p.last_name].filter((v) => v && String(v).trim().toLowerCase() !== "not stated").join(" ");
  const initials = (n) =>
    n
      .split(" ")
      .filter(Boolean)
      .slice(0, 2)
      .map((x) => x[0].toUpperCase())
      .join("");
  const fmtDate = (v) => {
    const d = new Date(`${String(v || "").slice(0, 10)}T00:00:00`);
    return isNaN(d)
      ? NOT_STATED
      : d.toLocaleDateString("en-US", { month: "long", day: "numeric", year: "numeric" });
  };
  const calcAge = (date) => {
    const b = new Date(date),
      n = new Date();
    return !date || isNaN(b)
      ? ""
      : n.getFullYear() -
          b.getFullYear() -
          (n < new Date(n.getFullYear(), b.getMonth(), b.getDate()) ? 1 : 0);
  };
  const showError = (msg, id = "consultation-form-error") => {
    $(id).textContent = msg;
    $(id).classList.toggle("hidden", !msg);
  };
  const freshWizard = () => ({
    step: 1,
    type: null,
    patientMode: "existing",
    selectedPatient: null,
    newPatient: {},
    patientSearchTerm: "",
    patientResults: [],
    followUpOf: null,
  });

  async function api(action, { method = "GET", params = {}, body } = {}) {
    let res, json;
    try {
      res = await fetch(`${API}?${new URLSearchParams({ action, ...params })}`, {
        method,
        credentials: "same-origin",
        headers: body ? { "Content-Type": "application/json" } : {},
        body: body && JSON.stringify(body),
      });
    } catch {
      throw new Error("Cannot connect to the server. Check that Apache and PHP are running.");
    }
    try {
      json = await res.json();
    } catch {
      throw new Error(`The server returned an invalid response (HTTP ${res.status}).`);
    }
    if (!res.ok || !json.success)
      throw new Error(json.message || `Request failed (HTTP ${res.status}).`);
    if (method !== "GET") document.dispatchEvent(new Event("notifications:refresh"));
    return json.data;
  }

  const F = (id, label, type = "text", o = {}) => ({ id, label, type, ...o });
  const DATE = (label, id = "consultation_date") => F(id, label, "date", { required: true });
  const NUM = (id, label, o = {}) => F(id, label, "number", { min: 0, ...o });
  const CM = (id, label, o = {}) => F(id, label, "number", { min: 0, suffix: "cm", step: "0.01", ...o });
  const KG = (id, label, o = {}) => F(id, label, "number", { min: 0, suffix: "kg", step: "0.01", ...o });
  const SIGN = (id, label) => F(id, label, "text", { placeholder: "Name or initials" });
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
              min: 20,
              max: 600,
            }),
            F("unit", "Unit", "select", { options: ["mg/dL", "mmol/L"] }),
          ],
          [SIGN("signature", "Attending staff")],
        ),
      ],
    },
    prescription: {
      label: "Prescription",
      icon: "bi-capsule",
      color: "#f2a33a",
      description: "Record medicines prescribed during the consultation.",
      sections: [],
    },
    prenatal: {
      label: "Pre-Natal Check-up",
      icon: "bi-heart-pulse-fill",
      color: "#6095ed",
      description: "Record maternal information and prenatal visit details.",
      sections: [
        SECTION(
          "Maternal Record",
          [F("husband_name", "Husband name", "text", { maxLength: 150 }), F("philhealth_number", "PhilHealth number", "text", { inputmode: "numeric", pattern: "\\d{12}", maxlength: 12, minlength: 12, placeholder: "12-digit PhilHealth number" })],
          [F("lmp", "LMP", "date"), F("edc", "EDC", "date")],
          [F("gpa", "GPA", "text", { required: true, inputmode: "numeric", pattern: "\\d{1,2}\\s*-\\s*\\d{1,2}\\s*-\\d{1,2}", placeholder: "e.g. 2-1-0" }), F("tt_status", "TT status", "text", { placeholder: "e.g. TT2 completed", maxLength: 100 })],
        ),
        SECTION(
          "Visit Details",
          [DATE("Visit date")],
          [
            F("blood_pressure", "Blood pressure", "text", { required: true, inputmode: "numeric", pattern: "\\d{2,3}\\/\\d{2,3}", placeholder: "e.g. 120/80" }),
            KG("weight_kg", "Weight", { min: 20, max: 300 }),
          ],
          [CM("height_cm", "Height", { min: 50, max: 250 }), F("bmi", "BMI", "number", { min: 10, max: 80, step: "0.01", required: true })],
          [F("aog", "AOG (weeks)", "text", { required: true, inputmode: "numeric", pattern: "\\d{1,2}\\s*(weeks?|w)?", placeholder: "e.g. 14 weeks" })],
          [
            CM("fundal_height_cm", "Fundal height", { min: 1, max: 60 }),
            F("fetal_heart_rate", "Fetal heart rate", "number", { min: 80, max: 220, suffix: "bpm" }),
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
      sections: [],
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
          [CM("height_cm", "Height", { min: 30, max: 200 }), KG("weight_kg", "Weight", { min: 1, max: 100 })],
          [F("age_in_months", "Age", "number", { min: 0, max: 120, suffix: "months", step: "1" })],
        ),
        SECTION(
          "Vaccine Given",
          [
            F("vaccine_id", "Vaccine", "select", {
              required: true,
              options: () => VACCINES.map((v) => ({ value: v.id, label: v.name })),
            }),
            NUM("dose_number", "Dose number", { min: 1, max: 10, step: 1 }),
          ],
          [DATE("Date administered", "administered_date")],
        ),
        SECTION(
          "Visit Notes",
          [F("paracetamol_dose_ml", "Paracetamol dose", "number", { min: 0, max: 50, suffix: "mL", step: "0.01" })],
          [F("cold_compress", "Cold compress advised", "checkbox")],
          [F("advised", "Advice", "textarea", { placeholder: "Post-vaccination advice" })],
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

  const patientRows = () => [
    [
      F("first_name", "First name", "text", { required: true, maxlength: 100, pattern: "[A-Za-zÀ-ÿ][A-Za-zÀ-ÿ '-]*" }),
      F("last_name", "Last name", "text", { required: true, maxlength: 100, pattern: "[A-Za-zÀ-ÿ][A-Za-zÀ-ÿ '-]*" }),
    ],
    [
      F("middle_name", "Middle name", "text", { maxlength: 100, pattern: "[A-Za-zÀ-ÿ][A-Za-zÀ-ÿ '-]*" }),
      F("birth_date", "Birth date", "date", { required: true, max: today() }),
    ],
    [
      F("sex", "Sex", "select", { required: true, options: wizard?.type === "prenatal" ? ["Female"] : ["Male", "Female", "Other"] }),
      F("purok_id", "Purok", "select", {
        required: true,
        options: PUROKS.map((p) => ({ value: p.id, label: p.name })),
      }),
    ],
    [F("contact_number", "Contact number", "text", { hint: "format: 09XXXXXXXXX", placeholder: "09123456789", inputmode: "numeric", pattern: "09\\d{9}", maxlength: 11, title: "11 digits starting with 09, e.g. 09123456789" })],
  ];

  // ---- Dispensing rows: prescription (from inventory) and family planning (multiple items) ----
  const ROW = "[data-medicine-row], [data-fp-row]";
  const PATTERN = "[A-Za-z0-9 .-]{1,100}";

  const loadMedicines = async (consultationId = 0) => {
    try {
      MEDICINES = await api("medicines", { params: consultationId ? { consultation_id: consultationId } : {} });
    } catch (e) {
      MEDICINES = [];
      AppToast.show(e.message, "error");
    }
  };
  const medicine = (id) => MEDICINES.find((m) => String(m.id) === String(id));

  const dateFieldHTML = (label) =>
    `<div class="field prescription-date-field"><label class="field-label" for="consultation_date">${label}</label><input type="date" id="consultation_date" name="consultation_date" required></div>`;
  const textField = (name, label, value, ph) =>
    `<div class="field"><label class="field-label">${label} <b>*</b></label><input type="text" name="${name}[]" value="${esc(value || "")}" required maxlength="100" pattern="${PATTERN}" placeholder="${ph}"></div>`;
  const rowHead = (remove) =>
    `<div class="medicine-card-head"><span data-row-title></span><button type="button" class="medicine-remove" data-remove-row aria-label="${remove}"><i class="bi bi-x-lg"></i></button></div>`;

  const medicineRowHTML = (item = {}) => `
    <div class="medicine-card" data-medicine-row>
      ${rowHead("Remove medicine")}
      <div class="field-row">
        <div class="field"><label class="field-label">Medicine <b>*</b></label><select name="medicine_id[]" required data-selected="${esc(item.medicine_id || "")}"></select></div>
        <div class="field"><label class="field-label">Quantity <b>*</b></label><div class="field-suffix-wrap"><input type="number" name="quantity[]" value="${esc(item.quantity ?? "")}" min="1" step="1" required placeholder="0"><span class="field-suffix" data-unit></span></div></div>
      </div>
      <p class="stock-hint" data-stock-hint>Choose a medicine from the inventory.</p>
      <div class="field-row">${textField("dosage", "Dosage", item.dosage, "e.g. 500 mg")}${textField("frequency", "Frequency", item.frequency, "e.g. 3 times daily")}</div>
      ${textField("duration", "Duration", item.duration, "e.g. 5 days")}
    </div>`;

  // Family planning row: item first, then received -> issued -> balance (balance is calculated).
  const familyRowHTML = (item = {}) => `
    <div class="medicine-card" data-fp-row>
      ${rowHead("Remove item")}
      <div class="field"><label class="field-label">Item <b>*</b></label><select name="fp_item[]" required data-selected="${esc(item.item_id || "")}"></select></div>
      <div class="field-row field-row-3">
        <div class="field"><label class="field-label">Quantity received <b>*</b></label><input type="number" name="fp_received[]" value="${esc(item.quantity_received ?? "")}" min="0" max="100000" step="1" required placeholder="0"></div>
        <div class="field"><label class="field-label">Quantity issued <b>*</b></label><input type="number" name="fp_issued[]" value="${esc(item.quantity_issued ?? "")}" min="0" max="100000" step="1" required placeholder="0"></div>
        <div class="field balance-field"><label class="field-label">Balance</label><input type="number" name="fp_balance[]" value="0" readonly tabindex="-1"></div>
      </div>
      <p class="stock-hint" data-fp-hint></p>
    </div>`;

  const prescriptionHTML = (items = [{}]) =>
    `<p class="form-section-label">Prescription</p>${dateFieldHTML("Consultation date")}${(items.length ? items : [{}]).map(medicineRowHTML).join("")}
      <button type="button" class="btn btn-outline add-medicine-btn" data-add-row="rx"><i class="bi bi-plus-circle"></i> Add medicine</button>
      <div class="field"><label class="field-label" for="instructions">Instructions <span class="optional">(general)</span></label><textarea id="instructions" name="instructions" maxlength="1000" placeholder="General instructions for all medicines"></textarea></div>
      <div class="field"><label class="field-label" for="signature">Prescribed by <span class="optional">(optional)</span></label><input type="text" id="signature" name="signature" maxlength="255" placeholder="Name or initials"></div>`;

  const familyPlanningHTML = (items = [{}]) =>
    `<p class="form-section-label">Dispensing Details</p>${dateFieldHTML("Dispensing date")}${(items.length ? items : [{}]).map(familyRowHTML).join("")}
      <button type="button" class="btn btn-outline add-medicine-btn" data-add-row="fp"><i class="bi bi-plus-circle"></i> Add item</button>
      <div class="field"><label class="field-label" for="signature">Client signature <span class="optional">(optional)</span></label><input type="text" id="signature" name="signature" maxlength="255" placeholder="Name or initials"></div>`;

  const CUSTOM_FORMS = { prescription: prescriptionHTML, family_planning: familyPlanningHTML };

  // Re-number rows, block duplicate picks, and keep quantities within what is in stock.
  function syncRows(root) {
    const rows = [...root.querySelectorAll(ROW)];
    const taken = rows.map((r) => r.querySelector("select").value || r.querySelector("select").dataset.selected || "");
    rows.forEach((row, i) => {
      const fp = row.hasAttribute("data-fp-row"),
        select = row.querySelector("select"),
        current = select.value || select.dataset.selected || "";
      row.querySelector("[data-row-title]").textContent = `${fp ? "Item" : "Medicine"} ${i + 1}`;
      row.querySelector("[data-remove-row]").classList.toggle("hidden", rows.length === 1);

      const list = fp
        ? FAMILY_ITEMS.map((f) => ({ id: f.id, label: f.name, off: false }))
        : MEDICINES.map((m) => ({ id: m.id, label: `${m.name} — ${m.selectable ? `${m.stock} ${m.unit} left` : m.status}`, off: !m.selectable }));
      select.innerHTML =
        `<option value="">${fp ? "Select item" : "Select medicine"}</option>` +
        list
          .map((o) => {
            const mine = String(o.id) === current,
              off = !mine && (o.off || taken.some((t, j) => j !== i && t === String(o.id)));
            return `<option value="${esc(o.id)}" ${off ? "disabled" : ""}>${esc(o.label)}</option>`;
          })
          .join("");
      select.value = current;
      delete select.dataset.selected;

      if (fp) {
        const received = row.querySelector('[name="fp_received[]"]'),
          issued = row.querySelector('[name="fp_issued[]"]'),
          hint = row.querySelector("[data-fp-hint]"),
          r = Number(received.value) || 0,
          n = Number(issued.value) || 0,
          over = n > r;
        issued.max = r;
        issued.setCustomValidity(over ? "Quantity issued cannot be greater than quantity received." : "");
        row.querySelector('[name="fp_balance[]"]').value = Math.max(0, r - n);
        hint.textContent = over ? "Issued cannot be more than received." : `${r} received − ${n} issued = ${r - n} left`;
        hint.className = `stock-hint${over ? " over" : r && r - n === 0 ? " low" : ""}`;
        return;
      }

      const m = medicine(select.value),
        qty = row.querySelector('[name="quantity[]"]'),
        hint = row.querySelector("[data-stock-hint]"),
        n = Number(qty.value) || 0;
      row.querySelector("[data-unit]").textContent = m?.unit || "";
      if (!m) {
        qty.removeAttribute("max");
        qty.setCustomValidity("");
        hint.textContent = "Choose a medicine from the inventory.";
        hint.className = "stock-hint";
        return;
      }
      const left = m.stock - n;
      qty.max = m.stock;
      qty.setCustomValidity(n > m.stock ? `Only ${m.stock} ${m.unit} in stock.` : "");
      hint.textContent = n > m.stock ? `Only ${m.stock} ${m.unit} in stock.` : `In stock: ${m.stock} ${m.unit}${n ? ` • ${left} left after this` : ""}`;
      hint.className = `stock-hint${n > m.stock ? " over" : n && left <= m.reorder ? " low" : ""}`;
    });
  }

  // Add / remove rows and keep them in sync inside one modal body.
  function bindDispensing(id) {
    on(id, "click", (e) => {
      const add = e.target.closest("[data-add-row]"),
        remove = e.target.closest("[data-remove-row]"),
        root = $(id);
      if (add) {
        add.insertAdjacentHTML("beforebegin", add.dataset.addRow === "fp" ? familyRowHTML() : medicineRowHTML());
        syncRows(root);
        add.previousElementSibling.querySelector("select").focus();
      }
      if (remove && root.querySelectorAll(ROW).length > 1) {
        remove.closest(ROW).remove();
        syncRows(root);
      }
    });
    ["input", "change"].forEach((evt) =>
      on(id, evt, (e) => {
        const row = e.target.closest(ROW);
        if (!row) return;
        if (e.target.name === "medicine_id[]") {
          const dosage = row.querySelector('[name="dosage[]"]'),
            m = medicine(e.target.value);
          if (m?.dosage && !dosage.value && new RegExp(`^${PATTERN}$`).test(m.dosage)) dosage.value = m.dosage;
        }
        syncRows($(id));
      }),
    );
  }

  const collectDispensing = (root) => {
    const val = (row, name) => row.querySelector(`[name="${name}[]"]`).value.trim();
    const common = {
      signature: root.querySelector('[name="signature"]')?.value.trim() || "",
      consultation_date: root.querySelector('[name="consultation_date"]')?.value || "",
      status: root.querySelector('[name="status"]')?.value || "",
    };
    if (root.querySelector("[data-fp-row]"))
      return {
        items: [...root.querySelectorAll("[data-fp-row]")].map((row) => ({
          item_id: Number(val(row, "fp_item")),
          quantity_received: Number(val(row, "fp_received")),
          quantity_issued: Number(val(row, "fp_issued")),
        })),
        ...common,
      };
    return {
      prescriptions: [...root.querySelectorAll("[data-medicine-row]")].map((row) => ({
        medicine_id: Number(val(row, "medicine_id")),
        quantity: Number(val(row, "quantity")),
        dosage: val(row, "dosage"),
        frequency: val(row, "frequency"),
        duration: val(row, "duration"),
      })),
      instructions: root.querySelector('[name="instructions"]')?.value.trim() || "",
      ...common,
    };
  };

  const fieldHTML = (f) => {
    if (f.type === "checkbox")
      return `<label class="field field-checkbox"><input type="checkbox" id="${f.id}" name="${f.id}"><span class="field-label">${esc(f.label)}</span></label>`;
    const req = f.required ? "required" : "",
      attrs = ["min", "max", "step", "placeholder", "maxlength", "minlength", "pattern", "inputmode", "readonly", "title"]
        .filter((k) => f[k] !== undefined && f[k] !== false)
        .map((k) => (f[k] === true ? k : `${k}="${esc(f[k])}"`))
        .join(" ");
    const opts = (typeof f.options === "function" ? f.options() : f.options || [])
      .map((o) => {
        const [v, l] = typeof o === "object" ? [o.value, o.label] : [o, o];
        return `<option value="${esc(v)}">${esc(l)}</option>`;
      })
      .join("");
    const input =
      f.type === "select"
        ? `<select id="${f.id}" name="${f.id}" ${req}><option value="">Select</option>${opts}</select>`
        : f.type === "textarea"
          ? `<textarea id="${f.id}" name="${f.id}" ${attrs} ${req}></textarea>`
          : `<input type="${f.type}" id="${f.id}" name="${f.id}" ${attrs} ${req}>`;
    const control = f.suffix
      ? `<div class="field-suffix-wrap">${input}<span class="field-suffix">${esc(f.suffix)}</span></div>`
      : input;
    return `<div class="field"><label class="field-label" for="${f.id}">${esc(f.label)}${f.required ? "" : '<span class="optional"> (optional)</span>'}${f.hint ? `<span class="optional"> — ${esc(f.hint)}</span>` : ""}</label>${control}</div>`;
  };
  const rowHTML = (row) =>
    row.length === 1
      ? fieldHTML(row[0])
      : `<div class="field-row">${row.map(fieldHTML).join("")}</div>`;
  const sectionHTML = (s) =>
    `<p class="form-section-label">${esc(s.title)}</p>${s.rows.map(rowHTML).join("")}`;
  const heading = (title, sub) =>
    `<h3 class="wizard-title">${esc(title)}</h3><p class="wizard-subtitle">${esc(sub)}</p>`;
  const body = (html) => ($("wizardBody").innerHTML = html);
  const collect = (root) => {
    if (root.querySelector(ROW)) return collectDispensing(root);
    const data = {};
    [...root.querySelectorAll("input, select, textarea")]
      .filter((el) => el.name && el.type !== "radio")
      .forEach((el) => {
        let value = el.type === "checkbox" ? el.checked : el.value;
        if (el.type === "number" && value !== "") value = Number(value);
        data[el.name] = value;
      });
    return data;
  };
  const fill = (root, values) =>
    Object.entries(values).forEach(([k, v]) => {
      const el = root.querySelector(`[name="${k}"]`);
      if (!el || v === null || v === undefined) return;
      if (el.type === "checkbox") el.checked = Number(v) === 1;
      else el.value = el.type === "date" ? String(v).slice(0, 10) : v;
    });
  const banner = () => {
    const c = TYPE_CONFIG[wizard.type];
    return `<div class="selected-type-banner"><span class="type-card-icon ${c.cls}"><i class="bi ${c.icon}"></i></span><span>${esc(c.label)}</span></div>`;
  };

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
          const checked = wizard.patientMode === v;
          return `<label class="toggle-option ${checked ? "checked" : ""}"><input type="radio" name="patient_type" value="${v}" ${checked ? "checked" : ""}>${l}</label>`;
        })
        .join("")}</div>`,
    );

  const step3 = () => (wizard.patientMode === "existing" ? stepExisting() : stepNew());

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
      const results = await api("patients", { params: { q: wizard.patientSearchTerm.trim(), type: wizard.type === "prenatal" ? "prenatal" : "" } });
      if (id !== searchSeq) return;
      wizard.patientResults = wizard.type === "prenatal" ? results.filter((p) => String(p.sex).toLowerCase() === "female") : results;
      renderResults();
    } catch (e) {
      if (id === searchSeq) box.innerHTML = `<p class="no-results">${esc(e.message)}</p>`;
    }
  }

  function renderResults() {
    const box = $("patientResults");
    if (!box) return;
    box.innerHTML = !wizard.patientResults.length
      ? `<p class="no-results">No patients found.</p>`
      : wizard.patientResults
          .map((p) => {
            const name = fullName(p);
            return `<div class="patient-result ${wizard.selectedPatient?.id == p.id ? "selected" : ""}" data-id="${p.id}"><span class="patient-result-avatar">${esc(initials(name))}</span><span class="patient-result-info"><strong>${esc(name)}</strong><span>${esc(calcAge(p.birth_date))} yrs • ${esc(p.sex)} • ${esc(p.purok)}</span></span><i class="bi bi-check-circle-fill patient-result-check"></i></div>`;
          })
          .join("");
  }

  function stepNew() {
    body(
      `${banner()}${heading("Patient Information", "Enter the new patient's basic information. They will be added to the masterlist when you save.")}${patientRows().map(rowHTML).join("")}`,
    );
    fill($("wizardBody"), wizard.newPatient);
  }

  async function step4() {
    if (wizard.type === "prescription") await loadMedicines();
    if (wizard.step !== 4) return;
    const c = TYPE_CONFIG[wizard.type],
      status = SECTION("Consultation Status", [
        F("status", "Status", "select", { options: [FOLLOW_UP, DONE] }),
      ]);
    const details = CUSTOM_FORMS[wizard.type] ? CUSTOM_FORMS[wizard.type]() : c.sections.map(sectionHTML).join("");
    body(
      `${banner()}${heading(`${c.label} Details`, wizard.patientName ? `Follow-up consultation for ${titleCase(wizard.patientName)}.` : "Enter the information for this consultation.")}${details}${sectionHTML(status)}`,
    );
    fill($("wizardBody"), {
      consultation_date: today(),
      administered_date: today(),
      status: FOLLOW_UP,
      unit: "mg/dL",
    });
    if (wizard.type === "prenatal") {
      const sex = wizard.selectedPatient?.sex;
      if (sex && String(sex).toLowerCase() !== "female") {
        showError("Pre-natal consultations are available for female patients only.");
      }
    }
    syncRows($("wizardBody"));
  }

  async function goToStep(n) {
    showError("");
    wizard.step = n;
    $("wizardSteps")
      .querySelectorAll(".wizard-step")
      .forEach((s) => {
        const i = Number(s.dataset.step);
        s.classList.toggle("active", i === n);
        s.classList.toggle("done", i < n);
      });
    $("wizardBackBtn").classList.toggle("hidden", n === 1);
    $("wizardNextBtn").classList.toggle("hidden", n === 1);
    $("wizardNextBtn").textContent = n === 4 ? "Save Consultation" : "Next";
    await [null, step1, step2, step3, step4][n]();
  }

  function validate() {
    showError("");
    if (wizard.step === 3 && wizard.patientMode === "existing") {
      if (!wizard.selectedPatient) showError("Please select an existing patient.");
      return !!wizard.selectedPatient;
    }
    return $("consultation-form").reportValidity();
  }

  const handleNext = () => {
    if (!validate()) return;
    if (wizard.step === 3 && wizard.patientMode === "new")
      wizard.newPatient = collect($("wizardBody"));
    return wizard.step === 4
      ? saveConsultation(collect($("wizardBody")))
      : goToStep(wizard.step + 1);
  };

  const handleBack = () => {
    if (wizard.step === 3 && wizard.patientMode === "new")
      wizard.newPatient = collect($("wizardBody"));
    if (wizard.step > 1) goToStep(wizard.step - 1);
  };

  async function saveConsultation(consultation) {
    if (AppConfirm.isOpen) return;
    const isNewPatient = wizard.patientMode === "new";
    const request = {
      type: wizard.type,
      patient_mode: wizard.patientMode,
      patient_id: isNewPatient ? null : wizard.selectedPatient.id,
      patient: isNewPatient ? wizard.newPatient : null,
      follow_up_of: wizard.followUpOf,
      consultation,
    };
    showError("");
    const saved = await AppConfirm.open({
      title: isNewPatient ? "Add Patient" : "Save Consultation",
      message: isNewPatient
        ? `Add ${fullName(wizard.newPatient)} and save their consultation?`
        : "Save this consultation to the patient's records?",
      confirmText: isNewPatient ? "Add Patient" : "Save Consultation",
      onConfirm: () => api("create", { method: "POST", body: request }),
    });
    if (!saved) return;
    closeWizard();
    AppToast.show(isNewPatient ? "Patient added and consultation saved successfully." : "Consultation saved successfully.");
    currentPage = 1;
    await refresh();
    $("newConsultationBtn").focus();
  }

  const toggleModal = (id, open) => {
    $(id).classList.toggle("open", open);
    document.body.classList.toggle("modal-open", !!document.querySelector(".modal-overlay.open"));
  };
  const openWizard = () => {
    wizard = freshWizard();
    toggleModal("consultation-overlay", true);
    goToStep(1);
  };
  const closeWizard = () => {
    toggleModal("consultation-overlay", false);
    body("");
    showError("");
  };
  const closeEdit = () => {
    toggleModal("manage-overlay", false);
    $("manageBody").innerHTML = "";
    showError("", "manage-error");
    editing = null;
  };
  const CLOSERS = {
    "detail-overlay": () => toggleModal("detail-overlay", false),
    "manage-overlay": closeEdit,
    "patient-overlay": () => toggleModal("patient-overlay", false),
    "consultation-overlay": closeWizard,
  };

  const td = (v) => `<td>${esc(v)}</td>`;
  const btn = (cls, label, attrs) =>
    `<button type="button" class="row-btn row-btn-${cls}" ${attrs}>${label}</button>`;
  const actions = (view, edit) =>
    `<td><div class="row-actions">${btn("view", "View", view)}${btn("edit", "Edit", edit)}</div></td>`;
  const statusPill = (s) =>
    `<span class="status-pill ${s === DONE ? "status-done" : "status-followup"}">${esc(s)}</span>`;
  const typeChip = (key, fallback) => {
    const c = TYPE_CONFIG[key];
    return c
      ? `<span class="type-chip ${c.cls}"><i class="bi ${c.icon}"></i>${esc(c.label)}</span>`
      : `<span class="type-chip">${esc(fallback)}</span>`;
  };
  const person = (r) =>
    [titleCase(r.name), r.age, r.sex, ns(r.contact_number), ns(r.purok_name)]
      .map(td)
      .join("");
  const head = (cols) => `<tr>${cols.map((c) => `<th>${c}</th>`).join("")}</tr>`;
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

  const consultationRow = (r) =>
    `<tr>${person(r)}<td>${typeChip(r.type_key, r.type_name)}</td>${td(fmtDate(r.consultation_date))}<td>${statusPill(r.status_name)}</td>${actions(`data-act="view" data-id="${r.consultation_id}"`, `data-act="edit-consultation" data-id="${r.consultation_id}"`)}</tr>`;
  const masterlistRow = (r) =>
    `<tr>${person(r)}<td>${r.last_type_name ? typeChip(r.last_type_key, r.last_type_name) : NOT_STATED}</td>${td(fmtDate(r.last_visit))}<td>${r.last_status ? statusPill(r.last_status) : NOT_STATED}</td>${td(r.total_consultations)}${actions(`data-act="patient" data-patient="${r.patient_id}"`, `data-act="edit-patient" data-patient="${r.patient_id}"`)}</tr>`;

  async function loadTable() {
    const master = viewMode === "masterlist",
      message = (text) =>
        `<tr class="table-empty"><td colspan="${master ? 10 : 9}">${esc(text)}</td></tr>`;
    $("patientsTableHead").innerHTML = HEADS[viewMode];
    try {
      const data = await api(master ? "masterlist" : "list", {
        params: {
          page: currentPage,
          per_page: PAGE_SIZE,
          q: $("patientSearch").value.trim(),
          purok_id: $("purokFilter").value,
          type: master ? "" : $("typeFilter").value,
          patient_id: master ? selectedPatientId : 0,
        },
      });
      // The API runs the page through the OOP Pagination class, so trust its numbers.
      const pager = data.pagination;
      currentPage = pager.page;
      const items = Array.isArray(data.items) ? data.items : [];
      $("patientsBody").innerHTML = items.length
        ? items.map(master ? masterlistRow : consultationRow).join("")
        : message(master ? "No patients found." : "No consultations found.");
      Pagination.updateInfo("#showing-text", pager.page, pager.per_page, pager.total_items, "items");
      Pagination.render("#pagination", {
        page: pager.page,
        totalPages: pager.total_pages,
        onPageChange: (page) => {
          currentPage = page;
          loadTable();
        },
      });
    } catch (e) {
      $("patientsBody").innerHTML = message(e.message);
      Pagination.updateInfo("#showing-text", 1, PAGE_SIZE, 0, "items");
      Pagination.render("#pagination", { page: 1, totalPages: 0 });
    }
  }

  function setView(mode, patientId = 0) {
    const master = mode === "masterlist";
    viewMode = mode;
    currentPage = 1;
    selectedPatientId = master ? patientId : 0;
    $("tableViewLabel").textContent = master
      ? "Showing: Patient masterlist"
      : "Showing: All consultations";
    $("viewMasterlistBtn").classList.toggle("hidden", master);
    $("showConsultationsBtn").classList.toggle("hidden", !master);
    $("typeFilter").classList.toggle("hidden", master);
    loadTable();
  }

  const detailRows = (rows) =>
    rows
      .map(([l, v]) => `<dt>${esc(l)}</dt><dd>${esc(ns(v))}</dd>`)
      .join("");

  async function openDetail(id) {
    const d = await api("view", { params: { consultation_id: id } });
    $("detailBody").innerHTML = detailRows([
      ["Patient", d.patient.name],
      ["Age / Sex", `${d.patient.age} yrs • ${d.patient.sex}`],
      ["Contact", ns(d.patient.contact)],
      ["Purok", ns(d.patient.purok)],
      ["Consultation", d.type_name],
      ["Date", fmtDate(d.consultation_date)],
      ["Status", d.status],
      ...(d.details || []).map((x) => [x.label, x.value]),
    ]);
    followUp =
      (String(d.status).toLowerCase().replace(/[\s-]/g, "") === "forfollowup" ||
        (d.details || []).some((item) => item.label === "Next Visit" && item.value))
        ? { patientId: d.patient.id, type: d.type_key, name: d.patient.name, consultationId: id }
        : null;
    $("detailFollowUp").classList.toggle("hidden", !followUp);
    toggleModal("detail-overlay", true);
  }

  function startFollowUp() {
    if (!followUp || !TYPE_CONFIG[followUp.type]) return;

    wizard = {
      ...freshWizard(),
      type: followUp.type,
      selectedPatient: { id: followUp.patientId },
      patientName: followUp.name,
      followUpOf: followUp.consultationId,
    };

    toggleModal("detail-overlay", false);
    toggleModal("patient-overlay", false);
    toggleModal("consultation-overlay", true);
    goToStep(4);
  }

  const historyRow = (h) =>
    `<tr>${td(fmtDate(h.consultation_date))}<td>${typeChip(h.type_key, h.type_name)}</td><td>${statusPill(h.status_name)}</td><td><div class="row-actions">${btn("view", "View", `data-act="view" data-id="${h.consultation_id}"`)}</div></td></tr>`;

  async function openPatient(id) {
    const { patient: p, consultations: history = [] } = await api("patient", {
      params: { patient_id: id },
    });
    $("patientInfo").innerHTML = detailRows([
      ["Full name", titleCase(p.name)],
      ["Birth date", fmtDate(p.birth_date)],
      ["Age / Sex", `${p.age} yrs • ${p.sex}`],
      ["Contact", ns(p.contact)],
      ["Purok", ns(p.purok)],
      ["Registered", fmtDate(p.registered)],
      ["Total consultations", history.length],
    ]);
    $("patientHistory").innerHTML = history.length
      ? history.map(historyRow).join("")
      : `<tr class="table-empty"><td colspan="4">No consultations recorded yet.</td></tr>`;
    toggleModal("patient-overlay", true);
  }

  async function openEdit(kind, id) {
    const isPatient = kind === "patient";
    const d = await api(isPatient ? "patient" : "edit", {
      params: isPatient ? { patient_id: id } : { consultation_id: id },
    });
    if (isPatient) {
      $("manageBody").innerHTML = patientRows().map(rowHTML).join("");
      fill($("manageBody"), d.patient.raw);
    } else if (CUSTOM_FORMS[d.type]) {
      if (d.type === "prescription") await loadMedicines(id);
      $("manageBody").innerHTML = CUSTOM_FORMS[d.type](d.values.prescriptions || d.values.items || [{}]);
      fill($("manageBody"), { consultation_date: d.consultation_date, instructions: d.values.instructions || "", signature: d.values.signature || "" });
      syncRows($("manageBody"));
    } else {
      $("manageBody").innerHTML = TYPE_CONFIG[d.type].sections.map(sectionHTML).join("");
      fill($("manageBody"), { ...d.values, consultation_date: d.consultation_date });
    }
    $("manageTitle").textContent = isPatient ? "Edit Patient" : `Edit ${TYPE_CONFIG[d.type].label}`;
    editing = { kind, id };
    toggleModal("manage-overlay", true);
  }

  async function editAction(action, body, confirmation) {
    showError("", "manage-error");
    const completed = await AppConfirm.open({
      ...confirmation,
      onConfirm: () => api(action, { method: "POST", body }),
    });
    if (!completed) return;
    closeEdit();
    const messages = {
      update_patient: "Patient updated successfully.",
      update_consultation: "Consultation updated successfully.",
      archive_patient: "Patient and their consultations archived successfully.",
      archive_consultation: "Consultation archived successfully.",
    };
    AppToast.show(messages[action]);
    await refresh();
    $("patientSearch").focus();
  }

  function saveEdit() {
    if (!editing || AppConfirm.isOpen) return;
    if (!$("manage-form").reportValidity()) return;
    const { kind, id } = editing,
      data = collect($("manageBody"));
    const isPatient = kind === "patient";
    return editAction(
      isPatient ? "update_patient" : "update_consultation",
      isPatient ? { patient_id: id, patient: data } : { consultation_id: id, consultation: data },
      {
        title: isPatient ? "Save Patient Changes" : "Save Consultation Changes",
        message: isPatient ? `Save the changes to ${fullName(data)}'s patient information?` : "Save the changes to this consultation?",
        confirmText: "Save Changes",
      },
    );
  }

  function archiveEdit() {
    if (!editing || AppConfirm.isOpen) return;
    const { kind, id } = editing,
      isPatient = kind === "patient";
    return editAction(
      isPatient ? "archive_patient" : "archive_consultation",
      isPatient ? { patient_id: id } : { consultation_id: id },
      {
        title: isPatient ? "Archive Patient" : "Archive Consultation",
        message: isPatient
          ? "Archive this patient? All of their consultations will be archived too."
          : "Archive this consultation? The patient's other records will remain available.",
        confirmText: "Archive",
        workingText: "Archiving...",
        danger: true,
      },
    );
  }

  async function loadStats() {
    try {
      const s = await api("stats"),
        rate = s.total ? Math.round((s.completed / s.total) * 100) : 0;
      let acc = 0;
      $("statMonth").textContent = new Date().toLocaleDateString("en-US", { month: "long", year: "numeric" });
      $("totalConsultations").textContent = $("consultationTotal").textContent = s.total;
      $("followUpConsultations").textContent = s.follow_up;
      $("newPatients").textContent = s.new_patients;
      $("completedConsultations").textContent = s.completed;
      $("completionRate").textContent = `${rate}%`;
      $("completionBar").style.width = `${rate}%`;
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
  const alertError =
    (fn) =>
    async (...a) => {
      try {
        await fn(...a);
      } catch (e) {
        AppToast.show(e.message, "error");
      }
    };

  const firstPage = () => {
    currentPage = 1;
    loadTable();
  };
  const viewFromRow = alertError(async (e) => {
    const b = e.target.closest("button[data-act]");
    if (!b) return;
    const { act, id, patient } = b.dataset;
    if (act === "view") await openDetail(+id);
    if (act === "patient") await openPatient(+patient);
    if (act === "edit-consultation") await openEdit("consultation", +id);
    if (act === "edit-patient") await openEdit("patient", +patient);
  });

  on("newConsultationBtn", "click", openWizard);
  on("wizardNextBtn", "click", handleNext);
  on("wizardBackBtn", "click", handleBack);
  on("consultation-form", "submit", (e) => e.preventDefault());
  on("manage-form", "submit", (e) => e.preventDefault());
  on("manageSaveBtn", "click", saveEdit);
  on("manageArchiveBtn", "click", archiveEdit);
  on("detailFollowUpBtn", "click", startFollowUp);
  on("viewMasterlistBtn", "click", () => setView("masterlist"));
  on("showConsultationsBtn", "click", () => setView("consultations"));
  on("purokFilter", "change", () => { selectedPatientId = 0; firstPage(); });
  on("typeFilter", "change", firstPage);
  on("patientSearch", "input", debounce(() => { selectedPatientId = 0; firstPage(); }, 300));
  on("patientsBody", "click", viewFromRow);
  on("patientHistory", "click", viewFromRow);

  [
    ["consultation-modal-close", "consultation-overlay"],
    ["wizardCancelBtn", "consultation-overlay"],
    ["patient-close", "patient-overlay"],
    ["detail-close", "detail-overlay"],
    ["manage-close", "manage-overlay"],
    ["manageCancelBtn", "manage-overlay"],
  ].forEach(([btnId, overlay]) => on(btnId, "click", CLOSERS[overlay]));
  Object.entries(CLOSERS).forEach(([id, close]) =>
    on(id, "click", (e) => {
      if (e.target === $(id)) close();
    }),
  );
  document.addEventListener("keydown", (e) => {
    const top =
      e.key === "Escape" && Object.keys(CLOSERS).find((id) => $(id).classList.contains("open"));
    if (top) CLOSERS[top]();
  });

  on("wizardBody", "click", (e) => {
    const card = e.target.closest(".type-card"),
      row = e.target.closest(".patient-result");
    if (card) {
      wizard.type = card.dataset.type;
      goToStep(2);
    }
    if (row) {
      wizard.selectedPatient = wizard.patientResults.find((p) => String(p.id) === row.dataset.id);
      renderResults();
    }
  });
  bindDispensing("wizardBody");
  bindDispensing("manageBody");
  on("wizardBody", "change", (e) => {
    if (e.target.name === "patient_type") {
      wizard.patientMode = e.target.value;
      step2();
    }
  });
  on(
    "wizardBody",
    "input",
    debounce((e) => {
      if (e.target.id === "wizardPatientSearch") {
        wizard.patientSearchTerm = e.target.value;
        searchPatients();
      }
    }, 250),
  );

  (async () => {
    wizard = freshWizard();
    $("statMonth").textContent = new Date().toLocaleDateString("en-PH", {
      month: "long",
      year: "numeric",
    });
    $("typeFilter").insertAdjacentHTML(
      "beforeend",
      TYPE_ORDER.map((k) => `<option value="${k}">${esc(TYPE_CONFIG[k].label)}</option>`).join(""),
    );
    try {
      const meta = await api("meta");
      PUROKS = meta.puroks || [];
      VACCINES = meta.vaccines || [];
      FAMILY_ITEMS = meta.family_planning_items || [];
      $("purokFilter").insertAdjacentHTML(
        "beforeend",
        PUROKS.map((p) => `<option value="${esc(p.id)}">${esc(p.name)}</option>`).join(""),
      );
    } catch (e) {
      console.error("Reference data error:", e);
    }
    const link = new URLSearchParams(window.location.search);
    const consultationId = link.get("consultation_id");
    const patientId = link.get("patient_id");
    if (link.get("view") === "masterlist") {
      setView("masterlist", /^[1-9]\d*$/.test(patientId || "") ? Number(patientId) : 0);
      loadStats();
    } else {
      refresh();
    }
    try {
      if (/^[1-9]\d*$/.test(consultationId || "")) await openDetail(consultationId);
      else if (/^[1-9]\d*$/.test(patientId || "")) await openPatient(patientId);
    } catch (error) {
      AppToast.show(error.message || "This record is no longer available.", "error");
    }
  })();
})();