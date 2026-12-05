=== WP-Git-Puller ===
Contributors: wp-git-puller
Tags: git, gitee, github, deploy, sync, rollback
Requires at least: 5.8
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

双更新渠道（国内 Gitee / 海外 GitHub）的 Git 拉取与版本回滚面板，仅管理员可用。

== Description ==

WP-Git-Puller 只在 WordPress 仪表盘显示“Git 代码同步”小工具，不添加任何侧边栏菜单。插件内置两个固定更新渠道：

* 国内：`git@gitee.com:lkdeer/WP-Git-Puller.git`
* 海外：`git@github.com:lkdeer/WP-Git-Puller.git`

用户只需选择国内或海外，仓库地址由插件自动切换，无需手动填写。两个渠道的连通状态分别记录，切换渠道后需先执行“测试并初始化当前渠道”。

初始化流程：

1. 配置项目本地 Git 仓库目录，并选择国内或海外渠道。
2. 在项目目录内生成专用 Ed25519 SSH 密钥，不覆盖服务器 `~/.ssh` 全局密钥。
3. 将公钥添加到对应仓库的部署密钥，并勾选只读权限。
4. 对需要使用的渠道执行连通性测试；通过后解锁该渠道的版本对比、拉取与回滚功能。

解锁后提供：

* 服务器本地版本：commit hash、提交时间、提交说明。
* 当前渠道远程仓库版本：commit hash、提交时间、提交说明。
* 自动对比本地与当前渠道远程版本，提示可拉取提交数或分叉状态。
* 刷新版本号：固定执行 `git fetch origin --prune`，拉取前自动把 origin 切换到所选渠道。
* 拉取远程更新：固定执行 `git pull --ff-only`，单向拉取，禁止上传代码。
* 确认当前版本正常：将当前 commit 加入已确认稳定版本列表。
* 版本回滚：从已确认版本中选择，固定执行 `git reset --hard <commit>`。
* 底部日志框：展示 SSH 与 Git 命令原始输出。

所有命令都通过固定白名单参数数组执行，不接受任意命令输入；仓库地址只作为 `git remote` 参数使用，不拼入 shell 命令。

== Installation ==

1. 将插件目录 `wp-git-puller` 上传至 `/wp-content/plugins/`，或通过“插件 → 添加插件 → 上传插件”安装 zip。
2. 在“插件”页面启用 WP-Git-Puller。
3. 在仪表盘“Git 代码同步”小工具中点击“初始化配置”，或在插件列表点击“初始化配置”，按三步完成初始化。
4. 初始化通过后，直接在仪表盘小工具中选择渠道并执行版本对比、拉取与回滚。

插件为独立插件，可独立安装、独立卸载；卸载时会删除自身配置项。

== Configuration ==

* 更新渠道：只需选择“国内（Gitee）”或“海外（GitHub）”，仓库地址自动切换。
* 国内仓库：`git@gitee.com:lkdeer/WP-Git-Puller.git`
* 海外仓库：`git@github.com:lkdeer/WP-Git-Puller.git`
* 项目本地 Git 仓库目录：填写站点项目根目录绝对路径，例如 `/www/wwwroot/example.com`。留空时使用 WordPress 的 `ABSPATH`。路径必须位于 PHP `open_basedir` 允许范围内。
* 仪表盘显示：勾选后在仪表盘注册“Git 代码同步”小工具；取消勾选后小工具不再显示。插件始终不会添加侧边栏菜单。

== Usage ==

= 初始化步骤 =

1. 进入“Git 同步 → 初始化配置”。
2. 选择“国内（Gitee）”或“海外（GitHub）”，确认项目本地 Git 仓库目录，点击“保存配置”。
3. 点击“生成专用 SSH 密钥”。密钥生成在项目目录的 `.ssh/id_git_sync`，不会覆盖全局密钥，私钥不会显示在网页上。每次点击都会生成全新密钥，公钥都会变化。
4. 点击“一键复制公钥”，添加到所选渠道仓库的部署密钥（Gitee：仓库 → 管理 → 部署公钥；GitHub：Settings → Deploy keys），并勾选只读权限。
5. 在仪表盘选择要使用的渠道，点击“测试并初始化当前渠道”。插件会把 origin 指向该渠道，初始化本地仓库、拉取远程分支并设置上游跟踪。
6. 页面提示“渠道初始化校验通过”后，该渠道的版本对比、拉取与回滚功能解锁。

= 日常使用 =

1. 面板顶部显示当前渠道与仓库地址。
2. 如需更换渠道，在“更新渠道”下拉框选择后，先点击“测试并初始化当前渠道”。
3. 点击“刷新版本号”执行 `git fetch origin --prune`。
4. 点击“拉取远程仓库代码更新服务器”执行 `git pull --ff-only`，将所选渠道的远程快进合并到本地。
5. 如提示本地改动会覆盖，先确认这些改动无需保留，再点击“丢弃本地改动后重新拉取”；该按钮会先执行 `git reset --hard HEAD`，再执行 `git pull --ff-only`。
6. 确认线上运行正常后，点击“确认版本运行正常”，把当前版本加入回滚列表。
7. 需要回滚时，在下拉框选择已确认版本，点击“回滚到所选版本”。
8. SSH 与 Git 命令的原始输出显示在小工具底部日志框中，成功或失败都会显示提示。

== Risk / 风险提示 ==

* 仓库部署密钥必须勾选 Read only（只读权限）。插件只做拉取与回滚，不上传代码。
* 海外 GitHub 仓库的内容一致性由仓库自动同步任务负责；插件只负责按所选渠道拉取。
* 私钥只保存在服务器项目目录 `.ssh/id_git_sync`，网页只展示公钥，不展示私钥。
* 初始化空仓库时通过 `git reset --mixed` 对齐远程版本，不覆盖当前工作区文件；如本地文件与远程内容不同，会显示为本地修改，需确认后再拉取。
* `git reset --hard` 会丢弃 Git 跟踪文件中的所有本地未提交改动，且无法撤销。执行前请确认无需保留本地修改。
* “丢弃本地改动后重新拉取”按钮会先执行 `git reset --hard HEAD`，仅用于确认服务器本地改动可丢弃的场景；`.gitignore` 文件与上传目录不受影响。
* 回滚只影响 Git 跟踪内的源码；`.gitignore` 中的敏感文件（如 `wp-config.php`、密钥文件）以及 `wp-content/uploads` 等上传目录不会被处理。
* `git pull --ff-only` 在本地与远程分叉时会失败，不会自动强制合并，以避免覆盖本地提交。
* 重新生成密钥或更改本地目录后，对应渠道的连通状态会自动失效，必须重新执行连通性测试。
* 插件仅允许管理员操作，请妥善保管管理员账号。

== Changelog ==

= 1.0.0 =
* 初始版本：国内 Gitee / 海外 GitHub 双更新渠道，Git 拉取、版本确认与回滚面板。
