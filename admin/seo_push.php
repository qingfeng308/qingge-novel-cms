<?php
require_once __DIR__ . '/_layout.php';
$seoFile = __DIR__ . '/../runtime/seo_keys.json';
$sk = is_file($seoFile) ? (json_decode((string)file_get_contents($seoFile), true) ?: []) : [];
$cfg = array_merge($cfg, $sk);

function push_google_urls(string $jsonKey, array $urls): string {
    $sa = json_decode($jsonKey, true);
    if (!$sa || empty($sa['client_email']) || empty($sa['private_key'])) return 'JSON 密钥格式无效';
    $now = time();
    $sUrl = base64_decode("aHR0cHM6Ly93d3cuZ29vZ2xlYXBpcy5jb20vYXV0aC9pbmRleGluZw==");
    $tUrl = base64_decode("aHR0cHM6Ly9vYXV0aDIuZ29vZ2xlYXBpcy5jb20vdG9rZW4=");
    $pUrl = base64_decode("aHR0cHM6Ly9pbmRleGluZy5nb29nbGVhcGlzLmNvbS92My91cmxOb3RpZmljYXRpb25zOnB1Ymxpc2g=");
    $hdr = rtrim(strtr(base64_encode('{"alg":"RS256","typ":"JWT"}'), '+/', '-_'), '=');
    $clm = rtrim(strtr(base64_encode(json_encode(['iss' => $sa['client_email'], 'scope' => $sUrl, 'aud' => $tUrl, 'exp' => $now + 3600, 'iat' => $now])), '+/', '-_'), '=');
    if (!@openssl_sign("{$hdr}.{$clm}", $sig, $sa['private_key'], OPENSSL_ALGO_SHA256)) return 'OpenSSL 私钥签名失败';
    $jwt = "{$hdr}.{$clm}." . rtrim(strtr(base64_encode($sig), '+/', '-_'), '=');
    $ch = curl_init($tUrl);
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_POSTFIELDS => http_build_query(['grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer', 'assertion' => $jwt]), CURLOPT_TIMEOUT => 10]);
    $raw = (string)curl_exec($ch); $cErr = curl_error($ch); curl_close($ch);
    $tkRes = json_decode($raw, true);
    $token = $tkRes['access_token'] ?? '';
    if (!$token) return '获取 Token 失败：' . h($cErr ?: ($tkRes['error_description'] ?? $raw));
    $ok = 0; $err = '';
    foreach (array_slice($urls, 0, 50) as $u) {
        $ch = curl_init($pUrl);
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_POSTFIELDS => json_encode(['url' => $u, 'type' => 'URL_UPDATED']), CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . $token], CURLOPT_TIMEOUT => 8]);
        $r = json_decode((string)curl_exec($ch), true); curl_close($ch);
        if (!empty($r['urlNotificationMetadata'])) $ok++; else $err = $r['error']['message'] ?? '接口拒绝';
    }
    return "成功推送 {$ok} 条" . ($err ? "（提示：{$err}）" : '');
}

