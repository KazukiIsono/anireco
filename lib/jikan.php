<?php
declare(strict_types=1);

function jikan_get_json(string $path, array $query = []): array {
    $base = "https://api.jikan.moe/v4";
    $url = $base . $path;
    if (!empty($query)) {
        $url .= "?" . http_build_query($query);
    }

    $ctx = stream_context_create([
        "http" => [
            "method" => "GET",
            "header" => "User-Agent: anireco-php/1.0\r\n",
            "timeout" => 10,
        ]
    ]);

    $raw = @file_get_contents($url, false, $ctx);
    if ($raw === false) {
        throw new RuntimeException("Jikan API request failed: " . $url);
    }

    $json = json_decode($raw, true);
    if (!is_array($json)) {
        throw new RuntimeException("Invalid JSON from Jikan: " . $url);
    }
    return $json;
}

function jikan_get_anime_genres(): array {
    // genresだけ取得（explicitは出さない）
    $json = jikan_get_json("/genres/anime", ["filter" => "genres"]);
    return $json["data"] ?? [];
}

/**
 * モード切替
 *  - popular : 人気（members多い順）からランダムページ抽選
 *  - minor   : マイナー（members少ない順）からランダムページ抽選
 *  - mix     : ソート指定なしでランダムページ抽選（疑似完全ランダム寄り）
 */
function jikan_search_anime_by_genre_mode(
    int $genreId,
    string $mode = "popular",
    int $maxPage = 20,
    int $limit = 25
): array {
    $limit = min(25, max(1, $limit));
    $page  = random_int(1, max(1, $maxPage));

    $q = [
        "genres" => $genreId,
        "page"   => $page,
        "limit"  => $limit,
        "sfw"    => "true",
    ];

    if ($mode === "popular") {
        $q["order_by"] = "members";
        $q["sort"]     = "desc";
    } elseif ($mode === "minor") {
        $q["order_by"] = "members";
        $q["sort"]     = "asc";
    } else { // mix
        // order_by / sort を付けない
    }

    $json = jikan_get_json("/anime", $q);
    return $json["data"] ?? [];
}
