<?php
/**
 * FunTech 社群網站 - 註冊頁面
 * 處理新使用者註冊功能
 */

require_once 'config.php';
require_once 'session.php';

// 如果已登入，導向首頁
if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = false;

// 處理註冊表單提交
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';
    
    // 驗證欄位
    if (empty($username) || empty($email) || empty($password) || empty($passwordConfirm)) {
        $error = '所有欄位都必須填寫';
    } elseif ($password !== $passwordConfirm) {
        $error = '兩次輸入的密碼不一致';
    } elseif (strlen($password) < 4) {
        $error = '密碼長度至少需要4個字元';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = '電子郵件格式不正確';
    } else {
        // 檢查帳號是否已存在
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $error = '帳號或電子郵件已被使用';
        } else {
            // 建立新帳號
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $username, $email, $hashedPassword);
            
            if ($stmt->execute()) {
                $success = true;
                // 3秒後自動導向登入頁
                header("refresh:3;url=login.php");
            } else {
                $error = '註冊失敗，請稍後再試';
            }
        }
        
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>註冊 - FunTech</title>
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
                            <p class="text-muted">加入我們的社群！</p>
                        </div>

                        <!-- 成功訊息 -->
                        <?php if ($success): ?>
                            <div class="alert alert-success" role="alert">
                                註冊成功！即將導向登入頁面...
                            </div>
                        <?php endif; ?>

                        <!-- 錯誤訊息 -->
                        <?php if ($error): ?>
                            <div class="alert alert-danger" role="alert">
                                <?php echo htmlspecialchars($error); ?>
                            </div>
                        <?php endif; ?>

                        <!-- 註冊表單 -->
                        <?php if (!$success): ?>
                        <form method="POST" class="register-form">
                            <!-- 使用者帳號 -->
                            <div class="mb-3">
                                <label for="username" class="form-label">帳號</label>
                                <input type="text" 
                                       class="form-control username-input" 
                                       id="username" 
                                       name="username" 
                                       value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                                       required
                                       autocomplete="username">
                            </div>

                            <!-- 電子郵件 -->
                            <div class="mb-3">
                                <label for="email" class="form-label">電子郵件</label>
                                <input type="email" 
                                       class="form-control email-input" 
                                       id="email" 
                                       name="email" 
                                       value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                                       required
                                       autocomplete="email">
                            </div>

                            <!-- 密碼 -->
                            <div class="mb-3">
                                <label for="password" class="form-label">密碼</label>
                                <input type="password" 
                                       class="form-control password-input" 
                                       id="password" 
                                       name="password" 
                                       required
                                       autocomplete="new-password">
                            </div>

                            <!-- 確認密碼 -->
                            <div class="mb-3">
                                <label for="password_confirm" class="form-label">確認密碼</label>
                                <input type="password" 
                                       class="form-control password-confirm-input" 
                                       id="password_confirm" 
                                       name="password_confirm" 
                                       required
                                       autocomplete="new-password">
                            </div>

                            <!-- 註冊按鈕 -->
                            <button type="submit" class="btn btn-primary w-100 register-submit">
                                註冊
                            </button>
                        </form>
                        <?php endif; ?>

                        <!-- 登入連結 -->
                        <div class="text-center mt-3">
                            <p class="text-muted small">
                                已經有帳號了？
                                <a href="login.php" class="text-decoration-none">立即登入</a>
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
