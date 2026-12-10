<?php /** Reusable shell: campaign copy lives in the PPC post editor. */ ?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo esc_html(get_the_title() . ' | Cathedral Dental Clinic'); ?></title>
<meta name="description" content="<?php echo esc_attr(get_post_field('post_excerpt', get_queried_object_id()) ?: 'Explore private dental care at Cathedral Dental Clinic in Cardiff. Contact our team to discuss your enquiry.'); ?>">
<?php if (!cdc_ppc_local()) : ?>
<!-- Existing CDC GTM container; conversions and consent remain managed there. -->
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','GTM-MXR6Q28');</script>
<?php endif; wp_head(); ?>
</head>
<body class="cdc-ppc">
<?php wp_body_open(); ?>
<a class="ppc-skip" href="#main">Skip to content</a>
<header class="ppc-header"><div class="ppc-wrap ppc-header-inner">
<a href="<?php echo esc_url(home_url('/')); ?>" aria-label="Cathedral Dental Clinic home"><img class="ppc-logo" src="<?php echo esc_url(content_url('/uploads/2018/02/CDC-logo-alpha.png')); ?>" alt="Cathedral Dental Clinic" width="250" height="93"></a>
<a class="ppc-phone" href="tel:02920382671"><small>Speak to our Cardiff team</small>029 2038 2671</a>
</div></header>
<main id="main" tabindex="-1"><?php while(have_posts()): the_post(); the_content(); endwhile; ?></main>
<footer class="ppc-footer"><div class="ppc-wrap"><p><strong>Cathedral Dental Clinic</strong> · 166 Cathedral Road, Pontcanna, Cardiff CF11 9JD</p>
<nav aria-label="Clinic information"><a href="<?php echo esc_url(home_url('/')); ?>">Main website</a><a href="<?php echo esc_url(home_url('/about-cathedral-dental-clinic-2/team-of-staff/')); ?>">Our team</a><a href="<?php echo esc_url(home_url('/about-cathedral-dental-clinic-2/information-policies/')); ?>">Information &amp; policies</a><a href="<?php echo esc_url(home_url('/emergency-dentist-cardiff/')); ?>">Contact details</a></nav>
<p><small>Cathedral Dental Clinic is a trading name of Odonto Limited, registered in England &amp; Wales, number 08368763.</small></p></div></footer>
<div class="ppc-mobile-actions" aria-label="Contact the clinic"><a href="tel:02920382671">Call the Clinic</a><a href="#enquire">Enquire Online</a></div>
<?php wp_footer(); ?>
</body></html>
