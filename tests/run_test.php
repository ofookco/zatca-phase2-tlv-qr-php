<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/ZatcaTlvQr.php';

use Ofook\Zatca\ZatcaTlvQr;

function assertTrue(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, "[FAIL] {$message}\n");
        exit(1);
    }
}

$seller = 'مؤسسة الصروح الراقية للمقاولات العامة';
$vat = '310815261300003';
$ts = '2026-11-30T14:30:00Z';
$total = '1150.00';
$vatAmt = '150.00';
$hash = '9f86d081884c7d659a2feaa0c55ad015a3bf4f1b2b0b822cd15d6c15b0f00a08';

$encoded = ZatcaTlvQr::encodeInvoice($seller, $vat, $ts, $total, $vatAmt, $hash);
assertTrue($encoded !== '', 'Encoded Base64 TLV must not be empty');

$decoded = ZatcaTlvQr::decode($encoded);
assertTrue(($decoded[ZatcaTlvQr::TAG_SELLER_NAME] ?? '') === $seller, 'Tag 1 Arabic seller name round-trip failed');
assertTrue(($decoded[ZatcaTlvQr::TAG_VAT_NUMBER] ?? '') === $vat, 'Tag 2 VAT number round-trip failed');
assertTrue(($decoded[ZatcaTlvQr::TAG_TIMESTAMP] ?? '') === $ts, 'Tag 3 timestamp round-trip failed');
assertTrue(($decoded[ZatcaTlvQr::TAG_INVOICE_TOTAL] ?? '') === $total, 'Tag 4 total round-trip failed');
assertTrue(($decoded[ZatcaTlvQr::TAG_VAT_TOTAL] ?? '') === $vatAmt, 'Tag 5 VAT total round-trip failed');
assertTrue(($decoded[ZatcaTlvQr::TAG_XML_HASH] ?? '') === $hash, 'Tag 6 XML hash round-trip failed');

echo "[PASS] ZATCA Phase 1 & 2 TLV QR round-trip verified. Base64 len=" . strlen($encoded) . "\n";
