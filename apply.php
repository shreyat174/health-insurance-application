<?php
session_start();
include "db.php";

// only a logged in applicant can open this page
if (!isset($_SESSION["role"]) || $_SESSION["role"] != "applicant") {
    header("Location: index.php");
    exit();
}

// an applicant can save only one application
$aid = $_SESSION["applicant_id"];
$check = mysqli_query($con, "SELECT id FROM applications WHERE applicant_id=$aid");
if (mysqli_num_rows($check) > 0) {
    header("Location: my_application.php");
    exit();
}

// lists used in the form
$states = array("Andhra Pradesh", "Assam", "Bihar", "Delhi", "Goa", "Gujarat", "Haryana", "Karnataka",
                "Kerala", "Madhya Pradesh", "Maharashtra", "Odisha", "Punjab", "Rajasthan", "Tamil Nadu",
                "Telangana", "Uttar Pradesh", "West Bengal", "Other");
$addons = array("Dental", "Vision", "Maternity", "Critical Illness", "OPD Cover", "Personal Accident");

// medical questions that need a short explanation when the answer is Yes
$questions = array(
    array("pre_existing", "Do you have any pre-existing illness? (eg. diabetes, blood pressure, asthma, thyroid)"),
    array("medication", "Are you currently taking any regular medication?"),
    array("hospitalised", "Have you been hospitalised in the last 3 years?"),
    array("surgery", "Is any surgery or treatment planned in the near future?")
);

// start date can be from today up to 90 days later
$today = date("Y-m-d");
$maxStart = date("Y-m-d", strtotime("+90 days"));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Health Insurance Application - CareShield</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css?v=2" rel="stylesheet" type="text/css" />
    <script src="js/jquery-3.7.1.min.js"></script>
</head>
<body>

<?php include "navbar.php"; ?>

<!-- Heading -->
<header class="banner text-center">
    <h1 id="heading">Health Insurance Application</h1>
    <p>Fill all six sections and save your application</p>
    <button type="button" id="btnInfo" class="btn btn-light btn-sm">Show Instructions</button>
    <div id="instructions">
        <ul>
            <li>All fields marked with <span class="star">*</span> are compulsory.</li>
            <li>Applicant age should be 18 to 65 years. The Senior Citizen plan is for age 60 and above.</li>
            <li>For a Family plan, add 1 to 5 family members.</li>
            <li>If you answer Yes to a medical question, give a short explanation.</li>
            <li>Photo: JPG or PNG, less than 1 MB. ID proof: PDF, JPG or PNG, less than 2 MB.</li>
        </ul>
    </div>
</header>

