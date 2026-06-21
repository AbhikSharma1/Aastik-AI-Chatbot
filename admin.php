<?php
// 1. FIX: Initialize the session handler before checking session variables
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config.php';
header('Content-Type: application/json');

// Session authorization check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    exit(json_encode(['error' => 'Unauthorized']));
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

// ── Stats ─────────────────────────────────────────────────────
if ($action === 'get_stats') {
    $total_users     = $conn->query("SELECT COUNT(*) c FROM users WHERE role='user'")->fetch_assoc()['c'];
    $total_chats     = $conn->query("SELECT COUNT(*) c FROM chats")->fetch_assoc()['c'];
    $pending         = $conn->query("SELECT COUNT(*) c FROM permission_requests WHERE status='pending'")->fetch_assoc()['c'];
    $total_rules     = $conn->query("SELECT COUNT(*) c FROM admin_rules WHERE is_active=1")->fetch_assoc()['c'];
    $blocked_users   = $conn->query("SELECT COUNT(*) c FROM users WHERE is_blocked=1")->fetch_assoc()['c'];
    echo json_encode(compact('total_users','total_chats','pending','total_rules','blocked_users'));
}

// ── Users ─────────────────────────────────────────────────────
if ($action === 'get_users') {
    $search = trim($_GET['search'] ?? '');
    
    // 2. FIX: Rewrote to use Prepared Statements, securing the search action
    if ($search !== '') {
        $sql = "SELECT id,username,email,nickname,chat_limit,chat_count,is_unlimited,is_blocked,permission_requested,avatar,personal_note,created_at 
                FROM users 
                WHERE role='user' AND (username LIKE ? OR email LIKE ? OR nickname LIKE ?)
                ORDER BY created_at DESC";
        $searchTerm = '%' . $search . '%';
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $searchTerm, $searchTerm, $searchTerm);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        $sql = "SELECT id,username,email,nickname,chat_limit,chat_count,is_unlimited,is_blocked,permission_requested,avatar,personal_note,created_at 
                FROM users 
                WHERE role='user' 
                ORDER BY created_at DESC";
        $result = $conn->query($sql);
    }
    
    echo json_encode(['users' => $result->fetch_all(MYSQLI_ASSOC)]);
}

if ($action === 'update_user') {
    $uid        = intval($_POST['user_id']);
    $nickname   = trim($_POST['nickname'] ?? '');
    $chat_limit = intval($_POST['chat_limit'] ?? 75);
    $unlimited  = intval($_POST['is_unlimited'] ?? 0);
    $blocked    = intval($_POST['is_blocked'] ?? 0);
    $note       = trim($_POST['personal_note'] ?? '');
    $s = $conn->prepare("UPDATE users SET nickname=?,chat_limit=?,is_unlimited=?,is_blocked=?,personal_note=? WHERE id=?");
    $s->bind_param("siiisi", $nickname, $chat_limit, $unlimited, $blocked, $note, $uid);
    $s->execute();
    echo json_encode(['success' => true]);
}

if ($action === 'reset_chat_count') {
    $uid = intval($_POST['user_id']);
    $s = $conn->prepare("UPDATE users SET chat_count=0 WHERE id=?");
    $s->bind_param("i", $uid);
    $s->execute();
    echo json_encode(['success' => true]);
}

if ($action === 'delete_user') {
    $uid = intval($_POST['user_id']);
    $s = $conn->prepare("DELETE FROM users WHERE id=? AND role='user'");
    $s->bind_param("i", $uid);
    $s->execute();
    echo json_encode(['success' => true]);
}

// ── Permission Requests ───────────────────────────────────────
if ($action === 'get_permission_requests') {
    $result = $conn->query("SELECT pr.*,u.username,u.email,u.chat_count,u.chat_limit,u.is_unlimited FROM permission_requests pr JOIN users u ON pr.user_id=u.id WHERE pr.status='pending' ORDER BY pr.created_at DESC");
    echo json_encode(['requests' => $result->fetch_all(MYSQLI_ASSOC)]);
}

