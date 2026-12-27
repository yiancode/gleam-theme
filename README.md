# Gleam 拾光

一个给独立创作者的 WordPress 主题。手机上随手发一条图文动态，回到书桌写成长文。两种内容都留在自己的网站里。

**[下载 WordPress 主题安装包（v0.5.0-rc.3）](https://github.com/yiancode/gleam-theme/releases/download/v0.5.0-rc.3/gleam-0.5.0-rc.3.zip)**　·　[预发布说明](https://github.com/yiancode/gleam-theme/releases/tag/v0.5.0-rc.3)　·　[所有版本](https://github.com/yiancode/gleam-theme/releases)

当前公开下载保留 RC3。main 已进入 RC4 候选阶段，安装包名称为 `gleam-0.5.0-rc.4.zip`。新版本公开后请从发布页选择对应版本。建议先在测试站试装，已有站点请先[备份并确认可恢复](docs/upgrade.md)。

[安装与常见问题](docs/install.md) · [升级与恢复](docs/upgrade.md) · [隐私说明](docs/privacy.md) · [更新记录](CHANGELOG.md)

![拾光首页](screenshot.png)

[手机动态流](docs/mobile.png) · [手机夜间阅读](docs/mobile-dark.png) · [桌面文章列表](docs/desktop-dark.png)

## 从这里开始

1. 下载 [gleam-0.5.0-rc.3.zip](https://github.com/yiancode/gleam-theme/releases/download/v0.5.0-rc.3/gleam-0.5.0-rc.3.zip)，保留 ZIP 原样。请勿上传开发源码或 GitHub 自动生成的 Source code。
2. 在 WordPress 的「外观 → 主题 → 添加新主题 → 上传主题」选择安装包并启用。最低环境为 WordPress 6.4、PHP 8.1，建议使用仍在维护的 PHP 版本。
3. 在「拾光设置 → 常规」填写站点资料，创建或选择文章列表页。用有发布权限的账号登录前台，发出第一条公开动态。

想参与测试，可以下载[试装资料包](https://github.com/yiancode/gleam-theme/releases/download/v0.5.0-rc.3/gleam-0.5.0-rc.3-trial-kit.zip)，解压后按里面的指南体验。普通问题请[提交反馈](https://github.com/yiancode/gleam-theme/issues/new/choose)，涉及安全或隐私的问题请[私下报告](https://github.com/yiancode/gleam-theme/security/advisories/new)。

公开版 RC3 的[完整源码](https://github.com/yiancode/gleam-theme/releases/download/v0.5.0-rc.3/gleam-0.5.0-rc.3-source.zip)与[校验清单](https://github.com/yiancode/gleam-theme/releases/download/v0.5.0-rc.3/SHA256SUMS)可单独下载。将安装包、源码包和校验清单放在同一目录，运行 `shasum -a 256 -c SHA256SUMS` 核对两个 ZIP。

## 两种写作节奏

- **记录生活**　前台直接发布图文动态，支持九宫格、话题、置顶、点赞、评论与消息。
- **写一篇文章**　支持三种列表样式、分类与标签、文章封面和正文排版。
- **设计自己的空间**　手机底部导航、桌面侧栏、明暗模式、封面、社交链接及可选外部服务。

切换主题后，动态管理入口和独立链接可能暂时不可用。切换前请备份。显示偏好导出不含密钥和内容。Pix 老用户请先看[试迁移说明](docs/migration-pix.md)。

## 开发与贡献

查看[贡献指南](CONTRIBUTING.md)了解构建版本、浏览器检查和提交方式。权限、隐私或数据泄露问题请按[安全报告说明](SECURITY.md)私下反馈。

推荐 PHP 8.3、Composer 2、Node 26、pnpm 11、Python 3.9+。安装包检查使用 Gitleaks 8。

```sh
composer install
pnpm install --frozen-lockfile
pnpm build
bash scripts/release.sh
python3 scripts/verify-release.py
```

构建产物位于 dist 和 release，脚本不会部署站点。开发调试需在本机 WordPress 打开 WP_DEBUG，并在主题根目录添加 .vite-dev 后运行 pnpm dev，结束后删除标记。构建源码请下载同一版本的 source ZIP。

## 授权与致谢

Copyright © 2026 yian. Gleam is free software under the GNU General Public License, version 2 or (at your option) any later version. See [LICENSE](LICENSE).

感谢 Pix 作者 Fuzzz 带来的交互灵感。第三方组件保留各自授权，详见[资源与许可声明](THIRD_PARTY_NOTICES.md)。
