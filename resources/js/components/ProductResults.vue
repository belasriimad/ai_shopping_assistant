<template>
    <div class="row">
        <div class="col-md-6"
            v-for="product in products"
            :key="product.id"
        >
            <div class="card h-100 border-0 shadow-sm">
                <img 
                    :src="product.image" 
                    :alt="product.title" 
                    class="card-img-top"
                    style="height: 180px; object-fit: cover;"
                >
                <div class="card-body">
                    <small class="text-muted">
                        {{ product.category }}
                    </small>
                    <h6 class="card-title mt-2">
                        {{ product.title }}
                    </h6>
                    <h5 class="text-primary mb-3">
                        ${{ Number(product.price).toFixed(2) }}
                    </h5>
                    <a href="#" class="btn btn-outline-primary btn-sm w-100">
                        View Product
                    </a>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
    defineProps({
        products: {
            type: Array,
            required: true
        }
    });
</script>

<style scoped>
</style>