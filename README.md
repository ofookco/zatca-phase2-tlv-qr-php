# ZATCA Phase 2 TLV Base64 QR Encoder & Decoder (PHP 8+)

Zero-dependency PHP 8+ utility for generating and verifying **ZATCA (Fatoora)** Phase 1 & Phase 2 TLV Base64 QR codes (Tags `1–9`, UTF-8 Arabic seller names, UBL 2.1 XML hash, ECDSA signature, and ZATCA cryptographic stamp).

Built and maintained by **Ofook Information Technology Establishment (Ofook IT)** — Saudi Arabia since 2014.

- **Arabic ZATCA Wave 25 Guide:** [ربط الفوترة الإلكترونية زاتكا المرحلة الثانية](https://ofook.com/%D8%B1%D8%A8%D8%B7-%D8%B2%D8%A7%D8%AA%D9%83%D8%A7-%D8%A7%D9%84%D9%85%D8%B1%D8%AD%D9%84%D8%A9-%D8%A7%D9%84%D8%AB%D8%A7%D9%86%D9%8A%D8%A9/)
- **English ZATCA API Guide:** [ZATCA Phase 2 (Fatoora Wave 25) Direct API Integration](https://ofook.com/en/zatca-phase-2-integration-saudi-arabia/)

---

## Supported TLV Tags

| Tag | Meaning | Phase |
| :---: | :--- | :---: |
| `1` | Seller Name (UTF-8 bytes) | Phase 1 & 2 |
| `2` | 15-Digit VAT Registration Number | Phase 1 & 2 |
| `3` | Invoice Timestamp (`ISO 8601`) | Phase 1 & 2 |
| `4` | Invoice Total (incl. VAT) | Phase 1 & 2 |
| `5` | VAT Total | Phase 1 & 2 |
| `6` | SHA-256 Hash of UBL 2.1 Invoice XML | Phase 2 |
| `7` | ECDSA Signature of XML Hash | Phase 2 |
| `8` | ECDSA Public Key | Phase 2 |
| `9` | ZATCA Certificate Stamp Signature | Phase 2 |

---

## Quick Usage

```php
<?php
require __DIR__ . '/src/ZatcaTlvQr.php';

use Ofook\Zatca\ZatcaTlvQr;

$qrBase64 = ZatcaTlvQr::encodeInvoice(
    sellerName: 'مؤسسة الصروح الراقية للمقاولات العامة',
    vatNumber: '310815261300003',
    timestampIso: '2026-11-30T14:30:00Z',
    invoiceTotal: '1150.00',
    vatTotal: '150.00',
    xmlHash: '9f86d081884c7d659a2feaa0c55ad015a3bf4f1b2b0b822cd15d6c15b0f00a08'
);

$decoded = ZatcaTlvQr::decode($qrBase64);
```

## Verification

```bash
php tests/run_test.php
# Or on environments without PHP CLI:
python tests/verify_tlv_qr.py
```

## License

MIT — see [LICENSE](LICENSE).
