<?php
function sa_register_student_cpt() {
    $labels = array(
        'name'               => _x( 'Siswa', 'post type general name', 'student-attendance' ),
        'singular_name'      => _x( 'Siswa', 'post type singular name', 'student-attendance' ),
        'menu_name'          => _x( 'Siswa', 'admin menu', 'student-attendance' ),
        'add_new'            => _x( 'Tambah Siswa Baru', 'student', 'student-attendance' ),
        'add_new_item'       => __( 'Tambah Siswa Baru', 'student-attendance' ),
        'all_items'          => __( 'Siswa', 'student-attendance' ),
    );

    $args = array(
        'labels'             => $labels,
        'public'             => false,
        'show_ui'            => true,
        'show_in_menu'       => 'edit.php?post_type=sa_class', 
        'query_var'          => true,
        'rewrite'            => array( 'slug' => 'sa_student' ),
        'capability_type'    => 'post',
        'has_archive'        => false,
        'hierarchical'       => false,
        'supports'           => array( 'title' ), 
        'menu_icon'          => 'dashicons-groups',
    );

    register_post_type( 'sa_student', $args );
}
add_action( 'init', 'sa_register_student_cpt' );

function sa_add_student_meta_box() {
    add_meta_box(
        'sa_student_details_meta_box',              
        'Detail Siswa',                             
        'sa_student_details_meta_box_callback',     
        'sa_student',                               
        'normal',
        'default'
    );
}
add_action( 'add_meta_boxes', 'sa_add_student_meta_box' );

function sa_add_student_columns( $columns ) {
    $new_columns = array();
    $new_columns['cb'] = $columns['cb']; 

    $new_columns['title'] = __( 'Nama', 'student-attendance' ); 

    $new_columns['sa_class'] = __( 'Kelas', 'student-attendance' );
    $new_columns['sa_wali'] = __( 'Wali', 'student-attendance' );
    $new_columns['sa_telegram'] = __( 'Telegram', 'student-attendance' );
    
    $new_columns['date'] = $columns['date'];

    return $new_columns;
}
add_filter( 'manage_sa_student_posts_columns', 'sa_add_student_columns' );


function sa_student_custom_column( $column, $post_id ) {
    switch ( $column ) {
        case 'sa_class':
            $class_id = get_post_meta( $post_id, '_sa_student_class_id', true );
            
            if ( $class_id ) {
                $class_post = get_post( $class_id );
                
                if ( $class_post ) {
                    echo esc_html( $class_post->post_title );
                } else {
                    echo 'Kelas tidak ditemukan';
                }
            } else {
                echo '—';
            }
            break;

        case 'sa_wali':
            $wali = get_post_meta( $post_id, '_sa_student_wali', true );
            echo $wali ? esc_html( $wali ) : '—';
            break;

        case 'sa_telegram':
            $telegram = get_post_meta( $post_id, '_sa_student_telegram', true );
            echo $telegram ? esc_html( $telegram ) : '—';
            break;
    }
}
add_action( 'manage_sa_student_posts_custom_column', 'sa_student_custom_column', 10, 2 );


function sa_student_details_meta_box_callback( $post ) {
    wp_nonce_field( 'sa_save_student_details', 'sa_student_details_nonce' );

    $classes = get_posts( array(
        'post_type'      => 'sa_class',
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC',
    ) );

    $meta_fields = array(
        'nisn'      => get_post_meta( $post->ID, '_sa_student_nisn', true ),
        'rfid'      => get_post_meta( $post->ID, '_sa_student_rfid', true ),
        'class_id'  => get_post_meta( $post->ID, '_sa_student_class_id', true ),
        'wali'      => get_post_meta( $post->ID, '_sa_student_wali', true ),
        'telegram'  => get_post_meta( $post->ID, '_sa_student_telegram', true ),
    );
    ?>
    <table class="form-table">
        <tbody>
            <tr>
                <th><label for="sa_student_nisn">NISN</label></th>
                <td><input type="text" id="sa_student_nisn" name="sa_student_nisn" value="<?php echo esc_attr( $meta_fields['nisn'] ); ?>" class="regular-text" /></td>
            </tr>
            <tr>
                <th><label for="sa_student_rfid">RFID Tag/ID</label></th>
                <td><input type="text" id="sa_student_rfid" name="sa_student_rfid" value="<?php echo esc_attr( $meta_fields['rfid'] ); ?>" class="regular-text" /></td>
            </tr>
            <tr>
                <th><label for="sa_student_class_id">Kelas</label></th>
                <td>
                    <select id="sa_student_class_id" name="sa_student_class_id">
                        <option value="">Pilih Kelas</option>
                        <?php
                        if ( $classes ) {
                            foreach ( $classes as $class ) {
                                $selected = selected( $meta_fields['class_id'], $class->ID, false );
                                echo '<option value="' . esc_attr( $class->ID ) . '" ' . $selected . '>' . esc_html( $class->post_title ) . '</option>';
                            }
                        }
                        ?>
                    </select>
                </td>
            </tr>
            <tr>
                <th><label for="sa_student_wali">Nama Wali/Orang Tua</label></th>
                <td><input type="text" id="sa_student_wali" name="sa_student_wali" value="<?php echo esc_attr( $meta_fields['wali'] ); ?>" class="regular-text" /></td>
            </tr>
            <tr>
                <th><label for="sa_student_telegram">ID Telegram Wali</label></th>
                <td><input type="text" id="sa_student_telegram" name="sa_student_telegram" value="<?php echo esc_attr( $meta_fields['telegram'] ); ?>" class="regular-text" /><p class="description">Untuk notifikasi presensi otomatis.</p></td>
            </tr>
        </tbody>
    </table>
    <?php
}

function sa_save_student_details_meta( $post_id ) {
    if ( ! isset( $_POST['sa_student_details_nonce'] ) || ! wp_verify_nonce( $_POST['sa_student_details_nonce'], 'sa_save_student_details' ) ) {
        return;
    }
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }
    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }

    $fields_to_save = array(
        'sa_student_nisn'      => '_sa_student_nisn',
        'sa_student_rfid'      => '_sa_student_rfid',
        'sa_student_class_id'  => '_sa_student_class_id', 
        'sa_student_wali'      => '_sa_student_wali',
        'sa_student_telegram'  => '_sa_student_telegram',
    );

    foreach ( $fields_to_save as $post_key => $meta_key ) {
        if ( isset( $_POST[$post_key] ) ) {
            $value = sanitize_text_field( $_POST[$post_key] );
            update_post_meta( $post_id, $meta_key, $value );
        } else {
            delete_post_meta( $post_id, $meta_key );
        }
    }
}
add_action( 'save_post_sa_student', 'sa_save_student_details_meta' );
