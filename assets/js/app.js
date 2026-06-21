const AUTH_API = 'auth.php';
const CHAT_API = 'chat.php';

let selectedFile = null;

document.addEventListener('DOMContentLoaded', () => {
    checkUserSession();
    initTheme();
});

// ── THEME ──────────────────────────────────────────────────
function initTheme() {
    const toggle = document.getElementById('themeToggle');
    const saved  = localStorage.getItem('theme') || 'dark';
    applyTheme(saved);
    if (toggle) {
        toggle.checked = saved === 'light';
        toggle.addEventListener('change', () => {
            const t = toggle.checked ? 'light' : 'dark';
            applyTheme(t);
            localStorage.setItem('theme', t);
        });
    }
}

function applyTheme(theme) {
    document.documentElement.setAttribute('data-theme', theme);
    const icon = document.getElementById('themeIcon');
    const text = document.getElementById('themeText');
    if (icon) icon.className = theme === 'light' ? 'fa-solid fa-sun' : 'fa-solid fa-moon';
    if (text) text.innerText  = theme === 'light' ? 'Light Mode' : 'Dark Mode';
    const toggle = document.getElementById('themeToggle');
    if (toggle) toggle.checked = theme === 'light';
}

function toggleThemeBtn() {
    const cur = document.documentElement.getAttribute('data-theme') || 'dark';
    const next = cur === 'dark' ? 'light' : 'dark';
    applyTheme(next);
    localStorage.setItem('theme', next);
}

// ── SESSION ────────────────────────────────────────────────
function checkUserSession() {
    fetch(`${AUTH_API}?action=check`)
        .then(r => r.json())
        .then(data => {
            if (data.logged_in) {
                showScreen('chatScreen');
                loadChatHistory();
                loadUserInfo();
            } else {
                showScreen('authScreen');
            }
        })
        .catch(() => showScreen('authScreen'));
}

// ── AUTH ───────────────────────────────────────────────────
function handleAuthSubmit(type) {
    const msgDiv = document.getElementById(`${type}Msg`);
    msgDiv.innerText = 'Processing...';
    msgDiv.style.color = 'var(--purple)';

    const fd = new FormData();
    fd.append('action', type);
    if (type === 'signup') {
        fd.append('username', document.getElementById('signupUsername').value);
        fd.append('email',    document.getElementById('signupEmail').value);
        fd.append('password', document.getElementById('signupPassword').value);
    } else {
        fd.append('email',    document.getElementById('loginEmail').value);
        fd.append('password', document.getElementById('loginPassword').value);
    }

    fetch(AUTH_API, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                msgDiv.style.color = '#10b981';
                msgDiv.innerText = data.message || 'Success!';
                if (type === 'login') {
                    setTimeout(() => {
                        showScreen('chatScreen');
                        loadChatHistory();
                        loadUserInfo();
                    }, 800);
                } else {
                    document.getElementById('signupForm').reset();
                    setTimeout(() => switchTab('login'), 1500);
                }
            } else {
                msgDiv.style.color = '#ef4444';
                msgDiv.innerText = data.message || 'Something went wrong.';
            }
        })
        .catch(err => {
            msgDiv.style.color = '#ef4444';
            msgDiv.innerText = 'Server connection lost.';
            console.error(err);
        });
}

function logout() {
    fetch(AUTH_API, { method: 'POST', body: new URLSearchParams({ action: 'logout' }) })
        .then(() => { showScreen('authScreen'); window.location.reload(); });
}

// ── CHAT ───────────────────────────────────────────────────
function sendMessage() {
    const input = document.getElementById('messageInput');
    const msg   = input.value.trim();
    if (!msg && !selectedFile) return;

    appendMessage('user', msg, selectedFile);
    input.value = '';
    autoResize(input);

    const fd = new FormData();
    fd.append('action', 'send');
    fd.append('message', msg);
    if (selectedFile) fd.append('file', selectedFile);
    removeFile();

    const typingId = showTyping();

    fetch(CHAT_API, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            removeTyping(typingId);
            if (data.error) {
                appendMessage('assistant', '⚠️ ' + data.error);
            } else if (data.limit_reached) {
                document.getElementById('limitBanner').classList.remove('hidden');
                appendMessage('assistant', data.message);
            } else {
                appendMessage('assistant', data.reply, null, data.gen_image || null, data.gen_image ? 'image' : null);
                updateUsageTracker(data.chat_count, data.chat_limit, data.is_unlimited);
                // re-run Prism on new code blocks
                if (window.Prism) Prism.highlightAll();
            }
        })
        .catch(err => {
            removeTyping(typingId);
            appendMessage('assistant', '⚠️ Failed to reach server.');
            console.error(err);
        });
}

function loadChatHistory() {
    fetch(`${CHAT_API}?action=history`)
        .then(r => r.json())
        .then(data => {
            const list = document.getElementById('messagesList');
            list.innerHTML = '';
            if (data.chats && data.chats.length > 0) {
                document.getElementById('welcomeScreen').style.display = 'none';
                data.chats.forEach(c => appendMessage(c.role, c.message, null, c.file_path, c.file_type));
            } else {
                document.getElementById('welcomeScreen').style.display = 'flex';
            }
        })
        .catch(console.error);
}

function loadUserInfo() {
    fetch(`${CHAT_API}?action=get_user_info`)
        .then(r => r.json())
        .then(data => {
            document.getElementById('sidebarUsername').innerText = data.username || 'User';
            const nick = document.getElementById('sidebarNickname');
            if (data.nickname && nick) {
                nick.innerText = data.nickname;
                nick.classList.remove('hidden');
            }
            const avatar = document.getElementById('sidebarAvatar');
            if (data.avatar && avatar) avatar.src = data.avatar;
            const adminBtn = document.getElementById('adminPanelBtn');
            if (data.role === 'admin' && adminBtn) adminBtn.style.display = 'block';
            updateUsageTracker(data.chat_count, data.chat_limit, data.is_unlimited);
        })
        .catch(console.error);
}

