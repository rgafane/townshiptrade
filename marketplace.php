
<?php
require_once __DIR__ . '/config.php';
startSecureSession();

$db   = getDB();
$user = isLoggedIn() ? currentUser() : null;

$search   = trim($_GET['search'] ?? '');
$catSlug  = $_GET['cat'] ?? '';
$province = $_GET['province'] ?? '';
$sortBy   = $_GET['sort'] ?? 'newest';
$params   = [];
$where    = ["p.status = 'active'"];

if ($search)   { $where[] = "p.title LIKE ?"; $params[] = "%$search%"; }
if ($province) { $where[] = "p.province = ?"; $params[] = $province; }
if ($catSlug)  { $where[] = "c.slug = ?";     $params[] = $catSlug; }

$order = match($sortBy) {
    'price_asc'  => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    default      => 'p.created_at DESC',
};

$sql = "SELECT p.*, u.full_name AS seller, u.township AS seller_township, c.name AS cat_name, c.slug AS cat_slug
        FROM products p
        JOIN users u ON p.seller_id = u.id
        JOIN categories c ON p.category_id = c.id
        WHERE " . implode(' AND ', $where) . " ORDER BY $order";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$categories = $db->query("SELECT * FROM categories WHERE is_active=1")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Marketplace – TownshipTrade</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet"/>
  <style>
    :root{
      --teal-900:#0d4f5c;--teal-700:#0e7490;--teal-500:#06b6d4;--teal-400:#22d3ee;
      --teal-100:#cffafe;--teal-50:#ecfeff;--white:#fff;--slate-50:#f8fafc;
      --slate-100:#f1f5f9;--slate-200:#e2e8f0;--slate-400:#94a3b8;
      --slate-500:#64748b;--slate-700:#334155;--slate-900:#0f172a;
      --green:#10b981;--red:#ef4444;--font:'Inter',sans-serif;
    }
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
    body{font-family:var(--font);background:var(--slate-50);color:var(--slate-700);font-size:14px}

    /* Nav */
    nav{background:linear-gradient(135deg,var(--teal-900),var(--teal-700));padding:0 28px;height:60px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:100;box-shadow:0 2px 12px rgba(0,0,0,.18)}
    .brand{font-weight:800;font-size:1.2rem;color:#fff;text-decoration:none;display:flex;align-items:center;gap:10px;letter-spacing:-.4px}
    .brand-icon{background:rgba(255,255,255,.15);border-radius:7px;padding:5px;display:flex;align-items:center}
    .nav-links{display:flex;align-items:center;gap:8px}
    .nav-link{color:rgba(255,255,255,.8);text-decoration:none;font-size:.82rem;font-weight:500;padding:6px 14px;border-radius:20px;transition:all .2s;display:flex;align-items:center;gap:6px}
    .nav-link:hover{background:rgba(255,255,255,.12);color:#fff}
    .nav-link.cta{background:rgba(255,255,255,.15);border:1px solid rgba(255,255,255,.25);color:#fff}
    .nav-user{display:flex;align-items:center;gap:8px;color:#fff;font-size:.82rem;font-weight:500}
    .nav-avatar{width:30px;height:30px;border-radius:50%;background:var(--teal-500);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.78rem;color:#fff}

    /* Hero */
    .hero{background:linear-gradient(135deg,var(--teal-900) 0%,var(--teal-700) 60%,var(--teal-500) 100%);padding:52px 28px;text-align:center;color:#fff;position:relative;overflow:hidden}
    .hero::before{content:'';position:absolute;width:400px;height:400px;border-radius:50%;background:rgba(255,255,255,.04);top:-120px;right:-60px}
    .hero h1{font-weight:900;font-size:2rem;margin-bottom:10px;letter-spacing:-1px;display:flex;align-items:center;justify-content:center;gap:14px}
    .hero h1 svg{flex-shrink:0;opacity:.9}
    .hero p{font-size:.9rem;color:rgba(255,255,255,.72);margin-bottom:26px;font-weight:400}
    .search-bar{display:flex;max-width:540px;margin:0 auto;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,.15)}
    .search-bar input{flex:1;padding:13px 18px;border:none;outline:none;font-family:var(--font);font-size:.9rem;color:var(--slate-900)}
    .search-bar button{padding:13px 22px;background:var(--teal-500);border:none;color:#fff;font-weight:700;cursor:pointer;font-size:.88rem;font-family:var(--font);transition:background .2s;display:flex;align-items:center;gap:7px}
    .search-bar button:hover{background:var(--teal-700)}

    /* Layout */
    .page-body{display:flex;gap:22px;padding:26px 28px;max-width:1280px;margin:0 auto}
    .sidebar-filter{width:210px;flex-shrink:0}
    .products-area{flex:1}

    /* Filter Sidebar */
    .filter-card{background:#fff;border-radius:12px;border:1px solid var(--slate-200);padding:16px;margin-bottom:14px;box-shadow:0 1px 3px rgba(0,0,0,.04)}
    .filter-card h4{font-weight:700;font-size:.82rem;color:var(--slate-900);margin-bottom:12px;display:flex;align-items:center;gap:7px;letter-spacing:-.2px}
    .filter-card h4 svg{color:var(--slate-400)}
    .cat-btn{display:flex;align-items:center;gap:8px;width:100%;padding:7px 10px;border:none;border-radius:7px;background:transparent;font-family:var(--font);font-size:.8rem;font-weight:500;color:var(--slate-600);cursor:pointer;text-decoration:none;transition:all .2s;margin-bottom:2px}
    .cat-btn:hover{background:var(--teal-50);color:var(--teal-700)}
    .cat-btn.active{background:var(--teal-50);color:var(--teal-700);font-weight:600}
    .cat-btn svg{flex-shrink:0;color:var(--slate-400)}
    .cat-btn.active svg{color:var(--teal-600)}
    .filter-select{width:100%;padding:8px 12px;border:1.5px solid var(--slate-200);border-radius:7px;font-family:var(--font);font-size:.8rem;color:var(--slate-700);background:#fff;outline:none;appearance:none;cursor:pointer}
    .filter-select:focus{border-color:var(--teal-500)}

    /* Product Grid */
    .top-bar{display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;flex-wrap:wrap;gap:10px}
    .top-bar h2{font-weight:700;font-size:1rem;color:var(--slate-900);letter-spacing:-.3px}
    .sort-select{padding:7px 12px;border:1.5px solid var(--slate-200);border-radius:7px;font-family:var(--font);font-size:.8rem;color:var(--slate-700);background:#fff;outline:none;cursor:pointer}
    .sort-select:focus{border-color:var(--teal-500)}
    .products-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:16px}
    .product-card{background:#fff;border-radius:12px;border:1px solid var(--slate-200);overflow:hidden;box-shadow:0 1px 3px rgba(0,0,0,.04);transition:transform .2s,box-shadow .2s;cursor:pointer}
    .product-card:hover{transform:translateY(-3px);box-shadow:0 8px 24px rgba(14,116,144,.12)}
    .product-img{width:100%;height:160px;background:var(--slate-100);display:flex;align-items:center;justify-content:center;overflow:hidden;color:var(--slate-300)}
    .product-img img{width:100%;height:100%;object-fit:cover}
    .product-body{padding:13px}
    .product-cat{font-size:.65rem;font-weight:700;color:var(--teal-700);text-transform:uppercase;letter-spacing:.07em;margin-bottom:4px}
    .condition-chip{display:inline-block;padding:2px 8px;border-radius:8px;font-size:.64rem;font-weight:600;background:var(--slate-100);color:var(--slate-500);margin-bottom:6px}
    .condition-chip.new{background:#dcfce7;color:#166534}
    .product-title{font-size:.85rem;font-weight:600;color:var(--slate-900);margin-bottom:6px;line-height:1.35;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;letter-spacing:-.2px}
    .product-location{font-size:.7rem;color:var(--slate-400);margin-bottom:10px;display:flex;align-items:center;gap:4px}
    .product-footer{display:flex;align-items:center;justify-content:space-between}
    .product-price{font-weight:800;font-size:1.05rem;color:var(--teal-700);letter-spacing:-.4px}
    .btn-buy{padding:6px 14px;background:var(--teal-700);color:#fff;border:none;border-radius:7px;font-size:.77rem;font-weight:600;cursor:pointer;transition:all .2s;font-family:var(--font)}
    .btn-buy:hover{background:var(--teal-900)}

    .empty-state{text-align:center;padding:60px 20px;color:var(--slate-400)}
    .empty-state svg{margin-bottom:14px;opacity:.4}
    .empty-state h3{font-weight:700;font-size:1rem;color:var(--slate-600);margin-bottom:6px}

    /* Modal */
    .modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:1000;align-items:center;justify-content:center;padding:20px}
    .modal-overlay.open{display:flex}
    .modal{background:#fff;border-radius:16px;max-width:500px;width:100%;max-height:90vh;overflow-y:auto;box-shadow:0 20px 60px rgba(0,0,0,.22)}
    .modal-head{padding:18px 22px;border-bottom:1px solid var(--slate-100);display:flex;justify-content:space-between;align-items:center}
    .modal-head h3{font-weight:700;font-size:1rem;color:var(--slate-900);letter-spacing:-.3px}
    .modal-close{background:none;border:none;cursor:pointer;color:var(--slate-400);display:flex;align-items:center;padding:2px;border-radius:5px;transition:all .2s}
    .modal-close:hover{background:var(--slate-100);color:var(--slate-700)}
    .modal-body{padding:22px}
    .modal-img{width:100%;height:190px;object-fit:cover;border-radius:10px;margin-bottom:14px;background:var(--slate-100);display:flex;align-items:center;justify-content:center;color:var(--slate-300);overflow:hidden}
    .modal-img img{width:100%;height:100%;object-fit:cover;border-radius:10px}
    .modal-price{font-weight:900;font-size:1.7rem;color:var(--teal-700);margin:6px 0;letter-spacing:-.5px}
    .modal-desc{font-size:.85rem;color:var(--slate-600);line-height:1.7;margin-bottom:14px;font-weight:400}
    .modal-meta{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:18px}
    .meta-item{background:var(--slate-50);border-radius:8px;padding:10px 12px;border:1px solid var(--slate-100)}
    .meta-item label{display:block;font-size:.65rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--slate-400);margin-bottom:3px}
    .meta-item span{font-size:.83rem;font-weight:600;color:var(--slate-800)}
    .qty-row{display:flex;align-items:center;gap:12px;margin-bottom:18px}
    .qty-row label{font-size:.83rem;font-weight:600;color:var(--slate-700)}
    .qty-input{width:70px;padding:8px 10px;border:1.5px solid var(--slate-200);border-radius:8px;font-family:var(--font);text-align:center;font-size:.9rem;outline:none}
    .qty-input:focus{border-color:var(--teal-500)}
    .btn-full{display:flex;align-items:center;justify-content:center;gap:8px;width:100%;padding:12px;border:none;border-radius:9px;font-family:var(--font);font-size:.9rem;font-weight:700;cursor:pointer;transition:all .2s;letter-spacing:-.2px}
    .btn-full.primary{background:linear-gradient(135deg,var(--teal-700),var(--teal-500));color:#fff;box-shadow:0 4px 14px rgba(6,182,212,.3)}
    .btn-full.primary:hover{transform:translateY(-1px);box-shadow:0 6px 20px rgba(6,182,212,.4)}
    .m-alert{padding:10px 13px;border-radius:8px;font-size:.81rem;margin-bottom:12px;font-weight:500;display:none}
    .m-alert.success{background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0;display:block}
    .m-alert.error{background:#fef2f2;color:#b91c1c;border:1px solid #fecaca;display:block}

    .toast{position:fixed;bottom:24px;left:50%;transform:translateX(-50%) translateY(80px);background:var(--slate-900);color:#fff;padding:10px 22px;border-radius:30px;font-size:.82rem;font-weight:500;z-index:9999;transition:transform .35s cubic-bezier(.34,1.56,.64,1)}
    .toast.show{transform:translateX(-50%) translateY(0)}
    @media(max-width:768px){.page-body{flex-direction:column}.sidebar-filter{width:100%}.hero h1{font-size:1.5rem}}
  </style>
</head>
<body>

<!-- Nav -->
<nav>
  <a class="brand" href="marketplace.php">
    <span class="brand-icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg></span>
    TownshipTrade
  </a>
  <div class="nav-links">
    <?php if($user): ?>
      <?php if(in_array($user['role'],['seller','admin','superadmin'])): ?>
        <a class="nav-link" href="seller/dashboard.php"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg> My Shop</a>
      <?php endif; ?>
      <?php if(in_array($user['role'],['admin','superadmin'])): ?>
        <a class="nav-link" href="admin/dashboard.php"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="20" x2="12" y2="10"/><line x1="18" y1="20" x2="18" y2="4"/><line x1="6" y1="20" x2="6" y2="16"/></svg> Admin</a>
      <?php endif; ?>
      <div class="nav-user">
        <div class="nav-avatar"><?= strtoupper(substr($user['name'],0,1)) ?></div>
        <?= sanitize(explode(' ',$user['name'])[0]) ?>
      </div>
      <a class="nav-link" href="#" onclick="logout()"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg> Sign Out</a>
    <?php else: ?>
      <a class="nav-link" href="index.php">Sign In</a>
      <a class="nav-link cta" href="index.php">Join Free</a>
    <?php endif; ?>
  </div>
</nav>

<!-- Hero -->
<div class="hero">
  <h1>
    <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
    School Supplies for Every Learner
  </h1>
  <p>Buy affordable supplies from township sellers near you</p>
  <form class="search-bar" method="GET">
    <input type="text" name="search" placeholder="Search for exercise books, bags, calculators..." value="<?= sanitize($search) ?>"/>
    <?php if($catSlug): ?><input type="hidden" name="cat" value="<?= sanitize($catSlug) ?>"/><?php endif; ?>
    <?php if($province): ?><input type="hidden" name="province" value="<?= sanitize($province) ?>"/><?php endif; ?>
    <button type="submit">
      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
      Search
    </button>
  </form>
</div>

<!-- Body -->
<div class="page-body">

  <!-- Sidebar -->
  <aside class="sidebar-filter">
    <div class="filter-card">
      <h4>
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>
        Categories
      </h4>
      <a class="cat-btn <?= !$catSlug?'active':'' ?>" href="marketplace.php">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
        All Items
      </a>
      <?php foreach($categories as $c): ?>
        <a class="cat-btn <?= $catSlug===$c['slug']?'active':'' ?>" href="?cat=<?= urlencode($c['slug']) ?><?= $search?"&search=".urlencode($search):'' ?>">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
          <?= sanitize($c['name']) ?>
        </a>
      <?php endforeach; ?>
    </div>

    <div class="filter-card">
      <h4>
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
        Province
      </h4>
      <form method="GET">
        <?php if($catSlug): ?><input type="hidden" name="cat" value="<?= sanitize($catSlug) ?>"/><?php endif; ?>
        <?php if($search): ?><input type="hidden" name="search" value="<?= sanitize($search) ?>"/><?php endif; ?>
        <select class="filter-select" name="province" onchange="this.form.submit()">
          <option value="">All Provinces</option>
          <?php foreach(['Gauteng','Western Cape','KwaZulu-Natal','Eastern Cape','Limpopo','Mpumalanga','Free State','North West','Northern Cape'] as $prov): ?>
            <option <?= $province===$prov?'selected':'' ?>><?= $prov ?></option>
          <?php endforeach; ?>
        </select>
      </form>
    </div>
  </aside>

  <!-- Products -->
  <div class="products-area">
    <div class="top-bar">
      <h2><?= count($products) ?> listing<?= count($products)!==1?'s':'' ?> found</h2>
      <form method="GET" style="display:flex;align-items:center;gap:8px">
        <?php if($search):   ?><input type="hidden" name="search" value="<?= sanitize($search) ?>"/><?php endif; ?>
        <?php if($catSlug):  ?><input type="hidden" name="cat" value="<?= sanitize($catSlug) ?>"/><?php endif; ?>
        <?php if($province): ?><input type="hidden" name="province" value="<?= sanitize($province) ?>"/><?php endif; ?>
        <span style="font-size:.78rem;color:var(--slate-500);font-weight:500">Sort:</span>
        <select class="sort-select" name="sort" onchange="this.form.submit()">
          <option value="newest" <?= $sortBy==='newest'?'selected':'' ?>>Newest First</option>
          <option value="price_asc" <?= $sortBy==='price_asc'?'selected':'' ?>>Price: Low to High</option>
          <option value="price_desc" <?= $sortBy==='price_desc'?'selected':'' ?>>Price: High to Low</option>
        </select>
      </form>
    </div>

    <?php if(empty($products)): ?>
      <div class="empty-state">
        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        <h3>No products found</h3>
        <p>Try a different search or category</p>
      </div>
    <?php else: ?>
    <div class="products-grid">
      <?php foreach($products as $p): ?>
      <div class="product-card" onclick="openModal(<?= htmlspecialchars(json_encode($p),ENT_QUOTES) ?>)">
        <div class="product-img">
          <?php if($p['image']): ?>
            <img src="uploads/<?= sanitize($p['image']) ?>" alt="<?= sanitize($p['title']) ?>"/>
          <?php else: ?>
            <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
          <?php endif; ?>
        </div>
        <div class="product-body">
          <div class="product-cat"><?= sanitize($p['cat_name']) ?></div>
          <span class="condition-chip <?= $p['condition_type']==='new'?'new':'' ?>"><?= ucfirst($p['condition_type']) ?></span>
          <div class="product-title"><?= sanitize($p['title']) ?></div>
          <div class="product-location">
            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
            <?= sanitize($p['township']??'') ?>, <?= sanitize($p['province']??'') ?>
          </div>
          <div class="product-footer">
            <span class="product-price">R<?= number_format($p['price'],2) ?></span>
            <button class="btn-buy" onclick="event.stopPropagation();openModal(<?= htmlspecialchars(json_encode($p),ENT_QUOTES) ?>)">Buy Now</button>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</div>

<!-- Modal -->
<div class="modal-overlay" id="modal" onclick="closeModal(event)">
  <div class="modal">
    <div class="modal-head">
      <h3 id="m-title">Product</h3>
      <button class="modal-close" onclick="closeModal()">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>
    <div class="modal-body">
      <div class="modal-img" id="m-img">
        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
      </div>
      <div id="m-alert"></div>
      <div id="m-cat" style="font-size:.68rem;font-weight:700;color:var(--teal-700);text-transform:uppercase;letter-spacing:.07em;margin-bottom:4px"></div>
      <div class="modal-price" id="m-price">R0.00</div>
      <p class="modal-desc" id="m-desc"></p>
      <div class="modal-meta">
        <div class="meta-item"><label>Condition</label><span id="m-cond"></span></div>
        <div class="meta-item"><label>Available</label><span id="m-qty"></span></div>
        <div class="meta-item"><label>Seller</label><span id="m-seller"></span></div>
        <div class="meta-item"><label>Location</label><span id="m-loc"></span></div>
      </div>
      <div class="qty-row">
        <label for="m-qty-input">Quantity:</label>
        <input type="number" id="m-qty-input" class="qty-input" value="1" min="1"/>
      </div>
      <button class="btn-full primary" onclick="placeOrder()">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
        Place Order
      </button>
    </div>
  </div>
</div>

<div class="toast" id="toast"></div>
<script>
let currentProduct=null;
function openModal(p){
  currentProduct=p;
  document.getElementById('m-title').textContent=p.title;
  document.getElementById('m-cat').textContent=p.cat_name;
  document.getElementById('m-price').textContent='R'+parseFloat(p.price).toFixed(2);
  document.getElementById('m-desc').textContent=p.description||'No description provided.';
  document.getElementById('m-cond').textContent=p.condition_type.charAt(0).toUpperCase()+p.condition_type.slice(1);
  document.getElementById('m-qty').textContent=p.quantity+' available';
  document.getElementById('m-seller').textContent=p.seller;
  document.getElementById('m-loc').textContent=(p.township||'')+', '+(p.province||'');
  const imgEl=document.getElementById('m-img');
  imgEl.innerHTML=p.image
    ?`<img src="uploads/${p.image}" alt="${p.title}"/>`
    :`<svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>`;
  document.getElementById('m-qty-input').max=p.quantity;
  document.getElementById('m-qty-input').value=1;
  document.getElementById('m-alert').innerHTML='';
  document.getElementById('modal').classList.add('open');
}
function closeModal(e){
  if(!e||e.target.id==='modal'||e.target.classList.contains('modal-close')||e.target.closest('.modal-close'))
    document.getElementById('modal').classList.remove('open');
}
async function placeOrder(){
  <?php if(!$user): ?>window.location.href='index.php?redirect=1';return;<?php endif; ?>
  const qty=parseInt(document.getElementById('m-qty-input').value);
  if(!qty||qty<1){showModalAlert('Enter a valid quantity.','error');return;}
  const fd=new FormData();fd.append('action','order');fd.append('product_id',currentProduct.id);fd.append('quantity',qty);
  const r=await fetch('php/order.php',{method:'POST',body:fd});
  const d=await r.json();
  if(d.success){showModalAlert('Order placed! The seller will contact you.','success');toast('Order placed successfully!');}
  else showModalAlert(d.message||'Could not place order.','error');
}
function showModalAlert(msg,type){document.getElementById('m-alert').innerHTML=`<div class="m-alert ${type}">${msg}</div>`}
function toast(msg){const t=document.getElementById('toast');t.textContent=msg;t.classList.add('show');setTimeout(()=>t.classList.remove('show'),3200)}
async function logout(){const fd=new FormData();fd.append('action','logout');const r=await fetch('php/auth.php',{method:'POST',body:fd});const d=await r.json();if(d.success)window.location.href=d.redirect}
</script>
</body>
</html>

