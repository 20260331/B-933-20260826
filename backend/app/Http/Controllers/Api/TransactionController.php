<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Services\MemberService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

/**
 * 交易控制器
 * 处理交易相关的HTTP请求
 */
class TransactionController extends Controller
{
    protected $memberService;

    public function __construct(MemberService $memberService)
    {
        $this->memberService = $memberService;
    }

    /**
     * 获取所有交易记录
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $query = Transaction::with(['member:id,name,phone']);

            // 按类型筛选
            if ($request->has('type')) {
                $query->where('type', $request->type);
            }

            // 按时间筛选
            if ($request->has('start_date')) {
                $query->where('created_at', '>=', $request->start_date);
            }
            if ($request->has('end_date')) {
                $query->where('created_at', '<=', $request->end_date);
            }

            $transactions = $query->orderBy('created_at', 'desc')
                ->paginate($request->get('per_page', 10));

            return response()->json([
                'success' => true,
                'data' => $transactions,
                'message' => '获取成功',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => '获取失败：' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * 获取指定会员的交易记录
     */
    public function getByMember(int $memberId): JsonResponse
    {
        try {
            $transactions = Transaction::where('member_id', $memberId)
                ->orderBy('created_at', 'desc')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $transactions,
                'message' => '获取成功',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => '获取失败：' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * 会员充值
     */
    public function recharge(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'member_id' => 'required|integer|exists:members,id',
            'amount' => 'required|numeric|min:0.01',
            'description' => 'nullable|string|max:255',
        ], [
            'member_id.required' => '会员ID不能为空',
            'member_id.exists' => '会员不存在',
            'amount.required' => '充值金额不能为空',
            'amount.numeric' => '充值金额必须为数字',
            'amount.min' => '充值金额必须大于0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        try {
            $member = $this->memberService->recharge(
                $request->member_id,
                $request->amount,
                $request->description ?? '账户充值'
            );

            return response()->json([
                'success' => true,
                'data' => $member,
                'message' => '充值成功',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => '充值失败：' . $e->getMessage(),
            ], 500);
        }
    }
}
