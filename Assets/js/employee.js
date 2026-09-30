// iBHIMS - Employees page
const API = "/iBHIMS/Api/employee.php";
const PAGE_SIZE = 10;
const SUPER_ADMIN = 1; // role_id of Super Admin

let roles = [];
let myRole = 0;
let currentPage = 1;
let editingId = null;
let deleteTarget = null;
let users = {}; // rows from the last list call, keyed by id

const FIELDS = ["first_name", "middle_name", "last_name", "role_id", "birth_date", "sex", "email", "contact_no", "address", "username", "status"];
const OVERLAYS = ["delete-overlay", "view-overlay", "form-overlay"];

/* ---------- helpers ---------- */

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
    if (isNaN(d)) return "—";
    return d.toLocaleDateString("en-US", { month: "long", day: "2-digit", year: "numeric" });
}

function shortDate(value) {
    const parts = String(value || "").slice(0, 10).split("-");
    if (parts.length < 3) return "—";
    return parts[1] + "-" + parts[2] + "-" + parts[0].slice(2);
}

function avatar(user) {
    if (user.photo) return `<img src="${esc(user.photo)}" alt="">`;
    return `<i class="bi bi-person-fill"></i>`;
}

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

// Admins can't touch Super Admin accounts. Super Admin can manage everyone.
function canManage(user) {
    return myRole === SUPER_ADMIN || user.role_id !== SUPER_ADMIN;
}

async function callApi(action, params = {}, method = "GET", body = null) {
    const url = API + "?" + new URLSearchParams({ action, ...params });
    const options = { method: method, credentials: "same-origin" };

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

/* ---------- table ---------- */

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

        // if we deleted the last row of the last page, go back one page
        const totalPages = Math.max(1, Math.ceil(data.total / PAGE_SIZE));
        if (currentPage > totalPages) {
            currentPage = totalPages;
            return loadTable();
        }

        let html = "";
        data.items.forEach(u => {
            users[u.id] = u;
            html += makeRow(u);
        });
        if (html === "") {
            html = `<tr class="table-empty"><td colspan="5">No employees found.</td></tr>`;
        }
        $("empBody").innerHTML = html;

        const start = (currentPage - 1) * PAGE_SIZE;
        if (data.total > 0) {
            $("showingText").textContent = `Showing ${start + 1} to ${start + data.items.length} of ${data.total} items`;
        } else {
            $("showingText").textContent = "Showing 0 to 0 of 0 items";
        }

        renderPagination(data.total, totalPages);
    } catch (e) {
        $("empBody").innerHTML = `<tr class="table-empty"><td colspan="5">${esc(e.message)}</td></tr>`;
        $("showingText").textContent = "Showing 0 to 0 of 0 items";
        $("pagination").innerHTML = "";
    }
}

function renderPagination(total, totalPages) {
    if (total <= PAGE_SIZE) {
        $("pagination").innerHTML = "";
        return;
    }

    let html = `<button type="button" data-page="${currentPage - 1}" ${currentPage === 1 ? "disabled" : ""}><i class="bi bi-chevron-left"></i></button>`;
    for (let i = 1; i <= totalPages; i++) {
        html += `<button type="button" class="${i === currentPage ? "active" : ""}" data-page="${i}">${i}</button>`;
    }
    html += `<button type="button" data-page="${currentPage + 1}" ${currentPage === totalPages ? "disabled" : ""}><i class="bi bi-chevron-right"></i></button>`;

    $("pagination").innerHTML = html;
}

/* ---------- stats ---------- */

async function loadStats() {
    try {
        const s = await callApi("stats");
        $("totalEmployees").textContent = s.total;
        $("totalRoles").textContent = s.roles;
        $("activeEmployees").textContent = s.active;
        $("inactiveEmployees").textContent = s.inactive;
        $("positionTotal").textContent = s.total + " total";

        // bar widths are relative to the biggest position
        let max = 1;
        s.by_position.forEach(p => {
            if (p.n > max) max = p.n;
        });

        let bars = "";
        s.by_position.forEach(p => {
            const width = (p.n / max) * 100;
            bars += `<div class="bar-row"><span title="${esc(p.name)}">${esc(p.name)}</span><div class="bar-track"><i style="width:${width}%"></i></div><strong>${p.n}</strong></div>`;
        });
        $("positionBars").innerHTML = bars;
    } catch (e) {
        console.error("Stats error:", e);
    }
}

