<?php

function sa_checkin_form_shortcode() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return '<p style="color: red; font-weight: bold;">Anda tidak memiliki izin untuk mengakses area presensi.</p>';
        
    }
    $message = sa_handle_checkin_submission(); 

    ob_start();
    ?>
    <div class="container my-3"> 
        <div class="card shadow">
            <div class="card-body">
                <form method="POST" action="">
                    <input type="hidden" name="sa_checkin_nonce" value="<?php echo wp_create_nonce('sa_checkin_nonce_action'); ?>" />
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
                    sa_render_daily_attendance_log();
                echo '</div>';
                ?>

            </div>
        </div>
        
    </div>
    <?php
    return ob_get_clean(); 
}
add_shortcode( 'sa_checkin_form', 'sa_checkin_form_shortcode' );


function sa_handle_checkin_submission() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'tbl_presensi';
    
    if ( ! isset( $_POST['rfid_input'] ) || 
         ! isset( $_POST['sa_checkin_nonce'] ) || 
         ! wp_verify_nonce( $_POST['sa_checkin_nonce'], 'sa_checkin_nonce_action' ) ) {
        return false;
    }

    $rfid = sanitize_text_field( $_POST['rfid_input'] );
    $current_datetime = current_time( 'mysql' ); 
    $current_time = current_time( 'H:i:s' ); 
    $current_day = strtolower( current_time( 'l' ) ); 
    $current_date = current_time( 'Y-m-d' );
    
    $student_query = new WP_Query( array(
        'post_type'      => 'sa_student',
        'posts_per_page' => 1,
        'meta_query'     => array(
            array(
                'key'     => '_sa_student_rfid',
                'value'   => $rfid,
                'compare' => '=',
            ),
        ),
        'fields'         => 'ids',
    ) );

    if ( ! $student_query->have_posts() ) {
        return '<span style="color: red;">❌ ERROR: Nomor RFID ' . esc_html( $rfid ) . ' tidak terdaftar!</span>';
    }

    $student_id = $student_query->posts[0];
    $student_name = get_the_title( $student_id );
    $class_id = get_post_meta( $student_id, '_sa_student_class_id', true );

    $already_checked_in = $wpdb->get_var( $wpdb->prepare(
        "SELECT COUNT(id) FROM wp_tbl_presensi 
         WHERE rfid = %s 
         AND jenis = 'Masuk' 
         AND DATE(date_time) = %s",
        $rfid,
        $current_date 
    ) );

    if ( $already_checked_in > 0 ) {
        return '<span>⚠️ PERINGATAN: Siswa <b>' . esc_html( $student_name ) . '</b> sudah melakukan presensi masuk hari ini.</span>';
    }

    $schedule_query = new WP_Query( array(
        'post_type'      => 'sa_schedule',
        'posts_per_page' => 1,
        'meta_query'     => array(
            array(
                'key'     => '_sa_schedule_day',
                'value'   => $current_day,
                'compare' => '=',
            ),
        ),
    ) );

    if ( ! $schedule_query->have_posts() ) {
        return '<span style="color: orange;">⚠️ PERINGATAN: Jadwal presensi hari ' . esc_html( $current_day ) . ' belum diatur!</span>';
    }

    $schedule_data = $schedule_query->posts[0];
    $time_in_schedule_raw = get_post_meta( $schedule_data->ID, '_sa_schedule_time_in', true );
    $time_in_schedule = $time_in_schedule_raw . ':00'; 

    $status = 'Hadir'; 
    
    if ( $current_time > $time_in_schedule ) {
        $status = 'Terlambat';
    }

    $insert_result = $wpdb->insert(
        $table_name,
        array(
            'date_time'  => $current_datetime,
            'rfid'       => $rfid,
            'id_kelas'   => $class_id,
            'jenis'      => 'Masuk',
            'status'     => $status,
            'keterangan' => '', 
        ),
        array( '%s', '%s', '%d', '%s', '%s', '%s' ) 
    );

    if ( $insert_result ) {
        $class_name = get_the_title( $class_id );
        return '<span>✅ SUKSES! </span><b>' . 
            esc_html( $student_name ) . 
            '</b>, Status: <span>' . esc_html( $status ) . '</span><br/>';
    } else {
        return '<span class="bg-danger">❌ ERROR: Gagal mencatat presensi ke database.</span>';
    }
}

