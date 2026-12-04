<?php
/**
 * GitHub Update Checker for Gliffen Newsletter Popup
 *
 * Checks GitHub releases (instead of wordpress.org) for plugin updates
 * and plugs them into the normal WordPress update screens.
 *
 * @package Gliffen_Newsletter_Popup
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class GNP_Update_Checker {
	private static $instance = null;
	private $github_repo     = 'Gliffen-Designs/Gliffen-Newsletter-Popup-Plugin';
	private $plugin_file     = '';
	private $plugin_slug     = 'gliffen-newsletter-popup';
	private $transient_key   = 'gnp_github_release_info';
	private $cache_duration  = 12 * HOUR_IN_SECONDS; // Check every 12 hours

	public static function init() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		// Resolve plugin path dynamically in case folder name differs per install.
		$this->plugin_file = plugin_basename( GNP_PLUGIN_FILE );

		add_filter( 'pre_set_site_transient_update_plugins', array( $this, 'check_for_updates' ) );
		add_filter( 'plugins_api', array( $this, 'plugin_info' ), 10, 3 );
		add_filter( 'upgrader_source_selection', array( $this, 'fix_source_folder' ), 10, 4 );
		add_action( 'upgrader_process_complete', array( $this, 'after_update' ), 10, 2 );
	}

	/**
	 * Check for updates from GitHub
	 */
	public function check_for_updates( $transient ) {
		if ( empty( $transient->checked ) ) {
			return $transient;
		}

		$release_info = $this->get_github_release();

		if ( ! $release_info ) {
			return $transient;
		}

		$current_version = GNP_VERSION;
		$remote_version  = $release_info['version'];
		$plugin_data     = (object) array(
			'id'          => $this->plugin_file,
			'slug'        => $this->plugin_slug,
			'plugin'      => $this->plugin_file,
			'new_version' => $remote_version,
			'url'         => $release_info['url'],
			'package'     => $release_info['package'],
			'tested'      => $release_info['tested'],
			'requires'    => '5.0',
			'icons'       => array(),
		);

		if ( version_compare( $remote_version, $current_version, '>' ) ) {
			$transient->response[ $this->plugin_file ] = $plugin_data;
			if ( isset( $transient->no_update[ $this->plugin_file ] ) ) {
				unset( $transient->no_update[ $this->plugin_file ] );
			}
		} else {
			$transient->no_update[ $this->plugin_file ] = $plugin_data;
			if ( isset( $transient->response[ $this->plugin_file ] ) ) {
				unset( $transient->response[ $this->plugin_file ] );
			}
		}

		return $transient;
	}

	/**
	 * Provide plugin info for the "View details" modal
	 */
	public function plugin_info( $response, $action, $args ) {
		if ( 'plugin_information' !== $action ) {
			return $response;
		}

		$accepted_slugs = array( $this->plugin_slug, 'Gliffen-Newsletter-Popup', 'gliffen-newsletter-popup-plugin' );
		if ( ! isset( $args->slug ) || ! in_array( $args->slug, $accepted_slugs, true ) ) {
			return $response;
		}

		$release_info = $this->get_github_release();

		if ( ! $release_info ) {
			return $response;
		}

		return (object) array(
			'name'             => 'Gliffen Newsletter Popup',
			'slug'             => $this->plugin_slug,
			'version'          => $release_info['version'],
			'author'           => '<a href="https://gliffen.com">Gliffen</a>',
			'author_profile'   => 'https://github.com/Gliffen-Designs',
			'requires'         => '5.0',
			'requires_php'     => '7.2',
			'tested'           => $release_info['tested'],
			'requires_plugins' => array(),
			'last_updated'     => $release_info['published_date'],
			'sections'         => array(
				'description'  => 'A lightweight popup modal that displays a dedicated "Newsletter Popup" widget area.',
				'installation' => 'Install and activate the plugin. Add your signup form to Appearance &gt; Widgets &gt; Newsletter Popup, then configure Settings &gt; Newsletter Popup.',
				'changelog'    => $release_info['body'] ? wpautop( esc_html( $release_info['body'] ) ) : 'See GitHub releases for details.',
			),
			'download_link'    => $release_info['package'],
			'banners'          => array(),
			'url'              => $release_info['url'],
		);
	}

	/**
	 * Make sure the extracted update folder matches the installed folder name.
	 * GitHub's auto-generated zipball extracts to "Owner-Repo-<sha>", which would
	 * otherwise install as a second copy of the plugin.
	 */
	public function fix_source_folder( $source, $remote_source, $upgrader, $hook_extra = array() ) {
		global $wp_filesystem;

		if ( empty( $hook_extra['plugin'] ) || $hook_extra['plugin'] !== $this->plugin_file ) {
			return $source;
		}

		$desired_folder = dirname( $this->plugin_file );
		if ( '.' === $desired_folder || '' === $desired_folder ) {
			return $source;
		}

		$desired_source = trailingslashit( $remote_source ) . $desired_folder . '/';
		if ( untrailingslashit( $source ) === untrailingslashit( $desired_source ) ) {
			return $source;
		}

		if ( $wp_filesystem && $wp_filesystem->move( $source, $desired_source, true ) ) {
			return $desired_source;
		}

		return $source;
	}

	/**
	 * Clear cached release info after this plugin is updated
	 */
	public function after_update( $upgrader, $options ) {
		if ( isset( $options['action'], $options['type'] ) && 'update' === $options['action'] && 'plugin' === $options['type'] ) {
			delete_transient( $this->transient_key );
		}
	}

	/**
	 * Fetch the latest release from GitHub
	 */
	private function get_github_release() {
		$cached = get_transient( $this->transient_key );
		if ( $cached ) {
			return $cached;
		}

		$url = "https://api.github.com/repos/{$this->github_repo}/releases/latest";

		$headers = array(
			'Accept'     => 'application/vnd.github+json',
			'User-Agent' => 'WordPress/' . get_bloginfo( 'version' ) . '; ' . home_url( '/' ),
		);

		// Optional: define GNP_GITHUB_TOKEN in wp-config.php for a private repo or higher rate limits.
		if ( defined( 'GNP_GITHUB_TOKEN' ) && GNP_GITHUB_TOKEN ) {
			$headers['Authorization'] = 'Bearer ' . GNP_GITHUB_TOKEN;
		}

		$response = wp_remote_get(
			$url,
			array(
				'headers'   => $headers,
				'sslverify' => true,
				'timeout'   => 10,
			)
		);

		if ( is_wp_error( $response ) ) {
			$this->log( 'GitHub update check failed: ' . $response->get_error_message() );
			return false;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( 200 !== $code ) {
			$this->log( 'GitHub update check failed with HTTP ' . $code );
			return false;
		}

		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( empty( $data['tag_name'] ) ) {
			return false;
		}

		// "v1.0.5" or "V1.0.5" -> "1.0.5"
		$version = trim( preg_replace( '/^[vV]/', '', $data['tag_name'] ) );

		// Prefer the built plugin zip attached to the release.
		$package_url = false;
		if ( ! empty( $data['assets'] ) ) {
			foreach ( $data['assets'] as $asset ) {
				if ( false !== strpos( $asset['name'], '.zip' ) ) {
					$package_url = $asset['browser_download_url'];
					break;
				}
			}
		}

		// Fallback to GitHub's auto-generated zipball.
		if ( ! $package_url ) {
			$package_url = $data['zipball_url'];
		}

		$release_info = array(
			'version'        => $version,
			'url'            => $data['html_url'],
			'package'        => $package_url,
			'body'           => isset( $data['body'] ) ? $data['body'] : '',
			'published_date' => isset( $data['published_at'] ) ? $data['published_at'] : '',
			'tested'         => '6.9', // Update this to the latest WP version tested
		);

		set_transient( $this->transient_key, $release_info, $this->cache_duration );

		return $release_info;
	}

	private function log( $message ) {
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( '[Gliffen Newsletter Popup] ' . $message ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		}
	}

	/**
	 * Clear update cache (useful for testing)
	 */
	public static function clear_cache() {
		delete_transient( 'gnp_github_release_info' );
		delete_site_transient( 'update_plugins' );
	}
}
