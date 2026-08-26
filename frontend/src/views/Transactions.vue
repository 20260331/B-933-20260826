<template>
  <div class="space-y-6">
    <div>
      <h2 class="text-3xl font-bold text-gray-900">交易记录</h2>
      <p class="text-gray-600 mt-1">查看会员充值和消费记录</p>
    </div>

    <div class="card">
      <div class="overflow-x-auto">
        <table class="w-full">
          <thead class="bg-gray-50">
            <tr>
              <th class="px-4 py-3 text-left text-sm font-semibold text-gray-900">会员姓名</th>
              <th class="px-4 py-3 text-left text-sm font-semibold text-gray-900">类型</th>
              <th class="px-4 py-3 text-left text-sm font-semibold text-gray-900">金额</th>
              <th class="px-4 py-3 text-left text-sm font-semibold text-gray-900">说明</th>
              <th class="px-4 py-3 text-left text-sm font-semibold text-gray-900">时间</th>
            </tr>
          </thead>
          <tbody class="divide-y">
            <tr v-for="transaction in transactions" :key="transaction.id" class="hover:bg-gray-50">
              <td class="px-4 py-3">{{ transaction.member?.name }}</td>
              <td class="px-4 py-3">
                <span :class="[
                  'px-2 py-1 rounded text-xs font-medium',
                  transaction.type === 'recharge' ? 'bg-green-100 text-green-800' : 'bg-orange-100 text-orange-800'
                ]">
                  {{ transaction.type === 'recharge' ? '充值' : '消费' }}
                </span>
              </td>
              <td class="px-4 py-3">
                <span :class="[
                  'font-semibold',
                  transaction.type === 'recharge' ? 'text-green-600' : 'text-orange-600'
                ]">
                  {{ transaction.type === 'recharge' ? '+' : '-' }}¥{{ transaction.amount }}
                </span>
              </td>
              <td class="px-4 py-3 text-gray-600">{{ transaction.description }}</td>
              <td class="px-4 py-3 text-gray-600">{{ formatDate(transaction.created_at) }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, inject } from 'vue'
import api from '../api'

const showToast = inject('showToast')
const transactions = ref([])

const loadTransactions = async () => {
  try {
    const response = await api.transactions.list({ per_page: 100 })
    transactions.value = response.data.data || []
  } catch (error) {
    showToast('加载交易记录失败', 'error')
  }
}

const formatDate = (dateString) => {
  return new Date(dateString).toLocaleString('zh-CN')
}

onMounted(() => {
  loadTransactions()
})
</script>
