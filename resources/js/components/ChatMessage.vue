<template>
   <div 
      class="d-flex gap-3 mb-4"
      :class="sender === 'user' ? 'justify-content-end' : 'justify-content-start'"
   >
      <div
         v-if="sender === 'assistant'"
         class="bg-primary-subtle text-primary rounded-3 align-self-start p-1"
      >
         <i class="fa-solid fa-robot"></i>
      </div>
      <div
         class="p-3 rounded-3"
         :class="sender === 'user' ? 'bg-primary text-white' : 'bg-light'"
         style="max-width: 80%"
      >
         {{ text }}
      </div>
   </div>
</template>

<script setup>
   defineProps({
      sender: {
         type: String,
         required: true
      },
      text: {
         type: String,
         required: true
      }
   })
</script>

<style scoped>
</style>