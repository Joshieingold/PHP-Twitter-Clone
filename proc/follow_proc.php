<?php
session_start();
require_once __DIR__ . "/../utils/ActionUtils.php";
require_once __DIR__ . "/../utils/Y_Service.php";

main();

// Function Covers the lifecycle of this service
function main(): void
{
    // Validate everything before starting
    initializePage();

    // Get data
    $currentUser = (int)$_SESSION["SESS_MEMBER_ID"];
    $userToFollow = (int) $_GET["user_id"];

    // Add the user to the table
    $service = new Y_Service();
    if (!$service->Follow($currentUser, $userToFollow)) {
        $_SESSION["SUCCESS"] = false;
        return; // Mostly schezophrenia
    }
    // It went through :)
    $_SESSION["SUCCESS"] = true;
    $_SESSION["FOLLOW_SUCCESS"] = true;
    ActionUtils::redirectAndClose("index.php");
}

// Make sure we arrived here via post.
function initializePage(): void
{
    if (!isset($_SESSION["SESS_MEMBER_ID"])) {
        ActionUtils::redirectAndClose("login.php", "How did you get there?");
    }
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