function sa_render_daily_attendance_log($jenis = 'Masuk') {
    global $wpdb;
    $table_name = $wpdb->prefix . 'tbl_presensi';
    $current_datetime = current_time( 'mysql' );
    $today_date = current_time( 'Y-m-d' );
    
    $posts_per_page = 10;
    $current_page = isset($_GET['log_page']) ? max(1, absint($_GET['log_page'])) : 1;
    $offset = ($current_page - 1) * $posts_per_page;
    
    $base_url = remove_query_arg('log_page'); 
    
    $total_items = $wpdb->get_var( $wpdb->prepare(
        "SELECT COUNT(id) FROM $table_name WHERE DATE(date_time) = %s AND jenis = %s",
        $today_date,
        $jenis
    ) );
    $total_pages = ceil($total_items / $posts_per_page);

    $results = $wpdb->get_results( $wpdb->prepare(
        "SELECT * FROM $table_name 
         WHERE DATE(date_time) = %s AND jenis = %s
         ORDER BY date_time DESC 
         LIMIT %d OFFSET %d",
        $today_date,
        $jenis,
        $posts_per_page,
        $offset
    ), ARRAY_A );
    
    $title_jenis = $jenis == 'Masuk' ? 'Masuk' : 'Keluar';
    echo '<div class="sa-attendance-log-container">';
    if ($jenis == 'Izin'){
        echo '<h3>Riwayat '.$jenis.' Hari Ini (' . date_i18n( 'l, j F Y', strtotime($today_date) ) . ')</h3>';

    }else{
        echo '<h3>Presensi ' . esc_html($jenis) . ' Hari Ini (' . date_i18n( 'l, j F Y', strtotime($today_date) ) . ')</h3>';
    }

    if ( empty( $results ) && $current_page == 1 ) {
        echo '<div class="alert alert-info">Belum ada siswa yang melakukan presensi ' . esc_html($jenis) . ' hari ini.</div>';
        echo '</div>'; 
        return;
    }

    echo '<div class="table-responsive">';
    echo '<table class="table table-striped table-bordered align-middle">'; 
    echo '<thead class="table-dark"><tr>';
    echo '<th scope="col">Nama</th>';
    echo '<th scope="col">Kelas</th>';
    echo '<th scope="col">Status</th>';
    if($jenis == 'Izin'){
        echo '<th scope="col">Tanggal</th>';
        echo '<th scope="col">Keterangan</th>';
    }else{
        echo '<th scope="col">Waktu</th>';
    }
    echo '</tr></thead>';
    echo '<tbody>';

    foreach ( $results as $row ) {
        $student_id = $wpdb->get_var( $wpdb->prepare(
            "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_sa_student_rfid' AND meta_value = %s LIMIT 1",
            $row['rfid']
        ) );
        $student_name = $student_id ? get_the_title($student_id) : 'Siswa Tidak Ditemukan';

        $class_name = get_the_title($row['id_kelas']);

        $date_only = date_i18n( 'd-m-Y', strtotime($row['date_time']) );
        $time_only = date_i18n( 'H:i:s', strtotime($row['date_time']) );
        
        $status_color = match ($row['status']) {
            'Hadir' => 'badge bg-success',
            'Terlambat' => 'badge bg-warning text-dark',
            'Pulang' => 'badge bg-info text-dark',
            'Bolos' => 'badge bg-danger',
            default => 'badge bg-secondary',
        };

        echo '<tr>';
        echo '<td>' . esc_html($student_name) . '</td>';
        echo '<td>' . esc_html($class_name) . '</td>';
        echo '<td><span class="' . $status_color . '">' . esc_html($row['status']) . '</span></td>';
        if($jenis == 'Izin'){
            echo '<td>' . esc_html($date_only) . '</td>';
            echo '<td>' . esc_html($row['keterangan']) . '</td>';
        }else{
            echo '<td>' . esc_html($time_only) . '</td>';
        }
        echo '</tr>';
    }

    echo '</tbody>';
    echo '</table>';
    
    if ($total_items > 0) {
        echo '<p class="text-muted">Menampilkan ' . min($posts_per_page, $total_items - $offset) . ' dari ' . $total_items . ' total presensi.</p>';
    }

    echo '</div>'; 

    if ($total_pages > 1) {
        echo '<nav aria-label="Page navigation">';
        echo '<ul class="pagination justify-content-center">';

        // Previous
        $prev_page = $current_page - 1;
        $prev_class = $current_page == 1 ? 'disabled' : '';
        $prev_url = add_query_arg('log_page', $prev_page, $base_url);
        echo '<li class="page-item ' . $prev_class . '"><a class="page-link" href="' . esc_url($prev_url) . '">Previous</a></li>';

        $start_page = max(1, $current_page - 2);
        $end_page = min($total_pages, $current_page + 2);

        for ($i = $start_page; $i <= $end_page; $i++) {
            $active_class = $i == $current_page ? 'active' : '';
            $page_url = add_query_arg('log_page', $i, $base_url);
            echo '<li class="page-item ' . $active_class . '"><a class="page-link" href="' . esc_url($page_url) . '">' . $i . '</a></li>';
        }

        // Next
        $next_page = $current_page + 1;
        $next_class = $current_page == $total_pages ? 'disabled' : '';
        $next_url = add_query_arg('log_page', $next_page, $base_url);
        echo '<li class="page-item ' . $next_class . '"><a class="page-link" href="' . esc_url($next_url) . '">Next</a></li>';

        echo '</ul>';
        echo '</nav>';
    }

    echo '</div>';
}