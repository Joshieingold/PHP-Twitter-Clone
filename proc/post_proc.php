<?php
require_once __DIR__ . "/../includes/user.php";
require_once __DIR__ . "/../includes/tweet.php";
require_once __DIR__ . "/../utils/ActionUtils.php";
require_once __DIR__ . "/../utils/Y_Service.php";
session_start();
main();

function main(): void {
    if (!verifyPage()) {
        ActionUtils::redirectAndClose("index.php", "Invalid Operation used to post.");
        return;
    }
    $user = $_SESSION["SESS_USER"];
    if (isset($_POST["repost_id"])) {
        doRepost($user, $_POST["repost_id"]);
    }
    else {
        doNormalPost($user);
    }
}
function doRepost(User $user, int $originalPostId) {
    if (!$user->repost($originalPostId)) {
        ActionUtils::redirectAndClose("index.php", "Failed to repost tweet..");
        return;
    }
    $_SESSION["SUCCESS"] = true;
    ActionUtils::redirectAndClose("index.php", "Repost successful!");
}
function doNormalPost(User $user) {
    $tweet = createTweetFromModel($user);
    if (!$user->tweet($tweet)){
        ActionUtils::redirectAndClose("index.php", "Failed to post tweet..");
        return;
    }
    $_SESSION["SUCCESS"] = true;
    ActionUtils::redirectAndClose("index.php", "Your tweet has been posted!");
}
function createTweetFromModel(User $user): Tweet {
    $model = new Tweet();
    $model->setText($_POST['tweet_text']);
    $model->setUser($user);
    $model->setDateCreated(new DateTimeImmutable());
    return $model;
}
    
function verifyPage(): bool
{
    // This should have been reched via post
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return false;
    }
    if (!isset($_SESSION["SESS_USER"])) {
        return false;
    }
    return true;
}
