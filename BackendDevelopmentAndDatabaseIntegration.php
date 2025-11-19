<?php
session_start();

/* ------------------- DATABASE CONNECTION ------------------- */
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "user_management";

$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

/* ------------------- USER REGISTRATION ------------------- */
if (isset($_POST['register'])) {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = "user";

    $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?,?,?,?)");
    $stmt->bind_param("ssss", $name, $email, $password, $role);

    if ($stmt->execute()) {
        echo "<p style='color:green;'>Registration successful! Please login.</p>";
    } else {
        echo "<p style='color:red;'>Error: " . $stmt->error . "</p>";
    }
}

/* ------------------- USER LOGIN ------------------- */
if (isset($_POST['login'])) {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT id, password, role FROM users WHERE email=?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();
    $stmt->bind_result($id, $hashed, $role);
    $stmt->fetch();

    if (password_verify($password, $hashed)) {
        $_SESSION['user_id'] = $id;
        $_SESSION['role'] = $role;
        header("Location: index.php");
        exit();
    } else {
        echo "<p style='color:red;'>Invalid credentials!</p>";
    }
}

/* ------------------- LOGOUT ------------------- */
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit();
}

/* ------------------- UPDATE PROFILE ------------------- */
if (isset($_POST['update_profile']) && isset($_SESSION['user_id'])) {
    $name = $_POST['name'];
    $id = $_SESSION['user_id'];

    if ($_FILES['profile_pic']['name']) {
        $target = "uploads/" . basename($_FILES['profile_pic']['name']);
        move_uploaded_file($_FILES['profile_pic']['tmp_name'], $target);

        $stmt = $conn->prepare("UPDATE users SET name=?, profile_pic=? WHERE id=?");
        $stmt->bind_param("ssi", $name, $target, $id);
    } else {
        $stmt = $conn->prepare("UPDATE users SET name=? WHERE id=?");
        $stmt->bind_param("si", $name, $id);
    }
    $stmt->execute();
    echo "<p style='color:green;'>Profile updated!</p>";
}

/* ------------------- DELETE USER ------------------- */
if (isset($_GET['delete']) && isset($_SESSION['role']) && $_SESSION['role'] == 'admin') {
    $delete_id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM users WHERE id=?");
    $stmt->bind_param("i", $delete_id);
    $stmt->execute();
    echo "<p style='color:orange;'>User deleted!</p>";
}

/* ------------------- FETCH CURRENT USER ------------------- */
$currentUser = null;
if (isset($_SESSION['user_id'])) {
    $id = $_SESSION['user_id'];
    $result = $conn->query("SELECT * FROM users WHERE id=$id");
    $currentUser = $result->fetch_assoc();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>User Management System</title>
    <style>
        body { font-family: Arial; margin: 20px; }
        .box { border: 1px solid #ccc; padding: 15px; margin: 15px 0; border-radius: 8px; }
        img { border-radius: 50%; }
        table, th, td { border:1px solid #888; border-collapse: collapse; padding: 8px; }
    </style>
    <script>
        function confirmDelete(userId) {
            if (confirm("Are you sure you want to delete this user?")) {
                window.location.href = "index.php?delete=" + userId;
            }
        }
    </script>
</head>
<body>
    <h1>PHP & MySQL User Management</h1>

    <?php if (!isset($_SESSION['user_id'])): ?>

        <!-- REGISTRATION FORM -->
        <div class="box">
            <h2>Register</h2>
            <form method="POST">
                <input type="text" name="name" placeholder="Name" required><br><br>
                <input type="email" name="email" placeholder="Email" required><br><br>
                <input type="password" name="password" placeholder="Password" required><br><br>
                <button type="submit" name="register">Register</button>
            </form>
        </div>

        <!-- LOGIN FORM -->
        <div class="box">
            <h2>Login</h2>
            <form method="POST">
                <input type="email" name="email" placeholder="Email" required><br><br>
                <input type="password" name="password" placeholder="Password" required><br><br>
                <button type="submit" name="login">Login</button>
            </form>
        </div>

    <?php else: ?>

        <!-- DASHBOARD -->
        <div class="box">
            <h2>Welcome, <?= $currentUser['name']; ?> (<?= $_SESSION['role']; ?>)</h2>
            <img src="<?= $currentUser['profile_pic'] ?? 'default.png'; ?>" width="80"><br><br>
            <a href="index.php?logout=1">Logout</a>
        </div>

        <!-- PROFILE UPDATE -->
        <div class="box">
            <h2>Edit Profile</h2>
            <form method="POST" enctype="multipart/form-data">
                <input type="text" name="name" value="<?= $currentUser['name']; ?>" required><br><br>
                <input type="file" name="profile_pic"><br><br>
                <button type="submit" name="update_profile">Update</button>
            </form>
        </div>

        <!-- ADMIN PANEL -->
        <?php if ($_SESSION['role'] == 'admin'): ?>
            <div class="box">
                <h2>All Users (Admin Panel)</h2>
                <table>
                    <tr>
                        <th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Action</th>
                    </tr>
                    <?php
                    $users = $conn->query("SELECT * FROM users");
                    while ($u = $users->fetch_assoc()):
                    ?>
                        <tr>
                            <td><?= $u['id']; ?></td>
                            <td><?= $u['name']; ?></td>
                            <td><?= $u['email']; ?></td>
                            <td><?= $u['role']; ?></td>
                            <td>
                                <button onclick="confirmDelete(<?= $u['id']; ?>)">Delete</button>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </table>
            </div>
        <?php endif; ?>

    <?php endif; ?>
</body>
</html>
