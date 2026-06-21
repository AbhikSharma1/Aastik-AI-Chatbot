<?php
// 1. FIX: Initialize the session handler before checking session authentication variables
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) exit(json_encode(['error' => 'Unauthorized']));

$user_id = $_SESSION['user_id'];
$action  = $_POST['action'] ?? $_GET['action'] ?? '';

function getUser($conn, $id) {
    $s = $conn->prepare("SELECT * FROM users WHERE id=?");
    $s->bind_param("i", $id);
    $s->execute();
    return $s->get_result()->fetch_assoc();
}

function checkAdminRules($conn, $message) {
    $msgLower = strtolower(trim($message));
    $rules = $conn->query("SELECT * FROM admin_rules WHERE is_active=1 ORDER BY rule_type ASC");
    while ($rule = $rules->fetch_assoc()) {
        $triggers = array_map('trim', explode(',', strtolower($rule['trigger_text'])));
        foreach ($triggers as $t) {
            if ($t === '') continue;
            if (stripos($msgLower, $t) !== false) {
                return $rule['response_text'];
            }
        }
    }
    return null;
}

function callGemini($message, $history, $systemContext, $imagePath = null, $attempt = 1) {
    $contents = [];
    foreach ($history as $h) {
        if (empty($h['message'])) continue;
        $contents[] = [
            'role'  => $h['role'] === 'assistant' ? 'model' : 'user',
            'parts' => [['text' => $h['message']]]
        ];
    }
    $finalMsg = $systemContext ? "[Context: $systemContext]\n\n$message" : $message;
    $parts = [];
    if ($imagePath) {
        $absPath = __DIR__ . '/' . $imagePath;
        if (file_exists($absPath)) {
            $mime    = mime_content_type($absPath);
            $b64     = base64_encode(file_get_contents($absPath));
            $parts[] = ['inline_data' => ['mime_type' => $mime, 'data' => $b64]];
        }
    }
    $parts[] = ['text' => $finalMsg ?: 'Describe or analyze this image.'];
    $contents[] = ['role' => 'user', 'parts' => $parts];

    $payload = json_encode([
        'contents'          => $contents,
        'systemInstruction' => ['parts' => [['text' => 'You are Aastik AI, a smart, friendly and helpful assistant created by Abhik. Be concise, warm and helpful. When writing code always wrap it in triple backtick code blocks with the language name.']]],
        'generationConfig'  => ['temperature' => 0.85, 'maxOutputTokens' => 4096]
    ]);

    $ch = curl_init(GEMINI_API_URL);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_POSTFIELDS => $payload, CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'x-goog-api-key: ' . GEMINI_API_KEY], CURLOPT_TIMEOUT => 90, CURLOPT_SSL_VERIFYPEER => false]);
    $res = curl_exec($ch); $err = curl_error($ch); curl_close($ch);
    if ($err) return "Connection error: $err";
    $data = json_decode($res, true);
    if (isset($data['error'])) {
        $code = $data['error']['code'] ?? 0;
        $msg  = $data['error']['message'] ?? '';
        if ($code === 429 || $code === 503 || stripos($msg, 'quota') !== false || stripos($msg, 'rate') !== false || stripos($msg, 'billing') !== false || stripos($msg, 'limit') !== false) {
            if ($attempt < 3) {
                sleep(15);
                return callGemini($message, $history, $systemContext, $imagePath, $attempt + 1);
            }
            return '🔴 Aastik Server is Down. Please try again later.';
        }
        return '⚠️ ' . $msg;
    }
    return $data['candidates'][0]['content']['parts'][0]['text'] ?? 'Sorry, could not process that.';
}

