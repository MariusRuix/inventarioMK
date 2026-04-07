<script setup>
import { ref, reactive, computed } from 'vue'
import axios from 'axios'

const props = defineProps({
  productos: {
    type: Array,
    required: true,
    default: () => []
  },
  clienteId: {
    type: Number,
    required: true
  }
})

// Estado de Datos (Copia local para actualización reactiva)
const localProducts = ref([...props.productos])

// Estado de la UI de Ventas
const searchQuery = ref('')
const cart = reactive([])
const loading = ref(false)
const notification = reactive({ message: '', type: '' })

// Estado del Modal de Alta
const isModalOpen = ref(false)
const modalError = ref('')
const saving = ref(false)
const productForm = reactive({
  nombre: '',
  sku: '',
  descripcion: '',
  precio_venta_sugerido: '',
  codigo_lote: '',
  fecha_vencimiento: '',
  cantidad: 1,
  costo_adquisicion: ''
})

// Lógica de Búsqueda (Filtra por nombre o SKU)
const filteredProducts = computed(() => {
  const query = searchQuery.value.toLowerCase().trim()
  if (!query) return localProducts.value
  
  return localProducts.value.filter(p => 
    p.nombre.toLowerCase().includes(query) || 
    p.sku.toLowerCase().includes(query)
  )
})

// Alta de Producto
const guardarProducto = async () => {
  saving.value = true
  modalError.value = ''
  
  try {
    const { data } = await axios.post('/api/products', productForm)
    
    // Actualización instantánea del catálogo
    localProducts.value.unshift(data.data)
    
    // Feedback y Cierre
    isModalOpen.value = false
    Object.keys(productForm).forEach(key => productForm[key] = key === 'cantidad' ? 1 : '')
    showNotification('¡Producto y Lote registrados con éxito!', 'success')
  } catch (error) {
    modalError.value = error.response?.data?.message || 'Error al guardar el producto.'
  } finally {
    saving.value = false
  }
}

// Estado del Modal de Reabastecimiento
const isReplenishModalOpen = ref(false)
const replenishSaving = ref(false)
const replenishError = ref('')
const selectedProduct = ref(null)
const replenishForm = reactive({
  codigo_lote: '',
  fecha_vencimiento: '',
  cantidad: 1,
  costo_adquisicion: ''
})

const openReplenishModal = (product) => {
  selectedProduct.value = product
  replenishError.value = ''
  isReplenishModalOpen.value = true
}

const agregarLote = async () => {
  replenishSaving.value = true
  replenishError.value = ''
  try {
    const payload = { ...replenishForm, producto_id: selectedProduct.value.id }
    const { data } = await axios.post('/api/products/add-batch', payload)
    
    // Actualizar stock localmente
    const pIndex = localProducts.value.findIndex(p => p.id === selectedProduct.value.id)
    if (pIndex !== -1) {
      localProducts.value[pIndex].total_stock = data.data.total_stock
      localProducts.value[pIndex].lotes = data.data.lotes
    }
    
    isReplenishModalOpen.value = false
    Object.keys(replenishForm).forEach(key => replenishForm[key] = key === 'cantidad' ? 1 : '')
    showNotification(`Stock de "${selectedProduct.value.nombre}" actualizado.`, 'success')
  } catch (error) {
    replenishError.value = error.response?.data?.message || 'Error al reabastecer.'
  } finally {
    replenishSaving.value = false
  }
}

// Alerta Mary Kay: ¿Algún lote vence en los próximos 90 días?
const checkExpiryAlert = (product) => {
  const ninetyDaysInMs = 90 * 24 * 60 * 60 * 1000
  const now = new Date().getTime()
  
  return product.lotes?.some(lote => {
    const expiry = new Date(lote.fecha_vencimiento).getTime()
    const diff = expiry - now
    return diff > 0 && diff < ninetyDaysInMs
  })
}

// Gestión del Carrito
const addToCart = (product) => {
  const existing = cart.find(item => item.id === product.id)
  
  if (existing) {
    if (existing.cantidad < product.total_stock) {
      existing.cantidad++
    } else {
      showNotification('Máximo stock alcanzado.', 'error')
    }
  } else {
    cart.push({
      id: product.id,
      sku: product.sku,
      nombre: product.nombre,
      precio: parseFloat(product.precio_venta_sugerido),
      cantidad: 1,
      max_stock: product.total_stock
    })
  }
}

