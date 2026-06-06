/* =============================================
   RehabConnect – Main JavaScript
   ============================================= */

"use strict";

/* ── Hamburger Menu ── */
const hamburger = document.getElementById('hamburger');
const navLinksWrap = document.getElementById('navLinksWrap');
if (hamburger && navLinksWrap) {
  hamburger.addEventListener('click', () => {
    const open = navLinksWrap.classList.toggle('open');
    hamburger.setAttribute('aria-expanded', open);
    hamburger.querySelectorAll('span').forEach((s, i) => {
      if (open) {
        if (i === 0) s.style.transform = 'rotate(45deg) translate(5px, 5px)';
        if (i === 1) s.style.opacity = '0';
        if (i === 2) s.style.transform = 'rotate(-45deg) translate(5px, -5px)';
      } else {
        s.style.transform = ''; s.style.opacity = '';
      }
    });
  });
}

/* ── Active Nav Link ── */
(function() {
  const path = window.location.pathname.split('/').pop() || 'index.html';
  document.querySelectorAll('.nav-links a').forEach(a => {
    if (a.getAttribute('href') === path) a.classList.add('active');
  });
})();

/* ── Password Toggle ── */
document.querySelectorAll('.password-toggle').forEach(btn => {
  btn.addEventListener('click', () => {
    const input = btn.previousElementSibling;
    if (!input) return;
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    btn.textContent = show ? '🙈' : '👁️';
    btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
  });
});

/* ── Login Form Validation ── */
const loginForm = document.getElementById('loginForm');
if (loginForm) {
  loginForm.addEventListener('submit', function(e) {
    e.preventDefault();
    const email = document.getElementById('email');
    const password = document.getElementById('password');
    let valid = true;

    clearErrors();

    if (!email.value || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value)) {
      showError('emailError', 'Please enter a valid email address.');
      email.focus(); valid = false;
    }
    if (!password.value || password.value.length < 6) {
      showError('passwordError', 'Password must be at least 6 characters.');
      if (valid) password.focus(); valid = false;
    }
    if (valid) {
      const btn = loginForm.querySelector('button[type="submit"]');
      btn.textContent = 'Signing in…';
      btn.disabled = true;
      setTimeout(() => {
        showAlert('loginAlert', 'success', '✅ Login successful! Redirecting to your dashboard…');
        setTimeout(() => window.location.href = 'skills.html', 2000);
      }, 1200);
    }
  });
}

/* ── Register Form Validation ── */
const registerForm = document.getElementById('registerForm');
if (registerForm) {
  registerForm.addEventListener('submit', function(e) {
    e.preventDefault();
    clearErrors();
    const fields = {
      firstName: 'First name is required.',
      lastName:  'Last name is required.',
      regEmail:  'Please enter a valid email address.',
      phone:     'Phone number is required.',
      regPassword: 'Password must be at least 8 characters.',
      confirmPassword: '',
      terms: ''
    };
    let valid = true;

    const firstName = document.getElementById('firstName');
    const lastName  = document.getElementById('lastName');
    const regEmail  = document.getElementById('regEmail');
    const regPassword = document.getElementById('regPassword');
    const confirmPw = document.getElementById('confirmPassword');
    const terms     = document.getElementById('terms');

    if (!firstName.value.trim()) { showError('firstNameError', 'First name is required.'); firstName.focus(); valid = false; }
    if (!lastName.value.trim())  { showError('lastNameError', 'Last name is required.'); if(valid) lastName.focus(); valid = false; }
    if (!regEmail.value || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(regEmail.value)) { showError('regEmailError', 'Enter a valid email.'); if(valid) regEmail.focus(); valid = false; }
    if (!regPassword.value || regPassword.value.length < 8) { showError('regPasswordError', 'Password must be at least 8 characters.'); if(valid) regPassword.focus(); valid = false; }
    if (confirmPw.value !== regPassword.value) { showError('confirmPwError', 'Passwords do not match.'); if(valid) confirmPw.focus(); valid = false; }
    if (!terms.checked) { showError('termsError', 'You must agree to the terms to continue.'); valid = false; }

    if (valid) {
      const btn = registerForm.querySelector('button[type="submit"]');
      btn.textContent = 'Creating Account…';
      btn.disabled = true;
      setTimeout(() => {
        showAlert('registerAlert', 'success', '🎉 Account created! Welcome to RehabConnect. Please check your email to verify your account.');
        btn.textContent = 'Account Created!';
      }, 1400);
    }
  });

  // Password strength meter
  const regPw = document.getElementById('regPassword');
  if (regPw) {
    regPw.addEventListener('input', () => {
      const val = regPw.value;
      const meter = document.getElementById('strengthMeter');
      const label = document.getElementById('strengthLabel');
      if (!meter) return;
      let strength = 0;
      if (val.length >= 8) strength++;
      if (/[A-Z]/.test(val)) strength++;
      if (/[0-9]/.test(val)) strength++;
      if (/[^A-Za-z0-9]/.test(val)) strength++;
      const colors = ['#e74c3c','#e67e22','#f1c40f','#27ae60'];
      const labels = ['Weak','Fair','Good','Strong'];
      meter.style.width = (strength * 25) + '%';
      meter.style.background = colors[strength - 1] || '#ddd';
      if (label) label.textContent = strength > 0 ? labels[strength - 1] : '';
    });
  }
}

