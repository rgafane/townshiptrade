<?php
require_once __DIR__ . '/../config.php';
startSecureSession();
requireRole('admin', 'superadmin');

$user = currentUser();
$db   = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $action   = $_POST['action'];
    $targetId = (int)($_POST['user_id'] ?? 0);
    $target = $db->prepare("SELECT role FROM users WHERE id = ?");
    $target->execute([$targetId]);
    $targetRow = $target->fetch();
    if ($targetRow && $targetRow['role'] === 'superadmin' && $user['role'] !== 'superadmin') {
        echo json_encode(['success'=>false,'message'=>'Cannot modify superadmin.']); exit;
    }
    if ($targetRow && $targetRow['role'] === 'admin' && $user['role'] !== 'superadmin') {
        echo json_encode(['success'=>false,'message'=>'Only superadmin can modify admin accounts.']); exit;
    }
    if ($action === 'toggle_status') {
        $db->prepare("UPDATE users SET is_active = 1 - is_active WHERE id = ?")->execute([$targetId]);
        $new = $db->prepare("SELECT is_active FROM users WHERE id = ?");
        $new->execute([$targetId]);
        $status = $new->fetchColumn();
        logAdminAction($user['id'], 'TOGGLE_USER_STATUS', 'user', $targetId, "Set active=$status");
        echo json_encode(['success'=>true,'is_active'=>(int)$status]);
    } elseif ($action === 'change_role') {
        $newRole = $_POST['role'] ?? '';
        $allowed = $user['role'] === 'superadmin' ? ['buyer','seller','admin'] : ['buyer','seller'];
        if (!in_array($newRole, $allowed)) { echo json_encode(['success'=>false,'message'=>'Invalid role.']); exit; }
        $db->prepare("UPDATE users SET role = ? WHERE id = ?")->execute([$newRole, $targetId]);
        logAdminAction($user['id'], 'CHANGE_USER_ROLE', 'user', $targetId, "New role: $newRole");
        echo json_encode(['success'=>true]);
    } elseif ($action === 'delete') {
        if ($targetId === (int)$user['id']) { echo json_encode(['success'=>false,'message'=>'You cannot delete your own account.']); exit; }
        $db->prepare("DELETE FROM users WHERE id = ?")->execute([$targetId]);
        logAdminAction($user['id'], 'DELETE_USER', 'user', $targetId, '');
        echo json_encode(['success'=>true]);
    }
    exit;
}

