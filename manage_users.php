<?php
// manage_users.php - Admin user management
session_start();
require_once "db_connect.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit();
}

$message = "";

// Handle user updates (edit, role)
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_user"])) {
    $user_id = intval($_POST["user_id"]);
    $first_name = trim($_POST["first_name"]);
    $last_name = trim($_POST["last_name"]);
    $phone = trim($_POST["phone"]);
    $address = trim($_POST["address"]);
    $role = trim($_POST["role"]);

    $update_sql = "UPDATE users SET first_name = ?, last_name = ?, phone = ?, address = ?, role = ? WHERE id = ?";
    $stmt = $conn->prepare($update_sql);
    $stmt->bind_param("sssssi", $first_name, $last_name, $phone, $address, $role, $user_id);
    if ($stmt->execute()) {
        $message = "User updated successfully!";
    } else {
        $message = "Failed to update user.";
    }
}

// Handle user deletion
if (isset($_GET["delete"])) {
    $user_id = intval($_GET["delete"]);
    if ($user_id !== $_SESSION["user_id"]) { // Prevent self-deletion
        $delete_sql = "DELETE FROM users WHERE id = ?";
        $stmt = $conn->prepare($delete_sql);
        $stmt->bind_param("i", $user_id);
        if ($stmt->execute()) {
            $message = "User deleted successfully!";
        } else {
            $message = "Failed to delete user.";
        }
    } else {
        $message = "Cannot delete your own account!";
    }
}

// Fetch all users
$users_sql = "SELECT * FROM users ORDER BY created_at DESC";
$users_result = $conn->query($users_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Users | Admin</title>
<link rel="stylesheet" href="admin.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
<script src="user_management.js" defer></script>
</head>
<body>
<div class="container">
    <header>
        <h1>Manage Users 👥</h1>
        <nav>
            <a href="admin.php">Dashboard</a> | 
            <a href="manage_products.php">Manage Products</a> | 
            <a href="manage_orders.php">Manage Orders</a> | 
            <a href="logout.php">Logout</a>
        </nav>
    </header>

    <?php if ($message): ?>
        <div class="success"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <section class="user-management">
        <?php if ($users_result->num_rows === 0): ?>
            <p class="no-users">No users found.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($user = $users_result->fetch_assoc()): ?>
                        <tr class="user-row" data-user-id="<?= $user['id'] ?>">
                            <td><?= $user['id'] ?></td>
                            <td><?= htmlspecialchars($user['username']) ?></td>
                            <td><?= htmlspecialchars($user['email']) ?></td>
                            <td><?= ucfirst($user['role']) ?></td>
                            <td><?= date('M d, Y', strtotime($user['created_at'])) ?></td>
                            <td>
                                <button class="toggle-details" data-user-id="<?= $user['id'] ?>">
                                    <i class="fas fa-chevron-down"></i> Edit
                                </button>
                            </td>
                        </tr>
                        <tr class="user-details" id="details-<?= $user['id'] ?>" style="display: none;">
                            <td colspan="6">
                                <div class="details-content">
                                    <h3>Edit User: <?= htmlspecialchars($user['username']) ?></h3>
                                    <form method="POST" action="" class="user-form" data-user-id="<?= $user['id'] ?>">
                                        <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                        <div class="form-group">
                                            <label>First Name:</label>
                                            <input type="text" name="first_name" value="<?= htmlspecialchars($user['first_name'] ?? '') ?>">
                                        </div>
                                        <div class="form-group">
                                            <label>Last Name:</label>
                                            <input type="text" name="last_name" value="<?= htmlspecialchars($user['last_name'] ?? '') ?>">
                                        </div>
                                        <div class="form-group">
                                            <label>Phone:</label>
                                            <input type="text" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                                        </div>
                                        <div class="form-group">
                                            <label>Address:</label>
                                            <textarea name="address"><?= htmlspecialchars($user['address'] ?? '') ?></textarea>
                                        </div>
                                        <div class="form-group">
                                            <label>Role:</label>
                                            <select name="role">
                                                <option value="customer" <?= $user['role'] === 'customer' ? 'selected' : '' ?>>Customer</option>
                                                <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                                            </select>
                                        </div>
                                        <button type="submit" name="update_user">Update User</button>
                                    </form>
                                    <a href="?delete=<?= $user['id'] ?>" class="delete-user">Delete User</a>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</div>
</body>
</html>
