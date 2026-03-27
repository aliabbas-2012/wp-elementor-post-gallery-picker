<?php

namespace PGP\Elementor;

if (!defined('ABSPATH')) {
	exit;
}

// Hard guards: this file must never fatal if Elementor isn't loaded.
if (!defined('ELEMENTOR_VERSION') || !class_exists('\Elementor\Widget_Base')) {
	return;
}

class Widget extends \Elementor\Widget_Base {
	const META_KEY_IMAGE_HTML = '_pgp_gallery_image_html';

	public function get_name() {
		return 'pgp_single_post_gallery';
	}

	public function get_title() {
		return __('Single Post Gallery (PGP)', 'pgp-gallery-picker');
	}

	public function get_icon() {
		return 'eicon-gallery-grid';
	}

	public function get_categories() {
		return ['general'];
	}

	protected function register_controls() {
		$this->start_controls_section(
			'pgp_section_content',
			[
				'label' => __('Content', 'pgp-gallery-picker'),
			]
		);

		$this->add_control(
			'meta_key',
			[
				'label' => __('Gallery Meta Key', 'pgp-gallery-picker'),
				'type' => \Elementor\Controls_Manager::TEXT,
				'default' => '_pgp_gallery_image_ids',
			]
		);

		$this->add_control(
			'image_size',
			[
				'label' => __('Image size', 'pgp-gallery-picker'),
				'type' => \Elementor\Controls_Manager::SELECT,
				'default' => 'large',
				'options' => [
					'thumbnail' => 'thumbnail',
					'medium' => 'medium',
					'large' => 'large',
					'full' => 'full',
				],
			]
		);

		$this->add_control(
			'show_caption',
			[
				'label' => __('Show caption', 'pgp-gallery-picker'),
				'type' => \Elementor\Controls_Manager::SWITCHER,
				'default' => 'yes',
			]
		);

		$this->add_control(
			'show_description',
			[
				'label' => __('Show description', 'pgp-gallery-picker'),
				'type' => \Elementor\Controls_Manager::SWITCHER,
				'default' => '',
			]
		);

		$this->end_controls_section();
	}

	private function normalize_ids_from_csv(string $csv): array {
		$parts = array_filter(array_map('trim', explode(',', $csv)));
		$ids = array_map('intval', $parts);
		return array_values(array_unique(array_filter($ids, function ($id) {
			return $id > 0;
		})));
	}

	private function normalize_html_map(string $raw): array {
		if ($raw === '') {
			return [];
		}
		$decoded = json_decode($raw, true);
		if (!is_array($decoded)) {
			return [];
		}

		$clean = [];
		foreach ($decoded as $key => $value) {
			$image_id = (int) $key;
			if ($image_id <= 0 || !is_string($value)) {
				continue;
			}
			$html = trim($value);
			if ($html === '') {
				continue;
			}
			$clean[$image_id] = wp_kses_post($html);
		}
		return $clean;
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$post_id = get_the_ID();
		if (!$post_id) {
			return;
		}

		$meta_key = (string) ($settings['meta_key'] ?? '_pgp_gallery_image_ids');
		$ids_csv = (string) get_post_meta($post_id, $meta_key, true);
		$image_ids = $this->normalize_ids_from_csv($ids_csv);
		if (empty($image_ids)) {
			return;
		}
		$custom_html_map = $this->normalize_html_map((string) get_post_meta($post_id, self::META_KEY_IMAGE_HTML, true));

		$image_size = (string) ($settings['image_size'] ?? 'large');
		$show_caption = (($settings['show_caption'] ?? 'yes') === 'yes');
		$show_description = (($settings['show_description'] ?? '') === 'yes');

		echo '<div class="pgp-media-gallery" data-gallery-count="' . esc_attr((string) count($image_ids)) . '">';
		foreach ($image_ids as $image_id) {
			$image_id = (int) $image_id;
			$img_html = wp_get_attachment_image($image_id, $image_size, false, ['loading' => 'lazy']);
			if (!$img_html) {
				continue;
			}

			$caption = wp_get_attachment_caption($image_id);
			$description = get_post_field('post_content', $image_id);
			$custom_html = isset($custom_html_map[$image_id]) ? (string) $custom_html_map[$image_id] : '';

			echo '<figure class="pgp-media-gallery-item">';
			echo $img_html; // Safe WP-generated HTML.
			echo '<div class="pgp-media-gallery-content">';
			if ($show_caption && $custom_html !== '') {
				echo '<figcaption class="pgp-media-gallery-caption">' . wp_kses_post($custom_html) . '</figcaption>';
			} elseif ($show_caption && is_string($caption) && $caption !== '') {
				echo '<figcaption class="pgp-media-gallery-caption">' . esc_html($caption) . '</figcaption>';
			}
			if ($show_description && is_string($description) && trim($description) !== '') {
				echo '<div class="pgp-media-gallery-description">' . wp_kses_post(wpautop($description)) . '</div>';
			}
			echo '</div>';
			echo '</figure>';
		}
		echo '</div>';
	}
}

