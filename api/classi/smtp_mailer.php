<?php

class SimpleSmtpMailer
{
    private $host;
    private $port;
    private $username;
    private $password;
    private $fromEmail;
    private $fromName;
    private $useSsl;

    public function __construct($host, $port, $username, $password, $fromEmail, $fromName, $useSsl = true)
    {
        $this->host      = $host;
        $this->port      = $port;
        $this->username  = $username;
        $this->password  = $password;
        $this->fromEmail = $fromEmail;
        $this->fromName  = $fromName;
        $this->useSsl    = $useSsl;
    }

    public function send($to, $subject, $htmlBody)
    {
        $prefix = $this->useSsl ? 'ssl://' : '';
        $socket = @stream_socket_client(
            $prefix . $this->host . ':' . $this->port,
            $errno, $errstr, 15
        );
        if (!$socket) {
            throw new \Exception("SMTP connect failed ({$this->host}:{$this->port}): $errstr ($errno)");
        }
        stream_set_timeout($socket, 10);

        $this->read($socket, 220);

        $this->cmd($socket, 'EHLO ' . (function_exists('gethostname') ? gethostname() : 'localhost'));
        $this->read($socket, 250);

        $this->cmd($socket, 'AUTH LOGIN');
        $this->read($socket, 334);
        $this->cmd($socket, base64_encode($this->username));
        $this->read($socket, 334);
        $this->cmd($socket, base64_encode($this->password));
        $this->read($socket, 235);

        $this->cmd($socket, 'MAIL FROM:<' . $this->fromEmail . '>');
        $this->read($socket, 250);

        $this->cmd($socket, 'RCPT TO:<' . $to . '>');
        $this->read($socket, 250);

        $this->cmd($socket, 'DATA');
        $this->read($socket, 354);

        $fromEnc    = '=?UTF-8?B?' . base64_encode($this->fromName) . '?=';
        $subjectEnc = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $msg  = "From: $fromEnc <{$this->fromEmail}>\r\n";
        $msg .= "To: <$to>\r\n";
        $msg .= "Subject: $subjectEnc\r\n";
        $msg .= "Date: " . date('r') . "\r\n";
        $msg .= "MIME-Version: 1.0\r\n";
        $msg .= "Content-Type: text/html; charset=UTF-8\r\n";
        $msg .= "X-Mailer: DigiLink/1.0\r\n";
        $msg .= "\r\n";
        $msg .= $htmlBody . "\r\n";
        $msg .= '.';
        fwrite($socket, $msg . "\r\n");
        $this->read($socket, 250);

        $this->cmd($socket, 'QUIT');
        fclose($socket);
        return true;
    }

    private function cmd($socket, $line)
    {
        fwrite($socket, $line . "\r\n");
    }

    private function read($socket, $expected)
    {
        $response = '';
        while (true) {
            $line = fgets($socket, 512);
            if ($line === false) break;
            $response .= $line;
            if (strlen($line) >= 4 && $line[3] === ' ') break;
        }
        $code = (int) substr($response, 0, 3);
        if ($code !== $expected) {
            throw new \Exception("SMTP expected $expected, got $code: " . trim($response));
        }
        return $response;
    }
}
