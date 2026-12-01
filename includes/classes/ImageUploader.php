<?php
declare(strict_types=1);

/**
 * Saves the photo of a book that the librarian chose in the book form.
 *
 * A file sent by a browser is never trusted: the real type of the image is
 * checked, the size is limited and the file gets a new name that we choose
 * ourselves: "book" + the next number, like the other covers (book21.png,
 * book22.jpg, ...). So nobody can upload a ".php" file.
 */
class ImageUploader
{
    /** Folder (inside the project) where the photos are saved: the folder of the other covers. */
    public const UPLOAD_DIR = 'assets/images/';

    /** Largest photo accepted, in bytes (2 MB). */
    public const MAX_BYTES = 2097152;

    /** Accepted image types and the file extension we give to each. */
    private const TYPES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

     /**
     * Checks the uploaded photo and saves it in the upload folder.
     *
     * @param array $file One entry of $_FILES (for example $_FILES['image']).
     * @return string|null Path to store in the database (for example
     *                     "assets/images/book21.jpg"), or null if the librarian
     *                     did not choose any file.
     * @throws InvalidArgumentException With a message for the user when the file is not accepted.
     */

    public static function save(array $file): ?string
    {
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;

        if ($error === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            throw new InvalidArgumentException('The photo is too large (maximum 2 MB).');
        }

        if ($error !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('The photo could not be uploaded. Please try again.');
        }

        if ((int)$file['size'] > self::MAX_BYTES) {
            throw new InvalidArgumentException('The photo is too large (maximum 2 MB).');
        }

        // Look inside the file: only a real JPG, PNG or WEBP image passes
        $info = @getimagesize($file['tmp_name']);
        $mime = is_array($info) ? (string)$info['mime'] : '';

        if (!isset(self::TYPES[$mime])) {
            throw new InvalidArgumentException('The photo must be a JPG, PNG or WEBP image.');
        }

        $folder = dirname(__DIR__, 2) . '/' . self::UPLOAD_DIR;

        if (!is_dir($folder) && !mkdir($folder, 0755, true)) {
            throw new InvalidArgumentException('The photo could not be saved on the server.');
        }

        // New name: "book" + the next number; the extension comes from our list, not from the user
        $name = 'book' .self::nextNumber($folder).'.'.self::TYPES[$mime];

        if (!move_uploaded_file($file['tmp_name'], $folder . $name)) {
            throw new InvalidArgumentException('The photo could not be saved on the server.');
        }

        return self::UPLOAD_DIR . $name;
    }

    /**
     * Finds the next free cover number: one more than the biggest number used
     * by the files "book1.png", "book2.png", ... that are already in the folder.
     *
     * @param string $folder Folder with the cover images.
     * @return int Next number (21 when the folder has book1 ... book20).
     */
    private static function nextNumber(string $folder): int {
        $biggest = 0 ;
        foreach (scandir($folder) as $file) {
            if (preg_match('/^book(\d+)\.(jpg|png|webp)$/', $file, $matches)) {
                $biggest = max($biggest, (int)$matches[1]);
            }
        }
        return $biggest + 1;
    }
}
