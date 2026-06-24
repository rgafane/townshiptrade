<?php
require_once __DIR__ . '/../config.php';
startSecureSession();
requireRole('admin', 'superadmin');

$user = currentUser();
$db   = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $productId = (int)($_POST['product_id'] ?? 0);
    $action    = $_POST['action'];

    if ($action === 'set_status') {
        $status = $_POST['status'] ?? '';
        $allowed = ['active','pending','rejected','suspended'];
        if (!in_array($status, $allowed)) { echo json_encode(['success'=>false,'message'=>'Invalid status']); exit; }
        $db->prepare("UPDATE products SET status=? WHERE id=?")->execute([$status, $productId]);
        logAdminAction($user['id'], 'SET_PRODUCT_STATUS', 'product', $productId, "status=$status");
        echo json_encode(['success'=>true,'status'=>$status]);
    } elseif ($action === 'delete') {
        $db->prepare("DELETE FROM products WHERE id=?")->execute([$productId]);
        logAdminAction($user['id'], 'DELETE_PRODUCT', 'product', $productId, '');
        echo json_encode(['success'=>true]);
    }
    exit;
}

$filter = $_GET['status'] ?? '';
$params = [];
$where  = ['1=1'];
if ($filter) { $where[] = "p.status = ?"; $params[] = $filter; }

