<?php

namespace App\Console\Commands;

use App\Services\ExpirySchedulerService;
use Illuminate\Console\Command;

class ProcessExpiredBookingsCommand extends Command
{
    protected $signature = 'booking:process-expired';

    protected $description = 'Periksa booking sementara yang melewati batas waktu pembayaran dan lepaskan slot secara idempoten';

    public function handle(ExpirySchedulerService $scheduler): int
    {
        $result = $scheduler->processExpiredBookings();

        $this->info(sprintf(
            'Scheduler selesai: diperiksa=%d, expired=%d, late_confirmed=%d, retained_pending=%d',
            $result['checked'],
            $result['expired'],
            $result['confirmed_late'],
            $result['retained_pending']
        ));

        return self::SUCCESS;
    }
}
