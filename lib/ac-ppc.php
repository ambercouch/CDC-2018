<?php
/** Isolated advertising destinations; existing landing_page campaigns are untouched. */
function cdc_ppc_local() {
    return (defined('IS_DDEV_PROJECT') && IS_DDEV_PROJECT) || wp_get_environment_type() === 'local' || str_ends_with((string) wp_parse_url(home_url(), PHP_URL_HOST), '.ddev.site');
}
add_action('init', function () {
    register_post_type('cdc_ppc', array(
        'label' => 'PPC landing pages', 'public' => false, 'publicly_queryable' => true,
        'show_ui' => true, 'show_in_nav_menus' => false, 'exclude_from_search' => true,
        'has_archive' => false, 'rewrite' => array('slug' => 'lp', 'with_front' => false),
        'supports' => array('title', 'editor', 'excerpt', 'thumbnail', 'revisions'),
    ));
});
add_filter('template_include', function ($template) {
    return is_singular('cdc_ppc') ? get_template_directory() . '/templates/ppc.php' : $template;
});
add_filter('wp_sitemaps_post_types', function ($types) { unset($types['cdc_ppc']); return $types; });
add_filter('wpseo_sitemap_exclude_post_type', function ($exclude, $type) { return $type === 'cdc_ppc' ? true : $exclude; }, 10, 2);
add_filter('wds_sitemap_ignored_cdc_ppc_ids', function ($ids) {
    return array_merge($ids, get_posts(array('post_type'=>'cdc_ppc', 'numberposts'=>-1, 'fields'=>'ids', 'suppress_filters'=>true)));
});
add_filter('wp_robots', function ($robots) {
    if (is_singular('cdc_ppc')) { unset($robots['index'], $robots['nofollow']); $robots['noindex'] = true; $robots['follow'] = true; }
    return $robots;
});
add_filter('wpseo_robots', function ($robots) { return is_singular('cdc_ppc') ? 'noindex, follow' : $robots; });
add_filter('wds_process_robots', function ($process) { return is_singular('cdc_ppc') ? false : $process; });
add_action('template_redirect', function () {
    if (!is_singular('cdc_ppc')) return;
    header('X-Robots-Tag: noindex, follow', true);
    if (cdc_ppc_local()) {
        // Browser-enforced local isolation includes injected plugins, GTM and pixels.
        header("Content-Security-Policy: default-src 'self' data:; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self' data:; connect-src 'self'; frame-src 'none'; form-action 'self'; base-uri 'self'");
        remove_action('wp_head', 'monsterinsights_tracking_script', 6);
        add_filter('wpmudev_dashboard_analytics_tracking', '__return_false');
        add_filter('smush_skip_image_from_cdn', '__return_true');
        add_filter('wp_smush_should_skip_lazy_load', '__return_true');
    }
});
add_action('wp_enqueue_scripts', function () {
    if (!is_singular('cdc_ppc')) return;
    // The acquisition page has no carousels, overlays or legacy theme interactions.
    foreach (array('ac_inuk', 'cdc_fonts', 'jquery', 'jquery-migrate') as $handle) wp_dequeue_script($handle);
    if (cdc_ppc_local()) {
        wp_dequeue_script('google-recaptcha');
        wp_dequeue_script('wpcf7-recaptcha');
    }
    wp_deregister_script('jquery');
    wp_register_script('jquery', includes_url('js/jquery/jquery.min.js'), array(), '3.7.1', true);
    wp_enqueue_script('jquery');
    wp_dequeue_style('cdc_styles');
    wp_enqueue_style('cdc-ppc', get_template_directory_uri().'/assets/css/ppc.css', array(), filemtime(get_template_directory().'/assets/css/ppc.css'));
}, 1000);
// No extra JS conversion bridge: retain CF7's native wpcf7mailsent and GTM click listeners.
// A dedicated, marked form allows safe REST tests too (REST has no singular query).
add_filter('wpcf7_skip_mail', function ($skip, $form) {
    return cdc_ppc_local() && get_post_meta($form->id(), '_cdc_ppc_form', true) ? true : $skip;
}, 10, 2);
function cdc_ppc_local_form_properties($properties, $form) {
    if (cdc_ppc_local() && get_post_meta($form->id(), '_cdc_ppc_form', true)) {
        $properties['additional_settings'] .= "\nskip_mail: on\ndo_not_store: true";
    }
    return $properties;
}
add_filter('wpcf7_contact_form_properties', 'cdc_ppc_local_form_properties', 10, 2);
// reCAPTCHA cannot run against local hosts; never bypass it on staging/production.
add_filter('wpcf7_skip_spam_check', function ($skip, $submission) {
    return cdc_ppc_local() && get_post_meta($submission->get_contact_form()->id(), '_cdc_ppc_form', true) ? true : $skip;
}, 10, 2);
add_shortcode('cdc_ppc_form', function () {
    $id = (int) get_post_meta(get_the_ID(), '_cdc_ppc_form_id', true);
    if (!$id || !class_exists('WPCF7_ContactForm')) return '<p>Please call the clinic on <a href="tel:02920382671">029 2038 2671</a>.</p>';
    return do_shortcode('[contact-form-7 id="'.$id.'"]');
});