const updateQuantity = (item, delta) => {
  const newQty = item.cantidad + delta
  if (newQty >= 1 && newQty <= item.max_stock) {
    item.cantidad = newQty
  }
}

const removeFromCart = (index) => {
  cart.splice(index, 1)
}

const cartTotal = computed(() => {
  return cart.reduce((acc, item) => acc + (item.precio * item.cantidad), 0)
})

const confirmarVenta = async () => {
  if (cart.length === 0) return
  loading.value = true
  notification.message = ''
  
  try {
    const payload = {
      cliente_id: props.clienteId,
      productos: cart.map(i => ({ id: i.id, cantidad: i.cantidad }))
    }
    const { data } = await axios.post('/api/sales', payload)
    showNotification(`¡Venta #${data.data.transaccion_id} exitosa! Total: $${data.data.total}`, 'success')
    
    // Actualizar stock local tras la venta
    data.data.detalles.forEach(detalle => {
      const p = localProducts.value.find(prod => prod.id === detalle.producto_id)
      if (p) {
        p.total_stock -= detalle.cantidad
      }
    })

    cart.length = 0
  } catch (error) {
    showNotification(error.response?.data?.message || 'Error al procesar la venta.', 'error')
  } finally {
    loading.value = false
  }
}

const showNotification = (msg, type) => {
  notification.message = msg
  notification.type = type
  if (type === 'success') setTimeout(() => notification.message = '', 6000)
}
</script>

