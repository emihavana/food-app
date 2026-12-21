<script setup>
import { useForm, Link } from '@inertiajs/vue3'
import TextField from '@/Components/TextField.vue'
import { User, Smartphone, Lock, UtensilsCrossed, Loader2 } from '@lucide/vue'

const form = useForm({ name: '', phone: '', password: '', password_confirmation: '' })
const submit = () => form.post('/register')
</script>

<template>
  <div class="mx-auto flex min-h-screen max-w-md flex-col justify-center bg-white px-6 py-10">
    <div class="mb-8 text-center">
      <span class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-full bg-orange-500 text-white">
        <UtensilsCrossed class="h-7 w-7" />
      </span>
      <h1 class="text-2xl font-semibold">Create your account</h1>
      <p class="text-sm text-gray-500">Use the number you pay with on M-Pesa. Your pickup code is sent to it on WhatsApp.</p>
    </div>

    <form class="space-y-4" @submit.prevent="submit">
      <TextField v-model="form.name" label="Your name" :icon="User" :error="form.errors.name" />
      <TextField v-model="form.phone" label="Phone number" :icon="Smartphone" inputmode="tel" placeholder="0712 345 678" :error="form.errors.phone" />
      <TextField v-model="form.password" label="Password" type="password" :icon="Lock" :error="form.errors.password" />
      <TextField v-model="form.password_confirmation" label="Confirm password" type="password" :icon="Lock" />
      <button :disabled="form.processing" class="flex w-full items-center justify-center gap-2 rounded-xl bg-orange-500 py-3 font-semibold text-white disabled:opacity-60">
        <Loader2 v-if="form.processing" class="h-4 w-4 animate-spin" /> Create account
      </button>
    </form>

    <p class="mt-6 text-center text-sm text-gray-500">
      Already registered? <Link href="/login" class="font-medium text-orange-600">Log in</Link>
    </p>
  </div>
</template>
