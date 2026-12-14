/* ==========================================================
   FIMURA CAFE - Customer Frontend Controller
   3D Hero Slider, Falling Cafe Canvas, Voucher, Dine-in Table,
   3D Storytelling, 3D Coverflow Gallery & Cafe Music Player
   ========================================================== */

const HERO_SLIDES = {
  kopi: {
    src: 'assets/videos/kopi.mp4',
    kicker: 'FIMURA CAFE MAKASSAR • 08.00 - 22.00 WITA',
    headline: 'SAJIAN HANGAT<br/>SETIAP MOMEN.',
    desc: 'Dari hidangan dapur hangat, pastry renyah, minuman teh dan matcha, hingga kopi pilihan. Pesan langsung dari meja Anda atau reservasi ruang sebelum datang.',
    floatImg: 'uploads/menu_1.jpg',
    title: 'Minuman & Kopi Bar',
    sub: 'Cappuccino, Matcha dan Seduh Manual'
  },
  makanan: {
    src: 'assets/videos/makanan.mp4',
    kicker: 'DAPUR HANGAT FIMURA • DIMASAK SEGAR',
    headline: 'HIDANGAN DAPUR<br/>PENUH RASA.',
    desc: 'Nikmati Nasi Ayam Sambal Matah, Beef Rice Bowl Teriyaki, hingga Aglio Olio Smoked Beef yang dimasak hangat sesaat setelah pesanan diterima.',
    floatImg: 'uploads/menu_7.jpg',
    title: 'Dapur Hangat Fimura',
    sub: 'Rice Bowl, Pasta dan Menu Utama'
  },
  spesial: {
    src: 'assets/videos/spesial.mp4',
    kicker: 'NON-KOPI & PASTRY • TEMAN SANTAI',
    headline: 'MATCHA, TEH &amp;<br/>PASTRY RENYAH.',
    desc: 'Pilihan Matcha Ceremonial, Lychee Tea segar, Almond Butter Croissant, dan Truffle Fries untuk menemani waktu kerja maupun santai di sore hari.',
    floatImg: 'uploads/menu_9.jpg',
    title: 'Teh, Matcha & Pastry',
    sub: 'Camilan panggang dan minuman segar'
  },
  cafe: {
    src: 'assets/videos/cafe.mp4',
    kicker: 'INDOOR, TERAS & RUANG DISKUSI',
    headline: 'RUANG NYAMAN<br/>UNTUK BERTEMU.',
    desc: 'Pesan meja terlebih dahulu untuk diskusi tugas, rapat kecil, makan bersama keluarga, atau menikmati jadwal event dan musik akustik.',
    floatImg: 'uploads/galeri_1.jpg',
    title: 'Suasana Ruang Fimura',
    sub: 'Reservasi mudah dan Pre-Order cepat'
  }
};

const appState = {
  categories: [],
  menus: [],
  tables: [],
  events: [],
  vouchers: [],
  gallery: [],
  reviews: [],
  avgRating: 4.8,
  activeReservations: [],
  recentOrders: [],
  recentReservations: [],
  selectedCategoryId: 'all',
  selectedEventCategory: 'all',
  searchQuery: '',
  currentVideoKey: 'kopi',
  linkedReservationCode: '',
  appliedVoucher: null,
  cart: []
};

const rp = n => 'Rp ' + Number(n || 0).toLocaleString('id-ID');

function esc(str) {
  return String(str ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');
}

function formatDateID(dateStr) {
  if (!dateStr) return '-';
  const parts = String(dateStr).split('-');
  if (parts.length !== 3) return dateStr;
  const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
  return `${Number(parts[2])} ${months[Number(parts[1]) - 1] || parts[1]} ${parts[0]}`;
}

let toastTimer = null;
function showToast(msg) {
  const el = document.getElementById('toast');
  if (!el) return;
  el.textContent = msg;
  el.classList.add('show');
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => el.classList.remove('show'), 3400);
}

function badgeHtml(status) {
  const map = {
    'Kosong': 'b-green', 'Check-in': 'b-green', 'Siap': 'b-green', 'Lunas': 'b-green',
    'Disetujui': 'b-blue', 'Diproses': 'b-blue', 'Live Music': 'b-blue', 'DP Lunas': 'b-blue',
    'Menunggu': 'b-amber', 'Dipesan': 'b-amber', 'Diterima': 'b-amber', 'Menunggu Verifikasi': 'b-amber', 'Menunggu Verifikasi DP': 'b-amber', 'Workshop': 'b-amber',
    'Terisi': 'b-red', 'Batal': 'b-red', 'Batal (Tidak Hadir)': 'b-red', 'Ditolak': 'b-red', 'Belum Bayar': 'b-red', 'Belum DP': 'b-red',
    'Event Spesial': 'b-owner',
    'Selesai': 'b-muted'
  };
  return `<span class="badge ${map[status] || 'b-muted'}">${esc(status)}</span>`;
}

async function apiFetch(url, options = {}) {
  const res = await fetch(url, {
    headers: { 'Content-Type': 'application/json' },
    ...options
  });
  const data = await res.json();
  if (!res.ok || !data.ok) {
    throw new Error(data.message || 'Terjadi kesalahan saat menghubungi server.');
  }
  return data;
}

// ==========================================
// HERO 3D SLIDER & TILT
// ==========================================
const HERO_ORDER = ['kopi', 'makanan', 'spesial', 'cafe'];
let heroAutoTimer = null;

function restartVideoProgressBar() {
  const fill = document.getElementById('hero-video-progress');
  if (!fill) return;
  fill.classList.remove('running');
  void fill.offsetWidth;
  fill.classList.add('running');
}

function resetHeroAutoSlide() {
  clearInterval(heroAutoTimer);
  restartVideoProgressBar();
  heroAutoTimer = setInterval(() => {
    const idx = HERO_ORDER.indexOf(appState.currentVideoKey);
    setHeroVideo(HERO_ORDER[(idx + 1) % HERO_ORDER.length], false);
  }, 6000);
}

function setHeroVideo(key, resetTimer = true) {
  const cfg = HERO_SLIDES[key] || HERO_SLIDES.kopi;
  if (appState.currentVideoKey === key && !resetTimer) return;
  appState.currentVideoKey = key;

  const banner = document.getElementById('hero-3d-stage');
  const cube = document.getElementById('hero-video-cube');
  const vid = document.getElementById('hero-video');

  if (banner) banner.setAttribute('data-theme', key);
  if (cube) {
    cube.classList.add('swapping');
    setTimeout(() => cube.classList.remove('swapping'), 260);
  }

  if (vid) {
    vid.style.opacity = '0.3';
    setTimeout(() => {
      vid.querySelector('source').setAttribute('src', cfg.src);
      vid.load();
      vid.play().catch(() => {});
      vid.style.opacity = '1';
    }, 150);
  }

  const kicker = document.getElementById('hero-kicker');
  const headline = document.getElementById('hero-headline');
  const desc = document.getElementById('hero-desc');
  const fImg = document.getElementById('hero-float-img');
  if (kicker) kicker.textContent = cfg.kicker;
  if (headline) headline.innerHTML = cfg.headline;
  if (desc) desc.textContent = cfg.desc;
  if (fImg) fImg.src = cfg.floatImg;

  document.getElementById('hero-video-title').textContent = cfg.title;
  document.getElementById('hero-video-sub').textContent = cfg.sub;

  document.querySelectorAll('#hero-video-switcher .hero-dot').forEach(btn => {
    btn.classList.toggle('active', btn.dataset.vkey === key);
  });

  if (resetTimer) resetHeroAutoSlide();
  else restartVideoProgressBar();
}

