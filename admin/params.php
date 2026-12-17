<?php
require_once __DIR__ . '/_layout.php';
$notice = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($_POST as $k => $v) {
        if ($k !== 'act' && !($k === 'db_pass' && trim((string)$v) === '')) $cfg[$k] = is_string($v) ? trim($v) : $v;
    }
    foreach (['img_chap','tpl_3in1','stat_click','db_pconnect','url_indie_id','redis_on','adv_gzip','seo_longtail_on'] as $cb) {
        $cfg[$cb] = isset($_POST[$cb]) ? '1' : '0';
    }
    $ok = save_site_config($cfg);
    $notice = ($ok !== false) ? '参数设置已成功保存！' : '写入失败，请检查 site_settings.json 权限';
}

function v($c, $k, $d = '') { return h((string)($c[$k] ?? $d)); }
function chk($c, $k, $d = '0') { return (($c[$k] ?? $d) === '1') ? 'checked' : ''; }

render_admin_header('params', '参数设置 - 管理后台');
if ($notice) echo "<div class='alert'>✅ " . h($notice) . "</div>";
?>
<div class="panel">
    <div class="sub-tabs">
        <button type="button" class="sub-tab-btn active" onclick="swTab(0,this)">基础设置</button>
        <button type="button" class="sub-tab-btn" onclick="swTab(1,this)">数据库</button>
        <button type="button" class="sub-tab-btn" onclick="swTab(2,this)">URL设置</button>
        <button type="button" class="sub-tab-btn" onclick="swTab(3,this)">小说分类</button>
    </div>
    <form method="post" action="/admin/params.php">
        <div class="sub-pane active">
            <table class="cfg-table">
                <tr><th>网站名称</th><td><input type="text" name="site_name" class="cfg-inline" value="<?= v($cfg,'site_name','書社文學') ?>"></td></tr>
                <tr><th>模板风格</th><td>
                    <select name="tpl_style" class="cfg-inline">
                        <?php
                        $themeDirs = array_map('basename', glob(__DIR__ . '/../themes/*', GLOB_ONLYDIR) ?: []);
                        if (empty($themeDirs)) $themeDirs = ['qingge'];
                        foreach ($themeDirs as $td):
                        ?>
                        <option value="<?= h($td) ?>" <?= ($cfg['tpl_style'] ?? 'qingge') === $td ? 'selected' : '' ?>><?= h($td) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <span class="cfg-tip">自动扫描 /themes/ 下的模板目录</span>
                </td></tr>
<tr><th>全站主题皮肤</th><td><select name="site_skin" class="cfg-inline"><option value="qingge" <?= ($cfg['site_skin'] ?? 'qingge') === 'qingge' ? 'selected' : '' ?>>翡翠青默认风（清爽护眼）</option><option value="qidian" <?= ($cfg['site_skin'] ?? '') === 'qidian' ? 'selected' : '' ?>>起点商务蓝（经典男频风）</option><option value="dark" <?= ($cfg['site_skin'] ?? '') === 'dark' ? 'selected' : '' ?>>暗夜极客黑（全站夜间风）</option><option value="pink" <?= ($cfg['site_skin'] ?? '') === 'pink' ? 'selected' : '' ?>>言情樱花粉（温馨女频风）</option></select> <span class="hint">与上方模板风格协同生效，一键切换全站配色（站群防同质化神器）</span></td></tr>
                <tr><th>TXT 网址/路径</th><td><input type="text" name="txt_url" class="cfg-inline" value="<?= v($cfg,'txt_url','https://shushe.de') ?>"> <span class="cfg-tip">填网址(https://...)或本地硬盘目录(如 /www/wwwroot/txt.shushe.de)</span></td></tr>
                <tr><th>封面网址/路径</th><td><input type="text" name="img_url" class="cfg-inline" value="<?= v($cfg,'img_url','https://shushe.de') ?>"> <span class="cfg-tip">填网址(https://...)或本地硬盘目录(如 /www/wwwroot/img.shushe.de)</span></td></tr>
                </table>
        </div>
        <div class="sub-pane">
            <table class="cfg-table">
                <tr><th>数据库IP</th><td><input type="text" name="db_host" class="cfg-inline" value="<?= v($cfg,'db_host','127.0.0.1') ?>"></td></tr>
                <tr><th>端口</th><td><input type="number" name="db_port" class="cfg-inline" value="<?= v($cfg,'db_port','3306') ?>"></td></tr>
                <tr><th>数据库名</th><td><input type="text" name="db_name" class="cfg-inline" value="<?= v($cfg,'db_name','www_shushe_de') ?>"></td></tr>
                <tr><th>用户名</th><td><input type="text" name="db_user" class="cfg-inline" value="<?= v($cfg,'db_user','www_shushe_de') ?>"></td></tr>
                <tr><th>密码</th><td><input type="password" name="db_pass" class="cfg-inline" value="<?= v($cfg,'db_pass','') ?>"></td></tr>
            </table>
        </div>
        <div class="sub-pane">
            <table class="cfg-table">
                <tr><th>信息页</th><td><input type="text" name="url_book" class="cfg-inline" value="<?= v($cfg,'url_book','/book/{aid}/') ?>"></td></tr>
                <tr><th>阅读页</th><td><input type="text" name="url_read" class="cfg-inline" value="<?= v($cfg,'url_read','/book/{aid}/{cid}.html') ?>"></td></tr>
                <tr><th>分类拼音开关</th><td>
                    <select name="sort_py_on" class="cfg-inline">
                        <option value="1" <?= ($cfg['sort_py_on'] ?? '1') === '1' ? 'selected' : '' ?>>开启（分类链接自动使用 /xuanhuan/ 等拼音路径）</option>
                        <option value="0" <?= ($cfg['sort_py_on'] ?? '1') === '0' ? 'selected' : '' ?>>关闭（严格使用下方“分类页”自定义规则）</option>
                    </select>
                </td></tr>
                <tr><th>分类页</th><td><input type="text" name="url_sort" class="cfg-inline" value="<?= v($cfg,'url_sort','/sort/{sortid}/') ?>"></td></tr>
            </table>
        </div>
        <div class="sub-pane">
            <div class="form-row">
                <textarea name="sort_code_raw" rows="6"><?= v($cfg,'sort_code_raw','') ?></textarea>
            </div>
        </div>
        <div style="margin-top:15px;"><button type="submit" class="btn">保存设置</button></div>
    </form>
</div>
<script>
function swTab(i, b) {
    document.querySelectorAll('.sub-tab-btn').forEach(x => x.classList.remove('active'));
    document.querySelectorAll('.sub-pane').forEach(x => x.classList.remove('active'));
    b.classList.add('active');
    document.querySelectorAll('.sub-pane')[i].classList.add('active');
}
</script>
<?php render_admin_footer(); ?>
