<?php // phpcs:ignore WordPress.Files.FileName.InvalidClassFileName
/**
 * Plugin Name: ETH Escape HeadSpace2
 * Plugin URI: https://ethitter.com/plugins/
 * Description: Output existing HeadSpace2 data without the original plugin. Allows HeadSpace2 (no longer maintained) to be deactivated without impactacting legacy content.
 * Author: Erick Hitter
 * Version: 0.3.0
 * Author URI: https://ethitter.com/
 * Text Domain: eth-escape-headspace2
 * Domain Path: /languages/
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, write to the Free Software
 * Foundation, Inc., 51 Franklin St, Fifth Floor, Boston, MA  02110-1301  USA
 */

/**
 * Class ETH_Escape_HeadSpace2.
 */
class ETH_Escape_HeadSpace2 {
	/**
	 * Singleton
	 *
	 * @var self
	 */
	private static $instance = null;

	/**
	 * Instantiate singleton
	 */
	public static function get_instance() {
		if ( ! is_a( self::$instance, __CLASS__ ) ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Headspace's robots keys.
	 *
	 * @var array
	 */
	private $hs_robots_keys = array(
		'_headspace_noindex',
		'_headspace_nofollow',
		'_headspace_noarchive',
		'_headspace_noodp',
		'_headspace_noydir',
	);

	/**
	 * Map Headspace keys.
	 *
	 * @var array
	 */
	private $hs_keys_to_meta_names = array(
		'_headspace_description' => 'description',
		'_headspace_metakey'     => 'keywords',
	);

	/**
	 * Defer plugin hook additions until all plugins are loaded
	 * Allows plugin to defer to HeadSpace2 when active
	 */
	private function __construct() {
		add_action( 'plugins_loaded', array( $this, 'maybe_add_hooks' ) );
	}

	/**
	 * Conditionally register plugin's hooks
	 */
	public function maybe_add_hooks() {
		// Defer to HeadSpace2 when active.
		if ( class_exists( 'HeadSpace_Plugin', false ) ) {
			return;
		}

		add_action( 'init', array( $this, 'load_textdomain' ) );

		add_filter( 'pre_get_document_title', array( $this, 'filter_pre_get_document_title' ) );
		add_filter( 'wp_title', array( $this, 'filter_wp_title' ), 10, 3 );

		// Used by WP 5.7+, which renders its own robots meta tag.
		add_filter( 'wp_robots', array( $this, 'filter_wp_robots' ) );

		add_action( 'wp_head', array( $this, 'action_wp_head' ) );
		add_action( 'wp_footer', array( $this, 'action_wp_footer' ) );
	}

	/**
	 * Load plugin translations.
	 *
	 * @return void
	 */
	public function load_textdomain() {
		load_plugin_textdomain(
			'eth-escape-headspace2',
			false,
			dirname( plugin_basename( __FILE__ ) ) . '/languages/'
		);
	}

	/**
	 * Retrieve a HeadSpace value that is stored once per post.
	 *
	 * HeadSpace stored these as strings, so anything else is ignored rather
	 * than risking an invalid string conversion.
	 *
	 * @param string $hs_key Meta key.
	 * @return string Empty string when there is no usable value.
	 */
	private function get_string_meta( $hs_key ) {
		$value = get_post_meta( get_queried_object_id(), $hs_key, true );

		if ( empty( $value ) || ! is_scalar( $value ) ) {
			return '';
		}

		return (string) $value;
	}

	/**
	 * Retrieve a HeadSpace value that can be stored multiple times per post.
	 *
	 * @param string $hs_key Meta key.
	 * @return string[]
	 */
	private function get_array_meta( $hs_key ) {
		$values = get_post_meta( get_queried_object_id(), $hs_key, false );

		if ( ! is_array( $values ) ) {
			return array();
		}

		$strings = array();

		foreach ( $values as $value ) {
			if ( ! empty( $value ) && is_scalar( $value ) ) {
				$strings[] = (string) $value;
			}
		}

		return $strings;
	}

	/**
	 * Build list of robots directives set for the current post.
	 *
	 * @return string[]
	 */
	private function get_robots_directives() {
		$robots = array();

		if ( ! is_singular() ) {
			return $robots;
		}

		foreach ( $this->hs_robots_keys as $hs_robot_key ) {
			$value = get_post_meta( get_queried_object_id(), $hs_robot_key, true );

			if ( ! empty( $value ) ) {
				$robots[] = str_replace( '_headspace_', '', $hs_robot_key );
			}
		}

		return $robots;
	}

	/**
	 * Check if WordPress will render the robots meta tag.
	 *
	 * @return bool
	 */
	private function core_renders_robots() {
		return function_exists( 'wp_robots' ) && false !== has_action( 'wp_head', 'wp_robots' );
	}

	/**
	 * Filter page titles in WP 4.1+ themes add_theme_support( 'title-tag' ).
	 *
	 * @param string $title Page title.
	 * @return string
	 */
	public function filter_pre_get_document_title( $title ) {
		// Applies only to individual post objects.
		if ( ! is_singular() ) {
			return $title;
		}

		$_title = $this->get_string_meta( '_headspace_page_title' );

		if ( '' !== $_title ) {
			$title = esc_html( $_title );
		}

		return $title;
	}

	/**
	 * Filter page titles in themes designed for < WP 4.1 wp_title().
	 *
	 * @param string $title Object title.
	 * @param string $sep   Title separator.
	 * @param string $loc   Separator location.
	 * @return string
	 */
	public function filter_wp_title( $title, $sep, $loc ) {
		// Applies only to individual post objects.
		if ( ! is_singular() ) {
			return $title;
		}

		$_title = $this->get_string_meta( '_headspace_page_title' );

		if ( '' !== $_title ) {
			$_title = esc_html( $_title );

			if ( 'right' === $loc ) {
				$title = $_title . ' ' . $sep . ' ';
			} else {
				$title = ' ' . $sep . ' ' . $_title;
			}
		}

		return $title;
	}

	/**
	 * Add robots directives to the meta tag rendered by WP 5.7+.
	 *
	 * @param array $robots Associative array of robots directives.
	 * @return array
	 */
	public function filter_wp_robots( $robots ) {
		if ( ! is_array( $robots ) ) {
			return $robots;
		}

		$directives = $this->get_robots_directives();

		if ( empty( $directives ) ) {
			return $robots;
		}

		foreach ( $directives as $directive ) {
			$robots[ $directive ] = true;
		}

		// Retain HeadSpace's behaviour unless it would contradict another directive.
		if ( array( 'noindex' ) === $directives && empty( $robots['nofollow'] ) ) {
			$robots['follow'] = true;
		}

		return $robots;
	}

	/**
	 * Add <head> meta tags
	 */
	public function action_wp_head() {
		// Applies only to individual post objects.
		if ( ! is_singular() ) {
			return;
		}

		$output = array();

		// Handle basic, string-containing keys.
		foreach ( $this->hs_keys_to_meta_names as $hs_key => $meta_name ) {
			$value = $this->get_string_meta( $hs_key );

			if ( '' !== $value ) {
				$output[] = '<meta name="' . esc_attr( $meta_name ) . '" content="' . esc_attr( $value ) . '" />';
			}
		}

		foreach ( $this->get_array_meta( '_headspace_scripts' ) as $_source ) {
			$output[] = '<script type="text/javascript" src="' . esc_url( $_source ) . '"></script>';
		}

		foreach ( $this->get_array_meta( '_headspace_stylesheets' ) as $_source ) {
			$output[] = '<link rel="stylesheet" href="' . esc_url( $_source ) . '" type="text/css" />';
		}

		// Handle robots key, which is built from several meta keys. WP 5.7+ renders these via the `wp_robots` filter.
		if ( ! $this->core_renders_robots() ) {
			$robots = $this->get_robots_directives();

			if ( ! empty( $robots ) ) {
				if ( array( 'noindex' ) === $robots ) {
					$robots[] = 'follow';
				}

				$robots = implode( ',', $robots );

				$output[] = '<meta name="robots" content="' . esc_attr( $robots ) . '" />' . "\n";
			}
		}

		// Raw output should follow all other output.
		$raw = $this->get_string_meta( '_headspace_raw' );

		if ( '' !== $raw ) {
			$output[] = $raw;
		}

		// Output whatever we've built.
		if ( ! empty( $output ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo "\n<!-- Escape HeadSpace2 by Erick Hitter; https://ethitter.com/plugins/ -->\n" . implode( "\n", $output ) . "\n<!-- Escape HeadSpace2 -->\n";
		}
	}

	/**
	 * Add custom footer content
	 */
	public function action_wp_footer() {
		// Applies only to individual post objects.
		if ( ! is_singular() ) {
			return;
		}

		$output = $this->get_string_meta( '_headspace_raw_footer' );

		if ( '' !== $output ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo $output . "\n";
		}
	}
}

ETH_Escape_HeadSpace2::get_instance();
