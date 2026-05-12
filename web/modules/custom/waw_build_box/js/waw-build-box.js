(function (Drupal, once, drupalSettings) {
  Drupal.behaviors.wawBuildBox = {
    attach(context) {
      once('waw-build-box', '[data-waw-build-box-root]', context).forEach(async (root) => {
        const settings = drupalSettings.wawBuildBox || {};
        const state = {
          currentStep: 0,
          maxReachedStep: 0,
          showErrors: false,
          steps: [],
          categories: [],
          boxes: [],
          products: [],
          selectedCategory: 'All',
          productPage: 1,
          productPageSize: 8,
          selectedBox: null,
          cart: [],
          recipient: 'Someone Special',
          sender: 'From special person',
          giftMessage: 'Sending you something special with love.',
          deliveryDate: '',
          timeSlot: '',
          ageConfirmed: false,
          currency: settings.currency || '$',
          deliveryLeadDays: settings.deliveryLeadDays || 1,
          deliverySlots: settings.deliverySlots || [],
          boxUpgradeAnimation: false,
          boxUpgradeMessage: '',
        };

        let catalog = null;
        try {
          const response = await fetch(settings.catalogEndpoint, {
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' },
          });
          try { catalog = await response.json(); }
          catch (e) { catalog = null; }
          if (!response.ok || !catalog || catalog.status === 'error') {
            throw new Error(catalog?.message || `Catalog request failed (${response.status})`);
          }
        }
        catch (e) {
          const loading = root.querySelector('.waw-build-box-loading');
          if (loading) loading.textContent = e?.message || 'Unable to load catalog.';
          else root.textContent = e?.message || 'Unable to load catalog.';
          return;
        }

        state.steps = catalog.steps || [];
        state.categories = catalog.categories || [];
        state.boxes = catalog.boxes || [];
        state.products = catalog.products || [];
        state.selectedBox = state.boxes[0] || null;
        console.log('[waw-build-box] Catalog loaded:', {
          boxes: state.boxes.length,
          products: state.products.length,
          boxVU: state.boxes.map((b) => ({ name: b.name, vu: b.volume_unit })),
        });
        // Normalise ISO currency codes to their symbols so the UI always
        // shows e.g. "$" instead of "USD".
        const currencySymbolMap = {
          USD: '$', EUR: '€', GBP: '£', JPY: '¥', CAD: 'CA$',
          AUD: 'A$', CHF: 'CHF', CNY: '¥', INR: '₹', BRL: 'R$',
          MXN: 'MX$', KRW: '₩', SGD: 'S$', LBP: 'ل.ل',
        };
        const rawCurrency = catalog.currency || state.currency;
        state.currency = currencySymbolMap[rawCurrency] || rawCurrency;
        // Always prefer delivery settings from the live catalog API so that
        // any change the admin makes in the back-end is immediately reflected
        // without requiring a page-cache purge.
        if (Array.isArray(catalog.deliverySlots) && catalog.deliverySlots.length) {
          state.deliverySlots = catalog.deliverySlots;
        }
        if (catalog.deliveryLeadDays != null) {
          state.deliveryLeadDays = catalog.deliveryLeadDays;
        }
        const filteredProducts = () => {
          if (state.selectedCategory === 'All') return state.products;
          return state.products.filter((item) =>
            Array.isArray(item.categories)
              ? item.categories.some((cat) => cat.name === state.selectedCategory)
              : item.category === state.selectedCategory
          );
        };

        const subtotal = () => state.cart.reduce((sum, item) => sum + Number(item.price || 0), 0) + Number(state.selectedBox ? state.selectedBox.price : 0);
        const total = () => subtotal();
        const hasRestrictedItems = () => [state.selectedBox, ...state.cart].filter(Boolean).some((item) => !!item.is_age_restricted);

        // ── Volume Unit (VU) Spatial Engine ───────────────────────────────
        const getBoxCapacity = (box) => (box && box.volume_unit != null) ? Number(box.volume_unit) : Infinity;
        const getItemVU      = (item) => (item && item.volume_unit != null) ? Number(item.volume_unit) : 0;
        const usedVU         = () => state.cart.reduce((sum, item) => sum + getItemVU(item), 0);
        const boxCapacity    = () => getBoxCapacity(state.selectedBox);
        const vuPercent      = () => {
          const cap = boxCapacity();
          if (!isFinite(cap) || cap === 0) return 0;
          return Math.round((usedVU() / cap) * 100); 
        };

        const findUpgradeBox = (requiredVU) => {
          return [...state.boxes]
            .filter((b) => isFinite(getBoxCapacity(b)) && getBoxCapacity(b) >= requiredVU)
            .sort((a, b) => getBoxCapacity(a) - getBoxCapacity(b))[0] || null;
        };

        // Pending upgrade state — holds { item, upgrade } while the alert is shown
        state.pendingDialog = null;

        const addToCart = (id) => {
          const item = state.products.find((product) => String(product.id) === String(id));
          if (!item) return;
          const newUsed = usedVU() + getItemVU(item);
          const cap = boxCapacity();
          if (isFinite(cap) && newUsed > cap) {
            const upgrade = findUpgradeBox(newUsed);
            if (upgrade && String(upgrade.id) !== String(state.selectedBox?.id)) {
              state.pendingDialog = { type: 'upgrade', item, upgrade };
            } else {
              state.pendingDialog = { type: 'overcapacity', item };
            }
            render();
            return;
          }
          state.cart.push(item);
          render();
        };

        const removeFromCart = (index) => {
          state.cart.splice(index, 1);
          render();
        };

        // ── Validation ──────────────────────────────────────────────────
        const errors = {};

        const todayISO = () => new Date().toISOString().split('T')[0];
        const minDeliveryISO = () => {
          const d = new Date();
          d.setDate(d.getDate() + (state.deliveryLeadDays || 1));
          return d.toISOString().split('T')[0];
        };

        const validateStep = (step) => {
          ['selectedBox', 'cart', 'recipient', 'sender', 'giftMessage', 'deliveryDate', 'ageConfirmed'].forEach((k) => delete errors[k]);
          let valid = true;

          if (step === 0) {
            if (!state.selectedBox) { errors.selectedBox = 'Please select a box to continue.'; valid = false; }
          }
          if (step === 1) {
            if (!state.cart.length) { errors.cart = 'Please add at least one product to your box.'; valid = false; }
            if (vuPercent() > 100) { errors.cart = 'Your box is over capacity. Please remove some items before continuing.'; valid = false; }
          }
          if (step === 2) {
            if (!state.recipient.trim()) { errors.recipient = 'Recipient name is required.'; valid = false; }
            if (!state.sender.trim()) { errors.sender = 'Sender name is required.'; valid = false; }
            if (!state.giftMessage.trim()) { errors.giftMessage = 'Gift message is required.'; valid = false; }
          }
          if (step === 3) {
            if (!state.deliveryDate) {
              errors.deliveryDate = 'Please select a delivery date.'; valid = false;
            } else if (state.deliveryDate < minDeliveryISO()) {
              errors.deliveryDate = `Delivery date must be at least ${state.deliveryLeadDays} day(s) from today.`; valid = false;
            }
            if (hasRestrictedItems() && !state.ageConfirmed) {
              errors.ageConfirmed = 'Age confirmation is required for restricted items.'; valid = false;
            }
          }
          return valid;
        };

        // ── Helpers ─────────────────────────────────────────────────────
        const esc = (value) => String(value ?? '')
          .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
          .replace(/"/g, '&quot;').replace(/'/g, '&#039;');

        // Format a numeric price: always 2 decimal places, no space before symbol.
        const fmt = (amount) => `${esc(state.currency)}${Number(amount).toFixed(2)}`;

        const errMsg = (key) => {
          if (!(state.showErrors && errors[key])) return '';
          // Cart error: full-width red banner matching site style
          if (key === 'cart') {
            return `<div class="waw-cart-error-banner">${esc(errors[key])}</div>`;
          }
          return `<span class="waw-field-error">${esc(errors[key])}</span>`;
        };

        const errClass = (key) =>
          (state.showErrors && errors[key]) ? 'waw-field--error' : '';

        // ── Step renderer ───────────────────────────────────────────────
        const renderStep = () => {

          if (state.currentStep === 0) {
            return `
              <section class="waw-step-section">
                <div class="waw-step-head">
                  <h2>Choose your box</h2>
                  <p>Select the style and size for the gift presentation.</p>
                </div>
                <div class="waw-box-grid">
                  ${state.boxes.length === 0 ? `
                    <div style="grid-column:1/-1;padding:32px;text-align:center;">
                      <p><strong>No boxes configured.</strong></p>
                      <p>Go to <a href="/admin/commerce/config/waw-build-box" target="_blank">Build Box settings</a> and make sure at least one gift_box variation is checked.</p>
                    </div>` : ''}
                  ${state.boxes.map((box) => {
                    const isActive = state.selectedBox && String(state.selectedBox.id) === String(box.id);
                    return `
                    <button class="waw-box-card ${isActive ? 'is-active' : ''}" data-action="select-box" data-box-id="${esc(box.id)}">
                      <div class="waw-box-visual">
                        ${box.image
                          ? `<img src="${esc(box.image)}" alt="${esc(box.name)}" class="waw-box-image">`
                          : `<div class="waw-box-icon">${esc(box.icon)}</div>`}
                      </div>
                      <div class="waw-box-body">
                        <span class="waw-box-price">${fmt(box.price)}</span>
                        <h3>${esc(box.name)}</h3>
                        ${isFinite(getBoxCapacity(box)) ? `<div class="waw-box-vu-cap">Holds up to ${getBoxCapacity(box)} VU</div>` : ''}
                        <div class="waw-box-select-btn">${isActive ? 'Selected' : 'Select'}</div>
                      </div>
                    </button>`;
                  }).join('')}
                </div>
                ${errMsg('selectedBox')}
              </section>`;
          }

          if (state.currentStep === 1) {
            // Skeleton loader while catalog is fetching
            if (state.isProductsLoading) {
              return `
                <section class="waw-step-section">
                  <div class="waw-step-head"><h2>Add products</h2><p>Curate the box with premium items.</p></div>
                  <div class="waw-product-grid waw-product-grid--loading">
                    ${Array.from({length: 8}).map(() => `
                      <article class="waw-product-card waw-product-card--skeleton">
                        <div class="waw-skeleton waw-skeleton--image"></div>
                        <div class="waw-skeleton waw-skeleton--title"></div>
                        <div class="waw-skeleton waw-skeleton--subtitle"></div>
                        <div class="waw-skeleton waw-skeleton--btn"></div>
                      </article>`).join('')}
                  </div>
                </section>`;
            }

            const allVisible = filteredProducts();
            const pageEnd    = state.productPage * state.productPageSize;
            const pageItems  = allVisible.slice(0, pageEnd);
            const hasMore    = pageEnd < allVisible.length;

            const renderCard = (item) => {
              const outOfStock = item.in_stock === false;
              return `
              <article class="waw-product-card${outOfStock ? ' waw-product-card--oos' : ''}">
                <div class="waw-product-image-wrap">
                  ${item.image
                    ? `<img src="${esc(item.image)}" alt="${esc(item.name)}" class="waw-product-image" loading="lazy">`
                    : `<div class="waw-product-icon-fallback">${esc(item.icon)}</div>`}
                </div>
                <div class="waw-product-head">
                  <span>${fmt(item.price)}</span>
                  <div>
                    <h3>${esc(item.name)}${item.is_age_restricted ? ' · 18+' : ''}</h3>
                  </div>
                  ${getItemVU(item) > 0 ? `<div class="waw-product-vu-hint">${getItemVU(item)} VU</div>` : ''}
                </div>
                ${item.url ? `<a class="waw-view-details" href="${esc(item.url)}" target="_blank" rel="noopener">View details</a>` : ''}
                <button class="waw-button waw-button--primary" data-action="add-product" data-product-id="${esc(item.id)}"${outOfStock ? ' disabled aria-disabled="true"' : ''}>
                  ${outOfStock ? 'Out of Stock' : 'ADD TO CART'}
                </button>
              </article>`;};

            return `
              <section class="waw-step-section">
                <div class="waw-step-head">
                  <h2>Add products</h2>
                  <p>Curate the box with premium items.</p>
                </div>
                ${errMsg('cart')}
                <div class="waw-filter-row">
                  ${state.categories.map((cat) => `
                    <button class="waw-pill ${state.selectedCategory === cat ? 'is-active' : ''}"
                            data-action="select-category" data-category="${esc(cat)}">${esc(cat)}</button>
                  `).join('')}
                </div>
                <div class="waw-product-grid" data-waw-product-grid>
                  ${pageItems.map(renderCard).join('')}
                  ${hasMore
                    ? `<div class="waw-infinite-sentinel" data-waw-sentinel></div>
                       <div class="waw-infinite-loading" data-waw-loading-more>
                         <span class="waw-spinner"></span> Loading more…
                       </div>`
                    : (allVisible.length === 0
                        ? `<p class="waw-empty-note" style="grid-column:1/-1">No products found.</p>`
                        : `<p class="waw-all-loaded" data-waw-all-loaded>All ${allVisible.length} products shown</p>`)}
                </div>
              </section>`;
          }

          if (state.currentStep === 2) {
            return `
              <section class="waw-step-section">
                <div class="waw-step-head">
                  <h2>Personalize</h2>
                  <p>Add emotion to the gifting experience.</p>
                </div>
                <div class="waw-form-grid">
                  <div class="waw-form-stack">
                    <label class="${errClass('recipient')}">
                      <span>Recipient name <span class="waw-required">*</span></span>
                      <input type="text" data-bind="recipient" value="${esc(state.recipient)}" required>
                      ${errMsg('recipient')}
                    </label>
                    <label class="${errClass('sender')}">
                      <span>From <span class="waw-required">*</span></span>
                      <input type="text" data-bind="sender" value="${esc(state.sender)}" required>
                      ${errMsg('sender')}
                    </label>
                    <label class="${errClass('giftMessage')}">
                      <span>Gift message <span class="waw-required">*</span></span>
                      <textarea data-bind="giftMessage" required>${esc(state.giftMessage)}</textarea>
                      ${errMsg('giftMessage')}
                    </label>
                  </div>
                  <div class="waw-side-stack">
                    <div class="waw-card-preview">
                      <p>To ${esc(state.recipient)},</p>
                      <div>${esc(state.giftMessage)}</div>
                      <p>Love, ${esc(state.sender)}</p>
                    </div>
                  </div>
                </div>
              </section>`;
          }

          if (state.currentStep === 3) {
            return `
              <section class="waw-step-section">
                <div class="waw-step-head">
                  <h2>Delivery details</h2>
                  <p>Schedule the surprise and confirm the delivery experience.</p>
                </div>
                <div class="waw-form-grid">
                  <div class="waw-form-stack">
                    <label class="${errClass('deliveryDate')}">
                      <span>Delivery date <span class="waw-required">*</span></span>
                      <input type="date" data-bind="deliveryDate" value="${esc(state.deliveryDate)}" min="${minDeliveryISO()}" required>
                      ${errMsg('deliveryDate')}
                    </label>
                    <div>
                      <span class="waw-field-label">Time slot</span>
                      <div class="waw-slot-grid">
                        ${state.deliverySlots.map((slot) => `
                          <button class="waw-slot ${state.timeSlot === slot ? 'is-active' : ''}" data-action="select-slot" data-slot="${esc(slot)}">${esc(slot)}</button>
                        `).join('')}
                      </div>
                    </div>
                    ${hasRestrictedItems() ? `
                      <label class="waw-toggle ${errClass('ageConfirmed')}">
                        <span><strong>Age confirmation</strong><small>Required for alcohol or cigar items</small></span>
                        <input type="checkbox" data-bind-check="ageConfirmed" ${state.ageConfirmed ? 'checked' : ''}>
                      </label>
                      ${errMsg('ageConfirmed')}
                    ` : ''}
                  </div>

                </div>
              </section>`;
          }

          return `
            <section class="waw-step-section">
              <div class="waw-step-head">
                <h2>Review your gift</h2>
                <p>Final premium review before checkout.</p>
              </div>

              <div class="waw-giftbox-section">
                <div class="waw-giftbox-section-header">
                  <span class="waw-giftbox-badge">🎁 Gift Box</span>
                  <strong>${esc(state.selectedBox?.name || '')}</strong>
                  <span class="waw-giftbox-section-price">${fmt(state.selectedBox?.price || 0)}</span>
                </div>
                <div class="waw-giftbox-items-row">
                  ${state.cart.length ? state.cart.map((item, index) => `
                    <div class="waw-giftbox-item-card">
                      <div class="waw-giftbox-item-img-wrap">
                        ${item.image
                          ? `<img src="${esc(item.image)}" alt="${esc(item.name)}" class="waw-giftbox-item-img">`
                          : `<span class="waw-giftbox-item-icon">${esc(item.icon)}</span>`}
                      </div>
                      <div class="waw-giftbox-item-meta">
                        <span class="waw-giftbox-item-name">${esc(item.name)}</span>
                        <span class="waw-giftbox-item-price">${fmt(item.price)}</span>
                      </div>
                    </div>
                  `).join('') : '<p class="waw-empty-note">No items added.</p>'}
                </div>
              </div>

              <div class="waw-review-grid">
                <div class="waw-review-card">
                  <div><small>Message</small><p>${esc(state.giftMessage)}</p></div>
                  <div><small>Delivery</small><p>${esc(state.deliveryDate)} · ${esc(state.timeSlot)}</p></div>
                </div>
                <div class="waw-checkout-card">
                  <div class="waw-checkout-total-row">
                    <small>Total</small>
                    <strong>${fmt(total())}</strong>
                  </div>
                </div>
              </div>
            </section>`;
        };

        // ── Render ───────────────────────────────────────────────────────
        const render = () => {
          // Keep errors in sync on every render so errMsg/errClass are accurate
          validateStep(state.currentStep);

          root.innerHTML = `
            ${(state.boxUpgradeAnimation || state.boxUpgradeMessage) ? `
            <div class="waw-vu-toast ${state.boxUpgradeAnimation ? 'waw-vu-toast--upgrade' : 'waw-vu-toast--warn'}">
              <span class="waw-vu-toast-icon">${state.boxUpgradeAnimation ? '⬆' : '⚠'}</span>
              ${esc(state.boxUpgradeMessage)}
            </div>` : ''}

            ${state.pendingDialog ? `
            <div class="waw-upgrade-overlay" role="dialog" aria-modal="true" aria-labelledby="waw-upgrade-title">
              <div class="waw-upgrade-dialog">
                <div class="waw-upgrade-dialog-icon">${state.pendingDialog.type === 'overcapacity' ? '⚠️' : '📦'}</div>
                <h3 id="waw-upgrade-title">${state.pendingDialog.type === 'overcapacity' ? 'Box is full' : 'Box capacity exceeded'}</h3>
                <p>
                  Adding <strong>${esc(state.pendingDialog.item.name)}</strong> would exceed your current box capacity
                  (${usedVU() + getItemVU(state.pendingDialog.item)} VU needed, ${boxCapacity()} VU available).
                </p>
                ${state.pendingDialog.type === 'upgrade' ? `
                <p class="waw-upgrade-suggestion">
                  Upgrade to <strong>${esc(state.pendingDialog.upgrade.name)}</strong>
                  (${esc(String(getBoxCapacity(state.pendingDialog.upgrade)))} VU) to fit this item.
                </p>
                <div class="waw-upgrade-dialog-actions">
                  <button class="waw-button waw-button--primary" data-action="confirm-upgrade">
                    ⬆ Upgrade box &amp; add item
                  </button>
                  <button class="waw-button waw-button--ghost" data-action="cancel-upgrade">
                    Cancel
                  </button>
                </div>` : `
                <p class="waw-upgrade-suggestion" style="background:#fff7ed;border-color:#fed7aa;color:#9a3412 !important;">
                  No larger box is available. Please remove some items from your box to make space.
                </p>
                <div class="waw-upgrade-dialog-actions">
                  <button class="waw-button waw-button--ghost" data-action="cancel-upgrade">
                    OK, I'll remove items
                  </button>
                </div>`}
              </div>
            </div>` : ''}

            <div class="waw-build-box-layout">
              <div class="waw-main-panel">
                <div class="waw-header">
                  <div class="waw-step-nav">
                    ${state.steps.map((step, index) => `
                      <button class="waw-step-pill ${state.currentStep === index ? 'is-active' : ''} ${index > state.maxReachedStep ? 'is-disabled' : ''}" data-action="goto-step" data-step="${index}" ${index > state.maxReachedStep ? 'disabled' : ''}>${index + 1}. ${esc(step)}</button>
                    `).join('')}
                  </div>
                </div>

                <div class="waw-content-card">
                  <div class="waw-footer-nav waw-footer-nav--top">
                    <div class="waw-footer-left">
                      ${state.currentStep > 0 ? `
                        <button class="waw-button waw-button--ghost waw-button--back-top" data-action="prev-step">← Back</button>
                      ` : '<span></span>'}
                    </div>
                    <div class="waw-footer-center">
                      <span>Step ${state.currentStep + 1} of ${state.steps.length}</span>
                    </div>
                    <div class="waw-footer-right">
                      ${state.currentStep < state.steps.length - 1 ? `
                        <button class="waw-button waw-button--primary" data-action="next-step">Continue →</button>
                      ` : ''}
                    </div>
                  </div>
                  ${renderStep()}
                  <div class="waw-footer-nav waw-footer-nav--bottom">
                    <div class="waw-footer-left">
                      ${state.currentStep > 0 ? `
                        <button class="waw-button waw-button--ghost" data-action="prev-step">← Back</button>
                      ` : '<span></span>'}
                    </div>
                    <div class="waw-footer-center">
                      ${state.currentStep === state.steps.length - 1 ? `
                        <button class="waw-button waw-button--checkout waw-button--checkout-center" data-action="proceed-to-checkout">Proceed to Checkout</button>
                      ` : ''}
                    </div>
                    <div class="waw-footer-right">
                      ${state.currentStep < state.steps.length - 1 ? `
                        <button class="waw-button waw-button--primary" data-action="next-step">Continue →</button>
                      ` : ''}
                    </div>
                  </div>
                </div>
              </div>

              <aside class="waw-side-panel">
                <div class="waw-preview-card">
                  <div class="waw-preview-head">
                    <h2>Live Preview</h2>
                    <span>Commerce</span>
                  </div>
                  <div class="waw-preview-box">
                    <div class="waw-preview-inner">
                      ${state.selectedBox?.image ? `
                        <div class="waw-preview-box-img-wrap">
                          <img src="${esc(state.selectedBox.image)}" alt="${esc(state.selectedBox.name)}" class="waw-preview-box-img">
                        </div>` : ''}
                      <div class="waw-preview-meta">
                        <strong>${esc(state.selectedBox?.name || '')}</strong>
                        <span>${esc(state.selectedBox?.size || '')}</span>
                      </div>
                      ${isFinite(boxCapacity()) ? `
                      <div class="waw-vu-bar-wrap">
                        <div class="waw-vu-bar-header">
                          <span class="waw-vu-label">Box Capacity</span>
                          <span class="waw-vu-fraction">${usedVU()} / ${boxCapacity()} VU</span>
                        </div>
                        <div class="waw-vu-track" role="progressbar" aria-valuenow="${vuPercent()}" aria-valuemin="0" aria-valuemax="100">
                          <div class="waw-vu-fill ${vuPercent() >= 100 ? 'waw-vu-fill--full' : vuPercent() >= 80 ? 'waw-vu-fill--warn' : ''}" style="width:${Math.min(100, vuPercent())}%"></div>
                        </div>
                        <div class="waw-vu-ticks">
                          <span>0</span><span>25%</span><span>50%</span><span>75%</span><span>Full</span>
                        </div>
                      </div>` : ''}
                      <div class="waw-preview-grid">
                        ${state.cart.length
                          ? state.cart.slice(0, 6).map((item, index) => `
                            <div class="waw-preview-item">
                              ${item.image
                                ? `<img src="${esc(item.image)}" alt="${esc(item.name)}" class="waw-preview-product-img">`
                                : `<span class="waw-preview-item-icon">${esc(item.icon)}</span>`}
                              <button class="waw-preview-remove" data-action="remove-product" data-index="${index}" title="Remove ${esc(item.name)}">✕</button>
                            </div>`).join('')
                          : '<div class="waw-preview-empty">Add items to fill your box</div>'}
                      </div>
                    </div>
                  </div>
                </div>

                <div class="waw-summary-card">
                  <h3>Your selections</h3>
                  ${state.selectedBox ? `
                    <div class="waw-summary-giftbox-group">
                      <div class="waw-summary-giftbox-header">
                        <span class="waw-summary-giftbox-label">🎁 Gift Box</span>
                        <span class="waw-summary-giftbox-name">${esc(state.selectedBox.name)}</span>
                        <span>${fmt(state.selectedBox.price)}</span>
                      </div>
                      ${state.cart.length ? `
                        <div class="waw-summary-giftbox-items">
                          ${state.cart.map((item, index) => `
                            <div class="waw-summary-row waw-summary-row--boxitem">
                              <div class="waw-summary-item">
                                ${item.image ? `<img src="${esc(item.image)}" alt="${esc(item.name)}" class="waw-summary-item-img">` : `<span>${esc(item.icon)}</span>`}
                                <span class="waw-summary-item-name">${esc(item.name)}</span>
                              </div>
                              <div class="waw-summary-item-right">
                                <span>${fmt(item.price)}</span>
                                <button class="waw-summary-remove" data-action="remove-product" data-index="${index}" title="Remove">✕</button>
                              </div>
                            </div>
                          `).join('')}
                        </div>
                      ` : '<p class="waw-empty-note waw-empty-note--indent">No items added yet</p>'}
                    </div>
                  ` : '<p class="waw-empty-note">No box selected</p>'}
                </div>

                <div class="waw-total-card">
                  <div class="waw-summary-row"><span>Subtotal</span><span>${fmt(subtotal())}</span></div>
                  <div class="waw-summary-row waw-summary-row--total"><span>Total</span><strong>${fmt(total())}</strong></div>
                </div>
              </aside>
            </div>`;

          bindEvents();
        };

        // ── Event binding ────────────────────────────────────────────────
        const bindEvents = () => {
          root.querySelectorAll('[data-action="goto-step"]').forEach((el) => {
            el.addEventListener('click', () => {
              state.showErrors = false;
              state.currentStep = Number(el.dataset.step);
              render();
              root.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
          });

          root.querySelectorAll('[data-action="select-box"]').forEach((el) => {
            el.addEventListener('click', () => {
              state.selectedBox = state.boxes.find((box) => String(box.id) === String(el.dataset.boxId));
              render();
            });
          });

          // ── Upgrade confirmation dialog ──────────────────────────────────
          root.querySelector('[data-action="confirm-upgrade"]')?.addEventListener('click', () => {
            if (!state.pendingDialog) return;
            const { item, upgrade } = state.pendingDialog;
            state.pendingDialog = null;
            state.cart.push(item);
            state.selectedBox = upgrade;
            state.boxUpgradeAnimation = true;
            state.boxUpgradeMessage = `⬆ Box upgraded to "${upgrade.name}" — it fits perfectly!`;
            render();
            setTimeout(() => { state.boxUpgradeAnimation = false; state.boxUpgradeMessage = ''; render(); }, 3500);
          });

          root.querySelector('[data-action="cancel-upgrade"]')?.addEventListener('click', () => {
            state.pendingDialog = null;
            render();
          });

          root.querySelectorAll('[data-action="select-category"]').forEach((el) => {
            el.addEventListener('click', () => {
              state.selectedCategory = el.dataset.category;
              state.productPage = 1;
              render();
            });
          });

          root.querySelectorAll('[data-action="add-product"]').forEach((el) => {
            el.addEventListener('click', () => {
              // Double-guard: disabled attr is set for OOS but programmatic
              // clicks could still fire the handler.
              if (el.disabled || el.getAttribute('aria-disabled') === 'true') return;
              const product = state.products.find(p => String(p.id) === String(el.dataset.productId));
              if (product && product.in_stock === false) return;
              addToCart(el.dataset.productId);
            });
          });

          root.querySelectorAll('[data-action="remove-product"]').forEach((el) => {
            el.addEventListener('click', () => removeFromCart(Number(el.dataset.index)));
          });

          // ── Infinite scroll: observe the sentinel div at the bottom of
          // the product grid. When it enters the viewport we increment the
          // page counter and re-render, appending the next batch of cards.
          const sentinel = root.querySelector('[data-waw-sentinel]');
          if (sentinel) {
            const io = new IntersectionObserver((entries) => {
              if (entries[0].isIntersecting) {
                io.disconnect();
                state.productPage += 1;
                render();
              }
            }, { rootMargin: '200px' });
            io.observe(sentinel);
          }

          root.querySelector('[data-action="quick-add-chocolate"]')?.addEventListener('click', () => {
            const chocolate = state.products.find((product) => product.name === 'Chocolate');
            if (chocolate) { state.cart.push(chocolate); render(); }
          });

          root.querySelectorAll('[data-action="prev-step"]').forEach((el) => {
            el.addEventListener('click', () => {
              state.showErrors = false;
              if (state.currentStep > 0) state.currentStep -= 1;
              render();
              root.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
          });

          root.querySelectorAll('[data-action="next-step"]').forEach((el) => {
            el.addEventListener('click', () => {
              state.showErrors = true;
              const valid = validateStep(state.currentStep);
              if (valid && state.currentStep < state.steps.length - 1) {
                state.showErrors = false;
                state.currentStep += 1;

                if (state.currentStep === 1) {
                  state.isProductsLoading = true;
                  render();

                  setTimeout(() => {
                    state.isProductsLoading = false;
                    render();
                  }, 800);
                }
                if (state.currentStep > state.maxReachedStep) {
                  state.maxReachedStep = state.currentStep;
                }
                render();
                root.scrollIntoView({ behavior: 'smooth', block: 'start' });
              } else {
                render();
              }
            });
          });

          root.querySelectorAll('[data-action="select-slot"]').forEach((el) => {
            el.addEventListener('click', () => {
              state.timeSlot = el.dataset.slot;
              render();
            });
          });

          root.querySelectorAll('[data-bind]').forEach((el) => {
            el.addEventListener('input', (event) => {
              const key = event.target.dataset.bind;
              state[key] = event.target.value;

              // Live-update the preview card without a full re-render so the
              // focused input keeps its cursor position.
              if (['recipient', 'sender', 'giftMessage'].includes(key)) {
                const preview = root.querySelector('.waw-card-preview');
                if (preview) {
                  const recipientEl = preview.querySelector('p:first-child');
                  const messageEl   = preview.querySelector('div');
                  const senderEl    = preview.querySelector('p:last-child');
                  if (recipientEl) recipientEl.textContent = `To ${state.recipient},`;
                  if (messageEl)   messageEl.textContent   = state.giftMessage;
                  if (senderEl)    senderEl.textContent    = `Love, ${state.sender}`;
                }
              }
            });
          });

          root.querySelectorAll('[data-bind-check]').forEach((el) => {
            el.addEventListener('change', (event) => {
              state[event.target.dataset.bindCheck] = event.target.checked;
            });
          });

          const submitToCart = async (el, redirectTo) => {
            if (el.dataset.submitting) return;
            if (!state.selectedBox) { alert('Please select a box before continuing.'); return; }
            if (!state.cart.length) { alert('Please add at least one product to your box.'); return; }
            if (hasRestrictedItems() && !state.ageConfirmed) { alert('Age confirmation is required for restricted items.'); return; }

            const payload = {
              selectedBox: state.selectedBox,
              cart: state.cart,
              recipient: state.recipient,
              sender: state.sender,
              giftMessage: state.giftMessage,
              deliveryDate: state.deliveryDate,
              timeSlot: state.timeSlot,
              ageConfirmed: state.ageConfirmed,
              subtotal: subtotal(),
              total: total(),
            };

            el.dataset.submitting = '1';
            el.disabled = true;
            const originalText = el.textContent;
            el.textContent = 'Adding…';

            let result = null;
            let fallbackText = null;
            try {
              const submitResponse = await fetch(settings.submitEndpoint, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify(payload),
              });
              try { result = await submitResponse.json(); }
              catch (e) {
                try { fallbackText = await submitResponse.text(); } catch (e2) {}
              }
              if (submitResponse.ok && result?.status === 'ok') {
                const url = redirectTo === 'checkout' ? result.checkout_url : result.cart_url;
                if (url) { window.location.href = url; return; }
              }
            } catch (e) {
              fallbackText = e.message;
            }

            delete el.dataset.submitting;
            el.disabled = false;
            el.textContent = originalText;
            alert(result?.message || fallbackText || 'Unable to add to cart.');
          };

          // "Add to Cart" footer button → go to /cart
          root.querySelectorAll('[data-action="submit-order"]').forEach((el) => {
            el.addEventListener('click', () => submitToCart(el, 'cart'));
          });

          // "Proceed to Checkout" review button → go to /checkout/{id}
          root.querySelectorAll('[data-action="proceed-to-checkout"]').forEach((el) => {
            el.addEventListener('click', () => submitToCart(el, 'checkout'));
          });
        };

        render();
      });
    }
  };
})(Drupal, once, drupalSettings);

/**
 * Cart block gift-row quantity lock.
 *
 * Runs on the commerce_cart_block unformatted view.
 * For every div.waw-gift-box-row and div.waw-gift-item-row it:
 *   1. Finds all quantity-related form widgets (number inputs, +/- buttons,
 *      Commerce quantity widget wrappers).
 *   2. Reads the current value from the input (actual qty, e.g. 3).
 *   3. Replaces the widget with a static locked pill showing the real qty.
 *   4. Hides individual "Remove" / "delete-order-item" buttons — removal
 *      is handled by the group-level proxy Remove button in the template.
 */
(function (Drupal, once) {
  /**
   * Cart block gift-row quantity lock.
   *
   * Matches the EXACT HTML structure rendered by the maison theme:
   *
   *   <div class="number-wrapper">
   *     <span class="minus" data-once="global quantity-handlers">-</span>
   *     <input class="number-input" type="number" value="1">
   *     <span class="plus"  data-once="global quantity-handlers">+</span>
   *   </div>
   *
   * CSS alone hides these elements, but the theme's quantity-handlers JS
   * re-binds click events after attach. This behavior therefore also sets
   * inline styles + disabled so even if the CSS is not yet flushed the
   * widgets are inert.
   */
  Drupal.behaviors.wawCartBlockQtyLock = {
    attach(context) {
      once(
        'waw-cart-block-qty-lock',
        '.waw-gift-box-row, .waw-gift-item-row',
        context
      ).forEach((row) => {
        const qtyInput = row.querySelector('input.number-input, input[type="number"]');
        const qty = (qtyInput && parseInt(qtyInput.value, 10) > 0)
          ? parseInt(qtyInput.value, 10)
          : 1;

        // ── 1. Disable any quantity controls for gift rows ────────────────
        row.querySelectorAll(
          '.number-wrapper, .js-form-type-number, .form-type-number, .views-field-edit-quantity, .quantity-price-block .views-field'
        ).forEach((el) => {
          el.style.setProperty('display', 'none', 'important');
        });

        row.querySelectorAll('input.number-input, input[type="number"]').forEach((input) => {
          input.setAttribute('disabled', 'disabled');
          input.setAttribute('readonly', 'readonly');
          input.style.setProperty('display', 'none', 'important');
        });

        row.querySelectorAll('span.minus, span.plus, button.minus, button.plus').forEach((btn) => {
          btn.style.setProperty('display', 'none', 'important');
          btn.style.setProperty('pointer-events', 'none', 'important');
        });

        // Show one read-only qty indicator per row.
        if (!row.querySelector('.waw-qty-locked')) {
          const anchor = row.querySelector('.number-wrapper, .views-field-edit-quantity')
            || row.querySelector('.cart-item-block__left, .cart-item-block__text')
            || row.firstElementChild
            || row;
          const pill = document.createElement('span');
          pill.className = 'waw-qty-locked';
          pill.setAttribute('title', Drupal.t('Quantity cannot be changed for gift items'));
          pill.textContent = qty;
          anchor.parentNode.insertBefore(pill, anchor);
        }

        // ── 2. Hide individual row-level Remove buttons ───────────────────
        // Exact class from live HTML: "delete-order-item button js-form-submit form-submit"
        row.querySelectorAll('input.delete-order-item, button.delete-order-item, a.delete-order-item').forEach((el) => {
          el.style.setProperty('display', 'none', 'important');
          el.setAttribute('disabled', 'disabled');
        });
      });
      // ── refreshCartTotals ──────────────────────────────────────────────
      // After all gift-group items are removed, the order-total summary block
      // (Subtotal / VAT / Total) is rendered outside the cart-items view so
      // Drupal's per-item AJAX does NOT refresh it automatically.
      //
      // This function fetches the current page silently and swaps the fresh
      // totals block HTML into the live DOM, covering the common selectors
      // used by Commerce and popular themes.
      // Check if a parsed (fetched) document has no cart items at all.
      function _cartDocIsEmpty(doc) {
        const hasGiftGroups   = !!doc.querySelector('.waw-cart-block-gift-group');
        const allCartItems    = Array.from(doc.querySelectorAll('.cart-item-block'));
        const hasRegularItems = allCartItems.some((el) => !el.closest('.waw-cart-block-gift-group'));
        const hasNativeRows   = (
          !!doc.querySelector('.cart-block--contents__items .views-row') ||
          !!doc.querySelector('.cart--cart-block .views-row')
        );
        return !hasGiftGroups && !hasRegularItems && !hasNativeRows;
      }

      // Count ONLY the regular (non-gift-group) cart items visible right now.
      // Gift-group rows are .cart-item-block elements too, so we must
      // explicitly exclude anything inside a .waw-cart-block-gift-group.
      function _countLiveRegularItems() {
        return Array.from(document.querySelectorAll('.cart-item-block')).filter(
          (el) => !el.closest('.waw-cart-block-gift-group')
        ).length;
      }

      // refreshCartTotals(delay)
      //   delay — optional ms to wait before fetching, so Drupal's session
      //   has time to commit the last deletion before we read the page.
      //
      // Redirect logic: use the LIVE DOM item count at call time, not a
      // stale pre-removal snapshot.  By the time this runs, Drupal's own
      // AJAX has already removed the item row from the DOM — so
      // _countLiveRegularItems() returns the true post-removal count.
      // If that is 0 AND the server fetch also says empty, the cart is
      // genuinely empty and we redirect.  This avoids the old infinite-
      // retry loop where preRemovalCount=1 was passed forever and the
      // redirect branch was never reached.
      function refreshCartTotals(delay) {
        // Capture the live count RIGHT NOW (after Drupal AJAX updated DOM).
        const liveCountAtCallTime = _countLiveRegularItems();

        // Always fetch /cart, NOT window.location.href.
        // The cart block popup can be open on ANY page (e.g. /shop, /home).
        // Fetching the current page on a non-cart URL returns HTML that does
        // not contain .waw-cart-block-price-summary, causing the subtotal to
        // be hidden. The /cart page always renders the full cart block with
        // freshly calculated totals.
        const cartPageUrl = (typeof drupalSettings !== 'undefined' && drupalSettings.wawBuildBox && drupalSettings.wawBuildBox.cartUrl)
          ? drupalSettings.wawBuildBox.cartUrl
          : '/cart';

        const doFetch = () => {
          fetch(cartPageUrl, {
            method: 'GET',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
          })
            .then((res) => res.text())
            .then((html) => {
              const doc = new DOMParser().parseFromString(html, 'text/html');

              // Selectors covering Commerce core + common themes + waw custom block.
              const totalSelectors = [
                '.waw-cart-block-price-summary',
                '.cart-block--summary',
                '.cart-block__summary',
                '.cart--cart-block .order-total-line',
                '[data-drupal-selector="edit-order-summary"]',
                '.order-total-line',
                '.cart-block--contents__footer',
              ];

              const fetchSaysEmpty = _cartDocIsEmpty(doc);

              // ── Empty-cart redirect ──────────────────────────────────────
              // Redirect only when BOTH the live DOM and the server agree the
              // cart is empty.  Using both guards prevents a redirect when:
              //  • the fetch races a slow session write (server not yet updated), or
              //  • Drupal's AJAX temporarily empties the DOM during a rebuild.
              if (fetchSaysEmpty && liveCountAtCallTime === 0) {
                const shopUrl = (typeof drupalSettings !== 'undefined' && drupalSettings.wawBuildBox && drupalSettings.wawBuildBox.shopUrl)
                  ? drupalSettings.wawBuildBox.shopUrl
                  : '/shop';
                setTimeout(() => { window.location.href = shopUrl; }, 400);
                return;
              }

              // ── Cart has items — update totals block only ────────────────
              // Only swap elements that exist in BOTH the fetched doc and the
              // live DOM.  Do NOT hide live elements when they are absent from
              // the fetched doc — the fetched page structure may differ from
              // the popup structure (e.g. different cart block region/theme).
              totalSelectors.forEach((sel) => {
                const fresh = doc.querySelector(sel);
                const live  = document.querySelector(sel);
                if (fresh && live) {
                  live.innerHTML = fresh.innerHTML;
                }
                // Intentionally no `else` — never hide a live element just
                // because the selector is absent on the fetched /cart page.
              });

              // \u2500\u2500 Checkout page: refresh order summary pane \u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500
              // When the cart block popup is open on a /checkout/* page,
              // the order summary pane is rendered server-side inside the
              // Drupal checkout form and is NOT present in the /cart fetch
              // above. We do a second fetch of the live checkout URL so the
              // prices stay in sync immediately after a cart-block removal.
              if (/\/checkout\//.test(window.location.pathname)) {
                fetch(window.location.href, {
                  method: 'GET',
                  headers: { 'X-Requested-With': 'XMLHttpRequest' },
                  credentials: 'same-origin',
                })
                  .then((r) => r.text())
                  .then((checkoutHtml) => {
                    const checkoutDoc = new DOMParser().parseFromString(checkoutHtml, 'text/html');
                    [
                      '[data-drupal-selector="edit-order-summary"]',
                      '.checkout-pane--order-summary',
                      '.checkout__sidebar',
                      '.layout-region--checkout-secondary',
                      '.waw-checkout-order-summary',
                    ].forEach((sel) => {
                      const fresh = checkoutDoc.querySelector(sel);
                      const live  = document.querySelector(sel);
                      if (fresh && live) { live.innerHTML = fresh.innerHTML; }
                    });
                  })
                  .catch(() => {});
              }
            })
            .catch(() => {
              // Silent fail — worst case the user sees stale totals until
              // they next navigate or refresh the page.
            });
        }; // end doFetch

        if (delay) {
          setTimeout(doFetch, delay);
        } else {
          doFetch();
        }
      }

      // ── Refresh totals after native (non-gift-group) item removal ─────────
      // When a regular cart item's "Remove" button (delete-order-item) is
      // clicked, Drupal's built-in AJAX updates the cart rows but does NOT
      // include the .waw-cart-block-price-summary / .cart-block--summary
      // totals block in its response — so Subtotal/VAT/Total stays stale.
      //
      // We attach ONE document-level delegated listener (guarded by a flag so
      // it is only registered once globally, not once per attach() call).
      // Using document avoids the once()-on-container trap: Drupal replaces
      // the cart block innerHTML on each AJAX remove, which would orphan any
      // listener attached to the container element itself.
      if (!window._wawRegularRemoveListenerAttached) {
        window._wawRegularRemoveListenerAttached = true;

        document.addEventListener('click', function (e) {
          const btn = e.target.closest(
            'input.delete-order-item, button.delete-order-item, a.delete-order-item'
          );
          // Only act on regular (non-gift-group) remove buttons.
          if (!btn || btn.closest('.waw-cart-block-gift-group')) return;

          // Each click sets a pending flag tied to THIS button element.
          // When ajax:success fires we check the flag belongs to the button
          // that is currently being processed, so rapid multi-item removals
          // do not cross-fire and miss the subtotal/checkout refresh.
          //
          // Strategy: use a module-level debounced refresh.
          // Every ajax:success after a delete-order-item click schedules a
          // refreshCartTotals(). If the user clicks Remove on several items
          // in quick succession each ajax:success re-schedules, so we run
          // exactly once after the last AJAX settles — never zero times.
          if (window._wawRemoveRefreshTimer) {
            clearTimeout(window._wawRemoveRefreshTimer);
          }

          // Mark that a removal is pending so the global ajax:success handler
          // below knows to schedule a refresh.
          window._wawPendingRemove = true;

          // Safety fallback — if ajax:success never fires, still refresh.
          const fallback = setTimeout(() => {
            window._wawPendingRemove = false;
            refreshCartTotals();
          }, 5000);
          // Store fallback so a successful ajax:success can cancel it.
          btn._wawFallback = fallback;
        });

        // ONE global ajax:success handler that debounces refreshCartTotals.
        // Fires for every Drupal AJAX completion, but only acts when a remove
        // is pending. Uses a short debounce (80 ms) so rapid sequential
        // removals coalesce into a single refresh call.
        if (!window._wawAjaxSuccessRefreshAttached) {
          window._wawAjaxSuccessRefreshAttached = true;
          document.addEventListener('ajax:success', function () {
            if (!window._wawPendingRemove) return;
            // Reset flag immediately so we don’t double-fire.
            window._wawPendingRemove = false;
            // Debounce: if another ajax:success arrives within 80 ms
            // (e.g. Drupal fires multiple commands), only the last one runs.
            if (window._wawRemoveRefreshTimer) {
              clearTimeout(window._wawRemoveRefreshTimer);
            }
            window._wawRemoveRefreshTimer = setTimeout(() => {
              window._wawRemoveRefreshTimer = null;
              // Re-arm the flag in case more items are still being removed
              // (user clicked several Remove buttons back-to-back).
              refreshCartTotals();
            }, 80);
          });
        }
      }

      once('waw-cart-block-group-remove', '.waw-cart-block-gift-group [data-waw-group-remove]', context)
      .forEach((btn) => {

        btn.addEventListener('click', function (e) {
          e.preventDefault();

          const group = btn.closest('.waw-cart-block-gift-group');
          if (!group) return;

          const groupId = group.dataset.wawGroupId;

          const removeButtons = group.querySelectorAll(
            'input.delete-order-item,' +
            'button.delete-order-item,' +
            'input[name*="[remove_button]"],' +
            'button[name*="[remove_button]"],' +
            '.form-submit[value*="Remove"],' +
            'input[value*="Remove"]'
          );

          if (!removeButtons.length) return;

          btn.disabled = true;
          btn.textContent = 'Removing...';

          // ── Helper: scrub the group element from the live DOM. ──────────
          // Called both from MutationObserver and the fallback timeout so
          // we only need one place to add the fade-out animation.
          const scrubGroup = () => {
            // Re-query by data attribute so we handle both the original
            // element AND any replacement injected by Drupal AJAX.
            const selector = groupId
              ? `[data-waw-group-id="${CSS.escape(groupId)}"]`
              : null;
            const targets = selector
              ? [...document.querySelectorAll(selector)]
              : (group.isConnected ? [group] : []);

            targets.forEach((el) => {
              el.style.transition = 'opacity 0.3s ease';
              el.style.opacity = '0';
              setTimeout(() => el.remove(), 320);
            });
          };

          // ── MutationObserver: watch the cart wrapper for AJAX rebuilds. ─
          // Drupal's AJAX cart commands replace innerHTML of the cart block.
          // Once that swap lands we check whether our group is gone (backend
          // removed everything) and remove any leftover wrapper ourselves.
          const cartWrapper =
            group.closest('.cart-block--contents__items') ||
            group.closest('[data-drupal-ajax-container]') ||
            group.closest('.views-element-container') ||
            group.parentElement;

          let observer = null;
          let settled = false;

          const onSettled = () => {
            if (settled) return;
            settled = true;
            if (observer) { observer.disconnect(); observer = null; }
            scrubGroup();
            // After all gift group items are removed we always call
            // refreshCartTotals() so:
            //  1. The subtotal/VAT/Total in the cart block is correct when
            //     2+ other items remain (Drupal AJAX only removes gift rows
            //     and does NOT rebuild .waw-cart-block-price-summary in that
            //     case, leaving it stale).
            //  2. The checkout page order summary is updated simultaneously
            //     (refreshCartTotals does a second fetch of the checkout URL
            //     when window.location.pathname contains /checkout/).
            //
            // Empty-cart redirect is handled inside refreshCartTotals itself.
            refreshCartTotals();
          };

          if (cartWrapper) {
            observer = new MutationObserver(() => {
              // The AJAX response has touched the cart wrapper.
              // Give it one microtask to finish writing, then clean up.
              Promise.resolve().then(onSettled);
            });
            observer.observe(cartWrapper, { childList: true, subtree: true });
          }

          // ── Trigger hidden remove buttons one-at-a-time. ────────────────
          // Clicking them all at once (or with staggered timeouts) causes
          // "An error occurred" because each Drupal AJAX remove refreshes
          // the cart block HTML — invalidating the form_build_id baked into
          // every subsequent button's form. We must wait for each AJAX
          // response to finish before firing the next click.
          //
          // Strategy: after each click we listen for Drupal's ajax:success
          // event (fired on document by drupal.ajax when any AJAX command
          // completes). On success we re-query the next remove button from
          // the live DOM using the group data-attribute, so we always have
          // a fresh reference with a valid form token.

          let removeIndex = 0;

          const clickNext = () => {
            // Re-query from the live DOM every time — the previous AJAX
            // response may have replaced the HTML.
            const liveGroup = groupId
              ? document.querySelector(`[data-waw-group-id="${CSS.escape(groupId)}"]`)
              : (group.isConnected ? group : null);

            if (!liveGroup) {
              // All rows are gone — group already removed by AJAX.
              onSettled();
              return;
            }

            const liveButtons = liveGroup.querySelectorAll(
              'input.delete-order-item,' +
              'button.delete-order-item,' +
              'input[name*="[remove_button]"],' +
              'button[name*="[remove_button]"],' +
              '.form-submit[value*="Remove"],' +
              'input[value*="Remove"]'
            );

            if (!liveButtons.length || removeIndex >= liveButtons.length) {
              // No more buttons — AJAX has already removed the remaining rows.
              onSettled();
              return;
            }

            const target = liveButtons[removeIndex];
            removeIndex++;

            target.disabled = false;
            target.removeAttribute('disabled');
            target.style.removeProperty('display');

            // Listen for the next ajax:success to chain the next click.
            const onAjaxDone = () => {
              document.removeEventListener('ajax:success', onAjaxDone);
              // Small delay so Drupal finishes DOM updates before we re-query.
              setTimeout(clickNext, 50);
            };
            document.addEventListener('ajax:success', onAjaxDone);

            // Fallback: if ajax:success never fires (non-AJAX form, network
            // issue), advance after a timeout so we don't stall forever.
            const fallback = setTimeout(() => {
              document.removeEventListener('ajax:success', onAjaxDone);
              setTimeout(clickNext, 100);
            }, 4000);

            // Cancel the fallback timer if ajax:success fires first.
            document.addEventListener('ajax:success', () => clearTimeout(fallback), { once: true });

            target.dispatchEvent(new MouseEvent('click', {
              bubbles: true,
              cancelable: true,
              view: window,
            }));
          };

          clickNext();

          // ── Safety-net timeout ───────────────────────────────────────────
          // If something goes wrong with the chain, force cleanup after a
          // generous window (4 s per item + 2 s buffer).
          setTimeout(onSettled, (removeButtons.length * 4000) + 2000);

        });

      });
    }
  };
})(Drupal, once);

/**
 * Cart PAGE gift-group remove button.
 *
 * Clicks the hidden Commerce delete-order-item buttons one at a time,
 * waiting for each ajax:success before firing the next, so form tokens
 * (form_build_id) stay valid across Drupal AJAX rebuilds.
 *
 * Key fixes applied here:
 *  1. getButtons() uses document.getElementById(hiddenId) on every call so
 *     it always reads the live DOM after each AJAX rebuild — stale references
 *     to the original `group` element had invalid form_build_id tokens.
 *  2. scrub() finds the live group via getElementById + .closest() instead of
 *     the CSS :has() selector (limited browser support pre-Firefox 121).
 *  3. clearTimeout(fallback) is called inside onDone so the fallback timer is
 *     cancelled as soon as ajax:success fires — the old second { once:true }
 *     listener could fire for an unrelated AJAX request and cancel the timer
 *     prematurely, stalling the removal chain.
 */
(function (Drupal, once) {
  Drupal.behaviors.wawCartPageGroupRemove = {
    attach(context) {
      once('waw-cart-page-group-remove', '[data-waw-cart-group-remove]', context)
        .forEach((btn) => {
          btn.addEventListener('click', function () {
            const hiddenId = btn.dataset.hiddenId;
            const group    = btn.closest('.waw-cart-gift-group');
            if (!group || !hiddenId) return;

            btn.disabled    = true;
            btn.textContent = Drupal.t('Removing\u2026');

            // FIX 1: Always re-query from the live DOM after each AJAX rebuild
            // so we never hold a reference with a stale form_build_id token.
            const getButtons = () => {
              const wrap = document.getElementById(hiddenId);
              if (!wrap) return [];
              return Array.from(wrap.querySelectorAll('input, button, a'));
            };

            let removeIndex = 0;
            let settled     = false;

            // FIX 2: Find the live group via getElementById + .closest() —
            // avoids :has() which is unsupported in Firefox < 121 / older Safari.
            const scrub = () => {
              if (settled) return;
              settled = true;

              let liveGroup = null;
              const wrap = document.getElementById(hiddenId);
              if (wrap) {
                liveGroup = wrap.closest('.waw-cart-gift-group');
              }
              // :has() as a secondary fallback for browsers that support it.
              if (!liveGroup) {
                try {
                  liveGroup = document.querySelector(
                    `.waw-cart-gift-group:has(#${CSS.escape(hiddenId)})`
                  );
                }
                catch (e) { /* :has() not supported — ignore */ }
              }
              if (!liveGroup) {
                liveGroup = group.isConnected ? group : null;
              }

              const target = liveGroup || group;
              target.style.transition = 'opacity 0.3s ease';
              target.style.opacity    = '0';
              setTimeout(() => target.remove(), 320);
              // Delay so Drupal fully commits the last deletion before fetching.
              refreshPageTotals();
            };

            const tableWrapper =
              group.closest('.views-element-container') ||
              group.closest('[data-drupal-ajax-container]') ||
              group.parentElement;

            let observer = null;
            if (tableWrapper) {
              observer = new MutationObserver(() => {
                Promise.resolve().then(() => { if (!settled) scrub(); });
              });
              observer.observe(tableWrapper, { childList: true, subtree: true });
            }

            const clickNext = () => {
              const buttons = getButtons();
              if (!buttons.length || removeIndex >= buttons.length) {
                if (observer) { observer.disconnect(); observer = null; }
                scrub();
                return;
              }

              const target = buttons[removeIndex];
              removeIndex++;
              target.disabled = false;
              target.removeAttribute('disabled');
              target.style.removeProperty('display');

              // FIX 3: Call clearTimeout(fallback) directly inside onDone so
              // the fallback is cancelled exactly when ajax:success fires —
              // not via a separate { once:true } listener that could cancel it
              // when an unrelated AJAX request completes first.
              const onDone = () => {
                document.removeEventListener('ajax:success', onDone);
                clearTimeout(fallback);
                setTimeout(clickNext, 50);
              };
              document.addEventListener('ajax:success', onDone);

              const fallback = setTimeout(() => {
                document.removeEventListener('ajax:success', onDone);
                setTimeout(clickNext, 50);
              }, 5000);

              target.dispatchEvent(
                new MouseEvent('click', { bubbles: true, cancelable: true, view: window })
              );
            };

            clickNext();
            setTimeout(scrub, (getButtons().length * 5000) + 3000);
          });
        });

      function refreshPageTotals() {
        // Drupal's own AJAX already updates .order-total-line values correctly
        // after cart item deletion. Overwriting them from a page fetch causes
        // a race condition (fetch returns stale totals before the server finishes).
        //
        // Step 1: immediately restore visibility of all order-total-line rows
        // in case a previous run set display:none on them.
        document.querySelectorAll('.order-total-line').forEach(function (el) {
          el.style.removeProperty('display');
        });

        // Step 2: fetch only the non-total summary blocks that Drupal AJAX
        // does not automatically update. Use a short delay so the server has
        // had time to commit the deletion before we read the page.
        setTimeout(function () {
          fetch(window.location.href, {
            method: 'GET',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
          })
            .then(function (r) { return r.text(); })
            .then(function (html) {
              var doc = new DOMParser().parseFromString(html, 'text/html');
              // Never include .order-total-line here: Drupal AJAX already set
              // the correct values and we must not overwrite them.
              [
                '.waw-cart-block-price-summary',
                '.cart-block--summary',
                '.cart-block__summary',
                '[data-drupal-selector="edit-order-summary"]',
                '.cart-block--contents__footer',
              ].forEach(function (sel) {
                var fresh = doc.querySelector(sel);
                var live  = document.querySelector(sel);
                // Only swap when both sides have the element. Never hide a
                // live element just because it is absent from the fetched page.
                if (fresh && live) {
                  live.innerHTML = fresh.innerHTML;
                }
              });
            })
            .catch(function () {});
        }, 150);
      }
    }
  };
})(Drupal, once);