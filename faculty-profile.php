<?php
require_once __DIR__ . '/includes/config.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: ' . BASE_URL . '/faculty.php'); exit; }

$stmt = $pdo->prepare("
    SELECT f.*, d.name as dept_name, d.code as dept_code
    FROM faculty f
    LEFT JOIN departments d ON d.id = f.department_id
    WHERE f.id = ?
");
$stmt->execute([$id]);
$f = $stmt->fetch();
if (!$f) { header('Location: ' . BASE_URL . '/faculty.php'); exit; }

$pageTitle = $f['salutation'] . ' ' . $f['first_name'] . ' ' . $f['last_name'];

// Fetch related data
$qualifications = $pdo->prepare("SELECT * FROM qualifications WHERE faculty_id = ? ORDER BY year_of_passing DESC");
$qualifications->execute([$id]);
$quals = $qualifications->fetchAll();

$publications = $pdo->prepare("SELECT * FROM publications WHERE faculty_id = ? ORDER BY year DESC, id DESC");
$publications->execute([$id]);
$pubs = $publications->fetchAll();

$research = $pdo->prepare("SELECT * FROM research_areas WHERE faculty_id = ? ORDER BY type, area");
$research->execute([$id]);
$areas = $research->fetchAll();
$specializations = array_filter($areas, fn($a) => $a['type'] === 'Specialization');
$interests = array_filter($areas, fn($a) => $a['type'] === 'Research Interest');

$courses = $pdo->prepare("SELECT * FROM courses WHERE faculty_id = ? ORDER BY level, course_name");
$courses->execute([$id]);
$courseList = $courses->fetchAll();

$responsibilities = $pdo->prepare("SELECT * FROM responsibilities WHERE faculty_id = ? ORDER BY is_current DESC, start_date DESC");
$responsibilities->execute([$id]);
$respList = $responsibilities->fetchAll();

$awards = $pdo->prepare("SELECT * FROM awards WHERE faculty_id = ? ORDER BY year DESC");
$awards->execute([$id]);
$awardList = $awards->fetchAll();

$projects = $pdo->prepare("SELECT * FROM projects WHERE faculty_id = ? ORDER BY status, start_date DESC");
$projects->execute([$id]);
$projectList = $projects->fetchAll();

$experience = $pdo->prepare("SELECT * FROM experience WHERE faculty_id = ? ORDER BY is_current DESC, start_date DESC");
$experience->execute([$id]);
$expList = $experience->fetchAll();

$initials = strtoupper(substr($f['first_name'], 0, 1) . substr($f['last_name'], 0, 1));
$statusClass = ['Active' => 'status-active', 'On Leave' => 'status-leave', 'Retired' => 'status-retired'][$f['status']] ?? 'status-active';
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<style>
.profile-layout { padding-top: 90px; padding-bottom: 60px; }
</style>

<div class="container">
    <div class="profile-layout" style="display:grid; grid-template-columns: 300px 1fr; gap: 28px; align-items: start;">

        <!-- Sidebar -->
        <div class="profile-sidebar">
            <div class="profile-card">
                <div class="profile-photo-wrapper">
                    <?php if ($f['photo'] && file_exists(UPLOAD_PATH . $f['photo'])): ?>
                        <img src="<?= UPLOAD_URL . sanitize($f['photo']) ?>" alt="" class="profile-photo">
                    <?php else: ?>
                        <div class="profile-photo-placeholder"><?= $initials ?></div>
                    <?php endif; ?>
                    <div class="profile-name"><?= sanitize($f['salutation'] . ' ' . $f['first_name'] . ' ' . $f['last_name']) ?></div>
                    <div class="profile-designation"><?= sanitize($f['designation']) ?></div>
                    <div class="profile-dept" style="margin-bottom:10px;"><?= sanitize($f['dept_name'] ?? '') ?></div>
                    <span class="status-badge <?= $statusClass ?>">
                        <i class="fas fa-circle" style="font-size:6px;"></i>
                        <?= sanitize($f['status']) ?>
                    </span>
                </div>
                <div class="profile-info">
                    <?php if ($f['faculty_id']): ?>
                    <div class="profile-info-item">
                        <i class="fas fa-id-badge"></i>
                        <div>
                            <span class="label">Faculty ID</span>
                            <span class="value" style="font-family:monospace;"><?= sanitize($f['faculty_id']) ?></span>
                        </div>
                    </div>
                    <?php endif; ?>
                    <?php if ($f['email']): ?>
                    <div class="profile-info-item">
                        <i class="fas fa-envelope"></i>
                        <div>
                            <span class="label">Email</span>
                            <a href="mailto:<?= sanitize($f['email']) ?>" class="value"><?= sanitize($f['email']) ?></a>
                        </div>
                    </div>
                    <?php endif; ?>
                    <?php if ($f['phone']): ?>
                    <div class="profile-info-item">
                        <i class="fas fa-phone"></i>
                        <div>
                            <span class="label">Phone</span>
                            <span class="value"><?= sanitize($f['phone']) ?></span>
                        </div>
                    </div>
                    <?php endif; ?>
                    <?php if ($f['date_of_joining']): ?>
                    <div class="profile-info-item">
                        <i class="fas fa-calendar-check"></i>
                        <div>
                            <span class="label">Date of Joining</span>
                            <span class="value"><?= date('d M Y', strtotime($f['date_of_joining'])) ?></span>
                        </div>
                    </div>
                    <?php endif; ?>
                    <?php if ($f['employment_type']): ?>
                    <div class="profile-info-item">
                        <i class="fas fa-briefcase"></i>
                        <div>
                            <span class="label">Employment Type</span>
                            <span class="value"><?= sanitize($f['employment_type']) ?></span>
                        </div>
                    </div>
                    <?php endif; ?>
                    <?php if ($f['office_room']): ?>
                    <div class="profile-info-item">
                        <i class="fas fa-door-open"></i>
                        <div>
                            <span class="label">Office Room</span>
                            <span class="value"><?= sanitize($f['office_room']) ?></span>
                        </div>
                    </div>
                    <?php endif; ?>
                    <?php if ($f['website_url']): ?>
                    <div class="profile-info-item">
                        <i class="fas fa-globe"></i>
                        <div>
                            <span class="label">Website</span>
                            <a href="<?= sanitize($f['website_url']) ?>" target="_blank" class="value">Visit Profile</a>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Quick stats -->
            <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 14px;">
                <div style="background:var(--bg-card); border:1px solid var(--border); border-radius:12px; padding:16px; text-align:center;">
                    <div style="font-family:var(--font-display); font-size:24px; font-weight:800; color:var(--green-primary);"><?= count($pubs) ?></div>
                    <div style="font-size:11px; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.5px;">Publications</div>
                </div>
                <div style="background:var(--bg-card); border:1px solid var(--border); border-radius:12px; padding:16px; text-align:center;">
                    <div style="font-family:var(--font-display); font-size:24px; font-weight:800; color:var(--green-primary);"><?= count($projectList) ?></div>
                    <div style="font-size:11px; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.5px;">Projects</div>
                </div>
                <div style="background:var(--bg-card); border:1px solid var(--border); border-radius:12px; padding:16px; text-align:center;">
                    <div style="font-family:var(--font-display); font-size:24px; font-weight:800; color:var(--green-primary);"><?= count($courseList) ?></div>
                    <div style="font-size:11px; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.5px;">Courses</div>
                </div>
                <div style="background:var(--bg-card); border:1px solid var(--border); border-radius:12px; padding:16px; text-align:center;">
                    <div style="font-family:var(--font-display); font-size:24px; font-weight:800; color:var(--green-primary);"><?= count($awardList) ?></div>
                    <div style="font-size:11px; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.5px;">Awards</div>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="profile-main">
            <!-- Breadcrumb -->
            <div class="breadcrumb" style="margin-bottom: 20px;">
                <a href="<?= BASE_URL ?>">Home</a>
                <i class="fas fa-chevron-right"></i>
                <a href="<?= BASE_URL ?>/faculty.php">Faculty</a>
                <i class="fas fa-chevron-right"></i>
                <span><?= sanitize($f['first_name'] . ' ' . $f['last_name']) ?></span>
            </div>

            <!-- Tabs -->
            <div class="tab-group">
                <div class="tabs">
                    <button class="tab-btn active" data-tab="tab-overview"><i class="fas fa-user"></i> Overview</button>
                    <button class="tab-btn" data-tab="tab-qualifications"><i class="fas fa-graduation-cap"></i> Qualifications</button>
                    <button class="tab-btn" data-tab="tab-publications"><i class="fas fa-book-open"></i> Publications <?php if($pubs): ?><span class="sidebar-badge" style="margin-left:4px;"><?= count($pubs) ?></span><?php endif; ?></button>
                    <button class="tab-btn" data-tab="tab-courses"><i class="fas fa-chalkboard-teacher"></i> Courses</button>
                    <button class="tab-btn" data-tab="tab-projects"><i class="fas fa-project-diagram"></i> Projects</button>
                    <button class="tab-btn" data-tab="tab-experience"><i class="fas fa-briefcase"></i> Experience</button>
                    <?php if (!empty($awardList)): ?>
                    <button class="tab-btn" data-tab="tab-awards"><i class="fas fa-award"></i> Awards</button>
                    <?php endif; ?>
                </div>

                <!-- Overview Tab -->
                <div id="tab-overview" class="tab-content active">
                    <?php if ($f['bio']): ?>
                    <div class="info-section">
                        <div class="info-section-title"><i class="fas fa-user-circle"></i> Biography</div>
                        <p style="color: var(--text-secondary); line-height: 1.8;"><?= nl2br(sanitize($f['bio'])) ?></p>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($specializations) || !empty($interests)): ?>
                    <div class="info-section">
                        <div class="info-section-title"><i class="fas fa-flask"></i> Research & Specialization</div>
                        <?php if (!empty($specializations)): ?>
                        <div style="margin-bottom: 16px;">
                            <div style="font-size:12px; color:var(--text-muted); margin-bottom:10px; font-weight:600; text-transform:uppercase; letter-spacing:0.5px;">Areas of Specialization</div>
                            <div class="tag-cloud">
                                <?php foreach ($specializations as $a): ?>
                                <span class="tag-cloud-item" style="background:rgba(0,200,83,0.12); border-color: var(--border-strong);"><?= sanitize($a['area']) ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        <?php if (!empty($interests)): ?>
                        <div>
                            <div style="font-size:12px; color:var(--text-muted); margin-bottom:10px; font-weight:600; text-transform:uppercase; letter-spacing:0.5px;">Research Interests</div>
                            <div class="tag-cloud">
                                <?php foreach ($interests as $a): ?>
                                <span class="tag-cloud-item"><?= sanitize($a['area']) ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($respList)): ?>
                    <div class="info-section">
                        <div class="info-section-title"><i class="fas fa-tasks"></i> Responsibilities & Duties</div>
                        <?php foreach ($respList as $r): ?>
                        <div style="padding: 14px; background: var(--bg-card2); border-radius: 10px; border: 1px solid var(--border); margin-bottom: 10px;">
                            <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:8px;">
                                <div style="font-weight:600; color: var(--text-primary);"><?= sanitize($r['title']) ?></div>
                                <?php if ($r['is_current']): ?>
                                <span style="background:rgba(0,200,83,0.1); border:1px solid rgba(0,200,83,0.3); color:var(--green-primary); padding:2px 10px; border-radius:100px; font-size:11px; font-weight:600;">Current</span>
                                <?php endif; ?>
                            </div>
                            <?php if ($r['description']): ?>
                            <p style="font-size:13px; color:var(--text-muted); margin-top:6px;"><?= sanitize($r['description']) ?></p>
                            <?php endif; ?>
                            <?php if ($r['start_date']): ?>
                            <div style="font-size:12px; color:var(--text-muted); margin-top:6px;">
                                <i class="fas fa-calendar" style="color:var(--green-dark);"></i>
                                <?= date('M Y', strtotime($r['start_date'])) ?>
                                <?= $r['end_date'] ? ' – ' . date('M Y', strtotime($r['end_date'])) : ' – Present' ?>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Qualifications Tab -->
                <div id="tab-qualifications" class="tab-content">
                    <div class="info-section">
                        <div class="info-section-title"><i class="fas fa-graduation-cap"></i> Academic Qualifications</div>
                        <?php if (empty($quals)): ?>
                        <p style="color:var(--text-muted);">No qualifications recorded.</p>
                        <?php else: ?>
                        <?php foreach ($quals as $q): ?>
                        <div style="display:flex; align-items:flex-start; gap:16px; padding:16px; background:var(--bg-card2); border-radius:10px; border:1px solid var(--border); margin-bottom:10px;">
                            <div style="width:44px; height:44px; background:var(--green-subtle); border:1px solid var(--border); border-radius:10px; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                                <i class="fas fa-graduation-cap" style="color:var(--green-primary);"></i>
                            </div>
                            <div style="flex:1;">
                                <div style="font-family:var(--font-display); font-size:16px; font-weight:700; color:var(--green-primary);"><?= sanitize($q['degree']) ?></div>
                                <div style="font-size:14px; color:var(--text-primary); margin-top:2px;"><?= sanitize($q['field_of_study']) ?></div>
                                <div style="font-size:13px; color:var(--text-secondary); margin-top:4px;"><i class="fas fa-university" style="color:var(--green-dark); width:14px;"></i> <?= sanitize($q['institution']) ?></div>
                                <?php if ($q['year_of_passing'] || $q['grade_cgpa']): ?>
                                <div style="font-size:12px; color:var(--text-muted); margin-top:4px;">
                                    <?= $q['year_of_passing'] ? date('Y', mktime(0,0,0,1,1,$q['year_of_passing'])) : '' ?>
                                    <?= $q['grade_cgpa'] ? ' · ' . sanitize($q['grade_cgpa']) : '' ?>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Publications Tab -->
                <div id="tab-publications" class="tab-content">
                    <div class="info-section">
                        <div class="info-section-title"><i class="fas fa-book-open"></i> Publications (<?= count($pubs) ?>)</div>
                        <?php if (empty($pubs)): ?>
                        <p style="color:var(--text-muted);">No publications recorded.</p>
                        <?php else: ?>
                        <?php foreach ($pubs as $p): ?>
                        <div class="pub-card">
                            <div class="pub-type"><?= sanitize($p['type']) ?> <?= $p['year'] ? '· ' . $p['year'] : '' ?></div>
                            <div class="pub-title"><?= sanitize($p['title']) ?></div>
                            <?php if ($p['authors']): ?>
                            <div class="pub-meta" style="margin-top:6px; color:var(--text-secondary);"><?= sanitize($p['authors']) ?></div>
                            <?php endif; ?>
                            <?php if ($p['journal_conference']): ?>
                            <div class="pub-meta" style="margin-top:4px;"><i class="fas fa-journal-whills" style="color:var(--green-dark);"></i> <?= sanitize($p['journal_conference']) ?></div>
                            <?php endif; ?>
                            <?php if ($p['doi']): ?>
                            <div class="pub-meta" style="margin-top:6px;"><a href="https://doi.org/<?= urlencode($p['doi']) ?>" target="_blank" style="color:var(--green-primary);"><i class="fas fa-external-link-alt"></i> DOI: <?= sanitize($p['doi']) ?></a></div>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Courses Tab -->
                <div id="tab-courses" class="tab-content">
                    <div class="info-section">
                        <div class="info-section-title"><i class="fas fa-chalkboard-teacher"></i> Courses Taught</div>
                        <?php if (empty($courseList)): ?>
                        <p style="color:var(--text-muted);">No courses recorded.</p>
                        <?php else: ?>
                        <div style="display:grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap:12px;">
                            <?php foreach ($courseList as $c): ?>
                            <div style="background:var(--bg-card2); border:1px solid var(--border); border-radius:10px; padding:16px; border-left:3px solid var(--green-primary);">
                                <div style="font-size:11px; color:var(--green-primary); font-weight:700; letter-spacing:1px; text-transform:uppercase; margin-bottom:6px;">
                                    <?= sanitize($c['level']) ?> <?= $c['course_code'] ? '· ' . sanitize($c['course_code']) : '' ?>
                                </div>
                                <div style="font-size:14px; font-weight:600; color:var(--text-primary);"><?= sanitize($c['course_name']) ?></div>
                                <?php if ($c['semester'] || $c['academic_year']): ?>
                                <div style="font-size:12px; color:var(--text-muted); margin-top:6px;">
                                    <?= sanitize($c['semester'] ?? '') ?> <?= $c['academic_year'] ? '· ' . sanitize($c['academic_year']) : '' ?>
                                </div>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Projects Tab -->
                <div id="tab-projects" class="tab-content">
                    <div class="info-section">
                        <div class="info-section-title"><i class="fas fa-project-diagram"></i> Research Projects</div>
                        <?php if (empty($projectList)): ?>
                        <p style="color:var(--text-muted);">No projects recorded.</p>
                        <?php else: ?>
                        <?php foreach ($projectList as $proj): ?>
                        <div style="background:var(--bg-card2); border:1px solid var(--border); border-radius:10px; padding:20px; margin-bottom:12px;">
                            <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:12px; flex-wrap:wrap;">
                                <div style="flex:1;">
                                    <div style="font-size:15px; font-weight:600; color:var(--text-primary); margin-bottom:6px;"><?= sanitize($proj['title']) ?></div>
                                    <div style="display:flex; flex-wrap:wrap; gap:12px; font-size:12px; color:var(--text-muted);">
                                        <?php if ($proj['funding_agency']): ?>
                                        <span><i class="fas fa-building" style="color:var(--green-dark);"></i> <?= sanitize($proj['funding_agency']) ?></span>
                                        <?php endif; ?>
                                        <span><i class="fas fa-user-tie" style="color:var(--green-dark);"></i> <?= sanitize($proj['role']) ?></span>
                                        <?php if ($proj['amount']): ?>
                                        <span><i class="fas fa-rupee-sign" style="color:var(--green-dark);"></i> ₹<?= number_format($proj['amount']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <span style="padding:4px 12px; border-radius:100px; font-size:11px; font-weight:600; background:<?= $proj['status'] === 'Ongoing' ? 'rgba(0,200,83,0.1)' : 'rgba(158,158,158,0.1)' ?>; color:<?= $proj['status'] === 'Ongoing' ? 'var(--green-primary)' : '#9e9e9e' ?>; border:1px solid <?= $proj['status'] === 'Ongoing' ? 'rgba(0,200,83,0.3)' : 'rgba(158,158,158,0.3)' ?>;">
                                    <?= sanitize($proj['status']) ?>
                                </span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Experience Tab -->
                <div id="tab-experience" class="tab-content">
                    <div class="info-section">
                        <div class="info-section-title"><i class="fas fa-briefcase"></i> Professional Experience</div>
                        <?php if (empty($expList)): ?>
                        <p style="color:var(--text-muted);">No experience recorded.</p>
                        <?php else: ?>
                        <div style="position:relative; padding-left:24px;">
                            <div style="position:absolute; left:0; top:0; bottom:0; width:2px; background:linear-gradient(180deg, var(--green-primary), var(--green-deeper));"></div>
                            <?php foreach ($expList as $exp): ?>
                            <div style="position:relative; margin-bottom:24px;">
                                <div style="position:absolute; left:-28px; top:4px; width:10px; height:10px; background:var(--green-primary); border-radius:50%; border:2px solid var(--bg-dark);"></div>
                                <div style="background:var(--bg-card2); border:1px solid var(--border); border-radius:10px; padding:16px;">
                                    <div style="font-size:15px; font-weight:600; color:var(--text-primary);"><?= sanitize($exp['designation']) ?></div>
                                    <div style="font-size:13px; color:var(--green-primary); margin-top:2px;"><?= sanitize($exp['organization']) ?></div>
                                    <div style="font-size:12px; color:var(--text-muted); margin-top:6px;">
                                        <?= $exp['start_date'] ? date('M Y', strtotime($exp['start_date'])) : '' ?>
                                        <?= $exp['end_date'] ? ' – ' . date('M Y', strtotime($exp['end_date'])) : ($exp['is_current'] ? ' – Present' : '') ?>
                                    </div>
                                    <?php if ($exp['description']): ?>
                                    <p style="font-size:13px; color:var(--text-secondary); margin-top:8px;"><?= sanitize($exp['description']) ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Awards Tab -->
                <?php if (!empty($awardList)): ?>
                <div id="tab-awards" class="tab-content">
                    <div class="info-section">
                        <div class="info-section-title"><i class="fas fa-award"></i> Awards & Recognition</div>
                        <?php foreach ($awardList as $aw): ?>
                        <div style="display:flex; gap:14px; padding:14px; background:var(--bg-card2); border-radius:10px; border:1px solid var(--border); margin-bottom:10px; align-items:flex-start;">
                            <div style="width:40px; height:40px; background:rgba(255,193,7,0.1); border:1px solid rgba(255,193,7,0.2); border-radius:10px; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                                <i class="fas fa-trophy" style="color:#ffc107;"></i>
                            </div>
                            <div>
                                <div style="font-weight:600; color:var(--text-primary);"><?= sanitize($aw['title']) ?></div>
                                <?php if ($aw['awarding_body']): ?>
                                <div style="font-size:13px; color:var(--text-secondary);"><?= sanitize($aw['awarding_body']) ?></div>
                                <?php endif; ?>
                                <?php if ($aw['year']): ?>
                                <div style="font-size:12px; color:var(--text-muted);"><?= $aw['year'] ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
