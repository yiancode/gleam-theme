# Changelog

All notable changes to Gleam (拾光) are documented here.

## [0.5.4]

- 完善 Schema.org JSON-LD：文章与动态详情页输出完整的 `BlogPosting`（含标题、发布/修改时间、作者与封面图），首页与归档页分别输出 `Blog` 与 `CollectionPage`。
- 补齐其余 AI 爬虫 `robots.txt` 规则（新增 `Claude-SearchBot`、`Claude-User`、`Perplexity-User`、`Applebot-Extended`、`Amazonbot`、`meta-externalagent`、`DuckAssistBot`、`CCBot`），修复首页 `<title>` 在带副标题时重复拼接站名，并自动将 WordPress 默认 `sample-page` 标记为 `noindex` 且排除出站点地图。
- 补全单条动态、动态归档、分类、话题及独立列表页的 `<h1>` / `<h2>` 语义标题层级。从 0.5.3 升级无需迁移数据库，详见[升级与恢复](docs/upgrade.md)。

## [0.5.3]

- 补齐 GEO / SEO 基础设施：输出 `<meta name="description">`、非详情页 `<link rel="canonical">`，以及包含 `Organization`、`WebSite`、`Blog` / `BlogPosting` 与 `FAQPage` 的动态 Schema.org JSON-LD。
- 新增 `robots.txt` AI 爬虫规则（`GPTBot`、`OAI-SearchBot`、`ChatGPT-User`、`ClaudeBot`、`PerplexityBot`、`Google-Extended`）与 `/llms.txt` 公开内容摘要接口，并在站点设置为不鼓励搜索引擎索引时保持原样不强行放行。
- 优化首页标题层级：首页横幅站名使用 `<h1>`，动态流与文章流补充视觉隐藏 `<h2>`。从 0.5.2 升级无需迁移数据库，详见[升级与恢复](docs/upgrade.md)。

## [0.5.2]

- 修复动态与文章顶部标签栏（`.doip-tab`）在标签较多时被横向压扁换行的排版缺陷，改为单行不挤压横向滑动。
- 动态话题标签未手动指定 ID 时默认按动态数量降序排列；手动指定 ID 时保留配置顺序。
- 文章列表与分类归档页未手动指定分类 ID 时默认隐藏空分类并按文章数量降序排列，避免空「未分类」或历史空分类占位。从 0.5.1 升级无需迁移数据库，详见[升级与恢复](docs/upgrade.md)。

## [0.5.1]

- 快速切换话题时以最后一次选择为准。恢复话题失败时提示重新选择，避免继续加载未筛选的动态。
- 动态流增加「加载更多」和「重试加载」。网络中断后可重试原页，浏览器不支持自动加载时也能继续阅读。
- 同一秒发布的普通动态按编号降序排列。翻页时跳过重复卡片，保留已有点赞状态。密码保护的动态也能正确参与分页。
- 返回动态列表时按原卡片恢复阅读位置。恢复中再次前进或返回，不再丢失原话题和已加载页数。
- 补充请求取消、重复事件、分页与浏览器历史导航回归测试。从 0.5.0 升级无需迁移数据库，详见[升级与恢复](docs/upgrade.md)。

## [0.5.0]

- 统一七牛 CDN 对正文、上传目录、附件和响应式图片的源站判断。修复子目录、裸域名及非默认端口下的地址改写。
- 保留图片路径、查询参数及片段，避免重复添加 CDN 前缀或改写站外地址。新增 26 项回归测试。
- 从 RC4 升级无需数据库迁移。请参阅[升级与恢复](docs/upgrade.md)。

## [0.5.0-rc.4] — 2026-12-27

