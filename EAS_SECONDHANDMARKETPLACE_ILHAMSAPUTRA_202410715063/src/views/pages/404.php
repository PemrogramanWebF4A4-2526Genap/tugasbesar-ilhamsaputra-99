<?php
// Lokasi: src/views/pages/404.php
// Halaman 404 - Page Not Found
$page_title = 'Halaman Tidak Ditemukan';
?>
<div class="error-container">
    <div class="error-content">
        <div class="error-icon">
            <i class="fas fa-map-signs"></i>
        </div>
        <h1>404</h1>
        <h2>Halaman Tidak Ditemukan</h2>
        <p>Maaf, halaman yang Anda cari tidak tersedia atau telah dipindahkan.</p>
        <a href="index.php?page=home" class="btn btn-primary">
            <i class="fas fa-arrow-left"></i> Kembali ke Beranda
        </a>
    </div>
</div>

<style>
.error-container {
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 60vh;
    padding: 40px 20px;
}

.error-content {
    text-align: center;
    max-width: 500px;
}

.error-icon {
    font-size: 80px;
    color: var(--gold);
    margin-bottom: 20px;
}

.error-content h1 {
    font-size: 72px;
    font-weight: 800;
    color: var(--gold);
    margin: 0;
    line-height: 1;
}

.error-content h2 {
    font-size: 24px;
    color: var(--white);
    margin: 10px 0;
}

.error-content p {
    color: var(--grey);
    margin-bottom: 30px;
}
</style>