<?php
require_once '../includes/config.php';
$page_title = isset($lang['about_title']) ? $lang['about_title'] : 'About Us';
?>
<?php include '../includes/header.php'; ?>

<main>
    <section class="hero">
        <div class="container">
            <h1 data-i18n="about_hero_title"><?php echo htmlspecialchars($lang['about_hero_title'] ?? 'About CareGiver'); ?></h1>
            <p data-i18n="about_hero_sub"><?php echo htmlspecialchars($lang['about_hero_sub'] ?? 'Your trusted partner in professional care services'); ?></p>
        </div>
    </section>

    <section class="container" style="margin-bottom: 100px;">
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 40px; align-items: center;">
            <div>
                <h2 data-i18n="who_we_are_title"><?php echo htmlspecialchars($lang['who_we_are_title'] ?? 'Who We Are'); ?></h2>
                <p data-i18n="who_we_are_p1"><?php echo htmlspecialchars($lang['who_we_are_p1'] ?? 'CareGiver is a leading platform that connects users with verified and certified care professionals. We believe that quality care should be accessible, affordable, and reliable for everyone.'); ?></p>
                <p data-i18n="who_we_are_p2"><?php echo htmlspecialchars($lang['who_we_are_p2'] ?? 'Founded in 2024, our mission is to revolutionize the care industry by providing a safe, secure, and user-friendly platform for both service seekers and service providers.'); ?></p>
                <p data-i18n="who_we_are_p3"><?php echo htmlspecialchars($lang['who_we_are_p3'] ?? 'We are committed to ensuring the highest standards of quality, safety, and professionalism in all our services.'); ?></p>
            </div>
            <div style="background-color: var(--light-color); padding: 40px; border-radius: 10px; text-align: center;">
                <h3 style="color: var(--primary-color); font-size: 48px;">1000+</h3>
                <p>Verified Service Providers</p>
                <h3 style="color: var(--primary-color); font-size: 48px;">5000+</h3>
                <p>Happy Customers</p>
                <h3 style="color: var(--primary-color); font-size: 48px;">50000+</h3>
                <p>Completed Services</p>
            </div>
        </div>
    </section>

    <section style="background-color: var(--light-color); padding: 80px 20px; margin-bottom: 100px;">
        <div class="container">
                <h2 style="text-align: center; margin-bottom: 50px;" data-i18n="our_values_title"><?php echo htmlspecialchars($lang['our_values_title'] ?? 'Our Values'); ?></h2>
            <div class="grid grid-3">
                <div style="text-align: center;">
                    <h3 style="color: var(--primary-color); margin-bottom: 10px;">
                        <i class="fas fa-heart" style="font-size: 40px;"></i>
                    </h3>
                    <h4 data-i18n="value_care_title"><?php echo htmlspecialchars($lang['value_care_title'] ?? 'Care & Compassion'); ?></h4>
                    <p data-i18n="value_care_desc"><?php echo htmlspecialchars($lang['value_care_desc'] ?? 'We believe in providing compassionate and personalized care to every individual.'); ?></p>
                </div>
                <div style="text-align: center;">
                    <h3 style="color: var(--primary-color); margin-bottom: 10px;">
                        <i class="fas fa-star" style="font-size: 40px;"></i>
                    </h3>
                    <h4 data-i18n="value_quality_title"><?php echo htmlspecialchars($lang['value_quality_title'] ?? 'Quality & Excellence'); ?></h4>
                    <p data-i18n="value_quality_desc"><?php echo htmlspecialchars($lang['value_quality_desc'] ?? 'We maintain the highest standards of quality in all our services and operations.'); ?></p>
                </div>
                <div style="text-align: center;">
                    <h3 style="color: var(--primary-color); margin-bottom: 10px;">
                        <i class="fas fa-handshake" style="font-size: 40px;"></i>
                    </h3>
                    <h4 data-i18n="value_trust_title"><?php echo htmlspecialchars($lang['value_trust_title'] ?? 'Trust & Integrity'); ?></h4>
                    <p data-i18n="value_trust_desc"><?php echo htmlspecialchars($lang['value_trust_desc'] ?? 'We operate with complete transparency and integrity in all our dealings.'); ?></p>
                </div>
            </div>
        </div>
    </section>
</main>

<?php include '../includes/footer.php'; ?>
