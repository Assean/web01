<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

$scores = [
    ['玩家名稱' => '閃電手',   '點擊次數' => 312, '分數' => 98400],
    ['玩家名稱' => '點擊王',   '點擊次數' => 289, '分數' => 90800],
    ['玩家名稱' => '速度之星', '點擊次數' => 265, '分數' => 83200],
    ['玩家名稱' => '練習者',   '點擊次數' => 210, '分數' => 66000],
    ['玩家名稱' => '新人',     '點擊次數' => 158, '分數' => 49600],
];

echo json_encode($scores, JSON_UNESCAPED_UNICODE);
?>
