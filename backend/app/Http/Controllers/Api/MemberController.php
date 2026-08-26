<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\MemberService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

/**
 * 会员控制器
 * 处理会员相关的HTTP请求
 */
class MemberController extends Controller
{
    protected $memberService;

    public function __construct(MemberService $memberService)
    {
        $this->memberService = $memberService;
    }

    /**
     * 获取会员列表
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $page = $request->get('page', 1);
            $perPage = $request->get('per_page', 10);

            $members = $this->memberService->getMembers($page, $perPage);

            return response()->json([
                'success' => true,
                'data' => $members,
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
     * 搜索会员
     */
    public function search(string $keyword): JsonResponse
    {
        try {
            $members = $this->memberService->searchMembers($keyword);

            return response()->json([
                'success' => true,
                'data' => $members,
                'message' => '搜索成功',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => '搜索失败：' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * 获取会员详情
     */
    public function show(int $id): JsonResponse
    {
        try {
            $member = \App\Models\Member::with(['bookings.course', 'transactions'])
                ->findOrFail($id);

            return response()->json([
                'success' => true,
                'data' => $member,
                'message' => '获取成功',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => '获取失败：' . $e->getMessage(),
            ], 404);
        }
    }

    /**
     * 创建会员
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:50',
            'phone' => 'required|string|max:20|unique:members,phone',
            'email' => 'nullable|email|max:100|unique:members,email',
            'gender' => 'nullable|in:male,female',
        ], [
            'name.required' => '姓名不能为空',
            'phone.required' => '手机号不能为空',
            'phone.unique' => '该手机号已被注册',
            'email.email' => '邮箱格式不正确',
            'email.unique' => '该邮箱已被注册',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        try {
            $member = $this->memberService->createMember($request->all());

            return response()->json([
                'success' => true,
                'data' => $member,
                'message' => '会员创建成功',
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => '创建失败：' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * 更新会员
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|required|string|max:50',
            'phone' => 'sometimes|required|string|max:20|unique:members,phone,' . $id,
            'email' => 'nullable|email|max:100|unique:members,email,' . $id,
            'gender' => 'nullable|in:male,female',
            'status' => 'nullable|in:0,1',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        try {
            $member = $this->memberService->updateMember($id, $request->all());

            return response()->json([
                'success' => true,
                'data' => $member,
                'message' => '更新成功',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => '更新失败：' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * 删除会员（软删除）
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $this->memberService->deleteMember($id);

            return response()->json([
                'success' => true,
                'message' => '删除成功',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => '删除失败：' . $e->getMessage(),
            ], 500);
        }
    }
}
