
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$conn = mysqli_connect("localhost", "root", "", "complaint_management");

if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

$message = "";
$message_type = "success";

/* Submit Complaint */
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $user_id = (int) $_SESSION['user_id'];
    $category_id = (int) ($_POST['category_id'] ?? 0);
    $department_id = (int) ($_POST['department_id'] ?? 0);
    $subject = trim($_POST['subject'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $priority = $_POST['priority'] ?? '';

    $allowed_priorities = ['Low', 'Medium', 'High', 'Emergency'];

    $proof_image = null;
    $uploaded_file_path = null;

    if (
        $category_id <= 0 ||
        $department_id <= 0 ||
        $subject === '' ||
        $description === '' ||
        !in_array($priority, $allowed_priorities, true)
    ) {
        $message = "Please fill all required fields correctly.";
        $message_type = "error";

    } else {

        /* Optional Image Upload */
        if (isset($_FILES['proof_image']) &&
            $_FILES['proof_image']['error'] !== UPLOAD_ERR_NO_FILE) {

            $file = $_FILES['proof_image'];

            if ($file['error'] !== UPLOAD_ERR_OK) {
                $message = "Image upload failed. Please try again.";
                $message_type = "error";

            } elseif ($file['size'] > 5 * 1024 * 1024) {
                $message = "Image size must be less than 5 MB.";
                $message_type = "error";

            } else {

                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime_type = $finfo->file($file['tmp_name']);

                $allowed_types = [
                    'image/jpeg' => 'jpg',
                    'image/png'  => 'png',
                    'image/webp' => 'webp'
                ];

                $image_info = @getimagesize($file['tmp_name']);

                if (
                    !isset($allowed_types[$mime_type]) ||
                    $image_info === false
                ) {
                    $message = "Only JPG, JPEG, PNG and WEBP images are allowed.";
                    $message_type = "error";

                } else {

                    $upload_dir = dirname(__DIR__) . "/uploads/complaints/";

                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0755, true);
                    }

                    $extension = $allowed_types[$mime_type];
                    $new_filename = bin2hex(random_bytes(16)) . "." . $extension;

                    $destination = $upload_dir . $new_filename;

                    if (move_uploaded_file($file['tmp_name'], $destination)) {
error_log("Upload destination: " . $destination);
                        $proof_image = "uploads/complaints/" . $new_filename;
                        $uploaded_file_path = $destination;
                    } else {
                        $message = "Unable to save the uploaded image.";
                        $message_type = "error";
                    }
                }
            }
        }

        /* Save Complaint in Database */
        if ($message === "") {

            $sql = "INSERT INTO complaints
                    (user_id, category_id, department_id, subject,
                     description, priority, proof_image)
                    VALUES (?, ?, ?, ?, ?, ?, ?)";

            $stmt = mysqli_prepare($conn, $sql);

            if ($stmt) {

                mysqli_stmt_bind_param(
                    $stmt,
                    "iiissss",
                    $user_id,
                    $category_id,
                    $department_id,
                    $subject,
                    $description,
                    $priority,
                    $proof_image
                );

                if (mysqli_stmt_execute($stmt)) {
                    $message = "Complaint submitted successfully!";
                    $message_type = "success";
                } else {
                    $message = "Error submitting complaint: " .
                               mysqli_stmt_error($stmt);
                    $message_type = "error";

                    // Delete uploaded image if database insert fails
                    if ($uploaded_file_path && file_exists($uploaded_file_path)) {
                        unlink($uploaded_file_path);
                    }
                }

                mysqli_stmt_close($stmt);

            } else {
                $message = "Unable to prepare complaint query.";
                $message_type = "error";

                if ($uploaded_file_path && file_exists($uploaded_file_path)) {
                    unlink($uploaded_file_path);
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Register Complaint</title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
        }

        body {
            background-color: #f4f6f9;
            min-height: 100vh;
        }

        .navbar {
            background-color: #1f3c88;
            color: white;
            padding: 18px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 22px;
            font-weight: bold;
        }

        .logout {
            color: white;
            text-decoration: none;
            background-color: #e74c3c;
            padding: 10px 18px;
            border-radius: 6px;
        }

        .logout:hover {
            background-color: #c0392b;
        }

        .container {
            width: 90%;
            max-width: 750px;
            margin: 40px auto;
        }

        .form-box {
            background-color: white;
            padding: 35px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.08);
        }

        .form-box h1 {
            color: #1f3c88;
            margin-bottom: 8px;
        }

        .subtitle {
            color: #777;
            margin-bottom: 30px;
        }

        .success {
            background-color: #e8f8ee;
            color: #218838;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 25px;
            font-weight: bold;
        }

        .error {
            background-color: #fdecea;
            color: #c0392b;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 25px;
            font-weight: bold;
        }

        label {
            display: block;
            font-weight: bold;
            color: #333;
            margin-bottom: 8px;
        }

        select,
        input[type="text"],
        input[type="file"],
        textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 7px;
            font-size: 15px;
            margin-bottom: 22px;
        }

        select:focus,
        input[type="text"]:focus,
        textarea:focus {
            border-color: #1f3c88;
            outline: none;
        }

        textarea {
            resize: vertical;
            min-height: 150px;
        }

        .file-help {
            display: block;
            color: #777;
            font-size: 13px;
            margin-top: -14px;
            margin-bottom: 22px;
        }

        .submit-btn {
            width: 100%;
            padding: 13px;
            background-color: #1f3c88;
            color: white;
            border: none;
            border-radius: 7px;
            font-size: 16px;
            cursor: pointer;
        }

        .submit-btn:hover {
            background-color: #162d68;
        }

        .back {
            display: inline-block;
            margin-top: 20px;
            color: #1f3c88;
            text-decoration: none;
            font-weight: bold;
        }

        .back:hover {
            text-decoration: underline;
        }

        @media (max-width: 600px) {
            .navbar {
                padding: 15px 20px;
            }

            .logo {
                font-size: 17px;
            }

            .container {
                width: 95%;
            }

            .form-box {
                padding: 25px;
            }
        }
    </style>
</head>

<body>

<div class="navbar">
    <div class="logo">
        Complaint Management System
    </div>

    <a href="logout.php" class="logout">Logout</a>
</div>

<div class="container">
    <div class="form-box">

        <h1>Register Complaint</h1>

        <p class="subtitle">
            Submit your complaint to the concerned department.
        </p>

        <?php if ($message != "") { ?>
            <div class="<?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php } ?>

        <form method="POST" action="" enctype="multipart/form-data">

            <label>Complaint Category</label>

            <select name="category_id" required>
                <option value="">-- Select Category --</option>

                <?php
                $category_query = "SELECT * FROM categories ORDER BY category_name ASC";
                $category_result = mysqli_query($conn, $category_query);

                while ($category = mysqli_fetch_assoc($category_result)) {
                ?>
                    <option value="<?php echo (int)$category['category_id']; ?>">
                        <?php echo htmlspecialchars($category['category_name']); ?>
                    </option>
                <?php } ?>
            </select>

            <label>Department</label>

            <select name="department_id" required>
                <option value="">-- Select Department --</option>

                <?php
                $department_query = "SELECT * FROM departments ORDER BY department_name ASC";
                $department_result = mysqli_query($conn, $department_query);

                while ($department = mysqli_fetch_assoc($department_result)) {
                ?>
                    <option value="<?php echo (int)$department['department_id']; ?>">
                        <?php echo htmlspecialchars($department['department_name']); ?>
                    </option>
                <?php } ?>
            </select>

            <label>Complaint Subject</label>

            <input
                type="text"
                name="subject"
                placeholder="Enter complaint subject"
                required
            >

            <label>Complaint Priority</label>

            <select name="priority" required>
                <option value="">-- Select Priority --</option>
                <option value="Low">🟢 Low</option>
                <option value="Medium">🟡 Medium</option>
                <option value="High">🔴 High</option>
                <option value="Emergency">🚨 Emergency</option>
            </select>

            <label>Complaint Description</label>

            <textarea
                name="description"
                placeholder="Describe your complaint in detail..."
                required
            ></textarea>

            <!-- Image Proof Upload -->
            <label>Upload Image Proof (Optional)</label>

            <input
                type="file"
                name="proof_image"
                accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
            >

            <small class="file-help">
                Upload a JPG, JPEG, PNG or WEBP image. Maximum size: 5 MB.
            </small>

            <button type="submit" class="submit-btn">
                Submit Complaint
            </button>

        </form>

        <a href="dashboard.php" class="back">
            ← Back to Dashboard
        </a>

    </div>
</div>

</body>
</html>
