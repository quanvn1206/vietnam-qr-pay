<?php

namespace VietnamQRPay;

class Utils
{
    /**
     * Convert string to Uint8Array equivalent
     */
    public static function stringToUint8Array(string $content): array
    {
        $octets = [];
        $length = mb_strlen($content, 'UTF-8');
        $i = 0;
        
        while ($i < $length) {
            $char = mb_substr($content, $i, 1, 'UTF-8');
            $codePoint = self::ord($char);
            $c = 0;
            $bits = 0;
            
            if ($codePoint <= 0x0000007F) {
                $c = 0;
                $bits = 0x00;
            } elseif ($codePoint <= 0x000007FF) {
                $c = 6;
                $bits = 0xC0;
            } elseif ($codePoint <= 0x0000FFFF) {
                $c = 12;
                $bits = 0xE0;
            } elseif ($codePoint <= 0x001FFFFF) {
                $c = 18;
                $bits = 0xF0;
            }
            
            $octets[] = $bits | ($codePoint >> $c);
            $c -= 6;
            
            while ($c >= 0) {
                $octets[] = 0x80 | (($codePoint >> $c) & 0x3F);
                $c -= 6;
            }
            
            $i += $codePoint >= 0x10000 ? 2 : 1;
        }
        
        return $octets;
    }
    
    /**
     * Get Unicode code point from character
     */
    private static function ord(string $char): int
    {
        $ord = mb_ord($char, 'UTF-8');
        return $ord !== false ? $ord : 0;
    }
}
