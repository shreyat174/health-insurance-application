<?php
session_start();
include "db.php";

// only a logged in applicant can open this page
if (!isset($_SESSION["role"]) || $_SESSION["role"] != "applicant") {
    header("Location: index.php");
    exit();
}

// show dates and times in Indian time
mysqli_query($con, "SET time_zone = '+05:30'");

// fetch this applicant's saved application
$aid = $_SESSION["applicant_id"];
$query = mysqli_query($con, "SELECT * FROM applications WHERE applicant_id=$aid");
$row = mysqli_fetch_assoc($query);

// fetch the family members of this application
$members = array();
if ($row) {
    $appId = $row["id"];
    $memberQuery = mysqli_query($con, "SELECT * FROM dependents WHERE application_id=$appId");
    $members = mysqli_fetch_all($memberQuery, MYSQLI_ASSOC);
}

// medical questions and their labels
$questions = array(
    array("pre_existing", "Pre-existing illness"),
    array("medication", "Regular medication"),
    array("hospitalised", "Hospitalised in last 3 years"),
    array("surgery", "Surgery / treatment planned")
);

$planNames = array("Individual" => "Individual Plan", "Family" => "Family Floater Plan", "Senior" => "Senior Citizen Plan");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Application - CareShield</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css?v=1" rel="stylesheet" type="text/css" />
    <script src="js/jquery-3.7.1.min.js"></script>
</head>
<body>

<?php include "navbar.php"; ?>

<div class="container my-5">

