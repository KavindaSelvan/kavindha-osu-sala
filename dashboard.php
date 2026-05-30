<?php
require_once __DIR__ . '/config.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: login.html');
    exit;
}
$userName  = $_SESSION['user_name'];
$userEmail = $_SESSION['user_email'];
$userFirst = explode(' ', $userName)[0];
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Dashboard – Kavindha Osu Sala</title>
<link rel="stylesheet" href="css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
<div class="top-bar">🌿 Welcome back! &nbsp;|&nbsp; <a href="products.html">Shop Now</a> &nbsp;|&nbsp; <a href="tel:+94771234567">+94 77 123 4567</a></div>
<nav class="navbar scrolled">
  <div class="navbar-inner">
    <a href="index.html" class="nav-logo"><div class="logo-icon">🌿</div><div class="logo-text"><span class="brand-name">KAVINDHA</span><span class="brand-sub">Osu Sala</span></div></a>
    <ul class="nav-links">
      <li><a href="index.html">Home</a></li><li><a href="products.html">Products</a></li>
      <li><a href="about.html">About</a></li><li><a href="contact.html">Contact</a></li>
    </ul>
    <div class="nav-actions">
      <a href="cart.html" class="nav-icon-btn"><i class="fas fa-shopping-bag"></i><span class="cart-count">0</span></a>
      <a href="login.html" class="btn btn-outline btn-sm" onclick="logout()">Sign Out</a>
    </div>
  </div>
</nav>

<section class="page-hero" style="padding:100px 0 48px">
  <h1>My Dashboard</h1>
  <div class="breadcrumb"><a href="index.html">Home</a><span>/</span><span>Dashboard</span></div>
</section>

