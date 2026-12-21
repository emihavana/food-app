<script setup>
import { onMounted, onUnmounted } from 'vue'
import { Link, router, useForm } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import { kes, when, statusLabels, statusStyles } from '@/utils'
import { Loader2, CircleCheck, CircleX, PackageCheck, Smartphone, ArrowLeft, RotateCcw, Trash2, Ban } from '@lucide/vue'

defineOptions({ layout: AppLayout })
const props = defineProps({ order: Object })

// While waiting for M-Pesa, check the order every 3 seconds. The server also expires it after 3 minutes.
let timer
onMounted(() => {
  timer = setInterval(() => {
    if (props.order.status === 'pending') router.reload({ only: ['order'], preserveScroll: true })
  }, 3000)
})
onUnmounted(() => clearInterval(timer))

const cancelling = useForm({})
const cancel = () => cancelling.post(`/orders/${props.order.id}/cancel`, { preserveScroll: true })

const retryForm = useForm({ phone: props.order.phone })
const retry = () => retryForm.post(`/orders/${props.order.id}/retry`, { preserveScroll: true })
const remove = () => router.delete(`/orders/${props.order.id}`)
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
        <p class="mt-2 text-xs text-gray-500">No prompt on your phone? Cancel and try again.</p>

        <button
          :disabled="cancelling.processing"
          class="mx-auto mt-4 flex w-full max-w-xs items-center justify-center gap-2 rounded-xl border border-red-200 bg-white py-3 font-semibold text-red-600 disabled:opacity-60"
          @click="cancel"
        >
          <Loader2 v-if="cancelling.processing" class="h-4 w-4 animate-spin" />
          <Ban v-else class="h-4 w-4" />
          Cancel payment
        </button>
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
        <p class="mt-1 text-sm text-gray-600">
          The prompt may have been cancelled or timed out, or the number may be wrong.
          If M-Pesa did charge you, this order updates by itself.
        </p>

        <div class="mx-auto mt-4 max-w-xs text-left">
          <label class="mb-1 block text-xs font-medium text-gray-600">M-Pesa number</label>
          <div class="relative">
            <Smartphone class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
            <input v-model="retryForm.phone" inputmode="tel" class="w-full rounded-xl border border-gray-200 bg-white py-2.5 pl-9 pr-3 text-sm outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-200" />
          </div>
          <p v-if="retryForm.errors.phone" class="mt-1 text-xs text-red-600">{{ retryForm.errors.phone }}</p>
        </div>

        <button :disabled="retryForm.processing" class="mx-auto mt-4 flex w-full max-w-xs items-center justify-center gap-2 rounded-xl bg-orange-500 py-3 font-semibold text-white disabled:opacity-60" @click="retry">
          <Loader2 v-if="retryForm.processing" class="h-4 w-4 animate-spin" />
          <RotateCcw v-else class="h-4 w-4" />
          Pay {{ kes(order.total) }} again
        </button>
        <button class="mx-auto mt-2 flex items-center gap-1.5 text-sm text-gray-500" @click="remove">
          <Trash2 class="h-4 w-4" /> Remove this order
        </button>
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