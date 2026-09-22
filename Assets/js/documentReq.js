const personalButton = document.getElementById("personal-btn");
const immediateFamilyButton = document.getElementById("immediate-family-btn");
const immediateFamilyRow = document.getElementById("immediate-family-row");
const natureInput = document.getElementById("nature_id");
const familyProxyFields = document.getElementById("family-proxy-fields");
const proxyInputs = [
    document.getElementById("proxy_first_name"),
    document.getElementById("proxy_last_name")
];
const personalIdInputs = [
    document.getElementById("personal-id-front"),
    document.getElementById("personal-id-back")
];
const familyIdInputs = [
    document.getElementById("family-id-front"),
    document.getElementById("family-id-back")
];

function setVerificationMode(showImmediateFamily) {
    natureInput.value = showImmediateFamily ? "2" : "1";
    immediateFamilyRow.classList.toggle("hidden", !showImmediateFamily);
    familyProxyFields.classList.toggle("hidden", !showImmediateFamily);
    personalButton.classList.toggle("active", !showImmediateFamily);
    immediateFamilyButton.classList.toggle("active", showImmediateFamily);
    personalIdInputs.forEach((input) => input.required = !showImmediateFamily);
    familyIdInputs.forEach((input) => input.required = showImmediateFamily);
    proxyInputs.forEach((input) => input.required = showImmediateFamily);
}

personalButton.addEventListener("click", () => setVerificationMode(false));
immediateFamilyButton.addEventListener("click", () => setVerificationMode(true));
setVerificationMode(false);

let toastTimer;
function showToast(message) {
    const toast = document.getElementById("toast");
    if (!toast || !message) return;

    toast.textContent = message;
    toast.classList.add("show");
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toast.classList.remove("show"), 2200);
}

showToast(document.getElementById("toast")?.dataset.message);