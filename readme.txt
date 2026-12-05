=== WP-Git-Puller ===
Contributors: wp-git-puller
Tags: git, gitee, github, deploy, sync, rollback
Requires at least: 5.8
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

站点 Git 同步与插件自身更新面板，带专用只读部署密钥初始化流程，仅管理员可用。

== Description ==

WP-Git-Puller 保留原有站点代码同步功能：只在 WordPress 仪表盘显示小工具，不添加侧边栏菜单，支持配置 GitHub SSH 仓库地址与站点本地 Git 目录，执行版本对比、拉取与回滚。

本版本新增独立的插件自身更新功能：

* 用户只需选择 `国内（Gitee）` 或 `海外（GitHub）`。
* 插件自动切换仓库地址，用户无需手动填写。
* 仓库地址只读显示：
  - 国内：`git@gitee.com:lkdeer/WP-Git-Puller.git`
  - 海外：`git@github.com:lkdeer/WP-Git-Puller.git`
* 插件自身更新使用独立密钥与独立 Git 仓库目录，不影响原有站点同步配置。
* 支持刷新插件更新版本、拉取插件自身更新、强制同步插件。

插件自身更新只影响 `/wp-content/plugins/wp-git-puller/`，不改变站点根目录、主题或上传目录。

== Installation ==

1. 将插件目录 `wp-git-puller` 上传至 `/wp-content/plugins/`，或通过“插件 → 添加插件 → 上传插件”安装 zip。
2. 在“插件”页面启用 WP-Git-Puller。
3. 在仪表盘小工具或插件列表点击“初始化配置”。
4. 原有站点同步按三步初始化；插件自身更新在设置页底部独立区域初始化。

== Configuration ==

= 站点同步（原有功能） =

* GitHub 仓库地址：仅支持 `git@` 开头的 GitHub SSH 地址，例如 `git@github.com:owner/repo.git`。
* 项目本地 Git 仓库目录：填写站点项目根目录绝对路径，留空时使用 `ABSPATH`。
* 仪表盘显示：勾选后在仪表盘注册同步小工具。

= 插件自身更新 =

* 更新环境：国内（Gitee）或海外（GitHub）。
* 国内仓库：`git@gitee.com:lkdeer/WP-Git-Puller.git`
* 海外仓库：`git@github.com:lkdeer/WP-Git-Puller.git`
* 更新目录：固定为插件目录。
* 密钥：插件目录内 `.ssh/id_plugin_update`，与站点同步密钥相互独立。

== Usage ==

= 插件自身更新初始化 =

1. 进入“初始化配置”，在页面底部找到“插件自身更新”。
2. 选择“国内（Gitee）”或“海外（GitHub）”，仓库地址会自动显示且只读。
3. 点击“保存更新环境”。
4. 点击“生成/重新生成插件更新密钥”，复制公钥。
5. 将公钥添加到所选渠道仓库的部署密钥（Read only）。
6. 点击“测试并初始化插件更新”。
7. 初始化通过后，可使用“拉取插件自身更新”。

= 日常使用 =

站点同步功能保持不变：刷新版本号、拉取 GitHub 更新、确认版本、回滚与日志。

插件自身更新操作：

* 刷新插件更新版本：执行 `git fetch origin --prune`。
* 拉取插件自身更新：执行 `git pull --ff-only`。
* 强制同步插件：执行 `git reset --hard @{u}`，会丢弃插件目录内 Git 跟踪文件的本地改动。

== Risk / 风险提示 ==

* 原有站点同步仓库的 Deploy key 必须勾选 Read only。
* 插件自身更新仓库的部署密钥也建议勾选 Read only。
* 插件自身更新只影响插件目录内 Git 跟踪文件，不会改变站点根目录、主题或 `wp-content/uploads`。
* 强制同步插件会丢弃插件目录内本地改动，且无法撤销。
* 切换国内/海外环境后，必须重新执行插件自身更新初始化校验。
* 插件仅允许管理员操作。

== Changelog ==

= 1.0.0 =
* 初始版本：保留站点 Git 同步与回滚功能，新增国内 Gitee / 海外 GitHub 双渠道插件自身更新。
