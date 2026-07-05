<?php
ob_start();
session_start();
require_once 'includes/config.php';
requireRole('teacher');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
$db = getDB();
$teacher=$_SESSION['full_name'];
$dept=$_SESSION['department'];

$uploadMsg=''; $uploadErr='';

// Handle upload
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['upload_note'])){
  $title   = trim($_POST['title']       ?? '');
  $desc    = trim($_POST['description'] ?? '');
  $udept   = $_POST['department']       ?? '';
  $sem     = (int)($_POST['semester']   ?? 1);
  $subject = trim($_POST['subject']     ?? '');
  $depts   = array_keys(DEPT_SUBJECTS);

  if(!$title || !in_array($udept,$depts) || !$sem || !$subject){
    $uploadErr = 'Please fill all required fields.';
  } elseif(empty($_FILES['pdf_file']['name'])){
    $uploadErr = 'Please choose a PDF file.';
  } elseif($_FILES['pdf_file']['error'] !== UPLOAD_ERR_OK){
    $uploadErr = 'File upload failed (error code '.$_FILES['pdf_file']['error'].'). Check php.ini upload_max_filesize.';
  } else {
    $file = $_FILES['pdf_file'];
    $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $mime = mime_content_type($file['tmp_name']);
    if($ext !== 'pdf' || $mime !== 'application/pdf'){
      $uploadErr = 'Only PDF files are allowed.';
    } else {
      $filename = uniqid('note_') . '.pdf';
      $dest     = UPLOAD_DIR . $filename;
      if(!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);
      if(move_uploaded_file($file['tmp_name'], $dest)){
        $origName = basename($file['name']);
        $size     = (int)$file['size'];
        $tid      = (int)$_SESSION['user_id'];
        $ins = $db->prepare('INSERT INTO notes (teacher_id,title,description,department,semester,subject,filename,original_name,file_size) VALUES (?,?,?,?,?,?,?,?,?)');
        $ins->bind_param('isssisssi', $tid, $title, $desc, $udept, $sem, $subject, $filename, $origName, $size);
        if($ins->execute()){
          // PRG pattern — redirect so page refresh never re-submits
          $_SESSION['upload_success'] = 'Note "'.$title.'" uploaded successfully!';
          header('Location: teacher_dashboard.php');
          exit;
        } else {
          $uploadErr = 'Database error: ' . $db->error;
          @unlink($dest);
        }
      } else {
        $uploadErr = 'Could not save file. Check uploads folder permissions.';
      }
    }
  }
}

// Handle delete
if(isset($_GET['delete'])){
  $nid = (int)$_GET['delete'];
  $stmt = $db->prepare('SELECT filename FROM notes WHERE id=? AND teacher_id=?');
  $stmt->bind_param('ii', $nid, $_SESSION['user_id']); $stmt->execute();
  $row = $stmt->get_result()->fetch_assoc();
  if($row){
    @unlink(UPLOAD_DIR . $row['filename']);
    $d = $db->prepare('DELETE FROM notes WHERE id=? AND teacher_id=?');
    $d->bind_param('ii', $nid, $_SESSION['user_id']); $d->execute();
  }
  header('Location: teacher_dashboard.php'); exit;
}

// Pick up success message after PRG redirect
if(!empty($_SESSION['upload_success'])){
  $uploadMsg = $_SESSION['upload_success'];
  unset($_SESSION['upload_success']);
}

