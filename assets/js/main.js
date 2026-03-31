// ============================================================
// TechSolver - Main JavaScript
// ============================================================

const APP_URL = document.querySelector('meta[name="app-url"]')?.content || '';

// ===== THEME MANAGEMENT =====
const ThemeManager = {
  current: null,
  init() {
    this.current = localStorage.getItem('ts-theme') || document.documentElement.getAttribute('data-theme') || 'system';
    this.apply(this.current);
    document.getElementById('themeToggle')?.addEventListener('click', () => this.toggle());
  },
  apply(theme) {
    const effective = theme === 'system'
      ? (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light')
      : theme;
    document.documentElement.setAttribute('data-theme', effective);
    document.body.className = document.body.className.replace(/(light|dark)-theme/g, '').trim();
    document.body.classList.add(effective + '-theme');
    this.current = theme;
    localStorage.setItem('ts-theme', theme);
    // Persist to server
    fetch('/techsolver/api/set-theme.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ theme })
    }).catch(() => {});
    // Cookie fallback
    document.cookie = `theme=${effective}; path=/; max-age=31536000`;
  },
  toggle() {
    const newTheme = (this.current === 'dark' || document.documentElement.getAttribute('data-theme') === 'dark') ? 'light' : 'dark';
    this.apply(newTheme);
  }
};

// ===== LIVE SEARCH =====
const LiveSearch = {
  input: null,
  dropdown: null,
  timer: null,
  init() {
    this.input = document.getElementById('globalSearch');
    this.dropdown = document.getElementById('searchDropdown');
    if (!this.input) return;
    this.input.addEventListener('input', () => this.onInput());
    this.input.addEventListener('focus', () => { if (this.input.value.length >= 2) this.search(); });
    document.addEventListener('click', (e) => {
      if (!this.input.contains(e.target) && !this.dropdown.contains(e.target)) {
        this.hide();
      }
    });
    this.input.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') this.hide();
    });
  },
  onInput() {
    clearTimeout(this.timer);
    const q = this.input.value.trim();
    if (q.length < 2) { this.hide(); return; }
    this.timer = setTimeout(() => this.search(), 300);
  },
  async search() {
    const q = this.input.value.trim();
    if (q.length < 2) return;
    try {
      const res = await fetch(`/techsolver/api/search.php?q=${encodeURIComponent(q)}&limit=6`);
      const data = await res.json();
      this.render(data.results || []);
    } catch (e) {
      console.error('Search error:', e);
    }
  },
  render(results) {
    if (!results.length) {
      this.dropdown.innerHTML = `<div style="padding:16px;text-align:center;color:var(--text-muted);font-size:.85rem"><i class="fas fa-search" style="margin-bottom:6px;display:block;font-size:1.3rem"></i>No results found</div>`;
    } else {
      this.dropdown.innerHTML = results.map(r => `
        <a href="/techsolver/post.php?slug=${r.slug}" class="search-result-item">
          <div class="sri-icon" style="background:${r.color}20;color:${r.color}">
            <i class="fas fa-${r.icon}"></i>
          </div>
          <div>
            <div class="sri-title">${this.highlight(r.title)}</div>
            <div class="sri-meta">${r.category} &bull; ${r.views} views</div>
          </div>
        </a>
      `).join('') + `<a href="/techsolver/search.php?q=${encodeURIComponent(this.input.value)}" style="padding:12px 16px;display:block;text-align:center;font-size:.82rem;color:var(--accent);border-top:1px solid var(--border)">See all results &rarr;</a>`;
    }
    this.dropdown.classList.add('show');
  },
  highlight(text) {
    const q = this.input.value.trim();
    const re = new RegExp(`(${q.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')})`, 'gi');
    return text.replace(re, '<mark style="background:var(--accent-light);color:var(--accent);border-radius:2px;padding:0 1px">$1</mark>');
  },
  hide() { this.dropdown.classList.remove('show'); }
};