$search = trim($_GET['search'] ?? '');
$role   = $_GET['role'] ?? '';
$params = [];
$where  = ['1=1'];
if ($search) { $where[] = "(full_name LIKE ? OR email LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($role)   { $where[] = "role = ?"; $params[] = $role; }
if ($user['role'] !== 'superadmin') { $where[] = "role != 'superadmin'"; }
$stmt = $db->prepare("SELECT * FROM users WHERE " . implode(' AND ', $where) . " ORDER BY created_at DESC");
$stmt->execute($params);
$users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Users – Admin | TownshipTrade</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet"/>
  <style>
    :root{--teal-900:#0d4f5c;--teal-700:#0e7490;--teal-500:#06b6d4;--teal-50:#ecfeff;--white:#fff;--slate-50:#f8fafc;--slate-100:#f1f5f9;--slate-200:#e2e8f0;--slate-400:#94a3b8;--slate-500:#64748b;--slate-700:#334155;--slate-900:#0f172a;--red:#ef4444;--green:#10b981;--amber:#f59e0b;--sidebar-w:240px;--font:'Inter',sans-serif}
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
    body{font-family:var(--font);background:var(--slate-50);color:var(--slate-700);display:flex;min-height:100vh;font-size:14px}
    .sidebar{width:var(--sidebar-w);min-height:100vh;background:linear-gradient(180deg,var(--teal-900),var(--teal-700));display:flex;flex-direction:column;position:fixed;top:0;left:0;z-index:100}
    .sidebar-brand{padding:22px 20px 18px;border-bottom:1px solid rgba(255,255,255,.1)}
    .sidebar-brand h1{font-weight:800;font-size:1.1rem;color:#fff;display:flex;align-items:center;gap:10px;letter-spacing:-.3px}
    .sidebar-brand small{display:block;font-size:.68rem;color:rgba(255,255,255,.45);margin-top:3px}
    .sidebar-nav{flex:1;padding:12px 0}
    .nav-section{font-size:.62rem;font-weight:700;text-transform:uppercase;letter-spacing:.12em;color:rgba(255,255,255,.3);padding:14px 20px 5px}
    .nav-link{display:flex;align-items:center;gap:10px;padding:9px 20px;font-size:.83rem;font-weight:500;color:rgba(255,255,255,.65);text-decoration:none;transition:all .2s;border-left:3px solid transparent}
    .nav-link:hover{background:rgba(255,255,255,.07);color:#fff}
    .nav-link.active{background:rgba(255,255,255,.12);color:#fff;border-left-color:#22d3ee}
    .nav-link svg{flex-shrink:0;opacity:.8}
    .nav-badge{margin-left:auto;background:var(--red);color:#fff;border-radius:10px;font-size:.62rem;font-weight:700;padding:1px 7px}
    .sidebar-footer{padding:14px 20px;border-top:1px solid rgba(255,255,255,.1)}
    .user-chip{display:flex;align-items:center;gap:10px;margin-bottom:10px}
    .avatar{width:32px;height:32px;border-radius:50%;background:var(--teal-500);display:flex;align-items:center;justify-content:center;font-weight:700;color:#fff;font-size:.82rem;flex-shrink:0}
    .user-chip-info strong{display:block;font-size:.78rem;color:#fff;font-weight:600}
    .user-chip-info span{font-size:.68rem;color:rgba(255,255,255,.45);text-transform:capitalize}
    .btn-logout{display:flex;align-items:center;justify-content:center;gap:6px;padding:7px;border-radius:7px;background:rgba(255,255,255,.07);color:rgba(255,255,255,.55);text-decoration:none;font-size:.76rem;font-weight:500;transition:all .2s}
    .btn-logout:hover{background:var(--red);color:#fff}
    .main{margin-left:var(--sidebar-w);flex:1;display:flex;flex-direction:column}
    .topbar{background:#fff;border-bottom:1px solid var(--slate-200);padding:0 28px;height:58px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:50}
    .topbar-title{font-weight:700;font-size:1.05rem;color:var(--slate-900);letter-spacing:-.3px}
    .count-label{font-size:.78rem;color:var(--slate-500);font-weight:500}
    .content{padding:24px 28px;flex:1}
    .filter-bar{display:flex;gap:10px;margin-bottom:18px;flex-wrap:wrap;align-items:center}
    .filter-bar input,.filter-bar select{padding:8px 12px;border:1.5px solid var(--slate-200);border-radius:8px;font-family:var(--font);font-size:.83rem;color:var(--slate-700);background:#fff;outline:none;transition:border-color .2s}
    .filter-bar input:focus,.filter-bar select:focus{border-color:var(--teal-500)}
    .filter-bar input{flex:1;min-width:200px}
    .btn{padding:8px 16px;border:none;border-radius:8px;font-family:var(--font);font-size:.83rem;font-weight:600;cursor:pointer;transition:all .2s}
    .btn-primary{background:var(--teal-700);color:#fff}.btn-primary:hover{background:var(--teal-900)}
    .btn-reset{background:var(--slate-100);color:var(--slate-600)}.btn-reset:hover{background:var(--slate-200)}
    .card{background:#fff;border-radius:12px;border:1px solid var(--slate-200);box-shadow:0 1px 3px rgba(0,0,0,.04);overflow:hidden}
    table{width:100%;border-collapse:collapse}
    th{font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:var(--slate-400);padding:11px 16px;text-align:left;background:var(--slate-50);border-bottom:1px solid var(--slate-200)}
    td{font-size:.82rem;padding:12px 16px;border-top:1px solid var(--slate-100);color:var(--slate-700);vertical-align:middle}
    tr:hover td{background:#fafafa}
    .badge{display:inline-flex;padding:2px 9px;border-radius:20px;font-size:.68rem;font-weight:600}
    .badge-buyer{background:#dbeafe;color:#1d4ed8}.badge-seller{background:#dcfce7;color:#166534}
    .badge-admin{background:#ede9fe;color:#6d28d9}.badge-superadmin{background:#fce7f3;color:#9d174d}
    .badge-active{background:#dcfce7;color:#166534}.badge-inactive{background:#fee2e2;color:#991b1b}
    .actions{display:flex;gap:5px;flex-wrap:wrap}
    .abtn{padding:5px 10px;border:none;border-radius:6px;font-size:.74rem;font-weight:600;cursor:pointer;transition:all .2s;font-family:var(--font);display:inline-flex;align-items:center;gap:4px}
    .abtn.suspend{background:#fef9c3;color:#854d0e}.abtn.suspend:hover{background:var(--amber);color:#fff}
    .abtn.activate{background:#dcfce7;color:#166534}.abtn.activate:hover{background:var(--green);color:#fff}
    .abtn.delete{background:#fee2e2;color:#991b1b}.abtn.delete:hover{background:var(--red);color:#fff}
    select.role-select{border:1.5px solid var(--slate-200);border-radius:6px;padding:4px 8px;font-size:.78rem;font-family:var(--font);background:#fff;cursor:pointer;outline:none}
    select.role-select:focus{border-color:var(--teal-500)}
    .empty{text-align:center;padding:40px;color:var(--slate-400);font-size:.83rem}
    .toast{position:fixed;bottom:24px;left:50%;transform:translateX(-50%) translateY(80px);background:var(--slate-900);color:#fff;padding:10px 22px;border-radius:30px;font-size:.82rem;font-weight:500;z-index:9999;transition:transform .35s cubic-bezier(.34,1.56,.64,1)}
    .toast.show{transform:translateX(-50%) translateY(0)}
  </style>
</head>
<body>
<aside class="sidebar">
  <div class="sidebar-brand">
    <h1><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg> TownshipTrade</h1>
    <small>Admin Panel</small>
  </div>
  <nav class="sidebar-nav">
    <div class="nav-section">Main</div>
    <a class="nav-link" href="dashboard.php"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="20" x2="12" y2="10"/><line x1="18" y1="20" x2="18" y2="4"/><line x1="6" y1="20" x2="6" y2="16"/></svg> Dashboard</a>
    <a class="nav-link active" href="users.php"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg> Users</a>
    <a class="nav-link" href="products.php"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg> Products</a>
    <a class="nav-link" href="orders.php"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg> Orders</a>
    <?php if($user['role']==='superadmin'): ?>
    <div class="nav-section">Super Admin</div>
    <a class="nav-link" href="admins.php"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg> Admin Accounts</a>
    <a class="nav-link" href="audit.php"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1"/></svg> Audit Log</a>
    <?php endif; ?>
    <div class="nav-section">Platform</div>
    <a class="nav-link" href="categories.php"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg> Categories</a>
    <a class="nav-link" href="../marketplace.php" target="_blank"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg> View Site</a>
  </nav>
  <div class="sidebar-footer">
    <div class="user-chip">
      <div class="avatar"><?= strtoupper(substr($user['name'],0,1)) ?></div>
      <div class="user-chip-info"><strong><?= sanitize($user['name']) ?></strong><span><?= $user['role'] ?></span></div>
    </div>
    <a class="btn-logout" href="#" onclick="logout()"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg> Sign Out</a>
  </div>
</aside>
<div class="main">
  <div class="topbar">
    <span class="topbar-title">User Management</span>
    <span class="count-label"><?= count($users) ?> user<?= count($users)!==1?'s':'' ?> found</span>
  </div>
  <div class="content">
    <form class="filter-bar" method="GET">
      <input type="text" name="search" placeholder="Search name or email..." value="<?= sanitize($search) ?>"/>
      <select name="role">
        <option value="">All Roles</option>
        <option value="buyer" <?= $role==='buyer'?'selected':'' ?>>Buyer</option>
        <option value="seller" <?= $role==='seller'?'selected':'' ?>>Seller</option>
        <option value="admin" <?= $role==='admin'?'selected':'' ?>>Admin</option>
      </select>
      <button class="btn btn-primary" type="submit">Filter</button>
      <a class="btn btn-reset" href="users.php">Reset</a>
    </form>
    <div class="card">
      <table>
        <thead><tr><th>#</th><th>User</th><th>Location</th><th>Role</th><th>Status</th><th>Joined</th><th>Actions</th></tr></thead>
        <tbody>
        <?php if(empty($users)): ?>
          <tr><td colspan="7" class="empty">No users found</td></tr>
        <?php else: foreach($users as $u): ?>
          <tr id="row-<?= $u['id'] ?>">
            <td style="color:var(--slate-400);font-size:.75rem"><?= $u['id'] ?></td>
            <td><strong style="display:block"><?= sanitize($u['full_name']) ?></strong><small style="color:var(--slate-400);font-size:.72rem"><?= sanitize($u['email']) ?></small></td>
            <td style="font-size:.78rem"><?= sanitize($u['township']??'—') ?><?= $u['province']?', '.sanitize($u['province']):'' ?></td>
            <td>
              <?php if($user['role']==='superadmin' && $u['role']!=='superadmin'): ?>
                <select class="role-select" onchange="changeRole(<?= $u['id'] ?>,this.value)">
                  <option <?= $u['role']==='buyer'?'selected':'' ?>>buyer</option>
                  <option <?= $u['role']==='seller'?'selected':'' ?>>seller</option>
                  <option <?= $u['role']==='admin'?'selected':'' ?>>admin</option>
                </select>
              <?php else: ?>
                <span class="badge badge-<?= $u['role'] ?>"><?= ucfirst($u['role']) ?></span>
              <?php endif; ?>
            </td>
            <td id="status-<?= $u['id'] ?>"><span class="badge <?= $u['is_active']?'badge-active':'badge-inactive' ?>"><?= $u['is_active']?'Active':'Suspended' ?></span></td>
            <td style="font-size:.74rem;color:var(--slate-400)"><?= date('d M Y',strtotime($u['created_at'])) ?></td>
            <td>
              <div class="actions">
                <?php if(!in_array($u['role'],['superadmin'])||$user['role']==='superadmin'): ?>
                  <?php if($u['is_active']): ?>
                    <button class="abtn suspend" onclick="toggleStatus(<?= $u['id'] ?>)">Suspend</button>
                  <?php else: ?>
                    <button class="abtn activate" onclick="toggleStatus(<?= $u['id'] ?>)">Activate</button>
                  <?php endif; ?>
                  <?php if($u['id']!=$user['id']): ?>
                    <button class="abtn delete" onclick="deleteUser(<?= $u['id'] ?>,'<?= addslashes($u['full_name']) ?>')">Delete</button>
                  <?php endif; ?>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<div class="toast" id="toast"></div>
<script>
function toast(msg,ok=true){const t=document.getElementById('toast');t.textContent=msg;t.style.background=ok?'#0f172a':'#ef4444';t.classList.add('show');setTimeout(()=>t.classList.remove('show'),3000)}
async function post(data){const fd=new FormData();Object.entries(data).forEach(([k,v])=>fd.append(k,v));const r=await fetch('users.php',{method:'POST',body:fd});return r.json()}
async function toggleStatus(id){const d=await post({action:'toggle_status',user_id:id});if(d.success){const active=d.is_active===1;document.getElementById('status-'+id).innerHTML=`<span class="badge ${active?'badge-active':'badge-inactive'}">${active?'Active':'Suspended'}</span>`;const btn=document.querySelector(`#row-${id} .abtn`);btn.className=`abtn ${active?'suspend':'activate'}`;btn.textContent=active?'Suspend':'Activate';toast(active?'User activated':'User suspended');}else toast(d.message,false)}
async function changeRole(id,role){const d=await post({action:'change_role',user_id:id,role});if(d.success)toast('Role updated to '+role);else toast(d.message,false)}
async function deleteUser(id,name){if(!confirm(`Delete user "${name}"? This cannot be undone.`))return;const d=await post({action:'delete',user_id:id});if(d.success){document.getElementById('row-'+id).remove();toast('User deleted');}else toast(d.message,false)}
async function logout(){const fd=new FormData();fd.append('action','logout');const r=await fetch('../php/auth.php',{method:'POST',body:fd});const d=await r.json();if(d.success)window.location.href=d.redirect}
</script>
</body>
</html>