<section class="dashboard-page">
  <div class="container">
    <div class="dashboard-layout">

      <!-- Sidebar -->
      <div class="dash-sidebar">
        <div class="dash-user-info">
         <div class="dash-avatar" id="dash-avatar"><?php echo strtoupper($userName[0]); ?></div>
         <div class="dash-user-name" id="dash-user-name"><?php echo $userName; ?></div>
         <div class="dash-user-email" id="dash-user-email"><?php echo $userEmail; ?></div>
         <div style="margin-top:10px;font-size:11px;background:rgba(45,90,61,0.1);color:var(--forest-green);padding:4px 12px;border-radius:100px;display:inline-block">✓ Verified Member</div>
        </div>
        <nav class="dash-nav">
          <div class="dash-nav-link active" data-panel="panel-overview"><i class="fas fa-tachometer-alt"></i> Overview</div>
          <div class="dash-nav-link" data-panel="panel-orders"><i class="fas fa-box"></i> My Orders</div>
          <div class="dash-nav-link" data-panel="panel-wishlist"><i class="fas fa-heart"></i> Wishlist</div>
          <div class="dash-nav-link" data-panel="panel-profile"><i class="fas fa-user"></i> My Profile</div>
          <div class="dash-nav-link" data-panel="panel-addresses"><i class="fas fa-map-marker-alt"></i> Addresses</div>
          <div class="dash-nav-link" data-panel="panel-invoices"><i class="fas fa-file-invoice"></i> Invoices</div>
          <div style="height:1px;background:#e8e4d8;margin:12px 0"></div>
          <div class="dash-nav-link" onclick="logout()" style="color:#e05252"><i class="fas fa-sign-out-alt"></i> Sign Out</div>
        </nav>
      </div>

      <!-- Main Content -->
      <div class="dash-main">

        <!-- Overview Panel -->
        <div class="dash-panel active" id="panel-overview">
        <div class="dash-panel-title" id="welcome-msg">Welcome back, <?php echo $userFirst; ?>! 🌿</div>
          <div class="stats-row">
            <div class="stat-card">
              <div class="stat-icon green"><i class="fas fa-box"></i></div>
              <div><div class="stat-num">12</div><div class="stat-label">Total Orders</div></div>
            </div>
            <div class="stat-card">
              <div class="stat-icon gold"><i class="fas fa-heart"></i></div>
              <div><div class="stat-num">8</div><div class="stat-label">Wishlist Items</div></div>
            </div>
            <div class="stat-card">
              <div class="stat-icon blue"><i class="fas fa-star"></i></div>
              <div><div class="stat-num">5</div><div class="stat-label">Reviews Given</div></div>
            </div>
            <div class="stat-card">
              <div class="stat-icon red"><i class="fas fa-rupee-sign"></i></div>
              <div><div class="stat-num">34.2k</div><div class="stat-label">Total Spent (LKR)</div></div>
            </div>
          </div>

          <!-- Recent Orders -->
          <div style="background:var(--white);border-radius:var(--radius-lg);padding:24px;box-shadow:var(--shadow-sm);margin-bottom:24px">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px">
              <h3 style="font-family:var(--font-heading);color:var(--dark-green);font-size:1.1rem">Recent Orders</h3>
              <div class="dash-nav-link" data-panel="panel-orders" onclick="switchPanel('panel-orders')" style="font-size:13px;color:var(--forest-green);cursor:pointer">View All →</div>
            </div>
            <table class="order-table">
              <thead><tr><th>Order #</th><th>Date</th><th>Items</th><th>Total</th><th>Status</th><th>Action</th></tr></thead>
              <tbody>
                <tr><td><strong>#KOS-20250314-A1B2</strong></td><td>14 Mar 2025</td><td>3 items</td><td>LKR 4,149</td><td><span class="status-badge status-delivered">Delivered</span></td><td><a href="#" onclick="downloadInvoice('KOS-20250314-A1B2')" style="color:var(--forest-green);font-size:13px"><i class="fas fa-download"></i> Invoice</a></td></tr>
                <tr><td><strong>#KOS-20250228-C3D4</strong></td><td>28 Feb 2025</td><td>1 item</td><td>LKR 2,650</td><td><span class="status-badge status-shipped">Shipped</span></td><td><a href="#" style="color:var(--forest-green);font-size:13px"><i class="fas fa-truck"></i> Track</a></td></tr>
                <tr><td><strong>#KOS-20250210-E5F6</strong></td><td>10 Feb 2025</td><td>2 items</td><td>LKR 1,729</td><td><span class="status-badge status-processing">Processing</span></td><td><a href="#" style="color:var(--forest-green);font-size:13px"><i class="fas fa-eye"></i> View</a></td></tr>
              </tbody>
            </table>
          </div>

          <!-- Recommended -->
          <div style="background:var(--white);border-radius:var(--radius-lg);padding:24px;box-shadow:var(--shadow-sm)">
            <h3 style="font-family:var(--font-heading);color:var(--dark-green);font-size:1.1rem;margin-bottom:20px">Recommended for You</h3>
            <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px">
              <div class="product-card" style="box-shadow:none;border:1.5px solid #e8e4d8">
                <div class="product-image-wrap" style="height:140px"><div style="width:100%;height:100%;background:linear-gradient(135deg,#d4ede0,#a8c5b0);display:flex;align-items:center;justify-content:center;font-size:2.5rem">🫙</div></div>
                <div class="product-info"><div class="product-name" style="font-size:0.85rem"><a href="product-detail.html">Neem & Coconut Oil</a></div><div class="product-price-row"><div class="product-price" style="font-size:0.95rem">LKR 1,499</div><div class="add-to-cart-btn" onclick="addToCart('1','Neem & Coconut Herbal Oil',1499,'','Herbal Oils')"><i class="fas fa-plus"></i></div></div></div>
              </div>
              <div class="product-card" style="box-shadow:none;border:1.5px solid #e8e4d8">
                <div class="product-image-wrap" style="height:140px"><div style="width:100%;height:100%;background:linear-gradient(135deg,#2d5a3d,#6b9e7a);display:flex;align-items:center;justify-content:center;font-size:2.5rem">💊</div></div>
                <div class="product-info"><div class="product-name" style="font-size:0.85rem"><a href="product-detail.html">Chyawanprash</a></div><div class="product-price-row"><div class="product-price" style="font-size:0.95rem">LKR 2,200</div><div class="add-to-cart-btn" onclick="addToCart('5','Chyawanprash Premium',2200,'','Ayurvedic Medicines')"><i class="fas fa-plus"></i></div></div></div>
              </div>
              <div class="product-card" style="box-shadow:none;border:1.5px solid #e8e4d8">
                <div class="product-image-wrap" style="height:140px"><div style="width:100%;height:100%;background:linear-gradient(135deg,#f7e8d0,#e8c880);display:flex;align-items:center;justify-content:center;font-size:2.5rem">✨</div></div>
                <div class="product-info"><div class="product-name" style="font-size:0.85rem"><a href="product-detail.html">Kumkumadi Serum</a></div><div class="product-price-row"><div class="product-price" style="font-size:0.95rem">LKR 2,650</div><div class="add-to-cart-btn" onclick="addToCart('8','Kumkumadi Serum',2650,'','Skin Care')"><i class="fas fa-plus"></i></div></div></div>
              </div>
            </div>
          </div>
        </div>

        <!-- Orders Panel -->
        <div class="dash-panel" id="panel-orders">
          <div class="dash-panel-title">My Orders</div>
          <div style="display:flex;gap:8px;margin-bottom:20px;flex-wrap:wrap">
            <button class="products-tab active" style="padding:8px 18px;font-size:13px">All Orders</button>
            <button class="products-tab" style="padding:8px 18px;font-size:13px">Processing</button>
            <button class="products-tab" style="padding:8px 18px;font-size:13px">Shipped</button>
            <button class="products-tab" style="padding:8px 18px;font-size:13px">Delivered</button>
          </div>
          <table class="order-table">
            <thead><tr><th>Order #</th><th>Date</th><th>Products</th><th>Total</th><th>Payment</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
              <tr><td><strong>#KOS-20250314-A1B2</strong></td><td>14 Mar 2025</td><td>Triphala, Neem Oil, Tulsi Tea</td><td>LKR 4,149</td><td><span style="color:#3aaa6a">✓ Paid</span></td><td><span class="status-badge status-delivered">Delivered</span></td><td><div style="display:flex;gap:6px"><button onclick="downloadInvoice('KOS-20250314-A1B2')" style="padding:5px 10px;background:var(--mint);border:none;border-radius:6px;font-size:12px;cursor:pointer;color:var(--forest-green)">Invoice</button><button onclick="showToast('Reordered successfully!','success')" style="padding:5px 10px;background:var(--gold);border:none;border-radius:6px;font-size:12px;cursor:pointer;color:white">Reorder</button></div></td></tr>
              <tr><td><strong>#KOS-20250228-C3D4</strong></td><td>28 Feb 2025</td><td>Kumkumadi Serum</td><td>LKR 2,650</td><td><span style="color:#3aaa6a">✓ Paid</span></td><td><span class="status-badge status-shipped">Shipped</span></td><td><div style="display:flex;gap:6px"><button style="padding:5px 10px;background:var(--mint);border:none;border-radius:6px;font-size:12px;cursor:pointer;color:var(--forest-green)" onclick="showToast('Tracking: KE123456LK - In transit','info')">Track</button></div></td></tr>
              <tr><td><strong>#KOS-20250210-E5F6</strong></td><td>10 Feb 2025</td><td>Ashwagandha, Chyawanprash</td><td>LKR 3,180</td><td><span style="color:var(--gold)">⏳ COD</span></td><td><span class="status-badge status-processing">Processing</span></td><td><div style="display:flex;gap:6px"><button onclick="downloadInvoice('KOS-20250210-E5F6')" style="padding:5px 10px;background:var(--mint);border:none;border-radius:6px;font-size:12px;cursor:pointer;color:var(--forest-green)">Invoice</button></div></td></tr>
              <tr><td><strong>#KOS-20250115-G7H8</strong></td><td>15 Jan 2025</td><td>Brahmi Hair Oil</td><td>LKR 1,450</td><td><span style="color:#3aaa6a">✓ Paid</span></td><td><span class="status-badge status-delivered">Delivered</span></td><td><div style="display:flex;gap:6px"><button onclick="downloadInvoice('KOS-20250115-G7H8')" style="padding:5px 10px;background:var(--mint);border:none;border-radius:6px;font-size:12px;cursor:pointer;color:var(--forest-green)">Invoice</button><button onclick="showToast('Reordered!','success')" style="padding:5px 10px;background:var(--gold);border:none;border-radius:6px;font-size:12px;cursor:pointer;color:white">Reorder</button></div></td></tr>
            </tbody>
          </table>
        </div>

        <!-- Wishlist Panel -->
        <div class="dash-panel" id="panel-wishlist">
          <div class="dash-panel-title">My Wishlist</div>
          <div class="products-grid" id="wishlist-grid">
            <div class="product-card">
              <div class="product-image-wrap"><div style="width:100%;height:100%;background:linear-gradient(135deg,#d4ede0,#a8c5b0);display:flex;align-items:center;justify-content:center;font-size:3rem">🫙</div><span class="product-badge badge-sale">Sale</span></div>
              <div class="product-info">
                <div class="product-category-label">Herbal Oils</div>
                <div class="product-name"><a href="product-detail.html">Neem & Coconut Herbal Oil</a></div>
                <div class="product-rating"><span class="stars">★★★★★</span><span class="rating-count">(124)</span></div>
                <div class="product-price-row"><div class="product-price"><span class="old-price">LKR 1,850</span> LKR 1,499</div><div class="add-to-cart-btn" onclick="addToCart('1','Neem & Coconut Herbal Oil',1499,'','Herbal Oils')"><i class="fas fa-shopping-bag"></i></div></div>
              </div>
            </div>
            <div class="product-card">
              <div class="product-image-wrap"><div style="width:100%;height:100%;background:linear-gradient(135deg,#f7e8d0,#e8c880);display:flex;align-items:center;justify-content:center;font-size:3rem">✨</div></div>
              <div class="product-info">
                <div class="product-category-label">Skin Care</div>
                <div class="product-name"><a href="product-detail.html">Kumkumadi Brightening Serum</a></div>
                <div class="product-rating"><span class="stars">★★★★★</span><span class="rating-count">(234)</span></div>
                <div class="product-price-row"><div class="product-price">LKR 2,650</div><div class="add-to-cart-btn" onclick="addToCart('8','Kumkumadi Serum',2650,'','Skin Care')"><i class="fas fa-shopping-bag"></i></div></div>
              </div>
            </div>
          </div>
        </div>

        <!-- Profile Panel -->
        <div class="dash-panel" id="panel-profile">
          <div class="dash-panel-title">My Profile</div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px">
            <div style="background:var(--white);border-radius:var(--radius-lg);padding:28px;box-shadow:var(--shadow-sm)">
              <h3 style="font-family:var(--font-heading);color:var(--dark-green);margin-bottom:20px">Personal Information</h3>
              <form onsubmit="saveProfile(event)">
                <div class="form-group" style="margin-bottom:14px"><label style="font-size:13px;font-weight:500;color:var(--text-mid);display:block;margin-bottom:6px">Full Name</label><input type="text" id="profile-name" style="width:100%;padding:11px 14px;border:1.5px solid #e0ded6;border-radius:var(--radius-md);font-size:14px;outline:none"></div>
                <div class="form-group" style="margin-bottom:14px"><label style="font-size:13px;font-weight:500;color:var(--text-mid);display:block;margin-bottom:6px">Email</label><input type="email" id="profile-email" style="width:100%;padding:11px 14px;border:1.5px solid #e0ded6;border-radius:var(--radius-md);font-size:14px;outline:none"></div>
                <div class="form-group" style="margin-bottom:20px"><label style="font-size:13px;font-weight:500;color:var(--text-mid);display:block;margin-bottom:6px">Phone</label><input type="tel" id="profile-phone" style="width:100%;padding:11px 14px;border:1.5px solid #e0ded6;border-radius:var(--radius-md);font-size:14px;outline:none"></div>
                <button type="submit" class="btn btn-primary">Save Changes</button>
              </form>
            </div>
            <div style="background:var(--white);border-radius:var(--radius-lg);padding:28px;box-shadow:var(--shadow-sm)">
              <h3 style="font-family:var(--font-heading);color:var(--dark-green);margin-bottom:20px">Change Password</h3>
              <form onsubmit="changePassword(event)">
                <div class="form-group" style="margin-bottom:14px"><label style="font-size:13px;font-weight:500;color:var(--text-mid);display:block;margin-bottom:6px">Current Password</label><input type="password" placeholder="Current password" style="width:100%;padding:11px 14px;border:1.5px solid #e0ded6;border-radius:var(--radius-md);font-size:14px;outline:none"></div>
                <div class="form-group" style="margin-bottom:14px"><label style="font-size:13px;font-weight:500;color:var(--text-mid);display:block;margin-bottom:6px">New Password</label><input type="password" placeholder="New password" style="width:100%;padding:11px 14px;border:1.5px solid #e0ded6;border-radius:var(--radius-md);font-size:14px;outline:none"></div>
                <div class="form-group" style="margin-bottom:20px"><label style="font-size:13px;font-weight:500;color:var(--text-mid);display:block;margin-bottom:6px">Confirm New Password</label><input type="password" placeholder="Confirm new password" style="width:100%;padding:11px 14px;border:1.5px solid #e0ded6;border-radius:var(--radius-md);font-size:14px;outline:none"></div>
                <button type="submit" class="btn btn-outline">Update Password</button>
              </form>
            </div>
          </div>
        </div>

        <!-- Addresses Panel -->
        <div class="dash-panel" id="panel-addresses">
          <div class="dash-panel-title">Saved Addresses</div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px">
            <div style="background:var(--white);border-radius:var(--radius-lg);padding:24px;box-shadow:var(--shadow-sm);border:2px solid var(--gold);position:relative">
              <div style="position:absolute;top:14px;right:14px;background:var(--gold);color:white;font-size:10px;font-weight:600;padding:3px 10px;border-radius:100px">DEFAULT</div>
              <div style="font-weight:600;color:var(--dark-green);margin-bottom:8px">🏠 Home</div>
              <div style="font-size:14px;color:var(--text-mid);line-height:1.8" id="address-name-display">Loading...<br>Sri Lanka</div>
              <div style="display:flex;gap:8px;margin-top:16px">
                <button onclick="showToast('Address edit coming soon','info')" style="padding:6px 14px;background:var(--mint);border:none;border-radius:6px;font-size:12px;cursor:pointer;color:var(--forest-green)">Edit</button>
              </div>
            </div>
            <div style="background:var(--cream);border-radius:var(--radius-lg);padding:24px;box-shadow:var(--shadow-sm);border:2px dashed #e0ded6;display:flex;align-items:center;justify-content:center;cursor:pointer;flex-direction:column;gap:12px" onclick="showToast('Add new address feature coming soon','info')">
              <div style="width:48px;height:48px;border-radius:50%;background:var(--mint);display:flex;align-items:center;justify-content:center;font-size:1.3rem">+</div>
              <div style="font-size:14px;color:var(--text-light);text-align:center">Add New Address</div>
            </div>
          </div>
        </div>

        <!-- Invoices Panel -->
        <div class="dash-panel" id="panel-invoices">
          <div class="dash-panel-title">Download Invoices</div>
          <div style="background:var(--white);border-radius:var(--radius-lg);padding:24px;box-shadow:var(--shadow-sm)">
            <table class="order-table">
              <thead><tr><th>Invoice #</th><th>Order Date</th><th>Amount</th><th>Status</th><th>Download</th></tr></thead>
              <tbody>
                <tr><td><strong>INV-2025-003</strong></td><td>14 Mar 2025</td><td>LKR 4,149</td><td><span class="status-badge status-delivered">Paid</span></td><td><button onclick="downloadInvoice('2025-003')" class="btn btn-primary btn-sm"><i class="fas fa-download"></i> PDF</button></td></tr>
                <tr><td><strong>INV-2025-002</strong></td><td>28 Feb 2025</td><td>LKR 2,650</td><td><span class="status-badge status-delivered">Paid</span></td><td><button onclick="downloadInvoice('2025-002')" class="btn btn-primary btn-sm"><i class="fas fa-download"></i> PDF</button></td></tr>
                <tr><td><strong>INV-2025-001</strong></td><td>15 Jan 2025</td><td>LKR 1,450</td><td><span class="status-badge status-delivered">Paid</span></td><td><button onclick="downloadInvoice('2025-001')" class="btn btn-primary btn-sm"><i class="fas fa-download"></i> PDF</button></td></tr>
              </tbody>
            </table>
          </div>
        </div>

      </div><!-- /dash-main -->
    </div>
  </div>