// ===== DROPDOWN TOGGLES =====
const DropdownManager = {
  init() {
    // Notification
    document.getElementById('notifBtn')?.addEventListener('click', (e) => {
      e.stopPropagation();
      this.toggle('notifDropdown', 'userDropdown');
    });
    // User menu
    document.getElementById('userMenuBtn')?.addEventListener('click', (e) => {
      e.stopPropagation();
      this.toggle('userDropdown', 'notifDropdown');
    });
    // Close on outside click
    document.addEventListener('click', () => {
      document.querySelectorAll('.notif-dropdown, .user-dropdown').forEach(d => d.classList.remove('show'));
    });
    // Mobile menu
    document.getElementById('mobileMenuBtn')?.addEventListener('click', () => {
      document.getElementById('mobileMenu')?.classList.toggle('open');
    });
  },
  toggle(id, closeId) {
    const el = document.getElementById(id);
    const closeEl = document.getElementById(closeId);
    closeEl?.classList.remove('show');
    el?.classList.toggle('show');
  }
};

// ===== VOTING =====
const VoteManager = {
  init() {
    document.querySelectorAll('.vote-btn').forEach(btn => {
      btn.addEventListener('click', () => this.vote(btn));
    });
  },
  async vote(btn) {
    const postId = btn.dataset.post;
    const commentId = btn.dataset.comment;
    const voteType = btn.dataset.type;
    try {
      const res = await fetch('/techsolver/api/vote.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ post_id: postId, comment_id: commentId, vote_type: voteType })
      });
      const data = await res.json();
      if (data.success) {
        // Update UI
        const countEl = btn.querySelector('.vote-count');
        if (countEl) countEl.textContent = data.count;
        btn.classList.toggle(`voted-${voteType}`, data.action === 'added');
        Toast.show(data.action === 'added' ? 'Vote recorded!' : 'Vote removed!', 'success');
      } else {
        Toast.show(data.message || 'Please login to vote.', 'error');
      }
    } catch (e) {
      Toast.show('Error recording vote.', 'error');
    }
  }
};

// ===== BOOKMARK =====
const BookmarkManager = {
  init() {
    document.querySelector('.bookmark-btn')?.addEventListener('click', async (e) => {
      const btn = e.currentTarget;
      const postId = btn.dataset.post;
      try {
        const res = await fetch('/techsolver/api/bookmark.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ post_id: postId })
        });
        const data = await res.json();
        if (data.success) {
          btn.classList.toggle('bookmarked', data.action === 'added');
          const icon = btn.querySelector('i');
          icon.className = data.action === 'added' ? 'fas fa-bookmark' : 'far fa-bookmark';
          Toast.show(data.action === 'added' ? 'Bookmarked!' : 'Bookmark removed!', 'success');
        } else {
          Toast.show(data.message || 'Login to bookmark.', 'error');
        }
      } catch (e) {
        Toast.show('Error.', 'error');
      }
    });
  }
};

// ===== TOAST =====
const Toast = {
  show(msg, type = 'success', duration = 3000) {
    const container = document.getElementById('toastContainer');
    if (!container) return;
    const icons = { success: 'check-circle', error: 'exclamation-circle', warning: 'exclamation-triangle' };
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.innerHTML = `
      <i class="fas fa-${icons[type] || 'info-circle'}"></i>
      <span class="toast-msg">${msg}</span>
      <button class="toast-close"><i class="fas fa-times"></i></button>
    `;
    toast.querySelector('.toast-close').addEventListener('click', () => this.remove(toast));
    container.appendChild(toast);
    setTimeout(() => this.remove(toast), duration);
  },
  remove(toast) {
    toast.style.opacity = '0';
    toast.style.transform = 'translateX(100%)';
    toast.style.transition = 'all .3s ease';
    setTimeout(() => toast.remove(), 300);
  }
};

