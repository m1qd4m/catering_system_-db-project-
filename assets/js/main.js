// ============================================================
// assets/js/main.js — Global JavaScript
// ============================================================

document.addEventListener('DOMContentLoaded', function () {

  // ── Navbar scroll effect ──────────────────────────────────
  const navbar = document.querySelector('.navbar-catering');
  if (navbar) {
    window.addEventListener('scroll', () => {
      navbar.classList.toggle('scrolled', window.scrollY > 60);
    });
  }

  // ── Mobile nav toggle ─────────────────────────────────────
  const navToggle = document.querySelector('.nav-toggle');
  const navLinks  = document.querySelector('.nav-links');
  if (navToggle && navLinks) {
    navToggle.addEventListener('click', () => {
      navLinks.classList.toggle('open');
      navToggle.innerHTML = navLinks.classList.contains('open')
        ? '<i class="fas fa-times"></i>'
        : '<i class="fas fa-bars"></i>';
    });
  }

  // ── Sidebar toggle (mobile dashboard) ────────────────────
  const sidebarToggle = document.querySelector('.sidebar-toggle');
  const sidebar       = document.querySelector('.sidebar');
  if (sidebarToggle && sidebar) {
    sidebarToggle.addEventListener('click', () => {
      sidebar.classList.toggle('open');
    });
  }

  // ── Modal system ──────────────────────────────────────────
  document.querySelectorAll('[data-modal-open]').forEach(btn => {
    btn.addEventListener('click', () => {
      const id = btn.dataset.modalOpen;
      const modal = document.getElementById(id);
      if (modal) modal.classList.add('open');
    });
  });
  document.querySelectorAll('[data-modal-close], .modal-overlay').forEach(el => {
    el.addEventListener('click', function (e) {
      if (e.target === this || this.hasAttribute('data-modal-close')) {
        this.closest('.modal-overlay')?.classList.remove('open');
      }
    });
  });

  // ── Flash message auto-dismiss ────────────────────────────
  const flash = document.querySelector('.alert-flash');
  if (flash) {
    setTimeout(() => {
      flash.style.opacity = '0';
      flash.style.transform = 'translateY(-10px)';
      flash.style.transition = '0.5s ease';
      setTimeout(() => flash.remove(), 500);
    }, 4000);
  }

  // ── Password visibility toggle ────────────────────────────
  document.querySelectorAll('.toggle-pass').forEach(btn => {
    btn.addEventListener('click', () => {
      const input = btn.previousElementSibling;
      if (!input) return;
      const isPass = input.type === 'password';
      input.type = isPass ? 'text' : 'password';
      btn.innerHTML = isPass
        ? '<i class="fas fa-eye-slash"></i>'
        : '<i class="fas fa-eye"></i>';
    });
  });

  // ── Animated counter (stats section) ─────────────────────
  const counters = document.querySelectorAll('[data-count]');
  if (counters.length) {
    const observer = new IntersectionObserver(entries => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          animateCount(entry.target);
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.5 });
    counters.forEach(c => observer.observe(c));
  }

  function animateCount(el) {
    const target = parseInt(el.dataset.count, 10);
    const duration = 1800;
    const step = target / (duration / 16);
    let current = 0;
    const timer = setInterval(() => {
      current += step;
      if (current >= target) {
        el.textContent = target.toLocaleString() + (el.dataset.suffix || '');
        clearInterval(timer);
      } else {
        el.textContent = Math.floor(current).toLocaleString() + (el.dataset.suffix || '');
      }
    }, 16);
  }

  // ── Scroll reveal ─────────────────────────────────────────
  const revealEls = document.querySelectorAll('.reveal');
  if (revealEls.length) {
    const revealObserver = new IntersectionObserver(entries => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.classList.add('revealed');
          revealObserver.unobserve(entry.target);
        }
      });
    }, { threshold: 0.15 });
    revealEls.forEach(el => revealObserver.observe(el));
  }

  // ── Booking form: calculate total preview ─────────────────
  const guestsInput   = document.getElementById('num_guests');
  const packageSelect = document.getElementById('package_id');
  const totalPreview  = document.getElementById('total_preview');

  function updateTotal() {
    if (!guestsInput || !packageSelect || !totalPreview) return;
    const guests  = parseInt(guestsInput.value) || 0;
    const option  = packageSelect.options[packageSelect.selectedIndex];
    const price   = parseFloat(option?.dataset.price) || 0;
    const total   = guests * price;
    totalPreview.textContent = total > 0
      ? 'Estimated Total: Rs. ' + total.toLocaleString()
      : 'Select a package and guests';
  }

  if (guestsInput)   guestsInput.addEventListener('input', updateTotal);
  if (packageSelect) packageSelect.addEventListener('change', updateTotal);

  // ── Confirm delete ────────────────────────────────────────
  document.querySelectorAll('[data-confirm]').forEach(el => {
    el.addEventListener('click', function (e) {
      if (!confirm(this.dataset.confirm || 'Are you sure?')) {
        e.preventDefault();
      }
    });
  });

  // ── Search filter (client-side table search) ──────────────
  const searchInput = document.getElementById('table-search');
  if (searchInput) {
    searchInput.addEventListener('input', function () {
      const query = this.value.toLowerCase();
      document.querySelectorAll('.searchable-row').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(query) ? '' : 'none';
      });
    });
  }

});

// ── Global: Add CSS reveal animations ─────────────────────
const style = document.createElement('style');
style.textContent = `
  .reveal { opacity: 0; transform: translateY(24px); transition: 0.7s cubic-bezier(0.4,0,0.2,1); }
  .reveal.revealed { opacity: 1; transform: translateY(0); }
`;
document.head.appendChild(style);
