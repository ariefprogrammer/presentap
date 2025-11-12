<?php

// ----------------------------------------------------
// Registrasi Submenu "Laporan"
// ----------------------------------------------------
function sa_register_report_menu() {
    add_submenu_page(
        'edit.php?post_type=sa_class',          // Parent slug (Presensi Siswa)
        'Laporan Presensi',                     // Page title
        'Laporan',                              // Menu title
        'edit_posts',                           // Capability
        'sa-attendance-report',                 // Menu slug
        'sa_attendance_report_page_content'     // Callback function
    );
}
add_action( 'admin_menu', 'sa_register_report_menu' );

// ----------------------------------------------------
// Konten Halaman Laporan Presensi
// ----------------------------------------------------
function sa_attendance_report_page_content() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'tbl_presensi';

    // Ambil data filter yang dikirimkan
    $start_date = isset($_GET['start_date']) ? sanitize_text_field($_GET['start_date']) : '';
    $end_date = isset($_GET['end_date']) ? sanitize_text_field($_GET['end_date']) : '';
    
    $kelas_id = isset($_GET['kelas_id']) ? absint($_GET['kelas_id']) : 0;
    $jenis = isset($_GET['jenis']) ? sanitize_text_field($_GET['jenis']) : '';

    // Ambil daftar Kelas untuk dropdown
    $classes = get_posts(array(
        'post_type' => 'sa_class',
        'posts_per_page' => -1,
        'orderby' => 'title',
        'order' => 'ASC',
    ));
    
    // Tampilan Header
    echo '<div class="wrap"><h2>Laporan Presensi Siswa</h2>';

    // ------------------------------------------------
    // A. FORM FILTER (GAYA BOOTSTRAP)
    // ------------------------------------------------
    echo '<div class="container card col-12">';
    echo '<h3 class="card-title">Filter Laporan</h3>';
    
    // Perhatikan: Kita tetap menggunakan POST action untuk memproses filter 
    // dan meredirect ke GET URL yang lebih bersih.
    echo '<form method="POST" action="' . esc_url( admin_url('admin-post.php') ) . '">';
    echo '<input type="hidden" name="action" value="sa_process_report_filter" />'; 
    wp_nonce_field('sa_report_filter_action', 'sa_report_nonce_field');
    
    echo '<div class="row g-2">';

    // 1. Date Start
    echo '<div class="col-md-3">';
    echo '<label for="start_date" class="form-label">Tanggal Mulai <span class="text-danger">*</span></label>';
    echo '<input type="date" name="start_date" id="start_date" class="form-control" value="' . esc_attr($start_date) . '" required />';
    echo '</div>';
    
    // 2. Date End
    echo '<div class="col-md-3">';
    echo '<label for="end_date" class="form-label">Tanggal Akhir <span class="text-danger">*</span></label>';
    echo '<input type="date" name="end_date" id="end_date" class="form-control" value="' . esc_attr($end_date) . '" required />';
    echo '</div>';
    
    // 3. Kelas (Optional)
    echo '<div class="col-md-3">';
    echo '<label for="kelas_id" class="form-label">Kelas (Opsional)</label>';
    echo '<select name="kelas_id" id="kelas_id" class="form-select">';
    echo '<option value="">Semua Kelas</option>';
    foreach ($classes as $class) {
        $selected = selected($kelas_id, $class->ID, false);
        echo '<option value="' . esc_attr($class->ID) . '" ' . $selected . '>' . esc_html($class->post_title) . '</option>';
    }
    echo '</select>';
    echo '</div>';
    
    // 4. Jenis (Optional)
    echo '<div class="col-md-3">';
    echo '<label for="jenis" class="form-label">Jenis (Opsional)</label>';
    echo '<select name="jenis" id="jenis" class="form-select">';
    echo '<option value="">Semua Jenis</option>';
    $jenis_options = ['Masuk' => 'Masuk', 'Keluar' => 'Keluar', 'Izin' => 'Izin', 'Sakit' => 'Sakit']; // Tambahkan Izin/Sakit
    foreach ($jenis_options as $key => $label) {
        $selected = selected($jenis, $key, false);
        echo '<option value="' . esc_attr($key) . '" ' . $selected . '>' . esc_html($label) . '</option>';
    }
    echo '</select>';
    echo '</div>';
    
    // 5. Tombol Submit
    echo '<div class="col-12 mt-3">';
    echo '<button type="submit" name="submit" class="btn btn-primary"><span class="dashicons dashicons-search"></span> Tampilkan Laporan</button>';
    echo '</div>';
    
    echo '</div>'; // Tutup row g-3
    echo '</form>';
    echo '</div>'; //tutup card
    
    // ------------------------------------------------
    // B. TABEL HASIL
    // ------------------------------------------------
    if ($start_date && $end_date) {
        // Panggil fungsi agregasi
        $report_data = sa_get_aggregated_report_data($start_date, $end_date, $kelas_id, $jenis);
        echo '<div class="mt-4">';
        echo '<h3>Hasil Laporan dari ' . esc_html($start_date) . ' hingga ' . esc_html($end_date) . '</h3>';

        if (empty($report_data)) {
            echo '<p>Tidak ada data presensi yang ditemukan untuk filter ini.</p>';
        } else {
            echo '<table class="wp-list-table widefat fixed striped">';
            echo '<thead><tr>';
            echo '<th width="5%">No</th>';
            echo '<th width="30%">Nama</th>';
            echo '<th width="15%">Kelas</th>';
            echo '<th width="10%">Hadir</th>';
            echo '<th width="10%">Terlambat</th>';
            echo '<th width="10%">Pulang</th>';
            echo '<th width="10%">Bolos</th>';
            echo '</tr></thead>';
            echo '<tbody>';

            $no = 1;
            foreach ($report_data as $student_id => $data) {
                echo '<tr>';
                echo '<td>' . $no++ . '</td>';
                echo '<td><strong>' . esc_html($data['name']) . '</strong></td>';
                echo '<td>' . esc_html($data['class_name']) . '</td>';
                // Kolom Status dihitung
                echo '<td>' . absint($data['Hadir']) . '</td>';
                echo '<td>' . absint($data['Terlambat']) . '</td>';
                echo '<td>' . absint($data['Pulang']) . '</td>';
                echo '<td>' . absint($data['Bolos']) . '</td>';
                echo '</tr>';
            }

            echo '</tbody>';
            echo '</table>';
        }
        $export_url = add_query_arg(array(
            'action'     => 'sa_process_report_export', // Action baru
            'start_date' => $start_date,
            'end_date'   => $end_date,
            'kelas_id'   => $kelas_id,
            'jenis'      => $jenis,
            '_wpnonce'   => wp_create_nonce('sa_export_report_action')
        ), admin_url('admin-post.php'));
        echo '</div>';

        echo '<div style="margin-top: 15px;">';
        echo '<a href="' . esc_url($export_url) . '" class="button button-secondary"><span class="dashicons dashicons-download"></span> Export Laporan (CSV)</a>';
        echo '</div>';
    }

    echo '</div>';

    // Tombol Export CSV
}

