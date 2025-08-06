<?php
/**
 * Plugin Name: Client Projects Plugin
 * Description: A custom plugin to manage client projects.
 * Version: 1.0
 * Author: MaryBlessing Umeh
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

function create_client_project_cpt() {
    $labels = array(
        'name'                  => _x('Client Projects', 'Post Type General Name', 'textdomain'),
        'singular_name'         => _x('Client Project', 'Post Type Singular Name', 'textdomain'),
        'menu_name'             => __('Client Projects', 'textdomain'),
        'name_admin_bar'        => __('Client Project', 'textdomain'),
        'archives'              => __('Client Project Archives', 'textdomain'),
        'attributes'            => __('Client Project Attributes', 'textdomain'),
        'parent_item_colon'     => __('Parent Project:', 'textdomain'),
        'all_items'             => __('All Projects', 'textdomain'),
        'add_new_item'          => __('Add New Project', 'textdomain'),
        'add_new'               => __('Add New', 'textdomain'),
        'new_item'              => __('New Project', 'textdomain'),
        'edit_item'             => __('Edit Project', 'textdomain'),
        'update_item'           => __('Update Project', 'textdomain'),
        'view_item'             => __('View Project', 'textdomain'),
        'view_items'            => __('View Projects', 'textdomain'),
        'search_items'          => __('Search Project', 'textdomain'),
        'not_found'             => __('Not found', 'textdomain'),
        'not_found_in_trash'    => __('Not found in Trash', 'textdomain'),
        'featured_image'        => __('Featured Image', 'textdomain'),
        'set_featured_image'    => __('Set featured image', 'textdomain'),
        'remove_featured_image' => __('Remove featured image', 'textdomain'),
        'use_featured_image'    => __('Use as featured image', 'textdomain'),
        'insert_into_item'      => __('Insert into project', 'textdomain'),
        'uploaded_to_this_item' => __('Uploaded to this project', 'textdomain'),
        'items_list'            => __('Projects list', 'textdomain'),
        'items_list_navigation' => __('Projects list navigation', 'textdomain'),
        'filter_items_list'     => __('Filter projects list', 'textdomain'),
    );
    $args = array(
        'label'                 => __('Client Project', 'textdomain'),
        'description'           => __('Post Type for Client Projects', 'textdomain'),
        'labels'                => $labels,
        'supports'              => array('title', 'editor', 'author', 'thumbnail', 'revisions'),
        'hierarchical'          => false,
        'public'                => true,
        'show_ui'               => true,
        'show_in_menu'          => true,
        'menu_position'         => 5,
        'menu_icon'             => 'dashicons-hammer',
        'show_in_admin_bar'     => true,
        'show_in_nav_menus'     => true,
        'can_export'            => true,
        'has_archive'           => true,
        'exclude_from_search'   => false,
        'publicly_queryable'    => true,
        'capability_type'       => 'post',
    );
    register_post_type('client_project', $args);
}
add_action('init', 'create_client_project_cpt');


/**
 * Add a meta box for Client Project details.
 */
function client_project_add_meta_box() {
    add_meta_box(
        'client_project_meta_box',
        __('Project Details', 'textdomain'),
        'client_project_meta_box_callback',
        'client_project',
        'normal',
        'high'
    );
}
add_action('add_meta_boxes', 'client_project_add_meta_box');

/**
 * Display the meta box fields.
 */
function client_project_meta_box_callback($post) {
    wp_nonce_field('client_project_save_meta_box_data', 'client_project_meta_box_nonce');

    $client_name = get_post_meta($post->ID, '_client_name', true);
    $status = get_post_meta($post->ID, '_status', true);
    $deadline = get_post_meta($post->ID, '_deadline', true);

    echo '<p>';
    echo '<label for="client_name">' . __('Client Name:', 'textdomain') . '</label>';
    echo '<input type="text" id="client_name" name="client_name" value="' . esc_attr($client_name) . '" style="width:100%;" />';
    echo '</p>';

    echo '<p>';
    echo '<label for="status">' . __('Status:', 'textdomain') . '</label>';
    echo '<select id="status" name="status" style="width:100%;">';
    echo '<option value="in-progress"' . selected($status, 'in-progress', false) . '>In Progress</option>';
    echo '<option value="completed"' . selected($status, 'completed', false) . '>Completed</option>';
    echo '<option value="pending"' . selected($status, 'pending', false) . '>Pending</option>';
    echo '</select>';
    echo '</p>';

    echo '<p>';
    echo '<label for="deadline">' . __('Deadline:', 'textdomain') . '</label>';
    echo '<input type="date" id="deadline" name="deadline" value="' . esc_attr($deadline) . '" style="width:100%;" />';
    echo '</p>';
}

/**
 * Save the meta box data.
 */
function client_project_save_meta_box_data($post_id) {
    if (!isset($_POST['client_project_meta_box_nonce']) || !wp_verify_nonce($_POST['client_project_meta_box_nonce'], 'client_project_save_meta_box_data')) {
        return;
    }

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    if (isset($_POST['client_name'])) {
        update_post_meta($post_id, '_client_name', sanitize_text_field($_POST['client_name']));
    }
    if (isset($_POST['status'])) {
        update_post_meta($post_id, '_status', sanitize_text_field($_POST['status']));
    }
    if (isset($_POST['deadline'])) {
        update_post_meta($post_id, '_deadline', sanitize_text_field($_POST['deadline']));
    }
}
add_action('save_post', 'client_project_save_meta_box_data');

function client_projects_shortcode() {
    $args = array(
        'post_type'      => 'client_project',
        'posts_per_page' => -1,
        'post_status'    => 'publish',
        'orderby'        => 'date',
        'order'          => 'DESC',
    );
    $query = new WP_Query($args);

    if (!$query->have_posts()) {
        return '<p>No projects found.</p>';
    }

    $output = '<div>';
    while ($query->have_posts()) {
        $query->the_post();
        $client_name = get_post_meta(get_the_ID(), '_client_name', true);
        $status = get_post_meta(get_the_ID(), '_status', true);
        $deadline = get_post_meta(get_the_ID(), '_deadline', true);

        $output .= '<div>';
        $output .= '<h3>' . get_the_title() . '</h3>';
        $output .= '<p><strong>Client Name:</strong> ' . esc_html($client_name) . '</p>';
        $output .= '<p><strong>Description:</strong> ' . get_the_content() . '</p>';
        $output .= '<p><strong>Status:</strong> ' . esc_html(ucwords(str_replace('-', ' ', $status))) . '</p>';
        $output .= '<p><strong>Deadline:</strong> ' . esc_html($deadline) . '</p>';
        $output .= '</div>';
    }
    $output .= '</div>';

    wp_reset_postdata();

    return $output;
}
add_shortcode('client_projects', 'client_projects_shortcode');