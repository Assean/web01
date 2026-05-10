# FunTech 社群網站 - 安裝說明

## 環境需求
- XAMPP（Apache + PHP 8.0+ + MySQL/MariaDB）
- 瀏覽器（Chrome / Firefox / Edge）

---

## 安裝步驟

### 1. 複製網站資料夾
將整個 `web01/` 資料夾複製至 XAMPP 的網站根目錄：
```
C:/xampp/htdocs/web01/
```

### 2. 建立資料庫與使用者
開啟 phpMyAdmin（http://localhost/phpmyadmin）或使用 MySQL CLI：

```sql
-- 建立資料庫使用者
CREATE USER 'web01'@'localhost' IDENTIFIED BY '1234';

-- 建立資料庫
CREATE DATABASE web01_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- 授予權限
GRANT ALL PRIVILEGES ON web01_db.* TO 'web01'@'localhost';
FLUSH PRIVILEGES;
```

### 3. 匯入資料表
在 phpMyAdmin 選擇 `web01_db` 資料庫，然後匯入 `database.sql`：
```
http://localhost/phpmyadmin
→ 選擇 web01_db
→ 匯入 → 選擇 database.sql → 執行
```

或使用 CLI：
```bash
mysql -u web01 -p1234 web01_db < database.sql
```

### 4. 確認目錄權限
確保以下目錄可寫入（供頭像上傳使用）：
```
web01/uploads/avatars/
```

### 5. 開啟網站
```
http://localhost/web01/
```

---

## 帳號設定（依規格）

| 項目         | 設定值     |
|-------------|----------|
| 網頁管理帳號  | admin    |
| 網頁管理密碼  | 1234     |
| 資料庫使用者  | web01    |
| 資料庫密碼    | 1234     |
| 資料庫名稱    | web01_db |

---

## 網站頁面說明

| 頁面             | 路徑                   | 說明                        |
|----------------|----------------------|---------------------------|
| 首頁            | `/index.php`          | 文章列表 + 通知公告           |
| 登入            | `/login.php`          | 使用者登入                  |
| 註冊            | `/register.php`       | 新帳號註冊                  |
| 個人頁面        | `/profile.php?id=N`   | 個人資訊、文章、好友互動       |
| 文章內容        | `/article.php?id=N`   | 文章詳細頁                  |
| 好友            | `/friends.php`        | 好友管理（需登入）            |
| 遊戲列表        | `/games.php`          | 遊戲大廳                    |
| 遊戲內容        | `/game_play.php?id=N` | 遊戲 + 排行榜               |
| Web API        | `/webapi.php`         | RESTful JSON API           |

---

## Web API 端點

| 端點                            | 說明         |
|-------------------------------|------------|
| `GET /webapi.php?endpoint=articles`        | 文章列表 |
| `GET /webapi.php?endpoint=articles&id=N`   | 單篇文章 |
| `GET /webapi.php?endpoint=users`           | 使用者列表 |
| `GET /webapi.php?endpoint=users&id=N`      | 單一使用者 |
| `GET /webapi.php?endpoint=notifications`   | 通知列表 |
| `GET /webapi.php?endpoint=games`           | 遊戲列表 |
| `GET /webapi.php?endpoint=games&id=N`      | 單一遊戲 |

---

## 檔案結構

```
web01/
├── index.php           # 首頁
├── login.php           # 登入
├── logout.php          # 登出
├── register.php        # 註冊
├── profile.php         # 個人頁面
├── article.php         # 文章內容頁
├── friends.php         # 好友頁面
├── games.php           # 遊戲列表
├── game_play.php       # 遊戲內容頁
├── api.php             # 個人頁面 API（頭像/簡介/文章）
├── friend_api.php      # 好友系統 API
├── webapi.php          # Web API（項目5）
├── config.php          # 資料庫設定
├── session.php         # Session 管理
├── database.sql        # 資料庫建立腳本
├── css/
│   └── style.css       # 全站樣式表
├── js/
│   ├── profile.js      # 個人頁面 JS
│   └── friends.js      # 好友頁面 JS
├── images/
│   ├── logo.png        # FunTech Logo
│   ├── default-avatar.png
│   ├── game-default.png
│   └── games/          # 遊戲封面圖
├── uploads/
│   └── avatars/        # 使用者上傳頭像
└── games/
    ├── 1/              # 打磚塊
    │   ├── game.json
    │   ├── index.html
    │   └── api/pull_score.php
    ├── 2/              # 數字記憶王
    │   ├── game.json
    │   ├── index.html
    │   └── api/pull_score.php
    └── 3/              # 快速點擊
        ├── game.json
        ├── index.html
        └── api/pull_score.php
```
