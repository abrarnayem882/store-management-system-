/**
 * Point of Sale — vanilla JS cart with AJAX search and submit.
 */
(function () {
    'use strict';

    var cfg = window.POS_CFG || {};
    var searchEl   = document.getElementById('pos-search');
    var resultsEl  = document.getElementById('pos-results');
    var cartEl     = document.getElementById('pos-cart');
    var subtotalEl = document.getElementById('pos-subtotal');
    var totalEl    = document.getElementById('pos-total');
    var discountEl = document.getElementById('pos-discount');
    var taxEl      = document.getElementById('pos-tax');
    var paidEl     = document.getElementById('pos-paid');
    var methodEl   = document.getElementById('pos-method');
    var customerEl = document.getElementById('pos-customer');
    var checkoutEl = document.getElementById('pos-checkout');
    var clearEl    = document.getElementById('pos-clear');
    var statusEl   = document.getElementById('pos-status');

    var cart = [];    // { id, sku, name, price, stock, qty }
    var searchTimer = null;

    function money(n) {
        var sym = cfg.currencySymbol || '$';
        return sym + (Number(n) || 0).toFixed(2);
    }

    function csrfToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    function setStatus(msg, kind) {
        statusEl.textContent = msg || '';
        statusEl.style.color = kind === 'error' ? '#b91c1c'
                              : (kind === 'success' ? '#047857' : '');
    }

    // ------ Product search ------
    function loadResults(q) {
        var url = cfg.searchUrl + '?q=' + encodeURIComponent(q || '');
        fetch(url, { credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (data) { renderResults(data.items || []); })
            .catch(function () { resultsEl.innerHTML = '<div class="muted">Search failed.</div>'; });
    }

    function renderResults(items) {
        if (!items.length) {
            resultsEl.innerHTML = '<div class="muted">No products found.</div>';
            return;
        }
        resultsEl.innerHTML = '';
        items.forEach(function (p) {
            var div = document.createElement('div');
            div.className = 'pos-product';
            var priceStr = money(p.sale_price);
            var stockStr = 'Stock: ' + p.stock_qty;
            div.innerHTML =
                '<div class="name"></div>' +
                '<div class="sku"></div>' +
                '<div class="price"></div>' +
                '<div class="stock"></div>';
            div.children[0].textContent = p.name;
            div.children[1].textContent = p.sku;
            div.children[2].textContent = priceStr;
            div.children[3].textContent = stockStr;
            div.addEventListener('click', function () { addToCart(p); });
            resultsEl.appendChild(div);
        });
    }

    // ------ Cart management ------
    function addToCart(p) {
        if ((p.stock_qty | 0) <= 0) {
            setStatus('"' + p.name + '" is out of stock.', 'error');
            return;
        }
        var existing = cart.find(function (it) { return it.id === p.id; });
        if (existing) {
            if (existing.qty + 1 > existing.stock) {
                setStatus('Not enough stock for "' + p.name + '".', 'error');
                return;
            }
            existing.qty += 1;
        } else {
            cart.push({
                id:    +p.id,
                sku:   p.sku,
                name:  p.name,
                price: +p.sale_price,
                stock: +p.stock_qty,
                qty:   1,
            });
        }
        setStatus('');
        renderCart();
    }

    function renderCart() {
        cartEl.innerHTML = '';
        if (!cart.length) {
            var tr = document.createElement('tr');
            tr.className = 'empty';
            tr.innerHTML = '<td colspan="5">Scan or click a product to start a sale.</td>';
            cartEl.appendChild(tr);
            recalc();
            return;
        }
        cart.forEach(function (it, idx) {
            var tr = document.createElement('tr');
            tr.innerHTML =
                '<td></td>' +
                '<td class="right"></td>' +
                '<td class="right"><input type="number" class="qty-input" min="1" value="' + it.qty + '"></td>' +
                '<td class="right"></td>' +
                '<td class="right"><button class="btn btn-sm btn-danger">x</button></td>';
            tr.children[0].textContent = it.name;
            tr.children[1].textContent = money(it.price);
            tr.children[3].textContent = money(it.price * it.qty);

            tr.querySelector('input').addEventListener('input', function (ev) {
                var v = Math.max(1, parseInt(ev.target.value, 10) || 1);
                if (v > it.stock) {
                    v = it.stock;
                    setStatus('Max stock for "' + it.name + '" is ' + it.stock + '.', 'error');
                }
                it.qty = v;
                ev.target.value = v;
                recalc();
                // Update line total cell without full re-render.
                tr.children[3].textContent = money(it.price * it.qty);
            });
            tr.querySelector('button').addEventListener('click', function () {
                cart.splice(idx, 1);
                renderCart();
            });
            cartEl.appendChild(tr);
        });
        recalc();
    }

    function recalc() {
        var subtotal = cart.reduce(function (sum, it) { return sum + it.price * it.qty; }, 0);
        var discount = Math.max(0, parseFloat(discountEl.value) || 0);
        var tax      = Math.max(0, parseFloat(taxEl.value) || 0);
        var total    = Math.max(0, subtotal - discount + tax);
        subtotalEl.textContent = money(subtotal);
        totalEl.textContent    = money(total);

        // Auto-populate "paid" for cash flows if it's still zero.
        if ((parseFloat(paidEl.value) || 0) === 0) {
            paidEl.value = total.toFixed(2);
        }
    }

    // ------ Events ------
    searchEl.addEventListener('input', function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function () { loadResults(searchEl.value.trim()); }, 200);
    });
    [discountEl, taxEl].forEach(function (el) { el.addEventListener('input', recalc); });

    clearEl.addEventListener('click', function () {
        cart = [];
        discountEl.value = 0;
        taxEl.value = 0;
        paidEl.value = 0;
        setStatus('');
        renderCart();
    });

    checkoutEl.addEventListener('click', function () {
        if (!cart.length) { setStatus('Cart is empty.', 'error'); return; }
        checkoutEl.disabled = true;
        setStatus('Processing sale...');

        var payload = {
            _token:         csrfToken(),
            customer_id:    customerEl.value ? +customerEl.value : null,
            discount:       parseFloat(discountEl.value) || 0,
            tax:            parseFloat(taxEl.value)      || 0,
            paid:           parseFloat(paidEl.value)     || 0,
            payment_method: methodEl.value,
            items: cart.map(function (it) { return { product_id: it.id, quantity: it.qty }; }),
        };

        fetch(cfg.submitUrl, {
            method:  'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken() },
            body:    JSON.stringify(payload),
        })
        .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d }; }); })
        .then(function (res) {
            if (!res.data.ok) {
                checkoutEl.disabled = false;
                setStatus(res.data.error || 'Failed to save sale.', 'error');
                return;
            }
            setStatus('Sale completed. Redirecting to invoice...', 'success');
            window.location.href = res.data.redirect;
        })
        .catch(function (e) {
            checkoutEl.disabled = false;
            setStatus('Network error: ' + e.message, 'error');
        });
    });

    // ------ Init ------
    loadResults('');
    renderCart();
})();
