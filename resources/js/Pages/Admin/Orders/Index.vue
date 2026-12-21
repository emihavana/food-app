<script setup>
import { onMounted, onUnmounted } from 'vue'
import { useForm, router } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import { kes } from '@/utils'
import { KeyRound, PackageCheck, Trash2, Smartphone, Clock, Loader2, Inbox } from '@lucide/vue'

defineOptions({ layout: AdminLayout })
const props = defineProps({ orders: Array, collected: Array })

const form = useForm({ code: '' })
const verify = () =>
  form.post('/admin/orders/verify', { preserveScroll: true, onSuccess: () => form.reset('code') })

const time = (iso) => new Date(iso).toLocaleTimeString('en-KE', { hour: '2-digit', minute: '2-digit' })

function clearCollected() {
  if (confirm(`Clear ${props.collected.length} collected orders from this list?`)) {
    router.delete('/admin/orders/clear', { preserveScroll: true })
  }
}

// New paid orders show up without refreshing the page.
let timer
onMounted(() => {
  timer = setInterval(() => {
    if (!form.processing) router.reload({ only: ['orders', 'collected'], preserveScroll: true })
  }, 10000)
})
onUnmounted(() => clearInterval(timer))
</script>

<template>
  <h1 class="mb-4 text-xl font-semibold">Orders</h1>

  <!-- confirm pickup code -->
  <form class="mb-6 flex flex-col gap-3 rounded-2xl bg-white p-4 ring-1 ring-gray-100 sm:flex-row sm:items-center" @submit.prevent="verify">
    <div class="flex items-center gap-2 font-medium"><KeyRound class="h-5 w-5 text-orange-500" /> Confirm pickup code</div>
    <div class="flex flex-1 gap-2">
      <input
        v-model="form.code" maxlength="6" placeholder="e.g. K7M2Q" autocomplete="off"
        class="w-full rounded-xl border border-gray-200 px-3 py-2.5 text-lg font-semibold uppercase tracking-widest outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-200"
        @input="form.code = form.code.toUpperCase()"
      />
      <button :disabled="form.processing || !form.code" class="flex shrink-0 items-center gap-2 rounded-xl bg-orange-500 px-4 font-semibold text-white disabled:opacity-60">
        <Loader2 v-if="form.processing" class="h-4 w-4 animate-spin" />
        <PackageCheck v-else class="h-4 w-4" />
        Hand over
      </button>
    </div>
    <p v-if="form.errors.code" class="text-sm text-red-600 sm:basis-full">{{ form.errors.code }}</p>
  </form>

  <!-- waiting for pickup -->
  <h2 class="mb-2 flex items-center gap-2 font-semibold">
    Waiting for pickup
    <span class="rounded-full bg-green-100 px-2 py-0.5 text-xs text-green-700">{{ orders.length }}</span>
  </h2>

  <div v-if="!orders.length" class="mb-6 rounded-2xl bg-white p-8 text-center ring-1 ring-gray-100">
    <Inbox class="mx-auto mb-2 h-8 w-8 text-gray-400" />
    <p class="text-sm text-gray-500">No paid orders waiting. New ones appear here automatically.</p>
  </div>

  <div class="mb-6 grid gap-3 sm:grid-cols-2">
    <div v-for="o in orders" :key="o.id" class="rounded-2xl bg-white p-4 ring-1 ring-gray-100">
      <div class="mb-2 flex items-center justify-between">
        <span class="font-semibold">Order #{{ o.id }}</span>
        <span class="flex items-center gap-1 text-xs text-gray-400"><Clock class="h-3.5 w-3.5" /> {{ time(o.created_at) }}</span>
      </div>
      <p class="mb-2 flex items-center gap-1 text-xs text-gray-500">
        <Smartphone class="h-3.5 w-3.5" /> {{ o.student }} · {{ o.phone }}
      </p>
      <ul class="space-y-0.5 text-sm">
        <li v-for="i in o.items" :key="i.id">{{ i.quantity }} × {{ i.name }}</li>
      </ul>
      <p class="mt-3 border-t pt-2 text-right text-sm font-semibold text-orange-500">{{ kes(o.total) }}</p>
    </div>
  </div>

  <!-- collected -->
  <div class="mb-2 flex items-center justify-between">
    <h2 class="flex items-center gap-2 font-semibold">
      Collected
      <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-600">{{ collected.length }}</span>
    </h2>
    <button v-if="collected.length" class="flex items-center gap-1.5 rounded-xl border border-red-200 px-3 py-1.5 text-sm text-red-600 hover:bg-red-50" @click="clearCollected">
      <Trash2 class="h-4 w-4" /> Clear collected
    </button>
  </div>

  <p v-if="!collected.length" class="text-sm text-gray-500">Handed-over orders will be listed here until you clear them.</p>
  <ul v-else class="divide-y rounded-2xl bg-white ring-1 ring-gray-100">
    <li v-for="o in collected" :key="o.id" class="flex items-center justify-between p-3 text-sm">
      <span><span class="font-medium">#{{ o.id }}</span> · {{ o.student }} · {{ o.items.map((i) => `${i.quantity} × ${i.name}`).join(', ') }}</span>
      <span class="shrink-0 pl-3 text-gray-500">{{ kes(o.total) }}</span>
    </li>
  </ul>
</template>