function clearChat() {
    if (!confirm('Clear all chat history?')) return;
    fetch(CHAT_API, { method: 'POST', body: new URLSearchParams({ action: 'clear' }) })
        .then(() => {
            document.getElementById('messagesList').innerHTML = '';
            document.getElementById('welcomeScreen').style.display = 'flex';
            loadUserInfo();
        });
}

function newChat(btn) {
    document.querySelectorAll('.nav-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    document.getElementById('messagesList').innerHTML = '';
    document.getElementById('welcomeScreen').style.display = 'flex';
    toggleSidebar();
}

// ── MESSAGE RENDERING ──────────────────────────────────────
function appendMessage(role, text, fileObj, filePath, fileType) {
    document.getElementById('welcomeScreen').style.display = 'none';
    const list = document.getElementById('messagesList');

    const wrap = document.createElement('div');
    wrap.className = `message ${role}`;

    const avatarDiv = document.createElement('div');
    avatarDiv.className = 'msg-avatar';
    if (role === 'user') {
        const img = document.getElementById('sidebarAvatar');
        if (img && img.src && !img.src.includes('default-avatar')) {
            avatarDiv.innerHTML = `<img src="${img.src}">`;
        } else {
            avatarDiv.innerHTML = '<i class="fa-solid fa-user"></i>';
        }
    } else {
        avatarDiv.innerHTML = getIronManSVG(20);
    }

    const contentDiv = document.createElement('div');
    contentDiv.className = 'msg-content';

    const bubble = document.createElement('div');
    bubble.className = 'msg-bubble';

    if (filePath) {
        if (fileType === 'image') {
            bubble.innerHTML += `<img src="${filePath}" class="msg-image" onclick="openImageViewer('${filePath}')"><br>`;
        } else {
            bubble.innerHTML += `<a href="${filePath}" class="msg-file-attach" target="_blank"><i class="fa-solid fa-file"></i> ${filePath.split('/').pop()}</a><br>`;
        }
    }
    if (fileObj) {
        const url = URL.createObjectURL(fileObj);
        if (fileObj.type.startsWith('image/')) {
            bubble.innerHTML += `<img src="${url}" class="msg-image"><br>`;
        }
    }
    if (text) {
        bubble.innerHTML += formatMessage(text);
    }

    const time = document.createElement('div');
    time.className = 'msg-time';
    time.innerText = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });

    contentDiv.appendChild(bubble);
    contentDiv.appendChild(time);
    wrap.appendChild(avatarDiv);
    wrap.appendChild(contentDiv);
    list.appendChild(wrap);
    document.getElementById('messagesContainer').scrollTop = 99999;
    if (window.Prism) setTimeout(() => Prism.highlightAll(), 50);
}

