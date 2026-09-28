<?php
// Load inventory records and totals.
// require_once __DIR__ . "/../process/access-control.php";
// requireRole(["NURSE", "BHW", "ADMIN", "SUPERADMIN"]);
?>
<?php

session_start();



if (!isset($_SESSION["user_id"])) {
    header("Location: ../auth/login.php");
    exit();
}

$userRole = strtoupper($_SESSION["role"] ?? "");

?>



<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>Inventory</title>

    <link
        rel="stylesheet"
        href="/iBHIMS/Assets/css/componentsCSS/styles.css">

    <link
        rel="stylesheet"
        href="/iBHIMS/Assets/css/componentsCSS/mainHeader.css">

    <link
        rel="stylesheet"
        href="/iBHIMS/Assets/css/componentsCSS/footer.css">

    <link
        rel="stylesheet"
        href="/iBHIMS/Assets/css/inventory.css?v=shared-toast-1">
    <link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/toast.css?v=1">

    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link
        rel="preconnect"
        href="https://fonts.gstatic.com"
        crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Alata&family=Geist+Pixel&family=Inter:wght@100..900&family=Roboto:wght@100..900&display=swap"
        rel="stylesheet">

    <link rel="stylesheet" href="/iBHIMS/Assets/css/componentsCSS/modals.css">
</head>

