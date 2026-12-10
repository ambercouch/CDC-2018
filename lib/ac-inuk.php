<?php

/**
 * ac inuk functions and definitions
 *
 * @package ac inuk
 */
require( get_template_directory() . '/lib/ac-settings.php' );
require( get_template_directory() . '/lib/extras/theme_setup.php' );
require( get_template_directory() . '/lib/extras/custom-background.php' );
require( get_template_directory() . '/lib/ac-widget-areas.php' );
require( get_template_directory() . '/lib/ac-enqueue.php' );
require( get_template_directory() . '/lib/ac-body-data.php' );
require( get_template_directory() . '/lib/ac-walker.php' );
require( get_template_directory() . '/lib/ac-custom-post-types.php' );
require( get_template_directory() . '/lib/ac-shortcode.php' );
require( get_template_directory() . '/lib/ac-acf.php' );
require( get_template_directory() . '/lib/ac-widget-logic-helpers.php' );
require( get_template_directory() . '/lib/ac-staff-member-clear-cache.php' );

/**
 * Implement the Custom Header feature
 */
//require( get_template_directory() . '/lib/extras/custom-header.php' );

require( get_template_directory() . '/lib/ac-service-navigation.php' );

require( get_template_directory() . '/lib/ac-ppc.php' );
