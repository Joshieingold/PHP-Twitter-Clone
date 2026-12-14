<?php
require_once __DIR__ . "/../connect.php";
require_once __DIR__ . "/../includes/user.php";
require_once __DIR__ . "/../includes/tweet.php";
class Y_Service
{
    public function GetTweets_OnlyFollowedUsers($userId): array
    {
        global $con;
        $query =    "SELECT * FROM `tweets` 
                    WHERE user_id = ?
                    OR user_id IN
                    (SELECT to_id FROM follows
                    WHERE from_id = ?)
                    ORDER BY date_created DESC;";
        $stmt = $con->prepare($query);
        $stmt->bind_param("ii", $userId, $userId);
        try {
            $tweetArray = [];
            if (!$stmt->execute()) {
                $stmt->close();
                return $tweetArray;
            }
            $results = $stmt->get_result();
            while ($row = $results->fetch_assoc()) {
                $tweet = new Tweet();
                $tweet->setId($row['tweet_id']);
                $tweet->setText($row['tweet_text']);

                $associated_user = $this->GetUserById($row['user_id']);
                $tweet->setUser($associated_user);

                $originalTweet = $this->GetTweetById($row['original_tweet_id']);
                $tweet->setOriginalTweet($originalTweet);

                $replyToTweet = $this->GetTweetById($row['reply_to_tweet_id']);
                $tweet->setReplyTo($replyToTweet);

                $tweet->setDateCreated(new DateTimeImmutable($row['date_created']));
                $tweetArray[] = $tweet;
            }
            $stmt->close();
            return $tweetArray;
        } catch (\Throwable $th) {
            $stmt->close();
            // None were found :(
            return [];
        }
    }
    public function GetTweets(): array
    {
        global $con;
        $query = "SELECT * FROM tweets";
        $stmt = $con->prepare($query);
        try {
            $tweetArray = [];
            if (!$stmt->execute()) {
                $stmt->close();
                return $tweetArray;
            }
            $results = $stmt->get_result();
            while ($row = $results->fetch_assoc()) {
                $tweet = new Tweet();
                $tweet->setId($row['tweet_id']);
                $tweet->setText($row['tweet_text']);

                $associated_user = $this->GetUserById($row['user_id']);
                $tweet->setUser($associated_user);

                $originalTweet = $this->GetTweetById($row['original_tweet_id']);
                $tweet->setOriginalTweet($originalTweet);

                $replyToTweet = $this->GetTweetById($row['reply_to_tweet_id']);
                $tweet->setReplyTo($replyToTweet);

                $tweet->setDateCreated(new DateTimeImmutable($row['date_created']));
                $tweetArray[] = $tweet;
            }
            $stmt->close();
            return $tweetArray;
        } catch (\Throwable $th) {
            $stmt->close();
            // None were found :(
            return [];
        }
    }
    public function GetTweetById(int $id): Mixed
    {
        global $con;
        $query = "SELECT * FROM tweets WHERE tweet_id = ?;";
        $stmt = $con->prepare($query);
        $stmt->bind_param("i", $id);
        try {
            if (!$stmt->execute()) {
                $stmt->close();
                // didnt find the user :(
                return null;
            }
            $result = $stmt->get_result();
            // God help me if recurssion curses me.
            if ($row = $result->fetch_assoc()) {
                $tweet = new Tweet();
                $tweet->setId($row['tweet_id']);
                $tweet->setText($row['tweet_text']);

                $associated_user = $this->GetUserById($row['user_id']);
                $tweet->setUser($associated_user);

                $originalTweet = $this->GetTweetById($row['original_tweet_id']);
                $tweet->setOriginalTweet($originalTweet);

                $replyToTweet = $this->GetTweetById($row['reply_to_tweet_id']);
                $tweet->setReplyTo($replyToTweet);

                $tweet->setDateCreated(new DateTimeImmutable($row['date_created']));
                return $tweet;
            }
            $stmt->close();
            return null;
        } catch (\Throwable $th) {
            $stmt->close();
            return null;
        }
    }
    public function CreateRepost(int $originalId, int $newPosterId): bool
    {
        try {
            global $con;
            $originalPost = $this->GetTweetById($originalId);
            $query = "INSERT INTO `tweets`(`tweet_text`, `user_id`,`original_tweet_id` ) VALUES ( ?, ?, ?)";
            $stmt = $con->prepare($query);
            return $stmt->execute([
                $originalPost->getText(),
                $newPosterId,
                $originalId
            ]);
        } catch (\Throwable $th) {
            return false;
        }
    }
    public function CreateTweet(Tweet $msg): bool
    {
        try {
            global $con;
            $query = "INSERT INTO `tweets`(`tweet_text`, `user_id`) VALUES ( ?, ?)";
            $stmt = $con->prepare($query);
            return $stmt->execute([
                $msg->getText(),
                $msg->getUser()->getId(),
            ]);
        } catch (\Throwable $th) {
            return false;
        }
    }
    // Updates a User in the DBs Profile picture
    public function UpdateUser_ProfilePicture(User $user, string $photoName): bool
    {
        global $con;
        $userId = $user->getId();

        // Null user cannot be used.
        if ($userId == null) {
            return false;
        }
        // Null photo name cannot be used
        if ($photoName == null) {
            return false;
        }

        $query = "UPDATE users SET profile_pic = ? WHERE user_id = ?;";
        $stmt = $con->prepare($query);
        $stmt->bind_param("si", $photoName, $userId);
        try {
            if (!$stmt->execute()) {
                $stmt->close();
                return false;
            }
            $stmt->close();
            return true;
        } catch (mysqli_sql_exception $sqlE) {
            $stmt->close();
            echo $sqlE;
            return false;
        }
    }