function generateImage($prompt, $imagePath = null) {
    $parts = [];
    // if editing an existing image, include it
    if ($imagePath) {
        $absPath = __DIR__ . '/' . $imagePath;
        if (file_exists($absPath)) {
            $mime    = mime_content_type($absPath);
            $b64     = base64_encode(file_get_contents($absPath));
            $parts[] = ['inline_data' => ['mime_type' => $mime, 'data' => $b64]];
        }
    }
    $parts[] = ['text' => $prompt];

    $payload = json_encode([
        'contents'         => [['role' => 'user', 'parts' => $parts]],
        'generationConfig' => ['responseModalities' => ['TEXT', 'IMAGE']]
    ]);

    $ch = curl_init(GEMINI_IMG_GEN_URL);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_POSTFIELDS => $payload, CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'x-goog-api-key: ' . GEMINI_API_KEY], CURLOPT_TIMEOUT => 90, CURLOPT_SSL_VERIFYPEER => false]);
    $res = curl_exec($ch); $err = curl_error($ch); curl_close($ch);
    if ($err) return ['error' => "Connection error: $err"];
    $data = json_decode($res, true);
    if (isset($data['error'])) {
        $code = $data['error']['code'] ?? 0;
        $msg  = $data['error']['message'] ?? '';
        if ($code === 429 || $code === 503 || stripos($msg, 'quota') !== false || stripos($msg, 'rate') !== false || stripos($msg, 'billing') !== false || stripos($msg, 'limit') !== false) {
            return ['error' => '🔴 Aastik Server is Down. Please try again later.'];
        }
        return ['error' => $msg];
    }

    // extract image part from response
    $parts_out = $data['candidates'][0]['content']['parts'] ?? [];
    $textReply = '';
    $savedPath = null;
    foreach ($parts_out as $p) {
        if (isset($p['inlineData'])) {
            $fname = 'gen_' . uniqid() . '.png';
            file_put_contents(UPLOAD_DIR . $fname, base64_decode($p['inlineData']['data']));
            $savedPath = UPLOAD_URL . $fname;
        }
        if (isset($p['text'])) $textReply = $p['text'];
    }
    if (!$savedPath) return ['error' => 'No image returned from API'];
    return ['file_path' => $savedPath, 'text' => $textReply];
}

// ── Send Message ──────────────────────────────────────────────
if ($action === 'send') {
    $user    = getUser($conn, $user_id);
    $message = trim($_POST['message'] ?? '');
    $file_path = $file_type = null;

    // File upload
    if (!empty($_FILES['file']['name']) && $_FILES['file']['error'] === 0) {
        if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);
        $ext     = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif','webp','pdf','txt','doc','docx','mp4','mp3','zip','csv'];
        if (!in_array($ext, $allowed)) exit(json_encode(['error' => 'File type not allowed']));
        if ($_FILES['file']['size'] > 10 * 1024 * 1024) exit(json_encode(['error' => 'File too large (max 10MB)']));

        $fname = uniqid('f_') . '_' . time() . '.' . $ext;
        if (move_uploaded_file($_FILES['file']['tmp_name'], UPLOAD_DIR . $fname)) {
            $file_path = UPLOAD_URL . $fname;
            $file_type = in_array($ext, ['jpg','jpeg','png','gif','webp']) ? 'image' : $ext;
        }
    }

    if (!$message && !$file_path) exit(json_encode(['error' => 'Empty message']));

    // Chat limit check
    if (!$user['is_unlimited'] && $user['chat_count'] >= $user['chat_limit']) {
        exit(json_encode(['limit_reached' => true, 'message' => 'You have reached your chat limit! Please request permission from admin.']));
    }

    // Check admin rules BEFORE anything is altered in DB
    $adminReply = checkAdminRules($conn, $message);

    // 2. FIX: We gather chat history BEFORE inserting the new message into the DB
    $ctxParts = [];
    if ($user['nickname']) $ctxParts[] = "The user's nickname is '{$user['nickname']}'. Address them by this nickname when greeting.";
    if ($user['personal_note']) $ctxParts[] = "Special context about this user from admin: {$user['personal_note']}";
    $ctx = implode(' ', $ctxParts);

    $h = $conn->prepare("SELECT role,message FROM chats WHERE user_id=? ORDER BY created_at DESC LIMIT 10");
    $h->bind_param("i", $user_id);
    $h->execute();
    $history = array_reverse($h->get_result()->fetch_all(MYSQLI_ASSOC));

    // Save user message
    $role_user = 'user';
    $s = $conn->prepare("INSERT INTO chats (user_id,role,message,file_path,file_type) VALUES (?,?,?,?,?)");
    $s->bind_param("issss", $user_id, $role_user, $message, $file_path, $file_type);
    $s->execute();

    if ($adminReply) {
        $reply = $adminReply;
        $gen_image = null;
    } else {
        // detect image generation or editing request
        $isImageReq = preg_match('/\b(generate|create|draw|make|paint|design|produce|edit|modify|change|update|transform|convert)\b.{0,80}\b(image|photo|picture|art|illustration|painting|poster|logo|drawing)/i', $message)
                   || preg_match('/\b(image|photo|picture|draw|sketch|illustration)\b.{0,40}\b(of|showing|with|depicting)/i', $message);

        if ($isImageReq) {
            // pass uploaded image if user wants editing
            $editImg = ($file_type === 'image') ? $file_path : null;
            $result  = generateImage($message ?: 'Generate an image', $editImg);
            if (isset($result['error'])) {
                $reply     = '⚠️ Image generation failed: ' . $result['error'];
                $gen_image = null;
            } else {
                $reply     = $result['text'] ?: 'Here is your generated image!';
                $gen_image = $result['file_path'];
            }
        } else {
            $msgToSend = $message ?: 'Analyze this image.';
            $reply     = callGemini($msgToSend, $history, $ctx, $file_type === 'image' ? $file_path : null);
            $gen_image = null;
        }
    }

    // Save AI reply
    $role_ai = 'assistant';
    $s2 = $conn->prepare("INSERT INTO chats (user_id,role,message,file_path,file_type) VALUES (?,?,?,?,?)");
    $img_type = $gen_image ? 'image' : null;
    $s2->bind_param("issss", $user_id, $role_ai, $reply, $gen_image, $img_type);
    $s2->execute();

    // Increment count
    $s3 = $conn->prepare("UPDATE users SET chat_count=chat_count+1 WHERE id=?");
    $s3->bind_param("i", $user_id);
    $s3->execute();
    $newCount = $user['chat_count'] + 1;

    echo json_encode([
        'reply'        => $reply,
        'file_path'    => $file_path,
        'file_type'    => $file_type,
        'gen_image'    => $gen_image,
        'chat_count'   => $newCount,
        'chat_limit'   => $user['is_unlimited'] ? null : $user['chat_limit'],
        'is_unlimited' => (bool)$user['is_unlimited']
    ]);
}

