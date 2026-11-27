<?php

/**
 * Register widgetized area and update sidebar with default widgets
 */
function ac_inuk_widgets_init() {
  register_sidebar(array(
      'name' => __('Primary Sidebar', 'ac_inuk'),
      'id' => 'primary-aside',
      'before_widget' => '<aside id="%1$s" class="widget-area__widget %2$s"><div class="widget" >',
      'after_widget' => '</div></aside>',
      'before_title' => '<header class="widget__header" ><h3 class="title--widget">',
      'after_title' => '</h3></header>',
  ));
  register_sidebar(array(
      'name' => __('Below Content Sidebar', 'ac_inuk'),
      'id' => 'below-content-aside',
      'before_widget' => '<aside id="%1$s" class="widget-area__widget %2$s"><div class="widget" >',
      'after_widget' => '</div></aside>',
      'before_title' => '<header class="widget__header" ><h3 class="title--widget">',
      'after_title' => '</h3></header>',
  ));
  register_sidebar(array(
      'name' => __('Footer Sidebar', 'ac_inuk'),
      'id' => 'footer-aside',
      'before_widget' => '<aside id="%1$s" class="widget-area__widget %2$s"><div class="widget" >',
      'after_widget' => '</div></aside>',
      'before_title' => '<header class="widget__header" ><h3 class="title--widget">',
      'after_title' => '</h3></header>',
  ));
  register_sidebar(array(
      'name' => __('After Content Sidebar', 'ac_inuk'),
      'id' => 'after-content-aside',
      'before_widget' => '<aside id="%1$s" class="widget-area__widget %2$s"><div class="widget" >',
      'after_widget' => '</div></aside>',
      'before_title' => '<header class="widget__header" ><h3 class="title--widget">',
      'after_title' => '</h3></header>',
  ));
  register_sidebar(array(
      'name' => __('Banner Sidebar', 'ac_inuk'),
      'id' => 'banner-aside',
      'before_widget' => '<aside id="%1$s" class="widget-area__widget %2$s"><div class="widget" >',
      'after_widget' => '</div></aside>',
      'before_title' => '<header class="widget__header" ><h3 class="title--widget">',
      'after_title' => '</h3></header>',
  ));
}

add_action('widgets_init', 'ac_inuk_widgets_init');





/** Initial mobile controls for ordinary primary-sidebar navigation only. */
add_filter('dynamic_sidebar_params', function ($params) {
    $args = $params[0];
    if ($args['id'] !== 'primary-aside' || strpos($args['widget_id'], 'nav_menu-') !== 0
        || strpos($args['before_widget'], 'data-cdc-context-group') !== false
        || !preg_match('/\bmenu--responsive\b/', $args['before_widget'])) {
        return $params;
    }
    $settings = get_option('widget_nav_menu', array());
    $number = substr($args['widget_id'], strlen('nav_menu-'));
    $instance = isset($settings[$number]) ? $settings[$number] : array();
    $menu = !empty($instance['nav_menu']) ? wp_get_nav_menu_object($instance['nav_menu']) : false;
    $title = apply_filters('widget_title', isset($instance['title']) ? $instance['title'] : '', $instance, 'nav_menu');
    if (!$menu || is_wp_error($menu) || !wp_get_nav_menu_items($menu->term_id) || !trim(wp_strip_all_tags($title))) {
        return $params;
    }
    $id = 'cdc-page-menu-' . sanitize_html_class($args['widget_id']);
    $params[0]['cdc_page_menu_id'] = $id;
    $params[0]['after_title'] = '</h3><button type="button" class="menu__toggle--page" data-cdc-page-menu aria-controls="'
        . esc_attr($id) . '" aria-expanded="false">' . esc_html(wp_strip_all_tags($title) . ' Menu') . '</button></header>';
    return $params;
}, 110);

add_filter('widget_nav_menu_args', function ($nav_args, $menu, $args) {
    if (!empty($args['cdc_page_menu_id'])) {
        $nav_args['menu_id'] = $args['cdc_page_menu_id'];
    }
    return $nav_args;
}, 20, 3);
