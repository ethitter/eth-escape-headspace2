<?php
/**
 * Test plugin output.
 *
 * @package ETH_Escape_HeadSpace2
 */

/**
 * Class Test_ETH_Escape_HeadSpace2.
 */
class Test_ETH_Escape_HeadSpace2 extends WP_UnitTestCase {
	/**
	 * Plugin instance.
	 *
	 * @var ETH_Escape_HeadSpace2
	 */
	protected $plugin;

	/**
	 * Post with HeadSpace data.
	 *
	 * @var int
	 */
	protected $post_id;

	/**
	 * Post without HeadSpace data.
	 *
	 * @var int
	 */
	protected $plain_post_id;

	/**
	 * Prepare fixtures.
	 */
	public function set_up() {
		parent::set_up();

		$this->plugin = ETH_Escape_HeadSpace2::get_instance();

		// Older first, so that the post with data is first in archive loops.
		$this->plain_post_id = self::factory()->post->create(
			array(
				'post_title' => 'Plain post',
				'post_date'  => '2020-01-01 00:00:00',
			)
		);
		$this->post_id       = self::factory()->post->create(
			array(
				'post_title' => 'Original title',
				'post_date'  => '2021-01-01 00:00:00',
			)
		);
	}

	/**
	 * Capture output of a plugin method.
	 *
	 * @param string $method Method name.
	 * @return string
	 */
	protected function capture( $method ) {
		ob_start();
		$this->plugin->$method();
		return ob_get_clean();
	}

	/**
	 * Capture robots tag rendered by Core.
	 *
	 * @return string
	 */
	protected function capture_wp_robots() {
		ob_start();
		wp_robots();
		return ob_get_clean();
	}

	/**
	 * Test that hooks are registered when HeadSpace2 is absent.
	 */
	public function test_hooks_registered() {
		$this->assertSame( 10, has_action( 'plugins_loaded', array( $this->plugin, 'maybe_add_hooks' ) ) );
		$this->assertSame( 10, has_action( 'init', array( $this->plugin, 'load_textdomain' ) ) );
		$this->assertSame( 10, has_filter( 'pre_get_document_title', array( $this->plugin, 'filter_pre_get_document_title' ) ) );
		$this->assertSame( 10, has_filter( 'wp_title', array( $this->plugin, 'filter_wp_title' ) ) );
		$this->assertSame( 10, has_filter( 'wp_robots', array( $this->plugin, 'filter_wp_robots' ) ) );
		$this->assertSame( 10, has_action( 'wp_head', array( $this->plugin, 'action_wp_head' ) ) );
		$this->assertSame( 10, has_action( 'wp_footer', array( $this->plugin, 'action_wp_footer' ) ) );
	}

	/**
	 * Test that loading translations does not trigger notices.
	 */
	public function test_load_textdomain() {
		$this->plugin->load_textdomain();

		$this->assertSame( 'ETH Escape HeadSpace2', __( 'ETH Escape HeadSpace2', 'eth-escape-headspace2' ) );
	}

	/**
	 * Test that nothing is output for a post without HeadSpace data.
	 */
	public function test_no_data() {
		$this->go_to( get_permalink( $this->plain_post_id ) );

		$this->assertSame( '', $this->capture( 'action_wp_head' ) );
		$this->assertSame( '', $this->capture( 'action_wp_footer' ) );
		$this->assertSame( 'Unfiltered', $this->plugin->filter_pre_get_document_title( 'Unfiltered' ) );
		$this->assertSame( 'Unfiltered', $this->plugin->filter_wp_title( 'Unfiltered', '|', 'right' ) );
		$this->assertSame( array( 'a' => true ), $this->plugin->filter_wp_robots( array( 'a' => true ) ) );
	}

	/**
	 * Test description and keywords.
	 */
	public function test_meta_tags() {
		update_post_meta( $this->post_id, '_headspace_description', 'A "quoted" description' );
		update_post_meta( $this->post_id, '_headspace_metakey', 'one, two' );

		$this->go_to( get_permalink( $this->post_id ) );

		$this->assertSame(
			"\n<!-- Escape HeadSpace2 by Erick Hitter; https://ethitter.com/plugins/ -->\n"
			. '<meta name="description" content="A &quot;quoted&quot; description" />' . "\n"
			. '<meta name="keywords" content="one, two" />'
			. "\n<!-- Escape HeadSpace2 -->\n",
			$this->capture( 'action_wp_head' )
		);
	}

