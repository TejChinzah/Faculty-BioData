<?php
require_once __DIR__ . '/../includes/config.php';
requireAdmin();
$pageTitle = 'Projects';
$breadcrumbs = [['label'=>'Admin','url'=>'dashboard.php'],['label'=>'Projects']];

if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM projects WHERE id=?")->execute([(int)$_GET['delete']]);
    header('Location: projects.php?msg=deleted'); exit;
}

$search = $_GET['q'] ?? '';
$statusFilter = $_GET['status'] ?? '';
$where = ['1=1']; $params = [];
if ($search) { $where[] = "pr.title LIKE ?"; $params[] = "%$search%"; }
if ($statusFilter) { $where[] = "pr.status = ?"; $params[] = $statusFilter; }
$whereStr = implode(' AND ', $where);

$projects = $pdo->prepare("SELECT pr.*, CONCAT(f.salutation,' ',f.first_name,' ',f.last_name) as fname, f.id as fid, d.code as dept FROM projects pr JOIN faculty f ON f.id=pr.faculty_id LEFT JOIN departments d ON d.id=f.department_id WHERE $whereStr ORDER BY pr.status, pr.start_date DESC");
$projects->execute($params);
$projects = $projects->fetchAll();
$msg = $_GET['msg'] ?? '';
?>
<?php include __DIR__ . '/admin-header.php'; ?>

<?php if ($msg): ?><div class="alert alert-success" data-auto-dismiss><i class="fas fa-check-circle"></i> Project deleted.</div><?php endif; ?>

<div class="table-wrapper">
    <div class="table-header">
        <h3>All Projects (<?= count($projects) ?>)</h3>
        <div class="table-actions">
            <input type="text" id="tableSearch" placeholder="Search..." class="form-input" style="width:180px;padding:8px 12px;font-size:13px;" value="<?= sanitize($search) ?>">
            <select class="form-select" style="padding:8px 32px 8px 12px;font-size:13px;" onchange="window.location='projects.php?status='+this.value">
                <option value="">All Status</option>
                <?php foreach (['Ongoing','Completed','Submitted','Approved'] as $s): ?>
                <option value="<?= $s ?>" <?= $statusFilter===$s?'selected':'' ?>><?= $s ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <?php if (empty($projects)): ?>
    <div class="empty-state"><i class="fas fa-project-diagram"></i><h3>No projects found</h3></div>
    <?php else: ?>
    <table class="data-table">
        <thead><tr><th>Project Title</th><th>Faculty</th><th>Dept</th><th>Agency</th><th>Role</th><th>Amount</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
            <?php foreach ($projects as $p): ?>
            <?php $statusColors = ['Ongoing'=>'status-active','Completed'=>'status-retired','Submitted'=>'status-leave','Approved'=>'status-active']; ?>
            <tr>
                <td style="max-width:220px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;color:var(--text-primary);font-weight:500;" title="<?= sanitize($p['title']) ?>"><?= sanitize($p['title']) ?></td>
                <td><a href="edit-faculty.php?id=<?= $p['fid'] ?>" style="color:var(--green-primary);font-size:12px;"><?= sanitize($p['fname']) ?></a></td>
                <td style="color:var(--text-muted);font-size:12px;"><?= sanitize($p['dept']??'–') ?></td>
                <td style="font-size:12px;color:var(--text-secondary);"><?= sanitize($p['funding_agency']??'–') ?></td>
                <td style="font-size:11px;color:var(--text-muted);"><?= sanitize($p['role']) ?></td>
                <td style="color:var(--green-primary);font-size:13px;"><?= $p['amount'] ? '₹'.number_format($p['amount']) : '–' ?></td>
                <td><span class="status-badge <?= $statusColors[$p['status']]??'status-active' ?>"><?= sanitize($p['status']) ?></span></td>
                <td><div class="action-btns"><a href="edit-faculty.php?id=<?= $p['fid'] ?>" class="action-btn" title="Edit Faculty"><i class="fas fa-edit"></i></a><a href="projects.php?delete=<?= $p['id'] ?>" class="action-btn danger confirm-delete"><i class="fas fa-trash"></i></a></div></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/admin-footer.php'; ?>