[预发布说明](https://github.com/yiancode/gleam-theme/releases/tag/v0.5.0-rc.4) · [安装与验证范围](docs/install.md)

- Pix 迁移保留正文。修复图文链接、反斜杠、媒体切换、旧附件归属及动态位置显示。
- 统一评论分页、回复和消息定位。发言入口尊重 WordPress 登录要求和文章评论状态。
- 修复文章列表回跳、普通链接导航、默认话题、筛选重试与局部刷新后的重复事件。
- 接通菜单、分类与话题筛选、分页、列表截断、铃铛和通知开关。增加发布限制校验与 Server 酱密钥移除。
- WebKit 快速切页或局部导航脚本加载中断时，普通链接仍可打开文章。
- 改善手机横屏输入和深色模式下的媒体库显示。组图支持滑动切换、缩放和拖动，关闭后回到原图位置。
- 从消息打开评论时自动收起弹窗。同步动态卡片与评论区的已审核评论总数，局部切页后更新分享标题和预览信息。
- 返回列表时恢复阅读位置、已加载的内容和话题筛选。提升标签明暗对比度，补充移动端自动化回归测试。

## [0.5.0-rc.3] — 2026-12-27

- 公开仓库地址统一为 `yiancode/gleam-theme`，WordPress 安装目录保持 `gleam`。
- 补充 Vite 预加载代码的许可，按实际打包版本更正焦点管理组件的署名。构建时核对模块、许可、仓库链接及源码包内容。
- 沿用 RC2 的功能与数据结构。升级前请备份并阅读 docs/upgrade.md。

## [0.5.0-rc.2] — 2026-12-27

- 修复 MySQL 中多人同时首次点赞可能丢失记录的问题。每次点赞或取消前锁定动态，保存失败时回滚并提示刷新。
- 保留 Pix 导入的历史点赞基数，避免首次新点赞将旧计数清空。升级不会自动改写历史数据。

## [0.5.0-rc.1] — 2026-12-27

- 开源候选版，支持独立构建主题 ZIP 和对应源码。改用本地 SVG 图标和占位头像，统一「拾光设置」和「动态」名称。
- 修复文章缩略图溢出、子目录路径、空文章页视觉检查、跨分区保存及切换主题时清空侧栏的问题。
- 显示偏好仅按允许字段导出和合并，保留既有密钥。动态直发要求发布权限。链接预览、外部播放器与在线一言需显式启用。
- 移除旧版无效的私密图标，前台明确标示公开发布。升级前请检查旧动态的实际可见性。修复小屏搜索栏溢出和子目录搜索跳转。
- 邮件继续通过 WordPress 的 wp_mail 发送，移除额外的 PHPMailer 副本。更新构建工具，移除未使用的前端依赖。
- 完整备份请另存数据库和上传目录。Pix 脚本改为默认预演，显式传入 --apply 才执行写入。

## [0.4.6] — 2026-12-14

### Changed

- 左侧「热门文章」里，既没有特色图、正文里也没有图片的条目，缩略图改用站点主人的头像，不再显示灰色图片占位。优先读常规设置里的自定义头像（`general.avatar_type` = custom 且 `general.avatar_custom` 有地址）；设置缺失时先用主题原有的 Gravatar 头像，仍没有可用地址再退回主人头像。已经有封面或正文首图的条目不变。

## [0.4.5] — 2026-12-14

### Fixed

- `/m/` 不再套文章归档模板。去掉「归档：主题」标题，改成和首页一样的话题 tab（全部 / Trending / 主题 / 日常 / 精华，全部为当前项）和片刻卡片。分页仍走 `/m/page/N/`，地址不变。空话题继续显示，不隐藏；没有内容时用原来的空状态。
- 文章正文补上 `.doip-prose` 排版：标题字号和间距、列表符号和缩进、段落和分隔线、引用、表格边框。代码块是一整块（背景、内边距、圆角、横向滚动），`pre code` 不再按行涂背景。浅色和暗色都生效。片刻卡片仍用这块样式，普通段落间距保持原样。

## [0.4.4] — 2026-12-14

### Changed

- 短篇（文章类型 `moment`）在前台统一叫「主题」：移动底栏、站点统计、搜索类型、用户菜单「写主题」、空状态，以及 `/m/` 归档标题和文档标题。地址、slug 和后台菜单名仍是 `moment` / 「片刻」。
- 左侧栏和移动底栏的「文章」改指向页面 `/article/`（`get_page_by_path('article')`，没有该页时退回 `/?post_type=post`）。首页不再把「文章」标成当前项。

## [0.4.3] — 2026-12-14

### Changed

- 暗色模式只改两处为暖石灰（Neutral B）：右侧一言卡片（`.doip-yiyan`）和社交信息图标（`.doip-social-tile`）。页面背景、左右栏、中栏、文章卡片、分类 tab、导航和页脚链接条不动。浅色模式不动。社交图标仍输出后台配置的内联 `background-color`（常见值 `#2f2f2f`），暗色规则用 `!important` 盖过它，浅色继续用这块颜色。

## [0.4.2] — 2026-12-14

### Fixed

- 鼠标移到中栏底部（包括页脚链接条上方）就会展开播放器。链接条仍固定在播放器上方，四个链接和二维码弹层可以点。指针离开链接条和播放器后收起；收起不暂停。触摸屏仍用链接条左上角的音符按钮。

## [0.4.1] — 2026-12-14

### Changed

- 页脚链接条（`footer.friend_links`，关于我 / 链接我 / 公众号 / 知识星球）从信息流末尾挪到站点页脚，每个前台页面都固定在中栏底部，不用把无限流滚到底。图片地址仍然在本页弹出二维码。版权和 ICP 留在页脚原文位置。信息流末尾不再重复这条。
- 网易云迷你播放器默认收起。桌面把鼠标移到窗口底边（链接条下方约 16px，以及左右栏的底边）时滑出，指针离开后收起；正在播放，或指针、焦点、播放列表还在播放器上时保持展开。播放器右侧有「收起」。收起只藏界面，不暂停音频；再移到底边或点底部的提示条可以重新打开。触摸屏没有悬停，左下角链接条上方有一枚小音符按钮，点按展开，播放中会用强调色提示。没有做定时弹出。

## [0.4.0] — 2026-12-10

### Fixed

- 登录成功后顶栏立刻换成用户菜单，不再依赖一次可能拿到旧 HTML 的整页刷新。匿名页面补上 `Cache-Control: private, no-store`。`wordpress_logged_in_*` 会再写到路径 `/`，域名用字符串而不是布尔 `false`，避免前台只认得到 `/wp-admin` 上的 auth cookie。反代把 TLS 卸在 nginx、PHP 看不到 `HTTPS` 时，只要站点地址是 https 且带了 `X-Forwarded-Proto`，登录也会按 Secure cookie 来写。
- 退出会清掉登录 cookie，并立刻把顶栏收回登录按钮。
- 右下角回到顶部在窄屏上抬到移动底栏之上，主题切换在桌面端仍可点。

### Added

- 消息盒子：铃铛未读数；登录用户看到自己文章和片刻下的新评论，以及别人对自己评论的回复，可以在盒子里直接回复、单条或全部标为已读。访客看到全站最新评论。已读状态记在用户 meta `_doip_inbox_last_seen` 和 `_doip_inbox_read_ids`。右侧「最新评论」包含文章和片刻。
- 网易云迷你播放器停在中栏底部，跨 PJAX 继续播放。后台沿用 `music.enabled` / `music.server` / `music.type` / `music.id` / `music.api_url`，并增加默认关闭的 `music.autoplay`。没有地址或上游失败的曲目会跳过。
- 文章置顶走 WordPress sticky；片刻置顶改记 `_doip_pinned`，编辑页有复选框，列表有「置顶」行操作。首页、`/article/`、片刻话题（含 `/topic/trending/`）和片刻流都会把置顶排在前面，并显示「置顶」标记。原先被塞进 sticky 的片刻会在首次加载时迁到这条 meta。

## [0.3.1] — 2026-12-10

### Fixed

- 桌面端（≥960px）左右侧栏改为 `position: sticky`，`top` 跟页头偏移（未登录为 0，登录后让出 WordPress 管理栏）。侧栏 `max-height` 为 `100vh` 减去该偏移，内容超出时在栏内滚动，滚动条收成 4px。960px 以下的手机和窄屏底栏布局不变。

## [0.3.0] — 2026-12-08

### Changed

- 三栏对齐 Pix `mod_third`：内容最大宽度 1280px，左右各 25%。Banner 固定 200px，昵称和简介靠右叠在封面上。暗色当前导航和分类 tab 用 `#2b48ff`，浅色导航用 `#c6dbce` / `#069d53`。
- 信息流底部链接条支持 `open_new`，并兼容 Pix 的 `sf_title` / `sf_link` / `sf_img` / `sf_open_new`。链接会去掉首尾空白。图片地址（jpg/png/gif/webp 等）点击后在本页弹出，不再跳走。
- 打赏说明 `post.donate_des` 和单张赞赏码 `post.donate_image` 可配置。Pix 的片刻详情没有打赏按钮，片刻页保持不放打赏。

### Added

- `scripts/import-pix-settings.php`：把 `pix_options` 和社交小工具映射进 `doip_settings`（支持 `--dry` 和 `--file=`）。

## [0.2.1] — 2026-12-08

### Fixed

- 登录弹窗：已经登录时先返回成功并刷新页面，不再用过期的未登录 nonce 得到 `AJAX HTTP 403`。
- 所有 AJAX 在 403 且 `code` 为 `nonce_expired` 时，先向 `doip_nonce_refresh` 取一套新 nonce，再自动重试一次。非 2xx 响应会读 JSON 里的 `data.message`，不再只显示状态码。
- 页脚备案号 `footer.footer_icp` 自动链到 https://beian.miit.gov.cn/ ，文本照常转义。

## [0.2.0] — 2026-12-08

把 0.1.0 之后已经写进仓库、但没有记进 changelog 的 Pix 对等功能，和这次让主题能以 `wp-content/themes/gleam` 上线的修正，一起记为 0.2.0。

### Fixed

- 生产构建的 Vite `base` 改为相对路径。字体、Remix Icon 和动态 chunk 跟构建产物走，不再写死 `/wp-content/themes/doip/dist/`，主题目录叫 `gleam` 时也不会 404。
- `appearance.default_dark_mode` 接到前台：首屏内联脚本先上色，避免闪白；没有本地记录时用后台默认值，访客手动切换仍写入 `localStorage`（`doip:theme`）。
- `appearance.layout_set` / `layout_width` / `theme_set` 会改前台栅格。未保存时默认双侧栏，960px 以下收起左栏，1200px 以上才同时露出右栏。
- PJAX 在未保存配置时默认开启，并在换页后同步侧栏和底栏的当前项。后台关掉后仍整页跳转。
- 文章和片刻的浏览量在输出侧栏之前累加，热门列表和正文里的数字一致。

### Changed

- 未保存时的默认外观对齐 jayspace：暗色开启、强调色 `#22bb6d`（暗色 `#816bff`）、页面底 `#ebf2ed` / `#eff2f0` / `#f6faf8`、暗色底 `#0a0c19`–`#161829`、圆角 8 / 5 / 3px。
- 中栏 banner 带昵称、简介和头像；左栏改为 Logo；右栏为一言（可刷新）加日期、社交二维码、最新评论和标签。音乐播放器仍默认关闭。
- `Tested up to` 记为 WordPress 7.1。PHP 8.4 下保持严格类型，没有为 8.4 弃用项改调用方式。

### Added

相对 0.1.0，2026 年 6 月的对等补齐（此前未写入 changelog）：

- 消息盒子、内容分类、首页 banner、社交 / 友链、从 Pix 导入的迁移脚本
- 后台备份（导出 / 导入 / 重置）以及补齐的设置项
- 富媒体片刻、评论、登录、弹窗，以及可选的 PJAX 局部刷新

## [0.1.0] — 2026-04-21

Gleam 首版。从零重写 Pix 主题的功能对等实现，对外品牌启用 "Gleam / 拾光"（内部命名空间保留 `Doip\Theme\` 以便追溯开发源流）。

### Added

#### Stage 1 · 脚手架 + 数据模型
- `moment` CPT + `moment_topic` taxonomy（层级）+ 8 个 post meta（`_doip_gallery` / `_doip_format` / `_doip_likes` / `_doip_views` / `_doip_audio` / `_doip_video` / `_doip_card` / `_doip_location`），全部 `show_in_rest => true`
- WordPress 原生 Settings API 选项页，9 tab（常规 / 顶部 / 页脚 / 外观 / 片刻 / 文章 / 音乐 / 评论 / 高级）
- 单一 `doip_settings` option key，`Options::get('moment.cat_filter')` 点式取值 + sanitize
- 3 个原生 WP_Widget：Profile / Social / PostsShow
- Bootstrap 单一入口 + PSR-4 autoload + 手写 fallback autoloader（无 vendor 也能跑）
- Customizer 骨架、MomentMeta meta box（置顶/形态切换）
- `after_switch_theme` 钩子自动清空默认 sidebar 里的 WP 内置 widget
- Vite 5 + TypeScript strict + Tailwind JIT + OKLCH 色彩系统
- PSR-12 / PHPStan level 8 / Pint / PHPUnit 配置就位

#### Stage 1.5 · 视觉壳还原
- 大圆角外层 shell + 三栏布局（200 / flex / 260）
- Remix Icon 图标系统
- 顶栏：搜索框（带"文章/片刻"下拉切换） + 通知铃铛 + 发表铅笔 + 用户头像
- 左栏：头像 + 纵向导航 + 热门文章 widget + 站点统计
- 右栏：格言 + 日期蓝渐变卡 + 社交 8 图标 + 热门 + 最新评论 + 标签云
- 右下角浮动 FAB（回到顶部 + 暗色切换）

#### Stage 2 · 片刻流 + 图片 bug 根治
- 5 个 AJAX 端点：`doip_upload_image` / `doip_moment_push` / `doip_moment_list` / `doip_moment_like` / `doip_moment_trash`
- Alpine 组件：`momentForm`（modal 多图上传 + 话题 + 字数计数）、`momentFeed`（tab 切换 + IntersectionObserver 无限加载）、`momentCard`（点赞切换）
- 图片 bug 从源头杜绝：所有 AJAX 走 `wp_send_json_success(['html' => wp_kses_post()])`，前端 `innerHTML` / `x-html` 插入，**不再用 `$(data.content)` 选择器解析**
- 上传走 `wp_handle_upload` + `wp_insert_attachment` + `wp_generate_attachment_metadata`
- 发表后实时 prepend 到流顶部

#### Stage 3 · 文章 + 详情 + 归档
- 文章三种列表样式（card / grid / normal），card 自动识别有无特色图
- 文章详情：分类标签 + 作者头像 meta + 特色图 + tags + 打赏二维码 + 上下篇 + 评论区
- 片刻详情：全宽 card + 评论区
- `category.php` / `tag.php` / `taxonomy-moment_topic.php` 三个归档模板
- 5 个 page template：posts / moment / column / links / landing
- 浏览量访问时 +1
- 分页组件（paginate_links + Remix 箭头图标）

#### Stage 4 · 评论 + 邮件 + 音乐 + CDN + SEO
- 评论 AJAX：`CommentController::submit` + `commentBox` Alpine 组件
- 算术防刷：`wp_create_nonce('doip_robot_' . $answer)` 签名 token
- 登录/访客双模式（Options 控制）
- PHPMailer SMTP 封装（`phpmailer_init` hook）
- 评论回复邮件 HTML 模板（被回复原文对比新回复）
- Server 酱推送（非阻塞 HTTP POST）
- 音乐：Rest `/music/config` + `/music/proxy`（1h transient 缓存），前端懒加载 APlayer + Meting
- 七牛 CDN 四处 filter 替换（upload_dir / attachment_url / srcset / the_content）
- Open Graph + Twitter Card meta 自动输出
- 海报生成：html2canvas 懒加载（按需拉 48 KB gzip）
- 性能：禁 `big_image_size_threshold`、剔除 medium_large/1536x1536/2048x2048、精简 wp_head

#### Stage 5 · 收尾
- 多图上传真实 E2E 通过（2 张 macOS 壁纸 → 九宫格）
- 前端 api.ts 的 object-array FormData 序列化 bug 修复（自动 JSON.stringify，后端 BaseController 自动 decode）
- PHPUnit 集成轻量测试：QiniuCdn / Nonce / SeoMeta / Perf 4 组，共 25 tests · 44 assertions
- Playwright 视觉回归：4 断点（320 / 768 / 1024 / 1440）× 4 页（home / article / post / moment）= 16 张 baseline 截图
- Lighthouse 跑首页 + 文章页（Perf 63/65、CLS 0.000、BP 100）
- README + CHANGELOG + 部署步骤

### 关键决策

- **不做数据迁移**：Pix 的 `moment_ga` / `moment_type` / `like_count` / `views` 等 meta 不兼容；用户选择清空重来
- **抛弃 Codestar Framework**：改用 WP 原生 Settings API
- **Alpine + Tailwind + Vite** 替代 Pix 的 jQuery + UIKit + FancyBox + PJAX + 15+ 个 JS 插件直接引入
- **所有 AJAX 返回 `wp_send_json_success(['html' => ...])`** — Pix 图片 bug 的根因（`json_encode(['content' => $html])` + `$(data.content)`）从源头不会再现

### 鸣谢

以下为 0.1.0 的历史记录。当前发行包的组件及许可见[第三方声明](THIRD_PARTY_NOTICES.md)。

- [Pix](https://pixit.cn/202) by Fuzzz — 视觉与交互启发
- [Underscores](https://underscores.me/) — WP 主题结构参考
- [Remix Icon](https://remixicon.com/) — 开源图标
- [APlayer](https://github.com/DIYgod/APlayer) + [MetingJS](https://github.com/metowolf/MetingJS) — 音乐播放器
