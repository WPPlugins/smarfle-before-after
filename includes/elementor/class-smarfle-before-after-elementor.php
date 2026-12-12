<?php
/**
 * Elementor widget: Smarfle before & after (drawn by the same renderer as the block and the shortcode).
 *
 * @package Smarfle_Before_After
 */

defined( 'ABSPATH' ) || exit;

/**
 * The gallery widget.
 */
class Smarfle_Before_After_Elementor extends \Elementor\Widget_Base {

	/**
	 * Widget id.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'smarfle-before-after';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Smarfle before & after', 'smarfle-before-after' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-image-before-after';
	}

	/**
	 * Widget categories.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( 'general' );
	}

	/**
	 * Search keywords.
	 *
	 * @return array
	 */
	public function get_keywords() {
		return array( 'before after', 'gallery', 'photos', 'portfolio', 'smarfle' );
	}

	/**
	 * Settings.
	 */
	protected function register_controls() {
		$data     = Smarfle_Before_After_Render::editor_data();
		$services = array( '' => __( 'Every service', 'smarfle-before-after' ) );
		foreach ( $data['services'] as $name ) {
			$services[ $name ] = $name;
		}
		$cities = array( '' => __( 'Every area', 'smarfle-before-after' ) );
		foreach ( $data['cities'] as $name ) {
			$cities[ $name ] = $name;
		}
		$this->start_controls_section( 'smarfle_content', array( 'label' => __( 'Before & after', 'smarfle-before-after' ) ) );
		$this->add_control(
			'heading',
			array(
				'label' => __( 'Heading', 'smarfle-before-after' ),
				'type'  => \Elementor\Controls_Manager::TEXT,
			)
		);
		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Layout', 'smarfle-before-after' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'pairs',
				'options' => array(
					'pairs'  => __( 'Side by side', 'smarfle-before-after' ),
					'slider' => __( 'Drag to compare', 'smarfle-before-after' ),
				),
			)
		);
		$this->add_control(
			'count',
			array(
				'label'   => __( 'Jobs shown at first', 'smarfle-before-after' ),
				'type'    => \Elementor\Controls_Manager::NUMBER,
				'min'     => 1,
				'max'     => 24,
				'default' => 9,
			)
		);
		$this->add_control(
			'service',
			array(
				'label'   => __( 'Only this service', 'smarfle-before-after' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'options' => $services,
				'default' => '',
			)
		);
		$this->add_control(
			'city',
			array(
				'label'   => __( 'Only this area', 'smarfle-before-after' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'options' => $cities,
				'default' => '',
			)
		);
		$this->add_control(
			'filters',
			array(
				'label'   => __( 'Service and area filters', 'smarfle-before-after' ),
				'type'    => \Elementor\Controls_Manager::SWITCHER,
				'default' => 'yes',
			)
		);
		$this->add_control(
			'captions',
			array(
				'label'   => __( 'Service, area and month under each job', 'smarfle-before-after' ),
				'type'    => \Elementor\Controls_Manager::SWITCHER,
				'default' => 'yes',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Prints the gallery.
	 */
	protected function render() {
		$s    = $this->get_settings_for_display();
		$html = Smarfle_Before_After_Render::gallery(
			array(
				'heading'      => isset( $s['heading'] ) ? $s['heading'] : '',
				'layout'       => isset( $s['layout'] ) ? $s['layout'] : 'pairs',
				'count'        => isset( $s['count'] ) ? $s['count'] : 9,
				'service'      => isset( $s['service'] ) ? $s['service'] : '',
				'city'         => isset( $s['city'] ) ? $s['city'] : '',
				'showFilters'  => ! isset( $s['filters'] ) || 'yes' === $s['filters'],
				'showCaptions' => ! isset( $s['captions'] ) || 'yes' === $s['captions'],
			)
		);
		echo wp_kses( $html, Smarfle_Core::allowed_html() );
	}
}
