<?php
require_once __DIR__ . '/_layout.php';
@set_time_limit(0);
@ini_set('memory_limit', '512M');

$txtRoot = defined('LOCAL_TXT_DIR') ? rtrim(LOCAL_TXT_DIR, '/') : '/www/wwwroot/txt.shushe.de';
$aidFilter = isset($_REQUEST['aid']) && $_REQUEST['aid'] !== '' ? (int)$_REQUEST['aid'] : 0;
$act = $_POST['act'] ?? '';
$msg = '';
$emptyList = [];
$emptyCount = 0;
$scannedCount = 0;

if ($act === 'scan' || $act === 'delete') {
    $delIds = [];
    $affAids = [];
    $lastCid = 0;
    $batchSize = 3000;

    while (true) {
        if ($aidFilter > 0) {
            $st = $pdo->prepare("SELECT chapterid, articleid, chaptername FROM jieqi_article_chapter WHERE chaptertype = 0 AND articleid = ? AND chapterid > ? ORDER BY chapterid ASC LIMIT {$batchSize}");
            $st->execute([$aidFilter, $lastCid]);
        } else {
            $st = $pdo->prepare("SELECT chapterid, articleid, chaptername FROM jieqi_article_chapter WHERE chaptertype = 0 AND chapterid > ? ORDER BY chapterid ASC LIMIT {$batchSize}");
            $st->execute([$lastCid]);
        }
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        if (empty($rows)) break;

        foreach ($rows as $row) {
            $lastCid = (int)$row['chapterid'];
            $scannedCount++;
            $aid = (int)$row['articleid'];
            $file = $txtRoot . '/' . floor($aid / 1000) . "/{$aid}/{$lastCid}.txt";
            if (!@is_file($file) || @filesize($file) === 0) {
                $emptyCount++;
                if ($act === 'scan' && count($emptyList) < 100) {
                    $emptyList[] = $row;
                } elseif ($act === 'delete') {
                    $delIds[] = $lastCid;
                    $affAids[$aid] = true;
                }
            }
        }
        if ($act === 'delete' && count($delIds) >= 5000) break;
    }

    if ($act === 'delete' && !empty($delIds)) {
        foreach (array_chunk($delIds, 500) as $chunk) {
            $pdo->exec("DELETE FROM jieqi_article_chapter WHERE chapterid IN (" . implode(',', $chunk) . ")");
        }

        $cntSt  = $pdo->prepare("SELECT COUNT(*) FROM jieqi_article_chapter WHERE articleid = ? AND chaptertype = 0");
        $lastSt = $pdo->prepare("SELECT chapterid, chaptername FROM jieqi_article_chapter WHERE articleid = ? AND chaptertype = 0 ORDER BY chapterorder DESC, chapterid DESC LIMIT 1");
        $upSt   = $pdo->prepare("UPDATE jieqi_article_article SET chapters = ?, lastchapterid = ?, lastchapter = ? WHERE articleid = ?");

        foreach (array_keys($affAids) as $aId) {
            $cntSt->execute([$aId]);
            $cnt = (int)$cntSt->fetchColumn();
            if ($cnt > 0) {
                $lastSt->execute([$aId]);
                $last = $lastSt->fetch(PDO::FETCH_ASSOC);
                $upSt->execute([$cnt, (int)($last['chapterid'] ?? 0), (string)($last['chaptername'] ?? ''), $aId]);
            } else {
                $upSt->execute([0, 0, '', $aId]);
            }
        }

        array_map('unlink', glob(__DIR__ . '/../runtime/cache/*.php') ?: []);
        $msg = "已成功清理 " . count($delIds) . " 条空章节，并刷新了 " . count($affAids) . " 本小说的最新章节（若还有剩余请再次扫描清理）！";
        $emptyCount = 0;
    }
}

render_admin_header('clean', '清理空章节 - 后台管理');
?>
<?php if ($msg): ?><div class="alert"><?= h($msg) ?></div><?php endif; ?>
<div class="panel">
    <div class="panel-title"><span>🧹 一键清理无对应 TXT 文件的空章节</span></div>
    <p style="color:#64748b;font-size:13px;margin-bottom:14px;">
        本地 TXT 根目录：<code><?= h($txtRoot) ?></code>
        <?= @is_dir($txtRoot) ? '<span style="color:#10b981;font-weight:bold;">（目录可正常读取 ✓）</span>' : '<span style="color:#ef4444;font-weight:bold;">（⚠️ 警告：当前PHP无法访问该目录，请关闭宝塔防跨站或检查路径！）</span>' ?>
    </p>
    <form method="post" style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin-bottom:16px;">
        <input type="number" name="aid" class="cfg-inline" style="width:200px;" value="<?= $aidFilter ?: '' ?>" placeholder="输入书号(留空扫描全站)">
        <button type="submit" name="act" value="scan" class="btn btn-blue">🔍 第一步：扫描空章节</button>
        <?php if ($act === 'scan' && $emptyCount > 0): ?>
            <button type="submit" name="act" value="delete" class="btn btn-danger" onclick="return confirm('确定彻底删除无TXT文件的空章节吗？（单次最多安全清理5000条）');">🗑️ 第二步：一键删除 (<?= $emptyCount ?> 条)</button>
        <?php endif; ?>
    </form>
    <?php if ($act === 'scan'): ?>
        <div style="padding:10px 14px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:6px;margin-bottom:12px;font-size:13px;">
            扫描完成：共检测 <b><?= $scannedCount ?></b> 条章节，发现 <b style="color:#ef4444;"><?= $emptyCount ?></b> 条无 TXT 文件的空章节。
        </div>
        <?php if (!empty($emptyList)): ?>
        <table>
            <thead><tr><th>书号</th><th>章节ID</th><th>缺失文件的章节名称（预览前100条）</th></tr></thead>
            <tbody>
                <?php foreach ($emptyList as $em): ?>
                <tr><td><?= (int)$em['articleid'] ?></td><td><?= (int)$em['chapterid'] ?></td><td><?= h($em['chaptername']) ?></td></tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    <?php endif; ?>
</div>
<?php render_admin_footer(); ?>
