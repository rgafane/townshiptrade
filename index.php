<?php
require_once __DIR__ . '/config.php';
startSecureSession();
if (isLoggedIn()) {
    $role = $_SESSION['user_role'] ?? 'buyer';
    if (in_array($role, ['admin','superadmin'])) redirect(SITE_URL.'/admin/dashboard.php');
    elseif ($role === 'seller') redirect(SITE_URL.'/seller/dashboard.php');
    else redirect(SITE_URL.'/marketplace.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>TownshipTrade – Login</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet"/>
  <style>
    :root {
      --teal-900:#0d4f5c; --teal-700:#0e7490; --teal-500:#06b6d4;
      --teal-200:#a5f3fc; --teal-100:#cffafe; --teal-50:#ecfeff;
      --white:#ffffff; --slate-50:#f8fafc; --slate-100:#f1f5f9;
      --slate-200:#e2e8f0; --slate-300:#cbd5e1; --slate-400:#94a3b8;
      --slate-500:#64748b; --slate-700:#334155; --slate-900:#0f172a;
      --error:#ef4444; --success:#10b981; --font:'Inter',sans-serif;
    }
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
    body{font-family:var(--font);background:var(--slate-50);min-height:100vh;display:flex;align-items:stretch;font-size:14px}

    /* Left Panel */
    .panel-left{display:none;flex:1;background:linear-gradient(155deg,var(--teal-900) 0%,var(--teal-700) 50%,var(--teal-500) 100%);position:relative;overflow:hidden;padding:60px 52px;flex-direction:column;justify-content:space-between}
    @media(min-width:900px){.panel-left{display:flex}}
    .panel-left::before,.panel-left::after{content:'';position:absolute;border-radius:50%;background:rgba(255,255,255,.05)}
    .panel-left::before{width:420px;height:420px;top:-120px;right:-80px}
    .panel-left::after{width:260px;height:260px;bottom:-60px;left:-60px}

    .brand-logo{font-weight:800;font-size:1.7rem;color:#fff;display:flex;align-items:center;gap:12px;position:relative;z-index:1;letter-spacing:-.5px}
    .brand-icon{background:rgba(255,255,255,.15);border-radius:10px;padding:8px;display:flex;align-items:center;justify-content:center}

    .hero-text{position:relative;z-index:1}
    .hero-text h1{font-weight:900;font-size:2.6rem;color:#fff;line-height:1.15;margin-bottom:18px;letter-spacing:-1px}
    .hero-text h1 em{font-style:normal;color:var(--teal-200)}
    .hero-text p{font-size:.92rem;color:rgba(255,255,255,.7);line-height:1.75;max-width:360px;font-weight:400}

    .stats-row{display:flex;gap:16px;position:relative;z-index:1}
    .stat{background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.12);border-radius:12px;padding:16px 20px;flex:1;text-align:center}
    .stat strong{display:block;font-weight:800;font-size:1.4rem;color:#fff;letter-spacing:-.5px}
    .stat small{font-size:.7rem;color:rgba(255,255,255,.6);font-weight:400;margin-top:2px;display:block}

    .items-preview{position:relative;z-index:1}
    .items-preview h3{font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.12em;color:var(--teal-200);margin-bottom:14px}
    .item-chips{display:flex;flex-wrap:wrap;gap:8px}
    .item-chip{background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.15);border-radius:20px;padding:6px 14px;font-size:.78rem;color:#fff;display:flex;align-items:center;gap:7px;font-weight:500}
    .item-chip svg{opacity:.75;flex-shrink:0}

    /* Right Panel */
    .panel-right{width:100%;max-width:500px;background:#fff;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:48px 44px;overflow-y:auto;box-shadow:-8px 0 40px rgba(0,0,0,.07)}
    @media(max-width:899px){.panel-right{max-width:100%;padding:40px 24px;box-shadow:none}}

    .mobile-brand{font-weight:800;font-size:1.4rem;color:var(--teal-700);display:flex;align-items:center;gap:10px;margin-bottom:32px;letter-spacing:-.4px}
    .mobile-brand .mb-icon{background:var(--teal-50);border-radius:8px;padding:6px;display:flex;align-items:center;color:var(--teal-700)}
    @media(min-width:900px){.mobile-brand{display:none}}

    .tab-bar{display:flex;background:var(--slate-100);border-radius:10px;padding:4px;width:100%;margin-bottom:32px}
    .tab-btn{flex:1;padding:9px;border:none;background:transparent;border-radius:7px;font-family:var(--font);font-size:.85rem;font-weight:600;color:var(--slate-500);cursor:pointer;transition:all .2s}
    .tab-btn.active{background:#fff;color:var(--teal-700);box-shadow:0 1px 4px rgba(0,0,0,.08)}

    .form-panel{width:100%;display:none;animation:fadeIn .3s ease}
    .form-panel.active{display:block}
    @keyframes fadeIn{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:translateY(0)}}

    .form-title{font-weight:800;font-size:1.45rem;color:var(--slate-900);margin-bottom:5px;letter-spacing:-.4px}
    .form-sub{font-size:.83rem;color:var(--slate-500);margin-bottom:26px;font-weight:400}

    .field{margin-bottom:16px}
    .field label{display:block;font-size:.78rem;font-weight:600;color:var(--slate-700);margin-bottom:5px}
    .field-wrap{position:relative;display:flex;align-items:center}
    .field-wrap .f-icon{position:absolute;left:12px;color:var(--slate-400);display:flex;align-items:center;pointer-events:none;flex-shrink:0}
    .field input,.field select{width:100%;padding:10px 14px 10px 38px;border:1.5px solid var(--slate-200);border-radius:9px;font-family:var(--font);font-size:.88rem;color:var(--slate-900);background:#fff;transition:border-color .2s,box-shadow .2s;outline:none;appearance:none}
    .field input:focus,.field select:focus{border-color:var(--teal-500);box-shadow:0 0 0 3px rgba(6,182,212,.1)}
    .field-row{display:grid;grid-template-columns:1fr 1fr;gap:12px}

    .role-select{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:16px}
    .role-option{display:none}
    .role-label{display:flex;flex-direction:column;align-items:center;gap:7px;padding:14px 10px;border:2px solid var(--slate-200);border-radius:10px;cursor:pointer;transition:all .2s;text-align:center}
    .role-label .r-icon{color:var(--slate-400);display:flex;align-items:center;justify-content:center}
    .role-label .role-name{font-size:.8rem;font-weight:700;color:var(--slate-600)}
    .role-label .role-desc{font-size:.68rem;color:var(--slate-400);font-weight:400}
    .role-option:checked + .role-label{border-color:var(--teal-500);background:var(--teal-50)}
    .role-option:checked + .role-label .r-icon{color:var(--teal-600)}
    .role-option:checked + .role-label .role-name{color:var(--teal-700)}

    .toggle-pass{position:absolute;right:12px;cursor:pointer;color:var(--slate-400);display:flex;align-items:center;background:none;border:none;padding:0}
    .toggle-pass:hover{color:var(--teal-600)}

    .btn-submit{width:100%;padding:12px;background:linear-gradient(135deg,var(--teal-700),var(--teal-500));border:none;border-radius:9px;font-family:var(--font);font-size:.9rem;font-weight:700;color:#fff;cursor:pointer;transition:transform .15s,box-shadow .2s;box-shadow:0 4px 14px rgba(6,182,212,.35);margin-top:4px;display:flex;align-items:center;justify-content:center;gap:8px;letter-spacing:-.1px}
    .btn-submit:hover{transform:translateY(-1px);box-shadow:0 6px 20px rgba(6,182,212,.45)}
    .btn-submit:disabled{opacity:.65;cursor:not-allowed;transform:none}
    .spinner{display:none;width:17px;height:17px;border:2px solid rgba(255,255,255,.35);border-top-color:#fff;border-radius:50%;animation:spin .7s linear infinite;flex-shrink:0}
    @keyframes spin{to{transform:rotate(360deg)}}

    .alert{display:none;padding:10px 13px;border-radius:8px;font-size:.81rem;margin-bottom:14px;font-weight:500;display:flex;align-items:flex-start;gap:7px}
    .alert.error{background:#fef2f2;color:#b91c1c;border:1px solid #fecaca;display:flex}
    .alert.success{background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0;display:flex}
    .alert.hidden{display:none!important}

    .divider{display:flex;align-items:center;gap:12px;margin:18px 0;color:var(--slate-300);font-size:.73rem;font-weight:500}
    .divider::before,.divider::after{content:'';flex:1;height:1px;background:var(--slate-200)}

    .footer-note{font-size:.74rem;color:var(--slate-400);text-align:center;margin-top:18px;line-height:1.6}
    .footer-note a{color:var(--teal-700);text-decoration:none;font-weight:600}
    .footer-note a:hover{text-decoration:underline}

    .demo-box{background:var(--slate-50);border:1px solid var(--slate-200);border-radius:8px;padding:10px 14px;margin-top:16px;font-size:.75rem;color:var(--slate-500);line-height:1.7}
    .demo-box strong{color:var(--slate-700);font-weight:600}

    .toast{position:fixed;bottom:28px;left:50%;transform:translateX(-50%) translateY(80px);background:var(--slate-900);color:#fff;padding:11px 22px;border-radius:30px;font-size:.83rem;font-weight:500;z-index:9999;transition:transform .35s cubic-bezier(.34,1.56,.64,1);white-space:nowrap}
    .toast.show{transform:translateX(-50%) translateY(0)}
  </style>
</head>
<body>

<!-- Left Panel -->
<div class="panel-left">
  <div class="brand-logo">
    <span class="brand-icon">
      <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
    </span>
    TownshipTrade
  </div>

  <div class="hero-text">
    <h1>Buy &amp; Sell<br/><em>School Supplies</em><br/>in Your Township</h1>
    <p>South Africa's trusted C-2-C marketplace connecting township sellers with learners who need affordable school essentials.</p>
  </div>

  <div class="items-preview">
    <h3>Popular Right Now</h3>
    <div class="item-chips">
      <div class="item-chip">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
        Exercise Books
      </div>
      <div class="item-chip">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
        Textbooks
      </div>
      <div class="item-chip">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
        School Bags
      </div>
      <div class="item-chip">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="5" x2="5" y2="19"/><circle cx="6.5" cy="6.5" r="2.5"/><circle cx="17.5" cy="17.5" r="2.5"/></svg>
        Geometry Sets
      </div>
      <div class="item-chip">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="20" x2="12" y2="10"/><line x1="18" y1="20" x2="18" y2="4"/><line x1="6" y1="20" x2="6" y2="16"/></svg>
        Stationery
      </div>
      <div class="item-chip">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
        Art Supplies
      </div>
      <div class="item-chip">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
        Calculators
      </div>
    </div>
  </div>

  <div class="stats-row">
    <div class="stat"><strong>4 200+</strong><small>Active Sellers</small></div>
    <div class="stat"><strong>18 000+</strong><small>Products Listed</small></div>
    <div class="stat"><strong>9 Provinces</strong><small>Nationwide</small></div>
  </div>
</div>

<!-- Right Panel -->
<div class="panel-right">
  <div class="mobile-brand">
    <span class="mb-icon">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
    </span>
    TownshipTrade
  </div>

  <div class="tab-bar">
    <button class="tab-btn active" onclick="switchTab('login')">Sign In</button>
    <button class="tab-btn" onclick="switchTab('register')">Create Account</button>
  </div>

  <!-- LOGIN -->
  <div class="form-panel active" id="panel-login">
    <h2 class="form-title">Welcome back</h2>
    <p class="form-sub">Sign in to your TownshipTrade account</p>
    <div class="alert hidden" id="login-alert">
      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;margin-top:1px"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
      <span id="login-alert-text"></span>
    </div>
    <div class="field">
      <label for="login-email">Email Address</label>
      <div class="field-wrap">
        <span class="f-icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg></span>
        <input type="email" id="login-email" placeholder="you@example.com" autocomplete="email"/>
      </div>
    </div>
    <div class="field">
      <label for="login-pass">Password</label>
      <div class="field-wrap">
        <span class="f-icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg></span>
        <input type="password" id="login-pass" placeholder="••••••••" autocomplete="current-password"/>
        <button class="toggle-pass" type="button" onclick="togglePass('login-pass',this)">
          <svg id="eye-login-show" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
          <svg id="eye-login-hide" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
        </button>
      </div>
    </div>
    <button class="btn-submit" onclick="doLogin()">
      <span class="spinner" id="login-spinner"></span>
      <span id="login-btn-text">Sign In</span>
    </button>
    <div class="divider">or</div>
    <p class="footer-note">Don't have an account? <a href="#" onclick="switchTab('register');return false;">Create one free</a></p>
    <div class="demo-box">
      <strong>Demo credentials</strong><br/>
      Email: admin@townshiptrade.co.za<br/>
      Password: password
    </div>
  </div>

  <!-- REGISTER -->
  <div class="form-panel" id="panel-register">
    <h2 class="form-title">Join TownshipTrade</h2>
    <p class="form-sub">Create your free account in seconds</p>
    <div class="alert hidden" id="reg-alert">
      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;margin-top:1px"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
      <span id="reg-alert-text"></span>
    </div>
    <div style="margin-bottom:14px">
      <label style="font-size:.78rem;font-weight:600;color:var(--slate-700);display:block;margin-bottom:10px">I want to...</label>
      <div class="role-select">
        <input class="role-option" type="radio" name="reg-role" id="role-buyer" value="buyer" checked/>
        <label class="role-label" for="role-buyer">
          <span class="r-icon"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg></span>
          <span class="role-name">Buy Supplies</span>
          <span class="role-desc">Shop for school items</span>
        </label>
        <input class="role-option" type="radio" name="reg-role" id="role-seller" value="seller"/>
        <label class="role-label" for="role-seller">
          <span class="r-icon"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg></span>
          <span class="role-name">Sell Items</span>
          <span class="role-desc">List and sell products</span>
        </label>
      </div>
    </div>
    <div class="field">
      <label for="reg-name">Full Name</label>
      <div class="field-wrap">
        <span class="f-icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></span>
        <input type="text" id="reg-name" placeholder="e.g. Thabo Mokoena" autocomplete="name"/>
      </div>
    </div>
    <div class="field-row">
      <div class="field">
        <label for="reg-email">Email</label>
        <div class="field-wrap">
          <span class="f-icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg></span>
          <input type="email" id="reg-email" placeholder="you@email.com"/>
        </div>
      </div>
      <div class="field">
        <label for="reg-phone">Phone (optional)</label>
        <div class="field-wrap">
          <span class="f-icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07A19.5 19.5 0 0 1 4.69 12a19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 3.54 1.18h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L7.91 8.91a16 16 0 0 0 6.08 6.08l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg></span>
          <input type="tel" id="reg-phone" placeholder="071 234 5678"/>
        </div>
      </div>
    </div>
    <div class="field-row">
      <div class="field">
        <label for="reg-province">Province</label>
        <div class="field-wrap">
          <span class="f-icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg></span>
          <select id="reg-province">
            <option value="">Select...</option>
            <option>Gauteng</option><option>Western Cape</option><option>KwaZulu-Natal</option>
            <option>Eastern Cape</option><option>Limpopo</option><option>Mpumalanga</option>
            <option>Free State</option><option>North West</option><option>Northern Cape</option>
          </select>
        </div>
      </div>
      <div class="field">
        <label for="reg-township">Township / Area</label>
        <div class="field-wrap">
          <span class="f-icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg></span>
          <input type="text" id="reg-township" placeholder="e.g. Soweto"/>
        </div>
      </div>
    </div>
    <div class="field-row">
      <div class="field">
        <label for="reg-pass">Password</label>
        <div class="field-wrap">
          <span class="f-icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg></span>
          <input type="password" id="reg-pass" placeholder="Min. 8 characters"/>
        </div>
      </div>
      <div class="field">
        <label for="reg-confirm">Confirm Password</label>
        <div class="field-wrap">
          <span class="f-icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg></span>
          <input type="password" id="reg-confirm" placeholder="Repeat password"/>
        </div>
      </div>
    </div>
    <button class="btn-submit" onclick="doRegister()">
      <span class="spinner" id="register-spinner"></span>
      <span id="register-btn-text">Create Account</span>
    </button>
    <p class="footer-note" style="margin-top:14px">By registering you agree to our <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a>.</p>
  </div>
</div>

<div class="toast" id="toast"></div>
<script>
function switchTab(tab){
  document.querySelectorAll('.tab-btn').forEach((b,i)=>b.classList.toggle('active',(i===0&&tab==='login')||(i===1&&tab==='register')));
  document.getElementById('panel-login').classList.toggle('active',tab==='login');
  document.getElementById('panel-register').classList.toggle('active',tab==='register');
  clearAlerts();
}
function clearAlerts(){
  ['login-alert','reg-alert'].forEach(id=>{
    const el=document.getElementById(id);
    el.classList.add('hidden');
    el.classList.remove('error','success');
  });
}
function togglePass(inputId,btn){
  const input=document.getElementById(inputId);
  const show=document.getElementById('eye-login-show');
  const hide=document.getElementById('eye-login-hide');
  if(input.type==='password'){
    input.type='text';
    if(show)show.style.display='none';
    if(hide)hide.style.display='block';
  } else {
    input.type='password';
    if(show)show.style.display='block';
    if(hide)hide.style.display='none';
  }
}
function showAlert(id,msg,type='error'){
  const el=document.getElementById(id);
  const textEl=document.getElementById(id+'-text');
  if(textEl)textEl.textContent=msg;
  el.className='alert '+type;
}
function toast(msg){const t=document.getElementById('toast');t.textContent=msg;t.classList.add('show');setTimeout(()=>t.classList.remove('show'),3000)}
function setLoading(prefix,state){
  document.querySelector('#panel-'+prefix+' .btn-submit').disabled=state;
  document.getElementById(prefix+'-spinner').style.display=state?'block':'none';
  document.getElementById(prefix+'-btn-text').textContent=state?(prefix==='login'?'Signing in...':'Creating account...'):(prefix==='login'?'Sign In':'Create Account');
}
async function post(url,data){const fd=new FormData();Object.entries(data).forEach(([k,v])=>fd.append(k,v));const r=await fetch(url,{method:'POST',body:fd});return r.json()}
async function doLogin(){
  clearAlerts();
  const email=document.getElementById('login-email').value.trim();
  const pass=document.getElementById('login-pass').value;
  if(!email||!pass){showAlert('login-alert','Please enter your email and password.');return}
  setLoading('login',true);
  try{
    const d=await post('php/auth.php',{action:'login',email,password:pass});
    if(d.success){toast('Welcome back, '+d.name+'!');setTimeout(()=>window.location.href=d.redirect,800)}
    else showAlert('login-alert',d.message||'Login failed.');
  }catch(e){showAlert('login-alert','Network error. Please try again.')}
  setLoading('login',false);
}
async function doRegister(){
  clearAlerts();
  const full_name=document.getElementById('reg-name').value.trim();
  const email=document.getElementById('reg-email').value.trim();
  const phone=document.getElementById('reg-phone').value.trim();
  const province=document.getElementById('reg-province').value;
  const township=document.getElementById('reg-township').value.trim();
  const password=document.getElementById('reg-pass').value;
  const confirm_password=document.getElementById('reg-confirm').value;
  const role=document.querySelector('input[name="reg-role"]:checked').value;
  if(!full_name||!email||!password){showAlert('reg-alert','Please fill in all required fields.');return}
  if(password.length<8){showAlert('reg-alert','Password must be at least 8 characters.');return}
  if(password!==confirm_password){showAlert('reg-alert','Passwords do not match.');return}
  setLoading('register',true);
  try{
    const d=await post('php/auth.php',{action:'register',full_name,email,phone,province,township,password,confirm_password,role});
    if(d.success){toast('Welcome, '+d.name+'!');setTimeout(()=>window.location.href=d.redirect,900)}
    else showAlert('reg-alert',d.message||'Registration failed.');
  }catch(e){showAlert('reg-alert','Network error. Please try again.')}
  setLoading('register',false);
}
document.addEventListener('keydown',e=>{
  if(e.key!=='Enter')return;
  const p=document.querySelector('.form-panel.active').id;
  if(p==='panel-login')doLogin();else doRegister();
});
const params=new URLSearchParams(location.search);
if(params.get('timeout'))showAlert('login-alert','Your session expired. Please sign in again.');
if(params.get('redirect'))showAlert('login-alert','Please sign in to continue.');
</script>
</body>
</html>
