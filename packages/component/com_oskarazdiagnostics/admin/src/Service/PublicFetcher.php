<?php
declare(strict_types=1);

namespace Oskaraz\Component\OskarazDiagnostics\Administrator\Service;

defined('_JEXEC') or die;

/** Anonymous, same-origin requests; redirects are checked and public DNS is pinned per hop. */
final class PublicFetcher
{
    public function __construct(private string $root)
    {
    }

    public function absolute(string $reference, ?string $base = null): string
    {
        $base ??= $this->root;
        $reference = trim($reference);
        if (preg_match('~^https?://~i', $reference)) {
            return $reference;
        }
        $parts = parse_url($base);
        $origin = $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
        if (str_starts_with($reference, '//')) {
            return $parts['scheme'] . ':' . $reference;
        }
        if (str_starts_with($reference, '?')) {
            return $origin . ($parts['path'] ?? '/') . $reference;
        }
        return $origin . (str_starts_with($reference, '/') ? $reference : rtrim(str_replace('\\', '/', dirname($parts['path'] ?? '/')), '/') . '/' . $reference);
    }

    public function validate(string $url): array
    {
        $target = parse_url($url);
        $root = parse_url($this->root);
        if (!$target || preg_match('/[\x00-\x20\\\\]/', $url)
            || !in_array(strtolower($target['scheme'] ?? ''), ['http', 'https'], true)
            || strtolower($target['host'] ?? '') !== strtolower($root['host'] ?? '')
            || strtolower($target['scheme'] ?? '') !== strtolower($root['scheme'] ?? '')
            || ($target['port'] ?? (($target['scheme'] ?? '') === 'https' ? 443 : 80)) !== ($root['port'] ?? ($root['scheme'] === 'https' ? 443 : 80))
            || isset($target['user']) || isset($target['pass'])
        ) {
            throw new \RuntimeException('Tikrinami tik šios svetainės to paties protokolo, domeno ir prievado adresai.');
        }
        $path = rawurldecode($target['path'] ?? '/');
        if (preg_match('~/(administrator|installation|api)(/|$)~i', $path) || str_contains($path, '..')) {
            throw new \RuntimeException('Administravimo, API ir netaisyklingi keliai netikrinami.');
        }
        return $target;
    }

    public function get(string $url): array
    {
        if (!function_exists('curl_init')) {
            throw new \RuntimeException('Patikrai reikalingas PHP cURL modulis.');
        }
        $chain = [];
        for ($hop = 0; $hop < 4; $hop++) {
            $parts = $this->validate($url);
            $host = $parts['host'];
            $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);
            if (!$ips) {
                throw new \RuntimeException('Nepavyko išspręsti domeno IPv4 adreso. Patikra neatlikta.');
            }
            foreach ($ips as $ip) {
                if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    throw new \RuntimeException('Vidinių ir rezervuotų IP adresų užklausos neleidžiamos.');
                }
            }
            $body = '';
            $headers = [];
            $tooLarge = false;
            $curl = curl_init($url);
            curl_setopt_array($curl, [
                CURLOPT_FOLLOWLOCATION => false, CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_TIMEOUT => 10,
                CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS, CURLOPT_PROXY => '',
                CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_RESOLVE => [$host . ':' . ($parts['port'] ?? ($parts['scheme'] === 'https' ? 443 : 80)) . ':' . $ips[0]],
                CURLOPT_USERAGENT => 'OskarazDiagnostic/0.1.0 (anonymous administrator-requested audit)',
                CURLOPT_HTTPHEADER => ['Accept: text/html, application/xml, text/xml, text/plain'],
                CURLOPT_ENCODING => '',
                CURLOPT_WRITEFUNCTION => static function ($handle, string $chunk) use (&$body, &$tooLarge): int {
                    if (strlen($body) + strlen($chunk) > 3 * 1024 * 1024) {
                        $tooLarge = true;
                        return 0;
                    }
                    $body .= $chunk;
                    return strlen($chunk);
                },
                CURLOPT_HEADERFUNCTION => static function ($handle, string $line) use (&$headers): int {
                    if (str_starts_with($line, 'HTTP/')) {
                        $headers = [];
                    } elseif (str_contains($line, ':')) {
                        [$name, $value] = explode(':', $line, 2);
                        $headers[strtolower(trim($name))][] = trim($value);
                    }
                    return strlen($line);
                },
            ]);
            $ok = curl_exec($curl);
            $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
            $error = curl_error($curl);
            curl_close($curl);
            if ($ok === false) {
                throw new \RuntimeException($tooLarge ? 'Atsakas viršija 3 MB ribą.' : 'Nepavyko patikrinti: ' . $error);
            }
            $chain[] = ['url' => $url, 'status' => $status];
            if ($status >= 300 && $status < 400 && isset($headers['location'][0])) {
                $url = $this->absolute($headers['location'][0], $url);
                continue;
            }
            return compact('url', 'status', 'headers', 'body', 'chain');
        }
        throw new \RuntimeException('Peradresavimo ciklas arba daugiau nei 3 peradresavimai.');
    }
}
