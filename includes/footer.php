    </main>
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3 data-i18n="brand"><i class="fas fa-heart"></i> CareGiver</h3>
                    <p>Your trusted platform for professional care services.</p>
                </div>
                <div class="footer-section">
                    <h4 data-i18n="footer.quick_links">Quick Links</h4>
                    <ul>
                        <li><a href="<?php echo BASE_URL; ?>" data-i18n="nav.home">Home</a></li>
                        <li><a href="<?php echo BASE_URL; ?>pages/services.php" data-i18n="nav.services">Services</a></li>
                        <li><a href="<?php echo BASE_URL; ?>pages/about.php" data-i18n="nav.about">About Us</a></li>
                        <li><a href="<?php echo BASE_URL; ?>pages/contact.php" data-i18n="nav.contact">Contact</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h4 data-i18n="footer.services">Services</h4>
                    <ul>
                        <li><a href="#">Child Care</a></li>
                        <li><a href="#">Nursing Care</a></li>
                        <li><a href="#">Elderly Care</a></li>
                        <li><a href="#">Pet Care</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h4 data-i18n="footer.contact_info">Contact Info</h4>
                    <p><i class="fas fa-phone"></i> +1 (555) 123-4567</p>
                    <p><i class="fas fa-envelope"></i> info@caregiver.com</p>
                    <p><i class="fas fa-map-marker-alt"></i> 123 Care Street, City, Country</p>
                </div>
            </div>
            <div class="footer-bottom">
                <p data-i18n="footer.copy">&copy; 2024 CareGiver. All rights reserved.</p>
            </div>
        </div>
    </footer>
    <script src="<?php echo BASE_URL; ?>assets/js/script.js"></script>
    <script src="<?php echo BASE_URL; ?>assets/js/i18n.js"></script>
    <script>document.addEventListener('DOMContentLoaded', function(){ if(window.getCurrentLanguage){ /* i18n auto-initialized on load */ } });</script>
</body>
</html>
