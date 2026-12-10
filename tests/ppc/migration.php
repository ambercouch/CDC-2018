<?php
/** Integration checks; local DDEV only. All fixture writes are rolled back. */
if (!defined('WP_CLI') || !WP_CLI) exit;
if (!cdc_ppc_local()) WP_CLI::error('Migration tests are local-only.');
define('CDC_PPC_INSTALL_LIBRARY_ONLY', true);
require get_template_directory() . '/scripts/ppc/install.php';
global $wpdb;
function cdc_ppc_test_assert($ok, $message) { if (!$ok) throw new RuntimeException($message); }
$wpdb->query('START TRANSACTION');
try {
    $host = wp_parse_url(home_url(), PHP_URL_HOST);
    $token = 'ppc-test-' . wp_generate_password(10, false, false);
    $options = array('expected_host'=>$host, 'slug'=>strtolower($token), 'form_marker'=>$token);
    $before = (int)$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->posts}");
    $dry = cdc_ppc_install_campaign($options + array('dry_run'=>true));
    cdc_ppc_test_assert(!$dry['campaign_id'] && !$dry['form_id'], 'Dry-run unexpectedly found fixtures.');
    cdc_ppc_test_assert($before === (int)$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->posts}"), 'Dry-run wrote records.');
    $first = cdc_ppc_install_campaign($options);
    cdc_ppc_test_assert($first['form_id'] > 0 && $first['campaign_id'] > 0, 'Creation failed.');
    cdc_ppc_test_assert((int)get_post_meta($first['campaign_id'], '_cdc_ppc_form_id', true) === $first['form_id'], 'Mapping failed.');
    cdc_ppc_test_assert(get_post_meta($first['campaign_id'], '_yoast_wpseo_meta-robots-noindex', true) === '1', 'Noindex metadata missing.');
    $form = WPCF7_ContactForm::get_instance($first['form_id']);
    cdc_ppc_test_assert(apply_filters('wpcf7_skip_mail', false, $form), 'Local mail safeguard absent.');
    cdc_ppc_test_assert($form->is_true('do_not_store'), 'Local storage safeguard absent.');
    $persisted = get_post_meta($first['form_id'], '_additional_settings', true);
    cdc_ppc_test_assert(!str_contains($persisted, 'skip_mail') && !str_contains($persisted, 'do_not_store'), 'Local-only flags persisted.');
    wp_update_post(array('ID'=>$first['campaign_id'], 'post_content'=>'Reviewed destination copy must survive.'));
    $count = (int)$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->posts}");
    $second = cdc_ppc_install_campaign($options);
    cdc_ppc_test_assert($first === $second, 'Rerun changed IDs.');
    cdc_ppc_test_assert(get_post_field('post_content', $first['campaign_id']) === 'Reviewed destination copy must survive.', 'Rerun replaced content.');
    cdc_ppc_test_assert($count === (int)$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->posts}"), 'Rerun duplicated posts or revisions.');
    // Negative preflights must fail before any record is written.
    foreach (array(
        array_replace($options, array('expected_host'=>'wrong.invalid')),
        array_replace($options, array('slug'=>$options['slug'].'-missing', 'form_marker'=>$token.'-missing', 'source_form_title'=>'No such source form')),
    ) as $bad) {
        $failed = false;
        try { cdc_ppc_install_campaign($bad); } catch (RuntimeException $error) { $failed = true; }
        cdc_ppc_test_assert($failed, 'Invalid preflight passed.');
        cdc_ppc_test_assert($count === (int)$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->posts}"), 'Failed preflight wrote records.');
    }
    update_post_meta($first['campaign_id'], '_cdc_ppc_form_id', '999999999');
    $failed = false;
    try { cdc_ppc_install_campaign($options); } catch (RuntimeException $error) { $failed = true; }
    cdc_ppc_test_assert($failed, 'Conflicting mapping was overwritten.');
    WP_CLI::success('Creation with fresh IDs, dry-run, idempotence, preserved content, metadata, local safeguards and conflict checks passed. Fixture writes rolled back.');
} finally {
    $wpdb->query('ROLLBACK');
}
