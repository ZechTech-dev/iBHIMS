const MOCK_DASHBOARD_DATA = {
  stats: {
    patientsToday: 12,
    patientsThisWeek: 54
  },

  consultations: [
    { patient: 'Joseph Meman',  date: 'August 15, 2026', time: '12:59 PM', badge: 'Today' },
    { patient: 'Ana Reyes',     date: 'August 15, 2026', time: '1:30 PM',  badge: 'Today' },
    { patient: 'Marco Santos',  date: 'August 20, 2026', time: '9:00 AM',  badge: 'In 5 days' },
    { patient: 'Liza Cruz',     date: 'August 18, 2026', time: '3:15 PM',  badge: 'In 3 days' }
  ],

  services: [
    { label: 'Prenatal Check-up',   count: 62, color: '#2e8b57' },
    { label: 'Child Immunization',  count: 48, color: '#f2a83c' },
    { label: 'Blood Sugar Check',   count: 39, color: '#e05656' },
    { label: 'General Consultation',count: 20, color: '#2e6fdb' }
  ],

  employees: [
    { name: 'Ana Reyes',    purok: 'Purok Singuelas', status: 'active' },
    { name: 'Marco Santos', purok: 'Maligaya East',   status: 'inactive' },
    { name: 'Liza Cruz',    purok: 'Ramirez',          status: 'inactive' },
    { name: 'Ramon Garcia', purok: 'Maligaya East',   status: 'active' }
  ]
};

async function fetchDashboardData(){
  return MOCK_DASHBOARD_DATA;
}

let inventoryRequestId = 0;

async function fetchDashboardInventory(page){
  const url = new URL('/iBHIMS/Api/dashboard-inventory.php', window.location.origin);
  url.searchParams.set('page', String(page));
  const response = await fetch(url.toString(), {
    headers: { Accept: 'application/json' },
    credentials: 'same-origin',
    cache: 'no-store'
  });
  const data = await response.json();
  if (!response.ok || !data.success) {
    throw new Error(data.message || 'Unable to load inventory.');
  }
  return data;
}

async function fetchDashboardProfile(){
  const response = await fetch('/iBHIMS/Api/get-profile.php', {
    headers: { Accept: 'application/json' },
    credentials: 'same-origin',
    cache: 'no-store'
  });
  const profile = await response.json();
  if (!response.ok) throw new Error(profile.error || 'Unable to load profile.');
  return profile;
}

function renderWelcome(profile){
  const name = [profile.first_name, profile.last_name].filter(Boolean).join(' ') || profile.username || 'User';
  document.getElementById('dashboard-user-name').textContent = name;
  document.getElementById('dashboard-user-role').textContent = profile.role_name || 'Staff';

  if (profile.avatar_url) {
    const avatar = document.querySelector('.profile-circle');
    const image = new Image();
    image.alt = '';
    image.onload = () => avatar.replaceChildren(image);
    image.src = profile.avatar_url;
  }
}

function renderStats(stats){
  document.getElementById('patients-today').textContent = stats.patientsToday;
  document.getElementById('patients-this-week').textContent = stats.patientsThisWeek;
}

function renderDateTime(){
  const now = new Date();
  const dateEl = document.getElementById('dashboard-date');
  const timeEl = document.getElementById('dashboard-time');

  dateEl.textContent = now.toLocaleDateString('en-US', {
    month: 'long', day: 'numeric', year: 'numeric'
  }).toUpperCase();

  timeEl.textContent = now.toLocaleTimeString('en-US', { hour12: false });
}

function renderConsultations(consultations){
  const list = document.getElementById('consultations-list');

  if(!consultations.length){
    list.innerHTML = '<div class="empty-state compact">No upcoming consultations.</div>';
    return;
  }

  list.innerHTML = consultations.map(c => `
    <div class="consultation-row">
      <svg viewBox="0 0 24 24"width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
       <rect x="3"y="4" width="18" height="18" rx="2"></rect>
         <path d="M16 2v4M8 2v4M3 10h18"></path>
       </svg>
      <div class="consultation-info">
        <strong>${escapeHtml(c.patient)}</strong>
        <span>${escapeHtml(c.date)} &middot; ${escapeHtml(c.time)}</span>
      </div>
      <span class="today-badge">${escapeHtml(c.badge)}</span>
    </div>
  `).join('');
}

function renderInventory(items){
  const body = document.getElementById('inventory-body');

  if(!items.length){
    body.innerHTML = '<tr><td colspan="2" class="table-empty">No inventory records.</td></tr>';
    return;
  }

  const statusClass = { 'In Stock': 'in-stock', 'Low Stock': 'low-stock', 'Out of Stock': 'out-of-stock', Expired: 'expired' };

  body.innerHTML = items.map(item => `
    <tr>
      <td>${escapeHtml(item.medicine_name)}</td>
      <td><span class="status-pill ${statusClass[item.status] || ''}">${escapeHtml(item.status)}</span></td>
    </tr>
  `).join('');
}

