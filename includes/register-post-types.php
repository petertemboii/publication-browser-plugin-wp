<?php
add_action('init', function () {
    register_post_type('publication', [
        'label' => 'Publications',
        'public' => true,
        'has_archive' => true,
        'supports' => ['title', 'editor', 'author'],
        'rewrite' => ['slug' => 'publications'],
        'show_in_rest' => true,
    ]);

    register_taxonomy('publication_topic', 'publication', [
        'label' => 'Topics',
        'hierarchical' => true,
        'show_in_rest' => true,
    ]);

    register_taxonomy('publication_year', 'publication', [
        'label' => 'Publication Year',
        'hierarchical' => false,
        'show_in_rest' => true,
    ]);
});

// Add custom meta boxes for external link and author name(s)
add_action('add_meta_boxes', function () {
    add_meta_box('external_link_meta', 'External Link', function ($post) {
        $value = get_post_meta($post->ID, '_external_link', true);
        echo '<input type="text" style="width:100%" name="external_link" value="' . esc_attr($value) . '" placeholder="https://example.com/your-publication.pdf" />';
    }, 'publication', 'normal', 'default');

    add_meta_box('custom_author_meta', 'Author Name(s)', function ($post) {
        $value = get_post_meta($post->ID, '_custom_author', true);
        echo '<input type="text" style="width:100%" name="custom_author" value="' . esc_attr($value) . '" placeholder="e.g. Dr. Jane Banda, Prof. Mwansa Zulu" />';
    }, 'publication', 'normal', 'default');
});

// Save custom fields
add_action('save_post', function ($post_id) {
    if (array_key_exists('external_link', $_POST)) {
        update_post_meta($post_id, '_external_link', sanitize_text_field($_POST['external_link']));
    }

    if (array_key_exists('custom_author', $_POST)) {
        update_post_meta($post_id, '_custom_author', sanitize_text_field($_POST['custom_author']));
    }
});

// Show custom author in admin list column
add_filter('manage_publication_posts_columns', function ($columns) {
    $columns['author'] = 'Author Name(s)';
    return $columns;
});

add_action('manage_publication_posts_custom_column', function ($column, $post_id) {
    if ($column === 'author') {
        $customAuthor = get_post_meta($post_id, '_custom_author', true);
        echo esc_html($customAuthor ?: '—');
    }
}, 10, 2);
?>
