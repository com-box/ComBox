<?php
/**
 * ComBox 主题函数 & 后台设置
 *
 * @package ComBox
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 读取主题版本号（唯一版本号来源：index.php 头部注释 @version）
 */
function combox_theme_version()
{
    static $version = null;
    if ($version !== null) {
        return $version;
    }
    $file = dirname(__FILE__) . '/index.php';
    $content = is_readable($file) ? file_get_contents($file) : false;
    if ($content && preg_match('/@version\s+([0-9][A-Za-z0-9.\-]*)/', $content, $m)) {
        $version = $m[1];
    } else {
        $version = '';
    }
    return $version;
}

/* ============================================================
 * 多语言运行时：combox_lang() / combox_t() / 语言包
 * 内部语言标识统一为 zh-CN / zh-TW / en；zh-Hant、zh-HK 等
 * 仅作为 Accept-Language 的匹配别名，不对外暴露。
 * ============================================================ */

/**
 * 当前前台语言标识：zh-CN | zh-TW | en（结果静态缓存，单请求只解析一次）
 *
 * 优先级：?lang= 参数 → Cookie（combox_lang）→ 后台「前台默认语言」
 * → 自动识别（Accept-Language 按 q 值逐项匹配）→ 简体兜底。
 * ?lang= 命中时同步下写 Cookie，便于带语言参数的链接被分享后保持语言。
 *
 * @return string
 */
function combox_lang()
{
    static $lang = null;
    if ($lang !== null) {
        return $lang;
    }

    $valid = array('zh-CN', 'zh-TW', 'en');

    // 1. URL 参数（白名单校验；命中则下写 Cookie，供后续浏览保持）
    if (isset($_GET['lang'])) {
        $param = trim((string)$_GET['lang']);
        if (in_array($param, $valid, true)) {
            combox_lang_cookie($param);
            return $lang = $param;
        }
    }

    // 2. Cookie（白名单校验，非法值直接回落，避免未定义语言分支）
    if (isset($_COOKIE['combox_lang'])) {
        $cookie = trim((string)$_COOKIE['combox_lang']);
        if (in_array($cookie, $valid, true)) {
            return $lang = $cookie;
        }
    }

    // 3. 后台固定语言（默认 zh-CN；auto 不属于白名单，落到下一步自动识别）
    $default = combox_opt('defaultLang', 'zh-CN');
    if (in_array($default, $valid, true)) {
        return $lang = $default;
    }

    // 4. 自动识别（后台选 auto 或配置异常时）；都不匹配 → 简体兜底
    return $lang = combox_accept_lang();
}

/**
 * 写入语言 Cookie：1 年、SameSite=Lax、全站路径、跟随站点协议。
 * 会话内同值去重；输出已开始时静默跳过（Cookie 不是关键路径）。
 *
 * @param string $lang
 */
function combox_lang_cookie($lang)
{
    static $sent = array();
    if (isset($sent[$lang])) {
        return;
    }
    $sent[$lang] = true;
    if (headers_sent()) {
        return;
    }
    setcookie('combox_lang', $lang, array(
        'expires'  => time() + 31536000,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => false,
        'samesite' => 'Lax',
    ));
}

/**
 * 解析 Accept-Language 头：自行按 q 值排序逐项匹配（不依赖 intl 扩展；
 * locale_accept_from_http 在部分环境缺失，且只返回单一结果、不考虑后续偏好项）。
 *
 * @return string zh-CN | zh-TW | en
 */
function combox_accept_lang()
{
    $header = isset($_SERVER['HTTP_ACCEPT_LANGUAGE']) ? (string)$_SERVER['HTTP_ACCEPT_LANGUAGE'] : '';
    if ($header === '') {
        return 'zh-CN';
    }

    $items = array();
    foreach (explode(',', $header) as $part) {
        $part = trim($part);
        if ($part === '') {
            continue;
        }
        $q = 1.0;
        if (preg_match('/;q=([0-9.]+)/i', $part, $m)) {
            $q = floatval($m[1]);
            $part = trim(preg_replace('/;.*$/', '', $part));
        }
        if ($part === '' || $part === '*') {
            continue;
        }
        $items[] = array('tag' => strtolower(str_replace('_', '-', $part)), 'q' => $q);
    }

    // 按 q 值降序；同权重保持声明顺序（usort 在 PHP 7 下不稳定，需补序号）
    foreach ($items as $i => $item) {
        $items[$i]['seq'] = $i;
    }
    usort($items, function ($a, $b) {
        if ($a['q'] === $b['q']) {
            return $a['seq'] - $b['seq'];
        }
        return $a['q'] > $b['q'] ? -1 : 1;
    });

    foreach ($items as $item) {
        $lang = combox_accept_lang_match($item['tag']);
        if ($lang !== '') {
            return $lang;
        }
    }

    // 都不匹配 → 简体（本站主力语言）
    return 'zh-CN';
}

/**
 * 单个语言标签 → 主题语言标识（含 zh-Hant 系列别名；前缀匹配以兼容 zh-CN-u-* 等扩展标签）
 *
 * @param string $tag 小写语言标签
 * @return string 命中返回 zh-CN / zh-TW / en，未命中返回空串
 */
function combox_accept_lang_match($tag)
{
    if (preg_match('/^zh-(hant|tw|hk|mo)(-|$)/', $tag)) {
        return 'zh-TW';
    }
    if (preg_match('/^zh(-|$)/', $tag) || preg_match('/^zh-(hans|cn|sg)(-|$)/', $tag)) {
        return 'zh-CN';
    }
    if (preg_match('/^en(-|$)/', $tag)) {
        return 'en';
    }
    return '';
}

/**
 * 语言包集合（静态缓存）：文件缺失或 include 失败时合并空数组，永不抛错。
 *
 * @return array code => pack
 */
function combox_lang_packs()
{
    static $packs = null;
    if ($packs !== null) {
        return $packs;
    }

    $packs = array();
    $dir = dirname(__FILE__) . '/languages';
    foreach (array('zh-CN', 'zh-TW', 'en') as $code) {
        $data = null;
        $file = $dir . '/' . $code . '.php';
        if (is_file($file)) {
            $loaded = include $file;
            if (is_array($loaded)) {
                $data = $loaded;
            }
        }
        $packs[$code] = is_array($data) ? $data : array();
    }
    return $packs;
}

/**
 * 按点号路径从语言包取值（null = 不存在）
 *
 * @param array $pack
 * @param string $key
 * @return mixed
 */
function combox_pack_get(array $pack, $key)
{
    if (!is_string($key) || $key === '') {
        return null;
    }
    $node = $pack;
    foreach (explode('.', $key) as $seg) {
        if (!is_array($node) || !array_key_exists($seg, $node)) {
            return null;
        }
        $node = $node[$seg];
    }
    return $node;
}

/**
 * 缺键调试开关：定义 COMBOX_DEBUG 常量后，缺失键显示为 …key…，便于扫漏。
 *
 * @return bool
 */
function combox_t_debug()
{
    return defined('COMBOX_DEBUG') && COMBOX_DEBUG;
}

/**
 * 取当前语言文案：当前语言 → 回退 zh-CN → 回退键名（三级回退，永不报错）。
 * 支持 :name 占位符替换：combox_t('post.views', array(':n' => $n))。
 * 注意：%s 型占位符（归档标题模式）原样透传，由 Typecho archiveTitle() 自行 sprintf。
 *
 * @param string $key  点号键名，如 nav.home
 * @param array  $args 占位符替换表（键带不带冒号均可）
 * @return string|array
 */
function combox_t($key, $args = array())
{
    $packs = combox_lang_packs();
    $lang = combox_lang();

    $value = combox_pack_get($packs[$lang], $key);
    if ($value === null && $lang !== 'zh-CN') {
        $value = combox_pack_get($packs['zh-CN'], $key);
    }
    if ($value === null) {
        return combox_t_debug() ? '…' . $key . '…' : $key;
    }
    if (is_array($value)) {
        return $value;
    }
    $value = (string)$value;
    if (!empty($args) && is_array($args)) {
        $repl = array();
        foreach ($args as $k => $v) {
            $repl[':' . ltrim((string)$k, ':')] = (string)$v;
        }
        $value = strtr($value, $repl);
    }
    return $value;
}

/**
 * 复数变体取值：仅当当前语言包为 n==1 声明了 <key>One 单数变体时使用
 * （英文有单复数之分，中文无，直接走基础键）。
 *
 * @param string $key 基础键名（如 time.daysAgo）
 * @param int    $n   数量
 * @return string
 */
function combox_t_plural($key, $n)
{
    $n = intval($n);
    if ($n === 1) {
        $packs = combox_lang_packs();
        if (combox_pack_get($packs[combox_lang()], $key . 'One') !== null) {
            $key .= 'One';
        }
    }
    return combox_t($key, array(':n' => $n));
}

/**
 * <html lang> 属性值
 *
 * @return string zh-CN | zh-TW | en
 */
function combox_html_lang()
{
    $map = array('zh-CN' => 'zh-CN', 'zh-TW' => 'zh-TW', 'en' => 'en');
    $lang = combox_lang();
    return isset($map[$lang]) ? $map[$lang] : 'zh-CN';
}

/**
 * 当前语言的字体 preload URL（必须按语言条件输出，避免白下另外两包）。
 *
 * URL 与 main.css 中 @font-face 的 ../fonts/*.woff2 相对路径解析结果完全一致
 * （不带 ?v= 查询参数）：preload 与 @font-face 只有 URL 相同才能命中浏览器字体
 * 缓存，否则会被当作两个资源重复下载。
 *
 * @param string $lang
 * @return string 完整字体 URL；语言无对应字体或文件缺失时返回空串
 */
function combox_font_preload($lang)
{
    $map = array(
        'zh-CN' => 'AliPuHuiTi_Regular.woff2',
        'zh-TW' => 'AliSansTC.woff2',
        'en'    => 'AliSans_Regular.woff2',
    );
    if (!isset($map[$lang])) {
        return '';
    }
    $file = dirname(__FILE__) . '/assets/fonts/' . $map[$lang];
    if (!is_file($file)) {
        return '';
    }
    return rtrim(Helper::options()->themeUrl, '/')
        . '/assets/fonts/' . rawurlencode($map[$lang]);
}

/**
 * 分享海报 Canvas 字体栈（按语言注入，替代 main.js 中的硬编码 "Ali PuHuiTi"）
 *
 * @return string
 */
function combox_poster_font()
{
    $map = array(
        'zh-CN' => '"Nunito", "Ioskeley Mono", "Ali PuHuiTi"',
        'zh-TW' => '"Nunito", "Ioskeley Mono", "Ali Sans TC"',
        'en'    => '"Nunito", "Ioskeley Mono", "Ali Sans"',
    );
    $lang = combox_lang();
    return isset($map[$lang]) ? $map[$lang] : $map['zh-CN'];
}

/**
 * 注入给 main.js 的文案表（扁平键，footer.php 与 404.php 共用）
 *
 * @return array
 */
function combox_js_texts()
{
    $keys = array(
        'themeToLight', 'themeToDark', 'searchPlaceholder', 'searchLoading',
        'searchEmpty', 'tocEmpty', 'copyFailed', 'copyCode', 'copyCodeLabel',
        'copied', 'lightboxLabel', 'lightboxClose', 'lightboxPrev', 'lightboxNext',
        'lightboxZoomOut', 'lightboxZoomIn', 'lightboxRotate',
        'posterArticle', 'posterSubtitle', 'posterDesc', 'posterScanToRead',
    );
    $out = array();
    foreach ($keys as $k) {
        $out[$k] = combox_t('js.' . $k);
    }
    return $out;
}

/* ==============
 * 后台设置面板
 * ============== */