<div class="container my-4">
    <form id="appForm" name="appForm" action="submit.php" method="post" enctype="multipart/form-data">

        <!-- Section 1 -->
        <div class="card form-section mb-4">
            <div class="card-header">1. Applicant Information</div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label for="name" class="form-label">Full Name <span class="star">*</span></label>
                        <input type="text" class="form-control" id="name" name="name" value="<?php echo $_SESSION["name"]; ?>" readonly>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="email" class="form-label">Email <span class="star">*</span></label>
                        <input type="text" class="form-control" id="email" name="email" value="<?php echo $_SESSION["email"]; ?>" readonly>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="phone" class="form-label">Mobile Number <span class="star">*</span></label>
                        <input type="text" class="form-control" id="phone" name="phone" value="<?php echo $_SESSION["phone"]; ?>" readonly>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="dob" class="form-label">Date of Birth <span class="star">*</span></label>
                        <input type="date" class="form-control" id="dob" name="dob" max="<?php echo $today; ?>">
                        <small class="error" id="dobError"></small>
                        <small class="info" id="ageText"></small>
                    </div>
                    <div class="col-md-8 mb-3">
                        <label class="form-label">Gender <span class="star">*</span></label><br>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="gender" id="male" value="Male">
                            <label class="form-check-label" for="male">Male</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="gender" id="female" value="Female">
                            <label class="form-check-label" for="female">Female</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="gender" id="other" value="Other">
                            <label class="form-check-label" for="other">Other</label>
                        </div>
                        <br><small class="error" id="genderError"></small>
                    </div>
                    <div class="col-md-12 mb-3">
                        <label for="address" class="form-label">Residential Address <span class="star">*</span></label>
                        <textarea class="form-control" id="address" name="address" rows="2" maxlength="200" placeholder="eg. Flat 12, Green Park Apartments, 4th Cross, Indiranagar"></textarea>
                        <small class="error" id="addressError"></small>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="city" class="form-label">City <span class="star">*</span></label>
                        <input type="text" class="form-control" id="city" name="city" placeholder="eg. Bengaluru">
                        <small class="error" id="cityError"></small>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="state" class="form-label">State <span class="star">*</span></label>
                        <select class="form-select" id="state" name="state">
                            <option value="">-- Select State --</option>
                            <?php for ($i = 0; $i < sizeof($states); $i++) { ?>
                                <option><?php echo $states[$i]; ?></option>
                            <?php } ?>
                        </select>
                        <small class="error" id="stateError"></small>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="pincode" class="form-label">PIN Code <span class="star">*</span></label>
                        <input type="text" class="form-control" id="pincode" name="pincode" maxlength="6" placeholder="eg. 560038">
                        <small class="error" id="pincodeError"></small>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="photo" class="form-label">Passport Size Photo <span class="star">*</span></label>
                        <input type="file" class="form-control" id="photo" name="photo">
                        <small class="error" id="photoError"></small>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="id_proof" class="form-label">ID Proof (Aadhaar / PAN / Passport) <span class="star">*</span></label>
                        <input type="file" class="form-control" id="id_proof" name="id_proof">
                        <small class="error" id="id_proofError"></small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section 2 -->
        <div class="card form-section mb-4">
            <div class="card-header">2. Coverage and Plan Details</div>
            <div class="card-body">
                <label class="form-label">Plan Type <span class="star">*</span></label>
                <div class="plan-options mb-1" id="plan_type">
                    <label class="plan-option">
                        <input type="radio" name="plan_type" value="Individual">
                        <b>Individual</b><br><small>Covers only you (age 18 - 59)</small>
                    </label>
                    <label class="plan-option">
                        <input type="radio" name="plan_type" value="Family">
                        <b>Family</b><br><small>You + up to 5 family members</small>
                    </label>
                    <label class="plan-option">
                        <input type="radio" name="plan_type" value="Senior">
                        <b>Senior Citizen</b><br><small>For age 60 and above</small>
                    </label>
                </div>
                <small class="error" id="plan_typeError"></small>

                <div class="row mt-3">
                    <div class="col-md-4 mb-3">
                        <label for="sum_insured" class="form-label">Sum Insured <span class="star">*</span></label>
                        <select class="form-select" id="sum_insured" name="sum_insured">
                            <option value="">-- Select Cover --</option>
                            <option>3 Lakh</option>
                            <option>5 Lakh</option>
                            <option>10 Lakh</option>
                            <option>25 Lakh</option>
                            <option>50 Lakh</option>
                        </select>
                        <small class="error" id="sum_insuredError"></small>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="policy_term" class="form-label">Policy Term <span class="star">*</span></label>
                        <select class="form-select" id="policy_term" name="policy_term">
                            <option value="">-- Select Term --</option>
                            <option value="1">1 Year</option>
                            <option value="2">2 Years</option>
                            <option value="3">3 Years</option>
                        </select>
                        <small class="error" id="policy_termError"></small>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="start_date" class="form-label">Policy Start Date <span class="star">*</span></label>
                        <input type="date" class="form-control" id="start_date" name="start_date" min="<?php echo $today; ?>" max="<?php echo $maxStart; ?>">
                        <small class="error" id="start_dateError"></small>
                    </div>
                </div>

                <label class="form-label">Add-on Covers (optional)</label>
                <div class="skills" id="addons">
                    <?php for ($i = 0; $i < sizeof($addons); $i++) { ?>
                        <label id="addon<?php echo $i; ?>"><input type="checkbox" name="addons[]" value="<?php echo $addons[$i]; ?>"> <?php echo $addons[$i]; ?></label>
                    <?php } ?>
                </div>
                <small class="info" id="maternityNote">Maternity cover is not available with the Senior Citizen plan.</small>
            </div>
        </div>

        <!-- Section 3 : only for Family plan -->
        <div class="card form-section mb-4" id="familySection">
            <div class="card-header">3. Family Members <span class="badge bg-light text-dark float-end" id="memberCount">0 added</span></div>
            <div class="card-body">
                <p class="mb-2">Add the family members to be covered (1 to 5). Children should be below 25 years.</p>
                <div id="memberList"></div>
                <small class="error" id="membersError"></small>
                <button type="button" class="btn btn-outline-success btn-sm mt-2" id="btnAddMember">+ Add Member</button>
            </div>
        </div>

        <!-- Section 4 -->
        <div class="card form-section mb-4">
            <div class="card-header"><span class="section-no">4</span>. Medical and Lifestyle Questions</div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label for="height" class="form-label">Height (cm) <span class="star">*</span></label>
                        <input type="number" class="form-control" id="height" name="height" placeholder="eg. 165">
                        <small class="error" id="heightError"></small>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="weight" class="form-label">Weight (kg) <span class="star">*</span></label>
                        <input type="number" class="form-control" id="weight" name="weight" placeholder="eg. 62">
                        <small class="error" id="weightError"></small>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">BMI</label>
                        <div class="bmi-box" id="bmiBox">-</div>
                    </div>
                </div>

                <?php for ($i = 0; $i < sizeof($questions); $i++) {
                    $q = $questions[$i][0]; ?>
                    <div class="question">
                        <p class="mb-1"><?php echo $questions[$i][1]; ?> <span class="star">*</span></p>
                        <label class="me-3"><input type="radio" class="yesno" name="<?php echo $q; ?>" value="Yes"> Yes</label>
                        <label><input type="radio" class="yesno" name="<?php echo $q; ?>" value="No"> No</label>
                        <small class="error" id="<?php echo $q; ?>Error"></small>
                        <div class="follow-up" id="<?php echo $q; ?>Box">
                            <input type="text" class="form-control" id="<?php echo $q; ?>_details" name="<?php echo $q; ?>_details" maxlength="300" placeholder="Please give details (name of illness / medicine, since when)">
                            <small class="error" id="<?php echo $q; ?>_detailsError"></small>
                        </div>
                    </div>
                <?php } ?>

                <div class="question">
                    <p class="mb-1">Do you smoke or use any tobacco products? <span class="star">*</span></p>
                    <label class="me-3"><input type="radio" class="yesno" name="tobacco" value="Yes"> Yes</label>
                    <label><input type="radio" class="yesno" name="tobacco" value="No"> No</label>
                    <small class="error" id="tobaccoError"></small>
                    <div class="follow-up" id="tobaccoBox">
                        <select class="form-select" id="tobacco_frequency" name="tobacco_frequency">
                            <option value="">-- How often? --</option>
                            <option>Occasionally</option>
                            <option>Daily - up to 5</option>
                            <option>Daily - more than 5</option>
                        </select>
                        <small class="error" id="tobacco_frequencyError"></small>
                    </div>
                </div>

                <div class="question">
                    <p class="mb-1">Do you consume alcohol? <span class="star">*</span></p>
                    <label class="me-3"><input type="radio" class="yesno" name="alcohol" value="Yes"> Yes</label>
                    <label><input type="radio" class="yesno" name="alcohol" value="No"> No</label>
                    <small class="error" id="alcoholError"></small>
                    <div class="follow-up" id="alcoholBox">
                        <select class="form-select" id="alcohol_frequency" name="alcohol_frequency">
                            <option value="">-- How often? --</option>
                            <option>Occasionally</option>
                            <option>Weekly</option>
                            <option>Daily</option>
                        </select>
                        <small class="error" id="alcohol_frequencyError"></small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section 5 -->
        <div class="card form-section mb-4">
            <div class="card-header"><span class="section-no">5</span>. Nominee Details</div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label for="nominee_name" class="form-label">Nominee Name <span class="star">*</span></label>
                        <input type="text" class="form-control" id="nominee_name" name="nominee_name" placeholder="eg. Priya Mehta">
                        <small class="error" id="nominee_nameError"></small>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="nominee_relation" class="form-label">Relationship <span class="star">*</span></label>
                        <select class="form-select" id="nominee_relation" name="nominee_relation">
                            <option value="">-- Select --</option>
                            <option>Spouse</option>
                            <option>Father</option>
                            <option>Mother</option>
                            <option>Son</option>
                            <option>Daughter</option>
                            <option>Brother</option>
                            <option>Sister</option>
                            <option>Other</option>
                        </select>
                        <small class="error" id="nominee_relationError"></small>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="nominee_dob" class="form-label">Nominee Date of Birth <span class="star">*</span></label>
                        <input type="date" class="form-control" id="nominee_dob" name="nominee_dob" max="<?php echo $today; ?>">
                        <small class="error" id="nominee_dobError"></small>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="nominee_phone" class="form-label">Nominee Mobile Number <span class="star">*</span></label>
                        <input type="text" class="form-control" id="nominee_phone" name="nominee_phone" maxlength="10" placeholder="10 digit mobile number">
                        <small class="error" id="nominee_phoneError"></small>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="nominee_email" class="form-label">Nominee Email (optional)</label>
                        <input type="text" class="form-control" id="nominee_email" name="nominee_email" placeholder="example@gmail.com">
                        <small class="error" id="nominee_emailError"></small>
                    </div>
                </div>

                <!-- shown only when the nominee is below 18 -->
                <div class="appointee-box" id="appointeeBox">
                    <p class="mb-2"><b>The nominee is a minor.</b> Please give the details of an appointee (an adult who will receive the claim for the nominee).</p>
                    <div class="row">
                        <div class="col-md-6 mb-2">
                            <label for="appointee_name" class="form-label">Appointee Name <span class="star">*</span></label>
                            <input type="text" class="form-control" id="appointee_name" name="appointee_name">
                            <small class="error" id="appointee_nameError"></small>
                        </div>
                        <div class="col-md-6 mb-2">
                            <label for="appointee_relation" class="form-label">Appointee's Relationship to Nominee <span class="star">*</span></label>
                            <input type="text" class="form-control" id="appointee_relation" name="appointee_relation" placeholder="eg. Uncle">
                            <small class="error" id="appointee_relationError"></small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section 6 -->
        <div class="card form-section mb-4">
            <div class="card-header"><span class="section-no">6</span>. Declaration and Consent</div>
            <div class="card-body">
                <div class="mb-2">
                    <input type="checkbox" class="declare" id="agree_true" name="agree_true" value="yes">
                    <label for="agree_true">I declare that the information given in this form is true and complete. <span class="star">*</span></label>
                </div>
                <div class="mb-2">
                    <input type="checkbox" class="declare" id="agree_terms" name="agree_terms" value="yes">
                    <label for="agree_terms">I have read and accept the terms and conditions of the policy. <span class="star">*</span></label>
                </div>
                <div class="mb-2">
                    <input type="checkbox" class="declare" id="agree_privacy" name="agree_privacy" value="yes">
                    <label for="agree_privacy">I agree to my details being stored and used to process this application. <span class="star">*</span></label>
                </div>
                <small class="error" id="declareError"></small>

                <div class="row mt-3">
                    <div class="col-md-6 mb-3">
                        <label for="signature" class="form-label">Signature (type your full name) <span class="star">*</span></label>
                        <input type="text" class="form-control signature" id="signature" name="signature" placeholder="<?php echo $_SESSION["name"]; ?>">
                        <small class="error" id="signatureError"></small>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="declared_on" class="form-label">Date</label>
                        <input type="text" class="form-control" id="declared_on" value="<?php echo date("d-m-Y"); ?>" readonly>
                    </div>
                </div>
            </div>
        </div>

        <div class="text-center">
            <input type="submit" class="btn btn-main" id="btnSave" value="Save Application" disabled>
            <input type="reset" class="btn btn-secondary" value="Reset" id="btnReset">
            <p class="small mt-2" id="saveHint">Tick all three declarations to enable the Save button.</p>
        </div>
    </form>
</div>

<footer>
    CareShield Health Insurance | Web Technology Lab Project
</footer>

<script src="js/script.js?v=1"></script>
</body>
</html>
