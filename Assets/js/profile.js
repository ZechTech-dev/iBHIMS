const PROFILE_API_URL = "/iBHIMS/Api/get-profile.php";
const UPDATE_PROFILE_API_URL = "/iBHIMS/Api/update-profile.php";
const MAX_PHOTO_BYTES = 5 * 1024 * 1024;
const IMAGE_TYPES = new Set(["image/jpeg", "image/png", "image/gif", "image/webp"]);
const AVATAR_PLACEHOLDER_SVG =
  '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 12c2.7 0 4.9-2.2 4.9-4.9S14.7 2.2 12 2.2 7.1 4.4 7.1 7.1 9.3 12 12 12zm0 2.4c-3.3 0-9.8 1.6-9.8 4.9v2.5h19.6v-2.5c0-3.3-6.5-4.9-9.8-4.9z"/></svg>';

const overlay = document.getElementById("editOverlay");
const form = document.getElementById("editForm");
const saveBtn = document.getElementById("saveEdit");
const photoField = document.getElementById("photoField");
const uploadBox = document.getElementById("uploadBox");
const uploadPreview = document.getElementById("uploadPreview");
const uploadPlaceholder = document.getElementById("uploadPlaceholder");
const photoStatus = document.getElementById("photoStatus");
const choosePhoto = document.getElementById("choosePhoto");
const discardPhoto = document.getElementById("discardPhoto");
const removePhoto = document.getElementById("removePhoto");
const avatarDisplay = document.getElementById("avatarDisplay");
const avatarInput = document.getElementById("avatarInput");
const passwordOverlay = document.getElementById("passwordOverlay");
const passwordForm = document.getElementById("passwordForm");
const savePasswordBtn = document.getElementById("savePassword");
const securityQuestionsForm = document.getElementById("securityQuestionsForm");
const saveSecurityQuestionsBtn = document.getElementById("saveSecurityQuestions");
const securityQuestionsOverlay = document.getElementById("securityQuestionsOverlay");
const securityQuestionsDialog = securityQuestionsOverlay.querySelector('[role="dialog"]');
const changeSecurityQuestionsBtn = document.getElementById("changeSecurityQuestionsBtn");
let securityQuestionsReturnFocus = null;
const fields = {
  fullName: document.getElementById("fullName"),
  username: document.getElementById("username"),
  dob: document.getElementById("dob"),
  sex: document.getElementById("sex"),
  address: document.getElementById("address"),
  contact: document.getElementById("contact"),
  purok: document.getElementById("purok"),
};

let profile = null;
let selectedPhoto = null;
let removeAvatar = false;
let previewDataUrl = null;
let photoReadId = 0;
let photoProcessing = false;
let editReturnFocus = null;
function displayValue(id, value) {
  document.getElementById(id).textContent =
    value === null || value === undefined || value === "" ? "—" : value;
}

function formatDate(value) {
  if (!value) return "—";
  const date = new Date(`${value.slice(0, 10)}T00:00:00`);
  return Number.isNaN(date.getTime())
    ? "—"
    : date.toLocaleDateString("en-US", {
        year: "numeric",
        month: "long",
        day: "numeric",
      });
}

function calculateAge(value) {
  if (!value) return "—";
  const [year, month, day] = value.slice(0, 10).split("-").map(Number);
  const today = new Date();
  return (
    today.getFullYear() -
    year -
    (today.getMonth() + 1 < month || (today.getMonth() + 1 === month && today.getDate() < day)
      ? 1
      : 0)
  );
}

function fullName() {
  return [profile.first_name, profile.middle_name, profile.last_name].filter(Boolean).join(" ");
}

