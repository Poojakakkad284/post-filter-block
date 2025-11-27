<?php
if( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * BLock registration and initialization class.
 */
class PFB_Block {

    public function __construct() {
        // Constructor can be used for initial setup if needed
        add_action( 'init', array( $this, 'pfb_register_block' ));
    }

    /**
     * Register block editor script & styles, and the block type with server-side render.
     */
    public function pfb_register_block() {
        $script_asset_path = PFB_PLUGIN_DIR . 'block/block.js';

        // Register editor script (no build step required: use WP-provided globals)
        wp_register_script(
            'pfb-block-editor',
            PFB_PLUGIN_URL . 'block/block.js',
            array( 'wp-blocks', 'wp-element', 'wp-editor', 'wp-components', 'wp-data', 'wp-api-fetch' ),
            filemtime( $script_asset_path )
        );

        // Optional: editor and front-end styles
        wp_register_style(
            'pfb-block-editor-style',
            PFB_PLUGIN_URL . 'block/editor.css',
            array( 'wp-edit-blocks' ),
            filemtime( PFB_PLUGIN_DIR . 'block/editor.css' )
        );

        wp_register_style(
            'pfb-block-style',
            PFB_PLUGIN_URL . 'block/style.css',
            array(),
            filemtime( PFB_PLUGIN_DIR . 'block/style.css' )
        );

        register_block_type( 'pfb/post-list', array(
            'editor_script'   => 'pfb-block-editor',
            'editor_style'    => 'pfb-block-editor-style',
            'style'           => 'pfb-block-style',
            'attributes'      => array(
                'difficulty' => array(
                    'type'    => 'string',
                    'default' => '',
                ),
                'postsToShow' => array(
                    'type'    => 'number',
                    'default' => 5,
                ),
                'columns' => array(
                    'type' => 'number',
                    'default' => 3,
                ),
            ),
            'render_callback' => array( $this, 'pfb_render_post_list' ),
        ) );
    }

    /**
     * Server-side render callback for the block.
     *
     * @param array $attributes Block attributes.
     *
     * @return string HTML output.
     */
    public function pfb_render_post_list( $attributes ) {
        // Default attributes
        $difficulty    = isset( $attributes['difficulty'] ) ? sanitize_text_field( $attributes['difficulty'] ) : '';
        $posts_to_show = isset( $attributes['postsToShow'] ) ? intval( $attributes['postsToShow'] ) : 5;
        $columns       = isset( $attributes['columns'] ) ? intval( $attributes['columns'] ) : 3;
        if ( $columns < 1 || $columns > 4 ) {
            $columns = 3;
        }

        $args = array(
            'post_type'      => array( 'post', 'event' ),
            'post_status'    => 'publish',
            'posts_per_page' => $posts_to_show,
        );

        if ( '' !== $difficulty ) {
            $args['meta_query'] = array(
                array(
                    'key'   => 'difficulty_level',
                    'value' => $difficulty,
                ),
            );
        }

        $query = new WP_Query( $args );

        $classes = 'pfb-post-list pfb-columns-' . $columns;
        $markup  = '<div class="' . esc_attr( $classes ) . '">';

        if ( $query->have_posts() ) {
            $markup .= '<ul class="pfb-list">';
            while ( $query->have_posts() ) {
                $query->the_post();
                $meta_value = get_post_meta( get_the_ID(), 'difficulty_level', true );
                $has_thumb  = has_post_thumbnail( get_the_ID() );
                $thumb_html = '';
                if ( $has_thumb ) {
                    $thumb_url = get_the_post_thumbnail_url( get_the_ID(), 'medium' );
                    $thumb_id = get_post_thumbnail_id( get_the_ID() );
                    $alt = get_post_meta( $thumb_id, '_wp_attachment_image_alt', true );
                    $alt = $alt ? $alt : get_the_title( get_the_ID() );
                    $thumb_html = '<div class="pfb-thumb"><a href="' . esc_url( get_permalink() ) . '"><img src="' . esc_url( $thumb_url ) . '" alt="' . esc_attr( $alt ) . '"/></a></div>';
                }

                $markup    .= '<li class="pfb-item">';
                if ( $thumb_html ) {
                    $markup .= $thumb_html;
                }
                $markup    .= '<div class="pfb-item-body">';
                $markup    .= '<h3 class="pfb-title"><a href="' . esc_url( get_permalink() ) . '">' . get_the_title() . '</a></h3>';
                $markup    .= '<div class="pfb-excerpt">' . get_the_excerpt() . '</div>';
                if ( $meta_value ) {
                    $markup .= '<div class="pfb-meta"><strong>' . esc_html__( 'Difficulty:', 'post-filter-block' ) . '</strong> ' . esc_html( $meta_value ) . '</div>';
                }
                $markup    .= '</div>'; // .pfb-item-body
                $markup    .= '</li>';
            }
            $markup .= '</ul>';
        } else {
            $markup .= '<p>' . esc_html__( 'No posts found.', 'post-filter-block' ) . '</p>';
        }

        wp_reset_postdata();

        $markup .= '</div>';

        return $markup;
    }


}