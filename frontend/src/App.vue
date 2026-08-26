<template>
  <div id="app" class="min-h-screen">
    <nav class="bg-white shadow-md sticky top-0 z-50">
      <div class="container mx-auto px-4 py-4">
        <div class="flex items-center justify-between">
          <div class="flex items-center space-x-2">
            <svg class="w-8 h-8 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
            </svg>
            <h1 class="text-2xl font-bold bg-gradient-to-r from-primary-600 to-primary-800 bg-clip-text text-transparent">
              健身房会员管理系统
            </h1>
          </div>
          <div class="flex space-x-4">
            <router-link to="/" class="px-4 py-2 rounded-lg hover:bg-gray-100 transition-colors font-medium">
              会员管理
            </router-link>
            <router-link to="/courses" class="px-4 py-2 rounded-lg hover:bg-gray-100 transition-colors font-medium">
              课程管理
            </router-link>
            <router-link to="/bookings" class="px-4 py-2 rounded-lg hover:bg-gray-100 transition-colors font-medium">
              预约管理
            </router-link>
            <router-link to="/transactions" class="px-4 py-2 rounded-lg hover:bg-gray-100 transition-colors font-medium">
              交易记录
            </router-link>
          </div>
        </div>
      </div>
    </nav>

    <main class="container mx-auto px-4 py-8">
      <router-view />
    </main>

    <!-- Toast通知 -->
    <transition name="fade">
      <div v-if="toast.show" class="fixed bottom-4 right-4 z-50">
        <div :class="[
          'px-6 py-4 rounded-lg shadow-2xl flex items-center space-x-3',
          toast.type === 'success' ? 'bg-green-500 text-white' : 'bg-red-500 text-white'
        ]">
          <svg v-if="toast.type === 'success'" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
          </svg>
          <svg v-else class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
          </svg>
          <span class="font-medium">{{ toast.message }}</span>
        </div>
      </div>
    </transition>
  </div>
</template>

<script setup>
import { reactive, provide } from 'vue'

const toast = reactive({
  show: false,
  message: '',
  type: 'success'
})

const showToast = (message, type = 'success') => {
  toast.message = message
  toast.type = type
  toast.show = true
  setTimeout(() => {
    toast.show = false
  }, 3000)
}

provide('showToast', showToast)
</script>

<style scoped>
.fade-enter-active, .fade-leave-active {
  transition: opacity 0.3s, transform 0.3s;
}
.fade-enter-from, .fade-leave-to {
  opacity: 0;
  transform: translateY(20px);
}
</style>
