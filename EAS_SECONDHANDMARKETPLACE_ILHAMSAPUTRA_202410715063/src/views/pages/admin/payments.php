<?php
// Lokasi: src/views/pages/admin/payments.php
// Verifikasi Pembayaran Admin
$page_title = 'Verifikasi Pembayaran';
$active_page = 'payments';

requireLogin();
requireAdmin();

global $koneksi;
require_once __DIR__ . '/../../../config/config.php';
require_once HELPER_PATH . 'db_helper.php';
require_once HELPER_PATH . 'sanitize_helper.php';
require_once HELPER_PATH . 'email_helper.php';

// Filter tab
$tab = isset($_GET['tab']) ? $_GET['tab'] : 'pending';
$allowed_tabs = ['pending', 'verified'];
if (!in_array($tab, $allowed_tabs)) {
    $tab = 'pending';
}

// Ambil data pembayaran sesuai filter
if ($tab === 'pending') {
    $payments = db_fetch_all(
        $koneksi,
        "SELECT p.*, u.name as buyer_name, o.total_amount, o.id as order_id
         FROM payments p
         JOIN orders o ON p.order_id = o.id
         JOIN users u ON o.buyer_id = u.id
         WHERE p.status = 'pending'
         ORDER BY p.id DESC"
    );
} else {
    $payments = db_fetch_all(
        $koneksi,
        "SELECT p.*, u.name as buyer_name, o.total_amount, o.id as order_id
         FROM payments p
         JOIN orders o ON p.order_id = o.id
         JOIN users u ON o.buyer_id = u.id
         WHERE p.status = 'verified'
         ORDER BY p.id DESC
         LIMIT 50"
    );
}

// Proses verifikasi
if (isset($_GET['verify']) && is_numeric($_GET['verify'])) {
    $payment_id = (int)$_GET['verify'];
    
    if (!isset($_GET['csrf_token']) || !validateCSRFToken($_GET['csrf_token'])) {
        setFlash('error', 'Token keamanan tidak valid.');
        header('Location: index.php?page=admin/payments');
        exit;
    }
    
    require_once $_SERVER['DOCUMENT_ROOT'] . '/EAS_SECONDHANDMARKETPLACE_ILHAMSAPUTRA_202410715063/src/controllers/AdminController.php';
    $adminCtrl = new AdminController();
    $result = $adminCtrl->actionVerifyPayment($payment_id);
    
    if ($result) {
        setFlash('success', 'Pembayaran berhasil diverifikasi!');
    } else {
        setFlash('error', 'Gagal memverifikasi pembayaran.');
    }
    header('Location: index.php?page=admin/payments');
    exit;
}

