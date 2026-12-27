# 安装拾光

**[下载 WordPress 主题安装包 gleam-0.5.0-rc.4.zip](https://github.com/yiancode/gleam-theme/releases/download/v0.5.0-rc.4/gleam-0.5.0-rc.4.zip)** · [RC4 预发布说明](https://github.com/yiancode/gleam-theme/releases/tag/v0.5.0-rc.4) · [所有版本](https://github.com/yiancode/gleam-theme/releases)

RC4 是预发布版，建议先在测试站试用。已有站点请先阅读[升级与恢复](upgrade.md)，在副本上确认备份可恢复。最低要求为 WordPress 6.4、PHP 8.1 和 mbstring。请使用仍在维护的 PHP 版本，并启用图片处理扩展。

RC4 压缩包内的文档保留打包时的内容。如其中的下载说明指向旧版，请以本页和上方预发布说明为准。

## 安装和首次设置

1. 下载上方的安装包，保留 ZIP 原样。带 `-source` 的压缩包和 GitHub 自动生成的 Source code 用于开发，不能直接作为主题上传。可按下方的[校验步骤](#校验安装包与源码)核对文件。
2. 打开「外观 → 主题 → 添加新主题 → 上传主题」，选择安装包，安装并启用。主题目录名为 `gleam`，服务器无需安装开发工具。
3. 在「设置 → 阅读」核对是否显示最新文章。若使用静态首页，先在测试站确认现有设计。在「拾光设置 → 外观」选择动态流或文章流。
4. 在「拾光设置 → 常规」设置昵称、站长用户 ID 和头像。ID 为 0 时按站点管理邮箱查找用户，默认不请求外部头像。封面在「顶部」设置。
5. 在「拾光设置 → 常规」点击「创建并发布文章列表页」。如果已有 `article` 页面，请先确认内容，手动选择「拾光 · 文章列表」模板。也可将其他已发布且使用该模板的页面 ID 填入「文章列表页 ID」。
6. 用有发布权限的账号打开前台，点击「发表」写一条公开动态。上传图片还需要媒体上传权限，文件可通过链接访问，请勿上传私密内容。再发布一篇带特色图的文章，用无痕窗口检查首页、动态和文章列表及两个详情页。
7. 可选服务逐项查看[隐私说明](privacy.md)。不配置音乐、SMTP、CDN 也能发布和阅读。

## 校验安装包与源码

只安装主题时，可用 `shasum -a 256 gleam-0.5.0-rc.4.zip` 计算安装包的 SHA-256，与同一版本的 [SHA256SUMS](https://github.com/yiancode/gleam-theme/releases/download/v0.5.0-rc.4/SHA256SUMS) 中对应文件名的值比对。

需要源码时，下载 [gleam-0.5.0-rc.4-source.zip](https://github.com/yiancode/gleam-theme/releases/download/v0.5.0-rc.4/gleam-0.5.0-rc.4-source.zip)。将两个 ZIP 和校验清单放在同一目录，运行 `shasum -a 256 -c SHA256SUMS`，两项都应返回 `OK`。若校验失败，请停止安装并从同一发布页重新下载。源码包内的 `CONTRIBUTING.md` 说明了如何使用锁文件构建主题。

## RC4 验证范围

- **移动端修复后**　在 WordPress 7.2、PHP 8.3.38、SQLite 隔离站完成 Chromium 和 WebKit 自动化回归，另做了五种屏幕宽度的布局检查。
- **真机复验**　覆盖 iPhone 15 的 Safari 和 Galaxy S23 FE 的 Chrome，检查了横屏输入、消息定位、列表返回、评论计数、组图浏览和深色模式下的媒体库显示。Safari 分享面板核对了标题，未实际发送。
- **测试限制**　真机环境限制了媒体库附件查询。从搜索、选图到预览的完整流程只在本地 Chromium 和 WebKit 的浅色、深色模式下通过。测试未接入真实第三方通知服务。
- **移动端修复前**　在 MySQL 8.4.13 上交叉验证了 WordPress 6.4、7.2 与 PHP 8.1 至 8.5 的安装和升级，共 20 组。修复后未重跑全部组合。WordPress 6.4 搭配 PHP 8.4 或 8.5 时观察到核心代码弃用提示。

## 常见问题

- **没有样式**　检查安装包内是否有 `gleam/dist/manifest.json` 和对应的 `gleam/dist/assets/` 文件。重新上传构建好的主题 ZIP 并清缓存。
- **动态 404**　先确认固定链接模式。友好链接使用站点前缀下的 `/m/`、`/topic/话题别名/`，文章列表默认 `/article/`。保存一次「设置 → 固定链接」后检查服务器重写规则。普通链接请直接使用导航。
- **图片上传失败**　检查账号上传权限、文件类型、PHP 上传限制和媒体目录写入权限。「拾光设置 → 动态」默认每条最多 9 张，单张最大 5 MB，实际还受站点配置限制。
- **登录后仍像访客**　核对站点 URL、反向代理 HTTPS 与缓存插件。登录、AJAX、个性化页面和 nonce 不能复用其他用户的缓存。