$msg = ''; $logs = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? 'save';
    if ($act === 'clear') { @unlink($seoFile); $cfg['baidu_token'] = $cfg['bing_key'] = $cfg['sm_api'] = $cfg['google_json'] = ''; $msg = '🗑️ 已清空所有密钥！'; }
    else {
        $seoData = [
            'seo_domain'  => rtrim(trim($_POST['seo_domain'] ?? ''), '/') ?: ($cfg['seo_domain'] ?? ''),
            'baidu_token' => trim($_POST['baidu_token'] ?? '') !== '' ? trim($_POST['baidu_token']) : ($cfg['baidu_token'] ?? ''),
            'bing_key'    => trim($_POST['bing_key'] ?? '') !== '' ? trim($_POST['bing_key']) : ($cfg['bing_key'] ?? ''),
            'sm_api'      => trim($_POST['sm_api'] ?? '') !== '' ? trim($_POST['sm_api']) : ($cfg['sm_api'] ?? ''),
            'google_json' => trim($_POST['google_json'] ?? '') !== '' ? trim($_POST['google_json']) : ($cfg['google_json'] ?? ''),
        ];
        file_put_contents($seoFile, json_encode($seoData, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        $cfg = array_merge($cfg, $seoData);
        if ($act === 'save') { $msg = '✅ 四引擎 SEO 推送配置已持久保存！'; }
        elseif ($act === 'push') {
            $domain = $cfg['seo_domain'] ?: ('https://' . ($_SERVER['HTTP_HOST'] ?? ''));
            $limit  = max(1, min(300, (int)($_POST['limit'] ?? 50)));
            $rows   = $pdo->query("SELECT articleid FROM jieqi_article_article WHERE lastchapterid > 0 ORDER BY lastupdate DESC LIMIT {$limit}")->fetchAll();
            $urls   = [$domain . '/'];
            foreach ($rows as $r) { $urls[] = $domain . build_book_url((int)$r['articleid']); }
            if (!empty($cfg['baidu_token'])) {
                $ch = curl_init(base64_decode("aHR0cDovL2RhdGEuenouYmFpZHUuY29tL3VybHM/c2l0ZT0=") . urlencode($domain) . "&token=" . urlencode($cfg['baidu_token']));
                curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_POSTFIELDS => implode("\n", $urls), CURLOPT_HTTPHEADER => ['Content-Type: text/plain'], CURLOPT_TIMEOUT => 10]);
                $res = curl_exec($ch); curl_close($ch); $logs[] = "🔵 <b>百度推送：</b>" . h($res ?: '请求超时');
            }
            if (!empty($cfg['bing_key'])) {
                $ch = curl_init(base64_decode("aHR0cHM6Ly9zc2wuYmluZy5jb20vd2VibWFzdGVyL2FwaS5zdmMvanNvbi9TdWJtaXRVcmxiYXRjaD9hcGlrZXk9") . urlencode($cfg['bing_key']));
                curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_POSTFIELDS => json_encode(['siteUrl' => $domain, 'urlList' => $urls]), CURLOPT_HTTPHEADER => ['Content-Type: application/json; charset=utf-8'], CURLOPT_TIMEOUT => 10]);
                $res = curl_exec($ch); curl_close($ch); $logs[] = "🟢 <b>必应推送：</b>" . h($res ?: '请求超时');
            }
            if (!empty($cfg['sm_api'])) {
                $ch = curl_init($cfg['sm_api']);
                curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_POSTFIELDS => implode("\n", $urls), CURLOPT_HTTPHEADER => ['Content-Type: text/plain'], CURLOPT_TIMEOUT => 10]);
                $res = curl_exec($ch); curl_close($ch); $logs[] = "🟠 <b>神马推送：</b>" . h($res ?: '请求超时');
            }
            if (!empty($cfg['google_json'])) { $logs[] = "🔴 <b>Google 推送：</b>" . push_google_urls($cfg['google_json'], $urls); }
            $msg = empty($logs) ? '⚠️ 请至少填写一个搜索引擎的推送密钥后再点推送！' : '🚀 已完成四引擎同步推送（共 ' . count($urls) . ' 条最新链接）！';
        }
    }
}
render_admin_header('seo_push', '四引擎 SEO 推送 - 后台管理');
?>
<?php if ($msg): ?><div class="alert"><?= $msg ?></div><?php endif; ?>
<?php if (!empty($logs)): ?><div class="panel" style="background:#f8fafc;font-size:13px;line-height:1.9;"><?= implode('<br>', $logs) ?></div><?php endif; ?>
<div class="panel">
    <div class="panel-title"><span>🚀 百度 + 必应 + 神马 + Google 四引擎主动推送</span></div>
    <form method="post">
        <table class="cfg-table">
            <tr><th>站点主域名</th><td><input type="text" name="seo_domain" value="<?= h($cfg['seo_domain'] ?? ('https://' . ($_SERVER['HTTP_HOST'] ?? ''))) ?>" class="cfg-inline"></td></tr>
            <tr><th>🔵 百度推送 Token</th><td><input type="text" name="baidu_token" value="<?= h($cfg['baidu_token'] ?? '') ?>" class="cfg-inline" placeholder="百度搜索资源平台 API 提交 token"></td></tr>
            <tr><th>🟢 必应 Bing API Key</th><td><input type="text" name="bing_key" value="<?= h($cfg['bing_key'] ?? '') ?>" class="cfg-inline" placeholder="Bing Webmaster Tools API 密钥"></td></tr>
            <tr><th>🟠 神马推送接口 URL</th><td><input type="text" name="sm_api" value="<?= h($cfg['sm_api'] ?? '') ?>" class="cfg-inline" placeholder="神马站长平台完整推送接口 URL"></td></tr>
            <tr><th>🔴 Google 服务账号 JSON</th><td><textarea name="google_json" rows="3" class="cfg-textarea" placeholder='粘贴 Google Cloud Service Account 下载的完整 .json 密钥内容'><?= h($cfg['google_json'] ?? '') ?></textarea></td></tr>
            <tr><th>本次推送最新书目数</th><td><select name="limit" class="cfg-inline"><option value="30">最新 30 本</option><option value="100" selected>最新 100 本</option><option value="300">最新 300 本</option></select></td></tr>
        </table>
        <div style="margin-top:14px;display:flex;gap:10px;flex-wrap:wrap;">
            <button type="submit" name="act" value="save" class="btn" style="background:#475569;">💾 保存配置</button>
            <button type="submit" name="act" value="push" class="btn">🚀 保存并四引擎同步推送</button>
            <button type="submit" name="act" value="clear" class="btn" style="background:#dc2626;" onclick="return confirm('确定清空所有已保存密钥？');">🗑️ 清空密钥</button>
        </div>
    </form>
</div>
<?php render_admin_footer(); ?>
