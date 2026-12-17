<?php
// index.php
// Dynamic Invitation Webpage - Anugerah Yuva Abhipraya Nawasena (Black & Gold Luxury Classic)

require_once 'config.php';

$code = $_GET['code'] ?? '';
$to = $_GET['to'] ?? '';

$student = null;
$guestName = '';
$classroom = '';
$isStudent = false;
$hasRsvp = false;
$rsvpStatus = 'Pending';
$companionType = 'none';
$whatsapp = '';
$studentMessage = '';

if (!empty($code)) {
    $stmt = $pdo->prepare("SELECT * FROM students WHERE code = ?");
    $stmt->execute([$code]);
    $student = $stmt->fetch();
    if ($student) {
        $guestName = $student['name'];
        $classroom = $student['classroom'];
        $isStudent = true;
        $rsvpStatus = $student['rsvp_status'];
        $companionType = $student['companion_type'];
        $whatsapp = $student['whatsapp'];
        $studentMessage = $student['message'] ?? '';
        if ($rsvpStatus !== 'Pending') {
            $hasRsvp = true;
        }
    }
} elseif (!empty($to)) {
    $guestName = substr(trim(urldecode($to)), 0, 120);
}

// Fetch all approved/submitted Kesan & Pesan (only visible ones)
$wishesStmt = $pdo->query("SELECT name, classroom, message, created_at FROM students WHERE message IS NOT NULL AND TRIM(message) != '' AND message_visible = 1 ORDER BY id DESC LIMIT 60");
$wishesList = $wishesStmt ? $wishesStmt->fetchAll() : [];

// Read display & event settings
$showKesanPesan = getSetting($pdo, 'show_kesan_pesan', '1');
$eventStartDatetime = getSetting($pdo, 'event_start_datetime', '2026-12-22 08:00:00');
$eventEndTime = getSetting($pdo, 'event_end_time', '12:00');
$eventVenue = getSetting($pdo, 'event_venue', 'SMK Pariwisata Metland School');

$eventDateFormatted = formatIndonesianDate($eventStartDatetime);
$eventTimeFormatted = formatEventTime($eventStartDatetime, $eventEndTime);
$eventTimestamp = strtotime($eventStartDatetime) ?: strtotime('2026-12-22 08:00:00');
$eventCountdownIso = date('Y-m-d\TH:i:s', $eventTimestamp) . '+07:00';

// Fetch last year's gallery items
$galleryStmt = $pdo->query("SELECT * FROM gallery_items ORDER BY sort_order ASC, id DESC");
$galleryItems = $galleryStmt ? $galleryStmt->fetchAll() : [];
?>
<!DOCTYPE html>
<html class="dark" lang="id">
<head>
  <meta charset="utf-8" />
  <meta content="width=device-width, initial-scale=1.0" name="viewport" />
  <title>Anugerah Yuva Abhipraya Nawasena | SMK Pariwisata Metland School</title>
  <meta content="Undangan resmi Anugerah Yuva Abhipraya Nawasena — malam penghargaan siswa-siswi berprestasi SMK Pariwisata Metland School." name="description" />
  <link rel="icon" href="img/metschoo/Metschoo.png">
  <style>
    @layer base {
      html {
        scroll-behavior: smooth;
      }
      html, body {
        margin: 0;
        padding: 0;
      }
      body {
        overscroll-behavior: none;
        background-color: #0B0B0B;
        color: #F5F5F5;
      }
      main > :first-child {
        margin-top: 0 !important;
      }
      main > :last-child {
        margin-bottom: 0 !important;
      }
    }
    ::-webkit-scrollbar {
      display: none;
    }
    .custom-scrollbar::-webkit-scrollbar {
      display: block;
      width: 6px;
      height: 6px;
    }
    .custom-scrollbar::-webkit-scrollbar-track {
      background: rgba(11, 11, 11, 0.8);
      border-radius: 9999px;
    }
    .custom-scrollbar::-webkit-scrollbar-thumb {
      background: rgba(212, 175, 55, 0.4);
      border-radius: 9999px;
    }
    .custom-scrollbar::-webkit-scrollbar-thumb:hover {
      background: rgba(212, 175, 55, 0.7);
    }
  </style>

  <!-- Keyframe Animations -->
  <style>
    @keyframes spin-slow {
      from { transform: rotate(0deg); }
      to { transform: rotate(360deg); }
    }
    .animate-spin-slow {
      animation: spin-slow 8s linear infinite;
    }
  </style>

  <!-- Google Fonts & Icons -->
  <link href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400;1,600&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet" />

  <!-- Tailwind CSS -->
  <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>

  <!-- html2canvas & qrcodejs CDNs -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>

  <script id="tailwind-config">
    tailwind.config = {
      darkMode: "class",
      theme: {
        extend: {
          "colors": {
            "background": "#0B0B0B",
            "surface": "#161616",
            "surface-dim": "#0B0B0B",
            "surface-bright": "#2C2C2C",
            "surface-variant": "#2C2C2C",
            "surface-container-lowest": "#0B0B0B",
            "surface-container-low": "#141414",
            "surface-container": "#1C1C1C",
            "surface-container-high": "#2C2C2C",
            "surface-container-highest": "#363636",
            "primary": "#D4AF37",
            "primary-container": "#D4AF37",
            "primary-fixed": "#F3DF99",
            "primary-fixed-dim": "#E5C76B",
            "secondary": "#D4AF37",
            "secondary-container": "#A88928",
            "secondary-fixed": "#F3DF99",
            "secondary-fixed-dim": "#E5C76B",
            "tertiary": "#E5E5E5",
            "tertiary-container": "#2C2C2C",
            "on-background": "#F5F5F5",
            "on-surface": "#F5F5F5",
            "on-surface-variant": "#B8B8B8",
            "on-primary": "#0B0B0B",
            "on-primary-container": "#0B0B0B",
            "on-primary-fixed": "#0B0B0B",
            "on-primary-fixed-variant": "#0B0B0B",
            "on-secondary": "#0B0B0B",
            "on-secondary-container": "#F5F5F5",
            "on-secondary-fixed": "#0B0B0B",
            "on-secondary-fixed-variant": "#0B0B0B",
            "on-tertiary": "#0B0B0B",
            "on-tertiary-container": "#F5F5F5",
            "outline": "#D4AF37",
            "outline-variant": "#2C2C2C",
            "surface-tint": "#D4AF37",
            "inverse-surface": "#F5F5F5",
            "inverse-on-surface": "#0B0B0B",
            "inverse-primary": "#A88928",
            "error": "#ffb4ab",
            "error-container": "#93000a",
            "on-error": "#690005",
            "on-error-container": "#ffdad6"
          },
          "borderRadius": {
            "DEFAULT": "1rem",
            "lg": "2rem",
            "xl": "3rem",
            "full": "9999px"
          },
          "spacing": {
            "gutter": "24px",
            "unit": "8px",
            "margin-mobile": "20px",
            "container-max": "1200px",
            "margin-desktop": "64px"
          },
          "fontFamily": {
            "label-md": ["Plus Jakarta Sans"],
            "headline-lg": ["Playfair Display"],
            "headline-md": ["Playfair Display"],
            "body-lg": ["Plus Jakarta Sans"],
            "headline-xl": ["Playfair Display"],
            "body-md": ["Plus Jakarta Sans"],
            "headline-lg-mobile": ["Playfair Display"],
            "script": ["Great Vibes", "cursive"]
          },
          "fontSize": {
            "label-md": [
              "14px",
              {
                "lineHeight": "1.2",
                "letterSpacing": "0.05em",
                "fontWeight": "600"
              }
            ],
            "headline-lg": [
              "32px",
              {
                "lineHeight": "1.3",
                "fontWeight": "700"
              }
            ],
            "headline-md": [
              "24px",
              {
                "lineHeight": "1.4",
                "fontWeight": "600"
              }
            ],
            "body-lg": [
              "18px",
              {
                "lineHeight": "1.6",
                "fontWeight": "400"
              }
            ],
            "headline-xl": [
              "48px",
              {
                "lineHeight": "1.2",
                "letterSpacing": "-0.02em",
                "fontWeight": "700"
              }
            ],
            "body-md": [
              "16px",
              {
                "lineHeight": "1.6",
                "fontWeight": "400"
              }
            ],
            "headline-lg-mobile": [
              "28px",
              {
                "lineHeight": "1.3",
                "fontWeight": "700"
              }
            ]
          }
        }
      }
    }
  </script>
