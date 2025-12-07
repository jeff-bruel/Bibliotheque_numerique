<?php
session_start();

// Check if user is admin or superadmin
if (!isset($_SESSION['user_role']) || ($_SESSION['user_role'] !== 'admin' && $_SESSION['user_role'] !== 'superadmin')) {
    header("Location: login.php");
    exit();
}

include 'connexion.php';

$message = "";
$messageType = "";

// Handle configuration updates
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_homepage'])) {
        $homepage_title = $_POST['homepage_title'];
        $homepage_description = $_POST['homepage_description'];
        $welcome_message = $_POST['welcome_message'];
        
        // In a real application, you would save these to a configuration table
        // For now, we'll save them to a simple config file
        $config = [
            'homepage_title' => $homepage_title,
            'homepage_description' => $homepage_description,
            'welcome_message' => $welcome_message,
            'last_updated' => date('Y-m-d H:i:s')
        ];
        
        if (file_put_contents('config.json', json_encode($config, JSON_PRETTY_PRINT))) {
            $message = "Homepage configuration updated successfully!";
            $messageType = "success";
        } else {
            $message = "Error updating configuration!";
            $messageType = "error";
        }
    }
    
    if (isset($_POST['update_system'])) {
        $site_name = $_POST['site_name'];
        $maintenance_mode = isset($_POST['maintenance_mode']) ? 1 : 0;
        $max_file_size = $_POST['max_file_size'];
        $allowed_extensions = $_POST['allowed_extensions'];
        
        $system_config = [
            'site_name' => $site_name,
            'maintenance_mode' => $maintenance_mode,
            'max_file_size' => $max_file_size,
            'allowed_extensions' => $allowed_extensions,
            'last_updated' => date('Y-m-d H:i:s')
        ];
        
        if (file_put_contents('system_config.json', json_encode($system_config, JSON_PRETTY_PRINT))) {
            $message = "System configuration updated successfully!";
            $messageType = "success";
        } else {
            $message = "Error updating system configuration!";
            $messageType = "error";
        }
    }
}

// Load current configuration
$current_config = [];
if (file_exists('config.json')) {
    $current_config = json_decode(file_get_contents('config.json'), true);
}

