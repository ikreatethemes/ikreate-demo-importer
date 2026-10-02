<?php
/**
 * Admin page markup for the demo importer.
 *
 * Naming: CSS classes follow BEM with the "ikdi-" prefix (block__element--modifier).
 * JavaScript hooks are data attributes (data-action, data-role) so styling and
 * behaviour stay independent.
 *
 * @package Ikreate Demo Importer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Renders the importer page.
 */
final class Ikreate_Demo_Admin_View {

	/**
	 * Normalized demos, keyed by slug.
	 *
	 * @var array
	 */
	private $demos;

	/**
	 * Active theme name.
	 *
	 * @var string
	 */
	private $theme_name;

	/**
	 * Whether the demo library is shown.
	 *
	 * @var bool
	 */
	private $has_library;

	/**
	 * Whether the manual import is available.
	 *
	 * @var bool
	 */
	private $has_manual;

	/**
	 * Constructor.
	 *
	 * @param array  $demos      Normalized demos.
	 * @param string $theme_name Active theme name.
	 */
	public function __construct( $demos, $theme_name ) {
		$this->demos       = is_array( $demos ) ? $demos : array();
		$this->theme_name  = $theme_name;
		$this->has_library = ! empty( $this->demos );

		/**
		 * Filters whether the Manual Import is available. When demos exist it is
		 * offered through a "Switch to Manual Import" button; without demos it is
		 * the only screen.
		 *
		 * @param bool  $enabled Whether the manual import is available. Default true.
		 * @param array $demos   Available demos.
		 */
		$this->has_manual = (bool) apply_filters( 'ikdi_enable_manual_import', true, $this->demos );

		// Never render an empty page.
		if ( ! $this->has_library ) {
			$this->has_manual = true;
		}
	}

	/**
	 * Output the page.
	 */
	public function render() {
		?>
		<div class="wrap ikdi" id="ikdi-app">
			<?php $this->render_header(); ?>

			<hr class="wp-header-end" />

			<div id="ikdi-screens">
				<?php if ( $this->has_library ) { ?>
					<section class="ikdi-screen is-active" id="ikdi-screen-library">
						<?php $this->render_library(); ?>
					</section>
				<?php } ?>

				<?php if ( $this->has_manual ) { ?>
					<section class="ikdi-screen <?php echo $this->has_library ? '' : 'is-active'; ?>" id="ikdi-screen-manual">
						<?php $this->render_manual(); ?>
					</section>
				<?php } ?>
			</div>

			<?php $this->render_progress(); ?>
		</div>
		<?php
	}

	/**
	 * Page header with the switch between library and manual import.
	 */
	private function render_header() {
		?>
		<header class="ikdi-header">
			<div class="ikdi-header__brand">
				<img class="ikdi-header__logo" src="<?php echo esc_url( IKDI_ASSETS_URL . 'logo.svg' ); ?>" alt="" width="44" height="44" />
				<div>
					<h1 class="ikdi-header__title"><?php esc_html_e( 'Demo Importer', 'ikreate-demo-importer' ); ?></h1>
					<p class="ikdi-header__meta">
						<?php
						printf(
							/* translators: %s: Active theme name. */
							esc_html__( 'Active theme: %s', 'ikreate-demo-importer' ),
							'<strong>' . esc_html( $this->theme_name ) . '</strong>'
						);
						?>
					</p>
				</div>
			</div>

			<?php if ( $this->has_library && $this->has_manual ) { ?>
				<div class="ikdi-header__actions">
					<button type="button" class="button" data-action="switch" data-screen="manual">
						<span class="dashicons dashicons-upload" aria-hidden="true"></span>
						<?php esc_html_e( 'Switch to Manual Import', 'ikreate-demo-importer' ); ?>
					</button>
					<button type="button" class="button" data-action="switch" data-screen="library" hidden>
						<span class="dashicons dashicons-grid-view" aria-hidden="true"></span>
						<?php esc_html_e( 'Back to Demo Library', 'ikreate-demo-importer' ); ?>
					</button>
				</div>
			<?php } ?>
		</header>
		<?php
	}

