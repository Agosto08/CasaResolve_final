<?php
/**
 * Envio de e-mails pelo Gmail SMTP (STARTTLS), sem API externa ou biblioteca adicional.
 * O nome do arquivo foi mantido para não quebrar os includes existentes do projeto.
 */
function cr_email_config(): array
{
    static $config = null;
    if ($config !== null) return $config;

    $path = __DIR__ . '/email_config.php';
    if (!is_file($path)) {
        throw new RuntimeException('Crie email_config.php e informe seu Gmail e a senha de app.');
    }
    $loaded = require $path;
    if (!is_array($loaded)) throw new RuntimeException('email_config.php precisa retornar um array.');

    foreach (['smtp_host', 'smtp_user', 'smtp_password', 'from_email'] as $key) {
        if (empty($loaded[$key]) || str_contains((string)$loaded[$key], 'SEUEMAIL') ||
            str_contains((string)$loaded[$key], 'COLE_A_SENHA') ||
            str_contains((string)$loaded[$key], 'SENHA_DE_APP')) {
            throw new RuntimeException('Preencha Gmail, senha de app e remetente em email_config.php.');
        }
    }
    if (!filter_var($loaded['smtp_user'], FILTER_VALIDATE_EMAIL) ||
        !filter_var($loaded['from_email'], FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Informe endereços de e-mail válidos em email_config.php.');
    }
    $loaded['smtp_password'] = preg_replace('/\s+/', '', (string)$loaded['smtp_password']);
    $loaded['smtp_port'] = (int)($loaded['smtp_port'] ?? 587);
    $loaded['smtp_secure'] = strtolower((string)($loaded['smtp_secure'] ?? 'tls'));
    $loaded['from_name'] = (string)($loaded['from_name'] ?? 'CasaResolve');
    $config = $loaded;
    return $config;
}

function cr_smtp_read($socket): string
{
    $response = '';
    while (($line = fgets($socket, 515)) !== false) {
        $response .= $line;
        if (strlen($line) < 4 || $line[3] === ' ') break;
    }
    if ($response === '') throw new RuntimeException('O servidor Gmail encerrou a conexão SMTP.');
    return $response;
}

function cr_smtp_command($socket, string $command, array $expected): string
{
    if (fwrite($socket, $command . "\r\n") === false) {
        throw new RuntimeException('Não foi possível enviar comando ao servidor de e-mail.');
    }
    $response = cr_smtp_read($socket);
    $code = (int)substr($response, 0, 3);
    if (!in_array($code, $expected, true)) {
        error_log('[CasaResolve Gmail SMTP] ' . trim($response));
        throw new RuntimeException('Falha na comunicação com Gmail SMTP (código ' . $code . '). Confira Gmail, senha de app e configuração SMTP.');
    }
    return $response;
}

function cr_send_email(string $to, string $subject, string $body, ?string $html = null): array
{
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Endereço de destino inválido.');
    $cfg = cr_email_config();
    $host = (string)$cfg['smtp_host'];
    $port = (int)$cfg['smtp_port'];
    $transport = ($cfg['smtp_secure'] === 'ssl') ? 'ssl://' : 'tcp://';
    $errno = 0;
    $errstr = '';
    $socket = @stream_socket_client($transport . $host . ':' . $port, $errno, $errstr, 20, STREAM_CLIENT_CONNECT);
    if (!$socket) throw new RuntimeException('Não foi possível conectar ao Gmail SMTP: ' . $errstr . ' (' . $errno . ').');

    stream_set_timeout($socket, 20);
    try {
        $greeting = cr_smtp_read($socket);
        if ((int)substr($greeting, 0, 3) !== 220) throw new RuntimeException('Servidor Gmail não aceitou a conexão SMTP.');
        $hostname = gethostname() ?: 'localhost';
        cr_smtp_command($socket, 'EHLO ' . preg_replace('/[^a-zA-Z0-9.-]/', '', $hostname), [250]);

        if ($cfg['smtp_secure'] === 'tls') {
            cr_smtp_command($socket, 'STARTTLS', [220]);
            if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new RuntimeException('Não foi possível ativar TLS com o Gmail.');
            }
            cr_smtp_command($socket, 'EHLO ' . preg_replace('/[^a-zA-Z0-9.-]/', '', $hostname), [250]);
        } elseif ($cfg['smtp_secure'] !== 'ssl') {
            throw new RuntimeException('Segurança SMTP inválida. Use tls na porta 587 ou ssl na 465.');
        }

        cr_smtp_command($socket, 'AUTH LOGIN', [334]);
        cr_smtp_command($socket, base64_encode((string)$cfg['smtp_user']), [334]);
        cr_smtp_command($socket, base64_encode((string)$cfg['smtp_password']), [235]);
        cr_smtp_command($socket, 'MAIL FROM:<' . $cfg['from_email'] . '>', [250]);
        cr_smtp_command($socket, 'RCPT TO:<' . $to . '>', [250, 251]);
        cr_smtp_command($socket, 'DATA', [354]);

        $boundary = 'CasaResolve_' . bin2hex(random_bytes(12));
        $fromName = '=?UTF-8?B?' . base64_encode((string)$cfg['from_name']) . '?=';
        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $headers = [
            'Date: ' . date(DATE_RFC2822),
            'From: ' . $fromName . ' <' . $cfg['from_email'] . '>',
            'To: ' . $to,
            'Subject: ' . $encodedSubject,
            'MIME-Version: 1.0',
            'Content-Type: multipart/alternative; boundary="' . $boundary . '"'
        ];
        $message = '--' . $boundary . "\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($body));
        if ($html !== null && $html !== '') {
            $message .= '--' . $boundary . "\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($html));
        }
        $message .= '--' . $boundary . "--\r\n";
        $data = implode("\r\n", $headers) . "\r\n\r\n" . $message;
        $data = preg_replace("/(?<!\r)\n/", "\r\n", $data);
        $data = preg_replace('/(^|\r\n)\./', '$1..', $data);
        fwrite($socket, $data . "\r\n.\r\n");
        $accepted = cr_smtp_read($socket);
        if ((int)substr($accepted, 0, 3) !== 250) throw new RuntimeException('O Gmail não aceitou a mensagem.');
        cr_smtp_command($socket, 'QUIT', [221]);
        fclose($socket);
        return ['ok' => true, 'status' => 250];
    } catch (Throwable $e) {
        if (is_resource($socket)) fclose($socket);
        throw $e;
    }
}

