<?php

function sa_change_title_placeholder( $title ) {
    $screen = get_current_screen();

    if ( 'sa_class' === $screen->post_type ) {
        $title = 'Masukkan Nama Kelas (Contoh: IPA 1, RPL B)';
    }

    if ( 'sa_student' === $screen->post_type ) {
        $title = 'Masukkan Nama Lengkap Siswa';
    }
    
    if ( 'sa_schedule' === $screen->post_type ) {
        $title = 'Nomor urut jadwal (misal: 1, 2, 3...)';
    }

    return $title;
}
add_filter( 'enter_title_here', 'sa_change_title_placeholder' );

function sa_remove_add_new_submenus() {
    remove_submenu_page( 'edit.php?post_type=sa_class', 'post-new.php?post_type=sa_class' );
    remove_submenu_page( 'edit.php?post_type=sa_class', 'post-new.php?post_type=sa_student' );
}
add_action( 'admin_menu', 'sa_remove_add_new_submenus' );
