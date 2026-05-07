<?php
require_once __DIR__ . '/../includes/config.php';
requireAdmin();
$pageTitle = 'Faculty Members';
$breadcrumbs = [['label'=>'Admin','url'=>'dashboard.php'],['label'=>'Faculty']];

// Handle delete
if (isset($_GET['delete'])) {
    $did = (int)$_GET['delete'];
    $f = $pdo->prepare("SELECT photo FROM faculty WHERE id = ?");
    $f->execute([$did]);
    $row = $f->fetch();
    if ($row && $row['photo'] && file_exists(UPLOAD_PATH . $row['photo'])) {
        unlink(UPLOAD_PATH . $row['photo']);
    }
    $pdo->prepare("DELETE FROM faculty WHERE id = ?")->execute([$did]);
    header('Location: faculty.php?msg=deleted');
    exit;
}

$search = $_GET['q'] ?? '';
$deptFilter = $_GET['dept'] ?? '';
$statusFilter = $_GET['status'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;

$where = ['1=1'];
$params = [];
if ($search) { $where[] = "(CONCAT(f.first_name,' ',f.last_name) LIKE ? OR f.email LIKE ? OR f.faculty_id LIKE ?)"; $s="%$search%"; $params=array_merge($params,[$s,$s,$s]); }
if ($deptFilter) { $where[] = "d.code = ?"; $params[] = $deptFilter; }
if ($statusFilter) { $where[] = "f.status = ?"; $params[] = $statusFilter; }
$whereStr = implode(' AND ', $where);

$total = $pdo->prepare("SELECT COUNT(DISTINCT f.id) FROM faculty f LEFT JOIN departments d ON d.id = f.department_id WHERE $whereStr");
$total->execute($params);
$total = $total->fetchColumn();
$totalPages = ceil($total / $perPage);
$offset = ($page-1)*$perPage;

$stmt = $pdo->prepare("
    SELECT f.*, d.name as dept_name, d.code as dept_code
    FROM faculty f LEFT JOIN departments d ON d.id=f.department_id
    WHERE $whereStr ORDER BY f.last_name, f.first_name LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$faculty = $stmt->fetchAll();

$depts = $pdo->query("SELECT code, name FROM departments ORDER BY name")->fetchAll();
$msg = $_GET['msg'] ?? '';
?>
<?php include __DIR__ . '/admin-header.php'; ?>

<?php if ($msg === 'deleted'): ?>
<div class="alert alert-success" data-auto-dismiss><i class="fas fa-check-circle"></i> Faculty member deleted successfully.</div>
<?php elseif ($msg === 'saved'): ?>
<div class="alert alert-success" data-auto-dismiss><i class="fas fa-check-circle"></i> Faculty member saved successfully.</div>
<?php endif; ?>

<div class="table-wrapper">
    <div class="table-header">
        <h3>All Faculty Members <span style="color:var(--text-muted); font-weight:400; font-size:14px;">(<?= $total ?>)</span></h3>
        <div class="table-actions">
            <div style="position:relative;">
                <i class="fas fa-search" style="position:absolute; left:12px; top:50%; transform:translateY(-50%); color:var(--text-muted); font-size:13px;"></i>
                <input type="text" id="tableSearch" placeholder="Search..." class="form-input" style="padding-left:36px; width:200px; padding-top:8px; padding-bottom:8px; font-size:13px;" value="<?= sanitize($search) ?>">
            </div>
            <select class="form-select" style="padding-top:8px; padding-bottom:8px; font-size:13px;" onchange="window.location='faculty.php?dept='+this.value+'<?= $search ? '&q='.urlencode($search) : '' ?>'">
                <option value="">All Depts</option>
                <?php foreach ($depts as $d): ?>
                <option value="<?= $d['code'] ?>" <?= $deptFilter === $d['code'] ? 'selected' : '' ?>><?= sanitize($d['code']) ?></option>
                <?php endforeach; ?>
            </select>
            <select class="form-select" style="padding-top:8px; padding-bottom:8px; font-size:13px;" onchange="window.location='faculty.php?status='+this.value">
                <option value="">All Status</option>
                <?php foreach (['Active','On Leave','Retired','Resigned'] as $s): ?>
                <option value="<?= $s ?>" <?= $statusFilter === $s ? 'selected' : '' ?>><?= $s ?></option>
                <?php endforeach; ?>
            </select>
            <a href="<?= BASE_URL ?>/admin/add-faculty.php" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Add</a>
        </div>
    </div>

    <?php if (empty($faculty)): ?>
    <div class="empty-state"><i class="fas fa-users"></i><h3>No faculty found</h3></div>
    <?php else: ?>
    <table class="data-table">
        <thead><tr>
            <th></th>
            <th>Faculty</th>
            <th>ID</th>
            <th>Department</th>
            <th>Designation</th>
            <th>Joining Date</th>
            <th>Status</th>
            <th>Actions</th>
        </tr></thead>
        <tbody>
            <?php foreach ($faculty as $f): ?>
            <?php $init = strtoupper(substr($f['first_name'],0,1).substr($f['last_name'],0,1)); ?>
            <tr>
                <td>
                    <?php if ($f['photo'] && file_exists(UPLOAD_PATH . $f['photo'])): ?>
                    <img src="<?= UPLOAD_URL . sanitize($f['photo']) ?>" class="faculty-mini-photo" alt="">
                    <?php else: ?>
                    <div class="faculty-mini-placeholder"><?= $init ?></div>
                    <?php endif; ?>
                </td>
                <td>
                    <div class="td-name"><?= sanitize($f['salutation'].' '.$f['first_name'].' '.$f['last_name']) ?></div>
                    <div class="td-id"><?= sanitize($f['email']) ?></div>
                </td>
                <td><span class="td-id"><?= sanitize($f['faculty_id']) ?></span></td>
                <td><?= sanitize($f['dept_code'] ?? '–') ?></td>
                <td style="font-size:12px; color:var(--text-secondary);"><?= sanitize($f['designation']) ?></td>
                <td style="font-size:12px; color:var(--text-muted);">
                    <?= $f['date_of_joining'] ? date('d M Y', strtotime($f['date_of_joining'])) : '–' ?>
                </td>
                <td>
                    <span class="status-badge <?= ['Active'=>'status-active','On Leave'=>'status-leave','Retired'=>'status-retired'][$f['status']] ?? 'status-active' ?>">
                        <?= sanitize($f['status']) ?>
                    </span>
                </td>
                <td>
                    <div class="action-btns">
                        <a href="<?= BASE_URL ?>/faculty-profile.php?id=<?= $f['id'] ?>" target="_blank" class="action-btn view-btn" title="View Public Profile"><i class="fas fa-eye"></i></a>
                        <a href="<?= BASE_URL ?>/admin/edit-faculty.php?id=<?= $f['id'] ?>" class="action-btn" title="Edit"><i class="fas fa-edit"></i></a>
                        <a href="faculty.php?delete=<?= $f['id'] ?>" class="action-btn danger confirm-delete" title="Delete"><i class="fas fa-trash"></i></a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <?php if ($totalPages > 1): ?>
    <div class="pagination">
        <?php if ($page > 1): ?><a href="?page=<?= $page-1 ?><?= $deptFilter?'&dept='.urlencode($deptFilter):'' ?><?= $search?'&q='.urlencode($search):'' ?>" class="page-btn"><i class="fas fa-chevron-left"></i></a><?php endif; ?>
        <?php for ($i=max(1,$page-2); $i<=min($totalPages,$page+2); $i++): ?>
        <a href="?page=<?= $i ?><?= $deptFilter?'&dept='.urlencode($deptFilter):'' ?><?= $search?'&q='.urlencode($search):'' ?>" class="page-btn <?= $i===$page?'active':'' ?>"><?= $i ?></a>
        <?php endfor; ?>
        <?php if ($page < $totalPages): ?><a href="?page=<?= $page+1 ?><?= $deptFilter?'&dept='.urlencode($deptFilter):'' ?><?= $search?'&q='.urlencode($search):'' ?>" class="page-btn"><i class="fas fa-chevron-right"></i></a><?php endif; ?>
    </div>
    <?php endif; ?>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/admin-footer.php'; ?>
