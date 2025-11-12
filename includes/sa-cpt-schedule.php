<?php
function sa_register_schedule_cpt() {
    $labels = array(
        'name'               => _x( 'Jadwal', 'post type general name', 'student-attendance' ),
        'singular_name'      => _x( 'Jadwal', 'post type singular name', 'student-attendance' ),
        'menu_name'          => _x( 'Jadwal', 'admin menu', 'student-attendance' ),
        'add_new'            => _x( 'Tambah Jadwal Baru', 'schedule', 'student-attendance' ),
        'add_new_item'       => __( 'Tambah Jadwal Baru', 'student-attendance' ),
        'all_items'          => __( 'Jadwal', 'student-attendance' ),
    );

    $args = array(
        'labels'             => $labels,
        'public'             => false,
        'show_ui'            => true,
        'show_in_menu'       => 'edit.php?post_type=sa_class', 
        'query_var'          => true,
        'rewrite'            => array( 'slug' => 'sa_schedule' ),
        'capability_type'    => 'post',
        'has_archive'        => false,
        'hierarchical'       => false,
        'supports'           => array( 'title' ), 
        'menu_icon'          => 'dashicons-calendar-alt', 
    );

    register_post_type( 'sa_schedule', $args );
}
add_action( 'init', 'sa_register_schedule_cpt' );

function sa_add_schedule_meta_box() {
    add_meta_box(
        'sa_schedule_details_meta_box',             
        'Detail Waktu Jadwal',                      
        'sa_schedule_details_meta_box_callback',    
        'sa_schedule',                              
        'normal',
        'default'
    );
}
add_action( 'add_meta_boxes', 'sa_add_schedule_meta_box' );

function sa_schedule_details_meta_box_callback( $post ) {
    wp_nonce_field( 'sa_save_schedule_details', 'sa_schedule_details_nonce' );

    $days = array(
        'monday'    => 'Senin',
        'tuesday'   => 'Selasa',
        'wednesday' => 'Rabu',
        'thursday'  => 'Kamis',
        'friday'    => 'Jumat',
        'saturday'  => 'Sabtu',
        'sunday'    => 'Minggu',
    );

    $meta_fields = array(
        'day'        => get_post_meta( $post->ID, '_sa_schedule_day', true ),
        'time_in'    => get_post_meta( $post->ID, '_sa_schedule_time_in', true ),
        'time_out'   => get_post_meta( $post->ID, '_sa_schedule_time_out', true ),
    );
    ?>
    <table class="form-table">
        <tbody>
            <tr>
                <th><label for="sa_schedule_day">Hari</label></th>
                <td>
                    <select id="sa_schedule_day" name="sa_schedule_day">
                        <option value="">Pilih Hari</option>
                        <?php
                        $days = array( 'monday' => 'Senin', 'tuesday' => 'Selasa', 'wednesday' => 'Rabu', 'thursday' => 'Kamis', 'friday' => 'Jumat', 'saturday' => 'Sabtu', 'sunday' => 'Minggu' );
                        foreach ( $days as $key => $label ) {
                            $selected = selected( $meta_fields['day'], $key, false );
                            echo '<option value="' . esc_attr( $key ) . '" ' . $selected . '>' . esc_html( $label ) . '</option>';
                        }
                        ?>
                    </select>
                </td>
            </tr>
            <tr>
                <th><label for="sa_schedule_time_in">Presensi Masuk</label></th>
                <td>
                    <input type="time" id="sa_schedule_time_in" name="sa_schedule_time_in" 
                           value="<?php echo esc_attr( $meta_fields['time_in'] ); ?>" 
                           class="regular-text" required />
                    <p class="description">Gunakan pemilih waktu. Data akan disimpan dalam format HH:MM.</p>
                </td>
            </tr>
            <tr>
                <th><label for="sa_schedule_time_out">Presensi Keluar</label></th>
                <td>
                    <input type="time" id="sa_schedule_time_out" name="sa_schedule_time_out" 
                           value="<?php echo esc_attr( $meta_fields['time_out'] ); ?>" 
                           class="regular-text" required />
                    <p class="description">Gunakan pemilih waktu. Data akan disimpan dalam format HH:MM.</p>
                </td>
            </tr>
        </tbody>
    </table>
    <?php
}

function sa_save_schedule_details_meta( $post_id ) {
    if ( ! isset( $_POST['sa_schedule_details_nonce'] ) || ! wp_verify_nonce( $_POST['sa_schedule_details_nonce'], 'sa_save_schedule_details' ) ) {
        return;
    }
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }
    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }

    $fields_to_save = array(
        'sa_schedule_day'     => '_sa_schedule_day',
        'sa_schedule_time_in' => '_sa_schedule_time_in',
        'sa_schedule_time_out'=> '_sa_schedule_time_out',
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
add_action( 'save_post_sa_schedule', 'sa_save_schedule_details_meta' );

function sa_remove_schedule_add_new_submenu() {
    remove_submenu_page( 'edit.php?post_type=sa_class', 'post-new.php?post_type=sa_schedule' );
}
add_action( 'admin_menu', 'sa_remove_schedule_add_new_submenu' ); 

function sa_add_schedule_columns( $columns ) {
    $new_columns = array();
    $new_columns['cb'] = $columns['cb']; 

    $new_columns['title'] = __( 'Urutan', 'student-attendance' ); 
    
    $new_columns['sa_day'] = __( 'Hari', 'student-attendance' );
    $new_columns['sa_time_in'] = __( 'Masuk', 'student-attendance' );
    $new_columns['sa_time_out'] = __( 'Keluar', 'student-attendance' );
    
    $new_columns['date'] = $columns['date'];

    return $new_columns;
}
add_filter( 'manage_sa_schedule_posts_columns', 'sa_add_schedule_columns' );


function sa_schedule_custom_column( $column, $post_id ) {
    $day_labels = array(
        'monday' => 'Senin', 'tuesday' => 'Selasa', 'wednesday' => 'Rabu', 
        'thursday' => 'Kamis', 'friday' => 'Jumat', 'saturday' => 'Sabtu', 'sunday' => 'Minggu',
    );
    
    switch ( $column ) {
        case 'sa_day':
            $day_key = get_post_meta( $post_id, '_sa_schedule_day', true );
            
            if ( $day_key && isset( $day_labels[$day_key] ) ) {
                echo esc_html( $day_labels[$day_key] );
            } else {
                echo '—';
            }
            break;

        case 'sa_time_in':
            $time_in = get_post_meta( $post_id, '_sa_schedule_time_in', true );
            echo $time_in ? esc_html( $time_in ) : '—';
            break;

        case 'sa_time_out':
            $time_out = get_post_meta( $post_id, '_sa_schedule_time_out', true );
            echo $time_out ? esc_html( $time_out ) : '—';
            break;
    }
}
add_action( 'manage_sa_schedule_posts_custom_column', 'sa_schedule_custom_column', 10, 2 );


function sa_sort_schedule_by_numeric_title( $query ) {
    if ( ! is_admin() ) {
        return;
    }

    if ( $query->get( 'post_type' ) === 'sa_schedule' && $query->is_main_query() ) {
        
        $query->set( 'orderby', 'title' ); 
        
        $query->set( 'order', 'ASC' ); 
        $query->set( 'meta_key', '' ); 
        $query->set( 'orderby', 'title' );
        $query->set( 'meta_query', array() );
    }
}
add_action( 'pre_get_posts', 'sa_sort_schedule_by_numeric_title' );