// ----------------------------------------------------
// Fungsi Agregasi Data Laporan
// ----------------------------------------------------
function sa_get_aggregated_report_data($start_date, $end_date, $kelas_id, $jenis) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'tbl_presensi';

    // 1. BUAT KONDISI KEUERI DASAR
    $where = "WHERE DATE(date_time) BETWEEN %s AND %s";
    $params = [$start_date, $end_date];

    if ($kelas_id) {
        $where .= " AND id_kelas = %d";
        $params[] = $kelas_id;
    }
    
    if ($jenis) {
        $where .= " AND jenis = %s";
        $params[] = $jenis;
    }

    // 2. KEUERI SQL UNTUK MENGAMBIL DATA MENTAH
    // GROUP BY rfid, status
    $sql = "
        SELECT rfid, id_kelas, status, COUNT(id) as total
        FROM $table_name
        $where
        GROUP BY rfid, status
        ORDER BY id_kelas, rfid
    ";

    $results = $wpdb->get_results( $wpdb->prepare($sql, $params), ARRAY_A );

    if (empty($results)) {
        return [];
    }
    
    $aggregated_data = [];
    $student_info_cache = [];
    
    // 3. PROSES AGREGASI PHP
    foreach ($results as $row) {
        $rfid = $row['rfid'];
        $status = $row['status'];
        $total = (int) $row['total'];
        $current_class_id = $row['id_kelas'];
        
        // Dapatkan ID Siswa dari RFID
        $student_id = $wpdb->get_var( $wpdb->prepare(
            "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_sa_student_rfid' AND meta_value = %s LIMIT 1",
            $rfid
        ) );
        
        if (!$student_id) continue; // Skip jika siswa tidak ditemukan

        // Inisialisasi data siswa jika belum ada
        if (!isset($aggregated_data[$student_id])) {
            $aggregated_data[$student_id] = [
                'name' => get_the_title($student_id),
                'class_name' => get_the_title($current_class_id),
                'Hadir' => 0,
                'Terlambat' => 0,
                'Pulang' => 0,
                'Bolos' => 0,
            ];
        }

        // Agregasi jumlah berdasarkan status
        if (array_key_exists($status, $aggregated_data[$student_id])) {
            $aggregated_data[$student_id][$status] += $total;
        }
    }
    
    return $aggregated_data;
}

