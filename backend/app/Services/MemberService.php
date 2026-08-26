<?php

namespace App\Services;

use App\Models\Member;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 会员服务类
 * 封装会员相关的业务逻辑
 */
class MemberService
{
    /**
     * 获取分页的会员列表
     */
    public function getMembers(int $page = 1, int $perPage = 10)
    {
        return Member::orderBy('created_at', 'desc')
            ->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * 搜索会员
     */
    public function searchMembers(string $keyword)
    {
        return Member::where('name', 'like', "%{$keyword}%")
            ->orWhere('phone', 'like', "%{$keyword}%")
            ->orWhere('email', 'like', "%{$keyword}%")
            ->get();
    }

    /**
     * 创建会员
     */
    public function createMember(array $data): Member
    {
        try {
            $member = Member::create([
                'name' => $data['name'],
                'phone' => $data['phone'],
                'email' => $data['email'] ?? null,
                'gender' => $data['gender'] ?? 'male',
                'balance' => 0.00,
                'status' => 1,
            ]);

            Log::info('Member created', ['member_id' => $member->id, 'name' => $member->name]);

            return $member;
        } catch (\Exception $e) {
            Log::error('Failed to create member', ['error' => $e->getMessage(), 'data' => $data]);
            throw $e;
        }
    }

    /**
     * 更新会员信息
     */
    public function updateMember(int $id, array $data): Member
    {
        $member = Member::findOrFail($id);

        $member->update([
            'name' => $data['name'] ?? $member->name,
            'phone' => $data['phone'] ?? $member->phone,
            'email' => $data['email'] ?? $member->email,
            'gender' => $data['gender'] ?? $member->gender,
            'status' => $data['status'] ?? $member->status,
        ]);

        Log::info('Member updated', ['member_id' => $member->id]);

        return $member->fresh();
    }

    /**
     * 软删除会员
     */
    public function deleteMember(int $id): bool
    {
        $member = Member::findOrFail($id);
        $result = $member->delete();

        Log::info('Member deleted', ['member_id' => $id]);

        return $result;
    }

    /**
     * 充值
     */
    public function recharge(int $memberId, float $amount, string $description = '账户充值'): Member
    {
        return DB::transaction(function () use ($memberId, $amount, $description) {
            $member = Member::lockForUpdate()->findOrFail($memberId);

            // 增加余额
            $member->balance += $amount;
            $member->save();

            // 记录交易
            $member->transactions()->create([
                'type' => 'recharge',
                'amount' => $amount,
                'description' => $description,
            ]);

            Log::info('Member recharged', [
                'member_id' => $memberId,
                'amount' => $amount,
                'new_balance' => $member->balance,
            ]);

            return $member->fresh();
        });
    }
}
