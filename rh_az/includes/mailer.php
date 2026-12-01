<?php
// =====================================================================
// ENVIO DE E-MAIL — cliente SMTP nativo (sem Composer), com fallback para mail()
// =====================================================================
final class EnviadorEmail
{
    /** @return array{0:bool,1:string} [sucesso, mensagem de erro] */
    public static function enviar(string $para, ?string $nome, string $assunto, string $html): array
    {
        $para = trim($para);
        if (!filter_var($para, FILTER_VALIDATE_EMAIL)) {
            return [false, 'Endereço de destino inválido.'];
        }
        $assunto  = str_replace(["\r", "\n"], ' ', $assunto);
        $nome     = str_replace(["\r", "\n", '"', '<', '>'], '', (string)$nome);
        $nomeDe   = str_replace(["\r", "\n", '"', '<', '>'], '', MAIL_REMETENTE_NOME);
        $limite   = 'b' . bin2hex(random_bytes(12));
        $dominio  = parse_url(BASE_URL, PHP_URL_HOST) ?: 'localhost';

        $cabecalhosComuns = [
            'From: ' . self::cod($nomeDe) . ' <' . MAIL_REMETENTE . '>',
            'Message-ID: <' . bin2hex(random_bytes(10)) . '@' . $dominio . '>',
            'MIME-Version: 1.0',
            'Content-Type: multipart/alternative; boundary="' . $limite . '"',
        ];
        $corpo = "--$limite\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
               . chunk_split(base64_encode(self::paraTexto($html)))
               . "--$limite\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
               . chunk_split(base64_encode($html))
               . "--$limite--\r\n";

        if (MAIL_HOST === '') {
            $ok = @mail($para, self::cod($assunto), $corpo, implode("\r\n", $cabecalhosComuns));
            return $ok ? [true, ''] : [false, 'A função mail() do PHP falhou (sendmail não configurado).'];
        }

        $cabecalhos = array_merge([
            'Date: ' . date('r'),
            'To: ' . ($nome !== '' ? self::cod($nome) . " <$para>" : "<$para>"),
            'Subject: ' . self::cod($assunto),
        ], $cabecalhosComuns);
        return self::smtp($para, implode("\r\n", $cabecalhos) . "\r\n\r\n" . $corpo);
    }

    private static function cod(string $s): string
    {
        return preg_match('/[^\x20-\x7E]/', $s) ? '=?UTF-8?B?' . base64_encode($s) . '?=' : $s;
    }

    private static function paraTexto(string $html): string
    {
        $t = preg_replace('/<(br|\/p|\/h2|\/tr)\s*\/?>/i', "\n", $html);
        $t = preg_replace('/<style.*?<\/style>/is', '', $t);
        $t = html_entity_decode(strip_tags($t), ENT_QUOTES, 'UTF-8');
        return trim(preg_replace("/\n{3,}/", "\n\n", preg_replace('/[ \t]+/', ' ', $t)));
    }

    private static function smtp(string $para, string $dados): array
    {
        $proto = MAIL_SEGURANCA === 'ssl' ? 'ssl://' : 'tcp://';
        $ctx = stream_context_create(['ssl' => [
            'verify_peer' => MAIL_VERIFICAR_CERT, 'verify_peer_name' => MAIL_VERIFICAR_CERT,
            'allow_self_signed' => !MAIL_VERIFICAR_CERT,
        ]]);
        $fp = @stream_socket_client($proto . MAIL_HOST . ':' . MAIL_PORTA, $errNo, $errStr, 10, STREAM_CLIENT_CONNECT, $ctx);
        if (!$fp) {
            return [false, 'Não foi possível ligar ao servidor SMTP (' . trim($errStr) . ').'];
        }
        stream_set_timeout($fp, 10);
        try {
            $host = parse_url(BASE_URL, PHP_URL_HOST) ?: 'localhost';
            self::esperar($fp, [220]);
            self::cmd($fp, "EHLO $host", [250]);
            if (MAIL_SEGURANCA === 'tls') {
                self::cmd($fp, 'STARTTLS', [220]);
                if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new RuntimeException('Falha ao iniciar a ligação segura (TLS).');
                }
                self::cmd($fp, "EHLO $host", [250]);
            }
            if (MAIL_UTILIZADOR !== '') {
                self::cmd($fp, 'AUTH LOGIN', [334]);
                self::cmd($fp, base64_encode(MAIL_UTILIZADOR), [334]);
                self::cmd($fp, base64_encode(MAIL_SENHA), [235]);
            }
            self::cmd($fp, 'MAIL FROM:<' . MAIL_REMETENTE . '>', [250]);
            self::cmd($fp, "RCPT TO:<$para>", [250, 251]);
            self::cmd($fp, 'DATA', [354]);
            fwrite($fp, preg_replace('/^\./m', '..', $dados) . "\r\n.\r\n");   // "dot stuffing"
            self::esperar($fp, [250]);
            @fwrite($fp, "QUIT\r\n");
            return [true, ''];
        } catch (Throwable $e) {
            return [false, $e->getMessage()];
        } finally {
            fclose($fp);
        }
    }

    private static function cmd($fp, string $comando, array $codigos): string
    {
        fwrite($fp, $comando . "\r\n");
        return self::esperar($fp, $codigos);
    }

    private static function esperar($fp, array $codigos): string
    {
        $resp = '';
        while (($linha = fgets($fp, 515)) !== false) {
            $resp .= $linha;
            if (strlen($linha) < 4 || $linha[3] === ' ') break;
        }
        if ($resp === '') {
            throw new RuntimeException('Sem resposta do servidor SMTP (tempo esgotado).');
        }
        if (!in_array((int)substr($resp, 0, 3), $codigos, true)) {
            throw new RuntimeException('SMTP: ' . mb_substr(trim(preg_replace('/\s+/', ' ', $resp)), 0, 200));
        }
        return $resp;
    }
}
