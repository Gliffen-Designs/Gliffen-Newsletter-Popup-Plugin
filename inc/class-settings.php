<?php
/**
 * Settings page for Gliffen Newsletter Popup
 *
 * Settings > Newsletter Popup
 *
 * @package Gliffen_Newsletter_Popup
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class GNP_Settings {
	const OPTION_NAME = 'gnp_settings';
	const PAGE_SLUG   = 'gliffen-newsletter-popup';
	const COOKIE_NAME = 'gnp_popup_seen';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
	}

	/**
	 * Default settings
	 */
	public static function defaults() {
		return array(
			'auto_trigger' => 0,
			'delay'        => 5,
			'cookie_days'  => 30,
		);
	}

	/**
	 * Get all settings merged with defaults
	 */
	public static function get_all() {
		$saved = get_option( self::OPTION_NAME, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return wp_parse_args( $saved, self::defaults() );
	}

	/**
	 * Get a single setting
	 */
	public static function get( $key ) {
		$all = self::get_all();
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	public static function add_menu() {
		add_options_page(
			'Newsletter Popup',
			'Newsletter Popup',
			'manage_options',
			self::PAGE_SLUG,
			array( __CLASS__, 'render_page' )
		);
	}

	public static function register_settings() {
		register_setting(
			'gnp_settings_group',
			self::OPTION_NAME,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);
	}

	/**
	 * Sanitize settings on save
	 */
	public static function sanitize( $input ) {
		$input = is_array( $input ) ? $input : array();

		return array(
			'auto_trigger' => empty( $input['auto_trigger'] ) ? 0 : 1,
			'delay'        => isset( $input['delay'] ) ? max( 0, min( 600, absint( $input['delay'] ) ) ) : 5,
			'cookie_days'  => isset( $input['cookie_days'] ) ? max( 0, min( 3650, absint( $input['cookie_days'] ) ) ) : 30,
		);
	}

	/**
	 * Render the settings page
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings    = self::get_all();
		$widgets_url = admin_url( 'widgets.php' );
		$has_content = is_active_sidebar( GNP_Widget_Area::SIDEBAR_ID );
		?>
		<div class="wrap">
			<h1>Newsletter Popup</h1>

			<?php if ( ! $has_content ) : ?>
				<div class="notice notice-warning inline">
					<p>
						The <strong>Newsletter Popup</strong> widget area is empty, so the popup will not appear on the site.
						<a href="<?php echo esc_url( $widgets_url ); ?>">Add your signup form under Appearance &rarr; Widgets</a>.
					</p>
				</div>
			<?php endif; ?>

			<form method="post" action="options.php">
				<?php settings_fields( 'gnp_settings_group' ); ?>

				<h2>Auto Trigger</h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row">Open on page load</th>
						<td>
							<label>
								<input type="checkbox" id="gnp_auto_trigger" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[auto_trigger]" value="1" <?php checked( 1, (int) $settings['auto_trigger'] ); ?> />
								Automatically open the popup when a visitor loads a page
							</label>
						</td>
					</tr>
					<tr class="gnp-auto-option">
						<th scope="row"><label for="gnp_delay">Delay (seconds)</label></th>
						<td>
							<input type="number" min="0" max="600" step="1" id="gnp_delay" class="small-text" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[delay]" value="<?php echo esc_attr( $settings['delay'] ); ?>" />
							<p class="description">How long to wait after the page loads before the popup opens. Use 0 to open immediately.</p>
						</td>
					</tr>
					<tr class="gnp-auto-option">
						<th scope="row"><label for="gnp_cookie_days">Don't show again for (days)</label></th>
						<td>
							<input type="number" min="0" max="3650" step="1" id="gnp_cookie_days" class="small-text" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[cookie_days]" value="<?php echo esc_attr( $settings['cookie_days'] ); ?>" />
							<p class="description">
								Once the popup auto-opens, a cookie (<code><?php echo esc_html( self::COOKIE_NAME ); ?></code>) stops it from auto-opening again for this many days.
								Use 0 to only suppress it until the visitor closes their browser.
								Manual triggers (below) always work, regardless of the cookie.
							</p>
						</td>
					</tr>
				</table>

				<?php submit_button(); ?>
			</form>

			<hr />

			<h2>Popup Content</h2>
			<p>
				The popup displays whatever is placed in the <strong>Newsletter Popup</strong> widget area.
				Go to <a href="<?php echo esc_url( $widgets_url ); ?>">Appearance &rarr; Widgets</a> and add your signup form
				(a shortcode, HTML, or form block) to that area. The popup only loads on the site when the widget area has content.
			</p>

			<h2>Opening the Popup Manually</h2>
			<p>Besides auto triggering, the popup can be opened at any time in these ways:</p>

			<h3>1. Link to <code>#popup-trigger</code></h3>
			<p>Any link pointing at <code>#popup-trigger</code> opens the popup when clicked. This works for:</p>
			<ul style="list-style: disc; padding-left: 20px;">
				<li><strong>Buttons and links in the block editor</strong> &mdash; set the link URL to <code>#popup-trigger</code>.</li>
				<li><strong>Menu items</strong> &mdash; under Appearance &rarr; Menus, add a <em>Custom Link</em> with the URL <code>#popup-trigger</code>.</li>
				<li><strong>HTML</strong> &mdash; for example:</li>
			</ul>
			<pre style="background:#fff;border:1px solid #ccd0d4;padding:10px;max-width:640px;overflow:auto;"><code><?php echo esc_html( '<a href="#popup-trigger">Join our newsletter</a>' ); ?></code></pre>

			<h3>2. Link to a page with <code>#popup-trigger</code> on the end</h3>
			<p>
				Adding <code>#popup-trigger</code> to the end of any URL on this site opens the popup as soon as that page loads,
				for example <code><?php echo esc_html( home_url( '/#popup-trigger' ) ); ?></code>.
				This is handy for email campaigns and social posts.
			</p>

			<h3>3. JavaScript</h3>
			<p>Developers can control the popup from their own scripts:</p>
			<pre style="background:#fff;border:1px solid #ccd0d4;padding:10px;max-width:640px;overflow:auto;"><code>window.GliffenPopup.open();
window.GliffenPopup.close();

// Events fired on document:
document.addEventListener('gnp:open', function () { /* ... */ });
document.addEventListener('gnp:close', function () { /* ... */ });</code></pre>
			<p>Any element inside the popup with the attribute <code>data-gnp-close</code> will close the popup when clicked.</p>
		</div>

		<script>
		( function () {
			var toggle = document.getElementById( 'gnp_auto_trigger' );
			if ( ! toggle ) { return; }
			function sync() {
				document.querySelectorAll( '.gnp-auto-option' ).forEach( function ( row ) {
					row.style.opacity = toggle.checked ? '1' : '0.5';
				} );
			}
			toggle.addEventListener( 'change', sync );
			sync();
		} )();
		</script>
		<?php
	}
}
