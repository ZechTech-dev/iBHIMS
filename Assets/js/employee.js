const API = "/iBHIMS/Api/employee.php";
const PAGE_SIZE = 10;
const SUPER_ADMIN = 1;

let roles = [];
let myRole = 0;
let currentPage = 1;
let editingId = null;
let users = {};

const FIELDS = ["first_name", "middle_name", "last_name", "role_id", "purok_id", "birth_date", "sex", "email", "contact_no", "address", "username", "status"];
const OVERLAYS = ["view-overlay", "form-overlay"];

const NOT_STATED = "Not stated";

function show(value) {
    const text = String(value ?? "").trim();
    return text === "" || /^(not stated|—|--|-)$/i.test(text) ? NOT_STATED : text;
}

function $(id) {
    return document.getElementById(id);
}

function esc(value) {
    const div = document.createElement("div");
    div.textContent = value == null ? "" : value;
    return div.innerHTML.replace(/"/g, "&quot;");
}

function longDate(value) {
    const d = new Date(String(value || "").slice(0, 10) + "T00:00:00");
    if (isNaN(d)) return NOT_STATED;
    return d.toLocaleDateString("en-US", { month: "long", day: "2-digit", year: "numeric" });
}

function shortDate(value) {
    const parts = String(value || "").slice(0, 10).split("-");
    if (parts.length < 3) return NOT_STATED;
    return parts[1] + "-" + parts[2] + "-" + parts[0].slice(2);
}

function avatar(user) {
    if (user.photo) return `<img src="${esc(user.photo)}" alt="" data-avatar>`;
    return `<i class="bi bi-person-fill"></i>`;
}

// Older accounts can point at photos that no longer exist; show the default icon instead of a broken image.
document.addEventListener("error", e => {
    const img = e.target;
    if (!(img instanceof HTMLImageElement) || !img.hasAttribute("data-avatar")) return;
    const icon = document.createElement("i");
    icon.className = "bi bi-person-fill";
    img.replaceWith(icon);
}, true);

function showError(message, id = "empFormError") {
    $(id).textContent = message;
    $(id).classList.toggle("hidden", !message);
}

function openModal(id) {
    $(id).classList.add("open");
    document.body.classList.add("modal-open");
}

function closeModal(id) {
    $(id).classList.remove("open");
    if (!document.querySelector(".modal-overlay.open")) {
        document.body.classList.remove("modal-open");
    }
}

function canManage(user) {
    return myRole === SUPER_ADMIN || user.role_id !== SUPER_ADMIN;
}

async function callApi(action, params = {}, method = "GET", body = null) {
    const url = API + "?" + new URLSearchParams({ action, ...params });
    const options = { method: method, credentials: "same-origin" };

    if (method === "GET") options.cache = "no-store";

    if (body instanceof FormData) {
        options.body = body;
    } else if (body) {
        options.headers = { "Content-Type": "application/json" };
        options.body = JSON.stringify(body);
    }

    let res;
    try {
        res = await fetch(url, options);
    } catch (e) {
        throw new Error("Cannot connect to the server. Check that Apache and PHP are running.");
    }

    let json;
    try {
        json = await res.json();
    } catch (e) {
        throw new Error("The server returned an invalid response.");
    }

    if (!json.success) throw new Error(json.message);
    return json.data;
}

function actionButton(type, icon, label, id) {
    return `<button type="button" class="row-btn row-btn-${type}" data-act="${type}" data-id="${id}"><i class="bi ${icon}"></i>${label}</button>`;
}

function makeRow(u) {
    let buttons = actionButton("view", "bi-eye", "View", u.id);
    if (canManage(u)) {
        buttons += actionButton("edit", "bi-pencil-square", "Edit", u.id);
        buttons += actionButton("delete", "bi-trash", "Delete", u.id);
    }

    const pillClass = u.status === "Active" ? "status-active" : "status-inactive";

    return `<tr>
        <td><div class="emp-name"><span class="avatar">${avatar(u)}</span>${esc(u.name)}</div></td>
        <td>${esc(u.position)}</td>
        <td>${esc(u.purok_name || "All Puroks")}</td>
        <td>${esc(u.username)}</td>
        <td><span class="status-pill ${pillClass}">${esc(u.status)}</span></td>
        <td><div class="row-actions">${buttons}</div></td>
    </tr>`;
}

async function loadTable() {
    try {
        const data = await callApi("list", {
            page: currentPage,
            per_page: PAGE_SIZE,
            q: $("empSearch").value.trim(),
            role_id: $("positionFilter").value
        });

        const pager = data.pagination;
        currentPage = pager.page;

        users = {};
        let html = "";
        data.items.forEach(u => {
            users[u.id] = u;
            html += makeRow(u);
        });
        if (html === "") {
            html = `<tr class="table-empty"><td colspan="6">No employees found.</td></tr>`;
        }
        $("empBody").innerHTML = html;

        Pagination.updateInfo("#showingText", pager.page, pager.per_page, pager.total_items, "items");
        Pagination.render("#pagination", {
            page: pager.page,
            totalPages: pager.total_pages,
            onPageChange: page => {
                currentPage = page;
                loadTable();
            }
        });
    } catch (e) {
        $("empBody").innerHTML = `<tr class="table-empty"><td colspan="6">${esc(e.message)}</td></tr>`;
        Pagination.updateInfo("#showingText", 1, PAGE_SIZE, 0, "items");
        Pagination.render("#pagination", { page: 1, totalPages: 0 });
    }
}

async function loadStats() {
    try {
        const s = await callApi("stats");
        $("totalEmployees").textContent = s.total;
        $("totalRoles").textContent = s.roles;
        $("activeEmployees").textContent = s.active;
        $("inactiveEmployees").textContent = s.inactive;
        $("positionTotal").textContent = s.by_position.length + " in use";

        const activeShare = s.total ? (s.active / s.total) * 100 : 0;
        $("statusSplit").style.setProperty("--active", activeShare + "%");

        const ROLE_ICONS = [
            ["super", "bi-shield-check"],
            ["admin", "bi-person-gear"],
            ["captain", "bi-award"],
            ["bhw", "bi-heart-pulse"],
            ["nurse", "bi-clipboard2-pulse"]
        ];
        const iconFor = name => {
            const key = String(name).toLowerCase();
            const hit = ROLE_ICONS.find(([word]) => key.includes(word));
            return hit ? hit[1] : "bi-person-badge";
        };

        let cards = "";
        s.by_position.forEach((p, i) => {
            const pct = s.total ? Math.round((p.n / s.total) * 100) : 0;
            cards += `<div class="role-card" style="--share:${pct}%">
                <span class="role-icon"><i class="bi ${iconFor(p.name)}"></i></span>
                <p class="role-name" title="${esc(p.name)}">${esc(p.name)}</p>
                <p class="role-count">${p.n}<span>${pct}% of staff</span></p>
                <div class="role-bar" aria-hidden="true"><i></i></div>
            </div>`;
        });
        $("positionBars").innerHTML = cards || `<p class="role-empty">No employees yet.</p>`;
    } catch (e) {
        console.error("Stats error:", e);
    }
}

function refresh() {
    loadTable();
    loadStats();
}

function openView(u) {
    $("viewPhoto").innerHTML = avatar(u);
    $("viewName").textContent = u.name;
    $("viewUser").textContent = u.username;
    $("viewBirth").textContent = longDate(u.birth_date);
    $("viewSex").textContent = show(u.sex);
    $("viewPosition").textContent = u.position;
    $("viewPurok").textContent = u.purok_name || "All Puroks";
    $("viewEmail").textContent = show(u.email);
    $("viewContact").textContent = show(u.contact_no);
    $("viewAddress").textContent = show(u.address);
    $("viewCreated").textContent = shortDate(u.created_at);
    openModal("view-overlay");
}

function setIdMode(mode) {
    $("username").readOnly = mode !== "manual";
    $("genBtn").disabled = mode !== "auto";
    const radioValue = mode === "manual" ? "manual" : "auto";
    document.querySelector(`input[name="id_mode"][value="${radioValue}"]`).checked = true;
}

function setPreview(src) {
    $("photoPreview").src = src || "";
    $("photoPreview").classList.toggle("hidden", !src);
    $("dropHint").classList.toggle("hidden", !!src);
}

function hidePasswords() {
    ["password", "confirm_password"].forEach(id => {
        $(id).type = "password";
    });
    document.querySelectorAll(".pw-toggle").forEach(button => {
        button.innerHTML = '<i class="bi bi-eye"></i>';
    });
}

function syncPurokField() {
    const role = Number($("role_id").value || 0);
    const select = $("purok_id");
    if (!select) return;
    const bhw = role === 4;
    select.disabled = !bhw;
    select.required = false;
    if (!bhw) select.value = "";
}

function openForm(user) {
    editingId = user ? user.id : null;
    $("empForm").reset();

    $("formTitle").textContent = user ? "Edit Employee" : "Add Employee";
    $("formSub").textContent = user ? "Update the employee's information below" : "Fill in the information below to add new employee";
    $("saveBtn").textContent = user ? "Save Changes" : "Add Employee";

    $("idModes").classList.toggle("hidden", !!user);
    $("genBtn").classList.toggle("hidden", !!user);
    $("statusRow").classList.toggle("hidden", !user);

    if (user) {
        FIELDS.forEach(name => {
            $(name).value = user[name] ?? "";
        });
    }

    setIdMode(user ? "locked" : "auto");
    setPreview(user ? user.photo : null);
    syncPurokField();

    $("password").required = !user;
    $("confirm_password").required = !user;
    $("pwLabel").innerHTML = user ? "New Password <small>(leave blank to keep)</small>" : "Password <b>*</b>";
    $("pw2Label").innerHTML = user ? "Confirm New Password" : "Confirm Password <b>*</b>";
    hidePasswords();

    showError("");
    openModal("form-overlay");
}

async function generateId() {
    const first = $("first_name").value.trim();
    const last = $("last_name").value.trim();
    const role = $("role_id").value;

    if (!first || !last || !role) {
        showError("Fill in the name and position first to generate an ID.");
        return;
    }

    showError("");
    try {
        $("username").value = await callApi("username", { first_name: first, last_name: last, role_id: role });
    } catch (e) {
        showError(e.message);
    }
}

async function saveEmployee() {
    if (AppConfirm.isOpen) return;
    if (!$("empForm").reportValidity()) return;
    if ($("password").value !== $("confirm_password").value) {
        showError("Passwords do not match.");
        return;
    }

    const isEdit = editingId !== null;
    const formData = new FormData($("empForm"));
    if (isEdit) formData.append("user_id", editingId);

    showError("");
    const name = [$("first_name").value, $("last_name").value].join(" ").trim();
    const saved = await AppConfirm.open({
        title: isEdit ? "Save Employee Changes" : "Add Employee",
        message: isEdit ? `Save the changes to ${name}'s employee information?` : `Add ${name} as an employee?`,
        confirmText: isEdit ? "Save Changes" : "Add Employee",
        onConfirm: () => callApi(isEdit ? "update" : "create", {}, "POST", formData),
    });
    if (!saved) return;
    closeModal("form-overlay");
    AppToast.show(isEdit ? "Employee updated successfully." : "Employee added successfully.");
    if (!isEdit) currentPage = 1;
    refresh();
    $("addEmployeeBtn").focus();
}

async function openDelete(u) {
    const deleted = await AppConfirm.open({
        title: "Delete Employee",
        message: `Permanently delete ${u.name}'s employee account? This cannot be undone. Accounts with linked records must be set to Inactive instead.`,
        confirmText: "Delete",
        workingText: "Deleting...",
        danger: true,
        onConfirm: () => callApi("delete", {}, "POST", { user_id: u.id }),
    });
    if (!deleted) return;
    AppToast.show("Employee deleted successfully.");
    refresh();
    $("empSearch").focus();
}

function goToFirstPage() {
    currentPage = 1;
    loadTable();
}

let searchTimer;
$("empSearch").addEventListener("input", () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(goToFirstPage, 300);
});
$("positionFilter").addEventListener("change", goToFirstPage);
$("role_id").addEventListener("change", () => { syncPurokField(); });