function formatMessage(text) {
    if (!text) return '';
    text = text.replace(/```([\w+-]*)\n?([\s\S]*?)```/g, (_, lang, code) => {
        const l = lang.trim() || 'plaintext';
        const escaped = code.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
        const id = 'cb_' + Math.random().toString(36).slice(2);
        return `<div class="code-block"><div class="code-header"><span class="code-lang">${l}</span><button class="code-copy-btn" onclick="copyCode('${id}')"><i class="fa-solid fa-copy"></i> Copy</button></div><pre class="language-${l}"><code id="${id}" class="language-${l}">${escaped}</code></pre></div>`;
    });
    text = text.replace(/`([^`]+)`/g, '<code class="inline-code">$1</code>');
    text = text.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');
    text = text.replace(/\*(.+?)\*/g, '<em>$1</em>');
    text = text.replace(/^### (.+)$/gm, '<h4 style="margin:8px 0 4px;font-size:14px;font-weight:600;">$1</h4>');
    text = text.replace(/^## (.+)$/gm,  '<h3 style="margin:10px 0 4px;font-size:15px;font-weight:700;">$1</h3>');
    text = text.replace(/^# (.+)$/gm,   '<h2 style="margin:10px 0 6px;font-size:16px;font-weight:800;">$1</h2>');
    text = text.replace(/^[\*\-] (.+)$/gm, '<li style="margin-left:16px;list-style:disc;">$1</li>');
    text = text.replace(/\n/g, '<br>');
    return text;
}

function copyCode(id) {
    const el = document.getElementById(id);
    if (!el) return;
    navigator.clipboard.writeText(el.innerText).then(() => {
        const btn = el.closest('.code-block')?.querySelector('.code-copy-btn');
        if (btn) { btn.innerHTML = '<i class="fa-solid fa-check"></i> Copied!'; setTimeout(() => btn.innerHTML = '<i class="fa-solid fa-copy"></i> Copy', 2000); }
    });
}

// ── TYPING INDICATOR ───────────────────────────────────────
function showTyping() {
    const list = document.getElementById('messagesList');
    const id   = 'typing_' + Date.now();
    const wrap = document.createElement('div');
    wrap.className = 'message assistant';
    wrap.id = id;
    wrap.innerHTML = `
        <div class="msg-avatar">${getIronManSVG(20)}</div>
        <div class="msg-content">
            <div class="msg-bubble">
                <div class="typing-indicator">
                    <div class="typing-dot"></div>
                    <div class="typing-dot"></div>
                    <div class="typing-dot"></div>
                </div>
            </div>
        </div>`;
    list.appendChild(wrap);
    document.getElementById('messagesContainer').scrollTop = 99999;
    return id;
}

function removeTyping(id) {
    const el = document.getElementById(id);
    if (el) el.remove();
}

// ── FILE HANDLING ──────────────────────────────────────────
function handleFileSelect(input) {
    if (!input.files[0]) return;
    selectedFile = input.files[0];
    const preview = document.getElementById('filePreview');
    const img     = document.getElementById('filePreviewImg');
    const info    = document.getElementById('filePreviewInfo');
    const name    = document.getElementById('filePreviewName');
    preview.classList.remove('hidden');
    if (selectedFile.type.startsWith('image/')) {
        img.src = URL.createObjectURL(selectedFile);
        img.classList.remove('hidden');
        info.classList.add('hidden');
    } else {
        img.classList.add('hidden');
        info.classList.remove('hidden');
        name.innerText = selectedFile.name;
    }
}

function removeFile() {
    selectedFile = null;
    document.getElementById('filePreview').classList.add('hidden');
    document.getElementById('fileInput').value = '';
}

function uploadAvatar(input) {
    if (!input.files[0]) return;
    const fd = new FormData();
    fd.append('action', 'upload_avatar');
    fd.append('avatar', input.files[0]);
    fetch(CHAT_API, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                document.getElementById('sidebarAvatar').src = data.avatar + '?t=' + Date.now();
            }
        });
}

// ── PERMISSION REQUEST ─────────────────────────────────────
function showPermissionModal()  { document.getElementById('permissionModal').classList.remove('hidden'); }
function closePermissionModal() { document.getElementById('permissionModal').classList.add('hidden'); }

function submitPermissionRequest() {
    const msg = document.getElementById('permissionMsg').value.trim();
    const res = document.getElementById('permissionMsgResult');
    res.innerText = 'Sending...';
    const fd = new FormData();
    fd.append('action', 'request_permission');
    fd.append('message', msg);
    fetch(CHAT_API, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            res.style.color = data.success ? '#10b981' : '#ef4444';
            res.innerText = data.message;
            if (data.success) setTimeout(closePermissionModal, 2000);
        });
}

// ── IMAGE VIEWER / EDITOR ──────────────────────────────────
function openImageViewer(src) {
    document.getElementById('viewerImg').src = src;
    document.getElementById('viewerDownload').href = src;
    document.getElementById('imageViewerModal').classList.remove('hidden');
}
function closeImageViewer() { document.getElementById('imageViewerModal').classList.add('hidden'); }

function editViewedImage() {
    const src = document.getElementById('viewerImg').src;
    closeImageViewer();
    openImageEditor(src);
}

function openImageEditor(src) {
    document.getElementById('imageEditorModal').classList.remove('hidden');
    const canvas = document.getElementById('editorCanvas');
    const ctx    = canvas.getContext('2d');
    const img    = new Image();
    img.crossOrigin = 'anonymous';
    img.onload = () => {
        canvas.width  = img.naturalWidth;
        canvas.height = img.naturalHeight;
        ctx.drawImage(img, 0, 0);
        canvas._origImg = img;
    };
    img.src = src;
}

function closeImageEditor() { document.getElementById('imageEditorModal').classList.add('hidden'); }

function applyFilters() {
    const canvas = document.getElementById('editorCanvas');
    const ctx    = canvas.getContext('2d');
    if (!canvas._origImg) return;
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    const b = document.getElementById('brightness').value;
    const c = document.getElementById('contrast').value;
    const s = document.getElementById('saturation').value;
    const bl = document.getElementById('blur').value;
    ctx.filter = `brightness(${1 + b/100}) contrast(${1 + c/100}) saturate(${1 + s/100}) blur(${bl}px)`;
    ctx.drawImage(canvas._origImg, 0, 0);
}

function applyPreset(type) {
    const canvas = document.getElementById('editorCanvas');
    const ctx    = canvas.getContext('2d');
    if (!canvas._origImg) return;
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    const presets = { grayscale: 'grayscale(1)', sepia: 'sepia(1)', invert: 'invert(1)' };
    ctx.filter = presets[type] || 'none';
    ctx.drawImage(canvas._origImg, 0, 0);
}

function resetFilters() {
    ['brightness','contrast','saturation','blur'].forEach(id => document.getElementById(id).value = id === 'blur' ? 0 : 0);
    applyFilters();
}

function downloadEditedImage() {
    const canvas = document.getElementById('editorCanvas');
    const a = document.createElement('a');
    a.download = 'edited_image.png';
    a.href = canvas.toDataURL();
    a.click();
}

// ── UI HELPERS ─────────────────────────────────────────────
function showScreen(id) {
    const auth = document.getElementById('authScreen');
    const chat = document.getElementById('chatScreen');
    if (id === 'authScreen') {
        auth.classList.remove('hidden');
        chat.classList.add('hidden');
    } else {
        auth.classList.add('hidden');
        chat.classList.remove('hidden');
    }
}

function switchTab(tab) {
    const login  = document.getElementById('loginForm');
    const signup = document.getElementById('signupForm');
    const tLogin = document.getElementById('tab-login');
    const tSign  = document.getElementById('tab-signup');
    if (tab === 'login') {
        login.classList.remove('hidden'); signup.classList.add('hidden');
        tLogin.classList.add('active');   tSign.classList.remove('active');
    } else {
        login.classList.add('hidden'); signup.classList.remove('hidden');
        tLogin.classList.remove('active'); tSign.classList.add('active');
    }
}

function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
    document.getElementById('sidebarBackdrop').classList.toggle('active');
}

function togglePass(id) {
    const el = document.getElementById(id);
    el.type = el.type === 'password' ? 'text' : 'password';
}

function autoResize(el) {
    el.style.height = 'auto';
    el.style.height = Math.min(el.scrollHeight, 160) + 'px';
}

function sendSuggestion(txt) {
    document.getElementById('messageInput').value = txt;
    sendMessage();
}

function updateUsageTracker(count, limit, unlimited) {
    const txt  = document.getElementById('usageText');
    const fill = document.getElementById('usageFill');
    if (!txt || !fill) return;
    if (unlimited) {
        txt.innerText = `${count} / ∞`;
        fill.style.width = '100%';
    } else {
        txt.innerText = `${count} / ${limit}`;
        fill.style.width = Math.min((count / limit) * 100, 100) + '%';
    }
}

// ── IRON MAN SVG ───────────────────────────────────────────
function getIronManSVG(size) {
    return `<svg width="${size}" height="${size}" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <linearGradient id="imG" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" style="stop-color:#a78bfa"/>
                <stop offset="100%" style="stop-color:#3b82f6"/>
            </linearGradient>
        </defs>
        <circle cx="50" cy="50" r="48" fill="url(#imG)"/>
        <rect x="30" y="18" width="40" height="36" rx="8" fill="#fff" opacity=".15"/>
        <rect x="30" y="18" width="40" height="10" rx="8" fill="#fff" opacity=".3"/>
        <rect x="33" y="32" width="13" height="6" rx="3" fill="#00EAFF" opacity=".9"/>
        <rect x="54" y="32" width="13" height="6" rx="3" fill="#00EAFF" opacity=".9"/>
        <rect x="46" y="28" width="8" height="14" rx="3" fill="#fff" opacity=".2"/>
        <rect x="36" y="46" width="28" height="6" rx="3" fill="#fff" opacity=".25"/>
        <rect x="22" y="56" width="56" height="28" rx="6" fill="#fff" opacity=".12"/>
        <circle cx="50" cy="68" r="8" fill="#fff" opacity=".2"/>
        <circle cx="50" cy="68" r="4" fill="#00EAFF" opacity=".9"/>
    </svg>`;
}

// ── FRIENDS & SOCIAL ───────────────────────────────────────
const FRIENDS_API = 'friends.php';
let dmActiveFriend = null;
let dmLastId = 0;
let dmPollTimer = null;
let dmSelectedFile = null;

function switchChatMode(mode, skipPhotoLoad) {
    const panes = { ai: 'aiChatPane', admin: 'adminChatPane', friends: 'friendsPane', photos: 'photosPane' };
    const btns  = { ai: 'modeAI', admin: 'modeAdmin', friends: 'modeFriends' };
    Object.values(panes).forEach(p => { const el = document.getElementById(p); if (el) el.style.display = 'none'; });
    document.querySelectorAll('.mode-btn').forEach(b => b.classList.remove('active'));
    const pane = document.getElementById(panes[mode]);
    if (pane) pane.style.display = 'flex';
    if (btns[mode]) document.getElementById(btns[mode])?.classList.add('active');
    const aiInput = document.getElementById('aiInputArea');
    if (aiInput) aiInput.style.display = mode === 'ai' ? 'block' : 'none';
    if (mode === 'friends') {
        // Only reload people/requests if DM is not active
        if (!dmActiveFriend) { loadFriends(); loadFriendRequests(); }
        else { loadFriends(); loadFriendRequests(); }
    }
    if (mode === 'photos' && !skipPhotoLoad) { loadMyPhotos(); }
    if (mode === 'admin')   { loadAdminChat(); }
    const sb = document.getElementById('sidebar');
    if (sb && sb.classList.contains('open')) toggleSidebar();
}

function switchFriendsTab(tab) {
    const tabMap = { people: 'friendsTabPeoplePane', requests: 'friendsTabRequestsPane', dms: 'friendsTabDMsPane' };
    const btnMap = { people: 'friendsTabPeople', requests: 'friendsTabRequests', dms: 'friendsTabDMs' };
    Object.keys(tabMap).forEach(t => {
        const paneEl = document.getElementById(tabMap[t]);
        const btnEl  = document.getElementById(btnMap[t]);
        if (paneEl) paneEl.style.display = t === tab ? 'flex' : 'none';
        if (btnEl)  btnEl.classList.toggle('active', t === tab);
    });
    if (tab === 'requests') loadFriendRequests();
    if (tab === 'dms')      loadDMConvList();
}

// ── Search users ───────────────────────────────────────────
function searchUsers() {
    const q = document.getElementById('friendSearchInput').value.trim();
    if (!q) { document.getElementById('friendSearchResults').innerHTML = ''; return; }
    fetch(`${FRIENDS_API}?action=search_users&q=${encodeURIComponent(q)}`)
        .then(r => r.json())
        .then(data => {
            const box = document.getElementById('friendSearchResults');
            if (!data.users || !data.users.length) { box.innerHTML = '<p style="color:var(--text3);font-size:13px;">No users found.</p>'; return; }
            box.innerHTML = data.users.map(u => `
                <div style="display:flex;align-items:center;gap:10px;padding:8px;border-radius:10px;background:var(--bg3);margin-bottom:6px;">
                    <img src="${u.avatar || 'assets/img/default-avatar.png'}" onerror="this.src='assets/img/default-avatar.png'" style="width:36px;height:36px;border-radius:50%;object-fit:cover;">
                    <span style="flex:1;font-size:14px;">${escHtml(u.username)}</span>
                    ${friendActionBtn(u)}
                </div>`).join('');
        });
}

function friendActionBtn(u) {
    if (u.friendship === 'accepted') return '<span style="font-size:12px;color:var(--green);">Friends</span>';
    if (u.friendship === 'pending' && u.i_sent) return '<span style="font-size:12px;color:var(--text3);">Pending</span>';
    if (u.friendship === 'pending' && !u.i_sent) return `<button onclick="respondRequestByUser(${u.id})" style="background:var(--purple);color:#fff;border:none;border-radius:6px;padding:4px 10px;cursor:pointer;font-size:12px;">Accept</button>`;
    return `<button onclick="sendFriendReq(${u.id},this)" style="background:var(--purple);color:#fff;border:none;border-radius:6px;padding:4px 10px;cursor:pointer;font-size:12px;"><i class="fa-solid fa-user-plus"></i> Add</button>`;
}

function sendFriendReq(toId, btn) {
    btn.disabled = true; btn.innerText = 'Sent';
    fetch(FRIENDS_API, { method: 'POST', body: new URLSearchParams({ action: 'send_request', to_user_id: toId }) });
}

function respondRequestByUser(senderId) {
    fetch(`${FRIENDS_API}?action=get_requests`).then(r => r.json()).then(data => {
        const req = data.requests.find(r => parseInt(r.sender_id) === senderId);
        if (req) respondRequest(req.id, 'accepted');
    });
}

function loadFriends() {
    fetch(`${FRIENDS_API}?action=get_friends`).then(r => r.json()).then(data => {
        const box = document.getElementById('friendsList');
        if (!data.friends || !data.friends.length) { box.innerHTML = '<p style="color:var(--text3);font-size:13px;">No friends yet. Search for users above!</p>'; return; }
        box.innerHTML = data.friends.map(u => `
            <div style="display:flex;align-items:center;gap:10px;padding:8px;border-radius:10px;background:var(--bg3);margin-bottom:6px;cursor:pointer;" onclick="openDMWith(${u.id},'${escHtml(u.username)}','${u.avatar || 'assets/img/default-avatar.png'}')">
                <img src="${u.avatar || 'assets/img/default-avatar.png'}" onerror="this.src='assets/img/default-avatar.png'" style="width:36px;height:36px;border-radius:50%;object-fit:cover;">
                <span style="flex:1;font-size:14px;">${escHtml(u.username)}</span>
                <i class="fa-solid fa-comment" style="color:var(--purple);font-size:13px;"></i>
            </div>`).join('');
    });
}

function loadFriendRequests() {
    fetch(`${FRIENDS_API}?action=get_requests`).then(r => r.json()).then(data => {
        const box = document.getElementById('friendRequestsList');
        const dot = document.getElementById('reqDot');
        if (!data.requests || !data.requests.length) {
            box.innerHTML = '<p style="color:var(--text3);font-size:13px;">No pending requests.</p>';
            if (dot) dot.classList.add('hidden'); return;
        }
        if (dot) dot.classList.remove('hidden');
        box.innerHTML = data.requests.map(r => `
            <div style="display:flex;align-items:center;gap:10px;padding:10px;border-radius:10px;background:var(--bg3);margin-bottom:8px;">
                <img src="${r.avatar || 'assets/img/default-avatar.png'}" onerror="this.src='assets/img/default-avatar.png'" style="width:36px;height:36px;border-radius:50%;object-fit:cover;">
                <span style="flex:1;font-size:14px;">${escHtml(r.username)}</span>
                <button onclick="respondRequest(${r.id},'accepted')" style="background:var(--green,#10b981);color:#fff;border:none;border-radius:6px;padding:5px 10px;cursor:pointer;font-size:12px;margin-right:4px;">Accept</button>
                <button onclick="respondRequest(${r.id},'rejected')" style="background:#ef4444;color:#fff;border:none;border-radius:6px;padding:5px 10px;cursor:pointer;font-size:12px;">Reject</button>
            </div>`).join('');
    });
}

function respondRequest(fid, status) {
    fetch(FRIENDS_API, { method: 'POST', body: new URLSearchParams({ action: 'respond_request', friendship_id: fid, status }) })
        .then(() => { loadFriends(); loadFriendRequests(); });
}

// ── DM ─────────────────────────────────────────────────────
function toggleDmDrawer() {
    const drawer = document.getElementById('dmFriendDrawer');
    const chevron = document.getElementById('dmDrawerChevron');
    const btn = document.querySelector('.dm-toggler-btn');
    const isOpen = !drawer.classList.contains('hidden');
    if (isOpen) {
        drawer.classList.add('hidden');
        chevron.classList.remove('open');
        btn.classList.remove('open');
    } else {
        drawer.classList.remove('hidden');
        chevron.classList.add('open');
        btn.classList.add('open');
        loadDMDrawerList();
    }
}

function loadDMDrawerList() {
    fetch(`${FRIENDS_API}?action=get_friends`).then(r => r.json()).then(data => {
        const list = document.getElementById('dmDrawerList');
        if (!data.friends || !data.friends.length) {
            list.innerHTML = '<p style="padding:10px 12px;color:var(--text3);font-size:13px;">No friends yet.</p>';
            return;
        }
        list.innerHTML = data.friends.map(u => `
            <div class="dm-drawer-item ${dmActiveFriend && dmActiveFriend.id == u.id ? 'active' : ''}" onclick="selectDmFriend(${u.id},'${escHtml(u.username)}','${u.avatar || 'assets/img/default-avatar.png'}')">
                <img src="${u.avatar || 'assets/img/default-avatar.png'}" onerror="this.src='assets/img/default-avatar.png'">
                <span>${escHtml(u.username)}</span>
            </div>`).join('');
    });
}

function selectDmFriend(friendId, friendName, friendAvatar) {
    // close drawer
    document.getElementById('dmFriendDrawer').classList.add('hidden');
    document.getElementById('dmDrawerChevron').classList.remove('open');
    document.querySelector('.dm-toggler-btn').classList.remove('open');
    // update toggler label to show selected friend
    document.getElementById('dmTogglerLabel').innerText = friendName;
    const inner = document.getElementById('dmTogglerContent');
    inner.innerHTML = `<img src="${friendAvatar}" onerror="this.src='assets/img/default-avatar.png'"><span>${escHtml(friendName)}</span>`;
    openDMWith(friendId, friendName, friendAvatar);
}

function loadDMConvList() { loadDMDrawerList(); }

function openDMWith(friendId, friendName, friendAvatar) {
    dmActiveFriend = { id: friendId, name: friendName, avatar: friendAvatar };
    dmLastId = 0;

    // Switch to friends pane WITHOUT triggering loadFriends/loadFriendRequests
    const panes = { ai: 'aiChatPane', admin: 'adminChatPane', friends: 'friendsPane', photos: 'photosPane' };
    Object.values(panes).forEach(p => { const el = document.getElementById(p); if (el) el.style.display = 'none'; });
    document.querySelectorAll('.mode-btn').forEach(b => b.classList.remove('active'));
    const fp = document.getElementById('friendsPane');
    if (fp) fp.style.display = 'flex';
    const mb = document.getElementById('modeFriends');
    if (mb) mb.classList.add('active');
    const aiInput = document.getElementById('aiInputArea');
    if (aiInput) aiInput.style.display = 'none';
    const sb = document.getElementById('sidebar');
    if (sb && sb.classList.contains('open')) toggleSidebar();

    // Switch to DMs sub-tab directly
    const tabMap = { people: 'friendsTabPeoplePane', requests: 'friendsTabRequestsPane', dms: 'friendsTabDMsPane' };
    const btnMap = { people: 'friendsTabPeople', requests: 'friendsTabRequests', dms: 'friendsTabDMs' };
    Object.keys(tabMap).forEach(t => {
        const paneEl = document.getElementById(tabMap[t]);
        const btnEl  = document.getElementById(btnMap[t]);
        if (paneEl) paneEl.style.display = t === 'dms' ? 'flex' : 'none';
        if (btnEl)  btnEl.classList.toggle('active', t === 'dms');
    });

    // Load conv list without blocking DM open
    loadDMDrawerList();

    // Update toggler to show active friend
    const inner = document.getElementById('dmTogglerContent');
    if (inner) inner.innerHTML = `<img src="${friendAvatar}" onerror="this.src='assets/img/default-avatar.png'" style="width:24px;height:24px;border-radius:50%;object-fit:cover;"><span style="font-size:13px;font-weight:500;">${escHtml(friendName)}</span>`;
    // close drawer if open
    const drawer = document.getElementById('dmFriendDrawer');
    if (drawer) { drawer.classList.add('hidden'); document.getElementById('dmDrawerChevron').classList.remove('open'); document.querySelector('.dm-toggler-btn')?.classList.remove('open'); }

    // Show DM window
    document.getElementById('dmEmpty').style.display = 'none';
    document.getElementById('dmActive').style.display = 'flex';
    document.getElementById('dmActiveFriendName').innerText = friendName;
    document.getElementById('dmActiveFriendAvatar').src = friendAvatar || 'assets/img/default-avatar.png';
    document.getElementById('dmMessages').innerHTML = '';

    // Load full DM history first, then start polling
    fetch(`${FRIENDS_API}?action=get_dm&with=${friendId}&since=0`)
        .then(r => r.json())
        .then(data => { if (data.messages) data.messages.forEach(m => appendDmMsg(m)); });

    clearInterval(dmPollTimer);
    dmPollTimer = setInterval(fetchDMs, 3000);
}

function appendDmMsg(m) {
    const isMine = m._isMine !== undefined ? m._isMine : (parseInt(m.sender_id) !== dmActiveFriend.id);
    const box = document.getElementById('dmMessages');
    const div = document.createElement('div');
    div.className = `message ${isMine ? 'user' : 'assistant'}`;
    let inner = '';
    if (m.file_path && m.file_type === 'image') inner += `<img src="${m.file_path}" class="msg-image" onclick="openImageViewer('${m.file_path}')"><br>`;
    else if (m.file_path) inner += `<a href="${m.file_path}" target="_blank" class="msg-file-attach"><i class="fa-solid fa-file"></i> ${m.file_path.split('/').pop()}</a><br>`;
    if (m.message) inner += formatMessage(m.message);
    const avatar = isMine
        ? (() => { const img = document.getElementById('sidebarAvatar'); return img && !img.src.includes('default-avatar') ? `<img src="${img.src}">` : '<i class="fa-solid fa-user"></i>'; })()
        : `<img src="${dmActiveFriend.avatar || 'assets/img/default-avatar.png'}" onerror="this.src='assets/img/default-avatar.png'">`;
    div.innerHTML = `<div class="msg-avatar">${avatar}</div><div class="msg-content"><div class="msg-bubble">${inner}</div><div class="msg-time">${new Date(m.created_at).toLocaleTimeString([],{hour:'2-digit',minute:'2-digit'})}</div></div>`;
    box.appendChild(div);
    dmLastId = Math.max(dmLastId, parseInt(m.id));
    box.scrollTop = 99999;
    if (window.Prism) setTimeout(() => Prism.highlightAll(), 50);
}

function fetchDMs() {
    if (!dmActiveFriend) return;
    fetch(`${FRIENDS_API}?action=get_dm&with=${dmActiveFriend.id}&since=${dmLastId}`)
        .then(r => r.json())
        .then(data => {
            if (!data.messages || !data.messages.length) return;
            data.messages.forEach(m => appendDmMsg(m));
        });
}

function sendDM() {
    if (!dmActiveFriend) return;
    const input = document.getElementById('dmInput');
    const msg = input.value.trim();
    if (!msg && !dmSelectedFile) return;
    input.value = ''; autoResize(input);
    const fd = new FormData();
    fd.append('action', 'send_dm');
    fd.append('to_user_id', dmActiveFriend.id);
    fd.append('message', msg);
    if (dmSelectedFile) { fd.append('file', dmSelectedFile); removeDmFile(); }
    fetch(FRIENDS_API, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                appendDmMsg({ _isMine: true, message: msg, file_path: data.file_path, file_type: data.file_type, created_at: new Date().toISOString(), id: data.id });
                dmLastId = Math.max(dmLastId, data.id);
            }
        });
}

function handleDmFile(input) {
    if (!input.files[0]) return;
    dmSelectedFile = input.files[0];
    const preview = document.getElementById('dmFilePreview');
    const img = document.getElementById('dmFilePreviewImg');
    const info = document.getElementById('dmFilePreviewInfo');
    preview.classList.remove('hidden');
    if (dmSelectedFile.type.startsWith('image/')) {
        img.src = URL.createObjectURL(dmSelectedFile); img.classList.remove('hidden'); info.classList.add('hidden');
    } else {
        img.classList.add('hidden'); info.classList.remove('hidden');
        document.getElementById('dmFilePreviewName').innerText = dmSelectedFile.name;
    }
}

function removeDmFile() {
    dmSelectedFile = null;
    document.getElementById('dmFilePreview').classList.add('hidden');
    document.getElementById('dmFileInput').value = '';
}

// ── PHOTOS ─────────────────────────────────────────────────
let pendingPhotoFile = null;

function uploadPhoto(input) {
    if (!input.files[0]) return;
    pendingPhotoFile = input.files[0];
    const wrap = document.getElementById('photoCaptionWrap');
    wrap.style.display = 'block';
    let btn = document.getElementById('photoConfirmBtn');
    if (!btn) {
        btn = document.createElement('button');
        btn.id = 'photoConfirmBtn';
        btn.innerHTML = '<i class="fa-solid fa-upload"></i> Confirm Upload';
        btn.style.cssText = 'margin:0 12px 8px;background:var(--purple);color:#fff;border:none;border-radius:8px;padding:7px 18px;cursor:pointer;font-size:13px;';
        btn.onclick = confirmPhotoUpload;
        wrap.insertAdjacentElement('afterend', btn);
    }
    btn.style.display = 'inline-block';
}

function confirmPhotoUpload() {
    if (!pendingPhotoFile) return;
    const caption = document.getElementById('photoCaptionInput').value.trim();
    const fd = new FormData();
    fd.append('action', 'upload_photo');
    fd.append('photo', pendingPhotoFile);
    fd.append('caption', caption);
    fetch(FRIENDS_API, { method: 'POST', body: fd }).then(r => r.json()).then(data => {
        if (data.success) {
            pendingPhotoFile = null;
            document.getElementById('photoCaptionInput').value = '';
            document.getElementById('photoCaptionWrap').style.display = 'none';
            document.getElementById('photoConfirmBtn').style.display = 'none';
            document.getElementById('photoUploadInput').value = '';
            loadMyPhotos();
        }
    });
}

function loadMyPhotos() {
    document.getElementById('photosPaneTitle').innerHTML = '<i class="fa-solid fa-images"></i> My Photos';
    const uploadBtn = document.querySelector('#photosPane > div:first-child button');
    if (uploadBtn) uploadBtn.style.display = 'inline-block';
    fetch(`${FRIENDS_API}?action=get_my_photos`).then(r => r.json()).then(data => renderPhotos(data.photos, false));
}

function openFriendPhotos() {
    if (!dmActiveFriend) return;
    switchChatMode('photos', true);
    document.getElementById('photosPaneTitle').innerHTML = `<i class="fa-solid fa-images"></i> ${escHtml(dmActiveFriend.name)}'s Photos`;
    const uploadBtn = document.querySelector('#photosPane > div:first-child button');
    if (uploadBtn) uploadBtn.style.display = 'none';
    fetch(`${FRIENDS_API}?action=get_friend_photos&friend_id=${dmActiveFriend.id}`).then(r => r.json()).then(data => renderPhotos(data.photos, true));
}

