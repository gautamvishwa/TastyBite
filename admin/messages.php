<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$pageTitle = 'Contact Messages';
$active    = 'messages';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_csrf();

    $action  = post('action');
    $id      = safe_int(post('id'), 0);
    $message = $id > 0 ? db_one('SELECT * FROM contact_messages WHERE id = ? LIMIT 1', [$id]) : null;

    if (!$message) {
        set_flash('error', 'Message not found.');
    } elseif ($action === 'mark_read') {
        db_exec("UPDATE contact_messages SET status = 'read' WHERE id = ?", [$id]);
        set_flash('success', 'Message marked as read.');
    } elseif ($action === 'mark_unread') {
        db_exec("UPDATE contact_messages SET status = 'unread' WHERE id = ?", [$id]);
        set_flash('success', 'Message marked as unread.');
    } elseif ($action === 'delete') {
        db_exec('DELETE FROM contact_messages WHERE id = ?', [$id]);
        set_flash('success', 'Message deleted.');
    } else {
        set_flash('error', 'Invalid message action.');
    }

    redirect('admin/messages.php');
}

$search = query_param('search');
$status = query_param('status');

$where  = ['1=1'];
$params = [];
if ($search !== '') {
    $where[]  = '(name LIKE ? OR email LIKE ? OR subject LIKE ? OR message LIKE ?)';
    $like     = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
if (in_array($status, ['unread', 'read'], true)) {
    $where[]  = 'status = ?';
    $params[] = $status;
}

$messages = db_all(
    'SELECT * FROM contact_messages WHERE ' . implode(' AND ', $where) . ' ORDER BY id DESC',
    $params
);
$unreadCount = (int) db_value("SELECT COUNT(*) FROM contact_messages WHERE status = 'unread'");

require_once __DIR__ . '/includes/header.php';
?>

<div class="admin-page-head">
    <div><h2>Contact Messages</h2><p>Read and manage messages submitted through the contact form.</p></div>
    <span class="badge bg-warning text-dark fs-6"><?= $unreadCount ?> unread</span>
</div>

<div class="admin-card">
    <form class="filter-bar" method="get" action="<?= e(app_url('admin/messages.php')) ?>">
        <div class="form-group">
            <label class="form-label" for="search">Search Messages</label>
            <input type="search" name="search" id="search" class="form-control" value="<?= e($search) ?>" placeholder="Name, email, subject or message">
        </div>
        <div class="form-group">
            <label class="form-label" for="status">Status</label>
            <select name="status" id="status" class="form-select" data-auto-submit>
                <option value="">All messages</option>
                <option value="unread" <?= ($status === 'unread') ? 'selected' : '' ?>>Unread</option>
                <option value="read" <?= ($status === 'read') ? 'selected' : '' ?>>Read</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Filter</button>
        <?php if ($search !== '' || $status !== ''): ?><a href="<?= e(app_url('admin/messages.php')) ?>" class="btn btn-outline-secondary">Clear</a><?php endif; ?>
    </form>

    <div class="table-responsive">
        <?php if (!$messages): ?>
            <div class="admin-empty"><i class="bi bi-envelope"></i>No contact messages found.</div>
        <?php else: ?>
            <table class="table align-middle" data-table-search="#messagesTable">
                <thead><tr><th>From</th><th>Subject</th><th>Date</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                <tbody id="messagesTable">
                    <?php foreach ($messages as $message): ?>
                        <tr>
                            <td>
                                <strong><?= e($message['name']) ?></strong>
                                <div class="small text-muted"><?= e($message['email']) ?></div>
                            </td>
                            <td>
                                <strong><?= e($message['subject']) ?></strong>
                                <div class="small text-muted"><?= e(mb_substr($message['message'], 0, 60)) ?><?= mb_strlen($message['message']) > 60 ? '...' : '' ?></div>
                            </td>
                            <td class="small text-muted"><?= e(date_label($message['created_at'], true)) ?></td>
                            <td><?= status_badge(ucfirst($message['status'])) ?></td>
                            <td>
                                <div class="table-actions justify-content-end">
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#messageModal<?= (int) $message['id'] ?>" title="View message"><i class="bi bi-eye"></i></button>
                                    <?php if ($message['status'] === 'unread'): ?>
                                        <form method="post" action="<?= e(app_url('admin/messages.php')) ?>">
                                            <?php csrf_field(); ?>
                                            <input type="hidden" name="action" value="mark_read">
                                            <input type="hidden" name="id" value="<?= (int) $message['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-success" title="Mark as read"><i class="bi bi-check2"></i></button>
                                        </form>
                                    <?php else: ?>
                                        <form method="post" action="<?= e(app_url('admin/messages.php')) ?>">
                                            <?php csrf_field(); ?>
                                            <input type="hidden" name="action" value="mark_unread">
                                            <input type="hidden" name="id" value="<?= (int) $message['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-secondary" title="Mark as unread"><i class="bi bi-envelope"></i></button>
                                        </form>
                                    <?php endif; ?>
                                    <form method="post" action="<?= e(app_url('admin/messages.php')) ?>" data-confirm="Delete this message permanently?">
                                        <?php csrf_field(); ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $message['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash3"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<?php foreach ($messages as $message): ?>
    <div class="modal fade" id="messageModal<?= (int) $message['id'] ?>" tabindex="-1" aria-labelledby="messageModalLabel<?= (int) $message['id'] ?>" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="messageModalLabel<?= (int) $message['id'] ?>"><?= e($message['subject']) ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-2"><strong>From:</strong> <?= e($message['name']) ?> &lt;<?= e($message['email']) ?>&gt;</p>
                    <p class="text-muted small"><?= e(date_label($message['created_at'], true)) ?></p>
                    <hr>
                    <p class="mb-0" style="white-space:pre-line"><?= e($message['message']) ?></p>
                </div>
                <div class="modal-footer">
                    <a href="mailto:<?= e($message['email']) ?>" class="btn btn-primary btn-sm"><i class="bi bi-reply me-1"></i>Reply by Email</a>
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
