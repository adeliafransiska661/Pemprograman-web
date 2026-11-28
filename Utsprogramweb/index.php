<?php
declare(strict_types=1);
session_start();

/* ---------- Konstanta & fungsi bantu ---------- */
const KATEGORI = ['Elektronik', 'Alat Tulis', 'Perkakas', 'Kemasan', 'Kebersihan'];
const STATUS_LABEL = ['aman' => 'Stok aman', 'menipis' => 'Stok menipis', 'habis' => 'Stok habis'];

function e($teks): string
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

function rupiah(int $angka): string
{
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

function statusStok(array $b): string
{
    if ($b['jumlah'] === 0) {
        return 'habis';
    }
    return $b['jumlah'] <= $b['minimum'] ? 'menipis' : 'aman';
}

function dataAwal(): array
{
    return [
        ['id' => 1, 'kode' => 'ELK-001', 'nama' => 'Kabel HDMI 2 m', 'kategori' => 'Elektronik', 'jumlah' => 24, 'minimum' => 10, 'harga' => 45000, 'lokasi' => 'Rak A1'],
        ['id' => 2, 'kode' => 'ATK-014', 'nama' => 'Kertas A4 80 gsm (rim)', 'kategori' => 'Alat Tulis', 'jumlah' => 6, 'minimum' => 12, 'harga' => 52000, 'lokasi' => 'Rak B3'],
        ['id' => 3, 'kode' => 'PRK-007', 'nama' => 'Obeng Set 12 Pcs', 'kategori' => 'Perkakas', 'jumlah' => 15, 'minimum' => 5, 'harga' => 89000, 'lokasi' => 'Rak C2'],
        ['id' => 4, 'kode' => 'KMS-021', 'nama' => 'Kardus Pengiriman 30x20', 'kategori' => 'Kemasan', 'jumlah' => 0, 'minimum' => 50, 'harga' => 3500, 'lokasi' => 'Rak D1'],
        ['id' => 5, 'kode' => 'KBR-003', 'nama' => 'Cairan Pembersih Lantai 5 L', 'kategori' => 'Kebersihan', 'jumlah' => 18, 'minimum' => 8, 'harga' => 67000, 'lokasi' => 'Rak E4'],
    ];
}

function validasi(array $d, array $daftar): array
{
    $g = [];

    if ($d['kode'] === '') {
        $g['kode'] = 'Kode wajib diisi.';
    } elseif (!preg_match('/^[A-Z]{3}-\d{3}$/', $d['kode'])) {
        $g['kode'] = 'Format kode: tiga huruf, tanda hubung, tiga angka (contoh ELK-001).';
    } else {
        foreach ($daftar as $b) {
            if ($b['kode'] === $d['kode']) {
                $g['kode'] = 'Kode sudah dipakai barang lain.';
                break;
            }
        }
    }

    $panjang = mb_strlen($d['nama']);
    if ($panjang === 0) {
        $g['nama'] = 'Nama barang wajib diisi.';
    } elseif ($panjang < 3) {
        $g['nama'] = 'Nama minimal 3 karakter.';
    } elseif ($panjang > 60) {
        $g['nama'] = 'Nama maksimal 60 karakter.';
    }

    if (!in_array($d['kategori'], KATEGORI, true)) {
        $g['kategori'] = 'Pilih salah satu kategori.';
    }

    foreach (['jumlah' => 'Jumlah stok', 'minimum' => 'Stok minimum', 'harga' => 'Harga satuan'] as $kunci => $label) {
        if ($d[$kunci] === '') {
            $g[$kunci] = $label . ' wajib diisi.';
        } elseif (!preg_match('/^\d{1,9}$/', $d[$kunci])) {
            $g[$kunci] = $label . ' harus berupa bilangan bulat tidak negatif.';
        }
    }

    if (mb_strlen($d['lokasi']) > 30) {
        $g['lokasi'] = 'Lokasi rak maksimal 30 karakter.';
    }

    return $g;
}

/* ---------- Data awal (disimpan di session, tanpa database) ---------- */
if (!isset($_SESSION['barang'])) {
    $_SESSION['barang'] = dataAwal();
    $_SESSION['id_berikut'] = 6;
}

/* ---------- Pemrosesan POST ---------- */
$galat = [];
$lama = ['kode' => '', 'nama' => '', 'kategori' => '', 'jumlah' => '', 'minimum' => '', 'harga' => '', 'lokasi' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = (string) ($_POST['aksi'] ?? '');

    if ($aksi === 'tambah') {
        foreach ($lama as $kunci => $_) {
            $nilai = trim((string) ($_POST[$kunci] ?? ''));
            $lama[$kunci] = $kunci === 'kode' ? strtoupper($nilai) : $nilai;
        }
        $galat = validasi($lama, $_SESSION['barang']);

        if (!$galat) {
            $barang = [
                'id'       => $_SESSION['id_berikut']++,
                'kode'     => $lama['kode'],
                'nama'     => $lama['nama'],
                'kategori' => $lama['kategori'],
                'jumlah'   => (int) $lama['jumlah'],
                'minimum'  => (int) $lama['minimum'],
                'harga'    => (int) $lama['harga'],
                'lokasi'   => $lama['lokasi'] !== '' ? $lama['lokasi'] : '-',
            ];
            $_SESSION['barang'][] = $barang;
            $_SESSION['flash'] = ['jenis' => 'tambah', 'metode' => 'POST', 'waktu' => date('d/m/Y H:i:s'), 'barang' => $barang];
            header('Location: index.php#hasil');
            exit;
        }
    } elseif ($aksi === 'hapus') {
        $id = (int) ($_POST['id'] ?? 0);
        foreach ($_SESSION['barang'] as $i => $b) {
            if ($b['id'] === $id) {
                unset($_SESSION['barang'][$i]);
                $_SESSION['barang'] = array_values($_SESSION['barang']);
                $_SESSION['flash'] = ['jenis' => 'hapus', 'metode' => 'POST', 'waktu' => date('d/m/Y H:i:s'), 'barang' => $b];
                break;
            }
        }
        header('Location: index.php#hasil');
        exit;
    } elseif ($aksi === 'reset') {
        $_SESSION['barang'] = dataAwal();
        $_SESSION['id_berikut'] = 6;
        $_SESSION['flash'] = ['jenis' => 'reset', 'metode' => 'POST', 'waktu' => date('d/m/Y H:i:s')];
        header('Location: index.php#hasil');
        exit;
    }
}

/* Flash dibaca sekali, lalu dihapus */
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

/* ---------- Pemrosesan GET (cari & filter) ---------- */
$q = trim((string) ($_GET['q'] ?? ''));
$kat = (string) ($_GET['kategori'] ?? '');
$st = (string) ($_GET['status'] ?? '');
if (!in_array($kat, KATEGORI, true)) {
    $kat = '';
}
if (!isset(STATUS_LABEL[$st])) {
    $st = '';
}

$semua = $_SESSION['barang'];
$tampil = array_values(array_filter($semua, function (array $b) use ($q, $kat, $st): bool {
    if ($kat !== '' && $b['kategori'] !== $kat) {
        return false;
    }
    if ($st !== '' && statusStok($b) !== $st) {
        return false;
    }
    if ($q !== '') {
        $gudang = $b['nama'] . ' ' . $b['kode'] . ' ' . $b['lokasi'];
        if (stripos($gudang, $q) === false) {
            return false;
        }
    }
    return true;
}));

/* ---------- Ringkasan ---------- */
$totalJenis = count($semua);
$totalUnit = array_sum(array_column($semua, 'jumlah'));
$perluIsi = count(array_filter($semua, fn(array $b): bool => statusStok($b) !== 'aman'));
$filterAktif = ($q !== '' || $kat !== '' || $st !== '');
$kodeAda = implode(',', array_column($semua, 'kode'));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sistem Manajemen Data Interaktif — Inventaris Barang</title>
    <meta name="description" content="Kelola stok dan data barang gudang: tambah, cari, filter, dan pantau stok yang menipis.">
    <script>try{var t=localStorage.getItem('tema');if(t){document.documentElement.dataset.tema=t;}}catch(e){}</script>
    <link rel="stylesheet" href="style.css">
    <script src="script.js" defer></script>
</head>
<body>
    <a class="lewati" href="#daftar">Langsung ke daftar barang</a>

    <header class="kepala">
        <div class="wadah kepala-isi">
            <div>
                <h1>Sistem Manajemen Data Interaktif</h1>
                <p class="subjudul">Inventaris barang gudang</p>
            </div>
            <button type="button" id="tombol-tema" class="tombol tombol-sekunder" aria-pressed="false">Mode gelap</button>
        </div>
    </header>

    <main class="wadah utama" id="isi">

        <section class="ringkasan" aria-labelledby="judul-ringkasan">
            <h2 id="judul-ringkasan" class="sr-only">Ringkasan stok</h2>
            <dl class="statistik">
                <div>
                    <dt>Jenis barang</dt>
                    <dd><?= $totalJenis ?></dd>
                </div>
                <div>
                    <dt>Total unit</dt>
                    <dd><?= number_format($totalUnit, 0, ',', '.') ?></dd>
                </div>
                <div class="<?= $perluIsi > 0 ? 'perlu-perhatian' : '' ?>">
                    <dt>Perlu diisi ulang</dt>
                    <dd><?= $perluIsi ?></dd>
                </div>
            </dl>
        </section>

        <div class="kolom-input">

            <?php if ($flash): ?>
            <section class="hasil" id="hasil" aria-labelledby="judul-hasil" aria-live="polite" tabindex="-1">
                <?php if ($flash['jenis'] === 'tambah'): $f = $flash['barang']; ?>
                    <h2 id="judul-hasil">Barang tersimpan</h2>
                    <p class="keterangan">Data berikut diterima server lewat metode <strong><?= e($flash['metode']) ?></strong> pada <?= e($flash['waktu']) ?>.</p>
                    <dl class="rincian">
                        <div><dt>Kode</dt><dd><?= e($f['kode']) ?></dd></div>
                        <div><dt>Nama</dt><dd><?= e($f['nama']) ?></dd></div>
                        <div><dt>Kategori</dt><dd><?= e($f['kategori']) ?></dd></div>
                        <div><dt>Jumlah stok</dt><dd><?= e($f['jumlah']) ?></dd></div>
                        <div><dt>Stok minimum</dt><dd><?= e($f['minimum']) ?></dd></div>
                        <div><dt>Harga satuan</dt><dd><?= e(rupiah($f['harga'])) ?></dd></div>
                        <div><dt>Lokasi rak</dt><dd><?= e($f['lokasi']) ?></dd></div>
                    </dl>
                <?php elseif ($flash['jenis'] === 'hapus'): ?>
                    <h2 id="judul-hasil">Barang dihapus</h2>
                    <p class="keterangan"><strong><?= e($flash['barang']['nama']) ?></strong> (<?= e($flash['barang']['kode']) ?>) dihapus lewat <?= e($flash['metode']) ?> pada <?= e($flash['waktu']) ?>.</p>
                <?php else: ?>
                    <h2 id="judul-hasil">Data dikembalikan</h2>
                    <p class="keterangan">Daftar barang kembali ke data contoh (<?= e($flash['metode']) ?>, <?= e($flash['waktu']) ?>).</p>
                <?php endif; ?>
            </section>
            <?php endif; ?>

            <section class="panel" aria-labelledby="judul-form">
                <h2 id="judul-form">Tambah barang</h2>

                <?php if ($galat): ?>
                <p class="ringkasan-galat" role="alert">Ada <?= count($galat) ?> isian yang perlu diperbaiki sebelum barang disimpan.</p>
                <?php endif; ?>

                <form id="form-barang" method="post" action="index.php" novalidate data-kode-ada="<?= e($kodeAda) ?>">
                    <input type="hidden" name="aksi" value="tambah">

                    <div class="isian">
                        <label for="kode">Kode barang</label>
                        <input type="text" id="kode" name="kode" value="<?= e($lama['kode']) ?>" required
                               pattern="[A-Za-z]{3}-[0-9]{3}" maxlength="7" autocomplete="off" placeholder="ELK-002"
                               aria-describedby="err-kode" <?= isset($galat['kode']) ? 'aria-invalid="true"' : '' ?>>
                        <p class="pesan" id="err-kode"><?= e($galat['kode'] ?? '') ?></p>
                    </div>

                    <div class="isian">
                        <label for="nama">Nama barang</label>
                        <input type="text" id="nama" name="nama" value="<?= e($lama['nama']) ?>" required
                               minlength="3" maxlength="60" autocomplete="off"
                               aria-describedby="err-nama" <?= isset($galat['nama']) ? 'aria-invalid="true"' : '' ?>>
                        <p class="pesan" id="err-nama"><?= e($galat['nama'] ?? '') ?></p>
                    </div>

                    <div class="isian">
                        <label for="kategori">Kategori</label>
                        <select id="kategori" name="kategori" required aria-describedby="err-kategori"
                                <?= isset($galat['kategori']) ? 'aria-invalid="true"' : '' ?>>
                            <option value="">Pilih kategori</option>
                            <?php foreach (KATEGORI as $k): ?>
                            <option value="<?= e($k) ?>" <?= $lama['kategori'] === $k ? 'selected' : '' ?>><?= e($k) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="pesan" id="err-kategori"><?= e($galat['kategori'] ?? '') ?></p>
                    </div>

                    <div class="baris-angka">
                        <div class="isian">
                            <label for="jumlah">Jumlah stok</label>
                            <input type="number" id="jumlah" name="jumlah" value="<?= e($lama['jumlah']) ?>" required
                                   min="0" step="1" inputmode="numeric"
                                   aria-describedby="err-jumlah" <?= isset($galat['jumlah']) ? 'aria-invalid="true"' : '' ?>>
                            <p class="pesan" id="err-jumlah"><?= e($galat['jumlah'] ?? '') ?></p>
                        </div>
                        <div class="isian">
                            <label for="minimum">Stok minimum</label>
                            <input type="number" id="minimum" name="minimum" value="<?= e($lama['minimum']) ?>" required
                                   min="0" step="1" inputmode="numeric"
                                   aria-describedby="err-minimum" <?= isset($galat['minimum']) ? 'aria-invalid="true"' : '' ?>>
                            <p class="pesan" id="err-minimum"><?= e($galat['minimum'] ?? '') ?></p>
                        </div>
                    </div>

                    <div class="isian">
                        <label for="harga">Harga satuan (Rp)</label>
                        <input type="number" id="harga" name="harga" value="<?= e($lama['harga']) ?>" required
                               min="0" step="1" inputmode="numeric"
                               aria-describedby="err-harga" <?= isset($galat['harga']) ? 'aria-invalid="true"' : '' ?>>
                        <p class="pesan" id="err-harga"><?= e($galat['harga'] ?? '') ?></p>
                    </div>

                    <div class="isian">
                        <label for="lokasi">Lokasi rak <span class="opsional">(opsional)</span></label>
                        <input type="text" id="lokasi" name="lokasi" value="<?= e($lama['lokasi']) ?>" maxlength="30"
                               autocomplete="off" aria-describedby="err-lokasi" <?= isset($galat['lokasi']) ? 'aria-invalid="true"' : '' ?>>
                        <p class="pesan" id="err-lokasi"><?= e($galat['lokasi'] ?? '') ?></p>
                    </div>

                    <button type="submit" class="tombol tombol-utama">Simpan barang</button>
                </form>
            </section>
        </div>

        <section class="panel panel-daftar" id="daftar" aria-labelledby="judul-daftar">
            <h2 id="judul-daftar">Daftar barang</h2>

            <form class="saring" method="get" action="index.php#daftar" role="search">
                <div class="isian">
                    <label for="q">Cari nama, kode, atau rak</label>
                    <input type="search" id="q" name="q" value="<?= e($q) ?>" autocomplete="off">
                </div>
                <div class="isian">
                    <label for="f-kategori">Kategori</label>
                    <select id="f-kategori" name="kategori">
                        <option value="">Semua</option>
                        <?php foreach (KATEGORI as $k): ?>
                        <option value="<?= e($k) ?>" <?= $kat === $k ? 'selected' : '' ?>><?= e($k) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="isian">
                    <label for="f-status">Status stok</label>
                    <select id="f-status" name="status">
                        <option value="">Semua</option>
                        <?php foreach (STATUS_LABEL as $kunci => $label): ?>
                        <option value="<?= e($kunci) ?>" <?= $st === $kunci ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="aksi-saring">
                    <button type="submit" class="tombol tombol-utama">Terapkan filter</button>
                    <?php if ($filterAktif): ?>
                    <a class="tombol tombol-sekunder" href="index.php#daftar">Hapus filter</a>
                    <?php endif; ?>
                </div>
            </form>

            <?php if ($filterAktif): ?>
            <p class="keterangan">Parameter GET aktif:
                <?php
                $param = [];
                if ($q !== '') { $param[] = 'q=' . e($q); }
                if ($kat !== '') { $param[] = 'kategori=' . e($kat); }
                if ($st !== '') { $param[] = 'status=' . e($st); }
                ?>
                <code><?= implode(' &amp; ', $param) ?></code>
            </p>
            <?php endif; ?>

            <p class="hitung" id="hitung" aria-live="polite">Menampilkan <?= count($tampil) ?> dari <?= $totalJenis ?> barang</p>

            <?php if (!$tampil): ?>
            <p class="kosong">Tidak ada barang yang cocok. Ubah kata kunci atau hapus filter untuk melihat semua barang.</p>
            <?php endif; ?>

            <ul class="daftar" id="daftar-barang">
                <?php foreach ($tampil as $b):
                    $s = statusStok($b);
                    $skala = max($b['jumlah'], $b['minimum'] * 2, 1);
                    $isi = round($b['jumlah'] / $skala * 100);
                    $batas = round($b['minimum'] / $skala * 100);
                ?>
                <li data-teks="<?= e(strtolower($b['nama'] . ' ' . $b['kode'] . ' ' . $b['lokasi'])) ?>">
                    <article class="kartu status-<?= e($s) ?>">
                        <header class="kartu-kepala">
                            <span class="label-kode"><?= e($b['kode']) ?></span>
                            <span class="lencana"><?= e(STATUS_LABEL[$s]) ?></span>
                        </header>
                        <h3><?= e($b['nama']) ?></h3>
                        <p class="meta"><?= e($b['kategori']) ?> · <?= e($b['lokasi']) ?></p>

                        <div class="takaran" role="img"
                             aria-label="Stok <?= (int) $b['jumlah'] ?> unit, batas minimum <?= (int) $b['minimum'] ?> unit">
                            <span class="takaran-isi" style="width: <?= $isi ?>%"></span>
                            <span class="takaran-batas" style="left: <?= $batas ?>%"></span>
                        </div>
                        <p class="angka-stok"><strong><?= (int) $b['jumlah'] ?></strong> unit <span>· minimum <?= (int) $b['minimum'] ?></span></p>

                        <footer class="kartu-kaki">
                            <p class="harga"><?= e(rupiah($b['harga'])) ?></p>
                            <form method="post" action="index.php" class="form-hapus">
                                <input type="hidden" name="aksi" value="hapus">
                                <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
                                <button type="submit" class="tombol tombol-bahaya" aria-label="Hapus <?= e($b['nama']) ?>">Hapus</button>
                            </form>
                        </footer>
                    </article>
                </li>
                <?php endforeach; ?>
            </ul>

            <form method="post" action="index.php" class="form-reset">
                <input type="hidden" name="aksi" value="reset">
                <button type="submit" class="tombol tombol-sekunder">Kembalikan ke data contoh</button>
            </form>
        </section>

    </main>

    <footer class="kaki">
        <div class="wadah">
            <p>Data disimpan sementara di session PHP. Menutup browser akan mengosongkan perubahan.</p>
        </div>
    </footer>
</body>
</html>
