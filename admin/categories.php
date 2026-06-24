<?php
require_once __DIR__ . '/../config.php';
startSecureSession();
requireRole('admin','superadmin');
$user = currentUser();
$db   = getDB();

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'];
    if ($action==='add') {
        $name = trim($_POST['name']??'');
        $icon = trim($_POST['icon']??'');
        $desc = trim($_POST['description']??'');
        $slug = strtolower(preg_replace('/[^a-z0-9]+/','-',$name));
        if (!$name){echo json_encode(['success'=>false,'message'=>'Name required']);exit;}
        try{$db->prepare("INSERT INTO categories(name,slug,icon,description) VALUES(?,?,?,?)")->execute([$name,$slug,$icon,$desc]);echo json_encode(['success'=>true]);}
        catch(\PDOException $e){echo json_encode(['success'=>false,'message'=>'Category name already exists']);}
    } elseif ($action==='toggle') {
        $id=(int)($_POST['cat_id']??0);
        $db->prepare("UPDATE categories SET is_active=1-is_active WHERE id=?")->execute([$id]);
        $v=$db->prepare("SELECT is_active FROM categories WHERE id=?");$v->execute([$id]);
        echo json_encode(['success'=>true,'is_active'=>(int)$v->fetchColumn()]);
    } elseif ($action==='delete') {
        $id=(int)($_POST['cat_id']??0);
        $db->prepare("DELETE FROM categories WHERE id=?")->execute([$id]);
        echo json_encode(['success'=>true]);
    }
    exit;
}
$cats = $db->query("SELECT c.*,(SELECT COUNT(*) FROM products p WHERE p.category_id=c.id) AS prod_count FROM categories c ORDER BY c.name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Categories – Admin | TownshipTrade</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet"/>
  <style>
    :root{--teal-900:#0d4f5c;--teal-700:#0e7490;--teal-500:#06b6d4;--teal-50:#ecfeff;--white:#fff;--slate-50:#f8fafc;--slate-100:#f1f5f9;--slate-200:#e2e8f0;--slate-400:#94a3b8;--slate-500:#64748b;--slate-700:#334155;--slate-900:#0f172a;--red:#ef4444;--green:#10b981;--sidebar-w:240px;--font:'Inter',sans-serif}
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
    .sidebar-footer{padding:14px 20px;border-top:1px solid rgba(255,255,255,.1)}
    .user-chip{display:flex;align-items:center;gap:10px;margin-bottom:10px}
    .avatar{width:32px;height:32px;border-radius:50%;background:var(--teal-500);display:flex;align-items:center;justify-content:center;font-weight:700;color:#fff;font-size:.82rem;flex-shrink:0}
    .user-chip-info strong{display:block;font-size:.78rem;color:#fff;font-weight:600}
    .user-chip-info span{font-size:.68rem;color:rgba(255,255,255,.45);text-transform:capitalize}
    .btn-logout{display:flex;align-items:center;justify-content:center;gap:6px;padding:7px;border-radius:7px;background:rgba(255,255,255,.07);color:rgba(255,255,255,.55);text-decoration:none;font-size:.76rem;font-weight:500;transition:all .2s}
    .btn-logout:hover{background:var(--red);color:#fff}
    .main{margin-left:var(--sidebar-w);flex:1;display:flex;flex-direction:column}
    .topbar{background:#fff;border-bottom:1px solid var(--slate-200);padding:0 28px;height:58px;display:flex;align-items:center;position:sticky;top:0;z-index:50}
    .topbar-title{font-weight:700;font-size:1.05rem;color:var(--slate-900);letter-spacing:-.3px}
    .content{padding:24px 28px;display:grid;grid-template-columns:1fr 320px;gap:22px;align-items:start}
    @media(max-width:900px){.content{grid-template-columns:1fr}}
    .card{background:#fff;border-radius:12px;border:1px solid var(--slate-200);box-shadow:0 1px 3px rgba(0,0,0,.04);overflow:hidden}
    .card-head{padding:14px 18px;border-bottom:1px solid var(--slate-100)}
    .card-head h3{font-weight:700;font-size:.92rem;color:var(--slate-900);letter-spacing:-.2px}
    table{width:100%;border-collapse:collapse}
    th{font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:var(--slate-400);padding:11px 16px;background:var(--slate-50);text-align:left;border-bottom:1px solid var(--slate-200)}
    td{font-size:.82rem;padding:11px 16px;border-top:1px solid var(--slate-100);vertical-align:middle}
    tr:hover td{background:#fafafa}
    .badge{display:inline-flex;padding:2px 9px;border-radius:20px;font-size:.68rem;font-weight:600}
    .badge-on{background:#dcfce7;color:#166534}.badge-off{background:var(--slate-100);color:var(--slate-500)}
    .actions{display:flex;gap:5px}
    .abtn{display:inline-flex;align-items:center;gap:4px;padding:5px 10px;border:none;border-radius:6px;font-size:.74rem;font-weight:600;cursor:pointer;transition:all .2s;font-family:var(--font)}
    .abtn-tog{background:var(--slate-100);color:var(--slate-600)}.abtn-tog:hover{background:var(--teal-50);color:var(--teal-700)}
    .abtn-del{background:#fee2e2;color:#991b1b}.abtn-del:hover{background:var(--red);color:#fff}
    .form-body{padding:18px}
    .field{margin-bottom:14px}
    .field label{display:block;font-size:.78rem;font-weight:600;color:var(--slate-700);margin-bottom:5px}
    .field input,.field textarea{width:100%;padding:9px 12px;border:1.5px solid var(--slate-200);border-radius:8px;font-family:var(--font);font-size:.85rem;color:var(--slate-900);background:#fff;outline:none;transition:border-color .2s}
    .field input:focus,.field textarea:focus{border-color:var(--teal-500)}
    .field textarea{resize:vertical;min-height:70px}
    .btn-primary{width:100%;padding:10px;background:linear-gradient(135deg,var(--teal-700),var(--teal-500));border:none;border-radius:8px;font-family:var(--font);font-size:.88rem;font-weight:700;color:#fff;cursor:pointer;transition:all .2s}
    .btn-primary:hover{opacity:.92}
    .alert{padding:9px 12px;border-radius:7px;font-size:.8rem;margin-bottom:10px;font-weight:500;display:none}
    .alert.error{display:block;background:#fef2f2;color:#b91c1c;border:1px solid #fecaca}
    .alert.success{display:block;background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0}
    .toast{position:fixed;bottom:24px;left:50%;transform:translateX(-50%) translateY(80px);background:var(--slate-900);color:#fff;padding:10px 22px;border-radius:30px;font-size:.82rem;font-weight:500;z-index:9999;transition:transform .35s cubic-bezier(.34,1.56,.64,1)}
    .toast.show{transform:translateX(-50%) translateY(0)}
  </style>
</head>
<body>
<aside class="sidebar">
  <div class="sidebar-brand"><h1><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg> TownshipTrade</h1><small>Admin Panel</small></div>
  <nav class="sidebar-nav">
    <div class="nav-section">Main</div>
    <a class="nav-link" href="dashboard.php"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="20" x2="12" y2="10"/><line x1="18" y1="20" x2="18" y2="4"/><line x1="6" y1="20" x2="6" y2="16"/></svg> Dashboard</a>
    <a class="nav-link" href="users.php"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg> Users</a>
    <a class="nav-link" href="products.php"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg> Products</a>
    <a class="nav-link" href="orders.php"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg> Orders</a>
    <?php if($user['role']==='superadmin'): ?>
    <div class="nav-section">Super Admin</div>
    <a class="nav-link" href="admins.php"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg> Admin Accounts</a>
    <a class="nav-link" href="audit.php"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1"/></svg> Audit Log</a>
    <?php endif; ?>
    <div class="nav-section">Platform</div>
    <a class="nav-link active" href="categories.php"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg> Categories</a>
    <a class="nav-link" href="../marketplace.php" target="_blank"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg> View Site</a>
  </nav>
  <div class="sidebar-footer">
    <div class="user-chip"><div class="avatar"><?= strtoupper(substr($user['name'],0,1)) ?></div><div class="user-chip-info"><strong><?= sanitize($user['name']) ?></strong><span><?= $user['role'] ?></span></div></div>
    <a class="btn-logout" href="#" onclick="logout()"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg> Sign Out</a>
  </div>
</aside>
<div class="main">
  <div class="topbar"><span class="topbar-title">Categories</span></div>
  <div class="content">
    <div class="card">
      <div class="card-head"><h3>All Categories</h3></div>
      <table>
        <thead><tr><th>Name</th><th>Description</th><th>Products</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody id="cats-tbody">
        <?php foreach($cats as $c): ?>
          <tr id="cat-<?= $c['id'] ?>">
            <td><strong><?= sanitize($c['name']) ?></strong></td>
            <td style="color:var(--slate-400);font-size:.78rem"><?= sanitize($c['description']??'') ?></td>
            <td><?= $c['prod_count'] ?></td>
            <td id="cs-<?= $c['id'] ?>"><span class="badge <?= $c['is_active']?'badge-on':'badge-off' ?>"><?= $c['is_active']?'Active':'Hidden' ?></span></td>
            <td><div class="actions">
              <button class="abtn abtn-tog" onclick="toggleCat(<?= $c['id'] ?>)"><?= $c['is_active']?'Hide':'Show' ?></button>
              <button class="abtn abtn-del" onclick="deleteCat(<?= $c['id'] ?>)">Delete</button>
            </div></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="card">
      <div class="card-head"><h3>Add Category</h3></div>
      <div class="form-body">
        <div class="alert" id="cat-alert"></div>
        <div class="field"><label>Category Name *</label><input type="text" id="c-name" placeholder="e.g. Books and Workbooks"/></div>
        <div class="field"><label>Description</label><textarea id="c-desc" placeholder="Short description..."></textarea></div>
        <button class="btn-primary" onclick="addCat()">Add Category</button>
      </div>
    </div>
  </div>
</div>
<div class="toast" id="toast"></div>
<script>
function toast(msg){const t=document.getElementById('toast');t.textContent=msg;t.classList.add('show');setTimeout(()=>t.classList.remove('show'),3000)}
async function post(data){const fd=new FormData();Object.entries(data).forEach(([k,v])=>fd.append(k,v));const r=await fetch('categories.php',{method:'POST',body:fd});return r.json()}
async function addCat(){
  const name=document.getElementById('c-name').value.trim();
  const desc=document.getElementById('c-desc').value.trim();
  const alert=document.getElementById('cat-alert');
  if(!name){alert.className='alert error';alert.textContent='Name is required.';return;}
  const d=await post({action:'add',name,icon:'',description:desc});
  if(d.success){toast('Category added');setTimeout(()=>location.reload(),800);}
  else{alert.className='alert error';alert.textContent=d.message;}
}
async function toggleCat(id){const d=await post({action:'toggle',cat_id:id});if(d.success){const on=d.is_active===1;document.getElementById('cs-'+id).innerHTML=`<span class="badge ${on?'badge-on':'badge-off'}">${on?'Active':'Hidden'}</span>`;toast(on?'Category shown':'Category hidden');}}
async function deleteCat(id){if(!confirm('Delete this category?'))return;const d=await post({action:'delete',cat_id:id});if(d.success){document.getElementById('cat-'+id).remove();toast('Deleted');}}
async function logout(){const fd=new FormData();fd.append('action','logout');const r=await fetch('../php/auth.php',{method:'POST',body:fd});const d=await r.json();if(d.success)window.location.href=d.redirect}
</script>
</body>
</html>
