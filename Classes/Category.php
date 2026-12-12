<?php

class Category
{
    public static function fetchCategories(PDO $connObj): array
    {
        return $connObj->query('SELECT category.*, (SELECT COUNT(*) FROM book WHERE book.category_id = category.id) AS books
            FROM category WHERE deleted = 0 ORDER BY title')->fetchAll();
    }

    public static function fetchCategorieWithId(int $categoryId, PDO $connObj): ?array
    {
        $statement = $connObj->prepare('SELECT * FROM category WHERE id = :id');
        $statement->execute(['id' => $categoryId]);

        return $statement->fetch() ?: null;
    }

    /** A category that was deleted earlier comes back, with its books. */
    public static function addCategoryToDatabase(string $title, PDO $connObj): void
    {
        $same = self::fetchCategorieWithTitle($title, $connObj);
        if ($same) {
            $connObj->prepare('UPDATE category SET title = :title, deleted = 0 WHERE id = :id')->execute(['title' => $title, 'id' => $same['id']]);
        } else {
            $connObj->prepare('INSERT INTO category (title, deleted) VALUES (:title, 0)')->execute(['title' => $title]);
        }
    }

    public static function editCategory(int $categoryId, string $title, PDO $connObj): void
    {
        $connObj->prepare('UPDATE category SET title = :title WHERE id = :id')->execute(['title' => $title, 'id' => $categoryId]);
    }

    /** The category stays in the database, and its books are hidden from readers. */
    public static function deleteCategory(int $categoryId, PDO $connObj): void
    {
        $connObj->prepare('UPDATE category SET deleted = 1 WHERE id = :id')->execute(['id' => $categoryId]);
    }

    /** What is wrong with a new title, if anything. $categoryId is the one being changed. */
    public static function check(string $title, ?int $categoryId, PDO $connObj): ?string
    {
        if (mb_strlen($title) < 3 || mb_strlen($title) > 50) {
            return 'Use 3 to 50 characters.';
        }
        $same = self::fetchCategorieWithTitle($title, $connObj);

        return $same && (int) $same['id'] !== $categoryId && !$same['deleted'] ? 'This category is there already.' : null;
    }

    private static function fetchCategorieWithTitle(string $title, PDO $connObj): ?array
    {
        $statement = $connObj->prepare('SELECT * FROM category WHERE LOWER(title) = LOWER(:title) ORDER BY deleted, id');
        $statement->execute(['title' => $title]);

        return $statement->fetch() ?: null;
    }
}
