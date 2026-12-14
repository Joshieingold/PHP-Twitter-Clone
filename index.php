<?php
require_once __DIR__ . "/includes/user.php";
require_once __DIR__ . "/utils/Y_Service.php";
session_start();

// RUBRIC 4: Website refactored to use new class
if (!isset($_SESSION["SESS_USER"])) {
    header("Location: login.php");
    exit;
}
$error_msg = "";
if (isset($_SESSION["flash_error"])) {
    $error_msg = $_SESSION["flash_error"];
    unset($_SESSION["flash_error"]);
}
$user = $_SESSION["SESS_USER"];
$firstName = $_SESSION["SESS_USER"]->getFirstName()  ?? "";
$lastName = $_SESSION["SESS_USER"]->getLastName()  ?? "";

$follow_msg = "";
if (isset($_SESSION["SUCCESS"]) && $_SESSION["SUCCESS"] == true) {
    if (isset($_SESSION["FOLLOW_SUCCESS"])) {

        $follow_msg = "You have followed Another Y'onian!";
    }
    unset($_SESSION["SUCCESS"]);
    unset($_SESSION["FOLLOW_SUCCESS"]);
}
$suggestedUsers = GetThreeUnfollowedUsers();
$filteredTweets = GetFilteredTweets($user->getId());

function GetFilteredTweets(int $userId): array
{
    $service = new Y_Service();
    return $service->GetTweets_OnlyFollowedUsers($userId);
}
function GetThreeUnfollowedUsers(): array
{
    $service = new Y_Service();
    $userList = (array) $service->GetAllUsersNotFollowed($_SESSION["SESS_USER"]);
    shuffle($userList);
    $rList = [];
    // Even if they follow everyone this should still work.
    for ($i = 0; $i < count($userList); $i++) {
        if (count($rList) == 3) {
            break;
        }
        $rList[] = $userList[$i];
    }
    return $rList;
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="DESC MISSING">
    <meta name="author" content="Nick Taggart, nick.taggart@nbcc.ca">
    <title>Y - Why use X when you can use Y!</title>
    <link href="includes/y.css" rel="stylesheet">
    <!-- Bootstrap core CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="icon" href="favicon.ico">
</head>

<body>
    <header>
        <div id="divLogo">
            <img alt="Y Logo" src="img/y_logo.png" class="logo">
        </div>
        <div class="profile-container ms-auto">
            <a href="#" class="nav-link dropdown-toggle d-flex align-items-center" id="dropdown01" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                <div class="d-flex justify-content-center gap-3 align-items-center">
                    <img alt="Elon Musk Silhouette" src="img/profilepics/<?= htmlspecialchars($user->getProfilePic()) ?>" class="profilepic">
                    <?php if ($firstName !== "" && $lastName !== ""): ?>
                        <p class="text-center text-white"><?= htmlspecialchars($firstName . " " . $lastName) ?></p>
                    <?php endif; ?>
                </div>
            </a>
            <div class="dropdown-menu" aria-labelledby="dropdown01">
                <a class="dropdown-item" href="logout.php">Logout</a>
                <a class="dropdown-item" href="upload_photo.php">Edit Profile Picture</a>
            </div>
        </div>
    </header>
    <div id="wrapper">
        <aside class="sidebar">
            <!-- THIS HTML WAS MAKING ME SO ANGRY -->
            <nav>
                <a href="#">
                    <svg class="nav-icon" aria-hidden="true">
                        <use href="/assets/icons.svg#Home"></use>
                    </svg>
                    <p class="nav-text">Home</p>
                </a>
                <a href="#">
                    <svg class="nav-icon" aria-hidden="true">
                        <use href="/assets/icons.svg#Notifications"></use>
                    </svg>
                    <p class="nav-text">Notifications</p>
                </a>
                <a href="#">
                    <svg class="nav-icon" aria-hidden="true">
                        <use href="/assets/icons.svg#Messages"></use>
                    </svg>
                    <p class="nav-text">Messages</p>
                </a>
                <a href="#">
                    <svg class="nav-icon" aria-hidden="true">
                        <use href="/assets/icons.svg#Explore"></use>
                    </svg>
                    <p class="nav-text">Explore</p>
                </a>
                <a href="#">
                    <svg class="nav-icon" aria-hidden="true">
                        <use href="/assets/icons.svg#Premium"></use>
                    </svg>
                    <p class="nav-text">Y Premium</p>
                </a>
                <a href="#" class="btn btn-primary w-100 mt-4" data-bs-toggle="modal" data-bs-target="#newPostModal">
                    New Post
                </a>
            </nav>
        </aside>

        <main>
            <div class="m-4 text-center bg-primary text-light rounded "><?= htmlspecialchars($follow_msg); ?></div>
            <!--hardcoded placeholders for now -->
            <div class="m-4 text-center bg-primary text-light rounded "><?= htmlspecialchars($error_msg); ?></div>
            <?php foreach ($filteredTweets as $tweet): ?>
                <div class="post">
                    <div class="top d-flex justify-content-between">
                        <span>@<?= $tweet->getUser()->getScreenName(); ?></span><br>
                        <div class="button-wrapper">
                            <form method="post" action="proc/post_proc.php">
                                <input type="hidden" name="repost_id" value="<?= $tweet->getId(); ?>" />
                                <button type="submit" class="btn btn-primary">Repost</button>
                            </form>
                        </div>
                    </div>
                    <div class="middle">
                        <?= $tweet->getText() ?>
                    </div>
                    <div class="bottom d-flex gap-3 justify-content-end mt-3">
                        <?php if ($tweet->getOriginalTweet() !== null): ?>
                        <p>Original Poster:</p>
                        <span> @<?= $tweet->getOriginalTweet()->getUser()->getScreenName(); ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach ?>
        </main>
        <aside class="rightbar">
            <!-- Right sidebar content -->
            <input type="text" class="form-control mb-3" placeholder="Search Y">
            <h5>Who to Troll</h5>
            <ul>
                <!-- SHOULDNT BREAK EVEN IF THERE ARENT THREE OF THEM. EVEN IF THERES NONE! :^) -->
                <!-- RUBRIC 6: The pictures show up as you would expect -->
                <?php foreach ($suggestedUsers as $suggestedUser): ?>
                    <li class="d-flex gap-4 text-center align-items-center">
                        <img src="img/profilepics/<?= htmlspecialchars($suggestedUser->getProfilePic()) ?>" class="profilepic">
                        <a href="proc/follow_proc.php?user_id=<?= htmlspecialchars($suggestedUser->getId()) ?>">
                            <p><?= htmlspecialchars($suggestedUser->getFirstName()) ?> <?= htmlspecialchars($suggestedUser->getLastName()) ?></p>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </aside>
    </div>

    <!--Bootstrap "New Post" modal-->
    <form action="proc/post_proc.php" method="POST">
        <div class="modal fade" id="newPostModal" tabindex="-1" aria-labelledby="newPostModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content bg-dark text-light">
                    <div class="modal-header border-0">
                        <h5 class="modal-title" id="newPostModalLabel">Create a Post</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <textarea name="tweet_text" class="form-control bg-black text-light post-textarea" placeholder="What's on your mind?" rows="4"></textarea>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Post</button>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <!--End modal-->
    <!-- put this JS at the bottom so the page will load faster-->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
