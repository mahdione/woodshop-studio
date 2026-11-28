<?php
/**
 * GitHub release updates for Wood Shop Studio.
 *
 * @package WoodshopStudio
 */

defined( 'ABSPATH' ) || exit;

define( 'WOODSHOP_STUDIO_GITHUB_REPO', 'mahdione/woodshop-studio' );

/**
 * Fetch the latest GitHub release, with a short cache.
 *
 * Add a token with the `woodshop_studio_github_token` filter or the
 * WOODSHOP_STUDIO_GITHUB_TOKEN constant if the repository is private.
 *
 * @return array<string, mixed>
 */
function woodshop_studio_github_release( $force = false ) {
	$cache_key = 'woodshop_studio_github_release_' . md5( WOODSHOP_STUDIO_GITHUB_REPO );
	$cached    = $force ? false : get_transient( $cache_key );

	if ( is_array( $cached ) ) {
		return $cached;
	}

	$args = array(
		'timeout' => 12,
		'headers' => array(
			'Accept'     => 'application/vnd.github+json',
			'User-Agent' => 'Woodshop-Studio/' . WOODSHOP_STUDIO_VERSION,
		),
	);

	$token = defined( 'WOODSHOP_STUDIO_GITHUB_TOKEN' ) ? WOODSHOP_STUDIO_GITHUB_TOKEN : apply_filters( 'woodshop_studio_github_token', '' );

	if ( $token ) {
		$args['headers']['Authorization'] = 'Bearer ' . $token;
	}

	$response = wp_remote_get(
		'https://api.github.com/repos/' . WOODSHOP_STUDIO_GITHUB_REPO . '/releases/latest',
		$args
	);

	if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
		if ( ! $force ) {
			set_transient( $cache_key, array(), HOUR_IN_SECONDS );
		}
		return array();
	}

	$release = json_decode( wp_remote_retrieve_body( $response ), true );

	if ( ! is_array( $release ) ) {
		if ( ! $force ) {
			set_transient( $cache_key, array(), HOUR_IN_SECONDS );
		}
		return array();
	}

	set_transient( $cache_key, $release, 6 * HOUR_IN_SECONDS );

	return $release;
}

/**
 * Read version, package and notes from a GitHub release.
 *
 * @param array<string, mixed> $release Release payload.
 * @return array{version: string, package: string, url: string, body: string}
 */
function woodshop_studio_github_release_info( $release ) {
	$tag     = isset( $release['tag_name'] ) ? (string) $release['tag_name'] : '';
	$version = ltrim( $tag, 'vV' );
	$package = '';

	if ( ! empty( $release['assets'] ) && is_array( $release['assets'] ) ) {
		foreach ( $release['assets'] as $asset ) {
			if ( isset( $asset['name'], $asset['browser_download_url'] ) && 'woodshop-studio.zip' === $asset['name'] ) {
				$package = (string) $asset['browser_download_url'];
				break;
			}
		}
	}

	return array(
		'version' => $version,
		'package' => $package,
		'url'     => isset( $release['html_url'] ) ? (string) $release['html_url'] : 'https://github.com/' . WOODSHOP_STUDIO_GITHUB_REPO . '/releases',
		'body'    => isset( $release['body'] ) ? (string) $release['body'] : '',
	);
}

/**
 * Read plugin header data without loading admin files.
 *
 * @return array<string, string>
 */
function woodshop_studio_plugin_headers() {
	$headers = get_file_data(
		WOODSHOP_STUDIO_FILE,
		array(
			'name'          => 'Plugin Name',
			'description'   => 'Description',
			'author'        => 'Author',
			'author_uri'    => 'Author URI',
			'plugin_uri'    => 'Plugin URI',
			'requires'      => 'Requires at least',
			'tested'        => 'Tested up to',
			'requires_php'  => 'Requires PHP',
			'version'       => 'Version',
		)
	);

	return $headers;
}

/**
 * Inject the GitHub release into the WordPress plugin update transient.
 *
 * @param object $transient Plugin update transient.
 * @return object
 */
function woodshop_studio_github_update_check( $transient ) {
	if ( ! is_object( $transient ) || empty( $transient->checked ) ) {
		return $transient;
	}

	$info = woodshop_studio_github_release_info( woodshop_studio_github_release() );

	if ( ! $info['version'] || ! $info['package'] || ! version_compare( $info['version'], WOODSHOP_STUDIO_VERSION, '>' ) ) {
		return $transient;
	}

	$headers = woodshop_studio_plugin_headers();

	if ( ! isset( $transient->response ) || ! is_array( $transient->response ) ) {
		$transient->response = array();
	}

	$transient->response[ WOODSHOP_STUDIO_BASENAME ] = (object) array(
		'id'           => 'github.com/' . WOODSHOP_STUDIO_GITHUB_REPO,
		'slug'         => 'woodshop-studio',
		'plugin'       => WOODSHOP_STUDIO_BASENAME,
		'new_version'  => $info['version'],
		'url'          => $info['url'],
		'package'      => $info['package'],
		'requires'     => $headers['requires'] ?? '',
		'requires_php' => $headers['requires_php'] ?? '',
		'tested'       => $headers['tested'] ?? '',
		'icons'        => array(),
		'banners'      => array(),
	);

	unset( $transient->no_update[ WOODSHOP_STUDIO_BASENAME ] );

	return $transient;
}
add_filter( 'pre_set_site_transient_update_plugins', 'woodshop_studio_github_update_check' );

