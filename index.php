<?php
session_start();
if (!empty($_SESSION['user_id'])) {
    $redir = $_SESSION['role'] === 'teacher' ? 'teacher_dashboard.php' : 'student_dashboard.php';
    header("Location: $redir"); exit;
}
$tab = $_GET['tab'] ?? 'splash';
$authError   = $_SESSION['auth_error']   ?? '';
$authSuccess = $_SESSION['auth_success'] ?? '';
unset($_SESSION['auth_error'], $_SESSION['auth_success']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>LearnLoop – Notes Sharing Portal</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<style>
:root{
  --bg:#fafdf9; --bg2:#f0fdf4; --bg3:#ecfdf5;
  --card:#ffffff; --card2:#f0fdf4;
  --border:#d1fae5; --border2:#a7f3d0;
  --text:#111827; --muted:#6b7280; --muted2:#9ca3af;
  --c1:#059669; --c2:#047857; --c3:#f59e0b;
  --grad:linear-gradient(135deg,#059669,#047857);
  --font-h:'Outfit',sans-serif; --font-b:'Inter',sans-serif;
}
*{margin:0;padding:0;box-sizing:border-box;}
html,body{height:100%;}
body{background:var(--bg);color:var(--text);font-family:var(--font-b);min-height:100vh;overflow-x:hidden;}
.screen{display:none;min-height:100vh;} .screen.active{display:flex;}
 
/* BG */
.bg-canvas{position:fixed;inset:0;z-index:0;pointer-events:none;overflow:hidden;}
.bg-grid{position:absolute;inset:-60px;
  background-image:linear-gradient(rgba(5,150,105,.06) 1px,transparent 1px),
  linear-gradient(90deg,rgba(5,150,105,.06) 1px,transparent 1px);
  background-size:52px 52px;animation:gridDrift 22s linear infinite;}
@keyframes gridDrift{0%{transform:translate(0,0);}100%{transform:translate(52px,52px);}}
.orb{position:absolute;border-radius:50%;filter:blur(70px);animation:orbPulse ease-in-out infinite;}
.orb1{width:420px;height:420px;background:rgba(5,150,105,.10);top:-120px;left:-100px;animation-duration:14s;}
.orb2{width:320px;height:320px;background:rgba(4,120,87,.08);bottom:-80px;right:-60px;animation-duration:11s;animation-delay:-4s;}
.orb3{width:220px;height:220px;background:rgba(245,158,11,.07);top:40%;left:65%;animation-duration:9s;animation-delay:-6s;}
@keyframes orbPulse{0%,100%{transform:translate(0,0) scale(1);}33%{transform:translate(20px,-28px) scale(1.06);}66%{transform:translate(-14px,18px) scale(.95);}}
.pt{position:absolute;border-radius:50%;animation:ptFloat linear infinite;opacity:0;}
@keyframes ptFloat{0%{transform:translateY(105vh) scale(0);opacity:0;}8%{opacity:.7;}92%{opacity:.4;}100%{transform:translateY(-8vh) scale(1);opacity:0;}}
 
/* SPLASH */
#splash{align-items:center;justify-content:center;flex-direction:column;position:relative;}
.splash-content{position:relative;z-index:2;display:flex;flex-direction:column;align-items:center;text-align:center;padding:20px;}
.splash-logo{display:flex;align-items:center;gap:18px;animation:popIn .8s cubic-bezier(.34,1.56,.64,1) both;}
@keyframes popIn{from{opacity:0;transform:scale(.75) translateY(24px);}to{opacity:1;transform:scale(1) translateY(0);}}
.logo-icon{width:80px;height:80px;border-radius:24px;display:flex;align-items:center;justify-content:center;
  background:linear-gradient(135deg,#059669,#047857);
  animation:iconPulse 2.8s ease-in-out infinite;}
.logo-icon i{font-size:36px;color:#fff;}
@keyframes iconPulse{0%,100%{box-shadow:0 0 0 0 rgba(5,150,105,.4),0 10px 40px rgba(5,150,105,.3);}50%{box-shadow:0 0 0 14px rgba(5,150,105,0),0 10px 40px rgba(5,150,105,.5);}}
.logo-name{font-family:var(--font-h);font-size:3.8rem;font-weight:800;letter-spacing:-2px;line-height:1;}
.logo-name .learn{color:#111827;} .logo-name .loop{color:#059669;}
.splash-sub{margin-top:12px;font-size:.95rem;color:var(--muted);letter-spacing:.05em;animation:fadeSlide .7s .2s ease both;}
@keyframes fadeSlide{from{opacity:0;transform:translateY(12px);}to{opacity:1;transform:translateY(0);}}
.splash-quote{margin-top:28px;animation:fadeSlide .7s .35s ease both;max-width:500px;}
.splash-quote .q-text{font-family:var(--font-h);font-size:1.45rem;font-weight:700;line-height:1.35;color:var(--text);}
.splash-quote .hi{color:#059669;} .splash-quote .ho{color:#f59e0b;}
.splash-quote cite{display:block;margin-top:8px;font-size:.72rem;color:var(--muted2);font-style:normal;letter-spacing:.15em;text-transform:uppercase;}
.splash-divider{display:flex;align-items:center;gap:12px;margin-top:24px;animation:fadeSlide .7s .45s ease both;}
.dline{flex:1;max-width:70px;height:1px;background:linear-gradient(90deg,transparent,rgba(5,150,105,.4),transparent);}
.ddot{width:5px;height:5px;border-radius:50%;background:var(--c1);}
.splash-btn{margin-top:28px;padding:14px 52px;background:var(--grad);border:none;border-radius:14px;color:#fff;
  font-family:var(--font-h);font-size:1rem;font-weight:700;cursor:pointer;letter-spacing:.03em;
  box-shadow:0 6px 28px rgba(5,150,105,.35);
  animation:fadeSlide .7s .55s ease both;transition:transform .25s,box-shadow .25s;}
.splash-btn:hover{transform:translateY(-3px);box-shadow:0 12px 40px rgba(5,150,105,.45);}
@keyframes fadeOut{from{opacity:1;}to{opacity:0;transform:scale(1.03);}}
 
/* AUTH */
#auth{flex-direction:column;align-items:center;justify-content:center;padding:40px 20px;position:relative;background:var(--bg);}
.auth-logo{display:flex;flex-direction:column;align-items:center;margin-bottom:22px;animation:popIn .7s cubic-bezier(.34,1.56,.64,1) both;position:relative;z-index:2;}
.auth-logo-icon{width:54px;height:54px;background:linear-gradient(135deg,#059669,#047857);border-radius:16px;display:flex;align-items:center;justify-content:center;margin-bottom:10px;box-shadow:0 6px 20px rgba(5,150,105,.3);}
.auth-logo-icon i{font-size:24px;color:#fff;}
.auth-logo-name{font-family:var(--font-h);font-size:1.65rem;font-weight:800;letter-spacing:-.5px;}
.auth-logo-name .learn{color:#111827;} .auth-logo-name .loop{color:#059669;}
.auth-card{background:var(--card);border:1px solid var(--border);border-radius:22px;padding:30px;width:100%;max-width:430px;
  position:relative;z-index:2;box-shadow:0 8px 40px rgba(5,150,105,.08),0 1px 3px rgba(0,0,0,.06);
  animation:cardSlide .7s .08s cubic-bezier(.34,1.56,.64,1) both;}
@keyframes cardSlide{from{opacity:0;transform:translateY(24px) scale(.97);}to{opacity:1;transform:translateY(0) scale(1);}}
.auth-card::before{content:'';position:absolute;top:0;left:20px;right:20px;height:2px;border-radius:2px;background:var(--grad);}
.tab-row{display:flex;background:var(--bg2);border-radius:11px;padding:4px;margin-bottom:22px;border:1px solid var(--border);}
.tab-btn{flex:1;padding:9px;border:none;border-radius:8px;background:transparent;color:var(--muted);font-family:var(--font-h);font-size:.88rem;font-weight:600;cursor:pointer;transition:all .22s;}
.tab-btn.active{background:#fff;color:var(--text);border:1px solid var(--border2);box-shadow:0 1px 4px rgba(5,150,105,.1);}
.role-row{display:flex;gap:10px;margin-bottom:20px;}
.role-btn{flex:1;padding:10px 12px;border:1px solid var(--border);border-radius:11px;background:transparent;color:var(--muted);font-family:var(--font-b);font-size:.87rem;font-weight:500;cursor:pointer;transition:all .22s;display:flex;align-items:center;justify-content:center;gap:7px;}
.role-btn.active{border-color:var(--c1);color:var(--c1);background:#ecfdf5;}
.role-btn:hover:not(.active){border-color:var(--muted2);color:var(--text);}
.field-label{font-size:.7rem;font-weight:600;color:var(--muted);letter-spacing:.1em;text-transform:uppercase;margin-bottom:5px;margin-top:14px;}
.field-label:first-of-type{margin-top:0;}
.auth-input{width:100%;padding:11px 13px;background:var(--bg2);border:1px solid var(--border);border-radius:10px;color:var(--text);font-family:var(--font-b);font-size:.93rem;outline:none;transition:all .22s;}
.auth-input:focus{border-color:var(--c1);background:#f0fdf4;box-shadow:0 0 0 3px rgba(5,150,105,.12);}
.auth-input::placeholder{color:var(--muted2);}
select.auth-input{cursor:pointer;} select.auth-input option{background:#fff;}
.auth-submit{width:100%;margin-top:20px;padding:12px;background:var(--grad);border:none;border-radius:11px;color:#fff;font-family:var(--font-h);font-size:.98rem;font-weight:700;cursor:pointer;transition:all .22s;letter-spacing:.02em;box-shadow:0 4px 18px rgba(5,150,105,.3);}
.auth-submit:hover{transform:translateY(-2px);box-shadow:0 8px 28px rgba(5,150,105,.4);}
.auth-switch{margin-top:14px;text-align:center;font-size:.84rem;color:var(--muted);}
.auth-switch a{color:var(--c1);text-decoration:none;font-weight:600;cursor:pointer;}
.auth-switch a:hover{text-decoration:underline;}
.alert-msg{padding:10px 13px;border-radius:9px;font-size:.84rem;margin-bottom:14px;}
.alert-error{background:#fef2f2;border:1px solid #fecaca;color:#991b1b;}
.alert-success{background:#f0fdf4;border:1px solid #bbf7d0;color:#14532d;}
.sem-field{display:none;}
</style>
</head>
<body>
 
<div class="bg-canvas">
  <div class="bg-grid"></div>
  <div class="orb orb1"></div>
  <div class="orb orb2"></div>
  <div class="orb orb3"></div>
  <div id="particles"></div>
</div>
 
<!-- SPLASH -->
<div class="screen <?php echo $tab==='splash'?'active':''; ?>" id="splash">
  <div class="splash-content">
    <div class="splash-logo">
      <div class="logo-icon"><i class="fas fa-book-open"></i></div>
      <div class="logo-name"><span class="learn">Learn</span><span class="loop">Loop</span></div>
    </div>
    <p class="splash-sub">Notes Uploading &amp; Viewing Portal</p>
    <div class="splash-quote">
      <div class="q-text">Knowledge shared is knowledge <span class="hi">multiplied</span>,<br>not <span class="ho">divided.</span></div>
      <cite>— Learn Together, Grow Together</cite>
    </div>
    <div class="splash-divider"><div class="dline"></div><div class="ddot"></div><div class="dline"></div></div>
    <button class="splash-btn" onclick="showAuth()">
      <i class="fas fa-arrow-right me-2"></i>Get Started
    </button>
  </div>
</div>
 
<!-- AUTH -->
<div class="screen <?php echo $tab!=='splash'?'active':''; ?>" id="auth">
  <div class="auth-logo">
    <div class="auth-logo-icon"><i class="fas fa-book-open"></i></div>
    <div class="auth-logo-name"><span class="learn">Learn</span><span class="loop">Loop</span></div>
  </div>
 
  <div class="auth-card">
    <div class="tab-row">
      <button class="tab-btn <?php echo $tab==='signup'?'':'active'; ?>" onclick="switchTab('login')">Login</button>
      <button class="tab-btn <?php echo $tab==='signup'?'active':''; ?>" onclick="switchTab('signup')">Sign Up</button>
    </div>
 
    <?php if($authError): ?>
      <div class="alert-msg alert-error"><i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($authError); ?></div>
    <?php endif; ?>
    <?php if($authSuccess): ?>
      <div class="alert-msg alert-success"><i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($authSuccess); ?></div>
    <?php endif; ?>
 
    <!-- LOGIN FORM -->
    <div id="loginForm" style="display:<?php echo $tab==='signup'?'none':'block'; ?>">
      <div class="role-row">
        <button class="role-btn active" id="loginRoleStudent" onclick="setLoginRole('student')">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
          Student
        </button>
        <button class="role-btn" id="loginRoleTeacher" onclick="setLoginRole('teacher')">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>
          Teacher
        </button>
      </div>
      <form method="POST" action="auth.php" autocomplete="off">
        <input type="hidden" name="action" value="login">
        <input type="hidden" name="role" id="loginRole" value="student">
        <div class="field-label">Email</div>
        <input type="email" name="email" class="auth-input"
               placeholder="you@college.edu"
               autocomplete="off"
               value=""
               onfocus="this.removeAttribute('readonly')"
               readonly required>
        <div class="field-label">Password</div>
        <input type="password" name="password" class="auth-input"
               placeholder="••••••••"
               autocomplete="new-password" required>
        <button type="submit" class="auth-submit"><i class="fas fa-sign-in-alt me-2"></i>Sign In</button>
      </form>
      <p class="auth-switch">Don't have an account? <a onclick="switchTab('signup')">Sign up</a></p>
    </div>
 
    <!-- SIGNUP FORM -->
    <div id="signupForm" style="display:<?php echo $tab==='signup'?'block':'none'; ?>">
      <div class="role-row">
        <button class="role-btn active" id="signupRoleStudent" onclick="setSignupRole('student')">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
          Student
        </button>
        <button class="role-btn" id="signupRoleTeacher" onclick="setSignupRole('teacher')">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>
          Teacher
        </button>
      </div>
      <form method="POST" action="auth.php" autocomplete="off">
        <input type="hidden" name="action" value="signup">
        <input type="hidden" name="role" id="signupRole" value="student">
        <div class="field-label">Full Name</div>
        <input type="text" name="full_name" class="auth-input"
               placeholder="Your full name"
               autocomplete="off"
               value=""
               onfocus="this.removeAttribute('readonly')"
               readonly required>
        <div class="field-label">Email</div>
        <input type="email" name="email" class="auth-input"
               placeholder="you@college.edu"
               autocomplete="off"
               value=""
               onfocus="this.removeAttribute('readonly')"
               readonly required>
        <div class="field-label">Department</div>
        <select name="department" class="auth-input" required>
          <option value="">Select Department</option>
          <option>BBA</option>
          <option>BCA</option>
          <option>BCOM</option>
          <option>BSC</option>
          <option>BA</option>
        </select>
        <div class="field-label sem-field" id="semLabel">Semester</div>
        <select name="semester" class="auth-input sem-field" id="semSelect">
          <option value="1">Semester 1</option>
          <option value="2">Semester 2</option>
          <option value="3">Semester 3</option>
          <option value="4">Semester 4</option>
          <option value="5">Semester 5</option>
          <option value="6">Semester 6</option>
        </select>
        <div class="field-label">Password</div>
        <input type="password" name="password" class="auth-input"
               placeholder="Min 6 characters"
               autocomplete="new-password" required>
        <button type="submit" class="auth-submit"><i class="fas fa-user-plus me-2"></i>Create Account</button>
      </form>
      <p class="auth-switch">Already have an account? <a onclick="switchTab('login')">Login</a></p>
    </div>
  </div>
</div>
 
<script>
// Floating particles
(function(){
  const c = document.getElementById('particles');
  const cols = ['rgba(5,150,105,','rgba(4,120,87,','rgba(52,211,153,','rgba(245,158,11,','rgba(16,185,129,'];
  for(let i = 0; i < 24; i++){
    const p = document.createElement('div');
    p.className = 'pt';
    const s = Math.random() * 4 + 2;
    p.style.cssText = `width:${s}px;height:${s}px;left:${Math.random()*100}%;background:${cols[Math.floor(Math.random()*cols.length)]}${(Math.random()*.5+.3).toFixed(2)});animation-duration:${Math.random()*12+8}s;animation-delay:${Math.random()*10}s;position:absolute;`;
    c.appendChild(p);
  }
})();
 
// Force clear any browser-autofilled values after page load
document.addEventListener('DOMContentLoaded', function(){
  setTimeout(function(){
    document.querySelectorAll('input[autocomplete="off"]').forEach(function(el){
      el.value = '';
    });
  }, 200);
});
 
function showAuth(){
  const s = document.getElementById('splash');
  s.style.animation = 'fadeOut .28s ease forwards';
  setTimeout(() => {
    s.classList.remove('active');
    document.getElementById('auth').classList.add('active');
    switchTab('login');
  }, 260);
}
 
function switchTab(t){
  document.getElementById('loginForm').style.display  = t === 'login'  ? 'block' : 'none';
  document.getElementById('signupForm').style.display = t === 'signup' ? 'block' : 'none';
  document.querySelectorAll('.tab-btn').forEach((b, i) =>
    b.classList.toggle('active', i === (t === 'login' ? 0 : 1))
  );
  // Clear all text/email fields when switching tabs
  if(t === 'signup'){
    document.querySelectorAll('#signupForm input[type="text"], #signupForm input[type="email"], #signupForm input[type="password"]')
      .forEach(el => el.value = '');
  } else {
    document.querySelectorAll('#loginForm input[type="email"], #loginForm input[type="password"]')
      .forEach(el => el.value = '');
  }
}
 
function setLoginRole(r){
  document.getElementById('loginRole').value = r;
  ['Student','Teacher'].forEach(x =>
    document.getElementById('loginRole' + x).classList.toggle('active', r === x.toLowerCase())
  );
}
 
function setSignupRole(r){
  document.getElementById('signupRole').value = r;
  ['Student','Teacher'].forEach(x =>
    document.getElementById('signupRole' + x).classList.toggle('active', r === x.toLowerCase())
  );
  document.querySelectorAll('.sem-field').forEach(el =>
    el.style.display = r === 'student' ? 'block' : 'none'
  );
}
 
// Show semester fields by default (student is default)
document.querySelectorAll('.sem-field').forEach(el => el.style.display = 'block');
</script>
</body>
</html>