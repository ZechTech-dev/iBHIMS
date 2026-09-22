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

}

document.addEventListener("DOMContentLoaded", () => {
  setupAddMedicineModal();
});