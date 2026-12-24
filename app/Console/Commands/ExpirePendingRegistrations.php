<?php
namespace App\Console\Commands;
use App\Services\ExpirePendingService;
use Illuminate\Console\Command;
class ExpirePendingRegistrations extends Command{
 protected $signature='soirra:expire-pending';
 protected $description='Cancel pending registrations older than 30 minutes, release inventory/seats, abandon payments';
 public function handle():int{ $count=app(ExpirePendingService::class)->expireAll(); $this->info("Expired {$count} pending registration(s)."); return self::SUCCESS; }
}
