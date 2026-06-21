<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: index.php'); exit();
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aastik AI — Admin Panel</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body style="overflow:auto; height:auto; background:var(--bg);">

<div class="admin-layout">

    <!-- Sidebar -->
    <aside class="admin-sidebar" id="adminSidebar">
        <div class="admin-sidebar-header">
            <div class="admin-logo">
                <i class="fa-solid fa-shield-halved"></i>
                <span>Admin Panel</span>
            </div>
            <button class="sidebar-close" onclick="toggleAdminSidebar()" style="display:none"><i class="fa-solid fa-xmark"></i></button>
        </div>

        <nav class="admin-nav">
            <button class="admin-nav-btn active" onclick="showTab('dashboard', this)">
                <i class="fa-solid fa-chart-pie"></i> Dashboard
            </button>
            <button class="admin-nav-btn" onclick="showTab('users', this)">
                <i class="fa-solid fa-users"></i> Users
                <span class="badge" id="navUserCount" style="display:none"></span>
            </button>
            <button class="admin-nav-btn" onclick="showTab('requests', this)">
                <i class="fa-solid fa-key"></i> Requests
                <span class="badge" id="navPendingCount" style="display:none"></span>
            </button>
            <button class="admin-nav-btn" onclick="showTab('rules', this)">
                <i class="fa-solid fa-sliders"></i> Rules
            </button>
            <button class="admin-nav-btn" onclick="showTab('messages', this)">
                <i class="fa-solid fa-comments"></i> Messages
                <span class="badge" id="navMsgCount" style="display:none"></span>
            </button>
        </nav>

        <div class="admin-sidebar-footer">
            <button class="btn-back" onclick="window.location.href='index.php'">
                <i class="fa-solid fa-arrow-left"></i> Back to Chat
            </button>
        </div>
    </aside>

    <!-- Main -->
    <main class="admin-main">
        <header class="admin-header">
            <button class="menu-btn" onclick="toggleAdminSidebar()" style="display:none"><i class="fa-solid fa-bars"></i></button>
            <h2 id="tabTitle">Dashboard</h2>
            <div class="admin-user-badge">
                <i class="fa-solid fa-user-shield"></i>
                <?php echo htmlspecialchars($_SESSION['username']); ?>
            </div>
        </header>

        <!-- Dashboard Tab -->
        <div class="admin-tab" id="tab-dashboard">
            <div class="stats-grid" id="statsGrid">
                <div class="stat-card purple">
                    <div class="stat-icon"><i class="fa-solid fa-users"></i></div>
                    <div class="stat-info"><h3 id="statUsers">-</h3><p>Total Users</p></div>
                </div>
                <div class="stat-card blue">
                    <div class="stat-icon"><i class="fa-solid fa-comments"></i></div>
                    <div class="stat-info"><h3 id="statChats">-</h3><p>Total Chats</p></div>
                </div>
                <div class="stat-card orange">
                    <div class="stat-icon"><i class="fa-solid fa-clock"></i></div>
                    <div class="stat-info"><h3 id="statPending">-</h3><p>Pending Requests</p></div>
                </div>
                <div class="stat-card green">
                    <div class="stat-icon"><i class="fa-solid fa-sliders"></i></div>
                    <div class="stat-info"><h3 id="statRules">-</h3><p>Active Rules</p></div>
                </div>
                <div class="stat-card red">
                    <div class="stat-icon"><i class="fa-solid fa-ban"></i></div>
                    <div class="stat-info"><h3 id="statBlocked">-</h3><p>Blocked Users</p></div>
                </div>
            </div>

            <div class="quick-actions">
                <h3>Quick Actions</h3>
                <div class="qa-grid">
                    <button onclick="showTab('users', document.querySelectorAll('.admin-nav-btn')[1])">
                        <i class="fa-solid fa-users"></i> Manage Users
                    </button>
                    <button onclick="showTab('requests', document.querySelectorAll('.admin-nav-btn')[2])">
                        <i class="fa-solid fa-key"></i> View Requests
                    </button>
                    <button onclick="showTab('rules', document.querySelectorAll('.admin-nav-btn')[3])">
                        <i class="fa-solid fa-plus"></i> Add Rule
                    </button>
                </div>
            </div>
        </div>

        <!-- Users Tab -->
        <div class="admin-tab hidden" id="tab-users">
            <div class="tab-toolbar">
                <div class="search-box">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" id="userSearchInput" placeholder="Search by name, email..." oninput="loadUsers()">
                </div>
            </div>
            <div class="table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Chat Usage</th>
                            <th>Status</th>
                            <th>Joined</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="usersTable"></tbody>
                </table>
            </div>
        </div>

        <!-- Requests Tab -->
        <div class="admin-tab hidden" id="tab-requests">
            <div class="requests-list" id="permissionRequestsTable"></div>
        </div>

        <!-- Rules Tab -->
        <div class="admin-tab hidden" id="tab-rules">
            <div class="rules-layout">
                <div class="add-rule-card">
                    <h3><i class="fa-solid fa-plus"></i> <span id="ruleFormTitle">Add Rule</span></h3>
                    <form id="ruleForm" onsubmit="event.preventDefault(); saveRule();">
                        <input type="hidden" id="ruleId">
                        <div class="form-group">
                            <label>Type</label>
                            <select id="ruleType">
                                <option value="custom">Custom Response</option>
                                <option value="abuse">Abuse / Profanity Block</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Trigger Keywords <small>(comma separated)</small></label>
                            <input type="text" id="ruleTrigger" placeholder="e.g. hello, hi, hey" required>
                        </div>
                        <div class="form-group">
                            <label>Response Text</label>
                            <textarea id="ruleResponse" rows="4" placeholder="AI will respond with this..." required></textarea>
                        </div>
                        <div style="display:flex; gap:8px; flex-wrap:wrap;">
                            <button type="submit" class="btn-primary" style="flex:1; justify-content:center;" id="ruleSubmitBtn">
                                <i class="fa-solid fa-check"></i> Save Rule
                            </button>
                            <button type="button" class="btn-sm hidden" id="ruleResetBtn" onclick="resetRuleForm()" style="padding:10px 14px;">
                                Cancel
                            </button>
                        </div>
                    </form>
                </div>

                <div class="rules-list-wrap" id="rulesTable"></div>
            </div>
        </div>

        <!-- Messages Tab -->
        <div class="admin-tab hidden" id="tab-messages">
            <div class="messages-layout">
                <!-- Backdrop -->
                <div class="conv-backdrop" id="convBackdrop" onclick="closeConvList()"></div>

                <div class="conv-list" id="convList">
                    <div class="conv-list-header">
                        <span><i class="fa-solid fa-users" style="color:var(--purple);margin-right:6px;"></i>Conversations</span>
                        <button class="conv-list-close" onclick="closeConvList()"><i class="fa-solid fa-xmark"></i></button>
                    </div>
                    <div class="conv-search">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="text" id="convSearch" placeholder="Search users..." oninput="filterConversations()">
                    </div>
                    <div id="convListItems"></div>
                </div>

                <div class="admin-chat-window" id="adminChatWindow">
                    <div class="admin-chat-empty" id="adminChatEmpty">
                        <i class="fa-solid fa-comments"></i>
                        <p>Select a user to start chatting</p>
                        <button onclick="openConvList()" style="margin-top:4px;background:var(--purple);color:#fff;border:none;border-radius:8px;padding:9px 20px;cursor:pointer;font-size:13px;font-weight:600;display:flex;align-items:center;gap:7px;">
                            <i class="fa-solid fa-users"></i> Select User
                        </button>
                    </div>
                    <div class="admin-chat-active hidden" id="adminChatActive">
                        <div class="admin-chat-header">
                            <button onclick="openConvList()" style="background:var(--bg3);border:1px solid var(--border);color:var(--text2);border-radius:8px;padding:7px 12px;cursor:pointer;font-size:12px;font-weight:500;display:flex;align-items:center;gap:6px;transition:all 0.2s;flex-shrink:0;" onmouseover="this.style.borderColor='var(--purple)';this.style.color='var(--text)'" onmouseout="this.style.borderColor='var(--border)';this.style.color='var(--text2)'">
                                <i class="fa-solid fa-users"></i> Users
                            </button>
                            <img id="activeChatAvatar" src="assets/img/default-avatar.png">
                            <div>
                                <div id="activeChatName" style="font-weight:600;"></div>
                                <div id="activeChatStatus" style="font-size:12px;color:var(--green);">Online</div>
                            </div>
                        </div>
                        <div class="admin-chat-messages" id="adminChatMessages"></div>
                        <div class="admin-chat-input">
                            <div id="adminFilePreviewWrap" class="file-preview hidden">
                                <div class="file-preview-inner">
                                    <img id="adminSendPreviewImg" src="" class="hidden">
                                    <div id="adminSendPreviewInfo" class="file-info-preview hidden">
                                        <i class="fa-solid fa-file"></i>
                                        <span id="adminSendPreviewName"></span>
                                    </div>
                                    <button onclick="clearAdminSendFile()" class="remove-file"><i class="fa-solid fa-xmark"></i></button>
                                </div>
                            </div>
                            <div class="input-box">
                                <button class="attach-btn" onclick="document.getElementById('adminSendFile').click()">
                                    <i class="fa-solid fa-paperclip"></i>
                                </button>
                                <input type="file" id="adminSendFile" class="hidden" onchange="handleAdminSendFile(this)" accept="image/*,.pdf,.txt,.doc,.docx,.mp4,.mp3,.zip,.csv">
                                <textarea id="adminChatInput" placeholder="Type a message..." rows="1"
                                    onkeydown="if(event.keyCode===13&&!event.shiftKey){event.preventDefault();adminSendMessage();}"
                                    oninput="this.style.height='auto';this.style.height=Math.min(this.scrollHeight,120)+'px'"></textarea>
                                <button class="send-btn" onclick="adminSendMessage()">
                                    <i class="fa-solid fa-paper-plane"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </main>
