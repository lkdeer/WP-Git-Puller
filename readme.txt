=== WP-Git-Puller ===
Contributors: wp-git-puller
Tags: git, gitee, github, deploy, sync, rollback
Requires at least: 5.8
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

站点 Git 同步与插件自身更新面板，仅管理员可用。

== Description ==

WP-Git-Puller 保留原有站点代码同步功能：只在 WordPress 仪表盘显示小工具，不添加侧边栏菜单，支持配置 Gitee / GitHub 等 SSH 仓库地址与站点本地 Git 目录，执行版本对比、拉取与回滚。

本版本新增独立的插件自身更新功能：

* 用户只需选择 `国内（Gitee）` 或 `海外（GitHub）`。
* 插件自动切换公开 HTTPS 更新地址，用户无需手动填写。
* 不使用 SSH 密钥，不需要用户向插件仓库添加部署公钥。
* 国内更新接口：`https://gitee.com/api/v5/repos/lkdeer/WP-Git-Puller`
* 海外更新接口：`https://api.github.com/repos/lkdeer/WP-Git-Puller`
* 版本号从公开 `readme.txt` 的 `Stable tag` 读取。
* 插件自身更新只影响 `/wp-content/plugins/wp-git-puller/`。

== Installation ==

1. 将插件目录 `wp-git-puller` 上传至 `/wp-content/plugins/`，或通过“插件 → 添加插件 → 上传插件”安装 zip。
2. 在“插件”页面启用 WP-Git-Puller。
3. 在仪表盘小工具或插件列表点击“初始化配置”。
4. 原有站点同步按三步初始化；插件自身更新在设置页底部独立区域使用。

== Configuration ==

= 站点同步（原有功能） =

* Git 仓库地址：支持 Gitee / GitHub / GitLab 等 `git@` 开头的 SSH 地址，例如 `git@gitee.com:owner/repo.git` 或 `git@github.com:owner/repo.git`。
* 项目本地 Git 仓库目录：填写站点项目根目录绝对路径，留空时使用 `ABSPATH`。
* 仪表盘显示：勾选后在仪表盘注册同步小工具。

= 插件自身更新 =

* 更新环境：国内（Gitee）或海外（GitHub）。
* 仓库地址只读显示，由插件自动切换。
* 不需要 SSH 密钥、部署公钥或私钥文件。
* 更新通过公开 HTTPS API 获取文件树与文件内容，逐文件安装，不依赖 ZIP 下载。

== Usage ==

= 插件自身更新 =

1. 进入“初始化配置”，在页面底部找到“插件自身更新”。
2. 选择“国内（Gitee）”或“海外（GitHub）”，点击“保存更新环境”。
3. 点击“检查插件更新”查看远程版本。
4. 如有新版本，点击“更新插件到最新版本”。
5. 更新完成后返回设置页。

= 日常使用 =

站点同步功能保持不变：刷新版本号、拉取远程更新、确认版本、回滚与日志。

== Risk / 风险提示 ==

* 原有站点同步仓库的 Deploy key 必须勾选 Read only。
* 插件自身更新使用公开 HTTPS 地址，不依赖任何密钥。
* 插件自身更新会覆盖插件目录内文件，更新前请确认无需保留插件本地改动。
* 站点代码同步需要 PHP `proc_open()` 未被主机禁用；插件自身 HTTPS 更新不依赖 `proc_open()`。
* 插件仅允许管理员操作。

== Changelog ==

= 1.0.1 =
* 修复站点同步仓库地址仅允许 GitHub 的问题，支持 Gitee / GitHub 等 SSH 地址。
* 修复 Gitee SSH 主机指纹校验失败问题。
* 修复 Gitee SSH 认证输出带 ANSI 颜色码导致初始化失败的问题。
* 修复 PHP proc_open() 被禁用时页面致命报错的问题。
* 插件自身更新改用 Gitee / GitHub 公开 API，不再依赖 ZIP 下载与 SSH 密钥。
* 远程版本检查增加 API 与多处备用地址回退。

= 1.0.0 =
* 初始版本：保留站点 Git 同步与回滚功能，新增国内 Gitee / 海外 GitHub 双渠道插件自身 HTTPS 更新。
