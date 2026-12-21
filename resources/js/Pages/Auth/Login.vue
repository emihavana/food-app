<script setup>
import { useForm, Link } from '@inertiajs/vue3'
import TextField from '@/Components/TextField.vue'
import { Smartphone, Lock, UtensilsCrossed, Loader2 } from '@lucide/vue'

const form = useForm({ phone: '', password: '' })
const submit = () => form.post('/login')
</script>

<template>
  <div class="mx-auto flex min-h-screen max-w-md flex-col justify-center bg-white px-6">
    <div class="mb-8 text-center">
      <span class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-full bg-orange-500 text-white">
        <UtensilsCrossed class="h-7 w-7" />
      </span>
      <h1 class="text-2xl font-semibold">Welcome back</h1>
      <p class="text-sm text-gray-500">Log in to order your food.</p>
    </div>

    <form class="space-y-4" @submit.prevent="submit">
      <TextField v-model="form.phone" label="Phone number" :icon="Smartphone" inputmode="tel" placeholder="0712 345 678" :error="form.errors.phone" />
      <TextField v-model="form.password" label="Password" type="password" :icon="Lock" :error="form.errors.password" />
      <button :disabled="form.processing" class="flex w-full items-center justify-center gap-2 rounded-xl bg-orange-500 py-3 font-semibold text-white disabled:opacity-60">
        <Loader2 v-if="form.processing" class="h-4 w-4 animate-spin" /> Log in
      </button>
    </form>

    <p class="mt-6 text-center text-sm text-gray-500">
      New here? <Link href="/register" class="font-medium text-orange-600">Create an account</Link>
    </p>
  </div>
</template>
