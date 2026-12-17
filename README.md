# qingge-novel-cms

轻量级 PHP 小说在线阅读与建站系统（兼容 Jieqi 数据表结构），内置移动端自适应阅读器、会员书架、站点地图与多引擎 SEO 推送后台。

## 主要功能

- **移动端自适应阅读体验**：支持默认、护眼、羊皮与夜间配色，字号调节与阅读偏好跨章节自动记忆，未滑到底部时轻点滚屏、滑到底部后再点翻章，并带右下角智能上下悬浮球。
- **书库与会员功能**：支持首页、分类、排行、完本、书库、书籍详情页（含目录正序/倒序切换）、阅读记录、读者求书、会员中心（含密码修改）与独立书架（`/?u=list`）。
- **后台管理（`admin/`）**：提供站点参数配置、广告与过滤替换管理、求书管理、一键清理缓存与刷新 `sitemap.xml`，以及百度、必应、神马与 Google 多引擎推送入口。

## 环境要求

- PHP 8.x（需启用 `pdo_mysql`、`curl`、`openssl`、`json` 扩展）
- Nginx
- MySQL / MariaDB（使用 Jieqi 兼容表结构，如 `jieqi_article_article`、`jieqi_article_bookcase`、`jieqi_system_users`）

## 快速部署

1. 将代码上传至站点根目录，确保 `runtime/` 与 `sess_tmp/` 对 Web 运行用户（如 `www`）可写。
2. 将 `config.example.php` 复制为 `config.php`，按实际环境填写数据库连接、站点名称以及小说 TXT / 封面目录路径。
3. 在 Nginx 站点伪静态中配置路由规则（**不要**拦截 `/admin` 路径）：

```nginx
rewrite ^/history\.html\$ /history.php last;
rewrite ^/sitemap\.xml\$ /sitemap.php last;

location ~* ^/(themes|runtime|configs)/.*\.(html|php|txt|log)\$ {
    deny all;
    return 403;
}

location / {
    try_files \$uri uri/ /router.php?args;
}
```

4. 如需自动刷新静态站点地图，可添加定时任务（先写入临时文件校验后再原子替换）：

```cron
0 */6 * * * cd /path/to/site && php sitemap.php > sitemap.xml.tmp && grep -q "<urlset" sitemap.xml.tmp && mv sitemap.xml.tmp sitemap.xml
```

5. 登录后访问 `/admin/` 配置站点信息与搜索引擎推送参数；搜索引擎密钥会单独保存在 `runtime/seo_keys.json` 中，请勿提交到版本库。

## 安全说明

- 切勿将包含数据库凭据的 `config.php`、包含推送密钥的 `runtime/seo_keys.json` 或 `sess_tmp/` 会话文件提交到公开仓库。
- 上线后建议按需修改后台目录名并同步更新站内链接，同时确保 `runtime/` 与 `themes/` 下的敏感文件无法被外网直接下载。

## 许可证

本项目采用 [MIT License](LICENSE) 开源。
