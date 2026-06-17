<?php
/**
 * 文件名：generate.php
 * 描述：主生成脚本
 * 作者：JularDepick
 * 日期：2026-06-17
 */

/* 错误报告 */
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/auth_helper.php';
require_once __DIR__ . '/.config.php';

/* 验证权限（修改） */
requireUpdate();

/* 仅接受 POST 请求 */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  jsonResponse(1001, '请求方法不允许');
}

/* 解析请求体 */
$input = json_decode(file_get_contents('php://input'), true);
$blogId = $input['blog_hash_id'] ?? '';
$mode = $input['mode'] ?? '';

if (empty($blogId)) {
  jsonResponse(1008, '博客ID不能为空');
}

/* 基于 __DIR__ 构建路径 */
$pagesDir = __DIR__ . '/../../pages';
$tempDir = __DIR__ . '/../../temp';
$blankDir = __DIR__ . '/../blank';

try {
  /* 获取博客元数据 */
  $db = getPagesMetaDb();
  $stmt = $db->prepare('SELECT * FROM pages_meta WHERE blog_hash_id = :id');
  $stmt->bindValue(':id', $blogId, SQLITE3_TEXT);
  $result = $stmt->execute();
  $blog = $result->fetchArray(SQLITE3_ASSOC);

  if (!$blog) {
    $db->close();
    jsonResponse(4004, '博客不存在');
  }

  $db->close();

  $className = $blog['class_name'];
  $blogMode = $mode ?: $blog['mode'];

  /* 检查模板是否存在 */
  $templateDir = $blankDir . '/' . $className;
  if (!is_dir($templateDir)) {
    jsonResponse(4002, '模板分类不存在');
  }

  /* 确保 pages 目录存在 */
  if (!is_dir($pagesDir)) {
    mkdir($pagesDir, 0755, true);
  }

  /* 如果目标目录已存在，先移除 */
  $blogPagesDir = $pagesDir . '/' . $blogId;
  if (is_dir($blogPagesDir)) {
    deleteDirectory($blogPagesDir);
  }

  /* 确保 temp 目录存在 */
  if (!is_dir($tempDir)) {
    mkdir($tempDir, 0755, true);
  }

  /* 创建博客临时目录 */
  $blogTempDir = $tempDir . '/' . $blogId;
  if (is_dir($blogTempDir)) {
    deleteDirectory($blogTempDir);
  }
  mkdir($blogTempDir, 0755, true);

  /* 根据模式生成 */
  if ($blogMode === 'spa') {
    /* 独立 SPA 模式：直接复制模板文件 */
    copyTemplateFiles($templateDir, $blogTempDir);
    /* 生成博客页面内容 */
    generateBlogContent($blogTempDir, $blog, 'spa');
  } else {
    /* 依赖模板模式：检查共享资源 */
    require_once __DIR__ . '/check_assets.php';
    checkAndBuildAssets($className);
    /* 仅复制 index.html，修改引用路径 */
    copyDependentTemplate($templateDir, $blogTempDir, $className);
    /* 生成博客页面内容 */
    generateBlogContent($blogTempDir, $blog, 'dependent', $className);
  }

  /* 原子性迁移：temp → pages */
  /* 重命名（原子操作） */
  rename($blogTempDir, $blogPagesDir);

  /* 更新主博客列表 */
  try {
    updateBlogList($pagesDir);
  } catch (Exception $e) {
    /* 更新列表失败不影响博客生成结果 */
    error_log('更新博客列表失败：' . $e->getMessage());
  }

  jsonResponse(0, '博客生成成功', [
    'blog_hash_id' => $blogId,
    'path' => 'pages/' . $blogId . '/'
  ]);

} catch (Exception $e) {
  /* 生成失败时清理 temp 目录 */
  if (isset($blogTempDir) && is_dir($blogTempDir)) {
    deleteDirectory($blogTempDir);
  }
  jsonResponse(5010, '博客生成失败：' . $e->getMessage());
} catch (Error $e) {
  jsonResponse(5011, '系统错误：' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
} catch (Throwable $e) {
  jsonResponse(5012, '未知错误：' . $e->getMessage());
}

/**
 * 复制模板文件到目标目录（独立 SPA 模式）
 * @param string $templateDir - 模板目录
 * @param string $targetDir - 目标目录
 */
function copyTemplateFiles($templateDir, $targetDir) {
  $files = ['index.html', 'main.js', 'style.css'];
  foreach ($files as $file) {
    $src = $templateDir . '/' . $file;
    $dst = $targetDir . '/' . $file;
    if (file_exists($src)) {
      copy($src, $dst);
    }
  }
}

/**
 * 复制依赖模板文件（仅 index.html，修改引用路径）
 * @param string $templateDir - 模板目录
 * @param string $targetDir - 目标目录
 * @param string $className - 模板分类名
 */
function copyDependentTemplate($templateDir, $targetDir, $className) {
  $src = $templateDir . '/index.html';
  $dst = $targetDir . '/index.html';

  if (!file_exists($src)) {
    throw new Exception('模板 index.html 不存在');
  }

  $content = file_get_contents($src);

  /* 修改 CSS 引用路径：style.css → .assets/<className>/style.css */
  $content = str_replace(
    '<link rel="stylesheet" href="style.css"',
    '<link rel="stylesheet" href="../../.assets/' . $className . '/style.css"',
    $content
  );

  /* 修改 JS 引用路径：main.js → .assets/<className>/main.js */
  $content = str_replace(
    '<script src="main.js"',
    '<script src="../../.assets/' . $className . '/main.js"',
    $content
  );

  file_put_contents($dst, $content);
}

/**
 * 格式化日期为统一格式：yyyy-MM-dd HH:mm:ss ±HH:mm
 * @param string $dateStr - ISO 8601 日期字符串
 * @return string 格式化后的日期
 */
function formatDate($dateStr) {
  if (empty($dateStr)) return '';
  $date = new DateTime($dateStr);
  $year = $date->format('Y');
  $month = $date->format('m');
  $day = $date->format('d');
  $hours = $date->format('H');
  $minutes = $date->format('i');
  $seconds = $date->format('s');

  /* 获取时区偏移 */
  $offset = $date->getOffset();
  $offsetHours = intdiv(abs($offset), 3600);
  $offsetMinutes = (abs($offset) % 3600) / 60;
  $sign = $offset >= 0 ? '+' : '-';
  $tzOffset = $sign . str_pad($offsetHours, 2, '0', STR_PAD_LEFT) . ':' . str_pad($offsetMinutes, 2, '0', STR_PAD_LEFT);

  return "$year-$month-$day $hours:$minutes:$seconds $tzOffset";
}

/**
 * 生成博客页面内容（将元数据注入模板）
 * @param string $blogDir - 博客目录
 * @param array $blog - 博客元数据
 * @param string $mode - 生成模式（spa/dependent）
 * @param string $className - 模板分类名（依赖模式使用）
 */
function generateBlogContent($blogDir, $blog, $mode = 'spa', $className = '') {
  $indexFile = $blogDir . '/index.html';

  if (!file_exists($indexFile)) return;

  $content = file_get_contents($indexFile);

  /* 替换模板变量 */
  $content = str_replace('{{BLOG_TITLE}}', htmlspecialchars($blog['title']), $content);
  $content = str_replace('{{BLOG_ID}}', $blog['blog_hash_id'], $content);
  $content = str_replace('{{BLOG_TOPICS}}', htmlspecialchars($blog['topic'] ?? ''), $content);
  $content = str_replace('{{BLOG_CONTENT}}', $blog['content'] ?? '', $content);
  $content = str_replace('{{BLOG_CREATED_DATE}}', formatDate($blog['created_at']), $content);
  $content = str_replace('{{BLOG_UPDATED_DATE}}', formatDate($blog['updated_at']), $content);
  /* 兼容旧模板 */
  $content = str_replace('{{BLOG_DATE}}', formatDate($blog['created_at']), $content);

  file_put_contents($indexFile, $content);
}

/**
 * 更新主博客列表（src/main.js 中的 blogList 数组）
 * @param string $pagesDir - pages 目录路径
 */
function updateBlogList($pagesDir) {
  $mainJsPath = dirname($pagesDir) . '/main.js';

  $db = getPagesMetaDb();
  $result = $db->query('SELECT blog_hash_id, title, topic, content, created_at, updated_at FROM pages_meta ORDER BY created_at DESC');
  if (!$result) {
    throw new Exception('数据库查询失败');
  }

  $blogs = [];
  while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
    /* 生成摘要：内容前100字 */
    $content = $row['content'] ?? '';
    $summary = mb_substr(strip_tags($content), 0, 100);
    if (mb_strlen(strip_tags($content)) > 100) {
      $summary .= '...';
    }

    $blogs[] = [
      'id' => $row['blog_hash_id'],
      'title' => $row['title'],
      'url' => 'pages/' . $row['blog_hash_id'] . '/',
      'date' => formatDate($row['updated_at']),
      'isoDate' => $row['updated_at'],
      'topic' => $row['topic'] ?? '',
      'summary' => $summary
    ];
  }

  $db->close();

  /* 确保目录存在且可写 */
  $dir = dirname($mainJsPath);
  if (!is_dir($dir)) {
    if (!mkdir($dir, 0755, true)) {
      throw new Exception('无法创建目录：' . $dir);
    }
  }

  /* 检查目录是否可写 */
  if (!is_writable($dir)) {
    throw new Exception('目录不可写：' . $dir);
  }

  /* 转义单引号 */
  $escSiteName = addcslashes(SITE_NAME, "'");
  $escAuthorName = addcslashes(AUTHOR_NAME, "'");
  $escAuthorUrl = addcslashes(AUTHOR_URL, "'");
  $escProjectName = addcslashes(PROJECT_NAME, "'");
  $escProjectUrl = addcslashes(PROJECT_URL, "'");

  /* 生成 main.js 内容 */
  $jsContent = "/*
  文件名：main.js
  描述：博客空间主页逻辑（含博客列表数组）
  作者：" . AUTHOR_NAME . "
  日期：" . date('Y-m-d') . "
  注意：此文件由 generate.php 自动生成，请勿手动编辑
*/

/* 站点配置 */
const SITE_NAME = '" . $escSiteName . "';
const AUTHOR_NAME = '" . $escAuthorName . "';
const AUTHOR_URL = '" . $escAuthorUrl . "';
const PROJECT_NAME = '" . $escProjectName . "';
const PROJECT_URL = '" . $escProjectUrl . "';
const COPYRIGHT_YEAR = '" . COPYRIGHT_YEAR . "';

/* 博客列表数据 */
const blogList = " . json_encode($blogs, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . ";

/**
 * 渲染页面动态内容
 */
function renderPageContent() {
  document.querySelectorAll('[data-site-name]').forEach(el => {
    el.textContent = SITE_NAME;
  });
  document.title = SITE_NAME;

  const footer = document.querySelector('.site-footer p');
  if (footer) {
    footer.innerHTML = '&copy; ' + COPYRIGHT_YEAR + ' <a href=\"' + AUTHOR_URL + '\" target=\"_blank\" rel=\"noopener noreferrer\">' + AUTHOR_NAME + '</a>. Powered by <a href=\"' + PROJECT_URL + '\" target=\"_blank\" rel=\"noopener noreferrer\">' + PROJECT_NAME + '</a>.';
  }
}

/**
 * 渲染博客列表到页面
 */
function renderBlogList() {
  const container = document.getElementById('blogList');
  if (!container) return;

  if (blogList.length === 0) {
    container.innerHTML = `
      <article class=\"blog-empty\">
        <p>暂无博客内容，请前往 <a href=\"mgr/\">管理端</a> 创建。</p>
      </article>
    `;
    return;
  }

  /* 按日期降序排列 */
  const sorted = [...blogList].sort((a, b) => b.date.localeCompare(a.date));

  container.innerHTML = sorted.map(blog => {
    const topicHtml = blog.topic ? blog.topic.split(',').map(t => `<span class=\"topic-tag\">\${escapeHtml(t.trim())}</span>`).join('') : '';
    return `
    <article class=\"blog-card\">
      <h2 class=\"blog-card-title\">
        <a href=\"\${blog.url}\">\${escapeHtml(blog.title)}</a>
      </h2>
      <div class=\"blog-card-meta\">
        <time class=\"blog-card-date\" datetime=\"\${blog.isoDate}\">\${blog.date}</time>
        \${topicHtml ? `<div class=\"blog-card-topics\">\${topicHtml}</div>` : ''}
      </div>
      \${blog.summary ? `<p class=\"blog-card-summary\">\${escapeHtml(blog.summary)}</p>` : ''}
    </article>
    `;
  }).join('');
}

/**
 * HTML 转义，防止 XSS
 * @param {string} str - 需要转义的字符串
 * @returns {string} 转义后的字符串
 */
function escapeHtml(str) {
  const div = document.createElement('div');
  div.textContent = str;
  return div.innerHTML;
}

/* 页面加载时渲染 */
document.addEventListener('DOMContentLoaded', () => {
  renderPageContent();
  renderBlogList();
});
";

  /* 使用临时文件避免文件锁定问题 */
  $tempPath = $mainJsPath . '.tmp';
  $result = file_put_contents($tempPath, $jsContent, LOCK_EX);
  if ($result === false) {
    throw new Exception('无法写入临时文件');
  }

  /* 原子性替换（Windows 上可能需要先删除目标文件） */
  if (file_exists($mainJsPath)) {
    if (!unlink($mainJsPath)) {
      /* 如果删除失败，等待一下再试 */
      usleep(100000); /* 100ms */
      unlink($mainJsPath);
    }
  }
  if (!rename($tempPath, $mainJsPath)) {
    throw new Exception('无法替换 main.js 文件');
  }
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