if ($action === 'handle_permission') {
    $req_id      = intval($_POST['request_id']);
    $status      = in_array($_POST['status'], ['approved','rejected']) ? $_POST['status'] : 'rejected';
    $extra_chats = intval($_POST['extra_chats'] ?? 50);
    $unlimited   = intval($_POST['is_unlimited'] ?? 0);

    $req = $conn->query("SELECT * FROM permission_requests WHERE id=$req_id")->fetch_assoc();
    if (!$req) exit(json_encode(['error' => 'Request not found']));

    $s = $conn->prepare("UPDATE permission_requests SET status=? WHERE id=?");
    $s->bind_param("si", $status, $req_id);
    $s->execute();

    if ($status === 'approved') {
        if ($unlimited) {
            $s2 = $conn->prepare("UPDATE users SET is_unlimited=1,permission_requested=0 WHERE id=?");
            $s2->bind_param("i", $req['user_id']);
            $s2->execute();
        } else {
            $s2 = $conn->prepare("UPDATE users SET chat_limit=chat_limit+?,permission_requested=0 WHERE id=?");
            $s2->bind_param("ii", $extra_chats, $req['user_id']);
            $s2->execute();
        }
    } else {
        $s2 = $conn->prepare("UPDATE users SET permission_requested=0 WHERE id=?");
        $s2->bind_param("i", $req['user_id']);
        $s2->execute();
    }
    echo json_encode(['success' => true]);
}

// ── Rules ─────────────────────────────────────────────────────
if ($action === 'get_rules') {
    $result = $conn->query("SELECT * FROM admin_rules ORDER BY created_at DESC");
    echo json_encode(['rules' => $result->fetch_all(MYSQLI_ASSOC)]);
}

if ($action === 'add_rule') {
    $type     = in_array($_POST['rule_type'], ['abuse','custom']) ? $_POST['rule_type'] : 'custom';
    $trigger  = trim($_POST['trigger_text'] ?? '');
    $response = trim($_POST['response_text'] ?? '');
    if (!$trigger || !$response) exit(json_encode(['error' => 'All fields required']));
    $s = $conn->prepare("INSERT INTO admin_rules (rule_type,trigger_text,response_text) VALUES (?,?,?)");
    $s->bind_param("sss", $type, $trigger, $response);
    $s->execute();
    echo json_encode(['success' => true, 'id' => $conn->insert_id]);
}

if ($action === 'update_rule') {
    $id       = intval($_POST['rule_id']);
    $trigger  = trim($_POST['trigger_text'] ?? '');
    $response = trim($_POST['response_text'] ?? '');
    $active   = intval($_POST['is_active'] ?? 1);
    $s = $conn->prepare("UPDATE admin_rules SET trigger_text=?,response_text=?,is_active=? WHERE id=?");
    $s->bind_param("ssii", $trigger, $response, $active, $id);
    $s->execute();
    echo json_encode(['success' => true]);
}

if ($action === 'delete_rule') {
    $id = intval($_POST['rule_id']);
    $s = $conn->prepare("DELETE FROM admin_rules WHERE id=?");
    $s->bind_param("i", $id);
    $s->execute();
    echo json_encode(['success' => true]);
}

// ── View User Chats ───────────────────────────────────────────
if ($action === 'get_user_chats') {
    $uid = intval($_GET['user_id']);
    $s = $conn->prepare("SELECT role,message,file_path,file_type,created_at FROM chats WHERE user_id=? ORDER BY created_at ASC");
    $s->bind_param("i", $uid);
    $s->execute();
    echo json_encode(['chats' => $s->get_result()->fetch_all(MYSQLI_ASSOC)]);
}

if ($action === 'clear_user_chats') {
    $uid = intval($_POST['user_id']);
    $s = $conn->prepare("DELETE FROM chats WHERE user_id=?");
    $s->bind_param("i", $uid);
    $s->execute();
    $s2 = $conn->prepare("UPDATE users SET chat_count=0 WHERE id=?");
    $s2->bind_param("i", $uid);
    $s2->execute();
    echo json_encode(['success' => true]);
}

