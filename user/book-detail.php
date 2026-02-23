<?php
require_once '../config.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireUser();

$page_title = 'Detail Buku';

$book_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get book details
$stmt = $conn->prepare("SELECT * FROM buku WHERE id = ?");
$stmt->bind_param("i", $book_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    setFlash('danger', 'Buku tidak ditemukan');
    redirect('user/books.php');
}

$book = $result->fetch_assoc();
$user_id = $_SESSION['user_id'];

// Check if user can borrow
$can_borrow = true;
$borrow_message = '';

// Check current borrowing count
$check_query = "SELECT COUNT(*) as count FROM peminjaman WHERE user_id = $user_id AND status = 'dipinjam'";
$check_result = $conn->query($check_query)->fetch_assoc();
if ($check_result['count'] >= 3) {
    $can_borrow = false;
    $borrow_message = 'Anda sudah mencapai batas maksimal peminjaman (3 buku)';
}

// Check if book is available
if ($book['stok_tersedia'] <= 0) {
    $can_borrow = false;
    $borrow_message = 'Stok buku tidak tersedia';
}

// Check if already borrowed this book
$check_borrowed = "SELECT id FROM peminjaman WHERE user_id = $user_id AND buku_id = $book_id AND status IN ('dipinjam', 'pending')";
if ($conn->query($check_borrowed)->num_rows > 0) {
    $can_borrow = false;
    $borrow_message = 'Anda sudah meminjam buku ini';
}

$flash = getFlash();

include '../includes/header.php';
?>

<div class="container">
    <div class="mb-3">
        <a href="books.php" class="btn btn-secondary">← Kembali ke Katalog</a>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] ?>">
            <?= $flash['message'] ?>
        </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-md-4">
            <div class="card">
                <?php if ($book['cover_image']): ?>
                    <img src="<?= BASE_URL . $book['cover_image'] ?>" alt="<?= $book['judul'] ?>" 
                         style="width: 100%; height: auto; object-fit: cover;">
                <?php else: ?>
                    <div style="width: 100%; height: 400px; display: flex; align-items: center; justify-content: center; background: var(--gray-300);">
                        <span style="font-size: 5rem;">📖</span>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card">
                <div class="card-body">
                    <h2 style="margin-bottom: 0.5rem;"><?= $book['judul'] ?></h2>
                    <p style="font-size: 1.125rem; color: var(--gray-600); margin-bottom: 1.5rem;">
                        oleh <?= $book['penulis'] ?>
                    </p>

                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div style="margin-bottom: 1rem;">
                                <label style="font-weight: 600; color: var(--gray-700); display: block; margin-bottom: 0.25rem;">
                                    Kode Buku
                                </label>
                                <div><?= $book['kode_buku'] ?></div>
                            </div>

                            <div style="margin-bottom: 1rem;">
                                <label style="font-weight: 600; color: var(--gray-700); display: block; margin-bottom: 0.25rem;">
                                    Penerbit
                                </label>
                                <div><?= $book['penerbit'] ?></div>
                            </div>

                            <div style="margin-bottom: 1rem;">
                                <label style="font-weight: 600; color: var(--gray-700); display: block; margin-bottom: 0.25rem;">
                                    Tahun Terbit
                                </label>
                                <div><?= $book['tahun_terbit'] ?></div>
                            </div>

                            <div style="margin-bottom: 1rem;">
                                <label style="font-weight: 600; color: var(--gray-700); display: block; margin-bottom: 0.25rem;">
                                    Kategori
                                </label>
                                <div><span class="badge badge-primary"><?= $book['kategori'] ?></span></div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div style="margin-bottom: 1rem;">
                                <label style="font-weight: 600; color: var(--gray-700); display: block; margin-bottom: 0.25rem;">
                                    Jumlah Halaman
                                </label>
                                <div><?= $book['jumlah_halaman'] ?> halaman</div>
                            </div>

                            <div style="margin-bottom: 1rem;">
                                <label style="font-weight: 600; color: var(--gray-700); display: block; margin-bottom: 0.25rem;">
                                    Bahasa
                                </label>
                                <div><?= $book['bahasa'] ?></div>
                            </div>

                            <div style="margin-bottom: 1rem;">
                                <label style="font-weight: 600; color: var(--gray-700); display: block; margin-bottom: 0.25rem;">
                                    Stok Tersedia
                                </label>
                                <div>
                                    <?php if ($book['stok_tersedia'] > 0): ?>
                                        <span class="badge badge-success"><?= $book['stok_tersedia'] ?> dari <?= $book['stok_total'] ?></span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">Habis</span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div style="margin-bottom: 1rem;">
                                <label style="font-weight: 600; color: var(--gray-700); display: block; margin-bottom: 0.25rem;">
                                    Status
                                </label>
                                <div><?= getStatusBadge($book['status']) ?></div>
                            </div>
                        </div>
                    </div>

                    <?php if ($book['deskripsi']): ?>
                        <div style="margin-bottom: 1.5rem;">
                            <label style="font-weight: 600; color: var(--gray-700); display: block; margin-bottom: 0.5rem;">
                                Deskripsi
                            </label>
                            <p style="line-height: 1.8; color: var(--gray-700);">
                                <?= nl2br($book['deskripsi']) ?>
                            </p>
                        </div>
                    <?php endif; ?>

                    <?php if ($can_borrow): ?>
                        <form action="borrow-request.php" method="POST">
                            <input type="hidden" name="buku_id" value="<?= $book['id'] ?>">
                            <div class="form-group">
                                <label class="form-label" for="lama_pinjam">Lama Peminjaman (hari)</label>
                                <select class="form-control" id="lama_pinjam" name="lama_pinjam" required>
                                    <option value="7">7 hari</option>
                                    <option value="14">14 hari</option>
                                    <option value="21">21 hari</option>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary btn-lg">
                                Ajukan Peminjaman
                            </button>
                        </form>
                    <?php else: ?>
                        <div class="alert alert-warning">
                            <?= $borrow_message ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
