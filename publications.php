<?php
require_once __DIR__ . '/includes/config.php';
$pageTitle = 'Publications';

$typeFilter = $_GET['type'] ?? '';
$search = $_GET['q'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;

$where = ['1=1'];
$params = [];
if ($typeFilter) { $where[] = 'p.type = ?'; $params[] = $typeFilter; }
if ($search) { $where[] = '(p.title LIKE ? OR p.authors LIKE ? OR p.journal_conference LIKE ?)'; $s = "%$search%"; $params = array_merge($params, [$s,$s,$s]); }

$whereStr = implode(' AND ', $where);
$total = $pdo->prepare("SELECT COUNT(*) FROM publications p WHERE $whereStr");
$total->execute($params);
$total = $total->fetchColumn();
$totalPages = ceil($total / $perPage);
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare("
    SELECT p.*, CONCAT(f.salutation,' ',f.first_name,' ',f.last_name) as faculty_name, f.id as fid, d.code as dept_code
    FROM publications p
    JOIN faculty f ON f.id = p.faculty_id
    LEFT JOIN departments d ON d.id = f.department_id
    WHERE $whereStr
    ORDER BY p.year DESC, p.id DESC
    LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$pubs = $stmt->fetchAll();

$types = ['Journal Article','Conference Paper','Book','Book Chapter','Patent','Technical Report','Thesis'];
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<div class="page-header">
    <div class="container">
        <div class="page-header-content">
            <div class="breadcrumb"><a href="<?= BASE_URL ?>">Home</a> <i class="fas fa-chevron-right"></i> <span>Publications</span></div>
            <h1 style="font-family:var(--font-display);font-size:clamp(32px,5vw,56px);font-weight:800;margin-bottom:12px;">
                Research <span style="background:linear-gradient(135deg,var(--green-primary),var(--green-light));-webkit-background-clip:text;-webkit-text-fill-color:transparent;">Publications</span>
            </h1>
            <p style="color:var(--text-secondary);"><?= $total ?> publication<?= $total != 1 ? 's' : '' ?> found</p>
        </div>
    </div>
</div>

<div class="container section-sm">
    <form method="GET">
        <div class="search-bar">
            <i class="fas fa-search search-icon"></i>
            <input type="text" name="q" class="search-input" placeholder="Search publications, authors, journals..." value="<?= sanitize($search) ?>">
        </div>
    </form>
    <div class="filter-row">
        <a href="<?= BASE_URL ?>/publications.php" class="filter-btn <?= !$typeFilter ? 'active' : '' ?>">All Types</a>
        <?php foreach ($types as $t): ?>
        <a href="?type=<?= urlencode($t) ?><?= $search ? '&q='.urlencode($search) : '' ?>" class="filter-btn <?= $typeFilter === $t ? 'active' : '' ?>" style="font-size:11px;"><?= $t ?></a>
        <?php endforeach; ?>
    </div>

    <?php if (empty($pubs)): ?>
    <div class="empty-state"><i class="fas fa-book"></i><h3>No publications found</h3><p>Try adjusting your search.</p></div>
    <?php else: ?>
    <div style="display:flex; flex-direction:column; gap:14px;">
        <?php foreach ($pubs as $p): ?>
        <div class="pub-card">
            <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:12px; flex-wrap:wrap;">
                <div style="flex:1;">
                    <div class="pub-type"><?= sanitize($p['type']) ?> <?= $p['year'] ? '· ' . $p['year'] : '' ?></div>
                    <div class="pub-title" style="font-size:16px;"><?= sanitize($p['title']) ?></div>
                    <?php if ($p['authors']): ?>
                    <div class="pub-meta" style="margin-top:6px; color:var(--text-secondary); font-size:13px;"><?= sanitize($p['authors']) ?></div>
                    <?php endif; ?>
                    <?php if ($p['journal_conference']): ?>
                    <div class="pub-meta" style="margin-top:4px; font-size:13px;"><i class="fas fa-journal-whills" style="color:var(--green-dark);"></i> <em><?= sanitize($p['journal_conference']) ?></em></div>
                    <?php endif; ?>
                    <div style="display:flex; gap:16px; flex-wrap:wrap; margin-top:10px; font-size:12px; color:var(--text-muted);">
                        <a href="<?= BASE_URL ?>/faculty-profile.php?id=<?= $p['fid'] ?>" style="color:var(--green-primary);">
                            <i class="fas fa-user"></i> <?= sanitize($p['faculty_name']) ?>
                        </a>
                        <?php if ($p['dept_code']): ?>
                        <span><i class="fas fa-building" style="color:var(--green-dark);"></i> <?= sanitize($p['dept_code']) ?></span>
                        <?php endif; ?>
                        <?php if ($p['doi']): ?>
                            <a href="https://www.instagram.com/puipuia._.80/ <?= htmlspecialchars(urlencode($p['doi']), ENT_QUOTES, 'UTF-8') ?>" 
   target="_blank" 
   rel="noopener noreferrer"
   style="color:var(--green-primary);">
   <i class="fas fa-external-link-alt"></i> GO!
</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <?php if ($totalPages > 1): ?>
    <div class="pagination">
        <?php if ($page > 1): ?>
        <a href="?page=<?= $page-1 ?><?= $typeFilter ? '&type='.urlencode($typeFilter) : '' ?><?= $search ? '&q='.urlencode($search) : '' ?>" class="page-btn"><i class="fas fa-chevron-left"></i></a>
        <?php endif; ?>
        <?php for ($i = max(1,$page-2); $i <= min($totalPages,$page+2); $i++): ?>
        <a href="?page=<?= $i ?><?= $typeFilter ? '&type='.urlencode($typeFilter) : '' ?><?= $search ? '&q='.urlencode($search) : '' ?>" class="page-btn <?= $i===$page ? 'active' : '' ?>"><?= $i ?></a>
        <?php endfor; ?>
        <?php if ($page < $totalPages): ?>
        <a href="?page=<?= $page+1 ?><?= $typeFilter ? '&type='.urlencode($typeFilter) : '' ?><?= $search ? '&q='.urlencode($search) : '' ?>" class="page-btn"><i class="fas fa-chevron-right"></i></a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
