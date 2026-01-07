<?php
// ============================================
// ไฟล์: admin/users.php
// คำอธิบาย: จัดการผู้ใช้งานระบบ (เฉพาะ Owner)
// ============================================

require_once '../config/database.php';
require_once '../config/session.php';
require_once '../includes/functions.php';
require_once '../models/User.php';

requireRole('owner'); // เฉพาะ Owner เท่านั้น

$database = new Database();
$db = $database->getConnection();
$user = new User($db);

$message = '';
$messageType = '';

// เพิ่มผู้ใช้ใหม่
if (isset($_POST['add_user'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $full_name = trim($_POST['full_name']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $role = $_POST['role'];
    
    if (strlen($password) < 6) {
        $message = 'รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร';
        $messageType = 'danger';
    } else {
        $user_id = $user->create($username, $password, $full_name, $phone, $role);
        
        if ($user_id) {
            // อัปเดท email
            $user->update($user_id, ['email' => $email]);
            
            $message = "เพิ่มผู้ใช้สำเร็จ! Username: <strong>{$username}</strong>";
            $messageType = 'success';
        } else {
            $message = 'Username นี้ถูกใช้งานแล้ว';
            $messageType = 'danger';
        }
    }
}

// แก้ไขผู้ใช้
if (isset($_POST['edit_user'])) {
    $data = [
        'full_name' => $_POST['full_name'],
        'phone' => $_POST['phone'],
        'email' => $_POST['email'],
        'role' => $_POST['role'],
        'is_active' => isset($_POST['is_active']) ? 1 : 0
    ];
    
    if ($user->update($_POST['user_id'], $data)) {
        $message = 'แก้ไขข้อมูลสำเร็จ!';
        $messageType = 'success';
    } else {
        $message = 'เกิดข้อผิดพลาด';
        $messageType = 'danger';
    }
}

// เปลี่ยนรหัสผ่าน
if (isset($_POST['change_password'])) {
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (strlen($new_password) < 6) {
        $message = 'รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร';
        $messageType = 'danger';
    } elseif ($new_password !== $confirm_password) {
        $message = 'รหัสผ่านไม่ตรงกัน';
        $messageType = 'danger';
    } else {
        if ($user->changePassword($_POST['user_id'], $new_password)) {
            $message = 'เปลี่ยนรหัสผ่านสำเร็จ!';
            $messageType = 'success';
        } else {
            $message = 'เกิดข้อผิดพลาด';
            $messageType = 'danger';
        }
    }
}

// ลบผู้ใช้ (แค่ปิดการใช้งาน)
if (isset($_GET['deactivate'])) {
    $user->update($_GET['deactivate'], ['is_active' => 0]);
    $message = 'ปิดการใช้งานผู้ใช้สำเร็จ';
    $messageType = 'warning';
}

// เปิดการใช้งาน
if (isset($_GET['activate'])) {
    $user->update($_GET['activate'], ['is_active' => 1]);
    $message = 'เปิดการใช้งานผู้ใช้สำเร็จ';
    $messageType = 'success';
}

// ดึงรายการผู้ใช้ทั้งหมด
$users = $user->getAll();

// นับจำนวนตาม Role
$countByRole = [
    'owner' => 0,
    'admin' => 0,
    'member' => 0,
    'inactive' => 0
];

foreach ($users as $u) {
    if ($u['is_active']) {
        $countByRole[$u['role']]++;
    } else {
        $countByRole['inactive']++;
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการผู้ใช้งาน - ระบบจัดการหอพัก</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-color: #7c3aed;
            --secondary-color: #6366f1;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --info-color: #06b6d4;
        }

        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .main-container {
            background: white;
            border-radius: 25px;
            box-shadow: 0 25px 80px rgba(0,0,0,0.35);
            overflow: hidden;
            margin: 2rem auto;
            animation: fadeInUp 0.6s ease-out;
        }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Header Section */
        .header-section {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            padding: 2.5rem;
            position: relative;
            overflow: hidden;
        }

        .header-section::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: pulse 15s infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1) rotate(0deg); }
            50% { transform: scale(1.1) rotate(180deg); }
        }

        .header-content {
            position: relative;
            z-index: 1;
        }

        .header-title {
            font-size: 2.2rem;
            font-weight: 800;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .header-title i {
            font-size: 3rem;
            animation: bounce 2s infinite;
        }

        @keyframes bounce {
            0%, 100% { transform: translateY(0) rotate(0deg); }
            50% { transform: translateY(-15px) rotate(10deg); }
        }

        .btn-add-user {
            background: white;
            color: var(--primary-color);
            border: 2px solid white;
            padding: 0.7rem 1.8rem;
            border-radius: 50px;
            font-weight: 700;
            transition: all 0.4s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.6rem;
        }

        .btn-add-user:hover {
            background: #f0f0f0;
            transform: translateY(-3px) scale(1.05);
            box-shadow: 0 10px 30px rgba(255,255,255,0.4);
            color: var(--secondary-color);
        }

        /* Alert Messages */
        .alert-custom {
            border-radius: 15px;
            padding: 1.2rem 1.5rem;
            border: none;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            animation: slideInDown 0.5s ease-out;
        }

        @keyframes slideInDown {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Stats Cards */
        .stats-section {
            padding: 2.5rem;
            background: linear-gradient(to bottom, #f8f9fa 0%, white 100%);
        }

        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 8px 25px rgba(0,0,0,0.08);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            overflow: hidden;
            cursor: pointer;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, var(--card-color) 0%, var(--card-color-light) 100%);
        }

        .stat-card:hover {
            transform: translateY(-12px) scale(1.02);
            box-shadow: 0 20px 50px rgba(0,0,0,0.15);
        }

        .stat-card.card-owner {
            --card-color: #ef4444;
            --card-color-light: #f87171;
        }

        .stat-card.card-admin {
            --card-color: var(--primary-color);
            --card-color-light: var(--secondary-color);
        }

        .stat-card.card-member {
            --card-color: var(--success-color);
            --card-color-light: #34d399;
        }

        .stat-card.card-inactive {
            --card-color: #6b7280;
            --card-color-light: #9ca3af;
        }

        .stat-icon {
            width: 70px;
            height: 70px;
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            margin-bottom: 1.2rem;
            background: linear-gradient(135deg, var(--card-color) 0%, var(--card-color-light) 100%);
            color: white;
            box-shadow: 0 8px 20px rgba(0,0,0,0.2);
            transition: all 0.3s ease;
        }

        .stat-card:hover .stat-icon {
            transform: rotate(360deg) scale(1.1);
        }

        .stat-label {
            font-size: 1rem;
            color: #6b7280;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .stat-value {
            font-size: 3rem;
            font-weight: 800;
            background: linear-gradient(135deg, var(--card-color) 0%, var(--card-color-light) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            line-height: 1;
        }

        .stat-subtext {
            font-size: 0.9rem;
            color: #9ca3af;
            margin-top: 0.3rem;
        }

        /* Table Section */
        .table-section {
            padding: 0 2.5rem 2.5rem;
        }

        .table-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
        }

        .table-card-header {
            background: linear-gradient(135deg, #1f2937 0%, #374151 100%);
            color: white;
            padding: 1.5rem 2rem;
        }

        .table-card-header h5 {
            margin: 0;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }

        .table thead {
            background: linear-gradient(135deg, #f3f4f6 0%, #e5e7eb 100%);
        }

        .table thead th {
            padding: 1.2rem 1rem;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.8rem;
            letter-spacing: 0.5px;
            color: #374151;
            border: none;
        }

        .table tbody tr {
            transition: all 0.3s ease;
            border-bottom: 1px solid #e5e7eb;
        }

        .table tbody tr:hover {
            background: linear-gradient(to right, #f9fafb 0%, #ffffff 100%);
            transform: scale(1.002);
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
        }

        .table tbody td {
            padding: 1.2rem 1rem;
            vertical-align: middle;
        }

        /* Badges */
        .badge-custom {
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-weight: 700;
            font-size: 0.85rem;
            letter-spacing: 0.3px;
        }

        .badge-owner {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: white;
            box-shadow: 0 3px 10px rgba(239, 68, 68, 0.3);
        }

        .badge-admin {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            box-shadow: 0 3px 10px rgba(124, 58, 237, 0.3);
        }

        .badge-member {
            background: linear-gradient(135deg, var(--success-color) 0%, #059669 100%);
            color: white;
            box-shadow: 0 3px 10px rgba(16, 185, 129, 0.3);
        }

        .badge-active {
            background: linear-gradient(135deg, #34d399 0%, #10b981 100%);
            color: white;
        }

        .badge-inactive {
            background: linear-gradient(135deg, #9ca3af 0%, #6b7280 100%);
            color: white;
        }

        .badge-you {
            background: linear-gradient(135deg, #06b6d4 0%, #0891b2 100%);
            color: white;
            font-size: 0.7rem;
            padding: 0.3rem 0.6rem;
            margin-left: 0.5rem;
        }

        /* Action Buttons */
        .btn-action {
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            font-size: 0.85rem;
        }

        .btn-edit {
            background: linear-gradient(135deg, var(--info-color) 0%, #0891b2 100%);
            color: white;
        }

        .btn-edit:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(6, 182, 212, 0.4);
            color: white;
        }

        .btn-password {
            background: linear-gradient(135deg, var(--warning-color) 0%, #d97706 100%);
            color: white;
        }

        .btn-password:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(245, 158, 11, 0.4);
            color: white;
        }

        .btn-deactivate {
            background: linear-gradient(135deg, var(--danger-color) 0%, #dc2626 100%);
            color: white;
        }

        .btn-deactivate:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(239, 68, 68, 0.4);
            color: white;
        }

        .btn-activate {
            background: linear-gradient(135deg, var(--success-color) 0%, #059669 100%);
            color: white;
        }

        .btn-activate:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(16, 185, 129, 0.4);
            color: white;
        }

        /* Modal Styling */
        .modal-content {
            border-radius: 20px;
            border: none;
            overflow: hidden;
        }

        .modal-header {
            padding: 1.5rem 2rem;
            border: none;
        }

        .modal-header.bg-primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%) !important;
        }

        .modal-header.bg-info {
            background: linear-gradient(135deg, var(--info-color) 0%, #0891b2 100%) !important;
        }

        .modal-header.bg-warning {
            background: linear-gradient(135deg, var(--warning-color) 0%, #d97706 100%) !important;
        }

        .modal-body {
            padding: 2rem;
        }

        .modal-footer {
            padding: 1.5rem 2rem;
            border: none;
            background: #f9fafb;
        }

        .form-label {
            font-weight: 600;
            color: #374151;
            margin-bottom: 0.5rem;
        }

        .form-control, .form-select {
            border-radius: 12px;
            border: 2px solid #e5e7eb;
            padding: 0.75rem 1rem;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 4px rgba(124, 58, 237, 0.1);
        }

        .form-check-input:checked {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }

        /* Search Box */
        .search-box {
            position: relative;
            margin-bottom: 1.5rem;
        }

        .search-box input {
            width: 100%;
            padding: 0.9rem 1.2rem 0.9rem 3rem;
            border: 2px solid #e5e7eb;
            border-radius: 50px;
            transition: all 0.3s ease;
        }

        .search-box input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 4px rgba(124, 58, 237, 0.1);
        }

        .search-box i {
            position: absolute;
            left: 1.2rem;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
            font-size: 1.1rem;
        }

        @media (max-width: 768px) {
            .header-section { padding: 1.5rem; }
            .stats-section, .table-section { padding: 1.5rem; }
            .header-title { font-size: 1.6rem; }
            .stat-value { font-size: 2.2rem; }
            .btn-action { font-size: 0.75rem; padding: 0.4rem 0.8rem; }
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <div class="container-fluid">
        <div class="main-container">
            <!-- Header Section -->
            <div class="header-section">
                <div class="header-content">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                        <h2 class="header-title">
                            <i class="bi bi-person-gear"></i>
                            จัดการผู้ใช้งานระบบ
                        </h2>
                        <button type="button" class="btn-add-user" data-bs-toggle="modal" data-bs-target="#addUserModal">
                            <i class="bi bi-person-plus-fill"></i>
                            เพิ่มผู้ใช้ใหม่
                        </button>
                    </div>
                </div>
            </div>

            <!-- Alert Messages -->
            <?php if ($message): ?>
            <div style="padding: 2rem 2.5rem 0;">
                <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show alert-custom">
                    <?php echo $message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            </div>
            <?php endif; ?>

            <!-- Stats Section -->
            <div class="stats-section">
                <div class="row g-4">
                    <div class="col-lg-3 col-md-6">
                        <div class="stat-card card-owner">
                            <div class="stat-icon">
                                <i class="bi bi-shield-fill-check"></i>
                            </div>
                            <div class="stat-label">Owner</div>
                            <div class="stat-value"><?php echo $countByRole['owner']; ?></div>
                            <div class="stat-subtext">เจ้าของหอพัก</div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <div class="stat-card card-admin">
                            <div class="stat-icon">
                                <i class="bi bi-person-fill-gear"></i>
                            </div>
                            <div class="stat-label">Admin</div>
                            <div class="stat-value"><?php echo $countByRole['admin']; ?></div>
                            <div class="stat-subtext">ผู้ดูแลระบบ</div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <div class="stat-card card-member">
                            <div class="stat-icon">
                                <i class="bi bi-people-fill"></i>
                            </div>
                            <div class="stat-label">Member</div>
                            <div class="stat-value"><?php echo $countByRole['member']; ?></div>
                            <div class="stat-subtext">ผู้เช่า</div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <div class="stat-card card-inactive">
                            <div class="stat-icon">
                                <i class="bi bi-person-fill-slash"></i>
                            </div>
                            <div class="stat-label">ปิดใช้งาน</div>
                            <div class="stat-value"><?php echo $countByRole['inactive']; ?></div>
                            <div class="stat-subtext">Inactive</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Table Section -->
            <div class="table-section">
                <!-- Search Box -->
                <div class="search-box">
                    <i class="bi bi-search"></i>
                    <input type="text" id="searchInput" class="form-control" placeholder="ค้นหาผู้ใช้ ชื่อ Username เบอร์โทร หรือ Email...">
                </div>

                <div class="table-card">
                    <div class="table-card-header">
                        <h5>
                            <i class="bi bi-people-fill"></i>
                            รายชื่อผู้ใช้ทั้งหมด (<?= count($users) ?> คน)
                        </h5>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0" id="usersTable">
                            <thead>
                                <tr>
                                    <th><i class="bi bi-person-badge"></i> Username</th>
                                    <th><i class="bi bi-person"></i> ชื่อ-นามสกุล</th>
                                    <th><i class="bi bi-telephone"></i> เบอร์โทร</th>
                                    <th><i class="bi bi-envelope"></i> Email</th>
                                    <th><i class="bi bi-shield"></i> Role</th>
                                    <th><i class="bi bi-flag"></i> สถานะ</th>
                                    <th><i class="bi bi-calendar"></i> สร้างเมื่อ</th>
                                    <th><i class="bi bi-gear"></i> จัดการ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $u): ?>
                                    <tr class="user-row <?php echo !$u['is_active'] ? 'table-light' : ''; ?>">
                                        <td>
                                            <strong><?php echo $u['username']; ?></strong>
                                            <?php if ($u['user_id'] == $_SESSION['user_id']): ?>
                                                <span class="badge-custom badge-you">คุณ</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><strong><?php echo $u['full_name']; ?></strong></td>
                                        <td>
                                            <?php if($u['phone']): ?>
                                                <a href="tel:<?= $u['phone'] ?>" style="color: #6b7280; text-decoration: none;">
                                                    <i class="bi bi-telephone-fill"></i> <?php echo $u['phone']; ?>
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if($u['email']): ?>
                                                <a href="mailto:<?= $u['email'] ?>" style="color: #6b7280; text-decoration: none;">
                                                    <i class="bi bi-envelope-fill"></i> <?php echo $u['email']; ?>
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php
                                            $roleClass = match($u['role']) {
                                                'owner' => 'badge-owner',
                                                'admin' => 'badge-admin',
                                                'member' => 'badge-member',
                                                default => ''
                                            };
                                            $roleNames = [
                                                'owner' => 'Owner',
                                                'admin' => 'Admin',
                                                'member' => 'Member'
                                            ];
                                            ?>
                                            <span class="badge-custom <?php echo $roleClass; ?>">
                                                <?php echo $roleNames[$u['role']]; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($u['is_active']): ?>
                                                <span class="badge-custom badge-active">
                                                    <i class="bi bi-check-circle-fill"></i> ใช้งาน
                                                </span>
                                            <?php else: ?>
                                                <span class="badge-custom badge-inactive">
                                                    <i class="bi bi-x-circle-fill"></i> ปิดใช้งาน
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo date('d/m/Y', strtotime($u['created_at'])); ?></td>
                                        <td>
                                            <div class="d-flex gap-1 flex-wrap">
                                                <button class="btn-action btn-edit" 
                                                        onclick='editUser(<?php echo json_encode($u, JSON_HEX_APOS | JSON_HEX_QUOT); ?>)'>
                                                    <i class="bi bi-pencil-fill"></i> แก้ไข
                                                </button>
                                                <button class="btn-action btn-password" 
                                                        onclick='changePassword(<?php echo $u["user_id"]; ?>, "<?php echo $u["username"]; ?>")'>
                                                    <i class="bi bi-key-fill"></i> รหัส
                                                </button>
                                                <?php if ($u['user_id'] != $_SESSION['user_id']): ?>
                                                    <?php if ($u['is_active']): ?>
                                                        <a href="?deactivate=<?php echo $u['user_id']; ?>" 
                                                           class="btn-action btn-deactivate"Continue8:12 AMonclick="return confirm('ยืนยันการปิดการใช้งาน?')">
<i class="bi bi-x-circle-fill"></i> ปิด
</a>
<?php else: ?>
<a href="?activate=<?php echo $u['user_id']; ?>" 
                                                        class="btn-action btn-activate"
                                                        onclick="return confirm('ยืนยันการเปิดการใช้งาน?')">
<i class="bi bi-check-circle-fill"></i> เปิด
</a>
<?php endif; ?>
<?php endif; ?>
</div>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
</div>
</div>
</div>
</div>
<!-- Modal เพิ่มผู้ใช้ -->
<div class="modal fade" id="addUserModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">
                        <i class="bi bi-person-plus-fill"></i> เพิ่มผู้ใช้ใหม่
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Username <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="username" required placeholder="ตัวอย่าง: john_doe">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" name="password" required placeholder="อย่างน้อย 6 ตัวอักษร">
                        <small class="text-muted"><i class="bi bi-info-circle"></i> อย่างน้อย 6 ตัวอักษร</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">ชื่อ-นามสกุล <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="full_name" required placeholder="ตัวอย่าง: สมชาย ใจดี">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">เบอร์โทร <span class="text-danger">*</span></label>
                        <input type="tel" class="form-control" name="phone" required placeholder="ตัวอย่าง: 0812345678">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" name="email" placeholder="ตัวอย่าง: example@email.com">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Role <span class="text-danger">*</span></label>
                        <select class="form-select" name="role" required>
                            <option value="">-- เลือก Role --</option>
                            <option value="admin">👨‍💼 Admin (ผู้ดูแลระบบ)</option>
                            <option value="member">👤 Member (ผู้เช่า)</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> ยกเลิก
                    </button>
                    <button type="submit" name="add_user" class="btn btn-primary">
                        <i class="bi bi-check-circle"></i> บันทึก
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal แก้ไขผู้ใช้ -->
<div class="modal fade" id="editUserModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="user_id" id="edit_user_id">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title">
                        <i class="bi bi-pencil-fill"></i> แก้ไขข้อมูลผู้ใช้
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" class="form-control" id="edit_username" readonly style="background: #f3f4f6;">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">ชื่อ-นามสกุล <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="full_name" id="edit_full_name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">เบอร์โทร <span class="text-danger">*</span></label>
                        <input type="tel" class="form-control" name="phone" id="edit_phone" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" name="email" id="edit_email">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Role <span class="text-danger">*</span></label>
                        <select class="form-select" name="role" id="edit_role" required>
                            <option value="owner">👑 Owner (เจ้าของหอพัก)</option>
                            <option value="admin">👨‍💼 Admin (ผู้ดูแลระบบ)</option>
                            <option value="member">👤 Member (ผู้เช่า)</option>
                        </select>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="is_active" id="edit_is_active" value="1">
                        <label class="form-check-label" for="edit_is_active">
                            <i class="bi bi-check-circle-fill text-success"></i> เปิดการใช้งาน
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> ยกเลิก
                    </button>
                    <button type="submit" name="edit_user" class="btn btn-info text-white">
                        <i class="bi bi-check-circle"></i> บันทึกการแก้ไข
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal เปลี่ยนรหัสผ่าน -->
<div class="modal fade" id="changePasswordModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="user_id" id="pwd_user_id">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title">
                        <i class="bi bi-key-fill"></i> เปลี่ยนรหัสผ่าน
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info border-0" style="background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);">
                        <strong><i class="bi bi-person-badge"></i> Username:</strong> <span id="pwd_username"></span>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">รหัสผ่านใหม่ <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" name="new_password" required placeholder="อย่างน้อย 6 ตัวอักษร">
                        <small class="text-muted"><i class="bi bi-info-circle"></i> อย่างน้อย 6 ตัวอักษร</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">ยืนยันรหัสผ่าน <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" name="confirm_password" required placeholder="พิมพ์รหัสผ่านอีกครั้ง">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> ยกเลิก
                    </button>
                    <button type="submit" name="change_password" class="btn btn-warning">
                        <i class="bi bi-key-fill"></i> เปลี่ยนรหัสผ่าน
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function editUser(user) {
        document.getElementById('edit_user_id').value = user.user_id;
        document.getElementById('edit_username').value = user.username;
        document.getElementById('edit_full_name').value = user.full_name;
        document.getElementById('edit_phone').value = user.phone || '';
        document.getElementById('edit_email').value = user.email || '';
        document.getElementById('edit_role').value = user.role;
        document.getElementById('edit_is_active').checked = user.is_active == 1;
        
        new bootstrap.Modal(document.getElementById('editUserModal')).show();
    }

    function changePassword(userId, username) {
        document.getElementById('pwd_user_id').value = userId;
        document.getElementById('pwd_username').textContent = username;
        
        new bootstrap.Modal(document.getElementById('changePasswordModal')).show();
    }

    // Search functionality
    document.getElementById('searchInput').addEventListener('input', function(e) {
        const searchTerm = e.target.value.toLowerCase();
        const rows = document.querySelectorAll('.user-row');
        
        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(searchTerm) ? '' : 'none';
        });
    });
</script>
</body>
</html>
```