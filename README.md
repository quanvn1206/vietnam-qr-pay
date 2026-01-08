# Vietnam QR Pay - PHP Package

PHP package để encode/decode VietQR và VNPAY-QR. Đây là phiên bản PHP chuyển đổi từ package [vietnam-qr-pay](https://github.com/xuannghia/vietnam-qr-pay) (TypeScript) với **cấu trúc code giống hệt** để dễ maintain và đồng bộ.

## Cài đặt

```bash
composer require vietnam-qr-pay/laravel
```

## Sử dụng

### 1. Tạo VietQR

```php
use VietnamQRPay\QRPay;
use VietnamQRPay\Constants\VietQRService;
use VietnamQRPay\Constants\BankKey;
use VietnamQRPay\Constants\Banks;

// Lấy thông tin ngân hàng từ constants
$bank = Banks::getBanksObject()[BankKey::VIETINBANK];

// Tạo VietQR code
$qr = QRPay::initVietQR([
    'bankBin' => $bank->bin,           // '970415'
    'bankNumber' => '1234567890',      // Số tài khoản
    'amount' => '50000',               // Số tiền (optional)
    'purpose' => 'Thanh toan don hang', // Nội dung (optional)
    'service' => VietQRService::BY_ACCOUNT_NUMBER // Service type (optional)
]);

$qrContent = $qr->build();
echo $qrContent;
```

### 2. Tạo VNPAY-QR

```php
use VietnamQRPay\QRPay;

$qr = QRPay::initVNPayQR([
    'merchantId' => '0123456789',
    'merchantName' => 'MERCHANT NAME',
    'store' => 'Store 01',
    'terminal' => 'Terminal 01',
    'amount' => '100000',              // optional
    'purpose' => 'Payment for order',  // optional
    'billNumber' => 'BILL001',         // optional
    'mobileNumber' => '0987654321',    // optional
]);

$qrContent = $qr->build();
```

### 3. Parse QR Code

```php
use VietnamQRPay\QRPay;

$qrContent = '00020101021238570010A00000072701270006970415011501234567890208QRIBFTTA53037045405500005802VN62150811THANH TOAN6304A1B2';

$qr = new QRPay($qrContent);

if ($qr->isValid) {
    echo "Bank BIN: " . $qr->consumer->bankBin . "\n";
    echo "Bank Number: " . $qr->consumer->bankNumber . "\n";
    echo "Amount: " . $qr->amount . "\n";
    echo "Purpose: " . $qr->additionalData->purpose . "\n";
}
```

### 4. Sử dụng Banks Constants

```php
use VietnamQRPay\Constants\BankKey;
use VietnamQRPay\Constants\BankCode;
use VietnamQRPay\Constants\Banks;
use VietnamQRPay\Constants\VietQRStatus;

// Lấy thông tin 1 ngân hàng
$vietinBank = Banks::getBanksObject()[BankKey::VIETINBANK];
echo $vietinBank->name;      // 'Ngân hàng TMCP Công thương Việt Nam'
echo $vietinBank->shortName; // 'VietinBank'
echo $vietinBank->bin;       // '970415'
echo $vietinBank->code;      // 'CTG'
echo $vietinBank->swiftCode; // 'ICBVVNVX'

// Lấy danh sách tất cả ngân hàng
$allBanks = Banks::getBanks();

// Lọc ngân hàng hỗ trợ VietQR transfer
$vietQRBanks = array_filter($allBanks, function($bank) {
    return $bank->vietQRStatus === VietQRStatus::TRANSFER_SUPPORTED;
});

foreach ($vietQRBanks as $bank) {
    echo "{$bank->shortName} - {$bank->bin}\n";
}
```

### 5. Sử dụng trong Laravel

Package này không cần ServiceProvider hay Facade. Dùng trực tiếp như PHP thuần:

```php
// routes/web.php hoặc Controller
use VietnamQRPay\QRPay;
use VietnamQRPay\Constants\{BankKey, Banks};

Route::post('/generate-qr', function(Request $request) {
    $bank = Banks::getBanksObject()[BankKey::VIETINBANK];
    
    $qr = QRPay::initVietQR([
        'bankBin' => $bank->bin,
        'bankNumber' => $request->bank_number,
        'amount' => $request->amount,
    ]);
    
    return response()->json([
        'qr_content' => $qr->build()
    ]);
});
```

## API Reference

### QRPay Methods

#### `static initVietQR(array $options): QRPay`
Tạo VietQR code

**Options:**
- `bankBin` (required): Mã ngân hàng (6 số) - Lấy từ `Banks::getBanksObject()[BankKey::XXX]->bin`
- `bankNumber` (required): Số tài khoản hoặc số thẻ
- `amount` (optional): Số tiền
- `purpose` (optional): Nội dung chuyển khoản
- `service` (optional): Loại dịch vụ (mặc định: `VietQRService::BY_ACCOUNT_NUMBER`)

#### `static initVNPayQR(array $options): QRPay`
Tạo VNPAY-QR code

**Options:**
- `merchantId` (required): Mã merchant
- `merchantName` (required): Tên merchant
- `store` (required): Mã cửa hàng
- `terminal` (required): Mã terminal
- `amount` (optional): Số tiền
- `purpose` (optional): Mục đích giao dịch
- `billNumber` (optional): Số hóa đơn
- `mobileNumber` (optional): Số điện thoại
- `loyaltyNumber` (optional): Mã khách hàng thân thiết
- `reference` (optional): Mã tham chiếu
- `customerLabel` (optional): Mã khách hàng

#### `build(): string`
Build QR content string

#### `parse(string $content): void`
Parse QR content string

### Constants Classes

#### BankKey
Chứa tất cả bank keys (65 ngân hàng)
```php
BankKey::VIETINBANK    // 'vietinbank'
BankKey::VIETCOMBANK   // 'vietcombank'
BankKey::MBBANK        // 'mbbank'
// ... và 62 ngân hàng khác
```

#### BankCode
Chứa tất cả bank codes
```php
BankCode::VIETINBANK   // 'CTG'
BankCode::VIETCOMBANK  // 'VCB'
BankCode::MBBANK       // 'MBB'
```

#### Banks
Quản lý danh sách ngân hàng

**Methods:**
- `Banks::getBanksObject()`: Trả về array với key là BankKey
- `Banks::getBanks()`: Trả về array của tất cả banks

**Bank Object Properties:**
- `key`: BankKey
- `code`: BankCode
- `name`: Tên đầy đủ
- `shortName`: Tên viết tắt
- `bin`: Mã BIN (6 số)
- `vietQRStatus`: Trạng thái hỗ trợ VietQR (-1, 0, 1)
- `lookupSupported`: Hỗ trợ lookup hay không (0, 1)
- `swiftCode`: Mã SWIFT
- `keywords`: Từ khóa tìm kiếm

#### VietQRStatus
```php
VietQRStatus::NOT_SUPPORTED = -1       // Không hỗ trợ
VietQRStatus::RECEIVE_ONLY = 0         // Chỉ nhận
VietQRStatus::TRANSFER_SUPPORTED = 1   // Hỗ trợ chuyển tiền
```

#### BankApps
Danh sách mobile banking apps

```php
$apps = BankApps::getApps(); // Array of BankApp objects
// Mỗi BankApp có: bank, scheme, packageId, appStoreId, supportVietQR, supportVNPayQR
```

### Properties

- `$isValid`: QR code có hợp lệ hay không
- `$version`: Phiên bản QR
- `$initMethod`: Phương thức khởi tạo
- `$provider`: Thông tin provider
- `$consumer`: Thông tin người nhận (VietQR)
- `$merchant`: Thông tin merchant (VNPAY)
- `$amount`: Số tiền
- `$currency`: Loại tiền tệ (mặc định: 704 - VND)
- `$nation`: Quốc gia (mặc định: VN)
- `$additionalData`: Dữ liệu bổ sung

## Cấu trúc code - Giống hệt TypeScript

Package này giữ nguyên cấu trúc code của phiên bản TypeScript để dễ maintain:

```
php-laravel/
├── src/
│   ├── Constants/
│   │   ├── FieldID.php              ← constants/qr-pay.ts
│   │   ├── QRProvider.php           ← constants/qr-pay.ts
│   │   ├── QRProviderGUID.php       ← constants/qr-pay.ts
│   │   ├── ProviderFieldID.php      ← constants/qr-pay.ts
│   │   ├── VietQRService.php        ← constants/qr-pay.ts
│   │   ├── VietQRConsumerFieldID.php ← constants/qr-pay.ts
│   │   ├── AdditionalDataID.php     ← constants/qr-pay.ts
│   │   ├── BankKey.php              ← constants/bank-key.ts
│   │   ├── BankCode.php             ← constants/bank-code.ts
│   │   ├── BankApps.php             ← constants/bank-apps.ts
│   │   └── Banks.php                ← constants/banks.ts
│   ├── crc16.php                    ← crc16.ts
│   ├── utils.php                    ← utils.ts
│   ├── Provider.php                 ← Provider class
│   ├── Consumer.php                 ← Consumer class
│   ├── Merchant.php                 ← Merchant class
│   ├── AdditionalData.php           ← AdditionalData class
│   └── QRPay.php                    ← qr-pay.ts
├── examples/
│   ├── basic.php
│   └── LaravelController.php
├── composer.json
└── README.md
```

**So sánh TypeScript vs PHP:**

```typescript
// TypeScript
import { BankKey, Banks } from 'vietnam-qr-pay'
const bank = BanksObject[BankKey.VIETINBANK]
console.log(bank.bin) // '970415'
```

```php
// PHP - Giống hệt!
use VietnamQRPay\Constants\{BankKey, Banks};
$bank = Banks::getBanksObject()[BankKey::VIETINBANK];
echo $bank->bin; // '970415'
```

## License

MIT

## Credits

- Package TypeScript gốc: [vietnam-qr-pay](https://github.com/xuannghia/vietnam-qr-pay)
- CRC16 algorithm: [node-crc](https://github.com/alexgorbatchev/node-crc)