function renderAvatar() {
  const currentSource = profile?.avatar_url;
  const previewSource = removeAvatar ? null : previewDataUrl || currentSource;
  if (currentSource) {
    let image = avatarDisplay.querySelector("img");
    if (!image) {
      image = document.createElement("img");
      avatarDisplay.replaceChildren(image);
    }
    image.src = currentSource;
    image.alt = fullName();
  } else {
    avatarDisplay.innerHTML = AVATAR_PLACEHOLDER_SVG;
  }

  if (previewSource) {
    uploadPreview.src = previewSource;
    uploadPreview.alt = selectedPhoto ? "Selected profile photo preview" : "Current profile photo";
    uploadPreview.hidden = false;
    uploadPlaceholder.hidden = true;
  } else {
    uploadPreview.hidden = true;
    uploadPreview.removeAttribute("src");
    uploadPlaceholder.hidden = false;
  }

  photoStatus.textContent = removeAvatar
    ? "Photo will be removed when you select Save Changes."
    : selectedPhoto
      ? `${selectedPhoto.name} selected. Save changes to upload.`
      : currentSource
        ? "Current profile photo."
        : "No profile photo yet.";
  choosePhoto.textContent = selectedPhoto
    ? "Choose another"
    : currentSource && !removeAvatar
      ? "Change photo"
      : "Choose photo";
  removePhoto.hidden = !previewSource;
  discardPhoto.hidden = !selectedPhoto && !removeAvatar;
  discardPhoto.textContent = removeAvatar ? "Undo removal" : "Discard selection";
}

function renderProfile() {
  if (!profile) return;
  const name = fullName();
  displayValue(
    "displayFullShortName",
    [profile.first_name, profile.last_name].filter(Boolean).join(" "),
  );
  displayValue("displayRole", profile.role_name);
  displayValue("displayId", `BMS-${String(profile.user_id).padStart(3, "0")}`);
  displayValue("acctUsername", profile.username);
  displayValue("acctCreated", formatDate(profile.created_at));
  displayValue("infoFullName", name);
  displayValue("infoAge", calculateAge(profile.birth_date));
  displayValue("infoSex", profile.sex);
  displayValue("infoUsername", profile.username);
  displayValue("infoDob", formatDate(profile.birth_date));
  displayValue("infoAddress", profile.address);
  displayValue("infoPurok", profile.purok_name || (String(profile.role_name).toUpperCase() === "BHW" ? "All Puroks" : null));
  displayValue("infoContact", profile.contact_no);
  renderAvatar();
}

function fillForm() {
  fields.fullName.value = fullName();
  fields.username.value = profile.username || "";
  fields.dob.value = profile.birth_date || "";
  fields.sex.value = profile.sex || "";
  fields.address.value = profile.address || "";
  fields.contact.value = profile.contact_no || "";
  const isBhw = String(profile.role_name).trim().toUpperCase() === "BHW";
  fields.purok.replaceChildren(new Option(isBhw ? "All Puroks" : "Not assigned", ""));
  (profile.puroks || []).forEach((purok) => {
    fields.purok.add(new Option(purok.purok_name, String(purok.purok_id)));
  });
  fields.purok.value = profile.purok_id == null ? "" : String(profile.purok_id);
  fields.purok.disabled = !isBhw;
}

async function loadProfile() {
  const response = await fetch(PROFILE_API_URL, {
    headers: { Accept: "application/json" },
    credentials: "same-origin",
    cache: "no-store",
  });
  const result = await response.json();
  if (!response.ok) throw new Error(result.error || "Unable to load profile.");
  profile = result;
  renderProfile();
  fillForm();
}

function openModal(returnFocus = document.getElementById("avatarBadge")) {
  if (!profile) return;
  const wasClosed = !overlay.classList.contains("open");
  if (wasClosed) {
    fillForm();
    editReturnFocus = returnFocus;
  }
  overlay.classList.add("open");
  document.body.style.overflow = "hidden";
  if (wasClosed) uploadBox.focus();
}

function closeModal() {
  if (saveBtn.disabled) return;
  overlay.classList.remove("open");
  document.body.style.overflow = "";
  photoReadId++;
  photoProcessing = false;
  selectedPhoto = null;
  removeAvatar = false;
  previewDataUrl = null;
  renderAvatar();
  if (editReturnFocus?.isConnected) editReturnFocus.focus();
  editReturnFocus = null;
}

