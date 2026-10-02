<?php
/**
 * Demo configuration: collects demos from the plugin, the theme and other
 * plugins, and turns every supported format into one internal shape.
 *
 * @package Ikreate Demo Importer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Builds the list of available demos.
 */
final class Ikreate_Demo_Config {

	/**
	 * Get all demos, normalized and keyed by slug.
	 *
	 * Sources, in order:
	 * 1. The keyed array returned by import_config.php (filter "ikdi_demo_data_config").
	 * 2. A list of demos added with the "ikdi_import_files" filter.
	 *
	 * @param array $keyed Demos returned by import_config.php.
	 * @return array
	 */
	public static function get_demos( $keyed ) {
		$demos = array();

		if ( is_array( $keyed ) ) {
			foreach ( $keyed as $slug => $demo ) {
				$slug = sanitize_title( (string) $slug );
				if ( '' === $slug || Ikreate_Demo_Manual_Importer::SLUG === $slug || ! is_array( $demo ) ) {
					continue;
				}
				$normalized = self::normalize_demo( $slug, $demo );
				if ( $normalized ) {
					$demos[ $slug ] = $normalized;
				}
			}
		}

		/**
		 * Filters the list of demos (list format).
		 *
		 * Each item is an array with the keys: import_file_name, categories,
		 * import_file_url, import_widget_file_url, import_customizer_file_url,
		 * import_redux, import_preview_image_url, import_notice, preview_url
		 * and optionally: plugins, type, buy_url, home_slug, blog_slug, menu_array.
		 *
		 * @param array $files List of demos.
		 */
		$list = apply_filters( 'ikdi_import_files', array() );

		if ( is_array( $list ) ) {
			foreach ( $list as $index => $item ) {
				if ( ! is_array( $item ) ) {
					continue;
				}

				$name = isset( $item['import_file_name'] ) ? trim( wp_strip_all_tags( (string) $item['import_file_name'] ) ) : '';
				if ( '' === $name ) {
					continue;
				}

				$slug = sanitize_title( $name );
				if ( '' === $slug ) {
					$slug = 'demo-' . (int) $index;
				}

				// Keep slugs unique and never use the reserved manual slug.
				$base   = $slug;
				$suffix = 2;
				while ( isset( $demos[ $slug ] ) || Ikreate_Demo_Manual_Importer::SLUG === $slug ) {
					$slug = $base . '-' . $suffix;
					++$suffix;
				}

				$categories = array();
				if ( isset( $item['categories'] ) ) {
					foreach ( (array) $item['categories'] as $category ) {
						$label = trim( wp_strip_all_tags( (string) $category ) );
						if ( '' !== $label ) {
							$categories[ sanitize_title( $label ) ] = $label;
						}
					}
				}

				$demo = array(
					'name'        => $name,
					'image'       => isset( $item['import_preview_image_url'] ) ? $item['import_preview_image_url'] : '',
					'preview_url' => isset( $item['preview_url'] ) ? $item['preview_url'] : '',
					'notice'      => isset( $item['import_notice'] ) ? $item['import_notice'] : '',
					'tags'        => $categories,
					'files'       => array(
						'content'    => isset( $item['import_file_url'] ) ? $item['import_file_url'] : '',
						'widget'     => isset( $item['import_widget_file_url'] ) ? $item['import_widget_file_url'] : '',
						'customizer' => isset( $item['import_customizer_file_url'] ) ? $item['import_customizer_file_url'] : '',
					),
					'redux'       => isset( $item['import_redux'] ) ? $item['import_redux'] : array(),
				);

				foreach ( array( 'type', 'buy_url', 'plugins', 'home_slug', 'blog_slug', 'menu_array', 'menuArray', 'pagebuilder' ) as $extra ) {
					if ( isset( $item[ $extra ] ) ) {
						$demo[ $extra ] = $item[ $extra ];
					}
				}

				$normalized = self::normalize_demo( $slug, $demo );
				if ( $normalized ) {
					$demos[ $slug ] = $normalized;
				}
			}
		}

		/**
		 * Filters whether Pro demos are shown in the library. They only offer a
		 * "Buy Now" button, so they are hidden by default and only free demos are listed.
		 *
		 * @param bool $show Whether to show Pro demos. Default false.
		 */
		if ( ! apply_filters( 'ikdi_show_pro_demos', false ) ) {
			foreach ( $demos as $slug => $demo ) {
				if ( 'pro' === $demo['type'] ) {
					unset( $demos[ $slug ] );
				}
			}
		}

		return $demos;
	}

