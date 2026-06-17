<?php
/**
 * 文件名：account.php
 * 描述：管理员账户硬编码定义（不落入数据库）
 * 作者：JularDepick
 * 日期：2026-06-17
 *
 * 使用 src/mgr/pwd.html 工具生成密码密文后填入。
 * 密码哈希算法：SHA-512(salt + '|' + username + '|' + password)
 *
 * 权限编码（4位二进制）：C D R U（增 删 查 改）
 *   0000 = 无权限
 *   0001 = 仅改（U）
 *   0010 = 仅查（R）
 *   0011 = 查改（RU）
 *   0100 = 仅删（D）
 *   0101 = 删改（DU）
 *   0110 = 查删（DR）
 *   0111 = 查删改（DRU）
 *   1000 = 仅增（C）
 *   1001 = 增改（CU）
 *   1010 = 增查（CR）
 *   1011 = 增查改（CRU）
 *   1100 = 增删（CD）
 *   1101 = 增删改（CDU）
 *   1110 = 增删查（CDR）
 *   1111 = 增删查改（CDRU）
 */

/* 密码哈希盐值（任意字符串，修改后需重新生成所有密码密文） */
define('PASSWORD_SALT', '此处填入自定义盐值');

/* 管理员账户列表：[用户名 => 密码哈希] */
define('ADMIN_ACCOUNTS', [
  'root'  => 'effec358cf279defcf4e7a74a14df444734f2a2f702e67f6042c91f3ddeb17207201a5c450ea23697c1df3cfa7991c4a3bbc696ea1b2a822ac5aad3b9858b292',
  'admin' => '此处填入 pwd.html 生成的 SHA-512 密文',
  'guest' => '此处填入 pwd.html 生成的 SHA-512 密文',
]);

/* 用户权限映射：[用户名 => 4位权限编码] */
define('USER_PERMISSIONS', [
  'root'  => '1111', /* 增删查改 */
  'admin' => '1010', /* 增查 */
  'guest' => '0010', /* 仅查 */
]);

/**
 * 验证用户凭据
 * @param string $username - 用户名
 * @param string $password - 密码明文
 * @return bool 是否验证通过
 */
function verifyAccount($username, $password) {
  if (!isset(ADMIN_ACCOUNTS[$username])) {
    return false;
  }
  $hashInput = PASSWORD_SALT . '|' . $username . '|' . $password;
  $passwordHash = hash('sha512', $hashInput);
  return $passwordHash === ADMIN_ACCOUNTS[$username];
}

/**
 * 检查用户名是否存在
 * @param string $username - 用户名
 * @return bool 是否存在
 */
function accountExists($username) {
  return isset(ADMIN_ACCOUNTS[$username]);
}

/**
 * 获取用户权限编码
 * @param string $username - 用户名
 * @return string|null 4位权限编码，不存在返回 null
 */
function getPermission($username) {
  return USER_PERMISSIONS[$username] ?? null;
}

/**
 * 检查是否有创建权限（第1位）
 * @param string $username - 用户名
 * @return bool
 */
function canCreate($username) {
  $perm = getPermission($username);
  return $perm !== null && $perm[0] === '1';
}

/**
 * 检查是否有删除权限（第2位）
 * @param string $username - 用户名
 * @return bool
 */
function canDelete($username) {
  $perm = getPermission($username);
  return $perm !== null && $perm[1] === '1';
}

/**
 * 检查是否有查看权限（第3位）
 * @param string $username - 用户名
 * @return bool
 */
function canView($username) {
  $perm = getPermission($username);
  return $perm !== null && $perm[2] === '1';
}

/**
 * 检查是否有修改权限（第4位）
 * @param string $username - 用户名
 * @return bool
 */
function canUpdate($username) {
  $perm = getPermission($username);
  return $perm !== null && $perm[3] === '1';
}
