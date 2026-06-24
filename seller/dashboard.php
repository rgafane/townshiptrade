<?php
require_once __DIR__ . '/../config.php';
startSecureSession();
requireRole('seller','admin','superadmin');

$user = currentUser();
$db   = getDB();

// ── Handle AJAX ─────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'];

    // ── List New Product ─
    if ($action === 'add_product') {
        $title      = trim($_POST['title'] ?? '');
        $desc       = trim($_POST['description'] ?? '');
        $price      = (float)($_POST['price'] ?? 0);
        $qty        = (int)($_POST['quantity'] ?? 1);
        $catId      = (int)($_POST['category_id'] ?? 0);
        $condition  = in_array($_POST['condition']??'',['new','used','refurbished']) ? $_POST['condition'] : 'new';
        $province   = trim($_POST['province'] ?? '');
        $township   = trim($_POST['township'] ?? '');

        if (!$title || !$price || !$catId) {
            echo json_encode(['success'=>false,'message'=>'Title, price and category are required.']);
            exit;
        }

        // Handle image upload
        $imageName = null;
        if (!empty($_FILES['image']['tmp_name'])) {
            $allowedMime = ['image/jpeg','image/png','image/webp','image/gif'];
            $allowedExt  = ['jpg','jpeg','png','webp','gif'];

            // Validate actual file content, not the browser-supplied type
            $finfo    = new finfo(FILEINFO_MIME_TYPE);
            $realMime = $finfo->file($_FILES['image']['tmp_name']);
            if (!in_array($realMime, $allowedMime, true)) {
                echo json_encode(['success'=>false,'message'=>'Only JPG, PNG, WebP or GIF images allowed.']);
                exit;
            }

            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowedExt, true)) {
                echo json_encode(['success'=>false,'message'=>'Invalid file extension.']);
                exit;
            }

            if ($_FILES['image']['size'] > 3 * 1024 * 1024) {
                echo json_encode(['success'=>false,'message'=>'Image must be under 3MB.']);
                exit;
            }

            // Ensure uploads directory exists
            if (!is_dir(UPLOADS_DIR) && !mkdir(UPLOADS_DIR, 0755, true)) {
                echo json_encode(['success'=>false,'message'=>'Upload directory could not be created.']);
                exit;
            }

            $imageName = uniqid('prod_') . '.' . $ext;
            $dest = UPLOADS_DIR . $imageName;
            if (!move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
                echo json_encode(['success'=>false,'message'=>'Failed to save image. Check server write permissions.']);
                exit;
            }
        }

        $stmt = $db->prepare(
            "INSERT INTO products (seller_id, category_id, title, description, price, quantity, condition_type, image, province, township, status)
             VALUES (?,?,?,?,?,?,?,?,?,?,'pending')"
        );
        $stmt->execute([$user['id'], $catId, $title, $desc, $price, $qty, $condition, $imageName, $province, $township]);
        $newId = $db->lastInsertId();
        echo json_encode(['success'=>true,'message'=>'Product listed! It will go live after admin approval.','id'=>$newId]);
        exit;
    }

    // ── Delete Product ─
    if ($action === 'delete_product') {
        $prodId = (int)($_POST['product_id'] ?? 0);
        // Only owner can delete
        $stmt = $db->prepare("SELECT image FROM products WHERE id=? AND seller_id=?");
        $stmt->execute([$prodId, $user['id']]);
        $prod = $stmt->fetch();
        if (!$prod) { echo json_encode(['success'=>false,'message'=>'Not found.']); exit; }
        if ($prod['image'] && file_exists(UPLOADS_DIR . $prod['image'])) {
            unlink(UPLOADS_DIR . $prod['image']);
        }
        $db->prepare("DELETE FROM products WHERE id=? AND seller_id=?")->execute([$prodId, $user['id']]);
        echo json_encode(['success'=>true]);
        exit;
    }

    echo json_encode(['success'=>false,'message'=>'Unknown action']);
    exit;
}

// ── Fetch seller's products ──────────────────
$myProducts = $db->prepare("SELECT p.*, c.name AS cat_name FROM products p JOIN categories c ON p.category_id=c.id WHERE p.seller_id=? ORDER BY p.created_at DESC");
$myProducts->execute([$user['id']]);
$myProducts = $myProducts->fetchAll();

$categories = $db->query("SELECT * FROM categories WHERE is_active=1 ORDER BY name")->fetchAll();

