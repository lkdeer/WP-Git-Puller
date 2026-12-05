<?php
/**
 * Initialization settings view.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap wp-git-puller">
	<h1><?php esc_html_e( 'Git 同步初始化配置', 'wp-git-puller' ); ?></h1>

	<?php if ( $notice ) : ?>
		<div class="notice notice-<?php echo esc_attr( $notice['type'] ); ?> is-dismissible">
			<p><?php echo esc_html( $notice['message'] ); ?></p>
		</div>
	<?php endif; ?>

	<p class="wp-git-puller-init-intro">
		<?php esc_html_e( '按顺序完成三步初始化：配置项目信息 → 生成专用密钥 → 添加 Deploy key 并测试连通性。完成后，版本对比、拉取与回滚功能才会解锁。', 'wp-git-puller' ); ?>
	</p>

	<div class="wp-git-puller-init-grid">

		<div class="wp-git-puller-step wp-git-puller-card">
			<h2>
				<span class="wp-git-puller-step-no">1</span>
				<?php esc_html_e( '配置项目信息', 'wp-git-puller' ); ?>
				<?php if ( ! empty( $repo_url ) && ! empty( $path ) ) : ?>
					<span class="wp-git-puller-status-badge wp-git-puller-status-ok wp-git-puller-card-badge"><?php esc_html_e( '已填写', 'wp-git-puller' ); ?></span>
				<?php else : ?>
					<span class="wp-git-puller-status-badge wp-git-puller-status-off wp-git-puller-card-badge"><?php esc_html_e( '未填写', 'wp-git-puller' ); ?></span>
				<?php endif; ?>
			</h2>
			<form method="post" class="wp-git-puller-card-action">
				<?php wp_nonce_field( 'wp_git_puller_settings' ); ?>
				<input type="hidden" name="wp_git_puller_settings" value="1">
				<div class="wp-git-puller-field">
					<label for="wp_git_puller_repo_url"><?php esc_html_e( 'GitHub 仓库地址', 'wp-git-puller' ); ?></label>
					<input type="text" id="wp_git_puller_repo_url" name="repo_url" value="<?php echo esc_attr( $repo_url ); ?>" class="regular-text code wp-git-puller-input" placeholder="git@github.com:owner/repo.git">
					<p class="description"><?php esc_html_e( '仅支持 git@ 开头的 SSH 地址，不会拼入 shell 命令。', 'wp-git-puller' ); ?></p>
				</div>
				<div class="wp-git-puller-field">
					<label for="wp_git_puller_local_path"><?php esc_html_e( '项目本地 Git 仓库目录', 'wp-git-puller' ); ?></label>
					<input type="text" id="wp_git_puller_local_path" name="local_path" value="<?php echo esc_attr( $path ); ?>" class="regular-text code wp-git-puller-input" placeholder="<?php echo esc_attr( ABSPATH ); ?>">
					<p class="description"><?php esc_html_e( '站点项目根目录绝对路径，需在 open_basedir 允许范围内。留空时用 ABSPATH。', 'wp-git-puller' ); ?></p>
				</div>
				<div class="wp-git-puller-field wp-git-puller-field-checkbox">
					<label for="wp_git_puller_show_dashboard">
						<input type="checkbox" id="wp_git_puller_show_dashboard" name="show_dashboard" value="1" <?php checked( $show_dashboard ); ?>>
						<?php esc_html_e( '在仪表盘显示同步小工具', 'wp-git-puller' ); ?>
					</label>
				</div>
				<?php submit_button( __( '保存配置', 'wp-git-puller' ), 'primary', 'submit', false ); ?>
			</form>
		</div>

		<div class="wp-git-puller-step wp-git-puller-card">
			<h2>
				<span class="wp-git-puller-step-no">2</span>
				<?php esc_html_e( '生成专用 SSH 密钥', 'wp-git-puller' ); ?>
				<?php if ( $key_exists ) : ?>
					<span class="wp-git-puller-status-badge wp-git-puller-status-ok wp-git-puller-card-badge"><?php esc_html_e( '已生成', 'wp-git-puller' ); ?></span>
				<?php else : ?>
					<span class="wp-git-puller-status-badge wp-git-puller-status-off wp-git-puller-card-badge"><?php esc_html_e( '未生成', 'wp-git-puller' ); ?></span>
				<?php endif; ?>
			</h2>
			<p class="description wp-git-puller-card-desc">
				<?php esc_html_e( '密钥只在当前项目目录生成，不覆盖服务器 ~/.ssh 全局密钥，私钥不会显示在网页上。', 'wp-git-puller' ); ?>
			</p>

			<?php if ( $key_exists ) : ?>
				<div class="wp-git-puller-field">
					<label><?php esc_html_e( '公钥（复制到 GitHub Deploy keys）', 'wp-git-puller' ); ?></label>
					<div class="wp-git-puller-copy-row">
						<input type="text" id="wp_git_puller_public_key" class="wp-git-puller-key-box code" value="<?php echo esc_attr( $pub_key ); ?>" readonly>
						<button type="button" class="button" data-copy-target="wp_git_puller_public_key">
							<?php esc_html_e( '一键复制公钥', 'wp-git-puller' ); ?>
						</button>
					</div>
					<p class="wp-git-puller-key-path">
						<?php esc_html_e( '私钥路径：', 'wp-git-puller' ); ?>
						<code><?php echo esc_html( $key_path ); ?></code>
					</p>
				</div>
			<?php endif; ?>

			<?php if ( $key_exists ) : ?>
				<p class="description wp-git-puller-card-desc">
					<?php esc_html_e( '每次点击都会生成全新密钥，公钥会变化。生成后请复制最新公钥替换 GitHub 上的旧 Deploy key。', 'wp-git-puller' ); ?>
				</p>
			<?php endif; ?>

			<div class="notice notice-info wp-git-puller-inline-notice">
				<p>
					<?php esc_html_e( '在 GitHub 仓库 → Settings → Deploy keys → Add deploy key 添加或替换该公钥，标题可填 wp-git-puller，并务必勾选 Read only（只读权限）。', 'wp-git-puller' ); ?>
				</p>
			</div>

			<form method="post" class="wp-git-puller-key-form wp-git-puller-card-action">
				<?php wp_nonce_field( 'wp_git_puller_key' ); ?>
				<input type="hidden" name="wp_git_puller_key" value="1">
				<button type="submit" class="button button-primary"
					<?php disabled( empty( $repo_url ) || empty( $path ), true, true ); ?>>
					<?php if ( $key_exists ) { esc_html_e( '重新生成专用 SSH 密钥', 'wp-git-puller' ); } else { esc_html_e( '生成专用 SSH 密钥', 'wp-git-puller' ); } ?>
				</button>
			</form>
		</div>

		<div class="wp-git-puller-step wp-git-puller-card">
			<h2>
				<span class="wp-git-puller-step-no">3</span>
				<?php esc_html_e( '连通性测试 / 初始化校验', 'wp-git-puller' ); ?>
				<?php if ( $connected ) : ?>
					<span class="wp-git-puller-status-badge wp-git-puller-status-ok wp-git-puller-card-badge"><?php esc_html_e( '已通过', 'wp-git-puller' ); ?></span>
				<?php else : ?>
					<span class="wp-git-puller-status-badge wp-git-puller-status-off wp-git-puller-card-badge"><?php esc_html_e( '未通过', 'wp-git-puller' ); ?></span>
				<?php endif; ?>
			</h2>
			<p class="wp-git-puller-card-desc">
				<?php if ( $connected ) : ?>
					<?php esc_html_e( '版本同步功能已解锁。', 'wp-git-puller' ); ?>
				<?php else : ?>
					<?php esc_html_e( '版本同步功能仍锁定。', 'wp-git-puller' ); ?>
				<?php endif; ?>
			</p>
			<p class="description wp-git-puller-card-desc">
				<?php esc_html_e( '通过专用密钥测试 GitHub 连通性，自动初始化本地仓库、配置 origin、拉取远程分支并设置上游跟踪。', 'wp-git-puller' ); ?>
			</p>
			<form method="post" class="wp-git-puller-card-action">
				<?php wp_nonce_field( 'wp_git_puller_test' ); ?>
				<input type="hidden" name="wp_git_puller_test" value="1">
				<button type="submit" class="button button-primary" <?php disabled( ! $key_exists || empty( $repo_url ), true, true ); ?>>
					<?php esc_html_e( '连通性测试 / 初始化校验', 'wp-git-puller' ); ?>
				</button>
			</form>
		</div>

	</div>

	<div class="wp-git-puller-card wp-git-puller-self-update-card" id="wp-git-puller-self-update">
		<h2><?php esc_html_e( '插件自身更新', 'wp-git-puller' ); ?></h2>
		<p class="description">
			<?php esc_html_e( '该功能只更新插件自身目录，不改变站点代码同步的默认功能。请选择国内或海外环境，仓库地址会自动切换。', 'wp-git-puller' ); ?>
		</p>

		<form method="post" class="wp-git-puller-card-action">
			<?php wp_nonce_field( 'wp_git_puller_self_channel' ); ?>
			<input type="hidden" name="wp_git_puller_self_channel" value="1">
			<div class="wp-git-puller-field">
				<label><?php esc_html_e( '更新环境', 'wp-git-puller' ); ?></label>
				<div class="wp-git-puller-channel-options">
					<label><input type="radio" name="self_channel" value="gitee" data-repo="<?php echo esc_attr( WP_Git_Puller::SELF_REPO_GITEE ); ?>" <?php checked( $self_channel, 'gitee' ); ?>> <?php esc_html_e( '国内（Gitee）', 'wp-git-puller' ); ?></label>
					<label><input type="radio" name="self_channel" value="github" data-repo="<?php echo esc_attr( WP_Git_Puller::SELF_REPO_GITHUB ); ?>" <?php checked( $self_channel, 'github' ); ?>> <?php esc_html_e( '海外（GitHub）', 'wp-git-puller' ); ?></label>
				</div>
			</div>
			<div class="wp-git-puller-field">
				<label for="wp_git_puller_self_repo_url"><?php esc_html_e( '仓库地址（自动切换，只读）', 'wp-git-puller' ); ?></label>
				<input type="text" id="wp_git_puller_self_repo_url" value="<?php echo esc_attr( $self_repo_url ); ?>" class="regular-text code wp-git-puller-input" readonly>
			</div>
			<?php submit_button( __( '保存更新环境', 'wp-git-puller' ), 'primary', 'submit', false ); ?>
		</form>

		<div class="wp-git-puller-self-block">
			<h3><?php esc_html_e( '插件更新专用密钥', 'wp-git-puller' ); ?></h3>
			<?php if ( $self_key_exists ) : ?>
				<div class="wp-git-puller-field">
					<label><?php esc_html_e( '公钥（复制到所选渠道仓库的部署密钥）', 'wp-git-puller' ); ?></label>
					<div class="wp-git-puller-copy-row">
						<input type="text" id="wp_git_puller_self_public_key" class="wp-git-puller-key-box code" value="<?php echo esc_attr( $self_pub_key ); ?>" readonly>
						<button type="button" class="button" data-copy-target="wp_git_puller_self_public_key">
							<?php esc_html_e( '一键复制公钥', 'wp-git-puller' ); ?>
						</button>
					</div>
					<p class="wp-git-puller-key-path">
						<?php esc_html_e( '私钥路径：', 'wp-git-puller' ); ?>
						<code><?php echo esc_html( $self_key_path ); ?></code>
					</p>
				</div>
			<?php endif; ?>
			<p class="description">
				<?php esc_html_e( '请把公钥添加到国内或海外仓库的部署密钥（只读权限）。切换环境后需要重新复制公钥并重新初始化。', 'wp-git-puller' ); ?>
			</p>
			<form method="post" class="wp-git-puller-card-action">
				<?php wp_nonce_field( 'wp_git_puller_self_key' ); ?>
				<input type="hidden" name="wp_git_puller_self_key" value="1">
				<button type="submit" class="button">
					<?php esc_html_e( '生成/重新生成插件更新密钥', 'wp-git-puller' ); ?>
				</button>
			</form>
		</div>

		<div class="wp-git-puller-self-block">
			<h3><?php esc_html_e( '初始化与更新', 'wp-git-puller' ); ?></h3>
			<p class="description">
				<?php if ( $self_connected ) : ?>
					<?php esc_html_e( '插件自身更新已解锁。', 'wp-git-puller' ); ?>
				<?php else : ?>
					<?php esc_html_e( '插件自身更新尚未初始化。', 'wp-git-puller' ); ?>
				<?php endif; ?>
			</p>
			<form method="post" class="wp-git-puller-card-action">
				<?php wp_nonce_field( 'wp_git_puller_self_test' ); ?>
				<input type="hidden" name="wp_git_puller_self_test" value="1">
				<button type="submit" class="button button-primary" <?php disabled( ! $self_key_exists, true, true ); ?>>
					<?php esc_html_e( '测试并初始化插件更新', 'wp-git-puller' ); ?>
				</button>
			</form>
			<form method="post" class="wp-git-puller-card-action">
				<?php wp_nonce_field( 'wp_git_puller_self_action' ); ?>
				<div class="wp-git-puller-buttons">
					<button type="submit" name="wp_git_puller_self_action" value="self_fetch" class="button" <?php disabled( ! $self_connected, true, true ); ?>>
						<?php esc_html_e( '刷新插件更新版本', 'wp-git-puller' ); ?>
					</button>
					<button type="submit" name="wp_git_puller_self_action" value="self_pull" class="button button-primary" <?php disabled( ! $self_connected, true, true ); ?>>
						<?php esc_html_e( '拉取插件自身更新', 'wp-git-puller' ); ?>
					</button>
					<button type="submit" name="wp_git_puller_self_action" value="self_force_pull" class="button wp-git-puller-button-danger" data-confirm="<?php echo esc_attr__( '警告：该操作会执行 git reset --hard @{u}，丢弃插件目录内 Git 跟踪文件的本地改动。确定继续吗？', 'wp-git-puller' ); ?>" <?php disabled( ! $self_connected, true, true ); ?>>
						<?php esc_html_e( '强制同步插件', 'wp-git-puller' ); ?>
					</button>
				</div>
			</form>
		</div>
	</div>

	<div class="wp-git-puller-card wp-git-puller-log-card">
		<h2><?php esc_html_e( '命令输出日志', 'wp-git-puller' ); ?></h2>
		<textarea class="wp-git-puller-log" rows="6" readonly><?php echo esc_textarea( $log ? $log : __( '暂无命令执行记录。', 'wp-git-puller' ) ); ?></textarea>
	</div>

	<p>
		<a href="<?php echo esc_url( admin_url( 'index.php' ) ); ?>">
			<?php esc_html_e( '返回仪表盘', 'wp-git-puller' ); ?>
		</a>
	</p>
</div>
