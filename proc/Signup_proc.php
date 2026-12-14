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
    verifyPostalCode($user->getPostalCode(), $user->getProvince());
    if (!$user->signUp()) {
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
function verifyPostalCode(string $postalCode, string $userProvince): void
{
    $apiKey = 'AN92-WA79-RX46-NG95';
    $canadaPostApi = "https://ws1.postescanada-canadapost.ca/AddressComplete/Interactive";

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, false);
    // Find all similar Ids?
    $url = "$canadaPostApi/Find/v2.10/json3.ws?Key=" . urlencode($apiKey) . "&SearchTerm=" . urlencode($postalCode) . "&Country=CAN&Language=en";
    curl_setopt($ch, CURLOPT_URL, $url);
    $res = curl_exec($ch);
    if ($res === false) {
        ActionUtils::redirectAndClose("Signup.php", "Could not find a postal code that matches");
    }
    $id = json_decode($res, true)["Items"][0]["Id"] ?? null;
    if (empty($id)) {
        ActionUtils::redirectAndClose("Signup.php", "Could not find a postal code that matches");
    }
    // Find with the first one we found as the last id??????
    $url = "$canadaPostApi/Find/v2.10/json3.ws?Key=" . urlencode($apiKey) . "&LastId=" . urlencode($id);
    curl_setopt($ch, CURLOPT_URL, $url);
    $res = curl_exec($ch);
    if ($res === false) {
        ActionUtils::redirectAndClose("Signup.php", "Could not find a postal code that matches");
    }
    $addressId = json_decode($res, true)["Items"][0]["Id"] ?? null;
    if (empty($addressId)) {
        ActionUtils::redirectAndClose("Signup.php", "Could not find a postal code that matches");
    }
    // Get the address we requested.. idk man I just follow the doc.
    $url = "$canadaPostApi/Retrieve/v2.10/json3.ws?Key=" . urlencode($apiKey) . '&Id=' . urlencode($addressId);
    curl_setopt($ch, CURLOPT_URL, $url);
    $res = curl_exec($ch);
    if ($res === false) {
        ActionUtils::redirectAndClose("Signup.php", "Could not find a postal code that matches");
    }
    $address = json_decode($res, true)["Items"][0] ?? null;
    if ($address === null) {
        ActionUtils::redirectAndClose("Signup.php", "Could not find a postal code that matches");
    }
    $province = $address["ProvinceName"] ?? null;
    if ($province === null) {
        ActionUtils::redirectAndClose("Signup.php", "Could not find a postal code that matches");
    }
    // These should be equal
    if (strtolower($province) !== strtolower($userProvince)) {
        ActionUtils::redirectAndClose("Signup.php", "Postal Code does not match Province.");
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
