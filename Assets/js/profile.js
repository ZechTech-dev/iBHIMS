const PROFILE_API_URL = '/iBHIMS/Api/get-profile.php';
const UPDATE_PROFILE_API_URL = '/iBHIMS/Api/update-profile.php';
const MAX_PHOTO_BYTES = 5 * 1024 * 1024;
const IMAGE_TYPES = new Set(['image/jpeg', 'image/png', 'image/gif', 'image/webp']);
const AVATAR_PLACEHOLDER_SVG = '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 12c2.7 0 4.9-2.2 4.9-4.9S14.7 2.2 12 2.2 7.1 4.4 7.1 7.1 9.3 12 12 12zm0 2.4c-3.3 0-9.8 1.6-9.8 4.9v2.5h19.6v-2.5c0-3.3-6.5-4.9-9.8-4.9z"/></svg>';

const overlay = document.getElementById('editOverlay');
const form = document.getElementById('editForm');
const saveBtn = document.getElementById('saveEdit');
const toast = document.getElementById('toast');
const uploadBox = document.getElementById('uploadBox');
const uploadPreview = document.getElementById('uploadPreview');
const uploadPlaceholder = document.getElementById('uploadPlaceholder');
const avatarDisplay = document.getElementById('avatarDisplay');
const avatarInput = document.getElementById('avatarInput');
const passwordOverlay = document.getElementById('passwordOverlay');
const passwordForm = document.getElementById('passwordForm');
const savePasswordBtn = document.getElementById('savePassword');
const fields = {
    fullName: document.getElementById('fullName'),
    username: document.getElementById('username'),
    dob: document.getElementById('dob'),
    sex: document.getElementById('sex'),
    address: document.getElementById('address'),
    email: document.getElementById('email'),
    contact: document.getElementById('contact')
};

let profile = null;
let selectedPhoto = null;
let previewDataUrl = null;
let toastTimer;

function showToast(message) {
    toast.textContent = message;
    toast.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toast.classList.remove('show'), 3500);
}

function displayValue(id, value) {
    document.getElementById(id).textContent = value === null || value === undefined || value === '' ? '—' : value;
}

function formatDate(value) {
    if (!value) return '—';
    const date = new Date(`${value.slice(0, 10)}T00:00:00`);
    return Number.isNaN(date.getTime()) ? '—' : date.toLocaleDateString('en-US', {
        year: 'numeric', month: 'long', day: 'numeric'
    });
}

function calculateAge(value) {
    if (!value) return '—';
    const [year, month, day] = value.slice(0, 10).split('-').map(Number);
    const today = new Date();
    return today.getFullYear() - year - (
        today.getMonth() + 1 < month ||
        (today.getMonth() + 1 === month && today.getDate() < day) ? 1 : 0
    );
}

function fullName() {
    return [profile.first_name, profile.middle_name, profile.last_name].filter(Boolean).join(' ');
}

function renderAvatar() {
    const source = previewDataUrl || profile?.avatar_url;
    if (source) {
        let image = avatarDisplay.querySelector('img');
        if (!image) {
            image = document.createElement('img');
            avatarDisplay.replaceChildren(image);
        }
        image.src = source;
        image.alt = fullName();
        uploadPreview.src = source;
        uploadPreview.hidden = false;
        uploadPlaceholder.hidden = true;
    } else {
        avatarDisplay.innerHTML = AVATAR_PLACEHOLDER_SVG;
        uploadPreview.hidden = true;
        uploadPreview.removeAttribute('src');
        uploadPlaceholder.hidden = false;
    }
}

function renderProfile() {
    if (!profile) return;
    const name = fullName();
    displayValue('displayFullShortName', [profile.first_name, profile.last_name].filter(Boolean).join(' '));
    displayValue('displayRole', profile.role_name);
    displayValue('displayId', `BMS-${String(profile.user_id).padStart(3, '0')}`);
    displayValue('acctUsername', profile.username);
    displayValue('acctCreated', formatDate(profile.created_at));
    displayValue('infoFullName', name);
    displayValue('infoAge', calculateAge(profile.birth_date));
    displayValue('infoSex', profile.sex);
    displayValue('infoUsername', profile.username);
    displayValue('infoDob', formatDate(profile.birth_date));
    displayValue('infoAddress', profile.address);
    displayValue('infoContact', profile.contact_no);
    displayValue('infoEmail', profile.email);
    renderAvatar();
}

function fillForm() {
    fields.fullName.value = fullName();
    fields.username.value = profile.username || '';
    fields.dob.value = profile.birth_date || '';
    fields.sex.value = profile.sex || '';
    fields.address.value = profile.address || '';
    fields.email.value = profile.email || '';
    fields.contact.value = profile.contact_no || '';
}

async function loadProfile() {
    const response = await fetch(PROFILE_API_URL, {
        headers: { Accept: 'application/json' }, credentials: 'same-origin', cache: 'no-store'
    });
    const result = await response.json();
    if (!response.ok) throw new Error(result.error || 'Unable to load profile.');
    profile = result;
    renderProfile();
    fillForm();
}

function openModal() {
    if (!profile) return;
    if (!overlay.classList.contains('open')) fillForm();
    overlay.classList.add('open');
    document.body.style.overflow = 'hidden';
}

function closeModal() {
    overlay.classList.remove('open');
    document.body.style.overflow = '';
    selectedPhoto = null;
    previewDataUrl = null;
    renderAvatar();
}

