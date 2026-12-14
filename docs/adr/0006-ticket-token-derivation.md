# ADR 0006: QR ticket token derivation

- Status: Accepted
- Context: The ticket wallet must re-render the QR code later, but the database should not store raw ticket tokens in plaintext. A random token that is discarded cannot be shown again.
- Decision: Derive each token from the ticket's random `public_reference` and the application key using HMAC-SHA-256, prefixed with a version (`v1.`). Persist only `sha256(token)` in `tickets.qr_token_hash`. Re-render the token from `public_reference` when the wallet needs it, and verify submitted tokens by hashing and looking up the stored hash.
- Consequences: A database leak does not expose usable tokens without the application key; tickets contain no PII; no extra secret column is required. Rotating `APP_KEY` invalidates existing QR tokens, and rendering detects the mismatch so tickets must be re-issued.