</section>

<footer style="background:#0d1f15;padding:24px 0;margin-top:60px">
  <div class="container"><div class="footer-bottom" style="border:none">
    <span style="color:rgba(255,255,255,0.4);font-size:13px">© <span class="current-year"></span> Kavindha Osu Sala. All rights reserved.</span>
    <a href="products.html" class="btn btn-primary btn-sm">Continue Shopping</a>
  </div></div>
</footer>
<div class="back-to-top"><i class="fas fa-chevron-up"></i></div>
<script src="js/script.js"></script>
<script>
// ── Load user from PHP session ──
async function loadUser() {
  try {
    const res = await fetch('session_user.php');
    const data = await res.json();
    if (!data.logged_in) {
      // Not logged in — redirect to login
      window.location.href = 'login.html';
      return;
    }
    const name  = data.name  || 'User';
    const email = data.email || '';
    const firstLetter = name.charAt(0).toUpperCase();

    // Update sidebar
    document.getElementById('dash-avatar').textContent    = firstLetter;
    document.getElementById('dash-user-name').textContent = name;
    document.getElementById('dash-user-email').textContent= email;

    // Update welcome message
    document.getElementById('welcome-msg').textContent = 'Welcome back, ' + name.split(' ')[0] + '! 🌿';

    // Update profile form
    document.getElementById('profile-name').value  = name;
    document.getElementById('profile-email').value = email;
    if (data.phone) document.getElementById('profile-phone').value = data.phone;

    // Update address section
    document.getElementById('address-name-display').innerHTML = name + '<br>Sri Lanka';

  } catch(e) {
    console.error('Session load failed', e);
  }
}

loadUser();

function switchPanel(id) {
  document.querySelectorAll('.dash-panel').forEach(p => p.classList.remove('active'));
  document.querySelectorAll('.dash-nav-link').forEach(l => l.classList.remove('active'));
  document.getElementById(id)?.classList.add('active');
  document.querySelector(`[data-panel="${id}"]`)?.classList.add('active');
}

// Nav link clicks
document.querySelectorAll('.dash-nav-link[data-panel]').forEach(link => {
  link.addEventListener('click', () => switchPanel(link.dataset.panel));
});

function saveProfile(e)    { e.preventDefault(); showToast('Profile updated successfully!', 'success'); }
function changePassword(e) { e.preventDefault(); showToast('Password changed successfully!', 'success'); }

function logout() {
  fetch('logout.php').finally(() => { window.location.href = 'login.html'; });
}

function downloadInvoice(id) {
  showToast(`Downloading Invoice #${id}...`, 'info');
  setTimeout(() => showToast('Invoice downloaded!', 'success'), 1500);
}
</script>
</body>
</html>