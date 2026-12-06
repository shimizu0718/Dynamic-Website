// =========================================
// ÉLLE® — CHECKOUT PAGE
// Shows the bag (kept in the browser) as an order summary
// and sends it to checkout.php, which re-checks every price.
// =========================================

document.addEventListener('DOMContentLoaded', function () {

    var form = document.getElementById('checkoutForm');
    if (!form) return;

    var bag = readBag();

    if (bag.length === 0) {
        form.style.display = 'none';
        document.getElementById('emptyBag').style.display = 'block';
        return;
    }

    var list = document.getElementById('summaryItems');
    var codeInput = document.getElementById('code');
    var subtotal = 0;

    bag.forEach(function (item) {
        subtotal += item.price * item.qty;

        var row = document.createElement('div');
        row.className = 'summary-item';

        var left = document.createElement('div');
        var name = document.createElement('strong');
        name.textContent = item.name;
        var meta = document.createElement('small');
        meta.textContent = 'SIZE ' + item.size + ' × ' + item.qty;
        left.appendChild(name);
        left.appendChild(meta);

        var price = document.createElement('span');
        price.textContent = '₱' + (item.price * item.qty).toLocaleString();

        row.appendChild(left);
        row.appendChild(price);
        list.appendChild(row);
    });

    // what the server receives: only ids, sizes and quantities
    document.getElementById('cartField').value = JSON.stringify(
        bag.map(function (item) {
            return { id: item.id, size: item.size, qty: item.qty };
        })
    );

    function updateTotals() {
        var code = codeInput.value.trim().toUpperCase();
        var firstOrder = form.getAttribute('data-first-order') === '1';
        var discount = (code === 'ELLE10' && firstOrder) ? Math.round(subtotal * 10) / 100 : 0;

        document.getElementById('summarySubtotal').textContent = '₱' + subtotal.toLocaleString();
        document.getElementById('discountRow').style.display = discount > 0 ? 'flex' : 'none';
        document.getElementById('summaryDiscount').textContent = '-₱' + discount.toLocaleString();
        document.getElementById('summaryTotal').textContent = '₱' + (subtotal - discount).toLocaleString();
    }

    codeInput.addEventListener('input', updateTotals);
    updateTotals();

    function readBag() {
        try {
            var saved = JSON.parse(localStorage.getItem('elleBag'));
            if (!Array.isArray(saved)) return [];

            return saved.filter(function (item) {
                return item && item.id && item.name && Number(item.price) >= 0;
            }).map(function (item) {
                return {
                    id: Number(item.id),
                    name: String(item.name),
                    price: Number(item.price),
                    size: item.size ? String(item.size) : 'ONE SIZE',
                    qty: Math.max(1, Number(item.qty) || 1)
                };
            });
        } catch (error) {
            return [];
        }
    }
});
