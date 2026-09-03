// function renderTable() {
//   const tbody = document.getElementById("inventory-body");
//   tbody.innerHTML = medicines.map(med => `
//     <tr>
//       <td>
//         <p class="med-name">${med.name}</p>
//         <p class="med-form">${med.form}</p>
//       </td>
//       <td>${med.category}</td>
//       <td><span class="status-pill ${statusClass(med.status)}">${med.status}</span></td>
//       <td>${med.stock}</td>
//       <td>${med.exp}</td>
//       <td>
//         <div class="row-actions">
//           <button class="action-btn action-add">+ Add Stock</button>
//           <button class="action-btn action-delete">Delete</button>
//         </div>
//       </td>
//     </tr>
//   `).join("");
// }
// Removed old renderTable() because medicines are now handled by PHP/MySQL.

function setupAddMedicineModal() {
  const openBtn = document.getElementById("add-medicine-btn");
  const overlay = document.getElementById("add-medicine-overlay");
  const closeBtn = document.getElementById("add-medicine-close");
  const form = document.getElementById("add-medicine-form");

  function openModal() {
    overlay.classList.add("open");
  }

  function closeModal() {
    overlay.classList.remove("open");
    form.reset();
  }

  openBtn.addEventListener("click", openModal);
  closeBtn.addEventListener("click", closeModal);

  overlay.addEventListener("click", (e) => {
    if (e.target === overlay) closeModal();
  });

  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape" && overlay.classList.contains("open")) {
      closeModal();
    }
  });

  // Removed submit event handler so the form can submit to PHP.
}

document.addEventListener("DOMContentLoaded", () => {
  setupAddMedicineModal();
});