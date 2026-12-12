<?php
/**
 * Smarfle Before & After: keeps the before and after photos the owner chose in Smarfle (one call a week), and shows
 * them as a block, an Elementor widget or a shortcode. Each job carries only its service, city and month.
 *
 * @package Smarfle_Before_After
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/class-smarfle-before-after-render.php';

/**
 * The plugin.
 */
final class Smarfle_Before_After {

	const SLUG     = 'smarfle-before-after';
	const OPTION   = 'smarfle_before_after';
	const MAX_AGE  = 30 * DAY_IN_SECONDS;
	const MAX_JOBS = 60;
	const PER_SIDE = 4;
	const MANUAL   = 'smarfle_ba_manual_refresh';
	const AUTOLOAD = 'smarfle_ba_first_fetch';

	/**
	 * Hooks, once the shared core has loaded.
	 */
	public static function init() {
		$core = class_exists( 'Smarfle_Core', false ) ? Smarfle_Core::instance() : null;
		if ( ! $core ) {
			return;
		}
		$core->register_plugin(
			self::SLUG,
			array(
				'name'            => 'Before & After',
				'version'         => SMARFLE_BEFORE_AFTER_VERSION,
				'section'         => array( __CLASS__, 'render_section' ),
				'credit_question' => array( __CLASS__, 'credit_question' ),
			)
		);
		add_action( 'init', array( __CLASS__, 'register_blocks' ) );
		add_action( 'elementor/widgets/register', array( __CLASS__, 'register_elementor' ) );
		add_action( 'smarfle_after_connect', array( __CLASS__, 'refresh' ) );
		add_action( 'smarfle_weekly', array( __CLASS__, 'refresh' ) );
		add_action( 'smarfle_disconnected', array( __CLASS__, 'forget' ) );
		add_action( 'admin_init', array( __CLASS__, 'first_fetch' ) );
		add_action( 'admin_post_smarfle_ba_refresh', array( __CLASS__, 'handle_refresh' ) );
		add_filter( 'smarfle_page_notices', array( __CLASS__, 'page_notices' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( SMARFLE_BEFORE_AFTER_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * The question asked before the "Powered by Smarfle" line can show under this plugin's blocks.
	 *
	 * @return string
	 */
	public static function credit_question() {
		return __( 'Show a small "Powered by Smarfle" line under your Smarfle before and after gallery?', 'smarfle-before-after' );
	}

	/**
	 * "Settings" next to Deactivate on the Plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=' . Smarfle_Core::PAGE ) ) . '">' . esc_html__( 'Settings', 'smarfle-before-after' ) . '</a>' );
		return $links;
	}

	/* ------------------------------------------------------------------ The saved gallery */

	/**
	 * The saved gallery: data (Smarfle's answer, cleaned), fetched_at.
	 *
	 * @return array
	 */
	public static function saved() {
		$s = get_option( self::OPTION, array() );
		return is_array( $s ) ? $s : array();
	}

	/**
	 * The saved gallery, or an empty array when there is none or it is older than 30 days (then nothing is shown).
	 *
	 * @return array business, jobs.
	 */
	public static function data() {
		$s = self::saved();
		if ( empty( $s['data'] ) || empty( $s['fetched_at'] ) || (int) $s['fetched_at'] < time() - self::MAX_AGE ) {
			return array();
		}
		return $s['data'];
	}

	/**
	 * Fetches the gallery from Smarfle (the weekly call). Keeps the saved copy when Smarfle cannot answer or the account
	 * is inactive (then the copy hides by itself after 30 days).
	 *
	 * @return array The API answer.
	 */
	public static function refresh() {
		$core = Smarfle_Core::instance();
		if ( ! $core->is_connected() ) {
			return array( 'ok' => false );
		}
		$res = Smarfle_Api::call( 'GET', '/gallery', null, array( 'type' => 'gallery' ) );
		if ( $res['ok'] && isset( $res['data']['jobs'] ) && is_array( $res['data']['jobs'] ) ) {
			update_option(
				self::OPTION,
				array(
					'data'       => self::clean( $res['data'] ),
					'fetched_at' => time(),
				),
				false
			);
		}
		return $res;
	}

	/**
	 * Keeps only what the gallery shows, sanitized: per job a short id, the service, the city, the state, the month and
	 * up to four photos a side. Smarfle sends nothing else (no customer, street or job title); anything extra is dropped.
	 *
	 * @param array $d Smarfle's answer.
	 * @return array
	 */
	public static function clean( $d ) {
		$jobs = array();
		foreach ( $d['jobs'] as $j ) {
			if ( ! is_array( $j ) ) {
				continue;
			}
			$before = self::photos( isset( $j['before'] ) ? $j['before'] : array() );
			$after  = self::photos( isset( $j['after'] ) ? $j['after'] : array() );
			if ( empty( $before ) && empty( $after ) ) {
				continue;
			}
			$month  = isset( $j['month'] ) ? (string) $j['month'] : '';
			$jobs[] = array(
				'id'      => isset( $j['id'] ) ? substr( preg_replace( '/[^a-z0-9]/', '', strtolower( (string) $j['id'] ) ), 0, 24 ) : '',
				'service' => isset( $j['service'] ) ? sanitize_text_field( (string) $j['service'] ) : '',
				'city'    => isset( $j['city'] ) ? sanitize_text_field( (string) $j['city'] ) : '',
				'state'   => isset( $j['state'] ) ? sanitize_text_field( (string) $j['state'] ) : '',
				'month'   => preg_match( '/^\d{4}-(0[1-9]|1[0-2])$/', $month ) ? $month : '',
				'before'  => $before,
				'after'   => $after,
			);
			if ( count( $jobs ) >= self::MAX_JOBS ) {
				break;
			}
		}
		return array(
			'business' => array( 'name' => isset( $d['business']['name'] ) ? sanitize_text_field( (string) $d['business']['name'] ) : '' ),
			'jobs'     => $jobs,
		);
	}

	/**
	 * Photo addresses that are safe to show: image files over https (plain http only from this site's own address or
	 * the Smarfle address it is pointed at, for a local test setup), at most four.
	 *
	 * @param mixed $urls Addresses.
	 * @return string[]
	 */
	private static function photos( $urls ) {
		$out = array();
		foreach ( is_array( $urls ) ? $urls : array() as $url ) {
			$url = esc_url_raw( (string) $url, array( 'http', 'https' ) );
			if ( '' === $url || ! self::is_image_url( $url ) || in_array( $url, $out, true ) ) {
				continue;
			}
			$out[] = $url;
			if ( count( $out ) >= self::PER_SIDE ) {
				break;
			}
		}
		return $out;
	}

	/**
	 * True for an image file address the gallery may load.
	 *
	 * @param string $url Address.
	 * @return bool
	 */
	public static function is_image_url( $url ) {
		$p = wp_parse_url( $url );
		if ( empty( $p['host'] ) || empty( $p['path'] ) || empty( $p['scheme'] ) || ! preg_match( '/\.(jpe?g|png|webp)$/i', $p['path'] ) ) {
			return false;
		}
		if ( 'https' === $p['scheme'] ) {
			return true;
		}
		$local = array( wp_parse_url( home_url(), PHP_URL_HOST ), wp_parse_url( Smarfle_Core::instance()->api_base(), PHP_URL_HOST ) );
		return 'http' === $p['scheme'] && in_array( $p['host'], $local, true );
	}

	/**
	 * The connection is gone: drop the saved gallery.
	 */
	public static function forget() {
		delete_option( self::OPTION );
	}

	/**
	 * Installed on a site that is already connected (another Smarfle plugin connected it): fetch once, on the next
	 * admin page, at most once an hour.
	 */
	public static function first_fetch() {
		$core = Smarfle_Core::instance();
		if ( ! current_user_can( 'manage_options' ) || ! $core->is_connected() || ! empty( self::saved() ) || get_transient( self::AUTOLOAD ) ) {
			return;
		}
		set_transient( self::AUTOLOAD, 1, HOUR_IN_SECONDS );
		self::refresh();
	}

	/* ------------------------------------------------------------------ Block, shortcode, Elementor */

	/**
	 * Registers the block (drawn on the server) and the shortcode.
	 */
	public static function register_blocks() {
		$url = plugins_url( 'assets/', SMARFLE_BEFORE_AFTER_FILE );
		$min = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';
		wp_register_style( 'smarfle-before-after', $url . 'gallery' . $min . '.css', array(), SMARFLE_BEFORE_AFTER_VERSION );
		wp_register_script( 'smarfle-before-after', $url . 'gallery' . $min . '.js', array(), SMARFLE_BEFORE_AFTER_VERSION, array( 'in_footer' => true ) );
		wp_register_script(
			'smarfle-before-after-editor',
			$url . 'editor' . $min . '.js',
			array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ),
			SMARFLE_BEFORE_AFTER_VERSION,
			array( 'in_footer' => true )
		);
		if ( is_admin() ) {
			wp_add_inline_script( 'smarfle-before-after-editor', 'window.smarfleBeforeAfter = ' . wp_json_encode( Smarfle_Before_After_Render::editor_data() ) . ';', 'before' );
		}
		wp_set_script_translations( 'smarfle-before-after-editor', 'smarfle-before-after' );
		register_block_type( SMARFLE_BEFORE_AFTER_DIR . '/blocks/before-after', array( 'render_callback' => array( 'Smarfle_Before_After_Render', 'block' ) ) );
		add_shortcode( 'smarfle_before_after', array( 'Smarfle_Before_After_Render', 'shortcode' ) );
	}

	/**
	 * Elementor widget (only when Elementor is active).
	 *
	 * @param object $widgets_manager Elementor's widgets manager.
	 */
	public static function register_elementor( $widgets_manager ) {
		require_once __DIR__ . '/elementor/class-smarfle-before-after-elementor.php';
		$widgets_manager->register( new Smarfle_Before_After_Elementor() );
	}

	/* ------------------------------------------------------------------ The Smarfle page */

	/**
	 * Messages for this plugin's button.
	 *
	 * @param array $notices Notices.
	 * @return array
	 */
	public static function page_notices( $notices ) {
		$notices['ba_refreshed'] = array( 'success', __( 'Before and after photos refreshed from Smarfle.', 'smarfle-before-after' ) );
		$notices['ba_wait']      = array( 'warning', __( 'The gallery can be refreshed once a week; it also refreshes by itself every week.', 'smarfle-before-after' ) );
		$notices['ba_failed']    = array( 'error', __( 'Smarfle did not answer. Your saved photos stay; try again later.', 'smarfle-before-after' ) );
		return $notices;
	}

	/**
	 * The Before & After checklist.
	 *
	 * @param Smarfle_Core $core The core.
	 */
	public static function render_section( $core ) {
		$saved = self::saved();
		$data  = self::data();
		echo '<h2>' . esc_html__( 'Before & After', 'smarfle-before-after' ) . '</h2>';
		echo '<ol class="smarfle-checklist">';

		echo '<li><strong>' . esc_html__( 'Photos from your jobs', 'smarfle-before-after' ) . '</strong><br>';
		if ( ! $core->is_connected() ) {
			echo esc_html__( 'Connect to Smarfle above. Until then, the block shows sample photos to you only; visitors see nothing.', 'smarfle-before-after' );
		} elseif ( empty( $data['jobs'] ) ) {
			if ( ! empty( $saved['fetched_at'] ) && (int) $saved['fetched_at'] < time() - self::MAX_AGE ) {
				echo esc_html__( 'Your saved photos are over 30 days old, so they are hidden. Smarfle has not answered since.', 'smarfle-before-after' );
			} else {
				echo esc_html__( 'No photos are on your website yet. In Smarfle, open a job, tap a photo you marked Before or After and press "Show on website". Then press Refresh gallery here.', 'smarfle-before-after' ) . ' <a href="' . esc_url( $core->app_url( '/jobs' ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Open your jobs in Smarfle', 'smarfle-before-after' ) . '</a>';
			}
		} else {
			$photos = 0;
			foreach ( $data['jobs'] as $j ) {
				$photos += count( $j['before'] ) + count( $j['after'] );
			}
			echo '<span class="smarfle-checklist__done">' . esc_html(
				sprintf(
					/* translators: 1: number of photos, 2: number of jobs, 3: how long ago they were refreshed. */
					__( '%1$d photos from %2$d jobs saved, refreshed %3$s ago.', 'smarfle-before-after' ),
					$photos,
					count( $data['jobs'] ),
					human_time_diff( (int) $saved['fetched_at'] )
				)
			) . '</span> ' . esc_html__( 'To add more, press "Show on website" on a job\'s Before or After photo in Smarfle.', 'smarfle-before-after' );
		}
		if ( $core->is_connected() ) {
			echo '<div class="smarfle-checklist__step-actions">';
			$core->post_button( 'smarfle_ba_refresh', __( 'Refresh gallery', 'smarfle-before-after' ) );
			echo '</div>';
		}
		echo '</li>';

		echo '<li><strong>' . esc_html__( 'Show them', 'smarfle-before-after' ) . '</strong><br>';
		echo esc_html__( 'Add the "Smarfle before & after" block to any page (also an Elementor widget and the [smarfle_before_after] shortcode). Visitors can filter by service and city. On a service page, jobs of that service come first; set a service or city on the block to show only those.', 'smarfle-before-after' ) . '</li>';

		echo '<li><strong>' . esc_html__( 'Privacy', 'smarfle-before-after' ) . '</strong><br>';
		echo esc_html__( 'Only photos you chose in Smarfle appear, with the service, the city and the month. Never the customer\'s name, the street address or your job notes. Smarfle accepts only photos taken or added in the app, which carry no location data.', 'smarfle-before-after' ) . '</li>';
		echo '</ol>';
	}

	/**
	 * Refresh gallery (once a week).
	 */
	public static function handle_refresh() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'smarfle-before-after' ), 403 );
		}
		check_admin_referer( 'smarfle_ba_refresh' );
		$core = Smarfle_Core::instance();
		if ( get_transient( self::MANUAL ) ) {
			$core->redirect_page( 'ba_wait' );
		}
		set_transient( self::MANUAL, 1, WEEK_IN_SECONDS );
		$res = self::refresh();
		$core->redirect_page( $res['ok'] ? 'ba_refreshed' : 'ba_failed' );
	}
}
