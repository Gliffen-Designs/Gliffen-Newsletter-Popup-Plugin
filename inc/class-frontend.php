<?php
/**
 * Front-end output: modal markup, styles and script
 *
 * @package Gliffen_Newsletter_Popup
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class GNP_Frontend {

	/**
	 * Widget area HTML, rendered early (see prerender()).
	 *
	 * @var string|null
	 */
	private static $content = null;

	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		// Late priority so other plugins have registered their assets first.
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'prerender' ), 100 );
		add_action( 'wp_footer', array( __CLASS__, 'render' ), 5 );
	}

	/**
	 * Render the widget area during wp_enqueue_scripts (inside wp_head) and keep
	 * the HTML for the footer.
	 *
	 * Forms and widgets such as Gravity Forms enqueue their CSS/JS at the moment
	 * they are rendered. Rendering in the footer is too late: WordPress has
	 * already printed the head styles, so the form shows up unstyled. Rendering
	 * here lets those assets load in the head like any form in page content.
	 */
	public static function prerender() {
		if ( null !== self::$content || ! self::should_load() ) {
			return;
		}

		ob_start();
		dynamic_sidebar( GNP_Widget_Area::SIDEBAR_ID );
		self::$content = (string) ob_get_clean();
	}

	/**
	 * Only load the popup when the widget area has content
	 */
	private static function should_load() {
		$load = is_active_sidebar( GNP_Widget_Area::SIDEBAR_ID );

		/**
		 * Filter whether the popup loads on the current request.
		 *
		 * @param bool $load
		 */
		return (bool) apply_filters( 'gnp_should_load', $load );
	}

	public static function enqueue() {
		if ( ! self::should_load() ) {
			return;
		}

		wp_enqueue_style(
			'gliffen-newsletter-popup',
			GNP_PLUGIN_URL . 'assets/css/popup.css',
			array(),
			GNP_VERSION
		);

		wp_enqueue_script(
			'gliffen-newsletter-popup',
			GNP_PLUGIN_URL . 'assets/js/popup.js',
			array(),
			GNP_VERSION,
			true
		);

		$settings = GNP_Settings::get_all();

		wp_localize_script(
			'gliffen-newsletter-popup',
			'GNP_CONFIG',
			array(
				'autoTrigger' => (bool) $settings['auto_trigger'],
				'delay'       => (int) $settings['delay'],
				'cookieDays'  => (int) $settings['cookie_days'],
				'cookieName'  => GNP_Settings::COOKIE_NAME,
				'triggerHash' => '#popup-trigger',
			)
		);
	}

	public static function render() {
		if ( ! self::should_load() ) {
			return;
		}

		// Fallback if the theme never fired wp_enqueue_scripts.
		if ( null === self::$content ) {
			self::prerender();
		}
		?>
		<div id="gnp-popup" class="gnp-popup" aria-hidden="true" hidden>
			<div class="gnp-popup__overlay" data-gnp-close></div>
			<div class="gnp-popup__dialog" role="dialog" aria-modal="true" aria-label="<?php echo esc_attr( apply_filters( 'gnp_dialog_label', 'Newsletter signup' ) ); ?>" tabindex="-1">
				<button type="button" class="gnp-popup__close" data-gnp-close aria-label="Close popup">
					<span aria-hidden="true">&times;</span>
				</button>
				<div class="gnp-popup__content">
					<?php echo self::$content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- widget output, escaped by each widget. ?>
				</div>
			</div>
		</div>
		<?php
	}
}
