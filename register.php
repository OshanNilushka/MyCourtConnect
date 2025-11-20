<?php
session_start();
require_once __DIR__ . "/classes/Database.php";
require_once "client_register.php";
require_once "lawyer_register.php";
require_once "student_register.php";

$db = new Database();
$client = new ClientRegister($db->getConnection());
$lawyer = new LawyerRegister($db->getConnection());
$student = new StudentRegister($db->getConnection());

$client->handlePost();
$lawyer->handlePost();
$student->handlePost();

$lawyerProfileImage = '';
if (!empty($lawyer->fields['profile_image'])) {
  $lawyerProfileImage = $lawyer->fields['profile_image'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <title>Register | MyCourtConnect</title>
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;700;900&display=swap" rel="stylesheet">
  <link href="style.css" rel="stylesheet">
  <style>
    /* Theme-aware CSS variables for register page */
    :root {
      --register-bg-light: url('https://images.squarespace-cdn.com/content/v1/5a219a67ccc5c57d4d56d145/1679953047237-N2ZODZBSB3RC3Y00CL4H/Screen+Shot+2023-03-27+at+4.37.16+PM.png?format=1500w.jpg');
      --register-bg-dark: url('https://images.unsplash.com/photo-1451187580459-43490279c0fa?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80');
      --register-card-bg: rgba(255, 245, 235, 0.97);
      --register-text-color: #7a4a1a;
      --register-border-color: #e6d3c2;
      --register-input-bg: #fdf6f0;
      --register-label-color: #7a4a1a;
      --register-placeholder-color: #9ca3af;
    }

    /* Dark theme variables */
    body[data-theme="dark"] {
      --register-card-bg: rgba(25, 25, 35, 0.95);
      --register-text-color: #e0e0e0;
      --register-border-color: #3a3a4a;
      --register-input-bg: #2a2a3a;
      --register-label-color: #f0f0f0;
      --register-placeholder-color: #9ca3af;
    }

    body { 
      min-height: 100vh; 
      background: var(--register-bg-light) no-repeat center center fixed; 
      background-size: cover; 
      font-family: 'Inter', Arial, sans-serif; 
      display: flex; 
      align-items: center; 
      justify-content: center;
      transition: background-image 0.5s ease;
      color: var(--register-text-color);
    }

    /* Dark theme background */
    body[data-theme="dark"] {
      background: var(--register-bg-dark) no-repeat center center fixed;
      background-size: cover;
    }
    .register-card { 
      background: var(--register-card-bg); 
      border-radius: 2.2rem; 
      box-shadow: 0 12px 40px 0 rgba(120, 72, 15, 0.13), 0 2px 4px 0 rgba(180, 140, 90, 0.08); 
      padding: 2.7rem 2.2rem 2.2rem 2.2rem; 
      max-width: 700px; 
      width: 100%; 
      margin: 2rem 0; 
      animation: fadeIn 1s; 
      backdrop-filter: none; 
      border: 1.5px solid var(--register-border-color);
      transition: all 0.3s ease;
    }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(30px);} to { opacity: 1; transform: translateY(0);} }
    .role-toggle { display: flex; gap: 1.2rem; justify-content: center; margin-bottom: 2.2rem; }
    .role-btn { 
      padding: 0.8rem 2.5rem; 
      border-radius: 999px; 
      border: 0; 
      background: var(--register-input-bg); 
      font-weight: 700; 
      font-size: 1.13rem; 
      cursor: pointer; 
      transition: all 0.2s ease; 
      color: var(--register-text-color); 
      box-shadow: 0 2px 8px rgba(120, 72, 15, 0.04); 
      letter-spacing: 0.02em; 
    }
    .role-btn.active { 
      background: linear-gradient(90deg,#6366f1,#8b5cf6 80%); 
      color: #fff; 
      box-shadow: 0 6px 20px rgba(120, 72, 15, 0.13); 
      transform: scale(1.07); 
      border: 1.5px solid var(--register-border-color); 
    }
    .form-section { display: none; }
    .form-section.active { display: block; }
    .form-label { 
      font-weight: 700; 
      color: var(--register-label-color); 
      letter-spacing: 0.01em; 
      margin-bottom: 0.5rem;
      font-size: 0.95rem;
    }
    .form-control, .form-select { 
      border-radius: 1.1rem; 
      background: var(--register-input-bg); 
      border: 1.5px solid var(--register-border-color); 
      color: var(--register-text-color); 
      font-size: 1rem; 
      padding: 0.8rem 1.1rem; 
      margin-bottom: 1rem; 
      transition: all 0.2s ease; 
    }
    .form-control:focus, .form-select:focus { 
      border-color: #6366f1; 
      box-shadow: 0 0 0 2px rgba(99,102,241,0.13); 
      background: var(--register-input-bg); 
    }
    
    /* Placeholder styling for better visibility */
    .form-control::placeholder,
    .form-select::placeholder,
    input::placeholder,
    textarea::placeholder {
      color: var(--register-placeholder-color) !important;
      opacity: 0.8;
      font-style: italic;
    }
    .btn-gradient { background: linear-gradient(90deg, #b88a5a 0%, #e6c3a1 100%); color: #fff; font-weight: 700; border: none; border-radius: 2rem; padding: 0.8rem 2.2rem; font-size: 1.13rem; box-shadow: 0 4px 16px 0 rgba(120, 72, 15, 0.08); transition: background 0.2s, transform 0.2s; letter-spacing: 0.03em; }
    .btn-gradient:hover { background: linear-gradient(90deg, #e6c3a1 0%, #b88a5a 100%); transform: translateY(-2px) scale(1.04); color: #fff; }
    .divider { text-align: center; color: var(--register-label-color); margin: 2rem 0 1rem 0; font-size: 1rem; font-weight: 600; letter-spacing: 0.1em; }
    .alert { border-radius: 1rem; font-size: 1rem; border: 1.5px solid var(--register-border-color); background: var(--register-input-bg); color: var(--register-text-color); }
    .alert-success { background: var(--register-input-bg); color: var(--register-text-color); border-color: var(--register-border-color); }
    .alert-danger { background: var(--register-input-bg); color: var(--register-text-color); border-color: var(--register-border-color); }
    .form-check-label { font-weight: 500; margin-right: 1.2rem; color: var(--register-label-color); }
    .form-check-input:checked { background-color: #b88a5a; border-color: #b88a5a; }
    .form-check-input { pointer-events: auto; }
    .form-check { pointer-events: auto; }
    /* Prevent any form submission on checkbox click */
    .form-check-input:focus { outline: none; }
    .register-card h2 { font-size: 2.2rem; letter-spacing: 0.03em; margin-bottom: 1.5rem; background: linear-gradient(90deg, #b88a5a 0%, #e6c3a1 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
    .btn-link { color: var(--register-label-color) !important; font-weight: 700; letter-spacing: 0.02em; text-decoration: none; transition: color 0.2s; color: #0066FF;}
    .btn-link:hover { color: var(--register-text-color) !important; text-decoration: none; }
    .lawyer-profile-img { display: block; margin: 0 auto 1.2rem auto; width: 110px; height: 110px; object-fit: cover; border-radius: 50%; border: 3px solid #b88a5a; background: #fff; }
    @keyframes pulse { 0% { transform: scale(1); } 50% { transform: scale(1.05); } 100% { transform: scale(1); } }
    #collegeIdPreview { animation: slideIn 0.3s ease-out; }
    @keyframes slideIn { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }
    @media (max-width: 700px) { .register-card { padding: 1.2rem 0.5rem; } .register-card h2 { font-size: 1.5rem; } }
    
    /* Password visibility toggle */
    .password-container { position: relative; }
    .password-toggle { position: absolute; right: 12px; top: 50%; transform: translateY(-50%); background: none; border: none; color: var(--register-text-color); cursor: pointer; padding: 4px; z-index: 10; }
    .password-toggle:hover { color: var(--register-label-color); }
    .password-toggle .fa { font-size: 14px; }
  </style>
</head>
<body>
  <div class="register-card shadow-lg">
    <h2 class="mb-3 fw-bold text-center" style="background: linear-gradient(90deg, #0066FF 0%, #FF6B35 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">
      <i class="fa-solid fa-user-plus"></i> Create Account
    </h2>
    <div class="role-toggle mb-4">
      <button class="role-btn active" id="clientBtn" type="button"><i class="fa fa-user"></i> Client</button>
      <button class="role-btn" id="lawyerBtn" type="button"><i class="fa fa-gavel"></i> Lawyer</button>
      <button class="role-btn" id="studentBtn" type="button"><i class="fa fa-graduation-cap"></i> Law Apprentice</button>
    </div>
    <!-- Lawyer Registration Form -->
    <div class="form-section" id="lawyerForm" style="position:relative;">
      <?php if ($lawyer->success): ?>
        <div class="alert alert-success text-center"><?= htmlspecialchars($lawyer->success) ?></div>
      <?php elseif ($lawyer->errors): ?>
        <div class="alert alert-danger"><ul><?php foreach ($lawyer->errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul></div>
      <?php endif; ?>

      <?php if (!empty($lawyerProfileImage) && file_exists($lawyerProfileImage)): ?>
        <img src="<?= htmlspecialchars($lawyerProfileImage) ?>" alt="Profile Image" class="lawyer-profile-img mb-3">
      <?php else: ?>
        <img src="https://cdn-icons-png.flaticon.com/512/3135/3135715.png" alt="Profile Image" class="lawyer-profile-img mb-3">
      <?php endif; ?>

      <?php if (!$lawyer->success): ?>
      <form method="POST" enctype="multipart/form-data" data-validate="true" autocomplete="off" onsubmit="return validateLawyerForm()">
        <input type="hidden" name="role" value="lawyer">
        <div class="mb-3">
          <div class="form-group">
            <label class="form-label">Full Name</label>
            <input type="text" name="full_name" class="form-control" required 
                   data-validate="required|name" placeholder="John Doe" 
                   value="<?= htmlspecialchars($lawyer->fields['full_name']) ?>">
          </div>
        </div>
        <div class="mb-3">
          <div class="form-group">
            <label class="form-label">Gender</label>
            <select name="gender" class="form-select" required data-validate="required">
              <option value="">Select Gender</option>
              <option value="Male" <?= ($lawyer->fields['gender'] ?? '') === 'Male' ? 'selected' : '' ?>>Male</option>
              <option value="Female" <?= ($lawyer->fields['gender'] ?? '') === 'Female' ? 'selected' : '' ?>>Female</option>
              <option value="Other" <?= ($lawyer->fields['gender'] ?? '') === 'Other' ? 'selected' : '' ?>>Other</option>
            </select>
          </div>
        </div>
        <div class="mb-3">
          <div class="form-group">
            <label class="form-label">NIC Number</label>
            <input type="text" name="nic" class="form-control" required 
                   data-validate="required|nic" placeholder="123456789V or 12345678901"
                   value="<?= htmlspecialchars($lawyer->fields['nic']) ?>">
          </div>
        </div>
        <div class="mb-3">
          <div class="form-group">
            <label class="form-label">Date of Birth</label>
            <input type="date" name="dob" class="form-control" required 
                   data-validate="required" value="<?= htmlspecialchars($lawyer->fields['dob']) ?>">
          </div>
        </div>
        <div class="mb-3">
          <div class="form-group">
            <label class="form-label">Phone Number</label>
            <input type="tel" name="phone" class="form-control" required 
                   data-validate="required|phone" placeholder="0771234567" pattern="[0-9]{10}"
                   title="Phone number must be exactly 10 digits"
                   value="<?= htmlspecialchars($lawyer->fields['phone']) ?>">
          </div>
        </div>
        <div class="mb-3">
          <div class="form-group">
            <label class="form-label">Email Address</label>
            <input type="email" name="email" class="form-control" required 
                   data-validate="required|email" data-realtime="true" placeholder="you@example.com"
                   value="<?= htmlspecialchars($lawyer->fields['email']) ?>">
          </div>
        </div>
        <div class="mb-3">
          <div class="form-group">
            <label class="form-label">Sri Lanka Bar Association Membership Number</label>
            <input type="text" name="bar_membership_no" class="form-control" required 
                   data-validate="required|barNumber" placeholder="BAR12345"
                   value="<?= htmlspecialchars($lawyer->fields['bar_membership_no']) ?>">
          </div>
        </div>
        <div class="mb-3">
          <div class="form-group">
            <label class="form-label">Scanned copy of Bar Association ID Card</label>
            <input type="file" name="bar_id_scan" class="form-control" accept="image/*,application/pdf" <?= $lawyer->success ? '' : 'required' ?>>
          </div>
        </div>
        <div class="mb-3">
          <div class="form-group">
            <label class="form-label">Profile Image</label>
            <input type="file" name="profile_image" class="form-control" accept="image/*" <?= $lawyer->success ? '' : 'required' ?>>
          </div>
        </div>
        <div class="mb-3">
          <div class="form-group">
            <label class="form-label">Year of Admission to the Bar</label>
            <input type="number" name="admission_year" class="form-control" min="1900" max="<?= date('Y') ?>" 
                   required data-validate="required|year" placeholder="e.g., 2015"
                   value="<?= htmlspecialchars($lawyer->fields['admission_year']) ?>">
          </div>
        </div>
        <div class="mb-3">
          <div class="form-group">
            <label class="form-label">Type of Practice <span class="text-danger">*</span></label>
            <div class="mb-2">
              <!-- First row -->
              <div class="row mb-2">
                <div class="col-md-4">
                  <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="practice_types[]" value="Criminal Law" 
                           <?= (isset($_POST['practice_types']) && in_array('Criminal Law', $_POST['practice_types'])) ? 'checked' : '' ?>>
                    <label class="form-check-label">Criminal Law</label>
                  </div>
                </div>
                <div class="col-md-4">
                  <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="practice_types[]" value="Civil Law"
                           <?= (isset($_POST['practice_types']) && in_array('Civil Law', $_POST['practice_types'])) ? 'checked' : '' ?>>
                    <label class="form-check-label">Civil Law</label>
                  </div>
                </div>
                <div class="col-md-4">
                  <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="practice_types[]" value="Business Law"
                           <?= (isset($_POST['practice_types']) && in_array('Business Law', $_POST['practice_types'])) ? 'checked' : '' ?>>
                    <label class="form-check-label">Business Law</label>
                  </div>
                </div>
              </div>
              
              <!-- Second row -->
              <div class="row mb-2">
                <div class="col-md-4">
                  <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="practice_types[]" value="Administrative Law"
                           <?= (isset($_POST['practice_types']) && in_array('Administrative Law', $_POST['practice_types'])) ? 'checked' : '' ?>>
                    <label class="form-check-label">Administrative Law</label>
                  </div>
                </div>
                <div class="col-md-4">
                  <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="practice_types[]" value="International Law"
                           <?= (isset($_POST['practice_types']) && in_array('International Law', $_POST['practice_types'])) ? 'checked' : '' ?>>
                    <label class="form-check-label">International Law</label>
                  </div>
                </div>
                <div class="col-md-4">
                  <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="practice_types[]" value="IPR Law"
                           <?= (isset($_POST['practice_types']) && in_array('IPR Law', $_POST['practice_types'])) ? 'checked' : '' ?>>
                    <label class="form-check-label">IPR Law</label>
                  </div>
                </div>
              </div>
            </div>
            
            <!-- Other practice types text area (always visible) -->
            <div class="form-group mt-3">
              <label class="form-label">Other Practice Areas</label>
              <textarea name="other_practice_types" class="form-control" rows="3" 
                        placeholder="Please specify any other areas of legal practice..."><?= htmlspecialchars($_POST['other_practice_types'] ?? '') ?></textarea>
            </div>
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label">Primary Court of Practice <span class="text-danger">*</span></label>
          <div class="mb-2" id="primary-courts-group">
            <?php
            $courts = [
              "Supreme Court","Court of Appeal","High Court","District Court","Magistrate’s Court",
              "Labour Tribunal","Industrial Court","Commercial High Court"
            ];
            foreach ($courts as $c) {
              echo '<div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="primary_courts[]" value="'.htmlspecialchars($c).'"> <label class="form-check-label">'.htmlspecialchars($c).'</label></div>';
            }
            ?>
            <div class="form-check form-check-inline">
              <input class="form-check-input" type="checkbox" name="primary_courts[]" value="Other"> <label class="form-check-label">Other</label>
            </div>
            <input type="text" name="other_court" class="form-control mt-2" placeholder="If Other, please specify">
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label">Preferred Geographical Jurisdiction (Districts/Areas of Practice) <span class="text-danger">*</span></label>
          <div class="mb-2" id="jurisdictions-group" style="max-height:110px;overflow-y:auto;">
            <?php
            $districts = [
              "Colombo","Gampaha","Kalutara","Kandy","Matale","Nuwara Eliya","Galle","Matara","Hambantota",
              "Jaffna","Kilinochchi","Mannar","Vavuniya","Mullaitivu","Batticaloa","Ampara","Trincomalee",
              "Kurunegala","Puttalam","Anuradhapura","Polonnaruwa","Badulla","Monaragala","Ratnapura","Kegalle"
            ];
            foreach ($districts as $d) {
              echo '<div class="form-check form-check-inline" style="min-width:140px;"><input class="form-check-input" type="checkbox" name="jurisdictions[]" value="'.htmlspecialchars($d).'"> <label class="form-check-label">'.htmlspecialchars($d).'</label></div>';
            }
            ?>
          </div>
        </div>
        <div class="row">
          <div class="col-md-6 mb-3">
            <div class="form-group">
              <label for="lawyer_password" class="form-label">Password</label>
              <div class="password-container">
                <input type="password" name="password" id="lawyer_password" class="form-control" 
                       minlength="6" required data-validate="required|password" data-strength="true" 
                       data-realtime="true" placeholder="At least 6 characters">
                <button type="button" class="password-toggle" onclick="togglePassword('lawyer_password', this)">
                  <i class="fa fa-eye"></i>
                </button>
              </div>
            </div>
          </div>
          <div class="col-md-6 mb-3">
            <div class="form-group">
              <label for="lawyer_confirm_password" class="form-label">Confirm Password</label>
              <div class="password-container">
                <input type="password" name="confirm_password" id="lawyer_confirm_password" 
                       class="form-control" required data-validate="required|confirmPassword:#lawyer_password" 
                       data-realtime="true" placeholder="Re-enter password">
                <button type="button" class="password-toggle" onclick="togglePassword('lawyer_confirm_password', this)">
                  <i class="fa fa-eye"></i>
                </button>
              </div>
            </div>
          </div>
        </div>
        <button type="submit" class="btn btn-gradient w-100 mt-2"><i class="fa-solid fa-user-check"></i> Register as Lawyer</button>
      </form>
      <?php endif; ?>
    </div>
    <!-- Client Registration Form -->
    <div class="form-section active" id="customerForm">
      <?php if ($client->success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($client->success) ?></div>
      <?php elseif ($client->errors): ?>
        <div class="alert alert-danger"><ul><?php foreach ($client->errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul></div>
      <?php endif; ?>
      <?php if (!$client->success): ?>
      <form method="POST" data-validate="true" autocomplete="off">
        <input type="hidden" name="role" value="client">
        <div class="row">
          <div class="col-md-6 mb-3">
            <div class="form-group">
              <label for="full_name" class="form-label">Full Name</label>
              <input type="text" name="full_name" id="full_name" class="form-control" required 
                     data-validate="required|name" placeholder="John Doe" 
                     value="<?= htmlspecialchars($client->fields['full_name']) ?>">
            </div>
          </div>
          <div class="col-md-6 mb-3">
            <div class="form-group">
              <label for="gender" class="form-label">Gender</label>
              <select name="gender" id="gender" class="form-select" required data-validate="required">
                <option value="">Select Gender</option>
                <option value="Male" <?= ($client->fields['gender'] ?? '') === 'Male' ? 'selected' : '' ?>>Male</option>
                <option value="Female" <?= ($client->fields['gender'] ?? '') === 'Female' ? 'selected' : '' ?>>Female</option>
                <option value="Other" <?= ($client->fields['gender'] ?? '') === 'Other' ? 'selected' : '' ?>>Other</option>
              </select>
            </div>
          </div>
        </div>
        <div class="row">
          <div class="col-md-6 mb-3">
            <div class="form-group">
              <label for="nic" class="form-label">NIC Number</label>
              <input type="text" name="nic" id="nic" class="form-control" required 
                     data-validate="required|nic" placeholder="123456789V or 12345678901" 
                     value="<?= htmlspecialchars($client->fields['nic']) ?>">
            </div>
          </div>
          <div class="col-md-6 mb-3">
            <div class="form-group">
              <label for="dob" class="form-label">Date of Birth</label>
              <input type="date" name="dob" id="dob" class="form-control" required 
                     data-validate="required" value="<?= htmlspecialchars($client->fields['dob']) ?>">
            </div>
          </div>
        </div>
        <div class="row">
          <div class="col-md-6 mb-3">
            <div class="form-group">
              <label for="phone" class="form-label">Phone Number</label>
              <input type="tel" name="phone" id="phone" class="form-control" required 
                     data-validate="required|phone" placeholder="0771234567" pattern="[0-9]{10}"
                     title="Phone number must be exactly 10 digits"
                     value="<?= htmlspecialchars($client->fields['phone']) ?>">
            </div>
          </div>
          <div class="col-md-6 mb-3">
            <div class="form-group">
              <label for="email" class="form-label">Email Address</label>
              <input type="email" name="email" id="email" class="form-control" required 
                     data-validate="required|email" data-realtime="true" placeholder="you@example.com" 
                     value="<?= htmlspecialchars($client->fields['email']) ?>">
            </div>
          </div>
        </div>
        <div class="mb-3">
          <div class="form-group">
            <label for="address" class="form-label">Address</label>
            <input type="text" name="address" id="address" class="form-control" 
                   data-validate="required" placeholder="123 Main St, City" 
                   value="<?= htmlspecialchars($client->fields['address']) ?>">
          </div>
        </div>
        <div class="mb-3">
          <div class="form-group">
            <label for="city" class="form-label">City</label>
            <input type="text" name="city" id="city" class="form-control" 
                   data-validate="required|name" placeholder="Colombo" 
                   value="<?= htmlspecialchars($client->fields['city']) ?>">
          </div>
        </div>
        <div class="row">
          <div class="col-md-6 mb-3">
            <div class="form-group">
              <label for="password" class="form-label">Password</label>
              <div class="password-container">
                <input type="password" name="password" id="customer_password" class="form-control" 
                       required data-validate="required|password" data-strength="true" 
                       data-realtime="true" placeholder="At least 6 characters">
                <button type="button" class="password-toggle" onclick="togglePassword('customer_password', this)">
                  <i class="fa fa-eye"></i>
                </button>
              </div>
            </div>
          </div>
          <div class="col-md-6 mb-3">
            <div class="form-group">
              <label for="confirm_password" class="form-label">Confirm Password</label>
              <div class="password-container">
                <input type="password" name="confirm_password" id="customer_confirm_password" 
                       class="form-control" required data-validate="required|confirmPassword:#customer_password" 
                       data-realtime="true" placeholder="Re-enter password">
                <button type="button" class="password-toggle" onclick="togglePassword('customer_confirm_password', this)">
                  <i class="fa fa-eye"></i>
                </button>
              </div>
            </div>
          </div>
        </div>
        <button type="submit" class="btn btn-gradient w-100 mt-2">
          <i class="fa-solid fa-user-check"></i> Register as Client
        </button>
      </form>
      <?php endif; ?>
    </div>
    <!-- Law Student Registration Form -->
    <div class="form-section" id="studentForm">
      <?php if ($student->success): ?>
        <div class="alert alert-success text-center"><?= htmlspecialchars($student->success) ?></div>
      <?php elseif ($student->errors): ?>
        <div class="alert alert-danger"><ul><?php foreach ($student->errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul></div>
      <?php endif; ?>

      <?php if (!$student->success): ?>
      <form method="POST" enctype="multipart/form-data" data-validate="true" autocomplete="off">
        <input type="hidden" name="role" value="student">
        
        <!-- Basic Information -->
        <h5 class="mb-3 text-primary"><i class="fa fa-user me-2"></i>Basic Information</h5>
        <div class="row">
          <div class="col-md-6 mb-3">
            <div class="form-group">
              <label for="student_full_name" class="form-label">Full Name</label>
              <input type="text" name="full_name" id="student_full_name" class="form-control" 
                     required data-validate="required|name" placeholder="John Doe" 
                     value="<?= htmlspecialchars($student->fields['full_name']) ?>">
            </div>
          </div>
          <div class="col-md-6 mb-3">
            <div class="form-group">
              <label for="student_gender" class="form-label">Gender</label>
              <select name="gender" id="student_gender" class="form-select" required data-validate="required">
                <option value="">Select Gender</option>
                <option value="Male" <?= ($student->fields['gender'] ?? '') === 'Male' ? 'selected' : '' ?>>Male</option>
                <option value="Female" <?= ($student->fields['gender'] ?? '') === 'Female' ? 'selected' : '' ?>>Female</option>
                <option value="Other" <?= ($student->fields['gender'] ?? '') === 'Other' ? 'selected' : '' ?>>Other</option>
              </select>
            </div>
          </div>
        </div>
        <div class="row">
          <div class="col-md-6 mb-3">
            <div class="form-group">
              <label for="student_nic" class="form-label">NIC Number</label>
              <input type="text" name="nic" id="student_nic" class="form-control" 
                     required data-validate="required|nic" placeholder="123456789V or 12345678901" 
                     value="<?= htmlspecialchars($student->fields['nic']) ?>">
            </div>
          </div>
          <div class="col-md-6 mb-3">
            <div class="form-group">
              <label for="student_dob" class="form-label">Date of Birth</label>
              <input type="date" name="dob" id="student_dob" class="form-control" 
                     required data-validate="required" value="<?= htmlspecialchars($student->fields['dob']) ?>">
            </div>
          </div>
        </div>
        <div class="row">
          <div class="col-md-6 mb-3">
            <div class="form-group">
              <label for="student_phone" class="form-label">Phone Number</label>
              <input type="tel" name="phone" id="student_phone" class="form-control" 
                     required data-validate="required|phone" placeholder="0771234567" pattern="[0-9]{10}"
                     title="Phone number must be exactly 10 digits"
                     value="<?= htmlspecialchars($student->fields['phone']) ?>">
            </div>
          </div>
          <div class="col-md-6 mb-3">
            <div class="form-group">
              <label for="student_email" class="form-label">Email Address</label>
              <input type="email" name="email" id="student_email" class="form-control" 
                     required data-validate="required|email" data-realtime="true" placeholder="john@email.com" 
                     value="<?= htmlspecialchars($student->fields['email']) ?>">
            </div>
          </div>
        </div>
        <div class="mb-3">
          <div class="form-group">
            <label for="student_address" class="form-label">Address</label>
            <textarea name="address" id="student_address" class="form-control" rows="2" 
                      required data-validate="required" placeholder="123 Main Street"><?= htmlspecialchars($student->fields['address']) ?></textarea>
          </div>
        </div>
        <div class="mb-3">
          <div class="form-group">
            <label for="student_city" class="form-label">City</label>
            <input type="text" name="city" id="student_city" class="form-control" 
                   required data-validate="required|name" placeholder="Colombo" 
                   value="<?= htmlspecialchars($student->fields['city']) ?>">
          </div>
        </div>

        <!-- Academic Information -->
        <h5 class="mb-3 text-primary mt-4"><i class="fa fa-graduation-cap me-2"></i>Academic Information</h5>
        <div class="row">
          <div class="col-md-6 mb-3">
            <div class="form-group">
              <label for="student_id" class="form-label">
                ID 
                
              </label>
              <!-- Read-only input showing the next College ID -->
              <input type="text" name="student_id" id="student_id" class="form-control" 
                     readonly 
                     value="Loading..." 
                     style="background-color: #e3f2fd; color: #1565c0; font-weight: 600; font-size: 1.05rem; border: 2px solid #64b5f6; cursor: not-allowed;">
              
            </div>
          </div>
          <div class="col-md-6 mb-3">
            <div class="form-group">
              <label for="university" class="form-label">University</label>
              <input type="text" name="university" id="university" class="form-control" 
                     required data-validate="required|name" placeholder="University of Colombo" 
                     value="<?= htmlspecialchars($student->fields['university']) ?>">
            </div>
          </div>
        </div>
        <div class="row">
          <div class="col-md-6 mb-3">
            <div class="form-group">
              <label for="faculty" class="form-label">Faculty</label>
              <input type="text" name="faculty" id="faculty" class="form-control" 
                     data-validate="name" placeholder="Faculty of Law" 
                     value="<?= htmlspecialchars($student->fields['faculty']) ?>">
            </div>
          </div>
          <div class="col-md-6 mb-3">
            <div class="form-group">
              <label for="year_of_study" class="form-label">Year of Study</label>
              <select name="year_of_study" id="year_of_study" class="form-select" required data-validate="required">
                <option value="">Select Year</option>
                <option value="1" <?= ($student->fields['year_of_study'] ?? '') === '1' ? 'selected' : '' ?>>1st Year</option>
                <option value="2" <?= ($student->fields['year_of_study'] ?? '') === '2' ? 'selected' : '' ?>>2nd Year</option>
                <option value="3" <?= ($student->fields['year_of_study'] ?? '') === '3' ? 'selected' : '' ?>>3rd Year</option>
                <option value="4" <?= ($student->fields['year_of_study'] ?? '') === '4' ? 'selected' : '' ?>>4th Year</option>
                <option value="5" <?= ($student->fields['year_of_study'] ?? '') === '5' ? 'selected' : '' ?>>5th Year</option>
              </select>
            </div>
          </div>
        </div>
        <div class="row">
          <div class="col-md-6 mb-3">
            <div class="form-group">
              <label for="degree_program" class="form-label">Degree Program</label>
              <input type="text" name="degree_program" id="degree_program" class="form-control" 
                     data-validate="name" placeholder="LL.B (Hons)" 
                     value="<?= htmlspecialchars($student->fields['degree_program']) ?>">
            </div>
          </div>
          <div class="col-md-6 mb-3">
            <div class="form-group">
              <label for="expected_graduation_year" class="form-label">Expected Graduation Year</label>
              <input type="number" name="expected_graduation_year" id="expected_graduation_year" class="form-control" 
                     min="<?= date('Y') ?>" max="<?= date('Y') + 10 ?>" required data-validate="required|year" 
                     value="<?= htmlspecialchars($student->fields['expected_graduation_year']) ?>">
            </div>
          </div>
        </div>
        <div class="mb-3">
          <div class="form-group">
            <label for="gpa" class="form-label">Current GPA (Optional)</label>
            <input type="number" name="gpa" id="gpa" class="form-control" step="0.01" min="0" max="4" 
                   placeholder="3.75" value="<?= htmlspecialchars($student->fields['gpa']) ?>">
          </div>
        </div>

        <!-- Documents -->
        <h5 class="mb-3 text-primary mt-4"><i class="fa fa-file me-2"></i>Documents</h5>
        <div class="mb-3">
          <div class="form-group">
            <label for="student_id_card" class="form-label">College ID Card</label>
            <input type="file" name="student_id_card" id="student_id_card" class="form-control" 
                   accept="image/*,application/pdf" required data-validate="required">
            <small class="form-text text-muted">Upload scanned copy of your student ID card (Image or PDF)</small>
          </div>
        </div>
        <div class="mb-3">
          <div class="form-group">
            <label for="profile_image" class="form-label">Profile Image</label>
            <input type="file" name="profile_image" id="profile_image" class="form-control" accept="image/*">
            <small class="form-text text-muted">Upload your profile photo (Optional)</small>
          </div>
        </div>

        <!-- Additional Information -->
        <h5 class="mb-3 text-primary mt-4"><i class="fa fa-info-circle me-2"></i>Additional Information</h5>
        <div class="mb-3">
          <div class="form-group">
            <label for="areas_of_interest" class="form-label">Areas of Legal Interest (Optional)</label>
            <textarea name="areas_of_interest" id="areas_of_interest" class="form-control" rows="2" 
                      placeholder="Corporate Law, Criminal Law, Human Rights, etc."><?= htmlspecialchars($student->fields['areas_of_interest']) ?></textarea>
          </div>
        </div>
        <div class="mb-3">
          <div class="form-group">
            <label for="academic_achievements" class="form-label">Academic Achievements (Optional)</label>
            <textarea name="academic_achievements" id="academic_achievements" class="form-control" rows="2" 
                      placeholder="Dean's List, Scholarships, Competitions, etc."><?= htmlspecialchars($student->fields['academic_achievements']) ?></textarea>
          </div>
        </div>

        <!-- Password Section -->
        <div class="row">
          <div class="col-md-6 mb-3">
            <div class="form-group">
              <label for="student_password" class="form-label">Password</label>
              <div class="password-container">
                <input type="password" name="password" id="student_password" class="form-control" 
                       required data-validate="required|password" data-strength="true" data-realtime="true" 
                       placeholder="At least 6 characters">
                <button type="button" class="password-toggle" onclick="togglePassword('student_password', this)">
                  <i class="fa fa-eye"></i>
                </button>
              </div>
            </div>
          </div>
          <div class="col-md-6 mb-3">
            <div class="form-group">
              <label for="student_confirm_password" class="form-label">Confirm Password</label>
              <div class="password-container">
                <input type="password" name="confirm_password" id="student_confirm_password" class="form-control" 
                       required data-validate="required|confirmPassword:#student_password" data-realtime="true" 
                       placeholder="Re-enter password">
                <button type="button" class="password-toggle" onclick="togglePassword('student_confirm_password', this)">
                  <i class="fa fa-eye"></i>
                </button>
              </div>
            </div>
          </div>
        </div>

        <button type="submit" class="btn btn-gradient w-100 mt-2">
          <i class="fa-solid fa-graduation-cap"></i> Register as Law Student
        </button>
      </form>
      <?php endif; ?>
    </div>
    <div class="divider">Already have an account?</div>
    <div class="text-center">
      <a href="login.php" class="btn btn-link fw-bold">Login</a>
    </div>
  </div>
  <script>
    // Global error handler to prevent white screen
    window.addEventListener('error', function(e) {
      console.error('JavaScript error prevented:', e.error);
      e.preventDefault(); // Prevent the error from breaking the page
      return true;
    });

    // Password visibility toggle function
    function togglePassword(inputId, button) {
      const input = document.getElementById(inputId);
      const icon = button.querySelector('i');
      
      if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
      } else {
        input.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
      }
    }

    // Role toggle logic
    const clientBtn = document.getElementById('clientBtn');
    const lawyerBtn = document.getElementById('lawyerBtn');
    const studentBtn = document.getElementById('studentBtn');
    const customerForm = document.getElementById('customerForm');
    const lawyerForm = document.getElementById('lawyerForm');
    const studentForm = document.getElementById('studentForm');
    
    clientBtn.addEventListener('click', function() {
      clientBtn.classList.add('active');
      lawyerBtn.classList.remove('active');
      studentBtn.classList.remove('active');
      customerForm.classList.add('active');
      lawyerForm.classList.remove('active');
      studentForm.classList.remove('active');
    });
    
    lawyerBtn.addEventListener('click', function() {
      lawyerBtn.classList.add('active');
      clientBtn.classList.remove('active');
      studentBtn.classList.remove('active');
      lawyerForm.classList.add('active');
      customerForm.classList.remove('active');
      studentForm.classList.remove('active');
    });
    
    studentBtn.addEventListener('click', function() {
      studentBtn.classList.add('active');
      clientBtn.classList.remove('active');
      lawyerBtn.classList.remove('active');
      studentForm.classList.add('active');
      customerForm.classList.remove('active');
      lawyerForm.classList.remove('active');
    });

    function validateClientForm() {
      const password = document.getElementById('customer_password').value;
      const confirm = document.getElementById('customer_confirm_password').value;
      const phone = document.getElementById('phone').value;
      if (password !== confirm) {
        alert("Passwords do not match.");
        return false;
      }
      if (!/^\d{10}$/.test(phone)) {
        alert("Phone number must be exactly 10 digits.");
        return false;
      }
      return true;
    }
    
    function validateLawyerForm() {
      const password = document.getElementById('lawyer_password').value;
      const confirm = document.getElementById('lawyer_confirm_password').value;
      
      if (password !== confirm) {
        alert("Passwords do not match.");
        return false;
      }
      
      // Check if at least one practice type is selected or other practice types is filled
      const practiceTypes = document.querySelectorAll('input[name="practice_types[]"]:checked');
      const otherPracticeTypes = document.querySelector('textarea[name="other_practice_types"]').value.trim();
      
      if (practiceTypes.length === 0 && otherPracticeTypes === '') {
        alert("Please select at least one Type of Practice or specify in Other Practice Areas.");
        return false;
      }
      
      // Check if at least one primary court is selected
      const courts = document.querySelectorAll('input[name="primary_courts[]"]:checked');
      if (courts.length === 0) {
        alert("Please select at least one Primary Court of Practice.");
        return false;
      }
      
      // Check if at least one jurisdiction is selected
      const jurisdictions = document.querySelectorAll('input[name="jurisdictions[]"]:checked');
      if (jurisdictions.length === 0) {
        alert("Please select at least one Geographical Jurisdiction.");
        return false;
      }
      
      return true;
    }
    
    function validateStudentForm() {
      const password = document.getElementById('student_password').value;
      const confirm = document.getElementById('student_confirm_password').value;
      const phone = document.getElementById('student_phone').value;
      const gpa = document.getElementById('gpa').value;
      
      if (password !== confirm) {
        alert("Passwords do not match.");
        return false;
      }
      
      if (!/^\d{10}$/.test(phone)) {
        alert("Phone number must be exactly 10 digits.");
        return false;
      }
      
      if (gpa && (parseFloat(gpa) < 0 || parseFloat(gpa) > 4.0)) {
        alert("GPA must be between 0.00 and 4.00.");
        return false;
      }
      
      return true;
    }
    
    // Simplified event handling to prevent white screen issues
    document.addEventListener('DOMContentLoaded', function() {
      // Fetch and display next College ID for student registration
      fetchNextCollegeId();
    });

    // Function to fetch next available College ID (with error handling)
    function fetchNextCollegeId() {
      try {
        const studentIdField = document.getElementById('student_id');
        if (!studentIdField) {
          return; // Exit silently if field doesn't exist
        }
        
        fetch('get_next_college_id.php')
          .then(response => response.json())
          .then(data => {
            if (data && data.success) {
              studentIdField.value = data.next_id;
            } else {
              studentIdField.value = 'STU2025001'; // Fallback value
            }
          })
          .catch(error => {
            studentIdField.value = 'STU2025001'; // Fallback value
          });
      } catch (error) {
        // Silently handle any errors to prevent white screen
      }
    }
    
    // Simplified validation function (no longer causing white screen)
    function validateCheckboxGroup(name, containerId, errorMessage) {
      // Function disabled to prevent white screen - validation happens on form submit
      return true;
    }

    // Theme Sync for Register Page (reads theme from home page)
    class RegisterThemeSync {
      constructor() {
        this.body = document.body;
        this.init();
      }
      
      init() {
        // Read theme from localStorage (set by home page theme toggle)
        const savedTheme = localStorage.getItem('mycourtconnect-theme') || 'light';
        this.applyTheme(savedTheme);
        
        // Listen for theme changes from other pages/tabs
        window.addEventListener('storage', (e) => {
          if (e.key === 'mycourtconnect-theme') {
            this.applyTheme(e.newValue || 'light');
          }
        });
      }
      
      applyTheme(theme) {
        this.body.setAttribute('data-theme', theme);
        
        // Smooth transition for background change
        this.body.style.transition = 'background-image 0.5s ease';
        setTimeout(() => {
          this.body.style.transition = '';
        }, 500);
      }
    }

    // Initialize Theme Sync when DOM is loaded
    document.addEventListener('DOMContentLoaded', () => {
      new RegisterThemeSync();
    });
  </script>
  <script src="js/form-validation.js"></script>
</body>
</html>