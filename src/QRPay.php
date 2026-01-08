<?php

namespace VietnamQRPay;

use VietnamQRPay\Constants\FieldID;
use VietnamQRPay\Constants\QRProvider;
use VietnamQRPay\Constants\QRProviderGUID;
use VietnamQRPay\Constants\VietQRConsumerFieldID;
use VietnamQRPay\Constants\ProviderFieldID;
use VietnamQRPay\Constants\AdditionalDataID;
use VietnamQRPay\Constants\VietQRService;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class QRPay
{
    public $isValid = true;
    public $version = null;
    public $initMethod = null;
    public $provider;
    public $merchant;
    public $consumer;
    public $category = null;
    public $currency = null;
    public $amount = null;
    public $tipAndFeeType = null;
    public $tipAndFeeAmount = null;
    public $tipAndFeePercent = null;
    public $nation = null;
    public $city = null;
    public $zipCode = null;
    public $additionalData;
    public $crc = null;

    public $EVMCo = null;
    public $unreserved = null;

    public function __construct(?string $content = null)
    {
        $this->provider = new Provider();
        $this->consumer = new Consumer();
        $this->merchant = new Merchant();
        $this->additionalData = new AdditionalData();
        $this->parse($content ?? '');
    }

    public function parse(string $content): void
    {
        if (strlen($content) < 4) {
            $this->invalid();
            return;
        }
        
        // verify CRC
        $crcValid = self::verifyCRC($content);
        if (!$crcValid) {
            $this->invalid();
            return;
        }
        
        // parse content
        $this->parseRootContent($content);
    }

    public function build(): string
    {
        $version = self::genFieldData(FieldID::VERSION, $this->version ?? '01');
        $initMethod = self::genFieldData(FieldID::INIT_METHOD, $this->initMethod ?? '11');

        $guid = self::genFieldData(ProviderFieldID::GUID, $this->provider->guid);

        $providerDataContent = '';
        if ($this->provider->guid === QRProviderGUID::VIETQR) {
            $bankBin = self::genFieldData(VietQRConsumerFieldID::BANK_BIN, $this->consumer->bankBin);
            $bankNumber = self::genFieldData(VietQRConsumerFieldID::BANK_NUMBER, $this->consumer->bankNumber);
            $providerDataContent = $bankBin . $bankNumber;
        } elseif ($this->provider->guid === QRProviderGUID::VNPAY) {
            $providerDataContent = $this->merchant->id ?? '';
        } else {
            $providerDataContent = $this->provider->data ?? '';
        }
        
        $provider = self::genFieldData(ProviderFieldID::DATA, $providerDataContent);
        $service = self::genFieldData(ProviderFieldID::SERVICE, $this->provider->service);
        $providerData = self::genFieldData($this->provider->fieldId, $guid . $provider . $service);

        $category = self::genFieldData(FieldID::CATEGORY, $this->category);
        $currency = self::genFieldData(FieldID::CURRENCY, $this->currency ?? '704');
        $amountStr = self::genFieldData(FieldID::AMOUNT, $this->amount);
        $tipAndFeeType = self::genFieldData(FieldID::TIP_AND_FEE_TYPE, $this->tipAndFeeType);
        $tipAndFeeAmount = self::genFieldData(FieldID::TIP_AND_FEE_AMOUNT, $this->tipAndFeeAmount);
        $tipAndFeePercent = self::genFieldData(FieldID::TIP_AND_FEE_PERCENT, $this->tipAndFeePercent);
        $nation = self::genFieldData(FieldID::NATION, $this->nation ?? 'VN');
        $merchantName = self::genFieldData(FieldID::MERCHANT_NAME, $this->merchant->name);
        $city = self::genFieldData(FieldID::CITY, $this->city);
        $zipCode = self::genFieldData(FieldID::ZIP_CODE, $this->zipCode);

        $buildNumber = self::genFieldData(AdditionalDataID::BILL_NUMBER, $this->additionalData->billNumber);
        $mobileNumber = self::genFieldData(AdditionalDataID::MOBILE_NUMBER, $this->additionalData->mobileNumber);
        $storeLabel = self::genFieldData(AdditionalDataID::STORE_LABEL, $this->additionalData->store);
        $loyaltyNumber = self::genFieldData(AdditionalDataID::LOYALTY_NUMBER, $this->additionalData->loyaltyNumber);
        $reference = self::genFieldData(AdditionalDataID::REFERENCE_LABEL, $this->additionalData->reference);
        $customerLabel = self::genFieldData(AdditionalDataID::CUSTOMER_LABEL, $this->additionalData->customerLabel);
        $terminal = self::genFieldData(AdditionalDataID::TERMINAL_LABEL, $this->additionalData->terminal);
        $purpose = self::genFieldData(AdditionalDataID::PURPOSE_OF_TRANSACTION, $this->additionalData->purpose);
        $dataRequest = self::genFieldData(AdditionalDataID::ADDITIONAL_CONSUMER_DATA_REQUEST, $this->additionalData->dataRequest);

        $additionalDataContent = $buildNumber . $mobileNumber . $storeLabel . $loyaltyNumber . $reference . $customerLabel . $terminal . $purpose . $dataRequest;
        $additionalData = self::genFieldData(FieldID::ADDITIONAL_DATA, $additionalDataContent);

        $EVMCoContent = '';
        if ($this->EVMCo) {
            ksort($this->EVMCo);
            foreach ($this->EVMCo as $key => $value) {
                $EVMCoContent .= self::genFieldData($key, $value);
            }
        }

        $unreservedContent = '';
        if ($this->unreserved) {
            ksort($this->unreserved);
            foreach ($this->unreserved as $key => $value) {
                $unreservedContent .= self::genFieldData($key, $value);
            }
        }

        $content = "{$version}{$initMethod}{$providerData}{$category}{$currency}{$amountStr}{$tipAndFeeType}{$tipAndFeeAmount}{$tipAndFeePercent}{$nation}{$merchantName}{$city}{$zipCode}{$additionalData}{$EVMCoContent}{$unreservedContent}" . FieldID::CRC . "04";
        $crc = self::genCRCCode($content);
        return $content . $crc;
    }

    public static function initVietQR(array $options): QRPay
    {
        $qr = new QRPay();
        $qr->initMethod = isset($options['amount']) ? '12' : '11';
        $qr->provider->fieldId = FieldID::VIETQR;
        $qr->provider->guid = QRProviderGUID::VIETQR;
        $qr->provider->name = QRProvider::VIETQR;
        $qr->provider->service = $options['service'] ?? VietQRService::BY_ACCOUNT_NUMBER;
        $qr->consumer->bankBin = $options['bankBin'];
        $qr->consumer->bankNumber = $options['bankNumber'];
        $qr->amount = $options['amount'] ?? null;
        $qr->additionalData->purpose = $options['purpose'] ?? null;
        return $qr;
    }

    public static function initVNPayQR(array $options): QRPay
    {
        $qr = new QRPay();
        $qr->merchant->id = $options['merchantId'];
        $qr->merchant->name = $options['merchantName'];
        $qr->provider->fieldId = FieldID::VNPAYQR;
        $qr->provider->guid = QRProviderGUID::VNPAY;
        $qr->provider->name = QRProvider::VNPAY;
        $qr->amount = $options['amount'] ?? null;
        $qr->additionalData->purpose = $options['purpose'] ?? null;
        $qr->additionalData->billNumber = $options['billNumber'] ?? null;
        $qr->additionalData->mobileNumber = $options['mobileNumber'] ?? null;
        $qr->additionalData->store = $options['store'] ?? null;
        $qr->additionalData->terminal = $options['terminal'] ?? null;
        $qr->additionalData->loyaltyNumber = $options['loyaltyNumber'] ?? null;
        $qr->additionalData->reference = $options['reference'] ?? null;
        $qr->additionalData->customerLabel = $options['customerLabel'] ?? null;
        return $qr;
    }

    public function setEVMCoField(string $id, string $value): void
    {
        if (!$this->EVMCo) {
            $this->EVMCo = [];
        }
        $this->EVMCo[$id] = $value;
    }

    public function setUnreservedField(string $id, string $value): void
    {
        if (!$this->unreserved) {
            $this->unreserved = [];
        }
        $this->unreserved[$id] = $value;
    }

    private function parseRootContent(string $content): void
    {
        $parsed = self::sliceContent($content);
        $id = $parsed['id'];
        $length = $parsed['length'];
        $value = $parsed['value'];
        $nextValue = $parsed['nextValue'];

        if (strlen($value) !== $length) {
            $this->invalid();
            return;
        }

        switch ($id) {
            case FieldID::VERSION:
                $this->version = $value;
                break;
            case FieldID::INIT_METHOD:
                $this->initMethod = $value;
                break;
            case FieldID::VIETQR:
            case FieldID::VNPAYQR:
                $this->provider->fieldId = $id;
                $this->parseProviderInfo($value);
                break;
            case FieldID::CATEGORY:
                $this->category = $value;
                break;
            case FieldID::CURRENCY:
                $this->currency = $value;
                break;
            case FieldID::AMOUNT:
                $this->amount = $value;
                break;
            case FieldID::TIP_AND_FEE_TYPE:
                $this->tipAndFeeType = $value;
                break;
            case FieldID::TIP_AND_FEE_AMOUNT:
                $this->tipAndFeeAmount = $value;
                break;
            case FieldID::TIP_AND_FEE_PERCENT:
                $this->tipAndFeePercent = $value;
                break;
            case FieldID::NATION:
                $this->nation = $value;
                break;
            case FieldID::MERCHANT_NAME:
                $this->merchant->name = $value;
                break;
            case FieldID::CITY:
                $this->city = $value;
                break;
            case FieldID::ZIP_CODE:
                $this->zipCode = $value;
                break;
            case FieldID::ADDITIONAL_DATA:
                $this->parseAdditionalData($value);
                break;
            case FieldID::CRC:
                $this->crc = $value;
                break;
            default:
                $idNum = intval($id);
                if ($idNum >= 65 && $idNum <= 79) {
                    if (!$this->EVMCo) {
                        $this->EVMCo = [];
                    }
                    $this->EVMCo[$id] = $value;
                } elseif ($idNum >= 80 && $idNum <= 99) {
                    if (!$this->unreserved) {
                        $this->unreserved = [];
                    }
                    $this->unreserved[$id] = $value;
                }
                break;
        }

        if (strlen($nextValue) > 4) {
            $this->parseRootContent($nextValue);
        }
    }

    private function parseProviderInfo(string $content): void
    {
        $parsed = self::sliceContent($content);
        $id = $parsed['id'];
        $value = $parsed['value'];
        $nextValue = $parsed['nextValue'];

        switch ($id) {
            case ProviderFieldID::GUID:
                $this->provider->guid = $value;
                break;
            case ProviderFieldID::DATA:
                if ($this->provider->guid === QRProviderGUID::VNPAY) {
                    $this->provider->name = QRProvider::VNPAY;
                    $this->merchant->id = $value;
                } elseif ($this->provider->guid === QRProviderGUID::VIETQR) {
                    $this->provider->name = QRProvider::VIETQR;
                    $this->parseVietQRConsumer($value);
                }
                $this->provider->data = $value;
                break;
            case ProviderFieldID::SERVICE:
                $this->provider->service = $value;
                break;
            default:
                break;
        }

        if (strlen($nextValue) > 4) {
            $this->parseProviderInfo($nextValue);
        }
    }

    private function parseVietQRConsumer(string $content): void
    {
        $parsed = self::sliceContent($content);
        $id = $parsed['id'];
        $value = $parsed['value'];
        $nextValue = $parsed['nextValue'];

        switch ($id) {
            case VietQRConsumerFieldID::BANK_BIN:
                $this->consumer->bankBin = $value;
                break;
            case VietQRConsumerFieldID::BANK_NUMBER:
                $this->consumer->bankNumber = $value;
                break;
            default:
                break;
        }

        if (strlen($nextValue) > 4) {
            $this->parseVietQRConsumer($nextValue);
        }
    }

    private function parseAdditionalData(string $content): void
    {
        $parsed = self::sliceContent($content);
        $id = $parsed['id'];
        $value = $parsed['value'];
        $nextValue = $parsed['nextValue'];

        switch ($id) {
            case AdditionalDataID::BILL_NUMBER:
                $this->additionalData->billNumber = $value;
                break;
            case AdditionalDataID::MOBILE_NUMBER:
                $this->additionalData->mobileNumber = $value;
                break;
            case AdditionalDataID::STORE_LABEL:
                $this->additionalData->store = $value;
                break;
            case AdditionalDataID::LOYALTY_NUMBER:
                $this->additionalData->loyaltyNumber = $value;
                break;
            case AdditionalDataID::REFERENCE_LABEL:
                $this->additionalData->reference = $value;
                break;
            case AdditionalDataID::CUSTOMER_LABEL:
                $this->additionalData->customerLabel = $value;
                break;
            case AdditionalDataID::TERMINAL_LABEL:
                $this->additionalData->terminal = $value;
                break;
            case AdditionalDataID::PURPOSE_OF_TRANSACTION:
                $this->additionalData->purpose = $value;
                break;
            case AdditionalDataID::ADDITIONAL_CONSUMER_DATA_REQUEST:
                $this->additionalData->dataRequest = $value;
                break;
            default:
                break;
        }

        if (strlen($nextValue) > 4) {
            $this->parseAdditionalData($nextValue);
        }
    }

    private static function verifyCRC(string $content): bool
    {
        $checkContent = substr($content, 0, -4);
        $crcCode = strtoupper(substr($content, -4));

        $genCrcCode = self::genCRCCode($checkContent);
        return $crcCode === $genCrcCode;
    }

    public static function genCRCCode(string $content): string
    {
        $crcCode = strtoupper(dechex(CRC16::crc16ccitt($content)));
        return substr("0000{$crcCode}", -4);
    }

    private static function sliceContent(string $content): array
    {
        $id = substr($content, 0, 2);
        $length = intval(substr($content, 2, 2));
        $value = substr($content, 4, $length);
        $nextValue = substr($content, 4 + $length);
        
        return [
            'id' => $id,
            'length' => $length,
            'value' => $value,
            'nextValue' => $nextValue
        ];
    }

    private function invalid(): void
    {
        $this->isValid = false;
    }

    private static function genFieldData(?string $id, ?string $value): string
    {
        $fieldId = $id ?? '';
        $fieldValue = $value ?? '';
        $idLen = strlen($fieldId);
        
        if ($idLen !== 2 || strlen($fieldValue) <= 0) {
            return '';
        }
        
        $length = substr("00" . strlen($fieldValue), -2);
        return "{$fieldId}{$length}{$fieldValue}";
    }

    /**
     * Generate QR Code image
     * 
     * @param array $options Options for QR generation
     *   - format: 'png'|'svg'|'base64' (default: 'base64')
     *   - size: int (default: 300)
     *   - margin: int (default: 2)
     * @return string Image data (base64 string, PNG binary, or SVG string)
     */
    public function toImage(array $options = []): string
    {
        $format = $options['format'] ?? 'base64';
        $size = $options['size'] ?? 300;
        $margin = $options['margin'] ?? 2;

        $qrOptions = new QROptions([
            'version' => QRCode::VERSION_AUTO,
            'outputType' => $format === 'svg' ? QRCode::OUTPUT_MARKUP_SVG : QRCode::OUTPUT_IMAGE_PNG,
            'eccLevel' => QRCode::ECC_L,
            'scale' => max(1, intval($size / 40)),
            'imageBase64' => $format === 'base64',
            'addQuietzone' => true,
            'quietzoneSize' => $margin,
        ]);

        $qrcode = new QRCode($qrOptions);
        $content = $this->build();
        
        return $qrcode->render($content);
    }

    /**
     * Save QR Code image to file
     * 
     * @param string $filepath Path to save the image
     * @param array $options Options for QR generation (same as toImage)
     * @return bool Success status
     */
    public function saveImage(string $filepath, array $options = []): bool
    {
        $format = $options['format'] ?? 'png';
        $options['format'] = $format; // Ensure not base64
        
        $imageData = $this->toImage($options);
        
        // Remove base64 prefix if present
        if ($format === 'base64') {
            $imageData = preg_replace('/^data:image\/\w+;base64,/', '', $imageData);
            $imageData = base64_decode($imageData);
        }
        
        return file_put_contents($filepath, $imageData) !== false;
    }
}
