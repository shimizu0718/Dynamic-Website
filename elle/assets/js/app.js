// =========================================
// ÉLLE® — SITE JAVASCRIPT
// (menu, flash messages, confirm dialogs,
//  product popup, shopping bag)
// =========================================

document.addEventListener('DOMContentLoaded', function () {

    // ---------- side menu ----------
    var sideMenu = document.getElementById('sideMenu');
    var menuOverlay = document.getElementById('menuOverlay');

    function setMenu(open) {
        if (sideMenu) sideMenu.classList.toggle('active', open);
        if (menuOverlay) menuOverlay.classList.toggle('active', open);
    }

    on('menuButton', 'click', function () { setMenu(true); });
    on('sideMenuClose', 'click', function () { setMenu(false); });
    on('menuOverlay', 'click', function () { setMenu(false); });

    document.querySelectorAll('.side-menu nav a').forEach(function (link) {
        link.addEventListener('click', function () { setMenu(false); });
    });


    // ---------- flash messages fade out ----------
    var flashWrap = document.getElementById('flashWrap');
    if (flashWrap) {
        setTimeout(function () { flashWrap.style.display = 'none'; }, 5000);
    }


    // ---------- confirm before destructive actions ----------
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.getAttribute('data-confirm'))) {
                event.preventDefault();
            }
        });
    });


    // ---------- shopping bag (kept in this browser only) ----------
    var bag = loadBag();
    var bagPopup = document.getElementById('bagPopup');

    function loadBag() {
        try {
            var saved = JSON.parse(localStorage.getItem('elleBag'));
            if (!Array.isArray(saved)) return [];

            // keep only valid items (also cleans data saved by the old static site)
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

    function saveBag() {
        try {
            localStorage.setItem('elleBag', JSON.stringify(bag));
        } catch (error) { /* storage blocked: bag only lasts for this page */ }
    }

    function addToBag(id, name, price, size) {
        id = Number(id);

        var existing = bag.find(function (item) {
            return item.id === id && item.size === size;
        });

        if (existing) {
            existing.qty += 1;
        } else {
            bag.push({ id: id, name: name, price: Number(price), size: size, qty: 1 });
        }

        saveBag();
        renderBag();
    }

    function renderBag() {
        var list = document.getElementById('bagItems');
        var totalBox = document.getElementById('bagTotal');
        var count = bag.reduce(function (sum, item) { return sum + item.qty; }, 0);
        var total = 0;

        setText('bagCount', '[' + count + ']');
        setText('bagPopupCount', '[' + count + ']');

        if (!list || !totalBox) return;

        list.innerHTML = '';

        if (bag.length === 0) {
            var empty = document.createElement('p');
            empty.className = 'empty-bag';
            empty.textContent = 'YOUR BAG IS CURRENTLY EMPTY.';
            list.appendChild(empty);
        }

        bag.forEach(function (item, index) {
            total += item.price * item.qty;

            var row = document.createElement('div');
            row.className = 'bag-item';

            row.appendChild(textEl('p', 'bag-item-number', 'ITEM ' + String(index + 1).padStart(2, '0')));
            row.appendChild(textEl('h3', '', item.name));
            row.appendChild(textEl('p', 'bag-item-size', 'SIZE: ' + item.size));
            row.appendChild(textEl('p', 'bag-item-price', '₱' + item.price.toLocaleString() + ' × ' + item.qty));

            var controls = document.createElement('div');
            controls.className = 'qty-controls';

            var minus = textEl('button', 'qty-btn', '−');
            minus.type = 'button';
            minus.setAttribute('aria-label', 'Decrease quantity');
            minus.addEventListener('click', function () {
                item.qty -= 1;
                if (item.qty <= 0) bag.splice(index, 1);
                saveBag();
                renderBag();
            });

            var plus = textEl('button', 'qty-btn', '+');
            plus.type = 'button';
            plus.setAttribute('aria-label', 'Increase quantity');
            plus.addEventListener('click', function () {
                item.qty += 1;
                saveBag();
                renderBag();
            });

            controls.appendChild(minus);
            controls.appendChild(textEl('span', 'qty-number', String(item.qty)));
            controls.appendChild(plus);
            row.appendChild(controls);

            var remove = textEl('button', 'remove-item', 'REMOVE');
            remove.type = 'button';
            remove.addEventListener('click', function () {
                bag.splice(index, 1);
                saveBag();
                renderBag();
            });
            row.appendChild(remove);

            list.appendChild(row);
        });

        totalBox.textContent = '₱' + total.toLocaleString();
    }

    function setBagOpen(open) {
        if (bagPopup) bagPopup.classList.toggle('active', open);
    }

    document.addEventListener('click', function (event) {
        if (event.target.closest && event.target.closest('#bagButton')) {
            renderBag();
            setBagOpen(true);
        }
    });
    on('bagClose', 'click', function () { setBagOpen(false); });
    on('bagPopupBackground', 'click', function () { setBagOpen(false); });


    // ---------- product popup (products page) ----------
    var productPopup = document.getElementById('productPopup');
    var popupSize = document.getElementById('popupSize');
    var current = null;

    function openProduct(data) {
        if (!productPopup) return;

        current = data;
        document.getElementById('popupImage').src = data.image;
        document.getElementById('popupImage').alt = data.name;
        setText('popupCode', data.code);
        setText('popupName', data.name);
        setText('popupPrice', '₱' + Number(data.price).toLocaleString());
        setText('popupDescription', data.description);

        popupSize.innerHTML = '';
        var first = document.createElement('option');
        first.value = '';
        first.textContent = 'CHOOSE A SIZE';
        popupSize.appendChild(first);

        data.sizes.split(',').forEach(function (size) {
            var option = document.createElement('option');
            option.value = size.trim();
            option.textContent = size.trim();
            popupSize.appendChild(option);
        });

        productPopup.classList.add('active');
    }

    function closeProduct() {
        if (productPopup) productPopup.classList.remove('active');
    }

    function readCard(button) {
        return {
            id: button.getAttribute('data-id'),
            code: button.getAttribute('data-code'),
            name: button.getAttribute('data-name'),
            price: button.getAttribute('data-price'),
            image: button.getAttribute('data-image'),
            description: button.getAttribute('data-description'),
            sizes: button.getAttribute('data-sizes')
        };
    }

    document.querySelectorAll('.zoom-button').forEach(function (button) {
        button.addEventListener('click', function () { openProduct(readCard(button)); });
    });

    // "ADD +" on a card: one-size items go straight to the bag, others ask for a size
    document.querySelectorAll('.add-button').forEach(function (button) {
        button.addEventListener('click', function () {
            var data = readCard(button);
            var sizes = data.sizes.split(',');

            if (sizes.length === 1) {
                addToBag(data.id, data.name, data.price, sizes[0].trim());
                setBagOpen(true);
            } else {
                openProduct(data);
            }
        });
    });

    on('popupAdd', 'click', function () {
        if (!current) return;

        if (!popupSize.value) {
            window.alert('Please choose a size first.');
            return;
        }

        addToBag(current.id, current.name, current.price, popupSize.value);
        closeProduct();
        setBagOpen(true);
    });

    on('productPopupClose', 'click', closeProduct);
    on('productPopupBackground', 'click', closeProduct);

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeProduct();
            setBagOpen(false);
            setMenu(false);
        }
    });

    renderBag();


    // ---------- small helpers ----------
    function on(id, eventName, handler) {
        var element = document.getElementById(id);
        if (element) element.addEventListener(eventName, handler);
    }

    function setText(id, text) {
        var element = document.getElementById(id);
        if (element) element.textContent = text;
    }

    function textEl(tag, className, text) {
        var element = document.createElement(tag);
        if (className) element.className = className;
        element.textContent = text;
        return element;
    }
});
