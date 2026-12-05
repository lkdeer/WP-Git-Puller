<?php
/**
 * Plugin Name:       WP-Git-Puller
 * Plugin URI:        https://gitee.com/lkdeer/WP-Git-Puller
 * Description:       双更新渠道（国内 Gitee / 海外 GitHub）的插件自身 Git 拉取与版本回滚面板，仅管理员可用。
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            WP Git Puller
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wp-git-puller
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WP_GIT_PULLER_VERSION', '1.0.0' );
define( 'WP_GIT_PULLER_PLUGIN_FILE', __FILE__ );
define( 'WP_GIT_PULLER_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WP_GIT_PULLER_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once WP_GIT_PULLER_PLUGIN_DIR . 'includes/class-wp-git-puller.php';

register_activation_hook( __FILE__, array( 'WP_Git_Puller', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'WP_Git_Puller', 'deactivate' ) );
register_uninstall_hook( __FILE__, array( 'WP_Git_Puller', 'uninstall' ) );

/**
 * Return the single plugin instance.
 *
 * @return WP_Git_Puller
 */
function wp_git_puller() {
	return WP_Git_Puller::instance();
}

wp_git_puller();
