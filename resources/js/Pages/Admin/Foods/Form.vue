<script setup>
import { ref } from 'vue'
import { useForm, Link } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import TextField from '@/Components/TextField.vue'
import { ArrowLeft, Save, ImagePlus, Banknote, UtensilsCrossed, Loader2 } from '@lucide/vue'

defineOptions({ layout: AdminLayout })
const props = defineProps({ food: Object, categories: Array })

const form = useForm({
  _method: props.food ? 'put' : 'post',
  name: props.food?.name ?? '',
  category: props.food?.category ?? props.categories[0],
  price: props.food?.price ?? '',
  description: props.food?.description ?? '',
  is_available: props.food?.is_available ?? true,
  image: null,
})

const preview = ref(props.food?.image_url ?? null)
function pick(e) {
  const file = e.target.files[0]
  form.image = file ?? null
  if (file) preview.value = URL.createObjectURL(file)
}

const submit = () =>
  form.post(props.food ? `/admin/foods/${props.food.id}` : '/admin/foods', { forceFormData: true })
</script>

<template>
  <Link href="/admin/foods" class="mb-3 inline-flex items-center gap-1 text-sm text-gray-500"><ArrowLeft class="h-4 w-4" /> Foods</Link>
  <h1 class="mb-4 text-xl font-semibold">{{ food ? 'Edit food' : 'Add food' }}</h1>

  <form class="max-w-xl space-y-4 rounded-2xl bg-white p-5 ring-1 ring-gray-100" @submit.prevent="submit">
    <TextField v-model="form.name" label="Name" :icon="UtensilsCrossed" :error="form.errors.name" />

    <div class="grid grid-cols-2 gap-4">
      <label class="block">
        <span class="mb-1 block text-sm font-medium text-gray-700">Category</span>
        <select v-model="form.category" class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-200">
          <option v-for="c in categories" :key="c" :value="c">{{ c }}</option>
        </select>
        <span v-if="form.errors.category" class="mt-1 block text-xs text-red-600">{{ form.errors.category }}</span>
      </label>
      <TextField v-model="form.price" label="Price (KES)" :icon="Banknote" inputmode="numeric" :error="form.errors.price" />
    </div>

    <label class="block">
      <span class="mb-1 block text-sm font-medium text-gray-700">Description</span>
      <textarea v-model="form.description" rows="2" class="w-full rounded-xl border border-gray-200 px-3 py-2.5 text-sm outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-200"></textarea>
      <span v-if="form.errors.description" class="mt-1 block text-xs text-red-600">{{ form.errors.description }}</span>
    </label>

    <div>
      <span class="mb-1 block text-sm font-medium text-gray-700">Picture</span>
      <div class="flex items-center gap-4">
        <img v-if="preview" :src="preview" alt="" class="h-20 w-20 rounded-xl object-cover" />
        <span v-else class="flex h-20 w-20 items-center justify-center rounded-xl bg-orange-50 text-orange-400"><ImagePlus class="h-6 w-6" /></span>
        <input type="file" accept="image/*" class="text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-orange-50 file:px-3 file:py-2 file:text-orange-600" @change="pick" />
      </div>
      <span v-if="form.errors.image" class="mt-1 block text-xs text-red-600">{{ form.errors.image }}</span>
    </div>

    <label class="flex items-center gap-2 text-sm">
      <input v-model="form.is_available" type="checkbox" class="h-4 w-4 accent-orange-500" />
      Available for students to order
    </label>

    <button :disabled="form.processing" class="flex items-center gap-2 rounded-xl bg-orange-500 px-5 py-2.5 font-semibold text-white disabled:opacity-60">
      <Loader2 v-if="form.processing" class="h-4 w-4 animate-spin" />
      <Save v-else class="h-4 w-4" />
      Save food
    </button>
  </form>
</template>
