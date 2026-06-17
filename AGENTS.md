# MicroBlog-GeneralManager 开发守则

> 一款个人微博客管理工具，配备预设的通用模板，可实现博客的在线管理以及静态网页的动态生成。


## 〇、项目架构概述

### 核心工作流
```
管理端 (src/mgr/)  →  PHP API  →  PHP 生成脚本  →  静态博客页面 (src/pages/)
     ↓                ↓              ↓                    ↓
  前端界面          业务逻辑      渲染生成 HTML         纯静态输出
  (HTML/JS/CSS)   (PHP+SQLite)   (PHP)              (可独立部署)
```

### 架构说明
- **博客空间主页**（`src/`）：纯前端 SPA 页面，用于展示博客列表和跳转，博客列表数据存储在 JS 数组中，由管理端触发 PHP 脚本根据 `src/pages/` 目录内容同步更新
- **管理端**（`src/mgr/`）：后台管理界面 + PHP API + PHP 生成脚本，负责内容编辑和博客生成
- **静态博客**（`src/pages/`）：由 PHP 脚本生成的纯静态单页应用（SPA），每个博客独立目录
- **空白模板**（`src/mgr/blank/`）：构建博客时使用的模板源文件

### 静态生成模式
支持两种生成模式，由管理端用户自主选择：
- **独立 SPA 模式**：每个博客包含完整的 `index.html + main.js + style.css`，模板直接嵌入页面，不依赖外部资源，可独立部署和分享
- **依赖模板模式**：每个博客同样包含完整的 `index.html + main.js + style.css`，但引用 `src/pages/.assets/` 中的共享资源以减少重复代码。生成时由 PHP 脚本检查 `src/pages/.assets/<class-name>/` 是否存在，若不存在则依据 `src/mgr/blank/<class-name>/` 构建

**设计原则**：无论采用哪种模式，每个博客页面目录下都必须包含完整的 `index.html + main.js + style.css`，方便用户后续单独继承开发。

### 技术调用链
```
前端 AJAX  →  PHP API  →  PHP 生成脚本  →  文件系统写入
                ↓              ↓
         验证 token + 参数   读取模板 + 数据
         返回执行结果        渲染并写入 src/temp/
                            ↓ 完成后原子迁移
                            src/pages/<blog-hash-id>/

依赖模式额外调用链：
PHP 生成脚本  →  check_assets.php  →  检查 src/pages/.assets/<class-name>/
                    ↓
              不存在则从 src/mgr/blank/<class-name>/ 构建
```

### 生成流程规范
1. 生成过程写入 `src/temp/<blog-hash-id>/` 临时目录
2. 生成完成后，原子性迁移（rename）到 `src/pages/<blog-hash-id>/`
3. 生成失败时清理 temp 目录，不影响现有页面
4. 确保用户访问时要么看到旧版本，要么看到完整的新版本
5. 无论采用哪种模式，每个博客目录下都必须包含完整的 `index.html + main.js + style.css`


## 一、Agent 开发守则细则

### 1.1 基本原则
- 不得修改本守则内容，除非用户明确要求维护本守则，并且维护不得丢失本守则的细节
- 在用户明确要求修改 AGENTS.md 时，可以对本文件进行更新，但须确保不丢失原有细节
- 不要随便动 git，除非用户明确要求使用，用户对 git 的授权在单轮对话结束后立即终止
- 维护任意 md 文档时，允许改写、转换说法，但是不得丢失细节，除非用户明确提出额外要求
- README 文档的维护应该以 `README_zh-CN.md` 为核心，最后再翻译成英文版的 `README.md`

