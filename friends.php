<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once 'config.php';
header('Content-Type: application/json');
if (!isset($_SESSION['user_id'])) exit(json_encode(['error' => 'Unauthorized']));

$uid    = $_SESSION['user_id'];
$action = $_POST['action'] ?? $_GET['action'] ?? '';

// ── Search users ──────────────────────────────────────────
if ($action === 'search_users') {
    $q = '%' . trim($_GET['q'] ?? '') . '%';
    $s = $conn->prepare("SELECT id,username,avatar FROM users WHERE id!=? AND role='user' AND username LIKE ? LIMIT 15");
    $s->bind_param("is", $uid, $q);
    $s->execute();
    $users = $s->get_result()->fetch_all(MYSQLI_ASSOC);
    // attach friendship status
    foreach ($users as &$u) {
        $fs = $conn->prepare("SELECT status,sender_id FROM friendships WHERE (sender_id=? AND receiver_id=?) OR (sender_id=? AND receiver_id=?)");
        $fs->bind_param("iiii", $uid, $u['id'], $u['id'], $uid);
        $fs->execute();
        $row = $fs->get_result()->fetch_assoc();
        $u['friendship'] = $row ? $row['status'] : 'none';
        $u['i_sent']     = $row ? ($row['sender_id'] == $uid) : false;
    }
    echo json_encode(['users' => $users]);
}

// ── Send friend request ───────────────────────────────────
if ($action === 'send_request') {
    $to = intval($_POST['to_user_id']);
    $chk = $conn->prepare("SELECT id FROM friendships WHERE (sender_id=? AND receiver_id=?) OR (sender_id=? AND receiver_id=?)");
    $chk->bind_param("iiii", $uid, $to, $to, $uid);
    $chk->execute();
    if ($chk->get_result()->num_rows) exit(json_encode(['error' => 'Already exists']));
    $s = $conn->prepare("INSERT INTO friendships (sender_id,receiver_id) VALUES (?,?)");
    $s->bind_param("ii", $uid, $to);
    $s->execute();
    echo json_encode(['success' => true]);
}

// ── Respond to request ────────────────────────────────────
if ($action === 'respond_request') {
    $fid    = intval($_POST['friendship_id']);
    $status = $_POST['status'] === 'accepted' ? 'accepted' : 'rejected';
    $s = $conn->prepare("UPDATE friendships SET status=? WHERE id=? AND receiver_id=?");
    $s->bind_param("sii", $status, $fid, $uid);
    $s->execute();
    echo json_encode(['success' => true]);
}

// ── Pending requests ──────────────────────────────────────
if ($action === 'get_requests') {
    $s = $conn->prepare("SELECT f.id,f.sender_id,f.created_at,u.username,u.avatar FROM friendships f JOIN users u ON u.id=f.sender_id WHERE f.receiver_id=? AND f.status='pending'");
    $s->bind_param("i", $uid);
    $s->execute();
    echo json_encode(['requests' => $s->get_result()->fetch_all(MYSQLI_ASSOC)]);
}

// ── Friends list ──────────────────────────────────────────
if ($action === 'get_friends') {
    $s = $conn->prepare("SELECT u.id,u.username,u.avatar FROM friendships f JOIN users u ON u.id = IF(f.sender_id=?,f.receiver_id,f.sender_id) WHERE (f.sender_id=? OR f.receiver_id=?) AND f.status='accepted'");
    $s->bind_param("iii", $uid, $uid, $uid);
    $s->execute();
    echo json_encode(['friends' => $s->get_result()->fetch_all(MYSQLI_ASSOC)]);
}

// ── Send message to friend ────────────────────────────────
if ($action === 'send_dm') {
    $to      = intval($_POST['to_user_id']);
    $message = trim($_POST['message'] ?? '');
    $file_path = $file_type = null;

    // verify friendship
    $chk = $conn->prepare("SELECT id FROM friendships WHERE ((sender_id=? AND receiver_id=?) OR (sender_id=? AND receiver_id=?)) AND status='accepted'");
    $chk->bind_param("iiii", $uid, $to, $to, $uid);
    $chk->execute();
    if (!$chk->get_result()->num_rows) exit(json_encode(['error' => 'Not friends']));

    if (!empty($_FILES['file']['name']) && $_FILES['file']['error'] === 0) {
        if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);
        $ext     = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif','webp','pdf','txt','doc','docx','mp4','mp3','zip','csv'];
        if (!in_array($ext, $allowed)) exit(json_encode(['error' => 'File type not allowed']));
        if ($_FILES['file']['size'] > 10*1024*1024) exit(json_encode(['error' => 'File too large']));
        $fname = 'dm_' . uniqid() . '.' . $ext;
        if (move_uploaded_file($_FILES['file']['tmp_name'], UPLOAD_DIR . $fname)) {
            $file_path = UPLOAD_URL . $fname;
            $file_type = in_array($ext, ['jpg','jpeg','png','gif','webp']) ? 'image' : $ext;
        }
    }

    if (!$message && !$file_path) exit(json_encode(['error' => 'Empty message']));
    $s = $conn->prepare("INSERT INTO user_messages (sender_id,receiver_id,message,file_path,file_type) VALUES (?,?,?,?,?)");
    $s->bind_param("iisss", $uid, $to, $message, $file_path, $file_type);
    $s->execute();
    echo json_encode(['success' => true, 'id' => $conn->insert_id, 'file_path' => $file_path, 'file_type' => $file_type]);
}

