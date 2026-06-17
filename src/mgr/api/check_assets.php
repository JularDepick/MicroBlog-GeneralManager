<?php
/**
 * 文件名：check_assets.php
 * 描述：依赖模式资源检查脚本
 * 作者：JularDepick
 * 日期：2026-06-17
 */

/**
 * 检查并构建依赖模式的共享资源
 * @param string $className - 模板分类名
 */
function checkAndBuildAssets($className) {
  $assetsDir = __DIR__ . '/../../pages/.assets/' . $className;
  $blankDir = __DIR__ . '/../blank/' . $className;

  /* 如果资源目录已存在，跳过 */
  if (is_dir($assetsDir)) {
    return true;
  }

  /* 检查模板源目录 */
  if (!is_dir($blankDir)) {
    throw new Exception('模板源目录不存在：' . $className);
  }

  /* 确保 .assets 目录存在 */
  $assetsBaseDir = __DIR__ . '/../../pages/.assets';
  if (!is_dir($assetsBaseDir)) {
    mkdir($assetsBaseDir, 0755, true);
  }

  /* 创建资源目录 */
  mkdir($assetsDir, 0755, true);

  /* 复制模板文件到资源目录 */
  $files = ['main.js', 'style.css'];
  foreach ($files as $file) {
    $src = $blankDir . '/' . $file;
    $dst = $assetsDir . '/' . $file;
    if (file_exists($src)) {
      copy($src, $dst);
    }
  }

  return true;
}

/* 如果直接访问此文件，检查指定的模板 */
if (isset($_GET['class_name'])) {
  header('Content-Type: application/json; charset=utf-8');
  $className = trim($_GET['class_name']);

  try {
    checkAndBuildAssets($className);
    echo json_encode(['code' => 0, 'message' => '资源检查通过', 'data' => []]);
  } catch (Exception $e) {
    echo json_encode(['code' => 5011, 'message' => '资源检查失败：' . $e->getMessage(), 'data' => []]);
  }
}
