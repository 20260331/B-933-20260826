<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Course;
use App\Models\Member;
use App\Models\Transaction;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MigrationBackfillTest extends TestCase
{
    use DatabaseMigrations;

    private BookingService $bookingService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bookingService = new BookingService();
    }

    private function loadMigration()
    {
        return require database_path(
            'migrations/2024_01_01_000006_add_price_paid_to_bookings_table.php'
        );
    }

    private function createMember(float $balance = 1000.00): Member
    {
        return Member::create([
            'name' => '迁移测试会员',
            'phone' => '138' . rand(10000000, 99999999),
            'email' => 'mig' . rand(1, 99999) . '@example.com',
            'gender' => 'male',
            'balance' => $balance,
            'status' => 1,
        ]);
    }

    private function createCourse(float $price = 100.00): Course
    {
        return Course::create([
            'name' => '历史课程',
            'instructor' => '李教练',
            'capacity' => 10,
            'price' => $price,
            'schedule_time' => now()->addDays(3),
            'duration' => 60,
        ]);
    }

    public function test_migration_backfills_price_from_consume_transaction_after_course_price_changed(): void
    {
        $oldPrice = 180.00;
        $newPrice = 350.00;

        $course = $this->createCourse($oldPrice);
        $member = $this->createMember(1000);
        $initialBalance = (float) $member->balance;

        $migration = $this->loadMigration();
        $migration->down();

        $this->assertFalse(Schema::hasColumn('bookings', 'price_paid'));

        $now = now();
        DB::table('bookings')->insert([
            'member_id' => $member->id,
            'course_id' => $course->id,
            'status' => 'confirmed',
            'booked_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $bookingId = (int) DB::getPdo()->lastInsertId();

        DB::table('transactions')->insert([
            'member_id' => $member->id,
            'type' => 'consume',
            'amount' => $oldPrice,
            'description' => "预约课程：{$course->name}",
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('members')
            ->where('id', $member->id)
            ->update(['balance' => $initialBalance - $oldPrice]);

        DB::table('courses')
            ->where('id', $course->id)
            ->update(['price' => $newPrice]);

        $migration->up();

        $this->assertTrue(Schema::hasColumn('bookings', 'price_paid'));

        $rawPrice = DB::table('bookings')->where('id', $bookingId)->value('price_paid');
        $this->assertNotNull($rawPrice, '迁移应回填 price_paid');
        $this->assertEquals(
            $oldPrice,
            (float) $rawPrice,
            'price_paid 必须从历史 consume 流水恢复，不得使用当前课程价'
        );
        $this->assertNotEquals($newPrice, (float) $rawPrice);

        $cancelledBooking = $this->bookingService->cancelBooking($bookingId);
        $member->refresh();

        $this->assertEquals($oldPrice, (float) $cancelledBooking->price_paid);
        $this->assertEquals(
            $initialBalance,
            (float) $member->balance,
            '迁移后取消预约，应按旧成交价退款，余额完全恢复'
        );

        $refundTxn = Transaction::where('member_id', $member->id)
            ->where('type', 'refund')
            ->first();
        $this->assertNotNull($refundTxn, '应存在 refund 退款流水');
        $this->assertEquals($oldPrice, (float) $refundTxn->amount);
        $this->assertNotEquals($newPrice, (float) $refundTxn->amount);
    }

    public function test_migration_leaves_null_when_no_matching_consume_and_refund_is_refused(): void
    {
        $course = $this->createCourse(200.00);
        $member = $this->createMember(1000);

        $migration = $this->loadMigration();
        $migration->down();

        $now = now();
        DB::table('bookings')->insert([
            'member_id' => $member->id,
            'course_id' => $course->id,
            'status' => 'confirmed',
            'booked_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $bookingId = (int) DB::getPdo()->lastInsertId();

        DB::table('transactions')->insert([
            'member_id' => $member->id,
            'type' => 'consume',
            'amount' => 999.00,
            'description' => '无关消费记录',
            'created_at' => $now->copy()->subDays(5),
            'updated_at' => $now->copy()->subDays(5),
        ]);

        $migration->up();

        $rawPrice = DB::table('bookings')->where('id', $bookingId)->value('price_paid');
        $this->assertNull(
            $rawPrice,
            '无法可靠匹配 consume 流水时，price_paid 必须保持 null，不得伪造成课程价'
        );

        $member->refresh();
        $balanceBefore = (float) $member->balance;

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('成交价格缺失或异常');

        try {
            $this->bookingService->cancelBooking($bookingId);
        } catch (\Exception $e) {
            $member->refresh();
            $booking = Booking::find($bookingId);

            $this->assertEquals('confirmed', $booking->status, '预约状态不应改变');
            $this->assertEquals($balanceBefore, (float) $member->balance, '余额不应改变');
            $this->assertEquals(
                0,
                Transaction::where('member_id', $member->id)->where('type', 'refund')->count(),
                '不得产生退款流水'
            );
            throw $e;
        }
    }
}
