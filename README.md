# ComBox - 一款专注阅读的极简 Typecho 主题


## 主题简介

ComBox 是一款由 [aijun](https://aijun.org/) 制作的 Typecho 主题，也是我自用的 Typecho 主题模板。主打极简单栏布局与专注阅读体验。主题无 jQuery、无构建依赖、无独立后端，**全部前端资源（JS / CSS / 字体 / 图片）本地内置，无任何站外资源请求**，纯 Typecho 模板 + 原生 CSS/JS 实现，安装即用。主题没有对 IE 及较老的浏览器做兼容性。

ComBox 主题演示地址：[https://aijun.org/](https://aijun.org/)

ComBox 主题介绍详情：[https://aijun.org/ComBox-Theme/](https://aijun.org/ComBox-Theme/)

ComBox 主题使用帮助：[http://combox.nipang.cn/](http://combox.nipang.cn/)

ComMDeditor，是 ComBox 主题配套插件（非必须），目的是在后台 Markdown 编辑器工具栏追加短代码快捷按钮。
[ComMDeditor 仓库与下载](https://github.com/com-box/ComMDeditor)

目前主题没有相关的交流群，在使用过程中遇到问题可以直接到 [我的博客](https://aijun.org/ComBox-Theme/) 留言反馈，或在 GitHub 仓库提交 Issue。

## 安装

1. 下载 [Releases](https://github.com/com-box/ComBox/releases) 里的最新 zip 安装包，解压到 Typecho 的 `usr/themes/` 目录；
2. 登录 Typecho 后台 → 控制台 → 网站外观 → 启用 **ComBox**。

**环境要求**：Typecho 1.2.0+、PHP 7.4+。

## 功能特性

### 外观与主题

- Light / Dark 双配色，后台可设「跟随系统 / 浅色 / 深色」默认策略
- 访客可手动切换主题，选择结果记忆在本地（localStorage），未手动选择时自动跟随系统
- `<head>` 内联防闪烁脚本，深色用户刷新不闪白（FOUC）
- 多语言界面：简体中文 / 繁體中文 / English 三套界面语言，后台可设默认语言（或按浏览器偏好自动识别），顶栏可显示语言切换按钮
- 本地字体：简体（阿里巴巴普惠体）、繁體（Ali Sans TC）、英文（Ali Sans）正文字体按当前语言按需加载，代码/标签用 Ioskeley Mono（4 字重），全部 woff2 本地加载
- 内联 SVG 图标系统，`currentColor` 自动跟随明暗配色
- 完整响应式：桌面端左侧固定工具栏 + 顶栏，移动端底部横排工具栏

### 布局与排版

- 极简单栏布局，内容居中（最大宽度 ~940px），阅读专注
- 首页文章卡片流：标题、日期、摘要、标签、阅读量、评论数
- 置顶文章通过自定义字段 `pinned=on` 实现，无需插件

### 文章页

- 悬浮文章目录（ToC）：宽屏右侧吸附，自动解析 H2~H6 标题生成，滚动高亮当前章节，无标题时自动隐藏
- 面包屑导航：首页 / 分类 / 当前文章
- 文章信息：发布日期、阅读量、评论数、编辑链接（仅登录可见）
- 引用卡片：文章末尾显示来源 / 版权信息（博主头像 + 标题 + 网址 + 版权协议），可通过自定义字段控制显示/隐藏
- 互动栏：点赞按钮 + 分享面板（微博 / QQ 空间 / Twitter / 二维码）
- 上一篇 / 下一篇导航
- 代码块 macOS 风格窗口化（红黄绿点 + 语言标签 + 复制按钮）
- 图片灯箱：正文中大于 250px 的图片点击打开沉浸式查看（多图切换 / 缩放 / 旋转）
- 图片懒加载：正文图片三档可选——关闭 / 原生 `loading="lazy"` / 兼容性 `data-src`，相册页与 `[gallery]`、`[figure]` 缩略图同步生效，单图可加 `no-lazy` 排除
- 文章摘要字数后台可配置（默认 200 字）

### 站内功能

- 站内搜索：顶栏搜索按钮（快捷键 `/`），前端实时过滤标题与摘要，索引按需加载并缓存
- RSS 订阅入口（顶栏图标）
- 回到顶部（长页面滚动后出现，CSS 默认隐藏防止首屏闪烁）
- 嵌套评论，最深 **5 层**，回复表单随位置自动调整样式
- 博主评论徽章：文章作者发表评论或回复时，名字后自动显示蓝色「博主」标签
- 待审评论显示「待审」标签（浅色模式深底浅字、深色模式浅底深字）
- User-Agent 安全截断：自动截断过长的客户端 UA（如 QQ/微信内置浏览器），防止数据库写入失败
- 404 错误页：便签纸风格设计（胶带装饰 + 横线纸背景 + 微旋转），支持明暗模式
- 站外链接自动 nofollow：正文站外链接自动添加 `rel="noopener nofollow"`（友链页除外）
- 友链有效性检测：自动批量探测（周期 1–7 天可配），头像状态点标识正常 / 不确定 / 失效，失效卡片灰化并自动加 nofollow，页面渲染零网络请求

### 后台与管理

- 「设置外观」页左侧悬浮**选项目录** + 右侧内容按 6 组分类，字段再多也不迷路
- 主题配置支持 **JSON 导入 / 导出**，换主题、换机器一键迁移
- 友情链接提供**可视化编辑器**，无需手写 JSON
- 页面顶部自动显示当前主题版本
- 兼容 [XCaptcha](https://github.com/CairBin/XCaptcha) 评论验证码插件（启用即生效，无需改主题）
- 头部 Meta 输出逐项开关：`description` / `keywords` / `generator` / `rss2` / `social` 等 12 项按需勾选，默认仅输出 `description` / `keywords`
- 自定义 Gravatar 头像源（国内可用 cravatar.cn 加速）

### SEO 与社交

- OG 标签：自动生成 Open Graph 标签（title / description / url / image / type）
- Twitter Card：`summary_large_image` 卡片
- Canonical URL：所有页面输出唯一 canonical 标签
- 自定义 description / keywords：文章/页面级别 SEO 字段，留空自动回退
- RSS 订阅：全文输出

## 代码高亮

采用 Gruvbox 配色方案：Gruvbox Light（浅色，奶油纸底 `#fbf1c7`）与 Gruvbox Dark（深色，`#171412`）自动适应主题模式，默认跟随系统 / 站点主题，访客手动切换后同步生效。高亮库为本地内置的 highlight.js 11.9.0（`assets/js/highlight.min.js`），仅文章 / 独立页面加载，无需外网。


## 短代码扩展

主题在标准 Markdown 基础上扩展了多种短代码语法，用于丰富文章内容的展示效果。

### 提示框（Alerts）

六种类型的提示框，支持自定义标题：

```
[note]普通提示信息[/note]
[tip]使用技巧[/tip]
[warning]注意事项[/warning]
[important]重要内容[/important]
[caution]小心操作[/caution]
[danger]危险操作警告[/danger]
```

带自定义标题：

```
[note|温馨提示]这是一条带标题的提示[/note]
```

### 高亮标记

使用 `==` 包裹文字标记为高亮：

```
这是 ==高亮文字== 效果
```

### 键盘按键

两种语法标记键盘按键：

**方式一：`[[key]]` 简写语法**

```
按 [[Ctrl]]+[[C]] 复制内容
按 [[Ctrl]]+[[Shift]]+[[Esc]] 打开任务管理器
按 [[ Enter ]] 确认（允许内部空格）
```

**方式二：`[kbd]key[/kbd]` 短代码**

```
按 [kbd]Ctrl[/kbd]+[kbd]C[/kbd] 复制内容
按 [kbd] Ctrl+Shift+Esc [/kbd] 打开任务管理器
```

### 缩写定义

使用 Markdown 原生缩写语法定义，鼠标悬停显示全称：

```
*[HTML]: 超文本标记语言
*[CSS]: 层叠样式表
*[JS]: JavaScript 编程语言

这是一段包含 HTML 和 CSS 的文字。
```

渲染后缩写文字带蓝色虚线下划线，鼠标悬停显示完整名称。

### 按钮（Buttons）

七种类型的按钮短代码：

```
[button url="https://example.com" type="light"]线框按钮（默认）[/button]
[button url="https://example.com" type="blue"]蓝色按钮[/button]
[button url="https://example.com" type="green"]绿色按钮[/button]
[button url="https://example.com" type="grey"]灰色按钮[/button]
[button url="https://example.com" type="red"]红色按钮[/button]
[button url="https://example.com" type="yellow"]黄色按钮[/button]
[button url="https://example.com" type="dark"]深色按钮[/button]
```

`type` 可省略，默认为 `light`（线框按钮）。按钮在新标签页打开链接。

### 相册（Gallery）

三种模式展示图片相册：

**模式一：指定附件 ID**

```
[gallery ids="128,129,130" columns="3"]
```

附件 ID 可在后台「管理 → 附件」中查看。

**模式二：自动拉取当前文章所有附件**

```
[gallery ids="all" columns="3"]
```

**模式三：标签内图片**

```
[gallery columns="4"]
![描述1](/pic/01.jpg)
![描述2](/pic/02.jpg)
![描述3](/pic/03.jpg)
[/gallery]
```

`columns` 可省略（默认 3 列），最大支持 6 列。相册支持点击灯箱查看。

### 图片展示（Figure）

带描述的图片展示，点击图片打开灯箱，描述显示在左下角胶囊标签中：

```
[figure src="图片地址.jpg" alt="替代文字"]
图片描述，支持 **加粗** 和 [链接](https://example.com)
[/figure]
```

- `alt` 可省略
- 图片居中展示，宽度自适应，超出内容区域时自动 100% 显示
- 描述支持 HTML（加粗、链接等），显示在左下角半透明毛玻璃胶囊中
- 明暗模式自动适配背景色
- 基于原生 `<figure>/<figcaption>` 实现，点击自动触发灯箱查看

### 折叠面板（Collapse）

可折叠/展开的内容面板，默认折叠，支持自定义标题和默认展开：

```
[collapse title="点击查看折叠内容"]
这就是被折叠的内容。
[/collapse]

[collapse title="默认展开" open="1"]
这就是被折叠的内容。
[/collapse]
```

- `title` 可省略，默认显示「点击展开」
- `open="1"` 时默认展开，否则默认折叠
- 基于原生 `<details>/<summary>` 实现，无需 JavaScript

### 下载按钮

```
[download url="https://example.com/file.zip" size="12.5 MB"]下载文件[/download]
```

`size` 可省略，显示为带图标的下载按钮。


## 目录结构

```text
combox/
├── index.php            首页模板 & 主题入口（版本号唯一来源 @version）
├── post.php             文章详情页（面包屑 + 正文 + ToC + 引用卡片 + 互动栏 + 评论）
├── page.php             通用独立页面
├── page-about.php       关于页（带博客信息，文章数 + 评论数 + 总阅读量 + 标签数）
├── page-archive.php     归档页（按年份分组，独立页面模板）
├── page-links.php       友情链接页（卡片网格，独立页面模板）
├── page-photo.php       相册页（简洁的独立的相册页模板）
├── category.php         分类列表页（带分页）
├── tag.php              标签列表页
├── comments.php         评论模块（嵌套评论渲染 + 表单）
├── header.php           公共头部：SEO / OG / 左侧工具栏 / 顶栏 / 主题预加载脚本
├── footer.php           公共底部：搜索浮层 / 回顶按钮 / TOC 面板
├── functions.php        主题函数、设置面板（分组布局）、主题钩子
├── 404.php              404 错误页（便签纸风格）
├── screenshot.png       后台外观预览图
├── README.md            说明文档
├── LICENSE              MIT 许可协议
├── languages/           多语言语言包
│   ├── en.php           English
│   ├── zh-CN.php        简体中文（兜底语言包）
│   └── zh-TW.php        繁體中文
└── assets/
    ├── css/
    │   └── main.min.css        主题样式：配色变量 / 布局 / 代码窗 / ToC / 灯箱 / 评论 / Gruvbox 代码高亮配色等
    ├── js/
    │   ├── main.min.js         全部前端交互（原生 JS，无依赖）
    │   ├── qrcode.js           本地二维码生成库（分享海报使用）
    │   └── highlight.min.js    highlight.js 11.9.0 主包（本地化）
    ├── share/
    │   └── 1.jpg ...           无文章图片时使用的 2:1 随机海报封面（以阿拉伯数字命名）
    ├── fonts/
    │   ├── AliPuHuiTi_Regular.woff2   简体中文正文字体（7000常用字）
    │   ├── AliSansTC.woff2            繁體中文正文字体（V1.1.1新增）
    │   ├── AliSans_Regular.woff2      英文字体（V1.1.1新增）
    │   ├── IoskeleyMono-*.woff2       等宽字体（代码 / 标签用，4 字重）
    │   └── Nunito-Black.woff2         分享海报左上角名称专用字体
    └── img/
        ├── avatar.svg          缺省头像（友链 / 引用卡片）
        ├── default.png         分享链接时候，缺省默认图片（按需修改成自己的）
        ├── sharelogo-*.png     分享海报图右上角的LOGO图（按需修改成自己的）
        └── xuan-*.png          分享海报图上的装订装饰
```

**独立页面模板**

`page-about.php`、`page-archive.php`、`page-links.php`、`page-photo.php` 为带 `@package custom` 的独立页面模板，需在后台创建独立页面后指定：

1. 后台 **管理 → 独立页面 → 新增**
2. 填写标题（如「归档」「友情链接」），正文可留空
3. 右侧「高级选项 → 模板」下拉选择对应模板
4. 发布后访问该页面地址即可

| 页面标题 | 缩略名（slug） | 模板 | 用途 |
|---|---|---|---|
| 归档 | `archives` | 归档页 | 按年份展示全部文章 |
| 友链 | `links` | 友链页 | 展示友情链接 |
| 关于 | `about` | 关于页 | 关于本站 / 博主 |
| 相册 | `photo` | 相册页 | 单页相册展示 |

创建后，左侧浮动工具栏会自动识别并显示对应图标。


## 更新记录

### ComBox 1.1.1

更新日期：2026-11-22，更新内容：

- **新增**图片懒加载，后台「文章相关 → 图片懒加载」三档可选，控制文章 / 独立页面正文内图片的加载时机。原生图片懒加载：给图片加浏览器原生 `loading="lazy"`，零 JS、性能最好，Chrome 77+ / Safari 16.4+ 等现代浏览器支持，旧内核会自动忽略（当作立即加载）；兼容性图片懒加载：把 `src` 换成 `data-src`，由主题脚本在图片接近可视区时才请求，兼容不支持原生懒加载的旧浏览器，但需要浏览器开启 JavaScript，且 `src` 不在初始 HTML 中，对搜索引擎图片收录略有影响。想排除某张图片（如首屏大图）时，给它加 `class="no-lazy"` 或 `data-no-lazy` 属性。
- 懒加载与既有功能打通：灯箱取图新增 `data-src` 兜底（未换回 `src` 时也能正常放大），相册 / `[figure]` 的缩略图照常可用；分享海报封面仍在服务端从原始内容提取，不受影响
- 相册页 `page-photo.php` 的缩略图并入同一套规则：不再写死 `loading="lazy"`，改由设置决定；兼容模式下 `display:none` 的未激活相册面板不参与预载，切换到该标签时才加载对应缩略图
- **优化**正文图片不再无条件懒加载：1.1.0 里 `combox_filter_html()` 会给所有正文图片强行加 `loading="lazy" decoding="async"`，现在完全交由该设置决定，因此**升级后默认（关闭）状态下图片是立即加载的**，需要懒加载请手动选择「原生」或「兼容性」
- **优化**`[figure]` 短代码与 `[gallery]` 相册不再写死 `loading="lazy"`，统一由懒加载设置控制
- **修复**兼容性懒加载不能用 `IntersectionObserver` 实现的原因记录在案：尚未加载的图片尺寸为 0×0，而 IO 对**零面积目标**永远返回 `isIntersecting=false`（与 threshold 无关），会形成「等它进视口 → 它没有尺寸 → 永远不进视口」的死循环，故改用位置计算 + rAF 节流
- 修复老内核（Android 7.x / Chromium < 57）下图标错位：这些内核不认 `display:grid`，导致顶栏 RSS、底部工具栏、分页箭头等**用 `<a>` 实现的图标按钮**图标贴在左上角（`<button>` 因 UA 默认居中而未受影响）。图标按钮的居中已统一改为 flexbox，现代浏览器渲染结果不变

### ComBox 1.1.0

更新日期：2026-11-11，更新内容：

- 新增多语言支持：简体中文 / 繁體中文 / English 三套界面语言；按语言分级加载本地字体：简体阿里巴巴普惠体 / 繁体 Ali Sans TC / 英文 Ali Sans，每种语言只下载自己的一包；分享海报 Canvas 同步使用对应字体栈
- 新增头部 Meta 输出后台可配置：`$this->header()` 的 12 项（generator / template / pingback / xmlrpc / wlw / rss1 / rss2 / atom / social / antiSpam / description / keywords）逐项勾选，默认仅 description / keywords；commentReply 固定关闭
- 新增友链有效性检测：自动批量探测（默认每 3 天、1–7 天可选），头像右下角状态点（绿=正常 / 灰=不确定 / 红=失效，14px 圆点）；失效卡片名称与描述灰化（头像保持原色），仍可正常点击并自动加 `rel="nofollow"`；页面渲染零网络请求
- 优化友链头像兜底：头像加载失败自动替换为默认头像 `avatar.svg`，不留破图
- 后台「友情链接」组新增 3 项配置（检测开关 / 周期 / 证书错误处理）+ 检测触发 URL / 环境自检 URL / token 只读展示

### ComBox 1.0.7

更新日期：2026-11-04，更新内容：

- **新增**：站外链接统一新窗口打开：正文与评论区（评论作者链接、评论内容）共用同一套规则，自动补 `target="_blank"` 与 `rel="noopener nofollow"`，评论内容额外标记 `ugc`（用户生成内容）；站内链接、`#锚点`、`mailto:`/`tel:` 不受影响，作者已显式写的 `target` 不覆盖
- **新增**：新装 Typecho 环境点赞功能开箱即用：`agree` 列（非 Typecho 原生字段）不存在时首次访问自动建列，不再报 `SQLSTATE[42S22] Unknown column` 错误
- 修复：评论昵称含引号 / 尖括号时破坏 HTML 结构的问题：头像 `alt` 与作者名统一 `htmlspecialchars` 转义
- 优化：清理分类 / 标签模板中永不生效的置顶判断等冗余代码

### ComBox 1.0.6

- 全面重构文章分享交互：点击「分享」打开响应式双栏浮层，左侧海报预览、右侧下载/复制/社交分享
- 新增 1500×2400 高清分享海报：Canvas 在浏览器端实时生成，支持浅色与暗色两套设计
- 海报动态写入文章标题、最多 4 行摘要、2:1 封面、分类、日期、作者、头像、站点副标题和二维码
- 封面按「文章指定头图 → 正文首图 → `assets/share/` 随机图 → 色块」顺序回退，外链图片跨域失败时自动降级
- 标题最多显示 2 行、摘要最多显示 4 行，超出部分自动显示省略号；桌面端与手机端自适应
- 新增高清 PNG 下载、文章链接复制、微信 / 微博 / QQ 空间分享，以及海报全屏预览
- 二维码改为本地 `qrcode.js` 实时生成，移除第三方二维码服务依赖
- 修复：加密文章（密码保护）解锁表单无法使用的问题：改为主题自绘解锁卡片（居中卡片 + 密码错误提示 + 自动聚焦），密码错误不再触发 403 整页报错，跳转采用 303 状态码
- 修复：灯箱首次打开时右上角关闭按钮周围出现白色描边圈的问题；同时修复关闭后重开灯箱时焦点丢失（visibility 过渡期间 `focus()` 静默失败）
- 修复：全模板代码审计：修复滚动锁失效（弹窗打开时背景仍可滚动）、页脚标签未闭合、引用不存在的样式文件、相册 `alt` 未转义（XSS）、友链 `javascript:` 协议注入等 8 处隐患
- 优化：后台撰写 / 编辑页自定义字段排版：输入框 100% 宽度、字段名样式与描述间距修正
- 优化：页脚版本号改为显示 X.Y 形式（如 `1.0`），版本号异常时不再输出空字符串
- 优化：`code` / `pre` 内的所有短代码原样输出，不再被解析（占位符屏蔽机制）
- 优化：评论内容严格按后台「设置 → 评论 → 允许的 HTML 标签和属性」渲染，围栏代码块按声明的语言高亮

### ComBox 1.0.5

- 新增 `[figure]` 图片展示短代码：居中展示 + 灯箱查看 + 左下角胶囊描述（毛玻璃效果，明暗模式自适应）
- 评论系统优化：修复分页页面（/comment-page-1）CSRF Token 验证失败问题；重写评论回复模块为零依赖 JS 垫片，替代 ~80 行内联脚本
- 缓存策略统一为 `filemtime()` 文件时间戳，替代固定版本号
- 代码高亮样式改为按页面类型条件加载（文章/独立页面），修复 highlight.min.css 未加载的问题
- 移除 footer.php 死代码、简化 header.php 主题 URL 获取逻辑
- CSS 优化：修复 `.entry figcaption` / `.entry a` 选择器优先级冲突，确保 `[figure]` 描述样式正确生效

### ComBox 1.0.4

- 新增 Markdown 短代码扩展：提示框（6 种类型）、高亮标记、键盘按键、缩写定义、按钮（7 种类型）、相册（3 种模式）、折叠面板、下载按钮
- 键盘按键语法升级：`@key@` 改为 `[[key]]` / `[kbd]key[/kbd]`，避免与邮箱地址和 @mention 冲突
- 安全加固：所有短代码处理函数统一 XSS 防护（`htmlspecialchars` + `ENT_QUOTES` + `UTF-8`）
- `[danger]` 提示框颜色调整为紫红色，更加醒目
- 折叠面板 `[collapse]` 短代码：基于原生 `<details>/<summary>`，自动清除 Markdown 产生的多余 `<br>`
- CSS 代码优化：清理冗余规则，统一变量命名

### ComBox 1.0.3

- 新增文章自定义字段 `thumb`（文章头图 URL），预留字段供后续功能使用
- 新增待审评论「待审」标签（浅色模式深底浅字、深色模式浅底深字）
- 模板安全加固：点赞接口严格类型比较、`combox_agree()` 参数校验、OG/Twitter title 修复、404 页面主题配色变量修正
- 评论表单添加 CSRF 安全令牌与输入框 maxlength 属性

### ComBox 1.0.2

- 区分 H1 标题字号：category/tag 用 1.125rem，page/page-links 用 1.55rem
- 手机版文章卡片标题最多显示 2 行，超出用 `...` 替代
- 文章详情页 H1 标题下方新增「编辑」链接（仅登录可见）

### ComBox 1.0.1

- 新增图片灯箱功能（原生 JS，零依赖）
- 后台设置面板改版：分组布局 + 可视化编辑器 + 配置导入/导出
- 全站资源本地化：字体 / 代码高亮库全部内置

### ComBox 1.0.0

- 首个发布版本：完整页面体系、Light/Dark 双主题、搜索 / ToC / 代码高亮 / 分享 / 嵌套评论等全部特性

更多更新日志查看这里：[ComBox 主题更新日志](http://combox.nipang.cn/meta/update-log.html)


## 许可说明

- 作者主页：<https://aijun.org/>
- 主题名称：ComBox
- 当前版本：1.1.1
- 开源许可：MIT License（见 [LICENSE](LICENSE)），主题代码可自由用于个人及商业网站；字体版权归各自作者所有，请按需确认再行分发。
