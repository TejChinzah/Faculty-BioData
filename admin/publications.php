<?php
require_once __DIR__ . '/../includes/config.php';
requireAdmin();
$pageTitle = 'Publications';
$breadcrumbs = [['label'=>'Admin','url'=>'dashboard.php'],['label'=>'Publications']];

if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM publications WHERE id=?")->execute([(int)$_GET['delete']]);
    header('Location: publications.php?msg=deleted'); exit;
}

$search = $_GET['q'] ?? '';
$page = max(1,(int)($_GET['page']??1));
$perPage = 20;
$where = $search ? "WHERE p.title LIKE ? OR p.authors LIKE ?" : "";
$params = $search ? ["%$search%","%$search%"] : [];

$total = $pdo->prepare("SELECT COUNT(*) FROM publications p $where");
$total->execute($params); $total = $total->fetchColumn();
$totalPages = ceil($total/$perPage);
$offset = ($page-1)*$perPage;

$stmt = $pdo->prepare("SELECT p.*, CONCAT(f.salutation,' ',f.first_name,' ',f.last_name) as fname, f.id as fid FROM publications p JOIN faculty f ON f.id=p.faculty_id $where ORDER BY p.year DESC, p.id DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$pubs = $stmt->fetchAll();
$msg = $_GET['msg'] ?? '';
?>
<?php include __DIR__ . '/admin-header.php'; ?>

<?php if ($msg): ?><div class="alert alert-success" data-auto-dismiss><i class="fas fa-check-circle"></i> Publication deleted.</div><?php endif; ?>

<div class="table-wrapper">
    <div class="table-header">
        <h3>All Publications (<?= $total ?>)</h3>
        <div class="table-actions">
            <div style="position:relative;">
                <i class="fas fa-search" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--text-muted);font-size:13px;"></i>
                <input type="text" id="tableSearch" placeholder="Search..." class="form-input" style="padding-left:36px;width:220px;padding-top:8px;padding-bottom:8px;font-size:13px;" value="<?= sanitize($search) ?>">
            </div>
        </div>
    </div>
    <?php if (empty($pubs)): ?>
    <div class="empty-state"><i class="fas fa-book"></i><h3>No publications found</h3></div>
    <?php else: ?>
    <table class="data-table">
        <thead><tr><th>Title</th><th>Type</th><th>Year</th><th>Faculty</th><th>Journal/Conference</th><th>DOI</th><th>Actions</th></tr></thead>
        <tbody>
            <?php foreach ($pubs as $p): ?>
            <tr>
                <td style="max-width:260px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;color:var(--text-primary);font-weight:500;" title="<?= sanitize($p['title']) ?>"><?= sanitize($p['title']) ?></td>
                <td><span class="tag" style="font-size:10px;"><?= sanitize($p['type']) ?></span></td>
                <td style="color:var(--green-primary);font-weight:700;"><?= $p['year'] ?></td>
                <td><a href="edit-faculty.php?id=<?= $p['fid'] ?>" style="color:var(--green-primary);font-size:12px;"><?= sanitize($p['fname']) ?></a></td>
                <td style="font-size:12px;color:var(--text-muted);max-width:180px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= sanitize($p['journal_conference']) ?></td>
                <td style="font-size:11px;color:var(--text-muted);"><?= $p['doi'] ? '<a href="https://doi.org/'.urlencode($p['doi']).'" target="_blank" style="color:var(--green-primary);">View</a>' : '–' ?></td>
                <td><div class="action-btns"><a href="edit-faculty.php?id=<?= $p['fid'] ?>" class="action-btn" title="Edit Faculty"><i class="fas fa-edit"></i></a><a href="publications.php?delete=<?= $p['id'] ?>" class="action-btn danger confirm-delete"><i class="fas fa-trash"></i></a></div></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php if ($totalPages > 1): ?>
    <div class="pagination">
        <?php if ($page > 1): ?><a href="?page=<?= $page-1 ?><?= $search?'&q='.urlencode($search):'' ?>" class="page-btn"><i class="fas fa-chevron-left"></i></a><?php endif; ?>
        <?php for ($i=max(1,$page-2); $i<=min($totalPages,$page+2); $i++): ?><a href="?page=<?= $i ?><?= $search?'&q='.urlencode($search):'' ?>" class="page-btn <?= $i===$page?'active':'' ?>"><?= $i ?></a><?php endfor; ?>
        <?php if ($page < $totalPages): ?><a href="?page=<?= $page+1 ?><?= $search?'&q='.urlencode($search):'' ?>" class="page-btn"><i class="fas fa-chevron-right"></i></a><?php endif; ?>
    </div>
    <?php endif; ?>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/admin-footer.php'; ?>
