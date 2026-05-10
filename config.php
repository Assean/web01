<?php
/**
 * 資料庫連線設定檔
 * 用於建立 MySQL 資料庫連線
 */

// 資料庫設定參數
define('DB_HOST', 'localhost');
define('DB_USER', 'web01');          // 資料庫使用者名稱（崗位編號）
define('DB_PASS', '1234');           // 資料庫密碼
define('DB_NAME', 'web01_db');       // 資料庫名稱（崗位編號_db）

// 建立資料庫連線
try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    // 檢查連線是否成功
    if ($conn->connect_error) {
        throw new Exception("資料庫連線失敗: " . $conn->connect_error);
    }
    
    // 設定字元編碼為 UTF-8
    $conn->set_charset("utf8mb4");
    
} catch (Exception $e) {
    // 錯誤處理
    die("資料庫連線錯誤: " . $e->getMessage());
}

/**
 * 取得資料庫連線物件
 * @return mysqli
 */
function getConnection() {
    global $conn;
    return $conn;
}

/**
 * 關閉資料庫連線
 */
function closeConnection() {
    global $conn;
    if ($conn) {
        $conn->close();
    }
}
?>
