<?php

use App\Services\PublicCatalogService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('catalog:clear', function (PublicCatalogService $catalog): void {
    $cleared = $catalog->clearCache();
    $this->info("Đã xóa {$cleared} mục cache catalog công khai.");
})->purpose('Xóa cache dữ liệu catalog công khai từ API');
