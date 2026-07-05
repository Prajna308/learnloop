<?php
session_start();
require_once 'includes/config.php';
requireRole('student');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
$db=getDB();
$uid=$_SESSION['user_id'];
$dept=$_SESSION['department'];
$sem=(int)($_SESSION['semester']??1);
$uname=$_SESSION['full_name'];

if(isset($_GET['bookmark'])){
  $nid=(int)$_GET['bookmark'];
  $chk=$db->prepare('SELECT id FROM bookmarks WHERE student_id=? AND note_id=?');
  $chk->bind_param('ii',$uid,$nid); $chk->execute();
  if($chk->get_result()->num_rows>0){
    $del=$db->prepare('DELETE FROM bookmarks WHERE student_id=? AND note_id=?');
    $del->bind_param('ii',$uid,$nid); $del->execute();
  } else {
    $ins=$db->prepare('INSERT IGNORE INTO bookmarks (student_id,note_id) VALUES (?,?)');
    $ins->bind_param('ii',$uid,$nid); $ins->execute();
  }
  $qs=array_diff_key($_GET,['bookmark'=>1]);
  header('Location: student_dashboard.php'.($qs?'?'.http_build_query($qs):'')); exit;
}

$filterSem=isset($_GET['sem'])?(int)$_GET['sem']:$sem;
$search=trim($_GET['search']??'');
$filterSubj=trim($_GET['subject']??'');
$showBm=isset($_GET['bookmarks'])&&$_GET['bookmarks']==='1';

