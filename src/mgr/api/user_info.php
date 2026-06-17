<?php
/**
 * 文件名：user_info.php
 * 描述：获取当前登录用户信息 API
 * 作者：JularDepick
 * 日期：2026-06-17
 */

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/auth_helper.php';

/* 验证认证 */
$username = requireAuth();

/* 仅接受 GET 请求 */
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
  jsonResponse(1001, '请求方法不允许');
}

/* 返回用户信息和权限 */
jsonResponse(0, 'success', [
  'username' => $username,
  'permission' => getPermission($username)
]);
