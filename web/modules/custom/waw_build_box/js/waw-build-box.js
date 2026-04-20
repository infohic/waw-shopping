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
          selectedBox: null,
          cart: [],
          recipient: 'Mom',
          sender: 'Hani',
          giftMessage: 'Happy Birthday! Sending you something special with love.',
          deliveryDate: '',
          timeSlot: '6PM – 9PM',
          surpriseMode: true,
          voiceMessage: true,
          ageConfirmed: false,
          deliveryFee: settings.deliveryFee || 8,
          currency: settings.currency || '$',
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
        state.deliveryFee = catalog.deliveryFee || state.deliveryFee;
        state.currency = catalog.currency || state.currency;

        const filteredProducts = () => {
          if (state.selectedCategory === 'All') return state.products;
          return state.products.filter((item) => item.category === state.selectedCategory);
        };

        const subtotal = () => state.cart.reduce((sum, item) => sum + Number(item.price || 0), 0) + Number(state.selectedBox ? state.selectedBox.price : 0);
        const total = () => subtotal() + Number(state.deliveryFee || 0);
        const hasRestrictedItems = () => [state.selectedBox, ...state.cart].filter(Boolean).some((item) => !!item.is_age_restricted);

        const addToCart = (id) => {
          const item = state.products.find((product) => String(product.id) === String(id));
          if (item) { state.cart.push(item); render(); }
        };

        const removeFromCart = (index) => {
          state.cart.splice(index, 1);
          render();
        };

        // ── Validation ──────────────────────────────────────────────────
        const errors = {};
        const todayISO = () => new Date().toISOString().split('T')[0];

        const validateStep = (step) => {
          ['selectedBox', 'cart', 'recipient', 'sender', 'giftMessage', 'deliveryDate', 'ageConfirmed'].forEach((k) => delete errors[k]);
          let valid = true;
          if (step === 0) {
            if (!state.selectedBox) { errors.selectedBox = 'Please select a box to continue.'; valid = false; }
          }
          if (step === 1) {
            if (!state.cart.length) { errors.cart = 'Please add at least one product to your box.'; valid = false; }
          }
          if (step === 2) {
            if (!state.recipient.trim()) { errors.recipient = 'Recipient name is required.'; valid = false; }
            if (!state.sender.trim()) { errors.sender = 'Sender name is required.'; valid = false; }
            if (!state.giftMessage.trim()) { errors.giftMessage = 'Gift message is required.'; valid = false; }
          }
          if (step === 3) {
            if (!state.deliveryDate) {
              errors.deliveryDate = 'Please select a delivery date.'; valid = false;
            } else if (state.deliveryDate < todayISO()) {
              errors.deliveryDate = 'Delivery date must be today or a future date.'; valid = false;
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

        const errMsg = (key) =>
          (state.showErrors && errors[key])
            ? `<span class="waw-field-error">${esc(errors[key])}</span>`
            : '';

        const errClass = (key) =>
          (state.showErrors && errors[key]) ? 'waw-field--error' : '';

        const fmt = (val) => `${esc(state.currency)} ${Number(val).toFixed(2)}`;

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
                  ${state.boxes.map((box) => `
                    <button class="waw-box-card ${state.selectedBox && String(state.selectedBox.id) === String(box.id) ? 'is-active' : ''}" data-action="select-box" data-box-id="${esc(box.id)}">
                      <div class="waw-box-visual">
                        <div class="waw-box-icon">
                          ${box.image ? `<img src="${esc(box.image)}" alt="${esc(box.name)}" class="waw-box-image">` : esc(box.icon)}
                        </div>
                      </div>
                      <div class="waw-box-meta">
                        <div>
                          <h3>${esc(box.name)}</h3>
                          <p>${esc(box.size)} · ${esc(box.desc)}</p>
                        </div>
                        <span class="waw-box-price">${esc(box.currency_code || state.currency)} ${esc(box.price)}</span>
                      </div>
                      ${state.selectedBox && String(state.selectedBox.id) === String(box.id) ? '<div class="waw-box-selected-tick">✓</div>' : ''}
                    </button>
                  `).join('')}
                </div>
                ${errMsg('selectedBox')}
              </section>`;
          }

          if (state.currentStep === 1) {
            return `
              <section class="waw-step-section">
                <div class="waw-step-head">
                  <h2>Add products</h2>
                  <p>Curate the box with premium items.</p>
                </div>
                <div class="waw-filter-row">
                  ${state.categories.map((category) => `
                    <button class="waw-pill ${state.selectedCategory === category ? 'is-active' : ''}" data-action="select-category" data-category="${esc(category)}">${esc(category)}</button>
                  `).join('')}
                </div>
                <div class="waw-product-grid">
                  ${filteredProducts().map((item) => `
                    <article class="waw-product-card">
                      <div class="waw-product-image-wrap">
                        ${item.image
                          ? `<img src="${esc(item.image)}" alt="${esc(item.name)}" class="waw-product-image">`
                          : `<div class="waw-product-icon-fallback">${esc(item.icon)}</div>`}
                        ${item.enable_as_gift ? `<span class="waw-gift-badge">🎁 Gift</span>` : ''}
                      </div>
                      <div class="waw-product-head">
                        <div>
                          <h3>${esc(item.name)}</h3>
                          <p>${esc(item.category)}${item.is_age_restricted ? ' · 18+' : ''}${item.volume_unit ? ` · ${esc(item.volume_unit)} ml` : ''}</p>
                        </div>
                        <span class="waw-product-price">${esc(item.currency_code || state.currency)} ${esc(item.price)}</span>
                      </div>
                      <button class="waw-button waw-button--primary" data-action="add-product" data-product-id="${esc(item.id)}">+ Add to Box</button>
                    </article>
                  `).join('')}
                </div>
                ${errMsg('cart')}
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
                    <label class="waw-toggle"><span><strong>Surprise mode</strong><small>Hide product details on delivery</small></span><input type="checkbox" data-bind-check="surpriseMode" ${state.surpriseMode ? 'checked' : ''}></label>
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
                      <input type="date" data-bind="deliveryDate" value="${esc(state.deliveryDate)}" min="${todayISO()}" required>
                      ${errMsg('deliveryDate')}
                    </label>
                    <div>
                      <span class="waw-field-label">Time slot</span>
                      <div class="waw-slot-grid">
                        ${['10AM – 1PM', '1PM – 4PM', '4PM – 6PM', '6PM – 9PM'].map((slot) => `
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
                  <div class="waw-side-stack">
                    <div class="waw-info-box">
                      <strong>Delivery mode</strong>
                      <p>${state.surpriseMode ? 'Recipient sees a surprise delivery' : 'Recipient can be informed before arrival'}</p>
                    </div>
                    <div class="waw-info-box">
                      <strong>Confirmation</strong>
                      <p>Photo confirmation and delivery update sent to sender.</p>
                    </div>
                  </div>
                </div>
              </section>`;
          }

          // Review step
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
                        <button class="waw-giftbox-item-remove" data-action="remove-product" data-index="${index}" title="Remove item">Remove</button>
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
                  <small>Ready to send</small>
                  <strong>${fmt(total())}</strong>
                  <button class="waw-button waw-button--light" data-action="proceed-to-checkout">Proceed to Checkout</button>
                </div>
              </div>
            </section>`;
        };

        // ── Live Preview sidebar ─────────────────────────────────────────
        const renderSidebar = () => `
          <aside class="waw-side-panel">

            <!-- Live Preview card -->
            <div class="waw-preview-card">
              <div class="waw-preview-head">
                <div class="waw-preview-head-title">
                  <span class="waw-preview-pulse"></span>
                  <h2>Live Preview</h2>
                </div>
                <span class="waw-preview-badge">${state.cart.length} item${state.cart.length !== 1 ? 's' : ''}</span>
              </div>

              <!-- Box thumbnail -->
              <div class="waw-preview-box">
                <div class="waw-preview-inner">
                  ${state.selectedBox?.image ? `
                    <div class="waw-preview-box-img-wrap">
                      <img src="${esc(state.selectedBox.image)}" alt="${esc(state.selectedBox.name)}" class="waw-preview-box-img">
                    </div>` : `
                    <div class="waw-preview-box-placeholder">
                      <span class="waw-preview-box-icon">🎁</span>
                    </div>`}
                  <div class="waw-preview-meta">
                    <strong>${esc(state.selectedBox?.name || 'No box selected')}</strong>
                    ${state.selectedBox?.size ? `<span>${esc(state.selectedBox.size)}</span>` : ''}
                  </div>

                  <!-- Item thumbnails grid -->
                  ${state.cart.length ? `
                    <div class="waw-preview-grid">
                      ${state.cart.slice(0, 6).map((item, index) => `
                        <div class="waw-preview-item" title="${esc(item.name)}">
                          ${item.image
                            ? `<img src="${esc(item.image)}" alt="${esc(item.name)}" class="waw-preview-product-img">`
                            : `<span class="waw-preview-item-icon">${esc(item.icon)}</span>`}
                          <button class="waw-preview-remove-btn" data-action="remove-product" data-index="${index}" title="Remove ${esc(item.name)}">
                            <svg width="10" height="10" viewBox="0 0 10 10" fill="none" xmlns="http://www.w3.org/2000/svg">
                              <path d="M1 1L9 9M9 1L1 9" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                            </svg>
                          </button>
                        </div>`).join('')}
                      ${state.cart.length > 6 ? `<div class="waw-preview-item waw-preview-more">+${state.cart.length - 6}</div>` : ''}
                    </div>` : `
                    <div class="waw-preview-empty-grid">
                      <div class="waw-preview-empty">
                        <span>🛍️</span>
                        <p>Add items to fill your box</p>
                      </div>
                    </div>`}
                </div>
              </div>
            </div>

            <!-- Selections list card -->
            <div class="waw-summary-card">
              <div class="waw-summary-card-head">
                <h3>Your selections</h3>
                ${state.cart.length ? `<span class="waw-summary-count">${state.cart.length}</span>` : ''}
              </div>

              ${state.selectedBox ? `
                <div class="waw-summary-giftbox-group">
                  <div class="waw-summary-giftbox-header">
                    <span class="waw-summary-giftbox-label">🎁 Gift Box</span>
                    <span class="waw-summary-giftbox-name">${esc(state.selectedBox.name)}</span>
                    <span class="waw-summary-giftbox-price">${fmt(state.selectedBox.price)}</span>
                  </div>

                  ${state.cart.length ? `
                    <ul class="waw-summary-item-list">
                      ${state.cart.map((item, index) => `
                        <li class="waw-summary-item-row">
                          <div class="waw-summary-item-thumb">
                            ${item.image
                              ? `<img src="${esc(item.image)}" alt="${esc(item.name)}" class="waw-summary-item-img">`
                              : `<span class="waw-summary-item-emoji">${esc(item.icon)}</span>`}
                          </div>
                          <div class="waw-summary-item-info">
                            <span class="waw-summary-item-name">${esc(item.name)}</span>
                            <span class="waw-summary-item-cat">${esc(item.category || '')}</span>
                          </div>
                          <div class="waw-summary-item-actions">
                            <span class="waw-summary-item-price">${fmt(item.price)}</span>
                            <button class="waw-summary-remove" data-action="remove-product" data-index="${index}" title="Remove ${esc(item.name)}">
                              <svg width="11" height="11" viewBox="0 0 11 11" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M1.5 1.5L9.5 9.5M9.5 1.5L1.5 9.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                              </svg>
                            </button>
                          </div>
                        </li>
                      `).join('')}
                    </ul>
                  ` : '<p class="waw-empty-note waw-empty-note--indent">No items added yet</p>'}
                </div>
              ` : '<p class="waw-empty-note">No box selected</p>'}
            </div>

            <!-- Totals card -->
            <div class="waw-total-card">
              <div class="waw-total-row"><span>Subtotal</span><span>${fmt(subtotal())}</span></div>
              <div class="waw-total-row"><span>Delivery</span><span>${fmt(state.deliveryFee)}</span></div>
              <div class="waw-total-row waw-total-row--grand"><span>Total</span><strong>${fmt(total())}</strong></div>
            </div>

          </aside>`;

        // ── Render ───────────────────────────────────────────────────────
        const render = () => {
          validateStep(state.currentStep);

          root.innerHTML = `
            <div class="waw-build-box-layout">
              <div class="waw-main-panel">
                <div class="waw-header">
                  <div>
                    <p class="waw-eyebrow">WAW Gifts</p>
                    <p class="waw-subtitle">Build Your Own Gift Box</p>
                  </div>
                  <nav class="waw-step-nav" aria-label="Steps">
                    ${state.steps.map((step, index) => `
                      <button
                        class="waw-step-pill ${state.currentStep === index ? 'is-active' : ''} ${index < state.currentStep ? 'is-done' : ''} ${index > state.maxReachedStep ? 'is-disabled' : ''}"
                        data-action="goto-step"
                        data-step="${index}"
                        ${index > state.maxReachedStep ? 'disabled' : ''}
                        aria-current="${state.currentStep === index ? 'step' : 'false'}"
                      >
                        <span class="waw-step-num">${index < state.currentStep ? '✓' : index + 1}</span>
                        <span class="waw-step-label">${esc(step)}</span>
                      </button>
                    `).join('')}
                  </nav>
                </div>

                <div class="waw-content-card">
                  ${renderStep()}
                  <div class="waw-footer-nav">
                    <button class="waw-button waw-button--ghost" data-action="prev-step" ${state.currentStep === 0 ? 'disabled' : ''}>← Back</button>
                    <div class="waw-footer-right">
                      <span class="waw-step-counter">Step ${state.currentStep + 1} / ${state.steps.length}</span>
                      ${state.currentStep < state.steps.length - 1
                        ? `<button class="waw-button waw-button--primary" data-action="next-step">Continue →</button>`
                        : `<button class="waw-button waw-button--primary" data-action="submit-order">🛒 Add to Cart</button>`}
                    </div>
                  </div>
                </div>
              </div>

              ${renderSidebar()}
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
            });
          });

          root.querySelectorAll('[data-action="select-box"]').forEach((el) => {
            el.addEventListener('click', () => {
              state.selectedBox = state.boxes.find((box) => String(box.id) === String(el.dataset.boxId));
              render();
            });
          });

          root.querySelectorAll('[data-action="select-category"]').forEach((el) => {
            el.addEventListener('click', () => {
              state.selectedCategory = el.dataset.category;
              render();
            });
          });

          root.querySelectorAll('[data-action="add-product"]').forEach((el) => {
            el.addEventListener('click', () => addToCart(el.dataset.productId));
          });

          root.querySelectorAll('[data-action="remove-product"]').forEach((el) => {
            el.addEventListener('click', () => removeFromCart(Number(el.dataset.index)));
          });

          root.querySelector('[data-action="prev-step"]')?.addEventListener('click', () => {
            state.showErrors = false;
            if (state.currentStep > 0) state.currentStep -= 1;
            render();
          });

          root.querySelector('[data-action="next-step"]')?.addEventListener('click', () => {
            state.showErrors = true;
            const valid = validateStep(state.currentStep);
            if (valid && state.currentStep < state.steps.length - 1) {
              state.showErrors = false;
              state.currentStep += 1;
              if (state.currentStep > state.maxReachedStep) {
                state.maxReachedStep = state.currentStep;
              }
            }
            render();
          });

          root.querySelectorAll('[data-action="select-slot"]').forEach((el) => {
            el.addEventListener('click', () => {
              state.timeSlot = el.dataset.slot;
              render();
            });
          });

          root.querySelectorAll('[data-bind]').forEach((el) => {
            el.addEventListener('input', (event) => {
              state[event.target.dataset.bind] = event.target.value;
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
              surpriseMode: state.surpriseMode,
              voiceMessage: state.voiceMessage,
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

          root.querySelectorAll('[data-action="submit-order"]').forEach((el) => {
            el.addEventListener('click', () => submitToCart(el, 'cart'));
          });

          root.querySelectorAll('[data-action="proceed-to-checkout"]').forEach((el) => {
            el.addEventListener('click', () => submitToCart(el, 'checkout'));
          });
        };

        render();
      });
    }
  };
})(Drupal, once, drupalSettings);
