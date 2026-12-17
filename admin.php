<?php
// admin.php
// Admin Dashboard & Wali Kelas Portal for Anugerah Yuva Abhipraya Nawasena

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
    header('Location: admin.php');
    exit;
}

// Login Handling
if (isset($_POST['login'])) {
    $usernameInput = trim($_POST['username'] ?? '');
    $passwordInput = trim($_POST['password'] ?? '');

    if (!empty($usernameInput) && !empty($passwordInput)) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$usernameInput]);
        $user = $stmt->fetch();

        if ($user && password_verify($passwordInput, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['admin_logged'] = true;
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['name'] = !empty($user['name']) ? $user['name'] : $user['username'];
            $_SESSION['role'] = !empty($user['role']) ? $user['role'] : 'admin';
            $_SESSION['classroom'] = $user['classroom'] ?? null;
            header('Location: admin.php');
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

// If not logged in, render Login View
if (!$isLogged):
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>Login Portal | Anugerah Yuva Abhipraya Nawasena</title>
    <link href="img/metschoo/Metschoo.png" rel="icon" />
    <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
    <style>
      body { background-color: #0B0B0B; color: #F5F5F5; font-family: 'Poppins', sans-serif; }
    </style>
  </head>
  <body class="min-h-screen flex items-center justify-center p-5 selection:bg-[#D4AF37] selection:text-[#0B0B0B]">
    <div class="w-full max-w-md bg-[#181818] border border-[#D4AF37]/25 rounded-3xl p-8 sm:p-10 shadow-2xl relative overflow-hidden">
      <div class="absolute inset-2 border border-[#2C2C2C] rounded-2xl pointer-events-none"></div>

      <div class="text-center mb-8 relative z-10">
        <img src="img/metschoo/Metschoo.png" alt="Logo" class="w-14 h-14 object-contain mx-auto mb-4" />
        <h1 class="font-display font-bold text-[#F5F5F5] text-lg uppercase tracking-wider">Yuva Abhipraya Nawasena</h1>
        <p class="text-[11px] text-[#D4AF37] tracking-widest uppercase mt-1">Portal Admin &amp; Wali Kelas &bull; SMK Pariwisata Metland School</p>
      </div>

      <?php if (!empty($loginError)): ?>
        <div class="bg-red-600/10 border border-red-600/30 text-red-400 text-xs rounded-xl p-3 mb-6 text-center">
            <?= htmlspecialchars($loginError) ?>
        </div>
      <?php endif; ?>

      <form action="admin.php" method="POST" class="space-y-5 relative z-10">
        <div>
          <label class="block text-[#B8B8B8] text-xs font-semibold uppercase tracking-wider mb-2 px-1">Username</label>
          <input type="text" name="username" required placeholder="Masukkan username"
            class="w-full bg-[#2C2C2C] border border-[#D4AF37]/25 rounded-2xl px-4 py-3.5 text-[#F5F5F5] text-sm focus:border-[#D4AF37] focus:ring-1 focus:ring-[#D4AF37]/40 transition-all outline-none" />
        </div>

        <div>
          <label class="block text-[#B8B8B8] text-xs font-semibold uppercase tracking-wider mb-2 px-1">Password</label>
          <input type="password" name="password" required placeholder="Masukkan password"
            class="w-full bg-[#2C2C2C] border border-[#D4AF37]/25 rounded-2xl px-4 py-3.5 text-[#F5F5F5] text-sm focus:border-[#D4AF37] focus:ring-1 focus:ring-[#D4AF37]/40 transition-all outline-none" />
        </div>

        <button type="submit" name="login" class="w-full bg-[#D4AF37] text-[#0B0B0B] font-bold py-4 rounded-2xl text-xs tracking-widest uppercase hover:bg-[#E5C76B] active:scale-95 transition-all shadow-lg mt-2">
          MASUK KE PORTAL
        </button>
      </form>
    </div>
  </body>
</html>
<?php
exit;
endif;

// ==========================================
// LOGGED IN USER CONTEXT & ACTIONS
// ==========================================

$currentUserId = (int)($_SESSION['user_id'] ?? 0);
$currentUser = $_SESSION['username'] ?? '';
$currentName = $_SESSION['name'] ?? 'User';
$currentRole = $_SESSION['role'] ?? 'admin';
$currentClassroom = $_SESSION['classroom'] ?? null;
$isAdmin = ($currentRole === 'admin');
$isWaliKelas = ($currentRole === 'walikelas');

$alert = '';
$alertType = 'success'; // success, error
$activeTab = $_GET['tab'] ?? 'students';

/**
 * Helper to validate and save uploaded gallery image into uploads/gallery/.
 * Returns [success => bool, path => string, error => string].
 */
function handleGalleryUpload($fileInputName) {
    if (!isset($_FILES[$fileInputName]) || $_FILES[$fileInputName]['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'path' => '', 'error' => 'Mohon pilih file gambar yang valid untuk diunggah.'];
    }

    $file = $_FILES[$fileInputName];
    if ($file['size'] > 10 * 1024 * 1024) {
        return ['success' => false, 'path' => '', 'error' => 'Ukuran file terlalu besar. Maksimal 10 MB.'];
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    if (!in_array($ext, $allowedExts, true)) {
        return ['success' => false, 'path' => '', 'error' => 'Format gambar harus JPG, JPEG, PNG, WEBP, atau GIF.'];
    }

    if (@getimagesize($file['tmp_name']) === false) {
        return ['success' => false, 'path' => '', 'error' => 'File yang dipilih bukan gambar yang valid.'];
    }

    $uploadDir = __DIR__ . '/uploads/gallery';
    if (!is_dir($uploadDir)) {
        if (!@mkdir($uploadDir, 0755, true)) {
            return ['success' => false, 'path' => '', 'error' => 'Gagal membuat direktori uploads/gallery.'];
        }
    }

    try {
        $randHex = bin2hex(random_bytes(4));
    } catch (Exception $e) {
        $randHex = uniqid();
    }

    $filename = 'gallery_' . date('Ymd_His') . '_' . $randHex . '.' . $ext;
    $targetPath = $uploadDir . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        return ['success' => false, 'path' => '', 'error' => 'Gagal memindahkan file gambar ke server.'];
    }

    return ['success' => true, 'path' => 'uploads/gallery/' . $filename, 'error' => ''];
}

/**
 * Remove an uploaded gallery image file safely if stored inside uploads/gallery/.
 */
function removeGalleryFileIfManaged($relativePath) {
    if (!empty($relativePath) && strpos($relativePath, 'uploads/gallery/') === 0) {
        $fullPath = __DIR__ . '/' . $relativePath;
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }
}

// ==========================================
// EXPORT HANDLERS: EXCEL & PDF DAFTAR HADIR
// ==========================================
if (isset($_GET['action']) && in_array($_GET['action'], ['export_excel', 'export_pdf'])) {
    require_once 'export.php';
    handleExport($pdo, $_GET['action'], $isWaliKelas, $currentClassroom, $currentName);
}

// Read current settings
$showKesanPesan = getSetting($pdo, 'show_kesan_pesan', '1');
$eventStartDatetime = getSetting($pdo, 'event_start_datetime', '2026-12-22 08:00:00');
$eventEndTime = getSetting($pdo, 'event_end_time', '12:00');
$eventVenue = getSetting($pdo, 'event_venue', 'SMK Pariwisata Metland School');

// ----------------------------------------------------
// ACTIONS: ALL LOGGED IN USERS (OWN PASSWORD)
// ----------------------------------------------------
if (isset($_POST['update_own_password'])) {
    $currentPassword = trim($_POST['current_password'] ?? '');
    $newPassword = trim($_POST['new_password'] ?? '');
    $confirmPassword = trim($_POST['confirm_password'] ?? '');

    if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
        $alert = 'Mohon lengkapi semua kolom password.';
        $alertType = 'error';
    } elseif (strlen($newPassword) < 6) {
        $alert = 'Password baru minimal 6 karakter.';
        $alertType = 'error';
    } elseif ($newPassword !== $confirmPassword) {
        $alert = 'Konfirmasi password baru tidak cocok.';
        $alertType = 'error';
    } else {
        try {
            $stmtUser = $pdo->prepare("SELECT id, username, password FROM users WHERE id = ?");
            $stmtUser->execute([$currentUserId]);
            $userRow = $stmtUser->fetch();

            if (!$userRow || !password_verify($currentPassword, $userRow['password'])) {
                $alert = 'Password saat ini tidak sesuai.';
                $alertType = 'error';
            } else {
                $hashed = password_hash($newPassword, PASSWORD_DEFAULT);
                $stmtUpd = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmtUpd->execute([$hashed, $currentUserId]);
                $alert = 'Password akun Anda berhasil diperbarui.';
                $alertType = 'success';
            }
        } catch (PDOException $e) {
            $alert = 'Gagal memperbarui password: ' . $e->getMessage();
            $alertType = 'error';
        }
    }
}

// ----------------------------------------------------
// ACTIONS: ADMIN ONLY
// ----------------------------------------------------
if ($isAdmin) {
    // Handle toggle setting
    if (isset($_POST['toggle_setting'])) {
        $settingKey   = trim($_POST['setting_key'] ?? '');
        $settingValue = trim($_POST['setting_value'] ?? '0');
        $allowedKeys  = ['show_kesan_pesan'];
        if (in_array($settingKey, $allowedKeys, true)) {
            setSetting($pdo, $settingKey, $settingValue === '1' ? '1' : '0');
            $showKesanPesan = getSetting($pdo, 'show_kesan_pesan', '1');
            $alert = 'Pengaturan tampilan berhasil disimpan.';
            $alertType = 'success';
            $activeTab = 'pengaturan';
        }
    }

    // Handle save event start time & venue settings
    if (isset($_POST['save_event_settings'])) {
        $eventDateInput = trim($_POST['event_date'] ?? '');
        $eventStartTimeInput = trim($_POST['event_start_time'] ?? '');
        $eventEndTimeInput = trim($_POST['event_end_time'] ?? '');
        $eventVenueInput = trim($_POST['event_venue'] ?? '');

        $validDate = DateTime::createFromFormat('Y-m-d', $eventDateInput);
        $validTime = preg_match('/^\d{2}:\d{2}$/', $eventStartTimeInput) === 1;
        $validEnd = ($eventEndTimeInput === '' || preg_match('/^\d{2}:\d{2}$/', $eventEndTimeInput) === 1);

        if ($validDate && $validDate->format('Y-m-d') === $eventDateInput && $validTime && $validEnd && $eventVenueInput !== '') {
            $combinedDatetime = $eventDateInput . ' ' . $eventStartTimeInput . ':00';
            setSetting($pdo, 'event_start_datetime', $combinedDatetime);
            setSetting($pdo, 'event_end_time', $eventEndTimeInput);
            setSetting($pdo, 'event_venue', $eventVenueInput);

            $eventStartDatetime = $combinedDatetime;
            $eventEndTime = $eventEndTimeInput;
            $eventVenue = $eventVenueInput;

            $alert = 'Waktu dimulai dan lokasi acara berhasil diperbarui.';
            $alertType = 'success';
        } else {
            $alert = 'Mohon isi tanggal, jam mulai, dan lokasi acara dengan format yang valid.';
            $alertType = 'error';
        }
        $activeTab = 'pengaturan';
    }

    // Gallery: Add Item
    if (isset($_POST['add_gallery'])) {
        $title = trim($_POST['gallery_title'] ?? '');
        $description = trim($_POST['gallery_description'] ?? '');
        $yearLabel = trim($_POST['gallery_year'] ?? '');
        $sortOrder = intval($_POST['gallery_sort_order'] ?? 0);

        if ($title === '') {
            $alert = 'Judul foto galeri wajib diisi.';
            $alertType = 'error';
        } else {
            $uploadResult = handleGalleryUpload('gallery_image');
            if (!$uploadResult['success']) {
                $alert = $uploadResult['error'];
                $alertType = 'error';
            } else {
                try {
                    $stmt = $pdo->prepare("INSERT INTO gallery_items (title, description, year_label, image_path, sort_order) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$title, $description !== '' ? $description : null, $yearLabel !== '' ? $yearLabel : null, $uploadResult['path'], $sortOrder]);
                    $alert = "Foto '$title' berhasil ditambahkan ke Galeri Tahun Lalu.";
                    $alertType = 'success';
                } catch (PDOException $e) {
                    removeGalleryFileIfManaged($uploadResult['path']);
                    $alert = "Gagal menyimpan data galeri: " . $e->getMessage();
                    $alertType = 'error';
                }
            }
        }
        $activeTab = 'galeri';
    }

    // Gallery: Update Item
    if (isset($_POST['update_gallery'])) {
        $galId = intval($_POST['gallery_id'] ?? 0);
        $title = trim($_POST['gallery_title'] ?? '');
        $description = trim($_POST['gallery_description'] ?? '');
        $yearLabel = trim($_POST['gallery_year'] ?? '');
        $sortOrder = intval($_POST['gallery_sort_order'] ?? 0);

        if ($galId > 0 && $title !== '') {
            $stmtOld = $pdo->prepare("SELECT * FROM gallery_items WHERE id = ?");
            $stmtOld->execute([$galId]);
            $existingItem = $stmtOld->fetch();

            if ($existingItem) {
                $newImagePath = $existingItem['image_path'];
                $uploadedNew = false;

                if (isset($_FILES['gallery_image']) && $_FILES['gallery_image']['error'] !== UPLOAD_ERR_NO_FILE) {
                    $uploadResult = handleGalleryUpload('gallery_image');
                    if (!$uploadResult['success']) {
                        $alert = $uploadResult['error'];
                        $alertType = 'error';
                        $activeTab = 'galeri';
                    } else {
                        $newImagePath = $uploadResult['path'];
                        $uploadedNew = true;
                    }
                }

                if ($alertType !== 'error') {
                    try {
                        $stmtUpd = $pdo->prepare("UPDATE gallery_items SET title = ?, description = ?, year_label = ?, image_path = ?, sort_order = ? WHERE id = ?");
                        $stmtUpd->execute([
                            $title,
                            $description !== '' ? $description : null,
                            $yearLabel !== '' ? $yearLabel : null,
                            $newImagePath,
                            $sortOrder,
                            $galId
                        ]);
                        if ($uploadedNew) {
                            removeGalleryFileIfManaged($existingItem['image_path']);
                        }
                        $alert = "Item galeri '$title' berhasil diperbarui.";
                        $alertType = 'success';
                    } catch (PDOException $e) {
                        if ($uploadedNew) {
                            removeGalleryFileIfManaged($newImagePath);
                        }
                        $alert = "Gagal memperbarui galeri: " . $e->getMessage();
                        $alertType = 'error';
                    }
                }
            } else {
                $alert = 'Item galeri tidak ditemukan.';
                $alertType = 'error';
            }
        } else {
            $alert = 'Judul foto galeri wajib diisi.';
            $alertType = 'error';
        }
        $activeTab = 'galeri';
    }

    // Gallery: Delete Item
    if (isset($_GET['action']) && $_GET['action'] === 'delete_gallery' && isset($_GET['id'])) {
        $galId = intval($_GET['id']);
        $stmtOld = $pdo->prepare("SELECT image_path FROM gallery_items WHERE id = ?");
        $stmtOld->execute([$galId]);
        $item = $stmtOld->fetch();
        if ($item) {
            $stmtDel = $pdo->prepare("DELETE FROM gallery_items WHERE id = ?");
            $stmtDel->execute([$galId]);
            removeGalleryFileIfManaged($item['image_path']);
        }
        header('Location: admin.php?tab=galeri');
        exit;
    }

    // 1. Add Single Student
    if (isset($_POST['add_student'])) {
        $name = trim($_POST['name'] ?? '');
        $classroom = trim($_POST['classroom'] ?? '');

        if (!empty($name) && !empty($classroom)) {
            try {
                $code = generateUniqueCode($pdo);
                $stmt = $pdo->prepare("INSERT INTO students (code, name, classroom) VALUES (?, ?, ?)");
                $stmt->execute([$code, $name, $classroom]);
                $alert = "Siswa '$name' berhasil ditambahkan dengan kode: $code";
            } catch (PDOException $e) {
                $alert = "Gagal menambah siswa: " . $e->getMessage();
                $alertType = 'error';
            }
        } else {
            $alert = "Nama dan Kelas wajib diisi.";
            $alertType = 'error';
        }
    }

    // 2. Bulk Import Students
    if (isset($_POST['bulk_import'])) {
        $bulkText = trim($_POST['bulk_text'] ?? '');
        $defaultClass = trim($_POST['default_classroom'] ?? 'Guest');

        if (!empty($bulkText)) {
            $lines = explode("\n", $bulkText);
            $count = 0;
            $pdo->beginTransaction();
            try {
                foreach ($lines as $line) {
                    $line = trim($line);
                    if (empty($line)) continue;

                    $parts = explode("\t", $line);
                    if (count($parts) < 2) {
                        $parts = explode(",", $line);
                    }

                    $stdName = trim($parts[0]);
                    $stdClass = isset($parts[1]) && trim($parts[1]) !== '' ? trim($parts[1]) : $defaultClass;

                    if (!empty($stdName)) {
                        $code = generateUniqueCode($pdo);
                        $stmt = $pdo->prepare("INSERT INTO students (code, name, classroom) VALUES (?, ?, ?)");
                        $stmt->execute([$code, $stdName, $stdClass]);
                        $count++;
                    }
                }
                $pdo->commit();
                $alert = "Berhasil mengimpor $count siswa/tamu.";
            } catch (PDOException $e) {
                $pdo->rollBack();
                $alert = "Gagal mengimpor data: " . $e->getMessage();
                $alertType = 'error';
            }
        } else {
            $alert = "Mohon input data teks terlebih dahulu.";
            $alertType = 'error';
        }
    }

    // 3. Reset RSVP/Checkin Student
    if (isset($_GET['action']) && $_GET['action'] === 'reset' && isset($_GET['id'])) {
        $id = intval($_GET['id']);
        $stmt = $pdo->prepare("UPDATE students SET rsvp_status = 'Pending', companion_type = 'none', whatsapp = NULL, checked_in = 0, checked_in_at = NULL WHERE id = ?");
        $stmt->execute([$id]);
        header('Location: admin.php?tab=students');
        exit;
    }

    // 4. Delete Student
    if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
        $id = intval($_GET['id']);
        $stmt = $pdo->prepare("DELETE FROM students WHERE id = ?");
        $stmt->execute([$id]);
        header('Location: admin.php?tab=students');
        exit;
    }

    // 4b. Toggle visibility of a student's message (show/hide on public page)
    if (isset($_GET['action']) && $_GET['action'] === 'toggle_message' && isset($_GET['id'])) {
        $id = intval($_GET['id']);
        $stmt = $pdo->prepare("UPDATE students SET message_visible = IF(message_visible = 1, 0, 1) WHERE id = ?");
        $stmt->execute([$id]);
        $redirectParams = http_build_query(array_filter([
            'tab'           => $_GET['tab'] ?? 'students',
            'search'        => $_GET['search'] ?? '',
            'filter_class'  => $_GET['filter_class'] ?? '',
            'filter_rsvp'   => $_GET['filter_rsvp'] ?? '',
            'filter_checkin'=> $_GET['filter_checkin'] ?? '',
        ]));
        header('Location: admin.php?' . $redirectParams);
        exit;
    }

    // 5. Add Wali Kelas Account
    if (isset($_POST['add_walikelas'])) {
        $wkName = trim($_POST['wk_name'] ?? '');
        $wkUsername = trim($_POST['wk_username'] ?? '');
        $wkPassword = trim($_POST['wk_password'] ?? '');
        $wkClassroom = trim($_POST['wk_classroom'] ?? '');

        if (!empty($wkName) && !empty($wkUsername) && !empty($wkPassword) && !empty($wkClassroom)) {
            $check = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
            $check->execute([$wkUsername]);
            if ($check->fetchColumn() > 0) {
                $alert = "Username '$wkUsername' sudah digunakan. Silakan gunakan username lain.";
                $alertType = 'error';
                $activeTab = 'walikelas';
            } else {
                try {
                    $hashed = password_hash($wkPassword, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("INSERT INTO users (username, password, name, role, classroom) VALUES (?, ?, ?, 'walikelas', ?)");
                    $stmt->execute([$wkUsername, $hashed, $wkName, $wkClassroom]);
                    $alert = "Akun Wali Kelas '$wkName' ($wkClassroom) berhasil dibuat!";
                    $activeTab = 'walikelas';
                } catch (PDOException $e) {
                    $alert = "Gagal membuat akun: " . $e->getMessage();
                    $alertType = 'error';
                    $activeTab = 'walikelas';
                }
            }
        } else {
            $alert = "Semua kolom data wali kelas wajib diisi.";
            $alertType = 'error';
            $activeTab = 'walikelas';
        }
    }

    // 6. Delete Wali Kelas Account
    if (isset($_GET['action']) && $_GET['action'] === 'delete_walikelas' && isset($_GET['id'])) {
        $id = intval($_GET['id']);
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'walikelas'");
        $stmt->execute([$id]);
        header('Location: admin.php?tab=walikelas');
        exit;
    }

    // 7. Update/Reset Password Wali Kelas Account
    if (isset($_POST['update_walikelas'])) {
        $wkId = intval($_POST['wk_id'] ?? 0);
        $wkName = trim($_POST['wk_name'] ?? '');
        $wkClassroom = trim($_POST['wk_classroom'] ?? '');
        $wkNewPassword = trim($_POST['wk_new_password'] ?? '');

        if ($wkId > 0 && !empty($wkName) && !empty($wkClassroom)) {
            try {
                if (!empty($wkNewPassword)) {
                    $hashed = password_hash($wkNewPassword, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE users SET name = ?, classroom = ?, password = ? WHERE id = ? AND role = 'walikelas'");
                    $stmt->execute([$wkName, $wkClassroom, $hashed, $wkId]);
                } else {
                    $stmt = $pdo->prepare("UPDATE users SET name = ?, classroom = ? WHERE id = ? AND role = 'walikelas'");
                    $stmt->execute([$wkName, $wkClassroom, $wkId]);
                }
                $alert = "Data akun wali kelas berhasil diperbarui.";
                $activeTab = 'walikelas';
            } catch (PDOException $e) {
                $alert = "Gagal memperbarui akun: " . $e->getMessage();
                $alertType = 'error';
                $activeTab = 'walikelas';
            }
        }
    }

    // 8. Update/Reset Password Any User (Admin & Wali Kelas)
    if (isset($_POST['update_user_password'])) {
        $activeTab = 'pengaturan';
        $targetUserId = intval($_POST['target_user_id'] ?? 0);
        $currentPassword = trim($_POST['current_password'] ?? '');
        $newPassword = trim($_POST['new_password'] ?? '');
        $confirmPassword = trim($_POST['confirm_password'] ?? '');

        if ($targetUserId <= 0) {
            $alert = 'Akun user tidak ditemukan.';
            $alertType = 'error';
        } elseif (strlen($newPassword) < 6) {
            $alert = 'Password baru minimal 6 karakter.';
            $alertType = 'error';
        } elseif ($newPassword !== $confirmPassword) {
            $alert = 'Konfirmasi password baru tidak cocok.';
            $alertType = 'error';
        } else {
            try {
                $stmtTarget = $pdo->prepare("SELECT id, username, name, role, password FROM users WHERE id = ?");
                $stmtTarget->execute([$targetUserId]);
                $targetUser = $stmtTarget->fetch();

                if (!$targetUser) {
                    $alert = 'Akun user tidak ditemukan.';
                    $alertType = 'error';
                } elseif ((int)$targetUser['id'] === $currentUserId && ($currentPassword === '' || !password_verify($currentPassword, $targetUser['password']))) {
                    $alert = 'Password saat ini tidak sesuai.';
                    $alertType = 'error';
                } else {
                    $hashed = password_hash($newPassword, PASSWORD_DEFAULT);
                    $stmtUpd = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $stmtUpd->execute([$hashed, $targetUserId]);
                    $alert = "Password untuk user '{$targetUser['username']}' berhasil diperbarui.";
                    $alertType = 'success';
                }
            } catch (PDOException $e) {
                $alert = 'Gagal memperbarui password user: ' . $e->getMessage();
                $alertType = 'error';
            }
        }
    }
}

// ----------------------------------------------------
// FETCH DATA & STATISTICS
// ----------------------------------------------------

$eventDateValue = date('Y-m-d', strtotime($eventStartDatetime) ?: strtotime('2026-12-22'));
$eventTimeValue = date('H:i', strtotime($eventStartDatetime) ?: strtotime('08:00'));
$eventDateFormatted = formatIndonesianDate($eventStartDatetime);
$eventTimeFormatted = formatEventTime($eventStartDatetime, $eventEndTime);

$classes = $pdo->query("SELECT DISTINCT classroom FROM students ORDER BY classroom ASC")->fetchAll(PDO::FETCH_COLUMN);

$walikelasList = [];
$galleryItems = [];
$allUsersList = [];
if ($isAdmin) {
    $walikelasList = $pdo->query("SELECT * FROM users WHERE role = 'walikelas' ORDER BY classroom ASC, name ASC")->fetchAll();
    $galleryItems = $pdo->query("SELECT * FROM gallery_items ORDER BY sort_order ASC, id DESC")->fetchAll();
    $allUsersList = $pdo->query("SELECT id, username, name, role, classroom, created_at FROM users ORDER BY CASE WHEN role = 'admin' THEN 0 ELSE 1 END, username ASC")->fetchAll();
}

$search = trim($_GET['search'] ?? '');
$filterClass = trim($_GET['filter_class'] ?? '');
$filterRsvp = trim($_GET['filter_rsvp'] ?? '');
$filterCheckin = trim($_GET['filter_checkin'] ?? '');

$params = [];
if ($isWaliKelas) {
    $queryStr = "SELECT * FROM students WHERE classroom = ?";
    $params[] = $currentClassroom;
} else {
    $queryStr = "SELECT * FROM students WHERE 1=1";
    if ($filterClass !== '') {
        $queryStr .= " AND classroom = ?";
        $params[] = $filterClass;
    }
}

if ($search !== '') {
    $queryStr .= " AND (name LIKE ? OR code LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($filterRsvp !== '') {
    $queryStr .= " AND rsvp_status = ?";
    $params[] = $filterRsvp;
}
if ($filterCheckin !== '') {
    $queryStr .= " AND checked_in = ?";
    $params[] = ($filterCheckin === '1' ? 1 : 0);
}

$queryStr .= " ORDER BY classroom ASC, name ASC";
$stmt = $pdo->prepare($queryStr);
$stmt->execute($params);
$students = $stmt->fetchAll();

// Statistics
if ($isWaliKelas) {
    $stmtStat = $pdo->prepare("SELECT COUNT(*) FROM students WHERE classroom = ?");
    $stmtStat->execute([$currentClassroom]);
    $totalCount = $stmtStat->fetchColumn();

    $stmtStat = $pdo->prepare("SELECT COUNT(*) FROM students WHERE classroom = ? AND rsvp_status = 'Attending'");
    $stmtStat->execute([$currentClassroom]);
    $attendingCount = $stmtStat->fetchColumn();

    $stmtStat = $pdo->prepare("SELECT COUNT(*) FROM students WHERE classroom = ? AND rsvp_status = 'Absent'");
    $stmtStat->execute([$currentClassroom]);
    $absentCount = $stmtStat->fetchColumn();

    $stmtStat = $pdo->prepare("SELECT COUNT(*) FROM students WHERE classroom = ? AND rsvp_status = 'Pending'");
    $stmtStat->execute([$currentClassroom]);
    $pendingCount = $stmtStat->fetchColumn();

    $stmtStat = $pdo->prepare("SELECT COUNT(*) FROM students WHERE classroom = ? AND checked_in = 1");
    $stmtStat->execute([$currentClassroom]);
    $presentCount = $stmtStat->fetchColumn();

    $stmtStat = $pdo->prepare("SELECT COUNT(*) FROM students WHERE classroom = ? AND checked_in = 1 AND companion_type = 'father'");
    $stmtStat->execute([$currentClassroom]);
    $companionFather = $stmtStat->fetchColumn();

    $stmtStat = $pdo->prepare("SELECT COUNT(*) FROM students WHERE classroom = ? AND checked_in = 1 AND companion_type = 'mother'");
    $stmtStat->execute([$currentClassroom]);
    $companionMother = $stmtStat->fetchColumn();

    $stmtStat = $pdo->prepare("SELECT COUNT(*) FROM students WHERE classroom = ? AND checked_in = 1 AND companion_type = 'sibling'");
    $stmtStat->execute([$currentClassroom]);
    $companionSibling = $stmtStat->fetchColumn();

    $stmtStat = $pdo->prepare("SELECT COUNT(*) FROM students WHERE classroom = ? AND checked_in = 1 AND companion_type = 'none'");
    $stmtStat->execute([$currentClassroom]);
    $companionNone = $stmtStat->fetchColumn();
} else {
    $totalCount = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
    $attendingCount = $pdo->query("SELECT COUNT(*) FROM students WHERE rsvp_status = 'Attending'")->fetchColumn();
    $absentCount = $pdo->query("SELECT COUNT(*) FROM students WHERE rsvp_status = 'Absent'")->fetchColumn();
    $pendingCount = $pdo->query("SELECT COUNT(*) FROM students WHERE rsvp_status = 'Pending'")->fetchColumn();
    $presentCount = $pdo->query("SELECT COUNT(*) FROM students WHERE checked_in = 1")->fetchColumn();

    $companionFather = $pdo->query("SELECT COUNT(*) FROM students WHERE checked_in = 1 AND companion_type = 'father'")->fetchColumn();
    $companionMother = $pdo->query("SELECT COUNT(*) FROM students WHERE checked_in = 1 AND companion_type = 'mother'")->fetchColumn();
    $companionSibling = $pdo->query("SELECT COUNT(*) FROM students WHERE checked_in = 1 AND companion_type = 'sibling'")->fetchColumn();
    $companionNone = $pdo->query("SELECT COUNT(*) FROM students WHERE checked_in = 1 AND companion_type = 'none'")->fetchColumn();
}

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['SERVER_PORT'] ?? null) == 443)
    || (strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
$protocol = $isHttps ? "https://" : "http://";
$scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['PHP_SELF'])), '/');
$baseUrl = $protocol . $_SERVER['HTTP_HOST'] . $scriptDir . '/';
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title><?= $isAdmin ? 'Admin Dashboard' : 'Portal Wali Kelas' ?> | Anugerah Yuva Abhipraya Nawasena</title>
    <link href="img/metschoo/Metschoo.png" rel="icon" />
    <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700;800&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet" />
    <script id="tailwind-config">
      tailwind.config = {
        theme: {
          extend: {
            colors: {
              secondary: "#D4AF37",
              primary: "#0B0B0B",
              cardBg: "#181818",
              charcoal: "#2C2C2C",
              softWhite: "#F5F5F5",
            },
            fontFamily: {
              display: ["Playfair Display", "serif"],
              body: ["Poppins", "sans-serif"],
            },
            fontSize: {
              xxs: ["10px", "14px"],
            },
          },
        },
      };
    </script>
    <style>
      body { background-color: #0B0B0B; color: #F5F5F5; font-family: 'Poppins', sans-serif; }
      .custom-scrollbar::-webkit-scrollbar { height: 6px; width: 6px; }
      .custom-scrollbar::-webkit-scrollbar-track { background: rgba(11,11,11,0.5); }
      .custom-scrollbar::-webkit-scrollbar-thumb { background: #D4AF37; border-radius: 3px; }
      .no-scrollbar { scrollbar-width: none; -ms-overflow-style: none; }
      .no-scrollbar::-webkit-scrollbar { display: none; }
    </style>
  </head>
  <body class="min-h-screen flex flex-col selection:bg-secondary selection:text-primary overflow-x-hidden">

    <!-- Top Navigation Bar -->
    <header class="border-b border-charcoal bg-[#0B0B0B]/90 sticky top-0 z-40 backdrop-blur-md">
      <div class="max-w-7xl mx-auto px-3.5 sm:px-6 py-3 flex items-center justify-between gap-2.5 sm:gap-4">
        <div class="flex items-center gap-2.5 min-w-0 flex-1">
          <img src="img/metschoo/Metschoo.png" alt="Logo" class="w-8 h-8 sm:w-9 sm:h-9 shrink-0 object-contain" />
          <div class="min-w-0 flex-1">
            <h1 class="font-display font-bold text-softWhite text-sm sm:text-base tracking-wide leading-tight truncate">Anugerah Yuva Abhipraya Nawasena</h1>
            <div class="flex items-center gap-2 mt-1 min-w-0">
              <span class="text-[9px] uppercase tracking-widest px-2 py-0.5 rounded-full font-bold whitespace-nowrap shrink-0 <?= $isAdmin ? 'bg-secondary/20 text-secondary border border-secondary/40' : 'bg-blue-500/20 text-blue-400 border border-blue-500/40' ?>">
                <?= $isAdmin ? 'Administrator' : 'Wali Kelas ' . htmlspecialchars($currentClassroom ?? '') ?>
              </span>
              <span class="hidden sm:inline text-[10px] text-gray-400 font-medium truncate">Hai, <strong class="text-softWhite"><?= htmlspecialchars($currentName) ?></strong></span>
            </div>
          </div>
        </div>

        <div class="flex items-center gap-1.5 sm:gap-2.5 shrink-0">
          <a href="index.php" target="_blank" title="Lihat Halaman Undangan" class="text-xs font-semibold bg-charcoal hover:bg-[#383838] text-softWhite border border-white/10 w-9 h-9 sm:w-auto sm:h-auto sm:px-3 sm:py-2 rounded-xl transition-all flex items-center justify-center gap-1.5">
            <span class="material-symbols-outlined text-base sm:text-sm text-secondary">open_in_new</span>
            <span class="hidden sm:inline">Lihat Undangan</span>
          </a>
          <?php if ($isAdmin): ?>
            <a href="admin.php?tab=pengaturan#user-password-section" title="Kelola Password User" class="hidden sm:flex items-center justify-center gap-1.5 text-xs font-semibold bg-charcoal hover:bg-[#383838] text-softWhite border border-white/10 px-3 py-2 rounded-xl transition-all whitespace-nowrap">
              <span class="material-symbols-outlined text-sm text-secondary">key</span>
              <span>Password</span>
            </a>
            <a href="checkin.php" class="text-xs font-semibold bg-secondary text-primary px-3 py-2 rounded-xl hover:bg-[#E5C76B] transition-colors flex items-center gap-1.5 shadow-md whitespace-nowrap">
              <span class="material-symbols-outlined text-sm">qr_code_scanner</span>
              <span class="sm:hidden">Scanner</span>
              <span class="hidden sm:inline">Buka Scanner</span>
            </a>
          <?php else: ?>
            <button type="button" onclick="openOwnPasswordModal()" title="Ganti Password" class="hidden sm:flex items-center justify-center gap-1.5 text-xs font-semibold bg-charcoal hover:bg-[#383838] text-softWhite border border-white/10 px-3 py-2 rounded-xl transition-all whitespace-nowrap">
              <span class="material-symbols-outlined text-sm text-secondary">key</span>
              <span>Ganti Password</span>
            </button>
          <?php endif; ?>
          <a href="admin.php?action=logout" title="Logout" class="text-xs font-semibold text-red-400 hover:text-red-300 bg-red-500/10 border border-red-500/20 w-9 h-9 sm:w-auto sm:h-auto sm:px-3 sm:py-2 rounded-xl transition-all flex items-center justify-center gap-1">
            <span class="material-symbols-outlined text-base sm:text-sm">logout</span>
            <span class="hidden sm:inline">Logout</span>
          </a>
        </div>
      </div>
    </header>

    <main class="flex-1 max-w-7xl w-full mx-auto px-3.5 py-4 sm:p-6 lg:p-8 space-y-5 sm:space-y-6">

      <!-- Notifications -->
      <?php if (!empty($alert)): ?>
        <div class="border rounded-2xl p-4 flex items-center gap-3 <?= $alertType === 'success' ? 'bg-[#25D366]/10 border-[#25D366]/30 text-[#25D366]' : 'bg-red-600/10 border-red-600/30 text-red-400' ?>">
          <span class="material-symbols-outlined"><?= $alertType === 'success' ? 'check_circle' : 'error' ?></span>
          <p class="text-xs font-medium"><?= htmlspecialchars($alert) ?></p>
        </div>
      <?php endif; ?>

      <!-- Wali Kelas Personalized Welcome Banner -->
      <?php if ($isWaliKelas): ?>
        <div class="bg-[#181818] border border-secondary/25 rounded-3xl p-6 shadow-xl flex flex-col sm:flex-row sm:items-center justify-between gap-4">
          <div>
            <div class="flex items-center gap-2 text-secondary text-xs uppercase tracking-widest font-semibold mb-1">
              <span class="material-symbols-outlined text-sm">school</span>
              Portal Kelas Binaan &bull; SMK Pariwisata Metland School
            </div>
            <h2 class="font-display text-2xl font-bold text-softWhite">Kelas <?= htmlspecialchars($currentClassroom ?? '-') ?></h2>
            <p class="text-xs text-gray-400 mt-1">
              Kelola undangan personal, pantau konfirmasi kehadiran, dan bagikan link undangan siswa.
            </p>
          </div>
          <div class="flex flex-wrap items-center gap-3">
            <a href="#table-section" class="bg-charcoal hover:bg-[#383838] text-softWhite border border-secondary/25 px-4 py-2.5 rounded-xl text-xs font-semibold flex items-center gap-2 transition-all">
              <span class="material-symbols-outlined text-sm text-secondary">share</span>
              Lihat &amp; Share Link Siswa
            </a>
            <button type="button" onclick="openOwnPasswordModal()" class="bg-secondary/15 hover:bg-secondary text-secondary hover:text-primary border border-secondary/35 px-4 py-2.5 rounded-xl text-xs font-semibold flex items-center gap-2 transition-all">
              <span class="material-symbols-outlined text-sm">key</span>
              Ganti Password
            </button>
          </div>
        </div>
      <?php endif; ?>

      <!-- Super Admin Navigation Tabs -->
      <?php if ($isAdmin): ?>
        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar border-b border-charcoal pb-3 -mx-3.5 px-3.5 sm:mx-0 sm:px-0 sm:flex-wrap">
          <a href="admin.php?tab=students" class="px-3.5 py-2 rounded-xl text-xs font-semibold flex items-center gap-2 whitespace-nowrap shrink-0 transition-all <?= $activeTab === 'students' ? 'bg-secondary text-primary shadow-lg' : 'bg-[#181818] text-gray-400 hover:text-softWhite border border-charcoal' ?>">
            <span class="material-symbols-outlined text-sm">groups</span>
            Data &amp; Undangan Siswa
          </a>
          <a href="admin.php?tab=walikelas" class="px-3.5 py-2 rounded-xl text-xs font-semibold flex items-center gap-2 whitespace-nowrap shrink-0 transition-all <?= $activeTab === 'walikelas' ? 'bg-secondary text-primary shadow-lg' : 'bg-[#181818] text-gray-400 hover:text-softWhite border border-charcoal' ?>">
            <span class="material-symbols-outlined text-sm">manage_accounts</span>
            Kelola Akun Wali Kelas
            <?php if (!empty($walikelasList)): ?>
              <span class="bg-black/30 text-[10px] px-2 py-0.5 rounded-full <?= $activeTab === 'walikelas' ? 'text-primary' : 'text-secondary' ?>"><?= count($walikelasList) ?></span>
            <?php endif; ?>
          </a>
          <a href="admin.php?tab=galeri" class="px-3.5 py-2 rounded-xl text-xs font-semibold flex items-center gap-2 whitespace-nowrap shrink-0 transition-all <?= $activeTab === 'galeri' ? 'bg-secondary text-primary shadow-lg' : 'bg-[#181818] text-gray-400 hover:text-softWhite border border-charcoal' ?>">
            <span class="material-symbols-outlined text-sm">photo_library</span>
            Galeri Tahun Lalu
            <span class="bg-black/30 text-[10px] px-2 py-0.5 rounded-full <?= $activeTab === 'galeri' ? 'text-primary' : 'text-secondary' ?>"><?= count($galleryItems) ?></span>
          </a>
          <a href="admin.php?tab=pengaturan" class="px-3.5 py-2 rounded-xl text-xs font-semibold flex items-center gap-2 whitespace-nowrap shrink-0 transition-all <?= $activeTab === 'pengaturan' ? 'bg-secondary text-primary shadow-lg' : 'bg-[#181818] text-gray-400 hover:text-softWhite border border-charcoal' ?>">
            <span class="material-symbols-outlined text-sm">schedule</span>
            Waktu &amp; Pengaturan
          </a>
        </div>
      <?php endif; ?>

      <!-- TAB: WAKTU & PENGATURAN (ADMIN ONLY) -->
      <?php if ($isAdmin && $activeTab === 'pengaturan'): ?>
        <section class="space-y-6">

          <!-- Event Time & Venue Settings Card -->
          <div class="bg-[#181818] border border-secondary/20 rounded-3xl p-4 sm:p-6 shadow-xl">
            <h3 class="font-display font-semibold text-lg text-softWhite mb-1 flex items-center gap-2 border-b border-charcoal pb-3">
              <span class="material-symbols-outlined text-secondary">event_upcoming</span>
              Pengaturan Waktu Dimulai &amp; Lokasi Acara
            </h3>
            <p class="text-xs text-gray-400 mt-2 mb-5">
              Nilai ini digunakan secara otomatis pada Countdown, Susunan Acara, E-Tiket tamu, serta template pesan undangan WhatsApp.
            </p>

            <!-- Current Live Preview Banner -->
            <div class="bg-[#0B0B0B] border border-secondary/25 rounded-2xl p-4 mb-6 flex flex-wrap items-center justify-between gap-4">
              <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-charcoal border border-secondary/30 flex items-center justify-center shrink-0">
                  <span class="material-symbols-outlined text-secondary">calendar_clock</span>
                </div>
                <div>
                  <p class="text-[10px] uppercase tracking-widest text-secondary font-semibold">Jadwal Aktif Saat Ini</p>
                  <p class="text-sm font-semibold text-softWhite">
                    <?= htmlspecialchars($eventDateFormatted) ?> &bull; <?= htmlspecialchars($eventTimeFormatted) ?>
                  </p>
                  <p class="text-xs text-gray-400"><?= htmlspecialchars($eventVenue) ?></p>
                </div>
              </div>
            </div>

            <form method="POST" action="admin.php?tab=pengaturan" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
              <div>
                <label class="block text-gray-400 text-xs uppercase tracking-wider mb-1.5 px-1" for="event_date">Tanggal Acara</label>
                <input type="date" id="event_date" name="event_date" required value="<?= htmlspecialchars($eventDateValue) ?>"
                  class="w-full bg-[#2C2C2C] border border-secondary/25 rounded-xl px-3.5 py-2.5 text-softWhite text-xs focus:border-secondary focus:ring-1 focus:ring-secondary/40 outline-none" />
              </div>

              <div>
                <label class="block text-gray-400 text-xs uppercase tracking-wider mb-1.5 px-1" for="event_start_time">Jam Dimulai (WIB)</label>
                <input type="time" id="event_start_time" name="event_start_time" required value="<?= htmlspecialchars($eventTimeValue) ?>"
                  class="w-full bg-[#2C2C2C] border border-secondary/25 rounded-xl px-3.5 py-2.5 text-softWhite text-xs focus:border-secondary focus:ring-1 focus:ring-secondary/40 outline-none" />
              </div>

              <div>
                <label class="block text-gray-400 text-xs uppercase tracking-wider mb-1.5 px-1" for="event_end_time">Jam Selesai (Opsional)</label>
                <input type="time" id="event_end_time" name="event_end_time" value="<?= htmlspecialchars($eventEndTime) ?>"
                  class="w-full bg-[#2C2C2C] border border-secondary/25 rounded-xl px-3.5 py-2.5 text-softWhite text-xs focus:border-secondary focus:ring-1 focus:ring-secondary/40 outline-none" />
              </div>

              <div>
                <label class="block text-gray-400 text-xs uppercase tracking-wider mb-1.5 px-1" for="event_venue">Lokasi / Tempat Acara</label>
                <input type="text" id="event_venue" name="event_venue" required value="<?= htmlspecialchars($eventVenue) ?>" placeholder="e.g. Aula SMK Pariwisata Metland School"
                  class="w-full bg-[#2C2C2C] border border-secondary/25 rounded-xl px-3.5 py-2.5 text-softWhite text-xs focus:border-secondary focus:ring-1 focus:ring-secondary/40 outline-none" />
              </div>

              <div class="sm:col-span-2 lg:col-span-4 flex justify-end pt-2">
                <button type="submit" name="save_event_settings" class="w-full sm:w-auto justify-center bg-secondary text-primary font-bold py-2.5 px-6 rounded-xl text-xs tracking-widest uppercase hover:bg-[#E5C76B] transition-all shadow-md flex items-center gap-2">
                  <span class="material-symbols-outlined text-sm">save</span>
                  Simpan Waktu Acara
                </button>
              </div>
            </form>
          </div>

          <!-- Display Toggle Settings Card -->
          <div class="bg-[#181818] border border-secondary/20 rounded-3xl p-4 sm:p-6 shadow-xl">
            <h3 class="font-display font-semibold text-lg text-softWhite mb-1 flex items-center gap-2 border-b border-charcoal pb-3">
              <span class="material-symbols-outlined text-secondary">tune</span>
              Pengaturan Tampilan Halaman Utama
            </h3>
            <p class="text-xs text-gray-400 mt-2 mb-6">Atur visibilitas konten yang ditampilkan kepada tamu di halaman undangan.</p>

            <!-- Toggle: Kesan & Pesan -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-[#0B0B0B] border border-charcoal rounded-2xl p-4 sm:p-5">
              <div class="flex items-center gap-3 min-w-0">
                <div class="w-10 h-10 rounded-xl bg-charcoal border border-secondary/25 flex items-center justify-center shrink-0">
                  <span class="material-symbols-outlined text-secondary text-xl">format_quote</span>
                </div>
                <div>
                  <h4 class="text-sm font-semibold text-softWhite">Tampilkan Section Kesan &amp; Pesan</h4>
                  <p class="text-xs text-gray-400 mt-0.5">Jika dinonaktifkan, section &ldquo;Kesan &amp; Pesan&rdquo; akan disembunyikan dari halaman undangan.</p>
                </div>
              </div>

              <form method="POST" action="admin.php?tab=pengaturan" class="shrink-0">
                <input type="hidden" name="setting_key" value="show_kesan_pesan">
                <input type="hidden" name="setting_value" value="<?= $showKesanPesan == '1' ? '0' : '1' ?>">
                <input type="hidden" name="toggle_setting" value="1">
                <button type="submit" id="toggle-kesan-pesan"
                  class="relative inline-flex items-center w-14 h-7 rounded-full transition-all duration-300 focus:outline-none focus:ring-2 focus:ring-secondary/40 <?= $showKesanPesan == '1' ? 'bg-secondary' : 'bg-charcoal' ?>"
                  title="<?= $showKesanPesan == '1' ? 'Klik untuk menyembunyikan' : 'Klik untuk menampilkan' ?>">
                  <span class="absolute left-1 w-5 h-5 rounded-full bg-white shadow-md transform transition-transform duration-300 <?= $showKesanPesan == '1' ? 'translate-x-7' : 'translate-x-0' ?>"></span>
                </button>
              </form>
            </div>

            <!-- Status indicator -->
            <div class="mt-4 flex items-center gap-2 text-xs <?= $showKesanPesan == '1' ? 'text-[#25D366]' : 'text-gray-400' ?>">
              <span class="w-2 h-2 rounded-full <?= $showKesanPesan == '1' ? 'bg-[#25D366] animate-pulse' : 'bg-gray-600' ?>"></span>
              <?= $showKesanPesan == '1' ? 'Section Kesan &amp; Pesan sedang <strong>ditampilkan</strong> kepada tamu.' : 'Section Kesan &amp; Pesan sedang <strong>disembunyikan</strong> dari tamu.' ?>
            </div>
          </div>

          <!-- User Password Management Card -->
          <div id="user-password-section" class="bg-[#181818] border border-secondary/20 rounded-3xl p-4 sm:p-6 shadow-xl space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-charcoal pb-3">
              <div>
                <h3 class="font-display font-semibold text-base sm:text-lg text-softWhite flex items-center gap-2">
                  <span class="material-symbols-outlined text-secondary">lock_reset</span>
                  Manajemen Password User
                </h3>
                <p class="text-xs text-gray-400 mt-1">Ubah password akun Administrator maupun akun Wali Kelas yang terdaftar.</p>
              </div>
              <span class="text-xs text-gray-400 self-start sm:self-center shrink-0">Total: <strong class="text-softWhite"><?= count($allUsersList) ?></strong> Akun</span>
            </div>

            <!-- Mobile Card View (All Users) -->
            <div class="md:hidden space-y-3">
              <?php if (empty($allUsersList)): ?>
                <div class="text-center py-8 text-gray-500 text-xs italic border border-charcoal rounded-2xl bg-[#0B0B0B]/50 px-4">
                  Belum ada akun user terdaftar.
                </div>
              <?php else: ?>
                <?php foreach ($allUsersList as $u): ?>
                  <?php
                    $isAdminUser = (($u['role'] ?? 'admin') === 'admin');
                    $isOwnAccount = ((int)$u['id'] === $currentUserId);
                  ?>
                  <div class="bg-[#0B0B0B]/75 border border-charcoal rounded-2xl p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                      <div class="min-w-0">
                        <div class="flex items-center gap-1.5 flex-wrap">
                          <span class="font-semibold text-softWhite text-sm truncate"><?= htmlspecialchars($u['name'] ?: $u['username']) ?></span>
                          <?php if ($isOwnAccount): ?>
                            <span class="text-[9px] uppercase tracking-wider px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-400 border border-emerald-500/30 font-semibold">Akun Anda</span>
                          <?php endif; ?>
                        </div>
                        <p class="text-[11px] font-mono text-gray-400 mt-0.5 truncate">@<?= htmlspecialchars($u['username']) ?></p>
                      </div>
                      <span class="shrink-0 text-[10px] uppercase tracking-wider px-2.5 py-0.5 rounded-full font-bold <?= $isAdminUser ? 'bg-secondary/15 text-secondary border border-secondary/35' : 'bg-blue-500/15 text-blue-400 border border-blue-500/35' ?>">
                        <?= $isAdminUser ? 'Administrator' : 'Wali Kelas' ?>
                      </span>
                    </div>

                    <div class="text-xs text-gray-400 bg-[#181818] border border-charcoal rounded-xl px-3 py-2">
                      Kelas: <span class="text-softWhite font-medium"><?= htmlspecialchars(!empty($u['classroom']) ? $u['classroom'] : 'Semua Kelas / Admin') ?></span>
                    </div>

                    <button type="button" onclick="openEditUserPasswordModal(<?= htmlspecialchars(json_encode($u)) ?>)"
                      class="w-full inline-flex items-center justify-center gap-1.5 py-2.5 px-4 bg-secondary/15 text-secondary hover:bg-secondary hover:text-primary border border-secondary/30 rounded-xl text-xs font-semibold transition-all">
                      <span class="material-symbols-outlined text-sm">key</span>
                      Edit Password
                    </button>
                  </div>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>

            <!-- Desktop Table View (All Users) -->
            <div class="hidden md:block overflow-x-auto custom-scrollbar border border-charcoal rounded-2xl">
              <table class="w-full text-left border-collapse min-w-[680px]">
                <thead>
                  <tr class="bg-[#0B0B0B] text-[10px] text-gray-400 font-semibold uppercase tracking-wider border-b border-charcoal">
                    <th class="py-3 px-4 w-12 text-center">No</th>
                    <th class="py-3 px-4">Nama User</th>
                    <th class="py-3 px-4 w-40">Username</th>
                    <th class="py-3 px-4 w-36">Role</th>
                    <th class="py-3 px-4 w-44">Kelas</th>
                    <th class="py-3 px-4 w-40 text-center">Aksi</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-charcoal text-xs">
                  <?php if (empty($allUsersList)): ?>
                    <tr>
                      <td colspan="6" class="text-center py-10 text-gray-500 italic">
                        Belum ada akun user terdaftar.
                      </td>
                    </tr>
                  <?php else: ?>
                    <?php $userNo = 1; foreach ($allUsersList as $u): ?>
                      <?php
                        $isAdminUser = (($u['role'] ?? 'admin') === 'admin');
                        $isOwnAccount = ((int)$u['id'] === $currentUserId);
                      ?>
                      <tr class="hover:bg-charcoal/50 transition-colors">
                        <td class="py-3.5 px-4 text-center text-gray-500 font-mono"><?= $userNo++ ?></td>
                        <td class="py-3.5 px-4 font-semibold text-softWhite">
                          <div class="flex items-center gap-2 flex-wrap">
                            <span class="material-symbols-outlined text-secondary text-base"><?= $isAdminUser ? 'admin_panel_settings' : 'school' ?></span>
                            <span><?= htmlspecialchars($u['name'] ?: $u['username']) ?></span>
                            <?php if ($isOwnAccount): ?>
                              <span class="text-[9px] uppercase tracking-wider px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-400 border border-emerald-500/30 font-semibold">Akun Anda</span>
                            <?php endif; ?>
                          </div>
                        </td>
                        <td class="py-3.5 px-4 font-mono text-gray-300"><?= htmlspecialchars($u['username']) ?></td>
                        <td class="py-3.5 px-4 whitespace-nowrap">
                          <span class="text-[10px] uppercase tracking-wider px-2.5 py-1 rounded-full font-bold <?= $isAdminUser ? 'bg-secondary/15 text-secondary border border-secondary/35' : 'bg-blue-500/15 text-blue-400 border border-blue-500/35' ?>">
                            <?= $isAdminUser ? 'Administrator' : 'Wali Kelas' ?>
                          </span>
                        </td>
                        <td class="py-3.5 px-4 text-gray-300">
                          <?= htmlspecialchars(!empty($u['classroom']) ? $u['classroom'] : 'Semua Kelas / Admin') ?>
                        </td>
                        <td class="py-3.5 px-4 text-center whitespace-nowrap">
                          <button type="button" onclick="openEditUserPasswordModal(<?= htmlspecialchars(json_encode($u)) ?>)"
                            class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 bg-secondary/15 text-secondary hover:bg-secondary hover:text-primary border border-secondary/30 rounded-lg text-xxs font-semibold transition-all">
                            <span class="material-symbols-outlined text-sm">key</span>
                            Edit Password
                          </button>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </section>
      <?php endif; ?>

      <!-- TAB: GALERI TAHUN LALU (ADMIN ONLY) -->
      <?php if ($isAdmin && $activeTab === 'galeri'): ?>
        <section class="space-y-6">

          <!-- Upload New Gallery Photo Form -->
          <div class="bg-[#181818] border border-secondary/20 rounded-3xl p-4 sm:p-6 shadow-xl">
            <h3 class="font-display font-semibold text-lg text-softWhite mb-1 flex items-center gap-2 border-b border-charcoal pb-3">
              <span class="material-symbols-outlined text-secondary">add_photo_alternate</span>
              Tambah Foto Galeri Tahun Lalu
            </h3>
            <p class="text-xs text-gray-400 mt-2 mb-5">Unggah dokumentasi acara tahun sebelumnya (JPG, PNG, WEBP, maksimal 10 MB) untuk ditampilkan di halaman utama.</p>

            <form action="admin.php?tab=galeri" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
              <!-- Image Upload + Preview -->
              <div class="lg:col-span-4 space-y-3">
                <label class="block text-gray-400 text-xs uppercase tracking-wider px-1">Pilih Foto *</label>
                <div class="bg-[#0B0B0B] border border-dashed border-secondary/35 rounded-2xl p-4 text-center">
                  <img id="add-gallery-preview" src="" alt="Preview" class="hidden w-full h-40 object-cover rounded-xl mb-3 border border-charcoal" />
                  <input type="file" name="gallery_image" id="add-gallery-input" accept="image/*" required
                    onchange="previewImageFile(this, 'add-gallery-preview')"
                    class="w-full text-xs text-gray-300 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-secondary file:text-primary hover:file:bg-[#E5C76B] cursor-pointer" />
                </div>
              </div>

              <!-- Metadata Fields -->
              <div class="lg:col-span-8 grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="sm:col-span-2">
                  <label class="block text-gray-400 text-xs uppercase tracking-wider mb-1.5 px-1">Judul Momen *</label>
                  <input type="text" name="gallery_title" required placeholder="e.g. Penganugerahan Siswa Berprestasi 2025"
                    class="w-full bg-[#2C2C2C] border border-secondary/25 rounded-xl px-3.5 py-2.5 text-softWhite text-xs focus:border-secondary outline-none" />
                </div>

                <div>
                  <label class="block text-gray-400 text-xs uppercase tracking-wider mb-1.5 px-1">Label Tahun</label>
                  <input type="text" name="gallery_year" value="2025" placeholder="e.g. 2025"
                    class="w-full bg-[#2C2C2C] border border-secondary/25 rounded-xl px-3.5 py-2.5 text-softWhite text-xs focus:border-secondary outline-none" />
                </div>

                <div class="sm:col-span-2">
                  <label class="block text-gray-400 text-xs uppercase tracking-wider mb-1.5 px-1">Keterangan Singkat</label>
                  <input type="text" name="gallery_description" placeholder="Deskripsi singkat momen atau penghargaan..."
                    class="w-full bg-[#2C2C2C] border border-secondary/25 rounded-xl px-3.5 py-2.5 text-softWhite text-xs focus:border-secondary outline-none" />
                </div>

                <div>
                  <label class="block text-gray-400 text-xs uppercase tracking-wider mb-1.5 px-1">Urutan Tampil</label>
                  <input type="number" name="gallery_sort_order" value="0" min="0"
                    class="w-full bg-[#2C2C2C] border border-secondary/25 rounded-xl px-3.5 py-2.5 text-softWhite text-xs focus:border-secondary outline-none" />
                </div>

                <div class="sm:col-span-3 flex justify-end pt-2">
                  <button type="submit" name="add_gallery" class="w-full sm:w-auto justify-center bg-secondary text-primary font-bold py-2.5 px-6 rounded-xl text-xs tracking-widest uppercase hover:bg-[#E5C76B] transition-all shadow-md flex items-center gap-2">
                    <span class="material-symbols-outlined text-sm">cloud_upload</span>
                    Upload ke Galeri
                  </button>
                </div>
              </div>
            </form>
          </div>

          <!-- Gallery Items Grid -->
          <div class="bg-[#181818] border border-secondary/20 rounded-3xl p-4 sm:p-6 shadow-2xl space-y-4">
            <div class="flex items-center justify-between flex-wrap gap-2 border-b border-charcoal pb-3">
              <h3 class="font-display font-semibold text-lg text-softWhite flex items-center gap-2">
                <span class="material-symbols-outlined text-secondary">collections</span>
                Daftar Foto Galeri Tahun Lalu
              </h3>
              <span class="text-xs text-gray-400">Total: <strong class="text-softWhite"><?= count($galleryItems) ?></strong> Foto</span>
            </div>

            <?php if (empty($galleryItems)): ?>
              <div class="text-center py-12 text-gray-400 text-xs">
                Belum ada foto pada galeri tahun lalu. Silakan unggah foto melalui formulir di atas.
              </div>
            <?php else: ?>
              <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
                <?php foreach ($galleryItems as $item): ?>
                  <div class="bg-[#0B0B0B] border border-charcoal rounded-2xl overflow-hidden flex flex-col justify-between group hover:border-secondary/45 transition-all">
                    <div>
                      <div class="relative aspect-[4/3] bg-charcoal overflow-hidden">
                        <img src="<?= htmlspecialchars($item['image_path']) ?>" alt="<?= htmlspecialchars($item['title']) ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300" />
                        <?php if (!empty($item['year_label'])): ?>
                          <span class="absolute top-2.5 left-2.5 bg-secondary text-primary text-[10px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded-full shadow">
                            <?= htmlspecialchars($item['year_label']) ?>
                          </span>
                        <?php endif; ?>
                        <span class="absolute top-2.5 right-2.5 bg-black/75 text-gray-300 text-[10px] font-mono px-2 py-0.5 rounded-full border border-white/10">
                          #<?= intval($item['sort_order']) ?>
                        </span>
                      </div>
                      <div class="p-4">
                        <h4 class="font-semibold text-sm text-softWhite line-clamp-2"><?= htmlspecialchars($item['title']) ?></h4>
                        <?php if (!empty($item['description'])): ?>
                          <p class="text-xs text-gray-400 mt-1 line-clamp-2"><?= htmlspecialchars($item['description']) ?></p>
                        <?php endif; ?>
                      </div>
                    </div>
                    <div class="px-4 pb-4 pt-2 flex items-center gap-2 border-t border-charcoal/70">
                      <button type="button" onclick="openEditGalleryModal(<?= htmlspecialchars(json_encode($item)) ?>)"
                        class="flex-1 inline-flex items-center justify-center gap-1 py-2 bg-charcoal hover:bg-secondary hover:text-primary text-softWhite rounded-xl text-xs font-semibold transition-all">
                        <span class="material-symbols-outlined text-sm">edit</span>
                        Edit
                      </button>
                      <a href="admin.php?tab=galeri&action=delete_gallery&id=<?= intval($item['id']) ?>"
                        data-confirm="<?= htmlspecialchars("Hapus foto '" . $item['title'] . "' dari galeri?", ENT_QUOTES, 'UTF-8') ?>"
                        onclick="return confirm(this.dataset.confirm)"
                        class="inline-flex items-center justify-center p-2 bg-red-500/10 text-red-400 hover:bg-red-500 hover:text-white border border-red-500/20 rounded-xl transition-all" title="Hapus Foto">
                        <span class="material-symbols-outlined text-sm">delete</span>
                      </a>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>

        </section>
      <?php endif; ?>

      <!-- 1. Statistics Cards -->
      <section class="grid grid-cols-2 md:grid-cols-5 gap-3 sm:gap-4">
        <div class="bg-[#181818] border border-charcoal rounded-2xl p-3.5 sm:p-4 shadow-lg text-center">
          <p class="text-[10px] uppercase tracking-wider text-gray-400 font-medium"><?= $isWaliKelas ? 'Total Siswa Kelas' : 'Total Undangan' ?></p>
          <p class="text-2xl sm:text-3xl font-display font-bold text-softWhite mt-1 tabular-nums"><?= $totalCount ?></p>
        </div>
        <div class="bg-[#181818] border border-[#25D366]/20 rounded-2xl p-3.5 sm:p-4 shadow-lg text-center">
          <p class="text-[10px] uppercase tracking-wider text-gray-400 font-medium">Hadir (RSVP)</p>
          <p class="text-2xl sm:text-3xl font-display font-bold text-[#25D366] mt-1 tabular-nums"><?= $attendingCount ?></p>
        </div>
        <div class="bg-[#181818] border border-red-600/20 rounded-2xl p-3.5 sm:p-4 shadow-lg text-center">
          <p class="text-[10px] uppercase tracking-wider text-gray-400 font-medium">Absen (RSVP)</p>
          <p class="text-2xl sm:text-3xl font-display font-bold text-red-400 mt-1 tabular-nums"><?= $absentCount ?></p>
        </div>
        <div class="bg-[#181818] border border-yellow-600/20 rounded-2xl p-3.5 sm:p-4 shadow-lg text-center">
          <p class="text-[10px] uppercase tracking-wider text-gray-400 font-medium">Pending (RSVP)</p>
          <p class="text-2xl sm:text-3xl font-display font-bold text-yellow-400 mt-1 tabular-nums"><?= $pendingCount ?></p>
        </div>
        <div class="bg-[#181818] border border-secondary/30 rounded-2xl p-3.5 sm:p-4 shadow-lg text-center col-span-2 md:col-span-1">
          <p class="text-[10px] uppercase tracking-wider text-secondary font-semibold">Telah Check-In (Hari H)</p>
          <p class="text-2xl sm:text-3xl font-display font-bold text-secondary mt-1 tabular-nums"><?= $presentCount ?></p>
          <div class="text-[10px] text-gray-400 mt-1.5 flex justify-center gap-x-2.5 gap-y-0.5 flex-wrap">
            <span>Ayah: <b class="text-softWhite"><?= $companionFather ?></b></span>
            <span>Ibu: <b class="text-softWhite"><?= $companionMother ?></b></span>
            <span>Saudara: <b class="text-softWhite"><?= $companionSibling ?></b></span>
            <span>Sendiri: <b class="text-softWhite"><?= $companionNone ?></b></span>
          </div>
        </div>
      </section>

      <!-- TAB: KELOLA AKUN WALI KELAS (ADMIN ONLY) -->
      <?php if ($isAdmin && $activeTab === 'walikelas'): ?>
        <section class="space-y-6">

          <!-- Add Wali Kelas Account Form -->
          <div class="bg-[#181818] border border-secondary/20 rounded-3xl p-4 sm:p-6 shadow-xl">
            <h3 class="font-display font-semibold text-base sm:text-lg text-softWhite mb-4 flex items-center gap-2 border-b border-charcoal pb-3">
              <span class="material-symbols-outlined text-secondary">person_add</span>
              Tambah Akun Wali Kelas Baru
            </h3>
            <form action="admin.php?tab=walikelas" method="POST" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
              <div>
                <label class="block text-gray-400 text-xs uppercase tracking-wider mb-1 px-1">Nama Lengkap Guru / Wali Kelas</label>
                <input type="text" name="wk_name" required placeholder="e.g. Dra. Hj. Siti Aminah"
                  class="w-full bg-[#2C2C2C] border border-secondary/25 rounded-xl px-3.5 py-2.5 text-softWhite text-xs focus:border-secondary focus:ring-1 focus:ring-secondary/40 outline-none" />
              </div>
              <div>
                <label class="block text-gray-400 text-xs uppercase tracking-wider mb-1 px-1">Pilih / Ketik Kelas</label>
                <input type="text" name="wk_classroom" required placeholder="e.g. XII PPLG 1" list="classes-datalist"
                  class="w-full bg-[#2C2C2C] border border-secondary/25 rounded-xl px-3.5 py-2.5 text-softWhite text-xs focus:border-secondary focus:ring-1 focus:ring-secondary/40 outline-none" />
                <datalist id="classes-datalist">
                  <?php foreach ($classes as $cl): ?>
                    <option value="<?= htmlspecialchars($cl) ?>">
                  <?php endforeach; ?>
                </datalist>
              </div>
              <div>
                <label class="block text-gray-400 text-xs uppercase tracking-wider mb-1 px-1">Username Login</label>
                <input type="text" name="wk_username" required placeholder="e.g. walikelas_pplg1"
                  class="w-full bg-[#2C2C2C] border border-secondary/25 rounded-xl px-3.5 py-2.5 text-softWhite text-xs focus:border-secondary focus:ring-1 focus:ring-secondary/40 outline-none" />
              </div>
              <div>
                <label class="block text-gray-400 text-xs uppercase tracking-wider mb-1 px-1">Password</label>
                <input type="password" name="wk_password" required placeholder="Minimal 6 karakter"
                  class="w-full bg-[#2C2C2C] border border-secondary/25 rounded-xl px-3.5 py-2.5 text-softWhite text-xs focus:border-secondary focus:ring-1 focus:ring-secondary/40 outline-none" />
              </div>
              <div class="sm:col-span-2 lg:col-span-4 flex justify-end">
                <button type="submit" name="add_walikelas" class="w-full sm:w-auto justify-center bg-secondary text-primary font-bold py-2.5 px-6 rounded-xl text-xs tracking-widest uppercase hover:bg-[#E5C76B] transition-all shadow-md flex items-center gap-2">
                  <span class="material-symbols-outlined text-sm">save</span>
                  Simpan Akun Wali Kelas
                </button>
              </div>
            </form>
          </div>

          <!-- Table of Wali Kelas Accounts -->
          <?php
            $walikelasRows = [];
            $stmtWkCount = $pdo->prepare("SELECT COUNT(*) FROM students WHERE classroom = ?");
            $stmtWkRsvp = $pdo->prepare("SELECT COUNT(*) FROM students WHERE classroom = ? AND rsvp_status != 'Pending'");
            foreach ($walikelasList as $wk) {
                $stmtWkCount->execute([$wk['classroom']]);
                $wk['_student_count'] = (int) $stmtWkCount->fetchColumn();
                $stmtWkRsvp->execute([$wk['classroom']]);
                $wk['_rsvp_count'] = (int) $stmtWkRsvp->fetchColumn();
                $walikelasRows[] = $wk;
            }
          ?>
          <div class="bg-[#181818] border border-secondary/20 rounded-3xl p-4 sm:p-6 shadow-2xl space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-charcoal pb-3">
              <h3 class="font-display font-semibold text-base sm:text-lg text-softWhite flex items-center gap-2">
                <span class="material-symbols-outlined text-secondary">badge</span>
                Daftar Akun Wali Kelas Terdaftar
              </h3>
              <span class="text-xs text-gray-400">Total: <strong class="text-softWhite"><?= count($walikelasRows) ?></strong> Akun</span>
            </div>

            <!-- Mobile Card View (Wali Kelas) -->
            <div class="md:hidden space-y-3">
              <?php if (empty($walikelasRows)): ?>
                <div class="text-center py-10 text-gray-500 text-xs italic border border-charcoal rounded-2xl bg-[#0B0B0B]/50 px-4">
                  Belum ada akun wali kelas. Silakan tambahkan melalui form di atas.
                </div>
              <?php else: ?>
                <?php foreach ($walikelasRows as $wk): ?>
                  <div class="bg-[#0B0B0B]/70 border border-charcoal rounded-2xl p-4 space-y-3">
                    <div class="flex items-start justify-between gap-3">
                      <div class="min-w-0">
                        <div class="flex items-center gap-1.5 text-softWhite font-semibold text-sm">
                          <span class="material-symbols-outlined text-secondary text-base shrink-0">school</span>
                          <span class="truncate"><?= htmlspecialchars($wk['name'] ?: $wk['username']) ?></span>
                        </div>
                        <p class="text-[11px] font-mono text-gray-400 mt-0.5 truncate">@<?= htmlspecialchars($wk['username']) ?></p>
                      </div>
                      <span class="shrink-0 bg-secondary/10 text-secondary border border-secondary/30 px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider">
                        <?= htmlspecialchars($wk['classroom']) ?>
                      </span>
                    </div>

                    <div class="grid grid-cols-2 gap-2 text-xs bg-[#181818] border border-charcoal rounded-xl p-2.5">
                      <div>
                        <span class="block text-[10px] text-gray-400 uppercase tracking-wider">Total Siswa</span>
                        <span class="font-bold text-softWhite tabular-nums"><?= $wk['_student_count'] ?></span>
                      </div>
                      <div>
                        <span class="block text-[10px] text-gray-400 uppercase tracking-wider">Sudah RSVP</span>
                        <span class="font-semibold text-[#25D366] tabular-nums"><?= $wk['_rsvp_count'] ?> / <?= $wk['_student_count'] ?></span>
                      </div>
                    </div>

                    <div class="flex items-center gap-2 pt-1">
                      <button type="button" onclick="openEditWkModal(<?= htmlspecialchars(json_encode(array_diff_key($wk, ['_student_count' => 1, '_rsvp_count' => 1]))) ?>)"
                        class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 bg-charcoal text-softWhite hover:bg-secondary hover:text-primary border border-secondary/25 rounded-xl text-xs font-semibold transition-all">
                        <span class="material-symbols-outlined text-sm">edit</span> Edit Akun
                      </button>
                      <a href="admin.php?tab=walikelas&action=delete_walikelas&id=<?= $wk['id'] ?>"
                        data-confirm="<?= htmlspecialchars('Hapus akun wali kelas ' . ($wk['name'] ?: $wk['username']) . '?', ENT_QUOTES, 'UTF-8') ?>"
                        onclick="return confirm(this.dataset.confirm)"
                        class="inline-flex items-center justify-center px-3 py-2 bg-red-500/10 text-red-400 hover:bg-red-500 hover:text-white border border-red-500/20 rounded-xl transition-all" title="Hapus Akun">
                        <span class="material-symbols-outlined text-sm">delete</span>
                      </a>
                    </div>
                  </div>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>

            <!-- Desktop Table View (Wali Kelas) -->
            <div class="hidden md:block overflow-x-auto custom-scrollbar border border-charcoal rounded-2xl">
              <table class="w-full text-left border-collapse min-w-[700px]">
                <thead>
                  <tr class="bg-[#0B0B0B] text-[10px] text-gray-400 font-semibold uppercase tracking-wider border-b border-charcoal">
                    <th class="py-3 px-4 w-12 text-center">No</th>
                    <th class="py-3 px-4">Nama Wali Kelas</th>
                    <th class="py-3 px-4 w-36">Kelas Binaan</th>
                    <th class="py-3 px-4 w-36">Username</th>
                    <th class="py-3 px-4 w-32 text-center">Total Siswa</th>
                    <th class="py-3 px-4 w-32 text-center">Sudah RSVP</th>
                    <th class="py-3 px-4 w-36 text-center">Aksi</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-charcoal text-xs">
                  <?php if (empty($walikelasRows)): ?>
                    <tr>
                      <td colspan="7" class="text-center py-12 text-gray-500 italic">
                        Belum ada akun wali kelas. Silakan tambahkan melalui form di atas.
                      </td>
                    </tr>
                  <?php else: ?>
                    <?php $no = 1; foreach ($walikelasRows as $wk): ?>
                      <tr class="hover:bg-charcoal/50 transition-colors">
                        <td class="py-3.5 px-4 text-center text-gray-500 font-mono"><?= $no++ ?></td>
                        <td class="py-3.5 px-4 font-semibold text-softWhite">
                          <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-secondary text-base">school</span>
                            <span><?= htmlspecialchars($wk['name'] ?: $wk['username']) ?></span>
                          </div>
                        </td>
                        <td class="py-3.5 px-4 whitespace-nowrap">
                          <span class="bg-secondary/10 text-secondary border border-secondary/30 px-2.5 py-1 rounded-full text-xxs font-bold uppercase tracking-wider">
                            <?= htmlspecialchars($wk['classroom']) ?>
                          </span>
                        </td>
                        <td class="py-3.5 px-4 font-mono text-gray-300"><?= htmlspecialchars($wk['username']) ?></td>
                        <td class="py-3.5 px-4 text-center font-bold text-softWhite"><?= $wk['_student_count'] ?></td>
                        <td class="py-3.5 px-4 text-center text-[#25D366] font-semibold"><?= $wk['_rsvp_count'] ?> / <?= $wk['_student_count'] ?></td>
                        <td class="py-3.5 px-4 text-center whitespace-nowrap space-x-1">
                          <button type="button" onclick="openEditWkModal(<?= htmlspecialchars(json_encode(array_diff_key($wk, ['_student_count' => 1, '_rsvp_count' => 1]))) ?>)"
                            class="inline-flex items-center justify-center px-2.5 py-1.5 bg-charcoal text-softWhite hover:bg-secondary hover:text-primary border border-secondary/25 rounded-lg text-xxs font-semibold transition-all">
                            <span class="material-symbols-outlined text-sm mr-1">edit</span> Edit
                          </button>
                          <a href="admin.php?tab=walikelas&action=delete_walikelas&id=<?= $wk['id'] ?>"
                            data-confirm="<?= htmlspecialchars('Hapus akun wali kelas ' . ($wk['name'] ?: $wk['username']) . '?', ENT_QUOTES, 'UTF-8') ?>"
                            onclick="return confirm(this.dataset.confirm)"
                            class="inline-flex items-center justify-center p-1.5 bg-red-500/10 text-red-400 hover:bg-red-500 hover:text-white border border-red-500/20 rounded-lg transition-all" title="Hapus Akun">
                            <span class="material-symbols-outlined text-sm">delete</span>
                          </a>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </section>
      <?php endif; ?>

      <!-- TAB: DATA & UNDANGAN SISWA -->
      <?php if (!$isAdmin || $activeTab === 'students'): ?>

        <!-- Management Controls (Admin only) -->
        <?php if ($isAdmin): ?>
          <section class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-6">

            <!-- Add Single Student Form -->
            <div class="bg-[#181818] border border-charcoal rounded-3xl p-4 sm:p-5 shadow-xl">
              <h3 class="font-display font-semibold text-softWhite mb-4 flex items-center gap-2 border-b border-charcoal pb-2">
                <span class="material-symbols-outlined text-secondary text-base">person_add</span>
                Tambah Siswa / Undangan Baru
              </h3>
              <form action="admin.php?tab=students" method="POST" class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                <div class="sm:col-span-2">
                  <label class="block text-gray-400 text-xxs uppercase tracking-wider mb-1 px-1">Nama Lengkap</label>
                  <input type="text" name="name" required placeholder="Nama Siswa"
                    class="w-full bg-[#2C2C2C] border border-secondary/25 rounded-xl px-3.5 py-2 text-softWhite text-xs focus:border-secondary focus:ring-1 focus:ring-secondary/40 outline-none" />
                </div>
                <div>
                  <label class="block text-gray-400 text-xxs uppercase tracking-wider mb-1 px-1">Kelas / Afiliasi</label>
                  <input type="text" name="classroom" required placeholder="e.g. XII PPLG 1" list="classes-list-student"
                    class="w-full bg-[#2C2C2C] border border-secondary/25 rounded-xl px-3.5 py-2 text-softWhite text-xs focus:border-secondary focus:ring-1 focus:ring-secondary/40 outline-none" />
                  <datalist id="classes-list-student">
                    <?php foreach ($classes as $cl): ?>
                      <option value="<?= htmlspecialchars($cl) ?>">
                    <?php endforeach; ?>
                  </datalist>
                </div>
                <div class="flex items-end">
                  <button type="submit" name="add_student" class="w-full bg-secondary text-primary font-bold py-2.5 rounded-xl text-xxs tracking-widest uppercase hover:bg-[#E5C76B] transition-all shadow-md">
                    Simpan
                  </button>
                </div>
              </form>
            </div>

            <!-- Bulk Import Form -->
            <div class="bg-[#181818] border border-charcoal rounded-3xl p-4 sm:p-5 shadow-xl">
              <h3 class="font-display font-semibold text-softWhite mb-4 flex items-center gap-2 border-b border-charcoal pb-2">
                <span class="material-symbols-outlined text-secondary text-base">group_add</span>
                Bulk Importer (Salin Tempel)
              </h3>
              <form action="admin.php?tab=students" method="POST" class="flex flex-col gap-3">
                <div>
                  <label class="block text-gray-400 text-xxs uppercase tracking-wider mb-1 px-1">Teks Data (Format: Nama [Tab atau Koma] Kelas)</label>
                  <textarea name="bulk_text" required placeholder="Budi Santoso&#9;XII PPLG 1&#10;Ani Herawati&#9;XII AKT" rows="2"
                    class="w-full bg-[#2C2C2C] border border-secondary/25 rounded-xl px-3 py-2 text-softWhite text-xs focus:border-secondary focus:ring-1 focus:ring-secondary/40 outline-none resize-none custom-scrollbar"></textarea>
                </div>
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                  <div class="flex-1 flex items-center gap-2">
                    <span class="text-gray-400 text-xxs uppercase tracking-wider whitespace-nowrap">Default Kelas:</span>
                    <input type="text" name="default_classroom" value="Guest"
                      class="w-full bg-[#2C2C2C] border border-secondary/25 rounded-xl px-2.5 py-1.5 text-softWhite text-xs focus:border-secondary focus:ring-1 focus:ring-secondary/40 outline-none" />
                  </div>
                  <button type="submit" name="bulk_import" class="w-full sm:w-auto justify-center bg-secondary text-primary font-bold py-2.5 px-6 rounded-xl text-xxs tracking-widest uppercase hover:bg-[#E5C76B] transition-all shadow-md">
                    Impor Data
                  </button>
                </div>
              </form>
            </div>

          </section>
        <?php endif; ?>

        <!-- Student Lists & Search Filters -->
        <section id="table-section" class="bg-[#181818] border border-secondary/20 rounded-3xl p-4 sm:p-5 shadow-2xl space-y-4">

          <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 sm:gap-4 border-b border-charcoal pb-4">
            <div>
              <div class="flex items-center justify-between gap-2">
                <h3 class="font-display font-semibold text-base sm:text-lg text-softWhite flex items-center gap-2">
                  <span class="material-symbols-outlined text-secondary">assignment_ind</span>
                  <?= $isWaliKelas ? 'Daftar Siswa Kelas ' . htmlspecialchars($currentClassroom ?? '') : 'Data Undangan Seluruh Siswa' ?>
                </h3>
                <span class="sm:hidden shrink-0 text-[11px] bg-charcoal border border-secondary/20 text-gray-300 px-2.5 py-0.5 rounded-full">
                  <strong class="text-secondary"><?= count($students) ?></strong> data
                </span>
              </div>
              <p class="text-xs text-gray-400 mt-0.5">
                <?= $isWaliKelas ? 'Bagikan link undangan kepada siswa Anda atau cetak daftar hadir resmi untuk acara.' : 'Kelola status RSVP, kehadiran hari H, ekspor daftar hadir Excel & PDF, dan bagikan link undangan.' ?>
              </p>
            </div>

            <!-- Export & Action Buttons -->
            <div class="flex items-center gap-2 sm:gap-2.5 flex-wrap">
              <div class="text-xs text-gray-400 mr-1 hidden sm:block">
                Menampilkan <strong class="text-secondary"><?= count($students) ?></strong> data
              </div>

              <a href="admin.php?<?= http_build_query(array_merge(['action' => 'export_excel', 'tab' => 'students'], array_filter(['search' => $search, 'filter_class' => $filterClass, 'filter_rsvp' => $filterRsvp, 'filter_checkin' => $filterCheckin]))) ?>"
                class="flex-1 sm:flex-none justify-center bg-emerald-600/15 hover:bg-emerald-600 text-emerald-400 hover:text-white border border-emerald-500/30 px-3.5 py-2 rounded-xl text-xs font-semibold flex items-center gap-1.5 transition-all shadow-md active:scale-95"
                title="Download format Excel (.xls) sebagai Daftar Hadir Acara">
                <span class="material-symbols-outlined text-base">table_view</span>
                <span>Export Excel</span>
              </a>

              <a href="admin.php?<?= http_build_query(array_merge(['action' => 'export_pdf', 'tab' => 'students'], array_filter(['search' => $search, 'filter_class' => $filterClass, 'filter_rsvp' => $filterRsvp, 'filter_checkin' => $filterCheckin]))) ?>"
                target="_blank"
                class="flex-1 sm:flex-none justify-center bg-red-600/15 hover:bg-red-600 text-red-400 hover:text-white border border-red-500/30 px-3.5 py-2 rounded-xl text-xs font-semibold flex items-center gap-1.5 transition-all shadow-md active:scale-95"
                title="Buka Lembar Daftar Hadir Resmi Siap Cetak / Simpan PDF">
                <span class="material-symbols-outlined text-base">picture_as_pdf</span>
                <span>Cetak / PDF</span>
              </a>

              <?php if ($isAdmin && (!empty($search) || !empty($filterClass) || !empty($filterRsvp) || !empty($filterCheckin))): ?>
                <a href="admin.php?action=export_excel&all=1"
                  class="w-full sm:w-auto justify-center bg-secondary/15 hover:bg-secondary text-secondary hover:text-primary border border-secondary/30 px-3 py-2 rounded-xl text-xxs font-semibold flex items-center gap-1 transition-all"
                  title="Export Seluruh Siswa Semua Kelas (Abaikan Filter)">
                  <span class="material-symbols-outlined text-sm">download_for_offline</span>
                  <span>Export Semua</span>
                </a>
              <?php endif; ?>
            </div>
          </div>

          <!-- Search and filters -->
          <form method="GET" action="admin.php" class="grid grid-cols-1 sm:grid-cols-2 <?= $isAdmin ? 'lg:grid-cols-5' : 'lg:grid-cols-4' ?> gap-3 items-end">
            <input type="hidden" name="tab" value="students" />

            <div class="sm:col-span-2 lg:col-span-2">
              <label class="block text-gray-400 text-xxs uppercase tracking-wider mb-1 px-1">Cari Nama / Kode</label>
              <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Masukkan kata kunci..."
                class="w-full bg-[#2C2C2C] border border-secondary/25 rounded-xl px-3 py-2 text-softWhite text-xs focus:border-secondary outline-none" />
            </div>

            <?php if ($isAdmin): ?>
              <div>
                <label class="block text-gray-400 text-xxs uppercase tracking-wider mb-1 px-1">Filter Kelas</label>
                <select name="filter_class" class="w-full bg-[#2C2C2C] border border-secondary/25 rounded-xl px-2.5 py-2 text-softWhite text-xs focus:border-secondary outline-none appearance-none">
                  <option value="">Semua Kelas</option>
                  <?php foreach ($classes as $cl): ?>
                    <option value="<?= htmlspecialchars($cl) ?>" <?= $filterClass === $cl ? 'selected' : '' ?>><?= htmlspecialchars($cl) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            <?php endif; ?>

            <div>
              <label class="block text-gray-400 text-xxs uppercase tracking-wider mb-1 px-1">Filter RSVP</label>
              <select name="filter_rsvp" class="w-full bg-[#2C2C2C] border border-secondary/25 rounded-xl px-2.5 py-2 text-softWhite text-xs focus:border-secondary outline-none appearance-none">
                <option value="">Semua RSVP</option>
                <option value="Pending" <?= $filterRsvp === 'Pending' ? 'selected' : '' ?>>Pending</option>
                <option value="Attending" <?= $filterRsvp === 'Attending' ? 'selected' : '' ?>>Attending (Hadir)</option>
                <option value="Absent" <?= $filterRsvp === 'Absent' ? 'selected' : '' ?>>Absent (Tidak Hadir)</option>
              </select>
            </div>

            <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-1">
              <div class="flex-1">
                <label class="block text-gray-400 text-xxs uppercase tracking-wider mb-1 px-1">Kehadiran (Hari H)</label>
                <select name="filter_checkin" class="w-full bg-[#2C2C2C] border border-secondary/25 rounded-xl px-2.5 py-2 text-softWhite text-xs focus:border-secondary outline-none appearance-none">
                  <option value="">Semua</option>
                  <option value="1" <?= $filterCheckin === '1' ? 'selected' : '' ?>>Sudah Check-In</option>
                  <option value="0" <?= $filterCheckin === '0' ? 'selected' : '' ?>>Belum Check-In</option>
                </select>
              </div>
              <button type="submit" class="bg-secondary text-primary font-bold px-3.5 lg:p-2.5 py-2 rounded-xl flex items-center justify-center hover:bg-[#E5C76B] active:scale-95 transition-all shrink-0" title="Filter / Cari">
                <span class="material-symbols-outlined text-sm">search</span>
                <span class="lg:hidden ml-1 text-xs">Cari</span>
              </button>
            </div>
          </form>

          <?php
            $companionLabels = [
              'father' => 'Ayah',
              'mother' => 'Ibu',
              'sibling' => 'Saudara',
              'parents' => 'Orang Tua',
            ];
            $studentFilterQuery = http_build_query(array_filter([
              'tab' => $activeTab,
              'search' => $search,
              'filter_class' => $filterClass,
              'filter_rsvp' => $filterRsvp,
              'filter_checkin' => $filterCheckin,
            ]));
            $studentRows = [];
            foreach ($students as $row) {
              $inviteLink = $baseUrl . "?code=" . $row['code'];
              $message = <<<TEXT
Kepada Yth.
Bapak/Ibu Orang Tua/Wali dari *{$row['name']}*,

Dengan hormat, kami mengundang Anda untuk menghadiri acara *Anugerah Yuva Abhipraya Nawasena* (Penghargaan Siswa-Siswi Berprestasi) SMK Pariwisata Metland School.

*Waktu & Tempat:*
{$eventDateFormatted} ({$eventTimeFormatted})
{$eventVenue}

Silakan melihat undangan personal Anda melalui tautan berikut:
{$inviteLink}

Mohon berkenan melakukan konfirmasi kehadiran melalui tautan tersebut. Atas perhatian dan kehadiran Bapak/Ibu, kami ucapkan terima kasih.
TEXT;

              $waUrl = "https://api.whatsapp.com/send?text=" . rawurlencode($message);
              if (!empty($row['whatsapp'])) {
                $cleanWA = preg_replace('/[^0-9]/', '', $row['whatsapp']);
                if (strpos($cleanWA, '0') === 0) {
                  $cleanWA = '62' . substr($cleanWA, 1);
                }
                $waUrl = "https://api.whatsapp.com/send?phone=" . $cleanWA . "&text=" . rawurlencode($message);
              }

              $row['_invite_link'] = $inviteLink;
              $row['_wa_url'] = $waUrl;
              $row['_companion_label'] = $companionLabels[$row['companion_type'] ?? ''] ?? 'Sendiri';
              $studentRows[] = $row;
            }
          ?>

          <!-- Mobile & Tablet Card View (Students) -->
          <div class="lg:hidden space-y-3">
            <?php if (empty($studentRows)): ?>
              <div class="text-center py-10 text-gray-500 text-xs italic border border-charcoal rounded-2xl bg-[#0B0B0B]/50 px-4">
                Tidak ada data siswa ditemukan.
              </div>
            <?php else: ?>
              <?php foreach ($studentRows as $row): ?>
                <?php $isVisible = isset($row['message_visible']) ? (int)$row['message_visible'] : 1; ?>
                <div class="bg-[#0B0B0B]/75 border border-charcoal rounded-2xl p-4 space-y-3">
                  <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                      <div class="flex items-center gap-2 flex-wrap">
                        <span class="font-bold text-secondary font-mono text-xs tracking-wider"><?= htmlspecialchars($row['code']) ?></span>
                        <span class="text-[10px] px-2 py-0.5 rounded-full bg-charcoal text-gray-300 border border-white/10"><?= htmlspecialchars($row['classroom']) ?></span>
                      </div>
                      <h4 class="font-semibold text-softWhite text-sm uppercase mt-1 leading-snug"><?= htmlspecialchars($row['name']) ?></h4>
                    </div>

                    <?php if ($row['checked_in'] == 1): ?>
                      <div class="shrink-0 text-right">
                        <span class="inline-block bg-secondary/15 text-secondary border border-secondary/35 px-2.5 py-0.5 rounded-full text-[9px] font-semibold tracking-wider uppercase">Check-In</span>
                        <span class="block text-[9px] text-gray-400 font-mono mt-0.5"><?= date('H:i', strtotime($row['checked_in_at'])) ?></span>
                      </div>
                    <?php else: ?>
                      <span class="shrink-0 text-[10px] text-gray-500 font-medium italic">Belum hadir</span>
                    <?php endif; ?>
                  </div>

                  <div class="flex items-center justify-between gap-2 flex-wrap text-xs bg-[#181818] border border-charcoal rounded-xl px-3 py-2">
                    <div class="flex items-center gap-2 flex-wrap">
                      <?php if ($row['rsvp_status'] === 'Attending'): ?>
                        <span class="bg-[#25D366]/10 text-[#25D366] border border-[#25D366]/20 px-2 py-0.5 rounded-full text-[9px] font-semibold tracking-wider uppercase">Attending</span>
                      <?php elseif ($row['rsvp_status'] === 'Absent'): ?>
                        <span class="bg-red-500/10 text-red-400 border border-red-500/20 px-2 py-0.5 rounded-full text-[9px] font-semibold tracking-wider uppercase">Absent</span>
                      <?php else: ?>
                        <span class="bg-yellow-500/10 text-yellow-400 border border-yellow-500/20 px-2 py-0.5 rounded-full text-[9px] font-semibold tracking-wider uppercase">Pending</span>
                      <?php endif; ?>

                      <span class="text-[11px] <?= $row['_companion_label'] !== 'Sendiri' ? 'text-softWhite bg-charcoal border border-white/10 px-2 py-0.5 rounded' : 'text-gray-500 italic' ?>">
                        <?= htmlspecialchars($row['_companion_label']) ?>
                      </span>
                    </div>

                    <span class="text-[11px] font-mono text-gray-400 truncate max-w-[140px]">
                      <?= htmlspecialchars($row['whatsapp'] ?: 'WA: -') ?>
                    </span>
                  </div>

                  <?php if (!empty($row['message'])): ?>
                    <div class="bg-[#181818]/80 border border-charcoal rounded-xl p-2.5 space-y-2">
                      <div class="flex items-start gap-1.5 cursor-pointer" data-name="<?= htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8') ?>" data-message="<?= htmlspecialchars($row['message'], ENT_QUOTES, 'UTF-8') ?>" onclick="showStudentMessage(this)">
                        <span class="material-symbols-outlined text-secondary text-xs shrink-0 mt-0.5">format_quote</span>
                        <p class="text-gray-300 text-xs italic line-clamp-2"><?= htmlspecialchars($row['message']) ?></p>
                      </div>
                      <?php if ($isAdmin): ?>
                        <a href="admin.php?<?= $studentFilterQuery ?>&action=toggle_message&id=<?= $row['id'] ?>"
                          class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-semibold border transition-all
                            <?= $isVisible ? 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20' : 'bg-red-500/10 text-red-400 border-red-500/20' ?>">
                          <span class="material-symbols-outlined text-xs"><?= $isVisible ? 'visibility' : 'visibility_off' ?></span>
                          <?= $isVisible ? 'Tampil di Beranda' : 'Disembunyikan' ?>
                        </a>
                      <?php endif; ?>
                    </div>
                  <?php endif; ?>

                  <div class="flex items-center gap-2 pt-0.5">
                    <a href="<?= $row['_wa_url'] ?>" target="_blank"
                      class="flex-1 inline-flex items-center justify-center gap-1.5 py-2 px-3 bg-[#25D366]/10 text-[#25D366] hover:bg-[#25D366] hover:text-black border border-[#25D366]/20 rounded-xl text-xs font-semibold transition-all">
                      <span class="material-symbols-outlined text-sm">send</span>
                      <span>WhatsApp</span>
                    </a>
                    <button data-link="<?= htmlspecialchars($row['_invite_link'], ENT_QUOTES, 'UTF-8') ?>" onclick="copyToClipboard(this.dataset.link, this)"
                      class="flex-1 inline-flex items-center justify-center gap-1.5 py-2 px-3 bg-charcoal text-softWhite hover:bg-[#383838] border border-white/10 rounded-xl text-xs font-semibold transition-all">
                      <span class="material-symbols-outlined text-sm">content_copy</span>
                      <span>Salin Link</span>
                    </button>

                    <?php if ($isAdmin): ?>
                      <a href="admin.php?tab=students&action=reset&id=<?= $row['id'] ?>" onclick="return confirm('Reset status RSVP & check-in siswa ini?')"
                        class="inline-flex items-center justify-center w-9 h-9 bg-yellow-500/10 text-yellow-400 hover:bg-yellow-500 hover:text-black border border-yellow-500/20 rounded-xl transition-all shrink-0" title="Reset Status">
                        <span class="material-symbols-outlined text-sm">restart_alt</span>
                      </a>
                      <a href="admin.php?tab=students&action=delete&id=<?= $row['id'] ?>" onclick="return confirm('Hapus siswa ini secara permanen dari database?')"
                        class="inline-flex items-center justify-center w-9 h-9 bg-red-500/10 text-red-400 hover:bg-red-500 hover:text-white border border-red-500/20 rounded-xl transition-all shrink-0" title="Hapus Siswa">
                        <span class="material-symbols-outlined text-sm">delete</span>
                      </a>
                    <?php endif; ?>
                  </div>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>

          <!-- Desktop Main table -->
          <div class="hidden lg:block overflow-x-auto custom-scrollbar border border-charcoal rounded-2xl">
            <table class="w-full text-left border-collapse min-w-[900px]">
              <thead>
                <tr class="bg-[#0B0B0B] text-[10px] text-gray-400 font-semibold uppercase tracking-wider border-b border-charcoal">
                  <th class="py-3 px-4 w-24">Kode</th>
                  <th class="py-3 px-4">Nama Siswa / Undangan</th>
                  <th class="py-3 px-4 w-28">Kelas</th>
                  <th class="py-3 px-4 w-32">WhatsApp</th>
                  <th class="py-3 px-4 w-24">RSVP</th>
                  <th class="py-3 px-4 w-28">Pendamping</th>
                  <th class="py-3 px-4 min-w-[180px]">Kesan &amp; Pesan</th>
                  <th class="py-3 px-4 w-24">Check-in</th>
                  <th class="py-3 px-4 w-36 text-center">Share &amp; Aksi</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-charcoal text-xs">
                <?php if (empty($studentRows)): ?>
                  <tr>
                    <td colspan="9" class="text-center py-12 text-gray-500 italic">
                      Tidak ada data siswa ditemukan.
                    </td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($studentRows as $row): ?>
                    <tr class="hover:bg-charcoal/50 transition-colors duration-200">
                      <td class="py-3.5 px-4 font-bold text-secondary font-mono tracking-wider"><?= htmlspecialchars($row['code']) ?></td>
                      <td class="py-3.5 px-4 font-medium text-softWhite uppercase"><?= htmlspecialchars($row['name']) ?></td>
                      <td class="py-3.5 px-4 text-gray-300"><?= htmlspecialchars($row['classroom']) ?></td>
                      <td class="py-3.5 px-4 text-gray-400 font-mono text-xxs truncate max-w-[120px]" title="<?= htmlspecialchars($row['whatsapp'] ?? '') ?>">
                        <?= htmlspecialchars($row['whatsapp'] ?: '-') ?>
                      </td>
                      <td class="py-3.5 px-4">
                        <?php if ($row['rsvp_status'] === 'Attending'): ?>
                          <span class="bg-[#25D366]/10 text-[#25D366] border border-[#25D366]/20 px-2 py-0.5 rounded-full text-[9px] font-semibold tracking-wider uppercase">Attending</span>
                        <?php elseif ($row['rsvp_status'] === 'Absent'): ?>
                          <span class="bg-red-500/10 text-red-400 border border-red-500/20 px-2 py-0.5 rounded-full text-[9px] font-semibold tracking-wider uppercase">Absent</span>
                        <?php else: ?>
                          <span class="bg-yellow-500/10 text-yellow-400 border border-yellow-500/20 px-2 py-0.5 rounded-full text-[9px] font-semibold tracking-wider uppercase">Pending</span>
                        <?php endif; ?>
                      </td>
                      <td class="py-3.5 px-4">
                        <span class="<?= $row['_companion_label'] !== 'Sendiri' ? 'text-softWhite text-[10px] bg-charcoal border border-white/10 px-2 py-0.5 rounded' : 'text-gray-500 text-[10px] italic' ?>">
                          <?= htmlspecialchars($row['_companion_label']) ?>
                        </span>
                      </td>
                      <td class="py-3.5 px-4 max-w-[220px]">
                        <?php if (!empty($row['message'])): ?>
                          <div class="flex flex-col gap-1.5">
                            <div class="cursor-pointer group flex items-start gap-1.5" title="<?= htmlspecialchars($row['message']) ?>" data-name="<?= htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8') ?>" data-message="<?= htmlspecialchars($row['message'], ENT_QUOTES, 'UTF-8') ?>" onclick="showStudentMessage(this)">
                              <span class="material-symbols-outlined text-secondary text-xs shrink-0 mt-0.5">format_quote</span>
                              <span class="text-gray-300 group-hover:text-secondary text-xs italic truncate transition-colors">
                                <?= htmlspecialchars($row['message']) ?>
                              </span>
                            </div>
                            <?php if ($isAdmin): ?>
                              <?php $isVisible = isset($row['message_visible']) ? (int)$row['message_visible'] : 1; ?>
                              <a href="admin.php?<?= $studentFilterQuery ?>&action=toggle_message&id=<?= $row['id'] ?>"
                                class="inline-flex items-center gap-1 self-start px-2 py-0.5 rounded-full text-[9px] font-semibold border transition-all
                                  <?= $isVisible ? 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20 hover:bg-red-500/10 hover:text-red-400 hover:border-red-500/20' : 'bg-red-500/10 text-red-400 border-red-500/20 hover:bg-emerald-500/10 hover:text-emerald-400 hover:border-emerald-500/20' ?>"
                                title="<?= $isVisible ? 'Klik untuk sembunyikan dari halaman utama' : 'Klik untuk tampilkan di halaman utama' ?>">
                                <span class="material-symbols-outlined text-[11px]"><?= $isVisible ? 'visibility' : 'visibility_off' ?></span>
                                <?= $isVisible ? 'Tampil' : 'Disembunyikan' ?>
                              </a>
                            <?php endif; ?>
                          </div>
                        <?php else: ?>
                          <span class="text-gray-500 italic text-[11px]">-</span>
                        <?php endif; ?>
                      </td>
                      <td class="py-3.5 px-4">
                        <?php if ($row['checked_in'] == 1): ?>
                          <div class="flex flex-col items-start">
                            <span class="bg-secondary/15 text-secondary border border-secondary/35 px-2 py-0.5 rounded-full text-[9px] font-semibold tracking-wider uppercase">Hadir</span>
                            <span class="text-[8px] text-gray-400 mt-0.5"><?= date('H:i:s', strtotime($row['checked_in_at'])) ?></span>
                          </div>
                        <?php else: ?>
                          <span class="text-gray-500 font-medium italic">Belum</span>
                        <?php endif; ?>
                      </td>
                      <td class="py-3.5 px-4 text-center space-x-1 whitespace-nowrap">
                        <a href="<?= $row['_wa_url'] ?>" target="_blank" class="inline-flex items-center justify-center w-8 h-8 bg-[#25D366]/10 text-[#25D366] hover:bg-[#25D366] hover:text-black border border-[#25D366]/20 rounded-lg transition-all" title="Bagikan Undangan via WhatsApp">
                          <span class="material-symbols-outlined text-sm">send</span>
                        </a>
                        <button data-link="<?= htmlspecialchars($row['_invite_link'], ENT_QUOTES, 'UTF-8') ?>" onclick="copyToClipboard(this.dataset.link, this)" class="inline-flex items-center justify-center w-8 h-8 bg-charcoal text-softWhite hover:bg-[#383838] border border-white/10 rounded-lg transition-all" title="Salin Link Undangan">
                          <span class="material-symbols-outlined text-sm">content_copy</span>
                        </button>

                        <?php if ($isAdmin): ?>
                          <a href="admin.php?tab=students&action=reset&id=<?= $row['id'] ?>" onclick="return confirm('Reset status RSVP & check-in siswa ini?')"
                            class="inline-flex items-center justify-center w-8 h-8 bg-yellow-500/10 text-yellow-400 hover:bg-yellow-500 hover:text-black border border-yellow-500/20 rounded-lg transition-all" title="Reset Status">
                            <span class="material-symbols-outlined text-sm">restart_alt</span>
                          </a>
                          <a href="admin.php?tab=students&action=delete&id=<?= $row['id'] ?>" onclick="return confirm('Hapus siswa ini secara permanen dari database?')"
                            class="inline-flex items-center justify-center w-8 h-8 bg-red-500/10 text-red-400 hover:bg-red-500 hover:text-white border border-red-500/20 rounded-lg transition-all" title="Hapus Siswa">
                            <span class="material-symbols-outlined text-sm">delete</span>
                          </a>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>

        </section>
      <?php endif; ?>

    </main>

    <!-- Modal Edit Akun Wali Kelas (Admin Only) -->
    <?php if ($isAdmin): ?>
      <div id="edit-wk-modal" class="fixed inset-0 bg-[#0B0B0B]/85 z-50 hidden items-center justify-center p-4 backdrop-blur-sm">
        <div class="bg-[#181818] border border-secondary/25 rounded-3xl max-w-md w-full p-5 sm:p-6 max-h-[90vh] overflow-y-auto custom-scrollbar shadow-2xl relative">
          <button onclick="closeEditWkModal()" class="absolute top-5 right-5 text-gray-400 hover:text-softWhite">
            <span class="material-symbols-outlined">close</span>
          </button>

          <h3 class="font-display font-bold text-lg text-softWhite mb-1">Edit Akun Wali Kelas</h3>
          <p class="text-xs text-gray-400 mb-4">Perbarui informasi nama, kelas, atau ubah password.</p>

          <form action="admin.php?tab=walikelas" method="POST" class="space-y-4">
            <input type="hidden" name="wk_id" id="edit-wk-id" />

            <div>
              <label class="block text-gray-400 text-xxs uppercase tracking-wider mb-1">Nama Wali Kelas</label>
              <input type="text" name="wk_name" id="edit-wk-name" required
                class="w-full bg-[#2C2C2C] border border-secondary/25 rounded-xl px-3 py-2 text-softWhite text-xs focus:border-secondary outline-none" />
            </div>

            <div>
              <label class="block text-gray-400 text-xxs uppercase tracking-wider mb-1">Kelas Binaan</label>
              <input type="text" name="wk_classroom" id="edit-wk-classroom" required list="classes-datalist"
                class="w-full bg-[#2C2C2C] border border-secondary/25 rounded-xl px-3 py-2 text-softWhite text-xs focus:border-secondary outline-none" />
            </div>

            <div>
              <label class="block text-gray-400 text-xxs uppercase tracking-wider mb-1">Ganti Password (Kosongkan jika tidak diubah)</label>
              <input type="password" name="wk_new_password" placeholder="Masukkan password baru..."
                class="w-full bg-[#2C2C2C] border border-secondary/25 rounded-xl px-3 py-2 text-softWhite text-xs focus:border-secondary outline-none" />
            </div>

            <div class="flex gap-2 pt-2">
              <button type="button" onclick="closeEditWkModal()" class="flex-1 bg-charcoal border border-white/10 text-softWhite font-semibold py-2.5 rounded-xl text-xs hover:bg-[#383838] transition-colors">
                Batal
              </button>
              <button type="submit" name="update_walikelas" class="flex-1 bg-secondary text-primary font-bold py-2.5 rounded-xl text-xs uppercase tracking-wider hover:bg-[#E5C76B] transition-colors">
                Simpan Perubahan
              </button>
            </div>
          </form>
        </div>
      </div>

      <!-- Modal Edit Galeri (Admin Only) -->
      <div id="edit-gallery-modal" class="fixed inset-0 bg-[#0B0B0B]/85 z-50 hidden items-center justify-center p-4 backdrop-blur-sm">
        <div class="bg-[#181818] border border-secondary/25 rounded-3xl max-w-lg w-full p-5 sm:p-6 max-h-[90vh] overflow-y-auto custom-scrollbar shadow-2xl relative">
          <button onclick="closeEditGalleryModal()" class="absolute top-5 right-5 text-gray-400 hover:text-softWhite">
            <span class="material-symbols-outlined">close</span>
          </button>

          <h3 class="font-display font-bold text-lg text-softWhite mb-1">Edit Item Galeri Tahun Lalu</h3>
          <p class="text-xs text-gray-400 mb-4">Perbarui judul, tahun, keterangan, atau ganti foto dokumentasi.</p>

          <form action="admin.php?tab=galeri" method="POST" enctype="multipart/form-data" class="space-y-4">
            <input type="hidden" name="gallery_id" id="edit-gallery-id" />

            <div class="flex flex-col sm:flex-row sm:items-center gap-3 sm:gap-4 bg-[#0B0B0B] border border-charcoal rounded-2xl p-3">
              <img id="edit-gallery-preview" src="" alt="Preview" class="w-full sm:w-24 h-32 sm:h-20 object-cover rounded-xl border border-charcoal shrink-0" />
              <div class="flex-1 min-w-0">
                <label class="block text-gray-400 text-[10px] uppercase tracking-wider mb-1">Ganti Foto (Opsional)</label>
                <input type="file" name="gallery_image" accept="image/*"
                  onchange="previewImageFile(this, 'edit-gallery-preview')"
                  class="w-full text-xs text-gray-300 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-[11px] file:font-bold file:bg-secondary file:text-primary hover:file:bg-[#E5C76B] cursor-pointer" />
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
              <div class="sm:col-span-2">
                <label class="block text-gray-400 text-xxs uppercase tracking-wider mb-1">Judul Momen *</label>
                <input type="text" name="gallery_title" id="edit-gallery-title" required
                  class="w-full bg-[#2C2C2C] border border-secondary/25 rounded-xl px-3 py-2 text-softWhite text-xs focus:border-secondary outline-none" />
              </div>
              <div>
                <label class="block text-gray-400 text-xxs uppercase tracking-wider mb-1">Label Tahun</label>
                <input type="text" name="gallery_year" id="edit-gallery-year"
                  class="w-full bg-[#2C2C2C] border border-secondary/25 rounded-xl px-3 py-2 text-softWhite text-xs focus:border-secondary outline-none" />
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
              <div class="sm:col-span-2">
                <label class="block text-gray-400 text-xxs uppercase tracking-wider mb-1">Keterangan Singkat</label>
                <input type="text" name="gallery_description" id="edit-gallery-description"
                  class="w-full bg-[#2C2C2C] border border-secondary/25 rounded-xl px-3 py-2 text-softWhite text-xs focus:border-secondary outline-none" />
              </div>
              <div>
                <label class="block text-gray-400 text-xxs uppercase tracking-wider mb-1">Urutan Tampil</label>
                <input type="number" name="gallery_sort_order" id="edit-gallery-sort" min="0"
                  class="w-full bg-[#2C2C2C] border border-secondary/25 rounded-xl px-3 py-2 text-softWhite text-xs focus:border-secondary outline-none" />
              </div>
            </div>

            <div class="flex gap-2 pt-2">
              <button type="button" onclick="closeEditGalleryModal()" class="flex-1 bg-charcoal border border-white/10 text-softWhite font-semibold py-2.5 rounded-xl text-xs hover:bg-[#383838] transition-colors">
                Batal
              </button>
              <button type="submit" name="update_gallery" class="flex-1 bg-secondary text-primary font-bold py-2.5 rounded-xl text-xs uppercase tracking-wider hover:bg-[#E5C76B] transition-colors">
                Simpan Perubahan
              </button>
            </div>
          </form>
        </div>
      </div>

      <!-- Modal Edit Password User (Admin Only) -->
      <div id="edit-user-password-modal" class="fixed inset-0 bg-[#0B0B0B]/85 z-50 hidden items-center justify-center p-4 backdrop-blur-sm">
        <div class="bg-[#181818] border border-secondary/25 rounded-3xl max-w-md w-full p-5 sm:p-6 max-h-[90vh] overflow-y-auto custom-scrollbar shadow-2xl relative">
          <button type="button" onclick="closeEditUserPasswordModal()" class="absolute top-5 right-5 text-gray-400 hover:text-softWhite">
            <span class="material-symbols-outlined">close</span>
          </button>

          <h3 class="font-display font-bold text-lg text-softWhite mb-1 flex items-center gap-2">
            <span class="material-symbols-outlined text-secondary">key</span>
            Edit Password User
          </h3>
          <p class="text-xs text-gray-400 mb-4">Atur password baru untuk akun yang dipilih.</p>

          <div class="bg-[#0B0B0B] border border-charcoal rounded-2xl p-3.5 mb-4 flex items-center justify-between gap-3">
            <div class="min-w-0">
              <p id="ep-user-name" class="text-sm font-semibold text-softWhite truncate">-</p>
              <p id="ep-user-username" class="text-[11px] font-mono text-gray-400 truncate">@-</p>
            </div>
            <span id="ep-user-role" class="shrink-0 text-[10px] uppercase tracking-wider px-2.5 py-0.5 rounded-full font-bold bg-secondary/15 text-secondary border border-secondary/35">Role</span>
          </div>

          <form action="admin.php?tab=pengaturan" method="POST" class="space-y-4">
            <input type="hidden" name="target_user_id" id="ep-user-id" />

            <div id="ep-current-password-group" class="hidden">
              <label class="block text-gray-400 text-xxs uppercase tracking-wider mb-1">Password Saat Ini *</label>
              <div class="relative">
                <input type="password" name="current_password" id="ep-current-password" placeholder="Masukkan password saat ini..."
                  class="w-full bg-[#2C2C2C] border border-secondary/25 rounded-xl px-3 py-2 pr-10 text-softWhite text-xs focus:border-secondary outline-none" />
                <button type="button" onclick="togglePasswordVisibility('ep-current-password', this)" class="absolute inset-y-0 right-2.5 flex items-center text-gray-400 hover:text-secondary">
                  <span class="material-symbols-outlined text-base">visibility</span>
                </button>
              </div>
            </div>

            <div>
              <label class="block text-gray-400 text-xxs uppercase tracking-wider mb-1">Password Baru (Min. 6 Karakter) *</label>
              <div class="relative">
                <input type="password" name="new_password" id="ep-new-password" required minlength="6" placeholder="Masukkan password baru..."
                  class="w-full bg-[#2C2C2C] border border-secondary/25 rounded-xl px-3 py-2 pr-10 text-softWhite text-xs focus:border-secondary outline-none" />
                <button type="button" onclick="togglePasswordVisibility('ep-new-password', this)" class="absolute inset-y-0 right-2.5 flex items-center text-gray-400 hover:text-secondary">
                  <span class="material-symbols-outlined text-base">visibility</span>
                </button>
              </div>
            </div>

            <div>
              <label class="block text-gray-400 text-xxs uppercase tracking-wider mb-1">Konfirmasi Password Baru *</label>
              <div class="relative">
                <input type="password" name="confirm_password" id="ep-confirm-password" required minlength="6" placeholder="Ulangi password baru..."
                  class="w-full bg-[#2C2C2C] border border-secondary/25 rounded-xl px-3 py-2 pr-10 text-softWhite text-xs focus:border-secondary outline-none" />
                <button type="button" onclick="togglePasswordVisibility('ep-confirm-password', this)" class="absolute inset-y-0 right-2.5 flex items-center text-gray-400 hover:text-secondary">
                  <span class="material-symbols-outlined text-base">visibility</span>
                </button>
              </div>
            </div>

            <div class="flex gap-2 pt-2">
              <button type="button" onclick="closeEditUserPasswordModal()" class="flex-1 bg-charcoal border border-white/10 text-softWhite font-semibold py-2.5 rounded-xl text-xs hover:bg-[#383838] transition-colors">
                Batal
              </button>
              <button type="submit" name="update_user_password" class="flex-1 bg-secondary text-primary font-bold py-2.5 rounded-xl text-xs uppercase tracking-wider hover:bg-[#E5C76B] transition-colors">
                Simpan Password
              </button>
            </div>
          </form>
        </div>
      </div>
    <?php endif; ?>

    <!-- Modal Ganti Password Sendiri (Wali Kelas Only) -->
    <?php if ($isWaliKelas): ?>
      <div id="own-password-modal" class="fixed inset-0 bg-[#0B0B0B]/85 z-50 hidden items-center justify-center p-4 backdrop-blur-sm">
        <div class="bg-[#181818] border border-secondary/25 rounded-3xl max-w-md w-full p-5 sm:p-6 max-h-[90vh] overflow-y-auto custom-scrollbar shadow-2xl relative">
          <button type="button" onclick="closeOwnPasswordModal()" class="absolute top-5 right-5 text-gray-400 hover:text-softWhite">
            <span class="material-symbols-outlined">close</span>
          </button>

          <h3 class="font-display font-bold text-lg text-softWhite mb-1 flex items-center gap-2">
            <span class="material-symbols-outlined text-secondary">key</span>
            Ganti Password Akun
          </h3>
          <p class="text-xs text-gray-400 mb-4">Masukkan password saat ini dan password baru minimal 6 karakter.</p>

          <form action="admin.php" method="POST" class="space-y-4">
            <div>
              <label class="block text-gray-400 text-xxs uppercase tracking-wider mb-1">Password Saat Ini *</label>
              <div class="relative">
                <input type="password" name="current_password" id="own-current-password" required placeholder="Masukkan password saat ini..."
                  class="w-full bg-[#2C2C2C] border border-secondary/25 rounded-xl px-3 py-2 pr-10 text-softWhite text-xs focus:border-secondary outline-none" />
                <button type="button" onclick="togglePasswordVisibility('own-current-password', this)" class="absolute inset-y-0 right-2.5 flex items-center text-gray-400 hover:text-secondary">
                  <span class="material-symbols-outlined text-base">visibility</span>
                </button>
              </div>
            </div>

            <div>
              <label class="block text-gray-400 text-xxs uppercase tracking-wider mb-1">Password Baru (Min. 6 Karakter) *</label>
              <div class="relative">
                <input type="password" name="new_password" id="own-new-password" required minlength="6" placeholder="Masukkan password baru..."
                  class="w-full bg-[#2C2C2C] border border-secondary/25 rounded-xl px-3 py-2 pr-10 text-softWhite text-xs focus:border-secondary outline-none" />
                <button type="button" onclick="togglePasswordVisibility('own-new-password', this)" class="absolute inset-y-0 right-2.5 flex items-center text-gray-400 hover:text-secondary">
                  <span class="material-symbols-outlined text-base">visibility</span>
                </button>
              </div>
            </div>

            <div>
              <label class="block text-gray-400 text-xxs uppercase tracking-wider mb-1">Konfirmasi Password Baru *</label>
              <div class="relative">
                <input type="password" name="confirm_password" id="own-confirm-password" required minlength="6" placeholder="Ulangi password baru..."
                  class="w-full bg-[#2C2C2C] border border-secondary/25 rounded-xl px-3 py-2 pr-10 text-softWhite text-xs focus:border-secondary outline-none" />
                <button type="button" onclick="togglePasswordVisibility('own-confirm-password', this)" class="absolute inset-y-0 right-2.5 flex items-center text-gray-400 hover:text-secondary">
                  <span class="material-symbols-outlined text-base">visibility</span>
                </button>
              </div>
            </div>

            <div class="flex gap-2 pt-2">
              <button type="button" onclick="closeOwnPasswordModal()" class="flex-1 bg-charcoal border border-white/10 text-softWhite font-semibold py-2.5 rounded-xl text-xs hover:bg-[#383838] transition-colors">
                Batal
              </button>
              <button type="submit" name="update_own_password" class="flex-1 bg-secondary text-primary font-bold py-2.5 rounded-xl text-xs uppercase tracking-wider hover:bg-[#E5C76B] transition-colors">
                Simpan Password
              </button>
            </div>
          </form>
        </div>
      </div>
    <?php endif; ?>

    <footer class="bg-[#0B0B0B] py-6 border-t border-charcoal text-center text-[10px] tracking-widest text-gray-500 uppercase">
      SMK Pariwisata Metland School &bull; <?= $isAdmin ? 'ADMIN CONTROL PANEL' : 'PORTAL WALI KELAS' ?>
    </footer>

    <script>
      function showStudentMessage(el) {
        if (!el) return;
        const name = el.dataset.name || '';
        const msg = el.dataset.message || '';
        alert('Kesan & Pesan dari ' + name + ':\n\n' + msg);
      }

      function copyToClipboard(text, btn) {
        navigator.clipboard.writeText(text).then(() => {
          const origHtml = btn.innerHTML;
          btn.innerHTML = '<span class="material-symbols-outlined text-sm">check</span>';
          btn.classList.add('bg-secondary/20', 'text-secondary');
          setTimeout(() => {
            btn.innerHTML = origHtml;
            btn.classList.remove('bg-secondary/20', 'text-secondary');
          }, 1200);
        }).catch(err => {
          console.error("Failed to copy link:", err);
          alert("Gagal menyalin link. Salin manual: " + text);
        });
      }

      function previewImageFile(input, previewId) {
        const previewEl = document.getElementById(previewId);
        if (!previewEl) return;
        if (input.files && input.files[0]) {
          const reader = new FileReader();
          reader.onload = function(e) {
            previewEl.src = e.target.result;
            previewEl.classList.remove('hidden');
          };
          reader.readAsDataURL(input.files[0]);
        }
      }

      function openEditWkModal(wkData) {
        document.getElementById('edit-wk-id').value = wkData.id;
        document.getElementById('edit-wk-name').value = wkData.name || wkData.username;
        document.getElementById('edit-wk-classroom').value = wkData.classroom || '';
        const modal = document.getElementById('edit-wk-modal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
      }

      function closeEditWkModal() {
        const modal = document.getElementById('edit-wk-modal');
        modal.classList.remove('flex');
        modal.classList.add('hidden');
      }

      function openEditGalleryModal(item) {
        document.getElementById('edit-gallery-id').value = item.id;
        document.getElementById('edit-gallery-title').value = item.title || '';
        document.getElementById('edit-gallery-year').value = item.year_label || '';
        document.getElementById('edit-gallery-description').value = item.description || '';
        document.getElementById('edit-gallery-sort').value = item.sort_order ?? 0;
        const preview = document.getElementById('edit-gallery-preview');
        preview.src = item.image_path || '';
        preview.classList.remove('hidden');
        const modal = document.getElementById('edit-gallery-modal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
      }

      const CURRENT_USER_ID = <?= $currentUserId ?>;

      function togglePasswordVisibility(inputId, btn) {
        const input = document.getElementById(inputId);
        if (!input || !btn) return;
        const icon = btn.querySelector('.material-symbols-outlined');
        if (input.type === 'password') {
          input.type = 'text';
          if (icon) icon.textContent = 'visibility_off';
        } else {
          input.type = 'password';
          if (icon) icon.textContent = 'visibility';
        }
      }

      function resetPasswordInputState(ids) {
        ids.forEach((id) => {
          const input = document.getElementById(id);
          if (!input) return;
          input.value = '';
          input.type = 'password';
          const btn = input.parentElement ? input.parentElement.querySelector('button .material-symbols-outlined') : null;
          if (btn) btn.textContent = 'visibility';
        });
      }

      function openEditUserPasswordModal(userData) {
        document.getElementById('ep-user-id').value = userData.id;
        document.getElementById('ep-user-name').textContent = userData.name || userData.username || '-';
        document.getElementById('ep-user-username').textContent = '@' + (userData.username || '-');

        const roleBadge = document.getElementById('ep-user-role');
        const isAdminRole = (userData.role || 'admin') === 'admin';
        roleBadge.textContent = isAdminRole ? 'Administrator' : 'Wali Kelas';
        roleBadge.className = isAdminRole
          ? 'shrink-0 text-[10px] uppercase tracking-wider px-2.5 py-0.5 rounded-full font-bold bg-secondary/15 text-secondary border border-secondary/35'
          : 'shrink-0 text-[10px] uppercase tracking-wider px-2.5 py-0.5 rounded-full font-bold bg-blue-500/15 text-blue-400 border border-blue-500/35';

        resetPasswordInputState(['ep-current-password', 'ep-new-password', 'ep-confirm-password']);

        const currentPwGroup = document.getElementById('ep-current-password-group');
        const currentPwInput = document.getElementById('ep-current-password');
        if (Number(userData.id) === Number(CURRENT_USER_ID)) {
          currentPwGroup.classList.remove('hidden');
          currentPwInput.required = true;
        } else {
          currentPwGroup.classList.add('hidden');
          currentPwInput.required = false;
        }

        const modal = document.getElementById('edit-user-password-modal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
      }

      function closeEditUserPasswordModal() {
        const modal = document.getElementById('edit-user-password-modal');
        if (!modal) return;
        modal.classList.remove('flex');
        modal.classList.add('hidden');
      }

      function openOwnPasswordModal() {
        resetPasswordInputState(['own-current-password', 'own-new-password', 'own-confirm-password']);
        const modal = document.getElementById('own-password-modal');
        if (!modal) return;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
      }

      function closeOwnPasswordModal() {
        const modal = document.getElementById('own-password-modal');
        if (!modal) return;
        modal.classList.remove('flex');
        modal.classList.add('hidden');
      }

      function closeEditGalleryModal() {
        const modal = document.getElementById('edit-gallery-modal');
        modal.classList.remove('flex');
        modal.classList.add('hidden');
      }
    </script>
  </body>
</html>