	/**
	 * Test scripts, stylesheets, and raw header content.
	 */
	public function test_scripts_stylesheets_and_raw() {
		add_post_meta( $this->post_id, '_headspace_scripts', 'https://example.com/one.js' );
		add_post_meta( $this->post_id, '_headspace_scripts', 'https://example.com/two.js' );
		add_post_meta( $this->post_id, '_headspace_stylesheets', 'https://example.com/style.css' );
		update_post_meta( $this->post_id, '_headspace_raw', '<meta name="custom" content="raw" />' );

		$this->go_to( get_permalink( $this->post_id ) );

		$this->assertSame(
			"\n<!-- Escape HeadSpace2 by Erick Hitter; https://ethitter.com/plugins/ -->\n"
			. '<script type="text/javascript" src="https://example.com/one.js"></script>' . "\n"
			. '<script type="text/javascript" src="https://example.com/two.js"></script>' . "\n"
			. '<link rel="stylesheet" href="https://example.com/style.css" type="text/css" />' . "\n"
			. '<meta name="custom" content="raw" />'
			. "\n<!-- Escape HeadSpace2 -->\n",
			$this->capture( 'action_wp_head' )
		);
	}

	/**
	 * Test that unexpected, non-string values are ignored without errors.
	 */
	public function test_non_string_values_ignored() {
		update_post_meta( $this->post_id, '_headspace_description', array( 'unexpected' ) );
		update_post_meta( $this->post_id, '_headspace_raw', array( 'unexpected' ) );
		update_post_meta( $this->post_id, '_headspace_raw_footer', array( 'unexpected' ) );
		update_post_meta( $this->post_id, '_headspace_page_title', array( 'unexpected' ) );
		add_post_meta( $this->post_id, '_headspace_scripts', array( 'unexpected' ) );

		$this->go_to( get_permalink( $this->post_id ) );

		$this->assertSame( '', $this->capture( 'action_wp_head' ) );
		$this->assertSame( '', $this->capture( 'action_wp_footer' ) );
		$this->assertSame( 'Unfiltered', $this->plugin->filter_pre_get_document_title( 'Unfiltered' ) );
	}

	/**
	 * Robots combinations.
	 *
	 * @return array
	 */
	public function data_robots() {
		return array(
			'noindex only adds follow' => array(
				array( 'noindex' ),
				array( 'noindex', 'follow' ),
			),
			'nofollow only'            => array(
				array( 'nofollow' ),
				array( 'nofollow' ),
			),
			'noindex and nofollow'     => array(
				array( 'noindex', 'nofollow' ),
				array( 'noindex', 'nofollow' ),
			),
			'all'                      => array(
				array( 'noydir', 'noodp', 'noarchive', 'nofollow', 'noindex' ),
				array( 'noindex', 'nofollow', 'noarchive', 'noodp', 'noydir' ),
			),
		);
	}

	/**
	 * Test robots directives added to Core's tag in WP 5.7+.
	 *
	 * @dataProvider data_robots
	 *
	 * @param array $set      Directives to set.
	 * @param array $expected Expected directives, in order.
	 */
	public function test_robots_via_core( $set, $expected ) {
		if ( ! function_exists( 'wp_robots' ) ) {
			$this->markTestSkipped( 'Requires WP 5.7.' );
		}

		foreach ( $set as $directive ) {
			update_post_meta( $this->post_id, '_headspace_' . $directive, '1' );
		}

		$this->go_to( get_permalink( $this->post_id ) );

		$this->assertSame(
			array_fill_keys( $expected, true ),
			$this->plugin->filter_wp_robots( array() )
		);

		// Directives are in Core's tag, not duplicated in the plugin's output.
		$tag = $this->capture_wp_robots();

		foreach ( $expected as $directive ) {
			$this->assertRegExpCompat( '#<meta name=.robots. content=.[^>]*\b' . $directive . '\b#', $tag );
		}

		$this->assertSame( 1, substr_count( $tag, '<meta' ) );
		$this->assertSame( '', $this->capture( 'action_wp_head' ) );
	}

	/**
	 * Test that "follow" is not added when another source sets "nofollow".
	 */
	public function test_robots_via_core_no_contradiction() {
		update_post_meta( $this->post_id, '_headspace_noindex', '1' );

		$this->go_to( get_permalink( $this->post_id ) );

		$this->assertSame(
			array(
				'nofollow' => true,
				'noindex'  => true,
			),
			$this->plugin->filter_wp_robots( array( 'nofollow' => true ) )
		);
	}