<template>
  <div class="flex flex-col lg:flex-row gap-8 p-8 min-h-screen bg-slate-50 font-sans">
    
    <!-- Columna Izquierda: Catálogo -->
    <div class="flex-1 space-y-6">
      <header class="flex justify-between items-end border-b border-slate-200 pb-4">
        <div class="space-y-1">
          <h1 class="text-3xl font-black text-slate-900 tracking-tight">Mary Kay <span class="text-pink-600">Terminal</span></h1>
          <p class="text-slate-500 font-medium">Gestión de Inventario y Ventas</p>
        </div>
        
        <div class="flex items-center gap-4">
          <div class="w-72 relative">
            <input 
              v-model="searchQuery"
              type="text" 
              placeholder="Buscar por Nombre o SKU..."
              class="w-full pl-10 pr-4 py-2.5 bg-white border border-slate-200 rounded-xl shadow-sm focus:ring-2 focus:ring-pink-500 outline-none transition"
            />
            <span class="absolute left-3 top-3 text-slate-400">🔍</span>
          </div>

          <button 
            @click="isModalOpen = true"
            class="px-5 py-2.5 bg-pink-600 text-white font-bold rounded-xl hover:bg-pink-700 transition-all shadow-lg shadow-pink-100 flex items-center gap-2 active:scale-95"
          >
            <span class="text-xl">+</span> Nuevo Producto / Pedido
          </button>
        </div>
      </header>

      <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-6">
        <div 
          v-for="product in filteredProducts" 
          :key="product.id"
          class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300 group overflow-hidden relative"
        >
          <button 
            @click.stop="openReplenishModal(product)"
            class="absolute top-4 left-4 p-2 bg-slate-50 text-slate-400 rounded-lg hover:bg-pink-50 hover:text-pink-600 transition-all opacity-0 group-hover:opacity-100 z-10 shadow-sm"
            title="Reabastecer Stock"
          >
            📦
          </button>

          <div v-if="checkExpiryAlert(product)" class="absolute top-0 right-0">
             <span class="bg-yellow-400 text-yellow-900 text-[10px] font-black px-3 py-1 rounded-bl-xl uppercase tracking-tighter shadow-sm">
                ⚠️ Próximo a vencer
             </span>
          </div>

          <div class="space-y-3">
            <span class="text-[10px] font-bold text-pink-500 uppercase tracking-widest">{{ product.sku }}</span>
            <h3 class="text-lg font-bold text-slate-800 leading-tight group-hover:text-pink-600 transition-colors">{{ product.nombre }}</h3>
            
            <div class="flex justify-between items-center pt-2">
              <span class="text-2xl font-black text-slate-900">${{ product.precio_venta_sugerido }}</span>
              <div class="text-right">
                <p class="text-[10px] text-slate-400 font-bold uppercase">Stock Disponible</p>
                <p class="text-sm font-black" :class="product.total_stock > 0 ? 'text-slate-600' : 'text-red-500'">
                  {{ product.total_stock }} unidades
                </p>
              </div>
            </div>

            <button 
              @click="addToCart(product)"
              :disabled="product.total_stock <= 0"
              class="w-full py-3 rounded-xl font-black text-sm transition-all flex items-center justify-center gap-2"
              :class="product.total_stock > 0 
                ? 'bg-pink-600 text-white hover:bg-pink-700 shadow-md shadow-pink-100 active:scale-95' 
                : 'bg-slate-100 text-slate-400 cursor-not-allowed'"
            >
              {{ product.total_stock > 0 ? 'AGREGAR AL CARRITO' : 'AGOTADO' }}
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Columna Derecha: Resumen de Venta -->
    <div class="w-full lg:w-[400px]">
      <div class="bg-white rounded-3xl shadow-2xl border border-slate-200 overflow-hidden sticky top-8">
        <div class="bg-slate-900 p-6 text-white text-center">
          <h2 class="text-xl font-black tracking-wider uppercase">Resumen de Venta</h2>
          <p class="text-slate-400 text-xs font-bold mt-1">CLIENTE ID: {{ clienteId }}</p>
        </div>

        <div class="p-6 h-[400px] overflow-y-auto custom-scrollbar">
          <div v-if="cart.length === 0" class="flex flex-col items-center justify-center h-full text-slate-300 space-y-4">
            <span class="text-6xl">🛍️</span>
            <p class="font-bold text-slate-400 uppercase tracking-widest text-xs">Carrito Vacío</p>
          </div>

          <div v-else class="space-y-6">
            <div v-for="(item, index) in cart" :key="item.id" class="flex justify-between items-start group">
              <div class="space-y-1">
                <p class="font-bold text-slate-800 leading-tight">{{ item.nombre }}</p>
                <div class="flex items-center gap-3">
                  <div class="flex items-center bg-slate-50 border border-slate-200 rounded-lg p-1">
                    <button @click="updateQuantity(item, -1)" class="w-6 h-6 flex items-center justify-center hover:bg-white rounded hover:shadow-sm text-slate-500">-</button>
                    <span class="w-8 text-center text-xs font-black">{{ item.cantidad }}</span>
                    <button @click="updateQuantity(item, 1)" class="w-6 h-6 flex items-center justify-center hover:bg-white rounded hover:shadow-sm text-slate-500">+</button>
                  </div>
                  <span class="text-xs font-bold text-slate-400">@ ${{ item.precio }}</span>
                </div>
              </div>
              <div class="text-right space-y-1">
                <p class="font-black text-slate-900">${{ (item.precio * item.cantidad).toFixed(2) }}</p>
                <button @click="removeFromCart(index)" class="text-[10px] text-red-400 font-bold hover:text-red-600 uppercase">Eliminar</button>
              </div>
            </div>
          </div>
        </div>

        <div class="p-6 bg-slate-50 border-t border-slate-200 space-y-4">
          <div class="flex justify-between items-center px-2">
            <span class="text-slate-500 uppercase text-xs font-black tracking-widest">Total a Pagar</span>
            <span class="text-4xl font-black text-slate-900 tracking-tighter">${{ cartTotal.toFixed(2) }}</span>
          </div>

          <div v-if="notification.message" 
            :class="notification.type === 'success' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200'"
            class="p-4 rounded-2xl border text-xs font-bold animate-pulse-once"
          >
            {{ notification.message }}
          </div>

          <button 
            @click="confirmarVenta"
            :disabled="cart.length === 0 || loading"
            class="w-full py-5 rounded-2xl bg-pink-600 text-white font-black text-lg hover:bg-pink-700 disabled:bg-slate-200 disabled:text-slate-400 transition-all shadow-xl shadow-pink-100 flex items-center justify-center gap-3 active:scale-95"
          >
            <span v-if="loading" class="w-5 h-5 border-4 border-white/30 border-t-white rounded-full animate-spin"></span>
            {{ loading ? 'PROCESANDO...' : 'CONFIRMAR VENTA' }}
          </button>
        </div>
      </div>
    </div>

    <!-- Modal de Nuevo Producto -->
    <div v-if="isModalOpen" class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-md transition-all">
      <div class="bg-white w-full max-w-2xl rounded-[2.5rem] shadow-2xl overflow-hidden animate-in zoom-in-95 duration-200 border border-slate-200">
        <div class="bg-slate-900 p-8 text-white flex justify-between items-center">
          <div>
            <h2 class="text-2xl font-black uppercase tracking-tight">Alta de Inventario</h2>
            <p class="text-slate-400 text-xs font-bold">REGISTRO DE PRODUCTO Y LOTE INICIAL</p>
          </div>
          <button @click="isModalOpen = false" class="text-white/50 hover:text-white text-4xl leading-none">&times;</button>
        </div>

        <form @submit.prevent="guardarProducto" class="p-8 space-y-8 max-h-[70vh] overflow-y-auto custom-scrollbar">
          <div class="space-y-4">
            <h3 class="text-pink-600 text-[10px] font-black uppercase tracking-widest border-b border-pink-100 pb-2">1. Datos del Producto</h3>
            <div class="grid grid-cols-2 gap-6">
              <div class="col-span-2">
                <label class="block text-xs font-bold text-slate-500 mb-1.5 uppercase">Nombre Comercial</label>
                <input v-model="productForm.nombre" required type="text" placeholder="Ej: Suero C+E TimeWise" class="w-full p-4 bg-slate-50 border border-slate-200 rounded-2xl outline-none focus:ring-2 focus:ring-pink-500 transition" />
              </div>
              <div>
                <label class="block text-xs font-bold text-slate-500 mb-1.5 uppercase">SKU (Código MK)</label>
                <input v-model="productForm.sku" required type="text" placeholder="10-XXXX" class="w-full p-4 bg-slate-50 border border-slate-200 rounded-2xl outline-none focus:ring-2 focus:ring-pink-500 transition" />
              </div>
              <div>
                <label class="block text-xs font-bold text-slate-500 mb-1.5 uppercase">Precio Venta Sugerido ($)</label>
                <input v-model="productForm.precio_venta_sugerido" required type="number" step="0.01" placeholder="0.00" class="w-full p-4 bg-slate-50 border border-slate-200 rounded-2xl outline-none focus:ring-2 focus:ring-pink-500 transition" />
              </div>
            </div>
          </div>

          <div class="space-y-4">
            <h3 class="text-pink-600 text-[10px] font-black uppercase tracking-widest border-b border-pink-100 pb-2">2. Información del Lote</h3>
            <div class="grid grid-cols-2 gap-6">
              <div>
                <label class="block text-xs font-bold text-slate-500 mb-1.5 uppercase">Código de Lote</label>
                <input v-model="productForm.codigo_lote" required type="text" placeholder="ABC12" class="w-full p-4 bg-slate-50 border border-slate-200 rounded-2xl outline-none focus:ring-2 focus:ring-pink-500 transition" />
              </div>
              <div>
                <label class="block text-xs font-bold text-slate-500 mb-1.5 uppercase">Fecha de Caducidad</label>
                <input v-model="productForm.fecha_vencimiento" required type="date" class="w-full p-4 bg-slate-50 border border-slate-200 rounded-2xl outline-none focus:ring-2 focus:ring-pink-500 transition text-slate-600" />
              </div>
              <div>
                <label class="block text-xs font-bold text-slate-500 mb-1.5 uppercase">Cantidad Recibida</label>
                <input v-model="productForm.cantidad" required type="number" min="1" class="w-full p-4 bg-slate-50 border border-slate-200 rounded-2xl outline-none focus:ring-2 focus:ring-pink-500 transition" />
              </div>
              <div>
                <label class="block text-xs font-bold text-slate-500 mb-1.5 uppercase">Costo de Adquisición ($)</label>
                <input v-model="productForm.costo_adquisicion" required type="number" step="0.01" placeholder="0.00" class="w-full p-4 bg-slate-50 border border-slate-200 rounded-2xl outline-none focus:ring-2 focus:ring-pink-500 transition" />
              </div>
            </div>
          </div>

          <div v-if="modalError" class="p-4 bg-rose-50 text-rose-700 text-xs font-bold rounded-2xl border border-rose-200 animate-pulse-once">
            ⚠️ ERROR: {{ modalError }}
          </div>

          <div class="flex gap-4 pt-4 border-t">
            <button type="button" @click="isModalOpen = false" class="flex-1 py-4 font-black text-slate-400 hover:text-slate-600 transition uppercase tracking-widest text-xs">Cancelar</button>
            <button 
              type="submit" 
              :disabled="saving"
              class="flex-[2] py-4 bg-pink-600 text-white font-black rounded-2xl hover:bg-pink-700 transition-all shadow-xl shadow-pink-100 active:scale-95 disabled:bg-slate-300 flex items-center justify-center gap-3 uppercase tracking-widest text-sm"
            >
              <span v-if="saving" class="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
              {{ saving ? 'Registrando...' : 'Confirmar Ingreso' }}
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Modal de Reabastecimiento Rápido -->
    <div v-if="isReplenishModalOpen" class="fixed inset-0 z-[110] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-md transition-all">
      <div class="bg-white w-full max-w-lg rounded-[2.5rem] shadow-2xl overflow-hidden border border-slate-200 animate-in zoom-in-95 duration-200">
        <div class="bg-slate-900 p-8 text-white">
          <h2 class="text-xl font-black uppercase tracking-tight">Reabastecer Stock</h2>
          <p class="text-pink-500 text-xs font-bold tracking-widest">{{ selectedProduct?.nombre }} ({{ selectedProduct?.sku }})</p>
        </div>

        <form @submit.prevent="agregarLote" class="p-8 space-y-6">
          <div class="grid grid-cols-2 gap-4">
            <div class="col-span-2">
              <label class="block text-xs font-bold text-slate-500 mb-1 uppercase tracking-widest">Código de Lote</label>
              <input v-model="replenishForm.codigo_lote" required type="text" placeholder="LOTE-XXX" class="w-full p-4 bg-slate-50 border rounded-2xl outline-none focus:ring-2 focus:ring-pink-500 transition" />
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-500 mb-1 uppercase tracking-widest">Vencimiento</label>
              <input v-model="replenishForm.fecha_vencimiento" required type="date" class="w-full p-4 bg-slate-50 border rounded-2xl outline-none focus:ring-2 focus:ring-pink-500 transition select-none" />
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-500 mb-1 uppercase tracking-widest">Cantidad</label>
              <input v-model="replenishForm.cantidad" required type="number" min="1" class="w-full p-4 bg-slate-50 border rounded-2xl outline-none focus:ring-2 focus:ring-pink-500 transition" />
            </div>
            <div class="col-span-2">
              <label class="block text-xs font-bold text-slate-500 mb-1 uppercase tracking-widest">Costo Adquisición Total ($)</label>
              <input v-model="replenishForm.costo_adquisicion" required type="number" step="0.01" placeholder="0.00" class="w-full p-4 bg-slate-50 border rounded-2xl outline-none focus:ring-2 focus:ring-pink-500 transition" />
            </div>
          </div>

          <div v-if="replenishError" class="p-4 bg-rose-50 text-rose-700 text-xs font-bold rounded-2xl border border-rose-200 animate-pulse-once">
            ⚠️ {{ replenishError }}
          </div>

          <div class="flex gap-4">
            <button type="button" @click="isReplenishModalOpen = false" class="flex-1 py-4 font-black text-slate-400 hover:text-slate-600 transition uppercase tracking-widest text-[10px]">Cancelar</button>
            <button 
              type="submit" 
              :disabled="replenishSaving"
              class="flex-[2] py-4 bg-pink-600 text-white font-black rounded-2xl hover:bg-pink-700 transition-all shadow-xl shadow-pink-100 active:scale-95 disabled:bg-slate-300 uppercase tracking-widest text-xs"
            >
              {{ replenishSaving ? 'Guardando...' : 'Añadir Stock' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<style scoped>
.custom-scrollbar::-webkit-scrollbar { width: 4px; }
.custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
.custom-scrollbar::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }
.custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #cbd5e1; }

@keyframes pulse-once {
  0% { transform: scale(1); }
  50% { transform: scale(1.02); }
  100% { transform: scale(1); }
}
.animate-pulse-once { animation: pulse-once 0.4s ease-in-out 1; }

.animate-in {
  animation: fadeIn 0.3s ease-out;
}
@keyframes fadeIn {
  from { opacity: 0; }
  to { opacity: 1; }
}
</style>


