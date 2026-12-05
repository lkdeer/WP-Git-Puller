<?php
/**
 * Dashboard widget / panel view.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wp-git-puller wp-git-puller-widget">
	<?php if ( $notice ) : ?>
		<div class="notice notice-<?php echo esc_attr( $notice['type'] ); ?> is-dismissible">
			<p><?php echo esc_html( $notice['message'] ); ?></p>
		</div>
	<?php endif; ?>

	<?php if ( ! empty( $data['error'] ) ) : ?>
		<div class="notice notice-warning">
			<p><?php echo esc_html( $data['error'] ); ?></p>
			<p>
				<a href="<?php echo esc_url( admin_url( 'options-general.php?page=' . WP_Git_Puller::SETTINGS_SLUG ) ); ?>">
					<?php esc_html_e( '前往初始化配置', 'wp-git-puller' ); ?>
				</a>
			</p>
		</div>
	<?php endif; ?>

	<p class="wpgp-widget-intro">
		<?php esc_html_e( '拉取使用', 'wp-git-puller' ); ?>
		<code>git pull --ff-only</code>
		<?php esc_html_e( '；禁止上传代码到远程仓库。回滚使用', 'wp-git-puller' ); ?>
		<code>git reset --hard</code>
		<?php esc_html_e( '，仅影响已跟踪源码，不会处理 .gitignore 中的敏感文件和上传目录。', 'wp-git-puller' ); ?>
		<a class="wpgp-widget-settings button button-danger" href="<?php echo esc_url( admin_url( 'options-general.php?page=' . WP_Git_Puller::SETTINGS_SLUG ) ); ?>">
			<?php esc_html_e( '初始化配置', 'wp-git-puller' ); ?>
		</a>
	</p>

	<div class="wpgp-row">
		<span class="wpgp-row-label"><?php esc_html_e( '服务器本地版本', 'wp-git-puller' ); ?></span>
		<span class="wpgp-row-value">
			<?php if ( $data['local'] ) : ?>
				<code class="wpgp-hash" title="<?php echo esc_attr( $data['local']['hash'] ); ?>"><?php echo esc_html( substr( $data['local']['hash'], 0, 7 ) ); ?></code>
				<span class="wpgp-sep">·</span>
				<span><?php echo esc_html( $data['local']['time_formatted'] ); ?></span>
			<?php else : ?>
				<span class="wpgp-muted"><?php esc_html_e( '未获取', 'wp-git-puller' ); ?></span>
			<?php endif; ?>
		</span>
	</div>

	<div class="wpgp-row">
		<span class="wpgp-row-label"><?php esc_html_e( '远程仓库版本', 'wp-git-puller' ); ?></span>
		<span class="wpgp-row-value">
			<?php if ( $data['remote'] ) : ?>
				<code class="wpgp-hash" title="<?php echo esc_attr( $data['remote']['hash'] ); ?>"><?php echo esc_html( substr( $data['remote']['hash'], 0, 7 ) ); ?></code>
				<span class="wpgp-sep">·</span>
				<span><?php echo esc_html( $data['remote']['time_formatted'] ); ?></span>
			<?php else : ?>
				<span class="wpgp-muted"><?php esc_html_e( '未获取', 'wp-git-puller' ); ?></span>
			<?php endif; ?>
		</span>
	</div>

	<div class="wpgp-row">
		<span class="wpgp-row-label"><?php esc_html_e( '同步状态', 'wp-git-puller' ); ?></span>
		<div class="wpgp-row-value wpgp-status-cell">
			<?php if ( $data['counts'] ) : ?>
				<?php $this->render_status_notice( $data['counts'] ); ?>
			<?php else : ?>
				<span class="wpgp-muted"><?php esc_html_e( '未获取', 'wp-git-puller' ); ?></span>
			<?php endif; ?>
		</div>
	</div>

	<div class="wpgp-row">
		<span class="wpgp-row-label"><?php esc_html_e( '当前渠道', 'wp-git-puller' ); ?></span>
		<span class="wpgp-row-value">
			<strong><?php echo esc_html( $data['channels'][ $data['channel'] ] ); ?></strong>
			<span class="wpgp-sep">·</span>
			<code><?php echo esc_html( $data['repo_url'] ); ?></code>
		</span>
	</div>

	<form method="post" class="wp-git-puller-form">
		<div class="wpgp-row">
			<span class="wpgp-row-label"><?php esc_html_e( '更新渠道', 'wp-git-puller' ); ?></span>
			<span class="wpgp-row-value">
				<select name="channel" id="wp_git_puller_channel" class="wpgp-channel-select">
					<?php foreach ( $data['channels'] as $slug => $label ) : ?>
						<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $data['channel'], $slug ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
				<span class="description"><?php esc_html_e( '选择后点击“测试并初始化当前渠道”，再执行拉取。', 'wp-git-puller' ); ?></span>
			</span>
		</div>

		<?php wp_nonce_field( 'wp_git_puller_action' ); ?>

		<div class="wpgp-row">
			<span class="wpgp-row-label"><?php esc_html_e( '操作', 'wp-git-puller' ); ?></span>
			<span class="wpgp-row-value wpgp-buttons">
				<button type="submit" name="wp_git_puller_action" value="test_remote" class="button button-primary" <?php disabled( '' === $data['repo_url'], true, true ); ?>>
					<?php esc_html_e( '测试并初始化当前渠道', 'wp-git-puller' ); ?>
				</button>
				<button type="submit" name="wp_git_puller_action" value="fetch" class="button" <?php disabled( ! $data['connected'] || ! $data['git_ready'], true, true ); ?>>
					<?php esc_html_e( '刷新版本号', 'wp-git-puller' ); ?>
				</button>
				<button type="submit" name="wp_git_puller_action" value="confirm" class="button button-danger" data-confirm="<?php echo esc_attr__( '确定当前服务器版本运行正常吗？确认后该版本将加入可回滚列表。', 'wp-git-puller' ); ?>" <?php disabled( ! $data['connected'] || ! $data['git_ready'] || empty( $data['local'] ), true, true ); ?>>
					<?php esc_html_e( '确认版本运行正常', 'wp-git-puller' ); ?>
				</button>
				<button type="submit" name="wp_git_puller_action" value="pull" class="button button-primary" <?php disabled( ! $data['connected'] || ! $data['git_ready'], true, true ); ?>>
					<?php esc_html_e( '拉取远程仓库代码更新服务器', 'wp-git-puller' ); ?>
				</button>
				<button type="submit" name="wp_git_puller_action" value="force_pull" class="button" data-confirm="<?php echo esc_attr__( '警告：该操作会先执行 git reset --hard HEAD，丢弃所有 Git 跟踪文件的本地未提交改动，再执行 git pull --ff-only。确定继续吗？', 'wp-git-puller' ); ?>" <?php disabled( ! $data['connected'] || ! $data['git_ready'], true, true ); ?>>
					<?php esc_html_e( '丢弃本地改动后重新拉取', 'wp-git-puller' ); ?>
				</button>
			</span>
		</div>

		<div class="wpgp-row wpgp-row-rollback">
			<span class="wpgp-row-label"><?php esc_html_e( '可回滚版本（已确认）', 'wp-git-puller' ); ?></span>
			<span class="wpgp-row-value">
				<select name="commit" id="wp_git_puller_commit" <?php disabled( ! $data['connected'] || ! $data['git_ready'] || empty( $data['confirmed'] ), true, true ); ?>>
					<?php if ( empty( $data['confirmed'] ) ) : ?>
						<option value=""><?php esc_html_e( '暂无已确认版本', 'wp-git-puller' ); ?></option>
					<?php else : ?>
						<?php foreach ( $data['confirmed'] as $hash => $item ) : ?>
							<option value="<?php echo esc_attr( $hash ); ?>">
								<?php echo esc_html( substr( $hash, 0, 7 ) ); ?>
								— <?php echo esc_html( $item['time_formatted'] ); ?>
								— <?php echo esc_html( $item['subject'] ); ?>
							</option>
						<?php endforeach; ?>
					<?php endif; ?>
				</select>
				<button type="submit" name="wp_git_puller_action" value="rollback" class="button" data-confirm="<?php echo esc_attr__( '警告：git reset --hard 会丢弃本地未提交改动，且无法撤销。确定继续吗？', 'wp-git-puller' ); ?>" <?php disabled( ! $data['connected'] || ! $data['git_ready'] || empty( $data['confirmed'] ), true, true ); ?>>
					<?php esc_html_e( '回滚到所选版本', 'wp-git-puller' ); ?>
				</button>
			</span>
		</div>
	</form>

	<div class="wpgp-log-box">
		<div class="wpgp-log-title"><?php esc_html_e( '命令输出日志', 'wp-git-puller' ); ?></div>
		<textarea class="wp-git-puller-log" rows="8" readonly><?php echo esc_textarea( $log ? $log : __( '暂无命令执行记录。', 'wp-git-puller' ) ); ?></textarea>
	</div>
</div>
