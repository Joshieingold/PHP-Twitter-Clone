<?php
require_once __DIR__ . "/../includes/user.php"; 
require_once __DIR__ . "/../connect.php";
require_once __DIR__ . "/../utils/ActionUtils.php";
require_once __DIR__ . "/../utils/Y_Service.php";
session_start();

main();

// Function Covers the lifecycle of this service
function main(): void
{
    // Make sure all guard clauses are met.
    initializePage();
    // Try to get User from the POST
    $user = getUserFromPost();
    // Upload the user to the db.
    if(!$user->signUp()) {
        ActionUtils::redirectAndClose("Signup.php", "Unable to create user");
    }
    // Create a success Message!
    $_SESSION["flash_success"] = "Account Created, Please log in.";
    ActionUtils::redirectAndClose("login.php");
}

// Function Handles Initialization of the page
function initializePage(): void
{
    // Make sure we arrived here via post.
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        ActionUtils::redirectAndClose("Signup.php", "How did you get there?");
    }
}

/////////////
// Actions //
/////////////

// Function Creates a user object from the POST values sent in.
function getUserFromPost(): User
{
    $newUser = new User();
    try {
        $newUser->setFirstName($_POST["firstName"]);
        $newUser->setLastName($_POST["lastName"]);
        $newUser->setScreenName($_POST["screenName"]);
        $newUser->setPassword($_POST["password"]);
        $newUser->setConfirmPassword($_POST["confirmpassword"]);
        $newUser->setAddress($_POST["address"]);
        $newUser->setProvince($_POST["province"]);
        $newUser->setPostalCode($_POST["postalCode"]);
        $newUser->setLocation($_POST["location"]);
        $newUser->setPhone($_POST["phone"]);
        $newUser->setEmail($_POST["email"]);
        return $newUser;
    } catch (\Throwable $th) {
        ActionUtils::redirectAndClose("Signup.php", "There was an error processing your submission: " . $th->getMessage());
    }
}