// ----------------------------------------------------
// Fungsi Proses POST dan Redirect Filter
// ----------------------------------------------------
function sa_process_report_filter_submission() {
    // 1. Cek Nonce dan Izin
    if ( ! isset($_POST['sa_report_nonce_field']) || ! wp_verify_nonce($_POST['sa_report_nonce_field'], 'sa_report_filter_action') ) {
        wp_die('Cheatin&#8217; eh? Nonce tidak valid.');
    }

    // Cek izin (Pastikan minimal dapat edit post, sesuai dengan menu)
    if ( ! current_user_can('edit_posts') ) {
        wp_die('Anda tidak memiliki izin untuk mengakses halaman ini.');
    }
    
    // 2. Ambil dan Sanitasi Data Filter
    $start_date = isset($_POST['start_date']) ? sanitize_text_field($_POST['start_date']) : '';
    $end_date = isset($_POST['end_date']) ? sanitize_text_field($_POST['end_date']) : '';
    $kelas_id = isset($_POST['kelas_id']) ? absint($_POST['kelas_id']) : 0;
    $jenis = isset($_POST['jenis']) ? sanitize_text_field($_POST['jenis']) : '';

    // Pastikan tanggal wajib diisi
    if (empty($start_date) || empty($end_date)) {
        wp_die('Tanggal Mulai dan Tanggal Akhir wajib diisi.');
    }

    // 3. Buat URL Redirect dengan parameter GET yang sudah divalidasi
    $redirect_url = add_query_arg(
        array(
            'post_type'  => 'sa_class',           // Parent CPT
            'page'       => 'sa-attendance-report', // Menu slug
            'start_date' => $start_date,
            'end_date'   => $end_date,
            'kelas_id'   => $kelas_id,
            'jenis'      => $jenis,
            'submit'     => 1 // Tanda bahwa filter sudah dikirim
        ),
        admin_url('edit.php') // Targetkan URL menu CPT
    );

    // Lakukan Redirect
    wp_redirect($redirect_url);
    exit;
}
// Hook aksi POST kustom
add_action('admin_post_sa_process_report_filter', 'sa_process_report_filter_submission');

// ----------------------------------------------------
// Fungsi untuk Memproses Permintaan Export CSV
// ----------------------------------------------------
function sa_process_report_export() {
    // 1. Cek Nonce dan Izin
    if ( ! current_user_can('manage_options') ) {
        wp_die('Anda tidak memiliki izin untuk mengekspor data.');
    }
    if ( ! isset($_GET['_wpnonce']) || ! wp_verify_nonce($_GET['_wpnonce'], 'sa_export_report_action') ) {
        wp_die('Token keamanan tidak valid.');
    }
    
    // 2. Ambil Filter
    $start_date = isset($_GET['start_date']) ? sanitize_text_field($_GET['start_date']) : '';
    $end_date = isset($_GET['end_date']) ? sanitize_text_field($_GET['end_date']) : '';
    $kelas_id = isset($_GET['kelas_id']) ? absint($_GET['kelas_id']) : 0;
    $jenis = isset($_GET['jenis']) ? sanitize_text_field($_GET['jenis']) : '';

    if (empty($start_date) || empty($end_date)) {
        wp_die('Tanggal mulai dan tanggal akhir wajib diisi untuk ekspor.');
    }

    // 3. Ambil Data Laporan
    // PENTING: Anda harus memastikan fungsi sa_get_aggregated_report_data sudah didefinisikan 
    // dan mengembalikan data yang difilter.
    $report_data = sa_get_aggregated_report_data($start_date, $end_date, $kelas_id, $jenis);

    if (empty($report_data)) {
        wp_die('Tidak ada data yang ditemukan untuk filter yang dipilih.');
    }

    // 4. Pengaturan Header untuk File CSV
    $filename = 'laporan_presensi_' . $start_date . '_to_' . $end_date . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    // Output data ke PHP output stream (menggunakan file://php/output)
    $output = fopen('php://output', 'w');

    // 5. Tulis Header Kolom
    $header_columns = array(
        'Nama Siswa', 'Kelas', 'NISN', 'RFID', 
        'Hadir', 'Terlambat', 'Pulang', 'Bolos', 
        'Izin', 'Sakit' // Tambahkan status Izin/Sakit
    );
    fputcsv($output, $header_columns);

    // 6. Tulis Baris Data
    foreach ($report_data as $student_id => $data) {
        
        // Ambil NISN dan RFID dari Custom Field Siswa
        $nisn = get_post_meta($student_id, '_sa_student_nisn', true);
        $rfid = get_post_meta($student_id, '_sa_student_rfid', true);
        
        $row = array(
            $data['name'], 
            $data['class_name'], 
            $nisn, 
            $rfid, 
            absint($data['Hadir'] ?? 0), 
            absint($data['Terlambat'] ?? 0),
            absint($data['Pulang'] ?? 0),
            absint($data['Bolos'] ?? 0),
            absint($data['Izin'] ?? 0), 
            absint($data['Sakit'] ?? 0)
        );
        fputcsv($output, $row);
    }

    fclose($output);
    exit; 
}
add_action('admin_post_sa_process_report_export', 'sa_process_report_export');