	/**
	 * Test robots tag rendered by the plugin, as in WP before 5.7 or when
	 * Core's tag is removed.
	 *
	 * @dataProvider data_robots
	 *
	 * @param array $set      Directives to set.
	 * @param array $expected Expected directives, in order.
	 */
	public function test_robots_legacy( $set, $expected ) {
		remove_action( 'wp_head', 'wp_robots', 1 );

		foreach ( $set as $directive ) {
			update_post_meta( $this->post_id, '_headspace_' . $directive, '1' );
		}

		$this->go_to( get_permalink( $this->post_id ) );

		$this->assertSame(
			"\n<!-- Escape HeadSpace2 by Erick Hitter; https://ethitter.com/plugins/ -->\n"
			. '<meta name="robots" content="' . implode( ',', $expected ) . '" />' . "\n"
			. "\n<!-- Escape HeadSpace2 -->\n",
			$this->capture( 'action_wp_head' )
		);
	}

	/**
	 * Test custom titles.
	 */
	public function test_titles() {
		update_post_meta( $this->post_id, '_headspace_page_title', 'Custom <title>' );

		$this->go_to( get_permalink( $this->post_id ) );

		$this->assertSame( 'Custom &lt;title&gt;', wp_get_document_title() );
		$this->assertSame( 'Custom &lt;title&gt; | ', $this->plugin->filter_wp_title( 'Unfiltered', '|', 'right' ) );
		$this->assertSame( ' | Custom &lt;title&gt;', $this->plugin->filter_wp_title( 'Unfiltered', '|', '' ) );
		$this->assertSame( 0, strpos( wp_title( '|', false, 'right' ), 'Custom &lt;title&gt; | ' ) );
	}

	/**
	 * Test raw footer content.
	 */
	public function test_footer() {
		update_post_meta( $this->post_id, '_headspace_raw_footer', '<script>var footer = true;</script>' );

		$this->go_to( get_permalink( $this->post_id ) );

		$this->assertSame( "<script>var footer = true;</script>\n", $this->capture( 'action_wp_footer' ) );
	}

	/**
	 * Test that a post's data is not used on non-singular views.
	 */
	public function test_not_applied_to_archives() {
		update_post_meta( $this->post_id, '_headspace_page_title', 'Custom title' );
		update_post_meta( $this->post_id, '_headspace_description', 'Description' );
		update_post_meta( $this->post_id, '_headspace_noindex', '1' );
		update_post_meta( $this->post_id, '_headspace_raw_footer', 'Footer' );

		$this->go_to( home_url( '/' ) );

		// Mimic a theme that has started the loop, making this the global post.
		$this->assertTrue( have_posts() );
		the_post();
		$this->assertSame( $this->post_id, get_the_ID() );

		$this->assertFalse( strpos( wp_get_document_title(), 'Custom title' ) );
		$this->assertSame( 'Unfiltered', $this->plugin->filter_wp_title( 'Unfiltered', '|', 'right' ) );
		$this->assertSame( array(), $this->plugin->filter_wp_robots( array() ) );
		$this->assertSame( '', $this->capture( 'action_wp_head' ) );
		$this->assertSame( '', $this->capture( 'action_wp_footer' ) );
	}

	/**
	 * Test that the queried post is used, even if a secondary loop has
	 * changed the global post.
	 */
	public function test_uses_queried_post() {
		update_post_meta( $this->post_id, '_headspace_raw_footer', 'Footer' );

		$this->go_to( get_permalink( $this->post_id ) );

		$GLOBALS['post'] = get_post( $this->plain_post_id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		$this->assertSame( "Footer\n", $this->capture( 'action_wp_footer' ) );
	}

	/**
	 * Test that plugin defers to HeadSpace2 when it is active.
	 *
	 * Declares HeadSpace2's class, so this must remain the last test.
	 */
	public function test_zz_defers_to_headspace2() {
		$hooks = array( 'init', 'pre_get_document_title', 'wp_title', 'wp_robots', 'wp_head', 'wp_footer' );

		foreach ( $hooks as $hook ) {
			remove_all_filters( $hook );
		}

		if ( ! class_exists( 'HeadSpace_Plugin', false ) ) {
			eval( 'class HeadSpace_Plugin {}' ); // phpcs:ignore Squiz.PHP.Eval.Discouraged
		}

		$this->plugin->maybe_add_hooks();

		foreach ( $hooks as $hook ) {
			$this->assertFalse( has_filter( $hook ), $hook );
		}
	}

	/**
	 * Regular-expression assertion that works across PHPUnit versions.
	 *
	 * @param string $pattern Pattern.
	 * @param string $subject Subject.
	 */
	protected function assertRegExpCompat( $pattern, $subject ) {
		$this->assertSame( 1, preg_match( $pattern, $subject ), $subject . ' does not match ' . $pattern );
	}
}
