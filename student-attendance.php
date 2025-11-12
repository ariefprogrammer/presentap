<?php
/**
 * Plugin Name: PresenTap
 * Description: A plugin that manages student attendance using RFID cards. It makes tracking and managing attendance records easier, faster, and more accurate. You can install it on your school’s website without affecting the main site’s functionality.
 * Version: 1.0.0
 * Author: Arief Programmer
 * Text Domain: https://ariefprogrammer.com/
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'SA_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

function sa_load_plugin_files() {
    require_once( SA_PLUGIN_DIR . 'includes/sa-cpt-class.php' );
    require_once( SA_PLUGIN_DIR . 'includes/sa-cpt-student.php' );
    require_once( SA_PLUGIN_DIR . 'includes/sa-admin-import-siswa.php' );
    require_once( SA_PLUGIN_DIR . 'includes/sa-cpt-schedule.php' );
    require_once( SA_PLUGIN_DIR . 'includes/sa-admin-hooks.php' );
    require_once( SA_PLUGIN_DIR . 'includes/sa-admin-izin.php' );
    
    // Presensi
    require_once( SA_PLUGIN_DIR . 'includes/sa-presensi-masuk.php' );
    require_once( SA_PLUGIN_DIR . 'includes/sa-presensi-keluar.php' );

    // Laporan
    require_once( SA_PLUGIN_DIR . 'includes/sa-admin-report.php' );
}
add_action( 'plugins_loaded', 'sa_load_plugin_files' );

function sa_install_db() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'tbl_presensi';
    $charset_collate = $wpdb->get_charset_collate();

    require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );

    $sql = "CREATE TABLE $table_name (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        date_time datetime NOT NULL,
        rfid varchar(255) NOT NULL,
        id_kelas bigint(20) NOT NULL,
        jenis varchar(50) NOT NULL,
        status varchar(50) NOT NULL,
        keterangan text,
        PRIMARY KEY (id),
        KEY rfid (rfid),
        KEY id_kelas (id_kelas)
    ) $charset_collate;";

    dbDelta( $sql );
}
register_activation_hook( __FILE__, 'sa_install_db' );


function sa_enqueue_bootstrap_frontend() {
    wp_enqueue_style( 
        'sa-bootstrap-css', 
        'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css', 
        array(), 
        '5.3.3' 
    );
    
    wp_enqueue_script( 
        'sa-bootstrap-js', 
        'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js', 
        array('jquery'), 
        '5.3.3', 
        true // Muat di footer
    );
}

add_action( 'wp_enqueue_scripts', 'sa_enqueue_bootstrap_frontend' );

function sa_enqueue_admin_styles($hook) {    
    $pages_to_load = array(
        'sa-record-izin',     
        'sa-attendance-report',     
        'sa-student-import',     
    );

    $current_page_slug = isset($_GET['page']) ? sanitize_key($_GET['page']) : '';
    
    if ( in_array($current_page_slug, $pages_to_load) ) {
        wp_enqueue_style( 
            'sa-bootstrap-admin-css', 
            'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css', 
            array(), 
            '5.3.3' 
        );
        wp_enqueue_script( 
            'sa-bootstrap-admin-js', 
            'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js', 
            array('jquery'), 
            '5.3.3', 
            true
        );

        // select2
        wp_enqueue_style( 
            'select2', 
            'https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css', 
            array(), 
            '4.0.13' 
        );
        
        wp_enqueue_script( 
            'select2', 
            'https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js', 
            array('jquery'), 
            '4.0.13', 
            true // Muat di footer
        );

        $js_code = "
        jQuery(document).ready(function($) {
            // Inisialisasi Select2 pada elemen dengan ID #student_id
            $('#student_id').select2({
                placeholder: 'Ketik nama siswa untuk mencari...',
                allowClear: true 
            });
        });
        ";
        wp_add_inline_script('select2', $js_code, 'after');
    }
}
add_action( 'admin_enqueue_scripts', 'sa_enqueue_admin_styles' );