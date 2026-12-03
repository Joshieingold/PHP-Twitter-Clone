<?php
require_once __DIR__ . "/../connect.php"; // Hope this doesnt make it not work for you......
require_once __DIR__ . "/../includes/user.php"; // It wont work unless I do this..
class Y_Service
{
    public function UploadPhoto(int $userId, string $photoName): bool
    {

        global $con;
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
    public function SignUp(User $u) {
        if (!$this->sendUserToDb($u)) {
            return false;
        }
        return true;
    }

    function sendUserToDb(User $userToAdd): bool 
    {
        global $con;
        // Verify they do not exist in the DB already.
        // Could also do this for email...
        if (IsScreenNameTaken($con, $userToAdd->getScreenName())) {
            return false;
        }
        if (!PasswordsAreSame($userToAdd)) {
            return false;
        }

        // It makes me sad that url and description dont have defaults..
        $query = "INSERT INTO `users`(
        `first_name`, `last_name`, `screen_name`, `password`, `address`,
        `province`, `postal_code`, `contact_number`, `email`, `location`, `url`, `description`)
    VALUES( ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, '', '')";
        $stmt = $con->prepare($query);
        // Cursed that I am not allowed to use the Getters for this.
        $firstName   = $userToAdd->getFirstName();
        $lastName    = $userToAdd->getLastName();
        $screenName  = $userToAdd->getScreenName();
        $passHash = password_hash($userToAdd->getPassword(), PASSWORD_DEFAULT);
        $address     = $userToAdd->getAddress();
        $province    = $userToAdd->getProvince();
        $postalCode  = $userToAdd->getPostalCode();
        $phone       = $userToAdd->getPhone();
        $email       = $userToAdd->getEmail();
        $location    = $userToAdd->getLocation();
        $stmt->bind_param(
            "ssssssssss",
            $firstName,
            $lastName,
            $screenName,
            $passHash,
            $address,
            $province,
            $postalCode,
            $phone,
            $email,
            $location
        );
        try {
            if (!$stmt->execute()) {
                $stmt->close();
                return false;
            }
            $stmt->close();
            return true;
        } catch (mysqli_sql_exception $sqlE) {
            $stmt->close();
            return false;
        }
    }

    ////////////////
    // Validation //
    ////////////////