$("addEmployeeBtn").addEventListener("click", () => openForm(null));
$("saveBtn").addEventListener("click", saveEmployee);
$("genBtn").addEventListener("click", generateId);
$("empForm").addEventListener("submit", e => e.preventDefault());

document.querySelectorAll("input[name='id_mode']").forEach(radio => {
    radio.addEventListener("change", () => setIdMode(radio.value));
});

$("empBody").addEventListener("click", e => {
    const button = e.target.closest("button[data-act]");
    if (!button) return;

    const user = users[button.dataset.id];
    if (button.dataset.act === "view") openView(user);
    if (button.dataset.act === "edit") openForm(user);
    if (button.dataset.act === "delete") openDelete(user);
});

document.querySelectorAll(".pw-toggle").forEach(button => {
    button.addEventListener("click", () => {
        const input = $(button.dataset.target);
        const show = input.type === "password";
        input.type = show ? "text" : "password";
        button.innerHTML = show ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
    });
});

$("empPhoto").addEventListener("change", e => {
    const file = e.target.files[0];
    if (file) setPreview(URL.createObjectURL(file));
});
$("dropzone").addEventListener("dragover", e => e.preventDefault());
$("dropzone").addEventListener("drop", e => {
    e.preventDefault();
    const file = e.dataTransfer.files[0];
    if (file) {
        $("empPhoto").files = e.dataTransfer.files;
        setPreview(URL.createObjectURL(file));
    }
});

