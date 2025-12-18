<?php
declare(strict_types=1);
require_once __DIR__ . '/lib/jikan.php';

try {
    $genres = jikan_get_anime_genres();
    $error = null;
} catch (Throwable $e) {
    $genres = [];
    $error = $e->getMessage();
}

function tone(int $id): array {
    return match ($id % 8) {
        0 => ['bg' => 'bg-blue-50',    'ring' => 'ring-blue-200',    'bar' => 'bg-blue-500'],
        1 => ['bg' => 'bg-emerald-50', 'ring' => 'ring-emerald-200', 'bar' => 'bg-emerald-500'],
        2 => ['bg' => 'bg-orange-50',  'ring' => 'ring-orange-200',  'bar' => 'bg-orange-500'],
        3 => ['bg' => 'bg-fuchsia-50', 'ring' => 'ring-fuchsia-200', 'bar' => 'bg-fuchsia-500'],
        4 => ['bg' => 'bg-cyan-50',    'ring' => 'ring-cyan-200',    'bar' => 'bg-cyan-500'],
        5 => ['bg' => 'bg-rose-50',    'ring' => 'ring-rose-200',    'bar' => 'bg-rose-500'],
        6 => ['bg' => 'bg-amber-50',   'ring' => 'ring-amber-200',   'bar' => 'bg-amber-500'],
        default => ['bg' => 'bg-slate-50', 'ring' => 'ring-slate-200','bar' => 'bg-slate-500'],
    };
}
?>
<!doctype html>
<html lang="ja">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Anime Picker</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-900">
  <main class="mx-auto w-full max-w-5xl px-4 py-8 sm:py-10">
    <header class="mb-6 sm:mb-8">
      <div class="flex items-center gap-3">
        <img
          src="assets/logo.png"
          alt="Anime Picker"
          class="mx-auto h-20 sm:h-24 w-auto"
        >
      </div>
      <p class="mt-2 text-sm sm:text-base text-slate-600">ジャンルを選ぶだけで、人気作から掘り出し物までランダムにおすすめします。</p>
      <p class="mt-2 text-sm sm:text-base text-slate-600">アニメ情報は Jikan API（MyAnimeList）を利用しています。</p>

    <?php if ($error): ?>
      <section class="rounded-2xl border border-rose-200 bg-white p-5 shadow-sm">
        <p class="font-medium text-rose-700">API取得に失敗：<?= htmlspecialchars($error) ?></p>
        <p class="mt-2 text-sm text-slate-600">時間をおいて更新してください。</p>
      </section>
    <?php else: ?>
      <form id="pickForm" action="result.php" method="get" class="rounded-2xl bg-white p-5 sm:p-6 shadow-sm ring-1 ring-black/5">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
          <div>
            <h2 class="text-base font-semibold">ジャンルを選択 >></h2>
            <p class="mt-1 text-sm text-slate-600">カードをクリックで選択</p>
          </div>

          <div class="grid w-full sm:w-auto grid-cols-2 gap-3 sm:flex sm:gap-4">
            <label class="block">
              <span class="block text-xs font-medium text-slate-600">傾向</span>
              <select name="mode"
                class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm outline-none focus:ring-4 focus:ring-black/10">
                <option value="popular" selected>人気作品</option>
                <option value="minor">マイナー作品</option>
              </select>
            </label>

            <label class="block">
              <span class="block text-xs font-medium text-slate-600">表示</span>
              <select name="n"
                class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm outline-none focus:ring-4 focus:ring-black/10">
                <option value="3" selected>3件</option>
                <option value="5">5件</option>
              </select>
            </label>
          </div>
        </div>

        <div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
          <?php foreach ($genres as $g): ?>
            <?php
              $id = (int)($g['mal_id'] ?? 0);
              $name = (string)($g['name'] ?? 'unknown');
              if ($id <= 0) continue;
              $inputId = 'genre_' . $id;
              $t = tone($id);
            ?>
            <div>
              <input id="<?= htmlspecialchars($inputId) ?>" name="genre" type="radio" value="<?= $id ?>" required class="peer sr-only">
              <label for="<?= htmlspecialchars($inputId) ?>"
                class="relative block cursor-pointer overflow-hidden rounded-2xl border border-slate-200 bg-white p-4 shadow-sm ring-1 ring-black/5
                       transition hover:-translate-y-0.5 hover:shadow-md
                       peer-checked:ring-2 peer-checked:ring-slate-900 peer-checked:ring-offset-2 peer-checked:ring-offset-white
                       focus-within:ring-2 focus-within:ring-slate-900">
                <span class="absolute left-0 top-0 h-full w-2 <?= $t['bar'] ?>"></span>
                <div class="absolute inset-0 <?= $t['bg'] ?> opacity-60"></div>

                <div class="relative flex items-start justify-between gap-3">
                  <div class="min-w-0">
                    <div class="truncate text-sm font-semibold tracking-tight"><?= htmlspecialchars($name) ?></div>
                  </div>
                  <div class="mt-0.5 h-2.5 w-2.5 rounded-full bg-slate-900/15 peer-checked:bg-slate-900"></div>
                </div>
              </label>
            </div>
          <?php endforeach; ?>
        </div>

        <div class="mt-6 flex flex-col items-center gap-2">
          <button id="submitBtn" type="submit"
            class="w-full max-w-xl rounded-2xl bg-slate-900 px-6 py-4 text-base font-semibold text-white shadow-lg shadow-slate-900/15
                   transition hover:-translate-y-0.5 hover:shadow-xl focus:outline-none focus:ring-4 focus:ring-black/15
                   disabled:cursor-not-allowed disabled:opacity-70">
            <span id="btnText">おススメ作品を表示</span>
            <span id="spinner" class="ml-3 hidden align-middle">
              <svg class="inline h-5 w-5 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor"
                      d="M4 12a8 8 0 018-8v2a6 6 0 00-6 6H4z"></path>
              </svg>
            </span>
          </button>
          <p class="text-xs text-slate-500">送信後は結果ページが表示されます</p>
        </div>
      </form>

      <script>
        const form = document.getElementById('pickForm');
        const btn = document.getElementById('submitBtn');
        const spinner = document.getElementById('spinner');
        form.addEventListener('submit', () => {
          btn.disabled = true;
          spinner.classList.remove('hidden');
        });
      </script>
    <?php endif; ?>
  </main>
</body>
</html>