	/**
	 * Demo grid, filters and per-demo wizards.
	 */
	private function render_library() {

		$tags     = array();
		$builders = array();
		foreach ( $this->demos as $demo ) {
			$tags     += $demo['tags'];
			$builders += $demo['pagebuilder'];
		}
		?>
		<div class="ikdi-library" id="ikdi-library">
			<?php if ( count( $this->demos ) > 1 ) { ?>
				<div class="ikdi-toolbar">
					<div class="ikdi-toolbar__filters">
						<?php $this->render_filter( 'tags', __( 'Category', 'ikreate-demo-importer' ), $tags, 'tags' ); ?>
						<?php $this->render_filter( 'builder', __( 'Builder', 'ikreate-demo-importer' ), $builders, 'pagebuilder' ); ?>
					</div>
					<!-- <div class="ikdi-search">
						<span class="dashicons dashicons-search ikdi-search__icon" aria-hidden="true"></span>
						<label class="screen-reader-text" for="ikdi-search"><?php esc_html_e( 'Search demos', 'ikreate-demo-importer' ); ?></label>
						<input class="ikdi-search__input" type="search" id="ikdi-search" placeholder="<?php esc_attr_e( 'Search demos...', 'ikreate-demo-importer' ); ?>" />
					</div> -->
				</div>
			<?php } ?>

			<div class="ikdi-grid ikdi-grid--intro" id="ikdi-grid">
				<?php
				$index = 0;
				foreach ( $this->demos as $slug => $demo ) {
					$this->render_card( $slug, $demo, $index );
					++$index;
				}
				?>
			</div>

			<p class="ikdi-empty" id="ikdi-no-results" hidden><?php esc_html_e( 'No demos match your search.', 'ikreate-demo-importer' ); ?></p>
		</div>

		<?php
		foreach ( $this->demos as $slug => $demo ) {
			if ( 'pro' !== $demo['type'] ) {
				$this->render_library_wizard( $slug, $demo );
			}
		}
	}

	/**
	 * A group of filter chips with the number of demos behind each one.
	 * Only shown when there is something to choose from.
	 *
	 * @param string $group   Filter group key (used by the script).
	 * @param string $label   Group label.
	 * @param array  $options Slug => label.
	 * @param string $field   Demo field holding the slugs: "tags" or "pagebuilder".
	 */
	private function render_filter( $group, $label, $options, $field ) {
		if ( count( $options ) < 2 ) {
			return;
		}

		$counts = array();
		foreach ( $this->demos as $demo ) {
			foreach ( array_keys( $demo[ $field ] ) as $slug ) {
				$counts[ $slug ] = isset( $counts[ $slug ] ) ? $counts[ $slug ] + 1 : 1;
			}
		}
		?>
		<div class="ikdi-filter" data-group="<?php echo esc_attr( $group ); ?>" role="group" aria-label="<?php echo esc_attr( $label ); ?>">
			<div class="ikdi-filter__list">
				<button type="button" class="ikdi-chip is-active" data-filter="*" aria-pressed="true">
					<?php esc_html_e( 'All', 'ikreate-demo-importer' ); ?>
					<span class="ikdi-chip__count"><?php echo (int) count( $this->demos ); ?></span>
				</button>
				<?php foreach ( $options as $slug => $option_label ) { ?>
					<button type="button" class="ikdi-chip" data-filter="<?php echo esc_attr( $slug ); ?>" aria-pressed="false">
						<?php echo esc_html( $option_label ); ?>
						<span class="ikdi-chip__count"><?php echo (int) $counts[ $slug ]; ?></span>
					</button>
				<?php } ?>
			</div>
		</div>
		<?php
	}

