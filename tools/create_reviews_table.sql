USE caregiver_db;

-- Create reviews table if it does not exist
CREATE TABLE IF NOT EXISTS `reviews` (
  `review_id` INT PRIMARY KEY AUTO_INCREMENT,
  `booking_id` INT DEFAULT NULL,
  `user_id` INT NOT NULL,
  `provider_id` INT NOT NULL,
  `rating` TINYINT NOT NULL,
  `comment` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_reviews_provider` (`provider_id`),
  INDEX `idx_reviews_user` (`user_id`),
  CONSTRAINT `fk_reviews_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings`(`booking_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_reviews_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_reviews_provider` FOREIGN KEY (`provider_id`) REFERENCES `service_providers`(`provider_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Ensure notifications table exists too (used when reviews are submitted)
CREATE TABLE IF NOT EXISTS `notifications` (
  `notification_id` INT PRIMARY KEY AUTO_INCREMENT,
  `recipient_type` ENUM('user','provider') NOT NULL,
  `recipient_id` INT NOT NULL,
  `message` TEXT NOT NULL,
  `is_read` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_notifications_recipient` (`recipient_type`, `recipient_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