</div>

<!-- Edit User Modal -->
<div id="editUserModal" class="modal hidden">
    <div class="modal-overlay" onclick="closeEditUser()"></div>
    <div class="modal-content small-modal">
        <div class="modal-header">
            <h3><i class="fa-solid fa-user-pen"></i> Edit User</h3>
            <button onclick="closeEditUser()"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="modal-body">
            <input type="hidden" id="editUserId">
            <div class="form-group" style="margin-bottom:12px;">
                <label>Nickname</label>
                <input type="text" id="editNickname" placeholder="Optional nickname">
            </div>
            <div class="form-group" style="margin-bottom:12px;">
                <label>Chat Limit</label>
                <input type="number" id="editChatLimit" min="1">
            </div>
            <div class="form-group" style="margin-bottom:12px;">
                <label>Personal Note (visible to AI)</label>
                <textarea id="editNote" rows="3" placeholder="Private note about this user..."></textarea>
            </div>
            <div style="display:flex; gap:10px; margin-bottom:12px;">
                <label style="display:flex;align-items:center;gap:6px;font-size:13px;cursor:pointer;">
                    <input type="checkbox" id="editUnlimited" style="accent-color:var(--purple);"> Unlimited
                </label>
                <label style="display:flex;align-items:center;gap:6px;font-size:13px;cursor:pointer;">
                    <input type="checkbox" id="editBlocked" style="accent-color:var(--red);"> Blocked
                </label>
            </div>
            <div class="modal-actions">
                <button class="btn-primary" onclick="saveUserEdit()" style="flex:1;justify-content:center;">
                    <i class="fa-solid fa-check"></i> Save Changes
                </button>
                <button class="btn-danger" onclick="deleteUserConfirm()">
                    <i class="fa-solid fa-trash"></i> Delete
                </button>
            </div>
        </div>
    </div>
