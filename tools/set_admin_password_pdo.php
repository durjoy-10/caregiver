<?php
try {
    $dsn = 'mysql:host=127.0.0.1;dbname=caregiver_db;charset=utf8';
    $user = 'root';
    $pass = '';
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ];
    $pdo = new PDO($dsn, $user, $pass, $options);

    $hash = '$2y$12$/91DAv1PooGmpPEFsqqGjuHR4zwA0cfT9zq.RptIMWjhVpnQ.WQfW';
    $email = 'admin@caregiver.com';

    $stmt = $pdo->prepare('UPDATE admin SET password = :hash WHERE email = :email');
    $stmt->execute([':hash' => $hash, ':email' => $email]);
    echo "Rows affected: " . $stmt->rowCount() . "\n";

    $row = $pdo->prepare('SELECT admin_id, email, password, is_active FROM admin WHERE email = :email');
    $row->execute([':email' => $email]);
    $data = $row->fetch();
    print_r($data);

} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage() . "\n";
}
?>