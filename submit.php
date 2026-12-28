<?php
session_start();
include "db.php";

// only a logged in applicant can save an application
if (!isset($_SESSION["role"]) || $_SESSION["role"] != "applicant") {
    header("Location: index.php");
    exit();
}
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: apply.php");
    exit();
}

// clean the input (removes extra spaces and special characters)
function test_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// value of a field, or "" if it was not sent (radio buttons and hidden fields)
function get_value($field) {
    if (isset($_POST[$field])) {
        return test_input($_POST[$field]);
    }
    return "";
}

// age in years from a date (yyyy-mm-dd)
function get_age($date) {
    $diff = date_diff(date_create($date), date_create("today"));
    return $diff->y;
}

$errors = array();

// ---------- Read form data ----------
// name, email and phone come from the applicant's account
$applicant_id = $_SESSION["applicant_id"];
$name  = $_SESSION["name"];
$email = $_SESSION["email"];
$phone = $_SESSION["phone"];

$dob         = get_value("dob");
$gender      = get_value("gender");
$address     = get_value("address");
$city        = get_value("city");
$state       = get_value("state");
$pincode     = get_value("pincode");
$plan_type   = get_value("plan_type");
$sum_insured = get_value("sum_insured");
$policy_term = get_value("policy_term");
$start_date  = get_value("start_date");
$height      = get_value("height");
$weight      = get_value("weight");

$nominee_name       = get_value("nominee_name");
$nominee_relation   = get_value("nominee_relation");
$nominee_dob        = get_value("nominee_dob");
$nominee_phone      = get_value("nominee_phone");
$nominee_email      = get_value("nominee_email");
$appointee_name     = get_value("appointee_name");
$appointee_relation = get_value("appointee_relation");
$signature          = get_value("signature");

// ---------- Multiple checkboxes (add-ons) ----------
if (isset($_POST["addons"])) {
    $addons = $_POST["addons"];        // this is an array
} else {
    $addons = array();
}
$addonList = test_input(implode(", ", $addons));

// ---------- Section 1 : applicant ----------
$age = -1;
if ($dob == "") {
    $errors[] = "Please enter your date of birth.";
} else {
    $age = get_age($dob);
    if ($age < 18 || $age > 65) {
        $errors[] = "Applicant age should be between 18 and 65 years.";
    }
}
if ($gender == "") {
    $errors[] = "Please select your gender.";
}
if (strlen($address) < 10) {
    $errors[] = "Please enter your full address.";
}
if ($city == "" || !preg_match("/^[a-zA-Z ]+$/", $city)) {
    $errors[] = "Please enter a valid city name.";
}
if ($state == "") {
    $errors[] = "Please select your state.";
}
if (!preg_match("/^[1-9][0-9]{5}$/", $pincode)) {
    $errors[] = "PIN code should have 6 digits.";
}

// ---------- Section 2 : plan ----------
$plans = array("Individual", "Family", "Senior");
if (!in_array($plan_type, $plans)) {
    $errors[] = "Please choose a plan type.";
} else if ($age != -1) {
    if ($plan_type == "Senior" && $age < 60) {
        $errors[] = "The Senior Citizen plan is only for age 60 and above.";
    }
    if ($plan_type != "Senior" && $age >= 60) {
        $errors[] = "For age 60 and above, please choose the Senior Citizen plan.";
    }
}
if ($sum_insured == "") {
    $errors[] = "Please select the sum insured.";
}
if ($policy_term != "1" && $policy_term != "2" && $policy_term != "3") {
    $errors[] = "Please select the policy term.";
}
if ($start_date == "") {
    $errors[] = "Please select a start date.";
} else if ($start_date < date("Y-m-d") || $start_date > date("Y-m-d", strtotime("+90 days"))) {
    $errors[] = "Start date should be within the next 90 days.";
}
if ($plan_type == "Senior" && in_array("Maternity", $addons)) {
    $errors[] = "Maternity cover is not available with the Senior Citizen plan.";
}