	/**
	 * Normalize one demo into the internal shape.
	 *
	 * @param string $slug Demo slug.
	 * @param array  $demo Raw demo config.
	 * @return array|false False when the demo has nothing to import.
	 */
	public static function normalize_demo( $slug, $demo ) {

		$name = isset( $demo['name'] ) ? trim( wp_strip_all_tags( (string) $demo['name'] ) ) : '';
		if ( '' === $name ) {
			$name = $slug;
		}

		$files = array(
			'content'    => '',
			'widget'     => '',
			'customizer' => '',
		);
		if ( isset( $demo['files'] ) && is_array( $demo['files'] ) ) {
			foreach ( $files as $key => $unused ) {
				$files[ $key ] = isset( $demo['files'][ $key ] ) ? esc_url_raw( (string) $demo['files'][ $key ] ) : '';
			}
		}

		$redux = array();
		if ( isset( $demo['redux'] ) && is_array( $demo['redux'] ) ) {
			foreach ( $demo['redux'] as $entry ) {
				if ( ! is_array( $entry ) || empty( $entry['file_url'] ) || empty( $entry['option_name'] ) ) {
					continue;
				}
				$option_name = (string) $entry['option_name'];
				if ( ! preg_match( '/^[A-Za-z0-9_\-]+$/', $option_name ) ) {
					continue;
				}
				$redux[] = array(
					'file_url'    => esc_url_raw( (string) $entry['file_url'] ),
					'option_name' => $option_name,
				);
			}
		}

		$external_url = isset( $demo['external_url'] ) ? esc_url_raw( (string) $demo['external_url'] ) : '';

		$is_pro = ( isset( $demo['type'] ) && 'pro' === $demo['type'] );

		// A free demo needs something to import. Pro demos are only a "Buy Now" card.
		if ( ! $is_pro && '' === $external_url && '' === $files['content'] && '' === $files['widget'] && '' === $files['customizer'] && empty( $redux ) ) {
			return false;
		}

		$menu_array = array();
		if ( ! empty( $demo['menuArray'] ) && is_array( $demo['menuArray'] ) ) {
			$menu_array = $demo['menuArray'];
		} elseif ( ! empty( $demo['menu_array'] ) && is_array( $demo['menu_array'] ) ) {
			$menu_array = $demo['menu_array'];
		}

		$tags = array();
		if ( isset( $demo['tags'] ) && is_array( $demo['tags'] ) ) {
			foreach ( $demo['tags'] as $tag_slug => $tag_label ) {
				$tags[ sanitize_title( (string) $tag_slug ) ] = wp_strip_all_tags( (string) $tag_label );
			}
		}

		$builders = array();
		if ( isset( $demo['pagebuilder'] ) && is_array( $demo['pagebuilder'] ) ) {
			foreach ( $demo['pagebuilder'] as $builder_slug => $builder_label ) {
				$builders[ sanitize_title( (string) $builder_slug ) ] = wp_strip_all_tags( (string) $builder_label );
			}
		}

		return array(
			'name'         => $name,
			'type'         => $is_pro ? 'pro' : 'free',
			'buy_url'      => isset( $demo['buy_url'] ) ? esc_url_raw( (string) $demo['buy_url'] ) : '',
			'image'        => isset( $demo['image'] ) ? esc_url_raw( (string) $demo['image'] ) : '',
			'preview_url'  => isset( $demo['preview_url'] ) ? esc_url_raw( (string) $demo['preview_url'] ) : '',
			'notice'       => isset( $demo['notice'] ) ? (string) $demo['notice'] : '',
			'external_url' => $external_url,
			'files'        => $files,
			'redux'        => $redux,
			'menu_array'   => $menu_array,
			'home_slug'    => isset( $demo['home_slug'] ) ? sanitize_title( (string) $demo['home_slug'] ) : '',
			'blog_slug'    => isset( $demo['blog_slug'] ) ? sanitize_title( (string) $demo['blog_slug'] ) : '',
			'tags'         => $tags,
			'pagebuilder'  => $builders,
			'plugins'      => self::normalize_plugins( isset( $demo['plugins'] ) ? $demo['plugins'] : array() ),
		);
	}

