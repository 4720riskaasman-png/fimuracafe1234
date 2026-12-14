<?php
// Halaman Utama Publik Fimura Cafe (Responsif Desktop & HP)
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Fimura Cafe | Kuliner, Minuman &amp; Ruang Berkumpul</title>
  <link rel="icon" type="image/svg+xml" href="assets/img/logo-fimura.svg" />
  <link rel="stylesheet" href="assets/css/style.css?v=20261210b" />
</head>
<body>
  <!-- KANVAS EFEK JATUH HALUS -->
  <canvas id="cafe-rain-canvas" aria-hidden="true"></canvas>

  <!-- NAVBAR UTAMA (DENGAN BERANDA & MEJA TERPISAH) -->
  <header class="topbar">
    <div class="topbar-inner">
      <a href="#top" class="brand">
        <img src="assets/img/logo-fimura.svg" alt="Logo Fimura Cafe" class="brand-logo" />
        <span class="brand-name serif">Fimura Cafe</span>
      </a>

      <nav class="nav-links" id="main-nav-links">
        <a href="#top" class="nav-link active">Beranda</a>
        <a href="#sec-menu" class="nav-link">Menu</a>
        <a href="#sec-promo" class="nav-link">Promo</a>
        <a href="#sec-event" class="nav-link">Event</a>
        <a href="#sec-meja" class="nav-link">Meja</a>
        <a href="#sec-reservasi" class="nav-link">Reservasi</a>
        <a href="#sec-lacak" class="nav-link">Lacak</a>
        <a href="#sec-cerita" class="nav-link">Cerita</a>
        <a href="#sec-ulasan" class="nav-link">Ulasan</a>
        <a href="#sec-galeri" class="nav-link">Galeri</a>
        <a href="#sec-kontak" class="nav-link">Lokasi</a>
      </nav>

      <div class="nav-actions">
        <button class="btn" id="btn-open-cart">Keranjang (<span id="nav-cart-count">0</span>)</button>
        <a href="login.php" class="btn btn-solid">Log In</a>
      </div>
    </div>
  </header>

  <!-- HERO 3D INTERACTIVE SHOWCASE SLIDER -->
  <section class="hero-3d-wrap" id="top">
    <div class="hero-3d-banner" id="hero-3d-stage">
      <button type="button" class="hero-arrow prev" id="hero-prev" aria-label="Slide sebelumnya">&lsaquo;</button>
      <button type="button" class="hero-arrow next" id="hero-next" aria-label="Slide berikutnya">&rsaquo;</button>

      <div class="hero-3d-inner" id="hero-3d-card">
        <div class="hero-copy">
          <span class="hero-kicker" id="hero-kicker">FIMURA CAFE MAKASSAR &bull; 08.00 - 22.00 WITA</span>
          <h1 class="hero-title serif" id="hero-headline">SAJIAN HANGAT<br/>SETIAP MOMEN.</h1>
          <p class="hero-desc" id="hero-desc">
            Dari hidangan dapur hangat, pastry renyah, minuman teh dan matcha, hingga kopi pilihan. Pesan langsung dari meja Anda atau reservasi ruang sebelum datang.
          </p>
          <div class="hero-cta-row">
            <a href="#sec-menu" class="btn btn-cream">Lihat Menu</a>
            <a href="#sec-reservasi" class="btn btn-ghost-light">Reservasi Meja</a>
            <button type="button" class="btn btn-ghost-light" id="btn-rain-burst">Hujan Sajian</button>
          </div>
          <div class="hero-mini-info">
            <div><strong id="hero-free-tables">Memuat meja...</strong><span>Tersedia saat ini</span></div>
            <div><strong>DP Reservasi 50%</strong><span>Pelunasan saat datang</span></div>
            <div><strong id="hero-rating-mini">4.8 / 5.0 ★</strong><span>Ulasan pengunjung</span></div>
          </div>
        </div>

        <div class="hero-visual-3d">
          <div class="hero-video-cube" id="hero-video-cube">
            <video id="hero-video" autoplay muted loop playsinline>
              <source src="assets/videos/kopi.mp4" type="video/mp4" />
            </video>
            <div class="stage-glare" id="hero-glare"></div>
            <div class="video-progress-bar"><div class="video-progress-fill" id="hero-video-progress"></div></div>
          </div>

          <div class="hero-float-photo" id="hero-float-photo">
            <img id="hero-float-img" src="uploads/menu_1.jpg" alt="Sajian Fimura Cafe" />
            <div>
              <strong id="hero-video-title">Minuman &amp; Kopi Bar</strong>
              <span id="hero-video-sub">Diracik segar sesuai pesanan</span>
            </div>
          </div>
        </div>
      </div>

      <div class="hero-dots" id="hero-video-switcher">
        <button class="hero-dot active" data-vkey="kopi" aria-label="Minuman dan Kopi"></button>
        <button class="hero-dot" data-vkey="makanan" aria-label="Dapur Hangat"></button>
        <button class="hero-dot" data-vkey="spesial" aria-label="Matcha dan Pastry"></button>
        <button class="hero-dot" data-vkey="cafe" aria-label="Suasana Ruang"></button>
      </div>
    </div>

    <!-- STRIP PROMO & VOUCHER SINGKAT DI HALAMAN AWAL -->
    <div class="home-promo-strip" id="home-promo-strip">
      <div class="home-promo-left">
        <span class="home-promo-tag">PROMO AKTIF</span>
        <span class="home-promo-text">Nikmati potongan harga langsung dengan kode voucher Fimura:</span>
        <div class="home-promo-pills" id="home-promo-pills"></div>
      </div>
      <a href="#sec-promo" class="btn btn-sm btn-solid" style="flex-shrink:0;">Lihat Semua Promo &rarr;</a>
    </div>

    <!-- 3 KARTU SOROTAN KATEGORI BERFOTO -->
    <div class="highlight-strip">
      <button type="button" class="highlight-card" data-jump-cat="Makanan Berat">
        <img src="uploads/menu_7.jpg" alt="Hidangan Dapur Hangat" />
        <div class="highlight-overlay">
          <span>Dapur Hangat</span>
          <strong class="serif">Makanan Berat &amp; Rice Bowl</strong>
        </div>
      </button>
      <button type="button" class="highlight-card" data-jump-cat="Non-Kopi">
        <img src="uploads/menu_4.jpg" alt="Minuman Segar dan Matcha" />
        <div class="highlight-overlay">
          <span>Segar &amp; Creamy</span>
          <strong class="serif">Matcha, Teh &amp; Kopi Pilihan</strong>
        </div>
      </button>
      <button type="button" class="highlight-card" data-jump-cat="Camilan">
        <img src="uploads/menu_9.jpg?v=2" alt="Pastry dan Camilan Sore" />
        <div class="highlight-overlay">
          <span>Teman Santai</span>
          <strong class="serif">Croissant, Pastry &amp; Camilan</strong>
        </div>
      </button>
    </div>
  </section>

  <!-- BANNER PRE-ORDER AKTIF -->
  <div class="preorder-bar" id="preorder-bar" style="display:none;">
    <div class="preorder-inner">
      <span>Mode <strong>Pre-Order aktif</strong> untuk kode reservasi <strong id="preorder-code-text"></strong>. Pesanan akan dikaitkan otomatis saat checkout.</span>
      <button class="btn btn-sm" id="btn-clear-preorder" style="border-color:#FBF8F3; color:#FBF8F3;">Lepas Tautan</button>
    </div>
  </div>

  <!-- DAFTAR MENU -->
  <section class="section reveal-3d" id="sec-menu">
    <div class="section-head">
      <div>
        <span class="eyebrow">Daftar Sajian</span>
        <h2 class="section-title serif">Menu Fimura Cafe</h2>
        <p class="section-sub">Pilihan makanan berat, camilan renyah, minuman non-kopi, dan kopi yang disiapkan segar.</p>
      </div>
      <div class="controls-row">
        <input type="text" id="menu-search" class="search-input" placeholder="Cari makanan, matcha, croissant, kopi..." />
      </div>
    </div>

    <div class="cat-bar" id="category-bar" style="margin-bottom:22px;"></div>
    <div class="menu-grid" id="menu-grid">
      <p style="font-size:13px; color:var(--ink-muted);">Memuat daftar menu...</p>
    </div>
  </section>

  <!-- SECTION PROMO & VOUCHER -->
  <section class="section reveal-3d" id="sec-promo">
    <div class="promo-feature-banner">
      <div class="promo-feature-copy">
        <span class="eyebrow" style="color:#E7BA8C;">Penawaran Spesial</span>
        <h2 class="serif" style="font-size:clamp(26px,3.6vw,38px); color:#FAF7F2; line-height:1.12; margin-top:6px;">Promo &amp; Voucher Hemat Fimura Cafe</h2>
        <p style="font-size:13.5px; color:#DDD1C3; margin-top:8px; max-width:520px;">
          Gunakan kode voucher di bawah ini saat checkout untuk mendapatkan potongan langsung pada makanan, minuman, maupun pesanan Pre-Order.
        </p>
      </div>
      <img src="uploads/menu_6.jpg" alt="Promo Sajian Fimura Cafe" class="promo-feature-img" />
    </div>

    <div class="voucher-grid" id="voucher-grid" style="margin-top:20px;">
      <p style="font-size:13px; color:var(--ink-muted);">Memuat voucher promo...</p>
    </div>
  </section>

  <!-- SECTION JADWAL EVENT -->
  <section class="section reveal-3d" id="sec-event">
    <div class="section-head">
      <div>
        <span class="eyebrow">Agenda Kafe</span>
        <h2 class="section-title serif">Jadwal Event</h2>
        <p class="section-sub">Temukan jadwal acara mendatang dan pilih kategori yang ingin Anda hadiri di Fimura Cafe.</p>
      </div>
      <div class="cat-bar" id="event-filter-bar">
        <button class="cat-pill active" data-evcat="all">Semua</button>
        <button class="cat-pill" data-evcat="Live Music">Live Music</button>
        <button class="cat-pill" data-evcat="Workshop">Workshop</button>
        <button class="cat-pill" data-evcat="Event Spesial">Event Spesial</button>
      </div>
    </div>

    <div class="event-grid" id="event-grid">
      <p style="font-size:13px; color:var(--ink-muted);">Memuat jadwal event...</p>
    </div>
  </section>

  <!-- SECTION KETERSEDIAAN MEJA (TERPISAH DARI FORMULIR RESERVASI) -->
  <section class="section reveal-3d" id="sec-meja">
    <div class="section-head">
      <div>
        <span class="eyebrow">Denah &amp; Status Meja</span>
        <h2 class="section-title serif">Ketersediaan Meja Fimura Cafe</h2>
        <p class="section-sub">Cek meja yang sedang kosong sebelum memesan di tempat atau melakukan reservasi meja.</p>
      </div>
      <div style="display:flex; align-items:center; gap:10px;">
        <span class="badge b-green" id="res-avail-badge" style="padding:7px 14px; font-size:12px;">0 Kosong</span>
        <a href="#sec-reservasi" class="btn btn-solid btn-sm">Lanjut ke Form Reservasi &rarr;</a>
      </div>
    </div>

    <div class="grid-2">
      <div class="panel table-showcase-panel">
        <div class="ambience-video" style="height:230px; margin-bottom:16px;">
          <video autoplay muted loop playsinline>
            <source src="assets/videos/cafe.mp4" type="video/mp4" />
          </video>
          <span class="ambience-tag">Suasana Area Indoor, Window, Outdoor &amp; Meeting</span>
        </div>

        <div class="zone-guide-head">
          <span class="eyebrow">Panduan Area Duduk</span>
          <h3 class="serif" style="font-size:20px; margin-top:2px;">4 Pilihan Zona Nyaman di Fimura</h3>
        </div>

        <div class="zone-guide-grid">
          <div class="zone-card">
            <div class="zone-card-top">
              <strong>Indoor AC</strong>
              <span>Meja 01 - 03</span>
            </div>
            <p>Sejuk dan tenang untuk makan santai, kerja laptop, atau nugas.</p>
          </div>
          <div class="zone-card">
            <div class="zone-card-top">
              <strong>Window View</strong>
              <span>Meja 04</span>
            </div>
            <p>Dekat jendela kaca dengan cahaya alami, pas untuk santai &amp; foto.</p>
          </div>
          <div class="zone-card">
            <div class="zone-card-top">
              <strong>Outdoor Teras</strong>
              <span>Meja 05</span>
            </div>
            <p>Area terbuka berangin sore yang cocok untuk nongkrong bersama teman.</p>
          </div>
          <div class="zone-card">
            <div class="zone-card-top">
              <strong>Meeting Corner</strong>
              <span>Meja 06</span>
            </div>
            <p>Meja besar kapasitas hingga 8 orang untuk diskusi kelompok &amp; rapat.</p>
          </div>
        </div>

        <div class="zone-facilities">
          <span>Wi-Fi Kencang</span>
          <span>Stopkontak Tiap Area</span>
          <span>Ruang Ber-AC</span>
          <span>Buka 08.00 - 22.00</span>
        </div>

        <div class="zone-legend-bar">
          <div style="display:flex; flex-wrap:wrap; gap:6px;">
            <span class="badge b-green">Kosong</span>
            <span class="badge b-amber">Dipesan</span>
            <span class="badge b-red">Terisi</span>
          </div>
          <small>Tarif reservasi Rp 15.000/org (DP 50%)</small>
        </div>
      </div>

      <div class="panel">
        <h3 class="serif" style="font-size:22px;">Daftar Meja Langsung</h3>
        <p style="font-size:12.5px; color:var(--ink-muted); margin-top:4px;">Klik tombol <strong>Pilih Meja</strong> pada meja yang kosong untuk langsung mengisi catatan di formulir reservasi.</p>
        <div class="table-grid" id="customer-table-grid"></div>
      </div>
    </div>
  </section>

  <!-- SECTION FORMULIR RESERVASI MEJA + BIAYA & DP 50% (TERPISAH) -->
  <section class="section reveal-3d" id="sec-reservasi">
    <div class="section-head">
      <div>
        <span class="eyebrow">Booking Meja</span>
        <h2 class="section-title serif">Formulir Reservasi Meja &amp; DP 50%</h2>
        <p class="section-sub">Biaya reservasi meja Rp 15.000/orang (minimal Rp 30.000). Bayar DP 50% di awal dan lunasi sisa 50% saat tiba di kafe.</p>
      </div>
    </div>

    <div class="grid-2">
      <form class="panel" id="form-reservation" enctype="multipart/form-data">
        <h3 class="serif" style="font-size:23px;">Isi Data Reservasi</h3>
        <div class="form-grid">
          <div class="field">
            <label>Nama Lengkap</label>
            <input name="customer_name" required placeholder="Contoh: Aulya Ramadhani" />
          </div>
          <div class="field">
            <label>No. WhatsApp</label>
            <input name="customer_phone" required placeholder="0812-xxxx-xxxx" />
          </div>
          <div class="field">
            <label>Tanggal Kedatangan</label>
            <input name="reservation_date" id="res-date-input" type="date" required />
          </div>
          <div class="field">
            <label>Jam Kedatangan</label>
            <input name="reservation_time" id="res-time-input" type="time" required value="18:30" />
          </div>
          <div class="field">
            <label>Jumlah Orang</label>
            <input name="guest_count" id="res-guest-input" type="number" min="1" max="20" required value="4" />
          </div>
          <div class="field">
            <label>Metode Pembayaran DP 50%</label>
            <select name="dp_payment_method" id="res-dp-method">
              <option value="QRIS">QRIS Fimura Cafe</option>
              <option value="Transfer">Transfer Bank (BCA / BRI)</option>
            </select>
          </div>
          <div class="field full">
            <label>Upload Bukti Pembayaran DP 50% (JPG/PNG, maks 3 MB)</label>
            <input type="file" name="dp_proof" id="res-dp-proof" accept="image/jpeg,image/png,image/webp" required />
          </div>
          <div class="field full">
            <label>Catatan / Meja Pilihan (Opsional)</label>
            <input name="note" id="res-note-input" placeholder="Contoh: Meja 02 Indoor / dekat colokan" />
          </div>
          <div class="field full" style="margin-top:6px;">
            <button type="submit" class="btn btn-accent" style="padding:12px 20px;">Kirim Reservasi &amp; Bukti DP 50%</button>
          </div>
        </div>
      </form>

      <!-- KARTU RINCIAN BIAYA RESERVASI, DP 50% & QRIS/TRANSFER -->
      <div class="panel dp-summary-panel">
        <span class="eyebrow">Rincian Biaya Reservasi Meja</span>
        <h3 class="serif" style="font-size:23px; margin-top:4px;">Skema DP 50% &amp; Pelunasan</h3>
        <div class="dp-calc-grid">
          <div class="dp-calc-box">
            <span>Total Biaya Meja</span>
            <strong id="res-fee-total" class="serif">Rp 60.000</strong>
          </div>
          <div class="dp-calc-box highlight">
            <span>DP 50% di Awal</span>
            <strong id="res-fee-dp" class="serif">Rp 30.000</strong>
          </div>
          <div class="dp-calc-box">
            <span>Pelunasan Saat Datang</span>
            <strong id="res-fee-rem" class="serif">Rp 30.000</strong>
          </div>
        </div>
        <p style="font-size:12.5px; color:var(--ink-muted); margin-top:10px;">
          Tarif reservasi Rp 15.000 per orang (minimal Rp 30.000). Sisa 50% dibayarkan langsung di kasir saat Anda tiba (Check-in).
        </p>

        <div id="res-dp-payment-box" class="dp-pay-box"></div>
      </div>
    </div>
  </section>

  <!-- LACAK RESERVASI & PESANAN -->
  <section class="section reveal-3d" id="sec-lacak">
    <div class="section-head">
      <div>
        <span class="eyebrow">Pelacakan Pesanan &amp; Meja</span>
        <h2 class="section-title serif">Lacak Status Reservasi &amp; Pesanan</h2>
        <p class="section-sub">Pantau status verifikasi DP 50%, nomor meja, pelunasan, proses dapur, dan cetak E-Bill.</p>
      </div>
    </div>

    <div class="grid-2">
      <div class="panel">
        <h3 class="serif" style="font-size:23px;">Lacak Reservasi Meja</h3>
        <form id="form-track-res" style="display:flex; gap:8px; margin-top:14px;">
          <input id="input-track-res" class="search-input" style="flex:1; min-width:0;" value="RSV-001" placeholder="Masukkan kode (cth: RSV-001)" />
          <button type="submit" class="btn btn-solid">Cari</button>
        </form>
        <div id="res-quick-chips" style="display:flex; flex-wrap:wrap; gap:6px; margin-top:10px;"></div>
        <div id="track-res-result" style="margin-top:16px;"></div>
      </div>

      <div class="panel">
        <h3 class="serif" style="font-size:23px;">Lacak Status Pesanan</h3>
        <form id="form-track-order" style="display:flex; gap:8px; margin-top:14px;">
          <input id="input-track-order" class="search-input" style="flex:1; min-width:0;" value="ORD-001" placeholder="Masukkan kode (cth: ORD-001)" />
          <button type="submit" class="btn btn-solid">Cari</button>
        </form>
        <div id="order-quick-chips" style="display:flex; flex-wrap:wrap; gap:6px; margin-top:10px;"></div>
        <div id="track-order-result" style="margin-top:16px;"></div>
      </div>
    </div>
  </section>

  <!-- CERITA TENTANG FIMURA CAFE -->
  <section class="section story-3d-section" id="sec-cerita">
    <div class="section-head">
      <div>
        <span class="eyebrow">Tentang Kami</span>
        <h2 class="section-title serif">Cerita Fimura Cafe</h2>
        <p class="section-sub">Lebih dari sekadar tempat minum kopi, Fimura adalah ruang makan, kerja, dan berkumpul yang hangat.</p>
      </div>
      <div class="cat-bar" id="story-chapter-tabs">
        <button type="button" class="cat-pill active" data-schapter="0">01 &bull; Ruang Kami</button>
        <button type="button" class="cat-pill" data-schapter="1">02 &bull; Dapur &amp; Sajian</button>
        <button type="button" class="cat-pill" data-schapter="2">03 &bull; Kebersamaan</button>
      </div>
    </div>

    <div class="story-3d-layout">
      <div class="story-3d-stage" id="story-3d-stage">
        <div class="story-3d-stack" id="story-3d-stack">
          <div class="story-3d-card active" data-sidx="0">
            <img src="uploads/galeri_1.jpg" alt="Ruang Hangat Fimura Cafe" />
            <div class="story-3d-tag"><span class="serif">01</span> Ruang Indoor &amp; Teras Nyaman</div>
          </div>
          <div class="story-3d-card next" data-sidx="1">
            <img src="uploads/menu_7.jpg" alt="Dapur Hangat dan Sajian Fimura" />
            <div class="story-3d-tag"><span class="serif">02</span> Makanan Berat, Pastry &amp; Minuman</div>
          </div>
          <div class="story-3d-card back" data-sidx="2">
            <img src="uploads/galeri_2.jpg" alt="Momen Berkumpul di Fimura Cafe" />
            <div class="story-3d-tag"><span class="serif">03</span> Tempat Bertemu &amp; Berbagi Cerita</div>
          </div>
        </div>
      </div>

      <div class="story-3d-copy">
        <div class="story-chapter-item active" data-schapter="0">
          <span class="story-big-num serif">01</span>
          <div>
            <h3 class="serif story-chapter-title">RUANG HANGAT UNTUK SEMUA SUASANA.</h3>
            <p>
              Fimura Cafe dibangun di bawah arahan <strong>Prof. Syahrir</strong> bersama tim muda Makassar dengan satu tujuan sederhana: menghadirkan tempat singgah yang nyaman untuk bekerja, berdiskusi, makan siang, hingga bersantai di malam hari.
            </p>
          </div>
        </div>

        <div class="story-chapter-item" data-schapter="1">
          <span class="story-big-num serif">02</span>
          <div>
            <h3 class="serif story-chapter-title">DAPUR HANGAT, PASTRY &amp; ANEKA MINUMAN.</h3>
            <p>
              Kami menyiapkan hidangan lengkap untuk menemani hari Anda, mulai dari nasi ayam sambal matah, beef teriyaki rice bowl, pasta hangat, croissant panggang, matcha ceremonial, teh buah segar, hingga kopi Nusantara.
            </p>
          </div>
        </div>

        <div class="story-chapter-item" data-schapter="2">
          <span class="story-big-num serif">03</span>
          <div>
            <h3 class="serif story-chapter-title">KEBERSAMAAN DARI PAGI HINGGA MALAM.</h3>
            <p>
              Baik datang sendiri membawa laptop, makan bersama keluarga, atau menikmati malam akustik dan kelas kreatif bersama komunitas, tim Shift Pagi dan Shift Malam kami siap melayani dengan ramah setiap hari.
            </p>
          </div>
        </div>

        <div class="story-facts">
          <div>
            <strong>Menu Lengkap</strong>
            <span>Makanan berat, camilan, non-kopi dan kopi</span>
          </div>
          <div>
            <strong>Indoor &amp; Outdoor</strong>
            <span>Wi-Fi stabil, colokan di meja dan ruang rapat</span>
          </div>
          <div>
            <strong>Buka Setiap Hari</strong>
            <span>08.00 - 22.00 WITA</span>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- SECTION RATING & ULASAN PENGUNJUNG (5 FOTO + FORM BERI RATING & KOMEN) -->
  <section class="section reveal-3d" id="sec-ulasan">
    <div class="section-head">
      <div>
        <span class="eyebrow">Ulasan Pengunjung</span>
        <h2 class="section-title serif">Rating &amp; Komentar Fimura Cafe</h2>
        <p class="section-sub">Cerita nyata dari pengunjung yang telah menikmati suasana, sajian, dan layanan Fimura Cafe.</p>
      </div>
      <div class="rating-summary-pill">
        <strong class="serif" id="avg-rating-score">4.8</strong>
        <div>
          <div class="stars-gold" aria-label="Rating rata-rata">★★★★★</div>
          <span id="avg-rating-count">5 ulasan terverifikasi</span>
        </div>
      </div>
    </div>

    <div class="reviews-grid" id="reviews-grid">
      <p style="font-size:13px; color:var(--ink-muted);">Memuat ulasan pengunjung...</p>
    </div>

    <!-- FORM BERI RATING BINTANG & KOMENTAR -->
    <div class="panel review-form-panel" style="margin-top:24px;">
      <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:10px;">
        <div>
          <h3 class="serif" style="font-size:23px;">Tulis Ulasan &amp; Beri Rating Bintang</h3>
          <p style="font-size:13px; color:var(--ink-muted);">Bagikan pengalaman Anda berkunjung ke Fimura Cafe.</p>
        </div>
        <div class="star-picker" id="review-star-picker" role="radiogroup" aria-label="Pilih rating bintang">
          <button type="button" class="star-btn active" data-star="1">★</button>
          <button type="button" class="star-btn active" data-star="2">★</button>
          <button type="button" class="star-btn active" data-star="3">★</button>
          <button type="button" class="star-btn active" data-star="4">★</button>
          <button type="button" class="star-btn active" data-star="5">★</button>
          <span id="star-picker-label" style="font-size:12.5px; font-weight:700; color:var(--accent); margin-left:6px;">5 / 5</span>
        </div>
      </div>

      <form id="form-review" enctype="multipart/form-data" class="form-grid" style="margin-top:14px;">
        <input type="hidden" name="rating" id="review-rating-input" value="5" />
        <div class="field">
          <label>Nama Anda</label>
          <input name="reviewer_name" required placeholder="Contoh: Rini Astuti" />
        </div>
        <div class="field">
          <label>Foto Profil (Opsional, JPG/PNG)</label>
          <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" />
        </div>
        <div class="field full">
          <label>Komentar / Ulasan</label>
          <textarea name="comment" rows="3" required placeholder="Ceritakan menu favorit, suasana ruangan, atau pelayanan di Fimura Cafe..."></textarea>
        </div>
        <div class="field full">
          <button type="submit" class="btn btn-solid" style="width:fit-content; padding:11px 22px;">Kirim Rating &amp; Komentar</button>
        </div>
      </form>
    </div>
  </section>

  <!-- GALERI FOTO 3D TUNGGAL -->
  <section class="section" id="sec-galeri">
    <div class="section-head">
      <div>
        <span class="eyebrow">Galeri Foto</span>
        <h2 class="section-title serif">Potret Ruang &amp; Momen Fimura</h2>
        <p class="section-sub">Geser atau klik foto di samping untuk memutar galeri 3D, klik foto tengah untuk melihat ukuran penuh.</p>
      </div>
    </div>

    <div class="gallery-3d-shell" id="gallery-3d-shell">
      <div class="gallery-3d-stage" id="gallery-3d-stage"></div>
      <div class="gallery-3d-dots" id="gallery-3d-dots"></div>
      <div class="gallery-3d-controls">
        <button type="button" class="btn btn-sm" id="btn-gal-prev">&larr; Sebelumnya</button>
        <div class="gallery-3d-meta">
          <strong id="gal-3d-title" class="serif">Memuat galeri...</strong>
          <span id="gal-3d-caption"></span>
        </div>
        <button type="button" class="btn btn-sm" id="btn-gal-next">Berikutnya &rarr;</button>
      </div>
    </div>
  </section>

  <!-- LOKASI, KONTAK, MEDIA SOSIAL & GOOGLE MAPS (PALING BAWAH, SEMUA BISA DIKLIK) -->
  <section class="section reveal-3d" id="sec-kontak">
    <div class="contact-gradient-card">
      <div class="contact-info-col">
        <span class="eyebrow" style="color:#E7BA8C;">Kunjungi &amp; Hubungi Kami</span>
        <h2 class="serif" style="font-size:clamp(26px,3.6vw,36px); color:#FAF7F2; margin-top:6px;">Lokasi &amp; Kontak Fimura Cafe</h2>
        <p style="font-size:13.5px; color:#D9CCC0; margin-top:8px;">
          Semua kontak, media sosial, dan titik lokasi di bawah ini dapat diklik langsung untuk menghubungi kami atau membuka petunjuk arah.
        </p>

        <div class="contact-links-list">
          <a href="https://maps.google.com/?q=Jl.+A.+P.+Pettarani+Makassar" target="_blank" rel="noopener" class="contact-link-item">
            <span class="contact-icon">📍</span>
            <div>
              <strong>Alamat &amp; Lokasi</strong>
              <span>Jl. A. P. Pettarani No. 48, Panakkukang, Kota Makassar, Sulawesi Selatan 90231</span>
            </div>
          </a>

          <a href="https://wa.me/6281244556677?text=Halo%20Fimura%20Cafe%2C%20saya%20ingin%20bertanya%20tentang%20menu%20dan%20reservasi" target="_blank" rel="noopener" class="contact-link-item">
            <span class="contact-icon">💬</span>
            <div>
              <strong>WhatsApp Resmi</strong>
              <span>+62 812-4455-6677 (Klik untuk chat langsung)</span>
            </div>
          </a>

          <a href="mailto:halo@fimuracafe.id?subject=Pertanyaan%20Fimura%20Cafe" class="contact-link-item">
            <span class="contact-icon">✉️</span>
            <div>
              <strong>Email</strong>
              <span>halo@fimuracafe.id (Klik untuk kirim email)</span>
            </div>
          </a>
        </div>

        <div class="social-row">
          <a href="https://instagram.com/fimuracafe.id" target="_blank" rel="noopener" class="social-pill">Instagram @fimuracafe.id</a>
          <a href="https://tiktok.com/@fimuracafe.id" target="_blank" rel="noopener" class="social-pill">TikTok @fimuracafe.id</a>
          <a href="https://facebook.com/fimuracafe.id" target="_blank" rel="noopener" class="social-pill">Facebook Fimura Cafe</a>
          <a href="https://youtube.com/@fimuracafe" target="_blank" rel="noopener" class="social-pill">YouTube Fimura Cafe</a>
        </div>
      </div>

      <div class="contact-map-col">
        <div class="map-frame-wrap">
          <iframe
            title="Lokasi Google Maps Fimura Cafe Makassar"
            src="https://maps.google.com/maps?q=Jl.%20A.%20P.%20Pettarani%20Makassar&t=&z=15&ie=UTF8&iwloc=&output=embed"
            loading="lazy"
            referrerpolicy="no-referrer-when-downgrade"
            allowfullscreen>
          </iframe>
        </div>
        <a href="https://maps.google.com/?q=Jl.+A.+P.+Pettarani+Makassar" target="_blank" rel="noopener" class="btn btn-cream" style="width:100%; margin-top:12px;">
          Buka Rute Lokasi di Google Maps &rarr;
        </a>
      </div>
    </div>
  </section>

  <footer class="footer">
    <div><strong class="serif" style="color:var(--ink);">Fimura Cafe</strong> &bull; Kuliner, Minuman &amp; Ruang Berkumpul &bull; Buka Setiap Hari 08.00 - 22.00 WITA</div>
    <div><a href="login.php" style="color:var(--accent); font-weight:600; text-decoration:none;">Log In Staf &rarr;</a></div>
  </footer>

  <!-- PEMUTAR MUSIK LATAR KAFE -->
  <div class="cafe-mp" id="cafe-mp" role="region" aria-label="Musik Latar Fimura Cafe">
    <audio id="mp-audio" preload="none" loop></audio>
    <button type="button" class="mp-play" id="mp-play" aria-label="Putar musik" title="Putar / Jeda Musik">
      <svg id="mp-icon-play" width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><polygon points="6,4 20,12 6,20"></polygon></svg>
      <svg id="mp-icon-pause" width="14" height="14" viewBox="0 0 24 24" fill="currentColor" style="display:none;"><rect x="6" y="4" width="4" height="16"></rect><rect x="14" y="4" width="4" height="16"></rect></svg>
    </button>
    <div class="mp-info">
      <div class="mp-label">Musik Fimura <span class="mp-bars" id="mp-bars"><i></i><i></i><i></i></span></div>
      <select id="mp-track" class="mp-track" aria-label="Pilih suasana musik">
        <option value="assets/audio/pagi-hangat.mp3">Pagi Hangat</option>
        <option value="assets/audio/kafe-santai.mp3">Kafe Santai</option>
        <option value="assets/audio/sore-mellow.mp3">Sore Mellow</option>
      </select>
    </div>
    <input type="range" id="mp-vol" class="mp-vol" min="0" max="100" value="25" aria-label="Volume musik" />
    <button type="button" class="mp-mute" id="mp-mute" aria-label="Bisukan musik" title="Bisukan / Nyalakan Suara">
      <svg id="mp-icon-vol" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"></polygon><path d="M15.54 8.46a5 5 0 0 1 0 7.07"></path></svg>
      <svg id="mp-icon-muted" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none;"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"></polygon><line x1="23" y1="9" x2="17" y2="15"></line><line x1="17" y1="9" x2="23" y2="15"></line></svg>
    </button>
  </div>

  <!-- FLOATING CART PILL -->
  <div class="float-cart hidden" id="float-cart">
    <span id="float-cart-text">0 item di keranjang</span>
    <strong id="float-cart-total">Checkout &rarr;</strong>
  </div>

  <!-- MOBILE BOTTOM BAR -->
  <nav class="mobile-bar">
    <a href="#top">Beranda</a>
    <a href="#sec-menu">Menu</a>
    <a href="#sec-meja">Meja</a>
    <a href="#sec-reservasi">Reservasi</a>
    <button id="mobile-cart-btn">Keranjang</button>
  </nav>

  <!-- SLIDE-OVER CART & CHECKOUT DRAWER -->
  <div class="drawer-backdrop" id="cart-drawer">
    <div class="drawer">
      <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid var(--line); padding-bottom:12px;">
        <h3 class="serif" style="font-size:24px;">Keranjang Pesanan</h3>
        <button class="btn btn-sm" id="btn-close-cart">Tutup</button>
      </div>

      <div id="cart-items-box"></div>

      <form id="form-checkout" style="display:flex; flex-direction:column; gap:12px; border-top:1px solid var(--line); padding-top:14px;">
        <div class="field">
          <label>Nama Pemesan</label>
          <input name="customer_name" required placeholder="Nama Anda" />
        </div>
        <div class="field">
          <label>No. WhatsApp</label>
          <input name="customer_phone" required placeholder="0812-xxxx-xxxx" />
        </div>
        <div class="field">
          <label>Tipe Pesanan</label>
          <select name="order_type" id="checkout-type">
            <option value="Dine-in">Makan di Tempat (Dine-in)</option>
            <option value="Takeaway">Bawa Pulang (Takeaway)</option>
            <option value="Pre-Order Reservasi">Pre-Order Reservasi</option>
          </select>
        </div>

        <div class="field" id="checkout-table-field">
          <label>Pilih Nomor Meja (Makan di Tempat)</label>
          <select name="table_id" id="checkout-table-select" required></select>
        </div>

        <div class="field" id="checkout-res-field" style="display:none;">
          <label>Kaitkan Kode Reservasi</label>
          <select name="reservation_code" id="checkout-res-select"></select>
        </div>

        <div class="field">
          <label>Kode Voucher / Promo (Opsional)</label>
          <div style="display:flex; gap:6px;">
            <input name="voucher_code" id="checkout-voucher-input" placeholder="Contoh: NGOPIPAGI" style="flex:1; text-transform:uppercase;" />
            <button type="button" class="btn btn-sm" id="btn-apply-voucher">Pakai</button>
          </div>
          <div id="voucher-feedback" style="font-size:12px; color:var(--green-ink); display:none;"></div>
        </div>

        <div class="field">
          <label>Metode Pembayaran</label>
          <select name="payment_method" id="checkout-payment-method">
            <option value="Tunai">Tunai (Bayar di Kasir)</option>
            <option value="Transfer">Transfer Bank (BCA / BRI)</option>
            <option value="QRIS">QRIS Fimura Cafe</option>
          </select>
        </div>
        <div id="payment-info-box" style="display:none; padding:12px; border-radius:12px; background:var(--surface-alt); border:1px solid var(--line); font-size:12.5px;"></div>
        <div class="field" id="payment-proof-field" style="display:none;">
          <label>Upload Bukti Pembayaran (JPG/PNG, maks 3 MB)</label>
          <input type="file" name="payment_proof" id="checkout-payment-proof" accept="image/jpeg,image/png,image/webp" />
        </div>
        <div class="field">
          <label>Catatan Pesanan</label>
          <input name="note" placeholder="Contoh: Less sugar, es dipisah" />
        </div>

        <div style="border-top:1px solid var(--line); padding-top:10px; display:flex; flex-direction:column; gap:4px; font-size:13px;">
          <div style="display:flex; justify-content:space-between; color:var(--ink-muted);" id="checkout-subtotal-row">
            <span>Subtotal</span>
            <span id="checkout-subtotal">Rp 0</span>
          </div>
          <div style="display:none; justify-content:space-between; color:var(--green-ink);" id="checkout-discount-row">
            <span id="checkout-discount-label">Diskon Voucher</span>
            <span id="checkout-discount">-Rp 0</span>
          </div>
          <div style="display:flex; justify-content:space-between; font-size:16px; font-weight:700; padding-top:4px;">
            <span>Total Bayar</span>
            <span id="checkout-total">Rp 0</span>
          </div>
        </div>
        <button type="submit" class="btn btn-accent" style="padding:12px;">Buat Pesanan Sekarang</button>
      </form>
    </div>
  </div>

  <!-- LIGHTBOX GALERI FOTO -->
  <div class="modal-backdrop" id="gallery-lightbox">
    <div class="modal-card" style="max-width:740px; padding:14px;">
      <img id="lightbox-img" src="" alt="" style="width:100%; max-height:70vh; object-fit:cover; border-radius:12px; display:block;" />
      <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; margin-top:12px;">
        <div>
          <strong id="lightbox-title" style="font-size:16px;"></strong>
          <div id="lightbox-caption" style="font-size:12.5px; color:var(--ink-muted);"></div>
        </div>
        <button type="button" class="btn btn-sm" id="btn-close-lightbox">Tutup</button>
      </div>
    </div>
  </div>

  <div class="toast" id="toast"></div>

  <script src="assets/js/app.js"></script>
</body>
</html>