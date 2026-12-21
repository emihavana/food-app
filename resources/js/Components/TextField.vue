<script setup>
defineProps({
  modelValue: [String, Number],
  label: String,
  icon: [Object, Function],
  type: { type: String, default: 'text' },
  placeholder: String,
  inputmode: String,
  error: String,
})
defineEmits(['update:modelValue'])
</script>

<template>
  <label class="block">
    <span class="mb-1 block text-sm font-medium text-gray-700">{{ label }}</span>
    <span class="relative block">
      <component :is="icon" v-if="icon" class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
      <input
        :type="type"
        :value="modelValue"
        :placeholder="placeholder"
        :inputmode="inputmode"
        class="w-full rounded-xl border border-gray-200 bg-white py-2.5 pr-3 text-sm outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-200"
        :class="icon ? 'pl-9' : 'pl-3'"
        @input="$emit('update:modelValue', $event.target.value)"
      />
    </span>
    <span v-if="error" class="mt-1 block text-xs text-red-600">{{ error }}</span>
  </label>
</template>
