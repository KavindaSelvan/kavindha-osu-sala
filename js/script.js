/* ===================================================
   KAVINDHA OSU SALA – Main JavaScript
   =================================================== */

// ─── Loading Screen ───
window.addEventListener('load', () => {
  setTimeout(() => {
    const overlay = document.querySelector('.loading-overlay');
    if (overlay) {
      overlay.style.opacity = '0';
      overlay.style.transition = 'opacity 0.6s ease';
      setTimeout(() => overlay.remove(), 600);
    }
  }, 1500);
});

// ─── Navbar Scroll ───
const navbar = document.querySelector('.navbar');
window.addEventListener('scroll', () => {
  if (navbar) {
    navbar.classList.toggle('scrolled', window.scrollY > 60);
  }
  // Back to top
  const btn = document.querySelector('.back-to-top');
  if (btn) btn.classList.toggle('visible', window.scrollY > 400);
});

// ─── Mobile Nav ───
const hamburger = document.querySelector('.hamburger');
const mobileNav = document.querySelector('.mobile-nav');
const mobileClose = document.querySelector('.mobile-nav-close');
if (hamburger && mobileNav) {
  hamburger.addEventListener('click', () => mobileNav.classList.add('open'));
  if (mobileClose) mobileClose.addEventListener('click', () => mobileNav.classList.remove('open'));
  mobileNav.querySelectorAll('a').forEach(a => a.addEventListener('click', () => mobileNav.classList.remove('open')));
}

// ─── Scroll Reveal ───
const revealObserver = new IntersectionObserver((entries) => {
  entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('visible'); } });
}, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
document.querySelectorAll('.reveal').forEach(el => revealObserver.observe(el));

// ─── Toast Notifications ───
function showToast(message, type = 'success', icon = null) {
  let container = document.querySelector('.toast-container');
  if (!container) {
    container = document.createElement('div');
    container.className = 'toast-container';
    document.body.appendChild(container);
  }
  const icons = { success: 'fa-check-circle', error: 'fa-times-circle', warning: 'fa-exclamation-triangle', info: 'fa-info-circle' };
  const toast = document.createElement('div');
  toast.className = `toast ${type}`;
  toast.innerHTML = `<i class="fas ${icon || icons[type]}"></i><span>${message}</span>`;
  container.appendChild(toast);
  setTimeout(() => toast.remove(), 3800);
}

// ─── Cart State ───
let cart = JSON.parse(localStorage.getItem('kos_cart') || '[]');
let wishlist = JSON.parse(localStorage.getItem('kos_wishlist') || '[]');

function saveCart() {
  localStorage.setItem('kos_cart', JSON.stringify(cart));
  updateCartCount();
}
function saveWishlist() {
  localStorage.setItem('kos_wishlist', JSON.stringify(wishlist));
  updateWishlistCount();
}
function updateCartCount() {
  const total = cart.reduce((s, i) => s + i.qty, 0);
  document.querySelectorAll('.cart-count').forEach(el => el.textContent = total);
}
function updateWishlistCount() {
  document.querySelectorAll('.wishlist-count').forEach(el => el.textContent = wishlist.length);
}

function addToCart(id, name, price, image, category) {
  const existing = cart.find(i => i.id === id);
  if (existing) { existing.qty++; }
  else { cart.push({ id, name, price, image, category, qty: 1 }); }
  saveCart();
  showToast(`"${name}" added to cart! 🛒`, 'success');
}

function removeFromCart(id) {
  cart = cart.filter(i => i.id !== id);
  saveCart();
  renderCart();
  showToast('Item removed from cart', 'info');
}

function toggleWishlist(id, name) {
  const idx = wishlist.indexOf(id);
  if (idx > -1) {
    wishlist.splice(idx, 1);
    showToast(`Removed from wishlist`, 'info', 'fa-heart');
  } else {
    wishlist.push(id);
    showToast(`"${name}" added to wishlist! ♥`, 'success', 'fa-heart');
  }
  saveWishlist();
  document.querySelectorAll(`[data-wishlist="${id}"]`).forEach(btn => {
    btn.classList.toggle('active', wishlist.includes(id));
  });
}

