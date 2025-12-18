<?php
declare(strict_types=1);
require_once __DIR__ . "/config.php";

/**
 * DeepLで英語→日本語に翻訳（POST + Authorizationヘッダ） :contentReference[oaicite:4]{index=4}
 */
function deepl_translate_to_ja(string $text): string {
    $text = trim($text);
    if ($text === "") return "";

    $endpoint = rtrim(DEEPL_BASE_URL, "/") . "/v2/translate";

    $postFields = http_build_query([
        "text" => $text,
        "target_lang" => "JA",
        // 必要なら "source_lang" => "EN"
    ]);

    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $postFields,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_HTTPHEADER => [
            "Authorization: DeepL-Auth-Key " . DEEPL_AUTH_KEY, // ヘッダ認証 :contentReference[oaicite:5]{index=5}
            "Content-Type: application/x-www-form-urlencoded",
        ],
    ]);

    $raw = curl_exec($ch);
    if ($raw === false) {
        $err = curl_error($ch);
        curl_close($ch);
        throw new RuntimeException("DeepL request failed: " . $err);
    }
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $json = json_decode($raw, true);
    if ($status < 200 || $status >= 300 || !is_array($json)) {
        throw new RuntimeException("DeepL error (HTTP $status): " . $raw);
    }

    $translated = $json["translations"][0]["text"] ?? null;
    if (!is_string($translated)) {
        throw new RuntimeException("DeepL response missing translations: " . $raw);
    }
    return $translated;
}
