<?php
/**
 * 文件名：blog_list.php
 * 描述：获取博客列表 API
 * 作者：JularDepick
 * 日期：2026-06-17
 */

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/auth_helper.php';

/* 验证权限（查看） */
requireView();

/* 仅接受 GET 请求 */
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
  jsonResponse(1001, '请求方法不允许');
}

try {
  $db = getPagesMetaDb();

  $result = $db->query('SELECT * FROM pages_meta ORDER BY updated_at DESC');
  $blogs = [];

  while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
    $blogs[] = $row;
  }

  $db->close();

  jsonResponse(0, 'success', ['blogs' => $blogs]);

} catch (Exception $e) {
  jsonResponse(5005, '获取博客列表失败：' . $e->getMessage());
}
