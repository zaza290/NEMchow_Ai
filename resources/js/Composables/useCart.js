
import { ref, watch, onMounted, computed } from 'vue'
import { usePage } from '@inertiajs/vue3'
import axios from 'axios'

const cart = ref([])
const isLoading = ref(false)

// Get a unique storage key for each user.
const getStorageKey = (userId) => {
    return `chowzone_cart_${userId || 'guest'}`
}

// Sync cart item quantity to the database.
const syncToDatabase = async (menuItem, quantity) => {
    try {
        await axios.post(route('cart.store'), {
            menu_item_id: menuItem.id,
            quantity,
        })
    } catch (e) {
        console.error('Failed to sync cart to database', e)
    }
}

// Load cart from database or guest localStorage.
const loadCart = async (page) => {
    const userId = page.props.auth?.user?.id

    if (userId) {
        isLoading.value = true

        try {
            const response = await axios.get(route('cart.index'))

            cart.value = response.data.map(item => ({
                id: item.menu_item.id,
                db_id: item.id,
                name: item.menu_item.name,
                price: parseFloat(item.menu_item.price),
                quantity: item.quantity,
                store_id: item.menu_item.store_id,
                store_name: item.menu_item.store.name,
                store_slug: item.menu_item.store.slug,
                image: item.menu_item.image,
                current_stock: item.menu_item.current_stock,
            }))
        } catch (e) {
            console.error('Failed to load cart from database', e)
        } finally {
            isLoading.value = false
        }

        return
    }

    try {
        const key = getStorageKey(null)
        const savedCart = localStorage.getItem(key)

        cart.value = savedCart ? JSON.parse(savedCart) : []
    } catch (e) {
        console.error('Failed to load guest cart', e)
        cart.value = []
    }
}

export function useCart() {
    // usePage() is now called inside the Vue setup context.
    const page = usePage()

    // Only guest carts are persisted in localStorage.
    watch(
        cart,
        (newCart) => {
            if (page.props.auth?.user?.id) return

            try {
                const key = getStorageKey(null)
                localStorage.setItem(key, JSON.stringify(newCart))
            } catch (e) {
                console.error('Failed to save guest cart', e)
            }
        },
        { deep: true }
    )

    onMounted(() => {
        loadCart(page)
    })

    const addToCart = async (menuItem, store) => {
        const existingItem = cart.value.find(
            item => item.id === menuItem.id
        )

        let newQty = 1

        if (existingItem) {
            if (existingItem.quantity >= menuItem.current_stock) {
                return
            }

            existingItem.quantity++
            newQty = existingItem.quantity
        } else {
            cart.value.push({
                id: menuItem.id,
                name: menuItem.name,
                price: parseFloat(menuItem.price),
                quantity: 1,
                store_id: store.id,
                store_name: store.name,
                store_slug: store.slug,
                image: menuItem.image,
                current_stock: menuItem.current_stock,
            })
        }

        if (page.props.auth?.user) {
            await syncToDatabase(menuItem, newQty)
        }
    }

    const removeFromCart = async (menuItemId) => {
        const index = cart.value.findIndex(
            item => item.id === menuItemId
        )

        if (index === -1) return

        cart.value.splice(index, 1)

        if (page.props.auth?.user) {
            try {
                await axios.post(route('cart.store'), {
                    menu_item_id: menuItemId,
                    quantity: 0,
                })
            } catch (e) {
                console.error('Failed to remove item from database', e)
            }
        }
    }

    const updateQuantity = async (menuItemId, delta) => {
        const item = cart.value.find(
            i => i.id === menuItemId
        )

        if (!item) return

        const newQty = item.quantity + delta

        if (newQty > 0 && newQty <= item.current_stock) {
            item.quantity = newQty

            if (page.props.auth?.user) {
                await syncToDatabase({ id: menuItemId }, newQty)
            }
        } else if (newQty <= 0) {
            await removeFromCart(menuItemId)
        }
    }

    const clearCart = async () => {
        cart.value = []

        if (page.props.auth?.user) {
            try {
                await axios.delete(route('cart.clear'))
            } catch (e) {
                console.error('Failed to clear cart in database', e)
            }
        } else {
            try {
                localStorage.removeItem(getStorageKey(null))
            } catch (e) {
                console.error('Failed to clear guest cart storage', e)
            }
        }
    }

    const total = computed(() => {
        return cart.value.reduce(
            (sum, item) => sum + (item.price * item.quantity),
            0
        )
    })

    const totalItems = computed(() => {
        return cart.value.reduce(
            (sum, item) => sum + item.quantity,
            0
        )
    })

    const itemsGroupedByStore = computed(() => {
        const groups = {}

        cart.value.forEach(item => {
            if (!groups[item.store_id]) {
                groups[item.store_id] = {
                    store_id: item.store_id,
                    store_name: item.store_name,
                    store_slug: item.store_slug,
                    items: [],
                }
            }

            groups[item.store_id].items.push(item)
        })

        return Object.values(groups)
    })

    return {
        cart,
        isLoading,
        addToCart,
        removeFromCart,
        updateQuantity,
        clearCart,
        total,
        totalItems,
        itemsGroupedByStore,
    }
}
