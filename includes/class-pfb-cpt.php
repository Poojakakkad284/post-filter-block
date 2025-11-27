<?php
if( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Custom Post Type registration class.
 */

class PFB_CPT {

    public function __construct() {
        add_action( 'init', array( $this, 'register_event_cpt' ) );
        add_action( 'add_meta_boxes', array( $this, 'add_difficulty_level_metabox' ) );
        add_action( 'save_post', array( $this, 'save_difficulty_level_metabox' ) );
    }

    public function register_event_cpt() {
        $labels = array(
            'name'               => _x( 'Events', 'post type general name', PFB_TEXT_DOMAIN ),
            'singular_name'      => _x( 'Event', 'post type singular name', PFB_TEXT_DOMAIN ),
            'menu_name'          => _x( 'Events', 'admin menu', PFB_TEXT_DOMAIN ),
            'name_admin_bar'     => _x( 'Event', 'add new on admin bar', PFB_TEXT_DOMAIN ),
            'add_new'            => _x( 'Add New', 'event', PFB_TEXT_DOMAIN ),
            'add_new_item'       => __( 'Add New Event', PFB_TEXT_DOMAIN ),
            'new_item'           => __( 'New Event', PFB_TEXT_DOMAIN ),
            'edit_item'          => __( 'Edit Event', PFB_TEXT_DOMAIN ),
            'view_item'          => __( 'View Event', PFB_TEXT_DOMAIN ),
            'all_items'          => __( 'All Events', PFB_TEXT_DOMAIN ),
            'search_items'       => __( 'Search Events', PFB_TEXT_DOMAIN ),
            'parent_item_colon'  => __( 'Parent Events:', PFB_TEXT_DOMAIN ),
            'not_found'          => __( 'No events found.', PFB_TEXT_DOMAIN ),
            'not_found_in_trash' => __( 'No events found in Trash.', PFB_TEXT_DOMAIN )
        );

        $args = array(
            'labels'             => $labels,
            'public'             => true,
            'publicly_queryable' => true,
            'show_ui'            => true,
            'show_in_menu'       => true,
            'query_var'          => true,
            'rewrite'            => array( 'slug' => 'event' ),
            'capability_type'    => 'post',
            'has_archive'        => true,
            'hierarchical'       => false,
            'menu_position'      => null,
            'supports'           => array( 'title', 'editor', 'author', 'thumbnail', 'excerpt', 'comments' ),
        );
        register_post_type( 'event', $args );
    }
    
    public function add_difficulty_level_metabox() {
        add_meta_box(
            'pfb_difficulty_level',
            __( 'Difficulty Level', PFB_TEXT_DOMAIN ),
            array( $this, 'render_difficulty_level_metabox' ),
            'event',
            'side',
            'default'
        );
    }

    public function render_difficulty_level_metabox( $post ) {
        wp_nonce_field( 'pfb_save_difficulty', 'pfb_difficulty_nonce' );

        $values = get_post_meta( $post->ID, 'difficulty_level', true );
        $options = array(
            ''       => __( '- Select -', 'post-filter-block' ),
            'Easy'   => 'Easy',
            'Medium' => 'Medium',
            'Hard'   => 'Hard',
        );

        echo '<label for="pfb_difficulty_field" class="screen-reader-text">' . esc_html__( 'Difficulty', 'post-filter-block' ) . '</label>';
        echo '<select id="pfb_difficulty_field" name="pfb_difficulty_field" style="width:100%;">';
        foreach ( $options as $value => $label ) {
            printf(
                '<option value="%s"%s>%s</option>',
                esc_attr( $value ),
                selected( $values, $value, false ),
                esc_html( $label )
            );
        }
        echo '</select>';
    }

    public function save_difficulty_level_metabox( $post_id ) {
        if ( ! isset( $_POST['pfb_difficulty_nonce'] ) ) {
            return;
        }
        if ( ! wp_verify_nonce( $_POST['pfb_difficulty_nonce'], 'pfb_save_difficulty' ) ) {
            return;
        }
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }
        if ( isset( $_POST['post_type'] ) && 'event' == $_POST['post_type'] ) {
            if ( ! current_user_can( 'edit_post', $post_id ) ) {
                return;
            }
        } else {
            return;
        }
        if ( ! isset( $_POST['pfb_difficulty_level_field'] ) ) {
            return;
        }
        $difficulty_level = sanitize_text_field( $_POST['pfb_difficulty_level_field'] );
        update_post_meta( $post_id, '_pfb_difficulty_level', $difficulty_level );
    }
}