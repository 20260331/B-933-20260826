<?php

namespace App\Exceptions;

/**
 * 业务规则校验异常
 *
 * 表示请求本身合法、但违反了业务规则（如容量低于已确认预约人数）。
 * Controller 层据此返回 422；数据库异常等非预期异常不属于此类，仍返回 500。
 */
class BusinessException extends \RuntimeException
{
    //
}
