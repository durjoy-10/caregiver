<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
$page_title = 'Home';
?>
<?php include 'includes/header.php'; ?>

<main>
    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <h1><?php echo htmlspecialchars($lang['brand'] ?? 'CareGiver'); ?></h1>
            <p><?php echo htmlspecialchars($lang['search_placeholder'] ?? 'Find professional care services near you'); ?></p>
            <div class="hero-buttons">
                <a href="pages/services.php" class="btn btn-primary"><?php echo htmlspecialchars($lang['btn_browse_services'] ?? 'Browse Services'); ?></a>
                <?php if (!isUserLoggedIn() && !isProviderLoggedIn()): ?>
                    <a href="pages/user-login.php" class="btn btn-outline"><?php echo htmlspecialchars($lang['btn_get_started'] ?? 'Get Started as User'); ?></a>
                    <a href="pages/provider-login.php" class="btn btn-outline"><?php echo htmlspecialchars($lang['btn_join_provider'] ?? 'Join as Provider'); ?></a>
                <?php else: ?>
                    <a href="pages/services.php" class="btn btn-outline"><?php echo htmlspecialchars($lang['btn_explore'] ?? 'Explore More'); ?></a>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Services Section -->
    <section class="container" style="margin: 100px auto; padding: 0 20px;">
        <div class="section-title">
            <h2>Our Services</h2>
            <p>Comprehensive care solutions tailored to your needs</p>
        </div>
        <div class="grid grid-3">
            <div class="card service-card">
                <div class="service-icon">
                    <i class="fas fa-child"></i>
                </div>
                <h3>Child Care</h3>
                <p>Professional childcare services for infants and young children. Trained and certified caregivers ensuring safe and nurturing environment.</p>
                <?php if (isUserLoggedIn()): ?>
                    <a href="<?php echo BASE_URL; ?>pages/services.php" class="btn btn-primary" style="margin-top: 15px;">Book Now</a>
                <?php else: ?>
                    <a href="<?php echo BASE_URL; ?>pages/user-login.php" class="btn btn-primary" style="margin-top: 15px;">Book Now</a>
                <?php endif; ?>
            </div>
            <div class="card service-card">
                <div class="service-icon">
                    <i class="fas fa-heartbeat"></i>
                </div>
                <h3>Nursing Care</h3>
                <p>Professional nursing and healthcare services provided by qualified healthcare professionals with extensive experience.</p>
                <?php if (isUserLoggedIn()): ?>
                    <a href="<?php echo BASE_URL; ?>pages/services.php" class="btn btn-primary" style="margin-top: 15px;">Book Now</a>
                <?php else: ?>
                    <a href="<?php echo BASE_URL; ?>pages/user-login.php" class="btn btn-primary" style="margin-top: 15px;">Book Now</a>
                <?php endif; ?>
            </div>
            <div class="card service-card">
                <div class="service-icon">
                    <i class="fas fa-user-md"></i>
                </div>
                <h3>Elderly Care</h3>
                <p>Specialized care for elderly and senior citizens with compassion and professional expertise. Health monitoring included.</p>
                <?php if (isUserLoggedIn()): ?>
                    <a href="<?php echo BASE_URL; ?>pages/services.php" class="btn btn-primary" style="margin-top: 15px;">Book Now</a>
                <?php else: ?>
                    <a href="<?php echo BASE_URL; ?>pages/user-login.php" class="btn btn-primary" style="margin-top: 15px;">Book Now</a>
                <?php endif; ?>
            </div>
            <div class="card service-card">
                <div class="service-icon">
                    <i class="fas fa-paw"></i>
                </div>
                <h3>Pet Care</h3>
                <p>Pet sitting, walking, and care services from experienced and animal-loving professionals. Your pets are in good hands.</p>
                <?php if (isUserLoggedIn()): ?>
                    <a href="<?php echo BASE_URL; ?>pages/services.php" class="btn btn-primary" style="margin-top: 15px;">Book Now</a>
                <?php else: ?>
                    <a href="<?php echo BASE_URL; ?>pages/user-login.php" class="btn btn-primary" style="margin-top: 15px;">Book Now</a>
                <?php endif; ?>
            </div>
            <div class="card service-card">
                <div class="service-icon">
                    <i class="fas fa-broom"></i>
                </div>
                <h3>Housekeeping</h3>
                <p>Professional cleaning and housekeeping services to keep your home clean, organized, and comfortable.</p>
                <?php if (isUserLoggedIn()): ?>
                    <a href="<?php echo BASE_URL; ?>pages/services.php" class="btn btn-primary" style="margin-top: 15px;">Book Now</a>
                <?php else: ?>
                    <a href="<?php echo BASE_URL; ?>pages/user-login.php" class="btn btn-primary" style="margin-top: 15px;">Book Now</a>
                <?php endif; ?>
            </div>
            <div class="card service-card">
                <div class="service-icon">
                    <i class="fas fa-book"></i>
                </div>
                <h3>Tutoring</h3>
                <p>Educational tutoring and academic support from experienced and certified tutors. Personalized learning plans available.</p>
                <?php if (isUserLoggedIn()): ?>
                    <a href="<?php echo BASE_URL; ?>pages/services.php" class="btn btn-primary" style="margin-top: 15px;">Book Now</a>
                <?php else: ?>
                    <a href="<?php echo BASE_URL; ?>pages/user-login.php" class="btn btn-primary" style="margin-top: 15px;">Book Now</a>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Statistics Section -->
    <section style="background-color: white; padding: 80px 20px;">
        <div class="container">
            <div class="section-title">
                <h2>Trusted by Thousands</h2>
                <p>Growing community of satisfied users and service providers</p>
            </div>
            <div class="stats-container">
                <div class="stat-box">
                    <div class="stat-number">10K+</div>
                    <div class="stat-label">Active Users</div>
                </div>
                <div class="stat-box">
                    <div class="stat-number">2.5K+</div>
                    <div class="stat-label">Verified Providers</div>
                </div>
                <div class="stat-box">
                    <div class="stat-number">50K+</div>
                    <div class="stat-label">Services Completed</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Why Choose Us Section -->
    <section style="background-color: var(--light-color); padding: 80px 20px;">
        <div class="container">
            <div class="section-title">
                <h2>Why Choose CareGiver?</h2>
                <p>Excellence in care, professionalism, and trust</p>
            </div>
            <div class="grid grid-3">
                <div class="feature-item">
                    <div class="feature-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <h4>Verified Professionals</h4>
                    <p>All our service providers are thoroughly verified, certified, and background-checked for your peace of mind.</p>
                </div>
                <div class="feature-item">
                    <div class="feature-icon">
                        <i class="fas fa-lock"></i>
                    </div>
                    <h4>100% Secure</h4>
                    <p>Your personal data and transactions are completely secure with industry-leading encryption and safety measures.</p>
                </div>
                <div class="feature-item">
                    <div class="feature-icon">
                        <i class="fas fa-headset"></i>
                    </div>
                    <h4>24/7 Support</h4>
                    <p>Our dedicated support team is available round the clock to assist you with any questions or concerns.</p>
                </div>
                <div class="feature-item">
                    <div class="feature-icon">
                        <i class="fas fa-star"></i>
                    </div>
                    <h4>Top Rated</h4>
                    <p>Read reviews from thousands of satisfied customers and choose the best providers for your needs.</p>
                </div>
                <div class="feature-item">
                    <div class="feature-icon">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                    <h4>Best Prices</h4>
                    <p>Competitive pricing with transparent billing. No hidden charges, just quality care at fair rates.</p>
                </div>
                <div class="feature-item">
                    <div class="feature-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <h4>Easy Booking</h4>
                    <p>Simple and quick booking process. Schedule services in just a few clicks with instant confirmation.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Testimonials Section -->
    <section class="testimonial-section">
        <div class="container">
            <div class="section-title">
                <h2>What Our Users Say</h2>
                <p>Real experiences from real customers</p>
            </div>
            <div class="grid grid-3">
                <div class="testimonial-card">
                    <div class="star-rating">
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                    </div>
                    <div class="testimonial-text">
                        "CareGiver has been a lifesaver! Finding reliable childcare was so difficult until I discovered this platform. The providers are professional and trustworthy."
                    </div>
                    <div class="testimonial-author">Sarah Johnson</div>
                    <div class="testimonial-role">Working Parent</div>
                </div>
                <div class="testimonial-card">
                    <div class="star-rating">
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                    </div>
                    <div class="testimonial-text">
                        "The nursing care service helped my elderly father recover smoothly. The caregivers were compassionate and well-trained. Highly recommended!"
                    </div>
                    <div class="testimonial-author">Michael Chen</div>
                    <div class="testimonial-role">Family Member</div>
                </div>
                <div class="testimonial-card">
                    <div class="star-rating">
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                    </div>
                    <div class="testimonial-text">
                        "As a service provider, CareGiver gave me the opportunity to expand my client base and earn more. The platform is easy to use and professional."
                    </div>
                    <div class="testimonial-author">Emily Rodriguez</div>
                    <div class="testimonial-role">Care Provider</div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section style="background: linear-gradient(135deg, var(--primary-color), var(--secondary-color)); padding: 80px 20px; color: white; text-align: center;">
        <div class="container">
            <h2 style="font-size: 42px; margin-bottom: 20px; animation: fadeInDown 0.8s ease-out;">Ready to Get Started?</h2>
            <p style="font-size: 18px; margin-bottom: 40px; animation: fadeInDown 1s ease-out 0.2s both;">Join thousands of users finding quality care services today</p>
            <div style="animation: fadeInUp 1s ease-out 0.4s both;">
                <?php if (!isUserLoggedIn() && !isProviderLoggedIn()): ?>
                    <a href="pages/user-login.php" class="btn btn-outline" style="margin-right: 15px;">User Login</a>
                    <a href="pages/provider-login.php" class="btn btn-outline">Provider Login</a>
                <?php endif; ?>
            </div>
        </div>
    </section>
</main>

<?php include 'includes/footer.php'; ?>
