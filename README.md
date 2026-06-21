# 🤖 Aastik AI — Your Intelligent Companion

<div align="center">

![Aastik AI Banner](https://img.shields.io/badge/Aastik_AI-The_Future-8b5cf6?style=for-the-badge&logo=google&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.0+-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-5.7+-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![Gemini](https://img.shields.io/badge/Gemini_AI-Powered-4285F4?style=for-the-badge&logo=google&logoColor=white)
![License](https://img.shields.io/badge/License-MIT-10b981?style=for-the-badge)

**A full-featured AI chat web app powered by Google Gemini — with admin controls, real-time friend messaging, photo sharing, and image generation.**

[✨ Features](#-features) • [🚀 Quick Start](#-quick-start) • [📸 Screenshots](#-screenshots) • [🗄️ Database](#️-database-setup) • [⚙️ Configuration](#️-configuration)

</div>

---

## ✨ Features

### 🧠 AI Chat
- Powered by **Google Gemini 1.5 Flash** — fast, smart, context-aware responses
- Full **conversation history** — AI remembers your chat context
- **Markdown rendering** — bold, italic, headers, bullet lists
- **Syntax-highlighted code blocks** with one-click copy (via Prism.js)
- **Image analysis** — attach an image and ask the AI about it
- **AI image generation** — just ask to "generate/draw/create an image of..."
- **Image editing** — edit AI-generated or uploaded images with filters (brightness, contrast, saturation, blur, grayscale, sepia, invert)

### 👥 Friends & Social
- **Search users** by username and send friend requests
- **Friend request system** — accept or reject incoming requests
- **Real-time DM chat** with friends — polls every 3 seconds for new messages
- **Friend selector toggler** — dropdown to switch between friend conversations
- **File & image sharing** in DMs — supports images, PDFs, docs, and more
- **Photo gallery** — upload photos to your profile, view friends' photos
- **Unread message badges** on Friends and Admin buttons

### 🛡️ Admin Panel
- **Full user management** — view all users, usage stats, block/unblock
- **Chat limit controls** — set per-user chat limits or grant unlimited access
- **Real-time chat with users** — admin can message any user directly
- **Permission request system** — users can request more chats, admin approves/rejects
- **Custom AI rules engine** — set keyword triggers with custom AI responses
- **Nickname & personal notes** per user — AI addresses users by nickname
- **User chat history viewer** — admin can read any user's AI chat logs
- **Live conversation list** — see all active user conversations with unread counts

### 🎨 UI / UX
- **Dark & Light mode** with smooth toggle
- **Fully responsive** — works on mobile, tablet, and desktop
- **Animated backgrounds** — floating orbs and particle effects
- **Glassmorphism design** — blur, gradients, and depth
- **Safe area support** — proper padding for iPhone notch/home bar
- **Avatar upload** — users can set their own profile photo

### 🔒 Security
- Password hashing with `password_hash()`
- Session-based authentication
- File upload validation (type + size limits)
- SQL injection prevention via prepared statements
- Admin role protection on all admin endpoints

---

## 🚀 Quick Start

### Prerequisites
- **XAMPP** (or any PHP + MySQL stack)
- PHP 8.0+
- MySQL 5.7+
- cURL enabled in PHP

### 1. Clone the repo
```bash
git clone https://github.com/AbhikSharma1/Aastik-AI-Chatbot.git
cd Aastik-AI-Chatbot
```

### 2. Move to your web root
```
c:\xampp\htdocs\a2r-ai\
```

### 3. Set up the database
Import the SQL schema into MySQL (see [Database Setup](#️-database-setup) below).

### 4. Configure the app
```bash
cp config.example.php config.php
```
Edit `config.php` and fill in:
- Your **MySQL credentials**
- Your **Gemini API key** (get one free at [aistudio.google.com](https://aistudio.google.com/app/apikey))

### 5. Start XAMPP
Start **Apache** and **MySQL** in XAMPP Control Panel, then open:
```
http://localhost/a2r-ai
```

---

## 🗄️ Database Setup

Run this SQL in **phpMyAdmin** to create all required tables:

```sql
CREATE DATABASE IF NOT EXISTS ai_chatbot CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ai_chatbot;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  email VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('user','admin') DEFAULT 'user',
  avatar VARCHAR(255) DEFAULT NULL,
  nickname VARCHAR(50) DEFAULT NULL,
  personal_note TEXT DEFAULT NULL,
  chat_count INT DEFAULT 0,
  chat_limit INT DEFAULT 75,
  is_unlimited TINYINT(1) DEFAULT 0,
  is_blocked TINYINT(1) DEFAULT 0,
  permission_requested TINYINT(1) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE chats (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  role ENUM('user','assistant') NOT NULL,
  message TEXT,
  file_path VARCHAR(255) DEFAULT NULL,
  file_type VARCHAR(50) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE admin_messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  sender ENUM('user','admin') NOT NULL,
  message TEXT,
  file_path VARCHAR(255) DEFAULT NULL,
  file_type VARCHAR(50) DEFAULT NULL,
  is_read TINYINT(1) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE permission_requests (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  message TEXT,
  status ENUM('pending','approved','rejected') DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE admin_rules (
  id INT AUTO_INCREMENT PRIMARY KEY,
  rule_type ENUM('keyword','phrase') DEFAULT 'keyword',
  trigger_text TEXT NOT NULL,
  response_text TEXT NOT NULL,
  is_active TINYINT(1) DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE friendships (
  id INT AUTO_INCREMENT PRIMARY KEY,
  sender_id INT NOT NULL,
  receiver_id INT NOT NULL,
  status ENUM('pending','accepted','rejected') DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE user_messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  sender_id INT NOT NULL,
  receiver_id INT NOT NULL,
  message TEXT,
  file_path VARCHAR(255) DEFAULT NULL,
  file_type VARCHAR(50) DEFAULT NULL,
  is_read TINYINT(1) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE photos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  file_path VARCHAR(255) NOT NULL,
  caption VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Create default admin account (password: admin123)
INSERT INTO users (username, email, password, role, is_unlimited)
VALUES ('admin', 'admin@aastik.ai', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 1);
```

> **Default admin login:**
> - Email: `admin@aastik.ai`
> - Password: `admin123`
> ⚠️ Change the password after first login!

---

## ⚙️ Configuration

Edit `config.php`:

```php
// Database
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'ai_chatbot');

// Gemini API — get free key at https://aistudio.google.com/app/apikey
define('GEMINI_API_KEY', 'YOUR_KEY_HERE');

// Default chat limit per new user
define('DEFAULT_CHAT_LIMIT', 75);
```

---

## 📁 Project Structure

```
a2r-ai/
├── index.php           # Main app (auth + chat UI)
├── chat.php            # AI chat API (Gemini, history, admin chat)
├── auth.php            # Login / signup / session check
├── friends.php         # Friends, DMs, photos API
├── admin.php           # Admin panel API
├── admin-panel.php     # Admin panel UI
├── config.php          # DB + API config (not in repo)
├── config.example.php  # Config template
├── assets/
│   ├── css/
│   │   ├── style.css   # Main stylesheet
│   │   └── admin.css   # Admin panel styles
│   ├── js/
│   │   ├── app.js      # Main frontend logic
│   │   └── admin.js    # Admin panel logic
│   └── img/
│       └── default-avatar.png
└── uploads/            # User uploaded files (not in repo)
    └── .htaccess       # Protects direct PHP execution
```

---

## 🔑 API Endpoints

### Chat (`chat.php`)
| Action | Method | Description |
|--------|--------|-------------|
| `send` | POST | Send message to AI |
| `history` | GET | Get chat history |
| `clear` | POST | Clear chat history |
| `get_user_info` | GET | Get current user info |
| `upload_avatar` | POST | Upload profile photo |
| `admin_chat_send` | POST | Send message to admin |
| `admin_chat_history` | GET | Get admin chat history |
| `request_permission` | POST | Request more chat limit |

### Friends (`friends.php`)
| Action | Method | Description |
|--------|--------|-------------|
| `search_users` | GET | Search users by username |
| `send_request` | POST | Send friend request |
| `respond_request` | POST | Accept / reject request |
| `get_friends` | GET | Get friends list |
| `get_requests` | GET | Get pending requests |
| `send_dm` | POST | Send DM to friend |
| `get_dm` | GET | Get DM history |
| `upload_photo` | POST | Upload to photo gallery |
| `get_my_photos` | GET | Get own photos |

---

## 🛠️ Tech Stack

| Layer | Technology |
|-------|-----------|
| Frontend | HTML5, CSS3, Vanilla JavaScript |
| Backend | PHP 8.0+ |
| Database | MySQL |
| AI | Google Gemini 1.5 Flash |
| Icons | Font Awesome 6.5 |
| Fonts | Inter, JetBrains Mono |
| Syntax highlighting | Prism.js |

---

## 👨‍💻 Developer

Built with ❤️ by **Abhik Sharma**

[![Website](https://img.shields.io/badge/Website-abhik.kshitizproducts.cloud-8b5cf6?style=flat-square)](https://abhik.kshitizproducts.cloud)
[![GitHub](https://img.shields.io/badge/GitHub-AbhikSharma1-181717?style=flat-square&logo=github)](https://github.com/AbhikSharma1)

---

## 📄 License

This project is licensed under the **MIT License** — feel free to use, modify, and distribute.

---

<div align="center">
  <strong>⭐ If you find this useful, please star the repo!</strong>
</div>
