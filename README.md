# Health Insurance Application Form

Web Technology Lab - Programming Assignment 2
Topic: Health Insurance Application Form

**Hosted link:** https://careshield.free.nf
**GitHub:** https://github.com/shreyat174/health-insurance-application

> Demo project for a college assignment. CareShield is not a real insurance company and only sample data should be entered.

## Technologies used
- HTML, CSS, JavaScript
- Bootstrap 5
- jQuery (animations and form validation)
- PHP (sessions for login)
- MySQL (MariaDB on the hosting server, which is MySQL compatible)

## How it works
1. The site opens with a **login page** where you choose **Applicant** or **Admin**.
2. A new applicant first **signs up** (name, email, mobile number, password). The password is stored as a hash.
3. After logging in, the applicant fills the **health insurance application** once. It has six sections:
   - **Applicant Information** - date of birth, gender, address, photo and ID proof
   - **Coverage and Plan** - Individual / Family / Senior Citizen plan, sum insured, policy term, start date and add-on covers
   - **Family Members** - shown only for the Family plan; members can be added and removed (1 to 5)
   - **Medical and Lifestyle** - height, weight (BMI shown live) and Yes/No questions; a details box appears only for Yes
   - **Nominee** - an appointee is asked for only when the nominee is below 18
   - **Declaration** - three consent checkboxes, typed signature and date
4. The application is **saved** in the database and the applicant can log in any time to see it on **My Application**.
5. The **admin** sees all the applications, can filter them by plan type and view the full details. Applicants cannot open this page.

## Validation rules (checked in jQuery and again in PHP)
- Applicant age 18 to 65. Senior Citizen plan only for age 60 and above; Individual and Family plans only below 60
- Valid email, 10 digit mobile number starting with 6-9, 6 digit PIN code
- Start date within the next 90 days
- Maternity add-on not allowed with the Senior Citizen plan
- Family plan: 1 to 5 members, only one spouse, children below 25, parents at least 18 years older than the applicant
- Details are required for every medical question answered Yes, and how often for tobacco / alcohol
- Nominee cannot be the applicant; appointee required for a nominee below 18
- All declarations ticked and the signature must match the applicant's full name
- Photo JPG/PNG below 1 MB, ID proof PDF/JPG/PNG below 2 MB

## Files
| File | Use |
|---|---|
| index.php | Login page (Applicant / Admin) |
| signup.php | Applicant sign up |
| logout.php | Logs out |
| apply.php | Health insurance application form |
| submit.php | Validates the form, uploads files, saves the application and the family members |
| my_application.php | Shows the applicant's saved application |
| applications.php | All applications with plan filter (admin only) |
| navbar.php | Navigation bar (changes for applicant / admin) |
| db.php | Database connection |
| admin_details.php | Admin username and password |
| insurancedb.sql | Tables: `applicants`, `applications` and `dependents` |
| css/style.css | Styles |
| js/script.js | jQuery animations and validation |
| uploads/ | Uploaded photos and ID proofs are stored here |

## Features
- Login with PHP sessions; each page checks who is logged in
- Text fields, date, radio buttons, dropdowns, checkboxes, file upload and textarea
- Conditional sections and fields shown with jQuery (family members, medical details, appointee)
- Family members added and removed with jQuery and saved as separate rows in the `dependents` table
- Add-on covers (multiple checkboxes) stored using `implode()` and shown again using `explode()`
- Photo and ID proof uploaded to the `uploads` folder and the file path stored in the database
- jQuery animations: fadeIn, slideDown, slideUp, slideToggle, animate, fadeToggle

## How to run (XAMPP)
1. Copy the project folder into `C:\xampp\htdocs\`
2. Start Apache and MySQL
3. Open phpMyAdmin, create a database called `insurancedb` and import `insurancedb.sql`
4. Open `admin_details.php` and set the admin password
5. Open `http://localhost/health-insurance-application/`