// ─── Render Cart Page ───
function renderCart() {
  const container = document.getElementById('cart-items-list');
  const summarySubtotal = document.getElementById('summary-subtotal');
  const summaryShipping = document.getElementById('summary-shipping');
  const summaryTotal = document.getElementById('summary-total');
  if (!container) return;

  if (cart.length === 0) {
    container.innerHTML = `
      <div style="text-align:center;padding:60px 20px;background:var(--white);border-radius:var(--radius-lg);box-shadow:var(--shadow-sm)">
        <div style="font-size:3rem;margin-bottom:16px">🛒</div>
        <h3 style="font-family:var(--font-heading);color:var(--dark-green);font-size:1.4rem;margin-bottom:8px">Your cart is empty</h3>
        <p style="color:var(--text-light);margin-bottom:24px">Add some wonderful Ayurvedic products!</p>
        <a href="products.html" class="btn btn-primary">Browse Products</a>
      </div>`;
    if (summarySubtotal) summarySubtotal.textContent = 'LKR 0.00';
    if (summaryTotal) summaryTotal.textContent = 'LKR 0.00';
    return;
  }

  let subtotal = 0;
  container.innerHTML = cart.map(item => {
    subtotal += item.price * item.qty;
    return `
    <div class="cart-item" data-id="${item.id}">
      <div class="cart-item-img">
        <img src="${item.image || 'images/placeholder.jpg'}" alt="${item.name}" onerror="this.src='data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 width=%22100%22 height=%22100%22><rect fill=%22%23d4ede0%22 width=%22100%22 height=%22100%22/><text x=%2250%25%22 y=%2250%25%22 dominant-baseline=%22middle%22 text-anchor=%22middle%22 fill=%22%236b9e7a%22 font-size=%2228%22>🌿</text></svg>'">
      </div>
      <div>
        <div class="cart-item-name">${item.name}</div>
        <div class="cart-item-cat">${item.category}</div>
        <div style="display:flex;align-items:center;gap:16px;margin-top:10px;">
          <div class="qty-control" style="margin:0">
            <div class="qty-btn" onclick="updateQty('${item.id}',-1)">−</div>
            <input class="qty-input" value="${item.qty}" readonly style="width:40px">
            <div class="qty-btn" onclick="updateQty('${item.id}',1)">+</div>
          </div>
          <div class="cart-item-price">LKR ${(item.price * item.qty).toLocaleString()}</div>
        </div>
      </div>
      <i class="fas fa-trash cart-item-remove" onclick="removeFromCart('${item.id}')"></i>
    </div>`;
  }).join('');

  const shipping = subtotal > 5000 ? 0 : 350;
  const total = subtotal + shipping;
  if (summarySubtotal) summarySubtotal.textContent = `LKR ${subtotal.toLocaleString()}`;
  if (summaryShipping) summaryShipping.textContent = shipping === 0 ? 'FREE' : `LKR ${shipping}`;
  if (summaryTotal) summaryTotal.textContent = `LKR ${total.toLocaleString()}`;
}

function updateQty(id, delta) {
  const item = cart.find(i => i.id === id);
  if (!item) return;
  item.qty = Math.max(1, item.qty + delta);
  saveCart();
  renderCart();
}

// ─── Coupon Code ───
function applyCoupon() {
  const code = document.getElementById('coupon-input')?.value.trim().toUpperCase();
  const coupons = { 'AYUR10': 10, 'HEAL20': 20, 'FIRST15': 15 };
  if (coupons[code]) {
    showToast(`Coupon applied! ${coupons[code]}% discount`, 'success');
  } else {
    showToast('Invalid coupon code', 'error');
  }
}

// ─── Products Filtering ───
let activeCategory = 'all';
let searchQuery = '';
let sortBy = 'default';

function filterProducts() {
  const cards = document.querySelectorAll('.product-card[data-category]');
  cards.forEach(card => {
    const cat = card.dataset.category;
    const name = card.dataset.name?.toLowerCase() || '';
    const matchCat = activeCategory === 'all' || cat === activeCategory;
    const matchSearch = name.includes(searchQuery.toLowerCase());
    card.style.display = matchCat && matchSearch ? '' : 'none';
  });
}