function handlePhoto(file) {
  if (!file || !profile || saveBtn.disabled) return;
  const readId = ++photoReadId;
  photoProcessing = false;
  if (!IMAGE_TYPES.has(file.type)) {
    renderAvatar();
    AppToast.show("Choose a JPG, PNG, GIF, or WebP image.", "error");
    return;
  }
  if (file.size <= 0 || file.size >= MAX_PHOTO_BYTES) {
    renderAvatar();
    AppToast.show("Choose an image under 5 MB.", "error");
    return;
  }
  photoProcessing = true;
  photoStatus.textContent = "Loading photo preview...";
  const reader = new FileReader();
  reader.onload = () => {
    if (readId !== photoReadId) return;
    if (typeof reader.result !== "string" || !reader.result.startsWith("data:image/")) {
      photoProcessing = false;
      renderAvatar();
      AppToast.show("Unable to read this image.", "error");
      return;
    }
    const image = new Image();
    image.onload = () => {
      if (readId !== photoReadId) return;
      photoProcessing = false;
      selectedPhoto = file;
      removeAvatar = false;
      previewDataUrl = reader.result;
      renderAvatar();
      openModal();
      AppToast.show("Photo ready. Select Save Changes to upload it.");
    };
    image.onerror = () => {
      if (readId !== photoReadId) return;
      photoProcessing = false;
      renderAvatar();
      AppToast.show("Choose a valid image file.", "error");
    };
    image.src = reader.result;
  };
  reader.onerror = () => {
    if (readId !== photoReadId) return;
    photoProcessing = false;
    renderAvatar();
    AppToast.show("Unable to read this image.", "error");
  };
  try {
    reader.readAsDataURL(file);
  } catch {
    photoProcessing = false;
    renderAvatar();
    AppToast.show("Unable to read this image.", "error");
  }
}

async function saveProfile() {
  if (!profile || saveBtn.disabled) return;
  if (photoProcessing) {
    AppToast.show("Wait for the photo preview to finish loading.", "error");
    return;
  }
  const name = fields.fullName.value.trim();
  const address = fields.address.value.trim();
  const contact = fields.contact.value.trim();
  if (name.split(/\s+/).length < 2) {
    AppToast.show("Enter a first and last name.", "error");
    return;
  }

  const body = new FormData();
  body.set("fullName", name);
  body.set("dob", fields.dob.value);
  body.set("sex", fields.sex.value);
  body.set("address", address);
  body.set("contactNumber", contact);
  if (String(profile.role_name).trim().toUpperCase() === "BHW") body.set("purok_id", fields.purok.value);
  if (removeAvatar) body.set("removeAvatar", "1");
  if (selectedPhoto) {
    body.set("avatar", selectedPhoto);
    body.set("avatarExpected", "1");
  }

  saveBtn.disabled = true;
  saveBtn.textContent = "Saving...";
  document.getElementById("cancelEdit").disabled = document.getElementById("closeEdit").disabled = true;
  uploadBox.disabled = choosePhoto.disabled = discardPhoto.disabled = removePhoto.disabled = true;
  try {
    const response = await fetch(UPDATE_PROFILE_API_URL, {
      method: "POST",
      body,
      headers: { Accept: "application/json" },
      credentials: "same-origin",
    });
    const responseText = await response.text();
    let result;
    try {
      result = JSON.parse(responseText);
    } catch {
      throw new Error(
        "The server returned an invalid response. Refresh to check whether the photo saved.",
      );
    }
    if (!response.ok) throw new Error(result.error || "Unable to update profile.");
    await loadProfile();
    saveBtn.disabled = false;
    closeModal();
    AppToast.show(result.message || "Profile updated.");
  } catch (error) {
    AppToast.show(error.message || "Unable to update profile.", "error");
  } finally {
    saveBtn.disabled = false;
    saveBtn.textContent = "Save Changes";
    document.getElementById("cancelEdit").disabled = document.getElementById("closeEdit").disabled = false;
    uploadBox.disabled = choosePhoto.disabled = discardPhoto.disabled = removePhoto.disabled = false;
  }
}

