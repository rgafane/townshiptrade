<?php
require_once __DIR__ . '/../config.php';
startSecureSession();
requireRole('superadmin');
$user = currentUser();
$db   = getDB();

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'];

    if ($action === 'add_admin') {
        $name  = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $pass  = $_POST['password'] ?? '';
        $role  = $_POST['role'] ?? 'admin';
        if (!$name || !$email || !$pass) { echo json_encode(['success'=>false,'message'=>'All fields required']); exit; }
        if (!in_array($role, ['admin','superadmin'])) { echo json_encode(['success'=>false,'message'=>'Invalid role']); exit; }
        $hash = password_hash($pass, PASSWORD_BCRYPT);
        try {
            $db->prepare("INSERT INTO users (full_name,email,password_hash,role,is_active) VALUES (?,?,?,?,1)")->execute([$name,$email,$hash,$role]);
            echo json_encode(['success'=>true]);
        } catch(\PDOException $e) {
            echo json_encode(['success'=>false,'message'=>'Email already exists']);
        }
        exit;
    }
    if ($action === 'delete') {
        $id = (int)($_POST['user_id'] ?? 0);
        if ($id === (int)$user['id']) { echo json_encode(['success'=>false,'message'=>'Cannot delete yourself']); exit; }
        $db->prepare("DELETE FROM users WHERE id=? AND role IN ('admin','superadmin')")->execute([$id]);
        echo json_encode(['success'=>true]);
        exit;
    }
    echo json_encode(['success'=>false,'message'=>'Unknown action']);
    exit;
}

