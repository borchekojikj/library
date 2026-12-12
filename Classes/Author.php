<?php

class Author
{
    public static function fetchAuthors(PDO $connObj): array
    {
        return $connObj->query('SELECT author.*, (SELECT COUNT(*) FROM book WHERE book.author_id = author.id) AS books
            FROM author WHERE deleted = 0 ORDER BY lastname, firstname')->fetchAll();
    }

    public static function fetchAuthorWithId(int $authorId, PDO $connObj): ?array
    {
        $statement = $connObj->prepare('SELECT * FROM author WHERE id = :id');
        $statement->execute(['id' => $authorId]);

        return $statement->fetch() ?: null;
    }

    public static function addAuthorToDatabase(array $data, PDO $connObj): void
    {
        $connObj->prepare('INSERT INTO author (firstname, lastname, biography, deleted) VALUES (:firstname, :lastname, :biography, 0)')->execute($data);
    }

    public static function editAuthor(int $authorId, array $data, PDO $connObj): void
    {
        $connObj->prepare('UPDATE author SET firstname = :firstname, lastname = :lastname, biography = :biography WHERE id = :id')->execute($data + ['id' => $authorId]);
    }

    /** The author stays in the database, and the books are hidden from readers. */
    public static function deleteAuthor(int $authorId, PDO $connObj): void
    {
        $connObj->prepare('UPDATE author SET deleted = 1 WHERE id = :id')->execute(['id' => $authorId]);
    }

    /** @return array{0: array<string, string>, 1: array<string, string>} the data, and what is wrong */
    public static function check(): array
    {
        $errors = [];
        $data = ['firstname' => input('firstname'), 'lastname' => input('lastname'), 'biography' => input('biography')];

        foreach (['firstname' => 'first', 'lastname' => 'last'] as $name => $word) {
            if (mb_strlen($data[$name]) < 2 || mb_strlen($data[$name]) > 255) {
                $errors[$name] = "Write a $word name with at least 2 letters.";
            }
        }
        $length = mb_strlen($data['biography']);
        if ($length < 20 || $length > 255) {
            $errors['biography'] = "Use 20 to 255 characters. These are $length.";
        }

        return [$data, $errors];
    }
}
