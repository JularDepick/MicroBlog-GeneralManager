<?php
/**
 * 文件名：blog_create.php
 * 描述：创建博客 API
 * 作者：JularDepick
 * 日期：2026-06-17
 */

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/auth_helper.php';
require_once __DIR__ . '/blog_list_helper.php';

/* 验证权限（创建） */
requireCreate();

/* 仅接受 POST 请求 */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  jsonResponse(1001, '请求方法不允许');
}

/* 解析请求体 */
$input = json_decode(file_get_contents('php://input'), true);
$title = trim($input['title'] ?? '');
$topic = trim($input['topic'] ?? '');
$content = $input['content'] ?? '';
$className = trim($input['class_name'] ?? '');
$mode = $input['mode'] ?? 'spa';

/* 参数验证 */
if (empty($title)) {
  jsonResponse(1005, '博客标题不能为空');
}

if (empty($className)) {
  jsonResponse(1006, '请选择模板分类');
}

if (!in_array($mode, ['spa', 'dependent'])) {
  jsonResponse(1007, '无效的生成模式');
}

/* 基于 __DIR__ 构建路径 */
$blankDir = __DIR__ . '/../blank/' . $className;

/* 检查模板是否存在 */
if (!is_dir($blankDir)) {
  jsonResponse(4002, '指定的模板分类不存在');
}

try {
  $db = getPagesMetaDb();

  /* 生成唯一 blog_hash_id */
  $blogHashId = substr(hash('sha512', $title . '|' . time() . '|' . bin2hex(random_bytes(8))), 0, 32);

  /* 检查 hash 冲突 */
  $stmt = $db->prepare('SELECT id FROM pages_meta WHERE blog_hash_id = :id');
  $stmt->bindValue(':id', $blogHashId, SQLITE3_TEXT);
  $result = $stmt->execute();
  if ($result->fetchArray()) {
    $db->close();
    jsonResponse(4003, '生成的博客ID冲突，请重试');
  }

  $now = date('c');

  /* 插入博客元数据 */
  $stmt = $db->prepare('INSERT INTO pages_meta (blog_hash_id, title, topic, content, class_name, mode, created_at, updated_at) VALUES (:id, :title, :topic, :content, :class_name, :mode, :created_at, :updated_at)');
  $stmt->bindValue(':id', $blogHashId, SQLITE3_TEXT);
  $stmt->bindValue(':title', $title, SQLITE3_TEXT);
  $stmt->bindValue(':topic', $topic, SQLITE3_TEXT);
  $stmt->bindValue(':content', $content, SQLITE3_TEXT);
  $stmt->bindValue(':class_name', $className, SQLITE3_TEXT);
  $stmt->bindValue(':mode', $mode, SQLITE3_TEXT);
  $stmt->bindValue(':created_at', $now, SQLITE3_TEXT);
  $stmt->bindValue(':updated_at', $now, SQLITE3_TEXT);
  $stmt->execute();

  $db->close();

  /* 同步列表到前端 */
  syncBlogList();

  jsonResponse(0, '博客创建成功', [
    'blog_hash_id' => $blogHashId,
    'title' => $title
  ]);

} catch (Exception $e) {
  jsonResponse(5006, '创建博客失败：' . $e->getMessage());
}
