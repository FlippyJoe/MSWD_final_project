<?php

// Namespace -> be identical with the folder structure
namespace com\icemalta\kahuna\model;


//Import necessary classes
use \PDO;
use \JsonSerializable;
use com\icemalta\kahuna\model\DBConnect;

class User implements JsonSerializable
{
    private static $db; // db connection
    private int $id = 0; // user id in db, by default 0 which will be overriden once user is in the database -> AUTO_INCREMENT in SQL
    private string $email; // email address => username
    private string $password;
    private string $accessLevel = 'client'; // default client, there will be admin in the future
    private bool $isHashed; // tracks whether the password is already hashed


     // Constructor

    public function __construct(string $email, string $password, ?string $accessLevel = 'client', ?int $id = 0, bool $isHashed = false)
    {
        $this->email = $email;
        $this->password = $password;
        $this->accessLevel = $accessLevel;
        $this->id = $id;
        $this->isHashed = $isHashed;

        self::$db = DBConnect::getInstance()->getConnection();
    }

    // Implement jsonSerialize

    public function jsonSerialize(): array
    {
        return [
            'id' => $this-> id,
            'email'=> $this-> email,
            'accessLevel'=> $this-> accessLevel
        ];
    }

    /* Registering a user account, or updating it. To update a profile, the user needs to be logged in */

    public static function save(User $user): User
    {
        // Protect password
        $hashed = password_hash($user->password, algo: PASSWORD_DEFAULT);

        // Update object to ensure hashed pwd is stored, but hash only if pwd wasn't hashed earlier
        if(!$user->isHashed)
            {
                $hashed = password_hash($user->password, PASSWORD_DEFAULT);
                $user->setPassword($hashed);
                $user->isHashed = true;
            }
        

        if($user->getId() === 0){
            // New user
            $sql = 'INSERT INTO Users(email, password, accessLevel) VALUES (:email, :password, :accessLevel)';
            $sth = self::$db->prepare($sql);

        } else {
            // Updating existing user
            $sql = 'UPDATE Users SET email = :email, password = :password, accessLevel = :accessLevel WHERE id = :id';
            $sth = self::$db->prepare($sql);
            $sth->bindValue('id', $user->getId());
        }
        $sth->bindValue('email', $user->getEmail());
        $sth->bindValue('password', $user->getPassword()); // hashed already see above
        $sth->bindValue('accessLevel', $user->getAccessLevel());
        $sth->execute();

        // Check if the user was already registered
        if($sth->rowCount() > 0 && $user->getId() === 0) // It's a new user
            {
                $user->setId(id: self::$db->lastInsertId());  // Provide id generated in db (AUTO_INCREMENT)
            }
            return $user;
    }

    /* 
    Authenticate user -> needed for operations: 
        - Log out
        - Add product (if user is admin)
        - Register product (both admin, and user level can do it)
        - View registered product(s) (both admin, and user level can do it)
    */
        public static function authenticate(User $user): ?User
        {
            $sql ='SELECT * FROM Users WHERE email = :email'; // Search for email address in db
            $sth = self::$db->prepare($sql);
            $sth->bindValue('email', $user->getEmail());
            $sth->execute();

            $result = $sth->fetch(PDO::FETCH_OBJ); // result variable will be a data object 

            if($result && password_verify($user->password, hash: $result->password)){ // password_verify -> compare hashed pwd to pwd given by user
                // Succesful login
                return new User(
                    $result->email,
                    $result->password,
                    $result->accessLevel,
                    $result->id,
                    true // password is already hashed
                );
            }
            return null; // Alternatively login failed
        }

        // Delete a user account wasn't required for the project

        /* A separate load function is necessary, that will enable us to load the user data. 
        It's like a look up function that searches for users by their id without password verification.
        */

        public static function loadUser(int $id): ?User
        {
            self::$db = DBConnect::getInstance()->getConnection();
            $sql = 'SELECT id, email, password, accessLevel FROM Users WHERE id = :id';
            $sth = self::$db->prepare($sql);
            $sth->bindValue(':id', $id);
            $sth->execute();

            $result = $sth->fetch(PDO::FETCH_ASSOC);

            // If user not found
            if(!$result){
                return null;
            }

            // If user found
            return new User(
                $result['email'],
                $result['password'],
                $result['accessLevel'],
                $result['id'],
                true // password is hashed already
            );
        }


        

    // Getters & setters
     public function getId(): int
    {
        return $this->id;
    }

    public function setId(int $id): self
    {
        $this->id = $id;
        return $this;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): self
    {
        $this->email = $email;
        return $this;
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $password): self
    {
        $this->password = $password;
        return $this;
    }

    public function getAccessLevel(): string
    {
        return $this->accessLevel;
    }

    public function setAccessLevel(string $accessLevel): self
    {
        $this->accessLevel = $accessLevel;
        return $this;
    }

   
}