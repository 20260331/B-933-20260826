<template>
  <div class="space-y-6">
    <div class="flex justify-between items-center">
      <div>
        <h2 class="text-3xl font-bold text-gray-900">课程管理</h2>
        <p class="text-gray-600 mt-1">管理健身课程和排期</p>
      </div>
      <button @click="showAddModal = true" class="btn btn-primary">
        添加课程
      </button>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
      <div v-for="course in courses" :key="course.id" class="card hover:scale-105">
        <h3 class="text-xl font-semibold text-gray-900 mb-2">{{ course.name }}</h3>
        <div class="space-y-2 text-sm text-gray-600">
          <p>教练：{{ course.instructor }}</p>
          <p>时间：{{ formatDate(course.schedule_time) }}</p>
          <p>时长：{{ course.duration }} 分钟</p>
          <p>价格：¥{{ course.price }}</p>
        </div>
        <div class="mt-4 pt-4 border-t">
          <div class="flex justify-between items-center">
            <span :class="[
              'px-3 py-1 rounded-full text-sm font-medium',
              course.available_slots > 0 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'
            ]">
              剩余 {{ course.available_slots || 0 }}/{{ course.capacity }} 名额
            </span>
          </div>
        </div>
      </div>
    </div>

    <!-- 添加课程模态框（简化版） -->
    <div v-if="showAddModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50" @click.self="showAddModal = false">
      <div class="bg-white rounded-xl p-8 max-w-md w-full mx-4">
        <h3 class="text-2xl font-bold mb-6">添加课程</h3>
        <form @submit.prevent="saveCourse" class="space-y-4">
          <input v-model="formData.name" type="text" required placeholder="课程名称" class="input" />
          <input v-model="formData.instructor" type="text" placeholder="教练姓名" class="input" />
          <input v-model.number="formData.capacity" type="number" placeholder="课程容量" class="input" />
          <input v-model.number="formData.price" type="number" step="0.01" required placeholder="课程价格" class="input" />
          <input v-model="formData.schedule_time" type="datetime-local" required class="input" />
          <input v-model.number="formData.duration" type="number" placeholder="课程时长（分钟）" class="input" />
          <div class="flex space-x-3">
            <button type="submit" class="flex-1 btn btn-primary">保存</button>
            <button type="button" @click="showAddModal = false" class="flex-1 btn btn-secondary">取消</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, inject } from 'vue'
import api from '../api'

const showToast = inject('showToast')
const courses = ref([])
const showAddModal = ref(false)
const formData = ref({
  name: '',
  instructor: '',
  capacity: 20,
  price: '',
  schedule_time: '',
  duration: 60
})

const loadCourses = async () => {
  try {
    const response = await api.courses.list({ per_page: 100 })
    courses.value = response.data.data || []
  } catch (error) {
    showToast('加载课程失败', 'error')
  }
}

const saveCourse = async () => {
  try {
    await api.courses.create(formData.value)
    showToast('课程添加成功')
    showAddModal.value = false
    await loadCourses()
  } catch (error) {
    showToast(error.response?.data?.message || '操作失败', 'error')
  }
}

const formatDate = (dateString) => {
  return new Date(dateString).toLocaleString('zh-CN')
}

onMounted(() => {
  loadCourses()
})
</script>
