<?php
include "../../include/koneksi.php";

// Ambil id dari query string (jangan lupa escape)
$id = isset($_GET['id']) ? $koneksi->real_escape_string($_GET['id']) : '';
if ($id === '') {
    die('ID transaksi (id_laundry) tidak diberikan.');
}

// --- Deteksi nama kolom primary key di tb_pelanggan (coba beberapa kemungkinan) ---
$pelanggan_candidates = ['id_pelanggan', 'kd_pelanggan', 'kd_pelang', 'kode_pelanggan'];
$pelanggan_pk = null;
foreach ($pelanggan_candidates as $col) {
    $res = $koneksi->query("SHOW COLUMNS FROM tb_pelanggan LIKE '{$col}'");
    if ($res && $res->num_rows > 0) {
        $pelanggan_pk = $col;
        break;
    }
}
if (!$pelanggan_pk) {
    die('Kolom identifier pelanggan tidak ditemukan di tb_pelanggan. Periksa struktur tabel tb_pelanggan.');
}

// --- Deteksi nama kolom referensi di tb_laundry yang menunjuk pelanggan ---
$laundry_candidates = ['id_pelanggan', 'kd_pelanggan', 'kd_pel'];
$laundry_ref = null;
foreach ($laundry_candidates as $col) {
    $res = $koneksi->query("SHOW COLUMNS FROM tb_laundry LIKE '{$col}'");
    if ($res && $res->num_rows > 0) {
        $laundry_ref = $col;
        break;
    }
}
if (!$laundry_ref) {
    die('Kolom referensi pelanggan tidak ditemukan di tb_laundry. Periksa struktur tabel tb_laundry.');
}

// --- Query: pilih field secara eksplisit supaya tidak ada bentrok nama kolom ---
$sql = "
    SELECT 
        l.id_laundry,
        l.{$laundry_ref} AS id_pelanggan_ref,
        l.kd_user,
        l.tanggal_terima,
        l.tanggal_selesai,
        l.jml_kiloan,
        l.totalbayar,
        l.status,
        l.catatan,
        l.kd_jenis,
        p.nama AS nama_pelanggan,
        u.nama_user
    FROM tb_laundry AS l
    JOIN tb_pelanggan AS p ON l.`{$laundry_ref}` = p.`{$pelanggan_pk}`
    JOIN tb_user AS u ON l.kd_user = u.id
    WHERE l.id_laundry = '{$id}'
    LIMIT 1
";

// jalankan query dan tampilkan error SQL bila gagal
$result = $koneksi->query($sql) or die('Query error: ' . $koneksi->error);

// jika tidak ada data
if ($result->num_rows === 0) {
    die('Data transaksi tidak ditemukan untuk id_laundry = ' . htmlspecialchars($id));
}

$data = $result->fetch_assoc();
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Cetak Struk - <?php echo htmlspecialchars($data['id_laundry']); ?></title>
    <style>
      /* gaya cetak sederhana, sesuaikan jika perlu */
      body { font-family: Arial, sans-serif; font-size: 12px; }
      table { border-collapse: collapse; }
      td { padding: 3px 6px; vertical-align: top; }
    </style>
    <script>
      window.onload = function() {
        window.print();
        window.onfocus = function(){ window.close(); }
      };
    </script>
</head>
<body>
    <table>
        <tbody>
            <tr><td><strong>Firkanz Laundry</strong></td></tr>
            <tr><td>Jl. Raya Air Kuning, Batu Merah, Kec. Sirimau, Kota Ambon, Maluku</td></tr>
            <tr><td>Telepon 0811-4956-569</td></tr>
        </tbody>
    </table>

    <hr width="30%" align="left">

    <table>
        <tbody>
            <tr><td>Kasir</td><td>:</td><td><?php echo htmlspecialchars($data['nama_user']); ?></td></tr>
            <tr><td>Pelanggan</td><td>:</td><td><?php echo htmlspecialchars($data['nama_pelanggan']); ?></td></tr>
            <tr><td>Tanggal Terima</td><td>:</td><td><?php echo htmlspecialchars($data['tanggal_terima']); ?></td></tr>
            <tr><td>Tanggal Selesai</td><td>:</td><td><?php echo htmlspecialchars($data['tanggal_selesai']); ?></td></tr>
            <tr><td>Jumlah Kiloan</td><td>:</td><td><?php echo htmlspecialchars($data['jml_kiloan']); ?></td></tr>
            <tr><td>Total</td><td>:</td><td><?php echo htmlspecialchars($data['totalbayar']); ?></td></tr>
            <tr><td>Status</td><td>:</td><td><?php echo htmlspecialchars($data['status']); ?></td></tr>
            <tr><td>Catatan</td><td>:</td><td><?php echo htmlspecialchars($data['catatan']); ?></td></tr>
        </tbody>
    </table>

    <br><br>

    <table>
        <tbody>
            <tr><td>Catatan :</td></tr>
            <tr><td>Barang lebih dari 3 bulan tidak diambil bukan tanggung jawab Laundry</td></tr>
        </tbody>
    </table>
</body>
</html>
