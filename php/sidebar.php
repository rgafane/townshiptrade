<?php
// Shared admin sidebar — include after requireRole()
$pendingCount = 0;
try {
    $pendingCount = getDB()->query("SELECT COUNT(*) FROM products WHERE status='pending'")->fetchColumn();
} catch(Exception $e) {}
$u = currentUser();
$currentFile = basename($_SERVER['PHP_SELF']);
function navLink($file, $icon, $label, $badge = 0) {
    global $currentFile;
    $active = $currentFile === $file ? 'active' : '';
    $b = $badge > 0 ? "<span class=\"nav-badge\">{$badge}</span>" : '';
    return "<a class=\"nav-link {$active}\" href=\"{$file}\">" . icon($icon,'18') . " {$label}{$b}</a>";
}
?>
<aside class="sidebar">
  <div class="sidebar-brand">
    <h1><?= icon('cart','22') ?> TownshipTrade</h1>
    <small>Admin Panel</small>
  </div>
  <nav class="sidebar-nav">
    <div class="nav-section">Main</div>
    <?= navLink('dashboard.php','bar-chart','Dashboard') ?>
    <?= navLink('users.php','users','Users') ?>
    <?= navLink('products.php','package','Products', $pendingCount) ?>
    <?= navLink('orders.php','shopping-bag','Orders') ?>
    <?php if($u['role']==='superadmin'): ?>
    <div class="nav-section">Super Admin</div>
    <?= navLink('admins.php','lock','Admin Accounts') ?>
    <?= navLink('audit.php','clipboard','Audit Log') ?>
    <?php endif; ?>
    <div class="nav-section">Platform</div>
    <?= navLink('categories.php','tag','Categories') ?>
    <a class="nav-link" href="../marketplace.php" target="_blank"><?= icon('globe','18') ?> View Site</a>
  </nav>
  <div class="sidebar-footer">
    <div class="user-chip">
      <div class="avatar"><?= strtoupper(substr($u['name'],0,1)) ?></div>
      <div class="user-chip-info">
        <strong><?= sanitize($u['name']) ?></strong>
        <span><?= $u['role'] ?></span>
      </div>
    </div>
    <a class="btn-logout" href="#" onclick="logout()"><?= icon('log-out','15') ?> Sign Out</a>
  </div>
</aside>
