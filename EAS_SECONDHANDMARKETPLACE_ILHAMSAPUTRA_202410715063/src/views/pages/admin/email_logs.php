<?php
// Lokasi: src/views/pages/admin/email_logs.php
// Halaman Log Email Automation (Bukti Demo)
$page_title = 'Log Email Otomatis';
$active_page = 'email_logs';

requireLogin();
requireAdmin();

global $koneksi;
require_once __DIR__ . '/../../../config/config.php';
require_once HELPER_PATH . 'db_helper.php';
require_once HELPER_PATH . 'sanitize_helper.php';
require_once HELPER_PATH . 'email_helper.php';

// Filter trigger
$trigger_filter = isset($_GET['trigger']) ? $_GET['trigger'] : 'all';

// Ambil log email
$email_logs = getEmailLogs($koneksi, 100, $trigger_filter);
$triggers = getTriggerEvents($koneksi);

// Trigger labels
$trigger_labels = [
    'register' => 'Registrasi',
    'order_created' => 'Order Dibuat',
    'payment_verified' => 'Pembayaran Diverifikasi',
    'order_shipped' => 'Order Dikirim',
    'order_completed' => 'Order Selesai'
];
?>
<div class="admin-email-logs">
    <div class="page-header">
        <h1><i class="fas fa-envelope"></i> Log Email Otomatis</h1>
        <span class="log-count">Total: <?php echo count($email_logs); ?> email</span>
    </div>

    <!-- FILTER -->
    <div class="filter-section">
        <form method="GET" action="index.php" class="filter-form">
            <input type="hidden" name="page" value="admin/email_logs">
            <div class="filter-group">
                <label>Trigger Event:</label>
                <select name="trigger" onchange="this.form.submit()">
                    <option value="all" <?php echo $trigger_filter === 'all' ? 'selected' : ''; ?>>Semua</option>
                    <?php foreach ($triggers as $trigger) : 
                        $label = $trigger_labels[$trigger] ?? ucfirst($trigger);
                    ?>
                    <option value="<?php echo $trigger; ?>" <?php echo $trigger_filter === $trigger ? 'selected' : ''; ?>>
                        <?php echo $label; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group">
                <span class="info-text">Email akan tercatat di tabel ini sebagai bukti automation berjalan</span>
            </div>
        </form>
    </div>

    <!-- TABLE -->
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th style="width:150px;">Waktu</th>
                    <th>Kepada</th>
                    <th>Email</th>
                    <th>Subject</th>
                    <th>Trigger</th>
                    <th style="width:80px;">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($email_logs) > 0) : ?>
                    <?php foreach ($email_logs as $log) : 
                        $trigger_label = $trigger_labels[$log['trigger_event']] ?? ucfirst($log['trigger_event']);
                    ?>
                    <tr>
                        <td><?php echo date('d M Y H:i', strtotime($log['created_at'])); ?></td>
                        <td><?php echo safeEcho($log['to_name']); ?></td>
                        <td><?php echo safeEcho($log['to_email']); ?></td>
                        <td>
                            <span class="subject-text" title="<?php echo safeEcho($log['subject']); ?>">
                                <?php echo safeEcho($log['subject']); ?>
                            </span>
                        </td>
                        <td>
                            <span class="trigger-badge trigger-<?php echo $log['trigger_event']; ?>">
                                <?php echo $trigger_label; ?>
                            </span>
                        </td>
                        <td>
                            <span class="status-badge status-<?php echo $log['status']; ?>">
                                <?php echo $log['status'] === 'sent' ? '✅ Terkirim' : '❌ Gagal'; ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else : ?>
                    <tr>
                        <td colspan="6" class="empty-row">Belum ada log email.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- INFO -->
    <div class="info-box">
        <h4><i class="fas fa-info-circle"></i> Tentang Log Email</h4>
        <p>Email dicatat ke database sebagai <strong>simulasi pengiriman email</strong> untuk keperluan demo.</p>
        <p>Trigger Event:</p>
        <ul>
            <li><strong>Registrasi</strong> - Saat user mendaftar</li>
            <li><strong>Order Dibuat</strong> - Saat checkout berhasil</li>
            <li><strong>Pembayaran Diverifikasi</strong> - Saat admin verifikasi pembayaran</li>
            <li><strong>Order Dikirim</strong> - Saat seller konfirmasi kirim</li>
            <li><strong>Order Selesai</strong> - Saat buyer konfirmasi terima</li>
        </ul>
        <p class="note">* Email tidak benar-benar dikirim, hanya dicatat sebagai bukti sistem automation berjalan.</p>
    </div>
</div>

<style>
.admin-email-logs {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
}

.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    flex-wrap: wrap;
    gap: 10px;
}

.page-header h1 {
    font-size: 28px;
    color: var(--white);
    margin: 0;
}

.page-header h1 i {
    color: var(--gold);
}

.log-count {
    color: var(--grey);
    font-size: 14px;
}

.filter-section {
    background: var(--black-light);
    padding: 15px 20px;
    border-radius: var(--radius);
    margin-bottom: 20px;
    border: 1px solid rgba(255, 215, 0, 0.08);
}

.filter-form {
    display: flex;
    gap: 20px;
    align-items: center;
    flex-wrap: wrap;
}

.filter-group {
    display: flex;
    align-items: center;
    gap: 10px;
}

.filter-group label {
    color: var(--grey-light);
    font-size: 14px;
    font-weight: 600;
}

.filter-group select {
    padding: 8px 14px;
    border-radius: 8px;
    border: 1px solid var(--grey-dark);
    background: var(--black);
    color: var(--white);
    font-family: 'Poppins', sans-serif;
    cursor: pointer;
}

.info-text {
    color: var(--grey);
    font-size: 13px;
    font-style: italic;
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

.subject-text {
    max-width: 250px;
    display: inline-block;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.trigger-badge {
    padding: 3px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
}

.trigger-register {
    background: #3498db;
    color: #fff;
}
.trigger-order_created {
    background: #9b59b6;
    color: #fff;
}
.trigger-payment_verified {
    background: #2ed573;
    color: #fff;
}
.trigger-order_shipped {
    background: #f39c12;
    color: #fff;
}
.trigger-order_completed {
    background: #1abc9c;
    color: #fff;
}

.status-badge {
    padding: 3px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
}

.status-sent {
    background: rgba(46, 213, 115, 0.15);
    color: #2ed573;
}

.status-failed {
    background: rgba(255, 71, 87, 0.15);
    color: #ff4757;
}

.empty-row {
    text-align: center;
    color: var(--grey);
    padding: 30px !important;
}

.info-box {
    background: var(--black-light);
    padding: 20px 24px;
    border-radius: var(--radius);
    margin-top: 20px;
    border: 1px solid rgba(255, 215, 0, 0.08);
}

.info-box h4 {
    color: var(--gold);
    margin: 0 0 10px;
}

.info-box p {
    color: var(--grey-light);
    font-size: 14px;
    margin: 5px 0;
}

.info-box ul {
    color: var(--grey-light);
    font-size: 13px;
    padding-left: 20px;
    margin: 8px 0;
}

.info-box ul li {
    margin: 3px 0;
}

.info-box .note {
    color: var(--grey);
    font-style: italic;
    font-size: 12px;
    margin-top: 10px;
}

@media (max-width: 768px) {
    .page-header h1 {
        font-size: 22px;
    }
    
    .filter-form {
        flex-direction: column;
        align-items: stretch;
    }
    
    .table-container {
        overflow-x: auto;
    }
    
    table {
        font-size: 13px;
    }
    
    table th, table td {
        padding: 10px 12px;
    }
}
</style>