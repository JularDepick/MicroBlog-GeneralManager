<div align="center">

# MicroBlog-GeneralManager

[![Version](https://img.shields.io/badge/Version-1.0-green)](https://github.com/JularDepick/MicroBlog-GeneralManager/releases/tag/v1.0)
[![Copyright](https://img.shields.io/badge/Copyright-JularDepick-0066AA)](./COPYRIGHT)
[![AGPL-3.0-or-later](https://img.shields.io/badge/License-AGPL--3.0--or--later-yellow)](./LICENSE)
[![Commercial](https://img.shields.io/badge/Commercial-Closed--Source_Paid-red)](./COMMERCIAL.md)

[[English]](./README.md)
[[简体中文]](./README_zh-CN.md)

</div>

一款个人微博客管理工具，配备预设的通用模板，可实现博客的在线管理以及静态网页的动态生成。

📖 **[查看详细使用帮助](./HELP_zh-CN.md)**


# 功能特性

- 博客在线管理：通过管理端创建、编辑、复制、删除博客
- 静态页面生成：支持独立 SPA 模式和依赖模板模式
- 模板系统：可自定义博客模板，快速生成统一风格的页面
- 权限管理：灵活的权限控制机制
- 安全认证：基于 Token 的用户认证机制
- 纯前端展示：博客空间主页无需后端，纯静态部署

# 快速开始

## 环境要求

- PHP 7.4+（需启用 SQLite3 扩展）
- Web 服务器（如 Apache、Nginx）或 PHP 内置服务器

## 安装步骤

1. 克隆项目到本地
   ```bash
   git clone https://github.com/JularDepick/MicroBlog-GeneralManager.git
   cd MicroBlog-GeneralManager
   ```

2. 启动本地开发服务器
   ```bash
   php -S localhost:11378 -t src/
   ```
   数据库会在首次 API 请求时自动创建，无需手动初始化。

3. 访问管理端
   - 管理端地址：http://localhost:11378/mgr/
   - 博客空间主页：http://localhost:11378/

## 使用流程

### 1. 配置管理员账户

编辑 `src/mgr/api/account.php`，使用 `pwd.html` 工具生成密码哈希：

1. 访问 http://localhost:11378/mgr/pwd.html
2. 输入盐值、用户名、密码
3. 点击"生成哈希"
4. 将密文复制到 `account.php` 对应位置

### 2. 登录管理端

1. 打开 http://localhost:11378/mgr/
2. 输入配置的用户名和密码
3. 点击"登录"

### 3. 创建博客

1. 点击"新建博客"按钮
2. 填写标题、话题（可选）、选择模板和生成模式
3. 输入博客内容（支持 Markdown 和 HTML）
4. 点击"创建"

### 4. 生成静态页面

1. 在博客列表中点击"生成"按钮
2. 等待生成完成
3. 点击编号链接查看生成的博客

### 5. 访问博客主页

打开 http://localhost:11378/ 查看所有已生成的博客。

# 技术栈

- **前端**：HTML + CSS + JavaScript（ES6 模块）
- **后端**：PHP
- **数据库**：SQLite3
- **认证**：SHA-512 哈希 + Token 机制

# 项目结构

```
MicroBlog-GeneralManager/
├── src/                          # 功能性源码目录
│   ├── index.html                # 博客空间主页
│   ├── main.js                   # 博客空间主页逻辑
│   ├── style.css                 # 博客空间主页样式
│   ├── mgr/                      # 管理端
│   │   ├── index.html            # 管理端前端入口
│   │   ├── main.js               # 管理端前端主逻辑
│   │   ├── style.css             # 管理端前端样式
│   │   ├── pwd.html              # 密码哈希工具
│   │   ├── blank/                # 空白模板源文件
│   │   │   └── default/          # 默认模板
│   │   └── api/                  # 管理端 PHP API
│   │       ├── .config.php       # 站点配置
│   │       ├── account.php       # 账户配置
│   │       ├── sqlite-db/        # SQLite 数据库文件目录
│   │       └── *.php             # API 端点
│   ├── pages/                    # 生成的博客页面目录
│   └── temp/                     # 生成过程临时目录
├── AGENTS.md                     # Agent 开发守则
├── HELP.md                       # 详细使用帮助
├── README_zh-CN.md               # 中文 README
├── README.md                     # 英文 README
├── COPYRIGHT                     # 版权声明
├── LICENSE                       # 开源许可证
├── COMMERCIAL.md                 # 商业许可说明
└── .gitignore                    # Git 忽略配置
```


# 许可证

本项目采用 [AGPL-3.0-or-later 许可证](./LICENSE/MIT)

版权所有 &copy; 2026 [JularDepick](https://github.com/JularDepick/)，详见 [COPYRIGHT](./COPYRIGHT)
