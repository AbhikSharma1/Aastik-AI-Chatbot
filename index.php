<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
<title>Aastik AI — Your Intelligent Companion</title>
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/themes/prism-tomorrow.min.css">
</head>
<body>

<canvas id="particleCanvas" class="particle-canvas"></canvas>
<div id="sidebarBackdrop" class="sidebar-backdrop" onclick="toggleSidebar()"></div>

<div id="authScreen" class="auth-screen">
  <div class="auth-bg">
    <div class="auth-orb orb1"></div>
    <div class="auth-orb orb2"></div>
    <div class="auth-orb orb3"></div>
    <div class="auth-grid"></div>
  </div>
  <div class="auth-container">
    <div class="auth-logo">
      <div class="logo-icon" id="authLogoIcon">
        <svg width="38" height="38" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg"><defs><linearGradient id="g1" x1="0%" y1="0%" x2="100%" y2="100%"><stop offset="0%" style="stop-color:#a78bfa"/><stop offset="100%" style="stop-color:#3b82f6"/></linearGradient></defs><circle cx="50" cy="50" r="48" fill="url(#g1)"/><rect x="30" y="18" width="40" height="36" rx="8" fill="#fff" opacity=".15"/><rect x="30" y="18" width="40" height="10" rx="8" fill="#fff" opacity=".3"/><rect x="33" y="32" width="13" height="6" rx="3" fill="#00EAFF" opacity=".9"/><rect x="54" y="32" width="13" height="6" rx="3" fill="#00EAFF" opacity=".9"/><rect x="46" y="28" width="8" height="14" rx="3" fill="#fff" opacity=".2"/><rect x="36" y="46" width="28" height="6" rx="3" fill="#fff" opacity=".25"/><rect x="22" y="56" width="56" height="28" rx="6" fill="#fff" opacity=".12"/><circle cx="50" cy="68" r="8" fill="#fff" opacity=".2"/><circle cx="50" cy="68" r="4" fill="#00EAFF" opacity=".9"/></svg>
      </div>
      <h1>Aastik <span>AI</span></h1>
      <p>Next-generation intelligent companion</p>
      <div class="auth-badges">
        <span><i class="fa-solid fa-bolt"></i> Fast</span>
        <span><i class="fa-solid fa-shield-halved"></i> Secure</span>
        <span><i class="fa-solid fa-brain"></i> Smart</span>
      </div>
    </div>
    <div class="auth-card">
      <div class="auth-tabs">
        <button class="auth-tab active" id="tab-login" onclick="switchTab('login')">
          <i class="fa-solid fa-right-to-bracket"></i> Login
        </button>
        <button class="auth-tab" id="tab-signup" onclick="switchTab('signup')">
          <i class="fa-solid fa-user-plus"></i> Sign Up
        </button>
      </div>
      
      <form id="loginForm" class="auth-form" onsubmit="event.preventDefault(); handleAuthSubmit('login');">
        <div class="input-group">
          <i class="fa-solid fa-envelope"></i>
          <input type="email" id="loginEmail" placeholder="Email address" required autocomplete="email">
        </div>
        <div class="input-group">
          <i class="fa-solid fa-lock"></i>
          <input type="password" id="loginPassword" placeholder="Password" required autocomplete="current-password">
          <button type="button" class="toggle-pass" onclick="togglePass('loginPassword')"><i class="fa-solid fa-eye"></i></button>
        </div>
        <button type="submit" class="btn-primary">
          <span>Login</span><i class="fa-solid fa-arrow-right"></i>
          <div class="btn-shine"></div>
        </button>
        <div id="loginMsg" class="auth-msg"></div>
      </form>

      <form id="signupForm" class="auth-form hidden" onsubmit="event.preventDefault(); handleAuthSubmit('signup');">
        <div class="input-group">
          <i class="fa-solid fa-user"></i>
          <input type="text" id="signupUsername" placeholder="Username" required autocomplete="username">
        </div>
        <div class="input-group">
          <i class="fa-solid fa-envelope"></i>
          <input type="email" id="signupEmail" placeholder="Email address" required autocomplete="email">
        </div>
        <div class="input-group">
          <i class="fa-solid fa-lock"></i>
          <input type="password" id="signupPassword" placeholder="Password (min 6 chars)" required autocomplete="new-password">
          <button type="button" class="toggle-pass" onclick="togglePass('signupPassword')"><i class="fa-solid fa-eye"></i></button>
        </div>
        <button type="submit" class="btn-primary">
          <span>Create Account</span><i class="fa-solid fa-user-plus"></i>
          <div class="btn-shine"></div>
        </button>
        <div id="signupMsg" class="auth-msg"></div>
      </form>
    </div>
  </div>
