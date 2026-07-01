<?php

if (!class_exists('app_Teamleader')) {
class app_Teamleader
{
    private $baseUrl;
    private $token;
    private $oauthBaseUrl;

    public function __construct($token = '', $baseUrl = '')
    {
        $this->token = trim((string) $token);
        $this->baseUrl = rtrim((string) ($baseUrl ?: TEAMLEADER_API_URL), '/');
        $this->oauthBaseUrl = 'https://app.teamleader.eu/oauth2';
    }

    public function isConfigured()
    {
        return $this->token !== '' && $this->baseUrl !== '';
    }

    public function post($endpoint, $payload = array())
    {
        return $this->request('POST', $endpoint, $payload);
    }

    public function getAuthorizationUrl($clientId, $redirectUri, $state = '')
    {
        $params = array(
            'client_id' => (string) $clientId,
            'redirect_uri' => (string) $redirectUri,
            'response_type' => 'code'
        );
        if ($state !== '') {
            $params['state'] = (string) $state;
        }

        return $this->oauthBaseUrl . '/authorize?' . http_build_query($params);
    }

    public function exchangeAuthorizationCode($clientId, $clientSecret, $code, $redirectUri)
    {
        return $this->requestToken(array(
            'grant_type' => 'authorization_code',
            'client_id' => (string) $clientId,
            'client_secret' => (string) $clientSecret,
            'redirect_uri' => (string) $redirectUri,
            'code' => (string) $code
        ));
    }

    public function refreshAccessToken($clientId, $clientSecret, $refreshToken)
    {
        return $this->requestToken(array(
            'grant_type' => 'refresh_token',
            'client_id' => (string) $clientId,
            'client_secret' => (string) $clientSecret,
            'refresh_token' => (string) $refreshToken
        ));
    }

    private function request($method, $endpoint, $payload = array())
    {
        $endpoint = trim((string) $endpoint, '/');
        if (!$this->isConfigured()) {
            return array(
                'success' => false,
                'status' => 0,
                'error' => 'Teamleader non configurato.',
                'data' => null
            );
        }

        $url = $this->baseUrl . '/' . $endpoint;
        $json = json_encode(is_array($payload) ? $payload : array());
        if ($json === false) {
            $json = '{}';
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => strtoupper((string) $method),
            CURLOPT_POSTFIELDS => $json,
            CURLOPT_HTTPHEADER => array(
                'Authorization: Bearer ' . $this->token,
                'Content-Type: application/json',
                'Accept: application/json'
            ),
            CURLOPT_TIMEOUT => 30
        ));

        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($raw === false || $curlError !== '') {
            return array(
                'success' => false,
                'status' => $status,
                'error' => $curlError !== '' ? $curlError : 'Richiesta Teamleader non riuscita.',
                'data' => null
            );
        }

        $decoded = json_decode((string) $raw, true);
        if (!is_array($decoded)) {
            $decoded = array('raw' => $raw);
        }

        if ($status < 200 || $status >= 300) {
            return array(
                'success' => false,
                'status' => $status,
                'error' => $this->extractError($decoded),
                'data' => $decoded
            );
        }

        return array(
            'success' => true,
            'status' => $status,
            'error' => '',
            'data' => $decoded
        );
    }

    private function requestToken($payload = array())
    {
        $ch = curl_init($this->oauthBaseUrl . '/access_token');
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($payload),
            CURLOPT_HTTPHEADER => array(
                'Accept: application/json',
                'Content-Type: application/x-www-form-urlencoded'
            ),
            CURLOPT_TIMEOUT => 30
        ));

        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($raw === false || $curlError !== '') {
            return array(
                'success' => false,
                'status' => $status,
                'error' => $curlError !== '' ? $curlError : 'Richiesta OAuth Teamleader non riuscita.',
                'data' => null
            );
        }

        $decoded = json_decode((string) $raw, true);
        if (!is_array($decoded)) {
            $decoded = array('raw' => $raw);
        }

        if ($status < 200 || $status >= 300 || empty($decoded['access_token'])) {
            return array(
                'success' => false,
                'status' => $status,
                'error' => $this->extractError($decoded),
                'data' => $decoded
            );
        }

        return array(
            'success' => true,
            'status' => $status,
            'error' => '',
            'data' => $decoded
        );
    }

    private function extractError($decoded)
    {
        if (isset($decoded['errors'][0]['title'])) {
            $title = trim((string) $decoded['errors'][0]['title']);
            $detail = trim((string) ($decoded['errors'][0]['detail'] ?? ''));
            return trim($title . ($detail !== '' ? ': ' . $detail : ''));
        }
        if (isset($decoded['message'])) {
            return trim((string) $decoded['message']);
        }
        return 'Errore Teamleader.';
    }
}
}
