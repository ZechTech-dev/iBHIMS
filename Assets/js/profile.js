
let profileData = {
    shortName: 'User 01',
    role: 'SuperAdmin',
    employeeId: 'BMS-001',
    username: 'usertest',
    accountCreated: 'April 17, 2026',
    lastLogin: 'September 21, 2026 · 17:12:00',
    avatarUrl: '',

    fullName: 'User test 1',
    age: 20,
    sex: 'Male',
    dob: '2005-09-16',
    dobDisplay: 'September 16, 2005',
    address: 'Magtanggol, Science City of Muñoz',
    contactNumber: '09 11111 111',
    email: 'sample@email.com'
};

const PROFILE_API_URL = '/iBHIMS/Api/get-profile.php';
const UPDATE_PROFILE_API_URL = '/iBHIMS/Api/update-profile.php';

const overlay = document.getElementById('editOverlay');
const openBtn = document.getElementById('openEdit');
const closeBtn = document.getElementById('closeEdit');
const cancelBtn = document.getElementById('cancelEdit');
const saveBtn = document.getElementById('saveEdit');
const toast = document.getElementById('toast');
const uploadBox = document.getElementById('uploadBox');
const uploadPreview = document.getElementById('uploadPreview');
const uploadPlaceholder = document.getElementById('uploadPlaceholder');
const avatarDisplay = document.getElementById('avatarDisplay');
const avatarBadge = document.getElementById('avatarBadge');
const avatarInput = document.getElementById('avatarInput');
const logoutBtn = document.getElementById('logoutBtn');
const AVATAR_PLACEHOLDER_SVG = '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 12c2.7 0 4.9-2.2 4.9-4.9S14.7 2.2 12 2.2 7.1 4.4 7.1 7.1 9.3 12 12 12zm0 2.4c-3.3 0-9.8 1.6-9.8 4.9v2.5h19.6v-2.5c0-3.3-6.5-4.9-9.8-4.9z"/></svg>';

const formFields = {
    fullName: document.getElementById('fullName'),
    username: document.getElementById('username'),
    dob: document.getElementById('dob'),
    address: document.getElementById('address'),
    email: document.getElementById('email'),
    contact: document.getElementById('contact')
};

// Paints the current profileData onto the page (profile card + info panel + form)
function renderProfile() {
    document.getElementById('displayFullShortName').textContent = profileData.shortName;
    document.getElementById('displayRole').textContent = profileData.role;
    document.getElementById('displayId').textContent = profileData.employeeId;
    document.getElementById('acctUsername').textContent = profileData.username;
    document.getElementById('acctCreated').textContent = profileData.accountCreated;
    document.getElementById('acctLastLogin').textContent = profileData.lastLogin;

    document.getElementById('infoFullName').textContent = profileData.fullName;
    document.getElementById('infoAge').textContent = profileData.age;
    document.getElementById('infoSex').textContent = profileData.sex;
    document.getElementById('infoUsername').textContent = profileData.username;
    document.getElementById('infoDob').textContent = profileData.dobDisplay;
    document.getElementById('infoAddress').textContent = profileData.address;
    document.getElementById('infoContact').textContent = profileData.contactNumber;
    document.getElementById('infoEmail').textContent = profileData.email;

    formFields.fullName.value = profileData.fullName;
    formFields.username.value = profileData.username;
    formFields.dob.value = profileData.dob;
    formFields.address.value = profileData.address;
    formFields.email.value = profileData.email;
    formFields.contact.value = profileData.contactNumber;

    renderAvatar();
}

// Reflects profileData.avatarUrl on both the profile card circle and the modal's upload box
function renderAvatar() {
    if (profileData.avatarUrl) {
        avatarDisplay.replaceChildren();
        const avatarImage = document.createElement('img');
        avatarImage.src = profileData.avatarUrl;
        avatarImage.alt = profileData.fullName;
        avatarDisplay.appendChild(avatarImage);
        uploadPreview.src = profileData.avatarUrl;
        uploadPreview.hidden = false;
        uploadPlaceholder.hidden = true;
    } else {
        avatarDisplay.innerHTML = AVATAR_PLACEHOLDER_SVG;
        uploadPreview.hidden = true;
        uploadPreview.removeAttribute('src');
        uploadPlaceholder.hidden = false;
    }
}

function mapApiProfile(data) {
    const fullName = data.full_name || `${data.first_name || ''} ${data.last_name || ''}`.trim();
    const nameParts = fullName.split(' ').filter(Boolean);
    return {
        ...profileData,
        fullName,
        shortName: nameParts.slice(0, 1).concat(nameParts.slice(-1)).join(' '),
        role: data.role_name || profileData.role,
        employeeId: data.user_id ? `BMS-${String(data.user_id).padStart(3, '0')}` : profileData.employeeId,
        username: data.username || profileData.username,
        accountCreated: data.created_at ? new Date(data.created_at).toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' }) : profileData.accountCreated,
        lastLogin: data.last_login ? new Date(data.last_login).toLocaleString('en-US') : profileData.lastLogin,
        avatarUrl: data.avatar_data_url || '',
        age: data.date_of_birth ? calculateAge(data.date_of_birth) : profileData.age,
        sex: data.sex || profileData.sex,
        dob: data.date_of_birth || profileData.dob,
        dobDisplay: data.date_of_birth ? formatDobDisplay(data.date_of_birth) : profileData.dobDisplay,
        address: data.address || profileData.address,
        contactNumber: data.contact_no || profileData.contactNumber,
        email: data.email || profileData.email
    };
}

