<script setup>
import { Link, usePage } from '@inertiajs/vue3'
import { Home, ReceiptText, LogOut, CircleCheck, CircleAlert } from '@lucide/vue'

const page = usePage()
</script>

<template>
  <div class="relative mx-auto min-h-screen max-w-md bg-white pb-20">
    <div v-if="page.props.flash.success" class="mx-4 mt-4 flex items-center gap-2 rounded-xl bg-green-50 p-3 text-sm text-green-700">
      <CircleCheck class="h-4 w-4 shrink-0" /> {{ page.props.flash.success }}
    </div>
    <div v-if="page.props.flash.error" class="mx-4 mt-4 flex items-center gap-2 rounded-xl bg-red-50 p-3 text-sm text-red-700">
      <CircleAlert class="h-4 w-4 shrink-0" /> {{ page.props.flash.error }}
    </div>

    <slot />

    <nav class="fixed inset-x-0 bottom-0 z-20 mx-auto flex max-w-md justify-around border-t bg-white py-2 text-xs text-gray-500">
      <Link href="/" class="flex flex-col items-center gap-0.5 px-4 hover:text-orange-500" :class="{ 'text-orange-500': page.url === '/' }">
        <Home class="h-5 w-5" /> Menu
      </Link>
      <Link href="/orders" class="flex flex-col items-center gap-0.5 px-4 hover:text-orange-500" :class="{ 'text-orange-500': page.url.startsWith('/orders') }">
        <ReceiptText class="h-5 w-5" /> My orders
      </Link>
      <Link href="/logout" method="post" as="button" class="flex flex-col items-center gap-0.5 px-4 hover:text-orange-500">
        <LogOut class="h-5 w-5" /> Log out
      </Link>
    </nav>
  </div>
</template>
