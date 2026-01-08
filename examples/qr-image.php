<?php

require_once __DIR__ . '/../vendor/autoload.php';

use VietnamQRPay\QRPay;
use VietnamQRPay\Constants\BankKey;
use VietnamQRPay\Constants\Banks;

echo "=== QR Code Image Generation Example ===\n\n";

// Create VietQR
$bank = Banks::getBanksObject()[BankKey::ACB];
$qr = QRPay::initVietQR([
    'bankBin' => $bank->bin,
    'bankNumber' => '11226881',
    'amount' => '384000',
    'purpose' => 'Chuyen tien ',
]);

echo "QR Content: " . $qr->build() . "\n\n";

// Example 1: Generate base64 image (for web display)
echo "1. Base64 Image (for <img> tag):\n";
$base64 = $qr->toImage(['format' => 'base64', 'size' => 300]);
echo substr($base64, 0, 100) . "...\n";
echo "Usage: <img src=\"{$base64}\" />\n\n";

// Example 2: Generate PNG binary (for API response)
echo "2. PNG Binary:\n";
$png = $qr->toImage(['format' => 'png', 'size' => 400]);
echo "Size: " . strlen($png) . " bytes\n";
echo "Usage: header('Content-Type: image/png'); echo \$png;\n\n";

// Example 3: Generate SVG (vector, scalable)
echo "3. SVG Image:\n";
$svg = $qr->toImage(['format' => 'svg', 'size' => 300]);
echo substr($svg, 0, 150) . "...\n";
echo "Usage: header('Content-Type: image/svg+xml'); echo \$svg;\n\n";

// Example 4: Save to file
echo "4. Save to file:\n";
$filepath = __DIR__ . '/qr-code.png';
$success = $qr->saveImage($filepath, ['format' => 'png', 'size' => 500]);
if ($success) {
    echo "✓ Saved to: {$filepath}\n";
    echo "File size: " . filesize($filepath) . " bytes\n";
} else {
    echo "✗ Failed to save image\n";
}

echo "\n=== Size Options ===\n\n";
$sizes = [200, 300, 400, 500];
foreach ($sizes as $size) {
    $img = $qr->toImage(['format' => 'png', 'size' => $size]);
    echo "Size {$size}px: " . strlen($img) . " bytes\n";
}

echo "\n=== Complete! ===\n";