function themeConfig($form)
{
    echo '<style>
    .cb-ver{font-size:13px;color:#57534e;background:#f5f5f5;border-bottom:1px solid #e7e5e4;padding:10px 0;margin:0 0 12px}
    .cb-ver a{color:#0c0a09;font-weight:600;text-decoration:none}
    .cb-ver a:hover{text-decoration:underline}
    .cb-io{background:#f5f5f5;border:1px solid #e7e5e4;border-radius:12px;padding:14px 16px;margin:0 0 18px}
    .cb-io h4{margin:0 0 6px;font-size:14px}
    .cb-io p{margin:0 0 10px;font-size:12px;color:#777169}
    .cb-io .cb-btn{cursor:pointer;border:1px solid #0c0a09;background:#0c0a09;color:#fff;padding:6px 16px;border-radius:9999px;font-size:13px;margin-right:8px}
    .cb-io .cb-btn.ghost{background:#fff;color:#0c0a09}
    .cb-ve-block{margin:16px 0 24px;padding:14px 16px;background:#fafaf9;border:1px solid #e7e5e4;border-radius:12px}
    .cb-ve-title{font-size:14px;font-weight:600;color:#0c0a09;margin-bottom:4px}
    .cb-ve-desc{font-size:12px;color:#78716c;margin-bottom:10px}
    .cb-lc-alert{margin:8px 0;padding:8px 12px;background:#fef2f2;border:1px solid #fecaca;border-radius:8px;color:#b91c1c;font-size:12px}
    .cb-lc-row{display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin:8px 0}
    .cb-lc-label{flex:0 0 96px;font-size:12px;font-weight:600;color:#44403c}
    .cb-lc-input{flex:1 1 320px;min-width:0;padding:5px 10px;font-size:12px;color:#57534e;background:#fff;border:1px solid #e7e5e4;border-radius:6px}
    .cb-lc-tip{flex-basis:100%;font-size:12px;color:#78716c}
    .cb-ve-editor{margin-top:4px;padding:12px;background:#fff;border:1px solid #e7e5e4;border-radius:12px}
    .cb-ve-list{min-height:20px}
    .cb-ve-row{display:flex;flex-wrap:wrap;gap:8px;align-items:center;padding:8px 10px;background:#fff;border:1px solid #e7e5e4;border-radius:10px;margin-bottom:6px}
    .cb-ve-row input, .cb-ve-row select{flex:1;min-width:120px;padding:5px 8px;border:1px solid #d6d3d1;border-radius:6px;font-size:13px;background:#fff}
    .cb-ve-row input[type=text], .cb-ve-row select{max-width:240px}
    .cb-ve-row .cb-ve-del{flex:0 0 auto;cursor:pointer;border:0;background:#ef4444;color:#fff;width:28px;height:28px;border-radius:6px;font-size:16px;line-height:1}
    .cb-ve-row .cb-ve-del:hover{background:#dc2626}
    .cb-ve-row .cb-ve-check{flex:0 0 auto;display:inline-flex;align-items:center;gap:5px;font-size:12px;color:#57534e;white-space:nowrap;cursor:pointer;padding:4px 8px;border:1px solid #d6d3d1;border-radius:6px;background:#fafaf9;-webkit-user-select:none;user-select:none}
    .cb-ve-row .cb-ve-check:hover{border-color:#a8a29e;color:#0c0a09}
    .cb-ve-row .cb-ve-check input{flex:0 0 auto;width:14px;height:14px;min-width:0;margin:0;padding:0;accent-color:#0c0a09;cursor:pointer}
    .cb-ve-add{cursor:pointer;border:1px dashed #78716c;background:#fff;color:#0c0a09;padding:6px 16px;border-radius:9999px;font-size:13px;margin-top:8px;display:inline-flex;align-items:center;gap:4px}
    .cb-ve-add:hover{background:#f5f5f5;border-color:#0c0a09}
    .cb-ve-hint{font-size:11px;color:#a8a29e;margin-top:4px}
    .cb-ve-empty{color:#a8a29e;font-size:12px;padding:8px;text-align:center}
    /* ===== 设置页分组与左侧选项目录 ===== */
    #cb-cfg-nav{position:fixed;z-index:50;width:168px;background:#fff;border:1px solid #d9d9d6;border-radius:12px;padding:12px;box-shadow:0 6px 24px rgba(0,0,0,.08);display:none;box-sizing:border-box}
    #cb-cfg-nav .cb-cfg-nav-title{font-size:14px;font-weight:700;color:#0c0a09;padding:4px 8px 8px;letter-spacing:.08em}
    #cb-cfg-nav a{display:block;padding:6px 10px;border-radius:8px;font-size:13px;color:#57534e;text-decoration:none}
    #cb-cfg-nav a:hover{background:#f5f5f4;color:#0c0a09}
    #cb-cfg-nav a.cb-cfg-cur{background:#e7e5e4;color:#0c0a09;font-weight:600}
    #cb-cfg-nav .typecho-option-submit{margin:10px 0 0;padding:14px 0 0;border-top:1px solid #e7e5e4;list-style:none}
    #cb-cfg-nav .typecho-option-submit li{list-style:none}
    #cb-cfg-nav .typecho-option-submit .btn{width:100%;border-radius:9999px;background:#0c0a09;color:#fff;box-sizing:border-box}
    #cb-cfg-nav .typecho-option-submit .btn:hover{background:#292524}
    .cb-cfg-group{margin:22px 0 0;padding:2px 0 4px}
    .cb-cfg-group > h3{font-size:16px;font-weight:700;color:#0c0a09;border-bottom:1px solid #e7e5e4;padding-bottom:8px;margin:0 0 6px}
    .cb-cfg-group .typecho-label{font-size:14px}
    .cb-cfg-group .typecho-option{margin:1em 0}
    .cb-cfg-submit{display:flex;margin:26px 0 10px;padding-top:18px;border-top:1px solid #e7e5e4}
    .cb-cfg-submit .btn{min-width:140px;border-radius:9999px;background:#0c0a09;color:#fff}
    .cb-cfg-submit .btn:hover{background:#292524}
    /* ===== 头部 Meta：一行一项，键名胶囊 + 淡色描述 ===== */
    [id^="typecho-option-item-headerMeta"] > li > span{display:flex;align-items:baseline;gap:7px;padding:3px 0;margin:0}
    [id^="typecho-option-item-headerMeta"] > li > span > input[type=checkbox]{flex:none;margin:0;position:relative;top:1px;cursor:pointer}
    [id^="typecho-option-item-headerMeta"] > li > span > label{display:inline;line-height:1.55;color:#44403c;cursor:pointer;margin:0}
    [id^="typecho-option-item-headerMeta"] .cb-hm-key{font-family:ui-monospace,SFMono-Regular,Consolas,"Liberation Mono",Menlo,monospace;font-weight:600;font-size:16px;color:#1c1917;background:#f5f5f4;border:1px solid #e7e5e4;border-radius:5px;padding:1px 6px;white-space:nowrap}
    [id^="typecho-option-item-headerMeta"] .cb-hm-desc{color:#a8a29e}
    </style>';

    /* ---------- 配置导入 / 导出 + 可视化编辑器 ---------- */
    echo '<script>
    (function(){
        var editors = []; // 已构建的可视化编辑器，供导入配置后重建显示
        function init(){
            var KEYS = ["themeColor","defaultLang","showLangSwitch","favicon","logoImg","logoImgDark","logoHeight","logoHeightMobile","siteSubtitle","siteCreated","icp","publicSecurity","showToc","excerptLength","imageLazy","bloggerAvatar","licenseName","licenseUrl","gravatarSource","commentDateFormat","linksData","linkCheckEnable","linkCheckInterval","linkCheckSslFail","headerMeta","customCss","customHead","customBodyEnd"];
            function valOf(k){
                // 多选 checkbox（如 name="headerMeta[]"）收集为数组
                var multi = document.querySelectorAll("[name=\"" + k + "[]\"]");
                if (multi.length) {
                    var arr = [];
                    for (var i = 0; i < multi.length; i++) { if (multi[i].checked) arr.push(multi[i].value); }
                    return arr;
                }
                var list = document.querySelectorAll("[name=\"" + k + "\"]");
                if (!list.length) return undefined;
                var first = list[0];
                if (first.type === "radio") {
                    for (var i = 0; i < list.length; i++) { if (list[i].checked) return list[i].value; }
                    return "";
                }
                if (first.type === "checkbox") { return first.checked ? first.value : ""; }
                return first.value;
            }
            function setVal(k, v){
                // 多选 checkbox：按值集合勾选
                var multi = document.querySelectorAll("[name=\"" + k + "[]\"]");
                if (multi.length) {
                    var vals = v;
                    if (typeof v === "string") { vals = v.split(","); }
                    if (!vals || typeof vals !== "object") { vals = []; }
                    for (var i = 0; i < multi.length; i++) {
                        multi[i].checked = vals.indexOf(multi[i].value) !== -1;
                    }
                    return;
                }
                var list = document.querySelectorAll("[name=\"" + k + "\"]");
                if (!list.length) return;
                var first = list[0];
                if (v !== null && typeof v === "object") v = JSON.stringify(v);
                if (first.type === "radio") {
                    for (var i = 0; i < list.length; i++) {
                        if (list[i].value === String(v)) { list[i].checked = true; }
                    }
                } else if (first.type === "checkbox") {
                    first.checked = !!v;
                } else {
                    first.value = v;
                }
            }
            function collect(){
                var data = {};
                KEYS.forEach(function (k) {
                    var v = valOf(k);
                    if (v !== undefined) data[k] = v;
                });
                return data;
            }
            function apply(data){
                KEYS.forEach(function (k) {
                    if (data[k] === undefined) return;
                    setVal(k, data[k]);
                });
            }
            var btnExp = document.getElementById("cb-export");
            var btnImp = document.getElementById("cb-import");
            var fileImp = document.getElementById("cb-import-file");
            // 后台只读字段复制按钮（状态 token / 触发 URL / 自检 URL）
            document.querySelectorAll(".cb-copy").forEach(function (btn) {
                btn.addEventListener("click", function () {
                    var t = btn.dataset.copy || "";
                    var done = function (ok) {
                        var o = btn.textContent;
                        btn.textContent = ok ? "已复制" : "复制失败";
                        setTimeout(function () { btn.textContent = o; }, 1500);
                    };
                    if (navigator.clipboard && navigator.clipboard.writeText) {
                        navigator.clipboard.writeText(t).then(function () { done(true); }, function () { done(false); });
                    } else {
                        var ta = document.createElement("textarea");
                        ta.value = t;
                        ta.style.position = "fixed";
                        ta.style.opacity = "0";
                        document.body.appendChild(ta);
                        ta.select();
                        try { document.execCommand("copy"); done(true); } catch (e) { done(false); }
                        document.body.removeChild(ta);
                    }
                });
            });
            if (btnExp) {
                btnExp.addEventListener("click", function () {
                    var data = collect();
                    data.__theme = "combox";
                    data.__version = 1;
                    var blob = new Blob([JSON.stringify(data, null, 2)], { type: "application/json" });
                    var a = document.createElement("a");
                    a.href = URL.createObjectURL(blob);
                    a.download = "combox-theme-config.json";
                    a.click();
                    setTimeout(function () { URL.revokeObjectURL(a.href); }, 1000);
                });
            }
            if (btnImp && fileImp) {
                btnImp.addEventListener("click", function () { fileImp.click(); });
                fileImp.addEventListener("change", function (e) {
                    var f = e.target.files[0];
                    if (!f) return;
                    var r = new FileReader();
                    r.onload = function () {
                        try {
                            var data = JSON.parse(r.result);
                            if (!data || data.__theme !== "combox" || Number(data.__version) !== 1) {
                                throw new Error("invalid-config");
                            }
                            var executable = ["customHead", "customBodyEnd"].some(function (key) {
                                return typeof data[key] === "string" && data[key].trim() !== "";
                            });
                            if (executable && !window.confirm("导入文件包含可执行 HTML/JavaScript，可能影响全站安全。确认信任该文件并继续导入吗？")) {
                                return;
                            }
                            apply(data);
                            editors.forEach(function (ed) { ed.rebuild(); });
                            var cfgForm = document.getElementById("cb-theme-form") || document.querySelector("form[action*=\'themes-edit\']");
                            if (cfgForm) cfgForm.submit();
                        } catch (err) { alert("导入失败：JSON 格式错误"); }
                    };
                    r.readAsText(f);
                });
            }
        }

        // ===== 可视化编辑器（友链 / 浮动工具栏）=====
        function initVisualEditors(){
            document.querySelectorAll(".cb-visual-editor").forEach(function (ve) {
                if (ve.dataset.initialized) return;
                ve.dataset.initialized = "1";

                var targetName = ve.dataset.target;
                var fields = ve.dataset.fields.split(",");
                var labels = ve.dataset.labels.split(",");
                var iconsStr = ve.dataset.icons || "";
                var icons = iconsStr ? iconsStr.split(",") : [];
                // 布尔字段：渲染为勾选框；勾选写入 "true"，不勾选则不写该键
                var checksStr = ve.dataset.checks || "";
                var checks = checksStr ? checksStr.split(",") : [];

                var ta = document.querySelector("[name=\\"" + targetName + "\\"]");
                if (!ta) ta = document.getElementById(targetName);
                if (!ta) {
                    var tas = document.querySelectorAll("textarea[name*=\\"" + targetName + "\\"]");
                    if (tas.length) ta = tas[0];
                }
                if (!ta) {
                    console.warn("[ComBox Visual Editor] 未找到 textarea: " + targetName);
                    return;
                }

                var typechoRow = ta.closest(".typecho-option");
                if (!typechoRow) typechoRow = ta.closest(".typecho-option-item");
                if (!typechoRow) typechoRow = ta.parentElement;
                if (typechoRow) {
                    typechoRow.style.display = "none";
                } else {
                    ta.style.display = "none";
                }

                var block = ve.closest(".cb-ve-block");
                if (!block) block = ve;

                var editor = document.createElement("div");
                editor.className = "cb-ve-editor";

                var listEl = document.createElement("div");
                listEl.className = "cb-ve-list";
                editor.appendChild(listEl);

                var addBtn = document.createElement("button");
                addBtn.type = "button";
                addBtn.className = "cb-ve-add";
                addBtn.innerHTML = "<span>+</span> 添加";
                editor.appendChild(addBtn);

                var emptyHint = document.createElement("div");
                emptyHint.className = "cb-ve-empty";
                emptyHint.textContent = "暂无数据，点击上方「添加」按钮创建第一条记录";
                listEl.appendChild(emptyHint);

                function sync(){
                    var rows = listEl.querySelectorAll(".cb-ve-row");
                    var data = [];
                    rows.forEach(function (r) {
                        var obj = {};
                        var empt = true;
                        fields.forEach(function (f) {
                            var inp = r.querySelector("[data-f=\\"" + f + "\\"]");
                            if (inp && inp.type === "checkbox") {
                                if (inp.checked) { obj[f] = "true"; empt = false; }
                                return;
                            }
                            var val = inp ? inp.value.trim() : "";
                            obj[f] = val;
                            if (val) empt = false;
                        });
                        if (!empt) data.push(obj);
                    });
                    ta.value = data.length ? JSON.stringify(data, null, 2) : "";
                    if (rows.length === 0) {
                        listEl.innerHTML = "<div class=\\"cb-ve-empty\\">暂无数据，点击上方「添加」按钮创建第一条记录</div>";
                    }
                }

                function buildRow(val){
                    val = val || {};
                    var row = document.createElement("div");
                    row.className = "cb-ve-row";
                    fields.forEach(function (f, idx) {
                        if (checks.indexOf(f) !== -1) {
                            var lab = document.createElement("label");
                            lab.className = "cb-ve-check";
                            lab.title = "勾选后该站点不参与在线探测，状态点固定显示为绿色在线";
                            var cb = document.createElement("input");
                            cb.type = "checkbox";
                            cb.dataset.f = f;
                            cb.checked = val[f] === true || val[f] === "true" || val[f] === 1 || val[f] === "1";
                            cb.addEventListener("change", sync);
                            lab.appendChild(cb);
                            var labTxt = document.createElement("span");
                            labTxt.textContent = labels[idx] || f;
                            lab.appendChild(labTxt);
                            row.appendChild(lab);
                            return;
                        }
                        if (icons.length && f === "icon") {
                            var sel = document.createElement("select");
                            sel.dataset.f = f;
                            var opt0 = document.createElement("option");
                            opt0.value = ""; opt0.textContent = "-- 选择图标 --";
                            sel.appendChild(opt0);
                            icons.forEach(function (ic) {
                                var o = document.createElement("option");
                                o.value = ic; o.textContent = ic;
                                if (val[f] === ic) o.selected = true;
                                sel.appendChild(o);
                            });
                            sel.addEventListener("change", sync);
                            row.appendChild(sel);
                        } else {
                            var inp = document.createElement("input");
                            inp.type = "text";
                            inp.dataset.f = f;
                            inp.placeholder = labels[idx] || f;
                            inp.value = val[f] || "";
                            inp.addEventListener("input", sync);
                            row.appendChild(inp);
                        }
                    });
                    var del = document.createElement("button");
                    del.type = "button";
                    del.className = "cb-ve-del";
                    del.innerHTML = "&times;";
                    del.setAttribute("aria-label", "删除");
                    del.title = "删除此条";
                    del.addEventListener("click", function () { row.remove(); sync(); });
                    row.appendChild(del);
                    listEl.appendChild(row);
                }

                addBtn.addEventListener("click", function () { buildRow({}); sync(); });

                function rebuild(){
                    listEl.innerHTML = "";
                    var initData = [];
                    try { initData = JSON.parse(ta.value || "[]"); } catch (e) { initData = []; }
                    if (!Array.isArray(initData)) initData = [];
                    if (initData.length === 0) {
                        var empty = document.createElement("div");
                        empty.className = "cb-ve-empty";
                        empty.textContent = "暂无数据，点击上方「添加」按钮创建第一条记录";
                        listEl.appendChild(empty);
                    }
                    initData.forEach(function (item) { buildRow(item); });
                }
                rebuild();
                editors.push({ rebuild: rebuild });

                ve.parentNode.replaceChild(editor, ve);
            });
        }

        function initAll(){
            init();
            initVisualEditors();
        }

        if (document.readyState === "loading") {
            document.addEventListener("DOMContentLoaded", function () {
                initAll();
                setTimeout(initVisualEditors, 200);
                setTimeout(initVisualEditors, 500);
            });
        } else {
            initAll();
            setTimeout(initVisualEditors, 200);
            setTimeout(initVisualEditors, 500);
        }
        setTimeout(initVisualEditors, 1000);
    })();
    </script>';

    echo '<div class="cb-ver">您现在使用的是 ComBox for Typecho ' . htmlspecialchars(combox_theme_version(), ENT_QUOTES, 'UTF-8') . '，<a href="https://aijun.org/" target="_blank" rel="noopener">点击查看最新发行版</a>。<a href="http://combook.nipang.cn/" target="_blank" rel="noopener">主题使用文档</a></div>';

    echo '<div class="cb-io">
        <h4>主题配置导入 / 导出</h4>
        <p><b>导出 JSON</b> 可以把主题外观设置导出为 JSON 文件，主要用来备份主题设置，<b>导入JSON</b> 可以导入 <b>ComBox</b> 主题的 JSON 配置文件。Typecho 切换主题的时候会清空主题设置，为了避免重复设置，在切换主题之前可以先导出主题设置配置。</p>
        <button type="button" class="cb-btn" id="cb-export">导出 JSON</button>
        <button type="button" class="cb-btn ghost" id="cb-import">导入 JSON</button>
        <input type="file" id="cb-import-file" accept="application/json,.json" style="display:none">
    </div>';

    /* ---------- 左侧浮动选项目录 ---------- */
    echo '<div id="cb-cfg-nav">
        <div class="cb-cfg-nav-title">选项目录</div>
        <a href="#cb-g-appearance" data-key="cb-g-appearance">外观</a>
        <a href="#cb-g-site" data-key="cb-g-site">站点信息</a>
        <a href="#cb-g-nav" data-key="cb-g-nav">导航</a>
        <a href="#cb-g-post" data-key="cb-g-post">文章相关</a>
        <a href="#cb-g-comment" data-key="cb-g-comment">评论</a>
        <a href="#cb-g-links" data-key="cb-g-links">友情链接</a>
        <a href="#cb-g-head" data-key="cb-g-head">头部 Meta</a>
        <a href="#cb-g-dev" data-key="cb-g-dev">开发者</a>
    </div>';

    /* ---------- 分组布局脚本 ---------- */
    echo '<script>
    (function () {
        function ready(fn) {
            if (document.readyState === "loading") {
                document.addEventListener("DOMContentLoaded", fn);
            } else { fn(); }
        }
        ready(function () {
            var form = document.querySelector("form[action*=\\"themes-edit\\"]");
            var nav = document.getElementById("cb-cfg-nav");
            if (!form || !nav) return;
            form.id = "cb-theme-form";
            document.body.appendChild(nav);

            var GROUPS = [
                { id: "cb-g-appearance", keys: ["themeColor", "defaultLang", "showLangSwitch"] },
                { id: "cb-g-site", keys: ["siteSubtitle", "siteCreated", "icp", "publicSecurity"] },
                { id: "cb-g-nav", keys: ["favicon", "logoImg", "logoImgDark", "logoHeight", "logoHeightMobile"] },
                { id: "cb-g-post", keys: ["showToc", "excerptLength", "imageLazy", "bloggerAvatar", "licenseName", "licenseUrl"] },
                { id: "cb-g-comment", keys: ["gravatarSource", "commentDateFormat"] },
                { id: "cb-g-links", keys: ["linksData", "linkCheckEnable", "linkCheckInterval", "linkCheckSslFail"], blocks: ["cb-ve-block-links", "cb-block-linkcheck"] },
                { id: "cb-g-head", keys: ["headerMeta"] },
                { id: "cb-g-dev", keys: ["customCss", "customHead", "customBodyEnd"] }
            ];
            var TITLES = { "cb-g-appearance": "外观", "cb-g-site": "站点信息", "cb-g-nav": "导航", "cb-g-post": "文章相关", "cb-g-comment": "评论", "cb-g-links": "友情链接", "cb-g-head": "头部 Meta", "cb-g-dev": "开发者" };

            var fields = {};
            var submitRow = null;
            form.querySelectorAll("ul.typecho-option").forEach(function (ul) {
                if (ul.classList.contains("typecho-option-submit")) { submitRow = ul; return; }
                var m = /^typecho-option-item-(.+?)-\d+$/.exec(ul.id || "");
                if (m) { fields[m[1]] = ul; return; }
                var n = ul.querySelector("[name]");
                if (n && n.name) fields[n.name.replace(/\[\]$/, "")] = ul;
            });

            var sections = [];
            GROUPS.forEach(function (g) {
                var sec = document.createElement("section");
                sec.id = g.id;
                sec.className = "cb-cfg-group";
                var h = document.createElement("h3");
                h.textContent = TITLES[g.id] || g.id;
                sec.appendChild(h);
                g.keys.forEach(function (k) { if (fields[k]) sec.appendChild(fields[k]); });
                (g.blocks || []).forEach(function (bc) {
                    var b = document.querySelector("." + bc);
                    if (b) sec.appendChild(b);
                });
                form.appendChild(sec);
                sections.push(sec);
            });

            var subBar = document.createElement("div");
            subBar.className = "cb-cfg-submit";
            var subBtn = document.createElement("button");
            subBtn.type = "submit";
            subBtn.className = "btn primary";
            subBtn.textContent = "保存设置";
            subBar.appendChild(subBtn);
            form.appendChild(subBar);

            if (submitRow) {
                submitRow.querySelector("button[type=submit]").setAttribute("form", "cb-theme-form");
                nav.appendChild(submitRow);
            }

            nav.querySelectorAll("a[data-key]").forEach(function (a) {
                a.addEventListener("click", function (e) {
                    e.preventDefault();
                    var t = document.getElementById(a.getAttribute("data-key"));
                    if (t) t.scrollIntoView({ behavior: "smooth", block: "start" });
                });
            });

            function place() {
                var r = form.getBoundingClientRect();
                var nw = nav.offsetWidth || 168;
                var left = r.left - nw - 24;
                if (left < 8) { nav.style.display = "none"; return; }
                nav.style.display = "block";
                nav.style.left = left + "px";
                nav.style.top = "calc(20vh + 8px)";
            }
            place();
            window.addEventListener("resize", place);

            function mark() {
                var cur = null;
                sections.forEach(function (s) {
                    if (s.getBoundingClientRect().top < window.innerHeight * 0.4) cur = s.id;
                });
                nav.querySelectorAll("a[data-key]").forEach(function (a) {
                    a.classList.toggle("cb-cfg-cur", a.getAttribute("data-key") === cur);
                });
            }
            window.addEventListener("scroll", mark, { passive: true });
            mark();
        });
    })();
    </script>';

    /* ==================== 设置项定义 ==================== */

    /* ---- 外观 ---- */
    $themeColor = new Typecho_Widget_Helper_Form_Element_Radio('themeColor',
        array('auto' => _t('跟随系统'), 'light' => _t('浅色 Light'), 'dark' => _t('深色 Dark')),
        'auto', _t('主题配色'), _t('默认跟随系统主题，访客可手动切换并记忆选择。'));
    $form->addInput($themeColor);

    // 多语言：前台默认语言 + 语言切换按钮开关
    $defaultLang = new Typecho_Widget_Helper_Form_Element_Radio('defaultLang',
        array(
            'zh-CN' => _t('简体中文'),
            'zh-TW' => _t('繁體中文'),
            'en'    => _t('English'),
            'auto'  => _t('自动识别（按浏览器偏好）'),
        ),
        'zh-CN', _t('前台默认语言'), _t('访客无 Cookie、无 ?lang= 参数时使用的界面语言。选「自动识别」将按浏览器 Accept-Language 判断（未命中时回落简体中文）。只翻译主题界面文案，不翻译文章与评论内容。'));
    $form->addInput($defaultLang);

    $showLangSwitch = new Typecho_Widget_Helper_Form_Element_Radio('showLangSwitch',
        array('1' => _t('显示'), '0' => _t('不显示')),
        '1', _t('显示语言切换按钮'), _t('在顶栏搜索按钮左侧显示语言切换下拉菜单（简体 / 繁體 / English），访客选择后写入 Cookie 并保持一年。'));
    $form->addInput($showLangSwitch);

    // 左侧浮动工具栏：无需配置，自动识别独立页面（slug 为 photo/archives/links/about）

    /* ---- 站点信息 ---- */
    $favicon = new Typecho_Widget_Helper_Form_Element_Text('favicon', NULL, NULL, _t('站点 ICON 地址'), _t('浏览器标签页图标 (favicon)，填 ico/svg/png 的 URL。'));
    $form->addInput($favicon);

    $logoImg = new Typecho_Widget_Helper_Form_Element_Text('logoImg', NULL, NULL, _t('站点 LOGO 地址（浅色 Light）'), _t('左侧悬浮栏与顶栏显示的 LOGO，适用于浅色模式。留空则使用主题内置 LOGO。'));
    $form->addInput($logoImg);

    $logoImgDark = new Typecho_Widget_Helper_Form_Element_Text('logoImgDark', NULL, NULL, _t('站点 LOGO 地址（深色 Dark）'), _t('深色模式下显示的 LOGO 图片。留空则深色模式下也使用浅色 LOGO。'));
    $form->addInput($logoImgDark);

    $logoHeight = new Typecho_Widget_Helper_Form_Element_Text('logoHeight', NULL, '32', _t('左侧栏 LOGO 图片高度'), _t('左侧悬浮栏 LOGO 的高度（单位 px），宽度等比自适应。默认 32。'));
    $form->addInput($logoHeight);

    $logoHeightMobile = new Typecho_Widget_Helper_Form_Element_Text('logoHeightMobile', NULL, '28', _t('顶栏 LOGO 图片高度'), _t('顶栏 LOGO 的高度（单位 px），宽度按图片比例自适应；受顶栏高度限制，实际渲染不超过 62px。桌面端顶栏不显示 LOGO，此项仅影响移动端。默认 28。'));
    $form->addInput($logoHeightMobile);

    $siteSubtitle = new Typecho_Widget_Helper_Form_Element_Text('siteSubtitle', NULL, NULL, _t('站点副标题'), _t('仅在首页 &lt;title&gt; 中显示，格式：站点名称 - 站点副标题。留空则不显示。'));
    $form->addInput($siteSubtitle);

    $siteCreated = new Typecho_Widget_Helper_Form_Element_Text('siteCreated', NULL, NULL, _t('站点创建时间'), _t('填写建站日期，格式：2024-01-01。用于“关于”页面显示运行天数。留空则不显示。'));
    $form->addInput($siteCreated);

    $icp = new Typecho_Widget_Helper_Form_Element_Text('icp', NULL, NULL, _t('ICP 备案号'), _t('如：苏ICP备12345678号-1，留空则不显示。'));
    $form->addInput($icp);

    $publicSecurity = new Typecho_Widget_Helper_Form_Element_Text('publicSecurity', NULL, NULL, _t('公安备案号'), _t('如：苏公网安备32120202010800号，留空则不显示。'));
    $form->addInput($publicSecurity);

    /* ---- 文章相关 ---- */
    $showToc = new Typecho_Widget_Helper_Form_Element_Radio('showToc',
        array('1' => _t('显示'), '0' => _t('不显示')),
        '1', _t('文章目录 ToC'), _t('在文章页右侧显示悬浮目录（宽屏下）。'));
    $form->addInput($showToc);

    $excerptLength = new Typecho_Widget_Helper_Form_Element_Text('excerptLength', NULL, '200', _t('文章摘要字数'), _t('文章列表中摘要的最大显示字数，默认 200 字。'));
    $form->addInput($excerptLength);

    $imageLazy = new Typecho_Widget_Helper_Form_Element_Radio('imageLazy',
        array(
            'off'    => _t('关闭'),
            'native' => _t('原生图片懒加载'),
            'compat' => _t('兼容性图片懒加载'),
        ),
        'off', _t('图片懒加载'), _t('控制文章 / 独立页面正文内图片的加载时机。<b>原生图片懒加载</b>：给图片加浏览器原生 <code>loading="lazy"</code>，零 JS、性能最好，Chrome 77+ / Safari 16.4+ 等现代浏览器支持，旧内核会自动忽略（当作立即加载）；<b>兼容性图片懒加载</b>：把 <code>src</code> 换成 <code>data-src</code>，由主题脚本在图片接近可视区时才请求，兼容不支持原生懒加载的旧浏览器，但需要浏览器开启 JavaScript，且 <code>src</code> 不在初始 HTML 中，对搜索引擎图片收录略有影响。想排除某张图片（如首屏大图）时，给它加 <code>class="no-lazy"</code> 或 <code>data-no-lazy</code> 属性。'));
    $form->addInput($imageLazy);

    $bloggerAvatar = new Typecho_Widget_Helper_Form_Element_Text('bloggerAvatar', NULL, NULL, _t('博主头像 URL'), _t('文章正文末尾「引用卡片」中显示的博主头像，建议填写正方形图片地址。'));
    $form->addInput($bloggerAvatar);

    $licenseName = new Typecho_Widget_Helper_Form_Element_Text('licenseName', NULL, _t('CC BY-NC-SA 4.0'), _t('版权协议名称'), _t('显示在文章页引用卡片中，如 CC BY-NC-SA 4.0、WTFPL 等。'));
    $form->addInput($licenseName);

    $licenseUrl = new Typecho_Widget_Helper_Form_Element_Text('licenseUrl', NULL, _t('https://creativecommons.org/licenses/by-nc-sa/4.0/deed.zh-hans'), _t('版权协议链接'), _t('版权协议的链接地址，留空则显示纯文本协议名。'));
    $form->addInput($licenseUrl);

    /* ---- 评论 ---- */
    $gravatarSource = new Typecho_Widget_Helper_Form_Element_Text('gravatarSource', NULL, NULL, _t('Gravatar 头像源'), _t('手动填写头像源地址，如 https://cravatar.cn/avatar/（国内加速）或 https://gravatar.com/avatar/。'));
    $form->addInput($gravatarSource);

    $commentDateFormat = new Typecho_Widget_Helper_Form_Element_Radio('commentDateFormat',
        array(
            'cn'  => _t('2020年04月23日 13:09'),
            'iso' => _t('2020-04-23 13:09'),
            'en'  => _t('April 23rd, 2020 at 01:09 pm'),
            'ago' => _t('时间间隔（3天前）'),
        ),
        'cn', _t('评论日期时间格式'), _t('评论列表中时间戳的显示格式。'));
    $form->addInput($commentDateFormat);

    /* ---- 友情链接 ---- */
    $linksData = new Typecho_Widget_Helper_Form_Element_Textarea('linksData', NULL, NULL, _t('【独立页】友情链接'),
        _t('用于「友情链接」独立页面模板（page-links.php）。点击下方「+ 添加」按钮增加链接。'));
    $form->addInput($linksData);
    echo '<div class="cb-ve-block cb-ve-block-links">';
    echo '<div class="cb-ve-title">🌐 友情链接（独立友情链接页面）</div>';
    echo '<div class="cb-ve-desc">在友情链接独立页面中展示的链接集合，每项包含名称、网址、描述、头像地址（头像可留空，显示缺省头像）。若某站点因对方 WAF 拦截机房 IP 而持续显示灰点/红点，勾选该行的「不参与探测」：它不再被检测，状态点固定显示为绿色在线（卡片正常可点击）。</div>';
    echo '<div class="cb-visual-editor" data-target="linksData" data-fields="name,url,desc,avatar,skip" data-labels="名称,网址,描述,头像,不探测" data-checks="skip"></div>';
    echo '</div>';

    /* ---- 友链有效性检测 ---- */
    $linkCheckEnable = new Typecho_Widget_Helper_Form_Element_Radio('linkCheckEnable',
        array(
            '1' => _t('开启（推荐）'),
            '0' => _t('关闭'),
        ),
        '1', _t('友链有效性检测'), _t('自动检测友链是否可访问：头像右下角显示状态点（绿=正常 / 灰=不确定 / 红=失效），失效链接仍可点击（自动加 rel="nofollow"）并灰化名称与描述。关闭后不再执行任何探测，前端也不再显示状态点。'));
    $form->addInput($linkCheckEnable);

    $linkCheckInterval = new Typecho_Widget_Helper_Form_Element_Radio('linkCheckInterval',
        array(
            '1' => _t('1 天'),
            '2' => _t('2 天'),
            '3' => _t('3 天（默认）'),
            '4' => _t('4 天'),
            '5' => _t('5 天'),
            '6' => _t('6 天'),
            '7' => _t('7 天'),
        ),
        '3', _t('检测周期'), _t('每隔多少天自动检测一次。通过下方「检测触发 URL」在宝塔计划任务里配置（推荐），无计划任务时由访客访问友链页低频（1/30 概率）触发。'));
    $form->addInput($linkCheckInterval);

    $linkCheckSslFail = new Typecho_Widget_Helper_Form_Element_Radio('linkCheckSslFail',
        array(
            '0' => _t('不算失效（灰点、仍可点击，推荐）'),
            '1' => _t('算失效（连续 2 次则红点）'),
        ),
        '0', _t('SSL 证书错误处理'), _t('对方站点证书过期/无效时的处理方式。很多小站证书没人管，默认不判死。'));
    $form->addInput($linkCheckSslFail);

    /* 检测触发地址 + 环境自检地址（只读展示，不参与保存） */
    $cbSiteBase = rtrim(Helper::options()->siteUrl, '/');
    $cbToken = combox_link_token();
    echo '<div class="cb-ve-block cb-block-linkcheck">';
    echo '<div class="cb-ve-title">🔗 检测触发与状态 token</div>';
    echo '<div class="cb-ve-desc">在宝塔「计划任务 → 访问URL」里把下方「检测触发 URL」设为每 ' . intval(combox_opt('linkCheckInterval', '3')) . ' 天访问一次即可自动检测（推荐，最可控）。token 自动生成，请勿泄露给无关人员。</div>';
    if (!function_exists('curl_init')) {
        echo '<div class="cb-lc-alert">当前 PHP 环境缺少 curl 扩展，友链检测已自动关闭。页面仍正常渲染，所有友链显示为可点击状态。</div>';
    }
    $cbRows = array(
        array('状态 token', $cbToken, '检测接口的鉴权凭据，错误 token 访问返回 403。'),
        array('检测触发 URL', $cbSiteBase . '/?comboxLinkCheck=' . $cbToken, '计划任务访问此地址即可跑完一轮检测并更新状态缓存。'),
        array('环境自检 URL', $cbSiteBase . '/?comboxEnvCheck=' . $cbToken, '换服务器/搬家后访问此地址，输出 JSON 报告检测能力是否齐全。'),
    );
    foreach ($cbRows as $cbRow) {
        echo '<div class="cb-lc-row"><span class="cb-lc-label">' . htmlspecialchars($cbRow[0], ENT_QUOTES, 'UTF-8') . '</span>';
        echo '<input type="text" readonly value="' . htmlspecialchars($cbRow[1], ENT_QUOTES, 'UTF-8') . '" class="cb-lc-input">';
        echo '<button type="button" class="cb-btn ghost cb-copy" data-copy="' . htmlspecialchars($cbRow[1], ENT_QUOTES, 'UTF-8') . '">复制</button>';
        echo '<span class="cb-lc-tip">' . htmlspecialchars($cbRow[2], ENT_QUOTES, 'UTF-8') . '</span></div>';
    }
    echo '</div>';

    /* ---- 头部 Meta 输出 ---- */
    $headerMeta = new Typecho_Widget_Helper_Form_Element_Checkbox('headerMeta',
        array(
            // 选项 label 支持 HTML（Checkbox 用 ->html() 原样输出）：
            // 键名胶囊 + 淡色描述，由后台 CSS（cb-hm-key/cb-hm-desc）排版为一行一项
            'description' => _t('<span class="cb-hm-key">description</span><span class="cb-hm-desc">文章摘要描述，搜索引擎结果摘要来源，不建议关</span>'),
            'keywords'    => _t('<span class="cb-hm-key">keywords</span><span class="cb-hm-desc">文章关键词，搜索引擎权重低但无副作用</span>'),
            'generator'   => _t('<span class="cb-hm-key">generator</span><span class="cb-hm-desc">暴露程序名与版本号（Typecho 1.3.0），安全上不建议开</span>'),
            'template'    => _t('<span class="cb-hm-key">template</span><span class="cb-hm-desc">暴露主题名（combox）</span>'),
            'pingback'    => _t('<span class="cb-hm-key">pingback</span><span class="cb-hm-desc">需后台「允许 XML-RPC」设为 pingback/完全开启才实际输出</span>'),
            'xmlrpc'      => _t('<span class="cb-hm-key">xmlrpc</span><span class="cb-hm-desc">写作客户端（如 MarsEdit）自动发现接口</span>'),
            'wlw'         => _t('<span class="cb-hm-key">wlw</span><span class="cb-hm-desc">Windows Live Writer 时代的产物，已淘汰</span>'),
            'rss1'        => _t('<span class="cb-hm-key">rss1</span><span class="cb-hm-desc">RSS 1.0 订阅（rdf），与主题全站 feed 无重复，纯增量</span>'),
            'rss2'        => _t('<span class="cb-hm-key">rss2</span><span class="cb-hm-desc">当前归档的 RSS 订阅，勾选后主题自绘的全站 feed 让位避免两条 RSS</span>'),
            'atom'        => _t('<span class="cb-hm-key">atom</span><span class="cb-hm-desc">Atom 订阅，与主题全站 feed 无重复，纯增量</span>'),
            'social'      => _t('<span class="cb-hm-key">social</span><span class="cb-hm-desc">Typecho 官方 OG/Twitter 标签，勾选后主题自绘 OG 段让位；主题自动补 og:image 并升级大图卡片</span>'),
            'antiSpam'    => _t('<span class="cb-hm-key">antiSpam</span><span class="cb-hm-desc">评论反垃圾隐藏 token，访客有交互行为后才注入</span>'),
        ),
        array('description', 'keywords'), _t('头部 Meta 输出（选中就显示）'), _t('控制 $this->header() 的默认输出项。默认只输出 description / keywords，与 1.0.7 完全一致。官方嵌套回复脚本 commentReply 固定关闭（主题已自研回复交互），不提供开关。改动保存后立即生效，无需清缓存。'));
    $form->addInput($headerMeta);

    /* ---- 开发者 ---- */
    $customCss = new Typecho_Widget_Helper_Form_Element_Textarea('customCss', NULL, NULL, _t('自定义 CSS'), _t('将追加到页面 head 末尾，可覆盖主题样式。'));
    $form->addInput($customCss);

    $customHead = new Typecho_Widget_Helper_Form_Element_Textarea('customHead', NULL, NULL, _t('自定义 head 的 HTML'), _t('输出到 head 中的任意 HTML，可用于第三方 meta、统计等。'));
    $form->addInput($customHead);

    $customBodyEnd = new Typecho_Widget_Helper_Form_Element_Textarea('customBodyEnd', NULL, NULL, _t('自定义 body 底部 HTML'), _t('输出到 body 结束之前的任意 HTML，可用于统计、客服等 JS。'));
    $form->addInput($customBodyEnd);
}

/* =============
 * 主题初始化
 * ============= */
function themeInit($archive)
{
    // mbstring 是 Typecho 的硬依赖，缺失时给出明确提示而不是白屏
    if (!function_exists('mb_strlen')) {
        exit('ComBox 主题需要 PHP mbstring 扩展，请在 php.ini 中启用后重试。');
    }

    // 截断过长的 User-Agent，防止超出 comments 表 agent 字段 varchar(512) 导致写入失败
    if (isset($_SERVER['HTTP_USER_AGENT'])) {
        $_SERVER['HTTP_USER_AGENT'] = mb_substr($_SERVER['HTTP_USER_AGENT'], 0, 500);
    }

    $opt = Helper::options();

    // 多语言：在任何输出前解析语言（处理 ?lang= 下写 Cookie）；
    // 自动识别模式下加 Vary 头，避免 CDN/代理把不同语言的页面混缓存
    combox_lang();
    if (combox_opt('defaultLang', 'zh-CN') === 'auto') {
        header('Vary: Accept-Language');
    }

    // 加密文章/页面：处理解锁密码提交（必须在任何输出之前完成）
    combox_protect_guard($archive);

    // 搜索索引 JSON 接口（按需加载，避免在每个页面内嵌大段索引数据）
    if ($archive->request->is('comboxSearchIndex=1')) {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, max-age=0');
        header('X-Content-Type-Options: nosniff');
        echo json_encode(combox_search_index(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    // 友链检测接口（计划任务访问）：?comboxLinkCheck=<token> 跑一次检测，
    // ?comboxEnvCheck=<token> 输出环境自检；两个入口共用同一 token，错误 token 一律 403
    $cbCheck = $archive->request->get('comboxLinkCheck');
    $cbEnv = $archive->request->get('comboxEnvCheck');
    if ($cbCheck !== null || $cbEnv !== null) {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, max-age=0');
        $cbGiven = $cbCheck !== null ? (string)$cbCheck : (string)$cbEnv;
        $cbToken = combox_link_token();
        if ($cbGiven === '' || !is_string($cbToken) || !hash_equals($cbToken, $cbGiven)) {
            // Typecho 1.3 的响应出口在退出时由 Response::sendHeaders() 强制回写状态行，
            // 必须同步设置 Response 单例的状态，否则 ob 回调会把 403 覆盖回 200
            if (class_exists('\\Typecho\\Response')) {
                \Typecho\Response::getInstance()->setStatus(403);
            } else {
                http_response_code(403);
            }
            echo '{"error":"forbidden"}';
            exit;
        }
        if ($cbEnv !== null) {
            echo json_encode(combox_env_check(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }
        // 计划任务里 max_execution_time 可能偏小，主动放宽；探测自身还有 80% 时间保护
        @set_time_limit(300);
        echo json_encode(combox_link_check_run(true), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    // 使用后台「设置-阅读-每页文章数目」
    if ($archive->is('archive') || $archive->is('index')) {
        $archive->parameter->pageSize = $opt->pageSize ? $opt->pageSize : 10;
    }

    // 评论嵌套最多 5 层
    $opt->commentsMaxNestingLevels = 5;
    $opt->commentsThreaded = true;

    // 文章置顶：接管首页列表查询，置顶文章仅在首页第一页显示
    if ($archive->is('index')) {
        Typecho_Plugin::factory('Widget_Archive')->query = 'combox_pinned_handle';
    }
}

/**
 * 首页置顶文章处理（由 themeInit 注册到 Widget_Archive->query 钩子）
 *
 * 仅在首页第一页生效：
 *  - 置顶文章优先压入输出栈（注入 is_pinned 标识供模板显示「置顶」标签）
 *  - 常规查询排除置顶文章（避免重复）并减少对应数量，保证总数 = 每页文章数
 * 分类/标签/搜索页不注册此钩子，置顶文章按正常顺序显示，不显示「置顶」标签。
 *
 * @param Widget_Archive $archive 归档对象
 * @param Typecho_Db_Query $select 查询对象
 * @return void
 */
function combox_pinned_handle($archive, $select)
{
    $db = Typecho_Db::get();

    // 全部标记为置顶的文章（按发布时间倒序）
    $pinned = $db->fetchAll(
        $db->select('table.fields.cid')
            ->from('table.fields')
            ->join('table.contents', 'table.contents.cid = table.fields.cid')
            ->where('table.fields.name = ?', 'pinned')
            ->where('table.fields.str_value = ?', 'on')
            ->order('table.contents.created', Typecho_Db::SORT_DESC)
    );

    $page = $archive->request->get('page', 1);
    $pushedCount = 0;

    if ($page == 1) {
        foreach ($pinned as $row) {
            $cid = isset($row['cid']) ? intval($row['cid']) : 0;
            if ($cid <= 0) {
                continue;
            }
            $post = $db->fetchRow($archive->select()->where('table.contents.cid = ?', $cid));
            if ($post) {
                $post['is_pinned'] = true;
                $archive->push($post);
                $pushedCount++;
                // 首页第一页排除置顶文章，避免重复输出
                $select->where('table.contents.cid != ?', $cid);
            }
        }

        // 减少常规查询数量，保证总数 = 后台设定的每页文章数
        if ($pushedCount > 0) {
            $originalLimit = intval($select->getAttribute('limit'));
            if ($originalLimit > $pushedCount) {
                $select->limit($originalLimit - $pushedCount);
            }
        }
    }

    // 执行常规查询并压入输出栈
    $db->fetchAll($select, array($archive, 'push'));
}

/**
 * 文章 / 独立页面编辑页的自定义字段
 *
 * description：自定义摘要内容，用于 meta description 和 OG/Twitter 描述。
 * keywords：自定义关键词，英文逗号分隔。
 * thumb：文章头图 URL，用于文章列表、OG 分享图等。
 * copyrightNotice：控制 post 内容页「引用卡片：来源 / 版权」是否显示。
 * pinned：文章置顶（on / off，默认 off）。
 * 直接继承其数据；置顶文章显示在首页第一页最前面。
 */
function themeFields($layout)
{
    // 后台编辑页排版修正：注册一次即可（字段渲染发生在底部钩子之前）
    combox_admin_fields_hook();

    $layout->addItem(new Typecho_Widget_Helper_Form_Element_Textarea('description', null, null, _t('自定义摘要'), _t('您可以在此处为文章/页面定义摘要内容，将用于 meta name="description" 和 OG/Twitter 描述。留空则自动从正文提取。')));

    $layout->addItem(new Typecho_Widget_Helper_Form_Element_Text('keywords', null, null, _t('自定义关键词'), _t('您可以输入这篇文章/页面的关键词，多个关键词之间用英文逗号分隔。留空则使用文章的标签作为关键词。')));

    $layout->addItem(new Typecho_Widget_Helper_Form_Element_Text('thumb', null, null, _t('文章头图'), _t('输入图片 URL 作为该文章的头图（用于文章列表、OG 分享图等）。留空则使用默认头图逻辑。')));

    $layout->addItem(new Typecho_Widget_Helper_Form_Element_Radio('copyrightNotice', array(
        'show' => '显示',
        'hide' => '隐藏',
    ), null, _t('版权声明'), _t('选择「显示」时，文章内容底部会显示「引用卡片：来源 / 版权」（含博主头像、文章链接复制按钮与版权协议）。默认不选即不显示。')));

    $layout->addItem(new Typecho_Widget_Helper_Form_Element_Radio('pinned', array(
        'on'  => '开启置顶',
        'off' => '关闭置顶',
    ), 'off', _t('文章置顶'), _t('开启后该文章将显示在首页第一页的最前面。')));
}

/**
 * 后台撰写 / 编辑页：修正主题自定义字段的排版
 *
 * 主题字段被 Typecho 的 getDefaultFieldItems() 从 ul.typecho-option 里
 * 摘出来重新包进「div.field-name + div.field-value > div」，于是后台原有的
 * `.typecho-option input.text{width:100%}` / `textarea{width:100%}` 全部失效；
 * 又因为 ul.fields 带 .mono（等宽字体）、.description 带 -0.5em 负边距，
 * 说明文字会压在输入框上。这里只注入一段样式补齐，不改核心文件。
 *
 * 钩子在 write-post.php / write-page.php 的底部触发，晚于字段渲染。
 */
function combox_admin_fields_hook()
{
    static $registered = false;
    if ($registered) return;
    $registered = true;

    if (!defined('__TYPECHO_ADMIN__')) return;

    if (class_exists('\Typecho\Plugin')) {
        \Typecho\Plugin::factory('admin/write-post.php')->bottom = 'combox_admin_field_styles';
        \Typecho\Plugin::factory('admin/write-page.php')->bottom = 'combox_admin_field_styles';
    } elseif (class_exists('Typecho_Plugin')) {
        Typecho_Plugin::factory('admin/write-post.php')->bottom = 'combox_admin_field_styles';
        Typecho_Plugin::factory('admin/write-page.php')->bottom = 'combox_admin_field_styles';
    }
}

/**
 * 输出后台自定义字段的样式（仅编辑页）
 */
function combox_admin_field_styles()
{
    if (!defined('__TYPECHO_ADMIN__')) return;

    echo "<style id=\"combox-admin-fields\">\n" . combox_admin_field_css() . "\n</style>\n";
}

/**
 * 自定义字段样式内容
 */
function combox_admin_field_css()
{
    return <<<'CSS'
/* ===== ComBox：后台自定义字段排版修正（只影响主题注册的字段行）===== */

/* ul.fields 带 .mono，中文会落到等宽回退字体上，看起来比界面字大一号。
   这几类元素改回后台正文字体（原始字段行仍是等宽，保持原样）。 */
#custom-field .fields .field .field-name > .typecho-label,
#custom-field .fields .field .field-value > div > input.text,
#custom-field .fields .field .field-value > div > textarea,
#custom-field .fields .field .field-value > div > .description {
  font-family: -apple-system, BlinkMacSystemFont, "Helvetica Neue", "PingFang SC",
    "Microsoft YaHei", sans-serif;
}

/* 名称列固定宽度：与下方原始字段行（字段名 150px + 类型下拉 ≈ 249px）的起点对齐 */
#custom-field .fields .field .field-name > .typecho-label {
  flex: 0 0 100px;
  box-sizing: border-box;
  padding-right: 10px;
  font-size: 1em;
  font-weight: 600;
  line-height: 1.6;
  color: #444;
}

/* 主题字段的输入区被核心包了一层 div，让它吃满剩余宽度 */
#custom-field .fields .field .field-value > div {
  flex: 1 1 auto;
  min-width: 0;
}

/* 单行输入与多行文本框拉满整行 */
#custom-field .fields .field .field-value > div > input.text,
#custom-field .fields .field .field-value > div > textarea {
  width: 100%;
  box-sizing: border-box;
}

#custom-field .fields .field .field-value > div > textarea {
  line-height: 1.6;
}

/* 说明文字：抵掉 .typecho-post-area .description 的 -0.5em 负边距 */
#custom-field .fields .field .field-value > div > .description {
  margin: .45em 0 0;
  line-height: 1.6;
}

/* 单选（版权声明 / 置顶）保持行内排列 */
#custom-field .fields .field .field-value > div > span {
  display: inline-flex;
  align-items: center;
  margin-right: 14px;
}

@media (max-width: 575px) {
  #custom-field .fields .field .field-name > .typecho-label {
    flex: 0 0 auto;
  }
}
CSS;
}

/* ============
 * 通用小工具
 * ============ */

/**
 * 获取主题配置值（带默认）
 */
function combox_opt($key, $default = '')
{
    $opt = Helper::options();
    $val = isset($opt->{$key}) ? $opt->{$key} : $default;
    return $val === null || $val === '' ? $default : $val;
}

/**
 * R02：头部 Meta 可配置项白名单（12 项，不含固定关闭的 commentReply）
 */
function combox_header_meta_keys()
{
    return array(
        'generator', 'template', 'pingback', 'xmlrpc', 'wlw',
        'rss1', 'rss2', 'atom', 'social', 'antiSpam',
        'description', 'keywords',
    );
}

/**
 * 归一化 headerMeta 配置：数组 / 逗号字符串 / 空值统一转数组，白名单过滤。
 * 从未保存过该项（老库）时返回默认值 [description, keywords]，与 1.0.7 输出一致。
 *
 * @return array
 */
function combox_header_meta()
{
    static $meta = null;
    if ($meta !== null) {
        return $meta;
    }
    $val = combox_opt('headerMeta');
    if (is_array($val)) {
        $list = $val;
    } elseif (is_string($val) && trim($val) !== '') {
        $list = array_map('trim', explode(',', $val));
    } else {
        // 老库默认：只输出 description / keywords（1.0.7 行为）
        $list = array('description', 'keywords');
    }
    $meta = array_values(array_intersect(
        combox_header_meta_keys(),
        array_filter($list, 'strlen')
    ));
    return $meta;
}

/**
 * 某项头部输出是否被勾选
 *
 * @param string $key 键名（12 项白名单之一）
 * @return bool
 */
function combox_header_has($key)
{
    return in_array($key, combox_header_meta(), true);
}

/**
 * 生成 $this->header() 的规则串：13 项全集减去选中项，每项拼 key= 用 & 连接。
 * commentReply 不在后台可选项里 → 恒落入未选中 → 恒被写成 commentReply=，
 * Typecho 官方嵌套回复脚本在任何配置下都不会输出。
 *
 * @return string|null 12 项全勾时只剩 commentReply=；空串返回 null
 */
function combox_header_rule()
{
    $all = array_merge(combox_header_meta_keys(), array('commentReply'));
    $selected = combox_header_meta();
    $rule = array();
    foreach ($all as $key) {
        if (!in_array($key, $selected, true)) {
            $rule[] = $key . '=';
        }
    }
    return $rule ? implode('&', $rule) : null;
}

/* ============
 * 友链有效性探测
 * ============ */

/**
 * 友链检测 token：首次调用时自动生成并落库，之后固定不变。
 * ?comboxLinkCheck=<token> 与 ?comboxEnvCheck=<token> 共用同一个 token。
 *
 * @return string
 */
function combox_link_token()
{
    static $token = null;
    if ($token !== null) {
        return $token;
    }
    // 优先读独立 option（独立行不依赖 theme:combox 是否存在，换主题/全新安装都稳定）
    $token = combox_opt('linkCheckToken', '');
    if (is_string($token) && strlen($token) >= 8) {
        return $token;
    }
    // 兜底：读独立 option 行（历史版本可能写在 linkCheckToken 独立行）
    if (!is_string($token) || $token === '') {
        try {
            $db = Typecho_Db::get();
            $row = $db->fetchRow($db->select('value')->from('table.options')->where('name = ?', 'linkCheckToken'));
            if ($row && is_string($row['value']) && strlen($row['value']) >= 8) {
                return $token = $row['value'];
            }
        } catch (Exception $e) { /* 忽略 */ }
    }
    // 生成新 token 并写入独立 option（写入失败则本次请求用内存值，下次重试）
    if (function_exists('random_bytes')) {
        $token = bin2hex(random_bytes(16));
    } else {
        $token = md5(uniqid((string)mt_rand(), true));
    }
    combox_link_option_write('linkCheckToken', $token);
    return $token;
}

/**
 * 友链 URL 列表（去重；只放行 http/https 绝对地址，相对地址不参与探测）
 *
 * @return array
 */
function combox_link_urls()
{
    $urls = array();
    foreach (combox_links() as $item) {
        // skip 为真的友链不参与探测（对方有 WAF 拦机房 IP、或不想被检测时使用）
        if (!empty($item['skip'])) {
            continue;
        }
        $u = combox_safe_url(isset($item['url']) ? $item['url'] : '', false);
        if ($u !== '' && !isset($urls[$u])) {
            $urls[$u] = $u;
        }
    }
    return array_values($urls);
}

/**
 * 判断 IP 是否私有/保留地址（防 SSRF）
 *
 * @param string $ip
 * @return bool
 */
function combox_ip_private($ip)
{
    if (strpos($ip, ':') !== false) {
        $ip = strtolower($ip);
        if ($ip === '::1' || $ip === '::') return true;
        if (strncmp($ip, 'fc', 2) === 0 || strncmp($ip, 'fd', 2) === 0) return true; // fc00::/7
        if (preg_match('/^fe[89ab]/', $ip)) return true; // fe80::/10
        return false;
    }
    $long = ip2long($ip);
    if ($long === false) return false;
    if (($long & 0xFF000000) === 0x00000000) return true; // 0.0.0.0/8
    if (($long & 0xFF000000) === 0x0A000000) return true; // 10.0.0.0/8
    if (($long & 0xFF000000) === 0x7F000000) return true; // 127.0.0.0/8
    if (($long & 0xFFF00000) === 0xAC100000) return true; // 172.16.0.0/12
    if (($long & 0xFFFF0000) === 0xC0A80000) return true; // 192.168.0.0/16
    if (($long & 0xFFFF0000) === 0xA9FE0000) return true; // 169.254.0.0/16
    if (($long & 0xFFC00000) === 0x64400000) return true; // 100.64.0.0/10
    return false;
}

/**
 * SSRF 防护：仅放行 http/https，且域名解析后的所有 IP 均为公网地址。
 * DNS 解析失败（域名不存在）时放行——交给探测阶段判 net 类失败。
 *
 * @param string $url
 * @return bool true=允许发起请求
 */
function combox_link_url_allowed($url)
{
    $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
    if ($scheme !== 'http' && $scheme !== 'https') {
        return false;
    }
    $host = (string)parse_url($url, PHP_URL_HOST);
    if ($host === '') {
        return false;
    }
    if (filter_var($host, FILTER_VALIDATE_IP)) {
        return !combox_ip_private($host);
    }
    $ips = @gethostbynamel($host);
    if ($ips === false) {
        return true; // 解析失败由探测阶段归类
    }
    foreach ($ips as $ip) {
        if (combox_ip_private($ip)) {
            return false;
        }
    }
    return true;
}

/**
 * 出口自检：固定地址 3 秒内 HEAD 不通则判定本地出口异常
 *
 * @return bool
 */
function combox_link_outbound_ok()
{
    if (!function_exists('curl_init')) {
        return false;
    }
    $ch = curl_init();
    curl_setopt_array($ch, array(
        CURLOPT_URL => 'https://www.aliyun.com/',
        CURLOPT_NOBODY => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 3,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
        CURLOPT_NOPROXY => '*',
    ));
    curl_exec($ch);
    $ok = curl_errno($ch) === 0;
    curl_close($ch);
    return $ok;
}

/**
 * 初始化探测 curl 句柄（HEAD；UA 自报身份；不带 Referer；仅 http/https；IPv4）
 *
 * @param string $url
 * @param string $ua
 * @return resource
 */
function combox_link_curl_init($url, $ua)
{
    $ch = curl_init();
    curl_setopt_array($ch, array(
        CURLOPT_URL => $url,
        CURLOPT_NOBODY => true,
        CURLOPT_RETURNTRANSFER => true,
        // 建连 3s / 整体 5s：HEAD 探测正常站点多在 1s 内返回，
        // 超过 5s 基本是死站或被对端丢包，继续等只会拖慢整轮（超时归「未知」不判死）
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 5,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 3,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_USERAGENT => $ua,
        CURLOPT_REFERER => '',
        CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        // 探测必须直连：服务器若配了 http_proxy 环境变量，走代理会让结果失真
        CURLOPT_NOPROXY => '*',
    ));
    return $ch;
}

/**
 * 单条探测结果分类：ok / unknown / fail + 类型 net|http|ssl
 *
 * @param resource $ch
 * @return array s / code / type
 */
function combox_link_curl_classify($ch)
{
    curl_exec($ch);
    $errno = curl_errno($ch);
    $code = intval(curl_getinfo($ch, CURLINFO_RESPONSE_CODE));
    // HEAD 被拒（405/501）退回 GET 只读前 1KB
    if ($errno === 0 && ($code === 405 || $code === 501)) {
        curl_setopt_array($ch, array(
            CURLOPT_NOBODY => false,
            CURLOPT_RANGE => '0-1023',
        ));
        curl_exec($ch);
        $errno = curl_errno($ch);
        $code = intval(curl_getinfo($ch, CURLINFO_RESPONSE_CODE));
    }
    if ($errno !== 0) {
        // 证书类错误 → ssl（默认 unknown，后台可改按失败处理）
        if (in_array($errno, array(CURLE_SSL_CERTPROBLEM, CURLE_SSL_PEER_CERTIFICATE, CURLE_SSL_CACERT, CURLE_SSL_CACERT_BADFILE), true)) {
            return array('s' => 'ssl', 'code' => 0, 'type' => 'ssl');
        }
        // 域名解析失败：域名已不存在/过期，属明确失效（仍计入 net，DNS 整体故障时由熔断丢弃整轮）
        if ($errno === CURLE_COULDNT_RESOLVE_HOST) {
            return array('s' => 'fail', 'code' => 0, 'type' => 'net');
        }
        // TCP 层就没连上（超时 / 连接被拒）：机房 IP 常被对方 WAF、CC 防护静默丢包，
        // 无法区分「站点真挂了」与「被拦截」，归 unknown（灰点，不判死），避免误伤正常友链
        if (in_array($errno, array(CURLE_OPERATION_TIMEDOUT, CURLE_COULDNT_CONNECT), true)) {
            return array('s' => 'unknown', 'code' => 0, 'type' => 'net');
        }
        // 其余：TCP 已建立，但对端会话异常（TLS 握手失败 / 连接被重置 / 空响应 / 重定向死循环）。
        // 典型场景：主机还活着、80 端口能通，但 443 的服务坏了 —— 访客打开就是「无法访问」，
        // 属于站点真的不可用，按失效处理（连续 2 次才判死，误判可用「不参与探测」兜底）
        return array('s' => 'fail', 'code' => 0, 'type' => 'net');
    }
    if ($code >= 200 && $code < 400) {
        return array('s' => 'ok', 'code' => $code, 'type' => 'ok');
    }
    // 404/410/451：资源已不存在或依法不可用 → 明确失效
    if ($code === 404 || $code === 410 || $code === 451) {
        return array('s' => 'fail', 'code' => $code, 'type' => 'http');
    }
    // 其余（401/403/反爬 429/5xx 服务端临时故障）→ unknown，不判死
    return array('s' => 'unknown', 'code' => $code, 'type' => 'http');
}

/**
 * 批量探测：单批最多 20 路并发（无 curl_multi 时回退串行），落盘由外层控制。
 * 并发上限取 20：常见友链数量下可一轮跑完，避免分多批串行叠加等待；
 * 同时不至于一次开过多句柄耗尽文件描述符。
 * 返回 results + net 计数 + partial（未跑完标记）。
 *
 * @param array $urls
 * @return array
 */
function combox_link_probe(array $urls)
{
    if (!function_exists('curl_init')) {
        return array('error' => 'curl-unavailable');
    }
    $urls = array_values(array_unique(array_filter(array_map('trim', $urls), 'strlen')));
    if (empty($urls)) {
        return array('error' => 'no-urls');
    }
    if (!combox_link_outbound_ok()) {
        return array('error' => 'outbound-fail');
    }

    $hasMulti = function_exists('curl_multi_init');
    $siteUrl = rtrim(Helper::options()->siteUrl, '/');
    $ua = 'Mozilla/5.0 (compatible; ComBox-LinkCheck/1.1; +' . $siteUrl . ')';

    $results = array();
    $net = 0;
    $done = 0;
    $started = microtime(true);
    $timeLimit = intval(ini_get('max_execution_time'));
    if ($timeLimit <= 0) {
        $timeLimit = 60; // 无法读取时按保守值保护
    }
    $deadline = $started + $timeLimit * 0.8;

    // 并发上限 20：11 条友链可一批跑完（原来 10/批会把 11 条切成 2 批串行，最坏多等一轮超时）
    $concurrency = 20;
    foreach (array_chunk($urls, $concurrency) as $batch) {
        if (microtime(true) >= $deadline) {
            break; // 时间保护：剩余留到下次续跑
        }
        if ($hasMulti) {
            $mh = curl_multi_init();
            $handles = array();
            foreach ($batch as $u) {
                if (!combox_link_url_allowed($u)) {
                    $results[$u] = array('s' => 'fail', 'code' => 0, 'type' => 'ssrf');
                    $done++;
                    continue;
                }
                $ch = combox_link_curl_init($u, $ua);
                curl_multi_add_handle($mh, $ch);
                $handles[(int)$ch] = array($u, $ch);
            }
            if ($handles) {
                $running = 0;
                do {
                    $mrc = curl_multi_exec($mh, $running);
                    if ($running > 0) {
                        curl_multi_select($mh, 0.2);
                    }
                } while ($mrc === CURLM_CALL_MULTI_PERFORM || $running > 0);
                foreach ($handles as $pair) {
                    list($u, $ch) = $pair;
                    // 先从 multi 摘下句柄再分类：句柄还挂在 multi 上时 curl_exec 会报
                    // errno 2（easy handle already used in multi handle）
                    curl_multi_remove_handle($mh, $ch);
                    $r = combox_link_curl_classify($ch);
                    $results[$u] = $r;
                    if ($r['type'] === 'net') {
                        $net++;
                    }
                    $done++;
                    curl_close($ch);
                }
            }
            curl_multi_close($mh);
        } else {
            foreach ($batch as $u) {
                if (microtime(true) >= $deadline) {
                    break 2;
                }
                if (!combox_link_url_allowed($u)) {
                    $results[$u] = array('s' => 'fail', 'code' => 0, 'type' => 'ssrf');
                    $done++;
                    continue;
                }
                $ch = combox_link_curl_init($u, $ua);
                $r = combox_link_curl_classify($ch);
                curl_close($ch);
                $results[$u] = $r;
                if ($r['type'] === 'net') {
                    $net++;
                }
                $done++;
            }
        }
    }
    return array(
        'results' => $results,
        'net' => $net,
        'total' => $done,
        'partial' => $done < count($urls),
    );
}

/**
 * 写独立 option（linkStatusData / linkCheckLock 等）：存在则更新，不存在则插入。
 *
 * @param string $name
 * @param string $value
 * @return bool
 */
function combox_link_option_write($name, $value)
{
    try {
        $db = Typecho_Db::get();
        // Typecho 1.3：Db::query() 对 UPDATE 直接返回受影响行数（无 affectedRows() 方法）
        $affected = $db->query($db->update('table.options')
            ->rows(array('value' => $value))
            ->where('name = ?', $name));
        if (intval($affected) === 0) {
            $db->query($db->insert('table.options')
                ->rows(array('name' => $name, 'user' => 0, 'value' => $value)));
        }
        return true;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * 读友链检测缓存：url => array(s, fails, code, t)。无缓存/解析失败返回空数组。
 *
 * @return array
 */
function combox_link_status()
{
    static $status = null;
    if ($status !== null) {
        return $status;
    }
    $raw = combox_opt('linkStatusData', '');
    $data = is_string($raw) && $raw !== '' ? json_decode($raw, true) : array();
    if (!is_array($data) || !isset($data['items']) || !is_array($data['items'])) {
        $status = array();
    } else {
        $status = $data['items'];
    }
    return $status;
}

/**
 * 缓存最后更新时间戳（0 = 从未检测）
 *
 * @return int
 */
function combox_link_status_updated()
{
    $raw = combox_opt('linkStatusData', '');
    $data = is_string($raw) && $raw !== '' ? json_decode($raw, true) : array();
    return is_array($data) && isset($data['updated']) ? intval($data['updated']) : 0;
}

/**
 * 检测锁时间戳（0 = 未锁定）
 *
 * @return int
 */
function combox_link_lock_get()
{
    $raw = combox_opt('linkCheckLock', '');
    return is_string($raw) && $raw !== '' ? intval($raw) : 0;
}

function combox_link_lock_set()
{
    combox_link_option_write('linkCheckLock', (string)time());
}

function combox_link_lock_clear()
{
    try {
        $db = Typecho_Db::get();
        $db->query($db->delete('table.options')->where('name = ?', 'linkCheckLock'));
    } catch (Exception $e) { /* 忽略 */ }
}

/**
 * 检测日志（熔断 / 跳过原因），写主题 cache/link-check.log。
 */
function combox_link_log($event, $detail)
{
    try {
        $dir = dirname(__FILE__) . '/cache';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        @file_put_contents($dir . '/link-check.log', date('Y-m-d H:i:s') . ' [' . $event . '] ' . $detail . "\n", FILE_APPEND);
    } catch (Exception $e) { /* 日志失败不影响主流程 */ }
}

/**
 * 检测主流程：锁 → 周期 → 出口自检 → 批量探测 → 熔断 → 合并 fails → 落盘。
 *
 * @param bool $force 强制忽略周期与锁（手动 token 触发）
 * @return array
 */
function combox_link_check_run($force = false)
{
    if (combox_opt('linkCheckEnable', '1') !== '1') {
        return array('skipped' => 'disabled');
    }
    if (!function_exists('curl_init')) {
        return array('skipped' => 'curl-unavailable');
    }
    if (!$force) {
        $lock = combox_link_lock_get();
        if ($lock > 0 && (time() - $lock) < 1800) {
            return array('skipped' => 'locked');
        }
        $updated = combox_link_status_updated();
        $interval = intval(combox_opt('linkCheckInterval', '3')) * 86400;
        if ($updated > 0 && (time() - $updated) < $interval) {
            return array('skipped' => 'fresh');
        }
    }
    $urls = combox_link_urls();
    if (empty($urls)) {
        return array('skipped' => 'no-links');
    }

    combox_link_lock_set();
    $probe = combox_link_probe($urls);
    if (isset($probe['error'])) {
        combox_link_lock_clear();
        combox_link_log('skip', $probe['error']);
        return $probe;
    }

    // 熔断：net 类（超时/连接被拒/DNS）占比超 60% 判定本地出口异常，本轮结果整体丢弃。
    // 阈值不宜过低：net 已不判死（只标未知），少数站点被对端 WAF 丢包属正常，不该整轮丢弃
    $netRatio = $probe['total'] > 0 ? $probe['net'] / $probe['total'] : 0;
    if ($netRatio > 0.6) {
        combox_link_lock_clear();
        combox_link_log('circuit-breaker', 'net=' . $probe['net'] . ' total=' . $probe['total'] . ' ratio=' . round($netRatio, 2));
        return array('skipped' => 'circuit-breaker');
    }

    // 合并旧状态：连续 2 次「明确失败」才判死，恢复只需 1 次成功。
    // 首次失败先标「未知」（灰点）而不是绿色，避免出现「打不开却显示正常」的错觉，
    // 视觉上是 绿 → 灰 → 红 的渐进；超时、连接被拒、5xx 等不确定情况不累积失败次数
    $old = combox_link_status();
    $items = $old;
    $sslFail = combox_opt('linkCheckSslFail', '0') === '1';
    foreach ($probe['results'] as $url => $r) {
        $prev = isset($old[$url]) && is_array($old[$url]) ? $old[$url] : array('s' => 'ok', 'fails' => 0);
        if ($r['s'] === 'ok') {
            $items[$url] = array('s' => 'ok', 'fails' => 0, 'code' => intval($r['code']), 't' => time());
        } elseif ($r['s'] === 'unknown') {
            $items[$url] = array('s' => 'unknown', 'fails' => 0, 'code' => intval($r['code']), 't' => time());
        } elseif ($r['s'] === 'ssl') {
            if ($sslFail) {
                $fails = intval(isset($prev['fails']) ? $prev['fails'] : 0) + 1;
                $items[$url] = array('s' => $fails >= 2 ? 'fail' : 'unknown', 'fails' => $fails, 'code' => 0, 't' => time());
            } else {
                $items[$url] = array('s' => 'unknown', 'fails' => 0, 'code' => 0, 't' => time());
            }
        } else { // fail：http / net / ssrf
            $fails = intval(isset($prev['fails']) ? $prev['fails'] : 0) + 1;
            $items[$url] = array('s' => $fails >= 2 ? 'fail' : 'unknown', 'fails' => $fails, 'code' => intval($r['code']), 't' => time());
        }
    }
    // 清理已从 linksData 移除的条目
    foreach ($items as $url => $v) {
        if (!in_array($url, $urls, true)) {
            unset($items[$url]);
        }
    }
    combox_link_status_write(array('updated' => time(), 'items' => $items));
    combox_link_lock_clear();
    return array('done' => count($probe['results']), 'total' => count($urls), 'partial' => !empty($probe['partial']));
}

/**
 * 写检测缓存（linkStatusData option）。
 */
function combox_link_status_write(array $data)
{
    return combox_link_option_write('linkStatusData', json_encode($data));
}

/**
 * 兜底触发：无计划任务时，友链页输出完成后以 1/30 概率异步补测。
 * 必须在页面输出完成后调用（fastcgi_finish_request 之后检测在后台跑，访客感知为 0）。
 */
function combox_link_maybe_async()
{
    if (combox_opt('linkCheckEnable', '1') !== '1') {
        return;
    }
    if (!function_exists('curl_init')) {
        return; // D15：curl 不可用直接放弃，绝不在页面路径上硬跑
    }
    if (mt_rand(1, 30) !== 1) {
        return;
    }
    $lock = combox_link_lock_get();
    if ($lock > 0 && (time() - $lock) < 1800) {
        return;
    }
    $updated = combox_link_status_updated();
    $interval = intval(combox_opt('linkCheckInterval', '3')) * 86400;
    if ($updated > 0 && (time() - $updated) < $interval) {
        return;
    }
    if (function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
    } elseif (function_exists('ignore_user_abort')) {
        ignore_user_abort(true);
        while (ob_get_level() > 0) {
            ob_end_flush();
        }
        flush();
    } else {
        return; // 两者都不具备 → 放弃访客触发，只靠计划任务
    }
    combox_link_check_run();
}

/**
 * 环境自检（?comboxEnvCheck=<token>）：换服务器/搬家后一条 URL 确认检测能力。
 *
 * @return array
 */
function combox_env_check()
{
    $disabled = array_filter(array_map('trim', explode(',', (string)ini_get('disable_functions'))), 'strlen');
    $interesting = array('curl_exec', 'curl_multi_exec', 'exec', 'shell_exec', 'passthru', 'system', 'proc_open', 'fsockopen', 'file_get_contents');

    $fonts = array(
        'AliPuHuiTi_Regular.woff2' => is_file(dirname(__FILE__) . '/assets/fonts/AliPuHuiTi_Regular.woff2'),
        'AliSansTC.woff2'          => is_file(dirname(__FILE__) . '/assets/fonts/AliSansTC.woff2'),
        'AliSans_Regular.woff2'    => is_file(dirname(__FILE__) . '/assets/fonts/AliSans_Regular.woff2'),
    );

    // option 可写测试：写一个探针再删除
    $optionWritable = combox_link_option_write('comboxEnvCheckProbe', (string)time());
    if ($optionWritable) {
        try {
            $db = Typecho_Db::get();
            $db->query($db->delete('table.options')->where('name = ?', 'comboxEnvCheckProbe'));
        } catch (Exception $e) { /* 忽略 */ }
    }
    $cacheDir = dirname(__FILE__) . '/cache';
    $cacheWritable = is_dir($cacheDir) ? is_writable($cacheDir) : @mkdir($cacheDir, 0755, true);

    // 出网探测：固定地址 + linksData 前 3 条（3 秒 HEAD）
    $outbound = array();
    $targets = array('https://www.aliyun.com/');
    foreach (array_slice(combox_link_urls(), 0, 3) as $u) {
        $targets[] = $u;
    }
    $targets = array_values(array_unique($targets));
    if (function_exists('curl_init')) {
        foreach ($targets as $u) {
            if (!combox_link_url_allowed($u)) {
                $outbound[$u] = 'blocked';
                continue;
            }
            $ch = curl_init();
            curl_setopt_array($ch, array(
                CURLOPT_URL => $u,
                CURLOPT_NOBODY => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 3,
                CURLOPT_TIMEOUT => 3,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
                CURLOPT_NOPROXY => '*',
            ));
            curl_exec($ch);
            $outbound[$u] = curl_errno($ch) === 0 ? 'ok' : 'timeout';
            curl_close($ch);
        }
    } else {
        foreach ($targets as $u) {
            $outbound[$u] = 'curl-unavailable';
        }
    }

    return array(
        'php_version'          => PHP_VERSION,
        'sapi'                 => PHP_SAPI,
        'timezone'             => @date_default_timezone_get(),
        'ext'                  => array(
            'curl'       => function_exists('curl_init'),
            'curl_multi' => function_exists('curl_multi_init'),
            'mbstring'   => function_exists('mb_strlen'),
            'intl'       => class_exists('IntlDateFormatter'),
            'openssl'    => extension_loaded('openssl'),
        ),
        'disabled_functions'   => array_values(array_intersect($disabled, $interesting)),
        'fastcgi_finish_request' => function_exists('fastcgi_finish_request'),
        'allow_url_fopen'      => (string)ini_get('allow_url_fopen'),
        'fonts'                => $fonts,
        'writable'             => array('option' => $optionWritable, 'cache' => $cacheWritable),
        'outbound'             => $outbound,
        'last_check'           => combox_link_status_updated(),
        'link_check_enabled'   => combox_opt('linkCheckEnable', '1'),
    );
}

/**
 * 首屏主题：供 <html data-theme> 在服务端就确定，避免 <head> 里 JS 切换造成闪烁
 *
 * 优先级：访客 cookie（手动切换过）> 后台固定配色 > 空（交给 JS 跟随系统）
 *
 * @return string 'dark' | 'light' | ''
 */
function combox_initial_theme()
{
    $cookie = isset($_COOKIE['combox-theme']) ? trim((string)$_COOKIE['combox-theme']) : '';
    if ($cookie === 'dark' || $cookie === 'light') {
        return $cookie;
    }
    $color = combox_opt('themeColor', 'auto');
    return ($color === 'dark' || $color === 'light') ? $color : '';
}

/**
 * 将站内相对地址转换为绝对地址。
 */
function combox_safe_url($url, $allowRelative = true)
{
    $url = html_entity_decode(trim((string)$url), ENT_QUOTES, 'UTF-8');
    if ($url === '' || preg_match('/[\x00-\x1F\x7F]/', $url)) return '';

    if (strpos($url, '//') === 0) {
        $scheme = strtolower((string)parse_url(Helper::options()->siteUrl, PHP_URL_SCHEME));
        return ($scheme === 'http' ? 'http' : 'https') . ':' . $url;
    }

    $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
    if ($scheme !== '') {
        return in_array($scheme, array('http', 'https'), true) ? $url : '';
    }

    return $allowRelative ? $url : '';
}

function combox_absolute_url($url)
{
    $url = combox_safe_url($url, true);
    if ($url === '') return '';
    if (preg_match('#^https?://#i', $url)) return $url;
    if ($url[0] === '#') return '';
    return rtrim(Helper::options()->siteUrl, '/') . '/' . ltrim($url, '/');
}

/**
 * 从 HTML 或 Markdown 原文中提取第一张图片。
 */
function combox_extract_first_image($text)
{
    if (empty($text)) return '';
    if (!preg_match('/<img[^>]+(?:src|data-src)=["\']([^"\']+)["\']|!\[[^\]]*\]\(([^)]+)\)/i', $text, $m)) return '';
    $url = !empty($m[2]) ? $m[2] : $m[1];
    $url = trim(preg_replace('/\s+["\'].*["\']\s*$/', '', trim($url)));
    return combox_absolute_url($url);
}

/**
 * 返回未转义的文章纯文本摘要，供海报和 Meta 数据复用。
 */
function combox_plain_excerpt($widget, $length = 240)
{
    $custom = isset($widget->fields->description) ? trim((string)$widget->fields->description) : '';
    $text = $custom !== '' ? $custom : (string)$widget->text;
    $text = preg_replace('/<!--more-->/i', ' ', $text);
    $text = preg_replace('/```.*?```/s', ' ', $text);
    $text = preg_replace('/!\[.*?\]\(.*?\)/', ' ', $text);
    $text = preg_replace('/\[([^\]]*)\]\([^\)]*\)/', '$1', $text);
    $text = str_replace(array('##', '**', '*', '> ', '`', '---'), array(' ', '', '', '', '', ' '), $text);
    $text = trim(preg_replace('/\s+/u', ' ', strip_tags($text)));
    if ($length > 0 && mb_strlen($text) > $length) return mb_substr($text, 0, $length) . '…';
    return $text;
}

/**
 * 获取分享海报封面：指定头图 → 正文首图 → 按文章固定选取随机图 → 色块。
 */
function combox_share_cover($widget)
{
    $thumb = isset($widget->fields->thumb) ? trim((string)$widget->fields->thumb) : '';
    if ($thumb !== '') return combox_absolute_url($thumb);

    $cover = combox_extract_first_image($widget->text);
    if ($cover === '' && isset($widget->content)) $cover = combox_extract_first_image($widget->content);
    if ($cover !== '') return $cover;

    $shareDir = dirname(__FILE__) . '/assets/share';
    $files = glob($shareDir . '/*.jpg');
    if (!empty($files)) {
        natsort($files);
        $files = array_values($files);
        $index = abs(intval($widget->cid)) % count($files);
        return rtrim(Helper::options()->themeUrl, '/') . '/assets/share/' . rawurlencode(basename($files[$index]));
    }
    return '';
}

/**
 * 自定义 Gravatar 头像 URL（头像源由后台手工填写）
 */
function combox_gravatar($email, $size = 80, $rating = 'g')
{
    $source = rtrim(combox_opt('gravatarSource', 'https://gravatar.com/avatar'), '/');
    $hash = md5(strtolower(trim($email)));
    $d = 'mp';
    return $source . '/' . $hash . '?s=' . intval($size) . '&d=' . $d . '&r=' . $rating;
}

/**
 * 输出内联 SVG 图标（与新模板完全一致的图标代码，直写模板）
 */
function combox_icon($name)
{
    $icons = array(
        // 相册：圆角方块 + 图片图案
        'photo'    => '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5.5"/><circle cx="8.6" cy="8.6" r="1.6"/><path d="M4.2 16.4 8.5 11.9a1.5 1.5 0 0 1 2.1 0l4.5 4.6"/><path d="m13.6 13.9 1.2-1.2a1.5 1.5 0 0 1 2.1 0l2.9 2.9"/></svg>',
        // 归档：圆角方块 + 拱形文件柜
        'archives' => '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="3.5" width="17" height="17" rx="4.5"/><path d="M8 4.2v6.3l2.6-1.9 2.6 1.9V4.2"/><path d="M8 14.6h8M8 17.6h4.6"/></svg>',
        // 友链：圆角方块 + 链环
        'links'    => '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5.5"/><path d="M11.2 12.8a3.1 3.1 0 0 0 4.4 0l1.3-1.3a3.1 3.1 0 0 0-4.4-4.4l-.8.8"/><path d="M12.8 11.2a3.1 3.1 0 0 0-4.4 0l-1.3 1.3a3.1 3.1 0 0 0 4.4 4.4l.8-.8"/></svg>',
        // 关于：六边形 + 用户
        'about'    => '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.8 20 7.3v9.4L12 21.2 4 16.7V7.3z"/><circle cx="12" cy="10.4" r="2.3"/><path d="M7.8 17.1a4.7 4.7 0 0 1 8.4 0"/></svg>',
        // RSS
        'rss'      => '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="6" cy="18" r="1.6" fill="currentColor" stroke="none"/><path d="M5 12a7 7 0 0 1 7 7"/><path d="M5 5a14 14 0 0 1 14 14"/></svg>',
        // 搜索
        'search'   => '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m16.4 16.4 4.1 4.1"/></svg>',
        // 阅读量（眼睛）
        'eye'      => '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M2.6 12S6.2 5.9 12 5.9 21.4 12 21.4 12 17.8 18.1 12 18.1 2.6 12 2.6 12z"/><circle cx="12" cy="12" r="3"/></svg>',
        // 评论数（气泡）
        'comment'  => '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.4 11.6c0 3.9-3.8 7.1-8.4 7.1-.9 0-1.9-.13-2.7-.37L4.6 20.5l1.3-3.5C4.4 15.6 3.6 13.7 3.6 11.6c0-3.9 3.8-7.1 8.4-7.1s8.4 3.2 8.4 7.1z"/></svg>',
        // 点赞（大拇指）
        'like'     => '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 22V10l-4 2v10h4z"/><path d="M7 10l4-7c.8 0 1.5.4 1.5 1.5V8h5.1c1.3 0 2.1 1.1 1.8 2.3l-1.5 6c-.2.7-.8 1.2-1.5 1.2H7"/></svg>',
        // 分享
        'share'    => '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="M8.6 13.5l6.8 4M15.4 6.5l-6.8 4"/></svg>',
        // 编辑（铅笔）
        'edit'     => '<svg class="icon" viewBox="0 0 32 32" aria-hidden="true"><g transform="translate(4,4)"><path d="M17 3a2.83 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/></g></svg>',
    );
    return isset($icons[$name]) ? $icons[$name] : '';
}

/**
 * 左侧浮动工具栏按钮
 * 完全由独立页面驱动：后台创建 slug 为 photo / archives / links / about
 * 的独立页面，前端左下角悬浮栏即自动出现对应图标，无需任何配置。
 *
 * @return array 每项：array('label', 'url', 'icon', 'mobile')
 */
function combox_dock_buttons()
{
    $out = array();

    // 内置按钮：由独立页面 slug 驱动
    $builtin = array(
        'photo'    => 'photo',
        'archives' => 'archives',
        'links'    => 'links',
        'about'    => 'about',
    );

    $pages = array();
    try {
        $widget = Typecho_Widget::widget('Widget_Contents_Page_List');
        while ($widget->next()) {
            $pages[$widget->slug] = array('title' => $widget->title, 'url' => $widget->permalink);
        }
    } catch (Exception $e) {
        // 忽略
    }

    foreach ($builtin as $slug => $icon) {
        if (isset($pages[$slug])) {
            $out[] = array(
                'label' => $pages[$slug]['title'],
                'url'   => $pages[$slug]['url'],
                'icon'  => $icon,
            );
        }
    }

    return $out;
}

/**
 * 文章列表摘要（基于原始 Markdown 文本清理后截断）
 */
function combox_excerpt($widget, $length = null)
{
    if ($length === null) {
        $length = intval(combox_opt('excerptLength', 200));
        if ($length <= 0) $length = 200;
    }
    $text = $widget->text;
    if ($text === null) return '';
    $text = preg_replace('/<!--more-->/i', ' ', $text);
    $text = preg_replace('/```.*?```/s', ' ', $text);            // 代码块
    $text = preg_replace('/!\[.*?\]\(.*?\)/', ' ', $text);        // 图片
    $text = preg_replace('/\[([^\]]*)\]\([^\)]*\)/', '$1', $text); // 链接取文字
    $text = str_replace(array('##', '**', '*', '> ', '`', '---'), array(' ', '', '', '', '', ' '), $text);
    $text = trim(preg_replace('/\s+/u', ' ', strip_tags($text)));
    if ($text === '') return '';
    return htmlspecialchars(mb_substr($text, 0, $length) . (mb_strlen($text) > $length ? '…' : ''), ENT_QUOTES, 'UTF-8');
}

/**
 * 文章卡片分类链接（带 post-card__cat 样式）
 */
function combox_post_categories($widget)
{
    if (empty($widget->categories)) return '';
    $out = '';
    foreach ($widget->categories as $cat) {
        $out .= '<a class="post-card__cat" href="' . htmlspecialchars($cat['permalink'], ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($cat['name'], ENT_QUOTES, 'UTF-8') . '</a>';
    }
    return $out;
}

/**
 * 文章标签胶囊（带 tag-pill 样式）
 */
function combox_post_tags($widget)
{
    if (empty($widget->tags)) return '';
    $out = '';
    foreach ($widget->tags as $tag) {
        $out .= '<a class="tag-pill" href="' . htmlspecialchars($tag['permalink'], ENT_QUOTES, 'UTF-8') . '"> ' . htmlspecialchars($tag['name'], ENT_QUOTES, 'UTF-8') . '</a>';
    }
    return $out;
}

/* ================
 * 阅读量 / 置顶
 * ================ */

/**
 * 获取文章阅读量（存储于 contents 表 views 字段）
 *
 * 列表 / 内容页 widget 的查询为 table.contents.*，views 列随行返回，
 * 直接经魔术属性读取即可，无需额外查库；读不到时再回退查库。
 */
function combox_get_views($post)
{
    static $cache = array();
    $cid = $post->cid;
    if (isset($cache[$cid])) {
        return $cache[$cid];
    }

    $views = null;
    try {
        $views = $post->views; // row 快照（select table.contents.* 自带 views 列）
    } catch (Exception $e) {
        $views = null;
    }
    if ($views === null || $views === '') {
        try {
            $db = Typecho_Db::get();
            $row = $db->fetchRow($db->select('views')
                ->from('table.contents')
                ->where('cid = ?', $cid));
            $views = $row ? $row['views'] : 0;
        } catch (Exception $e) {
            $views = 0;
        }
    }
    $cache[$cid] = intval($views);
    return $cache[$cid];
}

/**
 * 文章阅读量 +1（仅文章详情页调用）
 *
 * 通过 cookie extend_contents_views（已读文章 cid 列表）识别访客，
 * 同一访客对同一文章只计一次，刷新页面不会重复计数。
 *
 * @param int $cid 文章 cid
 * @return int 返回本次处理后该文章的最新阅读量
 */
function combox_add_views($cid)
{
    $views = 0;
    try {
        $cid = intval($cid);
        if ($cid <= 0) {
            return 0;
        }
        $db = Typecho_Db::get();
        $row = $db->fetchRow($db->select('views')
            ->from('table.contents')
            ->where('cid = ?', $cid));
        if (!$row) {
            return 0;
        }
        $views = intval($row['views']);

        // 已读文章列表（cookie 为 cid 逗号分隔）
        $cookie = Typecho_Cookie::get('extend_contents_views');
        $viewed = array();
        if (!empty($cookie)) {
            // 只保留数字项，防止伪造
            foreach (explode(',', (string)$cookie) as $v) {
                $v = intval(trim($v));
                if ($v > 0) {
                    $viewed[] = $v;
                }
            }
        }

        if (!in_array($cid, $viewed)) {
            // 该访客首次阅读此文：阅读量 +1 并写入 cookie
            $views += 1;
            $db->query($db->update('table.contents')
                ->rows(array('views' => $views))
                ->where('cid = ?', $cid));
            $viewed[] = $cid;
            // 防止 cookie 超长（保留最近 200 篇）
            if (count($viewed) > 200) {
                $viewed = array_slice($viewed, -200);
            }
            Typecho_Cookie::set('extend_contents_views', implode(',', $viewed));
        }
    } catch (Exception $e) {
        // 计数失败不影响页面输出
    }
    return $views;
}

/**
 * 获取文章点赞数量及是否已点赞
 *
 * @param int $cid 文章 cid
 * @return array ['agree' => 点赞数, 'recording' => 是否已点赞]
 */
function combox_agree_recording()
{
    $recording = json_decode((string)Typecho_Cookie::get('typechoAgreeRecording'), true);
    if (!is_array($recording)) return array();

    $clean = array();
    foreach ($recording as $value) {
        $value = intval($value);
        if ($value > 0) $clean[$value] = $value;
    }
    return array_values($clean);
}

function combox_agree_num($cid)
{
    $cid = intval($cid);
    $recording = combox_agree_recording();
    $agree = 0;
    if (combox_agree_column()) {
        $db = Typecho_Db::get();
        $row = $db->fetchRow($db->select('table.contents.agree')
            ->from('table.contents')->where('cid = ?', $cid));
        $agree = $row ? intval($row['agree']) : 0;
    }
    return array(
        'agree'     => $agree,
        'recording' => in_array($cid, $recording, true),
    );
}

/**
 * 确保 contents 表有 agree 列（点赞数存储列，非 Typecho 原生）
 *
 * 新装 Typecho 的库没有这个列（历史上由点赞插件 ALTER 添加），
 * 直接查询会报 1054 Unknown column。这里首次访问时自动补建，
 * 让点赞功能在任何环境直接可用；探测结果静态缓存，单请求只查一次。
 *
 * @return bool 列可用返回 true；建列失败（如数据库账号无 ALTER 权限）返回 false
 */
function combox_agree_column()
{
    static $ready = null;
    if ($ready !== null) {
        return $ready;
    }

    $db = Typecho_Db::get();
    try {
        $db->fetchRow($db->select('table.contents.agree')->from('table.contents')->limit(1));
        return $ready = true;
    } catch (Exception $e) {
        // 列不存在（1054），走下面的补建流程
    }

    try {
        $db->query('ALTER TABLE `' . $db->getPrefix() . 'contents` ADD COLUMN `agree` INT UNSIGNED NOT NULL DEFAULT 0');
        return $ready = true;
    } catch (Exception $e) {
        // 并发时可能已被其它请求建好（1060 重复列），复核一次；仍失败则本请求内降级
        try {
            $db->fetchRow($db->select('table.contents.agree')->from('table.contents')->limit(1));
            return $ready = true;
        } catch (Exception $e2) {
            return $ready = false;
        }
    }
}

/**
 * 执行点赞：agree +1 并写入 cookie 防重复
 *
 * @param int $cid 文章 cid
 * @return int 返回点赞后的最新数量
 */
function combox_agree($cid)
{
    $cid = intval($cid);
    if ($cid <= 0) {
        return 0;
    }
    if (!combox_agree_column()) {
        return 0;
    }
    $db = Typecho_Db::get();
    $agree = $db->fetchRow($db->select('table.contents.agree')
        ->from('table.contents')->where('cid = ?', $cid));
    if (!$agree) return 0;

    $recording = combox_agree_recording();
    if (in_array($cid, $recording, true)) {
        return intval($agree['agree']);
    }
    $recording[] = $cid;
    if (count($recording) > 200) $recording = array_slice($recording, -200);
    Typecho_Cookie::set('typechoAgreeRecording', json_encode($recording));

    $db->query($db->update('table.contents')
        ->rows(array('agree' => intval($agree['agree']) + 1))
        ->where('cid = ?', $cid));
    $agree = $db->fetchRow($db->select('table.contents.agree')
        ->from('table.contents')->where('cid = ?', $cid));
    return $agree['agree'];
}

/**
 * 判断文章是否置顶（基于自定义字段 pinned，不依赖 Sticky 插件）
 *
 * 仅检查 $widget->is_pinned（首页第一页由 combox_pinned_handle() 注入）。
 * 分类/标签/搜索页不注入此标识，置顶文章按普通文章显示，不显示「置顶」标签。
 */
function combox_is_sticky($widget)
{
    try {
        if (isset($widget->is_pinned) && $widget->is_pinned) {
            return true;
        }
    } catch (Exception $e) {
        // 忽略
    }
    return false;
}

/* ====================
 * 分页 / 上下篇导航
 * ==================== */

/**
 * 自定义分页导航（匹配新模板 .pagination / .page-btn / .is-current / .page-ellipsis 结构）
 */
function combox_pagination($widget)
{
    $prevSvg = '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m14.5 6-6 6 6 6"/></svg>';
    $nextSvg = '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m9.5 6 6 6-6 6"/></svg>';

    ob_start();
    $widget->pageNav($prevSvg, $nextSvg, 1, '···', array(
        'wrapTag'     => 'nav',
        'wrapClass'   => 'pagination',
        'itemTag'     => '',
        'textTag'     => '',
        'currentClass' => 'is-current',
        'prevClass'   => 'page-btn',
        'nextClass'   => 'page-btn',
    ));
    $html = trim(ob_get_clean());
    if ($html === '') return '';

    // 上一页/下一页链接补 rel / aria-label
    $html = preg_replace(
        '/<a href="([^"]*)" class="page-btn"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m14\.5[^"]*"\/><\/svg><\/a>/u',
        '<a class="page-btn" href="$1" rel="prev" aria-label="' . combox_t('pager.prev') . '"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m14.5 6-6 6 6 6"/></svg></a>',
        $html
    );
    $html = preg_replace(
        '/<a href="([^"]*)" class="page-btn"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m9\.5[^"]*"\/><\/svg><\/a>/u',
        '<a class="page-btn" href="$1" rel="next" aria-label="' . combox_t('pager.next') . '"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m9.5 6 6 6-6 6"/></svg></a>',
        $html
    );

    // 普通数字链接补 class
    $html = preg_replace('/<a href="([^"]*)">(\d+)<\/a>/u', '<a class="page-btn" href="$1">$2</a>', $html);

    // 当前页转为 span
    $html = preg_replace('/<a href="[^"]*" class="is-current">(\d+)<\/a>/u',
        '<span class="page-btn is-current" aria-current="page">$1</span>', $html);

    // 省略号
    $html = str_replace('···', '<span class="page-ellipsis">···</span>', $html);

    // wrap 补 aria-label
    $html = preg_replace('/^<nav class="pagination">/u', '<nav class="pagination" aria-label="' . combox_t('pager.label') . '">', $html);

    return $html;
}

/**
 * 上一篇 / 下一篇导航（匹配新模板 .post-nav__item 结构）
 */
function combox_post_nav($archive)
{
    $db = Typecho_Db::get();
    $opt = Helper::options();

    $prev = $db->fetchRow($db->select('cid', 'title', 'slug', 'type', 'created')
        ->from('table.contents')
        ->where('table.contents.created < ?', $archive->created)
        ->where('table.contents.status = ?', 'publish')
        ->where('table.contents.type = ?', 'post')
        ->where("table.contents.password IS NULL OR table.contents.password = ''")
        ->order('table.contents.created', Typecho_Db::SORT_DESC)
        ->limit(1));
    $next = $db->fetchRow($db->select('cid', 'title', 'slug', 'type', 'created')
        ->from('table.contents')
        ->where('table.contents.created > ?', $archive->created)
        ->where('table.contents.created < ?', $opt->time)
        ->where('table.contents.status = ?', 'publish')
        ->where('table.contents.type = ?', 'post')
        ->where("table.contents.password IS NULL OR table.contents.password = ''")
        ->order('table.contents.created', Typecho_Db::SORT_ASC)
        ->limit(1));

    $url = function ($row) use ($opt) {
        $u = Typecho_Common::url(Typecho_Router::url('post', $row + array('category' => '', 'directory' => '')), $opt->index);
        if (strpos($u, '{') !== false) {
            $u = Typecho_Common::url('archives/' . $row['cid'] . '/', $opt->index);
        }
        return $u;
    };

    $prevSvg = '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5"/><path d="m11 6-6 6 6 6"/></svg>';
    $nextSvg = '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>';

    if ($prev || $next) {
        echo '<nav class="post-nav" aria-label="' . combox_t('postNav.label') . '">' . "\n";
    }
    if ($prev) {
        echo '<a class="post-nav__item" href="' . htmlspecialchars($url($prev), ENT_QUOTES, 'UTF-8') . '">' . "\n";
        echo '  <span class="post-nav__label">' . $prevSvg . combox_t('postNav.prev') . '</span>' . "\n";
        echo '  <span class="post-nav__title">' . htmlspecialchars($prev['title'], ENT_QUOTES, 'UTF-8') . '</span>' . "\n";
        echo '</a>' . "\n";
    }
    if ($next) {
        echo '<a class="post-nav__item post-nav__item--next" href="' . htmlspecialchars($url($next), ENT_QUOTES, 'UTF-8') . '">' . "\n";
        echo '  <span class="post-nav__label">' . combox_t('postNav.next') . $nextSvg . '</span>' . "\n";
        echo '  <span class="post-nav__title">' . htmlspecialchars($next['title'], ENT_QUOTES, 'UTF-8') . '</span>' . "\n";
        echo '</a>' . "\n";
    }
    if ($prev || $next) {
        echo '</nav>' . "\n";
    }
}

/* ==============
 * 评论时间格式
 * ============== */

function combox_comment_date($comments)
{
    $format = combox_opt('commentDateFormat', 'cn');
    $created = $comments->created;
    switch ($format) {
        case 'cn':
            // 三语言各自输出正确的中/英文日期格式
            if (combox_lang() === 'en') {
                return date('M j, Y H:i', $created);
            }
            return date('Y年m月d日 H:i', $created);
        case 'en':
            return date('F jS, Y \a\t h:i a', $created);
        case 'ago':
            return combox_time_ago($created);
        case 'iso':
        default:
            return date('Y-m-d H:i', $created);
    }
}

/**
 * 评论作者输出（昵称转义，填了网址时带链接并新窗口打开）
 *
 * 昵称与网址都做 HTML 转义，避免昵称含 < > " 等字符时破坏 DOM 结构；
 * 链接行为沿用后台「设置 - 评论 - 评论 author 显示网址 / 给作者链接加 nofollow」
 * 两项设置，再套站外链接规则（新窗口 + noopener），与正文保持一致。
 *
 * @param mixed $comments
 * @return string
 */
function combox_comment_author($comments)
{
    $opt = Helper::options();
    $name = htmlspecialchars((string) $comments->author, ENT_QUOTES, 'UTF-8');

    // 没填网址或后台关闭了「显示网址」时只输出昵称
    if (empty($comments->url) || empty($opt->commentsShowUrl)) {
        return $name;
    }

    $href = htmlspecialchars((string) \Typecho\Common::safeUrl($comments->url), ENT_QUOTES, 'UTF-8');
    $rel = empty($opt->commentsUrlNofollow) ? '' : ' rel="external nofollow"';

    return combox_external_links('<a href="' . $href . '"' . $rel . '>' . $name . '</a>');
}

/**
 * 评论内容输出
 *
 * 走 Typecho 原生管线（$comments->content），因此后台「设置 - 评论 -
 * 允许使用的HTML标签和属性」里的白名单照旧生效；只是该管线末尾的
 * Common::stripTags() 会把 <code class="lang-xxx"> 的 class 一起剥掉，
 * 导致前端 highlight.js 只能猜语言。这里按原文围栏把语言补回去。
 *
 * 只有「围栏块数量 == <pre><code> 数量」时才补，遇到缩进代码块、
 * 手写的 <pre> 之类对不上号的情况就原样返回，不猜。
 */
function combox_comment_content($comments)
{
    // 站外链接统一处理：新窗口打开 + rel="noopener nofollow ugc"（评论属用户生成内容）
    $html = combox_external_links((string) $comments->content, array('ugc'));
    if ($html === '' || stripos($html, '<pre') === false) return $html;

    $langs = combox_comment_fence_langs($comments->text);
    if (!$langs) return $html;

    $count = preg_match_all('#<pre\b[^>]*>\s*<code\b#i', $html);
    if ($count !== count($langs)) return $html;

    $i = 0;
    return preg_replace_callback('#(<pre\b[^>]*>\s*<code\b)([^>]*)>#i', function ($m) use ($langs, &$i) {
        $lang = isset($langs[$i]) ? $langs[$i] : '';
        $i++;
        // 已有 class（后台放开了 class 属性）或围栏没写语言就保持原样
        if ($lang === '' || stripos($m[2], 'class=') !== false) return $m[0];
        return $m[1] . $m[2] . ' class="lang-' . $lang . '">';
    }, $html);
}

/**
 * 从 Markdown 原文里按顺序取出围栏代码块声明的语言
 *
 * @param string $text 评论原始文本
 * @return array 每个围栏块一项，未写语言时为空字符串
 */
function combox_comment_fence_langs($text)
{
    if (!is_string($text) || $text === '') return array();
    if (strpos($text, '```') === false && strpos($text, '~~~') === false) return array();

    $langs = array();
    $open = false;
    foreach (preg_split('/\R/', $text) as $line) {
        if (!preg_match('/^[ \t]{0,3}(`{3,}|~{3,})(.*)$/', $line, $m)) continue;
        if ($open) {
            $open = false;                     // 闭合围栏
        } else {
            $open = true;
            $lang = strtolower(trim($m[2]));
            $lang = preg_replace('/[^a-z0-9+#._-]/', '', $lang);
            $langs[] = (string) $lang;
        }
    }

    return $langs;
}

function combox_time_ago($timestamp)
{
    $diff = time() - $timestamp;
    if ($diff < 0) $diff = 0;
    if ($diff < 60) return combox_t('time.justNow');
    if ($diff < 3600) return combox_t_plural('time.minutesAgo', floor($diff / 60));
    if ($diff < 86400) return combox_t_plural('time.hoursAgo', floor($diff / 3600));
    if ($diff < 2592000) return combox_t_plural('time.daysAgo', floor($diff / 86400));
    if ($diff < 31536000) return combox_t_plural('time.monthsAgo', floor($diff / 2592000));
    return combox_t_plural('time.yearsAgo', floor($diff / 31536000));
}

/* ============================================================
 * 友情链接
 * ============================================================ */

function combox_links()
{
    $raw = combox_opt('linksData', '');
    if (!$raw) return array();
    $data = json_decode($raw, true);
    if (!is_array($data)) return array();
    return $data;
}

/* ============================================================
 * 站内搜索（前端搜索 + JSON 索引接口）
 * ============================================================ */

function combox_search_index_url()
{
    return Helper::options()->siteUrl . '?comboxSearchIndex=1';
}

/**
 * 构建文章 + 独立页面搜索索引数据（前端搜索用）
 */
function combox_search_index()
{
    $db = Typecho_Db::get();
    $opt = Helper::options();

    // 批量查询所有内容的自定义字段（description / keywords），避免逐条查询
    $fieldsMap = array();
    try {
        $allFields = $db->fetchAll($db->select('cid', 'name', 'str_value')
            ->from('table.fields')
            ->where('name IN ?', array('description', 'keywords')));
        foreach ($allFields as $f) {
            $fieldsMap[$f['cid']][$f['name']] = $f['str_value'];
        }
    } catch (Exception $e) {
        // 忽略
    }

    // 批量查询所有内容的标签，避免逐条查询
    $tagsMap = array();
    try {
        $allTags = $db->fetchAll($db->select('table.relationships.cid', 'table.metas.name')
            ->from('table.metas')
            ->join('table.relationships', 'table.relationships.mid = table.metas.mid')
            ->where('table.metas.type = ?', 'tag'));
        foreach ($allTags as $t) {
            if (!isset($tagsMap[$t['cid']])) $tagsMap[$t['cid']] = array();
            $tagsMap[$t['cid']][] = $t['name'];
        }
    } catch (Exception $e) {
        // 忽略
    }

    $rows = $db->fetchAll($db->select('cid', 'title', 'slug', 'text', 'type', 'created')
        ->from('table.contents')
        ->where('type = ? OR type = ?', 'post', 'page')
        ->where('status = ?', 'publish')
        ->where("password IS NULL OR password = ''")
        ->where('created <= ?', $opt->time)
        ->order('created', Typecho_Db::SORT_DESC));

    $out = array();
    foreach ($rows as $p) {
        $cid = $p['cid'];
        $customDesc = isset($fieldsMap[$cid]['description']) ? $fieldsMap[$cid]['description'] : '';
        $customKw = isset($fieldsMap[$cid]['keywords']) ? $fieldsMap[$cid]['keywords'] : '';

        if ($p['type'] === 'page') {
            $url = Typecho_Common::url(Typecho_Router::url('page', $p), $opt->index);
            $category = combox_t('search.pageLabel');
            $tags = isset($tagsMap[$cid]) ? $tagsMap[$cid] : array();
        } else {
            $url = Typecho_Common::url(Typecho_Router::url('post', $p + array('category' => '', 'directory' => '')), $opt->index);
            if (strpos($url, '{') !== false) {
                $url = Typecho_Common::url('archives/' . $cid . '/', $opt->index);
            }
            $category = '';
            try {
                $first = $db->fetchRow($db->select('table.metas.name')
                    ->from('table.metas')
                    ->join('table.relationships', 'table.relationships.mid = table.metas.mid')
                    ->where('table.relationships.cid = ?', $cid)
                    ->where('table.metas.type = ?', 'category')
                    ->order('table.metas.order', Typecho_Db::SORT_ASC)
                    ->limit(1));
                if ($first) $category = $first['name'];
            } catch (Exception $e) {
                // 忽略
            }
            $tags = isset($tagsMap[$cid]) ? $tagsMap[$cid] : array();
        }
        $summary = mb_substr(trim(strip_tags(preg_replace('/<!--more-->/i', ' ', $p['text']))), 0, 100);
        $out[] = array(
            'title'       => $p['title'],
            'url'         => $url,
            'date'        => date('Y-m-d', $p['created']),
            'category'    => $category,
            'tags'        => implode(' ', $tags),
            'description' => $customDesc,
            'keywords'    => $customKw,
            'excerpt'     => $summary,
        );
    }
    return $out;
}

/* ============================================================
 * 正文内容后处理（图片懒加载 + 站外链接 nofollow）
 * ============================================================ */

/**
 * 过滤内容中的 HTML：图片懒加载 + 站外链接自动 nofollow + 注脚修复
 */
function combox_filter_html($content, $rawText = '')
{
    if (empty($content)) return $content;

    // --- 注脚修复：HyperDown 无法正确解析带缩进的注脚定义 [^1]: 内容 ---
    // 从原始 Markdown 中提取注脚定义，注入到不完整的 <li> 中
    if ($rawText !== '' && strpos($content, 'class="footnotes"') !== false) {
        $footnoteDefs = array();
        preg_match_all('/^\s*\[\^([^\]]+)\]:\s*(.+)$/m', $rawText, $fnMatches, PREG_SET_ORDER);
        foreach ($fnMatches as $fm) {
            $footnoteDefs[trim($fm[1])] = trim($fm[2]);
        }
        if (!empty($footnoteDefs)) {
            // 用 [^<]* 代替 .*? 避免 PCRE 回溯限制导致匹配失败
            $content = preg_replace_callback(
                '/<li id="fn-([^"]+)">(\d*)\s*(<a [^>]*>[^<]*<\/a>)\s*<\/li>/si',
                function($m) use ($footnoteDefs) {
                    $fnId = $m[1];
                    $backref = $m[3];
                    if (isset($footnoteDefs[$fnId])) {
                        $fnContent = \Utils\Markdown::convert($footnoteDefs[$fnId]);
                        $fnContent = preg_replace('/^<p>(.*?)<\/p>$/s', '$1', $fnContent);
                        return '<li id="fn-' . $fnId . '"> ' . $fnContent . ' ' . $backref . '</li>';
                    }
                    return $m[0];
                },
                $content
            );
        }
    }

    // --- 图片：补 alt（懒加载属性不在这里处理，见 combox_apply_image_lazy()）---
    $content = preg_replace('/<img((?!\salt=)[^>]*?)>/i', '<img$1 alt="">', $content);

    // --- 站外链接：新窗口打开 + nofollow ---
    $content = combox_external_links($content);

    return $content;
}

/**
 * 图片懒加载模式
 *
 * - off    关闭（默认），正文图片按普通图片立即加载
 * - native 原生懒加载，给 <img> 加 loading="lazy" decoding="async"
 * - compat 兼容性懒加载，src → data-src，由 main.js 在临近可视区时换回
 *
 * @return string off / native / compat
 */
function combox_image_lazy_mode()
{
    $mode = combox_opt('imageLazy', 'off');
    return in_array($mode, array('native', 'compat'), true) ? $mode : 'off';
}

/**
 * 给 <img> 标签补一个属性（已存在同名属性时原样返回）
 *
 * @param string $tag    完整的 <img ...> 标签
 * @param string $attr   要插入的属性片段，如 loading="lazy"
 * @param string $exists 判断该属性是否已存在的正则
 * @return string
 */
function combox_img_add_attr($tag, $attr, $exists)
{
    if (preg_match($exists, $tag)) return $tag;
    // 插在标签结尾之前，兼容自闭合 <img ... />
    return preg_replace_callback('/\s*\/?>$/', function ($m) use ($attr) {
        return ' ' . $attr . (strpos($m[0], '/') !== false ? ' />' : '>');
    }, $tag, 1);
}

/**
 * 读取 <img> 标签的某个属性值（不带引号），不存在返回 ''
 */
function combox_img_attr_get($tag, $name)
{
    if (preg_match('/\s' . preg_quote($name, '/') . '\s*=\s*(["\'])(.*?)\1/is', $tag, $m)) {
        return $m[2];
    }
    return '';
}

/**
 * 把 <img> 标签的属性改名（保持顺序与引号），不存在时原样返回
 */
function combox_img_attr_rename($tag, $from, $to)
{
    $pattern = '/\s' . preg_quote($from, '/') . '\s*=\s*(["\'])(.*?)\1/is';
    return preg_replace_callback($pattern, function ($m) use ($to) {
        return ' ' . $to . '=' . $m[1] . $m[2] . $m[1];
    }, $tag, 1);
}

/**
 * 按后台设置给正文图片应用懒加载
 *
 * 放在内容流水线的**最后一步**执行：此时短代码、相册、灯箱标记都已生成，
 * 不会影响上游任何需要读取原图地址的逻辑（相册构建、封面提取、海报）。
 *
 * 单张图片的退出方式：加 class="no-lazy" 或 data-no-lazy 属性。
 *
 * @param string $html 已渲染的文章 / 页面正文 HTML
 * @return string
 */
function combox_apply_image_lazy($html)
{
    if (!is_string($html) || $html === '' || stripos($html, '<img') === false) return $html;

    $mode = combox_image_lazy_mode();
    if ($mode === 'off') return $html;

    return preg_replace_callback('/<img\b[^>]*?\/?>/i', function ($m) use ($mode) {
        $tag = $m[0];

        // 作者显式排除：class 含 no-lazy，或带 data-no-lazy
        if (preg_match('/\sdata-no-lazy\b/i', $tag)) return $tag;
        if (preg_match('/\bno-lazy\b/i', combox_img_attr_get($tag, 'class'))) return $tag;

        if ($mode === 'native') {
            $tag = combox_img_add_attr($tag, 'loading="lazy"', '/\sloading\s*=/i');
            $tag = combox_img_add_attr($tag, 'decoding="async"', '/\sdecoding\s*=/i');
            return $tag;
        }

        // ---- 兼容性：src → data-src ----
        if (combox_img_attr_get($tag, 'data-src') !== '') return $tag;
        $src = combox_img_attr_get($tag, 'src');
        if ($src === '') return $tag;
        // 内联 data URI 已经是本地数据，没有网络请求可省
        if (stripos($src, 'data:') === 0) return $tag;

        $tag = combox_img_attr_rename($tag, 'src', 'data-src');
        // srcset 同样要挂起，否则浏览器仍会按 srcset 提前下载
        if (combox_img_attr_get($tag, 'srcset') !== '') {
            $tag = combox_img_attr_rename($tag, 'srcset', 'data-srcset');
        }

        $class = combox_img_attr_get($tag, 'class');
        if ($class === '') {
            $tag = combox_img_add_attr($tag, 'class="cb-lazy"', '/\sclass\s*=/i');
        } elseif (!preg_match('/\bcb-lazy\b/', $class)) {
            $tag = preg_replace_callback('/\sclass\s*=\s*(["\'])(.*?)\1/is', function ($c) {
                return ' class=' . $c[1] . trim($c[2] . ' cb-lazy') . $c[1];
            }, $tag, 1);
        }

        $tag = combox_img_add_attr($tag, 'decoding="async"', '/\sdecoding\s*=/i');
        // 地址已挂起，原生 loading 不再有意义，去掉避免误导
        $tag = preg_replace_callback('/\sloading\s*=\s*(["\']).*?\1/is', function () {
            return '';
        }, $tag);
        return $tag;
    }, $html);
}

/**
 * 站外链接统一处理：拦截危险 scheme、新窗口打开、rel 兜底
 *
 * 正文（combox_filter_html）与评论（作者链接、评论内容）共用同一套规则，
 * 保证全站外链行为一致，且不依赖 JS。
 *
 * @param string $html     HTML 片段
 * @param array  $extraRel 需要额外补进 rel 的关键字（如评论内容的 ugc）
 * @return string
 */
function combox_external_links($html, $extraRel = array())
{
    if (!is_string($html) || $html === '' || stripos($html, '<a') === false) {
        return $html;
    }

    $siteHost = (string) parse_url(Helper::options()->siteUrl, PHP_URL_HOST);

    return preg_replace_callback('/<a\s([^>]*)href=["\']([^"\']*)["\']([^>]*)>/i', function ($m) use ($siteHost, $extraRel) {
        $pre = $m[1];
        $url = $m[2];
        $post = $m[3];
        $hrefLower = strtolower(trim(html_entity_decode($url, ENT_QUOTES, 'UTF-8')));
        $scheme = strtolower((string)parse_url($hrefLower, PHP_URL_SCHEME));
        if ($scheme !== '' && !in_array($scheme, array('http', 'https', 'mailto', 'tel'), true)) {
            return '<a ' . $pre . 'href="#"' . $post . '>';
        }
        // 仅为绝对 HTTP(S) URL 添加站外链接属性；相对路径、锚点、邮件和电话跳过。
        if (!preg_match('#^(https?:)?//#i', $hrefLower)) {
            return $m[0];
        }
        $linkHost = parse_url($hrefLower, PHP_URL_HOST);
        // 同域名跳过（站内链接）
        if ($linkHost && $siteHost && strcasecmp($linkHost, $siteHost) === 0) {
            return $m[0];
        }

        // 新窗口打开：作者已显式声明 target 时保留原值，不覆盖
        if (!preg_match('/\btarget\s*=/i', $pre . ' ' . $post)) {
            $post .= ' target="_blank"';
        }

        // rel 兜底：补 noopener（target=_blank 的安全要求）、nofollow 与额外关键字
        $fillRel = function ($attr) use ($extraRel) {
            if (!preg_match('/\brel\s*=\s*["\']([^"\']*)["\']/i', $attr, $rm)) {
                return null;
            }
            $relVal = trim($rm[1]);
            $need = array();
            foreach (array_merge(array('noopener', 'nofollow'), $extraRel) as $token) {
                if ($token !== '' && !preg_match('/\b' . preg_quote($token, '/') . '\b/i', $relVal)) {
                    $need[] = $token;
                }
            }
            if (empty($need)) {
                return $attr;
            }
            return str_replace($rm[0], 'rel="' . $relVal . ' ' . implode(' ', $need) . '"', $attr);
        };
        $postRel = $fillRel($post);
        $preRel = $fillRel($pre);
        if ($postRel !== null) {
            $post = $postRel;
        } elseif ($preRel !== null) {
            $pre = $preRel;
        } else {
            $post .= ' rel="' . implode(' ', array_merge(array('noopener', 'nofollow'), $extraRel)) . '"';
        }

        return '<a ' . $pre . 'href="' . $url . '"' . $post . '>';
    }, $html);
}

/* ============================================================
 * 短代码：下载按钮 [download]
 * ============================================================ */

/**
 * 处理下载按钮短代码：[download url="..." size="..."]文本[/download]
 *
 * @param string $text 原始 Markdown/HTML 内容
 * @return string 处理后的内容
 */
function combox_process_download_shortcode($text)
{
    if (empty($text)) return $text;

    // 匹配 [download url="..." size="..."]文本[/download]
    $pattern = '/\[download\s+url=["\']([^"\']+)["\'](?:\s+size=["\']([^"\']+)["\'])?\](.*?)\[\/download\]/is';

    return preg_replace_callback($pattern, function ($matches) {
        $url = isset($matches[1]) ? trim($matches[1]) : '';
        $size = isset($matches[2]) ? trim($matches[2]) : '';
        $label = isset($matches[3]) ? trim($matches[3]) : combox_t('shortcode.download');

        if (empty($url)) return $matches[0]; // URL 为空，返回原文本

        // SVG 下载图标
        $iconSvg = '<svg class="cb-download-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 16l-5-5h3V4h4v7h3l-5 5z"/><path d="M20 18H4v2h16v-2z"/></svg>';

        $url = combox_safe_url($url, true);
        if ($url === '') return htmlspecialchars($label, ENT_QUOTES, 'UTF-8');

        // 构建按钮 HTML
        $html = '<a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '" class="cb-download-btn" target="_blank" rel="noopener noreferrer">';
        $html .= $iconSvg;
        $html .= '<span class="cb-download-label">' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</span>';
        if (!empty($size)) {
            $html .= '<span class="cb-download-size">(' . htmlspecialchars($size, ENT_QUOTES, 'UTF-8') . ')</span>';
        }
        $html .= '</a>';

        return $html;
    }, $text);
}

/* ============================================================
 * 代码区域保护：写在 code / pre 里的短代码一律不解析
 * ============================================================ */

/**
 * 生成一个唯一的代码占位符
 * 使用控制字符 \x01 包裹，正常文本里不会出现，也不会被短代码规则命中
 */
function combox_code_placeholder()
{
    static $seq = 0;
    return "\x01" . 'cb-code-' . (++$seq) . "\x01";
}

/**
 * 占位符保护标记（供其它处理函数跳过含占位符的片段）
 */
function combox_code_marker()
{
    return "\x01";
}

/**
 * 与 Markdown 解析器保持一致的内容整理
 * HyperDown 在 makeHtml 开头会做 str_replace(["\t", "\r"], ['    ', ''])
 * 被我们摘出来的代码内容没有经过这一步，这里补上，保证输出不变
 */
function combox_code_normalize($text)
{
    return str_replace(array("\t", "\r"), array('    ', ''), $text);
}

/**
 * Markdown 转换前：把代码区域的"内容"换成占位符
 *
 * 先按围栏块把全文切成"普通文本 / 围栏块"两段交替的序列：
 *   - 围栏块：只替换内部内容，保留 ``` / ~~~ 围栏标记与语言标识，
 *     这样转换后依旧是 <pre><code>；
 *   - 普通文本：处理行内 `code` 与 ``code``。
 * 分开处理是必须的，否则行内规则会去啃围栏标记本身。
 *
 * @param string $text  原始 Markdown
 * @param array  $store 占位符 => 原始内容（已做 HTML 转义）
 * @return string
 */
function combox_mask_code_raw($text, array &$store)
{
    if ($text === '' || $text === null) return $text;

    // 捕获整个围栏块（必须用捕获组，否则 preg_split 会把围栏块直接丢掉）
    $fenceRe = '/(^[ \t]*(?:`{3,}|~{3,})[^\n]*\R[\s\S]*?(?:\R)?^[ \t]*(?:`{3,}|~{3,})[^\n]*)/m';
    $parts = preg_split($fenceRe, $text, -1, PREG_SPLIT_DELIM_CAPTURE);
    if ($parts === false || count($parts) === 1) {
        return combox_mask_inline_code($text, $store);
    }

    $fenceInnerRe = '/^([ \t]*(?:`{3,}|~{3,})[^\n]*\R)([\s\S]*?)((?:\R)?^[ \t]*(?:`{3,}|~{3,})[^\n]*|\z)/m';

    foreach ($parts as $i => $part) {
        if ($part === '') continue;
        if ($i % 2 === 1) {
            // 围栏块：保留首尾围栏标记，只把中间内容换成占位符
            $parts[$i] = preg_replace_callback($fenceInnerRe, function ($m) use (&$store) {
                if ($m[2] === '') return $m[0];
                $key = combox_code_placeholder();
                $store[$key] = htmlspecialchars(combox_code_normalize($m[2]));
                return $m[1] . $key . $m[3];
            }, $part);
        } else {
            $parts[$i] = combox_mask_inline_code($part, $store);
        }
    }

    return implode('', $parts);
}

/**
 * 屏蔽行内代码 ``内容`` / `内容`（只替换内容，反引号原样保留）
 */
function combox_mask_inline_code($text, array &$store)
{
    if ($text === '' || $text === null) return $text;

    // 与 Markdown 解析器保持一致：行内代码不跨行（不加 /s）
    return preg_replace_callback(
        '/(?<!`)(`+)(?!`)(.+?)\1(?!`)/',
        function ($m) use (&$store) {
            $key = combox_code_placeholder();
            $store[$key] = htmlspecialchars(combox_code_normalize($m[2]));
            return $m[1] . $key . $m[1];
        },
        $text
    );
}

/**
 * Markdown 转换后：把 <pre>...</pre>、<code>...</code> 的内容换成占位符
 * 覆盖正文里直接手写的 HTML 代码块
 * 保留外层 <pre> / <code> 标签（含语言 class），只替换内部内容
 *
 * @param string $text  HTML
 * @param array  $store 占位符 => 原始 HTML 片段
 * @return string
 */
function combox_mask_code_html($text, array &$store)
{
    if ($text === '' || $text === null) return $text;

    return preg_replace_callback(
        '#(<pre\b[^>]*>)(.*?)(</pre>)|(<code\b[^>]*>)(.*?)(</code>)#is',
        function ($m) use (&$store) {
            $isPre = isset($m[1]) && $m[1] !== '';
            $inner = $isPre ? $m[2] : (isset($m[5]) ? $m[5] : '');
            if ($inner === '') return $m[0];
            $key = combox_code_placeholder();
            $store[$key] = $inner;
            return $isPre ? $m[1] . $key . $m[3] : $m[4] . $key . $m[6];
        },
        $text
    );
}

/**
 * 还原占位符
 */
function combox_restore_code($text, array $store)
{
    if ($text === '' || $text === null || empty($store)) return $text;
    return strtr($text, $store);
}

/**
 * 加密文章/页面：读取或写入一次性的密码错误提示
 *
 * @param string|null $value 传入字符串表示写入，传 null 表示读取
 * @return string
 */
function combox_protect_error($value = null)
{
    static $error = '';
    if ($value !== null) {
        $error = (string)$value;
    }
    return $error;
}

/**
 * 加密文章/页面：判断当前内容是否处于「未解锁」状态
 *
 * 直接复用 Typecho 的 hidden 判定（有密码 + 未通过 Cookie + 非作者/编辑）。
 * 注意：Typecho 只实现了 __isSet 而没有 __isset，不能用 isset() 判断 widget 属性。
 *
 * @param mixed $widget
 * @return bool
 */
function combox_is_protected($widget)
{
    if (!is_object($widget)) {
        return false;
    }
    return !empty($widget->hidden);
}

/**
 * 加密文章/页面：处理解锁密码提交
 *
 * 字段名刻意避开 Typecho 内置的 protectPassword —— 内置流程在密码错误时会直接
 * 抛出 403 异常（整页报错），这里改为自行校验：
 *   正确 → 写入 protectPassword_<cid> Cookie 并 303 跳回原文
 *   错误 → 记录提示，正文位置继续渲染带错误提示的解锁表单
 *
 * 由 themeInit() 调用，此时尚未有任何输出，可以安全发送跳转头。
 *
 * @param mixed $archive
 */
function combox_protect_guard($archive)
{
    if (!is_object($archive)) {
        return;
    }
    $cid = intval($archive->cid);
    if ($cid <= 0) {
        return;
    }
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return;
    }
    if (!isset($_POST['cb_protect_cid']) || intval($_POST['cb_protect_cid']) !== $cid) {
        return;
    }
    if (!combox_is_protected($archive)) {
        return;
    }

    // 跨站提交直接忽略，只接受来自本站页面的表单
    $referer = isset($_SERVER['HTTP_REFERER']) ? trim((string)$_SERVER['HTTP_REFERER']) : '';
    if ($referer !== '') {
        $refHost = parse_url($referer, PHP_URL_HOST);
        $siteHost = parse_url(Helper::options()->siteUrl, PHP_URL_HOST);
        if ($refHost && $siteHost && strtolower($refHost) !== strtolower($siteHost)) {
            return;
        }
    }

    $input = isset($_POST['cb_protect_password']) ? (string)$_POST['cb_protect_password'] : '';
    $real = (string)$archive->password;
    if ($input !== '' && $real !== '' && hash_equals($real, $input)) {
        // 与 Typecho 内置一致：Cookie 里存明文密码，___hidden() 会用它比对
        \Typecho\Cookie::set('protectPassword_' . $cid, $input);

        // Typecho 在 Common::init() 里注册了 ob_start 回调，冲刷缓冲时会用 Response 单例
        // 重发一次状态码（单篇文章的 hidden 分支已把状态置为 403），会把 303 覆盖掉。
        // 所以这里先把状态改成 303，再清掉所有输出缓冲，保证浏览器能正常跟随跳转。
        \Typecho\Response::getInstance()->setStatus(303);
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }
        header('Location: ' . $archive->permalink, true, 303);
        exit;
    }

    combox_protect_error(combox_t('protect.wrongPassword'));
}

/**
 * 加密文章/页面：渲染解锁表单（Typecho 默认表单会被 Markdown 解析破坏，这里自绘）
 *
 * @param mixed $widget
 * @return string
 */
function combox_protect_form($widget)
{
    $cid = intval($widget->cid);
    $action = htmlspecialchars((string)$widget->permalink, ENT_QUOTES, 'UTF-8');
    $error = combox_protect_error();
    $lock = '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true">'
        . '<rect x="4.5" y="10.5" width="15" height="10" rx="3"/>'
        . '<path d="M8.2 10.5V7.8a3.8 3.8 0 0 1 7.6 0v2.7"/></svg>';

    $html = '<form class="post-protect" method="post" action="' . $action . '">'
        . '<input type="hidden" name="cb_protect_cid" value="' . $cid . '">'
        . '<span class="post-protect__icon">' . $lock . '</span>'
        . '<h2 class="post-protect__title">' . combox_t('protect.title') . '</h2>'
        . '<p class="post-protect__desc">' . combox_t('protect.desc') . '</p>'
        . '<div class="post-protect__row">'
        . '<input class="post-protect__input" type="password" name="cb_protect_password"'
        . ' placeholder="' . combox_t('protect.placeholder') . '" autocomplete="current-password"'
        . ' aria-label="' . combox_t('protect.aria') . '" autofocus required>'
        . '<button class="post-protect__submit" type="submit">' . combox_t('protect.unlock') . '</button>'
        . '</div>';

    if ($error !== '') {
        $html .= '<p class="post-protect__error" role="alert">'
            . htmlspecialchars($error, ENT_QUOTES, 'UTF-8') . '</p>';
    }

    return $html . '</form>';
}

/**
 * 输出经过过滤的文章内容（替代 $this->content()）
 */
function combox_the_content($widget)
{
    // 加密未解锁：Typecho 返回的是一段 <form> HTML，交给自绘表单，不能走 Markdown 流水线
    if (combox_is_protected($widget)) {
        echo combox_protect_form($widget);
        return;
    }

    $rawStore = array();
    $htmlStore = array();

    // 先把代码区域换成占位符：写在 `code` 或 ``` 代码块里的短代码保持原文
    $rawText = combox_mask_code_raw($widget->text, $rawStore);
    // 再在原始文本上处理提示框短代码，然后转换为 HTML（避免 Markdown 转换后产生多余 <br>）
    $rawText = combox_process_alerts($rawText);
    // 在 Markdown 转换前清理 [collapse] 块首尾空行（避免转换后产生多余的 <p><br /></p>）
    $rawText = combox_preprocess_collapse($rawText);
    $content = \Utils\Markdown::convert($rawText);
    // 转换后再保护一遍 <pre> / <code>（针对正文里直接手写的 HTML 代码块）
    $content = combox_mask_code_html($content, $htmlStore);
    $content = combox_filter_html($content, $rawText);
    // 处理下载按钮短代码
    $content = combox_process_download_shortcode($content);
    // 处理高亮标记 ==text==
    $content = combox_process_highlight($content);
    // 处理键盘按键 [[key]] / [kbd]
    $content = combox_process_kbd($content);
    // 处理缩写定义 *[ABBR]: 全称
    $content = combox_process_abbr($content);
    // 处理按钮短代码 [button]
    $content = combox_process_buttons($content);
    // 处理相册短代码 [gallery]
    $content = combox_process_gallery($content, $widget->cid);
    // 处理折叠面板 [collapse]
    $content = combox_process_collapse($content);
    // 处理图片展示 [figure]
    $content = combox_process_figure($content);
    // 还原代码区域（HTML 层在前，原始 Markdown 层在后）
    $content = combox_restore_code($content, $htmlStore);
    $content = combox_restore_code($content, $rawStore);
    // 图片懒加载：必须放在最后，避免上游（相册构建 / 封面提取）读到被挂起的地址
    $content = combox_apply_image_lazy($content);
    echo $content;
}

/**
 * 处理高亮标记 ==text== → <mark class="cb-hl">text</mark>
 */
function combox_process_highlight($text)
{
    if (empty($text)) return $text;
    return preg_replace_callback('/==(.+?)==/s', function ($m) {
        return '<mark class="cb-hl">' . htmlspecialchars(trim($m[1]), ENT_QUOTES, 'UTF-8') . '</mark>';
    }, $text);
}

/**
 * 处理提示框短代码：[note]、[tip]、[warning]、[important]、[caution]、[danger]
 * 支持自定义标题：[note | 标题]内容[/note]
 */
function combox_process_alerts($text)
{
    if (empty($text)) return $text;

    $types = array('note', 'tip', 'warning', 'important', 'caution', 'danger');

    foreach ($types as $type) {
        // 匹配 [type | 标题]内容[/type] 或 [type]内容[/type]
        $pattern = '/\[' . $type . '(?:\s*\|\s*([^\]]+))?\](.*?)\[\/' . $type . '\]/is';
        $text = preg_replace_callback($pattern, function ($matches) use ($type) {
            $title = isset($matches[1]) ? trim($matches[1]) : '';
            $content = trim($matches[2]);

            $html = '<div class="cb-alert cb-alert--' . $type . '">';
            if ($title !== '') {
                $html .= '<span class="cb-alert__title">' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</span>';
            }
            $html .= '<span class="cb-alert__content">' . htmlspecialchars($content, ENT_QUOTES, 'UTF-8') . '</span>';
            $html .= '</div>';
            return $html;
        }, $text);
    }

    return $text;
}

/**
 * 处理键盘按键 [[key]] 或 [kbd]key[/kbd] → <kbd>key</kbd>
 */
function combox_process_kbd($text)
{
    if (empty($text)) return $text;

    // 方式一：[[key]] 语法（允许内部前后有空格，如 [[ Ctrl ]]）
    $text = preg_replace_callback('/\[\[\s*([A-Za-z0-9+\-](?:[A-Za-z0-9+\-\s]{0,28}[A-Za-z0-9+\-])?)\s*\]\]/', function ($m) {
        return '<kbd class="cb-kbd">' . htmlspecialchars(trim($m[1]), ENT_QUOTES, 'UTF-8') . '</kbd>';
    }, $text);

    // 方式二：[kbd]key[/kbd] 语法（允许前后有空格）
    $text = preg_replace_callback('/\[kbd\]\s*(.*?)\s*\[\/kbd\]/is', function ($m) {
        return '<kbd class="cb-kbd">' . htmlspecialchars(trim($m[1]), ENT_QUOTES, 'UTF-8') . '</kbd>';
    }, $text);

    return $text;
}

/**
 * 处理缩写定义 *[ABBR]: 全称 → <abbr title="全称">ABBR</abbr>
 */
function combox_process_abbr($text)
{
    if (empty($text) || strpos($text, '*[') === false) return $text;

    $abbrs = array();
    // 1. 提取所有缩写定义
    preg_match_all('/\*\[([^\]]+)\]:\s*(.+?)(?=<br\s*\/?>|<\/?p>|$)/si', $text, $matches, PREG_SET_ORDER);
    foreach ($matches as $m) {
        $abbr = trim($m[1]);
        $title = trim(strip_tags($m[2]));
        if ($abbr !== '' && $title !== '') {
            $abbrs[$abbr] = $title;
        }
    }

    if (!empty($abbrs)) {
        // 2. 移除定义行
        $text = preg_replace('/\*\[[^\]]+\]:\s*.+?(?:<br\s*\/?>|(?=<\/p>))/i', '', $text);
        // 清理残留空段落
        $text = preg_replace('/<p>\s*(?:<br\s*\/?>)?\s*<\/p>/', '', $text);

        // 3. 按长度降序替换，避免短缩写误匹配长缩写的一部分
        uksort($abbrs, function($a, $b) { return strlen($b) - strlen($a); });

        $text = preg_replace_callback('/(<[^>]+>)|([^<]*)/s', function($m) use ($abbrs) {
            // HTML 标签原样保留
            if (isset($m[1]) && $m[1] !== '') return $m[0];
            // 代码占位符原样保留
            if (strpos($m[2], combox_code_marker()) !== false) return $m[2];
            $result = $m[2];
            foreach ($abbrs as $abbr => $title) {
                $escaped = preg_quote($abbr, '/');
                $result = preg_replace(
                    '/(?<![A-Za-z0-9])(' . $escaped . ')(?![A-Za-z0-9])/u',
                    '<abbr class="cb-abbr" title="' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '">$1</abbr>',
                    $result
                );
            }
            return $result;
        }, $text);
    }

    return $text;
}

/**
 * 处理按钮短代码 [button url="..." type="..."]text[/button]
 * type: light|blue|green|grey|red|yellow|dark，默认 light
 */
function combox_process_buttons($text)
{
    if (empty($text)) return $text;

    return preg_replace_callback(
        '/\[button\s+url=["\']([^"\']+)["\'](?:\s+type=["\']?(\w+)["\']?)?\s*\](.*?)\[\/button\]/is',
        function ($matches) {
            $url = combox_safe_url($matches[1], true);
            $type = isset($matches[2]) && $matches[2] !== '' ? $matches[2] : 'light';
            $label = trim($matches[3]);
            $allowed = array('light', 'blue', 'green', 'grey', 'red', 'yellow', 'dark');
            if (!in_array($type, $allowed, true)) {
                $type = 'light';
            }
            if ($url === '') return htmlspecialchars($label, ENT_QUOTES, 'UTF-8');
            return '<a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '" class="cb-btn cb-btn--' . $type . '" target="_blank" rel="noopener noreferrer">' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</a>';
        },
        $text
    );
}

/**
 * 处理相册短代码 [gallery]
 * 模式一：[gallery ids="128,129" columns="3"]  指定附件 ID
 * 模式二：[gallery ids="all" columns="3"]      自动拉取当前文章所有附件
 * 模式三：[gallery columns="3"] ... [/gallery]  标签内图片
 */
function combox_process_gallery($text, $postCid = 0)
{
    if (empty($text)) return $text;

    // 模式一 + 模式二：ids="数字" 或 ids="all"
    $text = preg_replace_callback(
        '/\[gallery\s+ids=["\']([^"\']+)["\'](?:\s+columns=["\'](\d+)["\'])?(?:\s+size=["\'](\w+)["\'])?\s*\/?\]/is',
        function ($matches) use ($postCid) {
            $idsRaw = trim($matches[1]);
            $columns = isset($matches[2]) ? intval($matches[2]) : 3;

            // ids="all" → 拉取当前文章所有附件
            if (strtolower($idsRaw) === 'all') {
                return ($postCid > 0) ? combox_build_gallery_from_post($postCid, $columns) : '';
            }

            // 否则按指定 ID 处理
            $ids = array_filter(array_map('intval', preg_split('/[\s,]+/', $idsRaw)));
            return combox_build_gallery_from_ids($ids, $columns);
        },
        $text
    );

    // 模式三：标签内图片 [gallery]...[/gallery]
    $text = preg_replace_callback(
        '/\[gallery(?:\s+columns=["\'](\d+)["\'])?\](.*?)\[\/gallery\]/is',
        function ($matches) {
            $columns = isset($matches[1]) ? intval($matches[1]) : 3;
            return combox_build_gallery_from_content($matches[2], $columns);
        },
        $text
    );

    return $text;
}

/**
 * 通过附件 ID 构建相册 HTML
 */
function combox_build_gallery_from_ids($ids, $columns)
{
    if (empty($ids)) return '';

    $db = \Typecho\Db::get();
    $options = \Typecho\Widget::widget('Widget_Options');
    $images = array();

    foreach ($ids as $cid) {
        $row = $db->fetchRow(
            $db->select()->from('table.contents')
                ->where('cid = ?', $cid)
                ->where('type = ?', 'attachment')
        );
        if ($row) {
            $meta = json_decode($row['text'], true);
            if (isset($meta['path'])) {
                $images[] = array(
                    'url' => $options->siteUrl . $meta['path'],
                    'alt' => $row['title'],
                );
            }
        }
    }

    if (empty($images)) return '';
    return combox_render_gallery($images, $columns);
}

/**
 * 从标签内容中提取图片构建相册 HTML
 * 取出的 alt 一律还原为「原始文本」，转义统一交给 combox_render_gallery()
 */
function combox_build_gallery_from_content($content, $columns)
{
    $images = array();
    // 匹配已转换的 <img> 标签
    if (preg_match_all('/<img\s[^>]*>/i', $content, $tagMatches)) {
        foreach ($tagMatches[0] as $tag) {
            $url = '';
            $alt = '';
            if (preg_match('/src=["\']([^"\']+)["\']/', $tag, $m)) {
                $url = $m[1];
            }
            if (preg_match('/alt=["\']([^"\']*)["\']/', $tag, $m)) {
                // HTML 属性里是实体，还原成原始文本，转义统一在渲染时做
                $alt = html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
            }
            if ($url !== '') {
                $images[] = array('url' => $url, 'alt' => $alt);
            }
        }
    }
    // 也匹配未转换的 Markdown 图片（备用）
    if (empty($images) && preg_match_all('/!\[([^\]]*)\]\(([^)]+)\)/', $content, $matches, PREG_SET_ORDER)) {
        foreach ($matches as $m) {
            $images[] = array('url' => $m[2], 'alt' => $m[1]);
        }
    }

    if (empty($images)) return '';
    return combox_render_gallery($images, $columns);
}

/**
 * 通过当前文章关联的附件构建相册 HTML
 */
function combox_build_gallery_from_post($postCid, $columns)
{
    $db = \Typecho\Db::get();
    $options = \Typecho\Widget::widget('Widget_Options');
    $images = array();

    $rows = $db->fetchAll(
        $db->select()->from('table.contents')
            ->where('parent = ?', $postCid)
            ->where('type = ?', 'attachment')
            ->order('cid', \Typecho\Db::SORT_ASC)
    );

    foreach ($rows as $row) {
        $meta = json_decode($row['text'], true);
        if (isset($meta['path'])) {
            $images[] = array(
                'url' => $options->siteUrl . $meta['path'],
                'alt' => $row['title'],
            );
        }
    }

    if (empty($images)) return '';
    return combox_render_gallery($images, $columns);
}

/**
 * 渲染相册网格 HTML
 */
function combox_render_gallery($images, $columns)
{
    $columns = max(1, min($columns, 6));
    $html = '<div class="cb-gallery" data-lb-group style="--gallery-cols:' . $columns . '">';
    foreach ($images as $img) {
        $html .= '<figure class="cb-gallery__item">';
        // url / alt 统一在这里转义（上游各构建函数一律传原始文本）
        $html .= '<img src="' . htmlspecialchars($img['url'], ENT_QUOTES, 'UTF-8') . '"'
            . ' alt="' . htmlspecialchars($img['alt'], ENT_QUOTES, 'UTF-8') . '">';
        $html .= '</figure>';
    }
    $html .= '</div>';
    return $html;
}

/**
 * 折叠面板预处理：在 Markdown 转换前提取 [collapse] 块，单独转换内部内容
 * 避免 HyperDown 将 [collapse] 标签和文本混在同一个 <p> 中
 */
function combox_preprocess_collapse($text)
{
    if (empty($text) || strpos($text, '[collapse') === false) return $text;

    if (!isset($GLOBALS['combox_collapse_store'])) {
        $GLOBALS['combox_collapse_store'] = array();
    }

    return preg_replace_callback(
        '/\[collapse([^\]]*)\](.*?)\[\/collapse\]/is',
        function ($m) {
            $attrStr = $m[1];
            $inner = $m[2];

            // 清理首尾空行
            $inner = preg_replace('/^\s*\n/', '', $inner);
            $inner = preg_replace('/\n\s*$/', '', $inner);

            // 单独将内部内容转换为 HTML（这样 <p> 标签结构正确）
            $innerHtml = \Utils\Markdown::convert($inner);

            // 构建最终 HTML
            $title = combox_t('shortcode.collapse');
            if (preg_match('/title=["\']([^"\']+)["\']/', $attrStr, $tm)) {
                $title = trim($tm[1]);
            }
            $open = preg_match('/open=["\']?1/', $attrStr);

            $html = '<details class="cb-collapse"' . ($open ? ' open' : '') . '>';
            $html .= '<summary class="cb-collapse__title">' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</summary>';
            $html .= '<div class="cb-collapse__content">' . $innerHtml . '</div>';
            $html .= '</details>';

            // 用唯一占位符替代，使用 <div> 开头确保 HyperDown 识别为 HTML 块
            $id = 'cb-col-' . md5(uniqid(mt_rand(), true));
            $GLOBALS['combox_collapse_store'][$id] = $html;
            return '<div class="cb-col-ph" data-id="' . $id . '"></div>';
        },
        $text
    );
}

/**
 * 折叠面板后处理：将占位符替换为最终 HTML
 */
function combox_process_collapse($text)
{
    if (empty($text) || strpos($text, 'cb-col-ph') === false) return $text;

    $store = isset($GLOBALS['combox_collapse_store']) ? $GLOBALS['combox_collapse_store'] : array();

    // 移除 HyperDown 可能在占位符外层包裹的 <p> 标签
    $text = preg_replace(
        '#<p>\s*<div class="cb-col-ph" data-id="([^"]+)"></div>\s*</p>#',
        '<div class="cb-col-ph" data-id="$1"></div>',
        $text
    );

    // 替换占位符为最终 HTML
    $text = preg_replace_callback(
        '/<div class="cb-col-ph" data-id="([^"]+)"><\/div>/',
        function ($m) use ($store) {
            return isset($store[$m[1]]) ? $store[$m[1]] : '';
        },
        $text
    );

    // 清理全局存储
    unset($GLOBALS['combox_collapse_store']);

    return $text;
}

/**
 * 处理图片展示短代码 [figure src="..." alt="..."]描述[/figure]
 * 图片居中展示，点击打开灯箱，描述显示在左下角胶囊标签中
 */
function combox_process_figure($text)
{
    if (empty($text)) return $text;

    return preg_replace_callback(
        '/\[figure\s+src=["\']([^"\']+)["\'](?:\s+alt=["\']([^"\']*)["\'])?\s*\](.*?)\[\/figure\]/is',
        function ($matches) {
            $src = trim($matches[1]);
            $alt = isset($matches[2]) ? trim($matches[2]) : '';
            $caption = trim($matches[3]);

            // 清除 Markdown 转换产生的 <br>、<p>、<p><br /></p>（描述应为纯行内内容）
            $brPattern = '(?:<br\s*\/?>|<p>\s*<br\s*\/?>\s*<\/p>|<p>\s*<\/p>)';
            $caption = preg_replace('/^(\s*' . $brPattern . ')+/i', '', $caption);
            $caption = preg_replace('/(\s*' . $brPattern . ')+$/i', '', $caption);

            $html = '<figure class="cb-figure">';
            $html .= '<img src="' . htmlspecialchars($src, ENT_QUOTES, 'UTF-8') . '"';
            if ($alt !== '') {
                $html .= ' alt="' . htmlspecialchars($alt, ENT_QUOTES, 'UTF-8') . '"';
            }
            // 懒加载属性统一由 combox_apply_image_lazy() 按后台设置补，这里不写死
            $html .= '>';
            if ($caption !== '') {
                $html .= '<figcaption class="cb-figure__caption">' . $caption . '</figcaption>';
            }
            $html .= '</figure>';

            return $html;
        },
        $text
    );
}