<?php if (!$row) { ?>

    <!-- no application saved yet -->
    <div class="result-box p-5 text-center" id="details">
        <h3>Welcome, <?php echo $_SESSION["name"]; ?>!</h3>
        <p>You have not filled your health insurance application yet.</p>
        <a href="apply.php" class="btn btn-main">Fill Application</a>
    </div>

<?php } else { ?>

    <?php if (isset($_GET["saved"])) { ?>
        <div class="alert alert-success text-center msg-box mb-4" id="msgBox">
            <h3>Application Saved Successfully!</h3>
            Your application is stored in your account. You can log in any time to see it.
        </div>
    <?php } ?>

    <div class="result-box" id="details">
        <div class="result-head d-flex align-items-center gap-4 flex-wrap">
            <img src="<?php echo $row["photo"]; ?>" alt="photo">
            <div>
                <h3><?php echo $row["name"]; ?></h3>
                <p class="mb-1"><?php echo $planNames[$row["plan_type"]]; ?> | Sum Insured ₹<?php echo $row["sum_insured"]; ?></p>
                <p class="mb-0"><?php echo $row["policy_term"]; ?> year term, starting <?php echo date("d-m-Y", strtotime($row["start_date"])); ?></p>
            </div>
            <div class="ms-auto text-center app-id">
                Application No.<br><b>HI<?php echo 1000 + $row["id"]; ?></b><br>
                <span class="status">Under Review</span>
            </div>
        </div>

        <div class="p-4">
            <h5>Applicant Information</h5>
            <table class="table details">
                <tr><th>Email</th><td><?php echo $row["email"]; ?></td></tr>
                <tr><th>Mobile</th><td><?php echo $row["phone"]; ?></td></tr>
                <tr><th>Date of Birth</th><td><?php echo date("d-m-Y", strtotime($row["dob"])); ?></td></tr>
                <tr><th>Gender</th><td><?php echo $row["gender"]; ?></td></tr>
                <tr><th>Address</th><td><?php echo $row["address"]; ?>, <?php echo $row["city"]; ?>, <?php echo $row["state"]; ?> - <?php echo $row["pincode"]; ?></td></tr>
                <tr><th>ID Proof</th><td><a href="<?php echo $row["id_proof"]; ?>" target="_blank">View ID Proof</a></td></tr>
            </table>

            <h5>Coverage and Plan</h5>
            <table class="table details">
                <tr><th>Plan</th><td><?php echo $planNames[$row["plan_type"]]; ?></td></tr>
                <tr><th>Sum Insured</th><td>₹<?php echo $row["sum_insured"]; ?></td></tr>
                <tr><th>Policy Term</th><td><?php echo $row["policy_term"]; ?> year(s)</td></tr>
                <tr><th>Start Date</th><td><?php echo date("d-m-Y", strtotime($row["start_date"])); ?></td></tr>
                <tr>
                    <th>Add-on Covers</th>
                    <td>
                        <?php
                        if ($row["addons"] == "") {
                            echo "None";
                        } else {
                            // split the add-ons string back into an array
                            $addonArray = explode(", ", $row["addons"]);
                            for ($i = 0; $i < sizeof($addonArray); $i++) {
                                echo "<span class='tag'>" . $addonArray[$i] . "</span>";
                            }
                        }
                        ?>
                    </td>
                </tr>
            </table>

            <?php if ($row["plan_type"] == "Family") { ?>
                <h5>Family Members Covered (<?php echo sizeof($members); ?>)</h5>
                <table class="table table-bordered members-table">
                    <tr><th>Sl. No.</th><th>Name</th><th>Relationship</th><th>Date of Birth</th></tr>
                    <?php for ($i = 0; $i < sizeof($members); $i++) { ?>
                        <tr>
                            <td><?php echo $i + 1; ?></td>
                            <td><?php echo $members[$i]["name"]; ?></td>
                            <td><?php echo $members[$i]["relationship"]; ?></td>
                            <td><?php echo date("d-m-Y", strtotime($members[$i]["dob"])); ?></td>
                        </tr>
                    <?php } ?>
                </table>
            <?php } ?>

            <h5>Medical and Lifestyle</h5>
            <table class="table details">
                <tr><th>Height / Weight</th><td><?php echo $row["height"]; ?> cm / <?php echo $row["weight"]; ?> kg</td></tr>
                <?php for ($i = 0; $i < sizeof($questions); $i++) {
                    $q = $questions[$i][0]; ?>
                    <tr>
                        <th><?php echo $questions[$i][1]; ?></th>
                        <td>
                            <span class="answer-<?php echo strtolower($row[$q]); ?>"><?php echo $row[$q]; ?></span>
                            <?php if ($row[$q] == "Yes") echo " - " . $row[$q . "_details"]; ?>
                        </td>
                    </tr>
                <?php } ?>
                <tr>
                    <th>Tobacco</th>
                    <td><span class="answer-<?php echo strtolower($row["tobacco"]); ?>"><?php echo $row["tobacco"]; ?></span>
                        <?php if ($row["tobacco"] == "Yes") echo " - " . $row["tobacco_frequency"]; ?></td>
                </tr>
                <tr>
                    <th>Alcohol</th>
                    <td><span class="answer-<?php echo strtolower($row["alcohol"]); ?>"><?php echo $row["alcohol"]; ?></span>
                        <?php if ($row["alcohol"] == "Yes") echo " - " . $row["alcohol_frequency"]; ?></td>
                </tr>
            </table>

            <h5>Nominee</h5>
            <table class="table details">
                <tr><th>Name</th><td><?php echo $row["nominee_name"]; ?> (<?php echo $row["nominee_relation"]; ?>)</td></tr>
                <tr><th>Date of Birth</th><td><?php echo date("d-m-Y", strtotime($row["nominee_dob"])); ?></td></tr>
                <tr><th>Contact</th><td><?php echo $row["nominee_phone"]; ?><?php if ($row["nominee_email"] != "") echo " | " . $row["nominee_email"]; ?></td></tr>
                <?php if ($row["appointee_name"] != "") { ?>
                    <tr><th>Appointee</th><td><?php echo $row["appointee_name"]; ?> (<?php echo $row["appointee_relation"]; ?>)</td></tr>
                <?php } ?>
            </table>

            <h5>Declaration</h5>
            <table class="table details">
                <tr><th>Signed by</th><td class="signature-text"><?php echo $row["signature"]; ?></td></tr>
                <tr><th>Date</th><td><?php echo date("d-m-Y", strtotime($row["declared_on"])); ?></td></tr>
                <tr><th>Saved On</th><td><?php echo date("d-m-Y h:i A", strtotime($row["applied_on"])); ?></td></tr>
            </table>

            <div class="text-center no-print">
                <button class="btn btn-main" onclick="window.print()">Print Application</button>
            </div>
        </div>
    </div>

<?php } ?>

</div>

<footer>
    CareShield Health Insurance | Web Technology Lab Project
</footer>

<script>
    // simple animations
    $("#msgBox").hide().slideDown(800);
    $("#details").hide().delay(400).fadeIn(1200);
</script>
</body>
</html>
