<?php
/*
Plugin Name: Clone and Sync CPT to Regular Post
Description: Automatically clone a specific CPT post to a regular post and keep them in sync with ACF data.
Version: 1.1
Author: Salman Memon (Sam)
*/

add_action('publish_open-ups', 'clone_cpt_to_post', 10, 2);

function clone_cpt_to_post($post_id, $post) {
    // Prevent infinite loop
    if (get_post_meta($post_id, '_cloned_to_post', true)) {
        return;
    }

    $original_post = get_post($post_id);

    // Create a new regular post
    $new_post = array(
        'post_title'    => $original_post->post_title,
        'post_content'  => $original_post->post_content,
        'post_excerpt'  => $original_post->post_excerpt,
        'post_status'   => 'publish',
        'post_type'     => 'post',
        'post_author'   => $original_post->post_author,
    );

    $new_post_id = wp_insert_post($new_post);

    // Clone featured image
    $thumbnail_id = get_post_thumbnail_id($post_id);
    if ($thumbnail_id) {
        set_post_thumbnail($new_post_id, $thumbnail_id);
    }

    // Assign "Open UP" category if exists
    $category = get_term_by('name', 'Open UP', 'category');
    if ($category) {
        wp_set_post_categories($new_post_id, [$category->term_id]);
    }

    // Clone ACF fields
    if (function_exists('get_field_objects')) {
        $fields = get_field_objects($post_id);
        if ($fields) {
            foreach ($fields as $field_key => $field) {
                update_field($field_key, $field['value'], $new_post_id);
            }
        }
    }

    // Save reference meta for bidirectional sync
    update_post_meta($post_id, '_cloned_to_post', $new_post_id);
    update_post_meta($new_post_id, '_cloned_from_openups', $post_id);
}

// Sync changes when Open-Ups CPT is updated
add_action('save_post_open-ups', 'sync_openups_to_post', 20, 2);

function sync_openups_to_post($post_id, $post) {
    static $already_syncing = false;
    if ($already_syncing) return;
    $already_syncing = true;

    $cloned_post_id = get_post_meta($post_id, '_cloned_to_post', true);
    if (!$cloned_post_id || get_post_type($cloned_post_id) !== 'post') return;

    // Update cloned post
    wp_update_post([
        'ID'           => $cloned_post_id,
        'post_title'   => $post->post_title,
        'post_content' => $post->post_content,
        'post_excerpt' => $post->post_excerpt,
    ]);

    // Thumbnail
    $thumbnail_id = get_post_thumbnail_id($post_id);
    set_post_thumbnail($cloned_post_id, $thumbnail_id);

    // ACF
    if (function_exists('get_field_objects')) {
        $fields = get_field_objects($post_id);
        if ($fields) {
            foreach ($fields as $field_key => $field) {
                update_field($field_key, $field['value'], $cloned_post_id);
            }
        }
    }

    $already_syncing = false;
}


// Sync changes when Regular post is updated
add_action('save_post_post', 'sync_post_to_openups', 20, 2);

function sync_post_to_openups($post_id, $post) {
    static $already_syncing = false;
    if ($already_syncing) return;
    $already_syncing = true;

    $original_post_id = get_post_meta($post_id, '_cloned_from_openups', true);
    if (!$original_post_id || get_post_type($original_post_id) !== 'open-ups') return;

    // Update original CPT
    wp_update_post([
        'ID'           => $original_post_id,
        'post_title'   => $post->post_title,
        'post_content' => $post->post_content,
        'post_excerpt' => $post->post_excerpt,
    ]);

    // Thumbnail
    $thumbnail_id = get_post_thumbnail_id($post_id);
    set_post_thumbnail($original_post_id, $thumbnail_id);

    // ACF
    if (function_exists('get_field_objects')) {
        $fields = get_field_objects($post_id);
        if ($fields) {
            foreach ($fields as $field_key => $field) {
                update_field($field_key, $field['value'], $original_post_id);
            }
        }
    }

    $already_syncing = false;
}

