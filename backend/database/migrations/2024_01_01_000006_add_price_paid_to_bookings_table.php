<?php

use App\Models\Booking;
use App\Models\Transaction;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    private const TIME_WINDOW_SECONDS = 10;

    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->decimal('price_paid', 10, 2)->nullable()->after('status')->comment('实际成交价格');
        });

        Booking::with('course')
            ->whereNull('price_paid')
            ->orderBy('id')
            ->chunkById(200, function ($bookings) {
                foreach ($bookings as $booking) {
                    $amount = $this->resolvePricePaid($booking);

                    if ($amount !== null && $amount > 0) {
                        $booking->price_paid = $amount;
                        $booking->save();
                    } else {
                        Log::warning('Booking price_paid backfill skipped: no matching consume transaction', [
                            'booking_id' => $booking->id,
                            'member_id' => $booking->member_id,
                            'course_id' => $booking->course_id,
                            'created_at' => $booking->created_at?->toDateTimeString(),
                        ]);
                    }
                }
            });
    }

    private function resolvePricePaid(Booking $booking): ?float
    {
        $course = $booking->course;
        if (!$course) {
            return null;
        }

        $windowStart = $booking->created_at?->copy()->subSeconds(self::TIME_WINDOW_SECONDS);
        $windowEnd = $booking->created_at?->copy()->addSeconds(self::TIME_WINDOW_SECONDS);

        if (!$windowStart || !$windowEnd) {
            return null;
        }

        $query = Transaction::where('member_id', $booking->member_id)
            ->where('type', 'consume')
            ->whereBetween('created_at', [$windowStart, $windowEnd]);

        $candidates = $query->get();

        if ($candidates->isEmpty()) {
            return null;
        }

        if ($candidates->count() === 1) {
            return (float) $candidates->first()->amount;
        }

        $narrowed = $candidates->filter(function ($txn) use ($course) {
            return $txn->description
                && str_contains($txn->description, $course->name);
        });

        if ($narrowed->count() === 1) {
            return (float) $narrowed->first()->amount;
        }

        $exactTime = $candidates->filter(function ($txn) use ($booking) {
            return $txn->created_at
                && $booking->created_at
                && $txn->created_at->eq($booking->created_at);
        });

        if ($exactTime->count() === 1) {
            return (float) $exactTime->first()->amount;
        }

        return null;
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn('price_paid');
        });
    }
};