	/**
	 * One demo card.
	 *
	 * @param string $slug  Demo slug.
	 * @param array  $demo  Demo config.
	 * @param int    $index Position in the grid (used for the intro animation).
	 */
	private function render_card( $slug, $demo, $index ) {
		$is_pro = ( 'pro' === $demo['type'] );
		?>
		<div class="ikdi-card" style="--ikdi-i: <?php echo (int) min( $index, 12 ); ?>;" data-name="<?php echo esc_attr( strtolower( $demo['name'] ) ); ?>" data-tags="<?php echo esc_attr( implode( ' ', array_keys( $demo['tags'] ) ) ); ?>" data-builder="<?php echo esc_attr( implode( ' ', array_keys( $demo['pagebuilder'] ) ) ); ?>">
			<div class="ikdi-card__media">
				<?php if ( $demo['image'] ) { ?>
					<img class="ikdi-card__img" src="<?php echo esc_url( $demo['image'] ); ?>" alt="<?php echo esc_attr( $demo['name'] ); ?>" loading="lazy" />
				<?php } else { ?>
					<span class="ikdi-card__placeholder dashicons dashicons-format-image" aria-hidden="true"></span>
				<?php } ?>
				<div class="ikdi-card__badge <?php echo $is_pro ? 'ikdi-card__badge--pro' : 'ikdi-card__badge--free'; ?>">
					<span><?php echo $is_pro ? esc_html__( 'Premium', 'ikreate-demo-importer' ) : esc_html__( 'Free', 'ikreate-demo-importer' ); ?></span>
				</div>
			</div>
			<div class="ikdi-card__body">
				<h2 class="ikdi-card__title"><?php echo esc_html( $demo['name'] ); ?></h2>
			</div>
			<div class="ikdi-card__actions">
				<?php if ( $demo['preview_url'] ) { ?>
					<a class="button" href="<?php echo esc_url( $demo['preview_url'] ); ?>" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Preview', 'ikreate-demo-importer' ); ?>
						<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'ikreate-demo-importer' ); ?></span>
					</a>
				<?php } ?>
				<?php if ( $is_pro ) { ?>
					<?php if ( $demo['buy_url'] ) { ?>
						<a class="button button-primary" href="<?php echo esc_url( $demo['buy_url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Buy Now', 'ikreate-demo-importer' ); ?></a>
					<?php } ?>
				<?php } else { ?>
					<button type="button" class="button button-primary" data-action="open-wizard" data-demo="<?php echo esc_attr( $slug ); ?>"><?php esc_html_e( 'Install Demo', 'ikreate-demo-importer' ); ?></button>
				<?php } ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Wizard for one library demo: plugins, then options.
	 *
	 * @param string $slug Demo slug.
	 * @param array  $demo Demo config.
	 */
	private function render_library_wizard( $slug, $demo ) {
		$has_plugins = ! empty( $demo['plugins'] );
		$steps       = array();
		if ( $has_plugins ) {
			$steps['plugins'] = esc_html__( 'Plugins', 'ikreate-demo-importer' );
		}
		$steps['options'] = esc_html__( 'Options', 'ikreate-demo-importer' );
		?>
		<section class="ikdi-wizard" id="ikdi-wizard-<?php echo esc_attr( $slug ); ?>" data-demo="<?php echo esc_attr( $slug ); ?>" data-mode="library" hidden>
			<div class="ikdi-wizard__main">

				<?php $this->render_steps( $steps, true ); ?>
				
				<?php $this->render_demo_notice( $demo['notice'] ); ?>

				<?php if ( $has_plugins ) { ?>
					<div class="ikdi-step" data-step="plugins">
						<h2 class="ikdi-step__title"><?php esc_html_e( 'Choose plugins', 'ikreate-demo-importer' ); ?></h2>
						<p class="ikdi-step__lead"><?php esc_html_e( 'Required plugins are needed for the demo to work correctly. Recommended plugins are optional.', 'ikreate-demo-importer' ); ?></p>
						<?php $this->render_plugin_list( $demo['plugins'], true ); ?>
					</div>
				<?php } ?>

				<div class="ikdi-step" data-step="options" <?php echo $has_plugins ? 'hidden' : ''; ?>>
					<h2 class="ikdi-step__title"><?php esc_html_e( 'Import options', 'ikreate-demo-importer' ); ?></h2>
					<?php $this->render_options( $slug ); ?>
				</div>

				<?php $this->render_footer( true ); ?>
			</div>
		</section>
		<?php
	}