document
  .getElementById("openEdit")
  .addEventListener("click", (event) => openModal(event.currentTarget));
document.getElementById("closeEdit").addEventListener("click", closeModal);
document.getElementById("cancelEdit").addEventListener("click", closeModal);
document.getElementById("avatarBadge").addEventListener("click", () => avatarInput.click());
uploadBox.addEventListener("click", () => avatarInput.click());
choosePhoto.addEventListener("click", () => avatarInput.click());
removePhoto.addEventListener("click", () => {
  if (!profile || saveBtn.disabled) return;
  photoReadId++;
  photoProcessing = false;
  selectedPhoto = null;
  previewDataUrl = null;
  avatarInput.value = "";
  removeAvatar = !!profile.avatar_url;
  renderAvatar();
  (removeAvatar ? discardPhoto : choosePhoto).focus();
});
discardPhoto.addEventListener("click", () => {
  photoReadId++;
  photoProcessing = false;
  selectedPhoto = null;
  removeAvatar = false;
  previewDataUrl = null;
  renderAvatar();
  choosePhoto.focus();
});
avatarInput.addEventListener("change", () => {
  handlePhoto(avatarInput.files[0]);
  avatarInput.value = "";
});
photoField.addEventListener("dragover", (event) => {
  event.preventDefault();
  photoField.classList.add("drag-over");
});
photoField.addEventListener("dragleave", (event) => {
  if (!photoField.contains(event.relatedTarget)) photoField.classList.remove("drag-over");
});
photoField.addEventListener("drop", (event) => {
  event.preventDefault();
  photoField.classList.remove("drag-over");
  handlePhoto(event.dataTransfer.files[0]);
});
overlay.addEventListener("click", (event) => {
  if (event.target === overlay) closeModal();
});
document.addEventListener("keydown", (event) => {
  if (event.key === "Escape" && overlay.classList.contains("open")) closeModal();
  if (event.key === "Escape" && passwordOverlay.classList.contains("open")) closePasswordModal();
  if (event.key === "Escape" && securityQuestionsOverlay.classList.contains("open"))
    closeSecurityQuestionsModal();
  if (event.key === "Tab" && overlay.classList.contains("open")) {
    const controls = Array.from(overlay.querySelectorAll("button, input, select, textarea")).filter(
      (element) => !element.disabled && !element.hidden && element.getClientRects().length,
    );
    const first = controls[0];
    const last = controls[controls.length - 1];
    if (event.shiftKey && document.activeElement === first) {
      event.preventDefault();
      last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
      event.preventDefault();
      first.focus();
    }
  }
  if (event.key === "Tab" && securityQuestionsOverlay.classList.contains("open")) {
    const controls = Array.from(
      securityQuestionsDialog.querySelectorAll("button, input, select, textarea"),
    ).filter((element) => !element.disabled && !element.hidden && element.getClientRects().length);
    const first = controls[0];
    const last = controls[controls.length - 1];
    if (event.shiftKey && document.activeElement === first) {
      event.preventDefault();
      last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
      event.preventDefault();
      first.focus();
    }
  }
});
saveBtn.addEventListener("click", saveProfile);
form.addEventListener("submit", (event) => {
  event.preventDefault();
  saveProfile();
});

function closePasswordModal() {
  passwordOverlay.classList.remove("open");
  document.body.style.overflow = "";
  passwordForm.reset();
}

function openSecurityQuestionsModal() {
  securityQuestionsReturnFocus = changeSecurityQuestionsBtn;
  securityQuestionsOverlay.classList.add("open");
  securityQuestionsOverlay.setAttribute("aria-hidden", "false");
  document.body.style.overflow = "hidden";
  document.getElementById("securityFavoriteColor").focus();
}

