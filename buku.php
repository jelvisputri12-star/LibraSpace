<?php
include_once 'cek_login.php';
include_once 'catat_aktivitas.php';
// Koneksi ke database
$koneksi = mysqli_connect("localhost", "root", "", "perpustakan");
$pesan_buku = null;

if (isset($_POST['simpan'])) {
    $id_buku      = $_POST['id_buku'];
    $judul        = $_POST['judul'];
    $pengarang    = $_POST['pengarang'];
    $penerbit     = $_POST['penerbit'];
    $edisi        = $_POST['edisi'];
    $tahun_terbit = $_POST['tahun_terbit'];
    $isbn         = $_POST['isbn'];
    $kategori     = $_POST['kategori'];
    $stok         = $_POST['stok'];
    $lokasi_rak   = $_POST['lokasi_rak'];
    $deskripsi    = $_POST['deskripsi'];

    // Validasi awal ID agar bentrok primary key ditampilkan sebagai pesan formulir.
    $cekId = $koneksi->prepare('SELECT id_buku FROM buku WHERE id_buku = ? LIMIT 1');
    $cekId->bind_param('s', $id_buku);
    $cekId->execute();
    $idSudahDipakai = $cekId->get_result()->num_rows > 0;
    $cekId->close();

    if ($idSudahDipakai) {
        $pesan_buku = ['tipe' => 'error', 'teks' => 'ID buku ' . $id_buku . ' sudah terdaftar. Gunakan ID buku yang berbeda.'];
    } else {
        // Simpan gambar ke MEDIUMBLOB
        if (!empty($_FILES['img_cover']['tmp_name'])) {
            $img_cover = addslashes(file_get_contents($_FILES['img_cover']['tmp_name']));
        } else {
            $img_cover = null;
        }

        $query = "INSERT INTO buku (id_buku, judul, pengarang, penerbit, edisi, tahun_terbit, isbn, kategori, stok, lokasi_rak, deskripsi, img_cover) 
                  VALUES ('$id_buku', '$judul', '$pengarang', '$penerbit', '$edisi', '$tahun_terbit', '$isbn', '$kategori', '$stok', '$lokasi_rak', '$deskripsi', '$img_cover')";

        try {
            if (mysqli_query($koneksi, $query)) {
                catatAktivitas($koneksi, 'Tambah Buku', 'Buku', $id_buku, 'Menambahkan buku "' . $judul . '" ke koleksi.');
                $pesan_buku = ['tipe' => 'success', 'teks' => 'Data buku berhasil disimpan ke katalog LibraSpace.'];
            } else {
                $pesan_buku = ['tipe' => 'error', 'teks' => 'Data buku belum berhasil disimpan. Periksa kembali informasi yang dimasukkan.'];
            }
        } catch (mysqli_sql_exception $exception) {
            $pesan_buku = $exception->getCode() === 1062
                ? ['tipe' => 'error', 'teks' => 'ID buku ' . $id_buku . ' sudah terdaftar. Gunakan ID buku yang berbeda.']
                : ['tipe' => 'error', 'teks' => 'Data buku belum berhasil disimpan. Periksa kembali informasi yang dimasukkan.'];
        }
    }
}
$nilaiFormBuku = static function ($nama) {
    return htmlspecialchars((string) ($_POST[$nama] ?? ''), ENT_QUOTES, 'UTF-8');
};
?>