// ===== PASSWORD TOGGLE =====
function initPasswordToggles() {
  document.querySelectorAll('.pass-toggle').forEach(btn => {
    btn.addEventListener('click', () => {
      const input = btn.previousElementSibling;
      const isText = input.type === 'text';
      input.type = isText ? 'password' : 'text';
      btn.innerHTML = isText ? '<i class="far fa-eye"></i>' : '<i class="far fa-eye-slash"></i>';
    });
  });
}

// ===== TAG INPUT =====
function initTagInput() {
  const input = document.getElementById('tagInput');
  const hidden = document.getElementById('tagsHidden');
  const container = document.getElementById('tagsContainer');
  if (!input || !hidden || !container) return;
  let tags = [];
  function render() {
    container.querySelectorAll('.tag-badge').forEach(e => e.remove());
    tags.forEach((tag, i) => {
      const el = document.createElement('span');
      el.className = 'tag-badge badge badge-primary';
      el.style.cssText = 'cursor:pointer;gap:4px;display:inline-flex;align-items:center';
      el.innerHTML = `${tag} <i class="fas fa-times" style="font-size:.65rem"></i>`;
      el.querySelector('i').addEventListener('click', () => { tags.splice(i, 1); render(); updateHidden(); });
      container.insertBefore(el, input);
    });
    updateHidden();
  }
  function updateHidden() { hidden.value = tags.join(','); }
  input.addEventListener('keydown', (e) => {
    if ((e.key === ',' || e.key === 'Enter') && input.value.trim()) {
      e.preventDefault();
      const t = input.value.trim().replace(/,/g, '').toLowerCase();
      if (t && !tags.includes(t) && tags.length < 5) { tags.push(t); render(); }
      input.value = '';
    }
    if (e.key === 'Backspace' && !input.value && tags.length) { tags.pop(); render(); }
  });
}

// ===== CHARACTER COUNTER =====
function initCharCounters() {
  document.querySelectorAll('[data-maxlength]').forEach(el => {
    const max = parseInt(el.dataset.maxlength);
    const counter = document.createElement('div');
    counter.className = 'form-hint';
    counter.style.textAlign = 'right';
    el.parentNode.appendChild(counter);
    el.addEventListener('input', () => {
      const rem = max - el.value.length;
      counter.textContent = `${el.value.length}/${max}`;
      counter.style.color = rem < 20 ? 'var(--danger)' : 'var(--text-muted)';
    });
    counter.textContent = `0/${max}`;
  });
}

// ===== CONFIRM DELETE =====
function initConfirmActions() {
  document.querySelectorAll('[data-confirm]').forEach(el => {
    el.addEventListener('click', (e) => {
      if (!confirm(el.dataset.confirm)) e.preventDefault();
    });
  });
}

// ===== MARK NOTIFICATIONS READ =====
async function markNotificationsRead() {
  await fetch('/techsolver/api/notifications.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action: 'mark_read' })
  });
  document.querySelector('.notif-badge')?.remove();
}

// ===== INIT =====
document.addEventListener('DOMContentLoaded', () => {
  ThemeManager.init();
  LiveSearch.init();
  DropdownManager.init();
  VoteManager.init();
  BookmarkManager.init();
  initPasswordToggles();
  initTagInput();
  initCharCounters();
  initConfirmActions();

  // Mark notifs read on open
  document.getElementById('notifBtn')?.addEventListener('click', markNotificationsRead);

  // Dismiss flash messages
  document.querySelectorAll('.alert-dismiss').forEach(btn => {
    btn.addEventListener('click', () => btn.closest('.alert')?.remove());
  });

  // Show URL flash params
  const urlParams = new URLSearchParams(window.location.search);
  if (urlParams.get('success')) Toast.show(decodeURIComponent(urlParams.get('success')), 'success');
  if (urlParams.get('error')) Toast.show(decodeURIComponent(urlParams.get('error')), 'error');
});