	/**
	 * Manual import wizard: files, plugins, settings (pages and menus), options.
	 */
	private function render_manual() {
		$plugins = Ikreate_Demo_Config::manual_plugins();
		$steps   = array( 'files' => __( 'Files', 'ikreate-demo-importer' ) );
		if ( ! empty( $plugins ) ) {
			$steps['plugins'] = __( 'Plugins', 'ikreate-demo-importer' );
		}
		$steps['settings'] = __( 'Pages & menus', 'ikreate-demo-importer' );
		$steps['options']  = __( 'Options', 'ikreate-demo-importer' );
		?>
		<section class="ikdi-wizard" id="ikdi-wizard-manual" data-demo="manual" data-mode="manual">
			<div class="ikdi-wizard__main">
				<?php $this->render_steps( $steps, false ); ?>

				<div class="ikdi-step" data-step="files">
					<h2 class="ikdi-step__title"><?php esc_html_e( 'Upload your demo files', 'ikreate-demo-importer' ); ?></h2>
					<p class="ikdi-step__lead">
						<?php
						printf(
							/* translators: %s: Maximum upload size, e.g. "64 MB". */
							esc_html__( 'Every file is optional, but you need at least one. Files are checked before anything on your site is changed. Maximum file size: %s.', 'ikreate-demo-importer' ),
							esc_html( size_format( wp_max_upload_size() ) )
						);
						?>
					</p>

					<div class="notice notice-error inline ikdi-alert" id="ikdi-manual-errors" role="alert" hidden><p></p></div>

					<?php $this->render_dropzones(); ?>

					<p class="description">
						<?php
						printf(
							/* translators: %s: Active theme name. */
							esc_html__( 'The customizer file only works if it was exported from the active theme (%s).', 'ikreate-demo-importer' ),
							esc_html( $this->theme_name )
						);
						?>
					</p>
				</div>

				<?php if ( ! empty( $plugins ) ) { ?>
					<div class="ikdi-step" data-step="plugins" hidden>
						<h2 class="ikdi-step__title"><?php esc_html_e( 'Suggested plugins', 'ikreate-demo-importer' ); ?></h2>
						<p class="ikdi-step__lead"><?php esc_html_e( 'Tick the plugins your demo needs. They are installed and activated from WordPress.org before the import.', 'ikreate-demo-importer' ); ?></p>
						<?php $this->render_plugin_list( $plugins, false ); ?>
					</div>
				<?php } ?>

				<div class="ikdi-step" data-step="settings" hidden>
					<h2 class="ikdi-step__title"><?php esc_html_e( 'Pages & menus', 'ikreate-demo-importer' ); ?></h2>
					<p class="ikdi-step__lead"><?php esc_html_e( 'Optional. Tell the importer which imported pages and menus to use.', 'ikreate-demo-importer' ); ?></p>
					<?php $this->render_settings_fields(); ?>
				</div>

				<div class="ikdi-step" data-step="options" hidden>
					<h2 class="ikdi-step__title"><?php esc_html_e( 'Import options', 'ikreate-demo-importer' ); ?></h2>
					<?php $this->render_options( 'manual' ); ?>
				</div>

				<?php $this->render_footer( false ); ?>
			</div>
		</section>
		<?php
	}

