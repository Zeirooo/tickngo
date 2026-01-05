<?php
/**
 * Tick'n Go - QR Code Generator
 * Generates unique tokens and QR code images
 */

class QRGenerator {
    private string $storagePath;
    private string $appUrl;

    public function __construct(?string $appUrl = null) {
        $this->storagePath = __DIR__ . '/../storage/qr/';
        if (!is_dir($this->storagePath)) {
            mkdir($this->storagePath, 0755, true);
        }

        $this->appUrl = rtrim($this->resolveAppUrl($appUrl), '/');
    }

    private function resolveAppUrl(?string $appUrl = null): string {
        if (is_string($appUrl) && $appUrl !== '') {
            return $appUrl;
        }

        if (defined('APP_URL')) {
            $val = constant('APP_URL');
            if (is_string($val) && $val !== '') {
                return $val;
            }
        }

        $env = getenv('APP_URL');
        if (is_string($env) && $env !== '') {
            return $env;
        }

        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? ($_SERVER['SERVER_NAME'] ?? 'localhost');
        return $scheme . '://' . $host;
    }

    /**
     * Generate unique QR token
     */
    public function generateToken(): string {
        $timestamp = time();
        $random = bin2hex(random_bytes(16));
        $token = strtoupper(substr(hash('sha256', $timestamp . $random), 0, 32));
        return 'TNG-' . $token;
    }

    /**
     * Generate QR code image for a token
     * Uses Google Charts API for simplicity (can be replaced with local library)
     */
    public function generateQRImage(string $token, string $orderId): string {
        $filename = $orderId . '.png';
        $filepath = $this->storagePath . $filename;

        $content = $this->appUrl . '/api/qr/validate/' . urlencode($token);
        $qrUrl = 'https://chart.googleapis.com/chart?cht=qr&chs=300x300&chl=' . urlencode($content) . '&choe=UTF-8';

        // NEW: timeout so confirmPayment can’t hang forever (then fallback to GD)
        $ctx = stream_context_create([
            'http' => ['timeout' => 5],
            'ssl'  => ['timeout' => 5],
        ]);

        $qrImage = @file_get_contents($qrUrl, false, $ctx);
        if ($qrImage !== false) {
            file_put_contents($filepath, $qrImage);
            return '/storage/qr/' . $filename;
        }

        // Fallback: generate simple QR using GD library
        return $this->generateSimpleQR($token, $orderId);
    }

    /**
     * Generate simple QR code using GD (fallback)
     */
    private function generateSimpleQR(string $token, string $orderId): string {
        $filename = $orderId . '.png';
        $filepath = $this->storagePath . $filename;
        
        // Create a simple placeholder image with token text
        $width = 300;
        $height = 300;
        $image = imagecreatetruecolor($width, $height);
        
        $white = imagecolorallocate($image, 255, 255, 255);
        $black = imagecolorallocate($image, 0, 0, 0);
        $purple = imagecolorallocate($image, 139, 92, 246);
        
        imagefill($image, 0, 0, $white);
        
        // Draw border
        imagerectangle($image, 0, 0, $width-1, $height-1, $purple);
        imagerectangle($image, 5, 5, $width-6, $height-6, $purple);
        
        // Draw QR pattern (simplified)
        $this->drawQRPattern($image, $black, $token);
        
        // Add token text at bottom
        $fontSize = 3;
        $textWidth = imagefontwidth($fontSize) * strlen($token);
        $x = ($width - $textWidth) / 2;
        imagestring($image, $fontSize, $x, $height - 25, $token, $black);
        
        imagepng($image, $filepath);
        imagedestroy($image);
        
        return '/storage/qr/' . $filename;
    }

    /**
     * Draw simplified QR-like pattern
     */
    private function drawQRPattern($image, $color, string $token): void {
        $hash = md5($token);
        $size = 10;
        $startX = 30;
        $startY = 30;
        
        // Draw position markers (corners)
        $this->drawPositionMarker($image, $color, 30, 30, 50);
        $this->drawPositionMarker($image, $color, 220, 30, 50);
        $this->drawPositionMarker($image, $color, 30, 220, 50);
        
        // Draw data pattern based on hash
        for ($i = 0; $i < 32; $i++) {
            $byte = hexdec($hash[$i]);
            $row = floor($i / 8);
            $col = $i % 8;
            $x = 90 + ($col * $size);
            $y = 90 + ($row * $size);
            
            if ($byte % 2 == 0) {
                imagefilledrectangle($image, $x, $y, $x + $size - 2, $y + $size - 2, $color);
            }
        }
    }

    /**
     * Draw QR position marker
     */
    private function drawPositionMarker($image, $color, int $x, int $y, int $size): void {
        // Outer square
        imagerectangle($image, $x, $y, $x + $size, $y + $size, $color);
        imagerectangle($image, $x + 2, $y + 2, $x + $size - 2, $y + $size - 2, $color);
        
        // Inner filled square
        $innerSize = $size / 3;
        $innerX = $x + ($size - $innerSize) / 2;
        $innerY = $y + ($size - $innerSize) / 2;
        imagefilledrectangle($image, $innerX, $innerY, $innerX + $innerSize, $innerY + $innerSize, $color);
    }

    /**
     * Get QR image path for an order
     */
    public function getQRPath(string $orderId): ?string {
        $filename = $orderId . '.png';
        $filepath = $this->storagePath . $filename;
        
        if (file_exists($filepath)) {
            return '/storage/qr/' . $filename;
        }
        
        return null;
    }

    /**
     * Delete QR image
     */
    public function deleteQR(string $orderId): bool {
        $filename = $orderId . '.png';
        $filepath = $this->storagePath . $filename;
        
        if (file_exists($filepath)) {
            return unlink($filepath);
        }
        
        return false;
    }
}