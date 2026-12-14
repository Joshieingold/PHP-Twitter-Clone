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
    if (!verifyPostalCode($user->getPostalCode(), $user->getProvince()) ) {
        return;
    }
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
function verifyPostalCode(string $postalCode, string $userProvince): bool
{
    $apiKey = 'AN92-WA79-RX46-NG95';
    $canadaPostApi = "https://ws1.postescanada-canadapost.ca/AddressComplete/Interactive";

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, true);
    // Find all similar Ids?
    $url = "$canadaPostApi/Find/v2.10/json3.ws?Key=$apiKey&SearchTerm=$postalCode&Country=CAN&Language=en";
    curl_setopt($ch, CURLOPT_URL, $url);
    $res = curl_exec($ch);
    if ($res === false) {
        return false;
    }
    $id = json_decode($res, true)["Items"][0]["Id"] ?? null;
    if (empty($id)) {
        return false;
    }
    // Find with the first one we found as the last id??????
    $url = "$canadaPostApi/Find/v2.10/json3.ws?Key=$apiKey&LastId=$id";
    curl_setopt($ch, CURLOPT_URL, $url);
    $res = curl_exec($ch);
    if ($res === false) {
        return false;
    }
    $addressId = json_decode($res, true)["Items"][0]["Id"] ?? null;
    if (empty($addressId)) {
        return false;
    }
    // Get the address we requested.. idk man I just follow the doc.
    $url = "$canadaPostApi/Retrieve/v2.10/json3.ws?Key=$apiKey&Id=$addressId";
    curl_setopt($ch, CURLOPT_URL, $url);
    $res = curl_exec($ch);
    if ($res === false) {
        return false;
    }
    $address = json_decode($res, true)["Items"][0] ?? null;
    if ($address === null) {
        return false;
    }
    $province = $address["ProvinceName"] ?? null;
    if ($province === null) {
        return false;
    }
    // These should be equal
    echo $province . $userProvince;
    return strtolower($province) === strtolower($userProvince);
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