// ── Chat History ──────────────────────────────────────────────
if ($action === 'history') {
    $s = $conn->prepare("SELECT role,message,file_path,file_type,created_at FROM chats WHERE user_id=? ORDER BY created_at ASC");
    $s->bind_param("i", $user_id);
    $s->execute();
    echo json_encode(['chats' => $s->get_result()->fetch_all(MYSQLI_ASSOC)]);
}

// ── Clear Chat ────────────────────────────────────────────────
if ($action === 'clear') {
    $s = $conn->prepare("DELETE FROM chats WHERE user_id=?");
    $s->bind_param("i", $user_id);
    $s->execute();
    $s2 = $conn->prepare("UPDATE users SET chat_count=0 WHERE id=?");
    $s2->bind_param("i", $user_id);
    $s2->execute();
    echo json_encode(['success' => true]);
}

// ── Request Permission ────────────────────────────────────────
if ($action === 'request_permission') {
    $msg = trim($_POST['message'] ?? '');
    $chk = $conn->prepare("SELECT id FROM permission_requests WHERE user_id=? AND status='pending'");
    $chk->bind_param("i", $user_id);
    $chk->execute();
    if ($chk->get_result()->num_rows > 0)
        exit(json_encode(['success' => false, 'message' => 'You already have a pending request!']));

    $s = $conn->prepare("INSERT INTO permission_requests (user_id,message) VALUES (?,?)");
    $s->bind_param("is", $user_id, $msg);
    $s->execute();
    $conn->query("UPDATE users SET permission_requested=1 WHERE id=$user_id");
    echo json_encode(['success' => true, 'message' => 'Permission request sent to admin!']);
}

// ── User Info ─────────────────────────────────────────────────
if ($action === 'get_user_info') {
    $u = getUser($conn, $user_id);
    echo json_encode([
        'username'      => $u['username'],
        'email'         => $u['email'],
        'nickname'      => $u['nickname'],
        'personal_note' => $u['personal_note'],
        'chat_count'    => $u['chat_count'],
        'chat_limit'    => $u['chat_limit'],
        'is_unlimited'  => (bool)$u['is_unlimited'],
        'avatar'        => $u['avatar'],
        'role'          => $u['role'],
        'permission_requested' => (bool)$u['permission_requested']
    ]);
}

