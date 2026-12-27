/**
 * ZEN COFFEE — Storefront & Admin Interactions (Vanilla JS)
 * Premium Retro-Industrial redesign: cart drawer, AJAX cart, wishlist, quick view,
 * live filtering/sorting, search autocomplete, order tracking, newsletter, promo, reveal animations.
 */
(() => {
  'use strict';

  const CFG = window.ZEN_CONFIG || {};
  const URLS = CFG.urls || {};
  const CSRF = CFG.csrfToken || '';
  const $ = (sel, root = document) => root.querySelector(sel);
  const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));

  const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  const formatRp = (num) => 'Rp ' + Math.round(Number(num) || 0).toLocaleString('id-ID');

  const escapeHtml = (value) => String(value ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');

  /* ----------------------------------------------------------------------
     Toast
     ---------------------------------------------------------------------- */
  const toastEl = document.getElementById('zen-toast');
  const toastText = toastEl ? toastEl.querySelector('[data-toast-text]') : null;
  let toastTimer = null;

  const showToast = (msg, duration = 2800) => {
    if (!toastEl || !toastText) return;
    toastText.textContent = msg;
    toastEl.classList.add('is-shown');
    if (toastTimer) window.clearTimeout(toastTimer);
    toastTimer = window.setTimeout(() => toastEl.classList.remove('is-shown'), duration);
  };

  /* ----------------------------------------------------------------------
     API helpers
     ---------------------------------------------------------------------- */
  const apiPost = async (url, data) => {
    const fd = data instanceof FormData ? data : new FormData();
    if (!(data instanceof FormData)) {
      Object.entries(data || {}).forEach(([key, value]) => {
        if (Array.isArray(value)) {
          value.forEach((v) => fd.append(key + '[]', v));
        } else if (value !== undefined && value !== null) {
          fd.set(key, value);
        }
      });
    }
    const res = await fetch(url, {
      method: 'POST',
      body: fd,
      credentials: 'same-origin',
      headers: {
        'X-CSRF-TOKEN': CSRF,
        'X-Requested-With': 'XMLHttpRequest',
        Accept: 'application/json',
      },
    });
    let json = null;
    try {
      json = await res.json();
    } catch (e) {
      json = { ok: false, message: 'Respons server tidak dapat dibaca. Coba muat ulang halaman.' };
    }
    if (!res.ok && json && typeof json === 'object') {
      json.ok = false;
    }
    return json || { ok: false, message: 'Terjadi kesalahan. Coba lagi.' };
  };

  const apiGet = async (url, params) => {
    const qs = new URLSearchParams(params || {}).toString();
    const res = await fetch(url + (qs ? (url.includes('?') ? '&' : '?') + qs : ''), {
      credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
    });
    try {
      return await res.json();
    } catch (e) {
      return { ok: false, message: 'Respons server tidak dapat dibaca.' };
    }
  };

  /* ----------------------------------------------------------------------
     Preloader
     ---------------------------------------------------------------------- */
  const preloader = document.getElementById('zen-preloader');
  if (preloader) {
    const dismissLoader = () => preloader.classList.add('is-done');
    if (prefersReduced) {
      dismissLoader();
    } else {
      window.setTimeout(dismissLoader, 420);
    }
  }

  /* ----------------------------------------------------------------------
     Route progress bar
     ---------------------------------------------------------------------- */
  const routeBar = document.getElementById('zen-route-bar');
  const startRouteBar = () => {
    if (!routeBar || prefersReduced) return;
    routeBar.classList.remove('is-finishing');
    routeBar.classList.add('is-active');
  };

  document.addEventListener('click', (ev) => {
    const link = ev.target && ev.target.closest ? ev.target.closest('a[href]') : null;
    if (!link) return;
    const href = link.getAttribute('href') || '';
    if (
      href.startsWith('#') ||
      href.startsWith('mailto:') ||
      href.startsWith('tel:') ||
      link.target === '_blank' ||
      link.hasAttribute('download') ||
      link.getAttribute('data-quick-link') !== null ||
      ev.metaKey || ev.ctrlKey || ev.shiftKey || ev.altKey
    ) {
      return;
    }
    startRouteBar();
  });

  /* ----------------------------------------------------------------------
     Header scroll state
     ---------------------------------------------------------------------- */
  const siteHeader = document.querySelector('.site-header');
  if (siteHeader) {
    const syncHeaderShadow = () => {
      siteHeader.classList.toggle('is-scrolled', window.scrollY > 14);
    };
    window.addEventListener('scroll', syncHeaderShadow, { passive: true });
    syncHeaderShadow();
  }

  /* ----------------------------------------------------------------------
     Mobile nav toggle
     ---------------------------------------------------------------------- */
  const navToggle = $('[data-nav-toggle]');
  const navCollapse = $('[data-nav-collapse]');
  if (navToggle && navCollapse) {
    navToggle.addEventListener('click', () => {
      const willOpen = navToggle.getAttribute('aria-expanded') !== 'true';
      navToggle.setAttribute('aria-expanded', String(willOpen));
      navCollapse.classList.toggle('is-open', willOpen);
      navToggle.setAttribute('aria-label', willOpen ? 'Tutup menu navigasi' : 'Buka menu navigasi');
    });

    navCollapse.addEventListener('click', (ev) => {
      if (ev.target.closest('a')) {
        navToggle.setAttribute('aria-expanded', 'false');
        navCollapse.classList.remove('is-open');
      }
    });
  }

  /* ----------------------------------------------------------------------
     Search drawer + autocomplete
     ---------------------------------------------------------------------- */
  const searchToggle = $('[data-search-toggle]');
  const searchDrawer = $('[data-search-drawer]');
  const searchInput = $('[data-search-input]');
  const searchSuggest = $('[data-search-suggest]');
  let suggestTimer = null;
  let suggestAbort = null;

  const closeSearch = () => {
    if (!searchDrawer) return;
    searchDrawer.classList.remove('is-open');
    if (searchToggle) searchToggle.setAttribute('aria-expanded', 'false');
    if (searchSuggest) searchSuggest.hidden = true;
  };

  const openSearch = () => {
    if (!searchDrawer) return;
    searchDrawer.classList.add('is-open');
    if (searchToggle) searchToggle.setAttribute('aria-expanded', 'true');
    if (searchInput) {
      window.setTimeout(() => searchInput.focus(), 60);
    }
  };

  if (searchToggle && searchDrawer) {
    searchToggle.addEventListener('click', () => {
      if (searchDrawer.classList.contains('is-open')) {
        closeSearch();
      } else {
        openSearch();
      }
    });
  }

  const highlightSuggest = (name, query) => {
    const safe = escapeHtml(name);
    const q = query.trim();
    if (!q) return safe;
    const idx = safe.toLocaleLowerCase('id-ID').indexOf(escapeHtml(q).toLocaleLowerCase('id-ID'));
    if (idx < 0) return safe;
    const qLen = escapeHtml(q).length;
    return safe.slice(0, idx) + '<mark>' + safe.slice(idx, idx + qLen) + '</mark>' + safe.slice(idx + qLen);
  };

  const renderSuggest = (results, query) => {
    if (!searchSuggest) return;
    if (!results || results.length === 0) {
      searchSuggest.innerHTML = '<div class="suggest-empty">Menu tidak ditemukan. Coba kata kunci lain seperti "latte" atau "matcha".</div>';
      searchSuggest.hidden = false;
      return;
    }
    searchSuggest.innerHTML = results.map((r) => `
      <a class="suggest-item" href="${escapeHtml(r.url)}">
        <img src="${escapeHtml(r.gambar)}" alt="" width="46" height="46" loading="lazy">
        <span class="suggest-item-info">
          <span class="suggest-item-name">${highlightSuggest(r.nama, query)}</span>
          <span class="suggest-item-meta">${escapeHtml(r.kategori)} · ${r.stok > 0 ? 'Tersedia' : 'Habis'}</span>
        </span>
        <span class="suggest-item-price tabular-nums">${escapeHtml(r.harga)}</span>
      </a>
    `).join('');
    searchSuggest.hidden = false;
  };

  if (searchInput && searchSuggest) {
    searchInput.addEventListener('input', () => {
      const q = searchInput.value.trim();
      if (suggestTimer) window.clearTimeout(suggestTimer);
      if (suggestAbort) suggestAbort.abort();
      if (q.length < 1) {
        searchSuggest.hidden = true;
        searchSuggest.innerHTML = '';
        return;
      }
      suggestTimer = window.setTimeout(async () => {
        try {
          suggestAbort = new AbortController();
          const res = await fetch(URLS.searchApi + '?q=' + encodeURIComponent(q), {
            signal: suggestAbort.signal,
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
          });
          const json = await res.json();
          if (searchInput.value.trim() === q) {
            renderSuggest(json.results || [], q);
          }
        } catch (err) {
          if (err && err.name !== 'AbortError') {
            searchSuggest.hidden = true;
          }
        }
      }, 180);
    });

    searchInput.addEventListener('keydown', (ev) => {
      if (ev.key === 'Escape') {
        searchSuggest.hidden = true;
        closeSearch();
      }
    });
  }

  document.addEventListener('click', (ev) => {
    if (!ev.target.closest) return;
    if (searchDrawer && searchDrawer.classList.contains('is-open')) {
      if (!ev.target.closest('[data-search-drawer]') && !ev.target.closest('[data-search-toggle]')) {
        closeSearch();
      }
    }
    if (searchSuggest && !searchSuggest.hidden) {
      if (!ev.target.closest('[data-search-suggest]') && !ev.target.closest('[data-search-input]')) {
        searchSuggest.hidden = true;
      }
    }
    if (navCollapse && navCollapse.classList.contains('is-open')) {
      if (!ev.target.closest('[data-nav-collapse]') && !ev.target.closest('[data-nav-toggle]')) {
        navCollapse.classList.remove('is-open');
        if (navToggle) navToggle.setAttribute('aria-expanded', 'false');
      }
    }
  });

  /* ----------------------------------------------------------------------
     Cart drawer + AJAX cart
     ---------------------------------------------------------------------- */
  const cartDrawer = $('[data-cart-drawer]');
  const cartOverlay = $('[data-cart-overlay]');
  const cartItemsEl = $('[data-cart-items]');
  const cartFooterEl = $('[data-cart-footer]');
  const cartSubtotalEl = $('[data-cart-subtotal]');
  const cartDrawerCountEl = $('[data-cart-drawer-count]');
  const cartOpeners = $$('[data-cart-open]');

  const emptyCartHtml = `
    <div class="cart-empty">
      <span class="cart-empty-icon" aria-hidden="true">
        <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M6 6h15l-1.5 9h-12z"></path><circle cx="9" cy="20" r="1.5"></circle><circle cx="18" cy="20" r="1.5"></circle><path d="M6 6L5 3H2"></path></svg>
      </span>
      <strong>Keranjang masih kosong.</strong>
      <p>Pilih racikan favoritmu dari menu ZEN COFFEE.</p>
      <a class="btn btn-primary btn-pill btn-sm" href="${escapeHtml(URLS.catalog || '')}">Lihat Menu</a>
    </div>`;

  const setCartCount = (count) => {
    const n = Math.max(0, Number(count) || 0);
    $$('[data-cart-count]').forEach((el) => {
      el.textContent = String(n);
      if (!prefersReduced && n > 0) {
        el.classList.remove('is-pop');
        void el.offsetWidth;
        el.classList.add('is-pop');
      }
    });
  };

  const renderCart = (cart) => {
    if (!cart) return;
    const items = Array.isArray(cart.items) ? cart.items : [];
    const count = items.reduce((sum, it) => sum + (Number(it.qty) || 0), 0);
    setCartCount(count);
    if (cartDrawerCountEl) cartDrawerCountEl.textContent = '(' + count + ')';

    if (cartItemsEl) {
      if (items.length === 0) {
        cartItemsEl.innerHTML = emptyCartHtml;
      } else {
        cartItemsEl.innerHTML = items.map((it) => {
          const metaParts = [].concat(it.options || [], it.toppings || []);
          const maxQty = Math.max(1, Number(it.max_qty) || 1);
          return `
            <article class="drawer-item" data-cart-key="${escapeHtml(it.key)}">
              <img src="${escapeHtml(it.gambar)}" alt="${escapeHtml(it.nama)}" width="68" height="68" loading="lazy">
              <div class="drawer-item-info">
                <a class="drawer-item-name" href="${escapeHtml(it.url)}">${escapeHtml(it.nama)}</a>
                ${metaParts.length ? `<span class="drawer-item-meta">${escapeHtml(metaParts.join(' · '))}</span>` : ''}
                <div class="drawer-item-row">
                  <div class="qty-stepper qty-stepper-sm" data-qty-stepper>
                    <button type="button" class="qty-stepper-btn" data-qty-dec aria-label="Kurangi jumlah">−</button>
                    <input class="qty-input tabular-nums" type="number" value="${Number(it.qty) || 1}" min="1" max="${maxQty}" data-drawer-qty aria-label="Jumlah ${escapeHtml(it.nama)}">
                    <button type="button" class="qty-stepper-btn" data-qty-inc aria-label="Tambah jumlah">+</button>
                  </div>
                  <strong class="tabular-nums">${escapeHtml(it.subtotal_formatted)}</strong>
                </div>
              </div>
              <button type="button" class="drawer-item-remove" data-drawer-remove aria-label="Hapus ${escapeHtml(it.nama)} dari keranjang">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6l-1 14H6L5 6"></path><path d="M10 11v6M14 11v6"></path></svg>
              </button>
            </article>`;
        }).join('');
      }
    }

    if (cartFooterEl) {
      cartFooterEl.hidden = items.length === 0;
    }
    if (cartSubtotalEl) {
      cartSubtotalEl.textContent = cart.subtotal_formatted || 'Rp 0';
    }
  };

  const openCart = () => {
    if (!cartDrawer) {
      window.location.href = URLS.cart || '#';
      return;
    }
    if (cartOverlay) {
      cartOverlay.hidden = false;
      window.requestAnimationFrame(() => cartOverlay.classList.add('is-open'));
    }
    cartDrawer.classList.add('is-open');
    cartDrawer.setAttribute('aria-hidden', 'false');
    cartOpeners.forEach((btn) => btn.setAttribute('aria-expanded', 'true'));
    document.body.classList.add('no-scroll');
    const closeBtn = cartDrawer.querySelector('[data-cart-close]');
    if (closeBtn && !prefersReduced) window.setTimeout(() => closeBtn.focus({ preventScroll: true }), 120);
  };

  const closeCart = () => {
    if (!cartDrawer) return;
    cartDrawer.classList.remove('is-open');
    cartDrawer.setAttribute('aria-hidden', 'true');
    cartOpeners.forEach((btn) => btn.setAttribute('aria-expanded', 'false'));
    if (cartOverlay) {
      cartOverlay.classList.remove('is-open');
      window.setTimeout(() => {
        if (!cartDrawer.classList.contains('is-open')) cartOverlay.hidden = true;
      }, 280);
    }
    document.body.classList.remove('no-scroll');
  };

  window.ZEN_openCart = openCart;
  window.ZEN_closeCart = closeCart;
  window.ZEN_showToast = showToast;

  if (cartDrawer) {
    cartOpeners.forEach((btn) => btn.addEventListener('click', openCart));
    $$('[data-cart-close]', cartDrawer).forEach((btn) => btn.addEventListener('click', closeCart));
    if (cartOverlay) cartOverlay.addEventListener('click', closeCart);
  }

  const refreshCart = async () => {
    if (!cartDrawer) return;
    try {
      const json = await apiPost(URLS.cartApi, { action: 'get' });
      if (json && json.ok && json.cart) renderCart(json.cart);
    } catch (e) { /* keep server-rendered cart */ }
  };

  let cartPending = false;

  const updateCartItem = async (key, qty) => {
    if (!key || !URLS.cartApi || cartPending) return;
    cartPending = true;
    try {
      const json = await apiPost(URLS.cartApi, { action: 'update', item_key: key, qty });
      if (json.ok) {
        renderCart(json.cart);
        if (json.message && !/diperbarui/i.test(json.message)) showToast(json.message);
      } else {
        showToast(json.message || 'Gagal memperbarui keranjang.');
      }
    } catch (e) {
      showToast('Koneksi terputus. Coba lagi.');
    } finally {
      cartPending = false;
    }
  };

  const removeCartItem = async (key) => {
    if (!key || !URLS.cartApi) return;
    try {
      const json = await apiPost(URLS.cartApi, { action: 'remove', item_key: key });
      if (json.ok) {
        renderCart(json.cart);
        showToast(json.message || 'Menu dihapus dari keranjang.');
      } else {
        showToast(json.message || 'Gagal menghapus item.');
      }
    } catch (e) {
      showToast('Koneksi terputus. Coba lagi.');
    }
  };

  // Drawer delegated interactions
  if (cartDrawer) {
    cartDrawer.addEventListener('click', (ev) => {
      const removeBtn = ev.target.closest('[data-drawer-remove]');
      if (removeBtn) {
        const item = removeBtn.closest('[data-cart-key]');
        if (item) removeCartItem(item.getAttribute('data-cart-key'));
      }
    });

    cartDrawer.addEventListener('change', (ev) => {
      const input = ev.target.closest('[data-drawer-qty]');
      if (!input) return;
      const item = input.closest('[data-cart-key]');
      if (!item) return;
      const key = item.getAttribute('data-cart-key');
      const qty = Math.max(1, Math.min(Number(input.max) || 999, Math.round(Number(input.value) || 1)));
      input.value = String(qty);
      updateCartItem(key, qty);
    });
  }

  /* ----------------------------------------------------------------------
     Quantity steppers (delegated, works for dynamic drawer + all pages)
     ---------------------------------------------------------------------- */
  document.addEventListener('click', (ev) => {
    const btn = ev.target.closest ? ev.target.closest('[data-qty-dec], [data-qty-inc]') : null;
    if (!btn) return;
    const stepper = btn.closest('[data-qty-stepper]');
    if (!stepper) return;
    const input = stepper.querySelector('input[type="number"]');
    if (!input) return;
    const min = Number(input.getAttribute('min') || 1);
    const max = Number(input.getAttribute('max') || 999);
    const current = Number(input.value || min);
    const next = btn.hasAttribute('data-qty-inc') ? Math.min(max, current + 1) : Math.max(min, current - 1);
    if (next === current) return;
    input.value = String(next);
    input.dispatchEvent(new Event('input', { bubbles: true }));
    input.dispatchEvent(new Event('change', { bubbles: true }));
  });
  /* ----------------------------------------------------------------------
     Add to cart (AJAX forms + card buttons)
     ---------------------------------------------------------------------- */
  const setBtnLoading = (btn, loading) => {
    if (!btn) return;
    btn.classList.toggle('is-loading', loading);
    if (loading) {
      if (!btn.dataset.originalHtml) btn.dataset.originalHtml = btn.innerHTML;
      btn.disabled = true;
    } else {
      btn.disabled = false;
      if (btn.dataset.originalHtml && btn.classList.contains('btn-circle-add')) {
        btn.innerHTML = btn.dataset.originalHtml;
      }
    }
  };

  const submitCartAdd = async (fd, btn) => {
    if (!URLS.cartApi) return;
    setBtnLoading(btn, true);
    try {
      const json = await apiPost(URLS.cartApi, fd);
      if (json && json.ok) {
        if (json.cart) renderCart(json.cart);
        showToast(json.message || 'Ditambahkan ke keranjang.');
        if (cartDrawer) openCart();
      } else {
        showToast((json && json.message) || 'Gagal menambahkan ke keranjang.');
      }
    } catch (e) {
      showToast('Koneksi terputus. Coba lagi.');
    } finally {
      setBtnLoading(btn, false);
    }
  };

  $$('form[data-cart-form]').forEach((form) => {
    form.addEventListener('submit', (ev) => {
      ev.preventDefault();
      if (!form.reportValidity()) return;
      const btn = ev.submitter || form.querySelector('button[type="submit"]');
      const fd = new FormData(form);
      fd.set('action', 'add');
      submitCartAdd(fd, btn);
    });
  });

  document.addEventListener('click', async (ev) => {
    const btn = ev.target.closest ? ev.target.closest('[data-add-to-cart]') : null;
    if (!btn) return;
    ev.preventDefault();
    const pid = btn.getAttribute('data-product-id');
    if (!pid) return;
    const card = btn.closest('[data-product-card]');
    let qty = 1;
    const qtyInput = card ? card.querySelector('[data-card-qty], input[type="number"]') : null;
    if (qtyInput) qty = Math.max(1, Math.round(Number(qtyInput.value) || 1));
    setBtnLoading(btn, true);
    try {
      const json = await apiPost(URLS.cartApi, { action: 'add', product_id: pid, qty });
      if (json && json.ok) {
        if (json.cart) renderCart(json.cart);
        showToast(json.message || 'Ditambahkan ke keranjang.');
        btn.classList.add('is-added');
        window.setTimeout(() => btn.classList.remove('is-added'), 1400);
        openCart();
      } else {
        showToast((json && json.message) || 'Gagal menambahkan ke keranjang.');
      }
    } catch (e) {
      showToast('Koneksi terputus. Coba lagi.');
    } finally {
      setBtnLoading(btn, false);
    }
  });

  /* ----------------------------------------------------------------------
     Wishlist (localStorage)
     ---------------------------------------------------------------------- */
  const WISHLIST_KEY = 'zen_coffee_wishlist_v1';
  const readWishlist = () => {
    try {
      const raw = JSON.parse(window.localStorage.getItem(WISHLIST_KEY) || '[]');
      return Array.isArray(raw) ? raw.map(String) : [];
    } catch (e) {
      return [];
    }
  };
  let wishlist = readWishlist();

  const syncWishlist = () => {
    $$('[data-wishlist]').forEach((btn) => {
      const id = String(btn.getAttribute('data-wishlist'));
      const active = wishlist.includes(id);
      btn.classList.toggle('is-active', active);
      btn.setAttribute('aria-pressed', String(active));
      btn.setAttribute('aria-label', (active ? 'Hapus ' : 'Tambah ') + (btn.getAttribute('data-wishlist-name') || 'menu ini') + (active ? ' dari wishlist' : ' ke wishlist'));
    });
    const countEl = $('[data-wishlist-count]');
    if (countEl) countEl.textContent = String(wishlist.length);
  };

  document.addEventListener('click', (ev) => {
    const btn = ev.target.closest ? ev.target.closest('[data-wishlist]') : null;
    if (!btn) return;
    ev.preventDefault();
    ev.stopPropagation();
    const id = String(btn.getAttribute('data-wishlist'));
    if (wishlist.includes(id)) {
      wishlist = wishlist.filter((x) => x !== id);
      showToast('Dihapus dari wishlist.');
    } else {
      wishlist.push(id);
      showToast((btn.getAttribute('data-wishlist-name') || 'Menu') + ' ditambahkan ke wishlist.');
    }
    try {
      window.localStorage.setItem(WISHLIST_KEY, JSON.stringify(wishlist));
    } catch (e) { /* storage unavailable */ }
    syncWishlist();
  });
  syncWishlist();

  /* ----------------------------------------------------------------------
     Quick-view modal
     ---------------------------------------------------------------------- */
  const quickModal = $('[data-quick-modal]');
  let quickReturnFocus = null;

  if (quickModal) {
    const qImg = $('[data-quick-image]', quickModal);
    const qCat = $('[data-quick-category]', quickModal);
    const qName = $('[data-quick-name]', quickModal);
    const qDesc = $('[data-quick-desc]', quickModal);
    const qPrice = $('[data-quick-price]', quickModal);
    const qStock = $('[data-quick-stock]', quickModal);
    const qAdd = $('[data-quick-add]', quickModal);
    const qLink = $('[data-quick-link]', quickModal);

    const closeQuick = () => {
      quickModal.hidden = true;
      document.body.classList.remove('no-scroll');
      if (quickReturnFocus) quickReturnFocus.focus({ preventScroll: true });
    };
    const openQuick = (btn) => {
      quickReturnFocus = btn;
      const d = btn.dataset;
      if (qImg) { qImg.src = d.image || ''; qImg.alt = d.name || ''; }
      if (qCat) qCat.textContent = d.category || '';
      if (qName) qName.textContent = d.name || '';
      if (qDesc) qDesc.textContent = d.desc || '';
      if (qPrice) qPrice.textContent = d.price || '';
      if (qStock) qStock.textContent = d.stock || '';
      if (qAdd) {
        qAdd.setAttribute('data-quick-id', d.id || '');
        qAdd.disabled = d.stockOk !== '1';
        qAdd.textContent = d.stockOk === '1' ? '+ Tambah ke Keranjang' : 'Stok Habis';
      }
      if (qLink) qLink.href = d.url || '#';
      quickModal.hidden = false;
      document.body.classList.add('no-scroll');
      const closeBtn = quickModal.querySelector('.quick-modal-close');
      if (closeBtn) closeBtn.focus({ preventScroll: true });
    };

    document.addEventListener('click', (ev) => {
      const btn = ev.target.closest ? ev.target.closest('.quick-view-btn') : null;
      if (btn) {
        ev.preventDefault();
        openQuick(btn);
        return;
      }
      if (!quickModal.hidden && ev.target.closest && ev.target.closest('[data-quick-close]')) {
        closeQuick();
      }
    });

    if (qAdd) {
      qAdd.addEventListener('click', async () => {
        const pid = qAdd.getAttribute('data-quick-id');
        if (!pid) return;
        setBtnLoading(qAdd, true);
        try {
          const json = await apiPost(URLS.cartApi, { action: 'add', product_id: pid, qty: 1 });
          if (json && json.ok) {
            if (json.cart) renderCart(json.cart);
            showToast(json.message || 'Ditambahkan ke keranjang.');
            closeQuick();
            openCart();
          } else {
            showToast((json && json.message) || 'Gagal menambahkan ke keranjang.');
          }
        } catch (e) {
          showToast('Koneksi terputus. Coba lagi.');
        } finally {
          setBtnLoading(qAdd, false);
        }
      });
    }

    // Keyboard escape handled by global keydown below (checks quickModal first)
  }

  /* ----------------------------------------------------------------------
     Showcase / catalog filtering + sorting (client-side, AJAX-free instant)
     ---------------------------------------------------------------------- */
  $$('[data-filter-scope]').forEach((scope) => {
    const cards = $$('[data-product-card]', scope);
    const tabs = $$('.filter-tab', scope);
    const searchField = $('[data-showcase-search]', scope);
    const sortSelect = $('[data-sort-select]', scope);
    const emptyEl = $('[data-showcase-empty]', scope);
    const countEl = $('[data-showcase-count]', scope);
    const grid = $('[data-showcase-grid]', scope);
    const wrap = $('[data-showcase-wrap]', scope);

    if (!cards.length) return;

    const initialFilter = (scope.getAttribute('data-initial-filter') || 'all').trim() || 'all';
    const state = {
      filter: initialFilter,
      query: searchField ? searchField.value.trim().toLowerCase() : '',
      sort: sortSelect ? sortSelect.value : 'default',
    };

    const setActiveTab = () => {
      tabs.forEach((tab) => {
        const active = tab.getAttribute('data-filter') === state.filter;
        tab.classList.toggle('is-active', active);
        tab.setAttribute('aria-pressed', String(active));
      });
    };

    const apply = (withLoading) => {
      let visible = 0;
      cards.forEach((card) => {
        const tokens = (card.getAttribute('data-category') || '').split(/\s+/);
        const matchFilter = state.filter === 'all' || tokens.includes(state.filter);
        const hay = ((card.getAttribute('data-name') || '') + ' ' + (card.getAttribute('data-desc') || '') + ' ' + (card.getAttribute('data-category-label') || '')).toLowerCase();
        const matchQuery = state.query === '' || hay.includes(state.query);
        const show = matchFilter && matchQuery;
        card.hidden = !show;
        if (show) visible += 1;
      });

      if (emptyEl) emptyEl.hidden = visible !== 0;
      if (countEl) countEl.textContent = visible + ' menu ditemukan';
      if (grid) {
        const sorted = cards.slice().sort((a, b) => {
          const num = (el, attr) => Number(el.getAttribute(attr) || 0);
          switch (state.sort) {
            case 'price-asc': return num(a, 'data-price') - num(b, 'data-price');
            case 'price-desc': return num(b, 'data-price') - num(a, 'data-price');
            case 'newest': return num(b, 'data-id') - num(a, 'data-id');
            case 'bestseller': return num(b, 'data-bestseller') - num(a, 'data-bestseller') || num(b, 'data-sold') - num(a, 'data-sold');
            default: return num(a, 'data-order') - num(b, 'data-order') || num(a, 'data-id') - num(b, 'data-id');
          }
        });
        sorted.forEach((card) => grid.appendChild(card));
        // Keep empty state after grid cards if inside same grid wrapper
      }
    };

    const runApply = (withLoading) => {
      if (withLoading && wrap && !prefersReduced) {
        wrap.classList.add('is-loading');
        window.setTimeout(() => {
          apply();
          wrap.classList.remove('is-loading');
        }, 140);
      } else {
        apply();
      }
    };

    tabs.forEach((tab) => {
      tab.addEventListener('click', () => {
        state.filter = tab.getAttribute('data-filter') || 'all';
        setActiveTab();
        runApply(true);
      });
    });

    if (searchField) {
      let debounce = null;
      searchField.addEventListener('input', () => {
        if (debounce) window.clearTimeout(debounce);
        debounce = window.setTimeout(() => {
          state.query = searchField.value.trim().toLowerCase();
          apply();
        }, 140);
      });
      searchField.closest('form')?.addEventListener('submit', (ev) => {
        ev.preventDefault();
        state.query = searchField.value.trim().toLowerCase();
        apply();
      });
    }

    if (sortSelect) {
      sortSelect.addEventListener('change', () => {
        state.sort = sortSelect.value;
        runApply(true);
      });
    }

    setActiveTab();
    apply();
  });

  /* ----------------------------------------------------------------------
     Newsletter form
     ---------------------------------------------------------------------- */
  $$('[data-newsletter-form]').forEach((form) => {
    const input = $('[data-newsletter-email]', form);
    const msg = $('[data-newsletter-msg]', form);
    const btn = form.querySelector('button[type="submit"]');
    const btnText = $('[data-newsletter-btn-text]', form);

    const setMsg = (text, type) => {
      if (!msg) return;
      msg.textContent = text;
      msg.classList.remove('is-success', 'is-error');
      if (type) msg.classList.add(type);
    };

    if (input) {
      input.addEventListener('input', () => {
        if (msg && msg.classList.contains('is-error')) setMsg('', null);
      });
    }

    form.addEventListener('submit', async (ev) => {
      ev.preventDefault();
      const email = input ? input.value.trim() : '';
      const valid = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email);
      if (!valid) {
        setMsg('Masukkan alamat email yang valid, contoh: nama@email.com.', 'is-error');
        if (input) input.focus();
        return;
      }
      if (btn) { btn.classList.add('is-loading'); btn.disabled = true; }
      if (btnText) btnText.textContent = 'Memproses…';
      try {
        const json = await apiPost(URLS.newsletterApi, { email });
        if (json && json.ok) {
          setMsg(json.message || 'Berhasil berlangganan!', 'is-success');
          form.reset();
          showToast(json.message || 'Berhasil berlangganan!');
        } else {
          setMsg((json && json.message) || 'Pendaftaran gagal. Coba lagi.', 'is-error');
        }
      } catch (e) {
        setMsg('Koneksi terputus. Periksa internetmu lalu coba lagi.', 'is-error');
      } finally {
        if (btn) { btn.classList.remove('is-loading'); btn.disabled = false; }
        if (btnText) btnText.textContent = 'Langganan';
      }
    });
  });

  /* ----------------------------------------------------------------------
     Order tracking (public API, no personal data)
     ---------------------------------------------------------------------- */
  const renderTrackResult = (order) => {
    const stage = Number(order.stage) || 0;
    const cancelled = Boolean(order.cancelled);
    const steps = ['Diterima', 'Dibayar', 'Diracik', 'Siap'];
    const nodes = steps.map((label, i) => {
      const idx = i + 1;
      let cls = '';
      if (cancelled) {
        cls = idx === 1 ? 'is-cancelled' : '';
      } else if (stage >= 4) {
        cls = 'is-done';
      } else if (idx <= stage) {
        cls = 'is-done';
      } else if (idx === stage + 1) {
        cls = 'is-current';
      }
      return `<div class="timeline-node ${cls}">
        <span class="timeline-dot">${cancelled && idx === 1 ? '×' : idx}</span>
        <strong>${label}</strong>
      </div>`;
    }).join('');

    const itemsHtml = (order.items || []).map((it) => `
      <div class="track-item">
        <img src="${escapeHtml(it.gambar)}" alt="" width="44" height="44" loading="lazy">
        <div class="track-item-info">
          <strong>${escapeHtml(it.nama)} × ${Number(it.qty) || 1}</strong>
          <span>${escapeHtml([].concat(it.options || [], it.toppings || []).filter(Boolean).join(' · '))}</span>
        </div>
        <strong class="tabular-nums">${escapeHtml(it.subtotal_formatted)}</strong>
      </div>`).join('');

    return `
      <div class="track-result-head">
        <span class="track-result-code tabular-nums">${escapeHtml(order.kode_pesanan)}</span>
        <span class="badge badge-yellow">${escapeHtml(order.status_label)}</span>
      </div>
      <div class="timeline-track" aria-label="Progres pesanan">${nodes}</div>
      <div class="track-meta">
        <div class="track-meta-item"><span>Layanan</span><strong>${escapeHtml(order.order_type_label)}</strong></div>
        <div class="track-meta-item"><span>Pembayaran</span><strong>${escapeHtml(order.payment_label)}</strong></div>
        <div class="track-meta-item"><span>Total</span><strong class="tabular-nums">${escapeHtml(order.total_formatted)}</strong></div>
        <div class="track-meta-item"><span>Dibuat</span><strong>${escapeHtml(order.created_at)}</strong></div>
        ${order.promo_code ? `<div class="track-meta-item"><span>Promo</span><strong>${escapeHtml(order.promo_code)}${order.discount_formatted ? ' (−' + escapeHtml(order.discount_formatted) + ')' : ''}</strong></div>` : ''}
        <div class="track-meta-item"><span>Diperbarui</span><strong>${escapeHtml(order.updated_at)}</strong></div>
      </div>
      ${itemsHtml ? `<div class="track-items">${itemsHtml}</div>` : ''}
      <div class="track-result-foot">
        <span class="track-empty">Data langsung dari sistem pesanan ZEN COFFEE.</span>
        <a class="btn btn-sm btn-pill" href="${escapeHtml(order.track_url || URLS.track || '#')}">Buka Halaman Lacak</a>
      </div>`;
  };

  $$('[data-track-form]').forEach((form) => {
    const scope = form.closest('[data-track-wrap]') || form.parentElement;
    const input = form.querySelector('input[name="kode"]');
    const resultEl = scope ? scope.querySelector('[data-track-result]') : null;
    const btn = form.querySelector('button[type="submit"]');

    form.addEventListener('submit', async (ev) => {
      ev.preventDefault();
      const kode = input ? input.value.trim().toUpperCase() : '';
      if (!kode) {
        if (resultEl) resultEl.innerHTML = '<p class="track-error">Masukkan kode pesanan terlebih dahulu, contoh: ZEN-20261215-AE79BE.</p>';
        if (input) input.focus();
        return;
      }
      if (btn) btn.classList.add('is-loading');
      if (resultEl) resultEl.innerHTML = '<p class="track-empty">Mencari status pesanan…</p>';
      try {
        const json = await apiGet(URLS.trackApi, { kode });
        if (!resultEl) return;
        if (json && json.ok && json.order) {
          resultEl.innerHTML = renderTrackResult(json.order);
        } else {
          resultEl.innerHTML = `<p class="track-error">${escapeHtml((json && json.message) || 'Kode pesanan tidak ditemukan.')}</p>`;
        }
      } catch (e) {
        if (resultEl) resultEl.innerHTML = '<p class="track-error">Koneksi terputus. Coba lagi beberapa saat.</p>';
      } finally {
        if (btn) btn.classList.remove('is-loading');
      }
    });
  });

  /* ----------------------------------------------------------------------
     Checkout: totals, order type + promo code
     ---------------------------------------------------------------------- */
  const checkoutForm = $('[data-checkout-form]');
  if (checkoutForm) {
    const deliveryFee = Number(checkoutForm.getAttribute('data-delivery-fee') || 0);
    const subtotalVal = Number(checkoutForm.getAttribute('data-subtotal') || 0);
    const addressWrap = $('[data-delivery-address-wrap]');
    const addressInput = document.getElementById('co-alamat');
    const feeDisplay = $('[data-fee-display]');
    const grandDisplay = $('[data-grand-display]');
    const discountRow = $('[data-discount-row]');
    const discountDisplay = $('[data-discount-display]');
    const promoHidden = $('[data-promo-code-input]');

    const promoState = { code: '', discount: 0 };

    const recalcCheckout = () => {
      const checked = checkoutForm.querySelector('input[name="order_type"]:checked');
      const mode = checked ? checked.value : 'take_away';
      const isDelivery = mode === 'delivery';
      if (addressWrap) addressWrap.style.display = isDelivery ? 'flex' : 'none';
      if (addressInput) addressInput.required = isDelivery;
      const activeFee = isDelivery ? deliveryFee : 0;
      const grand = Math.max(0, subtotalVal - promoState.discount + activeFee);
      if (feeDisplay) feeDisplay.textContent = formatRp(activeFee);
      if (grandDisplay) grandDisplay.textContent = formatRp(grand);
    };

    checkoutForm.querySelectorAll('input[name="order_type"]').forEach((radio) => {
      radio.addEventListener('change', recalcCheckout);
    });

    const promoInput = $('[data-promo-input]');
    const promoMsg = $('[data-promo-msg]');
    const promoBtn = $('[data-promo-apply]');

    const setPromoMsg = (text, type) => {
      if (!promoMsg) return;
      promoMsg.textContent = text || '';
      promoMsg.classList.remove('is-success', 'is-error');
      if (type) promoMsg.classList.add(type);
    };

    const applyPromoState = (code, discount) => {
      promoState.code = code || '';
      promoState.discount = Number(discount) || 0;
      if (promoHidden) promoHidden.value = promoState.code;
      if (discountRow) discountRow.hidden = promoState.discount <= 0;
      if (discountDisplay) discountDisplay.textContent = '−' + formatRp(promoState.discount);
      const discountCode = $('[data-discount-code]');
      if (discountCode) discountCode.textContent = promoState.code;
      recalcCheckout();
    };

    // Restore a promo that the server already validated (e.g. after a validation error re-render).
    const serverCode = (checkoutForm.getAttribute('data-applied-code') || '').trim().toUpperCase();
    const serverDiscount = Number(checkoutForm.getAttribute('data-applied-discount') || 0);
    if (serverCode && serverDiscount > 0) {
      if (promoInput && !promoInput.value) promoInput.value = serverCode;
      applyPromoState(serverCode, serverDiscount);
    }

    const applyPromo = async () => {
      if (!promoInput) return;
      const code = promoInput.value.trim().toUpperCase();
      if (!code) {
        applyPromoState('', 0);
        setPromoMsg('Masukkan kode promo terlebih dahulu.', 'is-error');
        promoInput.focus();
        return;
      }
      if (promoBtn) { promoBtn.classList.add('is-loading'); promoBtn.disabled = true; }
      try {
        const json = await apiPost(URLS.promoApi, { code, subtotal: subtotalVal });
        if (json && json.ok) {
          promoInput.value = json.code || code;
          applyPromoState(json.code || code, json.discount);
          setPromoMsg(json.message || 'Promo diterapkan.', 'is-success');
          showToast(json.message || 'Promo diterapkan.');
        } else {
          applyPromoState('', 0);
          setPromoMsg((json && json.message) || 'Kode promo tidak valid.', 'is-error');
        }
      } catch (e) {
        setPromoMsg('Koneksi terputus. Coba lagi.', 'is-error');
      } finally {
        if (promoBtn) { promoBtn.classList.remove('is-loading'); promoBtn.disabled = false; }
      }
    };

    if (promoInput) {
      promoInput.addEventListener('input', () => {
        const typed = promoInput.value.trim().toUpperCase();
        if (promoState.code && typed !== promoState.code) {
          applyPromoState('', 0);
          setPromoMsg('Kode berubah — tekan Terapkan untuk memeriksa ulang promo.', null);
        }
        if (typed === '' && !promoState.code) {
          setPromoMsg('', null);
        }
      });
      promoInput.addEventListener('keydown', (ev) => {
        if (ev.key === 'Enter') {
          ev.preventDefault();
          applyPromo();
        }
      });
    }
    if (promoBtn) {
      promoBtn.addEventListener('click', (ev) => {
        ev.preventDefault();
        applyPromo();
      });
    }

    recalcCheckout();
  }

  /* ----------------------------------------------------------------------
     Product detail live price + selectable chips
     ---------------------------------------------------------------------- */
  const syncSelections = () => {
    $$('.option-chip, .order-type-card, .pay-method-row').forEach((labelEl) => {
      const inp = labelEl.querySelector('input[type="radio"], input[type="checkbox"]');
      if (inp) labelEl.classList.toggle('is-selected', inp.checked);
    });
  };
  syncSelections();
  document.addEventListener('change', (ev) => {
    if (ev.target && ev.target.closest && ev.target.closest('.option-chip, .order-type-card, .pay-method-row')) {
      syncSelections();
    }
  });

  const customForm = $('[data-product-custom-form]');
  if (customForm) {
    const basePrice = Number(customForm.getAttribute('data-base-price') || 0);
    const liveTotalEl = $('[data-live-total]');
    const qtyEl = customForm.querySelector('input[name="qty"]');
    let firstCalc = true;

    const updateLivePrice = () => {
      let extra = 0;
      customForm.querySelectorAll('input[type="radio"]:checked, input[type="checkbox"]:checked').forEach((inp) => {
        extra += Number(inp.getAttribute('data-extra-price') || 0);
      });
      const qty = Math.max(1, Number((qtyEl && qtyEl.value) || 1));
      const total = (basePrice + extra) * qty;
      if (liveTotalEl) {
        liveTotalEl.textContent = formatRp(total);
        if (!firstCalc && !prefersReduced) {
          liveTotalEl.classList.remove('is-bumped');
          void liveTotalEl.offsetWidth;
          liveTotalEl.classList.add('is-bumped');
          window.setTimeout(() => liveTotalEl.classList.remove('is-bumped'), 220);
        }
      }
      firstCalc = false;
    };

    customForm.addEventListener('change', updateLivePrice);
    if (qtyEl) qtyEl.addEventListener('input', updateLivePrice);
    if (qtyEl) {
      qtyEl.addEventListener('blur', () => {
        const max = Number(qtyEl.getAttribute('max') || 999);
        qtyEl.value = String(Math.max(1, Math.min(max, Math.round(Number(qtyEl.value) || 1))));
        updateLivePrice();
      });
    }
    updateLivePrice();
  }

  /* ----------------------------------------------------------------------
     Product image zoom (hover magnifier + click/keyboard toggle)
     ---------------------------------------------------------------------- */
  $$('[data-zoom-frame]').forEach((frame) => {
    const chipText = frame.querySelector('[data-zoom-chip-text]');
    const canHover = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
    let locked = false;

    const setOrigin = (clientX, clientY) => {
      const r = frame.getBoundingClientRect();
      if (!r.width || !r.height) return;
      const x = Math.min(100, Math.max(0, ((clientX - r.left) / r.width) * 100));
      const y = Math.min(100, Math.max(0, ((clientY - r.top) / r.height) * 100));
      frame.style.setProperty('--zoom-x', x.toFixed(1) + '%');
      frame.style.setProperty('--zoom-y', y.toFixed(1) + '%');
    };

    const applyZoomState = () => {
      frame.classList.toggle('is-zoomed', locked);
      frame.setAttribute('aria-pressed', String(locked));
      if (chipText) chipText.textContent = locked ? 'Klik untuk menutup' : 'Klik untuk perbesar';
    };

    const toggleZoom = (ev) => {
      if (locked) {
        locked = false;
        applyZoomState();
        return;
      }
      const wasHoverZoomed = frame.classList.contains('is-zoomed');
      if (!wasHoverZoomed) {
        if (ev && typeof ev.clientX === 'number' && ev.detail > 0) {
          setOrigin(ev.clientX, ev.clientY);
        } else {
          frame.style.setProperty('--zoom-x', '50%');
          frame.style.setProperty('--zoom-y', '50%');
        }
      }
      locked = true;
      applyZoomState();
    };

    if (canHover) {
      frame.addEventListener('mouseenter', (ev) => {
        if (locked) return;
        setOrigin(ev.clientX, ev.clientY);
        frame.classList.add('is-zoomed');
      });
      frame.addEventListener('mousemove', (ev) => {
        if (!locked) setOrigin(ev.clientX, ev.clientY);
      });
      frame.addEventListener('mouseleave', () => {
        if (!locked) frame.classList.remove('is-zoomed');
      });
    }

    frame.addEventListener('click', (ev) => toggleZoom(ev));
    frame.addEventListener('keydown', (ev) => {
      if (ev.key === 'Enter' || ev.key === ' ') {
        ev.preventDefault();
        toggleZoom(null);
      }
    });
    document.addEventListener('keydown', (ev) => {
      if (ev.key === 'Escape' && locked) {
        locked = false;
        applyZoomState();
      }
    });
  });

  /* ----------------------------------------------------------------------
     Copy-to-clipboard buttons
     ---------------------------------------------------------------------- */
  document.addEventListener('click', async (ev) => {
    const btn = ev.target.closest ? ev.target.closest('[data-copy-text]') : null;
    if (!btn) return;
    ev.preventDefault();
    const value = btn.getAttribute('data-copy-text') || '';
    const label = btn.getAttribute('data-copy-label') || 'Tersalin ke papan klip!';
    try {
      await navigator.clipboard.writeText(value);
      showToast(label);
      btn.classList.add('is-copied');
      window.setTimeout(() => btn.classList.remove('is-copied'), 1400);
    } catch (e) {
      showToast('Kode: ' + value);
    }
  });

  /* ----------------------------------------------------------------------
     Scroll reveal via IntersectionObserver
     ---------------------------------------------------------------------- */
  const revealTargets = Array.from(new Set([
    ...$$('[data-reveal]'),
    ...$$('.panel-box, .stat-card, .about-box, .form-card, .promo-tile, .blog-card, .cta-band'),
  ]));

  if (revealTargets.length > 0 && !prefersReduced && 'IntersectionObserver' in window) {
    document.documentElement.classList.add('zen-anim-ready');
    revealTargets.forEach((el, idx) => {
      if (!el.hasAttribute('data-reveal')) el.setAttribute('data-reveal', '');
      if (!el.style.getPropertyValue('--reveal-delay')) {
        el.style.setProperty('--reveal-delay', `${(idx % 4) * 70}ms`);
      }
    });

    const observer = new IntersectionObserver((entries, obs) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          obs.unobserve(entry.target);
        }
      });
    }, { threshold: 0.06, rootMargin: '0px 0px -20px 0px' });

    revealTargets.forEach((el) => observer.observe(el));
  }

  /* ----------------------------------------------------------------------
     Hero subtle mouse parallax (desktop fine pointers only)
     ---------------------------------------------------------------------- */
  const heroStage = $('.hero-media-col');
  const heroImg = $('.hero-diagonal-photo img');
  if (heroStage && heroImg && !prefersReduced && window.matchMedia('(pointer: fine)').matches && window.innerWidth > 980) {
    let rafId = null;
    let targetX = 0;
    let targetY = 0;
    const applyParallax = () => {
      heroImg.style.transform = `scale(1.06) translate(${targetX.toFixed(1)}px, ${targetY.toFixed(1)}px)`;
      rafId = null;
    };
    heroStage.addEventListener('mousemove', (ev) => {
      const rect = heroStage.getBoundingClientRect();
      const dx = ((ev.clientX - rect.left) / rect.width - 0.5) * 14;
      const dy = ((ev.clientY - rect.top) / rect.height - 0.5) * 14;
      targetX = -dx;
      targetY = -dy;
      if (!rafId) rafId = window.requestAnimationFrame(applyParallax);
    });
    heroStage.addEventListener('mouseleave', () => {
      targetX = 0;
      targetY = 0;
      if (!rafId) rafId = window.requestAnimationFrame(applyParallax);
    });
  }

  /* ----------------------------------------------------------------------
     Admin sidebar drawer + mobile
     ---------------------------------------------------------------------- */
  const adminToggle = $('[data-admin-toggle]');
  const adminSidebar = $('[data-admin-sidebar]');
  if (adminToggle && adminSidebar) {
    adminToggle.addEventListener('click', () => {
      const expanded = adminToggle.getAttribute('aria-expanded') === 'true';
      adminToggle.setAttribute('aria-expanded', String(!expanded));
      adminSidebar.classList.toggle('is-open', !expanded);
    });
  }

  /* ----------------------------------------------------------------------
     Global form confirm + loading state (non-AJAX forms)
     ---------------------------------------------------------------------- */
  $$('form').forEach((form) => {
    if (form.matches('[data-cart-form], [data-newsletter-form], [data-track-form], [data-promo-form]')) return;
    form.addEventListener('submit', (event) => {
      const confirmMsg = form.getAttribute('data-confirm');
      if (confirmMsg && !window.confirm(confirmMsg)) {
        event.preventDefault();
        return;
      }
      if ((form.getAttribute('method') || 'get').toLowerCase() === 'post' || form.classList.contains('nav-search-form')) {
        startRouteBar();
        const submitter = event.submitter || form.querySelector('button[type="submit"]');
        if (submitter && (submitter.classList.contains('btn') || submitter.classList.contains('btn-circle-add'))) {
          submitter.classList.add('is-loading');
        }
      }
    });
  });

  /* ----------------------------------------------------------------------
     Live image preview on admin product form
     ---------------------------------------------------------------------- */
  const fileInput = $('input[type="file"][data-preview-target]');
  if (fileInput) {
    const targetId = fileInput.getAttribute('data-preview-target');
    const previewImg = targetId ? document.getElementById(targetId) : null;
    if (previewImg) {
      fileInput.addEventListener('change', () => {
        const file = fileInput.files && fileInput.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = (e) => {
          if (e.target && typeof e.target.result === 'string') {
            previewImg.src = e.target.result;
          }
        };
        reader.readAsDataURL(file);
      });
    }
  }

  /* ----------------------------------------------------------------------
     Admin area chart tooltips
     ---------------------------------------------------------------------- */
  const chartWrap = $('[data-chart-wrap]');
  const chartTooltip = document.getElementById('zen-chart-tooltip');
  if (chartWrap && chartTooltip) {
    const showPointTip = (dot) => {
      const wrapRect = chartWrap.getBoundingClientRect();
      const dotRect = dot.getBoundingClientRect();
      const date = dot.getAttribute('data-date') || '';
      const rev = dot.getAttribute('data-rev') || 'Rp 0';
      const cnt = dot.getAttribute('data-cnt') || '0';
      chartTooltip.textContent = `${date} • ${rev} (${cnt} pesanan)`;
      const rawLeft = dotRect.left - wrapRect.left + dotRect.width / 2 + chartWrap.scrollLeft;
      const clampedLeft = Math.max(85, Math.min(wrapRect.width - 85, rawLeft));
      chartTooltip.style.left = `${clampedLeft}px`;
      chartTooltip.style.top = `${dotRect.top - wrapRect.top}px`;
      chartTooltip.classList.add('is-visible');
    };
    const hidePointTip = () => chartTooltip.classList.remove('is-visible');
    chartWrap.querySelectorAll('.area-chart-dot').forEach((dot) => {
      dot.addEventListener('mouseenter', () => showPointTip(dot));
      dot.addEventListener('focus', () => showPointTip(dot));
      dot.addEventListener('mouseleave', hidePointTip);
      dot.addEventListener('blur', hidePointTip);
    });
  }

  /* ----------------------------------------------------------------------
     Escape key: close overlays
     ---------------------------------------------------------------------- */
  document.addEventListener('keydown', (ev) => {
    if (ev.key !== 'Escape') return;
    if (quickModal && !quickModal.hidden) {
      quickModal.hidden = true;
      document.body.classList.remove('no-scroll');
      return;
    }
    if (cartDrawer && cartDrawer.classList.contains('is-open')) {
      closeCart();
      return;
    }
    if (searchDrawer && searchDrawer.classList.contains('is-open')) {
      closeSearch();
      return;
    }
    if (navCollapse && navCollapse.classList.contains('is-open')) {
      navCollapse.classList.remove('is-open');
      if (navToggle) navToggle.setAttribute('aria-expanded', 'false');
    }
  });

  // Initial cart badge pop if items exist
  const initialBadge = $('.nav-cart-count');
  if (initialBadge && Number(initialBadge.textContent || 0) > 0 && !prefersReduced) {
    window.setTimeout(() => {
      initialBadge.classList.add('is-pop');
      window.setTimeout(() => initialBadge.classList.remove('is-pop'), 500);
    }, 500);
  }
})();