</div>

<script src="assets/js/admin.js?v=<?php echo time(); ?>"></script>
<script>
function showTab(name, btn) {
    document.querySelectorAll('.admin-tab').forEach(t => t.classList.add('hidden'));
    document.querySelectorAll('.admin-nav-btn').forEach(b => b.classList.remove('active'));
    document.getElementById('tab-' + name).classList.remove('hidden');
    if (btn) btn.classList.add('active');
    const titles = { dashboard: 'Dashboard', users: 'Users', requests: 'Permission Requests', rules: 'AI Rules', messages: 'Messages' };
    document.getElementById('tabTitle').innerText = titles[name] || name;
    if (name === 'users')    loadUsers();
    if (name === 'requests') loadPermissionRequests();
    if (name === 'rules')    loadRules();
    if (name === 'messages') { loadConversations(); openConvList(); }
}

function toggleAdminSidebar() {
    document.getElementById('adminSidebar').classList.toggle('open');
}

// Edit User Modal
function promptUserUpdate(id, nickname, limit, unlimited, blocked, note) {
    document.getElementById('editUserId').value    = id;
    document.getElementById('editNickname').value  = nickname || '';
    document.getElementById('editChatLimit').value = limit;
    document.getElementById('editNote').value      = note || '';
    document.getElementById('editUnlimited').checked = parseInt(unlimited) === 1;
    document.getElementById('editBlocked').checked   = parseInt(blocked) === 1;
    document.getElementById('editUserModal').classList.remove('hidden');
}

function closeEditUser() {
    document.getElementById('editUserModal').classList.add('hidden');
}

function saveUserEdit() {
    const id  = document.getElementById('editUserId').value;
    const fd  = new FormData();
    fd.append('action',       'update_user');
    fd.append('user_id',      id);
    fd.append('nickname',     document.getElementById('editNickname').value);
    fd.append('chat_limit',   document.getElementById('editChatLimit').value);
    fd.append('is_unlimited', document.getElementById('editUnlimited').checked ? 1 : 0);
    fd.append('is_blocked',   document.getElementById('editBlocked').checked   ? 1 : 0);
    fd.append('personal_note',document.getElementById('editNote').value);
    fetch('admin.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(() => { closeEditUser(); loadUsers(); loadStats(); });
}

function deleteUserConfirm() {
    const id = document.getElementById('editUserId').value;
    if (!confirm('Delete this user permanently?')) return;
    fetch('admin.php', { method: 'POST', body: new URLSearchParams({ action: 'delete_user', user_id: id }) })
        .then(() => { closeEditUser(); loadUsers(); loadStats(); });
}

// Responsive
function checkResponsive() {
    const isMobile = window.innerWidth <= 768;
    document.querySelector('.menu-btn').style.display    = isMobile ? 'flex' : 'none';
    document.querySelector('.sidebar-close').style.display = isMobile ? 'flex' : 'none';
}
checkResponsive();
window.addEventListener('resize', checkResponsive);
</script>
</body>
</html>
