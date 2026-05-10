<?php
/**
 * FunTech 社群網站 - 登出功能
 * 清除 Session 並導向首頁
 */

require_once 'session.php';

// 清除使用者 Session
clearUserSession();

// 導向首頁
header('Location: index.php');
exit;
?>