// ── DM history ────────────────────────────────────────────
if ($action === 'get_dm') {
    $with  = intval($_GET['with']);
    $since = intval($_GET['since'] ?? 0);
    $s = $conn->prepare("SELECT * FROM user_messages WHERE ((sender_id=? AND receiver_id=?) OR (sender_id=? AND receiver_id=?)) AND id>? ORDER BY created_at ASC");
    $s->bind_param("iiiii", $uid, $with, $with, $uid, $since);
    $s->execute();
    $msgs = $s->get_result()->fetch_all(MYSQLI_ASSOC);
    // mark received as read
    $upd = $conn->prepare("UPDATE user_messages SET is_read=1 WHERE receiver_id=? AND sender_id=?");
    $upd->bind_param("ii", $uid, $with);
    $upd->execute();
    echo json_encode(['messages' => $msgs]);
}

// ── DM unread count ───────────────────────────────────────
if ($action === 'dm_unread') {
    $s = $conn->prepare("SELECT COUNT(*) c FROM user_messages WHERE receiver_id=? AND is_read=0");
    $s->bind_param("i", $uid);
    $s->execute();
    echo json_encode(['count' => $s->get_result()->fetch_assoc()['c']]);
}

// ── Upload photo ──────────────────────────────────────────
if ($action === 'upload_photo') {
    if (empty($_FILES['photo']['name']) || $_FILES['photo']['error'] !== 0)
        exit(json_encode(['error' => 'No file']));
    $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg','jpeg','png','gif','webp']))
        exit(json_encode(['error' => 'Images only']));
    if ($_FILES['photo']['size'] > 10*1024*1024)
        exit(json_encode(['error' => 'Max 10MB']));
    if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);
    $fname   = 'photo_' . $uid . '_' . uniqid() . '.' . $ext;
    $caption = trim($_POST['caption'] ?? '');
    if (move_uploaded_file($_FILES['photo']['tmp_name'], UPLOAD_DIR . $fname)) {
        $path = UPLOAD_URL . $fname;
        $s = $conn->prepare("INSERT INTO photos (user_id,file_path,caption) VALUES (?,?,?)");
        $s->bind_param("iss", $uid, $path, $caption);
        $s->execute();
        echo json_encode(['success' => true, 'id' => $conn->insert_id, 'file_path' => $path]);
    } else {
        echo json_encode(['error' => 'Upload failed']);
    }
}

// ── Get my photos ─────────────────────────────────────────
if ($action === 'get_my_photos') {
    $s = $conn->prepare("SELECT * FROM photos WHERE user_id=? ORDER BY created_at DESC");
    $s->bind_param("i", $uid);
    $s->execute();
    echo json_encode(['photos' => $s->get_result()->fetch_all(MYSQLI_ASSOC)]);
}

// ── Get friend's photos ───────────────────────────────────
if ($action === 'get_friend_photos') {
    $fid = intval($_GET['friend_id']);
    // verify friendship
    $chk = $conn->prepare("SELECT id FROM friendships WHERE ((sender_id=? AND receiver_id=?) OR (sender_id=? AND receiver_id=?)) AND status='accepted'");
    $chk->bind_param("iiii", $uid, $fid, $fid, $uid);
    $chk->execute();
    if (!$chk->get_result()->num_rows) exit(json_encode(['error' => 'Not friends']));
    $s = $conn->prepare("SELECT * FROM photos WHERE user_id=? ORDER BY created_at DESC");
    $s->bind_param("i", $fid);
    $s->execute();
    echo json_encode(['photos' => $s->get_result()->fetch_all(MYSQLI_ASSOC)]);
}

// ── Delete photo ──────────────────────────────────────────
if ($action === 'delete_photo') {
    $pid = intval($_POST['photo_id']);
    $s = $conn->prepare("SELECT file_path FROM photos WHERE id=? AND user_id=?");
    $s->bind_param("ii", $pid, $uid);
    $s->execute();
    $row = $s->get_result()->fetch_assoc();
    if (!$row) exit(json_encode(['error' => 'Not found']));
    @unlink(__DIR__ . '/' . $row['file_path']);
    $d = $conn->prepare("DELETE FROM photos WHERE id=?");
    $d->bind_param("i", $pid);
    $d->execute();
    echo json_encode(['success' => true]);
}
