import { createApp } from 'vue/dist/vue.esm-bundler.js';
import ProductCreate from './components/ProductCreate.vue';
import ChatWindow from './components/ChatWindow.vue';
import Toast from "vue-toastification";
import "vue-toastification/dist/index.css";

const app = createApp({});

app.use(Toast);

if(document.getElementById('product-create-app')) {
    app.component('product-create', ProductCreate);
    app.mount("#product-create-app");
}

if(document.getElementById('app')) {
    app.component('chat-window', ChatWindow);
    app.mount("#app");
}
