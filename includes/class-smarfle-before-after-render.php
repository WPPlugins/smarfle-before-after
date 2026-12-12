<?php
/**
 * One renderer for the gallery: the Gutenberg block, the Elementor widget and the shortcode. Each job shows its
 * before and after photos with the service, the city and the month, and nothing about the customer.
 *
 * @package Smarfle_Before_After
 */

defined( 'ABSPATH' ) || exit;

/**
 * Renders the before and after gallery.
 */
final class Smarfle_Before_After_Render {

	/* ------------------------------------------------------------------ Entry points */

	/**
	 * Block render callback.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public static function block( $attributes ) {
		$a            = is_array( $attributes ) ? $attributes : array();
		$a['wrapper'] = true;
		return self::gallery( $a );
	}

	/**
	 * [smarfle_before_after heading="" layout="pairs" count="9" service="" city="" filters="yes" captions="yes"]
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$a = shortcode_atts(
			array(
				'heading'  => '',
				'layout'   => 'pairs',
				'count'    => 9,
				'service'  => '',
				'city'     => '',
				'filters'  => 'yes',
				'captions' => 'yes',
			),
			$atts,
			'smarfle_before_after'
		);
		return self::gallery(
			array(
				'heading'      => $a['heading'],
				'layout'       => $a['layout'],
				'count'        => $a['count'],
				'service'      => $a['service'],
				'city'         => $a['city'],
				'showFilters'  => 'no' !== $a['filters'],
				'showCaptions' => 'no' !== $a['captions'],
			)
		);
	}

	/**
	 * Services and cities for the block editor and Elementor (names from the saved gallery).
	 *
	 * @return array
	 */
	public static function editor_data() {
		$core = Smarfle_Core::instance();
		$jobs = Smarfle_Before_After::data()['jobs'] ?? array();
		return array(
			'connected' => $core && $core->is_connected(),
			'services'  => self::distinct( $jobs, 'service' ),
			'cities'    => self::distinct( $jobs, 'city' ),
		);
	}

	/* ------------------------------------------------------------------ The gallery */

	/**
	 * The gallery.
	 *
	 * @param array $a heading, layout, count, service, city, showFilters, showCaptions, wrapper (drawn as a block).
	 * @return string
	 */
	public static function gallery( $a ) {
		$core   = Smarfle_Core::instance();
		$layout = isset( $a['layout'] ) && 'slider' === $a['layout'] ? 'slider' : 'pairs';
		$count  = max( 1, min( 24, (int) ( isset( $a['count'] ) ? $a['count'] : 9 ) ) );
		$only_s = isset( $a['service'] ) ? sanitize_text_field( (string) $a['service'] ) : '';
		$only_c = isset( $a['city'] ) ? sanitize_text_field( (string) $a['city'] ) : '';
		$jobs   = Smarfle_Before_After::data()['jobs'] ?? array();
		$sample = false;

		if ( ! $core->is_connected() || empty( $jobs ) ) {
			// Owners see sample photos (marked) so they can place and style the block; visitors see nothing.
			if ( ! current_user_can( 'edit_posts' ) ) {
				return '';
			}
			$jobs   = self::sample();
			$sample = true;
			$only_s = '';
			$only_c = '';
		}

		// The block's own service or city shows only those jobs.
		$jobs = array_values(
			array_filter(
				$jobs,
				function ( $j ) use ( $only_s, $only_c ) {
					return ( '' === $only_s || self::key( $j['service'] ) === self::key( $only_s ) ) && ( '' === $only_c || self::key( $j['city'] ) === self::key( $only_c ) );
				}
			)
		);
		if ( empty( $jobs ) ) {
			return '';
		}
		// On a service page, that service's jobs come first.
		if ( '' === $only_s ) {
			$jobs = self::lead_with_page_service( $jobs );
		}

		wp_enqueue_style( 'smarfle-before-after' );
		wp_enqueue_script( 'smarfle-before-after' );
		$heading  = isset( $a['heading'] ) ? sanitize_text_field( (string) $a['heading'] ) : '';
		$filters  = ! isset( $a['showFilters'] ) || (bool) $a['showFilters'];
		$captions = ! isset( $a['showCaptions'] ) || (bool) $a['showCaptions'];

		$attrs = array(
			'class'      => 'smarfle-ba smarfle-ba--' . $layout,
			'data-count' => (string) $count,
		);
		if ( '' !== $heading ) {
			$attrs['aria-label'] = $heading;
		}
		// As a block, the editor's settings (wide or full width, extra CSS class) apply to the gallery itself.
		if ( ! empty( $a['wrapper'] ) && function_exists( 'get_block_wrapper_attributes' ) ) {
			$open = get_block_wrapper_attributes( $attrs );
		} else {
			$open = '';
			foreach ( $attrs as $name => $value ) {
				$open .= ' ' . $name . '="' . esc_attr( $value ) . '"';
			}
		}
		$html = '<section ' . trim( $open ) . '>';
		if ( $sample ) {
			$html .= '<p class="smarfle-ba__sample">' . esc_html(
				$core->is_connected()
					? __( 'Sample photos, shown only to you: no job photos are on your website yet. In Smarfle, press "Show on website" on a job\'s Before or After photo. Visitors see nothing until then.', 'smarfle-before-after' )
					: __( 'Sample photos, shown only to you: connect Smarfle (Smarfle menu) to show before and after photos from your jobs. Visitors see nothing until then.', 'smarfle-before-after' )
			) . '</p>';
		}
		if ( '' !== $heading ) {
			$html .= '<h2 class="smarfle-ba__heading">' . esc_html( $heading ) . '</h2>';
		}
		if ( $filters ) {
			$html .= self::filters( $jobs, '' === $only_s, '' === $only_c );
		}
		$html .= '<ul class="smarfle-ba__grid">';
		foreach ( $jobs as $i => $j ) {
			$html .= self::job( $j, $layout, $captions, $i >= $count );
		}
		$html .= '</ul>';
		$html .= '<p class="smarfle-ba__none" hidden>' . esc_html__( 'No photos match. Try another service or area.', 'smarfle-before-after' ) . '</p>';
		$html .= '<p class="smarfle-ba__actions"><button type="button" class="smarfle-ba__more wp-element-button"' . ( count( $jobs ) > $count ? '' : ' hidden' ) . '>' . esc_html__( 'Show more photos', 'smarfle-before-after' ) . '</button></p>';
		$html .= '</section>' . $core->credit_html( 'smarfle-before-after' );
		return $html;
	}