function refresh() {
    loadTable();
    loadStats();
}

/* ---------- view (ID card) ---------- */

function openView(u) {
    $("viewPhoto").innerHTML = avatar(u);
    $("viewName").textContent = u.name;
    $("viewUser").textContent = u.username;
    $("viewBirth").textContent = longDate(u.birth_date);
    $("viewPosition").textContent = u.position;
    $("viewEmail").textContent = u.email || "—";
    $("viewCreated").textContent = shortDate(u.created_at);
    openModal("view-overlay");
}

/* ---------- add / edit ---------- */

// auto = generated, manual = typed, locked = editing (ID can't change)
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

    // password is required when adding, optional when editing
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
    if (!$("empForm").reportValidity()) return;
    if ($("password").value !== $("confirm_password").value) {
        showError("Passwords do not match.");
        return;
    }

    const isEdit = editingId !== null;
    const formData = new FormData($("empForm"));
    if (isEdit) formData.append("user_id", editingId);

    $("saveBtn").disabled = true;
    showError("");

    try {
        await callApi(isEdit ? "update" : "create", {}, "POST", formData);
        closeModal("form-overlay");
        if (!isEdit) currentPage = 1;
        refresh();
    } catch (e) {
        showError(e.message);
    }

    $("saveBtn").disabled = false;
}

/* ---------- delete ---------- */

function openDelete(u) {
    deleteTarget = u;
    $("delAvatar").innerHTML = avatar(u);
    $("delName").textContent = u.name;
    $("delMeta").textContent = u.position + " - " + u.username;
    showError("", "deleteError");
    openModal("delete-overlay");
}

async function confirmDelete() {
    try {
        await callApi("delete", {}, "POST", { user_id: deleteTarget.id });
        closeModal("delete-overlay");
        refresh();
    } catch (e) {
        showError(e.message, "deleteError");
    }
}

/* ---------- events ---------- */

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

$("addEmployeeBtn").addEventListener("click", () => openForm(null));
$("saveBtn").addEventListener("click", saveEmployee);
$("genBtn").addEventListener("click", generateId);
$("empForm").addEventListener("submit", e => e.preventDefault());
$("deleteConfirmBtn").addEventListener("click", confirmDelete);

document.querySelectorAll("input[name='id_mode']").forEach(radio => {
    radio.addEventListener("change", () => setIdMode(radio.value));
});

// one listener for the View / Edit / Delete buttons in the table
$("empBody").addEventListener("click", e => {
    const button = e.target.closest("button[data-act]");
    if (!button) return;

    const user = users[button.dataset.id];
    if (button.dataset.act === "view") openView(user);
    if (button.dataset.act === "edit") openForm(user);
    if (button.dataset.act === "delete") openDelete(user);
});

$("pagination").addEventListener("click", e => {
    const button = e.target.closest("button[data-page]");
    if (button && !button.disabled) {
        currentPage = Number(button.dataset.page);
        loadTable();
    }
});

// show / hide password
document.querySelectorAll(".pw-toggle").forEach(button => {
    button.addEventListener("click", () => {
        const input = $(button.dataset.target);
        const show = input.type === "password";
        input.type = show ? "text" : "password";
        button.innerHTML = show ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
    });
});

// profile picture: click or drag and drop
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

// close buttons, clicking the dark background, and Esc
const closeButtons = [
    ["view-close", "view-overlay"],
    ["form-close", "form-overlay"],
    ["formCancelBtn", "form-overlay"],
    ["delete-close", "delete-overlay"],
    ["deleteCancelBtn", "delete-overlay"]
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

/* ---------- start ---------- */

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
            // only a Super Admin can pick the Super Admin position
            if (myRole === SUPER_ADMIN || r.id !== SUPER_ADMIN) formOptions += option;
        });

        $("positionFilter").insertAdjacentHTML("beforeend", filterOptions);
        $("role_id").insertAdjacentHTML("beforeend", formOptions);
    } catch (e) {
        console.error("Reference data error:", e);
    }

    refresh();
}

init();