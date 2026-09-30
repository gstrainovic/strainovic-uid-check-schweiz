<?php
declare(strict_types=1);

namespace StrainovicIT\UidCheck;

/** HTTP-Transport für UidRegister über die WordPress-HTTP-API. */
final class WpTransport
{
    /**
     * @param list<string> $headers «Name: Wert»
     * @return array{status: int, body: string}
     */
    public function __invoke(string $url, array $headers, string $body): array
    {
        $kopf = [];
        foreach ($headers as $zeile) {
            [$name, $wert] = array_map('trim', explode(':', $zeile, 2)) + [1 => ''];
            $kopf[$name] = $wert;
        }
        $antwort = wp_remote_post($url, ['headers' => $kopf, 'body' => $body, 'timeout' => 8]);
        if (is_wp_error($antwort)) {
            return ['status' => 0, 'body' => ''];
        }

        return ['status' => (int) wp_remote_retrieve_response_code($antwort), 'body' => (string) wp_remote_retrieve_body($antwort)];
    }
}
