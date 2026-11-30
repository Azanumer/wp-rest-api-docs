<?php
/**
 * Plugin Name: WP REST API Docs
 * Plugin URI:  https://github.com/Azanumer/wp-rest-api-docs
 * Description: Tools page listing every registered REST API route — methods, arguments, and whether each endpoint has a permission callback. Export the lot as JSON.
 * Version:     1.0.0
 * Requires at least: 5.0
 * Requires PHP: 7.4
 * Author:      Azan Umer
 * Author URI:  https://azanumer.cv
 * License:     MIT
 * Text Domain: wp-rest-api-docs
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'WRAD_VERSION', '1.0.0' );

/**
 * Normalised route list, shared by the admin page and the JSON export.
 *
 * @return array<int, array{route: string, methods: string[], args: string[], has_permission_callback: bool}>
 */
function wrad_get_routes() {
    $server = rest_get_server();
    $routes = array();

    foreach ( $server->get_routes() as $route => $endpoints ) {
        foreach ( $endpoints as $endpoint ) {
            $methods = array();
            foreach ( (array) $endpoint['methods'] as $key => $value ) {
                // Modern WP: ['GET' => true]. Older builds stored a bitmask
                // with numeric keys — take the value in that case.
                $methods[] = is_string( $key ) ? $key : (string) $value;
            }

            $routes[] = array(
                'route'                   => $route,
                'methods'                 => array_values( array_unique( $methods ) ),
                'args'                    => array_keys( (array) ( $endpoint['args'] ?? array() ) ),
                'has_permission_callback' => ! empty( $endpoint['permission_callback'] ),
            );
        }
    }

    // Stable, scannable order: route first, then method.
    usort(
        $routes,
        function ( $a, $b ) {
            $cmp = strcmp( $a['route'], $b['route'] );
            return 0 !== $cmp ? $cmp : strcmp( implode( ',', $a['methods'] ), implode( ',', $b['methods'] ) );
        }
    );

    return $routes;
}

/**
 * Tools → REST API Docs page.
 */
function wrad_admin_page() {
    add_management_page(
        __( 'REST API Docs', 'wp-rest-api-docs' ),
        __( 'REST API Docs', 'wp-rest-api-docs' ),
        'manage_options',
        'wrad-docs',
        'wrad_render_page'
    );
}
add_action( 'admin_menu', 'wrad_admin_page' );

function wrad_render_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to view this page.', 'wp-rest-api-docs' ) );
    }

    $search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
    $routes = wrad_get_routes();

    $total  = count( $routes );
    $public = 0;
    foreach ( $routes as $route ) {
        if ( ! $route['has_permission_callback'] ) {
            $public++;
        }
    }

    if ( '' !== $search ) {
        $routes = array_values(
            array_filter(
                $routes,
                function ( $route ) use ( $search ) {
                    return false !== stripos( $route['route'], $search );
                }
            )
        );
    }

    $export_url = wp_nonce_url( admin_url( 'admin-post.php?action=wrad_export' ), 'wrad_export' );
    ?>
    <div class="wrap">
        <h1><?php esc_html_e( 'REST API Docs', 'wp-rest-api-docs' ); ?></h1>

        <p>
            <?php
            printf(
                /* translators: 1: total routes, 2: public routes. */
                esc_html__( '%1$d routes registered. %2$d endpoint(s) have no permission callback — anyone can call them.', 'wp-rest-api-docs' ),
                $total,
                $public
            );
            ?>
        </p>

        <form method="get" action="">
            <input type="hidden" name="page" value="wrad-docs" />
            <p class="search-box">
                <label class="screen-reader-text" for="wrad-search"><?php esc_html_e( 'Search routes', 'wp-rest-api-docs' ); ?></label>
                <input type="search" id="wrad-search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="/wp/v2/" />
                <?php submit_button( __( 'Filter', 'wp-rest-api-docs' ), 'secondary', '', false ); ?>
                <a class="button" href="<?php echo esc_url( $export_url ); ?>"><?php esc_html_e( 'Export JSON', 'wp-rest-api-docs' ); ?></a>
            </p>
        </form>

        <table class="widefat striped">
            <thead>
                <tr>
                    <th><?php esc_html_e( 'Route', 'wp-rest-api-docs' ); ?></th>
                    <th><?php esc_html_e( 'Methods', 'wp-rest-api-docs' ); ?></th>
                    <th><?php esc_html_e( 'Arguments', 'wp-rest-api-docs' ); ?></th>
                    <th><?php esc_html_e( 'Permission callback', 'wp-rest-api-docs' ); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if ( empty( $routes ) ) : ?>
                    <tr><td colspan="4"><?php esc_html_e( 'No routes match.', 'wp-rest-api-docs' ); ?></td></tr>
                <?php else : ?>
                    <?php foreach ( $routes as $route ) : ?>
                        <tr>
                            <td><code><?php echo esc_html( $route['route'] ); ?></code></td>
                            <td><?php echo esc_html( implode( ', ', $route['methods'] ) ); ?></td>
                            <td>
                                <?php
                                $args = $route['args'];
                                if ( empty( $args ) ) {
                                    esc_html_e( '—', 'wp-rest-api-docs' );
                                } else {
                                    $shown = array_slice( $args, 0, 8 );
                                    echo esc_html( implode( ', ', $shown ) );
                                    if ( count( $args ) > 8 ) {
                                        echo ' ' . esc_html( sprintf( __( '+%d more', 'wp-rest-api-docs' ), count( $args ) - 8 ) );
                                    }
                                }
                                ?>
                            </td>
                            <td>
                                <?php if ( $route['has_permission_callback'] ) : ?>
                                    <?php esc_html_e( 'Set', 'wp-rest-api-docs' ); ?>
                                <?php else : ?>
                                    <strong style="color:#b32d2e;"><?php esc_html_e( 'None — public', 'wp-rest-api-docs' ); ?></strong>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php
}

/**
 * JSON export handler (admin-post.php?action=wrad_export).
 */
function wrad_export() {
    check_admin_referer( 'wrad_export' );

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to export this data.', 'wp-rest-api-docs' ) );
    }

    $data = array(
        'generated_at' => current_time( 'mysql' ),
        'site_url'     => site_url(),
        'routes'       => wrad_get_routes(),
    );

    nocache_headers();
    header( 'Content-Type: application/json; charset=' . get_option( 'blog_charset' ) );
    header( 'Content-Disposition: attachment; filename="rest-api-docs-' . gmdate( 'Y-m-d' ) . '.json"' );
    echo wp_json_encode( $data, JSON_PRETTY_PRINT );
    exit;
}
add_action( 'admin_post_wrad_export', 'wrad_export' );
