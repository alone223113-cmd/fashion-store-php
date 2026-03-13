// =============================================
// LUXE FASHION – Main JavaScript
// =============================================

document.addEventListener('DOMContentLoaded', () => {
  initCartBadge();
  initFlashMessages();
  initSizeColorSelection();
  initQtyControls();
  initTooltips();
});

// =============================================
// CART BADGE UPDATE
// =============================================
function initCartBadge() {
  // Update badge from any add-to-cart response
  document.querySelectorAll('[data-cart-count]').forEach(el => {
    const badge = document.getElementById('cart-badge');
    if (badge) badge.textContent = el.dataset.cartCount;
  });
}

// =============================================
// FLASH MESSAGES — auto dismiss
// =============================================
function initFlashMessages() {
  const flashes = document.querySelectorAll('.flash-message');
  flashes.forEach(msg => {
    setTimeout(() => {
      msg.style.transition = 'opacity 0.5s, transform 0.5s';
      msg.style.opacity = '0';
      msg.style.transform = 'translateY(-10px)';
      setTimeout(() => msg.remove(), 500);
    }, 4000);
  });
}

// =============================================
// SIZE & COLOR SELECTION
// =============================================
function initSizeColorSelection() {
  // Size options
  document.querySelectorAll('#size-options .size-option').forEach(el => {
    el.addEventListener('click', () => {
      document.querySelectorAll('#size-options .size-option').forEach(e => e.classList.remove('selected'));
      el.classList.add('selected');
      const input = document.getElementById('selected-size');
      if (input) input.value = el.dataset.value;
    });
  });

  // Color options
  document.querySelectorAll('#color-options .color-option').forEach(el => {
    el.addEventListener('click', () => {
      document.querySelectorAll('#color-options .color-option').forEach(e => e.classList.remove('selected'));
      el.classList.add('selected');
      const input = document.getElementById('selected-color');
      if (input) input.value = el.dataset.value;
    });
  });
}

// =============================================
// QUANTITY CONTROLS
// =============================================
function initQtyControls() {
  // Product detail page
  window.changeQty = function(delta) {
    const input = document.getElementById('qty');
    if (!input) return;
    const newVal = Math.max(1, Math.min(parseInt(input.max) || 99, parseInt(input.value) + delta));
    input.value = newVal;
  };

  // Cart page
  window.changeCartQty = function(btn, delta) {
    const input = btn.parentElement.querySelector('.cart-qty');
    if (!input) return;
    const maxVal = parseInt(input.max) || 99;
    const newVal = Math.max(1, Math.min(maxVal, parseInt(input.value) + delta));
    input.value = newVal;
  };

  window.updateAllQty = function() {
    document.querySelectorAll('.qty-form').forEach(form => form.submit());
  };
}

// =============================================
// SIMPLE TOOLTIP INIT (title attr)
// =============================================
function initTooltips() {
  // Using native title attr — no JS needed; just placeholder  
}

// =============================================
// SMOOTH SCROLL FOR ANCHOR LINKS
// =============================================
document.querySelectorAll('a[href^="#"]').forEach(el => {
  el.addEventListener('click', e => {
    const target = document.querySelector(el.getAttribute('href'));
    if (target) {
      e.preventDefault();
      target.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  });
});

// =============================================
// NAVBAR SCROLL EFFECT
// =============================================
const navbar = document.querySelector('.navbar');
if (navbar) {
  window.addEventListener('scroll', () => {
    if (window.scrollY > 50) {
      navbar.style.background = 'rgba(14,14,14,0.97)';
    } else {
      navbar.style.background = 'rgba(14,14,14,0.85)';
    }
  }, { passive: true });
}

// =============================================
// IMAGE GALLERY (product detail)
// =============================================
function switchGalleryImage(src) {
  const main = document.getElementById('main-gallery-img');
  if (main) {
    main.style.opacity = '0';
    setTimeout(() => {
      main.src = src;
      main.style.opacity = '1';
    }, 200);
  }
}

// =============================================
// TOAST NOTIFICATION
// =============================================
function showToast(message, type = 'success') {
  const existing = document.getElementById('toast-notification');
  if (existing) existing.remove();

  const toast = document.createElement('div');
  toast.id = 'toast-notification';
  toast.style.cssText = `
    position: fixed;
    bottom: 24px;
    right: 24px;
    padding: 14px 20px;
    background: var(--dark-3);
    border: 1px solid ${type === 'success' ? 'rgba(34,197,94,0.4)' : 'rgba(239,68,68,0.4)'};
    border-radius: 12px;
    font-size: 0.9rem;
    font-weight: 500;
    color: ${type === 'success' ? 'var(--success)' : 'var(--error)'};
    z-index: 9999;
    box-shadow: 0 8px 32px rgba(0,0,0,0.5);
    animation: slideUp 0.3s ease;
    max-width: 320px;
  `;
  toast.textContent = (type === 'success' ? '✓ ' : '✗ ') + message;
  document.body.appendChild(toast);

  setTimeout(() => {
    toast.style.opacity = '0';
    toast.style.transform = 'translateY(10px)';
    toast.style.transition = 'opacity 0.4s, transform 0.4s';
    setTimeout(() => toast.remove(), 400);
  }, 3500);
}

// Add slide up animation
const style = document.createElement('style');
style.textContent = `
  @keyframes slideUp {
    from { opacity: 0; transform: translateY(16px); }
    to   { opacity: 1; transform: translateY(0); }
  }
`;
document.head.appendChild(style);
