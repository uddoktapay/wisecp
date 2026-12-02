# UddoktaPay for WISECP

UddoktaPay payment gateway module for [WISECP](https://www.wisecp.com) v5.

> Running WISECP v3? Use the [`1.x`](https://github.com/uddoktapay/WISECP/tree/1.x) branch.

## Requirements

- WISECP 5.0 or newer
- PHP cURL extension

## Installation

1. Upload the `UddoktaPay` folder into:

   ```text
   WISECP_PATH/coremio/modules/Payment
   ```

2. In the WISECP admin area, open **Settings → Payment Methods → UddoktaPay**, enable it and fill in:
   - **API Key**: from your UddoktaPay panel (Brand Settings).
   - **API URL**: your UddoktaPay panel address, for example `https://pay.yourdomain.com`.
   - **Exchange Rate**: BDT per 1 unit of the checkout currency. It is only used when the checkout is not in BDT. You can instead set **Forced Currency** to BDT and let WISECP convert.

For testing, use API URL `https://sandbox.uddoktapay.com` with the sandbox API key `982d381360a69d419689740d9f2e26ce36fb7a50`.

## How it works

- The client is sent to the UddoktaPay checkout page.
- On return, and again through the webhook, the module verifies the payment with the UddoktaPay `verify-payment` API before WISECP marks the invoice as paid.
