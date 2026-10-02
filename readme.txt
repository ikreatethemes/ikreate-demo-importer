=== Ikreate Demo Importer ===
Contributors: ikreatethemes
Tags: demo importer, one click demo import, import, widgets, customizer
Requires at least: 5.5
Tested up to: 7.1
Stable tag: 1.0.3
Requires PHP: 7.4
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Import theme demo content, customizer settings, widgets and menus with one click. Built for Ikreate Themes and extendable for any theme.

== Description ==

Ikreate Demo Importer lets you import a ready-made demo of your theme in a few clicks. It is designed for the WordPress themes developed by [Ikreate Themes](https://ikreatethemes.com/wordpress-themes/), and any theme or plugin author can add demos with a simple filter (see below).

Go to **Appearance > Import Demo Data**. What you see depends on your theme:

* **The active theme (or a plugin) provides demos:** the demo library is shown directly, with animated search and category filters. A **Switch to Manual Import** button in the header lets you import your own files instead.
* **No demos are provided:** the **Manual Import** is shown right away, where you upload your own `content.xml`, `widget.wie` and `customizer.dat` files.

= Import steps =

1. **Choose a demo** and click **Install Demo**.
2. **Choose plugins.** Required plugins are always installed, recommended plugins can be switched off. Each plugin shows whether it is already active.
3. **Choose options:** exclude images (faster) and/or reset the website first.
4. **Import.** A progress screen shows every step while the demo is imported.

= What gets imported =

* Posts, pages, media, menus and terms (`content.xml`)
* Customizer settings (`customizer.dat`)
* Widgets and sidebars (`widget.wie` or `.json`)
* Elementor kit and styles, when Elementor is used by the demo

= Features =

* One-click demo import with a clear step-by-step wizard
* Choose which plugins to install (required and recommended plugins)
* Manual import: upload your own content, widget and customizer files
* Optional website reset and option to skip images
* Search and filter demos by category or page builder
* Demos are added with a simple filter, the same way for themes and plugins

= Manual Import =

Four steps: files, suggested plugins, pages & menus, options. Choose your files:

* `content.xml` - a WordPress export (WXR) created with **Tools > Export**
* `widget.wie` (or `.json`) - created with the [Widget Importer & Exporter](https://wordpress.org/plugins/widget-importer-exporter/) plugin
* `customizer.dat` - created with the [Customizer Export/Import](https://wordpress.org/plugins/customizer-export-import/) plugin. It is only accepted if it was exported from the theme that is active now.

Every file is optional, but you need at least one. In the **Pages & menus** step you can enter the slug of an imported page to use as the front page and the posts page, and choose which menu is shown in each menu location of your theme. The menus found in your `content.xml` are suggested and matched to the locations automatically. Menus that do not exist are never created. Files are checked before anything on your site is changed. The uploaded files are deleted when the import finishes. The maximum file size is the upload limit of your server, which is shown on the page.

= Adding demos from your theme or plugin =

Register your demos with the `ikdi_import_files` filter. As soon as at least one demo is added, the demo library is shown first and the Manual Import stays available through the **Switch to Manual Import** button.

    function my_theme_import_files() {
        return array(
            array(
                'import_file_name'           => 'Demo Import 1',
                'categories'                 => array( 'Category 1', 'Category 2' ),
                'import_file_url'            => 'https://www.example.com/demo/content.xml',
                'import_widget_file_url'     => 'https://www.example.com/demo/widgets.json',
                'import_customizer_file_url' => 'https://www.example.com/demo/customizer.dat',
                'type'                       => 'free',
                'pagebuilder'                => array( 'customizer' => "Customizer", 'elementor' => "Elementor" ),
                'import_preview_image_url'   => 'https://www.example.com/demo/preview.jpg',
                'import_notice'              => __( 'After you import this demo, you will have to set up the slider separately.', 'your-textdomain' ),
                'preview_url'                => 'https://www.example.com/my-demo-1',

                // Optional extras.
                'home_slug'                  => 'home',
                'blog_slug'                  => 'blog',
                'menu_array'                 => array( 'primary' => 'Primary', 'top' => 'Top Menu' ), // Theme menu location => menu name.
                'plugins'                    => array(
                    'elementor'      => array(
                        'name'      => 'Elementor',
                        'source'    => 'wordpress',
                        'file_path' => 'elementor/elementor.php',
                        // Plugins are required unless "required" is false.
                    ),
                    'contact-form-7' => array(
                        'name'        => 'Contact Form 7',
                        'source'      => 'wordpress',
                        'file_path'   => 'contact-form-7/wp-contact-form-7.php',
                        'required'    => false,
                        'description' => 'Adds the contact forms.',
                    ),
                ),
            ),
            array(
                'import_file_name'           => 'Demo Import 2',
                'categories'                 => array( 'New category', 'Old category' ),
                'import_file_url'            => 'https://www.example.com/demo/content2.xml',
                'import_widget_file_url'     => 'https://www.example.com/demo/widgets2.json',
                'import_customizer_file_url' => 'https://www.example.com/demo/customize2r.dat',
                'type'                       => 'free',
                'pagebuilder'                => array( 'elementor' => "Elementor" ),
                'import_preview_image_url'   => 'https://www.example.com/demo/preview2.jpg',
                'import_notice'              => __( 'After you import this demo, you will have to set up the slider separately.', 'your-textdomain' ),
                'preview_url'                => 'https://www.example.com/my-demo-2',

                // Optional extras.
                'home_slug'                  => 'home',
                'blog_slug'                  => 'blog',
                'menu_array'                 => array( 'menu-1' => 'Primary', 'menu-2' => 'Top Menu' ), // Theme menu location => menu name.
                'plugins'                    => array(
                    'contact-form-7' => array(
                        'name'        => 'Contact Form 7',
                        'source'      => 'wordpress',
                        'file_path'   => 'contact-form-7/wp-contact-form-7.php',
                        'required'    => false,
                        'description' => 'Adds the contact forms.',
                    ),
                    'elementor'      => array(
                        'name'      => 'Elementor',
                        'source'    => 'wordpress',
                        'file_path' => 'elementor/elementor.php',
                        'required'    => true,
                    ),
                ),
            ),
        );
    }
    add_filter( 'ikdi_import_files', 'my_theme_import_files' );

Notes:

* All file URLs must use HTTPS. Every file is optional, but a demo needs at least one of them.
* `import_file_name` is required. The categories become filters on the page.
* Plugins are installed from WordPress.org only. Plugins from other sources are listed but must be installed manually.
* `import_notice` may contain the HTML tags `a`, `strong`, `em`, `br` and `code`.
* Alternatively, a single ZIP package with `content.xml`, `customizer.dat` and `widget.wie` inside a folder named like the demo can be used with the `ikdi_demo_data_config` filter and the `external_url` key.

More filters:

* `ikdi_show_pro_demos` - return `true` to also list Premium demos (they only show a "Buy Now" button). Premium demos are hidden by default, so only free demos are listed.
* `ikdi_enable_manual_import` - return `false` to remove the Manual Import when demos are available (it is always available when there are no demos).
* `ikdi_manual_import_plugins` - change the plugins suggested on the Manual Import.
* `ikdi_allowed_url_schemes` - allowed URL schemes for demo files (HTTPS only by default).

= External services =

The plugin does not collect, track or send any personal data, and it runs only in the WordPress admin. It contacts the services below only when an administrator opens **Appearance > Import Demo Data** (demo preview images) or clicks **Install Demo** / **Import**:

* **WordPress.org plugin API** (`api.wordpress.org`): used to install the plugins a demo needs, the same way **Plugins > Add New** does. Only the plugin slug is sent. [Privacy policy](https://wordpress.org/about/privacy/).
* **The demo file host supplied by your theme or plugin**: the preview images are shown on the page, and the demo files (content, widgets, customizer settings) are loaded from the HTTPS addresses that your active theme or plugin registers. For Ikreate Themes these files are hosted by [Ikreate Themes](https://ikreatethemes.com/). Only a normal HTTP request is made (your server's IP address is visible to the host); no site data is sent.
* **Image hosts named inside a demo**: when images are imported, they are downloaded from the addresses written in the demo files. Tick **Exclude images** to skip this.

The Manual Import never contacts a demo host; it only reads the files you upload.

== Installation ==

1. Go to **Plugins > Add New** in your WordPress dashboard.
2. Search for "Ikreate Demo Importer", then click **Install Now**.
3. Click **Activate**.
4. Go to **Appearance > Import Demo Data** and choose a demo.

== Frequently Asked Questions ==

= Where is the "Import Demo" page? =

Go to **Appearance > Import Demo Data** in your WordPress dashboard.

= Which themes are supported? =

All themes developed by Ikreate Themes. Other themes can be supported by registering demos with the `ikdi_import_files` filter (see the Description). Every theme can use the Manual Import without any code.

= Can I import my own files instead of a demo? =

Yes. Use the **Manual Import** tab and upload `content.xml`, `widget.wie` and/or `customizer.dat`. See the Description for how to create these files.

= The customizer file is rejected. Why? =

The plugin only imports customizer settings that were exported from the same theme that is active now. Activate that theme, or remove the file from the upload.

= When is the Manual Import shown? =

When the active theme (or a plugin) does not provide any demos it is the only screen. When demos are available, the demo library is shown first and the **Switch to Manual Import** button in the header opens the Manual Import. Theme authors can remove the button with the `ikdi_enable_manual_import` filter.

= Can I choose which plugins are installed? =

Yes. The second step of the import lists the plugins of the demo. Required plugins are always installed, recommended plugins can be unticked. On the Manual Import you can tick suggested plugins such as Elementor or WooCommerce.

= Will the import delete my existing content? =

Not unless you tick **Reset website first** in the options step. Resetting deletes your posts, pages, media, taxonomies, widgets and theme settings, and it cannot be undone. Back up your site first, for example with the [All-in-One WP Migration](https://wordpress.org/plugins/all-in-one-wp-migration/) plugin.

= The import failed or timed out. What can I do? =

Try again and tick **Exclude images** to make the import much faster. Also make sure your server allows a PHP execution time of at least 300 seconds and a memory limit of at least 256 MB.

= What is the plugin license? =

The plugin is released under the GPLv3 or later license.

== Changelog ==

= 1.0.3 - 2nd October 2026 =
* Fixed issues identified during the WordPress.org plugin review.
* Improved compatibility with WordPress.org plugin guidelines.

= 1.0.2 - 26th February 2026 =
* Fixed issues identified during plugin review.
* Improved plugin compatibility and code quality.

= 1.0.1 - 25th January 2026 =
* Fixed issues identified during plugin review.
* Improved plugin stability.

= 1.0.0 - 22nd January 2026 =
* Initial release.


