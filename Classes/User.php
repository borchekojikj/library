<?php

class User
{
    public static function exists(string $username, PDO $connObj): bool
    {
        return self::fetch($username, $connObj) !== null;
    }

    /** Returns the id of the new reader. */
    public static function saveUserToDatabase(string $username, string $password, PDO $connObj): int
    {
        $connObj->prepare('INSERT INTO users (username, password, role) VALUES (:username, :password, 0)')
            ->execute(['username' => $username, 'password' => password_hash($password, PASSWORD_DEFAULT)]);

        return (int) $connObj->lastInsertId();
    }

    /** The user, if the password is right. */
    public static function authenticate(string $username, string $password, PDO $connObj): ?array
    {
        $user = self::fetch($username, $connObj);
        // Checking something in any case takes the same time, so nobody can find out which names exist.
        $hash = $user['password'] ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';

        return password_verify($password, $hash) && $user ? $user : null;
    }

    /** Starts the visit of this person, in a fresh session. */
    public static function logIn(int $id, string $username, bool $admin): void
    {
        session_regenerate_id(true);
        $_SESSION = ['userId' => $id, 'username' => $username, 'status' => $admin ? 'admin' : 'user'];
    }

    private static function fetch(string $username, PDO $connObj): ?array
    {
        $statement = $connObj->prepare('SELECT * FROM users WHERE LOWER(username) = LOWER(:username)');
        $statement->execute(['username' => $username]);

        return $statement->fetch() ?: null;
    }
}
