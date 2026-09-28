// Load inventory records and totals.


let currentPage = 1;
let currentCategory = '';
let currentSearch = '';
let currentStatus = '';
let inventoryRequestId = 0;
let editReturnFocus = null;

const project_base = '/iBHIMS/';
const API_base = project_base + 'Api/';

const inventory_API = API_base + 'inventory.php';
const get_medicine_API = API_base + 'get-medicine.php';
const delete_medicine_API= API_base + 'delete-medicine.php';
const delete_all_expired_API = API_base + 'delete-medicine.php';
const update_medicine_API = API_base + 'update-medicine.php';

// read api response
async function readApiResponse(response, actionName) {

    const text = await response.text();

    let result = null;

    try {

        result = text ? JSON.parse(text) : null;

    } catch (error) {

        if (!response.ok) {

            throw new Error(
                `${actionName}: HTTP Error ${response.status}.`
            );

        }

        throw new Error(
            `${actionName}: The server returned an invalid response.`
        );

    }

    if (!response.ok) {

        throw new Error(
            (result && result.message)
                ? result.message
                : `${actionName}: HTTP Error ${response.status}.`
        );

    }

    if (!result) {

        throw new Error(
            `${actionName}: Empty response from server.`
        );

    }

    return result;

}

// load inventory
async function loadInventory() {

    const requestId = ++inventoryRequestId;

    try {

        const url = new URL(
            inventory_API,
            window.location.origin
        );

        url.searchParams.set(
            'page',
            currentPage
        );

        if (currentCategory !== '') {

            url.searchParams.set(
                'category',
                currentCategory
            );

        }

        if (currentSearch !== '') {

            url.searchParams.set(
                'search',
                currentSearch
            );

        }

        if (currentStatus !== '') {

            url.searchParams.set(
                'status',
                currentStatus
            );

        }

        const response = await fetch(
            url.toString()
        );

        if (!response.ok) {

            throw new Error(
                `HTTP Error: ${response.status}`
            );

        }

        const result = await response.json();

        if (requestId !== inventoryRequestId) return;

        if (!result.success) {

            throw new Error(
                result.message ||
                'Failed to load inventory.'
            );

        }

        updateStatistics(
            result.statistics
        );

        updateStockOverview(
            result.stock_overview
        );

        renderRecentStock(
            result.recent_stock
        );

        renderExpiringMedicines(
            result.expiring_medicines
        );

        renderMedicineTable(
            result.medicines
        );

        updatePagination(
            result.pagination
        );

    } catch (error) {

        if (requestId !== inventoryRequestId) return;

        console.error(
            'Inventory API Error:',
            error
        );

        showInventoryError(
            error.message
        );

    }

}

// update statistics
function updateStatistics(statistics) {

    if (!statistics) {
        return;
    }

    const totalMedicine =
        document.getElementById(
            'total-medicine'
        );

    const totalStock =
        document.getElementById(
            'total-stock'
        );

    const lowStock =
        document.getElementById(
            'low-stock'
        );

    const expired =
        document.getElementById(
            'expired'
        );

    if (totalMedicine) {

        totalMedicine.textContent =
            Number(
                statistics.total_medicines || 0
            ).toLocaleString();

    }

    if (totalStock) {

        totalStock.textContent =
            Number(
                statistics.total_stock || 0
            ).toLocaleString();

    }

    if (lowStock) {

        lowStock.textContent =
            Number(
                statistics.low_stock || 0
            ).toLocaleString();

    }

    if (expired) {

        expired.textContent =
            Number(
                statistics.expired || 0
            ).toLocaleString();

    }

}

