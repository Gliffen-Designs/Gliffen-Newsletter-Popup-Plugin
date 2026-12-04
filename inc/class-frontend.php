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

	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'wp_footer', array( __CLASS__, 'render' ), 50 );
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
		?>
		<div id="gnp-popup" class="gnp-popup" aria-hidden="true" hidden>
			<div class="gnp-popup__overlay" data-gnp-close></div>
			<div class="gnp-popup__dialog" role="dialog" aria-modal="true" aria-label="<?php echo esc_attr( apply_filters( 'gnp_dialog_label', 'Newsletter signup' ) ); ?>" tabindex="-1">
				<button type="button" class="gnp-popup__close" data-gnp-close aria-label="Close popup">
					<span aria-hidden="true">&times;</span>
				</button>
				<div class="gnp-popup__content">
					<?php dynamic_sidebar( GNP_Widget_Area::SIDEBAR_ID ); ?>
				</div>
			</div>
		</div>
		<?php
	}
}
