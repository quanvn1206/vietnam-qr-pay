<?php

/**
 * Example for Laravel Controller
 */

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use VietnamQRPay\QRPay;
use VietnamQRPay\Constants\VietQRService;
use VietnamQRPay\Constants\BankKey;
use VietnamQRPay\Constants\BankCode;
use VietnamQRPay\Constants\Banks;
use VietnamQRPay\Constants\VietQRStatus;

class PaymentController extends Controller
{
    /**
     * Get list of banks supporting VietQR
     */
    public function getBanks()
    {
        $allBanks = Banks::getBanks();
        
        // Filter banks supporting VietQR transfer
        $vietQRBanks = array_filter($allBanks, function($bank) {
            return $bank->vietQRStatus === VietQRStatus::TRANSFER_SUPPORTED;
        });

        return response()->json([
            'success' => true,
            'data' => array_map(function($bank) {
                return [
                    'key' => $bank->key,
                    'code' => $bank->code,
                    'name' => $bank->name,
                    'shortName' => $bank->shortName,
                    'bin' => $bank->bin,
                    'swiftCode' => $bank->swiftCode,
                ];
            }, array_values($vietQRBanks))
        ]);
    }

    /**
     * Get bank info by key
     */
    public function getBankInfo($bankKey)
    {
        try {
            $bank = Banks::getBanksObject()[$bankKey] ?? null;
            
            if (!$bank) {
                return response()->json([
                    'success' => false,
                    'message' => 'Bank not found'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'key' => $bank->key,
                    'code' => $bank->code,
                    'name' => $bank->name,
                    'shortName' => $bank->shortName,
                    'bin' => $bank->bin,
                    'swiftCode' => $bank->swiftCode,
                    'vietQRStatus' => $bank->vietQRStatus,
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Generate VietQR code for payment
     */
    public function generateVietQR(Request $request)
    {
        $request->validate([
            'bank_key' => 'required|string',
            'bank_number' => 'required|string',
            'amount' => 'nullable|numeric',
            'purpose' => 'nullable|string',
        ]);

        try {
            // Get bank info from constants
            $bank = Banks::getBanksObject()[$request->input('bank_key')] ?? null;
            
            if (!$bank) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid bank key'
                ], 400);
            }

            $qr = QRPay::initVietQR([
                'bankBin' => $bank->bin,
                'bankNumber' => $request->input('bank_number'),
                'amount' => $request->input('amount'),
                'purpose' => $request->input('purpose', 'Thanh toan'),
                'service' => VietQRService::BY_ACCOUNT_NUMBER
            ]);

            $qrContent = $qr->build();

            return response()->json([
                'success' => true,
                'qr_content' => $qrContent,
                'data' => [
                    'bank' => $bank->shortName,
                    'bank_bin' => $qr->consumer->bankBin,
                    'bank_number' => $qr->consumer->bankNumber,
                    'amount' => $qr->amount,
                    'purpose' => $qr->additionalData->purpose,
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Generate VNPAY-QR code
     */
    public function generateVNPayQR(Request $request)
    {
        $request->validate([
            'merchant_id' => 'required|string',
            'merchant_name' => 'required|string',
            'store_code' => 'required|string',
            'terminal_code' => 'required|string',
            'amount' => 'nullable|numeric',
        ]);

        try {
            $qr = QRPay::initVNPayQR([
                'merchantId' => $request->input('merchant_id'),
                'merchantName' => $request->input('merchant_name'),
                'store' => $request->input('store_code'),
                'terminal' => $request->input('terminal_code'),
                'amount' => $request->input('amount'),
                'purpose' => $request->input('purpose'),
                'billNumber' => $request->input('bill_number'),
                'mobileNumber' => $request->input('mobile_number'),
            ]);

            $qrContent = $qr->build();

            return response()->json([
                'success' => true,
                'qr_content' => $qrContent
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Parse and validate QR code
     */
    public function parseQRCode(Request $request)
    {
        $request->validate([
            'qr_content' => 'required|string',
        ]);

        try {
            $qrContent = $request->input('qr_content');
            $qr = new QRPay($qrContent);

            if (!$qr->isValid) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid QR code'
                ], 400);
            }

            $data = [
                'provider' => $qr->provider->name,
                'amount' => $qr->amount,
                'currency' => $qr->currency,
            ];

            // VietQR specific data
            if ($qr->provider->name === 'VIETQR') {
                $data['bank_bin'] = $qr->consumer->bankBin;
                $data['bank_number'] = $qr->consumer->bankNumber;
                
                // Find bank info from bin
                $allBanks = Banks::getBanks();
                foreach ($allBanks as $bank) {
                    if ($bank->bin === $qr->consumer->bankBin) {
                        $data['bank_name'] = $bank->shortName;
                        $data['bank_code'] = $bank->code;
                        break;
                    }
                }
            }

            // VNPAY specific data
            if ($qr->provider->name === 'VNPAY') {
                $data['merchant_id'] = $qr->merchant->id;
                $data['merchant_name'] = $qr->merchant->name;
            }

            // Additional data
            if ($qr->additionalData->purpose) {
                $data['purpose'] = $qr->additionalData->purpose;
            }
            if ($qr->additionalData->billNumber) {
                $data['bill_number'] = $qr->additionalData->billNumber;
            }

            return response()->json([
                'success' => true,
                'data' => $data
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Generate QR image using QR code library
     * (Requires: composer require simplesoftwareio/simple-qrcode)
     */
    public function generateQRImage(Request $request)
    {
        $request->validate([
            'bank_key' => 'required|string',
            'bank_number' => 'required|string',
            'amount' => 'nullable|numeric',
        ]);

        try {
            $bank = Banks::getBanksObject()[$request->input('bank_key')] ?? null;
            
            if (!$bank) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid bank key'
                ], 400);
            }

            $qr = QRPay::initVietQR([
                'bankBin' => $bank->bin,
                'bankNumber' => $request->input('bank_number'),
                'amount' => $request->input('amount'),
                'purpose' => $request->input('purpose'),
            ]);

            $qrContent = $qr->build();

            // Generate QR image
            $qrImage = \SimpleSoftwareIO\QrCode\Facades\QrCode::format('png')
                ->size(300)
                ->generate($qrContent);

            return response($qrImage)
                ->header('Content-Type', 'image/png');
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }
}
