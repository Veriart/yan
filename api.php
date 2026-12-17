<?php
// api.php
// API backend for RSVP submissions and check-in confirmation

header('Content-Type: application/json');
require_once 'config.php';

$action = $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

// Read JSON input or form POST
$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

switch ($action) {
    case 'submit_rsvp':
        $code = trim($input['code'] ?? '');
        $rsvp_status = trim($input['rsvp_status'] ?? 'Attending');
        $companion_type = trim($input['companion_type'] ?? 'none');
        $whatsapp = trim($input['whatsapp'] ?? '');
        $message = trim($input['message'] ?? $input['kesan_pesan'] ?? '');

        // Validate values
        if (!in_array($rsvp_status, ['Attending', 'Absent'])) {
            $rsvp_status = 'Attending';
        }
        if (!in_array($companion_type, ['none', 'father', 'mother', 'sibling', 'parents'])) {
            $companion_type = 'none';
        }

        if (empty($code)) {
            echo json_encode(['success' => false, 'message' => 'Invitation code is required to RSVP.']);
            exit;
        }

        // Pre-seeded student update
        $stmt = $pdo->prepare("SELECT * FROM students WHERE code = ?");
        $stmt->execute([$code]);
        $student = $stmt->fetch();

        if (!$student) {
            echo json_encode(['success' => false, 'message' => 'Invitation code not found.']);
            exit;
        }

        $update = $pdo->prepare("UPDATE students SET rsvp_status = ?, companion_type = ?, whatsapp = ?, message = ? WHERE code = ?");
        $update->execute([$rsvp_status, $companion_type, $whatsapp, $message, $code]);

        echo json_encode([
            'success' => true,
            'message' => 'RSVP updated successfully.',
            'student' => [
                'code' => $code,
                'name' => $student['name'],
                'classroom' => $student['classroom'],
                'rsvp_status' => $rsvp_status,
                'companion_type' => $companion_type,
                'message' => $message,
                'created_at' => date('Y-m-d H:i:s')
            ]
        ]);
        break;

    case 'get_wishes':
        $stmt = $pdo->query("SELECT name, classroom, message, created_at FROM students WHERE message IS NOT NULL AND TRIM(message) != '' AND message_visible = 1 ORDER BY id DESC LIMIT 50");
        $wishes = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
        echo json_encode(['success' => true, 'wishes' => $wishes]);
        break;

    case 'checkin':
        $code = trim($input['code'] ?? '');

        if (empty($code)) {
            echo json_encode(['success' => false, 'message' => 'Invitation code is required.']);
            exit;
        }

        $stmt = $pdo->prepare("SELECT * FROM students WHERE code = ?");
        $stmt->execute([$code]);
        $student = $stmt->fetch();

        if (!$student) {
            echo json_encode(['success' => false, 'message' => 'Student or guest not found.']);
            exit;
        }

        $already_checked_in = ($student['checked_in'] == 1);
        if ($already_checked_in) {
            $now = $student['checked_in_at'];
        } else {
            $now = date('Y-m-d H:i:s');
            $update = $pdo->prepare("UPDATE students SET checked_in = 1, checked_in_at = ? WHERE code = ?");
            $update->execute([$now, $code]);
        }

        echo json_encode([
            'success' => true,
            'message' => 'Check-in successful!',
            'student' => [
                'name' => $student['name'],
                'classroom' => $student['classroom'],
                'companion_type' => $student['companion_type'],
                'checked_in_at' => $now,
                'already_checked_in' => $already_checked_in
            ]
        ]);
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action.']);
        break;
}
?>
