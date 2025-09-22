<?php
/**
 * Core conversion functions.
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Check if GD or Imagick is available.
 *
 * @return array Associative array with availability status.
 */
function imgfmt_check_image_libraries() {
    $status = array(
        'gd' => extension_loaded( 'gd' ),
        'imagick' => extension_loaded( 'imagick' ),
        'webp_support' => false,
    );

    // Check WebP support for GD.
    if ( $status['gd'] ) {
        $gd_info = gd_info();
        $status['webp_support'] = ! empty( $gd_info['WebP Support'] );
    }

    // Check WebP support for Imagick.
    if ( $status['imagick'] ) {
        $imagick_formats = ( new Imagick() )->queryFormats();
        $status['webp_support'] = in_array( 'WEBP', $imagick_formats, true );
    }

    return $status;
}

/**
 * Add file to Media Library.
 *
 * @param string $file_path Path to the file.
 * @param string $filename File name.
 * @return int|WP_Error Attachment ID or error.
 */
function imgfmt_add_to_media_library( $file_path, $filename ) {
    $upload_dir = wp_upload_dir();
    $file_url = str_replace( $upload_dir['basedir'], $upload_dir['baseurl'], $file_path );

    $attachment = array(
        'guid'           => $file_url,
        'post_mime_type' => wp_check_filetype( $filename )['type'],
        'post_title'     => sanitize_file_name( pathinfo( $filename, PATHINFO_FILENAME ) ),
        'post_content'   => '',
        'post_status'    => 'inherit',
    );

    $attachment_id = wp_insert_attachment( $attachment, $file_path );
    if ( is_wp_error( $attachment_id ) ) {
        return $attachment_id;
    }

    require_once ABSPATH . 'wp-admin/includes/image.php';
    $metadata = wp_generate_attachment_metadata( $attachment_id, $file_path );
    wp_update_attachment_metadata( $attachment_id, $metadata );

    return $attachment_id;
}

/**
 * Convert image format.
 *
 * @param string $source_path Source file path.
 * @param string $target_format Target format (jpg, png, webp).
 * @return array|WP_Error Converted file path and attachment ID or error.
 */
function imgfmt_convert_image_format( $source_path, $target_format ) {
    $libraries = imgfmt_check_image_libraries();
    if ( ! $libraries['gd'] && ! $libraries['imagick'] ) {
        return new WP_Error( 'no_extension', __( 'GD or Imagick extension not available. Please contact your hosting provider.', 'image-format-converter' ) );
    }
    if ( 'webp' === $target_format && ! $libraries['webp_support'] ) {
        return new WP_Error( 'no_webp', __( 'WebP support is not available on this server.', 'image-format-converter' ) );
    }

    $settings = get_option( 'imgfmt_settings', array(
        'jpg_quality' => 90,
        'png_compression' => 9,
        'webp_quality' => 80,
        'add_to_media_library' => 1,
    ) );

    $dir = pathinfo( $source_path, PATHINFO_DIRNAME );
    $filename = pathinfo( $source_path, PATHINFO_FILENAME );
    $target_path = $dir . '/' . $filename . '_converted.' . $target_format;

    if ( extension_loaded( 'imagick' ) ) {
        try {
            $imagick = new Imagick( $source_path );
            $imagick->setImageFormat( $target_format );
            if ( 'jpg' === $target_format ) {
                $imagick->setImageCompression( Imagick::COMPRESSION_JPEG );
                $imagick->setImageCompressionQuality( $settings['jpg_quality'] );
            } elseif ( 'png' === $target_format ) {
                $imagick->setImageCompressionQuality( $settings['png_compression'] );
            } elseif ( 'webp' === $target_format ) {
                $imagick->setImageCompressionQuality( $settings['webp_quality'] );
            }
            $imagick->writeImage( $target_path );
            $imagick->clear();
            $imagick->destroy();
        } catch ( Exception $e ) {
            return new WP_Error( 'imagick_error', $e->getMessage() );
        }
    } else {
        $ext = strtolower( pathinfo( $source_path, PATHINFO_EXTENSION ) );
        $image = null;

        switch ( $ext ) {
            case 'jpg':
            case 'jpeg':
                $image = imagecreatefromjpeg( $source_path );
                break;
            case 'png':
                $image = imagecreatefrompng( $source_path );
                break;
            case 'webp':
                $image = imagecreatefromwebp( $source_path );
                break;
            default:
                return new WP_Error( 'invalid_format', __( 'Unsupported source format.', 'image-format-converter' ) );
        }

        if ( ! $image ) {
            return new WP_Error( 'load_error', __( 'Could not load image.', 'image-format-converter' ) );
        }

        if ( in_array( $target_format, array( 'png', 'webp' ), true ) ) {
            imagealphablending( $image, false );
            imagesavealpha( $image, true );
        }

        switch ( $target_format ) {
            case 'jpg':
                imagejpeg( $image, $target_path, $settings['jpg_quality'] );
                break;
            case 'png':
                imagepng( $image, $target_path, $settings['png_compression'] );
                break;
            case 'webp':
                imagewebp( $image, $target_path, $settings['webp_quality'] );
                break;
        }

        imagedestroy( $image );
    }

    if ( ! file_exists( $target_path ) ) {
        return new WP_Error( 'write_error', __( 'Could not save converted image.', 'image-format-converter' ) );
    }

    $result = array( 'file_path' => $target_path );

    // Add to Media Library if enabled.
    if ( ! empty( $settings['add_to_media_library'] ) ) {
        $attachment_id = imgfmt_add_to_media_library( $target_path, basename( $target_path ) );
        if ( is_wp_error( $attachment_id ) ) {
            return $attachment_id;
        }
        $result['attachment_id'] = $attachment_id;
    }

    return $result;
}