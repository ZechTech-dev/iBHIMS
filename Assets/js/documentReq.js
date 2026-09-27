// Manage document req.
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

const idFileInputs = [...personalIdInputs, ...familyIdInputs];

idFileInputs.forEach((input) => {
    const box = document.querySelector(`label[for="${input.id}"]`);
    const preview = box.querySelector("img");
    const instruction = box.querySelector("strong");
    const helper = box.querySelector("small");
    const defaultImage = preview.src;
    const defaultInstruction = instruction.textContent;
    const defaultHelper = helper.textContent;

    input.addEventListener("change", () => {
        const file = input.files?.[0];
        if (!file) return;

        if (!file.type.startsWith("image/") || !["image/jpeg", "image/png"].includes(file.type)) {
            input.value = "";
            showToast("Choose a JPG or PNG image.");
            return;
        }

        if (file.size > 5 * 1024 * 1024) {
            input.value = "";
            showToast("The image must be 5 MB or smaller.");
            return;
        }

        if (preview.dataset.objectUrl) URL.revokeObjectURL(preview.dataset.objectUrl);
        preview.dataset.objectUrl = URL.createObjectURL(file);
        preview.src = preview.dataset.objectUrl;
        preview.alt = `Preview of ${file.name}`;
        instruction.textContent = file.name;
        helper.textContent = "Click to change photo";
        box.classList.add("has-preview");
    });

});

// Set verification mode.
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
// Show toast.
function showToast(message) {
    const toast = document.getElementById("toast");
    if (!toast || !message) return;

    toast.textContent = message;
    toast.classList.add("show");
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toast.classList.remove("show"), 2200);
}

showToast(document.getElementById("toast")?.dataset.message);
