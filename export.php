<?php
// export.php
// Dedicated Export Handler for Excel (.xls) and PDF / Printable Attendance Sheet

function handleExport($pdo, $action, $isWaliKelas, $currentClassroom, $currentName) {
    $exportSearch = trim($_GET['search'] ?? '');
    $exportClass = trim($_GET['filter_class'] ?? '');
    $exportRsvp = trim($_GET['filter_rsvp'] ?? '');
    $exportCheckin = trim($_GET['filter_checkin'] ?? '');
    $exportAll = (isset($_GET['all']) && $_GET['all'] === '1');

    $exportParams = [];
    if ($isWaliKelas) {
        $exportQuery = "SELECT * FROM students WHERE classroom = ?";
        $exportParams[] = $currentClassroom;
        $activeClassLabel = $currentClassroom;
    } else {
        $exportQuery = "SELECT * FROM students WHERE 1=1";
        if (!$exportAll && $exportClass !== '') {
            $exportQuery .= " AND classroom = ?";
            $exportParams[] = $exportClass;
            $activeClassLabel = $exportClass;
        } else {
            $activeClassLabel = 'Seluruh Kelas';
        }
    }

    if (!$exportAll) {
        if ($exportSearch !== '') {
            $exportQuery .= " AND (name LIKE ? OR code LIKE ?)";
            $exportParams[] = "%$exportSearch%";
            $exportParams[] = "%$exportSearch%";
        }
        if ($exportRsvp !== '') {
            $exportQuery .= " AND rsvp_status = ?";
            $exportParams[] = $exportRsvp;
        }
        if ($exportCheckin !== '') {
            $exportQuery .= " AND checked_in = ?";
            $exportParams[] = ($exportCheckin === '1' ? 1 : 0);
        }
    }

    $exportQuery .= " ORDER BY classroom ASC, name ASC";
    $stmtExp = $pdo->prepare($exportQuery);
    $stmtExp->execute($exportParams);
    $exportStudents = $stmtExp->fetchAll();

    $totalExport = count($exportStudents);
    $totalHadirCheckin = 0;
    $totalAttendingRsvp = 0;
    $totalAbsentRsvp = 0;
    $totalPendingRsvp = 0;
    foreach ($exportStudents as $st) {
        if ($st['checked_in'] == 1) $totalHadirCheckin++;
        if ($st['rsvp_status'] === 'Attending') $totalAttendingRsvp++;
        elseif ($st['rsvp_status'] === 'Absent') $totalAbsentRsvp++;
        else $totalPendingRsvp++;
    }

    // 1. EXCEL EXPORT (.XLS)
    if ($action === 'export_excel') {
        $cleanClass = preg_replace('/[^A-Za-z0-9_]/', '_', $activeClassLabel);
        $filename = 'Daftar_Hadir_YAN_' . $cleanClass . '_' . date('Ymd_His') . '.xls';
        
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');
        header('Cache-Control: max-age=0');
        echo "\xEF\xBB\xBF"; // UTF-8 BOM for Excel
        ?>
<!DOCTYPE html>
<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
<head>
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <!--[if gte mso 9]>
  <xml>
    <x:ExcelWorkbook>
      <x:ExcelWorksheets>
        <x:ExcelWorksheet>
          <x:Name>Daftar Hadir YAN 2026</x:Name>
          <x:WorksheetOptions>
            <x:DisplayGridlines/>
          </x:WorksheetOptions>
        </x:ExcelWorksheet>
      </x:ExcelWorksheets>
    </x:ExcelWorkbook>
  </xml>
  <![endif]-->
  <style>
    body { font-family: Calibri, Arial, sans-serif; font-size: 11pt; color: #111; }
    table { border-collapse: collapse; width: 100%; }
    .title { font-size: 16pt; font-weight: bold; text-align: center; color: #000; height: 30px; }
    .subtitle { font-size: 12pt; font-weight: bold; text-align: center; color: #444; height: 22px; }
    .info-label { font-size: 10pt; font-weight: bold; color: #333; }
    .info-val { font-size: 10pt; color: #111; }
    .th-header { background-color: #D4AF37; color: #000000; font-weight: bold; border: 1px solid #000; text-align: center; vertical-align: middle; height: 32px; font-size: 10pt; }
    .td-cell { border: 1px solid #777777; vertical-align: middle; padding: 6px 8px; font-size: 10pt; }
    .text-center { text-align: center; }
    .text-left { text-align: left; }
    .text-right { text-align: right; }
    .text-str { mso-number-format:"\@"; }
    .badge-hadir { background-color: #D1FAE5; color: #065F46; font-weight: bold; text-align: center; }
    .badge-absen { background-color: #FEE2E2; color: #991B1B; font-weight: bold; text-align: center; }
    .badge-pending { background-color: #FEF3C7; color: #92400E; font-weight: bold; text-align: center; }
  </style>
</head>
<body>
  <table>
    <tr>
      <td colspan="10" class="title">DAFTAR HADIR ANUGERAH YUVA ABHIPRAYA NAWASENA</td>
    </tr>
    <tr>
      <td colspan="10" class="subtitle">SMK PARIWISATA METLAND SCHOOL</td>
    </tr>
    <tr><td colspan="10"></td></tr>
    <tr>
      <td colspan="2" class="info-label">Kelas / Kategori:</td>
      <td colspan="3" class="info-val"><?= htmlspecialchars($activeClassLabel) ?></td>
      <td colspan="2" class="info-label">Tanggal Ekspor:</td>
      <td colspan="3" class="info-val"><?= date('d F Y, H:i') ?> WIB</td>
    </tr>
    <tr>
      <td colspan="2" class="info-label">Total Undangan:</td>
      <td colspan="3" class="info-val"><?= $totalExport ?> Siswa / Tamu</td>
      <td colspan="2" class="info-label">Telah Check-In (Hari H):</td>
      <td colspan="3" class="info-val"><b><?= $totalHadirCheckin ?></b> dari <?= $totalExport ?> Orang</td>
    </tr>
    <tr>
      <td colspan="2" class="info-label">Konfirmasi RSVP:</td>
      <td colspan="8" class="info-val">Hadir: <?= $totalAttendingRsvp ?> | Tidak Hadir: <?= $totalAbsentRsvp ?> | Pending: <?= $totalPendingRsvp ?></td>
    </tr>
    <tr><td colspan="10"></td></tr>
    <thead>
      <tr>
        <th class="th-header" style="width: 40px;">No</th>
        <th class="th-header" style="width: 110px;">Kode Undangan</th>
        <th class="th-header" style="width: 260px;">Nama Siswa / Tamu</th>
        <th class="th-header" style="width: 120px;">Kelas</th>
        <th class="th-header" style="width: 130px;">WhatsApp</th>
        <th class="th-header" style="width: 110px;">Status RSVP</th>
        <th class="th-header" style="width: 110px;">Pendamping</th>
        <th class="th-header" style="width: 240px;">Kesan &amp; Pesan</th>
        <th class="th-header" style="width: 110px;">Status Check-In</th>
        <th class="th-header" style="width: 140px;">Waktu Check-In</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($exportStudents)): ?>
        <tr>
          <td colspan="10" class="td-cell text-center" style="height: 40px; color: #888; font-style: italic;">Tidak ada data yang ditemukan.</td>
        </tr>
      <?php else: ?>
        <?php $no = 1; foreach ($exportStudents as $row): ?>
          <?php
            $companionText = 'Sendiri';
            if ($row['companion_type'] === 'father') $companionText = 'Ayah';
            elseif ($row['companion_type'] === 'mother') $companionText = 'Ibu';
            elseif ($row['companion_type'] === 'sibling') $companionText = 'Saudara';
            elseif ($row['companion_type'] === 'parents') $companionText = 'Orang Tua / Wali';
            
            $rsvpClass = 'badge-pending';
            if ($row['rsvp_status'] === 'Attending') $rsvpClass = 'badge-hadir';
            elseif ($row['rsvp_status'] === 'Absent') $rsvpClass = 'badge-absen';

            $checkinStatusText = ($row['checked_in'] == 1) ? 'HADIR' : 'Belum';
            $checkinTimeText = ($row['checked_in'] == 1 && !empty($row['checked_in_at'])) ? date('H:i:s d/m/Y', strtotime($row['checked_in_at'])) : '-';
          ?>
          <tr>
            <td class="td-cell text-center"><?= $no ?></td>
            <td class="td-cell text-center text-str" style="font-weight: bold;"><?= htmlspecialchars($row['code']) ?></td>
            <td class="td-cell text-left" style="font-weight: bold;"><?= htmlspecialchars(strtoupper($row['name'])) ?></td>
            <td class="td-cell text-center"><?= htmlspecialchars($row['classroom']) ?></td>
            <td class="td-cell text-center text-str"><?= htmlspecialchars($row['whatsapp'] ?: '-') ?></td>
            <td class="td-cell <?= $rsvpClass ?> text-center"><?= htmlspecialchars($row['rsvp_status']) ?></td>
            <td class="td-cell text-center"><?= htmlspecialchars($companionText) ?></td>
            <td class="td-cell text-left" style="font-style: italic;"><?= htmlspecialchars($row['message'] ?: '-') ?></td>
            <td class="td-cell <?= $row['checked_in'] == 1 ? 'badge-hadir' : 'text-center' ?>"><?= $checkinStatusText ?></td>
            <td class="td-cell text-center text-str"><?= $checkinTimeText ?></td>
          </tr>
        <?php $no++; endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</body>
</html>
        <?php
        exit;
    }

    // 2. PDF / PRINT ATTENDANCE SHEET (.PDF / PRINT)
    if ($action === 'export_pdf') {
        ?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <title>Daftar Hadir Anugerah Yuva Abhipraya Nawasena - <?= htmlspecialchars($activeClassLabel) ?></title>
  <link rel="icon" href="img/metschoo/Metschoo.png" />
  <style>
    @page {
      size: A4 landscape;
      margin: 10mm 12mm 12mm 12mm;
    }
    * {
      box-sizing: border-box;
      -webkit-print-color-adjust: exact !important;
      print-color-adjust: exact !important;
    }
    body {
      font-family: Arial, Helvetica, sans-serif;
      font-size: 11px;
      color: #111;
      background-color: #f3f4f6;
      margin: 0;
      padding: 20px;
    }
    .print-container {
      max-width: 1100px;
      margin: 0 auto;
      background: #fff;
      padding: 24px 30px;
      box-shadow: 0 4px 20px rgba(0,0,0,0.08);
      border-radius: 8px;
    }
    /* Floating Action Bar (Hidden when printing) */
    .action-bar {
      position: fixed;
      top: 15px;
      right: 20px;
      z-index: 9999;
      display: flex;
      gap: 10px;
      background: rgba(15, 15, 15, 0.92);
      backdrop-filter: blur(8px);
      padding: 8px 14px;
      border-radius: 40px;
      box-shadow: 0 8px 24px rgba(0,0,0,0.3);
      border: 1px solid rgba(212, 175, 55, 0.4);
    }
    .btn-action {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 8px 16px;
      font-size: 12px;
      font-weight: bold;
      border-radius: 30px;
      cursor: pointer;
      text-decoration: none;
      transition: all 0.2s ease;
      border: none;
    }
    .btn-print {
      background: #D4AF37;
      color: #000;
    }
    .btn-print:hover {
      background: #e6c555;
      transform: scale(1.03);
    }
    .btn-back {
      background: rgba(255,255,255,0.12);
      color: #fff;
    }
    .btn-back:hover {
      background: rgba(255,255,255,0.2);
    }

    /* Kop Dokumen */
    .kop-wrapper {
      display: flex;
      align-items: center;
      justify-content: space-between;
      border-bottom: 3px double #000;
      padding-bottom: 12px;
      margin-bottom: 15px;
    }
    .kop-logo {
      width: 65px;
      height: 65px;
      object-fit: contain;
    }
    .kop-center {
      text-align: center;
      flex: 1;
      padding: 0 15px;
    }
    .kop-school {
      font-size: 16px;
      font-weight: 800;
      letter-spacing: 1px;
      text-transform: uppercase;
      margin: 0;
      color: #111;
    }
    .kop-title {
      font-size: 13.5px;
      font-weight: 700;
      text-transform: uppercase;
      margin: 3px 0 2px 0;
      color: #b38b19;
    }
    .kop-subtitle {
      font-size: 11px;
      font-weight: 600;
      color: #333;
      margin: 0;
    }
    .kop-address {
      font-size: 9px;
      color: #666;
      margin-top: 3px;
    }

    /* Meta Info Strip */
    .meta-strip {
      display: grid;
      grid-template-columns: 1fr 1fr;
      background: #f9fafb;
      border: 1px solid #e5e7eb;
      border-radius: 6px;
      padding: 8px 14px;
      margin-bottom: 14px;
      font-size: 10.5px;
      row-gap: 4px;
    }
    .meta-item {
      display: flex;
      gap: 6px;
    }
    .meta-label {
      font-weight: bold;
      color: #4b5563;
      min-width: 110px;
    }
    .meta-val {
      color: #111827;
      font-weight: 600;
    }

    /* Table Styles */
    table.attendance-table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 20px;
    }
    table.attendance-table th {
      background-color: #1a1a1a !important;
      color: #ffffff !important;
      font-size: 10px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      padding: 8px 6px;
      border: 1px solid #111;
      text-align: center;
    }
    table.attendance-table td {
      padding: 6px 7px;
      border: 1px solid #999;
      vertical-align: middle;
      font-size: 10px;
    }
    table.attendance-table tr:nth-child(even) td {
      background-color: #fafafa;
    }
    .text-center { text-align: center; }
    .text-left { text-align: left; }
    .text-right { text-align: right; }
    .font-bold { font-weight: bold; }
    .font-mono { font-family: monospace; }
    
    .badge {
      display: inline-block;
      padding: 2px 6px;
      border-radius: 4px;
      font-size: 9px;
      font-weight: bold;
      text-transform: uppercase;
    }
    .badge-green { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
    .badge-red { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
    .badge-yellow { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }

    /* Signature Box */
    .signature-section {
      margin-top: 25px;
      display: flex;
      justify-content: space-between;
      page-break-inside: avoid;
    }
    .sig-box {
      text-align: center;
      width: 220px;
      font-size: 10.5px;
    }
    .sig-space {
      height: 55px;
    }
    .sig-name {
      font-weight: bold;
      text-decoration: underline;
    }

    /* Print Media Specifics */
    @media print {
      .no-print {
        display: none !important;
      }
      body {
        background: #fff !important;
        padding: 0 !important;
      }
      .print-container {
        box-shadow: none !important;
        padding: 0 !important;
        max-width: 100% !important;
      }
      table.attendance-table th {
        background-color: #eee !important;
        color: #000 !important;
      }
      tr {
        page-break-inside: avoid;
      }
    }
  </style>
</head>
<body>
  
  <!-- Floating Print & Back Actions -->
  <div class="action-bar no-print">
    <a href="admin.php?<?= http_build_query(array_filter(['tab' => 'students', 'search' => $exportSearch, 'filter_class' => $exportClass, 'filter_rsvp' => $exportRsvp, 'filter_checkin' => $exportCheckin])) ?>" class="btn-action btn-back">
      ← Kembali ke Admin
    </a>
    <button onclick="window.print()" class="btn-action btn-print">
      🖨️ Cetak / Simpan PDF
    </button>
  </div>

  <div class="print-container">
    <!-- Kop Surat -->
    <div class="kop-wrapper">
      <img src="img/metschoo/Metschoo.png" alt="Logo SMK Pariwisata Metland School" class="kop-logo" />
      <div class="kop-center">
        <h1 class="kop-school">SMK PARIWISATA METLAND SCHOOL</h1>
        <h2 class="kop-title">ANUGERAH YUVA ABHIPRAYA NAWASENA • PENGHARGAAN SISWA BERPRESTASI</h2>
        <p class="kop-subtitle">DAFTAR HADIR PESERTA &amp; TAMU UNDANGAN</p>
        <p class="kop-address">Jl. Kota Taman Metropolitan, Cileungsi Kidul, Kec. Cileungsi, Kab. Bogor, Jawa Barat 16820</p>
      </div>
      <img src="img/metschoo/always-inspiring.png" alt="Always Inspiring" class="kop-logo" />
    </div>

    <!-- Meta Strip -->
    <div class="meta-strip">
      <div class="meta-item">
        <span class="meta-label">Kelas / Kategori:</span>
        <span class="meta-val"><?= htmlspecialchars($activeClassLabel) ?></span>
      </div>
      <div class="meta-item">
        <span class="meta-label">Tanggal Cetak:</span>
        <span class="meta-val"><?= date('d F Y, H:i') ?> WIB</span>
      </div>
      <div class="meta-item">
        <span class="meta-label">Total Peserta:</span>
        <span class="meta-val"><?= $totalExport ?> Siswa / Undangan</span>
      </div>
      <div class="meta-item">
        <span class="meta-label">Kehadiran (Check-In):</span>
        <span class="meta-val"><?= $totalHadirCheckin ?> Hadir &bull; <?= ($totalExport - $totalHadirCheckin) ?> Belum Check-in</span>
      </div>
    </div>

    <!-- Table -->
    <table class="attendance-table">
      <thead>
        <tr>
          <th style="width: 32px;">No</th>
          <th style="width: 85px;">Kode</th>
          <th>Nama Siswa / Tamu Undangan</th>
          <th style="width: 95px;">Kelas</th>
          <th style="width: 100px;">WhatsApp</th>
          <th style="width: 75px;">RSVP</th>
          <th style="width: 85px;">Pendamping</th>
          <th style="width: 120px;">Kehadiran &amp; Waktu Check-In</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($exportStudents)): ?>
          <tr>
            <td colspan="8" class="text-center" style="padding: 20px; color: #666; font-style: italic;">
              Tidak ada data siswa ditemukan.
            </td>
          </tr>
        <?php else: ?>
          <?php $no = 1; foreach ($exportStudents as $row): ?>
            <?php
              $comp = 'Sendiri';
              if ($row['companion_type'] === 'father') $comp = 'Ayah';
              elseif ($row['companion_type'] === 'mother') $comp = 'Ibu';
              elseif ($row['companion_type'] === 'sibling') $comp = 'Saudara';
              elseif ($row['companion_type'] === 'parents') $comp = 'Orang Tua / Wali';

              $previewMsg = '';
              if (!empty($row['message'])) {
                  $msgText = $row['message'];
                  $previewMsg = (function_exists('mb_strimwidth')) ? mb_strimwidth($msgText, 0, 70, '...') : (strlen($msgText) > 70 ? substr($msgText, 0, 67) . '...' : $msgText);
              }
            ?>
            <tr>
              <td class="text-center font-bold"><?= $no ?></td>
              <td class="text-center font-mono font-bold"><?= htmlspecialchars($row['code']) ?></td>
              <td class="text-left font-bold" style="text-transform: uppercase;">
                <?= htmlspecialchars($row['name']) ?>
                <?php if (!empty($previewMsg)): ?>
                  <div style="font-size: 8.5px; font-weight: normal; font-style: italic; color: #555; margin-top: 2px;">
                    "<?= htmlspecialchars($previewMsg) ?>"
                  </div>
                <?php endif; ?>
              </td>
              <td class="text-center"><?= htmlspecialchars($row['classroom']) ?></td>
              <td class="text-center font-mono" style="font-size: 9.5px;"><?= htmlspecialchars($row['whatsapp'] ?: '-') ?></td>
              <td class="text-center">
                <?php if ($row['rsvp_status'] === 'Attending'): ?>
                  <span class="badge badge-green">Hadir</span>
                <?php elseif ($row['rsvp_status'] === 'Absent'): ?>
                  <span class="badge badge-red">Absen</span>
                <?php else: ?>
                  <span class="badge badge-yellow">Pending</span>
                <?php endif; ?>
              </td>
              <td class="text-center"><?= htmlspecialchars($comp) ?></td>
              <td class="text-center">
                <?php if ($row['checked_in'] == 1): ?>
                  <span class="badge badge-green">Hadir</span>
                  <div style="font-size: 9px; font-weight: 600; color: #065f46; margin-top: 1px;">
                    <?= !empty($row['checked_in_at']) ? date('H:i:s', strtotime($row['checked_in_at'])) : '' ?>
                  </div>
                <?php else: ?>
                  <span style="color: #888; font-style: italic; font-size: 9.5px;">Belum Check-In</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php $no++; endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>

    <!-- Lembar Pengesahan -->
    <div class="signature-section">
      <div class="sig-box">
        <div>Petugas Meja Registrasi,</div>
        <div class="sig-space"></div>
        <div class="sig-name">( ............................................ )</div>
        <div style="font-size: 9px; color: #666; margin-top: 2px;">Panitia Anugerah Yuva Abhipraya Nawasena</div>
      </div>

      <div class="sig-box">
        <div>Bogor, <?= date('d F Y') ?></div>
        <div><?= $isWaliKelas ? 'Wali Kelas ' . htmlspecialchars($currentClassroom) : 'Penanggung Jawab Acara,' ?></div>
        <div class="sig-space"></div>
        <div class="sig-name"><?= $isWaliKelas ? htmlspecialchars($currentName) : '( ............................................ )' ?></div>
        <div style="font-size: 9px; color: #666; margin-top: 2px;"><?= $isWaliKelas ? 'Wali Kelas' : 'Ketua Pelaksana' ?></div>
      </div>
    </div>

  </div>

  <script>
    if (new URLSearchParams(window.location.search).get('autoprint') === '1') {
      window.onload = function() {
        setTimeout(function() { window.print(); }, 400);
      };
    }
  </script>
</body>
</html>
        <?php
        exit;
    }
}