function renderPhotos(photos, isFriend) {
    const grid = document.getElementById('photosGrid');
    if (!photos || !photos.length) { grid.innerHTML = '<p style="color:var(--text3);font-size:13px;grid-column:1/-1;">No photos yet.</p>'; return; }
    grid.innerHTML = photos.map(p => `
        <div style="position:relative;border-radius:10px;overflow:hidden;aspect-ratio:1/1;background:var(--card-bg);">
            <img src="${p.file_path}" style="width:100%;height:100%;object-fit:cover;cursor:pointer;" onclick="openImageViewer('${p.file_path}')">
            ${p.caption ? `<div style="position:absolute;bottom:0;left:0;right:0;background:rgba(0,0,0,.55);color:#fff;font-size:11px;padding:4px 6px;overflow:hidden;white-space:nowrap;text-overflow:ellipsis;">${escHtml(p.caption)}</div>` : ''}
            ${!isFriend ? `<button onclick="deletePhoto(${p.id},this)" style="position:absolute;top:4px;right:4px;background:rgba(0,0,0,.6);color:#fff;border:none;border-radius:50%;width:22px;height:22px;cursor:pointer;font-size:10px;"><i class="fa-solid fa-xmark"></i></button>` : ''}
        </div>`).join('');
}

function deletePhoto(id, btn) {
    if (!confirm('Delete this photo?')) return;
    btn.disabled = true;
    fetch(FRIENDS_API, { method: 'POST', body: new URLSearchParams({ action: 'delete_photo', photo_id: id }) })
        .then(() => loadMyPhotos());
}