// ── Upload Avatar ─────────────────────────────────────────────
if ($action === 'upload_avatar') {
    if (!empty($_FILES['avatar']['name']) && $_FILES['avatar']['error'] === 0) {
        if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);
        $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg','jpeg','png','gif','webp']))
            exit(json_encode(['error' => 'Invalid image type']));
        $fname = 'avatar_' . $user_id . '_' . time() . '.' . $ext;
        if (move_uploaded_file($_FILES['avatar']['tmp_name'], UPLOAD_DIR . $fname)) {
            $path = UPLOAD_URL . $fname;
            $s = $conn->prepare("UPDATE users SET avatar=? WHERE id=?");
            $s->bind_param("si", $path, $user_id);
            $s->execute();
            echo json_encode(['success' => true, 'avatar' => $path]);
        } else {
            echo json_encode(['error' => 'Upload failed']);
        }
    } else {
        echo json_encode(['error' => 'No file received']);
    }
}

// ── Admin Chat: Send message to admin ────────────────────────
if ($action === 'admin_chat_send') {
    $message   = trim($_POST['message'] ?? '');
    $file_path = $file_type = null;

    if (!empty($_FILES['file']['name']) && $_FILES['file']['error'] === 0) {
        if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);
        $ext     = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif','webp','pdf','txt','doc','docx','mp4','mp3','zip','csv'];
        if (!in_array($ext, $allowed)) exit(json_encode(['error' => 'File type not allowed']));
        if ($_FILES['file']['size'] > 10 * 1024 * 1024) exit(json_encode(['error' => 'File too large']));
        $fname = 'adm_' . uniqid() . '.' . $ext;
        if (move_uploaded_file($_FILES['file']['tmp_name'], UPLOAD_DIR . $fname)) {
            $file_path = UPLOAD_URL . $fname;
            $file_type = in_array($ext, ['jpg','jpeg','png','gif','webp']) ? 'image' : $ext;
        }
    }

    if (!$message && !$file_path) exit(json_encode(['error' => 'Empty message']));

    $sender = 'user';
    $s = $conn->prepare("INSERT INTO admin_messages (user_id,sender,message,file_path,file_type) VALUES (?,?,?,?,?)");
    $s->bind_param("issss", $user_id, $sender, $message, $file_path, $file_type);
    $s->execute();
    echo json_encode(['success' => true, 'id' => $conn->insert_id, 'file_path' => $file_path, 'file_type' => $file_type]);
}

// ── Admin Chat: Fetch messages ────────────────────────────────
if ($action === 'admin_chat_history') {
    $since = intval($_GET['since'] ?? 0);
    $s = $conn->prepare("SELECT * FROM admin_messages WHERE user_id=? AND id>? ORDER BY created_at ASC");
    $s->bind_param("ii", $user_id, $since);
    $s->execute();
    $msgs = $s->get_result()->fetch_all(MYSQLI_ASSOC);
    $upd = $conn->prepare("UPDATE admin_messages SET is_read=1 WHERE user_id=? AND sender='admin'");
    $upd->bind_param("i", $user_id);
    $upd->execute();
    echo json_encode(['messages' => $msgs]);
}

// ── Admin Chat: Poll for new messages ─────────────────────────
if ($action === 'admin_chat_poll') {
    $since = intval($_GET['since'] ?? 0);
    $s = $conn->prepare("SELECT * FROM admin_messages WHERE user_id=? AND sender='admin' AND id>? ORDER BY created_at ASC");
    $s->bind_param("ii", $user_id, $since);
    $s->execute();
    $msgs = $s->get_result()->fetch_all(MYSQLI_ASSOC);

    if (count($msgs)) {
        $upd = $conn->prepare("UPDATE admin_messages SET is_read=1 WHERE user_id=? AND sender='admin'");
        $upd->bind_param("i", $user_id);
        $upd->execute();
    }
    echo json_encode(['messages' => $msgs]);
}

// ── Admin Chat: Unread count ──────────────────────────────────
if ($action === 'admin_chat_unread') {
    $s = $conn->prepare("SELECT COUNT(*) c FROM admin_messages WHERE user_id=? AND sender='admin' AND is_read=0");
    $s->bind_param("i", $user_id);
    $s->execute();
    echo json_encode(['count' => $s->get_result()->fetch_assoc()['c']]);
}