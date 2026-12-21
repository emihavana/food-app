<script setup>
import { onMounted, onUnmounted } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import { kes, when, statusLabels, statusStyles } from '@/utils'
import { Loader2, CircleCheck, CircleX, PackageCheck, Smartphone, ArrowLeft } from '@lucide/vue'

defineOptions({ layout: AppLayout })
const props = defineProps({ order: Object })

// While waiting for M-Pesa, check the order every 3 seconds. It stops by itself once the status changes.
let timer
onMounted(() => {
  timer = setInterval(() => {
    if (props.order.status === 'pending') router.reload({ only: ['order'], preserveScroll: true })
  }, 3000)
})
onUnmounted(() => clearInterval(timer))
</script>

<template>
  <div class="p-4">
    <Link href="/orders" class="mb-3 inline-flex items-center gap-1 text-sm text-gray-500"><ArrowLeft class="h-4 w-4" /> My orders</Link>

    <div class="rounded-3xl p-6 text-center" :class="{
      'bg-amber-50': order.status === 'pending',
      'bg-green-50': order.status === 'paid',
      'bg-slate-50': order.status === 'collected',
      'bg-red-50': order.status === 'failed',
    }">
      <template v-if="order.status === 'pending'">
        <Loader2 class="mx-auto h-10 w-10 animate-spin text-amber-500" />
        <h1 class="mt-3 text-xl font-semibold">Check your phone</h1>
        <p class="mt-1 flex items-center justify-center gap-1 text-sm text-gray-600">
          <Smartphone class="h-4 w-4" /> Enter your M-Pesa PIN to pay {{ kes(order.total) }}.
        </p>
      </template>

      <template v-else-if="order.status === 'paid'">
        <CircleCheck class="mx-auto h-10 w-10 text-green-600" />
        <h1 class="mt-3 text-xl font-semibold">Payment received</h1>
        <p class="mt-1 text-sm text-gray-600">Show this code at the counter to collect your food.</p>
        <p class="mx-auto mt-4 w-fit rounded-2xl bg-white px-6 py-3 text-4xl font-bold tracking-[0.3em] text-orange-500 shadow-sm">
          {{ order.pickup_code }}
        </p>
        <p class="mt-3 text-xs text-gray-500">We also sent it to your WhatsApp.</p>
      </template>

      <template v-else-if="order.status === 'collected'">
        <PackageCheck class="mx-auto h-10 w-10 text-slate-500" />
        <h1 class="mt-3 text-xl font-semibold">Collected</h1>
        <p class="mt-1 text-sm text-gray-600">Enjoy your meal.</p>
      </template>

      <template v-else>
        <CircleX class="mx-auto h-10 w-10 text-red-500" />
        <h1 class="mt-3 text-xl font-semibold">Payment did not go through</h1>
        <p class="mt-1 text-sm text-gray-600">You were not charged. Try placing the order again.</p>
        <Link href="/" class="mt-4 inline-block rounded-xl bg-orange-500 px-4 py-2 text-sm font-semibold text-white">Back to the menu</Link>
      </template>
    </div>

    <div class="mt-4 rounded-2xl p-4 ring-1 ring-gray-100">
      <div class="mb-2 flex items-center justify-between">
        <span class="font-semibold">Order #{{ order.id }}</span>
        <span class="rounded-full px-2.5 py-0.5 text-xs font-medium" :class="statusStyles[order.status]">{{ statusLabels[order.status] }}</span>
      </div>
      <ul class="space-y-1 text-sm">
        <li v-for="i in order.items" :key="i.id" class="flex justify-between">
          <span>{{ i.quantity }} × {{ i.name }}</span><span>{{ kes(i.quantity * i.price) }}</span>
        </li>
      </ul>
      <div class="mt-3 flex justify-between border-t pt-3 font-semibold">
        <span>Total</span><span class="text-orange-500">{{ kes(order.total) }}</span>
      </div>
      <p class="mt-2 text-xs text-gray-400">{{ when(order.created_at) }}</p>
    </div>
  </div>
</template>
