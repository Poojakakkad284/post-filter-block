<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * REST API routes and callbacks for Post Filter Block.
 */

class PFB_API {

    public function __construct() {
        // Constructor can be used for initial setup if needed
        add_action( 'rest_api_init', array( $this, 'pfb_register_rest_routes' ) );
    }

    /**
     * Register REST routes to:
     *  - return distinct difficulty values (for the editor dropdown)
     *  - return simplified posts filtered by difficulty (for editor preview)
     */
    public function pfb_register_rest_routes() {
        register_rest_route( 'post-filter-block/v1', '/difficulties', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'pfb_get_difficulties' ),
            'permission_callback' => '__return_true',
        ) );

        register_rest_route( 'post-filter-block/v1', '/posts', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'pfb_get_posts_for_editor' ),
            'permission_callback' => '__return_true',
            'args'                => array(
                'difficulty' => array(
                    'required' => false,
                    'type'     => 'string',
                ),
                'per_page' => array(
                    'required' => false,
                    'type'     => 'integer',
                    'default'  => 5,
                ),
            ),
        ) );
    }

    
    /**
     * Fetch distinct values of the 'difficulty_level' meta key across published posts/events.
     *
     * @return WP_REST_Response
     */
    public function pfb_get_difficulties( WP_REST_Request $request ) {
        global $wpdb;

        $meta_key = 'difficulty_level';

        // Join posts table to ensure we only return values attached to published posts or events.
        $sql = "
            SELECT DISTINCT pm.meta_value
            FROM {$wpdb->postmeta} pm
            INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
            WHERE pm.meta_key = %s
            AND pm.meta_value != ''
            AND p.post_status = 'publish'
            AND p.post_type IN ('event')
            ORDER BY pm.meta_value ASC
        ";

        $results = $wpdb->get_col( $wpdb->prepare( $sql, $meta_key ) );

        if ( empty( $results ) ) {
            $results = array();
        }

        return rest_ensure_response( array_values( $results ) );
    }

    /**
     * Return a simplified list of posts/events filtered by difficulty for the editor preview.
     *
     * @param WP_REST_Request $request
     * @return WP_REST_Response
     */
    public function pfb_get_posts_for_editor( WP_REST_Request $request ) {
        $difficulty = $request->get_param( 'difficulty' );
        $per_page   = intval( $request->get_param( 'per_page' ) );
        if ( 0 === $per_page ) {
            $per_page = 5;
        }

        $args = array(
            'post_type'      => 'event',
            'post_status'    => 'publish',
            'posts_per_page' => $per_page,
        );

        if ( $difficulty ) {
            $args['meta_query'] = array(
                array(
                    'key'   => 'difficulty_level',
                    'value' => sanitize_text_field( $difficulty ),
                ),
            );
        }

        $query = new WP_Query( $args );

        $data = array();

        if ( $query->have_posts() ) {
            while ( $query->have_posts() ) {
                $query->the_post();
                $featured = '';
                if ( has_post_thumbnail() ) {
                    $featured = get_the_post_thumbnail_url( get_the_ID(), 'medium' );
                }
                $data[] = array(
                    'id'             => get_the_ID(),
                    'title'          => get_the_title(),
                    'excerpt'        => get_the_excerpt(),
                    'permalink'      => get_permalink(),
                    'difficulty'     => get_post_meta( get_the_ID(), 'difficulty_level', true ),
                    'post_type'      => get_post_type( get_the_ID() ),
                    'featured_image' => $featured,
                );
            }
        }

        wp_reset_postdata();

        return rest_ensure_response( $data );
    }
  
}