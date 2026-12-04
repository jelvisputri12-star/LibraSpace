<?php include_once 'cek_login.php'; ?>
<!-- ======================================================
     FORM TAMBAH ANGGOTA
     Disusun dalam tabel, dikirim ke proses_tambah.php via POST
     ====================================================== -->
<div class="kartu-form">
    <h2 class="judul-form"><i class="fa-solid fa-address-card" aria-hidden="true"></i>Tambah Data Anggota</h2>
    <p class="subjudul-form">Lengkapi data di bawah ini untuk mendaftarkan anggota baru</p>

    <form action="proses_tambah.php" method="POST" enctype="multipart/form-data" class="form-anggota">
        <table class="tabel-form">
            <tr>
                <td><label for="nim">NIM</label></td>
                <td>
                    <input type="text" id="nim" name="NIM" required>
                </td>
            </tr>
            <tr>
                <td><label for="nama">Nama</label></td>
                <td>
                    <input type="text" id="nama" name="nama" required>
                </td>
            </tr>
            <tr>
                <td><label for="alamat">Alamat</label></td>
                <td>
                    <input type="text" id="alamat" name="alamat" required>
                </td>
            </tr>
            <tr>
                <td><label for="nomor_hp">Nomor HP</label></td>
                <td>
                    <input type="text" id="nomor_hp" name="nomor_HP" required>
                </td>
            </tr>
            <tr>
                <td><label for="email">Email</label></td>
                <td>
                    <input type="email" id="email" name="email" required>
                </td>
            </tr>
            <tr>
                <td><label>Jenis Kelamin</label></td>
                <td class="sel-radio">
                    <label class="opsi-radio">
                        <input type="radio" name="jenis_kelamin" value="L" required> Laki-laki
                    </label>
                    <label class="opsi-radio">
                        <input type="radio" name="jenis_kelamin" value="P" required> Perempuan
                    </label>
                </td>
            </tr>
            <tr>
                <td><label for="tempat_lahir">Tempat Lahir</label></td>
                <td>
                    <input type="text" id="tempat_lahir" name="tempat_lahir" required>
                </td>
            </tr>
            <tr>
                <td><label for="tanggal_lahir">Tanggal Lahir</label></td>
                <td>
                    <input type="date" id="tanggal_lahir" name="tanggal_lahir" required>
                </td>
            </tr>
            <tr>
                <td><label for="prodi">Program Studi</label></td>
                <td>
                    <select id="prodi" name="prodi" size="1" required>
                        <option value="" disabled selected hidden>-- Pilih Prodi --</option>
                        <option value="PMAT">Pendidikan Matematika</option>
                        <option value="MAT">Matematika</option>
                        <option value="PFIS">Pendidikan Fisika</option>
                        <option value="FIS">Fisika</option>
                        <option value="PKIM">Pendidikan Kimia</option>
                        <option value="KIM">Kimia</option>
                        <option value="PBIO">Pendidikan Biologi</option>
                        <option value="BIO">Biologi</option>
                        <option value="PIPA">Pendidikan IPA</option>
                        <option value="BTEK">Bioteknologi</option>
                        <option value="GIZI">Gizi</option>
                    </select>
                </td>
            </tr>
            <tr>
                <td><label for="foto">File foto (tipe JPG)</label></td>
                <td>
                    <input type="file" id="foto" name="foto" accept="image/jpeg, image/jpg" required>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="sel-tombol">
                    <button type="submit" name="submit" class="tombol tombol-submit">Simpan</button>
                    <button type="reset" class="tombol tombol-reset">Reset</button>
                </td>
            </tr>
        </table>
    </form>
</div>

<style>
/* Kartu pembungkus form: melayang di atas latar dengan bayangan lembut */
.kartu-form {
    max-width: 560px;
    margin: 30px auto;
    padding: 30px 34px;
    background: #ffffff;
    border-radius: 18px;
    box-shadow: 0 10px 30px rgba(216, 27, 96, 0.18);
    border-top: 6px solid #e91e63;
    font-family: Arial, Helvetica, sans-serif;
}

/* Judul dengan gradasi pink agar terasa hidup, bukan teks polos */
.judul-form {
    margin: 0 0 4px 0;
    font-size: 24px;
    background: linear-gradient(90deg, #ad1457, #ec407a);
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
}

.subjudul-form {
    margin: 0 0 22px 0;
    color: #9c6b7c;
    font-size: 13px;
}

/* Tabel form: tiap baris berjarak agar tidak terasa sesak */
.tabel-form {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0 14px;
}

.tabel-form td:first-child {
    width: 150px;
    vertical-align: middle;
    font-weight: 600;
    color: #6a1b3d;
    font-size: 14px;
}

/* Input teks, tanggal, dan select berbagi tampilan yang sama */
.tabel-form input[type="text"],
.tabel-form input[type="email"],
.tabel-form input[type="date"],
.tabel-form input[type="file"],
.tabel-form select {
    width: 100%;
    padding: 10px 14px;
    border: 2px solid #f3c2d4;
    border-radius: 10px;
    font-size: 14px;
    outline: none;
    background-color: #fff8fa;
    transition: border-color 0.3s ease, box-shadow 0.3s ease, background-color 0.3s ease;
}

/* Efek fokus: garis tepi menyala pink lembut, bukan warna standar browser */
.tabel-form input:focus,
.tabel-form select:focus {
    border-color: #e91e63;
    background-color: #ffffff;
    box-shadow: 0 0 0 4px rgba(233, 30, 99, 0.15);
}

/* Pilihan radio jenis kelamin disusun berdampingan */
.sel-radio {
    display: flex;
    gap: 22px;
}

.opsi-radio {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 14px;
    color: #6a1b3d;
    cursor: pointer;
}

.opsi-radio input[type="radio"] {
    accent-color: #e91e63;
    width: 16px;
    height: 16px;
    cursor: pointer;
}

/* Baris tombol aksi */
.sel-tombol {
    text-align: right;
    padding-top: 6px;
}

.tombol {
    padding: 11px 26px;
    border: none;
    border-radius: 10px;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
    margin-left: 10px;
    transition: transform 0.2s ease, box-shadow 0.3s ease, opacity 0.3s ease;
}

/* Tombol simpan: gradasi pink dengan efek terangkat saat hover */
.tombol-submit {
    background: linear-gradient(90deg, #e91e63, #ff4081);
    color: #ffffff;
    box-shadow: 0 6px 16px rgba(233, 30, 99, 0.35);
}

.tombol-submit:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 20px rgba(233, 30, 99, 0.45);
}

/* Tombol reset: gaya outline agar tidak bersaing dengan tombol simpan */
.tombol-reset {
    background: #ffffff;
    color: #ad1457;
    border: 2px solid #f3c2d4;
}

.tombol-reset:hover {
    background: #fce4ec;
    transform: translateY(-2px);
}
</style>