// ── Admin chat helpers ─────────────────────────────────────
let adminLastId = 0;
let adminPollTimer = null;
let adminSelectedFile = null;

function loadAdminChat() {
    fetch(`${CHAT_API}?action=admin_chat_history`).then(r => r.json()).then(data => {
        const list = document.getElementById('adminMessagesList');
        list.innerHTML = '';
        const ws = document.getElementById('adminWelcomeScreen');
        if (!data.messages || !data.messages.length) { if (ws) ws.style.display = 'flex'; return; }
        if (ws) ws.style.display = 'none';
        data.messages.forEach(m => appendAdminMsg(m));
        adminLastId = data.messages[data.messages.length - 1].id;
        document.getElementById('adminMessagesContainer').scrollTop = 99999;
    });
    clearInterval(adminPollTimer);
    adminPollTimer = setInterval(pollAdminChat, 4000);
}

function pollAdminChat() {
    fetch(`${CHAT_API}?action=admin_chat_poll&since=${adminLastId}`).then(r => r.json()).then(data => {
        if (!data.messages || !data.messages.length) return;
        data.messages.forEach(m => appendAdminMsg(m));
        adminLastId = data.messages[data.messages.length - 1].id;
        document.getElementById('adminMessagesContainer').scrollTop = 99999;
    });
}

