# 参与拾光

欢迎从[安装体验](docs/install.md)、键盘与读屏体验、中文文案和翻译开始。反馈时请注明测试环境、操作顺序和实际结果。涉及隐私或权限的问题请阅读[安全报告说明](SECURITY.md)。

## 本地开发

请在个人测试站使用虚构内容，关闭对外邮件和推送。前台发出的动态会公开。不要提交站点数据库、配置导出、用户截图或真实联系方式。

候选版构建环境为 PHP 8.3.38、Composer 2.11.4、Node.js 26.14.0、pnpm 11.29.1、Python 3.15.2、Gitleaks 8.30.1。PHP 需有 mbstring、DOM、XML 和适用的媒体处理扩展。开发工具的 PHP 要求可能高于主题运行要求。

```sh
composer install --no-interaction
pnpm install --frozen-lockfile
pnpm build
vendor/bin/phpunit
pnpm test:unit
bash scripts/release.sh
python3 scripts/verify-release.py
```

完整发布检查包括 PHP 单测、Pint、PHPStan、前端单测、类型检查、ESLint、Stylelint、Vite 构建、独立目录生产依赖安装、两份文件树的敏感信息扫描、ZIP 结构和校验值核对。首次运行需要访问依赖源。脚本仅在本地生成文件。检查已生成的 ZIP 时，请在对应版本的源码目录运行，安装包中的主题源码和源码 ZIP 必须与本地文件逐字节一致。

发行仓库使用 `yiancode/gleam-theme`，WordPress 主题目录使用 `gleam`。手动检出到测试站时，指定后者为目标目录。更新依赖后请核对 Vite 构建模块和上游预打包组件，必要时一起更新 THIRD_PARTY_NOTICES.md 及 scripts/build-release-assets.mjs。保留每个随包组件的许可与版权说明，并检查 pnpm 锁文件和上游内嵌版本的差异。

## 浏览器回归

在测试站启用候选主题，创建文章列表页，并至少发布一篇有封面的文章和一条带图动态。准备 Chrome，或先执行 `pnpm exec playwright install chromium` 再去掉下列命令中的 DOIP_CHANNEL。

```sh
DOIP_BASE=http://127.0.0.1:8080/blog/ DOIP_CHANNEL=chrome pnpm test:e2e
```

地址需含站点完整路径。默认使用访客窗口检查 5 种宽度下的首页、文章页、文章详情和动态详情。自定义路径可设置 DOIP_ARTICLE_URL、DOIP_POST_URL、DOIP_MOMENT_URL。登录回归仅使用一次性本机账号，从环境注入 DOIP_USER、DOIP_PASSWORD 并设置 DOIP_LOGIN=1。请先确认测试站地址和表单归属。截图保存在 tests/e2e/.artifacts，不要直接把整份目录附到 Issue。

性能分析为可选检查。若环境中已有 Lighthouse CLI，在同样的测试站设置 DOIP_BASE 后运行 `node tests/e2e/lighthouse.mjs`。主题安装、打包和浏览器回归均不依赖该工具。发布前另运行 `composer audit --locked` 和 `pnpm audit`，记录告警的依赖路径并复核处理结果。

## 隔离发布回归

`tests/e2e/publishing.mjs` 会写入动态、图片和评论。请使用仅监听 127.0.0.1 的全新临时 WordPress，关闭站外网络和发信，保留一篇默认文章，启用友好链接、拾光和默认设置。只在这份临时站的 wp-config.php 中启用 `WP_ENVIRONMENT_TYPE` 为 `local` 和 `GLEAM_FIXTURE` 为布尔值 `true`。设置 WP_ROOT 为临时站根目录，DOIP_IMAGE 为测试 PNG 的完整路径。DOIP_USER、DOIP_PASSWORD 仅在本机为临时管理员注入。测试后销毁临时站。

```sh
export DOIP_FIXTURE=disposable DOIP_BASE=http://127.0.0.1:8080 DOIP_CHANNEL=chrome DOIP_OFFLINE=1
php tests/e2e/fixture.php
node tests/e2e/publishing.mjs
DOIP_POST_URL=longnote/ DOIP_MOMENT_URL=m/first-check/ pnpm test:e2e
```

## 提交变更

- 一个 PR 处理一个问题，写清验证步骤、预期和已知限制。对布局变化附脱敏截图，至少覆盖 320px 和桌面宽度。
- 新文件需要进入发行源码时，逐项审查并更新 scripts/release-files.txt。新增运行时非 PHP 文件还需更新 scripts/verify-release.py 的安装清单。
- 不直接改动 dist 或生成的图标样式。修改图标后运行 `pnpm build:icons`。新增依赖随附来源、版本、许可和所需声明。
- 保持原有内容类型、字段、选项和路由兼容。涉及迁移的 PR 需提供预演、重复运行和备份恢复记录。
- 请确保你有权按项目的 GPL-2.0-or-later 条款提供贡献。外部素材应单列来源和授权。
