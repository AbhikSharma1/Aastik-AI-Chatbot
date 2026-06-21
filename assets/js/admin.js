const ADMIN_API = 'admin.php';

document.addEventListener('DOMContentLoaded', () => {
    loadStats();
});

// ── STATS ──────────────────────────────────────────────────
function loadStats() {
    fetch(`${ADMIN_API}?action=get_stats`)
        .then(r => r.json())
        .then(data => {
            document.getElementById('statUsers').innerText   = data.total_users   ?? '-';
            document.getElementById('statChats').innerText   = data.total_chats   ?? '-';
            document.getElementById('statPending').innerText = data.pending        ?? '-';
            document.getElementById('statRules').innerText   = data.total_rules   ?? '-';
            document.getElementById('statBlocked').innerText = data.blocked_users ?? '-';

            const pc = document.getElementById('navPendingCount');
            if (data.pending > 0) { pc.innerText = data.pending; pc.style.display = 'inline'; }
            else pc.style.display = 'none';
        })
        .catch(console.error);
}

// ── USERS ──────────────────────────────────────────────────
function loadUsers() {
    const search = (document.getElementById('userSearchInput')?.value || '').trim();
    fetch(`${ADMIN_API}?action=get_users&search=${encodeURIComponent(search)}`)
        .then(r => r.json())
        .then(data => {
            const tbody = document.getElementById('usersTable');
            tbody.innerHTML = '';

            if (!data.users || data.users.length === 0) {
                tbody.innerHTML = `<tr><td colspan="5"><div class="empty-state"><i class="fa-solid fa-users-slash"></i><p>No users found.</p></div></td></tr>`;
                return;
            }

            data.users.forEach(u => {
                const blocked   = parseInt(u.is_blocked)   === 1;
                const unlimited = parseInt(u.is_unlimited) === 1;
                const pct       = unlimited ? 100 : Math.min((u.chat_count / u.chat_limit) * 100, 100);
                const barColor  = pct >= 90 ? 'var(--red)' : pct >= 60 ? 'var(--orange)' : 'var(--green)';
                const joined    = new Date(u.created_at).toLocaleDateString();

                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>
                        <div class="user-cell">
                            <img src="${u.avatar || 'assets/img/default-avatar.png'}" onerror="this.src='assets/img/default-avatar.png'">
                            <div class="user-cell-info">
                                <div class="name">${esc(u.username)}${u.nickname ? ` <small style="color:var(--purple);">(${esc(u.nickname)})</small>` : ''}</div>
                                <div class="email">${esc(u.email)}</div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div style="font-size:12px;color:var(--text2);margin-bottom:4px;">${u.chat_count} / ${unlimited ? '∞' : u.chat_limit}</div>
                        <div class="mini-bar"><div class="mini-bar-fill" style="width:${pct}%;background:${barColor};"></div></div>
                    </td>
                    <td>
                        ${blocked   ? '<span class="status-badge blocked"><i class="fa-solid fa-ban"></i> Blocked</span>' : '<span class="status-badge active"><i class="fa-solid fa-circle-check"></i> Active</span>'}
                        ${unlimited ? '<span class="status-badge unlimited" style="margin-left:4px;"><i class="fa-solid fa-infinity"></i> VIP</span>' : ''}
                    </td>
                    <td style="font-size:12px;color:var(--text3);">${joined}</td>
                    <td>
                        <div class="table-actions">
                            <button class="btn-icon" title="Edit" onclick="promptUserUpdate(${u.id},'${esc(u.nickname||'')}',${u.chat_limit},${u.is_unlimited},${u.is_blocked},'${esc(u.personal_note||'')}')">
                                <i class="fa-solid fa-pen"></i>
                            </button>
                            <button class="btn-icon" title="Reset count" onclick="resetChatCount(${u.id})">
                                <i class="fa-solid fa-rotate-left"></i>
                            </button>
                            <button class="btn-icon" title="Send message" onclick="openSendMessage(${u.id}, '${esc(u.username)}')" style="color:var(--purple);border-color:rgba(139,92,246,0.3);">
                                <i class="fa-solid fa-paper-plane"></i>
                            </button>
                            <button class="btn-icon" title="View chats" onclick="viewUserChats(${u.id}, '${esc(u.username)}')">
                                <i class="fa-solid fa-comments"></i>
                            </button>
                        </div>
                    </td>`;
                tbody.appendChild(tr);
            });

            const nc = document.getElementById('navUserCount');
            nc.innerText = data.users.length;
            nc.style.display = data.users.length ? 'inline' : 'none';
        })
        .catch(console.error);
}

function resetChatCount(id) {
    if (!confirm('Reset chat count to 0?')) return;
    fetch(ADMIN_API, { method: 'POST', body: new URLSearchParams({ action: 'reset_chat_count', user_id: id }) })
        .then(() => loadUsers());
}

function viewUserChats(id, username) {
    fetch(`${ADMIN_API}?action=get_user_chats&user_id=${id}`)
        .then(r => r.json())
        .then(data => {
            let html = `<div class="admin-chat-view">`;
            if (!data.chats || data.chats.length === 0) {
                html += `<div class="empty-state"><i class="fa-solid fa-comment-slash"></i><p>No chats yet.</p></div>`;
            } else {
                data.chats.forEach(c => {
                    html += `<div class="admin-msg ${c.role}">
                        <div class="admin-msg-bubble">${esc(c.message || '')}</div>
                    </div>`;
                });
            }
            html += '</div>';
            showInfoModal(`Chats — ${username}`, html);
        });
}

// ── PERMISSION REQUESTS ────────────────────────────────────
function loadPermissionRequests() {
    fetch(`${ADMIN_API}?action=get_permission_requests`)
        .then(r => r.json())
        .then(data => {
            const wrap = document.getElementById('permissionRequestsTable');
            wrap.innerHTML = '';

            if (!data.requests || data.requests.length === 0) {
                wrap.innerHTML = `<div class="empty-state"><i class="fa-solid fa-inbox"></i><p>No pending requests.</p></div>`;
                return;
            }

            data.requests.forEach(r => {
                const card = document.createElement('div');
                card.className = 'request-card';
                card.innerHTML = `
                    <div class="request-user">
                        <div class="request-user-info">
                            <div class="name">${esc(r.username)}</div>
                            <div class="email">${esc(r.email)}</div>
                            <div class="usage">${r.chat_count} / ${r.is_unlimited ? '∞' : r.chat_limit} chats used</div>
                        </div>
                    </div>
                    <div class="request-msg">"${esc(r.message || 'No reason provided.')}"</div>
                    <div class="request-actions">
                        <div class="row">
                            <label>Extra chats:</label>
                            <input type="number" id="extra_${r.id}" value="50" min="1">
                        </div>
                        <div class="row">
                            <label><input type="checkbox" id="unl_${r.id}"> Grant unlimited</label>
                        </div>
                        <div class="row">
                            <button class="btn-approve" onclick="handlePermission(${r.id}, 'approved')">
                                <i class="fa-solid fa-check"></i> Approve
                            </button>
                            <button class="btn-reject" onclick="handlePermission(${r.id}, 'rejected')">
                                <i class="fa-solid fa-xmark"></i> Reject
                            </button>
                        </div>
                    </div>`;
                wrap.appendChild(card);
            });
        })
        .catch(console.error);
}

function handlePermission(id, status) {
    const extra   = document.getElementById(`extra_${id}`)?.value || 50;
    const unlEl   = document.getElementById(`unl_${id}`);
    const unlimited = unlEl?.checked ? 1 : 0;
    const params  = new URLSearchParams({ action: 'handle_permission', request_id: id, status, extra_chats: extra, is_unlimited: unlimited });
    fetch(ADMIN_API, { method: 'POST', body: params })
        .then(() => { loadStats(); loadPermissionRequests(); });
}

// ── RULES ──────────────────────────────────────────────────
function loadRules() {
    fetch(`${ADMIN_API}?action=get_rules`)
        .then(r => r.json())
        .then(data => {
            const wrap = document.getElementById('rulesTable');
            wrap.innerHTML = '';

            if (!data.rules || data.rules.length === 0) {
                wrap.innerHTML = `<div class="empty-state"><i class="fa-solid fa-sliders"></i><p>No rules yet.</p></div>`;
                return;
            }

            data.rules.forEach(r => {
                const card = document.createElement('div');
                card.className = `rule-card${!r.is_active ? ' rule-inactive' : ''}`;
                card.innerHTML = `
                    <div class="rule-card-header">
                        <span class="rule-type-badge ${r.rule_type}">${r.rule_type.toUpperCase()}</span>
                        <span style="font-size:12px;color:var(--text3);margin-left:auto;">${r.is_active ? '● Active' : '○ Inactive'}</span>
                    </div>
                    <div class="rule-card-body">
                        <div><strong>Triggers:</strong> ${esc(r.trigger_text)}</div>
                        <div><strong>Response:</strong> ${esc(r.response_text)}</div>
                    </div>
                    <div class="rule-card-actions">
                        <button class="btn-sm" onclick="editRule(${r.id},'${r.rule_type}',\`${r.trigger_text.replace(/`/g,'\\`')}\`,\`${r.response_text.replace(/`/g,'\\`')}\`)">
                            <i class="fa-solid fa-pen"></i> Edit
                        </button>
                        <button class="btn-danger-sm" onclick="deleteRule(${r.id})">
                            <i class="fa-solid fa-trash"></i> Delete
                        </button>
                    </div>`;
                wrap.appendChild(card);
            });
        })
        .catch(console.error);
}

function saveRule() {
    const id       = document.getElementById('ruleId').value;
    const fd       = new FormData();
    fd.append('action',        id ? 'update_rule' : 'add_rule');
    if (id) fd.append('rule_id', id);
    fd.append('rule_type',     document.getElementById('ruleType').value);
    fd.append('trigger_text',  document.getElementById('ruleTrigger').value);
    fd.append('response_text', document.getElementById('ruleResponse').value);
    fd.append('is_active',     1);
    fetch(ADMIN_API, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(() => { resetRuleForm(); loadStats(); loadRules(); });
}

function editRule(id, type, trigger, response) {
    document.getElementById('ruleId').value       = id;
    document.getElementById('ruleType').value     = type;
    document.getElementById('ruleTrigger').value  = trigger;
    document.getElementById('ruleResponse').value = response;
    document.getElementById('ruleFormTitle').innerText = 'Edit Rule';
    document.getElementById('ruleSubmitBtn').innerHTML = '<i class="fa-solid fa-check"></i> Update Rule';
    document.getElementById('ruleResetBtn').classList.remove('hidden');
}

function resetRuleForm() {
    document.getElementById('ruleId').value = '';
    document.getElementById('ruleForm').reset();
    document.getElementById('ruleFormTitle').innerText = 'Add Rule';
    document.getElementById('ruleSubmitBtn').innerHTML = '<i class="fa-solid fa-check"></i> Save Rule';
    document.getElementById('ruleResetBtn').classList.add('hidden');
}

function deleteRule(id) {
    if (!confirm('Delete this rule?')) return;
    fetch(ADMIN_API, { method: 'POST', body: new URLSearchParams({ action: 'delete_rule', rule_id: id }) })
        .then(() => { loadStats(); loadRules(); });
}

// ── SEND MESSAGE TO USER ──────────────────────────────────
function openSendMessage(userId, username) {
    let modal = document.getElementById('sendMsgModal');
    if (!modal) {
        modal = document.createElement('div');
        modal.id = 'sendMsgModal';
        modal.className = 'modal hidden';
        modal.innerHTML = `
            <div class="modal-overlay" onclick="document.getElementById('sendMsgModal').classList.add('hidden')"></div>
            <div class="modal-content small-modal">
                <div class="modal-header">
                    <h3><i class="fa-solid fa-paper-plane"></i> Send Message to <span id="sendMsgUsername"></span></h3>
                    <button onclick="document.getElementById('sendMsgModal').classList.add('hidden')"><i class="fa-solid fa-xmark"></i></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="sendMsgUserId">
                    <div class="form-group" style="margin-bottom:14px;">
                        <label>Your message <small>(user will see this as an AI response in their chat)</small></label>
                        <textarea id="sendMsgText" rows="5" placeholder="Type your message here..."></textarea>
                    </div>
                    <div id="sendMsgResult" style="font-size:13px;margin-bottom:10px;"></div>
                    <button class="btn-primary" onclick="sendAdminMessage()" style="width:100%;justify-content:center;">
                        <i class="fa-solid fa-paper-plane"></i> Send Message
                    </button>
                </div>
            </div>`;
        document.body.appendChild(modal);
    }
    document.getElementById('sendMsgUserId').value    = userId;
    document.getElementById('sendMsgUsername').innerText = username;
    document.getElementById('sendMsgText').value      = '';
    document.getElementById('sendMsgResult').innerText = '';
    modal.classList.remove('hidden');
}

function sendAdminMessage() {
    const uid = document.getElementById('sendMsgUserId').value;
    const msg = document.getElementById('sendMsgText').value.trim();
    const res = document.getElementById('sendMsgResult');
    if (!msg) { res.style.color = 'var(--red)'; res.innerText = 'Message cannot be empty.'; return; }

    res.style.color = 'var(--text3)';
    res.innerText = 'Sending...';

    const fd = new FormData();
    fd.append('action',   'send_admin_message');
    fd.append('user_id',  uid);
    fd.append('message',  msg);

    fetch(ADMIN_API, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                res.style.color  = 'var(--green)';
                res.innerText    = '✔ Message delivered to user\'s chat!';
                document.getElementById('sendMsgText').value = '';
                setTimeout(() => document.getElementById('sendMsgModal').classList.add('hidden'), 1500);
            } else {
                res.style.color = 'var(--red)';
                res.innerText   = data.error || 'Failed to send.';
            }
        })
        .catch(() => { res.style.color = 'var(--red)'; res.innerText = 'Server error.'; });
}

// ── INFO MODAL ─────────────────────────────────────────────
function showInfoModal(title, html) {
    let modal = document.getElementById('infoModal');
    if (!modal) {
        modal = document.createElement('div');
        modal.id = 'infoModal';
        modal.className = 'modal';
        modal.innerHTML = `
            <div class="modal-overlay" onclick="this.parentElement.classList.add('hidden')"></div>
            <div class="modal-content large-modal">
                <div class="modal-header">
                    <h3 id="infoModalTitle"></h3>
                    <button onclick="document.getElementById('infoModal').classList.add('hidden')"><i class="fa-solid fa-xmark"></i></button>
                </div>
                <div class="modal-body" id="infoModalBody"></div>
            </div>`;
        document.body.appendChild(modal);
    }
    document.getElementById('infoModalTitle').innerText = title;
    document.getElementById('infoModalBody').innerHTML  = html;
    modal.classList.remove('hidden');
}

// ── UTILS ──────────────────────────────────────────────────
function esc(str) {
    return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

// ── CONVERSATIONS (Messages Tab) ───────────────────────────
let activeChatUserId = null;
let activeChatLastId = 0;
let adminChatPollTimer = null;
let adminSendFile = null;

function openConvList() {
    document.getElementById('convList').classList.add('open');
    document.getElementById('convBackdrop').classList.add('active');
    loadConversations();
}

function closeConvList() {
    document.getElementById('convList').classList.remove('open');
    document.getElementById('convBackdrop').classList.remove('active');
}

function loadConversations() {
    fetch(`${ADMIN_API}?action=get_conversations`)
        .then(r => r.json())
        .then(data => {
            const list = document.getElementById('convListItems');
            list.innerHTML = '';
            if (!data.conversations || !data.conversations.length) {
                list.innerHTML = '<div style="padding:14px;color:var(--text3);font-size:13px;">No conversations yet.</div>';
                return;
            }
            let totalUnread = 0;
            data.conversations.forEach(c => {
                totalUnread += parseInt(c.unread) || 0;
                const div = document.createElement('div');
                div.className = 'conv-item' + (activeChatUserId == c.id ? ' active' : '');
                div.onclick = () => openAdminChat(c.id, c.username, c.avatar);
                const safeAvatar = c.avatar || 'assets/img/default-avatar.png';
                div.innerHTML = `
                    <img src="${safeAvatar}" onerror="this.src='assets/img/default-avatar.png'">
                    <div class="conv-info">
                        <div class="conv-name">${esc(c.username)} ${c.unread > 0 ? `<span class="conv-unread">${c.unread}</span>` : ''}</div>
                        <div class="conv-last">${esc(c.last_message || 'No messages yet')}</div>
                    </div>`;
                list.appendChild(div);
            });
            const badge = document.getElementById('navMsgCount');
            if (badge) { badge.innerText = totalUnread; badge.style.display = totalUnread ? 'inline' : 'none'; }
        }).catch(console.error);
}

function filterConversations() {
    const q = document.getElementById('convSearch').value.toLowerCase();
    document.querySelectorAll('.conv-item').forEach(el => {
        el.style.display = el.innerText.toLowerCase().includes(q) ? '' : 'none';
    });
}

function openAdminChat(userId, username, avatar) {
    activeChatUserId = userId;
    activeChatLastId = 0;
    clearInterval(adminChatPollTimer);

    document.getElementById('adminChatEmpty').classList.add('hidden');
    document.getElementById('adminChatActive').classList.remove('hidden');
    document.getElementById('activeChatName').innerText = username;
    document.getElementById('activeChatAvatar').src = avatar || 'assets/img/default-avatar.png';
    document.getElementById('activeChatAvatar').onerror = function(){ this.src='assets/img/default-avatar.png'; };
    document.getElementById('adminChatMessages').innerHTML = '';

    // mark active in list
    document.querySelectorAll('.conv-item').forEach(el => el.classList.remove('active'));
    event?.currentTarget?.classList.add('active');

    // close the panel so the full chat window is visible
    closeConvList();

    fetchAdminChatMessages(true);
    adminChatPollTimer = setInterval(() => fetchAdminChatMessages(false), 3000);
}

function fetchAdminChatMessages(initial) {
    if (!activeChatUserId) return;
    const since = initial ? 0 : activeChatLastId;
    fetch(`${ADMIN_API}?action=get_admin_chat&user_id=${activeChatUserId}&since=${since}`)
        .then(r => r.json())
        .then(data => {
            if (!data.messages || !data.messages.length) return;
            const box = document.getElementById('adminChatMessages');
            data.messages.forEach(m => {
                const isAdmin = m.sender === 'admin';
                const div = document.createElement('div');
                div.className = 'acm-row ' + (isAdmin ? 'acm-admin' : 'acm-user');
                let inner = '';
                if (m.file_path && m.file_type === 'image') inner += `<img src="${m.file_path}" style="max-width:200px;border-radius:10px;display:block;margin-bottom:4px;cursor:pointer;" onclick="window.open('${m.file_path}')">`;
                else if (m.file_path) inner += `<a href="${m.file_path}" target="_blank" style="font-size:12px;color:var(--purple);"><i class="fa-solid fa-file"></i> ${m.file_path.split('/').pop()}</a>`;
                if (m.message) inner += `<div class="acm-bubble">${esc(m.message)}</div>`;
                inner += `<div class="acm-time">${new Date(m.created_at).toLocaleTimeString([],{hour:'2-digit',minute:'2-digit'})}</div>`;
                div.innerHTML = inner;
                box.appendChild(div);
                activeChatLastId = Math.max(activeChatLastId, parseInt(m.id));
            });
            box.scrollTop = 99999;
            if (initial) loadConversations();
        }).catch(console.error);
}

function adminSendMessage() {
    if (!activeChatUserId) return;
    const input = document.getElementById('adminChatInput');
    const msg = input.value.trim();
    if (!msg && !adminSendFile) return;
    input.value = '';
    input.style.height = 'auto';

    const fd = new FormData();
    fd.append('action', 'send_admin_message');
    fd.append('user_id', activeChatUserId);
    fd.append('message', msg);
    if (adminSendFile) { fd.append('file', adminSendFile); clearAdminSendFile(); }

    fetch(ADMIN_API, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                const box = document.getElementById('adminChatMessages');
                const div = document.createElement('div');
                div.className = 'acm-row acm-admin';
                let inner = '';
                if (data.file_path && data.file_type === 'image') inner += `<img src="${data.file_path}" style="max-width:200px;border-radius:10px;display:block;margin-bottom:4px;">`;
                if (msg) inner += `<div class="acm-bubble">${esc(msg)}</div>`;
                inner += `<div class="acm-time">${new Date().toLocaleTimeString([],{hour:'2-digit',minute:'2-digit'})}</div>`;
                div.innerHTML = inner;
                box.appendChild(div);
                box.scrollTop = 99999;
                loadConversations();
            }
        }).catch(console.error);
}

function handleAdminSendFile(input) {
    if (!input.files[0]) return;
    adminSendFile = input.files[0];
    const wrap = document.getElementById('adminFilePreviewWrap');
    const img  = document.getElementById('adminSendPreviewImg');
    const info = document.getElementById('adminSendPreviewInfo');
    const name = document.getElementById('adminSendPreviewName');
    wrap.classList.remove('hidden');
    if (adminSendFile.type.startsWith('image/')) {
        img.src = URL.createObjectURL(adminSendFile); img.classList.remove('hidden'); info.classList.add('hidden');
    } else {
        img.classList.add('hidden'); info.classList.remove('hidden'); name.innerText = adminSendFile.name;
    }
}

function clearAdminSendFile() {
    adminSendFile = null;
    document.getElementById('adminFilePreviewWrap').classList.add('hidden');
    document.getElementById('adminSendFile').value = '';
}

// Poll unread count for badge
setInterval(() => {
    fetch(`${ADMIN_API}?action=get_unread_count`).then(r => r.json()).then(d => {
        const badge = document.getElementById('navMsgCount');
        if (badge) { badge.innerText = d.count; badge.style.display = d.count > 0 ? 'inline' : 'none'; }
    }).catch(() => {});
    // also poll active chat
    if (activeChatUserId) fetchAdminChatMessages(false);
}, 4000);
