<template>
   <div class="container py-5">
        <div class="text-center mb-5">
            <h2 class="fw-bold">
                AI Product Generator
            </h2>
            <p class="text-muted">
                Upload a product image and let AI generate your product information.
            </p>
        </div>
        <div class="card border-0 shadow-sm mx-auto" style="max-width:1000px">
            <div class="card-body p-4">
                <div class="mb-5">
                    <h5 class="fw-semibold mb-3">
                        1. Upload Product Image
                    </h5>
                    <label for="image" class="upload-area w-100">
                        <div v-if="!imagePreview">
                            <div class="upload-icon mb-3">
                                <i class="fas fa-arrow-up-long"></i>
                            </div>
                            <h6>
                                Click to upload an image
                            </h6>
                            <p class="text-muted small mb-">
                                JPG, PNG or WEBP (Maximum 5MB)
                            </p>
                        </div>
                        <img 
                            v-else
                            :src="imagePreview" 
                            alt="Product Preview"
                            class="image-preview"
                        >
                    </label>
                    <input 
                        type="file" 
                        class="d-none" 
                        id="image"
                        accept="image/png,image/jpeg,image/webp"
                        @change="handleSelectedImage"
                    >
                    <div
                        v-if="imageError"
                        class="text-danger small mt-2"
                    >
                        {{ imageError }}
                    </div>
                </div>
                <div class="d-grid mb-5">
                    <button class="btn btn-primary btn-lg"
                        :disabled="!imageFile || isGenerating"
                        @click="generateProduct"
                    >
                        <span v-if="isGenerating">
                            Analyzing the image...
                        </span>
                        <span v-else>
                            Generate Product Information With AI 
                        </span>
                        <span v-if="isGenerating"
                            class="spinner-border spinner-border-sm ms-2"
                        >  
                        </span>
                    </button>
                </div>
                <div v-if="hasGenerated" class="mt-4">
                    <hr>
                    <h5 class="fw-semibold mb-4">
                        2. Product Information
                    </h5>
                    <div class="mb-3">
                        <label for="title" class="form-label">
                            Product Title
                        </label>
                        <input 
                            type="text" 
                            class="form-control" 
                            id="title"
                            v-model="productData.title"
                            placeholder="AI-generated product title"
                        >
                    </div>
                    <div class="mb-3">
                        <label for="description" class="form-label">
                            Product Description
                        </label>
                        <textarea 
                            id="description" 
                            class="form-control" 
                            rows="5"
                            v-model="productData.description"
                            placeholder="AI-generated product description"
                        ></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="price" class="form-label">
                                Suggested Price
                            </label>
                            <input 
                                type="number" 
                                class="form-control" 
                                id="price"
                                v-model="productData.price"
                                step="0.01"
                                min="0"
                                placeholder="0.00"
                            >
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="category" class="form-label">
                                Suggested Category
                            </label>
                            <input 
                                type="text" 
                                class="form-control" 
                                id="category"
                                v-model="productData.category"
                                placeholder="AI-generated product category"
                            >
                        </div>
                    </div>
                    <div class="d-grid mt-3">
                        <button 
                            class="btn btn-success btn-lg"
                            :disabled="isGenerating || isSaving || !areFieldsFilled()"
                            @click="saveProduct"
                        >
                            <span v-if="isSaving">
                                Saving the product...
                            </span>
                            <span v-else>
                                Save Product 
                            </span>
                            <span v-if="isSaving"
                                class="spinner-border spinner-border-sm ms-2"
                            >  
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
   </div>
</template>

<script setup>
    import { ref } from 'vue';
    import { useToast } from 'vue-toastification';

    const imageFile = ref(null);
    const imagePreview = ref('');
    const imageError = ref('');

    const allowedTypes = ['image/png', 'image/jpeg', 'image/webp'];
    const maxSize = 5 * 1024 * 1024;

    const toast = useToast();

    const productData = ref({
        title: '',
        description: '',
        price: '',
        category: ''
    });

    const isGenerating = ref(false);
    const isSaving = ref(false);
    const hasGenerated = ref(false);

    const handleSelectedImage = (event) => {
        const file = event.target.files[0];

        if(!file) {
            return;
        }

        if(!allowedTypes.includes(file.type)) {
            imageError.value = 'Please select a JPG, PNG or WEBP image.';
            event.target.value = '';
            return;
        }

        if(file.size > maxSize) {
            imageError.value = 'Image size must not be greater than 5MB.';
            event.target.value = '';
            return;
        }

        imageFile.value = file;

        imagePreview.value = URL.createObjectURL(file);

    }

    const generateProduct = async () => {
        if(!imageFile.value) {
            return;
        }

        const formData = new FormData();

        formData.append('image', imageFile.value);

        isGenerating.value = true;

        try {
            const response = await fetch('/products/generate', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector(
                        'meta[name="csrf-token"]'
                    ).content,
                },
                body: formData
            });

            const result = await response.json();

            if(!response.ok) {
                if(response.status === 422) {
                    const errors = Object.values(result.errors || {}).flat();
                    throw new Error(errors.join(' '));
                }
                throw new Error(result.message || 'Unable to analyze the image.');
            }

            productData.value = {
                title: result.data.title,
                description: result.data.description,
                price: result.data.price,
                category: result.data.category,
            };

            console.log(result.data);

            hasGenerated.value = true;
        } catch (error) {
            console.log(error);
            toast.error(error.message);
        } finally {
            isGenerating.value = false;
        }
    }

     const saveProduct = async () => {
        if(!areFieldsFilled()) {
            return;
        }

        const formData = new FormData();

        formData.append('image', imageFile.value);
        formData.append('title', productData.value.title);
        formData.append('description', productData.value.description);
        formData.append('price', productData.value.price);
        formData.append('category', productData.value.category);

        isSaving.value = true;

        try {
            const response = await fetch('/products', {
                method: 'POST',
                headers: {
                    'accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector(
                        'meta[name="csrf-token"]'
                    ).content,
                },
                body: formData
            });

            const result = await response.json();

            if(!response.ok) {
                if(response.status === 422) {
                    const errors = Object.values(result.errors || {}).flat();
                    throw new Error(errors.join(' '));
                }
                throw new Error(result.message || 'Unable to analyze the image.');
            }

            toast.success(result.message || 'Product saved successfully.');
            resetForm();
        } catch (error) {
            console.log(error);
            toast.error(error.message);
        } finally {
            isSaving.value = false;
        }
    }

    const resetForm = () => {
        if(imagePreview.value) {
            URL.revokeObjectURL(imagePreview.value);
        }

        imageFile.value = null;
        imagePreview.value = '';
        imageError.value = '';

        productData.value = {
            title: '',
            description: '',
            price: '',
            category: ''
        };

        hasGenerated.value = false;
    }

    const areFieldsFilled = () => {
        return (
            productData.value.title.trim() !== '' &&
            productData.value.description.trim() !== '' &&
            productData.value.price !== '' &&
            productData.value.category.trim() !== ''
        );
    }

</script>

<style scoped>
.upload-area {
    border: 2px dashed #ced4da;
    border-radius: 12px;
    padding: 40px 20px;
    text-align: center;
    background: #fff;
    cursor: pointer;
    transition: 0.3s;
}

.upload-area:hover {
    border-color: #0d6efd;
    background: #f8faff;
}

.upload-icon {
    font-size: 45px;
    color: #0d6efd;
}

.image-preview {
    max-width: 100%;
    max-height: 300px;
    object-fit: contain;
    border-radius: 10px;
}
</style>