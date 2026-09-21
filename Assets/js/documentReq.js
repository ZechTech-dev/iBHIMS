const personalButton = document.getElementById("personal-btn");
const immediateFamilyButton = document.getElementById("immediate-family-btn");
const immediateFamilyRow = document.getElementById("immediate-family-row");

function setVerificationMode(showImmediateFamily) {
    immediateFamilyRow.classList.toggle("hidden", !showImmediateFamily);
    personalButton.classList.toggle("active", !showImmediateFamily);
    immediateFamilyButton.classList.toggle("active", showImmediateFamily);
}

personalButton.addEventListener("click", () => setVerificationMode(false));
immediateFamilyButton.addEventListener("click", () => setVerificationMode(true));