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

	<p class="wpgp-init-intro">
		<?php esc_html_e( '按顺序完成三步初始化：配置项目信息 → 生成专用密钥 → 添加 Deploy key 并测试连通性。完成后，版本对比、拉取与回滚功能才会解锁。', 'wp-git-puller' ); ?>
	</p>

	<div class="wpgp-init-grid">

		<div class="wpgp-step wpgp-card">
			<h2>
				<span class="wpgp-step-no">1</span>
				<?php esc_html_e( '配置项目信息', 'wp-git-puller' ); ?>
				<?php if ( '' !== $repo_url && ! empty( $path ) ) : ?>
					<span class="wpgp-status-badge wpgp-status-ok wpgp-card-badge"><?php esc_html_e( '已填写', 'wp-git-puller' ); ?></span>
				<?php else : ?>
					<span class="wpgp-status-badge wpgp-status-off wpgp-card-badge"><?php esc_html_e( '未填写', 'wp-git-puller' ); ?></span>
				<?php endif; ?>
			</h2>
			<form method="post" class="wpgp-card-action">
				<?php wp_nonce_field( 'wp_git_puller_settings' ); ?>
				<input type="hidden" name="wp_git_puller_settings" value="1">
				<div class="wpgp-field">
					<label><?php esc_html_e( '默认更新渠道', 'wp-git-puller' ); ?></label>
					<div class="wpgp-channel-options">
						<label><input type="radio" name="channel" value="gitee" <?php checked( $channel, 'gitee' ); ?>> <?php esc_html_e( 'Gitee 主仓（国内推荐）', 'wp-git-puller' ); ?></label>
						<label><input type="radio" name="channel" value="github" <?php checked( $channel, 'github' ); ?>> <?php esc_html_e( 'GitHub 镜像（海外推荐）', 'wp-git-puller' ); ?></label>
					</div>
					<p class="description"><?php esc_html_e( '仪表盘可随时切换渠道；切换后需先“测试并初始化当前渠道”。', 'wp-git-puller' ); ?></p>
				</div>
				<div class="wpgp-field">
					<label for="wp_git_puller_gitee_repo_url"><?php esc_html_e( 'Gitee 主仓地址（SSH）', 'wp-git-puller' ); ?></label>
					<input type="text" id="wp_git_puller_gitee_repo_url" name="gitee_repo_url" value="<?php echo esc_attr( $gitee_repo_url ); ?>" class="regular-text code wpgp-input" placeholder="git@gitee.com:lkdeer/WP-Git-Puller.git">
				</div>
				<div class="wpgp-field">
					<label for="wp_git_puller_github_repo_url"><?php esc_html_e( 'GitHub 镜像地址（SSH）', 'wp-git-puller' ); ?></label>
					<input type="text" id="wp_git_puller_github_repo_url" name="github_repo_url" value="<?php echo esc_attr( $github_repo_url ); ?>" class="regular-text code wpgp-input" placeholder="git@github.com:lkdeer/WP-Git-Puller.git">
					<p class="description"><?php esc_html_e( '镜像仓库由主仓自动同步；这里填写只读部署密钥对应的 SSH 地址。', 'wp-git-puller' ); ?></p>
				</div>
				<div class="wpgp-field">
					<label for="wp_git_puller_local_path"><?php esc_html_e( '项目本地 Git 仓库目录', 'wp-git-puller' ); ?></label>
					<input type="text" id="wp_git_puller_local_path" name="local_path" value="<?php echo esc_attr( $path ); ?>" class="regular-text code wpgp-input" placeholder="<?php echo esc_attr( ABSPATH ); ?>">
					<p class="description"><?php esc_html_e( '站点项目根目录绝对路径，需在 open_basedir 允许范围内。留空时用 ABSPATH。', 'wp-git-puller' ); ?></p>
				</div>
				<div class="wpgp-field wpgp-field-checkbox">
					<label for="wp_git_puller_show_dashboard">
						<input type="checkbox" id="wp_git_puller_show_dashboard" name="show_dashboard" value="1" <?php checked( $show_dashboard ); ?>>
						<?php esc_html_e( '在仪表盘显示同步小工具', 'wp-git-puller' ); ?>
					</label>
				</div>
				<?php submit_button( __( '保存配置', 'wp-git-puller' ), 'primary', 'submit', false ); ?>
			</form>
		</div>

		<div class="wpgp-step wpgp-card">
			<h2>
				<span class="wpgp-step-no">2</span>
				<?php esc_html_e( '生成专用 SSH 密钥', 'wp-git-puller' ); ?>
				<?php if ( $key_exists ) : ?>
					<span class="wpgp-status-badge wpgp-status-ok wpgp-card-badge"><?php esc_html_e( '已生成', 'wp-git-puller' ); ?></span>
				<?php else : ?>
					<span class="wpgp-status-badge wpgp-status-off wpgp-card-badge"><?php esc_html_e( '未生成', 'wp-git-puller' ); ?></span>
				<?php endif; ?>
			</h2>
			<p class="description wpgp-card-desc">
				<?php esc_html_e( '密钥只在当前项目目录生成，不覆盖服务器 ~/.ssh 全局密钥，私钥不会显示在网页上。', 'wp-git-puller' ); ?>
			</p>

			<?php if ( $key_exists ) : ?>
				<div class="wpgp-field">
					<label><?php esc_html_e( '公钥（复制到仓库部署密钥）', 'wp-git-puller' ); ?></label>
					<div class="wpgp-copy-row">
						<input type="text" id="wp_git_puller_public_key" class="wpgp-key-box code" value="<?php echo esc_attr( $pub_key ); ?>" readonly>
						<button type="button" class="button" data-copy-target="wp_git_puller_public_key">
							<?php esc_html_e( '一键复制公钥', 'wp-git-puller' ); ?>
						</button>
					</div>
					<p class="wpgp-key-path">
						<?php esc_html_e( '私钥路径：', 'wp-git-puller' ); ?>
						<code><?php echo esc_html( $key_path ); ?></code>
					</p>
				</div>
			<?php endif; ?>

			<?php if ( $key_exists ) : ?>
				<p class="description wpgp-card-desc">
					<?php esc_html_e( '每次点击都会生成全新密钥，公钥会变化。生成后请复制最新公钥替换远程仓库上的旧部署密钥。', 'wp-git-puller' ); ?>
				</p>
			<?php endif; ?>

			<div class="notice notice-info wpgp-inline-notice">
				<p>
					<?php esc_html_e( '请把同一公钥分别添加到 Gitee 主仓与 GitHub 镜像仓库的部署密钥（Gitee：仓库 → 管理 → 部署公钥；GitHub：Settings → Deploy keys），标题可填 wp-git-puller，并务必勾选 Read only（只读权限）。', 'wp-git-puller' ); ?>
				</p>
			</div>

			<form method="post" class="wpgp-key-form wpgp-card-action">
				<?php wp_nonce_field( 'wp_git_puller_key' ); ?>
				<input type="hidden" name="wp_git_puller_key" value="1">
				<button type="submit" class="button button-primary"
					<?php disabled( empty( $repo_url ) || empty( $path ), true, true ); ?>>
					<?php if ( $key_exists ) { esc_html_e( '重新生成专用 SSH 密钥', 'wp-git-puller' ); } else { esc_html_e( '生成专用 SSH 密钥', 'wp-git-puller' ); } ?>
				</button>
			</form>
		</div>

		<div class="wpgp-step wpgp-card">
			<h2>
				<span class="wpgp-step-no">3</span>
				<?php esc_html_e( '连通性测试 / 初始化校验', 'wp-git-puller' ); ?>
				<?php if ( $connected ) : ?>
					<span class="wpgp-status-badge wpgp-status-ok wpgp-card-badge"><?php esc_html_e( '已通过', 'wp-git-puller' ); ?></span>
				<?php else : ?>
					<span class="wpgp-status-badge wpgp-status-off wpgp-card-badge"><?php esc_html_e( '未通过', 'wp-git-puller' ); ?></span>
				<?php endif; ?>
			</h2>
			<p class="wpgp-card-desc">
				<?php if ( $connected ) : ?>
					<?php esc_html_e( '版本同步功能已解锁。', 'wp-git-puller' ); ?>
				<?php else : ?>
					<?php esc_html_e( '版本同步功能仍锁定。', 'wp-git-puller' ); ?>
				<?php endif; ?>
			</p>
			<p class="description wpgp-card-desc">
				<?php esc_html_e( '通过专用密钥测试当前渠道的连通性，自动初始化本地仓库、配置 origin 到该渠道、拉取远程分支并设置上游跟踪。', 'wp-git-puller' ); ?>
			</p>
			<form method="post" class="wpgp-card-action">
				<?php wp_nonce_field( 'wp_git_puller_test' ); ?>
				<input type="hidden" name="wp_git_puller_test" value="1">
				<input type="hidden" name="channel" value="<?php echo esc_attr( $channel ); ?>">
				<button type="submit" class="button button-primary" <?php disabled( ! $key_exists || '' === $repo_url, true, true ); ?>>
					<?php esc_html_e( '测试并初始化当前渠道', 'wp-git-puller' ); ?>
				</button>
			</form>
		</div>

	</div>

	<div class="wpgp-card wpgp-log-card">
		<h2><?php esc_html_e( '命令输出日志', 'wp-git-puller' ); ?></h2>
		<textarea class="wp-git-puller-log" rows="6" readonly><?php echo esc_textarea( $log ? $log : __( '暂无命令执行记录。', 'wp-git-puller' ) ); ?></textarea>
	</div>

	<p>
		<a href="<?php echo esc_url( admin_url( 'index.php' ) ); ?>">
			<?php esc_html_e( '返回仪表盘', 'wp-git-puller' ); ?>
		</a>
	</p>
</div>