<body>

    <?php

    require_once("../components/mainHeader.php");

    require_once __DIR__ . '/../process/access-control.php';

    include '../config/db.php';
    $db = new Database();
    $connection = $db->getConnection();





    if (!isset($_SESSION['user_id'])) {
        header("Location: ../auth/login.php");
    }

    ?>

    <main class="page">

        <section class="inventory-header">

            <div>

                <h1>
                    Inventory
                </h1>

                <p>
                    Monitor and manage medicines.
                </p>

            </div>
            <?php if (!isRole("BHW")): ?>

                <button
                    class="btn btn-primary"
                    type="button"
                    id="add-medicine-btn">

                    <svg
                        viewBox="0 0 24 24"
                        width="15"
                        height="15"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2.2"
                        stroke-linecap="round">
                        <path d="M12 5v14M5 12h14"></path>
                    </svg>

                    Add Medicine

                </button>

            <?php endif; ?>

        </section>


        <section class="top-row">

            <div class="card recent-stock">

                <div class="stock-count-heading">
                    <h3 class="card-title">Recent Stock Count</h3>
                    <span class="stock-retention-info">
                        <button type="button" class="stock-retention-toggle" aria-label="Stock count retention information" aria-describedby="stock-retention-tip">i</button>
                        <span id="stock-retention-tip" role="tooltip">Stock Counts past 6 months are automatically deleted</span>
                    </span>
                </div>

                <ul
                    class="stock-count-list"
                    id="recent-stock-list">

                    <li>
                        Loading...
                    </li>

                </ul>

            </div>

            <div class="card expiring-card">

                <div class="card-header">

                    <h3>
                        <svg
                            viewBox="0 0 24 24"
                            width="16"
                            height="16"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round">
                            <rect
                                x="3"
                                y="4"
                                width="18"
                                height="18"
                                rx="2"></rect>

                            <path
                                d="M16 2v4M8 2v4M3 10h18"></path>
                        </svg>

                        Expiring Soon
                    </h3>

                    <button
                        type="button"
                        id="view-expiring-btn"
                        class="view-all-btn">
                        View All
                    </button>

                </div>

                <ul
                    id="expiring-list"
                    class="expiring-list"></ul>

            </div>



            <div class="card stock-overview">

                <h3 class="card-title">
                    Stock Overview
                </h3>

                <div class="donut-wrap">

                    <svg
                        class="donut"
                        viewBox="0 0 42 42">

                        <circle
                            class="donut-ring"
                            cx="21"
                            cy="21"
                            r="15.9"
                            fill="transparent"
                            stroke="#f2f2f2"
                            stroke-width="6">
                        </circle>

                        <circle
                            id="donut-in-stock"
                            class="donut-seg"
                            cx="21"
                            cy="21"
                            r="15.9"
                            fill="transparent"
                            stroke-width="6"
                            stroke-dasharray="0 100"
                            stroke-dashoffset="0"
                            pathLength="100"
                            transform="rotate(-90 21 21)">
                        </circle>



                        <circle
                            id="donut-low-stock"
                            class="donut-seg"
                            cx="21"
                            cy="21"
                            r="15.9"
                            fill="transparent"
                            stroke-width="6"
                            stroke-dasharray="0 100"
                            stroke-dashoffset="0"
                            pathLength="100"
                            transform="rotate(-90 21 21)">
                        </circle>



                        <circle
                            id="donut-out-stock"
                            class="donut-seg"
                            cx="21"
                            cy="21"
                            r="15.9"
                            fill="transparent"
                            stroke-width="6"
                            stroke-dasharray="0 100"
                            stroke-dashoffset="0"
                            pathLength="100"
                            transform="rotate(-90 21 21)">
                        </circle>



                        <circle
                            id="donut-expired"
                            class="donut-seg"
                            cx="21"
                            cy="21"
                            r="15.9"
                            fill="transparent"
                            stroke-width="6"
                            stroke-dasharray="0 100"
                            stroke-dashoffset="0"
                            pathLength="100"
                            transform="rotate(-90 21 21)">
                        </circle>

                    </svg>



                    <div class="legend">

                        <div class="legend-row">

                            <span class="dot dot-green"></span>

                            In Stock

                            <span
                                class="legend-val"
                                id="legend-in-stock">
                                0 (0%)
                            </span>

                        </div>

                        <div class="legend-row">

                            <span class="dot dot-yellow"></span>

                            Low Stock

                            <span
                                class="legend-val"
                                id="legend-low-stock">
                                0 (0%)
                            </span>

                        </div>

                        <div class="legend-row">

                            <span class="dot dot-red"></span>

                            Out of Stock

                            <span
                                class="legend-val"
                                id="legend-out-stock">
                                0 (0%)
                            </span>

                        </div>

                        <div class="legend-row">

                            <span class="dot dot-darkred"></span>

                            Expired

                            <span
                                class="legend-val"
                                id="legend-expired">
                                0 (0%)
                            </span>

                        </div>

                        <div class="legend-row legend-total">

                            <span></span>

                            Total Items

                            <span
                                class="legend-val"
                                id="legend-total">
                                0
                            </span>

                        </div>

                    </div>

                </div>

            </div>

        </section>



        <section class="card inventory-panel">



            <div class="inventory-toolbar">

                <h2 class="inventory-title">
                    Medical Inventory
                </h2>

                <div class="toolbar-controls">

                    <div class="search-box">

                        <svg
                            viewBox="0 0 24 24"
                            width="16"
                            height="16"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2">

                            <circle
                                cx="11"
                                cy="11"
                                r="8" />

                            <path
                                d="M21 21l-4.35-4.35" />

                        </svg>

                        <input
                            type="text"
                            id="medicine-search"
                            placeholder="Search medicine"
                            aria-label="Search medicines"
                            autocomplete="off">

                    </div>




                    <select
                        class="category-select"
                        name="status"
                        id="status-filter"
                        aria-label="Filter by stock status">

                        <option value="">
                            All statuses
                        </option>

                        <option value="In Stock">
                            In Stock
                        </option>

                        <option value="Low Stock">
                            Low Stock
                        </option>

                        <option value="Out of Stock">
                            Out of Stock
                        </option>

                        <option value="Expired">
                            Expired
                        </option>

                        <option value="Inactive">
                            Inactive
                        </option>

                    </select>



                    <select
                        class="category-select"
                        id="category-filter"
                        aria-label="Filter by medicine category">

                        <option value="">
                            All categories
                        </option>

                        <option value="1">
                            Pain Relief & Fever
                        </option>

                        <option value="2">
                            Antibiotics
                        </option>

                        <option value="3">
                            High Blood Pressure
                        </option>

                        <option value="4">
                            Diabetes
                        </option>

                        <option value="5">
                            Allergy
                        </option>

                        <option value="6">
                            Stomach & Digestion
                        </option>

                        <option value="7">
                            Vitamins & Supplements
                        </option>

                        <option value="8">
                            Cough, Cold & Breathing
                        </option>

                        <option value="9">
                            Other
                        </option>

                    </select>

                </div>

            </div>



            <div class="stat-grid">



                <div class="stat-card stat-green">

                    <div class="stat-icon">

                        <svg
                            viewBox="0 0 24 24"
                            width="20"
                            height="20"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2">

                            <path
                                d="M21 16V8a2 2 0 00-1-1.73l-7-4a2 2 0 00-2 0l-7 4A2 2 0 003 8v8a2 2 0 001 1.73l7 4a2 2 0 002 0l7-4A2 2 0 0021 16z" />

                            <polyline
                                points="3.27 6.96 12 12.01 20.73 6.96" />

                            <line
                                x1="12"
                                y1="22.08"
                                x2="12"
                                y2="12" />

                        </svg>

                    </div>

                    <div class="stat-info">

                        <p
                            class="stat-value"
                            id="total-medicine">
                            0
                        </p>

                        <p class="stat-label">
                            Total Medicine
                        </p>

                        <p class="stat-sub">
                            All medicines in inventory
                        </p>

                    </div>

                </div>



                <div class="stat-card stat-blue">

                    <div class="stat-icon">

                        <svg
                            viewBox="0 0 24 24"
                            width="20"
                            height="20"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2">

                            <path
                                d="M12 2L2 7l10 5 10-5-10-5z" />

                            <path
                                d="M2 17l10 5 10-5" />

                            <path
                                d="M2 12l10 5 10-5" />

                        </svg>

                    </div>

                    <div class="stat-info">

                        <p
                            class="stat-value"
                            id="total-stock">
                            0
                        </p>

                        <p class="stat-label">
                            Total Stock (Units)
                        </p>

                        <p class="stat-sub">
                            All medicines in stock
                        </p>

                    </div>

                </div>



                <div class="stat-card stat-orange">

                    <div class="stat-icon">

                        <svg 
                            xmlns="http://www.w3.org/2000/svg" 
                            fill="none" viewBox="0 0 24 24" 
                            width="24"
                            height="24"
                            stroke-width="1.5" 
                            stroke="currentColor" 
                            class="size-6">
                            <path 
                                stroke-linecap="round" 
                                stroke-linejoin="round" 
                                d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 
                                3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 
                                3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 
                                15.75h.007v.008H12v-.008Z" />
                        </svg>

                    </div>

                    <div class="stat-info">

                        <p
                            class="stat-value"
                            id="low-stock">
                            0
                        </p>

                        <p class="stat-label">
                            Low Stock Items
                        </p>

                        <p class="stat-sub">
                            Requires restocking
                        </p>

                    </div>

                </div>



                <div class="stat-card stat-red">

                    <div class="stat-icon">

                        <svg
                            viewBox="0 0 24 24"
                            width="20"
                            height="20"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2">

                            <rect
                                x="3"
                                y="4"
                                width="18"
                                height="18"
                                rx="2" />

                            <path
                                d="M16 2v4M8 2v4M3 10h18" />

                        </svg>

                    </div>

                    <div class="stat-info">

                        <div class="expired-stat-value-row">

                            <p
                                class="stat-value"
                                id="expired">
                                0
                            </p>



                        </div>
                        <div class="expired-stat-value-row">

                            <p class="stat-label">
                                Expired Items
                            </p>

                            <p class="stat-sub">
                                Remove from inventory
                            </p>

                            <button
                                type="button"
                                id="delete-all-expired-btn"
                                class="expired-delete-btn"
                                title="Remove all expired medicines"
                                aria-label="Remove all expired medicines">

                                <svg
                                    viewBox="0 0 24 24"
                                    width="15"
                                    height="15"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round">
                                    <polyline points="3 6 5 6 21 6"></polyline>
                                    <path d="M19 6l-1 14H6L5 6"></path>
                                    <path d="M10 11v6"></path>
                                    <path d="M14 11v6"></path>
                                    <path d="M9 6V4h6v2"></path>
                                </svg>

                            </button>
                        </div>

                    </div>

                </div>

            </div>



            <div class="table-wrap">

                <table class="inventory-table" aria-label="Medical inventory">

                    <thead>

                        <tr>

                            <th scope="col">
                                Medicine Name
                            </th>

                            <th scope="col">
                                Category
                            </th>

                            <th scope="col">
                                Status
                            </th>

                            <th scope="col">
                                Stock (Units)
                            </th>

                            <th scope="col">
                                Expiration Date
                            </th>

                            <th scope="col">
                                Action
                            </th>

                        </tr>

                    </thead>

                    <tbody id="inventory-body">

                        <tr>

                            <td
                                colspan="6"
                                style="text-align:center;">
                                Loading...
                            </td>

                        </tr>

                    </tbody>

                </table>

            </div>



            <div class="table-footer">

                <p
                    class="showing-text"
                    id="showing-text"
                    aria-live="polite">
                    Showing 0 to 0 of 0 items
                </p>

                <div
                    class="pagination"
                    id="pagination"
                    role="navigation"
                    aria-label="Inventory pages">
                </div>

            </div>

        </section>



        <!-- Confirm deletion of all expired medicines. -->
        <div class="modal-overlay" id="delete-expired-overlay">
            <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="delete-expired-title" aria-describedby="delete-expired-message">
                <div class="modal-header">
                    <h3 id="delete-expired-title">Delete Expired Medicines</h3>
                    <button type="button" class="modal-close" id="delete-expired-close" aria-label="Close">&times;</button>
                </div>
                <div class="modal-form">
                    <p id="delete-expired-message" aria-live="polite">Do you want to delete all expired medicines?</p>
                    <div class="delete-expired-actions">
                        <button type="button" class="btn modal-submit" id="delete-expired-cancel">Cancel</button>
                        <button type="button" class="btn modal-submit" id="delete-expired-confirm">Delete All</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal-overlay" id="delete-medicine-overlay">
            <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="delete-medicine-title" aria-describedby="delete-medicine-message">
                <div class="modal-header">
                    <h3 id="delete-medicine-title">Delete Medicine</h3>
                    <button type="button" class="modal-close" id="delete-medicine-close" aria-label="Close">&times;</button>
                </div>
                <div class="modal-form">
                    <p id="delete-medicine-message">Are you sure you want to delete this medicine?</p>
                    <div class="delete-medicine-actions">
                        <button type="button" class="btn modal-submit" id="delete-medicine-cancel">Cancel</button>
                        <button type="button" class="btn modal-submit" id="delete-medicine-confirm">Delete Medicine</button>
                    </div>
                </div>
            </div>
        </div>

        <div
            class="modal-overlay"
            id="edit-medicine-overlay">

            <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="edit-medicine-title">



                <div class="modal-header">

                    <h3 id="edit-medicine-title">
                        Edit Medicine
                    </h3>

                    <button
                        type="button"
                        class="modal-close"
                        id="edit-medicine-close"
                        aria-label="Close">

                        <svg
                            viewBox="0 0 24 24"
                            width="16"
                            height="16"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2">

                            <path
                                d="M18 6L6 18M6 6l12 12" />

                        </svg>

                    </button>

                </div>

                <form
                    class="modal-form"
                    id="edit-medicine-form"
                    novalidate>



                    <input
                        type="hidden"
                        name="medicine_id"
                        id="edit-medicine-id">



                    <label class="field">

                        <span class="field-label">
                            Medicine Name:
                        </span>

                        <input
                            type="text"
                            name="medicineName"
                            id="edit-medicine-name"
                            placeholder="e.g. Amlodipine 5mg"
                            required>

                    </label>



                    <label class="field">

                        <span class="field-label">
                            Generic Name:
                        </span>

                        <input
                            type="text"
                            name="genericName"
                            id="edit-generic-name"
                            placeholder="e.g. Amoxicillin"
                            required>

                    </label>

                    <label class="field">

                        <span class="field-label">
                            Category:
                        </span>

                        <select
                            name="category"
                            id="edit-category"
                            required>

                            <option
                                value=""
                                disabled>
                                Select category
                            </option>

                            <option value="1">
                                Pain Relief & Fever
                            </option>

                            <option value="2">
                                Antibiotics
                            </option>

                            <option value="3">
                                High Blood Pressure
                            </option>

                            <option value="4">
                                Diabetes
                            </option>

                            <option value="5">
                                Allergy
                            </option>

                            <option value="6">
                                Stomach & Digestion
                            </option>

                            <option value="7">
                                Vitamins & Supplements
                            </option>

                            <option value="8">
                                Cough, Cold & Breathing
                            </option>

                            <option value="9">
                                Other
                            </option>

                        </select>

                    </label>

                    <label class="field">

                        <span class="field-label">
                            Status:
                        </span>

                        <select
                            name="status"
                            id="edit-status"
                            required>

                            <option
                                value=""
                                disabled>
                                Set Status
                            </option>

                            <option value="In Stock">
                                In Stock
                            </option>

                            <option value="Low Stock">
                                Low Stock
                            </option>

                            <option value="Out of Stock">
                                Out of Stock
                            </option>

                            <option value="Expired">
                                Expired
                            </option>

                        </select>

                    </label>

                    <label class="field">

                        <span class="field-label">
                            Dosage:
                        </span>

                        <input
                            type="text"
                            name="dosage"
                            id="edit-dosage"
                            placeholder="e.g. 500mg"
                            required>

                    </label>

                    <label class="field">

                        <span class="field-label">
                            Unit:
                        </span>

                        <input
                            type="text"
                            name="unit"
                            id="edit-unit"
                            placeholder="e.g. tablet/capsule"
                            required>

                    </label>

                    <div class="field-row">

                        <label class="field">

                            <span class="field-label">
                                Quantity:
                            </span>

                            <input
                                type="number"
                                name="quantity"
                                id="edit-quantity"
                                min="0"
                                required>

                        </label>

                        <label class="field">

                            <span class="field-label">
                                Reorder Level:
                            </span>

                            <input
                                type="number"
                                name="reorderLevel"
                                id="edit-reorder-level"
                                min="0"
                                required>

                        </label>

                        <label class="field">

                            <span class="field-label">
                                Expiration Date:
                            </span>

                            <input
                                type="date"
                                name="expirationDate"
                                id="edit-expiration-date"
                                required>

                        </label>
                    </div>

                    <p
                        id="edit-medicine-error"
                        class="form-error"
                        style="display:none;"></p>

                    <button
                        type="submit"
                        class="btn btn-solid modal-submit">

                        Save Changes

                    </button>

                </form>

            </div>

        </div>

        <div
            class="modal-overlay"
            id="add-medicine-overlay">

            <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="add-medicine-title">

                <div class="modal-header">

                    <h3 id="add-medicine-title">
                        Add Medicine
                    </h3>

                    <button
                        type="button"
                        class="modal-close"
                        id="add-medicine-close"
                        aria-label="Close">

                        <svg
                            viewBox="0 0 24 24"
                            width="16"
                            height="16"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2">

                            <path
                                d="M18 6L6 18M6 6l12 12" />

                        </svg>

                    </button>

                </div>



                <form
                    class="modal-form"
                    id="add-medicine-form"
                    action="/iBHIMS/process/add-medicine.php"
                    method="POST">



                    <label class="field">

                        <span class="field-label">
                            Medicine Name:
                        </span>

                        <input
                            type="text"
                            name="medicineName"
                            placeholder="e.g. Amlodipine 5mg"
                            required>

                    </label>



                    <label class="field">

                        <span class="field-label">
                            Generic Name:
                        </span>

                        <input
                            type="text"
                            name="genericName"
                            placeholder="e.g. Amoxicillin"
                            required>

                    </label>



                    <label class="field">

                        <span class="field-label">
                            Category:
                        </span>

                        <select
                            name="category"
                            required>

                            <option
                                value=""
                                disabled
                                selected>
                                Select category
                            </option>

                            <option value="1">
                                Pain Relief & Fever
                            </option>

                            <option value="2">
                                Antibiotics
                            </option>

                            <option value="3">
                                High Blood Pressure
                            </option>

                            <option value="4">
                                Diabetes
                            </option>

                            <option value="5">
                                Allergy
                            </option>

                            <option value="6">
                                Stomach & Digestion
                            </option>

                            <option value="7">
                                Vitamins & Supplements
                            </option>

                            <option value="8">
                                Cough, Cold & Breathing
                            </option>

                            <option value="9">
                                Other
                            </option>

                        </select>

                    </label>



                    <label class="field">

                        <span class="field-label">
                            Status:
                        </span>

                        <select
                            name="status"
                            required>

                            <option
                                value=""
                                disabled
                                selected>
                                Set Status
                            </option>

                            <option value="In Stock">
                                In Stock
                            </option>

                            <option value="Low Stock">
                                Low Stock
                            </option>

                            <option value="Out of Stock">
                                Out of Stock
                            </option>

                            <option value="Expired">
                                Expired
                            </option>

                        </select>

                    </label>



                    <label class="field">

                        <span class="field-label">
                            Dosage:
                        </span>

                        <input
                            type="text"
                            name="dosage"
                            placeholder="e.g. 500mg"
                            required>

                    </label>



                    <label class="field">

                        <span class="field-label">
                            Unit:
                        </span>

                        <input
                            type="text"
                            name="unit"
                            placeholder="e.g. tablet/capsule"
                            required>

                    </label>



                    <div class="field-row">



                        <label class="field">

                            <span class="field-label">
                                Quantity:
                            </span>

                            <input
                                type="number"
                                name="quantity"
                                min="0"
                                placeholder="0"
                                required>

                        </label>



                        <label class="field">

                            <span class="field-label">
                                Reorder Level:
                            </span>

                            <input
                                type="number"
                                name="reorderLevel"
                                min="0"
                                placeholder="0"
                                required>

                        </label>



                        <label class="field">

                            <span class="field-label">
                                Expiration Date:
                            </span>

                            <input
                                type="date"
                                name="expirationDate"
                                required>

                        </label>
                    </div>



                    <button
                        type="submit"
                        class="btn btn-solid modal-submit">

                        Enter

                    </button>

                </form>

            </div>

        </div>

    </main>

    <div
        id="expiring-medicines-overlay"
        class="modal-overlay">

        <div
            class="modal-box expiring-medicines-modal" role="dialog" aria-modal="true" aria-labelledby="expiring-medicines-title">

            <div class="expiring-modal-header">

                <div>

                    <h2 id="expiring-medicines-title">
                        Expiring Medicines
                    </h2>

                    <p>
                        Medicines that are approaching their expiration date.
                    </p>

                </div>

                <button
                    type="button"
                    id="expiring-medicines-close"
                    class="expiring-modal-close"
                    aria-label="Close">
                    &times;
                </button>

            </div>

            <div
                id="all-expiring-list"
                class="expiring-medicine-grid"></div>

        </div>

    </div>

    <?php
    // Load footer.
    require_once("../components/mainfooter.php");
    ?>

    <?php require __DIR__ . '/../components/toast.php'; ?>

    <script>
        const userRole = <?php echo json_encode($userRole); ?>;
    </script>

    <script src="../Assets/js/inventory.js?v=shared-toast-1"></script>



</body>

</html>
