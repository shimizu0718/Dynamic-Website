    <!-- FOOTER -->
    <footer class="site-footer">

        <div>
            <h2>ÉLLE<span>®</span></h2>
            <p>TOO PRETTY TO CARE.</p>
        </div>

        <div class="footer-links">
            <a href="<?= url('index.php') ?>">HOME</a>
            <a href="<?= url('products.php') ?>">PRODUCTS</a>
            <a href="<?= url('about.php') ?>">ABOUT US</a>
            <a href="<?= url('contact.php') ?>">CONTACT</a>
        </div>

        <div class="footer-bottom">ÉLLE® <?= date('Y') ?></div>

    </footer>


    <!-- BAG (items are kept in this browser until checkout) -->
    <div class="bag-popup" id="bagPopup">
        <div class="bag-popup-background" id="bagPopupBackground"></div>

        <div class="bag-content">
            <button class="bag-close" id="bagClose" aria-label="Close bag">×</button>

            <p class="products-code">ÉLLE / YOUR BAG</p>
            <h2>BAG <span id="bagPopupCount">[0]</span></h2>

            <div id="bagItems"></div>

            <div class="bag-total-row">
                <span>TOTAL</span>
                <span id="bagTotal">₱0</span>
            </div>

            <?php $checkoutUrl = current_user() ? 'checkout.php' : 'login.php?next=checkout'; ?>
            <a class="checkout-button" href="<?= url($checkoutUrl) ?>">CHECKOUT →</a>
            <?php if (!current_user()): ?>
                <p class="bag-note">YOU NEED TO SIGN IN OR SIGN UP TO CHECK OUT.</p>
            <?php endif; ?>
        </div>
    </div>

<?= $beforeScripts ?? '' ?>
    <script src="<?= asset('assets/js/app.js') ?>"></script>
<?php foreach (($extraJs ?? []) as $js): ?>
    <script src="<?= asset('assets/js/' . $js) ?>"></script>
<?php endforeach; ?>
</body>
</html>