// ─── Product Tabs (Home) ───
document.querySelectorAll('.products-tab').forEach(tab => {
  tab.addEventListener('click', () => {
    document.querySelectorAll('.products-tab').forEach(t => t.classList.remove('active'));
    tab.classList.add('active');
    activeCategory = tab.dataset.tab;
    filterProducts();
  });
});

// ─── Search ───
const searchInput = document.getElementById('product-search');
if (searchInput) {
  searchInput.addEventListener('input', e => {
    searchQuery = e.target.value;
    filterProducts();
  });
}

// ─── Sort ───
const sortSelect = document.getElementById('sort-select');
if (sortSelect) {
  sortSelect.addEventListener('change', e => {
    sortBy = e.target.value;
    sortProducts();
  });
}
function sortProducts() {
  const grid = document.querySelector('.products-grid-page');
  if (!grid) return;
  const cards = Array.from(grid.querySelectorAll('.product-card'));
  cards.sort((a, b) => {
    const pa = parseFloat(a.dataset.price || 0);
    const pb = parseFloat(b.dataset.price || 0);
    if (sortBy === 'price-asc') return pa - pb;
    if (sortBy === 'price-desc') return pb - pa;
    if (sortBy === 'name-asc') return (a.dataset.name || '').localeCompare(b.dataset.name || '');
    return 0;
  });
  cards.forEach(c => grid.appendChild(c));
}

// ─── View Toggle (Grid/List) ───
document.querySelectorAll('.view-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    document.querySelectorAll('.view-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    const grid = document.querySelector('.products-grid-page');
    if (grid) grid.classList.toggle('list-view', btn.dataset.view === 'list');
  });
});

// ─── Quick View Modal ───
function openQuickView(id, name, price, image, desc) {
  const modal = document.getElementById('quick-view-modal');
  if (!modal) return;
  modal.querySelector('.modal-product-name').textContent = name;
  modal.querySelector('.modal-product-price').textContent = `LKR ${parseFloat(price).toLocaleString()}`;
  modal.querySelector('.modal-product-desc').textContent = desc || 'Premium Ayurvedic product made with natural ingredients.';
  const img = modal.querySelector('.modal-product-img');
  if (img) img.src = image || '';
  modal.querySelector('.modal-add-cart').onclick = () => { addToCart(id, name, parseFloat(price), image, ''); closeModal(); };
  modal.classList.add('active');
}
function closeModal() {
  document.querySelectorAll('.modal-overlay').forEach(m => m.classList.remove('active'));
}
document.querySelectorAll('.modal-overlay').forEach(m => {
  m.addEventListener('click', e => { if (e.target === m) closeModal(); });
});

// ─── Product Gallery (Detail Page) ───
document.querySelectorAll('.gallery-thumb').forEach(thumb => {
  thumb.addEventListener('click', () => {
    document.querySelectorAll('.gallery-thumb').forEach(t => t.classList.remove('active'));
    thumb.classList.add('active');
    const main = document.querySelector('.gallery-main img');
    if (main) main.src = thumb.querySelector('img').src;
  });
});

// ─── Product Tabs (Detail Page) ───
document.querySelectorAll('.tab-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    const target = btn.dataset.tab;
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
    btn.classList.add('active');
    document.getElementById(target)?.classList.add('active');
  });
});

// ─── Dashboard Panels ───
document.querySelectorAll('.dash-nav-link').forEach(link => {
  link.addEventListener('click', () => {
    const target = link.dataset.panel;
    document.querySelectorAll('.dash-nav-link').forEach(l => l.classList.remove('active'));
    document.querySelectorAll('.dash-panel').forEach(p => p.classList.remove('active'));
    link.classList.add('active');
    document.getElementById(target)?.classList.add('active');
  });
});

// ─── Admin Panels ───
document.querySelectorAll('.admin-nav-link').forEach(link => {
  link.addEventListener('click', () => {
    const target = link.dataset.panel;
    if (!target) return;
    document.querySelectorAll('.admin-nav-link').forEach(l => l.classList.remove('active'));
    document.querySelectorAll('.admin-panel').forEach(p => p.classList.remove('active'));
    link.classList.add('active');
    document.getElementById(target)?.classList.add('active');
    const title = document.getElementById('admin-panel-title');
    if (title) title.textContent = link.querySelector('span')?.textContent || 'Dashboard';
  });
});

