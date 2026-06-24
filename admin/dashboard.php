<?php
require_once __DIR__ . '/../config.php';
startSecureSession();
requireRole('admin', 'superadmin');

$user = currentUser();
$db   = getDB();

$stats = [];
$stats['users']    = $db->query("SELECT COUNT(*) FROM users WHERE role NOT IN ('admin','superadmin')")->fetchColumn();
$stats['sellers']  = $db->query("SELECT COUNT(*) FROM users WHERE role = 'seller'")->fetchColumn();
$stats['products'] = $db->query("SELECT COUNT(*) FROM products")->fetchColumn();
$stats['pending']  = $db->query("SELECT COUNT(*) FROM products WHERE status = 'pending'")->fetchColumn();
$stats['orders']   = $db->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$stats['revenue']  = $db->query("SELECT COALESCE(SUM(total_price),0) FROM orders WHERE payment_status = 'paid'")->fetchColumn();

$recentUsers = $db->query(
  "SELECT id, full_name, email, role, province, township, is_active, created_at FROM users ORDER BY created_at DESC LIMIT 6"
)->fetchAll();

$recentProducts = $db->query(
  "SELECT p.id, p.title, p.price, p.status, p.created_at, u.full_name AS seller
   FROM products p JOIN users u ON p.seller_id = u.id ORDER BY p.created_at DESC LIMIT 6"
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Admin Dashboard – TownshipTrade</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet"/>
  <style>
    :root{
      --teal-900:#0d4f5c;--teal-700:#0e7490;--teal-500:#06b6d4;--teal-100:#cffafe;--teal-50:#ecfeff;
      --white:#fff;--slate-50:#f8fafc;--slate-100:#f1f5f9;--slate-200:#e2e8f0;
      --slate-400:#94a3b8;--slate-500:#64748b;--slate-700:#334155;--slate-900:#0f172a;
      --green:#10b981;--amber:#f59e0b;--red:#ef4444;--purple:#8b5cf6;
      --sidebar-w:240px;--font:'Inter',sans-serif;
    }
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
    body{font-family:var(--font);background:var(--slate-50);color:var(--slate-700);display:flex;min-height:100vh;font-size:14px}

    /* Sidebar */
    .sidebar{width:var(--sidebar-w);min-height:100vh;background:linear-gradient(180deg,var(--teal-900) 0%,var(--teal-700) 100%);display:flex;flex-direction:column;position:fixed;top:0;left:0;z-index:100}
    .sidebar-brand{padding:22px 20px 18px;border-bottom:1px solid rgba(255,255,255,.1)}
    .sidebar-brand h1{font-weight:800;font-size:1.1rem;color:#fff;display:flex;align-items:center;gap:10px;letter-spacing:-.3px}
    .sidebar-brand small{display:block;font-size:.68rem;color:rgba(255,255,255,.45);margin-top:3px;font-weight:400}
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
    .topbar-date{font-size:.78rem;color:var(--slate-500);font-weight:500;background:var(--slate-100);padding:5px 12px;border-radius:20px}
    .content{padding:24px 28px;flex:1}

    /* Stat Cards */
    .stats-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:14px;margin-bottom:24px}
    .stat-card{background:#fff;border-radius:12px;padding:18px;box-shadow:0 1px 3px rgba(0,0,0,.05);border:1px solid var(--slate-200);display:flex;flex-direction:column;gap:10px}
    .stat-icon{width:38px;height:38px;border-radius:9px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
    .stat-icon.teal{background:var(--teal-50);color:var(--teal-700)}
    .stat-icon.amber{background:#fef3c7;color:#b45309}
    .stat-icon.green{background:#dcfce7;color:#166534}
    .stat-icon.purple{background:#ede9fe;color:#6d28d9}
    .stat-val{font-size:1.7rem;font-weight:800;color:var(--slate-900);letter-spacing:-.5px;line-height:1}
    .stat-lbl{font-size:.72rem;color:var(--slate-400);font-weight:500;margin-top:2px}
    .stat-card.highlight{background:linear-gradient(135deg,var(--teal-700),var(--teal-500));border:none}
    .stat-card.highlight .stat-val,.stat-card.highlight .stat-lbl{color:#fff}
    .stat-card.highlight .stat-icon{background:rgba(255,255,255,.15);color:#fff}

    /* Tables */
    .grid-2{display:grid;grid-template-columns:1fr 1fr;gap:18px}
    @media(max-width:1100px){.grid-2{grid-template-columns:1fr}}
    .card{background:#fff;border-radius:12px;border:1px solid var(--slate-200);box-shadow:0 1px 3px rgba(0,0,0,.04);overflow:hidden}
    .card-head{padding:14px 18px;border-bottom:1px solid var(--slate-100);display:flex;align-items:center;justify-content:space-between}
    .card-head h3{font-weight:700;font-size:.92rem;color:var(--slate-900);letter-spacing:-.2px}
    .card-head a{font-size:.75rem;color:var(--teal-700);text-decoration:none;font-weight:600;display:flex;align-items:center;gap:3px}
    .card-head a:hover{text-decoration:underline}
    table{width:100%;border-collapse:collapse}
    th{font-size:.67rem;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:var(--slate-400);padding:10px 16px;text-align:left;background:var(--slate-50)}
    td{font-size:.81rem;padding:11px 16px;border-top:1px solid var(--slate-100);color:var(--slate-700)}
    tr:hover td{background:#fafafa}
    .badge{display:inline-flex;padding:2px 9px;border-radius:20px;font-size:.68rem;font-weight:600}
    .badge-buyer{background:#dbeafe;color:#1d4ed8}
    .badge-seller{background:#dcfce7;color:#166534}
    .badge-admin{background:#ede9fe;color:#6d28d9}
    .badge-superadmin{background:#fce7f3;color:#9d174d}
    .badge-active{background:#dcfce7;color:#166534}
    .badge-pending{background:#fef9c3;color:#854d0e}
    .badge-rejected{background:#fee2e2;color:#991b1b}
    .badge-suspended{background:#f1f5f9;color:#475569}
    .empty{text-align:center;padding:32px;color:var(--slate-400);font-size:.83rem}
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
    <a class="nav-link active" href="dashboard.php">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="20" x2="12" y2="10"/><line x1="18" y1="20" x2="18" y2="4"/><line x1="6" y1="20" x2="6" y2="16"/></svg>
      Dashboard
    </a>
    <a class="nav-link" href="users.php">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
      Users
    </a>
    <a class="nav-link" href="products.php">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
      Products
      <?php if($stats['pending'] > 0): ?><span class="nav-badge"><?= $stats['pending'] ?></span><?php endif; ?>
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
    <span class="topbar-title">Dashboard Overview</span>
    <span class="topbar-date"><?= date('d M Y') ?></span>
  </div>

  <div class="content">
    <!-- Stat Cards -->
    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-icon teal">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
        </div>
        <div><div class="stat-val"><?= number_format($stats['users']) ?></div><div class="stat-lbl">Total Users</div></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon green">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
        </div>
        <div><div class="stat-val"><?= number_format($stats['sellers']) ?></div><div class="stat-lbl">Active Sellers</div></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon teal">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
        </div>
        <div><div class="stat-val"><?= number_format($stats['products']) ?></div><div class="stat-lbl">Products Listed</div></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon amber">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
        </div>
        <div><div class="stat-val" style="color:var(--amber)"><?= number_format($stats['pending']) ?></div><div class="stat-lbl">Pending Approval</div></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon purple">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
        </div>
        <div><div class="stat-val"><?= number_format($stats['orders']) ?></div><div class="stat-lbl">Total Orders</div></div>
      </div>
      <div class="stat-card highlight">
        <div class="stat-icon">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
        </div>
        <div><div class="stat-val">R <?= number_format($stats['revenue'],2) ?></div><div class="stat-lbl">Revenue (Paid Orders)</div></div>
      </div>
    </div>

    <!-- Tables -->
    <div class="grid-2">
      <div class="card">
        <div class="card-head">
          <h3>Recent Users</h3>
          <a href="users.php">View all
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
          </a>
        </div>
        <table>
          <thead><tr><th>Name</th><th>Role</th><th>Status</th></tr></thead>
          <tbody>
          <?php if(empty($recentUsers)): ?>
            <tr><td colspan="3" class="empty">No users yet</td></tr>
          <?php else: foreach($recentUsers as $u): ?>
          <tr>
            <td>
              <strong style="display:block"><?= sanitize($u['full_name']) ?></strong>
              <small style="color:var(--slate-400);font-size:.72rem"><?= sanitize($u['email']) ?></small>
            </td>
            <td><span class="badge badge-<?= $u['role'] ?>"><?= ucfirst($u['role']) ?></span></td>
            <td><span class="badge <?= $u['is_active'] ? 'badge-active' : 'badge-rejected' ?>"><?= $u['is_active'] ? 'Active' : 'Suspended' ?></span></td>
          </tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>

      <div class="card">
        <div class="card-head">
          <h3>Recent Listings</h3>
          <a href="products.php">View all
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
          </a>
        </div>
        <table>
          <thead><tr><th>Product</th><th>Price</th><th>Status</th></tr></thead>
          <tbody>
          <?php if(empty($recentProducts)): ?>
            <tr><td colspan="3" class="empty">No products yet</td></tr>
          <?php else: foreach($recentProducts as $p): ?>
          <tr>
            <td>
              <strong style="display:block;font-size:.82rem"><?= sanitize($p['title']) ?></strong>
              <small style="color:var(--slate-400);font-size:.72rem">by <?= sanitize($p['seller']) ?></small>
            </td>
            <td style="font-weight:700;color:var(--teal-700)">R<?= number_format($p['price'],2) ?></td>
            <td><span class="badge badge-<?= $p['status'] ?>"><?= ucfirst($p['status']) ?></span></td>
          </tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script>
async function logout(){const fd=new FormData();fd.append('action','logout');const r=await fetch('../php/auth.php',{method:'POST',body:fd});const d=await r.json();if(d.success)window.location.href=d.redirect}
</script>
</body>
</html>
