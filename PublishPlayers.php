<?php

namespace App\Console\Commands;

use App\Models\Player;
use Illuminate\Console\Command;

class PublishPlayers extends Command
{
    protected $signature = 'sdtoun:players:publish
        {--all : كل السجلات المطابقة لحالة الهدف}
        {--id=* : معرّفات WarEra محددة}
        {--country= : دولة محددة}
        {--unpublish : إلغاء النشر بدل النشر}
        {--confirm : تنفيذ فعلي. بدونه يعرض العدد فقط}';

    protected $description = 'نشر أو إلغاء نشر لاعبين في SDTOUN API (يغيّر is_public)';

    public function handle(): int
    {
        $ids = array_values(array_filter((array) $this->option('id')));
        $country = $this->option('country');

        if (!$this->option('all') && !$ids && !$country) {
            $this->error('حدّد --all أو --id=... أو --country=...');
            return self::INVALID;
        }

        $publish = !$this->option('unpublish');

        $query = Player::query()->where('is_public', !$publish);
        if ($ids) {
            $query->whereIn('warera_id', $ids);
        }
        if ($country) {
            $query->where('country', $country);
        }

        $count = (clone $query)->count();
        $verb = $publish ? 'نشر' : 'إلغاء نشر';
        $this->info("السجلات المطابقة لعملية {$verb}: {$count}");

        if (!$this->option('confirm')) {
            $this->warn('معاينة فقط. أضف --confirm للتنفيذ.');
            return self::SUCCESS;
        }

        $affected = $query->update(['is_public' => $publish]);
        $this->info("تم: {$affected} سجل.");

        return self::SUCCESS;
    }
}