// ---------- Section 3 : family members (only for the Family plan) ----------
$members = array();
if ($plan_type == "Family") {
    if (isset($_POST["member_name"])) {
        $memberNames     = $_POST["member_name"];
        $memberRelations = $_POST["member_relation"];
        $memberDobs      = $_POST["member_dob"];
    } else {
        $memberNames = array();
    }

    if (sizeof($memberNames) < 1 || sizeof($memberNames) > 5) {
        $errors[] = "A Family plan should have 1 to 5 family members.";
    } else {
        $spouseCount = 0;
        for ($i = 0; $i < sizeof($memberNames); $i++) {
            $mName     = test_input($memberNames[$i]);
            $mRelation = test_input($memberRelations[$i]);
            $mDob      = test_input($memberDobs[$i]);
            $n = $i + 1;

            if ($mName == "" || !preg_match("/^[a-zA-Z ]+$/", $mName)) {
                $errors[] = "Family member $n: please enter a valid name.";
            } else if (!in_array($mRelation, array("Spouse", "Son", "Daughter", "Father", "Mother"))) {
                $errors[] = "Family member $n: please select the relationship.";
            } else if ($mDob == "" || $mDob > date("Y-m-d")) {
                $errors[] = "Family member $n: please enter a valid date of birth.";
            } else {
                $mAge = get_age($mDob);
                if ($mRelation == "Spouse") {
                    $spouseCount++;
                    if ($spouseCount > 1) {
                        $errors[] = "Only one spouse can be added.";
                    } else if ($mAge < 18) {
                        $errors[] = "Family member $n: spouse should be at least 18 years old.";
                    }
                }
                if (($mRelation == "Son" || $mRelation == "Daughter") && $mAge >= 25) {
                    $errors[] = "Family member $n: children can be covered only up to 25 years of age.";
                }
                if (($mRelation == "Father" || $mRelation == "Mother") && $age != -1 && $mAge < $age + 18) {
                    $errors[] = "Family member $n: a parent should be at least 18 years older than you.";
                }
                $members[] = array($mName, $mRelation, $mDob);
            }
        }
    }
}

// ---------- Section 4 : medical ----------
if (!is_numeric($height) || $height < 100 || $height > 250) {
    $errors[] = "Height should be between 100 and 250 cm.";
}
if (!is_numeric($weight) || $weight < 30 || $weight > 200) {
    $errors[] = "Weight should be between 30 and 200 kg.";
}

// questions with a details box
$questions = array("pre_existing", "medication", "hospitalised", "surgery");
$answers = array();
$details = array();
for ($i = 0; $i < sizeof($questions); $i++) {
    $q = $questions[$i];
    $answers[$q] = get_value($q);
    $details[$q] = get_value($q . "_details");
    if ($answers[$q] != "Yes" && $answers[$q] != "No") {
        $errors[] = "Please answer all the medical questions.";
    } else if ($answers[$q] == "Yes" && strlen($details[$q]) < 10) {
        $errors[] = "Please give details for every medical question answered Yes.";
    }
    if ($answers[$q] == "No") {
        $details[$q] = "";
    }
}

// tobacco and alcohol with a frequency
$tobacco = get_value("tobacco");
$tobacco_frequency = get_value("tobacco_frequency");
$alcohol = get_value("alcohol");
$alcohol_frequency = get_value("alcohol_frequency");
if ($tobacco != "Yes" && $tobacco != "No") {
    $errors[] = "Please answer the tobacco question.";
} else if ($tobacco == "Yes" && $tobacco_frequency == "") {
    $errors[] = "Please select how often you use tobacco.";
}
if ($alcohol != "Yes" && $alcohol != "No") {
    $errors[] = "Please answer the alcohol question.";
} else if ($alcohol == "Yes" && $alcohol_frequency == "") {
    $errors[] = "Please select how often you consume alcohol.";
}
if ($tobacco == "No") {
    $tobacco_frequency = "";
}
if ($alcohol == "No") {
    $alcohol_frequency = "";
}

