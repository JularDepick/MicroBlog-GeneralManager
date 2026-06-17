<?php
/**
 * 文件名：template_list.php
 * 描述：获取可用模板列表 API
 * 作者：JularDepick
 * 日期：2026-06-17
 */

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/auth_helper.php';

/* 验证认证 */
requireAuth();

/* 仅接受 GET 请求 */
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
  jsonResponse(1001, '请求方法不允许');
}

/* 基于 __DIR__ 构建模板目录路径 */
$blankDir = __DIR__ . '/../blank';

$templates = [];

if (is_dir($blankDir)) {
  $items = scandir($blankDir);
  foreach ($items as $item) {
    if ($item === '.' || $item === '..') continue;
    $itemPath = $blankDir . '/' . $item;
    if (is_dir($itemPath)) {
      /* 检查模板是否包含必要文件 */
      $hasIndex = file_exists($itemPath . '/index.html');
      $hasMain = file_exists($itemPath . '/main.js');
      $hasStyle = file_exists($itemPath . '/style.css');

      if ($hasIndex && $hasMain && $hasStyle) {
        $templates[] = ['name' => $item];
      }
    }
  }
}

jsonResponse(0, 'success', ['templates' => $templates]);
