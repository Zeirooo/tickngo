<?php
/**
 * Tick'n Go - AES-256 Encryption Helper
 * For encrypting sensitive data (NIK, phone_number)
 */

class Encryption {
    private string $key;
    private string $iv;
    private string $cipher = 'AES-256-CBC';

    public function __construct() {
        $secretKey = defined('SECRET_KEY') ? constant('SECRET_KEY') : (getenv('SECRET_KEY') ?: '');
        $secretIv  = defined('SECRET_IV')  ? constant('SECRET_IV')  : (getenv('SECRET_IV')  ?: '');

        if ($secretKey === '' || $secretIv === '') {
            throw new \RuntimeException("Missing SECRET_KEY/SECRET_IV (define constants or set environment variables).");
        }

        // Ensure key is 32 bytes for AES-256
        $this->key = substr(hash('sha256', $secretKey, true), 0, 32);
        // Ensure IV is 16 bytes
        $this->iv = substr(hash('sha256', $secretIv, true), 0, 16);
    }

    /**
     * Encrypt data using AES-256-CBC
     */
    public function encrypt(string $data): string {
        $encrypted = openssl_encrypt($data, $this->cipher, $this->key, OPENSSL_RAW_DATA, $this->iv);
        if ($encrypted === false) {
            throw new \RuntimeException('Encryption failed.');
        }
        return base64_encode($encrypted);
    }

    /**
     * Decrypt data using AES-256-CBC
     */
    public function decrypt(string $encryptedData): string {
        $decoded = base64_decode($encryptedData, true);
        if ($decoded === false) {
            throw new \RuntimeException('Invalid base64 encrypted data.');
        }

        $decrypted = openssl_decrypt($decoded, $this->cipher, $this->key, OPENSSL_RAW_DATA, $this->iv);
        if ($decrypted === false) {
            throw new \RuntimeException('Decryption failed.');
        }
        return $decrypted;
    }

    /**
     * Validate NIK format (16 digits)
     */
    public static function validateNIK(string $nik): bool {
        return preg_match('/^\d{16}$/', $nik) === 1;
    }

    /**
     * Validate phone number format
     */
    public static function validatePhone(string $phone): bool {
        // Remove non-digits
        $cleaned = preg_replace('/\D/', '', $phone);
        // Indonesian phone numbers: 10-13 digits
        return strlen($cleaned) >= 10 && strlen($cleaned) <= 15;
    }
}