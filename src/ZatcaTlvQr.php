<?php

declare(strict_types=1);

namespace Ofook\Zatca;

use InvalidArgumentException;

/**
 * Zero-dependency ZATCA (Fatoora) Phase 1 & Phase 2 TLV Base64 QR Encoder/Decoder.
 *
 * Supports:
 * - Tag 1: Seller Name (UTF-8 string)
 * - Tag 2: Seller VAT Registration Number (15-digit string)
 * - Tag 3: Invoice Timestamp (ISO 8601, e.g. 2026-11-30T14:30:00Z)
 * - Tag 4: Invoice Total with VAT (decimal string, e.g. 1150.00)
 * - Tag 5: VAT Total (decimal string, e.g. 150.00)
 * - Tag 6: Phase 2 Invoice XML SHA-256 Hash (optional)
 * - Tag 7: Phase 2 ECDSA Signature (optional)
 * - Tag 8: Phase 2 ECDSA Public Key (optional)
 * - Tag 9: Phase 2 ZATCA Certificate Stamp Signature (optional)
 *
 * Reference: https://ofook.com/%D8%B1%D8%A8%D8%B7-%D8%B2%D8%A7%D8%AA%D9%83%D8%A7-%D8%A7%D9%84%D9%85%D8%B1%D8%AD%D9%84%D8%A9-%D8%A7%D9%84%D8%AB%D8%A7%D9%86%D9%8A%D8%A9/
 */
final class ZatcaTlvQr
{
    public const TAG_SELLER_NAME = 1;
    public const TAG_VAT_NUMBER = 2;
    public const TAG_TIMESTAMP = 3;
    public const TAG_INVOICE_TOTAL = 4;
    public const TAG_VAT_TOTAL = 5;
    public const TAG_XML_HASH = 6;
    public const TAG_ECDSA_SIGNATURE = 7;
    public const TAG_ECDSA_PUBLIC_KEY = 8;
    public const TAG_ZATCA_STAMP = 9;

    /**
     * Encode an ordered tag => value map into a Base64 TLV string.
     *
     * @param array<int, string> $tags
     */
    public static function encode(array $tags): string
    {
        if ($tags === []) {
            throw new InvalidArgumentException('At least one TLV tag is required.');
        }

        $binary = '';
        foreach ($tags as $tag => $value) {
            if (!is_int($tag) || $tag < 1 || $tag > 255) {
                throw new InvalidArgumentException('TLV tag number must be an integer between 1 and 255.');
            }
            $bytes = (string) $value;
            $len = strlen($bytes);
            if ($len > 255) {
                throw new InvalidArgumentException(sprintf('TLV tag %d exceeds 255-byte single-octet length (%d bytes).', $tag, $len));
            }
            $binary .= pack('C2', $tag, $len) . $bytes;
        }

        return base64_encode($binary);
    }

    /**
     * Convenience helper for building ZATCA Phase 1 & Phase 2 QR payloads.
     */
    public static function encodeInvoice(
        string $sellerName,
        string $vatNumber,
        string $timestampIso,
        string $invoiceTotal,
        string $vatTotal,
        ?string $xmlHash = null,
        ?string $ecdsaSignature = null,
        ?string $ecdsaPublicKey = null,
        ?string $zatcaStamp = null
    ): string {
        $tags = [
            self::TAG_SELLER_NAME => $sellerName,
            self::TAG_VAT_NUMBER => $vatNumber,
            self::TAG_TIMESTAMP => $timestampIso,
            self::TAG_INVOICE_TOTAL => $invoiceTotal,
            self::TAG_VAT_TOTAL => $vatTotal,
        ];

        if ($xmlHash !== null && $xmlHash !== '') {
            $tags[self::TAG_XML_HASH] = $xmlHash;
        }
        if ($ecdsaSignature !== null && $ecdsaSignature !== '') {
            $tags[self::TAG_ECDSA_SIGNATURE] = $ecdsaSignature;
        }
        if ($ecdsaPublicKey !== null && $ecdsaPublicKey !== '') {
            $tags[self::TAG_ECDSA_PUBLIC_KEY] = $ecdsaPublicKey;
        }
        if ($zatcaStamp !== null && $zatcaStamp !== '') {
            $tags[self::TAG_ZATCA_STAMP] = $zatcaStamp;
        }

        return self::encode($tags);
    }

    /**
     * Decode a Base64 TLV string back into an associative tag => value array.
     *
     * @return array<int, string>
     */
    public static function decode(string $base64Tlv): array
    {
        $binary = base64_decode(trim($base64Tlv), true);
        if ($binary === false || $binary === '') {
            throw new InvalidArgumentException('Invalid Base64 TLV payload.');
        }

        $totalLen = strlen($binary);
        $offset = 0;
        $result = [];

        while ($offset < $totalLen) {
            if ($offset + 2 > $totalLen) {
                throw new InvalidArgumentException('Truncated TLV header.');
            }
            $tag = ord($binary[$offset]);
            $len = ord($binary[$offset + 1]);
            $offset += 2;

            if ($offset + $len > $totalLen) {
                throw new InvalidArgumentException(sprintf('Truncated TLV value for tag %d.', $tag));
            }

            $result[$tag] = substr($binary, $offset, $len);
            $offset += $len;
        }

        return $result;
    }
}
