<?php
/**
 * Plugin Name: Etch Meta Box Labels
 * Plugin URI: https://github.com/stphnwlkr/etch-meta-box-labels
 * Update URI: https://github.com/stphnwlkr/etch-meta-box-labels/
 * Description: Returns labels and values for Meta Box select fields in Etch's native Meta Box data.
 * Version: 1.0.0
 * Requires at least: 7.0
 * Requires PHP: 8.3
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

namespace RitaKitchen\EtchMetaBoxLabels;

defined( 'ABSPATH' ) || exit;

add_filter( 'etch/dynamic_data/post', __NAMESPACE__ . '\\post_labels', 10, 2 );
add_filter( 'etch/dynamic_data/term', __NAMESPACE__ . '\\term_labels', 10, 3 );
add_filter( 'etch/dynamic_data/user', __NAMESPACE__ . '\\user_labels', 10, 2 );
add_filter( 'etch/dynamic_data/option', __NAMESPACE__ . '\\option_labels' );
add_filter( 'update_plugins_github.com', __NAMESPACE__ . '\\github_update', 10, 3 );

function github_update( $update, array $plugin_data, string $plugin_file ) {
    if ( $plugin_file !== plugin_basename( __FILE__ ) || is_dir( __DIR__ . '/.git' ) ) {
        return $update;
    }

    $repository = 'https://github.com/stphnwlkr/etch-meta-box-labels';
    $response   = wp_safe_remote_get(
        'https://raw.githubusercontent.com/stphnwlkr/etch-meta-box-labels/main/update.json',
        [ 'timeout' => 5, 'limit_response_size' => 8192 ]
    );
    if ( is_wp_error( $response ) || wp_remote_retrieve_response_code( $response ) !== 200 ) {
        return $update;
    }

    $release = json_decode( wp_remote_retrieve_body( $response ), true );
    $version = $release['version'] ?? '';
    if ( ( $release['slug'] ?? '' ) !== 'etch-meta-box-labels'
        || ! is_string( $version ) || ! preg_match( '/^\d+\.\d+\.\d+$/D', $version )
        || ! version_compare( $version, $plugin_data['Version'], '>' ) ) {
        return $update;
    }

    foreach ( [ 'requires', 'requires_php', 'tested' ] as $key ) {
        if ( ! is_string( $release[ $key ] ?? null ) || ! preg_match( '/^\d+\.\d+(?:\.\d+)?$/D', $release[ $key ] ) ) {
            return $update;
        }
    }

    $package = $repository . '/releases/download/' . $version . '/etch-meta-box-labels.zip';
    if ( ( $release['download_url'] ?? '' ) !== $package ) {
        return $update;
    }

    return [
        'id'           => $repository . '/',
        'slug'         => 'etch-meta-box-labels',
        'version'      => $version,
        'url'          => $repository . '/releases/tag/' . $version,
        'package'      => $package,
        'requires'     => $release['requires'],
        'requires_php' => $release['requires_php'],
        'tested'       => $release['tested'],
    ];
}

function post_labels( array $data, int $post_id ): array {
    return object_labels( $data, 'post', $post_id, (string) get_post_type( $post_id ) );
}

function term_labels( array $data, int $term_id, string $taxonomy ): array {
    return object_labels( $data, 'term', $term_id, $taxonomy );
}

function user_labels( array $data, int $user_id ): array {
    return object_labels( $data, 'user', $user_id, 'user' );
}

function object_labels( array $data, string $object_type, int $object_id, string $type ): array {
    if ( ! function_exists( 'rwmb_get_field_settings' ) || ! is_array( $data['metabox'] ?? null ) || ! $data['metabox'] ) {
        return $data;
    }

    foreach ( $data['metabox'] as $key => $value ) {
        $field = rwmb_get_field_settings( (string) $key, [
            'object_type' => $object_type,
            'type'        => $type,
        ], $object_id );
        if ( is_array( $field ) ) {
            $data['metabox'][ $key ] = format_field( $value, $field );
        }
    }

    return $data;
}

function option_labels( array $data ): array {
    if ( ! function_exists( 'rwmb_get_registry' ) || ! is_array( $data['metabox'] ?? null ) || ! $data['metabox'] ) {
        return $data;
    }

    $pages = rwmb_get_registry( 'field' )->get_by_object_type( 'setting' );
    if ( is_callable( [ \MBSP\Factory::class, 'get' ] ) ) {
        foreach ( \MBSP\Factory::get( array_keys( $data['metabox'] ) ) as $id => $page ) {
            $option_name = $page->option_name;
            if ( is_string( $option_name ) && isset( $pages[ $option_name ] ) && ! isset( $pages[ $id ] ) ) {
                $pages[ $id ] = $pages[ $option_name ];
            }
        }
    }
    foreach ( $pages as $option_name => $fields ) {
        $values = $data['metabox'][ $option_name ] ?? null;
        if ( is_array( $values ) ) {
            $data['metabox'][ $option_name ] = format_row( $values, $fields );
        }
    }

    return $data;
}

function format_row( array $row, array $fields ): array {
    foreach ( $fields as $field ) {
        $id = $field['id'] ?? '';
        if ( $id !== '' && array_key_exists( $id, $row ) ) {
            $row[ $id ] = format_field( $row[ $id ], $field );
        }
    }

    return $row;
}

function format_field( $value, array $field ) {
    $type = $field['type'] ?? '';
    if ( 'group' === $type && is_array( $value ) ) {
        $fields = $field['fields'] ?? [];
        if ( empty( $field['clone'] ) ) {
            return format_row( $value, $fields );
        }

        return array_map( static function ( $row ) use ( $fields ) {
            return is_array( $row ) ? format_row( $row, $fields ) : $row;
        }, $value );
    }

    if ( ! in_array( $type, [ 'select', 'select_advanced' ], true ) || ! class_exists( 'RWMB_Choice_Field' ) ) {
        return $value;
    }

    $label = format_selection( $value, \RWMB_Choice_Field::transform_options( $field['options'] ?? [] ) );
    return [ 'label' => $label, 'value' => $value ];
}

function format_selection( $value, array $options ) {
    if ( is_array( $value ) ) {
        return array_map( static function ( $selection ) use ( $options ) {
            return format_selection( $selection, $options );
        }, $value );
    }

    if ( ( ! is_string( $value ) && ! is_int( $value ) ) || $value === '' ) {
        return $value;
    }

    return $options[ $value ]->label ?? $value;
}