$admins = $db->query("SELECT id,full_name,email,role,is_active,created_at FROM users WHERE role IN ('admin','superadmin') ORDER BY created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Admin Accounts – TownshipTrade</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet"/>
  <style>
    :root{--teal-900:#0d4f5c;--teal-700:#0e7490;--teal-500:#06b6d4;--teal-50:#ecfeff;--white:#fff;--slate-50:#f8fafc;--slate-100:#f1f5f9;--slate-200:#e2e8f0;--slate-400:#94a3b8;--slate-500:#64748b;--slate-700:#334155;--slate-900:#0f172a;--red:#ef4444;--sidebar-w:240px}
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
    body{font-family:'Inter',sans-serif;background:var(--slate-50);color:var(--slate-700);display:flex;min-height:100vh}
    .sidebar{width:var(--sidebar-w);min-height:100vh;background:linear-gradient(180deg,var(--teal-900),var(--teal-700));display:flex;flex-direction:column;position:fixed;top:0;left:0;z-index:100}
    .sidebar-brand{padding:24px 20px 20px;border-bottom:1px solid rgba(255,255,255,.1)}
    .sidebar-brand h1{font-weight:900;font-size:1.25rem;color:#fff;display:flex;align-items:center;gap:8px}
    .sidebar-brand small{display:block;font-size:.7rem;color:rgba(255,255,255,.5);margin-top:2px}
    .sidebar-nav{flex:1;padding:16px 0}
    .nav-section{font-size:.65rem;font-weight:700;text-transform:uppercase;letter-spacing:.12em;color:rgba(255,255,255,.35);padding:14px 20px 6px}
    .nav-link{display:flex;align-items:center;gap:11px;padding:10px 20px;font-size:.87rem;font-weight:500;color:rgba(255,255,255,.7);text-decoration:none;transition:all .2s;border-left:3px solid transparent}
    .nav-link:hover{background:rgba(255,255,255,.08);color:#fff}
    .nav-link.active{background:rgba(255,255,255,.12);color:#fff;border-left-color:var(--teal-400)}
    .nav-link svg{flex-shrink:0;opacity:.8}
    .nav-link:hover svg,.nav-link.active svg{opacity:1}
    .sidebar-footer{padding:16px 20px;border-top:1px solid rgba(255,255,255,.1)}
    .user-chip{display:flex;align-items:center;gap:10px}
    .avatar{width:34px;height:34px;border-radius:50%;background:var(--teal-500);display:flex;align-items:center;justify-content:center;font-weight:700;color:#fff;font-size:.85rem}
    .user-chip-info strong{display:block;font-size:.8rem;color:#fff;font-weight:600}
    .user-chip-info span{font-size:.7rem;color:rgba(255,255,255,.5)}
    .btn-logout{display:flex;align-items:center;justify-content:center;gap:7px;margin-top:10px;text-align:center;padding:8px;border-radius:8px;background:rgba(255,255,255,.08);color:rgba(255,255,255,.6);text-decoration:none;font-size:.78rem;transition:all .2s}
    .btn-logout:hover{background:var(--red);color:#fff}
    .main{margin-left:var(--sidebar-w);flex:1;display:flex;flex-direction:column}
    .topbar{background:#fff;border-bottom:1px solid var(--slate-200);padding:0 28px;height:60px;display:flex;align-items:center;gap:10px;position:sticky;top:0;z-index:50}
    .topbar-title{font-weight:800;font-size:1.2rem;color:var(--slate-900)}
    .content{padding:28px;display:grid;grid-template-columns:1fr 340px;gap:24px;align-items:start}
    @media(max-width:900px){.content{grid-template-columns:1fr}}
    .card{background:#fff;border-radius:14px;border:1px solid var(--slate-200);box-shadow:0 1px 4px rgba(0,0,0,.05);overflow:hidden}
    .card-head{padding:16px 20px;border-bottom:1px solid var(--slate-100);display:flex;align-items:center;gap:8px}
    .card-head h3{font-weight:800;font-size:1rem;color:var(--slate-900)}
    .card-head svg{color:var(--slate-500)}
    table{width:100%;border-collapse:collapse}
    th{font-size:.7rem;font-weight:700;text-transform:uppercase;color:var(--slate-400);padding:12px 16px;background:var(--slate-50);text-align:left}
    td{font-size:.83rem;padding:12px 16px;border-top:1px solid var(--slate-100);vertical-align:middle}
    tr:hover td{background:var(--slate-50)}
    .badge{display:inline-flex;padding:2px 10px;border-radius:20px;font-size:.7rem;font-weight:700}
    .badge-admin{background:#ede9fe;color:#6d28d9}
    .badge-superadmin{background:#fce7f3;color:#9d174d}
    .badge-active{background:#d1fae5;color:#065f46}
    .del-btn{display:inline-flex;align-items:center;gap:5px;padding:5px 11px;border:none;border-radius:7px;font-size:.75rem;font-weight:600;cursor:pointer;background:#fee2e2;color:#991b1b;transition:all .2s}
    .del-btn:hover{background:var(--red);color:#fff}
    .form-body{padding:18px}
    .field{margin-bottom:14px}
    .field label{display:block;font-size:.78rem;font-weight:600;color:var(--slate-700);margin-bottom:5px}
    .field input,.field select{width:100%;padding:9px 12px;border:1.5px solid var(--slate-200);border-radius:9px;font-family:'Inter',sans-serif;font-size:.85rem;color:var(--slate-900);background:#fff;outline:none;transition:border-color .2s}
    .field input:focus,.field select:focus{border-color:var(--teal-500)}
    .btn-primary{width:100%;padding:11px;background:linear-gradient(135deg,var(--teal-700),var(--teal-500));border:none;border-radius:9px;font-family:'Inter',sans-serif;font-size:.9rem;font-weight:700;color:#fff;cursor:pointer;transition:all .2s;display:flex;align-items:center;justify-content:center;gap:7px}
    .btn-primary:hover{opacity:.92}
    .alert{padding:9px 13px;border-radius:8px;font-size:.8rem;margin-bottom:10px;font-weight:500;display:none}
    .alert.error{display:block;background:#fef2f2;color:#b91c1c;border:1px solid #fecaca}
    .alert.success{display:block;background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0}
    .toast{position:fixed;bottom:24px;left:50%;transform:translateX(-50%) translateY(80px);background:var(--slate-900);color:#fff;padding:11px 22px;border-radius:30px;font-size:.83rem;font-weight:500;z-index:9999;transition:transform .35s cubic-bezier(.34,1.56,.64,1)}
    .toast.show{transform:translateX(-50%) translateY(0)}
    .empty{text-align:center;padding:32px;color:var(--slate-400)}
  </style>
</head>
<body>
<aside class="sidebar">
  <div class="sidebar-brand">
    <h1>
      <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
      TownshipTrade
    </h1>
    <small>Admin Panel</small>
  </div>
  <nav class="sidebar-nav">
    <div class="nav-section">Main</div>
    <a class="nav-link" href="dashboard.php">
      <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
      Dashboard
    </a>
    <a class="nav-link" href="users.php">
      <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
      Users
    </a>
    <a class="nav-link" href="products.php">
      <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
      Products
    </a>
    <a class="nav-link" href="orders.php">
      <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
      Orders
    </a>
    <div class="nav-section">Super Admin</div>
    <a class="nav-link active" href="admins.php">
      <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
      Admin Accounts
    </a>
    <a class="nav-link" href="audit.php">
      <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1" ry="1"/><line x1="8" y1="11" x2="16" y2="11"/><line x1="8" y1="15" x2="14" y2="15"/></svg>
      Audit Log
    </a>
    <div class="nav-section">Platform</div>
    <a class="nav-link" href="categories.php">
      <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>
      Categories
    </a>
    <a class="nav-link" href="../marketplace.php" target="_blank">
      <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
      View Site
    </a>
  </nav>
  <div class="sidebar-footer">
    <div class="user-chip">
      <div class="avatar"><?= strtoupper(substr($user['name'],0,1)) ?></div>
      <div class="user-chip-info"><strong><?= sanitize($user['name']) ?></strong><span><?= $user['role'] ?></span></div>
    </div>
    <a class="btn-logout" href="#" onclick="logout()">
      <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
      Sign Out
    </a>
  </div>
</aside>

<div class="main">
  <div class="topbar">
    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#334155" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
    <span class="topbar-title">Admin Accounts</span>
  </div>
  <div class="content">

    <div class="card">
      <div class="card-head">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
        <h3>All Admin Users</h3>
      </div>
      <table>
        <thead><tr><th>#</th><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Joined</th><th>Action</th></tr></thead>
        <tbody>
        <?php if(empty($admins)): ?>
          <tr><td colspan="7" class="empty">No admins found</td></tr>
        <?php else: foreach($admins as $a): ?>
          <tr id="arow-<?= $a['id'] ?>">
            <td style="color:var(--slate-400)"><?= $a['id'] ?></td>
            <td><strong><?= sanitize($a['full_name']) ?></strong></td>
            <td style="font-size:.78rem"><?= sanitize($a['email']) ?></td>
            <td><span class="badge badge-<?= $a['role'] ?>"><?= ucfirst($a['role']) ?></span></td>
            <td><span class="badge badge-active"><?= $a['is_active'] ? 'Active' : 'Suspended' ?></span></td>
            <td style="font-size:.74rem;color:var(--slate-400)"><?= date('d M Y', strtotime($a['created_at'])) ?></td>
            <td>
              <?php if($a['id'] != $user['id']): ?>
                <button class="del-btn" onclick="deleteAdmin(<?= $a['id'] ?>)">
                  <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4h6v2"/></svg>
                  Delete
                </button>
              <?php else: ?>
                <span style="font-size:.75rem;color:var(--slate-400)">You</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>

    <div class="card">
      <div class="card-head">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
        <h3>Add Admin Account</h3>
      </div>
      <div class="form-body">
        <div class="alert" id="admin-alert"></div>
        <div class="field"><label>Full Name *</label><input type="text" id="a-name" placeholder="e.g. Sipho Ndlovu" /></div>
        <div class="field"><label>Email *</label><input type="email" id="a-email" placeholder="sipho@townshiptrade.co.za" /></div>
        <div class="field"><label>Password *</label><input type="password" id="a-pass" placeholder="Min. 8 characters" /></div>
        <div class="field">
          <label>Role</label>
          <select id="a-role">
            <option value="admin">Admin</option>
            <option value="superadmin">Super Admin</option>
          </select>
        </div>
        <button class="btn-primary" onclick="addAdmin()">
          <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
          Add Admin Account
        </button>
      </div>
    </div>

  </div>
</div>

<div class="toast" id="toast"></div>
<script>
function toast(msg){const t=document.getElementById('toast');t.textContent=msg;t.classList.add('show');setTimeout(()=>t.classList.remove('show'),3000)}
async function post(data){const fd=new FormData();Object.entries(data).forEach(([k,v])=>fd.append(k,v));const r=await fetch('admins.php',{method:'POST',body:fd});return r.json()}

async function addAdmin(){
  const name=document.getElementById('a-name').value.trim();
  const email=document.getElementById('a-email').value.trim();
  const pass=document.getElementById('a-pass').value;
  const role=document.getElementById('a-role').value;
  const alert=document.getElementById('admin-alert');
  if(!name||!email||!pass){alert.className='alert error';alert.textContent='All fields are required.';return;}
  if(pass.length<8){alert.className='alert error';alert.textContent='Password must be at least 8 characters.';return;}
  const d=await post({action:'add_admin',full_name:name,email,password:pass,role});
  if(d.success){toast('Admin account created');setTimeout(()=>location.reload(),800);}
  else{alert.className='alert error';alert.textContent=d.message;}
}

async function deleteAdmin(id){
  if(!confirm('Delete this admin account? This cannot be undone.'))return;
  const d=await post({action:'delete',user_id:id});
  if(d.success){document.getElementById('arow-'+id).remove();toast('Admin deleted');}
  else toast(d.message);
}

async function logout(){const fd=new FormData();fd.append('action','logout');const r=await fetch('../php/auth.php',{method:'POST',body:fd});const d=await r.json();if(d.success)window.location.href=d.redirect}
</script>
</body>
</html>