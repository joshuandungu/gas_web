<?php
/**
 * M-Pesa helper for OAuth token and STK Push.
 */
class MPesa
{
    private $config;

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    private function baseUrl(): string
    {
        return $this->config['DARAJA']['ENV'] === 'production'
            ? 'https://api.safaricom.co.ke'
            : 'https://sandbox.safaricom.co.ke';
    }

    public function accessToken(): string
    {
        $ck = $this->config['DARAJA']['CONSUMER_KEY'];
        $cs = $this->config['DARAJA']['CONSUMER_SECRET'];
        $url = $this->baseUrl() . '/oauth/v1/generate?grant_type=client_credentials';

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type:application/json; charset=utf8']);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_USERPWD, $ck . ':' . $cs);
        $res = curl_exec($ch);
        if ($res === false) {
            throw new Exception('Token request failed: ' . curl_error($ch));
        }
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $data = json_decode($res, true);
        if ($code !== 200 || !isset($data['access_token'])) {
            throw new Exception('Token request error: ' . $res);
        }
        return $data['access_token'];
    }

    public function stkPush(string $phone, int $amount, string $accountRef, string $callbackUrl): array
    {
        $shortcode = $this->config['DARAJA']['BUSINESS_SHORTCODE'];
        $passkey = $this->config['DARAJA']['PASSKEY'];
        $timestamp = date('YmdHis');
        $password = base64_encode($shortcode . $passkey . $timestamp);

        $payload = [
            'BusinessShortCode' => $shortcode,
            'Password' => $password,
            'Timestamp' => $timestamp,
            'TransactionType' => 'CustomerPayBillOnline',
            'Amount' => $amount,
            'PartyA' => $phone,
            'PartyB' => $shortcode,
            'PhoneNumber' => $phone,
            'CallBackURL' => $callbackUrl,
            'AccountReference' => $accountRef,
            'TransactionDesc' => $this->config['DARAJA']['TRANSACTION_DESC']
        ];

        $token = $this->accessToken();
        $url = $this->baseUrl() . '/mpesa/stkpush/v1/processrequest';
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type:application/json',
            'Authorization:Bearer ' . $token
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        $res = curl_exec($ch);
        if ($res === false) {
            throw new Exception('STK push failed: ' . curl_error($ch));
        }
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $data = json_decode($res, true);
        if ($code !== 200) {
            throw new Exception('STK push error: ' . $res);
        }
        return $data;
    }
}
