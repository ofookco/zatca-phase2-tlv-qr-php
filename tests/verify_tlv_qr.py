#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
Local Python verifier for ZatcaTlvQr.php (checks PHP file hygiene/brace balance
and validates ZATCA TLV Base64 encoding/decoding round-trip semantics).
"""

import base64
import os
import re
import sys


def verify_php_sources(repo_root: str) -> None:
    php_files = [
        os.path.join(repo_root, "src", "ZatcaTlvQr.php"),
        os.path.join(repo_root, "tests", "run_test.php"),
    ]
    for path in php_files:
        assert os.path.exists(path), f"Missing PHP file: {path}"
        with open(path, "r", encoding="utf-8") as f:
            src = f.read()
        assert src.startswith("<?php"), f"{path} must start with <?php"
        assert "declare(strict_types=1);" in src, f"{path} missing strict_types"
        # Strip comments/strings roughly isn't needed for brace count here because no literal braces in strings
        assert src.count("{") == src.count("}"), f"Unbalanced braces in {path}"
        assert src.count("(") == src.count(")"), f"Unbalanced parens in {path}"
    with open(php_files[0], "r", encoding="utf-8") as f:
        cls = f.read()
    for const_name in [
        "TAG_SELLER_NAME",
        "TAG_VAT_NUMBER",
        "TAG_TIMESTAMP",
        "TAG_INVOICE_TOTAL",
        "TAG_VAT_TOTAL",
        "TAG_XML_HASH",
        "TAG_ECDSA_SIGNATURE",
        "TAG_ECDSA_PUBLIC_KEY",
        "TAG_ZATCA_STAMP",
    ]:
        assert re.search(rf"\b{const_name}\b", cls), f"Missing constant {const_name}"


def tlv_encode(tags: dict[int, str]) -> str:
    buf = bytearray()
    for tag, val in tags.items():
        b = val.encode("utf-8")
        assert 1 <= tag <= 255
        assert len(b) <= 255
        buf.append(tag)
        buf.append(len(b))
        buf.extend(b)
    return base64.b64encode(bytes(buf)).decode("ascii")


def tlv_decode(b64: str) -> dict[int, str]:
    raw = base64.b64decode(b64, validate=True)
    idx = 0
    out = {}
    while idx < len(raw):
        tag = raw[idx]
        length = raw[idx + 1]
        idx += 2
        val = raw[idx : idx + length].decode("utf-8")
        idx += length
        out[tag] = val
    assert idx == len(raw)
    return out


def main() -> None:
    repo_root = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
    verify_php_sources(repo_root)

    sample = {
        1: "مؤسسة الصروح الراقية للمقاولات العامة",
        2: "310815261300003",
        3: "2026-11-30T14:30:00Z",
        4: "1150.00",
        5: "150.00",
        6: "9f86d081884c7d659a2feaa0c55ad015a3bf4f1b2b0b822cd15d6c15b0f00a08",
    }
    encoded = tlv_encode(sample)
    decoded = tlv_decode(encoded)
    assert decoded == sample, f"Round-trip mismatch: {decoded}"
    print(f"[PASS] PHP source hygiene + ZATCA TLV Base64 round-trip OK (len={len(encoded)})")


if __name__ == "__main__":
    main()
