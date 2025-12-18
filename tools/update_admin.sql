UPDATE admin SET password = '$2y$12$/91DAv1PooGmpPEFsqqGjuHR4zwA0cfT9zq.RptIMWjhVpnQ.WQfW' WHERE email = 'admin@caregiver.com';
SELECT admin_id, email, password, is_active FROM admin WHERE email = 'admin@caregiver.com';