</div>

<div id="chatScreen" class="chat-screen hidden">

  <aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
      <div class="sidebar-logo">
        <div class="logo-icon-sm" id="sidebarLogoIcon">
        <svg width="20" height="20" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg"><defs><linearGradient id="g2" x1="0%" y1="0%" x2="100%" y2="100%"><stop offset="0%" style="stop-color:#a78bfa"/><stop offset="100%" style="stop-color:#3b82f6"/></linearGradient></defs><circle cx="50" cy="50" r="48" fill="url(#g2)"/><rect x="30" y="18" width="40" height="36" rx="8" fill="#fff" opacity=".15"/><rect x="30" y="18" width="40" height="10" rx="8" fill="#fff" opacity=".3"/><rect x="33" y="32" width="13" height="6" rx="3" fill="#00EAFF" opacity=".9"/><rect x="54" y="32" width="13" height="6" rx="3" fill="#00EAFF" opacity=".9"/><rect x="36" y="46" width="28" height="6" rx="3" fill="#fff" opacity=".25"/><circle cx="50" cy="68" r="8" fill="#fff" opacity=".2"/><circle cx="50" cy="68" r="4" fill="#00EAFF" opacity=".9"/></svg>
      </div>
        <span>Aastik <b>AI</b></span>
      </div>
      <button class="sidebar-close" onclick="toggleSidebar()"><i class="fa-solid fa-xmark"></i></button>
    </div>

    <div class="user-profile-card">
      <div class="avatar-wrap" onclick="document.getElementById('avatarInput').click()">
        <img id="sidebarAvatar" src="assets/img/default-avatar.png" alt="Avatar" onerror="this.src='assets/img/default-avatar.png'">
        <div class="avatar-overlay"><i class="fa-solid fa-camera"></i></div>
        <div class="avatar-ring"></div>
      </div>
      <input type="file" id="avatarInput" accept="image/*" class="hidden" onchange="uploadAvatar(this)">
      <div class="user-info">
        <h3 id="sidebarUsername">User</h3>
        <span id="sidebarNickname" class="nickname-badge hidden"></span>
      </div>
    </div>

    <div class="chat-usage">
      <div class="usage-header">
        <span><i class="fa-solid fa-chart-bar"></i> Chat Usage</span>
        <span id="usageText">0 / 75</span>
      </div>
      <div class="usage-bar">
        <div class="usage-fill" id="usageFill">
          <div class="usage-glow"></div>
        </div>
      </div>
      <p id="usageNote" class="usage-note"></p>
    </div>

    <nav class="sidebar-nav">
      <button class="nav-btn active" id="btnNewChat" onclick="newChat(this)">
        <i class="fa-solid fa-plus"></i> New Chat
      </button>
      <button class="nav-btn" onclick="clearChat()">
        <i class="fa-solid fa-trash"></i> Clear History
      </button>
      <button class="nav-btn" id="adminPanelBtn" onclick="window.location.href='admin-panel.php'" style="display:none">
        <i class="fa-solid fa-shield-halved"></i> Admin Panel
      </button>
      <button class="nav-btn" onclick="switchChatMode('friends')">
        <i class="fa-solid fa-user-group"></i> Friends
        <span class="unread-dot hidden" id="friendsUnreadDot"></span>
      </button>
      <button class="nav-btn" onclick="switchChatMode('photos')">
        <i class="fa-solid fa-images"></i> My Photos
      </button>
    </nav>

    <div class="theme-toggle-wrap">
      <div class="theme-toggle-label">
        <i id="themeIcon" class="fa-solid fa-moon"></i>
        <span id="themeText">Dark Mode</span>
      </div>
      <label class="theme-switch">
        <input type="checkbox" id="themeToggle">
        <span class="theme-slider"></span>
      </label>
    </div>

    <div class="sidebar-footer">
      <button class="btn-logout" onclick="logout()">
        <i class="fa-solid fa-right-from-bracket"></i> Logout
      </button>
    </div>
  </aside>

  <main class="chat-main">
    <div class="chat-bg">
      <div class="chat-orb co1"></div>
      <div class="chat-orb co2"></div>
      <div class="chat-orb co3"></div>
      <div class="chat-orb co4"></div>
    </div>
    <header class="chat-header">
      <button class="menu-btn" onclick="toggleSidebar()"><i class="fa-solid fa-bars"></i></button>
      <div class="header-title">
        <div class="ai-status-wrap">
          <div class="ai-status-dot"></div>
          <div class="ai-status-ring"></div>
        </div>
        <span>Aastik AI</span>
        <span class="header-model-badge">'The Future'</span>
      </div>
      <div class="header-actions">
        <button class="icon-btn" onclick="clearChat()" title="Clear chat"><i class="fa-solid fa-trash"></i></button>
        <button class="icon-btn theme-btn-header" onclick="toggleThemeBtn()" title="Toggle theme">
          <i class="fa-solid fa-circle-half-stroke"></i>
        </button>
      </div>
    </header>

    <!-- Chat Mode Toggle -->
    <div class="chat-mode-toggle" id="chatModeToggle">
      <button class="mode-btn active" id="modeAI" onclick="switchChatMode('ai')">
        <i class="fa-solid fa-robot"></i> AI Chat
      </button>
      <button class="mode-btn" id="modeAdmin" onclick="switchChatMode('admin')">
        <i class="fa-solid fa-headset"></i> Admin
        <span class="unread-dot hidden" id="adminUnreadDot"></span>
      </button>
      <button class="mode-btn" id="modeFriends" onclick="switchChatMode('friends')">
        <i class="fa-solid fa-user-group"></i> Friends
        <span class="unread-dot hidden" id="friendsUnreadDotHeader"></span>
      </button>
    </div>

    <!-- AI Chat -->
    <div id="aiChatPane" style="display:flex;flex-direction:column;flex:1;overflow:hidden;">
    <div class="messages-container" id="messagesContainer">
      <div class="welcome-screen" id="welcomeScreen">
        <div class="welcome-animation">
          <div class="welcome-orb"></div>
          <div class="welcome-icon" id="welcomeIcon">
            <svg width="52" height="52" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg"><defs><linearGradient id="g3" x1="0%" y1="0%" x2="100%" y2="100%"><stop offset="0%" style="stop-color:#a78bfa"/><stop offset="100%" style="stop-color:#3b82f6"/></linearGradient></defs><circle cx="50" cy="50" r="48" fill="url(#g3)"/><rect x="30" y="18" width="40" height="36" rx="8" fill="#fff" opacity=".15"/><rect x="30" y="18" width="40" height="10" rx="8" fill="#fff" opacity=".3"/><rect x="33" y="32" width="13" height="6" rx="3" fill="#00EAFF" opacity=".9"/><rect x="54" y="32" width="13" height="6" rx="3" fill="#00EAFF" opacity=".9"/><rect x="46" y="28" width="8" height="14" rx="3" fill="#fff" opacity=".2"/><rect x="36" y="46" width="28" height="6" rx="3" fill="#fff" opacity=".25"/><rect x="22" y="56" width="56" height="28" rx="6" fill="#fff" opacity=".12"/><circle cx="50" cy="68" r="8" fill="#fff" opacity=".2"/><circle cx="50" cy="68" r="4" fill="#00EAFF" opacity=".9"/></svg>
          </div>
        </div>
        <h2>Hello! I'm <span>Aastik AI</span></h2>
        <p>Powered by A2R WarZone · Ask me anything</p>
        <div class="suggestion-chips">
          <button onclick="sendSuggestion('Write a Python function to sort a list')">
            <i class="fa-solid fa-code"></i> Write Python code
          </button>
          <button onclick="sendSuggestion('Help me write a creative story')">
            <i class="fa-solid fa-pen-nib"></i> Write a story
          </button>
          <button onclick="sendSuggestion('Explain machine learning simply')">
            <i class="fa-solid fa-brain"></i> Explain ML
          </button>
          <button onclick="sendSuggestion('Give me a motivational quote')">
            <i class="fa-solid fa-star"></i> Motivate me
          </button>
          <button onclick="sendSuggestion('How do I center a div in CSS?')">
            <i class="fa-brands fa-css3-alt"></i> CSS help
          </button>
          <button onclick="sendSuggestion('What are the latest AI trends?')">
            <i class="fa-solid fa-rocket"></i> AI trends
          </button>
        </div>
      </div>
      <div id="messagesList"></div>
    </div>

    </div><!-- end aiChatPane -->

    <!-- Admin Chat Pane -->
    <div id="adminChatPane" style="display:none;flex-direction:column;flex:1;overflow:hidden;">
      <div class="messages-container" id="adminMessagesContainer">
        <div class="welcome-screen" id="adminWelcomeScreen">
          <div class="welcome-animation">
            <div class="welcome-orb"></div>
            <div class="welcome-icon"><i class="fa-solid fa-headset"></i></div>
          </div>
          <h2>Chat with <span>Admin</span></h2>
          <p>Send a message and the admin will reply directly.</p>
        </div>
        <div id="adminMessagesList"></div>
      </div>
      <div class="input-area">
        <div id="adminFilePreview" class="file-preview hidden">
          <div class="file-preview-inner">
            <img id="adminFilePreviewImg" src="" alt="" class="hidden">
            <div id="adminFilePreviewInfo" class="file-info-preview hidden">
              <i class="fa-solid fa-file"></i>
              <span id="adminFilePreviewName"></span>
            </div>
            <button onclick="removeAdminFile()" class="remove-file"><i class="fa-solid fa-xmark"></i></button>
          </div>
        </div>
        <div class="input-box">
          <button class="attach-btn" onclick="document.getElementById('adminFileInput').click()">
            <i class="fa-solid fa-paperclip"></i>
          </button>
          <input type="file" id="adminFileInput" class="hidden" onchange="handleAdminFileSelect(this)" accept="image/*,.pdf,.txt,.doc,.docx,.mp4,.mp3,.zip,.csv">
          <textarea id="adminMessageInput" placeholder="Message admin..." rows="1"
            onkeydown="if(event.keyCode===13&&!event.shiftKey){event.preventDefault();sendAdminChatMessage();}"
            oninput="autoResize(this)"></textarea>
          <button class="send-btn" onclick="sendAdminChatMessage()">
            <i class="fa-solid fa-paper-plane"></i>
          </button>
        </div>
        <p class="input-note"><i class="fa-solid fa-circle-info"></i> Messages go directly to the admin</p>
      </div>
    </div><!-- end adminChatPane -->

    <!-- Friends Pane -->
    <div id="friendsPane" style="display:none;flex-direction:column;flex:1;overflow:hidden;">
      <div style="display:flex;gap:8px;padding:10px 12px;border-bottom:1px solid var(--border);flex-wrap:wrap;">
        <button class="mode-btn active" id="friendsTabPeople" onclick="switchFriendsTab('people')"><i class="fa-solid fa-users"></i> People</button>
        <button class="mode-btn" id="friendsTabRequests" onclick="switchFriendsTab('requests')"><i class="fa-solid fa-bell"></i> Requests <span class="unread-dot hidden" id="reqDot"></span></button>
        <button class="mode-btn" id="friendsTabDMs" onclick="switchFriendsTab('dms')"><i class="fa-solid fa-comments"></i> Messages</button>
      </div>

      <!-- People sub-tab -->
      <div id="friendsTabPeoplePane" style="display:flex;flex-direction:column;flex:1;overflow-y:auto;padding:12px;">
        <div style="display:flex;gap:8px;margin-bottom:12px;">
          <input id="friendSearchInput" type="text" placeholder="Search users by username..." style="flex:1;padding:8px 12px;border-radius:8px;border:1px solid var(--border);background:var(--input-bg);color:var(--text);outline:none;" oninput="searchUsers()">
        </div>
        <div id="friendSearchResults"></div>
        <h4 style="margin:12px 0 8px;color:var(--text2);font-size:13px;"><i class="fa-solid fa-user-check"></i> My Friends</h4>
        <div id="friendsList"></div>
      </div>

      <!-- Requests sub-tab -->
      <div id="friendsTabRequestsPane" style="display:none;flex-direction:column;flex:1;overflow-y:auto;padding:12px;">
        <div id="friendRequestsList"></div>
      </div>

      <!-- DMs sub-tab -->
      <div id="friendsTabDMsPane" style="display:none;flex:1;overflow:hidden;flex-direction:column;min-height:0;position:relative;">

        <!-- Friend selector toggler -->
        <div id="dmFriendToggler" class="dm-friend-toggler">
          <button class="dm-toggler-btn" onclick="toggleDmDrawer()">
            <div id="dmTogglerContent" class="dm-toggler-inner">
              <i class="fa-solid fa-user-group"></i>
              <span id="dmTogglerLabel">Select a friend</span>
            </div>
            <i class="fa-solid fa-chevron-down" id="dmDrawerChevron"></i>
          </button>
          <!-- Dropdown drawer -->
          <div id="dmFriendDrawer" class="dm-friend-drawer hidden">
            <div id="dmDrawerList" class="dm-drawer-list"></div>
          </div>
        </div>

        <!-- Chat area -->
        <div id="dmChatWindow" style="flex:1;display:flex;flex-direction:column;overflow:hidden;min-height:0;">
          <div id="dmEmpty" class="dm-empty">
            <i class="fa-solid fa-comments"></i>
            <p>Select a friend above to start chatting</p>
          </div>
          <div id="dmActive" style="display:none;flex-direction:column;flex:1;overflow:hidden;">
            <div class="dm-chat-header">
              <img id="dmActiveFriendAvatar" src="assets/img/default-avatar.png">
              <span id="dmActiveFriendName"></span>
              <button onclick="openFriendPhotos()" class="dm-photos-btn"><i class="fa-solid fa-images"></i> Photos</button>
            </div>
            <div id="dmMessages"></div>
            <div class="input-area">
              <div id="dmFilePreview" class="file-preview hidden">
                <div class="file-preview-inner">
                  <img id="dmFilePreviewImg" src="" class="hidden">
                  <div id="dmFilePreviewInfo" class="file-info-preview hidden"><i class="fa-solid fa-file"></i><span id="dmFilePreviewName"></span></div>
                  <button onclick="removeDmFile()" class="remove-file"><i class="fa-solid fa-xmark"></i></button>
                </div>
              </div>
              <div class="input-box">
                <button class="attach-btn" onclick="document.getElementById('dmFileInput').click()"><i class="fa-solid fa-paperclip"></i></button>
                <input type="file" id="dmFileInput" class="hidden" onchange="handleDmFile(this)" accept="image/*,.pdf,.txt,.doc,.docx,.mp4,.mp3,.zip,.csv">
                <textarea id="dmInput" placeholder="Message..." rows="1" onkeydown="if(event.keyCode===13&&!event.shiftKey){event.preventDefault();sendDM();}" oninput="autoResize(this)"></textarea>
                <button class="send-btn" onclick="sendDM()"><i class="fa-solid fa-paper-plane"></i></button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div><!-- end friendsPane -->

    <!-- Photos Pane -->
    <div id="photosPane" style="display:none;flex-direction:column;flex:1;overflow:hidden;">
      <div style="padding:12px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:10px;">
        <span id="photosPaneTitle" style="font-weight:600;flex:1;"><i class="fa-solid fa-images"></i> My Photos</span>
        <button onclick="document.getElementById('photoUploadInput').click()" style="background:var(--purple);color:#fff;border:none;border-radius:8px;padding:6px 14px;cursor:pointer;font-size:13px;"><i class="fa-solid fa-plus"></i> Upload</button>
        <input type="file" id="photoUploadInput" class="hidden" accept="image/*" onchange="uploadPhoto(this)">
      </div>
      <div style="padding:8px 12px;display:none;" id="photoCaptionWrap">
        <input type="text" id="photoCaptionInput" placeholder="Add a caption (optional)" style="width:100%;padding:7px 10px;border-radius:8px;border:1px solid var(--border);background:var(--input-bg);color:var(--text);outline:none;font-size:13px;">
      </div>
      <div id="photosGrid" style="flex:1;overflow-y:auto;padding:12px;display:grid;grid-template-columns:repeat(auto-fill,minmax(120px,1fr));gap:10px;"></div>
    </div>

    <div id="limitBanner" class="limit-banner hidden">
      <i class="fa-solid fa-triangle-exclamation"></i>
      <span>Chat limit reached!</span>
      <button onclick="showPermissionModal()"><i class="fa-solid fa-key"></i> Request More</button>
    </div>

    <div class="input-area" id="aiInputArea">
      <div id="filePreview" class="file-preview hidden">
        <div class="file-preview-inner">
          <img id="filePreviewImg" src="" alt="" class="hidden">
          <div id="filePreviewInfo" class="file-info-preview hidden">
            <i class="fa-solid fa-file"></i>
            <span id="filePreviewName"></span>
          </div>
          <button onclick="removeFile()" class="remove-file"><i class="fa-solid fa-xmark"></i></button>
        </div>
      </div>
      <div class="input-box">
        <button class="attach-btn" onclick="document.getElementById('fileInput').click()" title="Attach file">
          <i class="fa-solid fa-paperclip"></i>
        </button>
        <input type="file" id="fileInput" class="hidden" onchange="handleFileSelect(this)" accept="image/*,.pdf,.txt,.doc,.docx,.mp4,.mp3,.zip,.csv">
        
        <textarea id="messageInput" placeholder="Message Aastik AI..." rows="1" onkeydown="if(event.keyCode===13 && !event.shiftKey){ event.preventDefault(); sendMessage(); }" oninput="autoResize(this)"></textarea>
        
        <button class="send-btn" id="sendBtn" onclick="sendMessage()">
          <i class="fa-solid fa-paper-plane"></i>
          <div class="send-ripple"></div>
        </button>
      </div>
      <p class="input-note"><i class="fa-solid fa-circle-info"></i> Aastik AI &middot; Developed by <a href="https://abhik.kshitizproducts.cloud" target="_blank" style="color:var(--purple);text-decoration:none;font-weight:500;">Abhik Sharma</a></p>
    </div>
  </main>
