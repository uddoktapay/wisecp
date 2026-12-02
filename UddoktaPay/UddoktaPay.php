<?php

class UddoktaPay extends PaymentGatewayModule
{
    public function config_fields(): array
    {
        $settings = $this->config['settings'] ?? [];

        return [
            'api_key'       => [
                'name'        => $this->lang['api-key'] ?? 'API Key',
                'description' => $this->lang['api-key-desc'] ?? '',
                'type'        => 'password',
                'value'       => $settings['api_key'] ?? '',
            ],
            'api_url'       => [
                'name'        => $this->lang['api-url'] ?? 'API URL',
                'description' => $this->lang['api-url-desc'] ?? '',
                'type'        => 'text',
                'value'       => $settings['api_url'] ?? '',
                'placeholder' => 'https://sandbox.uddoktapay.com',
            ],
            'pay_label' => [
                'name'        => $this->lang['pay-label'] ?? 'Pay Button Label',
                'description' => $this->lang['pay-label-desc'] ?? '',
                'type'        => 'text',
                'value'       => $settings['pay_label'] ?? '',
                'placeholder' => 'Pay with bKash / Nagad / Rocket',
            ],
        ];
    }

    public function area($params = []): string
    {
        $checkout_id = (int) ($params['checkout_id'] ?? $this->checkout_id);
        $client      = (object) ($params['clientInfo'] ?? []);
        $return_url  = LinkGenerator::wQS($this->links['callback'], ['custom_id' => $checkout_id]);

        $charge = $this->responseFrom('checkout-v2', [
            'full_name'    => trim(($client->name ?? '') . ' ' . ($client->surname ?? '')),
            'email'        => $client->email ?? '',
            'phone'        => $client->phone ?? '',
            'amount'       => number_format((float) ($params['amount'] ?? 0), 2, '.', ''),
            'currency'     => (string) ($params['currency'] ?? ''),
            'metadata'     => ['checkout_id' => $checkout_id],
            'redirect_url' => $return_url,
            'return_type'  => 'GET',
            'cancel_url'   => $this->links['failed'] ?? $return_url,
            'webhook_url'  => $return_url,
        ]);

        $payment_url = (string) ($charge['payment_url'] ?? '');

        if ($payment_url === '') {
            $reason = (string) ($charge['message'] ?? ($this->lang['error-create'] ?? 'Unable to start the payment.'));

            return '<div class="alert alert-danger">' . htmlspecialchars($reason, ENT_QUOTES) . '</div>';
        }

        $custom_label = trim((string) ($this->config['settings']['pay_label'] ?? ''));
        $label        = htmlspecialchars($custom_label !== '' ? $custom_label : (string) ($this->lang['pay-button'] ?? 'Pay with UddoktaPay'), ENT_QUOTES);
        $amount = htmlspecialchars(Money::formatter_symbol((float) ($params['amount'] ?? 0), (int) ($params['currency_id'] ?? 0)), ENT_QUOTES);
        $target = htmlspecialchars($payment_url, ENT_QUOTES);

        return '<div class="d-grid">'
            . '<span class="price-chip num-tabular mb-2">' . $amount . '</span>'
            . '<a class="btn btn-primary btn-lg" href="' . $target . '">' . $label . '</a>'
            . '</div>';
    }

    public function callback(): array
    {
        $webhook_key = (string) ($_SERVER['HTTP_RT_UDDOKTAPAY_API_KEY'] ?? '');
        $is_webhook  = $webhook_key !== '';

        $result = $this->resultFor($is_webhook, $webhook_key);

        if (!$is_webhook) {
            return $result;
        }

        return $result + ['callback_message' => $result['status'] === 'successful' ? 'OK' : 'FAILED'];
    }

    private function resultFor(bool $is_webhook, string $webhook_key): array
    {
        if ($is_webhook && !hash_equals($this->apiKey(), $webhook_key)) {
            return ['status' => 'error', 'message' => $this->lang['error-verification'] ?? 'Unauthorized request.'];
        }

        $invoice_id = $is_webhook
            ? (string) (json_decode((string) file_get_contents('php://input'), true)['invoice_id'] ?? '')
            : (string) Filter::init('REQUEST/invoice_id', 'hclear');

        if ($invoice_id === '') {
            return ['status' => 'error', 'message' => $this->lang['error-verification'] ?? 'Missing invoice id.'];
        }

        $payment     = $this->responseFrom('verify-payment', ['invoice_id' => $invoice_id]);
        $checkout_id = (int) ($payment['metadata']['checkout_id'] ?? 0);
        $checkout    = $checkout_id ? $this->get_checkout($checkout_id) : false;

        if (!$checkout) {
            return ['status' => 'error', 'message' => 'checkout-not-found'];
        }

        $this->set_checkout($checkout);

        $status = (string) ($payment['status'] ?? '');

        if ($status === 'PENDING') {
            return ['status' => 'pending', 'checkout_id' => $checkout_id, 'message' => ['Transaction ID' => $invoice_id]];
        }

        if ($status !== 'COMPLETED') {
            return [
                'status'      => 'error',
                'checkout_id' => $checkout_id,
                'message'     => (string) ($payment['message'] ?? ($this->lang['error-declined'] ?? 'Payment was not completed.')),
            ];
        }

        if ((float) ($payment['amount'] ?? 0) + 0.01 < round($this->checkout_total(), 2)) {
            return ['status' => 'error', 'checkout_id' => $checkout_id, 'message' => $this->lang['error-amount'] ?? 'Paid amount does not match.'];
        }

        return [
            'status'      => 'successful',
            'checkout_id' => $checkout_id,
            'message'     => array_filter([
                'Transaction ID' => (string) ($payment['transaction_id'] ?? $invoice_id),
                'Invoice ID'     => $invoice_id,
                'Payment Method' => (string) ($payment['payment_method'] ?? ''),
                'Sender Number'  => (string) ($payment['sender_number'] ?? ''),
            ]),
        ];
    }

    private function apiKey(): string
    {
        return trim((string) ($this->config['settings']['api_key'] ?? ''));
    }

    private function responseFrom(string $endpoint, array $payload): array
    {
        $base_url = preg_replace('#/api(/.*)?$#', '', rtrim(trim((string) ($this->config['settings']['api_url'] ?? '')), '/'));

        $request = curl_init($base_url . '/api/' . $endpoint);
        curl_setopt_array($request, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_HTTPHEADER     => [
                'Accept: application/json',
                'Content-Type: application/json',
                'RT-UDDOKTAPAY-API-KEY: ' . $this->apiKey(),
            ],
        ]);

        $response = curl_exec($request);
        $error    = curl_error($request);

        if ($response === false) {
            return ['status' => false, 'message' => $error];
        }

        $decoded = json_decode((string) $response, true);

        return is_array($decoded) ? $decoded : ['status' => false, 'message' => 'Invalid response from UddoktaPay.'];
    }
}