function appendAdminMsg(m) {
    const isMine = m.sender === 'user';
    const ws = document.getElementById('adminWelcomeScreen');
    if (ws) ws.style.display = 'none';
    const list = document.getElementById('adminMessagesList');
    const div = document.createElement('div');
    div.className = `message ${isMine ? 'user' : 'assistant'}`;
    let inner = '';
    if (m.file_path && m.file_type === 'image') inner += `<img src="${m.file_path}" class="msg-image" onclick="openImageViewer('${m.file_path}')"><br>`;
    else if (m.file_path) inner += `<a href="${m.file_path}" target="_blank" class="msg-file-attach"><i class="fa-solid fa-file"></i> ${m.file_path.split('/').pop()}</a><br>`;
    if (m.message) inner += formatMessage(m.message);
    div.innerHTML = `<div class="msg-avatar">${isMine ? '<i class="fa-solid fa-user"></i>' : '<i class="fa-solid fa-headset"></i>'}</div><div class="msg-content"><div class="msg-bubble">${inner}</div><div class="msg-time">${new Date(m.created_at).toLocaleTimeString([],{hour:'2-digit',minute:'2-digit'})}</div></div>`;
    list.appendChild(div);
}

function handleAdminFileSelect(input) {
    if (!input.files[0]) return;
    adminSelectedFile = input.files[0];
    const preview = document.getElementById('adminFilePreview');
    const img = document.getElementById('adminFilePreviewImg');
    const info = document.getElementById('adminFilePreviewInfo');
    const name = document.getElementById('adminFilePreviewName');
    preview.classList.remove('hidden');
    if (adminSelectedFile.type.startsWith('image/')) {
        img.src = URL.createObjectURL(adminSelectedFile); img.classList.remove('hidden'); info.classList.add('hidden');
    } else {
        img.classList.add('hidden'); info.classList.remove('hidden'); name.innerText = adminSelectedFile.name;
    }
}

