<?php
/** Standalone boundary tests: php tests/ppc/environment.php [ddev|local|staging|production] */
$mode = $argv[1] ?? 'production';
if (!in_array($mode, array('ddev','local','staging','production'), true)) exit(2);
if ($mode === 'ddev') define('IS_DDEV_PROJECT', true);
function wp_get_environment_type() { global $mode; return $mode === 'ddev' ? 'production' : $mode; }
function home_url() { global $mode; return $mode === 'ddev' ? 'https://cathedraldentalclinic.ddev.site' : 'https://clinic.example.org'; }
function wp_parse_url($url, $component) { return parse_url($url, $component); }
function add_action(...$args) {}
function add_shortcode(...$args) {}
function add_filter($name, $callback, ...$args) { $GLOBALS['callbacks'][$name] = $callback; }
function get_post_meta($id, ...$args) { return $id === 99 ? '1' : ''; }
require dirname(__DIR__, 2) . '/lib/ac-ppc.php';
$expected = in_array($mode, array('local','ddev'), true);
$marked = new class { function id() { return 99; } };
$ordinary = new class { function id() { return 1; } };
$submission = new class($marked) { function __construct(private $form) {} function get_contact_form() { return $this->form; } };
$props = array('additional_settings'=>'');
$checks = array(
    cdc_ppc_local() === $expected,
    $GLOBALS['callbacks']['wpcf7_skip_mail'](false, $marked) === $expected,
    $GLOBALS['callbacks']['wpcf7_skip_mail'](false, $ordinary) === false,
    $GLOBALS['callbacks']['wpcf7_skip_spam_check'](false, $submission) === $expected,
    str_contains(cdc_ppc_local_form_properties($props, $marked)['additional_settings'], 'do_not_store: true') === $expected,
    cdc_ppc_local_form_properties($props, $ordinary) === $props,
);
if (in_array(false, $checks, true)) { fwrite(STDERR, "$mode boundary failed\n"); exit(1); }
echo "$mode: environment, mail, spam and storage boundaries passed\n";