/**
 * Provide release details in the plugin information modal.
 *
 * @param object|false $result Plugin information result.
 * @param string       $action API action.
 * @param object       $args   Request arguments.
 * @return object|false
 */
function woodshop_studio_github_plugin_info( $result, $action, $args ) {
	if ( 'plugin_information' !== $action || empty( $args->slug ) || 'woodshop-studio' !== $args->slug ) {
		return $result;
	}

	$release = woodshop_studio_github_release();
	$info    = woodshop_studio_github_release_info( $release );

	if ( ! $info['version'] ) {
		return $result;
	}

	$headers = woodshop_studio_plugin_headers();

	return (object) array(
		'name'          => $headers['name'] ?? 'Wood Shop Studio',
		'slug'          => 'woodshop-studio',
		'version'       => $info['version'],
		'author'        => $headers['author'] ?? '',
		'author_homepage' => $headers['author_uri'] ?? '',
		'homepage'      => $headers['plugin_uri'] ?? $info['url'],
		'requires'      => $headers['requires'] ?? '',
		'tested'        => $headers['tested'] ?? '',
		'requires_php'  => $headers['requires_php'] ?? '',
		'last_updated'  => isset( $release['published_at'] ) ? (string) $release['published_at'] : '',
		'download_link' => $info['package'],
		'sections'      => array(
			'description' => wpautop( esc_html( $headers['description'] ?? '' ) ),
			'changelog'   => $info['body'] ? wpautop( esc_html( $info['body'] ) ) : esc_html__( 'See the GitHub release notes for details.', 'woodshop-studio' ),
		),
	);
}
add_filter( 'plugins_api', 'woodshop_studio_github_plugin_info', 10, 3 );

/**
 * Enable WordPress automatic updates for this plugin.
 *
 * @param bool   $update Whether to auto-update.
 * @param object $item   Update item.
 * @return bool
 */
function woodshop_studio_github_auto_update( $update, $item ) {
	if ( isset( $item->plugin ) && WOODSHOP_STUDIO_BASENAME === $item->plugin ) {
		return true;
	}

	return $update;
}
add_filter( 'auto_update_plugin', 'woodshop_studio_github_auto_update', 10, 2 );

/**
 * Add this plugin to the automatic-update list.
 *
 * The filter above is the runtime fallback; this keeps the Plugins screen
 * checkbox in sync with the actual behaviour.
 */
function woodshop_studio_register_auto_update() {
	$auto = (array) get_site_option( 'auto_update_plugins', array() );

	if ( ! in_array( WOODSHOP_STUDIO_BASENAME, $auto, true ) ) {
		$auto[] = WOODSHOP_STUDIO_BASENAME;
		update_site_option( 'auto_update_plugins', array_values( array_unique( $auto ) ) );
	}
}
add_action( 'admin_init', 'woodshop_studio_register_auto_update' );
register_activation_hook( WOODSHOP_STUDIO_FILE, 'woodshop_studio_register_auto_update' );

/**
 * Clear the release cache after a successful plugin update.
 *
 * @param WP_Upgrader $upgrader Upgrader instance.
 * @param array       $options  Update options.
 */
function woodshop_studio_github_clear_cache( $upgrader, $options ) {
	if ( isset( $options['type'] ) && 'plugin' === $options['type'] ) {
		delete_transient( 'woodshop_studio_github_release_' . md5( WOODSHOP_STUDIO_GITHUB_REPO ) );
	}
}
add_action( 'upgrader_process_complete', 'woodshop_studio_github_clear_cache', 10, 2 );

/**
 * Add a GitHub link on the Plugins screen.
 *
 * @param string[] $links Plugin action links.
 * @return string[]
 */
function woodshop_studio_github_action_links( $links ) {
	$links[] = '<a href="https://github.com/' . esc_attr( WOODSHOP_STUDIO_GITHUB_REPO ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'GitHub', 'woodshop-studio' ) . '</a>';

	return $links;
}
add_filter( 'plugin_action_links_' . WOODSHOP_STUDIO_BASENAME, 'woodshop_studio_github_action_links' );
