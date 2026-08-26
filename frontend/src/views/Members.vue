<template>
  <div class="space-y-6">
    <!-- 页面标题和操作 -->
    <div class="flex justify-between items-center">
      <div>
        <h2 class="text-3xl font-bold text-gray-900">会员管理</h2>
        <p class="text-gray-600 mt-1">管理健身房会员信息和账户</p>
      </div>
      <button @click="showAddModal = true" class="btn btn-primary">
        <svg class="w-5 h-5 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
        </svg>
        添加会员
      </button>
    </div>

    <!-- 搜索栏 -->
    <div class="card">
      <input 
        v-model="searchKeyword" 
        @input="handleSearch"
        type="text" 
        placeholder="搜索会员（姓名/手机/邮箱）..." 
        class="input"
      />
    </div>

    <!-- 会员列表 -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
      <div v-for="member in members" :key="member.id" class="card hover:scale-105">
        <div class="flex justify-between items-start mb-4">
          <div>
            <h3 class="text-xl font-semibold text-gray-900">{{ member.name }}</h3>
            <span :class="[
              'inline-block px-2 py-1 rounded text-xs font-medium mt-2',
              member.status === 1 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'
            ]">
              {{ member.status === 1 ? '正常' : '停用' }}
            </span>
          </div>
          <span :class="[
            'w-12 h-12 rounded-full flex items-center justify-center text-white font-bold text-lg',
            member.gender === 'male' ? 'bg-blue-500' : 'bg-pink-500'
          ]">
            {{ member.gender === 'male' ? '男' : '女' }}
          </span>
        </div>

        <div class="space-y-2 text-sm text-gray-600">
          <div class="flex items-center">
            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
            </svg>
            {{ member.phone }}
          </div>
          <div v-if="member.email" class="flex items-center">
            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
            </svg>
            {{ member.email }}
          </div>
        </div>

        <div class="mt-4 pt-4 border-t border-gray-200">
          <div class="flex justify-between items-center">
            <div>
              <span class="text-gray-600 text-sm">账户余额</span>
              <p class="text-2xl font-bold text-primary-600">¥{{ member.balance }}</p>
            </div>
            <div class="flex space-x-2">
              <button @click="openRechargeModal(member)" class="px-3 py-1 bg-green-500 text-white rounded-lg hover:bg-green-600 transition-colors text-sm">
                充值
              </button>
              <button @click="editMember(member)" class="px-3 py-1 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition-colors text-sm">
                编辑
              </button>
              <button @click="deleteMember(member.id)" class="px-3 py-1 bg-red-500 text-white rounded-lg hover:bg-red-600 transition-colors text-sm">
                删除
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- 添加/编辑会员模态框 -->
    <div v-if="showAddModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50" @click.self="showAddModal = false">
      <div class="bg-white rounded-xl p-8 max-w-md w-full mx-4">
        <h3 class="text-2xl font-bold mb-6">{{ editingMember ? '编辑会员' : '添加会员' }}</h3>
        <form @submit.prevent="saveMember" class="space-y-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">姓名 *</label>
            <input v-model="formData.name" type="text" required class="input" placeholder="请输入姓名" />
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">手机号 *</label>
            <input v-model="formData.phone" type="tel" required class="input" placeholder="请输入手机号" />
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">邮箱</label>
            <input v-model="formData.email" type="email" class="input" placeholder="请输入邮箱" />
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">性别</label>
            <select v-model="formData.gender" class="input">
              <option value="male">男</option>
              <option value="female">女</option>
            </select>
          </div>
          <div class="flex space-x-3 pt-4">
            <button type="submit" class="flex-1 btn btn-primary">保存</button>
            <button type="button" @click="showAddModal = false" class="flex-1 btn btn-secondary">取消</button>
          </div>
        </form>
      </div>
    </div>

    <!-- 充值模态框 -->
    <div v-if="showRechargeModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50" @click.self="showRechargeModal = false">
      <div class="bg-white rounded-xl p-8 max-w-md w-full mx-4">
        <h3 class="text-2xl font-bold mb-6">会员充值</h3>
        <div class="mb-4 p-4 bg-gray-50 rounded-lg">
          <p class="text-sm text-gray-600">会员姓名</p>
          <p class="text-lg font-semibold">{{ selectedMember?.name }}</p>
          <p class="text-sm text-gray-600 mt-2">当前余额</p>
          <p class="text-2xl font-bold text-primary-600">¥{{ selectedMember?.balance }}</p>
        </div>
        <form @submit.prevent="handleRecharge" class="space-y-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">充值金额 *</label>
            <input v-model.number="rechargeAmount" type="number" step="0.01" min="0.01" required class="input" placeholder="请输入充值金额" />
          </div>
          <div class="flex space-x-3 pt-4">
            <button type="submit" class="flex-1 btn btn-primary">确认充值</button>
            <button type="button" @click="showRechargeModal = false" class="flex-1 btn btn-secondary">取消</button>
          </div>
        </form>
      </div>
    </div>

    <!-- 删除确认对话框 -->
    <ConfirmDialog
      :show="showDeleteConfirm"
      title="删除会员"
      message="确定要删除这个会员吗？删除后数据无法恢复。"
      type="danger"
      confirm-text="删除"
      cancel-text="取消"
      @confirm="confirmDelete"
      @cancel="showDeleteConfirm = false"
    />
  </div>