function calculateAge(isoDate) {
    const birthDate = new Date(`${isoDate}T00:00:00`);
    const today = new Date();
    let age = today.getFullYear() - birthDate.getFullYear();
    const birthdayHasPassed = today.getMonth() > birthDate.getMonth()
        || (today.getMonth() === birthDate.getMonth() && today.getDate() >= birthDate.getDate());
    return birthdayHasPassed ? age : age - 1;
}

async function loadProfile() {
    try {
        const response = await fetch(PROFILE_API_URL, { headers: { Accept: 'application/json' } });
        if (!response.ok) throw new Error('Unable to load profile.');
        profileData = mapApiProfile(await response.json());
    } catch (error) {
        showToast(error.message);
    }
    renderProfile();
}

// Opens the OS file picker; reused by both the "+" badge and the modal's upload box
function pickAvatarFile() {
    avatarInput.click();
}

function handleAvatarFile(file) {
    if (!file) return;

    if (!file.type.startsWith('image/')) {
        showToast('Please choose an image file.');
        return;
    }
    const maxBytes = 5 * 1024 * 1024; // 5MB
    if (file.size > maxBytes) {
        showToast('Image is too large — please choose one under 5MB.');
        return;
    }

    const reader = new FileReader();
    reader.onload = () => {
        profileData.avatarUrl = reader.result;
        renderAvatar();
        showToast('Profile photo updated.');
    };
    reader.onerror = () => showToast('Could not read that image — please try again.');
    reader.readAsDataURL(file);
}

function showToast(msg) {
    toast.textContent = msg;
    toast.classList.add('show');
    setTimeout(() => toast.classList.remove('show'), 2200);
}

function openModal() {
    overlay.classList.add('open');
    document.body.style.overflow = 'hidden';
}
function closeModal() {
    overlay.classList.remove('open');
    document.body.style.overflow = '';
}

openBtn.addEventListener('click', openModal);
closeBtn.addEventListener('click', closeModal);
cancelBtn.addEventListener('click', closeModal);

overlay.addEventListener('click', (e) => {
     if (e.target === overlay) closeModal(); 
    });
document.addEventListener('keydown', (e) => { 
    if (e.key === 'Escape' && overlay.classList.contains('open'))
        closeModal(); 
    });

function formatDobDisplay(isoDate) {
    if (!isoDate) return '';
    const [year, month, day] = isoDate.split('-').map(Number);
    const date = new Date(year, month - 1, day);
    return date.toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' });
}

saveBtn.addEventListener('click', async () => {
    const fullName = formFields.fullName.value.trim();
    const dob = formFields.dob.value;
    const address = formFields.address.value.trim();
    const email = formFields.email.value.trim();
    const contact = formFields.contact.value.trim();

    if (!fullName || !address || !email || !contact) {
        showToast('Please fill in all required fields.');
        return;
    }

    profileData.fullName = fullName;
    profileData.address = address;
    profileData.email = email;
    profileData.contactNumber = contact;
    if (dob) {
        profileData.dob = dob;
        profileData.dobDisplay = formatDobDisplay(dob);
    }
    profileData.shortName = fullName.split(' ').slice(0, 1).concat(fullName.split(' ').slice(-1)).join(' ');

    try {
        const response = await fetch(UPDATE_PROFILE_API_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify({
                fullName,
                dob,
                address,
                email,
                contactNumber: contact,
                avatarUrl: profileData.avatarUrl
            })
        });
        const result = await response.json();
        if (!response.ok) throw new Error(result.error || 'Unable to update profile.');
        renderProfile();
        closeModal();
        showToast(result.message);
    } catch (error) {
        showToast(error.message);
    }
});

avatarBadge.addEventListener('click', pickAvatarFile);
uploadBox.addEventListener('click', pickAvatarFile);
avatarInput.addEventListener('change', () => {
    handleAvatarFile(avatarInput.files[0]);
    avatarInput.value = ''; // allow re-selecting the same file later
});


uploadBox.addEventListener('dragover', (e) => {
    e.preventDefault();
    uploadBox.classList.add('drag-over');
});
uploadBox.addEventListener('dragleave', () => uploadBox.classList.remove('drag-over'));
uploadBox.addEventListener('drop', (e) => {
    e.preventDefault();
    uploadBox.classList.remove('drag-over');
    handleAvatarFile(e.dataTransfer.files[0]);
});

logoutBtn.addEventListener('click', () => showToast('Logged out.'));

loadProfile();