	/**
	 * Filter buttons for service and city (only where there is more than one to choose from).
	 *
	 * @param array $jobs     Jobs.
	 * @param bool  $services Offer the service filter.
	 * @param bool  $cities   Offer the city filter.
	 * @return string
	 */
	private static function filters( $jobs, $services, $cities ) {
		$groups = array();
		if ( $services ) {
			$names = self::distinct( $jobs, 'service' );
			if ( count( $names ) > 1 ) {
				$groups['service'] = array( __( 'Filter by service', 'smarfle-before-after' ), __( 'All services', 'smarfle-before-after' ), $names );
			}
		}
		if ( $cities ) {
			$names = self::distinct( $jobs, 'city' );
			if ( count( $names ) > 1 ) {
				$groups['city'] = array( __( 'Filter by area', 'smarfle-before-after' ), __( 'All areas', 'smarfle-before-after' ), $names );
			}
		}
		if ( empty( $groups ) ) {
			return '';
		}
		$html = '<div class="smarfle-ba__filters">';
		foreach ( $groups as $key => $g ) {
			$html .= '<div class="smarfle-ba__filter" role="group" aria-label="' . esc_attr( $g[0] ) . '" data-key="' . esc_attr( $key ) . '">';
			$html .= '<button type="button" class="smarfle-ba__chip" data-value="" aria-pressed="true">' . esc_html( $g[1] ) . '</button>';
			foreach ( $g[2] as $name ) {
				$html .= '<button type="button" class="smarfle-ba__chip" data-value="' . esc_attr( self::key( $name ) ) . '" aria-pressed="false">' . esc_html( $name ) . '</button>';
			}
			$html .= '</div>';
		}
		return $html . '</div>';
	}