	/**
	 * The three file pickers of the manual import.
	 */
	private function render_dropzones() {
		$fields = Ikreate_Demo_Manual_Importer::file_fields();
		$icons  = array(
			'content_xml'    => 'dashicons-admin-page',
			'widget_wie'     => 'dashicons-welcome-widgets-menus',
			'customizer_dat' => 'dashicons-admin-customizer',
		);
		$hints  = array(
			'content_xml'    => __( 'Posts, pages, media, menus and terms (Tools > Export).', 'ikreate-demo-importer' ),
			'widget_wie'     => __( 'Widgets and sidebars (Widget Importer & Exporter plugin).', 'ikreate-demo-importer' ),
			'customizer_dat' => __( 'Customizer settings (Customizer Export/Import plugin).', 'ikreate-demo-importer' ),
		);
		$accept = array(
			'content_xml'    => '.xml',
			'widget_wie'     => '.wie,.json',
			'customizer_dat' => '.dat',
		);
		?>
		<div class="ikdi-dropzones">
			<?php foreach ( $fields as $field => $spec ) { ?>
				<div class="ikdi-dropzone" data-field="<?php echo esc_attr( $field ); ?>">
					<input class="ikdi-dropzone__input" type="file" id="ikdi-file-<?php echo esc_attr( $field ); ?>" accept="<?php echo esc_attr( $accept[ $field ] ); ?>" />
					<label class="ikdi-dropzone__label" for="ikdi-file-<?php echo esc_attr( $field ); ?>">
						<span class="ikdi-dropzone__icon dashicons <?php echo esc_attr( $icons[ $field ] ); ?>" aria-hidden="true"></span>
						<strong class="ikdi-dropzone__title"><?php echo esc_html( $spec['label'] ); ?></strong>
						<span class="ikdi-dropzone__hint"><?php echo esc_html( $hints[ $field ] ); ?></span>
						<span class="ikdi-dropzone__file" data-empty="<?php esc_attr_e( 'Click to choose a file, or drop it here', 'ikreate-demo-importer' ); ?>"><?php esc_html_e( 'Click to choose a file, or drop it here', 'ikreate-demo-importer' ); ?></span>
					</label>
					<button type="button" class="ikdi-dropzone__remove" data-action="remove-file" hidden>
						<span class="screen-reader-text"><?php esc_html_e( 'Remove file', 'ikreate-demo-importer' ); ?></span>
						<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
					</button>
				</div>
			<?php } ?>
		</div>
		<?php
	}

	/**
	 * Front page, posts page and menu location fields of the manual import.
	 */
	private function render_settings_fields() {
		$locations = get_registered_nav_menus();
		?>
		<div class="ikdi-section">
			<h3 class="ikdi-section__title"><?php esc_html_e( 'Pages', 'ikreate-demo-importer' ); ?></h3>
			<div class="ikdi-fields">
				<div class="ikdi-field">
					<label class="ikdi-field__label" for="ikdi-home-slug"><?php esc_html_e( 'Front page slug', 'ikreate-demo-importer' ); ?></label>
					<input class="ikdi-field__input" type="text" id="ikdi-home-slug" placeholder="home" />
					<p class="description"><?php esc_html_e( 'Slug of an imported page to use as the static front page.', 'ikreate-demo-importer' ); ?></p>
				</div>
				<div class="ikdi-field">
					<label class="ikdi-field__label" for="ikdi-blog-slug"><?php esc_html_e( 'Posts page slug', 'ikreate-demo-importer' ); ?></label>
					<input class="ikdi-field__input" type="text" id="ikdi-blog-slug" placeholder="blog" />
					<p class="description"><?php esc_html_e( 'Slug of an imported page to use as the posts page.', 'ikreate-demo-importer' ); ?></p>
				</div>
			</div>
		</div>

		<div class="ikdi-section">
			<h3 class="ikdi-section__title"><?php esc_html_e( 'Menus', 'ikreate-demo-importer' ); ?></h3>
			<?php if ( empty( $locations ) ) { ?>
				<div class="ikdi-callout">
					<span class="dashicons dashicons-info-outline" aria-hidden="true"></span>
					<p><?php esc_html_e( 'Your active theme does not register any menu locations.', 'ikreate-demo-importer' ); ?></p>
				</div>
			<?php } else { ?>
				<p class="description"><?php esc_html_e( 'Choose which imported menu is shown in each menu location of your theme. Menus found in your content file are suggested while you type.', 'ikreate-demo-importer' ); ?></p>
				<p class="ikdi-section__hint" data-role="menu-hint" hidden></p>
				<datalist id="ikdi-menu-names"></datalist>

				<div class="ikdi-menu-list">
					<?php foreach ( $locations as $location => $location_label ) { ?>
						<div class="ikdi-field ikdi-field--inline">
							<label class="ikdi-field__label" for="ikdi-menu-<?php echo esc_attr( $location ); ?>">
								<?php echo esc_html( $location_label ); ?>
								<code><?php echo esc_html( $location ); ?></code>
							</label>
							<input class="ikdi-field__input" type="text" id="ikdi-menu-<?php echo esc_attr( $location ); ?>" list="ikdi-menu-names" autocomplete="off" data-role="menu-input" data-location="<?php echo esc_attr( $location ); ?>" placeholder="<?php esc_attr_e( 'Menu name (optional)', 'ikreate-demo-importer' ); ?>" />
						</div>
					<?php } ?>
				</div>
			<?php } ?>
		</div>
		<?php
	}