// update stock overview
function updateStockOverview(data) {

    if (!data) {
        return;
    }

    const total =
        Number(data.total) || 0;

    const inStock =
        Number(data.in_stock) || 0;

    const lowStock =
        Number(data.low_stock) || 0;

    const outOfStock =
        Number(data.out_of_stock) || 0;

    const expired =
        Number(data.expired) || 0;

    const inStockPercentage =
        total > 0
            ? (inStock / total) * 100
            : 0;

    const lowStockPercentage =
        total > 0
            ? (lowStock / total) * 100
            : 0;

    const outOfStockPercentage =
        total > 0
            ? (outOfStock / total) * 100
            : 0;

    const expiredPercentage =
        total > 0
            ? (expired / total) * 100
            : 0;

    const inStockSegment =
        document.getElementById(
            'donut-in-stock'
        );

    const lowStockSegment =
        document.getElementById(
            'donut-low-stock'
        );

    const outStockSegment =
        document.getElementById(
            'donut-out-stock'
        );

    const expiredSegment =
        document.getElementById(
            'donut-expired'
        );

    if (inStockSegment) {

        inStockSegment.setAttribute(
            'stroke-dasharray',
            `${inStockPercentage} ${100 - inStockPercentage}`
        );

        inStockSegment.setAttribute(
            'stroke-dashoffset',
            '0'
        );

    }

    if (lowStockSegment) {

        lowStockSegment.setAttribute(
            'stroke-dasharray',
            `${lowStockPercentage} ${100 - lowStockPercentage}`
        );

        lowStockSegment.setAttribute(
            'stroke-dashoffset',
            `${-inStockPercentage}`
        );

    }

    if (outStockSegment) {

        outStockSegment.setAttribute(
            'stroke-dasharray',
            `${outOfStockPercentage} ${100 - outOfStockPercentage}`
        );

        outStockSegment.setAttribute(
            'stroke-dashoffset',
            `${-(inStockPercentage + lowStockPercentage)}`
        );

    }

    if (expiredSegment) {

        expiredSegment.setAttribute(
            'stroke-dasharray',
            `${expiredPercentage} ${100 - expiredPercentage}`
        );

        expiredSegment.setAttribute(
            'stroke-dashoffset',
            `${-(inStockPercentage + lowStockPercentage + outOfStockPercentage)}`
        );

    }

    const legendInStock =
        document.getElementById(
            'legend-in-stock'
        );

    const legendLowStock =
        document.getElementById(
            'legend-low-stock'
        );

    const legendOutStock =
        document.getElementById(
            'legend-out-stock'
        );

    const legendExpired =
        document.getElementById(
            'legend-expired'
        );

    const legendTotal =
        document.getElementById(
            'legend-total'
        );

    if (legendInStock) {

        legendInStock.textContent =
            `${inStock} (${Math.round(inStockPercentage)}%)`;

    }

    if (legendLowStock) {

        legendLowStock.textContent =
            `${lowStock} (${Math.round(lowStockPercentage)}%)`;

    }

    if (legendOutStock) {

        legendOutStock.textContent =
            `${outOfStock} (${Math.round(outOfStockPercentage)}%)`;

    }

    if (legendExpired) {

        legendExpired.textContent =
            `${expired} (${Math.round(expiredPercentage)}%)`;

    }

    if (legendTotal) {

        legendTotal.textContent =
            total;

    }

}

// render recent stock
function renderRecentStock(records) {

    const container =
        document.getElementById(
            'recent-stock-list'
        );

    if (!container) {
        return;
    }

    container.innerHTML = '';

    if (
        !records ||
        records.length === 0
    ) {

        container.innerHTML = `

            <li>

                <div class="stock-count-info">

                    <p class="stock-count-title">
                        No stock counts found.
                    </p>

                </div>

            </li>

        `;

        return;
    }

    
    records.forEach(row => {

        let pillClass =
            'pill-yellow';

        if (
            row.status === 'Completed'
        ) {

            pillClass =
                'pill-green';

        }

        else if (
            row.status === 'Cancelled'
        ) {

            pillClass =
                'pill-red';

        }

        const li =
            document.createElement('li');

        li.innerHTML = `

            <div class="stock-count-icon">

                <svg
                    viewBox="0 0 24 24"
                    width="16"
                    height="16"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                >

                    <rect
                        x="3"
                        y="4"
                        width="18"
                        height="18"
                        rx="2"
                    />

                    <path
                        d="M16 2v4M8 2v4M3 10h18"
                    />

                </svg>

            </div>

            <div class="stock-count-info">

                <p class="stock-count-title">
                    ${escapeHTML(
                        row.count_date ?? ''
                    )}
                </p>

                <p class="stock-count-sub">
                    Counted by:
                    ${escapeHTML(
                        row.counted_by ?? ''
                    )}
                </p>

                <p class="stock-count-sub">
                    Notes:
                    ${escapeHTML(
                        row.notes ?? ''
                    )}
                </p>

            </div>

            <span class="pill ${pillClass}">

                ${escapeHTML(
                    row.status ?? ''
                )}

            </span>

        `;

        container.appendChild(li);

    });

}

let expiringMedicinesData = [];

