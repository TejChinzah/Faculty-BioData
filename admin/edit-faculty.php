<?php
require_once __DIR__ . '/../includes/config.php';
requireAdmin();

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: faculty.php'); exit; }

$stmt = $pdo->prepare("SELECT * FROM faculty WHERE id = ?");
$stmt->execute([$id]);
$f = $stmt->fetch();
if (!$f) { header('Location: faculty.php'); exit; }

$pageTitle = 'Edit: ' . $f['first_name'] . ' ' . $f['last_name'];
$breadcrumbs = [['label'=>'Admin','url'=>'dashboard.php'],['label'=>'Faculty','url'=>'faculty.php'],['label'=>'Edit']];
$departments = $pdo->query("SELECT * FROM departments ORDER BY name")->fetchAll();

// Fetch existing data
$quals = $pdo->prepare("SELECT * FROM qualifications WHERE faculty_id = ?"); $quals->execute([$id]); $quals = $quals->fetchAll();
$research = $pdo->prepare("SELECT * FROM research_areas WHERE faculty_id = ?"); $research->execute([$id]); $research = $research->fetchAll();
$courses = $pdo->prepare("SELECT * FROM courses WHERE faculty_id = ?"); $courses->execute([$id]); $courses = $courses->fetchAll();
$resps = $pdo->prepare("SELECT * FROM responsibilities WHERE faculty_id = ?"); $resps->execute([$id]); $resps = $resps->fetchAll();
$pubs = $pdo->prepare("SELECT * FROM publications WHERE faculty_id = ?"); $pubs->execute([$id]); $pubs = $pubs->fetchAll();
$awards = $pdo->prepare("SELECT * FROM awards WHERE faculty_id = ?"); $awards->execute([$id]); $awards = $awards->fetchAll();
$projects = $pdo->prepare("SELECT * FROM projects WHERE faculty_id = ?"); $projects->execute([$id]); $projects = $projects->fetchAll();
$experience = $pdo->prepare("SELECT * FROM experience WHERE faculty_id = ?"); $experience->execute([$id]); $experience = $experience->fetchAll();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $required = ['first_name','last_name','email','designation','faculty_id'];
    foreach ($required as $field) {
        if (empty($_POST[$field])) $errors[] = "Field '$field' is required.";
    }
    // Check email uniqueness excluding self
    if (!empty($_POST['email'])) {
        $chk = $pdo->prepare("SELECT id FROM faculty WHERE email = ? AND id != ?");
        $chk->execute([trim($_POST['email']), $id]);
        if ($chk->fetch()) $errors[] = "Email already used by another faculty.";
    }

    if (empty($errors)) {
        $pdo->prepare("UPDATE faculty SET faculty_id=?,salutation=?,first_name=?,last_name=?,email=?,phone=?,alternate_phone=?,
            date_of_birth=?,gender=?,department_id=?,designation=?,date_of_joining=?,date_of_retirement=?,employment_type=?,
            office_room=?,website_url=?,bio=?,status=? WHERE id=?")
        ->execute([
            trim($_POST['faculty_id']), $_POST['salutation']??'Dr.', trim($_POST['first_name']), trim($_POST['last_name']),
            trim($_POST['email']), trim($_POST['phone']??''), trim($_POST['alternate_phone']??''),
            $_POST['date_of_birth']?:null, $_POST['gender']??null, $_POST['department_id']?:null,
            $_POST['designation'], $_POST['date_of_joining']?:null, $_POST['date_of_retirement']?:null,
            $_POST['employment_type']??'Regular', trim($_POST['office_room']??''), trim($_POST['website_url']??''),
            trim($_POST['bio']??''), $_POST['status']??'Active', $id
        ]);

        // Photo
        if (!empty($_FILES['photo']['name'])) {
            if ($f['photo'] && file_exists(UPLOAD_PATH . $f['photo'])) unlink(UPLOAD_PATH . $f['photo']);
            $pn = uploadPhoto($_FILES['photo'], $id);
            if ($pn) $pdo->prepare("UPDATE faculty SET photo=? WHERE id=?")->execute([$pn, $id]);
        }

        // Delete & re-insert sub-tables
        foreach (['qualifications','research_areas','courses','responsibilities','publications','awards','projects','experience'] as $tbl) {
            $pdo->prepare("DELETE FROM $tbl WHERE faculty_id = ?")->execute([$id]);
        }

        // Qualifications
        if (!empty($_POST['qual_degree'])) {
            foreach ($_POST['qual_degree'] as $i => $deg) {
                if (!empty($deg)) $pdo->prepare("INSERT INTO qualifications (faculty_id,degree,field_of_study,institution,year_of_passing,grade_cgpa) VALUES (?,?,?,?,?,?)")
                    ->execute([$id,$deg,$_POST['qual_field'][$i]??'',$_POST['qual_institution'][$i]??'',$_POST['qual_year'][$i]?:null,$_POST['qual_grade'][$i]??'']);
            }
        }
        // Research
        if (!empty($_POST['research_area'])) {
            foreach ($_POST['research_area'] as $i => $area) {
                if (!empty($area)) $pdo->prepare("INSERT INTO research_areas (faculty_id,area,type) VALUES (?,?,?)")
                    ->execute([$id,$area,$_POST['research_type'][$i]??'Research Interest']);
            }
        }
        // Courses
        if (!empty($_POST['course_name'])) {
            foreach ($_POST['course_name'] as $i => $cname) {
                if (!empty($cname)) $pdo->prepare("INSERT INTO courses (faculty_id,course_code,course_name,level,semester,academic_year) VALUES (?,?,?,?,?,?)")
                    ->execute([$id,$_POST['course_code'][$i]??'',$cname,$_POST['course_level'][$i]??'UG',$_POST['course_semester'][$i]??'',$_POST['course_year'][$i]??'']);
            }
        }
        // Responsibilities
        if (!empty($_POST['resp_title'])) {
            foreach ($_POST['resp_title'] as $i => $title) {
                if (!empty($title)) $pdo->prepare("INSERT INTO responsibilities (faculty_id,title,description,start_date,end_date,is_current) VALUES (?,?,?,?,?,?)")
                    ->execute([$id,$title,$_POST['resp_desc'][$i]??'',$_POST['resp_start'][$i]?:null,$_POST['resp_end'][$i]?:null,isset($_POST['resp_current'][$i])?1:0]);
            }
        }
        // Publications
        if (!empty($_POST['pub_title'])) {
            foreach ($_POST['pub_title'] as $i => $title) {
                if (!empty($title)) $pdo->prepare("INSERT INTO publications (faculty_id,type,title,authors,journal_conference,year,doi,publisher) VALUES (?,?,?,?,?,?,?,?)")
                    ->execute([$id,$_POST['pub_type'][$i]??'Journal Article',$title,$_POST['pub_authors'][$i]??'',$_POST['pub_journal'][$i]??'',$_POST['pub_year'][$i]?:null,$_POST['pub_doi'][$i]??'',$_POST['pub_publisher'][$i]??'']);
            }
        }
        // Awards
        if (!empty($_POST['award_title'])) {
            foreach ($_POST['award_title'] as $i => $title) {
                if (!empty($title)) $pdo->prepare("INSERT INTO awards (faculty_id,title,awarding_body,year,description) VALUES (?,?,?,?,?)")
                    ->execute([$id,$title,$_POST['award_body'][$i]??'',$_POST['award_year'][$i]?:null,$_POST['award_desc'][$i]??'']);
            }
        }
        // Projects
        if (!empty($_POST['proj_title'])) {
            foreach ($_POST['proj_title'] as $i => $title) {
                if (!empty($title)) $pdo->prepare("INSERT INTO projects (faculty_id,title,funding_agency,role,amount,start_date,end_date,status,description) VALUES (?,?,?,?,?,?,?,?,?)")
                    ->execute([$id,$title,$_POST['proj_agency'][$i]??'',$_POST['proj_role'][$i]??'Principal Investigator',$_POST['proj_amount'][$i]?:null,$_POST['proj_start'][$i]?:null,$_POST['proj_end'][$i]?:null,$_POST['proj_status'][$i]??'Ongoing',$_POST['proj_desc'][$i]??'']);
            }
        }
        // Experience
        if (!empty($_POST['exp_org'])) {
            foreach ($_POST['exp_org'] as $i => $org) {
                if (!empty($org)) $pdo->prepare("INSERT INTO experience (faculty_id,organization,designation,start_date,end_date,is_current,description) VALUES (?,?,?,?,?,?,?)")
                    ->execute([$id,$org,$_POST['exp_desig'][$i]??'',$_POST['exp_start'][$i]?:null,$_POST['exp_end'][$i]?:null,isset($_POST['exp_current'][$i])?1:0,$_POST['exp_desc'][$i]??'']);
            }
        }
        header('Location: faculty.php?msg=saved');
        exit;
    }
}