// ---------- Section 5 : nominee ----------
if ($nominee_name == "" || !preg_match("/^[a-zA-Z ]+$/", $nominee_name)) {
    $errors[] = "Please enter a valid nominee name.";
} else if (strtolower($nominee_name) == strtolower($name)) {
    $errors[] = "You cannot be your own nominee.";
}
if ($nominee_relation == "") {
    $errors[] = "Please select the nominee's relationship.";
}
if ($nominee_dob == "" || $nominee_dob > date("Y-m-d")) {
    $errors[] = "Please enter the nominee's date of birth.";
} else if (get_age($nominee_dob) < 18) {
    if ($appointee_name == "" || !preg_match("/^[a-zA-Z ]+$/", $appointee_name) || $appointee_relation == "") {
        $errors[] = "The nominee is below 18, so please give the appointee's name and relationship.";
    }
} else {
    $appointee_name = "";
    $appointee_relation = "";
}
if (!preg_match("/^[6-9][0-9]{9}$/", $nominee_phone)) {
    $errors[] = "Nominee mobile number should have 10 digits.";
}
if ($nominee_email != "" && !filter_var($nominee_email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = "Please enter a valid nominee email.";
}

// ---------- Section 6 : declaration ----------
if (!isset($_POST["agree_true"]) || !isset($_POST["agree_terms"]) || !isset($_POST["agree_privacy"])) {
    $errors[] = "Please tick all three declarations.";
}
if (strtolower($signature) != strtolower($name)) {
    $errors[] = "Your signature should match your full name.";
}

// ---------- Check the uploaded files ----------
$photoName = $_FILES["photo"]["name"];
$photoExt  = strtolower(pathinfo($photoName, PATHINFO_EXTENSION));
if ($photoName == "") {
    $errors[] = "Please upload your photo.";
} else if (!in_array($photoExt, array("jpg", "jpeg", "png"))) {
    $errors[] = "Photo should be a JPG or PNG file.";
} else if ($_FILES["photo"]["size"] > 1024 * 1024) {
    $errors[] = "Photo should be less than 1 MB.";
}

$proofName = $_FILES["id_proof"]["name"];
$proofExt  = strtolower(pathinfo($proofName, PATHINFO_EXTENSION));
if ($proofName == "") {
    $errors[] = "Please upload your ID proof.";
} else if (!in_array($proofExt, array("pdf", "jpg", "jpeg", "png"))) {
    $errors[] = "ID proof should be a PDF, JPG or PNG file.";
} else if ($_FILES["id_proof"]["size"] > 2 * 1024 * 1024) {
    $errors[] = "ID proof should be less than 2 MB.";
}

// ---------- Only one application per applicant ----------
$check = mysqli_query($con, "SELECT id FROM applications WHERE applicant_id=$applicant_id");
if (mysqli_num_rows($check) > 0) {
    $errors[] = "You have already saved your application.";
}

// ---------- Save files and insert into database ----------
if (sizeof($errors) == 0) {

    // create the folders if they are not there
    if (!is_dir("uploads/photos")) {
        mkdir("uploads/photos", 0777, true);
    }
    if (!is_dir("uploads/id_proofs")) {
        mkdir("uploads/id_proofs", 0777, true);
    }

    // new file names using the applicant id and time so that files are not replaced
    $photoPath = "uploads/photos/applicant" . $applicant_id . "_" . time() . "." . $photoExt;
    $proofPath = "uploads/id_proofs/applicant" . $applicant_id . "_" . time() . "." . $proofExt;

    move_uploaded_file($_FILES["photo"]["tmp_name"], $photoPath);
    move_uploaded_file($_FILES["id_proof"]["tmp_name"], $proofPath);

    // escape the text values before putting them in the query
    $nameSafe      = mysqli_real_escape_string($con, $name);
    $emailSafe     = mysqli_real_escape_string($con, $email);
    $address       = mysqli_real_escape_string($con, $address);
    $nominee_name  = mysqli_real_escape_string($con, $nominee_name);
    $nominee_email = mysqli_real_escape_string($con, $nominee_email);
    $signature     = mysqli_real_escape_string($con, $signature);
    $appointee_name     = mysqli_real_escape_string($con, $appointee_name);
    $appointee_relation = mysqli_real_escape_string($con, $appointee_relation);
    for ($i = 0; $i < sizeof($questions); $i++) {
        $details[$questions[$i]] = mysqli_real_escape_string($con, $details[$questions[$i]]);
    }
    $today = date("Y-m-d");

    $sql = "INSERT INTO applications
            (applicant_id, name, email, phone, dob, gender, address, city, state, pincode, photo, id_proof,
             plan_type, sum_insured, policy_term, start_date, addons, height, weight,
             pre_existing, pre_existing_details, medication, medication_details,
             hospitalised, hospitalised_details, surgery, surgery_details,
             tobacco, tobacco_frequency, alcohol, alcohol_frequency,
             nominee_name, nominee_relation, nominee_dob, nominee_phone, nominee_email,
             appointee_name, appointee_relation, signature, declared_on)
            VALUES
            ($applicant_id, '$nameSafe', '$emailSafe', '$phone', '$dob', '$gender', '$address', '$city', '$state', '$pincode', '$photoPath', '$proofPath',
             '$plan_type', '$sum_insured', $policy_term, '$start_date', '$addonList', $height, $weight,
             '{$answers["pre_existing"]}', '{$details["pre_existing"]}', '{$answers["medication"]}', '{$details["medication"]}',
             '{$answers["hospitalised"]}', '{$details["hospitalised"]}', '{$answers["surgery"]}', '{$details["surgery"]}',
             '$tobacco', '$tobacco_frequency', '$alcohol', '$alcohol_frequency',
             '$nominee_name', '$nominee_relation', '$nominee_dob', '$nominee_phone', '$nominee_email',
             '$appointee_name', '$appointee_relation', '$signature', '$today')";

    if (mysqli_query($con, $sql)) {
        // id of the application we just saved
        $application_id = mysqli_insert_id($con);

        // save each family member as a separate row
        for ($i = 0; $i < sizeof($members); $i++) {
            $mName = mysqli_real_escape_string($con, $members[$i][0]);
            $mRelation = $members[$i][1];
            $mDob = $members[$i][2];
            mysqli_query($con, "INSERT INTO dependents (application_id, name, relationship, dob)
                                VALUES ($application_id, '$mName', '$mRelation', '$mDob')");
        }

        header("Location: my_application.php?saved=1");
        exit();
    } else {
        $errors[] = "Error while saving: " . mysqli_error($con);
    }
}

// show each error message only once
$errors = array_values(array_unique($errors));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Application not saved - CareShield</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css?v=1" rel="stylesheet" type="text/css" />
    <script src="js/jquery-3.7.1.min.js"></script>
</head>
<body>

<?php include "navbar.php"; ?>

<div class="container my-5">
    <div class="alert alert-danger msg-box p-4" id="msgBox">
        <h3>Application not saved</h3>
        <p>Please correct the following errors:</p>
        <ul>
            <?php for ($i = 0; $i < sizeof($errors); $i++) { ?>
                <li><?php echo $errors[$i]; ?></li>
            <?php } ?>
        </ul>
        <a href="javascript:history.back()" class="btn btn-danger">Go Back</a>
    </div>
</div>

<footer>
    CareShield Health Insurance | Web Technology Lab Project
</footer>

<script>
    $("#msgBox").hide().slideDown(800);
</script>
</body>
</html>