$system_config = [];
if (file_exists('system_config.json')) {
    $system_config = json_decode(file_get_contents('system_config.json'), true);
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>System Configuration - Admin Dashboard</title>
    <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
    <link rel="stylesheet" href="dist/css/AdminLTE.min.css">
    <link rel="stylesheet" href="dist/css/skins/skin-blue.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.5.0/css/font-awesome.min.css">
    <style>
        .content-wrapper {
            margin-left: 0;
            padding: 20px;
        }
        .config-box {
            background: white;
            border-radius: 5px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border: 1px solid transparent;
            border-radius: 4px;
        }
        .alert-success {
            color: #3c763d;
            background-color: #dff0d8;
            border-color: #d6e9c6;
        }
        .alert-error {
            color: #a94442;
            background-color: #f2dede;
            border-color: #ebccd1;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-control {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        textarea.form-control {
            min-height: 100px;
            resize: vertical;
        }
        .checkbox {
            margin: 10px 0;
        }
        .checkbox input[type="checkbox"] {
            margin-right: 8px;
        }
    </style>
</head>
<body class="hold-transition skin-blue sidebar-mini">
    <div class="wrapper">
        <div class="content-wrapper">
            <section class="content-header">
                <h1>
                    System Configuration
                    <small>Manage system settings and homepage content</small>
                </h1>
                <div style="margin-top: 15px;">
                    <a href="dashboard_admin.php" class="btn btn-default">
                        <i class="fa fa-arrow-left"></i> Back to Dashboard
                    </a>
                </div>
            </section>

            <section class="content">
                <?php if (!empty($message)): ?>
                    <div class="alert alert-<?php echo $messageType; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <!-- Homepage Configuration -->
                <div class="box config-box">
                    <div class="box-header with-border">
                        <h3 class="box-title">Homepage Configuration</h3>
                    </div>
                    <div class="box-body">
                        <form method="POST">
                            <div class="form-group">
                                <label for="homepage_title">Homepage Title:</label>
                                <input type="text" id="homepage_title" name="homepage_title" class="form-control" 
                                       value="<?php echo isset($current_config['homepage_title']) ? htmlspecialchars($current_config['homepage_title']) : 'Digital Library'; ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="homepage_description">Homepage Description:</label>
                                <textarea id="homepage_description" name="homepage_description" class="form-control" required><?php echo isset($current_config['homepage_description']) ? htmlspecialchars($current_config['homepage_description']) : 'Welcome to our digital library system'; ?></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label for="welcome_message">Welcome Message:</label>
                                <textarea id="welcome_message" name="welcome_message" class="form-control" required><?php echo isset($current_config['welcome_message']) ? htmlspecialchars($current_config['welcome_message']) : 'Access thousands of digital resources and manage your academic materials efficiently.'; ?></textarea>
                            </div>
                            
                            <button type="submit" name="update_homepage" class="btn btn-primary">
                                <i class="fa fa-save"></i> Update Homepage
                            </button>
                        </form>
                    </div>
                </div>

                <!-- System Settings -->
                <div class="box config-box">
                    <div class="box-header with-border">
                        <h3 class="box-title">System Settings</h3>
                    </div>
                    <div class="box-body">
                        <form method="POST">
                            <div class="form-group">
                                <label for="site_name">Site Name:</label>
                                <input type="text" id="site_name" name="site_name" class="form-control" 
                                       value="<?php echo isset($system_config['site_name']) ? htmlspecialchars($system_config['site_name']) : 'Digital Library System'; ?>" required>
                            </div>
                            
                            <div class="checkbox">
                                <label>
                                    <input type="checkbox" name="maintenance_mode" <?php echo (isset($system_config['maintenance_mode']) && $system_config['maintenance_mode']) ? 'checked' : ''; ?>>
                                    Enable Maintenance Mode
                                </label>
                                <small class="text-muted">When enabled, only administrators can access the system</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="max_file_size">Maximum File Upload Size (MB):</label>
                                <input type="number" id="max_file_size" name="max_file_size" class="form-control" 
                                       value="<?php echo isset($system_config['max_file_size']) ? $system_config['max_file_size'] : '10'; ?>" min="1" max="100" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="allowed_extensions">Allowed File Extensions (comma-separated):</label>
                                <input type="text" id="allowed_extensions" name="allowed_extensions" class="form-control" 
                                       value="<?php echo isset($system_config['allowed_extensions']) ? htmlspecialchars($system_config['allowed_extensions']) : 'pdf,doc,docx,txt,jpg,png'; ?>" required>
                                <small class="text-muted">Example: pdf,doc,docx,txt,jpg,png</small>
                            </div>
                            
                            <button type="submit" name="update_system" class="btn btn-success">
                                <i class="fa fa-cog"></i> Update System Settings
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Current Configuration Info -->
                <div class="box config-box">
                    <div class="box-header with-border">
                        <h3 class="box-title">Current Configuration Status</h3>
                    </div>
                    <div class="box-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h4>Homepage Settings</h4>
                                <ul>
                                    <li><strong>Title:</strong> <?php echo isset($current_config['homepage_title']) ? htmlspecialchars($current_config['homepage_title']) : 'Not set'; ?></li>
                                    <li><strong>Last Updated:</strong> <?php echo isset($current_config['last_updated']) ? $current_config['last_updated'] : 'Never'; ?></li>
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <h4>System Settings</h4>
                                <ul>
                                    <li><strong>Site Name:</strong> <?php echo isset($system_config['site_name']) ? htmlspecialchars($system_config['site_name']) : 'Not set'; ?></li>
                                    <li><strong>Maintenance Mode:</strong> 
                                        <span class="label label-<?php echo (isset($system_config['maintenance_mode']) && $system_config['maintenance_mode']) ? 'warning' : 'success'; ?>">
                                            <?php echo (isset($system_config['maintenance_mode']) && $system_config['maintenance_mode']) ? 'Enabled' : 'Disabled'; ?>
                                        </span>
                                    </li>
                                    <li><strong>Max File Size:</strong> <?php echo isset($system_config['max_file_size']) ? $system_config['max_file_size'] . ' MB' : 'Not set'; ?></li>
                                    <li><strong>Last Updated:</strong> <?php echo isset($system_config['last_updated']) ? $system_config['last_updated'] : 'Never'; ?></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>
</body>
</html>

<?php
$connexion->close();
?>