function handlePhoto(file) {
    if (!file || !profile) return;
    if (!IMAGE_TYPES.has(file.type)) {
        showToast('Choose a JPG, PNG, GIF, or WebP image.');
        return;
    }
    if (file.size <= 0 || file.size >= MAX_PHOTO_BYTES) {
        showToast('Choose an image under 5 MB.');
        return;
    }
    const reader = new FileReader();
    reader.onload = () => {
        if (typeof reader.result !== 'string' || !reader.result.startsWith('data:image/')) {
            showToast('Unable to read this image.');
            return;
        }
        const image = new Image();
        image.onload = () => {
            selectedPhoto = file;
            previewDataUrl = reader.result;
            renderAvatar();
            openModal();
            showToast('Photo ready. Select Save Edit to upload it.');
        };
        image.onerror = () => showToast('Choose a valid image file.');
        image.src = reader.result;
    };
    reader.onerror = () => showToast('Unable to read this image.');
    reader.readAsDataURL(file);
}

async function saveProfile() {
    if (!profile || saveBtn.disabled) return;
    const name = fields.fullName.value.trim();
    const address = fields.address.value.trim();
    const email = fields.email.value.trim();
    const contact = fields.contact.value.trim();
    if (name.split(/\s+/).length < 2 || !email) {
        showToast('Enter a full name and email address.');
        return;
    }
    if (!fields.email.checkValidity()) {
        showToast('Enter a valid email address.');
        return;
    }

    const body = new FormData();
    body.set('fullName', name);
    body.set('dob', fields.dob.value);
    body.set('sex', fields.sex.value);
    body.set('address', address);
    body.set('email', email);
    body.set('contactNumber', contact);
    if (selectedPhoto) {
        body.set('avatar', selectedPhoto);
        body.set('avatarExpected', '1');
    }

    saveBtn.disabled = true;
    try {
        const response = await fetch(UPDATE_PROFILE_API_URL, {
            method: 'POST', body, headers: { Accept: 'application/json' }, credentials: 'same-origin'
        });
        const responseText = await response.text();
        let result;
        try {
            result = JSON.parse(responseText);
        } catch {
            throw new Error('The server returned an invalid response. Refresh to check whether the photo saved.');
        }
        if (!response.ok) throw new Error(result.error || 'Unable to update profile.');
        await loadProfile();
        closeModal();
        showToast(result.message || 'Profile updated.');
    } catch (error) {
        showToast(error.message || 'Unable to update profile.');
    } finally {
        saveBtn.disabled = false;
    }
}

document.getElementById('openEdit').addEventListener('click', openModal);
document.getElementById('closeEdit').addEventListener('click', closeModal);
document.getElementById('cancelEdit').addEventListener('click', closeModal);
document.getElementById('avatarBadge').addEventListener('click', () => avatarInput.click());
uploadBox.addEventListener('click', () => avatarInput.click());
uploadBox.addEventListener('keydown', event => {
    if (event.key === 'Enter' || event.key === ' ') {
        event.preventDefault();
        avatarInput.click();
    }
});
avatarInput.addEventListener('change', () => {
    handlePhoto(avatarInput.files[0]);
    avatarInput.value = '';
});
uploadBox.addEventListener('dragover', event => {
    event.preventDefault();
    uploadBox.classList.add('drag-over');
});
uploadBox.addEventListener('dragleave', () => uploadBox.classList.remove('drag-over'));
uploadBox.addEventListener('drop', event => {
    event.preventDefault();
    uploadBox.classList.remove('drag-over');
    handlePhoto(event.dataTransfer.files[0]);
});
overlay.addEventListener('click', event => {
    if (event.target === overlay) closeModal();
});
document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && overlay.classList.contains('open')) closeModal();
    if (event.key === 'Escape' && passwordOverlay.classList.contains('open')) closePasswordModal();
});
saveBtn.addEventListener('click', saveProfile);
form.addEventListener('submit', event => {
    event.preventDefault();
    saveProfile();
});

function closePasswordModal() {
    passwordOverlay.classList.remove('open');
    document.body.style.overflow = '';
    passwordForm.reset();
}

document.getElementById('changePasswordBtn').addEventListener('click', () => {
    passwordOverlay.classList.add('open');
    document.body.style.overflow = 'hidden';
    document.getElementById('currentPassword').focus();
});
document.getElementById('closePassword').addEventListener('click', closePasswordModal);
document.getElementById('cancelPassword').addEventListener('click', closePasswordModal);
passwordOverlay.addEventListener('click', event => {
    if (event.target === passwordOverlay) closePasswordModal();
});
passwordForm.addEventListener('submit', async event => {
    event.preventDefault();
    if (savePasswordBtn.disabled) return;
    const currentPassword = document.getElementById('currentPassword').value;
    const newPassword = document.getElementById('newPassword').value;
    const confirmation = document.getElementById('confirmPassword').value;
    if (newPassword !== confirmation) {
        showToast('New passwords do not match.');
        return;
    }
    savePasswordBtn.disabled = true;
    try {
        const response = await fetch('/iBHIMS/Api/change-password.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ currentPassword, newPassword })
        });
        const result = await response.json();
        if (!response.ok) throw new Error(result.error || 'Unable to change password.');
        closePasswordModal();
        showToast(result.message || 'Password changed.');
    } catch (error) {
        showToast(error.message || 'Unable to change password.');
    } finally {
        savePasswordBtn.disabled = false;
    }
});

loadProfile().catch(error => showToast(error.message || 'Unable to load profile.'));
