<script setup>
import { ref, computed } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import { kes } from '@/utils'
import {
  ShoppingCart, LayoutGrid, Egg, Utensils, Cookie, CupSoda,
  Plus, Minus, X, Smartphone, Loader2, UtensilsCrossed, Flame,
} from '@lucide/vue'

defineOptions({ layout: AppLayout })
const props = defineProps({ foods: Array })

const page = usePage()
const user = page.props.auth.user

const categories = [
  { name: 'All', icon: LayoutGrid },
  { name: 'Breakfast', icon: Egg },
  { name: 'Lunch', icon: Utensils },
  { name: 'Snacks', icon: Cookie },
  { name: 'Drinks', icon: CupSoda },
]
const active = ref('All')
const visible = computed(() => props.foods.filter((f) => active.value === 'All' || f.category === active.value))

// cart: { foodId: quantity }
const cart = ref({})
const open = ref(false)
const phone = ref(user.phone ?? '')
const busy = ref(false)

const byId = computed(() => Object.fromEntries(props.foods.map((f) => [f.id, f])))
const lines = computed(() =>
  Object.entries(cart.value).map(([id, qty]) => ({ food: byId.value[id], qty })).filter((l) => l.food),
)
const count = computed(() => lines.value.reduce((s, l) => s + l.qty, 0))
const total = computed(() => lines.value.reduce((s, l) => s + l.qty * l.food.price, 0))
const firstError = computed(() => Object.values(page.props.errors ?? {})[0])

function change(food, delta) {
  const q = (cart.value[food.id] || 0) + delta
  if (q <= 0) delete cart.value[food.id]
  else cart.value[food.id] = Math.min(q, 20)
  if (!count.value) open.value = false
}

function checkout() {
  busy.value = true
  router.post(
    '/orders',
    { phone: phone.value, items: lines.value.map((l) => ({ food_id: l.food.id, quantity: l.qty })) },
    { onFinish: () => (busy.value = false) },
  )
}
</script>

<template>
  <header class="flex items-start justify-between p-4">
    <div>
      <p class="text-sm font-medium text-orange-500">Hello {{ user.name.split(' ')[0] }}</p>
      <h1 class="text-2xl font-semibold">Find your food</h1>
    </div>
  </header>

  <div class="mx-4 flex items-center justify-between rounded-2xl bg-slate-900 p-5 text-white">
    <div>
      <p class="text-xs text-orange-400">Fresh from the kitchen</p>
      <p class="mt-1 text-lg font-semibold leading-snug">Order, pay with M-Pesa,<br />collect with your code.</p>
    </div>
    <Flame class="h-12 w-12 text-orange-500" />
  </div>

  <div class="flex gap-4 overflow-x-auto px-4 py-4">
    <button v-for="c in categories" :key="c.name" class="shrink-0 text-center" @click="active = c.name">
      <span
        class="mx-auto mb-1 flex h-14 w-14 items-center justify-center rounded-full border-4"
        :class="active === c.name ? 'border-orange-500 bg-orange-50 text-orange-600' : 'border-orange-200 text-gray-500'"
      >
        <component :is="c.icon" class="h-6 w-6" />
      </span>
      <span class="text-xs font-medium">{{ c.name }}</span>
    </button>
  </div>

  <div class="space-y-3 px-4">
    <p v-if="!visible.length" class="rounded-2xl bg-gray-50 p-6 text-center text-sm text-gray-500">
      Nothing in {{ active }} yet. Check back soon.
    </p>

    <div
      v-for="f in visible" :key="f.id"
      class="flex items-center gap-3 rounded-2xl p-3 shadow-sm ring-1 ring-gray-100"
      :class="{ 'opacity-50': !f.is_available }"
    >
      <img v-if="f.image_url" :src="f.image_url" :alt="f.name" class="h-20 w-20 shrink-0 rounded-xl object-cover" />
      <span v-else class="flex h-20 w-20 shrink-0 items-center justify-center rounded-xl bg-orange-50 text-orange-400">
        <UtensilsCrossed class="h-8 w-8" />
      </span>

      <div class="min-w-0 flex-1">
        <p class="truncate font-semibold">{{ f.name }}</p>
        <p v-if="f.description" class="truncate text-xs text-gray-500">{{ f.description }}</p>
        <p class="mt-1 font-semibold text-orange-500">{{ kes(f.price) }}</p>
      </div>

      <span v-if="!f.is_available" class="shrink-0 rounded-full bg-gray-100 px-2.5 py-1 text-xs text-gray-500">Not available</span>
      <div v-else-if="cart[f.id]" class="flex shrink-0 items-center gap-2">
        <button class="flex h-8 w-8 items-center justify-center rounded-full bg-orange-100 text-orange-600" @click="change(f, -1)"><Minus class="h-4 w-4" /></button>
        <span class="w-4 text-center text-sm font-semibold">{{ cart[f.id] }}</span>
        <button class="flex h-8 w-8 items-center justify-center rounded-full bg-orange-500 text-white" @click="change(f, 1)"><Plus class="h-4 w-4" /></button>
      </div>
      <button v-else class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-orange-500 text-white" @click="change(f, 1)">
        <Plus class="h-5 w-5" />
      </button>
    </div>
  </div>

  <!-- cart button -->
  <div v-if="count && !open" class="fixed inset-x-0 bottom-16 z-10 mx-auto max-w-md px-4">
    <button class="flex w-full items-center justify-between rounded-xl bg-orange-500 px-4 py-3 font-semibold text-white shadow-lg" @click="open = true">
      <span class="flex items-center gap-2"><ShoppingCart class="h-5 w-5" /> View cart ({{ count }})</span>
      <span>{{ kes(total) }}</span>
    </button>
  </div>

  <!-- cart sheet -->
  <div v-if="open" class="fixed inset-0 z-30 flex items-end bg-black/40" @click.self="open = false">
    <div class="mx-auto w-full max-w-md rounded-t-3xl bg-white p-5">
      <div class="mb-3 flex items-center justify-between">
        <h2 class="text-lg font-semibold">Your order</h2>
        <button class="rounded-full p-1 text-gray-500 hover:bg-gray-100" @click="open = false"><X class="h-5 w-5" /></button>
      </div>

      <ul class="max-h-52 space-y-2 overflow-y-auto">
        <li v-for="l in lines" :key="l.food.id" class="flex items-center justify-between text-sm">
          <span>{{ l.qty }} × {{ l.food.name }}</span>
          <span class="font-medium">{{ kes(l.qty * l.food.price) }}</span>
        </li>
      </ul>

      <div class="my-4 flex items-center justify-between border-t pt-3 font-semibold">
        <span>Total</span><span class="text-orange-500">{{ kes(total) }}</span>
      </div>

      <label class="mb-1 block text-sm font-medium text-gray-700">M-Pesa number</label>
      <div class="relative">
        <Smartphone class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
        <input v-model="phone" inputmode="tel" class="w-full rounded-xl border border-gray-200 py-2.5 pl-9 pr-3 text-sm outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-200" />
      </div>
      <p v-if="firstError" class="mt-2 text-xs text-red-600">{{ firstError }}</p>

      <button :disabled="busy" class="mt-4 flex w-full items-center justify-center gap-2 rounded-xl bg-orange-500 py-3 font-semibold text-white disabled:opacity-60" @click="checkout">
        <Loader2 v-if="busy" class="h-4 w-4 animate-spin" /> Pay {{ kes(total) }} with M-Pesa
      </button>
    </div>
  </div>
</template>
