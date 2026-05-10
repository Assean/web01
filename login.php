<?php
/**
 * FunTech 社群網站 - 登入頁面
 * 處理使用者登入功能
 */

require_once 'config.php';
require_once 'session.php';

// 如果已登入，導向首頁
if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';

// 處理登入表單提交
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if (!empty($username) && !empty($password)) {
        // 查詢使用者
        $stmt = $conn->prepare("SELECT id, username, password, avatar FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            
            // 驗證密碼
            if (password_verify($password, $user['password'])) {
                // 登入成功，設定 Session
                setUserSession($user['id'], $user['username'], $user['avatar']);
                
                // 導向首頁
                header('Location: index.php');
                exit;
            } else {
                $error = '帳號或密碼錯誤';
            }
        } else {
            $error = '帳號或密碼錯誤';
        }
        
        $stmt->close();
    } else {
        $error = '請輸入帳號和密碼';
    }
}
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>登入 - FunTech</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="bg-light">
    <div class="container">
        <div class="row justify-content-center align-items-center min-vh-100">
            <div class="col-md-5">
                <div class="card shadow">
                    <div class="card-body p-5">
                        <!-- Logo -->
                        <div class="text-center mb-4">
                            <h1 class="h3 fw-bold text-primary">FunTech</h1>
                            <p class="text-muted">歡迎回來！</p>
                        </div>

                        <!-- 錯誤訊息 -->
                        <?php if ($error): ?>
                            <div class="alert alert-danger" role="alert">
                                <?php echo htmlspecialchars($error); ?>
                            </div>
                        <?php endif; ?>

                        <!-- 登入表單 -->
                        <form method="POST" class="login-form">
                            <!-- 使用者帳號 -->
                            <div class="mb-3">
                                <label for="username" class="form-label">帳號</label>
                                <input type="text" 
                                       class="form-control username-input" 
                                       id="username" 
                                       name="username" 
                                       required
                                       autocomplete="username">
                            </div>

                            <!-- 使用者密碼 -->
                            <div class="mb-3">
                                <label for="password" class="form-label">密碼</label>
                                <input type="password" 
                                       class="form-control password-input" 
                                       id="password" 
                                       name="password" 
                                       required
                                       autocomplete="current-password">
                            </div>

                            <!-- 登入按鈕 -->
                            <button type="submit" class="btn btn-primary w-100 login-submit-button">
                                登入
                            </button>
                        </form>

                        <!-- 註冊連結 -->
                        <div class="text-center mt-3">
                            <p class="text-muted small">
                                還沒有帳號？
                                <a href="register.php" class="text-decoration-none">立即註冊</a>
                            </p>
                        </div>

                        <!-- 返回首頁 -->
                        <div class="text-center mt-2">
                            <a href="index.php" class="text-muted small text-decoration-none">
                                &larr; 返回首頁
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
