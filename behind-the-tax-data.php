<?php
/**
 * Plugin Name: Behind the Tax Data
 * Description: Embed federal tax deadlines, key figures, and subscribable calendars.
 * Version: 1.0.0
 * Requires at least: 6.6
 * Requires PHP: 7.4
 * Author: HutFlex LLC
 * Author URI: https://behindthetaxdata.com/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: behind-the-tax-data
 */

defined( 'ABSPATH' ) || exit;

define( 'BEHINDTAXDATA_SITE', 'https://behindthetaxdata.com' );
require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/render.php';

add_action(
	'init',
	static function () {
		$version = '1.0.0';
		wp_register_style( 'behindtaxdata-widgets', plugins_url( 'assets/widgets.css', __FILE__ ), array(), $version );
		wp_register_script( 'behindtaxdata-widgets', plugins_url( 'assets/widgets.js', __FILE__ ), array(), $version, true );
		wp_register_script(
			'behindtaxdata-widgets-editor',
			plugins_url( 'assets/editor.js', __FILE__ ),
			array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'wp-server-side-render' ),
			$version,
			true
		);
		wp_set_script_translations( 'behindtaxdata-widgets-editor', 'behind-the-tax-data' );

		foreach ( array( 'deadlines', 'figures', 'calendar' ) as $widget ) {
			register_block_type(
				__DIR__ . '/blocks/' . $widget,
				array( 'render_callback' => static function ( $attributes ) use ( $widget ) {
					return behindtaxdata_render( $widget, $attributes, get_block_wrapper_attributes() );
				} )
			);
			add_shortcode(
				'behindtaxdata_' . $widget,
				static function ( $attributes ) use ( $widget ) {
					return behindtaxdata_render( $widget, is_array( $attributes ) ? $attributes : array() );
				}
			);
		}
	}
);