	/**
	 * Step indicator.
	 *
	 * @param array $steps          Step key => label.
	 * @param bool  $with_demo_step Whether to show the finished "Demo" step first.
	 */
	private function render_steps( $steps, $with_demo_step ) {
		$number = 1;
		$first  = true;
		?>
		<ol class="ikdi-steps">
			<?php if ( $with_demo_step ) { ?>
				<li class="ikdi-steps__item is-done">
					<span class="ikdi-steps__num" aria-hidden="true"><span class="dashicons dashicons-yes"></span></span>
					<span class="ikdi-steps__label"><?php esc_html_e( 'Demo', 'ikreate-demo-importer' ); ?></span>
				</li>
				<?php ++$number; ?>
			<?php } ?>
			<?php foreach ( $steps as $key => $label ) { ?>
				<li class="ikdi-steps__item <?php echo $first ? 'is-current' : ''; ?>" data-step="<?php echo esc_attr( $key ); ?>">
					<span class="ikdi-steps__num" aria-hidden="true"><?php echo (int) $number; ?></span>
					<span class="ikdi-steps__label"><?php echo esc_html( $label ); ?></span>
				</li>
				<?php
				$first = false;
				++$number;
			}
			?>
			<li class="ikdi-steps__item" data-step="import">
				<span class="ikdi-steps__num" aria-hidden="true"><?php echo (int) $number; ?></span>
				<span class="ikdi-steps__label"><?php esc_html_e( 'Import', 'ikreate-demo-importer' ); ?></span>
			</li>
		</ol>
		<?php
	}

	/**
	 * Plugin checklist.
	 *
	 * @param array $plugins         Normalized plugins.
	 * @param bool  $default_checked Whether optional plugins start ticked.
	 */
	private function render_plugin_list( $plugins, $default_checked ) {
		$total    = count( $plugins );
		$selected = 0;
		foreach ( $plugins as $plugin ) {
			if ( $plugin['required'] || $default_checked ) {
				++$selected;
			}
		}
		?>
		<div class="ikdi-plugins" data-role="plugins">
			<p class="ikdi-plugins__summary">
				<span data-role="plugin-selected"><?php echo (int) $selected; ?></span>
				<?php
				printf(
					/* translators: %s: Total number of plugins. */
					esc_html__( 'of %s plugins selected', 'ikreate-demo-importer' ),
					'<span>' . (int) $total . '</span>'
				);
				?>
			</p>
			<ul class="ikdi-plugin-list">
				<?php
				foreach ( $plugins as $slug => $plugin ) {
					$this->render_plugin( $slug, $plugin, $default_checked );
				}
				?>
			</ul>
		</div>
		<?php
	}

