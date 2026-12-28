<?php
session_start();
include "db.php";

// only the admin can see all the applications
if (!isset($_SESSION["role"]) || $_SESSION["role"] != "admin") {
    header("Location: index.php");
    exit();
}

// show dates and times in Indian time
mysqli_query($con, "SET time_zone = '+05:30'");

// filter by plan type (optional)
$plans = array("Individual", "Family", "Senior");
if (isset($_GET["plan"]) && in_array($_GET["plan"], $plans)) {
    $plan = $_GET["plan"];
    $query = mysqli_query($con, "SELECT * FROM applications WHERE plan_type='$plan' ORDER BY id DESC");
} else {
    $plan = "";
    $query = mysqli_query($con, "SELECT * FROM applications ORDER BY id DESC");
}
$apps = mysqli_fetch_all($query, MYSQLI_ASSOC);

// number of registered applicants
$countQuery = mysqli_query($con, "SELECT COUNT(*) AS total FROM applicants");
$applicantCount = mysqli_fetch_assoc($countQuery)["total"];

$questions = array(
    array("pre_existing", "Pre-existing illness"),
    array("medication", "Medication"),
    array("hospitalised", "Hospitalised (3 yrs)"),
    array("surgery", "Surgery planned")
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Applications - CareShield Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css?v=2" rel="stylesheet" type="text/css" />
    <script src="js/jquery-3.7.1.min.js"></script>
</head>
<body>

<?php include "navbar.php"; ?>

<header class="banner text-center">
    <h1>Health Insurance Applications</h1>
    <p>Admin view - records fetched from the database</p>
</header>

<div class="container my-4">

    <!-- Filter -->
    <form method="get" action="applications.php" class="row g-2 mb-3">
        <div class="col-md-4">
            <select name="plan" class="form-select">
                <option value="">All Plans</option>
                <?php for ($i = 0; $i < sizeof($plans); $i++) { ?>
                    <option <?php if ($plan == $plans[$i]) echo "selected"; ?>><?php echo $plans[$i]; ?></option>
                <?php } ?>
            </select>
        </div>
        <div class="col-md-2">
            <input type="submit" value="Filter" class="btn btn-main w-100">
        </div>
        <div class="col-md-6 text-md-end pt-2">
            Registered Applicants: <b><?php echo $applicantCount; ?></b> &nbsp;|&nbsp;
            Applications: <b><?php echo sizeof($apps); ?></b>
        </div>
    </form>

    <?php if (sizeof($apps) == 0) { ?>
        <div class="alert alert-info text-center">No applications found.</div>
    <?php } else { ?>

    <div class="table-responsive">
        <table class="table table-hover align-middle bg-white">
            <thead>
                <tr>
                    <th>Sl. No.</th>
                    <th>Photo</th>
                    <th>Applicant</th>
                    <th>Age</th>
                    <th>Plan</th>
                    <th>Sum Insured</th>
                    <th>Persons Covered</th>
                    <th>Tobacco</th>
                    <th>Details</th>
                </tr>
            </thead>
            <tbody>
            <?php for ($i = 0; $i < sizeof($apps); $i++) {
                $a = $apps[$i];
                // family members of this application
                $appId = $a["id"];
                $memberQuery = mysqli_query($con, "SELECT * FROM dependents WHERE application_id=$appId");
                $members = mysqli_fetch_all($memberQuery, MYSQLI_ASSOC);
                $age = date_diff(date_create($a["dob"]), date_create("today"))->y;
            ?>
                <tr class="app-row">
                    <td><?php echo $i + 1; ?></td>
                    <td><img src="<?php echo $a["photo"]; ?>" class="thumb" alt="photo"></td>
                    <td><?php echo $a["name"]; ?><br><small class="text-muted"><?php echo $a["email"]; ?></small></td>
                    <td><?php echo $age; ?></td>
                    <td><span class="plan-badge plan-<?php echo strtolower($a["plan_type"]); ?>"><?php echo $a["plan_type"]; ?></span></td>
                    <td>₹<?php echo $a["sum_insured"]; ?></td>
                    <td><?php echo sizeof($members) + 1; ?></td>
                    <td><?php echo $a["tobacco"]; ?></td>
                    <td><button class="btn btn-sm btn-main btnMore">View</button></td>
                </tr>
                <tr class="more-info">
                    <td colspan="9">
                        <div class="row">
                            <div class="col-md-6">
                                <b>Application No.:</b> HI<?php echo 1000 + $a["id"]; ?><br>
                                <b>Phone:</b> <?php echo $a["phone"]; ?> &nbsp;|&nbsp; <b>Gender:</b> <?php echo $a["gender"]; ?><br>
                                <b>Address:</b> <?php echo $a["address"]; ?>, <?php echo $a["city"]; ?>, <?php echo $a["state"]; ?> - <?php echo $a["pincode"]; ?><br>
                                <b>Term:</b> <?php echo $a["policy_term"]; ?> year(s), from <?php echo date("d-m-Y", strtotime($a["start_date"])); ?><br>
                                <b>Add-ons:</b> <?php if ($a["addons"] == "") echo "None"; else echo $a["addons"]; ?><br>
                                <b>Nominee:</b> <?php echo $a["nominee_name"]; ?> (<?php echo $a["nominee_relation"]; ?>), <?php echo $a["nominee_phone"]; ?>
                                <?php if ($a["appointee_name"] != "") echo "<br><b>Appointee:</b> " . $a["appointee_name"] . " (" . $a["appointee_relation"] . ")"; ?>
                                <br><a href="<?php echo $a["id_proof"]; ?>" target="_blank">View ID Proof</a>
                            </div>
                            <div class="col-md-6">
                                <b>Height / Weight:</b> <?php echo $a["height"]; ?> cm / <?php echo $a["weight"]; ?> kg<br>
                                <?php for ($j = 0; $j < sizeof($questions); $j++) {
                                    $q = $questions[$j][0]; ?>
                                    <b><?php echo $questions[$j][1]; ?>:</b>
                                    <span class="answer-<?php echo strtolower($a[$q]); ?>"><?php echo $a[$q]; ?></span>
                                    <?php if ($a[$q] == "Yes") echo " - " . $a[$q . "_details"]; ?><br>
                                <?php } ?>
                                <b>Tobacco:</b> <?php echo $a["tobacco"]; if ($a["tobacco"] == "Yes") echo " (" . $a["tobacco_frequency"] . ")"; ?>
                                &nbsp;|&nbsp; <b>Alcohol:</b> <?php echo $a["alcohol"]; if ($a["alcohol"] == "Yes") echo " (" . $a["alcohol_frequency"] . ")"; ?>
                            </div>
                        </div>
                        <?php if (sizeof($members) > 0) { ?>
                            <b>Family members:</b>
                            <?php for ($j = 0; $j < sizeof($members); $j++) { ?>
                                <span class="tag"><?php echo $members[$j]["name"]; ?> (<?php echo $members[$j]["relationship"]; ?>, <?php echo date("d-m-Y", strtotime($members[$j]["dob"])); ?>)</span>
                            <?php } ?>
                        <?php } ?>
                        <div class="small text-muted mt-1">Signed by <?php echo $a["signature"]; ?> on <?php echo date("d-m-Y", strtotime($a["declared_on"])); ?></div>
                    </td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>

    <?php } ?>
</div>

<footer>
    CareShield Health Insurance | Web Technology Lab Project
</footer>

<script>
    // rows fade in one by one
    $(".app-row").hide();
    $(".app-row").each(function (i) {
        $(this).delay(150 * i).fadeIn(500);
    });

    // show / hide more details of an application
    $(".btnMore").click(function () {
        $(this).closest("tr").next(".more-info").fadeToggle(400);
        if ($(this).text() == "View") {
            $(this).text("Hide");
        } else {
            $(this).text("View");
        }
    });
</script>
</body>
</html>
