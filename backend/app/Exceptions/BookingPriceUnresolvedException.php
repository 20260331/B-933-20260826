<?php

namespace App\Exceptions;

use App\Models\BookingPriceReview;

/**
 * 预约成交价无法自动确认异常
 *
 * 取消历史预约时若无法可靠确定成交价，抛出此异常并携带待人工处理记录，
 * 引导调用方走人工补录/确认成交价流程，而非静默阻塞。
 */
class BookingPriceUnresolvedException extends \Exception
{
    public function __construct(
        public readonly BookingPriceReview $review,
        string $message = '该预约成交价无法自动确认，已生成待人工处理记录，请补录成交价后再取消'
    ) {
        parent::__construct($message);
    }
}