// Stats
$pStats = ['active'=>0,'pending'=>0,'sold'=>0,'total_views'=>0];
foreach ($myProducts as $p) {
    if ($p['status']==='active')  $pStats['active']++;
    if ($p['status']==='pending') $pStats['pending']++;
    if ($p['status']==='sold')    $pStats['sold']++;
    $pStats['total_views'] += (int)$p['views'];
}

// Orders for this seller
$orders = $db->prepare(
    "SELECT o.*, p.title AS product_title, u.full_name AS buyer_name, u.phone AS buyer_phone
     FROM orders o
     JOIN products p ON o.product_id = p.id
     JOIN users u ON o.buyer_id = u.id
     WHERE p.seller_id = ?
     ORDER BY o.created_at DESC LIMIT 20"
);
$orders->execute([$user['id']]);
$orders = $orders->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" /><meta name="viewport" content="width=device-width,initial-scale=1.0" />
  <title>Seller Dashboard – TownshipTrade</title>
  <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@700;800;900&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet" />
  <style>
    :root{--teal-900:#0d4f5c;--teal-700:#0e7490;--teal-500:#06b6d4;--teal-100:#cffafe;--teal-50:#ecfeff;--white:#fff;--slate-50:#f8fafc;--slate-100:#f1f5f9;--slate-200:#e2e8f0;--slate-400:#94a3b8;--slate-500:#64748b;--slate-700:#334155;--slate-900:#0f172a;--red:#ef4444;--green:#10b981;--amber:#f59e0b}
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
    body{font-family:'Poppins',sans-serif;background:var(--slate-50);color:var(--slate-700)}
    nav{background:linear-gradient(135deg,var(--teal-900),var(--teal-700));padding:0 28px;height:62px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:100;box-shadow:0 2px 12px rgba(0,0,0,.15)}
    .brand{font-family:'Nunito',sans-serif;font-weight:900;font-size:1.35rem;color:#fff;text-decoration:none;display:flex;align-items:center;gap:8px}
    .brand span{background:rgba(255,255,255,.15);border-radius:7px;padding:2px 8px}
    .nav-links{display:flex;align-items:center;gap:10px}
    .nav-link{color:rgba(255,255,255,.8);text-decoration:none;font-size:.85rem;font-weight:500;padding:6px 14px;border-radius:20px;transition:all .2s}
    .nav-link:hover{background:rgba(255,255,255,.12);color:#fff}
    .content{max-width:1200px;margin:0 auto;padding:28px}
    .page-title{font-family:'Nunito',sans-serif;font-weight:900;font-size:1.6rem;color:var(--slate-900);margin-bottom:4px}
    .page-sub{font-size:.88rem;color:var(--slate-500);margin-bottom:24px}
    .stats-row{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:14px;margin-bottom:28px}
    .scard{background:#fff;border-radius:12px;border:1px solid var(--slate-200);padding:18px;text-align:center;box-shadow:0 1px 4px rgba(0,0,0,.04)}
    .scard .icon{font-size:1.5rem;margin-bottom:4px}
    .scard .val{font-family:'Nunito',sans-serif;font-weight:900;font-size:1.6rem;color:var(--slate-900)}
    .scard .lbl{font-size:.72rem;color:var(--slate-400)}
    .two-col{display:grid;grid-template-columns:1fr 380px;gap:24px}
    @media(max-width:960px){.two-col{grid-template-columns:1fr}}
    .card{background:#fff;border-radius:14px;border:1px solid var(--slate-200);box-shadow:0 1px 4px rgba(0,0,0,.05)}
    .card-head{padding:16px 20px;border-bottom:1px solid var(--slate-100);display:flex;align-items:center;justify-content:space-between}
    .card-head h3{font-family:'Nunito',sans-serif;font-weight:800;font-size:1rem;color:var(--slate-900)}
    /* Product List */
    .prod-list{padding:8px 0}
    .prod-item{display:flex;align-items:center;gap:12px;padding:12px 18px;border-bottom:1px solid var(--slate-100)}
    .prod-item:last-child{border-bottom:none}
    .prod-thumb{width:48px;height:48px;border-radius:8px;object-fit:cover;background:var(--slate-100);display:flex;align-items:center;justify-content:center;font-size:1.3rem;flex-shrink:0}
    .prod-thumb img{width:100%;height:100%;object-fit:cover;border-radius:8px}
    .prod-info{flex:1;min-width:0}
    .prod-info h4{font-size:.85rem;font-weight:600;color:var(--slate-900);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-bottom:2px}
    .prod-info small{font-size:.72rem;color:var(--slate-400)}
    .prod-price{font-family:'Nunito',sans-serif;font-weight:800;font-size:.95rem;color:var(--teal-700);white-space:nowrap}
    .badge{display:inline-flex;padding:2px 9px;border-radius:20px;font-size:.67rem;font-weight:700}
    .badge-active{background:#d1fae5;color:#065f46}.badge-pending{background:#fef3c7;color:#92400e}
    .badge-rejected{background:#fee2e2;color:#991b1b}.badge-sold{background:#dbeafe;color:#1e40af}.badge-suspended{background:#f1f5f9;color:#475569}
    .del-btn{background:#fee2e2;color:#991b1b;border:none;border-radius:7px;padding:4px 10px;font-size:.72rem;font-weight:600;cursor:pointer;transition:all .2s}
    .del-btn:hover{background:var(--red);color:#fff}
    /* Add Product Form */
    .form-body{padding:18px}
    .field{margin-bottom:14px}
    .field label{display:block;font-size:.78rem;font-weight:600;color:var(--slate-700);margin-bottom:5px}
    .field input,.field select,.field textarea{width:100%;padding:9px 12px;border:1.5px solid var(--slate-200);border-radius:9px;font-family:'Poppins',sans-serif;font-size:.85rem;color:var(--slate-900);background:#fff;outline:none;transition:border-color .2s}
    .field input:focus,.field select:focus,.field textarea:focus{border-color:var(--teal-500)}
    .field textarea{resize:vertical;min-height:80px}
    .field-row{display:grid;grid-template-columns:1fr 1fr;gap:10px}
    .upload-area{border:2px dashed var(--slate-200);border-radius:10px;padding:18px;text-align:center;cursor:pointer;transition:all .2s;position:relative}
    .upload-area:hover{border-color:var(--teal-500);background:var(--teal-50)}
    .upload-area input{position:absolute;inset:0;opacity:0;cursor:pointer}
    .upload-area p{font-size:.8rem;color:var(--slate-400)}
    .upload-area .icon{font-size:1.6rem;margin-bottom:4px}
    #preview-img{max-width:100%;max-height:120px;border-radius:8px;margin-top:8px;display:none}
    .btn-submit{width:100%;padding:12px;background:linear-gradient(135deg,var(--teal-700),var(--teal-500));border:none;border-radius:10px;font-family:'Poppins',sans-serif;font-size:.9rem;font-weight:700;color:#fff;cursor:pointer;transition:all .2s;box-shadow:0 4px 14px rgba(6,182,212,.3);display:flex;align-items:center;justify-content:center;gap:8px}
    .btn-submit:hover{transform:translateY(-1px)}.btn-submit:disabled{opacity:.6;cursor:not-allowed;transform:none}
    .alert{padding:10px 14px;border-radius:8px;font-size:.82rem;font-weight:500;margin-bottom:12px;display:none}
    .alert.error{background:#fef2f2;color:#b91c1c;border:1px solid #fecaca;display:block}
    .alert.success{background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0;display:block}
    /* Orders */
    table{width:100%;border-collapse:collapse}
    th{font-size:.7rem;font-weight:700;text-transform:uppercase;color:var(--slate-400);padding:10px 16px;background:var(--slate-50);text-align:left}
    td{font-size:.82rem;padding:10px 16px;border-top:1px solid var(--slate-100)}
    .empty{text-align:center;padding:32px;color:var(--slate-400);font-size:.85rem}
    .toast{position:fixed;bottom:24px;left:50%;transform:translateX(-50%) translateY(80px);background:var(--slate-900);color:#fff;padding:11px 22px;border-radius:30px;font-size:.83rem;font-weight:500;z-index:9999;transition:transform .35s cubic-bezier(.34,1.56,.64,1)}
    .toast.show{transform:translateX(-50%) translateY(0)}
  </style>
</head>
<body>
<nav>
  <a class="brand" href="../marketplace.php"><span>🛒</span> TownshipTrade</a>
  <div class="nav-links">
    <a class="nav-link" href="../marketplace.php">Browse Marketplace</a>
    <a class="nav-link" href="#" onclick="logout()">Sign Out</a>
  </div>
</nav>

<div class="content">
  <h1 class="page-title">Seller Dashboard</h1>
  <p class="page-sub">Welcome back, <?= sanitize(explode(' ',$user['name'])[0]) ?>! Manage your school supply listings here.</p>

  <!-- Stats -->
  <div class="stats-row">
    <div class="scard"><div class="icon"></div><div class="val"><?= count($myProducts) ?></div><div class="lbl">Total Listings</div></div>
    <div class="scard"><div class="icon"></div><div class="val"><?= $pStats['active'] ?></div><div class="lbl">Active</div></div>
    <div class="scard"><div class="icon"></div><div class="val"><?= $pStats['pending'] ?></div><div class="lbl">Pending Review</div></div>
    <div class="scard"><div class="icon"></div><div class="val"><?= $pStats['total_views'] ?></div><div class="lbl">Total Views</div></div>
    <div class="scard"><div class="icon"></div><div class="val"><?= count($orders) ?></div><div class="lbl">Orders Received</div></div>
  </div>

  <div class="two-col">

    <!-- My Products -->
    <div>
      <div class="card" style="margin-bottom:24px">
        <div class="card-head">
          <h3>📦 My Listings (<?= count($myProducts) ?>)</h3>
        </div>
        <div class="prod-list" id="prod-list">
          <?php if(empty($myProducts)): ?>
            <p class="empty">No listings yet. Add your first product! →</p>
          <?php else: foreach($myProducts as $p): ?>
            <div class="prod-item" id="pi-<?= $p['id'] ?>">
              <div class="prod-thumb">
                <?php if($p['image']): ?>
                  <img src="../uploads/<?= sanitize($p['image']) ?>" alt="" />
                <?php else: echo $p['cat_icon'] ?? '📦'; endif; ?>
              </div>
              <div class="prod-info">
                <h4><?= sanitize($p['title']) ?></h4>
                <small><?= sanitize($p['cat_name']) ?> · <?= ucfirst($p['condition_type']) ?></small><br>
                <span class="badge badge-<?= $p['status'] ?>"><?= ucfirst($p['status']) ?></span>
              </div>
              <span class="prod-price">R<?= number_format($p['price'],2) ?></span>
              <button class="del-btn" onclick="deleteProd(<?= $p['id'] ?>)">🗑</button>
            </div>
          <?php endforeach; endif; ?>
        </div>
      </div>

      <!-- Orders -->
      <div class="card">
        <div class="card-head"><h3>🛒 Recent Orders</h3></div>
        <?php if(empty($orders)): ?>
          <p class="empty">No orders yet</p>
        <?php else: ?>
        <table>
          <thead><tr><th>Product</th><th>Buyer</th><th>Total</th><th>Status</th></tr></thead>
          <tbody>
          <?php foreach($orders as $o): ?>
            <tr>
              <td><?= sanitize($o['product_title']) ?></td>
              <td><?= sanitize($o['buyer_name']) ?><br><small style="color:var(--slate-400)"><?= sanitize($o['buyer_phone']??'') ?></small></td>
              <td style="font-weight:700;color:var(--teal-700)">R<?= number_format($o['total_price'],2) ?></td>
              <td><span class="badge badge-<?= $o['status'] ?>"><?= ucfirst($o['status']) ?></span></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        <?php endif; ?>
      </div>
    </div>

    <!-- Add Product Form -->
    <div class="card" style="align-self:start;position:sticky;top:80px">
      <div class="card-head"><h3>➕ List a New Product</h3></div>
      <div class="form-body">
        <div class="alert" id="prod-alert"></div>

        <div class="field">
          <label>Product Title *</label>
          <input type="text" id="p-title" placeholder="e.g. Croxley A4 Exercise Books (10 Pack)" />
        </div>
        <div class="field">
          <label>Category *</label>
          <select id="p-cat">
            <option value="">Select category…</option>
            <?php foreach($categories as $c): ?>
              <option value="<?= $c['id'] ?>"><?= sanitize($c['icon'].' '.$c['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label>Description</label>
          <textarea id="p-desc" placeholder="Describe the product, its condition, what's included…"></textarea>
        </div>
        <div class="field-row">
          <div class="field">
            <label>Price (R) *</label>
            <input type="number" id="p-price" placeholder="0.00" min="1" step="0.01" />
          </div>
          <div class="field">
            <label>Quantity *</label>
            <input type="number" id="p-qty" value="1" min="1" />
          </div>
        </div>
        <div class="field">
          <label>Condition</label>
          <select id="p-cond">
            <option value="new">New</option>
            <option value="used">Used – Good Condition</option>
            <option value="refurbished">Refurbished</option>
          </select>
        </div>
        <div class="field-row">
          <div class="field">
            <label>Province</label>
            <select id="p-prov">
              <option value="">Select…</option>
              <?php foreach(['Gauteng','Western Cape','KwaZulu-Natal','Eastern Cape','Limpopo','Mpumalanga','Free State','North West','Northern Cape'] as $pv): ?>
                <option><?= $pv ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label>Township / Area</label>
            <input type="text" id="p-township" placeholder="e.g. Soweto" />
          </div>
        </div>
        <div class="field">
          <label>Product Image</label>
          <div class="upload-area" onclick="document.getElementById('p-img').click()">
            <div class="icon">📷</div>
            <p>Click to upload image (JPG/PNG, max 3MB)</p>
            <input type="file" id="p-img" accept="image/*" style="display:none" onchange="previewImg(this)" />
            <img id="preview-img" alt="preview" />
          </div>
        </div>
        <button class="btn-submit" id="prod-btn" onclick="addProduct()">
          <span>🚀 List Product</span>
        </button>
      </div>
    </div>

  </div>
</div>

<div class="toast" id="toast"></div>

<script>
function previewImg(input) {
  const prev = document.getElementById('preview-img');
  if (input.files && input.files[0]) {
    const r = new FileReader();
    r.onload = e => { prev.src = e.target.result; prev.style.display = 'block'; };
    r.readAsDataURL(input.files[0]);
  }
}

function showAlert(msg, type) {
  const el = document.getElementById('prod-alert');
  el.className = 'alert ' + type;
  el.textContent = msg;
}

async function addProduct() {
  const btn = document.getElementById('prod-btn');
  const title = document.getElementById('p-title').value.trim();
  const catId = document.getElementById('p-cat').value;
  const price = document.getElementById('p-price').value;

  if (!title || !catId || !price) {
    showAlert('Please fill in Title, Category and Price.', 'error');
    return;
  }
  btn.disabled = true;
  btn.innerHTML = '<span>Uploading…</span>';

  const fd = new FormData();
  fd.append('action','add_product');
  fd.append('title', title);
  fd.append('description', document.getElementById('p-desc').value);
  fd.append('category_id', catId);
  fd.append('price', price);
  fd.append('quantity', document.getElementById('p-qty').value);
  fd.append('condition', document.getElementById('p-cond').value);
  fd.append('province', document.getElementById('p-prov').value);
  fd.append('township', document.getElementById('p-township').value);
  const imgFile = document.getElementById('p-img').files[0];
  if (imgFile) fd.append('image', imgFile);

  const r = await fetch('dashboard.php', {method:'POST', body:fd});
  const d = await r.json();
  btn.disabled = false;
  btn.innerHTML = '<span>🚀 List Product</span>';

  if (d.success) {
    showAlert(d.message, 'success');
    toast('🎉 Product listed for review!');
    // Reset form
    ['p-title','p-desc','p-price'].forEach(id => document.getElementById(id).value='');
    document.getElementById('p-qty').value = 1;
    document.getElementById('p-cat').value = '';
    document.getElementById('p-img').value = '';
    document.getElementById('preview-img').style.display = 'none';
    // Reload page after short delay to show new listing
    setTimeout(()=>location.reload(), 1800);
  } else {
    showAlert(d.message, 'error');
  }
}

async function deleteProd(id) {
  if (!confirm('Remove this listing? This cannot be undone.')) return;
  const fd = new FormData();
  fd.append('action','delete_product');
  fd.append('product_id', id);
  const r = await fetch('dashboard.php', {method:'POST',body:fd});
  const d = await r.json();
  if (d.success) {
    document.getElementById('pi-'+id).remove();
    toast('🗑 Listing removed');
  } else toast(d.message);
}

function toast(msg){const t=document.getElementById('toast');t.textContent=msg;t.classList.add('show');setTimeout(()=>t.classList.remove('show'),3200)}
async function logout(){const fd=new FormData();fd.append('action','logout');const r=await fetch('../php/auth.php',{method:'POST',body:fd});const d=await r.json();if(d.success)window.location.href=d.redirect}
</script>
</body>
</html>