$sql = "SELECT p.*, u.full_name AS seller, c.name AS category
        FROM products p
        JOIN users u ON p.seller_id = u.id
        JOIN categories c ON p.category_id = c.id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY p.created_at DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$pending = $db->query("SELECT COUNT(*) FROM products WHERE status='pending'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Products – Admin | TownshipTrade</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet"/>
  <style>
    :root{
      --teal-900:#0d4f5c;--teal-700:#0e7490;--teal-500:#06b6d4;--teal-100:#cffafe;--teal-50:#ecfeff;
      --white:#fff;--slate-50:#f8fafc;--slate-100:#f1f5f9;--slate-200:#e2e8f0;
      --slate-400:#94a3b8;--slate-500:#64748b;--slate-700:#334155;--slate-900:#0f172a;
      --red:#ef4444;--green:#10b981;--amber:#f59e0b;--sidebar-w:240px;
      --font:'Inter',sans-serif;
    }
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
    body{font-family:var(--font);background:var(--slate-50);color:var(--slate-700);display:flex;min-height:100vh;font-size:14px}

    /* Sidebar */
    .sidebar{width:var(--sidebar-w);min-height:100vh;background:linear-gradient(180deg,var(--teal-900),var(--teal-700));display:flex;flex-direction:column;position:fixed;top:0;left:0;z-index:100}
    .sidebar-brand{padding:22px 20px 18px;border-bottom:1px solid rgba(255,255,255,.1)}
    .sidebar-brand h1{font-weight:800;font-size:1.1rem;color:#fff;display:flex;align-items:center;gap:10px;letter-spacing:-.3px}
    .sidebar-brand h1 svg{flex-shrink:0}
    .sidebar-brand small{display:block;font-size:.68rem;color:rgba(255,255,255,.45);margin-top:3px;font-weight:400;letter-spacing:.02em}
    .sidebar-nav{flex:1;padding:12px 0;overflow-y:auto}
    .nav-section{font-size:.62rem;font-weight:700;text-transform:uppercase;letter-spacing:.12em;color:rgba(255,255,255,.3);padding:14px 20px 5px}
    .nav-link{display:flex;align-items:center;gap:10px;padding:9px 20px;font-size:.83rem;font-weight:500;color:rgba(255,255,255,.65);text-decoration:none;transition:all .2s;border-left:3px solid transparent}
    .nav-link:hover{background:rgba(255,255,255,.07);color:#fff}
    .nav-link.active{background:rgba(255,255,255,.12);color:#fff;border-left-color:var(--teal-400)}
    .nav-link svg{flex-shrink:0;opacity:.8}
    .nav-badge{margin-left:auto;background:var(--red);color:#fff;border-radius:10px;font-size:.62rem;font-weight:700;padding:1px 7px}
    .sidebar-footer{padding:14px 20px;border-top:1px solid rgba(255,255,255,.1)}
    .user-chip{display:flex;align-items:center;gap:10px;margin-bottom:10px}
    .avatar{width:32px;height:32px;border-radius:50%;background:var(--teal-500);display:flex;align-items:center;justify-content:center;font-weight:700;color:#fff;font-size:.82rem;flex-shrink:0}
    .user-chip-info strong{display:block;font-size:.78rem;color:#fff;font-weight:600}
    .user-chip-info span{font-size:.68rem;color:rgba(255,255,255,.45);text-transform:capitalize}
    .btn-logout{display:flex;align-items:center;justify-content:center;gap:6px;padding:7px;border-radius:7px;background:rgba(255,255,255,.07);color:rgba(255,255,255,.55);text-decoration:none;font-size:.76rem;font-weight:500;transition:all .2s}
    .btn-logout:hover{background:var(--red);color:#fff}

    /* Main */
    .main{margin-left:var(--sidebar-w);flex:1;display:flex;flex-direction:column}
    .topbar{background:#fff;border-bottom:1px solid var(--slate-200);padding:0 28px;height:58px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:50}
    .topbar-title{font-weight:700;font-size:1.05rem;color:var(--slate-900);letter-spacing:-.3px}
    .content{padding:24px 28px;flex:1}

    /* Filter tabs */
    .filter-tabs{display:flex;gap:6px;margin-bottom:18px;flex-wrap:wrap}
    .ftab{padding:6px 16px;border-radius:20px;font-size:.78rem;font-weight:600;text-decoration:none;background:var(--slate-100);color:var(--slate-500);transition:all .2s;border:1.5px solid transparent;display:flex;align-items:center;gap:6px}
    .ftab:hover{background:var(--slate-200)}
    .ftab.active{background:var(--teal-700);color:#fff;border-color:var(--teal-700)}
    .ftab-count{background:rgba(255,255,255,.25);border-radius:10px;padding:1px 7px;font-size:.65rem}
    .ftab:not(.active) .ftab-count{background:var(--slate-200);color:var(--slate-500)}

    /* Table card */
    .card{background:#fff;border-radius:12px;border:1px solid var(--slate-200);box-shadow:0 1px 3px rgba(0,0,0,.04);overflow:hidden}
    table{width:100%;border-collapse:collapse}
    th{font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:var(--slate-400);padding:11px 16px;text-align:left;background:var(--slate-50);border-bottom:1px solid var(--slate-200)}
    td{font-size:.82rem;padding:12px 16px;border-top:1px solid var(--slate-100);color:var(--slate-700);vertical-align:middle}
    tr:hover td{background:#fafafa}

    .product-thumb{width:40px;height:40px;border-radius:8px;background:var(--slate-100);display:flex;align-items:center;justify-content:center;flex-shrink:0;overflow:hidden}
    .product-thumb img{width:100%;height:100%;object-fit:cover}
    .product-thumb svg{color:var(--slate-400)}
    .product-cell{display:flex;align-items:center;gap:10px}
    .product-name{font-weight:600;font-size:.82rem;color:var(--slate-900)}
    .product-loc{font-size:.72rem;color:var(--slate-400);margin-top:1px}

    /* Status badges */
    .badge{display:inline-flex;align-items:center;gap:4px;padding:3px 10px;border-radius:20px;font-size:.69rem;font-weight:600}
    .badge-active{background:#dcfce7;color:#166534}
    .badge-pending{background:#fef9c3;color:#854d0e}
    .badge-rejected{background:#fee2e2;color:#991b1b}
    .badge-suspended{background:#f1f5f9;color:#475569}

    /* Action buttons */
    .actions{display:flex;gap:5px;align-items:center}
    .abtn{display:inline-flex;align-items:center;gap:5px;padding:5px 10px;border:none;border-radius:6px;font-size:.74rem;font-weight:600;cursor:pointer;transition:all .2s;font-family:var(--font)}
    .abtn-approve{background:#dcfce7;color:#166534}.abtn-approve:hover{background:var(--green);color:#fff}
    .abtn-reject{background:#fef9c3;color:#854d0e}.abtn-reject:hover{background:var(--amber);color:#fff}
    .abtn-delete{background:#fee2e2;color:#991b1b}.abtn-delete:hover{background:var(--red);color:#fff}

    .empty{text-align:center;padding:48px;color:var(--slate-400);font-size:.85rem}
    .count-tag{font-size:.78rem;color:var(--slate-500);font-weight:500}

    /* Toast */
    .toast{position:fixed;bottom:24px;left:50%;transform:translateX(-50%) translateY(80px);background:var(--slate-900);color:#fff;padding:10px 22px;border-radius:30px;font-size:.82rem;font-weight:500;z-index:9999;transition:transform .35s cubic-bezier(.34,1.56,.64,1)}
    .toast.show{transform:translateX(-50%) translateY(0)}
  </style>
</head>
<body>

<!-- Sidebar -->
<aside class="sidebar">
  <div class="sidebar-brand">
    <h1>
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
      TownshipTrade
    </h1>
    <small>Admin Panel</small>
  </div>
  <nav class="sidebar-nav">
    <div class="nav-section">Main</div>
    <a class="nav-link" href="dashboard.php">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="20" x2="12" y2="10"/><line x1="18" y1="20" x2="18" y2="4"/><line x1="6" y1="20" x2="6" y2="16"/></svg>
      Dashboard
    </a>
    <a class="nav-link" href="users.php">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
      Users
    </a>
    <a class="nav-link active" href="products.php">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
      Products
      <?php if($pending > 0): ?><span class="nav-badge"><?= $pending ?></span><?php endif; ?>
    </a>
    <a class="nav-link" href="orders.php">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
      Orders
    </a>
    <?php if($user['role']==='superadmin'): ?>
    <div class="nav-section">Super Admin</div>
    <a class="nav-link" href="admins.php">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
      Admin Accounts
    </a>
    <a class="nav-link" href="audit.php">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1"/></svg>
      Audit Log
    </a>
    <?php endif; ?>
    <div class="nav-section">Platform</div>
    <a class="nav-link" href="categories.php">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>
      Categories
    </a>
    <a class="nav-link" href="../marketplace.php" target="_blank">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
      View Site
    </a>
  </nav>
  <div class="sidebar-footer">
    <div class="user-chip">
      <div class="avatar"><?= strtoupper(substr($user['name'],0,1)) ?></div>
      <div class="user-chip-info">
        <strong><?= sanitize($user['name']) ?></strong>
        <span><?= $user['role'] ?></span>
      </div>
    </div>
    <a class="btn-logout" href="#" onclick="logout()">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
      Sign Out
    </a>
  </div>
</aside>

<!-- Main -->
<div class="main">
  <div class="topbar">
    <span class="topbar-title">Product Moderation</span>
    <span class="count-tag"><?= count($products) ?> listing<?= count($products)!==1?'s':'' ?></span>
  </div>
  <div class="content">

    <!-- Filter Tabs -->
    <div class="filter-tabs">
      <a class="ftab <?= !$filter?'active':'' ?>" href="products.php">All</a>
      <a class="ftab <?= $filter==='pending'?'active':'' ?>" href="?status=pending">
        Pending<?php if($pending>0): ?><span class="ftab-count"><?= $pending ?></span><?php endif; ?>
      </a>
      <a class="ftab <?= $filter==='active'?'active':'' ?>" href="?status=active">Active</a>
      <a class="ftab <?= $filter==='rejected'?'active':'' ?>" href="?status=rejected">Rejected</a>
      <a class="ftab <?= $filter==='suspended'?'active':'' ?>" href="?status=suspended">Suspended</a>
    </div>

    <div class="card">
      <table>
        <thead>
          <tr>
            <th>Item</th><th>Seller</th><th>Category</th><th>Price</th><th>Condition</th><th>Status</th><th>Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php if(empty($products)): ?>
          <tr><td colspan="7" class="empty">No products found</td></tr>
        <?php else: foreach($products as $p): ?>
          <tr id="prod-<?= $p['id'] ?>">
            <td>
              <div class="product-cell">
                <div class="product-thumb">
                  <?php if($p['image']): ?>
                    <img src="../uploads/<?= sanitize($p['image']) ?>" alt=""/>
                  <?php else: ?>
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
                  <?php endif; ?>
                </div>
                <div>
                  <div class="product-name"><?= sanitize($p['title']) ?></div>
                  <div class="product-loc"><?= sanitize($p['township']??'') ?>, <?= sanitize($p['province']??'') ?></div>
                </div>
              </div>
            </td>
            <td><?= sanitize($p['seller']) ?></td>
            <td><?= sanitize($p['category']) ?></td>
            <td style="font-weight:700;color:var(--teal-700)">R<?= number_format($p['price'],2) ?></td>
            <td style="text-transform:capitalize"><?= sanitize($p['condition_type']) ?></td>
            <td id="pstatus-<?= $p['id'] ?>">
              <span class="badge badge-<?= $p['status'] ?>"><?= ucfirst($p['status']) ?></span>
            </td>
            <td>
              <div class="actions">
                <?php if($p['status'] !== 'active'): ?>
                  <button class="abtn abtn-approve" onclick="setStatus(<?= $p['id'] ?>,'active')">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                    Approve
                  </button>
                <?php endif; ?>
                <?php if($p['status'] !== 'rejected'): ?>
                  <button class="abtn abtn-reject" onclick="setStatus(<?= $p['id'] ?>,'rejected')">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    Reject
                  </button>
                <?php endif; ?>
                <button class="abtn abtn-delete" onclick="deleteProd(<?= $p['id'] ?>)">
                  <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
                </button>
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
async function post(data){const fd=new FormData();Object.entries(data).forEach(([k,v])=>fd.append(k,v));const r=await fetch('products.php',{method:'POST',body:fd});return r.json()}
async function setStatus(id,status){
  const d=await post({action:'set_status',product_id:id,status});
  if(d.success){
    document.getElementById('pstatus-'+id).innerHTML=`<span class="badge badge-${status}">${status.charAt(0).toUpperCase()+status.slice(1)}</span>`;
    toast('Status updated to '+status);
  }else toast(d.message,false);
}
async function deleteProd(id){
  if(!confirm('Delete this listing? This cannot be undone.'))return;
  const d=await post({action:'delete',product_id:id});
  if(d.success){document.getElementById('prod-'+id).remove();toast('Product deleted');}
  else toast(d.message,false);
}
async function logout(){const fd=new FormData();fd.append('action','logout');const r=await fetch('../php/auth.php',{method:'POST',body:fd});const d=await r.json();if(d.success)window.location.href=d.redirect}
</script>
</body>
</html>
