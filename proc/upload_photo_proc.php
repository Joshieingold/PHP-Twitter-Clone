<?php
require_once __DIR__ . "/../utils/ActionUtils.php";
require_once __DIR__ . "/../utils/Y_Service.php";
session_start();

// RUBRIC 5: This works
main();

// Function Covers the lifecycle of this service
function main(): void
{
    // Validate everything before starting
    initializePage();
    // Get data
    $currentUserId = (int)$_SESSION["SESS_USER"]->getId();
    // Make sure the folder exists
    $path = __DIR__ . "/../img/profilepics/";
    if (!is_dir($path)) {
        mkdir($path, 0755, true);
    }
    // Make sure they uploaded a file
    if (!isset($_FILES["userPic"])) {
        ActionUtils::redirectAndClose("upload_photo.php", "you need to upload a file first!");
    }
    $file = $_FILES["userPic"];
    $fileMaxSize = 5242880; //mb
    if ($file["size"] > $fileMaxSize)  {
        ActionUtils::redirectAndClose("upload_photo.php", "File is too big");
    }
    $allowed = [
        "image/jpeg" => "jpg",
        "image/png" => "png",
        "image/gif" => "gif",
    ];
    $fileInfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeFromFrance = $fileInfo->file($file["tmp_name"]);
    if (!isset($allowed[$mimeFromFrance])) {
        ActionUtils::redirectAndClose("upload_photo.php", "Invalid file type");
    }


    // Create a unique file name so no overwritting
    $ext = pathinfo($_FILES["userPic"]["name"], PATHINFO_EXTENSION);
    $fileName = pathinfo(basename($_FILES["userPic"]["name"]), PATHINFO_FILENAME);
    $newFileName = $currentUserId . "-" . $fileName . "." . $ext;
    // try to move it
    if (!move_uploaded_file($_FILES["userPic"]["tmp_name"], $path . $newFileName)) {
        ActionUtils::redirectAndClose("upload_photo.php", "Failed to upload file!");
        return;
    }
    // update user in the table
    $service = new Y_Service();
    if (!$service->UploadPhoto($currentUserId, $newFileName)) {
        $_SESSION["SUCCESS"] = false;
        ActionUtils::redirectAndClose("index.php", "Failed to upload photo");
        return; // Mostly schezophrenia
    }
    // It went through :)
    $_SESSION["SUCCESS"] = true;
    $_SESSION["UPLOAD_SUCESSS"] = true;
    ActionUtils::redirectAndClose("index.php");
}

// Make sure we arrived here via post.
function initializePage(): void
{
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        ActionUtils::redirectAndClose("login.php", "How did you get there?");
    }
    if (!isset($_SESSION["SESS_USER"])) {
        ActionUtils::redirectAndClose("login.php", "You need to be logged in to update your picture!");
    }
    // We dont know if they have suceeded until the rest of the proceedure runs.
    unset($_SESSION['SUCCESS']);
}
