<?php
/**
 * 文件名：blog_delete.php
 * 描述：删除博客 API
 * 作者：JularDepick
 * 日期：2026-06-17
 */

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/auth_helper.php';
require_once __DIR__ . '/blog_list_helper.php';

/* 验证权限（删除） */
requireDelete();

/* 仅接受 POST 请求 */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  jsonResponse(1001, '请求方法不允许');
}

/* 解析请求体 */
$input = json_decode(file_get_contents('php://input'), true);
$blogId = $input['blog_hash_id'] ?? '';

if (empty($blogId)) {
  jsonResponse(1008, '博客ID不能为空');
}

/* 基于 __DIR__ 构建路径 */
$pagesDir = __DIR__ . '/../../pages/' . $blogId;
$tempDir = __DIR__ . '/../../temp/' . $blogId;

try {
  $db = getPagesMetaDb();

  /* 检查博客是否存在 */
  $stmt = $db->prepare('SELECT id FROM pages_meta WHERE blog_hash_id = :id');
  $stmt->bindValue(':id', $blogId, SQLITE3_TEXT);
  $result = $stmt->execute();
  if (!$result->fetchArray()) {
    $db->close();
    jsonResponse(4004, '博客不存在');
  }

  /* 删除元数据 */
  $stmt = $db->prepare('DELETE FROM pages_meta WHERE blog_hash_id = :id');
  $stmt->bindValue(':id', $blogId, SQLITE3_TEXT);
  $stmt->execute();

  $db->close();

  /* 删除博客目录 */
  if (is_dir($pagesDir)) {
    deleteDirectory($pagesDir);
  }

  /* 清理临时目录 */
  if (is_dir($tempDir)) {
    deleteDirectory($tempDir);
  }

  /* 同步列表到前端 */
  syncBlogList();

  jsonResponse(0, '博客删除成功');

} catch (Exception $e) {
  jsonResponse(5009, '删除博客失败：' . $e->getMessage());
}

/**
 * 递归删除目录
 * @param string $dir - 目录路径
 */
function deleteDirectory($dir) {
  if (!is_dir($dir)) return;

  $items = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
    RecursiveIteratorIterator::CHILD_FIRST
  );

  foreach ($items as $item) {
    if ($item->isDir()) {
      rmdir($item->getRealPath());
    } else {
      unlink($item->getRealPath());
    }
  }

  rmdir($dir);
}
