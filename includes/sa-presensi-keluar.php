<?php

function sa_handle_checkout_submission() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'tbl_presensi';
    
    if ( ! isset( $_POST['rfid_input'] ) || 
         ! isset( $_POST['sa_checkout_nonce'] ) || 
         ! wp_verify_nonce( $_POST['sa_checkout_nonce'], 'sa_checkout_nonce_action' ) ) {
        return false;
    }

    $rfid = sanitize_text_field( $_POST['rfid_input'] );
    $current_datetime = current_time( 'mysql' );
    $current_time = current_time( 'H:i:s' ); 
    $today_date = current_time( 'Y-m-d' );
    $current_day = strtolower( current_time( 'l' ) ); 

    $student_id = $wpdb->get_var( $wpdb->prepare(
        "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_sa_student_rfid' AND meta_value = %s LIMIT 1",
        $rfid
    ) );
    if ( ! $student_id ) {
        return '<span>❌ ERROR: Nomor RFID ' . esc_html( $rfid ) . ' tidak terdaftar!</span>';
    }

    $student_name = get_the_title( $student_id );
    $class_id = get_post_meta( $student_id, '_sa_student_class_id', true );

    $has_checked_in = $wpdb->get_var( $wpdb->prepare(
        "SELECT COUNT(*) FROM $table_name WHERE rfid = %s AND jenis = 'Masuk' AND DATE(date_time) = %s",
        $rfid,
        $today_date
    ) );
    if ( $has_checked_in == 0 ) {
        return '<span>❌ ERROR: Siswa <b>' . esc_html( $student_name ) . '</b> belum melakukan presensi masuk hari ini!</span>';
    }
    
    $has_checked_out = $wpdb->get_var( $wpdb->prepare(
        "SELECT COUNT(*) FROM $table_name WHERE rfid = %s AND jenis = 'Keluar' AND DATE(date_time) = %s",
        $rfid,
        $today_date
    ) );
    if ( $has_checked_out > 0 ) {
        return '<span style="color: black;">⚠️ PERINGATAN: Siswa <b>' . esc_html( $student_name ) . '</b> sudah melakukan presensi keluar hari ini.</span>';
    }

    $schedule_query = new WP_Query( array(
        'post_type'      => 'sa_schedule',
        'posts_per_page' => 1,
        'post_status'    => 'any',
        'meta_query'     => array(
            array( 'key' => '_sa_schedule_day', 'value' => $current_day, 'compare' => '=', ),
        ),
    ) );
    
    if ( ! $schedule_query->have_posts() ) {
        $status = 'Pulang'; 
        $time_out_schedule_raw = 'TIDAK DIATUR';
    } else {
        $schedule_data = $schedule_query->posts[0];
        $time_out_schedule_raw = get_post_meta( $schedule_data->ID, '_sa_schedule_time_out', true );
        $time_out_schedule = $time_out_schedule_raw . ':00';
    
        $status = ($current_time < $time_out_schedule) ? 'Bolos' : 'Pulang';
    }

    $insert_result = $wpdb->insert(
        $table_name,
        array(
            'date_time'  => $current_datetime,
            'rfid'       => $rfid,
            'id_kelas'   => $class_id,
            'jenis'      => 'Keluar', 
            'status'     => $status,
            'keterangan' => '',
        ),
        array( '%s', '%s', '%d', '%s', '%s', '%s' ) 
    );

    if ( $insert_result ) {
        $class_name = get_the_title( $class_id );
        return '<span style="color: green; font-weight: bold;">✅ SUKSES! </span><b>' . 
               esc_html( $student_name ) . '</b>' .
               ' Status: <span style="font-weight: bold;">' . esc_html( $status ) . '</span><br/>';
    } else {
        return '<span style="color: red;">❌ ERROR: Gagal mencatat presensi keluar ke database.</span>';
    }
}

function sa_checkout_form_shortcode() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return '<p style="color: red; font-weight: bold;">Anda tidak memiliki izin untuk mengakses area presensi.</p>';
        
    }
    $message = sa_handle_checkout_submission(); 

    ob_start(); 
    ?>
    <div class="container my-3">   
        <div class="card shadow">
            <div class="card-body">
                <form method="POST" action="">
                    <input type="hidden" name="sa_checkout_nonce" value="<?php echo wp_create_nonce('sa_checkout_nonce_action'); ?>" />
                    <input type="text" 
                           name="rfid_input" 
                           placeholder="Tap kartu anda!" 
                           required 
                           autofocus 
                           class="form-control form-control-lg text-center" />
                    <input type="submit" style="display: none;" /> 
                </form>
                <?php if ( $message ) : ?>
                    <div class="alert mt-3
                        <?php 
                            if (strpos($message, '✅') !== false) echo 'alert-success'; 
                            elseif (strpos($message, '⚠️') !== false) echo 'alert-warning'; 
                            else echo 'alert-danger'; 
                        ?>
                    " role="alert"><?php echo wp_kses_post( $message ); ?></div>
                <?php endif; ?>

                <?php    
                echo '<div class="container mt-4">';    
                    sa_render_daily_attendance_log('Keluar');
                echo '</div>';
                ?>
            </div>
        </div>   
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode( 'sa_checkout_form', 'sa_checkout_form_shortcode' );
