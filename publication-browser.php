<?php
/*
Plugin Name: Publication Browser
Description: A custom plugin to browse publications by topic and year in a 3-column layout.
Version: 2.2
Author: Peter Tembo II
*/

defined('ABSPATH') || exit;

// Includes
require_once plugin_dir_path(__FILE__) . 'includes/register-post-types.php';
require_once plugin_dir_path(__FILE__) . 'includes/shortcode-render.php';

// Enqueue scripts and styles
add_action('wp_enqueue_scripts', function () {
    // Enqueue stylesheet
    wp_enqueue_style(
        'publication-browser-css',
        plugin_dir_url(__FILE__) . 'assets/style.css',
        [],
        '2.2'
    );

    // Enqueue JS
    wp_enqueue_script(
        'publication-browser-js',
        plugin_dir_url(__FILE__) . 'assets/script.js',
        ['jquery'],
        '2.2',
        true
    );

    // Inject wpApiSettings for script.js to use wpApiSettings.root
    wp_localize_script('publication-browser-js', 'wpApiSettings', [
        'root' => esc_url_raw(rest_url()),
    ]);
});

// Custom REST API Endpoint for filtered publications
add_action('rest_api_init', function () {
    register_rest_route('pub/v1', '/publications', [
        'methods'  => 'GET',
        'callback' => 'get_publications_filtered',
        'permission_callback' => '__return_true', // Public access
    ]);
});

function get_publications_filtered($request) {
    $topic = $request->get_param('topic');
    $year  = $request->get_param('year');

    $args = [
        'post_type'      => 'publication',
        'posts_per_page' => -1,
        'tax_query'      => [],
    ];

    if ($topic) {
        $args['tax_query'][] = [
            'taxonomy' => 'publication_topic',
            'field'    => 'slug',
            'terms'    => $topic,
        ];
    }

    if ($year) {
        $args['tax_query'][] = [
            'taxonomy' => 'publication_year',
            'field'    => 'slug',
            'terms'    => $year,
        ];
    }

    $query   = new WP_Query($args);
    $results = [];

    foreach ($query->posts as $post) {
        $external_link = get_post_meta($post->ID, '_external_link', true);
        $custom_author = get_post_meta($post->ID, '_custom_author', true);
        $year_terms    = wp_get_post_terms($post->ID, 'publication_year', ['fields' => 'names']);
        $results[] = [
            'title'  => get_the_title($post),
            'link'   => $external_link ?: get_permalink($post),
            'author' => $custom_author ?: get_the_author_meta('display_name', $post->post_author),
            'year'   => $year_terms[0] ?? '',
        ];
    }

    return rest_ensure_response($results);
}
?>
