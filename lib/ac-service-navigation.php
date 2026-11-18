<?php
/**
 * Cache-invariant service navigation. Query strings are read only in the browser.
 * Resolve English pages/menus by path/slug; never change page parents or Widget Logic.
 */
function cdc_service_navigation_routes() {
    static $routes;
    if (isset($routes)) {
        return $routes;
    }
    $routes = array();
    $language = apply_filters('wpml_current_language', null);
    if (($language && $language !== 'en') || (!$language && strpos(get_bloginfo('language'), 'en') !== 0)) {
        return $routes;
    }
    $definitions = array(
        'dental-implant-cardiff/implant-denture' => array(
            'contexts' => array('prosthodontics' => 'prosthodontics', 'implants' => 'default'),
            'menus' => array('prosthodontics' => 'prosthodontics', 'dental-implant' => 'default', 'oral-surgery' => 'default'),
            'links' => array('prosthodontics' => 'prosthodontics', 'dental-implant' => 'implants'),
        ),
        'private-dentist-cardiff/tmj-syndrome' => array(
            'contexts' => array('facial-aesthetics' => 'facial-aesthetics', 'general-dentistry' => 'default'),
            'menus' => array('general-dentistry' => 'default', 'botox-medical-cosmetic' => 'facial-aesthetics', 'dermal-filler' => 'facial-aesthetics', 'facial-rejuvenation' => 'facial-aesthetics'),
            'links' => array('general-dentistry' => 'general-dentistry', 'botox-medical-cosmetic' => 'facial-aesthetics'),
        ),
    );
    $sidebars = get_option('sidebars_widgets', array());
    $instances = get_option('widget_nav_menu', array());
    foreach ($definitions as $path => $definition) {
        $page = get_page_by_path($path);
        if (!$page || $page->post_status !== 'publish' || get_page_uri($page) !== $path) {
            continue;
        }
        $page_language = apply_filters('wpml_element_language_code', null, array('element_id' => $page->ID, 'element_type' => 'post_page'));
        if ($page_language && $page_language !== 'en') {
            continue;
        }
        $widgets = array();
        $menu_links = array();
        foreach ($definition['menus'] as $slug => $group) {
            $menu = get_term_by('slug', $slug, 'nav_menu');
            if (!$menu) {
                continue;
            }
            foreach (isset($sidebars['primary-aside']) ? $sidebars['primary-aside'] : array() as $widget_id) {
                if (!preg_match('/^nav_menu-(\d+)$/', $widget_id, $match)) {
                    continue;
                }
                $instance = isset($instances[$match[1]]) ? $instances[$match[1]] : array();
                if (isset($instance['nav_menu']) && (int) $instance['nav_menu'] === (int) $menu->term_id
                    && (!isset($instance['wpml_language']) || in_array($instance['wpml_language'], array('all', 'en', ''), true))) {
                    $widgets[$widget_id] = $group;
                    break;
                }
            }
            if (isset($definition['links'][$slug])) {
                $menu_links[$menu->term_id] = $definition['links'][$slug];
            }
        }
        // Missing/reconfigured widgets fail closed to the site's existing navigation.
        if (count($widgets) !== count($definition['menus'])) {
            continue;
        }
        $routes[$page->ID] = array(
            'url' => get_permalink($page),
            'contexts' => $definition['contexts'],
            'widgets' => $widgets,
            'links' => $menu_links,
        );
    }
    return $routes;
}

function cdc_current_service_navigation() {
    if (!is_page() || is_admin() || is_preview()) {
        return null;
    }
    $routes = cdc_service_navigation_routes();
    $id = get_queried_object_id();
    return isset($routes[$id]) ? $routes[$id] : null;
}

// Runs after the theme walker has applied Description fragments. Only these four
// menu/target pairs get context; reconstruct from the clean permalink, then #main.
add_filter('nav_menu_link_attributes', function ($attributes, $item, $args) {
    if (is_admin() || $item->object !== 'page' || $item->type !== 'post_type') {
        return $attributes;
    }
    $routes = cdc_service_navigation_routes();
    $target = (int) $item->object_id;
    $menu = wp_get_nav_menu_object($args->menu);
    if ($menu && isset($routes[$target]['links'][$menu->term_id])) {
        $attributes['href'] = add_query_arg('service_context', $routes[$target]['links'][$menu->term_id], $routes[$target]['url']) . '#main';
    }
    return $attributes;
}, 30, 3);

// Restore only the eligible real widgets after Widget Logic has filtered them.
// Their original order, instances, classes, titles and menu markup are retained.
add_filter('sidebars_widgets', function ($sidebars) {
    $route = cdc_current_service_navigation();
    if (!$route || !isset($sidebars['primary-aside'])) {
        return $sidebars;
    }
    $original = get_option('sidebars_widgets', array());
    $visible = $sidebars['primary-aside'];
    $sidebars['primary-aside'] = array_values(array_filter($original['primary-aside'], function ($id) use ($route, $visible) {
        return isset($route['widgets'][$id]) || in_array($id, $visible, true);
    }));
    return $sidebars;
}, 100);

add_filter('dynamic_sidebar_params', function ($params) {
    $route = cdc_current_service_navigation();
    $id = $params[0]['widget_id'];
    if ($route && $params[0]['id'] === 'primary-aside' && isset($route['widgets'][$id])) {
        $params[0]['before_widget'] = preg_replace('/<aside\b/', '<aside data-cdc-context-group="' . esc_attr($route['widgets'][$id]) . '"', $params[0]['before_widget'], 1);
    }
    return $params;
}, 100);

add_action('wp_enqueue_scripts', function () {
    $route = cdc_current_service_navigation();
    if (!$route) {
        return;
    }
    $root = get_template_directory();
    $uri = get_template_directory_uri();
    wp_enqueue_style('cdc-service-navigation', $uri . '/assets/css/service-context.css', array('cdc_styles'), filemtime($root . '/assets/css/service-context.css'));
    // Blocking head script selects the group before any sidebar markup is parsed.
    wp_enqueue_script('cdc-service-navigation', $uri . '/dist/js/service-context.js', array(), filemtime($root . '/dist/js/service-context.js'), false);
    wp_add_inline_script('cdc-service-navigation', 'window.cdcServiceNavigation=' . wp_json_encode(array(
        'path' => wp_parse_url($route['url'], PHP_URL_PATH),
        'contexts' => $route['contexts'],
    )) . ';', 'before');
}, 20);
