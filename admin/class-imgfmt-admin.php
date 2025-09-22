<?php
/**
 * Admin class for the plugin.
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class IMGfmt_Admin {

    public function __construct() {
        add_action( 'admin_menu', array( $this, 'add_menus' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
        add_action( 'admin_post_imgfmt_convert', array( $this, 'handle_conversion' ) );
    }

    /**
     * Add admin menus.
     */
    public function add_menus() {
        add_submenu_page(
            'upload.php',
            __( 'Image Converter', 'image-format-converter' ),
            __( 'Image Converter', 'image-format-converter' ),
            'upload_files',
            'imgfmt-converter',
            array( $this, 'converter_page' )
        );
    }

    /**
     * Enqueue JS/CSS.
     */
    public function enqueue_assets( $hook ) {
        if ( 'media_page_imgfmt-converter' !== $hook ) {
            return;
        }

        wp_enqueue_script( 'jquery' );
        wp_enqueue_media();
        wp_enqueue_script( 'imgfmt-admin-js', IMGfmt_PLUGIN_URL . 'admin/js/imgfmt-admin.js', array( 'jquery' ), IMGfmt_VERSION, true );
        wp_localize_script( 'imgfmt-admin-js', 'imgfmtAjax', array(
            'ajaxurl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'imgfmt_ajax_nonce' ),
            'settings_label' => esc_js( __( 'Conversion Settings', 'image-format-converter' ) ),
            'hide_settings_label' => esc_js( __( 'Hide Settings', 'image-format-converter' ) ),
            'instructions_label' => esc_js( __( 'How to Enable GD and Imagick', 'image-format-converter' ) ),
            'hide_instructions_label' => esc_js( __( 'Hide Instructions', 'image-format-converter' ) ),
        ) );
        wp_enqueue_style( 'imgfmt-admin-css', IMGfmt_PLUGIN_URL . 'admin/css/imgfmt-admin.css', array(), IMGfmt_VERSION );
    }

    /**
     * Converter page callback.
     */
    public function converter_page() {
        $libraries = imgfmt_check_image_libraries();
        ?>
        <div class="wrap imgfmt-wrap">
            <h1 class="imgfmt-title"><?php esc_html_e( 'Image Format Converter', 'image-format-converter' ); ?></h1>
            <p class="imgfmt-description"><?php esc_html_e( 'Convert images between JPG, PNG, and WebP formats with ease. Select an image, choose a format, and get a high-quality result.', 'image-format-converter' ); ?></p>

            <!-- Library Status -->
            <div class="imgfmt-card imgfmt-status">
                <h2><?php esc_html_e( 'Server Status', 'image-format-converter' ); ?></h2>
                <p>
                    <?php
                    printf(
                        /* translators: %1$s: GD status, %2$s: Imagick status, %3$s: WebP status */
                        esc_html__( 'GD: %1$s | Imagick: %2$s | WebP Support: %3$s', 'image-format-converter' ),
                        $libraries['gd'] ? esc_html__( 'Available', 'image-format-converter' ) : esc_html__( 'Not Available', 'image-format-converter' ),
                        $libraries['imagick'] ? esc_html__( 'Available', 'image-format-converter' ) : esc_html__( 'Not Available', 'image-format-converter' ),
                        $libraries['webp_support'] ? esc_html__( 'Available', 'image-format-converter' ) : esc_html__( 'Not Available', 'image-format-converter' )
                    );
                    ?>
                </p>
            </div>

            <!-- Buttons -->
            <div class="imgfmt-buttons">
                <?php if ( current_user_can( 'manage_options' ) ) : ?>
                    <button type="button" id="imgfmt-settings-toggle" class="imgfmt-button imgfmt-button-secondary"><?php esc_html_e( 'Conversion Settings', 'image-format-converter' ); ?></button>
                <?php endif; ?>
                <button type="button" id="imgfmt-instructions-toggle" class="imgfmt-button imgfmt-button-secondary"><?php esc_html_e( 'How to Enable GD and Imagick', 'image-format-converter' ); ?></button>
            </div>

            <!-- Instructions Section -->
            <div id="imgfmt-instructions" class="imgfmt-card imgfmt-toggle-section">
                <h2><?php esc_html_e( 'How to Enable GD or Imagick', 'image-format-converter' ); ?></h2>
                <p><?php esc_html_e( 'The plugin requires GD (recommended) or Imagick to convert images. Follow these steps for your server type. Contact your hosting provider if unsure.', 'image-format-converter' ); ?></p>
                <ul>
                    <li><strong><?php esc_html_e( 'Shared Hosting (e.g., Bluehost, SiteGround, HostGator, DreamHost):', 'image-format-converter' ); ?></strong> <?php esc_html_e( 'Log in to your control panel (e.g., cPanel, Plesk). Go to "PHP Extensions" or "Select PHP Version", enable "gd" or "imagick", and save. For SiteGround: Site Tools > Dev > PHP Manager > PHP Extensions. If unavailable, contact support: "Please enable GD or Imagick with WebP support for PHP 8.0+."', 'image-format-converter' ); ?></li>
                    <li><strong><?php esc_html_e( 'Local Environment (XAMPP, WAMP, MAMP):', 'image-format-converter' ); ?></strong> <?php esc_html_e( 'For GD: Open XAMPP Control Panel > Apache > Config > PHP (php.ini). Find ";extension=gd", remove the ";", save, and restart Apache. For Imagick: Install ImageMagick (imagemagick.org), download php_imagick.dll (pecl.php.net, match PHP version, e.g., 8.1 TS x64), copy to xampp/php/ext, add "extension=imagick" to php.ini, copy DLLs to apache/bin, restart Apache.', 'image-format-converter' ); ?></li>
                    <li><strong><?php esc_html_e( 'VPS/Dedicated Server (e.g., Ubuntu, CentOS):', 'image-format-converter' ); ?></strong> <?php esc_html_e( 'SSH into your server. For Ubuntu: Run "sudo apt update", then "sudo apt install php-gd" or "sudo apt install imagemagick php-imagick". For CentOS: Run "sudo yum install php-gd" or "sudo yum install imagemagick php-imagick". Restart Apache: "sudo service apache2 restart" (Ubuntu) or "sudo systemctl restart httpd" (CentOS).', 'image-format-converter' ); ?></li>
                    <li><strong><?php esc_html_e( 'Cloud Hosting (e.g., AWS EC2, DigitalOcean, Linode):', 'image-format-converter' ); ?></strong> <?php esc_html_e( 'SSH into your instance. Install GD/Imagick as above (apt for Ubuntu, yum/dnf for CentOS). For AWS, use "amazon-linux-extras install php8.1". Restart web server. If managed, contact support.', 'image-format-converter' ); ?></li>
                </ul>
                <p><?php esc_html_e( 'Verify via Tools > Site Health > Info > Server or create `info.php` with `<?php phpinfo(); ?>` in your site root, check for "GD" or "imagick", then delete. For WebP, ensure libwebp is installed.', 'image-format-converter' ); ?></p>
            </div>

            <?php if ( ! $libraries['gd'] && ! $libraries['imagick'] ) : ?>
                <div class="imgfmt-card imgfmt-notice imgfmt-notice-error">
                    <p><?php esc_html_e( 'No image processing libraries (GD or Imagick) are available. Click "How to Enable GD and Imagick" above for setup instructions.', 'image-format-converter' ); ?></p>
                </div>
            <?php else : ?>
                <!-- Conversion Form -->
                <div class="imgfmt-card">
                    <h2><?php esc_html_e( 'Convert Your Image', 'image-format-converter' ); ?></h2>
                    <form id="imgfmt-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                        <input type="hidden" name="action" value="imgfmt_convert">
                        <?php wp_nonce_field( 'imgfmt_convert_action', 'imgfmt_nonce' ); ?>

                        <div class="imgfmt-field">
                            <label for="imgfmt-image-url"><?php esc_html_e( 'Select or Upload Image:', 'image-format-converter' ); ?></label>
                            <input type="text" id="imgfmt-image-url" name="imgfmt_image_url" readonly>
                            <button type="button" id="imgfmt-upload-button" class="imgfmt-button imgfmt-button-primary"><?php esc_html_e( 'Select Image', 'image-format-converter' ); ?></button>
                        </div>

                        <div class="imgfmt-field">
                            <label for="imgfmt-target-format"><?php esc_html_e( 'Target Format:', 'image-format-converter' ); ?></label>
                            <select id="imgfmt-target-format" name="imgfmt_target_format">
                                <option value="jpg"><?php esc_html_e( 'JPG', 'image-format-converter' ); ?></option>
                                <option value="png"><?php esc_html_e( 'PNG', 'image-format-converter' ); ?></option>
                                <?php if ( $libraries['webp_support'] ) : ?>
                                    <option value="webp"><?php esc_html_e( 'WebP', 'image-format-converter' ); ?></option>
                                <?php endif; ?>
                            </select>
                        </div>

                        <input type="submit" class="imgfmt-button imgfmt-button-primary imgfmt-button-large" value="<?php esc_attr_e( 'Convert Now', 'image-format-converter' ); ?>">
                    </form>
                    <div id="imgfmt-result"></div>
                </div>

                <?php if ( current_user_can( 'manage_options' ) ) : ?>
                    <!-- Settings Section -->
                    <div id="imgfmt-settings" class="imgfmt-card imgfmt-toggle-section">
                        <h2><?php esc_html_e( 'Conversion Settings', 'image-format-converter' ); ?></h2>
                        <form method="post" action="options.php">
                            <?php
                            settings_fields( 'imgfmt_settings_group' );
                            do_settings_sections( 'imgfmt-settings' );
                            submit_button( __( 'Save Settings', 'image-format-converter' ), 'imgfmt-button imgfmt-button-primary' );
                            ?>
                        </form>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Register settings.
     */
    public function register_settings() {
        register_setting( 'imgfmt_settings_group', 'imgfmt_settings', array( $this, 'sanitize_settings' ) );

        add_settings_section( 'imgfmt_quality_section', null, null, 'imgfmt-settings' );

        add_settings_field( 'jpg_quality', __( 'JPG Quality (0-100)', 'image-format-converter' ), array( $this, 'field_callback' ), 'imgfmt-settings', 'imgfmt_quality_section', array( 'name' => 'jpg_quality', 'default' => 90 ) );
        add_settings_field( 'png_compression', __( 'PNG Compression (0-9)', 'image-format-converter' ), array( $this, 'field_callback' ), 'imgfmt-settings', 'imgfmt_quality_section', array( 'name' => 'png_compression', 'default' => 9 ) );
        add_settings_field( 'webp_quality', __( 'WebP Quality (0-100)', 'image-format-converter' ), array( $this, 'field_callback' ), 'imgfmt-settings', 'imgfmt_quality_section', array( 'name' => 'webp_quality', 'default' => 80 ) );
        add_settings_field( 'add_to_media_library', __( 'Add Converted Images to Media Library', 'image-format-converter' ), array( $this, 'field_callback' ), 'imgfmt-settings', 'imgfmt_quality_section', array( 'name' => 'add_to_media_library', 'default' => 1, 'type' => 'checkbox' ) );
    }

    /**
     * Settings field callback.
     */
    public function field_callback( $args ) {
        $settings = get_option( 'imgfmt_settings', array() );
        $value = isset( $settings[ $args['name'] ] ) ? $settings[ $args['name'] ] : $args['default'];
        if ( isset( $args['type'] ) && $args['type'] === 'checkbox' ) {
            printf( '<label><input type="checkbox" name="imgfmt_settings[%s]" value="1" %s> %s</label>',
                esc_attr( $args['name'] ),
                checked( 1, $value, false ),
                esc_html__( 'Enable', 'image-format-converter' )
            );
        } else {
            printf( '<input type="number" name="imgfmt_settings[%s]" value="%d" min="0" max="%d" class="imgfmt-input">',
                esc_attr( $args['name'] ),
                esc_attr( $value ),
                'jpg_quality' === $args['name'] || 'webp_quality' === $args['name'] ? 100 : 9
            );
        }
    }

    /**
     * Sanitize settings.
     */
    public function sanitize_settings( $input ) {
        $output = array();
        $output['jpg_quality'] = absint( $input['jpg_quality'] );
        $output['jpg_quality'] = max( 0, min( 100, $output['jpg_quality'] ) );

        $output['png_compression'] = absint( $input['png_compression'] );
        $output['png_compression'] = max( 0, min( 9, $output['png_compression'] ) );

        $output['webp_quality'] = absint( $input['webp_quality'] );
        $output['webp_quality'] = max( 0, min( 100, $output['webp_quality'] ) );

        $output['add_to_media_library'] = isset( $input['add_to_media_library'] ) ? 1 : 0;

        return $output;
    }

    /**
     * Handle conversion submission.
     */
    public function handle_conversion() {
        check_admin_referer( 'imgfmt_convert_action', 'imgfmt_nonce' );

        if ( ! current_user_can( 'upload_files' ) ) {
            wp_die( esc_html__( 'Insufficient permissions.', 'image-format-converter' ) );
        }

        // Validate $_POST inputs
        if ( ! isset( $_POST['imgfmt_image_url'] ) || ! isset( $_POST['imgfmt_target_format'] ) ) {
            add_settings_error( 'imgfmt_messages', 'imgfmt_error', __( 'Missing required input.', 'image-format-converter' ), 'error' );
            set_transient( 'settings_errors', get_settings_errors(), 30 );
            wp_safe_redirect( wp_get_referer() );
            exit;
        }

        $image_url = sanitize_text_field( wp_unslash( $_POST['imgfmt_image_url'] ) );
        $target_format = sanitize_text_field( wp_unslash( $_POST['imgfmt_target_format'] ) );

        if ( empty( $image_url ) || ! in_array( $target_format, array( 'jpg', 'png', 'webp' ), true ) ) {
            add_settings_error( 'imgfmt_messages', 'imgfmt_error', __( 'Invalid input.', 'image-format-converter' ), 'error' );
            set_transient( 'settings_errors', get_settings_errors(), 30 );
            wp_safe_redirect( wp_get_referer() );
            exit;
        }

        $upload_dir = wp_upload_dir();
        $image_path = str_replace( $upload_dir['baseurl'], $upload_dir['basedir'], $image_url );

        if ( ! file_exists( $image_path ) ) {
            add_settings_error( 'imgfmt_messages', 'imgfmt_error', __( 'Image not found.', 'image-format-converter' ), 'error' );
            set_transient( 'settings_errors', get_settings_errors(), 30 );
            wp_safe_redirect( wp_get_referer() );
            exit;
        }

        $result = imgfmt_convert_image_format( $image_path, $target_format );

        if ( is_wp_error( $result ) ) {
            add_settings_error( 'imgfmt_messages', 'imgfmt_error', $result->get_error_message(), 'error' );
        } else {
            $new_url = str_replace( $upload_dir['basedir'], $upload_dir['baseurl'], $result['file_path'] );
            $message = sprintf(
                /* translators: %1$s: File name, %2$s: File URL */
                __( 'Conversion successful! New image: <a href="%1$s" target="_blank">%2$s</a>.', 'image-format-converter' ),
                esc_url( $new_url ),
                esc_html( basename( $result['file_path'] ) )
            );
            if ( ! empty( $result['attachment_id'] ) ) {
                $media_link = admin_url( 'post.php?post=' . $result['attachment_id'] . '&action=edit' );
                $message .= sprintf(
                    /* translators: %s: Media Library link */
                    __( ' View in <a href="%s">Media Library</a>.', 'image-format-converter' ),
                    esc_url( $media_link )
                );
            }
            add_settings_error( 'imgfmt_messages', 'imgfmt_success', $message, 'success' );
        }

        set_transient( 'settings_errors', get_settings_errors(), 30 );
        wp_safe_redirect( wp_get_referer() );
        exit;
    }
}