</head>
<body class="bg-background font-body-md text-on-background relative overflow-x-hidden selection:bg-primary selection:text-on-primary">

  <!-- Welcome Envelope / Opening Overlay -->
  <div id="envelope-overlay" class="fixed inset-0 z-[9999] flex items-center justify-center bg-[#0B0B0B] transition-all duration-1000 ease-in-out p-3 sm:p-6 md:p-8">
    <!-- Outer gold border layout -->
    <div class="absolute inset-2 sm:inset-4 md:inset-8 border border-[#D4AF37]/30 rounded-[1.5rem] sm:rounded-[2rem] pointer-events-none z-10"></div>

    <!-- Inner framed backdrop with bespoke Black & Gold luxury artwork -->
    <div class="absolute inset-3 sm:inset-6 md:inset-10 rounded-[1.3rem] sm:rounded-[1.8rem] overflow-hidden border border-[#D4AF37]/20 z-0 bg-gradient-to-b from-[#161616] via-[#0F0F0F] to-[#0B0B0B]">
      <!-- Subtle Gala Spotlight Glow -->
      <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_top,rgba(212,175,55,0.16)_0%,rgba(212,175,55,0.04)_45%,transparent_72%)] pointer-events-none"></div>
      <!-- Mobile 9:16 Portrait Artwork (Seamless Blend) -->
      <div class="sm:hidden absolute inset-0 bg-cover bg-center opacity-90 mix-blend-lighten pointer-events-none" style="background-image: url('img/yan-invitation-bg-mobile.png?v=2')"></div>
      <!-- Desktop/Tablet 16:9 Landscape Artwork (Seamless Blend) -->
      <div class="hidden sm:block absolute inset-0 bg-cover bg-center opacity-80 mix-blend-lighten pointer-events-none" style="background-image: url('img/yan-invitation-bg.png')"></div>
      <!-- Corner L-Brackets -->
      <span class="absolute top-4 left-4 sm:top-5 sm:left-5 w-4 h-4 sm:w-5 sm:h-5 border-t border-l border-[#D4AF37]/55 pointer-events-none"></span>
      <span class="absolute top-4 right-4 sm:top-5 sm:right-5 w-4 h-4 sm:w-5 sm:h-5 border-t border-r border-[#D4AF37]/55 pointer-events-none"></span>
      <span class="absolute bottom-4 left-4 sm:bottom-5 sm:left-5 w-4 h-4 sm:w-5 sm:h-5 border-b border-l border-[#D4AF37]/55 pointer-events-none"></span>
      <span class="absolute bottom-4 right-4 sm:bottom-5 sm:right-5 w-4 h-4 sm:w-5 sm:h-5 border-b border-r border-[#D4AF37]/55 pointer-events-none"></span>
    </div>

    <!-- Center Content -->
    <div class="relative z-20 flex flex-col items-center text-center max-w-2xl px-4 md:px-6 max-h-[90%] overflow-y-auto py-4">

      <!-- Top Undangan Resmi Crest -->
      <div class="flex items-center justify-center gap-3 w-full max-w-[230px] mb-4 shrink-0">
        <span class="flex-1 h-[1px] bg-gradient-to-r from-transparent to-[#D4AF37]/60"></span>
        <span class="text-[9px] sm:text-[10px] tracking-[0.26em] text-[#D4AF37] uppercase font-semibold whitespace-nowrap">◆ Undangan Resmi ◆</span>
        <span class="flex-1 h-[1px] bg-gradient-to-l from-transparent to-[#D4AF37]/60"></span>
      </div>

      <!-- Pill Badge: Logo & School Name -->
      <div class="inline-flex items-center gap-3 px-3.5 py-1.5 sm:px-4 sm:py-2 bg-[#161616]/85 border border-[#D4AF37]/35 rounded-full backdrop-blur-md mb-4 sm:mb-5 shrink-0">
        <img alt="SMK Pariwisata Metland School Logo" class="h-5 sm:h-6 w-auto object-contain" src="img/metschoo/Metschoo.png" />
        <span class="text-[9px] sm:text-xs font-semibold tracking-[0.18em] text-[#F5F5F5] uppercase font-sans">SMK Pariwisata Metland School</span>
      </div>

      <!-- Award / Event Titles -->
      <span class="font-script text-3xl sm:text-5xl text-[#D4AF37] leading-none mb-1 shrink-0">Anugerah</span>
      <h2 class="text-[#F5F5F5] text-lg sm:text-3xl md:text-4xl font-headline-lg tracking-[0.12em] uppercase mb-1.5 shrink-0 drop-shadow-[0_2px_12px_rgba(0,0,0,0.85)]">Yuva Abhipraya Nawasena</h2>
      <p class="text-[#D4AF37]/90 text-[10px] sm:text-xs tracking-[0.22em] uppercase mb-3 sm:mb-4 shrink-0">Penghargaan Siswa-Siswi Berprestasi</p>
      <p class="text-[#B8B8B8] text-[10px] sm:text-xs tracking-[0.15em] uppercase mb-4 sm:mb-5 shrink-0">
        <?= htmlspecialchars($eventDateFormatted) ?> &bull; <?= htmlspecialchars($eventVenue) ?>
      </p>

      <!-- Divider -->
      <div class="w-20 h-[1px] bg-gradient-to-r from-transparent via-[#D4AF37] to-transparent mb-4 sm:mb-6 shrink-0"></div>

      <!-- Guest Details -->
      <span class="text-[#B8B8B8] text-[9px] sm:text-[10px] md:text-xs tracking-[0.22em] uppercase mb-2 block shrink-0">Kepada Yth.</span>

      <h1 class="text-xl sm:text-3xl md:text-5xl font-bold font-headline-xl text-[#F5F5F5] leading-tight mb-3 sm:mb-4 tracking-wide uppercase drop-shadow-[0_4px_16px_rgba(0,0,0,0.9)]">
        <?= !empty($guestName) ? htmlspecialchars($guestName) : 'Tamu Undangan' ?>
      </h1>

      <?php if (!empty($classroom)): ?>
        <span class="inline-block px-3.5 py-1 sm:px-4 border border-[#D4AF37]/40 text-[#D4AF37] text-[10px] sm:text-xs font-semibold rounded-full tracking-[0.15em] uppercase bg-[#161616]/85 mb-6 sm:mb-7 shrink-0">
          <?= htmlspecialchars($classroom) ?>
        </span>
      <?php else: ?>
        <span class="inline-block px-3.5 py-1 sm:px-4 border border-[#D4AF37]/40 text-[#D4AF37] text-[10px] sm:text-xs font-semibold rounded-full tracking-[0.15em] uppercase bg-[#161616]/85 mb-6 sm:mb-7 shrink-0">
          Tamu Kehormatan
        </span>
      <?php endif; ?>

      <!-- Open Button -->
      <button id="btn-open-invitation" class="inline-flex items-center gap-3 bg-[#D4AF37] text-[#0B0B0B] px-6 py-2.5 sm:px-8 sm:py-3 rounded-full font-label-md text-label-md hover:bg-[#E5C76B] transition-all duration-300 shadow-[0_0_15px_rgba(212,175,55,0.4)] hover:shadow-[0_0_20px_rgba(212,175,55,0.6)] transform hover:-translate-y-1 shrink-0">
        <span class="material-symbols-outlined text-[18px] sm:text-[20px]">mail</span>
        BUKA UNDANGAN
      </button>

    </div>
  </div>

  <!-- Background Music Audio Tag -->
  <audio id="bg-music" src="metschool-song.mpeg" loop></audio>

  <!-- Floating Audio Control Button -->
  <button id="btn-audio-control" class="fixed bottom-5 right-5 z-40 w-11 h-11 rounded-full bg-[#161616]/90 border border-[#D4AF37]/40 backdrop-blur-md flex items-center justify-center text-[#D4AF37] shadow-lg hover:bg-[#2C2C2C] hover:border-[#D4AF37] transition-all duration-300 hidden" aria-label="Kontrol Audio">
    <span id="audio-pulse" class="absolute inset-0 rounded-full border border-[#D4AF37]/40 animate-ping opacity-40 pointer-events-none hidden"></span>
    <span id="audio-icon" class="material-symbols-outlined text-[22px] relative z-10">volume_up</span>
  </button>

  <!-- Subtle radial gold glow & global floating gold particles -->
  <div class="fixed inset-0 pointer-events-none z-0 overflow-hidden">
    <div class="absolute top-[-10%] left-[20%] w-[550px] h-[550px] rounded-full bg-[#D4AF37]/[0.06] blur-[150px]"></div>
    <div class="absolute bottom-[15%] right-[-10%] w-[450px] h-[450px] rounded-full bg-[#D4AF37]/[0.04] blur-[130px]"></div>
  </div>
  <canvas id="bg-particles" class="fixed inset-0 w-full h-full pointer-events-none z-[1]"></canvas>

  <!-- Header -->
  <header id="main-navbar" class="fixed top-0 w-full z-[60] bg-[#0B0B0B]/85 backdrop-blur-2xl border-b border-[#2C2C2C] transition-all duration-300 -translate-y-full opacity-0 pointer-events-none">
    <div class="h-20 max-w-container-max mx-auto px-margin-mobile lg:px-margin-desktop flex items-center justify-between">
      <div class="flex items-center gap-3">
        <img alt="Logo SMK Pariwisata Metland School" class="h-10 w-auto object-contain" src="img/metschoo/Metschoo.png" />
        <div class="flex flex-col leading-tight">
          <span class="font-headline-md text-[#F5F5F5] text-xs sm:text-sm font-bold tracking-wider uppercase">Yuva Abhipraya Nawasena</span>
          <span class="text-[9px] sm:text-[10px] text-[#D4AF37] tracking-[0.15em] uppercase font-medium">SMK Pariwisata Metland School</span>
        </div>
      </div>
      <nav class="hidden md:flex items-center gap-margin-mobile lg:gap-gutter" data-active-classes="text-primary font-bold">
        <a aria-current="page" class="transition-colors duration-300 text-primary font-bold" href="#">Acara</a>
        <a class="text-label-md font-label-md text-on-surface-variant hover:text-primary transition-colors duration-300" href="#makna">Makna</a>
        <a class="text-label-md font-label-md text-on-surface-variant hover:text-primary transition-colors duration-300" href="#jadwal">Jadwal</a>
        <?php if ($showKesanPesan == '1'): ?>
        <a class="text-label-md font-label-md text-on-surface-variant hover:text-primary transition-colors duration-300" href="#kesan-pesan">Kesan &amp; Pesan</a>
        <?php endif; ?>
        <a class="text-label-md font-label-md text-on-surface-variant hover:text-primary transition-colors duration-300" href="#galeri">Galeri</a>
        <?php if (!empty($code)): ?>
        <a class="text-label-md font-label-md text-on-surface-variant hover:text-primary transition-colors duration-300" href="#rsvp">RSVP</a>
        <?php endif; ?>
      </nav>
      <div class="flex items-center gap-gutter">
        <?php if (!empty($code)): ?>
        <a href="#rsvp" class="hidden lg:flex items-center bg-[#D4AF37] text-[#0B0B0B] px-6 py-2 rounded-full font-label-md text-label-md hover:bg-[#E5C76B] transition-all shadow-[0_0_15px_rgba(212,175,55,0.25)]">
          Konfirmasi Kehadiran
        </a>
        <?php endif; ?>
        <!-- Mobile hamburger menu button -->
        <button class="md:hidden w-10 h-10 flex flex-col items-center justify-center gap-1.5 rounded-full bg-[#2C2C2C] border border-[#D4AF37]/30 text-[#D4AF37] focus:outline-none" id="hamburger" aria-label="Menu">
          <span class="w-5 h-0.5 bg-[#D4AF37] transition-all duration-300 origin-center" id="line1"></span>
          <span class="w-5 h-0.5 bg-[#D4AF37] transition-all duration-300" id="line2"></span>
          <span class="w-3 h-0.5 bg-[#D4AF37] transition-all duration-300 self-start ml-2.5" id="line3"></span>
        </button>
      </div>
    </div>
  </header>

  <!-- Mobile Menu Drawer -->
  <div id="mobile-menu" class="hidden fixed top-20 left-0 w-full z-[55] bg-[#0B0B0B]/95 backdrop-blur-3xl border-b border-[#2C2C2C] transition-all duration-300 ease-in-out md:hidden shadow-lg">
    <div class="px-6 py-8 flex flex-col gap-4">
      <a class="text-lg font-bold text-[#D4AF37] hover:text-[#E5C76B] border-b border-[#2C2C2C] pb-2" href="#" onclick="toggleMobileMenu()">Acara</a>
      <a class="text-lg font-bold text-[#F5F5F5] hover:text-[#D4AF37] border-b border-[#2C2C2C] pb-2" href="#makna" onclick="toggleMobileMenu()">Makna Acara</a>
      <a class="text-lg font-bold text-[#F5F5F5] hover:text-[#D4AF37] border-b border-[#2C2C2C] pb-2" href="#jadwal" onclick="toggleMobileMenu()">Jadwal</a>
      <?php if ($showKesanPesan == '1'): ?>
      <a class="text-lg font-bold text-[#F5F5F5] hover:text-[#D4AF37] border-b border-[#2C2C2C] pb-2" href="#kesan-pesan" onclick="toggleMobileMenu()">Kesan &amp; Pesan</a>
      <?php endif; ?>
      <a class="text-lg font-bold text-[#F5F5F5] hover:text-[#D4AF37] border-b border-[#2C2C2C] pb-2" href="#galeri" onclick="toggleMobileMenu()">Galeri Tahun Lalu</a>
      <?php if (!empty($code)): ?>
      <a class="text-lg font-bold text-[#F5F5F5] hover:text-[#D4AF37] border-b border-[#2C2C2C] pb-2" href="#rsvp" onclick="toggleMobileMenu()">RSVP</a>
      <a href="#rsvp" class="mt-4 flex items-center justify-center bg-[#D4AF37] text-[#0B0B0B] py-3 rounded-full font-label-md text-label-md shadow-[0_0_15px_rgba(212,175,55,0.25)]" onclick="toggleMobileMenu()">
        Konfirmasi Kehadiran
      </a>
      <?php endif; ?>
    </div>
  </div>

  <!-- Main Content -->
  <main class="w-full pt-5 bg-transparent relative z-10">
    <div class="flex flex-col w-full font-body-md text-[#F5F5F5] relative overflow-hidden">

      <!-- ===== HERO SECTION ===== -->
      <section class="relative w-full max-w-container-max mx-auto px-margin-mobile lg:px-margin-desktop pt-6 sm:pt-12 pb-16 z-10 flex flex-col items-center mt-2 sm:mt-8">

        <!-- Editorial Gala Invitation Frame -->
        <div id="hero-card" class="relative w-full rounded-[2rem] sm:rounded-[2.5rem] overflow-hidden shadow-[0_24px_70px_rgba(0,0,0,0.85)] bg-gradient-to-b from-[#161616] via-[#0F0F0F] to-[#0B0B0B] border border-[#D4AF37]/30 px-4 sm:px-10 md:px-14 pt-10 pb-20 sm:pt-14 sm:pb-24 text-center">

          <!-- Luxury Gala Spotlight & Ambient Light Beams (No Background Photo) -->
          <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_top,rgba(212,175,55,0.18)_0%,rgba(212,175,55,0.05)_42%,transparent_72%)] pointer-events-none"></div>
          <div class="absolute inset-0 bg-[radial-gradient(circle_at_center,rgba(212,175,55,0.08)_0%,transparent_58%)] pointer-events-none"></div>
          <div class="absolute -top-24 left-1/2 -translate-x-1/2 w-[520px] h-[320px] bg-[conic-gradient(from_180deg_at_50%_0%,transparent_145deg,rgba(212,175,55,0.10)_180deg,transparent_215deg)] blur-xl pointer-events-none"></div>

          <!-- Bespoke Black & Gold Luxury Laurel Artwork Overlay -->
          <div class="sm:hidden absolute inset-0 bg-cover bg-center opacity-75 mix-blend-lighten pointer-events-none" style="background-image: url('img/yan-invitation-bg-mobile.png?v=2')"></div>
          <div class="hidden sm:block absolute inset-0 bg-cover bg-center opacity-65 mix-blend-lighten pointer-events-none" style="background-image: url('img/yan-invitation-bg.png')"></div>

          <!-- Floating Gold Dust Particles Canvas -->
          <canvas id="hero-particles" class="absolute inset-0 w-full h-full pointer-events-none z-[5]"></canvas>

          <!-- Inner Architectural Hairline Frame + Corner L-Brackets -->
          <div class="absolute inset-3 sm:inset-4 rounded-[1.5rem] sm:rounded-[1.8rem] border border-[#D4AF37]/15 pointer-events-none"></div>

          <!-- Desktop Editorial Margin Notes -->
          <div class="hidden lg:block absolute left-12 top-1/2 -translate-y-1/2 text-[10px] tracking-[0.25em] text-[#B8B8B8]/55 uppercase leading-loose text-left pointer-events-none select-none">
            PRESTASI<br/>DEDIKASI<br/>KARAKTER<br/>MASA DEPAN
          </div>
          <div class="hidden lg:block absolute right-12 top-1/2 -translate-y-1/2 font-script text-2xl text-[#D4AF37]/45 -rotate-6 text-right leading-tight pointer-events-none select-none">
            Malam<br/>Penganugerahan
          </div>

          <div class="relative z-10 flex flex-col items-center gap-3.5 sm:gap-4 max-w-2xl mx-auto">

            <!-- Top Undangan Resmi Crest Line -->
            <div class="flex items-center justify-center gap-3 w-full max-w-xs">
              <span class="flex-1 h-[1px] bg-gradient-to-r from-transparent to-[#D4AF37]/50"></span>
              <span class="text-[10px] tracking-[0.26em] text-[#D4AF37] uppercase font-semibold whitespace-nowrap">◆ Undangan Resmi ◆</span>
              <span class="flex-1 h-[1px] bg-gradient-to-l from-transparent to-[#D4AF37]/50"></span>
            </div>

            <!-- Formal Invitation Intro & Guest Name -->
            <div class="space-y-1.5 mt-1">
              <p class="text-[10px] sm:text-xs tracking-[0.24em] text-[#D4AF37] uppercase font-semibold">
                SMK Pariwisata Metland School
              </p>
              <p class="text-xs sm:text-sm text-[#B8B8B8]">
                Dengan hormat, kami mengundang
              </p>
              <?php if (!empty($guestName)): ?>
                <p class="inline-block px-4 py-1 border-b border-[#D4AF37]/45 text-sm sm:text-base font-semibold tracking-[0.14em] text-[#F5F5F5] uppercase">
                  <?= htmlspecialchars($guestName) ?>
                </p>
              <?php else: ?>
                <p class="inline-block px-4 py-1 border-b border-[#D4AF37]/45 text-sm sm:text-base font-semibold tracking-[0.14em] text-[#F5F5F5] uppercase">
                  Bapak / Ibu / Tamu Kehormatan
                </p>
              <?php endif; ?>
              <p class="text-[11px] sm:text-xs text-[#B8B8B8] tracking-[0.12em] uppercase pt-0.5">
                untuk menghadiri
              </p>
            </div>

            <!-- Main Event Title Lockup -->
            <h1 class="leading-tight mt-1">
              <span class="block font-script text-3xl sm:text-5xl text-[#D4AF37] font-normal normal-case mb-1">Anugerah</span>
              <span class="block font-headline-xl text-2xl sm:text-5xl lg:text-6xl text-[#F5F5F5] tracking-[0.06em] uppercase leading-[1.15] drop-shadow-[0_4px_24px_rgba(212,175,55,0.2)]">
                YUVA ABHIPRAYA NAWASENA
              </span>
            </h1>

            <p class="text-[10px] sm:text-xs tracking-[0.26em] text-[#D4AF37]/90 uppercase font-medium">
              Penghargaan Siswa-Siswi Berprestasi
            </p>

            <!-- Editorial Date & Venue Block -->
            <div class="w-full max-w-md pt-0 pb-0">
              <div class="flex items-center justify-center gap-3 mb-3">
                <span class="w-12 h-[1px] bg-[#D4AF37]/45"></span>
                <span class="text-[#D4AF37] text-[10px]">◆</span>
                <span class="w-12 h-[1px] bg-[#D4AF37]/45"></span>
              </div>
            </div>

            <!-- Balanced CTA Buttons (1-Row Compact on Mobile) -->
            <div class="flex flex-row flex-nowrap items-center justify-center gap-2 sm:gap-4 w-full mt-3">
              <?php if (!empty($code)): ?>
              <a href="#rsvp" class="px-3.5 py-2.5 sm:px-7 sm:py-3 rounded-full bg-[#D4AF37] text-[#0B0B0B] font-bold font-label-md text-[10px] sm:text-xs tracking-wide sm:tracking-wider uppercase whitespace-nowrap hover:bg-[#E5C76B] shadow-[0_0_20px_rgba(212,175,55,0.28)] transition-all duration-300 transform hover:-translate-y-0.5 inline-flex items-center justify-center gap-1 sm:gap-2">
                <span>Konfirmasi Kehadiran</span>
                <span class="material-symbols-outlined text-sm sm:text-base">chevron_right</span>
              </a>
              <?php endif; ?>
              <a href="#jadwal" class="px-3.5 py-2.5 sm:px-7 sm:py-3 rounded-full border border-[#D4AF37]/40 bg-[#0B0B0B]/60 backdrop-blur-sm text-[#F5F5F5] font-label-md text-[10px] sm:text-xs tracking-wide sm:tracking-wider uppercase whitespace-nowrap hover:bg-[#D4AF37]/10 hover:text-[#D4AF37] transition-all duration-300 inline-flex items-center justify-center gap-1 sm:gap-2">
                <span>Lihat Jadwal</span>
                <span class="material-symbols-outlined text-sm sm:text-base">arrow_downward</span>
              </a>
            </div>
          </div>
        </div>

        <!-- Countdown Bar -->
        <div class="w-[92%] sm:w-[78%] max-w-3xl mx-auto -mt-10 relative z-20 bg-[#1A1A1A]/95 backdrop-blur-xl border border-[#D4AF37]/30 rounded-2xl px-3 py-4 sm:px-6 sm:py-5 shadow-[0_12px_40px_rgba(0,0,0,0.7)]">
          <div id="countdown-grid" class="grid grid-cols-4 divide-x divide-[#D4AF37]/15 text-center">
            <div class="flex flex-col items-center px-1">
              <span class="text-2xl sm:text-4xl font-bold font-headline-lg text-[#D4AF37] tabular-nums leading-none mb-1.5" id="days">00</span>
              <span class="text-[9px] sm:text-[11px] font-semibold text-[#B8B8B8] uppercase tracking-[0.18em]">Hari</span>
            </div>
            <div class="flex flex-col items-center px-1">
              <span class="text-2xl sm:text-4xl font-bold font-headline-lg text-[#D4AF37] tabular-nums leading-none mb-1.5" id="hours">00</span>
              <span class="text-[9px] sm:text-[11px] font-semibold text-[#B8B8B8] uppercase tracking-[0.18em]">Jam</span>
            </div>
            <div class="flex flex-col items-center px-1">
              <span class="text-2xl sm:text-4xl font-bold font-headline-lg text-[#D4AF37] tabular-nums leading-none mb-1.5" id="minutes">00</span>
              <span class="text-[9px] sm:text-[11px] font-semibold text-[#B8B8B8] uppercase tracking-[0.18em]">Menit</span>
            </div>
            <div class="flex flex-col items-center px-1">
              <span class="text-2xl sm:text-4xl font-bold font-headline-lg text-[#D4AF37] tabular-nums leading-none mb-1.5" id="seconds">00</span>
              <span class="text-[9px] sm:text-[11px] font-semibold text-[#B8B8B8] uppercase tracking-[0.18em]">Detik</span>
            </div>
          </div>
          <p id="countdown-status" class="hidden text-center text-xs text-[#D4AF37] font-semibold uppercase tracking-widest mt-3 pt-3 border-t border-[#D4AF37]/15">
            Acara Telah Dimulai
          </p>
        </div>

        <!-- Minimal 4-Column Invitation Highlights Strip -->
        <div class="mt-8 sm:mt-10 w-full max-w-4xl mx-auto grid grid-cols-2 md:grid-cols-4 gap-y-6 md:gap-y-0 md:divide-x divide-[#D4AF37]/20 py-4 border-b border-[#2C2C2C] text-center">
          <div class="flex flex-col items-center px-3">
            <span class="material-symbols-outlined text-[#D4AF37] text-xl mb-1.5">calendar_today</span>
            <span class="text-[10px] tracking-[0.2em] text-[#D4AF37] uppercase font-semibold">Tanggal</span>
            <span class="text-xs sm:text-sm text-[#F5F5F5] mt-1 font-medium"><?= htmlspecialchars($eventDateFormatted) ?></span>
          </div>
          <div class="flex flex-col items-center px-3">
            <span class="material-symbols-outlined text-[#D4AF37] text-xl mb-1.5">schedule</span>
            <span class="text-[10px] tracking-[0.2em] text-[#D4AF37] uppercase font-semibold">Waktu Mulai</span>
            <span class="text-xs sm:text-sm text-[#F5F5F5] mt-1 font-medium"><?= htmlspecialchars($eventTimeFormatted) ?></span>
          </div>
          <div class="flex flex-col items-center px-3">
            <span class="material-symbols-outlined text-[#D4AF37] text-xl mb-1.5">location_on</span>
            <span class="text-[10px] tracking-[0.2em] text-[#D4AF37] uppercase font-semibold">Lokasi</span>
            <span class="text-xs sm:text-sm text-[#F5F5F5] mt-1 font-medium"><?= htmlspecialchars($eventVenue) ?></span>
          </div>
          <div class="flex flex-col items-center px-3">
            <span class="material-symbols-outlined text-[#D4AF37] text-xl mb-1.5">workspace_premium</span>
            <span class="text-[10px] tracking-[0.2em] text-[#D4AF37] uppercase font-semibold">Undangan</span>
            <span class="text-xs sm:text-sm text-[#F5F5F5] mt-1 font-medium"><?= !empty($classroom) ? htmlspecialchars($classroom) : 'Tamu Kehormatan' ?></span>
          </div>
        </div>
      </section>

      <!-- ===== SAMBUTAN KEPALA SEKOLAH ===== -->
      <section class="w-full max-w-container-max mx-auto px-margin-mobile lg:px-margin-desktop pb-24 relative z-10">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
          <div class="lg:col-span-5 relative group">
            <div class="absolute inset-0 bg-[#D4AF37]/10 blur-3xl rounded-full transform scale-90 group-hover:scale-100 transition-transform duration-700"></div>
            <div class="relative w-full aspect-[4/5] rounded-[2rem] p-1 bg-gradient-to-br from-[#D4AF37]/50 via-[#2C2C2C] to-[#D4AF37]/15">
              <div class="w-full h-full rounded-[1.8rem] overflow-hidden bg-[#161616] relative">
                <img alt="Kepala Sekolah Dr. Darmawan Sunarja, Drs., MM.Par"
                    class="w-full h-full object-cover object-top transition-all duration-700 group-hover:scale-105"
                    src="img/gcp/darmawan.jpeg"
                />
                <div class="absolute inset-0 bg-gradient-to-t from-[#0B0B0B] via-[#0B0B0B]/20 to-transparent opacity-90"></div>
                <div class="absolute bottom-6 left-6 right-6">
                  <div class="h-[1px] w-full bg-gradient-to-r from-[#D4AF37] to-transparent mb-4"></div>
                  <p class="font-headline-md text-[#D4AF37] mb-1">Dr. Darmawan Sunarja, Drs., MM.Par</p>
                  <p class="font-label-md text-[#F5F5F5]/80 tracking-widest text-xs">KEPALA SMK PARIWISATA METLAND SCHOOL</p>
                </div>
              </div>
            </div>
          </div>
          <div class="lg:col-span-7 flex flex-col gap-8">
            <div class="flex items-center gap-4">
              <div class="w-12 h-[1px] bg-[#D4AF37]"></div>
              <span class="font-label-md text-[#D4AF37] uppercase tracking-widest">Sambutan Kepala Sekolah</span>
            </div>
            <h2 class="font-headline-xl text-[#F5F5F5] leading-tight">
              Apresiasi Prestasi,<br/>
              <span class="text-[#D4AF37] italic">Mewujudkan Masa Depan</span>
            </h2>
            <div class="relative">
              <span class="absolute -top-10 -left-4 font-headline-xl text-[110px] text-[#2C2C2C] leading-none pointer-events-none select-none">&ldquo;</span>
              <p class="font-body-lg text-[#B8B8B8] leading-relaxed text-justify relative z-10">
                Dengan penuh rasa syukur dan bangga, kami mempersembahkan Anugerah <strong class="text-[#F5F5F5]">Yuva Abhipraya Nawasena</strong> sebagai bentuk penghormatan atas dedikasi dan capaian terbaik putra-putri SMK Pariwisata Metland School.
              </p>
            </div>
            <div class="relative">
              <p class="font-body-lg text-[#B8B8B8] leading-relaxed text-justify">
                Di balik setiap prestasi yang diraih hari ini, ada peran besar orang tua yang senantiasa mendoakan dan para pendidik yang membimbing tanpa lelah. Mari kita terus jaga semangat ini demi mengantarkan mereka meraih cita-cita terbaiknya.
              </p>
            </div>
          </div>
        </div>
      </section>

      <!-- ===== MAKNA ACARA ===== -->
      <section class="w-full bg-[#121212]/70 py-24 relative border-y border-[#2C2C2C] overflow-hidden" id="makna">
        <div class="max-w-container-max mx-auto px-margin-mobile lg:px-margin-desktop relative z-10 flex flex-col items-center">

          <!-- Section Title Header -->
          <div class="text-center mb-16 max-w-2xl mx-auto">
            <span class="inline-flex items-center gap-2 px-4 py-1 bg-[#2C2C2C] border border-[#D4AF37]/30 text-[#D4AF37] text-xs font-semibold rounded-full tracking-[0.2em] uppercase mb-4">
              Makna Acara
            </span>
            <h2 class="font-headline-xl text-[#F5F5F5] text-3xl md:text-5xl font-bold tracking-wide leading-tight">
              Yuva Abhipraya <span class="text-[#D4AF37]">Nawasena</span>
            </h2>
            <div class="w-24 h-[1px] bg-gradient-to-r from-transparent via-[#D4AF37]/60 to-transparent mx-auto mt-6"></div>
          </div>

          <!-- Twin Luxury Cards -->
          <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 w-full items-stretch mb-10">

            <!-- Card 1: Yuva Abhipraya Nawasena -->
            <div class="bg-[#0B0B0B] border border-[#D4AF37]/25 rounded-[2rem] p-6 sm:p-8 shadow-2xl flex flex-col justify-between gap-6 hover:border-[#D4AF37]/50 transition-all duration-300">
              <div>
                <div class="inline-flex items-center gap-2.5 bg-[#2C2C2C] px-4 py-2 rounded-xl border border-[#D4AF37]/20 mb-6">
                  <span class="material-symbols-outlined text-[#D4AF37]">workspace_premium</span>
                  <span class="text-xs font-bold uppercase tracking-widest text-[#D4AF37]">Penghargaan Siswa Berprestasi</span>
                </div>
                <h3 class="font-headline-lg text-[#F5F5F5] mb-3">Anugerah Yuva Abhipraya Nawasena</h3>
                <p class="font-body-md text-[#B8B8B8] text-sm leading-relaxed mb-6">
                  Penghargaan kehormatan bagi siswa-siswi berprestasi SMK Pariwisata Metland School yang telah mengharumkan nama sekolah dengan ketekunan, etos kerja, dan prestasi gemilang.
                </p>
              </div>
              <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="bg-[#1C1C1C] border border-[#2C2C2C] rounded-l p-4">
                  <span class="text-xs font-bold uppercase tracking-wider text-[#D4AF37] block mb-1">Yuva</span>
                  <p class="text-xs text-[#B8B8B8]">Generasi muda penuh energi, talenta, dan semangat berkarya.</p>
                </div>
                <div class="bg-[#1C1C1C] border border-[#2C2C2C] rounded-l p-4">
                  <span class="text-xs font-bold uppercase tracking-wider text-[#D4AF37] block mb-1">Abhipraya</span>
                  <p class="text-xs text-[#B8B8B8]">Cita-cita luhur, tekad kuat, dan harapan yang melampaui batas.</p>
                </div>
                <div class="bg-[#1C1C1C] border border-[#2C2C2C] rounded-l p-4">
                  <span class="text-xs font-bold uppercase tracking-wider text-[#D4AF37] block mb-1">Nawasena</span>
                  <p class="text-xs text-[#B8B8B8]">Masa depan yang cerah, unggul, dan penuh keberkahan.</p>
                </div>
              </div>
            </div>

            <!-- Card 2: Sinergi Sekolah & Orang Tua -->
            <div class="bg-[#0B0B0B] border border-[#D4AF37]/25 rounded-[2rem] p-6 sm:p-8 shadow-2xl flex flex-col justify-between gap-6 hover:border-[#D4AF37]/50 transition-all duration-300">
              <div>
                <div class="inline-flex items-center gap-2.5 bg-[#2C2C2C] px-4 py-2 rounded-xl border border-[#D4AF37]/20 mb-6">
                  <span class="material-symbols-outlined text-[#D4AF37]">handshake</span>
                  <span class="text-xs font-bold uppercase tracking-widest text-[#D4AF37]">Kolaborasi &amp; Apresiasi Prestasi</span>
                </div>
                <h3 class="font-headline-lg text-[#F5F5F5] mb-3">Sinergi Sekolah &amp; Orang Tua</h3>
                <p class="font-body-md text-[#B8B8B8] text-sm leading-relaxed mb-6">
                  Di balik setiap piala, sertifikat, dan langkah gemilang seorang siswa, selalu ada disiplin diri, bimbingan sekolah, serta dukungan penuh keluarga. Malam penganugerahan ini menjadi ruang syukur untuk merayakan perjalanan tersebut bersama.
                </p>
              </div>
              <div class="grid grid-cols-2 gap-3">
                <div class="bg-[#1C1C1C] border border-[#2C2C2C] rounded-xl p-4 flex items-center gap-3">
                  <span class="material-symbols-outlined text-[#D4AF37] text-xl">emoji_events</span>
                  <span class="text-xs font-semibold text-[#F5F5F5]">Apresiasi Prestasi</span>
                </div>
                <div class="bg-[#1C1C1C] border border-[#2C2C2C] rounded-xl p-4 flex items-center gap-3">
                  <span class="material-symbols-outlined text-[#D4AF37] text-xl">diversity_3</span>
                  <span class="text-xs font-semibold text-[#F5F5F5]">Dukungan Keluarga</span>
                </div>
                <div class="bg-[#1C1C1C] border border-[#2C2C2C] rounded-xl p-4 flex items-center gap-3">
                  <span class="material-symbols-outlined text-[#D4AF37] text-xl">verified</span>
                  <span class="text-xs font-semibold text-[#F5F5F5]">Karakter &amp; Integritas</span>
                </div>
                <div class="bg-[#1C1C1C] border border-[#2C2C2C] rounded-xl p-4 flex items-center gap-3">
                  <span class="material-symbols-outlined text-[#D4AF37] text-xl">auto_awesome</span>
                  <span class="text-xs font-semibold text-[#F5F5F5]">Masa Depan Gemilang</span>
                </div>
              </div>
            </div>

          </div>
        </div>
      </section>

      <!-- ===== SUSUNAN ACARA ===== -->
      <!-- <section class="w-full max-w-container-max mx-auto px-margin-mobile lg:px-margin-desktop py-24 relative z-10" id="jadwal">
        <div class="text-center mb-16 relative z-10">
          <span class="font-label-md text-[#D4AF37] uppercase tracking-widest mb-4 block">Agenda</span>
          <h2 class="font-headline-xl text-[#F5F5F5]">Susunan <span class="text-[#D4AF37]">Acara</span></h2>
          <div class="w-24 h-[1px] bg-[#D4AF37]/40 mx-auto mt-6"></div>
        </div>

        <div class="text-center max-w-2xl mx-auto mb-16 relative z-10 -mt-8">
          <p class="font-body-md text-[#B8B8B8] text-sm md:text-base leading-relaxed">
            Acara diselenggarakan pada <strong class="text-[#F5F5F5]"><?= htmlspecialchars($eventDateFormatted) ?></strong> pukul <strong class="text-[#D4AF37]"><?= htmlspecialchars($eventTimeFormatted) ?></strong> bertempat di <strong class="text-[#F5F5F5]"><?= htmlspecialchars($eventVenue) ?></strong>.
          </p>
        </div>

        <div class="relative max-w-4xl mx-auto z-10">
          <div class="absolute left-8 md:left-1/2 md:-ml-[2px] top-0 bottom-0 w-[4px] bg-gradient-to-b from-[#D4AF37] via-[#D4AF37]/40 to-transparent rounded-full shadow-[0_0_10px_rgba(212,175,55,0.35)]"></div>
          <div class="space-y-14 md:space-y-12">

            <div class="relative flex flex-col md:flex-row items-start justify-between group">
              <div class="absolute left-8 md:left-1/2 -translate-x-[45%] md:-translate-x-1/2 w-8 h-8 rounded-full bg-[#2C2C2C] border-2 border-[#D4AF37] z-10 shadow-[0_0_15px_rgba(212,175,55,0.45)] flex items-center justify-center text-[11px] font-bold text-[#D4AF37] group-hover:scale-110 transition-transform duration-300">01</div>
              <div class="pl-20 md:pl-0 md:w-[44%] md:text-right pr-6 md:pr-12 flex flex-row md:flex-col gap-6 md:gap-2 items-center md:items-end py-1 shrink-0">
                <span class="font-headline-md text-[#D4AF37] text-base md:text-lg font-medium">Sesi 01</span>
              </div>
              <div class="pl-20 md:pl-12 md:w-[44%] py-1">
                <h3 class="font-headline-md text-[#F5F5F5] text-base md:text-lg font-semibold mb-1 group-hover:text-[#D4AF37] transition-colors duration-300">Registrasi Tamu &amp; Pemindaian Kode QR</h3>
                <p class="font-body-md text-[#B8B8B8] text-xs md:text-sm">Penyambutan siswa-siswi penerima penghargaan beserta orang tua/wali dan tamu undangan.</p>
              </div>
            </div>

            <div class="relative flex flex-col md:flex-row items-start justify-between group">
              <div class="absolute left-8 md:left-1/2 -translate-x-[45%] md:-translate-x-1/2 w-8 h-8 rounded-full bg-[#2C2C2C] border-2 border-[#D4AF37] z-10 shadow-[0_0_15px_rgba(212,175,55,0.45)] flex items-center justify-center text-[11px] font-bold text-[#D4AF37] group-hover:scale-110 transition-transform duration-300">02</div>
              <div class="pl-20 md:pl-0 md:w-[44%] md:text-right pr-6 md:pr-12 flex flex-row md:flex-col gap-6 md:gap-2 items-center md:items-end py-1 shrink-0">
                <span class="font-headline-md text-[#D4AF37] text-base md:text-lg font-medium">Sesi 02</span>
              </div>
              <div class="pl-20 md:pl-12 md:w-[44%] py-1">
                <h3 class="font-headline-md text-[#F5F5F5] text-base md:text-lg font-semibold mb-1 group-hover:text-[#D4AF37] transition-colors duration-300">Pembukaan &amp; Sambutan Kepala Sekolah</h3>
                <p class="font-body-md text-[#B8B8B8] text-xs md:text-sm">Pembukaan resmi rangkaian acara dan sambutan oleh Kepala SMK Pariwisata Metland School.</p>
              </div>
            </div>

            <div class="relative flex flex-col md:flex-row items-start justify-between group">
              <div class="absolute left-8 md:left-1/2 -translate-x-[45%] md:-translate-x-1/2 w-8 h-8 rounded-full bg-[#2C2C2C] border-2 border-[#D4AF37] z-10 shadow-[0_0_15px_rgba(212,175,55,0.45)] flex items-center justify-center text-[11px] font-bold text-[#D4AF37] group-hover:scale-110 transition-transform duration-300">03</div>
              <div class="pl-20 md:pl-0 md:w-[44%] md:text-right pr-6 md:pr-12 flex flex-row md:flex-col gap-6 md:gap-2 items-center md:items-end py-1 shrink-0">
                <span class="font-headline-md text-[#D4AF37] text-base md:text-lg font-medium">Sesi 03</span>
              </div>
              <div class="pl-20 md:pl-12 md:w-[44%] py-1">
                <h3 class="font-headline-md text-[#F5F5F5] text-base md:text-lg font-semibold mb-1 group-hover:text-[#D4AF37] transition-colors duration-300">Penganugerahan Yuva Abhipraya Nawasena</h3>
                <p class="font-body-md text-[#B8B8B8] text-xs md:text-sm">Penyerahan penghargaan kepada siswa-siswi berprestasi SMK Pariwisata Metland School.</p>
              </div>
            </div>

            <div class="relative flex flex-col md:flex-row items-start justify-between group">
              <div class="absolute left-8 md:left-1/2 -translate-x-[45%] md:-translate-x-1/2 w-8 h-8 rounded-full bg-[#2C2C2C] border-2 border-[#D4AF37] z-10 shadow-[0_0_15px_rgba(212,175,55,0.45)] flex items-center justify-center text-[11px] font-bold text-[#D4AF37] group-hover:scale-110 transition-transform duration-300">04</div>
              <div class="pl-20 md:pl-0 md:w-[44%] md:text-right pr-6 md:pr-12 flex flex-row md:flex-col gap-6 md:gap-2 items-center md:items-end py-1 shrink-0">
                <span class="font-headline-md text-[#D4AF37] text-base md:text-lg font-medium">Sesi 04</span>
              </div>
              <div class="pl-20 md:pl-12 md:w-[44%] py-1">
                <h3 class="font-headline-md text-[#F5F5F5] text-base md:text-lg font-semibold mb-1 group-hover:text-[#D4AF37] transition-colors duration-300">Sesi Refleksi &amp; Apresiasi</h3>
                <p class="font-body-md text-[#B8B8B8] text-xs md:text-sm">Momen istimewa ungkapan rasa syukur dan apresiasi perjalanan prestasi siswa bersama keluarga.</p>
              </div>
            </div>

            <div class="relative flex flex-col md:flex-row items-start justify-between group">
              <div class="absolute left-8 md:left-1/2 -translate-x-[45%] md:-translate-x-1/2 w-8 h-8 rounded-full bg-[#2C2C2C] border-2 border-[#D4AF37] z-10 shadow-[0_0_15px_rgba(212,175,55,0.45)] flex items-center justify-center text-[11px] font-bold text-[#D4AF37] group-hover:scale-110 transition-transform duration-300">05</div>
              <div class="pl-20 md:pl-0 md:w-[44%] md:text-right pr-6 md:pr-12 flex flex-row md:flex-col gap-6 md:gap-2 items-center md:items-end py-1 shrink-0">
                <span class="font-headline-md text-[#D4AF37] text-base md:text-lg font-medium">Sesi 05</span>
              </div>
              <div class="pl-20 md:pl-12 md:w-[44%] py-1">
                <h3 class="font-headline-md text-[#F5F5F5] text-base md:text-lg font-semibold mb-1 group-hover:text-[#D4AF37] transition-colors duration-300">Persembahan Karya &amp; Apresiasi Siswa</h3>
                <p class="font-body-md text-[#B8B8B8] text-xs md:text-sm">Penampilan khusus siswa-siswi sebagai persembahan dalam malam penganugerahan.</p>
              </div>
            </div>

            <div class="relative flex flex-col md:flex-row items-start justify-between group">
              <div class="absolute left-8 md:left-1/2 -translate-x-[45%] md:-translate-x-1/2 w-8 h-8 rounded-full bg-[#2C2C2C] border-2 border-[#D4AF37] z-10 shadow-[0_0_15px_rgba(212,175,55,0.45)] flex items-center justify-center text-[11px] font-bold text-[#D4AF37] group-hover:scale-110 transition-transform duration-300">06</div>
              <div class="pl-20 md:pl-0 md:w-[44%] md:text-right pr-6 md:pr-12 flex flex-row md:flex-col gap-6 md:gap-2 items-center md:items-end py-1 shrink-0">
                <span class="font-headline-md text-[#D4AF37] text-base md:text-lg font-medium">Sesi 06</span>
              </div>
              <div class="pl-20 md:pl-12 md:w-[44%] py-1">
                <h3 class="font-headline-md text-[#F5F5F5] text-base md:text-lg font-semibold mb-1 group-hover:text-[#D4AF37] transition-colors duration-300">Doa Bersama, Sesi Foto &amp; Penutupan</h3>
                <p class="font-body-md text-[#B8B8B8] text-xs md:text-sm">Dokumentasi momen kebersamaan penerima penghargaan, keluarga, dan jajaran pendidik.</p>
              </div>
            </div>

          </div>
        </div>
      </section> -->

      <!-- ===== KESAN & PESAN ===== -->
      <?php if ($showKesanPesan == '1'): ?>
      <!-- <section class="w-full bg-[#121212]/70 py-24 relative border-t border-[#2C2C2C] overflow-hidden" id="kesan-pesan">
        <div class="max-w-container-max mx-auto px-margin-mobile lg:px-margin-desktop relative z-10">

          <div class="text-center mb-16 max-w-2xl mx-auto">
            <span class="inline-flex items-center gap-2 px-4 py-1 bg-[#2C2C2C] border border-[#D4AF37]/30 text-[#D4AF37] text-xs font-semibold rounded-full tracking-[0.2em] uppercase mb-4">
              Untaian Doa &amp; Apresiasi
            </span>
            <h2 class="font-headline-xl text-[#F5F5F5] text-3xl md:text-5xl font-bold tracking-wide leading-tight">
              Kesan &amp; Pesan <br class="hidden sm:inline"/>
              <span class="text-[#D4AF37] font-semibold">Untuk Almamater &amp; Keluarga</span>
            </h2>
            <div class="w-24 h-[1px] bg-gradient-to-r from-transparent via-[#D4AF37]/50 to-transparent mx-auto mt-6 mb-4"></div>
            <p class="font-body-md text-[#B8B8B8] text-xs sm:text-sm md:text-base leading-relaxed">
              Ungkapan rasa syukur, kebanggaan atas prestasi, serta doa terbaik untuk keluarga besar SMK Pariwisata Metland School.
            </p>

            <div class="mt-6 flex items-center justify-center gap-3">
              <span class="inline-flex items-center gap-1.5 bg-[#2C2C2C] border border-[#D4AF37]/25 text-[#F5F5F5] text-xs px-3.5 py-1.5 rounded-full">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                <span id="wishes-counter" class="font-bold text-[#D4AF37]"><?= count($wishesList) ?></span> Pesan Terkirim
              </span>
              <?php if (!empty($code)): ?>
                <a href="#rsvp" class="inline-flex items-center gap-1.5 bg-[#D4AF37]/10 hover:bg-[#D4AF37] text-[#D4AF37] hover:text-[#0B0B0B] border border-[#D4AF37]/35 px-3.5 py-1.5 rounded-full text-xs font-semibold transition-all duration-300">
                  <span class="material-symbols-outlined text-sm">edit_note</span>
                  Tulis Kesan &amp; Pesan
                </a>
              <?php endif; ?>
            </div>
          </div>

          <div id="wishes-wall-container" class="max-w-3xl mx-auto">

            <div id="wishes-empty-state" class="bg-[#0B0B0B] border border-[#D4AF37]/20 rounded-3xl p-8 sm:p-12 text-center shadow-xl flex flex-col items-center gap-4 max-w-xl mx-auto <?= !empty($wishesList) ? 'hidden' : '' ?>">
              <div class="w-16 h-16 rounded-full bg-[#2C2C2C] border border-[#D4AF37]/30 flex items-center justify-center text-[#D4AF37] mb-2">
                <span class="material-symbols-outlined text-3xl">chat_bubble_outline</span>
              </div>
              <h3 class="font-headline-md text-[#F5F5F5] text-lg sm:text-xl font-bold">Belum Ada Kesan &amp; Pesan</h3>
              <p class="font-body-md text-[#B8B8B8] text-xs sm:text-sm leading-relaxed max-w-md">
                Jadilah yang pertama menuliskan kesan, pesan, atau doa terbaik untuk keluarga besar SMK Pariwisata Metland School melalui form konfirmasi kehadiran di bawah!
              </p>
              <?php if (!empty($code)): ?>
                <a href="#rsvp" class="mt-2 inline-flex items-center gap-2 bg-[#D4AF37] text-[#0B0B0B] px-6 py-2.5 rounded-full text-xs font-bold uppercase tracking-wider hover:bg-[#E5C76B] transition-all">
                  <span class="material-symbols-outlined text-sm">edit</span>
                  Tulis Sekarang
                </a>
              <?php endif; ?>
            </div>

            <div class="relative <?= empty($wishesList) ? 'hidden' : '' ?>" id="wishes-slider-wrapper">

              <div class="overflow-hidden rounded-3xl" id="wishes-slider-viewport">
                <div class="flex transition-transform duration-700 ease-in-out" id="wishes-slider-track">
                  <?php foreach ($wishesList as $wish): ?>
                  <div class="wish-slide w-full shrink-0 px-1">
                    <div class="bg-[#0B0B0B] border border-[#D4AF37]/25 hover:border-[#D4AF37]/45 rounded-3xl p-8 sm:p-10 shadow-2xl flex flex-col relative overflow-hidden group transition-all duration-300 min-h-[220px]">
                      <div class="absolute top-0 left-1/2 -translate-x-1/2 w-1/3 h-[1px] bg-gradient-to-r from-transparent via-[#D4AF37]/50 to-transparent"></div>

                      <div class="relative z-10 flex-1 flex items-center justify-center py-2">
                        <p class="font-body-md text-[#F5F5F5]/95 text-sm sm:text-base md:text-lg leading-relaxed italic text-center break-words">
                          &ldquo;<?= nl2br(htmlspecialchars($wish['message'])) ?>&rdquo;
                        </p>
                      </div>

                      <div class="relative z-10 mt-6 flex items-center justify-center gap-3">
                        <div class="w-9 h-9 rounded-full bg-[#D4AF37] text-[#0B0B0B] font-bold text-sm flex items-center justify-center shrink-0 uppercase shadow-md">
                          <?= mb_substr($wish['name'], 0, 1) ?>
                        </div>
                        <div class="text-center">
                          <h4 class="font-headline-md text-[#F5F5F5] font-semibold text-sm uppercase tracking-wide leading-tight">
                            <?= htmlspecialchars($wish['name']) ?>
                          </h4>
                          <span class="text-[10px] text-[#D4AF37] font-mono">
                            <?= !empty($wish['classroom']) ? htmlspecialchars($wish['classroom']) : 'Siswa' ?>
                            <?php if (!empty($wish['created_at'])): ?>
                              &nbsp;·&nbsp;<?= date('d M Y', strtotime($wish['created_at'])) ?>
                            <?php endif; ?>
                          </span>
                        </div>
                      </div>

                      <div class="absolute bottom-0 left-1/2 -translate-x-1/2 w-1/3 h-[1px] bg-gradient-to-r from-transparent via-[#D4AF37]/30 to-transparent"></div>
                    </div>
                  </div>
                  <?php endforeach; ?>
                </div>
              </div>

              <button id="wishes-prev" aria-label="Sebelumnya"
                class="absolute left-0 top-1/2 -translate-y-1/2 -translate-x-3 sm:-translate-x-6 w-10 h-10 rounded-full bg-[#2C2C2C] border border-[#D4AF37]/30 text-[#D4AF37] hover:bg-[#D4AF37] hover:text-[#0B0B0B] shadow-lg transition-all duration-200 flex items-center justify-center z-20">
                <span class="material-symbols-outlined text-lg">chevron_left</span>
              </button>
              <button id="wishes-next" aria-label="Selanjutnya"
                class="absolute right-0 top-1/2 -translate-y-1/2 translate-x-3 sm:translate-x-6 w-10 h-10 rounded-full bg-[#2C2C2C] border border-[#D4AF37]/30 text-[#D4AF37] hover:bg-[#D4AF37] hover:text-[#0B0B0B] shadow-lg transition-all duration-200 flex items-center justify-center z-20">
                <span class="material-symbols-outlined text-lg">chevron_right</span>
              </button>

              <div id="wishes-dots" class="flex items-center justify-center gap-2 mt-6">
                <?php foreach ($wishesList as $i => $wish): ?>
                  <button
                    data-dot="<?= $i ?>"
                    class="wishes-dot w-2 h-2 rounded-full transition-all duration-300 <?= $i === 0 ? 'bg-[#D4AF37] w-5' : 'bg-[#D4AF37]/25 hover:bg-[#D4AF37]/50' ?>"
                    aria-label="Slide <?= $i + 1 ?>">
                  </button>
                <?php endforeach; ?>
              </div>

              <p class="text-center text-[10px] text-[#B8B8B8]/70 mt-2 font-mono tracking-widest">
                <span id="wishes-current">1</span> / <span id="wishes-total"><?= count($wishesList) ?></span>
              </p>
            </div>

          </div>

          <script>
          (function() {
            const track    = document.getElementById('wishes-slider-track');
            const btnPrev  = document.getElementById('wishes-prev');
            const btnNext  = document.getElementById('wishes-next');
            const counter  = document.getElementById('wishes-current');
            const totalEl  = document.getElementById('wishes-total');
            const wrapper  = document.getElementById('wishes-slider-wrapper');

            if (!track) return;

            let current = 0;
            let timer   = null;

            function getTotal() {
              return track.querySelectorAll('.wish-slide').length;
            }

            function goTo(index) {
              const total = getTotal();
              if (total === 0) return;
              if (index < 0) index = total - 1;
              if (index >= total) index = 0;
              current = index;
              track.style.transform = `translateX(-${current * 100}%)`;
              const dots = document.querySelectorAll('.wishes-dot');
              dots.forEach((d, i) => {
                if (i === current) {
                  d.classList.add('bg-[#D4AF37]', 'w-5');
                  d.classList.remove('bg-[#D4AF37]/25', 'w-2');
                } else {
                  d.classList.remove('bg-[#D4AF37]', 'w-5');
                  d.classList.add('bg-[#D4AF37]/25', 'w-2');
                }
              });
              if (counter) counter.textContent = current + 1;
              if (totalEl) totalEl.textContent = total;
            }

            function startAuto() {
              stopAuto();
              if (getTotal() > 1) {
                timer = setInterval(() => goTo(current + 1), 5000);
              }
            }
            function stopAuto() {
              if (timer) clearInterval(timer);
            }

            btnPrev && btnPrev.addEventListener('click', () => { stopAuto(); goTo(current - 1); startAuto(); });
            btnNext && btnNext.addEventListener('click', () => { stopAuto(); goTo(current + 1); startAuto(); });

            const dotsContainer = document.getElementById('wishes-dots');
            if (dotsContainer) {
              dotsContainer.addEventListener('click', (e) => {
                const dot = e.target.closest('.wishes-dot');
                if (!dot) return;
                stopAuto();
                goTo(parseInt(dot.dataset.dot, 10));
                startAuto();
              });
            }

            wrapper && wrapper.addEventListener('mouseenter', stopAuto);
            wrapper && wrapper.addEventListener('mouseleave', startAuto);

            let touchStartX = 0;
            track.addEventListener('touchstart', e => { touchStartX = e.touches[0].clientX; stopAuto(); }, { passive: true });
            track.addEventListener('touchend', e => {
              const diff = touchStartX - e.changedTouches[0].clientX;
              if (Math.abs(diff) > 40) diff > 0 ? goTo(current + 1) : goTo(current - 1);
              startAuto();
            }, { passive: true });

            window.wishesSliderGoTo = goTo;
            window.wishesSliderRestart = startAuto;

            if (getTotal() > 0) {
              goTo(0);
              startAuto();
            }
          })();
          </script>
        </div>
      </section> -->
      <?php endif; // show_kesan_pesan ?>

      <!-- ===== GALERI TAHUN LALU ===== -->
      <section class="w-full bg-[#0B0B0B]/60 py-24 relative border-y border-[#2C2C2C]" id="galeri">
        <div class="max-w-container-max mx-auto px-margin-mobile lg:px-margin-desktop relative z-10">
          <div class="text-center mb-16 max-w-2xl mx-auto">
            <span class="inline-flex items-center gap-2 px-4 py-1 bg-[#2C2C2C] border border-[#D4AF37]/30 text-[#D4AF37] text-xs font-semibold rounded-full tracking-[0.2em] uppercase mb-4">
              Kilas Balik
            </span>
            <h2 class="font-headline-xl text-[#F5F5F5]">Galeri <span class="text-[#D4AF37]">Tahun Lalu</span></h2>
            <div class="w-24 h-[1px] bg-[#D4AF37]/40 mx-auto mt-6 mb-4"></div>
            <p class="font-body-md text-[#B8B8B8] text-xs sm:text-sm md:text-base leading-relaxed">
              Rekam jejak momen kebanggaan siswa-siswi berprestasi dan kehangatan kebersamaan tahun sebelumnya di SMK Pariwisata Metland School.
            </p>
          </div>

          <?php if (empty($galleryItems)): ?>
            <div class="bg-[#161616] border border-[#2C2C2C] rounded-3xl p-10 text-center max-w-xl mx-auto">
              <div class="w-14 h-14 rounded-full bg-[#2C2C2C] border border-[#D4AF37]/30 flex items-center justify-center text-[#D4AF37] mx-auto mb-4">
                <span class="material-symbols-outlined text-2xl">photo_library</span>
              </div>
              <h3 class="font-headline-md text-[#F5F5F5] text-lg mb-2">Dokumentasi Galeri Tahun Lalu</h3>
              <p class="text-xs sm:text-sm text-[#B8B8B8]">Foto dokumentasi galeri tahun lalu belum ditambahkan oleh panitia.</p>
            </div>
          <?php else: ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
              <?php foreach ($galleryItems as $item): ?>
                <button type="button"
                  onclick="openGalleryLightbox(<?= htmlspecialchars(json_encode([
                    'title' => $item['title'],
                    'description' => $item['description'] ?? '',
                    'year_label' => $item['year_label'] ?? '',
                    'image_path' => $item['image_path']
                  ])) ?>)"
                  class="text-left aspect-[4/3] rounded-2xl overflow-hidden border border-[#2C2C2C] hover:border-[#D4AF37]/60 relative group bg-[#161616] shadow-xl transition-all duration-300 focus:outline-none">
                  <img alt="<?= htmlspecialchars($item['title']) ?>"
                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                    src="<?= htmlspecialchars($item['image_path']) ?>" />
                  <div class="absolute inset-0 bg-gradient-to-t from-[#0B0B0B] via-[#0B0B0B]/30 to-transparent opacity-85 group-hover:opacity-95 transition-opacity duration-300 flex flex-col justify-end p-4">
                    <?php if (!empty($item['year_label'])): ?>
                      <span class="self-start text-[10px] font-bold uppercase tracking-widest bg-[#D4AF37] text-[#0B0B0B] px-2.5 py-0.5 rounded-full mb-2">
                        <?= htmlspecialchars($item['year_label']) ?>
                      </span>
                    <?php endif; ?>
                    <p class="text-sm text-[#F5F5F5] font-bold leading-snug group-hover:text-[#D4AF37] transition-colors">
                      <?= htmlspecialchars($item['title']) ?>
                    </p>
                    <?php if (!empty($item['description'])): ?>
                      <p class="text-[11px] text-[#B8B8B8] mt-1 line-clamp-2">
                        <?= htmlspecialchars($item['description']) ?>
                      </p>
                    <?php endif; ?>
                  </div>
                </button>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </section>

      <!-- ===== RSVP & E-TICKET SECTION ===== -->
      <?php if (!empty($code)): ?>
      <section class="w-full max-w-container-max mx-auto px-margin-mobile lg:px-margin-desktop py-24 relative z-10" id="rsvp">
        <div id="rsvp-grid" class="grid grid-cols-1 <?= $hasRsvp ? '' : 'lg:grid-cols-2' ?> gap-16 items-start">

          <!-- Left side: Form OR Absent Container -->
          <div id="rsvp-left-col" class="w-full <?= ($hasRsvp && $rsvpStatus === 'Attending') ? 'hidden' : '' ?>">

            <!-- RSVP Form Container -->
            <div id="rsvp-form-container" class="bg-[#161616] border border-[#D4AF37]/25 rounded-[2rem] p-8 md:p-12 shadow-[0_10px_40px_rgba(0,0,0,0.6)] <?= $hasRsvp ? 'hidden' : '' ?>">
              <div class="mb-10 text-center">
                <h2 class="font-headline-lg text-[#D4AF37] mb-2">Konfirmasi Kehadiran</h2>
                <p class="font-body-md text-[#B8B8B8] text-sm">Mohon lengkapi data diri Anda untuk mengamankan kursi kehormatan.</p>
              </div>
              <form class="space-y-6" id="rsvp-form">
                <input type="hidden" name="code" id="student-code" value="<?= htmlspecialchars($code) ?>" />

                <div>
                  <label class="block font-label-md text-[#F5F5F5] mb-2" for="nama">Nama Lengkap</label>
                  <input class="w-full bg-[#2C2C2C] border border-[#D4AF37]/30 rounded-xl px-4 py-3 text-[#F5F5F5] focus:outline-none focus:border-[#D4AF37] focus:ring-1 focus:ring-[#D4AF37] transition-colors <?= $isStudent ? 'opacity-70 cursor-not-allowed' : '' ?>" id="nama" name="name" placeholder="Masukkan nama lengkap Anda" type="text" value="<?= htmlspecialchars($guestName) ?>" required <?= $isStudent ? 'readonly' : '' ?> />
                </div>

                <div>
                  <label class="block font-label-md text-[#F5F5F5] mb-2" for="kategori">Kelas / Kategori Tamu</label>
                  <?php if ($isStudent): ?>
                    <input class="w-full bg-[#2C2C2C] border border-[#2C2C2C] rounded-xl px-4 py-3 text-[#B8B8B8] opacity-70 cursor-not-allowed focus:outline-none" id="kategori" name="classroom" type="text" value="<?= htmlspecialchars($classroom) ?>" readonly />
                  <?php else: ?>
                    <select class="w-full bg-[#2C2C2C] border border-[#D4AF37]/30 rounded-xl px-4 py-3 text-[#F5F5F5] focus:outline-none focus:border-[#D4AF37] focus:ring-1 focus:ring-[#D4AF37] transition-colors appearance-none" id="kategori" name="classroom">
                      <option value="Tamu Undangan" <?= $classroom === 'Tamu Undangan' ? 'selected' : '' ?>>Tamu Undangan</option>
                      <option value="Orang Tua / Wali" <?= $classroom === 'Orang Tua / Wali' ? 'selected' : '' ?>>Orang Tua / Wali</option>
                    </select>
                  <?php endif; ?>
                </div>

                <div>
                  <label class="block font-label-md text-[#F5F5F5] mb-2" for="whatsapp">Nomor WhatsApp</label>
                  <input class="w-full bg-[#2C2C2C] border border-[#D4AF37]/30 rounded-xl px-4 py-3 text-[#F5F5F5] focus:outline-none focus:border-[#D4AF37] focus:ring-1 focus:ring-[#D4AF37] transition-colors" id="whatsapp" name="whatsapp" placeholder="Contoh: 081234567890" type="tel" maxlength="20" pattern="[0-9+\-\s\(\)]{8,20}" value="<?= htmlspecialchars($whatsapp ?? '') ?>" required />
                </div>

                <div>
                  <label class="block font-label-md text-[#F5F5F5] mb-3">Status Kehadiran</label>
                  <div class="flex gap-6">
                    <label class="flex items-center gap-2 cursor-pointer">
                      <input class="w-5 h-5 text-[#D4AF37] bg-[#2C2C2C] border-[#D4AF37]/40 focus:ring-[#D4AF37]" name="rsvp_status" type="radio" value="Attending" <?= $rsvpStatus !== 'Absent' ? 'checked' : '' ?> />
                      <span class="text-[#F5F5F5] font-medium">Akan Hadir</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                      <input class="w-5 h-5 text-[#D4AF37] bg-[#2C2C2C] border-[#D4AF37]/40 focus:ring-[#D4AF37]" name="rsvp_status" type="radio" value="Absent" <?= $rsvpStatus === 'Absent' ? 'checked' : '' ?> />
                      <span class="text-[#F5F5F5] font-medium">Berhalangan Hadir</span>
                    </label>
                  </div>
                </div>

                <div id="companion-select-container">
                  <label class="block font-label-md text-[#F5F5F5] mb-2" for="pendamping">Jenis Pendamping</label>
                  <select class="w-full bg-[#2C2C2C] border border-[#D4AF37]/30 rounded-xl px-4 py-3 text-[#F5F5F5] focus:outline-none focus:border-[#D4AF37] focus:ring-1 focus:ring-[#D4AF37] transition-colors appearance-none" id="pendamping" name="companion_type">
                    <option value="none" <?= $companionType === 'none' ? 'selected' : '' ?>>Tanpa Pendamping</option>
                    <option value="mother" <?= $companionType === 'mother' ? 'selected' : '' ?>>Ibu</option>
                  </select>
                  <p class="text-xs text-[#D4AF37]/80 mt-1.5">*Setiap undangan berlaku sesuai ketentuan panitia.</p>
                </div>

                <!-- <div>
                  <label class="block font-label-md text-[#F5F5F5] mb-2 flex items-center justify-between" for="pesan">
                    <span>Kesan &amp; Pesan tentang SMK Pariwisata Metland School</span>
                  </label>
                  <textarea
                    class="w-full bg-[#2C2C2C] border border-[#D4AF37]/30 rounded-xl px-4 py-3 text-[#F5F5F5] focus:outline-none focus:border-[#D4AF37] focus:ring-1 focus:ring-[#D4AF37] transition-colors resize-y min-h-[95px] text-sm placeholder:text-[#B8B8B8]/50"
                    id="pesan"
                    name="message"
                    rows="3"
                    placeholder="Tuliskan kesan, pesan, atau ucapan kebanggaan Anda untuk SMK Pariwisata Metland School..." required><?= htmlspecialchars($studentMessage) ?></textarea>
                  <p class="text-xs text-[#B8B8B8] mt-1.5 flex items-center gap-1">
                    <span class="material-symbols-outlined text-[14px] text-[#D4AF37]">public</span>
                    Kesan &amp; pesan Anda akan ditampilkan di dinding ucapan di atas.
                  </p>
                </div> -->

                <button class="w-full py-4 rounded-full bg-[#D4AF37] text-[#0B0B0B] font-label-md text-label-md mt-4 shadow-[0_0_20px_rgba(212,175,55,0.28)] hover:bg-[#E5C76B] transition-all duration-300 transform hover:-translate-y-1" type="submit" id="btn-submit-rsvp">
                  KIRIM KONFIRMASI
                </button>
              </form>
            </div>

            <!-- Absent Confirmation Container -->
            <div id="absent-container" class="bg-[#161616] border border-[#D4AF37]/25 rounded-[2rem] p-8 md:p-12 shadow-[0_10px_40px_rgba(0,0,0,0.6)] max-w-xl mx-auto <?= !$hasRsvp || $rsvpStatus === 'Attending' ? 'hidden' : '' ?> text-center flex flex-col items-center py-12 gap-6">
              <span class="material-symbols-outlined text-[#D4AF37] text-6xl">info</span>
              <h3 class="font-headline-lg text-[#D4AF37]">Terima Kasih</h3>
              <p class="font-body-md text-[#B8B8B8] max-w-md text-sm">Anda telah mengonfirmasi berhalangan hadir pada perayaan Anugerah Yuva Abhipraya Nawasena. Apabila rencana Anda berubah, silakan perbarui konfirmasi kehadiran Anda di bawah ini.</p>
              <button id="btn-edit-rsvp-absent" class="px-8 py-3 rounded-full bg-[#D4AF37] text-[#0B0B0B] font-label-md text-label-md hover:bg-[#E5C76B] transition-all shadow-[0_0_15px_rgba(212,175,55,0.25)]">
                Ubah RSVP Kehadiran
              </button>
            </div>

          </div>

          <!-- Right side: E-Ticket Display -->
          <div id="rsvp-right-col" class="flex flex-col items-center justify-center w-full <?= ($hasRsvp && $rsvpStatus === 'Absent') ? 'hidden' : '' ?>">
            <div id="ticket-card-wrapper" class="w-full flex flex-col items-center <?= $rsvpStatus === 'Absent' ? 'hidden' : '' ?>">

              <!-- E-Ticket Card -->
              <div class="w-full max-w-md bg-[#1C1C1C] rounded-3xl overflow-hidden border border-[#D4AF37]/35 relative shadow-[0_20px_50px_rgba(0,0,0,0.65)]" id="ticket-card">

                <!-- Ticket Header -->
                <div class="p-7 sm:p-8 pb-6 text-center bg-gradient-to-b from-[#D4AF37]/15 to-transparent">
                  <span class="font-label-md text-[#D4AF37] tracking-widest uppercase block mb-1.5 text-xs">E-TIKET MASUK</span>
                  <h3 class="font-headline-lg text-[#F5F5F5] text-xl sm:text-2xl leading-snug">ANUGERAH YUVA ABHIPRAYA NAWASENA</h3>
                  <p class="text-[11px] text-[#D4AF37] uppercase tracking-wider mt-1 mb-6">Penghargaan Siswa-Siswi Berprestasi • SMK Pariwisata Metland School</p>
                  <div class="space-y-4 text-left">
                    <div>
                      <span class="font-label-md text-[#B8B8B8] text-xs uppercase tracking-wider block">Nama Tamu</span>
                      <p class="font-headline-md text-[#F5F5F5] uppercase break-words" id="ticket-name"><?= !empty($guestName) ? htmlspecialchars($guestName) : '-' ?></p>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                      <div>
                        <span class="font-label-md text-[#B8B8B8] text-xs uppercase tracking-wider block">Kelas / Kategori</span>
                        <p class="font-body-lg text-[#F5F5F5] text-sm" id="ticket-class"><?= !empty($classroom) ? htmlspecialchars($classroom) : '-' ?></p>
                      </div>
                      <div>
                        <span class="font-label-md text-[#B8B8B8] text-xs uppercase tracking-wider block">Pendamping</span>
                        <p class="font-body-lg text-[#F5F5F5] text-sm" id="ticket-companion">
                          <?php
                            if ($companionType === 'father') echo 'Ayah';
                            elseif ($companionType === 'mother') echo 'Ibu';
                            elseif ($companionType === 'sibling') echo 'Saudara / Wali';
                            elseif ($companionType === 'parents') echo 'Orang Tua / Wali';
                            else echo 'Tanpa Pendamping';
                          ?>
                        </p>
                      </div>
                    </div>
                    <div>
                      <span class="font-label-md text-[#B8B8B8] text-xs uppercase tracking-wider block">Waktu &amp; Tempat</span>
                      <p class="font-body-md text-[#F5F5F5] text-sm"><?= htmlspecialchars($eventDateFormatted) ?> &bull; <?= htmlspecialchars($eventTimeFormatted) ?><br/><span class="text-[#B8B8B8]"><?= htmlspecialchars($eventVenue) ?></span></p>
                    </div>
                  </div>
                </div>

                <!-- Ticket Tear Divider & Notches -->
                <div class="relative flex items-center w-full h-8 bg-[#1C1C1C]">
                  <div class="absolute left-[-15px] w-[30px] h-[30px] rounded-full bg-[#0B0B0B] border border-[#D4AF37]/35 z-10"></div>
                  <div class="w-full border-t-2 border-dashed border-[#D4AF37]/25"></div>
                  <div class="absolute right-[-15px] w-[30px] h-[30px] rounded-full bg-[#0B0B0B] border border-[#D4AF37]/35 z-10"></div>
                </div>

                <!-- Ticket QR Code and Download -->
                <div class="px-8 pt-4 pb-8 bg-[#1C1C1C] flex flex-col items-center">
                  <div class="w-44 h-44 bg-white border border-[#D4AF37]/30 rounded-2xl flex items-center justify-center p-3 mb-4 shadow-inner relative" id="qrcode-container-wrapper">
                    <div id="qrcode-placeholder" class="<?= $hasRsvp ? 'hidden' : '' ?> absolute inset-0 p-3 flex flex-col items-center justify-center text-center gap-2">
                      <span class="material-symbols-outlined text-[64px] text-[#2C2C2C]/40">qr_code_2</span>
                      <span class="text-[10px] text-[#2C2C2C]/70 tracking-wider uppercase font-semibold">Kirim RSVP untuk QR</span>
                    </div>
                    <div id="qrcode-container" class="<?= !$hasRsvp ? 'hidden' : '' ?> w-full h-full flex items-center justify-center [&>img]:max-w-full [&>img]:max-h-full [&>canvas]:max-w-full [&>canvas]:max-h-full"></div>
                  </div>
                  <p class="text-[#D4AF37] text-xs font-bold tracking-[0.2em] uppercase mt-2 select-all cursor-copy" id="ticket-code-display"><?= $hasRsvp ? htmlspecialchars($code) : 'PREVIEW ONLY' ?></p>
                </div>
              </div>

              <!-- Ticket Action Buttons -->
              <div class="flex gap-4 w-full max-w-md mt-6 <?= !$hasRsvp ? 'hidden' : '' ?>" id="ticket-actions">
                <button class="flex-1 py-3 rounded-full border border-[#D4AF37]/40 bg-[#2C2C2C] text-[#D4AF37] font-label-md text-sm hover:bg-[#D4AF37]/15 transition-colors" id="btn-edit-rsvp">
                  Ubah RSVP
                </button>
                <button class="flex-1 py-3 rounded-full bg-[#D4AF37] text-[#0B0B0B] font-label-md text-sm hover:bg-[#E5C76B] transition-all shadow-[0_0_15px_rgba(212,175,55,0.25)]" id="btn-download-ticket">
                  Unduh Tiket
                </button>
              </div>

            </div>
          </div>

        </div>
      </section>
      <?php endif; ?>

    </div>

    <!-- Gallery Lightbox Modal -->
    <div class="fixed inset-0 bg-[#0B0B0B]/95 z-[110] hidden items-center justify-center p-4 sm:p-6 backdrop-blur-md" id="gallery-lightbox" onclick="if (event.target === this) closeGalleryLightbox();">
      <div class="relative max-w-4xl w-full bg-[#161616] border border-[#D4AF37]/30 rounded-3xl overflow-hidden shadow-2xl">
        <button type="button" onclick="closeGalleryLightbox()" class="absolute top-4 right-4 z-20 w-10 h-10 rounded-full bg-[#0B0B0B]/80 border border-[#D4AF37]/40 text-[#F5F5F5] hover:text-[#D4AF37] flex items-center justify-center transition-colors" aria-label="Tutup Galeri">
          <span class="material-symbols-outlined">close</span>
        </button>
        <div class="bg-[#0B0B0B] flex items-center justify-center max-h-[70vh] overflow-hidden">
          <img id="lightbox-image" src="" alt="" class="max-h-[70vh] w-auto object-contain" />
        </div>
        <div class="p-6 border-t border-[#2C2C2C]">
          <div class="flex items-center gap-3 flex-wrap mb-1">
            <span id="lightbox-year" class="hidden text-[10px] font-bold uppercase tracking-widest bg-[#D4AF37] text-[#0B0B0B] px-2.5 py-0.5 rounded-full"></span>
            <h3 id="lightbox-title" class="font-headline-md text-[#F5F5F5] text-lg sm:text-xl font-bold"></h3>
          </div>
          <p id="lightbox-desc" class="text-xs sm:text-sm text-[#B8B8B8] leading-relaxed"></p>
        </div>
      </div>
    </div>

    <!-- Success Modal Pop-up -->
    <div class="fixed inset-0 bg-[#0B0B0B]/95 z-[100] hidden items-center justify-center p-5 backdrop-blur-md" id="success-modal">
      <div class="bg-[#1C1C1C] border border-[#D4AF37]/35 w-full max-w-sm p-10 rounded-3xl text-center shadow-2xl flex flex-col items-center gap-4">
        <span class="material-symbols-outlined text-[#D4AF37] text-[72px]" style="font-variation-settings:'FILL' 1">check_circle</span>
        <h3 class="font-headline-md text-[#F5F5F5]">Terima Kasih!</h3>
        <p class="font-body-md text-[#B8B8B8] text-sm leading-relaxed">Konfirmasi kehadiran Anda telah berhasil disimpan.</p>
        <button id="btn-close-modal" class="w-full bg-[#D4AF37] text-[#0B0B0B] py-3 rounded-full font-label-md text-label-md hover:bg-[#E5C76B] transition-all shadow-[0_0_15px_rgba(212,175,55,0.25)]">
          SELESAI
        </button>
      </div>
    </div>

    <!-- Countdown Timer Script -->
    <script>
      const countDate = new Date("<?= htmlspecialchars($eventCountdownIso) ?>").getTime();
      const countdown = () => {
        const now = new Date().getTime();
        const gap = countDate - now;
        const statusEl = document.getElementById("countdown-status");

        if (isNaN(countDate) || gap <= 0) {
          document.getElementById("days").innerText = "00";
          document.getElementById("hours").innerText = "00";
          document.getElementById("minutes").innerText = "00";
          document.getElementById("seconds").innerText = "00";
          if (statusEl) statusEl.classList.remove("hidden");
          return;
        }

        if (statusEl) statusEl.classList.add("hidden");

        const second = 1000;
        const minute = second * 60;
        const hour = minute * 60;
        const day = hour * 24;

        const textDay = Math.floor(gap / day);
        const textHour = Math.floor((gap % day) / hour);
        const textMinute = Math.floor((gap % hour) / minute);
        const textSecond = Math.floor((gap % minute) / second);

        const pad = n => String(n).padStart(2, '0');

        document.getElementById("days").innerText = pad(textDay);
        document.getElementById("hours").innerText = pad(textHour);
        document.getElementById("minutes").innerText = pad(textMinute);
        document.getElementById("seconds").innerText = pad(textSecond);
      };

      setInterval(countdown, 1000);
      countdown();
    </script>

    <!-- Gallery Lightbox & Dynamic RSVP Client JavaScript -->
    <script>
      function openGalleryLightbox(item) {
        const modal = document.getElementById('gallery-lightbox');
        const img = document.getElementById('lightbox-image');
        const title = document.getElementById('lightbox-title');
        const desc = document.getElementById('lightbox-desc');
        const year = document.getElementById('lightbox-year');

        img.src = item.image_path || '';
        img.alt = item.title || '';
        title.textContent = item.title || '';
        desc.textContent = item.description || '';
        if (item.year_label) {
          year.textContent = item.year_label;
          year.classList.remove('hidden');
        } else {
          year.classList.add('hidden');
        }

        modal.classList.remove('hidden');
        modal.classList.add('flex');
      }

      function closeGalleryLightbox() {
        const modal = document.getElementById('gallery-lightbox');
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
      }

      document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
          closeGalleryLightbox();
        }
      });

      let studentCode = <?= json_encode($code, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
      let isStudent = <?= $isStudent ? 'true' : 'false' ?>;
      let hasRsvp = <?= $hasRsvp ? 'true' : 'false' ?>;

      let qrcodeObj = null;
      function generateQRCode(code) {
        const qrContainer = document.getElementById("qrcode-container");
        if (!qrContainer) return;
        qrContainer.innerHTML = "";
        qrContainer.classList.remove("hidden");
        const qrPlaceholder = document.getElementById("qrcode-placeholder");
        if (qrPlaceholder) qrPlaceholder.classList.add("hidden");

        qrcodeObj = new QRCode(qrContainer, {
          text: code,
          width: 152,
          height: 152,
          colorDark : "#000000",
          colorLight : "#ffffff",
          correctLevel : QRCode.CorrectLevel.M
        });
      }

      if (studentCode && <?= json_encode($rsvpStatus, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?> === "Attending") {
        generateQRCode(studentCode);
      }

      const rsvpStatusInputs = document.getElementsByName("rsvp_status");
      const companionSelectContainer = document.getElementById("companion-select-container");

      function updateCompanionFieldVisibility() {
        if (!companionSelectContainer) return;
        let isAttending = true;
        rsvpStatusInputs.forEach(input => {
          if (input.checked && input.value === 'Absent') {
            isAttending = false;
          }
        });
        companionSelectContainer.style.display = isAttending ? 'block' : 'none';
      }

      if (rsvpStatusInputs.length > 0) {
        rsvpStatusInputs.forEach(input => {
          input.addEventListener('change', updateCompanionFieldVisibility);
        });
        updateCompanionFieldVisibility();
      }

      const inputNama = document.getElementById("nama");
      const selectKategori = document.getElementById("kategori");
      const selectPendamping = document.getElementById("pendamping");

      if (inputNama) {
        inputNama.addEventListener("input", function() {
          const tName = document.getElementById("ticket-name");
          if (tName) tName.innerText = this.value.trim() || "-";
        });
      }

      if (selectKategori) {
        selectKategori.addEventListener("change", function() {
          const tClass = document.getElementById("ticket-class");
          if (tClass) tClass.innerText = this.value || "-";
        });
      }

      if (selectPendamping) {
        selectPendamping.addEventListener("change", function() {
          let companionName = "Tanpa Pendamping";
          if (this.value === "father") companionName = "Ayah";
          else if (this.value === "mother") companionName = "Ibu";
          else if (this.value === "sibling") companionName = "Saudara / Wali";
          else if (this.value === "parents") companionName = "Orang Tua / Wali";
          const tCompanion = document.getElementById("ticket-companion");
          if (tCompanion) tCompanion.innerText = companionName;
        });
      }

      const rsvpGrid = document.getElementById("rsvp-grid");
      const rsvpLeftCol = document.getElementById("rsvp-left-col");
      const rsvpRightCol = document.getElementById("rsvp-right-col");
      const formContainer = document.getElementById("rsvp-form-container");
      const absentContainer = document.getElementById("absent-container");
      const ticketWrapper = document.getElementById("ticket-card-wrapper");
      const ticketActions = document.getElementById("ticket-actions");

      function switchToEditMode() {
        if (rsvpGrid) rsvpGrid.classList.add("lg:grid-cols-2");
        if (rsvpLeftCol) rsvpLeftCol.classList.remove("hidden");
        if (rsvpRightCol) rsvpRightCol.classList.remove("hidden");
        if (absentContainer) absentContainer.classList.add("hidden");
        if (formContainer) formContainer.classList.remove("hidden");
        if (ticketWrapper) ticketWrapper.classList.remove("hidden");
      }

      const btnEditRsvp = document.getElementById("btn-edit-rsvp");
      if (btnEditRsvp) btnEditRsvp.addEventListener("click", switchToEditMode);
      const btnEditRsvpAbsent = document.getElementById("btn-edit-rsvp-absent");
      if (btnEditRsvpAbsent) btnEditRsvpAbsent.addEventListener("click", switchToEditMode);

      const rsvpForm = document.getElementById("rsvp-form");
      const btnSubmit = document.getElementById("btn-submit-rsvp");

      if (rsvpForm) {
        rsvpForm.addEventListener("submit", function(e) {
          e.preventDefault();

          if (btnSubmit) {
            btnSubmit.disabled = true;
            btnSubmit.innerText = "MENGIRIM...";
          }

          const formData = new FormData(this);

          fetch('api.php?action=submit_rsvp', {
            method: 'POST',
            body: formData
          })
          .then(response => response.json())
          .then(data => {
            if (btnSubmit) {
              btnSubmit.disabled = false;
              btnSubmit.innerText = "KIRIM KONFIRMASI";
            }

            if (data.success) {
              studentCode = data.student.code;
              const inputStudentCode = document.getElementById("student-code");
              if (inputStudentCode) inputStudentCode.value = studentCode;
              const displayTicketCode = document.getElementById("ticket-code-display");
              if (displayTicketCode) displayTicketCode.innerText = studentCode;

              const tName = document.getElementById("ticket-name");
              if (tName) tName.innerText = data.student.name;
              const tClass = document.getElementById("ticket-class");
              if (tClass) tClass.innerText = data.student.classroom;

              let compText = "Tanpa Pendamping";
              if (data.student.companion_type === "father") compText = "Ayah";
              else if (data.student.companion_type === "mother") compText = "Ibu";
              else if (data.student.companion_type === "sibling") compText = "Saudara / Wali";
              else if (data.student.companion_type === "parents") compText = "Orang Tua / Wali";
              const tCompanion = document.getElementById("ticket-companion");
              if (tCompanion) tCompanion.innerText = compText;

              if (rsvpGrid) rsvpGrid.classList.remove("lg:grid-cols-2");
              if (formContainer) formContainer.classList.add("hidden");
              if (data.student.rsvp_status === "Attending") {
                generateQRCode(studentCode);
                if (rsvpLeftCol) rsvpLeftCol.classList.add("hidden");
                if (absentContainer) absentContainer.classList.add("hidden");
                if (rsvpRightCol) rsvpRightCol.classList.remove("hidden");
                if (ticketWrapper) ticketWrapper.classList.remove("hidden");
                if (ticketActions) ticketActions.classList.remove("hidden");
              } else {
                if (rsvpRightCol) rsvpRightCol.classList.add("hidden");
                if (ticketWrapper) ticketWrapper.classList.add("hidden");
                if (rsvpLeftCol) rsvpLeftCol.classList.remove("hidden");
                if (absentContainer) absentContainer.classList.remove("hidden");
              }

              // Update Kesan & Pesan Slider dynamically
              if (data.student.message && data.student.message.trim() !== '') {
                const track = document.getElementById("wishes-slider-track");
                const wishesEmptyState = document.getElementById("wishes-empty-state");
                const wishesWrapper = document.getElementById("wishes-slider-wrapper");
                const wishesCounter = document.getElementById("wishes-counter");
                const dotsContainer = document.getElementById("wishes-dots");

                if (wishesEmptyState) wishesEmptyState.classList.add("hidden");
                if (wishesWrapper) wishesWrapper.classList.remove("hidden");

                if (track) {
                  const escapeHtml = (str) => {
                    const div = document.createElement('div');
                    div.textContent = str;
                    return div.innerHTML;
                  };

                  const initial = (data.student.name || 'S').charAt(0).toUpperCase();
                  const formattedMsg = escapeHtml(data.student.message).replace(/\n/g, '<br>');

                  const newSlideHtml = `
                    <div class="wish-slide w-full shrink-0 px-1">
                      <div class="bg-[#0B0B0B] border border-[#D4AF37]/25 rounded-3xl p-8 sm:p-10 shadow-2xl flex flex-col relative overflow-hidden group transition-all duration-300 min-h-[220px]">
                        <div class="absolute top-0 left-1/2 -translate-x-1/2 w-1/3 h-[1px] bg-gradient-to-r from-transparent via-[#D4AF37]/50 to-transparent"></div>
                        <div class="relative z-10 flex-1 flex items-center justify-center py-2">
                          <p class="font-body-md text-[#F5F5F5]/95 text-sm sm:text-base md:text-lg leading-relaxed italic text-center break-words">
                            &ldquo;${formattedMsg}&rdquo;
                          </p>
                        </div>
                        <div class="relative z-10 mt-6 flex items-center justify-center gap-3">
                          <div class="w-9 h-9 rounded-full bg-[#D4AF37] text-[#0B0B0B] font-bold text-sm flex items-center justify-center shrink-0 uppercase shadow-md">
                            ${initial}
                          </div>
                          <div class="text-center">
                            <h4 class="font-headline-md text-[#F5F5F5] font-semibold text-sm uppercase tracking-wide leading-tight">
                              ${escapeHtml(data.student.name)}
                            </h4>
                            <span class="text-[10px] text-[#D4AF37] font-mono">
                              ${escapeHtml(data.student.classroom || 'Siswa')} &nbsp;·&nbsp; Baru saja
                            </span>
                          </div>
                        </div>
                        <div class="absolute bottom-0 left-1/2 -translate-x-1/2 w-1/3 h-[1px] bg-gradient-to-r from-transparent via-[#D4AF37]/30 to-transparent"></div>
                      </div>
                    </div>
                  `;
                  track.insertAdjacentHTML('afterbegin', newSlideHtml);

                  if (dotsContainer) {
                    const totalSlides = track.querySelectorAll('.wish-slide').length;
                    dotsContainer.innerHTML = Array.from({ length: totalSlides }, (_, idx) =>
                      `<button data-dot="${idx}" class="wishes-dot w-2 h-2 rounded-full transition-all duration-300 ${idx === 0 ? 'bg-[#D4AF37] w-5' : 'bg-[#D4AF37]/25 hover:bg-[#D4AF37]/50'}" aria-label="Slide ${idx + 1}"></button>`
                    ).join('');
                  }

                  if (wishesCounter) {
                    wishesCounter.innerText = track.querySelectorAll('.wish-slide').length;
                  }
                  if (typeof window.wishesSliderGoTo === 'function') {
                    window.wishesSliderGoTo(0);
                    window.wishesSliderRestart();
                  }
                }
              }

              const successModal = document.getElementById("success-modal");
              if (successModal) {
                successModal.classList.remove("hidden");
                successModal.classList.add("flex");
              }
            } else {
              alert(data.message || "Terjadi kesalahan. Silakan coba kembali.");
            }
          })
          .catch(err => {
            if (btnSubmit) {
              btnSubmit.disabled = false;
              btnSubmit.innerText = "KIRIM KONFIRMASI";
            }
            console.error(err);
            alert("Gagal terhubung ke server. Periksa koneksi internet Anda.");
          });
        });
      }

      const btnCloseModal = document.getElementById("btn-close-modal");
      if (btnCloseModal) {
        btnCloseModal.addEventListener("click", function() {
          const successModal = document.getElementById("success-modal");
          if (successModal) {
            successModal.classList.add("hidden");
            successModal.classList.remove("flex");
          }
        });
      }

      const btnDownloadTicket = document.getElementById("btn-download-ticket");
      if (btnDownloadTicket) {
        btnDownloadTicket.addEventListener("click", function() {
          const ticketCard = document.getElementById("ticket-card");
          if (!ticketCard) return;
          const btnDownload = this;

          btnDownload.disabled = true;
          btnDownload.innerText = "Mengunduh...";

          html2canvas(ticketCard, {
            backgroundColor: "#1C1C1C",
            scale: 3,
            useCORS: true
          })
          .then(canvas => {
            btnDownload.disabled = false;
            btnDownload.innerText = "Unduh Tiket";

            const downloadLink = document.createElement("a");
            downloadLink.download = `Tiket_YAN_${studentCode || 'tamu'}.png`;
            downloadLink.href = canvas.toDataURL("image/png");
            downloadLink.click();
          })
          .catch(err => {
            btnDownload.disabled = false;
            btnDownload.innerText = "Unduh Tiket";
            console.error(err);
            alert("Gagal mengunduh tiket. Silakan ambil tangkapan layar (screenshot) layar Anda.");
          });
        });
      }

      const hamburger = document.getElementById("hamburger");
      const mobileMenu = document.getElementById("mobile-menu");
      const line1 = document.getElementById("line1");
      const line2 = document.getElementById("line2");
      const line3 = document.getElementById("line3");

      function toggleMobileMenu() {
        if (mobileMenu.classList.contains("hidden")) {
          mobileMenu.classList.remove("hidden");
          line1.style.transform = "rotate(45deg) translate(5px, 5px)";
          line2.style.opacity = "0";
          line3.style.transform = "rotate(-45deg) translate(5px, -5px)";
          line3.style.width = "20px";
        } else {
          mobileMenu.classList.add("hidden");
          line1.style.transform = "none";
          line2.style.opacity = "1";
          line3.style.transform = "none";
          line3.style.width = "12px";
        }
      }

      if (hamburger && mobileMenu) {
        hamburger.addEventListener("click", toggleMobileMenu);
      }

      const mainNavbar = document.getElementById("main-navbar");
      function updateNavbarVisibility() {
        if (!mainNavbar) return;
        if (window.scrollY > 60) {
          mainNavbar.classList.remove("-translate-y-full", "opacity-0", "pointer-events-none");
          mainNavbar.classList.add("translate-y-0", "opacity-100", "pointer-events-auto");
        } else {
          mainNavbar.classList.add("-translate-y-full", "opacity-0", "pointer-events-none");
          mainNavbar.classList.remove("translate-y-0", "opacity-100", "pointer-events-auto");
          if (mobileMenu && !mobileMenu.classList.contains("hidden")) {
            toggleMobileMenu();
          }
        }
      }

      window.addEventListener("scroll", updateNavbarVisibility, { passive: true });
      updateNavbarVisibility();

      document.addEventListener('DOMContentLoaded', function() {
        document.body.classList.add('overflow-hidden');

        const btnOpen = document.getElementById('btn-open-invitation');
        const overlay = document.getElementById('envelope-overlay');
        const music = document.getElementById('bg-music');
        const btnAudio = document.getElementById('btn-audio-control');
        const audioIcon = document.getElementById('audio-icon');
        const audioPulse = document.getElementById('audio-pulse');

        if (btnOpen && overlay && music) {
          btnOpen.addEventListener('click', function() {
            music.play()
              .then(() => {
                if (btnAudio) btnAudio.classList.remove('hidden');
                if (audioPulse) audioPulse.classList.remove('hidden');
              })
              .catch(err => {
                console.log('Autoplay blocked or failed:', err);
                if (btnAudio) btnAudio.classList.remove('hidden');
              });

            overlay.classList.add('-translate-y-full', 'opacity-0');

            setTimeout(() => {
              overlay.classList.add('hidden');
              document.body.classList.remove('overflow-hidden');
            }, 1000);
          });
        }

        if (btnAudio && music && audioIcon) {
          btnAudio.addEventListener('click', function() {
            if (music.paused) {
              music.play()
                .then(() => {
                  audioIcon.innerText = 'volume_up';
                  btnAudio.classList.remove('opacity-70');
                  if (audioPulse) audioPulse.classList.remove('hidden');
                })
                .catch(err => console.log('Playback failed:', err));
            } else {
              music.pause();
              audioIcon.innerText = 'volume_off';
              btnAudio.classList.add('opacity-70');
              if (audioPulse) audioPulse.classList.add('hidden');
            }
          });
        }

        // Floating Gold Dust Particles Engine (Global Background + Hero Card)
        function createGoldParticleLayer(canvas, getSize, options) {
          if (!canvas) return null;
          const ctx = canvas.getContext('2d');
          let width = 0;
          let height = 0;
          let particles = [];

          function init() {
            const dpr = Math.min(window.devicePixelRatio || 1, 2);
            const size = getSize();
            width = size.width;
            height = size.height;
            if (width <= 0 || height <= 0) return;

            canvas.width = width * dpr;
            canvas.height = height * dpr;
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

            const count = width < 640 ? options.mobileCount : options.desktopCount;
            particles = Array.from({ length: count }, () => {
              const isBokeh = Math.random() < options.bokehChance;
              const isSoftWhite = !isBokeh && Math.random() < 0.25;
              return {
                x: Math.random() * width,
                y: Math.random() * height,
                radius: isBokeh ? (2.0 + Math.random() * 2.2) : (0.65 + Math.random() * 1.25),
                speedY: options.minSpeedY + Math.random() * options.speedRangeY,
                swayAmp: 0.15 + Math.random() * 0.35,
                swayPhase: Math.random() * Math.PI * 2,
                baseAlpha: isBokeh
                  ? (options.bokehMinAlpha + Math.random() * options.bokehAlphaRange)
                  : (options.minAlpha + Math.random() * options.alphaRange),
                pulseSpeed: 0.012 + Math.random() * 0.022,
                pulsePhase: Math.random() * Math.PI * 2,
                color: isSoftWhite ? '245, 245, 245' : '212, 175, 55',
                isBokeh
              };
            });
          }

          function render(animate) {
            if (width <= 0 || height <= 0) return;
            ctx.clearRect(0, 0, width, height);
            for (const p of particles) {
              if (animate) {
                p.y -= p.speedY;
                p.swayPhase += 0.014;
                p.pulsePhase += p.pulseSpeed;
                p.x += Math.sin(p.swayPhase) * p.swayAmp;

                if (p.y < -10) {
                  p.y = height + 10;
                  p.x = Math.random() * width;
                }
                if (p.x < -10) p.x = width + 10;
                if (p.x > width + 10) p.x = -10;
              }

              const alpha = p.baseAlpha * (0.65 + 0.35 * Math.sin(p.pulsePhase));
              ctx.beginPath();
              ctx.arc(p.x, p.y, p.radius, 0, Math.PI * 2);
              if (p.isBokeh) {
                ctx.shadowBlur = 10;
                ctx.shadowColor = `rgba(${p.color}, 0.45)`;
              } else {
                ctx.shadowBlur = 0;
              }
              ctx.fillStyle = `rgba(${p.color}, ${alpha.toFixed(3)})`;
              ctx.fill();
            }
          }

          init();
          return { init, render };
        }

        const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const particleLayers = [];

        const bgCanvas = document.getElementById('bg-particles');
        const bgLayer = createGoldParticleLayer(
          bgCanvas,
          () => ({ width: window.innerWidth, height: window.innerHeight }),
          {
            mobileCount: 24,
            desktopCount: 44,
            bokehChance: 0.14,
            minSpeedY: 0.12,
            speedRangeY: 0.16,
            bokehMinAlpha: 0.05,
            bokehAlphaRange: 0.07,
            minAlpha: 0.16,
            alphaRange: 0.20
          }
        );
        if (bgLayer) particleLayers.push(bgLayer);

        const heroCanvas = document.getElementById('hero-particles');
        const heroCard = document.getElementById('hero-card');
        if (heroCanvas && heroCard) {
          const heroLayer = createGoldParticleLayer(
            heroCanvas,
            () => ({ width: heroCard.clientWidth, height: heroCard.clientHeight }),
            {
              mobileCount: 28,
              desktopCount: 52,
              bokehChance: 0.18,
              minSpeedY: 0.15,
              speedRangeY: 0.35,
              bokehMinAlpha: 0.08,
              bokehAlphaRange: 0.12,
              minAlpha: 0.25,
              alphaRange: 0.45
            }
          );
          if (heroLayer) particleLayers.push(heroLayer);
        }

        if (particleLayers.length > 0) {
          let animRafId = null;

          function tickParticles() {
            if (document.hidden) {
              animRafId = null;
              return;
            }
            for (const layer of particleLayers) {
              layer.render(true);
            }
            animRafId = requestAnimationFrame(tickParticles);
          }

          if (prefersReducedMotion) {
            for (const layer of particleLayers) layer.render(false);
          } else {
            tickParticles();
            document.addEventListener('visibilitychange', () => {
              if (!document.hidden && animRafId === null) {
                tickParticles();
              }
            });
          }

          window.addEventListener('resize', () => {
            for (const layer of particleLayers) {
              layer.init();
              if (prefersReducedMotion) layer.render(false);
            }
          }, { passive: true });
        }
      });
    </script>
  </main>

  <!-- Footer -->
  <footer class="w-full bg-[#0B0B0B]/85 pt-20 pb-10 border-t border-[#2C2C2C] relative z-10 overflow-hidden">
    <div class="max-w-container-max mx-auto px-margin-mobile lg:px-margin-desktop relative z-10">
      <div class="grid grid-cols-1 md:grid-cols-12 gap-12 pb-12 border-b border-[#2C2C2C]">

        <!-- Column 1: Branding & Description -->
        <div class="md:col-span-5 flex flex-col gap-6">
          <div class="flex items-center gap-4 flex-wrap">
            <img alt="Logo SMK Pariwisata Metland School" class="h-10 w-auto object-contain" src="img/metschoo/Metschoo.png" />
            <div class="h-8 w-[1px] bg-[#2C2C2C]"></div>
            <img alt="Logo Metschoo Always Inspiring" class="h-10 w-auto object-contain bg-[#F5F5F5] p-1.5 rounded-lg" src="img/metschoo/always-inspiring.png" />
          </div>
          <div>
            <h4 class="font-headline-md text-[#D4AF37] text-xl mb-2">Anugerah Yuva Abhipraya Nawasena</h4>
            <p class="font-body-md text-[#B8B8B8] text-sm leading-relaxed max-w-md">
              Malam penghargaan siswa-siswi berprestasi SMK Pariwisata Metland School.
            </p>
          </div>
          <!-- Social Icons -->
          <div class="flex items-center gap-3">
            <a href="https://www.instagram.com/smkmetland" target="_blank" rel="noopener noreferrer" class="w-10 h-10 rounded-full border border-[#2C2C2C] bg-[#161616] flex items-center justify-center text-[#B8B8B8] hover:text-[#D4AF37] hover:border-[#D4AF37] transition-all duration-300" aria-label="Instagram">
              <svg class="w-5 h-5 fill-current" viewBox="0 0 24 24">
                <path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zM12 0C8.741 0 8.333.014 7.053.072 2.695.272.273 2.69.073 7.051.014 8.333 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98C8.333 23.986 8.741 24 12 24c3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 100 12.324 6.162 6.162 0 000-12.324zM12 16a4 4 0 110-8 4 4 0 010 8zm6.406-11.845a1.44 1.44 0 100 2.881 1.44 1.44 0 000-2.881z" />
              </svg>
            </a>
            <a href="https://www.smkmetland.net" target="_blank" rel="noopener noreferrer" class="w-10 h-10 rounded-full border border-[#2C2C2C] bg-[#161616] flex items-center justify-center text-[#B8B8B8] hover:text-[#D4AF37] hover:border-[#D4AF37] transition-all duration-300" aria-label="Website">
              <svg class="w-5 h-5 fill-current" viewBox="0 0 24 24">
                <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 17.93c-3.95-.49-7-3.85-7-7.93 0-.62.08-1.21.21-1.79L9 15v1c0 1.1.9 2 2 2v1.93zm6.9-2.54c-.26-.81-1-1.39-1.9-1.39h-1v-3c0-.55-.45-1-1-1H8v-2h2c.55 0 1-.45 1-1V7h2c1.12 0 2-.88 2-2v-.41c2.93 1.19 5 4.06 5 7.41 0 2.08-.8 3.97-2.1 5.39z" />
              </svg>
            </a>
          </div>
        </div>

        <!-- Column 2: Navigation Links -->
        <div class="hidden md:flex md:col-span-3 flex-col gap-6">
          <div>
            <h4 class="font-headline-lg text-[#D4AF37] text-lg font-bold tracking-wider relative inline-block pb-2">
              Navigasi
              <span class="absolute bottom-0 left-0 w-8 h-[2px] bg-[#D4AF37]"></span>
            </h4>
          </div>
          <ul class="flex flex-col gap-3 font-body-md text-sm text-[#B8B8B8]">
            <li>
              <a href="#" class="hover:text-[#D4AF37] hover:translate-x-1.5 transition-all duration-300 flex items-center gap-2 group">
                <span class="w-1.5 h-1.5 rounded-full bg-[#D4AF37]/40 group-hover:bg-[#D4AF37] transition-colors"></span>
                Acara Utama
              </a>
            </li>
            <li>
              <a href="#makna" class="hover:text-[#D4AF37] hover:translate-x-1.5 transition-all duration-300 flex items-center gap-2 group">
                <span class="w-1.5 h-1.5 rounded-full bg-[#D4AF37]/40 group-hover:bg-[#D4AF37] transition-colors"></span>
                Makna Acara
              </a>
            </li>
            <li>
              <a href="#jadwal" class="hover:text-[#D4AF37] hover:translate-x-1.5 transition-all duration-300 flex items-center gap-2 group">
                <span class="w-1.5 h-1.5 rounded-full bg-[#D4AF37]/40 group-hover:bg-[#D4AF37] transition-colors"></span>
                Jadwal Acara
              </a>
            </li>
            <?php if ($showKesanPesan == '1'): ?>
            <li>
              <a href="#kesan-pesan" class="hover:text-[#D4AF37] hover:translate-x-1.5 transition-all duration-300 flex items-center gap-2 group">
                <span class="w-1.5 h-1.5 rounded-full bg-[#D4AF37]/40 group-hover:bg-[#D4AF37] transition-colors"></span>
                Kesan &amp; Pesan
              </a>
            </li>
            <?php endif; ?>
            <li>
              <a href="#galeri" class="hover:text-[#D4AF37] hover:translate-x-1.5 transition-all duration-300 flex items-center gap-2 group">
                <span class="w-1.5 h-1.5 rounded-full bg-[#D4AF37]/40 group-hover:bg-[#D4AF37] transition-colors"></span>
                Galeri Tahun Lalu
              </a>
            </li>
            <?php if (!empty($code)): ?>
            <li>
              <a href="#rsvp" class="hover:text-[#D4AF37] hover:translate-x-1.5 transition-all duration-300 flex items-center gap-2 group">
                <span class="w-1.5 h-1.5 rounded-full bg-[#D4AF37]/40 group-hover:bg-[#D4AF37] transition-colors"></span>
                RSVP &amp; Konfirmasi
              </a>
            </li>
            <?php endif; ?>
          </ul>
        </div>

        <!-- Column 3: Contact & Info -->
        <div class="md:col-span-4 flex flex-col gap-6">
          <div>
            <h4 class="font-headline-lg text-[#D4AF37] text-lg font-bold tracking-wider relative inline-block pb-2">
              Lokasi &amp; Informasi
              <span class="absolute bottom-0 left-0 w-8 h-[2px] bg-[#D4AF37]"></span>
            </h4>
          </div>
          <ul class="flex flex-col gap-4 font-body-md text-sm text-[#B8B8B8]">
            <li class="flex gap-3 items-start">
              <span class="material-symbols-outlined text-[#D4AF37] text-lg mt-0.5 shrink-0">pin_drop</span>
              <span>
                Jl. Kota Taman Metropolitan, Cileungsi Kidul, Kec. Cileungsi, Kab. Bogor, Jawa Barat 16820
              </span>
            </li>
            <li class="flex gap-3 items-center">
              <span class="material-symbols-outlined text-[#D4AF37] text-lg shrink-0">language</span>
              <a href="https://www.smkmetland.net" target="_blank" rel="noopener noreferrer" class="hover:text-[#D4AF37] transition-colors">www.smkmetland.net</a>
            </li>
          </ul>
        </div>

      </div>

      <!-- Bottom Section -->
      <div class="flex flex-col md:flex-row items-center justify-between gap-4 pt-8 text-xs font-label-md text-[#B8B8B8]">
        <div>
          &copy; 2026 SMK Pariwisata Metland School.
        </div>
        <div class="flex items-center gap-1">
          <span>Developed by</span>
          <a href="https://www.smkmetland.net" target="_blank" rel="noopener noreferrer" class="text-[#D4AF37] hover:underline font-semibold transition-colors">Metschoo IT Development</a>
        </div>
      </div>
    </div>
  </footer>

</body>
</html>
