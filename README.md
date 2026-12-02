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
   - **Pay Button Label** (optional): the checkout button text, for example `Pay with bKash / Nagad / Rocket`. Leave it empty for the default "Pay with UddoktaPay".

   The invoice amount is sent in its own currency, along with the client's phone number.

For testing, use API URL `https://sandbox.uddoktapay.com` with the sandbox API key `982d381360a69d419689740d9f2e26ce36fb7a50`.

## How it works

- The client is sent to the UddoktaPay checkout page.
- The charge is created with `api/checkout-v2` and `return_type: GET`, so UddoktaPay appends `invoice_id` to the success URL.
- On return, the module verifies that `invoice_id` with the `verify-payment` API before WISECP marks the invoice as paid.
- UddoktaPay does not send the IPN automatically. If a client never returns, an admin can send it from the UddoktaPay panel ("Send Webhook Request"), and the module verifies it the same way.
