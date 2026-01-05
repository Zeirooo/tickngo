<?php
/**
 * Tick'n Go - File Upload Handler
 * Securely handles file uploads with validation
 */

class FileUpload {
    const MAX_FILE_SIZE = 5 * 1024 * 1024; // 5MB
    const ALLOWED_TYPES = [
        'application/pdf',
        'image/jpeg',
        'image/jpg',
        'image/png'
    ];

    /**
     * Upload a file securely
     * @param array $file $_FILES array element
     * @param string $destination Destination directory (e.g., 'eo_documents', 'event_documents')
     * @return string|false Returns file path on success, false on failure
     */
    public static function upload(array $file, string $destination): string|false {
        // Check if file was uploaded
        if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return false;
        }

        // Validate file size
        if ($file['size'] > self::MAX_FILE_SIZE) {
            throw new Exception('File size exceeds 5MB limit');
        }

        // Validate file type
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mimeType, self::ALLOWED_TYPES)) {
            throw new Exception('Invalid file type. Only PDF, JPG, and PNG allowed');
        }

        // Get file extension
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, ['pdf', 'jpg', 'jpeg', 'png'])) {
            throw new Exception('Invalid file extension');
        }

        // Generate secure random filename
        $randomName = bin2hex(random_bytes(16)) . '_' . time() . '.' . $extension;
        
        // Create destination directory if it doesn't exist
        $uploadDir = __DIR__ . '/../storage/' . $destination;
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $filePath = $uploadDir . '/' . $randomName;
        
        // Move uploaded file
        if (move_uploaded_file($file['tmp_name'], $filePath)) {
            // Return relative path for database storage
            return '/storage/' . $destination . '/' . $randomName;
        }

        return false;
    }

    /**
     * Delete a file
     * @param string $filePath Relative file path
     * @return bool
     */
    public static function delete(string $filePath): bool {
        if (empty($filePath)) {
            return false;
        }

        $fullPath = __DIR__ . '/../' . ltrim($filePath, '/');
        
        if (file_exists($fullPath)) {
            return unlink($fullPath);
        }

        return false;
    }

    /**
     * Validate file from $_FILES
     * @param array $file $_FILES element
     * @return bool
     */
    public static function validate(array $file): bool {
        try {
            if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
                return false;
            }

            if ($file['size'] > self::MAX_FILE_SIZE) {
                return false;
            }

            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);

            return in_array($mimeType, self::ALLOWED_TYPES);
        } catch (Exception $e) {
            return false;
        }
    }
}
