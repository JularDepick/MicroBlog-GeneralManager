/*
  文件名：main.js
  描述：博客页面逻辑
  作者：JularDepick
  日期：2026-06-17
*/

/**
 * 渲染话题标签
 */
function renderTopics() {
  const container = document.getElementById('postTopics');
  if (!container) return;

  const topicsText = container.textContent.trim();
  if (!topicsText || topicsText === '{{BLOG_TOPICS}}') {
    container.style.display = 'none';
    return;
  }

  const topics = topicsText.split(',').map(t => t.trim()).filter(t => t);
  if (topics.length === 0) {
    container.style.display = 'none';
    return;
  }

  container.innerHTML = topics.map(topic =>
    `<span class="topic-tag">${escapeHtml(topic)}</span>`
  ).join('');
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

/* 页面加载时渲染话题 */
document.addEventListener('DOMContentLoaded', renderTopics);
