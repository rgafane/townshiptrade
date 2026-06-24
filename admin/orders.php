<?php
require_once __DIR__ . '/../config.php';
startSecureSession();
requireRole('admin', 'superadmin');

// ─── Handle GET (render Orders admin page) ──────────────────────────────────
$user    = currentUser();
$db      = getDB();
$isAdmin = true;

// Fetch all orders for admin view
$stmt = $db->query(
    "SELECT o.*, p.title AS product_name, u.full_name AS buyer_name
     FROM orders o
     JOIN products p ON o.product_id = p.id
     JOIN users    u ON o.buyer_id   = u.id
     ORDER BY o.id DESC"
);
$orders = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Orders – TownshipTrade Admin</title>
<link rel="preconnect" href="https://fonts.googleapis.com" />
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
<style>
  /* ── Reset & base ─────────────────────────────────────────────── */
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

  :root {
    --sidebar-bg:   #0d6e6e;
    --sidebar-text: #cce8e8;
    --sidebar-active-bg: rgba(255,255,255,.12);
    --sidebar-hover-bg:  rgba(255,255,255,.07);
    --accent:       #14b8a6;
    --accent-dim:   #0d9488;
    --body-bg:      #f4f7f9;
    --card-bg:      #ffffff;
    --border:       #e2e8f0;
    --text-primary: #0f172a;
    --text-muted:   #64748b;
    --status-pending:  #f59e0b;
    --status-complete: #10b981;
    --status-cancelled:#ef4444;
    --status-unpaid:   #f97316;
    --status-paid:     #10b981;
    --radius:       10px;
    --shadow:       0 1px 3px rgba(0,0,0,.08), 0 1px 2px rgba(0,0,0,.05);
    --shadow-md:    0 4px 16px rgba(0,0,0,.10);
  }

  html, body { height: 100%; font-family: 'Inter', sans-serif; background: var(--body-bg); color: var(--text-primary); }

  /* ── Layout ───────────────────────────────────────────────────── */
  .layout { display: flex; min-height: 100vh; }

  /* ── Sidebar ──────────────────────────────────────────────────── */
  .sidebar {
    width: 260px;
    background: var(--sidebar-bg);
    display: flex;
    flex-direction: column;
    position: fixed;
    top: 0; left: 0; bottom: 0;
    z-index: 100;
  }

  .sidebar-brand {
    padding: 24px 20px 20px;
    border-bottom: 1px solid rgba(255,255,255,.12);
  }
  .sidebar-brand .brand-row {
    display: flex; align-items: center; gap: 10px;
  }
  .sidebar-brand .brand-icon {
    width: 34px; height: 34px;
    background: rgba(255,255,255,.15);
    border-radius: 8px;
    display: grid; place-items: center;
  }
  .sidebar-brand h1 { font-size: 17px; font-weight: 700; color: #fff; letter-spacing: -.3px; }
  .sidebar-brand p  { font-size: 11px; color: rgba(255,255,255,.5); margin-top: 3px; padding-left: 44px; }

  .sidebar-nav { flex: 1; padding: 16px 10px; overflow-y: auto; }

  .nav-section-label {
    font-size: 10px; font-weight: 600;
    letter-spacing: .08em; text-transform: uppercase;
    color: rgba(255,255,255,.35);
    padding: 14px 10px 6px;
  }

  .nav-item {
    display: flex; align-items: center; gap: 10px;
    padding: 9px 12px;
    border-radius: 8px;
    color: var(--sidebar-text);
    text-decoration: none;
    font-size: 14px; font-weight: 500;
    transition: background .15s;
    cursor: pointer;
  }
  .nav-item:hover   { background: var(--sidebar-hover-bg); }
  .nav-item.active  { background: var(--sidebar-active-bg); color: #fff; }
  .nav-item svg     { flex-shrink: 0; opacity: .8; }
  .nav-item.active svg { opacity: 1; }

  .sidebar-footer {
    padding: 14px 14px 18px;
    border-top: 1px solid rgba(255,255,255,.12);
  }
  .user-card {
    display: flex; align-items: center; gap: 10px;
    margin-bottom: 12px;
  }
  .user-avatar {
    width: 36px; height: 36px; border-radius: 50%;
    background: var(--accent); display: grid; place-items: center;
    font-size: 14px; font-weight: 700; color: #fff; flex-shrink: 0;
  }
  .user-name  { font-size: 13px; font-weight: 600; color: #fff; }
  .user-role  { font-size: 11px; color: rgba(255,255,255,.45); }

  .btn-signout {
    display: flex; align-items: center; justify-content: center; gap: 8px;
    width: 100%; padding: 9px;
    background: rgba(255,255,255,.1); border: none; border-radius: 8px;
    color: rgba(255,255,255,.75); font-size: 13px; font-weight: 500;
    cursor: pointer; transition: background .15s; font-family: inherit;
    text-decoration: none;
  }
  .btn-signout:hover { background: rgba(255,255,255,.18); color: #fff; }

  /* ── Main ─────────────────────────────────────────────────────── */
  .main { margin-left: 260px; flex: 1; display: flex; flex-direction: column; }

  .topbar {
    display: flex; align-items: center; justify-content: space-between;
    padding: 20px 32px;
    background: var(--card-bg);
    border-bottom: 1px solid var(--border);
  }
  .topbar-title { display: flex; align-items: center; gap: 10px; }
  .topbar-title h2 { font-size: 20px; font-weight: 700; letter-spacing: -.3px; }
  .topbar-badge {
    background: var(--accent); color: #fff;
    font-size: 11px; font-weight: 600;
    padding: 2px 8px; border-radius: 20px;
  }

  .content { padding: 28px 32px; }

  /* ── Stats strip ──────────────────────────────────────────────── */
  .stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 28px; }

  .stat-card {
    background: var(--card-bg);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 18px 20px;
    box-shadow: var(--shadow);
    display: flex; align-items: center; gap: 14px;
  }
  .stat-icon {
    width: 42px; height: 42px; border-radius: 10px;
    display: grid; place-items: center; flex-shrink: 0;
  }
  .stat-icon.teal   { background: #e6f7f5; color: var(--accent-dim); }
  .stat-icon.amber  { background: #fef9ec; color: #d97706; }
  .stat-icon.green  { background: #ecfdf5; color: #059669; }
  .stat-icon.orange { background: #fff7ed; color: #ea580c; }

  .stat-value { font-size: 22px; font-weight: 700; letter-spacing: -.5px; }
  .stat-label { font-size: 12px; color: var(--text-muted); margin-top: 2px; }

  /* ── Table card ───────────────────────────────────────────────── */
  .card {
    background: var(--card-bg);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    box-shadow: var(--shadow);
    overflow: hidden;
  }
  .card-header {
    padding: 18px 22px;
    border-bottom: 1px solid var(--border);
    display: flex; align-items: center; justify-content: space-between;
  }
  .card-header h3 { font-size: 15px; font-weight: 600; }

  table { width: 100%; border-collapse: collapse; }
  thead th {
    padding: 11px 18px;
    text-align: left;
    font-size: 11px; font-weight: 600;
    letter-spacing: .06em; text-transform: uppercase;
    color: var(--text-muted);
    background: #f8fafc;
    border-bottom: 1px solid var(--border);
  }
  tbody tr { transition: background .12s; }
  tbody tr:hover { background: #f8fafc; }
  tbody tr + tr td { border-top: 1px solid var(--border); }
  tbody td { padding: 13px 18px; font-size: 13.5px; vertical-align: middle; }

  .order-id { font-weight: 600; color: var(--text-muted); }

  .badge {
    display: inline-flex; align-items: center; gap: 5px;
    padding: 3px 10px;
    border-radius: 20px;
    font-size: 11.5px; font-weight: 600;
  }
  .badge-dot { width: 6px; height: 6px; border-radius: 50%; flex-shrink: 0; }

  .badge.pending   { background: #fef9ec; color: #b45309; }
  .badge.pending .badge-dot { background: var(--status-pending); }
  .badge.complete  { background: #ecfdf5; color: #065f46; }
  .badge.complete .badge-dot { background: var(--status-complete); }
  .badge.cancelled { background: #fef2f2; color: #991b1b; }
  .badge.cancelled .badge-dot { background: var(--status-cancelled); }

  .badge.unpaid { background: #fff7ed; color: #9a3412; }
  .badge.unpaid .badge-dot { background: var(--status-unpaid); }
  .badge.paid   { background: #ecfdf5; color: #065f46; }
  .badge.paid   .badge-dot { background: var(--status-paid); }

  .amount { font-weight: 600; }

  .empty-state {
    text-align: center; padding: 56px 24px; color: var(--text-muted);
  }
  .empty-state svg { margin-bottom: 14px; opacity: .4; }
  .empty-state p   { font-size: 14px; }

  /* ── Responsive ───────────────────────────────────────────────── */
  @media (max-width: 900px) {
    .stats { grid-template-columns: repeat(2,1fr); }
  }
  @media (max-width: 640px) {
    .sidebar { width: 0; overflow: hidden; }
    .main    { margin-left: 0; }
    .stats   { grid-template-columns: 1fr; }
    .topbar, .content { padding-left: 16px; padding-right: 16px; }
    table thead { display: none; }
    tbody td { display: block; padding: 6px 16px; }
    tbody td::before {
      content: attr(data-label) ': ';
      font-weight: 600; color: var(--text-muted); font-size: 11px;
    }
  }
</style>
</head>
<body>
<div class="layout">

  <!-- ── Sidebar ──────────────────────────────────────────────── -->
  <aside class="sidebar">
    <div class="sidebar-brand">
      <div class="brand-row">
        <div class="brand-icon">
          <!-- Store / cart icon -->
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/>
            <line x1="3" y1="6" x2="21" y2="6"/>
            <path d="M16 10a4 4 0 0 1-8 0"/>
          </svg>
        </div>
        <h1>TownshipTrade</h1>
      </div>
      <p>Admin Panel</p>
    </div>

    <nav class="sidebar-nav">
      <div class="nav-section-label">Main</div>

      <a href="dashboard.php" class="nav-item">
        <!-- Dashboard icon -->
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/>
          <rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>
        </svg>
        Dashboard
      </a>

      <a href="users.php" class="nav-item">
        <!-- Users icon -->
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
          <circle cx="9" cy="7" r="4"/>
          <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
          <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
        </svg>
        Users
      </a>

      <a href="products.php" class="nav-item">
        <!-- Box / product icon -->
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>
          <polyline points="3.27 6.96 12 12.01 20.73 6.96"/>
          <line x1="12" y1="22.08" x2="12" y2="12"/>
        </svg>
        Products
      </a>

      <a href="orders.php" class="nav-item active">
        <!-- Shopping cart / orders icon -->
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
          <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
        </svg>
        Orders
      </a>

      <?php if($user['role']==='superadmin'): ?>
      <div class="nav-section-label">Super Admin</div>

      <a href="admins.php" class="nav-item">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
          <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
        </svg>
        Admin Accounts
      </a>

      <a href="audit.php" class="nav-item">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
          <polyline points="14 2 14 8 20 8"/>
          <line x1="16" y1="13" x2="8" y2="13"/>
          <line x1="16" y1="17" x2="8" y2="17"/>
          <polyline points="10 9 9 9 8 9"/>
        </svg>
        Audit Log
      </a>
      <?php endif; ?>

      <div class="nav-section-label">Platform</div>

      <a href="categories.php" class="nav-item">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/>
          <line x1="7" y1="7" x2="7.01" y2="7"/>
        </svg>
        Categories
      </a>

      <a href="../marketplace.php" class="nav-item" target="_blank">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="12" cy="12" r="10"/>
          <line x1="2" y1="12" x2="22" y2="12"/>
          <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>
        </svg>
        View Site
      </a>
    </nav>

    <div class="sidebar-footer">
      <div class="user-card">
        <div class="user-avatar"><?= strtoupper(substr($user['name'] ?? 'U', 0, 1)) ?></div>
        <div>
          <div class="user-name"><?= sanitize($user['name'] ?? 'User') ?></div>
          <div class="user-role"><?= sanitize($user['role'] ?? 'admin') ?></div>
        </div>
      </div>
      <a href="#" onclick="logout()" class="btn-signout">
        <!-- Log-out icon -->
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
          <polyline points="16 17 21 12 16 7"/>
          <line x1="21" y1="12" x2="9" y2="12"/>
        </svg>
        Sign Out
      </a>
    </div>
  </aside>

  <!-- ── Main content ──────────────────────────────────────────── -->
  <div class="main">

    <div class="topbar">
      <div class="topbar-title">
        <!-- Cart icon in header -->
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="var(--accent)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
          <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
        </svg>
        <h2>Orders</h2>
        <span class="topbar-badge"><?= count($orders) ?></span>
      </div>
    </div>

    <div class="content">

      <?php
        // ── Compute quick stats ──────────────────────────────────
        $totalRevenue = 0; $pending = 0; $complete = 0; $unpaid = 0;
        foreach ($orders as $o) {
          $totalRevenue += $o['total_price'];
          if ($o['status']          === 'pending')   $pending++;
          if ($o['status']          === 'complete')  $complete++;
          if ($o['payment_status']  === 'unpaid')    $unpaid++;
        }
      ?>

      <!-- Stats -->
      <div class="stats">
        <div class="stat-card">
          <div class="stat-icon teal">
            <!-- List icon -->
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/>
              <line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/>
            </svg>
          </div>
          <div>
            <div class="stat-value"><?= count($orders) ?></div>
            <div class="stat-label">Total Orders</div>
          </div>
        </div>

        <div class="stat-card">
          <div class="stat-icon amber">
            <!-- Clock icon -->
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="12" r="10"/>
              <polyline points="12 6 12 12 16 14"/>
            </svg>
          </div>
          <div>
            <div class="stat-value"><?= $pending ?></div>
            <div class="stat-label">Pending</div>
          </div>
        </div>

        <div class="stat-card">
          <div class="stat-icon green">
            <!-- Check-circle icon -->
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
              <polyline points="22 4 12 14.01 9 11.01"/>
            </svg>
          </div>
          <div>
            <div class="stat-value"><?= $complete ?></div>
            <div class="stat-label">Completed</div>
          </div>
        </div>

        <div class="stat-card">
          <div class="stat-icon orange">
            <!-- Dollar-sign icon -->
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <line x1="12" y1="1" x2="12" y2="23"/>
              <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
            </svg>
          </div>
          <div>
            <div class="stat-value">R<?= number_format($totalRevenue, 2) ?></div>
            <div class="stat-label">Total Revenue</div>
          </div>
        </div>
      </div>

      <!-- Orders table -->
      <div class="card">
        <div class="card-header">
          <h3>All Orders</h3>
        </div>

        <?php if (empty($orders)): ?>
          <div class="empty-state">
            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
              <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
            </svg>
            <p>No orders found.</p>
          </div>
        <?php else: ?>
          <table>
            <thead>
              <tr>
                <th>#</th>
                <th>Product</th>
                <th>Buyer</th>
                <th>Qty</th>
                <th>Total</th>
                <th>Status</th>
                <th>Payment</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($orders as $o): ?>
              <?php
                $statusClass  = match($o['status'])         { 'complete' => 'complete', 'cancelled' => 'cancelled', default => 'pending' };
                $paymentClass = ($o['payment_status'] === 'paid') ? 'paid' : 'unpaid';
              ?>
              <tr>
                <td data-label="#" class="order-id">#<?= $o['id'] ?></td>
                <td data-label="Product"><?= htmlspecialchars($o['product_name']) ?></td>
                <td data-label="Buyer"><?= htmlspecialchars($o['buyer_name']) ?></td>
                <td data-label="Qty"><?= (int)$o['quantity'] ?></td>
                <td data-label="Total" class="amount">R<?= number_format($o['total_price'], 2) ?></td>
                <td data-label="Status">
                  <span class="badge <?= $statusClass ?>">
                    <span class="badge-dot"></span>
                    <?= ucfirst($o['status']) ?>
                  </span>
                </td>
                <td data-label="Payment">
                  <span class="badge <?= $paymentClass ?>">
                    <span class="badge-dot"></span>
                    <?= ucfirst($o['payment_status']) ?>
                  </span>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>
      </div>

    </div><!-- /content -->
  </div><!-- /main -->
</div><!-- /layout -->
<script>
async function logout(){const fd=new FormData();fd.append('action','logout');const r=await fetch('../php/auth.php',{method:'POST',body:fd});const d=await r.json();if(d.success)window.location.href=d.redirect}
</script>
</body>
</html>
