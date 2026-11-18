<?php
/** Read-only WP-CLI snapshot for before/after comparison; no secrets or writes. */
$ids = array(1956, 1154, 4726, 10, 24219);
$output = array('pages' => array(), 'menus' => array(), 'widgets' => array(), 'sidebar' => get_option('sidebars_widgets'));
foreach ($ids as $id) {
    $page = get_post($id);
    $output['pages'][$id] = array(
        'title' => $page->post_title, 'slug' => $page->post_name, 'parent' => $page->post_parent,
        'status' => $page->post_status, 'content_hash' => hash('sha256', $page->post_content), 'url' => get_permalink($id),
        'language' => apply_filters('wpml_element_language_code', null, array('element_id' => $id, 'element_type' => 'post_page')),
    );
}
foreach (array(83, 26, 107, 6, 92, 94, 95) as $id) {
    $output['menus'][$id] = array('term' => get_term($id, 'nav_menu'), 'items' => array_map(function ($item) {
        return array('id' => $item->ID, 'target' => $item->object_id, 'title' => $item->title, 'url' => $item->url, 'description' => $item->description);
    }, wp_get_nav_menu_items($id)));
}
$widgets = get_option('widget_nav_menu');
foreach (array(42, 17, 50, 33, 43, 44, 45) as $id) {
    $output['widgets'][$id] = $widgets[$id];
}
echo json_encode($output, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