$params=[$uid,$dept]; $types='is';
$sql='SELECT n.*,u.full_name AS teacher_name,(SELECT COUNT(*) FROM bookmarks WHERE student_id=? AND note_id=n.id) AS is_bookmarked FROM notes n JOIN users u ON n.teacher_id=u.id WHERE n.department=?';
if($filterSem>0){$sql.=' AND n.semester=?';$params[]=$filterSem;$types.='i';}
if($search){$sql.=' AND (n.title LIKE ? OR n.subject LIKE ?)';$params[]="%$search%";$params[]="%$search%";$types.='ss';}
if($filterSubj){$sql.=' AND n.subject=?';$params[]=$filterSubj;$types.='s';}
if($showBm){$sql.=' AND (SELECT COUNT(*) FROM bookmarks WHERE student_id=? AND note_id=n.id)>0';$params[]=$uid;$types.='i';}
$sql.=' ORDER BY n.created_at DESC';
$stmt=$db->prepare($sql); $stmt->bind_param($types,...$params); $stmt->execute();
$notes=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$ts=$db->prepare('SELECT COUNT(*) c FROM notes WHERE department=?'); $ts->bind_param('s',$dept); $ts->execute();
$totalNotes=(int)$ts->get_result()->fetch_assoc()['c'];
$bs=$db->prepare('SELECT COUNT(*) c FROM bookmarks WHERE student_id=?'); $bs->bind_param('i',$uid); $bs->execute();
$bmCount=(int)$bs->get_result()->fetch_assoc()['c'];
$deptSubjects=DEPT_SUBJECTS[$dept]??[];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>LearnLoop – Student Dashboard</title>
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
.badge-student{background:#dbeafe;color:#1e40af;border:1px solid #bfdbfe;}
.badge-dept{background:#d1fae5;color:#065f46;border:1px solid #a7f3d0;padding:4px 12px;border-radius:20px;font-size:.73rem;font-weight:600;font-family:var(--font-h);}
.nav-user{font-size:.85rem;color:var(--muted);}
.btn-back,.btn-logout{padding:7px 14px;background:transparent;border:1px solid var(--border2);border-radius:8px;color:var(--muted);font-size:.8rem;cursor:pointer;transition:all .2s;font-family:var(--font-b);text-decoration:none;display:flex;align-items:center;gap:5px;}
.btn-back:hover{border-color:var(--c1);color:var(--c1);background:#f0fdf4;}
.btn-logout:hover{border-color:#dc2626;color:#dc2626;background:#fef2f2;}
.dept-nav{background:var(--bg2);border-bottom:1px solid var(--border);padding:0 24px;display:flex;gap:2px;overflow-x:auto;}
.dept-tab{padding:13px 20px;font-size:.83rem;font-weight:600;font-family:var(--font-h);color:var(--muted2);border-bottom:2px solid transparent;background:none;border-top:none;border-left:none;border-right:none;cursor:default;}
.dept-tab.active{color:var(--c1);border-bottom-color:var(--c1);}
.main-wrap{max-width:1200px;margin:0 auto;padding:30px 24px;}
.page-title{font-family:var(--font-h);font-size:1.75rem;font-weight:800;margin-bottom:4px;}
.page-title .hl{color:var(--c1);}
.page-sub{color:var(--muted);font-size:.88rem;margin-bottom:26px;}
.stats-row{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:22px;}
@media(max-width:768px){.stats-row{grid-template-columns:repeat(2,1fr);}}
.stat-card{background:var(--card);border:1px solid var(--border);border-radius:13px;padding:14px 18px;box-shadow:0 1px 3px rgba(5,150,105,.04);}
.stat-label{font-size:.68rem;text-transform:uppercase;letter-spacing:.1em;color:var(--muted);font-weight:600;margin-bottom:5px;}
.stat-value{font-family:var(--font-h);font-size:1.65rem;font-weight:800;}
.sv1{color:#059669;} .sv2{color:#7c3aed;} .sv3{color:#0284c7;} .sv4{color:#f59e0b;}
/* SINGLE search bar */
.search-row{display:flex;gap:10px;margin-bottom:20px;flex-wrap:wrap;}
.search-wrap{flex:1;min-width:180px;position:relative;}
.search-wrap i{position:absolute;left:13px;top:50%;transform:translateY(-50%);color:var(--muted2);font-size:13px;}
.search-input{width:100%;padding:10px 13px 10px 36px;background:var(--card);border:1px solid var(--border);border-radius:9px;color:var(--text);font-family:var(--font-b);font-size:.9rem;outline:none;transition:all .2s;}
.search-input:focus{border-color:var(--c1);box-shadow:0 0 0 3px rgba(5,150,105,.1);}
.search-input::placeholder{color:var(--muted2);}
.filter-sel{padding:10px 13px;background:var(--card);border:1px solid var(--border);border-radius:9px;color:var(--text);font-family:var(--font-b);font-size:.86rem;outline:none;cursor:pointer;min-width:130px;}
.filter-sel:focus{border-color:var(--c1);}
.btn-search{padding:10px 20px;background:var(--grad);border:none;border-radius:9px;color:#fff;font-family:var(--font-h);font-size:.88rem;font-weight:700;cursor:pointer;box-shadow:0 2px 10px rgba(5,150,105,.2);transition:all .2s;}
.btn-search:hover{transform:translateY(-1px);box-shadow:0 4px 16px rgba(5,150,105,.3);}
.btn-bm{padding:10px 16px;background:transparent;border:1px solid var(--border2);border-radius:9px;color:var(--muted);font-family:var(--font-b);font-size:.86rem;cursor:pointer;transition:all .2s;display:flex;align-items:center;gap:5px;}
.btn-bm.active,.btn-bm:hover{border-color:var(--c3);color:var(--c3);background:#fffbeb;}
.results-label{font-size:.8rem;color:var(--muted);margin-bottom:14px;}
.results-label strong{color:var(--text);}
.notes-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:14px;}
.note-card{background:var(--card);border:1px solid var(--border);border-radius:13px;padding:16px;transition:all .2s;box-shadow:0 1px 3px rgba(5,150,105,.04);}
.note-card:hover{border-color:var(--border2);box-shadow:0 4px 16px rgba(5,150,105,.08);transform:translateY(-2px);}
.note-header{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:8px;}
.note-title{font-family:var(--font-h);font-size:.92rem;font-weight:700;color:var(--text);flex:1;margin-right:8px;}
.note-sem{font-size:.7rem;font-weight:700;padding:3px 8px;border-radius:6px;background:#d1fae5;color:#065f46;white-space:nowrap;}
.note-meta{font-size:.76rem;color:var(--muted);display:flex;flex-wrap:wrap;gap:7px;margin-bottom:5px;}
.note-meta span{display:flex;align-items:center;gap:3px;}
.note-desc{font-size:.8rem;color:var(--muted2);margin-bottom:11px;line-height:1.45;}
.note-actions{display:flex;gap:7px;flex-wrap:wrap;}
.btn-act{padding:6px 13px;border-radius:7px;font-size:.76rem;font-weight:600;cursor:pointer;border:none;transition:all .18s;font-family:var(--font-b);display:flex;align-items:center;gap:4px;text-decoration:none;}
.btn-view{background:#dbeafe;color:#1e40af;}
.btn-view:hover{background:#bfdbfe;}
.btn-dl{background:#d1fae5;color:#065f46;}
.btn-dl:hover{background:#a7f3d0;}
.btn-save{background:#f3f4f6;border:1px solid #e5e7eb;color:var(--muted);}
.btn-save.saved{background:#fffbeb;border-color:#fde68a;color:#92400e;}
.btn-save:hover{border-color:var(--c3);color:var(--c3);background:#fffbeb;}
.empty-state{text-align:center;padding:56px;color:var(--muted);}
.empty-state i{font-size:42px;margin-bottom:12px;color:var(--muted2);}
</style>
</head>
<body>
<nav class="ll-nav">
  <a class="nav-brand" href="student_dashboard.php">
    <div class="nav-icon"><i class="fas fa-book-open"></i></div>
    <div class="nav-logo"><span class="learn">Learn</span><span class="loop">Loop</span></div>
  </a>
  <div class="nav-right">
    <a href="javascript:void(0)" onclick="goBack()" class="btn-back"><i class="fas fa-arrow-left"></i>Back</a>
    <span class="nav-badge badge-student"><i class="fas fa-user-graduate me-1"></i>Student</span>
    <span class="badge-dept"><i class="fas fa-university me-1"></i><?php echo $dept; ?></span>
    <span class="nav-user"><?php echo htmlspecialchars($uname); ?></span>
    <form method="POST" action="auth.php" style="margin:0">
      <input type="hidden" name="action" value="logout">
      <button type="submit" class="btn-logout"><i class="fas fa-sign-out-alt me-1"></i>Logout</button>
    </form>
  </div>
</nav>
<div class="dept-nav">
  <?php foreach(array_keys(DEPT_SUBJECTS) as $d): ?>
  <button class="dept-tab <?php echo $d===$dept?'active':''; ?>" <?php echo $d!==$dept?'disabled':'' ?>><?php echo $d; ?></button>
  <?php endforeach; ?>
</div>
<div class="main-wrap">
  <h1 class="page-title">Find <span class="hl">Notes</span></h1>
  <p class="page-sub">Browse, search and download notes for your <strong><?php echo $dept; ?></strong> department.</p>
  <div class="stats-row">
    <div class="stat-card"><div class="stat-label">Total Notes (<?php echo $dept; ?>)</div><div class="stat-value sv1"><?php echo $totalNotes; ?></div></div>
    <div class="stat-card"><div class="stat-label">Subjects</div><div class="stat-value sv2"><?php echo count($deptSubjects); ?></div></div>
    <div class="stat-card"><div class="stat-label">Your Semester</div><div class="stat-value sv3"><?php echo $sem; ?></div></div>
    <div class="stat-card"><div class="stat-label">Bookmarked</div><div class="stat-value sv4"><?php echo $bmCount; ?></div></div>
  </div>
  <!-- SINGLE search bar -->
  <form method="GET" action="student_dashboard.php">
    <div class="search-row">
      <div class="search-wrap">
        <i class="fas fa-search"></i>
        <input type="text" name="search" class="search-input" placeholder="Search notes, subjects…" value="<?php echo htmlspecialchars($search); ?>">
      </div>
      <select name="sem" class="filter-sel">
        <option value="0">All Semesters</option>
        <?php for($i=1;$i<=6;$i++): ?><option value="<?php echo $i; ?>" <?php echo $filterSem===$i?'selected':''; ?>>Semester <?php echo $i; ?></option><?php endfor; ?>
      </select>
      <select name="subject" class="filter-sel">
        <option value="">All Subjects</option>
        <?php foreach($deptSubjects as $s): ?><option value="<?php echo $s; ?>" <?php echo $filterSubj===$s?'selected':''; ?>><?php echo $s; ?></option><?php endforeach; ?>
      </select>
      <button type="submit" class="btn-search"><i class="fas fa-search me-1"></i>Search</button>
      <a href="student_dashboard.php?bookmarks=1&sem=<?php echo $filterSem; ?>&search=<?php echo urlencode($search); ?>" class="btn-bm <?php echo $showBm?'active':''; ?>">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
        <?php echo $bmCount; ?>
      </a>
    </div>
  </form>
  <p class="results-label"><strong><?php echo count($notes); ?></strong> result<?php echo count($notes)!=1?'s':''; ?> for <strong><?php echo $dept; ?></strong><?php echo $filterSem?" · Semester $filterSem":' · All Semesters'; ?><?php echo $search?' · "'.htmlspecialchars($search).'"':''; ?><?php echo $showBm?' · Bookmarked':''; ?></p>
  <?php if(empty($notes)): ?>
  <div class="empty-state"><div><i class="fas fa-inbox"></i></div><p>No notes found. Try adjusting your filters.</p></div>
  <?php else: ?>
  <div class="notes-grid">
    <?php foreach($notes as $n): ?>
    <div class="note-card">
      <div class="note-header">
        <div class="note-title"><?php echo htmlspecialchars($n['title']); ?></div>
        <div class="note-sem">Sem <?php echo $n['semester']; ?></div>
      </div>
      <div class="note-meta">
        <span><i class="fas fa-book-reader"></i><?php echo htmlspecialchars($n['subject']); ?></span>
        <span><i class="fas fa-user-tie"></i><?php echo htmlspecialchars($n['teacher_name']); ?></span>
        <span><i class="fas fa-download"></i><?php echo $n['downloads']; ?></span>
        <span><i class="fas fa-calendar-alt"></i><?php echo date('d M Y',strtotime($n['created_at'])); ?></span>
      </div>
      <?php if($n['description']): ?><p class="note-desc"><?php echo htmlspecialchars($n['description']); ?></p><?php endif; ?>
      <div class="note-actions">
        <a href="<?php echo UPLOAD_URL.$n['filename']; ?>" target="_blank" class="btn-act btn-view"><i class="fas fa-eye"></i>View</a>
        <a href="download.php?id=<?php echo $n['id']; ?>" class="btn-act btn-dl"><i class="fas fa-download"></i>Download</a>
        <a href="student_dashboard.php?bookmark=<?php echo $n['id']; ?>&sem=<?php echo $filterSem; ?>&search=<?php echo urlencode($search); ?>&subject=<?php echo urlencode($filterSubj); ?><?php echo $showBm?'&bookmarks=1':''; ?>"
           class="btn-act btn-save <?php echo $n['is_bookmarked']?'saved':''; ?>">
          <svg width="12" height="12" viewBox="0 0 24 24" fill="<?php echo $n['is_bookmarked']?'currentColor':'none'; ?>" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
          <?php echo $n['is_bookmarked']?'Saved':'Save'; ?>
        </a>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
<script>
function goBack(){
  if(document.referrer && document.referrer !== window.location.href){
    history.back();
  } else {
    window.location.href='index.php';
  }
}
</script>
</body>
</html>
