<?php

function sa_register_import_menu() {
    add_submenu_page(
        'edit.php?post_type=sa_class',          
        'Import Data Siswa',                    
        'Import Siswa',                         
        'manage_options',                       
        'sa-student-import',                    
        'sa_student_import_page_content'        
    );
}
add_action( 'admin_menu', 'sa_register_import_menu' );

function sa_student_import_page_content() {
    echo '<div class="wrap"><h2>Import Data Siswa</h2>';

    echo '<div class="mt-3 bg-info-subtle p-3 rounded">';
    echo '<h4>Upgrade to Premium</h4>';
    echo '<p>';
    echo 'Enjoy premium features by purchasing the plugin at <a href="https://ariefprogrammer.com/" target="_blank" style="text-decoration: underline;"> ariefprogrammer.com</a>. <br> Manage student attendance more easily with premium features.';
    echo '</p>';
    echo '</div>';

    echo '</div>';
}