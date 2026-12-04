<?php
/**
 * Registers the widget area displayed inside the popup
 *
 * @package Gliffen_Newsletter_Popup
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class GNP_Widget_Area {
	const SIDEBAR_ID = 'gliffen-newsletter-popup';

	public static function init() {
		add_action( 'widgets_init', array( __CLASS__, 'register' ) );
	}

	public static function register() {
		register_sidebar(
			array(
				'id'            => self::SIDEBAR_ID,
				'name'          => 'Newsletter Popup',
				'description'   => 'Content shown inside the newsletter popup modal (Gliffen Newsletter Popup plugin). Add your signup form here.',
				'before_widget' => '<div id="%1$s" class="gnp-widget %2$s">',
				'after_widget'  => '</div>',
				'before_title'  => '<h2 class="gnp-widget-title">',
				'after_title'   => '</h2>',
			)
		);
	}
}