    // Function returns a boolean of if a screen name is taken or not.
    function IsScreenNameTaken(mysqli $mysqli, string $name): bool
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
    function PasswordsAreSame(User $user): bool
    {
        return $user->getPassword() === $user->getConfirmPassword();
    }
    public function Login(User $u)
    {
        unset($_SESSION["SESS_USER"]);
        if (!$this->ValidateAccount($u->getScreenName(), $u->getPassword())) {
            return false;
        }
        $this->PassUserToSession($u);
        return true;
    }
    public function Follow(int $from, int $to): bool
    {
        global $con;
        // Cant follow them twice.
        if ($this->IsUserFollowing($from, $to)) {
            return false;
        }
        $query =  "INSERT INTO follows(from_id, to_id) VALUES (?, ?)";
        $stmt = $con->prepare($query);
        $stmt->bind_param("ii", $from, $to);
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
                $firstName = $row['first_name'];
                $lastName = $row['last_name'];
                $id = $row['user_id'];
                $screenName = $row['screen_name'];
                $address = $row['address'];
                $province = $row['province'];
                $postalCode = $row['postal_code'];
                $contactNumber = $row['contact_number'];
                if ($contactNumber == null) {
                    $contactNumber = "555-555-1525";
                }
                $email = $row['email'];
                $url = $row['url'];
                $desc = $row['description'];
                $location = $row['location'];
                $dateCreatedString = $row['date_created'];
                $profilePic = $row['profile_pic'];

                /* ADD THE ONES I LEFT OUT WHEN THEY BECOME REQUIRED */
                $user->setId($id);
                $user->setFirstName($firstName);
                $user->setLastName($lastName);
                $user->setScreenName($screenName);
                $user->setAddress($address);
                $user->setProvince($province);
                $user->setPostalCode($postalCode);
                /* $user->setPhone($contactNumber); */
                /* $user->setEmail($email); */
                $user->setUrl($url);
                $user->setDescription($desc);
                /* $user->setLocation($location); */
                $user->setDateCreated(new DateTimeImmutable($dateCreatedString));
                /* $user->setProfilePic($profilePic); */
                $userArray[] = $user;
            }
            $stmt->close();
            return $userArray;
        } catch (\Throwable $th) {
            $stmt->close();
            //TODO: fix me someday plz
            echo "THERE WAS A HUGE ERROR";
            echo $th;
            return [];
        }
    }
    public function GetUserById(int $id): User
    { {
            global $con;
            $query = "SELECT * FROM users WHERE user_id = ?;";
            $stmt = $con->prepare($query);
            $stmt->bind_param("i", $id);
            try {
                if (!$stmt->execute()) {
                    $stmt->close();
                    //TODO: fix me someday plz
                    echo "THERE WAS A MINOR ERROR";
                    return new User();
                }
                $result = $stmt->get_result();
                if ($row = $result->fetch_assoc()) {
                    $user = new User();
                    $firstName = $row['first_name'];
                    $lastName = $row['last_name'];
                    $id = $row['user_id'];
                    $screenName = $row['screen_name'];
                    $address = $row['address'];
                    $province = $row['province'];
                    $postalCode = $row['postal_code'];
                    $contactNumber = $row['contact_number'];
                    $email = $row['email'];
                    $url = $row['url'];
                    $desc = $row['description'];
                    $location = $row['location'];
                    $dateCreatedString = $row['date_created'];
                    $profilePic = $row['profile_pic'];

                    $user->setId($id);
                    $user->setFirstName($firstName);
                    $user->setLastName($lastName);
                    $user->setScreenName($screenName);
                    $user->setAddress($address);
                    $user->setProvince($province);
                    $user->setPostalCode($postalCode);
                    $user->setPhone($contactNumber);
                    $user->setEmail($email);
                    $user->setUrl($url);
                    $user->setDescription($desc);
                    $user->setLocation($location);
                    $user->setDateCreated(new DateTimeImmutable($dateCreatedString));
                    $user->setProfilePic($profilePic);
                    $stmt->close();
                    return $user;
                }
                $stmt->close();
                return new User();
            } catch (\Throwable $th) {
                $stmt->close();
                //TODO: fix me someday plz
                echo "THERE WAS A HUGE ERROR";
                return new User();
            }
        }
    }
    public function GetAllUsersNotFollowed(int $requesterId): array
    {
        global $con;
        $query = "SELECT users.* FROM users LEFT JOIN follows ON users.user_id = follows.to_id AND follows.from_id = ? WHERE users.user_id != ? AND follows.to_id IS NULL;";
        $stmt = $con->prepare($query);
        $stmt->bind_param("ii", $requesterId, $requesterId);
        try {
            $userArray = [];
            if (!$stmt->execute()) {
                $stmt->close();
                //TODO: fix me someday plz
                echo "THERE WAS A MINOR ERROR";
                return $userArray;
            }
            $results = $stmt->get_result();
            while ($row = $results->fetch_assoc()) {
                $user = new User();
                $firstName = $row['first_name'];
                $lastName = $row['last_name'];
                $id = $row['user_id'];
                $screenName = $row['screen_name'];
                $address = $row['address'];
                $province = $row['province'];
                $postalCode = $row['postal_code'];
                $contactNumber = $row['contact_number'];
                if ($contactNumber == null) {
                    $contactNumber = "555-555-1525";
                }
                $email = $row['email'];
                $url = $row['url'];
                $desc = $row['description'];
                $location = $row['location'];
                $dateCreatedString = $row['date_created'];
                $profilePic = $row['profile_pic'];

                /* ADD THE ONES I LEFT OUT WHEN THEY BECOME REQUIRED */
                $user->setId($id);
                $user->setFirstName($firstName);
                $user->setLastName($lastName);
                $user->setScreenName($screenName);
                $user->setAddress($address);
                $user->setProvince($province);
                $user->setPostalCode($postalCode);
                /* $user->setPhone($contactNumber); */
                /* $user->setEmail($email); */
                $user->setUrl($url);
                $user->setDescription($desc);
                /* $user->setLocation($location); */
                $user->setDateCreated(new DateTimeImmutable($dateCreatedString));
                $user->setProfilePic($profilePic);
                $userArray[] = $user;
            }
            $stmt->close();
            return $userArray;
        } catch (\Throwable $th) {
            $stmt->close();
            //TODO: fix me someday plz
            echo "THERE WAS A HUGE ERROR";
            echo $th;
            return [];
        }
    }
    function ValidateAccount(string $name, string $unhashedPass): bool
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
    function PassUserToSession(User $goodUser): void
    {
        $_SESSION["SESS_USER"] = $goodUser;
    }
}
