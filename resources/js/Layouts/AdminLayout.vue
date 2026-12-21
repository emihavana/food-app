<script setup>
import { Link, usePage } from '@inertiajs/vue3'
import { ChefHat, ReceiptText, UtensilsCrossed, LogOut, CircleCheck, CircleAlert } from '@lucide/vue'

const page = usePage()
const links = [
  { href: '/admin/orders', label: 'Orders', icon: ReceiptText },
  { href: '/admin/foods', label: 'Foods', icon: UtensilsCrossed },
]
const active = (href) => page.url.startsWith(href)
</script>

<template>
  <div class="min-h-screen bg-gray-50">
    <header class="border-b bg-white">
      <div class="mx-auto flex max-w-5xl items-center justify-between px-4 py-3">
        <div class="flex items-center gap-2 font-semibold">
          <span class="flex h-9 w-9 items-center justify-center rounded-full bg-orange-500 text-white">
            <ChefHat class="h-5 w-5" />
          </span>
          Admin
        </div>
        <nav class="flex items-center gap-1 text-sm">
          <Link
            v-for="l in links" :key="l.href" :href="l.href"
            class="flex items-center gap-1.5 rounded-lg px-3 py-2"
            :class="active(l.href) ? 'bg-orange-50 text-orange-600' : 'text-gray-600 hover:bg-gray-100'"
          >
            <component :is="l.icon" class="h-4 w-4" /> {{ l.label }}
          </Link>
          <Link href="/logout" method="post" as="button" class="flex items-center gap-1.5 rounded-lg px-3 py-2 text-gray-600 hover:bg-gray-100">
            <LogOut class="h-4 w-4" /> Log out
          </Link>
        </nav>
      </div>
    </header>

    <main class="mx-auto max-w-5xl p-4">
      <div v-if="page.props.flash.success" class="mb-4 flex items-center gap-2 rounded-xl bg-green-50 p-3 text-sm text-green-700">
        <CircleCheck class="h-4 w-4 shrink-0" /> {{ page.props.flash.success }}
      </div>
      <div v-if="page.props.flash.error" class="mb-4 flex items-center gap-2 rounded-xl bg-red-50 p-3 text-sm text-red-700">
        <CircleAlert class="h-4 w-4 shrink-0" /> {{ page.props.flash.error }}
      </div>
      <slot />
    </main>
  </div>
</template>