function initHeroInteractions() {
  document.querySelectorAll('#hero-video-switcher .hero-dot').forEach(btn => {
    btn.addEventListener('click', () => setHeroVideo(btn.dataset.vkey, true));
  });

  const prevBtn = document.getElementById('hero-prev');
  const nextBtn = document.getElementById('hero-next');
  if (prevBtn) {
    prevBtn.addEventListener('click', () => {
      const idx = HERO_ORDER.indexOf(appState.currentVideoKey);
      setHeroVideo(HERO_ORDER[(idx - 1 + HERO_ORDER.length) % HERO_ORDER.length], true);
    });
  }
  if (nextBtn) {
    nextBtn.addEventListener('click', () => {
      const idx = HERO_ORDER.indexOf(appState.currentVideoKey);
      setHeroVideo(HERO_ORDER[(idx + 1) % HERO_ORDER.length], true);
    });
  }

  // Swipe hero slider di HP
  const stage = document.getElementById('hero-3d-stage');
  const card = document.getElementById('hero-3d-card');
  const glare = document.getElementById('hero-glare');
  if (stage && card) {
    stage.addEventListener('mousemove', e => {
      const r = stage.getBoundingClientRect();
      const px = (e.clientX - r.left) / r.width;
      const py = (e.clientY - r.top) / r.height;
      const rx = (0.5 - py) * 9;
      const ry = (px - 0.5) * 11;
      card.style.transform = `rotateX(${rx.toFixed(2)}deg) rotateY(${ry.toFixed(2)}deg)`;
      if (glare) {
        glare.style.setProperty('--gx', (px * 100).toFixed(1) + '%');
        glare.style.setProperty('--gy', (py * 100).toFixed(1) + '%');
      }
    });
    stage.addEventListener('mouseleave', () => {
      card.style.transform = 'rotateX(0deg) rotateY(0deg)';
    });

    let touchStartX = 0;
    stage.addEventListener('touchstart', e => {
      if (e.touches && e.touches[0]) touchStartX = e.touches[0].clientX;
    }, { passive: true });
    stage.addEventListener('touchend', e => {
      if (!e.changedTouches || !e.changedTouches[0]) return;
      const dx = e.changedTouches[0].clientX - touchStartX;
      if (Math.abs(dx) > 45) {
        const idx = HERO_ORDER.indexOf(appState.currentVideoKey);
        setHeroVideo(HERO_ORDER[(idx + (dx < 0 ? 1 : -1) + HERO_ORDER.length) % HERO_ORDER.length], true);
      }
    }, { passive: true });
  }

  // 3 Kartu Sorotan Kategori di bawah Hero
  document.querySelectorAll('[data-jump-cat]').forEach(btn => {
    btn.addEventListener('click', () => {
      const targetName = btn.dataset.jumpCat.toLowerCase();
      const found = appState.categories.find(c => c.name.toLowerCase() === targetName);
      appState.selectedCategoryId = found ? String(found.id) : 'all';
      renderCategories();
      renderMenus();
      document.getElementById('sec-menu').scrollIntoView({ behavior: 'smooth' });
    });
  });

  attach3DTilt(document.querySelectorAll('.highlight-card'), 7);
  resetHeroAutoSlide();
}

function attach3DTilt(elements, maxDeg = 8) {
  elements.forEach(el => {
    el.classList.add('tilt-card-3d');
    el.addEventListener('mousemove', e => {
      const r = el.getBoundingClientRect();
      const px = (e.clientX - r.left) / r.width - 0.5;
      const py = (e.clientY - r.top) / r.height - 0.5;
      el.style.transform = `perspective(900px) rotateX(${(-py * maxDeg).toFixed(2)}deg) rotateY(${(px * maxDeg).toFixed(2)}deg) translateY(-4px)`;
    });
    el.addEventListener('mouseleave', () => {
      el.style.transform = '';
    });
  });
}

