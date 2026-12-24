<template>
   <div class="container py-5">
        <div class="card shadow-sm mx-auto" style="max-width:850px">
            <div class="card-header bg-white p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="bg-primary-subtle text-primary rounded-3 p-3">
                        <i class="fa-solid fa-robot fs-4"></i>
                    </div>
                    <div>
                        <h5 class="mb-1">
                            AI Shopping Assistant
                        </h5>
                        <small class="text-success">
                            Ready to help
                        </small>
                    </div>
                </div>
            </div>  
            <div class="card-body p-4" style="min-height: 450px; max-height:550px; overflow-y:auto;">
                <template 
                    v-for="(message, index) in messages"
                    :key="index"
                >
                <ChatMessage 
                    v-if="message.type !== 'products'"
                    :sender="message.sender"
                    :text="message.text"
                />
                <ProductResults 
                    class="mb-4"
                    v-else
                    :products="message.products"
                />
                </template>
                <div
                    v-if="isLoading"
                    class="d-flex align-items-center mb-3 gap-3"
                >
                    <div class="bg-primary-subtle text-primary rounded-3 p-3">
                        <i class="fa-solid fa-robot"></i>
                    </div>
                    <div class="bg-light rounded-3 p-3">
                        <span
                            class="spinner-grow spinner-grow-sm text-primary"
                        >  
                        </span>
                        <span
                            class="spinner-grow spinner-grow-sm text-primary"
                        >  
                        </span>
                        <span
                            class="spinner-grow spinner-grow-sm text-primary"
                        >  
                        </span>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-white p-3">
                <ChatInput @send="sendMessage" />
            </div>
        </div>
   </div>
</template>

<script setup>
    import { ref } from 'vue';
    import ChatMessage from './ChatMessage.vue';
    import ChatInput from './ChatInput.vue';
    import ProductResults from './ProductResults.vue';

    const isLoading = ref(false);

    const searchCriteria = ref(null);

    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    const searchUrl = document.querySelector('meta[name="product-search-url"]').content;

    const messages = ref([
        {
            sender: 'assistant',
            text: 'Hello! Welcome. I am your AI shopping assistant. Tell me what product you are looking for, and i will help you find it.'
        }
    ]);

    const sendMessage = async (text) => {
        messages.value.push({
            sender: 'user',
            text: text
        });

        isLoading.value = true;

        try {
            const response = await fetch(searchUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    message: text,
                    previous_criteria: searchCriteria.value
                })
            });

            const data = await response.json();

            if(!response.ok || !data.success) {
                throw new Error(data.message || 'Unable to search products. Try again later.');
            }

            if(data.needs_clarification) {
                searchCriteria.value = data.criteria;

                messages.value.push({
                    sender: 'assistant',
                    text: data.clarification_question
                });

                return;
            }

            const products = data.products;
            searchCriteria.value = data.criteria;

            if(products.length === 0) {
                messages.value.push({
                    sender: 'assistant',
                    text: "I could not find any products matching your request. Try changing your search criteria."
                });

                return;
            }

            const productWord = products.length === 1 ? 'product' : 'products';
            
            messages.value.push({
                sender: 'assistant',
                text: `I found ${products.length} ${productWord} matching your search. Here they are:`
            });

            messages.value.push({
                sender: 'assistant',
                type: 'products',
                products: products
            });
            
        } catch (error) {
            console.log(error);
            messages.value.push({
                sender: 'assistant',
                text: 'Sorry, something went wrong while searching for products. Please try again later.'
            });
        } finally {
            isLoading.value = false;
        }
    }
</script>

<style scoped>
</style>