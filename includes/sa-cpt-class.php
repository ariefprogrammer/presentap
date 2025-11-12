<?php

function sa_register_class_cpt() {
    $labels = array(
        'name'               => _x( 'Kelas', 'post type general name', 'student-attendance' ),
        'singular_name'      => _x( 'Kelas', 'post type singular name', 'student-attendance' ),
        'menu_name'          => _x( 'Presensi Siswa', 'admin menu', 'student-attendance' ),
        'name_admin_bar'     => _x( 'Kelas', 'add new on admin bar', 'student-attendance' ),
        'add_new'            => _x( 'Tambah Kelas Baru', 'class', 'student-attendance' ),
        'add_new_item'       => __( 'Tambah Kelas Baru', 'student-attendance' ),
        'new_item'           => __( 'Kelas Baru', 'student-attendance' ),
        'edit_item'          => __( 'Edit Kelas', 'student-attendance' ),
        'view_item'          => __( 'Lihat Kelas', 'student-attendance' ),
        'all_items'          => __( 'Kelas', 'student-attendance' ),
    );

    $args = array(
        'labels'             => $labels,
        'public'             => false, 
        'show_ui'            => true,  
        'show_in_menu'       => true,  
        'query_var'          => true,
        'rewrite'            => array( 'slug' => 'sa_class' ),
        'capability_type'    => 'post',
        'has_archive'        => false,
        'hierarchical'       => false,
        'menu_position'      => 20, 
        'supports'           => array( 'title' ), 
        'menu_icon'          => 'dashicons-admin-home', 
    );

    register_post_type( 'sa_class', $args );
}
add_action( 'init', 'sa_register_class_cpt' );


function sa_add_class_meta_box() {
    add_meta_box(
        'sa_class_number_meta_box',             
        'Detail Kelas',                          
        'sa_class_number_meta_box_callback',    
        'sa_class',                              
        'normal',                               
        'default'                                
    );
}
add_action( 'add_meta_boxes', 'sa_add_class_meta_box' );

function sa_class_number_meta_box_callback( $post ) {
    wp_nonce_field( 'sa_save_class_number', 'sa_class_number_nonce' );

    $class_number = get_post_meta( $post->ID, '_sa_class_number', true );
    ?>
    <p>
        <label for="sa_class_number">Kelas (Angka):</label>
        <input type="number" id="sa_class_number" name="sa_class_number" value="<?php echo esc_attr( $class_number ); ?>" size="25" />
        <p class="description">Masukkan angka untuk mengidentifikasi level kelas (misalnya: 10, 11, 12).</p>
    </p>
    <?php
}

function sa_save_class_number_meta( $post_id ) {
    if ( ! isset( $_POST['sa_class_number_nonce'] ) || ! wp_verify_nonce( $_POST['sa_class_number_nonce'], 'sa_save_class_number' ) ) {
        return;
    }

    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }

    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }

    $new_class_number = isset( $_POST['sa_class_number'] ) ? intval( $_POST['sa_class_number'] ) : '';

    if ( $new_class_number ) {
        update_post_meta( $post_id, '_sa_class_number', $new_class_number );
    } else {
        delete_post_meta( $post_id, '_sa_class_number' );
    }
}
add_action( 'save_post_sa_class', 'sa_save_class_number_meta' );

function sa_add_class_columns( $columns ) {
    $new_columns = array();
    $new_columns['cb'] = $columns['cb'];
    $new_columns['class_number'] = __( 'Kelas (Angka)', 'student-attendance' );
    $new_columns['title'] = __( 'Nama Kelas', 'student-attendance' ); 
    $new_columns['date'] = $columns['date'];

    return $new_columns;
}
add_filter( 'manage_sa_class_posts_columns', 'sa_add_class_columns' );

function sa_make_class_columns_sortable( $columns ) {
    $columns['class_number'] = 'class_number'; 
    return $columns;
}
add_filter( 'manage_edit-sa_class_sortable_columns', 'sa_make_class_columns_sortable' );

function sa_sort_class_by_number( $query ) {
    if ( ! is_admin() || ! $query->is_main_query() ) {
        return;
    }

    if ( $query->get( 'post_type' ) === 'sa_class' ) {
        $orderby = $query->get( 'orderby' );

        if ( 'class_number' === $orderby ) {
            $query->set( 'meta_key', '_sa_class_number' ); 
            $query->set( 'orderby', 'meta_value_num' ); 
            
            if ( ! $query->get( 'order' ) ) {
                $query->set( 'order', 'ASC' );
            }
        }
    }
}
add_action( 'pre_get_posts', 'sa_sort_class_by_number' );

function sa_class_custom_column( $column, $post_id ) {
    if ( $column == 'class_number' ) {
        $class_number = get_post_meta( $post_id, '_sa_class_number', true );
        echo $class_number ? esc_html( $class_number ) : '—';
    }
}
add_action( 'manage_sa_class_posts_custom_column', 'sa_class_custom_column', 10, 2 );