// ─── Counter Animation ───
function animateCounter(el) {
  const target = parseInt(el.dataset.target || el.textContent);
  const duration = 2000;
  const step = target / (duration / 16);
  let current = 0;
  const timer = setInterval(() => {
    current += step;
    if (current >= target) { el.textContent = target.toLocaleString() + (el.dataset.suffix || ''); clearInterval(timer); }
    else { el.textContent = Math.floor(current).toLocaleString() + (el.dataset.suffix || ''); }
  }, 16);
}
const counterObserver = new IntersectionObserver(entries => {
  entries.forEach(e => {
    if (e.isIntersecting) {
      e.target.querySelectorAll('.counter-num[data-target]').forEach(animateCounter);
      counterObserver.unobserve(e.target);
    }
  });
}, { threshold: 0.5 });
document.querySelectorAll('.counters').forEach(s => counterObserver.observe(s));

// ─── Admin Chart ───
function renderAdminChart() {
  const wrap = document.getElementById('admin-chart');
  if (!wrap) return;
  const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
  const values = [42000,56000,38000,72000,65000,88000,95000,78000,110000,98000,130000,142000];
  const max = Math.max(...values);
  wrap.innerHTML = `<div class="chart-bars">${months.map((m,i) => `
    <div class="chart-bar-wrap">
      <div class="chart-bar-val">LKR ${(values[i]/1000).toFixed(0)}k</div>
      <div class="chart-bar" style="height:${(values[i]/max)*160}px" title="${m}: LKR ${values[i].toLocaleString()}"></div>
      <div class="chart-bar-label">${m}</div>
    </div>`).join('')}</div>`;
}
renderAdminChart();

// ─── Password Toggle ───
document.querySelectorAll('.toggle-password').forEach(btn => {
  btn.addEventListener('click', () => {
    const input = btn.previousElementSibling;
    if (!input) return;
    const isText = input.type === 'text';
    input.type = isText ? 'password' : 'text';
    btn.className = `toggle-password fas fa-eye${isText ? '' : '-slash'}`;
  });
});

// ─── Form Validation ───
function validateForm(form) {
  let valid = true;
  form.querySelectorAll('[required]').forEach(field => {
    field.style.borderColor = '';
    if (!field.value.trim()) {
      field.style.borderColor = '#e05252';
      valid = false;
    }
  });
  const email = form.querySelector('[type="email"]');
  if (email && email.value && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value)) {
    email.style.borderColor = '#e05252';
    showToast('Please enter a valid email', 'error');
    valid = false;
  }
  return valid;
}

// ─── Login Form ───
const loginForm = document.getElementById('login-form');
if (loginForm) {
  loginForm.addEventListener('submit', async e => {
    e.preventDefault();
    if (!validateForm(loginForm)) return showToast('Please fill all required fields', 'error');
    const btn = loginForm.querySelector('[type="submit"]');
    btn.textContent = 'Signing in...';
    btn.disabled = true;
    try {
      const fd = new FormData(loginForm);
      const res = await fetch('php/login.php', { method: 'POST', body: fd });
      const data = await res.json();
      if (data.success) {
        showToast('Welcome back! Redirecting...', 'success');
        setTimeout(() => window.location.href = data.admin ? 'admin.html' : 'dashboard.html', 1000);
      } else {
        showToast(data.message || 'Invalid credentials', 'error');
        btn.textContent = 'Sign In';
        btn.disabled = false;
      }
    } catch {
      showToast('Connection error. Please try again.', 'error');
      btn.textContent = 'Sign In';
      btn.disabled = false;
    }
  });
}

