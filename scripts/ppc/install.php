<?php
/** Selective PPC bootstrap. Existing records are validated and preserved on reruns. */
if (!defined('WP_CLI') || !WP_CLI) exit;

/** No local IDs: resolve source mail routing by an exact, unique destination form title. */
function cdc_ppc_install_campaign(array $options) {
    global $wpdb;
    $host = (string) wp_parse_url(home_url(), PHP_URL_HOST);
    if (empty($options['expected_host']) || $host !== $options['expected_host']) {
        throw new RuntimeException('Destination mismatch: set CDC_PPC_EXPECTED_HOST to the verified destination host.');
    }
    if (!class_exists('WPCF7_ContactForm') || !post_type_exists('cdc_ppc')) {
        throw new RuntimeException('The PPC theme feature and Contact Form 7 must be loaded.');
    }
    $slug = $options['slug'] ?? 'new-patients';
    $marker = $options['form_marker'] ?? '1';
    $content = file_get_contents(__DIR__ . '/new-patients.html');
    if (!$content) throw new RuntimeException('Campaign content file is missing or empty.');
    foreach (array('about-cathedral-dental-clinic-2/team-of-staff', 'about-cathedral-dental-clinic-2/information-policies', 'emergency-dentist-cardiff', 'payment-plan', 'testimonials', 'private-dentist-cardiff', 'cosmetic-dentistry-cardiff', 'orthodontics-cardiff', 'dental-implant-cardiff', 'private-dentist-cardiff/dental-hygiene-cardiff', 'prosthodontics') as $path) {
        $page = get_page_by_path($path);
        if (!$page || $page->post_status !== 'publish') throw new RuntimeException('Required published page not found: ' . $path);
    }
    foreach (array(ABSPATH . 'gallery/cathedral-dental-clinic/cathedral-dental-clinic_01.jpg', WP_CONTENT_DIR . '/uploads/2018/02/CDC-logo-alpha.png') as $asset) {
        if (!is_readable($asset)) throw new RuntimeException('Required existing clinic image is missing: ' . basename($asset));
    }
    // Include drafts/trash: never create around a hidden collision or overwrite it.
    $campaigns = $wpdb->get_col($wpdb->prepare("SELECT DISTINCT p.ID FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key='_cdc_ppc_campaign' WHERE p.post_type='cdc_ppc' AND (p.post_name=%s OR p.post_name=%s OR m.meta_value=%s)", $slug, $slug . '__trashed', $slug));
    if (count($campaigns) > 1) throw new RuntimeException('Multiple campaign slug matches; resolve manually.');
    $id = $campaigns ? (int) $campaigns[0] : 0;
    if ($id && (get_post_meta($id, '_cdc_ppc_campaign', true) !== $slug || get_post_status($id) !== 'publish' || get_post_field('post_name', $id) !== $slug)) {
        throw new RuntimeException('Existing campaign is unmarked or unpublished; nothing overwritten.');
    }
    // Also refuse an existing normal page or legacy landing page at the intended route.
    foreach (array('page', 'landing_page') as $type) {
        if (get_page_by_path('lp/' . $slug, OBJECT, $type)) throw new RuntimeException('An existing page occupies the intended route.');
    }
    $forms = $wpdb->get_col($wpdb->prepare("SELECT DISTINCT p.ID FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id=p.ID WHERE p.post_type='wpcf7_contact_form' AND m.meta_key='_cdc_ppc_form' AND m.meta_value=%s", $marker));
    if (count($forms) > 1) throw new RuntimeException('Multiple marked PPC forms; resolve manually.');
    $form_id = $forms ? (int) $forms[0] : 0;
    if ($form_id && get_post_status($form_id) !== 'publish') throw new RuntimeException('Marked PPC form is unpublished; resolve manually.');
    if ($id) {
        $linked = (int) get_post_meta($id, '_cdc_ppc_form_id', true);
        if (metadata_exists('post', $id, '_cdc_ppc_form_id') && $linked !== $form_id) throw new RuntimeException('Campaign form mapping conflicts; nothing overwritten.');
        $index = get_post_meta($id, '_yoast_wpseo_meta-robots-noindex', true);
        if (metadata_exists('post', $id, '_yoast_wpseo_meta-robots-noindex') && $index !== '1') throw new RuntimeException('Campaign noindex metadata conflicts; nothing overwritten.');
    }
    $form = $form_id ? WPCF7_ContactForm::get_instance($form_id) : null;
    if (!$form_id) {
        $title = $options['source_form_title'] ?? 'Landing page form';
        $sources = $wpdb->get_col($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE post_type='wpcf7_contact_form' AND post_status='publish' AND post_title=%s", $title));
        if (count($sources) !== 1) throw new RuntimeException('Expected one published source CF7 form with exact title: ' . $title);
        $source = WPCF7_ContactForm::get_instance((int) $sources[0]);
        $form = WPCF7_ContactForm::get_template(array('locale' => 'en_GB'));
        $form->set_title('PPC — New private patient enquiry');
        $props = $form->get_properties();
        $props['form'] = '<label for="ppc-name">Your name (required)[text* your-name id:ppc-name autocomplete:name maxlength:100]</label>
<label for="ppc-email">Email address (required)[email* your-email id:ppc-email autocomplete:email maxlength:150]</label>
<label for="ppc-tel">Telephone (required)[tel* your-tel id:ppc-tel autocomplete:tel minlength:7 maxlength:30]</label>
<p class="ppc-note">Please provide contact details only. Do not include medical or other sensitive information.</p>
[acceptance privacy]I have read the <a href="/about-cathedral-dental-clinic-2/information-policies/">information and privacy policies</a> and agree to be contacted about my private patient enquiry.[/acceptance]
[submit "Send my enquiry"]';
        $props['mail'] = $source->prop('mail');
        $props['mail']['active'] = true;
        $props['mail']['subject'] = 'New private patient enquiry — PPC';
        $props['mail']['body'] = "New private patient enquiry\nName: [your-name]\nEmail: [your-email]\nTelephone: [your-tel]\n\nSent from the dedicated new-patient landing page.";
        $props['mail']['additional_headers'] = 'Reply-To: [your-email]';
        $props['mail_2']['active'] = false;
        $props['additional_settings'] = 'flamingo_subject: "New private patient enquiry — PPC"';
        $props['messages']['mail_sent_ok'] = 'Thank you. Your enquiry has been received. Our team will contact you to discuss joining as a private patient. Your appointment is not booked until confirmed by the clinic.';
        $form->set_properties($props);
    }
    if (!$form) throw new RuntimeException('Marked PPC form could not be loaded.');
    // Validate a copy without local skip_mail masking mail configuration errors.
    remove_filter('wpcf7_contact_form_properties', 'cdc_ppc_local_form_properties', 10);
    try {
        $validation_form = clone $form;
        $validation_props = $validation_form->get_properties();
        $validation_props['additional_settings'] = preg_replace('/^(skip_mail|do_not_store):.*(?:\\r?\\n|$)/m', '', $validation_props['additional_settings']);
        $validation_form->set_properties($validation_props);
        $validator = new WPCF7_ConfigValidator($validation_form, cdc_ppc_local() ? array('exclude'=>array('email_not_in_site_domain')) : array());
        $validator->validate();
        if ($validator->collect_error_messages()) throw new RuntimeException('CF7 configuration validation failed in sections: ' . implode(', ', array_keys($validator->collect_error_messages())) . '; review privately before retrying.');
    } finally {
        add_filter('wpcf7_contact_form_properties', 'cdc_ppc_local_form_properties', 10, 2);
    }
    if (!empty($options['dry_run'])) return array('campaign_id'=>$id, 'form_id'=>$form_id, 'dry_run'=>true);
    if (!$form_id) {
        $form->save();
        $form_id = $form->id();
        if (!$form_id) throw new RuntimeException('Could not create PPC form.');
        add_post_meta($form_id, '_cdc_ppc_form', $marker, true);
    }
    if (!$id) {
        $id = wp_insert_post(array('post_type'=>'cdc_ppc', 'post_status'=>'publish', 'post_title'=>'Private Dentist in Cardiff', 'post_excerpt'=>'Private dental care in Pontcanna, Cardiff. Meet Cathedral Dental Clinic, explore your first visit and enquire about becoming a private patient.', 'post_name'=>$slug, 'post_content'=>$content, 'comment_status'=>'closed', 'ping_status'=>'closed'), true);
        if (is_wp_error($id)) throw new RuntimeException($id->get_error_message());
        add_post_meta($id, '_cdc_ppc_campaign', $slug, true);
    }
    // Missing bootstrap metadata only; reruns never replace existing content or mappings.
    if (!metadata_exists('post', $id, '_cdc_ppc_form_id')) add_post_meta($id, '_cdc_ppc_form_id', $form_id, true);
    if (!metadata_exists('post', $id, '_yoast_wpseo_meta-robots-noindex')) add_post_meta($id, '_yoast_wpseo_meta-robots-noindex', '1', true);
    flush_rewrite_rules(false);
    return array('campaign_id'=>(int)$id, 'form_id'=>(int)$form_id, 'url'=>get_permalink($id), 'dry_run'=>false);
}

if (!defined('CDC_PPC_INSTALL_LIBRARY_ONLY')) {
    try {
        $result = cdc_ppc_install_campaign(array(
            'expected_host' => getenv('CDC_PPC_EXPECTED_HOST'),
            'source_form_title' => getenv('CDC_PPC_SOURCE_FORM_TITLE') ?: 'Landing page form',
            'dry_run' => getenv('CDC_PPC_DRY_RUN') === '1',
        ));
        WP_CLI::success(wp_json_encode($result));
    } catch (Throwable $error) {
        WP_CLI::error($error->getMessage());
    }
}
