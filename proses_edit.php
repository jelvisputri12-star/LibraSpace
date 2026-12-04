<?php
// file: proses_edit.php (Versi BLOB Database)
include_once 'cek_login.php';
include 'koneksi.php';
include_once 'catat_aktivitas.php';

function tampilkanNotifikasiEditAnggota($judul, $pesan, $tipe, $tujuan)
{
    $judulJs = json_encode($judul, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
    $pesanJs = json_encode($pesan, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
    $tujuanJs = json_encode($tujuan, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>LibraSpace — Data Anggota</title>'
        . '<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script><style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:linear-gradient(160deg,#fff5f8,#fdeef3);font-family:Arial,sans-serif}.swal-pink{border-radius:20px!important;border-top:6px solid #e91e63}.swal-pink .swal2-title{color:#ad1457}.swal-pink .swal2-html-container{color:#765e69}</style></head><body><script>'
        . 'Swal.fire({title:' . $judulJs . ',text:' . $pesanJs . ',icon:' . json_encode($tipe) . ',iconColor:"#c21867",confirmButtonText:"Mengerti",confirmButtonColor:"#c21867",allowOutsideClick:false,customClass:{popup:"swal-pink"}}).then(function(){window.location.replace(' . $tujuanJs . ');});'
        . '</script></body></html>';
    exit;
}

if (isset($_POST['submit'])) {
    // 1. TANGKAP DAN BERSIHKAN DATA TEKS
    $nim_asli      = $mysqli->real_escape_string($_POST['NIM_Asli']);
    $nama          = $mysqli->real_escape_string($_POST['nama']);
    $alamat        = $mysqli->real_escape_string($_POST['alamat']);
    $nomor_HP      = $mysqli->real_escape_string($_POST['nomor_HP']);
    $email         = $mysqli->real_escape_string($_POST['email']);
    $tempat_lahir  = $mysqli->real_escape_string($_POST['tempat_lahir']);
    $tanggal_lahir = $mysqli->real_escape_string($_POST['tanggal_lahir']);
    $jenis_kelamin = $mysqli->real_escape_string($_POST['jenis_kelamin']);
    $prodi         = $mysqli->real_escape_string($_POST['prodi']);
    
    $pesanError    = "";
    $ganti_foto    = false;
    $dataImage     = "";

    // 2. PENANGANAN FILE FOTO BARU (METODE BLOB)
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] !== 4) {
        $foto = $_FILES['foto']; 
        
        $daftar_error = array(
            1 => 'Ukuran file terlalu besar', 
            2 => 'Ukuran file terlalu besar', 
            3 => 'Proses upload gagal', 
            4 => 'Tidak ada file yang diunggah', 
            6 => 'Folder temporer tidak ada', 
            7 => 'Gagal menulis ke disk', 
            8 => 'Upload dihentikan'
        );

        if ($foto["error"] !== 0) {
            $pesanError = "Gagal upload: " . ($daftar_error[$foto["error"]] ?? 'Error tidak diketahui');
        }

        if ($pesanError == "" && $foto['error'] === 0) {
            // VALIDASI UKURAN FILE (Maksimal 2 MB)
            $ukuran = $foto['size'];
            $max_ukuran = 2 * 1024 * 1024; 
            if ($ukuran > $max_ukuran) {
                $pesanError = "Gagal upload: File terlalu besar. Maksimal 2 MB";
            }

            // VALIDASI EKSTENSI FILE
            $nama_asli = $foto['name'];
            $ekstensi = strtolower(pathinfo($nama_asli, PATHINFO_EXTENSION));
            $ekstensi_diizinkan = ['jpg', 'jpeg'];
            if ($pesanError == "" && !in_array($ekstensi, $ekstensi_diizinkan)) {
                $pesanError = "Ekstensi .$ekstensi tidak diizinkan";
            }

            // VALIDASI MIME TYPE
            $tmp_name = $foto['tmp_name'];
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime_asli = finfo_file($finfo, $tmp_name);
            finfo_close($finfo);
            $mime_diizinkan = ['image/jpeg'];
            if ($pesanError == "" && !in_array($mime_asli, $mime_diizinkan)) {
                $pesanError = "Tipe file ($mime_asli) tidak diizinkan";
            }

            // APAKAH FILE BENAR-BENAR FILE TERUPLOAD
            if ($pesanError == "" && !is_uploaded_file($tmp_name)) {
                $pesanError = "File tidak valid, tidak ada file yang diupload";
            }

            // BACA ISI FILE BINER DAN AMANKAN DENGAN ADDSLASHES
            if ($pesanError == "") {
                $isi_file_biner = file_get_contents($tmp_name);
                if ($isi_file_biner === false) {
                    $pesanError = "Gagal membaca file biner";
                } else {
                    $dataImage = addslashes($isi_file_biner);
                    $ganti_foto = true;
                }
            }
        }
    }

    // JIKA ADA PESAN ERROR, BATALKAN
    if ($pesanError != "") {
        tampilkanNotifikasiEditAnggota('Foto tidak dapat diperbarui', $pesanError, 'error', 'index.php?page=edit_anggota&nim=' . rawurlencode($nim_asli));
    }

    // 3. EKSEKUSI QUERY UPDATE KE DATABASE
    if ($ganti_foto) {
        // Jika user mengunggah foto baru, update data teks DAN kolom img_foto
        $query = "UPDATE ANGGOTA SET
                    Nama = '$nama',
                    Alamat = '$alamat',
                    NomorHP = '$nomor_HP',
                    Email = '$email',
                    TempatLahir = '$tempat_lahir',
                    TanggalLahir = '$tanggal_lahir',
                    JenisKelamin = '$jenis_kelamin',
                    Prodi = '$prodi',
                    img_foto = '$dataImage'
                  WHERE NIM = '$nim_asli'";
    } else {
        // Jika user tidak mengganti foto, update data teks saja (biarkan img_foto tetap)
        $query = "UPDATE ANGGOTA SET
                    Nama = '$nama',
                    Alamat = '$alamat',
                    NomorHP = '$nomor_HP',
                    Email = '$email',
                    TempatLahir = '$tempat_lahir',
                    TanggalLahir = '$tanggal_lahir',
                    JenisKelamin = '$jenis_kelamin',
                    Prodi = '$prodi'
                  WHERE NIM = '$nim_asli'";
    }

    $eksekusi = $mysqli->query($query);

    if ($eksekusi) {
        catatAktivitas($mysqli, 'Edit Anggota', 'Anggota', $nim_asli, 'Memperbarui data anggota ' . $nama . '.');
        tampilkanNotifikasiEditAnggota('Data anggota diperbarui', 'Perubahan data anggota berhasil disimpan.', 'success', 'index.php?page=anggota');
    } else {
        tampilkanNotifikasiEditAnggota('Pembaruan gagal', 'Data anggota belum berhasil diperbarui. ' . $mysqli->error, 'error', 'index.php?page=edit_anggota&nim=' . rawurlencode($nim_asli));
    }
}
else {
    header("Location: index.php?page=anggota");
    exit();
}
?>