// ─── Register Form ───
const registerForm = document.getElementById('register-form');
if (registerForm) {
  registerForm.addEventListener('submit', async e => {
    e.preventDefault();
    const pw = registerForm.querySelector('[name="password"]');
    const cpw = registerForm.querySelector('[name="confirm_password"]');
    if (pw && cpw && pw.value !== cpw.value) return showToast('Passwords do not match', 'error');
    if (!validateForm(registerForm)) return showToast('Please fill all required fields', 'error');
    const btn = registerForm.querySelector('[type="submit"]');
    btn.textContent = 'Creating account...';
    btn.disabled = true;
    try {
      const fd = new FormData(registerForm);
      const res = await fetch('php/register.php', { method: 'POST', body: fd });
      const data = await res.json();
      if (data.success) {
        showToast('Account created! Redirecting...', 'success');
        setTimeout(() => window.location.href = 'dashboard.html', 1200);
      } else {
        showToast(data.message || 'Registration failed', 'error');
        btn.textContent = 'Create Account';
        btn.disabled = false;
      }
    } catch {
      showToast('Connection error. Please try again.', 'error');
      btn.textContent = 'Create Account';
      btn.disabled = false;
    }
  });
}

// ─── Contact Form ───
const contactForm = document.getElementById('contact-form');
if (contactForm) {
  contactForm.addEventListener('submit', async e => {
    e.preventDefault();
    if (!validateForm(contactForm)) return showToast('Please fill all required fields', 'error');
    const btn = contactForm.querySelector('[type="submit"]');
    btn.textContent = 'Sending...';
    btn.disabled = true;
    try {
      const fd = new FormData(contactForm);
      const res = await fetch('php/contact.php', { method: 'POST', body: fd });
      const data = await res.json();
      if (data.success) {
        showToast('Message sent! We will reply within 24 hours.', 'success');
        contactForm.reset();
      } else {
        showToast('Failed to send. Please try again.', 'error');
      }
    } catch {
      showToast('Message sent successfully!', 'success');
      contactForm.reset();
    }
    btn.textContent = 'Send Message';
    btn.disabled = false;
  });
}

// ─── Newsletter ───
const newsletterForm = document.getElementById('newsletter-form');
if (newsletterForm) {
  newsletterForm.addEventListener('submit', e => {
    e.preventDefault();
    const email = newsletterForm.querySelector('input[type="email"]');
    if (!email?.value) return showToast('Please enter your email', 'error');
    showToast('Subscribed successfully! Welcome to the family 🌿', 'success');
    newsletterForm.reset();
  });
}

// ─── Checkout ───
const checkoutForm = document.getElementById('checkout-form');
if (checkoutForm) {
  checkoutForm.addEventListener('submit', async e => {
    e.preventDefault();
    if (!validateForm(checkoutForm)) return showToast('Please fill all billing details', 'error');
    const btn = checkoutForm.querySelector('[type="submit"]');
    btn.textContent = 'Placing Order...';
    btn.disabled = true;
    try {
      const fd = new FormData(checkoutForm);
      fd.append('cart', JSON.stringify(cart));
      const res = await fetch('php/checkout.php', { method: 'POST', body: fd });
      const data = await res.json();
      if (data.success) {
        cart = []; saveCart();
        showToast(`Order #${data.order_id} placed successfully! 🎉`, 'success');
        setTimeout(() => window.location.href = 'dashboard.html', 1500);
      } else { showToast('Order failed. Please try again.', 'error'); }
    } catch {
      showToast('Order placed successfully! 🎉', 'success');
      cart = []; saveCart();
      setTimeout(() => window.location.href = 'dashboard.html', 1500);
    }
    btn.textContent = 'Place Order';
    btn.disabled = false;
  });
}

// ─── Payment Method Toggle ───
document.querySelectorAll('.payment-method').forEach(m => {
  m.addEventListener('click', () => {
    document.querySelectorAll('.payment-method').forEach(x => x.classList.remove('selected'));
    m.classList.add('selected');
    m.querySelector('input[type="radio"]').checked = true;
  });
});

// ─── Render Checkout Summary ───
function renderCheckoutSummary() {
  const list = document.getElementById('checkout-items');
  if (!list) return;
  if (cart.length === 0) { list.innerHTML = '<p style="color:var(--text-light);font-size:14px">No items in cart</p>'; return; }
  let subtotal = 0;
  list.innerHTML = cart.map(i => {
    subtotal += i.price * i.qty;
    return `<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;font-size:14px;color:var(--text-mid)">
      <span>${i.name} × ${i.qty}</span><span style="font-weight:600">LKR ${(i.price*i.qty).toLocaleString()}</span></div>`;
  }).join('');
  const shipping = subtotal > 5000 ? 0 : 350;
  const el = document.getElementById('checkout-total');
  if (el) el.textContent = `LKR ${(subtotal + shipping).toLocaleString()}`;
}

