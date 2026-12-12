<?php

/**
 * Notes are private. Every question to the database names the reader, so nobody gets to the notes of someone else.
 */
class Note
{
    public static function addNoteToDatabase(int $bookId, int $userId, string $text, PDO $connObj): void
    {
        $connObj->prepare('INSERT INTO notes (note, user_id, book_id) VALUES (:note, :user_id, :book_id)')
            ->execute(['note' => $text, 'user_id' => $userId, 'book_id' => $bookId]);
    }

    public static function fetchUserNotes(int $bookId, int $userId, PDO $connObj): array
    {
        $statement = $connObj->prepare('SELECT * FROM notes WHERE book_id = :book_id AND user_id = :user_id ORDER BY id');
        $statement->execute(['book_id' => $bookId, 'user_id' => $userId]);

        return $statement->fetchAll();
    }

    /** One note, if it belongs to this reader. */
    public static function fetchNote(int $noteId, int $userId, PDO $connObj): ?array
    {
        $statement = $connObj->prepare('SELECT * FROM notes WHERE id = :id AND user_id = :user_id');
        $statement->execute(['id' => $noteId, 'user_id' => $userId]);

        return $statement->fetch() ?: null;
    }

    /** @return array<int, int> how many notes this reader has, by book */
    public static function countByBook(int $userId, PDO $connObj): array
    {
        $statement = $connObj->prepare('SELECT book_id, COUNT(*) FROM notes WHERE user_id = :user_id GROUP BY book_id');
        $statement->execute(['user_id' => $userId]);

        return $statement->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    /** The book this reader wrote in last. */
    public static function lastBookId(int $userId, PDO $connObj): ?int
    {
        $statement = $connObj->prepare('SELECT book_id FROM notes WHERE user_id = :user_id ORDER BY id DESC LIMIT 1');
        $statement->execute(['user_id' => $userId]);
        $id = $statement->fetchColumn();

        return $id === false ? null : (int) $id;
    }

    public static function editNote(int $noteId, int $userId, string $text, PDO $connObj): void
    {
        $connObj->prepare('UPDATE notes SET note = :note WHERE id = :id AND user_id = :user_id')->execute(['note' => $text, 'id' => $noteId, 'user_id' => $userId]);
    }

    public static function deleteNoteById(int $noteId, int $userId, PDO $connObj): void
    {
        $connObj->prepare('DELETE FROM notes WHERE id = :id AND user_id = :user_id')->execute(['id' => $noteId, 'user_id' => $userId]);
    }

    /** What is wrong with a note or comment, if anything. */
    public static function checkText(string $text): ?string
    {
        return $text === '' ? 'Write something first.' : (mb_strlen($text) > 255 ? 'Use at most 255 characters. These are ' . mb_strlen($text) . '.' : null);
    }
}
