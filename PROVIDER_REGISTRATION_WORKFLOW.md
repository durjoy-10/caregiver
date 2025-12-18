# Service Provider Registration & Approval Workflow

## System Overview
This document describes the complete service provider registration and admin approval workflow implemented for the CareGiver platform.

## Workflow Steps

### 1. Provider Registration (pages/provider-register.php)
- **URL**: `/pages/provider-register.php`
- **Method**: New providers access this form to register
- **Fields Collected**:
  - First Name, Last Name
  - Email (must be unique)
  - Phone Number (Bangladesh format: 01XXXXXXXXX - 11 digits validation)
  - Address & City
  - Years of Experience
  - Hourly Rate (in ৳)
  - Services Offered (checkboxes - at least one required)
  - NID Image (JPG/PNG, max 5MB) - REQUIRED for verification
  - Profile Picture (JPG/PNG, max 2MB) - Optional
  - Password (min 6 characters) & Confirmation

- **Validation**:
  - Phone format: Must match `/^01\d{9}$/` (Bangladesh format)
  - Email uniqueness check
  - Password confirmation
  - NID image upload validation
  - Service selection (minimum 1)

- **Data Saved**:
  - Provider saved to `service_providers` table with:
    - `status` = 'pending' (awaiting admin approval)
    - `is_active` = FALSE (until approved)
    - `nid_image` = uploaded filename in `assets/images/nid/`
    - `profile_pic` = optional uploaded filename in `assets/images/profiles/`
  - Provider services inserted into `provider_services` junction table
  - Email validation happens here (must be unique)

### 2. Admin Review & Approval (admin/pending-providers.php)
- **URL**: `/admin/pending-providers.php`
- **Access**: Admin only (check in header.php admin dropdown)
- **Display**:
  - List of all providers with `status = 'pending'`
  - NID image preview (clickable/zoomable)
  - Provider details:
    - Name, Email, Phone
    - Address, City
    - Experience Years, Hourly Rate
    - Services they offer (comma-separated)
    - Application date

- **Actions**:
  - **Approve Button**: Updates provider status to 'approved' and sets `is_active = TRUE`
  - **Reject Button**: Updates provider status to 'rejected'
    - Optional rejection reason modal (for future use)

### 3. Approval/Rejection Handlers
- **approve_provider.php** (actions/approve_provider.php)
  - POST endpoint
  - Updates: `status = 'approved'`, `is_active = TRUE`
  - Response: JSON success/error

- **reject_provider.php** (actions/reject_provider.php)
  - POST endpoint
  - Updates: `status = 'rejected'`
  - Response: JSON success/error

### 4. Provider Login with Status Check (pages/provider-login.php)
- **URL**: `/pages/provider-login.php`
- **Updated Logic**:
  - After password verification, checks `status` field
  - Only allows login if `status = 'approved'`
  - Error message if `status = 'pending'`: "আপনার অ্যাকাউন্ট এখনও অনুমোদিত হয়নি"
  - Error message if `status = 'rejected'`: Provider cannot login

### 5. Services Page Filtering (pages/services.php)
- **URL**: `/pages/services.php`
- **Updated Logic**:
  - Removed hardcoded provider data array
  - Queries database for providers with `status = 'approved'` AND `is_active = TRUE`
  - Joins with `provider_services` and `services` tables
  - Groups by provider and orders by rating
  - Displays:
    - Provider profile picture (or fallback avatar)
    - Name, Address, City
    - Rating & Reviews
    - Experience Years
    - Hourly Rate
    - Real reviews from database

- **Query**:
  ```sql
  SELECT sp.*, GROUP_CONCAT(DISTINCT s.service_name) as services_offered
  FROM service_providers sp
  LEFT JOIN provider_services ps ON sp.provider_id = ps.provider_id
  LEFT JOIN services s ON ps.service_id = s.service_id
  WHERE sp.status = 'approved' AND sp.is_active = TRUE
  AND ps.service_id = ?
  GROUP BY sp.provider_id
  ORDER BY sp.rating DESC
  ```

## Database Schema Updates

### service_providers Table
```sql
CREATE TABLE service_providers (
    provider_id INT PRIMARY KEY AUTO_INCREMENT,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(15) NOT NULL,
    password VARCHAR(255) NOT NULL,
    address TEXT,
    city VARCHAR(50),
    experience_years INT,
    hourly_rate DECIMAL(10, 2),
    profile_pic VARCHAR(255),
    nid_image VARCHAR(255),                          -- NEW: NID image filename
    status ENUM('pending','approved','rejected') DEFAULT 'pending',  -- NEW: Approval status
    is_active BOOLEAN DEFAULT TRUE,
    rating DECIMAL(3, 2) DEFAULT 0,
    total_reviews INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

## File Structure
```
assets/
  images/
    nid/              -- NID image uploads
    profiles/         -- Profile picture uploads

pages/
  provider-register.php     -- Provider registration form (UPDATED)
  provider-login.php        -- Provider login (UPDATED with status check)
  services.php              -- Services listing (UPDATED to query approved providers)

admin/
  pending-providers.php      -- Admin approval panel (NEW)

actions/
  approve_provider.php       -- Approval handler (NEW)
  reject_provider.php        -- Rejection handler (NEW)
```

## Status Flow
```
Provider Registration (status = 'pending')
           ↓
Admin Review at admin/pending-providers.php
           ↓
    ┌──────┴──────┐
    ↓             ↓
 Approve      Reject
(approved)   (rejected)
    ↓             ↓
Provider can    Cannot
login & appear   login or
on services page appear
```

## Security Features
1. **Phone Validation**: Bangladesh format (01XXXXXXXXX)
2. **File Upload Validation**:
   - NID Image: JPG/PNG only, max 5MB, unique filename with timestamp + random bytes
   - Profile Picture: JPG/PNG only, max 2MB, unique filename
3. **Email Uniqueness**: Checked before insertion
4. **Password Hashing**: Uses `hashPassword()` function from functions.php
5. **Status Checking**: Only approved providers can login and appear on services

## User Journey

### For New Service Providers:
1. Click "Register" on provider login page
2. Fill registration form with NID image upload
3. Submit → status set to 'pending'
4. Receive message: "নিবন্ধন সফল! আপনার আবেদন প্রশাসকের অনুমোদনের জন্য অপেক্ষমাণ।"
5. Cannot login until admin approves
6. Admin reviews NID image and details
7. Admin clicks "Approve" → provider gets activated
8. Provider can now login and appear on services page

### For Admins:
1. Navigate to admin dropdown → "Pending Providers"
2. Review NID image (click to zoom)
3. Review provider details (services, experience, rate)
4. Click "Approve" or "Reject"
5. Approved providers appear on services page
6. Rejected providers cannot login

## Language Support
All forms and messages support Bangla (বাংলা) localization:
- Form labels
- Validation messages
- Success messages
- Error messages

## Testing Checklist
- [ ] Provider registration form accepts all fields
- [ ] Phone validation rejects non-11-digit numbers
- [ ] NID image upload validates file size and type
- [ ] Service selection requires at least one selection
- [ ] New provider status is 'pending'
- [ ] Admin can see pending providers list
- [ ] Admin can approve provider (status → 'approved', is_active → TRUE)
- [ ] Admin can reject provider
- [ ] Approved provider can login
- [ ] Pending/rejected provider cannot login with proper error message
- [ ] Only approved providers appear on services page
- [ ] Services page shows provider profile pictures
- [ ] Services page shows real reviews from database
- [ ] Provider ratings calculated from reviews