// Proses reject
if (isset($_GET['reject']) && is_numeric($_GET['reject'])) {
    $payment_id = (int)$_GET['reject'];
    
    if (!isset($_GET['csrf_token']) || !validateCSRFToken($_GET['csrf_token'])) {
        setFlash('error', 'Token keamanan tidak valid.');
        header('Location: index.php?page=admin/payments');
        exit;
    }
    
    require_once $_SERVER['DOCUMENT_ROOT'] . '/EAS_SECONDHANDMARKETPLACE_ILHAMSAPUTRA_202410715063/src/controllers/AdminController.php';
    $adminCtrl = new AdminController();
    $result = $adminCtrl->actionRejectPayment($payment_id);
    
    if ($result) {
        setFlash('success', 'Pembayaran ditolak.');
    } else {
        setFlash('error', 'Gagal menolak pembayaran.');
    }
    header('Location: index.php?page=admin/payments');
    exit;
}
?>
<div class="admin-payments">
    <div class="page-header">
        <h1><i class="fas fa-credit-card"></i> Verifikasi Pembayaran</h1>
    </div>

    <!-- FILTER TABS -->
    <div class="filter-tabs">
        <a href="index.php?page=admin/payments&tab=pending" 
           class="tab <?php echo $tab === 'pending' ? 'active' : ''; ?>">
            Pending
            <?php 
            $pending_count = db_fetch_one($koneksi, "SELECT COUNT(*) as total FROM payments WHERE status = 'pending'");
            if ($pending_count && $pending_count['total'] > 0) : ?>
            <span class="badge-tab"><?php echo $pending_count['total']; ?></span>
            <?php endif; ?>
        </a>
        <a href="index.php?page=admin/payments&tab=verified" 
           class="tab <?php echo $tab === 'verified' ? 'active' : ''; ?>">
            Sudah Diverifikasi
        </a>
    </div>

    <!-- TABLE -->
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Pembeli</th>
                    <th>Total</th>
                    <th>Metode</th>
                    <th>Tanggal Upload</th>
                    <th>Bukti</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($payments) > 0) : ?>
                    <?php foreach ($payments as $p) : ?>
                    <tr>
                        <td><strong>#<?php echo $p['order_id']; ?></strong></td>
                        <td><?php echo safeEcho($p['buyer_name']); ?></td>
                        <td>Rp <?php echo number_format($p['total_amount'], 0, ',', '.'); ?></td>
                        <td><?php echo strtoupper($p['payment_method'] ?? 'Transfer'); ?></td>
                        <td><?php echo date('d M Y H:i', strtotime($p['created_at'])); ?></td>
                        <td>
                            <?php if (!empty($p['payment_proof'])) : ?>
                                <button class="btn btn-secondary btn-sm btn-view-proof" 
                                        data-proof="/EAS_SECONDHANDMARKETPLACE_ILHAMSAPUTRA_202410715063/uploads/payments/<?php echo $p['payment_proof']; ?>"
                                        onclick="openModal(this)">
                                    <i class="fas fa-image"></i> Lihat
                                </button>
                            <?php else : ?>
                                <span class="text-muted">Tidak ada</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($p['status'] === 'pending') : ?>
                                <div class="action-buttons">
                                    <a href="index.php?page=admin/payments&verify=<?php echo $p['id']; ?>&csrf_token=<?php echo generateCSRFToken(); ?>" 
                                       class="btn btn-success btn-sm btn-verify"
                                       onclick="return confirm('Verifikasi pembayaran ini?')">
                                        <i class="fas fa-check"></i> Approve
                                    </a>
                                    <a href="index.php?page=admin/payments&reject=<?php echo $p['id']; ?>&csrf_token=<?php echo generateCSRFToken(); ?>" 
                                       class="btn btn-danger btn-sm btn-reject"
                                       onclick="return confirm('Tolak pembayaran ini?')">
                                        <i class="fas fa-times"></i> Reject
                                    </a>
                                </div>
                            <?php else : ?>
                                <span class="status-verified"><i class="fas fa-check-circle"></i> Diverifikasi</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else : ?>
                    <tr>
                        <td colspan="7" class="empty-row">
                            <?php echo $tab === 'pending' ? 'Tidak ada pembayaran pending.' : 'Belum ada pembayaran yang diverifikasi.'; ?>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- 🔥 MODAL PREVIEW BUKTI BAYAR -->
<div class="modal" id="proofModal" style="display:none;">
    <div class="modal-overlay" onclick="closeModal()"></div>
    <div class="modal-content modal-image">
        <div class="modal-header">
            <h3><i class="fas fa-receipt"></i> Bukti Pembayaran</h3>
            <button type="button" class="modal-close" onclick="closeModal()">×</button>
        </div>
        <div class="modal-body">
            <img id="proofImage" src="" alt="Bukti Pembayaran">
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="closeModal()">Tutup</button>
            <a id="downloadLink" href="#" download="bukti_pembayaran.jpg" class="btn btn-primary">
                <i class="fas fa-download"></i> Download
            </a>
        </div>
    </div>
</div>

<script>
// 🔥 FUNGSI MODAL
function openModal(button) {
    const proofUrl = button.getAttribute('data-proof');
    const modal = document.getElementById('proofModal');
    const image = document.getElementById('proofImage');
    const downloadLink = document.getElementById('downloadLink');
    
    image.src = proofUrl;
    downloadLink.href = proofUrl;
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function closeModal() {
    const modal = document.getElementById('proofModal');
    modal.style.display = 'none';
    document.body.style.overflow = 'auto';
}

// Tutup modal jika klik di luar
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal-overlay')) {
        closeModal();
    }
});

// Tutup modal dengan tombol ESC
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeModal();
    }
});
</script>

<style>
.admin-payments {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
}

.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.page-header h1 {
    font-size: 28px;
    color: var(--white);
    margin: 0;
}

.page-header h1 i {
    color: var(--gold);
}

.filter-tabs {
    display: flex;
    gap: 5px;
    margin-bottom: 20px;
    background: var(--black-light);
    padding: 5px;
    border-radius: var(--radius);
    border: 1px solid var(--grey-dark);
    flex-wrap: wrap;
}

.tab {
    padding: 8px 20px;
    border-radius: 8px;
    color: var(--grey-light);
    text-decoration: none;
    font-size: 14px;
    font-weight: 500;
    transition: var(--transition);
    display: flex;
    align-items: center;
    gap: 8px;
}