function closeSecurityQuestionsModal() {
  securityQuestionsOverlay.classList.remove("open");
  securityQuestionsOverlay.setAttribute("aria-hidden", "true");
  document.body.style.overflow = "";
  securityQuestionsForm.reset();
  if (securityQuestionsReturnFocus?.isConnected) securityQuestionsReturnFocus.focus();
  securityQuestionsReturnFocus = null;
}

changeSecurityQuestionsBtn.addEventListener("click", openSecurityQuestionsModal);
document
  .getElementById("closeSecurityQuestions")
  .addEventListener("click", closeSecurityQuestionsModal);
document
  .getElementById("cancelSecurityQuestions")
  .addEventListener("click", closeSecurityQuestionsModal);
securityQuestionsOverlay.addEventListener("click", (event) => {
  if (event.target === securityQuestionsOverlay) closeSecurityQuestionsModal();
});

document.getElementById("changePasswordBtn").addEventListener("click", () => {
  passwordOverlay.classList.add("open");
  document.body.style.overflow = "hidden";
  document.getElementById("currentPassword").focus();
});
document.getElementById("closePassword").addEventListener("click", closePasswordModal);
document.getElementById("cancelPassword").addEventListener("click", closePasswordModal);
passwordOverlay.addEventListener("click", (event) => {
  if (event.target === passwordOverlay) closePasswordModal();
});
passwordForm.addEventListener("submit", async (event) => {
  event.preventDefault();
  if (savePasswordBtn.disabled) return;
  const currentPassword = document.getElementById("currentPassword").value;
  const newPassword = document.getElementById("newPassword").value;
  const confirmation = document.getElementById("confirmPassword").value;
  if (newPassword !== confirmation) {
    AppToast.show("New passwords do not match.", "error");
    return;
  }
  savePasswordBtn.disabled = true;
  try {
    const response = await fetch("/iBHIMS/Api/change-password.php", {
      method: "POST",
      headers: { "Content-Type": "application/json", Accept: "application/json" },
      credentials: "same-origin",
      body: JSON.stringify({ currentPassword, newPassword }),
    });
    const result = await response.json();
    if (!response.ok) throw new Error(result.error || "Unable to change password.");
    closePasswordModal();
    AppToast.show(result.message || "Password changed.");
  } catch (error) {
    AppToast.show(error.message || "Unable to change password.", "error");
  } finally {
    savePasswordBtn.disabled = false;
  }
});

securityQuestionsForm.addEventListener("submit", async (event) => {
  event.preventDefault();
  if (saveSecurityQuestionsBtn.disabled) return;
  const values = new FormData(securityQuestionsForm);
  const answers = Object.fromEntries(
    ["favorite_color", "pet_name", "birth_city", "mother_maiden"].map((type) => [
      type,
      String(values.get(type) || "").trim(),
    ]),
  );
  const currentPassword = String(values.get("current_password") || "");
  if (Object.values(answers).some((answer) => answer.length < 2 || answer.length > 100)) {
    AppToast.show("Enter an answer between 2 and 100 characters for every question.", "error");
    return;
  }
  saveSecurityQuestionsBtn.disabled = true;
  try {
    const response = await fetch("/iBHIMS/Api/security-questions.php", {
      method: "POST",
      headers: { "Content-Type": "application/json", Accept: "application/json" },
      credentials: "same-origin",
      body: JSON.stringify({ answers, currentPassword }),
    });
    const result = await response.json();
    if (!response.ok) throw new Error(result.error || "Unable to save recovery answers.");
    closeSecurityQuestionsModal();
    AppToast.show(result.message || "Recovery answers saved.");
  } catch (error) {
    AppToast.show(error.message || "Unable to save recovery answers.", "error");
  } finally {
    saveSecurityQuestionsBtn.disabled = false;
  }
});

loadProfile().catch((error) => AppToast.show(error.message || "Unable to load profile.", "error"));