// render expiring medicines
function renderExpiringMedicines(records) {

    expiringMedicinesData = Array.isArray(records) ? records : [];

    const container =
        document.getElementById(
            'expiring-list'
        );

    const allExpiringList =
        document.getElementById(
            'all-expiring-list'
        );

    if (container) {

        container.innerHTML = '';

        if (
            !records ||
            records.length === 0
        ) {

            container.innerHTML = `

                <li>

                    <div class="expiring-info">

                        <p class="expiring-name">
                            No medicines expiring soon.
                        </p>

                    </div>

                </li>

            `;

        } else {

            const visibleRecords =
                records.slice(0, 3);

            visibleRecords.forEach(
                
                row => {

                    const li =
                        document.createElement(
                            'li'
                        );

                    li.innerHTML = `

                        <div class="expiring-info">

                            <p class="expiring-name">

                                ${escapeHTML(
                                    row.medicine_name ?? ''
                                )}

                            </p>

                            <p class="expiring-date">

                                ${escapeHTML(
                                    row.expiration_date ?? ''
                                )}

                            </p>

                        </div>

                        <span class="pill pill-yellow">

                            ${escapeHTML(
                                row.days_left ?? 0
                            )}

                            day(s) left

                        </span>

                    `;

                    container.appendChild(
                        li
                    );

                }
            );

        }

    }

    if (allExpiringList) {

        allExpiringList.innerHTML = '';

        if (
            !records ||
            records.length === 0
        ) {

            allExpiringList.innerHTML = `

                <div class="no-expiring-medicines">

                    <p>
                        No medicines are expiring soon.
                    </p>

                </div>

            `;

            return;

        }

        records.forEach(
            
            row => {

                const item =
                    document.createElement(
                        'div'
                    );

                item.className =
                    'expiring-medicine-item';

                item.innerHTML = `

                    <div class="expiring-medicine-icon">

                        <svg
                            viewBox="0 0 24 24"
                            width="24"
                            height="24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        >

                            <rect
                                x="3"
                                y="4"
                                width="18"
                                height="18"
                                rx="2"
                            ></rect>

                            <path
                                d="M16 2v4M8 2v4M3 10h18"
                            ></path>

                        </svg>

                    </div>

                    <div class="expiring-medicine-info">

                        <h3>

                            ${escapeHTML(
                                row.medicine_name ?? ''
                            )}

                        </h3>

                        <p class="expiring-medicine-date">

                            Expiration Date:
                            ${escapeHTML(
                                row.expiration_date ?? ''
                            )}

                        </p>

                        <span class="expiring-days">

                            ${escapeHTML(
                                row.days_left ?? 0
                            )}
                            day(s) left

                        </span>

                    </div>

                `;

                allExpiringList.appendChild(
                    item
                );

            }
        );

    }

}

// setup expiring medicines modal
function setupExpiringMedicinesModal() {

    const openButton =
        document.getElementById(
            'view-expiring-btn'
        );

    const overlay =
        document.getElementById(
            'expiring-medicines-overlay'
        );

    const closeButton =
        document.getElementById(
            'expiring-medicines-close'
        );

    const container =
        document.getElementById(
            'all-expiring-list'
        );

    if (
        !openButton ||
        !overlay ||
        !closeButton ||
        !container
    ) {

        return;

    }

    // open modal
    function openModal() {

        renderAllExpiringMedicines();

        overlay.classList.add(
            'open'
        );

    }

    // Modals

    // close modal
    function closeModal() {

        overlay.classList.remove(
            'open'
        );

    }

    openButton.addEventListener(
        'click',
        openModal
    );

    closeButton.addEventListener(
        'click',
        closeModal
    );

    overlay.addEventListener(
        'click',
        
        function (event) {

            if (
                event.target === overlay
            ) {

                closeModal();

            }

        }
    );

    document.addEventListener(
        'keydown',
        function (event) {

            if (
                event.key === 'Escape' &&
                overlay.classList.contains(
                    'open'
                )
            ) {

                closeModal();

            }

        }
    );

}

// render all expiring medicines
function renderAllExpiringMedicines() {

    const container =
        document.getElementById(
            'all-expiring-list'
        );

    if (!container) {
        return;
    }

    container.innerHTML = '';

    if (
        !expiringMedicinesData ||
        expiringMedicinesData.length === 0
    ) {

        container.innerHTML = `

            <div class="expiring-empty">

                No medicines are expiring soon.

            </div>

        `;

        return;
    }

    expiringMedicinesData.forEach(
        // arrow-function callback
        medicine => {

            const card =
                document.createElement('div');

            card.className =
                'expiring-medicine-item';

            card.innerHTML = `

                <p class="expiring-medicine-name">

                    ${escapeHTML(
                        medicine.medicine_name ?? ''
                    )}

                </p>

                <div class="expiring-medicine-date">

                    <svg
                        viewBox="0 0 24 24"
                        width="15"
                        height="15"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >

                        <rect
                            x="3"
                            y="4"
                            width="18"
                            height="18"
                            rx="2"
                        ></rect>

                        <path
                            d="M16 2v4M8 2v4M3 10h18"
                        ></path>

                    </svg>

                    <span>

                        Expires:

                        ${escapeHTML(
                            medicine.expiration_date ?? ''
                        )}

                    </span>

                </div>

                <span class="expiring-days-left">

                    ${escapeHTML(
                        medicine.days_left ?? 0
                    )}

                    day(s) left

                </span>

            `;

            container.appendChild(
                card
            );

        }
    );

}