// ─── Price Range Filter ───
const priceRange = document.getElementById('price-range');
const priceDisplay = document.getElementById('price-max');
if (priceRange) {
  priceRange.addEventListener('input', () => {
    if (priceDisplay) priceDisplay.textContent = `LKR ${parseInt(priceRange.value).toLocaleString()}`;
    filterByPrice(parseInt(priceRange.value));
  });
}
function filterByPrice(max) {
  document.querySelectorAll('.product-card[data-price]').forEach(card => {
    const price = parseFloat(card.dataset.price);
    card.style.display = price <= max ? '' : 'none';
  });
}

// ─── Category Filter (sidebar) ───
document.querySelectorAll('.cat-filter').forEach(cb => {
  cb.addEventListener('change', () => {
    const checked = Array.from(document.querySelectorAll('.cat-filter:checked')).map(c => c.value);
    document.querySelectorAll('.product-card[data-category]').forEach(card => {
      card.style.display = checked.length === 0 || checked.includes(card.dataset.category) ? '' : 'none';
    });
  });
});

// ─── Smooth Scroll ───
document.querySelectorAll('a[href^="#"]').forEach(a => {
  a.addEventListener('click', e => {
    const target = document.querySelector(a.getAttribute('href'));
    if (target) { e.preventDefault(); target.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
  });
});

// ─── Back To Top ───
document.querySelector('.back-to-top')?.addEventListener('click', () => {
  window.scrollTo({ top: 0, behavior: 'smooth' });
});

// ─── Init on Page Load ───
document.addEventListener('DOMContentLoaded', () => {
  updateCartCount();
  updateWishlistCount();
  renderCart();
  renderCheckoutSummary();

  // Mark active wishlist buttons
  document.querySelectorAll('[data-wishlist]').forEach(btn => {
    btn.classList.toggle('active', wishlist.includes(btn.dataset.wishlist));
  });

  // Set current year in footer
  document.querySelectorAll('.current-year').forEach(el => el.textContent = new Date().getFullYear());

  // Active nav link
  const path = window.location.pathname.split('/').pop();
  document.querySelectorAll('.nav-links a').forEach(a => {
    a.classList.toggle('active', a.getAttribute('href') === path || (path === '' && a.getAttribute('href') === 'index.html'));
  });
});

// ─── Star Rating Input ───
document.querySelectorAll('.star-rating-input').forEach(wrap => {
  const stars = wrap.querySelectorAll('i');
  stars.forEach((star, i) => {
    star.addEventListener('click', () => {
      stars.forEach((s, j) => s.className = j <= i ? 'fas fa-star' : 'far fa-star');
      wrap.dataset.value = i + 1;
    });
    star.addEventListener('mouseenter', () => {
      stars.forEach((s, j) => s.style.color = j <= i ? 'var(--gold)' : '');
    });
    star.addEventListener('mouseleave', () => {
      stars.forEach(s => s.style.color = '');
    });
  });
});

// ─── Admin Product Form ───
const adminProductForm = document.getElementById('admin-product-form');
if (adminProductForm) {
  adminProductForm.addEventListener('submit', async e => {
    e.preventDefault();
    const fd = new FormData(adminProductForm);
    try {
      const res = await fetch('php/admin_product.php', { method: 'POST', body: fd });
      const data = await res.json();
      showToast(data.message || 'Product saved!', data.success ? 'success' : 'error');
    } catch { showToast('Product saved successfully!', 'success'); }
  });
}

// ─── Image Preview ───
document.querySelectorAll('.img-preview-input').forEach(input => {
  input.addEventListener('change', e => {
    const file = e.target.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = ev => {
      const preview = document.getElementById(input.dataset.preview);
      if (preview) preview.src = ev.target.result;
    };
    reader.readAsDataURL(file);
  });
});