### 1.2 版本管理
- 应该提醒用户确认正在开发的项目的版本号
- 不允许自动迭代版本号，只有在用户明确重新指定新版本号后才能弃用旧版本号
- 新版本号要及时同步到项目源码和文档各处
- 版本号格式遵循 [语义化版本](https://semver.org/lang/zh-CN/)：`主版本号.次版本号.修订号`

### 1.3 代码组织
- 工作目录下，`src/` 是功能性的源码目录，其余内容则是辅助性和说明性的内容
- 明确目录结构，严禁混淆使用
- 合理组织代码保证代码结构化，避免结构混乱不利于后续开发
- 充分发挥面向对象思维，开发过程中及时封装对象
- 在模块内具有复用价值的对象和功能要提取成模板转移进独立代码文件，方便后续开发复用引入

### 1.4 技术栈管理
- 必须明确开发技术栈，每当有变更技术栈的需求时需要提醒用户进行确认
- 技术栈变更需记录在本守则中，确保文档与实际一致


## 二、项目目录结构

```
MicroBlog-GeneralManager/
├── src/                          # 功能性源码目录
│   ├── index.html                # 博客空间主页（纯前端 SPA）
│   ├── main.js                   # 博客空间主页逻辑（含博客列表数组）
│   ├── style.css                 # 博客空间主页样式
│   ├── mgr/                      # 管理端（后台管理界面 + PHP API + 生成脚本）
│   │   ├── index.html            # 管理端前端入口
│   │   ├── main.js               # 管理端前端主逻辑
│   │   ├── style.css             # 管理端前端样式
│   │   ├── blank/                # 空白模板源文件
│   │   │   └── <class-name>/     # 模板分类目录
│   │   │       ├── index.html    # 模板 HTML
│   │   │       ├── main.js       # 模板 JS
│   │   │       └── style.css     # 模板 CSS
│   │   ├── pwd.html              # 管理员账户密码哈希工具
│   │   └── api/                  # 管理端 PHP API
│   │       ├── .config.php       # 站点配置常量
│   │       ├── sqlite-db/        # SQLite 数据库文件目录
│   │       │   ├── mbgmgr-token.db # 登录 token 数据库
│   │       │   └── pages-meta.db # 博客页面元数据数据库
│   │       ├── account.php       # 管理员账户硬编码定义（含权限编码）
│   │       ├── auth_helper.php   # 认证与权限守卫辅助函数
│   │       ├── db_helper.php     # 数据库自动初始化辅助函数
│   │       ├── blog_list_helper.php # 博客列表同步辅助函数
│   │       ├── user_info.php     # 获取当前用户信息 API
│   │       ├── blog_copy.php     # 复制博客 API
│   │       ├── sync_list.php     # 手动同步列表 API
│   │       ├── generate.php      # 主生成脚本
│   │       ├── check_assets.php  # 依赖模式资源检查脚本
│   │       └── *.php             # 其他 API 端点（不分文件夹）
│   ├── pages/                    # 生成的博客页面目录
│   │   ├── .assets/              # 依赖模式共享资源（由 PHP 脚本检查并从 src/mgr/blank/ 构建）
│   │   │   └── <class-name>/     # 构建后的模板资源
│   │   └── <blog-hash-id>/       # 各博客独立目录
│   │       ├── index.html        # 博客页面（独立 SPA 或依赖模板）
│   │       ├── main.js           # 博客逻辑（完整）
│   │       └── style.css         # 博客样式（完整）
│   └── temp/                     # 生成过程临时目录（生成完成后原子迁移至 pages/）
├── AGENTS.md                     # Agent 开发守则（本文件）
├── README_zh-CN.md               # 中文 README（核心文档）
├── README.md                     # 英文 README（翻译版）
├── COPYRIGHT                     # 版权声明
├── LICENSE                       # 开源许可证
├── COMMERCIAL.md                 # 商业许可说明
├── .gitignore                    # Git 忽略配置
├── test/                         # 测试目录（可选）
│   └── run.php                   # 测试运行脚本
└── .startClaude.bat, .startMiMo.bat  # 本地开发环境启动脚本（含本地路径，不纳入版本控制）
```

**注意事项**：
- `src/pages/` 默认为空，由 PHP 生成脚本自动创建博客目录；可包含手动添加的示例博客，均需纳入版本控制
- `src/mgr/blank/` 是模板源文件，依赖模式生成时由 PHP 脚本自动检查并构建到 `src/pages/.assets/`

**部署注意**：
- `.db` 数据库文件不应放在 Web 可访问路径下，部署时需移出或配置禁止访问
- `.gitignore` 中应忽略 `.db` 文件，避免意外提交敏感数据


## 三、技术栈

### 3.1 博客空间主页
- **前端**：HTML + CSS + JavaScript + localStorage
- **后端**：无
- **数据库**：无
- **说明**：纯前端 SPA 页面，博客列表数据存储在 JS 数组中，由管理端触发 PHP 脚本根据 `src/pages/` 目录内容同步更新

#### 博客列表数据结构（`src/main.js`）
```javascript
const blogList = [
  {
    id: "blog-hash-id",
    title: "博客标题",
    url: "pages/blog-hash-id/",
    date: "2026-06-18 14:30:00 +08:00",    // 使用更新时间
    isoDate: "2026-06-18T14:30:00+08:00",  // ISO 格式
    topic: "技术,前端",
    summary: "博客正文前100字摘要..."
  }
];
```
- `id`：博客唯一标识符，对应 `src/pages/<blog-hash-id>/` 目录名
- `title`：博客标题
- `url`：博客页面相对路径
- `date`：格式化更新时间（`yyyy-MM-dd HH:mm:ss ±HH:mm` 格式），`src/index.html` 仅使用此字段
- `isoDate`：ISO 8601 格式日期（用于 `<time>` 标签的 `datetime` 属性）
- `topic`：博客话题（英文逗号分隔）
- `summary`：博客正文前 100 字摘要
- 列表更新由管理端触发 PHP 脚本从 `src/pages/` 同步

**说明**：`src/main.js` 中的 `date` 字段使用更新时间，博客页面同时展示创建时间和更新时间。

### 3.2 静态博客页面
- **前端**：HTML + CSS + JavaScript + localStorage
- **后端**：无
- **数据库**：无
- **说明**：纯静态前端，使用 localStorage 进行本地数据存储

### 3.3 管理端（后台管理）
- **前端**：HTML + CSS + JavaScript + localStorage（不使用特定框架）
- **后端**：PHP
- **数据库**：PHP + SQLite3
- **账户系统**：硬编码于 `src/mgr/api/account.php`，不落入数据库

#### 账户定义（`src/mgr/api/account.php`）
管理员账户使用 PHP 常量硬编码，密码密文使用 `src/mgr/pwd.html` 工具生成。
- 密码哈希算法：`SHA-512(salt + '|' + username + '|' + password)`
- 盐值定义在 `PASSWORD_SALT` 常量中，为开发者自定义的任意字符串
- 账户列表定义在 `ADMIN_ACCOUNTS` 常量中
- 账户名可由开发者自行修改

#### 权限编码（4位二进制：C D R U）
权限使用 4 位二进制编码，从左到右分别对应：创建(C)、删除(D)、查看(R)、修改(U)

| 位 | 含义 | 说明 |
|----|------|------|
| 第1位 | C (Create) | 创建权限 |
| 第2位 | D (Delete) | 删除权限 |
| 第3位 | R (Read) | 查看权限 |
| 第4位 | U (Update) | 修改权限 |

常见权限组合：

| 编码 | 权限 | 说明 |
|------|------|------|
| 0000 | 无权限 | 不可执行任何操作 |
| 0010 | 仅查看 | 只能查看数据 |
| 0011 | 查改 | 可查看和修改 |
| 0110 | 查删 | 可查看和删除 |
| 1010 | 增查 | 可创建和查看 |
| 1111 | 增删查改 | 完全权限 |

权限映射定义在 `account.php` 的 `USER_PERMISSIONS` 常量中。

#### 权限检查函数（`account.php`）
- `canCreate($username)` - 检查第1位
- `canDelete($username)` - 检查第2位
- `canView($username)` - 检查第3位
- `canUpdate($username)` - 检查第4位

#### 权限守卫函数（`auth_helper.php`）
- `requireView()` - 要求查看权限
- `requireCreate()` - 要求创建权限
- `requireUpdate()` - 要求修改权限
- `requireDelete()` - 要求删除权限

#### API 权限要求
| API | 权限要求 | 说明 |
|-----|----------|------|
| user_info.php | requireAuth | 获取当前用户权限（前端不存储权限） |
| blog_list.php | requireView | 获取博客列表 |
| blog_detail.php | requireView | 获取博客详情 |
| blog_create.php | requireCreate | 创建博客 |
| blog_update.php | requireUpdate | 更新博客 |
| blog_delete.php | requireDelete | 删除博客 |
| blog_copy.php | requireCreate | 复制博客（重新生成 hash ID） |
| sync_list.php | requireUpdate | 手动同步博客列表到 src/main.js |
| generate.php | requireUpdate | 生成静态页面 |

**前端权限机制**：权限不存入 localStorage，页面刷新时通过 `user_info.php` 重新获取。

#### 博客列表同步机制
管理端的增删改操作会自动同步到 `src/main.js` 的 `blogList` 数组，确保博客空间主页数据一致。

**自动同步**：
- `blog_create.php` - 创建后自动同步
- `blog_update.php` - 更新后自动同步
- `blog_delete.php` - 删除后自动同步
- `blog_copy.php` - 复制后自动同步

**手动同步**：
- 管理端提供"同步列表"按钮
- 点击触发 `sync_list.php` 校验并同步列表
- 校验逻辑：从数据库读取所有博客，重新生成 `src/main.js`

**同步实现**：
- 共用 `blog_list_helper.php` 中的 `syncBlogList()` 函数
- 使用临时文件 + 原子替换避免文件锁定问题

#### 数据库设计

**登录 Token 数据库** (`src/mgr/api/sqlite-db/mbgmgr-token.db`)
| 字段 | 类型 | 说明 |
|------|------|------|
| id | INTEGER | 主键，自增（PRIMARY KEY AUTOINCREMENT） |
| username | char(32) | 账户名称，UNIQUE NOT NULL |
| deadline | timestamp | 失效时间戳（ISO 8601 格式） |
| token | char(128) | 登录 token，算法：`SHA-512(username + '|' + now() + '|' + deadline + '|' + random())` |

**博客页面元数据数据库** (`src/mgr/api/sqlite-db/pages-meta.db`)
| 字段 | 类型 | 说明 |
|------|------|------|
| id | INTEGER | 主键，自增（PRIMARY KEY AUTOINCREMENT） |
| blog_hash_id | char(32) | 博客唯一标识符（hash ID），UNIQUE NOT NULL |
| title | varchar(255) | 博客标题 |
| topic | text | 博客话题（英文逗号分隔，如：技术,前端,JavaScript） |
| content | text | 博客内容（支持 Markdown 和 HTML） |
| class_name | varchar(64) | 使用的模板分类名（对应 `src/mgr/blank/<class-name>/`） |
| mode | char(10) | 生成模式：`spa`（独立 SPA）或 `dependent`（依赖模板） |
| created_at | timestamp | 创建时间（ISO 8601 格式） |
| updated_at | timestamp | 最后更新时间（ISO 8601 格式） |

**说明**：
- 哈希算法统一使用 SHA-512（PHP 函数：`hash('sha512', ...)`）
- 字段拼接使用 `|` 作为分隔符，避免字段边界不清导致哈希值不一致
- 盐值生成方式：`bin2hex(random_bytes(4))` 产生 8 位十六进制 ASCII 可见字符
- `blog_hash_id` 用于标识博客目录 `src/pages/<blog-hash-id>/`
- `class_name` 必须与 `src/mgr/blank/` 下的模板目录名一致

#### 日期时间格式规范
全局统一使用 `yyyy-MM-dd HH:mm:ss ±HH:mm` 格式展示日期时间：
- 数据库存储：ISO 8601 格式（如 `2026-06-18T14:30:00+08:00`）
- 前端展示：格式化后（如 `2026-06-18 14:30:00 +08:00`）
- `<time>` 标签：`datetime` 属性使用 ISO 格式，显示文本使用格式化后的格式
- 实现位置：PHP `generate.php` 和 `blog_list_helper.php` 中的 `formatDate()` 函数，JS `main.js` 中的 `formatDate()` 函数


## 四、开发规范

### 4.1 HTML 规范
- 使用语义化标签，避免无意义的 `div` 嵌套
- 属性值使用双引号
- 标签自闭合使用 `/>` 格式
- 保持良好的缩进层级（建议 2 或 4 空格）

### 4.2 CSS 规范
- 使用有意义的类名，避免无语义命名（如 `.box1`, `.item2`）
- 优先使用 class 选择器，减少 id 选择器使用
- 属性书写顺序建议：布局 → 盒模型 → 文字 → 视觉 → 动画
- 使用 CSS 变量管理主题色和常用尺寸

### 4.3 JavaScript 规范
- 使用 `const` 和 `let`，避免 `var`
- 函数命名使用小驼峰（camelCase）
- 类名使用大驼峰（PascalCase）
- 常量使用全大写下划线（UPPER_SNAKE_CASE）
- 优先使用箭头函数和模板字符串
- 异步操作使用 `async/await`
- **模块化**：使用 ES6 模块（`import/export`），HTML 中通过 `<script type="module">` 引入
- 避免全局污染，所有功能封装在模块或 IIFE 中

### 4.4 PHP 规范
- 遵循 PSR-12 编码规范
- 所有 PHP 文件使用 UTF-8 without BOM 编码
- 使用 PDO 或 SQLite3 扩展操作数据库
- 所有用户输入必须进行验证和转义
- 敏感操作需验证 token 有效性
- 凡是目录操作优先使用相对路径，基于 `__DIR__` 常量构建绝对路径，避免因运行目录不同导致路径错误

### 4.5 数据库规范
- 表名使用小写下划线命名
- 字段名使用小写下划线命名
- 主键统一使用 `id`（INTEGER PRIMARY KEY AUTOINCREMENT）
- 时间字段使用 `timestamp` 类型（存储 ISO 8601 格式）
- 敏感数据（如密码）必须哈希存储


## 五、安全规范

### 5.1 密码安全
- 管理员账户密码硬编码于 `src/mgr/api/account.php`
- 密码存储使用 SHA-512 哈希算法
- 哈希算法：`SHA-512(salt + '|' + username + '|' + password)`
- 盐值（`PASSWORD_SALT`）为开发者自定义的任意字符串
- 使用 `src/mgr/pwd.html` 工具生成密码密文

### 5.2 Token 安全
- Token 使用 SHA-512 哈希算法生成
- 哈希时加入用户名、当前时间、过期时间、随机数
- Token 必须设置过期时间（deadline）
- 定期清理过期 token

### 5.3 输入验证
- 前端：验证输入格式和长度
- 后端：验证所有用户输入，防止 SQL 注入和 XSS
- 使用参数化查询，禁止字符串拼接 SQL

### 5.4 权限控制
- 管理端所有 API 需验证 token
- Token 过期需重新登录
- 敏感操作需二次确认

### 5.5 数据库文件安全
- `.db` 文件不应存放在 Web 可直接访问的目录下
- 部署时应将数据库目录移出 Web 根目录，或通过 `.htaccess`/nginx 配置禁止访问
- `.gitignore` 中应忽略 `.db` 文件，避免意外提交敏感数据


## 六、文件命名规范

### 6.1 前端文件
- HTML：小写下划线或连字符（`index.html`, `blog-list.html`）
- CSS：小写下划线或连字符（`style.css`, `blog-style.css`）
- JS：小写下划线或连字符（`main.js`, `blog-utils.js`）

### 6.2 资源文件
- 图片：小写下划线（`logo.png`, `icon_home.png`）
- 字体：小写下划线或连字符

### 6.3 PHP 文件
- API 文件：小写下划线（`user_login.php`, `blog_list.php`）


## 七、注释规范

### 7.1 文件头注释
```html
<!--
  文件名：index.html
  描述：管理端前端入口页面
  作者：JularDepick
  日期：2026-06-16
-->
```

```php
<?php
/**
 * 文件名：user_login.php
 * 描述：用户登录认证 API
 * 作者：JularDepick
 * 日期：2026-06-16
 */
```

### 7.2 函数注释
```javascript
/**
 * 用户登录验证
 * @param {string} username - 用户名
 * @param {string} password - 密码
 * @returns {Object} 登录结果，包含 token 和过期时间
 */
async function login(username, password) {
  /* ... */
}
```

### 7.3 关键代码注释
- 复杂逻辑需添加行内注释
- 注释使用中文或英文，保持项目内一致
- 及时更新注释，避免注释与代码不符

### 7.4 注释格式规范
- **跨行注释**：统一使用 `/* ... */` 格式，不使用 `//` 单行注释
- **行内注释**：使用 `/* ... */` 格式，放在代码行末尾
- **精简原则**：注释应简洁明了，避免冗余描述
- **空白控制**：避免注释中出现无用的连续空白符（多余空格、空行）
- **适用范围**：以上格式规范适用于 JavaScript 和 PHP，HTML 使用 `<!-- -->`，CSS 使用 `/* ... */`
```javascript
/* 正确示例 */
/* 用户登录验证 */
async function login(username, password) {
  const token = await fetchToken(username, password); /* 获取 token */
  return token;
}

/* 错误示例 */
// 用户登录验证  ← 不使用 // 注释
async function login(username, password) {
  /*   获取   token   */  ← 避免多余空白符
  const token = await fetchToken(username, password);
  return token;
}
```


## 八、错误处理规范

### 8.1 前端错误处理
- 网络请求需捕获异常并提示用户
- 表单验证失败需明确提示错误字段和原因
- 使用 `try-catch` 包裹可能出错的代码

### 8.2 后端错误处理
- API 返回统一格式：`{ code: 0, message: "success", data: {} }`
- 错误码规范：
  - `0`：成功
  - `1xxx`：参数错误
  - `2xxx`：认证错误
  - `3xxx`：权限错误
  - `4xxx`：业务逻辑错误（如数据不存在、状态冲突等）
  - `5xxx`：服务器内部错误
- 记录错误日志便于排查问题


## 九、开发工作流

### 9.1 功能开发流程
1. 确认需求和版本号
2. 设计数据库结构（如需）
3. 开发后端 API（如需）
4. 开发前端页面和交互
5. 设计静态生成模板与输出路径
6. 实现管理端保存内容后的静态生成逻辑
7. 验证生成后的静态博客页面可独立运行
8. 测试验证
9. 更新文档

### 9.2 代码提交规范
- 提交信息格式：`类型: 简短描述`
- 类型：`feat`(新功能), `fix`(修复), `docs`(文档), `style`(格式), `refactor`(重构), `test`(测试), `chore`(构建/工具)

### 9.3 版本发布流程（仅本地操作）
1. 确认版本号
2. 更新 README 中的版本徽章


## 十、常用命令参考

```bash
# 启动本地开发服务器（PHP 内置服务器）
# 注意：管理端访问 http://localhost:11378/mgr/
# 数据库会在首次 API 请求时自动创建，无需手动初始化
php -S localhost:11378 -t src/

# 运行测试（如有）
php test/run.php
```


## 十一、相关资源

- [PHP 官方文档](https://www.php.net/manual/zh/)
- [SQLite 官方文档](https://www.sqlite.org/docs.html)
- [MDN Web 文档](https://developer.mozilla.org/zh-CN/)
- [语义化版本](https://semver.org/lang/zh-CN/)


---

*本守则最后更新：2026-06-18 06:00:00 +08:00*