</div>

<div id="imageEditorModal" class="modal hidden">
  <div class="modal-overlay" onclick="closeImageEditor()"></div>
  <div class="modal-content editor-modal">
    <div class="modal-header">
      <h3><i class="fa-solid fa-wand-magic-sparkles"></i> Image Editor</h3>
      <button onclick="closeImageEditor()"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <div class="editor-body">
      <canvas id="editorCanvas"></canvas>
      <div class="editor-tools">
        <div class="tool-group"><label>Brightness</label><input type="range" id="brightness" min="-100" max="100" value="0" oninput="applyFilters()"></div>
        <div class="tool-group"><label>Contrast</label><input type="range" id="contrast" min="-100" max="100" value="0" oninput="applyFilters()"></div>
        <div class="tool-group"><label>Saturation</label><input type="range" id="saturation" min="-100" max="100" value="0" oninput="applyFilters()"></div>
        <div class="tool-group"><label>Blur</label><input type="range" id="blur" min="0" max="10" value="0" oninput="applyFilters()"></div>
        <div class="filter-btns">
          <button onclick="applyPreset('grayscale')">Grayscale</button>
          <button onclick="applyPreset('sepia')">Sepia</button>
          <button onclick="applyPreset('invert')">Invert</button>
          <button onclick="resetFilters()">Reset</button>
        </div>
        <button class="btn-primary" onclick="downloadEditedImage()"><i class="fa-solid fa-download"></i> Download</button>
      </div>
    </div>
  </div>
