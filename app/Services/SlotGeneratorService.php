<?php

namespace App\Services;

use App\Models\JadwalSlot;
use App\Models\Lapangan;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;

class SlotGeneratorService
{
    /**
     * Generate hourly slots for a field across a date range without duplicating UK1.
     */
    public function generateForDateRange(Lapangan $lapangan, Carbon $startDate, Carbon $endDate): int
    {
        $created = 0;
        $openHour = (int) substr((string) $lapangan->jam_buka, 0, 2);
        $closeHour = (int) substr((string) $lapangan->jam_tutup, 0, 2);

        if ($closeHour <= $openHour) {
            return 0;
        }

        $period = CarbonPeriod::create($startDate->copy()->startOfDay(), $endDate->copy()->startOfDay());

        DB::transaction(function () use ($lapangan, $period, $openHour, $closeHour, &$created) {
            foreach ($period as $date) {
                $dateStr = $date->format('Y-m-d');

                for ($hour = $openHour; $hour < $closeHour; $hour++) {
                    $start = sprintf('%02d:00:00', $hour);
                    $end = sprintf('%02d:00:00', $hour + 1);

                    $exists = JadwalSlot::query()
                        ->where('id_lapangan', $lapangan->id_lapangan)
                        ->whereDate('tanggal', $dateStr)
                        ->where('jam_mulai', $start)
                        ->exists();

                    if (! $exists) {
                        JadwalSlot::query()->create([
                            'id_lapangan' => $lapangan->id_lapangan,
                            'tanggal' => $dateStr,
                            'jam_mulai' => $start,
                            'jam_selesai' => $end,
                            'harga_slot' => $lapangan->harga_per_jam,
                            'status_slot' => JadwalSlot::STATUS_TERSEDIA,
                        ]);
                        $created++;
                    }
                }
            }
        });

        return $created;
    }
}
