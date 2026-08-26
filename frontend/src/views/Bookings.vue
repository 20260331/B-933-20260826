<template>
  <div class="space-y-6">
    <div>
      <h2 class="text-3xl font-bold text-gray-900">预约管理</h2>
      <p class="text-gray-600 mt-1">查看和管理课程预约记录</p>
    </div>

    <button @click="showAddModal = true" class="btn btn-primary">创建预约</button>

    <div class="card">
      <div class="overflow-x-auto">
        <table class="w-full">
          <thead class="bg-gray-50">
            <tr>
              <th class="px-4 py-3 text-left text-sm font-semibold text-gray-900">会员姓名</th>
              <th class="px-4 py-3 text-left text-sm font-semibold text-gray-900">课程名称</th>
              <th class="px-4 py-3 text-left text-sm font-semibold text-gray-900">成交价</th>
              <th class="px-4 py-3 text-left text-sm font-semibold text-gray-900">预约时间</th>
              <th class="px-4 py-3 text-left text-sm font-semibold text-gray-900">状态</th>
              <th class="px-4 py-3 text-left text-sm font-semibold text-gray-900">操作</th>
            </tr>
          </thead>
          <tbody class="divide-y">
            <tr v-for="booking in bookings" :key="booking.id" class="hover:bg-gray-50">
              <td class="px-4 py-3">{{ booking.member?.name }}</td>
              <td class="px-4 py-3">{{ booking.course?.name }}</td>
              <td class="px-4 py-3">
                <span v-if="booking.price != null">¥{{ booking.price }}</span>
                <span v-else class="text-gray-400">待核实</span>
              </td>
              <td class="px-4 py-3">{{ formatDate(booking.booked_at) }}</td>
              <td class="px-4 py-3">
                <span :class="[
                  'px-2 py-1 rounded text-xs font-medium',
                  booking.status === 'confirmed' ? 'bg-green-100 text-green-800' :
                  booking.status === 'cancelled' ? 'bg-red-100 text-red-800' :
                  'bg-yellow-100 text-yellow-800'
                ]">
                  {{ booking.status === 'confirmed' ? '已确认' : booking.status === 'cancelled' ? '已取消' : '待确认' }}
                </span>
              </td>
              <td class="px-4 py-3">
                <button v-if="booking.status === 'confirmed'" 
                  @click="cancelBooking(booking.id)" 
                  class="text-red-600 hover:text-red-800 text-sm font-medium">
                  取消预约
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- 创建预约模态框 -->
    <div v-if="showAddModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50" @click.self="showAddModal = false">
      <div class="bg-white rounded-xl p-8 max-w-md w-full mx-4">
        <h3 class="text-2xl font-bold mb-6">创建预约</h3>
        <form @submit.prevent="createBooking" class="space-y-4">
          <select v-model.number="formData.member_id" required class="input">
            <option value="">选择会员</option>
            <option v-for="member in members" :key="member.id" :value="member.id">
              {{ member.name }} (余额: ¥{{ member.balance }})
            </option>
          </select>
          <select v-model.number="formData.course_id" required class="input">
            <option value="">选择课程</option>
            <option v-for="course in courses" :key="course.id" :value="course.id">
              {{ course.name }} (¥{{ course.price }})
            </option>
          </select>
          <div class="flex space-x-3">
            <button type="submit" class="flex-1 btn btn-primary">确认预约</button>
            <button type="button" @click="showAddModal = false" class="flex-1 btn btn-secondary">取消</button>
          </div>
        </form>
      </div>
    </div>

    <!-- 取消预约确认对话框 -->
    <ConfirmDialog
      :show="showCancelConfirm"
      title="取消预约"
      message="确定要取消这个预约吗？费用将退回会员账户。"
      type="warning"
      confirm-text="确认取消"
      cancel-text="返回"
      @confirm="confirmCancel"
      @cancel="showCancelConfirm = false"
    />
  </div>
</template>

<script setup>
import { ref, onMounted, inject } from 'vue'
import api from '../api'
import ConfirmDialog from '../components/ConfirmDialog.vue'

const showToast = inject('showToast')
const bookings = ref([])
const members = ref([])
const courses = ref([])
const showAddModal = ref(false)
const showCancelConfirm = ref(false)
const bookingToCancel = ref(null)
const formData = ref({
  member_id: '',
  course_id: ''
})

const loadBookings = async () => {
  try {
    const response = await api.bookings.list({ per_page: 100 })
    bookings.value = response.data.data || []
  } catch (error) {
    showToast('加载预约记录失败', 'error')
  }
}

const loadMembers = async () => {
  try {
    const response = await api.members.list({ per_page: 100 })
    members.value = response.data.data || []
  } catch (error) {
    console.error(error)
  }
}

const loadCourses = async () => {
  try {
    const response = await api.courses.list({ per_page: 100 })
    courses.value = response.data.data || []
  } catch (error) {
    console.error(error)
  }
}

const createBooking = async () => {
  try {
    await api.bookings.create(formData.value)
    showToast('预约成功')
    showAddModal.value = false
    await loadBookings()
  } catch (error) {
    showToast(error.response?.data?.message || '预约失败', 'error')
  }
}

const cancelBooking = (id) => {
  bookingToCancel.value = id
  showCancelConfirm.value = true
}

const confirmCancel = async () => {
  try {
    await api.bookings.cancel(bookingToCancel.value)
    showToast('预约已取消')
    showCancelConfirm.value = false
    await loadBookings()
  } catch (error) {
    showToast(error.response?.data?.message || '取消失败', 'error')
  }
}

const formatDate = (dateString) => {
  return new Date(dateString).toLocaleString('zh-CN')
}

onMounted(() => {
  loadBookings()
  loadMembers()
  loadCourses()
})
</script>
