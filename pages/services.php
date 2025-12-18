<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
$page_title = isset($lang['services_title']) ? $lang['services_title'] : 'Services';

// Function to get reviews for a provider
function getProviderReviews($provider_id, $conn, $limit = 3) {
    $stmt = $conn->prepare("SELECT r.*, u.first_name, u.last_name, u.profile_pic FROM reviews r JOIN users u ON r.user_id = u.user_id WHERE r.provider_id = ? ORDER BY r.created_at DESC LIMIT ?");
    $stmt->bind_param('ii', $provider_id, $limit);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Function to get approved providers for a service
function getApprovedProvidersForService($service_id, $conn, $filters = []) {
    // Base query
    $sql = "SELECT sp.*, GROUP_CONCAT(s.service_id) as service_ids FROM service_providers sp
            LEFT JOIN provider_services ps ON sp.provider_id = ps.provider_id
            LEFT JOIN services s ON ps.service_id = s.service_id
            WHERE sp.status = 'approved' AND sp.is_active = TRUE
            AND (ps.service_id = ? OR sp.provider_id IN (
                SELECT provider_id FROM provider_services WHERE service_id = ?
            ))";

    $types = 'ii';
    $params = [$service_id, $service_id];

    // Apply filters: place (city/address), min_price, max_price, min_rating
    if (!empty($filters['place'])) {
        $sql .= " AND (sp.city LIKE ? OR sp.address LIKE ?)";
        $placeLike = '%' . $filters['place'] . '%';
        $types .= 'ss';
        $params[] = $placeLike;
        $params[] = $placeLike;
    }

    if (isset($filters['min_price']) && is_numeric($filters['min_price'])) {
        $sql .= " AND sp.hourly_rate >= ?";
        $types .= 'd';
        $params[] = floatval($filters['min_price']);
    }

    if (isset($filters['max_price']) && is_numeric($filters['max_price'])) {
        $sql .= " AND sp.hourly_rate <= ?";
        $types .= 'd';
        $params[] = floatval($filters['max_price']);
    }

    if (isset($filters['min_rating']) && is_numeric($filters['min_rating'])) {
        $sql .= " AND sp.rating >= ?";
        $types .= 'd';
        $params[] = floatval($filters['min_rating']);
    }

    $sql .= " GROUP BY sp.provider_id ORDER BY sp.rating DESC";

    $stmt = $conn->prepare($sql);
    if ($stmt === false) return [];

    // bind params dynamically
    if (!empty($params)) {
        $bindNames[] = $types;
        for ($i = 0; $i < count($params); $i++) {
            $bindNames[] = &$params[$i];
        }
        call_user_func_array([$stmt, 'bind_param'], $bindNames);
    }

    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
?>
<?php include '../includes/header.php'; ?>

<main>
    <section class="hero">
        <div class="container">
            <h1 data-i18n="services_title"><?php echo htmlspecialchars($lang['services_title'] ?? 'Our Services'); ?></h1>
            <p data-i18n="services_subtitle"><?php echo htmlspecialchars($lang['services_subtitle'] ?? 'Choose from our comprehensive range of professional care services'); ?></p>
        </div>
    </section>

    <section class="container" style="margin-bottom: 100px; padding: 20px;">
        <?php
        // Collect filters from GET
        $filter_category = isset($_GET['category']) ? intval($_GET['category']) : 0;
        $filter_place = isset($_GET['place']) ? sanitize($_GET['place']) : '';
        $filter_min_price = isset($_GET['min_price']) ? floatval($_GET['min_price']) : null;
        $filter_max_price = isset($_GET['max_price']) ? floatval($_GET['max_price']) : null;
        $filter_min_rating = isset($_GET['min_rating']) ? floatval($_GET['min_rating']) : null;
        ?>

        <!-- Filters -->
        <form method="GET" style="display:flex; gap:12px; flex-wrap:wrap; margin-bottom:20px; align-items:center;">
            <select name="category" style="padding:8px; border-radius:6px;">
                <option value="0"><?php echo htmlspecialchars($lang['all_categories'] ?? 'All Categories'); ?></option>
                <?php foreach ($services as $sopt): ?>
                    <option value="<?php echo $sopt['service_id']; ?>" <?php echo ($filter_category == $sopt['service_id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($sopt['service_name']); ?></option>
                <?php endforeach; ?>
            </select>

            <input type="text" name="place" placeholder="Place / City" value="<?php echo htmlspecialchars($filter_place); ?>" style="padding:8px; border-radius:6px; min-width:180px;">

            <input type="number" name="min_price" placeholder="Min price" step="0.01" value="<?php echo isset($filter_min_price) ? htmlspecialchars($filter_min_price) : ''; ?>" style="padding:8px; border-radius:6px; width:120px;">
            <input type="number" name="max_price" placeholder="Max price" step="0.01" value="<?php echo isset($filter_max_price) ? htmlspecialchars($filter_max_price) : ''; ?>" style="padding:8px; border-radius:6px; width:120px;">

            <select name="min_rating" style="padding:8px; border-radius:6px; width:120px;">
                <option value=""><?php echo htmlspecialchars($lang['min_rating'] ?? 'Min Rating'); ?></option>
                <?php for ($r = 5; $r >= 1; $r--): ?>
                    <option value="<?php echo $r; ?>" <?php echo ($filter_min_rating == $r) ? 'selected' : ''; ?>><?php echo $r; ?>+</option>
                <?php endfor; ?>
            </select>

            <button type="submit" class="btn btn-primary" style="padding:8px 14px; border-radius:6px;">Search</button>
            <a href="<?php echo BASE_URL; ?>pages/services.php" class="btn btn-secondary" style="padding:8px 10px; border-radius:6px;">Reset</a>
        </form>
        <?php
        $services = getAllServices($conn);
        foreach ($services as $service):
            // If category filter is set, skip other services
            if ($filter_category && $filter_category !== intval($service['service_id'])) continue;
            // Build provider filters
            $providerFilters = [];
            if ($filter_place) $providerFilters['place'] = $filter_place;
            if ($filter_min_price !== null) $providerFilters['min_price'] = $filter_min_price;
            if ($filter_max_price !== null) $providerFilters['max_price'] = $filter_max_price;
            if ($filter_min_rating !== null) $providerFilters['min_rating'] = $filter_min_rating;
        ?>
            <div style="margin-bottom: 60px;">
                <h2 style="font-size: 32px; margin-bottom: 30px; color: var(--primary-color); text-align: center;">
                    <i class="fas fa-<?php echo str_replace(['child-care', 'nursing', 'elderly-care', 'pet-care', 'housekeeping', 'tutoring', 'fitness'], ['child', 'heartbeat', 'user-md', 'paw', 'broom', 'book', 'dumbbell'], $service['icon']); ?>"></i>
                    <?php echo $service['service_name']; ?>
                </h2>
                <p style="text-align: center; color: #666; margin-bottom: 40px; font-size: 16px;">
                    <?php echo $service['description']; ?>
                </p>

                <div class="grid grid-2" style="gap: 30px;">
                    <?php
                    // Get approved providers for this service (use helper to ensure consistent results)
                    $service_providers = getApprovedProvidersForService($service['service_id'], $conn, $providerFilters);

                    if (empty($service_providers)) {
                        echo '<p style="text-align:center; color:#999; width:100%;">' . htmlspecialchars($lang['no_providers_found'] ?? 'No providers available for this service yet.') . '</p>';
                    } else {
                        foreach ($service_providers as $provider):
                    ?>
                        <div class="card provider-card" style="border-radius: 15px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
                            <!-- Provider Header -->
                            <div style="background: linear-gradient(135deg, var(--primary-color), var(--secondary-color)); padding: 30px 20px; text-align: center; color: white;">
                                <?php
                                // Display provider profile picture or default avatar
                                $profile_pic = !empty($provider['profile_pic']) ? BASE_URL . 'assets/images/profiles/' . $provider['profile_pic'] : null;
                                if ($profile_pic && file_exists($_SERVER['DOCUMENT_ROOT'] . '/caregiver/assets/images/profiles/' . $provider['profile_pic'])) {
                                    echo '<div style="width: 80px; height: 80px; margin: 0 auto 15px; border-radius: 50%; overflow: hidden; border: 4px solid white;">';
                                    echo '<img src="' . $profile_pic . '" alt="' . htmlspecialchars($provider['first_name']) . '" style="width: 100%; height: 100%; object-fit: cover;">';
                                    echo '</div>';
                                } else {
                                    echo '<div style="font-size: 60px; margin-bottom: 15px;">👤</div>';
                                }
                                ?>
                                <h3 style="margin: 0; font-size: 24px; color: white;"><?php echo htmlspecialchars($provider['first_name'] . ' ' . $provider['last_name']); ?></h3>
                            </div>

                            <!-- Provider Details -->
                            <div class="card-body">
                                <!-- Rating -->
                                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid var(--light-color);">
                                    <div>
                                        <div style="color: #f39c12; font-size: 20px; margin-bottom: 5px;">
                                            <?php
                                            $rating = isset($provider['rating']) ? $provider['rating'] : 0;
                                            for ($i = 0; $i < floor($rating); $i++) {
                                                echo '<i class="fas fa-star"></i>';
                                            }
                                            if ($rating % 1 >= 0.5) {
                                                echo '<i class="fas fa-star-half-alt"></i>';
                                            }
                                            ?>
                                        </div>
                                        <div style="color: #666; font-size: 14px;">
                                            <strong><?php echo number_format($rating, 1); ?>/5</strong>
                                        </div>
                                    </div>
                                </div>

                                <!-- Address -->
                                <p style="color: #555; margin-bottom: 15px; line-height: 1.6;">
                                    <i class="fas fa-map-marker-alt" style="color: var(--primary-color); margin-right: 8px;"></i>
                                    <strong><?php echo htmlspecialchars($provider['address']) . ', ' . htmlspecialchars($provider['city']); ?></strong>
                                </p>

                                <!-- Experience -->
                                <div style="background-color: var(--light-color); padding: 12px 15px; border-radius: 8px; margin-bottom: 15px;">
                                    <p style="margin: 0; color: #666;">
                                        <i class="fas fa-briefcase" style="color: var(--primary-color); margin-right: 10px;"></i>
                                        <strong><?php echo $provider['experience_years']; ?> <?php echo htmlspecialchars($lang['experience_label'] ?? 'years experience'); ?></strong>
                                    </p>
                                </div>

                                <!-- Price -->
                                <div style="background-color: #fff3cd; padding: 12px 15px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid var(--warning-color);">
                                    <p style="margin: 0; color: #333;">
                                        <i class="fas fa-tag" style="color: var(--warning-color); margin-right: 10px;"></i>
                                        <strong>৳<?php echo $provider['hourly_rate']; ?><?php echo htmlspecialchars($lang['hourly_price'] ?? '/hour'); ?></strong>
                                    </p>
                                </div>

                                <!-- Buttons -->
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                                    <?php if (isUserLoggedIn()): ?>
                                        <a href="<?php echo BASE_URL; ?>user/book-service.php?provider_id=<?php echo $provider['provider_id']; ?>&service_id=<?php echo $service['service_id']; ?>" class="btn btn-primary" style="margin: 0; width: 100%; text-align: center;" data-i18n="book_service"><?php echo htmlspecialchars($lang['book_service'] ?? 'Book Now'); ?></a>
                                        <button class="btn btn-secondary" onclick="showReviewModal(<?php echo $provider['provider_id']; ?>, '<?php echo htmlspecialchars($provider['first_name'] . ' ' . $provider['last_name']); ?>')" style="margin: 0; width: 100%;" data-i18n="give_review"><?php echo htmlspecialchars($lang['give_review'] ?? 'Give Review'); ?></button>
                                    <?php else: ?>
                                        <a href="<?php echo BASE_URL; ?>pages/user-login.php" class="btn btn-primary" style="margin: 0; width: 100%; text-align: center;" data-i18n="book_service"><?php echo htmlspecialchars($lang['book_service'] ?? 'Book Now'); ?></a>
                                        <a href="<?php echo BASE_URL; ?>pages/user-login.php" class="btn btn-secondary" style="margin: 0; width: 100%; text-align: center;" data-i18n="give_review"><?php echo htmlspecialchars($lang['give_review'] ?? 'Give Review'); ?></a>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Reviews Section -->
                            <div style="background-color: #f8f9fa; padding: 20px; border-top: 2px solid var(--light-color);">
                                <h5 style="margin-bottom: 15px; color: var(--dark-color);" data-i18n="recent_reviews"><?php echo htmlspecialchars($lang['recent_reviews'] ?? 'Recent Reviews'); ?></h5>
                                <div style="max-height: 200px; overflow-y: auto;">
                                    <?php
                                    $provider_reviews = getProviderReviews($provider['provider_id'], $conn, 3);
                                    if (!empty($provider_reviews)) {
                                        foreach ($provider_reviews as $review) {
                                    ?>
                                        <div style="background: white; padding: 12px; margin-bottom: 10px; border-radius: 8px; border-left: 3px solid var(--primary-color);">
                                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                                                <strong style="color: var(--dark-color);"><?php echo htmlspecialchars($review['first_name'] . ' ' . $review['last_name']); ?></strong>
                                                <span style="color: #f39c12; font-size: 12px;">
                                                    <?php for ($i = 0; $i < $review['rating']; $i++) echo '<i class="fas fa-star"></i>'; ?>
                                                </span>
                                            </div>
                                            <p style="margin: 0; color: #555; font-size: 13px; line-height: 1.4;">
                                                <?php echo htmlspecialchars($review['comment']); ?>
                                            </p>
                                        </div>
                                    <?php 
                                        }
                                    } else {
                                        echo '<p style="color: #999; text-align: center; padding: 20px 0;" data-i18n="no_reviews">' . htmlspecialchars($lang['no_reviews'] ?? 'No reviews yet') . '</p>';
                                    }
                                    ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; } ?>
                </div>
            </div>
        <?php endforeach; ?>
    </section>

    <!-- Review Modal -->
    <div id="reviewModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
        <div style="background: white; border-radius: 15px; padding: 40px; max-width: 500px; width: 90%; box-shadow: 0 10px 40px rgba(0,0,0,0.3);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
                <h2 id="reviewProviderName" style="margin: 0; color: var(--primary-color);" data-i18n="review_modal_title"><?php echo htmlspecialchars($lang['review_modal_title'] ?? 'Give a Review'); ?></h2>
                <button onclick="closeReviewModal()" style="background: none; border: none; font-size: 28px; cursor: pointer; color: #999;">×</button>
            </div>

            <form id="reviewForm">
                <div class="form-group">
                    <label for="rating" data-i18n="rating_label"><?php echo htmlspecialchars($lang['rating_label'] ?? 'Rating'); ?> *</label>
                    <div style="font-size: 30px; margin: 15px 0;">
                        <span class="rating-star" data-value="1" style="cursor: pointer; color: #ddd; margin-right: 10px;"><i class="fas fa-star"></i></span>
                        <span class="rating-star" data-value="2" style="cursor: pointer; color: #ddd; margin-right: 10px;"><i class="fas fa-star"></i></span>
                        <span class="rating-star" data-value="3" style="cursor: pointer; color: #ddd; margin-right: 10px;"><i class="fas fa-star"></i></span>
                        <span class="rating-star" data-value="4" style="cursor: pointer; color: #ddd; margin-right: 10px;"><i class="fas fa-star"></i></span>
                        <span class="rating-star" data-value="5" style="cursor: pointer; color: #ddd; margin-right: 10px;"><i class="fas fa-star"></i></span>
                    </div>
                    <input type="hidden" id="selectedRating" value="0">
                </div>

                <div class="form-group">
                    <label for="reviewComment" data-i18n="your_opinion"><?php echo htmlspecialchars($lang['your_opinion'] ?? 'Your Opinion'); ?> *</label>
                    <textarea id="reviewComment" name="comment" required placeholder="<?php echo htmlspecialchars($lang['opinion_placeholder'] ?? 'Share your experience...'); ?>" style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-family: inherit; min-height: 120px;"></textarea>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%;" data-i18n="submit_review"><?php echo htmlspecialchars($lang['submit_review'] ?? 'Submit Review'); ?></button>
            </form>
        </div>
    </div>
</main>

<script>
    // Localized suffix for review modal (keeps PHP i18n)
    const reviewForSuffix = <?php echo json_encode($lang['review_for_suffix'] ?? "'s Review"); ?>;

    function showReviewModal(providerId, providerName) {
        document.getElementById('reviewProviderName').textContent = providerName + ' ' + reviewForSuffix;
        document.getElementById('reviewModal').style.display = 'flex';
        document.getElementById('selectedRating').value = 0;
        document.getElementById('selectedRating').dataset.providerId = providerId;
        
        document.querySelectorAll('.rating-star').forEach(star => {
            star.style.color = '#ddd';
        });
    }

    function closeReviewModal() {
        document.getElementById('reviewModal').style.display = 'none';
    }

    document.querySelectorAll('.rating-star').forEach(star => {
        star.addEventListener('click', function() {
            const rating = this.dataset.value;
            document.getElementById('selectedRating').value = rating;
            
            document.querySelectorAll('.rating-star').forEach((s, index) => {
                s.style.color = (index + 1) <= rating ? '#f39c12' : '#ddd';
            });
        });

        star.addEventListener('mouseover', function() {
            const rating = this.dataset.value;
            document.querySelectorAll('.rating-star').forEach((s, index) => {
                s.style.color = (index + 1) <= rating ? '#f39c12' : '#ddd';
            });
        });
    });

    document.getElementById('reviewModal').addEventListener('mouseleave', function() {
        const rating = document.getElementById('selectedRating').value;
        document.querySelectorAll('.rating-star').forEach((s, index) => {
            s.style.color = (index + 1) <= rating ? '#f39c12' : '#ddd';
        });
    });

    document.getElementById('reviewForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const rating = document.getElementById('selectedRating').value;
        const comment = document.getElementById('reviewComment').value;
        
        // Get language strings from PHP lang array (use json_encode to safely pass into JS)
        const selectRatingMsg = <?php echo json_encode($lang['select_rating'] ?? 'Please select a rating'); ?>;
        const enterOpinionMsg = <?php echo json_encode($lang['enter_opinion'] ?? 'Please enter your opinion'); ?>;
        const successMsg = <?php echo json_encode($lang['review_success'] ?? 'Your review has been submitted successfully!'); ?>;
        const errorMsg = <?php echo json_encode($lang['review_error'] ?? 'Error submitting review'); ?>;
        const networkErrorMsg = <?php echo json_encode($lang['network_error'] ?? 'Network error. Please try again.'); ?>;

        if (rating == 0) {
            alert(selectRatingMsg);
            return;
        }

        if (!comment.trim()) {
            alert(enterOpinionMsg);
            return;
        }

        const providerId = document.getElementById('selectedRating').dataset.providerId;
        const formData = new FormData();
        formData.append('provider_id', providerId);
        formData.append('rating', rating);
        formData.append('comment', comment);

        fetch(window.BASE_URL + 'actions/submit_review.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            console.log('submit_review response:', data);
            if (data.success) {
                alert(successMsg);
                closeReviewModal();
                document.getElementById('reviewForm').reset();
                // Update provider rating display
                location.reload();
            } else {
                const detailed = data.error ? (data.error + '\n') : '';
                alert(errorMsg + ': ' + (data.message || 'Unknown error') + '\n' + detailed);
            }
        })
        .catch(err => {
            console.error(err);
            alert(networkErrorMsg);
        });
    });

    document.getElementById('reviewModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeReviewModal();
        }
    });
</script>

<?php include '../includes/footer.php'; ?>
