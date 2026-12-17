<?php
require_once __DIR__ . '/config.php';
header("Content-Type: application/xml; charset=utf-8");
$host = "https://" . ($_SERVER['HTTP_HOST'] ?? 'm.9m.lol');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://sitemaps.org">' . "\n";
echo "  <url><loc>{$host}/</loc><changefreq>hourly</changefreq><priority>1.0</priority></url>\n";
foreach (SORT_MAP as $sid => $sname) {
    echo "  <url><loc>{$host}" . build_sort_url((int)$sid) . "</loc><changefreq>hourly</changefreq><priority>0.8</priority></url>\n";
}
$books = $pdo->query("SELECT articleid, lastupdate FROM jieqi_article_article WHERE lastchapterid > 0 ORDER BY lastupdate DESC LIMIT 1000")->fetchAll();
foreach ($books as $b) {
    $dt = date('Y-m-d', (int)$b['lastupdate']);
    echo "  <url><loc>{$host}" . build_book_url((int)$b['articleid']) . "</loc><lastmod>{$dt}</lastmod><changefreq>daily</changefreq><priority>0.7</priority></url>\n";
}
echo '</urlset>';