.tab:hover {
    color: var(--white);
    background: rgba(255,255,255,0.05);
}

.tab.active {
    background: var(--gold);
    color: var(--black);
}

.badge-tab {
    background: #ff4757;
    color: #fff;
    font-size: 11px;
    font-weight: 700;
    padding: 1px 8px;
    border-radius: 50%;
}

.table-container {
    overflow-x: auto;
    border-radius: var(--radius);
    border: 1px solid var(--grey-dark);
    background: var(--black-light);
}

table {
    width: 100%;
    border-collapse: collapse;
    font-size: 14px;
}

table th {
    background: var(--black);
    color: var(--gold);
    padding: 14px 18px;
    text-align: left;
    font-weight: 600;
    border-bottom: 2px solid var(--gold);
}

table td {
    padding: 12px 18px;
    border-bottom: 1px solid var(--grey-dark);
    color: var(--grey-light);
}

table tr:hover td {
    background: rgba(255, 215, 0, 0.03);
}

.empty-row {
    text-align: center;
    color: var(--grey);
    padding: 30px !important;
}

.text-muted {
    color: var(--grey);
    font-size: 13px;
}

.action-buttons {
    display: flex;
    gap: 5px;
    flex-wrap: wrap;
}

.btn-verify {
    background: #2ed573;
    color: #fff;
    border: none;
    padding: 4px 12px;
    border-radius: 4px;
    font-size: 12px;
    text-decoration: none;
    transition: var(--transition);
}

.btn-verify:hover {
    background: #7bed9f;
    color: var(--black);
}

.btn-reject {
    background: #ff4757;
    color: #fff;
    border: none;
    padding: 4px 12px;
    border-radius: 4px;
    font-size: 12px;
    text-decoration: none;
    transition: var(--transition);
}

.btn-reject:hover {
    background: #ff6b81;
}

.btn-view-proof {
    background: transparent;
    border: 1px solid var(--gold);
    color: var(--gold);
    padding: 3px 10px;
    border-radius: 4px;
    font-size: 12px;
    cursor: pointer;
    transition: var(--transition);
}

.btn-view-proof:hover {
    background: var(--gold);
    color: var(--black);
}

.status-verified {
    color: #2ed573;
    font-size: 13px;
    display: flex;
    align-items: center;
    gap: 5px;
}

/* ============================================
   MODAL
   ============================================ */
.modal {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 9999;
}

.modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0,0,0,0.85);
    z-index: 9998;
}

.modal-content {
    background: var(--black-light);
    border-radius: var(--radius);
    width: 100%;
    max-width: 700px;
    max-height: 90vh;
    border: 1px solid rgba(255, 215, 0, 0.15);
    z-index: 10000;
    position: relative;
    display: flex;
    flex-direction: column;
    overflow: hidden;
}

.modal-image .modal-body {
    padding: 20px;
    display: flex;
    justify-content: center;
    align-items: center;
    overflow: auto;
    flex: 1;
    min-height: 300px;
}

.modal-image .modal-body img {
    max-width: 100%;
    max-height: 60vh;
    border-radius: 8px;
    border: 1px solid var(--grey-dark);
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 16px 24px;
    border-bottom: 1px solid var(--grey-dark);
    flex-shrink: 0;
}

.modal-header h3 {
    color: var(--white);
    margin: 0;
    font-size: 18px;
}

.modal-header h3 i {
    color: var(--gold);
    margin-right: 10px;
}

.modal-close {
    background: none;
    border: none;
    color: var(--grey);
    font-size: 28px;
    cursor: pointer;
    transition: var(--transition);
    padding: 0 8px;
}

.modal-close:hover {
    color: #ff4757;
}

.modal-footer {
    display: flex;
    gap: 10px;
    justify-content: flex-end;
    padding: 16px 24px;
    border-top: 1px solid var(--grey-dark);
    flex-shrink: 0;
}

.modal-footer .btn {
    padding: 8px 20px;
    font-size: 13px;
}

@media (max-width: 768px) {
    .page-header h1 {
        font-size: 22px;
    }
    
    .tab {
        padding: 6px 14px;
        font-size: 12px;
    }
    
    table {
        font-size: 12px;
    }
    
    table th, table td {
        padding: 8px 10px;
    }
    
    .action-buttons {
        flex-direction: column;
        gap: 3px;
    }
    
    .modal-content {
        max-width: 95%;
        max-height: 95vh;
    }
    
    .modal-image .modal-body {
        min-height: 200px;
        padding: 10px;
    }
    
    .modal-image .modal-body img {
        max-height: 50vh;
    }
}
</style>