function removeAdminFile() {
    adminSelectedFile = null;
    document.getElementById('adminFilePreview').classList.add('hidden');
    document.getElementById('adminFileInput').value = '';
}

function sendAdminChatMessage() {
    const input = document.getElementById('adminMessageInput');
    const msg = input.value.trim();
    if (!msg && !adminSelectedFile) return;
    input.value = ''; autoResize(input);
    const fd = new FormData();
    fd.append('action', 'admin_chat_send');
    fd.append('message', msg);
    if (adminSelectedFile) { fd.append('file', adminSelectedFile); removeAdminFile(); }
    fetch(CHAT_API, { method: 'POST', body: fd }).then(r => r.json()).then(data => {
        if (data.success) {
            appendAdminMsg({ sender: 'user', message: msg, file_path: data.file_path, file_type: data.file_type, created_at: new Date().toISOString() });
            document.getElementById('adminMessagesContainer').scrollTop = 99999;
        }
    });
}

// ── Poll unread badges ─────────────────────────────────────
function pollUnread() {
    fetch(`${FRIENDS_API}?action=dm_unread`).then(r => r.json()).then(d => {
        ['friendsUnreadDot','friendsUnreadDotHeader'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.classList.toggle('hidden', !d.count);
        });
    }).catch(() => {});
    fetch(`${CHAT_API}?action=admin_chat_unread`).then(r => r.json()).then(d => {
        const el = document.getElementById('adminUnreadDot');
        if (el) el.classList.toggle('hidden', !d.count);
    }).catch(() => {});
    // show red dot on Friends button when there are pending friend requests
    fetch(`${FRIENDS_API}?action=get_requests`).then(r => r.json()).then(d => {
        const has = d.requests && d.requests.length > 0;
        ['friendsUnreadDot','friendsUnreadDotHeader'].forEach(id => {
            const el = document.getElementById(id);
            if (el && has) el.classList.remove('hidden');
        });
    }).catch(() => {});
}
setInterval(pollUnread, 5000);

// ── Escape HTML util ───────────────────────────────────────
function escHtml(str) {
    return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
