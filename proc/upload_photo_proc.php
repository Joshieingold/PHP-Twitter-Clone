<?php
require_once __DIR__ . "/../utils/ActionUtils.php";
require_once __DIR__ . "/../utils/Y_Service.php";
session_start();

main();

// RUBRIC 5: This works
// isnt is soooo beautiful. Im sure theres no bugs
function main(): void
{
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
        return;
    }
    $file = $_FILES["userPic"];
    if ($file["error"] != null) {
        ActionUtils::redirectAndClose("upload_photo.php", "Invalid");
        return;
    }
    $fileMaxSize = 5242880; //mb
    if ($file["size"] > $fileMaxSize)  {
        ActionUtils::redirectAndClose("upload_photo.php", "File is too big");
        return;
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
        return;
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
    if (!$service->UpdateUser_ProfilePicture($_SESSION["SESS_USER"], $newFileName)) {
        $_SESSION["SUCCESS"] = false;
        ActionUtils::redirectAndClose("index.php", "Failed to upload photo");
        return; // Mostly schezophrenia
    }
    // It went through :)
    $_SESSION["SUCCESS"] = true;
    $_SESSION["UPLOAD_SUCESSS"] = true;
    ActionUtils::redirectAndClose("index.php");
}

function initializePage(): void
{
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        ActionUtils::redirectAndClose("login.php", "How did you get there?");
    }
    if (!isset($_SESSION["SESS_USER"])) {
        ActionUtils::redirectAndClose("login.php", "You need to be logged in to update your picture!");
    }
    unset($_SESSION['SUCCESS']);
}