// Fetch notes
$stmt = $db->prepare('SELECT * FROM notes WHERE teacher_id=? ORDER BY created_at DESC');
$stmt->bind_param('i', $_SESSION['user_id']); $stmt->execute();
$myNotes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>LearnLoop – Teacher Dashboard</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<style>
:root{--bg:#fafdf9;--bg2:#f0fdf4;--bg3:#ecfdf5;--card:#fff;--card2:#f0fdf4;--border:#d1fae5;--border2:#a7f3d0;--text:#111827;--muted:#6b7280;--muted2:#9ca3af;--c1:#059669;--c2:#047857;--c3:#f59e0b;--grad:linear-gradient(135deg,#059669,#047857);--font-h:'Outfit',sans-serif;--font-b:'Inter',sans-serif;}
*{box-sizing:border-box;} body{background:var(--bg);color:var(--text);font-family:var(--font-b);min-height:100vh;}
.ll-nav{background:#fff;border-bottom:1px solid var(--border);padding:0 24px;height:62px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:100;box-shadow:0 1px 4px rgba(5,150,105,.06);}
.nav-brand{display:flex;align-items:center;gap:11px;text-decoration:none;}
.nav-icon{width:36px;height:36px;background:linear-gradient(135deg,#059669,#047857);border-radius:10px;display:flex;align-items:center;justify-content:center;}
.nav-icon i{font-size:16px;color:#fff;}
.nav-logo{font-family:var(--font-h);font-size:1.25rem;font-weight:800;letter-spacing:-.4px;}
.nav-logo .learn{color:#111827;} .nav-logo .loop{color:#059669;}
.nav-right{display:flex;align-items:center;gap:12px;}
.nav-badge{padding:4px 12px;border-radius:20px;font-size:.73rem;font-weight:600;font-family:var(--font-h);}
.badge-teacher{background:#d1fae5;color:#065f46;border:1px solid #a7f3d0;}
.nav-user{font-size:.85rem;color:var(--muted);}
.btn-back,.btn-logout{padding:7px 14px;background:transparent;border:1px solid var(--border2);border-radius:8px;color:var(--muted);font-size:.8rem;cursor:pointer;transition:all .2s;font-family:var(--font-b);text-decoration:none;display:flex;align-items:center;gap:5px;}
.btn-back:hover{border-color:var(--c1);color:var(--c1);background:#f0fdf4;}
.btn-logout:hover{border-color:#dc2626;color:#dc2626;background:#fef2f2;}
.dept-nav{background:var(--bg2);border-bottom:1px solid var(--border);padding:0 24px;display:flex;gap:2px;overflow-x:auto;}
.dept-tab{padding:13px 20px;font-size:.83rem;font-weight:600;font-family:var(--font-h);color:var(--muted2);cursor:pointer;border-bottom:2px solid transparent;white-space:nowrap;background:none;border-top:none;border-left:none;border-right:none;transition:all .2s;}
.dept-tab.active{color:var(--c1);border-bottom-color:var(--c1);}
.dept-tab:hover:not(.active){color:var(--text);}
.main-wrap{max-width:1200px;margin:0 auto;padding:30px 24px;}
.page-title{font-family:var(--font-h);font-size:1.75rem;font-weight:800;margin-bottom:4px;}
.page-title .hl{color:var(--c1);}
.page-sub{color:var(--muted);font-size:.88rem;margin-bottom:28px;}
.stats-row{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:26px;}
@media(max-width:640px){.stats-row{grid-template-columns:1fr;}}
.stat-card{background:var(--card);border:1px solid var(--border);border-radius:14px;padding:16px 20px;box-shadow:0 1px 4px rgba(5,150,105,.05);}
.stat-label{font-size:.7rem;text-transform:uppercase;letter-spacing:.1em;color:var(--muted);font-weight:600;margin-bottom:6px;}
.stat-value{font-family:var(--font-h);font-size:1.75rem;font-weight:800;}
.sv1{color:#059669;} .sv2{color:#f59e0b;} .sv3{color:#0284c7;}
.upload-card{background:var(--card);border:1px solid var(--border);border-radius:16px;padding:26px;margin-bottom:28px;box-shadow:0 1px 4px rgba(5,150,105,.05);}
.upload-card h5{font-family:var(--font-h);font-size:1rem;font-weight:700;margin-bottom:18px;display:flex;align-items:center;gap:8px;color:var(--text);}
.upload-card h5 i{color:var(--c1);}
.field-row{display:grid;grid-template-columns:1fr 1fr;gap:14px;}
@media(max-width:640px){.field-row{grid-template-columns:1fr;}}
.field-group{display:flex;flex-direction:column;gap:5px;}
.field-label{font-size:.7rem;font-weight:600;color:var(--muted);letter-spacing:.1em;text-transform:uppercase;}
.ll-input{width:100%;padding:10px 13px;background:var(--bg2);border:1px solid var(--border);border-radius:9px;color:var(--text);font-family:var(--font-b);font-size:.9rem;outline:none;transition:all .2s;}
.ll-input:focus{border-color:var(--c1);background:#f0fdf4;box-shadow:0 0 0 3px rgba(5,150,105,.1);}
.ll-input::placeholder{color:var(--muted2);}
select.ll-input{cursor:pointer;} select.ll-input option{background:#fff;}
textarea.ll-input{resize:vertical;min-height:70px;}
.file-zone{border:1.5px dashed var(--border2);border-radius:9px;padding:20px;text-align:center;cursor:pointer;transition:all .2s;position:relative;}
.file-zone:hover{border-color:var(--c1);background:#f0fdf4;}
.file-zone input{position:absolute;inset:0;opacity:0;cursor:pointer;width:100%;height:100%;}
.file-zone i{font-size:26px;color:var(--muted2);margin-bottom:6px;}
.file-zone p{font-size:.82rem;color:var(--muted);margin:0;}
.file-zone .file-name{font-size:.8rem;color:var(--c1);margin-top:5px;font-weight:600;}
.btn-upload{padding:11px 28px;background:var(--grad);border:none;border-radius:9px;color:#fff;font-family:var(--font-h);font-size:.93rem;font-weight:700;cursor:pointer;transition:all .2s;margin-top:16px;box-shadow:0 3px 12px rgba(5,150,105,.25);}
.btn-upload:hover{transform:translateY(-1px);box-shadow:0 6px 20px rgba(5,150,105,.35);}
.btn-upload:disabled{opacity:.6;cursor:not-allowed;transform:none;}
.alert-msg{padding:10px 13px;border-radius:9px;font-size:.83rem;margin-bottom:14px;}
.alert-error{background:#fef2f2;border:1px solid #fecaca;color:#991b1b;}
.alert-success{background:#f0fdf4;border:1px solid #bbf7d0;color:#14532d;}
.section-title{font-family:var(--font-h);font-size:.95rem;font-weight:700;margin-bottom:14px;display:flex;align-items:center;gap:7px;color:var(--muted);}
.section-title span{color:var(--text);}
.notes-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:14px;}
.note-card{background:var(--card);border:1px solid var(--border);border-radius:13px;padding:16px;transition:all .2s;box-shadow:0 1px 3px rgba(5,150,105,.04);}
.note-card:hover{border-color:var(--border2);box-shadow:0 4px 16px rgba(5,150,105,.08);transform:translateY(-2px);}
.note-header{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:8px;}
.note-title{font-family:var(--font-h);font-size:.92rem;font-weight:700;color:var(--text);flex:1;margin-right:8px;}
.note-badge{font-size:.7rem;font-weight:700;padding:3px 8px;border-radius:6px;background:#d1fae5;color:#065f46;white-space:nowrap;}
.note-meta{font-size:.76rem;color:var(--muted);display:flex;flex-wrap:wrap;gap:7px;margin-bottom:11px;}
.note-meta span{display:flex;align-items:center;gap:3px;}
.note-actions{display:flex;gap:7px;}
.btn-sm{padding:5px 12px;border-radius:7px;font-size:.76rem;font-weight:600;cursor:pointer;border:none;transition:all .18s;font-family:var(--font-b);}
.btn-view{background:#dbeafe;color:#1e40af;}
.btn-view:hover{background:#bfdbfe;}
.btn-dl{background:#d1fae5;color:#065f46;}
.btn-dl:hover{background:#a7f3d0;}
.btn-del{background:#fee2e2;color:#991b1b;}
.btn-del:hover{background:#fecaca;}
.empty-state{text-align:center;padding:50px;color:var(--muted);}
.empty-state i{font-size:40px;margin-bottom:12px;color:var(--muted2);}
</style>
</head>
<body>
<nav class="ll-nav">
  <a class="nav-brand" href="teacher_dashboard.php">
    <div class="nav-icon"><i class="fas fa-book-open"></i></div>
    <div class="nav-logo"><span class="learn">Learn</span><span class="loop">Loop</span></div>
  </a>
  <div class="nav-right">
    <a href="javascript:void(0)" onclick="goBack()" class="btn-back"><i class="fas fa-arrow-left"></i>Back</a>
    <span class="nav-badge badge-teacher"><i class="fas fa-chalkboard-teacher me-1"></i>Teacher</span>
    <span class="nav-user"><?php echo htmlspecialchars($teacher); ?></span>
    <form method="POST" action="auth.php" style="margin:0">
      <input type="hidden" name="action" value="logout">
      <button type="submit" class="btn-logout"><i class="fas fa-sign-out-alt me-1"></i>Logout</button>
    </form>
  </div>
</nav>

<div class="dept-nav">
  <?php foreach(array_keys(DEPT_SUBJECTS) as $d): ?>
  <button class="dept-tab <?php echo $d===$dept?'active':''; ?>" onclick="filterDept('<?php echo $d; ?>')"><?php echo $d; ?></button>
  <?php endforeach; ?>
</div>

<div class="main-wrap">
  <h1 class="page-title">Upload <span class="hl">Notes</span></h1>
  <p class="page-sub">Upload PDF notes for students. They will see notes filtered by their department &amp; semester.</p>

  <?php
  $total    = count($myNotes);
  $totalDl  = array_sum(array_column($myNotes,'downloads'));
  $deptsCov = count(array_unique(array_column($myNotes,'department')));
  ?>
  <div class="stats-row">
    <div class="stat-card"><div class="stat-label">Notes Uploaded</div><div class="stat-value sv1"><?php echo $total; ?></div></div>
    <div class="stat-card"><div class="stat-label">Total Downloads</div><div class="stat-value sv2"><?php echo $totalDl; ?></div></div>
    <div class="stat-card"><div class="stat-label">Departments Covered</div><div class="stat-value sv3"><?php echo $deptsCov; ?></div></div>
  </div>

  <div class="upload-card">
    <h5><i class="fas fa-cloud-upload-alt"></i> Upload PDF Note</h5>

    <?php if($uploadErr): ?>
      <div class="alert-msg alert-error"><i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($uploadErr); ?></div>
    <?php endif; ?>
    <?php if($uploadMsg): ?>
      <div class="alert-msg alert-success"><i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($uploadMsg); ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" autocomplete="off" onsubmit="return handleUpload(this)">
      <input type="hidden" name="upload_note" value="1">

      <div class="field-group" style="margin-bottom:14px;">
        <label class="field-label">Title *</label>
        <input type="text" name="title" class="ll-input" placeholder="e.g. Data Structures – Unit 3 Notes" required>
      </div>

      <div class="field-row" style="margin-bottom:14px;">
        <div class="field-group">
          <label class="field-label">Department *</label>
          <select name="department" id="uploadDept" class="ll-input" required onchange="updateSubjects()">
            <option value="">Select Department</option>
            <?php foreach(array_keys(DEPT_SUBJECTS) as $d): ?>
            <option value="<?php echo $d; ?>"><?php echo $d; ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field-group">
          <label class="field-label">Semester *</label>
          <select name="semester" class="ll-input" required>
            <?php for($i=1;$i<=6;$i++): ?>
            <option value="<?php echo $i; ?>">Semester <?php echo $i; ?></option>
            <?php endfor; ?>
          </select>
        </div>
      </div>

      <div class="field-row" style="margin-bottom:14px;">
        <div class="field-group">
          <label class="field-label">Subject *</label>
          <select name="subject" id="subjectSelect" class="ll-input" required>
            <option value="">Select department first</option>
          </select>
        </div>
        <div class="field-group">
          <label class="field-label">Description (optional)</label>
          <input type="text" name="description" class="ll-input" placeholder="Brief description">
        </div>
      </div>

      <div class="field-group">
        <label class="field-label">PDF File *</label>
        <div class="file-zone" id="fileZone">
          <input type="file" name="pdf_file" id="pdfFile" accept=".pdf" onchange="showFileName(this)">
          <i class="fas fa-file-pdf"></i>
          <p>Click to choose a PDF file</p>
          <div class="file-name" id="fileNameDisplay"></div>
        </div>
      </div>

      <button type="submit" id="uploadBtn" class="btn-upload">
        <i class="fas fa-upload me-2"></i>Upload Note
      </button>
    </form>
  </div>

  <div class="section-title">
    <i class="fas fa-layer-group" style="color:var(--c1)"></i>
    <span>My Uploaded Notes</span>&nbsp;·&nbsp;<?php echo $total; ?> total
  </div>

  <?php if(empty($myNotes)): ?>
  <div class="empty-state">
    <div><i class="fas fa-inbox"></i></div>
    <p>No notes uploaded yet.</p>
  </div>
  <?php else: ?>
  <div class="notes-grid" id="notesGrid">
    <?php foreach($myNotes as $n): ?>
    <div class="note-card" data-dept="<?php echo $n['department']; ?>">
      <div class="note-header">
        <div class="note-title"><?php echo htmlspecialchars($n['title']); ?></div>
        <div class="note-badge"><?php echo $n['department']; ?> · Sem <?php echo $n['semester']; ?></div>
      </div>
      <div class="note-meta">
        <span><i class="fas fa-book-reader"></i><?php echo htmlspecialchars($n['subject']); ?></span>
        <span><i class="fas fa-download"></i><?php echo $n['downloads']; ?> downloads</span>
        <span><i class="fas fa-calendar"></i><?php echo date('d M Y',strtotime($n['created_at'])); ?></span>
      </div>
      <div class="note-actions">
        <a href="<?php echo UPLOAD_URL.$n['filename']; ?>" target="_blank" class="btn-sm btn-view">
          <i class="fas fa-eye me-1"></i>View
        </a>
        <a href="download.php?id=<?php echo $n['id']; ?>" class="btn-sm btn-dl">
          <i class="fas fa-download me-1"></i>Download
        </a>
        <a href="teacher_dashboard.php?delete=<?php echo $n['id']; ?>" class="btn-sm btn-del"
           onclick="return confirm('Delete this note?')">
          <i class="fas fa-trash me-1"></i>Delete
        </a>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>

<script>
const subjects = <?php echo json_encode(DEPT_SUBJECTS); ?>;

function updateSubjects(){
  const dept = document.getElementById('uploadDept').value;
  const sel  = document.getElementById('subjectSelect');
  sel.innerHTML = '<option value="">Select subject</option>';
  if(dept && subjects[dept]){
    subjects[dept].forEach(s => {
      const o = document.createElement('option');
      o.value = s; o.textContent = s;
      sel.appendChild(o);
    });
  }
}

function showFileName(input){
  document.getElementById('fileNameDisplay').textContent = input.files[0] ? input.files[0].name : '';
}

function filterDept(dept){
  document.querySelectorAll('.dept-tab').forEach(t =>
    t.classList.toggle('active', t.textContent.trim() === dept)
  );
  document.querySelectorAll('.note-card').forEach(c =>
    c.style.display = (dept === '' || c.dataset.dept === dept) ? 'block' : 'none'
  );
}

function handleUpload(form){
  const fileInput = document.getElementById('pdfFile');
  if(!fileInput.files || fileInput.files.length === 0){
    alert('Please choose a PDF file first.');
    return false;
  }
  const btn = document.getElementById('uploadBtn');
  btn.disabled = true;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Uploading...';
  return true;
}

function goBack(){
  if(document.referrer && document.referrer !== window.location.href){
    history.back();
  } else {
    window.location.href = 'index.php';
  }
}
</script>
</body>
</html>
