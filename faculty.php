<?php
require_once __DIR__ . '/includes/config.php';
$pageTitle = 'Faculty Directory';

$deptFilter = $_GET['dept'] ?? '';
$search = $_GET['q'] ?? '';
$designFilter = $_GET['design'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 12;

// Build query
$where = ["f.status != 'Resigned'"];
$params = [];
if ($deptFilter) { $where[] = "d.code = ?"; $params[] = $deptFilter; }
if ($designFilter) { $where[] = "f.designation = ?"; $params[] = $designFilter; }
if ($search) {
    $where[] = "(CONCAT(f.first_name,' ',f.last_name) LIKE ? OR f.email LIKE ? OR d.name LIKE ?)";
    $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
}
$whereStr = 'WHERE ' . implode(' AND ', $where);

$totalStmt = $pdo->prepare("SELECT COUNT(DISTINCT f.id) FROM faculty f LEFT JOIN departments d ON d.id = f.department_id $whereStr");
$totalStmt->execute($params);
$total = $totalStmt->fetchColumn();
$totalPages = ceil($total / $perPage);
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare("
    SELECT f.*, d.name as dept_name, d.code as dept_code,
           COUNT(DISTINCT p.id) as pub_count
    FROM faculty f
    LEFT JOIN departments d ON d.id = f.department_id
    LEFT JOIN publications p ON p.faculty_id = f.id
    $whereStr
    GROUP BY f.id
    ORDER BY f.designation, f.last_name
    LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$faculty = $stmt->fetchAll();

// Get all departments for filter
$depts = $pdo->query("SELECT code, name FROM departments ORDER BY name")->fetchAll();

$designations = ['Professor','Associate Professor','Assistant Professor','Head of Department','Dean','Guest Faculty','Visiting Faculty','Lecturer'];
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<!-- Page Header -->
<div class="page-header">
    <div class="container">
        <div class="page-header-content">
            <div class="breadcrumb">
                <a href="<?= BASE_URL ?>">Home</a>
                <i class="fas fa-chevron-right"></i>
                <span>Faculty Directory</span>
            </div>
            <h1 style="font-family: var(--font-display); font-size: clamp(32px, 5vw, 56px); font-weight: 800; margin-bottom: 12px;">
                Faculty <span style="background: linear-gradient(135deg, var(--green-primary), var(--green-light)); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Directory</span>
            </h1>
            <p style="color: var(--text-secondary); font-size: 16px;">
                <?= $total ?> faculty member<?= $total != 1 ? 's' : '' ?> found<?= $deptFilter ? ' in ' . htmlspecialchars($deptFilter) : '' ?>
            </p>
        </div>
    </div>
</div>

<div class="container section-sm">
    <!-- Search Bar -->
    <form method="GET" id="filterForm">
        <div class="search-bar">
            <i class="fas fa-search search-icon"></i>
            <input type="text" class="search-input" name="q" placeholder="Search by name, email, department..."
                   value="<?= sanitize($search) ?>" id="facultySearch" autocomplete="off">
            <?php if ($deptFilter): ?><input type="hidden" name="dept" value="<?= sanitize($deptFilter) ?>"><?php endif; ?>
            <?php if ($designFilter): ?><input type="hidden" name="design" value="<?= sanitize($designFilter) ?>"><?php endif; ?>
        </div>
    </form>

    <!-- Dept Filters -->
    <div class="filter-row">
        <a href="<?= BASE_URL ?>/faculty.php<?= $search ? '?q=' . urlencode($search) : '' ?>"
           class="filter-btn <?= !$deptFilter ? 'active' : '' ?>">
            All Departments
        </a>
        <?php foreach ($depts as $d): ?>
        <a href="<?= BASE_URL ?>/faculty.php?dept=<?= urlencode($d['code']) ?><?= $search ? '&q=' . urlencode($search) : '' ?>"
           class="filter-btn <?= $deptFilter === $d['code'] ? 'active' : '' ?>">
            <?= sanitize($d['code']) ?>
        </a>
        <?php endforeach; ?>
    </div>

    <!-- Designation Filter -->
    <div class="filter-row" style="margin-bottom: 36px;">
        <a href="<?= BASE_URL ?>/faculty.php<?= $deptFilter ? '?dept=' . urlencode($deptFilter) : '' ?>"
           class="filter-btn <?= !$designFilter ? 'active' : '' ?>" style="font-size: 11px;">
            All Designations
        </a>
        <?php foreach ($designations as $des): ?>
        <a href="<?= BASE_URL ?>/faculty.php?design=<?= urlencode($des) ?><?= $deptFilter ? '&dept=' . urlencode($deptFilter) : '' ?>"
           class="filter-btn <?= $designFilter === $des ? 'active' : '' ?>" style="font-size: 11px;">
            <?= sanitize($des) ?>
        </a>
        <?php endforeach; ?>
    </div>

    <!-- Faculty Grid -->
    <?php if (empty($faculty)): ?>
    <div class="empty-state">
        <i class="fas fa-users-slash"></i>
        <h3>No Faculty Found</h3>
        <p>Try adjusting your search or filters.</p>
    </div>
    <?php else: ?>
    <div class="faculty-grid" id="facultyGrid">
        <?php foreach ($faculty as $f):
            $initials = strtoupper(substr($f['first_name'], 0, 1) . substr($f['last_name'], 0, 1));
            $areas = $pdo->prepare("SELECT area FROM research_areas WHERE faculty_id = ? LIMIT 3");
            $areas->execute([$f['id']]);
            $areaList = $areas->fetchAll(PDO::FETCH_COLUMN);
        ?>
        <a href="<?= BASE_URL ?>/faculty-profile.php?id=<?= $f['id'] ?>"
           class="faculty-card"
           data-name="<?= strtolower($f['first_name'] . ' ' . $f['last_name']) ?>"
           data-dept="<?= strtolower($f['dept_code'] ?? '') ?>"
           data-designation="<?= sanitize($f['designation']) ?>"
           data-tags="<?= strtolower(implode(' ', $areaList)) ?>">
            <div class="faculty-card-header">
                <?php if ($f['photo'] && file_exists(UPLOAD_PATH . $f['photo'])): ?>
                    <img src="<?= UPLOAD_URL . sanitize($f['photo']) ?>" alt="" class="faculty-photo">
                <?php else: ?>
                    <div class="faculty-photo-placeholder"><?= $initials ?></div>
                <?php endif; ?>
                <div class="faculty-card-meta">
                    <div class="faculty-card-name"><?= sanitize($f['salutation'] . ' ' . $f['first_name'] . ' ' . $f['last_name']) ?></div>
                    <div class="faculty-card-designation"><?= sanitize($f['designation']) ?></div>
                    <div class="faculty-card-dept"><i class="fas fa-building"></i> <?= sanitize($f['dept_name'] ?? 'N/A') ?></div>
                </div>
            </div>
            <div class="faculty-card-body">
                <?php if (!empty($areaList)): ?>
                <div class="faculty-card-tags">
                    <?php foreach ($areaList as $area): ?>
                    <span class="tag"><?= sanitize($area) ?></span>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                <div class="faculty-card-contact">
                    <?php if ($f['email']): ?>
                    <span><i class="fas fa-envelope"></i> <?= sanitize($f['email']) ?></span>
                    <?php endif; ?>
                    <?php if ($f['date_of_joining']): ?>
                    <span><i class="fas fa-calendar"></i> Joined <?= date('Y', strtotime($f['date_of_joining'])) ?></span>
                    <?php endif; ?>
                    <?php if ($f['pub_count'] > 0): ?>
                    <span><i class="fas fa-book"></i> <?= $f['pub_count'] ?> Publication<?= $f['pub_count'] != 1 ? 's' : '' ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </a>
        <?php endforeach; ?>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
    <div class="pagination">
        <?php if ($page > 1): ?>
        <a href="?page=<?= $page-1 ?><?= $deptFilter ? '&dept=' . urlencode($deptFilter) : '' ?><?= $search ? '&q=' . urlencode($search) : '' ?>" class="page-btn"><i class="fas fa-chevron-left"></i></a>
        <?php endif; ?>
        <?php for ($i = max(1, $page-2); $i <= min($totalPages, $page+2); $i++): ?>
        <a href="?page=<?= $i ?><?= $deptFilter ? '&dept=' . urlencode($deptFilter) : '' ?><?= $search ? '&q=' . urlencode($search) : '' ?>"
           class="page-btn <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
        <?php endfor; ?>
        <?php if ($page < $totalPages): ?>
        <a href="?page=<?= $page+1 ?><?= $deptFilter ? '&dept=' . urlencode($deptFilter) : '' ?><?= $search ? '&q=' . urlencode($search) : '' ?>" class="page-btn"><i class="fas fa-chevron-right"></i></a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
