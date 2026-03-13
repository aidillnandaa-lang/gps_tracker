<?php
require_once 'config.php';

if (!is_logged_in()) {
    redirect('login.php');
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_device'])) {
    $imei = trim($_POST['imei']);
    $name = trim($_POST['name']);

    if (empty($imei) || empty($name)) {
        $error = "IMEI and Name are required.";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO devices (user_id, imei, name) VALUES (?, ?, ?)");
            if ($stmt->execute([$_SESSION['user_id'], $imei, $name])) {
                $success = "Device added successfully.";
            }
        } catch (PDOException $e) {
            $error = "Error: Maybe IMEI already registered.";
        }
    }
}

if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM devices WHERE id = ? AND user_id = ?");
    if ($stmt->execute([$id, $_SESSION['user_id']])) {
        $success = "Device deleted.";
    }
}

$stmt = $pdo->prepare("SELECT * FROM devices WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$devices = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Devices - GPS Tracker Pro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="container">
        <div class="row">
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header bg-primary text-white">Add New Device</div>
                    <div class="card-body">
                        <?php if ($success): ?>
                            <div class="alert alert-success"><?php echo $success; ?></div>
                        <?php endif; ?>
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Device Name (e.g. My Phone)</label>
                                <input type="text" name="name" class="form-control" required placeholder="My Phone">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">IMEI Number</label>
                                <input type="text" name="imei" class="form-control" required placeholder="Enter IMEI">
                                <small class="text-muted">Enter your phone's IMEI. You can find it by dialing *#06#</small>
                            </div>
                            <button type="submit" name="add_device" class="btn btn-primary w-100">Add Device</button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header bg-dark text-white">Your Devices</div>
                    <div class="card-body">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>IMEI</th>
                                    <th>Status</th>
                                    <th>Last Update</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($devices as $device): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($device['name']); ?></td>
                                        <td><?php echo htmlspecialchars($device['imei']); ?></td>
                                        <td>
                                            <span class="badge <?php echo $device['status'] == 'online' ? 'bg-success' : 'bg-secondary'; ?>">
                                                <?php echo ucfirst($device['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo $device['last_update'] ?? 'Never'; ?></td>
                                        <td>
                                            <a href="?delete=<?php echo $device['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure?')">Delete</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($devices)): ?>
                                    <tr><td colspan="5" class="text-center">No devices added yet.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