// render medicine table
function renderMedicineTable(records) {

    const tbody =
        document.getElementById(
            'inventory-body'
        );

    if (!tbody) {
        return;
    }

    tbody.innerHTML = '';

    if (
        !records ||
        records.length === 0
    ) {

        const hasFilters = Boolean(currentSearch || currentCategory || currentStatus);

        tbody.innerHTML = `

            <tr>

                    <td
                        colspan="6"
                        class="inventory-empty"
                    >

                        ${hasFilters ? 'No medicines match your search or filters.' : 'No medicines in inventory yet.'}

                    </td>

            </tr>

        `;

        return;
    }

    
    records.forEach(medicine => {

        const medicineName = String(medicine.medicine_name ?? '');
        const status = String(medicine.status ?? '').trim();
        const statusClass = {
            'In Stock': 'status-instock',
            'Low Stock': 'status-lowstock',
            'Out of Stock': 'status-outstock',
            'Expired': 'status-expired',
            'Inactive': 'status-inactive'
        }[status] || '';

        const row =
            document.createElement('tr');

        row.innerHTML = `

            <td>

                ${escapeHTML(
                    medicineName
                )}

            </td>

            <td>

                ${escapeHTML(
                    medicine.category ?? ''
                )}

            </td>

            <td>

                <span class="status-pill ${statusClass}">${escapeHTML(status || 'Unknown')}</span>

            </td>

            <td>

                ${escapeHTML(
                    medicine.stock_units ?? 0
                )}

            </td>

            <td>

                ${escapeHTML(
                    medicine.expiration_date ?? ''
                )}

            </td>

            <td>

    <div class="action-buttons">

        ${
            userRole === "BHW"
            ? `
                <button
                    type="button"
                    class="action-btn stock-btn"
                    title="Update Stock"
                    aria-label="Update stock"
                    data-id="${medicine.medicine_id ?? ''}"
                >
                    Edit
                </button>
            `
            : `
                <button
                    type="button"
                    class="action-btn edit-btn"
                    title="Edit Medicine"
                    aria-label="Edit medicine"
                    data-id="${medicine.medicine_id ?? ''}"
                >
                    Edit
                </button>

                <button
                    type="button"
                    class="action-btn delete-btn"
                    title="Delete Medicine"
                    aria-label="Delete medicine"
                    data-id="${medicine.medicine_id ?? ''}"
                >
                    Delete
                </button>
            `
        }

    </div>

</td>
        `;

        const editButton =
            row.querySelector(
                '.edit-btn'
            );

        if (editButton) {

            editButton.setAttribute('aria-label', `Edit ${medicineName}`);

            editButton.addEventListener(
                'click',
                
                function () {

                    const medicineId =
                        this.dataset.id;

                    editMedicine(
                        medicineId
                    );

                }
            );

        }

        const stockButton =
            row.querySelector(
                '.stock-btn'
            );

        if (stockButton) {

            stockButton.setAttribute('aria-label', `Update stock for ${medicineName}`);

            stockButton.addEventListener(
                'click',
                function () {
                    const medicineId = this.dataset.id;
                    editMedicine(medicineId);
                }
            );

        }

        const deleteButton =
            row.querySelector(
                '.delete-btn'
            );

        if (deleteButton) {

            deleteButton.setAttribute('aria-label', `Delete ${medicineName}`);

            deleteButton.addEventListener(
                'click',
                
                function () {

                    const medicineId =
                        this.dataset.id;

                    openDeleteMedicineModal(medicineId, medicineName, this);

                }
            );

        }

        tbody.appendChild(row);

    });

}

// edit medicine
async function editMedicine(medicineId) {

    editReturnFocus = document.activeElement;

    if (!medicineId) {

        alert(
            'Invalid medicine ID.'
        );

        return;
    }

    try {

        console.log(
            'Loading medicine:',
            medicineId
        );

        const url =
            new URL(
                get_medicine_API,
                window.location.origin
            );

        url.searchParams.set(
            'medicine_id',
            medicineId
        );

        const response =
            await fetch(
                url.toString(),
                {
                    method: 'GET',
                    cache: 'no-store'
                }
            );

        const result =
            await readApiResponse(
                response,
                'Load medicine'
            );

        console.log(
            'Edit Medicine API Response:',
            result
        );

        if (!result.success) {

            throw new Error(
                result.message ||
                'Unable to retrieve medicine.'
            );

        }

        const medicine =
            result.medicine;

        if (!medicine || String(medicine.medicine_id) !== String(medicineId)) {

            throw new Error(
                'Medicine record not found.'
            );

        }

        const medicineIdField =
            document.getElementById(
                'edit-medicine-id'
            );

        const medicineNameField =
            document.getElementById(
                'edit-medicine-name'
            );

        const genericNameField =
            document.getElementById(
                'edit-generic-name'
            );

        const categoryField =
            document.getElementById(
                'edit-category'
            );

        const statusField =
            document.getElementById(
                'edit-status'
            );

        const dosageField =
            document.getElementById(
                'edit-dosage'
            );

        const unitField =
            document.getElementById(
                'edit-unit'
            );

        const quantityField =
            document.getElementById(
                'edit-quantity'
            );

        const reorderLevelField =
            document.getElementById(
                'edit-reorder-level'
            );

        const expirationDateField =
            document.getElementById(
                'edit-expiration-date'
            );


        // Fill the form with the selected medicine before opening it.
        medicineIdField.value = medicine.medicine_id;
        medicineNameField.value = medicine.medicine_name ?? '';
        genericNameField.value = medicine.generic_name ?? '';

        // Keep categories that are not in the default list.
        const categoryId = String(medicine.category_id ?? '');
        if (categoryId && !Array.from(categoryField.options).some(option => option.value === categoryId)) {
            categoryField.add(new Option(medicine.category_name || 'Current category', categoryId));
        }
        categoryField.value = categoryId;
        statusField.value = medicine.status ?? '';
        dosageField.value = medicine.dosage ?? '';
        unitField.value = medicine.unit ?? '';
        quantityField.value = medicine.stock_units ?? 0;
        reorderLevelField.value = medicine.reorder_level ?? 0;
        expirationDateField.value = (medicine.expiration_date ?? '').slice(0, 10);

        showEditMedicineError('');

        // Edit medicine

        const overlay =
            document.getElementById(
                'edit-medicine-overlay'
            );

        if (!overlay) {

            throw new Error(
                'Edit medicine modal was not found.'
            );

        }

        overlay.classList.add(
            'open'
        );

        document.body.classList.add('modal-open');
        (userRole === 'BHW' ? quantityField : medicineNameField).focus();

    } catch (error) {

        console.error(
            'Edit Medicine Error:',
            error
        );

        alert(
            error.message ||
            'Unable to load medicine information.'
        );

    }

}