/* ── Skills Board Tabs ── */
const tabBtns = document.querySelectorAll('.tab-btn');
tabBtns.forEach(btn => {
  btn.addEventListener('click', () => {
    tabBtns.forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    const target = btn.dataset.tab;
    document.querySelectorAll('.tab-panel').forEach(panel => {
      panel.style.display = panel.id === target ? 'block' : 'none';
    });
  });
});

/* ── Filter Chips ── */
document.querySelectorAll('.filter-chip').forEach(chip => {
  chip.addEventListener('click', () => {
    chip.classList.toggle('active');
  });
});

/* ── Center Cards Selection ── */
document.querySelectorAll('.center-card').forEach(card => {
  card.addEventListener('click', () => {
    document.querySelectorAll('.center-card').forEach(c => c.classList.remove('selected'));
    card.classList.add('selected');
    const name = card.querySelector('.center-card-name')?.textContent;
    if (name) updateMapMarker(name);
  });
});

/* ── Map Init (Leaflet) ── */
function initMap() {
  const mapEl = document.getElementById('map');
  if (!mapEl || typeof L === 'undefined') return;

  const map = L.map('map').setView([-1.2921, 36.8219], 12);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    maxZoom: 18,
  }).addTo(map);

  const centers = [
    { name: "Mathare Hospital Rehab Unit", lat: -1.2611, lng: 36.8578, nacada: true, type: "Inpatient" },
    { name: "Chiromo Lane Medical Centre", lat: -1.2833, lng: 36.7833, nacada: true, type: "Outpatient" },
    { name: "Nairobi West Rehabilitation", lat: -1.3167, lng: 36.8167, nacada: false, type: "Inpatient" },
    { name: "Mater Misericordiae Hospital", lat: -1.3019, lng: 36.8408, nacada: true, type: "Both" },
    { name: "Pangani Recovery Centre",     lat: -1.2750, lng: 36.8450, nacada: true, type: "Outpatient" },
  ];

  const tealIcon = L.divIcon({
    className: '',
    html: `<div style="background:#0a4d4a;color:white;width:32px;height:32px;border-radius:50% 50% 50% 0;transform:rotate(-45deg);display:flex;align-items:center;justify-content:center;box-shadow:0 2px 8px rgba(0,0,0,0.3)"><span style="transform:rotate(45deg);font-size:14px">+</span></div>`,
    iconSize: [32, 32], iconAnchor: [16, 32], popupAnchor: [0, -32]
  });

  window._mapMarkers = {};
  centers.forEach(c => {
    const marker = L.marker([c.lat, c.lng], { icon: tealIcon }).addTo(map);
    marker.bindPopup(`
      <div style="min-width:180px;font-family:'DM Sans',sans-serif">
        <strong style="color:#0a4d4a">${c.name}</strong><br>
        <span style="font-size:12px;color:#607880">${c.type} Care</span>
        ${c.nacada ? '<br><span style="background:#e6f4ea;color:#2e7d32;padding:2px 8px;border-radius:10px;font-size:11px;font-weight:600">NACADA Verified</span>' : ''}
      </div>
    `);
    window._mapMarkers[c.name] = { marker, coords: [c.lat, c.lng] };
  });

  window._leafletMap = map;
}

function updateMapMarker(name) {
  if (!window._leafletMap || !window._mapMarkers) return;
  const item = window._mapMarkers[name];
  if (!item) return;
  window._leafletMap.setView(item.coords, 15);
  item.marker.openPopup();
}

if (document.getElementById('map')) {
  if (typeof L !== 'undefined') {
    initMap();
  } else {
    window.addEventListener('load', initMap);
  }
}

/* ── Helpers ── */
function showError(id, msg) {
  const el = document.getElementById(id);
  if (el) { el.textContent = msg; el.style.display = 'block'; }
}
function clearErrors() {
  document.querySelectorAll('.form-error').forEach(el => {
    el.textContent = ''; el.style.display = 'none';
  });
}
function showAlert(id, type, msg) {
  const el = document.getElementById(id);
  if (!el) return;
  el.className = `alert alert-${type}`;
  el.textContent = msg;
  el.style.display = 'flex';
  el.setAttribute('role', 'alert');
  el.setAttribute('aria-live', 'polite');
  el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

/* ── Post Profile Form ── */
const postProfileForm = document.getElementById('postProfileForm');
if (postProfileForm) {
  postProfileForm.addEventListener('submit', e => {
    e.preventDefault();
    showAlert('profileAlert', 'success', '✅ Your profile has been published! Employers can now discover you.');
    postProfileForm.reset();
  });
}

/* ── File Upload UX ── */
document.querySelectorAll('.upload-zone').forEach(zone => {
  const input = zone.querySelector('input[type="file"]');
  if (!input) return;
  zone.addEventListener('click', () => input.click());
  zone.addEventListener('dragover', e => { e.preventDefault(); zone.style.background = 'rgba(20,146,138,0.08)'; });
  zone.addEventListener('dragleave', () => zone.style.background = '');
  zone.addEventListener('drop', e => {
    e.preventDefault(); zone.style.background = '';
    if (e.dataTransfer.files.length) {
      input.files = e.dataTransfer.files;
      zone.querySelector('p').textContent = `📎 ${e.dataTransfer.files[0].name}`;
    }
  });
  input.addEventListener('change', () => {
    if (input.files.length) {
      zone.querySelector('p').textContent = `📎 ${input.files[0].name}`;
    }
  });
});
