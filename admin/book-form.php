<?php
require_once '../config.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireAdmin();

$page_title = 'Form Buku';
$is_edit = isset($_GET['id']);
$book = null;

if ($is_edit) {
    $book_id = (int)$_GET['id'];
    $stmt = $conn->prepare("SELECT * FROM buku WHERE id = ?");
    $stmt->bind_param("i", $book_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        setFlash('danger', 'Buku tidak ditemukan');
        redirect('admin/books.php');
    }
    
    $book = $result->fetch_assoc();
}

$flash = getFlash();

include '../includes/header.php';
?>

<div class="container">
    <div class="mb-3">
        <a href="books.php" class="btn btn-secondary">← Kembali</a>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 style="margin: 0;"><?= $is_edit ? 'Edit Buku' : 'Tambah Buku Baru' ?></h3>
        </div>
        <div class="card-body">
            <?php if ($flash): ?>
                <div class="alert alert-<?= $flash['type'] ?>">
                    <?= $flash['message'] ?>
                </div>
            <?php endif; ?>

            <form action="book-actions.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="<?= $is_edit ? 'update' : 'create' ?>">
                <?php if ($is_edit): ?>
                    <input type="hidden" name="id" value="<?= $book['id'] ?>">
                <?php endif; ?>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label" for="judul">Judul Buku *</label>
                            <input type="text" class="form-control" id="judul" name="judul" 
                                   value="<?= $book['judul'] ?? '' ?>" required>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label" for="penulis">Penulis *</label>
                            <input type="text" class="form-control" id="penulis" name="penulis" 
                                   value="<?= $book['penulis'] ?? '' ?>" required>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label" for="penerbit">Penerbit</label>
                            <input type="text" class="form-control" id="penerbit" name="penerbit" 
                                   value="<?= $book['penerbit'] ?? '' ?>">
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label" for="tahun_terbit">Tahun Terbit</label>
                            <input type="number" class="form-control" id="tahun_terbit" name="tahun_terbit" 
                                   value="<?= $book['tahun_terbit'] ?? '' ?>" min="1900" max="<?= date('Y') ?>">
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label" for="kategori">Kategori</label>
                            <input type="text" class="form-control" id="kategori" name="kategori" 
                                   value="<?= $book['kategori'] ?? '' ?>">
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label" for="bahasa">Bahasa</label>
                            <input type="text" class="form-control" id="bahasa" name="bahasa" 
                                   value="<?= $book['bahasa'] ?? 'Indonesia' ?>">
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label" for="jumlah_halaman">Jumlah Halaman</label>
                            <input type="number" class="form-control" id="jumlah_halaman" name="jumlah_halaman" 
                                   value="<?= $book['jumlah_halaman'] ?? '' ?>" min="1">
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label" for="stok_total">Stok Total *</label>
                            <input type="number" class="form-control" id="stok_total" name="stok_total" 
                                   value="<?= $book['stok_total'] ?? '' ?>" min="0" required>
                        </div>
                    </div>

                    <div class="col-md-12">
                        <div class="form-group">
                            <label class="form-label" for="deskripsi">Deskripsi</label>
                            <textarea class="form-control" id="deskripsi" name="deskripsi" rows="4"><?= $book['deskripsi'] ?? '' ?></textarea>
                        </div>
                    </div>

                    <div class="col-md-12">
                        <div class="form-group">
                            <label class="form-label" for="cover_image">Cover Buku</label>
                            <input type="file" class="form-control" id="cover_image" name="cover_image" accept="image/*">
                            <small class="form-text">Format: JPG, PNG, GIF. Maksimal 2MB</small>
                            <?php if ($is_edit && $book['cover_image']): ?>
                                <div style="margin-top: 1rem;">
                                    <img src="<?= BASE_URL . $book['cover_image'] ?>" alt="Current cover" 
                                         style="max-width: 200px; border-radius: var(--radius-md);">
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div style="display: flex; gap: 1rem; justify-content: flex-end; margin-top: 2rem;">
                    <a href="books.php" class="btn btn-secondary">Batal</a>
                    <button type="submit" class="btn btn-primary">
                        <?= $is_edit ? 'Update Buku' : 'Tambah Buku' ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
