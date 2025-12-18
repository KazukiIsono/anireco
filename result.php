<?php
declare(strict_types=1);

require_once __DIR__ . '/lib/jikan.php';
require_once __DIR__ . '/lib/deepl.php';

$genreId = isset($_GET['genre']) ? (int)$_GET['genre'] : 0;
$mode = $_GET['mode'] ?? 'popular';
$n = isset($_GET['n']) ? max(1, min(10, (int)$_GET['n'])) : 3;

if ($genreId <= 0) {
    header('Location: index.php');
    exit;
}

if (!in_array($mode, ['popular', 'minor', 'mix'], true)) {
    $mode = 'popular';
}

$modeLabel = [
    'popular' => '人気作品',
    'minor'   => 'マイナー作品',
    'mix'     => 'ミックス',
][$mode] ?? $mode;

function h(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function badgeColor(string $mode): string {
    return match ($mode) {
        'popular' => 'bg-slate-900 text-white',
        'minor'   => 'bg-white text-slate-900 ring-1 ring-slate-200',
        default   => 'bg-slate-100 text-slate-700',
    };
}

function tone(int $id): array {
    return match ($id % 8) {
        0 => ['bar' => 'bg-blue-500',    'pill' => 'bg-blue-50'],
        1 => ['bar' => 'bg-emerald-500', 'pill' => 'bg-emerald-50'],
        2 => ['bar' => 'bg-orange-500',  'pill' => 'bg-orange-50'],
        3 => ['bar' => 'bg-fuchsia-500', 'pill' => 'bg-fuchsia-50'],
        4 => ['bar' => 'bg-cyan-500',    'pill' => 'bg-cyan-50'],
        5 => ['bar' => 'bg-rose-500',    'pill' => 'bg-rose-50'],
        6 => ['bar' => 'bg-amber-500',   'pill' => 'bg-amber-50'],
        default => ['bar' => 'bg-slate-500', 'pill' => 'bg-slate-50'],
    };
}

function translateSynopsis(?string $synopsis): string {
    $synopsis = is_string($synopsis) ? trim($synopsis) : '';
    if ($synopsis === '') return '';

    try {
        $short = mb_substr($synopsis, 0, 900);
        return deepl_translate_to_ja($short);
    } catch (Throwable $e) {
        return '';
    }
}

$error = null;
$genreName = null;
$picked = [];

try {
    $genres = jikan_get_anime_genres();
    foreach ($genres as $g) {
        if ((int)($g['mal_id'] ?? 0) === $genreId) {
            $genreName = (string)($g['name'] ?? null);
            break;
        }
    }

    $candidates = [];
    for ($i = 0; $i < 3; $i++) {
        $candidates = jikan_search_anime_by_genre_mode($genreId, $mode, 20, 25);

        if ($mode === 'minor') {
          $filtered = array_values(array_filter($candidates, function ($a) {
              if (!isset($a['score']) || $a['score'] === null) return false;

              $type = (string)($a['type'] ?? '');
              if ($type === 'Music') return false; // MV/OP/ED/PVの温床

              $title = (string)($a['title'] ?? '');
              // CM / OP / ED / MV / PV だけ弾く（表記ゆれに弱いので軽め）
              if (preg_match('/\b(?:CM|OP|ED|MV|PV)\b/i', $title)) return false;

              return true;
          }));

          // 保険：全滅したら「Musicだけ弾く」まで緩める（0件地獄回避）
          if (count($filtered) === 0) {
              $filtered = array_values(array_filter($candidates, function ($a) {
                  if (!isset($a['score']) || $a['score'] === null) return false;
                  return (string)($a['type'] ?? '') !== 'Music';
              }));
          }

          // さらに保険：それでも0件なら、スコア条件も外してとにかく出す
          if (count($filtered) === 0) {
              $filtered = $candidates;
          }

          $candidates = $filtered;
      }
        if (count($candidates) > 0) break;
        usleep(250000);
    }

    if (count($candidates) === 0) {
        throw new RuntimeException('候補が見つかりませんでした。もう一度試してください。');
    }

    shuffle($candidates);
    $picked = array_slice($candidates, 0, min($n, count($candidates)));

} catch (Throwable $e) {
    $error = $e->getMessage();
}

$t = tone($genreId);
?>
<!doctype html>
<html lang="ja">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>おすすめ結果</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-900">
  <main class="mx-auto w-full max-w-6xl px-4 py-8 sm:py-10">
    <div class="mb-6 flex items-center justify-between">
      <a href="index.php"
         class="inline-flex items-center gap-2 rounded-xl bg-white px-3 py-2 text-sm font-medium text-slate-700 shadow-sm ring-1 ring-black/5 hover:-translate-y-0.5 hover:shadow-md transition">
        <span aria-hidden="true">←</span> もどる
      </a>

      <div class="flex flex-wrap items-center justify-end gap-2">
        <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold <?= $t['pill'] ?> ring-1 ring-slate-200">
          ジャンル：<?= h($genreName ?? ('ID ' . (string)$genreId)) ?>
        </span>
        <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold <?= badgeColor($mode) ?>">
          <?= h($modeLabel) ?>
        </span>
        <span class="hidden sm:inline-flex items-center rounded-full bg-white px-3 py-1 text-xs font-semibold text-slate-700 ring-1 ring-slate-200">
          <?= (int)$n ?>件
        </span>
      </div>
    </div>

    <header class="mb-7">
      <h1 class="text-2xl sm:text-3xl font-semibold tracking-tight">
        おすすめ（ランダム<?= (int)$n ?>件）
      </h1>
      <p class="mt-2 text-sm text-slate-600">
        カードのタイトルからMyAnimeListを開けます。
      </p>
    </header>

    <?php if ($error): ?>
      <section class="rounded-2xl border border-rose-200 bg-white p-5 shadow-sm">
        <p class="font-medium text-rose-700"><?= h($error) ?></p>
        <p class="mt-2 text-sm text-slate-600">条件を変えて再試行してください。</p>
      </section>
    <?php else: ?>
      <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
        <?php foreach ($picked as $a): ?>
          <?php
            $title = (string)($a['title'] ?? 'unknown');
            $url   = $a['url'] ?? null;
            $img   = $a['images']['jpg']['image_url'] ?? null;

            $score = $a['score'] ?? null;
            $eps   = $a['episodes'] ?? null;
            $rating = (string)($a['rating'] ?? '');

            $synopsisJa = translateSynopsis($a['synopsis'] ?? '');
          ?>

          <article class="group overflow-hidden rounded-3xl bg-white shadow-sm ring-1 ring-black/5 transition hover:-translate-y-0.5 hover:shadow-md">
            <div class="relative">
              <div class="absolute left-0 top-0 h-full w-2.5 <?= $t['bar'] ?>"></div>

              <?php if ($img): ?>
                <img src="<?= h((string)$img) ?>" alt=""
                     class="w-full aspect-[2/3] object-contain bg-slate-100">
              <?php else: ?>
                <div class="w-full aspect-[2/3] bg-gradient-to-br from-slate-100 to-slate-200"></div>
              <?php endif; ?>

              <div class="absolute inset-x-0 bottom-0 h-20 bg-gradient-to-t from-black/35 to-transparent"></div>
            </div>

            <div class="p-5">
              <h2 class="text-lg font-semibold leading-snug tracking-tight">
                <?php if (is_string($url) && $url !== ''): ?>
                  <a href="<?= h($url) ?>" target="_blank" rel="noopener"
                     class="hover:underline underline-offset-4">
                    <?= h($title) ?>
                  </a>
                <?php else: ?>
                  <?= h($title) ?>
                <?php endif; ?>
              </h2>

              <div class="mt-3 flex flex-wrap gap-2">
                <span class="inline-flex items-center rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-700">
                  Score: <?= h((string)$score) ?>
                </span>
                <span class="inline-flex items-center rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-700">
                  Episodes: <?= h((string)$eps) ?>
                </span>
                <?php if ($rating !== ''): ?>
                  <span class="inline-flex items-center rounded-full bg-white px-3 py-1 text-xs font-medium text-slate-700 ring-1 ring-slate-200">
                    <?= h($rating) ?>
                  </span>
                <?php endif; ?>
              </div>

              <?php if ($synopsisJa !== ''): ?>
                <details class="mt-4">
                  <summary class="cursor-pointer select-none text-sm font-semibold text-slate-900 hover:text-slate-950">
                    あらすじ(日本語翻訳)
                  </summary>
                  <p class="mt-2 text-sm leading-relaxed text-slate-700">
                    <?= nl2br(h($synopsisJa)) ?>
                  </p>
                </details>
              <?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
      </div>

      <div class="mt-9 flex items-center justify-center">
        <a href="index.php"
           class="inline-flex items-center justify-center rounded-2xl bg-slate-900 px-7 py-3.5 text-sm font-semibold text-white shadow-lg shadow-slate-900/15 transition hover:-translate-y-0.5 hover:shadow-xl">
          もう一回えらぶ
        </a>
      </div>
    <?php endif; ?>
  </main>
</body>
</html>