/** Cria e envia link individual de confirmação para cliente ou profissional. */
function cr_enviar_verificacao(string $tipo, int $usuarioId, string $email, string $nome, mysqli $db): void
{
    if (!in_array($tipo, ['cliente', 'profissional'], true)) throw new RuntimeException('Tipo de conta inválido.');
    $token = bin2hex(random_bytes(32));
    $hash = hash('sha256', $token);
    $st = $db->prepare("INSERT INTO verificacoes_email (tipo, usuario_id, token_hash, expira_em) VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 24 HOUR))");
    if (!$st) throw new RuntimeException('Não foi possível preparar a confirmação de e-mail.');
    $st->bind_param('sis', $tipo, $usuarioId, $hash);
    if (!$st->execute()) throw new RuntimeException('Não foi possível registrar a confirmação de e-mail.');

    $cfg = cr_email_config();
    $base = rtrim((string)($cfg['base_url'] ?? ''), '/');
    if ($base === '') {
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        $base = ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
        $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
        if ($dir !== '/' && $dir !== '.') $base .= rtrim($dir, '/');
    }
    $url = $base . '/verificar_email.php?token=' . urlencode($token);
    $safeNome = htmlspecialchars($nome, ENT_QUOTES, 'UTF-8');
    $safeUrl = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
    $html = '<div style="font-family:Arial,sans-serif;max-width:560px;margin:auto;padding:32px;color:#203447"><h1 style="color:#173b4d">Confirme seu e-mail</h1><p>Olá, ' . $safeNome . '. Falta pouco para ativar sua conta no CasaResolve.</p><p><a href="' . $safeUrl . '" style="display:inline-block;background:#173b4d;color:#fff;text-decoration:none;padding:14px 22px;border-radius:8px">Confirmar meu e-mail</a></p><p>O link é válido por 24 horas. Se você não criou uma conta, ignore esta mensagem.</p></div>';
    cr_send_email($email, 'Confirme seu e-mail | CasaResolve', "Olá, {$nome}!\n\nConfirme seu e-mail acessando: {$url}\n\nO link é válido por 24 horas.", $html);
}