// ── Send Admin Message to User ────────────────────────────────
if ($action === 'send_admin_message') {
    $uid       = intval($_POST['user_id']);
    $message   = trim($_POST['message'] ?? '');
    $file_path = $file_type = null;

    if (!empty($_FILES['file']['name']) && $_FILES['file']['error'] === 0) {
        $upload_dir = __DIR__ . '/uploads/';
        $upload_url = 'uploads/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
        $ext     = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif','webp','pdf','txt','doc','docx','mp4','mp3','zip','csv'];
        if (!in_array($ext, $allowed)) exit(json_encode(['error' => 'File type not allowed']));
        if ($_FILES['file']['size'] > 10 * 1024 * 1024) exit(json_encode(['error' => 'File too large']));
        $fname = 'adm_' . uniqid() . '.' . $ext;
        if (move_uploaded_file($_FILES['file']['tmp_name'], $upload_dir . $fname)) {
            $file_path = $upload_url . $fname;
            $file_type = in_array($ext, ['jpg','jpeg','png','gif','webp']) ? 'image' : $ext;
        }
    }

    if (!$uid || (!$message && !$file_path)) exit(json_encode(['error' => 'Missing fields']));

    $chk = $conn->prepare("SELECT id FROM users WHERE id=? AND role='user'");
    $chk->bind_param("i", $uid);
    $chk->execute();
    if ($chk->get_result()->num_rows === 0) exit(json_encode(['error' => 'User not found']));

    $sender = 'admin';
    $s = $conn->prepare("INSERT INTO admin_messages (user_id,sender,message,file_path,file_type) VALUES (?,?,?,?,?)");
    $s->bind_param("issss", $uid, $sender, $message, $file_path, $file_type);
    $s->execute();
    echo json_encode(['success' => true, 'id' => $conn->insert_id, 'file_path' => $file_path, 'file_type' => $file_type]);
}

// ── Admin Chat: Get all conversations ──────────────────────────
if ($action === 'get_conversations') {
    $result = $conn->query("
        SELECT u.id, u.username, u.avatar,
               COUNT(CASE WHEN am.sender='user' AND am.is_read=0 THEN 1 END) AS unread,
               MAX(am.created_at) AS last_message_at,
               (SELECT message FROM admin_messages WHERE user_id=u.id ORDER BY created_at DESC LIMIT 1) AS last_message
        FROM users u
        LEFT JOIN admin_messages am ON am.user_id = u.id
        WHERE u.role='user'
        GROUP BY u.id
        ORDER BY last_message_at DESC, u.created_at DESC
    ");
    echo json_encode(['conversations' => $result->fetch_all(MYSQLI_ASSOC)]);
}

// ── Admin Chat: Get messages for a user ────────────────────────
if ($action === 'get_admin_chat') {
    $uid   = intval($_GET['user_id']);
    $since = intval($_GET['since'] ?? 0);
    $s = $conn->prepare("SELECT * FROM admin_messages WHERE user_id=? AND id>? ORDER BY created_at ASC");
    $s->bind_param("ii", $uid, $since);
    $s->execute();
    $msgs = $s->get_result()->fetch_all(MYSQLI_ASSOC);

    // Mark user messages as read
    $upd = $conn->prepare("UPDATE admin_messages SET is_read=1 WHERE user_id=? AND sender='user'");
    $upd->bind_param("i", $uid);
    $upd->execute();

    echo json_encode(['messages' => $msgs]);
}

// ── Admin Chat: Poll for new user messages ──────────────────────
if ($action === 'poll_admin_chat') {
    $uid   = intval($_GET['user_id']);
    $since = intval($_GET['since'] ?? 0);
    $s = $conn->prepare("SELECT * FROM admin_messages WHERE user_id=? AND sender='user' AND id>? ORDER BY created_at ASC");
    $s->bind_param("ii", $uid, $since);
    $s->execute();
    $msgs = $s->get_result()->fetch_all(MYSQLI_ASSOC);

    if (count($msgs)) {
        $upd = $conn->prepare("UPDATE admin_messages SET is_read=1 WHERE user_id=? AND sender='user'");
        $upd->bind_param("i", $uid);
        $upd->execute();
    }
    echo json_encode(['messages' => $msgs]);
}

// ── Admin Chat: Total unread from all users ─────────────────────
if ($action === 'get_unread_count') {
    $r = $conn->query("SELECT COUNT(*) c FROM admin_messages WHERE sender='user' AND is_read=0");
    echo json_encode(['count' => $r->fetch_assoc()['c']]);
}