<?php
/**
 * Plugin Name: Etch Meta Box Labels
 * Plugin URI: https://github.com/stphnwlkr/etch-meta-box-labels
 * Update URI: https://github.com/stphnwlkr/etch-meta-box-labels/
 * Description: Returns labels and values for Meta Box select fields in Etch's native Meta Box data.
 * Version: 1.0.1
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

/**
 * Look up Meta Box field settings once per object and field key per request.
 *
 * Returned arrays share memory with the Meta Box registry (copy-on-write),
 * so caching them is cheap.
 *
 * @return array<string, mixed>|null
 */
function get_field_settings_cached( string $key, string $object_type, string $type, int $object_id ): ?array {
    static $cache = [];

    $cache_key = $object_type . '|' . $type . '|' . $object_id . '|' . $key;
    if ( ! array_key_exists( $cache_key, $cache ) ) {
        $field = rwmb_get_field_settings(
            $key,
            [
                'object_type' => $object_type,
                'type'        => $type,
            ],
            $object_id
        );
        $cache[ $cache_key ] = is_array( $field ) ? $field : null;
    }

    return $cache[ $cache_key ];
}

function object_labels( array $data, string $object_type, int $object_id, string $type ): array {
    static $running = [];
    $object_key = $object_type . '|' . $object_id;

    if ( isset( $running[ $object_key ] )
        || ! function_exists( 'rwmb_get_field_settings' )
        || ! is_array( $data['metabox'] ?? null )
        || ! $data['metabox']
    ) {
        return $data;
    }

    $running[ $object_key ] = true;

    try {
        foreach ( $data['metabox'] as $key => $value ) {
            $field = get_field_settings_cached( (string) $key, $object_type, $type, $object_id );
            if ( null === $field ) {
                continue;
            }

            $formatted = format_field( $value, $field );

            // Only write when something changed, so PHP doesn't copy the whole metabox array.
            if ( $formatted !== $value ) {
                $data['metabox'][ $key ] = $formatted;
            }
        }
    } finally {
        unset( $running[ $object_key ] );
    }

    return $data;
}

/**
 * Map of settings-page option name / id => field definitions, cached per set of keys.
 *
 * @param array<int|string, mixed> $keys Keys present in $data['metabox'].
 * @return array<string, array<int, array<string, mixed>>>
 */
function get_option_pages( array $keys ): array {
    static $cache = [];

    $cache_key = md5( implode( '|', array_map( 'strval', $keys ) ) );
    if ( isset( $cache[ $cache_key ] ) ) {
        return $cache[ $cache_key ];
    }

    $pages = rwmb_get_registry( 'field' )->get_by_object_type( 'setting' );
    if ( is_callable( [ \MBSP\Factory::class, 'get' ] ) ) {
        foreach ( \MBSP\Factory::get( $keys ) as $id => $page ) {
            $option_name = $page->option_name;
            if ( is_string( $option_name ) && isset( $pages[ $option_name ] ) && ! isset( $pages[ $id ] ) ) {
                $pages[ $id ] = $pages[ $option_name ];
            }
        }
    }

    $cache[ $cache_key ] = is_array( $pages ) ? $pages : [];
    return $cache[ $cache_key ];
}

function option_labels( array $data ): array {
    static $running = false;

    if ( $running
        || ! function_exists( 'rwmb_get_registry' )
        || ! is_array( $data['metabox'] ?? null )
        || ! $data['metabox']
    ) {
        return $data;
    }

    $running = true;

    try {
        $pages = get_option_pages( array_keys( $data['metabox'] ) );

        foreach ( $pages as $option_name => $fields ) {
            $values = $data['metabox'][ $option_name ] ?? null;
            if ( ! is_array( $values ) ) {
                continue;
            }

            $formatted = format_row( $values, $fields );
            if ( $formatted !== $values ) {
                $data['metabox'][ $option_name ] = $formatted;
            }
        }
    } finally {
        $running = false;
    }

    return $data;
}

function format_row( array $row, array $fields ): array {
    foreach ( $fields as $field ) {
        $id = $field['id'] ?? '';
        if ( $id === '' || ! array_key_exists( $id, $row ) ) {
            continue;
        }

        $formatted = format_field( $row[ $id ], $field );
        if ( $formatted !== $row[ $id ] ) {
            $row[ $id ] = $formatted;
        }
    }

    return $row;
}

function format_field( $value, array $field ) {
    $type = $field['type'] ?? '';

    if ( 'group' === $type ) {
        if ( ! is_array( $value ) ) {
            return $value;
        }

        $fields = $field['fields'] ?? [];
        if ( empty( $field['clone'] ) ) {
            return format_row( $value, $fields );
        }

        foreach ( $value as $index => $row ) {
            if ( ! is_array( $row ) ) {
                continue;
            }

            $formatted = format_row( $row, $fields );
            if ( $formatted !== $row ) {
                $value[ $index ] = $formatted;
            }
        }

        return $value;
    }

    if ( ! in_array( $type, [ 'select', 'select_advanced' ], true ) || ! class_exists( 'RWMB_Choice_Field' ) ) {
        return $value;
    }

    // Already wrapped (e.g. the filter ran twice on the same data): leave it alone.
    if ( is_array( $value ) && 2 === count( $value ) && array_key_exists( 'label', $value ) && array_key_exists( 'value', $value ) ) {
        return $value;
    }

    $labels = get_label_map( $field );

    return [
        'label' => format_selection( $value, $labels ),
        'value' => $value,
    ];
}

/**
 * Flat [ option value => label ] map for a select field, cached by option content.
 *
 * Storing plain strings instead of the option objects keeps memory small.
 *
 * @return array<int|string, mixed>
 */
function get_label_map( array $field ): array {
    static $cache = [];

    $options = $field['options'] ?? [];

    try {
        $cache_key = md5( serialize( $options ) );
    } catch ( \Throwable $e ) {
        $cache_key = null; // Unserializable options (e.g. closures): build without caching.
    }

    if ( null !== $cache_key && isset( $cache[ $cache_key ] ) ) {
        return $cache[ $cache_key ];
    }

    $map = [];
    foreach ( \RWMB_Choice_Field::transform_options( $options ) as $option_value => $option ) {
        $map[ $option_value ] = ( is_object( $option ) && isset( $option->label ) ) ? $option->label : $option_value;
    }

    if ( null !== $cache_key ) {
        $cache[ $cache_key ] = $map;
    }

    return $map;
}

function format_selection( $value, array $labels ) {
    if ( is_array( $value ) ) {
        return array_map(
            static function ( $selection ) use ( $labels ) {
                return format_selection( $selection, $labels );
            },
            $value
        );
    }

    if ( ( ! is_string( $value ) && ! is_int( $value ) ) || $value === '' ) {
        return $value;
    }

    return $labels[ $value ] ?? $value;
}
