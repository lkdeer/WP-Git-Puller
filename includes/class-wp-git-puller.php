<?php
/**
 * Plugin core class.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WP_Git_Puller {

	const CAPABILITY     = 'manage_options';
	const SETTINGS_SLUG  = 'wp-git-puller-settings';
	const WIDGET_ID      = 'wp_git_puller_dashboard';

	const OPTION_REPO      = 'wp_git_puller_repo_url';
	const OPTION_PATH      = 'wp_git_puller_local_path';
	const OPTION_CONFIRMED = 'wp_git_puller_confirmed';
	const OPTION_SHOW      = 'wp_git_puller_show_dashboard';
	const OPTION_CONNECTION     = 'wp_git_puller_connection';
	const SELF_REPO_GITEE      = 'git@gitee.com:lkdeer/WP-Git-Puller.git';
	const SELF_REPO_GITHUB     = 'git@github.com:lkdeer/WP-Git-Puller.git';
	const OPTION_SELF_CHANNEL  = 'wp_git_puller_self_channel';
	const OPTION_SELF_CONNECTION = 'wp_git_puller_self_connection';

	/**
	 * @var WP_Git_Puller|null
	 */
	private static $instance = null;

	/**
	 * @return WP_Git_Puller
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public static function activate() {
		add_option( self::OPTION_REPO, '' );
		add_option( self::OPTION_PATH, ABSPATH );
		add_option( self::OPTION_CONFIRMED, array() );
		add_option( self::OPTION_SHOW, '1' );
		add_option( self::OPTION_CONNECTION, '' );
		add_option( self::OPTION_SELF_CHANNEL, 'gitee' );
		add_option( self::OPTION_SELF_CONNECTION, '' );
	}

	public static function deactivate() {
		// Intentionally empty.
	}

	public static function uninstall() {
		delete_option( self::OPTION_REPO );
		delete_option( self::OPTION_PATH );
		delete_option( self::OPTION_CONFIRMED );
		delete_option( self::OPTION_SHOW );
		delete_option( self::OPTION_CONNECTION );
		delete_option( self::OPTION_SELF_CHANNEL );
		delete_option( self::OPTION_SELF_CONNECTION );
	}

	private function __construct() {
		add_action( 'admin_menu', array( $this, 'add_menus' ) );
		add_action( 'wp_dashboard_setup', array( $this, 'register_dashboard_widget' ) );
		add_action( 'admin_init', array( $this, 'handle_actions' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WP_GIT_PULLER_PLUGIN_FILE ), array( $this, 'add_action_links' ) );
	}

	/* -----------------------------------------------------------------
	 * Admin surfaces
	 * ---------------------------------------------------------------- */

	public function add_menus() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		add_options_page(
			__( 'Git 同步初始化配置', 'wp-git-puller' ),
			__( 'Git 同步初始化配置', 'wp-git-puller' ),
			self::CAPABILITY,
			self::SETTINGS_SLUG,
			array( $this, 'render_settings' )
		);

		remove_submenu_page( 'options-general.php', self::SETTINGS_SLUG );
	}

	public function add_action_links( $links ) {
		$settings_link = '<a href="' . esc_url( admin_url( 'options-general.php?page=' . self::SETTINGS_SLUG ) ) . '">' . esc_html__( '初始化配置', 'wp-git-puller' ) . '</a>';
		array_unshift( $links, $settings_link );
		return $links;
	}

	public function register_dashboard_widget() {
		if ( ! current_user_can( self::CAPABILITY ) || ! $this->is_widget_enabled() ) {
			return;
		}

		wp_add_dashboard_widget(
			self::WIDGET_ID,
			__( 'GitHub 代码同步', 'wp-git-puller' ),
			array( $this, 'render_dashboard_widget' )
		);
	}

	public function render_dashboard_widget() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		$data   = $this->get_dashboard_data();
		$notice = $this->get_notice();
		$log    = $this->get_log();

		include WP_GIT_PULLER_PLUGIN_DIR . 'admin/views/dashboard.php';
	}

	public function render_settings() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( '权限不足。', 'wp-git-puller' ), '', array( 'response' => 403 ) );
		}

		$notice         = $this->get_notice();
		$repo_url       = $this->get_repo_url();
		$path           = (string) get_option( self::OPTION_PATH, '' );
		$show_dashboard = $this->is_widget_enabled();
		$key_path       = $this->get_key_path();
		$key_exists     = ( '' !== $key_path && file_exists( $key_path ) );
		$pub_key        = $this->get_public_key();
		$connected      = $this->is_connected();
		$log            = $this->get_log();
		$self_channel   = $this->get_self_channel();
		$self_repo_url  = $this->get_self_repo_url();
		$self_key_path  = $this->get_self_key_path();
		$self_key_exists = ( '' !== $self_key_path && file_exists( $self_key_path ) );
		$self_pub_key   = $this->get_self_public_key();
		$self_connected = $this->is_self_connected();

		include WP_GIT_PULLER_PLUGIN_DIR . 'admin/views/settings.php';
	}

	public function enqueue_assets() {
		global $pagenow;

		$page         = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		$is_plugin    = ( self::SETTINGS_SLUG === $page );
		$is_dashboard = ( 'index.php' === $pagenow );

		if ( ! $is_plugin && ! $is_dashboard ) {
			return;
		}

		wp_enqueue_style(
			'wp-git-puller-admin',
			WP_GIT_PULLER_PLUGIN_URL . 'admin/css/admin.css',
			array(),
			WP_GIT_PULLER_VERSION
		);

		wp_enqueue_script(
			'wp-git-puller-admin',
			WP_GIT_PULLER_PLUGIN_URL . 'admin/js/admin.js',
			array(),
			WP_GIT_PULLER_VERSION,
			true
		);
	}

	/* -----------------------------------------------------------------
	 * Request handling
	 * ---------------------------------------------------------------- */

	public function handle_actions() {
		if ( isset( $_POST['wp_git_puller_self_channel'] ) ) {
			$this->handle_self_channel_save();
			return;
		}

		if ( isset( $_POST['wp_git_puller_self_key'] ) ) {
			$this->handle_self_key_action();
			return;
		}

		if ( isset( $_POST['wp_git_puller_self_test'] ) ) {
			$this->handle_self_test();
			return;
		}

		if ( isset( $_POST['wp_git_puller_self_action'] ) ) {
			$this->handle_self_action();
			return;
		}

		if ( isset( $_POST['wp_git_puller_settings'] ) ) {
			$this->handle_settings_save();
			return;
		}

		if ( isset( $_POST['wp_git_puller_key'] ) ) {
			$this->handle_key_action();
			return;
		}

		if ( isset( $_POST['wp_git_puller_test'] ) ) {
			$this->handle_test();
			return;
		}

		if ( ! isset( $_POST['wp_git_puller_action'] ) ) {
			return;
		}

		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( '权限不足。', 'wp-git-puller' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( 'wp_git_puller_action' );

		$action  = sanitize_key( wp_unslash( $_POST['wp_git_puller_action'] ) );
		$allowed = array( 'test_remote', 'fetch', 'pull', 'force_pull', 'confirm', 'rollback' );

		if ( ! in_array( $action, $allowed, true ) ) {
			$this->set_notice( 'error', __( '无效操作。', 'wp-git-puller' ) );
			$this->redirect_back();
		}

		if ( ! $this->acquire_lock() ) {
			$this->set_notice( 'error', __( '上一个操作仍在执行，请稍后再试。', 'wp-git-puller' ) );
			$this->redirect_back();
		}

		switch ( $action ) {
			case 'test_remote':
				$this->handle_test_remote();
				break;
			case 'fetch':
				$this->handle_fetch();
				break;
			case 'pull':
				$this->handle_pull();
				break;
			case 'force_pull':
				$this->handle_force_pull();
				break;
			case 'confirm':
				$this->handle_confirm();
				break;
			case 'rollback':
				$this->handle_rollback();
				break;
		}

		$this->release_lock();
		$this->redirect_back();
	}

	private function handle_settings_save() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( '权限不足。', 'wp-git-puller' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( 'wp_git_puller_settings' );

		$repo_raw  = isset( $_POST['repo_url'] ) ? sanitize_text_field( wp_unslash( $_POST['repo_url'] ) ) : '';
		$path_raw  = isset( $_POST['local_path'] ) ? sanitize_text_field( wp_unslash( $_POST['local_path'] ) ) : '';
		$show_raw  = isset( $_POST['show_dashboard'] ) ? '1' : '0';

		if ( '' !== $repo_raw && ! preg_match( '#^git@github\.com:[^\s:/]+/[^\s]+\.git$#i', $repo_raw ) ) {
			$this->set_notice( 'error', __( 'GitHub 仓库地址必须是 git@ 开头的 SSH 地址，例如 git@github.com:owner/repo.git。', 'wp-git-puller' ) );
			$this->redirect_back();
		}

		$path = $this->validate_local_path( $path_raw );
		if ( '' === $path ) {
			$this->set_notice( 'error', __( '本地 Git 目录无效：目录不存在或 PHP open_basedir 不允许访问。', 'wp-git-puller' ) );
			$this->redirect_back();
		}

		update_option( self::OPTION_REPO, $repo_raw, false );
		update_option( self::OPTION_PATH, $path, false );
		update_option( self::OPTION_SHOW, $show_raw, false );

		$this->set_notice( 'success', __( '初始化配置已保存。', 'wp-git-puller' ) );
		$this->redirect_back();
	}

	private function handle_key_action() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( '权限不足。', 'wp-git-puller' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( 'wp_git_puller_key' );

		$path = $this->get_local_path();
		if ( '' === $path ) {
			$this->set_notice( 'error', __( '请先设置有效的本地 Git 仓库目录。', 'wp-git-puller' ) );
			$this->redirect_to( self::SETTINGS_SLUG );
		}

		$key = $this->get_key_path();
		$pub = $key . '.pub';
		$dir = dirname( $key );

		if ( ! is_dir( $dir ) ) {
			wp_mkdir_p( $dir );
			@chmod( $dir, 0700 );
		}

		@unlink( $key );
		@unlink( $pub );

		$result = $this->run_process(
			array( 'ssh-keygen', '-t', 'ed25519', '-N', '', '-f', $key ),
			$path
		);

		$this->append_log( $this->format_log_entry( __( '生成专用 SSH 密钥', 'wp-git-puller' ), $result ) );

		if ( 0 !== (int) $result['code'] || ! file_exists( $pub ) ) {
			$this->set_notice( 'error', __( '专用 SSH 密钥生成失败，详情见日志。', 'wp-git-puller' ) );
			$this->redirect_to( self::SETTINGS_SLUG );
		}

		@chmod( $key, 0600 );
		@chmod( $pub, 0644 );
		$this->ensure_ssh_config( $path, $key );

		$this->set_notice( 'success', __( '新专用 SSH 密钥已生成。请复制最新公钥并替换 GitHub 仓库 Deploy keys 中的旧密钥（只读权限），然后重新执行连通性测试。', 'wp-git-puller' ) );
		$this->redirect_to( self::SETTINGS_SLUG );
	}

	private function handle_test() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( '权限不足。', 'wp-git-puller' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( 'wp_git_puller_test' );

		$path = $this->get_local_path();
		$repo = $this->get_repo_url();
		$key  = $this->get_key_path();
		$pub  = $key . '.pub';

		if ( '' === $path || '' === $repo || '' === $key || ! file_exists( $key ) || ! file_exists( $pub ) ) {
			$this->set_notice( 'error', __( '请先完成配置并生成专用 SSH 密钥。', 'wp-git-puller' ) );
			$this->redirect_back();
		}

		$entries = array();
		$run     = function ( $args, $label ) use ( $path, &$entries ) {
			$result    = $this->run_git( $args, $path );
			$entries[] = $this->format_log_entry( $label, $result );
			return $result;
		};

		$check = $run( array( 'rev-parse', '--is-inside-work-tree' ), __( '检查 Git 仓库', 'wp-git-puller' ) );
		if ( 0 !== (int) $check['code'] ) {
			$init = $run( array( 'init' ), __( '初始化 Git 仓库', 'wp-git-puller' ) );
			if ( 0 !== (int) $init['code'] ) {
				$this->append_log( implode( "\n\n", $entries ) );
				$this->set_notice( 'error', __( 'Git 仓库初始化失败，详情见日志。', 'wp-git-puller' ) );
				$this->redirect_back();
			}
		}

		$remote = $run( array( 'remote', 'get-url', 'origin' ), __( '读取 origin 地址', 'wp-git-puller' ) );
		if ( 0 === (int) $remote['code'] ) {
			$remote_set = $run( array( 'remote', 'set-url', 'origin', $repo ), __( '设置 origin 地址', 'wp-git-puller' ) );
		} else {
			$remote_set = $run( array( 'remote', 'add', 'origin', $repo ), __( '添加 origin 远程', 'wp-git-puller' ) );
		}
		if ( 0 !== (int) $remote_set['code'] ) {
			$this->append_log( implode( "\n\n", $entries ) );
			$this->set_notice( 'error', __( 'origin 远程配置失败，详情见日志。', 'wp-git-puller' ) );
			$this->redirect_back();
		}

		$env       = array( 'HOME' => $path, 'USERPROFILE' => $path );
		$test      = $this->run_process( array( 'ssh', '-T', 'git@github.com' ), $path, $env );
		$entries[] = $this->format_log_entry( __( '测试 SSH 连通性', 'wp-git-puller' ), $test );

		$text = strtolower( $test['stdout'] . ' ' . $test['stderr'] );
		if ( false === strpos( $text, 'successfully authenticated' ) ) {
			$this->append_log( implode( "\n\n", $entries ) );
			$message = __( 'SSH 连通性校验失败，请确认公钥已添加到 GitHub 仓库 Deploy keys 并勾选只读权限。', 'wp-git-puller' );
			$hint    = $this->git_error_hint( $test );
			if ( '' !== $hint ) {
				$message .= ' ' . $hint;
			}
			$this->set_notice( 'error', $message );
			$this->redirect_back();
		}

		$fetch = $run( array( 'fetch', 'origin', '--prune' ), __( '拉取远程版本信息', 'wp-git-puller' ) );
		if ( 0 !== (int) $fetch['code'] ) {
			$this->append_log( implode( "\n\n", $entries ) );
			$message = __( 'SSH 连通成功，但拉取远程版本失败。请确认 Deploy key 属于该仓库。', 'wp-git-puller' );
			$hint    = $this->git_error_hint( $fetch );
			if ( '' !== $hint ) {
				$message .= ' ' . $hint;
			}
			$this->set_notice( 'error', $message );
			$this->redirect_back();
		}

		$remote_ref = $this->resolve_remote_ref( $path );
		if ( 'origin/HEAD' === $remote_ref ) {
			$symbolic = $run( array( 'symbolic-ref', '--short', 'refs/remotes/origin/HEAD' ), __( '读取远程默认分支', 'wp-git-puller' ) );
			if ( 0 === (int) $symbolic['code'] ) {
				$candidate = trim( $symbolic['stdout'] );
				if ( preg_match( '#^origin/[A-Za-z0-9._/-]+$#', $candidate ) ) {
					$remote_ref = $candidate;
				}
			}
		}

		if ( '' === $remote_ref || ! preg_match( '#^origin/[A-Za-z0-9._/-]+$#', $remote_ref ) ) {
			$this->append_log( implode( "\n\n", $entries ) );
			$this->set_notice( 'warning', __( '远程仓库连接成功，但未找到默认分支。请确认仓库不是空仓库。', 'wp-git-puller' ) );
			$this->redirect_back();
		}

		$head = $run( array( 'rev-parse', '--verify', 'HEAD' ), __( '检查本地提交', 'wp-git-puller' ) );
		if ( 0 !== (int) $head['code'] ) {
			$sync = $run( array( 'reset', '--mixed', $remote_ref ), __( '对齐到远程版本（保留工作区文件）', 'wp-git-puller' ) );
			if ( 0 !== (int) $sync['code'] ) {
				$this->append_log( implode( "\n\n", $entries ) );
				$this->set_notice( 'error', __( '对齐到远程版本失败，详情见日志。', 'wp-git-puller' ) );
				$this->redirect_back();
			}
		}

		$current = $run( array( 'rev-parse', '--abbrev-ref', 'HEAD' ), __( '读取当前分支', 'wp-git-puller' ) );
		if ( 0 === (int) $current['code'] ) {
			$branch = trim( $current['stdout'] );
			if ( '' !== $branch && 'HEAD' !== $branch && preg_match( '/^[A-Za-z0-9._\/-]+$/', $branch ) ) {
				$upstream = $run( array( 'branch', '--set-upstream-to=' . $remote_ref, $branch ), __( '设置上游分支', 'wp-git-puller' ) );
				if ( 0 !== (int) $upstream['code'] ) {
					$this->append_log( implode( "\n\n", $entries ) );
					$this->set_notice( 'error', __( '上游分支设置失败，git pull --ff-only 将无法使用。详情见日志。', 'wp-git-puller' ) );
					$this->redirect_back();
				}
			}
		}

		$this->append_log( implode( "\n\n", $entries ) );
		update_option( self::OPTION_CONNECTION, $this->connection_signature(), false );
		$this->set_notice( 'success', __( '初始化校验通过：SSH、origin、远程分支与上游跟踪已就绪，版本同步功能已解锁。', 'wp-git-puller' ) );
		$this->redirect_back();
	}

	private function handle_test_remote() {
		if ( ! $this->is_connected() ) {
			$this->set_notice( 'error', __( '请先完成初始化配置与 SSH 连通性测试。', 'wp-git-puller' ) );
			return;
		}

		$path = $this->get_local_path();
		if ( '' === $path ) {
			$this->set_notice( 'error', __( '请先设置有效的本地 Git 仓库目录。', 'wp-git-puller' ) );
			return;
		}

		$result = $this->run_git( array( 'ls-remote', '--heads', 'origin' ), $path );
		$this->append_log( $this->format_log_entry( __( '测试远程连接', 'wp-git-puller' ), $result ) );

		if ( 0 === (int) $result['code'] ) {
			$lines = trim( $result['stdout'] );
			$count = '' === $lines ? 0 : substr_count( $lines, "\n" ) + 1;
			$this->set_notice(
				'success',
				sprintf(
					/* translators: %d: number of branches */
					_n( '远程连接正常，读取到 %d 个分支。', '远程连接正常，读取到 %d 个分支。', $count, 'wp-git-puller' ),
					$count
				)
			);
			return;
		}

		$message = __( '远程连接失败，详情见日志。', 'wp-git-puller' );
		$hint    = $this->git_error_hint( $result );
		if ( '' !== $hint ) {
			$message .= ' ' . $hint;
		}
		$this->set_notice( 'error', $message );
	}

	private function handle_fetch() {
		$this->execute_fixed(
			array( 'fetch', 'origin', '--prune' ),
			__( '刷新版本号', 'wp-git-puller' ),
			__( '版本号已刷新。', 'wp-git-puller' )
		);
	}

	private function handle_pull() {
		$this->execute_fixed(
			array( 'pull', '--ff-only' ),
			__( '拉取 GitHub 更新', 'wp-git-puller' ),
			__( '代码已更新到最新版本。', 'wp-git-puller' )
		);
	}

	private function handle_force_pull() {
		if ( ! $this->is_connected() ) {
			$this->set_notice( 'error', __( '请先完成初始化配置与 SSH 连通性测试。', 'wp-git-puller' ) );
			return;
		}

		$path = $this->get_local_path();
		if ( '' === $path ) {
			$this->set_notice( 'error', __( '配置无效，无法执行同步。', 'wp-git-puller' ) );
			return;
		}

		$discard = $this->run_git( array( 'reset', '--hard', 'HEAD' ), $path );
		$this->append_log( $this->format_log_entry( __( '丢弃本地改动（git reset --hard HEAD）', 'wp-git-puller' ), $discard ) );

		if ( 0 !== (int) $discard['code'] ) {
			$this->set_notice( 'error', __( '丢弃本地改动失败，详情见日志。', 'wp-git-puller' ) );
			return;
		}

		$this->execute_fixed(
			array( 'pull', '--ff-only' ),
			__( '丢弃本地改动后拉取 GitHub 更新', 'wp-git-puller' ),
			__( '已丢弃本地未提交改动并拉取到最新版本。', 'wp-git-puller' )
		);
	}

	private function handle_confirm() {
		$path = $this->get_local_path();
		if ( '' === $path ) {
			$this->set_notice( 'error', __( '配置无效，无法确认版本。', 'wp-git-puller' ) );
			return;
		}

		$head = $this->get_head_info( $path );
		if ( null === $head ) {
			$this->set_notice( 'error', __( '无法读取当前版本。', 'wp-git-puller' ) );
			return;
		}

		$list = $this->get_confirmed();
		$list[ $head['hash'] ] = array(
			'timestamp'    => $head['timestamp'],
			'subject'      => $head['subject'],
			'confirmed_at' => time(),
		);
		update_option( self::OPTION_CONFIRMED, $list, false );

		$this->set_notice(
			'success',
			sprintf(
				/* translators: %s: short commit hash */
				__( '当前版本 %s 已加入可回滚列表。', 'wp-git-puller' ),
				substr( $head['hash'], 0, 12 )
			)
		);
		$this->append_log( '[确认版本] ' . $head['hash'] . ' ' . $head['subject'] );
	}

	private function handle_rollback() {
		$hash = isset( $_POST['commit'] ) ? sanitize_text_field( wp_unslash( $_POST['commit'] ) ) : '';
		$list = $this->get_confirmed();

		if ( ! preg_match( '/^[0-9a-f]{40}$/i', $hash ) || ! isset( $list[ $hash ] ) ) {
			$this->set_notice( 'error', __( '所选版本不在已确认列表中。', 'wp-git-puller' ) );
			return;
		}

		$path = $this->get_local_path();
		if ( '' === $path ) {
			$this->set_notice( 'error', __( '配置无效，无法回滚。', 'wp-git-puller' ) );
			return;
		}

		$check = $this->run_git( array( 'cat-file', '-e', $hash . '^{commit}' ), $path );
		if ( 0 !== (int) $check['code'] ) {
			$this->append_log( $this->format_log_entry( __( '校验回滚版本', 'wp-git-puller' ), $check ) );
			$this->set_notice( 'error', __( '所选版本在本地仓库中不存在。', 'wp-git-puller' ) );
			return;
		}

		$this->execute_fixed(
			array( 'reset', '--hard', $hash ),
			__( '回滚到所选版本', 'wp-git-puller' ),
			sprintf(
				/* translators: %s: short commit hash */
				__( '已回滚到版本 %s。', 'wp-git-puller' ),
				substr( $hash, 0, 12 )
			)
		);
	}


	/* -----------------------------------------------------------------
	 * Plugin self-update
	 * ---------------------------------------------------------------- */

	private function normalize_self_channel( $channel ) {
		$channel = sanitize_key( (string) $channel );
		return in_array( $channel, array( 'gitee', 'github' ), true ) ? $channel : 'gitee';
	}

	private function get_self_channel() {
		return $this->normalize_self_channel( get_option( self::OPTION_SELF_CHANNEL, 'gitee' ) );
	}

	private function get_self_repo_url() {
		return 'github' === $this->get_self_channel() ? self::SELF_REPO_GITHUB : self::SELF_REPO_GITEE;
	}

	private function get_self_repo_host() {
		$repo = $this->get_self_repo_url();
		if ( preg_match( '#^git@([A-Za-z0-9.-]+):#i', $repo, $matches ) ) {
			return strtolower( $matches[1] );
		}
		return '';
	}

	private function get_self_path() {
		$path = realpath( WP_GIT_PULLER_PLUGIN_DIR );
		return false === $path ? '' : trailingslashit( $path );
	}

	private function get_self_key_path() {
		$path = $this->get_self_path();
		if ( '' === $path ) {
			return '';
		}
		return $path . '.ssh' . DIRECTORY_SEPARATOR . 'id_plugin_update';
	}

	private function get_self_public_key() {
		$key = $this->get_self_key_path();
		if ( '' === $key || ! file_exists( $key . '.pub' ) ) {
			return '';
		}
		return trim( (string) file_get_contents( $key . '.pub' ) );
	}

	private function ensure_self_ssh_config( $path, $key ) {
		$dir    = $path . '.ssh';
		$known  = $dir . DIRECTORY_SEPARATOR . 'known_hosts';
		$config = $dir . DIRECTORY_SEPARATOR . 'config';

		if ( ! is_dir( $dir ) ) {
			wp_mkdir_p( $dir );
			@chmod( $dir, 0700 );
		}

		$key_escaped   = str_replace( '"', '\\"', $key );
		$known_escaped = str_replace( '"', '\\"', $known );
		$content = '';

		foreach ( array( 'gitee' => 'gitee.com', 'github' => 'github.com' ) as $channel => $host ) {
			$content .= 'Host wp-git-puller-' . $channel . "\n";
			$content .= '    HostName ' . $host . "\n";
			$content .= "    User git\n";
			$content .= '    IdentityFile "' . $key_escaped . "\"\n";
			$content .= "    IdentitiesOnly yes\n";
			$content .= "    StrictHostKeyChecking accept-new\n";
			$content .= '    UserKnownHostsFile "' . $known_escaped . "\"\n";
			$content .= "\n";
		}

		file_put_contents( $config, $content );
		@chmod( $config, 0600 );
	}

	private function self_git_ssh_env() {
		$key = $this->get_self_key_path();
		if ( '' === $key || ! file_exists( $key ) ) {
			return array();
		}

		$known   = dirname( $key ) . DIRECTORY_SEPARATOR . 'known_hosts';
		$command = 'ssh -i ' . escapeshellarg( $key )
			. ' -o IdentitiesOnly=yes'
			. ' -o StrictHostKeyChecking=accept-new'
			. ' -o UserKnownHostsFile=' . escapeshellarg( $known );

		return array( 'GIT_SSH_COMMAND' => $command );
	}

	private function self_run_git( $args ) {
		return $this->run_git( $args, $this->get_self_path(), $this->self_git_ssh_env() );
	}

	private function self_connection_signature() {
		$path = $this->get_self_path();
		$pub  = $this->get_self_public_key();
		if ( '' === $path || '' === $pub ) {
			return '';
		}
		return md5( $path . '|' . $this->get_self_repo_url() . '|' . md5( $pub ) );
	}

	private function is_self_connected() {
		$signature = $this->self_connection_signature();
		return '' !== $signature && get_option( self::OPTION_SELF_CONNECTION, '' ) === $signature;
	}

	private function handle_self_channel_save() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( '权限不足。', 'wp-git-puller' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'wp_git_puller_self_channel' );

		$channel = isset( $_POST['self_channel'] ) ? sanitize_key( wp_unslash( $_POST['self_channel'] ) ) : '';
		$channel = $this->normalize_self_channel( $channel );
		update_option( self::OPTION_SELF_CHANNEL, $channel, false );

		$this->set_notice( 'success', __( '插件更新渠道已保存，请重新执行插件更新初始化校验。', 'wp-git-puller' ) );
		$this->redirect_to( self::SETTINGS_SLUG );
	}

	private function handle_self_key_action() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( '权限不足。', 'wp-git-puller' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'wp_git_puller_self_key' );

		$path = $this->get_self_path();
		if ( '' === $path ) {
			$this->set_notice( 'error', __( '插件目录无效，无法生成更新密钥。', 'wp-git-puller' ) );
			$this->redirect_to( self::SETTINGS_SLUG );
		}

		$key = $this->get_self_key_path();
		$pub = $key . '.pub';
		$dir = dirname( $key );

		if ( ! is_dir( $dir ) ) {
			wp_mkdir_p( $dir );
			@chmod( $dir, 0700 );
		}

		@unlink( $key );
		@unlink( $pub );

		$result = $this->run_process(
			array( 'ssh-keygen', '-t', 'ed25519', '-N', '', '-f', $key ),
			$path
		);
		$this->append_log( $this->format_log_entry( __( '生成插件自身更新专用 SSH 密钥', 'wp-git-puller' ), $result ) );

		if ( 0 !== (int) $result['code'] || ! file_exists( $pub ) ) {
			$this->set_notice( 'error', __( '插件自身更新密钥生成失败，详情见日志。', 'wp-git-puller' ) );
			$this->redirect_to( self::SETTINGS_SLUG );
		}

		@chmod( $key, 0600 );
		@chmod( $pub, 0644 );
		$this->ensure_self_ssh_config( $path, $key );

		$this->set_notice( 'success', __( '插件更新密钥已生成。请复制公钥并添加到所选渠道仓库的部署密钥，然后执行初始化校验。', 'wp-git-puller' ) );
		$this->redirect_to( self::SETTINGS_SLUG );
	}

	private function handle_self_test() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( '权限不足。', 'wp-git-puller' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'wp_git_puller_self_test' );

		$path = $this->get_self_path();
		$repo = $this->get_self_repo_url();
		$key  = $this->get_self_key_path();
		$pub  = $key . '.pub';

		if ( '' === $path || '' === $repo || ! file_exists( $key ) || ! file_exists( $pub ) ) {
			$this->set_notice( 'error', __( '请先生成插件自身更新密钥。', 'wp-git-puller' ) );
			$this->redirect_to( self::SETTINGS_SLUG );
		}

		$entries = array();
		$run = function ( $args, $label ) use ( &$entries ) {
			$result    = $this->self_run_git( $args );
			$entries[] = $this->format_log_entry( $label, $result );
			return $result;
		};

		$check = $run( array( 'rev-parse', '--is-inside-work-tree' ), __( '检查插件目录 Git 仓库', 'wp-git-puller' ) );
		if ( 0 !== (int) $check['code'] ) {
			$init = $run( array( 'init' ), __( '初始化插件目录 Git 仓库', 'wp-git-puller' ) );
			if ( 0 !== (int) $init['code'] ) {
				$this->append_log( implode( "\n\n", $entries ) );
				$this->set_notice( 'error', __( '插件目录 Git 初始化失败，详情见日志。', 'wp-git-puller' ) );
				$this->redirect_to( self::SETTINGS_SLUG );
			}
		}

		$remote = $run( array( 'remote', 'get-url', 'origin' ), __( '读取插件更新 origin', 'wp-git-puller' ) );
		if ( 0 === (int) $remote['code'] ) {
			$remote_set = $run( array( 'remote', 'set-url', 'origin', $repo ), __( '设置插件更新 origin', 'wp-git-puller' ) );
		} else {
			$remote_set = $run( array( 'remote', 'add', 'origin', $repo ), __( '添加插件更新 origin', 'wp-git-puller' ) );
		}
		if ( 0 !== (int) $remote_set['code'] ) {
			$this->append_log( implode( "\n\n", $entries ) );
			$this->set_notice( 'error', __( '插件更新 origin 配置失败，详情见日志。', 'wp-git-puller' ) );
			$this->redirect_to( self::SETTINGS_SLUG );
		}

		$env = array_merge(
			array( 'HOME' => $path, 'USERPROFILE' => $path ),
			$this->self_git_ssh_env()
		);
		$test = $this->run_process( array( 'ssh', '-T', 'git@' . $this->get_self_repo_host() ), $path, $env );
		$entries[] = $this->format_log_entry( __( '测试插件更新 SSH 连通性', 'wp-git-puller' ), $test );

		$text = strtolower( $test['stdout'] . ' ' . $test['stderr'] );
		if ( false === strpos( $text, 'successfully authenticated' ) ) {
			$this->append_log( implode( "\n\n", $entries ) );
			$this->set_notice( 'error', __( '插件更新 SSH 校验失败，请确认公钥已添加到所选渠道仓库的部署密钥。', 'wp-git-puller' ) );
			$this->redirect_to( self::SETTINGS_SLUG );
		}

		$fetch = $run( array( 'fetch', 'origin', '--prune' ), __( '拉取插件更新版本信息', 'wp-git-puller' ) );
		if ( 0 !== (int) $fetch['code'] ) {
			$this->append_log( implode( "\n\n", $entries ) );
			$this->set_notice( 'error', __( '插件更新仓库连接成功，但拉取版本失败，详情见日志。', 'wp-git-puller' ) );
			$this->redirect_to( self::SETTINGS_SLUG );
		}

		$remote_ref = $this->resolve_remote_ref( $path, $this->self_git_ssh_env() );
		if ( '' === $remote_ref ) {
			$this->append_log( implode( "\n\n", $entries ) );
			$this->set_notice( 'error', __( '未找到插件更新仓库的默认分支。', 'wp-git-puller' ) );
			$this->redirect_to( self::SETTINGS_SLUG );
		}

		$head = $run( array( 'rev-parse', '--verify', 'HEAD' ), __( '检查插件目录本地提交', 'wp-git-puller' ) );
		if ( 0 !== (int) $head['code'] ) {
			$sync = $run( array( 'reset', '--hard', $remote_ref ), __( '对齐插件目录到远程版本', 'wp-git-puller' ) );
			if ( 0 !== (int) $sync['code'] ) {
				$this->append_log( implode( "\n\n", $entries ) );
				$this->set_notice( 'error', __( '插件目录对齐远程版本失败，详情见日志。', 'wp-git-puller' ) );
				$this->redirect_to( self::SETTINGS_SLUG );
			}
		}

		$current = $run( array( 'rev-parse', '--abbrev-ref', 'HEAD' ), __( '读取插件更新分支', 'wp-git-puller' ) );
		if ( 0 === (int) $current['code'] ) {
			$branch = trim( $current['stdout'] );
			if ( '' !== $branch && 'HEAD' !== $branch && preg_match( '/^[A-Za-z0-9._\/-]+$/', $branch ) ) {
				$upstream = $run( array( 'branch', '--set-upstream-to=' . $remote_ref, $branch ), __( '设置插件更新上游分支', 'wp-git-puller' ) );
				if ( 0 !== (int) $upstream['code'] ) {
					$this->append_log( implode( "\n\n", $entries ) );
					$this->set_notice( 'error', __( '插件更新上游分支设置失败，详情见日志。', 'wp-git-puller' ) );
					$this->redirect_to( self::SETTINGS_SLUG );
				}
			}
		}

		$this->append_log( implode( "\n\n", $entries ) );
		update_option( self::OPTION_SELF_CONNECTION, $this->self_connection_signature(), false );
		$this->set_notice( 'success', __( '插件自身更新初始化校验通过，更新功能已解锁。', 'wp-git-puller' ) );
		$this->redirect_to( self::SETTINGS_SLUG );
	}

	private function handle_self_action() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( '权限不足。', 'wp-git-puller' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'wp_git_puller_self_action' );

		$action = isset( $_POST['wp_git_puller_self_action'] ) ? sanitize_key( wp_unslash( $_POST['wp_git_puller_self_action'] ) ) : '';
		if ( ! in_array( $action, array( 'self_fetch', 'self_pull', 'self_force_pull' ), true ) ) {
			$this->set_notice( 'error', __( '无效的插件更新操作。', 'wp-git-puller' ) );
			$this->redirect_to( self::SETTINGS_SLUG );
		}

		if ( ! $this->is_self_connected() ) {
			$this->set_notice( 'error', __( '请先完成插件自身更新初始化校验。', 'wp-git-puller' ) );
			$this->redirect_to( self::SETTINGS_SLUG );
		}

		if ( ! $this->acquire_lock() ) {
			$this->set_notice( 'error', __( '上一个操作仍在执行，请稍后再试。', 'wp-git-puller' ) );
			$this->redirect_to( self::SETTINGS_SLUG );
		}

		$entries = array();
		$run = function ( $args, $label ) use ( &$entries ) {
			$result    = $this->self_run_git( $args );
			$entries[] = $this->format_log_entry( $label, $result );
			return $result;
		};

		if ( 'self_fetch' === $action ) {
			$run( array( 'fetch', 'origin', '--prune' ), __( '刷新插件更新版本', 'wp-git-puller' ) );
			$message = __( '插件更新版本已刷新。', 'wp-git-puller' );
		} elseif ( 'self_pull' === $action ) {
			$run( array( 'pull', '--ff-only' ), __( '拉取插件自身更新', 'wp-git-puller' ) );
			$message = __( '插件已更新到最新版本。', 'wp-git-puller' );
		} else {
			$run( array( 'fetch', 'origin', '--prune' ), __( '刷新插件更新版本', 'wp-git-puller' ) );
			$run( array( 'reset', '--hard', '@{u}' ), __( '强制同步插件到上游版本', 'wp-git-puller' ) );
			$message = __( '插件已强制同步到上游版本。', 'wp-git-puller' );
		}

		$this->append_log( implode( "\n\n", $entries ) );
		$this->set_notice( 'success', $message );
		$this->release_lock();
		$this->redirect_to( self::SETTINGS_SLUG );
	}

	/* -----------------------------------------------------------------
	 * Command helpers
	 * ---------------------------------------------------------------- */

	private function execute_fixed( $args, $label, $success = '' ) {
		if ( ! $this->is_connected() ) {
			$this->set_notice( 'error', __( '请先完成初始化配置与 SSH 连通性测试。', 'wp-git-puller' ) );
			return array( 'code' => -1, 'stdout' => '', 'stderr' => __( '未初始化。', 'wp-git-puller' ), 'command' => '' );
		}

		$path = $this->get_local_path();
		if ( '' === $path ) {
			$this->set_notice( 'error', __( '配置无效，无法执行 Git 命令。', 'wp-git-puller' ) );
			return array( 'code' => -1, 'stdout' => '', 'stderr' => __( '配置无效。', 'wp-git-puller' ), 'command' => '' );
		}

		$result = $this->run_git( $args, $path );
		$this->append_log( $this->format_log_entry( $label, $result ) );

		if ( 0 === (int) $result['code'] ) {
			$this->set_notice( 'success', '' !== $success ? $success : sprintf( __( '%s 执行成功。', 'wp-git-puller' ), $label ) );
			return $result;
		}

		$message = sprintf(
			/* translators: 1: action label, 2: exit code */
			__( '%1$s 执行失败，退出码 %2$d。详情见下方日志。', 'wp-git-puller' ),
			$label,
			(int) $result['code']
		);
		$hint = $this->git_error_hint( $result );
		if ( '' !== $hint ) {
			$message .= ' ' . $hint;
		}
		$this->set_notice( 'error', $message );

		return $result;
	}

	private function git_error_hint( $result ) {
		$text = strtolower( (string) $result['stderr'] . ' ' . (string) $result['stdout'] );

		if ( false !== strpos( $text, 'your local changes to the following files would be overwritten' ) || false !== strpos( $text, 'please commit your changes or stash them before you merge' ) ) {
			return __( '提示：本地存在未提交改动，git pull --ff-only 已中止。若确认这些改动不需要保留，可点击“丢弃本地改动后重新拉取”；该操作会丢弃 Git 跟踪文件中的所有本地未提交改动。', 'wp-git-puller' );
		}

		if ( false !== strpos( $text, 'repository not found' ) ) {
			return __( '提示：GitHub 返回“仓库不存在”。请确认 origin 地址正确，且 Deploy key 属于该仓库。', 'wp-git-puller' );
		}
		if ( false !== strpos( $text, 'permission denied' ) || false !== strpos( $text, 'publickey' ) ) {
			return __( '提示：SSH 密钥未配置或未授权。请确认公钥已添加到 GitHub 仓库 Deploy keys 且勾选只读权限。', 'wp-git-puller' );
		}
		if ( false !== strpos( $text, 'host key verification failed' ) ) {
			return __( '提示：GitHub 主机指纹校验失败，请检查 known_hosts 文件或网络环境。', 'wp-git-puller' );
		}
		if ( false !== strpos( $text, 'could not resolve host' ) || false !== strpos( $text, 'name or service not known' ) ) {
			return __( '提示：服务器无法解析 github.com，请检查 DNS 与网络。', 'wp-git-puller' );
		}
		if ( false !== strpos( $text, 'timed out' ) || false !== strpos( $text, 'connection refused' ) ) {
			return __( '提示：连接 GitHub 超时或被拒绝，请检查服务器网络、代理或防火墙。', 'wp-git-puller' );
		}

		return '';
	}

	private function run_git( $args, $cwd, $extra_env = array() ) {
		$extra = array_merge( $this->git_ssh_env(), $extra_env );
		return $this->run_process( array_merge( array( 'git' ), $args ), $cwd, $extra );
	}

	private function run_process( $command, $cwd, $extra_env = array() ) {
		$descriptor = array(
			0 => array( 'pipe', 'r' ),
			1 => array( 'pipe', 'w' ),
			2 => array( 'pipe', 'w' ),
		);
		$pipes      = array();

		$env = function_exists( 'getenv' ) ? getenv() : array();
		if ( ! is_array( $env ) ) {
			$env = array();
		}
		$env['GIT_TERMINAL_PROMPT'] = '0';
		$env['LC_ALL']              = 'C';
		foreach ( $extra_env as $key => $value ) {
			$env[ $key ] = $value;
		}

		$options = array();
		if ( DIRECTORY_SEPARATOR === '\\' ) {
			$options['bypass_shell'] = true;
		}

		$process = proc_open( $command, $descriptor, $pipes, $cwd, $env, $options );
		$display = implode( ' ', $command );

		if ( ! is_resource( $process ) ) {
			return array(
				'code'    => -1,
				'stdout'  => '',
				'stderr'  => __( '无法启动进程。', 'wp-git-puller' ),
				'command' => $display,
			);
		}

		fclose( $pipes[0] );
		$stdout = stream_get_contents( $pipes[1] );
		fclose( $pipes[1] );
		$stderr = stream_get_contents( $pipes[2] );
		fclose( $pipes[2] );
		$code = proc_close( $process );

		return array(
			'code'    => (int) $code,
			'stdout'  => (string) $stdout,
			'stderr'  => (string) $stderr,
			'command' => $display,
		);
	}

	private function format_log_entry( $label, $result ) {
		$lines   = array();
		$lines[] = '[' . date_i18n( 'Y-m-d H:i:s' ) . '] ' . $label;
		$lines[] = '$ ' . $result['command'];

		if ( '' !== trim( $result['stdout'] ) ) {
			$lines[] = rtrim( $result['stdout'], "\r\n" );
		}
		if ( '' !== trim( $result['stderr'] ) ) {
			$lines[] = '[stderr] ' . rtrim( $result['stderr'], "\r\n" );
		}
		$lines[] = '[exit] ' . (int) $result['code'];

		return implode( "\n", $lines );
	}

	/* -----------------------------------------------------------------
	 * Version helpers
	 * ---------------------------------------------------------------- */

	private function get_head_info( $path, $ref = 'HEAD' ) {
		$args = array( 'log', '-1', '--format=%H%x09%ct%x09%s' );
		if ( 'HEAD' !== $ref ) {
			$args[] = $ref;
		}

		$result = $this->run_git( $args, $path );
		if ( 0 !== (int) $result['code'] ) {
			return null;
		}

		$parts = explode( "\t", trim( $result['stdout'] ), 3 );
		if ( count( $parts ) < 3 || ! preg_match( '/^[0-9a-f]{40}$/i', $parts[0] ) ) {
			return null;
		}

		return array(
			'hash'      => $parts[0],
			'timestamp' => (int) $parts[1],
			'subject'   => $parts[2],
		);
	}

	private function resolve_remote_ref( $path, $extra_env = array() ) {
		$refs = array( 'origin/HEAD', 'origin/main', 'origin/master' );
		foreach ( $refs as $ref ) {
			$result = $this->run_git( array( 'rev-parse', '--verify', '--quiet', $ref ), $path, $extra_env );
			if ( 0 === (int) $result['code'] && preg_match( '/^[0-9a-f]{40}$/i', trim( $result['stdout'] ) ) ) {
				return $ref;
			}
		}
		return '';
	}

	private function get_counts( $path, $remote_ref ) {
		$result = $this->run_git( array( 'rev-list', '--left-right', '--count', 'HEAD...' . $remote_ref ), $path );
		if ( 0 !== (int) $result['code'] ) {
			return null;
		}
		if ( ! preg_match( '/^(\d+)\s+(\d+)$/', trim( $result['stdout'] ), $matches ) ) {
			return null;
		}
		return array(
			'local_ahead'  => (int) $matches[1],
			'remote_ahead' => (int) $matches[2],
		);
	}

	public function render_status_notice( $counts ) {
		if ( null === $counts ) {
			return;
		}

		$local  = (int) $counts['local_ahead'];
		$remote = (int) $counts['remote_ahead'];

		if ( $remote > 0 && 0 === $local ) {
			$message = sprintf(
				/* translators: %d: number of commits */
				_n( '远程有 %d 个新版本可拉取。', '远程有 %d 个新版本可拉取。', $remote, 'wp-git-puller' ),
				$remote
			);
			echo '<div class="notice notice-warning"><p>' . esc_html( $message ) . '</p></div>';
		} elseif ( $local > 0 && 0 === $remote ) {
			$message = sprintf(
				/* translators: %d: number of commits */
				_n( '本地领先远程 %d 个提交。', '本地领先远程 %d 个提交。', $local, 'wp-git-puller' ),
				$local
			);
			echo '<div class="notice notice-info"><p>' . esc_html( $message ) . '</p></div>';
		} elseif ( $local > 0 && $remote > 0 ) {
			$message = sprintf(
				/* translators: 1: local ahead count, 2: remote ahead count */
				__( '本地与远程已分叉（本地领先 %1$d，远程领先 %2$d）。git pull --ff-only 可能失败，请先处理本地改动。', 'wp-git-puller' ),
				$local,
				$remote
			);
			echo '<div class="notice notice-error"><p>' . esc_html( $message ) . '</p></div>';
		} else {
			echo '<div class="notice notice-success"><p>' . esc_html__( '本地与远程版本一致。', 'wp-git-puller' ) . '</p></div>';
		}
	}

	private function get_dashboard_data() {
		$data = array(
			'repo_url'   => $this->get_repo_url(),
			'path'       => $this->get_local_path(),
			'config_ok'  => false,
			'connected'  => $this->is_connected(),
			'git_ready'  => false,
			'error'      => '',
			'local'      => null,
			'remote'     => null,
			'remote_ref' => '',
			'counts'     => null,
			'confirmed'  => $this->get_confirmed(),
		);

		if ( '' === $data['path'] ) {
			$data['error'] = __( '配置无效：本地目录不存在或 PHP open_basedir 不允许访问。请先完成初始化配置。', 'wp-git-puller' );
			return $data;
		}

		$data['config_ok'] = true;

		if ( ! $data['connected'] ) {
			$data['error'] = __( '尚未完成初始化：请先在“初始化配置”页生成密钥、添加到 GitHub Deploy keys 并通过 SSH 连通性测试。', 'wp-git-puller' );
			return $data;
		}

		$check             = $this->run_git( array( 'rev-parse', '--is-inside-work-tree' ), $data['path'] );
		$data['git_ready'] = ( 0 === (int) $check['code'] && 'true' === trim( $check['stdout'] ) );

		if ( ! $data['git_ready'] ) {
			$data['error'] = __( '当前目录尚未初始化 Git，请在“初始化配置”页重新执行连通性测试。', 'wp-git-puller' );
		} else {
			$data['local'] = $this->get_head_info( $data['path'] );

			$remote_ref = $this->resolve_remote_ref( $data['path'] );
			if ( '' !== $remote_ref ) {
				$data['remote_ref'] = $remote_ref;
				$data['remote']     = $this->get_head_info( $data['path'], $remote_ref );
				$data['counts']     = $this->get_counts( $data['path'], $remote_ref );
			} else {
				$data['error'] = __( '未找到远程跟踪分支，请点击“刷新版本号”。', 'wp-git-puller' );
			}
		}

		if ( null !== $data['local'] ) {
			$data['local']['time_formatted'] = $this->format_time( $data['local']['timestamp'] );
		}
		if ( null !== $data['remote'] ) {
			$data['remote']['time_formatted'] = $this->format_time( $data['remote']['timestamp'] );
		}
		foreach ( $data['confirmed'] as $hash => $item ) {
			$data['confirmed'][ $hash ]['time_formatted']     = $this->format_time( $item['timestamp'] );
			$data['confirmed'][ $hash ]['confirmed_formatted'] = $this->format_time( $item['confirmed_at'] );
		}

		return $data;
	}

	/* -----------------------------------------------------------------
	 * Paths, keys and options
	 * ---------------------------------------------------------------- */

	private function get_repo_url() {
		return trim( (string) get_option( self::OPTION_REPO, '' ) );
	}

	private function get_local_path() {
		return $this->validate_local_path( (string) get_option( self::OPTION_PATH, '' ) );
	}

	private function validate_local_path( $raw ) {
		$raw = trim( (string) $raw );
		if ( '' === $raw ) {
			$raw = ABSPATH;
		}
		if ( ! $this->is_path_allowed( $raw ) ) {
			return '';
		}

		$real = realpath( $raw );
		$root = realpath( ABSPATH );

		if ( false === $real || false === $root || ! is_dir( $real ) ) {
			return '';
		}

		$root = rtrim( $root, DIRECTORY_SEPARATOR );
		$real = rtrim( $real, DIRECTORY_SEPARATOR );

		if ( DIRECTORY_SEPARATOR === '\\' ) {
			if ( 0 !== stripos( $real, $root . DIRECTORY_SEPARATOR ) && 0 !== strcasecmp( $real, $root ) ) {
				return '';
			}
		} elseif ( 0 !== strpos( $real, $root . DIRECTORY_SEPARATOR ) && $real !== $root ) {
			return '';
		}

		return $real;
	}

	private function is_path_allowed( $path ) {
		$open_basedir = ini_get( 'open_basedir' );
		if ( ! $open_basedir ) {
			return true;
		}

		$path     = wp_normalize_path( (string) $path );
		$segments = explode( PATH_SEPARATOR, $open_basedir );

		foreach ( $segments as $allowed ) {
			$allowed = wp_normalize_path( trim( $allowed ) );
			if ( '' === $allowed ) {
				continue;
			}
			$allowed = rtrim( $allowed, '/' );
			if ( '' === $allowed ) {
				$allowed = '/';
			}

			if ( DIRECTORY_SEPARATOR === '\\' ) {
				if ( 0 === stripos( $path, $allowed ) ) {
					return true;
				}
			} elseif ( $path === $allowed || 0 === strpos( $path, $allowed . '/' ) ) {
				return true;
			}
		}

		return false;
	}

	private function get_key_path() {
		$path = $this->get_local_path();
		if ( '' === $path ) {
			return '';
		}
		return $path . DIRECTORY_SEPARATOR . '.ssh' . DIRECTORY_SEPARATOR . 'id_git_sync';
	}

	private function get_public_key() {
		$key = $this->get_key_path();
		if ( '' === $key || ! file_exists( $key . '.pub' ) ) {
			return '';
		}
		return trim( (string) file_get_contents( $key . '.pub' ) );
	}

	private function ensure_ssh_config( $path, $key ) {
		$dir  = $path . DIRECTORY_SEPARATOR . '.ssh';
		$known = $dir . DIRECTORY_SEPARATOR . 'known_hosts';
		$config = $dir . DIRECTORY_SEPARATOR . 'config';

		if ( ! is_dir( $dir ) ) {
			wp_mkdir_p( $dir );
			@chmod( $dir, 0700 );
		}

		$key_escaped   = str_replace( '"', '\\"', $key );
		$known_escaped = str_replace( '"', '\\"', $known );
		$content  = "Host github.com\n";
		$content .= "    HostName github.com\n";
		$content .= "    User git\n";
		$content .= '    IdentityFile "' . $key_escaped . "\"\n";
		$content .= "    IdentitiesOnly yes\n";
		$content .= "    StrictHostKeyChecking accept-new\n";
		$content .= '    UserKnownHostsFile "' . $known_escaped . "\"\n";

		file_put_contents( $config, $content );
		@chmod( $config, 0600 );
	}

	private function git_ssh_env() {
		$key = $this->get_key_path();
		if ( '' === $key || ! file_exists( $key ) ) {
			return array();
		}

		$known = dirname( $key ) . DIRECTORY_SEPARATOR . 'known_hosts';
		$command = 'ssh -i ' . escapeshellarg( $key )
			. ' -o IdentitiesOnly=yes'
			. ' -o StrictHostKeyChecking=accept-new'
			. ' -o UserKnownHostsFile=' . escapeshellarg( $known );

		return array( 'GIT_SSH_COMMAND' => $command );
	}

	private function connection_signature() {
		$path = $this->get_local_path();
		$pub  = $this->get_public_key();
		if ( '' === $path || '' === $pub ) {
			return '';
		}
		return md5( $path . '|' . $this->get_repo_url() . '|' . md5( $pub ) );
	}

	private function is_connected() {
		$signature = $this->connection_signature();
		return '' !== $signature && get_option( self::OPTION_CONNECTION, '' ) === $signature;
	}

	private function get_confirmed() {
		$list = get_option( self::OPTION_CONFIRMED, array() );
		if ( ! is_array( $list ) ) {
			return array();
		}

		$clean = array();
		foreach ( $list as $hash => $item ) {
			if ( ! is_string( $hash ) || ! preg_match( '/^[0-9a-f]{40}$/i', $hash ) || ! is_array( $item ) ) {
				continue;
			}
			$clean[ $hash ] = array(
				'timestamp'    => isset( $item['timestamp'] ) ? (int) $item['timestamp'] : 0,
				'subject'      => isset( $item['subject'] ) ? (string) $item['subject'] : '',
				'confirmed_at' => isset( $item['confirmed_at'] ) ? (int) $item['confirmed_at'] : 0,
			);
		}

		uasort(
			$clean,
			function ( $a, $b ) {
				return $b['confirmed_at'] <=> $a['confirmed_at'];
			}
		);

		return $clean;
	}

	public function format_time( $timestamp ) {
		$timestamp = (int) $timestamp;
		if ( $timestamp <= 0 ) {
			return '—';
		}
		return date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $timestamp );
	}

	private function is_widget_enabled() {
		return '1' === (string) get_option( self::OPTION_SHOW, '1' );
	}

	private function notice_key() {
		return 'wp_git_puller_notice_' . get_current_user_id();
	}

	private function log_key() {
		return 'wp_git_puller_log_' . get_current_user_id();
	}

	private function lock_key() {
		return 'wp_git_puller_lock_' . md5( $this->get_local_path() . ABSPATH );
	}

	private function set_notice( $type, $message ) {
		set_transient(
			$this->notice_key(),
			array(
				'type'    => $type,
				'message' => $message,
			),
			10 * MINUTE_IN_SECONDS
		);
	}

	private function get_notice() {
		$key    = $this->notice_key();
		$notice = get_transient( $key );
		if ( $notice ) {
			delete_transient( $key );
		}
		return $notice;
	}

	private function append_log( $text ) {
		$previous = get_transient( $this->log_key() );
		$merged   = $previous ? $previous . "\n\n" . $text : $text;
		set_transient( $this->log_key(), $merged, 30 * MINUTE_IN_SECONDS );
	}

	private function get_log() {
		$key = $this->log_key();
		$log = get_transient( $key );
		if ( $log ) {
			delete_transient( $key );
		}
		return $log;
	}

	private function acquire_lock() {
		$key = $this->lock_key();
		if ( get_transient( $key ) ) {
			return false;
		}
		set_transient( $key, 1, 120 );
		return true;
	}

	private function release_lock() {
		delete_transient( $this->lock_key() );
	}

	private function redirect_back() {
		global $pagenow;

		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( self::SETTINGS_SLUG === $page ) {
			$this->redirect_to( self::SETTINGS_SLUG );
		}

		if ( 'index.php' === $pagenow ) {
			wp_safe_redirect( admin_url( 'index.php' ) );
			exit;
		}

		$referer = wp_get_referer();
		if ( ! $referer ) {
			$referer = admin_url( 'index.php' );
		}
		wp_safe_redirect( $referer );
		exit;
	}

	private function redirect_to( $slug ) {
		if ( self::SETTINGS_SLUG === $slug ) {
			$url = admin_url( 'options-general.php?page=' . $slug );
		} else {
			$url = admin_url( 'admin.php?page=' . $slug );
		}
		wp_safe_redirect( $url );
		exit;
	}
}