const closeButtons = [
    ["view-close", "view-overlay"],
    ["form-close", "form-overlay"],
    ["formCancelBtn", "form-overlay"]
];
closeButtons.forEach(pair => {
    $(pair[0]).addEventListener("click", () => closeModal(pair[1]));
});

OVERLAYS.forEach(id => {
    $(id).addEventListener("click", e => {
        if (e.target === $(id)) closeModal(id);
    });
});

document.addEventListener("keydown", e => {
    if (e.key !== "Escape") return;
    for (const id of OVERLAYS) {
        if ($(id).classList.contains("open")) {
            closeModal(id);
            break;
        }
    }
});

async function init() {
    try {
        const meta = await callApi("meta");
        roles = meta.roles;
        myRole = meta.my_role;

        let filterOptions = "";
        let formOptions = "";
        roles.forEach(r => {
            const option = `<option value="${r.id}">${esc(r.name)}</option>`;
            filterOptions += option;

            if (myRole === SUPER_ADMIN || r.id !== SUPER_ADMIN) formOptions += option;
        });

        $("positionFilter").insertAdjacentHTML("beforeend", filterOptions);
        $("role_id").insertAdjacentHTML("beforeend", formOptions);
        const purokOptions = (meta.puroks || []).map(p => `<option value="${p.id}">${esc(p.name)}</option>`).join("");
        $("purok_id").insertAdjacentHTML("beforeend", purokOptions);
        syncPurokField();
    } catch (e) {
        console.error("Reference data error:", e);
    }

    refresh();
}

init();

window.addEventListener("pageshow", event => {
    if (event.persisted) refresh();
});

document.addEventListener("visibilitychange", () => {
    if (!document.hidden) loadTable();
});