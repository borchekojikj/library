<?php

/**
 * A comment waits until an admin has read it. Readers have one per book.
 */
class Comment
{
    public const WAITING = 0;

    public const APPROVED = 1;

    public const DECLINED = 2;

    public static function addCommentToDatabase(int $bookId, int $userId, string $text, PDO $connObj): void
    {
        $connObj->prepare('INSERT INTO comment (comment_text, status, user_id, book_id, date) VALUES (:text, :status, :user_id, :book_id, :date)')
            ->execute(['text' => $text, 'status' => self::WAITING, 'user_id' => $userId, 'book_id' => $bookId, 'date' => date('Y-m-d')]);
    }

    public static function checkIfAuthorHasComment(int $bookId, int $userId, PDO $connObj): bool
    {
        $statement = $connObj->prepare('SELECT COUNT(*) FROM comment WHERE book_id = :book_id AND user_id = :user_id');
        $statement->execute(['book_id' => $bookId, 'user_id' => $userId]);

        return $statement->fetchColumn() > 0;
    }

    /** What this person may read: approved comments, and their own in any state. */
    public static function fetchCommentsForBook(int $bookId, ?int $userId, PDO $connObj): array
    {
        $statement = $connObj->prepare('SELECT comment.*, users.username FROM comment JOIN users ON comment.user_id = users.id
            WHERE book_id = :book_id AND (comment.status = 1 OR comment.user_id = :user_id) ORDER BY comment.date DESC, comment.id DESC');
        $statement->execute(['book_id' => $bookId, 'user_id' => $userId ?? 0]);

        return $statement->fetchAll();
    }

    public static function fetchComments(int $status, PDO $connObj): array
    {
        $statement = $connObj->prepare('SELECT comment.*, users.username, book.title FROM comment
            JOIN users ON comment.user_id = users.id JOIN book ON comment.book_id = book.id
            WHERE comment.status = :status ORDER BY comment.date DESC, comment.id DESC');
        $statement->execute(['status' => $status]);

        return $statement->fetchAll();
    }

    public static function countWaiting(PDO $connObj): int
    {
        return (int) $connObj->query('SELECT COUNT(*) FROM comment WHERE status = 0')->fetchColumn();
    }

    /** @return array<int, int> the state of this reader's comment, by book */
    public static function fetchCommentsForUser(int $userId, PDO $connObj): array
    {
        $statement = $connObj->prepare('SELECT book_id, status FROM comment WHERE user_id = :user_id');
        $statement->execute(['user_id' => $userId]);

        return $statement->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    public static function setStatus(int $commentId, int $status, PDO $connObj): void
    {
        $connObj->prepare('UPDATE comment SET status = :status WHERE id = :id')->execute(['status' => $status, 'id' => $commentId]);
    }

    /** Only the person who wrote it can delete it. Returns whether something was deleted. */
    public static function deleteComment(int $commentId, int $userId, PDO $connObj): bool
    {
        $statement = $connObj->prepare('DELETE FROM comment WHERE id = :id AND user_id = :user_id');
        $statement->execute(['id' => $commentId, 'user_id' => $userId]);

        return $statement->rowCount() > 0;
    }
}
