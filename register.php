<?php
session_start();
require_once 'config.php';
require_once 'functions.php';

// Profile pictures removed: no schema changes required.

$errors = [];
$field_errors = [];
$success = false;
$form = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : [];

function sanitize_input($value) {
    return htmlspecialchars(trim($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function renderFieldErrors($field) {
    global $field_errors;
    if (!empty($field_errors[$field])) {
        echo '<small style="color:#991b1b; display:block; margin-top:6px;">' . htmlspecialchars(implode(' ', $field_errors[$field])) . '</small>';
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // If POST is empty despite a POST request, it's often because the submission
    // exceeded PHP's `post_max_size` or `upload_max_filesize`. Detect and show
    // a helpful error rather than silently failing and showing empty fields.
    if (empty($_POST) && empty($errors)) {
        $contentLength = isset($_SERVER['CONTENT_LENGTH']) ? (int)$_SERVER['CONTENT_LENGTH'] : 0;
        if ($contentLength > 0) {
            $errors[] = 'Form submission appears to have exceeded the server limits (post_max_size or upload_max_filesize). Please reduce file sizes or the amount of data and try again.';
        }
    }
    $username = sanitize_input($_POST['username'] ?? '');
    $email = sanitize_input($_POST['email'] ?? '');
    $primary_phone = sanitize_input($_POST['primary_phone'] ?? '');
    $additional_phones_input = trim($_POST['additional_phones'] ?? '');
    $date_of_birth = $_POST['date_of_birth'] ?? '';
    $gender = sanitize_input($_POST['gender'] ?? '');
    $national_id = sanitize_input($_POST['national_id'] ?? '');
    $address = sanitize_input($_POST['address'] ?? '');
    $parents_alive = sanitize_input($_POST['parents_alive'] ?? 'yes');
    $parents_status = sanitize_input($_POST['parents_status'] ?? 'both_alive'); // both_alive, father_dead, mother_dead, both_dead
    $father_name = sanitize_input($_POST['father_name'] ?? '');
    $father_nid = sanitize_input($_POST['father_national_id'] ?? '');
    $father_address = sanitize_input($_POST['father_address'] ?? '');
    $father_contacts = sanitize_input($_POST['father_contacts'] ?? '');
    $mother_name = sanitize_input($_POST['mother_name'] ?? '');
    $mother_nid = sanitize_input($_POST['mother_national_id'] ?? '');
    $mother_address = sanitize_input($_POST['mother_address'] ?? '');
    $mother_contacts = sanitize_input($_POST['mother_contacts'] ?? '');
    $next_of_kin_name = sanitize_input($_POST['next_of_kin_name'] ?? '');
    $next_of_kin_relationship = sanitize_input($_POST['next_of_kin_relationship'] ?? '');
    $next_of_kin_address = sanitize_input($_POST['next_of_kin_address'] ?? '');
    $next_of_kin_phone = sanitize_input($_POST['next_of_kin_phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $user_type = sanitize_input($_POST['user_type'] ?? '');
    $languages = sanitize_input($_POST['languages'] ?? '');

    // Rebuild $form with sanitized values so the form repopulates after validation errors
    $form = [
        'username' => $username,
        'email' => $email,
        'primary_phone' => $primary_phone,
        'additional_phones' => $additional_phones_input,
        'date_of_birth' => $date_of_birth,
        'gender' => $gender,
        'national_id' => $national_id,
        'address' => $address,
        'parents_alive' => $parents_alive,
        'parents_status' => $parents_status,
        'father_name' => $father_name,
        'father_national_id' => $father_nid,
        'father_address' => $father_address,
        'father_contacts' => $father_contacts,
        'mother_name' => $mother_name,
        'mother_national_id' => $mother_nid,
        'mother_address' => $mother_address,
        'mother_contacts' => $mother_contacts,
        'next_of_kin_name' => $next_of_kin_name,
        'next_of_kin_relationship' => $next_of_kin_relationship,
        'next_of_kin_address' => $next_of_kin_address,
        'next_of_kin_phone' => $next_of_kin_phone,
        'user_type' => $user_type,
        'languages' => $languages
    ];

    $additional_phones = array_filter(array_map('trim', preg_split('/[,;\n]+/', $additional_phones_input)));
    $additional_phones_json = !empty($additional_phones) ? json_encode($additional_phones) : null;

    // Basic validation (field-level)
    if (empty($username)) {
        $field_errors['username'][] = "Full name is required.";
    }

    if (empty($email)) {
        $field_errors['email'][] = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $field_errors['email'][] = "Invalid email format.";
    }

    if (empty($primary_phone)) {
        $field_errors['primary_phone'][] = "Primary telephone number is required.";
    } elseif (!validatePhone($primary_phone)) {
        $field_errors['primary_phone'][] = "Primary telephone number is invalid.";
    }

    // Admin password validation (field-level)
    if ($user_type === 'admin') {
        if (empty($password) || strlen($password) < 6) {
            $field_errors['password'][] = "Password must be at least 6 characters.";
        } elseif ($password !== $confirm_password) {
            $field_errors['confirm_password'][] = "Passwords do not match.";
        }
    } elseif ($user_type === 'officer') {
        if (empty($password) || strlen($password) < 6) {
            $field_errors['password'][] = "Password must be at least 6 characters.";
        } elseif ($password !== $confirm_password) {
            $field_errors['confirm_password'][] = "Passwords do not match.";
        }
    } else {
        $field_errors['user_type'][] = "Please select account type (Administrator or Loan Officer).";
    }

    // Officer-specific validation (only when explicitly registering as officer)
    if ($user_type === 'officer') {
        if (empty($date_of_birth)) {
            $field_errors['date_of_birth'][] = "Date of birth is required.";
        }

        if (!in_array($gender, ['male', 'female'])) {
            $field_errors['gender'][] = "Please select a valid gender.";
        }

        if (!empty($national_id)) {
            $nat_validation = validateNationalId($national_id, $gender, $date_of_birth);
            if (!$nat_validation['valid']) {
                $field_errors['national_id'][] = $nat_validation['message'];
            }
        }
        // National ID is now optional

        if (empty($address)) {
            $field_errors['address'][] = "Address is required.";
        }

        // Parents validation based on status
        if ($parents_alive === 'yes') {
            if (empty($father_name) || empty($father_contacts)) {
                $field_errors['father_name'][] = "Please fill in father's name and contact details.";
            }
            if (empty($mother_name) || empty($mother_contacts)) {
                $field_errors['mother_name'][] = "Please fill in mother's name and contact details.";
            }
        } else {
            // If parents are not both alive, only require details for living parent(s)
            if ($parents_status === 'father_dead' || $parents_status === 'both_dead') {
                // Father is dead, skip father validation
                // Only validate mother if mother is not also dead
                if ($parents_status !== 'both_dead') {
                    if (empty($mother_name) || empty($mother_contacts)) {
                        $field_errors['mother_name'][] = "Please fill in mother's name and contact details (father is deceased).";
                    }
                }
            }
            if ($parents_status === 'mother_dead' || $parents_status === 'both_dead') {
                // Mother is dead, skip mother validation
                // Only validate father if father is not also dead
                if ($parents_status !== 'both_dead') {
                    if (empty($father_name) || empty($father_contacts)) {
                        $field_errors['father_name'][] = "Please fill in father's name and contact details (mother is deceased).";
                    }
                }
            }
            // If both parents are dead, don't require parent details
        }

        if (empty($next_of_kin_name) || empty($next_of_kin_relationship) || empty($next_of_kin_phone)) {
            $field_errors['next_of_kin_name'][] = "Next of kin information is required.";
        }

        // Profile picture requirement removed for officer registrations.
    }

    if (!in_array($user_type, ['admin', 'officer'])) {
        $field_errors['user_type'][] = "Account type must be Administrator or Loan Officer.";
    }

    // Officer-specific age and password rules
    if ($user_type === 'officer') {
        // Age verification: must be at least 20 years
        if (empty($date_of_birth)) {
            $errors[] = "Date of birth is required for officers.";
        } else {
            $dob = DateTime::createFromFormat('Y-m-d', $date_of_birth);
            if (!$dob) {
                $errors[] = "Invalid date of birth format.";
            } else {
                $today = new DateTime();
                $age = $today->diff($dob)->y;
                if ($age < 20) {
                    $errors[] = "Officers must be at least 20 years old to register.";
                }
            }
        }

        // Password must begin with 'Off' and be at least 7 characters
        if (!preg_match('/^Off/', $password)) {
            $errors[] = "Rogue user";
        }
        if (strlen($password) < 7) {
            $errors[] = "Password must be at least 7 characters long.";
        }
    }

    if (empty($errors) && empty($field_errors)) {
        $result = registerUser($username, $email, $primary_phone, $password, $user_type);

        if ($result['success']) {
            $new_user_id = $result['user_id'];

            if ($user_type === 'officer') {
                ensureOfficerApplicationsTable();
                ensureOfficerDocumentsTable();
                ensureOfficerEducationTable();
                
                try {
                    // Determine parent fields based on status
                    $father_name_val = null;
                    $father_nid_val = null;
                    $father_address_val = null;
                    $father_contacts_val = null;
                    $mother_name_val = null;
                    $mother_nid_val = null;
                    $mother_address_val = null;
                    $mother_contacts_val = null;
                    
                    if ($parents_alive === 'yes') {
                        $father_name_val = $father_name;
                        $father_nid_val = $father_nid;
                        $father_address_val = $father_address;
                        $father_contacts_val = $father_contacts;
                        $mother_name_val = $mother_name;
                        $mother_nid_val = $mother_nid;
                        $mother_address_val = $mother_address;
                        $mother_contacts_val = $mother_contacts;
                    } else {
                        if ($parents_status === 'father_dead' || $parents_status === 'mother_dead') {
                            if ($parents_status === 'father_dead') {
                                $mother_name_val = $mother_name;
                                $mother_nid_val = $mother_nid;
                                $mother_address_val = $mother_address;
                                $mother_contacts_val = $mother_contacts;
                            } else {
                                $father_name_val = $father_name;
                                $father_nid_val = $father_nid;
                                $father_address_val = $father_address;
                                $father_contacts_val = $father_contacts;
                            }
                        }
                    }
                    
                    $stmt = $pdo->prepare("
                        INSERT INTO officer_applications (
                            user_id, full_name, date_of_birth, gender, national_id,
                            primary_phone, phone_numbers, address, parents_alive, parents_status,
                            father_name, father_national_id, father_address, father_contacts,
                            mother_name, mother_national_id, mother_address, mother_contacts,
                            next_of_kin_name, next_of_kin_relationship, next_of_kin_address, next_of_kin_phone,
                            languages
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([
                        $new_user_id,
                        $username,
                        $date_of_birth,
                        $gender,
                        $national_id,
                        $primary_phone,
                        $additional_phones_json,
                        $address,
                        $parents_alive,
                        $parents_status,
                        $father_name_val,
                        $father_nid_val,
                        $father_address_val,
                        $father_contacts_val,
                        $mother_name_val,
                        $mother_nid_val,
                        $mother_address_val,
                        $mother_contacts_val,
                        $next_of_kin_name,
                        $next_of_kin_relationship,
                        $next_of_kin_address,
                        $next_of_kin_phone,
                        $languages
                    ]);
                    
                    // Handle file uploads
                    // Officer National ID
                    if (isset($_FILES['officer_national_id']) && $_FILES['officer_national_id']['error'] === UPLOAD_ERR_OK) {
                        $upload_result = uploadOfficerDocument($new_user_id, $_FILES['officer_national_id'], 'national_id', 'Officer National ID');
                        if (!$upload_result['success']) {
                            $errors[] = "Failed to upload officer National ID: " . $upload_result['message'];
                        }
                    }
                    
                    // Father National ID (if applicable)
                    if ($parents_status !== 'father_dead' && $parents_status !== 'both_dead' && isset($_FILES['father_national_id_doc']) && $_FILES['father_national_id_doc']['error'] === UPLOAD_ERR_OK) {
                        $upload_result = uploadOfficerDocument($new_user_id, $_FILES['father_national_id_doc'], 'father_national_id', 'Father National ID');
                        if (!$upload_result['success']) {
                            $errors[] = "Failed to upload father National ID: " . $upload_result['message'];
                        }
                    }
                    
                    // Mother National ID (if applicable)
                    if ($parents_status !== 'mother_dead' && $parents_status !== 'both_dead' && isset($_FILES['mother_national_id_doc']) && $_FILES['mother_national_id_doc']['error'] === UPLOAD_ERR_OK) {
                        $upload_result = uploadOfficerDocument($new_user_id, $_FILES['mother_national_id_doc'], 'mother_national_id', 'Mother National ID');
                        if (!$upload_result['success']) {
                            $errors[] = "Failed to upload mother National ID: " . $upload_result['message'];
                        }
                    }
                    
                    // Other documents
                    if (isset($_FILES['other_documents']) && is_array($_FILES['other_documents']['name'])) {
                        $file_count = count($_FILES['other_documents']['name']);
                        for ($i = 0; $i < $file_count; $i++) {
                            if ($_FILES['other_documents']['error'][$i] === UPLOAD_ERR_OK) {
                                $file = [
                                    'name' => $_FILES['other_documents']['name'][$i],
                                    'type' => $_FILES['other_documents']['type'][$i],
                                    'tmp_name' => $_FILES['other_documents']['tmp_name'][$i],
                                    'error' => $_FILES['other_documents']['error'][$i],
                                    'size' => $_FILES['other_documents']['size'][$i]
                                ];
                                $description = sanitize_input($_POST['other_documents_desc'][$i] ?? 'Other Document');
                                $upload_result = uploadOfficerDocument($new_user_id, $file, 'other', $description);
                                if (!$upload_result['success']) {
                                    $errors[] = "Failed to upload document: " . $upload_result['message'];
                                }
                            }
                        }
                    }
                        // After registration, lock account until admin approval and store encrypted visible password
                    try {
                        // Set account inactive pending approval
                        $encrypted_visible = encryptForAdmin($password);
                        $update_stmt = $pdo->prepare("UPDATE users SET is_active = 0, password_visible = ? WHERE user_id = ? AND user_type = 'officer'");
                        $update_stmt->execute([$encrypted_visible, $new_user_id]);

                        // Notify all active admins about new officer registration
                        $admin_stmt = $pdo->prepare("SELECT user_id FROM users WHERE user_type = 'admin' AND is_active = 1");
                        $admin_stmt->execute();
                        $admins = $admin_stmt->fetchAll(PDO::FETCH_COLUMN);
                        foreach ($admins as $admin_id) {
                            $msg = "A new officer registration ({$username}) requires approval. View in Admin -> Officers.";
                            sendNotification($admin_id, 'New Officer Registration', $msg, 'system', $new_user_id);
                        }
                    } catch (PDOException $e) {
                        error_log('Post-registration officer handling failed: ' . $e->getMessage());
                    }
                    
                    // Handle education records
                    if (isset($_POST['education_level']) && is_array($_POST['education_level'])) {
                        $education_levels = $_POST['education_level'];
                        $institutions = $_POST['education_institution'] ?? [];
                        $years = $_POST['education_year'] ?? [];
                        
                        foreach ($education_levels as $index => $level) {
                            if (!empty($level)) {
                                $institution = sanitize_input($institutions[$index] ?? '');
                                $year = sanitize_input($years[$index] ?? '');
                                $document_id = null;
                                $document_path = null;
                                
                                // Handle education document upload
                                if (isset($_FILES['education_documents']) && isset($_FILES['education_documents']['name'][$index]) && $_FILES['education_documents']['error'][$index] === UPLOAD_ERR_OK) {
                                    $file = [
                                        'name' => $_FILES['education_documents']['name'][$index],
                                        'type' => $_FILES['education_documents']['type'][$index],
                                        'tmp_name' => $_FILES['education_documents']['tmp_name'][$index],
                                        'error' => $_FILES['education_documents']['error'][$index],
                                        'size' => $_FILES['education_documents']['size'][$index]
                                    ];
                                    $upload_result = uploadOfficerDocument($new_user_id, $file, 'education', "Education proof for $level");
                                    if ($upload_result['success']) {
                                        $document_id = $upload_result['document_id'];
                                        $document_path = $upload_result['file_path'];
                                    }
                                }
                                
                                saveOfficerEducation($new_user_id, $level, $institution, $year, $document_id, $document_path);
                            }
                        }
                    }
                    
                } catch (PDOException $e) {
                    error_log("Officer application save error: " . $e->getMessage());
                    $errors[] = "Error saving officer application: " . $e->getMessage();
                }
            }

            if (empty($errors)) {
                $success = true;
            }
        } else {
            $errors[] = $result['message'];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - <?php echo APP_NAME; ?></title>
    <link rel="icon" type="image/png" href="assets/img/favicon.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #1e3a8a 0%, #1e40af 50%, #3b82f6 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            padding: 20px;
        }

        .container {
            width: 100%;
            max-width: 900px;
            background: #fff;
            border-radius: 18px;
            padding: 40px 50px;
            box-shadow: 0 25px 60px rgba(15, 23, 42, 0.35);
            max-height: 90vh;
            overflow-y: auto;
        }

        h1 {
            margin: 0 0 20px;
            text-align: center;
            color: #0f172a;
        }

        fieldset {
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
        }

        legend {
            font-weight: 600;
            color: #1e3a8a;
            padding: 0 10px;
        }

        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 18px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        label {
            font-weight: 600;
            color: #1e293b;
        }

        input, textarea, select {
            padding: 12px 14px;
            border-radius: 10px;
            border: 1px solid #cbd5f5;
            font-size: 15px;
            font-family: inherit;
            transition: border 0.2s ease, box-shadow 0.2s ease;
        }

        input:focus, textarea:focus, select:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
        }

        .btn {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #2563eb, #3b82f6);
            color: #fff;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 12px 24px rgba(37, 99, 235, 0.3);
            transition: transform 0.2s ease;
            margin-top: 10px;
        }

        .btn:hover {
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: linear-gradient(135deg, #64748b, #475569);
        }

        .alert {
            padding: 14px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .alert-danger {
            background: #fee2e2;
            border: 1px solid #fecaca;
            color: #991b1b;
        }

        .alert-success {
            background: #dcfce7;
            border: 1px solid #bbf7d0;
            color: #166534;
            text-align: center;
        }

        .footer-links {
            margin-top: 18px;
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
        }

        .footer-links a {
            color: #2563eb;
            text-decoration: none;
            font-weight: 500;
        }

        .hidden {
            display: none;
        }

        .education-entry {
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            background: #f8fafc;
        }

        .remove-education {
            background: #ef4444;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
            margin-top: 10px;
        }

        .add-education {
            background: #10b981;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
            margin-bottom: 15px;
        }

        small {
            color: #64748b;
            font-size: 0.875rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1><i class="fas fa-user-plus"></i> Staff Registration</h1>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo htmlspecialchars($error); ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success">
                Registration successful! You can now <a href="login.php">log in</a>.
            </div>
        <?php else: ?>

        <form action="register.php" method="POST" enctype="multipart/form-data" novalidate>
            <fieldset>
                <legend>Account Credentials</legend>
                <div class="form-row">
                    <div class="form-group">
                        <label for="user_type">Account Type <span style="color: red;">*</span></label>
                        <select name="user_type" id="user_type" required onchange="toggleFormSections()">
                            <option value="" <?php echo (empty($form['user_type'])) ? 'selected' : ''; ?>>-- Select account type --</option>
                            <option value="officer" <?php echo (isset($form['user_type']) && $form['user_type'] === 'officer') ? 'selected' : ''; ?>>Loan Officer</option>
                            <option value="admin" <?php echo (isset($form['user_type']) && $form['user_type'] === 'admin') ? 'selected' : ''; ?>>Administrator</option>
                        </select>
                        <?php renderFieldErrors('user_type'); ?>
                    </div>
                    <div class="form-group">
                        <label for="username">Full Name <span style="color: red;">*</span></label>
                        <input type="text" name="username" id="username" required value="<?php echo htmlspecialchars($form['username'] ?? ''); ?>">
                        <?php renderFieldErrors('username'); ?>
                    </div>
                    <div class="form-group">
                        <label for="email">Email Address <span style="color: red;">*</span></label>
                        <input type="email" name="email" id="email" required value="<?php echo htmlspecialchars($form['email'] ?? ''); ?>">
                        <?php renderFieldErrors('email'); ?>
                    </div>
                    <div class="form-group">
                        <label for="primary_phone">Primary Telephone <span style="color: red;">*</span></label>
                        <input type="tel" name="primary_phone" id="primary_phone" required value="<?php echo htmlspecialchars($form['primary_phone'] ?? ''); ?>">
                        <?php renderFieldErrors('primary_phone'); ?>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group officer-only">
                        <label for="additional_phones">Additional Telephone Numbers</label>
                        <textarea name="additional_phones" id="additional_phones" rows="2" placeholder="Separate multiple numbers with commas"><?php echo htmlspecialchars($form['additional_phones'] ?? ''); ?></textarea>
                    </div>
                    <div class="form-group officer-only">
                        <label for="languages">Languages Fluent In <span style="color: red;">*</span></label>
                        <input type="text" name="languages" id="languages" required value="<?php echo htmlspecialchars($form['languages'] ?? ''); ?>" placeholder="e.g., English, Luganda, Swahili">
                        <?php renderFieldErrors('languages'); ?>
                    </div>
                    <div class="form-group">
                        <label for="password">Password <span style="color: red;">*</span></label>
                        <input type="password" name="password" id="password" required>
                        <?php renderFieldErrors('password'); ?>
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Confirm Password <span style="color: red;">*</span></label>
                        <input type="password" name="confirm_password" id="confirm_password" required>
                        <?php renderFieldErrors('confirm_password'); ?>
                    </div>
                </div>
            </fieldset>

            <!-- Officer-only sections -->
            <fieldset class="officer-only" id="personal-info-section">
                <legend>Personal Information</legend>
                <div class="form-row">
                    <div class="form-group">
                        <label for="date_of_birth">Date of Birth <span style="color: red;">*</span></label>
                        <input type="date" name="date_of_birth" id="date_of_birth" required value="<?php echo htmlspecialchars($form['date_of_birth'] ?? ''); ?>">
                        <?php renderFieldErrors('date_of_birth'); ?>
                    </div>
                    <div class="form-group">
                        <label for="gender">Gender <span style="color: red;">*</span></label>
                        <select name="gender" id="gender" required>
                            <option value="">Select gender</option>
                            <option value="male" <?php echo (isset($form['gender']) && $form['gender'] === 'male') ? 'selected' : ''; ?>>Male</option>
                            <option value="female" <?php echo (isset($form['gender']) && $form['gender'] === 'female') ? 'selected' : ''; ?>>Female</option>
                        </select>
                        <?php renderFieldErrors('gender'); ?>
                    </div>
                    <div class="form-group">
                        <label for="national_id">National ID (Optional)</label>
                        <input type="text" name="national_id" id="national_id" value="<?php echo htmlspecialchars($form['national_id'] ?? ''); ?>" placeholder="NIN (any format)">
                        <?php renderFieldErrors('national_id'); ?>
                    </div>
                </div>
                <div class="form-group">
                    <label for="address">Address <span style="color: red;">*</span></label>
                    <textarea name="address" id="address" rows="2" required><?php echo htmlspecialchars($form['address'] ?? ''); ?></textarea>
                    <?php renderFieldErrors('address'); ?>
                </div>
            </fieldset>

            <fieldset class="officer-only" id="parents-section">
                <legend>Parents Information</legend>
                <div class="form-group">
                    <label>Are both parents alive? <span style="color: red;">*</span></label>
                    <div>
                        <label><input type="radio" name="parents_alive" value="yes" <?php echo (!isset($form['parents_alive']) || $form['parents_alive'] === 'yes') ? 'checked' : ''; ?> onchange="toggleParentsDetails()"> Yes</label>
                        <label style="margin-left: 15px;"><input type="radio" name="parents_alive" value="no" <?php echo (isset($form['parents_alive']) && $form['parents_alive'] === 'no') ? 'checked' : ''; ?> onchange="toggleParentsDetails()"> No</label>
                    </div>
                </div>
                <div id="parents-status-group" class="hidden">
                    <div class="form-group">
                        <label>Who is deceased? <span style="color: red;">*</span></label>
                        <div>
                            <label><input type="radio" name="parents_status" value="father_dead" onchange="toggleParentFields()"> Father</label>
                            <label style="margin-left: 15px;"><input type="radio" name="parents_status" value="mother_dead" onchange="toggleParentFields()"> Mother</label>
                            <label style="margin-left: 15px;"><input type="radio" name="parents_status" value="both_dead" onchange="toggleParentFields()"> Both</label>
                        </div>
                    </div>
                </div>
                <div id="parents-details">
                    <h4>Father Details</h4>
                    <div class="form-row" id="father-details">
                        <div class="form-group">
                            <label for="father_name">Name</label>
                            <input type="text" name="father_name" id="father_name" value="<?php echo htmlspecialchars($form['father_name'] ?? ''); ?>">
                                <?php renderFieldErrors('father_name'); ?>
                        </div>
                        <div class="form-group">
                            <label for="father_national_id">National ID</label>
                            <input type="text" name="father_national_id" id="father_national_id" value="<?php echo htmlspecialchars($form['father_national_id'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="form-row" id="father-details-row2">
                        <div class="form-group">
                            <label for="father_address">Address</label>
                            <input type="text" name="father_address" id="father_address" value="<?php echo htmlspecialchars($form['father_address'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="father_contacts">Contacts</label>
                            <input type="text" name="father_contacts" id="father_contacts" value="<?php echo htmlspecialchars($form['father_contacts'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="father_national_id_doc">Father National ID Document</label>
                        <input type="file" name="father_national_id_doc" id="father_national_id_doc" accept="image/*,.pdf">
                        <small>Max 10MB. Images or PDF only.</small>
                    </div>
                    <h4>Mother Details</h4>
                    <div class="form-row" id="mother-details">
                        <div class="form-group">
                            <label for="mother_name">Name</label>
                            <input type="text" name="mother_name" id="mother_name" value="<?php echo htmlspecialchars($form['mother_name'] ?? ''); ?>">
                                <?php renderFieldErrors('mother_name'); ?>
                        </div>
                        <div class="form-group">
                            <label for="mother_national_id">National ID</label>
                            <input type="text" name="mother_national_id" id="mother_national_id" value="<?php echo htmlspecialchars($form['mother_national_id'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="form-row" id="mother-details-row2">
                        <div class="form-group">
                            <label for="mother_address">Address</label>
                            <input type="text" name="mother_address" id="mother_address" value="<?php echo htmlspecialchars($form['mother_address'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="mother_contacts">Contacts</label>
                            <input type="text" name="mother_contacts" id="mother_contacts" value="<?php echo htmlspecialchars($form['mother_contacts'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="mother_national_id_doc">Mother National ID Document</label>
                        <input type="file" name="mother_national_id_doc" id="mother_national_id_doc" accept="image/*,.pdf">
                        <small>Max 10MB. Images or PDF only.</small>
                    </div>
                </div>
            </fieldset>

            <fieldset class="officer-only" id="next-of-kin-section">
                <legend>Next of Kin</legend>
                <div class="form-row">
                    <div class="form-group">
                        <label for="next_of_kin_name">Full Name <span style="color: red;">*</span></label>
                        <input type="text" name="next_of_kin_name" id="next_of_kin_name" required value="<?php echo htmlspecialchars($form['next_of_kin_name'] ?? ''); ?>">
                        <?php renderFieldErrors('next_of_kin_name'); ?>
                    </div>
                    <div class="form-group">
                        <label for="next_of_kin_relationship">Relationship <span style="color: red;">*</span></label>
                        <select name="next_of_kin_relationship" id="next_of_kin_relationship" required>
                            <?php $nk_opts = ['Father','Mother','Sister','Brother','Friend','Wife','Husband','Son','Daughter']; ?>
                            <option value="">-- Select Relationship --</option>
                            <?php foreach ($nk_opts as $opt): ?>
                                <option value="<?php echo $opt; ?>" <?php echo (isset($form['next_of_kin_relationship']) && $form['next_of_kin_relationship']==$opt) ? 'selected' : ''; ?>><?php echo $opt; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="next_of_kin_phone">Phone Number <span style="color: red;">*</span></label>
                        <input type="text" name="next_of_kin_phone" id="next_of_kin_phone" required value="<?php echo htmlspecialchars($form['next_of_kin_phone'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="next_of_kin_address">Address <span style="color: red;">*</span></label>
                        <input type="text" name="next_of_kin_address" id="next_of_kin_address" required value="<?php echo htmlspecialchars($form['next_of_kin_address'] ?? ''); ?>">
                    </div>
                </div>
            </fieldset>

            <fieldset class="officer-only" id="documents-section">
                <legend>Document Uploads</legend>
                <div class="form-group">
                    <label for="officer_national_id">Officer National ID Document <span style="color: red;">*</span></label>
                    <input type="file" name="officer_national_id" id="officer_national_id" accept="image/*,.pdf" required>
                    <small>Max 10MB. Images or PDF only.</small>
                </div>
                <!-- Passport photo field removed -->
                <div class="form-group">
                    <label for="other_documents">Other Relevant Documents</label>
                    <input type="file" name="other_documents[]" id="other_documents" multiple accept="image/*,.pdf,.doc,.docx">
                    <small>You can select multiple files. Max 10MB per file.</small>
                </div>
                <div id="other-docs-descriptions"></div>
            </fieldset>

            <fieldset class="officer-only" id="education-section">
                <legend>Education</legend>
                <small>UCE is required as the base level. You can add additional education levels.</small>
                <div id="education-entries">
                    <div class="education-entry" data-index="0">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="education_level_0">Education Level <span style="color: red;">*</span></label>
                                <select name="education_level[]" id="education_level_0" required>
                                    <option value="">Select level</option>
                                    <option value="UCE" selected>UCE (Uganda Certificate of Education)</option>
                                    <option value="UACE">UACE (Uganda Advanced Certificate of Education)</option>
                                    <option value="Certificate">Certificate</option>
                                    <option value="Diploma">Diploma</option>
                                    <option value="Bachelor">Bachelor's Degree</option>
                                    <option value="Master">Master's Degree</option>
                                    <option value="PhD">PhD</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="education_institution_0">Institution</label>
                                <input type="text" name="education_institution[]" id="education_institution_0" placeholder="School/University name">
                            </div>
                            <div class="form-group">
                                <label for="education_year_0">Year Completed</label>
                                <input type="text" name="education_year[]" id="education_year_0" placeholder="e.g., 2020">
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="education_documents_0">Proof Document</label>
                            <input type="file" name="education_documents[]" id="education_documents_0" accept="image/*,.pdf">
                            <small>Max 10MB. Upload certificate/transcript as proof.</small>
                        </div>
                    </div>
                </div>
                <button type="button" class="add-education" onclick="addEducationEntry()">
                    <i class="fas fa-plus"></i> Add Another Education Level
                </button>
            </fieldset>

            <button type="submit" class="btn">
                <i class="fas fa-user-check"></i> Submit Registration
            </button>
        </form>
        <?php endif; ?>

        <div class="footer-links">
            <a href="index.php">← Back to Home</a>
        </div>
    </div>

    <script>
        let educationIndex = 1;

        function toggleFormSections() {
            const userType = document.getElementById('user_type').value;
            const officerSections = document.querySelectorAll('.officer-only');
            const adminOnly = document.querySelectorAll('.admin-only');
            
            if (userType === 'admin') {
                officerSections.forEach(section => section.classList.add('hidden'));
                adminOnly.forEach(el => el.classList.remove('hidden'));
            } else {
                officerSections.forEach(section => section.classList.remove('hidden'));
                adminOnly.forEach(el => el.classList.add('hidden'));
            }
        }

        function toggleParentsDetails() {
            const aliveValue = document.querySelector('input[name="parents_alive"]:checked')?.value || 'yes';
            const statusGroup = document.getElementById('parents-status-group');
            const detailsSection = document.getElementById('parents-details');
            
            if (aliveValue === 'no') {
                statusGroup.classList.remove('hidden');
            } else {
                statusGroup.classList.add('hidden');
                // Reset parent status
                document.querySelectorAll('input[name="parents_status"]').forEach(radio => radio.checked = false);
                toggleParentFields();
            }
        }

        function toggleParentFields() {
            const status = document.querySelector('input[name="parents_status"]:checked')?.value || 'both_alive';
            const parentsAlive = document.querySelector('input[name="parents_alive"]:checked')?.value || 'yes';
            
            if (parentsAlive === 'yes') {
                // Show both parents
                document.getElementById('father-details').style.display = 'grid';
                document.getElementById('father-details-row2').style.display = 'grid';
                document.getElementById('mother-details').style.display = 'grid';
                document.getElementById('mother-details-row2').style.display = 'grid';
                document.getElementById('father_national_id_doc').closest('.form-group').style.display = 'block';
                document.getElementById('mother_national_id_doc').closest('.form-group').style.display = 'block';
            } else {
                if (status === 'father_dead') {
                    // Hide father, show mother
                    document.getElementById('father-details').style.display = 'none';
                    document.getElementById('father-details-row2').style.display = 'none';
                    document.getElementById('mother-details').style.display = 'grid';
                    document.getElementById('mother-details-row2').style.display = 'grid';
                    document.getElementById('father_national_id_doc').closest('.form-group').style.display = 'none';
                    document.getElementById('mother_national_id_doc').closest('.form-group').style.display = 'block';
                } else if (status === 'mother_dead') {
                    // Show father, hide mother
                    document.getElementById('father-details').style.display = 'grid';
                    document.getElementById('father-details-row2').style.display = 'grid';
                    document.getElementById('mother-details').style.display = 'none';
                    document.getElementById('mother-details-row2').style.display = 'none';
                    document.getElementById('father_national_id_doc').closest('.form-group').style.display = 'block';
                    document.getElementById('mother_national_id_doc').closest('.form-group').style.display = 'none';
                } else if (status === 'both_dead') {
                    // Hide both
                    document.getElementById('father-details').style.display = 'none';
                    document.getElementById('father-details-row2').style.display = 'none';
                    document.getElementById('mother-details').style.display = 'none';
                    document.getElementById('mother-details-row2').style.display = 'none';
                    document.getElementById('father_national_id_doc').closest('.form-group').style.display = 'none';
                    document.getElementById('mother_national_id_doc').closest('.form-group').style.display = 'none';
                }
            }
        }

        function addEducationEntry() {
            const container = document.getElementById('education-entries');
            const entry = document.createElement('div');
            entry.className = 'education-entry';
            entry.setAttribute('data-index', educationIndex);
            
            entry.innerHTML = `
                <div class="form-row">
                    <div class="form-group">
                        <label for="education_level_${educationIndex}">Education Level <span style="color: red;">*</span></label>
                        <select name="education_level[]" id="education_level_${educationIndex}" required>
                            <option value="">Select level</option>
                            <option value="UCE">UCE (Uganda Certificate of Education)</option>
                            <option value="UACE">UACE (Uganda Advanced Certificate of Education)</option>
                            <option value="Certificate">Certificate</option>
                            <option value="Diploma">Diploma</option>
                            <option value="Bachelor">Bachelor's Degree</option>
                            <option value="Master">Master's Degree</option>
                            <option value="PhD">PhD</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="education_institution_${educationIndex}">Institution</label>
                        <input type="text" name="education_institution[]" id="education_institution_${educationIndex}" placeholder="School/University name">
                    </div>
                    <div class="form-group">
                        <label for="education_year_${educationIndex}">Year Completed</label>
                        <input type="text" name="education_year[]" id="education_year_${educationIndex}" placeholder="e.g., 2020">
                    </div>
                </div>
                <div class="form-group">
                    <label for="education_documents_${educationIndex}">Proof Document</label>
                    <input type="file" name="education_documents[]" id="education_documents_${educationIndex}" accept="image/*,.pdf">
                    <small>Max 10MB. Upload certificate/transcript as proof.</small>
                </div>
                <button type="button" class="remove-education" onclick="removeEducationEntry(${educationIndex})">
                    <i class="fas fa-trash"></i> Remove
                </button>
            `;
            
            container.appendChild(entry);
            educationIndex++;
        }

        function removeEducationEntry(index) {
            const entry = document.querySelector(`.education-entry[data-index="${index}"]`);
            if (entry) {
                entry.remove();
            }
        }

        // Handle other documents file selection
        document.getElementById('other_documents')?.addEventListener('change', function(e) {
            const files = e.target.files;
            const descContainer = document.getElementById('other-docs-descriptions');
            descContainer.innerHTML = '';
            
            if (files.length > 0) {
                Array.from(files).forEach((file, index) => {
                    const div = document.createElement('div');
                    div.className = 'form-group';
                    div.innerHTML = `
                        <label>Description for ${file.name}</label>
                        <input type="text" name="other_documents_desc[]" placeholder="Optional description">
                    `;
                    descContainer.appendChild(div);
                });
            }
        });

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            toggleFormSections();
            toggleParentsDetails();
            toggleParentFields();
        });
    </script>
</body>
</html>
