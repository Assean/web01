<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

$scores = [
    ['玩家名稱' => '記憶博士',  '記憶層數' => 12, '分數' => 110000],
    ['玩家名稱' => '腦力達人',  '記憶層數' => 10, '分數' => 90000],
    ['玩家名稱' => '神童',      '記憶層數' =>  8, '分數' => 70000],
    ['玩家名稱' => '努力者',    '記憶層數' =>  6, '分數' => 50000],
    ['玩家名稱' => '初學者',    '記憶層數' =>  4, '分數' => 30000],
];

echo json_encode($scores, JSON_UNESCAPED_UNICODE);
?>
