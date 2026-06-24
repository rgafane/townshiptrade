<?php
require_once __DIR__ . '/../config.php';
startSecureSession();
requireRole('superadmin');
$user = currentUser();
$db   = getDB();

$logs = $db->query(
    "SELECT a.*, u.full_name AS admin_name FROM audit_log a JOIN users u ON a.admin_id = u.id ORDER BY a.created_at DESC LIMIT 100"
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Audit Log – TownshipTrade</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet"/>
  <style>
    :root{--teal-900:#0d4f5c;--teal-700:#0e7490;--teal-500:#06b6d4;--white:#fff;--slate-50:#f8fafc;--slate-100:#f1f5f9;--slate-200:#e2e8f0;--slate-400:#94a3b8;--slate-500:#64748b;--slate-700:#334155;--slate-900:#0f172a;--red:#ef4444;--sidebar-w:240px}
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
    body{font-family:'Inter',sans-serif;background:var(--slate-50);color:var(--slate-700);display:flex;min-height:100vh}
    .sidebar{width:var(--sidebar-w);min-height:100vh;background:linear-gradient(180deg,var(--teal-900),var(--teal-700));display:flex;flex-direction:column;position:fixed;top:0;left:0;z-index:100}
    .sidebar-brand{padding:24px 20px 20px;border-bottom:1px solid rgba(255,255,255,.1)}
    .sidebar-brand h1{font-family:'Inter',sans-serif;font-weight:900;font-size:1.25rem;color:#fff;display:flex;align-items:center;gap:8px}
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
    .topbar-title{font-family:'Inter',sans-serif;font-weight:800;font-size:1.2rem;color:var(--slate-900)}
    .content{padding:28px}
    .card{background:#fff;border-radius:14px;border:1px solid var(--slate-200);box-shadow:0 1px 4px rgba(0,0,0,.05);overflow:hidden}
    table{width:100%;border-collapse:collapse}
    th{font-size:.7rem;font-weight:700;text-transform:uppercase;color:var(--slate-400);padding:12px 16px;background:var(--slate-50);text-align:left}
    td{font-size:.82rem;padding:11px 16px;border-top:1px solid var(--slate-100);vertical-align:middle}
    tr:hover td{background:var(--slate-50)}
    .empty{text-align:center;padding:48px;color:var(--slate-400)}
    .action-tag{display:inline-flex;padding:2px 10px;border-radius:20px;font-size:.68rem;font-weight:700;background:var(--slate-100);color:var(--slate-600)}
  </style>
</head>
<body>
<aside class="sidebar">
  <div class="sidebar-brand">
    <h1>
      <!-- Cart / Store icon -->
      <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
      TownshipTrade
    </h1>
    <small>Admin Panel</small>
  </div>
  <nav class="sidebar-nav">
    <div class="nav-section">Main</div>
    <a class="nav-link" href="dashboard.php">
      <!-- Bar chart icon -->
      <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
      Dashboard
    </a>
    <a class="nav-link" href="users.php">
      <!-- Users icon -->
      <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
      Users
    </a>
    <a class="nav-link" href="products.php">
      <!-- Box / package icon -->
      <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
      Products
    </a>
    <a class="nav-link" href="orders.php">
      <!-- Shopping cart icon -->
      <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
      Orders
    </a>
    <div class="nav-section">Super Admin</div>
    <a class="nav-link" href="admins.php">
      <!-- Lock icon -->
      <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
      Admin Accounts
    </a>
    <a class="nav-link active" href="audit.php">
      <!-- Clipboard / list icon -->
      <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1" ry="1"/><line x1="8" y1="11" x2="16" y2="11"/><line x1="8" y1="15" x2="14" y2="15"/></svg>
      Audit Log
    </a>
    <div class="nav-section">Platform</div>
    <a class="nav-link" href="categories.php">
      <!-- Tag icon -->
      <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>
      Categories
    </a>
    <a class="nav-link" href="../marketplace.php" target="_blank">
      <!-- Globe icon -->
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
      <!-- Log out icon -->
      <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
      Sign Out
    </a>
  </div>
</aside>
<div class="main">
  <div class="topbar">
    <!-- Clipboard icon for topbar -->
    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#334155" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1" ry="1"/><line x1="8" y1="11" x2="16" y2="11"/><line x1="8" y1="15" x2="14" y2="15"/></svg>
    <span class="topbar-title">Audit Log</span>
  </div>
  <div class="content">
    <div class="card">
      <table>
        <thead><tr><th>#</th><th>Admin</th><th>Action</th><th>Target</th><th>Details</th><th>Date &amp; Time</th></tr></thead>
        <tbody>
        <?php if(empty($logs)): ?>
          <tr><td colspan="6" class="empty">No audit log entries yet. Actions taken by admins will appear here.</td></tr>
        <?php else: foreach($logs as $l): ?>
          <tr>
            <td style="color:var(--slate-400)"><?= $l['id'] ?></td>
            <td><?= sanitize($l['admin_name']) ?></td>
            <td><span class="action-tag"><?= sanitize($l['action']) ?></span></td>
            <td style="font-size:.76rem"><?= sanitize($l['target_type']??'') ?> #<?= $l['target_id'] ?></td>
            <td style="font-size:.76rem;color:var(--slate-500)"><?= sanitize($l['details']??'') ?></td>
            <td style="font-size:.74rem;color:var(--slate-400)"><?= date('d M Y H:i', strtotime($l['created_at'])) ?></td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<script>async function logout(){const fd=new FormData();fd.append('action','logout');const r=await fetch('../php/auth.php',{method:'POST',body:fd});const d=await r.json();if(d.success)window.location.href=d.redirect}</script>
</body>
</html>