// ==========================================
// EFEK JATUH HALUS (BIJI KOPI, MATCHA, PASTRY & REMPAH)
// ==========================================
function initFallingCafeElements() {
  const canvas = document.getElementById('cafe-rain-canvas');
  if (!canvas || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  const ctx = canvas.getContext('2d');
  let W = 0, H = 0;

  function resize() {
    W = canvas.width = window.innerWidth;
    H = canvas.height = window.innerHeight;
  }
  resize();
  window.addEventListener('resize', resize);

  const particles = [];
  const kinds = ['bean', 'leaf', 'pastry', 'spice'];

  function makeItem(startTop = false, burst = false) {
    const kind = kinds[Math.floor(Math.random() * kinds.length)];
    return {
      kind,
      x: burst ? (W * 0.15 + Math.random() * W * 0.7) : Math.random() * W,
      y: startTop ? (-20 - Math.random() * 140) : Math.random() * H,
      vx: burst ? ((Math.random() - 0.5) * 6.2) : ((Math.random() - 0.5) * 0.6),
      vy: burst ? (1.4 + Math.random() * 3.6) : (0.55 + Math.random() * 1.05),
      size: kind === 'pastry' ? (8 + Math.random() * 4.5) : (6.5 + Math.random() * 4.5),
      rot: Math.random() * Math.PI * 2,
      vrot: (Math.random() - 0.5) * 0.05,
      alpha: 0.34 + Math.random() * 0.38,
      temp: burst
    };
  }

  for (let i = 0; i < 16; i++) {
    particles.push(makeItem(true, false));
  }

  function triggerBurst() {
    for (let i = 0; i < 24; i++) {
      particles.push(makeItem(true, true));
    }
    particles.forEach(p => {
      p.vx += (Math.random() - 0.5) * 3.8;
      p.vy += 0.5 + Math.random() * 1.2;
      p.vrot += (Math.random() - 0.5) * 0.12;
    });
  }

  const burstBtn = document.getElementById('btn-rain-burst');
  if (burstBtn) {
    burstBtn.addEventListener('click', () => {
      triggerBurst();
      showToast('Aneka sajian Fimura Cafe siap menemani hari Anda.');
    });
  }

  let lastMx = 0, lastMy = 0;
  window.addEventListener('mousemove', e => {
    const dx = e.clientX - lastMx;
    const dy = e.clientY - lastMy;
    lastMx = e.clientX;
    lastMy = e.clientY;
    if (Math.hypot(dx, dy) < 4) return;
    particles.forEach(p => {
      const dist = Math.hypot(p.x - e.clientX, p.y - e.clientY);
      if (dist < 125) {
        const force = (125 - dist) / 125;
        p.vx += dx * 0.035 * force;
        p.vy += dy * 0.025 * force;
      }
    });
  });

  let lastShake = 0;
  window.addEventListener('devicemotion', e => {
    const acc = e.accelerationIncludingGravity;
    if (!acc) return;
    const mag = Math.abs(acc.x || 0) + Math.abs(acc.y || 0) + Math.abs(acc.z || 0);
    if (mag > 26 && Date.now() - lastShake > 1500) {
      lastShake = Date.now();
      triggerBurst();
    }
  });

  function drawItem(p) {
    ctx.save();
    ctx.translate(p.x, p.y);
    ctx.rotate(p.rot);
    ctx.globalAlpha = p.alpha;

    if (p.kind === 'bean') {
      ctx.fillStyle = '#4B2A18';
      ctx.beginPath();
      ctx.ellipse(0, 0, p.size, p.size * 0.68, 0, 0, Math.PI * 2);
      ctx.fill();
      ctx.strokeStyle = '#241209';
      ctx.lineWidth = 1.2;
      ctx.beginPath();
      ctx.moveTo(-p.size * 0.7, 0);
      ctx.bezierCurveTo(-p.size * 0.2, -p.size * 0.26, p.size * 0.2, p.size * 0.26, p.size * 0.7, 0);
      ctx.stroke();
    } else if (p.kind === 'leaf') {
      ctx.fillStyle = '#5F8453';
      ctx.beginPath();
      ctx.ellipse(0, 0, p.size, p.size * 0.46, 0, 0, Math.PI * 2);
      ctx.fill();
      ctx.strokeStyle = '#3B5832';
      ctx.lineWidth = 1;
      ctx.beginPath();
      ctx.moveTo(-p.size * 0.75, 0);
      ctx.lineTo(p.size * 0.75, 0);
      ctx.stroke();
    } else if (p.kind === 'pastry') {
      ctx.fillStyle = '#C98A46';
      ctx.beginPath();
      ctx.arc(0, 2, p.size * 0.82, Math.PI * 1.1, Math.PI * 1.9);
      ctx.quadraticCurveTo(0, -p.size * 0.1, -p.size * 0.78, -p.size * 0.2);
      ctx.closePath();
      ctx.fill();
      ctx.strokeStyle = '#8F5A22';
      ctx.lineWidth = 1;
      ctx.stroke();
    } else {
      ctx.fillStyle = '#B45B35';
      ctx.beginPath();
      for (let k = 0; k < 4; k++) {
        const a = (k * Math.PI) / 2;
        const x1 = Math.cos(a) * p.size;
        const y1 = Math.sin(a) * p.size;
        const x2 = Math.cos(a + Math.PI / 4) * (p.size * 0.35);
        const y2 = Math.sin(a + Math.PI / 4) * (p.size * 0.35);
        if (k === 0) ctx.moveTo(x1, y1); else ctx.lineTo(x1, y1);
        ctx.lineTo(x2, y2);
      }
      ctx.closePath();
      ctx.fill();
    }
    ctx.restore();
  }

  function tick() {
    ctx.clearRect(0, 0, W, H);
    for (let i = particles.length - 1; i >= 0; i--) {
      const p = particles[i];
      p.x += p.vx;
      p.y += p.vy;
      p.vx *= 0.985;
      p.vy = Math.min(p.vy + 0.014, p.temp ? 5.0 : 1.6);
      p.rot += p.vrot;
      drawItem(p);

      if (p.y > H + 30 || p.x < -40 || p.x > W + 40) {
        if (p.temp) particles.splice(i, 1);
        else Object.assign(p, makeItem(true, false));
      }
    }
    requestAnimationFrame(tick);
  }
  tick();
}

// ==========================================
// 3D SCROLL REVEAL & STORYTELLING
// ==========================================
let currentStoryChapter = 0;

function setStoryChapter(idx) {
  const total = 3;
  currentStoryChapter = ((idx % total) + total) % total;

  document.querySelectorAll('#story-chapter-tabs .cat-pill').forEach(b => {
    b.classList.toggle('active', Number(b.dataset.schapter) === currentStoryChapter);
  });
  document.querySelectorAll('.story-chapter-item').forEach(item => {
    item.classList.toggle('active', Number(item.dataset.schapter) === currentStoryChapter);
  });

  document.querySelectorAll('#story-3d-stack .story-3d-card').forEach(card => {
    const cIdx = Number(card.dataset.sidx);
    card.classList.remove('active', 'next', 'back');
    if (cIdx === currentStoryChapter) card.classList.add('active');
    else if (cIdx === (currentStoryChapter + 1) % total) card.classList.add('next');
    else card.classList.add('back');
  });
}

function init3DExperience() {
  const revealEls = document.querySelectorAll('.reveal-3d');
  if ('IntersectionObserver' in window) {
    const io = new IntersectionObserver(entries => {
      entries.forEach(en => {
        if (en.isIntersecting) {
          en.target.classList.add('in-view');
          io.unobserve(en.target);
        }
      });
    }, { threshold: 0.08 });
    revealEls.forEach(el => io.observe(el));
  } else {
    revealEls.forEach(el => el.classList.add('in-view'));
  }

  document.querySelectorAll('#story-chapter-tabs .cat-pill, .story-chapter-item').forEach(el => {
    el.addEventListener('click', () => setStoryChapter(Number(el.dataset.schapter)));
  });
  document.querySelectorAll('#story-3d-stack .story-3d-card').forEach(card => {
    card.addEventListener('click', () => {
      const idx = Number(card.dataset.sidx);
      setStoryChapter(idx === currentStoryChapter ? idx + 1 : idx);
    });
  });

  const storyStage = document.getElementById('story-3d-stage');
  const storyStack = document.getElementById('story-3d-stack');
  if (storyStage && storyStack) {
    storyStage.addEventListener('mousemove', e => {
      const r = storyStage.getBoundingClientRect();
      const px = (e.clientX - r.left) / r.width - 0.5;
      const py = (e.clientY - r.top) / r.height - 0.5;
      storyStack.style.transform = `rotateY(${(px * 18).toFixed(2)}deg) rotateX(${(-py * 12).toFixed(2)}deg)`;
    });
    storyStage.addEventListener('mouseleave', () => {
      storyStack.style.transform = 'rotateY(0deg) rotateX(0deg)';
    });
  }

  let lastAutoChapter = -1;
  window.addEventListener('scroll', () => {
    const secCerita = document.getElementById('sec-cerita');
    if (secCerita) {
      const rect = secCerita.getBoundingClientRect();
      const vh = window.innerHeight || 800;
      if (rect.top < vh * 0.72 && rect.bottom > vh * 0.25) {
        const progress = Math.max(0, Math.min(0.99, (vh * 0.65 - rect.top) / (rect.height * 0.75)));
        const targetCh = Math.min(2, Math.floor(progress * 3));
        if (targetCh !== lastAutoChapter) {
          lastAutoChapter = targetCh;
          setStoryChapter(targetCh);
        }
      }
    }
  }, { passive: true });
}

// ==========================================
// LOAD DATA FROM MYSQL
// ==========================================
async function loadInitialData() {
  try {
    const data = await apiFetch('api/public.php?action=init');
    appState.categories = data.categories || [];
    appState.menus = data.menus || [];
    appState.tables = data.tables || [];
    appState.events = data.events || [];
    appState.vouchers = data.vouchers || [];
    appState.gallery = data.gallery || [];
    appState.reviews = data.reviews || [];
    appState.avgRating = Number(data.avg_rating || 4.8);
    appState.activeReservations = data.active_reservations || [];
    appState.recentOrders = data.recent_orders || [];
    appState.recentReservations = data.recent_reservations || [];

    renderCategories();
    renderMenus();
    renderEvents();
    renderVouchers();
    renderTables();
    renderReviews();
    renderGallery();
    renderQuickChips();
    renderCartSummary();
  } catch (err) {
    document.getElementById('menu-grid').innerHTML =
      `<div class="panel" style="grid-column:1/-1;"><strong style="color:var(--red-ink);">Gagal memuat data:</strong> ${esc(err.message)}</div>`;
  }
}

function renderCategories() {
  const bar = document.getElementById('category-bar');
  bar.innerHTML =
    `<button class="cat-pill ${appState.selectedCategoryId === 'all' ? 'active' : ''}" data-cat="all">Semua</button>` +
    appState.categories.map(c =>
      `<button class="cat-pill ${String(appState.selectedCategoryId) === String(c.id) ? 'active' : ''}" data-cat="${c.id}" data-vkey="${esc(c.video_key)}">${esc(c.name)}</button>`
    ).join('');

  bar.querySelectorAll('.cat-pill').forEach(btn => {
    btn.addEventListener('click', () => {
      appState.selectedCategoryId = btn.dataset.cat;
      if (btn.dataset.vkey && HERO_SLIDES[btn.dataset.vkey]) {
        setHeroVideo(btn.dataset.vkey);
      }
      renderCategories();
      renderMenus();
    });
  });
}

function renderMenus() {
  const grid = document.getElementById('menu-grid');
  const q = appState.searchQuery.trim().toLowerCase();

  const filtered = appState.menus.filter(m => {
    const matchCat = appState.selectedCategoryId === 'all' || String(m.category_id) === String(appState.selectedCategoryId);
    const matchQ = !q || m.name.toLowerCase().includes(q) || (m.description || '').toLowerCase().includes(q);
    return matchCat && matchQ;
  });

  if (!filtered.length) {
    grid.innerHTML = `<p style="font-size:13px; color:var(--ink-muted);">Menu yang dicari tidak ditemukan.</p>`;
    return;
  }

  grid.innerHTML = filtered.map(m => {
    const avail = Number(m.is_available) === 1;
    const inCart = appState.cart.find(c => c.menu_id === Number(m.id));
    return `
      <article class="menu-card ${!avail ? 'soldout' : ''}">
        <div>
          ${m.image ? `<div class="menu-photo-wrap"><img src="uploads/${esc(m.image)}" alt="${esc(m.name)}" loading="lazy" /></div>` : ''}
          <div class="menu-cat-row">
            <span class="menu-cat">${esc(m.category_name)}</span>
            ${!avail ? `<span class="badge b-red">Habis</span>` : ''}
          </div>
          <h3 class="menu-title serif">${esc(m.name)}</h3>
          <p class="menu-desc">${esc(m.description || '')}</p>
        </div>
        <div class="menu-foot">
          <span class="price">${rp(m.price)}</span>
          ${!avail ? `<span style="font-size:12px; color:var(--ink-muted);">Tidak tersedia</span>` :
            inCart ? `
              <div class="qty-box">
                <button class="qty-btn" data-dec="${m.id}">-</button>
                <strong style="min-width:16px; text-align:center; font-size:13px;">${inCart.qty}</strong>
                <button class="qty-btn" data-inc="${m.id}">+</button>
              </div>
            ` : `<button class="btn btn-solid btn-sm" data-inc="${m.id}">+ Tambah</button>`
          }
        </div>
      </article>
    `;
  }).join('');

  grid.querySelectorAll('[data-inc]').forEach(b => b.addEventListener('click', () => updateCart(Number(b.dataset.inc), 1)));
  grid.querySelectorAll('[data-dec]').forEach(b => b.addEventListener('click', () => updateCart(Number(b.dataset.dec), -1)));
  attach3DTilt(grid.querySelectorAll('.menu-card'), 7);
}

function renderEvents() {
  const grid = document.getElementById('event-grid');
  if (!grid) return;

  const list = appState.events.filter(ev =>
    appState.selectedEventCategory === 'all' || ev.category === appState.selectedEventCategory
  );

  if (!list.length) {
    grid.innerHTML = `<p style="font-size:13px; color:var(--ink-muted);">Belum ada jadwal event untuk kategori ini.</p>`;
    return;
  }

  grid.innerHTML = list.map(ev => {
    const startT = String(ev.start_time || '').slice(0, 5);
    const endT = ev.end_time ? ' - ' + String(ev.end_time).slice(0, 5) : '';
    return `
      <article class="event-card">
        ${ev.image ? `<img src="uploads/${esc(ev.image)}" alt="${esc(ev.title)}" class="event-photo" loading="lazy" />` : ''}
        <div class="event-body">
          <div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
            ${badgeHtml(ev.category)}
            <span style="font-size:12px; font-weight:700; color:var(--accent);">${esc(formatDateID(ev.event_date))}</span>
          </div>
          <h3 class="serif" style="font-size:19px; line-height:1.25;">${esc(ev.title)}</h3>
          <div style="font-size:12px; color:var(--ink-muted);">
            <strong>${esc(startT)}${esc(endT)} WITA</strong> &bull; ${esc(ev.location || 'Fimura Cafe')}
            ${ev.performer ? `<br/>Bersama: <strong>${esc(ev.performer)}</strong>` : ''}
          </div>
          <p style="font-size:13px; color:var(--ink-muted); margin-top:2px;">${esc(ev.description || '')}</p>
          <div style="margin-top:auto; padding-top:8px;">
            <button type="button" class="btn btn-sm" data-book-event="${esc(ev.title)}" data-book-date="${esc(ev.event_date)}" data-book-time="${esc(startT)}">
              Reservasi Meja untuk Event Ini
            </button>
          </div>
        </div>
      </article>
    `;
  }).join('');

  grid.querySelectorAll('[data-book-event]').forEach(btn => {
    btn.addEventListener('click', () => {
      const dateInp = document.getElementById('res-date-input');
      const timeInp = document.getElementById('res-time-input');
      const noteInp = document.getElementById('res-note-input');
      if (dateInp && btn.dataset.bookDate) dateInp.value = btn.dataset.bookDate;
      if (timeInp && btn.dataset.bookTime) timeInp.value = btn.dataset.bookTime;
      if (noteInp) noteInp.value = 'Menghadiri ' + btn.dataset.bookEvent;
      showToast('Tanggal dan catatan reservasi diisi otomatis untuk event tersebut.');
      document.getElementById('sec-reservasi').scrollIntoView({ behavior: 'smooth' });
    });
  });
  attach3DTilt(grid.querySelectorAll('.event-card'), 7);
}

function renderVouchers() {
  const grid = document.getElementById('voucher-grid');
  const topPills = document.getElementById('home-promo-pills');
  const topStrip = document.getElementById('home-promo-strip');

  if (topPills) {
    if (!appState.vouchers.length && topStrip) {
      topStrip.style.display = 'none';
    } else {
      if (topStrip) topStrip.style.display = 'flex';
      topPills.innerHTML = appState.vouchers.map(v => {
        const lbl = v.discount_type === 'percent' ? `${v.discount_value}%` : rp(v.discount_value);
        return `<button type="button" class="home-promo-code-btn" data-use-voucher="${esc(v.code)}">${esc(v.code)} (${esc(lbl)})</button>`;
      }).join('');
    }
  }

  if (!grid) return;
  if (!appState.vouchers.length) {
    grid.innerHTML = `<p style="font-size:13px; color:var(--ink-muted);">Belum ada voucher promo aktif saat ini.</p>`;
    return;
  }

  grid.innerHTML = appState.vouchers.map(v => {
    const discLabel = v.discount_type === 'percent' ? `Diskon ${v.discount_value}%` : `Potongan ${rp(v.discount_value)}`;
    return `
      <div class="voucher-card">
        <div>
          <div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
            <span class="badge b-amber">${esc(discLabel)}</span>
            <span class="voucher-code-pill">${esc(v.code)}</span>
          </div>
          <h4 class="serif" style="font-size:18px; margin-top:8px;">${esc(v.title)}</h4>
          <p style="font-size:12.5px; color:var(--ink-muted); margin-top:4px;">${esc(v.description || '')}</p>
        </div>
        <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; padding-top:8px; border-top:1px solid var(--line); font-size:12px; color:var(--ink-muted);">
          <span>Min. ${rp(v.min_order)}${v.valid_until ? ' &bull; s.d. ' + esc(formatDateID(v.valid_until)) : ''}</span>
          <button type="button" class="btn btn-solid btn-sm" data-use-voucher="${esc(v.code)}">Pakai Kode</button>
        </div>
      </div>
    `;
  }).join('');

  document.querySelectorAll('[data-use-voucher]').forEach(btn => {
    btn.addEventListener('click', () => {
      const code = btn.dataset.useVoucher;
      const inp = document.getElementById('checkout-voucher-input');
      if (inp) inp.value = code;
      applyVoucherCode(code, true);
      if (appState.cart.length > 0) {
        openCartDrawer();
      } else {
        showToast(`Kode ${code} disimpan. Pilih menu terlebih dahulu untuk memakainya.`);
        document.getElementById('sec-menu').scrollIntoView({ behavior: 'smooth' });
      }
    });
  });
}

function renderTables() {
  const freeCount = appState.tables.filter(t => t.status === 'Kosong').length;
  document.getElementById('hero-free-tables').textContent = `${freeCount} Meja Kosong`;
  document.getElementById('res-avail-badge').textContent = `${freeCount} Kosong`;

  const grid = document.getElementById('customer-table-grid');
  grid.innerHTML = appState.tables.map(t => `
    <div class="table-tile">
      <div style="display:flex; justify-content:space-between; align-items:center; gap:6px;">
        <strong style="font-size:13px;">${esc(t.table_name)} (${esc(t.table_code)})</strong>
        ${badgeHtml(t.status)}
      </div>
      <span style="font-size:12px; color:var(--ink-muted);">${esc(t.area)} &bull; ${t.capacity} orang</span>
      ${t.status === 'Kosong' ? `<button type="button" class="btn btn-sm" style="margin-top:6px; width:fit-content;" data-pick-table="${esc(t.table_name + ' (' + t.area + ')')}">Pilih Meja Ini</button>` : ''}
    </div>
  `).join('');

  grid.querySelectorAll('[data-pick-table]').forEach(btn => {
    btn.addEventListener('click', () => {
      const noteInp = document.getElementById('res-note-input');
      if (noteInp) noteInp.value = 'Pilihan meja: ' + btn.dataset.pickTable;
      showToast(`${btn.dataset.pickTable} dipilih. Lanjutkan pengisian reservasi & DP 50%.`);
      document.getElementById('sec-reservasi').scrollIntoView({ behavior: 'smooth' });
    });
  });
}

function renderReviews() {
  const grid = document.getElementById('reviews-grid');
  const scoreEl = document.getElementById('avg-rating-score');
  const countEl = document.getElementById('avg-rating-count');
  const heroMini = document.getElementById('hero-rating-mini');

  const avgText = Number(appState.avgRating || 4.8).toFixed(1);
  if (scoreEl) scoreEl.textContent = avgText;
  if (countEl) countEl.textContent = `${appState.reviews.length} ulasan pengunjung`;
  if (heroMini) heroMini.textContent = `${avgText} / 5.0 ★`;

  if (!grid) return;
  if (!appState.reviews.length) {
    grid.innerHTML = `<p style="font-size:13px; color:var(--ink-muted);">Belum ada ulasan pengunjung.</p>`;
    return;
  }

  grid.innerHTML = appState.reviews.map(rv => {
    const stars = '★'.repeat(Math.max(1, Math.min(5, Number(rv.rating || 5)))) + '☆'.repeat(5 - Math.max(1, Math.min(5, Number(rv.rating || 5))));
    const initial = esc((rv.reviewer_name || 'P').trim().charAt(0).toUpperCase());
    const dt = formatDateID(String(rv.created_at || '').slice(0, 10));
    return `
      <article class="review-card">
        <div class="review-head">
          ${rv.avatar
            ? `<img src="uploads/${esc(rv.avatar)}" alt="${esc(rv.reviewer_name)}" class="review-avatar" loading="lazy" />`
            : `<div class="review-avatar-fallback">${initial}</div>`
          }
          <div>
            <strong style="font-size:14.5px; display:block;">${esc(rv.reviewer_name)}</strong>
            <div class="stars-gold" title="${rv.rating} dari 5 bintang">${stars} <span style="font-size:11.5px; color:var(--ink-muted); letter-spacing:0;">(${rv.rating}.0)</span></div>
            <span style="font-size:11px; color:var(--ink-muted);">${esc(dt)}</span>
          </div>
        </div>
        <p class="review-comment">"${esc(rv.comment)}"</p>
      </article>
    `;
  }).join('');

  attach3DTilt(grid.querySelectorAll('.review-card'), 5);
}

// ==========================================
// GALERI FOTO 3D COVERFLOW TUNGGAL
// ==========================================
let gallery3DIndex = 0;

function openLightbox(imgSrc, title, caption) {
  document.getElementById('lightbox-img').src = imgSrc;
  document.getElementById('lightbox-title').textContent = title;
  document.getElementById('lightbox-caption').textContent = caption;
  document.getElementById('gallery-lightbox').classList.add('open');
}

function updateGallery3DPositions() {
  const items = document.querySelectorAll('#gallery-3d-stage .gal-3d-item');
  const total = items.length;
  if (!total) return;

  gallery3DIndex = ((gallery3DIndex % total) + total) % total;

  items.forEach((el, i) => {
    let diff = i - gallery3DIndex;
    if (diff > total / 2) diff -= total;
    if (diff < -total / 2) diff += total;

    const abs = Math.abs(diff);
    el.classList.toggle('is-center', diff === 0);

    if (diff === 0) {
      el.style.transform = 'translate3d(0px, 0px, 90px) rotateY(0deg) scale(1)';
      el.style.opacity = '1';
      el.style.filter = 'brightness(1)';
      el.style.zIndex = '10';
      el.style.pointerEvents = 'auto';
    } else if (abs === 1) {
      const stepX = window.innerWidth < 600 ? 128 : 230;
      el.style.transform = `translate3d(${diff * stepX}px, 8px, -70px) rotateY(${diff * -34}deg) scale(0.84)`;
      el.style.opacity = '0.82';
      el.style.filter = 'brightness(0.82)';
      el.style.zIndex = '6';
      el.style.pointerEvents = 'auto';
    } else if (abs === 2) {
      const stepX2 = window.innerWidth < 600 ? 105 : 195;
      el.style.transform = `translate3d(${diff * stepX2}px, 16px, -170px) rotateY(${diff * -26}deg) scale(0.68)`;
      el.style.opacity = '0.42';
      el.style.filter = 'brightness(0.68)';
      el.style.zIndex = '3';
      el.style.pointerEvents = 'auto';
    } else {
      el.style.transform = 'translate3d(0px, 24px, -260px) scale(0.55)';
      el.style.opacity = '0';
      el.style.zIndex = '1';
      el.style.pointerEvents = 'none';
    }
  });

  document.querySelectorAll('#gallery-3d-dots .gal-dot').forEach((d, idx) => {
    d.classList.toggle('active', idx === gallery3DIndex);
  });

  const cur = appState.gallery[gallery3DIndex];
  if (cur) {
    document.getElementById('gal-3d-title').textContent = cur.title;
    document.getElementById('gal-3d-caption').textContent = cur.caption || '';
  }
}

function renderGallery() {
  const stage3d = document.getElementById('gallery-3d-stage');
  const dotsBox = document.getElementById('gallery-3d-dots');
  if (!stage3d) return;

  if (!appState.gallery.length) {
    stage3d.innerHTML = `<p style="font-size:13px; color:var(--ink-muted);">Belum ada foto galeri.</p>`;
    return;
  }

  stage3d.innerHTML = appState.gallery.map((g, idx) => `
    <div class="gal-3d-item" data-gidx="${idx}">
      <img src="uploads/${esc(g.image)}" alt="${esc(g.title)}" loading="lazy" />
      <span class="gal-3d-zoom-hint">Klik untuk perbesar</span>
    </div>
  `).join('');

  if (dotsBox) {
    dotsBox.innerHTML = appState.gallery.map((_, idx) =>
      `<button type="button" class="gal-dot ${idx === 0 ? 'active' : ''}" data-gdot="${idx}" aria-label="Foto ${idx + 1}"></button>`
    ).join('');
    dotsBox.querySelectorAll('.gal-dot').forEach(dot => {
      dot.addEventListener('click', () => {
        gallery3DIndex = Number(dot.dataset.gdot);
        updateGallery3DPositions();
      });
    });
  }

  stage3d.querySelectorAll('.gal-3d-item').forEach(el => {
    el.addEventListener('click', () => {
      const idx = Number(el.dataset.gidx);
      if (idx === gallery3DIndex) {
        const g = appState.gallery[idx];
        openLightbox('uploads/' + g.image, g.title, g.caption || '');
      } else {
        gallery3DIndex = idx;
        updateGallery3DPositions();
      }
    });
  });
  updateGallery3DPositions();
}

function renderQuickChips() {
  const rBox = document.getElementById('res-quick-chips');
  rBox.innerHTML = appState.recentReservations.map(r =>
    `<button type="button" class="video-chip" data-rchip="${esc(r.reservation_code)}">${esc(r.reservation_code)} (${esc(r.status)})</button>`
  ).join('');
  rBox.querySelectorAll('[data-rchip]').forEach(b => b.addEventListener('click', () => {
    document.getElementById('input-track-res').value = b.dataset.rchip;
    fetchTrackReservation(b.dataset.rchip);
  }));

  const oBox = document.getElementById('order-quick-chips');
  oBox.innerHTML = appState.recentOrders.map(o =>
    `<button type="button" class="video-chip" data-ochip="${esc(o.order_code)}">${esc(o.order_code)} (${esc(o.status)})</button>`
  ).join('');
  oBox.querySelectorAll('[data-ochip]').forEach(b => b.addEventListener('click', () => {
    document.getElementById('input-track-order').value = b.dataset.ochip;
    fetchTrackOrder(b.dataset.ochip);
  }));
}

// ==========================================
// CART, DINE-IN TABLE SELECT & VOUCHER CHECKOUT
// ==========================================
function updateCart(menuId, delta) {
  const idx = appState.cart.findIndex(c => c.menu_id === menuId);
  if (idx === -1 && delta > 0) appState.cart.push({ menu_id: menuId, qty: 1 });
  else if (idx !== -1) {
    appState.cart[idx].qty += delta;
    if (appState.cart[idx].qty <= 0) appState.cart.splice(idx, 1);
  }
  const navBtn = document.getElementById('btn-open-cart');
  navBtn.classList.remove('bounce');
  void navBtn.offsetWidth;
  navBtn.classList.add('bounce');

  renderMenus();
  renderCartSummary();
  if (document.getElementById('cart-drawer').classList.contains('open')) {
    renderCartDrawer();
  }
}

function getCartTotals() {
  let count = 0;
  let subtotal = 0;
  appState.cart.forEach(c => {
    const m = appState.menus.find(x => Number(x.id) === c.menu_id);
    if (m) {
      count += c.qty;
      subtotal += Number(m.price) * c.qty;
    }
  });

  let discount = 0;
  let validVoucher = null;
  if (appState.appliedVoucher) {
    const v = appState.appliedVoucher;
    if (subtotal >= Number(v.min_order || 0)) {
      validVoucher = v;
      discount = v.discount_type === 'percent'
        ? Math.round(subtotal * (Number(v.discount_value) / 100))
        : Number(v.discount_value);
      discount = Math.min(subtotal, Math.max(0, discount));
    }
  }
  const total = Math.max(0, subtotal - discount);
  return { count, subtotal, discount, total, validVoucher };
}

function applyVoucherCode(rawCode, silent = false) {
  const code = String(rawCode || '').trim().toUpperCase();
  const fb = document.getElementById('voucher-feedback');
  if (!code) {
    appState.appliedVoucher = null;
    if (fb) fb.style.display = 'none';
    renderCartDrawer();
    return;
  }
  const found = appState.vouchers.find(v => String(v.code).toUpperCase() === code);
  if (!found) {
    appState.appliedVoucher = null;
    if (fb) {
      fb.style.display = 'block';
      fb.style.color = 'var(--red-ink)';
      fb.textContent = `Kode voucher "${code}" tidak ditemukan atau sudah tidak berlaku.`;
    }
    if (!silent) showToast(`Kode voucher ${code} tidak valid.`);
    renderCartDrawer();
    return;
  }
  appState.appliedVoucher = found;
  const { subtotal } = getCartTotals();
  if (fb) {
    fb.style.display = 'block';
    if (subtotal > 0 && subtotal < Number(found.min_order || 0)) {
      fb.style.color = 'var(--amber-ink)';
      fb.textContent = `Voucher ${found.code} aktif jika belanja minimal ${rp(found.min_order)}.`;
    } else {
      fb.style.color = 'var(--green-ink)';
      fb.textContent = `Voucher ${found.code} diterapkan (${found.title}).`;
    }
  }
  if (!silent) showToast(`Voucher ${found.code} diterapkan.`);
  renderCartDrawer();
}

function renderCartSummary() {
  const { count, total } = getCartTotals();
  document.getElementById('nav-cart-count').textContent = count;

  const fc = document.getElementById('float-cart');
  if (count > 0) {
    fc.classList.remove('hidden');
    document.getElementById('float-cart-text').textContent =
      `${count} item di keranjang${appState.linkedReservationCode ? ' (Pre-Order ' + appState.linkedReservationCode + ')' : ''}`;
    document.getElementById('float-cart-total').textContent = `${rp(total)} • Checkout →`;
  } else {
    fc.classList.add('hidden');
  }

  const pb = document.getElementById('preorder-bar');
  if (appState.linkedReservationCode) {
    pb.style.display = 'block';
    document.getElementById('preorder-code-text').textContent = appState.linkedReservationCode;
  } else {
    pb.style.display = 'none';
  }
}

function updateOrderTypeUI() {
  const type = document.getElementById('checkout-type').value;
  const tableField = document.getElementById('checkout-table-field');
  const tableSelect = document.getElementById('checkout-table-select');
  const resField = document.getElementById('checkout-res-field');

  if (type === 'Dine-in') {
    tableField.style.display = 'flex';
    tableSelect.required = true;
    resField.style.display = 'none';
  } else if (type === 'Pre-Order Reservasi') {
    tableField.style.display = 'none';
    tableSelect.required = false;
    resField.style.display = 'flex';
  } else {
    tableField.style.display = 'none';
    tableSelect.required = false;
    resField.style.display = 'none';
  }
}

function openCartDrawer() {
  renderCartDrawer();
  document.getElementById('cart-drawer').classList.add('open');
}

function renderCartDrawer() {
  const box = document.getElementById('cart-items-box');
  if (!appState.cart.length) {
    box.innerHTML = `<p style="font-size:13px; color:var(--ink-muted);">Keranjang masih kosong. Silakan pilih menu terlebih dahulu.</p>`;
  } else {
    box.innerHTML = appState.cart.map(c => {
      const m = appState.menus.find(x => Number(x.id) === c.menu_id);
      if (!m) return '';
      return `
        <div style="display:flex; justify-content:space-between; align-items:center; padding:9px 0; border-bottom:1px solid var(--line);">
          <div>
            <strong style="font-size:13.5px;">${esc(m.name)}</strong>
            <div style="font-size:12px; color:var(--ink-muted);">${rp(m.price)} &times; ${c.qty} = <strong>${rp(m.price * c.qty)}</strong></div>
          </div>
          <div class="qty-box">
            <button class="qty-btn" data-cdec="${m.id}">-</button>
            <strong style="min-width:16px; text-align:center; font-size:12px;">${c.qty}</strong>
            <button class="qty-btn" data-cinc="${m.id}">+</button>
          </div>
        </div>
      `;
    }).join('');
    box.querySelectorAll('[data-cinc]').forEach(b => b.addEventListener('click', () => updateCart(Number(b.dataset.cinc), 1)));
    box.querySelectorAll('[data-cdec]').forEach(b => b.addEventListener('click', () => updateCart(Number(b.dataset.cdec), -1)));
  }

  const { subtotal, discount, total, validVoucher } = getCartTotals();
  document.getElementById('checkout-subtotal').textContent = rp(subtotal);
  const discRow = document.getElementById('checkout-discount-row');
  if (discount > 0 && validVoucher) {
    discRow.style.display = 'flex';
    document.getElementById('checkout-discount-label').textContent = `Voucher (${validVoucher.code})`;
    document.getElementById('checkout-discount').textContent = '-' + rp(discount);
  } else {
    discRow.style.display = 'none';
  }
  document.getElementById('checkout-total').textContent = rp(total);

  const tSel = document.getElementById('checkout-table-select');
  const prevTable = tSel.value;
  tSel.innerHTML = `<option value="">Pilih Nomor Meja Anda</option>` +
    appState.tables.map(t =>
      `<option value="${t.id}" ${String(prevTable) === String(t.id) ? 'selected' : ''}>
        ${esc(t.table_code)} - ${esc(t.table_name)} (${esc(t.area)}, ${t.capacity} org) [${esc(t.status)}]
      </option>`
    ).join('');

  const rSel = document.getElementById('checkout-res-select');
  rSel.innerHTML = `<option value="">Pilih Kode Reservasi</option>` +
    appState.activeReservations.map(r =>
      `<option value="${esc(r.reservation_code)}" ${appState.linkedReservationCode === r.reservation_code ? 'selected' : ''}>
        ${esc(r.reservation_code)} - ${esc(r.customer_name)} (${esc(r.table_label)})
      </option>`
    ).join('');

  if (appState.linkedReservationCode) {
    document.getElementById('checkout-type').value = 'Pre-Order Reservasi';
  }
  updateOrderTypeUI();
}

function updatePaymentMethodUI() {
  const method = document.getElementById('checkout-payment-method').value;
  const infoBox = document.getElementById('payment-info-box');
  const proofField = document.getElementById('payment-proof-field');
  if (method === 'Transfer') {
    infoBox.style.display = 'block';
    proofField.style.display = 'flex';
    infoBox.innerHTML = `
      <strong>Instruksi Transfer Bank</strong><br/>
      Bank BCA: <strong>1234-5678-90</strong> a.n. <strong>Fimura Cafe</strong><br/>
      Bank BRI: <strong>0098-01-002345-50-1</strong> a.n. <strong>Fimura Cafe</strong><br/>
      <span style="color:var(--ink-muted);">Unggah bukti transfer di bawah agar kasir dapat memverifikasi pembayaran.</span>
    `;
  } else if (method === 'QRIS') {
    infoBox.style.display = 'block';
    proofField.style.display = 'flex';
    infoBox.innerHTML = `
      <div style="text-align:center;">
        <strong style="display:block; margin-bottom:8px;">QRIS Fimura Cafe</strong>
        <img src="assets/img/qris.png" alt="QRIS Fimura Cafe"
             style="width:190px; max-width:100%; height:auto; background:#FFF; padding:6px; border-radius:12px; border:1px solid var(--line); display:block; margin:0 auto 8px;" />
        <span style="color:var(--ink-muted);">Pindai QRIS dengan GoPay, OVO, Dana, ShopeePay, atau Mobile Banking lalu unggah bukti bayar di bawah.</span>
      </div>
    `;
  } else {
    infoBox.style.display = 'none';
    proofField.style.display = 'none';
  }
}

document.getElementById('checkout-type').addEventListener('change', updateOrderTypeUI);
document.getElementById('checkout-payment-method').addEventListener('change', updatePaymentMethodUI);
document.getElementById('btn-apply-voucher').addEventListener('click', () => {
  applyVoucherCode(document.getElementById('checkout-voucher-input').value, false);
});

document.getElementById('form-checkout').addEventListener('submit', async e => {
  e.preventDefault();
  if (!appState.cart.length) {
    showToast('Keranjang masih kosong!');
    return;
  }
  const fd = new FormData(e.target);
  fd.append('items', JSON.stringify(appState.cart));
  try {
    const rawRes = await fetch('api/public.php?action=create_order', {
      method: 'POST',
      body: fd
    });
    const res = await rawRes.json();
    if (!rawRes.ok || !res.ok) {
      throw new Error(res.message || 'Pesanan gagal disimpan.');
    }
    appState.cart = [];
    appState.linkedReservationCode = '';
    appState.appliedVoucher = null;
    e.target.reset();
    document.getElementById('voucher-feedback').style.display = 'none';
    updateOrderTypeUI();
    updatePaymentMethodUI();
    document.getElementById('cart-drawer').classList.remove('open');
    showToast(res.message);
    await loadInitialData();
    document.getElementById('input-track-order').value = res.order_code;
    await fetchTrackOrder(res.order_code);
    document.getElementById('sec-lacak').scrollIntoView({ behavior: 'smooth' });
  } catch (err) {
    showToast(err.message);
  }
});

// ==========================================
// RESERVATION FEE + DP 50% CALCULATOR & FORM
// ==========================================
function updateReservationFeeUI() {
  const guestInp = document.getElementById('res-guest-input');
  const methodSel = document.getElementById('res-dp-method');
  const totalEl = document.getElementById('res-fee-total');
  const dpEl = document.getElementById('res-fee-dp');
  const remEl = document.getElementById('res-fee-rem');
  const payBox = document.getElementById('res-dp-payment-box');
  if (!guestInp || !payBox) return;

  const guests = Math.max(1, Number(guestInp.value || 1));
  const total = Math.max(30000, guests * 15000);
  const dp = Math.floor(total / 2);
  const rem = total - dp;

  if (totalEl) totalEl.textContent = rp(total);
  if (dpEl) dpEl.textContent = rp(dp);
  if (remEl) remEl.textContent = rp(rem);

  const method = methodSel ? methodSel.value : 'QRIS';
  if (method === 'Transfer') {
    payBox.innerHTML = `
      <strong>Pembayaran DP 50% (${rp(dp)}) via Transfer Bank</strong><br/>
      Bank BCA: <strong>1234-5678-90</strong> a.n. <strong>Fimura Cafe</strong><br/>
      Bank BRI: <strong>0098-01-002345-50-1</strong> a.n. <strong>Fimura Cafe</strong><br/>
      <span style="color:var(--ink-muted);">Unggah bukti transfer DP di formulir sebelah kiri. Sisa <strong>${rp(rem)}</strong> dilunasi di kasir saat Anda tiba.</span>
    `;
  } else {
    payBox.innerHTML = `
      <div style="text-align:center;">
        <strong style="display:block; margin-bottom:6px;">Scan QRIS untuk DP 50% (${rp(dp)})</strong>
        <img src="assets/img/qris.png" alt="QRIS DP Reservasi Fimura Cafe"
             style="width:170px; max-width:100%; height:auto; background:#FFF; padding:6px; border-radius:10px; border:1px solid var(--line); display:block; margin:0 auto 6px;" />
        <span style="color:var(--ink-muted);">Pindai QRIS sebesar <strong>${rp(dp)}</strong> lalu unggah bukti bayar di formulir. Sisa <strong>${rp(rem)}</strong> dilunasi saat kedatangan.</span>
      </div>
    `;
  }
}

const resGuestInp = document.getElementById('res-guest-input');
const resDpMethod = document.getElementById('res-dp-method');
if (resGuestInp) resGuestInp.addEventListener('input', updateReservationFeeUI);
if (resDpMethod) resDpMethod.addEventListener('change', updateReservationFeeUI);

document.getElementById('form-reservation').addEventListener('submit', async e => {
  e.preventDefault();
  const fd = new FormData(e.target);
  try {
    const rawRes = await fetch('api/public.php?action=create_reservation', {
      method: 'POST',
      body: fd
    });
    const res = await rawRes.json();
    if (!rawRes.ok || !res.ok) {
      throw new Error(res.message || 'Reservasi gagal dikirim.');
    }
    e.target.reset();
    setDefaultReservationDate();
    updateReservationFeeUI();
    showToast(res.message);
    await loadInitialData();
    document.getElementById('input-track-res').value = res.reservation_code;
    await fetchTrackReservation(res.reservation_code);
    document.getElementById('sec-lacak').scrollIntoView({ behavior: 'smooth' });
  } catch (err) {
    showToast(err.message);
  }
});

// ==========================================
// REVIEW STAR PICKER & FORM SUBMIT
// ==========================================
function initReviewForm() {
  const picker = document.getElementById('review-star-picker');
  const ratingInp = document.getElementById('review-rating-input');
  const label = document.getElementById('star-picker-label');
  const form = document.getElementById('form-review');

  if (picker && ratingInp) {
    picker.querySelectorAll('.star-btn').forEach(btn => {
      btn.addEventListener('click', () => {
        const val = Number(btn.dataset.star || 5);
        ratingInp.value = String(val);
        if (label) label.textContent = `${val} / 5`;
        picker.querySelectorAll('.star-btn').forEach(b => {
          b.classList.toggle('active', Number(b.dataset.star) <= val);
        });
      });
    });
  }

  if (form) {
    form.addEventListener('submit', async e => {
      e.preventDefault();
      const fd = new FormData(form);
      try {
        const raw = await fetch('api/public.php?action=create_review', {
          method: 'POST',
          body: fd
        });
        const res = await raw.json();
        if (!raw.ok || !res.ok) throw new Error(res.message || 'Gagal mengirim ulasan.');
        form.reset();
        if (ratingInp) ratingInp.value = '5';
        if (label) label.textContent = '5 / 5';
        if (picker) picker.querySelectorAll('.star-btn').forEach(b => b.classList.add('active'));
        showToast(res.message);
        await loadInitialData();
      } catch (err) {
        showToast(err.message);
      }
    });
  }
}

// ==========================================
// ACTIVE NAVBAR LINK HIGHLIGHT (BERANDA -> LACAK)
// ==========================================
function initNavbarActiveSpy() {
  const links = document.querySelectorAll('#main-nav-links .nav-link');
  if (!links.length) return;
  links.forEach(a => {
    a.addEventListener('click', () => {
      links.forEach(l => l.classList.remove('active'));
      a.classList.add('active');
    });
  });

  const targets = Array.from(links).map(a => ({
    link: a,
    el: document.querySelector(a.getAttribute('href'))
  })).filter(t => t.el);

  window.addEventListener('scroll', () => {
    const y = window.scrollY + 140;
    let current = targets[0];
    for (const t of targets) {
      if (t.el.offsetTop <= y) current = t;
    }
    if (current) {
      links.forEach(l => l.classList.toggle('active', l === current.link));
    }
  }, { passive: true });
}

async function fetchTrackReservation(code) {
  const box = document.getElementById('track-res-result');
  if (!code) return;
  try {
    const data = await apiFetch('api/public.php?action=track_reservation&code=' + encodeURIComponent(code));
    const r = data.reservation;
    const steps = ['Menunggu', 'Disetujui', 'Check-in', 'Selesai'];
    const idx = steps.indexOf(r.status);
    const isCancelled = r.status.startsWith('Batal') || r.status === 'Ditolak';
    const tableLabel = r.table_name ? `${r.table_name} (${r.area})` : 'Menunggu persetujuan';
    const timeShort = String(r.reservation_time || '').slice(0, 5);

    box.innerHTML = `
      <div style="background:var(--surface-alt); border:1px solid var(--line); border-radius:12px; padding:15px;">
        <div style="display:flex; flex-wrap:wrap; justify-content:space-between; gap:8px;">
          <div>
            <strong style="font-size:17px;">${esc(r.reservation_code)}</strong>
            <button type="button" class="video-chip" style="padding:3px 8px; margin-left:4px;" onclick="navigator.clipboard && navigator.clipboard.writeText('${esc(r.reservation_code)}').then(()=>showToast('Kode ${esc(r.reservation_code)} disalin!'))">Salin</button>
            &nbsp; ${badgeHtml(r.status)}
            <div style="font-size:12.5px; color:var(--ink-muted); margin-top:4px;">
              ${esc(r.customer_name)} &bull; ${esc(formatDateID(r.reservation_date))}, ${esc(timeShort)} WITA &bull; ${r.guest_count} orang
            </div>
          </div>
          <div style="text-align:right;">
            <div style="font-size:11px; color:var(--ink-muted);">NOMOR MEJA</div>
            <strong style="color:var(--accent); font-size:13.5px;">${esc(tableLabel)}</strong>
          </div>
        </div>

        <div style="margin-top:10px; padding:10px 12px; border-radius:10px; background:var(--surface); border:1px solid var(--line); font-size:12.5px; display:flex; flex-wrap:wrap; justify-content:space-between; gap:8px;">
          <span>Biaya Meja: <strong>${rp(r.reservation_fee)}</strong> &bull; DP 50%: <strong>${rp(r.dp_amount)}</strong> &bull; Sisa saat datang: <strong>${r.payment_status === 'Lunas' ? 'Rp 0' : rp(r.remaining_amount)}</strong></span>
          ${badgeHtml(r.payment_status || 'Belum DP')}
        </div>

        ${!isCancelled ? `
          <div class="stepper">
            ${steps.map((s, i) => `<div class="step ${i === idx ? 'active' : i < idx ? 'done' : ''}">${i + 1}. ${s}</div>`).join('')}
          </div>
        ` : `
          <div style="margin-top:12px; padding:10px 12px; border-radius:10px; background:var(--red-bg); color:var(--red-ink); font-size:12.5px;">
            Status: <strong>${esc(r.status)}</strong>${r.cancel_reason ? ' (' + esc(r.cancel_reason) + ')' : ''}. Meja telah kembali tersedia.
          </div>
        `}

        ${r.linked_orders && r.linked_orders.length ? `
          <div style="margin-top:10px; padding:10px 12px; border-radius:10px; background:var(--surface); border:1px solid var(--line); font-size:12.5px;">
            <strong>Pesanan Pre-Order Terkait:</strong>
            ${r.linked_orders.map(o => `
              <div style="display:flex; justify-content:space-between; margin-top:4px;">
                <span><strong>${esc(o.order_code)}</strong> (${rp(o.total_amount)})</span>
                ${badgeHtml(o.status)}
              </div>
            `).join('')}
          </div>
        ` : ''}

        ${(r.status === 'Menunggu' || r.status === 'Disetujui') ? `
          <div style="display:flex; flex-wrap:wrap; gap:8px; margin-top:14px;">
            ${r.status === 'Disetujui' ? `<button class="btn btn-solid btn-sm" id="btn-preorder-res">Pesan Menu Lebih Dulu (Pre-Order)</button>` : ''}
            <button class="btn btn-danger btn-sm" id="btn-cancel-res">Batalkan Reservasi</button>
          </div>
        ` : ''}
      </div>
    `;

    const preBtn = document.getElementById('btn-preorder-res');
    if (preBtn) {
      preBtn.addEventListener('click', () => {
        appState.linkedReservationCode = r.reservation_code;
        renderCartSummary();
        showToast(`Pre-Order aktif untuk ${r.reservation_code}. Silakan pilih menu.`);
        document.getElementById('sec-menu').scrollIntoView({ behavior: 'smooth' });
      });
    }

    const cancelBtn = document.getElementById('btn-cancel-res');
    if (cancelBtn) {
      cancelBtn.addEventListener('click', async () => {
        if (!confirm(`Yakin ingin membatalkan reservasi ${r.reservation_code}?`)) return;
        try {
          const out = await apiFetch('api/public.php?action=cancel_reservation', {
            method: 'POST',
            body: JSON.stringify({ reservation_code: r.reservation_code })
          });
          showToast(out.message);
          await loadInitialData();
          await fetchTrackReservation(r.reservation_code);
        } catch (err) {
          showToast(err.message);
        }
      });
    }
  } catch (err) {
    box.innerHTML = `<p style="font-size:13px; color:var(--red-ink);">${esc(err.message)}</p>`;
  }
}

async function fetchTrackOrder(code) {
  const box = document.getElementById('track-order-result');
  if (!code) return;
  try {
    const data = await apiFetch('api/public.php?action=track_order&code=' + encodeURIComponent(code));
    const o = data.order;
    const steps = ['Diterima', 'Diproses', 'Siap', 'Selesai'];
    const idx = steps.indexOf(o.status);

    box.innerHTML = `
      <div style="background:var(--surface-alt); border:1px solid var(--line); border-radius:12px; padding:15px;">
        <div style="display:flex; flex-wrap:wrap; justify-content:space-between; gap:8px;">
          <div>
            <strong style="font-size:17px;">${esc(o.order_code)}</strong>
            <button type="button" class="video-chip" style="padding:3px 8px; margin-left:4px;" onclick="navigator.clipboard && navigator.clipboard.writeText('${esc(o.order_code)}').then(()=>showToast('Kode ${esc(o.order_code)} disalin!'))">Salin</button>
            &nbsp; ${badgeHtml(o.status)} &nbsp; ${badgeHtml(o.payment_status || 'Belum Bayar')}
            <div style="font-size:12.5px; color:var(--ink-muted); margin-top:4px;">
              ${esc(o.customer_name)} &bull; ${esc(o.order_type)}${o.table_label && o.table_label !== '-' ? ' &bull; <strong>' + esc(o.table_label) + '</strong>' : ''}${o.reservation_code ? ' (' + esc(o.reservation_code) + ')' : ''} &bull; Bayar: <strong>${esc(o.payment_method || 'Tunai')}</strong>
            </div>
          </div>
          <strong style="color:var(--accent); font-size:15px;">${rp(o.total_amount)}</strong>
        </div>

        <div class="stepper">
          ${steps.map((s, i) => `<div class="step ${i === idx ? 'active' : i < idx ? 'done' : ''}">${i + 1}. ${s}</div>`).join('')}
        </div>

        <div style="font-size:12.5px; color:var(--ink-muted); border-top:1px solid var(--line); padding-top:10px;">
          ${o.items.map(i => `<div style="display:flex; justify-content:space-between; padding:2px 0;"><span>${i.quantity}x ${esc(i.menu_name)}</span><strong>${rp(i.subtotal)}</strong></div>`).join('')}
          ${o.voucher_code && Number(o.discount_amount) > 0 ? `<div style="display:flex; justify-content:space-between; padding:3px 0; color:var(--green-ink);"><span>Voucher (${esc(o.voucher_code)})</span><strong>-${rp(o.discount_amount)}</strong></div>` : ''}
          ${o.note ? `<div style="margin-top:6px;">Catatan: ${esc(o.note)}</div>` : ''}
        </div>
        <div style="margin-top:12px;">
          <a href="struk.php?kode=${encodeURIComponent(o.order_code)}" target="_blank" class="btn btn-solid btn-sm">Lihat / Cetak Bill</a>
        </div>
      </div>
    `;
  } catch (err) {
    box.innerHTML = `<p style="font-size:13px; color:var(--red-ink);">${esc(err.message)}</p>`;
  }
}

function setDefaultReservationDate() {
  const input = document.getElementById('res-date-input');
  if (!input) return;
  const today = new Date().toISOString().split('T')[0];
  input.value = today;
  input.min = today;
}

// ==========================================
// PEMUTAR MUSIK LATAR KAFE (3 SUASANA)
// ==========================================
function initCafeMusicPlayer() {
  const wrap = document.getElementById('cafe-mp');
  const audio = document.getElementById('mp-audio');
  const playBtn = document.getElementById('mp-play');
  const iconPlay = document.getElementById('mp-icon-play');
  const iconPause = document.getElementById('mp-icon-pause');
  const trackSel = document.getElementById('mp-track');
  const volRange = document.getElementById('mp-vol');
  const muteBtn = document.getElementById('mp-mute');
  const iconVol = document.getElementById('mp-icon-vol');
  const iconMuted = document.getElementById('mp-icon-muted');
  if (!wrap || !audio || !playBtn || !trackSel) return;

  const hour = new Date().getHours();
  const defaultSrc = hour < 11
    ? 'assets/audio/pagi-hangat.mp3'
    : (hour < 17 ? 'assets/audio/kafe-santai.mp3' : 'assets/audio/sore-mellow.mp3');
  trackSel.value = defaultSrc;
  audio.src = defaultSrc;
  audio.volume = 0.25;

  function syncPlayState() {
    const playing = !audio.paused;
    wrap.classList.toggle('playing', playing);
    if (iconPlay) iconPlay.style.display = playing ? 'none' : 'block';
    if (iconPause) iconPause.style.display = playing ? 'block' : 'none';
    playBtn.setAttribute('aria-label', playing ? 'Jeda musik' : 'Putar musik');
  }

  function syncMuteState() {
    const muted = audio.muted || audio.volume === 0;
    if (iconVol) iconVol.style.display = muted ? 'none' : 'block';
    if (iconMuted) iconMuted.style.display = muted ? 'block' : 'none';
  }

  playBtn.addEventListener('click', () => {
    if (audio.paused) audio.play().catch(() => showToast('Klik sekali lagi untuk memutar musik kafe.'));
    else audio.pause();
  });

  trackSel.addEventListener('change', () => {
    audio.src = trackSel.value;
    audio.load();
    audio.play().catch(() => {});
  });

  audio.addEventListener('play', syncPlayState);
  audio.addEventListener('pause', syncPlayState);

  if (volRange) {
    volRange.addEventListener('input', () => {
      audio.volume = Number(volRange.value) / 100;
      if (audio.muted && audio.volume > 0) audio.muted = false;
      syncMuteState();
    });
  }

  if (muteBtn) {
    muteBtn.addEventListener('click', () => {
      audio.muted = !audio.muted;
      syncMuteState();
    });
  }
}

// ==========================================
// EVENT BINDINGS & BOOTSTRAP
// ==========================================
document.getElementById('menu-search').addEventListener('input', e => {
  appState.searchQuery = e.target.value;
  renderMenus();
});
document.querySelectorAll('#event-filter-bar .cat-pill').forEach(btn => {
  btn.addEventListener('click', () => {
    appState.selectedEventCategory = btn.dataset.evcat;
    document.querySelectorAll('#event-filter-bar .cat-pill').forEach(b => b.classList.toggle('active', b === btn));
    renderEvents();
  });
});

document.getElementById('btn-open-cart').addEventListener('click', openCartDrawer);
document.getElementById('float-cart').addEventListener('click', openCartDrawer);
document.getElementById('mobile-cart-btn').addEventListener('click', openCartDrawer);
document.getElementById('btn-close-cart').addEventListener('click', () => document.getElementById('cart-drawer').classList.remove('open'));
document.getElementById('cart-drawer').addEventListener('click', e => {
  if (e.target.id === 'cart-drawer') e.target.classList.remove('open');
});
document.getElementById('btn-close-lightbox').addEventListener('click', () => document.getElementById('gallery-lightbox').classList.remove('open'));
document.getElementById('gallery-lightbox').addEventListener('click', e => {
  if (e.target.id === 'gallery-lightbox') e.target.classList.remove('open');
});
document.getElementById('btn-clear-preorder').addEventListener('click', () => {
  appState.linkedReservationCode = '';
  renderCartSummary();
});
document.getElementById('form-track-res').addEventListener('submit', e => {
  e.preventDefault();
  fetchTrackReservation(document.getElementById('input-track-res').value.trim());
});
document.getElementById('form-track-order').addEventListener('submit', e => {
  e.preventDefault();
  fetchTrackOrder(document.getElementById('input-track-order').value.trim());
});
document.getElementById('btn-gal-prev').addEventListener('click', () => {
  gallery3DIndex--;
  updateGallery3DPositions();
});
document.getElementById('btn-gal-next').addEventListener('click', () => {
  gallery3DIndex++;
  updateGallery3DPositions();
});

// Touch swipe untuk Galeri 3D di HP
(function () {
  const stage = document.getElementById('gallery-3d-stage');
  if (!stage) return;
  let startX = 0;
  stage.addEventListener('touchstart', e => {
    if (e.touches && e.touches[0]) startX = e.touches[0].clientX;
  }, { passive: true });
  stage.addEventListener('touchend', e => {
    if (!e.changedTouches || !e.changedTouches[0]) return;
    const dx = e.changedTouches[0].clientX - startX;
    if (Math.abs(dx) > 36) {
      gallery3DIndex += dx < 0 ? 1 : -1;
      updateGallery3DPositions();
    }
  }, { passive: true });
  window.addEventListener('resize', updateGallery3DPositions);
})();

setDefaultReservationDate();
updateReservationFeeUI();
initHeroInteractions();
initFallingCafeElements();
init3DExperience();
initReviewForm();
initNavbarActiveSpy();
initCafeMusicPlayer();
loadInitialData().then(() => {
  const firstRes = (appState.recentReservations[0] && appState.recentReservations[0].reservation_code) || 'RSV-001';
  const firstOrd = (appState.recentOrders[0] && appState.recentOrders[0].order_code) || 'ORD-001';
  document.getElementById('input-track-res').value = firstRes;
  document.getElementById('input-track-order').value = firstOrd;
  fetchTrackReservation(firstRes);
  fetchTrackOrder(firstOrd);
});
