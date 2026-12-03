<?php
require_once __DIR__ . "/../utils/ActionUtils.php";
require_once __DIR__ . "/../utils/Y_Service.php";
session_start();

main();

// Function Covers the lifecycle of this service
function main(): void
{
    // Validate everything before starting
    initializePage();

    // Get data
    $currentUser = (int)$_SESSION["SESS_USER"]->getId();
    $userToFollow = (int) $_GET["user_id"];

    $service = new Y_Service();
    // Rubric 2: Follow Proc adds the record to the database
    if (!$service->CreateFollow($currentUser, $userToFollow)) {
        $_SESSION["SUCCESS"] = false;
        return; 
    }
    // It went through :)
    $_SESSION["SUCCESS"] = true;
    $_SESSION["FOLLOW_SUCCESS"] = true;
    ActionUtils::redirectAndClose("index.php");
}

function initializePage(): void
{
    // Make sure we arrived here via post.
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        ActionUtils::redirectAndClose("login.php", "Must Arrive Via Post?");
    }
    // Make sure we have a user in the session
    if (!isset($_SESSION["SESS_USER"])) {
        ActionUtils::redirectAndClose("login.php", "How did you get there?");
    }
    // Make sure user to follow is provided
    if (!TryGetUserToFollowFromGet()) {
        ActionUtils::redirectAndClose("index.php", "Invalid user to follow");
    }
    // We dont know if they have suceeded until the rest of the proceedure runs.
    unset($_SESSION['SUCCESS']);
}

////////////////
// Validation //
////////////////

function TryGetUserToFollowFromGet(): bool {
    $userToFollow = $_GET["user_id"];
    // Make sure the Id is real
    if ($userToFollow == null) {
        return false;
    }
    try {
        $userToFollow = (int) $userToFollow;
    } catch (\Throwable $th) {
        return false;
    }
    return true;
}