    public function CreateUser(User $userToAdd): bool
    {
        global $con;

        // Verify they do not exist in the DB already.
        if ($this->IsScreenNameTaken($con, $userToAdd->getScreenName())) {
            return false;
        }
        // Verify they were passed with both passwords as the same
        if (!$this->PasswordsAreSame($userToAdd)) {
            return false;
        }

        $query = "INSERT INTO `users`(
        `first_name`, `last_name`, `screen_name`, `password`, `address`,
        `province`, `postal_code`, `contact_number`, `email`, `location`, `url`, `description`)
        VALUES( ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, '', '')";

        $stmt = $con->prepare($query);
        return $stmt->execute([
            $userToAdd->getFirstName(),
            $userToAdd->getLastName(),
            $userToAdd->getScreenName(),
            password_hash($userToAdd->getPassword(), PASSWORD_DEFAULT),
            $userToAdd->getAddress(),
            $userToAdd->getProvince(),
            $userToAdd->getPostalCode(),
            $userToAdd->getPhone(),
            $userToAdd->getEmail(),
            $userToAdd->getLocation(),
        ]);
    }
    public function ValidateUser(User $u)
    {
        unset($_SESSION["SESS_USER"]);
        if (!$this->ValidateAccount($u->getScreenName(), $u->getPassword())) {
            return false;
        }
        return true;
    }
    public function CreateFollow(int $fromId, int $toId): bool
    {
        global $con;
        // Cant follow them twice.
        if ($this->IsUserFollowing($fromId, $toId)) {
            return false;
        }
        $query =  "INSERT INTO follows(from_id, to_id) VALUES (?, ?)";
        $stmt = $con->prepare($query);
        $stmt->bind_param("ii", $fromId, $toId);
        try {
            if (!$stmt->execute()) {
                $stmt->close();
                return false;
            }
            $stmt->close();
            return true;
        } catch (mysqli_sql_exception $sqlE) {
            $stmt->close();
            echo $sqlE;
            return false;
        }
    }
    // HELPERS //
    private function IsUserFollowing(int $from, int $to): bool
    {
        global $con;
        $query = "SELECT * FROM `follows` WHERE follow_id = ? AND from_id = ?;";
        $stmt = $con->prepare($query);
        $stmt->bind_param("ii", $from, $to);
        $stmt->execute();
        if ($stmt->num_rows() > 0) {
            return true;
        }
        return false;
    }
    public function GetUsers(): array
    {
        global $con;
        $query = "SELECT * FROM users";
        $stmt = $con->prepare($query);
        try {
            $userArray = [];
            if (!$stmt->execute()) {
                $stmt->close();
                return $userArray;
            }
            $results = $stmt->get_result();
            while ($row = $results->fetch_assoc()) {
                $user = new User();
                $user->setId($row['user_id']);
                $user->setFirstName($row['first_name']);
                $user->setLastName($row['last_name']);
                $user->setScreenName($row['screen_name']);
                $user->setAddress($row['address']);
                $user->setProvince($row['province']);
                $user->setPostalCode($row['postal_code']);
                $user->setUrl($row['url']);
                $user->setDescription($row['description']);
                $user->setDateCreated(new DateTimeImmutable($row['date_created']));
                $user->setProfilePic($row['profile_pic']);
                /* $user->setPhone($contactNumber); */
                /* $user->setEmail($email); */
                /* $user->setLocation($location); */
                $userArray[] = $user;
            }
            $stmt->close();
            return $userArray;
        } catch (\Throwable $th) {
            $stmt->close();
            // None were found :(
            return [];
        }
    }
    public function GetUserById(int $id): Mixed
    {
        global $con;
        $query = "SELECT * FROM users WHERE user_id = ?;";
        $stmt = $con->prepare($query);
        $stmt->bind_param("i", $id);
        try {
            if (!$stmt->execute()) {
                $stmt->close();
                // didnt find the user :(
                return null;
            }
            $result = $stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $user = new User();
                $user = new User();
                $user->setId($row['user_id']);
                $user->setFirstName($row['first_name']);
                $user->setLastName($row['last_name']);
                $user->setScreenName($row['screen_name']);
                $user->setAddress($row['address']);
                $user->setProvince($row['province']);
                $user->setPostalCode($row['postal_code']);
                $user->setUrl($row['url']);
                $user->setDescription($row['description']);
                $user->setDateCreated(new DateTimeImmutable($row['date_created']));
                $user->setProfilePic($row['profile_pic']);
                return $user;
            }
            $stmt->close();
            return null;
        } catch (\Throwable $th) {
            $stmt->close();
            return null;
        }
    }
    public function GetAllUsersNotFollowed(User $user): array
    {
        global $con;
        $requesterId = $user->getId();
        $query = "SELECT users.*
                 FROM users LEFT JOIN follows ON users.user_id = follows.to_id
                 AND follows.from_id = ? 
                 WHERE users.user_id != ? AND follows.to_id IS NULL;";
        $stmt = $con->prepare($query);
        $stmt->bind_param("ii", $requesterId, $requesterId);
        try {
            $userArray = [];
            if (!$stmt->execute()) {
                $stmt->close();
                return $userArray;
            }
            $results = $stmt->get_result();
            while ($row = $results->fetch_assoc()) {
                $user = new User();
                $user->setId($row['user_id']);
                $user->setFirstName($row['first_name']);
                $user->setLastName($row['last_name']);
                $user->setScreenName($row['screen_name']);
                $user->setAddress($row['address']);
                $user->setProvince($row['province']);
                $user->setPostalCode($row['postal_code']);
                $user->setUrl($row['url']);
                $user->setDescription($row['description']);
                $user->setDateCreated(new DateTimeImmutable($row['date_created']));
                $user->setProfilePic($row['profile_pic']);
                /* $user->setPhone($contactNumber); */
                /* $user->setEmail($email); */
                /* $user->setLocation($location); */
                $userArray[] = $user;
            }
            $stmt->close();
            return $userArray;
        } catch (\Throwable $th) {
            $stmt->close();
            return [];
        }
    }

    public function ValidateAccount(string $name, string $unhashedPass): bool
    {
        global $con;
        $query = "SELECT * FROM users WHERE screen_name = ?;";
        $stmt = $con->prepare($query);
        $stmt->bind_param("s", $name);
        $stmt->execute();
        $result = $stmt->get_result();
        $does_exist = $result->num_rows > 0;
        if (!$does_exist) {
            return false;
        }
        if ($row = $result->fetch_assoc()) {
            $hashedPass = $row['password'];
            if (password_verify($unhashedPass, $hashedPass)) {
                $stmt->close();
                return true;
            }
        }
        $stmt->close();
        return false;
    }
    public function getUserFromUsername(string $screenName): User
    {
        global $con;
        $query = "SELECT user_id, first_name, last_name FROM users WHERE screen_name = ?;";
        $stmt = $con->prepare($query);
        $stmt->bind_param("s", $screenName);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $user = new User();
            $user->setId($row['user_id']);
            $user->setFirstName($row['first_name']);
            $user->setLastName($row['last_name']);
            $stmt->close();
            // Get the real user
            return $this->GetUserById($user->getId());
        }
        $stmt->close();
        return new User();
    }

    /////////////
    // Helpers //
    /////////////

    // Function returns a boolean of if a screen name is taken or not.
    private function IsScreenNameTaken(mysqli $mysqli, string $name): bool
    {
        $query = "SELECT * FROM users WHERE screen_name = ?";
        $stmt = $mysqli->prepare($query);
        $stmt->bind_param("s", $name);
        $stmt->execute();
        $result = $stmt->get_result();
        $does_exist = $result->num_rows > 0;
        $stmt->close();
        return $does_exist;
    }

    // Returns boolean for both passwords of a user being the same
    private function PasswordsAreSame(User $user): bool
    {
        return $user->getPassword() === $user->getConfirmPassword();
    }
}