<!-- Import Font Awesome untuk Ikon -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
    .form-container {
        max-width: 960px;
        margin: 18px auto 40px;
        background: #ffffff;
        border-radius: 20px;
        box-shadow: 0 15px 35px rgba(216, 27, 96, 0.12);
        border: 2px solid #fbd7e4;
        overflow: hidden;
    }

    .form-header {
        background: linear-gradient(135deg, #ad1457, #e91e63 60%, #ff4081);
        color: #ffffff;
        padding: 22px 30px;
        text-align: left;
        display: flex;
        align-items: center;
        gap: 16px;
    }

    .form-header h2 {
        margin: 0;
        font-size: 22px;
        font-weight: 700;
        letter-spacing: 0.5px;
    }

    .form-header p {
        margin: 6px 0 0 0;
        font-size: 13px;
        opacity: 0.9;
    }

    .form-body {
        padding: 26px 30px 30px;
    }

    .form-intro-icon { width:52px; height:52px; flex:0 0 52px; display:flex; align-items:center; justify-content:center; border-radius:16px; background:rgba(255,255,255,.18); font-size:22px; }
    .form-header-copy { min-width:0; }
    .form-intro { margin:0 0 20px; color:#8a6270; font-size:13px; line-height:1.6; }
    .form-actions { display:flex; justify-content:flex-end; }

    .form-group {
        margin-bottom: 20px;
    }

    .form-group label {
        display: block;
        font-size: 13px;
        font-weight: 700;
        color: #ad1457;
        margin-bottom: 7px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .form-group label i {
        margin-right: 5px;
        color: #e91e63;
    }

    .input-control {
        width: 100%;
        min-width: 0;
        padding: 12px 15px;
        border: 2px solid #fce4ec;
        border-radius: 10px;
        font-size: 14px;
        color: #4a3038;
        background-color: #fff9fb;
        box-sizing: border-box;
        transition: all 0.3s ease;
    }

    .input-control:focus {
        outline: none;
        border-color: #e91e63;
        background-color: #ffffff;
        box-shadow: 0 0 0 4px rgba(233, 30, 99, 0.12);
    }

    .row-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 18px;
    }

    .preview-box {
        margin-top: 10px;
        display: none;
        text-align: center;
        background: #fff0f5;
        padding: 12px;
        border-radius: 12px;
        border: 1px dashed #e91e63;
    }

    .preview-box img {
        max-height: 160px;
        border-radius: 8px;
        box-shadow: 0 4px 10px rgba(0,0,0,0.15);
    }

    .btn-submit {
        width: auto;
        min-width: 260px;
        background: linear-gradient(135deg, #ad1457, #e91e63);
        color: white;
        border: none;
        padding: 14px;
        font-size: 16px;
        font-weight: bold;
        border-radius: 12px;
        cursor: pointer;
        box-shadow: 0 8px 20px rgba(233, 30, 99, 0.3);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
        margin-top: 10px;
    }

    .btn-submit:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 25px rgba(233, 30, 99, 0.4);
    }

    .alert-error {
        color: #721c24;
        background-color: #f8d7da;
        border: 1px solid #f5c6cb;
        padding: 12px;
        border-radius: 10px;
        margin-bottom: 20px;
    }
    .alert-error { color:#a51d4d; background:#fff2f6; border-color:#f2bccd; line-height:1.5; }
    @media (max-width: 640px) {
        .form-container { margin:8px auto 24px; border-radius:16px; }
        .form-header { padding:20px; align-items:flex-start; }
        .form-header h2 { font-size:18px; line-height:1.4; }
        .form-body { padding:20px; }
        .row-grid { grid-template-columns:1fr; gap:0; }
        .form-actions .btn-submit { width:100%; min-width:0; }
    }
</style>

<div class="form-container">
    <div class="form-header">
        <span class="form-intro-icon"><i class="fa-solid fa-book-medical"></i></span>
        <div class="form-header-copy"><h2>Tambah Koleksi Buku</h2>
        <p>Lengkapi informasi buku untuk menambahkannya ke katalog perpustakaan.</p></div>
    </div>

    <div class="form-body">
        <?php if ($pesan_buku && $pesan_buku['tipe'] === 'error'): ?>
            <div class="alert-error"><i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($pesan_buku['teks'], ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>
        <p class="form-intro">Masukkan detail bibliografi, jumlah stok, lokasi rak, dan sampul jika tersedia.</p>
        <form action="" method="POST" enctype="multipart/form-data" id="formTambahBuku">
            
            <div class="row-grid">
                <div class="form-group">
                    <label><i class="fa-solid fa-barcode"></i> ID Buku</label>
                    <input type="text" class="input-control" name="id_buku" placeholder="Contoh: BKB-001" value="<?= $nilaiFormBuku('id_buku'); ?>" required>
                </div>
                <div class="form-group">
                    <label><i class="fa-solid fa-hashtag"></i> Nomor ISBN</label>
                    <input type="text" class="input-control" name="isbn" placeholder="978-602-xxx-xxx-x" value="<?= $nilaiFormBuku('isbn'); ?>">
                </div>
            </div>

            <div class="form-group">
                <label><i class="fa-solid fa-book"></i> Judul Buku</label>
                <input type="text" class="input-control" name="judul" placeholder="Masukkan judul buku lengkap" value="<?= $nilaiFormBuku('judul'); ?>" required>
            </div>

            <div class="row-grid">
                <div class="form-group">
                    <label><i class="fa-solid fa-user-pen"></i> Pengarang</label>
                    <input type="text" class="input-control" name="pengarang" placeholder="Nama penulis/pengarang" value="<?= $nilaiFormBuku('pengarang'); ?>" required>
                </div>
                <div class="form-group">
                    <label><i class="fa-solid fa-building"></i> Penerbit</label>
                    <input type="text" class="input-control" name="penerbit" placeholder="Nama penerbit" value="<?= $nilaiFormBuku('penerbit'); ?>" required>
                </div>
            </div>

            <div class="row-grid">
                <div class="form-group">
                    <label><i class="fa-solid fa-layer-group"></i> Kategori</label>
                    <select class="input-control" name="kategori" required>
                        <option value="">-- Pilih Kategori --</option>
                        <?php foreach (['Pemrograman', 'Sains', 'Fiksi', 'Sejarah', 'Math', 'Umum'] as $kategoriBuku): ?>
                            <option value="<?= $kategoriBuku; ?>" <?= ($_POST['kategori'] ?? '') === $kategoriBuku ? 'selected' : ''; ?>><?= $kategoriBuku; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label><i class="fa-solid fa-bookmark"></i> Edisi</label>
                    <input type="text" class="input-control" name="edisi" placeholder="Contoh: Cetakan I" value="<?= $nilaiFormBuku('edisi'); ?>">
                </div>
                <div class="form-group">
                    <label><i class="fa-solid fa-calendar-days"></i> Tahun Terbit</label>
                    <input type="number" class="input-control" name="tahun_terbit" min="1900" max="2099" placeholder="2026" value="<?= $nilaiFormBuku('tahun_terbit'); ?>">
                </div>
            </div>

            <div class="row-grid">
                <div class="form-group">
                    <label><i class="fa-solid fa-boxes-stacked"></i> Jumlah Stok</label>
                    <input type="number" class="input-control" name="stok" value="<?= $nilaiFormBuku('stok') !== '' ? $nilaiFormBuku('stok') : '1'; ?>" min="1" required>
                </div>
                <div class="form-group">
                    <label><i class="fa-solid fa-map-pin"></i> Lokasi Rak</label>
                    <input type="text" class="input-control" name="lokasi_rak" placeholder="Contoh: RAK-A1" value="<?= $nilaiFormBuku('lokasi_rak'); ?>">
                </div>
            </div>

            <div class="form-group">
                <label><i class="fa-solid fa-align-left"></i> Deskripsi / Sinopsis</label>
                <textarea class="input-control" name="deskripsi" rows="3" placeholder="Tuliskan gambaran singkat isi buku..."><?= $nilaiFormBuku('deskripsi'); ?></textarea>
            </div>

            <div class="form-group">
                <label><i class="fa-solid fa-image"></i> Gambar Sampul (Cover)</label>
                <input type="file" class="input-control" id="coverInput" name="img_cover" accept="image/*" onchange="previewImage(event)">
                <div class="preview-box" id="previewBox">
                    <p style="margin: 0 0 8px 0; font-size: 12px; color: #ad1457; font-weight: bold;">Pratinjau Sampul:</p>
                    <img id="imgPreview" src="" alt="Preview Cover">
                </div>
            </div>

            <div class="form-actions"><button type="submit" name="simpan" class="btn-submit">
                <i class="fa-solid fa-floppy-disk"></i> Simpan Data Buku
            </button></div>

        </form>
    </div>
</div>

<?php if ($pesan_buku && $pesan_buku['tipe'] === 'success'): ?>
<script>
Swal.fire({title:'Buku berhasil ditambahkan',text:<?= json_encode($pesan_buku['teks'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>,icon:'success',iconColor:'#c21867',confirmButtonText:'Selesai',confirmButtonColor:'#c21867',customClass:{popup:'swal-pink'}}).then(function(){window.location.href='index.php?page=buku';});
</script>
<?php endif; ?>

<script>
    document.getElementById('formTambahBuku').addEventListener('submit', function (event) {
        if (this.dataset.confirmed === 'true') return;
        event.preventDefault();
        var form = this;
        Swal.fire({title:'Simpan data buku?',text:'Pastikan informasi dan sampul buku sudah benar.',icon:'question',iconColor:'#c21867',showCancelButton:true,confirmButtonText:'Ya, simpan',cancelButtonText:'Periksa lagi',confirmButtonColor:'#c21867',cancelButtonColor:'#9b8790',reverseButtons:true,customClass:{popup:'swal-pink'}}).then(function(result){
            if (result.isConfirmed) {
                form.dataset.confirmed = 'true';
                form.requestSubmit(event.submitter);
            }
        });
    });

    // Fitur JavaScript untuk menampilkan pratinjau gambar sebelum diunggah
    function previewImage(event) {
        var input = event.target;
        var previewBox = document.getElementById('previewBox');
        var imgPreview = document.getElementById('imgPreview');

        if (input.files && input.files[0]) {
            var reader = new FileReader();
            reader.onload = function(e) {
                imgPreview.src = e.target.result;
                previewBox.style.display = 'block';
            }
            reader.readAsDataURL(input.files[0]);
        } else {
            previewBox.style.display = 'none';
        }
    }
</script>