	/**
	 * One job.
	 *
	 * @param array  $j        Job.
	 * @param string $layout   pairs or slider.
	 * @param bool   $captions Show the service, city and month.
	 * @param bool   $hidden   Beyond the first page (shown by "Show more photos").
	 * @return string
	 */
	private static function job( $j, $layout, $captions, $hidden ) {
		$where   = self::caption( $j );
		$caption = $captions && '' !== $where ? '<figcaption class="smarfle-ba__caption">' . esc_html( $where ) . '</figcaption>' : '';
		$label   = $where;
		$html    = '<li class="smarfle-ba__job" data-service="' . esc_attr( self::key( $j['service'] ) ) . '" data-city="' . esc_attr( self::key( $j['city'] ) ) . '"' . ( $hidden ? ' hidden' : '' ) . '>';
		$before  = isset( $j['before'][0] ) ? $j['before'][0] : null;
		$after   = isset( $j['after'][0] ) ? $j['after'][0] : null;

		if ( 'slider' === $layout && null !== $before && null !== $after ) {
			$html .= '<figure class="smarfle-ba__compare">';
			$html .= self::img( $before, 'before', $label, 'smarfle-ba__img smarfle-ba__img--before' );
			$html .= '<div class="smarfle-ba__reveal">' . self::img( $after, 'after', $label, 'smarfle-ba__img smarfle-ba__img--after' ) . '</div>';
			$html .= '<span class="smarfle-ba__label smarfle-ba__label--before" aria-hidden="true">' . esc_html__( 'Before', 'smarfle-before-after' ) . '</span>';
			$html .= '<span class="smarfle-ba__label smarfle-ba__label--after" aria-hidden="true">' . esc_html__( 'After', 'smarfle-before-after' ) . '</span>';
			$html .= '<span class="smarfle-ba__handle" aria-hidden="true"></span>';
			$html .= '<input type="range" class="smarfle-ba__range" min="0" max="100" value="50" aria-label="' . esc_attr__( 'Drag to compare the before and after photos', 'smarfle-before-after' ) . '">';
			$html .= '</figure>';
		} else {
			$html .= '<figure class="smarfle-ba__pair' . ( null === $before || null === $after ? ' smarfle-ba__pair--one' : '' ) . '">';
			foreach ( array(
				'before' => $before,
				'after'  => $after,
			) as $side => $url ) {
				if ( null === $url ) {
					continue;
				}
				$html .= '<div class="smarfle-ba__side">' . self::img( $url, $side, $label, 'smarfle-ba__img' ) . '<span class="smarfle-ba__label" aria-hidden="true">' . esc_html( 'before' === $side ? __( 'Before', 'smarfle-before-after' ) : __( 'After', 'smarfle-before-after' ) ) . '</span></div>';
			}
			$html .= '</figure>';
		}
		$html .= $caption;

		$extra = count( $j['before'] ) + count( $j['after'] ) - ( null !== $before ? 1 : 0 ) - ( null !== $after ? 1 : 0 );
		if ( $extra > 0 ) {
			$html .= '<details class="smarfle-ba__all"><summary>' . esc_html(
				sprintf(
					/* translators: %d: number of photos of this job. */
					__( 'See all %d photos', 'smarfle-before-after' ),
					count( $j['before'] ) + count( $j['after'] )
				)
			) . '</summary><div class="smarfle-ba__all-grid">';
			foreach ( array( 'before', 'after' ) as $side ) {
				foreach ( $j[ $side ] as $url ) {
					$html .= '<div class="smarfle-ba__side">' . self::img( $url, $side, $label, 'smarfle-ba__img' ) . '<span class="smarfle-ba__label" aria-hidden="true">' . esc_html( 'before' === $side ? __( 'Before', 'smarfle-before-after' ) : __( 'After', 'smarfle-before-after' ) ) . '</span></div>';
				}
			}
			$html .= '</div></details>';
		}
		return $html . '</li>';
	}

	/**
	 * One photo (or, in the owner's sample, a grey stand-in).
	 *
	 * @param string $url   Address ('' for a sample).
	 * @param string $side  before or after.
	 * @param string $where Service and place, for the alt text.
	 * @param string $classes CSS classes.
	 * @return string
	 */
	private static function img( $url, $side, $where, $classes ) {
		$word = 'before' === $side ? __( 'Before', 'smarfle-before-after' ) : __( 'After', 'smarfle-before-after' );
		if ( '' === $url ) {
			return '<span class="' . esc_attr( $classes ) . ' smarfle-ba__stand-in smarfle-ba__stand-in--' . esc_attr( $side ) . '"><span>' . esc_html(
				sprintf(
					/* translators: %s: Before or After. */
					__( '%s photo', 'smarfle-before-after' ),
					$word
				)
			) . '</span></span>';
		}
		$alt = '' !== $where
			/* translators: 1: Before or After, 2: the service and the place, for example "Deep cleaning, Tampa, FL". */
			? sprintf( __( '%1$s: %2$s', 'smarfle-before-after' ), $word, $where )
			/* translators: %s: Before or After. */
			: sprintf( __( '%s photo', 'smarfle-before-after' ), $word );
		return '<img class="' . esc_attr( $classes ) . '" src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '" loading="lazy" decoding="async" referrerpolicy="no-referrer">';
	}

