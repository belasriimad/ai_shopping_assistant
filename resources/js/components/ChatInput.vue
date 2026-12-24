<template>
    <form @submit.prevent="submitMessage">
        <div class="input-group">
            <input 
                type="text"
                class="form-control"
                placeholder="Describe the product you are looking for..."
                v-model="messageText"
            >
            <button class="btn btn-primary"
                type="submit"
                :disabled="!messageText.trim()"
            >
                <i class="fa-solid fa-paper-plane"></i>
            </button>
        </div>
    </form>
</template>

<script setup>
    import { ref } from "vue";

    const messageText = ref('');

    const emit = defineEmits(['send']);

    const submitMessage = () => {
        const text = messageText.value.trim();

        if(!text) {
            return;
        }

        emit('send', text);

        messageText.value = '';
    }
</script>

<style scoped>
</style>