function renderInventoryPagination(pagination){
  const controls = document.getElementById('inventory-pagination');
  const page = Number(pagination.page);
  const pages = Number(pagination.total_pages);
  controls.hidden = Number(pagination.total) === 0;
  controls.dataset.page = String(page);
  document.getElementById('inventory-page-info').textContent = `Page ${page} of ${pages}`;
  controls.querySelector('[data-direction="previous"]').disabled = page <= 1;
  controls.querySelector('[data-direction="next"]').disabled = page >= pages;
}

async function loadInventoryPage(page){
  const requestId = ++inventoryRequestId;
  const card = document.querySelector('.inventory-card');
  const controls = document.getElementById('inventory-pagination');
  card.setAttribute('aria-busy', 'true');
  controls.querySelectorAll('button').forEach(button => { button.disabled = true; });

  try {
    const data = await fetchDashboardInventory(page);
    if (requestId !== inventoryRequestId) return;
    renderInventory(data.inventory);
    renderInventoryPagination(data.inventory_pagination);
  } catch (error) {
    if (requestId !== inventoryRequestId) return;
    console.error('Failed to load dashboard inventory.', error);
    document.getElementById('inventory-body').innerHTML = '<tr><td colspan="2" class="table-empty">Unable to load inventory. Please refresh the page.</td></tr>';
    controls.hidden = true;
  } finally {
    if (requestId === inventoryRequestId) card.setAttribute('aria-busy', 'false');
  }
}

function renderServiceOverview(services){
  const donut = document.getElementById('service-donut');
  const legend = document.getElementById('service-legend');

  if(!services.length){
    donut.classList.add('is-empty');
    donut.style.background = 'none';
    legend.innerHTML = '<li class="empty-state compact">No consultations recorded this month.</li>';
    return;
  }

  donut.classList.remove('is-empty');

  const total = services.reduce((sum, s) => sum + s.count, 0);

  // Build the conic-gradient stops for the donut ring
  let cursor = 0;
  const stops = services.map(s => {
    const start = cursor;
    const pct = total ? (s.count / total) * 100 : 0;
    cursor += pct;
    return `${s.color} ${start}% ${cursor}%`;
  }).join(', ');
  donut.style.background = `conic-gradient(${stops})`;

  // Build the legend, plus a running total row
  const rows = services.map(s => {
    const pct = total ? Math.round((s.count / total) * 100) : 0;
    return `
      <li class="legend-row">
        <span class="legend-dot" style="background:${s.color}"></span>
        <span class="legend-label">${escapeHtml(s.label)}</span>
        <span class="legend-value">${s.count} (${pct}%)</span>
      </li>
    `;
  }).join('');

  legend.innerHTML = rows + `
    <li class="legend-row legend-total">
      <span class="legend-label">Total Consultations</span>
      <span class="legend-value">${total}</span>
    </li>
  `;
}

function renderEmployees(employees){
  const body = document.getElementById('employees-body');

  if(!employees.length){
    body.innerHTML = '<tr><td colspan="3" class="table-empty">No employee records.</td></tr>';
    return;
  }

  const statusLabel = { active: 'Active', inactive: 'Inactive' };

  body.innerHTML = employees.map(e => `
    <tr>
      <td>${escapeHtml(e.name)}</td>
      <td>${escapeHtml(e.purok)}</td>
      <td><span class="status-pill ${e.status}">${statusLabel[e.status] || e.status}</span></td>
    </tr>
  `).join('');
}

function escapeHtml(str){
  const div = document.createElement('div');
  div.textContent = str;
  return div.innerHTML;
}

function showDashboardMessage(text){
  const box = document.getElementById('dashboard-message');
  document.getElementById('dashboard-message-text').textContent = text;
  box.hidden = false;
}

async function initDashboard(){
  // Live clock ticks regardless of data-load success
  renderDateTime();
  setInterval(renderDateTime, 1000);

  const content = document.getElementById('dashboard-content');
  const inventoryControls = document.getElementById('inventory-pagination');
  inventoryControls.addEventListener('click', event => {
    const button = event.target.closest('button[data-direction]');
    if (!button || button.disabled) return;
    const nextPage = Number(inventoryControls.dataset.page) + (button.dataset.direction === 'next' ? 1 : -1);
    loadInventoryPage(nextPage);
  });
  loadInventoryPage(1);

  const profilePromise = fetchDashboardProfile()
    .then(renderWelcome)
    .catch(err => {
      console.error('Failed to load dashboard profile.', err);
      document.getElementById('dashboard-user-name').textContent = 'User';
      document.getElementById('dashboard-user-role').textContent = 'Profile unavailable';
      showDashboardMessage('Could not load your profile. Please refresh the page.');
    });

  try{
    const data = await fetchDashboardData();
    renderStats(data.stats);
    renderConsultations(data.consultations);
    renderServiceOverview(data.services);
    renderEmployees(data.employees);
  }catch(err){
    console.error('Failed to load dashboard data.', err);
    showDashboardMessage('Could not load dashboard data. Please refresh the page.');
  }finally{
    await profilePromise;
    content.setAttribute('aria-busy', 'false');
  }
}

initDashboard();
