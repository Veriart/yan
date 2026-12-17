<?php
// checkin.php
// Guest Attendance Check-in & Ultra High-Performance QR Scanner Page (Dual-Engine jsQR + html5-qrcode)

require_once 'config.php';
session_start();

// Logout Handling
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
    header('Location: checkin.php');
    exit;
}

// Login Handling on checkin.php
$loginError = '';
if (isset($_POST['login'])) {
    $usernameInput = trim($_POST['username'] ?? '');
    $passwordInput = trim($_POST['password'] ?? '');

    if (!empty($usernameInput) && !empty($passwordInput)) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$usernameInput]);
        $user = $stmt->fetch();

        if ($user && password_verify($passwordInput, $user['password'])) {
            session_regenerate_id(true);
            $userRole = !empty($user['role']) ? $user['role'] : 'admin';
            $_SESSION['admin_logged'] = true;
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['name'] = !empty($user['name']) ? $user['name'] : $user['username'];
            $_SESSION['role'] = $userRole;
            $_SESSION['classroom'] = $user['classroom'] ?? null;

            if ($userRole !== 'admin') {
                header('Location: admin.php');
                exit;
            }

            header('Location: checkin.php');
            exit;
        } else {
            $loginError = "Username atau password salah.";
        }
    } else {
        $loginError = "Mohon isi username dan password.";
    }
}

// Check Login Status
$isLogged = isset($_SESSION['admin_logged']) && $_SESSION['admin_logged'] === true;

// If logged in as Wali Kelas / non-admin, redirect to admin.php
if ($isLogged && ($_SESSION['role'] ?? 'admin') !== 'admin') {
    header('Location: admin.php');
    exit;
}