let deleteMedicineReturnFocus = null;

function openDeleteMedicineModal(medicineId, medicineName, trigger) {
    if (!medicineId) {
        AppToast.show('Invalid medicine ID.', 'error');
        return;
    }

    const overlay = document.getElementById('delete-medicine-overlay');
    if (!overlay || overlay.classList.contains('open')) return;

    overlay.dataset.medicineId = medicineId;
    document.getElementById('delete-medicine-message').textContent =
        `Are you sure you want to delete ${medicineName}?`;
    deleteMedicineReturnFocus = trigger;
    overlay.classList.add('open');
    document.body.classList.add('modal-open');
    document.getElementById('delete-medicine-cancel').focus();
}

function setupDeleteMedicineModal() {
    const overlay = document.getElementById('delete-medicine-overlay');
    const cancel = document.getElementById('delete-medicine-cancel');
    const close = document.getElementById('delete-medicine-close');
    const confirmButton = document.getElementById('delete-medicine-confirm');
    if (!overlay || !cancel || !close || !confirmButton) return;

    let busy = false;

    function closeModal() {
        if (busy) return;
        overlay.classList.remove('open');
        delete overlay.dataset.medicineId;
        document.body.classList.remove('modal-open');
        if (deleteMedicineReturnFocus?.isConnected) {
            deleteMedicineReturnFocus.focus();
        } else {
            document.getElementById('medicine-search')?.focus();
        }
        deleteMedicineReturnFocus = null;
    }

    cancel.addEventListener('click', closeModal);
    close.addEventListener('click', closeModal);
    overlay.addEventListener('click', event => {
        if (event.target === overlay) closeModal();
    });
    document.addEventListener('keydown', event => {
        if (!overlay.classList.contains('open')) return;
        if (event.key === 'Escape') {
            event.preventDefault();
            closeModal();
        }
        if (event.key === 'Tab') {
            const buttons = [close, cancel, confirmButton].filter(button => !button.disabled);
            if (!buttons.length) {
                event.preventDefault();
                return;
            }
            const first = buttons[0];
            const last = buttons[buttons.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    });

    confirmButton.addEventListener('click', async () => {
        if (busy || !overlay.dataset.medicineId) return;
        busy = true;
        cancel.disabled = close.disabled = confirmButton.disabled = true;
        const deleted = await deleteMedicine(overlay.dataset.medicineId);
        busy = false;
        cancel.disabled = close.disabled = confirmButton.disabled = false;
        if (deleted) closeModal();
    });
}

// Delete medicine after confirmation.
async function deleteMedicine(medicineId) {

    if (!medicineId) {
        AppToast.show('Invalid medicine ID.', 'error');
        return false;
    }

    try {

        console.log(
            'Deleting medicine:',
            medicineId
        );

        const formData =
            new FormData();

        formData.append(
            'medicine_id',
            medicineId
        );

        const response =
            await fetch(
                delete_medicine_API,
                {
                    method: 'POST',
                    body: formData
                }
            );

        const result =
            await readApiResponse(
                response,
                'Delete medicine'
            );

        console.log(
            'Delete Medicine API Response:',
            result
        );

        if (!result.success) {

            throw new Error(
                result.message ||
                'Unable to delete medicine.'
            );

        }

        AppToast.show(result.message || 'Medicine deleted successfully.');

        // Inventory

        loadInventory();

        return true;

    } catch (error) {

        console.error(
            'Delete Medicine Error:',
            error
        );

        AppToast.show(error.message || 'Unable to delete medicine.', 'error');

        return false;

    }

}

// Pagination

// Update the shared pagination component using metadata from the PHP Pagination class.
function updatePagination(data) {

    const pagination =
        document.getElementById('pagination');

    const showingText =
        document.getElementById('showing-text');

    if (!pagination || !showingText || !data || !window.Pagination) {
        return;
    }

    pagination.innerHTML = '';

    if (!data) {
        return;
    }

    const page =
        Number(data.page) || 1;

    const limit =
        Number(data.limit) || 10;

    const totalItems =
        Number(data.total_items) || 0;

    const totalPages =
        Number(data.total_pages) || 0;

    if (totalItems === 0) {

        showingText.textContent =
            'Showing 0 to 0 of 0 items';

        return;

    }

    const start =
        ((page - 1) * limit) + 1;

    const end =
        Math.min(
            page * limit,
            totalItems
        );

    showingText.textContent =
        `Showing ${start} to ${end} of ${totalItems} items`;

    const previous =
        document.createElement('button');

    previous.className =
        'page-btn';

    previous.type = 'button';
    previous.setAttribute('aria-label', 'Previous page');

    previous.textContent =
        '‹';

    previous.disabled =
        page <= 1;

    previous.addEventListener(
        'click',
        
        () => {

            if (page > 1) {

                currentPage =
                    page - 1;

                loadInventory();

            }

        }
    );

    pagination.appendChild(
        previous
    );

    for (
        let i = 1;
        i <= totalPages;
        i++
    ) {

        const button =
            document.createElement('button');

        button.className =
            'page-btn';

        button.type = 'button';
        button.setAttribute('aria-label', `Page ${i}`);

        if (i === page) {

            button.setAttribute('aria-current', 'page');

            button.classList.add(
                'active'
            );

        }

        button.textContent =
            i;

        button.addEventListener(
            'click',
            
            () => {

                currentPage =
                    i;

                loadInventory();

            }
        );

        pagination.appendChild(
            button
        );

    }

    const next =
        document.createElement('button');

    next.className =
        'page-btn';

    next.type = 'button';
    next.setAttribute('aria-label', 'Next page');

    next.textContent =
        '›';

    next.disabled =
        page >= totalPages;

    next.addEventListener(
        'click',
        
        () => {

            if (page < totalPages) {

                currentPage =
                    page + 1;

                loadInventory();

            }

        }
    );

    pagination.appendChild(
        next
    );

}

// Search and filters

// setup search
function setupSearch() {

    const search =
        document.getElementById(
            'medicine-search'
        );

    if (!search) {
        return;
    }

    let timeout;

    search.addEventListener(
        'input',
        
        function () {

            clearTimeout(
                timeout
            );

            timeout =
                setTimeout(
                    
                    () => {

                        currentSearch =
                            search.value.trim();

                        currentPage =
                            1;

                        loadInventory();

                    },
                    400
                );

        }
    );

}


// setup category filter
function setupCategoryFilter() {

    const category =
        document.getElementById(
            'category-filter'
        );

    if (!category) {
        return;
    }

    category.addEventListener(
        'change',
        
        function () {

            currentCategory =
                category.value;

            currentPage =
                1;

            loadInventory();

        }
    );

}

// Delete expired medicines

// Confirm removal of expired medicines using the page modal.
function setupDeleteAllExpired() {
    const button = document.getElementById('delete-all-expired-btn');
    const overlay = document.getElementById('delete-expired-overlay');
    const cancel = document.getElementById('delete-expired-cancel');
    const close = document.getElementById('delete-expired-close');
    const confirmButton = document.getElementById('delete-expired-confirm');
    const message = document.getElementById('delete-expired-message');
    if (!button || !overlay) return;
    let busy = false;

    // Close the dialog when no request is running.
    function closeModal() {
        if (busy) return;
        overlay.classList.remove('open');
        button.focus();
    }

    // Show the question without deleting any medicine yet.
    button.addEventListener('click', function () {
        message.textContent = 'Do you want to delete all expired medicines?';
        confirmButton.hidden = false;
        cancel.textContent = 'Cancel';
        overlay.classList.add('open');
        cancel.focus();
    });
    cancel.addEventListener('click', closeModal);
    close.addEventListener('click', closeModal);
    overlay.addEventListener('click', function (event) {
        if (event.target === overlay) closeModal();
    });

    // Keep keyboard focus inside the open dialog.
    document.addEventListener('keydown', function (event) {
        if (!overlay.classList.contains('open')) return;
        if (event.key === 'Escape') closeModal();
        if (event.key === 'Tab') {
            const buttons = Array.from(overlay.querySelectorAll('button')).filter(item => !item.hidden && !item.disabled);
            if (!buttons.length) { event.preventDefault(); return; }
            const first = buttons[0];
            const last = buttons[buttons.length - 1];
            if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
            if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
        }
    });

    // Delete only after confirmation and show the result in the dialog.
    confirmButton.addEventListener('click', async function () {
        if (busy) return;
        busy = true;
        button.disabled = confirmButton.disabled = cancel.disabled = close.disabled = true;
        message.textContent = 'Deleting expired medicines...';
        try {
            const formData = new FormData();
            formData.append('delete_all_expired', '1');
            const response = await fetch(delete_all_expired_API, { method: 'POST', body: formData });
            const result = await readApiResponse(response, 'Remove expired medicines');
            if (!result.success) throw new Error(result.message || 'Unable to delete expired medicines.');
            message.textContent = result.message || 'Expired medicines deleted successfully.';
            confirmButton.hidden = true;
            cancel.textContent = 'Close';
            currentPage = 1;
            await loadInventory();
        } catch (error) {
            message.textContent = error.message || 'Unable to delete expired medicines.';
        } finally {
            busy = false;
            button.disabled = confirmButton.disabled = cancel.disabled = close.disabled = false;
            cancel.focus();
        }
    });
}


// setup status filter
function setupStatusFilter() {

    const status =
        document.getElementById(
            'status-filter'
        );

    if (!status) {
        return;
    }

    status.addEventListener(
        'change',
        
        function () {

            currentStatus =
                status.value;

            currentPage =
                1;

            loadInventory();

        }
    );

}

// Add medicine

// setup add medicine modal
function setupAddMedicineModal() {

    const openBtn =
        document.getElementById(
            'add-medicine-btn'
        );

    const overlay =
        document.getElementById(
            'add-medicine-overlay'
        );

    const closeBtn =
        document.getElementById(
            'add-medicine-close'
        );

    const form =
        document.getElementById(
            'add-medicine-form'
        );

    if (
        !openBtn ||
        !overlay ||
        !closeBtn ||
        !form
    ) {

        return;

    }

    // open modal
    function openModal() {

        overlay.classList.add(
            'open'
        );

        document.body.classList.add('modal-open');
        form.querySelector('input:not([type="hidden"])')?.focus();

    }

    // close modal
    function closeModal() {

        overlay.classList.remove(
            'open'
        );

        document.body.classList.remove('modal-open');
        openBtn.focus();

        form.reset();

    }

    openBtn.addEventListener(
        'click',
        openModal
    );

    closeBtn.addEventListener(
        'click',
        closeModal
    );

    overlay.addEventListener(
        'click',
        
        function (event) {

            if (
                event.target === overlay
            ) {

                closeModal();

            }

        }
    );

    document.addEventListener(
        'keydown',
        
        function (event) {

            if (
                event.key === 'Escape' &&
                overlay.classList.contains(
                    'open'
                )
            ) {

                closeModal();

            }

        }
    );

}


// setup edit medicine modal
function setupEditMedicineModal() {

    const overlay =
        document.getElementById(
            'edit-medicine-overlay'
        );

    const closeButton =
        document.getElementById(
            'edit-medicine-close'
        );

    const form =
        document.getElementById(
            'edit-medicine-form'
        );

    if (
        !overlay ||
        !closeButton ||
        !form
    ) {

        return;

    }

    if (userRole === 'BHW') {
        const fieldsToHide = [
            'edit-medicine-name',
            'edit-generic-name',
            'edit-category',
            'edit-status',
            'edit-dosage',
            'edit-unit',
            'edit-reorder-level',
            'edit-expiration-date'
        ];

        fieldsToHide.forEach(function (id) {
            const field = document.getElementById(id);
            if (field && field.closest('.field')) {
                field.closest('.field').style.display = 'none';
                field.disabled = true;
            }
        });

        const title = overlay.querySelector('.modal-header h3');
        if (title) title.textContent = 'Update Stock Level';

        const submitButton = form.querySelector('button[type="submit"]');
        if (submitButton) submitButton.textContent = 'Update Stock';
    }

    // close modal
    function closeModal() {

        overlay.classList.remove(
            'open'
        );

        document.body.classList.remove('modal-open');
        if (editReturnFocus?.isConnected) editReturnFocus.focus();

        form.reset();

        showEditMedicineError(
            ''
        );

    }

    closeButton.addEventListener(
        'click',
        closeModal
    );

    overlay.addEventListener(
        'click',
        
        function (event) {

            if (
                event.target === overlay
            ) {

                closeModal();

            }

        }
    );

    document.addEventListener(
        'keydown',
        
        function (event) {

            if (
                event.key === 'Escape' &&
                overlay.classList.contains(
                    'open'
                )
            ) {

                closeModal();

            }

        }
    );


    form.addEventListener(
        'submit',
        
        async function (event) {

            event.preventDefault();

            if (
                !validateEditMedicineForm()
            ) {

                return;

            }

            const medicineId =
                document.getElementById(
                    'edit-medicine-id'
                );

            if (
                !medicineId ||
                !medicineId.value
            ) {

                showEditMedicineError(
                    'Invalid medicine ID.'
                );

                return;

            }

            const formData =
                new FormData(form);

            try {

                const response =
                    await fetch(
                        update_medicine_API,
                        {
                            method: 'POST',
                            body: formData
                        }
                    );

                const result =
                    await readApiResponse(
                        response,
                        'Update medicine'
                    );

                console.log(
                    'Update Medicine API Response:',
                    result
                );

                if (!result.success) {

                    throw new Error(
                        result.message ||
                        'Unable to update medicine.'
                    );

                }

                AppToast.show(result.message || 'Medicine updated successfully.');

                closeModal();

                loadInventory();

            } catch (error) {

                console.error(
                    'Update Medicine Error:',
                    error
                );

                showEditMedicineError(
                    error.message
                );

            }

        }
    );

}

// Form validation

// validate edit medicine form
function validateEditMedicineForm() {

    const quantityField =
        document.getElementById('edit-quantity');

    const quantity = quantityField
        ? quantityField.value
        : '';

    if (userRole === 'BHW') {

        if (quantity === '' || !Number.isInteger(Number(quantity)) || Number(quantity) < 0) {
            showEditMedicineError('Stock count must be a whole number of 0 or greater.');
            return false;
        }

        showEditMedicineError('');
        return true;
    }

    const medicineName = document.getElementById('edit-medicine-name').value.trim();
    const genericName = document.getElementById('edit-generic-name').value.trim();
    const category = document.getElementById('edit-category').value;
    const status = document.getElementById('edit-status').value;
    const dosage = document.getElementById('edit-dosage').value.trim();
    const unit = document.getElementById('edit-unit').value.trim();
    const reorderLevel = document.getElementById('edit-reorder-level').value;
    const expirationDate = document.getElementById('edit-expiration-date').value;

    if (!medicineName) { showEditMedicineError('Medicine name is required.'); return false; }
    if (!genericName) { showEditMedicineError('Generic name is required.'); return false; }
    if (!category) { showEditMedicineError('Please select a category.'); return false; }
    if (!status) { showEditMedicineError('Please select a status.'); return false; }
    if (!dosage) { showEditMedicineError('Dosage is required.'); return false; }
    if (!unit) { showEditMedicineError('Unit is required.'); return false; }
    if (quantity === '' || Number(quantity) < 0) { showEditMedicineError('Quantity must be 0 or greater.'); return false; }
    if (reorderLevel === '' || Number(reorderLevel) < 0) { showEditMedicineError('Reorder level must be 0 or greater.'); return false; }
    if (!expirationDate) { showEditMedicineError('Expiration date is required.'); return false; }

    showEditMedicineError('');
    return true;
}


// show edit medicine error
function showEditMedicineError(message) {

    const error =
        document.getElementById(
            'edit-medicine-error'
        );

    if (!error) {
        return;
    }

    if (!message) {

        error.style.display =
            'none';

        error.textContent =
            '';

        return;

    }

    error.textContent =
        message;

    error.style.display =
        'block';

}

// escape html
function escapeHTML(value) {

    const div =
        document.createElement(
            'div'
        );

    div.textContent =
        String(value);

    return div.innerHTML;

}

// API errors

// show inventory error
function showInventoryError(message) {

    const tbody =
        document.getElementById(
            'inventory-body'
        );

    if (tbody) {

        tbody.innerHTML = `

            <tr>

                <td
                    colspan="6"
                    style="text-align:center;"
                >

                    Unable to load inventory data.

                </td>

            </tr>

        `;

    }

    const expiringList =
        document.getElementById(
            'expiring-list'
        );

    if (expiringList) {

        expiringList.innerHTML = `

            <li>

                Unable to load expiring medicines.

            </li>

        `;

    }

    console.error(
        'Inventory:',
        message
    );

}

// Expiring medicines

// setup expiring medicines modal
function setupExpiringMedicinesModal() {

    const viewButton =
        document.getElementById(
            'view-expiring-btn'
        );

    const overlay =
        document.getElementById(
            'expiring-medicines-overlay'
        );

    const closeButton =
        document.getElementById(
            'expiring-medicines-close'
        );

    const list =
        document.getElementById(
            'all-expiring-list'
        );

    if (
        !viewButton ||
        !overlay ||
        !closeButton ||
        !list
    ) {
        console.warn(
            'Expiring medicines modal elements were not found.'
        );

        return;
    }

    viewButton.addEventListener(
        'click',
        
        function () {

            openExpiringMedicinesModal();

        }
    );


    closeButton.addEventListener(
        'click',
        
        function () {

            closeExpiringMedicinesModal();

        }
    );

    overlay.addEventListener(
        'click',
        
        function (event) {

            if (
                event.target === overlay
            ) {

                closeExpiringMedicinesModal();

            }

        }
    );

    document.addEventListener(
        'keydown',
        
        function (event) {

            if (
                event.key === 'Escape' &&
                overlay.classList.contains('open')
            ) {

                closeExpiringMedicinesModal();

            }

        }
    );


    // open expiring medicines modal
    function openExpiringMedicinesModal() {

        overlay.classList.add('open');

        closeButton.focus();

        document.body.classList.add(
            'modal-open'
        );

    }


    // close expiring medicines modal
    function closeExpiringMedicinesModal() {

        overlay.classList.remove('open');

        viewButton.focus();

        document.body.classList.remove(
            'modal-open'
        );

    }

}

document.addEventListener(
    'DOMContentLoaded',
    
    function () {

        setupSearch();

        setupCategoryFilter();

        setupStatusFilter();
    setupDeleteAllExpired();
        setupDeleteMedicineModal();

        setupAddMedicineModal();

        setupEditMedicineModal();

        setupExpiringMedicinesModal();

        loadInventory();

    }
);