	/* ------------------------------------------------------------------ Pieces */

	/**
	 * "Deep cleaning · Tampa, FL · November 2026" (whatever of it is known).
	 *
	 * @param array $j Job.
	 * @return string
	 */
	private static function caption( $j ) {
		$parts = array();
		if ( '' !== $j['service'] ) {
			$parts[] = $j['service'];
		}
		$place = trim( $j['city'] . ( '' !== $j['city'] && '' !== $j['state'] ? ', ' : '' ) . ( '' !== $j['city'] ? $j['state'] : '' ) );
		if ( '' !== $place ) {
			$parts[] = $place;
		}
		if ( '' !== $j['month'] ) {
			// Mid-month noon, so no timezone can move it into the month before or after.
			$when = strtotime( $j['month'] . '-15 12:00:00' );
			if ( $when ) {
				$parts[] = date_i18n( 'F Y', $when );
			}
		}
		return implode( ' · ', $parts );
	}

	/**
	 * Lower-case form of a name, for matching and filter values.
	 *
	 * @param string $s Name.
	 * @return string
	 */
	private static function key( $s ) {
		$s = trim( (string) $s );
		return function_exists( 'mb_strtolower' ) ? mb_strtolower( $s ) : strtolower( $s );
	}

	/**
	 * The distinct names of one field, sorted.
	 *
	 * @param array  $jobs  Jobs.
	 * @param string $field service or city.
	 * @return string[]
	 */
	private static function distinct( $jobs, $field ) {
		$seen = array();
		foreach ( $jobs as $j ) {
			if ( ! empty( $j[ $field ] ) && ! isset( $seen[ self::key( $j[ $field ] ) ] ) ) {
				$seen[ self::key( $j[ $field ] ) ] = $j[ $field ];
			}
		}
		$names = array_values( $seen );
		natcasesort( $names );
		return array_values( $names );
	}

	/**
	 * Jobs of the service the page is about (its title names it) first, the rest after, each in their own order.
	 *
	 * @param array $jobs Jobs.
	 * @return array
	 */
	private static function lead_with_page_service( $jobs ) {
		$post  = get_post();
		$title = self::key( wp_strip_all_tags( $post ? get_the_title( $post ) : '' ) );
		if ( '' === $title ) {
			return $jobs;
		}
		$lead = '';
		foreach ( self::distinct( $jobs, 'service' ) as $name ) {
			$k = self::key( $name );
			if ( strlen( $k ) > strlen( $lead ) && false !== strpos( $title, $k ) ) {
				$lead = $k;
			}
		}
		if ( '' === $lead ) {
			return $jobs;
		}
		$first = array();
		$rest  = array();
		foreach ( $jobs as $j ) {
			if ( self::key( $j['service'] ) === $lead ) {
				$first[] = $j;
			} else {
				$rest[] = $j;
			}
		}
		return array_merge( $first, $rest );
	}

	/**
	 * Sample jobs for the owner's preview (never shown to visitors): grey stand-ins instead of photos.
	 *
	 * @return array
	 */
	private static function sample() {
		$rows = array(
			array( __( 'Deep cleaning', 'smarfle-before-after' ), 'Springfield' ),
			array( __( 'Lawn care', 'smarfle-before-after' ), 'Riverside' ),
			array( __( 'Deep cleaning', 'smarfle-before-after' ), 'Riverside' ),
		);
		$out  = array();
		foreach ( $rows as $i => $r ) {
			$out[] = array(
				'id'      => 'sample' . $i,
				'service' => $r[0],
				'city'    => $r[1],
				'state'   => '',
				'month'   => gmdate( 'Y-m', time() - $i * 30 * DAY_IN_SECONDS ),
				'before'  => array( '' ),
				'after'   => array( '' ),
			);
		}
		return $out;
	}
}
