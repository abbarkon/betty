    <footer class="footer">
        <div class="container footer-container">
            <div class="footer-col">
                <a href="index.php" class="logo">Bet<span>ty</span>.</a>
                <p>Your premium destination for modern, high-quality products. We bring the best to your doorstep.</p>
                <div class="social-links">
                    <a href="#"><i class='bx bxl-facebook'></i></a>
                    <a href="#"><i class='bx bxl-twitter'></i></a>
                    <a href="#"><i class='bx bxl-instagram-alt'></i></a>
                </div>
            </div>
            <div class="footer-col">
                <h4>Quick Links</h4>
                <ul>
                    <li><a href="index.php">Home</a></li>
                    <li><a href="shop.php">Shop</a></li>
                    <li><a href="track_order.php">Track Order</a></li>
                    <li><a href="contact.php">Contact</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Customer Service</h4>
                <ul>
                    <li><a href="#">FAQ</a></li>
                    <li><a href="shipping.php">Shipping & Returns</a></li>
                    <li><a href="track_order.php">Order Tracking</a></li>
                    <li><a href="login.php">My Account</a></li>
                    <li><a href="#">Terms & Conditions</a></li>
                </ul>
            </div>
            <div class="footer-col newsletter">
                <h4>Newsletter</h4>
                <p>Subscribe to get special offers, free giveaways, and once-in-a-lifetime deals.</p>
                <form id="newsletter-form" class="newsletter-form">
                    <input type="email" id="newsletter-email" placeholder="Your Email Address" required>
                    <button type="submit"><i class='bx bx-envelope'></i></button>
                </form>
                <p id="newsletter-msg" style="font-size:0.85rem; margin-top:0.6rem; display:none;"></p>
            </div>
        </div>
        <div class="footer-bottom">
            <div class="container">
                <p>&copy; <?php echo date('Y'); ?> Betty. All rights reserved.</p>
                <div class="payment-methods">
                    <i class='bx bxl-visa'></i>
                    <i class='bx bxl-mastercard'></i>
                    <i class='bx bxl-paypal'></i>
                </div>
            </div>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="js/main.js"></script>
    <script>
    // Newsletter AJAX
    document.getElementById('newsletter-form')?.addEventListener('submit', function(e) {
        e.preventDefault();
        const email = document.getElementById('newsletter-email').value;
        const msg   = document.getElementById('newsletter-msg');
        fetch('newsletter.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'email=' + encodeURIComponent(email)
        })
        .then(r => r.json())
        .then(data => {
            msg.style.display = 'block';
            msg.style.color   = data.success ? '#86efac' : '#fca5a5';
            msg.textContent   = data.message;
            if (data.success) this.reset();
        });
    });
    </script>
</body>
</html>
