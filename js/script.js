$(document).ready(function () {

    // ---------- Common ----------

    // heading fades in and grows a little
    $("#heading").hide().fadeIn(1500).animate({ fontSize: "+=4px" }, 800);

    function showError(id, message) {
        $("#" + id).addClass("is-invalid");
        $("#" + id + "Error").text(message).fadeIn();
    }

    // age in years from a date string (yyyy-mm-dd)
    function getAge(dateText) {
        var dob = new Date(dateText);
        var today = new Date();
        var age = today.getFullYear() - dob.getFullYear();
        var m = today.getMonth() - dob.getMonth();
        if (m < 0 || (m == 0 && today.getDate() < dob.getDate())) {
            age--;
        }
        return age;
    }

    var namePattern  = /^[a-zA-Z ]+$/;
    var emailPattern = /^[^ ]+@[^ ]+\.[a-z]{2,}$/;
    var phonePattern = /^[6-9][0-9]{9}$/;

    // remove the error of a field when the user changes it
    $(document).on("change", "input, select, textarea", function () {
        var id = $(this).attr("id");
        $(this).removeClass("is-invalid");
        $("#" + id + "Error").fadeOut();
    });

    // allow only digits in phone and PIN code boxes
    $("#phone, #nominee_phone, #pincode").on("input", function () {
        $(this).val($(this).val().replace(/[^0-9]/g, ""));
    });


    // ---------- Login page ----------

    $("#loginBox").hide().fadeIn(1000);

    // change the label when Applicant / Admin is selected
    $("input[name='role']").change(function () {
        $(".role-option").removeClass("selected");
        $(this).parent().addClass("selected");

        if ($(this).val() == "admin") {
            $("#userLabel").text("Username");
            $("#username").attr("placeholder", "Admin username");
            $("#signupText").slideUp();
        } else {
            $("#userLabel").text("Email");
            $("#username").attr("placeholder", "example@gmail.com");
            $("#signupText").slideDown();
        }
        $("#username").val("");
        $(".error").hide();
    });

    $("#loginForm").submit(function () {
        var valid = true;
        $(".error").hide();
        $(".is-invalid").removeClass("is-invalid");

        if ($("#username").val().trim() == "") {
            showError("username", "Please enter your " + $("#userLabel").text().toLowerCase());
            valid = false;
        }
        if ($("#password").val() == "") {
            showError("password", "Please enter your password");
            valid = false;
        }
        if (!valid) {
            $("#loginBox").animate({ marginLeft: "-=10px" }, 60)
                          .animate({ marginLeft: "+=20px" }, 60)
                          .animate({ marginLeft: "-=10px" }, 60);
        }
        return valid;
    });


    // ---------- Sign up page ----------

    $("#signupForm").submit(function () {
        var valid = true;
        $(".error").hide();
        $(".is-invalid").removeClass("is-invalid");

        if (!namePattern.test($("#name").val().trim())) {
            showError("name", "Please enter a valid name (only letters)");
            valid = false;
        }
        if (!emailPattern.test($("#email").val().trim())) {
            showError("email", "Please enter a valid email");
            valid = false;
        }
        if (!phonePattern.test($("#phone").val().trim())) {
            showError("phone", "Enter a 10 digit number starting with 6, 7, 8 or 9");
            valid = false;
        }
        if ($("#password").val().length < 6) {
            showError("password", "Password should have at least 6 characters");
            valid = false;
        }
        if ($("#confirm").val() != $("#password").val()) {
            showError("confirm", "Passwords do not match");
            valid = false;
        }
        return valid;
    });


    // ---------- Application form ----------

    if ($("#appForm").length == 0) {
        return;    // the rest of the code is only for apply.php
    }

    // form sections slide down one after another
    $(".form-section").not("#familySection").hide();
    $(".form-section").not("#familySection").each(function (i) {
        $(this).delay(300 * i).slideDown(600);
    });
    $("#familySection").hide();
    $(".follow-up, #appointeeBox, #maternityNote").hide();

    // show / hide instructions
    $("#btnInfo").click(function () {
        $("#instructions").slideToggle("slow");
        if ($(this).text() == "Show Instructions") {
            $(this).text("Hide Instructions");
        } else {
            $(this).text("Show Instructions");
        }
    });

    // show the age when the date of birth is chosen
    $("#dob").change(function () {
        if ($(this).val() != "") {
            $("#ageText").text("Age: " + getAge($(this).val()) + " years").hide().fadeIn();
        }
    });

    // ----- Plan type -----
    $("input[name='plan_type']").change(function () {
        var plan = $(this).val();
        $(".plan-option").removeClass("selected");
        $(this).parent().addClass("selected");
        $("#plan_typeError").fadeOut();

        // family members section only for the Family plan
        if (plan == "Family") {
            $("#familySection").slideDown(600);
            if ($(".member-row").length == 0) {
                addMember();
            }
            $(".section-no").each(function (i) {
                $(this).text(i + 4);
            });
        } else {
            $("#familySection").slideUp(600);
            $(".section-no").each(function (i) {
                $(this).text(i + 3);
            });
        }

        // maternity is not available for senior citizens
        var maternity = $("input[name='addons[]'][value='Maternity']");
        if (plan == "Senior") {
            maternity.prop("checked", false);
            maternity.parent().fadeOut();
            $("#maternityNote").slideDown();
        } else {
            maternity.parent().fadeIn();
            $("#maternityNote").slideUp();
        }
    });

    // ----- Family members (add / remove rows) -----
    function addMember() {
        var count = $(".member-row").length;
        if (count >= 5) {
            $("#membersError").text("You can add a maximum of 5 family members").fadeIn();
            return;
        }
        var row = '<div class="member-row row g-2 mb-2">' +
            '<div class="col-md-4"><input type="text" class="form-control member-name" name="member_name[]" placeholder="Member name"></div>' +
            '<div class="col-md-3"><select class="form-select member-relation" name="member_relation[]">' +
                '<option value="">-- Relationship --</option><option>Spouse</option><option>Son</option>' +
                '<option>Daughter</option><option>Father</option><option>Mother</option></select></div>' +
            '<div class="col-md-3"><input type="date" class="form-control member-dob" name="member_dob[]"></div>' +
            '<div class="col-md-2"><button type="button" class="btn btn-outline-danger w-100 btnRemove">Remove</button></div>' +
            '<div class="col-12"><small class="member-error"></small></div>' +
            '</div>';
        $(row).hide().appendTo("#memberList").slideDown(400);
        updateMemberCount();
    }

    function updateMemberCount() {
        var count = $(".member-row").length;
        $("#memberCount").text(count + " added").fadeOut(100).fadeIn(300);
    }

    $("#btnAddMember").click(function () {
        $("#membersError").fadeOut();
        addMember();
    });

    $(document).on("click", ".btnRemove", function () {
        $(this).closest(".member-row").slideUp(400, function () {
            $(this).remove();
            updateMemberCount();
        });
    });

    // ----- BMI -----
    $("#height, #weight").on("input", function () {
        var h = parseFloat($("#height").val());
        var w = parseFloat($("#weight").val());
        if (h > 0 && w > 0) {
            var bmi = w / ((h / 100) * (h / 100));
            var type = "Normal";
            if (bmi < 18.5) {
                type = "Underweight";
            } else if (bmi >= 30) {
                type = "Obese";
            } else if (bmi >= 25) {
                type = "Overweight";
            }
            $("#bmiBox").text(bmi.toFixed(1) + " (" + type + ")");
        } else {
            $("#bmiBox").text("-");
        }
    });

    // ----- Yes / No questions: show the follow-up box only for Yes -----
    $(".yesno").change(function () {
        var name = $(this).attr("name");
        if ($(this).val() == "Yes") {
            $("#" + name + "Box").slideDown(400);
        } else {
            $("#" + name + "Box").slideUp(400);
            $("#" + name + "Box").find("input, select").val("");
        }
    });

    // ----- Nominee below 18 needs an appointee -----
    $("#nominee_dob").change(function () {
        if ($(this).val() != "" && getAge($(this).val()) < 18) {
            $("#appointeeBox").slideDown(500);
        } else {
            $("#appointeeBox").slideUp(500);
            $("#appointee_name, #appointee_relation").val("");
        }
    });

    // ----- Save button works only after all declarations are ticked -----
    $(".declare").change(function () {
        if ($(".declare:checked").length == 3) {
            $("#btnSave").prop("disabled", false);
            $("#saveHint").slideUp();
        } else {
            $("#btnSave").prop("disabled", true);
            $("#saveHint").slideDown();
        }
    });

    // ----- Reset -----
    $("#btnReset").click(function () {
        $(".error").hide();
        $(".is-invalid").removeClass("is-invalid");
        $(".follow-up, #appointeeBox, #familySection, #maternityNote").slideUp();
        $("#memberList").empty();
        $("#memberCount").text("0 added");
        $(".plan-option").removeClass("selected");
        $("input[name='addons[]'][value='Maternity']").parent().show();
        $("#bmiBox").text("-");
        $("#ageText").text("");
        $("#btnSave").prop("disabled", true);
        $("#saveHint").show();
    });


    // ---------- Form Validation ----------

    $("#appForm").submit(function () {
        var valid = true;
        $(".error, .member-error").hide();
        $(".is-invalid").removeClass("is-invalid");

        // ----- Section 1 : applicant -----
        var age = -1;
        if ($("#dob").val() == "") {
            showError("dob", "Please select your date of birth");
            valid = false;
        } else {
            age = getAge($("#dob").val());
            if (age < 18 || age > 65) {
                showError("dob", "Applicant age should be between 18 and 65 years");
                valid = false;
            }
        }

        if ($("input[name='gender']:checked").length == 0) {
            showError("gender", "Please select your gender");
            valid = false;
        }

        if ($("#address").val().trim().length < 10) {
            showError("address", "Please enter your full address (at least 10 characters)");
            valid = false;
        }

        var city = $("#city").val().trim();
        if (city == "" || !namePattern.test(city)) {
            showError("city", "Please enter a valid city name");
            valid = false;
        }

        if ($("#state").val() == "") {
            showError("state", "Please select your state");
            valid = false;
        }

        if (!/^[1-9][0-9]{5}$/.test($("#pincode").val())) {
            showError("pincode", "PIN code should have 6 digits");
            valid = false;
        }

        // photo - jpg / png, max 1 MB
        var photo = $("#photo").val();
        if (photo == "") {
            showError("photo", "Please upload your photo");
            valid = false;
        } else {
            var ext = photo.split(".").pop().toLowerCase();
            if (ext != "jpg" && ext != "jpeg" && ext != "png") {
                showError("photo", "Photo should be JPG or PNG");
                valid = false;
            } else if ($("#photo")[0].files[0].size > 1024 * 1024) {
                showError("photo", "Photo should be less than 1 MB");
                valid = false;
            }
        }

        // ID proof - pdf / jpg / png, max 2 MB
        var proof = $("#id_proof").val();
        if (proof == "") {
            showError("id_proof", "Please upload your ID proof");
            valid = false;
        } else {
            var ext2 = proof.split(".").pop().toLowerCase();
            if (ext2 != "pdf" && ext2 != "jpg" && ext2 != "jpeg" && ext2 != "png") {
                showError("id_proof", "ID proof should be PDF, JPG or PNG");
                valid = false;
            } else if ($("#id_proof")[0].files[0].size > 2 * 1024 * 1024) {
                showError("id_proof", "ID proof should be less than 2 MB");
                valid = false;
            }
        }

        // ----- Section 2 : plan -----
        var plan = $("input[name='plan_type']:checked").val();
        if (!plan) {
            showError("plan_type", "Please choose a plan type");
            valid = false;
        } else if (age != -1) {
            if (plan == "Senior" && age < 60) {
                showError("plan_type", "The Senior Citizen plan is only for age 60 and above");
                valid = false;
            }
            if (plan != "Senior" && age >= 60) {
                showError("plan_type", "For age 60 and above, please choose the Senior Citizen plan");
                valid = false;
            }
        }

        if ($("#sum_insured").val() == "") {
            showError("sum_insured", "Please select the sum insured");
            valid = false;
        }
        if ($("#policy_term").val() == "") {
            showError("policy_term", "Please select the policy term");
            valid = false;
        }

        var start = $("#start_date").val();
        if (start == "") {
            showError("start_date", "Please select a start date");
            valid = false;
        } else {
            var startDate = new Date(start + "T00:00:00");
            var today = new Date();
            today.setHours(0, 0, 0, 0);
            var last = new Date(today);
            last.setDate(last.getDate() + 90);
            if (startDate < today || startDate > last) {
                showError("start_date", "Start date should be within the next 90 days");
                valid = false;
            }
        }

        // ----- Section 3 : family members -----
        if (plan == "Family") {
            var rows = $(".member-row");
            var spouseCount = 0;
            if (rows.length == 0) {
                $("#membersError").text("Please add at least 1 family member").fadeIn();
                valid = false;
            }
            rows.each(function () {
                var mName = $(this).find(".member-name").val().trim();
                var mRelation = $(this).find(".member-relation").val();
                var mDob = $(this).find(".member-dob").val();
                var msg = "";

                if (mName == "" || !namePattern.test(mName)) {
                    msg = "Enter a valid name for this member";
                } else if (mRelation == "") {
                    msg = "Select the relationship";
                } else if (mDob == "") {
                    msg = "Select the date of birth";
                } else {
                    var mAge = getAge(mDob);
                    if (mAge < 0) {
                        msg = "Date of birth cannot be in the future";
                    } else if (mRelation == "Spouse") {
                        spouseCount++;
                        if (spouseCount > 1) {
                            msg = "Only one spouse can be added";
                        } else if (mAge < 18) {
                            msg = "Spouse should be at least 18 years old";
                        }
                    } else if ((mRelation == "Son" || mRelation == "Daughter") && mAge >= 25) {
                        msg = "Children can be covered only up to 25 years of age";
                    } else if ((mRelation == "Father" || mRelation == "Mother") && age != -1 && mAge < age + 18) {
                        msg = "A parent should be at least 18 years older than you";
                    }
                }

                if (msg != "") {
                    $(this).find(".member-error").text(msg).fadeIn();
                    $(this).find("input, select").addClass("is-invalid");
                    valid = false;
                }
            });
        }

        // ----- Section 4 : medical -----
        var h = $("#height").val();
        if (h == "" || h < 100 || h > 250) {
            showError("height", "Height should be between 100 and 250 cm");
            valid = false;
        }
        var w = $("#weight").val();
        if (w == "" || w < 30 || w > 200) {
            showError("weight", "Weight should be between 30 and 200 kg");
            valid = false;
        }

        var questions = ["pre_existing", "medication", "hospitalised", "surgery"];
        for (var i = 0; i < questions.length; i++) {
            var q = questions[i];
            var answer = $("input[name='" + q + "']:checked").val();
            if (!answer) {
                showError(q, "Please answer this question");
                valid = false;
            } else if (answer == "Yes" && $("#" + q + "_details").val().trim().length < 10) {
                showError(q + "_details", "Please give some details (at least 10 characters)");
                valid = false;
            }
        }

        var habits = ["tobacco", "alcohol"];
        for (var j = 0; j < habits.length; j++) {
            var hb = habits[j];
            var ans = $("input[name='" + hb + "']:checked").val();
            if (!ans) {
                showError(hb, "Please answer this question");
                valid = false;
            } else if (ans == "Yes" && $("#" + hb + "_frequency").val() == "") {
                showError(hb + "_frequency", "Please select how often");
                valid = false;
            }
        }

        // ----- Section 5 : nominee -----
        var nName = $("#nominee_name").val().trim();
        if (nName == "" || !namePattern.test(nName)) {
            showError("nominee_name", "Please enter a valid nominee name");
            valid = false;
        } else if (nName.toLowerCase() == $("#name").val().trim().toLowerCase()) {
            showError("nominee_name", "You cannot be your own nominee");
            valid = false;
        }
        if ($("#nominee_relation").val() == "") {
            showError("nominee_relation", "Please select the relationship");
            valid = false;
        }
        if ($("#nominee_dob").val() == "") {
            showError("nominee_dob", "Please select the nominee's date of birth");
            valid = false;
        } else if (getAge($("#nominee_dob").val()) < 18) {
            if (!namePattern.test($("#appointee_name").val().trim())) {
                showError("appointee_name", "Please enter the appointee's name");
                valid = false;
            }
            if ($("#appointee_relation").val().trim() == "") {
                showError("appointee_relation", "Please enter the relationship");
                valid = false;
            }
        }
        if (!phonePattern.test($("#nominee_phone").val())) {
            showError("nominee_phone", "Enter a 10 digit number starting with 6, 7, 8 or 9");
            valid = false;
        }
        var nEmail = $("#nominee_email").val().trim();
        if (nEmail != "" && !emailPattern.test(nEmail)) {
            showError("nominee_email", "Please enter a valid email or leave it empty");
            valid = false;
        }

        // ----- Section 6 : declaration -----
        if ($(".declare:checked").length < 3) {
            $("#declareError").text("Please tick all three declarations").fadeIn();
            valid = false;
        }
        var sign = $("#signature").val().trim().toLowerCase();
        if (sign == "") {
            showError("signature", "Please type your full name as your signature");
            valid = false;
        } else if (sign != $("#name").val().trim().toLowerCase()) {
            showError("signature", "Signature should match your full name: " + $("#name").val());
            valid = false;
        }

        // scroll up to the first error
        if (valid == false) {
            var first = $(".error:visible, .member-error:visible").first();
            if (first.length) {
                $("html, body").animate({ scrollTop: first.offset().top - 150 }, 600);
            }
        }

        return valid;
    });
});
