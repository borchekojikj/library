<?php

class Book
{
    private const COLUMNS = 'book.id, book.title, book.publication_year, book.number_of_pages, book.photo, book.summary, book.author_id, book.category_id,
        author.firstname, author.lastname, author.biography, category.title AS category,
        CASE WHEN author.deleted = 0 AND category.deleted = 0 THEN 0 ELSE 1 END AS hidden
        FROM book JOIN author ON book.author_id = author.id JOIN category ON book.category_id = category.id';

    /** Readers see a book while its author and category are there. Admins see all of them. */
    public static function fetchBooks(PDO $connObj, bool $withHidden = false): array
    {
        $where = $withHidden ? '' : ' WHERE author.deleted = 0 AND category.deleted = 0';

        return $connObj->query('SELECT ' . self::COLUMNS . $where . ' ORDER BY book.id')->fetchAll();
    }

    public static function fetchBookWithId(int $bookId, PDO $connObj): ?array
    {
        $statement = $connObj->prepare('SELECT ' . self::COLUMNS . ' WHERE book.id = :id');
        $statement->execute(['id' => $bookId]);

        return $statement->fetch() ?: null;
    }

    public static function addBookToDatabase(array $data, PDO $connObj): int
    {
        $connObj->prepare('INSERT INTO book (title, publication_year, number_of_pages, photo, summary, author_id, category_id)
            VALUES (:title, :publication_year, :number_of_pages, :photo, :summary, :author_id, :category_id)')->execute($data);

        return (int) $connObj->lastInsertId();
    }

    public static function editBook(int $bookId, array $data, PDO $connObj): void
    {
        $connObj->prepare('UPDATE book SET title = :title, publication_year = :publication_year, number_of_pages = :number_of_pages,
            photo = :photo, summary = :summary, author_id = :author_id, category_id = :category_id WHERE id = :id')->execute($data + ['id' => $bookId]);
    }

    /** Its notes and comments go with it, the database sees to that. */
    public static function deleteBook(int $bookId, PDO $connObj): void
    {
        $connObj->prepare('DELETE FROM book WHERE id = :id')->execute(['id' => $bookId]);
    }

    /**
     * Checks what came from the form.
     *
     * @return array{0: array<string, mixed>, 1: array<string, string>} the data for the database, and what is wrong
     */
    public static function check(array $authors, array $categories): array
    {
        $errors = [];
        $data = [
            'title' => input('title'),
            'publication_year' => input('publication_year'),
            'number_of_pages' => input('number_of_pages'),
            'photo' => input('photo'),
            'summary' => input('summary'),
            'author_id' => input('author_id'),
            'category_id' => input('category_id'),
        ];

        if ($data['title'] === '' || mb_strlen($data['title']) > 255) {
            $errors['title'] = $data['title'] === '' ? 'Write a title.' : 'Use at most 255 characters.';
        }
        $day = DateTime::createFromFormat('!Y-m-d', $data['publication_year']);
        if (!$day || $day->format('Y-m-d') !== $data['publication_year']) {
            $errors['publication_year'] = 'Choose a date.';
        } elseif ($day > new DateTime('today')) {
            $errors['publication_year'] = 'This day is in the future.';
        }
        if (!ctype_digit($data['number_of_pages']) || (int) $data['number_of_pages'] < 1 || (int) $data['number_of_pages'] > 100000) {
            $errors['number_of_pages'] = 'Write a number from 1.';
        }
        if ($data['summary'] === '' || mb_strlen($data['summary']) > 500) {
            $errors['summary'] = $data['summary'] === '' ? 'Write what the book is about.' : 'Use at most 500 characters. These are ' . mb_strlen($data['summary']) . '.';
        }
        if (!in_array($data['author_id'], array_map('strval', array_column($authors, 'id')), true)) {
            $errors['author_id'] = 'Choose an author.';
        }
        if (!in_array($data['category_id'], array_map('strval', array_column($categories, 'id')), true)) {
            $errors['category_id'] = 'Choose a category.';
        }
        if ($data['photo'] !== '' && (!preg_match('#^https?://#i', $data['photo']) || !filter_var($data['photo'], FILTER_VALIDATE_URL) || strlen($data['photo']) > 255)) {
            $errors['photo'] = 'Use a full address that starts with https://, or leave it empty.';
        }
        // Without a picture the book gets one of our own covers.
        $cover = input('cover');
        if ($data['photo'] === '') {
            $data['photo'] = 'cover:' . (isset(covers()[$cover]) ? $cover : 'pink');
        }

        return [$data, $errors];
    }
}
