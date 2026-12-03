<?php
require_once __DIR__ . "/../includes/user.php"; // It wont work unless I do this..
require_once __DIR__ . "/../connect.php"; // Hope this doesnt make it not work for you......
require_once __DIR__ . "/../utils/ActionUtils.php";
require_once __DIR__ . "/../utils/Y_Service.php";
session_start();

main();

// Function Covers the lifecycle of this service
function main(): void
{
    initializePage();
    $postedUser = getUserFromPost();
    $postedUser->populate();

    // Validates if account is correct with what is in the datbase.
    if ($postedUser->login()) {
        ActionUtils::redirectAndClose("login.php", "Incorrect Username or password");
    }

    // User is authorized
    $_SESSION["SUCCESS"] = true;
    ActionUtils::PassUserToSession($postedUser);
    ActionUtils::redirectAndClose("index.php");
}

function initializePage(): void
{
    // Make sure we arrived here via post.
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        ActionUtils::redirectAndClose("login.php", "How did you get there?");
    }
    unset($_SESSION['SUCCESS']);
}

// Creates the session user model informed by the database.

// Creates a lightweight user model based on the login information
function getUserFromPost(): User
{
    $newUser = new User();
    try {
        $newUser->setScreenName($_POST['username']);
        $newUser->setPassword($_POST['password']);
        return $newUser;
    } catch (\Throwable $th) {
        ActionUtils::redirectAndClose("login.php", "There was an error processing your submission: " . $th->getMessage());
    }
}