// Helper: selected
function sel($val, $check) { return $val == $check ? 'selected' : ''; }
function chk($val) { return $val ? 'checked' : ''; }
?>
<?php include __DIR__ . '/admin-header.php'; ?>

<?php if (!empty($errors)): ?>
<div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= implode(' ', array_map('sanitize', $errors)) ?></div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data" data-validate>

<!-- Personal Info -->
<div class="form-card">
    <div class="form-card-header"><i class="fas fa-user"></i><h3>Personal Information</h3></div>
    <div class="form-body">
        <div class="form-grid">
            <div class="form-group">
                <label class="form-label">Salutation</label>
                <select name="salutation" class="form-select">
                    <?php foreach (['Dr.','Prof.','Mr.','Mrs.','Ms.','Assoc. Prof.'] as $s): ?><option value="<?= $s ?>" <?= sel($f['salutation'],$s) ?>><?= $s ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="form-group"><label class="form-label">First Name <span class="req">*</span></label><input type="text" name="first_name" class="form-input" value="<?= sanitize($f['first_name']) ?>" required></div>
            <div class="form-group"><label class="form-label">Last Name <span class="req">*</span></label><input type="text" name="last_name" class="form-input" value="<?= sanitize($f['last_name']) ?>" required></div>
            <div class="form-group"><label class="form-label">Faculty ID <span class="req">*</span></label><input type="text" name="faculty_id" class="form-input" value="<?= sanitize($f['faculty_id']) ?>" required></div>
            <div class="form-group"><label class="form-label">Email <span class="req">*</span></label><input type="email" name="email" class="form-input" value="<?= sanitize($f['email']) ?>" required></div>
            <div class="form-group"><label class="form-label">Phone</label><input type="text" name="phone" class="form-input" value="<?= sanitize($f['phone']) ?>"></div>
            <div class="form-group"><label class="form-label">Alternate Phone</label><input type="text" name="alternate_phone" class="form-input" value="<?= sanitize($f['alternate_phone']) ?>"></div>
            <div class="form-group"><label class="form-label">Date of Birth</label><input type="date" name="date_of_birth" class="form-input" value="<?= sanitize($f['date_of_birth']) ?>"></div>
            <div class="form-group"><label class="form-label">Gender</label><select name="gender" class="form-select"><option value="">Select</option><option <?= sel($f['gender'],'Male') ?>>Male</option><option <?= sel($f['gender'],'Female') ?>>Female</option><option <?= sel($f['gender'],'Other') ?>>Other</option></select></div>
            <div class="form-group full">
                <label class="form-label">Profile Photo</label>
                <?php if ($f['photo'] && file_exists(UPLOAD_PATH . $f['photo'])): ?>
                <div style="margin-bottom:12px;"><img src="<?= UPLOAD_URL . sanitize($f['photo']) ?>" style="width:80px;height:80px;border-radius:10px;border:2px solid var(--green-primary);object-fit:cover;"></div>
                <?php endif; ?>
                <div class="photo-upload-area">
                    <img id="photoPreview" src="" alt="" class="photo-preview" style="display:none;">
                    <i class="fas fa-cloud-upload-alt"></i>
                    <p>Upload new photo (leave empty to keep current)</p>
                    <input type="file" name="photo" id="photoInput" accept="image/*">
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Academic Info -->
<div class="form-card">
    <div class="form-card-header"><i class="fas fa-graduation-cap"></i><h3>Academic Information</h3></div>
    <div class="form-body">
        <div class="form-grid">
            <div class="form-group"><label class="form-label">Department</label>
                <select name="department_id" class="form-select"><option value="">Select Department</option>
                    <?php foreach ($departments as $d): ?><option value="<?= $d['id'] ?>" <?= sel($f['department_id'],$d['id']) ?>><?= sanitize($d['name']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="form-group"><label class="form-label">Designation <span class="req">*</span></label>
                <select name="designation" class="form-select" required>
                    <?php foreach (['Professor','Associate Professor','Assistant Professor','Head of Department','Dean','Guest Faculty','Visiting Faculty','Lecturer'] as $d): ?><option value="<?= $d ?>" <?= sel($f['designation'],$d) ?>><?= $d ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="form-group"><label class="form-label">Employment Type</label>
                <select name="employment_type" class="form-select"><?php foreach (['Regular','Contract','Visiting','Adjunct'] as $e): ?><option value="<?= $e ?>" <?= sel($f['employment_type'],$e) ?>><?= $e ?></option><?php endforeach; ?></select>
            </div>
            <div class="form-group"><label class="form-label">Status</label>
                <select name="status" class="form-select"><?php foreach (['Active','On Leave','Retired','Resigned'] as $s): ?><option value="<?= $s ?>" <?= sel($f['status'],$s) ?>><?= $s ?></option><?php endforeach; ?></select>
            </div>
            <div class="form-group"><label class="form-label">Date of Joining</label><input type="date" name="date_of_joining" class="form-input" value="<?= sanitize($f['date_of_joining']) ?>"></div>
            <div class="form-group"><label class="form-label">Date of Retirement</label><input type="date" name="date_of_retirement" class="form-input" value="<?= sanitize($f['date_of_retirement']) ?>"></div>
            <div class="form-group"><label class="form-label">Office Room</label><input type="text" name="office_room" class="form-input" value="<?= sanitize($f['office_room']) ?>"></div>
            <div class="form-group"><label class="form-label">Website URL</label><input type="url" name="website_url" class="form-input" value="<?= sanitize($f['website_url']) ?>"></div>
            <div class="form-group full"><label class="form-label">Biography</label><textarea name="bio" class="form-textarea" rows="4"><?= sanitize($f['bio']) ?></textarea></div>
        </div>
    </div>
</div>

<!-- Qualifications -->
<div class="form-card">
    <div class="form-card-header"><i class="fas fa-certificate"></i><h3>Qualifications</h3></div>
    <div class="form-body">
        <div id="qual_container">
            <?php if (empty($quals)): ?>
            <div class="dynamic-row">
                <button type="button" class="remove-row"><i class="fas fa-times"></i></button>
                <div class="form-grid">
                    <div class="form-group"><label class="form-label">Degree</label><input type="text" name="qual_degree[]" class="form-input" placeholder="e.g. Ph.D"></div>
                    <div class="form-group"><label class="form-label">Field of Study</label><input type="text" name="qual_field[]" class="form-input"></div>
                    <div class="form-group"><label class="form-label">Institution</label><input type="text" name="qual_institution[]" class="form-input"></div>
                    <div class="form-group"><label class="form-label">Year</label><input type="number" name="qual_year[]" class="form-input" min="1950" max="2099"></div>
                    <div class="form-group"><label class="form-label">Grade/CGPA</label><input type="text" name="qual_grade[]" class="form-input"></div>
                </div>
            </div>
            <?php else: ?>
            <?php foreach ($quals as $q): ?>
            <div class="dynamic-row">
                <button type="button" class="remove-row"><i class="fas fa-times"></i></button>
                <div class="form-grid">
                    <div class="form-group"><label class="form-label">Degree</label><input type="text" name="qual_degree[]" class="form-input" value="<?= sanitize($q['degree']) ?>"></div>
                    <div class="form-group"><label class="form-label">Field of Study</label><input type="text" name="qual_field[]" class="form-input" value="<?= sanitize($q['field_of_study']) ?>"></div>
                    <div class="form-group"><label class="form-label">Institution</label><input type="text" name="qual_institution[]" class="form-input" value="<?= sanitize($q['institution']) ?>"></div>
                    <div class="form-group"><label class="form-label">Year</label><input type="number" name="qual_year[]" class="form-input" value="<?= $q['year_of_passing'] ?>" min="1950" max="2099"></div>
                    <div class="form-group"><label class="form-label">Grade/CGPA</label><input type="text" name="qual_grade[]" class="form-input" value="<?= sanitize($q['grade_cgpa']) ?>"></div>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <button type="button" class="add-row-btn" data-add-row="qual"><i class="fas fa-plus"></i> Add Qualification</button>
        <template id="qual_template">
            <button type="button" class="remove-row"><i class="fas fa-times"></i></button>
            <div class="form-grid">
                <div class="form-group"><label class="form-label">Degree</label><input type="text" name="qual_degree[]" class="form-input" placeholder="e.g. Ph.D"></div>
                <div class="form-group"><label class="form-label">Field of Study</label><input type="text" name="qual_field[]" class="form-input"></div>
                <div class="form-group"><label class="form-label">Institution</label><input type="text" name="qual_institution[]" class="form-input"></div>
                <div class="form-group"><label class="form-label">Year</label><input type="number" name="qual_year[]" class="form-input" min="1950" max="2099"></div>
                <div class="form-group"><label class="form-label">Grade/CGPA</label><input type="text" name="qual_grade[]" class="form-input"></div>
            </div>
        </template>
    </div>
</div>

<!-- Research Areas -->
<div class="form-card">
    <div class="form-card-header"><i class="fas fa-flask"></i><h3>Research Areas</h3></div>
    <div class="form-body">
        <div id="research_container">
            <?php if (empty($research)): ?>
            <div class="dynamic-row">
                <button type="button" class="remove-row"><i class="fas fa-times"></i></button>
                <div class="form-grid">
                    <div class="form-group col-2"><label class="form-label">Area</label><input type="text" name="research_area[]" class="form-input" placeholder="Research area"></div>
                    <div class="form-group"><label class="form-label">Type</label><select name="research_type[]" class="form-select"><option>Research Interest</option><option>Specialization</option></select></div>
                </div>
            </div>
            <?php else: ?>
            <?php foreach ($research as $r): ?>
            <div class="dynamic-row">
                <button type="button" class="remove-row"><i class="fas fa-times"></i></button>
                <div class="form-grid">
                    <div class="form-group col-2"><label class="form-label">Area</label><input type="text" name="research_area[]" class="form-input" value="<?= sanitize($r['area']) ?>"></div>
                    <div class="form-group"><label class="form-label">Type</label><select name="research_type[]" class="form-select"><option <?= sel($r['type'],'Research Interest') ?>>Research Interest</option><option value="Specialization" <?= sel($r['type'],'Specialization') ?>>Specialization</option></select></div>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <button type="button" class="add-row-btn" data-add-row="research"><i class="fas fa-plus"></i> Add Area</button>
        <template id="research_template"><button type="button" class="remove-row"><i class="fas fa-times"></i></button><div class="form-grid"><div class="form-group col-2"><label class="form-label">Area</label><input type="text" name="research_area[]" class="form-input" placeholder="Research area"></div><div class="form-group"><label class="form-label">Type</label><select name="research_type[]" class="form-select"><option>Research Interest</option><option>Specialization</option></select></div></div></template>
    </div>
</div>

<!-- Courses -->
<div class="form-card">
    <div class="form-card-header"><i class="fas fa-chalkboard-teacher"></i><h3>Courses Taught</h3></div>
    <div class="form-body">
        <div id="courses_container">
            <?php foreach ((!empty($courses) ? $courses : [[]]) as $c): ?>
            <div class="dynamic-row">
                <button type="button" class="remove-row"><i class="fas fa-times"></i></button>
                <div class="form-grid">
                    <div class="form-group"><label class="form-label">Course Code</label><input type="text" name="course_code[]" class="form-input" value="<?= sanitize($c['course_code']??'') ?>"></div>
                    <div class="form-group col-2"><label class="form-label">Course Name</label><input type="text" name="course_name[]" class="form-input" value="<?= sanitize($c['course_name']??'') ?>"></div>
                    <div class="form-group"><label class="form-label">Level</label><select name="course_level[]" class="form-select"><?php foreach (['UG','PG','Ph.D','Diploma','Certificate'] as $l): ?><option <?= isset($c['level'])&&sel($c['level'],$l)?'selected':'' ?>><?= $l ?></option><?php endforeach; ?></select></div>
                    <div class="form-group"><label class="form-label">Semester</label><input type="text" name="course_semester[]" class="form-input" value="<?= sanitize($c['semester']??'') ?>"></div>
                    <div class="form-group"><label class="form-label">Academic Year</label><input type="text" name="course_year[]" class="form-input" value="<?= sanitize($c['academic_year']??'') ?>"></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <button type="button" class="add-row-btn" data-add-row="courses"><i class="fas fa-plus"></i> Add Course</button>
        <template id="courses_template"><button type="button" class="remove-row"><i class="fas fa-times"></i></button><div class="form-grid"><div class="form-group"><label class="form-label">Course Code</label><input type="text" name="course_code[]" class="form-input"></div><div class="form-group col-2"><label class="form-label">Course Name</label><input type="text" name="course_name[]" class="form-input"></div><div class="form-group"><label class="form-label">Level</label><select name="course_level[]" class="form-select"><option>UG</option><option>PG</option><option>Ph.D</option></select></div><div class="form-group"><label class="form-label">Semester</label><input type="text" name="course_semester[]" class="form-input"></div><div class="form-group"><label class="form-label">Academic Year</label><input type="text" name="course_year[]" class="form-input"></div></div></template>
    </div>
</div>

<!-- Publications (condensed for edit) -->
<div class="form-card">
    <div class="form-card-header"><i class="fas fa-book-open"></i><h3>Publications</h3></div>
    <div class="form-body">
        <div id="pub_container">
            <?php foreach ((!empty($pubs) ? $pubs : [[]]) as $p): ?>
            <div class="dynamic-row">
                <button type="button" class="remove-row"><i class="fas fa-times"></i></button>
                <div class="form-grid">
                    <div class="form-group"><label class="form-label">Type</label><select name="pub_type[]" class="form-select"><?php foreach (['Journal Article','Conference Paper','Book','Book Chapter','Patent','Technical Report','Thesis'] as $t): ?><option value="<?= $t ?>" <?= isset($p['type'])&&sel($p['type'],$t)?'selected':'' ?>><?= $t ?></option><?php endforeach; ?></select></div>
                    <div class="form-group col-2"><label class="form-label">Title</label><input type="text" name="pub_title[]" class="form-input" value="<?= sanitize($p['title']??'') ?>"></div>
                    <div class="form-group"><label class="form-label">Year</label><input type="number" name="pub_year[]" class="form-input" value="<?= $p['year']??'' ?>" min="1970" max="2099"></div>
                    <div class="form-group col-2"><label class="form-label">Authors</label><input type="text" name="pub_authors[]" class="form-input" value="<?= sanitize($p['authors']??'') ?>"></div>
                    <div class="form-group col-2"><label class="form-label">Journal/Conference</label><input type="text" name="pub_journal[]" class="form-input" value="<?= sanitize($p['journal_conference']??'') ?>"></div>
                    <div class="form-group"><label class="form-label">DOI</label><input type="text" name="pub_doi[]" class="form-input" value="<?= sanitize($p['doi']??'') ?>"></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <button type="button" class="add-row-btn" data-add-row="pub"><i class="fas fa-plus"></i> Add Publication</button>
        <template id="pub_template"><button type="button" class="remove-row"><i class="fas fa-times"></i></button><div class="form-grid"><div class="form-group"><label class="form-label">Type</label><select name="pub_type[]" class="form-select"><option>Journal Article</option><option>Conference Paper</option><option>Book</option><option>Book Chapter</option><option>Patent</option></select></div><div class="form-group col-2"><label class="form-label">Title</label><input type="text" name="pub_title[]" class="form-input"></div><div class="form-group"><label class="form-label">Year</label><input type="number" name="pub_year[]" class="form-input"></div><div class="form-group col-2"><label class="form-label">Authors</label><input type="text" name="pub_authors[]" class="form-input"></div><div class="form-group col-2"><label class="form-label">Journal/Conference</label><input type="text" name="pub_journal[]" class="form-input"></div><div class="form-group"><label class="form-label">DOI</label><input type="text" name="pub_doi[]" class="form-input"></div></div></template>
    </div>
</div>

<!-- Submit Bar -->
<div class="form-submit-bar">
    <div style="display:flex; align-items:center; gap:12px;">
        <a href="<?= BASE_URL ?>/faculty-profile.php?id=<?= $id ?>" target="_blank" class="btn btn-ghost btn-sm"><i class="fas fa-eye"></i> Preview</a>
        <a href="faculty.php?delete=<?= $id ?>" class="btn btn-danger btn-sm confirm-delete"><i class="fas fa-trash"></i> Delete</a>
    </div>
    <div style="display:flex; gap:10px;">
        <a href="faculty.php" class="btn btn-ghost">Cancel</a>
        <button type="submit" class="btn btn-primary btn-lg"><i class="fas fa-save"></i> Update Faculty</button>
    </div>
</div>
</form>

<script>
document.querySelectorAll('[data-add-row]').forEach(btn => {
    btn.addEventListener('click', () => {
        const key = btn.dataset.addRow;
        const template = document.getElementById(key + '_template');
        const container = document.getElementById(key + '_container');
        if (!template || !container) return;
        const div = document.createElement('div');
        div.className = 'dynamic-row';
        div.innerHTML = template.innerHTML;
        container.appendChild(div);
        div.querySelectorAll('.remove-row').forEach(rb => { rb.addEventListener('click', () => rb.closest('.dynamic-row').remove()); });
    });
});
document.querySelectorAll('.remove-row').forEach(btn => { btn.addEventListener('click', () => btn.closest('.dynamic-row').remove()); });
const photoInput = document.getElementById('photoInput');
const photoPreview = document.getElementById('photoPreview');
if (photoInput) {
    photoInput.addEventListener('change', e => {
        const file = e.target.files[0];
        if (file) { const reader = new FileReader(); reader.onload = ev => { photoPreview.src = ev.target.result; photoPreview.style.display='block'; }; reader.readAsDataURL(file); }
    });
}
</script>

<?php include __DIR__ . '/admin-footer.php'; ?>