	/**
	 * Normalize a plugin list.
	 *
	 * Every plugin gets: name, source, file_path, required (bool), description.
	 * Plugins are required unless "required" is set to false.
	 *
	 * @param mixed $plugins Raw plugins array (slug => details).
	 * @return array
	 */
	public static function normalize_plugins( $plugins ) {
		$normalized = array();

		if ( ! is_array( $plugins ) ) {
			return $normalized;
		}

		foreach ( $plugins as $slug => $plugin ) {
			$slug = sanitize_key( (string) $slug );
			if ( '' === $slug || ! is_array( $plugin ) ) {
				continue;
			}

			$file_path = isset( $plugin['file_path'] ) ? (string) $plugin['file_path'] : '';
			if ( '' === $file_path || 0 !== validate_file( $file_path ) ) {
				continue;
			}

			$normalized[ $slug ] = array(
				'name'        => isset( $plugin['name'] ) ? wp_strip_all_tags( (string) $plugin['name'] ) : $slug,
				'source'      => isset( $plugin['source'] ) ? (string) $plugin['source'] : 'wordpress',
				'file_path'   => $file_path,
				'required'    => ! isset( $plugin['required'] ) || (bool) $plugin['required'],
				'description' => isset( $plugin['description'] ) ? wp_strip_all_tags( (string) $plugin['description'] ) : '',
			);
		}

		return $normalized;
	}

	/**
	 * Plugins offered on the Manual Import tab. They are optional and only
	 * installed when the user ticks them. Only WordPress.org plugins are supported.
	 *
	 * @return array
	 */
	public static function manual_plugins() {
		$plugins = array(
			'contact-form-7'  => array(
				'name'        	=> 'Contact Form 7',
				'file_path'   	=> 'contact-form-7/wp-contact-form-7.php',
				'description' 	=> esc_html__( 'Contact forms.', 'ikreate-demo-importer' ),
			),
			'elementor'       => array(
				'name'        	=> 'Elementor',
				'file_path'   	=> 'elementor/elementor.php',
				'description' 	=> esc_html__( 'Page builder used by many demos.', 'ikreate-demo-importer' ),
			),
			'menu-icons' 	=> array(
				'name' 			=> esc_html__( 'Menu Icons', 'ikreate-demo-importer' ),
				'file_path' 	=> 'menu-icons/menu-icons.php',
				'required' 		=> false
			),
			'loco-translate'  =>array(
                'name'     		=> esc_html__( 'Loco Translate', 'ikreate-demo-importer' ),
                'file_path'     => 'loco-translate/loco-translate.php',
                'required' 		=> false
            ),
			'cookie-law-info' => array(
                'name' 			=> esc_html__('CookieYes – Cookie(GDPR/CCPA Compliant Cookie Notice)','ikreate-demo-importer'),
                'file_path' 	=> 'cookie-law-info/cookie-law-info.php',
                'required' 		=> false
            ),
            'seo-by-rank-math' => array(
                'name' 			=> esc_html__( 'Rank Math SEO with AI SEO Tools', 'ikreate-demo-importer' ),
                'file_path' 	=> 'seo-by-rank-math/seo-by-rank-math.php',
                'required' 		=> false
            )
		);

		/**
		 * Filters the plugins offered on the Manual Import tab.
		 *
		 * @param array $plugins Slug => array( name, file_path, description ).
		 */
		$plugins = apply_filters( 'ikdi_manual_import_plugins', $plugins );

		foreach ( (array) $plugins as $slug => $plugin ) {
			if ( is_array( $plugin ) ) {
				$plugins[ $slug ]['required'] = false;
			}
		}

		return self::normalize_plugins( $plugins );
	}
}
