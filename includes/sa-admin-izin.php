<?php

// ----------------------------------------------------
// Registrasi Submenu "Izin"
// ----------------------------------------------------
function sa_register_izin_menu() {
    add_submenu_page(
        'edit.php?post_type=sa_class',          // Slug Induk: Presensi Siswa
        'Pencatatan Izin Siswa',                // Page title
        'Izin',                                 // Menu title
        'edit_posts',                           // Capability: Admin/Editor bisa mengelola
        'sa-record-izin',                       // Menu slug
        'sa_record_izin_page_content'           // Callback function
    );
}
add_action( 'admin_menu', 'sa_register_izin_menu' );

// ----------------------------------------------------
// Konten Halaman Pencatatan Izin
// ----------------------------------------------------
function sa_record_izin_page_content() {

    echo '<div class="wrap">';
    echo '<h2></span> Pencatatan Izin / Sakit Siswa</h2>';

    echo '<div class="mt-3 bg-info-subtle p-3 rounded">';
    echo '<h4>Upgrade to Premium</h4>';
    echo '<p>';
    echo 'Enjoy premium features by purchasing the plugin at <a href="https://ariefprogrammer.com/" target="_blank" style="text-decoration: underline;"> ariefprogrammer.com</a>. <br> Manage student attendance more easily with premium features.';
    echo '</p>';
    echo '</div>';

    echo '</div>';

}


?>