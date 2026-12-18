<?php
/**
 * OpenID Connect Generic (UoE DLAM version).
 *
 * @package   OpenID_Connect_Generic
 * @author    DLAM Applications Development Team
 * @link      https://github.com/uoe-dlam/openid-connect-generic
 * @copyright University of Edinburgh
 */

/**
 * Automatic updates configuration for a the UoE Dlam OpenID fork via GitHub Releases.
 * This uses https://github.com/YahnisElsts/plugin-update-checker plugin,
 * which is installed with the composer.
 */

defined( 'ABSPATH' ) || exit;

use YahnisElsts\PluginUpdateChecker\v6\PucFactory;

if ( oidcg_check_token() ) {
	$git_repo_url     = 'https://github.com/uoe-dlam/openid-connect-generic';
	$main_plugin_file = dirname( __DIR__ ) . '/openid-connect-generic.php';
	$slug             = 'daggerhart-openid-connect-generic';

	$update_checker = PucFactory::buildUpdateChecker(
		$git_repo_url,
		$main_plugin_file,
		$slug
	);

	// @phpstan-ignore method.notFound
	$update_checker->getVcsApi()->enableReleaseAssets();

	// @phpstan-ignore constant.notFound
	$update_checker->setAuthentication( UOE_DLAM_BLOGS_PAT );
}

/**
 * Check if the UOE_DLAM_BLOGS_PAT constant has been defined properly
 *
 * @return bool
 */
function oidcg_check_token() {
	return defined( 'UOE_DLAM_BLOGS_PAT' ) && is_string( UOE_DLAM_BLOGS_PAT ) && '' !== UOE_DLAM_BLOGS_PAT;
}
