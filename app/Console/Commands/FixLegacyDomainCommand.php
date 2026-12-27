<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Src\Pages\Infrastructure\Persistence\Models\PageModel;

/**
 * Replaces old origins baked into pages' QR data (content URL and image URL) with APP_URL.
 * Needed after moving hosts (Render, Vercel → alwaysdata). Safe to run repeatedly.
 *
 *   php artisan pages:fix-domain
 *   php artisan pages:fix-domain --from=https://old-app.vercel.app --from=https://other.onrender.com
 */
class FixLegacyDomainCommand extends Command
{
    protected $signature = 'pages:fix-domain {--from=* : Old origin(s) to replace, e.g. https://old.onrender.com}';

    protected $description = 'Replace old domains baked into existing pages\' QR data with APP_URL';

    public function handle(): int
    {
        $new = rtrim((string) config('app.url'), '/');
        $olds = $this->option('from') ?: ['https://qrcanvas-platform.onrender.com'];
        $olds = array_values(array_filter(
            array_map(fn ($o) => rtrim((string) $o, '/'), $olds),
            fn ($o) => $o !== '' && $o !== $new,
        ));

        if ($new === '' || $olds === []) {
            $this->error('APP_URL is not set, or there is nothing different to replace — aborting.');

            return self::FAILURE;
        }

        $search = [];
        $replace = [];
        foreach ($olds as $old) {
            array_push($search, $old, urlencode($old));
            array_push($replace, $new, urlencode($new));
        }

        $fixedCount = 0;

        PageModel::query()->whereNotNull('canvases')->each(function (PageModel $page) use ($search, $replace, &$fixedCount) {
            $json = json_encode($page->canvases, JSON_UNESCAPED_SLASHES);
            $fixed = str_replace($search, $replace, $json);

            if ($fixed !== $json) {
                $page->canvases = json_decode($fixed, true);
                $page->save();
                $fixedCount++;
                $this->line("Fixed: {$page->uuid}");
            }
        });

        $this->info("Done. Fixed {$fixedCount} page(s).");

        return self::SUCCESS;
    }
}
