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

  // Close when clicking the dark backdrop (but not the box itself)
  overlay.addEventListener("click", (e) => {
    if (e.target === overlay) closeModal();
  });

  // Close on Escape key
  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape" && overlay.classList.contains("open")) closeModal();
  });

  form.addEventListener("submit", (e) => {
    e.preventDefault();
    const data = new FormData(form);
    const name = data.get("medicineName").trim();
    const category = data.get("category");
    const quantity = parseInt(data.get("quantity"), 10) || 0;
    const rawDate = data.get("expirationDate");
    const exp = rawDate
      ? new Date(rawDate).toLocaleDateString("en-US", { month: "2-digit", day: "2-digit", year: "numeric" })
      : "";

    medicines.unshift({
      name: name.toUpperCase(),
      form: "Tablet",
      category,
      status: quantity <= 50 ? "Low Stock" : "In Stock",
      stock: quantity,
      exp,
    });

    renderTable();
    closeModal();
  });
}

document.addEventListener("DOMContentLoaded", () => {
  renderTable();
  setupAddMedicineModal();
});