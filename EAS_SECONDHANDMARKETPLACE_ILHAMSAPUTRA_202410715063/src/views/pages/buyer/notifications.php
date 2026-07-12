<?php
// Lokasi: src/views/pages/buyer/notifications.php
$page_title = 'Notifikasi';
$active_page = 'notifications';

requireLogin();
requireBuyer();

global $koneksi;
require_once __DIR__ . '/../../../config/config.php';
require_once HELPER_PATH . 'db_helper.php';
require_once HELPER_PATH . 'sanitize_helper.php';

$user_id = getUserId();

// Tandai sudah dibaca
db_execute($koneksi, "UPDATE notifications SET is_read = 1 WHERE user_id = ?", [$user_id], 'i');

$notifs = db_fetch_all(
    $koneksi,
    "SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC",
    [$user_id],
    'i'
);
?>
<div class="notifications-container">
    <h1 class="notifications-title"><i class="fas fa-bell"></i> Notifikasi Saya</h1>

    <?php if (count($notifs) > 0) : ?>
        <div class="notifications-list">
            <?php foreach ($notifs as $n) : ?>
            <div class="notification-item <?php echo $n['is_read'] ? 'read' : 'unread'; ?>">
                <div class="notification-icon">
                    <i class="fas fa-envelope"></i>
                </div>
                <div class="notification-content">
                    <p><?php echo safeEcho($n['message']); ?></p>
                    <span class="notification-time"><?php echo date('d M Y H:i', strtotime($n['created_at'])); ?></span>
                </div>
                <?php if (!$n['is_read']) : ?>
                <span class="notification-badge">Baru</span>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    <?php else : ?>
        <div class="notifications-empty">
            <i class="fas fa-bell-slash"></i>
            <h2>Belum Ada Notifikasi</h2>
            <p>Anda akan menerima notifikasi saat ada aktivitas baru.</p>
        </div>
    <?php endif; ?>
</div>

<style>
.notifications-container {
    max-width: 700px; margin: 0 auto; padding: 0 20px;
}
.notifications-title {
    font-size: 28px; color: var(--white); margin-bottom: 30px;
    border-bottom: 2px solid var(--gold); padding-bottom: 15px;
}
.notifications-title i { color: var(--gold); }
.notifications-list { display: flex; flex-direction: column; gap: 12px; }
.notification-item {
    display: flex; align-items: center; gap: 15px;
    background: var(--black-light); padding: 16px 20px;
    border-radius: var(--radius); border: 1px solid rgba(255, 215, 0, 0.05);
    transition: var(--transition);
}
.notification-item:hover { border-color: rgba(255, 215, 0, 0.15); }
.notification-item.unread {
    border-left: 4px solid var(--gold);
    background: rgba(255, 215, 0, 0.03);
}
.notification-icon {
    width: 40px; height: 40px; background: var(--black);
    border-radius: 50%; display: flex; align-items: center;
    justify-content: center; flex-shrink: 0;
}
.notification-icon i { color: var(--gold); font-size: 18px; }
.notification-content { flex: 1; }
.notification-content p {
    color: var(--grey-light); font-size: 14px; margin: 0;
    line-height: 1.5;
}
.notification-time {
    color: var(--grey); font-size: 12px; display: block; margin-top: 4px;
}
.notification-badge {
    background: var(--gold); color: var(--black);
    font-size: 10px; font-weight: 700; padding: 2px 10px;
    border-radius: 20px; flex-shrink: 0;
}
.notifications-empty {
    text-align: center; padding: 80px 20px; color: var(--grey);
}
.notifications-empty i { font-size: 60px; color: var(--grey-dark); margin-bottom: 20px; }
.notifications-empty h2 { color: var(--white); margin-bottom: 10px; }
@media (max-width: 480px) {
    .notification-item { flex-wrap: wrap; gap: 10px; }
    .notification-badge { margin-left: auto; }
}
</style>