// If NOT logged in, show Login Screen
if (!$isLogged):
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>Login Scanner Kehadiran | Anugerah Yuva Abhipraya Nawasena</title>
    <link href="img/metschoo/Metschoo.png" rel="icon" />
    <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet" />
    <style>
      body { background-color: #0B0B0B; color: #F5F5F5; font-family: 'Poppins', sans-serif; }
    </style>
  </head>
  <body class="min-h-screen flex items-center justify-center p-5 selection:bg-[#D4AF37] selection:text-[#0B0B0B]">
    <div class="w-full max-w-md bg-[#181818] border border-[#D4AF37]/25 rounded-3xl p-8 sm:p-10 shadow-2xl relative overflow-hidden">

      <div class="absolute inset-2 border border-[#2C2C2C] rounded-2xl pointer-events-none"></div>

      <div class="text-center mb-8 relative z-10">
        <img src="img/metschoo/Metschoo.png" alt="Logo" class="w-14 h-14 object-contain mx-auto mb-4" />
        <div class="inline-flex items-center gap-1.5 bg-[#2C2C2C] border border-[#D4AF37]/30 text-[#D4AF37] px-3 py-1 rounded-full text-xxs font-semibold uppercase tracking-widest mb-2">
          <span class="material-symbols-outlined text-xs">qr_code_scanner</span>
          Scanner Kehadiran
        </div>
        <h1 class="font-display font-bold text-[#F5F5F5] text-lg uppercase tracking-wider">Yuva Abhipraya Nawasena</h1>
        <p class="text-xs text-gray-400 mt-1">Masuk dengan akun Admin untuk membuka scanner kehadiran</p>
      </div>

      <?php if (!empty($loginError)): ?>
        <div class="bg-red-600/10 border border-red-600/30 text-red-400 text-xs rounded-xl p-3 mb-6 text-center">
            <?= htmlspecialchars($loginError) ?>
        </div>
      <?php endif; ?>

      <form action="checkin.php" method="POST" class="space-y-5 relative z-10">
        <div>
          <label class="block text-gray-400 text-xs font-semibold uppercase tracking-wider mb-2 px-1">Username</label>
          <input type="text" name="username" required placeholder="Masukkan username admin"
            class="w-full bg-[#2C2C2C] border border-[#D4AF37]/25 rounded-2xl px-4 py-3.5 text-[#F5F5F5] text-sm focus:border-[#D4AF37] focus:ring-1 focus:ring-[#D4AF37]/40 transition-all outline-none" />
        </div>

        <div>
          <label class="block text-gray-400 text-xs font-semibold uppercase tracking-wider mb-2 px-1">Password</label>
          <input type="password" name="password" required placeholder="Masukkan password"
            class="w-full bg-[#2C2C2C] border border-[#D4AF37]/25 rounded-2xl px-4 py-3.5 text-[#F5F5F5] text-sm focus:border-[#D4AF37] focus:ring-1 focus:ring-[#D4AF37]/40 transition-all outline-none" />
        </div>

        <button type="submit" name="login" class="w-full bg-[#D4AF37] text-[#0B0B0B] font-bold py-4 rounded-2xl text-xs tracking-widest uppercase hover:bg-[#E5C76B] active:scale-95 transition-all shadow-lg mt-2 flex items-center justify-center gap-2">
          <span class="material-symbols-outlined text-sm">lock_open</span>
          MASUK & BUKA SCANNER
        </button>
      </form>
      
      <div class="mt-6 text-center">
        <a href="admin.php" class="text-xs text-gray-400 hover:text-[#D4AF37] transition-colors flex items-center justify-center gap-1">
          <span class="material-symbols-outlined text-xs">arrow_back</span>
          Kembali ke Portal Dashboard
        </a>
      </div>
    </div>
  </body>
</html>
<?php
exit;
endif;

// ==========================================
// AUTHENTICATED SCANNER PAGE (ADMIN ONLY)
// ==========================================

$currentUser = $_SESSION['username'] ?? '';
$currentName = $_SESSION['name'] ?? 'Petugas';
$currentRole = $_SESSION['role'] ?? 'admin';
$currentClassroom = $_SESSION['classroom'] ?? null;
$isAdmin = ($currentRole === 'admin');
$isWaliKelas = ($currentRole === 'walikelas');

if (!$isAdmin) {
    header('Location: admin.php');
    exit;
}

$code = $_GET['code'] ?? '';
$directCheckin = null;

if (!empty($code)) {
    $stmt = $pdo->prepare("SELECT * FROM students WHERE code = ?");
    $stmt->execute([$code]);
    $student = $stmt->fetch();

    if ($student) {
        $already_checked_in = ($student['checked_in'] == 1);
        if ($already_checked_in) {
            $now = $student['checked_in_at'];
        } else {
            $now = date('Y-m-d H:i:s');
            $update = $pdo->prepare("UPDATE students SET checked_in = 1, checked_in_at = ? WHERE code = ?");
            $update->execute([$now, $code]);
        }

        $directCheckin = [
            'success' => true,
            'name' => $student['name'],
            'classroom' => $student['classroom'],
            'companion_type' => $student['companion_type'],
            'checked_in_at' => $now,
            'already_checked_in' => $already_checked_in
        ];
    } else {
        $directCheckin = [
            'success' => false,
            'message' => 'Invalid or unknown student code.'
        ];
    }
}

// Fetch recent checked-in students (last 15)
$recentCheckins = $pdo->query("SELECT * FROM students WHERE checked_in = 1 ORDER BY checked_in_at DESC LIMIT 15")->fetchAll();

// Statistics calculation
$totalGuests = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
$totalPresent = $pdo->query("SELECT COUNT(*) FROM students WHERE checked_in = 1")->fetchColumn();

// Class specific statistics for Wali Kelas
$classTotal = 0;
$classPresent = 0;
if ($isWaliKelas && !empty($currentClassroom)) {
    $stmtClassTotal = $pdo->prepare("SELECT COUNT(*) FROM students WHERE classroom = ?");
    $stmtClassTotal->execute([$currentClassroom]);
    $classTotal = $stmtClassTotal->fetchColumn();

    $stmtClassPresent = $pdo->prepare("SELECT COUNT(*) FROM students WHERE classroom = ? AND checked_in = 1");
    $stmtClassPresent->execute([$currentClassroom]);
    $classPresent = $stmtClassPresent->fetchColumn();
}
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>Scanner Kehadiran | Anugerah Yuva Abhipraya Nawasena</title>
    <link href="img/metschoo/Metschoo.png" rel="icon" />
    <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700;800&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet" />
    <script id="tailwind-config">
      tailwind.config = {
        theme: {
          extend: {
            colors: {
              secondary: "#D4AF37", // Gold
              primary: "#0B0B0B",   // Deep Black
              cardBg: "#181818",    // Dark Card
              charcoal: "#2C2C2C",  // Charcoal
              softWhite: "#F5F5F5", // Soft White
            },
            fontFamily: {
              display: ["Playfair Display", "serif"],
              body: ["Poppins", "sans-serif"],
            },
          },
        },
      };
    </script>
    <!-- Dual-Engine QR Scanner Libraries: jsQR (Instant 60FPS) + html5-qrcode -->
    <script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js"></script>
    <script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
    <style>
      body { background-color: #0B0B0B; color: #F5F5F5; font-family: 'Poppins', sans-serif; }
      .custom-scrollbar::-webkit-scrollbar-thumb { background: #D4AF37; border-radius: 3px; }
      
      /* Crisp camera rendering */
      #reader video {
        width: 100% !important;
        height: 100% !important;
        object-fit: cover !important;
        border-radius: 1rem !important;
      }
      #reader canvas {
        display: none !important;
      }
      
      /* Laser scan line */
      @keyframes scanPulse {
        0% { top: 10%; opacity: 0.7; }
        50% { top: 90%; opacity: 1; }
        100% { top: 10%; opacity: 0.7; }
      }
      .laser-line {
        position: absolute;
        left: 5%;
        right: 5%;
        height: 3px;
        background: linear-gradient(90deg, transparent, #D4AF37, #ffffff, #D4AF37, transparent);
        box-shadow: 0 0 16px #D4AF37, 0 0 6px #fff;
        animation: scanPulse 1.6s infinite ease-in-out;
        z-index: 10;
        pointer-events: none;
      }
    </style>
  </head>
  <body class="min-h-screen flex flex-col selection:bg-secondary selection:text-black">
    
    <!-- Top Nav -->
    <header class="border-b border-charcoal bg-[#0B0B0B]/90 sticky top-0 z-40 backdrop-blur-md">
      <div class="max-w-6xl mx-auto px-4 py-3.5 flex items-center justify-between">
        <div class="flex items-center gap-3">
          <img src="img/metschoo/Metschoo.png" alt="Logo" class="w-8 h-8 object-contain" />
          <div>
            <h1 class="font-display font-bold text-softWhite text-base tracking-wide leading-none">Anugerah Yuva Abhipraya Nawasena</h1>
            <div class="flex items-center gap-2 mt-1">
              <span class="text-[9px] uppercase tracking-widest px-2 py-0.5 rounded-full font-bold <?= $isAdmin ? 'bg-secondary/20 text-secondary border border-secondary/40' : 'bg-blue-500/20 text-blue-400 border border-blue-500/40' ?>">
                <?= $isAdmin ? 'Admin' : 'Wali Kelas ' . htmlspecialchars($currentClassroom ?? '') ?>
              </span>
              <span class="text-[10px] text-gray-300 font-medium"><?= htmlspecialchars($currentName) ?></span>
            </div>
          </div>
        </div>
        
        <div class="flex items-center gap-2 sm:gap-3">
          <a href="admin.php" class="text-xs font-semibold bg-white/5 border border-white/10 hover:bg-white/10 text-white px-3 py-1.5 rounded-xl transition-colors flex items-center gap-1">
            <span class="material-symbols-outlined text-sm">dashboard</span>
            <span class="hidden sm:inline">Dashboard</span>
          </a>
          <a href="checkin.php?action=logout" class="text-xs font-semibold text-red-500 hover:text-red-400 bg-red-500/10 border border-red-500/20 px-3 py-1.5 rounded-xl transition-colors flex items-center gap-1">
            <span class="material-symbols-outlined text-sm">logout</span>
            <span class="hidden sm:inline">Logout</span>
          </a>
        </div>
      </div>
    </header>

    <main class="flex-1 max-w-6xl w-full mx-auto p-4 sm:p-6 grid md:grid-cols-12 gap-6 items-start">
      
      <!-- Left Column: Scanner (7 cols) -->
      <section class="md:col-span-7 flex flex-col gap-6">
        
        <!-- Live Scanner Card -->
        <div class="bg-[#141414] border border-secondary/15 rounded-3xl p-5 sm:p-6 shadow-2xl relative">
          
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4 border-b border-secondary/10 pb-3">
            <div class="flex items-center gap-2">
              <span class="material-symbols-outlined text-secondary animate-pulse">qr_code_scanner</span>
              <div>
                <h2 class="font-display font-semibold text-base sm:text-lg text-white">Scanner Tiket Instant</h2>
                <span class="text-[10px] text-secondary font-medium" id="camera-status-label">Siap memindai tiket</span>
              </div>
            </div>
            
            <!-- Controls toolbar -->
            <div class="flex items-center gap-2 flex-wrap sm:flex-nowrap">
              <!-- Camera Dropdown selector -->
              <select id="camera-select" class="text-xs bg-black border border-secondary/30 rounded-xl px-2.5 py-1.5 text-white focus:border-secondary outline-none max-w-[170px] truncate"></select>
              
              <!-- Switch Camera button for mobile -->
              <button id="btn-switch-camera" class="text-xs bg-white/10 hover:bg-white/20 text-white font-semibold p-2 rounded-xl border border-white/10 transition-all flex items-center justify-center" title="Ganti Kamera Belakang / Depan">
                <span class="material-symbols-outlined text-sm">flip_camera_android</span>
              </button>
              
              <!-- Torch / Flash button if available -->
              <button id="btn-torch" class="hidden text-xs bg-white/10 hover:bg-white/20 text-white font-semibold p-2 rounded-xl border border-white/10 transition-all items-center justify-center" title="Nyalakan Lampu Flash">
                <span class="material-symbols-outlined text-sm">flash_on</span>
              </button>
              
              <!-- Start / Stop button -->
              <button id="btn-camera-toggle" class="text-xs bg-secondary text-primary font-bold px-3.5 py-2 rounded-xl hover:scale-105 active:scale-95 transition-all whitespace-nowrap shadow-md flex items-center gap-1">
                <span class="material-symbols-outlined text-sm">videocam</span>
                <span id="btn-camera-label">Mulai Kamera</span>
              </button>
            </div>
          </div>
          
          <!-- Scanner Display Box -->
          <div class="relative w-full aspect-[4/3] bg-black rounded-2xl overflow-hidden border border-white/10 flex flex-col items-center justify-center">
            <div id="reader" class="w-full h-full"></div>
            
            <!-- Laser line overlay when scanning -->
            <div id="laser-overlay" class="laser-line hidden"></div>
            
            <!-- Scanner Viewfinder Box -->
            <div id="viewfinder" class="absolute inset-6 sm:inset-10 border border-secondary/30 rounded-2xl pointer-events-none hidden items-center justify-center">
              <div class="w-5 h-5 border-t-2 border-l-2 border-secondary absolute top-0 left-0 rounded-tl-lg"></div>
              <div class="w-5 h-5 border-t-2 border-r-2 border-secondary absolute top-0 right-0 rounded-tr-lg"></div>
              <div class="w-5 h-5 border-b-2 border-l-2 border-secondary absolute bottom-0 left-0 rounded-bl-lg"></div>
              <div class="w-5 h-5 border-b-2 border-r-2 border-secondary absolute bottom-0 right-0 rounded-br-lg"></div>
            </div>

            <!-- Inactive Placeholder -->
            <div id="scanner-placeholder" class="absolute inset-0 flex flex-col items-center justify-center bg-[#070708] p-6 text-center">
              <div class="w-16 h-16 rounded-full bg-secondary/10 border border-secondary/20 flex items-center justify-center mb-3">
                <span class="material-symbols-outlined text-secondary text-3xl">photo_camera</span>
              </div>
              <p class="text-sm font-semibold text-white">Kamera Belum Aktif</p>
              <p class="text-xs text-gray-500 mt-1 max-w-xs">Klik tombol <strong>"Mulai Kamera"</strong> di atas. Arahkan tiket QR ke kamera, sistem akan mendeteksi seketika.</p>
              <button onclick="document.getElementById('btn-camera-toggle').click()" class="mt-4 bg-secondary text-primary font-bold text-xs uppercase tracking-wider px-5 py-2.5 rounded-xl hover:bg-secondary/90 transition-all shadow-md">
                Buka Kamera Sekarang
              </button>
            </div>
          </div>
          
          <!-- Manual Code Input Field -->
          <div class="mt-5 pt-4 border-t border-white/5">
            <label class="block text-gray-400 text-xxs uppercase tracking-wider mb-1.5">Atau Masukkan Kode Undangan Manual</label>
            <div class="flex gap-2.5">
              <input type="text" id="manual-code" placeholder="Contoh: YAN-BTAZW"
                class="flex-1 bg-[#2C2C2C] border border-secondary/25 rounded-xl px-4 py-2.5 text-softWhite text-xs font-mono focus:border-secondary focus:ring-1 focus:ring-secondary/50 placeholder-gray-400 uppercase" />
              <button id="btn-manual-submit" class="bg-secondary text-primary font-bold text-xs tracking-wider uppercase px-5 py-2.5 rounded-xl hover:bg-[#E5C76B] transition-colors shadow-md">
                Check-in
              </button>
            </div>
          </div>
        </div>

        <!-- Scanning Status Tip -->
        <div class="bg-[#141414] border border-secondary/10 rounded-2xl p-4 flex flex-col gap-2">
          <div class="flex items-center justify-between text-xs text-gray-400">
            <span class="flex items-center gap-1.5 font-semibold text-white">
              <span class="material-symbols-outlined text-secondary text-sm">bolt</span>
              Scanner Instant Super Cepat (Dual Engine jsQR + Hardware)
            </span>
            <button onclick="toggleDiagLog()" class="text-secondary text-[11px] hover:underline">Log Sistem</button>
          </div>
          <div class="bg-black/60 border border-white/5 rounded-xl p-3 text-[10px] font-mono text-gray-400 max-h-[110px] overflow-y-auto hidden" id="diagnostic-log-container">
            <div id="diagnostic-log" class="space-y-0.5"></div>
          </div>
        </div>

      </section>

      <!-- Right Column: Live History & Statistics (5 cols) -->
      <section class="md:col-span-5 flex flex-col gap-6">
        
        <!-- Live Statistics Counter -->
        <div class="grid <?= $isWaliKelas ? 'grid-cols-2' : 'grid-cols-2' ?> gap-3">
          
          <?php if ($isWaliKelas): ?>
            <!-- Class Stats for Wali Kelas -->
            <div class="bg-[#141414] border border-blue-500/20 rounded-2xl p-4 text-center shadow-lg">
              <p class="text-xxs uppercase tracking-widest text-blue-400 mb-1">Hadir Kelas <?= htmlspecialchars($currentClassroom ?? '') ?></p>
              <p class="text-2xl font-bold font-display text-white" id="stat-class-present"><?= $classPresent ?> <span class="text-sm font-normal text-gray-500">/ <?= $classTotal ?></span></p>
            </div>
            <div class="bg-[#141414] border border-secondary/15 rounded-2xl p-4 text-center shadow-lg">
              <p class="text-xxs uppercase tracking-widest text-secondary mb-1">Total Hadir Semua</p>
              <p class="text-2xl font-bold font-display text-secondary" id="stat-present"><?= $totalPresent ?> <span class="text-sm font-normal text-gray-500">/ <?= $totalGuests ?></span></p>
            </div>
          <?php else: ?>
            <!-- Global Stats for Admin -->
            <div class="bg-[#141414] border border-secondary/20 rounded-2xl p-4 text-center shadow-lg">
              <p class="text-xxs uppercase tracking-widest text-secondary mb-1">Total Hadir</p>
              <p class="text-2xl font-bold font-display text-secondary" id="stat-present"><?= $totalPresent ?></p>
            </div>
            <div class="bg-[#141414] border border-secondary/10 rounded-2xl p-4 text-center shadow-lg">
              <p class="text-xxs uppercase tracking-widest text-gray-500 mb-1">Total Undangan</p>
              <p class="text-2xl font-bold font-display text-white" id="stat-total"><?= $totalGuests ?></p>
            </div>
          <?php endif; ?>

        </div>

        <!-- Recent Checkins -->
        <div class="bg-[#141414] border border-secondary/15 rounded-3xl p-5 shadow-2xl">
          <div class="flex items-center justify-between mb-4 border-b border-secondary/10 pb-3">
            <h3 class="font-display font-semibold text-base text-white flex items-center gap-2">
              <span class="material-symbols-outlined text-secondary text-lg">history</span>
              Check-in Terkini
            </h3>
            <span class="text-[10px] bg-secondary/10 text-secondary border border-secondary/20 px-2 py-0.5 rounded-full uppercase tracking-wider font-semibold">Live</span>
          </div>

          <div class="max-h-[380px] overflow-y-auto custom-scrollbar pr-1 flex flex-col gap-2.5" id="checkin-list">
            <?php if (empty($recentCheckins)): ?>
              <div id="no-checkins" class="text-center py-12 text-gray-600 text-xs">
                Belum ada tamu yang check-in.
              </div>
            <?php else: ?>
              <?php foreach ($recentCheckins as $check): ?>
                <?php
                  $comp = 'Tanpa Pendamping';
                  if ($check['companion_type'] === 'father') $comp = 'Ayah';
                  elseif ($check['companion_type'] === 'mother') $comp = 'Ibu';
                  elseif ($check['companion_type'] === 'sibling') $comp = 'Saudara';
                  elseif ($check['companion_type'] === 'parents') $comp = 'Orang Tua';
                  
                  $isMyClass = ($isWaliKelas && $check['classroom'] === $currentClassroom);
                ?>
                <div class="bg-[#0C0C0C] border <?= $isMyClass ? 'border-secondary/40 bg-secondary/5' : 'border-white/5' ?> rounded-xl p-3 flex justify-between items-center transition-all duration-300">
                  <div class="flex-1 min-w-0 pr-3">
                    <div class="flex items-center gap-1.5">
                      <h4 class="text-white text-xs font-bold truncate uppercase"><?= htmlspecialchars($check['name']) ?></h4>
                      <?php if ($isMyClass): ?>
                        <span class="text-[8px] bg-secondary text-black font-bold px-1.5 py-0.2 rounded">KELAS SAYA</span>
                      <?php endif; ?>
                    </div>
                    <p class="text-[10px] text-gray-400 mt-0.5"><?= htmlspecialchars($check['classroom']) ?> • <span class="text-secondary/70"><?= $comp ?></span></p>
                  </div>
                  <div class="text-right flex flex-col items-end">
                    <span class="text-[10px] text-gray-400 font-medium"><?= date('H:i:s', strtotime($check['checked_in_at'])) ?></span>
                    <span class="text-[9px] text-[#25D366] font-semibold uppercase tracking-wider mt-0.5 bg-[#25D366]/10 px-1.5 py-0.5 rounded-full">Hadir</span>
                  </div>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>

      </section>

    </main>

    <!-- Scan Results Modal Overlay -->
    <div id="result-modal" class="fixed inset-0 bg-black/95 z-50 hidden items-center justify-center p-5 backdrop-blur-md">
      <div id="result-card" class="bg-[#141414] border-2 max-w-sm w-full p-8 rounded-3xl text-center shadow-2xl transition-all duration-500 transform scale-95 opacity-0">
        <span id="result-icon" class="material-symbols-outlined text-6xl mb-4">check_circle</span>
        
        <h3 id="result-title" class="font-display font-bold text-2xl text-white mb-1">CHECK-IN BERHASIL</h3>
        <p id="result-subtitle" class="text-xs text-gray-400 uppercase tracking-widest mb-6">Informasi Kehadiran</p>
        
        <!-- Details box -->
        <div class="bg-black/40 border border-white/5 rounded-2xl p-4 text-left mb-6 space-y-2">
          <div>
            <span class="text-[9px] text-gray-500 uppercase tracking-wider">Nama Tamu / Siswa</span>
            <p id="res-name" class="text-white font-bold text-sm uppercase break-words">-</p>
          </div>
          <div class="grid grid-cols-2 gap-2">
            <div>
              <span class="text-[9px] text-gray-500 uppercase tracking-wider">Kelas</span>
              <p id="res-class" class="text-white font-bold text-xs uppercase">-</p>
            </div>
            <div>
              <span class="text-[9px] text-gray-500 uppercase tracking-wider">Pendamping</span>
              <p id="res-companion" class="text-secondary font-bold text-xs uppercase">-</p>
            </div>
          </div>
          <div>
            <span class="text-[9px] text-gray-500 uppercase tracking-wider">Waktu Masuk</span>
            <p id="res-time" class="text-white text-xs font-semibold">-</p>
          </div>
        </div>
        
        <button id="btn-close-modal" class="w-full bg-secondary text-primary font-bold py-3.5 rounded-xl text-xs tracking-widest uppercase hover:bg-secondary/90 transition-all shadow-lg">
          Lanjut Scan Berikutnya
        </button>
      </div>
    </div>

    <!-- Direct Check-in alert on load if visited via QR code directly -->
    <?php if ($directCheckin): ?>
      <script>
        window.addEventListener("DOMContentLoaded", () => {
          const directData = <?= json_encode($directCheckin) ?>;
          displayCheckinResult(directData);
          const cleanUrl = window.location.protocol + "//" + window.location.host + window.location.pathname;
          window.history.replaceState({ path: cleanUrl }, '', cleanUrl);
        });
      </script>
    <?php endif; ?>

    <script>
      let html5QrcodeScanner = null;
      let isScanning = false;
      let isProcessingScan = false;
      let availableCameras = [];
      let activeTrack = null;
      let torchEnabled = false;
      let jsQRAnimationId = null;
      let offscreenCanvas = document.createElement("canvas");
      let offscreenCtx = offscreenCanvas.getContext("2d", { willReadFrequently: true });

      const btnCameraToggle = document.getElementById("btn-camera-toggle");
      const btnCameraLabel = document.getElementById("btn-camera-label");
      const btnSwitchCamera = document.getElementById("btn-switch-camera");
      const btnTorch = document.getElementById("btn-torch");
      const scannerPlaceholder = document.getElementById("scanner-placeholder");
      const laserOverlay = document.getElementById("laser-overlay");
      const viewfinder = document.getElementById("viewfinder");
      const cameraSelect = document.getElementById("camera-select");
      const cameraStatusLabel = document.getElementById("camera-status-label");

      // Ultra-low latency Sound FX via Web Audio API
      let audioCtx = null;
      function getAudioContext() {
        if (!audioCtx) {
          audioCtx = new (window.AudioContext || window.webkitAudioContext)();
        }
        if (audioCtx.state === 'suspended') {
          audioCtx.resume();
        }
        return audioCtx;
      }

      function playSuccessBeep() {
        try {
          const ctx = getAudioContext();
          const osc = ctx.createOscillator();
          const gain = ctx.createGain();
          osc.type = 'sine';
          osc.frequency.setValueAtTime(880, ctx.currentTime);
          osc.frequency.exponentialRampToValueAtTime(1400, ctx.currentTime + 0.10);
          gain.gain.setValueAtTime(0.2, ctx.currentTime);
          gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.22);
          osc.connect(gain);
          gain.connect(ctx.destination);
          osc.start();
          osc.stop(ctx.currentTime + 0.22);
        } catch(e) {}
      }

      function playErrorBeep() {
        try {
          const ctx = getAudioContext();
          const osc = ctx.createOscillator();
          const gain = ctx.createGain();
          osc.type = 'sawtooth';
          osc.frequency.setValueAtTime(180, ctx.currentTime);
          osc.frequency.setValueAtTime(120, ctx.currentTime + 0.12);
          gain.gain.setValueAtTime(0.25, ctx.currentTime);
          gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.35);
          osc.connect(gain);
          gain.connect(ctx.destination);
          osc.start();
          osc.stop(ctx.currentTime + 0.35);
        } catch(e) {}
      }

      function logDiag(msg, isError = false) {
        console.log(msg);
        const logEl = document.getElementById("diagnostic-log");
        if (logEl) {
          const color = isError ? "text-red-400 font-semibold" : "text-gray-300";
          logEl.innerHTML += `<div class="${color}">[${new Date().toLocaleTimeString()}] ${msg}</div>`;
          const container = document.getElementById("diagnostic-log-container");
          if (container) container.scrollTop = container.scrollHeight;
        }
      }

      function toggleDiagLog() {
        const container = document.getElementById("diagnostic-log-container");
        container.classList.toggle("hidden");
      }

      // Initial Camera list loading
      async function populateCameraList() {
        if (!navigator.mediaDevices || !navigator.mediaDevices.enumerateDevices) {
          return;
        }

        try {
          const devices = await Html5Qrcode.getCameras();
          availableCameras = devices || [];
          logDiag(`Total kamera fisik terdeteksi: ${availableCameras.length}`);
          
          cameraSelect.innerHTML = "";

          // 1. Always provide Auto Back and Auto Front options
          const optEnv = document.createElement("option");
          optEnv.value = "facing_environment";
          optEnv.innerText = "⭐ Kamera Belakang (Otomatis)";
          cameraSelect.appendChild(optEnv);

          const optUser = document.createElement("option");
          optUser.value = "facing_user";
          optUser.innerText = "🤳 Kamera Depan (Otomatis)";
          cameraSelect.appendChild(optUser);

          // 2. Add specific device cameras if found
          let foundRear = false;
          availableCameras.forEach((dev, idx) => {
            const opt = document.createElement("option");
            opt.value = dev.id;
            
            const labelLower = (dev.label || "").toLowerCase();
            let displayLabel = dev.label || `Kamera ${idx + 1}`;

            const isRear = labelLower.includes("back") || 
                          labelLower.includes("rear") || 
                          labelLower.includes("belakang") || 
                          labelLower.includes("environment") ||
                          labelLower.includes("0, facing back") ||
                          labelLower.includes("camera2 0");

            const isFront = labelLower.includes("front") || 
                           labelLower.includes("depan") || 
                           labelLower.includes("user") ||
                           labelLower.includes("facing front") ||
                           labelLower.includes("camera2 1");

            if (isRear) {
              displayLabel = `📷 Belakang: ${dev.label || 'Lensa ' + (idx + 1)}`;
              foundRear = true;
            } else if (isFront) {
              displayLabel = `🤳 Depan: ${dev.label || 'Lensa ' + (idx + 1)}`;
            }

            opt.innerText = displayLabel;
            cameraSelect.appendChild(opt);
          });

          // Always default to auto environment on mobile
          cameraSelect.value = "facing_environment";

        } catch (err) {
          logDiag(`Query getCameras: ${err.message}`, true);
        }
      }

      document.addEventListener("DOMContentLoaded", () => {
        populateCameraList();
      });

      // Camera Toggle Button Handler
      btnCameraToggle.addEventListener("click", () => {
        getAudioContext();
        if (!isScanning) {
          startScanner();
        } else {
          stopScanner();
        }
      });

      // Switch Camera (Flip) Button Handler
      btnSwitchCamera.addEventListener("click", async () => {
        getAudioContext();
        if (cameraSelect.options.length <= 1) {
          await populateCameraList();
        }
        
        let nextIndex = (cameraSelect.selectedIndex + 1) % cameraSelect.options.length;
        cameraSelect.selectedIndex = nextIndex;
        logDiag(`Beralih ke kamera: ${cameraSelect.options[nextIndex].innerText}`);
        
        if (isScanning) {
          await stopScanner();
          startScanner();
        }
      });

      // Camera Selection Dropdown Change
      cameraSelect.addEventListener("change", async () => {
        if (isScanning) {
          await stopScanner();
          startScanner();
        }
      });

      // Real-time direct jsQR frame loop (60 FPS analysis)
      function startJsQRLoop() {
        if (jsQRAnimationId) cancelAnimationFrame(jsQRAnimationId);

        function scanFrame() {
          if (!isScanning || isProcessingScan) return;

          const videoEl = document.querySelector("#reader video");
          if (videoEl && videoEl.readyState === videoEl.HAVE_ENOUGH_DATA) {
            const vWidth = videoEl.videoWidth;
            const vHeight = videoEl.videoHeight;

            if (vWidth > 0 && vHeight > 0) {
              // Scale down slightly to 640px for extreme jsQR speed
              const maxDim = 640;
              let sWidth = vWidth;
              let sHeight = vHeight;
              if (sWidth > maxDim || sHeight > maxDim) {
                const ratio = Math.min(maxDim / sWidth, maxDim / sHeight);
                sWidth = Math.floor(sWidth * ratio);
                sHeight = Math.floor(sHeight * ratio);
              }

              if (offscreenCanvas.width !== sWidth || offscreenCanvas.height !== sHeight) {
                offscreenCanvas.width = sWidth;
                offscreenCanvas.height = sHeight;
              }

              offscreenCtx.drawImage(videoEl, 0, 0, sWidth, sHeight);
              const imgData = offscreenCtx.getImageData(0, 0, sWidth, sHeight);

              if (typeof jsQR !== 'undefined') {
                const code = jsQR(imgData.data, imgData.width, imgData.height, {
                  inversionAttempts: "attemptBoth"
                });

                if (code && code.data && code.data.trim() !== "") {
                  logDiag(`jsQR instant match: ${code.data}`);
                  onScanSuccess(code.data);
                  return;
                }
              }
            }
          }

          if (isScanning && !isProcessingScan) {
            jsQRAnimationId = requestAnimationFrame(scanFrame);
          }
        }

        jsQRAnimationId = requestAnimationFrame(scanFrame);
      }

      // Start Scanner Core Function (Dual-Engine jsQR + html5-qrcode)
      async function startScanner() {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
          alert("⚠️ Browser Anda membatasi akses kamera pada koneksi HTTP tidak aman.\n\nPastikan membuka melalui http://localhost atau menggunakan HTTPS.");
          return;
        }

        scannerPlaceholder.classList.add("hidden");
        laserOverlay.classList.remove("hidden");
        viewfinder.classList.remove("hidden");
        viewfinder.classList.add("flex");
        
        btnCameraToggle.disabled = true;
        btnCameraLabel.innerText = "Menghubungkan...";
        cameraStatusLabel.innerText = "Mengaktifkan sensor...";

        const selectedVal = cameraSelect.value;
        const isMobile = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);

        let cameraConfig;
        if (selectedVal === "facing_environment" || (!selectedVal && isMobile)) {
          cameraConfig = { facingMode: "environment" };
        } else if (selectedVal === "facing_user") {
          cameraConfig = { facingMode: "user" };
        } else if (selectedVal && selectedVal !== "facing_environment") {
          cameraConfig = { deviceId: { exact: selectedVal } };
        } else {
          cameraConfig = { facingMode: "environment" };
        }

        html5QrcodeScanner = new Html5Qrcode("reader");

        const qrConfig = {
          fps: 30,
          videoConstraints: {
            facingMode: (cameraConfig.facingMode) ? cameraConfig.facingMode : undefined,
            deviceId: (cameraConfig.deviceId) ? cameraConfig.deviceId : undefined,
            width: { ideal: 1280, min: 640 },
            height: { ideal: 720, min: 480 },
            focusMode: "continuous"
          },
          experimentalFeatures: {
            useBarCodeDetectorIfSupported: true
          }
        };

        try {
          await html5QrcodeScanner.start(cameraConfig, qrConfig, onScanSuccess, onScanFailure);
          
          isScanning = true;
          isProcessingScan = false;
          btnCameraToggle.disabled = false;
          btnCameraLabel.innerText = "Matikan Kamera";
          btnCameraToggle.classList.replace("bg-secondary", "bg-red-600");
          btnCameraToggle.classList.replace("text-primary", "text-white");
          cameraStatusLabel.innerText = "Scanner Instant Aktif";
          logDiag("Dual-Engine Scanner aktif!");

          // Start direct frame analyzer
          startJsQRLoop();

          // Apply Continuous Autofocus & Torch capability
          try {
            const stream = html5QrcodeScanner.localMediaStream;
            if (stream) {
              const tracks = stream.getVideoTracks();
              if (tracks && tracks.length > 0) {
                activeTrack = tracks[0];
                const capabilities = activeTrack.getCapabilities ? activeTrack.getCapabilities() : {};
                
                if (capabilities.focusMode && capabilities.focusMode.includes('continuous')) {
                  activeTrack.applyConstraints({ advanced: [{ focusMode: 'continuous' }] }).catch(()=>{});
                }
                
                if (capabilities.torch) {
                  btnTorch.classList.remove("hidden");
                  btnTorch.classList.add("flex");
                }
              }
            }
          } catch(e) {}

        } catch (err) {
          logDiag(`Gagal start kamera: ${err.name || err} - ${err.message || ''}`, true);
          
          if (selectedVal && selectedVal !== "facing_environment") {
            try {
              await html5QrcodeScanner.start({ facingMode: "environment" }, qrConfig, onScanSuccess, onScanFailure);
              isScanning = true;
              isProcessingScan = false;
              btnCameraToggle.disabled = false;
              btnCameraLabel.innerText = "Matikan Kamera";
              btnCameraToggle.classList.replace("bg-secondary", "bg-red-600");
              btnCameraToggle.classList.replace("text-primary", "text-white");
              cameraStatusLabel.innerText = "Scanner Aktif (Kamera Belakang)";
              startJsQRLoop();
              return;
            } catch (fallbackErr) {}
          }

          btnCameraToggle.disabled = false;
          btnCameraLabel.innerText = "Mulai Kamera";
          scannerPlaceholder.classList.remove("hidden");
          laserOverlay.classList.add("hidden");
          viewfinder.classList.add("hidden");
          cameraStatusLabel.innerText = "Kamera Gagal Dibuka";
          
          alert("Gagal mengaktifkan kamera. Pastikan telah mengizinkan akses kamera pada browser.");
        }
      }

      async function stopScanner() {
        laserOverlay.classList.add("hidden");
        viewfinder.classList.add("hidden");
        if (jsQRAnimationId) {
          cancelAnimationFrame(jsQRAnimationId);
          jsQRAnimationId = null;
        }
        
        if (html5QrcodeScanner && isScanning) {
          btnCameraToggle.disabled = true;
          try {
            await html5QrcodeScanner.stop();
            html5QrcodeScanner.clear();
          } catch (e) {
            console.warn("Stop scanner error:", e);
          }
          isScanning = false;
          isProcessingScan = false;
          btnCameraToggle.disabled = false;
          btnCameraLabel.innerText = "Mulai Kamera";
          btnCameraToggle.classList.replace("bg-red-600", "bg-secondary");
          btnCameraToggle.classList.replace("text-white", "text-primary");
          scannerPlaceholder.classList.remove("hidden");
          cameraStatusLabel.innerText = "Kamera dinonaktifkan";
          btnTorch.classList.add("hidden");
        }
      }

      // Flash / Torch Toggle
      btnTorch.addEventListener("click", () => {
        if (activeTrack && activeTrack.applyConstraints) {
          torchEnabled = !torchEnabled;
          activeTrack.applyConstraints({
            advanced: [{ torch: torchEnabled }]
          }).then(() => {
            btnTorch.classList.toggle("bg-yellow-500/30", torchEnabled);
            btnTorch.classList.toggle("text-yellow-400", torchEnabled);
          }).catch(err => console.error("Torch error:", err));
        }
      });

      // Lightning Fast QR Scan Success Callback
      function onScanSuccess(decodedText, decodedResult) {
        if (isProcessingScan) return;
        isProcessingScan = true;

        // Visual flash feedback
        viewfinder.classList.replace("border-secondary/30", "border-[#25D366]");
        laserOverlay.classList.add("hidden");

        // Parse code immediately (extract clean student code if wrapped in URL)
        let code = decodedText;
        if (decodedText.includes('code=')) {
          const urlParams = new URLSearchParams(decodedText.split('?')[1]);
          code = urlParams.get('code') || decodedText;
        }

        // Pause scanner & Submit checkin simultaneously
        stopScanner();
        submitCheckin(code);
      }

      function onScanFailure(error) {
        // Continuous frame analysis
      }

      // Submit Check-in via AJAX API
      function submitCheckin(code) {
        fetch('api.php?action=checkin', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ code: code })
        })
        .then(response => response.json())
        .then(data => {
          displayCheckinResult(data);
          if (data.success) {
            updateCheckinHistory();
          }
        })
        .catch(err => {
          console.error(err);
          playErrorBeep();
          alert("Koneksi bermasalah. Periksa jaringan Anda.");
          isProcessingScan = false;
          startScanner();
        });
      }

      // Display Modal Result
      function displayCheckinResult(data) {
        const modal = document.getElementById("result-modal");
        const card = document.getElementById("result-card");
        const icon = document.getElementById("result-icon");
        const title = document.getElementById("result-title");
        const resName = document.getElementById("res-name");
        const resClass = document.getElementById("res-class");
        const resCompanion = document.getElementById("res-companion");
        const resTime = document.getElementById("res-time");

        if (data.success) {
          if (data.student.already_checked_in) {
            playErrorBeep();
            title.innerText = "SUDAH PERNAH ABSEN";
            title.className = "font-display font-bold text-2xl text-yellow-500 mb-1";
            icon.innerText = "warning";
            icon.className = "material-symbols-outlined text-6xl mb-4 text-yellow-500 bg-yellow-500/5 rounded-full p-2";
            card.className = "bg-[#141414] border-2 border-yellow-500/30 max-w-sm w-full p-8 rounded-3xl text-center shadow-2xl transition-all duration-500 transform scale-95 opacity-0";
          } else {
            playSuccessBeep();
            title.innerText = "CHECK-IN BERHASIL";
            title.className = "font-display font-bold text-2xl text-[#25D366] mb-1";
            icon.innerText = "check_circle";
            icon.className = "material-symbols-outlined text-6xl mb-4 text-[#25D366] bg-[#25D366]/5 rounded-full p-2";
            card.className = "bg-[#141414] border-2 border-[#25D366]/30 max-w-sm w-full p-8 rounded-3xl text-center shadow-2xl transition-all duration-500 transform scale-95 opacity-0";
          }
          
          resName.innerText = data.student.name;
          resClass.innerText = data.student.classroom;
          
          let companionName = "Tanpa Pendamping";
          if (data.student.companion_type === 'father') companionName = "Ayah";
          else if (data.student.companion_type === 'mother') companionName = "Ibu";
          else if (data.student.companion_type === 'sibling') companionName = "Saudara / Kerabat";
          else if (data.student.companion_type === 'parents') companionName = "Orang Tua / Wali";
          resCompanion.innerText = companionName;
          
          const checkinTime = new Date(data.student.checked_in_at);
          resTime.innerText = checkinTime.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' }) + ' WIB';
        } else {
          playErrorBeep();
          title.innerText = "SCAN GAGAL";
          title.className = "font-display font-bold text-2xl text-red-500 mb-1";
          icon.innerText = "error";
          icon.className = "material-symbols-outlined text-6xl mb-4 text-red-500 bg-red-500/5 rounded-full p-2";
          card.className = "bg-[#141414] border-2 border-red-600/30 max-w-sm w-full p-8 rounded-3xl text-center shadow-2xl transition-all duration-500 transform scale-95 opacity-0";
          
          resName.innerText = data.message || "Kode tidak valid.";
          resClass.innerText = "UNKNOWN";
          resCompanion.innerText = "-";
          resTime.innerText = "-";
        }

        modal.classList.remove("hidden");
        modal.classList.add("flex");
        setTimeout(() => {
          card.classList.replace("scale-95", "scale-100");
          card.classList.replace("opacity-0", "opacity-100");
        }, 30);
      }

      // Close Modal & Restart Scanner
      document.getElementById("btn-close-modal").addEventListener("click", () => {
        const modal = document.getElementById("result-modal");
        const card = document.getElementById("result-card");
        
        card.classList.replace("scale-100", "scale-95");
        card.classList.replace("opacity-100", "opacity-0");
        
        setTimeout(() => {
          modal.classList.remove("flex");
          modal.classList.add("hidden");
          viewfinder.classList.replace("border-[#25D366]", "border-secondary/30");
          isProcessingScan = false;
          startScanner();
        }, 100);
      });

      // Manual Input Handlers
      document.getElementById("btn-manual-submit").addEventListener("click", () => {
        getAudioContext();
        const codeInput = document.getElementById("manual-code");
        const code = codeInput.value.trim().toUpperCase();
        if (code !== "") {
          submitCheckin(code);
          codeInput.value = "";
        }
      });

      document.getElementById("manual-code").addEventListener("keypress", (e) => {
        if (e.key === 'Enter') {
          document.getElementById("btn-manual-submit").click();
        }
      });

      // Live Refresh Statistics & Check-in List
      function updateCheckinHistory() {
        fetch(window.location.href)
        .then(response => response.text())
        .then(html => {
          const parser = new DOMParser();
          const doc = parser.parseFromString(html, 'text/html');
          
          const newList = doc.getElementById('checkin-list');
          if (newList) {
            document.getElementById('checkin-list').innerHTML = newList.innerHTML;
          }

          const newPresent = doc.getElementById('stat-present');
          if (newPresent) {
            document.getElementById('stat-present').innerHTML = newPresent.innerHTML;
          }

          const newClassPresent = doc.getElementById('stat-class-present');
          if (newClassPresent) {
            document.getElementById('stat-class-present').innerHTML = newClassPresent.innerHTML;
          }
        })
        .catch(err => console.error("Error refreshing lists:", err));
      }
    </script>
  </body>
</html>