</div>

<div id="permissionModal" class="modal hidden">
  <div class="modal-overlay" onclick="closePermissionModal()"></div>
  <div class="modal-content small-modal">
    <div class="modal-header">
      <h3><i class="fa-solid fa-key"></i> Request More Chats</h3>
      <button onclick="closePermissionModal()"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <div class="modal-body">
      <p>You've used all your chats. Send a request to the admin for more.</p>
      <textarea id="permissionMsg" placeholder="Why do you need more chats? (optional)" rows="3"></textarea>
      <button class="btn-primary" onclick="submitPermissionRequest()">Send Request <i class="fa-solid fa-paper-plane"></i></button>
      <div id="permissionMsgResult" class="auth-msg"></div>
    </div>
  </div>
</div>

<div id="imageViewerModal" class="modal hidden">
  <div class="modal-overlay" onclick="closeImageViewer()"></div>
  <div class="modal-content viewer-modal">
    <button class="viewer-close" onclick="closeImageViewer()"><i class="fa-solid fa-xmark"></i></button>
    <img id="viewerImg" src="" alt="Image">
    <div class="viewer-actions">
      <button onclick="editViewedImage()"><i class="fa-solid fa-wand-magic-sparkles"></i> Edit</button>
      <a id="viewerDownload" href="" download><i class="fa-solid fa-download"></i> Download</a>
    </div>
  </div>
</div>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/themes/prism-tomorrow.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/prism.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/plugins/autoloader/prism-autoloader.min.js"></script>
<script>if(window.Prism) Prism.plugins.autoloader.languages_path = 'https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/components/';</script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/prism.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/plugins/autoloader/prism-autoloader.min.js"></script>
<script>if(window.Prism){Prism.plugins.autoloader.languages_path='https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/components/';}</script>
<script src="assets/js/app.js?v=<?php echo time(); ?>"></script>
</body>
</html>