<script setup>
import { Link } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import { kes, when, statusLabels, statusStyles } from '@/utils'
import { ReceiptText, ChevronRight, Ticket } from '@lucide/vue'

defineOptions({ layout: AppLayout })
defineProps({ orders: Array })
</script>

<template>
  <header class="p-4">
    <h1 class="text-2xl font-semibold">My orders</h1>
  </header>

  <div v-if="!orders.length" class="mx-4 rounded-2xl bg-gray-50 p-8 text-center">
    <ReceiptText class="mx-auto mb-2 h-8 w-8 text-gray-400" />
    <p class="text-sm text-gray-500">You have not ordered yet.</p>
    <Link href="/" class="mt-3 inline-block rounded-xl bg-orange-500 px-4 py-2 text-sm font-semibold text-white">Browse the menu</Link>
  </div>

  <div class="space-y-3 px-4">
    <Link
      v-for="o in orders" :key="o.id" :href="`/orders/${o.id}`"
      class="block rounded-2xl p-4 shadow-sm ring-1 ring-gray-100"
    >
      <div class="flex items-center justify-between">
        <span class="font-semibold">Order #{{ o.id }}</span>
        <span class="rounded-full px-2.5 py-0.5 text-xs font-medium" :class="statusStyles[o.status]">{{ statusLabels[o.status] }}</span>
      </div>
      <p class="mt-1 truncate text-sm text-gray-500">{{ o.items.map((i) => `${i.quantity} × ${i.name}`).join(', ') }}</p>
      <div class="mt-2 flex items-center justify-between text-sm">
        <span class="text-gray-400">{{ when(o.created_at) }}</span>
        <span class="flex items-center gap-1 font-semibold text-orange-500">
          <Ticket v-if="o.status === 'paid'" class="h-4 w-4" /> {{ kes(o.total) }} <ChevronRight class="h-4 w-4 text-gray-400" />
        </span>
      </div>
    </Link>
  </div>
</template>