	/**
	 * One plugin row.
	 *
	 * @param string $slug            Plugin slug.
	 * @param array  $plugin          Normalized plugin.
	 * @param bool   $default_checked Whether an optional plugin starts ticked.
	 */
	private function render_plugin( $slug, $plugin, $default_checked ) {
		$status      = Ikreate_Demo_Plugin_Importer::ikreate_themes_plugin_active_status( $plugin['file_path'] );
		$manual_only = ( 'wordpress' !== $plugin['source'] );
		$is_required = $plugin['required'];
		$is_checked  = $is_required || $default_checked;
		$hue         = abs( crc32( $slug ) ) % 360;
		$initial     = strtoupper( substr( preg_replace( '/[^A-Za-z0-9]/', '', $plugin['name'] ), 0, 1 ) );

		if ( 'active' === $status ) {
			$status_label = __( 'Active', 'ikreate-demo-importer' );
		} elseif ( 'inactive' === $status ) {
			$status_label = __( 'Installed - will be activated', 'ikreate-demo-importer' );
		} elseif ( $manual_only ) {
			$status_label = __( 'Install manually', 'ikreate-demo-importer' );
		} else {
			$status_label = __( 'Will be installed', 'ikreate-demo-importer' );
		}

		$classes = array( 'ikdi-plugin' );
		if ( $is_checked ) {
			$classes[] = 'is-selected';
		}
		if ( $is_required ) {
			$classes[] = 'is-required';
		}
		?>
		<li class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>">
			<label class="ikdi-plugin__label">
				<span class="ikdi-check">
					<input class="ikdi-check__input" type="checkbox" value="<?php echo esc_attr( $slug ); ?>" data-role="plugin" <?php checked( $is_checked ); ?> <?php disabled( $is_required ); ?> />
					<span class="ikdi-check__box" aria-hidden="true"></span>
				</span>
				<span class="ikdi-plugin__icon" style="--ikdi-hue: <?php echo (int) $hue; ?>;" aria-hidden="true"><?php echo esc_html( $initial ); ?></span>
				<span class="ikdi-plugin__info">
					<span class="ikdi-plugin__name">
						<?php echo esc_html( $plugin['name'] ); ?>
						<span class="ikdi-tag <?php echo $is_required ? 'ikdi-tag--required' : 'ikdi-tag--optional'; ?>">
							<?php echo $is_required ? esc_html__( 'Required', 'ikreate-demo-importer' ) : esc_html__( 'Recommended', 'ikreate-demo-importer' ); ?>
						</span>
					</span>
					<?php if ( '' !== $plugin['description'] ) { ?>
						<span class="ikdi-plugin__desc"><?php echo esc_html( $plugin['description'] ); ?></span>
					<?php } ?>
				</span>
			</label>
			<span class="ikdi-status ikdi-status--<?php echo esc_attr( $status ); ?>"><?php echo esc_html( $status_label ); ?></span>
		</li>
		<?php
	}

	/**
	 * Exclude images / reset options and the backup notice.
	 *
	 * @param string $slug Demo slug (used for unique ids).
	 */
	private function render_options( $slug ) {
		$id = sanitize_html_class( $slug );
		?>
		<div class="ikdi-callout">
			<span class="dashicons dashicons-backup" aria-hidden="true"></span>
			<p>
				<?php
				echo wp_kses(
					sprintf(
						/* translators: %s: Link to the All-in-One WP Migration plugin. */
						__( 'We recommend backing up your website content before importing the demo, so you can easily restore your site if anything goes wrong. Use the %s plugin for this.', 'ikreate-demo-importer' ),
						'<a href="' . esc_url( 'https://wordpress.org/plugins/all-in-one-wp-migration/' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'All in One WP Migration', 'ikreate-demo-importer' ) . '</a>'
					),
					array(
						'a' => array(
							'href'   => array(),
							'target' => array(),
							'rel'    => array(),
						),
					)
				);
				?>
			</p>
		</div>

		<label class="ikdi-option" for="ikdi-exclude-<?php echo esc_attr( $id ); ?>">
			<span class="ikdi-check">
				<input class="ikdi-check__input" type="checkbox" id="ikdi-exclude-<?php echo esc_attr( $id ); ?>" data-role="exclude-images" />
				<span class="ikdi-check__box" aria-hidden="true"></span>
			</span>
			<span class="ikdi-option__body">
				<strong class="ikdi-option__title"><?php esc_html_e( 'Exclude images', 'ikreate-demo-importer' ); ?></strong>
				<span class="ikdi-option__desc"><?php esc_html_e( 'Faster import. Tick this if importing fails multiple times.', 'ikreate-demo-importer' ); ?></span>
			</span>
		</label>

		<label class="ikdi-option ikdi-option--danger" for="ikdi-reset-<?php echo esc_attr( $id ); ?>">
			<span class="ikdi-check">
				<input class="ikdi-check__input" type="checkbox" id="ikdi-reset-<?php echo esc_attr( $id ); ?>" data-role="reset" />
				<span class="ikdi-check__box" aria-hidden="true"></span>
			</span>
			<span class="ikdi-option__body">
				<strong class="ikdi-option__title"><?php esc_html_e( 'Reset website first', 'ikreate-demo-importer' ); ?></strong>
				<span class="ikdi-option__desc"><?php esc_html_e( 'Deletes all posts, pages, media, taxonomies, widgets and theme settings before importing. This cannot be undone.', 'ikreate-demo-importer' ); ?></span>
			</span>
		</label>
		<?php
	}

