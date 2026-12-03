<?php
session_start();

$err_msg = "";

if (isset($_SESSION["flash_error"])) {
    $err_msg = $_SESSION["flash_error"];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Upload Profile Picture - Y</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="includes/y.css" rel="stylesheet" />
    <link rel="icon" href="favicon.ico">

</head>

<body class="upload">

    <div class="upload-container">
        <h1>Upload Profile Picture</h1>
        <form action="./proc/upload_photo_proc.php" method="post" enctype="multipart/form-data" class="d-flex flex-column gap-4">
            <label for="profilePicUpload">Upload your picture! Dont be malicious :c</label>
            <input type="file" name="userPic" accept="image/*" id="profilePicUpload" />
            <button type="submit" class="btn btn-primary">Send!</button>
        </form>
        <span class="text-center text-danger"><?= htmlspecialchars($err_msg) ?></span>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