</template>

<script setup>
import { ref, onMounted, inject } from 'vue'
import api from '../api'
import ConfirmDialog from '../components/ConfirmDialog.vue'

const showToast = inject('showToast')
const members = ref([])
const searchKeyword = ref('')
const showAddModal = ref(false)
const showRechargeModal = ref(false)
const showDeleteConfirm = ref(false)
const editingMember = ref(null)
const selectedMember = ref(null)
const memberToDelete = ref(null)
const rechargeAmount = ref('')

const formData = ref({
  name: '',
  phone: '',
  email: '',
  gender: 'male'
})

const loadMembers = async () => {
  try {
    const response = await api.members.list({ per_page: 100 })
    members.value = response.data.data || []
  } catch (error) {
    showToast('加载会员列表失败', 'error')
  }
}

const handleSearch = async () => {
  if (!searchKeyword.value.trim()) {
    await loadMembers()
    return
  }
  try {
    const response = await api.members.search(searchKeyword.value)
    members.value = response.data || []
  } catch (error) {
    showToast('搜索失败', 'error')
  }
}

const saveMember = async () => {
  try {
    if (editingMember.value) {
      await api.members.update(editingMember.value.id, formData.value)
      showToast('会员信息更新成功')
    } else {
      await api.members.create(formData.value)
      showToast('会员添加成功')
    }
    showAddModal.value = false
    await loadMembers()
    resetForm()
  } catch (error) {
    showToast(error.response?.data?.message || '操作失败', 'error')
  }
}

const editMember = (member) => {
  editingMember.value = member
  formData.value = { ...member }
  showAddModal.value = true
}

const deleteMember = (id) => {
  memberToDelete.value = id
  showDeleteConfirm.value = true
}

const confirmDelete = async () => {
  try {
    await api.members.delete(memberToDelete.value)
    showToast('会员删除成功')
    showDeleteConfirm.value = false
    await loadMembers()
  } catch (error) {
    showToast('删除失败', 'error')
  }
}

const openRechargeModal = (member) => {
  selectedMember.value = member
  rechargeAmount.value = ''
  showRechargeModal.value = true
}

const handleRecharge = async () => {
  try {
    await api.transactions.recharge({
      member_id: selectedMember.value.id,
      amount: rechargeAmount.value
    })
    showToast('充值成功')
    showRechargeModal.value = false
    await loadMembers()
  } catch (error) {
    showToast(error.response?.data?.message || '充值失败', 'error')
  }
}

const resetForm = () => {
  formData.value = {
    name: '',
    phone: '',
    email: '',
    gender: 'male'
  }
  editingMember.value = null
}

onMounted(() => {
  loadMembers()
})
</script>