	/**
	 * Wizard footer buttons.
	 *
	 * @param bool $back_to_grid Whether the first "Back" returns to the demo grid.
	 */
	private function render_footer( $back_to_grid ) {
		?>
		<div class="ikdi-wizard__footer">
			<button type="button" class="button" data-action="prev" data-first="<?php echo $back_to_grid ? 'grid' : 'none'; ?>">
				<?php echo $back_to_grid ? esc_html__( 'Back to demos', 'ikreate-demo-importer' ) : esc_html__( 'Back', 'ikreate-demo-importer' ); ?>
			</button>
			<span class="ikdi-wizard__spacer"></span>
			<button type="button" class="button button-primary" data-action="next"><?php esc_html_e( 'Next', 'ikreate-demo-importer' ); ?></button>
			<button type="button" class="button button-primary" data-action="start" hidden><?php esc_html_e( 'Import Demo', 'ikreate-demo-importer' ); ?></button>
		</div>
		<?php
	}

	/**
	 * Demo specific notice (import_notice).
	 *
	 * @param string $notice Notice text or limited HTML.
	 */
	private function render_demo_notice( $notice ) {
		if ( '' === trim( $notice ) ) {
			return;
		}
		?>
		<div class="ikdi-callout ikdi-callout--note">
			<span class="dashicons dashicons-info-outline" aria-hidden="true"></span>
			<p>
				<?php
				echo wp_kses(
					$notice,
					array(
						'a'      => array(
							'href'   => array(),
							'target' => array(),
							'rel'    => array(),
						),
						'strong' => array(),
						'em'     => array(),
						'br'     => array(),
						'code'   => array(),
					)
				);
				?>
			</p>
		</div>
		<?php
	}

	/**
	 * Progress screen shown while importing.
	 */
	private function render_progress() {
		?>
		<section class="ikdi-progress" id="ikdi-progress" hidden>
			<div class="ikdi-progress__box">
				<div class="ikdi-progress__icon" id="ikdi-progress-icon" aria-hidden="true"><span class="ikdi-spinner"></span></div>
				<h2 class="ikdi-progress__title" id="ikdi-progress-title"><?php esc_html_e( 'Importing your demo', 'ikreate-demo-importer' ); ?></h2>
				<p class="ikdi-progress__note"><?php esc_html_e( 'Please keep this page open. This can take several minutes.', 'ikreate-demo-importer' ); ?></p>

				<div class="ikdi-progress__bar" id="ikdi-progress-bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
					<span class="ikdi-progress__fill" id="ikdi-progress-fill"></span>
				</div>

				<div class="ikdi-progress__current" id="ikdi-progress-current" aria-live="polite"></div>
				<ul class="ikdi-progress__log" id="ikdi-progress-log"></ul>
				<div class="ikdi-progress__actions" id="ikdi-progress-actions"></div>
			</div>
		</section>
		<?php
	}
}
