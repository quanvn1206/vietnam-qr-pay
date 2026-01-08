<?php

require_once __DIR__ . '/../vendor/autoload.php';

use VietnamQRPay\QRPay;
use VietnamQRPay\Constants\VietQRService;
use VietnamQRPay\Constants\BankKey;
use VietnamQRPay\Constants\Banks;
use VietnamQRPay\Constants\VietQRStatus;

echo "=== VietQR Example ===\n\n";

// Example 1: Get bank info from constants
$vietinBank = Banks::getBanksObject()[BankKey::VIETINBANK];
echo "Bank: {$vietinBank->shortName}\n";
echo "BIN: {$vietinBank->bin}\n";
echo "Swift Code: {$vietinBank->swiftCode}\n\n";

// Example 2: Create VietQR with amount
$qr1 = QRPay::initVietQR([
    'bankBin' => $vietinBank->bin,     // '970415' - VietinBank
    'bankNumber' => '1234567890',
    'amount' => '50000',
    'purpose' => 'Thanh toan don hang ABC',
    'service' => VietQRService::BY_ACCOUNT_NUMBER
]);

$qrContent1 = $qr1->build();
echo "VietQR with amount:\n";
echo $qrContent1 . "\n\n";

// Example 3: Create VietQR without amount (dynamic amount)
$mbBank = Banks::getBanksObject()[BankKey::MBBANK];
$qr2 = QRPay::initVietQR([
    'bankBin' => $mbBank->bin,         // '970422' - MB Bank
    'bankNumber' => '0987654321',
]);

$qrContent2 = $qr2->build();
echo "VietQR without amount:\n";
echo $qrContent2 . "\n\n";

// Example 4: Parse QR code
echo "=== Parse QR Example ===\n\n";
$parsedQR = new QRPay($qrContent1);

if ($parsedQR->isValid) {
    echo "✓ QR is valid!\n";
    echo "Provider: " . $parsedQR->provider->name . "\n";
    echo "Bank BIN: " . $parsedQR->consumer->bankBin . "\n";
    echo "Bank Number: " . $parsedQR->consumer->bankNumber . "\n";
    echo "Amount: " . ($parsedQR->amount ?? 'Not specified') . "\n";
    echo "Currency: " . $parsedQR->currency . " (VND)\n";
    echo "Purpose: " . ($parsedQR->additionalData->purpose ?? 'N/A') . "\n";
} else {
    echo "✗ QR is invalid!\n";
}

echo "\n=== VNPAY-QR Example ===\n\n";

// Example 5: Create VNPAY-QR
$vnpayQR = QRPay::initVNPayQR([
    'merchantId' => '0123456789',
    'merchantName' => 'CONG TY ABC',
    'store' => 'CH001',
    'terminal' => 'POS01',
    'amount' => '100000',
    'purpose' => 'Thanh toan hoa don',
    'billNumber' => 'BILL2024001',
    'mobileNumber' => '0987654321',
]);

$vnpayContent = $vnpayQR->build();
echo "VNPAY-QR content:\n";
echo $vnpayContent . "\n\n";

// Parse VNPAY-QR
$parsedVNPay = new QRPay($vnpayContent);
if ($parsedVNPay->isValid) {
    echo "✓ VNPAY-QR is valid!\n";
    echo "Provider: " . $parsedVNPay->provider->name . "\n";
    echo "Merchant ID: " . $parsedVNPay->merchant->id . "\n";
    echo "Merchant Name: " . $parsedVNPay->merchant->name . "\n";
    echo "Amount: " . ($parsedVNPay->amount ?? 'Not specified') . "\n";
    echo "Store: " . ($parsedVNPay->additionalData->store ?? 'N/A') . "\n";
    echo "Terminal: " . ($parsedVNPay->additionalData->terminal ?? 'N/A') . "\n";
    echo "Bill Number: " . ($parsedVNPay->additionalData->billNumber ?? 'N/A') . "\n";
}

echo "\n=== List All Banks Example ===\n\n";

// Example 6: List all banks supporting VietQR transfer
$allBanks = Banks::getBanks();
$vietQRBanks = array_filter($allBanks, function($bank) {
    return $bank->vietQRStatus === VietQRStatus::TRANSFER_SUPPORTED;
});

echo "Total VietQR supported banks: " . count($vietQRBanks) . "\n";
echo "\nFirst 5 banks:\n";
$count = 0;
foreach ($vietQRBanks as $bank) {
    if ($count++ >= 5) break;
    echo "- {$bank->shortName} (BIN: {$bank->bin})\n";
}
